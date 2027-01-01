<?php
/**
 * Heading sponsor checks (LIS Directory 0.86.1), run inside WordPress Playground.
 * Never shipped (tests/ isn't in the deploy artifact) and refuses to run on
 * anything but a local host. See README.md here for how to run it.
 *
 * Seeds its own data each run: listing categories Home Services > Plumbers and
 * Bakeries, listings, Vendor Showcase entries, and an All Listings page. Prints
 * one line per check and ends with "ALL PASSED" or "FAILED: n".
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
function lis_t( $label, $ok, $detail = '' ) {
	global $failed;
	if ( ! $ok ) {
		$failed++;
	}
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . ( $detail ? ' — ' . $detail : '' ) . "\n";
}

/** A 700×400 PNG, made with GD if it's there, else a 1×1 PNG. */
function lis_t_image( $label, $w = 700, $h = 400 ) {
	$upload = wp_upload_dir();
	$file   = trailingslashit( $upload['path'] ) . sanitize_title( $label ) . '.png';
	if ( function_exists( 'imagecreatetruecolor' ) ) {
		$im = imagecreatetruecolor( $w, $h );
		imagefill( $im, 0, 0, imagecolorallocate( $im, 30, 60, 110 ) );
		imagestring( $im, 5, 40, (int) ( $h / 2 ) - 8, $label, imagecolorallocate( $im, 255, 255, 255 ) );
		imagepng( $im, $file );
	} else {
		file_put_contents( $file, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ) );
	}
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $label, 'post_status' => 'inherit' ), $file );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return (int) $id;
}

function lis_t_term( $name, $slug, $tax, $parent = 0 ) {
	$t = get_term_by( 'slug', $slug, $tax );
	if ( $t ) {
		return (int) $t->term_id;
	}
	$r = wp_insert_term( $name, $tax, array( 'slug' => $slug, 'parent' => $parent ) );
	if ( is_wp_error( $r ) ) {
		exit( "SETUP: $tax $slug: " . $r->get_error_message() . "\n" );
	}
	return (int) $r['term_id'];
}

function lis_t_listing( $name, $cat_id ) {
	$p  = get_page_by_title( $name, OBJECT, 'lis_listing' ); // phpcs:ignore
	$id = $p ? (int) $p->ID : (int) wp_insert_post( array( 'post_type' => 'lis_listing', 'post_status' => 'publish', 'post_title' => $name ) );
	wp_set_object_terms( $id, array( $cat_id ), 'lis_listing_category' );
	return $id;
}

/** A Showcase entry in a vendor category, linked to a listing. */
function lis_t_vendor( $name, $vendor_cat_id, $listing_id, $status = 'active' ) {
	$id = (int) wp_insert_post( array( 'post_type' => 'lis_preferred_vendor', 'post_status' => 'publish', 'post_title' => $name ) );
	wp_set_object_terms( $id, array( $vendor_cat_id ), 'lis_vendor_category' );
	update_post_meta( $id, '_lis_pv_listing_id', $listing_id );
	update_post_meta( $id, '_lis_pv_status', $status );
	return $id;
}

/** Renders as a visitor (or as admin), whatever user is current. */
function lis_t_as( $user, $fn ) {
	$was = get_current_user_id();
	wp_set_current_user( 'admin' === $user ? 1 : 0 );
	$out = $fn();
	wp_set_current_user( $was );
	return $out;
}

/* ---------- Seed ---------- */

foreach ( get_posts( array( 'post_type' => 'lis_preferred_vendor', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $old ) {
	wp_delete_post( $old, true );
}

$home_l  = lis_t_term( 'Home Services', 'home-services', 'lis_listing_category' );
$plumb_l = lis_t_term( 'Plumbers', 'plumbers', 'lis_listing_category', $home_l );
$bake_l  = lis_t_term( 'Bakeries', 'bakeries', 'lis_listing_category' );
$home_v  = lis_t_term( 'Home Services', 'home-services', 'lis_vendor_category' );
$plumb_v = lis_t_term( 'Plumbers', 'plumbers', 'lis_vendor_category', $home_v );

$alder  = lis_t_listing( 'Alder Plumbing', $plumb_l );
$aspen  = lis_t_listing( 'Aspen Pipes', $plumb_l );
$birch  = lis_t_listing( 'Birch Bakery', $bake_l );
$handy  = lis_t_listing( 'Hemlock Handyman', $home_l );
delete_post_meta( $alder, '_lis_listing_logo_id' );
update_post_meta( $alder, '_lis_listing_business_card_id', lis_t_image( 'Alder Plumbing card' ) );
delete_post_meta( $aspen, '_lis_listing_business_card_id' );
delete_post_meta( $aspen, '_lis_listing_logo_id' );

$grid_page = get_page_by_path( 'local-business' );
$grid_page = $grid_page ? (int) $grid_page->ID : (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'All Listings', 'post_name' => 'local-business', 'post_content' => '[lis_listing_grid layout="photo"]' ) );
flush_rewrite_rules();

$render = function ( $term ) {
	return lis_directory_render_heading_sponsor( $term );
};

/* ---------- Open heading ---------- */

lis_t( 'open heading: visitors see nothing', '' === lis_t_as( 'visitor', function () use ( $render, $plumb_l ) { return $render( $plumb_l ); } ) );
$hint = lis_t_as( 'admin', function () use ( $render, $plumb_l ) { return $render( $plumb_l ); } );
lis_t( 'open heading: admins see a note', false !== strpos( $hint, 'Nobody holds the Plumbers' ) );

/* ---------- Pending vendor doesn't count ---------- */

$pending = lis_t_vendor( 'Alder Plumbing', $plumb_v, $alder, 'pending' );
lis_t( 'pending Showcase entry: no lockup', '' === lis_t_as( 'visitor', function () use ( $render, $plumb_l ) { return $render( $plumb_l ); } ) );

/* ---------- Active holder with a business card ---------- */

update_post_meta( $pending, '_lis_pv_status', 'active' );
$html = lis_t_as( 'visitor', function () use ( $render, $plumb_l ) { return $render( $plumb_l ); } );
lis_t( 'holder: lockup shows', false !== strpos( $html, 'data-lis-heading-sponsor="plumbers"' ) );
lis_t( 'holder: label is the heading name only', false !== strpos( $html, 'lis-hs__kicker">Plumbers</span>' ) && false === stripos( $html, 'Plumbers sponsor' ) );
lis_t( 'holder: names the business', false !== strpos( $html, 'Alder Plumbing' ) );
lis_t( 'holder: links to its listing', false !== strpos( $html, 'href="' . esc_url( get_permalink( $alder ) ) . '"' ) );
lis_t( 'holder: shows the business card', false !== strpos( $html, 'lis-hs__art--card' ) && false !== strpos( $html, 'lis-hs__card' ) );
lis_t( 'holder: "Sponsored" tooltip', false !== strpos( $html, 'role="tooltip"' ) && false !== strpos( $html, 'Sponsored' ) );
lis_t( 'holder: styles inlined once', 1 === substr_count( $html . $render( $plumb_l ), 'id="lis-heading-sponsor-style"' ) );
lis_t( 'accepts a slug', false !== strpos( $render( 'plumbers' ), 'Alder Plumbing' ) );
lis_t( 'accepts a WP_Term', false !== strpos( $render( get_term( $plumb_l ) ), 'Alder Plumbing' ) );

/* ---------- Not shown on other headings ---------- */

lis_t( 'other heading (Bakeries): no lockup', '' === lis_t_as( 'visitor', function () use ( $render, $bake_l ) { return $render( $bake_l ); } ) );
lis_t( 'parent heading (Home Services): child holder not shown', '' === lis_t_as( 'visitor', function () use ( $render, $home_l ) { return $render( $home_l ); } ) );
$parent_vendor = lis_t_vendor( 'Hemlock Handyman', $home_v, $handy );
$plumb_html    = $render( $plumb_l );
lis_t( 'parent holder does not take over the child heading', false !== strpos( $plumb_html, 'Alder Plumbing' ) && false === strpos( $plumb_html, 'Hemlock' ) );
lis_t( 'parent heading shows its own holder', false !== strpos( $render( $home_l ), 'Hemlock Handyman' ) );
wp_delete_post( $parent_vendor, true );

/* ---------- Fallbacks ---------- */

update_post_meta( $pending, '_lis_pv_listing_id', $aspen );
wp_update_post( array( 'ID' => $pending, 'post_title' => 'Aspen Pipes' ) );
$plain = $render( $plumb_l );
lis_t( 'no card, no logo: name only', false !== strpos( $plain, 'lis-hs--plain' ) && false !== strpos( $plain, 'Aspen Pipes' ) && false === strpos( $plain, '<img' ) );
update_post_meta( $aspen, '_lis_listing_logo_id', lis_t_image( 'Aspen logo', 300, 300 ) );
$logo = $render( $plumb_l );
lis_t( 'no card, has logo: logo shows', false !== strpos( $logo, 'lis-hs__art--logo' ) && false !== strpos( $logo, '<img' ) );

/* ---------- Never shown ---------- */

update_post_meta( $pending, '_lis_pv_house', '1' );
lis_t( 'house slot: no lockup', '' === lis_t_as( 'visitor', function () use ( $render, $plumb_l ) { return $render( $plumb_l ); } ) );
delete_post_meta( $pending, '_lis_pv_house' );

wp_update_post( array( 'ID' => $aspen, 'post_status' => 'draft' ) );
wp_update_post( array( 'ID' => $pending, 'post_title' => 'Nowhere Link Co' ) );
lis_t( 'holder with nothing to link to: no lockup', '' === lis_t_as( 'visitor', function () use ( $render, $plumb_l ) { return $render( $plumb_l ); } ) );
wp_update_post( array( 'ID' => $aspen, 'post_status' => 'publish' ) );

add_filter( 'lis_directory_heading_sponsor_enabled', '__return_false' );
lis_t( 'switched off by filter: nothing', '' === $render( $plumb_l ) );
remove_filter( 'lis_directory_heading_sponsor_enabled', '__return_false' );

lis_t( 'unknown category: nothing', '' === $render( 'no-such-heading' ) );

/* ---------- Escaping ---------- */

update_post_meta( $pending, '_lis_pv_listing_id', $alder );
wp_update_post( array( 'ID' => $pending, 'post_title' => 'Alder <b>Plumbing</b>' ) );
$esc = $render( $plumb_l );
lis_t( 'business name is escaped', false === strpos( $esc, '<b>Plumbing</b>' ) );
wp_update_post( array( 'ID' => $pending, 'post_title' => 'Alder Plumbing' ) );

/* ---------- On the All Listings page ---------- */

$grid = function ( $cat ) {
	$_GET = $cat ? array( 'lis_category' => $cat ) : array();
	global $post;
	$post = get_post( (int) get_page_by_path( 'local-business' )->ID ); // phpcs:ignore
	setup_postdata( $post );
	$out = do_shortcode( '[lis_listing_grid layout="photo"]' );
	wp_reset_postdata();
	$_GET = array();
	return $out;
};
$page = lis_t_as( 'visitor', function () use ( $grid ) { return $grid( 'plumbers' ); } );
lis_t( 'All Listings ?lis_category=plumbers: lockup in the header', false !== strpos( $page, 'data-lis-heading-sponsor="plumbers"' ) && strpos( $page, 'data-lis-heading-sponsor' ) < strpos( $page, 'lis-v2-bar' ) );
lis_t( 'All Listings ?lis_category=plumbers: under the title', strpos( $page, '<h1 class="lis-v2-h1">Plumbers</h1>' ) < strpos( $page, 'data-lis-heading-sponsor' ) );
$all = lis_t_as( 'visitor', function () use ( $grid ) { return $grid( '' ); } );
lis_t( 'All Listings unfiltered: no lockup', false === strpos( $all, 'data-lis-heading-sponsor' ) );
$bakes = lis_t_as( 'visitor', function () use ( $grid ) { return $grid( 'bakeries' ); } );
lis_t( 'All Listings ?lis_category=bakeries: no lockup', false === strpos( $bakes, 'data-lis-heading-sponsor' ) );

echo "\n" . ( $failed ? 'FAILED: ' . $failed : 'ALL PASSED' ) . "\n";
echo "\nFor looking around: " . add_query_arg( 'lis_category', 'plumbers', get_permalink( $grid_page ) ) . " and " . get_term_link( $plumb_l ) . "\n";
