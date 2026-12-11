<?php

namespace App\Support;

class CaseInsensitiveSearch
{
    public static function whereLike(
        $query,
        string $column,
        string $pattern,
        string $boolean = 'and',
        bool $not = false,
    ) {
        $connection = $query->getConnection();
        $grammar = $connection->getQueryGrammar();
        $wrapped = $grammar->wrap($column);
        $driver = $connection->getDriverName();

        $expr = $driver === 'pgsql'
            ? "LOWER(CAST($wrapped AS TEXT))"
            : "LOWER(CAST($wrapped AS NVARCHAR(MAX)))";

        return $query->whereRaw(
            $expr.' '.($not ? 'NOT LIKE' : 'LIKE').' ?',
            [mb_strtolower($pattern)],
            $boolean,
        );
    }
}
