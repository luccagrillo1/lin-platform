// Flow 24: lin's own page shell (themes/lin/header-lin.php, footer-lin.php,
// inc/shell.php; Astra-drop plan step 6). While Astra is the parent, a lin page
// is byte-for-byte the same HTML through lin's shell (option lin_shell_enabled
// on) as through Astra's (off), with the lin header off and on. Lin run only:
// the Astra run has no lin templates. The ?lin_shell / ?lin_header previews
// don't work here (Playground reports itself as production), so the test
// flips the options (?lin_e2e=f24_set) and puts the header back on after.
// Seeds with ?lin_e2e=f24_pages (support/mu-plugins/lin-e2e-flow24.php), which
// also says which shell printed in the X-Lin-E2E-Shell response header.
import { test, expect } from '@playwright/test';
import { e2e } from '../support/helpers.mjs';
import { HEADER } from '../playwright.config.mjs';

// Relative times ("9 seconds ago" on the jobs board) move between the two fetches,
// and so does the site search index stamp (search-index?v=<time>-<n>) when a test
// running in parallel edits content in between (2026-12-25 full run).
const steady = (html) => html.replace(/\d+ (second|minute)s? ago/g, 'N ago').replace(/search-index\?v=[\w-]+/g, 'search-index?v=N');

async function fetchAll(request, pages) {
	const out = {};
	for (const [tpl, url] of Object.entries(pages)) {
		const res = await request.get(url);
		expect(res.ok(), url).toBeTruthy();
		out[tpl] = { shell: res.headers()['x-lin-e2e-shell'], html: steady(await res.text()) };
	}
	return out;
}

test.describe.serial('lin page shell', () => {
	test.skip(HEADER !== 'lin', 'lin templates; the lin run only');
	let pages;

	test.beforeAll(async ({ request }) => {
		pages = await e2e(request, 'f24_pages');
		expect(Object.keys(pages).length).toBeGreaterThan(3);
	});
	test.afterAll(async ({ request }) => {
		await e2e(request, 'f24_set&shell=0&header=1');
	});

	for (const header of ['0', '1']) {
		test(`same HTML through lin's shell as Astra's (lin header ${header === '1' ? 'on' : 'off'})`, async ({ request }) => {
			await e2e(request, `f24_set&shell=0&header=${header}`);
			const astra = await fetchAll(request, pages);
			await e2e(request, `f24_set&shell=1&header=${header}`);
			const lin = await fetchAll(request, pages);
			for (const tpl of Object.keys(pages)) {
				expect(astra[tpl].shell, `${tpl}: option off`).toBe('astra');
				expect(lin[tpl].shell, `${tpl}: option on`).toBe('lin');
				expect(lin[tpl].html, `${tpl}: lin shell vs Astra shell`).toBe(astra[tpl].html);
			}
		});
	}

	test('the shell has Astra\'s frame: one #page, skip link, #content > .ast-container, schema on body', async ({ page, request }) => {
		await e2e(request, 'f24_set&shell=1&header=1');
		const res = await page.goto(pages['page-plain']);
		expect(res.headers()['x-lin-e2e-shell']).toBe('lin');
		await expect(page.locator('#page.hfeed.site')).toHaveCount(1);
		await expect(page.locator('a.skip-link[href="#content"]')).toHaveText(/Skip to content/);
		await expect(page.locator('#content.site-content > .ast-container')).toHaveCount(1);
		await expect(page.locator('body')).toHaveAttribute('itemtype', 'https://schema.org/WebPage');
	});
});
