<?php
/**
 * Draw the post archives (category, author and date pages, e.g.
 * /category/sandpoint-brief/, /author/pinecone/, /2026/12/) with `lin` (plan §8).
 *
 * Adds "archives" to the `lin_blog_lists` option. themes/lin/inc/news.php then
 * uses templates/news.php there instead of Astra's archive.php: the same
 * heading (name, description, author picture and bio), cards and pages.
 * Listing, event and job archives are not touched (they have their own
 * templates). No post, term or user changes.
 *
 *   wp eval-file 2026-12-22-post-archives.php                    dry run
 *   wp eval-file 2026-12-22-post-archives.php apply
 *   wp eval-file 2026-12-22-post-archives.php rollback [apply]   back to Astra
 *
 * Needs 2026-12-22-activate-lin first, and a theme deploy with inc/news.php.
 * Preview first with ?lin_news=1 on staging. Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_PA_OPTION = 'lin_blog_lists';
const LIN_MIG_PA_VIEW   = 'archives';

$lis_on = (array) get_option( LIN_MIG_PA_OPTION, array() );
WP_CLI::log(
	'Site: ' . home_url() . '. ' . wp_count_posts( 'post' )->publish . ' published posts in ' . wp_count_terms( array( 'taxonomy' => 'category', 'hide_empty' => true ) ) . ' categories. '
	. LIN_MIG_PA_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '.'
);

/** Write the option and read it back. */
function lin_mig_pa_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_PA_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_PA_OPTION );
	}
	wp_cache_delete( LIN_MIG_PA_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_PA_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

if ( $lis_rollback ) {
	if ( ! in_array( LIN_MIG_PA_VIEW, $lis_on, true ) ) {
		WP_CLI::log( 'Nothing to roll back: the post archives already use Astra here.' );
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take "archives" out of ' . LIN_MIG_PA_OPTION . ', so Astra draws them again.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_pa_write( array_diff( $lis_on, array( LIN_MIG_PA_VIEW ) ) );
	WP_CLI::success( 'Astra draws the post archives again.' );
	return;
}

if ( in_array( LIN_MIG_PA_VIEW, $lis_on, true ) ) {
	WP_CLI::log( 'Already done: the post archives use lin.' );
	return;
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
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'add "archives" to ' . LIN_MIG_PA_OPTION . ', so lin draws category, author and date archives (templates/news.php).' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
lin_mig_pa_write( array_merge( $lis_on, array( LIN_MIG_PA_VIEW ) ) );
WP_CLI::success( 'The post archives use lin now. Compare /category/sandpoint-brief/?nc=' . wp_rand() . ' with production.' );
