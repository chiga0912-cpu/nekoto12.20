<?php
declare(strict_types=1);

require_once __DIR__ . '/../part2/WorkshopOrderTestCase.php';
require_once __DIR__ . '/../../src/sales.php';

final class MonthlySalesTest extends WorkshopOrderTestCase
{
    public function testEmptyStoreHasNoSalesMonths(): void
    {
        self::assertSame([], monthlySales());
    }

    public function testMonthlySalesIncludesEachConfirmedOrderOnce(): void
    {
        $first = $this->placeOrder([1 => 1], true);
        $second = $this->placeOrder([1 => 5]);
        $third = $this->placeOrder([5 => 1]);
        foreach ([
            [$first['id'], '2026-12-01 00:00:00'],
            [$second['id'], '2026-12-31 23:59:59'],
            [$third['id'], '2026-11-30 23:59:59'],
        ] as [$id, $orderedAt]) {
            query('UPDATE orders SET ordered_at=? WHERE id=?', [$orderedAt, $id]);
        }

        $rows = monthlySales();
        self::assertSame(['2026-12', '2026-11'], array_column($rows, 'month'));
        self::assertSame(2, (int) $rows[0]['orders_count']);
        self::assertSame(6480, (int) $rows[0]['products_total']);
        self::assertSame(880, (int) $rows[0]['shipping_total']);
        self::assertSame(330, (int) $rows[0]['gift_total']);
        self::assertSame(7690, (int) $rows[0]['paid_total']);
        self::assertSame(1744, (int) $rows[1]['paid_total']);
    }
}
