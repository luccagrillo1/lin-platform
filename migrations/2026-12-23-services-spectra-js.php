<?php
/**
 * Flow audit L5 (docs/theme/audits/2026-12-23-production-flows.md): production's
 * /services/ (page 2963) throws "UAGBButtonChild is not defined" 7 times.
 *
 * Why: Spectra keeps the name of each page's script file in post meta
 * `_uag_js_file_name` and prints that file whenever the page still has a Spectra
 * block. 2026-12-22-services replaced the page's own Spectra blocks and cleared
 * `_uag_page_assets` and `_uag_css_file_name`, but not `_uag_js_file_name`. The
 * page still shows Spectra blocks through the shared "contact" band (3266, not on
 * production until release 7), so Spectra rebuilt the CSS file
 * (uag-css-2963.css: only the band's 2 blocks) but kept printing the old script
 * (uag-js-2963.js, last changed 2026-11-23: 7 `UAGBButtonChild.init()` calls for
 * the old page's buttons). The band has no Spectra buttons, so Spectra never loads
 * uagb-button-child.js, which defines UAGBButtonChild. Staging is fine because its
 * band is core blocks already, so Spectra prints nothing there.
 *
 * Fix: delete the page's `_uag_js_file_name` and `_uag_page_assets` and bump
 * `__uagb_asset_version`, so Spectra rebuilds this page's assets on the next view
 * and only adds a script if a block needs one. The old file stays in uploads,
 * unused (Spectra overwrites it if it needs a script again).
 *
 *   wp eval-file 2026-12-23-services-spectra-js.php                    dry run
 *   wp eval-file 2026-12-23-services-spectra-js.php apply
 *   wp eval-file 2026-12-23-services-spectra-js.php rollback [apply]   puts the meta back
 *
 * Stops if /services/ isn't on templates/services.php (2026-12-22-services first)
 * or still has Spectra blocks of its own with buttons. The old meta values and the
 * asset version are kept in an option. Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_SJ_BACKUP = 'lin_mig_2026_12_23_services_spectra_js_before';
const LIN_MIG_SJ_KEYS   = array( '_uag_js_file_name', '_uag_page_assets' );

WP_CLI::log( 'Site: ' . home_url() );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_SJ_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	$lis_id = (int) $lis_before['id'];
	if ( ! get_post( $lis_id ) ) {
		WP_CLI::error( "Page #$lis_id is gone. Not touching anything." );
	}
	foreach ( $lis_before['meta'] as $lis_key => $lis_val ) {
		WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "put back #$lis_id's $lis_key" . ( null === $lis_val ? ' (it had none: delete it)' : '' ) . '.' );
	}
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	foreach ( $lis_before['meta'] as $lis_key => $lis_val ) {
		if ( null === $lis_val ) {
			delete_post_meta( $lis_id, $lis_key );
		} else {
			update_post_meta( $lis_id, $lis_key, $lis_val );
		}
	}
	if ( false === $lis_before['version'] ) {
		delete_option( '__uagb_asset_version' );
	} else {
		update_option( '__uagb_asset_version', $lis_before['version'] );
	}
	clean_post_cache( $lis_id );
	delete_option( LIN_MIG_SJ_BACKUP );
	WP_CLI::success( 'The old Spectra meta is back.' );
	return;
}

$lis_page = get_page_by_path( 'services', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /services/. Not touching anything.' );
}
$lis_id = (int) $lis_page->ID;
if ( 2963 !== $lis_id ) {
	WP_CLI::warning( "/services/ is #$lis_id here (2963 on production)." );
}
if ( 'templates/services.php' !== get_post_meta( $lis_id, '_wp_page_template', true ) ) {
	WP_CLI::error( "/services/ isn't on templates/services.php yet. Run 2026-12-22-services first. Not touching anything." );
}
if ( false !== strpos( $lis_page->post_content, '<!-- wp:uagb/buttons' ) ) {
	WP_CLI::error( '/services/ still has Spectra buttons of its own, which need their script. Not touching anything.' );
}

$lis_meta = array();
foreach ( LIN_MIG_SJ_KEYS as $lis_key ) {
	$lis_meta[ $lis_key ] = metadata_exists( 'post', $lis_id, $lis_key ) ? get_post_meta( $lis_id, $lis_key, true ) : null;
}
if ( null === $lis_meta['_uag_js_file_name'] ) {
	WP_CLI::log( "Already done: #$lis_id has no _uag_js_file_name." );
	return;
}

WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "delete #$lis_id's _uag_js_file_name (\"" . ( is_scalar( $lis_meta['_uag_js_file_name'] ) ? $lis_meta['_uag_js_file_name'] : 'not a string' ) . '") and _uag_page_assets' . ( null === $lis_meta['_uag_page_assets'] ? ' (none)' : '' ) . ', and bump __uagb_asset_version.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option( LIN_MIG_SJ_BACKUP, array( 'id' => $lis_id, 'meta' => $lis_meta, 'version' => get_option( '__uagb_asset_version' ) ), false );
foreach ( LIN_MIG_SJ_KEYS as $lis_key ) {
	delete_post_meta( $lis_id, $lis_key );
}
update_option( '__uagb_asset_version', time() );
clean_post_cache( $lis_id );
WP_CLI::success( "#$lis_id will rebuild its Spectra assets on the next view. Load /services/ and check the console has no UAGBButtonChild error." );
