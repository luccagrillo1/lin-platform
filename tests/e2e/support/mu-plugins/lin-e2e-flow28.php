<?php
/**
 * Test-only helpers for flow 28 (lin's own breadcrumb bar, themes/lin/inc/breadcrumbs.php).
 * Inert off localhost, like lin-e2e.php.
 *
 *   /?lin_e2e=f28_seed&case=staging|reset   saves staging's breadcrumb settings
 *                         (copied 2026-12-25; production has the same) into
 *                         astra-settings, or puts astra-settings back
 *   /?lin_e2e=f28_css     Astra's breadcrumb CSS for the saved settings, and
 *                         lin's assets/css/breadcrumbs.css
 *   any page with ?lin_e2e_f28=1   prints, before </body>, a JSON script
 *                         #lin-e2e-f28 with what Astra printed on
 *                         astra_header_after at priority 15, lin's markup for the
 *                         same request, and whether lin would show it
 *
 * Astra caches its settings per request, so seeding and reading are separate requests.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f28_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f28_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

add_action( 'template_redirect', function () {
	$action = isset( $_GET['lin_e2e'] ) ? sanitize_key( wp_unslash( $_GET['lin_e2e'] ) ) : ''; // phpcs:ignore

	if ( 'f28_seed' === $action ) {
		if ( false === get_option( 'lin_e2e_f28_backup', false ) ) {
			update_option( 'lin_e2e_f28_backup', array( 'settings' => get_option( 'astra-settings', null ) ), false );
		}
		$backup = get_option( 'lin_e2e_f28_backup' );
		if ( isset( $_GET['case'] ) && 'reset' === $_GET['case'] ) { // phpcs:ignore
			null === $backup['settings'] ? delete_option( 'astra-settings' ) : update_option( 'astra-settings', $backup['settings'] );
			delete_option( 'lin_e2e_f28_backup' );
			wp_send_json( array( 'ok' => true ) );
		}
		$settings = is_array( $backup['settings'] ) ? $backup['settings'] : array();
		$seed     = json_decode( '{"breadcrumb-active-color-responsive": {"desktop": "var(--ast-global-color-6)", "mobile": "", "tablet": ""}, "breadcrumb-bg-color": {"desktop": "var(--ast-global-color-3)", "mobile": "", "tablet": ""}, "breadcrumb-disable-404-page": false, "breadcrumb-disable-home-page": false, "breadcrumb-font-extras": {"letter-spacing": 1, "letter-spacing-unit": "px", "line-height": 1, "line-height-unit": "em", "text-decoration": "", "text-transform": "uppercase"}, "breadcrumb-font-family": "inherit", "breadcrumb-font-size": {"desktop": 11, "desktop-unit": "px", "mobile": "", "mobile-unit": "px", "tablet": "", "tablet-unit": "px"}, "breadcrumb-font-weight": "600", "breadcrumb-hover-color-responsive": {"desktop": "var(--ast-global-color-6)", "mobile": "", "tablet": ""}, "breadcrumb-position": "astra_header_after", "breadcrumb-separator": "\\u00000bb", "breadcrumb-separator-color": {"desktop": "var(--ast-global-color-6)", "mobile": "", "tablet": ""}, "breadcrumb-separator-selector": "\\\\002F", "breadcrumb-spacing": {"desktop": {"bottom": "10", "left": "40", "right": "40", "top": "10"}, "desktop-unit": "px", "mobile": {"bottom": "", "left": "", "right": "", "top": ""}, "mobile-unit": "px", "tablet": {"bottom": "", "left": "", "right": "", "top": ""}, "tablet-unit": "px"}, "breadcrumb-text-color-responsive": {"desktop": "var(--ast-global-color-4)", "mobile": "", "tablet": ""}, "breadcrumb-text-transform": "", "single-product-breadcrumb-disable": false}', true );
		update_option( 'astra-settings', array_merge( $settings, $seed ) );
		wp_send_json( array( 'ok' => true, 'keys' => count( $seed ) ) );
	}

	if ( 'f28_css' === $action ) {
		if ( ! function_exists( 'astra_breadcrumb_section_dynamic_css' ) ) {
			wp_send_json( array( 'error' => 'Astra breadcrumbs not loaded' ) );
		}
		wp_send_json(
			array(
				'astra_loaded' => function_exists( 'lin_breadcrumbs_astra_loaded' ) && lin_breadcrumbs_astra_loaded(),
				'astra'        => astra_breadcrumb_section_dynamic_css( '' ),
				'lin'          => (string) file_get_contents( get_stylesheet_directory() . '/assets/css/breadcrumbs.css' ), // phpcs:ignore
			)
		);
	}
}, 0 );

if ( ! empty( $_GET['lin_e2e_f28'] ) ) { // phpcs:ignore
	$GLOBALS['lin_e2e_f28'] = array( 'astra' => '' );
	add_action( 'astra_header_after', function () {
		ob_start();
	}, 14 );
	add_action( 'astra_header_after', function () {
		$out                            = ob_get_clean();
		$GLOBALS['lin_e2e_f28']['astra'] = $out;
		echo $out; // phpcs:ignore
	}, 16 );
	add_action( 'wp_footer', function () {
		$data          = $GLOBALS['lin_e2e_f28'];
		$data['shown'] = function_exists( 'lin_breadcrumbs_shown' ) && lin_breadcrumbs_shown();
		$data['lin']   = $data['shown'] ? lin_breadcrumbs_markup() : '';
		echo '<script type="application/json" id="lin-e2e-f28">' . wp_json_encode( $data, JSON_HEX_TAG ) . '</script>';
	}, 999 );
}
