<?php
/**
 * Home hero photo looks soft on large Retina screens (2026-12-21, Lucca).
 *
 * The hero fills the window, so on a tall window the photo is scaled to cover
 * by height: the 1536 / 1600 px files end up about 2x enlarged on a 2x screen.
 * This copies in a 3200 px WebP of the original upload (attachment 3985,
 * Guardians-at-sunset.jpg; file in migrations/assets/) and adds one CSS rule to the Home page that uses it
 * only from 768 px wide on high-density screens. Phones and 1x screens keep the
 * smaller files. The scroll layer .lis-hero-photo inherits the hero's
 * background, so it picks up the same file.
 *
 *   wp eval-file 2026-12-21-home-hero-2x.php                 dry run
 *   wp eval-file 2026-12-21-home-hero-2x.php apply
 *   wp eval-file 2026-12-21-home-hero-2x.php rollback [apply] (CSS out; the file stays)
 *
 * Page content is written directly (not wp_update_post): from WP-CLI kses would
 * strip the page's <script> and <style>. A revision is saved first.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

$lis_up     = wp_upload_dir( '2026/12' );
$lis_file   = trailingslashit( $lis_up['path'] ) . 'lis-guardians-sunset-3200.webp';
$lis_url    = wp_make_link_relative( trailingslashit( $lis_up['url'] ) . 'lis-guardians-sunset-3200.webp' );
$lis_anchor = 'html.lis-sheet .uagb-block-494c42c4{overflow:hidden!important;isolation:isolate}';
$lis_rule   = "\n/* lis-hero-2x (2026-12-21): a 3200 px photo for large high-density screens, so the cover-by-height crop isn't stretched. */\n"
	. '@media (min-width:768px) and (min-resolution:1.5dppx){.wp-block-uagb-container.uagb-block-494c42c4{background-image:url(' . $lis_url . ')!important}}';

$lis_home = (int) get_option( 'page_on_front' );
$lis_post = $lis_home ? get_post( $lis_home ) : null;
if ( ! $lis_post ) {
	WP_CLI::error( 'No front page set.' );
}
$lis_has_rule = false !== strpos( $lis_post->post_content, 'lis-hero-2x (2026-12-21)' );

if ( $lis_rollback ) {
	if ( ! $lis_has_rule ) {
		WP_CLI::log( 'Rule not on the page: nothing to roll back.' );
		return;
	}
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: would take the rule out. Run with "rollback apply".' );
		return;
	}
	$lis_new = str_replace( $lis_rule, '', $lis_post->post_content );
} else {
	// 1. The file. Made on a Mac from the original (7679x5119 is too big for the
	// server's GD): cwebp -q 72 -m 6 -resize 3200 0 -metadata none. Copy
	// assets/lis-guardians-sunset-3200.webp next to this script before running.
	$lis_asset = __DIR__ . '/assets/lis-guardians-sunset-3200.webp';
	if ( ! file_exists( $lis_file ) ) {
		if ( ! file_exists( $lis_asset ) ) {
			WP_CLI::error( 'Missing ' . $lis_asset . ' (copy migrations/assets/ alongside the script).' );
		}
		if ( $lis_apply ) {
			wp_mkdir_p( dirname( $lis_file ) );
			if ( ! copy( $lis_asset, $lis_file ) ) {
				WP_CLI::error( 'Could not copy the photo into uploads.' );
			}
			WP_CLI::log( sprintf( 'Copied %s (%d KB).', $lis_url, round( filesize( $lis_file ) / 1024 ) ) );
		} else {
			WP_CLI::log( sprintf( 'Would copy %s (%d KB).', $lis_url, round( filesize( $lis_asset ) / 1024 ) ) );
		}
	} else {
		WP_CLI::log( sprintf( 'File already there: %s (%d KB).', $lis_url, round( filesize( $lis_file ) / 1024 ) ) );
	}
	// 2. The CSS rule.
	if ( $lis_has_rule ) {
		WP_CLI::log( 'Rule already on the page.' );
		return;
	}
	if ( 1 !== substr_count( $lis_post->post_content, $lis_anchor ) ) {
		WP_CLI::warning( 'Home page CSS anchor not found exactly once; rule not added.' );
		return;
	}
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Would add the rule after the hero sheet CSS. Dry run: nothing changed.' );
		return;
	}
	$lis_new = str_replace( $lis_anchor, $lis_anchor . $lis_rule, $lis_post->post_content );
}

wp_save_post_revision( $lis_home );
global $wpdb;
if ( false === $wpdb->update( $wpdb->posts, array( 'post_content' => $lis_new ), array( 'ID' => $lis_home ) ) ) {
	WP_CLI::error( 'Database update failed.' );
}
clean_post_cache( $lis_home );
WP_CLI::success( ( $lis_rollback ? 'Rule taken out.' : 'Rule added.' ) . ' A revision of the old content was kept.' );
