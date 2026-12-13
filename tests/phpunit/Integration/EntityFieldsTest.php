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
	 * Returns the fields config of templates or template parts, as the
	 * editor reads it.
	 *
	 * @param string $post_type `wp_template` or `wp_template_part`.
	 * @return array
	 */
	private function get_fields_config( $post_type = 'wp_template' ) {
		$request = new WP_REST_Request( 'GET', '/wp/v2/entity-fields' );
		$request->set_query_params(
			array(
				'kind' => 'postType',
				'name' => $post_type,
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
		$this->assertTrue( $field['readOnly'] );
	}

	/**
	 * The tree and group fields are only used by the hierarchy view: they
	 * cannot be filtered, searched, edited, or added as columns (F3).
	 */
	public function test_tree_and_group_field_definitions() {
		$fields = array_column( $this->get_fields_config()['fields'], null, 'id' );

		foreach ( array( 'ntmhl_tree', 'ntmhl_group' ) as $id ) {
			$this->assertArrayHasKey( $id, $fields );
			$this->assertSame( 'text', $fields[ $id ]['type'], $id );
			$this->assertFalse( $fields[ $id ]['filterBy'], $id );
			$this->assertFalse( $fields[ $id ]['enableGlobalSearch'], $id );
			$this->assertFalse( $fields[ $id ]['enableHiding'], $id );
			$this->assertTrue( $fields[ $id ]['readOnly'], $id );
			// The view sorts by the tree, and grouping sorts by the group.
			$this->assertTrue( $fields[ $id ]['enableSorting'], $id );
		}
	}

	/**
	 * The fallback field can be shown in any view (F4).
	 */
	public function test_fallback_field_definition() {
		$fields = array_column( $this->get_fields_config()['fields'], null, 'id' );

		$this->assertArrayHasKey( 'ntmhl_fallback', $fields );
		$this->assertFalse( $fields['ntmhl_fallback']['filterBy'] );
		$this->assertTrue( $fields['ntmhl_fallback']['enableHiding'] );
		$this->assertNotEmpty( $fields['ntmhl_fallback']['description'] );
	}

	/**
	 * The script module of the plugin provides the JavaScript parts of all
	 * its fields, next to the modules of core.
	 */
	public function test_fields_module() {
		$modules = array_column( $this->get_fields_config()['script_modules'], 'fields', 'id' );

		$this->assertArrayHasKey( NTMHL_Entity_Fields::MODULE_ID, $modules );
		$this->assertSame(
			array( 'ntmhl_status', 'ntmhl_tree', 'ntmhl_group', 'ntmhl_fallback' ),
			$modules[ NTMHL_Entity_Fields::MODULE_ID ]
		);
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
	 * Template parts get the status field only, from the same script module
	 * as templates (F5).
	 */
	public function test_part_fields() {
		$config = $this->get_fields_config( 'wp_template_part' );
		$fields = array_column( $config['fields'], null, 'id' );

		$this->assertArrayHasKey( 'ntmhl_status', $fields );
		$this->assertSame(
			array_column( $this->get_fields_config()['fields'], null, 'id' )['ntmhl_status'],
			$fields['ntmhl_status']
		);
		foreach ( array( 'ntmhl_tree', 'ntmhl_group', 'ntmhl_fallback' ) as $id ) {
			$this->assertArrayNotHasKey( $id, $fields );
		}

		$modules = array_column( $config['script_modules'], 'fields', 'id' );
		$this->assertSame( array( 'ntmhl_status' ), $modules[ NTMHL_Entity_Fields::MODULE_ID ] );
		$this->assertArrayHasKey( '@wordpress/core-fields/wp_template_part', $modules );
	}

	/**
	 * The default view of template parts shows the status after the fields
	 * of core, and their sidebar gets no view: the Patterns screen would
	 * list nothing in it (F5, R8).
	 */
	public function test_part_view_config() {
		$config = wp_get_entity_view_config( 'postType', 'wp_template_part' );

		$this->assertSame( array( 'author', 'ntmhl_status' ), $config['default_view']['fields'] );

		$slugs = array_keys( $this->get_view_list( 'wp_template_part' ) );
		$this->assertSame( 'all-parts', $slugs[0] );
		$this->assertSame( array(), preg_grep( '/^ntmhl-/', $slugs ) );
	}

	/**
	 * Returns the view list of templates or template parts, as the editor
	 * reads it.
	 *
	 * @param string $post_type `wp_template` or `wp_template_part`.
	 * @return array<string, array> Views by slug, in sidebar order.
	 */
	private function get_view_list( $post_type = 'wp_template' ) {
		$request = new WP_REST_Request( 'GET', '/wp/v2/view-config' );
		$request->set_query_params(
			array(
				'kind' => 'postType',
				'name' => $post_type,
			)
		);
		$response = rest_do_request( $request );
		$this->assertSame( 200, $response->get_status() );

		return array_column( $response->get_data()['view_list'], null, 'slug' );
	}

	/**
	 * The two views of the plugin come after the views of core (F2, F3,
	 * SPEC 6.1).
	 */
	public function test_views_are_appended_to_the_sidebar() {
		$slugs = array_keys( $this->get_view_list() );

		$this->assertSame( 'all', $slugs[0] );
		$this->assertSame( array( 'ntmhl-customized', 'ntmhl-tree' ), array_slice( $slugs, -2 ) );
	}

	/**
	 * The `ntmhl_enabled_views` filter leaves views out; anything but an
	 * array keeps both, and unknown slugs are ignored (SPEC 7.5).
	 *
	 * @dataProvider data_enabled_views
	 *
	 * @param mixed    $filtered Value returned by the filter.
	 * @param string[] $expected Slugs of the views of the plugin.
	 */
	public function test_enabled_views_filter( $filtered, array $expected ) {
		$filter = static function () use ( $filtered ) {
			return $filtered;
		};
		add_filter( 'ntmhl_enabled_views', $filter );

		$slugs = array_keys( $this->get_view_list() );

		remove_filter( 'ntmhl_enabled_views', $filter );

		$this->assertSame( $expected, array_values( array_intersect( $slugs, array( 'ntmhl-customized', 'ntmhl-tree' ) ) ) );
		// The default view keeps the status field either way.
		$this->assertContains( 'ntmhl_status', wp_get_entity_view_config( 'postType', 'wp_template' )['default_view']['fields'] );
	}

	/**
	 * Values of the `ntmhl_enabled_views` filter.
	 *
	 * @return array[]
	 */
	public static function data_enabled_views() {
		return array(
			'tree only'      => array( array( 'ntmhl-tree' ), array( 'ntmhl-tree' ) ),
			'reversed order' => array( array( 'ntmhl-tree', 'ntmhl-customized' ), array( 'ntmhl-customized', 'ntmhl-tree' ) ),
			'none'           => array( array(), array() ),
			'unknown slug'   => array( array( 'all', 'ntmhl-customized', 42 ), array( 'ntmhl-customized' ) ),
			'not an array'   => array( 'ntmhl-tree', array( 'ntmhl-customized', 'ntmhl-tree' ) ),
		);
	}

	/**
	 * The view of edited templates has a locked filter on both edited
	 * statuses (F2).
	 */
	public function test_customized_view() {
		$view = $this->get_view_list()['ntmhl-customized'];

		$this->assertSame( 'Customized', $view['title'] );
		$this->assertSame(
			array(
				array(
					'field'    => 'ntmhl_status',
					'operator' => 'isAny',
					'value'    => array( 'customized', 'user' ),
					'isLocked' => true,
				),
			),
			$view['view']['filters']
		);
	}

	/**
	 * The hierarchy view is a table grouped by group and sorted by tree,
	 * with the tree as title (F3).
	 */
	public function test_tree_view() {
		$view = $this->get_view_list()['ntmhl-tree']['view'];

		$this->assertSame( 'table', $view['type'] );
		$this->assertSame( 'ntmhl_tree', $view['titleField'] );
		$this->assertFalse( $view['showMedia'] );
		$this->assertFalse( $view['showDescription'] );
		$this->assertSame(
			array(
				'field'     => 'ntmhl_group',
				'direction' => 'asc',
				'showLabel' => false,
			),
			$view['groupBy']
		);
		$this->assertSame(
			array(
				'field'     => 'ntmhl_tree',
				'direction' => 'asc',
			),
			$view['sort']
		);
		$this->assertSame( array( 'ntmhl_status', 'ntmhl_fallback' ), $view['fields'] );
		$this->assertSame( 100, $view['perPage'] );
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
