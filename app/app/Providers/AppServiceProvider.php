<?php

namespace App\Providers;

use App\Models\AdminConnectionProfile;
use App\Models\AdminDatabaseBackendState;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        try {
            if (Schema::hasTable('admin_connection_profiles')) {
                foreach (AdminConnectionProfile::where('active', true)->where('last_test_status', 'ok')->get() as $profile) {
                    $this->applyAdminConnection($profile);
                }
            }
        } catch (Throwable $e) {
            report($e);
            // Environment configuration remains the safe fallback if the app DB is unavailable.
        }

        $this->prepareDatabaseAliases();
        $this->applyStoredDatabaseBackendOverrides();
        $this->applyDatabaseBackendRouting();
    }

    private function applyStoredDatabaseBackendOverrides(): void
    {
        try {
            if (! Schema::hasTable('admin_database_backend_states')) {
                return;
            }

            $states = AdminDatabaseBackendState::query()->get(['database', 'backend']);
        } catch (Throwable $e) {
            report($e);
            return;
        }

        foreach ($states as $state) {
            if (! in_array($state->database, ['accountings', 'domains', 'topsnetdb_safe'], true)) {
                continue;
            }
            if (! in_array($state->backend, ['sqlserver', 'postgres'], true)) {
                throw new \RuntimeException("Ungültiges gespeichertes JANUS-DB-Backend für {$state->database}: {$state->backend}");
            }

            config(["janus_database.backend.{$state->database}" => $state->backend]);
        }
    }

    private function prepareDatabaseAliases(): void
    {
        $aliases = [
            'sqlsrv_accountings' => 'mssql_accountings',
            'sqlsrv_domains' => 'mssql_domains',
            'sqlsrv_topsnetdb_safe' => 'mssql_topsnetdb_safe',
        ];

        foreach ($aliases as $source => $alias) {
            config(["database.connections.{$alias}" => config("database.connections.{$source}")]);
        }
    }

    private function applyDatabaseBackendRouting(): void
    {
        $routes = [
            'accountings' => ['logical' => 'sqlsrv_accountings', 'pgsql' => 'pgsql_accountings'],
            'domains' => ['logical' => 'sqlsrv_domains', 'pgsql' => 'pgsql_domains'],
            'topsnetdb_safe' => ['logical' => 'sqlsrv_topsnetdb_safe', 'pgsql' => 'pgsql_topsnetdb_safe'],
        ];

        foreach ($routes as $database => $route) {
            $backend = config("janus_database.backend.{$database}", 'sqlserver');

            if ($backend === 'sqlserver') {
                continue;
            }

            if ($backend !== 'postgres') {
                throw new \RuntimeException("Ungültiges JANUS-DB-Backend für {$database}: {$backend}");
            }

            config([
                "database.connections.{$route['logical']}" => config("database.connections.{$route['pgsql']}"),
            ]);
        }
    }

    private function applyAdminConnection(AdminConnectionProfile $profile): void
    {
        $databaseMap = [
            'sql.accountings' => ['connection' => 'sqlsrv_accountings', 'type' => 'sqlserver', 'default_port' => 1433],
            'sql.domains' => ['connection' => 'sqlsrv_domains', 'type' => 'sqlserver', 'default_port' => 1433],
            'sql.topsnetdb_safe' => ['connection' => 'sqlsrv_topsnetdb_safe', 'type' => 'sqlserver', 'default_port' => 1433],
            'pgsql.accountings' => ['connection' => 'pgsql_accountings', 'type' => 'postgres', 'default_port' => 5432],
            'pgsql.domains' => ['connection' => 'pgsql_domains', 'type' => 'postgres', 'default_port' => 5432],
            'pgsql.topsnetdb_safe' => ['connection' => 'pgsql_topsnetdb_safe', 'type' => 'postgres', 'default_port' => 5432],
        ];

        if (isset($databaseMap[$profile->key])) {
            $target = $databaseMap[$profile->key];
            if ($profile->type !== $target['type']) {
                return;
            }

            $connection = $target['connection'];
            config([
                "database.connections.{$connection}.host" => $profile->host,
                "database.connections.{$connection}.port" => $profile->port ?: $target['default_port'],
                "database.connections.{$connection}.database" => $profile->database,
                "database.connections.{$connection}.username" => $profile->username,
                "database.connections.{$connection}.password" => $profile->secret,
            ]);
            return;
        }

        if ($profile->key === 'smtp.primary' && $profile->type === 'smtp') {
            $encryption = $profile->options['encryption'] ?? (($profile->options['tls'] ?? false) ? 'smtps' : 'starttls');
            $authentication = $profile->options['authentication'] ?? 'credentials';
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $profile->host,
                'mail.mailers.smtp.port' => $profile->port ?: ($encryption === 'smtps' ? 465 : 587),
                'mail.mailers.smtp.username' => $authentication === 'none' ? null : $profile->username,
                'mail.mailers.smtp.password' => $authentication === 'none' ? null : $profile->secret,
                'mail.mailers.smtp.scheme' => $encryption === 'smtps' ? 'smtps' : null,
                'mail.mailers.smtp.auto_tls' => $encryption !== 'none',
                'mail.from.address' => $profile->options['from_address'] ?? $profile->username,
                'mail.from.name' => $profile->options['from_name'] ?? 'DB-Webapp',
            ]);
            return;
        }

        if (in_array($profile->key, ['storage.midas', 'storage.rechnungen'], true) && $profile->type === 'filesystem') {
            $disk = $profile->key === 'storage.midas' ? 'midas' : 'rechnungen';
            config([
                "filesystems.disks.{$disk}.driver" => 'local',
                "filesystems.disks.{$disk}.root" => $profile->host,
                "filesystems.disks.{$disk}.throw" => true,
            ]);
            return;
        }

        config(["services.admin_connections.{$profile->key}" => [
            'type' => $profile->type,
            'host' => $profile->host,
            'port' => $profile->port,
            'database' => $profile->database,
            'username' => $profile->username,
            'secret' => $profile->secret,
            'options' => $profile->options,
        ]]);
    }
}
