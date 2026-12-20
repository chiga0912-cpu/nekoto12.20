<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
requireMember(true);
$search = input($_GET, 'q');
[$rows, $count, $page, $pages] = catalogPage($search, '', '', integer(input($_GET, 'page')) ?? 1, 30);
pageStart('商品管理');
?>
<p class="kicker">店舗管理</p>
<h1>商品と在庫</h1>
<nav class="actions">
    <a class="button" href="/admin/product.php">商品を登録</a>
    <a href="/admin/orders.php">注文・発送管理へ</a>
    <a href="/admin/sales.php">月別売上集計へ</a>
</nav>
<form class="inline" method="get">
    <label>商品名
        <input name="q" type="search" value="<?= h($search) ?>">
    </label>
    <button>検索</button>
</form>
<p><?= $count ?>件</p>
<div class="tablewrap">
    <table>
        <thead>
            <tr>
                <th>商品名</th>
                <th>税区分</th>
                <th>税抜価格</th>
                <th>在庫</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
            <tr>
                <td>
                    <a href="/admin/product.php?id=<?= $row['id'] ?>"><?= h($row['name']) ?></a>
                </td>
                <td><?= h($row['tax_class']) ?></td>
                <td><?= yen((int)$row['base_price']) ?></td>
                <td><?= $row['stock'] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div><?php pageLinks('/admin/index.php', $page, $pages, ['q'=>$search]); pageEnd(); ?>
