<?php
/**
 * A described site for the unit tests.
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Unit\Fixtures;

use NTMHL_Site_Context;

/**
 * Builds NTMHL_Site_Context instances describing the site of SPEC 5.4,
 * plus post types and taxonomies for the edge cases of SPEC 5.3.
 */
final class Site_Fixture {

	/**
	 * Viewable post types.
	 *
	 * `my` and `my-cpt` test the longest match of names with hyphens.
	 *
	 * @return array
	 */
	public static function post_types() {
		return array(
			'post'       => array(
				'label'       => '投稿',
				'has_archive' => true,
			),
			'page'       => array(
				'label'       => '固定ページ',
				'has_archive' => false,
			),
			'news'       => array(
				'label'       => 'ニュース',
				'has_archive' => true,
			),
			'event'      => array(
				'label'       => 'イベント',
				'has_archive' => true,
			),
			'my'         => array(
				'label'       => 'My',
				'has_archive' => true,
			),
			'my-cpt'     => array(
				'label'       => 'My CPT',
				'has_archive' => true,
			),
			'no-archive' => array(
				'label'       => 'No Archive',
				'has_archive' => false,
			),
		);
	}

	/**
	 * Viewable taxonomies.
	 *
	 * `genre` and `genre-sub` test the longest match of taxonomy names.
	 * `orphan` belongs to no viewable post type (`private_type` is not one).
	 *
	 * @return array
	 */
	public static function taxonomies() {
		return array(
			'category'    => array(
				'label'        => 'カテゴリー',
				'object_types' => array( 'post' ),
			),
			'post_tag'    => array(
				'label'        => 'タグ',
				'object_types' => array( 'post' ),
			),
			'post_format' => array(
				'label'        => 'フォーマット',
				'object_types' => array( 'post' ),
			),
			'topic'       => array(
				'label'        => 'トピック',
				'object_types' => array( 'post' ),
			),
			'page_cat'    => array(
				'label'        => 'ページ分類',
				'object_types' => array( 'page' ),
			),
			'genre'       => array(
				'label'        => 'ジャンル',
				'object_types' => array( 'news' ),
			),
			'genre-sub'   => array(
				'label'        => 'サブジャンル',
				'object_types' => array( 'news' ),
			),
			'area'        => array(
				'label'        => '地域',
				'object_types' => array( 'news', 'post', 'event', 'private_type' ),
			),
			'solo'        => array(
				'label'        => 'Solo',
				'object_types' => array( 'no-archive' ),
			),
			'orphan'      => array(
				'label'        => 'Orphan',
				'object_types' => array( 'private_type' ),
			),
		);
	}

	/**
	 * The existing templates of SPEC 5.4, `slug => title`.
	 *
	 * @return array<string, string>
	 */
	public static function templates() {
		return array(
			'index'               => 'インデックス',
			'archive'             => 'アーカイブ',
			'search'              => '検索結果',
			'404'                 => '404',
			'home'                => 'ブログホーム',
			'category'            => 'カテゴリー',
			'category-news'       => 'お知らせ',
			'single'              => '単一投稿',
			'archive-news'        => 'ニュースアーカイブ',
			'taxonomy-genre'      => 'ジャンル',
			'taxonomy-genre-new'  => 'ジャンル: 新製品',
			'single-news'         => '単一ニュース',
			'taxonomy-area'       => '地域',
			'template-page-blank' => 'ブランク',
		);
	}

	/**
	 * The existing templates of SPEC 5.4 with their properties: `home` and
	 * `single` customized, `category-news` and `taxonomy-genre` created by
	 * the user, and a custom template of the theme.
	 *
	 * @param string[] $without Slugs to leave out.
	 * @return array<string, array>
	 */
	public static function template_records( array $without = array() ) {
		$customized = array( 'home', 'single' );
		$user       = array( 'category-news', 'taxonomy-genre' );

		$records = array();
		foreach ( self::templates() as $slug => $title ) {
			if ( in_array( $slug, $without, true ) ) {
				continue;
			}
			$is_user          = in_array( $slug, $user, true );
			$records[ $slug ] = array(
				'title'          => $title,
				'id'             => 'fixture//' . $slug,
				'is_custom'      => 'template-page-blank' === $slug,
				'source'         => in_array( $slug, $customized, true ) || $is_user ? 'custom' : 'theme',
				'origin'         => '',
				'has_theme_file' => ! $is_user,
			);
		}
		return $records;
	}

	/**
	 * Titles of the default template types, as get_default_block_template_types().
	 *
	 * @return array<string, string>
	 */
	public static function default_titles() {
		return array(
			'index'          => 'Index',
			'home'           => 'Blog Home',
			'front-page'     => 'Front Page',
			'singular'       => 'Single Entries',
			'single'         => 'Single Posts',
			'page'           => 'Pages',
			'archive'        => 'All Archives',
			'author'         => 'Author Archives',
			'category'       => 'Category Archives',
			'taxonomy'       => 'Taxonomy',
			'date'           => 'Date Archives',
			'tag'            => 'Tag Archives',
			'attachment'     => 'Attachment Pages',
			'search'         => 'Search Results',
			'privacy-policy' => 'Privacy Policy',
			'404'            => 'Page: 404',
		);
	}

	/**
	 * Returns fallback chains as get_template_hierarchy() of WordPress 7.2
	 * builds them for the fixture site (checked on WordPress 7.2, SPEC 5.5).
	 *
	 * Like core, it takes the first post type or taxonomy whose name starts
	 * the slug, not the longest.
	 *
	 * @return callable
	 */
	public static function core_hierarchy() {
		$post_types = array_keys( self::post_types() );
		$taxonomies = array_keys( self::taxonomies() );

		return static function ( $slug, $is_custom ) use ( $post_types, $taxonomies ) {
			if ( $is_custom ) {
				return array( 'page', 'singular', 'index' );
			}

			switch ( $slug ) {
				case 'index':
					return array( 'index' );
				case 'front-page':
					return array( 'front-page', 'home', 'index' );
				case 'single':
				case 'page':
					return array( $slug, 'singular', 'index' );
				case 'attachment':
					return array( 'attachment', 'single', 'singular', 'index' );
				case 'taxonomy':
				case 'category':
				case 'tag':
				case 'author':
				case 'date':
					return array( $slug, 'archive', 'index' );
			}

			if ( preg_match( '/^(category|tag|author)-/', $slug, $matches ) ) {
				return array( $slug, $matches[1], 'archive', 'index' );
			}
			if ( 0 === strpos( $slug, 'page-' ) ) {
				return array( $slug, 'page', 'singular', 'index' );
			}
			if ( 0 === strpos( $slug, 'archive-' ) ) {
				return array( $slug, 'archive', 'index' );
			}
			if ( 0 === strpos( $slug, 'single-' ) ) {
				foreach ( $post_types as $post_type ) {
					if ( 0 === strpos( substr( $slug, 7 ), $post_type . '-' ) ) {
						return array( $slug, 'single-' . $post_type, 'single', 'singular', 'index' );
					}
				}
				return array( $slug, 'single', 'singular', 'index' );
			}
			if ( 0 === strpos( $slug, 'taxonomy-' ) ) {
				foreach ( $taxonomies as $taxonomy ) {
					if ( 0 === strpos( substr( $slug, 9 ), $taxonomy . '-' ) ) {
						return array( $slug, 'taxonomy-' . $taxonomy, 'taxonomy', 'archive', 'index' );
					}
				}
				return array( $slug, 'taxonomy', 'archive', 'index' );
			}

			return array( $slug, 'index' );
		};
	}

	/**
	 * Builds the context of the template hierarchy screen: templates with
	 * their properties, the chains of core and the default titles.
	 *
	 * @param array|null $templates Existing templates, defaults to {@see self::template_records()}.
	 * @return NTMHL_Site_Context
	 */
	public static function tree_context( $templates = null ) {
		return new NTMHL_Site_Context(
			self::post_types(),
			self::taxonomies(),
			null === $templates ? self::template_records() : $templates,
			self::core_hierarchy(),
			self::default_titles()
		);
	}

	/**
	 * Builds a context.
	 *
	 * @param array|null $templates Existing templates, defaults to SPEC 5.4.
	 * @param array      $chains    Fallback chains by slug; others get `[ slug, 'index' ]`.
	 * @return NTMHL_Site_Context
	 */
	public static function context( $templates = null, array $chains = array() ) {
		return new NTMHL_Site_Context(
			self::post_types(),
			self::taxonomies(),
			null === $templates ? self::templates() : $templates,
			static function ( $slug, $is_custom ) use ( $chains ) {
				if ( $is_custom ) {
					return array( 'page', 'singular', 'index' );
				}
				return isset( $chains[ $slug ] ) ? $chains[ $slug ] : array( $slug, 'index' );
			}
		);
	}
}
