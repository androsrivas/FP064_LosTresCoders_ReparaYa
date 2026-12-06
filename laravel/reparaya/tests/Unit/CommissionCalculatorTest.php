<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CommissionCalculator;
use PHPUnit\Framework\TestCase;

final class CommissionCalculatorTest extends TestCase
{
    public function test_calculates_commission_rounding_half_cent_up(): void
    {
        $this->assertSame('20.00', CommissionCalculator::amount('200.00', '10.00'));
        $this->assertSame('4.38', CommissionCalculator::amount('35.00', '12.50')); // 4,375 -> 4,38
        $this->assertSame('0.51', CommissionCalculator::amount('10.10', '5.00')); // 0,505 -> 0,51
        $this->assertSame('0.00', CommissionCalculator::amount('0.00', '15.00'));
    }
}
