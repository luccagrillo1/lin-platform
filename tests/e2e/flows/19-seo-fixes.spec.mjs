// Flow 19: fixes from the production SEO audit (docs/theme/audits/2026-12-23-production-seo.md).
//  - F2: single events' breadcrumb links straight to the calendar page, not /events/ (a 301),
//    and /events/ is kept out of the SEOPress sitemap;
//  - F3: a meta and og description on /listings/, job and post categories, the A–Z page,
//    organizer and venue pages (through SEOPress's filter; wp_head without SEOPress, once),
//    and migrations/2026-12-23-page-descriptions.php for Sponsor, List your business and
//    Get verified (dry run, apply, rollback);
//  - F4: one h1 on the A–Z, All Listings, Sponsor, Event Calendar and (lin) LIS Up pages,
//    and it's the visible one; a plain page keeps its title;
//  - F5: a job page without JobPosting has one robots tag (noindex) and is out of the
//    sitemap; an event with no venue, or an online one, still has a location.
// SEOPress can't be installed in Playground: lin-e2e-seo.php stands in for its head tags
// (built through the same filters) when `seo_stub` is on. LIS Events is on for this file only.
import { test, expect } from '@playwright/test';
import { HEADER } from '../playwright.config.mjs';
import { e2e } from '../support/helpers.mjs';

let u;

const html = async (request, url) => {
	const res = await request.get(url);
	expect(res.status(), url).toBe(200);
	return res.text();
};
const head = (s) => s.slice(0, s.indexOf('</head>'));
const metas = (s, attr, name) => [...head(s).matchAll(new RegExp(`<meta[^>]+${attr}=["']${name}["'][^>]*>`, 'gi'))].map((m) => m[0]);
const content = (tag) => (tag.match(/content=["']([^"']*)["']/i) || [])[1] || '';
const h1s = (s) => [...s.matchAll(/<h1[\s>][\s\S]*?<\/h1>/gi)].map((m) => m[0].replace(/<br\s*\/?>/gi, ' ').replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim());
const ld = (s, type) => [...s.matchAll(/<script[^>]+application\/ld\+json[^>]*>([\s\S]*?)<\/script>/gi)]
	.map((m) => { try { return JSON.parse(m[1]); } catch { return null; } })
	.filter((j) => j && j['@type'] === type);

test.beforeAll(async ({ request }) => {
	const on = await e2e(request, 'events&on=1');
	expect(on.active, `LIS Events active (${on.error})`).toBe(true);
	u = await e2e(request, 'seo_seed');
	expect(u.error).toBeUndefined();
	expect(u.theme).toBe(HEADER === 'lin' ? 'lin' : 'astra');
});
test.afterAll(async ({ request }) => {
	await e2e(request, 'seo_stub&on=0');
	await e2e(request, 'seo_breadcrumbs&on=0');
	await e2e(request, 'events&on=0');
});

test.describe('F2: /events/', () => {
	test('the single event breadcrumb links to the calendar page, not /events/', async ({ request }) => {
		await e2e(request, 'seo_breadcrumbs&on=1');
		try {
			const s = await html(request, u.ev_venue);
			const crumbs = (s.match(/<nav[^>]+breadcrumb[\s\S]*?<\/nav>/i) || [''])[0];
			expect(crumbs, 'Astra breadcrumb bar').toContain('trail-items');
			expect(crumbs).toContain(`href="${u.calendar_url}"`);
			expect(crumbs).not.toContain(`href="${u.events_arch}"`);
		} finally {
			await e2e(request, 'seo_breadcrumbs&on=0');
		}
	});

	test('/events/ is not in the SEOPress sitemap; other archives are', async ({ request }) => {
		const sm = await e2e(request, 'seo_sitemap');
		expect(sm.archive.lis_event).toBe('');
		expect(sm.archive.lis_job).toContain('<loc>');
	});
});

test.describe('F3: descriptions', () => {
	const ours = () => [
		['/listings/', u.listings],
		['job category', u.job_cat],
		['post category', u.post_cat],
		['A–Z page', u.index],
		['organizer', u.organizer],
		['venue', u.venue],
	];

	test('with SEOPress: one meta description and one og:description on each page', async ({ request }) => {
		await e2e(request, 'seo_stub&on=1');
		for (const [name, url] of ours()) {
			expect(url, name).toBeTruthy();
			const s = await html(request, url);
			const d = metas(s, 'name', 'description');
			const og = metas(s, 'property', 'og:description');
			expect(d, `${name}: meta description`).toHaveLength(1);
			expect(og, `${name}: og:description`).toHaveLength(1);
			expect(content(d[0]).length, `${name}: "${content(d[0])}"`).toBeGreaterThan(50);
			expect(content(d[0]).length).toBeLessThanOrEqual(160);
		}
		const org = content(metas(await html(request, u.organizer), 'name', 'description')[0]);
		expect(org).toContain('by E2E Sandi Organizer');
		expect(org).toContain('E2E SEO Barrel Night');
		expect(content(metas(await html(request, u.venue), 'name', 'description')[0])).toContain('at E2E Barrel Hall');
		expect(content(metas(await html(request, u.job_cat), 'name', 'description')[0])).toMatch(/^E2E Healthcare jobs in Sandpoint/);
	});

	test('without SEOPress: the same description, printed once', async ({ request }) => {
		await e2e(request, 'seo_stub&on=0');
		for (const [name, url] of ours()) {
			const d = metas(await html(request, url), 'name', 'description');
			expect(d, `${name}: meta description`).toHaveLength(1);
		}
	});

	test.describe.serial('page descriptions migration', () => {
		const descs = async (request) => {
			const out = {};
			for (const [k, id] of Object.entries(u.pages)) out[k] = (await e2e(request, `seo_desc&id=${id}`)).desc;
			return out;
		};

		test('dry run writes nothing', async ({ request }) => {
			const out = await e2e(request, 'seo_pages_mig&mode=dry');
			expect(out.error, out.log.join('\n')).toBeNull();
			expect(out.log.filter((l) => l.startsWith('Would: set'))).toHaveLength(3);
			expect(await descs(request)).toEqual({ sponsor: '', get_verified: '', list: '' });
		});

		test('apply sets them, and SEOPress prints them', async ({ request }) => {
			const out = await e2e(request, 'seo_pages_mig&mode=apply');
			expect(out.error, out.log.join('\n')).toBeNull();
			const d = await descs(request);
			for (const v of Object.values(d)) {
				expect(v.length).toBeGreaterThan(80);
				expect(v.length).toBeLessThanOrEqual(160);
			}
			expect(d.sponsor).toContain("what's on and who's hiring");
			expect(d.list).toMatch(/^Verified is free, visibility is extra\./);
			await e2e(request, 'seo_stub&on=1');
			const s = await html(request, u.sponsor);
			expect(metas(s, 'name', 'description').map(content)).toEqual([d.sponsor].map((x) => x.replace(/'/g, '&#039;')));
			// A second apply stops: it already ran.
			expect((await e2e(request, 'seo_pages_mig&mode=apply')).error).toContain('already ran');
		});

		test('rollback apply takes them off again', async ({ request }) => {
			const out = await e2e(request, 'seo_pages_mig&mode=rollback_apply');
			expect(out.error, out.log.join('\n')).toBeNull();
			expect(await descs(request)).toEqual({ sponsor: '', get_verified: '', list: '' });
			for (const id of Object.values(u.pages)) expect((await e2e(request, `seo_desc&id=${id}`)).exists).toBe(false);
		});
	});
});

test.describe('F4: one h1', () => {
	const pages = () => [
		['A–Z', u.index, 'The Index'],
		['All Listings', u.grid, 'All Listings'],
		['Sponsor', u.sponsor, 'Get seen by the whole town.'],
		['Event Calendar', u.calendar, 'Get out of the house.'],
		...(HEADER === 'lin' ? [['Sponsor (lin plain template)', u.sponsor_plain, 'Get seen by the whole town.'], ['LIS Up', u.lisup, 'LIS Up']] : []),
	];

	test('each page has exactly one h1 in its HTML, and it is the one shown', async ({ request, page }) => {
		for (const [name, url, text] of pages()) {
			expect(h1s(await html(request, url)), name).toEqual([text]);
			await page.goto(url);
			await expect(page.locator('h1'), name).toHaveCount(1);
			await expect(page.locator('h1'), name).toBeVisible();
		}
	});

	test('a plain page keeps its title h1', async ({ request }) => {
		expect(h1s(await html(request, u.plain))).toEqual(['E2E Plain Page']);
	});

	test('LIS Up: the intro heading looks the same as an h2', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'lin template only');
		await page.goto(u.lisup);
		const st = await page.locator('.lin-posts-intro h2').evaluate((e) => {
			const c = getComputedStyle(e);
			return { size: c.fontSize, weight: c.fontWeight, lh: c.lineHeight, ls: c.letterSpacing, mb: c.marginBottom, mt: c.marginTop };
		});
		expect(st).toEqual({ size: '54px', weight: '600', lh: '75.6px', ls: '-0.5px', mb: '24px', mt: '0px' });
	});
});

test.describe('F5: schema', () => {
	test('a job without JobPosting has one robots tag, noindex, and is out of the sitemap', async ({ request }) => {
		for (const stub of ['1', '0']) {
			await e2e(request, `seo_stub&on=${stub}`);
			for (const url of [u.seeking, u.gig]) {
				const s = await html(request, url);
				const r = metas(s, 'name', 'robots');
				expect(r, `${url} (SEOPress ${stub})`).toHaveLength(1);
				expect(content(r[0])).toMatch(/noindex/);
				expect(ld(s, 'JobPosting')).toHaveLength(0);
			}
			const s = await html(request, u.hiring);
			expect(ld(s, 'JobPosting')).toHaveLength(1);
			expect(metas(s, 'name', 'robots').map(content).join(' ')).not.toMatch(/noindex/);
		}
		const sm = await e2e(request, 'seo_sitemap');
		expect(sm.jobs).toContain('E2E SEO Dental Assistant');
		expect(sm.jobs).not.toContain('E2E SEO Massage Therapist Looking');
		expect(sm.jobs).not.toContain('E2E SEO Rake My Yard');
	});

	test('every event has a location: its venue, the town, or online', async ({ request }) => {
		const ev = async (url) => {
			const all = ld(await html(request, url), 'Event');
			expect(all, url).toHaveLength(1);
			return all[0];
		};
		const venue = await ev(u.ev_venue);
		expect(venue.location).toMatchObject({ '@type': 'Place', name: 'E2E Barrel Hall', address: { addressLocality: 'Sandpoint', postalCode: '83864' } });
		expect(venue.eventAttendanceMode).toBe('https://schema.org/OfflineEventAttendanceMode');

		const none = await ev(u.ev_none);
		expect(none.location).toEqual({ '@type': 'Place', name: 'Sandpoint, Idaho', address: { '@type': 'PostalAddress', addressLocality: 'Sandpoint', addressRegion: 'ID', addressCountry: 'US' } });

		const online = await ev(u.ev_online);
		expect(online.location).toEqual({ '@type': 'VirtualLocation', url: 'https://example.test/talk' });
		expect(online.eventAttendanceMode).toBe('https://schema.org/OnlineEventAttendanceMode');
	});
});
