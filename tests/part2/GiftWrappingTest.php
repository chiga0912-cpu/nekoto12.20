<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/WorkshopOrderTestCase.php';

final class GiftWrappingTest extends WorkshopOrderTestCase
{
    public static function orders(): array
    {
        return [
            'G1 乾麺1点・包装あり' => [1, true, 1080, 330, 2290],
            'G2 乾麺1点・包装なし' => [1, false, 1080, 0, 1960],
            'G3 乾麺3点・包装あり' => [3, true, 3240, 330, 4450],
        ];
    }

    #[DataProvider('orders')]
    public function testWrappingIsChargedOncePerOrder(int $quantity, bool $wrap, int $subtotal, int $fee, int $total): void
    {
        $order = $this->placeOrder([1 => $quantity], $wrap);
        $confirmation = orderConfirmation(1, $order);

        self::assertSame($subtotal, (int) $order['subtotal']);
        self::assertSame(880, (int) $order['shipping']);
        self::assertSame($fee, $confirmation['total'] - $subtotal - 880, '包装料');
        self::assertSame($total, $confirmation['total']);
        self::assertSame(dummyPayment($order['checkout_key'], $total), $order['payment_reference']);
    }
}
