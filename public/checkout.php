<?php
declare(strict_types=1);
require __DIR__ . '/../src/web.php';
require __DIR__ . '/../src/orders.php';
$member = requireMember();
$post = isPost();
$key = input($_POST, 'key');
if ($post && $key !== '') {
    $existing = query('SELECT id FROM orders WHERE checkout_key=? AND member_id=?', [
        $key,
        $member['id'],
    ])->fetchColumn();
    if ($existing) {
        redirect('/order.php?id=' . $existing);
    }
}
$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    redirect('/cart.php');
}
$rows = cartRows($cart);
// クーポンはカートで適用したものを使う。1注文に1枚。
$coupon = is_string($_SESSION['coupon'] ?? null) ? $_SESSION['coupon'] : '';
$address = input($_POST, 'address');
$date = input($_POST, 'delivery_date');
$note = input($_POST, 'note');
$giftWrap = input($_POST, 'gift_wrap') === '1';
// 画面の金額は、注文確定（createOrder）と同じ orderTotals() で計算する。
$plain = orderTotals($rows, false, $coupon);
$wrapped = orderTotals($rows, true, $coupon);
$tomorrow = (new DateTimeImmutable('tomorrow'))->format('Y-m-d');
$error = '';
if ($post) {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (empty($_SESSION['checkout']) || !hash_equals($_SESSION['checkout']['key'], $key)) {
        $error = 'カートの内容を確認して、もう一度注文してください。';
    } elseif ($address === '' || mb_strlen($address) > 200 || mb_strlen($note) > 500) {
        $error = 'お届け先は200文字以内、配送メモは500文字以内で入力してください。';
    } elseif ($date !== '' && (!$parsed || $parsed->format('Y-m-d') !== $date || $date < $tomorrow)) {
        $error = 'お届け希望日は明日以降の日付を選んでください。';
    } else {
        try {
            $id = createOrder(
                (int) $member['id'],
                $cart,
                $key,
                $_SESSION['checkout']['quote'],
                $address,
                $date,
                $note,
                $giftWrap,
                $coupon,
            );
            unset($_SESSION['cart'], $_SESSION['checkout'], $_SESSION['coupon']);
            redirect('/order.php?id=' . $id);
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }
    }
}
$_SESSION['checkout'] = ['key' => bin2hex(random_bytes(16)), 'quote' => cartSignature($rows)];
pageStart('注文手続き');
?>
<a class="back" href="/cart.php">← カート</a>
<h1>注文手続き</h1>
<div class="columns">
    <form method="post" class="panel form"><?= csrfField() ?>
        <input type="hidden" name="key" value="<?= h($_SESSION['checkout']['key']) ?>">
        <?php if ($error): ?>
        <p role="alert" class="error"><?= h($error) ?></p>
        <?php endif; ?>
        <label>お届け先（架空の住所）
            <input name="address" maxlength="200" value="<?= h($address) ?>" required>
        </label>
        <label>お届け希望日（任意）
            <input name="delivery_date" type="date" min="<?= $tomorrow ?>" value="<?= h($date) ?>">
        </label>
        <label>配送メモ（任意）<textarea name="note" maxlength="500"><?= h($note) ?></textarea>
        </label>
        <label class="check"><input type="checkbox" id="gift-wrap" name="gift_wrap" value="1"<?= $giftWrap ? ' checked' : '' ?>>
            お歳暮用ののし付きギフト包装を付ける（1注文につき税込 <?= yen(giftFee(true)) ?>）
        </label>
        <p>決済方法は研修用ダミー決済です。</p>
        <button>注文を確定する</button>
    </form>
    <section class="summary">
        <h2>注文内容</h2><?php foreach ($rows as $row): ?><p><?= h($row['name']) ?> × <?= $row['quantity'] ?>
            <b><?= yen($row['unit'] * $row['quantity']) ?></b></p>
        <?php endforeach; ?>
        <?php if ($coupon !== ''): ?>
        <p>クーポン値引き（<?= h($coupon) ?>） <b>−<?= yen($plain['discount']) ?></b></p>
        <?php endif; ?>
        <p>送料 <b><?= yen($plain['shipping']) ?></b></p>
        <?php if ($plain['chilled_fee'] > 0): ?>
        <p>クール便料金（冷蔵商品） <b><?= yen($plain['chilled_fee']) ?></b></p>
        <?php endif; ?>
        <?php // 包装の選択に合わせて、どちらか一方の合計だけを表示する（shop.css の .gift-on / .gift-off）。 ?>
        <p class="gift-on">のし付きギフト包装 <b><?= yen(giftFee(true)) ?></b></p>
        <p class="gift-off">お支払い合計 <strong><?= yen($plain['total']) ?></strong></p>
        <p class="gift-on">お支払い合計 <strong><?= yen($wrapped['total']) ?></strong></p>
    </section>
</div>
<?php pageEnd(); ?>
