<?php
declare(strict_types=1);

function loadOrderDetail(array $member, int $orderId): ?array
{
    $order = query('SELECT * FROM orders WHERE id=? AND member_id=?', [$orderId, $member['id']])->fetch();
    if (!$order) {
        return null;
    }

    $order['customer'] = $member['name'];
    $order['items'] = query('SELECT * FROM order_items WHERE order_id=? ORDER BY product_id', [$orderId])->fetchAll();
    return $order;
}
