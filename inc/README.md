# inc modules guide

`functions.php` はエントリーポイントとして最小化し、実装は `inc/<役割>/` に分割しています。
読み込む一覧と順番は `functions.php` の `$mytheme_modules` にまとめています。

## テーマ全体の配置

```
mytheme/
├─ *.php              テンプレート（WordPressの仕様でテーマ直下に置く必要がある）
├─ style.css / screenshot.png / functions.php
├─ inc/               PHPの機能モジュール（このフォルダ）
├─ assets/
│  ├─ css/            main.css（全ページ共通）と pages/（ページ専用）。*.min.css は npm run build:css で生成
│  ├─ js/
│  ├─ images/         Web用に書き出した画像
│  └─ audio/
├─ data/              クイズの問題データ（外部から直接見えないよう .htaccess で保護）
├─ it1-code-pocket/   情報Ⅰコードポケット（静的HTMLアプリ）
└─ _dev/              開発用ファイル（本番では不要。詳細は _dev/README.md）
```

## module map

### core/ — 基盤
- `bootstrap-init.php` 初期整備（固定ページ作成、メニュー初期化、管理画面での一度きり処理）
- `assets-and-templates.php` CSS/JS の読み込み、テンプレート探索、ナビのBEMクラス
- `seo.php` meta/OGP、JSON-LD、robots、sitemap
- `performance-optimizations.php` 不要なWP機能の削減、resource hints、トップページのクエリキャッシュ
- `image-optimizations.php` 画像属性の補完、画像サイズ・品質・アップロード制御
- `media-helpers.php` `mytheme_picture_tag()`、プロフィール画像の取得
- `accessibility-analytics.php` SVGのアクセシビリティ補助、GA4の遅延読み込み

### content/ — 記事まわり
- `column-support.php` 学習コラムのテーマ分類、カテゴリ整備、目次ショートコード
- `post-engagement.php` 閲覧数カウント、関連記事
- `post-card-renderer.php` 記事タイル（一覧・トップ・検索で共通のカード）
- `search-support.php` 検索
- `internal-links.php` パンくず、関連ページ、次に読む提案
- `navigation-maintenance.php` メニュー整備、電子書籍ページ
- `legal-content.php` お問い合わせ・プライバシーポリシー・免責事項（本文は `legal/`）
- `angle-lab.php` アプリ「Angle Lab」の `/angle-lab/`・`/angle-lab/privacy/`・`/angle-lab/support/`（テンプレートは `page-angle-lab.php`、CSSは `pages/angle-lab.css`。広告は読み込まない）

### post-types/ — カスタム投稿タイプ
- `dictionary.php` 用語辞書
- `news.php` お知らせ
- `beengineer-news.php` BeEngineer通信
- `works.php` 開発作品（初期データは `work-seed-content.php`）
### videos/ — 自分のYouTubeチャンネルの自動連携（動画で学ぶ）
YouTube公式のRSS（Atom）フィードを WP-Cron（`k5_youtube_sync_event`、1時間ごと）で取得し、非公開の投稿タイプ `k5_video` に保存する。動画を公開すれば、TOPと `/videos/` に自動で並ぶ。
- `video-config.php` チャンネルID・URL・表示件数などの設定（チャンネル変更はここだけ）
- `video-store.php` 投稿タイプ `k5_video`（公開＝表示、下書き＝非表示）、保存・更新、表示用キャッシュの削除
- `video-api.php` YouTube Data API v3 での全動画取得（管理画面でAPIキーを設定したときだけ使う。RSSは最新15件しか返さないため）
- `video-sync.php` フィードの取得と解析、二重実行の防止、取得状態の記録、WP-Cron登録
- `video-admin.php` 管理画面「YouTube連携」（状態表示・今すぐ取得）と動画ごとの表示・種類設定
- `video-display.php` 動画カード、TOPの「動画で学ぶ」、再生モーダル、`videos.css` / `videos.js` の読み込み
- テンプレートは `page-videos.php`。動画詳細ページは作らない

### apps/ — サイト内アプリ
- `science-quiz.php` / `japanese-quiz.php` クイズ（問題データは `data/`）
- `it1-code-pocket.php` 情報Ⅰコードポケットの配信

### ui/ — UI・外部連携
- `sns-menus.php` シェアメニューとSNSリンク

## editing rules

- 新機能は、役割が合う既存モジュールに追加する。
- 合う場所がない場合は該当フォルダに新規ファイルを作り、`functions.php` の `$mytheme_modules` に追加する。
- `functions.php` には実装ロジックを増やさず、読み込みと最小限の基盤処理に限定する。
- CSS を編集したら `npm run build:css` で `.min.css` を再生成する（min がソースより古いとソースが使われる）。
