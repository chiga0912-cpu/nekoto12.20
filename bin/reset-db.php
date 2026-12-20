<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/pricing.php';
require __DIR__ . '/../src/payment.php';
require __DIR__ . '/../database/review-orders.php';
date_default_timezone_set('Asia/Tokyo');
$pdo = db();
if (
    in_array('--if-empty', $argv, true) &&
    query(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'members'",
    )->fetchColumn() &&
    query('SELECT COUNT(*) FROM members WHERE is_staff = 1')->fetchColumn()
) {
    // 既存のデータベースは作り直さず、足りない列だけを追加して注文データを残す。
    $hasGiftFee = query(
        "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'gift_fee'",
    )->fetchColumn();
    if (!$hasGiftFee) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN gift_fee INT UNSIGNED NOT NULL DEFAULT 0 AFTER shipping');
        echo "orders テーブルに gift_fee 列を追加しました。\n";
    }
    // クーポンの値引き額（税込）と使ったコード。値引き前の商品合計は subtotal に残す。
    // クール便料金（税込）は通常の送料と分けて持つ。この列より前の注文は請求していないので0円のまま。
    $addedColumns = [
        'discount' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER gift_fee',
        'coupon_code' => 'VARCHAR(20) NULL AFTER discount',
        'chilled_fee' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER coupon_code',
    ];
    foreach ($addedColumns as $column => $definition) {
        $hasColumn = query(
            "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = ?",
            [$column],
        )->fetchColumn();
        if (!$hasColumn) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN $column $definition");
            echo "orders テーブルに $column 列を追加しました。\n";
        }
    }
    // 初期データで税区分を誤って登録していた地酒を直す。過去の注文に記録した金額は変えない。
    $fixedSake = query(
        "UPDATE products SET tax_class = 'お酒', revision = revision + 1 WHERE name = '香川の地酒（720ml）' AND category = '地酒' AND tax_class = '食品'",
    )->rowCount();
    if ($fixedSake) {
        echo "「香川の地酒（720ml）」の税区分を「お酒」に直しました。\n";
    }
    exit("初期データを確認しました。\n");
}
$passfile = storageDir() . '/staff-password';
if (!is_file($passfile)) {
    $password = bin2hex(random_bytes(16));
    $oldMask = umask(0077);
    if (file_put_contents($passfile, $password . PHP_EOL, LOCK_EX) === false) {
        throw new RuntimeException('研修用の管理パスワードを保存できません。');
    }
    umask($oldMask);
}
$staffPassword = trim((string) file_get_contents($passfile));
if ($staffPassword === '') {
    throw new RuntimeException('研修用の管理パスワードを読み込めません。');
}
foreach (['order_items', 'orders', 'products', 'members'] as $table) {
    $pdo->exec("DROP TABLE IF EXISTS $table");
}
$pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$pdo->beginTransaction();
$products = require __DIR__ . '/../database/products.php';
$assortment = $products;
$assortment[2] = [
    '讃岐うどんの食べ比べセット',
    '詰め合わせ',
    '食品',
    2800,
    25,
    0,
    'fresh',
    '食感の異なる讃岐うどんを詰め合わせました。',
];
$assortment[6] = [
    '瀬戸内の純米酒（300ml）',
    '地酒',
    'お酒',
    1200,
    28,
    0,
    'sake',
    'やわらかな香りの小瓶入り純米酒です。',
];
$variants = ['定番', '里の便り', '島の便り', '浜の便り', '山の便り'];
$series = ['春', '夏', '秋', '冬', '朝凪', '夕凪'];
for ($i = 0; $i < 300; $i++) {
    $row = $products[$i % 10];
    if ($i >= 10) {
        $row = $assortment[$i % 10];
        $edition = intdiv($i, 10) - 1;
        $row[0] .= '・' . $series[intdiv($edition, 5)] . 'の' . $variants[$edition % 5];
        $row[3] += ($edition + 1) * 10;
        $row[4] += $edition + 1;
    }
    query(
        'INSERT INTO products (name,category,tax_class,base_price,stock,chilled,photo,description) VALUES (?,?,?,?,?,?,?,?)',
        $row,
    );
}
$demoHash = password_hash('Workshop-demo-2026', PASSWORD_DEFAULT);
$otherHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
for ($n = 1; $n <= 1000; $n++) {
    $label = $n <= 3 ? chr(64 + $n) : (string) $n;
    query('INSERT INTO members (name,email,password_hash) VALUES (?,?,?)', [
        "会員$label",
        'member-' . strtolower($label) . '@example.test',
        $n <= 3 ? $demoHash : $otherHash,
    ]);
}
query('INSERT INTO members (name,email,password_hash,is_staff) VALUES (?,?,?,1)', [
    '店舗管理',
    'staff@example.test',
    password_hash($staffPassword, PASSWORD_DEFAULT),
]);
$now = new DateTimeImmutable('today');
$reviewOrders = workshopOrderArchive()['orders'];
for ($n = 1; $n <= 5000; $n++) {
    $index = ($n - 1) % 10;
    $item = $products[$index];
    $unit = unitPrice($item[3], $item[2]);
    $date = $now->modify('-' . (501 - intdiv($n, 10)) . ' days')->format('Y-m-d 12:00:00');
    $key = bin2hex(random_bytes(16));
    query(
        'INSERT INTO orders (member_id,checkout_key,payment_reference,ordered_at,address,note,subtotal,shipping,status) VALUES (?,?,?,?,?,?,?,?,?)',
        [
            1 + (($n - 1) % 1000),
            $key,
            dummyPayment($key, $unit + shippingFee($unit)),
            $date,
            '香川県高松市見本町1-2-3',
            $reviewOrders[$n]['note'] ?? '',
            $unit,
            shippingFee($unit),
            '発送済み',
        ],
    );
    query('INSERT INTO order_items (order_id,product_id,name,unit_price,quantity) VALUES (?,?,?,?,1)', [
        $n,
        $index + 1,
        $item[0],
        $unit,
    ]);
}
$pdo->commit();
echo "商品300点・会員1,000人・過去注文5,000件を用意しました。\n";
