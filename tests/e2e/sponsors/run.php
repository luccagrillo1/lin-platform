<?php
/**
 * Page sponsor checks (LIS Directory 0.84.0), run inside WordPress Playground.
 * Never shipped (tests/ isn't in the deploy artifact) and refuses to run on
 * anything but a local host. See README.md here for how to run it.
 *
 * Seeds its own data each run: an owner, five listings with business cards,
 * the Page Sponsor product with prices, the sponsor page, and pages for the
 * calendar. Prints one line per check and ends with "ALL PASSED" or "FAILED: n".
 */

// Show a fatal error here instead of WordPress's generic "critical error" page.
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

wp_set_current_user( 0 );

/* ---------- Seed ---------- */

// A clean slate: drop sponsors from earlier runs.
foreach ( get_posts( array( 'post_type' => 'lis_sponsor', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $old ) {
	wp_delete_post( $old, true );
}

$owner = get_user_by( 'login', 'sponsor_owner' );
$owner_id = $owner ? $owner->ID : wp_insert_user( array( 'user_login' => 'sponsor_owner', 'user_pass' => 'sponsor-test-pass', 'user_email' => 'owner@example.test', 'role' => 'subscriber' ) );

/** A 350×200 PNG business card, made with GD if it's there, else a 1×1 PNG. */
function lis_t_card( $label ) {
	$upload = wp_upload_dir();
	$file   = trailingslashit( $upload['path'] ) . sanitize_title( $label ) . '-card.png';
	if ( function_exists( 'imagecreatetruecolor' ) ) {
		$im = imagecreatetruecolor( 700, 400 );
		imagefill( $im, 0, 0, imagecolorallocate( $im, wp_rand( 20, 200 ), wp_rand( 20, 120 ), wp_rand( 20, 200 ) ) );
		imagestring( $im, 5, 40, 180, $label, imagecolorallocate( $im, 255, 255, 255 ) );
		imagepng( $im, $file );
	} else {
		file_put_contents( $file, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ) );
	}
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $label . ' card', 'post_status' => 'inherit' ), $file );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return $id;
}

$listings = array();
foreach ( array( 'Alder Plumbing', 'Birch Bakery', 'Cedar Books', 'Dogwood Dental', 'Elm Electric' ) as $i => $name ) {
	$existing = get_page_by_title( $name, OBJECT, 'lis_listing' ); // phpcs:ignore
	$id       = $existing ? $existing->ID : wp_insert_post( array( 'post_type' => 'lis_listing', 'post_status' => 'publish', 'post_title' => $name, 'post_author' => $owner_id ) );
	if ( ! get_post_meta( $id, '_lis_listing_business_card_id', true ) ) {
		update_post_meta( $id, '_lis_listing_business_card_id', lis_t_card( $name ) );
	}
	$listings[] = (int) $id;
}
$no_card = get_page_by_title( 'Fir Farm', OBJECT, 'lis_listing' ); // phpcs:ignore
$no_card = $no_card ? $no_card->ID : wp_insert_post( array( 'post_type' => 'lis_listing', 'post_status' => 'publish', 'post_title' => 'Fir Farm', 'post_author' => $owner_id ) );

// Pages: calendar and the sponsor page.
if ( ! get_page_by_path( 'event-calendar' ) ) {
	wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Event Calendar', 'post_name' => 'event-calendar', 'post_content' => '[lis_events_calendar]' ) );
}
if ( ! (int) get_option( 'lis_directory_sponsor_page_id' ) ) {
	update_option( 'lis_directory_sponsor_page_id', wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Sponsor a Page', 'post_name' => 'sponsor', 'post_content' => '[lis_sponsor_offer]' ) ) );
}
flush_rewrite_rules();

/* ---------- Product ---------- */

// Start from no product, so every run checks the generator from scratch.
$old_pid = lis_directory_get_sponsor_product_id();
if ( $old_pid && ( $old = wc_get_product( $old_pid ) ) ) {
	foreach ( $old->get_children() as $child ) {
		wp_delete_post( $child, true );
	}
	wp_delete_post( $old_pid, true );
}
delete_option( 'lis_directory_sponsor_product_id' );

$gen = lis_directory_generate_sponsor_product();
lis_t( 'product generator runs', ! is_wp_error( $gen ), is_wp_error( $gen ) ? $gen->get_error_message() : '' );
$pid = lis_directory_get_sponsor_product_id();
$product = wc_get_product( $pid );
lis_t( 'product is a draft with 4 variations', $product && 'draft' === $product->get_status() && 4 === count( $product->get_children() ), $product ? $product->get_status() . ', ' . count( $product->get_children() ) : 'none' );
$again = lis_directory_generate_sponsor_product();
lis_t( 'running it again adds nothing', ! is_wp_error( $again ) && 0 === $again['added'] && 4 === count( wc_get_product( $pid )->get_children() ) );

lis_t( 'not on sale while unpriced and draft', ! lis_directory_sponsor_is_on_sale( 'events', 'month' ) );

foreach ( array( 'events', 'jobs' ) as $p ) {
	foreach ( array( 'month' => '40', 'year' => '400' ) as $b => $price ) {
		$v = wc_get_product( lis_directory_get_sponsor_variation( $p, $b ) );
		$v->set_regular_price( $price );
		$v->save();
	}
}
$product = wc_get_product( $pid );
$product->set_status( 'publish' );
$product->save();
WC_Product_Variable::sync( $pid );
lis_t( 'on sale once priced and published', lis_directory_sponsor_is_on_sale( 'events', 'month' ) && lis_directory_sponsor_is_on_sale( 'jobs', 'year' ) );
lis_t( 'price text', '$40.00 / month' === html_entity_decode( lis_directory_sponsor_price_text( 'events', 'month' ) ), lis_directory_sponsor_price_text( 'events', 'month' ) );

/* ---------- Eligibility ---------- */

lis_t( 'listing without a business card is refused', false !== strpos( lis_directory_sponsor_listing_problem( $no_card, 'events' ), 'business card' ) );
lis_t( 'listing with a card is fine', '' === lis_directory_sponsor_listing_problem( $listings[0], 'events' ) );
lis_t( 'unknown page is refused', '' !== lis_directory_sponsor_listing_problem( $listings[0], 'homepage' ) );
$draft = wp_insert_post( array( 'post_type' => 'lis_listing', 'post_status' => 'draft', 'post_title' => 'Draft Co', 'post_author' => $owner_id ) );
update_post_meta( $draft, '_lis_listing_business_card_id', get_post_meta( $listings[0], '_lis_listing_business_card_id', true ) );
lis_t( 'unpublished listing is refused', false !== strpos( lis_directory_sponsor_listing_problem( $draft, 'events' ), 'published' ) );
wp_delete_post( $draft, true );

/* ---------- Cap ---------- */

lis_t( '3 spots open to start', 3 === lis_directory_sponsor_spots_left( 'events' ) && 3 === lis_directory_sponsor_spots_left( 'jobs' ) );
$s = array();
for ( $i = 0; $i < 3; $i++ ) {
	$s[ $i ] = lis_directory_create_sponsor( $listings[ $i ], 'events' );
	$r       = lis_directory_set_sponsor_status( $s[ $i ], 'active' );
	lis_t( 'activate sponsor ' . ( $i + 1 ), true === $r );
}
lis_t( 'creating the same sponsor again reuses it', lis_directory_create_sponsor( $listings[0], 'events' ) === $s[0] );
lis_t( 'events full', 0 === lis_directory_sponsor_spots_left( 'events' ) );
lis_t( 'jobs untouched', 3 === lis_directory_sponsor_spots_left( 'jobs' ) );
$fourth = lis_directory_create_sponsor( $listings[3], 'events' );
$r      = lis_directory_set_sponsor_status( $fourth, 'active' );
lis_t( 'a 4th activation is refused', is_wp_error( $r ) && 'lis_sponsor_full' === $r->get_error_code() );
lis_t( 'the 4th stays pending', 'pending' === get_post_meta( $fourth, '_lis_sp_status', true ) );
$var_events = wc_get_product( lis_directory_get_sponsor_variation( 'events', 'month' ) );
lis_t( 'full page: variation not purchasable', ! $var_events->is_purchasable() );
lis_t( 'full page: not on sale', ! lis_directory_sponsor_is_on_sale( 'events', 'month' ) );
lis_t( 'an existing sponsor is told so', false !== strpos( lis_directory_sponsor_listing_problem( $listings[0], 'events' ), 'already' ) );

// An end date in the past frees the spot.
update_post_meta( $s[2], '_lis_sp_end', gmdate( 'Y-m-d', time() - 3 * DAY_IN_SECONDS ) );
lis_t( 'past end date frees a spot', 1 === lis_directory_sponsor_spots_left( 'events' ) );
lis_t( 'past end date: not live', ! lis_directory_sponsor_is_live( $s[2] ) );
delete_post_meta( $s[2], '_lis_sp_end' );

// An unpublished listing hides the card but keeps the spot.
wp_update_post( array( 'ID' => $listings[1], 'post_status' => 'draft' ) );
lis_t( 'hidden listing keeps its spot', 0 === lis_directory_sponsor_spots_left( 'events' ) );
lis_t( 'hidden listing is not live', ! lis_directory_sponsor_is_live( $s[1] ) );
wp_update_post( array( 'ID' => $listings[1], 'post_status' => 'publish' ) );

/* ---------- Display ---------- */

update_option( 'lis_directory_sponsor_slots_enabled', '0' );
lis_t( 'off: visitors see nothing', '' === lis_directory_render_sponsor_slot( 'events' ) );
wp_set_current_user( 1 );
$html = lis_directory_render_sponsor_slot( 'events' );
lis_t( 'off: admin sees a preview', false !== strpos( $html, 'Admin preview' ) );
wp_set_current_user( 0 );
update_option( 'lis_directory_sponsor_slots_enabled', '1' );
$html = lis_directory_render_sponsor_slot( 'events' );
lis_t( 'on: house card first', false !== strpos( $html, 'Sponsor this page' ) && strpos( $html, 'Sponsor this page' ) < strpos( $html, 'lis-sponsor-card--sponsor' ) );
lis_t( 'on: 4 slides (house + 3)', 4 === substr_count( $html, 'data-lis-sponsor-slide' ) );
lis_t( 'on: 3 sponsor cards, linked to listings', 3 === substr_count( $html, 'lis-sponsor-card--sponsor' ) && false !== strpos( $html, get_permalink( $listings[0] ) ) );
lis_t( 'on: only the top card is reachable without JS', 3 === preg_match_all( '/data-lis-sponsor-slide[^>]*\sinert>/', $html ) );
lis_t( 'on: a card stack, house card on top', false !== strpos( $html, 'lis-sponsor-slot__stack' ) && 1 === preg_match( '/data-lis-sponsor-slide data-pos="0" data-name=""/', $html ) );
lis_t( 'on: sponsor cards carry their listing name', false !== strpos( $html, 'data-name="' . esc_attr( get_the_title( $listings[0] ) ) . '"' ) );
lis_t( 'on: full stack needs no blanks', 0 === substr_count( $html, 'lis-sponsor-slot__ghost' ) );
lis_t( 'on: sold out text', false !== strpos( $html, 'All 3 spots are taken' ) );
lis_t( 'on: house card links to the sponsor page', false !== strpos( $html, 'placement=events' ) );
$jobs_html = lis_directory_render_sponsor_slot( 'jobs' );
lis_t( 'jobs: only the house card, 3 open', 1 === substr_count( $jobs_html, 'data-lis-sponsor-slide' ) && false !== strpos( $jobs_html, '3 of 3 spots open' ) );
lis_t( 'jobs: two "your card here" blanks fill the stack', 2 === substr_count( $jobs_html, 'lis-sponsor-slot__ghost' ) );
lis_t( 'unknown placement renders nothing', '' === lis_directory_render_sponsor_slot( 'nope' ) );

/* ---------- Calendar header (lis-events 1.28.0) ---------- */

$page = get_page_by_path( 'event-calendar' );
$GLOBALS['post'] = $page;
setup_postdata( $page );
$cal = do_shortcode( '[lis_events_calendar]' );
lis_t( 'calendar: our own header is drawn', false !== strpos( $cal, 'data-lis-cal-hero' ) && false !== strpos( $cal, 'Get out of' ) );
lis_t( 'calendar: header search and chips work without JS (?q= and ?when=)', false !== strpos( $cal, 'name="q"' ) && false !== strpos( $cal, 'when=weekend' ) );
lis_t( 'calendar: sponsor stack sits in the header', 1 === preg_match( '/lis-cal-hero__side.*lis-sponsor-slot__stack/s', $cal ) );
lis_t( 'calendar: old chips+card strip is gone', false === strpos( $cal, 'lis-cal-topzone' ) );
lis_t( 'calendar: add-event link in the header', 1 === preg_match( '/lis-cal-hero__line.*Add your event free/s', $cal ) );
update_option( 'lis_directory_sponsor_slots_enabled', '0' );
$cal_off = do_shortcode( '[lis_events_calendar]' );
lis_t( 'calendar, slot off: header stays, no stack, no empty column', false !== strpos( $cal_off, 'data-lis-cal-hero' ) && false === strpos( $cal_off, 'lis-sponsor-slot__stack' ) && false === strpos( $cal_off, 'has-stack' ) );
update_option( 'lis_directory_sponsor_slots_enabled', '1' );
add_filter( 'lis_events_calendar_header', '__return_false' );
lis_t( 'calendar: header can be switched off for the old banner', false === strpos( do_shortcode( '[lis_events_calendar]' ), 'data-lis-cal-hero' ) );
remove_filter( 'lis_events_calendar_header', '__return_false' );
// Pretend this is a request for the page, so is_singular() is true.
global $wp_query;
$wp_query->is_singular = true;
$wp_query->is_page     = true;
$wp_query->queried_object = $page;
lis_t( 'calendar page gets the lis-cal-v2 body class', in_array( 'lis-cal-v2', apply_filters( 'body_class', array() ), true ) );
add_filter( 'lis_events_calendar_header', '__return_false' );
lis_t( 'header switched off: page keeps its photo banner (no lis-cal-v2)', ! in_array( 'lis-cal-v2', apply_filters( 'body_class', array() ), true ) );
remove_filter( 'lis_events_calendar_header', '__return_false' );
$wp_query->is_singular = false;
$wp_query->is_page     = false;
wp_reset_postdata();

/* ---------- Orders ---------- */

lis_directory_set_sponsor_status( $s[2], 'expired' );
lis_t( 'expired sponsor frees a spot', 1 === lis_directory_sponsor_spots_left( 'events' ) );

/** A paid order for a sponsor spot, as checkout would make it. */
function lis_t_order( $listing_id, $placement, $billing = 'month', $meta = array() ) {
	$order = wc_create_order();
	foreach ( $meta as $k => $v ) {
		$order->update_meta_data( $k, $v );
	}
	$vid   = lis_directory_get_sponsor_variation( $placement, $billing );
	$item  = new WC_Order_Item_Product();
	$item->set_product( wc_get_product( $vid ) );
	$item->set_quantity( 1 );
	$item->add_meta_data( '_lis_sponsor_listing_id', $listing_id, true );
	$order->add_item( $item );
	$order->calculate_totals();
	$order->save();
	$order->update_status( 'processing' );
	return wc_get_order( $order->get_id() );
}

$o = lis_t_order( $listings[3], 'events' );
$sp4 = lis_directory_get_sponsor_for_listing( $listings[3], 'events' );
lis_t( 'paid order activates the sponsor', $sp4 && 'active' === get_post_meta( $sp4, '_lis_sp_status', true ) );
lis_t( 'order links back', (int) get_post_meta( $sp4, '_lis_sp_order_id', true ) === $o->get_id() );
lis_t( 'sponsor-only order is auto-completed', 'completed' === $o->get_status(), $o->get_status() );
$o->update_status( 'processing' );
$o->update_status( 'completed' );
lis_t( 'handled once (no duplicate sponsor)', 1 === count( get_posts( array( 'post_type' => 'lis_sponsor', 'fields' => 'ids', 'posts_per_page' => -1, 'meta_query' => array( array( 'key' => '_lis_sp_listing_id', 'value' => $listings[3] ), array( 'key' => '_lis_sp_placement', 'value' => 'events' ) ) ) ) ) );

$o5  = lis_t_order( $listings[4], 'events' );
$sp5 = lis_directory_get_sponsor_for_listing( $listings[4], 'events' );
lis_t( 'paid after the page filled: stays pending', $sp5 && 'pending' === get_post_meta( $sp5, '_lis_sp_status', true ) );
lis_t( 'paid after the page filled: order not auto-completed', 'processing' === $o5->get_status(), $o5->get_status() );
$notes = wc_get_order_notes( array( 'order_id' => $o5->get_id() ) );
lis_t( 'paid after the page filled: order note', (bool) array_filter( $notes, function ( $n ) {
	return false !== strpos( $n->content, 'pending' );
} ) );

$oj = lis_t_order( $listings[0], 'jobs', 'year' );
lis_t( 'same listing can sponsor jobs too', lis_directory_listing_is_sponsor( $listings[0], 'jobs' ) && 2 === lis_directory_sponsor_spots_left( 'jobs' ) );

// Mixed order (sponsor + something else) is left for a person to complete.
$mixed = wc_create_order();
$other = new WC_Product_Simple();
$other->set_name( 'Something else' );
$other->set_regular_price( '5' );
$other->set_status( 'publish' );
$other->save();
$mixed->add_product( $other, 1 );
$item = new WC_Order_Item_Product();
$item->set_product( wc_get_product( lis_directory_get_sponsor_variation( 'jobs', 'month' ) ) );
$item->add_meta_data( '_lis_sponsor_listing_id', $listings[1], true );
$mixed->add_item( $item );
$mixed->calculate_totals();
$mixed->save();
$mixed->update_status( 'processing' );
$mixed = wc_get_order( $mixed->get_id() );
lis_t( 'mixed order: sponsor activated', lis_directory_listing_is_sponsor( $listings[1], 'jobs' ) );
lis_t( 'mixed order: not auto-completed', 'processing' === $mixed->get_status(), $mixed->get_status() );

/* ---------- Add-to-cart guard ---------- */

if ( null === WC()->session ) {
	WC()->session = new WC_Session_Handler();
	WC()->session->init();
}
$jobs_vid = lis_directory_get_sponsor_variation( 'jobs', 'month' );
// ?add-to-cart=<variation id>: WooCommerce passes the variation id as the product.
lis_t( 'add-to-cart link naming the variation is refused', false === apply_filters( 'woocommerce_add_to_cart_validation', true, $jobs_vid, 1, '', array() ) );
// ?add-to-cart=<product>&variation_id=<variation>.
lis_t( 'add-to-cart link naming product + variation is refused', false === apply_filters( 'woocommerce_add_to_cart_validation', true, $pid, 1, $jobs_vid, array() ) );
lis_directory_sponsor_adding( true );
lis_t( 'the sponsor page\'s own add is allowed', true === apply_filters( 'woocommerce_add_to_cart_validation', true, $pid, 1, $jobs_vid, array() ) );
lis_directory_sponsor_adding( false );
wc_clear_notices();

/* ---------- Subscription on hold (0.86.2, decision 2026-12-20) ---------- */

// WooCommerce Subscriptions can't be installed here, so call the handlers with a stand-in subscription.
class LIS_T_Subscription {
	public $id;
	public $notes = array();
	public function __construct( $id ) { $this->id = $id; }
	public function get_id() { return $this->id; }
	public function add_order_note( $note ) { $this->notes[] = $note; }
}
$spj = lis_directory_get_sponsor_for_listing( $listings[0], 'jobs' );
update_post_meta( $spj, '_lis_sp_sub_id', 990001 );
$sub        = new LIS_T_Subscription( 990001 );
$jobs_open  = lis_directory_sponsor_spots_left( 'jobs' );
lis_directory_handle_sponsor_subscription_unpaid( $sub );
lis_t( 'on hold: sponsor becomes unpaid', 'unpaid' === get_post_meta( $spj, '_lis_sp_status', true ) );
lis_t( 'on hold: card comes off', ! lis_directory_sponsor_is_live( $spj ) );
lis_t( 'on hold: spot opens', $jobs_open + 1 === lis_directory_sponsor_spots_left( 'jobs' ) );
lis_directory_handle_sponsor_subscription_reactivated( $sub );
lis_t( 'paid again: sponsor back', 'active' === get_post_meta( $spj, '_lis_sp_status', true ) && lis_directory_sponsor_is_live( $spj ) );
// 0.87.6: a paid renewal order must not re-link the sponsor to itself (staging bug, 2026-12-21).
$lis_spj_order = (int) get_post_meta( $spj, '_lis_sp_order_id', true );
$lis_renewal_flag = function ( $is, $order ) { return $is || 'yes' === $order->get_meta( '_lis_t_renewal' ); };
add_filter( 'lis_directory_order_is_renewal', $lis_renewal_flag, 10, 2 );
lis_t_order( $listings[0], 'jobs', 'month', array( '_lis_t_renewal' => 'yes' ) );
remove_filter( 'lis_directory_order_is_renewal', $lis_renewal_flag, 10 );
lis_t( 'renewal paid: sponsor still linked to its subscription', 990001 === (int) get_post_meta( $spj, '_lis_sp_sub_id', true ), get_post_meta( $spj, '_lis_sp_sub_id', true ) );
lis_t( 'renewal paid: first order still recorded', $lis_spj_order === (int) get_post_meta( $spj, '_lis_sp_order_id', true ) );
lis_directory_handle_sponsor_subscription_unpaid( $sub );
lis_t( 'renewal paid, then on hold: card still comes off', 'unpaid' === get_post_meta( $spj, '_lis_sp_status', true ) );
lis_directory_handle_sponsor_subscription_reactivated( $sub );
$s2_status = get_post_meta( $s[2], '_lis_sp_status', true );
update_post_meta( $s[2], '_lis_sp_sub_id', 990002 );
lis_directory_handle_sponsor_subscription_unpaid( new LIS_T_Subscription( 990002 ) );
lis_t( 'on hold: a sponsor that isn\'t active is left alone', $s2_status === get_post_meta( $s[2], '_lis_sp_status', true ), $s2_status );
delete_post_meta( $s[2], '_lis_sp_sub_id' );

/* ---------- Offer page ---------- */

wp_set_current_user( $owner_id );
$offer = do_shortcode( '[lis_sponsor_offer]' );
lis_t( 'offer: events sold out, no form', false !== strpos( $offer, 'All 3 spots are taken' ) );
lis_t( 'offer: jobs form for the owner', false !== strpos( $offer, 'name="lis_sp_placement" value="jobs"' ) );
lis_t( 'offer: listing without a card is explained', false !== strpos( $offer, 'Fir Farm' ) && false !== strpos( $offer, 'business card image' ) );
lis_t( 'offer: both prices shown', false !== strpos( html_entity_decode( $offer ), '$40.00 / month' ) && false !== strpos( html_entity_decode( $offer ), '$400.00 / year' ) );
// 0.87.3: intro and ad preview, what you get for owners too, and a next step when no listing can sponsor yet.
lis_t( 'offer: intro and ad preview', false !== strpos( $offer, 'lis-sponsor-offer__intro' ) && false !== strpos( $offer, 'lis-sponsor-offer__preview-card' ) );
lis_t( 'offer: owner sees what they get', false !== strpos( $offer, 'Your business card in the Jobs board header' ) );
lis_t( 'offer: a real headline', false !== strpos( $offer, '<h1 class="lis-sponsor-offer__h1">' ) );
// 0.87.4: an unpriced billing period isn't on sale and leaves no empty price.
$lis_year_vid = lis_directory_get_sponsor_variation( 'jobs', 'year' );
$lis_year_old = get_post_meta( $lis_year_vid, '_regular_price', true );
$lis_year_v   = wc_get_product( $lis_year_vid );
$lis_year_v->set_regular_price( '' );
$lis_year_v->set_price( '' );
$lis_year_v->save();
$offer_month = do_shortcode( '[lis_sponsor_offer]' );
lis_t( 'offer: unpriced yearly is off sale', ! lis_directory_sponsor_is_on_sale( 'jobs', 'year' ) && false === strpos( $offer_month, 'value="year"' ) && false === strpos( $offer_month, '<li></li>' ) );
$lis_year_v->set_regular_price( $lis_year_old );
$lis_year_v->set_price( $lis_year_old );
$lis_year_v->save();
lis_t( 'offer: pages sit in one grid', 1 === substr_count( $offer, 'class="lis-sponsor-offer__pages"' ) );
$cardless = get_user_by( 'login', 'sponsor_cardless' );
$cardless = $cardless ? $cardless->ID : wp_insert_user( array( 'user_login' => 'sponsor_cardless', 'user_pass' => 'sponsor-test-pass', 'user_email' => 'cardless@example.test', 'role' => 'subscriber' ) );
if ( ! get_page_by_title( 'Spruce Cafe', OBJECT, 'lis_listing' ) ) { // phpcs:ignore
	wp_insert_post( array( 'post_type' => 'lis_listing', 'post_status' => 'publish', 'post_title' => 'Spruce Cafe', 'post_author' => $cardless ) );
}
if ( ! get_option( 'lis_directory_listing_edit_page_id' ) ) {
	update_option( 'lis_directory_listing_edit_page_id', wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Edit Listing', 'post_name' => 'edit-listing' ) ) );
}
wp_set_current_user( $cardless );
$offer_cardless = do_shortcode( '[lis_sponsor_offer]' );
lis_t( 'offer: no-card owner still sees the price', false !== strpos( html_entity_decode( $offer_cardless ), '$40.00 / month' ) && false === strpos( $offer_cardless, 'lis_sp_listing_id' ) );
lis_t( 'offer: no-card owner gets a next step with a button', false !== strpos( $offer_cardless, 'lis-sponsor-offer__step' ) && false !== strpos( $offer_cardless, 'Add a business card image &rarr;' ) && false !== strpos( $offer_cardless, 'Spruce Cafe' ) );
// 0.87.7: a free listing can't add a card, so the step points to the paid plans (decision 2026-12-21).
add_filter( 'lis_directory_edit_profile_locked', '__return_true' );
$offer_free = do_shortcode( '[lis_sponsor_offer]' );
remove_filter( 'lis_directory_edit_profile_locked', '__return_true' );
lis_t( 'offer: free no-card owner is sent to the paid plans', false !== strpos( $offer_free, 'comes with a paid plan' ) && false !== strpos( $offer_free, 'See paid plans &rarr;' ) && false === strpos( $offer_free, 'Add a business card image &rarr;' ) );
lis_t( 'offer: the plans button goes to the plans, not the edit form', 1 === preg_match( '#<a class="lis-sponsor-offer__buy" href="' . preg_quote( esc_url( lis_directory_vf_url( 'plans' ) ), '#' ) . '">See paid plans#', $offer_free ) );
wp_set_current_user( $owner_id );
// 0.87.2: log in links go to the site's own sign-in page (WP User Manager), not wp-login.php.
$lis_login_page = get_page_by_path( 'account-login' );
$lis_login_page = $lis_login_page ? $lis_login_page->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Log in', 'post_name' => 'account-login', 'post_content' => '[wpum_login_form]' ) );
if ( function_exists( 'wpum_assign_core_page' ) ) {
	wpum_assign_core_page( 'login', $lis_login_page );
} else {
	$wpum = get_option( 'wpum_settings', array() );
	$wpum['login_page'] = array( $lis_login_page );
	update_option( 'wpum_settings', $wpum );
	global $wpum_options;
	$wpum_options = $wpum;
}
$lis_login = get_permalink( $lis_login_page );
lis_t( 'login: WP User Manager is active', function_exists( 'wpum_login_url' ) );
lis_t( 'login: wp_login_url goes to the site sign-in page', 0 === strpos( wp_login_url( 'http://127.0.0.1/x/' ), $lis_login ) && false !== strpos( wp_login_url( 'http://127.0.0.1/x/' ), 'redirect_to=' ), wp_login_url( 'http://127.0.0.1/x/' ) );
add_filter( 'lis_directory_site_login_url', '__return_false' );
lis_t( 'login: filter off gives wp-login.php back', false !== strpos( wp_login_url(), 'wp-login.php' ) );
remove_filter( 'lis_directory_site_login_url', '__return_false' );

wp_set_current_user( 0 );
$offer = do_shortcode( '[lis_sponsor_offer]' );
lis_t( 'offer: log in button goes to the site sign-in page', false !== strpos( $offer, 'class="lis-sponsor-offer__buy" href="' . esc_url( $lis_login ) ) && false === strpos( $offer, 'wp-login.php' ) );
lis_t( 'offer: signed out gets a log in link', false !== strpos( $offer, 'Log in' ) && false === strpos( $offer, 'lis_sp_listing_id' ) );
// 0.87.1: signed out wasn't a dead end any more: price, what you get, a button, and log in returns to the box.
lis_t( 'offer: signed out sees the price', false !== strpos( html_entity_decode( $offer ), '$40.00 / month' ) && false !== strpos( html_entity_decode( $offer ), '$400.00 / year' ) );
lis_t( 'offer: signed out sees what they get', false !== strpos( $offer, 'lis-sponsor-offer__what' ) );
lis_t( 'offer: signed out gets a log in button', (bool) preg_match( '/<a class="lis-sponsor-offer__buy" href="[^"]*redirect_to=[^"]*"[^>]*>Log in to sponsor</', $offer ) );
lis_t( 'offer: log in returns to the jobs box', false !== strpos( urldecode( html_entity_decode( $offer ) ), 'placement=jobs#lis-sp-jobs' ) );
lis_t( 'offer: each box has its anchor', false !== strpos( $offer, 'id="lis-sp-jobs"' ) );
lis_t( 'offer: sold-out events has no button', false === strpos( urldecode( html_entity_decode( $offer ) ), 'placement=events#lis-sp-events' ) );

/* ---------- Leave the site ready for a browser check ---------- */

// Events: 3 live (Alder, Birch, Dogwood). Jobs: Alder + Birch. Slot on.
echo "\n" . ( $failed ? 'FAILED: ' . $failed : 'ALL PASSED' ) . "\n";
