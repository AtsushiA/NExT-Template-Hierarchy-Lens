<?php
/**
 * PHPUnit bootstrap file for Integration tests (WordPress test suite).
 *
 * @package NextTemplateHierarchyLens
 */

// Composer autoloader.
require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

$ntmhl_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $ntmhl_tests_dir ) {
	$ntmhl_tests_dir = '/tmp/wordpress-tests-lib';
}

// WordPress test library.
require $ntmhl_tests_dir . '/includes/functions.php';

/**
 * Load the plugin under test.
 */
function _manually_load_plugin() {
	require dirname( __DIR__, 2 ) . '/next-template-hierarchy-lens.php';
}
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Bootstrap WordPress test environment.
require $ntmhl_tests_dir . '/includes/bootstrap.php';
