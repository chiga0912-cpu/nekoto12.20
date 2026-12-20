<?php
declare(strict_types=1);

require_once __DIR__ . '/../part2/WorkshopOrderTestCase.php';

/**
 * クーポンの決まり（docs/shop-rules.md）
 * SANUKI10 は1注文に1枚。お酒を除いた商品の税込合計の10%を値引きし、値引き額の1円未満は切り捨てる。
 * 送料・包装料は値引きしない。送料無料は、値引き後の税込商品合計が5,000円以上のとき。
 *
 * 商品1＝乾麺（税込1,080円）、商品7＝地酒（税込2,200円）、商品9＝手袋（税込4,400円）。
 */
final class CouponRulesTest extends WorkshopOrderTestCase
{
    public function testAlcoholIsNotDiscounted(): void
    {
        $order = $this->placeCouponOrder([7 => 2]);

        self::assertSame(4400, (int) $order['subtotal']);
        self::assertSame(0, (int) $order['discount']);
        self::assertSame(5280, orderConfirmation(1, $order)['total']);
    }

    public function testDiscountIsRoundedDownOnceForTheWholeOrder(): void
    {
        // 対象の商品合計 5,555円 → 555.5円 → 555円。
        self::assertSame(555, couponDiscount([$this->row(5555)], 'SANUKI10'));
        // 1円未満の端数は、商品ごとではなく合計に対して1回だけ切り捨てる。
        self::assertSame(1, couponDiscount([$this->row(5), $this->row(5)], 'SANUKI10'));
        self::assertSame(0, couponDiscount([$this->row(9)], 'SANUKI10'));
    }

    public function testFreeShippingIsJudgedAfterTheDiscount(): void
    {
        // 値引き後 4,999円は送料あり、5,000円ちょうどは無料。
        $below = orderTotals([$this->row(5554)], false, 'SANUKI10');
        self::assertSame(555, $below['discount']);
        self::assertSame(880, $below['shipping']);
        self::assertSame(4999 + 880, $below['total']);

        $exact = orderTotals([$this->row(5555)], false, 'SANUKI10');
        self::assertSame(555, $exact['discount']);
        self::assertSame(0, $exact['shipping']);
        self::assertSame(5000, $exact['total']);
    }

    public function testAlcoholCountsTowardFreeShippingButNotTowardTheDiscount(): void
    {
        // 乾麺1,080円＋地酒4,400円。値引きは乾麺の108円だけで、値引き後は5,372円なので送料無料。
        $order = $this->placeCouponOrder([1 => 1, 7 => 2]);

        self::assertSame(5480, (int) $order['subtotal']);
        self::assertSame(108, (int) $order['discount']);
        self::assertSame(0, (int) $order['shipping']);
        self::assertSame(5372, orderConfirmation(1, $order)['total']);
    }

    public function testShippingAndWrappingAreNotDiscounted(): void
    {
        $totals = orderTotals([$this->row(1080)], true, 'SANUKI10');

        self::assertSame(108, $totals['discount']);
        self::assertSame(880, $totals['shipping']);
        self::assertSame(330, $totals['gift_fee']);
        self::assertSame(972 + 880 + 330, $totals['total']);
    }

    public function testPaymentAndReceiptUseTheDiscountedTotal(): void
    {
        $order = $this->placeCouponOrder([9 => 1, 1 => 1]);

        self::assertSame('SANUKI10', $order['coupon_code']);
        self::assertSame(dummyPayment($order['checkout_key'], 5812), $order['payment_reference']);
        $receipt = file_get_contents($this->receipts . '/order-' . $order['id'] . '-' . $order['checkout_key'] . '.txt');
        self::assertStringContainsString('お支払い合計 5812 円', $receipt);
        self::assertStringContainsString('クーポン SANUKI10 値引き 548 円', $receipt);
    }

    public function testOrderWithoutCouponIsUnchanged(): void
    {
        $order = $this->placeOrder([9 => 1, 1 => 1]);

        self::assertSame(0, (int) $order['discount']);
        self::assertNull($order['coupon_code']);
        self::assertSame(0, (int) $order['shipping']);
        self::assertSame(5480, orderConfirmation(1, $order)['total']);
    }

    public function testUnknownCouponRejectsTheOrder(): void
    {
        foreach (['SANUKI20', 'sanuki10', 'SANUKI10,SANUKI10'] as $code) {
            try {
                $this->placeCouponOrder([1 => 1], $code);
                self::fail("クーポン $code の注文が受け付けられました。");
            } catch (DomainException $error) {
                self::assertStringContainsString('クーポン', $error->getMessage());
            }
        }

        self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn(), '注文件数');
        self::assertSame(50, (int) query('SELECT stock FROM products WHERE id = 1')->fetchColumn(), '在庫');
        self::assertFalse(db()->inTransaction());
    }

    /** @return array{unit: int, quantity: int, tax_class: string} */
    private function row(int $unit, string $taxClass = '食品'): array
    {
        return ['unit' => $unit, 'quantity' => 1, 'tax_class' => $taxClass];
    }

    private function placeCouponOrder(array $cart, string $coupon = 'SANUKI10'): array
    {
        $key = bin2hex(random_bytes(16));
        $id = createOrder(1, $cart, $key, cartSignature(cartRows($cart)), '架空のお届け先', '', '', false, $coupon);
        return query('SELECT * FROM orders WHERE id=?', [$id])->fetch();
    }
}
