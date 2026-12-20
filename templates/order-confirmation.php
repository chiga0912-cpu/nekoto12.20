<?php $order = $confirmation['order']; ?>
<h1>注文 #<?= h($order['id']) ?></h1>
<p>ご注文者　<?= h($order['customer']) ?></p>
<p>
    <?php if (isset($order['ordered_at'])): ?><?= h($order['ordered_at']) ?>　<?php endif; ?>
    <?= h($order['status']) ?>
</p>
<section class="summary wide">
    <h2>ご注文明細</h2>
    <?php foreach ($order['items'] as $item): ?>
        <p><?= h($item['name']) ?> × <?= h($item['quantity']) ?>
            <b><?= yen($item['unit_price'] * $item['quantity']) ?></b></p>
    <?php endforeach; ?>
    <?php if (($order['coupon_code'] ?? null) !== null): ?>
        <p>クーポン値引き（<?= h($order['coupon_code']) ?>） <b>−<?= yen((int) $order['discount']) ?></b></p>
    <?php endif; ?>
    <p>送料 <b><?= yen((int) $order['shipping']) ?></b></p>
    <?php if ((int) ($order['chilled_fee'] ?? 0) > 0): ?>
        <p>クール便料金 <b><?= yen((int) $order['chilled_fee']) ?></b></p>
    <?php endif; ?>
    <?php if ((int) ($order['gift_fee'] ?? 0) > 0): ?>
        <p>のし付きギフト包装 <b><?= yen((int) $order['gift_fee']) ?></b></p>
    <?php endif; ?>
    <p>お支払い合計 <strong><?= yen($confirmation['total']) ?></strong></p>
</section>
<?php if (isset($order['payment_reference'])): ?>
    <p>ダミー決済受付番号　<?= h($order['payment_reference']) ?></p>
<?php endif; ?>
<h2>お届け先</h2>
<p><?= h($order['address']) ?></p>
<p>希望日　<?= h($order['delivery_date'] ?? '指定なし') ?></p>
<?php if ($order['note'] !== ''): ?>
    <p class="delivery-note">配送メモ　<?= $noteHtml ?></p>
<?php endif; ?>
