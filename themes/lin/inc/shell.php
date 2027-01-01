<?php
/**
 * lin's own page shell: header-lin.php and footer-lin.php (Astra-drop plan,
 * docs/theme/audits/2026-12-23-astra-dependency.md §3 step 6).
 *
 * They print the same markup as Astra 4.14.0's header.php and footer.php and
 * fire the same hook names (astra_header, astra_header_after, astra_content_top,
 * astra_footer, ...), because lin's header/footer work, Astra's breadcrumbs,
 * snippet #77 and the plugins hook into those names. Astra's three helpers that
 * print markup (body schema, #page attributes, skip-link text) are called when
 * Astra is there and copied when it isn't, so the shell keeps working once the
 * parent goes. While Astra is the parent, the HTML is byte-for-byte the same as
 * with Astra's shell (E2E flow 24 compares them).
 *
 * Off unless lin_shell_on(): option lin_shell_enabled is '1' (absent means off,
 * so a deploy alone changes nothing), or on a test host ?lin_shell=1 previews
 * it and ?lin_shell=0 previews Astra's shell with the option on.
 *
 * lin templates call lin_get_header() / lin_get_footer() instead of
 * get_header() / get_footer().
 *
 * @package lin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether lin's shell prints instead of Astra's.
 *
 * @return bool
 */
function lin_shell_on() {
	static $on = null;
	if ( null !== $on ) {
		return $on;
	}
	$on = '1' === (string) get_option( 'lin_shell_enabled', '' );
	if ( function_exists( 'lin_header_test_host' ) && lin_header_test_host() ) {
		$ask = isset( $_GET['lin_shell'] ) ? (string) $_GET['lin_shell'] : ''; // phpcs:ignore WordPress.Security
		if ( '1' === $ask || '0' === $ask ) {
			$on = '1' === $ask;
		}
	}
	return $on;
}

/** get_header() through lin's shell when it's on. */
function lin_get_header() {
	get_header( lin_shell_on() ? 'lin' : null );
}

/** get_footer() through lin's shell when it's on. */
function lin_get_footer() {
	get_footer( lin_shell_on() ? 'lin' : null );
}

/** <body> schema attributes: Astra's astra_schema_body(), or the same output without Astra. */
function lin_shell_schema_body() {
	if ( function_exists( 'astra_schema_body' ) ) {
		astra_schema_body();
		return;
	}
	if ( true !== apply_filters( 'astra_schema_enabled', true ) ) {
		return;
	}
	$itemtype = ( is_home() || is_archive() || is_attachment() || is_tax() || is_single() ) ? 'Blog' : 'WebPage';
	$itemtype = is_search() ? 'SearchResultsPage' : $itemtype;
	$itemtype = apply_filters( 'astra_schema_body_itemtype', $itemtype );
	echo apply_filters( 'astra_schema_body', "itemtype='https://schema.org/" . esc_attr( $itemtype ) . "' itemscope='itemscope'" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/** #page's attributes: Astra's astra_attr( 'site', ... ), or the same output without Astra. */
function lin_shell_site_attr() {
	$attrs = array(
		'id'    => 'page',
		'class' => 'hfeed site',
	);
	if ( function_exists( 'astra_attr' ) ) {
		return astra_attr( 'site', $attrs );
	}
	$attrs = apply_filters( 'astra_attr_site', wp_parse_args( $attrs, array( 'class' => 'site' ) ), 'site', array() );
	$out   = '';
	foreach ( $attrs as $key => $value ) {
		if ( ! $value ) {
			continue;
		}
		$out .= true === $value ? esc_html( $key ) . ' ' : sprintf( '%s="%s" ', esc_html( $key ), esc_attr( $value ) );
	}
	return trim( apply_filters( 'astra_attr_site_output', $out, $attrs, 'site', array() ) );
}

/** The skip link's text: Astra's string (it may be translated or filtered), or lin's. */
function lin_shell_skip_text() {
	if ( function_exists( 'astra_default_strings' ) ) {
		return astra_default_strings( 'string-header-skip-link', false );
	}
	return __( 'Skip to content', 'lin' );
}
