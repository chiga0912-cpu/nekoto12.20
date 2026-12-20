<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/pricing.php';
require_once __DIR__ . '/../../src/orders.php';
require_once __DIR__ . '/../../src/order-confirmation.php';

abstract class WorkshopOrderTestCase extends TestCase
{
    private string|false $previousStorage;
    protected string $receipts;

    protected function setUp(): void
    {
        // 同じ接続内だけで見える空のテーブルに注文し、店舗の履歴と在庫を保つ。
        foreach (['products', 'orders', 'order_items'] as $table) {
            db()->exec("CREATE TEMPORARY TABLE test_schema LIKE $table");
            db()->exec("CREATE TEMPORARY TABLE $table LIKE test_schema");
            db()->exec('DROP TEMPORARY TABLE test_schema');
        }
        $products = require __DIR__ . '/../../database/products.php';
        foreach ($products as $index => $product) {
            query(
                'INSERT INTO products (id,name,category,tax_class,base_price,stock,chilled,photo,description) VALUES (?,?,?,?,?,?,?,?,?)',
                [$index + 1, ...$product],
            );
        }
        $this->previousStorage = getenv('APP_STORAGE_DIR');
        $this->receipts = sys_get_temp_dir() . '/workshop-order-' . bin2hex(random_bytes(8));
        putenv('APP_STORAGE_DIR=' . $this->receipts);
    }

    protected function tearDown(): void
    {
        putenv($this->previousStorage === false ? 'APP_STORAGE_DIR' : 'APP_STORAGE_DIR=' . $this->previousStorage);
        foreach (glob($this->receipts . '/*') as $file) {
            unlink($file);
        }
        if (is_dir($this->receipts)) {
            rmdir($this->receipts);
        }
        foreach (['order_items', 'orders', 'products'] as $table) {
            db()->exec("DROP TEMPORARY TABLE $table");
        }
    }

    protected function placeOrder(array $cart, bool $giftWrap = false): array
    {
        $key = bin2hex(random_bytes(16));
        $id = createOrder(1, $cart, $key, cartSignature(cartRows($cart)), '架空のお届け先', '', '', $giftWrap);
        return query('SELECT * FROM orders WHERE id=?', [$id])->fetch();
    }
}
