<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/pricing.php';

require_once __DIR__ . '/../src/format.php';

function showOrderAmounts(array $amounts): void
{
    ?>
    <p>商品合計 <b><?= yen((int) $amounts['subtotal']) ?></b></p>
    <?php if ($amounts['coupon_code'] !== ''): ?>
        <p>クーポン <?= h($amounts['coupon_code']) ?> <b>−<?= yen((int) $amounts['discount']) ?></b></p>
        <p>値引き後の商品合計 <b><?= yen($amounts['subtotal'] - $amounts['discount']) ?></b></p>
    <?php endif; ?>
    <p>通常送料 <b><?= yen((int) $amounts['shipping']) ?></b></p>
    <p>クール便 <b><?= yen((int) $amounts['cold_fee']) ?></b></p>
    <p>のし付きギフト包装 <b><?= yen((int) $amounts['gift_fee']) ?></b></p>
    <p>お支払い合計 <strong><?= yen(paidTotal($amounts)) ?></strong></p>
    <?php
}
