# Page sponsor checks (LIS Directory 0.85.0, LIS Events 1.28.0)

Runs the sponsor code in a throwaway local WordPress (WordPress Playground) with WooCommerce. Nothing here touches staging or production, and `run.php` refuses to run on any host but 127.0.0.1 or localhost.

From the repo root:

```bash
npx @wp-playground/cli@latest server --port=9411 --blueprint=tests/e2e/sponsors/blueprint.json --mount=$PWD/plugins/lis-directory:/wordpress/wp-content/plugins/lis-directory --mount=$PWD/plugins/lis-events:/wordpress/wp-content/plugins/lis-events --mount=$PWD/tests/e2e/sponsors:/wordpress/lis-tests
```

When it's up (the first start downloads WordPress and WooCommerce, a few minutes):

```bash
curl -s -c /tmp/lis-jar -b /tmp/lis-jar -L http://127.0.0.1:9411/lis-tests/run.php
```

It prints one line per check and ends with `ALL PASSED` or `FAILED: n`. It can be run again on the same site.

Afterwards the site is left set up for looking around: `/event-calendar/` (3 sponsors), `/jobs/`, and `/sponsor/`. Test owner: `sponsor_owner` / `sponsor-test-pass` (local test account only).

## What it covers

- Product generator: a draft with 4 variations, safe to run twice, not on sale until priced and published.
- Who can sponsor: listing must be published, a business listing, and have a business card image.
- The 3-spot cap: a 4th activation is refused, a full page's variations can't be bought, an end date or expiry frees a spot, and a hidden listing keeps its spot but stops showing.
- The slot: off for visitors until switched on (admins see a preview), house card first, one slide visible without JS, links to the listings.
- Orders: payment activates the sponsor, a sponsor-only order auto-completes, a mixed order doesn't, an order is handled once, and paying after the page filled leaves the sponsor pending with an order note.
- Add-to-cart: links that name the product or its variation are refused; only the sponsor page can add it.
- The sponsor page for an owner, for a signed-out visitor, and for a sold-out page.
- Renewals (0.87.6): a paid renewal order leaves the sponsor linked to its subscription, so a later on-hold still takes the card down. Renewal orders are marked through the `lis_directory_order_is_renewal` filter.

Not in `run.php`: the random start card is browser-side (`sponsor-slot.js`); the server output still has the house card first.

## Not covered

- **WooCommerce Subscriptions**, which is a paid plugin and can't be installed here: cancel/expire ending a sponsor, reactivation, the subscription id link, and the manual-renewal exemption from the cap. Check these on staging with a test payment method.
- A real payment through a gateway. Orders are created in code and set to processing, which is what a payment does.
