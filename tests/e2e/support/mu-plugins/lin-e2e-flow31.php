<?php
/**
 * Test-only helper for flow 31 (organizer contact details stay out of REST).
 * Inert off localhost, like lin-e2e.php.
 *
 *   /?lin_e2e=f31_seed   a published event with organizer details; returns id and url
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f31_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f31_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['lin_e2e'] ) || 'f31_seed' !== $_GET['lin_e2e'] ) { // phpcs:ignore
		return;
	}
	$id = lin_e2e_weekend_event( 'E2E Flow31 Organizer Event', 0 );
	update_post_meta( $id, '_lis_organizer_name', 'E2E Organizer' );
	update_post_meta( $id, '_lis_organizer_email', 'organizer@example.test' );
	update_post_meta( $id, '_lis_organizer_phone', '(208) 555-0131' );
	wp_send_json( array( 'id' => $id, 'url' => get_permalink( $id ) ) );
}, 0 );
