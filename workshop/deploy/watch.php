<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Tokyo');

/*
 * 本番に見立てたお店（8081番）の見張り役。
 * 自分の GitHub の main を見て、CI が緑になった版だけを本番のお店に反映する。
 * CI が赤・結果待ち・CI がまだない版は反映せず、本番のお店は前の版のまま。
 *
 * 使い方：コマンド用とは別のターミナルで  php workshop/deploy/watch.php
 * 止めるとき：Ctrl+C（本番のお店も止まる）
 */

$repoDir = dirname(__DIR__, 2);
$base = getenv('PROD_DIR') ?: '/srv/sanuki-select-prod';
$port = getenv('PROD_PORT') ?: '8081';
$token = getenv('GITHUB_TOKEN') ?: '';
$interval = $token !== '' ? 30 : 60;

$prodEnv = getenv();
$prodEnv['DB_NAME'] = getenv('PROD_DB_NAME') ?: 'workshop_prod';
$prodEnv['APP_STORAGE_DIR'] = $base . '/storage';
$prodEnv['SHOP_LABEL'] = '本番に見立てたお店：CIに合格した版だけが反映されます';

function say(string $message): void
{
    echo date('H:i:s') . '  ' . $message . PHP_EOL;
}

/** @return array{int, string} */
function run(array $command, ?string $cwd = null, ?array $env = null): array
{
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd, $env);
    if (!is_resource($process)) {
        return [1, 'コマンドを起動できません'];
    }
    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($process), trim((string) $output)];
}

function repoSlug(string $repoDir): ?string
{
    [, $url] = run(['git', '-C', $repoDir, 'remote', 'get-url', 'origin']);
    return preg_match('#github\.com[:/]([^/]+/[^/]+?)(?:\.git)?$#', $url, $m) ? $m[1] : null;
}

/** @return 'green'|'red'|'pending'|'none'|'error' */
function ciStatus(string $slug, string $sha, string $token): string
{
    $url = "https://api.github.com/repos/$slug/commits/$sha/check-runs?per_page=100";
    foreach ($token !== '' ? [$token, ''] : [''] as $useToken) {
        $headers = "User-Agent: sanuki-select-workshop\r\nAccept: application/vnd.github+json\r\n";
        if ($useToken !== '') {
            $headers .= "Authorization: Bearer $useToken\r\n";
        }
        $body = @file_get_contents($url, false, stream_context_create([
            'http' => ['header' => $headers, 'timeout' => 15, 'ignore_errors' => true],
        ]));
        $code = isset($http_response_header[0]) && preg_match('/\s(\d{3})\s?/', $http_response_header[0], $m) ? (int) $m[1] : 0;
        if ($code === 200 && is_string($body)) {
            $runs = json_decode($body, true)['check_runs'] ?? [];
            if ($runs === []) {
                return 'none';
            }
            // 店の検証（composer check）の結果だけを見る。別のチェックが緑でも反映しない。
            $check = null;
            foreach ($runs as $run) {
                if (($run['name'] ?? '') === 'composer check') {
                    $check = $run;
                }
            }
            if ($check === null) {
                return 'pending';
            }
            if (($check['status'] ?? '') !== 'completed') {
                return 'pending';
            }
            return ($check['conclusion'] ?? '') === 'success' ? 'green' : 'red';
        }
    }
    return 'error';
}

/** @return resource|null */
function startShop(string $docroot, string $port, array $env)
{
    $process = proc_open(
        ['php', '-S', "0.0.0.0:$port", '-t', $docroot],
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
        $pipes,
        dirname($docroot),
        $env,
    );
    usleep(700000);
    return is_resource($process) ? $process : null;
}

/** @param resource|null $process */
function stopShop($process): void
{
    if (is_resource($process)) {
        proc_terminate($process);
        proc_close($process);
    }
}

function shopOpens(string $port): bool
{
    $body = @file_get_contents("http://127.0.0.1:$port/", false, stream_context_create([
        'http' => ['timeout' => 10, 'ignore_errors' => true, 'follow_location' => 0],
    ]));
    return isset($http_response_header[0]) && str_contains($http_response_header[0], ' 200') && is_string($body);
}

$slug = repoSlug($repoDir);
if ($slug === null) {
    say('自分の GitHub のリポジトリが見つかりません。git remote get-url origin を確かめてください。');
    exit(1);
}
try {
    new PDO(
        'mysql:host=' . (getenv('DB_HOST') ?: '127.0.0.1') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . $prodEnv['DB_NAME'],
        getenv('DB_USER') ?: 'shop',
        getenv('DB_PASSWORD') ?: '',
    );
} catch (Throwable) {
    say('本番用のデータベース（' . $prodEnv['DB_NAME'] . '）に接続できません。新しく作った Codespace で起動してください。');
    exit(1);
}

foreach (["$base/releases", "$base/storage", "$base/waiting/public"] as $dir) {
    is_dir($dir) || mkdir($dir, 0700, true);
}
file_put_contents("$base/waiting/public/index.html", '<!doctype html><meta charset="utf-8"><title>本番に見立てたお店</title>'
    . '<p style="font:16px sans-serif;padding:2em">本番に見立てたお店です。まだ反映された版がありません。<br>'
    . 'main の CI が緑になると、ここにお店が出ます。</p>');

$deployed = is_file("$base/current") ? trim((string) file_get_contents("$base/current")) : '';
$shop = startShop($deployed !== '' ? "$base/releases/$deployed/public" : "$base/waiting/public", $port, $prodEnv);
say("見張りを始めました（$slug の main を {$interval} 秒ごとに確かめます。止めるときは Ctrl+C）");
say("本番に見立てたお店は、ポート $port で開けます。");
$lastMessage = '';

while (true) {
    [$fetchCode, $fetchOut] = run(['git', '-C', $repoDir, 'fetch', '--no-write-fetch-head', '-q', 'origin', 'main']);
    [, $sha] = run(['git', '-C', $repoDir, 'rev-parse', 'refs/remotes/origin/main']);
    $short = substr($sha, 0, 7);
    $message = '';
    if ($fetchCode !== 0 || !preg_match('/^[0-9a-f]{40}$/', $sha)) {
        $message = 'GitHub から main を取れませんでした。少し待って、もう一度確かめます。';
    } elseif ($sha === $deployed) {
        $message = "本番は最新の版（{$short}）です。";
    } else {
        $status = ciStatus($slug, $sha, $token);
        if ($status === 'green') {
            say("main の最新（{$short}）の CI が緑です。本番に反映します…");
            $dir = "$base/releases/$sha";
            run(['rm', '-rf', $dir]);
            mkdir($dir, 0700, true);
            [$code, $out] = run(['sh', '-c', 'git -C "$1" archive "$2" | tar -x -C "$3"', 'sh', $repoDir, $sha, $dir]);
            if ($code === 0) {
                [$code, $out] = run(['php', 'bin/reset-db.php'], $dir, $prodEnv);
            }
            if ($code !== 0) {
                $message = "反映に失敗したので、本番は前の版のままです（{$short}）。\n" . $out;
            } else {
                stopShop($shop);
                $shop = startShop("$dir/public", $port, $prodEnv);
                if (shopOpens($port)) {
                    $deployed = $sha;
                    file_put_contents("$base/current", $sha);
                    $message = "反映しました（{$short}）。本番に見立てたお店を再読み込みしてください。";
                } else {
                    stopShop($shop);
                    $shop = startShop($deployed !== '' ? "$base/releases/$deployed/public" : "$base/waiting/public", $port, $prodEnv);
                    $message = "反映した版のトップページが開かなかったので、前の版に戻しました（{$short}）。";
                }
            }
        } elseif ($status === 'red') {
            $message = "main の最新（{$short}）は CI が赤なので反映しません。本番は前の版のままです。";
        } elseif ($status === 'pending') {
            $message = "main の最新（{$short}）は CI の結果待ちです。";
        } elseif ($status === 'none') {
            $message = "main の最新（{$short}）には CI がまだないので反映しません。";
        } else {
            $message = 'GitHub に CI の結果を聞けませんでした。少し待って、もう一度確かめます。';
        }
    }
    if ($message !== $lastMessage) {
        say($message);
        $lastMessage = $message;
    }
    sleep($interval);
}
