<?php
/**
 * Stores the templates of the example of SPEC 5.4 in the active theme, as
 * the Site Editor does when a user adds them. Needs the fixtures plugin.
 *
 * Usage: npx wp-env run cli --env-cwd=wp-content/plugins/NExT-template-hierarchy-lens wp eval-file tests/e2e/fixtures/create-templates.php
 *
 * @package NextTemplateHierarchyLens
 */

defined( 'ABSPATH' ) || exit;

$ntmhl_templates = array(
	'category-news'      => 'Category: News',
	'taxonomy-genre'     => 'Genres',
	'taxonomy-genre-new' => 'Genre: New products',
	'taxonomy-area'      => 'Areas',
	'single-news'        => 'Single item: News',
);

foreach ( $ntmhl_templates as $ntmhl_slug => $ntmhl_title ) {
	$ntmhl_existing = get_block_template( get_stylesheet() . '//' . $ntmhl_slug );
	if ( $ntmhl_existing && 'custom' === $ntmhl_existing->source ) {
		WP_CLI::log( "Exists: {$ntmhl_slug}" );
		continue;
	}

	$ntmhl_id = wp_insert_post(
		array(
			'post_type'    => 'wp_template',
			'post_name'    => $ntmhl_slug,
			'post_title'   => $ntmhl_title,
			'post_status'  => 'publish',
			'post_content' => '<!-- wp:paragraph --><p>' . esc_html( $ntmhl_title ) . '</p><!-- /wp:paragraph -->',
		),
		true
	);
	if ( is_wp_error( $ntmhl_id ) ) {
		WP_CLI::error( $ntmhl_id );
	}

	// `tax_input` needs a user who can assign terms: WP-CLI has none.
	wp_set_post_terms( $ntmhl_id, get_stylesheet(), 'wp_theme' );
	// Created from a suggestion of the Site Editor, not a custom template.
	update_post_meta( $ntmhl_id, 'is_wp_suggestion', true );
	WP_CLI::log( "Created: {$ntmhl_slug} ({$ntmhl_id})" );
}
