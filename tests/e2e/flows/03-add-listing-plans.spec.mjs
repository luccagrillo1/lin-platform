// Flow 3: Add Listing with ?plan=featured and ?plan=showcase (plan §4.3).
// The plan is preselected and checkout is reached. No payment is made.
import { test, expect } from '@playwright/test';
import { e2e, signIn, stamp } from '../support/helpers.mjs';
import { walkWizard } from '../support/add-listing.mjs';

const ADD = '/services/local-directory/add-listing/';
const isPlan = async (p) => (await p.getAttribute('id')) === 'lis-listing-plan-step';
const isReview = async (p) => (await p.getAttribute('class')).includes('lis-listing-wizard-review');

for (const [plan, product] of [['featured', 'Featured Listing'], ['showcase', 'Vendor Showcase']]) {
	test(`?plan=${plan}: preselected, and submitting reaches checkout with ${product}`, async ({ page, request }) => {
		const s = await e2e(request, 'seed');
		await signIn(page, s.users.buyer, s.pass);
		await page.goto(`${ADD}?plan=${plan}`);

		const name = `E2E ${plan} bakery ${stamp()}`;
		const planPanel = await walkWizard(page, { name, stopAt: isPlan });
		await expect(planPanel.locator(`input[name=lis_listing_plan][value=${plan}]`)).toBeChecked();

		await planPanel.locator('.lis-listing-wizard-next').click();
		const review = await walkWizard(page, { name, stopAt: isReview });
		await review.locator('button.lis-listing-submit-button').click();

		await page.waitForURL(/\/checkout\//, { timeout: 30_000 });
		await expect(page.getByText(product).first()).toBeVisible();
		// Stop here: no payment.
	});
}
