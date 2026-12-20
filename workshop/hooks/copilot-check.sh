#!/usr/bin/env bash
# GitHub Copilot CLI 用。AIがツールを使った直後に呼ばれる。
# ファイルを変えうる操作（編集・作成・シェル）の後だけ、編集後の composer check を走らせる。
set -u
input=$(cat)
if printf '%s' "$input" | grep -Eq '"(toolName|tool_name)"[[:space:]]*:[[:space:]]*"(edit|create|bash|write|str_replace|apply_patch|Edit|Write|Bash)"'; then
  bash "$(dirname "$0")/check.sh" || true
fi
exit 0
