<?php
/**
 * Required publish fields (v1.12.0, idea 25): a start time (or All day, or
 * Time TBD), a venue, and a category.
 *
 * - Publishing from the edit screen with something missing saves the event as
 *   Pending instead and says what's missing. Events that are already published
 *   are never unpublished; their edit screen shows the same list as a warning.
 * - Bulk "Publish (approve)" skips incomplete events and counts them.
 * - A trusted submitter's auto-published event without a category goes to
 *   Pending (the form already requires time and venue).
 * Filter: lis_events_publish_problems.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Missing requirements as human labels; [] when the event can publish. */
function lis_events_publish_problems( $post_id ) {
	$problems = [];
	$all_day  = (bool) get_post_meta( $post_id, '_lis_all_day', true );
	$type     = (string) get_post_meta( $post_id, '_lis_recurrence_type', true );
	$time     = (string) get_post_meta( $post_id, '_lis_start_time', true );
	$tbd      = lis_events_is_time_tbd( (int) get_post_meta( $post_id, '_lis_start_unix', true ), (int) get_post_meta( $post_id, '_lis_end_unix', true ), $all_day );
	if ( '' === $time && ! $all_day && ! $tbd && 'date_list' !== $type ) {
		$problems[] = 'a start time (or All day / Time TBD)';
	}
	if ( '' === trim( (string) get_post_meta( $post_id, '_lis_location_name', true ) ) ) {
		$problems[] = 'a venue';
	}
	$terms = get_the_terms( $post_id, 'lis_event_category' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		$problems[] = 'a category';
	}
	return (array) apply_filters( 'lis_events_publish_problems', $problems, $post_id );
}

function lis_events_problems_sentence( $problems ) {
	return 'Needs ' . implode( ', ', $problems ) . '.';
}

// Remember a first publish (not an edit of a live event). The block editor
// publishes over REST and posts the meta boxes in a second request, so the
// flag is kept on the post (with a time) for the meta-box save to check.
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'lis_event' === $post->post_type && 'publish' === $new && 'publish' !== $old ) {
		update_post_meta( $post->ID, '_lis_first_publish_at', time() );
	}
}, 5, 3 );

// Edit screen / meta-box save: after meta and terms are saved (priority 30),
// demote an incomplete first publish to Pending.
add_action( 'save_post_lis_event', function ( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || 'publish' !== $post->post_status ) {
		return;
	}
	if ( ! isset( $_POST['lis_event_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lis_event_nonce'] ) ), 'lis_event_save' ) ) {
		return; // Not the edit screen (bulk and submissions check on their own).
	}
	$at = (int) get_post_meta( $post_id, '_lis_first_publish_at', true );
	delete_post_meta( $post_id, '_lis_first_publish_at' );
	if ( ! $at || time() - $at > 10 * MINUTE_IN_SECONDS ) {
		return;
	}
	$problems = lis_events_publish_problems( $post_id );
	if ( ! $problems ) {
		return;
	}
	global $wpdb;
	// Direct update: wp_update_post() here would re-run every save hook.
	$wpdb->update( $wpdb->posts, [ 'post_status' => 'pending' ], [ 'ID' => $post_id ] );
	clean_post_cache( $post_id );
	set_transient( 'lis_events_publish_blocked_' . get_current_user_id(), lis_events_problems_sentence( $problems ), 120 );
}, 30, 2 );

/**
 * Block editor: stop the Publish click up front when the meta boxes or the
 * Categories panel show something missing, with an editor notice. The
 * server-side check above stays the backstop.
 */
add_action( 'enqueue_block_editor_assets', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'lis_event' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_script( 'lis-events-publish-check', LIS_EVENTS_URL . 'assets/js/publish-check.js', [ 'wp-data', 'wp-notices' ], LIS_EVENTS_VERSION, true );
} );

// Notices on the event edit screen.
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'lis_event' !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}
	$blocked = get_transient( 'lis_events_publish_blocked_' . get_current_user_id() );
	if ( $blocked ) {
		delete_transient( 'lis_events_publish_blocked_' . get_current_user_id() );
		echo '<div class="notice notice-error"><p><strong>Saved as Pending, not published.</strong> ' . esc_html( $blocked ) . ' Add it and publish again.</p></div>';
		return;
	}
	global $post;
	if ( $post && 'publish' === $post->post_status ) {
		$problems = lis_events_publish_problems( $post->ID );
		if ( $problems ) {
			echo '<div class="notice notice-warning"><p>This live event is incomplete. ' . esc_html( lis_events_problems_sentence( $problems ) ) . '</p></div>';
		}
	}
} );
