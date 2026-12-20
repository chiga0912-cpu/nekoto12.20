<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../part2/WorkshopOrderTestCase.php';

final class CouponTest extends WorkshopOrderTestCase
{
    public static function baskets(): array
    {
        return [
            'C1 乾麺2点とオリーブオイル' => [[1 => 2, 4 => 1], false, 4752, 475, 880, 0, 5157],
            'C2 地酒と手袋' => [[7 => 1, 9 => 1], false, 6600, 440, 0, 0, 6160],
            'C3 手袋と乾麺' => [[9 => 1, 1 => 1], false, 5480, 548, 880, 0, 5812],
            'C4 のし付き乾麺' => [[1 => 1], true, 1080, 108, 880, 330, 2182],
        ];
    }

    #[DataProvider('baskets')]
    public function testConfirmedCouponOrder(array $cart, bool $wrap, int $subtotal, int $discount, int $shipping, int $giftFee, int $total): void
    {
        $key = bin2hex(random_bytes(16));
        $id = createOrder(1, $cart, $key, cartSignature(cartRows($cart)), '見本のお届け先', '', '', $wrap, 'SANUKI10');
        $order = query('SELECT * FROM orders WHERE id=?', [$id])->fetch();
        $paid = orderConfirmation(1, $order)['total'];
        self::assertSame($total, $paid, 'お支払い合計');
        self::assertSame($subtotal, (int) $order['subtotal'], '税込商品合計');
        self::assertSame($shipping, (int) $order['shipping'], '通常送料');
        self::assertSame($giftFee, (int) $order['gift_fee'], '包装料');
        $paidForProducts = $paid - $order['shipping'] - $order['gift_fee'];
        self::assertSame($discount, $subtotal - $paidForProducts, '商品からの値引き額');
    }
}
