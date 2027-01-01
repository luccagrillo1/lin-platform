<?php
/**
 * Event category pages (e.g. /event-category/performance-entertainment/) stop
 * depending on Astra's CSS (plan §8, step 4), like the organizer and venue
 * pages did in 2026-12-22-events.php.
 *
 * Adds "event-category" to the `lin_blog_lists` option.
 * themes/lin/inc/events.php then gives those pages the body class
 * `lin-event-category` and loads assets/css/event-term.css: Astra's base rules
 * the pages rely on, with the same values. The lis-events plugin still draws
 * the pages (templates/term-events.php); markup, words, links, title and
 * description don't change. No post, term or page content changes. The other
 * views in the option (event, event-term, news, ...) are left as they are.
 *
 *   wp eval-file 2026-12-22-event-categories.php                    dry run
 *   wp eval-file 2026-12-22-event-categories.php apply
 *   wp eval-file 2026-12-22-event-categories.php rollback [apply]   back to today
 *
 * Before applying, the option's current value is saved in
 * `lin_mig_event_categories_backup`; rollback takes the view out again (and
 * deletes that backup). Needs 2026-12-22-activate-lin first, and a theme
 * deploy with the event-category view in inc/events.php. Preview first with
 * ?lin_event_category=1 (staging and local hosts only). Only `apply` writes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_ECAT_OPTION = 'lin_blog_lists';
const LIN_MIG_ECAT_BACKUP = 'lin_mig_event_categories_backup';
const LIN_MIG_ECAT_VIEW   = 'event-category';

$lis_on = (array) get_option( LIN_MIG_ECAT_OPTION, array() );

WP_CLI::log(
	'Site: ' . home_url() . '. '
	. wp_count_terms( array( 'taxonomy' => 'lis_event_category' ) ) . ' event categories. '
	. LIN_MIG_ECAT_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '.'
);

/** Write the option and read it back. */
function lin_mig_ecat_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_ECAT_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_ECAT_OPTION );
	}
	wp_cache_delete( LIN_MIG_ECAT_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_ECAT_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

/** The busiest and an empty category page, to check after the change. */
function lin_mig_ecat_samples() {
	$out = array();
	foreach ( array( 'DESC', 'ASC' ) as $order ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'lis_event_category',
				'number'     => 1,
				'orderby'    => 'count',
				'order'      => $order,
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) && $terms ) {
			$link = get_term_link( $terms[0] );
			if ( ! is_wp_error( $link ) ) {
				$out[] = add_query_arg( 'nc', wp_rand(), $link );
			}
		}
	}
	return array_unique( $out );
}

$lis_has = in_array( LIN_MIG_ECAT_VIEW, $lis_on, true );

if ( $lis_rollback ) {
	if ( ! $lis_has ) {
		WP_CLI::log( 'Nothing to roll back: event category pages already use Astra\'s CSS here.' );
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take ' . LIN_MIG_ECAT_VIEW . ' out of ' . LIN_MIG_ECAT_OPTION . '.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_ecat_write( array_diff( $lis_on, array( LIN_MIG_ECAT_VIEW ) ) );
	delete_option( LIN_MIG_ECAT_BACKUP );
	WP_CLI::success( 'Back to today. Check: ' . implode( ' ', lin_mig_ecat_samples() ) );
	return;
}

if ( $lis_has ) {
	WP_CLI::log( 'Already done: event category pages carry lin\'s CSS.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
foreach ( array( 'inc/events.php', 'assets/css/event-term.css' ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::error( 'lin/' . $lis_file . ' is not on this site. Deploy the theme first.' );
	}
}
if ( ! function_exists( 'lin_events_view' ) ) {
	WP_CLI::error( 'inc/events.php is on the site but not loaded: add its require_once to functions.php and deploy.' );
}
// The deployed events.php must know the view, or the option does nothing.
$lis_events_src = (string) file_get_contents( get_theme_root() . '/lin/inc/events.php' );
if ( false === strpos( $lis_events_src, "'event-category'" ) ) {
	WP_CLI::error( 'The deployed lin/inc/events.php has no event-category view yet. Deploy the theme first.' );
}
if ( false === strpos( (string) file_get_contents( get_theme_root() . '/lin/assets/css/event-term.css' ), '.lin-event-category' ) ) {
	WP_CLI::error( 'The deployed lin/assets/css/event-term.css has no .lin-event-category rules yet. Deploy the theme first.' );
}
if ( file_exists( get_theme_root() . '/lin/taxonomy-lis_event_category.php' ) ) {
	WP_CLI::warning( 'lin/taxonomy-lis_event_category.php exists: the plugin already hands every visitor to it, whatever this script does.' );
}
if ( ! in_array( 'event-term', $lis_on, true ) ) {
	WP_CLI::log( 'Note: event-term (organizer and venue pages) is not on here. This script doesn\'t need it and doesn\'t change it.' );
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'save ' . LIN_MIG_ECAT_OPTION . ' in ' . LIN_MIG_ECAT_BACKUP . ', then add ' . LIN_MIG_ECAT_VIEW . ' to it.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
update_option( LIN_MIG_ECAT_BACKUP, array( 'value' => $lis_on, 'time' => gmdate( 'c' ) ), false );
lin_mig_ecat_write( array_merge( $lis_on, array( LIN_MIG_ECAT_VIEW ) ) );
WP_CLI::success( 'Event category pages carry lin\'s CSS now. Load each once, then compare with the baselines: ' . implode( ' ', lin_mig_ecat_samples() ) );
