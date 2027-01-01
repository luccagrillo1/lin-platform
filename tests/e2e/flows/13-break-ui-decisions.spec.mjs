// Flow 13: Lucca's break-ui decisions of 2026-12-23 (lis-directory 0.88.4,
// lis-events 1.28.3).
//  - D1: in the listings List view the category badge is an icon (the name stays
//    for screen readers and in the tooltip), and on a phone the photo column is
//    108 px and the excerpt spans the text column beside it (it was ~50 px).
//  - D2: business names are capped at 80 characters in the add and edit listing
//    forms and event titles at 120 in the event form, in the HTML (maxlength)
//    and on the server (a clear error, nothing cut). A listing or event saved
//    before the limit keeps its longer name when it's sent back unchanged.
// LIS Events is turned on for this file only and off again afterwards.
import { test, expect } from '@playwright/test';
import { e2e, findListing, listing, signIn } from '../support/helpers.mjs';

const LONG_NAME = 'E2E New Long Name Heating, Cooling, Plumbing, Electrical and Septic Services of Sagle'; // 85
const LONG_TITLE = 'E2E New Long Title: The Annual Sandpoint Winter Carnival Parade, Fireworks, Snow Sculpture Contest and Torchlight Ski Night'; // 122
let u;

/** Sets a field's value past its maxlength (as a script or an old browser could) and sends the form without the browser's checks. */
const forceSubmit = (page, sel, value) => Promise.all([
	page.waitForURL((url) => !url.pathname.includes('admin-post.php')),
	page.locator(sel).evaluate((el, v) => { el.removeAttribute('maxlength'); el.value = v; HTMLFormElement.prototype.submit.call(el.form); }, value),
]);

test.describe('break-ui decisions', () => {
	test.beforeAll(async ({ request }) => {
		expect(LONG_NAME.length).toBeGreaterThan(80);
		expect(LONG_TITLE.length).toBeGreaterThan(120);
		const on = await e2e(request, 'events&on=1');
		expect(on.active, `LIS Events active (${on.error})`).toBe(true);
		u = await e2e(request, 'long_names');
		expect(u.error).toBeUndefined();
	});
	test.afterAll(async ({ request }) => {
		await e2e(request, 'events&on=0');
	});

	test.describe('D1: List view category icon', () => {
		test('phone: the badge is an icon with the name for screen readers, and the excerpt has room', async ({ page }) => {
			await page.setViewportSize({ width: 390, height: 844 });
			await page.goto('/listings/');
			await expect(page.locator('.lis-listing-grid')).toHaveClass(/lis-listing-grid--list/); // phones open in List view
			const card = page.locator('.lis-listing-card', { hasText: 'E2E Free Plumbing' });
			const badge = card.locator('.lis-listing-card-title-right .lis-listing-category-badge');
			await expect(badge).toHaveAttribute('title', 'Plumbers');
			await expect(badge.locator('svg')).toBeVisible();
			const b = await badge.evaluate((el) => {
				const name = el.querySelector('.lis-listing-category-badge-name');
				const r = el.getBoundingClientRect();
				const n = name ? name.getBoundingClientRect() : null;
				return { w: r.width, text: el.textContent.trim(), nameW: n ? n.width : null };
			});
			expect(b.text, 'name in the markup (read by screen readers)').toBe('Plumbers');
			expect(b.nameW, 'visible width of the name').toBeLessThanOrEqual(1);
			expect(b.w, 'badge width').toBeLessThanOrEqual(32);
			// The excerpt spans the whole text column beside the 108 px photo. (200 px
			// isn't reachable beside a photo: the card is 310 px wide here, 286 on staging.)
			const w = await card.evaluate((c) => {
				const body = c.querySelector('.lis-listing-card-body');
				const cs = getComputedStyle(body);
				return {
					photo: c.firstElementChild.getBoundingClientRect().width,
					column: body.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight),
					excerpt: c.querySelector('.lis-listing-card-excerpt').getBoundingClientRect().width,
				};
			});
			expect(w.photo, 'photo column (px)').toBeLessThanOrEqual(108);
			expect(w.excerpt, 'excerpt width = text column').toBeGreaterThanOrEqual(w.column - 1);
			expect(w.excerpt, 'excerpt width (px)').toBeGreaterThanOrEqual(160);
		});

		test('desktop List view shows the icon too; Grid view keeps the name', async ({ page }) => {
			await page.goto('/listings/');
			const badge = page.locator('.lis-listing-card', { hasText: 'E2E Free Plumbing' }).locator('.lis-listing-category-badge');
			await page.locator('.lis-listing-view-btn[data-view="grid"]').click();
			await expect(badge.locator('svg')).toBeHidden();
			await expect(badge).toHaveText('Plumbers');
			await page.locator('.lis-listing-view-btn[data-view="list"]').click();
			await expect(page.locator('.lis-listing-grid')).toHaveClass(/lis-listing-grid--list/);
			await expect(badge.locator('svg')).toBeVisible();
			expect(await badge.evaluate((el) => el.querySelector('.lis-listing-category-badge-name').getBoundingClientRect().width)).toBeLessThanOrEqual(1);
		});
	});

	test.describe('D2: length limits', () => {
		test('add listing: the name field stops at 80, and the server refuses a longer one', async ({ page, request }) => {
			await page.goto('/services/local-directory/add-listing/');
			const name = page.locator('#lis_listing_business_name');
			await expect(name).toHaveAttribute('maxlength', '80');
			await forceSubmit(page, '#lis_listing_business_name', LONG_NAME);
			await expect(page.locator('body')).toContainText('Business name can be up to 80 characters');
			expect(await findListing(request, LONG_NAME), 'listing saved with the long name').toBe(0);
		});

		test('edit listing: an old long name saves unchanged, a new long name is refused', async ({ page, request }) => {
			await signIn(page, u.owner, u.pass);
			const edit = `/account/edit-listing/?listing_id=${u.listing}`;
			await page.goto(edit);
			await expect(page.locator('#lis_listing_business_name')).toHaveAttribute('maxlength', '80');
			await page.getByRole('button', { name: 'Save Changes' }).click();
			await page.waitForURL(/lis_listing_updated=1/);
			expect((await listing(request, u.listing)).title.replace(/&amp;/g, '&')).toBe(u.listing_name);

			await page.goto(edit);
			await forceSubmit(page, '#lis_listing_business_name', LONG_NAME);
			await expect(page).toHaveURL(/lis_listing_error=[^&]*business_name_long/);
			await expect(page.locator('body')).toContainText('Business name can be up to 80 characters');
			expect((await listing(request, u.listing)).title.replace(/&amp;/g, '&'), 'name after the refused save').toBe(u.listing_name);
		});

		test('submit event: the title field stops at 120, and the server refuses a longer one', async ({ page, request }) => {
			await page.goto(u.submit_event);
			await expect(page.locator('#lis_title')).toHaveAttribute('maxlength', '120');
			const day = new Date(Date.now() + 30 * 864e5).toISOString().slice(0, 10);
			// Set directly: some of these sit in panels the form's script shows later.
			await page.evaluate((d) => {
				const set = (sel, v) => { const el = document.querySelector(sel); if (el) el.value = v; };
				set('#lis_start_date', d); set('#lis_start_time', '19:00'); set('#lis_location_name', 'Panida Theater');
				set('[name="lis_submitter_name"]', 'Eve Event'); set('[name="lis_submitter_email"]', 'eve-event@example.test');
			}, day);
			await forceSubmit(page, '#lis_title', LONG_TITLE);
			await expect(page.locator('.lis-notice-error')).toContainText('Event title can be up to 120 characters');
			expect(await e2e(request, `find&type=lis_event&title=${encodeURIComponent(LONG_TITLE)}`), 'event saved with the long title').toEqual([]);
		});

		test('edit event: an old long title saves unchanged, a new long title is refused', async ({ page, request }) => {
			await signIn(page, u.owner, u.pass);
			const edit = `${u.my_events}${u.my_events.includes('?') ? '&' : '?'}lis_edit=${u.event}`;
			await page.goto(edit);
			await expect(page.locator('#lis_title')).toHaveAttribute('maxlength', '120');
			await page.locator('form[data-lis-submit-form] [type="submit"]').first().click();
			await page.waitForURL(/lis_edited=1/);
			expect(await e2e(request, `find&type=lis_event&title=${encodeURIComponent(u.event_title)}`)).toEqual([u.event]);

			await page.goto(edit);
			await forceSubmit(page, '#lis_title', LONG_TITLE);
			await expect(page.locator('.lis-notice-error')).toContainText('Event title can be up to 120 characters');
			expect(await e2e(request, `find&type=lis_event&title=${encodeURIComponent(u.event_title)}`), 'title after the refused save').toEqual([u.event]);
		});
	});
});
