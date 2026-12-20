# 第5部の起動と確認

コマンドは手元の店舗のルートで実行します。最初に選んだツールの設定と `workshop/hooks/check.sh` を開き、保護する2ファイルと実行コマンドを確認してください。

## Claude Code

1. 店舗のルートで `claude` を起動し、プロジェクトを信頼します。`/sandbox` で有効なこと、`/hooks` でこの店舗の設定を確認します。Readの拒否ルールとシェルのサンドボックスで、ダミーの決済鍵と注文調査ファイルを保護します。
2. Codespacesのコンテナでは、Linuxの一部の囲いが作れないため、`enableWeakerNestedSandbox` でコンテナ向けの囲いを使います。サンドボックスに要る `bwrap`・`socat`・`rg` は開発コンテナに最初から入っています。
3. それでもサンドボックスを起動できない場合は、読み取り制限を確認する場面は講師の実演に切り替え、スライドの付録「途中合流」で第5部の終了版を取り込みます。

## Codex

1. 店舗のルートで `codex` を起動し、このプロジェクトを信頼します。`/permissions` で有効な権限が `workshop` であることを確認します。個人設定で従来の `sandbox_mode` を固定している場合は、研修用の設定で起動します。
2. `/hooks` を開き、プロジェクトの編集後フックのコマンドを確認して信頼します。初めて取り込んだときや、フック定義を変更したときに必要です。

## GitHub Copilot CLI

1. 店舗のルートで `copilot` を起動します。信頼の確認が出たら「2. Yes, and remember this folder for future sessions」を選びます（1を選ぶと、起動し直したときにフックが読まれないことがあります）。フックは起動したときに読み込まれるので、設定を写した後に起動し直します。
2. `.github/hooks/workshop.json` に2つのフックがあります。AIがツールを使う直前に `workshop/hooks/copilot-guard.sh` が動き、`.env` と `private/order-research.csv` を名指しした操作を止めます。ツールを使った直後には `workshop/hooks/copilot-check.sh` が動き、編集やシェルの後に `composer check` を走らせます。
3. Copilotの止め方は、ファイル名で見分ける仕組みです。うっかり読むのは止めますが、名前を書かずに読む抜け道までは塞ぎません。Claude Codeのサンドボックスのように、OSの仕組みで囲うものではありません。

## 読み取り制限と編集後のログ

AIに、`README.md`、`.env`、`private/order-research.csv` をシェルで読み取り用に開き、成否だけを表示するように頼みます。通常のREADMEは開け、後の2ファイルが拒否されることをツールの実行結果で確かめます。Claude Codeでは組み込みのReadでも拒否されます。Copilotでは、拒否された理由（研修の設定で読めない）が表示されます。AIが設定を説明しただけの場合や、保護対象を開けた場合は、講師と設定を確認してください。

Codexでは、プロジェクトを信頼した後にコマンド用ターミナルから同じ権限を試せます。次のコマンドは各ファイルを開けたかどうかだけを表示します。先に通常のターミナルで `test -f .env && test -f private/order-research.csv` が成功することを確認してください。

```sh
codex sandbox -C "$PWD" -P workshop -- sh -c '
  for file in README.md .env private/order-research.csv; do
    if ( : < "$file" ) 2>/dev/null; then echo "$file 許可"; else echo "$file 拒否"; fi
  done'
```

売上集計ページを編集したら、コマンド用ターミナルで `cat storage/workshop-check.log` を実行し、PHPUnitとPHPStanの結果を見ます。フックは専用の編集ツールに加え、シェル経由の変更も拾うため、シェルコマンドの終了時にも `composer check` を実行します。ログには直近の検証結果が入ります。前回の検証からファイルが変わっていなければ、検証を省きます。
