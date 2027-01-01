<?php
/**
 * Astra's scroll-to-top button, from lin (Astra-drop step 4,
 * docs/theme/audits/2026-12-23-astra-dependency.md).
 *
 * Astra 4.14.0 prints the button in the footer
 * (inc/addons/scroll-to-top + template-parts/scroll-to-top.php), its CSS in
 * its inline CSS (static-css.php and dynamic-css.php) and its behaviour in
 * frontend.js. This file does the same, with the same markup and CSS, when
 * Astra is not loaded. While Astra is the parent it does nothing (E2E flow 27
 * compares markup and CSS with Astra's and drives lin's script).
 *
 * Settings come from Astra's saved `astra-settings`, which stay in the
 * database after Astra goes, with Astra's defaults where nothing is saved.
 * The id, classes and filter name (`astra_scroll_top_icon`) are kept: lin's
 * mobile-native.css and E2E flow 20 use them.
 *
 * The markup follows Astra 4.14.5 (what the E2E site installs), which adds
 * aria-hidden="true" focusable="false" to the icon; staging and production
 * still run 4.14.0, which doesn't. That difference is all.
 *
 * Left out: the Customizer controls and preview script, the RTL variant (the
 * site is LTR), and the icon-font variant (the site uses SVG icons).
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether Astra (the parent) is loaded and printing the button itself.
 *
 * @return bool
 */
function lin_scroll_top_astra_loaded() {
	return class_exists( 'Astra_Scroll_To_Top_Loader', false );
}

/**
 * One Astra setting as astra_get_option() gives it: the saved value unless it
 * is empty, then the default.
 *
 * @param string $key     Setting name.
 * @param mixed  $default Default.
 * @return mixed
 */
function lin_scroll_top_setting( $key, $default = '' ) {
	static $settings = null;
	if ( null === $settings || is_customize_preview() ) {
		$settings = get_option( 'astra-settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
	}

	$defaults = array(
		'scroll-to-top-enable'             => true,
		'scroll-to-top-icon-size'          => 15,
		'scroll-to-top-icon-position'      => 'right',
		'scroll-to-top-on-devices'         => 'both',
		'scroll-to-top-icon-radius-fields' => lin_scroll_top_default_radius( $settings ),
		'link-color'                       => 'var(--ast-global-color-0)',
	);
	$value    = array_key_exists( $key, $settings ) ? $settings[ $key ] : ( array_key_exists( $key, $defaults ) ? $defaults[ $key ] : null );

	return ( null !== $value && '' !== $value ) ? $value : $default;
}

/**
 * Astra's default radius fields (taken from the old single radius setting).
 *
 * @param array $settings Saved settings.
 * @return array
 */
function lin_scroll_top_default_radius( $settings ) {
	$old   = isset( $settings['scroll-to-top-icon-radius'] ) ? $settings['scroll-to-top-icon-radius'] : '';
	$empty = array(
		'top'    => '',
		'right'  => '',
		'bottom' => '',
		'left'   => '',
	);
	return array(
		'desktop'      => array(
			'top'    => $old,
			'right'  => $old,
			'bottom' => $old,
			'left'   => $old,
		),
		'tablet'       => $empty,
		'mobile'       => $empty,
		'desktop-unit' => 'px',
		'tablet-unit'  => 'px',
		'mobile-unit'  => 'px',
	);
}

/**
 * Whether the button is on (Astra's "Enable Scroll to Top").
 *
 * @return bool
 */
function lin_scroll_top_enabled() {
	return true === lin_scroll_top_setting( 'scroll-to-top-enable', true );
}

/**
 * The button's markup, as Astra's template part prints it.
 *
 * @return string
 */
function lin_scroll_top_markup() {
	$position = lin_scroll_top_setting( 'scroll-to-top-icon-position' );
	$devices  = lin_scroll_top_setting( 'scroll-to-top-on-devices' );

	// Astra 4.14.4+ marks the icon decorative (Astra_Icons::mark_decorative()).
	$svg  = '<svg aria-hidden="true" class="ast-arrow-svg" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" x="0px" y="0px" width="26px" height="16.043px" viewBox="57 35.171 26 16.043" enable-background="new 57 35.171 26 16.043" xml:space="preserve" focusable="false">
                <path d="M57.5,38.193l12.5,12.5l12.5-12.5l-2.5-2.5l-10,10l-10-10L57.5,38.193z"/>
                </svg>';
	$icon = wp_kses(
		'<span class="ast-icon icon-arrow">' . $svg . '</span>',
		array(
			'span' => array( 'class' => array() ),
			'svg'  => array_fill_keys( array( 'xmlns:xlink', 'version', 'id', 'x', 'y', 'enable-background', 'xml:space', 'class', 'aria-hidden', 'focusable', 'aria-labelledby', 'role', 'xmlns', 'width', 'height', 'viewbox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin' ), array() ),
			'path' => array_fill_keys( array( 'd', 'fill', 'stroke', 'stroke-width', 'fill-rule' ), array() ),
		)
	);

	return "\n" . '<div id="ast-scroll-top" tabindex="0" class="' . esc_attr( apply_filters( 'astra_scroll_top_icon', 'ast-scroll-top-icon' ) ) . ' ast-scroll-to-top-' . esc_attr( $position ) . '" data-on-devices="' . esc_attr( $devices ) . '">' . "\n\t"
		. $icon
		. "\t" . '<span class="screen-reader-text">' . esc_html__( 'Scroll to Top', 'lin' ) . '</span>' . "\n" . '</div>' . "\n";
}

/**
 * The button's CSS, as Astra's static and dynamic CSS print it (LTR, SVG icon).
 *
 * @return string
 */
function lin_scroll_top_css() {
	$static = '
		#ast-scroll-top {
			display: none;
			position: fixed;
			text-align: center;
			cursor: pointer;
			z-index: 99;
			width: 2.1em;
			height: 2.1em;
			line-height: 2.1;
			color: #ffffff;
			border-radius: 2px;
			content: "";
			outline: inherit;
		}
		@media (min-width: 769px) {
			#ast-scroll-top {
				content: "769";
			}
		}
		#ast-scroll-top .ast-icon.icon-arrow svg {
			margin-left: 0px;
			vertical-align: middle;
			transform: translate(0, -20%) rotate(180deg);
			width: 1.6em;
		}
		.ast-scroll-to-top-right {
			right: 30px;
			bottom: 30px;
		}
		.ast-scroll-to-top-left {
			left: 30px;
			bottom: 30px;
		}
	';

	$radius = lin_scroll_top_setting( 'scroll-to-top-icon-radius-fields' );
	$side   = function ( $s, $device ) use ( $radius ) {
		if ( isset( $radius[ $device ][ $s ] ) && isset( $radius[ $device . '-unit' ] ) ) {
			return lin_scroll_top_css_value( $radius[ $device ][ $s ], $radius[ $device . '-unit' ] );
		}
		if ( is_numeric( $radius ) ) {
			return lin_scroll_top_css_value( $radius, 'px' );
		}
		return ! is_array( $radius ) ? $radius : '';
	};
	$radii  = function ( $device ) use ( $side ) {
		return array(
			'border-top-left-radius'     => $side( 'top', $device ),
			'border-top-right-radius'    => $side( 'right', $device ),
			'border-bottom-right-radius' => $side( 'bottom', $device ),
			'border-bottom-left-radius'  => $side( 'left', $device ),
		);
	};

	$tablet = (int) apply_filters( 'astra_tablet_breakpoint', true === lin_scroll_top_setting( 'can-update-theme-tablet-breakpoint', true ) ? 921 : 768 );
	$mobile = (int) apply_filters( 'astra_mobile_breakpoint', 544 );

	$dynamic  = lin_scroll_top_parse_css(
		array(
			'#ast-scroll-top'       => array(
				'color'            => lin_scroll_top_setting( 'scroll-to-top-icon-color' ),
				'background-color' => lin_scroll_top_setting( 'scroll-to-top-icon-bg-color', lin_scroll_top_setting( 'link-color' ) ),
				'font-size'        => lin_scroll_top_css_value( lin_scroll_top_setting( 'scroll-to-top-icon-size', 15 ), 'px' ),
			) + $radii( 'desktop' ),
			'#ast-scroll-top:hover' => array(
				'color'            => lin_scroll_top_setting( 'scroll-to-top-icon-h-color' ),
				'background-color' => lin_scroll_top_setting( 'scroll-to-top-icon-h-bg-color' ),
			),
		)
	);
	$dynamic .= lin_scroll_top_parse_css( array( '#ast-scroll-top' => $radii( 'tablet' ) ), $tablet );
	$dynamic .= lin_scroll_top_parse_css( array( '#ast-scroll-top' => $radii( 'mobile' ) ), $mobile );
	$dynamic .= lin_scroll_top_parse_css( array( '#ast-scroll-top .ast-icon.icon-arrow svg' => array( 'width' => '1em' ) ), $tablet );

	return $static . $dynamic;
}

/**
 * astra_get_css_value() for 'px' and '%'.
 *
 * @param mixed  $value Value.
 * @param string $unit  Unit.
 * @return string
 */
function lin_scroll_top_css_value( $value, $unit ) {
	if ( '' == $value ) { // phpcs:ignore Universal.Operators.StrictComparisons -- as Astra.
		return $value;
	}
	if ( 'inherit' === strtolower( (string) $value ) ) {
		return $value;
	}
	return esc_attr( $value ) . $unit;
}

/**
 * astra_parse_css(), with an optional max-width media query.
 *
 * @param array  $rules     selector => properties.
 * @param string $max_media Max width in px, or ''.
 * @return string
 */
function lin_scroll_top_parse_css( $rules, $max_media = '' ) {
	$css = '';
	foreach ( $rules as $selector => $properties ) {
		$out = '';
		foreach ( $properties as $property => $value ) {
			if ( ( '' == $value && 0 !== $value ) || '!important' === $value ) { // phpcs:ignore Universal.Operators.StrictComparisons -- as Astra.
				continue;
			}
			$out .= $property . ':' . $value . ';';
		}
		if ( '' !== $out ) {
			$css .= $selector . '{' . $out . '}';
		}
	}
	if ( '' !== $css && '' !== $max_media ) {
		return '@media (max-width:' . $max_media . 'px){' . $css . '}';
	}
	return $css;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( lin_scroll_top_astra_loaded() || ! lin_scroll_top_enabled() ) {
			return;
		}
		wp_register_style( 'lin-scroll-top', false, array(), LIN_THEME_VERSION );
		wp_add_inline_style( 'lin-scroll-top', lin_scroll_top_css() );
		wp_enqueue_style( 'lin-scroll-top' );
		wp_enqueue_script( 'lin-scroll-top', get_stylesheet_directory_uri() . '/assets/js/scroll-to-top.js', array(), LIN_THEME_VERSION, array( 'in_footer' => true ) );
	},
	1
);

add_action(
	'wp_footer',
	function () {
		if ( lin_scroll_top_astra_loaded() || ! lin_scroll_top_enabled() ) {
			return;
		}
		echo lin_scroll_top_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
);
