# NExT Template Hierarchy Lens

English | [日本語](README.md)

Adds **badges for customized templates**, **a filter for customized templates only**, and **a tree view of the template hierarchy** to the Templates list of the Site Editor. The list of template parts gets the badges and the filter too.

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

- **WordPress**: 7.2 or later (Entity Fields API). On older versions the plugin only shows an admin notice and does nothing.
- **PHP**: 7.4 or later
- **A block theme** (the Templates list of the Site Editor)

---

## Installation

1. Download `next-template-hierarchy-lens-x.y.z.zip` from [Releases](https://github.com/AtsushiA/NExT-Template-Hierarchy-Lens/releases)
2. In the admin, go to Plugins > Add New > Upload Plugin, upload the zip and activate it
3. Open Site Editor > Templates

---

## Known limitations

- **Changes to a view are shared by every view** (how WordPress core stores them). If you change the sort or the columns of "All templates", the "Template hierarchy" view gets them too: the groups keep their order, but templates inside a group are no longer in tree order. Use the "Reset view" button the screen shows to get the tree back.
- The "Template hierarchy" view shows 100 templates per page. With more than 100 templates, a group can be split across pages.
- Template parts get no "Customized" view. The Patterns screen does not apply the filters of the views of its sidebar: it only splits the list by area, so such a view would always be empty. Use the "Customization" filter instead. Template parts share one view setting across areas, so the filter stays when you open an area such as the header or the footer.
- Template parts are not part of the tree (core groups them by area).
- Templates that do not exist are not rows of the tree: they appear in the breadcrumb of their descendants (a dedicated screen is planned for v3).

---

## Hooks for developers

| Hook | Type | Arguments | Use |
|---|---|---|---|
| `ntmhl_template_status` | filter | `string $status, array $template_data, string $post_type` | Overrides the customization status (`theme` / `plugin` / `customized` / `user`). `$post_type` is `wp_template` or `wp_template_part` (since 0.2.0, which applies it to template parts too) |
| `ntmhl_taxonomy_post_type` | filter | `?string $post_type, string $taxonomy, string[] $object_types` | Chooses the post type a taxonomy goes under, for example to put a shared taxonomy under the archive of one post type |
| `ntmhl_template_node` | filter | `array $placement, string $slug, bool $is_custom` | Overrides the group, parent and order (`group`, `parent`, `weight`, `taxonomy`) of a template |
| `ntmhl_enabled_views` | filter | `string[] $views` | Leaves out views of the plugin (`ntmhl-customized`, `ntmhl-tree`) |

```php
// Put the shared taxonomy "area" under the archive of news.
add_filter( 'ntmhl_taxonomy_post_type', function ( $post_type, $taxonomy ) {
	return 'area' === $taxonomy ? 'news' : $post_type;
}, 10, 2 );

// Do not add the "Customized" view.
add_filter( 'ntmhl_enabled_views', function ( $views ) {
	return array_diff( $views, array( 'ntmhl-customized' ) );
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
assets/js/template-fields.js         … Rendering of the fields (ES module, no build step)
assets/css/template-fields.css       … Styles of the badges and the tree
languages/                           … Translations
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

- On pushes and pull requests to `main`, GitHub Actions runs phpcs, PHPUnit (WordPress latest × PHP 8.3 / 8.4, and nightly), Plugin Check and the E2E tests.
- Pushing a tag such as `0.1.0` builds the plugin zip and attaches it to a GitHub Release. It stops if the tag and the version of the plugin differ.

---

## License

GPL-2.0-or-later
