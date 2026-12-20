<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
$member = requireMember();
$count = (int) query('SELECT COUNT(*) FROM orders WHERE member_id=?', [$member['id']])->fetchColumn();
$pages = max(1, (int) ceil($count / 20));
$page = min(integer(input($_GET, 'page')) ?? 1, $pages);
$offset = ($page - 1) * 20;
$rows = query(
    "SELECT id, ordered_at, subtotal+shipping+chilled_fee+gift_fee-discount AS total,status FROM orders WHERE member_id=? ORDER BY id DESC LIMIT 20 OFFSET $offset",
    [$member['id']],
);
pageStart('注文履歴');
?>
<p class="kicker"><?= h($member['name']) ?> さんのマイページ</p>
<h1>注文履歴</h1>
<?php if (!$count): ?><p>注文履歴はありません。</p>
<a href="/">商品を探す</a>
<?php endif; ?>
<?php foreach ($rows as $row): ?>
<article class="listing">
    <a href="/order.php?id=<?= $row['id'] ?>">注文 #<?= $row['id'] ?></a>
    <span><?= h($row['ordered_at']) ?></span><span><?= h($row['status']) ?></span><b><?= yen((int)$row['total']) ?></b>
</article>
<?php endforeach;
pageLinks('/account/history.php', $page, $pages); pageEnd(); ?>
