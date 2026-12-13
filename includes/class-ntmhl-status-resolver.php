<?php
/**
 * Customization status of a template (SPEC F1).
 *
 * @package NextTemplateHierarchyLens
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tells where a template comes from and whether it was edited.
 *
 * Pure: it reads only the properties it is given, so it can be tested
 * without WordPress.
 */
final class NTMHL_Status_Resolver {

	/** Provided by the theme, unchanged. */
	const THEME = 'theme';

	/** Provided by a plugin, unchanged. */
	const PLUGIN = 'plugin';

	/** Provided by the theme or a plugin, then edited (can be reset). */
	const CUSTOMIZED = 'customized';

	/** Created by a user, with no theme file behind it. */
	const USER = 'user';

	/**
	 * Returns every status, in display order.
	 *
	 * @return string[]
	 */
	public static function all() {
		return array( self::THEME, self::PLUGIN, self::CUSTOMIZED, self::USER );
	}

	/**
	 * Returns the statuses of templates stored in the database: the ones of
	 * the "Customized" view (F2).
	 *
	 * @return string[]
	 */
	public static function edited() {
		return array( self::CUSTOMIZED, self::USER );
	}

	/**
	 * Returns the status of a template.
	 *
	 * The rules are evaluated in order, see SPEC F1:
	 * 1. `source = theme`                            → theme
	 * 2. `source = plugin`                           → plugin
	 * 3. `source = custom` and `has_theme_file`      → customized (theme template edited)
	 * 4. `source = custom` and `origin = plugin`     → customized (plugin template edited)
	 * 5. any other `source = custom`                 → user
	 *
	 * @param array $template Template properties: `source`, `origin`, `has_theme_file`.
	 * @return string One of the class constants.
	 */
	public static function resolve( array $template ) {
		$source = isset( $template['source'] ) ? (string) $template['source'] : '';
		$origin = isset( $template['origin'] ) ? (string) $template['origin'] : '';

		if ( 'theme' === $source ) {
			return self::THEME;
		}

		if ( 'plugin' === $source ) {
			return self::PLUGIN;
		}

		if ( ! empty( $template['has_theme_file'] ) ) {
			return self::CUSTOMIZED;
		}

		if ( 'plugin' === $origin ) {
			return self::CUSTOMIZED;
		}

		return self::USER;
	}

	/**
	 * Whether a status means the template is stored in the database.
	 *
	 * @param string $status A status.
	 * @return bool
	 */
	public static function is_edited( $status ) {
		return in_array( $status, self::edited(), true );
	}
}
