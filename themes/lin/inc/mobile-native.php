<?php
/**
 * Phone polish on every front-end page (plan §3.6): no tap flash, no
 * double-tap wait, no selected button labels, press states on touch, and
 * dvh instead of vh. The rules and their reasons are in
 * assets/css/mobile-native.css; the check is in
 * docs/theme/audits/2026-12-22-mobile-native.md.
 *
 * Off until migrations/2026-12-22-mobile-native.php sets the option
 * `lin_mobile_native`. When on, it loads on every page, also pages still on
 * Astra's templates, because the fixes are about the browser, not about one
 * template. On test hosts only (lin_news_test_host()):
 *   ?lin_mobile=1   this request gets it, whatever the option says
 *   ?lin_mobile=0   this request doesn't, whatever the option says
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/news.php';

/**
 * Whether this request loads mobile-native.css.
 *
 * @return bool
 */
function lin_mobile_native_on() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only switch.
	if ( lin_news_test_host() && isset( $_GET['lin_mobile'] ) && in_array( $_GET['lin_mobile'], array( '0', '1' ), true ) ) {
		return '1' === $_GET['lin_mobile'];
	}
	// phpcs:enable
	return (bool) get_option( 'lin_mobile_native', false );
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! lin_mobile_native_on() ) {
			return;
		}
		$file = '/assets/css/mobile-native.css';
		$path = get_stylesheet_directory() . $file;
		if ( ! file_exists( $path ) ) {
			return;
		}
		// Versioned by content: the CDN keeps old copies of an unchanged address.
		wp_enqueue_style(
			'lin-mobile-native',
			get_stylesheet_directory_uri() . $file,
			array(),
			substr( md5_file( $path ), 0, 10 )
		);
	},
	40
);
