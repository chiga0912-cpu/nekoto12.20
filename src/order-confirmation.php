<?php
declare(strict_types=1);

function orderConfirmation(int $viewerId, array $order): ?array
{
    if ($viewerId < 1 || (int) $order['member_id'] !== $viewerId) {
        return null;
    }

    return [
        'order' => $order,
        'total' => paidTotal($order),
        'delivery_note' => $order['note'],
    ];
}
