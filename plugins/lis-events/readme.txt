=== LIS Events ===
Contributors: Lucca Grillo
Tags: events, calendar, custom post type
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.28.11

Lean custom event calendar for Living in Sandpoint. Built to eventually replace EventON.

== Description ==

LIS Events is a purpose-built event system for livinginsandpoint.com. It provides:

* Custom post type `lis_event` for event data
* Public event submission via `[lis_submit_event]` shortcode
* Pending review workflow — submissions saved as `pending` for admin approval
* Frontend list display via `[lis_events]` shortcode, with search + category + date filtering, plus opt-in Organizer/Venue dropdowns
* Organizer and Venue archive pages (`/organizer/name/`, `/venue/name/`), auto-populated from the existing free-text fields — no manual tagging
* Dedicated single-event template (theme-overridable)
* Bulk approval of pending submissions from the admin list screen
* Submitter confirmation + approval emails
* Full month calendar view via `[lis_events_calendar]` shortcode with category filters, mini calendar, year view popup, and event sidebar
* Hierarchical event categories with per-category color picker
* Clean post meta architecture with Unix timestamps for efficient sorting/filtering

It is built to coexist with EventON during migration. Distinct CPT (`lis_event`) and
taxonomy (`lis_event_category`) names ensure no collisions.

== Shortcodes ==

`[lis_submit_event]` — public submission form.

`[lis_events limit="60" category="slug" filters="yes" organizer_filter="no" venue_filter="no"]`
— upcoming events list. `filters` defaults to `yes` (search box, category pills, date-range
pills). Set `filters="no"` for a plain teaser list. `limit` defaults to 60 with filters shown,
10 without. Set `organizer_filter="yes"` and/or `venue_filter="yes"` to add dropdown filters for
a dedicated browse/search page.

`[lis_events_calendar submit_url="/path/"]` — full calendar view. `submit_url` is optional;
auto-discovered if a page contains `[lis_submit_event]`.

`[lis_my_events submit_url="/path/"]` — logged-in user's own submitted events, with status and
a withdraw action. `submit_url` is optional; adds a "Submit a New Event" button when set. When
WooCommerce is active, this also appears automatically as a "My Events" tab on the WooCommerce
My Account page — no manual placement needed in that case.

`[lis_events_weekend limit="6" title="…" more="…"]` — This weekend strip (Fri–Sun; from today on
Sat/Sun). Don't miss events first. `exclude="<event id>"` and `hide_empty="1"` are what event
pages use for "Also happening this weekend".

`[lis_saved_events]` — the signed-in visitor's saved events: Your weekend, then Coming up
(placed on /account/saved/).

== Calendar feeds ==

`/?lis_events_feed=ics` (all), `&cat=<category slug>`, `&tags=free,family` — iCal subscribe
feeds, 30 days back to 180 ahead, cached an hour. Linked from "Subscribe in your calendar" under
the calendar filters.

== Trusted submitters (skip review) ==

Submissions from editors and admins publish straight away. Any other account can be trusted
the same way — for a venue that posts its own events, say — by setting the user meta
`lis_events_trusted_submitter` to `1`:

* WP-CLI: `wp user meta update <user id or login> lis_events_trusted_submitter 1`
* or any user-meta editor plugin; set it to `0` (or delete it) to send them back to review.

Trusted submissions still have to meet the required publish fields (start time or Time TBD,
venue, category); one without a category waits in Pending. Code can widen or narrow the rule
with the `lis_events_auto_publish` filter ( `$allowed, $user_id` ). There is deliberately no
wp-admin toggle yet.

== Category rules ==

One category per event, by what you do there:
* Classes & Workshops: anything you sign up to make or learn (Paint & Sip, wreath making, dance classes).
* Food & Drink: tastings and wine/beer dinners.
* Wine, beer and age limits are tags, not categories: tick "21+" under Good to know.

== Changelog ==

= 1.26.1 — 2026-11-23 =
* Calendar filter colours are square again (still flat, same colour as the event bars).

= 1.26.0 — 2026-11-23 =
* Calendar filter colours look like the event bars; Subscribe is one picker + two buttons instead of 17 rows.

= 1.25.1 — 2026-11-23 =
* Event meta description: events with a list of dates no longer repeat the time.

= 1.25.0 — 2026-11-23 =
* Ended events leave the SEOPress sitemap and get SEOPress noindex; full Event schema from the plugin; automatic meta descriptions on event pages.

= 1.24.1 — 2026-11-22 =
* Weekly email admin: preview and test show the next send's weekend; hour menu fixed.

= 1.24.0 — 2026-11-22 =
* Weekly "This weekend in Sandpoint" email: sign-up form, account toggle, Thursday send (off until turned on under Events → Weekly email).

= 1.23.0 — 2026-11-22 =
* Homepage weekend strip shows three events on phones.

= 1.22.0 — 2026-11-22 =
* Tapping Save while signed out opens a sign-in sheet; the event is saved once you're signed in.

= 1.21.2 — 2026-11-22 =
* Event titles in the calendar list are easier to tap on phones.

= 1.21.1 — 2026-11-22 =
* Desktop gets the phone fixes that apply there too: calendar cards put the venue on its own line above the description, Add to calendar labels are 12px, and the submit form uses the new Starts / Ends time picker (still one page on desktop, steps on phones).

= 1.21.0 — 2026-11-22 =
* The calendar page now lists the next month of events as ItemList schema for search engines.
* Subscribe links say which calendar and app they subscribe to, for screen readers.
* Small text raised to 12–13px: Morning/Afternoon headings, Ongoing labels, repeat lines, tag chips, weekend strip times (phones and desktop).

= 1.20.0 — 2026-11-22 =
* Calendar on phones: the controls are now one sideways row of chips (search, Today, This weekend, Next 7 days, tags, Filters), picked from mockup 09 "Chip row". The search box opens under the row from the search button. The Filters sheet now holds only categories and Subscribe.

= 1.19.0 — 2026-11-22 =
* Calendar on phones: a sticky search box and one Filters button. Quick dates, tags, categories and Subscribe open in a bottom sheet, and the page banner is slimmer with no breadcrumbs, so the first event sits about 470px down instead of about 760px.
* Submit an event on phones: 4 short steps with a progress bar (3 when signed in), and a new time picker (Set times / All day / Not announced, Starts + an Ends list, "Runs more than one day") instead of the hours and minutes boxes.

= 1.18.1 — 2026-11-22 =
* The taller Add to calendar button now applies to the collapsed list cards too (1.18.0 only caught the expanded ones).

= 1.18.0 — 2026-11-22 =
* Calendar list cards on phones: venue on its own line above the description, and a taller Add to calendar button.

= 1.17.5 — 2026-11-22 =
* This weekend title drifts the full distance again on phones, even past the screen edge (the 1.17.4 cap is undone).

= 1.17.4 — 2026-11-21 =
* Calendar list view: Morning / Afternoon / Evening now go by Sandpoint time, so an 11 AM event no longer shows under Afternoon for visitors in other time zones.
* This weekend title: the scroll drift stops at the screen edge, so "This" no longer slides off the left side on phones.

= 1.17.3 — 2026-11-21 =
* This weekend strip: each day's events show in time order (Don't miss picks still first), so 1 PM no longer sits under 3 PM.

= 1.17.2 — 2026-11-21 =
* This weekend strip: each day's events slide in from the right, one after another. "See the whole calendar" is now a quiet centred link under the days.

= 1.17.1 — 2026-11-21 =
* This weekend strip: more space under the day columns before the next section.

= 1.17.0 — 2026-11-21 =
* This weekend strip, redesigned: a big two-line title that drifts apart as you scroll, one column per day with a date tile. The first day is open with a short description under each event; the other days stay readable as compact lists and open with a click. "See the whole calendar" replaces the count link. Events that started earlier say "Thru Dec 24" instead of "Ongoing".

= 1.16.1 — 2026-11-21 =
* Fix: the weekend day bar lit up the next day too early when a day had only one event.

= 1.16.0 — 2026-11-21 =
* This weekend strip: on phones, a sticky Today / Sat / Sun bar that shows the day you're on and jumps to a day. The days now rise in one after another as you scroll to them.

= 1.15.8 — 2026-11-16 =
* Calendar list: expanded cards get one row of pill buttons (View event, Add to calendar, Save, Website); Add to calendar no longer floats at the right of an open card; icon spacing restored.

= 1.15.7 — 2026-11-16 =
* Phones (under 768px) open the calendar on Upcoming; larger screens keep Month. A visitor's own pick still wins.

= 1.15.6 — 2026-11-16 =
* Fix: hidden "+N more" popups made the Month grid scroll sideways on phones.

= 1.15.5 — 2026-11-16 =
* The calendar opens on the Month grid. Upcoming is one tap away (or ?view=list); a visitor's own pick is still remembered.

= 1.15.4 — 2026-11-16 =
* Weekend strip: no images; every card is the same compact size (time, title, venue). The day's headliner is marked by a solid category-colour top bar (plus "Don't miss" when flagged). Days fill to 3 events when the day has them, repeating a multi-day event from an earlier day only as a last resort.

= 1.15.3 — 2026-11-16 =
* Fix: a late show (e.g. 9 PM–midnight) appeared on the next day of the weekend strip as "Ongoing". Events that started the day before now count on a day only if they run past 5 AM.
* Weekend headliner: photo on top (16:9) with title, time and venue below; without a photo, a compact card with a category-colour top strip.

= 1.15.2 — 2026-11-16 =
* Weekend strip: each day's top block is that event's own card (whole block clickable, no repeat below it, no "Living in Sandpoint" footer): the photo with title, time and venue over it, or a green block. Without a Don't miss pick the headliner is one with a photo, then not live music, then the earliest.
* Brief card note line spans the card.

= 1.15.1 — 2026-11-16 =
* [lis_latest_brief] takes note, note_link and note_url: a line at the top of the card (with a link) in place of the plain green panel.

= 1.15.0 — 2026-11-16 =
* Homepage weekend strip is split into Fri / Sat / Sun columns (up to 3 each): Don't miss picks first, then a mix of categories with at most one live-music act a day, then by time; the first event each day shows its photo or branded image. Event pages keep the 3-card row.
* New [lis_latest_brief]: card with the newest Sandpoint Brief (short title, date, image, first highlights) that updates itself when a Brief is published.

= 1.14.1 — 2026-11-16 =
* Fix: series labels showed dates a day early ("Nov 9 – Nov 30" for Nov 10 – Dec 1) and multi-date times 8 hours off. Every-day series now say "Daily".

= 1.14.0 — 2026-11-16 =
* Category pages built for search ("Live Music events in Sandpoint", upcoming titles in the description, calendar + feed links); embeddable "Upcoming at" widget for venues (?lis_events_embed=<listing id>); "Hosting something here?" link on listings with the venue filled in; branded share images for events without a photo; shorter calendar page hero; keyboard access to month-grid days and events.

= 1.13.0 — 2026-11-16 =
* iCal subscribe feeds (all / per category / per tag); venue picker on the submit form; required publish fields (start time or Time TBD, venue, category); submission status link in the confirmation email; past-event note + noindex after 30 days; "Source:" lines moved to a private field.

= 1.12.0 — 2026-11-16 =
* Save events (☆ Save on event pages and calendar rows) and [lis_saved_events] — Your weekend + Coming up.

= 1.11.2 — 2026-11-16 =
* Upcoming at <business>: duplicate posts list once.

= 1.11.1 — 2026-11-16 =
* Don't miss (featured) events; "Also happening this weekend" on event pages; "Updated" date; "Upcoming at <business>" on directory listings (LIS Directory 0.57.0+).

= 1.11.0 — 2026-11-16 =
* Calendar opens on Upcoming (Month second); tags (Free, Family friendly, 21+, Live music, Outdoors) with filter chips; Price field; separate Tickets button; List view grouped by day and part of day, weekly repeats on one row.

= 1.10.0 — 2026-11-16 =
* GA4: event expands, Add to calendar, Directions, Share, Learn more, quick chips and category filters are sent to the site's GA4 tag.
* New [lis_events_weekend] shortcode: a "This weekend in Sandpoint" strip of up to 6 events linking to the calendar's This weekend view.
* Sharing the calendar's This weekend link now previews as "This weekend in Sandpoint · <dates>" with the weekend's events and a photo.
* Calendar search box: filters events as you type and keeps the search in the link (?q=).
* Category filters have an "only" shortcut, and an empty list says why (search or filters) with a one-click reset.
* Site search shows event dates and leaves out events that are over.

= 1.9.2 — 2026-11-16 =
* The email-confirmed message shows once, closes itself after a few seconds (or with its × button), and no longer sticks in the address bar.
* Changing your email address asks you to confirm the new one before you can submit events again.

= 1.9.1 — 2026-11-16 =
* List view: card descriptions are clamped to two lines, and on phones Add to calendar sits below the text instead of beside it (cards were ~3x taller since 1.9.0).
* The toolbar button between the month arrows is now "This month", so only the quick chip says "Today".
* Event venues link to their LIS Directory listing on a loose match ("Barrel 33 Sandpoint" finds "Barrel 33"), and the Location box has a "Directory listing" field to pick one or turn the link off.
* Jetpack's "Similar posts" block no longer appears on event pages (it showed past events and repeats).

= 1.9.0 — 2026-11-16 =
* Security: events from accounts without editor rights now wait in Pending review instead of publishing instantly. Trusted submitters can be allowed with user meta lis_events_trusted_submitter = 1. The lis_events_auto_publish_logged_in filter is replaced by lis_events_auto_publish.
* Security: new accounts must confirm their email before submitting events; the WP User Manager welcome email no longer contains the password.
* List view starts at today in the current month (the 1st in other months), never shows days from neighbouring months, and lists multi-day events already running as "Ongoing". "Show earlier events this month" reveals the rest. Today scrolls to today's first event.
* Month view: multi-day events use one row per week, so single-day events aren't hidden behind "+N more".
* "Source: …" lines are hidden from event text on the site (stored text unchanged).
* "Add to calendar" is labeled and offers Google Calendar or Apple / Outlook (.ics).
* Event pages: Directions link, Share button, and the venue links to its directory listing when one has the same name.
* "← All events" goes to the calendar page; /events/ redirects there (301).
* Quick chips above the calendar: Today, This weekend, Next 7 days. The chip and category filters are kept in the URL for sharing.
* Signed-in submitters don't re-type their name and email; My Events' empty state has a Submit an event button.

= 1.8.1 — 2026-10-02 =
* List view no longer shows the Upcoming Events list underneath it, so events don't appear twice on phones (audit B24 follow-up). Month view is unchanged.

= 1.8.0 — 2026-10-01 =
* Events stored as 00:00–23:59 (no listed time) show "Time TBD" instead of "12:00 am – 11:59 pm" on the single event page, calendar, list view and upcoming list (audit B11).
* The calendar's Upcoming Events list is now server-rendered, so it's in the page HTML without JavaScript (audit E1/B12).
* New Month / List toggle on the calendar; phones (768px and narrower) open in List view (audit B24).
* Submit an Event: organizer fields now note they're shown publicly (B22); proposed-category help text reworded (X2).

= 1.7.0 — 2026-09-26 =
* Themeable CSS: every color, font, radius and shadow now reads a --lis-ev-* CSS variable that falls back to the site's design tokens. Sites restyle by setting variables on :root — no !important. See THEMING.md.
* Category colors render through --lis-ev-cat-color (data unchanged), with optional site-wide strength/mix knobs.
* Defaults now match the brand: 12px cards/shell, 4px event bars, Canvas day cells, Gabarito titles, Pine "today" and filter checkboxes, subtle card hover lift (respects reduced motion). frontend.css drops the old orange.

= 1.6.1 — 2026-09-22 =
* Fix: plain-text emails (admin "new event submitted", submitter confirmation, approval, and the admin "event updated" notice) showed the literal text "&amp;" in event titles with an "&" in them. get_the_title() HTML-encodes for display; these are plain-text emails, not HTML, so the encoded form leaked through. Titles are now decoded before going into any of the four email bodies.

= 1.6.0 — 2026-09-21 =
* Events submitted by logged-in users now publish immediately instead of waiting in Pending. Anonymous submissions are unchanged and still need admin approval. Emails match: the submitter gets an "Your event is live" email, and the admin gets a "published automatically" notice with an edit link. Return false from the `lis_events_auto_publish_logged_in` filter to switch it off.

= 1.5.1 — 2026-09-21 =
* Fix: literal "&amp;" showing in the My Events edit form (title, description, venue, organizer) and in the My Events list/heading. WordPress stores these encoded; they're now decoded before display, so saving an edit no longer double-encodes them either.

= 1.5.0 — 2026-08-23 =
* Fix: the category color picker no longer defaults to (or silently saves) the old orange. Add/Edit Category now use a text field enhanced with WordPress's own wp-color-picker instead of a native color input, so the field can be genuinely empty. Blank = no override, uses the auto-assigned palette color; saving blank now deletes the lis_event_color term meta instead of stamping an empty or default value.
* The Edit screen no longer pre-fills the resolved/fallback color into the field — that pre-fill was the root cause of the original bug, since saving the form unchanged wrote the fallback back as a permanent explicit override.

= 1.4.1 — 2026-08-23 =
* Fix: the calendar sidebar's truncated event descriptions showed the literal text "&hellip;" instead of an ellipsis. wp_trim_words() emits an HTML entity by default; calendar.js's escapeHtml() (correctly) treats the JSON payload as plain text and double-escapes it. Now passes a real "…" character so it survives escaping intact.

= 1.4.0 — 2026-08-21 =
* Category swatch palette rebranded: the 8-color auto-rotation (lis_events_get_color_palette()) replaced the old Flat UI colors, including the pre-rebrand orange, with the current brand palette (Indigo, Olive, Rust, Teal, Ochre, Slate blue, Moss, Plum). No migration needed.
* Not fixed here: the Add Category color picker still defaults to and saves #e67e22 unconditionally if left untouched, so new categories don't actually fall through to the palette. Pre-existing, separate issue.

= 1.3.1 — 2026-08-21 =
* Fix: accent fallbacks were still the pre-rebrand orange; now Clay (#a94f2c / #8c3e20 / #f6e8df / #e8cdbc). Zero e67e22 occurrences remain.

= 1.3.0 — 2026-08-21 =
* Calendar CSS custom properties renamed from --lis-* to --lisev-* to avoid colliding with the site's own design-token names, each now pointing at the matching design token with a fallback so the calendar still renders correctly standalone.
* font-family on the calendar is now `inherit` instead of a hardcoded font stack.
* CSS only. The category filter swatch colors (up to 18, from the auto-palette) are unchanged — that's a data/design decision, not addressed here.

= 1.2.0 — 2026-08-14 =
* "My Events" now has an Edit button, not just Withdraw — opens the same submission form pre-filled with the event's current data.
* Editing a live (published) event keeps it live; the admin gets an email to spot-check the change rather than the event silently going back to pending.
* Recurring/multi-day events are Withdraw-only — the frontend form can't represent weekly patterns or per-day schedules, so editing one of those still requires wp-admin.

= 1.1.0 — 2026-08-14 =
* New [lis_my_events] shortcode: a logged-in user sees their submitted events (title, date, status) with a withdraw action (moves to Trash, admin-restorable).
* Automatic "My Events" tab on the WooCommerce My Account page when WooCommerce is active — no page to find or shortcode to paste in. The shortcode still works standalone anywhere it's placed by hand.
* Submitting while logged in now auto-links the event to that account (post_author), which is what makes it appear under "My Events" going forward. Anonymous submission still works unchanged.
* Events submitted anonymously — including everything submitted before this version — still show up by matching the submitter's email against the logged-in account's email, no data migration required.
* Known limitation: withdraw only, no frontend edit yet. The WooCommerce integration hasn't been verified live.

= 1.0.0 — 2026-07-22 =
* First stable release. No code changes from 0.15.0 — this is the milestone that marks the plugin feature-complete for livinginsandpoint.com and declares the post-meta schema, the [lis_events] / [lis_events_calendar] / [lis_submit_event] shortcodes, and the /organizer/, /venue/, /event-category/ archive URLs stable. Breaking changes from here follow semver (a 2.0.0 would be the next time any of those change incompatibly).
* Everything built across the 0.x line is included: public submission with admin approval, the month calendar with filters + mini-calendar + year view + expandable event detail, the filterable list view, recurring events (weekly patterns with exclusions and "repeat indefinitely"), multi-day events with per-day hours, Organizer/Venue taxonomies with archive pages, proposed categories, assign-to-user, submitter/approval emails, GitHub one-click auto-updates, and the REST privacy hardening.
* Not a cutover: EventON is not removed by installing this — that migration lives in a separate standalone plugin. "Stable" here means the interfaces above are committed to, not that EventON is decommissioned.

= 0.15.0 — 2026-07-22 =
* New "Multi-day event" timing mode, replacing v0.14.1's free-text Daily Hours field entirely. In Event Details, "Timing" is now a 3-way choice: Duration / Explicit end date-time / Multi-day event. Multi-day event opens a per-day editor: add each day the event runs (or use "Fill a date range" to add a whole span at once), with one shared start/end time by default and a "Same hours every day" checkbox to uncheck when they differ — assign each day's hours individually right there.
* Each day becomes its own real occurrence with its own accurate start/end time — the calendar grid shows two separate single-day chips for a two-day event instead of one continuous bar implying the event runs through the night. The Upcoming Events list shows every day of a multi-day event, not just the first (a genuinely repeating weekly series still collapses to its next occurrence only — that dedup logic is now type-aware).
* Built on the existing recurrence engine (the "Specific dates" option, which this replaces): date_list entries can now carry their own per-date start_time/end_time. Pre-v0.15.0 saved events (plain date strings, no per-date times) keep working unchanged, falling back to the event's own start time and duration as before.
* The separate Recurrence meta box now offers None / Weekly pattern only — Specific dates is superseded by the friendlier, more discoverable Multi-day option above, and the box hides itself via JS when Multi-day is selected, since the two write to the same underlying field.
* Single-event page, event cards, and Organizer/Venue archive pages show an accurate per-day summary (e.g. "Aug 8: 9:00 am–5:00 pm · Aug 9: 9:00 am–4:00 pm") instead of a single misleading time.

= 0.14.1 — 2026-07-22 =
* New optional "Daily Hours" field for events whose hours differ by day — a two-day fair open 9am-5pm Saturday and 9am-4pm Sunday, say. Start/End date+time still set the overall span (calendar bar, sort order, .ics DTSTART/DTEND); this replaces the single computed time wherever it's shown once set.
* Available on both the admin Event Details box and the public submission form. Blank by default; leave it blank for a normal single-day or same-hours event and nothing changes.
* Shows on the single-event page's "When" fact, on event cards in [lis_events] and the Organizer/Venue archive pages, and in the calendar's expanded Upcoming Events detail view.
* Also prepended to the description field of both "+ Add to calendar" .ics exports, so the note survives into whatever calendar app the visitor imports it into.

= 0.14.0 — 2026-07-22 =
* New Organizer and Venue taxonomies (lis_event_organizer, lis_event_venue), each with its own archive page listing every upcoming event under it — "everything Panida Theater is running" instead of scanning the whole calendar.
* Both taxonomies are auto-derived from the existing free-text Organizer Name / Venue Name fields. Nobody tags a post manually — the term is resolved (or created) from whatever was typed, using the same encoding/case-tolerant name matching v0.12.8 built for categories, so "Panida Theater" and "panida theater" land on the same term.
* Organizer and venue names on event cards and the single-event page are now links to their archive page.
* [lis_events] gains two opt-in dropdown filters: organizer_filter="yes" and venue_filter="yes". Off by default so an ordinary teaser list is unaffected; turn both on for a dedicated browse/search page.
* One-time migration on the first admin page load after updating: existing events get their Organizer/Venue terms backfilled from their current free-text values, and rewrite rules are flushed so /organizer/... and /venue/... don't 404 (new taxonomy rewrite rules need a flush, and plugin updates don't re-run the activation hook that normally does this).
* The category-name matching helpers from v0.12.8 (lis_events_normalize_category_name / lis_events_find_category_by_name) are generalised to lis_events_normalize_term_name / lis_events_find_term_by_name( $name, $taxonomy ) and moved to includes/meta.php, so Organizer/Venue reuse the same hardened logic rather than a copy of it.

= 0.13.5 — 2026-07-22 =
* Month navigation is now ← Today → instead of ← → Today, so "Today" sits between the arrows it belongs with.
* Markup order only. The handlers bind to data attributes, not position, so nothing changed behaviourally.

= 0.13.4 — 2026-07-22 =
* The calendar's Filters sidebar is much shorter. With ~18 top-level categories it ran well past the bottom of the calendar and pushed the mini calendar far down the page.
* Most of that height came from the theme's own checkbox styling, not the plugin's — Astra renders them as ~22px squares with their own margins. The checkbox box is now pinned at 15px with a rule scoped through .lis-calendar-app so it outranks the theme regardless of stylesheet load order.
* Row spacing, swatch size and label size tightened as well. Rows went from roughly 59px to 21px, so the filter column plus the mini calendar now fit inside the calendar's own height.
* Removed a duplicate checkbox rule that the new one superseded.

= 0.13.3 — 2026-07-22 =
* The [lis_events] list view now has an "Other" filter pill too, matching the calendar sidebar. Uncategorized events are filed under it instead of only being reachable via "All".
* Previously an event with no category carried an empty data-cats attribute, so every category pill excluded it and no pill could isolate it — it appeared under "All" and nowhere else.
* The pill is last in the row, grey and italic, so it doesn't read as a term in the taxonomy.

= 0.13.2 — 2026-07-22 =
* "Other" is now a toggle in the calendar's Filters sidebar, covering events with no category. It appears last, with a grey swatch and italic label, separated from the real categories so it doesn't read as one of them.
* Previously uncategorized events were hard-coded as always visible, so there was no way to hide them — and since the submission form defaults to "Other", that is a lot of events. There was also no way to show only them.
* Select all / deselect all now includes "Other", so unticking everything really does empty the calendar.

= 0.13.1 — 2026-07-22 =
* Fix: clicking a row in the Upcoming Events list hoisted it to the top of the list instead of just expanding it. Expansion and hoisting were driven by the same piece of state, so opening an event necessarily reordered the list out from under the cursor. They are now separate: clicking in the CALENDAR hoists (and expands, since it takes you to a list that may be off-screen); clicking a row in the LIST only expands, in place, with no reorder and no scroll.
* Fix: event ids were compared with strict equality between an integer (from PHP) and a string (from a data attribute), which is always false. Ordinary events therefore never showed as expanded in the list, and never received the selected highlight in the calendar grid — only recurring occurrences, whose ids are genuinely strings, ever worked. All id comparisons now go through one string-safe helper.
* Clicking a day, navigating months, jumping to Today, or clearing a selection all reset the expanded row too, so no stale detail view is left open.

= 0.13.0 — 2026-07-22 =
* Event titles in the Upcoming Events list are now links to the event's own page. Clicking the title navigates; clicking anywhere else on the row expands it in place.
* Expanded rows show a proper detail view: time (with a full range, or a date span for multi-day and all-day events), venue with address, and colour-coded category chips — then the description and actions.
* Clicking a day in the calendar still hoists that day's events to the top of the list, unchanged.
* The add-to-calendar button now sits level with the title in an expanded row instead of floating in the vertical middle of a tall card.
* Detail-row icons carry the same theme-proof sizing as the add-to-calendar icon, so a stylesheet reset can't collapse them.

= 0.12.8 — 2026-07-22 =
* Fix: approving a proposed category could create a duplicate instead of reusing an existing one. The check used get_term_by( 'name', ... ), which compares against the stored name — and WordPress stores term names HTML-encoded. A submitter proposing "Arts & Culture" would not match an existing "Arts &amp; Culture", so approving made a second, near-identical category.
* Category matching now compares names after decoding entities, collapsing whitespace and folding case — so "arts  &  culture" matches an existing "Arts & Culture", and "live music" matches "Live Music".
* Applies both to the "already exists" warning shown in the Proposed Category box and to the approval itself.
* Fix: the [lis_events] search index used a single-pass entity decode while the rest of the plugin uses the shared double-pass helper, so double-encoded titles could leave a stray entity in searchable text.

= 0.12.7 — 2026-07-22 =
* Fix: the auto-updater was initialised on admin_init, but the update-checker library registers its own callbacks on plugins_loaded, init and admin_init. Two of those hooks had already fired by then and the third was mid-flight, so the periodic update check and the "Check for updates" link on the Plugins screen were never wired up. The updater now initialises during plugin load, ahead of every hook it needs.
* Removed the is_admin() guard: WP-Cron runs on front-end requests, so the scheduled check only registers if the updater loads there too. Construction is only hook registration; the actual network call remains throttled.
* This is the version that makes one-click updating actually work. Install it manually one last time.

= 0.12.6 — 2026-07-21 =
* Changed the "Add to calendar" icon from the corner-badge variant to a calendar outline with a large plus centred in the body. Side by side at actual size, the badge version packed extra strokes into the corner where the outline already sits; the centred plus does the same job with fewer marks and reads cleaner at 18px.
* No functional change — the icon geometry is the only difference. The specificity hardening from 0.12.5 that keeps theme CSS from blanking the icon is unchanged.

= 0.12.5 — 2026-07-21 =
* New "Add to calendar" icon on Upcoming Events rows: a calendar with a plus badge breaking the bottom-right corner. The plus now sits outside the outline instead of between grid lines, so it stays legible at 18px.
* Fix: the icon was rendering as an empty box on the live site. The markup was correct in isolation, so a theme or plugin stylesheet was overriding SVG presentation. Hardened with a scoped, high-specificity rule.
* !important alone was not sufficient — against a theme rule that is also !important at equal specificity, source order decides, and theme CSS can load after ours. The selector is now scoped through .lis-calendar-app so it wins on specificity regardless of load order. Verified against simulated fill/stroke and width/height overrides.
* Selecting an event now scrolls the Upcoming Events section into view. Previously, clicking an event bar in the grid — or a row far down the list — hoisted it to the top of a list that was off-screen, so the click appeared to do nothing.
* Scrolling applies to all five selection paths: event bars, "+N more", rows inside the "+N more" popup, day cells, and rows in the list. Clearing a selection deliberately does not scroll.
* Respects prefers-reduced-motion (instant jump instead of smooth scroll).

= 0.12.4 — 2026-07-21 =
* Fix: the auto-updater pointed at the wrong repository owner. The GitHub account's canonical name is luccagrillo1, not luccagrillo1-canvas, so update checks would have depended on a GitHub redirect rather than hitting the repo directly. Now points at the canonical URL.
* The repo URL can be overridden by defining LIS_EVENTS_GITHUB_REPO in wp-config.php before the plugin loads, if it ever moves again.

= 0.12.3 — 2026-07-21 =
* Fix: category names containing an ampersand rendered as literal "&amp;" ("Arts &amp; Culture") in the calendar filters, list filter pills, submission form dropdowns, single-event badges, and admin category select. WordPress stores the name pre-encoded, and escaping it again on output double-escaped it.
* Added a shared lis_events_decode_entities() helper and applied it everywhere a term name is displayed. Replaces the one-off decode closure that previously covered only titles/venues/descriptions.
* Fix: multi-day event bars broke into a visible step at today's column. The "today" pill is 22px tall while a plain day number is ~18px, so the today cell pushed its event rows ~4px lower than its neighbours. All day numbers now occupy the same fixed height.
* Fix: the Upcoming Events date badge was sized to its own text, so "TOMORROW" and "WEDNESDAY" made those rows wider than "TODAY" or "FRIDAY" — leaving a ragged left edge down the list. The badge is now a fixed 104px wide, so every row's title starts at the same point.

= 0.12.2 — 2026-07-21 =
* GitHub auto-update support. The plugin can now show "Update available" in wp-admin straight from its private GitHub repo — one click to update, like any wordpress.org plugin. No more Upload -> Replace after the first install.
* Backed by the bundled plugin-update-checker library (YahnisElsts, MIT), in lib/.
* Private-repo authentication reads a token from a wp-config.php constant (LIS_EVENTS_UPDATE_TOKEN). The token is never stored in the plugin or committed to the repo. Without it, the updater simply doesn't run and nothing else changes.
* First install of this version is still manual (Upload -> Replace); automatic updates begin from the next tagged release onward.

= 0.12.1 — 2026-07-21 =
* Privacy fix: submitter name, submitter email, admin notes, and proposed category are no longer exposed through the REST API. They were readable at /wp-json/wp/v2/lis_event/<id> on any published event, despite the admin UI labelling them "not shown publicly."
* Root cause: every meta key was registered with `show_in_rest => true`. The `auth_callback` on those registrations only gates writes — WordPress does not consult it when reading meta over REST.
* Schema entries now support a `private` flag, which sets `show_in_rest => false` for that key.
* Organizer name/email/phone remain public by design — they're displayed on the single-event page.
* No functional change: these fields are still fully available server-side and in wp-admin. The plugin's own calendar endpoint never served them.

= 0.12.0 — 2026-07-21 =
* Reverted 0.11.1 — submitter name and email are required again on the public form.
* Submitters can propose a new category. A "Nothing fits? Propose a new category" checkbox on the submission form reveals a free-text field.
* A proposal creates no term. It's stored on the event as a suggestion, so the public form can never add to the site's taxonomy.
* New "Proposed Category" meta box appears on the event editor only when a proposal is pending: Decide later / Approve (create & assign) / Reject (discard).
* Approving under a chosen parent keeps the calendar filter bar short. If a term with that name already exists, the existing one is assigned instead of creating a duplicate.
* Approving appends the category rather than replacing whatever the event was already filed under. Rejecting only discards the suggestion; the event is untouched.
* Events with a pending proposal are flagged "New category proposed" in the admin list, and the admin notification email calls the proposal out.
* Approving requires the `manage_categories` capability, separate from being able to edit the event.
* New "Assign to user" dropdown in the Submitter box sets the event's author — for events emailed in that an admin enters on someone's behalf.
* Submitter name and email are now editable in wp-admin (previously read-only), and are auto-filled from the assigned user's profile when left blank — so the approval email reaches the right person.

= 0.11.1 — 2026-07-21 =
* Submitter name and email on the public submission form are now optional. Previously both were required, blocking submission without contact details.
* Removed both the browser-level `required` attribute and the server-side validation, so the form can't be blocked from either side.
* Admin notification email now reads "Anonymous — no contact details given" (or name-only / email-only) instead of an empty "Submitter:  <>" line.
* Confirmation and approval emails already skipped sending on a missing address, so an anonymous submission simply gets no email — no errors, no bounces.
* Note: an anonymous submission can't be followed up on, and its submitter gets no confirmation or go-live notice. The help text now says so.

= 0.11.0 — 2026-07-21 =
* Weekly recurrence patterns can now repeat indefinitely. New "Repeat indefinitely — no end date" checkbox beside Range end in the Recurrence meta box; ticking it disables the end-date field.
* Intended for ongoing events with no planned last date (weekly support groups, standing meetings). The series keeps appearing however far ahead anyone navigates.
* Exclusion dates work exactly the same on an indefinite series.
* Admin list badge shows "↻ Weekly ∞" for indefinite series so they're identifiable at a glance.
* Single-event pages describe an indefinite series as "ongoing from <start date>" instead of showing a date range.
* Unchecking the box restores the previously saved end date rather than losing it.
* Fix: a weekly pattern with a blank end date previously produced zero occurrences silently. A blank end date is now only valid when "repeat indefinitely" is ticked.

= 0.10.0 — 2026-06-16 =
* `[lis_events]` gains a client-side filter bar: search (title/venue/excerpt), top-level category pills, and All Upcoming / This Week / This Month date pills. Filters narrow together, instantly, with no reload.
* New `filters="no"` attribute hides the bar for teaser lists.
* Default pool raised 10 -> 60 when filters are shown; `filters="no"` keeps 10. An explicit `limit` still wins.
* Category pills fold child terms into their top-level parent, matching the calendar's filters.
* Date-range boundaries computed server-side in Pacific time, not from the browser clock.
* Known limitation: filtering only covers the server-rendered pool (60 by default). Events beyond that are never sent to the browser and cannot be found by search.

= 0.9.0 — 2026-06-16 =
* Custom single-event template — events no longer fall through to the theme's default post layout. Shows category badges, featured image, and a sticky facts panel (date/time, venue + map link, organizer contact) beside the description.
* Recurring events display a human-readable recurrence summary on their single-event page.
* "+ Add to calendar" on the single-event page, producing the same .ics as the calendar view.
* Themes can override with `single-lis_event.php` in the theme root; it takes precedence.
* Admin bulk approve: "Publish (approve)" bulk action on the events list screen, with a summary notice of published/skipped counts.
* Submitter confirmation email on submission, and an approval email when the event goes live.
* Approval email fires on `transition_post_status`, so individual and bulk publishing behave identically. Guarded by `_lis_approval_email_sent` so re-saving never re-notifies.

= 0.8.0 — 2026-06-12 =
* Multi-day event bars align precisely with the grid (fixed asymmetric margin bug from v0.6.0).
* "+N more" shows a hover/focus preview popup of hidden events; click a row to jump to that event.
* Upcoming Events rows redesigned: "+ Add to calendar" is now an icon on the right; venue + description excerpt now shown inline.

= 0.7.3 — 2026-06-12 =
* Fix: today indicator pill no longer stretches full-width on the main calendar — was a flex align-items:stretch issue, now sized to content for 1- and 2-digit days.
* Fix: double-encoded HTML entities (&amp;#038; -> &#038;, &amp;hellip; -> &hellip;) now fully decode to & and … — decode runs twice.

= 0.7.2 — 2026-06-12 =
* Fix: hoisted-event clear button changed from × to − (minus sign).

= 0.7.1 — 2026-06-12 =
* Fix: removed kindergarten gold star emoji from hoisted event label in Upcoming Events.

= 0.7.0 — 2026-06-12 =
* Recurring events: weekly pattern (weekdays + date range + exclusions) and explicit date list.
* New "Recurrence" admin meta box on event editor.
* Each occurrence inherits master event timing and renders as a single-day virtual event.
* Upcoming list deduplicates to one entry per series (shows next occurrence only).
* Admin list shows recurrence badge for recurring events.
* DST-safe expansion via PHP DateTime in America/Los_Angeles.
* Admin-only: public submission form unchanged (single-occurrence).

= 0.6.0 — 2026-06-12 =
* Submission form + admin meta box: default to start time + duration. Optional checkbox switches to explicit end date/time.
* Front-end submission: two-step parent → child category picker. "Other" is the default parent.
* Multi-day events render as continuous bars across days (Apple-style), with week-boundary handling.
* Multi-day events sort to top of each day cell for consistent visual slot.

= 0.5.0 — 2026-06-11 =
* Bottom list: now "Upcoming Events" — next 31 days from today, not current month.
* Bottom list: single column, slimmer profile.
* Click event/day → hoists to top with X clear button, instead of filtering.
* Parent-category filter consolidation — filter UI shows top-level only; children fold into parent for matching.
* New "Select all" filter checkbox with indeterminate state.
* Mini calendar = one button (clicking anywhere opens year view; per-day clicks removed).
* Today indicator pill for two-digit days.
* Trailing-row fix: no half-empty 6th row when month fits in 5.
* HTML entity decoding (`&#038;`, `&hellip;` etc).
* Removed "View year ↗" hint inside mini calendar.

= 0.4.0 — 2026-06-11 =
* New LIS Events → Changelog admin page showing plugin version history.
* Year-view modal header restructured — arrows tight to year label, no longer crowd the close X.
* Reduced text sizes across calendar (month label, day numbers, event bars) for a denser layout.
* Shorter day cells (120px → 100px min) so the calendar feels less sparse.

= 0.3.0 — 2026-06-11 =
* Layout refactor: filters + calendar in a 2-column layout, event list moved to a full-width grid below — gives the calendar significantly more horizontal space.
* New year-view popup: click the mini calendar to open a modal showing all 12 months of the current year. Click any month to jump there. Year navigation supported.
* Year-view months show event dots (same dot indicator as the bottom-left mini cal).
* Event bars in the main grid no longer show time — title only — improves readability at narrow widths.
* Bulk year fetch when opening year view (one REST call covers the full year).
* Author updated to Lucca Grillo.

= 0.2.0 — 2026-05-26 =
* New `[lis_events_calendar]` shortcode: month calendar + event sidebar + filters + mini calendar.
* New REST endpoint `/wp-json/lis-events/v1/range` for date-range event queries.
* Per-category color picker on the Event Categories admin screen (term meta `lis_event_color`).
* Color swatch column on the category list table.
* Multi-day events render on each spanned day.
* Client-side .ics download for "Add to Calendar".
* Adjacent months prefetched in the background for snappy navigation.

= 0.1.0 — 2026-05-26 =
* Initial MVP starter.
* Custom post type `lis_event` with full meta schema.
* Hierarchical taxonomy `lis_event_category`.
* Admin meta boxes.
* Submission shortcode with nonce, honeypot, validation.
* List shortcode with category + limit attributes.
* Unix timestamp auto-calculation on save.
* Email notification to admin on new submission.
* Pacific timezone (America/Los_Angeles).

== Post-1.0 notes ==

* 1.0.0 released 2026-07-22 — schema and shortcode/URL interfaces are now stable; changes
  follow semver from here.
* EventON removal is a separate step, handled by a standalone migration plugin, not by
  installing LIS Events. Confirm that plugin's status before decommissioning EventON.
* Day/week calendar views were cut, not deferred — the month view plus the upcoming list
  covers this site's use case.
* Live-verification note: the auto-updater and the core submission/approval/calendar flows
  were confirmed on the live site. The two newest feature sets — Organizer/Venue archives
  (0.14.0) and multi-day per-day-hours events (0.15.0) — are lint- and harness-verified but
  had not yet been exercised in production at the time of this release.
