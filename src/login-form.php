<?php
declare(strict_types=1);
$error = '';
$email = input($_POST, 'email');
$checkout = !$staff && input($_GET, 'next') === 'checkout';
if (isPost()) {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $account = query('SELECT id,password_hash,is_staff FROM members WHERE email=?', [$email])->fetch();
    if (
        $account &&
        password_verify($password, $account['password_hash']) &&
        (!$staff || $account['is_staff'])
    ) {
        signIn((int) $account['id'], $account['password_hash']);
        redirect($staff ? '/admin/index.php' : ($checkout ? '/checkout.php' : '/account/history.php'));
    }
    $error = 'メールアドレスまたはパスワードを確認してください。';
}
$title = $staff ? '店舗管理ログイン' : '会員ログイン';
pageStart($title);
?>
<div class="narrow">
    <h1><?= h($title) ?></h1>
    <form class="panel form" method="post"><?= csrfField() ?>
        <?php if ($error): ?>
        <p class="error" role="alert"><?= h($error) ?></p>
        <?php endif; ?>
        <label>メールアドレス
            <input type="email" name="email" autocomplete="username" value="<?= h($email) ?>" required>
        </label>
        <label>パスワード
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button>ログイン</button>
    </form>
    <?php if (!$staff): ?><p>
        <a href="/account/register.php<?= $checkout ? '?next=checkout' : '' ?>">初めての方はこちら（会員登録）</a>
    </p>
    <?php endif; ?>
</div>
<?php pageEnd(); ?>
