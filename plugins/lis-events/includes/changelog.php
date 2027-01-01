<?php
/**
 * Plugin Changelog admin page.
 *
 * Adds LIS Events → Changelog submenu showing version history with
 * version number, date, type badge, and bullet list of changes.
 *
 * Source of truth: lis_events_get_changelog() returns a hardcoded array.
 * Update this array on every release (newest first).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Changelog data. Newest version first.
 * Update on every release.
 */
function lis_events_get_changelog() {
	return [
		[
			'version' => '1.26.1',
			'date'    => '2026-11-23',
			'type'    => 'Fix',
			'changes' => [
				'Calendar filter colours are square again, flat, in the same colour as the event bars.',
			],
		],
		[
			'version' => '1.26.0',
			'date'    => '2026-11-23',
			'type'    => 'Improvement',
			'changes' => [
				'Calendar filter colours are small flat bars that match the event bars in the grid (no more glossy squares).',
				'"Subscribe in your calendar" is a single "Which events" picker with Apple / Outlook and Google buttons, instead of a long list of every category.',
			],
		],
		[
			'version' => '1.25.1',
			'date'    => '2026-11-23',
			'type'    => 'Fix',
			'changes' => [
				'Event descriptions for events with a list of dates no longer add the time twice ("…4:00 pm, 10 am at…").',
			],
		],
		[
			'version' => '1.25.0',
			'date'    => '2026-11-23',
			'type'    => 'Feature',
			'changes' => [
				'Events that ended over 30 days ago now drop out of the sitemap at /sitemaps.xml, and SEOPress marks them noindex (before, WordPress said noindex and SEOPress said index). Synced daily and on save; a noindex you set by hand in SEOPress is never undone.',
				'Event pages print their own Event schema: next date for a series, venue address (or the linked venue listing\'s), photo or share card as the image, organizer, and an offer when there is a price, ticket link or Free tag.',
				'Event pages without a SEOPress description get one: date, time and venue, then the first lines of the event text.',
			],
		],
		[
			'version' => '1.24.1',
			'date'    => '2026-11-22',
			'type'    => 'Fix',
			'changes' => [
				'Events → Weekly email: the preview and "Send me a test" now show the weekend the next email will cover (e.g. on a Sunday, next weekend), and the hour menu shows the right hours.',
			],
		],
		[
			'version' => '1.24.0',
			'date'    => '2026-11-22',
			'type'    => 'Feature',
			'changes' => [
				'Weekly "This weekend in Sandpoint" email. People sign up with the [lis_weekend_email] form (signed out: a confirm link; signed in: one click) or the Account → Settings checkbox.',
				'Events → Weekly email: turn sending on, pick the day and hour (Thursday 7 AM by default), see subscriber counts, preview this week\'s email and send yourself a test. Sending is off until you turn it on.',
				'Every email has an unsubscribe link and one-click unsubscribe headers. Unconfirmed sign-ups are dropped after a week.',
			],
		],
		[
			'version' => '1.23.0',
			'date'    => '2026-11-22',
			'type'    => 'Improvement',
			'changes' => [
				'On phones the homepage weekend strip shows three events from the whole weekend instead of up to nine.',
			],
		],
		[
			'version' => '1.22.0',
			'date'    => '2026-11-22',
			'type'    => 'Feature',
			'changes' => [
				'Tapping Save while signed out opens a small sign-in sheet. After signing in, the event is saved automatically.',
			],
		],
		[
			'version' => '1.21.2',
			'date'    => '2026-11-22',
			'type'    => 'Fix',
			'changes' => [
				'Event titles in the calendar list are easier to tap on phones.',
			],
		],
		[
			'version' => '1.21.1',
			'date'    => '2026-11-22',
			'type'    => 'Improvement',
			'changes' => [
				'Desktop: venue on its own line in calendar cards, and the Starts / Ends time picker on the submit form.',
			],
		],
		[
			'version' => '1.21.0',
			'date'    => '2026-11-22',
			'type'    => 'Improvement',
			'changes' => [
				'Calendar page: ItemList schema for the next month of events.',
				'Subscribe links labelled for screen readers.',
				'Small calendar and weekend-strip text raised to 12-13px.',
			],
		],
		[
			'version' => '1.20.0',
			'date'    => '2026-11-22',
			'type'    => 'Improvement',
			'changes' => [
				'Calendar on phones: one sideways row of chips (search, quick dates, tags, Filters). Search opens under the row; the sheet holds categories and Subscribe.',
			],
		],
		[
			'version' => '1.19.0',
			'date'    => '2026-11-22',
			'type'    => 'Feature',
			'changes' => [
				'Calendar on phones: sticky search + one Filters button; everything else in a bottom sheet. Slimmer banner, no breadcrumbs.',
				'Submit an event on phones: short steps with a progress bar and a Starts / Ends time picker.',
			],
		],
		[
			'version' => '1.18.1',
			'date'    => '2026-11-22',
			'type'    => 'Fix',
			'changes' => [
				'Taller Add to calendar button on collapsed list cards too.',
			],
		],
		[
			'version' => '1.18.0',
			'date'    => '2026-11-22',
			'type'    => 'Feature',
			'changes' => [
				'Calendar list cards on phones: venue on its own line above the description; taller Add to calendar button.',
			],
		],
		[
			'version' => '1.17.5',
			'date'    => '2026-11-22',
			'type'    => 'Change',
			'changes' => [
				'This weekend title drifts the full distance again on phones (1.17.4 cap undone).',
			],
		],
		[
			'version' => '1.17.4',
			'date'    => '2026-11-21',
			'type'    => 'Fix',
			'changes' => [
				'Calendar list view: Morning / Afternoon / Evening go by Sandpoint time (an 11 AM event showed under Afternoon for visitors in other time zones).',
				'This weekend title: the scroll drift stops at the screen edge, so "This" no longer slides off on phones.',
			],
		],
		[
			'version' => '1.17.3',
			'date'    => '2026-11-21',
			'type'    => 'Fix',
			'changes' => [
				'This weekend strip: each day\'s events show in time order (Don\'t miss picks still first).',
			],
		],
		[
			'version' => '1.17.2',
			'date'    => '2026-11-21',
			'type'    => 'Improvement',
			'changes' => [
				'This weekend strip: each day\'s events slide in from the right, one after another.',
				'"See the whole calendar" is now a quiet centred link under the days.',
			],
		],
		[
			'version' => '1.17.1',
			'date'    => '2026-11-21',
			'type'    => 'Fix',
			'changes' => [
				'This weekend strip: more space under the day columns before the next section.',
			],
		],
		[
			'version' => '1.17.0',
			'date'    => '2026-11-21',
			'type'    => 'Feature',
			'changes' => [
				'This weekend strip redesigned: big two-line title that drifts apart as you scroll, one column per day with a date tile, the first day open with descriptions and the others as compact lists.',
				'"See the whole calendar" link replaces "See everything this weekend (15)" on the homepage strip.',
				'Events that started earlier say "Thru Dec 24" or "Until 9 PM" instead of "Ongoing".',
			],
		],
		[
			'version' => '1.16.1',
			'date'    => '2026-11-21',
			'type'    => 'Fix',
			'changes' => [
				'Weekend day bar: no longer highlights the next day too early when a day has only one event.',
			],
		],
		[
			'version' => '1.16.0',
			'date'    => '2026-11-21',
			'type'    => 'Feature',
			'changes' => [
				'This weekend strip, phones: sticky Today / Sat / Sun bar that highlights the day you are on and jumps to a day.',
				'This weekend strip: the heading, then each day in order, rise in as they reach the screen (off with reduced motion).',
			],
		],
		[
			'version' => '1.15.8',
			'date'    => '2026-11-16',
			'type'    => 'Fix',
			'changes' => [
				'Calendar list, expanded card: View event, Add to calendar, Save and Website are one row of same-height pill buttons; Add to calendar no longer floats at the right of an open card.',
				'Restored the expanded card styles lost in 1.9.0 (icon spacing, details, buttons).',
			],
		],
		[
			'version' => '1.15.7',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'Phones open the event calendar on Upcoming; larger screens on Month.',
			],
		],
		[
			'version' => '1.15.6',
			'date'    => '2026-11-16',
			'type'    => 'Fix',
			'changes' => [
				'Month view no longer scrolls sideways on phones.',
			],
		],
		[
			'version' => '1.15.5',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'Event calendar opens on the Month view by default.',
			],
		],
		[
			'version' => '1.15.4',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'Weekend strip: no images, same-size compact cards, headliner marked by a category-colour top bar.',
				'Each day fills to 3 events when it has them.',
			],
		],
		[
			'version' => '1.15.3',
			'date'    => '2026-11-16',
			'type'    => 'Fix',
			'changes' => [
				'Late shows ending at midnight no longer appear on the next day as Ongoing.',
				'Weekend headliner: photo on top with details below; compact card when there is no photo.',
			],
		],
		[
			'version' => '1.15.2',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'Weekend strip: each day opens with one big headliner card (photo with details over it), no repeat.',
				'Headliner prefers events with a photo, then not live music.',
				'Brief card note line spans the card.',
			],
		],
		[
			'version' => '1.15.1',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'Brief card can show a note line with a link (e.g. the Facebook group) instead of the green panel.',
			],
		],
		[
			'version' => '1.15.0',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'Homepage weekend strip shows Fri / Sat / Sun columns with a mix of categories and a photo on each day\'s first event.',
				'New [lis_latest_brief] card shows the newest Sandpoint Brief and updates itself.',
			],
		],
		[
			'version' => '1.14.1',
			'date'    => '2026-11-16',
			'type'    => 'Fix',
			'changes' => [
				'Series labels showed the range a day early; multi-date times were 8 hours off.',
				'Series that run every day say "Daily".',
				'readme: category rules (classes vs food & drink, 21+ as a tag).',
			],
		],
		[
			'version' => '1.14.0',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'Category pages: "<Category> events in Sandpoint" heading and SEO title, upcoming titles in the meta description, calendar and feed links.',
				'Embeddable "Upcoming at <venue>" widget (/?lis_events_embed=<listing id>); listing owners see the iframe code.',
				'"Hosting something at <venue>?" link on every listing, opening the submit form with the venue filled in.',
				'Branded 1200×630 share images for events without a featured image (GD + bundled Inter Bold, OFL).',
				'Shorter page hero on the calendar page.',
				'Accessibility: month-grid days, event bars and "+N more" rows work from the keyboard; readable mini-calendar weekday letters.',
			],
		],
		[
			'version' => '1.13.0',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'iCal subscribe feeds (all, per category, per tag) with Subscribe links on the calendar.',
				'Submit form: venue picker from directory listings; venue and start time required; "Time not announced yet".',
				'Required publish fields in wp-admin (time or TBD, venue, category): editor check, Pending fallback, bulk Publish skips incomplete.',
				'Submission status link in the confirmation email (works for guests).',
				'Past events: ended note, noindex + out of sitemap after 30 days.',
				'"Source:" lines moved to a private Source field (on save; Move Sources tool for existing events).',
			],
		],
		[
			'version' => '1.12.0',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [ 'Save events (☆ Save on event pages and calendar rows) and [lis_saved_events]: Your weekend + Coming up, with Remove.' ],
		],
		[
			'version' => '1.11.2',
			'date'    => '2026-11-16',
			'type'    => 'Fix',
			'changes' => [ 'Upcoming at <business>: duplicate posts (same title and start) list once.' ],
		],
		[
			'version' => '1.11.1',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				"Don't miss (featured) events: Tags box checkbox, bulk actions, first in the weekend strip, 'Don't miss this week' on the calendar.",
				'Also happening this weekend on event pages; Updated date on edited events.',
				'Upcoming at <business> on LIS Directory listing pages (includes/venue-events.php).',
			],
		],
		[
			'version' => '1.11.0',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'Calendar opens on Upcoming (List) on every device; Month is the second tab; ?view=month; a manual pick is remembered.',
				'Tags (includes/attributes.php): Free, Family friendly, 21+, Live music, Outdoors — Tags box, bulk Add tag, submit-form ticks, implied by category/price, calendar chips (?tags=).',
				'Price field (Cost on the event page and list rows) and a separate Tickets link/button.',
				'List view: day headings, Morning/Afternoon/Evening on busy days, weekly repeats collapsed to one row.',
			],
		],
		[
			'version' => '1.10.0',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'GA4 events (assets/js/analytics.js): event_expand, add_to_calendar, get_directions, share, learn_more_click, calendar_chip, calendar_filter; window.lisTrack helper.',
				'[lis_events_weekend] (includes/weekend.php): This weekend in Sandpoint strip, same weekend rule as the calendar chip.',
				'?when=weekend share preview: SEOPress title/description/og:url/og:image describe the weekend.',
				'Calendar keyword search (?q=), category "only" shortcut, explanatory empty states.',
				'Site search (includes/search.php): past events excluded, event dates shown on results.',
			],
		],
		[
			'version' => '1.9.2',
			'date'    => '2026-11-16',
			'type'    => 'Fix',
			'changes' => [
				'Email-confirmed toast: one-time token instead of ?lis_email_confirmed=1, close button, auto-dismiss after 5 s, parameter stripped with replaceState (shared account-security.php 1.2.0).',
				'Changing your own email sets it unconfirmed and sends a confirmation to the new address (staff and admin edits skipped).',
			],
		],
		[
			'version' => '1.9.1',
			'date'    => '2026-11-16',
			'type'    => 'Fix',
			'changes' => [
				'List view cards: venue + description clamped to two lines; at <=600px Add to calendar moves under the text (cards were ~3x taller on phones since 1.9.0).',
				'Toolbar "Today" (jumps to the current month) renamed "This month"; the quick chip keeps "Today".',
				'Venue -> listing link: loose match (case/punctuation/accents normalized; longest listing title contained in the venue name) plus a per-event "Directory listing" override in the Location box (_lis_venue_listing_id: 0 auto, -1 none, or a listing ID).',
				'Jetpack Related Posts turned off on single events via jetpack_relatedposts_filter_enabled_for_request (it showed past and duplicate events).',
			],
		],
		[
			'version' => '1.9.0',
			'date'    => '2026-11-16',
			'type'    => 'Feature',
			'changes' => [
				'Security: submissions from anyone without edit_others_posts now go to Pending (was: any logged-in account published instantly). Trusted submitters: user meta lis_events_trusted_submitter = 1. New lis_events_auto_publish filter replaces lis_events_auto_publish_logged_in. Success notice says it is under review; My Events shows "Pending".',
				'Security: includes/account-security.php (shared with LIS Directory): WP User Manager welcome email no longer contains the password, and new accounts must confirm their email before submitting events.',
				'List view starts at today (current month) or the 1st (other months), drops padding days, shows running multi-day events once as "Ongoing", and has "Show earlier events this month". Today scrolls the list to today\'s first event.',
				'Month view: one multi-day row per week; single-day events get the other slots.',
				'"Source: …" lines hidden on the front end (content, excerpts, calendar, .ics, cards). Stored text unchanged.',
				'Add to calendar: labeled button with Google Calendar and Apple / Outlook (.ics) choices, in the calendar list and on event pages.',
				'Event pages: Directions (Google Maps), Share (native share or copy link), venue links to a same-named LIS Directory listing.',
				'"All events" points to /services/event-calendar/ and the /events/ archive 301s there.',
				'Quick-range chips (Today / This weekend / Next 7 days); chip and category filters kept in the URL (?when=, ?cats=).',
				'Submit form uses the signed-in account\'s name and email; My Events empty state has a Submit an event button.',
			],
		],
		[
			'version' => '1.8.1',
			'date'    => '2026-10-02',
			'type'    => 'Fix',
			'changes' => [
				'B24 follow-up: the Upcoming Events list is hidden while the calendar is in List view, so the next few weeks of events no longer appear twice (mostly on phones, which open in List). Month view still shows it; the server-rendered list stays in the page HTML.',
			],
		],
		[
			'version' => '1.8.0',
			'date'    => '2026-10-01',
			'type'    => 'Feature',
			'changes' => [
				'B11: events with no listed time (stored as 00:00–23:59 Pacific, All Day off) show "Time TBD" on the single event page, calendar popups, list view and Upcoming list.',
				'E1/B12: the calendar page\'s Upcoming Events list is server-rendered in PHP, so event titles and links are in the HTML without JavaScript. The script still redraws it on load.',
				'B24: Month / List toggle on the calendar. Screens 768px and narrower open in List view; the toggle switches either way and a manual choice sticks for the visit.',
				'B22: Submit an Event now says organizer name, email and phone are shown publicly. X2: proposed-category help text reworded.',
			],
		],
		[
			'version' => '1.7.0',
			'date'    => '2026-09-26',
			'type'    => 'Refactor',
			'changes' => [
				'Calendar and frontend styles are now fully themeable: every color, font, radius and shadow reads a --lis-ev-* CSS variable that falls back to the site design tokens. Restyle by setting variables on :root, no !important needed. Reference: THEMING.md in the plugin folder.',
				'Category colors are rendered through a --lis-ev-cat-color variable (category data unchanged), with optional site-wide strength/mix knobs.',
				'Defaults now match the site brand with no overrides: 12px cards and shell, 4px event bars, Canvas day cells, Gabarito titles, Pine "today" marker and filter checkboxes, subtle card hover lift (off for reduced-motion users). Removed the leftover pre-rebrand orange from forms, buttons, links and filter pills.',
			],
		],
		[
			'version' => '1.6.1',
			'date'    => '2026-09-22',
			'type'    => 'Fix',
			'changes' => [
				'Fixed literal "&amp;" text in plain-text emails: admin "new event submitted", submitter confirmation, submitter approval, and admin "event updated" notice. get_the_title() HTML-encodes for display context; these are plain-text email bodies, so the encoded form was leaking through unescaped-in-reverse. Titles now decoded first in all four notification functions.',
			],
		],
		[
			'version' => '1.6.0',
			'date'    => '2026-09-21',
			'type'    => 'Feature',
			'changes' => [
				'Events submitted by logged-in users now publish immediately instead of waiting in Pending. Anonymous submissions are unchanged and still need admin approval.',
				'Submitter gets an "Your event is live" email; admin gets a "published automatically" notice with an edit link. Submitter sees a "live on the calendar" message instead of "submitted for review".',
				'Return false from the lis_events_auto_publish_logged_in filter to put logged-in submissions back in the pending queue.',
			],
		],
		[
			'version' => '1.5.1',
			'date'    => '2026-09-21',
			'type'    => 'Fix',
			'changes' => [
				'Fixed literal "&amp;" text in the My Events edit form (title, description, venue, address, organizer) and in the My Events list and edit heading. Stored values are now decoded before display; previously saving an edit could also have double-encoded them.',
			],
		],
		[
			'version' => '1.5.0',
			'date'    => '2026-08-23',
			'type'    => 'Fix',
			'changes' => [
				'Category color picker no longer defaults to (or silently saves) #e67e22. Add/Edit Category now use a wp-color-picker-enhanced text field instead of a native color input, since a native color input coerces empty to #000000 and can never represent "no override."',
				'Blank field = no override, uses the auto-assigned palette color. Saving blank now calls delete_term_meta() instead of writing an empty or default value.',
				'The Edit screen no longer pre-fills the resolved/fallback color — that pre-fill was the actual root cause: saving the form unchanged silently wrote the fallback back as a permanent explicit override, which is how most of the 17 categories cleared in 1.4.0 got colored in the first place.',
			],
		],
		[
			'version' => '1.4.1',
			'date'    => '2026-08-23',
			'type'    => 'Fix',
			'changes' => [
				'Fixed the calendar sidebar showing the literal text "&hellip;" instead of an ellipsis on truncated event descriptions. wp_trim_words() (includes/calendar.php) now passes a real "…" character instead of relying on its HTML-entity default, which calendar.js\'s escapeHtml() was double-escaping.',
			],
		],
		[
			'version' => '1.4.0',
			'date'    => '2026-08-21',
			'type'    => 'Feature',
			'changes' => [
				'Category swatch palette rebranded. The 8-color auto-rotation in lis_events_get_color_palette() (includes/term-meta.php) — used by any category with no explicit color set — replaced the old Flat UI colors (including the pre-rebrand orange, #e67e22) with the current brand palette: Indigo, Olive, Rust, Teal, Ochre, Slate blue, Moss, Plum.',
				'No migration needed — the palette is read live on every render, never cached, so any category still on its auto-assigned color picks up the new one automatically.',
				'Not fixed here: the Add Category color picker still defaults to #e67e22 and saves it unconditionally on submit if untouched, so new categories still get orange stamped explicitly rather than truly falling through to the palette. Pre-existing, separate from this change.',
			],
		],
		[
			'version' => '1.3.1',
			'date'    => '2026-08-21',
			'type'    => 'Fix',
			'changes' => [
				'Accent fallbacks were still the pre-rebrand orange; now Clay. --lisev-accent/-dark/-soft/-mid\'s var() fallback literals are now #a94f2c / #8c3e20 / #f6e8df / #e8cdbc, matching the site\'s actual Clay/terracotta brand instead of the plugin\'s old hardcoded orange. Zero e67e22 occurrences remain.',
			],
		],
		[
			'version' => '1.3.0',
			'date'    => '2026-08-21',
			'type'    => 'Fix',
			'changes' => [
				'Calendar CSS custom properties renamed from --lis-* to --lisev-* to avoid colliding with the site\'s own design-token names (--lis-bg, --lis-text, etc. were exactly the kind of name a token system would add next).',
				'Each renamed token now points at the matching site design token with the original color as a fallback (e.g. --lisev-accent: var(--lis-clay-600, #e67e22)), so the calendar picks up the theme automatically but still renders correctly if the token snippet isn\'t active — wp-admin, block editor preview, or a future site with no tokens at all.',
				'font-family on the calendar is now inherit instead of a hardcoded font stack, so it follows the active theme.',
				'Not changed: the up-to-18-color category filter swatches (from includes/term-meta.php\'s auto palette) — that\'s a data/design decision, not a CSS one, and is flagged for a separate call rather than decided here.',
				'CSS only — no PHP, template, or JS changes.',
			],
		],
		[
			'version' => '1.2.0',
			'date'    => '2026-08-14',
			'type'    => 'Feature',
			'changes' => [
				'"My Events" now has an Edit button, not just Withdraw. Opens the same submission form, pre-filled with the event\'s current data — change what\'s needed and Save Changes.',
				'A live (published) event stays live after an edit rather than being silently sent back to pending; the admin gets an email to spot-check the change instead.',
				'Recurring and multi-day events are Withdraw-only — the frontend form can\'t represent weekly patterns or per-day schedules, so those rows don\'t get an Edit button. Fixing one of those still goes through wp-admin.',
				'Ownership is re-verified server-side on save, same as withdraw.',
				'Refactored: submission field parsing/writing extracted into shared functions so create and edit use exactly the same field list and sanitization.',
			],
		],
		[
			'version' => '1.1.0',
			'date'    => '2026-08-14',
			'type'    => 'Feature',
			'changes' => [
				'New [lis_my_events] shortcode: a logged-in user sees a table of their submitted events (title, date, status) and can withdraw one (moves it to Trash, admin-restorable). Logged-out visitors see a login prompt.',
				'When WooCommerce is active, a "My Events" tab appears automatically on the WooCommerce My Account page — no page to find or shortcode to paste in. [lis_my_events] still works standalone if placed by hand; both share the same renderer.',
				'Submitting an event while logged in now sets post_author automatically, which is what links it to that account going forward. Anonymous submission is unaffected.',
				'Events submitted anonymously (including everything before this version) still show up under "My Events" by matching _lis_submitter_email against the logged-in account\'s email — no data migration needed. Re-verified server-side before allowing a withdraw, not just used for the listing.',
				'Added a version-bump rewrite-rules flush, since the new WooCommerce endpoint needs one and a plugin update never fires the activation hook.',
				'Known limitation: withdraw only, no frontend edit. The WooCommerce tab has not been verified against the live site.',
			],
		],
		[
			'version' => '1.0.0',
			'date'    => '2026-07-22',
			'type'    => 'Feature',
			'changes' => [
				'First stable release. No code changes from 0.15.0 — this marks the plugin feature-complete for livinginsandpoint.com and declares the post-meta schema, the shortcodes ([lis_events], [lis_events_calendar], [lis_submit_event]), and the archive URLs (/organizer/, /venue/, /event-category/) stable. Changes follow semver from here.',
				'Everything from the 0.x line is included: public submission with admin approval, the month calendar (filters, mini-calendar, year view, expandable detail), the filterable list view, recurring events (weekly patterns with exclusions and repeat-indefinitely), multi-day events with per-day hours, Organizer/Venue taxonomies with archive pages, proposed categories, assign-to-user, submitter/approval emails, GitHub one-click auto-updates, and REST privacy hardening.',
				'Not a cutover: installing this does not remove EventON — that migration lives in a separate standalone plugin. "Stable" means the interfaces above are committed to, not that EventON is decommissioned.',
				'Live-verification status at release: the auto-updater and core submission/approval/calendar flows were confirmed in production; Organizer/Venue archives (0.14.0) and multi-day per-day-hours events (0.15.0) were lint- and harness-verified but not yet exercised live.',
			],
		],
		[
			'version' => '0.15.0',
			'date'    => '2026-07-22',
			'type'    => 'Feature',
			'changes' => [
				'New "Multi-day event" timing mode, replacing v0.14.1\'s free-text Daily Hours field entirely. In Event Details, "Timing" is now a 3-way choice: Duration / Explicit end date-time / Multi-day event.',
				'Multi-day event opens a per-day editor: add each day the event runs (or use "Fill a date range" to add a whole span at once), with one shared start/end time by default and a "Same hours every day" checkbox to uncheck the moment they differ — assign each day\'s hours individually right there, which is exactly the flow that was missing.',
				'Each day becomes its own real occurrence with its own accurate time. The calendar grid shows separate single-day chips for a multi-day event rather than one continuous bar implying it runs through the night, and the Upcoming Events list shows every day, not just the first.',
				'A genuinely repeating weekly series still collapses to its next occurrence only in the Upcoming list — that dedup logic is now type-aware, so it no longer also (wrongly) collapses a multi-day event down to just its first day.',
				'Built on the existing recurrence engine rather than a new parallel system: this is the "Specific dates" option, extended so each date can carry its own start_time/end_time. Pre-v0.15.0 saved events (plain date strings, no per-date times) keep working unchanged.',
				'The separate Recurrence meta box now offers None / Weekly pattern only. Specific dates is superseded by the friendlier Multi-day option in Event Details, and the box hides itself via JS when Multi-day is selected, since both would otherwise write to the same underlying field.',
				'Single-event page, event cards, and Organizer/Venue archive pages show an accurate per-day summary (e.g. "Aug 8: 9:00 am–5:00 pm · Aug 9: 9:00 am–4:00 pm") instead of a single time that only ever described the first day.',
			],
		],
		[
			'version' => '0.14.1',
			'date'    => '2026-07-22',
			'type'    => 'Feature',
			'changes' => [
				'New optional "Daily Hours" field for events whose hours differ by day — a two-day fair open 9am-5pm Saturday and 9am-4pm Sunday, say. Start/End date and time still set the overall span (the calendar bar, sort order, and .ics DTSTART/DTEND); this field replaces the single computed time shown wherever it appears, once set.',
				'Available on both the admin Event Details box and the public submission form. Blank by default — a normal single-day or same-hours event needs no change and looks exactly as it did before.',
				'Shows on the single-event page\'s "When" fact, on event cards in [lis_events] and the Organizer/Venue archive pages, and in the calendar\'s expanded Upcoming Events detail view.',
				'Also prepended to the description field of both "+ Add to calendar" .ics exports, so the note survives into whatever calendar app the visitor imports it into rather than only showing the bounding date range.',
			],
		],
		[
			'version' => '0.14.0',
			'date'    => '2026-07-22',
			'type'    => 'Feature',
			'changes' => [
				'New Organizer and Venue taxonomies (lis_event_organizer, lis_event_venue), each with an archive page listing every upcoming event under it — "everything Panida Theater is running" instead of scanning the whole calendar for it.',
				'Both taxonomies are auto-derived from the existing free-text Organizer Name / Venue Name fields. Nobody tags a post manually — the term is resolved (or created) from whatever was typed, reusing the same encoding/case-tolerant name matching v0.12.8 built for categories, so "Panida Theater" and "panida theater" resolve to the same term instead of fragmenting.',
				'Organizer and venue names on event cards and the single-event page are now links to their archive page.',
				'[lis_events] gains two opt-in dropdown filters: organizer_filter="yes" and venue_filter="yes". Off by default so an ordinary teaser list is unaffected; turn both on for a dedicated browse/search page.',
				'One-time migration runs on the first admin page load after updating: existing events get their Organizer/Venue terms backfilled from their current free-text values, and rewrite rules are flushed so the new /organizer/... and /venue/... archive URLs do not 404. New taxonomy rewrite rules need a flush, and a plugin update does not re-run the activation hook that normally handles that.',
				'The v0.12.8 category-matching helpers were generalised — lis_events_normalize_category_name() / lis_events_find_category_by_name() became lis_events_normalize_term_name() / lis_events_find_term_by_name( $name, $taxonomy ) and moved to includes/meta.php — so Organizer/Venue reuse the same hardened logic instead of a duplicate.',
			],
		],
		[
			'version' => '0.13.5',
			'date'    => '2026-07-22',
			'type'    => 'Refactor',
			'changes' => [
				'Month navigation is now ← Today → rather than ← → Today, so "Today" sits between the two arrows it belongs with instead of trailing after them.',
				'Markup order only. The click handlers bind to data attributes rather than position, so nothing changed behaviourally — verified by clicking through prev, next and Today after the reorder.',
			],
		],
		[
			'version' => '0.13.4',
			'date'    => '2026-07-22',
			'type'    => 'Fix',
			'changes' => [
				'The calendar\'s Filters sidebar is much shorter. With around 18 top-level categories it ran well past the bottom of the calendar and pushed the mini calendar far down the page.',
				'Most of that height was not the plugin\'s doing — the theme styles checkboxes as roughly 22px squares with their own margins, which is what set the row height. The checkbox is now pinned at 15px through a rule scoped via .lis-calendar-app, so it outranks the theme regardless of stylesheet load order.',
				'Row padding, list gap, swatch size and label size were tightened too. Rows dropped from about 59px to 21px, so the whole filter column plus the mini calendar now sit inside the calendar\'s own height instead of overhanging it.',
				'Removed a duplicate checkbox rule that the new one superseded, so there is one place that governs the control\'s size.',
			],
		],
		[
			'version' => '0.13.3',
			'date'    => '2026-07-22',
			'type'    => 'Feature',
			'changes' => [
				'The [lis_events] list view now has an "Other" filter pill as well, matching the calendar sidebar. Uncategorized events are filed under it rather than only being reachable through "All".',
				'Previously an event with no category rendered an empty data-cats attribute, so every category pill excluded it and no pill could isolate it — it showed under "All" and nowhere else.',
				'The pill sits last in the row, grey and italic, so it reads as the catch-all it is rather than as another term in the taxonomy.',
				'Both views now behave identically: "Other" means "has no category", in the calendar sidebar and the list alike.',
			],
		],
		[
			'version' => '0.13.2',
			'date'    => '2026-07-22',
			'type'    => 'Feature',
			'changes' => [
				'"Other" is now a toggle in the calendar\'s Filters sidebar, covering every event with no category assigned.',
				'Uncategorized events were previously hard-coded as always visible, so there was no way to hide them — and no way to show only them. Since the submission form defaults to "Other", that is a meaningful share of the calendar.',
				'It renders last, with a grey swatch and an italic label above a divider, so it doesn\'t read as another term in the taxonomy. It isn\'t one — it\'s the absence of one.',
				'Select all / deselect all now includes it, so unticking everything genuinely empties the calendar instead of leaving the uncategorized events behind.',
				'Always shown rather than only when uncategorized events exist: a filter row that appeared and vanished as you paged between months would be more disorienting than one that occasionally matches nothing.',
			],
		],
		[
			'version' => '0.13.1',
			'date'    => '2026-07-22',
			'type'    => 'Fix',
			'changes' => [
				'Clicking a row in the Upcoming Events list hoisted it to the top instead of just opening it. Expansion and hoisting were driven by the same piece of state, so opening an event necessarily reordered the list out from under the cursor — the click felt like the page jumped.',
				'The two are now separate concerns. Clicking in the CALENDAR hoists the event to the top and opens it, because it takes you to a list that may be off-screen. Clicking a row in the LIST only opens it, exactly where it sits, with no reorder and no scroll.',
				'Fix: event ids were compared with strict equality between an integer (from PHP) and a string (read back from a data attribute), which is always false. Ordinary events therefore never rendered as expanded in the list, and never got the selected highlight in the calendar grid — only recurring occurrences, whose ids are genuinely strings, ever matched. All id comparisons now run through one string-safe helper.',
				'That second bug had been present since the grid highlight was introduced; it was only caught by driving the real script in a test harness rather than reading the code.',
				'Clicking a day, navigating months, jumping to Today, or clearing a selection now also reset the expanded row, so no stale detail view is left hanging open.',
			],
		],
		[
			'version' => '0.13.0',
			'date'    => '2026-07-22',
			'type'    => 'Feature',
			'changes' => [
				'Event titles in the Upcoming Events list are now links to the event\'s own page. Clicking the title navigates there; clicking anywhere else on the row expands it in place. Two different intentions that used to collide on one click target now have their own.',
				'Expanded rows show a proper detail view rather than just a description: time on its own line, venue with address beneath it, and colour-coded category chips — then the description and action buttons.',
				'Time reads correctly for every shape of event — a full start–end range for a normal evening, "All day" on its own, and a dated span like "All day · Jul 24 – Jul 26" for a multi-day festival, which previously read as a single evening.',
				'Clicking a day in the calendar still hoists that day\'s events to the top of the list. That behaviour is unchanged.',
				'The add-to-calendar button now sits level with the title in an expanded row. Vertically centred, it floated in the middle of a tall card with nothing around it.',
				'Detail-row icons carry the same theme-proof sizing rules as the add-to-calendar icon, so the stylesheet reset that blanked that one can\'t collapse these either.',
			],
		],
		[
			'version' => '0.12.8',
			'date'    => '2026-07-22',
			'type'    => 'Fix',
			'changes' => [
				'Approving a proposed category could silently create a duplicate instead of reusing the category that already existed. The check used get_term_by( \'name\', ... ), which compares against the stored name — and WordPress stores term names HTML-encoded. A submitter proposing "Arts & Culture" would not match an existing "Arts &amp; Culture", so approving produced a second, near-identical category.',
				'Category matching now compares names after decoding entities, collapsing runs of whitespace and folding case. So "arts  &  culture" matches an existing "Arts & Culture", and "live music" matches "Live Music" — the ordinary near-duplicate case that was never handled either.',
				'Applies both to the "this already exists" warning in the Proposed Category box and to the approval itself, so the warning and the outcome can no longer disagree.',
				'Fix: the [lis_events] search index used a single-pass entity decode while the rest of the plugin uses the shared double-pass helper, so a double-encoded title could leave a stray entity sitting in searchable text.',
				'Found by a static audit of the plugin rather than by hitting the bug — it would otherwise have quietly accumulated duplicate categories over months.',
			],
		],
		[
			'version' => '0.12.7',
			'date'    => '2026-07-22',
			'type'    => 'Fix',
			'changes' => [
				'The auto-updater was initialised on admin_init — but the update-checker library registers its own callbacks on plugins_loaded, init and admin_init. By the time our code ran, two of those hooks had already fired and the third was mid-flight, so the periodic update check and the "Check for updates" link on the Plugins screen were never wired up at all.',
				'The updater now initialises during plugin load rather than from a hook, which is how the library is documented to be used and puts every registration ahead of the hook it targets.',
				'Removed the is_admin() guard as well. WP-Cron fires on front-end requests, so the scheduled background check only registers if the updater loads there too. Construction is just hook registration — the actual network request stays throttled either way.',
				'This is the version that makes one-click updating actually work, so it needs installing manually one last time.',
			],
		],
		[
			'version' => '0.12.6',
			'date'    => '2026-07-21',
			'type'    => 'Refactor',
			'changes' => [
				'Changed the "Add to calendar" icon from the corner-badge variant introduced in 0.12.5 to a calendar outline with a large plus centred in the body.',
				'The original argument for the badge was that a plus tucked between calendar grid lines turns to mush at 18px — but the icon draws no internal grid lines, so the plus has the whole lower half to itself. Side by side at actual size the badge added strokes into the corner where the outline already sits, and the centred plus does the same job with fewer marks.',
				'Geometry only. No functional change, and the specificity hardening from 0.12.5 that stops theme CSS blanking the icon is untouched.',
			],
		],
		[
			'version' => '0.12.5',
			'date'    => '2026-07-21',
			'type'    => 'Feature',
			'changes' => [
				'New "Add to calendar" icon on Upcoming Events rows — a calendar with a plus badge breaking the bottom-right corner. Putting the plus outside the outline rather than between the grid lines is what keeps it readable at 18px.',
				'Fix: that icon was rendering as an empty box on the live site. The markup was correct in isolation, so a theme or plugin stylesheet was overriding SVG presentation — a global fill/stroke reset or a max-width/height rule being the usual culprits.',
				'The fix needed more than !important. Against a theme rule that is also !important at the same specificity, the tie is broken by source order — and theme CSS can load after ours. The rule is now scoped through .lis-calendar-app so it wins on specificity instead, which is independent of load order. Verified against simulated fill/stroke and width/height overrides.',
				'Selecting an event now scrolls the Upcoming Events section into view. Before this, clicking an event bar in the grid — or a row far down the list — hoisted it to the top of a list that was off-screen, so the click looked like it had done nothing at all.',
				'Scrolling targets the section rather than the card, so the "Upcoming Events" heading and the hoisted event arrive together and the result of the click is obvious wherever it came from.',
				'All five selection paths scroll: event bars, "+N more", rows inside the "+N more" popup, day cells, and rows in the list itself — the list rows never scrolled before, which is where this was most noticeable.',
				'Clearing a selection deliberately does not scroll; being pulled back on deselect feels like losing your place. Smooth scrolling is skipped for anyone with prefers-reduced-motion set.',
			],
		],
		[
			'version' => '0.12.4',
			'date'    => '2026-07-21',
			'type'    => 'Fix',
			'changes' => [
				'The auto-updater pointed at the wrong repository owner. The GitHub account\'s canonical name is "luccagrillo1", not "luccagrillo1-canvas" — so update checks would have relied on GitHub silently redirecting rather than reaching the repo directly, which is fragile and can fail outright for authenticated API calls.',
				'The repo URL can now be overridden by defining LIS_EVENTS_GITHUB_REPO in wp-config.php before the plugin loads, so a future move doesn\'t require a code change to fix.',
			],
		],
		[
			'version' => '0.12.3',
			'date'    => '2026-07-21',
			'type'    => 'Fix',
			'changes' => [
				'Category names containing an ampersand displayed as a literal "&amp;" — "Arts &amp; Culture" instead of "Arts & Culture" — in the calendar filter list, the [lis_events] filter pills, the submission form dropdowns, single-event category badges, and the admin category select. WordPress stores term names pre-encoded, so escaping them again on output escaped the escape.',
				'Added a shared lis_events_decode_entities() helper and applied it at every point a term name is rendered. It replaces the one-off decode closure that previously covered only event titles, venues and descriptions — which is why titles were already correct while category names were not.',
				'Multi-day event bars broke into a visible step at today\'s column. The "today" pill is 22px tall while a plain day number is only about 18px, so the today cell started its event rows ~4px lower than every neighbouring cell and the continuous bar jogged down and back. All day numbers now occupy the same fixed height, so bars line up across the whole week.',
				'The Upcoming Events date badge was sized to fit its own label, so rows reading "TOMORROW" or "WEDNESDAY" were wider than "TODAY" or "FRIDAY" and their titles started further right — a ragged left edge down the list. The badge is now a fixed 104px (wide enough for the longest label), so every title starts at the same point.',
			],
		],
		[
			'version' => '0.12.2',
			'date'    => '2026-07-21',
			'type'    => 'Feature',
			'changes' => [
				'GitHub auto-update support. WordPress can now show "Update available" for this plugin directly from its private GitHub repository — one click to update from the Plugins screen, exactly like a plugin from wordpress.org. No more Upload -> Replace after this version is installed.',
				'Backed by the plugin-update-checker library (YahnisElsts, MIT), bundled under lib/.',
				'Because the repo is private, update checks authenticate with a token read from a wp-config.php constant (LIS_EVENTS_UPDATE_TOKEN). The token is never written into the plugin or committed to the repo — set it once on the server. Without it, the updater stays dormant and everything else works unchanged.',
				'This version still installs manually (Upload -> Replace). Automatic updates take over from the next tagged GitHub release onward.',
			],
		],
		[
			'version' => '0.12.1',
			'date'    => '2026-07-21',
			'type'    => 'Fix',
			'changes' => [
				'Privacy fix: submitter name, submitter email, admin notes, and proposed category are no longer exposed through the REST API. They were readable at /wp-json/wp/v2/lis_event/<id> on any published event by anyone, despite the admin UI describing them as not shown publicly.',
				'Root cause: every meta key was registered with show_in_rest => true. The auth_callback on those registrations only gates writes — WordPress does not consult it when reading meta over REST, so "writable by editors" was never the same as "readable by editors".',
				'The meta schema now supports a "private" flag, which registers that key with show_in_rest => false so it stays out of the API entirely rather than depending on a callback that does not apply to reads.',
				'Organizer name, email and phone remain public by design — they are displayed on the single-event page for people who want to get in touch about an event.',
				'No functional change: the private fields are still fully available server-side via get_post_meta() and in wp-admin. The plugin\'s own calendar REST endpoint never served them, so the calendar, list and single-event views are unaffected.',
			],
		],
		[
			'version' => '0.12.0',
			'date'    => '2026-07-21',
			'type'    => 'Feature',
			'changes' => [
				'Reverted v0.11.1 — submitter name and email are required again on the public submission form. Admins entering an event on someone else\'s behalf go through wp-admin, where those fields are now editable, rather than the public form being loosened for everyone.',
				'Submitters can propose a new category. A "Nothing fits? Propose a new category" checkbox on the form reveals a free-text field, and the help text is explicit that it\'s a suggestion the team reviews — the event gets published either way.',
				'A proposal creates no taxonomy term. It is stored on the event as plain text, so a public form can never add to the site\'s own vocabulary. Nothing appears in the calendar filters until an admin says so.',
				'New "Proposed Category" meta box on the event editor, shown only when a proposal is actually pending: Decide later / Approve (create and assign) / Reject (discard).',
				'When approving, the admin picks a parent to nest the new category under — which keeps the calendar\'s filter bar short, since it only lists top-level categories.',
				'If a category with the proposed name already exists, approving assigns that existing term instead of creating a near-duplicate. The box says so up front.',
				'Approving appends the category rather than replacing whatever the event was already filed under. Rejecting only discards the suggestion — the event itself is untouched.',
				'Events carrying an undecided proposal are flagged "New category proposed" next to their title in the admin list, and the admin notification email calls the proposal out with instructions.',
				'Approving a proposal requires the manage_categories capability — deliberately separate from being able to edit the event, so an author-level user can\'t grow the taxonomy sideways.',
				'New "Assign to user" dropdown in the Submitter box sets the event\'s author. Built for the common case of someone emailing an event in and an admin entering it for them.',
				'Submitter name and email are now editable in wp-admin (they were read-only), and are auto-filled from the assigned user\'s profile when left blank — so the approval email reaches the right person. A manually entered value always wins over the profile.',
			],
		],
		[
			'version' => '0.11.1',
			'date'    => '2026-07-21',
			'type'    => 'Fix',
			'changes' => [
				'Submitter name and email on the public submission form are now optional. Both were previously required, so nobody could report a community event without handing over contact details first.',
				'Removed both the browser-level "required" attribute and the matching server-side validation — either one alone would have kept blocking the submission.',
				'The admin notification email now reads "Anonymous — no contact details given" (or name-only / email-only as appropriate) instead of an empty "Submitter:  <>" line.',
				'Confirmation and approval emails already declined to send without a valid address, so an anonymous submission just gets no email — nothing errors and nothing bounces.',
				'Trade-off worth knowing: an anonymous submission cannot be followed up on, and its submitter receives no confirmation or go-live notice. The form\'s help text now says this, so leaving an email reads as useful rather than nosy.',
			],
		],
		[
			'version' => '0.11.0',
			'date'    => '2026-07-21',
			'type'    => 'Feature',
			'changes' => [
				'Weekly recurrence patterns can now repeat indefinitely. A new "Repeat indefinitely — no end date" checkbox sits beside Range end in the Recurrence meta box; ticking it disables the end-date field so the two can never disagree.',
				'Built for ongoing events with no planned last date — weekly support groups, standing meetings. The series keeps appearing however far ahead anyone navigates the calendar.',
				'Exclusion dates behave exactly the same on an indefinite series as on a bounded one.',
				'The admin events list shows "↻ Weekly ∞" for indefinite series, so an event that will never age out is identifiable at a glance.',
				'Single-event pages describe an indefinite series as "ongoing from <start date>" rather than showing a date range.',
				'Unchecking the box restores the previously saved end date instead of losing it (disabled inputs aren\'t submitted by the browser, so the old value is carried forward on save).',
				'Fix: a weekly pattern saved with a blank end date previously expanded to zero occurrences with no warning. A blank end date is now only treated as valid when "repeat indefinitely" is ticked; otherwise it still means "not finished being configured".',
			],
		],
		[
			'version' => '0.10.0',
			'date'    => '2026-06-16',
			'type'    => 'Feature',
			'changes' => [
				'[lis_events] now renders a filter bar above the list: a search box (matches title, venue and excerpt), top-level category pills, and a date-range quick filter (All Upcoming / This Week / This Month). All three narrow together.',
				'Filtering is instant and client-side — no page reload and no extra request. Shows "No events match your filters" when a combination excludes everything.',
				'New shortcode attribute filters="no" hides the bar, for small teaser lists embedded elsewhere.',
				'Default pool size raised from 10 to 60 when the filter bar is shown, so there is something worth filtering. Teasers using filters="no" keep the old default of 10. An explicit limit="" attribute still wins over both.',
				'Category pills fold child terms into their top-level parent, matching the calendar view\'s filter behaviour — a card tagged "Jazz" is matched by the "Music" pill.',
				'Date-range boundaries are computed server-side in Pacific time rather than from the browser clock, so a visitor in another timezone sees the same "This Week".',
			],
		],
		[
			'version' => '0.9.0',
			'date'    => '2026-06-16',
			'type'    => 'Feature',
			'changes' => [
				'Custom single-event template. Individual events previously rendered through the theme\'s default post template with no event data visible. They now get a dedicated layout: category badges, featured image, and a sticky facts panel with date/time, venue with a map link, and organizer contact details, alongside the description.',
				'Recurring events show a human-readable recurrence summary on their single-event page (e.g. "Repeats Mon · Jun 22 – Aug 10 (no event Jul 20)").',
				'"+ Add to calendar" on the single-event page downloads an .ics identical to the one the calendar view produces for the same event.',
				'A theme can still override the template by providing single-lis_event.php in its root — that is checked first and wins.',
				'Admin bulk approve: a "Publish (approve)" bulk action on the LIS Events list screen publishes a batch of pending submissions in one go, instead of opening each post individually. Reports how many published and how many were skipped.',
				'Submitters now get a confirmation email when they submit an event, and a second email when it is approved and goes live. Previously only the site admin was notified and the submitter heard nothing.',
				'The approval email fires on transition_post_status, so it works identically whether the event was published individually or via the new bulk action. Guarded by a _lis_approval_email_sent flag so re-saving or re-publishing an event never re-notifies the submitter.',
			],
		],
		[
			'version' => '0.8.0',
			'date'    => '2026-06-12',
			'type'    => 'Feature',
			'changes' => [
				'Multi-day event bars now align precisely with the grid: continuation margins changed from an asymmetric ±1px fudge to exactly -0.4rem (matching the cell\'s own padding), so every bar edge lands on the cell border — guaranteed alignment across all rows/columns.',
				'"+N more" on a day cell now shows a hover/focus preview popup listing the hidden events (color swatch, title, time). Clicking a row in the popup jumps directly to that event in the Upcoming list.',
				'Redesigned Upcoming Events sidebar rows: "+ Add to calendar" is now an icon button on the far right of the row (was a text link taking its own line). Freed space now shows a venue + description excerpt inline next to the title.',
				'Removed unused .lis-sb-btn-secondary text button and .lis-sb-btn-link styles (superseded by the icon button).',
			],
		],
		[
			'version' => '0.7.3',
			'date'    => '2026-06-12',
			'type'    => 'Fix',
			'changes' => [
				'Today indicator pill on the main calendar was stretching to the full cell width (flex column default align-items:stretch was overriding the pill\'s sizing). Fixed with align-self:flex-start + width:fit-content — pill now hugs the date number for both 1- and 2-digit days.',
				'Fixed double-encoded HTML entities in event descriptions/titles (e.g. content stored as "&amp;#038;" was decoding to literal "&#038;" instead of "&", and "&amp;hellip;" to literal "&hellip;" instead of "…"). Decode now runs twice to unwind double-encoding; safe no-op on already-clean text.',
			],
		],
		[
			'version' => '0.7.2',
			'date'    => '2026-06-12',
			'type'    => 'Fix',
			'changes' => [
				'Changed the hoisted-event clear button from × (close glyph) to − (minus sign).',
			],
		],
		[
			'version' => '0.7.1',
			'date'    => '2026-06-12',
			'type'    => 'Fix',
			'changes' => [
				'Removed the gold star emoji from the hoisted event label in the Upcoming Events list. Cream background + X button already signal selection.',
			],
		],
		[
			'version' => '0.7.0',
			'date'    => '2026-06-12',
			'type'    => 'Feature',
			'changes' => [
				'Recurring events — two modes: weekly pattern (e.g., "Mondays Jun 22 → Aug 10, except Jul 20") and explicit date list.',
				'New "Recurrence" meta box in event editor with weekday checkboxes, date-range inputs, and exclusion/date-list textareas.',
				'Each occurrence inherits the master event\'s start time and duration; renders as a single-day occurrence on its specific date in the calendar.',
				'Calendar REST endpoint expands recurring events into virtual occurrences for the requested window only (efficient — does not bloat storage).',
				'Bottom "Upcoming Events" list shows only the NEXT occurrence of each recurring series, not all of them, to avoid the list being dominated by repeats.',
				'Admin list shows a purple "↻ Weekly" or "↻ Dates" badge next to the start date for recurring events.',
				'DST-safe: each occurrence is computed in Pacific time, so 6:00 PM stays 6:00 PM across daylight saving transitions.',
				'Admin-only feature: public submission form remains single-occurrence. Admins can add recurrence when curating submitted events.',
				'Backward-compatible: existing events without recurrence meta are treated as single-occurrence (none).',
			],
		],
		[
			'version' => '0.6.0',
			'date'    => '2026-06-12',
			'type'    => 'Feature',
			'changes' => [
				'Submission form + admin meta box now default to start time + duration instead of start/end time.',
				'Optional "Set explicit end date/time" checkbox toggles to end-time mode (for multi-day events or those without a fixed duration).',
				'Front-end submission form now has a two-step category picker: pick a parent first, then optionally a sub-category. "Other" is the default parent (= uncategorized).',
				'Multi-day events render as a continuous bar across days, with rounded corners only at the actual start/end (or visual week-wrap boundaries). Title shown on the first cell of each visual segment.',
				'Multi-day events sort to the top of each day cell so they hold a consistent vertical slot across days.',
				'Backward-compatible: existing events with end_date/end_time stored are recognized automatically; their duration is derived on save.',
			],
		],
		[
			'version' => '0.5.0',
			'date'    => '2026-06-11',
			'type'    => 'Feature',
			'changes' => [
				'Bottom event list now shows "Upcoming Events" — the next 31 days starting from today, not the current month.',
				'Bottom event list is now a single column for a slimmer profile.',
				'Click an event or day: it now hoists to the top of the upcoming list with an X button to clear, instead of filtering the whole list.',
				'Parent-category consolidation: filter UI now shows only top-level categories; children are folded into their parent for filtering purposes.',
				'New "Select all" checkbox at the top of the filter list, with indeterminate state when partial.',
				'Mini calendar is now one big button — clicking anywhere on it opens the year view.',
				'Today indicator becomes a pill for two-digit days (no more cropped 22 / 31 etc).',
				'Calendar trailing-row fix: no longer renders a half-empty 6th row when the month fits in 5.',
				'HTML entities like &#038; and &hellip; now decode properly in titles and descriptions.',
				'Removed the "View year ↗" hint inside the mini calendar (no longer needed).',
			],
		],
		[
			'version' => '0.4.0',
			'date'    => '2026-06-11',
			'type'    => 'Feature',
			'changes' => [
				'New LIS Events → Changelog admin page showing plugin version history.',
				'Year-view modal header restructured — arrows now sit tight to the year label, no longer crowd the close button.',
				'Reduced text sizes across the calendar (month label, day numbers, event bars, mini cal) for a denser, more information-rich layout.',
				'Slightly shorter day cells (120px → 100px min height) so the calendar feels less sparse.',
			],
		],
		[
			'version' => '0.3.0',
			'date'    => '2026-06-11',
			'type'    => 'Feature',
			'changes' => [
				'Layout refactor: filters + calendar in a 2-column top row, event list moved to a full-width grid below.',
				'New year-view popup: click the mini calendar to see all 12 months at once with event dots; click any month to jump there.',
				'Year view has independent year navigation (← / →) so you can browse years without losing your place.',
				'Event bars on the main grid no longer show time — title only — improves readability at narrow widths.',
				'Bulk year fetch when opening year view (one REST call covers the entire year).',
				'Plugin author updated to Lucca Grillo.',
			],
		],
		[
			'version' => '0.2.0',
			'date'    => '2026-05-26',
			'type'    => 'Feature',
			'changes' => [
				'New [lis_events_calendar] shortcode: month calendar + event sidebar + category filters + mini calendar.',
				'New REST endpoint /wp-json/lis-events/v1/range for date-range event queries.',
				'Per-category color picker on the Event Categories admin screen.',
				'Color swatch column on the category list table.',
				'Multi-day events render on each spanned day.',
				'Client-side .ics download for Add to Calendar (no server round-trip).',
				'Adjacent months prefetched in the background for snappy navigation.',
			],
		],
		[
			'version' => '0.1.0',
			'date'    => '2026-05-26',
			'type'    => 'Feature',
			'changes' => [
				'Initial MVP.',
				'Custom post type lis_event with full 16-field meta schema.',
				'Hierarchical taxonomy lis_event_category.',
				'Admin meta boxes: Event Details, Location, Organizer, Submitter, Admin Notes.',
				'[lis_submit_event] shortcode: public submission form with nonce, honeypot, validation, pending review workflow.',
				'[lis_events] list shortcode with category + limit attributes.',
				'Unix timestamp auto-calculation on save for efficient queries.',
				'Email notification to admin on new submissions.',
				'Pacific timezone (America/Los_Angeles).',
			],
		],
	];
}

/**
 * Register the submenu page under LIS Events.
 */
function lis_events_register_changelog_page() {
	add_submenu_page(
		'edit.php?post_type=lis_event',
		'LIS Events Changelog',
		'Changelog',
		'edit_posts',
		'lis-events-changelog',
		'lis_events_render_changelog_page'
	);
}
add_action( 'admin_menu', 'lis_events_register_changelog_page' );

/**
 * Render the changelog page.
 */
function lis_events_render_changelog_page() {
	$changelog = lis_events_get_changelog();
	$current   = LIS_EVENTS_VERSION;

	$type_colors = [
		'Feature'  => '#16a085',
		'Fix'      => '#3498db',
		'Breaking' => '#e74c3c',
		'Refactor' => '#8e44ad',
	];
	?>
	<div class="wrap lis-changelog-wrap">
		<h1>LIS Events — Changelog</h1>
		<p class="description">
			Version history for the LIS Events plugin.
			Currently installed: <code><?php echo esc_html( $current ); ?></code>.
			Summary view below — for full technical detail (files modified, data model changes, design decisions), see <code>CHANGELOG.md</code> in the plugin root.
		</p>

		<div class="lis-changelog-list">
			<?php foreach ( $changelog as $entry ) :
				$is_current = $entry['version'] === $current;
				$color      = $type_colors[ $entry['type'] ] ?? '#777';
			?>
				<div class="lis-changelog-entry<?php echo $is_current ? ' is-current' : ''; ?>">
					<div class="lis-changelog-meta">
						<span class="lis-changelog-version">v<?php echo esc_html( $entry['version'] ); ?></span>
						<?php if ( $is_current ) : ?>
							<span class="lis-changelog-current-badge">CURRENT</span>
						<?php endif; ?>
						<span class="lis-changelog-type" style="background:<?php echo esc_attr( $color ); ?>"><?php echo esc_html( $entry['type'] ); ?></span>
						<span class="lis-changelog-date"><?php echo esc_html( $entry['date'] ); ?></span>
					</div>
					<ul class="lis-changelog-changes">
						<?php foreach ( $entry['changes'] as $change ) : ?>
							<li><?php echo esc_html( $change ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<style>
		.lis-changelog-wrap { max-width: 960px; }
		.lis-changelog-list { margin-top: 1.5rem; }
		.lis-changelog-entry {
			background: #fff;
			border: 1px solid #e5e5e5;
			border-left: 4px solid #ccc;
			border-radius: 4px;
			padding: 1rem 1.25rem;
			margin-bottom: 0.75rem;
		}
		.lis-changelog-entry.is-current {
			border-left-color: #e67e22;
			background: #fffbf5;
		}
		.lis-changelog-meta {
			display: flex;
			align-items: center;
			gap: 0.6rem;
			margin-bottom: 0.6rem;
			flex-wrap: wrap;
		}
		.lis-changelog-version {
			font-size: 1.15em;
			font-weight: 700;
			color: #2c2c2c;
		}
		.lis-changelog-current-badge {
			background: #e67e22;
			color: #fff;
			font-size: 0.7em;
			padding: 3px 8px;
			border-radius: 3px;
			font-weight: 700;
			letter-spacing: 0.5px;
		}
		.lis-changelog-type {
			color: #fff;
			font-size: 0.75em;
			padding: 3px 10px;
			border-radius: 3px;
			font-weight: 600;
			text-transform: uppercase;
			letter-spacing: 0.3px;
		}
		.lis-changelog-date {
			color: #777;
			font-size: 0.9em;
			margin-left: auto;
		}
		.lis-changelog-changes {
			margin: 0;
			padding-left: 1.25rem;
		}
		.lis-changelog-changes li {
			margin-bottom: 0.25rem;
			line-height: 1.5;
		}
	</style>
	<?php
}
