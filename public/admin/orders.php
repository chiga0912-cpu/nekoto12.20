<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
requireMember(true);
$page = integer(input($_GET, 'page')) ?? 1;
if (isPost()) {
    $id = integer(input($_POST, 'id'));
    $status = input($_POST, 'status');
    $before = input($_POST, 'before');
    if (
        !$id ||
        !in_array($status, SHIPPING_STATES, true) ||
        !in_array($before, SHIPPING_STATES, true)
    ) {
        failPage(400, '注文と発送状況を確認してください。');
    }
    $change = query('UPDATE orders SET status=? WHERE id=? AND status=?', [$status, $id, $before]);
    if ($status !== $before && !$change->rowCount()) {
        failPage(409, '注文の状態が変わりました。一覧を開き直してください。');
    }
    redirect('/admin/orders.php?page=' . $page);
}
$count = (int) query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pages = max(1, (int) ceil($count / 25));
$page = min($page, $pages);
$offset = ($page - 1) * 25;
$rows = query(
    "SELECT o.*,m.name FROM orders o JOIN members m ON m.id=o.member_id ORDER BY o.id DESC LIMIT 25 OFFSET $offset",
);
pageStart('注文・発送管理');
?>
<a class="back" href="/admin/index.php">← 商品管理</a>
<h1>注文・発送管理</h1>
<p><?= $count ?>件</p>
<?php foreach ($rows as $row): ?>
<article class="shipment">
    <div>
        <h3>注文 #<?= $row['id'] ?>　<?= h($row['name']) ?></h3>
        <p><?= h($row['address']) ?>　希望日 <?= h($row['delivery_date'] ?? '指定なし') ?></p>
        <p><?= h($row['note']) ?></p>
        <?php if ($row['gift_fee'] > 0): ?><p><b>のし付きギフト包装</b></p><?php endif; ?>
        <?php if ($row['coupon_code'] !== null): ?><p>クーポン <?= h($row['coupon_code']) ?>　値引き −<?= yen((int) $row['discount']) ?></p><?php endif; ?>
        <?php if ($row['chilled_fee'] > 0): ?><p><b>クール便</b>　<?= yen((int) $row['chilled_fee']) ?></p><?php endif; ?>
        <p><?= yen(storedOrderTotal($row)) ?>　<?= h($row['ordered_at']) ?></p>
    </div>
    <form class="inline" method="post"><?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $row['id'] ?>">
        <input type="hidden" name="before" value="<?= h($row['status']) ?>">
        <label>発送状況<select name="status"><?php foreach (SHIPPING_STATES as $s): ?>
                <option <?= $row['status'] === $s ? 'selected' : '' ?>><?= h($s) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button>更新</button>
    </form>
</article>
<?php endforeach; ?>
<?php pageLinks('/admin/orders.php', $page, $pages); pageEnd(); ?>
