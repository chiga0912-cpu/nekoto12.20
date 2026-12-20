<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../part2/WorkshopOrderTestCase.php';
require_once __DIR__ . '/../../src/order-detail.php';

/**
 * 注文確認ページ（public/order.php）の決まり。
 * 注文を見られるのは、その注文をした会員だけ。
 * 配送メモは、<b> などのタグも含めて、入力した内容をそのまま文字として表示する。
 * 見本の注文（database/review-orders.php）にも、新しく作った注文にも同じ決まりを適用する。
 *
 * 見本の注文：会員Aは #1・#1001、会員Bは #2・#1002、会員Cは #3・#1003 など。
 */
final class OrderPageTest extends WorkshopOrderTestCase
{
    private const MEMBERS = [
        1 => ['id' => 1, 'name' => '会員A', 'email' => 'member-a@example.test'],
        2 => ['id' => 2, 'name' => '会員B', 'email' => 'member-b@example.test'],
        3 => ['id' => 3, 'name' => '会員C', 'email' => 'member-c@example.test'],
        4 => ['id' => 4, 'name' => '会員4', 'email' => 'member-4@example.test'],
    ];

    /** 注文確認ページと同じ手順で開く。開けないときは null（画面では404）。 */
    private function openPage(array $member, int $orderId): ?array
    {
        $order = loadOrderDetail($member, $orderId);
        $confirmation = $order === null ? null : orderConfirmation((int) $member['id'], $order);
        if ($confirmation === null) {
            return null;
        }
        return ['order' => $order, 'noteHtml' => orderNoteHtml($confirmation['delivery_note'])];
    }

    private function newOrder(int $member, string $note): int
    {
        $cart = [1 => 1];
        return createOrder($member, $cart, bin2hex(random_bytes(16)), cartSignature(cartRows($cart)), '架空のお届け先', '', $note);
    }

    public static function ownSampleOrders(): array
    {
        return [[1, 1], [1, 1001], [2, 2], [2, 1002], [3, 3], [3, 4003]];
    }

    #[DataProvider('ownSampleOrders')]
    public function testMemberOpensOwnSampleOrder(int $member, int $orderId): void
    {
        $page = $this->openPage(self::MEMBERS[$member], $orderId);

        self::assertNotNull($page);
        self::assertSame($member, $page['order']['member_id']);
        self::assertSame(self::MEMBERS[$member]['name'], $page['order']['customer']);
    }

    public static function otherSampleOrders(): array
    {
        return [[1, 2], [1, 3], [1, 1002], [1, 1003], [2, 1], [2, 1001], [2, 3], [3, 2], [4, 1], [4, 2]];
    }

    #[DataProvider('otherSampleOrders')]
    public function testMemberCannotOpenAnotherMembersSampleOrder(int $member, int $orderId): void
    {
        self::assertNull(loadOrderDetail(self::MEMBERS[$member], $orderId));
        self::assertNull($this->openPage(self::MEMBERS[$member], $orderId));
    }

    public function testSampleOrderNeedsTheSampleMembersAccount(): void
    {
        // 会員番号が同じでも、見本会員のメールアドレスでなければ見本の注文は開けない。
        $other = ['id' => 1, 'name' => '別の会員', 'email' => 'someone@example.test'];

        self::assertNull($this->openPage($other, 1));
    }

    public function testConfirmationIsOnlyForTheMemberWhoOrdered(): void
    {
        $sample = workshopOrderArchive()['orders'][2];

        self::assertNull(orderConfirmation(1, $sample));
        self::assertNull(orderConfirmation(0, $sample));
        self::assertNotNull(orderConfirmation(2, $sample));
    }

    public function testMemberOpensOwnNewOrder(): void
    {
        $id = $this->newOrder(2, '午後に届けてください');

        $page = $this->openPage(self::MEMBERS[2], $id);

        self::assertNotNull($page);
        self::assertSame('会員B', $page['order']['customer']);
        self::assertSame('架空のお届け先', $page['order']['address']);
        self::assertCount(1, $page['order']['items']);
    }

    public function testMemberCannotOpenAnotherMembersNewOrder(): void
    {
        // 空のテーブルに作るので、注文番号は見本の注文と同じ1番と2番になる。
        $byA = $this->newOrder(1, '会員Aのメモ');
        $byB = $this->newOrder(2, '会員Bのメモ');

        self::assertNull($this->openPage(self::MEMBERS[1], $byB));
        self::assertNull($this->openPage(self::MEMBERS[2], $byA));
        self::assertNull($this->openPage(self::MEMBERS[3], $byA));
        self::assertNull($this->openPage(self::MEMBERS[4], $byB));

        $row = query('SELECT * FROM orders WHERE id=?', [$byB])->fetch();
        self::assertNull(orderConfirmation(1, $row));
        self::assertNotNull(orderConfirmation(2, $row));
    }

    public static function sampleNotes(): array
    {
        return [
            '会員B #2' => [2, 2, '<b>不在時は宅配ボックスへ</b>', '&lt;b&gt;不在時は宅配ボックスへ&lt;/b&gt;'],
            '会員C #3' => [3, 3, '受け取りは<b>午前中</b>を希望します', '受け取りは&lt;b&gt;午前中&lt;/b&gt;を希望します'],
            '会員A #1001' => [1, 1001, '<b>割れ物注意</b>でお願いします', '&lt;b&gt;割れ物注意&lt;/b&gt;でお願いします'],
            '会員A #1（タグなし）' => [1, 1, '玄関のチャイムを鳴らしてください', '玄関のチャイムを鳴らしてください'],
        ];
    }

    #[DataProvider('sampleNotes')]
    public function testSampleOrderNoteShowsTagsAsText(int $member, int $orderId, string $note, string $html): void
    {
        // 見本だけがある場合。
        $page = $this->openPage(self::MEMBERS[$member], $orderId);
        self::assertSame($note, $page['order']['note']);
        self::assertSame($html, $page['noteHtml']);

        // 同じ注文が初期データとしてDBにある場合。メモが空欄だった以前の初期データも同じ表示になる。
        $sample = workshopOrderArchive()['orders'][$orderId];
        foreach ([$note, ''] as $stored) {
            query('DELETE FROM orders');
            $this->insertSeedOrder($sample, $stored);
            $page = $this->openPage(self::MEMBERS[$member], $orderId);
            self::assertSame($note, $page['order']['note']);
            self::assertSame($html, $page['noteHtml']);
        }
    }

    public static function typedNotes(): array
    {
        return [
            '太字のタグ' => ['<b>割れ物注意</b>', '&lt;b&gt;割れ物注意&lt;/b&gt;'],
            '見本と同じ文字列' => ['<b>不在時は宅配ボックスへ</b>', '&lt;b&gt;不在時は宅配ボックスへ&lt;/b&gt;'],
            '閉じタグだけ' => ['午前中</b>に', '午前中&lt;/b&gt;に'],
            'スクリプト' => ['<script>alert(1)</script>', '&lt;script&gt;alert(1)&lt;/script&gt;'],
            '文字参照' => ['&lt;b&gt;', '&amp;lt;b&amp;gt;'],
            '引用符' => ['"置き配" と \'対面\'', '&quot;置き配&quot; と &#039;対面&#039;'],
        ];
    }

    #[DataProvider('typedNotes')]
    public function testNewOrderNoteShowsTagsAsText(string $note, string $html): void
    {
        // 会員A・Bの最初の注文は、見本の注文と同じ番号（1番・2番）になる。
        foreach ([1, 2] as $member) {
            $id = $this->newOrder($member, $note);
            $page = $this->openPage(self::MEMBERS[$member], $id);

            self::assertSame($note, $page['order']['note'], '保存したメモ');
            self::assertSame($html, $page['noteHtml'], '画面に出すメモ');
            self::assertSame($note, html_entity_decode($page['noteHtml'], ENT_QUOTES, 'UTF-8'), '画面で読める文字');
        }
    }

    public function testNewOrderWithoutNoteDoesNotBorrowTheSampleNote(): void
    {
        $id = $this->newOrder(1, '');

        self::assertSame(1, $id);
        self::assertSame('', $this->openPage(self::MEMBERS[1], $id)['order']['note']);
    }

    private function insertSeedOrder(array $sample, string $note): void
    {
        $key = bin2hex(random_bytes(16));
        query(
            'INSERT INTO orders (id,member_id,checkout_key,payment_reference,ordered_at,address,note,subtotal,shipping,status) VALUES (?,?,?,?,NOW(),?,?,?,?,?)',
            [
                $sample['id'],
                $sample['member_id'],
                $key,
                dummyPayment($key, $sample['subtotal'] + $sample['shipping']),
                $sample['address'],
                $note,
                $sample['subtotal'],
                $sample['shipping'],
                $sample['status'],
            ],
        );
    }
}
