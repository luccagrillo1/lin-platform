<?php
/**
 * Draw single business listings (e.g. /listings/headlights-by-lily/) with
 * lin's parts instead of Astra's (plan §8).
 *
 * Adds "listing" to the `lin_blog_lists` option. themes/lin/inc/listings.php
 * then loads templates/comments-listing.php for the Reviews section instead
 * of Astra's comments.php, adds body class `lin-listing`, and loads
 * assets/css/single-listing.css (the Astra and Code Snippets rules the page
 * relies on). Same markup, words, links and look. The page itself stays the
 * LIS Directory plugin's single-listing.php; the header and footer are their
 * own switch. Real-estate listings are not touched. No post, comment or
 * listing content changes.
 *
 *   wp eval-file 2026-12-22-single-listings.php                    dry run
 *   wp eval-file 2026-12-22-single-listings.php apply
 *   wp eval-file 2026-12-22-single-listings.php rollback [apply]   back to Astra
 *
 * `apply` keeps the option's earlier value in `lin_mig_single_listings_backup`;
 * `rollback apply` takes "listing" out again (other views stay as they are now)
 * and deletes that backup.
 *
 * Needs 2026-12-22-activate-lin first, and a theme deploy with inc/listings.php.
 * Before applying on a site, preview a listing there with ?lin_listing=1
 * (staging and local hosts only). Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_SL_OPTION = 'lin_blog_lists';
const LIN_MIG_SL_BACKUP = 'lin_mig_single_listings_backup';
const LIN_MIG_SL_VIEW   = 'listing';

$lis_on     = (array) get_option( LIN_MIG_SL_OPTION, array() );
$lis_backup = get_option( LIN_MIG_SL_BACKUP, null );

WP_CLI::log(
	'Site: ' . home_url() . '. ' . wp_count_posts( 'lis_listing' )->publish . ' published listings. '
	. LIN_MIG_SL_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '. '
	. 'Backup: ' . ( is_array( $lis_backup ) ? 'kept ' . ( isset( $lis_backup['at'] ) ? $lis_backup['at'] : '' ) . ', was ' . ( empty( $lis_backup['before'] ) ? 'empty' : implode( ', ', (array) $lis_backup['before'] ) ) : 'none' ) . '.'
);

/** Write the option and read it back. */
function lin_mig_sl_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_SL_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_SL_OPTION );
	}
	wp_cache_delete( LIN_MIG_SL_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_SL_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

// A sample business listing (not real estate) to check after the switch.
$lis_sample = home_url( '/' );
foreach ( get_posts(
	array(
		'post_type'   => 'lis_listing',
		'post_status' => 'publish',
		'numberposts' => 20,
		'fields'      => 'ids',
	)
) as $lis_id ) {
	if ( ! ( function_exists( 'lis_directory_is_real_estate_listing' ) && lis_directory_is_real_estate_listing( $lis_id ) ) ) {
		$lis_sample = get_permalink( $lis_id );
		break;
	}
}

if ( $lis_rollback ) {
	if ( ! in_array( LIN_MIG_SL_VIEW, $lis_on, true ) ) {
		WP_CLI::log( 'Nothing to roll back: single listings already use Astra\'s parts here.' );
		if ( is_array( $lis_backup ) && $lis_apply ) {
			delete_option( LIN_MIG_SL_BACKUP );
			WP_CLI::log( 'Deleted the leftover backup option.' );
		}
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take "listing" out of ' . LIN_MIG_SL_OPTION . ', so single listings use Astra\'s comments.php again, and delete ' . LIN_MIG_SL_BACKUP . '.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_sl_write( array_diff( $lis_on, array( LIN_MIG_SL_VIEW ) ) );
	delete_option( LIN_MIG_SL_BACKUP );
	WP_CLI::success( 'Single listings use Astra\'s parts again. Load ' . add_query_arg( 'nc', wp_rand(), $lis_sample ) . ' to check.' );
	return;
}

if ( in_array( LIN_MIG_SL_VIEW, $lis_on, true ) ) {
	WP_CLI::log( 'Already done: single listings use lin.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
foreach ( array( 'inc/listings.php', 'templates/comments-listing.php', 'assets/css/single-listing.css' ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::error( 'lin/' . $lis_file . ' is not on this site. Deploy the theme first.' );
	}
}
if ( ! function_exists( 'lin_listing_on' ) ) {
	WP_CLI::error( 'lin_listing_on() is not loaded: add require_once __DIR__ . \'/inc/listings.php\'; to themes/lin/functions.php and deploy.' );
}
foreach ( array( 'single-lis_listing.php', 'comments.php' ) as $lis_file ) {
	if ( file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::warning( 'lin/' . $lis_file . ' exists: it is already used for every visitor, whatever this script does.' );
	}
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'keep ' . LIN_MIG_SL_OPTION . ' as it is now in ' . LIN_MIG_SL_BACKUP . ', then add "listing" to it, so single listings use lin\'s reviews file and CSS.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
update_option(
	LIN_MIG_SL_BACKUP,
	array(
		'before' => $lis_on,
		'at'     => gmdate( 'c' ),
	),
	false
);
lin_mig_sl_write( array_merge( $lis_on, array( LIN_MIG_SL_VIEW ) ) );
WP_CLI::success( 'Single listings use lin now. Load ' . add_query_arg( 'nc', wp_rand(), $lis_sample ) . ' once, then compare it with the baseline.' );
