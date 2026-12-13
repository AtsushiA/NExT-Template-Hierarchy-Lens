<?php
/**
 * Integration tests of the `ntmhl` REST field (SPEC 7.2) on WordPress 7.2.
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Integration;

use NTMHL_Plugin;
use NTMHL_REST;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Reads templates of Twenty Twenty-Five through the REST API, with a
 * `news` post type, a `genre` taxonomy of news and an `area` taxonomy
 * shared by posts and news.
 */
final class RestFieldTest extends WP_UnitTestCase {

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
	 * Activates the theme and registers the content types of the fixture.
	 */
	public function set_up() {
		parent::set_up();

		switch_theme( 'twentytwentyfive' );

		register_post_type(
			'news',
			array(
				'public'       => true,
				'has_archive'  => true,
				'label'        => 'News',
				'show_in_rest' => true,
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
		register_taxonomy(
			'area',
			array( 'news', 'post' ),
			array(
				'public' => true,
				'label'  => 'Areas',
			)
		);

		NTMHL_REST::reset();
		wp_set_current_user( self::$admin );

		// A REST server built after the theme and the content types, as in
		// the REST tests of WordPress (WP_Test_REST_TestCase).
		global $wp_rest_server;
		$wp_rest_server = new \WP_REST_Server(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		do_action( 'rest_api_init', $wp_rest_server );
	}

	/**
	 * Unregisters the content types of the fixture.
	 */
	public function tear_down() {
		global $wp_rest_server;
		$wp_rest_server = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		unregister_taxonomy( 'area' );
		unregister_taxonomy( 'genre' );
		unregister_post_type( 'news' );
		NTMHL_REST::reset();

		parent::tear_down();
	}

	/**
	 * Stores a template of the active theme in the database.
	 *
	 * @param string $slug          Template slug.
	 * @param bool   $is_suggestion Whether it was created from a suggestion
	 *                              of the Site Editor (not a custom template).
	 * @return int Post id.
	 */
	private function create_template( $slug, $is_suggestion = false ) {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => 'wp_template',
				'post_name'    => $slug,
				'post_title'   => $slug,
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:paragraph --><p>Edited</p><!-- /wp:paragraph -->',
			)
		);
		wp_set_post_terms( $post_id, get_stylesheet(), 'wp_theme' );
		if ( $is_suggestion ) {
			update_post_meta( $post_id, 'is_wp_suggestion', true );
		}
		NTMHL_REST::reset();

		return $post_id;
	}

	/**
	 * Returns the templates of the REST API, keyed by slug.
	 *
	 * @param array $params Query parameters.
	 * @return array<string, array>
	 */
	private function get_templates( array $params = array() ) {
		$request = new WP_REST_Request( 'GET', '/wp/v2/templates' );
		$request->set_query_params( array_merge( array( 'context' => 'edit' ), $params ) );

		$response = rest_do_request( $request );
		$this->assertSame( 200, $response->get_status() );

		$templates = array();
		foreach ( rest_get_server()->response_to_data( $response, false ) as $index => $template ) {
			$templates[ isset( $template['slug'] ) ? $template['slug'] : $index ] = $template;
		}
		return $templates;
	}

	/**
	 * The plugin runs on WordPress 7.2 and declares its field in the schema.
	 */
	public function test_field_is_registered() {
		$this->assertTrue( NTMHL_Plugin::meets_requirements() );

		$response = rest_do_request( new WP_REST_Request( 'OPTIONS', '/wp/v2/templates' ) );
		$schema   = $response->get_data()['schema']['properties'];

		$this->assertArrayHasKey( 'ntmhl', $schema );
		$this->assertTrue( $schema['ntmhl']['readonly'] );
	}

	/**
	 * Theme files are unchanged and placed as SPEC 5.3 says.
	 */
	public function test_theme_templates() {
		$templates = $this->get_templates();

		$this->assertSame( 'theme', $templates['index']['ntmhl']['status'] );
		$this->assertSame( 'site', $templates['index']['ntmhl']['group']['key'] );

		$this->assertSame( 'theme', $templates['home']['ntmhl']['status'] );
		$this->assertSame( 'post', $templates['home']['ntmhl']['group']['key'] );

		$this->assertSame( 'page', $templates['page']['ntmhl']['group']['key'] );
	}

	/**
	 * Custom templates of the theme go to the custom group (rule #1).
	 */
	public function test_custom_template_of_the_theme() {
		$templates = $this->get_templates();

		$this->assertTrue( $templates['page-no-title']['is_custom'] );
		$this->assertSame( 'custom', $templates['page-no-title']['ntmhl']['group']['key'] );
	}

	/**
	 * An edited theme template is `customized` (F1 rule 3).
	 */
	public function test_edited_theme_template_is_customized() {
		$this->create_template( 'single' );

		$single = $this->get_templates()['single'];

		$this->assertSame( 'custom', $single['source'] );
		$this->assertTrue( $single['has_theme_file'] );
		$this->assertSame( 'customized', $single['ntmhl']['status'] );
	}

	/**
	 * A template the theme does not have is `user` (F1 rule 5), placed in
	 * its post type group with the theme `single` as fallback.
	 */
	public function test_user_template_of_a_post_type() {
		$this->create_template( 'single-news', true );

		$node = $this->get_templates()['single-news']['ntmhl'];

		$this->assertSame( 'user', $node['status'] );
		$this->assertSame( 'pt:news', $node['group']['key'] );
		$this->assertSame( 'News (news)', $node['group']['label'] );
		$this->assertNull( $node['parent'] );
		$this->assertSame( 'single', $node['fallback']['next'] );
	}

	/**
	 * The taxonomy of one post type sits under its archive, even when the
	 * archive template does not exist (rule #14).
	 */
	public function test_taxonomy_template_under_the_post_type_archive() {
		$this->create_template( 'taxonomy-genre', true );

		$node = $this->get_templates()['taxonomy-genre']['ntmhl'];

		$this->assertSame( 'pt:news', $node['group']['key'] );
		$this->assertSame( 'archive-news', $node['parent'] );
		$this->assertSame(
			array(
				array(
					'slug'   => 'archive-news',
					'title'  => '',
					'exists' => false,
				),
			),
			$node['ancestors']
		);
		$this->assertSame( 'archive', $node['fallback']['next'] );
		$this->assertSame( array( 'news' ), array_column( $node['related_post_types'], 'name' ) );
	}

	/**
	 * A shared taxonomy lists its post types, posts first (rule #15, F3-5).
	 */
	public function test_shared_taxonomy_lists_its_post_types() {
		$this->create_template( 'taxonomy-area', true );

		$node = $this->get_templates()['taxonomy-area']['ntmhl'];

		$this->assertSame( 'shared-tax', $node['group']['key'] );
		$this->assertSame(
			array(
				array(
					'name'  => 'post',
					'label' => 'Posts',
				),
				array(
					'name'  => 'news',
					'label' => 'News',
				),
			),
			$node['related_post_types']
		);
	}

	/**
	 * The fallback chain is the one of WordPress, minus the template itself.
	 */
	public function test_fallback_matches_get_template_hierarchy() {
		$this->create_template( 'taxonomy-genre', true );

		foreach ( $this->get_templates() as $slug => $template ) {
			$expected = array_values(
				array_filter(
					get_template_hierarchy( (string) $slug, $template['is_custom'] ),
					static function ( $candidate ) use ( $slug ) {
						return (string) $slug !== $candidate;
					}
				)
			);

			$this->assertSame( $expected, array_column( $template['ntmhl']['fallback']['chain'], 'slug' ), (string) $slug );
		}
	}

	/**
	 * The `ntmhl_template_status` filter changes the status, and invalid
	 * values are ignored.
	 */
	public function test_status_filter() {
		$filter = static function ( $status, $data ) {
			if ( 'index' === $data['slug'] ) {
				return 'user';
			}
			if ( 'home' === $data['slug'] ) {
				return 'not-a-status';
			}
			return $status;
		};
		add_filter( 'ntmhl_template_status', $filter, 10, 2 );

		$templates = $this->get_templates();

		remove_filter( 'ntmhl_template_status', $filter, 10 );

		$this->assertSame( 'user', $templates['index']['ntmhl']['status'] );
		$this->assertSame( 'theme', $templates['home']['ntmhl']['status'] );
	}

	/**
	 * A request limited with `_fields` gets the same field: the template is
	 * loaded by its id (SPEC 7.2).
	 */
	public function test_field_with_limited_fields() {
		$this->create_template( 'single' );

		$full    = $this->get_templates();
		$limited = $this->get_templates( array( '_fields' => 'id,ntmhl' ) );

		$this->assertNotEmpty( $limited );
		foreach ( $limited as $template ) {
			$slug = substr( $template['id'], strpos( $template['id'], '//' ) + 2 );
			$this->assertSame( $full[ $slug ]['ntmhl'], $template['ntmhl'], $slug );
		}
		$this->assertSame( 'customized', $full['single']['ntmhl']['status'] );
	}

	/**
	 * Without a slug or a known id, the field is null.
	 */
	public function test_field_is_null_for_unknown_templates() {
		$this->assertNull( NTMHL_REST::get_field( array() ) );
		$this->assertNull( NTMHL_REST::get_field( array( 'id' => 'twentytwentyfive//does-not-exist' ) ) );
		$this->assertNull( NTMHL_REST::get_field( 'not an array' ) );
	}

	/**
	 * Subscribers cannot read templates, so they do not get the field.
	 */
	public function test_permissions_follow_the_templates_endpoint() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$response = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/templates' ) );

		$this->assertSame( 403, $response->get_status() );
	}
}
