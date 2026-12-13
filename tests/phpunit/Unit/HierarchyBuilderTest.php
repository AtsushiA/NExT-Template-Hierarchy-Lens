<?php
/**
 * Tests of NTMHL_Hierarchy_Builder (SPEC chapter 5, F3, F4).
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Unit;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use NextTemplateHierarchyLens\Tests\Unit\Fixtures\Site_Fixture;
use NTMHL_Hierarchy_Builder;
use Yoast\WPTestUtils\BrainMonkey\TestCase;

/**
 * Covers the placement rules, the order, the related post types and the
 * fallback of templates.
 */
final class HierarchyBuilderTest extends TestCase {

	/**
	 * Makes the translation functions return their text.
	 */
	protected function set_up() {
		parent::set_up();
		Functions\stubTranslationFunctions();
	}

	/**
	 * Builds the node of a template on the fixture site.
	 *
	 * @param string     $slug      Template slug.
	 * @param bool       $is_custom Whether it is a custom template.
	 * @param array|null $templates Existing templates.
	 * @return array
	 */
	private function node( $slug, $is_custom = false, $templates = null ) {
		$builder = new NTMHL_Hierarchy_Builder( Site_Fixture::context( $templates ) );
		return $builder->build(
			array(
				'slug'      => $slug,
				'is_custom' => $is_custom,
			)
		);
	}

	/**
	 * One case per rule of SPEC 5.3: slug, is_custom, group, parent, depth.
	 *
	 * @return array
	 */
	public static function data_placements() {
		return array(
			'#1 custom template'                     => array( 'template-page-blank', true, 'custom', null, 0 ),
			'#2 index'                               => array( 'index', false, 'site', null, 0 ),
			'#2 front-page'                          => array( 'front-page', false, 'site', null, 0 ),
			'#2 404'                                 => array( '404', false, 'site', null, 0 ),
			'#2 attachment'                          => array( 'attachment', false, 'site', null, 0 ),
			'#3 home'                                => array( 'home', false, 'post', null, 0 ),
			'#3 single'                              => array( 'single', false, 'post', null, 0 ),
			'#4 category'                            => array( 'category', false, 'post', 'home', 1 ),
			'#4 tag'                                 => array( 'tag', false, 'post', 'home', 1 ),
			'#4 author'                              => array( 'author', false, 'post', 'home', 1 ),
			'#4 date'                                => array( 'date', false, 'post', 'home', 1 ),
			'#5 category by slug'                    => array( 'category-news', false, 'post', 'category', 2 ),
			'#5 category by id'                      => array( 'category-12', false, 'post', 'category', 2 ),
			'#5 tag'                                 => array( 'tag-foo', false, 'post', 'tag', 2 ),
			'#5 author'                              => array( 'author-admin', false, 'post', 'author', 2 ),
			'#6 single-post'                         => array( 'single-post', false, 'post', 'single', 1 ),
			'#7 single-post-{slug}'                  => array( 'single-post-hello', false, 'post', 'single-post', 2 ),
			'#8 page'                                => array( 'page', false, 'page', null, 0 ),
			'#9 page-{slug}'                         => array( 'page-about', false, 'page', 'page', 1 ),
			'#10 archive-{pt}'                       => array( 'archive-news', false, 'pt:news', null, 0 ),
			'#11 single-{pt}'                        => array( 'single-news', false, 'pt:news', null, 0 ),
			'#12 single-{pt}-{slug}'                 => array( 'single-news-foo', false, 'pt:news', 'single-news', 1 ),
			'#12 longest post type wins'             => array( 'single-my-cpt-foo', false, 'pt:my-cpt', 'single-my-cpt', 1 ),
			'#12 shorter post type still matches'    => array( 'single-my-foo', false, 'pt:my', 'single-my', 1 ),
			'#13 taxonomy of posts only'             => array( 'taxonomy-topic', false, 'post', 'home', 1 ),
			'#13 post_format term'                   => array( 'taxonomy-post_format-post-format-aside', false, 'post', 'taxonomy-post_format', 2 ),
			'#13 taxonomy of pages only'             => array( 'taxonomy-page_cat', false, 'page', null, 0 ),
			'#14 taxonomy of one CPT'                => array( 'taxonomy-genre', false, 'pt:news', 'archive-news', 1 ),
			'#14 longest taxonomy wins'              => array( 'taxonomy-genre-sub', false, 'pt:news', 'archive-news', 1 ),
			'#14 CPT without archive'                => array( 'taxonomy-solo', false, 'pt:no-archive', null, 0 ),
			'#15 shared taxonomy'                    => array( 'taxonomy-area', false, 'shared-tax', null, 0 ),
			'#16 term of a CPT taxonomy'             => array( 'taxonomy-genre-new', false, 'pt:news', 'taxonomy-genre', 2 ),
			'#16 term of a shared taxonomy'          => array( 'taxonomy-area-tokyo', false, 'shared-tax', 'taxonomy-area', 1 ),
			'#16 term of a CPT without archive'      => array( 'taxonomy-solo-x', false, 'pt:no-archive', 'taxonomy-solo', 1 ),
			'#17 archive of unknown post type'       => array( 'archive-foo', false, 'other', null, 0 ),
			'#17 single of unknown post type'        => array( 'single-foo', false, 'other', null, 0 ),
			'#17 unknown taxonomy'                   => array( 'taxonomy-foo', false, 'other', null, 0 ),
			'#17 taxonomy without viewable type'     => array( 'taxonomy-orphan', false, 'other', null, 0 ),
			'#17 slug outside of the hierarchy'      => array( 'embed', false, 'other', null, 0 ),
		);
	}

	/**
	 * Places each case as SPEC 5.3 says.
	 *
	 * @dataProvider data_placements
	 *
	 * @param string      $slug      Template slug.
	 * @param bool        $is_custom Whether it is a custom template.
	 * @param string      $group     Expected group key.
	 * @param string|null $parent    Expected parent slug.
	 * @param int         $depth     Expected depth.
	 */
	public function test_placement( $slug, $is_custom, $group, $parent, $depth ) {
		$node = $this->node( $slug, $is_custom );

		$this->assertSame( $group, $node['group']['key'], 'group' );
		$this->assertSame( $parent, $node['parent'], 'parent' );
		$this->assertSame( $depth, $node['depth'], 'depth' );
		$this->assertCount( $depth, $node['ancestors'], 'ancestors' );
	}

	/**
	 * Lists the ancestors root first, with their existence and title, and
	 * counts the missing ones in the depth (SPEC 5.3, F3-2).
	 */
	public function test_ancestors_include_missing_templates() {
		$templates = Site_Fixture::templates();
		unset( $templates['archive-news'] );

		$node = $this->node( 'taxonomy-genre-new', false, $templates );

		$this->assertSame( 2, $node['depth'] );
		$this->assertSame(
			array(
				array(
					'slug'   => 'archive-news',
					'title'  => '',
					'exists' => false,
				),
				array(
					'slug'   => 'taxonomy-genre',
					'title'  => 'ジャンル',
					'exists' => true,
				),
			),
			$node['ancestors']
		);
	}

	/**
	 * Sorting the sort keys gives the depth-first order of SPEC 5.4,
	 * groups included.
	 */
	public function test_sort_keys_follow_the_example_of_the_spec() {
		$builder = new NTMHL_Hierarchy_Builder( Site_Fixture::context() );
		$keys    = array();
		foreach ( Site_Fixture::templates() as $slug => $title ) {
			$node          = $builder->build(
				array(
					'slug'      => $slug,
					'is_custom' => 'template-page-blank' === $slug,
				)
			);
			$keys[ $slug ] = $node['sort_key'];
		}

		uasort( $keys, 'strcmp' );

		$this->assertSame(
			array(
				'index',
				'archive',
				'search',
				'404',
				'home',
				'category',
				'category-news',
				'single',
				'archive-news',
				'taxonomy-genre',
				'taxonomy-genre-new',
				'single-news',
				'taxonomy-area',
				'template-page-blank',
			),
			// PHP turns the `404` key into an integer.
			array_map( 'strval', array_keys( $keys ) )
		);
	}

	/**
	 * A child sorts right after its parent, before a sibling whose slug
	 * extends the parent's slug (`taxonomy-genre-sub`).
	 */
	public function test_subtree_sorts_before_sibling_with_longer_slug() {
		$builder = new NTMHL_Hierarchy_Builder( Site_Fixture::context() );
		$keys    = array();
		foreach ( array( 'taxonomy-genre-sub', 'taxonomy-genre-a', 'taxonomy-genre' ) as $slug ) {
			$keys[ $slug ] = $builder->build( array( 'slug' => $slug ) )['sort_key'];
		}

		uasort( $keys, 'strcmp' );

		$this->assertSame( array( 'taxonomy-genre', 'taxonomy-genre-a', 'taxonomy-genre-sub' ), array_keys( $keys ) );
	}

	/**
	 * Under the posts home: categories, tags, other taxonomies, authors, dates.
	 */
	public function test_order_of_post_archives() {
		$builder = new NTMHL_Hierarchy_Builder( Site_Fixture::context() );
		$keys    = array();
		foreach ( array( 'date', 'author', 'taxonomy-topic', 'tag', 'category', 'single', 'home' ) as $slug ) {
			$keys[ $slug ] = $builder->build( array( 'slug' => $slug ) )['sort_key'];
		}

		uasort( $keys, 'strcmp' );

		$this->assertSame( array( 'home', 'category', 'tag', 'taxonomy-topic', 'author', 'date', 'single' ), array_keys( $keys ) );
	}

	/**
	 * Groups carry their heading and order; post type groups sort by label.
	 */
	public function test_groups() {
		$builder = new NTMHL_Hierarchy_Builder( Site_Fixture::context() );

		$this->assertSame(
			array(
				'key'   => 'pt:news',
				'label' => 'ニュース (news)',
				'order' => 40,
				'sort'  => '40:ニュース:news',
			),
			$builder->group( 'pt:news' )
		);
		$this->assertSame( '投稿', $builder->group( 'post' )['label'] );
		$this->assertSame( '固定ページ', $builder->group( 'page' )['label'] );
		$this->assertSame( 80, $builder->group( 'shared-tax' )['order'] );
		$this->assertSame( 'other', $builder->group( 'unknown' )['key'] );
		$this->assertLessThan( 0, strcmp( $builder->group( 'pt:event' )['sort'], $builder->group( 'pt:news' )['sort'] ) );
	}

	/**
	 * Lists the viewable post types of a taxonomy: posts first, then by label
	 * (SPEC F3-5, 7.2).
	 */
	public function test_related_post_types_of_a_shared_taxonomy() {
		$node = $this->node( 'taxonomy-area-tokyo' );

		$this->assertSame(
			array(
				array(
					'name'  => 'post',
					'label' => '投稿',
				),
				array(
					'name'  => 'event',
					'label' => 'イベント',
				),
				array(
					'name'  => 'news',
					'label' => 'ニュース',
				),
			),
			$node['related_post_types']
		);
	}

	/**
	 * Only taxonomy templates have related post types; categories and tags
	 * are taxonomies too.
	 */
	public function test_related_post_types_of_other_templates() {
		$this->assertSame( array(), $this->node( 'single-news' )['related_post_types'] );
		$this->assertSame( array(), $this->node( 'author-admin' )['related_post_types'] );
		$this->assertSame( array( 'post' ), array_column( $this->node( 'category-news' )['related_post_types'], 'name' ) );
		$this->assertSame( array( 'post' ), array_column( $this->node( 'tag' )['related_post_types'], 'name' ) );
		$this->assertSame( array( 'news' ), array_column( $this->node( 'taxonomy-genre' )['related_post_types'], 'name' ) );
	}

	/**
	 * The fallback lists the chain after the template and the first existing
	 * template of it (SPEC F4).
	 */
	public function test_fallback() {
		$builder = new NTMHL_Hierarchy_Builder(
			Site_Fixture::context(
				null,
				array(
					'taxonomy-genre-new' => array( 'taxonomy-genre-new', 'taxonomy-genre', 'taxonomy', 'archive', 'index' ),
					'taxonomy-genre'     => array( 'taxonomy-genre', 'taxonomy', 'archive', 'index' ),
				)
			)
		);

		$this->assertSame(
			array(
				'chain' => array(
					array(
						'slug'   => 'taxonomy',
						'exists' => false,
					),
					array(
						'slug'   => 'archive',
						'exists' => true,
					),
					array(
						'slug'   => 'index',
						'exists' => true,
					),
				),
				'next'  => 'archive',
			),
			$builder->fallback( 'taxonomy-genre', false )
		);
		$this->assertSame( 'taxonomy-genre', $builder->fallback( 'taxonomy-genre-new', false )['next'] );
	}

	/**
	 * Custom templates fall back like pages; index has nothing after it.
	 */
	public function test_fallback_of_custom_templates_and_index() {
		$builder = new NTMHL_Hierarchy_Builder( Site_Fixture::context( null, array( 'index' => array( 'index' ) ) ) );

		$custom = $builder->fallback( 'template-page-blank', true );
		$this->assertSame( array( 'page', 'singular', 'index' ), array_column( $custom['chain'], 'slug' ) );
		$this->assertSame( 'index', $custom['next'] );

		$this->assertSame(
			array(
				'chain' => array(),
				'next'  => null,
			),
			$builder->fallback( 'index', false )
		);
	}

	/**
	 * The `ntmhl_taxonomy_post_type` filter moves a shared taxonomy under
	 * the archive of the chosen post type (SPEC 5.3 #15).
	 */
	public function test_taxonomy_post_type_filter() {
		Filters\expectApplied( 'ntmhl_taxonomy_post_type' )
			->with( null, 'area', array( 'post', 'event', 'news' ) )
			->andReturn( 'news' );

		$node = $this->node( 'taxonomy-area' );

		$this->assertSame( 'pt:news', $node['group']['key'] );
		$this->assertSame( 'archive-news', $node['parent'] );
		$this->assertSame( 1, $node['depth'] );
	}

	/**
	 * A post type returned by the filter that is not viewable is ignored.
	 */
	public function test_taxonomy_post_type_filter_ignores_unknown_post_types() {
		Filters\expectApplied( 'ntmhl_taxonomy_post_type' )->andReturn( 'private_type' );

		$this->assertSame( 'shared-tax', $this->node( 'taxonomy-area' )['group']['key'] );
	}

	/**
	 * The `ntmhl_template_node` filter also applies to ancestors, so a new
	 * parent changes the depth of the subtree.
	 */
	public function test_template_node_filter_applies_to_ancestors() {
		Filters\expectApplied( 'ntmhl_template_node' )
			->zeroOrMoreTimes()
			->andReturnUsing(
				static function ( $placement, $slug ) {
					if ( 'archive-news' === $slug ) {
						$placement['parent'] = 'archive';
						$placement['group']  = 'site';
					}
					return $placement;
				}
			);

		$node = $this->node( 'taxonomy-genre-new' );

		$this->assertSame( array( 'archive', 'archive-news', 'taxonomy-genre' ), array_column( $node['ancestors'], 'slug' ) );
		$this->assertSame( 3, $node['depth'] );
	}

	/**
	 * A filter that makes a cycle does not loop forever.
	 */
	public function test_cycles_are_cut() {
		Filters\expectApplied( 'ntmhl_template_node' )
			->zeroOrMoreTimes()
			->andReturnUsing(
				static function ( $placement, $slug ) {
					if ( 'home' === $slug ) {
						$placement['parent'] = 'category';
					}
					return $placement;
				}
			);

		$node = $this->node( 'category-news' );

		$this->assertSame( array( 'home', 'category' ), array_column( $node['ancestors'], 'slug' ) );
	}

	/**
	 * Invalid values returned by the node filter are replaced by defaults.
	 */
	public function test_template_node_filter_is_sanitized() {
		Filters\expectApplied( 'ntmhl_template_node' )
			->zeroOrMoreTimes()
			->andReturn(
				array(
					'group'  => 42,
					'parent' => array( 'x' ),
					'weight' => 'heavy',
				)
			);

		$node = $this->node( 'category-news' );

		$this->assertSame( 'post', $node['group']['key'] );
		$this->assertSame( 'category', $node['parent'] );
	}
}
