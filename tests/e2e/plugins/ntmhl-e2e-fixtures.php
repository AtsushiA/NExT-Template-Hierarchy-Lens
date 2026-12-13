<?php
/**
 * Plugin Name: NTMHL E2E fixtures
 * Description: Content types of the example of SPEC 5.4, for the E2E tests and manual checks of NExT Template Hierarchy Lens. Mapped into both wp-env environments, inactive by default.
 * Version:     0.1.0
 * License:     GPL-2.0-or-later
 *
 * @package NextTemplateHierarchyLens
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		$post_type = array(
			'public'       => true,
			'show_in_rest' => true,
		);

		// A post type with an archive, and its own taxonomy (rule #14).
		register_post_type(
			'news',
			$post_type + array(
				'has_archive' => true,
				'label'       => 'News',
			)
		);
		register_taxonomy(
			'genre',
			array( 'news' ),
			array(
				'public'       => true,
				'show_in_rest' => true,
				'label'        => 'Genres',
			)
		);

		// Post types without archive, to give a shared taxonomy more than
		// three post types (F3-5).
		foreach ( array(
			'event'   => 'Events',
			'product' => 'Products',
			'shop'    => 'Shops',
		) as $name => $label ) {
			register_post_type( $name, $post_type + array( 'label' => $label ) );
		}

		// A taxonomy shared by posts and the other post types (rule #15).
		register_taxonomy(
			'area',
			array( 'post', 'news', 'event', 'product', 'shop' ),
			array(
				'public'       => true,
				'show_in_rest' => true,
				'label'        => 'Areas',
			)
		);
	}
);
