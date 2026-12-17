<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_decimal_amounts_parse_to_integer_cents_without_floats(): void
    {
        $this->assertSame(475, Money::parseToCents('4.75'));
        $this->assertSame(475, Money::parseToCents('4,75'));
        $this->assertSame(123456, Money::parseToCents('€1,234.56'));
        $this->assertSame(1250, Money::parseToCents('12.5'));
        $this->assertSame(1, Money::parseToCents('0.01'));
    }

    public function test_invalid_amount_formats_return_null(): void
    {
        $this->assertNull(Money::parseToCents('abc'));
        $this->assertNull(Money::parseToCents('1.234'));
        $this->assertNull(Money::parseToCents('-1.00'));
        $this->assertNull(Money::parseToCents(''));
    }

    public function test_integer_cents_format_as_euro_amounts(): void
    {
        $this->assertSame('€1,234.56', Money::format(123456));
        $this->assertSame('€4.75', Money::format(475));
        $this->assertSame('€0.00', Money::format(0));
    }
}
