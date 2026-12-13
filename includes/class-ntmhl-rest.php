<?php
/**
 * The `ntmhl` REST field of templates (SPEC 7.2).
 *
 * @package NextTemplateHierarchyLens
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the status and tree node of each template to the templates REST API.
 */
final class NTMHL_REST {

	/**
	 * Name of the REST field.
	 */
	const FIELD = 'ntmhl';

	/**
	 * The builder of the current request, created on first use.
	 *
	 * @var NTMHL_Hierarchy_Builder|null
	 */
	private static $builder = null;

	/**
	 * Registers the REST field. Hooked to `rest_api_init`.
	 *
	 * @return void
	 */
	public static function register() {
		register_rest_field(
			'wp_template',
			self::FIELD,
			array(
				'get_callback' => array( __CLASS__, 'get_field' ),
				'schema'       => self::schema(),
			)
		);
	}

	/**
	 * Properties of a template the field is computed from.
	 */
	const SOURCE_PROPERTIES = array( 'slug', 'source', 'origin', 'has_theme_file', 'is_custom' );

	/**
	 * Computes the field for a template.
	 *
	 * It reads the template from the prepared response. When a request
	 * limited with `_fields` left out some of the properties it needs, it
	 * loads the template by its `id` instead.
	 *
	 * @param array $data Prepared response data of the template.
	 * @return array|null The field, or null when the template cannot be read.
	 */
	public static function get_field( $data ) {
		$data = self::template_properties( $data );
		if ( null === $data ) {
			return null;
		}

		$status = NTMHL_Status_Resolver::resolve( $data );

		/**
		 * Filters the customization status of a template.
		 *
		 * @param string $status `theme`, `plugin`, `customized` or `user`.
		 * @param array  $data   Prepared response data of the template.
		 */
		$filtered = apply_filters( 'ntmhl_template_status', $status, $data );
		if ( in_array( $filtered, NTMHL_Status_Resolver::all(), true ) ) {
			$status = $filtered;
		}

		return array( 'status' => $status ) + self::builder()->build( $data );
	}

	/**
	 * Returns the properties the field is computed from.
	 *
	 * @param mixed $data Prepared response data of the template.
	 * @return array|null The properties, or null when they cannot be read.
	 */
	private static function template_properties( $data ) {
		if ( ! is_array( $data ) ) {
			return null;
		}

		$missing = array_diff( self::SOURCE_PROPERTIES, array_keys( $data ) );
		if ( empty( $missing ) && '' !== (string) $data['slug'] ) {
			return $data;
		}

		if ( empty( $data['id'] ) || ! is_string( $data['id'] ) ) {
			return null;
		}

		$template = get_block_template( $data['id'], 'wp_template' );
		if ( ! $template ) {
			return null;
		}

		$properties = array( 'id' => $template->id );
		foreach ( self::SOURCE_PROPERTIES as $property ) {
			$properties[ $property ] = $template->$property;
		}
		return $properties;
	}

	/**
	 * Forgets the builder, so the next field reads the site again. Used when
	 * the templates change during a request, and by tests.
	 *
	 * @return void
	 */
	public static function reset() {
		self::$builder = null;
	}

	/**
	 * Returns the builder of the current request.
	 *
	 * @return NTMHL_Hierarchy_Builder
	 */
	private static function builder() {
		if ( null === self::$builder ) {
			self::$builder = new NTMHL_Hierarchy_Builder( NTMHL_Site_Context::from_wordpress() );
		}
		return self::$builder;
	}

	/**
	 * Returns the JSON schema of the field.
	 *
	 * @return array
	 */
	public static function schema() {
		$slug_and_existence = array(
			'type'       => 'object',
			'properties' => array(
				'slug'   => array( 'type' => 'string' ),
				'exists' => array( 'type' => 'boolean' ),
			),
		);

		return array(
			'description' => __( 'Customization status and position in the template hierarchy, added by NExT Template Hierarchy Lens.', 'next-template-hierarchy-lens' ),
			'type'        => array( 'object', 'null' ),
			'context'     => array( 'view', 'edit' ),
			'readonly'    => true,
			'properties'  => array(
				'status'             => array(
					'type' => 'string',
					'enum' => NTMHL_Status_Resolver::all(),
				),
				'group'              => array(
					'type'       => 'object',
					'properties' => array(
						'key'   => array( 'type' => 'string' ),
						'label' => array( 'type' => 'string' ),
						'order' => array( 'type' => 'integer' ),
						'sort'  => array( 'type' => 'string' ),
					),
				),
				'parent'             => array( 'type' => array( 'string', 'null' ) ),
				'ancestors'          => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'slug'   => array( 'type' => 'string' ),
							'title'  => array( 'type' => 'string' ),
							'exists' => array( 'type' => 'boolean' ),
						),
					),
				),
				'depth'              => array( 'type' => 'integer' ),
				'sort_key'           => array( 'type' => 'string' ),
				'related_post_types' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'name'  => array( 'type' => 'string' ),
							'label' => array( 'type' => 'string' ),
						),
					),
				),
				'fallback'           => array(
					'type'       => 'object',
					'properties' => array(
						'chain' => array(
							'type'  => 'array',
							'items' => $slug_and_existence,
						),
						'next'  => array( 'type' => array( 'string', 'null' ) ),
					),
				),
			),
		);
	}
}
