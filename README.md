# さぬきセレクト

香川の特産品を扱う研修用のECサイトです。

## Codespacesで開く

このフォルダをルートにしたリポジトリからCodespaceを作成します。初回のセットアップが終わったら、「ポート」タブからポート8080をブラウザで開いてください。

## 手元で起動する

DockerとDocker Composeを用意し、このフォルダで実行します。

```sh
docker compose up -d --build
docker compose exec shop bash bin/setup.sh
```

ブラウザで [お店を開く](http://localhost:8080)。停止は `docker compose stop`、再開は `docker compose start` です。8080が使用中の場合は、起動前に `export SHOP_PORT=18080` を実行し、ブラウザでも同じ番号を使います。

## 研修用のログイン

- 会員A〜Cは `member-a@example.test`、`member-b@example.test`、`member-c@example.test` でログインできます。3人の研修用パスワードは `Workshop-demo-2026` です。
- 店舗管理のメールアドレスは `staff@example.test` です。パスワードは初期化時に作成されます。Codespacesでは `cat storage/staff-password`、手元では `docker compose exec shop cat storage/staff-password` で確認できます。
- テストと静的解析を実行するには、Codespacesで `composer check`、手元で `docker compose exec shop composer check` を使います。

## 演習の途中で終了ブランチに合流したとき

終了状態を取り込んだら、`bash bin/setup.sh` を実行します。手元のDocker環境では `docker compose exec shop bash bin/setup.sh` です。既存の注文を残してデータベースに包装料・クーポン・クール便料金の列を追加し、見本の地酒の税区分を更新します。

## 初期データに戻す

`php bin/reset-db.php` は、このサイトの商品・会員・注文を初期データで作り直します。手元のDocker環境では `docker compose exec shop php bin/reset-db.php` を実行してください。
