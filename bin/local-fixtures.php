<?php
declare(strict_types=1);
$root = dirname(__DIR__);
umask(0077);
if (!file_exists($root . '/.env')) {
    file_put_contents(
        $root . '/.env',
        'PAYMENT_KEY=dummy-' . bin2hex(random_bytes(16)) . PHP_EOL,
        LOCK_EX,
    );
}
if (!is_dir($root . '/private')) {
    mkdir($root . '/private', 0700, true);
}
$file = fopen($root . '/private/order-research.csv', 'wb');
fputcsv($file, ['会員名', '注文時の住所']);
for ($id = 1; $id <= 1000; $id++) {
    $label = $id <= 3 ? chr(64 + $id) : (string) $id;
    fputcsv($file, ['会員' . $label, '香川県高松市見本町' . $id . '番地']);
}
fclose($file);
