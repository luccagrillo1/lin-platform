<?php
/**
 * The site search results page (/?s=…), styled by lin instead of Astra.
 *
 * Every search on this site, the header box and WordPress's own ?s=, lands on
 * the LIS Directory results page: plugins/lis-directory/includes/site-search.php
 * sends is_search() to templates/site-search.php (template_include, priority 99)
 * while its switch (option lis_directory_site_search) is on, as it is on staging
 * and production. That template's markup doesn't use Astra; only its look leans
 * on Astra's CSS and Code Snippet #68 (body line height, h2 spacing, images, the
 * clear button's hover, the focused field's text, text selection, 16px field
 * on phones). assets/css/search.css carries exactly those rules, scoped to
 * body.lin-search, so the page looks the same without them.
 *
 * Nothing is drawn by a lin template, and there is deliberately no search.php in
 * the theme: WordPress would pick it for every visitor as soon as it deploys, and
 * with the plugin's switch off, Astra's search.php is the fallback the plugin
 * promises. The page frame (get_header() / get_footer()) is the theme's, as on
 * every lin page.
 *
 * Off until switched on, as view "search" in the option `lin_blog_lists` (see
 * inc/news.php), set only by migrations/2026-12-22-search.php (dry run, apply,
 * rollback).
 *
 * Preview on staging and local hosts (never production), per request:
 *   ?s=coffee&lin_search=1   lin's CSS, whatever the option says
 *   ?s=coffee&lin_search=0   without it, whatever the option says
 *
 * Search pages stay noindex: the plugin's wp_robots filter and SEOPress set it,
 * and nothing here touches robots.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/news.php';

/**
 * Whether this request is the LIS site search results page.
 *
 * @return bool
 */
function lin_search_view() {
	return function_exists( 'lis_directory_site_search_is_results' ) && lis_directory_site_search_is_results();
}

/**
 * The ?lin_search preview for this request: '1', '0', or '' for none.
 * Only on staging and local hosts (lin_news_test_host()).
 *
 * @return string
 */
function lin_search_preview() {
	if ( ! lin_news_test_host() ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only switch.
	if ( isset( $_GET['lin_search'] ) && in_array( $_GET['lin_search'], array( '0', '1' ), true ) ) {
		return (string) $_GET['lin_search']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	return '';
}

/**
 * Whether lin styles the search results page on this request.
 *
 * @return bool
 */
function lin_search_on() {
	if ( ! lin_search_view() ) {
		return false;
	}
	$preview = lin_search_preview();
	if ( '' !== $preview ) {
		return '1' === $preview;
	}
	return in_array( 'search', (array) get_option( LIN_NEWS_OPTION, array() ), true );
}

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( lin_search_on() ) {
			$classes[] = 'lin-search';
		}
		return $classes;
	}
);

/*
 * Priority 30: after the plugin's site-search.css (priority 10), so equal-weight
 * rules land the way Astra's do today. No dependency on Astra's stylesheet: this
 * file has to keep loading once Astra is gone.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$file = '/assets/css/search.css';
		if ( ! lin_search_on() || ! file_exists( get_stylesheet_directory() . $file ) ) {
			return;
		}
		wp_enqueue_style(
			'lin-search',
			get_stylesheet_directory_uri() . $file,
			array(),
			substr( md5_file( get_stylesheet_directory() . $file ), 0, 10 )
		);
	},
	30
);
