<?php
/**
 * Test-only helpers for flow 22 (leftovers from the 2026-12-23 audits). Inert
 * off localhost, like lin-e2e.php.
 *
 *   /?lin_e2e=f22_pages   a post, an event venue page, the jobs board; their URLs
 *   /?lin_e2e=f22_photos  6 listings with a photo each in category "E2E Lazy Photos";
 *                    that category's URL (listing card lazy loading)
 *   any page ?lin_e2e_is=1   prints <meta name="lin-e2e-is" content="1|0">: whether
 *                    Jetpack Infinite Scroll would run on this page
 *                    (infinite_scroll_archive_supported; Jetpack isn't installed here)
 *   any page ?lin_e2e_single=1   lin's single-post view on for that request, as
 *                    after migrations/2026-12-22-single-posts.php (mobile L3)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f22_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f22_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

if ( ! empty( $_GET['lin_e2e_is'] ) ) { // phpcs:ignore
	add_action( 'wp_head', function () {
		$on = apply_filters( 'infinite_scroll_archive_supported', true, array() );
		echo '<meta name="lin-e2e-is" content="' . ( $on ? '1' : '0' ) . '">' . "\n";
	}, 1 );
}

if ( ! empty( $_GET['lin_e2e_single'] ) ) { // phpcs:ignore
	$lin_f22_single = function ( $v ) {
		$v   = is_array( $v ) ? $v : array();
		$v[] = 'single';
		return array_values( array_unique( $v ) );
	};
	add_filter( 'option_lin_blog_lists', $lin_f22_single );
	add_filter( 'default_option_lin_blog_lists', $lin_f22_single );
}

/** One small PNG in uploads as an attachment (no image editor needed). */
function lin_f22_photo( $name ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => $name, 'fields' => 'ids', 'posts_per_page' => 1 ) );
	if ( $found ) {
		return (int) $found[0];
	}
	$up   = wp_upload_dir();
	$file = trailingslashit( $up['path'] ) . sanitize_file_name( $name ) . '.png';
	// 1x1 green PNG.
	file_put_contents( $file, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk0Gj4DwADewHbRxCwkAAAAABJRU5ErkJggg==' ) ); // phpcs:ignore
	$id = wp_insert_attachment( array( 'post_title' => $name, 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $file );
	update_post_meta( $id, '_wp_attachment_metadata', array( 'width' => 600, 'height' => 400, 'file' => _wp_relative_upload_path( $file ), 'sizes' => array() ) );
	return (int) $id;
}

add_action( 'init', function () {
	if ( isset( $_GET['lin_e2e'] ) && 'f22_photos' === $_GET['lin_e2e'] ) { // phpcs:ignore
		$owner = lin_e2e_user( 'e2e-f22-owner', 'e2e-f22-owner@example.test', 'Flow22 Owner' );
		for ( $i = 1; $i <= 6; $i++ ) {
			$id = lin_e2e_listing( 'E2E Lazy Photo ' . $i, $owner, 'E2E Lazy Photos', array() );
			set_post_thumbnail( $id, lin_f22_photo( 'e2e-lazy-photo-' . $i ) );
			delete_post_meta( $id, '_lis_listing_gallery_ids' );
		}
		$t = get_term_by( 'name', 'E2E Lazy Photos', 'lis_listing_category' );
		delete_option( 'rewrite_rules' );
		wp_send_json( array( 'url' => $t ? get_term_link( $t ) : null ) );
	}
	if ( ! isset( $_GET['lin_e2e'] ) || 'f22_pages' !== $_GET['lin_e2e'] ) { // phpcs:ignore
		return;
	}
	if ( ! function_exists( 'lin_e2e_weekend_event' ) || ! function_exists( 'lis_events_weekend_bounds' ) ) {
		wp_send_json( array( 'error' => 'LIS Events is not active (call ?lin_e2e=events&on=1 first)' ) );
	}
	$ev = lin_e2e_weekend_event( 'E2E Flow22 Concert', 3 );
	$v  = term_exists( 'E2E Flow22 Hall', 'lis_event_venue' );
	if ( ! $v ) {
		$v = wp_insert_term( 'E2E Flow22 Hall', 'lis_event_venue' );
	}
	$vid = (int) ( is_array( $v ) ? $v['term_id'] : $v );
	wp_set_object_terms( $ev, array( $vid ), 'lis_event_venue' );
	$post = lin_e2e_upsert( 'post', 'E2E Flow22 Post', array( 'post_content' => '<p>A test post.</p>' ) );
	$job  = lin_e2e_upsert( 'lis_job', 'E2E Flow22 Job', array( 'post_content' => 'A test job.' ) );
	update_post_meta( $job, '_lis_job_location', 'Sandpoint, ID' );
	delete_option( 'rewrite_rules' );
	wp_send_json( array(
		'event'    => get_permalink( $ev ),
		'venue'    => get_term_link( $vid, 'lis_event_venue' ),
		'post'     => get_permalink( $post ),
		'jobs'     => get_post_type_archive_link( 'lis_job' ),
		'listings' => get_post_type_archive_link( 'lis_listing' ),
	) );
}, 20 );
