<?php
/**
 * Save events + "Your weekend" (v1.12.0, idea 18).
 *
 * Signed-in visitors save events with the ☆ Save button on an event page or an
 * expanded calendar row (user meta _lis_saved_events: post IDs, a series saves
 * as its master). Guests get a log-in link back to the same page.
 * [lis_saved_events] lists what's saved and still upcoming: "This weekend"
 * first, then "Coming up", each with a no-JS Remove button.
 * Filter: lis_events_saved_events_enabled.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_events_saved_enabled() {
	return (bool) apply_filters( 'lis_events_saved_events_enabled', true );
}

function lis_events_get_saved_ids( $user_id ) {
	$ids = get_user_meta( (int) $user_id, '_lis_saved_events', true );
	return is_array( $ids ) ? array_values( array_unique( array_map( 'absint', $ids ) ) ) : [];
}

/** Front-end config for assets/js/save-events.js. */
function lis_events_enqueue_save_script() {
	if ( ! lis_events_saved_enabled() ) {
		return;
	}
	wp_enqueue_script( 'lis-events-save', LIS_EVENTS_URL . 'assets/js/save-events.js', [], LIS_EVENTS_VERSION, true );
	$config = [
		'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
		'nonce'    => is_user_logged_in() ? wp_create_nonce( 'lis_events_save' ) : '',
		'loggedIn' => is_user_logged_in(),
		'saved'    => is_user_logged_in() ? lis_events_get_saved_ids( get_current_user_id() ) : [],
		'loginUrl' => wp_login_url(),
		'registerUrl' => lis_events_register_url(),
		'savedUrl' => lis_events_saved_page_url(),
	];
	wp_add_inline_script( 'lis-events-save', 'window.LIS_EVENTS_SAVE = ' . wp_json_encode( $config ) . ';', 'before' );
}

/** Sign-up page for the signed-out Save sheet (1.22.0): WPUM's register page, else WordPress's. */
function lis_events_register_url() {
	$url = '';
	if ( function_exists( 'wpum_get_core_page_id' ) ) {
		$page = (int) wpum_get_core_page_id( 'register' );
		if ( $page ) {
			$url = get_permalink( $page );
		}
	}
	if ( ! $url && get_option( 'users_can_register' ) ) {
		$url = wp_registration_url();
	}
	return (string) apply_filters( 'lis_events_register_url', $url );
}

/** The page carrying [lis_saved_events], else ''. */
function lis_events_saved_page_url() {
	static $url = null;
	if ( null !== $url ) {
		return $url;
	}
	$url = '';
	$q   = new WP_Query( [
		'post_type'      => 'page',
		'post_status'    => 'publish',
		's'              => '[lis_saved_events',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	] );
	if ( $q->posts ) {
		$url = get_permalink( $q->posts[0] );
	}
	return $url = (string) apply_filters( 'lis_events_saved_page_url', $url );
}

/** ☆ Save button (event page). */
function lis_events_render_save_button( $post_id ) {
	if ( ! lis_events_saved_enabled() ) {
		return '';
	}
	$saved = is_user_logged_in() && in_array( (int) $post_id, lis_events_get_saved_ids( get_current_user_id() ), true );
	return sprintf(
		'<button type="button" class="lis-btn lis-btn-outline lis-save-event" data-lis-save-event="%1$d" aria-pressed="%2$s">%3$s</button>',
		(int) $post_id,
		$saved ? 'true' : 'false',
		$saved ? '★ Saved' : '☆ Save'
	);
}

add_action( 'wp_ajax_lis_events_toggle_save', 'lis_events_ajax_toggle_save' );
add_action( 'wp_ajax_nopriv_lis_events_toggle_save', function () {
	wp_send_json_error( [ 'message' => 'Log in to save events.' ], 401 );
} );

function lis_events_ajax_toggle_save() {
	check_ajax_referer( 'lis_events_save', 'nonce' );
	$post_id = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;
	if ( ! $post_id || 'lis_event' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		wp_send_json_error( [ 'message' => 'Invalid event.' ], 400 );
	}
	$user_id = get_current_user_id();
	$ids     = lis_events_get_saved_ids( $user_id );
	$was     = in_array( $post_id, $ids, true );
	$ids     = $was ? array_values( array_diff( $ids, [ $post_id ] ) ) : array_merge( $ids, [ $post_id ] );
	update_user_meta( $user_id, '_lis_saved_events', $ids );
	wp_send_json_success( [ 'saved' => ! $was ] );
}

add_action( 'admin_post_lis_events_unsave', function () {
	if ( ! is_user_logged_in() ) {
		wp_die( 'You must be logged in to do that.' );
	}
	$post_id = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;
	if ( ! isset( $_POST['lis_events_unsave_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lis_events_unsave_nonce'] ) ), 'lis_events_unsave_' . $post_id ) ) {
		wp_die( 'Security check failed. Please go back and try again.' );
	}
	$user_id = get_current_user_id();
	update_user_meta( $user_id, '_lis_saved_events', array_values( array_diff( lis_events_get_saved_ids( $user_id ), [ $post_id ] ) ) );
	$fallback = home_url( '/' );
	$back     = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), $fallback ) : $fallback;
	wp_safe_redirect( $back );
	exit;
} );

add_shortcode( 'lis_saved_events', 'lis_events_saved_shortcode' );

/**
 * [lis_saved_events] — "Your weekend" + "Coming up" (next 120 days).
 */
function lis_events_saved_shortcode() {
	wp_enqueue_style( 'lis-events-frontend', LIS_EVENTS_URL . 'assets/css/frontend.css', [], LIS_EVENTS_VERSION );
	$calendar = lis_events_calendar_page_url();

	if ( ! is_user_logged_in() ) {
		return '<p class="lis-saved-events-login"><a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">Log in</a> to see the events you&rsquo;ve saved.</p>';
	}

	$ids    = lis_events_get_saved_ids( get_current_user_id() );
	$now    = new DateTime( 'now', wp_timezone() );
	$weekend = [];
	$later   = [];
	if ( $ids ) {
		list( $wk_start, $wk_end ) = lis_events_weekend_bounds( $now );
		$range = lis_events_query_range( $now->getTimestamp(), $now->getTimestamp() + 120 * DAY_IN_SECONDS );
		$seen  = [];
		foreach ( (array) $range['events'] as $ev ) {
			$pid = ! empty( $ev['master_id'] ) ? (int) $ev['master_id'] : (int) $ev['id'];
			if ( ! in_array( $pid, $ids, true ) || max( (int) $ev['start_unix'], (int) $ev['end_unix'] ) < $now->getTimestamp() ) {
				continue;
			}
			$in_weekend = (int) $ev['start_unix'] <= $wk_end->getTimestamp() && max( (int) $ev['start_unix'], (int) $ev['end_unix'] ) >= $wk_start->getTimestamp();
			if ( $in_weekend && ! isset( $seen[ 'w' . $pid ] ) ) {
				$seen[ 'w' . $pid ] = true;
				$weekend[]          = $ev;
			} elseif ( ! $in_weekend && ! isset( $seen[ 'w' . $pid ] ) && ! isset( $seen[ 'l' . $pid ] ) ) {
				$seen[ 'l' . $pid ] = true;
				$later[]            = $ev;
			}
		}
	}

	$back = get_permalink();
	ob_start();
	?>
	<div class="lis-saved-events">
		<h2 class="lis-saved-events-title">Your weekend</h2>
		<?php if ( $weekend ) : ?>
			<?php echo lis_events_saved_list_html( $weekend, $now, $back ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
		<?php elseif ( ! $later ) : ?>
			<?php // 1.28.11: nothing to show at all: the account's empty state, as under Saved listings and My Listings. ?>
			<div class="lis-account-empty lis-saved-events-none">
				<p class="lis-listing-empty">Nothing saved for this weekend yet.<?php echo $ids ? '' : ' Tap <strong>☆ Save</strong> on any event to keep it here.'; ?></p>
				<p class="lis-account-empty-actions"><a class="lis-listing-thankyou-btn" href="<?php echo esc_url( add_query_arg( 'when', 'weekend', $calendar ) ); ?>">See what&rsquo;s on</a></p>
			</div>
		<?php else : ?>
			<p class="lis-saved-events-empty">Nothing saved for this weekend yet. <a href="<?php echo esc_url( add_query_arg( 'when', 'weekend', $calendar ) ); ?>">See what&rsquo;s on &rarr;</a></p>
		<?php endif; ?>

		<?php if ( $later ) : ?>
			<h2 class="lis-saved-events-title">Coming up</h2>
			<?php echo lis_events_saved_list_html( $later, $now, $back ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

function lis_events_saved_list_html( $events, DateTime $now, $back ) {
	$tz  = $now->getTimezone();
	$out = '<ul class="lis-saved-events-list">';
	foreach ( $events as $ev ) {
		$pid   = ! empty( $ev['master_id'] ) ? (int) $ev['master_id'] : (int) $ev['id'];
		$start = ( new DateTime( '@' . (int) $ev['start_unix'] ) )->setTimezone( $tz );
		$when  = $start->format( 'D, M j' );
		if ( ! empty( $ev['all_day'] ) ) {
			$when .= ' · All day';
		} elseif ( empty( $ev['time_tbd'] ) ) {
			$when .= ' · ' . str_replace( ':00', '', $start->format( 'g:i a' ) );
		}
		$out .= '<li class="lis-saved-event">';
		$out .= '<div class="lis-saved-event-main"><a href="' . esc_url( $ev['permalink'] ) . '">' . esc_html( $ev['title'] ) . '</a>';
		$out .= '<span>' . esc_html( $when . ( ! empty( $ev['venue'] ) ? ' · ' . $ev['venue'] : '' ) ) . '</span></div>';
		$out .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$out .= '<input type="hidden" name="action" value="lis_events_unsave">';
		$out .= '<input type="hidden" name="event_id" value="' . esc_attr( $pid ) . '">';
		$out .= '<input type="hidden" name="redirect_to" value="' . esc_url( $back ) . '">';
		$out .= wp_nonce_field( 'lis_events_unsave_' . $pid, 'lis_events_unsave_nonce', false, false );
		$out .= '<button type="submit" class="lis-saved-event-remove" aria-label="' . esc_attr( 'Remove ' . $ev['title'] ) . '">Remove</button>';
		$out .= '</form></li>';
	}
	return $out . '</ul>';
}
