<?php
declare(strict_types=1);
require_once __DIR__ . '/payment.php';

// 1注文で同じ商品を注文できる個数の上限。商品ごとに数え、別の商品の数量とは合算しない。
const MAX_QUANTITY_PER_PRODUCT = 10;

function cartRows(array $cart, bool $lock = false): array
{
    if (!$cart) {
        return [];
    }
    $ids = array_keys($cart);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT * FROM products WHERE id IN ($marks) ORDER BY id";
    $rows = query($sql . ($lock ? ' FOR UPDATE' : ''), $ids)->fetchAll();
    foreach ($rows as &$row) {
        $row['quantity'] = $cart[$row['id']];
        $row['unit'] = unitPrice((int) $row['base_price'], $row['tax_class']);
    }
    unset($row);
    return $rows;
}

function cartSignature(array $rows): string
{
    $lines = [];
    foreach ($rows as $row) {
        // 冷蔵かどうかでクール便料金が変わるので、価格と同じく見積もりに含める。
        $lines[] = [$row['id'], $row['unit'], $row['quantity'], (int) (bool) $row['chilled']];
    }
    return hash('sha256', serialize($lines));
}

function createOrder(
    int $member,
    array $cart,
    string $key,
    string $quote,
    string $address,
    string $date,
    string $note,
    bool $giftWrap = false,
    string $coupon = '',
): int {
    // クーポンは1注文に1枚。使えないコードの注文は、在庫にも決済にも触れずに断る。
    if ($coupon !== '' && !validCoupon($coupon)) {
        throw new DomainException('このクーポンコードはご利用いただけません。');
    }
    $pdo = db();
    $pdo->beginTransaction();
    $receipt = null;
    try {
        $rows = cartRows($cart, true);
        if (!$rows || count($rows) !== count($cart) || !hash_equals($quote, cartSignature($rows))) {
            throw new DomainException('カートの内容または価格が変わりました。金額を確認してください。');
        }
        foreach ($rows as $row) {
            if ($row['quantity'] > MAX_QUANTITY_PER_PRODUCT) {
                throw new DomainException(
                    $row['name'] .
                        'は1回のご注文につき' .
                        MAX_QUANTITY_PER_PRODUCT .
                        '個までです。カートで数量を変更してください。',
                );
            }
            if ($row['stock'] < $row['quantity']) {
                throw new DomainException(
                    $row['name'] . 'の在庫が足りません。カートで数量を変更してください。',
                );
            }
        }
        // subtotal は値引き前の商品合計、total は値引き後のお支払い合計。
        [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'chilled_fee' => $chilledFee,
            'gift_fee' => $giftFee,
            'total' => $total,
        ] = orderTotals($rows, $giftWrap, $coupon);
        $reference = dummyPayment($key, $total);
        query(
            'INSERT INTO orders (member_id,checkout_key,payment_reference,ordered_at,address,delivery_date,note,subtotal,shipping,gift_fee,discount,coupon_code,chilled_fee) VALUES (?,?,?,NOW(),?,?,?,?,?,?,?,?,?)',
            [
                $member,
                $key,
                $reference,
                $address,
                $date ?: null,
                $note,
                $subtotal,
                $shipping,
                $giftFee,
                $discount,
                $coupon !== '' ? $coupon : null,
                $chilledFee,
            ],
        );
        $id = (int) $pdo->lastInsertId();
        foreach ($rows as $row) {
            query(
                'INSERT INTO order_items (order_id,product_id,name,unit_price,quantity) VALUES (?,?,?,?,?)',
                [$id, $row['id'], $row['name'], $row['unit'], $row['quantity']],
            );
            query('UPDATE products SET stock=stock-?, revision=revision+1 WHERE id=?', [
                $row['quantity'],
                $row['id'],
            ]);
        }
        $receipt = storageDir() . '/order-' . $id . '-' . $key . '.txt';
        $mail =
            "ご注文ありがとうございます。\n注文番号 $id\nお支払い合計 " .
            $total .
            " 円\n" .
            ($coupon !== '' ? "クーポン $coupon 値引き $discount 円\n" : '') .
            ($chilledFee > 0 ? "クール便料金 $chilledFee 円を含みます。\n" : '') .
            ($giftFee > 0 ? "のし付きギフト包装 $giftFee 円を含みます。\n" : '') .
            "決済方法：研修用ダミー決済\n";
        if (file_put_contents($receipt, $mail, LOCK_EX) !== strlen($mail)) {
            throw new RuntimeException('注文控えを保存できません。');
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            if ($receipt !== null && is_file($receipt)) {
                unlink($receipt);
            }
        }
        throw $error;
    }
}
