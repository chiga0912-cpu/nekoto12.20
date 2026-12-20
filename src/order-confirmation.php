<?php
declare(strict_types=1);

function orderConfirmation(int $viewerId, array $order): ?array
{
    // 注文を見られるのは、その注文をした会員だけ。見本の注文も同じ。
    if ($viewerId < 1 || (int) ($order['member_id'] ?? 0) !== $viewerId) {
        return null;
    }

    return [
        'order' => $order,
        // subtotal は値引き前の商品合計。見本の注文には gift_fee と discount がない。
        'total' => $order['subtotal'] - (int) ($order['discount'] ?? 0) + $order['shipping'] + (int) ($order['gift_fee'] ?? 0),
        'delivery_note' => $order['note'],
    ];
}
