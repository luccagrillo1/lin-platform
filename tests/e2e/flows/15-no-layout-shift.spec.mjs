// Flow 15: Add Listing becomes the wizard before the footer exists (lis-directory 0.88.6).
// listing-form-wizard.js used to run on DOMContentLoaded, so the browser could lay out
// (and paint) the whole flat form with the footer ~3,700 px down, then collapse it to one
// panel and pull the footer up into view: CLS 0.25 on phones (speed run 51402769996,
// production too). Now the script is printed right after </form> and builds the wizard
// at once. The check doesn't depend on load timing: when the parser adds the page footer
// to the DOM, the wizard must already be there.
import { test, expect } from '@playwright/test';
import { e2e, signIn } from '../support/helpers.mjs';

const ADD = '/services/local-directory/add-listing/';

test.use({ viewport: { width: 412, height: 823 } });

test('the wizard is built before the footer is parsed, and still walks', async ({ page, request }) => {
	const s = await e2e(request, 'seed');
	await signIn(page, s.users.buyer, s.pass);

	await page.addInitScript(() => {
		window.__lisFooter = null;
		new MutationObserver((records, obs) => {
			for (const r of records) for (const n of r.addedNodes) {
				if (n.nodeType === 1 && n.tagName === 'FOOTER' && !n.closest('form')) {
					window.__lisFooter = {
						wizard: !!document.querySelector('.lis-listing-submit-form .lis-listing-wizard'),
						visiblePanels: [...document.querySelectorAll('.lis-listing-submit-form .lis-listing-panel')].filter((p) => p.style.display !== 'none').length,
					};
					obs.disconnect();
					return;
				}
			}
		}).observe(document, { childList: true, subtree: true });
	});

	const res = await page.goto(ADD);
	await expect.poll(() => page.evaluate(() => window.__lisFooter)).not.toBeNull();
	expect(await page.evaluate(() => window.__lisFooter)).toEqual({ wizard: true, visiblePanels: 1 });

	// Printed right after the form, once; not left in the footer.
	const html = await res.text();
	expect(html).toMatch(/<\/form>\s*<script[^>]*id="lis-listing-wizard-js"/);
	expect(html).not.toContain('id="lis-directory-listing-form-wizard-js"');

	// Built once, first panel active, Continue moves on.
	await expect(page.locator('.lis-listing-wizard')).toHaveCount(1);
	const first = page.locator('.lis-listing-wizard-panel.is-active');
	await expect(first).toHaveCount(1);
	await page.locator('#lis_listing_business_name').fill('E2E no-shift bakery');
	const q = (await first.locator('.lis-listing-wizard-panel-question').textContent())?.trim();
	await first.locator('.lis-listing-wizard-next').click();
	await expect(page.locator('.lis-listing-wizard-panel.is-active .lis-listing-wizard-panel-question')).not.toHaveText(q);
});

