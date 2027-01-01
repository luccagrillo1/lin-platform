<?php
/**
 * Single real-estate listings (For Rent / For Sale `lis_listing`s) take
 * Astra's few CSS rules from lin (plan §8).
 *
 * Adds "listing-real-estate" to the `lin_blog_lists` option. themes/lin/inc/real-estate-listings.php
 * then adds the body class `lin-listing-re` and loads
 * assets/css/single-real-estate.css on those pages. The page is still the
 * LIS Directory plugin's template; same markup, words, links and look.
 * Ordinary listings, events, jobs and posts are not touched. No post,
 * listing or page content changes.
 *
 *   wp eval-file 2026-12-22-real-estate-listings.php                    dry run
 *   wp eval-file 2026-12-22-real-estate-listings.php apply
 *   wp eval-file 2026-12-22-real-estate-listings.php rollback [apply]   back to before
 *
 * `apply` saves the option's earlier value in lin_mig_2026_12_22_real_estate_listings_before;
 * `rollback apply` takes the view out again and deletes that backup.
 *
 * Needs 2026-12-22-activate-lin first, and a theme deploy with
 * inc/real-estate-listings.php. Before applying on a site, preview a
 * real-estate listing there with ?lin_listing_re=1 (staging and local hosts
 * only). Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_RE_OPTION = 'lin_blog_lists';
const LIN_MIG_RE_VIEW   = 'listing-real-estate';
const LIN_MIG_RE_BACKUP = 'lin_mig_2026_12_22_real_estate_listings_before';

$lis_on = (array) get_option( LIN_MIG_RE_OPTION, array() );

// Published real-estate listings, to name one to check.
$lis_listings = get_posts(
	array(
		'post_type'   => 'lis_listing',
		'post_status' => 'publish',
		'numberposts' => -1,
		'fields'      => 'ids',
		'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One-off script.
			array(
				'key'     => '_lis_listing_type',
				'value'   => array( 'real-estate-rent', 'real-estate-sale' ),
				'compare' => 'IN',
			),
		),
	)
);
$lis_sample = $lis_listings ? get_permalink( $lis_listings[0] ) : '';

WP_CLI::log(
	'Site: ' . home_url() . '. ' . count( $lis_listings ) . ' published real-estate listings. '
	. LIN_MIG_RE_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '. '
	. 'Backup option: ' . ( false === get_option( LIN_MIG_RE_BACKUP ) ? 'none' : 'present' ) . '.'
);

/** Write the option and read it back. */
function lin_mig_re_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_RE_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_RE_OPTION );
	}
	wp_cache_delete( LIN_MIG_RE_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_RE_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

$lis_check = $lis_sample ? ' Load ' . add_query_arg( 'nc', wp_rand(), $lis_sample ) . ' to check.' : ' No published real-estate listing to check yet.';

if ( $lis_rollback ) {
	if ( ! in_array( LIN_MIG_RE_VIEW, $lis_on, true ) ) {
		WP_CLI::log( 'Nothing to roll back: real-estate listings already go without lin\'s CSS here.' );
		if ( $lis_apply ) {
			delete_option( LIN_MIG_RE_BACKUP );
		}
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take "' . LIN_MIG_RE_VIEW . '" out of ' . LIN_MIG_RE_OPTION . ' (other views stay), and delete the backup option.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_re_write( array_diff( $lis_on, array( LIN_MIG_RE_VIEW ) ) );
	delete_option( LIN_MIG_RE_BACKUP );
	WP_CLI::success( 'Real-estate listings are back to Astra\'s CSS only.' . $lis_check );
	return;
}

if ( in_array( LIN_MIG_RE_VIEW, $lis_on, true ) ) {
	WP_CLI::log( 'Already done: real-estate listings use lin.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! function_exists( 'lis_directory_is_real_estate_listing' ) ) {
	$lis_apply ? WP_CLI::error( 'LIS Directory (with real-estate listings) is not active.' ) : WP_CLI::warning( 'LIS Directory (with real-estate listings) is not active, so "apply" would stop here.' );
}
foreach ( array( 'inc/real-estate-listings.php', 'assets/css/single-real-estate.css' ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::error( 'lin/' . $lis_file . ' is not on this site. Deploy the theme first.' );
	}
}
if ( file_exists( get_theme_root() . '/lin/single-lis_listing-real-estate.php' ) ) {
	WP_CLI::warning( 'lin/single-lis_listing-real-estate.php exists: the plugin already uses it for every visitor, whatever this script does.' );
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'save ' . LIN_MIG_RE_OPTION . ' in ' . LIN_MIG_RE_BACKUP . ', then add "' . LIN_MIG_RE_VIEW . '" to it, so real-estate listings get body class lin-listing-re and single-real-estate.css.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
update_option( LIN_MIG_RE_BACKUP, array( 'option' => $lis_on, 'time' => gmdate( 'c' ) ), false );
lin_mig_re_write( array_merge( $lis_on, array( LIN_MIG_RE_VIEW ) ) );
WP_CLI::success( 'Real-estate listings use lin now.' . $lis_check . ' Compare it with ?lin_listing_re=0 on staging.' );
