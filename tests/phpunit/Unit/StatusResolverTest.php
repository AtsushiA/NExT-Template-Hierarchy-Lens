<?php
/**
 * Tests of NTMHL_Status_Resolver (SPEC F1).
 *
 * @package NextTemplateHierarchyLens
 */

namespace NextTemplateHierarchyLens\Tests\Unit;

use Brain\Monkey\Filters;
use NTMHL_Status_Resolver;
use Yoast\WPTestUtils\BrainMonkey\TestCase;

/**
 * Covers the five rules of the status table and the old data without origin.
 */
final class StatusResolverTest extends TestCase {

	/**
	 * Cases of the SPEC F1 table, plus legacy data.
	 *
	 * @return array
	 */
	public static function data_statuses() {
		return array(
			'1: theme file, unchanged'         => array(
				array(
					'source'         => 'theme',
					'origin'         => null,
					'has_theme_file' => true,
				),
				'theme',
			),
			'2: plugin template, unchanged'    => array(
				array(
					'source'         => 'plugin',
					'origin'         => 'plugin',
					'has_theme_file' => false,
				),
				'plugin',
			),
			'3: theme template edited'         => array(
				array(
					'source'         => 'custom',
					'origin'         => 'theme',
					'has_theme_file' => true,
				),
				'customized',
			),
			'3: legacy edit without origin'    => array(
				array(
					'source'         => 'custom',
					'origin'         => null,
					'has_theme_file' => true,
				),
				'customized',
			),
			'4: plugin template edited'        => array(
				array(
					'source'         => 'custom',
					'origin'         => 'plugin',
					'has_theme_file' => false,
				),
				'customized',
			),
			'5: created by a user'             => array(
				array(
					'source'         => 'custom',
					'origin'         => null,
					'has_theme_file' => false,
				),
				'user',
			),
			'5: missing properties are a user' => array(
				array( 'source' => 'custom' ),
				'user',
			),
		);
	}

	/**
	 * Resolves each case of the table.
	 *
	 * @dataProvider data_statuses
	 *
	 * @param array  $template Template properties.
	 * @param string $expected Expected status.
	 */
	public function test_resolve( array $template, $expected ) {
		$this->assertSame( $expected, NTMHL_Status_Resolver::resolve( $template ) );
	}

	/**
	 * Only templates stored in the database count as edited (SPEC F2, Q1).
	 */
	public function test_is_edited() {
		$this->assertFalse( NTMHL_Status_Resolver::is_edited( 'theme' ) );
		$this->assertFalse( NTMHL_Status_Resolver::is_edited( 'plugin' ) );
		$this->assertTrue( NTMHL_Status_Resolver::is_edited( 'customized' ) );
		$this->assertTrue( NTMHL_Status_Resolver::is_edited( 'user' ) );
	}

	/**
	 * Lists the statuses in display order.
	 */
	public function test_all() {
		$this->assertSame( array( 'theme', 'plugin', 'customized', 'user' ), NTMHL_Status_Resolver::all() );
	}

	/**
	 * The edited statuses are the ones `is_edited()` accepts, in display order.
	 */
	public function test_edited() {
		$edited = NTMHL_Status_Resolver::edited();

		$this->assertSame( array( 'customized', 'user' ), $edited );
		$this->assertSame( $edited, array_values( array_filter( NTMHL_Status_Resolver::all(), array( 'NTMHL_Status_Resolver', 'is_edited' ) ) ) );
	}

	/**
	 * The filtered status passes the template and the post type to the
	 * `ntmhl_template_status` filter, and keeps only known statuses.
	 */
	public function test_filtered() {
		$template = array(
			'slug'           => 'header',
			'source'         => 'theme',
			'has_theme_file' => true,
		);

		Filters\expectApplied( 'ntmhl_template_status' )
			->once()
			->with( 'theme', $template, 'wp_template_part' )
			->andReturn( 'user' );
		$this->assertSame( 'user', NTMHL_Status_Resolver::filtered( $template, 'wp_template_part' ) );

		Filters\expectApplied( 'ntmhl_template_status' )
			->once()
			->with( 'theme', $template, 'wp_template' )
			->andReturn( 'not-a-status' );
		$this->assertSame( 'theme', NTMHL_Status_Resolver::filtered( $template ) );
	}
}
