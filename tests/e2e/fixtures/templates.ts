/**
 * Templates of the E2E tests of the template hierarchy (SPEC 9.2): Twenty
 * Twenty-Five, with the content types of the fixtures plugin and the
 * templates of the example of SPEC 5.4: `single` customized, and five
 * templates created by the user.
 */
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

export const THEME = 'twentytwentyfive';
export const PLUGIN = 'next-template-hierarchy-lens';
export const FIXTURES_PLUGIN = 'ntmhl-e2e-fixtures';

/** Templates created by the user, as the Site Editor stores them. */
export const USER_TEMPLATES = [
	[ 'category-news', 'Category: News' ],
	[ 'taxonomy-genre', 'Genres' ],
	[ 'taxonomy-genre-new', 'Genre: New products' ],
	[ 'taxonomy-area', 'Areas' ],
	[ 'single-news', 'Single item: News' ],
];

export const CONTENT =
	'<!-- wp:paragraph --><p>E2E</p><!-- /wp:paragraph -->';

/**
 * Activates the plugins and the theme, and creates the templates.
 *
 * @param requestUtils Request utils.
 * @return The stylesheet of the theme that was active, to restore it.
 */
export async function setUpTemplates(
	requestUtils: RequestUtils
): Promise< string > {
	const [ active ] = await requestUtils.rest( {
		path: '/wp/v2/themes',
		params: { status: 'active' },
	} );

	// PHPUnit can reset the tests site: make sure the plugin is active.
	await requestUtils.activatePlugin( PLUGIN );
	await requestUtils.activatePlugin( FIXTURES_PLUGIN );
	await requestUtils.activateTheme( THEME );
	await requestUtils.deleteAllTemplates( 'wp_template' );

	// A theme template edited in the Site Editor: customized.
	await requestUtils.rest( {
		method: 'POST',
		path: `/wp/v2/templates/${ THEME }//single`,
		data: { content: CONTENT },
	} );

	// Templates the theme does not have: created by the user.
	for ( const [ slug, title ] of USER_TEMPLATES ) {
		await requestUtils.createTemplate( 'wp_template', {
			slug,
			title,
			content: CONTENT,
		} );
	}

	return active.stylesheet;
}

/**
 * Deletes the templates and restores the site.
 *
 * @param requestUtils  Request utils.
 * @param previousTheme Stylesheet of the theme to activate again.
 */
export async function tearDownTemplates(
	requestUtils: RequestUtils,
	previousTheme: string
) {
	await requestUtils.deleteAllTemplates( 'wp_template' );
	await requestUtils.resetPreferences();
	await requestUtils.deactivatePlugin( FIXTURES_PLUGIN );
	await requestUtils.activateTheme( previousTheme );
}
