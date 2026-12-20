<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/pricing.php';
use PHPUnit\Framework\TestCase;

final class PricingTest extends TestCase
{
    public function testFoodUnitPrice(): void
    {
        self::assertSame(1080, unitPrice(1000, '食品'));
    }

    public function testCraftUnitPrice(): void
    {
        self::assertSame(2750, unitPrice(2500, '雑貨'));
    }

    public function testRegularShipping(): void
    {
        self::assertSame(880, shippingFee(1080));
    }
}
