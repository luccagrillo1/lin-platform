<?php
/**
 * Test-only helpers for flow 26 (lin's own palette CSS, themes/lin/inc/palette.php).
 * Inert off localhost, like lin-e2e.php.
 *
 *   /?lin_e2e=f26_seed&case=staging   saves staging's palette settings (LIS V2,
 *                                     border var(--ast-global-color-6), no custom colors)
 *   /?lin_e2e=f26_seed&case=custom    the same plus custom slots 9 (active) and
 *                                     10 (retired), and an empty border color
 *   /?lin_e2e=f26_seed&case=reset     puts the two options back as they were
 *   /?lin_e2e=f26_palette             returns Astra's palette CSS (what its inline
 *                                     CSS gets from these settings) and lin's
 *
 * Astra caches its settings per request, so seeding and reading are separate requests.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f26_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f26_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

add_action( 'template_redirect', function () {
	$action = isset( $_GET['lin_e2e'] ) ? sanitize_key( wp_unslash( $_GET['lin_e2e'] ) ) : ''; // phpcs:ignore

	if ( 'f26_seed' === $action ) {
		$case = isset( $_GET['case'] ) ? sanitize_key( wp_unslash( $_GET['case'] ) ) : ''; // phpcs:ignore
		if ( false === get_option( 'lin_e2e_f26_backup', false ) ) {
			update_option(
				'lin_e2e_f26_backup',
				array(
					'settings' => get_option( 'astra-settings', null ),
					'palettes' => get_option( 'astra-color-palettes', null ),
				),
				false
			);
		}
		$backup = get_option( 'lin_e2e_f26_backup' );

		if ( 'reset' === $case ) {
			foreach ( array( 'settings' => 'astra-settings', 'palettes' => 'astra-color-palettes' ) as $k => $name ) {
				if ( null === $backup[ $k ] ) {
					delete_option( $name );
				} else {
					update_option( $name, $backup[ $k ] );
				}
			}
			delete_option( 'lin_e2e_f26_backup' );
			wp_send_json( array( 'ok' => true ) );
		}

		$lis      = array( '#2C5240', '#16281F', '#1A1D19', '#5C6159', '#FBFAF6', '#FFFFFF', '#E4EBE4', '#DEDFD8', '#A94F2C' );
		$settings = is_array( $backup['settings'] ) ? $backup['settings'] : array();
		$palettes = array(
			'currentPalette' => 'palette_3',
			'palettes'       => array( 'palette_3' => $lis ),
			'flag'           => true,
		);
		$settings['border-color'] = 'var(--ast-global-color-6)';

		if ( 'custom' === $case ) {
			$lis[]                     = '#123456';
			$lis[]                     = '#654321';
			$palettes['customColors']  = array(
				array( 'name' => 'Lake' ),
				array( 'name' => 'Old', 'retired' => true ),
			);
			$settings['border-color']  = '';
		}
		$settings['global-color-palette'] = array( 'palette' => $lis, 'flag' => true );

		update_option( 'astra-settings', $settings );
		update_option( 'astra-color-palettes', $palettes );
		wp_send_json( array( 'ok' => true, 'case' => $case ) );
	}

	if ( 'f26_palette' === $action ) {
		if ( ! function_exists( 'lin_palette_css' ) || ! function_exists( 'astra_generate_global_palette_style' ) ) {
			wp_send_json( array( 'error' => 'lin palette or Astra palette not loaded' ) );
		}
		// Astra's two pieces, in the order its dynamic CSS adds them.
		$border = '';
		$hooked = $GLOBALS['wp_filter']['astra_dynamic_theme_css'] ?? null;
		if ( $hooked ) {
			foreach ( $hooked->callbacks as $callbacks ) {
				foreach ( $callbacks as $cb ) {
					if ( is_array( $cb['function'] ) && $cb['function'][0] instanceof Astra_Global_Palette && 'global_border_compatibility' === $cb['function'][1] ) {
						$border = $cb['function'][0]->global_border_compatibility( '' );
					}
				}
			}
		}
		wp_send_json(
			array(
				'astra_loaded' => lin_palette_astra_loaded(),
				'astra'        => astra_generate_global_palette_style( '' ) . $border,
				'lin'          => lin_palette_css(),
			)
		);
	}
}, 0 );
