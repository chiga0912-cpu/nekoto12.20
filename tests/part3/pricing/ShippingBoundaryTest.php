<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../src/pricing.php';

final class ShippingBoundaryTest extends TestCase
{
    public function testShippingCosts880YenOneYenBelowThreshold(): void
    {
        self::assertSame(880, shippingFee(4999));
    }

    public function testShippingIsFreeAtThreshold(): void
    {
        self::assertSame(0, shippingFee(5000));
    }
}
