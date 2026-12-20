-- 本番に見立てたお店（8081番）用のデータベース。作業用（workshop）とは分ける。
-- データベースを最初に作るときに一度だけ実行される。
CREATE DATABASE IF NOT EXISTS workshop_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON workshop_prod.* TO 'shop'@'%';
