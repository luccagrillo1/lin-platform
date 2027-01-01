<?php
/**
 * Style the business listing archives (/listings/ and every listing category,
 * /listing-category/<slug>/) with `lin` instead of Astra's CSS (plan §8, step 4).
 *
 * Adds "listing-archive" to the `lin_blog_lists` option. themes/lin/inc/listing-archives.php
 * then adds the body class `lin-listing-archive` there and loads
 * assets/css/listing-archive.css: the Astra rules these pages rely on, so they
 * look the same once Astra's CSS is gone. The plugin's template still draws the
 * page (cards, search, sponsor, pagination); the listing order (Featured first)
 * is not touched. No post, term or listing changes.
 *
 * The option's value before `apply` is kept in `lin_mig_listing_archives_backup`.
 * `rollback apply` takes the view out again (other views stay as they are now)
 * and deletes that backup.
 *
 *   wp eval-file 2026-12-22-listing-archives.php                    dry run
 *   wp eval-file 2026-12-22-listing-archives.php apply
 *   wp eval-file 2026-12-22-listing-archives.php rollback [apply]   back to Astra's CSS only
 *
 * Needs 2026-12-22-activate-lin first, and a theme deploy with inc/listing-archives.php.
 * Preview first with ?lin_listing_archive=1 on staging. Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_LA_OPTION = 'lin_blog_lists';
const LIN_MIG_LA_BACKUP = 'lin_mig_listing_archives_backup';
const LIN_MIG_LA_VIEW   = 'listing-archive';

$lis_on    = (array) get_option( LIN_MIG_LA_OPTION, array() );
$lis_terms = wp_count_terms( array( 'taxonomy' => 'lis_listing_category', 'hide_empty' => false ) );
$lis_count = wp_count_posts( 'lis_listing' );
WP_CLI::log(
	'Site: ' . home_url() . '. ' . ( isset( $lis_count->publish ) ? (int) $lis_count->publish : 0 ) . ' published listings, '
	. ( is_wp_error( $lis_terms ) ? '?' : (int) $lis_terms ) . ' listing categories. '
	. 'Archive: ' . ( get_post_type_archive_link( 'lis_listing' ) ? get_post_type_archive_link( 'lis_listing' ) : 'none' ) . '. '
	. LIN_MIG_LA_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '.'
);

/** Write the option and read it back. */
function lin_mig_la_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_LA_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_LA_OPTION );
	}
	wp_cache_delete( LIN_MIG_LA_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_LA_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

if ( $lis_rollback ) {
	if ( ! in_array( LIN_MIG_LA_VIEW, $lis_on, true ) ) {
		WP_CLI::log( 'Nothing to roll back: the listing archives use Astra\'s CSS only here.' );
		if ( false !== get_option( LIN_MIG_LA_BACKUP, false ) ) {
			WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'delete the leftover backup option ' . LIN_MIG_LA_BACKUP . '.' );
			if ( $lis_apply ) {
				delete_option( LIN_MIG_LA_BACKUP );
			}
		}
		return;
	}
	$lis_backup = get_option( LIN_MIG_LA_BACKUP, false );
	WP_CLI::log( 'Backup from apply: ' . ( is_array( $lis_backup ) ? wp_json_encode( $lis_backup ) : 'none' ) . '.' );
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take "' . LIN_MIG_LA_VIEW . '" out of ' . LIN_MIG_LA_OPTION . ' (other views stay), and delete ' . LIN_MIG_LA_BACKUP . '.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_la_write( array_diff( $lis_on, array( LIN_MIG_LA_VIEW ) ) );
	delete_option( LIN_MIG_LA_BACKUP );
	WP_CLI::success( 'The listing archives use Astra\'s CSS only again.' );
	return;
}

if ( in_array( LIN_MIG_LA_VIEW, $lis_on, true ) ) {
	WP_CLI::log( 'Already done: the listing archives use lin\'s CSS.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
foreach ( array( 'inc/listing-archives.php', 'assets/css/listing-archive.css' ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::error( 'lin/' . $lis_file . ' is not on this site. Deploy the theme first.' );
	}
}
if ( ! function_exists( 'lin_listing_archive_on' ) ) {
	WP_CLI::error( 'lin_listing_archive_on() is not loaded: functions.php does not require inc/listing-archives.php yet.' );
}
if ( ! post_type_exists( 'lis_listing' ) ) {
	WP_CLI::error( 'The lis_listing post type is not registered. Is lis-directory active?' );
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'save ' . LIN_MIG_LA_OPTION . ' as it is now in ' . LIN_MIG_LA_BACKUP . ', then add "' . LIN_MIG_LA_VIEW . '", so /listings/ and the listing categories load assets/css/listing-archive.css.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
update_option(
	LIN_MIG_LA_BACKUP,
	array(
		'time'  => gmdate( 'c' ),
		'value' => $lis_on,
	),
	false
);
lin_mig_la_write( array_merge( $lis_on, array( LIN_MIG_LA_VIEW ) ) );
WP_CLI::success( 'The listing archives use lin\'s CSS now. Compare /listings/?nc=' . wp_rand() . ' and /listing-category/restaurants/ with production.' );
