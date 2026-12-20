<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../part2/WorkshopOrderTestCase.php';

final class ChilledDeliveryTest extends WorkshopOrderTestCase
{
    public static function baskets(): array
    {
        return [
            'K1 生うどん' => [[3 => 1], '', 1620, 0, 880, 330, 2830],
            'K2 生うどんと手袋' => [[3 => 1, 9 => 1], '', 6020, 0, 0, 330, 6350],
            'K3 乾麺' => [[1 => 1], '', 1080, 0, 880, 0, 1960],
            'K4 生うどん2点' => [[3 => 2], '', 3240, 0, 880, 330, 4450],
            'K5 生うどんとクーポン' => [[3 => 1], 'SANUKI10', 1620, 162, 880, 330, 2668],
        ];
    }

    #[DataProvider('baskets')]
    public function testChilledDeliveryFee(array $cart, string $coupon, int $subtotal, int $discount, int $shipping, int $coldFee, int $total): void
    {
        $order = $this->checkout($cart, $coupon);
        $paid = orderConfirmation(1, $order)['total'];
        self::assertSame($total, $paid, 'お支払い合計');
        self::assertSame($subtotal, (int) $order['subtotal'], '税込商品合計');
        self::assertSame($shipping, (int) $order['shipping'], '通常送料');

        // 同じ買い物をすべて常温として確定し、差額からクール便の料金を確かめる。
        query('UPDATE products SET chilled=0');
        $roomTemperature = $this->checkout($cart, $coupon);
        $roomTotal = orderConfirmation(1, $roomTemperature)['total'];
        self::assertSame($coldFee, $paid - $roomTotal, 'クール便料金');
        self::assertSame($discount, $subtotal - ($roomTotal - $roomTemperature['shipping']), '商品からの値引き額');
    }

    private function checkout(array $cart, string $coupon): array
    {
        $id = createOrder(1, $cart, bin2hex(random_bytes(16)), cartSignature(cartRows($cart)), '架空のお届け先', '', '', false, $coupon);
        return query('SELECT * FROM orders WHERE id=?', [$id])->fetch();
    }
}
