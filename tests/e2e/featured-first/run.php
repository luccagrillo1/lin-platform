<?php
/**
 * Featured-first listing order (LIS Directory 0.88.0), run inside WordPress
 * Playground. Never shipped; refuses to run off localhost.
 * Ends with "ALL PASSED" or "FAILED: n".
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

// Fresh set: five listings, dated a day apart; B and D Featured (stored the
// two ways the plugin writes it: true and 1), E switched off ('').
foreach ( get_posts( array( 'post_type' => 'lis_listing', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $old ) {
	wp_delete_post( $old, true );
}
$ids = array();
foreach ( array( 'Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo' ) as $i => $name ) {
	$ids[ $name ] = wp_insert_post( array(
		'post_type'   => 'lis_listing',
		'post_status' => 'publish',
		'post_title'  => $name,
		'post_date'   => gmdate( 'Y-m-d H:i:s', strtotime( '2026-12-01' ) + $i * DAY_IN_SECONDS ),
	) );
}
update_post_meta( $ids['Bravo'], '_lis_listing_featured', true );
update_post_meta( $ids['Delta'], '_lis_listing_featured', 1 );
update_post_meta( $ids['Echo'], '_lis_listing_featured', false );

function lis_t_titles( $orderby, $featured_first = true, $extra = array() ) {
	$q = new WP_Query( array_merge( array(
		'post_type'          => 'lis_listing',
		'post_status'        => 'publish',
		'posts_per_page'     => -1,
		'orderby'            => $orderby,
		'lis_featured_first' => $featured_first,
	), $extra ) );
	return implode( ',', wp_list_pluck( $q->posts, 'post_title' ) );
}

$got = lis_t_titles( array( 'date' => 'DESC', 'ID' => 'DESC' ) );
lis_t( 'Newest: Featured first, newest inside each group', 'Delta,Bravo,Echo,Charlie,Alpha' === $got, $got );

$got = lis_t_titles( array( 'title' => 'ASC', 'ID' => 'ASC' ) );
lis_t( 'A → Z: Featured first, A → Z inside each group', 'Bravo,Delta,Alpha,Charlie,Echo' === $got, $got );

$got = lis_t_titles( array( 'title' => 'DESC', 'ID' => 'DESC' ) );
lis_t( 'Z → A: Featured first', 'Delta,Bravo,Echo,Charlie,Alpha' === $got, $got );

$got = lis_t_titles( array( 'date' => 'DESC', 'ID' => 'DESC' ), true, array( 'posts_per_page' => 2 ) );
lis_t( 'Page 1 of 2-per-page holds the Featured pair', 'Delta,Bravo' === $got, $got );

$got = lis_t_titles( array( 'date' => 'DESC', 'ID' => 'DESC' ), false );
lis_t( 'Without the flag the order is untouched', 'Echo,Delta,Charlie,Bravo,Alpha' === $got, $got );

$got = lis_t_titles( array( 'date' => 'DESC', 'ID' => 'DESC' ), true, array( 's' => 'a', 'lis_loose_search' => true ) );
lis_t( 'Keyword search keeps Featured first', 0 === strpos( $got, 'Delta,Bravo' ), $got );

// The [lis_listing_grid] shortcode sets the flag itself.
$html = do_shortcode( '[lis_listing_grid count="5"]' );
$pos  = array();
foreach ( $ids as $name => $id ) {
	$pos[ $name ] = strpos( $html, get_permalink( $id ) );
}
lis_t( 'Grid shortcode shows Featured before the rest', false !== $pos['Delta'] && false !== $pos['Bravo'] && false !== $pos['Echo'] && max( $pos['Delta'], $pos['Bravo'] ) < min( $pos['Echo'], $pos['Charlie'], $pos['Alpha'] ) );

// The archive's main query gets the flag from pre_get_posts.
$main = new WP_Query();
$main->parse_query( array( 'post_type' => 'lis_listing' ) );
$GLOBALS['wp_the_query'] = $main;
lis_directory_apply_search_filters( $main );
lis_t( 'Archive main query is flagged', true === $main->get( 'lis_featured_first' ) );

echo "\n" . ( $failed ? "FAILED: $failed" : 'ALL PASSED' ) . "\n";
