# Heading sponsor checks (LIS Directory 0.86.0)

Runs the heading sponsor code in a throwaway local WordPress (WordPress Playground). Nothing here touches staging or production, and `run.php` refuses to run on any host but 127.0.0.1 or localhost.

From the repo root:

```bash
npx @wp-playground/cli@latest server --port=9412 --blueprint=tests/e2e/sponsors/blueprint.json --mount=$PWD/plugins/lis-directory:/wordpress/wp-content/plugins/lis-directory --mount=$PWD/plugins/lis-events:/wordpress/wp-content/plugins/lis-events --mount=$PWD/tests/e2e/heading-sponsor:/wordpress/lis-tests
```

Then (with a cookie jar, since Playground signs in with a redirect first):

```bash
curl -s -c /tmp/lis-jar -b /tmp/lis-jar -L http://127.0.0.1:9412/lis-tests/run.php
```

It prints one line per check and ends with `ALL PASSED` or `FAILED: n`. It can be run again on the same site. Afterwards `/local-business/?lis_category=plumbers` and `/listing-category/plumbers/` show the lockup.

## What it covers

- Open heading: nothing for visitors, a note for admins. Pending entries, the house slot and a holder with nothing to link to never show.
- The holder: "Plumbers sponsor", name, link to its listing, business card, tooltip; logo and name-only fallbacks; the name is escaped.
- Only on its own heading: not on another heading, and parent and child categories each show only their own holder.
- The `lis_directory_heading_sponsor_enabled` filter.
- All Listings `?lis_category=`: lockup under the title, absent unfiltered and on an open heading.

## Not covered

- The category archive template is only looked at in the browser, not asserted.
- Buying the Showcase itself (already covered by the Showcase flow, unchanged here).
