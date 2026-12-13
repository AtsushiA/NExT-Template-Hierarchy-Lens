/**
 * E2E tests of NExT Template Hierarchy Lens (SPEC 9.2).
 *
 * Twenty Twenty-Five, with the content types of the fixtures plugin and the
 * templates of the example of SPEC 5.4: `single` customized, and five
 * templates created by the user.
 */
import type { Page } from '@playwright/test';
import {
	test,
	expect,
	type Admin,
} from '@wordpress/e2e-test-utils-playwright';

const THEME = 'twentytwentyfive';
const PLUGIN = 'next-template-hierarchy-lens';
const FIXTURES_PLUGIN = 'ntmhl-e2e-fixtures';

/** Templates created by the user, as the Site Editor stores them. */
const USER_TEMPLATES = [
	[ 'category-news', 'Category: News' ],
	[ 'taxonomy-genre', 'Genres' ],
	[ 'taxonomy-genre-new', 'Genre: New products' ],
	[ 'taxonomy-area', 'Areas' ],
	[ 'single-news', 'Single item: News' ],
];

const CONTENT = '<!-- wp:paragraph --><p>E2E</p><!-- /wp:paragraph -->';

/**
 * Opens a view of the templates list.
 *
 * @param admin      Admin fixture.
 * @param page       Page.
 * @param activeView Slug of the view.
 */
async function openTemplates( admin: Admin, page: Page, activeView: string ) {
	await admin.visitAdminPage(
		'site-editor.php',
		`p=%2Ftemplate&activeView=${ activeView }`
	);
	await expect( page.getByText( /^\d+ items?$/ ) ).toBeVisible();
}

/**
 * Returns the number of templates the list shows.
 *
 * @param page Page.
 */
async function getItemCount( page: Page ) {
	const text = await page.getByText( /^\d+ items?$/ ).textContent();
	return Number.parseInt( text ?? '', 10 );
}

/**
 * Returns the group headings of the hierarchy view, in display order.
 *
 * @param page Page.
 */
function getGroupHeadings( page: Page ) {
	return page
		.locator( '.dataviews-view-table__group-header-cell' )
		.allTextContents();
}

/**
 * Returns the row of a template in the hierarchy view.
 *
 * @param page Page.
 * @param slug Template slug.
 */
function getTreeRow( page: Page, slug: string ) {
	return page.locator( 'tr.dataviews-view-table__row' ).filter( {
		has: page.locator( '.ntmhl-tree__slug', { hasText: new RegExp( `^${ slug }$` ) } ),
	} );
}

test.describe( 'Template Hierarchy Lens', () => {
	let previousTheme: string;

	test.beforeAll( async ( { requestUtils } ) => {
		const [ active ] = await requestUtils.rest( {
			path: '/wp/v2/themes',
			params: { status: 'active' },
		} );
		previousTheme = active.stylesheet;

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
	} );

	test.beforeEach( async ( { requestUtils } ) => {
		// The view the user changed is stored once for every view (R2).
		await requestUtils.resetPreferences();
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllTemplates( 'wp_template' );
		await requestUtils.resetPreferences();
		await requestUtils.deactivatePlugin( FIXTURES_PLUGIN );
		await requestUtils.activateTheme( previousTheme );
	} );

	test( 'shows a badge on edited templates only (F1)', async ( {
		admin,
		page,
	} ) => {
		await openTemplates( admin, page, 'all' );

		const customized = page.locator( '.ntmhl-badge.is-customized' );
		await expect( customized ).toHaveCount( 1 );
		await expect( customized ).toHaveText( 'Customized' );
		await expect( customized ).toHaveAttribute( 'title', /^Last modified: / );

		const user = page.locator( '.ntmhl-badge.is-user' );
		await expect( user ).toHaveCount( USER_TEMPLATES.length );
		await expect( user.first() ).toHaveText( 'Created by user' );
	} );

	test( 'lists edited templates in the "Customized" view (F2)', async ( {
		admin,
		page,
	} ) => {
		await openTemplates( admin, page, 'ntmhl-customized' );

		await expect(
			page.getByRole( 'button', {
				name: 'Customization includes: Customized, Created by user',
			} )
		).toBeVisible();
		expect( await getItemCount( page ) ).toBe( USER_TEMPLATES.length + 1 );
		await expect( page.locator( '.ntmhl-badge' ) ).toHaveCount(
			USER_TEMPLATES.length + 1
		);
	} );

	test( 'filters by customization status (F2)', async ( {
		admin,
		page,
	} ) => {
		await openTemplates( admin, page, 'all' );
		const total = await getItemCount( page );

		await page.getByRole( 'button', { name: 'Customization' } ).click();
		const dialog = page.getByRole( 'dialog' );
		await dialog.getByRole( 'option', { name: 'Customized' } ).click();
		await expect( page.getByText( /^1 item$/ ) ).toBeVisible();

		// The same option, with the "is none of" operator.
		await dialog.getByRole( 'combobox', { name: 'Conditions' } ).click();
		await page.getByRole( 'option', { name: /is none of/i } ).click();
		await expect(
			page.getByText( new RegExp( `^${ total - 1 } items$` ) )
		).toBeVisible();
	} );

	test( 'shows the templates as a tree (F3, F4)', async ( {
		admin,
		page,
	} ) => {
		await openTemplates( admin, page, 'ntmhl-tree' );

		// Groups in the order of SPEC 5.2.
		const headings = await getGroupHeadings( page );
		expect( headings.slice( 0, 6 ) ).toEqual( [
			'Site-wide',
			'Posts',
			'Pages',
			'News (news)',
			'Shared taxonomies',
			'Custom templates',
		] );

		// The taxonomy of news under the archive of news, which does not
		// exist (rule #14), and its term below it.
		const genre = getTreeRow( page, 'taxonomy-genre' );
		await expect( genre.locator( '.ntmhl-tree' ) ).toHaveAttribute(
			'style',
			/padding-inline-start: 1\.25em/
		);
		await expect( genre.locator( '.ntmhl-tree__missing' ) ).toHaveText(
			'(not created) archive-news ›'
		);
		await expect( genre.locator( '.ntmhl-visually-hidden' ) ).toHaveText(
			'Hierarchy level 2'
		);
		await expect( genre.locator( '.ntmhl-fallback' ) ).toHaveText( 'archive' );
		await expect( genre.locator( '.ntmhl-fallback' ) ).toHaveAttribute(
			'title',
			'Order of use (✓ exists, ✗ not created): taxonomy-genre ✓ › taxonomy ✗ › archive ✓ › index ✓'
		);

		const term = getTreeRow( page, 'taxonomy-genre-new' );
		await expect( term.locator( '.ntmhl-tree' ) ).toHaveAttribute(
			'style',
			/padding-inline-start: 2\.5em/
		);
		// Its existing parent has its own row: no breadcrumb.
		await expect( term.locator( '.ntmhl-tree__missing' ) ).toHaveCount( 0 );
		await expect( term.locator( '.ntmhl-fallback' ) ).toHaveText(
			'taxonomy-genre'
		);

		// Depth-first order: archives and their taxonomies, then singles.
		await expect(
			page.locator( 'tr.dataviews-view-table__row .ntmhl-tree__slug', {
				hasText: /news|genre/,
			} )
		).toHaveText( [
			'category-news',
			'taxonomy-genre',
			'taxonomy-genre-new',
			'single-news',
		] );

		// The category of posts under the posts home, through the missing
		// category template.
		await expect(
			getTreeRow( page, 'category-news' ).locator( '.ntmhl-tree__missing' )
		).toHaveText( '(not created) category ›' );
	} );

	test( 'names the post types of a shared taxonomy (F3-5)', async ( {
		admin,
		page,
	} ) => {
		await openTemplates( admin, page, 'ntmhl-tree' );

		const related = getTreeRow( page, 'taxonomy-area' ).locator(
			'.ntmhl-tree__related'
		);
		await expect( related ).toHaveText(
			'Related: Posts, Events, News and 2 more'
		);
		await expect( related ).toHaveAttribute(
			'title',
			'Posts, Events, News, Products, Shops'
		);
	} );

	test( 'opens the template from the tree (F3-2)', async ( {
		admin,
		page,
	} ) => {
		await openTemplates( admin, page, 'ntmhl-tree' );

		await getTreeRow( page, 'taxonomy-genre' )
			.locator( '.ntmhl-tree__title' )
			.click();

		await expect( page ).toHaveURL(
			new RegExp(
				`p=%2Fwp_template%2F${ THEME }%2F%2Ftaxonomy-genre.*canvas=edit`
			)
		);
	} );

	test( 'keeps the group order when the user sorts another way (R2)', async ( {
		admin,
		page,
		requestUtils,
	} ) => {
		await openTemplates( admin, page, 'ntmhl-tree' );
		const headings = await getGroupHeadings( page );

		// As if the user sorted "All templates" by title, descending.
		await requestUtils.setPreferences( 'core/views', {
			'dataviews-postType-wp_template-default': {
				sort: { field: 'title', direction: 'desc' },
			},
		} );
		await openTemplates( admin, page, 'ntmhl-tree' );

		// The sort of the user applies inside the groups...
		await expect(
			page.locator( 'tr.dataviews-view-table__row .ntmhl-tree__slug', {
				hasText: /news|genre/,
			} )
		).toHaveText( [
			'category-news',
			'single-news',
			'taxonomy-genre',
			'taxonomy-genre-new',
		] );
		// ...but the groups keep their order.
		expect( await getGroupHeadings( page ) ).toEqual( headings );
	} );
} );
