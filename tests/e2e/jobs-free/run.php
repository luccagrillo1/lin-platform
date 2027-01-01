<?php
/**
 * Job posts are free (decision 2026-12-19), checked inside WordPress Playground.
 * Same setup as ../sponsors (blueprint and README there); mount this folder at
 * /wordpress/lis-jobs-tests and open /lis-jobs-tests/run.php. Local hosts only.
 *
 * The point: a published, priced Job Posting product must not make anyone pay.
 */

register_shutdown_function( function () {
	$e = error_get_last();
	if ( $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) ) {
		echo "\nFATAL: " . $e['message'] . ' in ' . $e['file'] . ':' . $e['line'] . "\n";
	}
} );
define( 'WP_SANDBOX_SCRAPING', true ); // Let the fatal reach the shutdown handler above instead of the "critical error" page.

require dirname( __DIR__ ) . '/wp-load.php';

$host = wp_parse_url( home_url(), PHP_URL_HOST );
if ( ! in_array( $host, array( '127.0.0.1', 'localhost' ), true ) ) {
	http_response_code( 403 );
	exit( 'Local test site only.' );
}
header( 'Content-Type: text/plain; charset=utf-8' );

$failed = 0;
function lis_jt( $label, $ok, $detail = '' ) {
	global $failed;
	if ( ! $ok ) {
		$failed++;
	}
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . ( $detail ? ' — ' . $detail : '' ) . "\n";
}

/* ---------- Seed ---------- */

$owner    = get_user_by( 'login', 'job_owner' );
$owner_id = $owner ? $owner->ID : wp_insert_user( array( 'user_login' => 'job_owner', 'user_pass' => 'job-test-pass', 'user_email' => 'jobs@example.test', 'role' => 'subscriber' ) );

// A published, priced Job Posting product: the case that used to charge.
$product = new WC_Product_Simple();
$product->set_name( 'Job Posting' );
$product->set_status( 'publish' );
$product->set_virtual( true );
$product->set_regular_price( '25' );
$product->update_meta_data( '_lis_job_product', '1' );
$product_id = $product->save();
update_option( 'lis_directory_job_product_id', $product_id );

// "Post a job" and "My jobs" pages.
foreach ( array( 'lis_directory_job_submit_page_id' => array( 'Post a Job Opening', 'post-job-opening', '[lis_job_submit]' ), 'lis_directory_job_dashboard_page_id' => array( 'My Job Postings', 'my-job-postings', '[lis_job_dashboard]' ) ) as $opt => $pg ) {
	if ( ! (int) get_option( $opt ) || 'publish' !== get_post_status( (int) get_option( $opt ) ) ) {
		update_option( $opt, wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $pg[0], 'post_name' => $pg[1], 'post_content' => $pg[2] ) ) );
	}
}

$live = wp_insert_post( array( 'post_type' => 'lis_job', 'post_status' => 'publish', 'post_title' => 'Line cook ' . wp_rand(), 'post_author' => $owner_id ) );
$stuck = wp_insert_post( array( 'post_type' => 'lis_job', 'post_status' => 'draft', 'post_title' => 'Stuck awaiting payment ' . wp_rand(), 'post_author' => $owner_id ) );
update_post_meta( $stuck, '_lis_job_awaiting_payment', 1 );
$expired = wp_insert_post( array( 'post_type' => 'lis_job', 'post_status' => 'draft', 'post_title' => 'Expired post ' . wp_rand(), 'post_author' => $owner_id ) );
update_post_meta( $expired, '_lis_job_expired', 1 );

/* ---------- Free ---------- */

lis_jt( 'jobs are not paid', false === lis_directory_jobs_are_paid() );
lis_jt( 'no checkout URL, even with a published priced product', '' === lis_directory_get_job_checkout_url( $live ) );
lis_jt( 'no price text', '' === lis_directory_get_job_price_text() );

if ( null === WC()->session ) {
	WC()->session = new WC_Session_Handler();
	WC()->session->init();
}
$_REQUEST['lis_job_id'] = $live;
wp_set_current_user( $owner_id );
lis_jt( 'adding the Job Posting product to a cart is refused', false === apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, 1 ) );
unset( $_REQUEST['lis_job_id'] );
wc_clear_notices();

$form = do_shortcode( '[lis_job_submit]' );
lis_jt( 'post form says free', false !== strpos( $form, 'Free, and live as soon as you save it' ) );
lis_jt( 'post form shows no price', false === strpos( $form, 'You\'ll pay at checkout' ) );

$dash = do_shortcode( '[lis_job_dashboard]' );
lis_jt( 'dashboard: no Pay & publish', false === strpos( $dash, 'Pay &amp; publish' ) );
lis_jt( 'dashboard: no Extend', false === strpos( $dash, '>Extend<' ) );
lis_jt( 'dashboard: stuck post can be published free', false !== strpos( $dash, 'Publish (free)' ) && false !== strpos( $dash, 'job_id=' . $stuck ) );
lis_jt( 'dashboard: stuck post is "Not published"', false !== strpos( $dash, 'Not published' ) && false === strpos( $dash, 'Awaiting payment' ) );
lis_jt( 'dashboard: expired post renews free', false !== strpos( $dash, 'Renew (free)' ) );

$_GET['job_id'] = $stuck;
$edit_form      = do_shortcode( '[lis_job_submit]' );
unset( $_GET['job_id'] );
lis_jt( 'edit form on the stuck post offers Publish', false !== strpos( $edit_form, 'do=publish' ) );

/* ---------- Paid mode can still be switched on in code ---------- */

add_filter( 'lis_directory_jobs_paid', '__return_true' );
lis_jt( 'with the filter on, checkout comes back', '' !== lis_directory_get_job_checkout_url( $live ) );
lis_jt( 'with the filter on, the stuck post is "Awaiting payment"', 'Awaiting payment' === lis_directory_get_job_status_label( $stuck ) );
remove_filter( 'lis_directory_jobs_paid', '__return_true' );

wp_set_current_user( 0 );
echo "\n" . ( $failed ? 'FAILED: ' . $failed : 'ALL PASSED' ) . "\n";
echo "STUCK_JOB_ID=$stuck\n";
