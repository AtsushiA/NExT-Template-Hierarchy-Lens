<?php
/**
 * Integration tests of the template in the admin bar of public pages (SPEC
 * F7, 7.8) on WordPress 7.2.
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Integration;

use NTMHL_Admin_Bar;
use NTMHL_Admin_Page;
use WP_Admin_Bar;
use WP_UnitTestCase;

/**
 * Visits public pages of Twenty Twenty-Five, runs the template loader, and
 * reads the nodes added to the admin bar.
 */
final class AdminBarTest extends WP_UnitTestCase {

	/**
	 * Administrator id.
	 *
	 * @var int
	 */
	private static $admin;

	/**
	 * Editor id: no `edit_theme_options`.
	 *
	 * @var int
	 */
	private static $editor;

	/**
	 * Post id.
	 *
	 * @var int
	 */
	private static $post;

	/**
	 * Whether the test added the support of block templates.
	 *
	 * @var bool
	 */
	private $added_support = false;

	/**
	 * Creates the users and the post.
	 *
	 * @param \WP_UnitTest_Factory $factory Factory.
	 */
	public static function wpSetUpBeforeClass( $factory ) {
		self::$admin  = $factory->user->create( array( 'role' => 'administrator' ) );
		self::$editor = $factory->user->create( array( 'role' => 'editor' ) );
		self::$post   = $factory->post->create(
			array(
				'post_title' => 'Hello',
				'post_name'  => 'hello',
			)
		);
	}

	/**
	 * Activates the theme, logs in as administrator and shows the admin bar.
	 */
	public function set_up() {
		parent::set_up();

		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
		switch_theme( 'twentytwentyfive' );
		wp_set_current_user( self::$admin );
		show_admin_bar( true );

		// Added on `setup_theme` for block themes, before the tests switch.
		if ( ! current_theme_supports( 'block-templates' ) ) {
			add_theme_support( 'block-templates' );
			$this->added_support = true;
		}

		// Registered on `init`, before the tests switch the theme.
		_register_theme_block_patterns();
	}

	/**
	 * Stops the record and clears the globals of the template loader.
	 */
	public function tear_down() {
		NTMHL_Admin_Bar::stop();
		if ( $this->added_support ) {
			remove_theme_support( 'block-templates' );
		}
		unset( $GLOBALS['_wp_current_template_id'], $GLOBALS['_wp_current_template_content'], $GLOBALS['show_admin_bar'], $GLOBALS['current_screen'] );

		parent::tear_down();
	}

	/**
	 * Visits a URL as WordPress does for a public page: `template_redirect`,
	 * the template loader, and the template canvas, which renders the block
	 * template before the admin bar.
	 *
	 * @param string $url URL.
	 * @return string The template included.
	 */
	private function visit( $url ) {
		unset( $GLOBALS['_wp_current_template_id'], $GLOBALS['_wp_current_template_content'] );
		$this->go_to( $url );
		NTMHL_Admin_Bar::maybe_trace();

		// The loop of wp-includes/template-loader.php.
		$tag_templates = array(
			'is_embed'             => 'get_embed_template',
			'is_404'               => 'get_404_template',
			'is_search'            => 'get_search_template',
			'is_front_page'        => 'get_front_page_template',
			'is_home'              => 'get_home_template',
			'is_privacy_policy'    => 'get_privacy_policy_template',
			'is_post_type_archive' => 'get_post_type_archive_template',
			'is_tax'               => 'get_taxonomy_template',
			'is_attachment'        => 'get_attachment_template',
			'is_single'            => 'get_single_template',
			'is_page'              => 'get_page_template',
			'is_singular'          => 'get_singular_template',
			'is_category'          => 'get_category_template',
			'is_tag'               => 'get_tag_template',
			'is_author'            => 'get_author_template',
			'is_date'              => 'get_date_template',
			'is_archive'           => 'get_archive_template',
		);
		$template      = false;
		foreach ( $tag_templates as $tag => $getter ) {
			if ( call_user_func( $tag ) ) {
				$template = call_user_func( $getter );
			}
			if ( $template ) {
				break;
			}
		}
		if ( ! $template ) {
			$template = get_index_template();
		}
		$template = apply_filters( 'template_include', $template );

		if ( ABSPATH . WPINC . '/template-canvas.php' === $template ) {
			get_the_block_template_html();
		}

		return $template;
	}

	/**
	 * Returns the admin bar with the nodes of the plugin.
	 *
	 * @return WP_Admin_Bar
	 */
	private function bar() {
		$bar = new WP_Admin_Bar();
		NTMHL_Admin_Bar::add_nodes( $bar );

		return $bar;
	}

	/**
	 * Returns the titles of the items of a section, in order.
	 *
	 * @param WP_Admin_Bar $bar     Admin bar.
	 * @param string       $section Section key.
	 * @return string[]
	 */
	private function titles( WP_Admin_Bar $bar, $section ) {
		$titles = array();
		foreach ( $bar->get_nodes() as $node ) {
			if ( NTMHL_Admin_Bar::NODE . '-' . $section === $node->parent ) {
				$titles[ $node->id ] = $node->title;
			}
		}

		return $titles;
	}

	/**
	 * Creates a template in the database for the active theme.
	 *
	 * @param string $slug  Slug.
	 * @param string $title Title.
	 * @return int Post id.
	 */
	private function create_template( $slug, $title ) {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => 'wp_template',
				'post_name'    => $slug,
				'post_title'   => $title,
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:template-part {"slug":"header"} /--><!-- wp:paragraph --><p>Custom</p><!-- /wp:paragraph -->',
			)
		);
		wp_set_post_terms( $post_id, get_stylesheet(), 'wp_theme' );

		return $post_id;
	}

	/**
	 * A block template of the theme: the node, the order of use across the
	 * candidates, the template parts and the patterns (F7-2, F7-3).
	 */
	public function test_block_template_of_the_theme() {
		$this->assertSame( ABSPATH . WPINC . '/template-canvas.php', $this->visit( get_permalink( self::$post ) ) );

		$bar  = $this->bar();
		$node = $bar->get_node( NTMHL_Admin_Bar::NODE );

		$this->assertNotNull( $node );
		$this->assertSame( 'Template: Single Posts', $node->title );
		$this->assertSame( NTMHL_Admin_Bar::ICON, $node->icon );
		$this->assertSame( NTMHL_Admin_Page::edit_url( 'twentytwentyfive//single' ), $node->href );

		// Template: name, source, theme.
		$template = $this->titles( $bar, 'template' );
		$this->assertSame( 'Template', array_shift( $template ) );
		$this->assertStringContainsString( '<span class="ntmhl-admin-bar__title">Single Posts</span> <code class="ntmhl-admin-bar__code">single</code>', $template['ntmhl-current-template-template-name'] );
		$this->assertSame( 'Source: theme file <code class="ntmhl-admin-bar__code">templates/single.html</code>', $template['ntmhl-current-template-template-source'] );
		$this->assertSame( 'Theme: Twenty Twenty-Five', $template['ntmhl-current-template-template-theme'] );

		// Order of use: up to `single`, linked, then nothing.
		$chain = $this->titles( $bar, 'chain' );
		$this->assertSame( 'Order of use', array_shift( $chain ) );
		$this->assertCount( 3, $chain );
		$this->assertStringContainsString( '✗</span><span class="screen-reader-text">Not created:</span> <code class="ntmhl-admin-bar__code">single-post-hello</code>', $chain['ntmhl-current-template-chain-0'] );
		$this->assertStringContainsString( '<code class="ntmhl-admin-bar__code">single-post</code>', $chain['ntmhl-current-template-chain-1'] );
		$this->assertStringContainsString( '✓</span><span class="screen-reader-text">Exists:</span> <code class="ntmhl-admin-bar__code">single</code> <span class="ntmhl-admin-bar__label is-used">In use</span>', $chain['ntmhl-current-template-chain-2'] );
		$this->assertFalse( $bar->get_node( 'ntmhl-current-template-chain-0' )->href );
		$this->assertSame( NTMHL_Admin_Page::edit_url( 'twentytwentyfive//single' ), $bar->get_node( 'ntmhl-current-template-chain-2' )->href );

		// Template parts, in order, with their area.
		$parts = $this->titles( $bar, 'parts' );
		$this->assertSame( 'Template parts (2)', array_shift( $parts ) );
		$this->assertSame(
			array(
				'<span class="ntmhl-admin-bar__title">Header</span> <code class="ntmhl-admin-bar__code">header</code> (Header)',
				'<span class="ntmhl-admin-bar__title">Footer</span> <code class="ntmhl-admin-bar__code">footer</code> (Footer)',
			),
			array_values( $parts )
		);
		$this->assertSame( NTMHL_Admin_Page::edit_url( 'twentytwentyfive//header', 'wp_template_part' ), $bar->get_node( 'ntmhl-current-template-parts-0' )->href );

		// Patterns, with the file of the theme.
		$patterns = $this->titles( $bar, 'patterns' );
		$heading  = array_shift( $patterns );
		$this->assertMatchesRegularExpression( '/^Patterns \(\d+\)$/', $heading );
		$this->assertStringContainsString( '<code class="ntmhl-admin-bar__code">twentytwentyfive/header</code><span class="ntmhl-admin-bar__path"><code class="ntmhl-admin-bar__code">patterns/header.php</code></span>', reset( $patterns ) );
		$this->assertStringContainsString( 'twentytwentyfive/post-navigation', implode( '', $patterns ) );
		$this->assertStringContainsString( 'twentytwentyfive/footer', end( $patterns ) );

		// Link to the row of the template hierarchy screen.
		$this->assertSame( NTMHL_Admin_Page::row_url( 'single' ), $bar->get_node( 'ntmhl-current-template-screen-link' )->href );
		$this->assertStringEndsWith( 'themes.php?page=ntmhl-hierarchy&mode=fallback#ntmhl-template-single', NTMHL_Admin_Page::row_url( 'single' ) );
	}

	/**
	 * The status comes from the template WordPress used
	 * (`$_wp_current_template_id`): an edited theme template.
	 */
	public function test_customized_template() {
		$this->create_template( 'single', 'Single Posts' );
		$this->visit( get_permalink( self::$post ) );

		$bar = $this->bar();

		$this->assertSame( 'twentytwentyfive//single', $GLOBALS['_wp_current_template_id'] );
		$this->assertSame( 'Template: Single Posts (Customized)', $bar->get_node( NTMHL_Admin_Bar::NODE )->title );
		$this->assertStringContainsString( '<span class="ntmhl-admin-bar__label is-customized">Customized</span>', $bar->get_node( 'ntmhl-current-template-template-name' )->title );
		$this->assertSame( 'Source: database', $bar->get_node( 'ntmhl-current-template-template-source' )->title );

		// The status filter applies, as on the template hierarchy screen.
		add_filter(
			'ntmhl_template_status',
			static function ( $status, $data ) {
				return 'single' === $data['slug'] ? 'theme' : $status;
			},
			10,
			2
		);
		$this->assertSame( 'Template: Single Posts', $this->bar()->get_node( NTMHL_Admin_Bar::NODE )->title );
	}

	/**
	 * A template created by the user, with a title that needs escaping.
	 */
	public function test_user_template_is_escaped() {
		$this->create_template( 'single-post-hello', '<b>Hello</b> & more' );
		$this->visit( get_permalink( self::$post ) );

		$bar = $this->bar();

		$this->assertSame( 'Template: &lt;b&gt;Hello&lt;/b&gt; &amp; more (Created by user)', $bar->get_node( NTMHL_Admin_Bar::NODE )->title );
		$this->assertStringContainsString( '&lt;b&gt;Hello&lt;/b&gt; &amp; more</span>', $bar->get_node( 'ntmhl-current-template-template-name' )->title );
		$this->assertStringContainsString( 'In use', $bar->get_node( 'ntmhl-current-template-chain-0' )->title );
		$this->assertNull( $bar->get_node( 'ntmhl-current-template-chain-1' ) );
	}

	/**
	 * A PHP file from `template_include`: shown by name, not linked (F7-2).
	 */
	public function test_php_template_from_template_include() {
		$file = WP_CONTENT_DIR . '/plugins/shop/templates/single-product.php';
		add_filter(
			'template_include',
			static function () use ( $file ) {
				return $file;
			}
		);

		$this->assertSame( $file, $this->visit( get_permalink( self::$post ) ) );

		$bar  = $this->bar();
		$node = $bar->get_node( NTMHL_Admin_Bar::NODE );

		$this->assertSame( 'PHP template: single-product.php', $node->title );
		$this->assertFalse( $node->href );
		$this->assertSame( '<code class="ntmhl-admin-bar__code">plugins/shop/templates/single-product.php</code>', $bar->get_node( 'ntmhl-current-template-template-file' )->title );
		$this->assertSame( 'Replaced with the template_include filter', $bar->get_node( 'ntmhl-current-template-template-replaced' )->title );
		$this->assertStringNotContainsString( 'In use', implode( '', $this->titles( $bar, 'chain' ) ) );
		$this->assertStringNotContainsString( WP_CONTENT_DIR, implode( '', wp_list_pluck( $bar->get_nodes(), 'title' ) ) );
	}

	/**
	 * Template parts that do not exist are listed as not found.
	 */
	public function test_missing_template_part() {
		$post_id = $this->create_template( 'single-post-hello', 'Hello' );
		wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => '<!-- wp:template-part {"slug":"header"} /--><!-- wp:template-part {"slug":"ntmhl-missing"} /--><!-- wp:template-part {"slug":"header"} /-->',
			)
		);
		$this->visit( get_permalink( self::$post ) );

		$parts = $this->titles( $this->bar(), 'parts' );

		$this->assertSame( 'Template parts (2)', array_shift( $parts ) );
		$this->assertStringContainsString( '<code class="ntmhl-admin-bar__code">header</code>', $parts['ntmhl-current-template-parts-0'] );
		$this->assertStringContainsString( '<code class="ntmhl-admin-bar__code">ntmhl-missing</code> <span class="ntmhl-admin-bar__label is-missing">Not found</span>', $parts['ntmhl-current-template-parts-1'] );
	}

	/**
	 * Users without the capability see nothing, unless the filter lets them;
	 * then without the links to the Site Editor (F7-1, Q11).
	 */
	public function test_capability_and_filter() {
		wp_set_current_user( self::$editor );
		$this->visit( get_permalink( self::$post ) );

		$this->assertNull( NTMHL_Admin_Bar::trace() );
		$this->assertNull( $this->bar()->get_node( NTMHL_Admin_Bar::NODE ) );

		add_filter(
			'ntmhl_admin_bar_capability',
			static function () {
				return 'edit_posts';
			}
		);
		$this->visit( get_permalink( self::$post ) );

		$bar  = $this->bar();
		$node = $bar->get_node( NTMHL_Admin_Bar::NODE );
		$this->assertSame( 'Template: Single Posts', $node->title );
		$this->assertFalse( $node->href );
		$this->assertFalse( $bar->get_node( 'ntmhl-current-template-chain-2' )->href );
		$this->assertNull( $bar->get_node( 'ntmhl-current-template-screen-link' ) );
	}

	/**
	 * Invalid filtered capabilities fall back to the default.
	 */
	public function test_invalid_capability_falls_back() {
		add_filter( 'ntmhl_admin_bar_capability', '__return_empty_string' );

		$this->assertSame( 'edit_theme_options', NTMHL_Admin_Bar::capability() );
	}

	/**
	 * Not in the admin, embeds, feeds, without the admin bar, or with a
	 * classic theme (F7-1, Q12).
	 */
	public function test_pages_without_the_node() {
		set_current_screen( 'dashboard' );
		NTMHL_Admin_Bar::maybe_trace();
		$this->assertNull( NTMHL_Admin_Bar::trace(), 'admin' );
		unset( $GLOBALS['current_screen'] );

		$this->visit( get_post_embed_url( self::$post ) );
		$this->assertNull( NTMHL_Admin_Bar::trace(), 'embed' );

		$this->go_to( add_query_arg( 'feed', 'rss2', home_url( '/' ) ) );
		NTMHL_Admin_Bar::maybe_trace();
		$this->assertNull( NTMHL_Admin_Bar::trace(), 'feed' );

		show_admin_bar( false );
		$this->visit( get_permalink( self::$post ) );
		$this->assertNull( NTMHL_Admin_Bar::trace(), 'no admin bar' );
		show_admin_bar( true );

		$classic = static function () {
			return 'ntmhl-classic-theme';
		};
		add_filter( 'stylesheet', $classic );
		add_filter( 'template', $classic );
		$this->go_to( get_permalink( self::$post ) );
		NTMHL_Admin_Bar::maybe_trace();
		remove_filter( 'stylesheet', $classic );
		remove_filter( 'template', $classic );
		$this->assertNull( NTMHL_Admin_Bar::trace(), 'classic theme' );

		$this->assertSame( array(), NTMHL_Admin_Bar::nodes() );
	}

	/**
	 * The record and the stylesheet are limited to the pages that show the
	 * node, and the record stops with the request.
	 */
	public function test_style_and_hooks_follow_the_record() {
		$this->visit( get_permalink( self::$post ) );
		$trace = NTMHL_Admin_Bar::trace();

		$this->assertNotNull( $trace );
		$this->assertSame( PHP_INT_MAX, has_filter( 'single_template', array( $trace, 'record_query' ) ) );
		$this->assertSame( 10, has_action( 'wp_enqueue_scripts', array( NTMHL_Admin_Bar::class, 'enqueue_style' ) ) );

		NTMHL_Admin_Bar::enqueue_style();
		$this->assertTrue( wp_style_is( NTMHL_Admin_Bar::STYLE_HANDLE, 'enqueued' ) );
		wp_dequeue_style( NTMHL_Admin_Bar::STYLE_HANDLE );

		NTMHL_Admin_Bar::stop();
		$this->assertFalse( has_filter( 'single_template', array( $trace, 'record_query' ) ) );
		$this->assertFalse( has_action( 'wp_enqueue_scripts', array( NTMHL_Admin_Bar::class, 'enqueue_style' ) ) );
	}

	/**
	 * The hooks of the plugin: the record starts last on
	 * `template_redirect`, and the node goes right of "Edit Site".
	 */
	public function test_registered_hooks() {
		$this->assertSame( PHP_INT_MAX, has_action( 'template_redirect', array( NTMHL_Admin_Bar::class, 'maybe_trace' ) ) );
		$this->assertSame( 41, has_action( 'admin_bar_menu', array( NTMHL_Admin_Bar::class, 'add_nodes' ) ) );
	}
}
