<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_parse_accepts_valid_rupiah_strings_and_integers(): void
    {
        $this->assertSame(0, Money::parse(0));
        $this->assertSame(0, Money::parse('0'));
        $this->assertSame(0, Money::parse('Rp0'));
        $this->assertSame(0, Money::parse('000'));
        $this->assertSame(1_250_000, Money::parse(1_250_000));
        $this->assertSame(1_250_000, Money::parse('1250000'));
        $this->assertSame(1_250_000, Money::parse('1.250.000'));
        $this->assertSame(1_250_000, Money::parse('Rp1.250.000'));
        $this->assertSame(75_500, Money::parse('Rp 75.500'));
        $this->assertSame(75_500, Money::parse('rp. 75.500'));
        $this->assertSame(Money::MAX, Money::parse(Money::MAX));
        $this->assertSame(9_999_999_999, Money::parse('9.999.999.999'));
    }

    public function test_parse_rejects_invalid_negative_float_and_over_limit_inputs(): void
    {
        $this->assertNull(Money::parse(null));
        $this->assertNull(Money::parse(''));
        $this->assertNull(Money::parse('   '));
        $this->assertNull(Money::parse('Rp'));
        $this->assertNull(Money::parse(-1));
        $this->assertNull(Money::parse('-100'));
        $this->assertNull(Money::parse('-1.000'));
        $this->assertNull(Money::parse(12.5));
        $this->assertNull(Money::parse(1000.0));
        $this->assertNull(Money::parse('12,50'));
        $this->assertNull(Money::parse('1.250.000,00'));
        $this->assertNull(Money::parse('1.25.000'));
        $this->assertNull(Money::parse('1234.567'));
        $this->assertNull(Money::parse('10.000.000.000'));
        $this->assertNull(Money::parse(10_000_000_000));
        $this->assertNull(Money::parse('99999999999'));
        $this->assertNull(Money::parse('abc'));
        $this->assertNull(Money::parse('100rb'));
        $this->assertNull(Money::parse(true));
        $this->assertNull(Money::parse(false));
        $this->assertNull(Money::parse(['1000']));
    }

    public function test_format_plain_and_compact_outputs(): void
    {
        $this->assertSame('Rp0', Money::format(0));
        $this->assertSame('Rp0', Money::format(null));
        $this->assertSame('Rp1.250.000', Money::format(1_250_000));
        $this->assertSame('Rp9.999.999.999', Money::format(Money::MAX));

        $this->assertSame('0', Money::plain(0));
        $this->assertSame('1.250.000', Money::plain(1_250_000));

        $this->assertSame('Rp500', Money::compact(500));
        $this->assertSame('Rp900rb', Money::compact(900_000));
        $this->assertSame('Rp1,5jt', Money::compact(1_500_000));
        $this->assertSame('Rp2jt', Money::compact(2_000_000));
        $this->assertSame('Rp2,5mi', Money::compact(2_500_000_000));
    }
}
