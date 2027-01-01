// Flow 1: Get verified with a new email (plan §4.1).
// The account is created, the listing is queued, and the alert email fires.
import { test, expect } from '@playwright/test';
import { resetMail, mail, listing, findListing, stamp } from '../support/helpers.mjs';
import { FORM, fillBusiness, finishAndSend } from '../support/get-verified.mjs';

test('signed out, new email: account made, listing queued, alert sent', async ({ page, request }) => {
	await resetMail(request);
	const id = stamp();
	const name = `E2E New Plumbing ${id}`;
	const email = `new-${id}@example.test`;

	await page.goto(FORM);
	await expect(page.locator('#vf-form')).toBeVisible();
	await fillBusiness(page, name);

	await page.fill('#vf-tel', '(208) 555-0199');
	await page.fill('#vf-you', 'Nina Newcomer');
	await page.fill('#vf-mail', email);
	await page.click('[data-sec=contact] [data-next]');
	// A new email asks for a password before moving on.
	await expect(page.locator('#vf-newpw')).toBeEnabled();
	await page.fill('#vf-newpw', 'e2e-new-account-1');
	await page.click('[data-sec=contact] [data-next]');

	await finishAndSend(page);

	// The listing is queued, not published.
	const lid = await findListing(request, name);
	expect(lid, 'listing created').toBeTruthy();
	const l = await listing(request, lid);
	expect(l.status).toBe('pending');
	expect(l.vf_state).toBe('pending');
	expect(l.verified).toBe(false);

	// The account exists and is signed in: the form now shows their pending request.
	await page.goto(FORM);
	await expect(page.getByText(name)).toBeVisible();

	// Emails: "received" to them, and the alert to the notify address.
	const sent = await mail(request);
	expect(sent.some((m) => m.to === email)).toBeTruthy();
	expect(sent.some((m) => m.to === 'alerts@example.test' && m.subject === `New verified request: ${name}`)).toBeTruthy();
});
