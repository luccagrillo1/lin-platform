<?php
/**
 * Draw single blog posts (e.g. /sandpoint-brief-week-of-dec-14-2026/) and
 * their comments with the `lin` theme (plan §8).
 *
 * Adds "single" to the `lin_blog_lists` option. themes/lin/inc/posts.php then
 * uses templates/single-post.php (and templates/comments-post.php for the
 * comments) instead of Astra's single.php and comments.php, for posts only.
 * Same markup, words, links and look: Code Snippets #46 and #64 keep styling
 * it, and lin carries their rules too (Brief posts still hide the author).
 * Single listings, events, jobs and pages are not touched; listing reviews
 * keep Astra's comments.php. No post, comment or page content changes.
 *
 *   wp eval-file 2026-12-22-single-posts.php                    dry run
 *   wp eval-file 2026-12-22-single-posts.php apply
 *   wp eval-file 2026-12-22-single-posts.php rollback [apply]   back to Astra
 *
 * Needs 2026-12-22-activate-lin first, and a theme deploy with inc/posts.php.
 * Before applying on a site, preview a post there with ?lin_single=1 (staging
 * and local hosts only). Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_SP_OPTION = 'lin_blog_lists';
const LIN_MIG_SP_VIEW   = 'single';

$lis_on       = (array) get_option( LIN_MIG_SP_OPTION, array() );
$lis_snippets = array();
global $wpdb;
$lis_table = $wpdb->prefix . 'snippets';
if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lis_table ) ) === $lis_table ) {
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the prefix.
	foreach ( (array) $wpdb->get_results( "SELECT id, active FROM {$lis_table} WHERE id IN (46, 64)" ) as $lis_row ) {
		$lis_snippets[ (int) $lis_row->id ] = (int) $lis_row->active;
	}
}
$lis_snip_text = static function ( $id ) use ( $lis_snippets ) {
	return '#' . $id . ' ' . ( isset( $lis_snippets[ $id ] ) ? ( $lis_snippets[ $id ] ? 'active' : 'inactive' ) : 'not found' );
};

WP_CLI::log(
	'Site: ' . home_url() . '. ' . wp_count_posts( 'post' )->publish . ' published posts. '
	. LIN_MIG_SP_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '. Snippets ' . $lis_snip_text( 46 ) . ', ' . $lis_snip_text( 64 ) . '.'
);

/** Write the option and read it back. */
function lin_mig_sp_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_SP_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_SP_OPTION );
	}
	wp_cache_delete( LIN_MIG_SP_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_SP_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

$lis_sample = get_posts(
	array(
		'post_type'   => 'post',
		'post_status' => 'publish',
		'numberposts' => 1,
		'fields'      => 'ids',
	)
);
$lis_sample = $lis_sample ? get_permalink( $lis_sample[0] ) : home_url( '/' );

if ( $lis_rollback ) {
	if ( ! in_array( LIN_MIG_SP_VIEW, $lis_on, true ) ) {
		WP_CLI::log( 'Nothing to roll back: single posts already use Astra here.' );
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take "single" out of ' . LIN_MIG_SP_OPTION . ', so Astra draws single posts again.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_sp_write( array_diff( $lis_on, array( LIN_MIG_SP_VIEW ) ) );
	WP_CLI::success( 'Astra draws single posts again. Load ' . add_query_arg( 'nc', wp_rand(), $lis_sample ) . ' to check.' );
	return;
}

if ( in_array( LIN_MIG_SP_VIEW, $lis_on, true ) ) {
	WP_CLI::log( 'Already done: single posts use lin.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
foreach ( array( 'templates/single-post.php', 'templates/comments-post.php', 'inc/posts.php', 'assets/css/single-post.css' ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::error( 'lin/' . $lis_file . ' is not on this site. Deploy the theme first.' );
	}
}
foreach ( array( 'single.php', 'comments.php' ) as $lis_file ) {
	if ( file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::warning( 'lin/' . $lis_file . ' exists: WordPress already uses it for every visitor, whatever this script does.' );
	}
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'add "single" to ' . LIN_MIG_SP_OPTION . ', so lin draws single posts and their comments (templates/single-post.php).' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
lin_mig_sp_write( array_merge( $lis_on, array( LIN_MIG_SP_VIEW ) ) );
WP_CLI::success( 'Single posts use lin now. Load ' . add_query_arg( 'nc', wp_rand(), $lis_sample ) . ' once, then compare it with the baseline.' );
