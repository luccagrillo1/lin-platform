<?php
/**
 * Test-only helpers for flow 24 (lin's own page shell, header-lin.php /
 * footer-lin.php). Inert off localhost, like lin-e2e.php.
 *
 *   /?lin_e2e=f24_pages   one page per lin template below (_wp_page_template set),
 *                         plus a listing, a job, both archives and a search (the
 *                         plugins' templates); their URLs by name
 *   /?lin_e2e=f24_set&shell=0|1&header=0|1   sets options lin_shell_enabled and
 *                         lin_header_enabled (the ?lin_shell / ?lin_header previews
 *                         are off here: Playground's environment type is production)
 *   every response         header X-Lin-E2E-Shell: the name get_header() was
 *                         called with ("lin", or "astra" for the default), so the
 *                         test knows which shell printed without touching the HTML
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f24_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f24_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

add_action( 'get_header', function ( $name ) {
	if ( ! headers_sent() ) {
		header( 'X-Lin-E2E-Shell: ' . ( $name ? $name : 'astra' ) );
	}
} );

add_action( 'init', function () {
	if ( isset( $_GET['lin_e2e'] ) && 'f24_set' === $_GET['lin_e2e'] ) { // phpcs:ignore
		foreach ( array( 'shell' => 'lin_shell_enabled', 'header' => 'lin_header_enabled' ) as $arg => $opt ) {
			if ( isset( $_GET[ $arg ] ) ) { // phpcs:ignore
				'1' === $_GET[ $arg ] ? update_option( $opt, '1' ) : delete_option( $opt ); // phpcs:ignore
			}
		}
		wp_send_json( array( 'shell' => get_option( 'lin_shell_enabled', '' ), 'header' => get_option( 'lin_header_enabled', '' ) ) );
	}
	if ( ! isset( $_GET['lin_e2e'] ) || 'f24_pages' !== $_GET['lin_e2e'] ) { // phpcs:ignore
		return;
	}
	$templates = array(
		'page-plain'          => '<p>Plain page.</p><h2>A heading</h2><p><a href="/about/">A link</a></p>',
		'page-plain-notitle'  => '<p>No title page.</p>',
		'page-plain-noheader' => '<p>No header page.</p>',
		'about'               => '<!-- wp:group --><div class="wp-block-group"><p>About us.</p></div><!-- /wp:group -->',
		'contact'             => '<p>Contact us.</p>',
		'legal'               => '<p>Legal text.</p>',
	);
	$out = array();
	foreach ( $templates as $tpl => $content ) {
		$id = lin_e2e_upsert( 'page', 'E2E Flow24 ' . $tpl, array( 'post_content' => $content ) );
		update_post_meta( $id, '_wp_page_template', 'templates/' . $tpl . '.php' );
		$out[ $tpl ] = get_permalink( $id );
	}
	// The plugins' own templates (lis-directory 0.88.12: single listing, single
	// job, both archives, site search), through lin_get_header() when lin has it.
	$listing = lin_e2e_upsert( 'lis_listing', 'E2E Flow24 Listing', array( 'post_content' => '<p>A test listing.</p>' ) );
	$job     = lin_e2e_upsert( 'lis_job', 'E2E Flow24 Job', array( 'post_content' => '<p>A test job.</p>' ) );
	update_post_meta( $job, '_lis_job_location', 'Sandpoint, ID' );
	$out['plugin-single-listing'] = get_permalink( $listing );
	$out['plugin-single-job']     = get_permalink( $job );
	$out['plugin-archive-job']    = get_post_type_archive_link( 'lis_job' );
	$out['plugin-archive-listing'] = get_post_type_archive_link( 'lis_listing' );
	$out['plugin-site-search']    = add_query_arg( 's', 'flow24', home_url( '/' ) );
	wp_send_json( $out );
}, 20 );
