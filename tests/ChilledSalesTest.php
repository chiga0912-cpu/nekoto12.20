<?php
declare(strict_types=1);

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';
require_once __DIR__ . '/../src/sales.php';

final class ChilledSalesTest extends WorkshopOrderTestCase
{
    public function testSalesUsesTheFeesRecordedAtCheckout(): void
    {
        $cart = [3 => 1];
        $key = bin2hex(random_bytes(16));
        $id = createOrder(1, $cart, $key, cartSignature(cartRows($cart)), '架空のお届け先', '', '', true, 'SANUKI10');
        $order = query('SELECT * FROM orders WHERE id=?', [$id])->fetch();
        self::assertSame(330, (int) $order['cold_fee']);
        self::assertSame(dummyPayment($key, 2998), $order['payment_reference']);
        self::assertStringContainsString('お支払い合計 2998 円', (string) file_get_contents($this->receipts . "/order-$id-$key.txt"));
        query('UPDATE products SET chilled=0 WHERE id=3');
        $month = monthlySales()[0];
        self::assertSame(1620, (int) $month['products_total']);
        self::assertSame(162, (int) $month['discount_total']);
        self::assertSame(880, (int) $month['shipping_total']);
        self::assertSame(330, (int) $month['cold_total']);
        self::assertSame(330, (int) $month['gift_total']);
        self::assertSame(2998, (int) $month['paid_total']);
    }
}
