<?php
declare(strict_types=1);

function unitPrice(int $base, string $taxClass): int
{
    return intdiv($base * ($taxClass === '食品' ? 108 : 110), 100);
}

function shippingFee(int $subtotal): int
{
    return $subtotal >= 5000 ? 0 : 880;
}

// 年末クーポン。1注文に1枚で、お酒を除いた商品の税込合計の10%を値引きする。
const COUPON_CODE = 'SANUKI10';

function validCoupon(string $coupon): bool
{
    return $coupon === COUPON_CODE;
}

/**
 * クーポンの値引き額（税込）。値引き額の1円未満は切り捨てる。
 * 送料・包装料・クール便料金は対象外なので、商品の行だけを受け取る。
 *
 * @param array<array{unit: int, quantity: int, tax_class: string}> $rows cartRows() の行
 */
function couponDiscount(array $rows, string $coupon): int
{
    if (!validCoupon($coupon)) {
        return 0;
    }
    $eligible = 0;
    foreach ($rows as $row) {
        if ($row['tax_class'] !== 'お酒') {
            $eligible += $row['unit'] * $row['quantity'];
        }
    }
    return intdiv($eligible, 10);
}

/**
 * 注文の金額（すべて税込）。カート、注文手続き、注文確定で同じ計算を使う。
 * subtotal は値引き前の商品合計。送料無料の判定には値引き後の商品合計を使う。
 * クール便料金は通常の送料とは別に持ち、送料無料の判定にも値引きにも含めない。
 *
 * @param array<array{unit: int, quantity: int, tax_class: string, chilled?: int|bool}> $rows cartRows() の行
 * @return array{subtotal: int, discount: int, shipping: int, chilled_fee: int, gift_fee: int, total: int}
 */
function orderTotals(array $rows, bool $giftWrap = false, string $coupon = ''): array
{
    $subtotal = 0;
    foreach ($rows as $row) {
        $subtotal += $row['unit'] * $row['quantity'];
    }
    $discount = couponDiscount($rows, $coupon);
    $shipping = shippingFee($subtotal - $discount);
    $chilledFee = chilledFee($rows);
    $giftFee = giftFee($giftWrap);
    return [
        'subtotal' => $subtotal,
        'discount' => $discount,
        'shipping' => $shipping,
        'chilled_fee' => $chilledFee,
        'gift_fee' => $giftFee,
        'total' => $subtotal - $discount + $shipping + $chilledFee + $giftFee,
    ];
}

/**
 * クール便料金（税込）。税抜300円・税率10%で、冷蔵の商品が1点でもあれば、点数にかかわらず1注文に1回だけ加える。
 * 通常の送料が無料の注文にもかかる。
 *
 * @param array<array{chilled?: int|bool}> $rows cartRows() の行
 */
function chilledFee(array $rows): int
{
    foreach ($rows as $row) {
        if (!empty($row['chilled'])) {
            return intdiv(300 * 110, 100);
        }
    }
    return 0;
}

/**
 * 保存した注文のお支払い合計（税込）。注文確認・注文履歴・管理画面で同じ計算を使う。
 * subtotal は値引き前の商品合計。クール便・包装・クーポンより前の注文や見本の注文には、その列がない。
 *
 * @param array<string, mixed> $order orders テーブルの行、または月別に合計した行
 */
function storedOrderTotal(array $order): int
{
    return (int) $order['subtotal'] -
        (int) ($order['discount'] ?? 0) +
        (int) $order['shipping'] +
        (int) ($order['chilled_fee'] ?? 0) +
        (int) ($order['gift_fee'] ?? 0);
}

// のし付きギフト包装料（税込）。税抜300円・税率10%で、商品数にかかわらず1注文に1回だけ加える。
function giftFee(bool $giftWrap): int
{
    return $giftWrap ? intdiv(300 * 110, 100) : 0;
}
