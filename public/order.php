<?php
declare(strict_types=1);
require __DIR__ . '/../src/web.php';
require __DIR__ . '/../src/order-detail.php';
require __DIR__ . '/../src/order-confirmation.php';

$member = requireMember();
$order = loadOrderDetail($member, integer(input($_GET, 'id')) ?? 0);
$confirmation = $order === null ? null : orderConfirmation((int) $member['id'], $order);
if ($confirmation === null) {
    failPage(404, '注文が見つかりません。');
}
$noteHtml = orderNoteHtml($confirmation['delivery_note'], $order);

pageStart('注文詳細');
?>
<a class="back" href="/account/history.php">← 注文履歴</a>
<?php
require __DIR__ . '/../templates/order-confirmation.php';
pageEnd();
