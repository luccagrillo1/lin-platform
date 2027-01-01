<?php
/**
 * Test-only helpers for flow 27 (lin's own scroll-to-top, themes/lin/inc/scroll-to-top.php).
 * Inert off localhost, like lin-e2e.php.
 *
 *   /?lin_e2e=f27_compare        Astra's button markup and CSS, and lin's
 *   /?lin_e2e_f27_lin=1          any page with Astra's button and script part
 *                                turned off and lin's printed instead
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f27_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f27_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['lin_e2e'] ) || 'f27_compare' !== $_GET['lin_e2e'] ) { // phpcs:ignore
		return;
	}
	if ( ! function_exists( 'lin_scroll_top_markup' ) || ! function_exists( 'astra_scroll_to_top_dynamic_css' ) ) {
		wp_send_json( array( 'error' => 'lin or Astra scroll-to-top not loaded' ) );
	}
	ob_start();
	get_template_part( 'template-parts/scroll-to-top' );
	$astra_markup = ob_get_clean();

	wp_send_json(
		array(
			'astra_loaded' => lin_scroll_top_astra_loaded(),
			'enabled'      => lin_scroll_top_enabled(),
			'astra'        => array(
				'markup' => $astra_markup,
				'css'    => astra_scroll_to_top_dynamic_css( astra_scroll_to_top_static_css( '' ) ),
			),
			'lin'          => array(
				'markup' => lin_scroll_top_markup(),
				'css'    => lin_scroll_top_css(),
			),
		)
	);
}, 0 );

if ( ! empty( $_GET['lin_e2e_f27_lin'] ) ) { // phpcs:ignore
	// Astra's script skips its scroll-to-top part; Astra's button isn't printed.
	add_filter( 'astra_theme_js_localize', function ( $l ) {
		$l['is_scroll_to_top'] = false;
		return $l;
	} );
	add_action( 'wp', function () {
		if ( class_exists( 'Astra_Scroll_To_Top_Loader', false ) ) {
			remove_action( 'wp_footer', array( Astra_Scroll_To_Top_Loader::get_instance(), 'html_markup_loader' ) );
		}
	} );
	add_action( 'wp_enqueue_scripts', function () {
		if ( function_exists( 'lin_scroll_top_css' ) ) {
			wp_enqueue_script( 'lin-scroll-top', get_stylesheet_directory_uri() . '/assets/js/scroll-to-top.js', array(), LIN_THEME_VERSION, array( 'in_footer' => true ) );
		}
	}, 20 );
	add_action( 'wp_footer', function () {
		if ( function_exists( 'lin_scroll_top_markup' ) ) {
			echo lin_scroll_top_markup(); // phpcs:ignore
		}
	} );
}
