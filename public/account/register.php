<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
$name = input($_POST, 'name');
$email = input($_POST, 'email');
$error = '';
if (isPost()) {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (
        $name === '' ||
        mb_strlen($name) > 80 ||
        strlen($email) > 190 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 8 ||
        strlen($password) > 72 ||
        str_contains($password, "\0")
    ) {
        $error = '名前・メールアドレスと、8〜72バイトのパスワードを確認してください。';
    } else {
        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            query('INSERT INTO members (name,email,password_hash) VALUES (?,?,?)', [
                $name,
                $email,
                $passwordHash,
            ]);
            signIn((int) db()->lastInsertId(), $passwordHash);
            redirect(input($_GET, 'next') === 'checkout' ? '/checkout.php' : '/account/history.php');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) !== 1062) {
                throw $e;
            }
            $error = 'このメールアドレスでは登録できません。ログインをご確認ください。';
        }
    }
}
pageStart('会員登録');
?>
<div class="narrow">
    <h1>会員登録</h1>
    <form class="panel form" method="post"><?= csrfField() ?>
        <p>研修用の架空の名前とメールアドレスを入力してください。</p>
        <?php if ($error): ?>
        <p class="error" role="alert"><?= h($error) ?></p>
        <?php endif; ?>
        <label>名前
            <input name="name" maxlength="80" value="<?= h($name) ?>" required>
        </label>
        <label>メールアドレス
            <input name="email" type="email" maxlength="190" value="<?= h($email) ?>" required>
        </label>
        <label>パスワード（8〜72バイト）
            <input name="password" type="password" autocomplete="new-password" required>
        </label>
        <button>会員登録する</button>
    </form>
</div><?php pageEnd(); ?>
