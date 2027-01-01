// Flow 27: lin's own scroll-to-top button (themes/lin/inc/scroll-to-top.php,
// assets/js/scroll-to-top.js, lin 0.3.17; Astra-drop step 4). Without Astra,
// lin prints the button, its CSS and its script. This checks that lin's markup
// and CSS are byte-identical to Astra's for the same settings, that while
// Astra is loaded lin adds nothing, and that lin's script works: with Astra's
// button and script part turned off (?lin_e2e_f27_lin=1) lin's button shows
// after 300 px of scrolling, hides near the top, and click and Enter go back up.
// Lin run only: the Astra run has Astra active on its own.
import { test, expect } from '@playwright/test';
import { e2e } from '../support/helpers.mjs';
import { HEADER } from '../playwright.config.mjs';

test.describe('lin scroll to top', () => {
	test.skip(HEADER !== 'lin', 'lin is active in the lin run only');

	test('the same markup and CSS as Astra', async ({ request }) => {
		const r = await e2e(request, 'f27_compare');
		expect(r.error).toBeUndefined();
		expect(r.astra_loaded).toBe(true);
		expect(r.enabled).toBe(true);
		expect(r.astra.markup).toContain('id="ast-scroll-top"');
		expect(r.lin.markup).toBe(r.astra.markup);
		expect(r.astra.css).toContain('#ast-scroll-top{');
		expect(r.lin.css).toBe(r.astra.css);
	});

	test('nothing from lin while Astra is loaded', async ({ page }) => {
		await page.goto('/');
		await expect(page.locator('#ast-scroll-top')).toHaveCount(1);
		const html = await page.content();
		expect(html).not.toContain('lin-scroll-top');
	});

	test("lin's script shows the button and scrolls back up", async ({ page }) => {
		await page.setViewportSize({ width: 1280, height: 800 });
		await page.goto('/?lin_e2e_f27_lin=1');
		const btn = page.locator('#ast-scroll-top');
		await expect(btn).toHaveCount(1);
		expect(await page.locator('script[src*="scroll-to-top.js"]').count()).toBe(1);
		await page.addStyleTag({ content: 'body{min-height:4000px}' });
		await expect(btn).toBeHidden();

		await page.evaluate(() => window.scrollTo(0, 1200));
		await expect(btn).toBeVisible();
		await btn.click();
		await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
		await expect(btn).toBeHidden();

		await page.evaluate(() => window.scrollTo(0, 1200));
		await expect(btn).toBeVisible();
		await btn.focus();
		await page.keyboard.press('Enter');
		await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
	});
});
