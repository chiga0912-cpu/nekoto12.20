<?php
declare(strict_types=1);
require_once __DIR__ . '/../database/review-orders.php';

function loadOrderDetail(array $member, int $orderId): ?array
{
    $archive = workshopOrderArchive();
    $isWorkshopMember = ($archive['accounts'][$member['id']] ?? null) === $member['email'];
    $sample = $isWorkshopMember ? ($archive['orders'][$orderId] ?? null) : null;

    // DBに保存された住所・メモ・明細は、ログイン中の本人の注文からのみ取得する。
    $order = query('SELECT * FROM orders WHERE id=? AND member_id=?', [$orderId, $member['id']])->fetch();
    if (!$order) {
        if ($sample === null) {
            return null;
        }
        $sample['sample_note'] = true;
        return $sample;
    }

    $order['customer'] = $member['name'];
    $order['items'] = query('SELECT * FROM order_items WHERE order_id=? ORDER BY product_id', [$orderId])->fetchAll();
    // 以前の初期データでは空欄だった見本のメモも、DBを作り直さずに使える。
    $order['sample_note'] = $sample !== null && (int) $order['member_id'] === $sample['member_id']
        && ($order['note'] === '' || $order['note'] === $sample['note']);
    if ($order['sample_note']) {
        $order['note'] = $sample['note'];
    }
    return $order;
}

function orderNoteHtml(string $displayValue, array $order): string
{
    if (!$order['sample_note']) {
        $text = $displayValue === $order['note'] ? $displayValue : htmlspecialchars_decode($displayValue, ENT_QUOTES);
        return h($text);
    }

    // 見本の太字は固定の要素で表す。メモの中身は常に文字列として出力する。
    $parts = preg_split('~(<b>[^<>]*</b>)~u', $displayValue, -1, PREG_SPLIT_DELIM_CAPTURE);
    $html = '';
    foreach ($parts as $index => $part) {
        $bold = $index % 2 === 1;
        $text = $bold ? substr($part, 3, -4) : $part;
        $plain = h(htmlspecialchars_decode($text, ENT_QUOTES));
        $html .= $bold ? '<b>' . $plain . '</b>' : $plain;
    }
    return $html;
}
