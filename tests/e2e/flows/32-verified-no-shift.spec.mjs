// Flow 32: List your business and Get verified are filled before the footer exists
// (lis-directory 0.88.16). verified.js used to sit in the footer, so the footer could
// paint at the top of an empty page and then get pushed off the screen: CLS 0.9 on
// phones (speed run 53110148734). Like flow 15, the check doesn't depend on load
// timing: when the parser adds the page footer, the content must already be there.
import { test, expect } from '@playwright/test';

test.use({ viewport: { width: 412, height: 823 } });

for (const [name, path, content] of [
	['List your business', '/services/local-directory/list-your-business/', '.d10-hero h1'],
	['Get verified', '/services/local-directory/get-verified/', '#vf-form'],
]) {
	test(`${name}: filled before the footer is parsed, once`, async ({ page }) => {
		const errors = [];
		page.on('pageerror', (e) => errors.push(e.message));
		await page.addInitScript((sel) => {
			window.__lisFooter = null;
			new MutationObserver((records, obs) => {
				for (const r of records) for (const n of r.addedNodes) {
					if (n.nodeType === 1 && n.tagName === 'FOOTER') {
						window.__lisFooter = { filled: !!document.querySelector(sel) };
						obs.disconnect();
						return;
					}
				}
			}).observe(document, { childList: true, subtree: true });
		}, content);

		await page.goto(path);
		await expect.poll(() => page.evaluate(() => window.__lisFooter)).toEqual({ filled: true });
		await expect(page.locator(content)).toHaveCount(1);
		await expect(page.locator('script[src*="/verified.js"]')).toHaveCount(1);
		expect(errors).toEqual([]);
	});
}
