<?php
declare(strict_types=1);
require_once __DIR__ . '/pricing.php';

function orderConfirmation(int $viewerId, array $order): ?array
{
    // 注文を見られるのは、その注文をした会員だけ。見本の注文も同じ。
    if ($viewerId < 1 || (int) ($order['member_id'] ?? 0) !== $viewerId) {
        return null;
    }

    return [
        'order' => $order,
        // 注文確定時に保存した金額から計算する。後から商品の冷蔵区分が変わっても、合計は変わらない。
        'total' => storedOrderTotal($order),
        'delivery_note' => $order['note'],
    ];
}
