<?php
declare(strict_types=1);
require_once __DIR__ . '/../database/review-orders.php';

function loadOrderDetail(array $member, int $orderId): ?array
{
    // 見本の注文も、その注文をした見本会員本人にだけ返す。
    $archive = workshopOrderArchive();
    $sample = $archive['orders'][$orderId] ?? null;
    if (
        $sample !== null &&
        ((int) $member['id'] !== $sample['member_id'] ||
            ($archive['accounts'][$sample['member_id']] ?? null) !== $member['email'])
    ) {
        $sample = null;
    }

    // DBに保存された住所・メモ・明細は、ログイン中の本人の注文からのみ取得する。
    $order = query('SELECT * FROM orders WHERE id=? AND member_id=?', [$orderId, $member['id']])->fetch();
    if (!$order) {
        return $sample;
    }

    $order['customer'] = $member['name'];
    $order['items'] = query('SELECT * FROM order_items WHERE order_id=? ORDER BY product_id', [$orderId])->fetchAll();
    // 以前の初期データでは空欄だった見本のメモも、DBを作り直さずに使える。
    // 注文番号が同じだけの新しい注文には補わない。初期データと同じ届け先・金額の注文に限る。
    if (
        $sample !== null &&
        $order['note'] === '' &&
        $order['address'] === $sample['address'] &&
        (int) $order['subtotal'] === $sample['subtotal'] &&
        (int) $order['shipping'] === $sample['shipping']
    ) {
        $order['note'] = $sample['note'];
    }
    return $order;
}

// 配送メモは、見本の注文でも新しい注文でも、タグを含めて入力どおりの文字として表示する。
function orderNoteHtml(string $note): string
{
    return htmlspecialchars($note, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
