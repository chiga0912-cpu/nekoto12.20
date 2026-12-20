<?php
declare(strict_types=1);
require __DIR__ . '/../src/web.php';
require __DIR__ . '/../src/orders.php';
$item = product(integer(input($_GET, 'id')) ?? 0);
if (!$item) {
    failPage(404, '商品が見つかりません。');
}
pageStart($item['name']);
?>
<a class="back" href="/">← 商品一覧</a>
<div class="detail">
    <div class="photo <?= h($item['photo']) ?>"></div>
    <section>
        <p class="kicker"><?= h($item['category']) ?></p>
        <h1><?= h($item['name']) ?></h1>
        <p><?= h($item['description']) ?></p>
        <p class="price big"><?= yen(unitPrice((int)$item['base_price'], $item['tax_class'])) ?> <small>税込</small></p>
        <p>在庫 <?= $item['stock'] ?> 点<?= $item['chilled'] ? '　・　冷蔵商品' : '' ?></p>
        <?php if ($item['stock'] > 0): ?>
        <form action="/cart.php" method="post" class="inline"><?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="id" value="<?= $item['id'] ?>">
            <label>数量
                <input name="quantity" type="number" min="1" max="<?= min((int) $item['stock'], MAX_QUANTITY_PER_PRODUCT) ?>" value="1" required>
            </label>
            <button>カートに入れる</button>
        </form>
        <?php else: ?><p>売り切れ</p>
        <?php endif; ?>
    </section>
</div><?php pageEnd(); ?>
