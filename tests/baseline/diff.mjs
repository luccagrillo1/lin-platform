#!/usr/bin/env node
// Compare two captures from capture.mjs (plan §3.2–3.5, setup step 7.7).
//
//   node diff.mjs <baseline-dir> <candidate-dir> [--out report.json] [--diff-images <dir>]
//                 [--only screens,seo,a11y,assets,perf,tokens]
//
// Exit 0: no differences. Exit 1: differences (listed). Exit 2: bad input.
//
// URLs in the candidate are compared with its host swapped for the baseline's
// (staging -> production). When either side is a staging capture, the canonical
// link, meta robots and X-Robots-Tag are not compared: staging always sets its
// own canonical and noindex (decision 2026-12-21). Production vs production
// still compares all three, and a production canonical pointing at a staging
// host is always a fail (§3.3.2).
//
// What counts as a difference:
//   tokens   any colour, type, spacing, radius, shadow, motion or breakpoint value
//            Dembrandt reports as changed, added or removed (§3.1). Not its own
//            0-100 drift score: that passed the page background turned red.
//   screens  any changed pixel (pixelmatch threshold 0.1), or a size change (§3.2)
//   seo      any change to title, description, robots*, canonical*, OG, H1,
//            heading order, schema types/blocks, or a lost internal link (§3.3)
//            (* and X-Robots-Tag: production vs production only)
//   a11y     a violation (rule + target) the baseline didn't have (§3.4)
//   perf     LCP > 2.5 s or CLS > 0.1 where the baseline was within budget, or worse than the baseline by
//            more than run-to-run noise: LCP +10% and +250 ms, CLS +0.05,
//            page weight +2% (§3.5). CLS +0.05, not +0.02: the same production
//            page measured 0.012 to 0.038 with no change to it, by load timing
//            and fallback font alone (the CI runner is Linux, the baselines
//            were captured on a Mac). The 0.1 budget still applies.

import { readFile, readdir, mkdir, writeFile } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import { join } from 'node:path';
import { parseArgs } from 'node:util';
import { PNG } from 'pngjs';
import pixelmatch from 'pixelmatch';
import { tokenDrift } from './tokens.mjs';

const NOISE = { lcpPct: 0.10, lcpMs: 250, cls: 0.05, bytesPct: 0.02 };
const BUDGET = { lcpMs: 2500, cls: 0.1 };
const STAGING = /wpcomstaging\.com|staging-c59c/;

const { values: opt, positionals: [a, b] } = parseArgs({
  allowPositionals: true,
  options: { out: { type: 'string' }, 'diff-images': { type: 'string' }, only: { type: 'string' } },
});
if (!a || !b) { console.error('usage: node diff.mjs <baseline-dir> <candidate-dir> [--out f] [--diff-images dir]'); process.exit(2); }

const json = async (dir, f) => existsSync(join(dir, f)) ? JSON.parse(await readFile(join(dir, f), 'utf8')) : null;
const diffs = [];
const info = [];
const add = (area, what, base, cand) => diffs.push({ area, what, baseline: base, candidate: cand });

// Host mapping: rewrite candidate URLs onto the baseline host.
const metaA = await json(a, 'meta.json'), metaB = await json(b, 'meta.json');
if (!metaA || !metaB) { console.error('both directories need a meta.json from capture.mjs'); process.exit(2); }
const hostA = new URL(metaA.url).host, hostB = new URL(metaB.url).host;
const swap = v => typeof v === 'string' ? v.split(hostB).join(hostA) : v;
const deep = v => Array.isArray(v) ? v.map(deep) : v && typeof v === 'object' ? Object.fromEntries(Object.entries(v).map(([k, x]) => [k, deep(x)])) : swap(v);
const same = (x, y) => JSON.stringify(x) === JSON.stringify(y);

// ---- screens (§3.2)
async function screens() {
  const dirA = join(a, 'screens'), dirB = join(b, 'screens');
  const list = async d => existsSync(d) ? (await readdir(d, { recursive: true })).filter(f => f.endsWith('.png')).sort() : [];
  const fa = await list(dirA), fb = await list(dirB);
  for (const f of fa.filter(f => !fb.includes(f))) add('screens', `${f} missing from candidate`, 'present', 'missing');
  for (const f of fb.filter(f => !fa.includes(f))) add('screens', `${f} new in candidate`, 'missing', 'present');
  let identical = 0;
  for (const f of fa.filter(f => fb.includes(f))) {
    const [ia, ib] = await Promise.all([readFile(join(dirA, f)), readFile(join(dirB, f))]);
    if (ia.equals(ib)) { identical++; continue; }
    const pa = PNG.sync.read(ia), pb = PNG.sync.read(ib);
    if (pa.width !== pb.width || pa.height !== pb.height) { add('screens', `${f} size`, `${pa.width}x${pa.height}`, `${pb.width}x${pb.height}`); continue; }
    const d = new PNG({ width: pa.width, height: pa.height });
    const n = pixelmatch(pa.data, pb.data, d.data, pa.width, pa.height, { threshold: 0.1 });
    if (n === 0) { identical++; continue; }
    add('screens', `${f} pixels changed`, 0, n);
    if (opt['diff-images']) {
      const p = join(opt['diff-images'], f);
      await mkdir(join(p, '..'), { recursive: true });
      await writeFile(p, PNG.sync.write(d));
    }
  }
  info.push(`screens: ${identical}/${fa.length} identical`);
}

// ---- SEO (§3.3)
async function seo() {
  const sa = await json(a, 'seo.json'), sbRaw = await json(b, 'seo.json');
  if (!sa || !sbRaw) { if (sa || sbRaw) add('seo', 'seo.json present in only one capture', !!sa, !!sbRaw); return; }
  const stagingSide = STAGING.test(metaA.url) || STAGING.test(metaB.url);
  const STAGING_ONLY = ['canonical', 'robots', 'xRobotsTag'];
  if (stagingSide) info.push(`seo: staging capture, not comparing ${STAGING_ONLY.join(', ')}`);
  else if (STAGING.test(sbRaw.canonical ?? '')) add('seo', 'canonical points at a staging host', sa.canonical, sbRaw.canonical);
  const sb = deep(sbRaw);
  for (const k of ['status', 'title', 'description', 'robots', 'xRobotsTag', 'canonical', 'og', 'h1', 'headings']) {
    if (stagingSide && STAGING_ONLY.includes(k)) continue;
    if (!same(sa[k], sb[k])) add('seo', k, sa[k], sb[k]);
  }
  const types = s => s.flatMap(x => x?.['@graph'] ?? [x]).map(x => [].concat(x?.['@type'] ?? '?').join('+')).sort();
  if (!same(types(sa.schema), types(sb.schema))) add('seo', 'schema types', types(sa.schema), types(sb.schema));
  else if (!same(sa.schema, sb.schema)) add('seo', 'schema content', sa.schema, sb.schema);
  const lost = sa.internalLinks.filter(l => !sb.internalLinks.includes(l));
  const gained = sb.internalLinks.filter(l => !sa.internalLinks.includes(l));
  if (lost.length) add('seo', 'internal links lost', lost, null);
  if (gained.length) info.push(`seo: ${gained.length} internal link(s) added: ${gained.join(', ')}`);
}

// ---- axe (§3.4)
async function a11y() {
  const xa = await json(a, 'a11y.json'), xb = await json(b, 'a11y.json');
  if (!xa || !xb) return;
  const keys = x => new Set(Object.entries(x).flatMap(([at, vs]) => vs.flatMap(v => v.targets.map(t => `${at} ${v.id} ${t}`))));
  const ka = keys(xa), kb = keys(xb);
  const added = [...kb].filter(k => !ka.has(k)), fixed = [...ka].filter(k => !kb.has(k));
  if (added.length) add('a11y', 'new violations', null, added);
  info.push(`a11y: ${ka.size} known, ${added.length} new, ${fixed.length} gone`);
}

// ---- Lighthouse (§3.5)
async function perf() {
  const pa = await json(a, 'perf.json'), pb = await json(b, 'perf.json');
  if (!pa || !pb) { if (pa || pb) info.push('perf: only one capture has perf.json; not compared'); return; }
  // A budget breach the baseline already has is a known issue (like a known axe
  // violation), not a difference; getting slower than the baseline still fails.
  if (pb.lcpMs > BUDGET.lcpMs && pa.lcpMs <= BUDGET.lcpMs) add('perf', 'LCP over budget (2.5 s)', pa.lcpMs, pb.lcpMs);
  if (pb.cls > BUDGET.cls && pa.cls <= BUDGET.cls) add('perf', 'CLS over budget (0.1)', pa.cls, pb.cls);
  if (pb.lcpMs > pa.lcpMs * (1 + NOISE.lcpPct) && pb.lcpMs - pa.lcpMs > NOISE.lcpMs) add('perf', 'LCP slower than baseline', pa.lcpMs, pb.lcpMs);
  if (pb.cls > pa.cls + NOISE.cls) add('perf', 'CLS worse than baseline', pa.cls, pb.cls);
  if (pb.totalBytes > pa.totalBytes * (1 + NOISE.bytesPct)) add('perf', 'page weight above baseline', pa.totalBytes, pb.totalBytes);
  info.push(`perf: LCP ${pa.lcpMs} -> ${pb.lcpMs} ms, CLS ${pa.cls} -> ${pb.cls}, weight ${pa.totalBytes} -> ${pb.totalBytes} B`);
  if (pa.lcpMs > BUDGET.lcpMs) info.push(`perf: known issue: baseline LCP ${pa.lcpMs} ms is already over the 2.5 s budget`);
  if (pa.cls > BUDGET.cls) info.push(`perf: known issue: baseline CLS ${pa.cls} is already over the 0.1 budget`);
}

// ---- design tokens (§3.1)
async function tokens() {
  const ta = await json(a, 'tokens.json'), tb = await json(b, 'tokens.json');
  if (!ta || !tb) { if (ta || tb) info.push('tokens: only one capture has tokens.json; not compared'); return; }
  const d = await tokenDrift(ta, tb);
  for (const w of d.warnings ?? []) info.push(`tokens: ${w}`);
  if (d.inconclusive) add('tokens', 'inconclusive: re-capture both sides', null, null);
  for (const c of d.changes) add('tokens', `${c.category} ${c.kind}${c.label ? ` ${c.label}` : c.key ? ` ${c.key}` : ''}`, c.before ?? c.baseline ?? null, c.after ?? c.candidate ?? null);
  info.push(`tokens: ${d.summary.changed} changed, ${d.summary.added} added, ${d.summary.removed} removed (Dembrandt score ${d.score})`);
}

// Scripts and stylesheets the baseline page didn't load. (Added after Jetpack's
// carousel attached itself to the migrated About page.) Fewer is fine.
async function assets() {
  const xa = await json(a, 'assets.json'), xb = await json(b, 'assets.json');
  if (!xa || !xb) { if (xa || xb) info.push('assets: only one capture has assets.json; not compared'); return; }
  const added = xb.filter(x => !xa.includes(x)), gone = xa.filter(x => !xb.includes(x));
  if (added.length) add('assets', 'new scripts or stylesheets', null, added);
  info.push(`assets: ${xa.length} -> ${xb.length}, ${added.length} new, ${gone.length} gone${gone.length ? ` (${gone.join(', ')})` : ''}`);
}

const AREAS = { screens, seo, a11y, assets, perf, tokens };
const only = opt.only ? opt.only.split(',').map(x => x.trim()) : Object.keys(AREAS);
for (const k of only) { if (!AREAS[k]) { console.error(`unknown area: ${k}`); process.exit(2); } await AREAS[k](); }

for (const l of info) console.log(l);
if (diffs.length) {
  console.log(`\n${diffs.length} difference(s):`);
  for (const d of diffs) console.log(`- [${d.area}] ${d.what}: ${JSON.stringify(d.baseline)} -> ${JSON.stringify(d.candidate)}`.slice(0, 600));
} else console.log('\n0 differences');
if (opt.out) await writeFile(opt.out, JSON.stringify({ baseline: a, candidate: b, differences: diffs, info }, null, 2) + '\n');
// Not process.exit(): Node can lock up shutting down while V8 is still compiling
// in the background, and the finished comparison then hangs forever.
process.exitCode = diffs.length ? 1 : 0;
