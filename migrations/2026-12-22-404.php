<?php
/**
 * Draw the "page not found" page with the `lin` theme (plan §8).
 *
 * Adds "404" to the `lin_blog_lists` option. themes/lin/inc/posts.php then
 * uses templates/404.php instead of Astra's 404.php: the same heading, line
 * and search form. The status stays 404. No content changes.
 *
 *   wp eval-file 2026-12-22-404.php                    dry run
 *   wp eval-file 2026-12-22-404.php apply
 *   wp eval-file 2026-12-22-404.php rollback [apply]   back to Astra
 *
 * Needs 2026-12-22-activate-lin first, and a theme deploy with inc/posts.php.
 * Before applying on a site, preview a missing address there with ?lin_404=1
 * (staging and local hosts only). Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_404_OPTION = 'lin_blog_lists';
const LIN_MIG_404_VIEW   = '404';

$lis_on   = (array) get_option( LIN_MIG_404_OPTION, array() );
$lis_test = home_url( '/lin-404-check-' . wp_rand() . '/' );
WP_CLI::log( 'Site: ' . home_url() . '. ' . LIN_MIG_404_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '.' );

/** Write the option and read it back. */
function lin_mig_404_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_404_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_404_OPTION );
	}
	wp_cache_delete( LIN_MIG_404_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_404_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

if ( $lis_rollback ) {
	if ( ! in_array( LIN_MIG_404_VIEW, $lis_on, true ) ) {
		WP_CLI::log( 'Nothing to roll back: the 404 page already uses Astra here.' );
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take "404" out of ' . LIN_MIG_404_OPTION . ', so Astra draws the 404 page again.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_404_write( array_diff( $lis_on, array( LIN_MIG_404_VIEW ) ) );
	WP_CLI::success( 'Astra draws the 404 page again. Load ' . $lis_test . ' to check.' );
	return;
}

if ( in_array( LIN_MIG_404_VIEW, $lis_on, true ) ) {
	WP_CLI::log( 'Already done: the 404 page uses lin.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
foreach ( array( 'templates/404.php', 'inc/posts.php', 'assets/css/404.css' ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::error( 'lin/' . $lis_file . ' is not on this site. Deploy the theme first.' );
	}
}
if ( file_exists( get_theme_root() . '/lin/404.php' ) ) {
	WP_CLI::warning( 'lin/404.php exists: WordPress already uses it for every visitor, whatever this script does.' );
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'add "404" to ' . LIN_MIG_404_OPTION . ', so lin draws the 404 page (templates/404.php).' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
lin_mig_404_write( array_merge( $lis_on, array( LIN_MIG_404_VIEW ) ) );
WP_CLI::success( 'The 404 page uses lin now. Load ' . $lis_test . ' once (it should answer 404), then compare it with the baseline.' );
