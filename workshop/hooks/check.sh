#!/usr/bin/env bash
# 編集後の検証（Claude Code・Codex・GitHub Copilot の共通）。
# AIがファイルを編集したりコマンドを実行したりした直後に、フックから呼ばれる。
#   1) 作業用のDBに、AIが bin/reset-db.php に書いた新しい列を足す（今ある注文は残す）
#   2) composer check（自動テストと静的解析）を実行する
#   3) 結果を storage/workshop-check.log に保存し、AIに知らせる
# フックはAIのサンドボックスの外で動くので、AIが自分ではつながれないDBにもつながる。
set -u
cd "$(dirname "$0")/../.."
tool="${1:-}"

# フックから渡される情報（JSON）を読む。Copilot 用の呼び出しでは空。
input=''
if [ -n "$tool" ]; then
  input=$(cat 2>/dev/null || true)
fi
field() {
  printf '%s' "$input" | php -r '$j = json_decode(stream_get_contents(STDIN), true); echo is_array($j) && is_string($j[$argv[1]] ?? null) ? $j[$argv[1]] : "";' "$1" 2>/dev/null || true
}
mode=$(field permission_mode)
event=$(field hook_event_name)
[ -n "$event" ] || event=PostToolUse

# 計画を立てている間は、まだ実装していない機能のテストが失敗して当然なので、検証しない。
if [ "$mode" = plan ]; then
  exit 0
fi

# 前回の検証からファイルが何も変わっていなければ、同じ結果になるので検証しない
# （AIがファイルを読んだだけのときなど）。
state=''
if [ -n "$tool" ]; then
  state=$({ git status --porcelain=v1 -uall; git diff HEAD; git ls-files -o --exclude-standard -z | xargs -0 cat 2>/dev/null; } | sha1sum | cut -d' ' -f1)
  if [ -f storage/.workshop-check.state ] && [ "$(cat storage/.workshop-check.state)" = "$state" ]; then
    exit 0
  fi
fi

echo '編集後の検証: composer check' >&2
mkdir -p storage
log=$(mktemp storage/.workshop-check.XXXXXX)
trap 'rm -f "$log"' EXIT
status=0
{
  # 作業用のDB（workshop）で、店舗の初期データが入っているときだけ、列の追加を行う。
  # 条件に合わないとき（本番に見立てたお店のDB・初期化前）は、DBに触れない。
  if [ "${DB_NAME:-}" = workshop ] && php -r '
      require "src/db.php";
      $ok = query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = \"members\"")->fetchColumn()
         && query("SELECT COUNT(*) FROM members WHERE is_staff = 1")->fetchColumn();
      exit($ok ? 0 : 1);' >/dev/null 2>&1; then
    if ! php bin/reset-db.php --if-empty >/dev/null 2>&1; then
      echo 'DBの更新（php bin/reset-db.php --if-empty）に失敗しました。bin/reset-db.php を確認してください。'
      status=2
    fi
  fi
  composer check || status=2
} </dev/null >"$log" 2>&1
mv "$log" storage/workshop-check.log
trap - EXIT
[ -z "$state" ] || printf '%s' "$state" > storage/.workshop-check.state

if [ "$status" -ne 0 ] && [ "$tool" = codex ]; then
  # Codex は終了コード2を受け取ると、AIが実行したコマンドの結果を「Blocked by hook」に置き換える。
  # それではAIがファイルを読めなくなるので、失敗も決まった形（JSON）で知らせ、終了コード0で返す。
  EVENT="$event" php -r '
    $log = (string) file_get_contents("storage/workshop-check.log");
    if (mb_strlen($log) > 4000) {
      $log = "…（前半は省略）\n" . mb_substr($log, -4000);
    }
    echo json_encode(["hookSpecificOutput" => [
      "hookEventName" => getenv("EVENT"),
      "additionalContext" => "編集後の検証フックで、作業用DBの更新と composer check を実行し、不合格でした。DBの更新とテストはこのフックが行うので、自分で実行し直す必要はありません。実行ログ（storage/workshop-check.log）の末尾:\n" . $log,
    ]], JSON_UNESCAPED_UNICODE), PHP_EOL;'
  exit 0
fi

if [ "$status" -ne 0 ]; then
  # 失敗は、AIに読ませるためにエラー出力へ出して終了コード2で返す。
  cat storage/workshop-check.log >&2
  exit 2
fi

if [ -n "$tool" ]; then
  # 成功は、終了コード0のエラー出力ではAIに届かないので、決まった形（JSON）で知らせる。
  summary=$(grep -E '^OK \(|\[OK\]' storage/workshop-check.log | tr '\n' ' ')
  EVENT="$event" SUMMARY="$summary" php -r '
    echo json_encode(["hookSpecificOutput" => [
      "hookEventName" => getenv("EVENT"),
      "additionalContext" => "編集後の検証フックで、作業用DBの更新と composer check を実行し、すべて合格しました（" . trim(getenv("SUMMARY")) . "）。結果は storage/workshop-check.log にあります。DBを使うコマンドを自分で実行し直す必要はありません。",
    ]], JSON_UNESCAPED_UNICODE), PHP_EOL;'
else
  cat storage/workshop-check.log >&2
fi
exit 0
