// Flow 28: lin's own breadcrumb bar (themes/lin/inc/breadcrumbs.php,
// inc/breadcrumb-trail.php, assets/css/breadcrumbs.css, lin 0.3.18; Astra-drop
// step 4). Without Astra, lin prints the bar under the header. This checks,
// with staging's breadcrumb settings seeded (?lin_e2e=f28_seed):
// - lin's CSS file is byte-identical to the CSS Astra prints for them;
// - on a page, a post, a category, a search, a listing, a job, both plugin
//   archives and each lin template, lin's markup for the request is
//   byte-identical to what Astra printed, and on the front page and a 404
//   neither prints one (the saved switches hide it there);
// - while Astra is loaded lin adds nothing.
// LIN_E2E_WRITE_CSS=1 writes Astra's CSS into assets/css/breadcrumbs.css
// instead of comparing (to regenerate it if the saved settings change).
// Lin run only: the Astra run has Astra active on its own.
import { test, expect } from '@playwright/test';
import { writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { e2e } from '../support/helpers.mjs';
import { HEADER } from '../playwright.config.mjs';

const CSS_FILE = fileURLToPath(new URL('../../../themes/lin/assets/css/breadcrumbs.css', import.meta.url));
const steady = (s) => s.replace(/\d+ (second|minute)s? ago/g, 'N ago');

async function capture(request, url) {
	const sep = url.includes('?') ? '&' : '?';
	const res = await request.get(url + sep + 'lin_e2e_f28=1');
	const html = await res.text();
	const m = html.match(/<script type="application\/json" id="lin-e2e-f28">(.*?)<\/script>/s);
	expect(m, `${url}: capture script`).toBeTruthy();
	return { status: res.status(), html, ...JSON.parse(m[1]) };
}

test.describe.serial('lin breadcrumbs', () => {
	test.skip(HEADER !== 'lin', 'lin is active in the lin run only');
	let pages;

	test.beforeAll(async ({ request }) => {
		expect((await e2e(request, 'f28_seed&case=staging')).ok).toBe(true);
		pages = await e2e(request, 'f24_pages');
	});
	test.afterAll(async ({ request }) => {
		await e2e(request, 'f28_seed&case=reset');
	});

	test('the same CSS as Astra', async ({ request }) => {
		const r = await e2e(request, 'f28_css');
		expect(r.error).toBeUndefined();
		expect(r.astra_loaded).toBe(true);
		expect(r.astra).toContain('.ast-breadcrumbs-wrapper');
		if (process.env.LIN_E2E_WRITE_CSS) {
			writeFileSync(CSS_FILE, r.astra);
			return;
		}
		expect(r.lin).toBe(r.astra);
	});

	test('the same bar as Astra on every kind of page', async ({ request }) => {
		const urls = { ...pages, post: '/?p=1', category: '/?cat=1' };
		let compared = 0;
		for (const [name, url] of Object.entries(urls)) {
			const r = await capture(request, url);
			expect(r.status, `${name} ${url}`).toBe(200);
			expect(r.shown, `${name}: lin shows it when Astra does`).toBe(r.astra.includes('ast-header-breadcrumb'));
			if (r.shown) {
				expect(steady(r.lin), `${name}: lin's bar vs Astra's`).toBe(steady(r.astra));
				compared++;
			}
		}
		expect(compared).toBeGreaterThan(5);
	});

	test('no bar on the front page or a 404, from either', async ({ request }) => {
		for (const url of ['/', '/lin-e2e-no-such-page/']) {
			const r = await capture(request, url);
			expect(r.astra, url).toBe('');
			expect(r.shown, url).toBe(false);
		}
	});

	test('nothing from lin while Astra is loaded', async ({ request }) => {
		const html = await (await request.get(pages[Object.keys(pages)[0]])).text();
		expect(html).not.toContain('lin-breadcrumbs');
		expect(html.match(/<div class="main-header-bar ast-header-breadcrumb">/g)?.length ?? 0).toBe(1);
	});
});
