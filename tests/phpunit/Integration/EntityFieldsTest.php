<?php
/**
 * Integration tests of the template fields (SPEC F1, F2, 7.3, 7.4).
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Integration;

use NTMHL_Entity_Fields;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Checks what the Site Editor receives: the field definitions and their
 * script module, the default view, and the stylesheet.
 */
final class EntityFieldsTest extends WP_UnitTestCase {

	/**
	 * Administrator id.
	 *
	 * @var int
	 */
	private static $admin;

	/**
	 * Creates the administrator.
	 *
	 * @param \WP_UnitTest_Factory $factory Factory.
	 */
	public static function wpSetUpBeforeClass( $factory ) {
		self::$admin = $factory->user->create( array( 'role' => 'administrator' ) );
	}

	/**
	 * Logs in as administrator.
	 */
	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::$admin );

		// A fresh REST server per test, as in WP_Test_REST_TestCase.
		global $wp_rest_server;
		$wp_rest_server = new \WP_REST_Server(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		do_action( 'rest_api_init', $wp_rest_server );
	}

	/**
	 * Drops the REST server of the test.
	 */
	public function tear_down() {
		global $wp_rest_server;
		$wp_rest_server = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		parent::tear_down();
	}

	/**
	 * Returns the fields config of templates, as the editor reads it.
	 *
	 * @return array
	 */
	private function get_fields_config() {
		$request = new WP_REST_Request( 'GET', '/wp/v2/entity-fields' );
		$request->set_query_params(
			array(
				'kind' => 'postType',
				'name' => 'wp_template',
			)
		);
		$response = rest_do_request( $request );
		$this->assertSame( 200, $response->get_status() );

		return $response->get_data();
	}

	/**
	 * The status field is declared with its options and filter (F1, F2).
	 */
	public function test_status_field_definition() {
		$config = $this->get_fields_config();
		$fields = array_column( $config['fields'], null, 'id' );

		$this->assertArrayHasKey( 'ntmhl_status', $fields );

		$field = $fields['ntmhl_status'];
		$this->assertSame( 'text', $field['type'] );
		$this->assertSame( array( 'theme', 'plugin', 'customized', 'user' ), array_column( $field['elements'], 'value' ) );
		$this->assertSame( array( 'isAny', 'isNone' ), $field['filterBy']['operators'] );
		$this->assertTrue( $field['filterBy']['isPrimary'] );
	}

	/**
	 * The script module of the plugin provides the JavaScript parts of the
	 * status field, next to the modules of core.
	 */
	public function test_status_field_module() {
		$modules = array_column( $this->get_fields_config()['script_modules'], 'fields', 'id' );

		$this->assertArrayHasKey( NTMHL_Entity_Fields::MODULE_ID, $modules );
		$this->assertSame( array( 'ntmhl_status' ), $modules[ NTMHL_Entity_Fields::MODULE_ID ] );
		$this->assertArrayHasKey( '@wordpress/core-fields/wp_template', $modules );
	}

	/**
	 * The script module is registered, so it can be put in the import map.
	 * Setting translations only succeeds for a registered module.
	 */
	public function test_script_module_is_registered() {
		$this->assertTrue( wp_set_script_module_translations( NTMHL_Entity_Fields::MODULE_ID, 'next-template-hierarchy-lens' ) );
	}

	/**
	 * The default view shows the status after the fields of core (7.4).
	 */
	public function test_default_view_shows_the_status() {
		$config = wp_get_entity_view_config( 'postType', 'wp_template' );

		$this->assertSame( array( 'author', 'ntmhl_status' ), $config['default_view']['fields'] );
		$this->assertSame( 'grid', $config['default_view']['type'] );
	}

	/**
	 * The stylesheet loads in the Site Editor only.
	 */
	public function test_style_loads_in_the_site_editor_only() {
		NTMHL_Entity_Fields::enqueue_style( 'edit.php' );
		$this->assertFalse( wp_style_is( NTMHL_Entity_Fields::STYLE_HANDLE, 'enqueued' ) );

		NTMHL_Entity_Fields::enqueue_style( 'site-editor.php' );
		$this->assertTrue( wp_style_is( NTMHL_Entity_Fields::STYLE_HANDLE, 'enqueued' ) );

		wp_dequeue_style( NTMHL_Entity_Fields::STYLE_HANDLE );
	}
}
