<?php
declare(strict_types=1);

function monthlySales(): array
{
    return query(
        "SELECT DATE_FORMAT(ordered_at, '%Y-%m') AS month,
                COUNT(*) AS orders_count,
                SUM(subtotal) AS products_total,
                SUM(discount) AS discount_total,
                SUM(shipping) AS shipping_total,
                SUM(cold_fee) AS cold_total,
                SUM(gift_fee) AS gift_total,
                SUM(subtotal - discount + shipping + cold_fee + gift_fee) AS paid_total
         FROM orders
         GROUP BY month
         ORDER BY month DESC"
    )->fetchAll();
}
