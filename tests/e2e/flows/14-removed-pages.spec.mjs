// Flow 14: removed pages answer 301 (lis-directory 0.88.5, rule 7).
// Runs migrations/2026-12-23-remove-pages.php inside the Playground site, on
// copies of the three staging pages (same content, so its md5 checks pass):
// the dry run writes nothing, `apply` trashes the pages and each old URL 301s
// to its target in one hop, the Sitemap's "Post a Job" link moves to
// /post-job-opening/, and `rollback apply` puts every row back as it was.
// The old path => target pairs are read from the migration itself.
import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { e2e } from '../support/helpers.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const script = readFileSync(resolve(here, '../../../migrations/2026-12-23-remove-pages.php'), 'utf8');
const pairs = [...script.matchAll(/^\t'([a-z0-9/-]+)'\s*=>\s*array\(\s*\d+,\s*'[^']*',\s*'[0-9a-f]{32}',\s*'([^']+)'\s*\)/gm)]
	.map((m) => ({ from: `/${m[1]}/`, to: m[2] }));

const run = (request, mode) => e2e(request, `remove_pages&mode=${mode}`);
const state = async (request) => (await e2e(request, 'removed_state')).state;

test.describe.serial('removed pages', () => {
	let seeded;

	test.beforeAll(async ({ request }) => {
		expect(pairs.map((p) => p.from)).toEqual([
			'/services/merchandise/',
			'/services/job-listings/post-a-job/',
			'/services/event-calendar/single-event/',
		]);
		seeded = await e2e(request, 'removed_pages');
		expect(seeded.md5).toEqual({ post_a_job: '97f9d22a743c426df5135642b499c5c2', single_event: 'e55cab2e8aa5c3c3165d172c88af7003' });
	});

	test('dry run plans three trashes and the Sitemap link, and writes nothing', async ({ request }) => {
		const out = await run(request, 'dry');
		expect(out.error, out.log.join('\n')).toBeNull();
		expect(out.log.filter((l) => l.startsWith('Would: trash'))).toHaveLength(3);
		expect(out.log.some((l) => l.includes("Sitemap's") && l.includes('/post-job-opening/'))).toBe(true);
		expect(await state(request)).toBe(seeded.state);
		for (const { from } of pairs) {
			expect((await request.get(from, { maxRedirects: 0 })).status(), from).toBe(200);
		}
	});

	test('apply: each old URL 301s to its target in one hop', async ({ request }) => {
		const out = await run(request, 'apply');
		expect(out.error, out.log.join('\n')).toBeNull();
		for (const { from, to } of pairs) {
			for (const url of [from, from.replace(/\/$/, ''), `${from}?utm_source=x`]) {
				const res = await request.get(url, { maxRedirects: 0 });
				expect(res.status(), url).toBe(301);
				expect(new URL(res.headers().location).pathname, url).toBe(to);
			}
			expect((await request.get(to, { maxRedirects: 0 })).status(), to).toBe(200);
		}
		const sitemap = await (await request.get('/sitemap/')).text();
		expect(sitemap).toContain('href="/post-job-opening/">Post a Job</a>');
		expect(sitemap).not.toContain('post-a-job');
		// A second apply changes nothing.
		const again = await run(request, 'apply');
		expect(again.log.join('\n')).toContain('Already done');
	});

	test('rollback apply puts every row back', async ({ request }) => {
		const dry = await run(request, 'rollback');
		expect(dry.error, dry.log.join('\n')).toBeNull();
		const out = await run(request, 'rollback_apply');
		expect(out.error, out.log.join('\n')).toBeNull();
		expect(await state(request)).toBe(seeded.state);
		for (const { from } of pairs) {
			expect((await request.get(from, { maxRedirects: 0 })).status(), from).toBe(200);
		}
	});
});
