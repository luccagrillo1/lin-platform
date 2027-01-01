<?php
/**
 * Site search and events (1.10.0).
 *
 * - Past events are left out of the site's search results. An event counts
 *   as past when its end (_lis_end_unix) is before now; recurring series stay
 *   in (their master dates aren't the series' end). Other post types are
 *   untouched.
 * - Event results show the date (next date for a recurring series) above
 *   the excerpt.
 *
 * Filters: lis_events_search_hide_past (bool), lis_events_search_show_dates (bool).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'pre_get_posts', 'lis_events_search_hide_past' );
add_filter( 'the_excerpt', 'lis_events_search_excerpt_date', 5 );

function lis_events_search_hide_past( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}
	if ( ! apply_filters( 'lis_events_search_hide_past', true ) ) {
		return;
	}
	$meta   = (array) $query->get( 'meta_query' );
	$meta[] = array(
		'relation' => 'OR',
		array(
			'key'     => '_lis_end_unix',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => '_lis_end_unix',
			'value'   => time(),
			'compare' => '>=',
			'type'    => 'NUMERIC',
		),
		array(
			'key'     => '_lis_recurrence_type',
			'value'   => array( 'weekly_pattern', 'date_list' ),
			'compare' => 'IN',
		),
	);
	$query->set( 'meta_query', $meta );
}

/**
 * "Sat, Nov 21 · 7 PM" for an event, using the next occurrence of a series.
 */
function lis_events_search_date_label( $post_id ) {
	$start = (int) get_post_meta( $post_id, '_lis_start_unix', true );
	$end   = (int) get_post_meta( $post_id, '_lis_end_unix', true );
	$type  = (string) get_post_meta( $post_id, '_lis_recurrence_type', true );
	$now   = time();

	if ( in_array( $type, array( 'weekly_pattern', 'date_list' ), true ) && function_exists( 'lis_events_expand_recurrence' ) ) {
		$occ = lis_events_expand_recurrence( $post_id, $now, $now + 120 * DAY_IN_SECONDS );
		if ( is_array( $occ ) ) {
			foreach ( $occ as $o ) {
				$o = (array) $o;
				if ( isset( $o['end_unix'] ) && (int) $o['end_unix'] >= $now ) {
					$start = (int) $o['start_unix'];
					$end   = (int) $o['end_unix'];
					break;
				}
			}
		}
	}
	if ( ! $start ) {
		return '';
	}

	$all_day = (bool) get_post_meta( $post_id, '_lis_all_day', true );
	$label   = wp_date( 'D, M j', $start );
	if ( $end && wp_date( 'Y-m-d', $end ) !== wp_date( 'Y-m-d', $start ) ) {
		$label .= ' – ' . wp_date( 'D, M j', $end );
	} elseif ( $all_day ) {
		$label .= ' · All day';
	} elseif ( function_exists( 'lis_events_is_time_tbd' ) && lis_events_is_time_tbd( $start, $end, $all_day ) ) {
		$label .= ' · Time TBD';
	} else {
		$label .= ' · ' . strtoupper( str_replace( ':00', '', wp_date( 'g:i a', $start ) ) );
	}
	if ( $start < $now && $end >= $now ) {
		$label = 'Happening now · ' . $label;
	}
	return $label;
}

function lis_events_search_excerpt_date( $excerpt ) {
	if ( is_admin() || ! is_search() || ! in_the_loop() || 'lis_event' !== get_post_type() ) {
		return $excerpt;
	}
	if ( ! apply_filters( 'lis_events_search_show_dates', true ) ) {
		return $excerpt;
	}
	$label = lis_events_search_date_label( get_the_ID() );
	if ( '' === $label ) {
		return $excerpt;
	}
	return '<p class="lis-search-event-date" style="margin:0 0 .35em;font-weight:600;"><span class="screen-reader-text">Event date: </span>' . esc_html( $label ) . '</p>' . $excerpt;
}
