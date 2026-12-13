<?php
/**
 * Integration tests of the tree of the template hierarchy screen (SPEC F6,
 * 5.5, 5.6) on WordPress 7.2.
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Integration;

use NTMHL_Site_Context;
use NTMHL_Template_Tree;
use WP_UnitTestCase;

/**
 * Builds the tree of Twenty Twenty-Five with a `news` post type and a
 * `genre` taxonomy of news, from the templates and chains of WordPress.
 */
final class TemplateTreeTest extends WP_UnitTestCase {

	/**
	 * Activates the theme and registers the content types of the fixture.
	 */
	public function set_up() {
		parent::set_up();

		switch_theme( 'twentytwentyfive' );
		register_post_type(
			'news',
			array(
				'public'      => true,
				'has_archive' => true,
				'labels'      => array(
					'name'          => 'News',
					'singular_name' => 'News item',
				),
			)
		);
		register_taxonomy(
			'genre',
			array( 'news' ),
			array(
				'public' => true,
				'label'  => 'Genres',
			)
		);
	}

	/**
	 * Unregisters the content types of the fixture.
	 */
	public function tear_down() {
		unregister_taxonomy( 'genre' );
		unregister_post_type( 'news' );

		parent::tear_down();
	}

	/**
	 * Builds the tree of the current site.
	 *
	 * @return NTMHL_Template_Tree
	 */
	private function tree() {
		return new NTMHL_Template_Tree( NTMHL_Site_Context::from_wordpress() );
	}

	/**
	 * The candidates cover the post types and taxonomies of the site, but
	 * not post formats nor the taxonomies with their own templates (5.6).
	 */
	public function test_candidates_of_the_site() {
		$candidates = $this->tree()->candidates();

		foreach ( array( 'index', '404', 'archive-news', 'single-news', 'taxonomy-genre' ) as $slug ) {
			$this->assertContains( $slug, $candidates );
		}
		foreach ( array( 'taxonomy-category', 'taxonomy-post_tag', 'taxonomy-post_format', 'single-post', 'single-page', 'archive-post' ) as $slug ) {
			$this->assertNotContains( $slug, $candidates );
		}
		$this->assertSame( array_values( array_filter( $candidates, 'is_string' ) ), $candidates );
	}

	/**
	 * Rows of existing templates carry their id and status; missing ones get
	 * the title WordPress gives their type.
	 */
	public function test_rows_of_the_logical_tree() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => 'wp_template',
				'post_name'    => 'single',
				'post_title'   => 'single',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:paragraph --><p>Edited</p><!-- /wp:paragraph -->',
			)
		);
		wp_set_post_terms( $post_id, get_stylesheet(), 'wp_theme' );

		$rows = array();
		foreach ( $this->tree()->logical() as $group ) {
			foreach ( $group['rows'] as $row ) {
				$rows[ $row['slug'] ] = $row;
			}
		}

		$this->assertSame( 'twentytwentyfive//index', $rows['index']['id'] );
		$this->assertSame( 'theme', $rows['index']['status'] );
		$this->assertSame( 'customized', $rows['single']['status'] );

		$this->assertFalse( $rows['archive-news']['exists'] );
		$this->assertSame( 'Archive: News', $rows['archive-news']['title'] );
		$this->assertSame( 'Single item: News item', $rows['single-news']['title'] );
		$this->assertSame( 'archive-news', $rows['taxonomy-genre']['parent'] );

		$types = get_default_block_template_types();
		foreach ( array( 'front-page', 'privacy-policy', 'author' ) as $slug ) {
			if ( ! $rows[ $slug ]['exists'] ) {
				$this->assertSame( $types[ $slug ]['title'], $rows[ $slug ]['title'], $slug );
			}
		}
	}

	/**
	 * The fallback tree follows get_template_hierarchy() (5.5).
	 */
	public function test_fallback_tree_follows_core() {
		$rows = array_column( $this->tree()->fallback(), null, 'slug' );

		$this->assertNull( $rows['index']['parent'] );
		$this->assertSame( 'taxonomy', $rows['taxonomy-genre']['parent'] );
		$this->assertSame( 'archive', $rows['taxonomy']['parent'] );
		$this->assertSame( 'single', $rows['single-news']['parent'] );
		$this->assertSame( 'home', $rows['front-page']['parent'] );

		// A custom template of the theme falls back to `page`.
		$this->assertTrue( $rows['page-no-title']['is_custom'] );
		$this->assertSame( 'page', $rows['page-no-title']['parent'] );
	}
}
