<?php
/**
 * Tests of NTMHL_Template_Trace (SPEC F7, 7.8).
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Unit;

use NTMHL_Template_Trace;
use Yoast\WPTestUtils\BrainMonkey\TestCase;

/**
 * Covers the record of the template loader, the template parts and the
 * patterns, and how they are arranged for the admin bar.
 */
final class TemplateTraceTest extends TestCase {

	const CANVAS = '/srv/www/wp-includes/template-canvas.php';

	const CONTENT = '/srv/www/wp-content';

	const THEME = '/srv/www/wp-content/themes/twentytwentyfive';

	/**
	 * Returns an empty record.
	 *
	 * @return NTMHL_Template_Trace
	 */
	private function trace() {
		return new NTMHL_Template_Trace( self::CANVAS, self::CONTENT );
	}

	/**
	 * Records the template loader: each query is `array( type, candidates,
	 * result )`, then `template_include` with the result of the last one,
	 * unless given.
	 *
	 * @param array[]     $queries Queries, in order.
	 * @param string|null $include Template included.
	 * @return NTMHL_Template_Trace
	 */
	private function load( array $queries, $include = null ) {
		$trace  = $this->trace();
		$result = '';
		foreach ( $queries as $query ) {
			list( $type, $candidates, $result ) = $query;
			$trace->record_query( $result, $type, $candidates );
		}
		$trace->record_include( null === $include ? $result : $include );

		return $trace;
	}

	/**
	 * Returns the chain as `slug ✓|✗ [used]` strings, for readable asserts.
	 *
	 * @param array[] $chain Chain.
	 * @return string[]
	 */
	private function labels( array $chain ) {
		return array_map(
			static function ( $item ) {
				return $item['slug'] . ( $item['exists'] ? ' ✓' : ' ✗' ) . ( $item['used'] ? ' used' : '' );
			},
			$chain
		);
	}

	/**
	 * The chain goes across the template types the loader tried, up to the
	 * block template it used: `single` → `singular` → `index`.
	 */
	public function test_chain_across_types() {
		$trace = $this->load(
			array(
				array( 'single', array( 'single-post-hello.php', 'single-post.php', 'single.php' ), '' ),
				array( 'singular', array( 'singular.php' ), '' ),
				array( 'index', array( 'index.php' ), self::CANVAS ),
			)
		);

		$this->assertSame(
			array(
				'kind'     => 'block',
				'id'       => 'twentytwentyfive//index',
				'slug'     => 'index',
				'path'     => '',
				'replaced' => false,
			),
			$trace->template( 'twentytwentyfive//index' )
		);
		$this->assertSame( array( 'single-post-hello', 'single-post', 'single', 'singular', 'index' ), $trace->candidates() );
		$this->assertSame(
			array( 'single-post-hello ✗', 'single-post ✗', 'single ✗', 'singular ✗', 'index ✓ used' ),
			$this->labels( $trace->chain( 'twentytwentyfive//index', array( 'index', 'page' ) ) )
		);
	}

	/**
	 * Candidates after the template used are not shown, even if they exist.
	 */
	public function test_chain_stops_at_the_template_used() {
		$trace = $this->load(
			array(
				array( 'single', array( 'single-post-hello.php', 'single-post.php', 'single.php' ), self::CANVAS ),
			)
		);

		$this->assertSame(
			array( 'single-post-hello ✗', 'single-post ✓ used' ),
			$this->labels( $trace->chain( 'twentytwentyfive//single-post', array( 'single-post', 'single', 'index' ) ) )
		);
	}

	/**
	 * A candidate of several types is listed once: `index` of the home page,
	 * and `archive` of a post type archive, which the loader tries twice.
	 */
	public function test_chain_lists_each_candidate_once() {
		$home = $this->load(
			array(
				array( 'frontpage', array( 'front-page.php' ), '' ),
				array( 'home', array( 'home.php', 'index.php' ), self::CANVAS ),
			)
		);

		$this->assertSame(
			array( 'front-page ✗', 'home ✗', 'index ✓ used' ),
			$this->labels( $home->chain( 'twentytwentyfive//index', array( 'index' ) ) )
		);

		$archive = $this->load(
			array(
				array( 'archive', array( 'archive-news.php', 'archive.php' ), '' ),
				array( 'archive', array( 'archive-news.php', 'archive.php' ), '' ),
				array( 'index', array( 'index.php' ), self::CANVAS ),
			)
		);

		$this->assertSame( array( 'archive-news', 'archive', 'index' ), $archive->candidates() );
		$this->assertSame(
			array( 'archive-news ✗', 'archive ✗', 'index ✓ used' ),
			$this->labels( $archive->chain( 'twentytwentyfive//index', array( 'index' ) ) )
		);
	}

	/**
	 * A custom template assigned to a page comes first; when it no longer
	 * exists, the page falls back to the other candidates.
	 */
	public function test_custom_template() {
		$queries = array(
			array( 'page', array( 'page-no-title', 'page-about.php', 'page-2.php', 'page.php' ), self::CANVAS ),
		);

		$this->assertSame(
			array( 'page-no-title ✓ used' ),
			$this->labels( $this->load( $queries )->chain( 'twentytwentyfive//page-no-title', array( 'page-no-title', 'page' ) ) )
		);
		$this->assertSame(
			array( 'page-no-title ✗', 'page-about ✗', 'page-2 ✗', 'page ✓ used' ),
			$this->labels( $this->load( $queries )->chain( 'twentytwentyfive//page', array( 'page' ) ) )
		);
	}

	/**
	 * A PHP file of the theme: shown relative to `wp-content`, with the slug
	 * of its candidate.
	 */
	public function test_php_template() {
		$trace = $this->load(
			array(
				array( 'single', array( 'single-post-hello.php', 'single-post.php', 'single.php' ), self::CONTENT . '/themes/unitone/single.php' ),
			)
		);

		$this->assertSame(
			array(
				'kind'     => 'php',
				'id'       => '',
				'slug'     => 'single',
				'path'     => 'themes/unitone/single.php',
				'replaced' => false,
			),
			$trace->template()
		);
		$this->assertSame(
			array( 'single-post-hello ✗', 'single-post ✗', 'single ✓ used' ),
			$this->labels( $trace->chain() )
		);
	}

	/**
	 * A template replaced with `template_include`: the file is shown, and no
	 * candidate of the hierarchy is marked as used.
	 */
	public function test_template_replaced_by_template_include() {
		$queries = array(
			array( 'single', array( 'single-product-mug.php', 'single-product.php', 'single.php' ), self::CANVAS ),
		);
		$trace   = $this->load( $queries, self::CONTENT . '/plugins/shop/templates/single-product.php' );

		$this->assertSame(
			array(
				'kind'     => 'php',
				'id'       => '',
				'slug'     => '',
				'path'     => 'plugins/shop/templates/single-product.php',
				'replaced' => true,
			),
			$trace->template( 'twentytwentyfive//single' )
		);
		$this->assertSame(
			array( 'single-product-mug ✗', 'single-product ✗', 'single ✓' ),
			$this->labels( $trace->chain( 'twentytwentyfive//single', array( 'single' ) ) )
		);

		// Outside `wp-content`: the file name only, never the absolute path.
		$outside = $this->load( $queries, '/opt/templates/product.php' );
		$this->assertSame( 'product.php', $outside->template()['path'] );
	}

	/**
	 * Only the template loader counts: queries after `template_include` and
	 * a second `template_include` are ignored, and the callbacks return what
	 * they are given.
	 */
	public function test_records_the_template_loader_only() {
		$trace = $this->trace();

		$this->assertSame( '', $trace->record_query( '', 'page', array( 'page-about.php', 'page.php' ) ) );
		$this->assertSame( self::CANVAS, $trace->record_query( self::CANVAS, 'singular', array( 'singular.php' ) ) );
		$this->assertSame( self::CANVAS, $trace->record_include( self::CANVAS ) );

		$this->assertSame( self::CONTENT . '/themes/x/index.php', $trace->record_query( self::CONTENT . '/themes/x/index.php', 'index', array( 'index.php' ) ) );
		$trace->record_include( self::CONTENT . '/themes/x/index.php' );

		$this->assertSame( array( 'page-about', 'page', 'singular' ), $trace->candidates() );
		$this->assertSame( 'block', $trace->template( 'twentytwentyfive//singular' )['kind'] );
		$this->assertSame(
			array( 'page-about ✗', 'page ✗', 'singular ✓ used' ),
			$this->labels( $trace->chain( 'twentytwentyfive//singular' ) )
		);
	}

	/**
	 * Without the template loader, there is nothing to show.
	 */
	public function test_nothing_recorded() {
		$trace = $this->trace();

		$this->assertNull( $trace->template() );
		$this->assertSame( array(), $trace->chain() );
		$this->assertSame( array(), $trace->candidates() );
		$this->assertSame( array(), $trace->parts() );
		$this->assertSame( array(), $trace->patterns() );

		$trace->record_include( '' );
		$this->assertNull( $trace->template() );
	}

	/**
	 * Template parts: in the order they were loaded, nested ones included,
	 * each once, with where they come from.
	 */
	public function test_parts() {
		$trace = $this->trace();

		$trace->record_part_file(
			'twentytwentyfive//header',
			array(
				'slug'    => 'header',
				'area'    => 'header',
				'tagName' => 'header',
			)
		);
		// Nested in the header.
		$trace->record_part_post( 'twentytwentyfive//navigation', array( 'slug' => 'navigation' ) );
		// The same part again.
		$trace->record_part_file( 'twentytwentyfive//header', array( 'slug' => 'header' ) );
		$trace->record_part_none( 'twentytwentyfive//sidebar', array( 'slug' => 'sidebar' ) );
		$trace->record_part_post( 'twentytwentyfive//footer', array( 'area' => array( 'footer' ) ) );
		// Ignored: no id.
		$trace->record_part_post( '', array( 'slug' => 'empty' ) );
		$trace->record_part_file( null, array() );

		$this->assertSame(
			array(
				array(
					'id'     => 'twentytwentyfive//header',
					'slug'   => 'header',
					'theme'  => 'twentytwentyfive',
					'source' => 'theme',
					'area'   => 'header',
				),
				array(
					'id'     => 'twentytwentyfive//navigation',
					'slug'   => 'navigation',
					'theme'  => 'twentytwentyfive',
					'source' => 'database',
					'area'   => '',
				),
				array(
					'id'     => 'twentytwentyfive//sidebar',
					'slug'   => 'sidebar',
					'theme'  => 'twentytwentyfive',
					'source' => 'missing',
					'area'   => '',
				),
				array(
					'id'     => 'twentytwentyfive//footer',
					'slug'   => 'footer',
					'theme'  => 'twentytwentyfive',
					'source' => 'database',
					'area'   => '',
				),
			),
			$trace->parts()
		);
	}

	/**
	 * Patterns: the slugs of `core/pattern` blocks, each once, in order.
	 */
	public function test_patterns() {
		$trace  = $this->trace();
		$blocks = array(
			array(
				'blockName' => 'core/pattern',
				'attrs'     => array( 'slug' => 'twentytwentyfive/hidden-sidebar' ),
			),
			array(
				'blockName' => 'core/paragraph',
				'attrs'     => array( 'slug' => 'not-a-pattern' ),
			),
			array(
				'blockName' => 'core/pattern',
				'attrs'     => array( 'slug' => 'twentytwentyfive/post-meta' ),
			),
			array(
				'blockName' => 'core/pattern',
				'attrs'     => array( 'slug' => 'twentytwentyfive/hidden-sidebar' ),
			),
			array(
				'blockName' => 'core/pattern',
				'attrs'     => array(),
			),
			array(
				'blockName' => 'core/pattern',
				'attrs'     => array( 'slug' => array( 'x' ) ),
			),
			array(
				'blockName' => null,
				'attrs'     => array(),
			),
		);

		foreach ( $blocks as $block ) {
			$this->assertSame( $block, $trace->record_block( $block ) );
		}

		$this->assertSame( array( 'twentytwentyfive/hidden-sidebar', 'twentytwentyfive/post-meta' ), $trace->patterns() );
	}

	/**
	 * Paths of pattern files are shown relative to the theme they belong to,
	 * child theme first, and never as absolute paths.
	 *
	 * @dataProvider data_relative_paths
	 *
	 * @param string $path     Path of the file.
	 * @param string $expected Path shown.
	 */
	public function test_relative_path( $path, $expected ) {
		$bases = array( self::CONTENT . '/themes/tt5-child', self::THEME . '/' );

		$this->assertSame( $expected, NTMHL_Template_Trace::relative_path( $path, $bases ) );
	}

	/**
	 * Paths and how they are shown.
	 *
	 * @return array
	 */
	public static function data_relative_paths() {
		return array(
			'child theme'            => array( self::CONTENT . '/themes/tt5-child/patterns/hero.php', 'patterns/hero.php' ),
			'parent theme'           => array( self::THEME . '/patterns/post-meta.php', 'patterns/post-meta.php' ),
			'double separators'      => array( self::THEME . '//patterns//footer.php', 'patterns/footer.php' ),
			'backslashes'            => array( str_replace( '/', '\\', self::THEME . '/patterns/header.php' ), 'patterns/header.php' ),
			'same prefix, not under' => array( self::THEME . '-extra/patterns/x.php', 'x.php' ),
			'plugin'                 => array( self::CONTENT . '/plugins/shop/patterns/cart.php', 'cart.php' ),
		);
	}

	/**
	 * Every template type of the template loader is recorded.
	 */
	public function test_query_types() {
		$this->assertCount( 17, NTMHL_Template_Trace::QUERY_TYPES );
		$this->assertContains( 'frontpage', NTMHL_Template_Trace::QUERY_TYPES );
		$this->assertContains( 'privacypolicy', NTMHL_Template_Trace::QUERY_TYPES );
		$this->assertContains( 'index', NTMHL_Template_Trace::QUERY_TYPES );
	}
}
