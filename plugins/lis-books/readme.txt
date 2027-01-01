=== LIS Books ===
Contributors: Lucca Grillo
Tags: bookkeeping, woocommerce, accounting, payouts
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 0.6.2

Bookkeeping for a WooCommerce business, all inside wp-admin.

== Description ==

LIS Books tracks the money moving through a WooCommerce business — entirely
from wp-admin, no front end. Same self-hosted approach as LIS Directory and
LIS Events.

* WooCommerce income, read live from orders, net of refunds, for the order
  statuses you choose (default: completed + processing)
* Manual expenses
* External income (money from parts of the business outside WooCommerce)
* Lead projects — log your take-home on a project sourced from a business lead;
  the plugin books a configurable percent (default 20%) back to the business
* Payees — add any number of people, each paid either a percent of the monthly
  business net or a fixed monthly amount
* Monthly Summary screen: WooCommerce income, external income, expenses,
  business net, each payee's cut, lead-project paybacks, and what the business
  keeps
* Payouts screen: turn the computed cuts into trackable payout records and mark
  them paid
* GitHub-based one-click auto-update

== How the money math works ==

Business net (the base for payouts) = WooCommerce income (net of refunds)
+ external income − expenses.

Each payee's cut is calculated from that net (e.g. 20%). Lead-project paybacks
are deliberately EXCLUDED from the payout base — they flow back into the
business "downstream" of the payout calc, so they never loop back to inflate
anyone's percent cut ("don't get doubled up").

== Installation ==

1. Upload the plugin zip via Plugins > Add New > Upload Plugin.
2. Activate.
3. Go to Books → Payees and add yourself (percent rule, e.g. 20).
4. Go to Books → Settings to set the payback rate and which WooCommerce order
   statuses count as income.
5. (Optional, for auto-update) Add to wp-config.php:
   `define( 'LIS_BOOKS_UPDATE_TOKEN', 'github_pat_...' );`
   using a fine-grained PAT scoped to the lis-books repo with Contents: read.

== Changelog ==

See CHANGELOG.md for the authoritative, detailed project history.

= 0.6.1 =
Reports: added a Chart toggle — Monthly (per-month income vs expenses) or
Cumulative (running totals; where cumulative income overtakes expenses is the
overall break-even point).

= 0.6.0 =
Bulk expense importer (LIS Books → Import): paste a Title | Amount | Category
list, pick one date, create them all at once.

= 0.5.0 =
Expense Category is now a reusable dropdown with an inline "Add new…" option
(taxonomy-backed), plus a category filter on the Expenses list.

= 0.4.0 =
Reports screen with a break-even chart (monthly income vs. expenses), stat
tiles, and a monthly detail table.

= 0.3.0 =
Catch-up screen: pick any date range for a one-lump, read-only reconciliation
report.

= 0.2.1 =
Sidebar menu label now reads "LIS Books" instead of "Books".

= 0.2.0 =
First real build: WooCommerce income, expenses, external income, lead-project
paybacks, configurable payees, monthly summary, and payout tracking.

= 0.1.0 =
Initial scaffold (reading-list placeholder, since replaced).
