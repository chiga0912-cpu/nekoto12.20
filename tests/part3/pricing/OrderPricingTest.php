<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../../part2/WorkshopOrderTestCase.php';

final class OrderPricingTest extends WorkshopOrderTestCase
{
    public static function baskets(): array
    {
        return [
            'T1 地酒' => [[7 => 1], 2200, 880, 3080],
            'T2 醤油' => [[5 => 1], 864, 880, 1744],
            'T3 和三盆1点' => [[6 => 1], 1382, 880, 2262],
            'T4 和三盆3点' => [[6 => 3], 4146, 880, 5026],
            'T5 手袋と醤油' => [[9 => 1, 5 => 1], 5264, 0, 5264],
            'T6 オリーブオイルと地酒' => [[4 => 1, 7 => 1], 4792, 880, 5672],
        ];
    }

    #[DataProvider('baskets')]
    public function testOrderTotals(array $cart, int $subtotal, int $shipping, int $total): void
    {
        $order = $this->placeOrder($cart);
        self::assertSame($total, orderConfirmation(1, $order)['total'], 'お支払い合計');
        self::assertSame($subtotal, (int) $order['subtotal']);
        self::assertSame($shipping, (int) $order['shipping']);
        self::assertSame(dummyPayment($order['checkout_key'], $total), $order['payment_reference']);
    }
}
