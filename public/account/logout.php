<?php
require __DIR__ . '/../../src/web.php';
if (!isPost()) {
    header('Allow: POST');
    failPage(405, 'ログアウトは画面下のボタンから行ってください。');
}
$_SESSION = [];
session_regenerate_id(true);
redirect('/');
