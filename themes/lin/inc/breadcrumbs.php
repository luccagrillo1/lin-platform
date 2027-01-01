<?php
/**
 * Astra's breadcrumb bar, from lin (Astra-drop step 4,
 * docs/theme/audits/2026-12-23-astra-dependency.md).
 *
 * Astra 4.14.5 prints the bar under the header (`astra_header_after`, which
 * lin's shell fires too), built by its trail class, and styles it from its
 * Customizer settings. This file does the same when Astra is not loaded:
 * same rules for where it shows, same markup (Lin_Breadcrumb_Trail, a copy of
 * Astra's class, in breadcrumb-trail.php), same CSS (assets/css/breadcrumbs.css).
 * While Astra is the parent it does nothing. E2E flow 28 compares markup on
 * several kinds of page, and the CSS, with Astra's.
 *
 * The CSS is a fixed file, not rebuilt from settings: it is what Astra prints
 * for the breadcrumb settings saved on staging and production (the same on
 * both, checked 2026-12-25), and Astra's Customizer controls for them go away
 * with Astra. Flow 28 seeds those settings and checks the file still matches.
 *
 * Left out: the other breadcrumb sources (Yoast, NavXT, Rank Math, SEOPress,
 * SureRank; the site uses Astra's own), positions other than under the header,
 * and the Customizer controls and preview.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/breadcrumb-trail.php';

/**
 * Whether Astra (the parent) is loaded and printing breadcrumbs itself.
 *
 * @return bool
 */
function lin_breadcrumbs_astra_loaded() {
	return class_exists( 'Astra_Breadcrumbs_Markup', false );
}

/**
 * One saved Astra setting as astra_get_option() gives it (none of the
 * breadcrumb switches has an Astra default).
 *
 * @param string $key Setting name.
 * @return mixed
 */
function lin_breadcrumbs_setting( $key ) {
	$settings = get_option( 'astra-settings', array() );
	return ( is_array( $settings ) && isset( $settings[ $key ] ) && '' !== $settings[ $key ] ) ? $settings[ $key ] : '';
}

/**
 * astra_attr(): attribute string with the context as default class, through
 * Astra's astra_attr_{context} filters.
 *
 * @param string $context    Context.
 * @param array  $attributes Attributes.
 * @param array  $args       Extra args for the filters.
 * @return string
 */
function lin_breadcrumb_attr( $context, $attributes = array(), $args = array() ) {
	$attributes = wp_parse_args( $attributes, array( 'class' => sanitize_html_class( $context ) ) );
	$attributes = apply_filters( "astra_attr_{$context}", $attributes, $context, $args );

	$output = '';
	foreach ( $attributes as $key => $value ) {
		if ( ! $value ) {
			continue;
		}
		$output .= true === $value ? esc_html( $key ) . ' ' : sprintf( '%s="%s" ', esc_html( $key ), esc_attr( $value ) );
	}
	$output = apply_filters( "astra_attr_{$context}_output", $output, $attributes, $context, $args );

	return trim( $output );
}

/**
 * Astra_Breadcrumbs_Markup::astra_breadcrumb_rules(), loose comparisons kept:
 * a switch saved as false hides the bar there, an unsaved one shows it.
 *
 * @return bool
 */
function lin_breadcrumbs_rules() {
	$show   = true;
	$checks = array(
		'breadcrumb-disable-home-page'       => is_front_page(),
		'breadcrumb-disable-blog-posts-page' => is_home(),
		'breadcrumb-disable-search'          => is_search(),
		'breadcrumb-disable-archive'         => is_archive(),
		'breadcrumb-disable-single-page'     => is_page(),
		'breadcrumb-disable-single-post'     => is_single(),
		'breadcrumb-disable-singular'        => is_singular(),
		'breadcrumb-disable-404-page'        => is_404(),
	);
	foreach ( $checks as $key => $applies ) {
		if ( $applies && '0' == lin_breadcrumbs_setting( $key ) ) { // phpcs:ignore Universal.Operators.StrictComparisons -- as Astra.
			$show = false;
		}
	}
	return apply_filters( 'astra_breadcrumb_enabled', $show );
}

/**
 * Whether this request gets the bar under the header.
 *
 * @return bool
 */
function lin_breadcrumbs_shown() {
	$position = lin_breadcrumbs_setting( 'breadcrumb-position' );
	if ( 'astra_header_after' !== $position && 'astra_header_markup_after' !== $position ) {
		return false;
	}
	if ( is_singular() && 'disabled' === get_post_meta( get_the_ID(), 'ast-breadcrumbs-content', true ) ) {
		return false;
	}
	return lin_breadcrumbs_rules();
}

/**
 * The trail, as astra_get_breadcrumb_trail( true ) prints it.
 *
 * @return string
 */
function lin_breadcrumbs_trail() {
	$args       = apply_filters(
		'astra_breadcrumb_trail_args',
		array(
			'before'      => '<div class="ast-breadcrumbs">',
			'after'       => '</div>',
			'show_browse' => false,
			'echo'        => false,
		)
	);
	$args['echo'] = false;
	$breadcrumb   = apply_filters( 'astra_breadcrumb_trail_object', null, $args );
	if ( ! is_object( $breadcrumb ) ) {
		$breadcrumb = new Lin_Breadcrumb_Trail( $args );
	}
	// Astra prints the trail with echo on, which goes through wp_kses_post()
	// (that drops the schema microdata); the return path doesn't, so do it here.
	return wp_kses_post( (string) $breadcrumb->trail() );
}

/**
 * The bar's markup, as Astra prints it under the header (whitespace included).
 *
 * @return string
 */
function lin_breadcrumbs_markup() {
	return '<div class="main-header-bar ast-header-breadcrumb">' . "\n\t\t\t\t\t\t\t" . '<div class="ast-container">'
		. "\t" . '<div class="ast-breadcrumbs-wrapper">' . "\n\t\t" . '<div class="ast-breadcrumbs-inner">' . "\n\t\t\t"
		. lin_breadcrumbs_trail()
		. "\t\t" . '</div>' . "\n\t" . '</div>' . "\n\t"
		. "\t" . '</div>' . "\n\t\t\t\t\t" . '</div>';
}

add_action(
	'wp',
	function () {
		if ( lin_breadcrumbs_astra_loaded() || ! lin_breadcrumbs_shown() ) {
			return;
		}
		add_action(
			lin_breadcrumbs_setting( 'breadcrumb-position' ),
			function () {
				echo lin_breadcrumbs_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts by the trail class.
			},
			15
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( lin_breadcrumbs_astra_loaded() ) {
			return;
		}
		wp_enqueue_style( 'lin-breadcrumbs', get_stylesheet_directory_uri() . '/assets/css/breadcrumbs.css', array(), LIN_THEME_VERSION );
	},
	1
);
