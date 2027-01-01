<?php
/**
 * Past events, everywhere (v1.12.0, idea 28).
 *
 * Lists, term pages, the weekend strip, venue sections and site search
 * already skip ended events. This finishes the job for the event page itself:
 * - an "This event has ended" note with a link to what's coming up, and the
 *   Add to calendar / Save buttons hidden;
 * - 30 days after it ends the page asks search engines not to index it
 *   (wp_robots) and leaves WordPress's sitemap.
 * A recurring series counts as ended once it has no dates left in the next
 * 400 days. Filter: lis_events_noindex_after_days (default 30, 0 = never).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Unix time the event (or series) ended, or 0 if it hasn't. */
function lis_events_ended_at( $post_id ) {
	static $cache = [];
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$now  = time();
	$type = (string) get_post_meta( $post_id, '_lis_recurrence_type', true );
	if ( in_array( $type, [ 'weekly_pattern', 'date_list' ], true ) && function_exists( 'lis_events_expand_recurrence' ) ) {
		if ( lis_events_expand_recurrence( $post_id, $now, $now + 400 * DAY_IN_SECONDS ) ) {
			return $cache[ $post_id ] = 0;
		}
		$past = lis_events_expand_recurrence( $post_id, $now - 3 * YEAR_IN_SECONDS, $now );
		$last = $past ? max( wp_list_pluck( $past, 'end_unix' ) ) : (int) get_post_meta( $post_id, '_lis_end_unix', true );
		return $cache[ $post_id ] = ( $last && $last < $now ) ? (int) $last : 0;
	}
	$end = (int) get_post_meta( $post_id, '_lis_end_unix', true );
	return $cache[ $post_id ] = ( $end && $end < $now ) ? $end : 0;
}

function lis_events_noindex_after_days() {
	return max( 0, (int) apply_filters( 'lis_events_noindex_after_days', 30 ) );
}

add_filter( 'wp_robots', function ( $robots ) {
	if ( ! is_singular( 'lis_event' ) ) {
		return $robots;
	}
	$days  = lis_events_noindex_after_days();
	$ended = lis_events_ended_at( get_queried_object_id() );
	if ( $days && $ended && $ended < time() - $days * DAY_IN_SECONDS ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['index'] );
	}
	return $robots;
} );

add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'lis_event' !== $post_type || ! lis_events_noindex_after_days() ) {
		return $args;
	}
	$args['meta_query'] = [
		'relation' => 'OR',
		[ 'key' => '_lis_end_unix', 'compare' => 'NOT EXISTS' ],
		[ 'key' => '_lis_end_unix', 'value' => time() - lis_events_noindex_after_days() * DAY_IN_SECONDS, 'compare' => '>=', 'type' => 'NUMERIC' ],
		[ 'key' => '_lis_recurrence_type', 'value' => [ 'weekly_pattern', 'date_list' ], 'compare' => 'IN' ],
	];
	return $args;
}, 10, 2 );

/** The ended note for the event page ('' while it's current). */
function lis_events_ended_note_html( $post_id ) {
	if ( ! lis_events_ended_at( $post_id ) ) {
		return '';
	}
	$calendar = lis_events_calendar_page_url();
	return '<p class="lis-single-ended" role="note"><strong>This event has ended.</strong> <a href="' . esc_url( $calendar ? $calendar : home_url( '/' ) ) . '">See what&rsquo;s coming up &rarr;</a></p>';
}
