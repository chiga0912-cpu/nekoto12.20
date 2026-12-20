<?php
declare(strict_types=1);

function dummyPayment(string $checkoutKey, int $amount): string
{
    if ($amount < 1) {
        throw new DomainException('決済金額を確認してください。');
    }
    // 外部への請求は行わず、同じ注文には同じ受付番号を返す。
    return 'DEMO-' . substr(hash('sha256', $checkoutKey . ':' . $amount), 0, 24);
}
