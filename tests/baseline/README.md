# Per-page baseline capture and diff

Setup step 7.7 of `docs/plans/LIN_Theme_Migration_Plan.md`. A single Playwright pass captures what §3.2 to §3.5 need for one page, and a diff script compares two captures. Nothing here ships (`tests/` isn't in the deploy artifact).

```bash
cd tests/baseline
npm ci
npx playwright install chromium

# baseline from production (a read, allowed by plan §5.1), before touching the page
node capture.mjs https://livinginsandpoint.com/about/ --out ../../docs/theme/baselines/about

# after the rebuild, the same page on staging
node capture.mjs https://staging-c59c-livinginsandpointcom.wpcomstaging.com/about/ --out /tmp/about-staging

node diff.mjs ../../docs/theme/baselines/about /tmp/about-staging --diff-images /tmp/about-diff

# where every line of text and every image sits, at 15 widths (finds breakpoint mistakes)
node layout.mjs https://livinginsandpoint.com/about/ https://staging-c59c-livinginsandpointcom.wpcomstaging.com/about/
```

**WordPress.com's cache can hand you the old page.** After a deploy or a migration script, a plain address may still return a saved copy (`x-ac: … HIT` or `STALE`), and the diff then says "0 differences" about a page that did change. `wp cache flush` doesn't clear it. Add `?nc=<random>` to **both** sides. With only one side marked, expect false alarms: the header cart icon goes away (WooCommerce loads only when there is a query string), the active menu link loses its color, and `redirect_to` and page links carry the `nc`.

`diff.mjs` exits 0 when there are no differences and 1 when there are, and prints each one. `--out report.json` saves the list. `--diff-images` writes pixelmatch overlays for changed screenshots, which Claude then reviews and labels regression, intended, or noise (§3.2.4).

## What a capture holds

| File | Plan | Contents |
|---|---|---|
| `screens/<state>/<width>-menu-closed.png` | 3.2 | Full page at 390, 768, 859, 861, 1024 and 1440 px. |
| `screens/<state>/<width>-menu-open.png` | 3.2 | Viewport shot with the mobile menu open, at every width where the toggle shows. |
| `seo.json` | 3.3 | HTTP status, `X-Robots-Tag`, title, description, robots, canonical, OG, H1, H2/H3 order, every JSON-LD block, internal links. |
| `a11y.json` | 3.4 | axe violations (WCAG 2.0–2.2 A/AA and best practice) at 390 and 1440 px: rule, impact and targets. |
| `assets.json` | 3.5 | Every script and stylesheet the page loads. The diff flags new ones. Signed out only. |
| `perf.json` | 3.5 | Lighthouse mobile: LCP, CLS, FCP, TBT, SI, page weight, request count. This is the median of `--lh-runs` runs (default 3). |
| `tokens.json` | 3.1 | Dembrandt's raw scan: colors, type styles, spacing, radii, borders, shadows, motion, breakpoints. Signed out only. |
| `design.md` | 3.1 | The same scan as a readable DESIGN.md. |
| `meta.json` | | URL, time, browser and Dembrandt versions, masks, and any write requests that were blocked. |

Signed in: pass `--storage-state state.json --state signed-in`. The screens go under `screens/signed-in/`, and the SEO and axe results go to `seo.signed-in.json` and `a11y.signed-in.json`. Lighthouse runs only signed out. `--mask '<css>'` (repeatable) paints over a region that changes on its own, such as server-side random content. `iframe` and `video` are always masked.

## What counts as a difference

- **Tokens:** any color, type, spacing, radius, border, shadow, motion or breakpoint value Dembrandt lists as changed, added or removed. Dembrandt's own 0–100 drift score isn't used: with its default threshold of 10, the About page with its background turned red scored 4 and passed. §3.1 wants every difference reviewed.
- **Screens:** any changed pixel (pixelmatch threshold 0.1), or a size change.
- **SEO:** any change to status, title, description, robots, canonical, OG, H1 or heading order; a changed schema block; or a lost internal link. Before comparing, the candidate's host is swapped for the baseline's.
  - **Staging captures:** when either side is a staging capture, the canonical link, meta robots and `X-Robots-Tag` aren't compared, because staging always sets its own canonical and `noindex` (decision 2026-12-21). The diff says so in its output. Production vs production compares all three, and there a canonical pointing at a staging host always fails. Check the canonical on production after each release.
- **Accessibility:** an axe violation (rule plus target) that the baseline didn't have. Violations that are gone are reported but don't fail.
- **Speed:** LCP over 2.5 s or CLS over 0.1 where the baseline was within budget. Also anything worse than the baseline by more than run-to-run noise: LCP more than 10% *and* 250 ms slower, CLS up by more than 0.05, or page weight up more than 2%. (CLS was +0.02 until 2026-12-23; the same unchanged production page measured 0.012 to 0.038 between runs and machines.) In CI, a page that fails is measured once more (5 runs) and only fails if that also fails. A budget breach the baseline already has is listed as a known issue rather than a difference, the same way known axe violations are.

## How the capture stays stable

The run-twice check (step 7.7) needs every capture of an unchanged page to come out the same. To get that, the capture:
- turns off animations, transitions and the caret, and sets reduced motion;
- seeds `Math.random`, so client-side "random start" rotations pick the same card on every load;
- scrolls the whole page once so lazy images load, then waits for network idle, fonts and images;
- waits 2.5 s after that scroll. With 500 ms, Chromium sometimes still painted the About menu button's gradient border as it was mid-scroll (about half the loads at 768 and 859 px). Its computed style was the same both ways;
- uses device scale factor 1 and a fixed 900 px viewport height.

## Safety and the bot check

- **Dembrandt (`tokens.mjs`)** runs its own browser, so three settings are fixed in code: the browser's own user agent (Dembrandt's default is a fake desktop Chrome on Windows, which gets the 403 challenge page), `DEMBRANDT_DISABLE_REVEAL=1` (its "reveal hidden content" step clicks menus and links: on `/about/` it navigated to `/all-posts/` and scanned that page, and clicking around a live site is a write risk), and `DEMBRANDT_NO_HEADED_FALLBACK=1`. Never use `--stealth`. The scan fails if it doesn't get HTTP 200 on the page it was given. Dembrandt is pinned to an exact version because `tokens.mjs` uses two of its internal files (`drift.js`, `formatters/markdown.js`).

- The capture loads the page as a visitor and nothing else. Any request to the page's own host that isn't GET or HEAD is blocked and listed in `meta.json`. (`--allow-writes` turns this off, which should never be needed.) Lighthouse loads the page as a plain visitor.
- **Bot check (plan §7.2):** headless Chromium with plain viewport sizes and its own user agent gets through on production and staging. A **spoofed mobile user agent** (Playwright's iPhone device preset) gets "Checking your browser..." with HTTP 403 on both. Touch and `isMobile` without a UA change are fine. So the capture never changes the user agent. Lighthouse runs with `emulatedUserAgent: false`, which keeps mobile screen size and throttling. If a capture hits the bot check anyway, it stops with an error instead of saving the challenge page.

## Staging speed check (setup 7.8)

`.github/workflows/speed.yml` runs on every push to `staging`. It waits until staging serves the pushed commit (the deploy writes `themes/lin/build.txt`), then for each page in `speed-pages.json` runs `capture.mjs --perf-only` and `diff.mjs --only perf` against `docs/theme/baselines/<slug>/`. When a page migrates, capture its production baseline first, commit it, and add the page to `speed-pages.json`.

## Astra dependency tools

For `docs/theme/audits/2026-12-23-astra-dependency.md`. Staging only, GET only; the site is never changed.
- `astra-deps.mjs <out.json> [slug…]`: for each page in `astra-pages.mjs`, at 1440 and 390 px, lists the stylesheets in print order, switches Astra's sheets off in the browser and lists which elements in `#content` change and which Astra selectors set them. "0 changed" means the page no longer needs Astra's CSS: the gate for moving Astra's base CSS into lin.
- `astra-order.mjs <out-dir> [slug…]`: the page as served vs. lin's stylesheets moved before Astra's, 10 screens each. `MOVE=lin-about` moves only that handle.
- `astra-dep-sim.php`: WordPress's own `WP_Styles::all_deps()` on lin's queue, with and without the `astra-theme-css` dependency (`WP_INCLUDES=<path> php astra-dep-sim.php`).
