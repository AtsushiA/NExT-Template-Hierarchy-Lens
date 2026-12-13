/**
 * E2E tests of the template parts support of NExT Template Hierarchy Lens
 * (SPEC F5, 9.2).
 *
 * Twenty Twenty-Five, with its `footer` customized and one template part
 * created by the user.
 */
import type { Page } from '@playwright/test';
import {
	test,
	expect,
	type Admin,
} from '@wordpress/e2e-test-utils-playwright';

const THEME = 'twentytwentyfive';
const PLUGIN = 'next-template-hierarchy-lens';

const CONTENT = '<!-- wp:paragraph --><p>E2E</p><!-- /wp:paragraph -->';

/**
 * Opens the list of template parts of an area, in the Patterns screen.
 *
 * @param admin      Admin fixture.
 * @param page       Page.
 * @param categoryId `all-parts`, or the slug of an area.
 */
async function openParts( admin: Admin, page: Page, categoryId: string ) {
	await admin.visitAdminPage(
		'site-editor.php',
		`p=%2Fpattern&postType=wp_template_part&categoryId=${ categoryId }`
	);
	await expect( getCards( page ).first() ).toBeVisible();
}

/**
 * Returns the cards of the template parts the list shows. The list has no
 * "N items" footer when none of its parts has a bulk action, as with only
 * unchanged parts of the theme.
 *
 * @param page Page.
 */
function getCards( page: Page ) {
	return page.locator( '.dataviews-view-grid__card' );
}

test.describe( 'Template parts', () => {
	let previousTheme: string;

	test.beforeAll( async ( { requestUtils } ) => {
		const [ active ] = await requestUtils.rest( {
			path: '/wp/v2/themes',
			params: { status: 'active' },
		} );
		previousTheme = active.stylesheet;

		await requestUtils.activatePlugin( PLUGIN );
		await requestUtils.activateTheme( THEME );
		await requestUtils.deleteAllTemplates( 'wp_template_part' );

		// A part of the theme edited in the Site Editor: customized.
		await requestUtils.rest( {
			method: 'POST',
			path: `/wp/v2/template-parts/${ THEME }//footer`,
			data: { content: CONTENT },
		} );

		// A part the theme does not have: created by the user.
		await requestUtils.createTemplate( 'wp_template_part', {
			slug: 'ntmhl-promo',
			title: 'Promo banner',
			area: 'uncategorized',
			content: CONTENT,
		} );
	} );

	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.resetPreferences();
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllTemplates( 'wp_template_part' );
		await requestUtils.resetPreferences();
		await requestUtils.activateTheme( previousTheme );
	} );

	test( 'shows a badge on edited template parts only (F5)', async ( {
		admin,
		page,
	} ) => {
		await openParts( admin, page, 'all-parts' );

		const customized = page.locator( '.ntmhl-badge.is-customized' );
		await expect( customized ).toHaveCount( 1 );
		await expect( customized ).toHaveText( 'Customized' );
		await expect( customized ).toHaveAttribute( 'title', /^Last modified: / );

		const user = page.locator( '.ntmhl-badge.is-user' );
		await expect( user ).toHaveCount( 1 );
		await expect( user ).toHaveText( 'Created by user' );
	} );

	test( 'filters template parts by customization status (F5)', async ( {
		admin,
		page,
	} ) => {
		await openParts( admin, page, 'all-parts' );
		const total = await getCards( page ).count();

		await page.getByRole( 'button', { name: 'Customization' } ).click();
		const dialog = page.getByRole( 'dialog' );
		await dialog.getByRole( 'option', { name: 'Customized' } ).click();
		await expect( getCards( page ) ).toHaveCount( 1 );

		await dialog.getByRole( 'option', { name: 'Created by user' } ).click();
		await expect( getCards( page ) ).toHaveCount( 2 );

		await dialog.getByRole( 'combobox', { name: 'Conditions' } ).click();
		await page.getByRole( 'option', { name: /is none of/i } ).click();
		await expect( getCards( page ) ).toHaveCount( total - 2 );
		await expect( page.locator( '.ntmhl-badge' ) ).toHaveCount( 0 );
	} );

	test( 'keeps the filter in the views of the areas (F5)', async ( {
		admin,
		page,
	} ) => {
		await openParts( admin, page, 'footer' );
		expect( await getCards( page ).count() ).toBeGreaterThan( 1 );

		// Parts share one stored view: a filter set in "All template parts"
		// also applies to the areas, in place of a "Customized" view (R8).
		await openParts( admin, page, 'all-parts' );
		await page.getByRole( 'button', { name: 'Customization' } ).click();
		await page
			.getByRole( 'dialog' )
			.getByRole( 'option', { name: 'Customized' } )
			.click();
		await expect( getCards( page ) ).toHaveCount( 1 );
		await page.keyboard.press( 'Escape' );

		await page
			.locator( '.edit-site-sidebar-navigation-screen-patterns__group' )
			.getByText( 'Footer', { exact: true } )
			.click();

		await expect(
			page.getByRole( 'heading', { level: 2, name: 'Footer' } )
		).toBeVisible();
		await expect(
			page.getByRole( 'button', { name: 'Customization includes: Customized' } )
		).toBeVisible();
		await expect( getCards( page ) ).toHaveCount( 1 );
		await expect( page.locator( '.ntmhl-badge.is-customized' ) ).toHaveCount( 1 );
	} );
} );
