#!/usr/bin/env bash
# 研修用：Claude Code・Codex・GitHub Copilot CLI に、この店舗のフォルダを「信頼済み」と覚えさせる。
# 当日は、起動のたびに英語の信頼の確認が出ないようにし、選び間違いで設定やフックが外れるのを防ぐ。
# 自分で作ったものや知らないフォルダでは、本来は中身を確かめてから信頼する（第5部の講義で扱う）。
set -eu
dir="${1:-$(cd "$(dirname "$0")/.." && pwd)}"

# Codespaces を開き直すと、同じフォルダが /workspaces/<リポジトリ名> の名前で開くことがある。
# どちらの名前で開いても信頼済みになるよう、同じ場所を指す名前をすべて登録する。
dirs=("$dir")
for w in /workspaces/*/; do
  w="${w%/}"
  if [ -d "$w" ] && [ "$w" -ef "$dir" ] && [ "$w" != "$dir" ]; then dirs+=("$w"); fi
done

trust_one() {
  d="$1"

  # Claude Code：~/.claude.json の projects に信頼済みと記録する
  php -r '
  $f = getenv("HOME") . "/.claude.json";
  $d = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
  $d["projects"][$argv[1]]["hasTrustDialogAccepted"] = true;
  file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
  ' "$d"

  # Codex：~/.codex/config.toml に信頼済みのプロジェクトとして足す
  mkdir -p "$HOME/.codex"
  touch "$HOME/.codex/config.toml"
  if ! grep -qF "[projects.\"$d\"]" "$HOME/.codex/config.toml"; then
    printf '\n[projects."%s"]\ntrust_level = "trusted"\n' "$d" >> "$HOME/.codex/config.toml"
  fi

  # GitHub Copilot CLI：~/.copilot/config.json の trustedFolders に足す
  mkdir -p "$HOME/.copilot"
  php -r '
  $f = getenv("HOME") . "/.copilot/config.json";
  $d = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
  $d["trustedFolders"] = array_values(array_unique(array_merge($d["trustedFolders"] ?? [], [$argv[1]])));
  file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
  ' "$d"
}

# 研修の間の共通設定（参加者の画面をそろえるため。1回だけ書けばよい）
# Claude Code：契約によっては、許可を求めずに動く auto mode で始まる。今日は許可を求める方式で始める
php -r '
$f = getenv("HOME") . "/.claude/settings.json";
@mkdir(dirname($f), 0700, true);
$d = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
$d["permissions"]["defaultMode"] = "default";
file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
'
# Codex：起動時の「Update available!」を出さない（版は研修用に固定している）
mkdir -p "$HOME/.codex"
touch "$HOME/.codex/config.toml"
if ! grep -q '^check_for_update_on_startup' "$HOME/.codex/config.toml"; then
  { echo 'check_for_update_on_startup = false'; cat "$HOME/.codex/config.toml"; } > "$HOME/.codex/config.toml.tmp"
  mv "$HOME/.codex/config.toml.tmp" "$HOME/.codex/config.toml"
fi

for d in "${dirs[@]}"; do
  trust_one "$d"
  echo "Claude Code・Codex・Copilot に $d を信頼済みとして登録しました。"
done
