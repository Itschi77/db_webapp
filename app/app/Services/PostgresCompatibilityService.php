<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresCompatibilityService
{
    private const DATABASES = [
        'accountings' => ['mssql' => 'mssql_accountings', 'pgsql' => 'pgsql_accountings'],
        'domains' => ['mssql' => 'mssql_domains', 'pgsql' => 'pgsql_domains'],
        'topsnetdb_safe' => ['mssql' => 'mssql_topsnetdb_safe', 'pgsql' => 'pgsql_topsnetdb_safe'],
    ];

    public function rebuild(?string $database = null): array
    {
        $targets = $database ? [$database] : array_keys(self::DATABASES);
        $result = [];

        foreach ($targets as $name) {
            if (! isset(self::DATABASES[$name])) {
                throw new RuntimeException("Unbekannte Datenbank: {$name}");
            }

            $result[$name] = $this->rebuildDatabase($name);
        }

        return $result;
    }

    public function parity(?string $database = null): array
    {
        $sets = [
            'accountings' => [
                'tblAuftrag', 'tblAuftragPos', 'tblRechnung', 'tblAnbindungen',
                'tblProdukt', 'tblPort', 'tblStaffelgruppe',
            ],
            'domains' => [
                'tblDomains', 'tblDomainKonditionen', 'tblDomainEintraege',
                'tblAllgemeineDomain', 'tblDomainAuftrag',
            ],
            'topsnetdb_safe' => [
                'tblKunde', 'tblAnsprechpartner', 'tblProjekt', 'tblArbeitszeit',
                'tblBranchen', 'tblMitarbeiter',
            ],
        ];

        $targets = $database ? [$database] : array_keys($sets);
        $result = [];

        foreach ($targets as $name) {
            if (! isset(self::DATABASES[$name], $sets[$name])) {
                throw new RuntimeException("Unbekannte Datenbank: {$name}");
            }

            $connections = self::DATABASES[$name];

            foreach ($sets[$name] as $table) {
                $mssqlCount = DB::connection($connections['mssql'])->table($table)->count();
                // Deliberately use the original MSSQL spelling. janus_compat must
                // make exactly this JANUS-style access work on PostgreSQL.
                $pgsqlCount = DB::connection($connections['pgsql'])->table($table)->count();

                $result[$name][$table] = [
                    'mssql' => $mssqlCount,
                    'pgsql' => $pgsqlCount,
                    'match' => $mssqlCount === $pgsqlCount,
                ];
            }
        }

        return $result;
    }

    private function rebuildDatabase(string $name): array
    {
        $connections = self::DATABASES[$name];
        $mssql = DB::connection($connections['mssql']);
        $pgsql = DB::connection($connections['pgsql']);

        $sourceColumns = $mssql->select(<<<'SQL'
SELECT
    c.TABLE_NAME AS table_name,
    c.COLUMN_NAME AS column_name,
    c.ORDINAL_POSITION AS ordinal_position
FROM INFORMATION_SCHEMA.COLUMNS c
JOIN INFORMATION_SCHEMA.TABLES t
  ON t.TABLE_SCHEMA = c.TABLE_SCHEMA
 AND t.TABLE_NAME = c.TABLE_NAME
WHERE c.TABLE_SCHEMA = 'dbo'
  AND t.TABLE_TYPE = 'BASE TABLE'
  AND c.TABLE_NAME NOT IN ('dtproperties', 'sysdiagrams')
ORDER BY c.TABLE_NAME, c.ORDINAL_POSITION
SQL);

        $targetColumns = $pgsql->select(<<<'SQL'
SELECT
    table_name,
    column_name,
    ordinal_position
FROM information_schema.columns
WHERE table_schema = 'dbo'
ORDER BY table_name, ordinal_position
SQL);

        $targetByTable = [];
        foreach ($targetColumns as $column) {
            $targetByTable[$this->fold($column->table_name)][$this->fold($column->column_name)] = $column->column_name;
        }

        $sourceByTable = [];
        foreach ($sourceColumns as $column) {
            $sourceByTable[$column->table_name][] = $column;
        }

        $pgsql->unprepared('DROP SCHEMA IF EXISTS janus_compat CASCADE');
        $pgsql->unprepared('CREATE SCHEMA janus_compat');

        $views = 0;
        $columns = 0;

        foreach ($sourceByTable as $sourceTable => $sourceTableColumns) {
            $tableKey = $this->fold($sourceTable);
            if (! isset($targetByTable[$tableKey])) {
                throw new RuntimeException("PostgreSQL-Basistabelle fehlt für dbo.{$sourceTable}");
            }

            $targetTable = $this->findTargetTableName($targetColumns, $sourceTable);
            $select = [];

            foreach ($sourceTableColumns as $sourceColumn) {
                $columnKey = $this->fold($sourceColumn->column_name);
                $targetColumn = $targetByTable[$tableKey][$columnKey] ?? null;

                if ($targetColumn === null) {
                    throw new RuntimeException(
                        "PostgreSQL-Spalte fehlt für dbo.{$sourceTable}.{$sourceColumn->column_name}"
                    );
                }

                $select[] = $this->quote($targetColumn).' AS '.$this->quote($sourceColumn->column_name);
                $columns++;
            }

            $sql = sprintf(
                'CREATE VIEW janus_compat.%s AS SELECT %s FROM dbo.%s',
                $this->quote($sourceTable),
                implode(', ', $select),
                $this->quote($targetTable),
            );

            $pgsql->unprepared($sql);
            $views++;
        }

        if ($name === 'accountings') {
            $this->restoreAccountingsIdentityParity($pgsql);
        }

        return ['views' => $views, 'columns' => $columns];
    }

    private function restoreAccountingsIdentityParity($pgsql): void
    {
        foreach ([
            ['table' => 'tblauftrag', 'column' => 'intaufnr', 'sequence' => 'tblauftrag_intaufnr_seq'],
            ['table' => 'tblauftragpos', 'column' => 'intid', 'sequence' => 'tblauftragpos_intid_seq'],
        ] as $cfg) {
            $row = $pgsql->selectOne(
                'SELECT COALESCE(MAX('.$cfg['column'].'), 0) AS max_id FROM dbo.'.$cfg['table']
            );
            $max = (int) ($row->max_id ?? 0);
            $next = $max % 2 === 0 ? $max + 2 : $max + 1;

            $pgsql->unprepared(
                'ALTER SEQUENCE dbo.'.$cfg['sequence'].' INCREMENT BY 2 RESTART WITH '.$next
            );
        }
    }

    private function findTargetTableName(array $targetColumns, string $sourceTable): string
    {
        $wanted = $this->fold($sourceTable);

        foreach ($targetColumns as $column) {
            if ($this->fold($column->table_name) === $wanted) {
                return $column->table_name;
            }
        }

        throw new RuntimeException("Keine PostgreSQL-Tabelle für {$sourceTable} gefunden.");
    }

    private function fold(string $value): string
    {
        return function_exists('mb_strtolower')
            ? mb_strtolower($value, 'UTF-8')
            : strtolower($value);
    }

    private function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
