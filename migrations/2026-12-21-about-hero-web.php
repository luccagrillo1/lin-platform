<?php
/**
 * About page hero photo is the 15 MB original (decision 2026-12-21, Lucca).
 *
 * The About page's top section (Spectra container `e5kcelaj`) uses
 * Guardians-at-sunset.jpg (7679x5119, 15 MB) as its background, so phones
 * wait about a minute for it. This points that one block at the web-sized
 * copies the Home page already uses, which are on both sites:
 *   - wider screens: 2026/11/lis-guardians-sunset-1600.webp (166 KB)
 *   - phones:        2026/11/lis-guardians-sunset-1000.webp (76 KB)
 * Same photo, same attachment (3985), nothing else on the page changes.
 *
 *   wp eval-file 2026-12-21-about-hero-web.php                    dry run
 *   wp eval-file 2026-12-21-about-hero-web.php apply
 *   wp eval-file 2026-12-21-about-hero-web.php rollback [apply]   puts the original back
 *
 * Only that block's comment is rewritten. Page content is written directly
 * (not wp_update_post): from WP-CLI kses would strip markup. A revision is
 * saved first, and the old block JSON is kept in an option for the rollback.
 * Spectra's cached CSS for the page is cleared so it's rebuilt on next view,
 * and Spectra's asset version is bumped: the CSS file keeps its address
 * otherwise, and the WordPress.com CDN kept serving its old (brotli) copy on
 * staging. A new version gives every Spectra CSS file a new address, so the
 * CDN fetches fresh ones (other pages just get re-cached). Running "apply"
 * again after it's done only bumps the version again.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIS_MIG_AH_BLOCK  = 'e5kcelaj';
const LIS_MIG_AH_OLD    = '/wp-content/uploads/2025/08/Guardians-at-sunset.jpg';
const LIS_MIG_AH_WIDE   = '/wp-content/uploads/2026/11/lis-guardians-sunset-1600.webp';
const LIS_MIG_AH_PHONE  = '/wp-content/uploads/2026/11/lis-guardians-sunset-1000.webp';
const LIS_MIG_AH_BACKUP = 'lis_mig_2026_12_21_about_hero_before';

/** New Spectra asset version, so CSS addresses change and the CDN refetches. */
function lis_mig_ah_bump() {
	$old = get_option( '__uagb_asset_version' );
	update_option( '__uagb_asset_version', time() );
	WP_CLI::log( 'Spectra asset version ' . $old . ' → ' . get_option( '__uagb_asset_version' ) . ' (fresh CSS addresses).' );
}

$lis_page = get_page_by_path( 'about', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /about/.' );
}
$lis_content = $lis_page->post_content;

// The one block comment, found by its block_id.
if ( ! preg_match_all( '#<!-- wp:uagb/container (\{.*?\}) (/?)-->#s', $lis_content, $lis_m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
	WP_CLI::error( 'No Spectra containers on the page.' );
}
$lis_hit = null;
foreach ( $lis_m as $m ) {
	$attrs = json_decode( $m[1][0], true );
	if ( is_array( $attrs ) && LIS_MIG_AH_BLOCK === ( $attrs['block_id'] ?? '' ) ) {
		$lis_hit = array( 'json' => $m[1][0], 'offset' => $m[1][1], 'attrs' => $attrs );
		break;
	}
}
if ( ! $lis_hit ) {
	WP_CLI::error( 'Block ' . LIS_MIG_AH_BLOCK . ' not found on the About page. Not touching anything.' );
}

$lis_site = untrailingslashit( home_url() );
$lis_desk = $lis_hit['attrs']['backgroundImageDesktop'] ?? array();
$lis_now  = (string) ( $lis_desk['url'] ?? '' );

if ( $lis_rollback ) {
	$lis_old = get_option( LIS_MIG_AH_BACKUP );
	if ( ! $lis_old ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	$lis_new_json = $lis_old;
	$lis_msg      = 'put the original 15 MB photo back';
} else {
	if ( substr( $lis_now, -strlen( LIS_MIG_AH_WIDE ) ) === LIS_MIG_AH_WIDE ) {
		WP_CLI::log( 'Already done: the block uses ' . LIS_MIG_AH_WIDE );
		if ( $lis_apply ) {
			lis_mig_ah_bump();
		}
		return;
	}
	if ( substr( $lis_now, -strlen( LIS_MIG_AH_OLD ) ) !== LIS_MIG_AH_OLD ) {
		WP_CLI::error( 'The block uses something else (' . $lis_now . '). Not touching it.' );
	}
	foreach ( array( LIS_MIG_AH_WIDE, LIS_MIG_AH_PHONE ) as $lis_path ) {
		if ( ! file_exists( untrailingslashit( ABSPATH ) . $lis_path ) && ! file_exists( WP_CONTENT_DIR . substr( $lis_path, strlen( '/wp-content' ) ) ) ) {
			WP_CLI::error( 'Missing file on this site: ' . $lis_path );
		}
	}
	$lis_attrs = $lis_hit['attrs'];
	$lis_attrs['backgroundImageDesktop']['url'] = $lis_site . LIS_MIG_AH_WIDE;
	if ( isset( $lis_attrs['backgroundImageDesktop']['sizes']['full']['url'] ) ) {
		$lis_attrs['backgroundImageDesktop']['sizes']['full']['url'] = $lis_site . LIS_MIG_AH_WIDE;
	}
	$lis_attrs['backgroundImageDesktop']['filename'] = basename( LIS_MIG_AH_WIDE );
	$lis_phone        = $lis_attrs['backgroundImageDesktop'];
	$lis_phone['url'] = $lis_site . LIS_MIG_AH_PHONE;
	$lis_phone['filename'] = basename( LIS_MIG_AH_PHONE );
	unset( $lis_phone['sizes'] );
	$lis_attrs['backgroundImageMobile'] = $lis_phone;
	$lis_new_json = serialize_block_attributes( $lis_attrs );
	$lis_msg      = 'wide screens → 1600 px WebP (166 KB), phones → 1000 px WebP (76 KB)';
}

WP_CLI::log( 'About page #' . $lis_page->ID . ', block ' . LIS_MIG_AH_BLOCK . ': now ' . ( $lis_now ? $lis_now : '(none)' ) );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . $lis_msg );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

wp_save_post_revision( $lis_page->ID );
if ( ! $lis_rollback ) {
	update_option( LIS_MIG_AH_BACKUP, $lis_hit['json'], false );
}
$lis_new = substr_replace( $lis_content, $lis_new_json, $lis_hit['offset'], strlen( $lis_hit['json'] ) );

global $wpdb;
$wpdb->update( $wpdb->posts, array( 'post_content' => $lis_new ), array( 'ID' => $lis_page->ID ) );
clean_post_cache( $lis_page->ID );
// Spectra rebuilds the page's CSS file when its cached assets are gone.
delete_post_meta( $lis_page->ID, '_uag_page_assets' );
lis_mig_ah_bump();
if ( $lis_rollback ) {
	delete_option( LIS_MIG_AH_BACKUP );
}
WP_CLI::log( 'Applied. Load /about/ once to rebuild Spectra\'s CSS, then check the photo.' );
