<?php
/**
 * Single events (e.g. /events/tween-cooking-club/) and the organizer and venue
 * pages (e.g. /organizer/sandi/, /venue/barrel-33/) stop depending on Astra's
 * CSS (plan §8, step 4).
 *
 * Adds "event" and "event-term" to the `lin_blog_lists` option.
 * themes/lin/inc/events.php then gives those pages the body class `lin-event`
 * or `lin-event-term` and loads assets/css/single-event.css or event-term.css:
 * Astra's base rules the pages rely on, with the same values. The lis-events
 * plugin still draws the pages; markup, words, links and the Event schema
 * don't change. No post, term or page content changes.
 *
 *   wp eval-file 2026-12-22-events.php                    dry run
 *   wp eval-file 2026-12-22-events.php apply
 *   wp eval-file 2026-12-22-events.php rollback [apply]   back to today
 *
 * Before applying, the option's current value is saved in
 * `lin_mig_events_backup`; rollback takes the two views out again (and
 * deletes that backup). Needs 2026-12-22-activate-lin first, and a theme
 * deploy with inc/events.php. Preview first with ?lin_event=1 and
 * ?lin_event_term=1 (staging and local hosts only). Only `apply` writes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_EV_OPTION = 'lin_blog_lists';
const LIN_MIG_EV_BACKUP = 'lin_mig_events_backup';
const LIN_MIG_EV_VIEWS  = array( 'event', 'event-term' );

$lis_on = (array) get_option( LIN_MIG_EV_OPTION, array() );

WP_CLI::log(
	'Site: ' . home_url() . '. ' . wp_count_posts( 'lis_event' )->publish . ' published events, '
	. wp_count_terms( array( 'taxonomy' => 'lis_event_organizer' ) ) . ' organizers, '
	. wp_count_terms( array( 'taxonomy' => 'lis_event_venue' ) ) . ' venues. '
	. LIN_MIG_EV_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '.'
);

/** Write the option and read it back. */
function lin_mig_ev_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_EV_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_EV_OPTION );
	}
	wp_cache_delete( LIN_MIG_EV_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_EV_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

/** One sample address per view, to check after the change. */
function lin_mig_ev_samples() {
	$out   = array();
	$event = get_posts(
		array(
			'post_type'   => 'lis_event',
			'post_status' => 'publish',
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	if ( $event ) {
		$out[] = get_permalink( $event[0] );
	}
	foreach ( array( 'lis_event_organizer', 'lis_event_venue' ) as $tax ) {
		$terms = get_terms(
			array(
				'taxonomy' => $tax,
				'number'   => 1,
				'orderby'  => 'count',
				'order'    => 'DESC',
			)
		);
		if ( ! is_wp_error( $terms ) && $terms ) {
			$link = get_term_link( $terms[0] );
			if ( ! is_wp_error( $link ) ) {
				$out[] = $link;
			}
		}
	}
	return array_map(
		static function ( $url ) {
			return add_query_arg( 'nc', wp_rand(), $url );
		},
		$out
	);
}

$lis_have = array_values( array_intersect( LIN_MIG_EV_VIEWS, $lis_on ) );

if ( $lis_rollback ) {
	if ( ! $lis_have ) {
		WP_CLI::log( 'Nothing to roll back: events and organizer/venue pages already use Astra\'s CSS here.' );
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take ' . implode( ', ', $lis_have ) . ' out of ' . LIN_MIG_EV_OPTION . '.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_ev_write( array_diff( $lis_on, LIN_MIG_EV_VIEWS ) );
	delete_option( LIN_MIG_EV_BACKUP );
	WP_CLI::success( 'Back to today. Check: ' . implode( ' ', lin_mig_ev_samples() ) );
	return;
}

$lis_missing = array_values( array_diff( LIN_MIG_EV_VIEWS, $lis_on ) );
if ( ! $lis_missing ) {
	WP_CLI::log( 'Already done: events and organizer/venue pages carry lin\'s CSS.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
foreach ( array( 'inc/events.php', 'assets/css/single-event.css', 'assets/css/event-term.css' ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::error( 'lin/' . $lis_file . ' is not on this site. Deploy the theme first.' );
	}
}
if ( ! function_exists( 'lin_events_view' ) ) {
	WP_CLI::error( 'inc/events.php is on the site but not loaded: add its require_once to functions.php and deploy.' );
}
foreach ( array( 'single-lis_event.php', 'taxonomy-lis_event_organizer.php', 'taxonomy-lis_event_venue.php' ) as $lis_file ) {
	if ( file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::warning( 'lin/' . $lis_file . ' exists: the plugin already hands every visitor to it, whatever this script does.' );
	}
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'save ' . LIN_MIG_EV_OPTION . ' in ' . LIN_MIG_EV_BACKUP . ', then add ' . implode( ', ', $lis_missing ) . ' to it.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
update_option( LIN_MIG_EV_BACKUP, array( 'value' => $lis_on, 'time' => gmdate( 'c' ) ), false );
lin_mig_ev_write( array_merge( $lis_on, $lis_missing ) );
WP_CLI::success( 'Events and organizer/venue pages carry lin\'s CSS now. Load each once, then compare with the baselines: ' . implode( ' ', lin_mig_ev_samples() ) );
