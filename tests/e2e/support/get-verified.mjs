// Steps of the Get verified form, shared by flows 1 and 2.
import { expect } from '@playwright/test';
import { png } from './helpers.mjs';

export const FORM = '/services/local-directory/get-verified/';

/** Fills steps 1–2 (business, where). Shared with flow 2. */
export async function fillBusiness(page, name) {
	await page.fill('#vf-name', name);
	await page.selectOption('#vf-cat', { label: 'Plumbers' });
	await page.fill('#vf-desc', 'Fixes pipes around town.');
	await page.click('[data-sec=biz] [data-next]');
	await page.locator('[data-sec=where] input[name=area][value=bonner]').check({ force: true });
	await page.fill('#vf-addr', '1 Main St, Sandpoint');
	await page.click('[data-sec=where] [data-next]');
}

/** Fills the photo and proof steps and sends the form. Shared with flow 2. */
export async function finishAndSend(page) {
	await page.locator('#vf-img').setInputFiles(png('cover.png'));
	await page.click('[data-sec=photo] [data-next]');
	await page.locator('#vf-sf').setInputFiles(png('storefront.png'));
	await page.click('[data-sec=proof] button[type=submit]');
	await page.waitForURL(/lis_vf=sent/);
	await expect(page.getByRole('heading', { name: /It’s in\./ })).toBeVisible();
}

