<?php
declare(strict_types=1);

// 第4部の演習用。送料を決める関数 shippingFee() に、わざと不具合を入れる。
// 入れる不具合：税込の商品合計を税抜の金額に直してから、送料無料かどうかを判定してしまう。
// AIが第2・3部でコードをどう組み替えていても当たるように、shippingFee() の先頭に1行を足す。
//
// 使い方（お店のフォルダのいちばん上で実行する）
//   php shipping-bug.php --check   書き換えられるかを確かめるだけ（ファイルは変えない）
//   php shipping-bug.php           書き換える

$checkOnly = in_array('--check', $argv, true);
$pattern = '/^([ \t]*)function\s+shippingFee\s*\(\s*(?:int\s+)?(\$\w+)[^)]*\)[^{;]*\{[ \t]*\r?\n/m';

$targets = [];
foreach (glob('src/*.php') ?: [] as $file) {
    $source = (string) file_get_contents($file);
    if (preg_match_all($pattern, $source, $matches, PREG_SET_ORDER) > 0) {
        foreach ($matches as $match) {
            $targets[] = [$file, $source, $match];
        }
    }
}

if (count($targets) !== 1) {
    fwrite(STDERR, count($targets) === 0
        ? "src/ の中に、送料を決める関数 shippingFee() が見つかりません。この画面を講師に見せてください。\n"
        : "shippingFee() が2か所以上にあります。この画面を講師に見せてください。\n");
    exit(1);
}

[$file, $source, $match] = $targets[0];
[$head, $indent, $variable] = $match;
$bug = "$indent    $variable = intdiv($variable * 100, 110); // 税抜の金額に直してから判定する\n";

if (str_contains($source, $bug)) {
    fwrite(STDERR, "$file の shippingFee() は、すでに書き換えてあります。\n");
    exit(1);
}

if ($checkOnly) {
    echo "$file の shippingFee() を書き換えられます。\n";
    exit(0);
}

$position = strpos($source, $head) + strlen($head);
file_put_contents($file, substr($source, 0, $position) . $bug . substr($source, $position));
echo "$file の shippingFee() に、不具合の1行を入れました。\n";
