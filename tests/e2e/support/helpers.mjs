// Shared helpers for the flows. Everything talks to the local Playground only.
import { deflateSync } from 'node:zlib';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { expect } from '@playwright/test';

const here = dirname(fileURLToPath(import.meta.url));

/** The ids the global setup's seed returned. */
export function seed() {
	return JSON.parse(readFileSync(resolve(here, '../test-results/seed.json'), 'utf8'));
}

/** Calls a lin-e2e endpoint (see support/mu-plugins/lin-e2e.php) and returns its JSON. */
export async function e2e(request, query) {
	const res = await request.get(`/?lin_e2e=${query}`);
	expect(res.ok(), `lin_e2e=${query}`).toBeTruthy();
	return res.json();
}

export const resetMail = (request) => e2e(request, 'reset');
export const mail = (request) => e2e(request, 'mail');
export const listing = (request, id) => e2e(request, `post&id=${id}`);
export const findListing = async (request, title) => (await e2e(request, `find&title=${encodeURIComponent(title)}`))[0] || 0;

/** Signs in through wp-login.php. Test accounts exist only on the local Playground. */
export async function signIn(page, user, pass) {
	await page.goto('/wp-login.php');
	await page.fill('#user_login', user);
	await page.fill('#user_pass', pass);
	await page.click('#wp-submit');
	await page.waitForURL((u) => !u.pathname.endsWith('/wp-login.php'));
}

/** Playground's default admin (a local test value, as in tests/e2e/sponsors/blueprint.json). */
export const signInAdmin = (page) => signIn(page, 'admin', 'password');

/** A solid-colour PNG as an upload payload. */
export function png(name = 'photo.png', w = 800, h = 500) {
	const crc = (buf) => {
		let c, crcv = 0xffffffff;
		for (const b of buf) {
			c = (crcv ^ b) & 0xff;
			for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
			crcv = (crcv >>> 8) ^ c;
		}
		return (crcv ^ 0xffffffff) >>> 0;
	};
	const chunk = (type, data) => {
		const len = Buffer.alloc(4); len.writeUInt32BE(data.length);
		const td = Buffer.concat([Buffer.from(type), data]);
		const c = Buffer.alloc(4); c.writeUInt32BE(crc(td));
		return Buffer.concat([len, td, c]);
	};
	const ihdr = Buffer.alloc(13);
	ihdr.writeUInt32BE(w, 0); ihdr.writeUInt32BE(h, 4); ihdr[8] = 8; ihdr[9] = 2;
	const row = Buffer.concat([Buffer.from([0]), Buffer.alloc(w * 3, 0x5a)]);
	const raw = Buffer.concat(Array.from({ length: h }, () => row));
	const buffer = Buffer.concat([
		Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
		chunk('IHDR', ihdr), chunk('IDAT', deflateSync(raw)), chunk('IEND', Buffer.alloc(0)),
	]);
	return { name, mimeType: 'image/png', buffer };
}

/** A unique, recognisable suffix for names and emails made by a run. */
export const stamp = () => Date.now().toString(36);

/**
 * Types into the search results page's box once its script is listening
 * (site-search.js's page() stamps history.state.lisq before it binds `input`),
 * then waits for the page to redraw for that query (it sets data-q, then the
 * title). The redraw waits for the search index, which a cold Playground can
 * take a while to build, hence the longer wait.
 */
export async function typeSearch(page, q) {
	await page.waitForFunction(() => history.state && 'lisq' in history.state);
	await page.locator('#lis-ss-q').fill(q);
	await expect(page.locator('.lis-ss-page'), `results redrawn for "${q}"`).toHaveAttribute('data-q', q, { timeout: 30_000 });
}
