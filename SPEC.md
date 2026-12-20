# NExT Template Hierarchy Lens 仕様書

| 項目 | 内容 |
|---|---|
| 文書バージョン | 0.24 |
| 更新日 | 2026-12-20 |
| ステータス | v1 を 0.1.0 としてリリース済み（決定内容は「12. 決定事項」）。v2（F5）を 0.2.0 としてリリース済み。v3（F6：テンプレート階層画面）を 0.3.0 としてリリース済み。0.3.1（狭い画面での表示の修正）をリリース済み。v4（F7：公開ページのアドミンバー）を 0.4.0 としてリリース済み。WordPress.org プラグインディレクトリへの公開準備（M12、0.4.1）を進行中 |
| 検証環境 | Local `test-ai`（管理画面 http://test-ai.local/wp-admin/ ／テンプレート一覧 `site-editor.php?p=/template`）／WordPress 7.2／PHP 8.3／テーマ unitone 28.10.3（ブロックテーマ） |

---

## 0. 基本情報

| 項目 | 値 |
|---|---|
| プラグイン名称 | NExT Template Hierarchy Lens |
| slug / text domain | `next-template-hierarchy-lens` |
| メインファイル | `next-template-hierarchy-lens.php` |
| 接頭辞 | 関数・フック・フィールド ID：`ntmhl_`／定数：`NTMHL_`／クラス：`NTMHL_`（例：`NTMHL_Hierarchy_Builder`）<br>※原案にあった短縮形 `nthl_` は採用しない（「12. 決定事項」Q4） |
| 短い説明（英） | Visualize the template hierarchy in the Site Editor as a tree, with badges and a filter for customized templates and template parts. |
| 短い説明（日） | サイトエディターでテンプレート階層をツリー表示し、編集済みのテンプレートとテンプレートパーツにバッジと絞り込みを追加します。 |
| Requires at least | WordPress 7.2 |
| Requires PHP | 7.4 |
| License | GPL-2.0-or-later |
| Author | NExT-Season（https://next-season.net） |

開発時のディレクトリ名は `NExT-template-hierarchy-lens` とし、配布用 zip の中のディレクトリ名は slug と同じ `next-template-hierarchy-lens/` にする。

---

## 1. 背景と目的

### 1.1 原案の要求（そのまま記載）

- 編集されたテンプレートがわかるようにバッジをつける
- 編集されたテンプレートだけを絞り込んで表示
- テンプレートの階層をツリー状で把握できるようにしたい
  - xxx アーカイブテンプレート
  - xxx アーカイブに付与されたタクソノミーテンプレート

### 1.2 現状（WP 7.2 のサイトエディター）の課題

| # | 課題 | 詳細 |
|---|---|---|
| P1 | 編集済みかどうかが分からない | テーマのテンプレートをユーザーが編集しても、一覧の「作成者」にはテーマ名がそのまま表示される（`original_source = theme` になるため）。テーマファイルのままのテンプレートと見分けがつかない。 |
| P2 | 編集済みだけを表示できない | 標準のサイドバーにあるのは「テンプレート一覧」と作成者ごとのビューだけで、編集状態で絞り込む手段がない。 |
| P3 | 階層が見えない | 一覧はタイトル順のフラットなグリッドで表示される。「カスタム投稿タイプのアーカイブ」と「その投稿タイプのタクソノミーテンプレート」の関係や、テンプレートがないときにどのテンプレートが使われるか（フォールバック）が分からない。 |

**実画面での確認結果（2026-12-13、http://test-ai.local/wp-admin/site-editor.php?p=/template）**

- P1：編集済みの `home`・`single`（`source = custom`、`origin = theme`）も、未編集の 7 件と同じく作成者「unitone」（`original_source = theme`）と表示された。カード上で区別できない。
- P2：サイドバーにあるのは「テンプレート一覧」と「unitone」の 2 つだけ。
- 本書が使う REST ルート `/wp/v2/entity-fields`、`/wp/v2/view-config`、`/wp/v2/entity-actions` が存在する。
- `wp_template` に登録済みのフィールドは `last_edited_date`、`author`、`default_comment_status`、`description`、`description_readonly`、`posts_page_title`、`posts_per_page`、`title`。`ntmhl_` で始まる ID と衝突しない。
- レスポンスは `fields` と `script_modules` に分かれている（`script_modules` はモジュール ID と、それが担当するフィールド ID の対応）。7.3 の設計どおり、JS 部分をモジュールに分ける形で登録できる。
- 標準ビュー：`grid`、20 件ずつ、タイトル昇順、表示フィールドは `author` のみ。

### 1.3 目的（ゴール）

- **G1**：編集済みのテンプレートを一覧上で一目で見分けられる（→ F1）
- **G2**：編集済みのテンプレートだけをワンクリックで表示できる（→ F2）
- **G3**：投稿タイプ → アーカイブ → タクソノミー → 個別スラッグ、という関係をツリーで把握できる（→ F3）
- **G4**：公開ページを見ながら、そのページにどのテンプレートとテンプレートパーツが使われているか、なぜそのテンプレートが選ばれたかを確かめられる（→ F7）

### 1.4 非ゴール

- テンプレートの作成・編集・削除・リセット（これらはコア機能をそのまま使う）
- テーマファイルとの差分表示
- クラシックテーマへの対応

---

## 2. 用語

| 用語 | 定義 |
|---|---|
| テンプレート | `wp_template` のこと。テンプレートパーツ（`wp_template_part`）は「パーツ」と書いて区別する。 |
| 編集状態 | テンプレートの出どころと編集の有無を表す値。`theme`／`plugin`／`customized`／`user` の 4 種類（判定は「4. F1」）。 |
| 編集済み | DB に保存されているテンプレート。つまり編集状態が `customized` か `user` のもの。 |
| 論理ツリー | 本プラグインが表示するツリー。「どのコンテンツのどの画面に使うテンプレートか」を基準に組み立てる（「5. 階層モデル」）。 |
| フォールバックチェーン | コア関数 `get_template_hierarchy()` が返す実際の探索順。例：`taxonomy-genre-foo > taxonomy-genre > taxonomy > archive > index` |
| 次点テンプレート | フォールバックチェーンの中で、自分より後ろにある最初の「存在するテンプレート」。そのテンプレートがなかった場合に実際に使われるもの。 |
| グループ | 論理ツリーの最上位の区分（サイト全体／投稿／固定ページ／各カスタム投稿タイプ など）。 |

---

## 3. 動作環境・前提

| 項目 | 内容 |
|---|---|
| WordPress | **7.2 以上**。7.2 で入った Entity Fields API（`wp_register_entity_fields()`、`wp_entity_fields_api_init`）、7.1 で入ったビュー設定フィルター（`get_entity_view_config_{kind}_{name}`）、`wp_set_script_module_translations()` を使う。 |
| テーマ | ブロックテーマ（サイトエディターの「テンプレート」画面が使えるテーマ）。クラシックテーマでは何もしない。 |
| 7.2 未満の場合 | `function_exists( 'wp_register_entity_fields' )` が false なら機能を一切登録せず、プラグイン画面（`plugins`）だけに「WordPress 7.2 以上が必要です」と管理画面通知を出す（0.4.1 から。それまではすべての管理画面に出していた）。通知は `activate_plugins` を持つユーザーにだけ出す。 |
| 権限 | 独自の権限は追加しない。サイトエディターを使える権限（`edit_theme_options`）があることを前提にする。公開ページのアドミンバー（F7）も同じ権限で表示し、フィルターで変えられるようにする（Q11）。 |
| データ保存 | オプションやメタなど、DB への書き込みは一切しない。無効化すればそのまま元の状態に戻る（`uninstall.php` は不要）。 |

---

## 4. 機能要件

優先度：**Must**（v1 に必須）／**Should**（v1 で対応したい）／**Could**（余裕があれば）／**v2・v3**（将来の版で対応。「10. ロードマップ」）

### F1. 編集状態バッジ【Must】

#### 判定ルール

REST レスポンスのプロパティ `source`／`origin`／`has_theme_file` から、上の行から順に判定する。

| # | 条件 | 編集状態 | 表示 | 補足 |
|---|---|---|---|---|
| 1 | `source = theme` | `theme`（テーマ・未編集） | 表示なし | テーマファイルそのまま |
| 2 | `source = plugin` | `plugin`（プラグイン・未編集） | 表示なし | `register_block_template()` で登録されたもの |
| 3 | `source = custom` かつ `has_theme_file = true` | `customized` | **「編集済み」**バッジ | テーマのテンプレートを編集したもの。コアの「リセット」で元に戻せる。`origin` が空の古いデータもここに入る |
| 4 | `source = custom` かつ `origin = plugin` | `customized` | **「編集済み」**バッジ | プラグインのテンプレートを編集したもの |
| 5 | 上記以外の `source = custom` | `user`（ユーザー作成） | **「ユーザー作成」**バッジ | テーマにファイルがなく、ユーザーが新しく作ったもの。削除するとフォールバック先が使われる |

- 判定は PHP 側で行い、フィルター `ntmhl_template_status` で上書きできるようにする（「7.5 フック」）。
- 検証環境では `archive`、`home`、`single` が #3（編集済み）、それ以外の 6 件が #1 に当たることを確認済み（M2 時点）。

#### 表示

- 表示場所：サイトエディター ＞ テンプレート の一覧（グリッド／テーブル／リストのすべてのレイアウト）
- 一覧に「編集状態」（`ntmhl_status`）というフィールドを追加し、デフォルトの表示フィールドに入れる。表示・非表示はユーザーが「表示オプション」で切り替えられる。
- バッジのデザイン：
  - 編集済み：管理画面のテーマカラー（`--wp-admin-theme-color`）の塗り
  - ユーザー作成：中立色（グレー系）の塗り
  - 未編集：何も表示しない（グリッドで全カードに「未編集」と出るとノイズになるため）
- 【Should】バッジにマウスを乗せると「最終更新：YYYY-MM-DD HH:mm」をツールチップで表示する（`modified` を使う）。
- 色だけに頼らず、必ずテキストのラベルを付ける。

### F2. 編集済みテンプレートの絞り込み【Must】

1. **フィルター**：`ntmhl_status` を DataViews のフィルターとして使えるようにする。
   - 選択肢（`elements`）：未編集（テーマ）／未編集（プラグイン）／編集済み／ユーザー作成
   - 演算子：`isAny`、`isNone`
2. **サイドバーのビュー「編集済み」**（slug：`ntmhl-customized`）
   - サイドバーの「テンプレート一覧」や作成者別ビューと同じ並びに追加する。
   - ロックされたフィルター `ntmhl_status isAny [customized, user]` を適用する（ユーザーはこのフィルターを外せない）。ユーザーが新しく作ったテンプレート（`user`）も含める（「12. 決定事項」Q1）。
   - URL：`site-editor.php?p=/template&activeView=ntmhl-customized`
3. 件数バッジ（「編集済み (2)」のような表示）はコアのサイドバーが対応していないので出さない。

### F3. テンプレート階層ツリー【Must】

1. **サイドバーのビュー「テンプレート階層」**（slug：`ntmhl-tree`）を追加する。中身は次のビュー設定。

   | 設定 | 値 | 意図 |
   |---|---|---|
   | `type` | `table` | 列を並べて見られるようにする |
   | `titleField` | `ntmhl_tree` | 階層の深さに応じてインデントしたタイトルを出す |
   | `groupBy` | `{ field: 'ntmhl_group', direction: 'asc', showLabel: false }` | 最上位のグループ（投稿タイプなど）を見出しにする |
   | `sort` | `{ field: 'ntmhl_tree', direction: 'asc' }` | ツリーの順（深さ優先）で並べる |
   | `fields` | `['ntmhl_status', 'ntmhl_fallback']` | 編集状態と次点テンプレート |
   | `perPage` | `100` | グループがページをまたいで分かれないようにする |
   | `showMedia` | `false` | プレビュー画像を出さない |
   | `showDescription` | `false` | コアの説明文（`descriptionField`）を出さない。ツリーの行が崩れるため |

2. **ツリー列（`ntmhl_tree`）の表示**
   - 深さに応じてインデントし（1 階層あたり 1.25em）、深さが 1 以上なら先頭に「└」を付ける。
   - 「テンプレートのタイトル」と「スラッグ（等幅フォント・淡色）」を並べて出す。
   - 祖先のテンプレートが存在しないときは、パンくずの形で淡色表示する。例：`（未作成）archive-news ›`
     - 表示するのは「いちばん近い既存の祖先」より後ろの、存在しない祖先だけにする。既存の祖先の行が上にあり、それより前の祖先はその行に表示されているため。
   - 列の幅が足りないときは、パンくず・「タイトル＋スラッグ」・関連投稿タイプの区切りで折り返す。タイトルとスラッグの間では折り返さない。折り返した行は「└」の後ろに揃える。
   - 行をクリックするとテンプレートエディターが開く（コアの一覧と同じ動き。M3 で確認済み）。
   - スクリーンリーダー向けに「階層レベル N」という視覚的に隠したテキストを付ける（N は深さ＋1）。
3. 論理ツリーの組み立て方は「5. 階層モデル」で定義する。
4. 検索（タイトルの検索）をしても、グループ見出しと深さの表示はそのまま残す。
5. **共有タクソノミーの関連投稿タイプ名**（「12. 決定事項」Q3）
   - 「共有タクソノミー」グループの節（`taxonomy-{tax}` と、その子の `taxonomy-{tax}-{term}`）には、そのタクソノミーが紐づく投稿タイプ名をスラッグの後ろに淡色で表示する。例：`関連：投稿・ニュース`
   - 投稿タイプ名は各投稿タイプのラベル（`labels->name`）を使う。並び順は「投稿」を先頭にし、残りはラベル順。
   - ほかのグループでは、グループ見出しで投稿タイプが分かるので表示しない。
   - 投稿タイプが 4 つ以上あるときは、3 つまで表示して残りを「ほか N 件」とし、ツールチップで全件を表示する。

### F4. 次点テンプレート（フォールバック先）の表示【Should】

- 「次点」（`ntmhl_fallback`）というフィールドを追加する。「テンプレート階層」ビューでは表示し、その他のビューでは初期状態で非表示にする。M3 でツリーと同時に実装した。
- 表示内容：次点テンプレートのスラッグ（等幅フォント）。列見出しが「次点」なので値はスラッグだけにする。例：`taxonomy-genre` の行に `archive`。次点がない（`index`）場合は何も出さない。
- ツールチップでフォールバックチェーン全体を、存在するものとしないものを区別して表示する。例：`使われる順（✓ あり、✗ 未作成）：taxonomy-genre ✓ › taxonomy ✗ › archive ✓ › index ✓`
- 目的：「論理ツリー」と「実際に使われる順」の違いを補うため（「5.1」）。ユーザー作成のテンプレートを削除したときに何が使われるかも、ここで分かる。

### F5. テンプレートパーツへの対応【v2】

v1 では対応せず、v2（0.2.0）で対応する（「12. 決定事項」Q5）。

- `wp_template_part` にも `ntmhl_status` を登録し、バッジと絞り込み（F1、F2 の 1）を使えるようにする。判定ルールはテンプレートと同じ。
- 表示場所：サイトエディター ＞ パターン ＞ テンプレートパーツ（`site-editor.php?p=/pattern&postType=wp_template_part&categoryId=all-parts`）と、エリアごとの一覧（`categoryId=header` など）。`default_view.fields` に `ntmhl_status` を追加する。
- **「編集済み」ビューは追加しない**（v0.8 までの案から変更。R8）。パーツの一覧（WP 7.2 の `DataviewsPatterns`）は、サイドバーのビュー（`view_list`）をリンクとしてだけ使い、各ビューの `view`（`filters` など）を適用しない。一覧に出るのは URL の `categoryId` とパーツの `area` が一致するものだけなので、`ntmhl-customized` のようなビューを追加すると常に空になる。
  - 代わりに `ntmhl_status` のフィルター（`isPrimary` なので常に表示）を使う。パーツの表示設定（`dataviews-postType-wp_template_part-default`）は全エリアで共通なので、「すべてのテンプレートパーツ」で絞り込むと各エリアの一覧にも引き継がれる（E2E で確認）。
- パーツにはツリー（F3）と次点（F4）を適用しない。パーツはコアがエリア（ヘッダー／フッターなど）ごとに分類しているため。
- 一覧下部の件数（「N items」）と「すべて選択」は、一括操作できるパーツ（編集済み・ユーザー作成）が 1 件以上あるときだけコアが表示する。未編集のパーツだけに絞り込むと件数は出ないが、コアの仕様なので対応しない。

### F6. テンプレート階層画面【v3】

サイトエディターの外に、ツリー専用の管理画面を追加する（「12. 決定事項」Q8〜Q10）。テンプレート一覧のビュー（F3）では、次の 3 点ができないため。

- 未作成のテンプレートを節として表示する（DataViews は存在するレコードしか表示できない）
- 論理ツリーと、実際のフォールバック順のツリーを切り替える
- ビューの保存状態に左右されずに表示する（R2）

1. **場所**：外観 ＞ テンプレート階層（`themes.php?page=ntmhl-hierarchy`）。権限は `edit_theme_options`。メニューはブロックテーマのときだけ出す（サイトエディターと同じ条件）。
2. **作り方**：PHP で HTML を描画する通常の管理画面にする（Q8）。ビルドはしない。表示の切り替えは URL パラメーターとリンクで行い、JS は使わない。
3. **表示モード**（URL パラメーター `mode`）
   - `logical`（既定）：論理ツリー（5 章）。グループごとに見出しを付ける。
   - `fallback`：フォールバック順のツリー（5.5）。`index` を根にした 1 本のツリー。
   - 画面上部のリンク「論理ツリー | フォールバック順」で切り替える（コアの一覧の `subsubsub` と同じ見た目）。値が不正なら `logical` にする。
4. **未作成の節**（URL パラメーター `missing`、既定は表示）
   - 5.6 の範囲の未作成テンプレートを節として表示する（Q9）。
   - 「未作成を隠す」「未作成を表示」のリンクで切り替える（`missing=0`／パラメーターなし）。
   - 隠したときは、各テンプレートを「いちばん近い既存の祖先」の子として表示する。フォールバック順では、親が次点テンプレート（F4）になる。
5. **各行**（テーブル。論理ツリーではグループの見出し行を挟む）
   - 「テンプレート」列：インデント（1 階層あたり 1.25em、深さ 1 以上で先頭に「└」）、タイトル、スラッグ（等幅・淡色）。スクリーンリーダー向けに「階層レベル N」を付ける。
     - 既存のテンプレートは、タイトルをサイトエディターへのリンクにする（`site-editor.php?p=/wp_template/{id}&canvas=edit`。F3 の行クリックと同じ画面）。
     - 未作成のテンプレートは淡色にし、「未作成」のラベルを付ける。タイトルはコアの既定名（`get_default_block_template_types()` の `title`）を使い、ないものは「アーカイブ：{投稿タイプ名}」「個別：{投稿タイプ名}」「{タクソノミー名}」とする。
     - 論理ツリーの「共有タクソノミー」グループでは、関連する投稿タイプ名を表示する（F3 の 5）。
   - 「編集状態」列：F1 と同じバッジ（編集済み／ユーザー作成）。未編集と未作成は空。
   - 「代わりに使われるテンプレート」列：既存のテンプレートは次点（F4）、未作成のテンプレートは実際に使われるテンプレート（チェーンで最初に存在するもの）のスラッグ。ツールチップでチェーン全体を F4 と同じ形式で出す。
   - 狭い画面（782px 以下）では表の見出しを隠し、各行の「編集状態」と「代わりに使われるテンプレート」を、列名を付けてタイトルの下に並べる（空のものは出さない）。インデントは行の深さに合わせ、長いタイトルやスラッグは折り返して、横スクロールを出さない（0.3.1）。
6. **件数**：表の上に「テンプレート N 件（うち未作成 M 件）」を表示する。未作成を隠したときは「テンプレート N 件」とする。
7. **しないこと**：作成・編集・削除はしない（1.4 非ゴール）。未作成の節から作成画面へのリンクも出さない（コアに、スラッグを指定してテンプレートの作成画面を開く URL がないため）。画面上部に、サイトエディターのテンプレート一覧へのボタンを置く。
8. v1 の「テンプレート階層」ビュー（F3）は残す（Q10）。不要なら `ntmhl_enabled_views` で外せる。

### F7. 公開ページのアドミンバーに使用中のテンプレートを表示【v4】

ログインして公開ページを見ているとき、アドミンバー（ツールバー）に、そのページの表示に使われているテンプレートを出す。項目にマウスを乗せると、テンプレートの詳細、WordPress がテンプレートを探した順番、使われたテンプレートパーツとパターンが分かる（「12. 決定事項」Q11〜Q13）。

参考にするのは Show Current Template（作者 JOTAKI Taisuke、有効インストール 10 万以上、2026-12 時点で 0.5.4）。

- アドミンバーに「Template: single.php」のように PHP テンプレートのファイル名を出す。ドロップダウンには、テーマからの相対パス、テーマ名（子テーマかどうか）、読み込まれたテーマ内のファイルの一覧を出す。
- 表示されるのは管理者（マルチサイトではネットワーク管理者）だけで、公開ページだけ。ユーザーのプロフィールで「サイトを見るときにツールバーを表示する」が有効なことが前提。
- ブロックテーマには対応していない。公式の FAQ に「ブロックテーマでは役に立たない」とあり、0.5.0 からはその旨のメッセージを出すだけになっている。

本プラグインはそのブロックテーマ版として、ブロックテンプレート、テンプレートパーツ、パターンと、テンプレートを探した順番を表示する。

1. **表示する条件**（すべて満たすとき）
   - 公開ページで（`is_admin()` が false）、アドミンバーが表示されている（`is_admin_bar_showing()`）。埋め込み（`is_embed()`）とフィードには出さない。
   - ブロックテーマが有効（Q12）。
   - ユーザーが `edit_theme_options` を持つ（Q11。コアの「サイトを編集」と同じ条件）。`ntmhl_admin_bar_capability` フィルターで権限を変えられる。権限を広げた場合も、サイトエディターとテンプレート階層画面へのリンクは `edit_theme_options` を持つユーザーにだけ付ける（開いても使えないため）。
2. **アドミンバーの項目**（id `ntmhl-current-template`。コアの「サイトを編集」の右に置く）
   - ラベルは「テンプレート: {タイトル}」。編集済みのときは「（編集済み）」、ユーザー作成のときは「（ユーザー作成）」を後ろに付ける（F1 と同じ判定。`ntmhl_template_status` も効く）。
   - クリックすると、そのテンプレートをサイトエディターで開く（`site-editor.php?p=/wp_template/{id}&canvas=edit`。F6 と同じ）。
   - ブロックテンプレートではなく PHP のファイルで表示されたとき（ブロックテーマが PHP テンプレートを持っていた場合や、プラグインが `template_include` で差し替えた場合）は、「PHP テンプレート: {ファイル名}」とし、リンクは付けない。`template_include` で差し替えられたときは、ドロップダウンの「テンプレート」にその旨を出し、「使われる順」には「使用中」を付けない（テンプレート階層が選んだものは使われていないため）。
3. **ドロップダウン**（上から順に。各見出しは区切りとして出す）
   1. **テンプレート**：タイトル、スラッグ、編集状態、提供元を出す。
      - 提供元は、テーマのファイル（例：`templates/single.html`）、データベース（編集済み・ユーザー作成）、プラグイン（名前）のいずれか。
      - 有効なテーマの名前も出す。子テーマのときは親テーマの名前も出す（Show Current Template と同じ）。
      - PHP テンプレートのときは、`wp-content` からの相対パス（例：`themes/unitone/single.php`）を出す。サーバーの絶対パスは出さない。
   2. **使われる順**：WordPress がこのページのために探したテンプレートの候補を、優先度の高い順に「✓ あり／✗ 未作成」付きで並べ、実際に使われたものに「使用中」を付ける。
      - 候補は、種類をまたいでつなげる（例：`single-post-hello` → `single-post` → `single` → `singular` → `index`）。5.5 のフォールバック順と同じ考え方。
      - 使われたテンプレートより後の候補は出さない。
      - 存在する候補は、サイトエディターへのリンクにする。
   3. **テンプレートパーツ（N 件）**：このページの表示で読み込まれたパーツを、読み込まれた順に並べる。
      - 各行は、タイトル、スラッグ、エリア、編集状態。入れ子のパーツも含め、同じパーツは 1 回にまとめる。
      - テーマにもデータベースにもないパーツは「見つかりません」と出す。
      - 各パーツは、サイトエディターへのリンクにする。
   4. **パターン（N 件）**（Q13）：パターンブロック（`core/pattern`）で読み込まれたパターンを、タイトルとスラッグで並べる。
      - テーマの `patterns/` のファイルから登録されたものは、テーマからの相対パスも出す。Show Current Template の「読み込まれたファイル」に当たる情報。
      - Twenty Twenty-Five などはテンプレートの中身の多くをパターンで組んでいるため、どのファイルを直せばよいかが分かる。
   5. **テンプレート階層画面で見る**：F6 の画面をフォールバック順で開き、このテンプレートの行に移動して強調する（F6 の各行に `id="ntmhl-template-{slug}"` を付け、`:target` で強調する）。
4. **表示の形**
   - アドミンバー標準のドロップダウン（サブメニューとグループ）だけを使い、JS は使わない。アイコンは WP 7.2 で入ったアドミンバーの `icon` 引数で、コアのアイコン（`core-admin/layout`）を指定する。
   - ドロップダウンが画面より長いときは、ドロップダウンの中をスクロールできるようにする。
   - 782px 以下ではコアがアドミンバーの多くの項目を隠すので、この項目もコアと同じく隠す。
5. **しないこと**
   - テンプレートの切り替え、プレビュー、編集はしない。
   - 管理画面（wp-admin）には出さない。
   - ログインしていない訪問者に返すページの出力は変えない。
   - データの書き込みはしない。

---

## 5. 階層モデル（論理ツリー）

### 5.1 基本方針

- ツリーは**「どの投稿タイプの、どの画面用のテンプレートか」を基準にした論理ツリー**とする。原案の要求である「xxx アーカイブ ＞ そのアーカイブに付与されたタクソノミー」を実現するため。
- 親子関係はコアのフォールバックチェーン（`get_template_hierarchy()`）を土台にし、次の 2 点だけ付け替える。
  1. タクソノミーのテンプレートは、そのタクソノミーが紐づく投稿タイプのアーカイブの下に置く。
  2. 親がほかのグループに属する場合は、親を付けずにグループの直下に置く。
- 実際のフォールバックでは `taxonomy-{tax}` の次は `taxonomy` → `archive` であり、`archive-{post_type}` ではない。この違いは F4（次点テンプレート）で補う。

### 5.2 グループ

| 順序 | キー | 見出し | 含まれるテンプレート |
|---|---|---|---|
| 10 | `site` | サイト全体 | `index`、`front-page`、`archive`、`singular`、`taxonomy`、`search`、`404`、`privacy-policy`、`attachment` |
| 20 | `post` | 投稿 | `home`、`single`、`single-post*`、`category*`、`tag*`、`author*`、`date`、投稿だけに紐づくタクソノミー（`post_format` を含む） |
| 30 | `page` | 固定ページ | `page`、`page-*` |
| 40 | `pt:{name}` | {投稿タイプのラベル}（{name}） | `archive-{pt}`、`single-{pt}*`、その投稿タイプだけに紐づくタクソノミー。投稿タイプが複数ある場合はラベル順 |
| 80 | `shared-tax` | 共有タクソノミー | 2 つ以上の投稿タイプに紐づくタクソノミー。各節に関連する投稿タイプ名を表示する（F3 の 5） |
| 90 | `custom` | カスタムテンプレート | `is_custom = true` のもの（theme.json の `customTemplates`、ユーザーが作った任意のテンプレート） |
| 99 | `other` | その他 | 上のどれにも当たらないもの（投稿タイプやタクソノミーが未登録のものを含む） |

- 対象にする投稿タイプは `is_post_type_viewable()` が true のもので、`attachment` は除く。
- 対象にするタクソノミーは `is_taxonomy_viewable()` が true のもの。

### 5.3 親を決めるルール（上の行から順に判定）

| # | スラッグのパターン | 親 | 補足 |
|---|---|---|---|
| 1 | `is_custom = true` | なし（`custom` グループの直下） | |
| 2 | `site` グループのスラッグ | なし（グループの直下） | `site` グループは階層を作らずフラットに並べる |
| 3 | `home`、`single` | なし（`post` グループの直下） | |
| 4 | `category`、`tag`、`author`、`date` | `home` | 投稿のアーカイブとして扱う |
| 5 | `category-*`、`tag-*`、`author-*` | `category`／`tag`／`author` | ID 形式（`category-12`）も同じ |
| 6 | `single-post` | `single` | |
| 7 | `single-post-*` | `single-post` | |
| 8 | `page` | なし（`page` グループの直下） | |
| 9 | `page-*` | `page` | |
| 10 | `archive-{pt}` | なし（`pt:{pt}` グループの直下） | |
| 11 | `single-{pt}` | なし（`pt:{pt}` グループの直下） | |
| 12 | `single-{pt}-*` | `single-{pt}` | |
| 13 | `taxonomy-{tax}`（{tax} が投稿だけに紐づく） | `home` | |
| 14 | `taxonomy-{tax}`（{tax} がカスタム投稿タイプ 1 つだけに紐づく） | `archive-{pt}` | **原案の要求**。その投稿タイプが `has_archive = false` の場合はグループの直下 |
| 15 | `taxonomy-{tax}`（{tax} が 2 つ以上の投稿タイプに紐づく） | なし（`shared-tax` グループの直下） | 関連する投稿タイプ名を表示する。フィルター `ntmhl_taxonomy_post_type` で代表の投稿タイプを決めれば、#13・#14 と同じ扱いにできる |
| 16 | `taxonomy-{tax}-{term}` | `taxonomy-{tax}` | |
| 17 | 上記以外 | なし（`other` グループの直下） | 例：投稿タイプやタクソノミーが登録されていない `archive-foo`、`single-foo` |

- **スラッグの解析**：投稿タイプ名やタクソノミー名にはハイフンが入ることがある（例：`my-cpt`）。そのため、登録済みの名前と**最長一致**で照合する（例：`single-my-cpt-foo` は、`my-cpt` の個別スラッグ `foo` と解釈する）。コアの `get_template_hierarchy()` は登録順で最初に前方一致した名前を使うので、名前の先頭が重なる投稿タイプ（例：`news` と `news-letter`）があるとコアとは解釈が分かれる。ツリーは最長一致で組み立て、次点（F4）はコアの結果をそのまま使う。
- **同じ親を持つテンプレートの並び順**：アーカイブ系を先、シングル系を後にする。それ以外はスラッグのアルファベット順。`site` グループは表の記載順（`index` が先頭）。
- **深さ**：存在しない祖先も数える。例：`archive-news` と `taxonomy-genre` がなくても、`taxonomy-genre-foo` の深さは 2。
- **並び替え用のキー**：`{グループ順序}|{兄弟順序}:{祖先のスラッグ}|…|{兄弟順序}:{自分のスラッグ}` という文字列を作り、辞書順に並べれば深さ優先の順になるようにする。

### 5.4 表示例

投稿タイプ `news`（アーカイブあり）、`news` 専用のタクソノミー `genre`、`news` と `post` の両方に紐づくタクソノミー `area` があるサイトの例。

```
サイト全体
  インデックス                index
  アーカイブ                  archive
  検索結果                    search
  404                         404
投稿
  ブログホーム                home               [編集済み]
    └ カテゴリー              category
      └ お知らせ              category-news      [ユーザー作成]  次点: category
  個別投稿                    single             [編集済み]
ニュース（news）
  ニュースアーカイブ          archive-news                       次点: archive
    └ ジャンル                taxonomy-genre     [ユーザー作成]  次点: archive
      └ ジャンル: 新製品      taxonomy-genre-new                 次点: taxonomy-genre
  単一ニュース                single-news                        次点: single
共有タクソノミー
  地域                        taxonomy-area  関連：投稿・ニュース  次点: archive
カスタムテンプレート
  ブランク                    template-page-blank
```

祖先のテンプレートが存在しない場合（`archive-news` がない場合）は次のように表示する。

```
ニュース（news）
    └（未作成）archive-news › ジャンル   taxonomy-genre   [ユーザー作成]
```

### 5.5 フォールバック順のツリー（v3、F6）

- 親は、`get_template_hierarchy( slug, is_custom )` が返すチェーンの「自分の次」の要素にする。チェーンの先頭が自分でない場合（カスタムテンプレートは `page > singular > index` が返る）は、チェーンの先頭を親にする。`index` が根になる。
- 親がまだ節にないときは、未作成の節として加える（根までたどる）。
- 兄弟の並び順：コアの既定テンプレートの順（`index`、`home`、`front-page`、`singular`、`single`、`page`、`archive`、`author`、`category`、`taxonomy`、`date`、`tag`、`attachment`、`search`、`privacy-policy`、`404`）を先にし、それ以外はスラッグの昇順。
- 論理ツリーとの違い：`taxonomy-genre` は `archive-news` の下ではなく、`taxonomy` の下に入る（5.1）。

WordPress 7.2 で確認したチェーンの例と、それから作るツリー：

```
index
├ home
│ └ front-page
├ singular
│ ├ single
│ │ ├ attachment
│ │ └ single-news
│ │   └ single-news-foo
│ └ page
│   ├ page-about
│   └ template-page-blank   （カスタムテンプレート）
├ archive
│ ├ author
│ ├ category
│ │ └ category-news
│ ├ taxonomy
│ │ └ taxonomy-genre
│ │   └ taxonomy-genre-new
│ ├ date
│ ├ tag
│ └ archive-news
├ search
├ privacy-policy
└ 404
```

### 5.6 未作成の節の範囲（v3、F6）

画面に未作成の節として出すのは次のテンプレートだけにする（Q9）。

- コアの既定テンプレート 16 種（5.5 の並び順の一覧）
- 表示できるカスタム投稿タイプ（`post`・`page`・`attachment` 以外）ごとに `single-{pt}`。アーカイブがある投稿タイプは `archive-{pt}` も
- 表示できるタクソノミー（`category`・`post_tag`・`post_format` 以外）ごとに `taxonomy-{tax}`
- 既存テンプレートの祖先（論理ツリーとフォールバック順のそれぞれで）

個別スラッグのテンプレート（`single-news-foo`、`category-news` など）は、作成済みのものだけを表示する。`get_default_block_template_types()` には投稿フォーマットのターム用テンプレートや、テーマが足した種類も入るが、数が多くツリーが読みにくくなるので候補にしない。候補はフィルター `ntmhl_candidate_templates` で増減できる（7.5）。

---

## 6. 画面仕様

### 6.1 サイドバー（サイトエディター ＞ テンプレート）

```
テンプレート
  ▸ テンプレート一覧            （コア）
  ▸ unitone                     （コア：作成者別。作成者の数だけ並ぶ）
  ▸ 編集済み                    ← F2 で追加
  ▸ テンプレート階層            ← F3 で追加
```

- 追加したビューは、コアのビュー一覧（テンプレート一覧、作成者別）の末尾に並ぶ（R4、M3 で確認済み）。
- URL：`site-editor.php?p=/template&activeView=ntmhl-customized`、`site-editor.php?p=/template&activeView=ntmhl-tree`

### 6.2 一覧（テンプレート一覧）

- グリッドの各カードのタイトルの下に、作成者と並べてバッジを表示する。
- テーブルでは「編集状態」列として表示する。

### 6.3 テンプレート階層画面（外観 ＞ テンプレート階層、v3）

```
テンプレート階層                                   [サイトエディターで開く]
論理ツリー | フォールバック順                       未作成を隠す
テンプレート 25 件（うち未作成 11 件）
┌──────────────────────────────────────┬──────────┬────────────────────┐
│ テンプレート                          │ 編集状態  │ 代わりに使われる     │
├──────────────────────────────────────┴──────────┴────────────────────┤
│ サイト全体                                                            │
│ インデックス                index                                     │
│ フロントページ  [未作成]    front-page              home              │
│ ...                                                                   │
│ ニュース（news）                                                      │
│ アーカイブ：ニュース [未作成] archive-news          archive           │
│   └ ジャンル                taxonomy-genre [ユーザー作成] archive     │
│     └ ジャンル: 新製品      taxonomy-genre-new      taxonomy-genre    │
└───────────────────────────────────────────────────────────────────────┘
```

- 見出しの下に、表示モードの説明を 1 文で出す。論理ツリー：「どの投稿タイプの、どの画面用のテンプレートかで並べています。」フォールバック順：「テンプレートがないときに WordPress が代わりに使う順で並べています。」

### 6.4 公開ページのアドミンバー（v4、F7）

```
[W] サイト名  [サイトを編集]  [▤ テンプレート: 個別投稿（編集済み） ▾]          こんにちは、admin
                              ┌────────────────────────────────────────────────┐
                              │ テンプレート                                    │
                              │   個別投稿  single  [編集済み]                  │ → サイトエディター
                              │   提供元：データベース（テーマのファイルを編集）│
                              │   テーマ：unitone                               │
                              │ 使われる順                                      │
                              │   ✗ single-post-hello-world                     │
                              │   ✗ single-post                                 │
                              │   ✓ single  使用中                              │ → サイトエディター
                              │ テンプレートパーツ（2 件）                      │
                              │   ヘッダー  header（ヘッダー） [編集済み]       │ → サイトエディター
                              │   フッター  footer（フッター）                  │ → サイトエディター
                              │ パターン（3 件）                                │
                              │   投稿のメタ情報  unitone/post-meta             │
                              │     patterns/post-meta.php                      │
                              │ テンプレート階層画面で見る                      │ → 外観 ＞ テンプレート階層
                              └────────────────────────────────────────────────┘
```

- 見出し（「テンプレート」「使われる順」など）はリンクにせず、淡色で出す。スラッグとパスは等幅にする。
- 編集状態は、アドミンバーの配色に合わせた小さなラベルで出す。色だけに頼らず、必ず文字を付ける。

---

## 7. 技術設計

### 7.1 構成

```
[PHP]
 ├ register_rest_field( wp_template, 'ntmhl' )
 │    └ 編集状態とツリーの情報を計算して REST レスポンスに追加する
 ├ register_rest_field( wp_template_part, 'ntmhl' )   ※ v2：編集状態だけ
 ├ add_action( 'wp_entity_fields_api_init' )
 │    ├ wp_register_entity_fields( 'next-template-hierarchy-lens', 'postType', 'wp_template', [...], 'next-template-hierarchy-lens/template-fields' )
 │    └ wp_register_entity_fields( …, 'wp_template_part', [ ntmhl_status ], 同じモジュール )   ※ v2
 ├ add_filter( 'get_entity_view_config_posttype_wp_template', …, 20 )
 │    └ $data->merge( [ 'view_list' => [ 編集済み, テンプレート階層 ], 'default_view' => … ], 1 )
 ├ add_filter( 'get_entity_view_config_posttype_wp_template_part', …, 20 )   ※ v2
 │    └ $data->merge( [ 'default_view' => … ], 1 )（view_list には足さない。R8）
 ├ add_action( 'init' ) → wp_register_script_module( 'next-template-hierarchy-lens/template-fields', assets/js/template-fields.js )
 │    + wp_set_script_module_translations()
 │    ※ 登録だけでよい。コアが admin_footer で wp-editor の動的依存に加え、import map に載せる
 └ admin_enqueue_scripts（site-editor.php の画面だけ）→ assets/css/template-fields.css

[JS: script module（assets/js/template-fields.js）]
 └ export default { ntmhl_status, ntmhl_tree, ntmhl_group, ntmhl_fallback }
      各フィールドの getValue / render / sort（JS でしか書けない部分）だけを持つ
```

- エディターはフィールドを表示するときにこのモジュールを `import()` し、default export の各フィールドの値を PHP の定義に上書きで合成する（WP 7.2 の `resolveFieldsConfig()`）。
- `render` には `{ item, field }` が渡る。`field.elements` に PHP で翻訳したラベルが入っているので、バッジの文言はそこから取る。
- `sort` には 2 つの項目そのものではなく、`getValue` の値が 2 つ渡る（`sort( a, b, direction )`）。グループの並び順はこの制約に合わせて実装した（7.3）。

- 公開 API だけを使う。`unlock()` などの非公開 API や、コアの DOM の書き換えは使わない。
- 計算（編集状態、ツリー、フォールバック）はすべて PHP で行う。JS は表示だけを担当する。
- 表示する文字列（フィールドのラベル、選択肢のラベル、グループの見出し）は PHP で翻訳して渡す。JS で翻訳が必要なのは「（未作成）」「次点」「階層レベル」などのごく一部だけにする。

### 7.2 REST フィールド `ntmhl`（`wp_template`）

読み取り専用。`context`：`view`、`edit`。

```jsonc
{
  "status": "customized",            // theme | plugin | customized | user
  "group": { "key": "pt:news", "label": "ニュース（news）", "order": 40, "sort": "40:ニュース" },
  "parent": "archive-news",          // 論理ツリー上の親のスラッグ。ない場合は null
  "ancestors": [                     // ルート側から順に並べる
    { "slug": "archive-news", "title": "ニュースアーカイブ", "exists": false }
  ],
  "depth": 1,
  "sort_key": "40|010:archive-news|010:taxonomy-genre",
  "related_post_types": [            // タクソノミー系テンプレートのときだけ値が入る。それ以外は []
    { "name": "news", "label": "ニュース" }
  ],
  "fallback": {
    "chain": [ { "slug": "taxonomy", "exists": false }, { "slug": "archive", "exists": true }, { "slug": "index", "exists": true } ],
    "next": "archive"                // 次点テンプレート。ない場合は null
  }
}
```

- `related_post_types`：`taxonomy-*`、`category*`、`tag*` のとき、そのタクソノミーが紐づく投稿タイプ（`is_post_type_viewable()` が true のもの）を入れる。`label` は `labels->name`。並び順は投稿（`post`）を先頭にし、残りはラベル順。画面に表示するのは「共有タクソノミー」グループの節だけ（F3 の 5）。
- `wp_template_part` の `ntmhl` は `{ "status": … }` だけを返す（v2）。計算に使うのは `slug`、`source`、`origin`、`has_theme_file`。`_fields` で省かれた場合は、テンプレートと同じく `id` から `get_block_template( $id, 'wp_template_part' )` で読み込む。
- 「テンプレートが存在するか」の判定には `get_block_templates()` の結果を使う。リクエストごとに 1 回だけ呼び、結果を static 変数にキャッシュする。投稿タイプとタクソノミーの対応表も同じようにキャッシュする。テンプレートが保存・削除されたら（`save_post_wp_template`、`deleted_post`）キャッシュを捨てる。
- 計算に使うのは、レスポンスの `slug`、`source`、`origin`、`has_theme_file`、`is_custom`。`_fields` でこれらが省かれた場合は、レスポンスに必ず含まれる `id` からテンプレートを読み込んで計算する。読み込めない場合、フィールドは `null` になる。

### 7.3 Entity Fields の定義

| ID | type | PHP 側（宣言） | JS 側（モジュール） |
|---|---|---|---|
| `ntmhl_status` | `text` | `label`：編集状態、`elements`：4 種類、`filterBy`：`{ operators: ['isAny','isNone'], isPrimary: true }`（フィルターのチップを常に表示する）、`enableSorting`：true | `getValue`：`item.ntmhl.status`、`render`：バッジ（ツールチップに最終更新日時）、`sort`：`theme → plugin → customized → user` の順 |
| `ntmhl_tree` | `text` | `label`：テンプレート階層、`enableHiding`：false、`filterBy`：false、`enableGlobalSearch`：false、`enableSorting`：true | `getValue`：`item.ntmhl.sort_key`、`render`：インデント＋タイトル＋スラッグ（共有タクソノミーでは＋関連する投稿タイプ名）、`sort`：コードポイント順（PHP の `strcmp()` と同じ。`localeCompare()` は区切り文字を無視するので使わない） |
| `ntmhl_group` | `text` | `label`：グループ、`enableHiding`：false、`filterBy`：false、`enableGlobalSearch`：false、`enableSorting`：true（グループ分けの並べ替えに必要） | `getValue`：`item.ntmhl.group.label`（グループ見出しにそのまま表示される）、`sort`：`group.order`、同じ順序なら `group.sort` で比較 |
| `ntmhl_fallback` | `text` | `label`：次点、`description`：あり、`filterBy`：false、`enableGlobalSearch`：false | `getValue`：`item.ntmhl.fallback.next`、`render`：スラッグ＋チェーンのツールチップ |

- 4 つとも REST フィールド `ntmhl` から計算した値なので、`readOnly`：true にする。
- `wp_template_part` には `ntmhl_status` だけを、同じ定義・同じ script module で登録する（v2）。エディターはモジュールの default export から、そのエンティティに登録されたフィールドの分だけを取り込む（WP 7.2 の `resolveFieldsConfig()`）ので、パーツの一覧にツリーなどのフィールドは出ない。
- `enableHiding`：false のフィールドは「表示オプション」の一覧に出ない。`ntmhl_tree` と `ntmhl_group` はビューのタイトルと見出しにだけ使うので、ほかのビューの列には追加できないようにする。
- **グループの並び順**：DataViews はグループ分けのとき、グループ用フィールドの `sort` で先に並べ、同じグループの中を `view.sort` で並べる。`sort` には見出しの文字列しか渡らないので、モジュール内に「見出し → グループ情報」の対応表を持ち、`getValue` が呼ばれるたびに記録する（DataViews は比較の直前に両方の項目の `getValue` を呼ぶ）。こうすると、ユーザーが並び順を変えてもグループの順序は崩れない。
- origin（登録者）は `next-template-hierarchy-lens` にする。
- フィールド ID は Entity Fields レジストリの中でほかのプラグインと衝突しないよう、必ず `ntmhl_` で始める。

### 7.4 ビュー設定のパッチ

```php
add_filter( 'get_entity_view_config_posttype_wp_template', function ( $data ) {
	$data->merge(
		array(
			'view_list' => array(
				array(
					'title' => __( 'Customized', 'next-template-hierarchy-lens' ),
					'slug'  => 'ntmhl-customized',
					'view'  => array(
						'filters' => array(
							array( 'field' => 'ntmhl_status', 'operator' => 'isAny', 'value' => array( 'customized', 'user' ), 'isLocked' => true ),
						),
					),
				),
				array(
					'title' => __( 'Template hierarchy', 'next-template-hierarchy-lens' ),
					'slug'  => 'ntmhl-tree',
					'view'  => array( /* F3 の表のとおり */ ),
				),
			),
		),
		1
	);
	return $data;
}, 20 );
```

- `default_view.fields` に `ntmhl_status` を追加するときも、コアの値を消さないように `merge()` を使う。
- 実装では、2 つのビューの中身を `NTMHL_View_Config::customized_view()`／`tree_view()` が返す。「編集済み」のフィルターの値は `NTMHL_Status_Resolver::edited()`。
- コアはビューの `view` を次の順に重ねて、最終的なビューを作る：`default_view` → `default_layouts[レイアウト]` → `view_list` の `view` → ユーザーが変更した内容（全ビュー共通、R2）。ロックしたフィルターは最後にもう一度適用されるので、ユーザーの変更で外れることはない。
- `wp_template_part` のビュー設定（`get_entity_view_config_posttype_wp_template_part`）では、`default_view.fields` に `ntmhl_status` を足すだけにする。`view_list` には何も足さない（F5、R8）。
- `view_list` の `view` で値を `null` にしても、コアの `default_view` の値は消えない（`null` は「このパッチのキーを消す」意味になる）。説明文を消すには `descriptionField` ではなく `showDescription: false` を使う。

### 7.5 開発者向けのフック

| フック | 種類 | 引数 | 用途 |
|---|---|---|---|
| `ntmhl_template_status` | filter | `string $status, array $template_data, string $post_type` | 編集状態の判定を上書きする。v2 からテンプレートパーツにも適用し、第 3 引数 `$post_type`（`wp_template` か `wp_template_part`）で区別できるようにした。v3 からテンプレート階層画面（F6）、v4 から公開ページのアドミンバー（F7）にも適用する |
| `ntmhl_taxonomy_post_type` | filter | `?string $post_type, string $taxonomy, string[] $object_types` | タクソノミーを配置する投稿タイプを決める（共有タクソノミー向け） |
| `ntmhl_template_node` | filter | `array $placement, string $slug, bool $is_custom`<br>`$placement`：`group`、`parent`、`weight`（兄弟間の順序）、`taxonomy` | グループ・親・並び順を個別に上書きする。祖先の計算にも適用されるので、親を変えると子孫の深さと順序も変わる。型が合わない値は元の値に戻す |
| `ntmhl_candidate_templates` | filter | `string[] $slugs`（5.6 の候補） | テンプレート階層画面（F6）に未作成の節として出すテンプレートを増減する。v3 で追加 |
| `ntmhl_admin_bar_capability` | filter | `string $capability`（初期値：`edit_theme_options`） | 公開ページのアドミンバー（F7）を表示する権限を変える。空文字や文字列以外を返したときは初期値を使う。v4 で追加 |
| `ntmhl_enabled_views` | filter | `string[] $views`（初期値：`['ntmhl-customized','ntmhl-tree']`） | 追加するサイドバービューを減らす。知らないスラッグは無視し、並び順は常に「編集済み → テンプレート階層」。配列以外を返したときは両方を追加する。`default_view` への `ntmhl_status` の追加は止めない |

### 7.6 ファイル構成

```
next-template-hierarchy-lens.php     … プラグインヘッダー、バージョン確認、起動処理
includes/
  class-ntmhl-plugin.php             … フックの登録
  class-ntmhl-status-resolver.php    … 編集状態の判定（F1）
  class-ntmhl-site-context.php       … 投稿タイプ・タクソノミー・既存テンプレートの情報（テストでは配列で差し替える）
  class-ntmhl-hierarchy-builder.php  … 論理ツリーとフォールバックの計算（5 章）
  class-ntmhl-rest.php               … REST フィールド `ntmhl`
  class-ntmhl-entity-fields.php      … Entity Fields の登録
  class-ntmhl-view-config.php        … ビュー設定のパッチ
  class-ntmhl-template-tree.php      … テンプレート階層画面のツリー（既存＋未作成、論理／フォールバック順。v3）
  class-ntmhl-admin-page.php         … 外観 ＞ テンプレート階層 の登録と描画（v3）
  class-ntmhl-template-trace.php     … 公開ページで使われたテンプレート・候補・パーツ・パターンの記録と整理（v4）
  class-ntmhl-admin-bar.php          … 公開ページのアドミンバーの表示条件と項目（v4）
assets/js/template-fields.js         … script module（各フィールドの getValue / render / sort）。ビルドしない素の ES モジュール
assets/css/template-fields.css       … バッジとツリーのスタイル（テンプレート階層画面でも読み込む）
assets/css/admin-page.css            … テンプレート階層画面のスタイル（v3）
assets/css/admin-bar.css             … 公開ページのアドミンバーのスタイル（v4）
languages/                           … .pot、ja の .po / .mo、script module 用の JSON（md5 はモジュールのパス）
tests/phpunit/                       … Unit（Brain Monkey）と Integration（wp-env の tests-cli）
tests/e2e/plugins/ntmhl-e2e-fixtures.php … E2E・手動確認用の投稿タイプとタクソノミー（9.2）。wp-env の両環境に配置し、初期状態は無効
tests/e2e/fixtures/create-templates.php  … 「5.4」の例のテンプレートを作る WP-CLI スクリプト（wp eval-file）
tests/e2e/global-setup.ts            … tests 環境に HTTP でログインし、ブラウザ用のセッションを保存する
tests/e2e/template-hierarchy.spec.ts … E2E（9.2）
tests/e2e/template-parts.spec.ts     … パーツの E2E（9.2、F5）
tests/e2e/hierarchy-screen.spec.ts   … テンプレート階層画面の E2E（9.2、F6）
tests/e2e/admin-bar.spec.ts          … 公開ページのアドミンバーの E2E（9.2、F7）
tests/e2e/fixtures/templates.ts      … テンプレート一覧と階層画面の E2E で共通の準備・後片付け（9.2）
playwright.config.ts                 … tests 環境の URL：WP_BASE_URL → .wp-env.override.json の testsPort → 8889
.github/workflows/ci.yml             … phpcs、PHPUnit、Plugin Check（plugin_repo を含む）、E2E
.github/workflows/release.yml        … タグ（x.y.z）で zip を作り、GitHub Release に添付。続けて WordPress.org の SVN にアップロード（0.4.1 の次のリリースから）
readme.txt                           … WordPress.org プラグインディレクトリ用（0.4.1 から）
.wordpress-org/                      … WordPress.org の SVN の assets/ に置く画像（バナーなど）。zip には入れない
.wordpress-org/blueprints/           … WordPress Playground の blueprint（英語 blueprint.json、日本語 blueprint-ja.json）
README.md  README.en.md  SPEC.md
```

- 配布は GitHub Releases と WordPress.org プラグインディレクトリで行う（WordPress.org は 0.4.1 から。M12）。WordPress.org 用に英語の `readme.txt` を置き、GitHub 用の `README.md`（日本語）と `README.en.md`（英語）も残す。`readme.txt` の `Stable tag` はプラグインヘッダーの `Version` と同じにする。リリースのワークフローは、タグのバージョンがプラグインヘッダーの `Version`、`NTMHL_VERSION`、`Stable tag` のどれかと違えば止まる（`Stable tag` の確認は 0.4.1 の次のリリースから）。
- CI の Plugin Check は、WordPress.org の審査と同じ `plugin_repo` のカテゴリも実行する（0.4.1 から。それまでは WordPress.org に公開しないため外していた）。対象は配布用 zip と同じファイル（`.distignore` を除いたもの）を slug 名のディレクトリにコピーしたもの。開発用のファイル（`.wp-env.json`、`phpcs.xml.dist`、`.github`、`SPEC.md` など）は zip に入らないので対象外。
- `load_plugin_textdomain()` は残す（Plugin Check の警告は出る）。translate.wordpress.org の日本語の言語パックができるまで、同梱の日本語訳を読み込むため。
- 審査の申請と、最初のアップロード（0.4.1）は手作業で行った。その次のリリースからは、`release.yml` の `deploy` ジョブが [10up/action-wordpress-plugin-deploy](https://github.com/10up/action-wordpress-plugin-deploy) で SVN にアップロードする。
  - GitHub Release を作ったあとに動く。配布用 zip と同じファイル（`.distignore` を除いたもの）を `trunk/` に置いて `tags/x.y.z/` にコピーし、`.wordpress-org/` を `assets/` にコピーする。1 回のコミットで行い、`tags/x.y.z/` がすでにあれば何もしない。
  - SVN のパスワードを渡すため、アクションはタグではなくコミットの SHA で固定する（2.3.0）。
  - リポジトリの Secrets に `SVN_USERNAME`（WordPress.org のユーザー名）と `SVN_PASSWORD`（WordPress.org のプロフィールで作る SVN 用のパスワード）を置く。
  - ジョブは GitHub の環境 `wordpress-org` で動かす。環境に承認者を指定すれば、アップロードの前に承認を待てる。
- バナー・アイコン・スクリーンショットの元は `.wordpress-org/` に置き（配布用 zip には入れない）、SVN の `assets/` にコピーする。バナーは `banner-772x250.png` と `banner-1544x500.png`、アイコンは `icon-128x128.png` と `icon-256x256.png`、スクリーンショットは readme.txt の Screenshots の順に `screenshot-1.png`〜`screenshot-4.png`。
- README の「Try in WordPress Playground」ボタンは、`.wordpress-org/blueprints/` の blueprint を GitHub の main から読み込む（`README.md` は日本語の `blueprint-ja.json`、`README.en.md` は英語の `blueprint.json`）。
  - WordPress.org のプラグインを入れて有効にし、サイトエディターのテンプレート一覧（`site-editor.php?p=/template`）を開く。
  - バッジが見えるように、`runPHP` でデモ用のデータを作る。有効なテーマの `single` とテンプレートパーツ `footer` を編集済みにし、「Hello world!」の投稿用の `single-post-hello-world` を作る。中身はテーマのものをそのまま使う。サイトエディターの初回の案内は出さない。
  - 2 つの違いは、日本語のほうが最初に `setSiteLanguage`（`ja`）を行うことだけ。
  - `blueprint.json` は、SVN の `assets/blueprints/blueprint.json` として WordPress.org のプレビュー（Live Preview）にも使われる。次のリリースのデプロイで SVN に入る。プレビューは、コミッターがプラグインの Advanced の画面で公開にするまで、コミッターにしか見えない。
- 配布用 zip は `.distignore` に書いたファイルを除いたもの。実行時の Composer／npm の依存もビルド工程もないので、zip の中身は PHP・JS・CSS・翻訳ファイルだけになる。

### 7.7 テンプレート階層画面の構成（v3）

```
[PHP]
 ├ add_action( 'admin_menu' ) → add_theme_page( …, 'edit_theme_options', 'ntmhl-hierarchy', … )   ※ wp_is_block_theme() のときだけ
 ├ admin_enqueue_scripts（この画面だけ）→ template-fields.css、admin-page.css
 └ NTMHL_Admin_Page::render()
      └ NTMHL_Template_Tree（NTMHL_Site_Context と NTMHL_Hierarchy_Builder を使う）
           ├ candidates()            … 5.6 の候補（ntmhl_candidate_templates を適用）
           ├ logical( $missing )     … グループごとの行（論理ツリー）
           └ fallback( $missing )    … index を根にした行（フォールバック順）
```

- `NTMHL_Site_Context` に、既存テンプレートの `id`、`is_custom`、編集状態を持たせる。編集状態は REST フィールドと同じ判定（`ntmhl_template_status` を含む）を共通の関数で行う。
- 行の形：`slug`、`title`、`exists`、`is_custom`、`status`（既存のみ）、`id`（既存のみ）、`depth`、`parent`、`fallback`（F4 と同じ `chain` と `next`。`next` が「代わりに使われるテンプレート」）。論理ツリーの行には `group`、`related_post_types`、`sort_key` も付ける。
- 未作成の `single-{投稿タイプ}` の名前は、コアが作成時に付ける名前に合わせて単数形のラベル（`singular_name`）を使う。
- 論理ツリーの親・グループ・並び順は、`NTMHL_Hierarchy_Builder` の `place()` と `build()` をそのまま使う。`ntmhl_template_node` フィルターも同じく効く。
- 未作成を隠すときの親は、祖先をたどって最初に存在するテンプレートにする。深さもそれに合わせて数え直す。
- 出力はすべて `esc_html()`／`esc_attr()`／`esc_url()` でエスケープする。データの書き込みはしない。

### 7.8 公開ページのアドミンバーの構成（v4）

```
[PHP]
 ├ add_action( 'template_redirect', …, PHP_INT_MAX ) → NTMHL_Admin_Bar::maybe_trace()   ※ F7-1 の条件を満たすリクエストだけ
 │    ├ add_filter( "{$type}_template", 記録, PHP_INT_MAX, 3 )   ※ get_query_template() の全種類
 │    │    └ 種類、候補（`.php` を外したスラッグ）、結果のパスを呼ばれた順に記録する
 │    ├ add_filter( 'template_include', 記録, PHP_INT_MAX )        ※ 最終的に読み込むファイル
 │    ├ add_action( 'render_block_core_template_part_post' / '_file' / '_none', 記録, 10, 3 )
 │    └ add_filter( 'render_block_data', 記録 )                    ※ core/pattern の slug
 ├ add_action( 'admin_bar_menu', NTMHL_Admin_Bar::add_nodes, 41 )   ※ コアの「サイトを編集」（40）の右
 │    └ NTMHL_Template_Trace の記録 ＋ global $_wp_current_template_id → get_block_template()
 │         → 編集状態（NTMHL_Status_Resolver::filtered()）、パーツとパターンの登録情報
 └ add_action( 'wp_enqueue_scripts' )（記録中のリクエストだけ）→ assets/css/admin-bar.css
```

- WordPress 7.2 の `get_query_template()` は、候補を `{$type}_template_hierarchy` で絞り込み、`locate_template()` と `locate_block_template()` でテンプレートを探してから、`{$type}_template` フィルターに「結果のパス、種類、候補」を渡す。`template-loader.php` は種類を順に試し、最初に結果が空でなかった種類で止まる。そこまでの記録をつなげたものが「使われる順」になる。
- ブロックテンプレートが見つかると、コアはグローバル変数 `$_wp_current_template_id` にその id を入れ、結果のパスは `template-canvas.php` になる。コアのアドミンバー「サイトを編集」も同じ変数を使っている（6.3 から）。
- ブロックテーマは、テンプレートの HTML を `wp_head` より前に作る（`template-canvas.php`）。そのため、アドミンバーを描画する `wp_footer` の時点では、パーツとパターンの記録が揃っている。
- パーツの記録には、コアの `render_block_core_template_part_post`（データベース）、`_file`（テーマのファイル）、`_none`（見つからない）を使う。引数のパーツ id と属性から、スラッグ、エリア、提供元が分かる。
- パターンの記録は、`render_block_data` で `core/pattern` ブロックの `slug` 属性を拾う。タイトルは `WP_Block_Patterns_Registry` の登録情報から取る。ファイルのパスは、有効なテーマ（子テーマなら子 → 親の順）の `WP_Theme::get_block_patterns()` から取る。レジストリはパターンの中身を読んだ時点で `filePath` を消すので、描画した後には使えない（M10 で確認）。
- 記録は `template_redirect` の最後（`PHP_INT_MAX`）に始める。ほかのコールバックが `get_query_template()` を呼んでも、テンプレートローダーの記録に混ざらないようにするため。
- 記録と整理（`NTMHL_Template_Trace`）は WordPress に依存しない形にし、Unit テストで「記録 → 表示内容」を確かめられるようにする。アドミンバーへの追加（`NTMHL_Admin_Bar`）は Integration テストで確かめる。
- 記録はリクエストの間のメモリだけに持ち、保存しない。

- 開発基盤はほかの NExT プラグインと揃える：`@wordpress/env`、phpcs（WordPress Coding Standards）、PHPUnit、Playwright、husky + lint-staged。
- script module はビルドせず、素の ES モジュールとして書く。JSX は使わず `window.wp.element.createElement` で描画し、`window.wp.*` は描画時に参照する（エディターが読み込み済みのため）。ビルド工程がないので R5 は発生しない。
- JS の翻訳文字列は `wp i18n make-pot` が拾えるよう、`__( '…', 'next-template-hierarchy-lens' )` の形（ドメインは文字列リテラル）で書く。

---

## 8. 非機能要件

| 区分 | 要件 |
|---|---|
| 性能 | REST フィールドの計算は O(n)。テンプレート 200 件で処理時間の増加が 50ms 以内を目標にする。`get_block_templates()` の追加呼び出しはリクエストごとに 1 回まで。永続キャッシュは使わない（テンプレートの変更をすぐ反映するため）。アドミンバー（F7）は、表示する条件を満たすリクエストでだけ記録用のフックを登録する。それ以外のリクエスト（訪問者のページなど）には処理を足さない。 |
| セキュリティ | 読み取り専用で、新しいエンドポイントは追加しない。公開範囲はコアのテンプレート REST の権限に従う（`edit_posts` を持つユーザーも読める）。追加する情報はスラッグと状態だけで、機密性は低い。アドミンバー（F7）は権限のあるユーザーにだけ表示し、ファイルの場所は `wp-content` やテーマからの相対パスだけを出す（サーバーの絶対パスは出さない）。描画は React のテキストノードだけで行い、`dangerouslySetInnerHTML` は使わない。 |
| i18n | すべての文字列を翻訳できるようにする。日本語訳を同梱する。JS は `wp_set_script_module_translations()` で翻訳する。 |
| アクセシビリティ | バッジは必ずテキスト付きにする。ツリーの深さはスクリーンリーダーで読めるようにする。コントラスト比は 4.5:1 以上にする。 |
| 互換性 | コアのビューやフィールドを削除・上書きしない（追加だけ）。プラグインを無効化すると追加したビューとフィールドが消えるだけで、ほかに影響を残さない。 |
| コーディング規約 | WordPress Coding Standards（phpcs）に従う。PHP 7.4 で文法エラーにならないこと。 |

---

## 9. テスト計画

### 9.1 PHPUnit

- 編集状態の判定：「F1」の判定ルール 5 パターンと、`origin` が空の古いデータ。
- ツリーの組み立て：
  - 「5.3」の各ルール（#1〜#17）
  - ハイフンを含む投稿タイプ（`my-cpt`）の最長一致
  - 共有タクソノミー、`has_archive = false`、未登録の投稿タイプ
  - `related_post_types` の中身と並び順（投稿が先頭、残りはラベル順）
  - 存在しない祖先（深さとパンくず）
  - 並び替え用のキーの順序が「5.4」の表示例と一致すること
- フォールバック：検証環境で確認した `get_template_hierarchy()` の結果（例：`single-my-cpt-foo > single-my-cpt > single > singular > index`）と、次点テンプレートが一致すること。
- パーツ（F5）：REST フィールドの値（テーマのまま／編集済み／ユーザー作成）、`_fields` 指定時、`ntmhl_template_status` の第 3 引数、フィールドの登録（`ntmhl_status` だけ）とビュー設定（`default_view` にだけ追加し、`view_list` には足さない）。
- テンプレート階層画面（F6）：候補（5.6、フィルターでの増減）、論理ツリーとフォールバック順の親・深さ・並び順、未作成を隠したときの付け替え、カスタムテンプレートの扱い、メニューの登録条件（ブロックテーマ・権限）、描画結果（リンク、エスケープ、件数）。
- アドミンバー（F7）：
  - Unit：記録から表示内容への整理。種類をまたいだ「使われる順」（`single` → `singular` → `index`）、使われたテンプレートより後の候補を出さないこと、カスタムテンプレート、PHP テンプレート、パーツの重複と入れ子と「見つかりません」、パターンのパス。
  - Integration：表示する条件（ブロックテーマ、権限、`ntmhl_admin_bar_capability`、管理画面と埋め込みでは出さない）、アドミンバーのノード（id、ラベル、リンク、エスケープ）、`$_wp_current_template_id` からの編集状態。
- Integration テストは wp-env の tests 環境で、テーブル接頭辞 `wptests_` を指定して実行する（`npm run test:php:integration`）。wp-env はサイトも PHPUnit も接頭辞 `wp_` を使うので、指定しないと PHPUnit の初期化で E2E 用のサイト（プラグインの有効化、テーマ）が消える。
- CI では `bin/install-wp-tests.sh` と MySQL サービスで、WordPress latest × PHP 8.3／8.4 と nightly（失敗しても CI は止めない。R1 の早期検知用）を実行する。7.2 より前のバージョンは対象外なので、「1 世代前」の行列は組まない。

### 9.2 E2E（Playwright／wp-env、テーマは Twenty Twenty-Five）

- `tests/e2e/template-hierarchy.spec.ts`。開始時にプラグインとテスト用プラグインを有効化し、テーマを Twenty Twenty-Five に切り替え、`single` を編集済みに、「5.4」の 5 件をユーザー作成として REST で作る。終了時にテンプレートを消し、テーマを元に戻す。各テストの前にユーザーの表示設定（preferences）をリセットする。
- ログインは `RequestUtils.setupRest()`（HTTP でログインしてセッションを保存）で行う。ログイン画面への入力は WP 7.2 で安定しなかったため使わない。

- テスト用のプラグイン `tests/e2e/plugins/ntmhl-e2e-fixtures.php` で、`news`（アーカイブあり）、`genre`（news 専用）、`event`・`product`・`shop`（アーカイブなし）、`area`（post・news・event・product・shop の 5 つに紐づく）を登録する。
  - `.wp-env.json` の `mappings` で両環境の `wp-content/plugins/` に置き、E2E の中で有効化する（mu-plugin にすると PHPUnit の Integration テストにも読み込まれてしまうため）。
  - 開発環境（8898）で目視確認するときは、`wp plugin activate ntmhl-e2e-fixtures` のあとに `tests/e2e/fixtures/create-templates.php` を `wp eval-file` で実行する。
- REST でテンプレートを編集・作成してから、次の点を確認する。
  1. バッジ（編集済み／ユーザー作成）が表示される
  2. 「編集済み」ビューに対象のテンプレートだけが出る
  3. フィルターの `isAny`／`isNone` が効く
  4. 「テンプレート階層」ビューのグループ・順序・インデントが正しい
  5. 「共有タクソノミー」グループの `taxonomy-area` に、関連投稿タイプが 3 つと「ほか 2 件」が表示される
  6. 行をクリックするとエディターが開く
  7. ほかのビューで並び順を変えても、グループの順序が崩れない（R2）
- `tests/e2e/template-parts.spec.ts`（F5）。開始時に `footer` を編集済みに、`ntmhl-promo`（エリア：一般）をユーザー作成として REST で作り、終了時に消す。
  8. パーツの一覧でバッジ（編集済み／ユーザー作成）が表示される
  9. 「編集状態」フィルターの `isAny`／`isNone` が効く（件数ではなくカードの数で確かめる。未編集だけのときは件数が出ないため）
  10. 「すべてのテンプレートパーツ」で絞り込んだ状態が、サイドバーから開いたエリア（フッター）の一覧にも引き継がれる
- `tests/e2e/hierarchy-screen.spec.ts`（F6）。テンプレート一覧の E2E と同じテンプレートを、共通の `tests/e2e/fixtures/templates.ts` で作る。親子は各行の `data-slug`／`data-parent` 属性で確かめる。次の点を確認する。
  11. 外観 ＞ テンプレート階層 が開き、論理ツリーのグループと未作成の節（例：`archive-news`）が表示される
  12. 「フォールバック順」に切り替えると、`taxonomy-genre` が `taxonomy` の下に入る
  13. 「未作成を隠す」で未作成の節が消え、`taxonomy-genre` が最も近い既存の祖先の下に移る
  14. 既存テンプレートのタイトルをクリックするとエディターが開く
  15. 幅 390px の画面で横スクロールが出ず、各行の編集状態と代わりに使われるテンプレートがタイトルの下に並ぶ（F6-5）
- `tests/e2e/admin-bar.spec.ts`（F7）。テンプレート一覧の E2E と同じテンプレートに加え、`footer` パーツを編集済みにする。次の点を確認する。
  16. 管理者で `news` の個別ページを開くと、アドミンバーに「テンプレート: Single item: News（ユーザー作成）」が出る。使われる順は `single-news-{スラッグ}` ✗ → `single-news` ✓（使用中）になる
  17. 投稿の個別ページでは `single`（編集済み）が使われ、ドロップダウンにヘッダーとフッターのパーツ（フッターは編集済み）とパターンが出る
  18. `edit_theme_options` を持たない編集者には項目が出ない（E2E の中で編集者のユーザーを作り、終わったら削除する）
  19. 「テンプレート階層画面で見る」で F6 のフォールバック順が開き、そのテンプレートの行が強調される
- `ntmhl-e2e-fixtures.php` は 1 ファイルだけをマウントしているので、ブランチの切り替えなどでファイルが作り直されるとコンテナから見えなくなる（Stale file handle）。そのときは `npx wp-env stop && npx wp-env start` でマウントし直す。

### 9.3 手動確認（Local `test-ai`、unitone）

- 「編集済み」ビューに `archive`、`home`、`single` の 3 件だけが出ること（M2 時点の編集状況）。
- 「テンプレート階層」ビューで `template-page-blank` と `template-page-header-footer` が「カスタムテンプレート」グループに入ること。
- 公開ページの投稿で、アドミンバーに「テンプレート: 個別投稿（編集済み）」が出て、unitone のパーツとパターンが一覧に出ること（F7）。

---

## 10. ロードマップとスコープ外

### 10.1 ロードマップ

| 版 | 内容 |
|---|---|
| **v1** | F1 編集状態バッジ、F2 編集済みの絞り込み、F3 テンプレート階層ツリー（共有タクソノミーの関連投稿タイプ名を含む）、F4 次点テンプレート。対象は `wp_template` のみ |
| **v2** | F5 テンプレートパーツへの対応（`wp_template_part` のバッジと絞り込み。「編集済み」ビューは R8 のため追加しない） |
| **v3** | F6 テンプレート階層画面（外観 ＞ テンプレート階層）。次の 3 点をまとめて扱う。<br>・未作成のテンプレートもツリーの節として表示する（DataViews は存在するレコードしか表示できないため、v1 では祖先のパンくずで代わりに示している）<br>・論理ツリーと実際のフォールバック順のツリーを切り替えて表示する（v1 では F4 で補っている）<br>・サイトエディターのビュー保存状態に左右されない専用の表示にして、R2 を根本的に解消する |
| **v4** | F7 公開ページのアドミンバーに、使用中のテンプレート・使われる順・テンプレートパーツ・パターンを表示する（Show Current Template のブロックテーマ版） |

v3 の画面の作り方は、着手時に WP 7.2 を調べたうえで PHP の管理画面に決めた（Q8）。`@wordpress/boot` は、コアの Font Library などがビルドツール（`@wordpress/build`）で生成した PHP と script module で動いており、プラグインで使うにはビルド工程が必要で、API もまだ固まっていない。エンティティアクション（`wp_register_entity_actions()` ＋ `RenderModal`）は一覧で選んだ項目への操作なので、ツリー全体を見る画面には向かない。

### 10.2 スコープ外

| 項目 | 理由・メモ |
|---|---|
| テーマファイルとの差分表示 | 非ゴール |
| パーツの階層表示 | コアのエリア別ビューで足りるため |
| パーツの「編集済み」ビュー | パターン画面がサイドバーのビューの絞り込みを使わないため（R8）。コアが対応したら再検討する |
| クラシックテーマで、公開ページの PHP テンプレートを表示する | Show Current Template で足りるため（Q12）。F7 はブロックテーマのときだけ出す |
| 公開ページからのテンプレートの切り替え・プレビュー | 表示中のページを確かめる機能にとどめる（F7-5） |
| クラシックテーマ | 非ゴール |

---

## 11. 既知の制約・リスク

| # | 内容 | 対策 |
|---|---|---|
| R1 | WP 7.2 で入ったばかりの API（Entity Fields／ビュー設定）に依存している。今後のバージョンで変わる可能性がある。 | 7.2 の実装（`wp-includes/entity-fields.php`、`view-config.php`、`class-wp-view-config-data.php`）で確認済み。WP のメジャーリリースごとに E2E で回帰確認する。 |
| R2 | コアはビューの保存状態を全ビュー共通の `default` 1 つで持っている。ほかのビューでレイアウトや並び順を変えると「テンプレート階層」ビューにも引き継がれ、ツリーの順に並ばなくなることがある。 | インデントは並び順と関係なく表示されるので、表示が壊れることはない。グループの順序はグループ用フィールドの `sort` で決まるので崩れない（7.3）。崩れるのはグループの中の順序だけで、そのとき DataViews に出る「ビューをリセット」で元に戻る（M3 で確認済み）。v3 のテンプレート階層画面（F6）は保存状態を使わないので、常にツリーの順に並ぶ。 |
| R3 | DataViews はページ分割の後にグループ分けを行う。 | `perPage` を 100 にして緩和する。テンプレートが 100 件を超えるとグループがページをまたいで分かれる。 |
| R4 | `merge()` で追加したビューがサイドバーのどの位置に入るかは、実装時に確認が必要。 | **解消（M2）**：`WP_View_Config_Data::merge_list_by_identity()` は新しい要素を末尾に追加する。追加ビューは作成者別ビューの後ろに並ぶ。並べ替えるには `replace()` が必要になるが、コアの今後の追加を引き継げなくなるので使わない。 |
| R5 | script module のビルドで、クラシックパッケージ（`wp-element` など）への依存を扱えるか。 | **解消（M2）**：ビルドしない素の ES モジュールにし、`window.wp.*` を描画時に参照する形にした。test-ai の実画面で読み込みと描画を確認済み。 |
| R6 | 独自の `titleField`（`ntmhl_tree`）にした場合も、行をクリックしてエディターを開けるか。 | **解消（M3）**：テーブルはどの `titleField` でもクリック可能なラッパーで包むので、`ntmhl_tree` の行をクリックするとエディターが開く。実画面で確認済み。 |
| R7 | 論理ツリーと実際のフォールバック順が違うため、誤解される可能性がある。 | F4（次点テンプレート）と README（「テンプレート階層ツリーの考え方」）で説明する。v3 のテンプレート階層画面では、実際のフォールバック順のツリーに切り替えられる（F6-3）。 |
| R8 | パターン画面（パーツの一覧）は、サイドバーのビューの `view` を使わない。一覧の中身は URL の `categoryId` とパーツの `area` だけで決まる（WP 7.2 の `DataviewsPatterns`、`selectTemplateParts()`）。 | パーツには「編集済み」ビューを追加せず、常に表示されるフィルターで代える（F5）。表示設定は全エリアで共通なので、絞り込みはエリアをまたいで保たれる。コアがビューの絞り込みに対応したら追加を検討する。 |
| R9 | 使用中のテンプレートの id は、コアのグローバル変数 `$_wp_current_template_id` から取る。公開 API ではない。 | 6.3 から存在し、コアのアドミンバー「サイトを編集」も使っているので、すぐには変わらないと見る。なくなった場合は、記録した候補と `template_include` の結果から特定する。E2E と nightly の CI で回帰を確かめる。 |
| R10 | パーツの記録は、ブロックライブラリのアクション（`render_block_core_template_part_*`）に依存する。 | 6.3 から存在する。E2E でパーツが一覧に出ることを確かめる。 |
| R11 | ログイン中のページまでキャッシュするプラグインやサーバーでは、アドミンバーの内容が古いページのものになることがある。 | 通常のキャッシュはログイン中のユーザーを対象外にしているので、対象外とする。README の既知の制約に書く。 |

---

## 12. 決定事項（2026-12-13 確定）

| # | 質問 | 決定 | 反映先 |
|---|---|---|---|
| Q1 | 「編集済み」ビューに「ユーザー作成」のテンプレートも含めるか | 含める | F2 |
| Q2 | 投稿の `category`／`tag`／`author`／`date` を `home`（ブログホーム）の下に置くか | 置く | 5.3 #4 |
| Q3 | 複数の投稿タイプに紐づくタクソノミーを「共有タクソノミー」グループにまとめるか | まとめる。あわせて、関連する投稿タイプ名が分かるようにする | 5.2、5.3 #15、F3 の 5、7.2 `related_post_types` |
| Q4 | 接頭辞を `ntmhl_` で確定するか | `ntmhl_` で確定 | 0 |
| Q5 | テンプレートパーツへの対応（F5）を v1 に含めるか | 含めない。v2 で対応する | F5、10.1 |
| Q6 | 対応バージョンを WP 7.2 以上に限定するか | 7.2 以上 | 0、3 |
| Q7 | ツリー専用の独立した管理画面を作るか | v3 で作る | 10.1、R2 |
| Q8 | v3 の画面をどの方式で作るか（2026-12-13） | PHP で描画する通常の管理画面（外観 ＞ テンプレート階層）。`@wordpress/boot` とモーダルは使わない | F6、7.7、10.1 |
| Q9 | 未作成のテンプレートをどこまで節にするか（2026-12-13） | 標準テンプレート（コアの既定 16 種、投稿タイプ・タクソノミーごとのもの）と既存テンプレートの祖先。個別スラッグは作成済みのものだけ。表示／非表示を切り替えられる | F6、5.6 |
| Q10 | v1 の「テンプレート階層」ビューを v3 のあとも残すか（2026-12-13） | 残す | F6 |
| Q11 | 公開ページのアドミンバー（F7）を誰に表示するか（2026-12-14） | `edit_theme_options` を持つユーザー（管理者。コアの「サイトを編集」と同じ）。`ntmhl_admin_bar_capability` で変えられる。設定画面は作らない（DB に書き込まない方針のため） | F7-1、3、7.5 |
| Q12 | クラシックテーマでも表示するか（2026-12-14） | 表示しない（クラシックテーマは非ゴール。Show Current Template で足りる） | F7-1、10.2 |
| Q13 | ドロップダウンにパターンの一覧も出すか（2026-12-14） | 出す（ブロックテーマはテンプレートの中身をパターンで組むことが多いため） | F7-3 |

---

## 13. マイルストーン

| # | 内容 | 完了の条件 |
|---|---|---|
| M1 | 編集状態の判定、ツリーの計算、REST フィールド | 9.1 の PHPUnit がすべて通る。**完了（2026-12-13）** |
| M2 | Entity Fields と script module（バッジ、フィルター） | F1・F2 のフィルターが動く。R5 の確認が済む。**完了（2026-12-13）**：日本語訳も前倒しで同梱。R6 は `ntmhl_tree` が必要なので M3 で確認する |
| M3 | ビュー設定（「編集済み」と「テンプレート階層」）、ツリーの描画 | F2 のビューと F3 が動く。**完了（2026-12-13）**：F4（次点）も前倒しで実装。R6 解消、R2 の挙動を確認 |
| M4 | E2E、CI（GitHub Actions）、README | 9.2・9.3 がすべて通る → 0.1.0（v1）をリリース。**完了（2026-12-13）**：E2E 7 件、Plugin Check（エラーなし）、`ntmhl_enabled_views` の実装漏れを追加。0.1.0 を [GitHub Releases](https://github.com/AtsushiA/NExT-Template-Hierarchy-Lens/releases/tag/0.1.0) で公開 |
| M5 | F5：パーツの REST フィールド、Entity Fields、ビュー設定、テスト、README | 9.1・9.2 のパーツの項目がすべて通る → 0.2.0（v2）をリリース。**完了（2026-12-13）**：Integration 36 件、E2E 10 件。「編集済み」ビューは R8 のため見送り。0.2.0 を [GitHub Releases](https://github.com/AtsushiA/NExT-Template-Hierarchy-Lens/releases/tag/0.2.0) で公開 |
| M6 | F6 のツリー：`NTMHL_Template_Tree`（候補、論理ツリー、フォールバック順、未作成を隠したときの付け替え）、`NTMHL_Site_Context` の拡張、編集状態の判定の共通化 | 9.1 の F6 のツリーの項目がすべて通る。**完了（2026-12-13）**：Unit 74 件、Integration 39 件 |
| M7 | F6 の画面：メニュー、描画、モードと未作成の切り替え、スタイル、日本語訳 | F6 の 1〜8 が実画面で動く。9.1 の画面の項目が通る。**完了（2026-12-13）**：Integration 47 件。開発環境の実画面（英語・日本語）で確認 |
| M8 | E2E、README、SPEC | 9.2 の 11〜14 が通る → 0.3.0（v3）をリリース。**完了（2026-12-14）**：E2E 14 件、Plugin Check（エラーなし）。0.3.0 を [GitHub Releases](https://github.com/AtsushiA/NExT-Template-Hierarchy-Lens/releases/tag/0.3.0) で公開 |
| M9 | F7 の記録と整理：`NTMHL_Template_Trace`（使われる順、パーツ、パターン、PHP テンプレート） | 9.1 の F7 の Unit テストが通る。**完了（2026-12-14）**：Unit 91 件（記録と整理の 17 件を追加）。フックの登録は M10 の `NTMHL_Admin_Bar` で行う |
| M10 | F7 の表示：`NTMHL_Admin_Bar`（表示する条件、ノード、リンク、編集状態）、スタイル、F6 の行のアンカーと強調、日本語訳 | F7 の 1〜5 が実画面で動く。9.1 の F7 の Integration テストが通る。**完了（2026-12-14）**：Integration 57 件（アドミンバーの 10 件を追加）。開発環境（Ipsum、英語）と Local の test-ai（unitone、日本語）の実画面で確認。パターンのパスは `WP_Theme::get_block_patterns()` から取るよう変更（7.8） |
| M11 | E2E、README の仕上げ、SPEC | 9.2 の 16〜19 と 9.3 の F7 の項目が通る → 0.4.0（v4）をリリース。**完了（2026-12-14）**：E2E 19 件（アドミンバーの 4 件を追加）、Plugin Check（エラーなし）。9.3 の F7 は M10 で確認済み。0.4.0 を [GitHub Releases](https://github.com/AtsushiA/NExT-Template-Hierarchy-Lens/releases/tag/0.4.0) で公開 |
| M12 | WordPress.org プラグインディレクトリへの公開準備：`readme.txt`、Plugin Check の `plugin_repo`、動作要件の通知をプラグイン画面だけに | CI がすべて通る → 0.4.1 をリリースし、WordPress.org に申請する |

---

## 変更履歴

| 版 | 日付 | 内容 |
|---|---|---|
| 0.1 | — | 原案（基本情報と要求の箇条書き） |
| 0.2 | 2026-12-13 | WP 7.2 の実装を調べたうえで仕様を具体化。判定ルール、階層モデル、技術設計、テスト計画、リスク、未決事項を追加 |
| 0.3 | 2026-12-13 | 未決事項 Q1〜Q7 を確定。共有タクソノミーに関連投稿タイプ名の表示を追加（F3 の 5、`related_post_types`）。テンプレートパーツ対応を v2 に、独立管理画面を v3 に移し、ロードマップ（10.1）を新設 |
| 0.4 | 2026-12-13 | M1 の実装に合わせて更新：スラッグ解析でコアと解釈が分かれる場合の扱い（5.3）、`_fields` 指定時とキャッシュ破棄の扱い（7.2）、`ntmhl_template_node` の引数（7.5）、`class-ntmhl-site-context.php` の追加（7.6） |
| 0.5 | 2026-12-13 | M2 の実装に合わせて更新：script module をビルドなしの ES モジュールに変更（7.1・7.6、R5 解消）、`ntmhl_status` を主要フィルターに（7.3）、R4 解消、`render`・`sort` の引数の制約を追記（7.1） |
| 0.6 | 2026-12-13 | M3 の実装に合わせて更新：ツリーの折り返しとパンくずの表示範囲（F3 の 2）、`showDescription`（F3 の 1）、F4 の表示（スラッグのみ、ツールチップの文言）、フィールドの `readOnly`・`enableHiding` とグループの並び順の仕組み（7.3）、ビューの重ね方（7.4）、E2E 用の fixture（7.6・9.2）。R6 解消、R2 を確認済みの挙動で更新。M4 から F4 を外した |
| 0.7 | 2026-12-13 | M4 の実装に合わせて更新：`ntmhl_enabled_views` の挙動（7.5）、E2E・CI・リリースのファイルと配布方針（GitHub Releases、README.md／README.en.md、7.6）、Integration テストのテーブル接頭辞と CI の行列（9.1）、E2E の手順（9.2） |
| 0.8 | 2026-12-13 | 0.1.0（v1）のリリースに合わせて、ステータスと M4 を完了に更新 |
| 0.9 | 2026-12-13 | v2（F5）の実装に合わせて更新：パーツの「編集済み」ビューを見送り（R8 を追加）、表示場所と件数表示の制約（F5）、構成・REST・フィールド・ビュー設定（7.1〜7.4）、`ntmhl_template_status` の第 3 引数（7.5）、テスト（9.1・9.2）、M5 を追加 |
| 0.10 | 2026-12-13 | 0.2.0（v2）のリリースに合わせて、ステータスと M5 を完了に更新 |
| 0.11 | 2026-12-13 | v3 の仕様を追加：F6 テンプレート階層画面、フォールバック順のツリー（5.5）、未作成の節の範囲（5.6）、画面（6.3）、構成（7.7）、`ntmhl_candidate_templates`（7.5）、テスト（9.1・9.2）、決定事項 Q8〜Q10、M6〜M8 |
| 0.12 | 2026-12-13 | M6・M7 の実装に合わせて更新：未作成を隠したときの件数（F6-6）、行の形と未作成の `single-*` の名前（7.7） |
| 0.13 | 2026-12-14 | M8 の実装に合わせて更新：M6・M7 を完了、M8 を実装済みに。E2E のファイル（7.6、9.2） |
| 0.14 | 2026-12-14 | 0.3.0（v3）のリリースに合わせて、ステータスと M8 を完了に更新 |
| 0.15 | 2026-12-14 | 0.3.1：狭い画面（782px 以下）でのテンプレート階層画面の表示（F6-5）と E2E（9.2 の 15）を追加。検証環境の unitone を 28.10.3 に更新 |
| 0.16 | 2026-12-14 | 0.3.1 のリリースに合わせて、ステータスを更新 |
| 0.17 | 2026-12-14 | v4 の仕様を追加：F7 公開ページのアドミンバー（Show Current Template を参考に、ブロックテーマ向けに使用中のテンプレート・使われる順・パーツ・パターンを表示）、目的 G4、画面（6.4）、構成（7.8）、`ntmhl_admin_bar_capability`（7.5）、テスト（9.1〜9.3）、リスク R9〜R11、決定事項 Q11〜Q13、M9〜M11。これまでスコープ外としていた「フロント画面で使われているテンプレートを表示する」を v4 の対象に変更（10.2） |
| 0.18 | 2026-12-14 | M9 を完了。マイルストーンの表の途中にあった空行（M4・M5・M8 の後）を削除 |
| 0.19 | 2026-12-14 | M10 を完了。F7-1（権限を広げたときのリンク）、F7-2（`template_include` での差し替え）、F7-4（アイコン）、7.5（`ntmhl_template_status` の適用先）、7.8（記録の開始位置、パターンのパスの取り方）を実装に合わせて更新。README（日本語・英語）にアドミンバーを追記（M11 から前倒し）。5 章の表示例の「単一投稿」をコアの訳語「個別投稿」に |
| 0.20 | 2026-12-14 | M11 の実装に合わせて更新：M11 を実装済みに。E2E は編集者のユーザーを一時的に作って権限を確かめる（9.2 の 18） |
| 0.21 | 2026-12-14 | 0.4.0（v4）のリリースに合わせて、ステータスと M11 を完了に更新 |
| 0.22 | 2026-12-14 | WordPress.org プラグインディレクトリへの公開準備（M12、0.4.1）：配布方針と `readme.txt`（7.6）、CI の Plugin Check に `plugin_repo` を追加（7.6）、動作要件の通知をプラグイン画面だけに（3） |
| 0.23 | 2026-12-20 | リリースのワークフローで WordPress.org の SVN にアップロードする（10up/action-wordpress-plugin-deploy）。タグのバージョンを `readme.txt` の `Stable tag` とも照合する（7.6） |
| 0.24 | 2026-12-20 | README に「Try in WordPress Playground」ボタンを追加。blueprint（日本語・英語）を `.wordpress-org/blueprints/` に置き、WordPress.org のプレビューにも使う（7.6） |
