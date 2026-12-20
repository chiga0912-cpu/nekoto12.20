<?php
declare(strict_types=1);

require_once __DIR__ . '/../../part2/WorkshopOrderTestCase.php';

final class OrderQuantityTest extends WorkshopOrderTestCase
{
    public function testQ1TenOfOneProductCanBeOrdered(): void
    {
        $order = $this->placeOrder([1 => 10]);
        self::assertSame(10800, orderConfirmation(1, $order)['total']);
        self::assertSame(10, (int) query('SELECT quantity FROM order_items WHERE order_id=?', [$order['id']])->fetchColumn());
        self::assertSame(40, (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn());
    }

    public function testQ2ElevenAreRejectedWithoutChangingStockOrOrders(): void
    {
        $stock = query('SELECT stock FROM products WHERE id=1')->fetchColumn();
        try {
            $this->placeOrder([1 => 11]);
            self::fail('同じ商品を11個注文できました。');
        } catch (DomainException) {
            self::assertSame($stock, query('SELECT stock FROM products WHERE id=1')->fetchColumn());
            self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn());
            self::assertSame(0, (int) query('SELECT COUNT(*) FROM order_items')->fetchColumn());
            self::assertEmpty(glob($this->receipts . '/*'));
        }
    }

    public function testQ3TenOfEachProductCanBeOrderedTogether(): void
    {
        $order = $this->placeOrder([1 => 10, 2 => 10]);
        self::assertSame(23760, orderConfirmation(1, $order)['total']);
        $lines = query('SELECT quantity FROM order_items WHERE order_id=? ORDER BY product_id', [$order['id']]);
        self::assertSame([10, 10], array_map('intval', $lines->fetchAll(PDO::FETCH_COLUMN)));
    }
}
