<?php
/**
 * Style the site search results page (/?s=…) with the `lin` theme (plan §8).
 *
 * Adds "search" to the `lin_blog_lists` option. themes/lin/inc/search.php then
 * adds body class `lin-search` and loads assets/css/search.css on the LIS
 * Directory results page (plugins/lis-directory/templates/site-search.php):
 * the rules the page takes from Astra's CSS and Code Snippet #68 today, so it
 * looks the same once those go. Same template, words, links and robots
 * (noindex stays). No post, page, snippet or plugin setting changes.
 *
 *   wp eval-file 2026-12-22-search.php                    dry run
 *   wp eval-file 2026-12-22-search.php apply
 *   wp eval-file 2026-12-22-search.php rollback [apply]   back to Astra's CSS only
 *
 * `apply` first saves the option as it was in `lin_mig_search_backup`;
 * `rollback apply` takes "search" out again and deletes that backup (other
 * views in the option, added since, are kept).
 *
 * Needs 2026-12-22-activate-lin first, and a theme deploy with inc/search.php.
 * Before applying on a site, preview /?s=coffee&lin_search=1 there (staging and
 * local hosts only). Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_SEARCH_OPTION = 'lin_blog_lists';
const LIN_MIG_SEARCH_VIEW   = 'search';
const LIN_MIG_SEARCH_BACKUP = 'lin_mig_search_backup';

$lis_on     = (array) get_option( LIN_MIG_SEARCH_OPTION, array() );
$lis_switch = (string) get_option( 'lis_directory_site_search', '1' );
$lis_test   = add_query_arg(
	array(
		's'  => 'coffee',
		'nc' => wp_rand(),
	),
	home_url( '/' )
);

WP_CLI::log(
	'Site: ' . home_url() . '. ' . LIN_MIG_SEARCH_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '. '
	. 'LIS site search: ' . ( '0' !== $lis_switch ? 'on' : 'off' ) . '. '
	. 'Backup option: ' . ( false === get_option( LIN_MIG_SEARCH_BACKUP, false ) ? 'none' : 'present' ) . '.'
);

/** Write the option and read it back. */
function lin_mig_search_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_SEARCH_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_SEARCH_OPTION );
	}
	wp_cache_delete( LIN_MIG_SEARCH_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_SEARCH_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

if ( $lis_rollback ) {
	if ( ! in_array( LIN_MIG_SEARCH_VIEW, $lis_on, true ) ) {
		WP_CLI::log( 'Nothing to roll back: the search page already has no lin CSS here.' );
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take "search" out of ' . LIN_MIG_SEARCH_OPTION . ' and delete ' . LIN_MIG_SEARCH_BACKUP . ', so the search page loads without lin\'s search.css again.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_search_write( array_diff( $lis_on, array( LIN_MIG_SEARCH_VIEW ) ) );
	delete_option( LIN_MIG_SEARCH_BACKUP );
	WP_CLI::success( 'The search page is back to Astra\'s CSS only. Load ' . $lis_test . ' to check.' );
	return;
}

if ( in_array( LIN_MIG_SEARCH_VIEW, $lis_on, true ) ) {
	WP_CLI::log( 'Already done: the search page uses lin\'s CSS.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
foreach ( array( 'inc/search.php', 'assets/css/search.css' ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::error( 'lin/' . $lis_file . ' is not on this site. Deploy the theme first.' );
	}
}
if ( file_exists( get_theme_root() . '/lin/search.php' ) ) {
	WP_CLI::warning( 'lin/search.php exists: WordPress uses it whenever the LIS site search is off, whatever this script does.' );
}
if ( ! function_exists( 'lis_directory_site_search_is_results' ) ) {
	WP_CLI::warning( 'LIS Directory\'s site search is not loaded here, so the "search" view has nothing to style.' );
} elseif ( '0' === $lis_switch ) {
	WP_CLI::warning( 'LIS site search is switched off here: Astra\'s search.php draws search results, and lin\'s CSS stays unused until it is on again.' );
}

WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'save ' . LIN_MIG_SEARCH_OPTION . ' to ' . LIN_MIG_SEARCH_BACKUP . ', then add "search" to it, so the search results page loads lin\'s search.css (body class lin-search).' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
update_option(
	LIN_MIG_SEARCH_BACKUP,
	array(
		'time'                => time(),
		LIN_MIG_SEARCH_OPTION => $lis_on,
	),
	false
);
lin_mig_search_write( array_merge( $lis_on, array( LIN_MIG_SEARCH_VIEW ) ) );
WP_CLI::success( 'The search page uses lin\'s CSS now. Load ' . $lis_test . ' once, then compare it with the baseline.' );
