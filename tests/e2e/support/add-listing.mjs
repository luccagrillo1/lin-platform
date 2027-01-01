// Drives the Add Listing wizard (listing-form-wizard.js): one panel at a time,
// filling what the panel requires, skipping optional panels.
import { expect } from '@playwright/test';
import { png } from './helpers.mjs';

/** Walks the wizard until `stopAt(panel)` is true for the active panel. Returns that panel. */
export async function walkWizard(page, { name, stopAt, maxPanels = 30, email = 'buyer@example.test', password = 'e2e-new-account-1' }) {
	for (let i = 0; i < maxPanels; i++) {
		const panel = page.locator('.lis-listing-wizard-panel.is-active');
		await expect(panel).toHaveCount(1);
		if (await stopAt(panel)) return panel;
		const q = (await panel.locator('.lis-listing-wizard-panel-question').textContent())?.trim();

		// Fill what's required and empty on this panel.
		for (const el of await panel.locator('input[required]:not([disabled]), select[required]:not([disabled]), textarea[required]:not([disabled])').all()) {
			const tag = await el.evaluate((e) => e.tagName.toLowerCase());
			const type = await el.getAttribute('type');
			if (tag === 'select') {
				const opt = await el.locator('option').evaluateAll((os) => os.map((o) => o.value).find((v) => v));
				await el.selectOption(opt);
			} else if (type === 'file') {
				await el.setInputFiles(png());
			} else if ((await el.inputValue()) === '') {
				const id = await el.getAttribute('id');
				await el.fill(id === 'lis_listing_business_name' ? name : type === 'email' ? email : 'E2E');
			}
		}
		// The description is a TinyMCE editor: type into its frame.
		if (/about your business/i.test(q || '')) {
			const body = panel.frameLocator('iframe[id$="_ifr"]').locator('body');
			if ((await panel.locator('iframe[id$="_ifr"]').count()) && !(await body.textContent())?.trim()) await body.fill('Fresh bread daily.');
		}

		// Signed out, a new email: the first Continue checks it and shows name +
		// password on the same panel (listing-verify.js); fill them and go on.
		if (await panel.locator('[data-lis-acct], .lis-acct').count()) {
			await panel.locator('.lis-listing-wizard-next').click();
			await expect(panel.locator('.lis-acct-new')).toBeVisible();
			await panel.locator('#lis_account_name').fill('Nell Newbuyer');
			await panel.locator('#lis_account_pass').fill(password);
		}

		const skip = panel.locator('.lis-listing-wizard-skip:visible');
		if (await skip.count()) await skip.click();
		else await panel.locator('.lis-listing-wizard-next').click();
		await expect(panel.filter({ hasText: q })).toHaveCount(0, { timeout: 5_000 }).catch(() => {
			throw new Error(`Wizard stuck on "${q}"`);
		});
	}
	throw new Error('Wizard did not reach the stop panel');
}
