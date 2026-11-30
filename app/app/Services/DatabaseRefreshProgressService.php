<?php

namespace App\Services;

use App\Models\AdminDatabaseRefreshRun;
use Illuminate\Support\Facades\DB;
use Throwable;

class DatabaseRefreshProgressService
{
    private const DATABASES = [
        'domains' => ['mssql' => 'mssql_domains', 'pgsql' => 'pgsql_domains'],
        'accountings' => ['mssql' => 'mssql_accountings', 'pgsql' => 'pgsql_accountings'],
        'topsnetdb_safe' => ['mssql' => 'mssql_topsnetdb_safe', 'pgsql' => 'pgsql_topsnetdb_safe'],
    ];

    private const ORDER = ['domains', 'accountings', 'topsnetdb_safe'];

    public function snapshot(): array
    {
        $run = AdminDatabaseRefreshRun::query()->latest('id')->first();
        $rows = [];

        foreach (self::DATABASES as $database => $cfg) {
            try {
                $source = DB::connection($cfg['mssql'])->selectOne(
                    "SELECT COALESCE(SUM(p.rows),0) AS n
                     FROM sys.tables t
                     JOIN sys.partitions p
                       ON p.object_id=t.object_id
                      AND p.index_id IN (0,1)"
                );
                $targetRows = $this->currentTargetRows($cfg['pgsql']);

                $rows[$database] = [
                    'source_rows' => (int) ($source->n ?? 0),
                    'target_rows' => $targetRows,
                    'percent' => 0.0,
                    'state' => 'idle',
                    'error' => null,
                ];
            } catch (Throwable $e) {
                $rows[$database] = [
                    'source_rows' => 0,
                    'target_rows' => 0,
                    'percent' => 0.0,
                    'state' => 'error',
                    'error' => mb_substr($e->getMessage(), 0, 300),
                ];
            }
        }

        if (! $run) {
            return ['run' => null, 'databases' => $rows, 'updated_at' => now()->toIso8601String()];
        }

        $scope = $run->scope;
        $selected = $scope === 'all' ? self::ORDER : [$scope];

        if ($run->status === 'succeeded') {
            foreach ($selected as $database) {
                if (isset($rows[$database])) {
                    $rows[$database]['state'] = 'done';
                    $rows[$database]['percent'] = 100.0;
                }
            }
        } elseif ($run->status === 'failed') {
            foreach ($selected as $database) {
                if (isset($rows[$database])) {
                    $rows[$database]['state'] = 'failed';
                    $rows[$database]['percent'] = $this->rowPercent($rows[$database]);
                }
            }
        } else {
            $active = $this->activeDatabaseFromRemote();

            foreach ($selected as $database) {
                if (! isset($rows[$database])) {
                    continue;
                }

                if ($run->status === 'queued') {
                    $rows[$database]['state'] = 'pending';
                    $rows[$database]['percent'] = 0.0;
                    continue;
                }

                if ($active === $database) {
                    $rows[$database]['state'] = 'running';
                    $rows[$database]['percent'] = min(99.5, $this->rowPercent($rows[$database]));
                    continue;
                }

                if ($scope === 'all' && $active !== null) {
                    $dbIndex = array_search($database, self::ORDER, true);
                    $activeIndex = array_search($active, self::ORDER, true);
                    if ($dbIndex !== false && $activeIndex !== false && $dbIndex < $activeIndex) {
                        $rows[$database]['state'] = 'done';
                        $rows[$database]['percent'] = 100.0;
                    } else {
                        $rows[$database]['state'] = 'pending';
                        $rows[$database]['percent'] = 0.0;
                    }
                } else {
                    $rows[$database]['state'] = 'pending';
                    $rows[$database]['percent'] = 0.0;
                }
            }
        }

        return [
            'run' => [
                'id' => $run->id,
                'scope' => $run->scope,
                'status' => $run->status,
                'started_at' => optional($run->started_at)->toIso8601String(),
                'finished_at' => optional($run->finished_at)->toIso8601String(),
                'message' => $run->message,
            ],
            'databases' => $rows,
            'updated_at' => now()->toIso8601String(),
        ];
    }

    private function currentTargetRows(string $connection): int
    {
        $copyRows = DB::connection($connection)->select(
            "SELECT c.relname, p.tuples_processed
             FROM pg_stat_progress_copy p
             JOIN pg_class c ON c.oid = p.relid
             JOIN pg_namespace n ON n.oid = c.relnamespace
             WHERE n.nspname = 'dbo'"
        );

        $activeNames = array_values(array_unique(array_map(
            fn ($row) => (string) $row->relname,
            $copyRows
        )));

        $query = "SELECT COALESCE(SUM(n_live_tup),0)::bigint AS n
                  FROM pg_stat_user_tables
                  WHERE schemaname = 'dbo'";
        $bindings = [];

        if ($activeNames !== []) {
            $placeholders = implode(',', array_fill(0, count($activeNames), '?'));
            $query .= " AND relname NOT IN ({$placeholders})";
            $bindings = $activeNames;
        }

        $committed = DB::connection($connection)->selectOne($query, $bindings);
        $inProgress = array_sum(array_map(
            fn ($row) => (int) $row->tuples_processed,
            $copyRows
        ));

        return (int) ($committed->n ?? 0) + $inProgress;
    }

    private function rowPercent(array $row): float
    {
        $source = max(0, (int) ($row['source_rows'] ?? 0));
        $target = max(0, (int) ($row['target_rows'] ?? 0));

        if ($source === 0) {
            return $target === 0 ? 100.0 : 0.0;
        }

        return round(min(100, ($target / $source) * 100), 1);
    }

    private function activeDatabaseFromRemote(): ?string
    {
        try {
            $status = app(JanusDbRefreshService::class)->status();
            $out = $status['output'] ?? '';

            if (preg_match('/accountings\/refresh-accountings\.sh|accountings-data-only\.load/', $out)) {
                return 'accountings';
            }
            if (preg_match('/domains\/refresh-domains\.sh|domains-data-only\.load/', $out)) {
                return 'domains';
            }
            if (preg_match('/topsnetdb_safe\/refresh-topsnetdb_safe\.sh|topsnetdb_safe-data-only\.load/', $out)) {
                return 'topsnetdb_safe';
            }
        } catch (Throwable) {
        }

        return null;
    }
}
