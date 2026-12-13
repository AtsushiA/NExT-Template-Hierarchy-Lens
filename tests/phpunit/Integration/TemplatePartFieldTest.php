<?php
/**
 * Integration tests of the `ntmhl` REST field of template parts (SPEC F5,
 * 7.2) on WordPress 7.2.
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Integration;

use NTMHL_REST;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Reads the template parts of Twenty Twenty-Five through the REST API.
 */
final class TemplatePartFieldTest extends WP_UnitTestCase {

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
	 * Activates the theme and logs in as administrator.
	 */
	public function set_up() {
		parent::set_up();

		switch_theme( 'twentytwentyfive' );
		wp_set_current_user( self::$admin );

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
	 * Stores a template part of the active theme in the database.
	 *
	 * @param string $slug Template part slug.
	 * @param string $area Template part area.
	 * @return int Post id.
	 */
	private function create_part( $slug, $area ) {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => 'wp_template_part',
				'post_name'    => $slug,
				'post_title'   => $slug,
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:paragraph --><p>Edited</p><!-- /wp:paragraph -->',
			)
		);
		wp_set_post_terms( $post_id, get_stylesheet(), 'wp_theme' );
		wp_set_post_terms( $post_id, $area, 'wp_template_part_area' );

		return $post_id;
	}

	/**
	 * Returns the template parts of the REST API, keyed by slug.
	 *
	 * @param array $params Query parameters.
	 * @return array<string, array>
	 */
	private function get_parts( array $params = array() ) {
		$request = new WP_REST_Request( 'GET', '/wp/v2/template-parts' );
		$request->set_query_params( array_merge( array( 'context' => 'edit' ), $params ) );

		$response = rest_do_request( $request );
		$this->assertSame( 200, $response->get_status() );

		$parts = array();
		foreach ( rest_get_server()->response_to_data( $response, false ) as $part ) {
			$key           = isset( $part['slug'] ) ? $part['slug'] : substr( $part['id'], strpos( $part['id'], '//' ) + 2 );
			$parts[ $key ] = $part;
		}
		return $parts;
	}

	/**
	 * The field of template parts declares the status only.
	 */
	public function test_field_is_registered() {
		$response = rest_do_request( new WP_REST_Request( 'OPTIONS', '/wp/v2/template-parts' ) );
		$schema   = $response->get_data()['schema']['properties'];

		$this->assertArrayHasKey( 'ntmhl', $schema );
		$this->assertTrue( $schema['ntmhl']['readonly'] );
		$this->assertSame( array( 'status' ), array_keys( $schema['ntmhl']['properties'] ) );
	}

	/**
	 * Theme files are unchanged, and get no position in the hierarchy.
	 */
	public function test_theme_parts_are_unchanged() {
		$header = $this->get_parts()['header'];

		$this->assertSame( 'theme', $header['source'] );
		$this->assertSame( array( 'status' => 'theme' ), $header['ntmhl'] );
	}

	/**
	 * An edited part of the theme is `customized` (F1 rule 3).
	 */
	public function test_edited_theme_part_is_customized() {
		$this->create_part( 'footer', 'footer' );

		$footer = $this->get_parts()['footer'];

		$this->assertSame( 'custom', $footer['source'] );
		$this->assertTrue( $footer['has_theme_file'] );
		$this->assertSame( array( 'status' => 'customized' ), $footer['ntmhl'] );
	}

	/**
	 * A part the theme does not have is `user` (F1 rule 5).
	 */
	public function test_new_part_is_created_by_user() {
		$this->create_part( 'ntmhl-promo', 'uncategorized' );

		$promo = $this->get_parts()['ntmhl-promo'];

		$this->assertFalse( $promo['has_theme_file'] );
		$this->assertSame( array( 'status' => 'user' ), $promo['ntmhl'] );
	}

	/**
	 * A request limited with `_fields` gets the same field: the part is
	 * loaded by its id.
	 */
	public function test_field_with_limited_fields() {
		$this->create_part( 'footer', 'footer' );

		$full    = $this->get_parts();
		$limited = $this->get_parts( array( '_fields' => 'id,ntmhl' ) );

		$this->assertNotEmpty( $limited );
		foreach ( $limited as $slug => $part ) {
			$this->assertSame( $full[ $slug ]['ntmhl'], $part['ntmhl'], $slug );
		}
		$this->assertSame( 'customized', $limited['footer']['ntmhl']['status'] );
	}

	/**
	 * The `ntmhl_template_status` filter also applies to parts, and tells
	 * them apart from templates with its third argument (SPEC 7.5).
	 */
	public function test_status_filter_receives_the_post_type() {
		$seen   = array();
		$filter = static function ( $status, $data, $post_type ) use ( &$seen ) {
			$seen[ $post_type ] = true;
			if ( 'wp_template_part' === $post_type && 'header' === $data['slug'] ) {
				return 'plugin';
			}
			return $status;
		};
		add_filter( 'ntmhl_template_status', $filter, 10, 3 );

		$parts = $this->get_parts();
		$index = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/templates/twentytwentyfive//index' ) )->get_data();

		remove_filter( 'ntmhl_template_status', $filter, 10 );

		$this->assertSame( 'plugin', $parts['header']['ntmhl']['status'] );
		$this->assertSame( 'theme', $parts['footer']['ntmhl']['status'] );
		$this->assertSame( 'theme', $index['ntmhl']['status'] );
		$this->assertSame( array( 'wp_template_part', 'wp_template' ), array_keys( $seen ) );
	}

	/**
	 * Without a slug or a known id, the field is null.
	 */
	public function test_field_is_null_for_unknown_parts() {
		$this->assertNull( NTMHL_REST::get_part_field( array() ) );
		$this->assertNull( NTMHL_REST::get_part_field( array( 'id' => 'twentytwentyfive//does-not-exist' ) ) );
		$this->assertNull( NTMHL_REST::get_part_field( 'not an array' ) );
	}
}
