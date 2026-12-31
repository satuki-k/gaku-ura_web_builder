# 静的サイト向け学裏ライブラリ
学裏ライブラリ( https://github.com/satuki-k/gaku-ura_web_tool )を、静的ビルドするツールです。

基本的なディレクトリ構造と使い方は同じですが、ヘッダーやセッション機能は使えません。
ユーザー登録機能も不可能です。

## 使い方
* html/mdファイル: http://bq.f5.si/?Page=GakuUraEX::text
* cssファイル: http://bq.f5.si/?Page=GakuUraEX::css
* jsファイル: http://bq.f5.si/?Page=GakuUraEX::javascript

gaku-ura libと同様に、gaku-ura/data/home以下のhtmlやcssを追加・編集すると、WEBページが作れます。

ただし、gaku-ura libとはことなり、ビルド後のパスは「?Page=ファイル名」ではなく、「/ファイル名/index.html」となります。
ファイル名が「index.」で始まる場合は、「/index.html」にビルドされます。

また、テンプレートのhtmlや共通css、ライブラリは、gaku-ura/data/default以下にあります。

ビルド設定ファイルは、gaku-ura/conf/gaku-ura.confです。

## こんな人におすすめ
* サーバーサイドプログラムが使えない環境でサイト公開したい
* github pagesや、cloudflare pagesを使って静的サイトを作りたい
* サーバーに完全なソースコードをアップロードしたくない
* サーバーのストレージを節約したい

## cloudflare pagesで使う場合 (GitHub Actions + Cloudflare Pages)

リポジトリは非公開（Private）のまま、**GitHub Actions**上でPHPによるビルド(Ex: `build.sh` )を実行し、生成された静的ファイル(`dist/`)を **Cloudflare Pages** へ自動デプロイして公開します。

---

### 全体の仕組み

1. ローカルでコードを編集し、GitHub（`main` ブランチ）へ `push`
2. GitHub Actions が起動し、PHP環境をセットアップして `./build.sh` を実行
3. 生成された `./dist` フォルダを Wrangler 経由で Cloudflare Pages（Direct Upload）へ転送
4. Cloudflare Pages からカスタムドメインで公開

---

### 初期セットアップ手順

#### 1. GitHub リポジトリの作成
1. GitHub で新しいリポジトリを **Private（非公開）** で作成します。
   - リポジトリ名例: `homepage_static`（アンダースコア `_` を含んでいても問題ありません）
2. ローカルのソースコード一式を `main` ブランチに `push` します。

---

#### 2. Cloudflare Pages プロジェクトの作成（直接アップロード）
Git連携モードではなく、**外部（GitHub Actions）からのアップロードを受け付けるモード**で作成します。

1. [Cloudflare ダッシュボード](https://dash.cloudflare.com/) にログインします。
2. 左メニューの **Workers & Pages** ＞ **アプリケーションの作成** ＞ **Pages** タブを開きます。
3. **「直接アップロード (Direct upload)」** を選択します。
4. プロジェクト名を入力します（例: `static-website`）。
   - * `deploy.yml` の `--project-name=` と完全に一致させる必要があります（`-` と `_` の違いに注意）。
5. フォルダのアップロード画面が出ますが、何もアップロードせずダッシュボードに戻って構いません。

---

### 3. Cloudflare のアカウントID・APIトークンの取得
21429fcb81a8c1e5939da23e36b1dda4
cfut_dEx3I0luFzJq8P52rj7jV6W6iNdnA0oYWA4j2TA1e7b3a469

#### アカウントIDの確認
1. Cloudflare ダッシュボードの **「アカウント ホーム (Account Home)」** を開きます。
2. ブラウザのURL（`https://dash.cloudflare.com/<32文字の英数字>`）にある **32文字の英数字** を控えます。

#### APIトークンの作成
1. 右上のプロフィールアイコン ＞ **API トークン** ＞ **トークンを作成** を開きます。
2. **「カスタム トークンを作成する」** の「始める」をクリックします。
3. **アクセス許可 (Permissions)** に以下の **2行** を設定します（スコープの行が分かれていることに注意）。

| 左側 (Scope) | 中央 (Specific) | 右側 (Permission) | 用途 |
| :--- | :--- | :--- | :--- |
| **アカウント** | Cloudflare Pages | **編集** | デプロイ（アップロード）用 |
| **ユーザー** | ユーザー詳細 | **読み取り** | Wrangler の認証エラー（403）回避用 |

4. トークンを作成し、表示された文字列をコピーします。

---

#### 4. GitHub Secrets の登録
1. GitHub リポジトリの **Settings** ＞ **Secrets and variables** ＞ **Actions** を開きます。
2. **New repository secret** から以下の2つを登録します。
   - `CLOUDFLARE_API_TOKEN` : 作成したAPIトークン
   - `CLOUDFLARE_ACCOUNT_ID` : 控えた32文字のアカウントID

---

#### 5. GitHub Actions ワークフローの作成
リポジトリ内に `.github/workflows/deploy.yml` を作成し、以下の内容を記述して `push` します。

```yaml
name: GitHubでビルドしてCloudflareへデプロイ

on:
  push:
    branches:
      - main
  workflow_dispatch:

jobs:
  build-and-deploy:
    runs-on: ubuntu-latest
    steps:
      - name: リポジトリのチェックアウト
        uses: actions/checkout@v4

      - name: PHPのセットアップ
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.5'

      - name: ビルドスクリプト (build.sh) の実行
        run: |
          chmod +x build.sh
          ./build.sh

      - name: Cloudflare Pages へのデプロイ
        uses: cloudflare/wrangler-action@v3
        with:
          apiToken: ${{ secrets.CLOUDFLARE_API_TOKEN }}
          accountId: ${{ secrets.CLOUDFLARE_ACCOUNT_ID }}
          packageManager: npm
          command: pages deploy ./dist --project-name=homepage-static


#### 6. 古いワークフローの削除

```yaml
name: 古いワークフロー履歴の自動削除

on:
  # 1. 定期実行（スケジュール）の設定
  # 毎週日曜日（UTC 0:00 = 日本時間 9:00）に自動実行
  schedule:
    - cron: '0 0 * * 0'

  # 手動でも実行できるようにするボタン
  workflow_dispatch:

permissions:
  actions: write # ワークフローの履歴を削除するために必須の権限

jobs:
  cleanup:
    runs-on: ubuntu-latest
    steps:
      # GitHub公式の履歴削除アクションを使用
      - name: 30日以上前の古い実行履歴を削除
        uses: Mattraks/delete-workflow-runs@v2
        with:
          token: ${{ secrets.GITHUB_TOKEN }}
          repository: ${{ github.repository }}
          retain_days: 30       # 過去何日分の履歴を残すか（30日分あればトラブル時の確認に十分です）
          keep_minimum_runs: 5  # 最低でも直近の何回分を残すか（すべて消えるのを防ぐセーフティ）
```

