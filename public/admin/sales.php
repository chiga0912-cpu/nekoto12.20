<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
require_once __DIR__ . '/../../src/sales.php';
requireMember(true);
$months = monthlySales();
pageStart('売上集計');
?>
<a class="back" href="/admin/index.php">← 商品管理</a>
<h1>売上集計</h1>
<p>注文日を基準に、月ごとの確定注文を税込で集計しています。</p>
<?php if (!$months): ?>
    <p>確定した注文はまだありません。</p>
<?php else: ?>
    <div class="tablewrap">
        <table>
            <thead><tr>
                <th scope="col">注文月</th><th scope="col">注文数</th><th scope="col">商品合計</th>
                <th scope="col">値引き額</th><th scope="col">通常送料</th><th scope="col">クール便</th><th scope="col">包装料</th><th scope="col">お支払い合計</th>
            </tr></thead>
            <tbody>
            <?php foreach ($months as $month): ?>
                <tr>
                    <th scope="row"><?= h($month['month']) ?></th>
                    <td><?= number_format((int) $month['orders_count']) ?>件</td>
                    <td><?= yen((int) $month['products_total']) ?></td>
                    <td><?= yen((int) $month['discount_total']) ?></td>
                    <td><?= yen((int) $month['shipping_total']) ?></td>
                    <td><?= yen((int) $month['cold_total']) ?></td>
                    <td><?= yen((int) $month['gift_total']) ?></td>
                    <td><?= yen((int) $month['paid_total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; pageEnd(); ?>
