<?php
declare(strict_types=1);

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';
require_once __DIR__ . '/../src/sales.php';

final class CouponBillingTest extends WorkshopOrderTestCase
{
    public function testBillingUsesTheConfirmedCouponAmount(): void
    {
        $cart = [9 => 1, 1 => 1];
        $key = bin2hex(random_bytes(16));
        $id = createOrder(1, $cart, $key, cartSignature(cartRows($cart)), '架空のお届け先', '', '', false, 'SANUKI10');
        $order = query('SELECT * FROM orders WHERE id=?', [$id])->fetch();
        self::assertSame('SANUKI10', $order['coupon_code']);
        self::assertSame(548, (int) $order['discount']);
        self::assertSame(dummyPayment($key, 5812), $order['payment_reference']);
        self::assertStringContainsString('お支払い合計 5812 円', (string) file_get_contents($this->receipts . "/order-$id-$key.txt"));
        self::assertSame(5812, (int) monthlySales()[0]['paid_total']);
    }
}
