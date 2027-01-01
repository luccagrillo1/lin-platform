// Flow 10: "Let's Talk" in the shared bands links to /contact/ (decisions/log.md,
// 2026-12-22, "Yes, link it"). The old Spectra button in block 3026 had
// onclick="return false;", so on About and Creative Studio it did nothing.
// Both bands are seeded at their live IDs with staging's markup (lin-e2e.php),
// each on its own page. On the lin run, inc/shared-blocks.php also loads the
// band's block-<id>.css; Astra has no such file, so that check is lin-only.
import { test, expect } from '@playwright/test';
import { seed } from '../support/helpers.mjs';

const HEADER = process.env.LIN_E2E_HEADER === 'lin' ? 'lin' : 'astra';

for (const [name, id, cls] of [['questions', 3026, 'lin-questions'], ['contact', 3266, 'lin-contact-cta']]) {
	test(`block ${id} "${name}": Let's Talk opens /contact/`, async ({ page }) => {
		const s = seed();
		expect(s.blocks[name], `block ${id} seeded at its own ID`).toBe(id);
		await page.goto(`/e2e-band-${name}/`);
		const link = page.locator(`.${cls}`).getByRole('link', { name: /^Let.s Talk$/ }); // WordPress curls the apostrophe
		await expect(link).toHaveCount(1);
		await expect(link).toHaveAttribute('href', /\/contact\/$/);
		expect(await link.getAttribute('onclick'), 'no onclick on the button').toBeNull();
		if (HEADER === 'lin') {
			await expect(page.locator(`link#lin-block-${id}-css`)).toHaveCount(1);
		}
		await link.click();
		await expect(page).toHaveURL(/\/contact\/$/);
	});
}
