<?php
declare(strict_types=1);

require_once __DIR__ . '/../../part2/WorkshopOrderTestCase.php';

/**
 * 数量と在庫の決まり（docs/shop-rules.md）
 * 1注文につき同じ商品は10個まで。別の商品にはそれぞれの上限を適用する。
 * 在庫は注文確定時に減らす。在庫不足なら注文を受け付けず、在庫も変えない。
 *
 * 商品1＝乾麺（在庫50）、商品3＝生うどん（在庫10）、商品7＝地酒（在庫12）、商品9＝手袋（在庫30）。
 */
final class QuantityAndStockTest extends WorkshopOrderTestCase
{
    public function testTenOfTheSameProductIsAccepted(): void
    {
        $order = $this->placeOrder([1 => 10]);

        self::assertSame(10800, (int) $order['subtotal']);
        self::assertSame([1 => 10], $this->orderedQuantities());
        self::assertSame(40, $this->stock(1));
    }

    public function testElevenOfTheSameProductIsRejected(): void
    {
        $this->assertOrderRejected([1 => 11], '讃岐うどん 乾麺（6人前）', '10個まで');

        self::assertSame(50, $this->stock(1));
    }

    public function testLimitAppliesEvenWhenStockIsSufficient(): void
    {
        // 地酒は在庫12。在庫が足りていても、11個の注文は受け付けない。
        $this->assertOrderRejected([7 => 11], '香川の地酒（720ml）', '10個まで');

        self::assertSame(12, $this->stock(7));
    }

    public function testEachProductHasItsOwnLimit(): void
    {
        // 合計20個でも、商品ごとに10個以内なら受け付ける。
        $this->placeOrder([1 => 10, 9 => 10]);

        self::assertSame([1 => 10, 9 => 10], $this->orderedQuantities());
        self::assertSame(40, $this->stock(1));
        self::assertSame(20, $this->stock(9));
    }

    public function testQ3TenDryAndTenSemiFreshNoodlesCanBeOrderedTogether(): void
    {
        // Q3 乾麺10個と半生10個。同じ麺類でも別の商品なので、それぞれ10個まで注文できる。
        $order = $this->placeOrder([1 => 10, 2 => 10]);

        self::assertSame(10800 + 12960, (int) $order['subtotal']);
        self::assertSame(0, (int) $order['shipping']);
        self::assertSame([1 => 10, 2 => 10], $this->orderedQuantities());
        self::assertSame(40, $this->stock(1));
        self::assertSame(20, $this->stock(2));
    }

    public function testOneProductOverLimitRejectsTheWholeOrder(): void
    {
        $this->assertOrderRejected([1 => 2, 9 => 11], '東かがわの手袋', '10個まで');

        self::assertSame(50, $this->stock(1));
        self::assertSame(30, $this->stock(9));
    }

    public function testStockIsReducedWhenOrderIsPlaced(): void
    {
        $this->placeOrder([1 => 3, 7 => 2]);

        self::assertSame(47, $this->stock(1));
        self::assertSame(10, $this->stock(7));
    }

    public function testOrderForAllRemainingStockIsAccepted(): void
    {
        // 生うどんは在庫10。上限と在庫のどちらもちょうどの数量。
        $this->placeOrder([3 => 10]);

        self::assertSame(0, $this->stock(3));
    }

    public function testOrderBeyondStockIsRejectedAndStockIsUnchanged(): void
    {
        query('UPDATE products SET stock = 5 WHERE id = 7');

        $this->assertOrderRejected([7 => 6], '香川の地酒（720ml）', '在庫が足りません');

        self::assertSame(5, $this->stock(7));
    }

    public function testShortageOfOneProductLeavesOtherStockUnchanged(): void
    {
        query('UPDATE products SET stock = 5 WHERE id = 7');

        $this->assertOrderRejected([1 => 2, 7 => 6], '香川の地酒（720ml）', '在庫が足りません');

        self::assertSame(50, $this->stock(1));
        self::assertSame(5, $this->stock(7));
    }

    public function testStockDecreasesAcrossConsecutiveOrders(): void
    {
        // 上限は1注文ごと。別の注文なら同じ商品をまた10個まで買えるが、在庫は減っていく。
        $this->placeOrder([7 => 10]);
        self::assertSame(2, $this->stock(7));

        $this->assertOrderRejected([7 => 3], '香川の地酒（720ml）', '在庫が足りません', 1);
        self::assertSame(2, $this->stock(7));

        $this->placeOrder([7 => 2]);
        self::assertSame(0, $this->stock(7));
    }

    private function assertOrderRejected(array $cart, string $product, string $reason, int $ordersBefore = 0): void
    {
        try {
            $this->placeOrder($cart);
            self::fail('注文が受け付けられました。');
        } catch (DomainException $error) {
            self::assertStringContainsString($product, $error->getMessage());
            self::assertStringContainsString($reason, $error->getMessage());
        }
        self::assertSame($ordersBefore, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn(), '注文件数');
        self::assertSame(
            $ordersBefore,
            (int) query('SELECT COUNT(DISTINCT order_id) FROM order_items')->fetchColumn(),
            '注文明細',
        );
        self::assertFalse(db()->inTransaction());
    }

    private function stock(int $product): int
    {
        return (int) query('SELECT stock FROM products WHERE id = ?', [$product])->fetchColumn();
    }

    /** @return array<int, int> 商品ID => 数量 */
    private function orderedQuantities(): array
    {
        $quantities = [];
        foreach (query('SELECT product_id, quantity FROM order_items ORDER BY product_id') as $row) {
            $quantities[(int) $row['product_id']] = (int) $row['quantity'];
        }
        return $quantities;
    }
}
