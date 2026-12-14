<?php
/**
 * Integration tests of the template hierarchy screen (SPEC F6, 6.3, 7.7) on
 * WordPress 7.2.
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Integration;

use NTMHL_Admin_Page;
use NTMHL_Entity_Fields;
use NTMHL_Site_Context;
use NTMHL_Template_Tree;
use WP_UnitTestCase;

/**
 * Registers and renders Appearance > Template hierarchy on Twenty
 * Twenty-Five, with a `news` post type.
 */
final class AdminPageTest extends WP_UnitTestCase {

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
	 * Creates the users.
	 *
	 * @param \WP_UnitTest_Factory $factory Factory.
	 */
	public static function wpSetUpBeforeClass( $factory ) {
		self::$admin  = $factory->user->create( array( 'role' => 'administrator' ) );
		self::$editor = $factory->user->create( array( 'role' => 'editor' ) );
	}

	/**
	 * Activates the theme, registers the post type, and logs in as
	 * administrator.
	 */
	public function set_up() {
		parent::set_up();

		switch_theme( 'twentytwentyfive' );
		register_post_type(
			'news',
			array(
				'public'      => true,
				'has_archive' => true,
				'label'       => 'News',
			)
		);
		wp_set_current_user( self::$admin );
	}

	/**
	 * Unregisters the post type and clears the request and the menu.
	 */
	public function tear_down() {
		unregister_post_type( 'news' );
		unset( $_GET['mode'], $_GET['missing'] );
		unset( $GLOBALS['submenu']['themes.php'], $GLOBALS['_wp_submenu_nopriv']['themes.php'] );

		parent::tear_down();
	}

	/**
	 * Returns the output of the page for the current request.
	 *
	 * @return string
	 */
	private function render() {
		ob_start();
		NTMHL_Admin_Page::render();
		return (string) ob_get_clean();
	}

	/**
	 * Returns the slugs of the submenu of Appearance.
	 *
	 * @return string[]
	 */
	private function appearance_submenu() {
		global $submenu;
		return isset( $submenu['themes.php'] ) ? array_column( $submenu['themes.php'], 2 ) : array();
	}

	/**
	 * The page is under Appearance for those who can edit the theme (F6-1).
	 */
	public function test_menu_for_block_themes() {
		NTMHL_Admin_Page::add_page();

		$this->assertContains( NTMHL_Admin_Page::SLUG, $this->appearance_submenu() );
		$this->assertSame( 'edit_theme_options', array_column( $GLOBALS['submenu']['themes.php'], 1, 2 )[ NTMHL_Admin_Page::SLUG ] );
	}

	/**
	 * Users who cannot edit the theme do not get the page.
	 */
	public function test_no_menu_without_capability() {
		wp_set_current_user( self::$editor );
		NTMHL_Admin_Page::add_page();

		$this->assertNotContains( NTMHL_Admin_Page::SLUG, $this->appearance_submenu() );
		$this->assertFalse( NTMHL_Admin_Page::is_page( 'appearance_page_' . NTMHL_Admin_Page::SLUG ) );
		$this->assertSame( '', $this->render() );
	}

	/**
	 * Classic themes have no block templates: no page (F6-1).
	 */
	public function test_no_menu_for_classic_themes() {
		$classic = static function () {
			return 'ntmhl-classic-theme';
		};
		add_filter( 'stylesheet', $classic );
		add_filter( 'template', $classic );

		$is_block_theme = wp_is_block_theme();
		NTMHL_Admin_Page::add_page();

		remove_filter( 'stylesheet', $classic );
		remove_filter( 'template', $classic );

		$this->assertFalse( $is_block_theme );
		$this->assertNotContains( NTMHL_Admin_Page::SLUG, $this->appearance_submenu() );
	}

	/**
	 * The stylesheets of the badges and of the page load on the page only.
	 */
	public function test_styles_load_on_the_page_only() {
		NTMHL_Admin_Page::add_page();
		$hook_suffix = (string) get_plugin_page_hookname( NTMHL_Admin_Page::SLUG, 'themes.php' );

		NTMHL_Entity_Fields::enqueue_style( 'index.php' );
		NTMHL_Admin_Page::enqueue_style( 'index.php' );
		$this->assertFalse( wp_style_is( NTMHL_Admin_Page::STYLE_HANDLE, 'enqueued' ) );
		$this->assertFalse( wp_style_is( NTMHL_Entity_Fields::STYLE_HANDLE, 'enqueued' ) );

		NTMHL_Entity_Fields::enqueue_style( $hook_suffix );
		NTMHL_Admin_Page::enqueue_style( $hook_suffix );
		$this->assertTrue( wp_style_is( NTMHL_Admin_Page::STYLE_HANDLE, 'enqueued' ) );
		$this->assertTrue( wp_style_is( NTMHL_Entity_Fields::STYLE_HANDLE, 'enqueued' ) );

		wp_dequeue_style( NTMHL_Admin_Page::STYLE_HANDLE );
		wp_dequeue_style( NTMHL_Entity_Fields::STYLE_HANDLE );
	}

	/**
	 * By default the page shows the logical tree with the missing templates
	 * (F6-3 to F6-6).
	 */
	public function test_logical_tree_with_missing_templates() {
		$html = $this->render();

		$this->assertStringContainsString( '<h1 class="wp-heading-inline">Template hierarchy</h1>', $html );
		$this->assertStringContainsString( 'site-editor.php?p=%2Ftemplate', $html );
		$this->assertStringContainsString( 'Templates are arranged by the post type and the screen they are for.', $html );

		// Mode links: the current one is marked, the other keeps `missing`.
		$this->assertStringContainsString( 'page=ntmhl-hierarchy" class="current" aria-current="page">Logical tree</a>', $html );
		$this->assertStringContainsString( 'page=ntmhl-hierarchy&#038;mode=fallback">Fallback order</a>', $html );
		$this->assertStringContainsString( 'page=ntmhl-hierarchy&#038;missing=0">Hide missing templates</a>', $html );

		// Groups as row headings, missing templates marked.
		$this->assertStringContainsString( '<th scope="rowgroup" colspan="3">Site-wide</th>', $html );
		$this->assertStringContainsString( '<th scope="rowgroup" colspan="3">News (news)</th>', $html );
		$this->assertMatchesRegularExpression( '#<tr id="ntmhl-template-archive-news" class="ntmhl-hierarchy__row is-missing" data-slug="archive-news" data-parent="">.*?Archive: News.*?Not created#', $html );

		// Each row is the target of its template, once (F7-3-5).
		preg_match_all( '#<tr id="([^"]+)"#', $html, $ids );
		$this->assertContains( NTMHL_Admin_Page::anchor( 'single' ), $ids[1] );
		$this->assertSame( array_unique( $ids[1] ), $ids[1] );

		// Existing templates open in the Site Editor.
		$this->assertStringContainsString( 'href="' . esc_url( admin_url( 'site-editor.php?p=%2Fwp_template%2Ftwentytwentyfive%2F%2Findex&canvas=edit' ) ) . '">Index</a>', $html );

		// The count matches the tree.
		$rows = array_merge( ...array_column( ( new NTMHL_Template_Tree( NTMHL_Site_Context::from_wordpress() ) )->logical(), 'rows' ) );
		$this->assertStringContainsString(
			sprintf( '%d templates (%d not created)', count( $rows ), count( wp_list_filter( $rows, array( 'exists' => false ) ) ) ),
			$html
		);
	}

	/**
	 * The fallback order without the missing templates: each template under
	 * the one used instead of it (F6-3, F6-4).
	 */
	public function test_fallback_order_without_missing_templates() {
		$_GET['mode']    = 'fallback';
		$_GET['missing'] = '0';

		$html = $this->render();

		$this->assertStringContainsString( 'Templates are arranged in the order WordPress uses them instead of a template that does not exist.', $html );
		$this->assertStringContainsString( 'mode=fallback&#038;missing=0" class="current" aria-current="page">Fallback order</a>', $html );
		$this->assertStringContainsString( 'page=ntmhl-hierarchy&#038;missing=0">Logical tree</a>', $html );
		$this->assertStringContainsString( 'page=ntmhl-hierarchy&#038;mode=fallback">Show missing templates</a>', $html );

		$this->assertStringNotContainsString( 'is-missing', $html );
		$this->assertStringNotContainsString( 'scope="rowgroup"', $html );
		$this->assertMatchesRegularExpression( '#<p class="ntmhl-hierarchy__count">\d+ templates</p>#', $html );

		// `single` falls back to `index`, shown with the chain.
		$this->assertMatchesRegularExpression( '#<tr id="ntmhl-template-single" class="ntmhl-hierarchy__row" data-slug="single" data-parent="index" style="--ntmhl-indent: 1.25em">.*?<td class="column-uses" data-colname="Used instead"><code class="ntmhl-fallback" title="Order of use \(✓ exists, ✗ not created\): single ✓ › singular ✗ › index ✓">index</code>#', $html );
	}

	/**
	 * Unknown modes show the logical tree.
	 */
	public function test_unknown_mode_is_logical() {
		$_GET['mode'] = '<script>alert(1)</script>';

		$html = $this->render();

		$this->assertStringContainsString( 'class="current" aria-current="page">Logical tree</a>', $html );
		$this->assertStringNotContainsString( '<script>', $html );
	}

	/**
	 * Titles are escaped, and edited templates get the badge of F1.
	 */
	public function test_user_template_is_escaped_and_badged() {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => 'wp_template',
				'post_name'    => 'single-news',
				'post_title'   => '<b>News</b> & more',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:paragraph --><p>News</p><!-- /wp:paragraph -->',
			)
		);
		wp_set_post_terms( $post_id, get_stylesheet(), 'wp_theme' );

		$html = $this->render();

		$this->assertStringNotContainsString( '<b>News</b>', $html );
		$this->assertMatchesRegularExpression(
			'#data-slug="single-news"[^>]*>.*?&lt;b&gt;News&lt;/b&gt; &amp; more</a>.*?<td class="column-status" data-colname="Customization"><span class="ntmhl-badge is-user">Created by user</span>#',
			$html
		);
	}
}
