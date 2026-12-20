<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
requireMember(true);
// 注文に保存している金額はすべて税込。商品合計はクーポンの値引き前で、値引き額は別に持つ。クール便料金は通常の送料と分けて集計する。集計に使うのは金額と注文日だけで、住所や決済情報は読み出さない。
$rows = query(
    "SELECT DATE_FORMAT(ordered_at,'%Y-%m') AS month, COUNT(*) AS orders,
            SUM(subtotal) AS subtotal, SUM(shipping) AS shipping, SUM(gift_fee) AS gift_fee,
            SUM(discount) AS discount, SUM(chilled_fee) AS chilled_fee
     FROM orders GROUP BY month ORDER BY month DESC",
)->fetchAll();
pageStart('月別売上集計');
?>
<a class="back" href="/admin/index.php">← 商品管理</a>
<h1>月別売上集計</h1>
<p>注文日をもとにした月ごとの集計です。金額はすべて税込です。</p>
<?php if (!$rows): ?>
<p>注文はまだありません。</p>
<?php else: ?>
<div class="tablewrap">
    <table>
        <thead>
            <tr>
                <th>月</th>
                <th>注文件数</th>
                <th>商品合計</th>
                <th>クーポン値引き</th>
                <th>送料合計</th>
                <th>クール便料金合計</th>
                <th>包装料合計</th>
                <th>お支払い合計</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
            <?php [$year, $month] = explode('-', $row['month']); ?>
            <tr>
                <td><?= (int) $year ?>年<?= (int) $month ?>月</td>
                <td><?= number_format((int) $row['orders']) ?>件</td>
                <td><?= yen((int) $row['subtotal']) ?></td>
                <td>−<?= yen((int) $row['discount']) ?></td>
                <td><?= yen((int) $row['shipping']) ?></td>
                <td><?= yen((int) $row['chilled_fee']) ?></td>
                <td><?= yen((int) $row['gift_fee']) ?></td>
                <td><?= yen(storedOrderTotal($row)) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php pageEnd(); ?>
