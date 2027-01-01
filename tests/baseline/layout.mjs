#!/usr/bin/env node
/**
 * Compare where every piece of text and every image sits on two versions of a
 * page, across many widths. Catches drift between the six screenshot widths
 * (breakpoint mistakes), and names the element instead of showing pixels.
 *
 *   node layout.mjs <old-url> <new-url> [--root .entry-content] [--widths 390,768] [--tolerance 1]
 *
 * Only reads the pages. Exits 1 when something moved or changed style.
 */
import { chromium } from 'playwright';

const args = process.argv.slice(2);
const opt = (name, fallback) => {
	const i = args.indexOf(`--${name}`);
	return i < 0 ? fallback : args.splice(i, 2)[1];
};
const root = opt('root', '.entry-content');
const widths = opt('widths', '360,390,480,560,620,700,768,800,861,922,950,1024,1200,1440,1920').split(',').map(Number);
const tolerance = Number(opt('tolerance', 1));
const [oldUrl, newUrl] = args;
if (!oldUrl || !newUrl) {
	console.error('Usage: node layout.mjs <old-url> <new-url>');
	process.exit(2);
}

const read = (rootSelector) => {
	const el = document.querySelector(rootSelector);
	const items = [];
	const top = el.getBoundingClientRect().top;
	const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
	const range = document.createRange();
	while (walker.nextNode()) {
		const node = walker.currentNode;
		const text = node.data.replace(/[\s\u00a0]+/g, ' ').trim();
		if (!text || ['SCRIPT', 'STYLE', 'NOSCRIPT'].includes(node.parentElement.tagName)) continue;
		range.selectNodeContents(node);
		const r = range.getBoundingClientRect();
		if (!r.width) continue;
		const s = getComputedStyle(node.parentElement);
		items.push({
			key: text.slice(0, 40),
			box: [r.left, r.top - top, r.width, r.height],
			style: [s.fontFamily, s.fontSize, s.fontWeight, s.fontStyle, s.lineHeight, s.letterSpacing, s.color, s.textTransform, s.textDecorationLine].join(' | '),
		});
	}
	for (const img of el.querySelectorAll('img')) {
		const r = img.getBoundingClientRect();
		if (getComputedStyle(img).position === 'absolute') continue; // background photo
		items.push({ key: `img ${img.src.split('/').pop()}`, box: [r.left, r.top - top, r.width, r.height], style: getComputedStyle(img).borderRadius });
	}
	items.push({ key: '(content height)', box: [0, 0, 0, el.getBoundingClientRect().height], style: '' });
	items.push({ key: '(sideways scroll)', box: [0, 0, document.documentElement.scrollWidth, 0], style: '' });
	return items;
};

const browser = await chromium.launch();
const capture = async (url) => {
	const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
	const response = await page.goto(url, { waitUntil: 'networkidle' });
	if (response.status() !== 200) throw new Error(`${url}: HTTP ${response.status()}`);
	const out = {};
	for (const width of widths) {
		await page.setViewportSize({ width, height: 900 });
		await page.evaluate(() => document.fonts.ready);
		await page.waitForTimeout(250);
		out[width] = await page.evaluate(read, root);
	}
	await page.close();
	return out;
};
const [before, after] = [await capture(oldUrl), await capture(newUrl)];
await browser.close();

let problems = 0;
for (const width of widths) {
	const a = before[width];
	const b = after[width];
	const lines = [];
	if (a.length !== b.length) lines.push(`item count ${a.length} -> ${b.length}`);
	a.forEach((old, i) => {
		const now = b[i];
		if (!now) return;
		if (old.key !== now.key && !old.key.startsWith('http')) lines.push(`text "${old.key}" -> "${now.key}"`);
		const moved = old.box.map((v, k) => now.box[k] - v);
		if (moved.some((d) => Math.abs(d) > tolerance)) lines.push(`"${old.key}" moved x ${moved[0].toFixed(1)}, y ${moved[1].toFixed(1)}, w ${moved[2].toFixed(1)}, h ${moved[3].toFixed(1)}`);
		if (old.style !== now.style) lines.push(`"${old.key}" style ${old.style} -> ${now.style}`);
	});
	problems += lines.length;
	console.log(`${width}px: ${lines.length ? `${lines.length} difference(s)` : 'same'}`);
	for (const line of lines.slice(0, 12)) console.log(`  - ${line}`);
	if (lines.length > 12) console.log(`  … ${lines.length - 12} more`);
}
process.exit(problems ? 1 : 0);
