// Design token scan with Dembrandt (plan §3.1, setup step 7.1).
//
// Used by capture.mjs (tokens.json + design.md in the capture folder) and by
// diff.mjs (computeDrift). Dembrandt is pinned to an exact version in
// package.json because this reaches into two of its internal files.
//
// Three settings are not optional:
// - The browser's own user agent. Dembrandt sends a desktop Chrome-on-Windows
//   user agent by default, and the bot check answers a spoofed user agent with
//   "Checking your browser..." (HTTP 403), so the scan would read the
//   challenge page (plan §7.2).
// - DEMBRANDT_DISABLE_REVEAL=1. The "reveal hidden content" step clicks menus
//   and links; on /about/ it navigated to /all-posts/ and scanned that page
//   instead. Clicking around a live site is also a write risk.
// - DEMBRANDT_NO_HEADED_FALLBACK=1, so a failed load fails instead of opening
//   a visible browser.
// Never pass --stealth: it fakes a fingerprint to get past bot checks.

import { execFile } from 'node:child_process';
import { promisify } from 'node:util';
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const run = promisify(execFile);
const here = dirname(fileURLToPath(import.meta.url));
const DEM = join(here, 'node_modules/dembrandt');
export const DEMBRANDT_VERSION = JSON.parse(readFileSync(join(DEM, 'package.json'), 'utf8')).version;

// Dembrandt drives its own copy of Playwright, so ask that copy for its UA.
async function ownUserAgent() {
  const { chromium } = await import(join(DEM, 'node_modules/playwright-core/index.mjs'))
    .catch(() => import('playwright-core'));
  const browser = await chromium.launch();
  try { return await (await browser.newPage()).evaluate(() => navigator.userAgent); }
  finally { await browser.close(); }
}

export async function scanTokens(url) {
  const ua = await ownUserAgent();
  const { stdout } = await run(process.execPath, [join(DEM, 'dist/index.js'), url, '--json-only', '--user-agent', ua], {
    env: { ...process.env, DEMBRANDT_DISABLE_REVEAL: '1', DEMBRANDT_NO_HEADED_FALLBACK: '1' },
    maxBuffer: 64 * 1024 * 1024,
    timeout: 5 * 60 * 1000,
  });
  const result = JSON.parse(stdout);
  const status = result.meta?.httpStatus;
  if (status !== 200) throw new Error(`dembrandt got HTTP ${status} for ${url} (bot check?)`);
  if (new URL(result.url).pathname !== new URL(url).pathname) throw new Error(`dembrandt scanned ${result.url}, not ${url}`);
  const { generateDesignMd } = await import(join(DEM, 'dist/lib/formatters/markdown.js'));
  return { result, designMd: generateDesignMd(result, { version: DEMBRANDT_VERSION }) };
}

export async function tokenDrift(baseline, candidate) {
  const { computeDrift } = await import(join(DEM, 'dist/lib/drift.js'));
  return computeDrift(baseline, candidate);
}
