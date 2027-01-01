<?php
/**
 * Draw News (/all-posts/, the Posts page) with the `lin` theme (plan §8).
 *
 * Adds "news" to the `lin_blog_lists` option. themes/lin/inc/news.php then
 * uses templates/news.php for the Posts page instead of Astra's index.php.
 * Same posts, words, links and look; the hidden H1 that Code Snippet #77
 * prints comes from the template instead (the snippet's hook doesn't run
 * there, so it is printed once). No post or page content changes.
 *
 *   wp eval-file 2026-12-22-news.php                    dry run
 *   wp eval-file 2026-12-22-news.php apply
 *   wp eval-file 2026-12-22-news.php rollback [apply]   back to Astra's list
 *
 * Needs 2026-12-22-activate-lin first, and a theme deploy with inc/news.php.
 * Before applying on a site, preview the page there with ?lin_news=1 (staging
 * and local hosts only). Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_NEWS_OPTION = 'lin_blog_lists';
const LIN_MIG_NEWS_VIEW   = 'news';

$lis_on      = (array) get_option( LIN_MIG_NEWS_OPTION, array() );
$lis_posts   = (int) get_option( 'page_for_posts' );
$lis_front   = get_option( 'show_on_front' );
$lis_snippet = '';
global $wpdb;
$lis_table = $wpdb->prefix . 'snippets';
if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lis_table ) ) === $lis_table ) {
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the prefix.
	$lis_snippet = (string) $wpdb->get_var( "SELECT CONCAT(active, ' ', name) FROM {$lis_table} WHERE id = 77" );
}

WP_CLI::log(
	'Site: ' . home_url() . '. Posts page #' . $lis_posts . ' (' . ( $lis_posts ? get_permalink( $lis_posts ) : 'none' ) . '), show_on_front "' . $lis_front . '". '
	. LIN_MIG_NEWS_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '. Snippet #77: ' . ( '' !== $lis_snippet ? '"' . $lis_snippet . '" (1 = active)' : 'not found' ) . '.'
);

/** Write the option and read it back. */
function lin_mig_news_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_NEWS_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_NEWS_OPTION );
	}
	wp_cache_delete( LIN_MIG_NEWS_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_NEWS_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

if ( $lis_rollback ) {
	if ( ! in_array( LIN_MIG_NEWS_VIEW, $lis_on, true ) ) {
		WP_CLI::log( 'Nothing to roll back: News already uses Astra here.' );
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take "news" out of ' . LIN_MIG_NEWS_OPTION . ', so Astra draws /all-posts/ again.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_news_write( array_diff( $lis_on, array( LIN_MIG_NEWS_VIEW ) ) );
	WP_CLI::success( 'Astra draws News again. Load /all-posts/?nc=' . wp_rand() . ' to check.' );
	return;
}

if ( in_array( LIN_MIG_NEWS_VIEW, $lis_on, true ) ) {
	WP_CLI::log( 'Already done: News uses lin.' );
	return;
}
if ( 'page' !== $lis_front || ! $lis_posts || 'page' !== get_post_type( $lis_posts ) ) {
	WP_CLI::error( 'This site has no Posts page (Settings > Reading), so there is nothing for this script to switch.' );
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
foreach ( array( 'templates/news.php', 'inc/news.php', 'assets/css/news.css' ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::error( 'lin/' . $lis_file . ' is not on this site. Deploy the theme first.' );
	}
}
if ( '' === $lis_snippet || 0 !== strpos( $lis_snippet, '1 ' ) ) {
	WP_CLI::warning( 'Snippet #77 is not active here. The lin template prints its H1 anyway; check the H1 after applying.' );
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'add "news" to ' . LIN_MIG_NEWS_OPTION . ', so lin draws ' . get_permalink( $lis_posts ) . ' (templates/news.php).' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
lin_mig_news_write( array_merge( $lis_on, array( LIN_MIG_NEWS_VIEW ) ) );
WP_CLI::success( 'News uses lin now. Load /all-posts/?nc=' . wp_rand() . ' once, then compare it with the baseline.' );
