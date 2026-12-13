<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class FormattingTest extends TestCase
{
    public function test_rupiah(): void
    {
        $this->assertSame('Rp1.500.000', rupiah(1500000));
        $this->assertSame('Rp1.500.000', rupiah('1500000.00'));
        $this->assertSame('Rp2.500,50', rupiah(2500.5));
        $this->assertSame('-Rp75.000', rupiah(-75000));
        $this->assertSame('Rp0', rupiah(null));
    }

    public function test_percent(): void
    {
        $this->assertSame('27,6%', percent(27.6));
        $this->assertSame('44%', percent(44.0));
        $this->assertSame('-12,5%', percent(-12.5));
        $this->assertSame('100%', percent(100));
        $this->assertSame('N/A', percent(null));
    }

    public function test_format_date(): void
    {
        $this->assertSame('05/12/2026', format_date('2026-12-05'));
        $this->assertSame('', format_date(null));
    }
}
