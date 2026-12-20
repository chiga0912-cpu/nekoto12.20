<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | さぬきセレクト</title>
    <link rel="stylesheet" href="/assets/shop.css">
</head>
<body>
    <div class="notice">研修用の架空のお店です<?= getenv('SHOP_LABEL') ? '（' . h((string) getenv('SHOP_LABEL')) . '）' : '' ?></div>
    <header>
        <div class="wrap mast">
            <a class="brand" href="/">さぬきセレクト</a>
            <nav aria-label="メイン">
                <a href="/guide.php">ご利用ガイド</a>
                <a href="/account/history.php"><?= isset($_SESSION['member_id']) ? 'マイページ' : '会員ログイン' ?></a>
                <a class="cartlink" href="/cart.php">カート <span><?= array_sum($_SESSION['cart'] ?? []) ?></span></a>
            </nav>
        </div>
    </header>
    <main class="wrap">
