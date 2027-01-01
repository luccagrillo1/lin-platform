<?php
/**
 * Test-only check for flow 25 (lin's own theme setup, themes/lin/inc/setup.php).
 * Inert off localhost, like lin-e2e.php.
 *
 *   /?lin_e2e=f25_setup   on the front page (after the 'wp' hook): takes what
 *                         Astra registered (theme supports, menu locations,
 *                         widget areas, $content_width), removes all of it, runs
 *                         lin's own setup functions, and returns both sides so
 *                         the test can compare them.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f25_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f25_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['lin_e2e'] ) || 'f25_setup' !== $_GET['lin_e2e'] ) { // phpcs:ignore
		return;
	}
	if ( ! function_exists( 'lin_setup_theme_supports' ) ) {
		wp_send_json( array( 'error' => 'lin setup not loaded' ) );
	}
	global $_wp_theme_features, $wp_registered_sidebars, $content_width;

	$snap = function () use ( &$_wp_theme_features, &$wp_registered_sidebars ) {
		$sidebars = array();
		foreach ( $GLOBALS['wp_registered_sidebars'] as $id => $s ) {
			$sidebars[ $id ] = array_intersect_key( $s, array_flip( array( 'name', 'id', 'description', 'class', 'before_widget', 'after_widget', 'before_title', 'after_title', 'before_sidebar', 'after_sidebar' ) ) );
		}
		ksort( $sidebars );
		$features = $GLOBALS['_wp_theme_features'];
		ksort( $features );
		$menus = get_registered_nav_menus();
		ksort( $menus );
		return array(
			'features' => $features,
			'menus'    => $menus,
			'sidebars' => $sidebars,
		);
	};

	$astra                  = $snap();
	$astra['content_width'] = $content_width;
	$astra['astra_loaded']  = lin_setup_astra_loaded();

	foreach ( array_keys( lin_setup_theme_supports() ) as $f ) {
		remove_theme_support( $f );
	}
	foreach ( array_keys( get_registered_nav_menus() ) as $m ) {
		unregister_nav_menu( $m );
	}
	foreach ( array_keys( $wp_registered_sidebars ) as $id ) {
		unregister_sidebar( $id );
	}
	// add_theme_support( 'title-tag' ) refuses after wp_loaded; lin's own call
	// runs on after_setup_theme, long before, so let it through here.
	global $wp_actions;
	$loaded                  = $wp_actions['wp_loaded'];
	$wp_actions['wp_loaded'] = 0; // phpcs:ignore
	lin_setup_add_theme_supports();
	$wp_actions['wp_loaded'] = $loaded; // phpcs:ignore
	lin_setup_register_nav_menus();
	lin_setup_register_sidebars();

	$lin                  = $snap();
	$lin['content_width'] = lin_setup_content_width_value();

	wp_send_json( array( 'astra' => $astra, 'lin' => $lin ) );
}, 0 );
