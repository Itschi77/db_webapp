<?php

namespace App\Services;

use App\Models\AdminConnectionProfile;
use App\Models\AdminDatabaseBackendState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class DatabaseBackendSwitchService
{
    private const DATABASES = [
        'accountings' => [
            'mssql' => 'mssql_accountings',
            'pgsql' => 'pgsql_accountings',
            'sql_profile' => 'sql.accountings',
            'pg_profile' => 'pgsql.accountings',
            'compat_views' => 82,
            'parity' => ['tblAuftrag', 'tblRechnung', 'tblAnbindungen', 'tblProdukt', 'tblPort'],
        ],
        'domains' => [
            'mssql' => 'mssql_domains',
            'pgsql' => 'pgsql_domains',
            'sql_profile' => 'sql.domains',
            'pg_profile' => 'pgsql.domains',
            'compat_views' => 32,
            'parity' => ['tblDomains', 'tblDomainKonditionen', 'tblDomainEintraege'],
        ],
        'topsnetdb_safe' => [
            'mssql' => 'mssql_topsnetdb_safe',
            'pgsql' => 'pgsql_topsnetdb_safe',
            'sql_profile' => 'sql.topsnetdb_safe',
            'pg_profile' => 'pgsql.topsnetdb_safe',
            'compat_views' => 19,
            'parity' => ['tblKunde', 'tblAnsprechpartner', 'tblProjekt', 'tblArbeitszeit'],
        ],
    ];

    public function currentBackends(): array
    {
        $fallback = [
            'accountings' => config('janus_database.backend.accountings', 'sqlserver'),
            'domains' => config('janus_database.backend.domains', 'sqlserver'),
            'topsnetdb_safe' => config('janus_database.backend.topsnetdb_safe', 'sqlserver'),
        ];

        if (! Schema::hasTable('admin_database_backend_states')) {
            return $fallback;
        }

        $stored = AdminDatabaseBackendState::query()
            ->whereIn('database', array_keys(self::DATABASES))
            ->pluck('backend', 'database');

        foreach ($fallback as $database => $backend) {
            if (isset($stored[$database])) {
                $fallback[$database] = $stored[$database];
            }
        }

        return $fallback;
    }

    public function status(): array
    {
        $current = $this->currentBackends();
        $postgres = $this->preflight('postgres');
        $sqlserver = $this->preflight('sqlserver');

        return [
            'current' => $current,
            'all_same' => count(array_unique($current)) === 1,
            'active_backend' => count(array_unique($current)) === 1 ? reset($current) : 'mixed',
            'postgres' => $postgres,
            'sqlserver' => $sqlserver,
        ];
    }

    public function preflight(string $target): array
    {
        if (! in_array($target, ['sqlserver', 'postgres'], true)) {
            throw new RuntimeException('Unbekanntes Datenbank-Backend: '.$target);
        }

        $checks = [];

        if ($target === 'postgres') {
            $cutoverLock = app(CutoverWriteLockService::class)->isEnabled();
            $checks[] = $this->check(
                'Globale Cutover-Schreibsperre aktiv',
                $cutoverLock,
                $cutoverLock
                    ? 'Fachliche POST/PUT/PATCH/DELETE-Zugriffe außerhalb des Adminbereichs sind blockiert.'
                    : 'Vor PostgreSQL-Umschaltung muss die globale Cutover-Schreibsperre aktiviert werden.'
            );

            $writesDisabled = ! config('invoicing.writes_enabled') && ! config('dunning.writes_enabled');
            $checks[] = $this->check(
                'Schreibfunktionen deaktiviert',
                $writesDisabled,
                $writesDisabled
                    ? 'Rechnungsschreiben und Mahnwesen sind deaktiviert.'
                    : 'Vor PostgreSQL-Umschaltung müssen INVOICE_WRITES_ENABLED=false und DUNNING_WRITES_ENABLED=false gesetzt sein.'
            );
        }

        foreach (self::DATABASES as $database => $cfg) {
            if ($target === 'postgres') {
                $checks[] = $this->profileCheck($database.' PostgreSQL-Profil', $cfg['pg_profile'], 'postgres');
                $checks[] = $this->profileCheck($database.' SQL-Server-Rückfallprofil', $cfg['sql_profile'], 'sqlserver');
            } else {
                $checks[] = $this->profileCheck($database.' SQL-Server-Profil', $cfg['sql_profile'], 'sqlserver');
            }
        }

        foreach (self::DATABASES as $database => $cfg) {
            $connection = $target === 'postgres' ? $cfg['pgsql'] : $cfg['mssql'];
            $checks[] = $this->connectionCheck($database.' '.strtoupper($target), $connection);
        }

        if ($target === 'postgres') {
            foreach (self::DATABASES as $database => $cfg) {
                $checks[] = $this->compatibilityViewCheck($database, $cfg['pgsql'], $cfg['compat_views']);
                foreach ($cfg['parity'] as $table) {
                    $checks[] = $this->parityCheck($database, $table, $cfg['mssql'], $cfg['pgsql']);
                }
            }
        }

        return [
            'ready' => collect($checks)->every(fn (array $check) => $check['ok']),
            'checks' => $checks,
        ];
    }

    public function switchAll(string $target, string $actor): array
    {
        $preflight = $this->preflight($target);
        if (! $preflight['ready']) {
            throw new RuntimeException('Backend-Umschaltung blockiert: Mindestens eine Schutzprüfung ist fehlgeschlagen.');
        }

        DB::transaction(function () use ($target, $actor) {
            foreach (array_keys(self::DATABASES) as $database) {
                AdminDatabaseBackendState::updateOrCreate(
                    ['database' => $database],
                    [
                        'backend' => $target,
                        'updated_by' => $actor,
                        'switched_at' => now(),
                    ]
                );
            }
        });

        Log::warning('JANUS database backend switched', [
            'target' => $target,
            'databases' => array_keys(self::DATABASES),
            'actor' => $actor,
        ]);

        return $preflight;
    }

    private function profileCheck(string $label, string $key, string $type): array
    {
        $profile = AdminConnectionProfile::query()->where('key', $key)->first();
        $ok = $profile
            && $profile->type === $type
            && $profile->active
            && $profile->last_test_status === 'ok';

        return $this->check(
            $label,
            (bool) $ok,
            $ok
                ? 'Profil aktiv und zuletzt erfolgreich getestet.'
                : 'Profil fehlt, ist inaktiv, hat den falschen Typ oder wurde nicht erfolgreich getestet.'
        );
    }

    private function connectionCheck(string $label, string $connection): array
    {
        try {
            DB::connection($connection)->select('SELECT 1');
            return $this->check($label.' erreichbar', true, 'Live-Verbindung erfolgreich.');
        } catch (Throwable $e) {
            return $this->check($label.' erreichbar', false, $this->safeError($e));
        }
    }

    private function compatibilityViewCheck(string $database, string $connection, int $expected): array
    {
        try {
            $row = DB::connection($connection)->selectOne(
                "SELECT COUNT(*) AS count FROM information_schema.views WHERE table_schema = 'janus_compat'"
            );
            $count = (int) ($row->count ?? 0);
            return $this->check(
                $database.' Compatibility-Views',
                $count === $expected,
                $count.' von '.$expected.' erwarteten Views vorhanden.'
            );
        } catch (Throwable $e) {
            return $this->check($database.' Compatibility-Views', false, $this->safeError($e));
        }
    }

    private function parityCheck(string $database, string $table, string $mssql, string $pgsql): array
    {
        try {
            $sqlCount = (int) DB::connection($mssql)->table($table)->count();
            $pgCount = (int) DB::connection($pgsql)->table($table)->count();
            return $this->check(
                $database.'.'.$table.' Parität',
                $sqlCount === $pgCount,
                'MSSQL='.$sqlCount.', PostgreSQL='.$pgCount
            );
        } catch (Throwable $e) {
            return $this->check($database.'.'.$table.' Parität', false, $this->safeError($e));
        }
    }

    private function check(string $label, bool $ok, string $message): array
    {
        return ['label' => $label, 'ok' => $ok, 'message' => $message];
    }

    private function safeError(Throwable $e): string
    {
        return 'Prüfung fehlgeschlagen: '.mb_substr($e->getMessage(), 0, 300);
    }
}
