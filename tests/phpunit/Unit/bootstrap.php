<?php
/**
 * PHPUnit bootstrap file for Unit tests (no WordPress).
 *
 * @package NextTemplateHierarchyLens
 */

// The plugin files exit without ABSPATH.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}

require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

require_once dirname( __DIR__, 3 ) . '/includes/class-ntmhl-status-resolver.php';
require_once dirname( __DIR__, 3 ) . '/includes/class-ntmhl-site-context.php';
require_once dirname( __DIR__, 3 ) . '/includes/class-ntmhl-hierarchy-builder.php';
require_once dirname( __DIR__, 3 ) . '/includes/class-ntmhl-template-tree.php';
require_once dirname( __DIR__, 3 ) . '/includes/class-ntmhl-template-trace.php';
require_once __DIR__ . '/Fixtures/class-site-fixture.php';
