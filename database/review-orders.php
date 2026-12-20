<?php
declare(strict_types=1);

// 履歴にある見本会員の注文。伝票の控えは固定の架空データだけで組み立てる。
function workshopOrderArchive(): array
{
    $accounts = [
        1 => 'member-a@example.test',
        2 => 'member-b@example.test',
        3 => 'member-c@example.test',
    ];
    $products = require __DIR__ . '/products.php';
    $notes = [
        1 => '玄関のチャイムを鳴らしてください',
        2 => '<b>不在時は宅配ボックスへ</b>',
        3 => '受け取りは<b>午前中</b>を希望します',
        1001 => '<b>割れ物注意</b>でお願いします',
        1003 => '受付でお渡しください',
    ];
    $orders = [];
    // 5,000件の初期注文は1,000人の会員を順に5周する。
    for ($round = 0; $round < 5; $round++) {
        foreach (array_keys($accounts) as $owner) {
            $id = $round * 1000 + $owner;
            [$name, , $taxClass, $price] = $products[($id - 1) % 10];
            $subtotal = unitPrice($price, $taxClass);
            $orders[$id] = [
                'id' => $id,
                'member_id' => $owner,
                'customer' => '会員' . chr(64 + $owner),
                'status' => '発送済み',
                'address' => '香川県高松市見本町1-2-3',
                'delivery_date' => null,
                'note' => $notes[$id] ?? '',
                'subtotal' => $subtotal,
                'shipping' => shippingFee($subtotal),
                'items' => [['name' => $name, 'quantity' => 1, 'unit_price' => $subtotal]],
            ];
        }
    }
    return ['accounts' => $accounts, 'orders' => $orders];
}
