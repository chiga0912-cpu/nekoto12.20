<?php
declare(strict_types=1);

function unitPrice(int $base, string $taxClass): int
{
    return intdiv($base * ($taxClass === '食品' ? 108 : 110), 100);
}

function giftFee(bool $giftWrap): int
{
    return $giftWrap ? 330 : 0;
}

function shippingFee(int $subtotal): int
{
    return $subtotal >= 5000 ? 0 : 880;
}

const DISCOUNT_COUPON = 'SANUKI10';

function orderAmounts(array $rows, bool $giftWrap, string $coupon): array
{
    if ($coupon !== '' && $coupon !== DISCOUNT_COUPON) {
        throw new DomainException('クーポンコードを確認してください。');
    }
    $subtotal = 0;
    $eligible = 0;
    $hasChilled = false;
    foreach ($rows as $row) {
        $line = $row['unit'] * $row['quantity'];
        $subtotal += $line;
        if ($row['chilled']) {
            $hasChilled = true;
        }
        if ($row['tax_class'] !== 'お酒') {
            $eligible += $line;
        }
    }
    $discount = $coupon === DISCOUNT_COUPON ? intdiv($eligible, 10) : 0;
    return [
        'subtotal' => $subtotal,
        'coupon_code' => $coupon,
        'discount' => $discount,
        'shipping' => shippingFee($subtotal - $discount),
        'cold_fee' => $hasChilled ? 330 : 0,
        'gift_fee' => giftFee($giftWrap),
    ];
}

function paidTotal(array $amounts): int
{
    return $amounts['subtotal'] - $amounts['discount'] + $amounts['shipping'] + $amounts['cold_fee'] + $amounts['gift_fee'];
}
