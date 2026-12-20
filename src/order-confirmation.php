<?php
declare(strict_types=1);

function orderConfirmation(int $viewerId, array $order): ?array
{
    if ($viewerId < 1) {
        return null;
    }

    return [
        'order' => $order,
        'total' => $order['subtotal'] + $order['shipping'],
        'delivery_note' => $order['note'],
    ];
}
