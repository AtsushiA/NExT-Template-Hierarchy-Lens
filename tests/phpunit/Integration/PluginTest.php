<?php
/**
 * Integration tests of the requirement notice (SPEC 3).
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Integration;

use NTMHL_Plugin;
use WP_UnitTestCase;

/**
 * The notice for WordPress versions older than 7.2 is shown to the users who
 * can activate plugins, on the Plugins screen only.
 */
final class PluginTest extends WP_UnitTestCase {

	/**
	 * Administrator id.
	 *
	 * @var int
	 */
	private static $admin;

	/**
	 * Editor id: no `activate_plugins`.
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
	 * Leaves the front end, as the other tests expect.
	 */
	public function tear_down() {
		set_current_screen( 'front' );
		parent::tear_down();
	}

	/**
	 * Renders the notice on a screen.
	 *
	 * @param string $screen Screen id.
	 * @return string
	 */
	private function render_on( $screen ) {
		set_current_screen( $screen );
		ob_start();
		NTMHL_Plugin::render_requirements_notice();
		return (string) ob_get_clean();
	}

	/**
	 * Shown on the Plugins screen.
	 */
	public function test_notice_on_plugins_screen() {
		wp_set_current_user( self::$admin );

		$html = $this->render_on( 'plugins' );

		$this->assertStringContainsString( 'notice-warning', $html );
		$this->assertStringContainsString( 'WordPress 7.2', $html );
	}

	/**
	 * Not shown on the other screens of the admin.
	 */
	public function test_no_notice_on_other_screens() {
		wp_set_current_user( self::$admin );

		$this->assertSame( '', $this->render_on( 'dashboard' ) );
		$this->assertSame( '', $this->render_on( 'edit-post' ) );
	}

	/**
	 * Not shown to users who cannot activate plugins.
	 */
	public function test_no_notice_without_capability() {
		wp_set_current_user( self::$editor );

		$this->assertSame( '', $this->render_on( 'plugins' ) );
	}
}
