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
	 * Slug of the view of edited templates (F2).
	 */
	const CUSTOMIZED_VIEW = 'ntmhl-customized';

	/**
	 * Slug of the hierarchy view (F3).
	 */
	const TREE_VIEW = 'ntmhl-tree';

	/**
	 * Templates per page of the hierarchy view: enough for a group not to be
	 * split across pages on most sites.
	 */
	const TREE_PER_PAGE = 100;

	/**
	 * Registers the hooks. Runs after core's own callback (priority 10).
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_filter( 'get_entity_view_config_posttype_wp_template', array( __CLASS__, 'patch_templates' ), 20 );
	}

	/**
	 * Shows the customization status in the default view of templates, and
	 * adds the views of edited templates and of the hierarchy to the sidebar.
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
				// A list of views merges by slug: these are appended after the
				// views of core.
				'view_list'    => array(
					self::customized_view(),
					self::tree_view(),
				),
			),
			self::SCHEMA_VERSION
		);

		return $data;
	}

	/**
	 * Returns the view of edited templates: the default view, with a filter
	 * the user cannot remove (F2).
	 *
	 * @return array
	 */
	public static function customized_view() {
		return array(
			'title' => __( 'Customized', 'next-template-hierarchy-lens' ),
			'slug'  => self::CUSTOMIZED_VIEW,
			'view'  => array(
				'filters' => array(
					array(
						'field'    => NTMHL_Entity_Fields::STATUS_FIELD,
						'operator' => 'isAny',
						'value'    => NTMHL_Status_Resolver::edited(),
						'isLocked' => true,
					),
				),
			),
		);
	}

	/**
	 * Returns the hierarchy view: a table grouped by post type and sorted in
	 * tree order, with the tree as its title (F3).
	 *
	 * @return array
	 */
	public static function tree_view() {
		return array(
			'title' => __( 'Template hierarchy', 'next-template-hierarchy-lens' ),
			'slug'  => self::TREE_VIEW,
			'view'  => array(
				'type'            => 'table',
				'titleField'      => NTMHL_Entity_Fields::TREE_FIELD,
				'showMedia'       => false,
				// The description of core would break the lines of the tree.
				'showDescription' => false,
				'groupBy'         => array(
					'field'     => NTMHL_Entity_Fields::GROUP_FIELD,
					'direction' => 'asc',
					'showLabel' => false,
				),
				'sort'            => array(
					'field'     => NTMHL_Entity_Fields::TREE_FIELD,
					'direction' => 'asc',
				),
				'fields'          => array(
					NTMHL_Entity_Fields::STATUS_FIELD,
					NTMHL_Entity_Fields::FALLBACK_FIELD,
				),
				'perPage'         => self::TREE_PER_PAGE,
			),
		);
	}
}
