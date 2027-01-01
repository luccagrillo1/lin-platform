<?php
/**
 * Grandfathered Standard → Featured checks (LIS Directory 0.87.0), run inside
 * WordPress Playground. Never shipped; refuses to run off localhost.
 * WooCommerce Subscriptions can't be installed here, so subscriptions are
 * stand-ins passed to the real handlers. Ends with "ALL PASSED" or "FAILED: n".
 */
register_shutdown_function( function () {
	$e = error_get_last();
	if ( $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) ) {
		echo "\nFATAL: " . $e['message'] . ' in ' . $e['file'] . ':' . $e['line'] . "\n";
	}
} );
define( 'WP_SANDBOX_SCRAPING', true );
require dirname( __DIR__ ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( '127.0.0.1', 'localhost' ), true ) ) {
	http_response_code( 403 );
	exit( 'Local test site only.' );
}
header( 'Content-Type: text/plain; charset=utf-8' );

$failed = 0;
function lis_t( $label, $ok, $detail = '' ) {
	global $failed;
	if ( ! $ok ) {
		$failed++;
	}
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . ( $detail ? ' — ' . $detail : '' ) . "\n";
}

class LIS_T_Subscription {
	public $id;
	public $status;
	public function __construct( $id, $status = 'active' ) { $this->id = $id; $this->status = $status; }
	public function get_id() { return $this->id; }
	public function get_status() { return $this->status; }
	public function add_order_note( $note ) {}
}
// The migration looks subscriptions up; answer from this list.
$GLOBALS['lis_t_subs'] = array();
if ( ! function_exists( 'wcs_get_subscription' ) ) {
	function wcs_get_subscription( $id ) {
		return $GLOBALS['lis_t_subs'][ (int) $id ] ?? false;
	}
}

$keys = array( '_lis_listing_standard_active', '_lis_listing_standard_order_id', '_lis_listing_standard_via_featured', '_lis_listing_standard_via_showcase',
	'_lis_listing_featured', '_lis_listing_featured_order_id', '_lis_listing_featured_via_standard', '_lis_listing_featured_via_showcase' );
/** A fresh published listing with the given meta. */
function lis_t_listing( $name, $meta ) {
	global $keys;
	$old = get_page_by_title( $name, OBJECT, 'lis_listing' ); // phpcs:ignore
	$id  = $old ? $old->ID : wp_insert_post( array( 'post_type' => 'lis_listing', 'post_status' => 'publish', 'post_title' => $name ) );
	wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
	foreach ( $keys as $k ) {
		delete_post_meta( $id, $k );
	}
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	return (int) $id;
}
$feat = function ( $id ) { return (bool) get_post_meta( $id, '_lis_listing_featured', true ); };
$via  = function ( $id ) { return (bool) get_post_meta( $id, '_lis_listing_featured_via_standard', true ); };

/* ---------- The grant ---------- */

$a = lis_t_listing( 'Aspen Auto (Standard)', array( '_lis_listing_standard_active' => 1, '_lis_listing_standard_order_id' => 880001 ) );
lis_t( 'own Standard: granted', 'granted' === lis_directory_sync_featured_via_standard( $a ) && $feat( $a ) && $via( $a ) );
lis_t( 'running again changes nothing', '' === lis_directory_sync_featured_via_standard( $a ) && $feat( $a ) );

$b = lis_t_listing( 'Basin Bikes (Featured gives Standard)', array( '_lis_listing_standard_active' => 1, '_lis_listing_standard_via_featured' => 1, '_lis_listing_featured' => 1, '_lis_listing_featured_order_id' => 880002 ) );
lis_t( 'Standard from Featured: not touched', '' === lis_directory_sync_featured_via_standard( $b ) && ! $via( $b ) );

$c = lis_t_listing( 'Cliff Cafe (free)', array() );
lis_t( 'no Standard: nothing', '' === lis_directory_sync_featured_via_standard( $c ) && ! $feat( $c ) );

add_filter( 'lis_directory_standard_includes_featured', '__return_false' );
lis_t( 'switched off by filter: taken back', 'revoked' === lis_directory_sync_featured_via_standard( $a ) && ! $feat( $a ) );
remove_filter( 'lis_directory_standard_includes_featured', '__return_false' );
lis_directory_sync_featured_via_standard( $a );

/* ---------- Standard ends ---------- */

lis_directory_handle_standard_listing_subscription_ended( new LIS_T_Subscription( 880001, 'cancelled' ) );
lis_t( 'Standard cancelled: Featured taken back', ! $feat( $a ) && ! $via( $a ) );
lis_t( 'Standard cancelled: Standard ends too', ! get_post_meta( $a, '_lis_listing_standard_active', true ) );

// Paid for both: Standard ending must not touch the Featured they pay for.
$d = lis_t_listing( 'Dune Dental (pays both)', array( '_lis_listing_standard_active' => 1, '_lis_listing_standard_order_id' => 880003, '_lis_listing_featured' => 1, '_lis_listing_featured_order_id' => 880004 ) );
lis_directory_sync_featured_via_standard( $d );
lis_t( 'pays for Featured: no Standard flag added', ! $via( $d ) );
lis_directory_handle_standard_listing_subscription_ended( new LIS_T_Subscription( 880003, 'cancelled' ) );
lis_t( 'pays for Featured: Standard ending keeps Featured', $feat( $d ) );

/* ---------- Paid Featured ends, Standard still paid ---------- */

$e = lis_t_listing( 'Elk Electric (Standard + paid Featured)', array( '_lis_listing_standard_active' => 1, '_lis_listing_standard_order_id' => 880005, '_lis_listing_featured' => 1, '_lis_listing_featured_order_id' => 880006 ) );
lis_directory_handle_featured_listing_subscription_ended( new LIS_T_Subscription( 880006, 'cancelled' ) );
lis_t( 'paid Featured ends: Standard keeps it Featured', $feat( $e ) && $via( $e ) );
lis_t( 'paid Featured ends: listing stays published', 'publish' === get_post_status( $e ) );

/* ---------- Showcase ---------- */

$f      = lis_t_listing( 'Fir Florist (Standard, joins Showcase)', array( '_lis_listing_standard_active' => 1, '_lis_listing_standard_order_id' => 880007 ) );
$vendor = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'Test vendor' ) );
update_post_meta( $vendor, '_lis_pv_listing_id', $f );
lis_directory_sync_featured_with_showcase( $vendor, 'active' );
lis_t( 'Showcase on: Featured (from Showcase)', $feat( $f ) && get_post_meta( $f, '_lis_listing_featured_via_showcase', true ) );
lis_directory_sync_featured_with_showcase( $vendor, 'expired' );
lis_t( 'Showcase ends: Standard keeps it Featured', $feat( $f ) && $via( $f ) );
lis_directory_sync_featured_with_showcase( $vendor, 'active' );
lis_directory_sync_featured_with_showcase( $vendor, 'expired' );
lis_t( 'Showcase again while Standard-Featured: still Featured after it ends', $feat( $f ) && $via( $f ) );
wp_delete_post( $vendor, true );

/* ---------- Migration ---------- */

define( 'LIS_MIG_NO_RUN', true );
require dirname( __DIR__ ) . '/lis-migrations/2026-12-20-standard-to-featured.php';
$g = lis_t_listing( 'Granite Glass (Standard, active)', array( '_lis_listing_standard_active' => 1, '_lis_listing_standard_order_id' => 880011 ) );
$h = lis_t_listing( 'Huckleberry Homes (Standard, on hold)', array( '_lis_listing_standard_active' => 1, '_lis_listing_standard_order_id' => 880012 ) );
$i = lis_t_listing( 'Iris Inn (one-time Standard order)', array( '_lis_listing_standard_active' => 1, '_lis_listing_standard_order_id' => 880013 ) );
$GLOBALS['lis_t_subs'] = array( 880011 => new LIS_T_Subscription( 880011, 'active' ), 880012 => new LIS_T_Subscription( 880012, 'on-hold' ) );
$by = function ( $rows ) { $o = array(); foreach ( $rows as $r ) { $o[ $r['id'] ] = $r['action']; } return $o; };

$dry = $by( lis_mig_standard_to_featured( false ) );
lis_t( 'dry run: active subscription would be granted', 'would grant' === ( $dry[ $g ] ?? '' ), $dry[ $g ] ?? 'missing' );
lis_t( 'dry run: changes nothing', ! $feat( $g ) );
lis_t( 'dry run: on hold skipped', 0 === strpos( $dry[ $h ] ?? '', 'skip' ) );
lis_t( 'dry run: one-time order skipped', 0 === strpos( $dry[ $i ] ?? '', 'skip' ) );
lis_t( 'dry run: Featured-gives-Standard skipped', 0 === strpos( $dry[ $b ] ?? '', 'skip' ) );
$run = $by( lis_mig_standard_to_featured( true ) );
lis_t( 'apply: granted', 'GRANTED' === ( $run[ $g ] ?? '' ) && $feat( $g ) && $via( $g ) );
lis_t( 'apply: on hold not granted', ! $feat( $h ) );
$again = $by( lis_mig_standard_to_featured( true ) );
lis_t( 'apply twice: already done', 'skip: already done' === ( $again[ $g ] ?? '' ) );
$back = $by( lis_mig_standard_to_featured_rollback( true ) );
lis_t( 'rollback: revoked', 'REVOKED' === ( $back[ $g ] ?? '' ) && ! $feat( $g ) && ! $via( $g ) );
lis_t( 'rollback: paid Featured untouched', $feat( $d ) );

echo "\n" . ( $failed ? 'FAILED: ' . $failed : 'ALL PASSED' ) . "\n";
