<?php
declare(strict_types=1);

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';
require_once __DIR__ . '/../src/order-detail.php';
require_once __DIR__ . '/../templates/order-amounts.php';

final class OrderConfirmationTest extends WorkshopOrderTestCase
{
    public function testOnlyTheOwnerCanOpenAStoredOrder(): void
    {
        $a = ['id' => 1, 'name' => '会員A', 'email' => 'member-a@example.test'];
        $b = ['id' => 2, 'name' => '会員B', 'email' => 'member-b@example.test'];
        $cart = [1 => 1];
        $note = '<b>割れ物注意</b> & 取扱注意';
        $quote = cartSignature(cartRows($cart));
        foreach ([$a, $b] as $member) {
            $id = createOrder($member['id'], $cart, bin2hex(random_bytes(16)), $quote, '架空のお届け先', '', $note);
            $order = loadOrderDetail($member, $id);
            self::assertNotNull($order);
            $confirmation = orderConfirmation($member['id'], $order);
            self::assertNotNull($confirmation);
            ob_start();
            try {
                require __DIR__ . '/../templates/order-confirmation.php';
                $html = (string) ob_get_contents();
            } finally {
                ob_end_clean();
            }
            self::assertStringContainsString('&lt;b&gt;割れ物注意&lt;/b&gt; &amp; 取扱注意', $html);
            $other = $member['id'] === $a['id'] ? $b : $a;
            self::assertNull(loadOrderDetail($other, $id));
            self::assertNull(orderConfirmation($other['id'], $order));
        }
        self::assertNull(loadOrderDetail($a, 1001), 'DBにない見本番号は表示しない');
    }
}
