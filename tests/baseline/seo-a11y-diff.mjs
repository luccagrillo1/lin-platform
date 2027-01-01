#!/usr/bin/env node
// SEO (plan §3.3) and axe (§3.4) audit of many pages at once: production
// baselines against staging captures, both made by capture.mjs.
//
//   node seo-a11y-diff.mjs --pages pages.tsv --candidates <dir> [--baselines <dir>]... [--out report.json]
//
// pages.tsv: one "<slug>\t<path>" per line. Each slug needs <candidates>/<slug>/
// and a baseline in the first --baselines dir that has <slug>/seo.json
// (default ../../docs/theme/baselines).
//
// Beyond diff.mjs --only seo,a11y, this:
//   - drops the `nc` cache-busting parameter from every URL on both sides
//     (README: one-sided `nc` shows up in redirect_to and page links);
//   - checks the staging canonical as §3.3.2 says: with staging's host swapped
//     for production's it must equal the baseline canonical. Staging pointing at
//     its own host is expected there (decision 2026-12-21), so it's only noted;
//   - notes robots / X-Robots-Tag (staging should be noindex);
//   - splits new axe targets into "same rule already known at that width"
//     (often a renamed selector) and "rule new at that width".
// It never fails a page by itself: it lists, and the audit labels each line.

import { readFile, writeFile } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import { join } from 'node:path';
import { parseArgs } from 'node:util';

const { values: opt } = parseArgs({
  options: {
    pages: { type: 'string' },
    candidates: { type: 'string' },
    baselines: { type: 'string', multiple: true, default: [] },
    out: { type: 'string' },
  },
});
if (!opt.pages || !opt.candidates) { console.error('usage: node seo-a11y-diff.mjs --pages f --candidates dir [--baselines dir]... [--out f]'); process.exit(2); }
const baseDirs = opt.baselines.length ? opt.baselines : [new URL('../../docs/theme/baselines', import.meta.url).pathname];
const json = async p => existsSync(p) ? JSON.parse(await readFile(p, 'utf8')) : null;
const same = (x, y) => JSON.stringify(x) === JSON.stringify(y);

const dropNc = s => !/nc(=|%3D)\d/i.test(s) ? s : s.replace(/([?&])nc=\d+&?/g, (m, p) => p === '?' ? '?' : '&').replace(/[?&]$/, '').replace(/\?&/, '?')
  .replace(/%3Fnc%3D\d+(%26)?/gi, (m, amp) => amp ? '%3F' : '').replace(/%26nc%3D\d+/gi, '');
const norm = (v, from, to) => Array.isArray(v) ? v.map(x => norm(x, from, to))
  : v && typeof v === 'object' ? Object.fromEntries(Object.entries(v).map(([k, x]) => [k, norm(x, from, to)]))
  : typeof v === 'string' ? dropNc(from ? v.split(from).join(to) : v) : v;
const types = s => (s ?? []).flatMap(x => x?.['@graph'] ?? [x]).map(x => [].concat(x?.['@type'] ?? '?').join('+')).sort();

const lines = (await readFile(opt.pages, 'utf8')).split('\n').filter(Boolean).map(l => l.split('\t'));
const report = [];
for (const [slug, path] of lines) {
  const base = baseDirs.map(d => join(d, slug)).find(d => existsSync(join(d, 'seo.json')));
  const cand = join(opt.candidates, slug);
  const r = { slug, path, baseline: base ?? null, candidate: cand, seo: [], a11y: [], notes: [] };
  report.push(r);
  const [ma, mb, sa0, sb0, xa, xb] = await Promise.all([
    base && json(join(base, 'meta.json')), json(join(cand, 'meta.json')),
    base && json(join(base, 'seo.json')), json(join(cand, 'seo.json')),
    base && json(join(base, 'a11y.json')), json(join(cand, 'a11y.json')),
  ]);
  if (!sa0 || !sb0) { r.notes.push(`missing ${!sa0 ? 'baseline' : 'candidate'} seo.json`); continue; }
  const hostA = new URL(ma.url).host, hostB = new URL(mb.url).host;
  const sa = norm(sa0), sb = norm(sb0, hostB, hostA);

  for (const k of ['status', 'title', 'description', 'og', 'h1', 'headings']) if (!same(sa[k], sb[k])) r.seo.push({ field: k, baseline: sa[k], candidate: sb[k] });
  // Canonical, §3.3.2: staging's own host swapped for production's must give the baseline canonical.
  if (sb.canonical !== sa.canonical) r.seo.push({ field: 'canonical (host swapped)', baseline: sa.canonical, candidate: sb.canonical });
  r.notes.push(`canonical on staging: ${sb0.canonical ?? 'none'}`);
  r.notes.push(`robots: baseline ${JSON.stringify(sa.robots)} / candidate ${JSON.stringify(sb0.robots)}; X-Robots-Tag ${JSON.stringify(sa.xRobotsTag)} / ${JSON.stringify(sb0.xRobotsTag)}`);
  const ta = types(sa.schema), tb = types(sb.schema);
  if (!same(ta, tb)) r.seo.push({ field: 'schema types', baseline: ta, candidate: tb });
  else if (!same(sa.schema, sb.schema)) r.seo.push({ field: 'schema content', baseline: sa.schema, candidate: sb.schema });
  const la = new Set(sa.internalLinks), lb = new Set(sb.internalLinks);
  const lost = [...la].filter(l => !lb.has(l)), gained = [...lb].filter(l => !la.has(l));
  if (lost.length) r.seo.push({ field: 'internal links lost', baseline: lost, candidate: null });
  if (gained.length) r.notes.push(`internal links added: ${gained.join(', ')}`);

  if (xa && xb) {
    for (const at of Object.keys(xb)) {
      const known = new Set((xa[at] ?? []).flatMap(v => v.targets.map(t => `${v.id} ${t}`)));
      const knownRules = new Set((xa[at] ?? []).map(v => v.id));
      for (const v of xb[at]) for (const t of v.targets) {
        if (known.has(`${v.id} ${t}`)) continue;
        r.a11y.push({ at, rule: v.id, impact: v.impact, target: t, ruleKnownAtWidth: knownRules.has(v.id) });
      }
      const now = new Set(xb[at].flatMap(v => v.targets.map(t => `${v.id} ${t}`)));
      const gone = [...known].filter(k => !now.has(k));
      if (gone.length) r.notes.push(`a11y ${at} gone: ${gone.join(' | ')}`);
    }
    r.notes.push(`a11y counts (targets) baseline ${JSON.stringify(Object.fromEntries(Object.entries(xa).map(([k, v]) => [k, v.reduce((n, x) => n + x.targets.length, 0)])))} / candidate ${JSON.stringify(Object.fromEntries(Object.entries(xb).map(([k, v]) => [k, v.reduce((n, x) => n + x.targets.length, 0)])))}`);
  } else r.notes.push('a11y.json missing on one side');
}

for (const r of report) {
  console.log(`\n## ${r.slug} ${r.path}  (seo ${r.seo.length}, new axe ${r.a11y.length})`);
  for (const d of r.seo) console.log(`- seo ${d.field}: ${JSON.stringify(d.baseline)} -> ${JSON.stringify(d.candidate)}`.slice(0, 900));
  for (const d of r.a11y) console.log(`- axe ${d.at} ${d.rule} (${d.impact}${d.ruleKnownAtWidth ? ', rule already known' : ', rule NEW'}) ${d.target}`);
  for (const n of r.notes) console.log(`  · ${n}`.slice(0, 900));
}
if (opt.out) await writeFile(opt.out, JSON.stringify(report, null, 2) + '\n');
