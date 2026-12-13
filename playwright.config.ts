import { readFileSync } from 'node:fs';
import { defineConfig, devices } from '@playwright/test';

/**
 * Returns the URL of the tests environment of wp-env: `WP_BASE_URL` when
 * set, else the `testsPort` of `.wp-env.override.json` (this project uses
 * 8899 locally, as another project takes 8889), else 8889 (CI).
 */
function getBaseURL(): string {
	if ( process.env.WP_BASE_URL ) {
		return process.env.WP_BASE_URL;
	}
	try {
		const override = JSON.parse(
			readFileSync( '.wp-env.override.json', 'utf8' )
		);
		if ( override.testsPort ) {
			return `http://localhost:${ override.testsPort }`;
		}
	} catch {
		// No override: the default port of wp-env.
	}
	return 'http://localhost:8889';
}

const baseURL = getBaseURL();

// The request utils of @wordpress/e2e-test-utils-playwright read it too.
process.env.WP_BASE_URL = baseURL;

export default defineConfig( {
	testDir: './tests/e2e',
	globalSetup: './tests/e2e/global-setup.ts',
	fullyParallel: false,
	forbidOnly: !! process.env.CI,
	retries: process.env.CI ? 2 : 0,
	workers: 1,
	reporter: process.env.CI ? [ [ 'github' ], [ 'html', { open: 'never' } ] ] : 'list',
	use: {
		baseURL,
		locale: 'en-US',
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
	},
	projects: [
		{
			name: 'chromium',
			use: {
				...devices[ 'Desktop Chrome' ],
				viewport: { width: 1440, height: 900 },
				// Written by the global setup.
				storageState: 'tests/e2e/.auth/admin.json',
			},
		},
	],
} );
