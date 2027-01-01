# E2E tests

Two kinds live here. Neither is shipped (`tests/` isn't in the deploy artifact), and neither touches staging or production.

## Money flows (Playwright), `flows/`

The suite from `docs/plans/LIN_Theme_Migration_Plan.md` §4. Playwright drives a real browser against a throwaway **WordPress Playground** with Astra, WooCommerce and this repo's `plugins/lis-directory` mounted. CI runs it on every push to `staging` and every pull request into `main` (`.github/workflows/e2e.yml`).

```bash
cd tests/e2e
npm ci
npx playwright install chromium
npx playwright test            # starts Playground itself (first start: a few minutes)
```

To iterate faster, keep a site running and point the tests at it:

```bash
npx wp-playground-cli server --port=9421 --blueprint=$PWD/support/blueprint.json \
  --mount=$PWD/../../plugins/lis-directory:/wordpress/wp-content/plugins/lis-directory \
  --mount=$PWD/../../plugins/lis-events:/wordpress/wp-content/plugins/lis-events \
  --mount=$PWD/support/mu-plugins:/wordpress/wp-content/mu-plugins \
  --mount=$PWD/../../themes/lin:/wordpress/wp-content/themes/lin
LIN_E2E_PORT=9421 npx playwright test flows/03
```

**Both headers.** By default the flows run on Astra with its header, as the site is today. `LIN_E2E_HEADER=lin npx playwright test` runs them on the `lin` child theme (mounted from `themes/lin`) with `lin_header_enabled` on, as after `migrations/2026-12-22-header-footer.php`. The global setup switches the theme through `/?lin_e2e=header&use=astra|lin` and empties saved carts, so one running server can do both runs one after the other. Run both before switching the header on anywhere.

| File | Flow |
|---|---|
| `01-get-verified-new` | Get verified signed out with a new email: account made, listing queued, alert email sent. |
| `02-get-verified-signed-in` | A verified owner sees their status; signed in there's no password step; admin's "Verify existing listing instead" verifies the existing listing, hands it to the requester and deletes the submission. |
| `03-add-listing-plans` | `?plan=featured` and `?plan=showcase` are preselected and reach checkout with that product. No payment. |
| `04-admin-queue` | Approve (published, verified, badge shows), Reject with a reason, Ask for more; one email each. |
| `05-owner-hide-show-delete` | Hide takes it off the site, Show brings it back, Delete (type DELETE) trashes it and alerts. |
| `06-paid-field-lock` | A free listing isn't offered the paid fields, and a forged post doesn't change them; a paid listing can. |
| `07-plans-table` | Three columns (Verified, Featured, Vendor Showcase) with the right buttons, as cards on a phone; `?plan=standard` lands on the table. |
| `08-site-search` | The 0.77.1 fixes: Cancel/clear/Search keep their colours on hover and focus; typing on the results page sets the tab title the server's way. The 0.88.1 fix: rows past a group's first 8 stay hidden until "Show all" (seeded by `?lin_e2e=search_many`), and Cancel closes the header search. Checked to fail with those fixes removed. |
| `09-header` | The header the plugin hooks into: the run's header is the one asked for; with the lin header, the avatar opens the account menu, the phone menu has the plugin's links signed out and in, and the header search opens at desktop and phone widths. |
| `10-lets-talk` | "Let's Talk" in the shared bands 3026 "questions" (About, Creative Studio) and 3266 "contact" (Home, Services) links to /contact/ with no `onclick`, and on the lin run the band's `block-<id>.css` loads. The bands are seeded at their live IDs from staging's markup (`support/mu-plugins/lin-e2e/block-<id>.html`). Checked to fail with the old `onclick="return false;"` put back. |
| `11-worst-case` | Worst-case content from the break-ui audit (`docs/theme/audits/2026-12-22-break-ui.md`), at 390 px: a listing with a long one-word name and a URL in its excerpt and description, a one-word-titled event this weekend, and a long one-word Local Directory search don't scroll the page sideways or spill out of their cards; the search summary says "1 business". Turns LIS Events on for itself (`?lin_e2e=events&on=1`) and off afterwards. Checked to fail with the lis-directory 0.88.2 / lis-events 1.28.1 fixes removed (all 6 tests). Also: the search results' "Jump to" chips stay inside their column at 390 (lis-directory 0.88.3; fails without it). |
| `12-focus-rings` | Keyboard focus rings (lis-events 1.28.2, lis-directory 0.88.3): Tab to the single event's Add to calendar and Share, the calendar's mini month and Add to calendar, the listings search button and view toggle, a jobs-board town chip and the Local Directory hero's Search, and each shows an outline or a new box-shadow; a mouse press on Share shows none. Seeds a calendar page, a directory home page and one job (`?lin_e2e=focus_pages`). Turns LIS Events on for itself. Checked to fail without the fix (5 of 6). Also the listings search text field's ring on focus, click included (lis-directory 0.88.4; fails without it). |
| `13-break-ui-decisions` | Lucca's break-ui decisions D1 and D2 (lis-directory 0.88.4, lis-events 1.28.3). D1: in the listings List view the category badge is an icon with the name kept for screen readers and the tooltip, at 390 (phones open in List view) and in desktop List view; Grid view keeps the name; at 390 the photo column is 108 px and the excerpt spans the text column beside it. D2: the add/edit listing name field has `maxlength` 80 and the event title 120; a longer value forced past the field is refused by the server with a clear message and nothing saved (add listing, edit listing, submit event, edit event); a listing name and an event title saved before the limits still save unchanged. Seeds an owner with an old long listing and event, and the event submit and My Events pages (`?lin_e2e=long_names`). Turns LIS Events on for itself. Checked to fail without the fixes. |
| `14-removed-pages` | Removed pages answer 301 (lis-directory 0.88.5, rule 7): runs `migrations/2026-12-23-remove-pages.php` inside the site (`?lin_e2e=remove_pages&mode=` dry, apply, rollback or rollback_apply, with a stand-in `WP_CLI`) on copies of the three staging pages (`lin-e2e/page-<id>.html`; Merchandise is empty). The dry run changes nothing (`?lin_e2e=removed_state`); after `apply` each old URL 301s to its target in one hop and the Sitemap links to /post-job-opening/; `rollback apply` puts every row back. The old path => target pairs come from the script itself. Fails without the redirect hook. `migrations/` is mounted at `wp-content/lin-migrations`. |
| `15-no-layout-shift` | Add Listing layout shift from speed run 51402769996 (lis-directory 0.88.6), at 412 px: when the parser adds the page footer, the form is already the wizard with one panel showing (listing-form-wizard.js is printed right after `</form>`), the script tag sits there once and not in the footer, and Continue still moves on. Checked to fail without the fix. |
| `16-event-actions-font-swap` | lis-events 1.28.4: the single event's action button labels are within 3% of their Source Sans 3 width before the font loads (a size-matched local fallback), and no button changes row when it swaps in. Gives the page the live site's body font rule and a late Source Sans 3 600 (`support/fonts/`, SIL Open Font License 1.1). Turns LIS Events on for itself. Checked to fail without the fix (labels 10-12% wider). |

`support/`:
- `blueprint.json`: Playground setup (Astra, WooCommerce, LIS Directory). LIS Events is mounted too (`playwright.config.mjs`) but stays inactive except during flow 11.
- `mu-plugins/lin-e2e.php`: test-only helpers, inert off localhost. Seeds pages, categories, plan products, test owners and the shared bands 3026 and 3266 (markup in `mu-plugins/lin-e2e/`); captures every email instead of sending it; exposes `/?lin_e2e=ready|seed|reset|mail|post|find|submission|header|search_many|events|worst_case|focus_pages|long_names`. Also stands in for two live-site settings the flows depend on: Astra's header search icon, and the SEO plugin's search title (`"q" - Site name`).
- `helpers.mjs`, `get-verified.mjs`, `add-listing.mjs`: shared steps.
- `fonts/SourceSans3-600.woff2`: Source Sans 3 SemiBold (Adobe, SIL Open Font License 1.1), the same file the live site serves; flow 16 only.

**Not covered here:** WooCommerce Subscriptions (paid, can't be installed in Playground; plain variable products stand in up to checkout), real payments, and anything after checkout. Test accounts and passwords exist only on the throwaway site.

**Rule (plan §4):** every bug fix adds a test that would have caught it.

## Older PHP checks, `sponsors/`, `heading-sponsor/`, `jobs-free/`, `free-listing/`

Each has a `run.php` that runs inside Playground and prints PASS/FAIL lines. See each folder's README (`sponsors/README.md` has the setup).
