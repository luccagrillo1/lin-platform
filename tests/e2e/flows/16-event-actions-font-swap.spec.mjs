// Flow 16: the single event's action buttons keep their size when the web font swaps in
// (lis-events 1.28.4). On the live site the body font is Source Sans 3 (Astra setting,
// font-display: swap). Before it loads, the buttons drew in the browser's sans-serif,
// 10-15% wider, so at phone width the row re-wrapped once the font arrived and pushed the
// description down: CLS 0.06-0.07 (speed run 51402769996, production too). 1.28.4 gives
// them a size-matched local fallback. Here the page gets the live body font rule and a
// Source Sans 3 600 that arrives late (support/fonts, SIL OFL), and each button's box is
// compared before and after it loads.
// LIS Events is turned on for this file only and off again afterwards.
import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import { e2e } from '../support/helpers.mjs';

const FONT = fs.readFileSync(new URL('../support/fonts/SourceSans3-600.woff2', import.meta.url));
const LIVE_FONT_CSS = `@font-face{font-family:'Source Sans 3';src:url('/lin-e2e-font/SourceSans3-600.woff2') format('woff2');font-weight:600;font-display:swap}
body,button,input,select,textarea{font-family:'Source Sans 3',sans-serif}
.lis-single-actions .lis-btn{font-weight:600;font-size:14.4px}`; // as on the live site

let urls;
test.use({ viewport: { width: 412, height: 823 } });

test.beforeAll(async ({ request }) => {
	const on = await e2e(request, 'events&on=1');
	expect(on.active, `LIS Events active (${on.error})`).toBe(true);
	urls = await e2e(request, 'worst_case');
	expect(urls.error).toBeUndefined();
});
test.afterAll(async ({ request }) => {
	await e2e(request, 'events&on=0');
});

test('single event at 412 px: action buttons are the same size before and after Source Sans 3 loads', async ({ page }) => {
	let release;
	const arrived = new Promise((r) => { release = r; });
	await page.route('**/lin-e2e-font/**', async (route) => {
		await arrived;
		await route.fulfill({ body: FONT, contentType: 'font/woff2' });
	});
	await page.addInitScript((css) => {
		document.addEventListener('DOMContentLoaded', () => {
			const s = document.createElement('style');
			s.textContent = css;
			document.head.appendChild(s);
		});
	}, LIVE_FONT_CSS);

	await page.goto(urls.event_other, { waitUntil: 'domcontentloaded' }); // load waits on the held font
	const boxes = () => page.locator('.lis-single-actions .lis-btn').evaluateAll((els) => els.map((e) => {
		const r = e.getBoundingClientRect();
		const range = document.createRange();
		range.selectNodeContents(e);
		// The label's own width (the box itself also grows to fill its flex row).
		return { t: e.textContent.trim(), y: Math.round(r.y), text: range.getBoundingClientRect().width };
	}));
	await expect(page.locator('.lis-single-actions .lis-btn').first()).toBeVisible();
	expect(await page.evaluate(() => document.fonts.check("600 14px 'Source Sans 3'"))).toBe(false);
	const before = await boxes();
	expect(before.length).toBeGreaterThan(1);

	release();
	await page.evaluate(() => document.fonts.load("600 14px 'Source Sans 3'"));
	await expect.poll(() => page.evaluate(() => document.fonts.check("600 14px 'Source Sans 3'"))).toBe(true);
	await page.waitForTimeout(200);
	const after = await boxes();

	// Same rows, and each label within 3% of its width in Source Sans 3 (the browser's own
	// sans-serif is 10-15% wider: Helvetica, Arial, DejaVu Sans).
	for (const [i, a] of after.entries()) {
		const b = before[i];
		expect.soft(Math.abs(a.y - b.y), `"${a.t}" moved ${b.y} -> ${a.y}`).toBeLessThanOrEqual(2);
		// 5 %: Linux CI's fallback fonts land ~3.5 % off (run 51418383365); without the fix it is 10-12 %.
		expect.soft(Math.abs(b.text / a.text - 1), `"${a.t}" label ${b.text.toFixed(1)} px before the font, ${a.text.toFixed(1)} px after`).toBeLessThanOrEqual(0.05);
	}
});
