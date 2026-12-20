<?php
declare(strict_types=1);
require_once __DIR__ . '/payment.php';
require_once __DIR__ . '/catalog.php';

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
        $lines[] = [$row['id'], $row['unit'], $row['quantity'], $row['tax_class'], $row['chilled']];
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
    $pdo = db();
    $pdo->beginTransaction();
    $receipt = null;
    try {
        $rows = cartRows($cart, true);
        if (!$rows || count($rows) !== count($cart) || !hash_equals($quote, cartSignature($rows))) {
            throw new DomainException('カートの内容または価格が変わりました。金額を確認してください。');
        }
        foreach ($rows as $row) {
            if ($row['quantity'] < 1 || $row['quantity'] > MAX_QUANTITY_PER_PRODUCT) {
                throw new DomainException('同じ商品は1注文につき1〜' . MAX_QUANTITY_PER_PRODUCT . '個で指定してください。');
            }
            if ($row['stock'] < $row['quantity']) {
                throw new DomainException(
                    $row['name'] . 'の在庫が足りません。カートで数量を変更してください。',
                );
            }
        }
        $amounts = orderAmounts($rows, $giftWrap, $coupon);
        $total = paidTotal($amounts);
        $reference = dummyPayment($key, $total);
        query(
            'INSERT INTO orders (member_id,checkout_key,payment_reference,ordered_at,address,delivery_date,note,subtotal,coupon_code,discount,shipping,cold_fee,gift_fee)
             VALUES (?,?,?,NOW(),?,?,?,?,?,?,?,?,?)',
            [$member, $key, $reference, $address, $date ?: null, $note, $amounts['subtotal'], $coupon,
                $amounts['discount'], $amounts['shipping'], $amounts['cold_fee'], $amounts['gift_fee']],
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
            " 円\n決済方法：研修用ダミー決済\n";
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
