// Money-flow E2E suite (docs/plans/LIN_Theme_Migration_Plan.md §4).
// Starts a throwaway WordPress Playground with WooCommerce and the repo's
// lis-directory plugin mounted, seeds it, and runs the flows. Never a live site.
import { defineConfig } from '@playwright/test';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

const here = dirname(fileURLToPath(import.meta.url));
const repo = resolve(here, '../..');
const PORT = Number(process.env.LIN_E2E_PORT || 9420);
export const BASE = `http://127.0.0.1:${PORT}`;
// Which header the flows run against: 'astra' (default, today's site) or 'lin'
// (the lin child theme with its own header, as after
// migrations/2026-12-22-header-footer.php). Set by the global setup.
export const HEADER = process.env.LIN_E2E_HEADER === 'lin' ? 'lin' : 'astra';

const mounts = [
	[`${repo}/plugins/lis-directory`, '/wordpress/wp-content/plugins/lis-directory'],
	// Mounted but left inactive; flow 11 turns it on for its own checks.
	[`${repo}/plugins/lis-events`, '/wordpress/wp-content/plugins/lis-events'],
	[`${here}/support/mu-plugins`, '/wordpress/wp-content/mu-plugins'],
	[`${repo}/themes/lin`, '/wordpress/wp-content/themes/lin'],
	// Flow 13 runs a migration script inside the site (?lin_e2e=remove_pages).
	[`${repo}/migrations`, '/wordpress/wp-content/lin-migrations'],
].map(([from, to]) => `--mount=${from}:${to}`).join(' ');

export default defineConfig({
	testDir: './flows',
	timeout: 120_000,
	expect: { timeout: 10_000 },
	fullyParallel: false, // one shared site; flows run in order
	workers: 1,
	retries: process.env.CI ? 1 : 0,
	reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
	globalSetup: './support/global-setup.mjs',
	use: {
		baseURL: BASE,
		viewport: { width: 1280, height: 900 },
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
	},
	webServer: {
		// No --login: tests sign in as each user themselves.
		command: `npx wp-playground-cli server --port=${PORT} --blueprint=${here}/support/blueprint.json ${mounts}`,
		url: `${BASE}/?lin_e2e=ready`,
		timeout: 600_000,
		reuseExistingServer: !process.env.CI,
		stdout: 'ignore',
		stderr: 'pipe',
	},
});
