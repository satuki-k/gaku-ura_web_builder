# 静的サイト向け学裏ライブラリ
学裏ライブラリ( https://github.com/satuki-k/gaku-ura_web_tool )を、静的ビルドするツールです。

基本的なディレクトリ構造と使い方は同じですが、ヘッダーやセッション機能は使えません。
ユーザー登録機能も不可能です。

## 使い方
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

