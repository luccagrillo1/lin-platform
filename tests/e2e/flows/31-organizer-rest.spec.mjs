// Flow 31: an event organizer's email and phone are on the event page but not in
// anonymous REST reads, where one request returned them for every event (security
// review 2026-12-23, #5; lis-events).
// LIS Events is turned on for this file only and off again afterwards.
import { test, expect } from '@playwright/test';
import { e2e } from '../support/helpers.mjs';

let event;
test.beforeAll(async ({ request }) => {
	const on = await e2e(request, 'events&on=1');
	expect(on.active, `LIS Events active (${on.error})`).toBe(true);
	event = await e2e(request, 'f31_seed');
	expect(event.id).toBeGreaterThan(0);
});
test.afterAll(async ({ request }) => {
	await e2e(request, 'events&on=0');
});

test('organizer email and phone show on the event page, not in REST', async ({ page, request }) => {
	const res = await request.get(`/wp-json/wp/v2/lis_event/${event.id}?_fields=id,meta`);
	expect(res.status()).toBe(200);
	const { meta } = await res.json();
	expect(meta._lis_organizer_name, 'event meta is in REST').toBe('E2E Organizer');
	expect(Object.keys(meta)).not.toContain('_lis_organizer_email');
	expect(Object.keys(meta)).not.toContain('_lis_organizer_phone');

	await page.goto(event.url);
	await expect(page.locator('a[href="mailto:organizer@example.test"]').first()).toBeVisible();
	await expect(page.getByText('(208) 555-0131').first()).toBeVisible();
});
