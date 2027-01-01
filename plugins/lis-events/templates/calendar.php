<?php
/**
 * Calendar HTML shell — v0.3.0
 *
 * Layout change from v0.2.0:
 *   - Was: 3-col grid (filters | calendar | sidebar)
 *   - Now: 2-col grid (filters | calendar), with sidebar as a full-width grid below
 *
 * Adds a year-view modal that opens from the mini calendar header.
 * All dynamic content rendered by calendar.js.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="lis-calendar-app" data-lis-calendar>

	<div class="lis-cal-top">

		<aside class="lis-cal-filters" data-cal-filters>
			<h3 class="lis-cal-filters-title">Filters</h3>
			<div class="lis-cal-filter-list" data-cal-filter-list>
				<!-- JS: one checkbox per event category -->
			</div>

			<?php
			// Subscribe (v1.12.0, idea 20): iCal feeds for everything or one category.
			$sub_terms = get_terms( [ 'taxonomy' => 'lis_event_category', 'parent' => 0, 'hide_empty' => true ] );
			$sub_feeds = [ 'All events' => lis_events_ics_feed_url() ];
			if ( ! is_wp_error( $sub_terms ) ) {
				foreach ( $sub_terms as $sub_term ) {
					$sub_feeds[ lis_events_decode_entities( $sub_term->name ) ] = lis_events_ics_feed_url( $sub_term->slug );
				}
			}
			?>
			<?php
			// v1.26.0: one picker + two buttons instead of a row of links per category.
			// The links start on "All events" so they work without JS; calendar.js
			// points them at whichever feed is picked.
			$sub_first = reset( $sub_feeds );
			$sub_web   = static function ( $url ) {
				return preg_replace( '#^https?://#', 'webcal://', $url );
			};
			?>
			<details class="lis-cal-subscribe" data-lis-sub>
				<summary>Subscribe in your calendar</summary>
				<div class="lis-cal-subscribe-body">
					<label class="lis-cal-subscribe-label" for="lis-cal-sub-feed">Which events</label>
					<select id="lis-cal-sub-feed" data-lis-sub-feed>
						<?php foreach ( $sub_feeds as $sub_label => $sub_url ) : ?>
							<option value="<?php echo esc_attr( $sub_web( $sub_url ) ); ?>"><?php echo esc_html( $sub_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<div class="lis-cal-subscribe-btns">
						<a class="lis-cal-subscribe-btn" href="<?php echo esc_url( $sub_web( $sub_first ), [ 'webcal' ] ); ?>" data-lis-subscribe="ics">Apple / Outlook</a>
						<a class="lis-cal-subscribe-btn" href="<?php echo esc_url( 'https://calendar.google.com/calendar/render?cid=' . rawurlencode( $sub_web( $sub_first ) ) ); ?>" target="_blank" rel="noopener" data-lis-subscribe="google">Google<span class="screen-reader-text"> (opens in a new tab)</span></a>
					</div>
					<p class="lis-cal-subscribe-help">New events show up on their own.</p>
				</div>
			</details>

			<button type="button" class="lis-cal-mini" data-cal-mini-trigger aria-label="Open year view">
				<div class="lis-cal-mini-header">
					<span class="lis-cal-mini-label" data-cal-mini-label></span>
				</div>
				<div class="lis-cal-mini-grid" data-cal-mini-grid>
					<!-- JS-rendered (display only — clicks bubble up to the parent button) -->
				</div>
			</button>
		</aside>

		<main class="lis-cal-main">

			<!-- Quick ranges (v1.9.0). Picking one shows that range as a list; the
			     choice and the category filters are kept in the URL (?when=, ?cats=)
			     so a filtered view can be shared. JS reveals this. -->
			<div class="lis-cal-quick" role="group" aria-label="Quick dates" data-cal-quick hidden>
				<button type="button" class="lis-cal-quick-chip" data-cal-quick-range="today" aria-pressed="false">Today</button>
				<button type="button" class="lis-cal-quick-chip" data-cal-quick-range="weekend" aria-pressed="false">This weekend</button>
				<button type="button" class="lis-cal-quick-chip" data-cal-quick-range="week" aria-pressed="false">Next 7 days</button>
			</div>

			<!-- Tag chips (v1.11.0): Free, Family friendly, 21+, … Each one that's on
			     narrows the calendar to events carrying it; ?tags= keeps them in the URL.
			     JS renders the chips that at least one loaded event uses. -->
			<div class="lis-cal-attrs" role="group" aria-label="Show only" data-cal-attrs hidden></div>

			<!-- Keyword search (v1.10.0): filters the calendar as you type. ?q= keeps it in the URL. -->
			<div class="lis-cal-search">
				<label class="screen-reader-text" for="lis-cal-search-input">Search events</label>
				<input type="search" id="lis-cal-search-input" class="lis-cal-search-input" data-cal-search placeholder="Search events (e.g. music, trivia, Panida)" autocomplete="off" maxlength="80" hidden>
			</div>

			<header class="lis-cal-header">
				<h2 class="lis-cal-month-label" data-cal-month-label><?php echo esc_html( $now->format( 'F Y' ) ); ?></h2>
				<div class="lis-cal-view-toggle" role="group" aria-label="Calendar view" data-cal-view-toggle hidden>
					<button type="button" class="lis-cal-view-btn" data-cal-view="list" aria-pressed="false">Upcoming</button>
					<button type="button" class="lis-cal-view-btn" data-cal-view="month" aria-pressed="true">Month</button>
				</div>
				<div class="lis-cal-nav">
					<button class="lis-cal-nav-btn" data-cal-prev aria-label="Previous month">←</button>
					<button class="lis-cal-nav-btn lis-cal-nav-today" data-cal-today>This month</button>
					<button class="lis-cal-nav-btn" data-cal-next aria-label="Next month">→</button>
				</div>
				<a class="lis-cal-add-btn" data-cal-add-btn href="#">+ Add Event</a>
			</header>

			<div class="lis-cal-weekdays">
				<div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div>
				<div>Thu</div><div>Fri</div><div>Sat</div>
			</div>

			<div class="lis-cal-grid" data-cal-grid>
				<!-- JS-rendered day cells -->
			</div>

			<!-- List view (v1.8.0): the month's events as rows. JS-rendered; the
			     default at <= 768px, toggled with the Month / List buttons. -->
			<div class="lis-cal-agenda" data-cal-agenda hidden></div>

		</main>

	</div>

	<section class="lis-cal-bottom">
		<header class="lis-cal-bottom-header">
			<h3 class="lis-cal-bottom-title" data-cal-sidebar-title>Upcoming Events</h3>
		</header>
		<div class="lis-cal-bottom-list" data-cal-sidebar-list>
			<?php
			// Server-rendered (v1.8.0) so the list exists without JavaScript; built
			// in lis_events_calendar_shortcode(), redrawn by calendar.js on init.
			echo $upcoming_html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped per field in lis_events_render_upcoming_row().
			?>
		</div>
		<div class="lis-cal-bottom-empty" data-cal-sidebar-empty<?php echo $upcoming_html ? ' hidden' : ''; ?>>
			<p>No events to show.</p>
		</div>
	</section>

	<!-- Year view modal -->
	<div class="lis-year-modal" data-cal-year-modal hidden>
		<div class="lis-year-modal-overlay" data-cal-year-overlay></div>
		<div class="lis-year-modal-panel" role="dialog" aria-modal="true" aria-labelledby="lis-year-modal-title">
			<header class="lis-year-modal-header">
				<button class="lis-cal-nav-btn" data-cal-year-prev aria-label="Previous year">←</button>
				<h2 class="lis-year-modal-title" id="lis-year-modal-title" data-cal-year-label></h2>
				<button class="lis-cal-nav-btn" data-cal-year-next aria-label="Next year">→</button>
				<button class="lis-year-modal-close" data-cal-year-close aria-label="Close year view">×</button>
			</header>
			<div class="lis-year-modal-grid" data-cal-year-grid>
				<!-- JS: 12 mini month grids -->
			</div>
		</div>
	</div>

</div>
