<?php
/**
 * Submission status link (v1.12.0, idea 26).
 *
 * Every new submission gets a random token (_lis_status_token, private). The
 * "We received your event" email links to the submit page with
 * ?lis_status=<id>.<token>, which shows a small card above the form: waiting
 * for review, live (with a link), or not published. Works for guests, who
 * have no My Events page; signed-in submitters also get the My Events link.
 * The token reveals nothing but the event's title and status.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_events_status_token( $post_id, $create = true ) {
	$token = (string) get_post_meta( $post_id, '_lis_status_token', true );
	if ( '' === $token && $create ) {
		$token = wp_generate_password( 20, false, false );
		update_post_meta( $post_id, '_lis_status_token', $token );
	}
	return $token;
}

function lis_events_status_url( $post_id ) {
	$base = function_exists( 'lis_events_find_submit_page_url' ) ? lis_events_find_submit_page_url() : home_url( '/' );
	return add_query_arg( 'lis_status', (int) $post_id . '.' . lis_events_status_token( $post_id ), $base );
}

/** Status card HTML for ?lis_status=, or '' when absent/invalid. */
function lis_events_status_card_html() {
	if ( empty( $_GET['lis_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return '';
	}
	$raw = sanitize_text_field( wp_unslash( $_GET['lis_status'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! preg_match( '/^(\d+)\.([A-Za-z0-9]{20})$/', $raw, $m ) ) {
		return '';
	}
	$post_id = (int) $m[1];
	$token   = lis_events_status_token( $post_id, false );
	if ( 'lis_event' !== get_post_type( $post_id ) || '' === $token || ! hash_equals( $token, $m[2] ) ) {
		return '<div class="lis-status-card lis-status-unknown" role="status"><p>We couldn&rsquo;t find that submission. The link may be incomplete &mdash; reply to your confirmation email and we&rsquo;ll check.</p></div>';
	}
	$status = get_post_status( $post_id );
	$title  = lis_events_decode_entities( get_the_title( $post_id ) );
	if ( 'publish' === $status ) {
		$line = 'It&rsquo;s live on the calendar. <a href="' . esc_url( get_permalink( $post_id ) ) . '">View your event &rarr;</a>';
		$cls  = 'is-live';
	} elseif ( in_array( $status, [ 'pending', 'draft', 'future' ], true ) ) {
		$line = 'Waiting for review. You&rsquo;ll get an email when it&rsquo;s approved.';
		$cls  = 'is-pending';
	} else {
		$line = 'It isn&rsquo;t on the calendar. If that&rsquo;s a surprise, reply to your confirmation email.';
		$cls  = 'is-off';
	}
	return '<div class="lis-status-card ' . esc_attr( $cls ) . '" role="status"><p class="lis-status-title">Your event: <strong>' . esc_html( $title ) . '</strong></p><p>' . $line . '</p></div>';
}

add_filter( 'do_shortcode_tag', function ( $output, $tag ) {
	if ( 'lis_submit_event' !== $tag ) {
		return $output;
	}
	$card = lis_events_status_card_html();
	if ( '' === $card ) {
		return $output;
	}
	wp_enqueue_style( 'lis-events-frontend', LIS_EVENTS_URL . 'assets/css/frontend.css', [], LIS_EVENTS_VERSION );
	return $card . $output;
}, 10, 2 );
