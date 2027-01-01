<?php
/**
 * Astra's global color variables, from lin (Astra-drop step 3,
 * docs/theme/audits/2026-12-23-astra-dependency.md).
 *
 * Page content still uses `var(--ast-global-color-N)` and the
 * `has-ast-global-color-N-color` / `-background-color` classes (Home 8708,
 * Local Expert 3944, block 4953, lis-directory's account forms). Astra 4.14.0
 * prints those variables and classes in its inline CSS
 * (inc/dynamic-css/global-color-palette.php) plus `--ast-border-color`
 * (Astra_Global_Palette::global_border_compatibility()). This file prints the
 * same CSS, byte for byte, when Astra is not loaded. While Astra is the parent
 * it prints nothing (E2E flow 26 compares the two).
 *
 * The values come from Astra's saved settings (`astra-settings` and
 * `astra-color-palettes`), which stay in the database after Astra goes. If they
 * are missing, the LIS V2 palette (same hex values as theme.json) is used.
 *
 * Left out: Astra's `astra_global_current_palette` filter (nothing on the site
 * uses it) and the editor palette Astra registers only for a child without a
 * theme.json (lin has one).
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether Astra (the parent) is loaded and printing the palette itself.
 *
 * @return bool
 */
function lin_palette_astra_loaded() {
	return class_exists( 'Astra_Global_Palette', false );
}

/**
 * The palette Astra would print: slot => color, retired custom slots dropped.
 *
 * @return array<int, string>
 */
function lin_palette_colors() {
	$defaults = array( '#2C5240', '#16281F', '#1A1D19', '#5C6159', '#FBFAF6', '#FFFFFF', '#E4EBE4', '#DEDFD8', '#A94F2C' );

	$settings = get_option( 'astra-settings', array() );
	$palette  = ( is_array( $settings ) && isset( $settings['global-color-palette']['palette'] ) && is_array( $settings['global-color-palette']['palette'] ) )
		? $settings['global-color-palette']['palette']
		: $defaults;

	// Custom colors (slot 9 and up), as Astra_Global_Palette::get_custom_colors().
	$saved   = get_option( 'astra-color-palettes', array() );
	$custom  = ( is_array( $saved ) && isset( $saved['customColors'] ) && is_array( $saved['customColors'] ) ) ? array_values( $saved['customColors'] ) : array();
	$custom  = array_slice( $custom, 0, absint( apply_filters( 'astra_global_palette_custom_colors_limit', 9 ) ) );
	$colors  = array();

	foreach ( $palette as $key => $color ) {
		if ( $key >= 9 && ( ! isset( $custom[ $key - 9 ] ) || ! empty( $custom[ $key - 9 ]['retired'] ) ) ) {
			continue;
		}
		$colors[ $key ] = $color;
	}

	return $colors;
}

/**
 * The CSS Astra prints for the palette and the global border color, in
 * Astra's own format (astra_parse_css() and trim_css()).
 *
 * @return string
 */
function lin_palette_css() {
	$css  = '';
	$vars = '';

	foreach ( lin_palette_colors() as $key => $color ) {
		$class = '-ast-global-color-' . $key;
		$var   = 'var(--ast-global-color-' . $key . ')';

		$css .= ':root .has' . $class . '-color{color:' . $var . ';}';
		$css .= ':root .has' . $class . '-background-color{background-color:' . $var . ';}';
		$css .= ':root .wp-block-button .has' . $class . '-color{color:' . $var . ';}';
		$css .= ':root .wp-block-button .has' . $class . '-background-color{background-color:' . $var . ';}';

		// astra_parse_css() drops an empty value (and a bare '!important').
		if ( ( '' == $color && 0 !== $color ) || '!important' === $color ) { // phpcs:ignore Universal.Operators.StrictComparisons
			continue;
		}
		$vars .= '--ast-global-color-' . $key . ':' . $color . ';';
	}

	if ( '' !== $vars ) {
		$css .= ':root{' . $vars . '}';
	}

	$settings = get_option( 'astra-settings', array() );
	// As astra_get_option( 'border-color', '#dddddd' ): a saved empty value
	// gives '#dddddd', no saved value gives Astra's default.
	if ( ! is_array( $settings ) || ! array_key_exists( 'border-color', $settings ) ) {
		$border = 'var(--ast-global-color-6)';
	} elseif ( '' === $settings['border-color'] || null === $settings['border-color'] ) {
		$border = '#dddddd';
	} else {
		$border = $settings['border-color'];
	}

	return $css . ':root {--ast-border-color : ' . $border . ';}';
}

/**
 * Prints the palette CSS in its own inline style. Front end: first in the
 * head, where Astra's inline CSS is today. Block editor: in the editor too,
 * so content keeps its colors while it is edited.
 */
function lin_palette_enqueue() {
	wp_register_style( 'lin-palette', false, array(), LIN_THEME_VERSION );
	wp_add_inline_style( 'lin-palette', lin_palette_css() );
	wp_enqueue_style( 'lin-palette' );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! lin_palette_astra_loaded() ) {
			lin_palette_enqueue();
		}
	},
	1
);

add_action(
	'enqueue_block_editor_assets',
	function () {
		if ( ! lin_palette_astra_loaded() ) {
			lin_palette_enqueue();
		}
	}
);
