<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class LegacyDbDate
{
    /**
     * SQL Server datetime/smalldatetime values are timezone-naive wall-clock
     * values. pgloader imported them as timestamptz. For application parity,
     * ignore a PostgreSQL offset suffix and interpret the wall-clock portion
     * in the same timezone JANUS historically used for the given call.
     */
    public static function parse(mixed $value, ?string $timezone = null): CarbonImmutable
    {
        $timezone ??= (string) config('app.timezone', 'UTC');

        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::createFromFormat(
                'Y-m-d H:i:s.u',
                $value->format('Y-m-d H:i:s.u'),
                $timezone,
            );
        }

        $raw = trim((string) $value);

        if (preg_match(
            '/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}:\d{2}(?:\.\d+)?)(?:Z|[+-]\d{2}(?::?\d{2})?)$/',
            $raw,
            $match,
        )) {
            return CarbonImmutable::parse($match[1].' '.$match[2], $timezone);
        }

        return CarbonImmutable::parse($raw, $timezone);
    }
}
