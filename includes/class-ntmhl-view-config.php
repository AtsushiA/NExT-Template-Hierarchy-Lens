<?php
/**
 * View configuration of the templates list (SPEC 7.4).
 *
 * @package NextTemplateHierarchyLens
 */

defined( 'ABSPATH' ) || exit;

/**
 * Patches the view configuration of `wp_template`, through the filter of
 * WordPress 7.1+. It only adds to what core provides.
 */
final class NTMHL_View_Config {

	/**
	 * Schema version of the view configuration the patches are written for.
	 */
	const SCHEMA_VERSION = 1;

	/**
	 * Registers the hooks. Runs after core's own callback (priority 10).
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_filter( 'get_entity_view_config_posttype_wp_template', array( __CLASS__, 'patch_templates' ), 20 );
	}

	/**
	 * Shows the customization status in the default view of templates.
	 *
	 * @param WP_View_Config_Data $data The view configuration of templates.
	 * @return WP_View_Config_Data
	 */
	public static function patch_templates( $data ) {
		if ( ! $data instanceof WP_View_Config_Data ) {
			return $data;
		}

		$data->merge(
			array(
				'default_view' => array(
					// A list of names merges by value: this appends the field.
					'fields' => array( NTMHL_Entity_Fields::STATUS_FIELD ),
				),
			),
			self::SCHEMA_VERSION
		);

		return $data;
	}
}
