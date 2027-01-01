<?php
/**
 * What a free listing can edit (decision 2026-12-19), checked inside WordPress Playground.
 * Same setup as ../sponsors (blueprint and README there); mount this folder at
 * /wordpress/lis-free-tests and open /lis-free-tests/run.php. Local hosts only.
 *
 * Free: name, description, one photo, one category, address, phone, email,
 * website, logo. Tagline and business card are paid; ones already saved stay.
 */

register_shutdown_function( function () {
	$e = error_get_last();
	if ( $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) ) {
		echo "\nFATAL: " . $e['message'] . ' in ' . $e['file'] . ':' . $e['line'] . "\n";
	}
} );
define( 'WP_SANDBOX_SCRAPING', true );

require dirname( __DIR__ ) . '/wp-load.php';

$host = wp_parse_url( home_url(), PHP_URL_HOST );
if ( ! in_array( $host, array( '127.0.0.1', 'localhost' ), true ) ) {
	http_response_code( 403 );
	exit( 'Local test site only.' );
}
header( 'Content-Type: text/plain; charset=utf-8' );

$failed = 0;
function lis_ft( $label, $ok, $detail = '' ) {
	global $failed;
	if ( ! $ok ) {
		$failed++;
	}
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . ( $detail ? ' — ' . $detail : '' ) . "\n";
}

/* ---------- Seed ---------- */

$owner    = get_user_by( 'login', 'free_owner' );
$owner_id = $owner ? $owner->ID : wp_insert_user( array( 'user_login' => 'free_owner', 'user_pass' => 'free-test-pass', 'user_email' => 'free@example.test', 'role' => 'subscriber' ) );
wp_set_current_user( $owner_id );

$term = term_exists( 'Plumbing', 'lis_listing_category' ) ?: wp_insert_term( 'Plumbing', 'lis_listing_category' );
$term_id = (int) ( is_array( $term ) ? $term['term_id'] : $term );

$card_att = wp_insert_attachment( array( 'post_title' => 'old card', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ) );

function lis_ft_listing( $owner_id, $term_id, $card_att, $free ) {
	$id = wp_insert_post( array( 'post_type' => 'lis_listing', 'post_status' => 'publish', 'post_title' => ( $free ? 'Free' : 'Paid' ) . ' plumber ' . wp_rand(), 'post_author' => $owner_id ) );
	wp_set_post_terms( $id, array( $term_id ), 'lis_listing_category' );
	update_post_meta( $id, '_lis_listing_tagline', 'Old tagline' );
	update_post_meta( $id, '_lis_listing_business_card_id', $card_att );
	if ( $free ) {
		update_post_meta( $id, '_lis_listing_verified', '1' );
		update_post_meta( $id, '_lis_listing_verified_free', '1' );
	} else {
		update_post_meta( $id, '_lis_listing_featured', '1' );
	}
	return $id;
}

$free_id = lis_ft_listing( $owner_id, $term_id, $card_att, true );
$paid_id = lis_ft_listing( $owner_id, $term_id, $card_att, false );

/* ---------- The form ---------- */

$form = lis_directory_render_listing_edit_form( $free_id );
lis_ft( 'free listing counts as locked', lis_directory_edit_profile_locked( $free_id ) );
foreach ( array( 'lis_listing_business_name', 'lis_listing_description', 'lis_listing_photos', 'lis_listing_category', 'lis_listing_address', 'lis_listing_phone', 'lis_listing_email', 'lis_listing_website', 'lis_pv_logo_color' ) as $field ) {
	lis_ft( "free form has $field", false !== strpos( $form, 'name="' . $field ) );
}
foreach ( array( 'lis_pv_tagline', 'lis_pv_business_card', 'lis_listing_video_url', 'lis_listing_services' ) as $field ) {
	lis_ft( "free form hides $field", false === strpos( $form, 'name="' . $field ) );
}
lis_ft( 'free form points to paid plans for tagline and card', false !== strpos( $form, 'A tagline and business card:' ) );

$paid_form = lis_directory_render_listing_edit_form( $paid_id );
foreach ( array( 'lis_pv_tagline', 'lis_pv_business_card', 'lis_pv_logo_color' ) as $field ) {
	lis_ft( "paid form has $field", false !== strpos( $paid_form, 'name="' . $field ) );
}

/* ---------- Saving ---------- */

function lis_ft_save( $listing_id, $term_id, $extra ) {
	$_POST = array_merge( array(
		'listing_id'                => $listing_id,
		'lis_listing_update_nonce'  => wp_create_nonce( 'lis_listing_update_' . $listing_id ),
		'lis_listing_business_name' => get_the_title( $listing_id ),
		'lis_listing_category'      => $term_id,
		'lis_listing_email'         => 'free@example.test',
		'lis_listing_phone'         => '208-555-0100',
		'lis_listing_website'       => 'example.test',
	), $extra );
	$_FILES = array();
	$stop   = function () {
		throw new Exception( 'redirect' );
	};
	add_filter( 'wp_redirect', $stop );
	try {
		lis_directory_handle_listing_update();
	} catch ( Exception $e ) { // The handler redirects and exits; the throw stands in for that.
	}
	remove_filter( 'wp_redirect', $stop );
	$_POST = array();
}

$try = array( 'lis_pv_tagline' => 'New tagline', 'lis_listing_remove_business_card' => '1' );

lis_ft_save( $free_id, $term_id, $try );
lis_ft( 'free save keeps the old tagline', 'Old tagline' === get_post_meta( $free_id, '_lis_listing_tagline', true ), (string) get_post_meta( $free_id, '_lis_listing_tagline', true ) );
lis_ft( 'free save keeps the old business card', (int) $card_att === (int) get_post_meta( $free_id, '_lis_listing_business_card_id', true ) );
lis_ft( 'free save still changes the phone', '208-555-0100' === get_post_meta( $free_id, '_lis_listing_phone', true ) );
lis_ft( 'free save still changes the website', false !== strpos( (string) get_post_meta( $free_id, '_lis_listing_website', true ), 'example.test' ) );

lis_ft_save( $paid_id, $term_id, $try );
lis_ft( 'paid save changes the tagline', 'New tagline' === get_post_meta( $paid_id, '_lis_listing_tagline', true ) );
lis_ft( 'paid save can remove the business card', ! get_post_meta( $paid_id, '_lis_listing_business_card_id', true ) );

echo "\n" . ( $failed ? "FAILED: $failed" : 'ALL PASSED' ) . "\n";
