/**
 * E2E tests of the template hierarchy screen, Appearance > Template
 * hierarchy (SPEC F6, 9.2 items 11 to 14).
 */
import type { Page } from '@playwright/test';
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import {
	THEME,
	setUpTemplates,
	tearDownTemplates,
} from './fixtures/templates';

/**
 * Returns the row of a template.
 *
 * @param page Page.
 * @param slug Template slug.
 */
function getRow( page: Page, slug: string ) {
	return page.locator( `tr.ntmhl-hierarchy__row[data-slug="${ slug }"]` );
}

test.describe( 'Template hierarchy screen', () => {
	let previousTheme: string;

	test.beforeAll( async ( { requestUtils } ) => {
		previousTheme = await setUpTemplates( requestUtils );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await tearDownTemplates( requestUtils, previousTheme );
	} );

	test( 'shows the logical tree with the missing templates (F6)', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( 'themes.php' );
		await page
			.locator( '#menu-appearance' )
			.getByRole( 'link', { name: 'Template hierarchy' } )
			.click();

		await expect( page ).toHaveURL( /themes\.php\?page=ntmhl-hierarchy$/ );
		await expect(
			page.getByRole( 'heading', { level: 1, name: 'Template hierarchy' } )
		).toBeVisible();
		await expect( page.locator( '.ntmhl-hierarchy__count' ) ).toHaveText(
			/^\d+ templates \(\d+ not created\)$/
		);

		// Groups in the order of the hierarchy view (SPEC 5.2).
		const groups = await page
			.locator( '.ntmhl-hierarchy__group th' )
			.allTextContents();
		expect( groups.slice( 0, 3 ) ).toEqual( [ 'Site-wide', 'Posts', 'Pages' ] );
		expect(
			groups.filter( ( group ) =>
				[ 'News (news)', 'Shared taxonomies', 'Custom templates' ].includes(
					group
				)
			)
		).toEqual( [ 'News (news)', 'Shared taxonomies', 'Custom templates' ] );

		// The archive of news does not exist: a node of its own.
		const archive = getRow( page, 'archive-news' );
		await expect( archive ).toHaveClass( /is-missing/ );
		await expect( archive ).toContainText( 'Archive: News' );
		await expect( archive ).toContainText( 'Not created' );
		await expect( archive.locator( 'a' ) ).toHaveCount( 0 );

		const genre = getRow( page, 'taxonomy-genre' );
		await expect( genre ).toHaveAttribute( 'data-parent', 'archive-news' );
		await expect( genre.locator( '.ntmhl-badge' ) ).toHaveText(
			'Created by user'
		);
		await expect( getRow( page, 'single' ).locator( '.ntmhl-badge' ) ).toHaveText(
			'Customized'
		);
	} );

	test( 'switches to the fallback order (F6-3)', async ( { admin, page } ) => {
		await admin.visitAdminPage( 'themes.php', 'page=ntmhl-hierarchy' );
		await page.getByRole( 'link', { name: 'Fallback order' } ).click();

		await expect( page ).toHaveURL( /mode=fallback/ );
		await expect(
			page.getByRole( 'link', { name: 'Fallback order' } )
		).toHaveAttribute( 'aria-current', 'page' );
		await expect( page.locator( '.ntmhl-hierarchy__group' ) ).toHaveCount( 0 );

		// The genre falls back to the missing `taxonomy`, then to `archive`.
		const genre = getRow( page, 'taxonomy-genre' );
		await expect( genre ).toHaveAttribute( 'data-parent', 'taxonomy' );
		await expect( genre.locator( '.ntmhl-fallback' ) ).toHaveText( 'archive' );
		await expect( getRow( page, 'taxonomy' ) ).toHaveClass( /is-missing/ );
		await expect( getRow( page, 'taxonomy' ) ).toHaveAttribute(
			'data-parent',
			'archive'
		);
		await expect( getRow( page, 'index' ) ).toHaveAttribute( 'data-parent', '' );
	} );

	test( 'hides the missing templates (F6-4)', async ( { admin, page } ) => {
		await admin.visitAdminPage(
			'themes.php',
			'page=ntmhl-hierarchy&mode=fallback'
		);
		await page.getByRole( 'link', { name: 'Hide missing templates' } ).click();

		await expect( page ).toHaveURL( /mode=fallback&missing=0/ );
		await expect( page.locator( '.ntmhl-hierarchy__row' ).first() ).toBeVisible();
		await expect( page.locator( '.ntmhl-hierarchy__row.is-missing' ) ).toHaveCount(
			0
		);
		await expect( page.locator( '.ntmhl-hierarchy__count' ) ).toHaveText(
			/^\d+ templates$/
		);
		// Under the nearest existing ancestor: `taxonomy` does not exist.
		await expect( getRow( page, 'taxonomy-genre' ) ).toHaveAttribute(
			'data-parent',
			'archive'
		);

		// The other mode keeps the missing templates hidden.
		await page.getByRole( 'link', { name: 'Logical tree' } ).click();
		await expect( page ).toHaveURL( /page=ntmhl-hierarchy&missing=0$/ );
		await expect( getRow( page, 'archive-news' ) ).toHaveCount( 0 );
		await expect( getRow( page, 'taxonomy-genre' ) ).toHaveAttribute(
			'data-parent',
			''
		);

		await page.getByRole( 'link', { name: 'Show missing templates' } ).click();
		await expect( getRow( page, 'archive-news' ) ).toHaveCount( 1 );
	} );

	test( 'fits a narrow screen (F6-5)', async ( { admin, page } ) => {
		await page.setViewportSize( { width: 390, height: 844 } );
		await admin.visitAdminPage(
			'themes.php',
			'page=ntmhl-hierarchy&mode=fallback'
		);

		// No horizontal scroll: the cells stack below each template.
		const overflow = await page.evaluate(
			() =>
				document.documentElement.scrollWidth -
				document.documentElement.clientWidth
		);
		expect( overflow ).toBeLessThanOrEqual( 0 );
		await expect( page.locator( '.ntmhl-hierarchy__table thead' ) ).toBeHidden();

		const single = getRow( page, 'single' );
		await expect( single.locator( '.ntmhl-badge' ) ).toBeVisible();
		await expect( single.locator( '.ntmhl-fallback' ) ).toBeVisible();
		const [ node, uses ] = await Promise.all( [
			single.locator( '.column-template' ).boundingBox(),
			single.locator( '.column-uses' ).boundingBox(),
		] );
		expect( uses!.y ).toBeGreaterThan( node!.y );
	} );

	test( 'opens a template in the Site Editor (F6-5)', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( 'themes.php', 'page=ntmhl-hierarchy' );
		await getRow( page, 'taxonomy-genre' )
			.getByRole( 'link', { name: 'Genres' } )
			.click();

		await expect( page ).toHaveURL(
			new RegExp(
				`site-editor\\.php\\?p=%2Fwp_template%2F${ THEME }%2F%2Ftaxonomy-genre&canvas=edit`
			)
		);
		await expect( page.locator( 'iframe[name="editor-canvas"]' ) ).toBeVisible();
	} );
} );
