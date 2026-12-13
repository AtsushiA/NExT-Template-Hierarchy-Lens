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
