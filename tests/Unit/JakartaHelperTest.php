<?php

namespace Tests\Unit;

use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class JakartaHelperTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_jkt_converts_utc_datetime_to_asia_jakarta(): void
    {
        $utc = Carbon::create(2026, 12, 3, 18, 30, 0, 'UTC');

        $converted = jkt($utc);

        $this->assertNotNull($converted);
        $this->assertSame('Asia/Jakarta', $converted->timezoneName);
        $this->assertSame('2026-12-04 01:30:00', $converted->format('Y-m-d H:i:s'));
    }

    public function test_jkt_converts_utc_string_to_asia_jakarta(): void
    {
        $converted = jkt('2026-12-03 17:00:00');

        $this->assertNotNull($converted);
        $this->assertSame('Asia/Jakarta', $converted->timezoneName);
        $this->assertSame('2026-12-04 00:00:00', $converted->format('Y-m-d H:i:s'));
    }

    public function test_jkt_returns_null_for_null_input(): void
    {
        $this->assertNull(jkt(null));
        $this->assertNull(jkt(''));
    }

    public function test_jkt_today_uses_asia_jakarta_date_boundary(): void
    {
        // 2026-12-03 18:00:00 UTC is already 2026-12-04 01:00:00 WIB
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 18, 0, 0, 'UTC'));

        $today = jkt_today();

        $this->assertSame('Asia/Jakarta', $today->timezoneName);
        $this->assertSame('2026-12-04', $today->toDateString());
        $this->assertSame('00:00:00', $today->format('H:i:s'));
    }
}
