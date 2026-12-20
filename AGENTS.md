# さぬきセレクトの改修
作業前に [店の決まり](docs/shop-rules.md) を読み、今回の依頼に関係する条件を確認する。

- 代表商品の登録データは `database/products.php`、税と送料の計算は `src/pricing.php` にある。
- カート表示は `public/cart.php`、注文手続きは `public/checkout.php`、確定時の金額計算と在庫更新は `src/orders.php` にある。料金を変更するときは画面の合計と実際の注文額を照合する。
- 作業を終える前に `vendor/bin/phpunit tests` を実行し、すべてのテストが通ることを確認する。
