<?php
/**
 * Single real-estate listings (a `lis_listing` of type For Rent / For Sale),
 * made independent of Astra's CSS.
 *
 * The page is drawn by the LIS Directory plugin's own template,
 * plugins/lis-directory/templates/single-real-estate.php (routed in its
 * includes/listings-template.php). That template uses no Astra function and
 * no comments_template(); the only things it takes from Astra are the page
 * frame (get_header() / get_footer(), left as they are) and a few rules of
 * Astra's CSS. assets/css/single-real-estate.css carries those rules with
 * Astra's values, so the page looks the same when Astra's CSS is gone. No
 * Code Snippet styles this content (the plugin's directory-skin.css already
 * carries those rules).
 *
 * Off until switched on, in the same option as News (`lin_blog_lists`, see
 * inc/news.php):
 *   listing-real-estate  single listings whose type is real-estate-rent or
 *                        real-estate-sale (lis_directory_is_real_estate_listing()).
 *                        Ordinary listings are left alone (inc/listings.php).
 * Set only by migrations/2026-12-22-real-estate-listings.php, with a dry run
 * and a rollback.
 *
 * Preview on staging and local hosts (never production), per request:
 *   ?lin_listing_re=1 / ?lin_listing_re=0   with lin's CSS / without
 *
 * Nothing here adds a template file to the theme's root folder: the plugin
 * would use a root single-lis_listing-real-estate.php for every visitor as
 * soon as it deployed.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/news.php';

const LIN_LISTING_RE_VIEW = 'listing-real-estate';

/**
 * Whether this request is a single real-estate listing (the plugin's own check).
 *
 * @return bool
 */
function lin_listing_re_request() {
	return is_singular( 'lis_listing' )
		&& function_exists( 'lis_directory_is_real_estate_listing' )
		&& lis_directory_is_real_estate_listing( get_queried_object_id() );
}

/**
 * The ?lin_listing_re preview for this request: '1', '0', or '' for none.
 * Only on staging and local hosts (lin_news_test_host()).
 *
 * @return string
 */
function lin_listing_re_preview() {
	if ( ! lin_news_test_host() ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only switch.
	if ( isset( $_GET['lin_listing_re'] ) && in_array( $_GET['lin_listing_re'], array( '0', '1' ), true ) ) {
		return (string) $_GET['lin_listing_re']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	return '';
}

/**
 * Whether lin's real-estate listing view is on for this request.
 *
 * @return bool
 */
function lin_listing_re_on() {
	if ( ! lin_listing_re_request() ) {
		return false;
	}
	$preview = lin_listing_re_preview();
	if ( '' !== $preview ) {
		return '1' === $preview;
	}
	return in_array( LIN_LISTING_RE_VIEW, (array) get_option( LIN_NEWS_OPTION, array() ), true );
}

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( lin_listing_re_on() ) {
			$classes[] = 'lin-listing-re';
		}
		return $classes;
	}
);

/*
 * Printed after Astra's stylesheet (and after the plugin's listings.css, which
 * the template enqueues first), the place Astra's rules have today. No
 * dependency on Astra's handle: Astra enqueues at priority 1, so its CSS
 * prints first anyway, and the file keeps loading once Astra is gone.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$file = '/assets/css/single-real-estate.css';
		if ( ! lin_listing_re_on() || ! file_exists( get_stylesheet_directory() . $file ) ) {
			return;
		}
		wp_enqueue_style(
			'lin-single-real-estate',
			get_stylesheet_directory_uri() . $file,
			array(),
			md5_file( get_stylesheet_directory() . $file )
		);
	},
	30
);
