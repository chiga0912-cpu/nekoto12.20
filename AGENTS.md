# さぬきセレクトの改修
作業の前に docs/shop-rules.md を読み、今回の依頼に関係する決まりを確認する。

- 税と送料の計算は `src/pricing.php`、カート表示は `public/cart.php`、注文手続きは `public/checkout.php` にある。
- 作業を終える前に `vendor/bin/phpunit tests` を実行し、すべてのテストが通ることを確認する。