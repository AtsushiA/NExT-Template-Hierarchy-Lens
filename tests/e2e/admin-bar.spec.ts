/**
 * E2E tests of the template of public pages in the admin bar (SPEC F7, 9.2
 * items 16 to 19).
 */
import { request, type Page } from '@playwright/test';
import {
	test,
	expect,
	RequestUtils,
} from '@wordpress/e2e-test-utils-playwright';
import {
	THEME,
	setUpTemplates,
	tearDownTemplates,
} from './fixtures/templates';

/** A user without `edit_theme_options` (F7-1). */
const EDITOR = {
	username: 'ntmhl-editor',
	email: 'ntmhl-editor@example.com',
	password: 'ntmhl-editor-password',
	roles: [ 'editor' ],
};

const EDITOR_STATE = 'tests/e2e/.auth/ntmhl-editor.json';

/**
 * `single` of the theme, customized: the header and footer parts of the
 * theme, and a pattern of the theme between them (F7-3-3, F7-3-4).
 */
const SINGLE_CONTENT = [
	'<!-- wp:template-part {"slug":"header","tagName":"header"} /-->',
	'<!-- wp:paragraph --><p>E2E</p><!-- /wp:paragraph -->',
	`<!-- wp:pattern {"slug":"${ THEME }/post-navigation"} /-->`,
	'<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->',
].join( '\n' );

/** `footer` of the theme, customized, keeping the pattern it renders. */
const FOOTER_CONTENT = `<!-- wp:pattern {"slug":"${ THEME }/footer"} /-->`;

/**
 * Returns the node of the admin bar.
 *
 * @param page Page.
 */
function getNode( page: Page ) {
	return page.locator( '#wp-admin-bar-ntmhl-current-template' );
}

/**
 * Returns the items of a section of the dropdown.
 *
 * @param page    Page.
 * @param section Section key: template, chain, parts, patterns or screen.
 */
function getItems( page: Page, section: string ) {
	return page.locator(
		`#wp-admin-bar-ntmhl-current-template-${ section } > li.ntmhl-admin-bar__item`
	);
}

/**
 * Returns the item of the order of use with a slug.
 *
 * @param page Page.
 * @param slug Template slug.
 */
function getChainItem( page: Page, slug: string ) {
	return getItems( page, 'chain' ).filter( {
		has: page.locator( 'code', { hasText: new RegExp( `^${ slug }$` ) } ),
	} );
}

test.describe( 'Template in the admin bar of public pages', () => {
	let previousTheme: string;
	let newsLink: string;
	let postLink: string;
	const postIds: [ string, number ][] = [];

	test.beforeAll( async ( { requestUtils } ) => {
		previousTheme = await setUpTemplates( requestUtils );

		await requestUtils.deleteAllTemplates( 'wp_template_part' );
		await requestUtils.rest( {
			method: 'POST',
			path: `/wp/v2/templates/${ THEME }//single`,
			data: { content: SINGLE_CONTENT },
		} );
		await requestUtils.rest( {
			method: 'POST',
			path: `/wp/v2/template-parts/${ THEME }//footer`,
			data: { content: FOOTER_CONTENT },
		} );

		const news = await requestUtils.rest( {
			method: 'POST',
			path: '/wp/v2/news',
			data: { title: 'NTMHL news', status: 'publish' },
		} );
		const post = await requestUtils.rest( {
			method: 'POST',
			path: '/wp/v2/posts',
			data: { title: 'NTMHL post', status: 'publish' },
		} );
		postIds.push( [ 'news', news.id ], [ 'posts', post.id ] );
		newsLink = news.link;
		postLink = post.link;

		await requestUtils.deleteAllUsers();
		await requestUtils.createUser( EDITOR );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		for ( const [ base, id ] of postIds ) {
			await requestUtils.rest( {
				method: 'DELETE',
				path: `/wp/v2/${ base }/${ id }`,
				params: { force: true },
			} );
		}
		await requestUtils.deleteAllUsers();
		await requestUtils.deleteAllTemplates( 'wp_template_part' );
		await tearDownTemplates( requestUtils, previousTheme );
	} );

	test( 'shows the template created by the user and the order of use (F7-2, F7-3-2)', async ( {
		page,
	} ) => {
		await page.goto( newsLink );

		const node = getNode( page );
		await expect( node.locator( '> .ab-item' ) ).toContainText(
			'Template: Single item: News (Created by user)'
		);
		await expect( node.locator( '> a.ab-item' ) ).toHaveAttribute(
			'href',
			/site-editor\.php\?p=%2Fwp_template%2F.*single-news&canvas=edit$/
		);

		// The most specific candidate first, up to the template used.
		const chain = getItems( page, 'chain' );
		await expect( chain ).toHaveCount( 2 );
		await expect( chain.nth( 0 ) ).toHaveClass( /is-missing/ );
		await expect( chain.nth( 0 ).locator( 'code' ) ).toHaveText(
			/^single-news-ntmhl-news$/
		);
		await expect( chain.nth( 0 ) ).toContainText( 'Not created:' );
		const used = getChainItem( page, 'single-news' );
		await expect( used ).toContainText( 'Exists:' );
		await expect( used.locator( '.is-used' ) ).toHaveText( 'In use' );
		await expect( used.locator( 'a' ) ).toHaveAttribute(
			'href',
			/site-editor\.php\?p=%2Fwp_template%2F/
		);

		// The section "Template": the database, and the theme.
		const template = getItems( page, 'template' );
		await expect( template.nth( 0 ) ).toContainText( 'Single item: News' );
		await expect( template.nth( 0 ) ).toContainText( 'Created by user' );
		await expect( template.nth( 1 ) ).toHaveText( 'Source: database' );
		await expect( template.nth( 2 ) ).toHaveText( 'Theme: Twenty Twenty-Five' );
	} );

	test( 'shows the customized single template, its parts and patterns (F7-3)', async ( {
		page,
	} ) => {
		await page.goto( postLink );

		await expect( getNode( page ).locator( '> .ab-item' ) ).toContainText(
			'Template: Single Posts (Customized)'
		);

		// single-post-{slug} ✗ → single-post ✗ → single ✓ (in use).
		const chain = getItems( page, 'chain' );
		await expect( chain.locator( 'code' ) ).toHaveText( [
			'single-post-ntmhl-post',
			'single-post',
			'single',
		] );
		await expect( getChainItem( page, 'single-post' ) ).toHaveClass(
			/is-missing/
		);
		await expect(
			getChainItem( page, 'single' ).locator( '.is-used' )
		).toHaveText( 'In use' );

		// The parts in the order they were loaded, the footer customized.
		await expect(
			page.locator( '#wp-admin-bar-ntmhl-current-template-parts-heading' )
		).toHaveText( 'Template parts (2)' );
		const parts = getItems( page, 'parts' );
		await expect( parts ).toHaveCount( 2 );
		await expect( parts.nth( 0 ) ).toContainText( 'header' );
		await expect( parts.nth( 0 ) ).toContainText( '(Header)' );
		await expect( parts.nth( 0 ).locator( '.is-customized' ) ).toHaveCount( 0 );
		await expect( parts.nth( 1 ) ).toContainText( 'footer' );
		await expect( parts.nth( 1 ) ).toContainText( '(Footer)' );
		await expect( parts.nth( 1 ).locator( '.is-customized' ) ).toHaveText(
			'Customized'
		);
		await expect( parts.nth( 1 ).locator( 'a' ) ).toHaveAttribute(
			'href',
			/site-editor\.php\?p=%2Fwp_template_part%2F.*footer&canvas=edit$/
		);

		// The patterns, with the files of the theme they come from.
		const patterns = getItems( page, 'patterns' );
		const slugs = await patterns
			.locator( '.ntmhl-admin-bar__title + code' )
			.allTextContents();
		expect( slugs ).toEqual(
			expect.arrayContaining( [
				`${ THEME }/header`,
				`${ THEME }/post-navigation`,
				`${ THEME }/footer`,
			] )
		);
		await expect(
			patterns
				.filter( { hasText: `${ THEME }/footer` } )
				.locator( '.ntmhl-admin-bar__path' )
		).toHaveText( 'patterns/footer.php' );
	} );

	test( 'is not shown to users who cannot edit the theme (F7-1)', async ( {
		browser,
		baseURL,
	} ) => {
		// Log the editor in over HTTP, as the global setup does.
		const requestContext = await request.newContext( { baseURL } );
		const editorUtils = new RequestUtils( requestContext, {
			user: EDITOR,
			storageStatePath: EDITOR_STATE,
		} );
		await editorUtils.setupRest();
		await requestContext.dispose();

		const context = await browser.newContext( {
			baseURL,
			storageState: EDITOR_STATE,
		} );
		const page = await context.newPage();

		await page.goto( postLink );

		// The admin bar is there, the node is not.
		await expect( page.locator( '#wpadminbar' ) ).toBeVisible();
		await expect( getNode( page ) ).toHaveCount( 0 );

		await context.close();
	} );

	test( 'opens the template hierarchy screen at the row of the template (F7-3-5)', async ( {
		page,
	} ) => {
		await page.goto( newsLink );

		await getNode( page ).hover();
		const link = page.getByRole( 'menuitem', {
			name: 'View in the template hierarchy screen',
		} );
		await expect( link ).toBeVisible();
		await link.click();

		await expect( page ).toHaveURL(
			/themes\.php\?page=ntmhl-hierarchy&mode=fallback#ntmhl-template-single-news$/
		);
		await expect(
			page.getByRole( 'link', { name: 'Fallback order' } )
		).toHaveAttribute( 'aria-current', 'page' );

		// The row is the target of the link, and highlighted.
		const row = page.locator( 'tr#ntmhl-template-single-news' );
		await expect( row ).toHaveAttribute( 'data-slug', 'single-news' );
		expect(
			await row.evaluate( ( element ) => element.matches( ':target' ) )
		).toBe( true );
		await expect( row.locator( 'td' ).first() ).not.toHaveCSS(
			'background-color',
			'rgba(0, 0, 0, 0)'
		);
	} );
} );
