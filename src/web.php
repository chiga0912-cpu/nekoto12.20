<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/pricing.php';
date_default_timezone_set('Asia/Tokyo');
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_name('sanuki_select_shop');
$sessions = storageDir() . '/sessions';
if (!is_dir($sessions) && !mkdir($sessions, 0700, true) && !is_dir($sessions)) {
    throw new RuntimeException('セッションの保存先を作成できません。');
}
session_save_path($sessions);
session_set_cookie_params([
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header(
    "Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
);
set_exception_handler(static function (Throwable $error): void {
    error_log((string) $error);
    failPage(500, '処理を完了できませんでした。時間をおいてもう一度お試しください。');
});

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(array $source, string $key): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

function integer(string $value, int $min = 1, int $max = 2147483647): ?int
{
    $parsed = filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min, 'max_range' => $max],
    ]);
    return $parsed === false ? null : $parsed;
}

function redirect(string $path): never
{
    header("Location: $path", true, 303);
    exit();
}

function csrfField(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function isPost(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], input($_POST, 'csrf'))) {
        failPage(403, '画面を開き直して、もう一度お試しください。');
    }
    return true;
}

function currentMember(): ?array
{
    if (!isset($_SESSION['member_id'])) {
        return null;
    }
    $member = query('SELECT id,name,email,is_staff,password_hash FROM members WHERE id=?', [
        $_SESSION['member_id'],
    ])->fetch();
    if (
        !$member ||
        !hash_equals($_SESSION['identity'] ?? '', hash('sha256', $member['password_hash']))
    ) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }
    unset($member['password_hash']);
    return $member;
}

function requireMember(bool $staff = false): array
{
    $member = currentMember();
    if (!$member) {
        $login = $staff ? '/admin/login.php' : '/account/login.php';
        redirect($login . ($_SERVER['SCRIPT_NAME'] === '/checkout.php' ? '?next=checkout' : ''));
    }
    if ($staff && !$member['is_staff']) {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            redirect('/admin/login.php');
        }
        failPage(403, '店舗管理のアカウントでログインしてください。');
    }
    return $member;
}

function signIn(int $id, string $passwordHash): void
{
    if (isset($_SESSION['member_id']) && $_SESSION['member_id'] !== $id) {
        unset($_SESSION['cart'], $_SESSION['gift_wrap']);
    }
    session_regenerate_id(true);
    unset($_SESSION['csrf'], $_SESSION['checkout']);
    $_SESSION['member_id'] = $id;
    $_SESSION['identity'] = hash('sha256', $passwordHash);
}

function pageStart(string $title): void
{
    require __DIR__ . '/../templates/header.php';
}

function pageEnd(): void
{
    require __DIR__ . '/../templates/footer.php';
}

function failPage(int $code, string $message): never
{
    http_response_code($code);
    pageStart('お知らせ');
    echo '<h1>お知らせ</h1><p role="alert">' . h($message) . '</p><a href="/">商品一覧に戻る</a>';
    pageEnd();
    exit();
}

function yen(int $amount): string
{
    return '¥' . number_format($amount);
}

function pageLinks(string $path, int $page, int $pages, array $params = []): void
{
    if ($pages < 2) {
        return;
    }
    echo '<nav class="pages" aria-label="ページ送り">';
    foreach (['前のページ' => $page - 1, '次のページ' => $page + 1] as $label => $target) {
        if ($label === '次のページ') {
            echo '<span>' . $page . ' / ' . $pages . '</span>';
        }
        if ($target >= 1 && $target <= $pages) {
            echo '<a href="' .
                h($path . '?' . http_build_query(array_merge($params, ['page' => $target]))) .
                '">' .
                $label .
                '</a>';
        }
    }
    echo '</nav>';
}
