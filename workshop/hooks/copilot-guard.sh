#!/usr/bin/env bash
# GitHub Copilot CLI 用。AIがツールを使う直前に呼ばれる。
# 決済の鍵（.env）と注文調査ファイル（private/order-research.csv）を名指しした操作を止める。
# 名前で見分けるので、うっかりを止めるための仕組みで、抜け道をすべて塞ぐものではない。
set -u
input=$(cat)
if printf '%s' "$input" | grep -Eq '(^|[^A-Za-z0-9_.-])\.env([^A-Za-z0-9_.-]|$)|order-research\.csv'; then
  printf '%s\n' '{"permissionDecision":"deny","permissionDecisionReason":"研修の設定で、.env と private/order-research.csv は読み書きできません。"}'
fi
exit 0
