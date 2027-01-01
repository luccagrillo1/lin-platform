// Flow 4: the Verified queue (plan §4.4): approve, reject, ask for more.
// Approving publishes the listing and adds the badge.
import { test, expect } from '@playwright/test';
import { e2e, resetMail, mail, listing, signInAdmin, stamp } from '../support/helpers.mjs';

const QUEUE = '/wp-admin/edit.php?post_type=lis_listing&page=lis_verified';
const REQUESTER = 'requester@example.test';

test('approve, reject and ask for more each update the request and email the owner', async ({ page, request }) => {
	await resetMail(request);
	const id = stamp();
	const make = async (label) => (await e2e(request, `submission&title=${encodeURIComponent(`E2E ${label} ${id}`)}`)).id;
	const approveId = await make('Approve');
	const rejectId = await make('Reject');
	const moreId = await make('More');

	await signInAdmin(page);
	await page.goto(QUEUE);
	const card = (pid) => page.locator(`.q7-card[data-id="${pid}"]`);

	// Approve: published, verified, badge on the listing page.
	await card(approveId).getByRole('button', { name: 'Approve', exact: true }).click();
	await page.waitForURL(/done=approved/);
	let l = await listing(request, approveId);
	expect(l.status).toBe('publish');
	expect(l.vf_state).toBe('approved');
	expect(l.verified).toBe(true);
	await page.goto(`/?p=${approveId}`);
	await expect(page.locator('.lis-vf-seal').first()).toBeVisible();

	// Reject, with a reason: stays unpublished.
	await page.goto(QUEUE);
	await card(rejectId).getByRole('button', { name: 'Reject…' }).click();
	const rj = page.locator('#q7-reject');
	await expect(rj).toBeVisible();
	await rj.getByLabel('Outside our area').check();
	await rj.getByRole('button', { name: 'Reject and email them' }).click();
	await page.waitForURL(/done=rejected/);
	l = await listing(request, rejectId);
	expect(l.vf_state).toBe('rejected');
	expect(l.status).not.toBe('publish');
	expect(l.verified).toBe(false);

	// Ask for more: moves to Waiting on them.
	await page.goto(QUEUE);
	await card(moreId).getByRole('button', { name: 'Ask for more' }).click();
	const mo = page.locator('#q7-more');
	await expect(mo).toBeVisible();
	await mo.getByRole('button', { name: 'Send' }).click();
	await page.waitForURL(/done=more/);
	l = await listing(request, moreId);
	expect(l.vf_state).toBe('waiting');
	expect(l.status).toBe('pending');

	// One email to the owner per decision (the seed's account-confirmation email aside).
	const subjects = (await mail(request)).filter((m) => m.to === REQUESTER).map((m) => m.subject);
	expect(subjects.filter((x) => /^You’re verified on /.test(x))).toHaveLength(1);
	expect(subjects.filter((x) => /^About your .* submission$/.test(x))).toHaveLength(1);
	expect(subjects.filter((x) => /^One more thing for your /.test(x))).toHaveLength(1);
});
