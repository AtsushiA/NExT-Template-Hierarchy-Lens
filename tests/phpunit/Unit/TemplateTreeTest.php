<?php
/**
 * Tests of NTMHL_Template_Tree (SPEC F6, 5.5, 5.6).
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Unit;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use NextTemplateHierarchyLens\Tests\Unit\Fixtures\Site_Fixture;
use NTMHL_Site_Context;
use NTMHL_Template_Tree;
use Yoast\WPTestUtils\BrainMonkey\TestCase;

/**
 * Covers the candidates, the logical tree and the fallback tree of the
 * template hierarchy screen, with and without the missing templates.
 */
final class TemplateTreeTest extends TestCase {

	/**
	 * Makes the translation functions return their text.
	 */
	protected function set_up() {
		parent::set_up();
		Functions\stubTranslationFunctions();
	}

	/**
	 * Builds the tree of the fixture site.
	 *
	 * @param array|null $templates Existing templates, defaults to SPEC 5.4.
	 * @return NTMHL_Template_Tree
	 */
	private function tree( $templates = null ) {
		return new NTMHL_Template_Tree( Site_Fixture::tree_context( $templates ) );
	}

	/**
	 * Returns the rows of the logical tree, keyed by slug.
	 *
	 * @param array $groups Groups of the logical tree.
	 * @return array<string, array>
	 */
	private function logical_rows( array $groups ) {
		$rows = array();
		foreach ( $groups as $group ) {
			foreach ( $group['rows'] as $row ) {
				$this->assertArrayNotHasKey( $row['slug'], $rows, 'listed once' );
				$rows[ $row['slug'] ] = $row;
			}
		}
		return $rows;
	}

	/**
	 * Checks that rows are in depth-first order: each parent comes before
	 * its children, one level up.
	 *
	 * @param array[] $rows Rows in display order.
	 */
	private function assert_depth_first( array $rows ) {
		$depths = array();
		foreach ( $rows as $row ) {
			if ( null === $row['parent'] ) {
				$this->assertSame( 0, $row['depth'], $row['slug'] );
			} else {
				$this->assertArrayHasKey( $row['parent'], $depths, $row['slug'] . ' after its parent' );
				$this->assertSame( $depths[ $row['parent'] ] + 1, $row['depth'], $row['slug'] );
			}
			$depths[ $row['slug'] ] = $row['depth'];
		}
	}

	/**
	 * The candidates are the default types, then the templates of each post
	 * type and taxonomy (SPEC 5.6).
	 */
	public function test_candidates() {
		$this->assertSame(
			array_merge(
				NTMHL_Template_Tree::DEFAULT_TYPES,
				array(
					'archive-news',
					'single-news',
					'archive-event',
					'single-event',
					'archive-my',
					'single-my',
					'archive-my-cpt',
					'single-my-cpt',
					'single-no-archive',
					'taxonomy-topic',
					'taxonomy-page_cat',
					'taxonomy-genre',
					'taxonomy-genre-sub',
					'taxonomy-area',
					'taxonomy-solo',
					'taxonomy-orphan',
				)
			),
			$this->tree()->candidates()
		);
	}

	/**
	 * The `ntmhl_candidate_templates` filter changes the candidates; only
	 * non-empty strings are kept, once each.
	 */
	public function test_candidates_filter() {
		Filters\expectApplied( 'ntmhl_candidate_templates' )
			->once()
			->andReturn( array( 'index', 'theme-type', '', 42, 'index' ) );

		$this->assertSame( array( 'index', 'theme-type' ), $this->tree()->candidates() );
	}

	/**
	 * A filter returning anything but an array keeps the candidates.
	 */
	public function test_candidates_filter_returning_no_array() {
		Filters\expectApplied( 'ntmhl_candidate_templates' )->once()->andReturn( 'index' );

		$this->assertContains( 'single-news', $this->tree()->candidates() );
	}

	/**
	 * The logical tree lists the existing templates and the missing
	 * candidates, placed as SPEC chapter 5 says (F6-3, F6-5).
	 */
	public function test_logical_tree_with_missing_templates() {
		$groups = $this->tree()->logical();
		$rows   = $this->logical_rows( $groups );

		$this->assertSame( 'site', $groups[0]['group']['key'] );
		$this->assertSame( 'index', $groups[0]['rows'][0]['slug'] );
		foreach ( $groups as $group ) {
			$this->assert_depth_first( $group['rows'] );
		}

		// Existing templates, with their status and id.
		$this->assertSame( 'customized', $rows['home']['status'] );
		$this->assertSame( 'user', $rows['category-news']['status'] );
		$this->assertSame( 'theme', $rows['index']['status'] );
		$this->assertSame( 'fixture//home', $rows['home']['id'] );
		$this->assertTrue( $rows['template-page-blank']['is_custom'] );
		$this->assertSame( 'custom', $rows['template-page-blank']['group']['key'] );

		// The taxonomy of news, under the archive of news.
		$this->assertSame( 'archive-news', $rows['taxonomy-genre']['parent'] );
		$this->assertSame( 1, $rows['taxonomy-genre']['depth'] );
		$this->assertSame( 2, $rows['taxonomy-genre-new']['depth'] );

		// Missing templates: no status nor id, a title of their type.
		$this->assertFalse( $rows['front-page']['exists'] );
		$this->assertNull( $rows['front-page']['status'] );
		$this->assertNull( $rows['front-page']['id'] );
		$this->assertSame( 'Front Page', $rows['front-page']['title'] );
		$this->assertSame( 'home', $rows['front-page']['fallback']['next'] );
		$this->assertSame( 'Archive: イベント', $rows['archive-event']['title'] );
		$this->assertSame( 'Single item: イベント', $rows['single-event']['title'] );
		$this->assertSame( 'Solo', $rows['taxonomy-solo']['title'] );
		$this->assertSame( 'pt:event', $rows['single-event']['group']['key'] );

		// Every existing template and every candidate is listed.
		foreach ( array_keys( Site_Fixture::templates() ) as $slug ) {
			$this->assertTrue( $rows[ $slug ]['exists'], $slug );
		}
		foreach ( $this->tree()->candidates() as $slug ) {
			$this->assertArrayHasKey( $slug, $rows );
		}
	}

	/**
	 * Missing ancestors of existing templates become rows, even when they are
	 * not candidates (`single-post` of `single-post-hello`).
	 */
	public function test_logical_tree_adds_missing_ancestors() {
		$templates                      = Site_Fixture::template_records();
		$templates['single-post-hello'] = 'Hello';

		$rows = $this->logical_rows( $this->tree( $templates )->logical() );

		$this->assertFalse( $rows['single-post']['exists'] );
		$this->assertSame( 'Single item: 投稿', $rows['single-post']['title'] );
		$this->assertSame( 'single-post', $rows['single-post-hello']['parent'] );
		$this->assertSame( 2, $rows['single-post-hello']['depth'] );
	}

	/**
	 * Without the missing templates, each template sits under its nearest
	 * existing ancestor (F6-4).
	 */
	public function test_logical_tree_without_missing_templates() {
		$tree = $this->tree( Site_Fixture::template_records( array( 'archive-news' ) ) );

		$with = $this->logical_rows( $tree->logical() );
		$this->assertFalse( $with['archive-news']['exists'] );
		$this->assertSame( 'archive-news', $with['taxonomy-genre']['parent'] );
		$this->assertSame( 1, $with['taxonomy-genre']['depth'] );

		$groups  = $tree->logical( false );
		$without = $this->logical_rows( $groups );
		$this->assertArrayNotHasKey( 'archive-news', $without );
		$this->assertArrayNotHasKey( 'front-page', $without );
		$this->assertNull( $without['taxonomy-genre']['parent'] );
		$this->assertSame( 0, $without['taxonomy-genre']['depth'] );
		$this->assertSame( 'taxonomy-genre', $without['taxonomy-genre-new']['parent'] );
		$this->assertSame( 1, $without['taxonomy-genre-new']['depth'] );
		foreach ( $without as $slug => $row ) {
			$this->assertTrue( $row['exists'], $slug );
		}

		$news = array_values(
			array_filter(
				$groups,
				static function ( $group ) {
					return 'pt:news' === $group['group']['key'];
				}
			)
		)[0];
		$this->assertSame( array( 'taxonomy-genre', 'taxonomy-genre-new', 'single-news' ), array_column( $news['rows'], 'slug' ) );
		foreach ( $groups as $group ) {
			$this->assert_depth_first( $group['rows'] );
		}
	}

	/**
	 * The fallback tree follows the chains of core from `index`, with the
	 * default types first among siblings (SPEC 5.5).
	 */
	public function test_fallback_tree_with_missing_templates() {
		$rows = $this->tree()->fallback();
		$this->assert_depth_first( $rows );

		$by_slug = array_column( $rows, null, 'slug' );
		$this->assertSame( 'index', $rows[0]['slug'] );
		$this->assertCount( count( $by_slug ), $rows, 'listed once' );

		$expected = array(
			// slug => parent.
			'home'                => 'index',
			'front-page'          => 'home',
			'singular'            => 'index',
			'single'              => 'singular',
			'attachment'          => 'single',
			'single-news'         => 'single',
			'page'                => 'singular',
			'template-page-blank' => 'page',
			'archive'             => 'index',
			'category'            => 'archive',
			'category-news'       => 'category',
			'taxonomy'            => 'archive',
			'taxonomy-genre'      => 'taxonomy',
			'taxonomy-genre-new'  => 'taxonomy-genre',
			'archive-news'        => 'archive',
		);
		foreach ( $expected as $slug => $parent ) {
			$this->assertSame( $parent, $by_slug[ $slug ]['parent'], $slug );
		}
		$this->assertSame( 3, $by_slug['taxonomy-genre']['depth'] );
		$this->assertTrue( $by_slug['template-page-blank']['is_custom'] );

		$children = static function ( $parent ) use ( $rows ) {
			return array_column(
				array_filter(
					$rows,
					static function ( $row ) use ( $parent ) {
						return $parent === $row['parent'];
					}
				),
				'slug'
			);
		};
		$this->assertSame( array( 'home', 'singular', 'archive', 'search', 'privacy-policy', '404' ), $children( 'index' ) );
		$this->assertSame(
			array( 'author', 'category', 'taxonomy', 'date', 'tag', 'archive-event', 'archive-my', 'archive-my-cpt', 'archive-news' ),
			$children( 'archive' )
		);
	}

	/**
	 * Without the missing templates, the parent of each template in the
	 * fallback tree is the template used instead of it (F6-4).
	 */
	public function test_fallback_tree_without_missing_templates() {
		$templates = array(
			'index'               => 'Index',
			'archive'             => 'Archive',
			'single'              => 'Single',
			'taxonomy-genre-new'  => 'Genre: new',
			'template-page-blank' => array(
				'title'     => 'Blank',
				'is_custom' => true,
			),
		);

		$rows = $this->tree( $templates )->fallback( false );
		$this->assert_depth_first( $rows );

		// `single` and `archive` in the order of the default types, then the
		// custom template, which falls back to `index` as `page` is missing.
		$this->assertSame( array( 'index', 'single', 'archive', 'taxonomy-genre-new', 'template-page-blank' ), array_column( $rows, 'slug' ) );
		foreach ( $rows as $row ) {
			$this->assertTrue( $row['exists'], $row['slug'] );
			if ( 'index' !== $row['slug'] ) {
				$this->assertSame( $row['fallback']['next'], $row['parent'], $row['slug'] );
			}
		}
	}

	/**
	 * Chains that loop do not lose templates: they are listed at the root.
	 */
	public function test_fallback_tree_with_a_cycle() {
		$context = new NTMHL_Site_Context(
			array(),
			array(),
			array(
				'a' => 'A',
				'b' => 'B',
			),
			static function ( $slug ) {
				return 'a' === $slug ? array( 'a', 'b' ) : array( 'b', 'a' );
			}
		);
		Filters\expectApplied( 'ntmhl_candidate_templates' )->andReturn( array() );

		$rows = ( new NTMHL_Template_Tree( $context ) )->fallback();

		$this->assertEqualsCanonicalizing( array( 'a', 'b' ), array_column( $rows, 'slug' ) );
	}

	/**
	 * The status of the screen goes through the `ntmhl_template_status`
	 * filter, as in the REST API.
	 */
	public function test_status_filter_applies() {
		Filters\expectApplied( 'ntmhl_template_status' )
			->andReturnUsing(
				static function ( $status, $data, $post_type ) {
					return 'index' === $data['slug'] && 'wp_template' === $post_type ? 'plugin' : $status;
				}
			);

		$rows = $this->tree()->fallback( false );

		$this->assertSame( 'plugin', $rows[0]['status'] );
		$this->assertSame( 'index', $rows[0]['slug'] );
	}
}
