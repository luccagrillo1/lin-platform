<?php
/**
 * The business listing archives: /listings/ (post type lis_listing) and the
 * listing category pages (/listing-category/<slug>/, taxonomy
 * lis_listing_category), made independent of Astra's CSS.
 *
 * lis-directory's own template (plugins/lis-directory/templates/archive-listing.php,
 * routed by includes/listings-template.php) already draws everything between
 * the header and the footer: title, heading sponsor, search form, toolbar,
 * cards, pagination, empty message. Featured listings come first there
 * (decision 2026-12-22); nothing here touches the query or the order. What it
 * still takes from Astra is the base CSS of the elements it prints (body type
 * and colors, the H1, links, buttons, the search inputs and select, lists,
 * images) and the content column (.ast-container). assets/css/listing-archive.css
 * carries exactly those rules, scoped to body.lin-listing-archive, so these
 * pages keep their look when Astra's stylesheets are gone. While Astra is
 * still the parent both apply and agree. The page frame (get_header /
 * get_footer) is the header and footer work's, not this file's.
 *
 * Off until switched on: view "listing-archive" in the option
 * `lin_blog_lists` (LIN_NEWS_OPTION, inc/news.php), set only by
 * migrations/2026-12-22-listing-archives.php (dry run, apply, rollback).
 *
 * Preview on staging and local hosts (never production), per request:
 *   ?lin_listing_archive=1   this request uses lin's CSS, whatever the option says
 *   ?lin_listing_archive=0   it doesn't, whatever the option says
 *
 * There is deliberately no archive-lis_listing.php or
 * taxonomy-lis_listing_category.php in the theme: the plugin's
 * locate_template() would pick them up for every visitor as soon as they
 * deploy.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/news.php';

/**
 * Which lin view of this file this request is: 'listing-archive' or ''.
 *
 * @return string
 */
function lin_listing_archive_view() {
	if ( is_post_type_archive( 'lis_listing' ) || is_tax( 'lis_listing_category' ) ) {
		return 'listing-archive';
	}
	return '';
}

/**
 * The ?lin_listing_archive preview for this request: '1', '0', or '' for none.
 * Only on staging and local hosts (lin_news_test_host()).
 *
 * @return string
 */
function lin_listing_archive_preview() {
	if ( ! lin_news_test_host() ) {
		return '';
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only switch.
	if ( isset( $_GET['lin_listing_archive'] ) && in_array( $_GET['lin_listing_archive'], array( '0', '1' ), true ) ) {
		return (string) $_GET['lin_listing_archive'];
	}
	// phpcs:enable
	return '';
}

/**
 * Whether lin styles this request's listing archive.
 *
 * @return bool
 */
function lin_listing_archive_on() {
	if ( '' === lin_listing_archive_view() ) {
		return false;
	}
	$preview = lin_listing_archive_preview();
	if ( '' !== $preview ) {
		return '1' === $preview;
	}
	return in_array( 'listing-archive', (array) get_option( LIN_NEWS_OPTION, array() ), true );
}

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( lin_listing_archive_on() ) {
			$classes[] = 'lin-listing-archive';
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$file = '/assets/css/listing-archive.css';
		if ( ! lin_listing_archive_on() || ! file_exists( get_stylesheet_directory() . $file ) ) {
			return;
		}
		/*
		 * After the plugin's listings.css (its template enqueues it before
		 * get_header()), so equal-specificity rules resolve as they do against
		 * Astra's CSS today. No dependency on an Astra handle: a missing
		 * dependency would stop the file from printing once Astra is gone.
		 */
		$deps = wp_style_is( 'lis-directory-listings', 'registered' ) ? array( 'lis-directory-listings' ) : array();
		wp_enqueue_style(
			'lin-listing-archive',
			get_stylesheet_directory_uri() . $file,
			$deps,
			substr( md5_file( get_stylesheet_directory() . $file ), 0, 10 )
		);
	},
	30
);
