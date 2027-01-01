<?php
/**
 * Test-only helpers for flow 20 (fixes from the 2026-12-23 flow audit). Inert off
 * localhost, like lin-e2e.php, whose helpers these use (lin_e2e_page,
 * lin_e2e_listing, lin_e2e_upsert, lin_e2e_user, lin_e2e_run_migration).
 *
 *   /?lin_e2e=f20_search      10 businesses for "zorbo": 4 by name, 6 by a synonym (M1)
 *   /?lin_e2e=f20_jobs        one "for hire" post and no gig or job for "zumbacoach" (M4)
 *   /?lin_e2e=f20_posts       Hidden Gems (empty category) and LIS Up as 2026-12-22-all-posts left them (L1, L3)
 *   /?lin_e2e=f20_services    /services/ on its lin template with a stale Spectra script name (L5)
 *   /?lin_e2e=f20_migrate&file=post-lists|services-spectra-js&mode=dry|apply|rollback|rollback_apply
 *   /?lin_e2e=f20_state       what those two migrations touch
 *   /?lin_e2e=f20_cleanup     puts /services/'s template and the post-list pages back
 *   any page ?lin_e2e_stt=1   Astra's scroll-to-top and lin's mobile-native.css on for that request (L4)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f20_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f20_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

// M1: a test-only synonym, so "zorbo" finds "quokka" businesses in site search
// (as "coffee" finds cafés on the live site) but not in the directory's keyword search.
add_filter( 'lis_directory_site_search_cfg', function ( $cfg ) {
	$cfg['syn']['zorbo'] = array( 'quokka' );
	return $cfg;
} );

// L4: Astra's scroll-to-top and lin's mobile-native.css (its option, as after
// 2026-12-22-mobile-native), for one request.
if ( ! empty( $_GET['lin_e2e_stt'] ) ) { // phpcs:ignore
	add_filter( 'pre_option_lin_mobile_native', function () { return '1'; } );
	add_filter( 'astra_get_option_scroll-to-top-enable', '__return_true' );
	add_filter( 'astra_get_option_scroll-to-top-on-devices', function () { return 'both'; } );
}

add_action( 'init', function () {
	$do = isset( $_GET['lin_e2e'] ) ? sanitize_key( wp_unslash( $_GET['lin_e2e'] ) ) : ''; // phpcs:ignore
	if ( 0 !== strpos( $do, 'f20_' ) ) {
		return;
	}
	nocache_headers();
	switch ( $do ) {
		case 'f20_search':
			wp_send_json( lin_f20_search() );
		case 'f20_jobs':
			$id = lin_e2e_upsert( 'lis_job', 'E2E Zumbacoach for hire', array( 'post_content' => 'Zumbacoach lessons and errands.' ) );
			update_post_meta( $id, '_lis_job_kind', 'seeking' );
			update_post_meta( $id, '_lis_job_location', 'Sandpoint, ID' );
			delete_option( 'rewrite_rules' );
			wp_send_json( array( 'id' => $id, 'jobs' => get_post_type_archive_link( 'lis_job' ) ) );
		case 'f20_posts':
			wp_send_json( lin_f20_posts() );
		case 'f20_services':
			wp_send_json( lin_f20_services() );
		case 'f20_migrate':
			$file = isset( $_GET['file'] ) && 'services-spectra-js' === $_GET['file'] ? '2026-12-23-services-spectra-js.php' : '2026-12-23-post-lists.php'; // phpcs:ignore
			$mode = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'dry'; // phpcs:ignore
			wp_send_json( lin_e2e_run_migration( $file, array( 'dry' => array(), 'apply' => array( 'apply' ), 'rollback' => array( 'rollback' ), 'rollback_apply' => array( 'rollback', 'apply' ) )[ $mode ] ?? array() ) );
		case 'f20_state':
			wp_send_json( lin_f20_state() );
		case 'f20_cleanup':
			$s = get_page_by_path( 'services' );
			if ( $s ) {
				$was = get_option( 'lin_f20_services_template', '' );
				'' === $was ? delete_post_meta( $s->ID, '_wp_page_template' ) : update_post_meta( $s->ID, '_wp_page_template', $was );
				delete_post_meta( $s->ID, '_uag_js_file_name' );
				delete_post_meta( $s->ID, '_uag_page_assets' );
			}
			delete_option( 'lin_f20_services_template' );
			delete_option( 'lin_mig_2026_12_23_services_spectra_js_before' );
			delete_option( 'lin_mig_2026_12_23_post_lists_before' );
			wp_send_json( array( 'ok' => true ) );
	}
}, 99 );

function lin_f20_search() {
	$t = term_exists( 'Zorbo Things', 'lis_listing_category' );
	if ( ! $t ) {
		$t = wp_insert_term( 'Zorbo Things', 'lis_listing_category' );
	}
	$cat   = (int) ( is_array( $t ) ? $t['term_id'] : $t );
	$owner = lin_e2e_user( 'e2e_f20_owner', 'f20-owner@example.test', 'Zed Zorbo' );
	$ids   = array();
	foreach ( array( 'E2E Zorbo %02d' => 4, 'E2E Quokka %02d' => 6 ) as $name => $n ) {
		for ( $i = 1; $i <= $n; $i++ ) {
			$ids[] = lin_e2e_listing( sprintf( $name, $i ), $owner, $cat, array() );
		}
	}
	return $ids;
}

/** The post-list content 2026-12-22-all-posts writes, for one page. */
function lin_f20_post_list( $title, $intro, $color, $cat ) {
	$p = $color
		? '<!-- wp:paragraph {"textColor":"' . $color . '"} -->' . "\n" . '<p class="has-' . $color . '-color has-text-color">' . $intro . '</p>'
		: '<!-- wp:paragraph -->' . "\n" . '<p>' . $intro . '</p>';
	return '<!-- wp:group {"className":"lin-posts-intro"} -->' . "\n" . '<div class="wp-block-group lin-posts-intro"><!-- wp:heading {"level":1} -->' . "\n" . '<h1 class="wp-block-heading">' . $title . '</h1>' . "\n" . '<!-- /wp:heading -->' . "\n\n" . $p . "\n" . '<!-- /wp:paragraph --></div>' . "\n" . '<!-- /wp:group -->' . "\n\n" .
		'<!-- wp:query {"queryId":1,"query":{"perPage":6,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"ignore","inherit":false,"taxQuery":{"category":[' . (int) $cat . ']}}} -->' . "\n" .
		'<div class="wp-block-query"><!-- wp:post-template -->' . "\n" . '<!-- wp:post-title {"isLink":true} /-->' . "\n" . '<!-- /wp:post-template --></div>' . "\n" . '<!-- /wp:query -->';
}

function lin_f20_posts() {
	delete_option( 'lin_mig_2026_12_23_post_lists_before' );
	$cat = function ( $name ) {
		$t = term_exists( $name, 'category' );
		return (int) ( $t ? ( is_array( $t ) ? $t['term_id'] : $t ) : wp_insert_term( $name, 'category' )['term_id'] );
	};
	$parent = lin_e2e_exact_page( 'all-posts', 'All Posts', '' );
	$gems   = lin_e2e_exact_page( 'all-posts/hidden-gems', 'Hidden Gems', lin_f20_post_list( 'hidden gems', 'One gem, once a month. Discover it, visit it, and help it thrive.', 'pine-100', $cat( 'E2E Hidden Gems' ) ), $parent );
	$up     = lin_e2e_exact_page( 'all-posts/lis-up', 'LIS Up', lin_f20_post_list( 'LIS Up', 'LIS Up is the Living in Sandpoint User Perk. Catch every clue drop and update here.', '', $cat( 'E2E LIS Up' ) ), $parent );
	foreach ( array( $gems, $up ) as $id ) {
		update_post_meta( $id, '_wp_page_template', 'templates/all-posts.php' );
	}
	update_post_meta( $gems, 'site-post-title', 'disabled' ); // as on the live site: Hidden Gems shows only its heading
	delete_post_meta( $up, 'site-post-title' );
	return array( 'gems' => get_permalink( $gems ), 'up' => get_permalink( $up ), 'state' => lin_f20_state() );
}

function lin_f20_services() {
	delete_option( 'lin_mig_2026_12_23_services_spectra_js_before' );
	$id = lin_e2e_page( 'services', 'Services', '' );
	if ( false === get_option( 'lin_f20_services_template', false ) ) {
		update_option( 'lin_f20_services_template', (string) get_post_meta( $id, '_wp_page_template', true ), false );
	}
	update_post_meta( $id, '_wp_page_template', 'templates/services.php' );
	update_post_meta( $id, '_uag_js_file_name', 'uag-js-' . $id . '.js' );
	update_post_meta( $id, '_uag_page_assets', array( 'css' => '', 'js' => 'UAGBButtonChild.init()' ) );
	return array( 'id' => $id, 'state' => lin_f20_state() );
}

function lin_f20_state() {
	$gems = get_page_by_path( 'all-posts/hidden-gems' );
	$up   = get_page_by_path( 'all-posts/lis-up' );
	$sv   = get_page_by_path( 'services' );
	return array(
		'gems_md5'   => $gems ? md5( $gems->post_content ) : null,
		'gems_pine'  => $gems ? substr_count( $gems->post_content, 'pine-100' ) : null,
		'up_title'   => $up && metadata_exists( 'post', $up->ID, 'site-post-title' ) ? get_post_meta( $up->ID, 'site-post-title', true ) : null,
		'sv_js'      => $sv && metadata_exists( 'post', $sv->ID, '_uag_js_file_name' ) ? get_post_meta( $sv->ID, '_uag_js_file_name', true ) : null,
		'sv_assets'  => $sv && metadata_exists( 'post', $sv->ID, '_uag_page_assets' ) ? get_post_meta( $sv->ID, '_uag_page_assets', true ) : null,
		'pl_backup'  => (bool) get_option( 'lin_mig_2026_12_23_post_lists_before' ),
		'sj_backup'  => (bool) get_option( 'lin_mig_2026_12_23_services_spectra_js_before' ),
	);
}
