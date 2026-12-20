# NExT Template Hierarchy Lens

[English](README.en.md) | 日本語

[![Try in WordPress Playground](https://img.shields.io/badge/Try_in-WordPress_Playground-3858e9?logo=wordpress&logoColor=white)](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/AtsushiA/NExT-Template-Hierarchy-Lens/main/.wordpress-org/blueprints/blueprint-ja.json)

サイトエディターの「テンプレート」一覧に、**編集済みのバッジ**、**編集済みだけの絞り込み**、**テンプレート階層のツリー表示**を追加するプラグインです。テンプレートパーツの一覧にも、編集済みのバッジと絞り込みを追加します。外観 ＞ **テンプレート階層** の専用画面では、まだ作っていないテンプレートも含めて階層全体を見渡せます。ログインして公開ページを見ているときは、**アドミンバー**にそのページで使われているテンプレートを表示します。

テーマのテンプレートをどれだけ編集したか、どのテンプレートがどの投稿タイプの、どの画面用なのかを、一覧のまま確かめられます。

---

## 特徴

- **編集状態のバッジ** — テーマのテンプレートを編集したものに「編集済み」、テーマにないテンプレートを新しく作ったものに「ユーザー作成」のバッジを付けます。バッジにマウスを乗せると最終更新日時が出ます。未編集のテンプレートには何も付けません。
- **編集状態で絞り込み** — 「編集状態」フィルター（含む／含まない）と、サイドバーの **「編集済み」** ビューを追加します。「編集済み」ビューには、編集済みとユーザー作成のテンプレートだけが並びます。
- **テンプレート階層ビュー** — サイドバーの **「テンプレート階層」** ビューで、テンプレートを投稿タイプごとのグループに分け、ツリーとして表示します。
  - 「ニュースのアーカイブ ＞ ニュースに付けたタクソノミー ＞ そのターム」のように、**投稿タイプのアーカイブの下にタクソノミーを置きます**。
  - 2 つ以上の投稿タイプに付いたタクソノミーは「共有タクソノミー」にまとめ、関連する投稿タイプ名（例：「関連：投稿・ニュース」）を表示します。
  - まだ作っていない祖先のテンプレートは「（未作成）archive-news ›」のように淡色で示します。
- **次点テンプレート** — そのテンプレートがなかった場合に WordPress が代わりに使うテンプレートを「次点」列に出します。マウスを乗せると、WordPress がテンプレートを探す順番を、あり（✓）／未作成（✗）付きで表示します。
- **テンプレート階層画面** — 外観 ＞ **テンプレート階層** に、ツリー専用の画面を追加します。
  - まだ作っていない標準テンプレートや、投稿タイプ・タクソノミー用のテンプレート（例：`archive-news`）も「未作成」の節として表示し、代わりに使われるテンプレートを示します。
  - 「論理ツリー」（投稿タイプごと）と「フォールバック順」（WordPress が実際に代わりを探す順）を切り替えられます。
  - 「未作成を隠す」で、既存のテンプレートだけのツリーにできます。
  - タイトルをクリックすると、そのテンプレートをサイトエディターで開きます。
- **公開ページのアドミンバー** — ログインして公開ページを見ているとき、アドミンバーの「サイトを編集」の右に「テンプレート: 個別投稿（編集済み）」のように、そのページの表示に使われているテンプレートを出します（0.4.0 から）。クリックするとサイトエディターで開きます。マウスを乗せると、次の内容が分かります。
  - **テンプレート**：スラッグ、編集状態、提供元（テーマのファイル `templates/single.html`／データベース／プラグイン）、テーマ（子テーマなら親テーマも）
  - **使われる順**：WordPress がこのページのために探したテンプレートを、優先度の高い順に ✓（あり）／✗（未作成）付きで並べ、実際に使ったものに「使用中」を付けます（例：`single-post-hello` ✗ → `single-post` ✗ → `single` ✓ 使用中）
  - **テンプレートパーツ**：読み込まれたパーツ（入れ子も含む）を、エリアと編集状態付きで。見つからないパーツは「見つかりません」と出します
  - **パターン**：読み込まれたパターンと、テーマのファイル（例：`patterns/header.php`）。どのファイルを直せばよいかが分かります
  - **テンプレート階層画面で見る**：テンプレート階層画面のフォールバック順を開き、このテンプレートの行を強調します
  - PHP のテンプレートで表示されたときは「PHP テンプレート: single.php」と出します。参考にした [Show Current Template](https://wordpress.org/plugins/show-current-template/) のブロックテーマ版です
- **テンプレートパーツにも対応** — パターン ＞ テンプレートパーツ の一覧にも、同じバッジと「編集状態」フィルターを追加します（ツリーと「次点」はテンプレートだけ）。
- **コアの画面に追加するだけ** — サイトエディターの公開 API（Entity Fields API とビュー設定）を使い、コアのビューやフィールドを削除・上書きしません。無効化すれば追加分が消えるだけです。
- **日本語訳を同梱**

---

## 画面

サイトエディター ＞ **テンプレート**（`/wp-admin/site-editor.php?p=/template`）のサイドバーに、次の 2 つのビューが追加されます。

| ビュー | URL |
|---|---|
| 編集済み | `site-editor.php?p=/template&activeView=ntmhl-customized` |
| テンプレート階層 | `site-editor.php?p=/template&activeView=ntmhl-tree` |

「テンプレート一覧」など既存のビューには「編集状態」の列（バッジ）とフィルターが加わります。「次点」の列は「表示オプション」から追加できます。

外観 ＞ **テンプレート階層**（`/wp-admin/themes.php?page=ntmhl-hierarchy`）は、テーマの編集権限（`edit_theme_options`）がある人に、ブロックテーマのときだけ表示されます。

| 表示 | URL |
|---|---|
| 論理ツリー（既定） | `themes.php?page=ntmhl-hierarchy` |
| フォールバック順 | `themes.php?page=ntmhl-hierarchy&mode=fallback` |
| 未作成を隠す | 上の URL に `&missing=0` を付ける |

公開ページの**アドミンバー**の項目は、テーマの編集権限（`edit_theme_options`）がある人に、ブロックテーマのときだけ表示されます。ユーザーのプロフィールで「サイトを見るときにツールバーを表示する」が有効なことが前提です。権限は `ntmhl_admin_bar_capability` フィルターで変えられます。

サイトエディター ＞ パターン ＞ **テンプレートパーツ**（`/wp-admin/site-editor.php?p=/pattern&postType=wp_template_part&categoryId=all-parts`）の一覧と、ヘッダー・フッターなどのエリアごとの一覧にも、「編集状態」の列（バッジ）とフィルターが加わります。

---

## テンプレート階層ツリーの考え方

ツリーは「**どの投稿タイプの、どの画面用のテンプレートか**」で組み立てた論理ツリーです。WordPress のフォールバック順（`get_template_hierarchy()`）を土台にしています。ただし、タクソノミーのテンプレートだけは、そのタクソノミーが付いた投稿タイプのアーカイブの下に置きます。

```
サイト全体
  インデックス              index
  アーカイブ                archive
投稿
  ブログホーム              home            [編集済み]
    └ カテゴリー            category
      └ お知らせ            category-news   [ユーザー作成]   次点：category
  個別投稿                  single          [編集済み]
ニュース（news）
  ニュースアーカイブ        archive-news                     次点：archive
    └ ジャンル              taxonomy-genre  [ユーザー作成]   次点：archive
共有タクソノミー
  地域                      taxonomy-area   関連：投稿・ニュース
カスタムテンプレート
  ブランク                  template-page-blank
```

実際のフォールバックでは、`taxonomy-genre` の次に使われるのは `taxonomy` → `archive` で、`archive-news` ではありません。この違いは「次点」列で確かめられます。

---

## 必要環境

- **WordPress**: 7.2 以上（Entity Fields API を使うため）。それより古いバージョンでは、プラグイン画面に通知を出すだけで何もしません。
- **PHP**: 7.4 以上
- **ブロックテーマ**（サイトエディターのテンプレート一覧に表示するため）

---

## インストール

1. [Releases](https://github.com/AtsushiA/NExT-Template-Hierarchy-Lens/releases) から `next-template-hierarchy-lens-x.y.z.zip` をダウンロード
2. WordPress 管理画面 ＞ プラグイン ＞ 新規追加 ＞ プラグインのアップロード で zip をアップロードし、有効化
3. サイトエディター ＞ テンプレート、または 外観 ＞ テンプレート階層 を開く。公開ページでは、アドミンバーにテンプレートが表示されます

インストールせずに試すには、冒頭の「Try in WordPress Playground」ボタンを押してください。ブラウザの中で動く WordPress（[WordPress Playground](https://wordpress.org/playground/)）に WordPress.org のプラグインを入れ、サイトエディターのテンプレート一覧を開きます。バッジが見えるように、「個別投稿」のテンプレートとフッターのテンプレートパーツを編集済みにし、「Hello world!」の投稿用のテンプレートを作ってあります。サイトは日本語です。英語のサイトは [README.en.md](README.en.md) のボタンから開けます。

---

## 既知の制約

- **ビューの変更は全ビューで共有されます**（WordPress コアの仕様）。「テンプレート一覧」で並び順や表示する列を変えると、「テンプレート階層」ビューにも引き継がれます。グループの順序は保たれますが、グループ内がツリーの順に並ばなくなります。そのときは、画面に出る「ビューをリセット」で元に戻してください。
- 「テンプレート階層」ビューは 1 ページ 100 件です。テンプレートが 100 件を超えると、グループがページをまたぐことがあります。
- テンプレートパーツには「編集済み」ビューを追加しません。パターン画面はサイドバーのビューに設定した絞り込みを使わず、エリアで一覧を分けるだけなので、追加しても一覧が空になるためです。代わりに「編集状態」フィルターを使ってください。テンプレートパーツの表示設定は全エリアで共通なので、一度絞り込めばヘッダーやフッターなどのエリアにも引き継がれます。
- テンプレートパーツはツリー表示の対象外です（コアがエリアごとに分類しているため）。
- サイトエディターの「テンプレート階層」ビューでは、まだ作っていないテンプレートは行にならず、子孫のパンくずで示します。未作成のテンプレートも節として見るには、外観 ＞ テンプレート階層 を使ってください。
- テンプレート階層画面は表示だけを行います。未作成の節からテンプレートを作る機能はありません（コアに、スラッグを指定して作成画面を開く方法がないため）。作るときは、サイトエディターの「新しいテンプレートを追加」を使ってください。
- テンプレート階層画面のフォールバック順は、WordPress の `get_template_hierarchy()` が返す順です。`template_include` などで表示するテンプレートを変えているサイトでは、実際の表示と異なることがあります。アドミンバーでは、実際に表示されたファイルを「PHP テンプレート」として出します。
- アドミンバーの項目はブロックテーマだけに表示します。クラシックテーマでは Show Current Template などを使ってください。
- 幅 782px 以下の画面では、コアがアドミンバーの多くの項目を隠すのに合わせて、この項目も表示しません。
- ログイン中のユーザーのページまでキャッシュするプラグインやサーバーでは、アドミンバーの内容が別のページのものになることがあります。通常のページキャッシュはログイン中のユーザーを対象外にしているので、問題になりません。

---

## 開発者向けフック

| フック | 種類 | 引数 | 用途 |
|---|---|---|---|
| `ntmhl_template_status` | filter | `string $status, array $template_data, string $post_type` | 編集状態（`theme`／`plugin`／`customized`／`user`）の判定を上書きする。`$post_type` は `wp_template` か `wp_template_part`（0.2.0 から。テンプレートパーツにも適用）。0.3.0 からテンプレート階層画面、0.4.0 から公開ページのアドミンバーにも適用 |
| `ntmhl_taxonomy_post_type` | filter | `?string $post_type, string $taxonomy, string[] $object_types` | タクソノミーを置く投稿タイプを決める。共有タクソノミーを特定の投稿タイプのアーカイブの下に置きたいときに使う |
| `ntmhl_template_node` | filter | `array $placement, string $slug, bool $is_custom` | テンプレートのグループ・親・並び順（`group`、`parent`、`weight`、`taxonomy`）を個別に上書きする |
| `ntmhl_enabled_views` | filter | `string[] $views` | 追加するビュー（`ntmhl-customized`、`ntmhl-tree`）を減らす。テンプレート階層画面だけを使うなら `ntmhl-tree` を外せる |
| `ntmhl_candidate_templates` | filter | `string[] $slugs` | テンプレート階層画面に、未作成でも節として出すテンプレートを増減する（0.3.0 から）。既定は標準テンプレートと、投稿タイプ・タクソノミーごとのテンプレート |
| `ntmhl_admin_bar_capability` | filter | `string $capability`（既定：`edit_theme_options`） | 公開ページのアドミンバーにテンプレートを出す権限を変える（0.4.0 から）。`edit_theme_options` を持たないユーザーには、サイトエディターとテンプレート階層画面へのリンクを付けない |

```php
// 共有タクソノミー「area」を、ニュースのアーカイブの下に置く。
add_filter( 'ntmhl_taxonomy_post_type', function ( $post_type, $taxonomy ) {
	return 'area' === $taxonomy ? 'news' : $post_type;
}, 10, 2 );

// 「編集済み」ビューを追加しない。
add_filter( 'ntmhl_enabled_views', function ( $views ) {
	return array_diff( $views, array( 'ntmhl-customized' ) );
} );

// 編集者にも、公開ページのアドミンバーでテンプレートを見せる。
add_filter( 'ntmhl_admin_bar_capability', function () {
	return 'edit_others_posts';
} );
```

各テンプレートの計算結果は、REST API `/wp/v2/templates` の `ntmhl` フィールド（読み取り専用）でも取得できます。テンプレートパーツ（`/wp/v2/template-parts`）の `ntmhl` には、編集状態（`status`）だけが入ります。

---

## 多言語対応

すべての文字列を翻訳できます（テキストドメイン：`next-template-hierarchy-lens`）。日本語訳（`.po`／`.mo`、script module 用の JSON）を同梱しています。

---

## ファイル構成

```
next-template-hierarchy-lens.php     … プラグインヘッダー、起動処理
includes/
  class-ntmhl-plugin.php             … フックの登録、動作要件の確認
  class-ntmhl-status-resolver.php    … 編集状態の判定
  class-ntmhl-site-context.php       … 投稿タイプ・タクソノミー・既存テンプレートの情報
  class-ntmhl-hierarchy-builder.php  … 論理ツリーとフォールバックの計算
  class-ntmhl-rest.php               … REST フィールド `ntmhl`
  class-ntmhl-entity-fields.php      … Entity Fields の登録
  class-ntmhl-view-config.php        … サイドバーのビューの追加
  class-ntmhl-template-tree.php      … テンプレート階層画面のツリー（未作成を含む、論理／フォールバック順）
  class-ntmhl-admin-page.php         … 外観 ＞ テンプレート階層 の登録と描画
  class-ntmhl-template-trace.php     … 公開ページで使われたテンプレート・候補・パーツ・パターンの記録と整理
  class-ntmhl-admin-bar.php          … 公開ページのアドミンバーの表示条件と項目
assets/js/template-fields.js         … フィールドの表示（ビルド不要の ES モジュール）
assets/css/template-fields.css       … バッジとツリーのスタイル
assets/css/admin-page.css            … テンプレート階層画面のスタイル
assets/css/admin-bar.css             … 公開ページのアドミンバーのスタイル
languages/                           … 翻訳ファイル
readme.txt                           … WordPress.org プラグインディレクトリ用の readme
.wordpress-org/                      … WordPress.org のバナーなどの画像と、Playground の blueprint（zip には入らない）
```

詳しい仕様は [SPEC.md](SPEC.md) を参照してください。

---

## 開発

### 必要ツール

- Node.js 22.19 以上、npm
- PHP 8.3（開発ツール用）、Composer
- Docker（wp-env 用）

### セットアップ

```bash
npm install
composer install
npm run env:start   # wp-env を起動（開発：8888、テスト：8889）
```

ポートを変えたい場合は `.wp-env.override.json` に `port` と `testsPort` を書きます（Git では無視されます）。

### コーディング規約チェック（phpcs）

```bash
composer run phpcs
```

コミット時には husky + lint-staged で、ステージした PHP ファイルに phpcs をかけます。

### PHPUnit テスト

```bash
# Unit テスト（WordPress 非依存・ローカルで実行）
npm run test:php:unit

# Integration テスト（wp-env の tests 環境で実行）
npm run test:php:integration
```

Integration テストはテーブル接頭辞 `wptests_` を使います。tests 環境のサイト（E2E で使う）を初期化しないためです。

### E2E テスト（Playwright）

```bash
npx playwright install chromium   # 初回のみ
npm run test:e2e
```

wp-env の tests 環境に対して実行します。ポートは `WP_BASE_URL`、なければ `.wp-env.override.json` の `testsPort`、それもなければ 8889 を使います。

テスト用の投稿タイプとタクソノミーは `tests/e2e/plugins/ntmhl-e2e-fixtures.php`（初期状態は無効）で登録し、E2E の中で有効化します。開発環境で同じデータを見るには、次を実行します。

```bash
npx wp-env run cli wp plugin activate ntmhl-e2e-fixtures
npx wp-env run cli --env-cwd=wp-content/plugins/NExT-template-hierarchy-lens wp eval-file tests/e2e/fixtures/create-templates.php
```

`ntmhl-e2e-fixtures` は 1 ファイルだけを wp-env にマウントしています。ブランチの切り替えなどでこのファイルが作り直されると、コンテナから見えなくなり、E2E が「The plugin "ntmhl-e2e-fixtures" isn't installed」で失敗します。そのときは `npx wp-env stop && npx wp-env start` でマウントし直してください。

### CI / リリース

- `main` への push と pull request で、GitHub Actions が phpcs、PHPUnit（WordPress latest × PHP 8.3／8.4、nightly）、Plugin Check（WordPress.org の審査と同じ plugin_repo を含む）、E2E を実行します。
- `0.1.0` のようなタグを push すると、プラグインの zip を作って GitHub Release に添付します。タグのバージョンが、プラグインヘッダーの `Version`、`NTMHL_VERSION`、readme.txt の `Stable tag` のどれかと違う場合は止まります。
- GitHub Release を作ったあと、[10up/action-wordpress-plugin-deploy](https://github.com/10up/action-wordpress-plugin-deploy) で WordPress.org の SVN にアップロードします。zip と同じファイルを `trunk/` と `tags/x.y.z/` に、`.wordpress-org/` の画像を `assets/` に置きます。`tags/x.y.z/` がすでにあるときは何もしません。
  - リポジトリの Secrets に `SVN_USERNAME`（WordPress.org のユーザー名）と `SVN_PASSWORD`（WordPress.org のプロフィールの「Account & Security」で作る SVN 用のパスワード）が必要です。
  - アップロードのジョブは GitHub の環境 `wordpress-org` で動きます。リポジトリの設定でこの環境に承認者（Required reviewers）を指定すると、アップロードの前に承認を待ちます。

---

## ライセンス

GPL-2.0-or-later
