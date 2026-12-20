# NExT Template Hierarchy Lens

English | [日本語](README.md)

[![Try in WordPress Playground](https://img.shields.io/badge/Try_in-WordPress_Playground-3858e9?logo=wordpress&logoColor=white)](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/AtsushiA/NExT-Template-Hierarchy-Lens/main/.wordpress-org/blueprints/blueprint.json)

Adds **badges for customized templates**, **a filter for customized templates only**, and **a tree view of the template hierarchy** to the Templates list of the Site Editor. The list of template parts gets the badges and the filter too. The **Appearance > Template hierarchy** screen shows the whole hierarchy, templates not created yet included. On public pages, the **admin bar** shows the template the page was displayed with.

See which theme templates were edited, and which post type and screen each template is for, right from the list.

---

## Features

- **Customization badges** — Templates of the theme you edited get a "Customized" badge; templates the theme does not have, which you created, get a "Created by user" badge. Hover a badge to see the date of the last change. Unchanged templates get nothing.
- **Filter by customization** — Adds a "Customization" filter (includes / is none of) and a **"Customized"** view in the sidebar, which lists customized and user-created templates only.
- **Template hierarchy view** — The **"Template hierarchy"** view in the sidebar groups templates by post type and shows them as a tree.
  - **Taxonomies sit under the archive of their post type**, as in "News archive > taxonomy of news > one of its terms".
  - Taxonomies of two or more post types are grouped as "Shared taxonomies", with the names of their post types (for example "Related: Posts, News").
  - Ancestor templates that do not exist yet are shown dimmed, as "(not created) archive-news ›".
- **Fallback template** — The "Fallback" column shows the template WordPress would use if this one did not exist. Hover it to see the order in which WordPress looks for templates, each marked as existing (✓) or not created (✗).
- **Template hierarchy screen** — Adds a screen dedicated to the tree, under Appearance > **Template hierarchy**.
  - Standard templates and templates of post types and taxonomies (for example `archive-news`) that do not exist yet are shown as "Not created" nodes, with the template used instead.
  - Switch between the "Logical tree" (by post type) and the "Fallback order" (the order in which WordPress actually looks for a replacement).
  - "Hide missing templates" leaves only the existing templates in the tree.
  - Click a title to open the template in the Site Editor.
- **Admin bar of public pages** — When you view a public page while logged in, the admin bar shows the template the page was displayed with, right of "Edit Site": "Template: Single Posts (Customized)" (since 0.4.0). Click it to open the template in the Site Editor. Hover it to see:
  - **Template**: slug, customization status, source (theme file `templates/single.html` / database / plugin), and the theme (and its parent for a child theme)
  - **Order of use**: the templates WordPress looked for on this page, most specific first, marked as existing (✓) or not created (✗), with "In use" on the one it used (for example `single-post-hello` ✗ → `single-post` ✗ → `single` ✓ In use)
  - **Template parts**: the parts loaded, nested ones included, with their area and status. Parts that do not exist are shown as "Not found"
  - **Patterns**: the patterns loaded, with their file in the theme (for example `patterns/header.php`): you know which file to edit
  - **View in the template hierarchy screen**: opens the fallback order of the template hierarchy screen, with the row of this template highlighted
  - Pages displayed with a PHP template show "PHP template: single.php". It is the block theme counterpart of [Show Current Template](https://wordpress.org/plugins/show-current-template/), which inspired it
- **Template parts too** — The list of Patterns > Template parts gets the same badges and "Customization" filter (the tree and the fallback are for templates only).
- **Only adds to the core screen** — Built on the public APIs of the Site Editor (Entity Fields API and view configuration). It never removes or overrides the views or fields of core: deactivating the plugin only removes what it added.
- **Japanese translation included**

---

## Screens

In Site Editor > **Templates** (`/wp-admin/site-editor.php?p=/template`), the sidebar gets two views.

| View | URL |
|---|---|
| Customized | `site-editor.php?p=/template&activeView=ntmhl-customized` |
| Template hierarchy | `site-editor.php?p=/template&activeView=ntmhl-tree` |

Existing views such as "All templates" get the "Customization" column (badges) and filter. The "Fallback" column can be added from the view options.

Appearance > **Template hierarchy** (`/wp-admin/themes.php?page=ntmhl-hierarchy`) is shown to users who can edit the theme (`edit_theme_options`), with block themes only.

| Display | URL |
|---|---|
| Logical tree (default) | `themes.php?page=ntmhl-hierarchy` |
| Fallback order | `themes.php?page=ntmhl-hierarchy&mode=fallback` |
| Hide missing templates | Add `&missing=0` to the URLs above |

The item of the **admin bar** of public pages is shown to users who can edit the theme (`edit_theme_options`), with block themes only. The "Show Toolbar when viewing site" option of the user profile must be on. The `ntmhl_admin_bar_capability` filter changes the capability.

In Site Editor > Patterns > **Template parts** (`/wp-admin/site-editor.php?p=/pattern&postType=wp_template_part&categoryId=all-parts`), the list of all parts and the lists of the areas (header, footer…) get the "Customization" column (badges) and filter too.

---

## How the tree is built

The tree is a logical one: **which post type, and which screen, a template is for**. It follows the fallback order of WordPress (`get_template_hierarchy()`), except that taxonomy templates go under the archive of the post type their taxonomy belongs to.

```
Site-wide
  Index                     index
  All Archives              archive
Posts
  Blog Home                 home            [Customized]
    └ Category              category
      └ Notices             category-news   [Created by user]   Fallback: category
  Single Posts              single          [Customized]
News (news)
  News archive              archive-news                        Fallback: archive
    └ Genres                taxonomy-genre  [Created by user]   Fallback: archive
Shared taxonomies
  Areas                     taxonomy-area   Related: Posts, News
Custom templates
  Blank                     template-page-blank
```

In the actual fallback, `taxonomy-genre` falls back to `taxonomy`, then `archive`, not to `archive-news`. The "Fallback" column shows this difference.

---

## Requirements

- **WordPress**: 7.2 or later (Entity Fields API). On older versions the plugin only shows a notice on the Plugins screen and does nothing.
- **PHP**: 7.4 or later
- **A block theme** (the Templates list of the Site Editor)

---

## Installation

1. Download `next-template-hierarchy-lens-x.y.z.zip` from [Releases](https://github.com/AtsushiA/NExT-Template-Hierarchy-Lens/releases)
2. In the admin, go to Plugins > Add New > Upload Plugin, upload the zip and activate it
3. Open Site Editor > Templates, or Appearance > Template hierarchy. On public pages, the admin bar shows the template

To try it without installing, click "Try in WordPress Playground" at the top. It installs the plugin from WordPress.org in a WordPress running in your browser ([WordPress Playground](https://wordpress.org/playground/)) and opens the Templates list of the Site Editor. So that you see the badges, the "Single Posts" template and the footer template part are customized, and a template for the "Hello world!" post is created. The site is in English; the button of [README.md](README.md) opens one in Japanese.

---

## Known limitations

- **Changes to a view are shared by every view** (how WordPress core stores them). If you change the sort or the columns of "All templates", the "Template hierarchy" view gets them too: the groups keep their order, but templates inside a group are no longer in tree order. Use the "Reset view" button the screen shows to get the tree back.
- The "Template hierarchy" view shows 100 templates per page. With more than 100 templates, a group can be split across pages.
- Template parts get no "Customized" view. The Patterns screen does not apply the filters of the views of its sidebar: it only splits the list by area, so such a view would always be empty. Use the "Customization" filter instead. Template parts share one view setting across areas, so the filter stays when you open an area such as the header or the footer.
- Template parts are not part of the tree (core groups them by area).
- In the "Template hierarchy" view of the Site Editor, templates that do not exist are not rows: they appear in the breadcrumb of their descendants. To see them as nodes, use Appearance > Template hierarchy.
- The template hierarchy screen only displays. It cannot create a template from a missing node (core has no URL that opens the creation of a template by slug): use "Add new template" in the Site Editor.
- The fallback order of the template hierarchy screen is the one `get_template_hierarchy()` returns. Sites that change the template shown with `template_include` or similar may render something else. The admin bar shows the file actually displayed, as "PHP template".
- The item of the admin bar is for block themes only. With classic themes, use Show Current Template or similar.
- On screens 782px wide or less, the item is hidden, as core hides most items of the admin bar.
- Plugins or servers that cache pages for logged-in users too may show the admin bar of another page. Usual page caches leave logged-in users out, so they are not a problem.

---

## Hooks for developers

| Hook | Type | Arguments | Use |
|---|---|---|---|
| `ntmhl_template_status` | filter | `string $status, array $template_data, string $post_type` | Overrides the customization status (`theme` / `plugin` / `customized` / `user`). `$post_type` is `wp_template` or `wp_template_part` (since 0.2.0, which applies it to template parts too). Since 0.3.0, also applied on the template hierarchy screen, and since 0.4.0 in the admin bar of public pages |
| `ntmhl_taxonomy_post_type` | filter | `?string $post_type, string $taxonomy, string[] $object_types` | Chooses the post type a taxonomy goes under, for example to put a shared taxonomy under the archive of one post type |
| `ntmhl_template_node` | filter | `array $placement, string $slug, bool $is_custom` | Overrides the group, parent and order (`group`, `parent`, `weight`, `taxonomy`) of a template |
| `ntmhl_enabled_views` | filter | `string[] $views` | Leaves out views of the plugin (`ntmhl-customized`, `ntmhl-tree`). Leave out `ntmhl-tree` if you only use the template hierarchy screen |
| `ntmhl_candidate_templates` | filter | `string[] $slugs` | Adds or removes the templates the template hierarchy screen shows even when they do not exist (since 0.3.0). By default: the standard templates, and the templates of each post type and taxonomy |
| `ntmhl_admin_bar_capability` | filter | `string $capability` (default: `edit_theme_options`) | Changes the capability needed to see the template in the admin bar of public pages (since 0.4.0). Users without `edit_theme_options` get no links to the Site Editor and the template hierarchy screen |

```php
// Put the shared taxonomy "area" under the archive of news.
add_filter( 'ntmhl_taxonomy_post_type', function ( $post_type, $taxonomy ) {
	return 'area' === $taxonomy ? 'news' : $post_type;
}, 10, 2 );

// Do not add the "Customized" view.
add_filter( 'ntmhl_enabled_views', function ( $views ) {
	return array_diff( $views, array( 'ntmhl-customized' ) );
} );

// Let editors see the template in the admin bar of public pages too.
add_filter( 'ntmhl_admin_bar_capability', function () {
	return 'edit_others_posts';
} );
```

What the plugin computes for each template is also in the read-only `ntmhl` field of the REST API `/wp/v2/templates`. For template parts (`/wp/v2/template-parts`), the `ntmhl` field has the status (`status`) only.

---

## Internationalization

All strings are translatable (text domain: `next-template-hierarchy-lens`). A Japanese translation (`.po` / `.mo`, and JSON for the script module) is included.

---

## File structure

```
next-template-hierarchy-lens.php     … Plugin header, bootstrap
includes/
  class-ntmhl-plugin.php             … Hooks, requirement check
  class-ntmhl-status-resolver.php    … Customization status
  class-ntmhl-site-context.php       … Post types, taxonomies and existing templates
  class-ntmhl-hierarchy-builder.php  … Logical tree and fallback
  class-ntmhl-rest.php               … `ntmhl` REST field
  class-ntmhl-entity-fields.php      … Entity Fields
  class-ntmhl-view-config.php        … Views of the sidebar
  class-ntmhl-template-tree.php      … Tree of the template hierarchy screen (missing templates, logical / fallback order)
  class-ntmhl-admin-page.php         … Appearance > Template hierarchy
  class-ntmhl-template-trace.php     … Record of the templates, candidates, parts and patterns of a public page
  class-ntmhl-admin-bar.php          … Item of the admin bar of public pages
assets/js/template-fields.js         … Rendering of the fields (ES module, no build step)
assets/css/template-fields.css       … Styles of the badges and the tree
assets/css/admin-page.css            … Styles of the template hierarchy screen
assets/css/admin-bar.css             … Styles of the admin bar of public pages
languages/                           … Translations
readme.txt                           … Readme of the WordPress.org Plugin Directory
.wordpress-org/                      … Banner and other images of WordPress.org, and the Playground blueprints (not in the zip)
```

The full specification (in Japanese) is in [SPEC.md](SPEC.md).

---

## Development

### Requirements

- Node.js 22.19 or later, npm
- PHP 8.3 (for the dev tools), Composer
- Docker (for wp-env)

### Setup

```bash
npm install
composer install
npm run env:start   # Starts wp-env (development: 8888, tests: 8889)
```

To use other ports, set `port` and `testsPort` in `.wp-env.override.json` (ignored by Git).

### Coding standards (phpcs)

```bash
composer run phpcs
```

On commit, husky + lint-staged run phpcs on the staged PHP files.

### PHPUnit tests

```bash
# Unit tests (no WordPress, run locally)
npm run test:php:unit

# Integration tests (in the tests environment of wp-env)
npm run test:php:integration
```

Integration tests use the `wptests_` table prefix, so they do not reset the site of the tests environment that the E2E tests use.

### E2E tests (Playwright)

```bash
npx playwright install chromium   # Once
npm run test:e2e
```

They run against the tests environment of wp-env: `WP_BASE_URL`, else the `testsPort` of `.wp-env.override.json`, else port 8889.

The post types and taxonomies of the tests are registered by `tests/e2e/plugins/ntmhl-e2e-fixtures.php` (inactive by default), which the tests activate. To see the same data in the development environment:

```bash
npx wp-env run cli wp plugin activate ntmhl-e2e-fixtures
npx wp-env run cli --env-cwd=wp-content/plugins/NExT-template-hierarchy-lens wp eval-file tests/e2e/fixtures/create-templates.php
```

wp-env mounts `ntmhl-e2e-fixtures` as a single file. When the file is created again, for example by switching branches, the containers no longer see it and the E2E tests fail with "The plugin "ntmhl-e2e-fixtures" isn't installed". Mount it again with `npx wp-env stop && npx wp-env start`.

### CI / Release

- On pushes and pull requests to `main`, GitHub Actions runs phpcs, PHPUnit (WordPress latest × PHP 8.3 / 8.4, and nightly), Plugin Check (including plugin_repo, the checks of the WordPress.org Plugin Directory) and the E2E tests.
- Pushing a tag such as `0.1.0` builds the plugin zip and attaches it to a GitHub Release. It stops if the version of the tag differs from the `Version` of the plugin header, `NTMHL_VERSION` or the `Stable tag` of readme.txt.
- After the GitHub Release, [10up/action-wordpress-plugin-deploy](https://github.com/10up/action-wordpress-plugin-deploy) uploads the plugin to the WordPress.org SVN: the files of the zip go to `trunk/` and `tags/x.y.z/`, and the images of `.wordpress-org/` to `assets/`. It does nothing when `tags/x.y.z/` already exists.
  - It needs the repository secrets `SVN_USERNAME` (your WordPress.org username) and `SVN_PASSWORD` (the SVN password you create under "Account & Security" of your WordPress.org profile).
  - The upload job runs in the GitHub environment `wordpress-org`. Add required reviewers to this environment in the repository settings to approve each upload before it starts.

---

## License

GPL-2.0-or-later
