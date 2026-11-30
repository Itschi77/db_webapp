<?php

namespace Tests\Unit;

use App\Support\LegacyDbDate;
use Tests\TestCase;

class LegacyDbDateTest extends TestCase
{
    public function test_postgresql_offset_is_treated_as_legacy_wall_clock(): void
    {
        $date = LegacyDbDate::parse('2026-09-01 00:00:00+02');

        $this->assertSame('2026-09-01 00:00:00', $date->format('Y-m-d H:i:s'));
        $this->assertSame('UTC', $date->timezoneName);
    }

    public function test_sql_server_naive_value_keeps_same_wall_clock(): void
    {
        $date = LegacyDbDate::parse('2026-09-01 00:00:00.000');

        $this->assertSame('2026-09-01 00:00:00', $date->format('Y-m-d H:i:s'));
        $this->assertSame('UTC', $date->timezoneName);
    }

    public function test_explicit_business_timezone_is_preserved_without_offset_shift(): void
    {
        $date = LegacyDbDate::parse('2026-07-01 12:30:00+02', 'Europe/Berlin');

        $this->assertSame('2026-07-01 12:30:00', $date->format('Y-m-d H:i:s'));
        $this->assertSame('Europe/Berlin', $date->timezoneName);
    }
}
