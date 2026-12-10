<?php

namespace Tests\Unit;

use App\Domain\Billing\InvoiceService;
use PHPUnit\Framework\TestCase;

class CommissionTest extends TestCase
{
    public function test_commission_is_rounded_to_the_nearest_franc(): void
    {
        $this->assertSame(150_000, InvoiceService::commission(1_000_000, 1500));
        $this->assertSame(1_875, InvoiceService::commission(12_499, 1500)); // 1874,85 → 1875
        $this->assertSame(1_874, InvoiceService::commission(12_496, 1500)); // 1874,40 → 1874
        $this->assertSame(-1_875, InvoiceService::commission(-12_499, 1500));
        $this->assertSame(0, InvoiceService::commission(0, 1500));
    }
}
