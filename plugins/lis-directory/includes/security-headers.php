<?php
/**
 * Security headers on front-end pages (security review 2026-12-23, #4).
 *
 * Public pages sent only HSTS: no nosniff, no frame protection, no referrer
 * policy, so the add-listing and sponsor checkout forms could be framed by
 * another site. This sends, on front-end page loads only:
 *
 *   X-Content-Type-Options: nosniff
 *   Referrer-Policy: strict-origin-when-cross-origin
 *   X-Frame-Options: SAMEORIGIN
 *   Content-Security-Policy: frame-ancestors 'self'
 *
 * It lives in the plugin, not the theme, so it stays if the theme changes.
 * Not sent: in wp-admin, the Customizer preview, post previews, oEmbed embed
 * pages (other sites frame those on purpose), AJAX, cron, and any request that
 * already has a header of the same name (another plugin's or the host's wins).
 * REST requests end at parse_request, before send_headers, so they never get here.
 *
 * Filter `lis_directory_security_headers` (array name => value, and the WP
 * object) changes or removes them; return an empty array to send none.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The headers this request should get, after the filter.
 *
 * @param WP|null $wp The request.
 * @return array<string,string>
 */
function lis_directory_security_headers( $wp = null ) {
	$headers = array(
		'X-Content-Type-Options'  => 'nosniff',
		'Referrer-Policy'         => 'strict-origin-when-cross-origin',
		'X-Frame-Options'         => 'SAMEORIGIN',
		'Content-Security-Policy' => "frame-ancestors 'self'",
	);
	$headers = apply_filters( 'lis_directory_security_headers', $headers, $wp );
	return is_array( $headers ) ? $headers : array();
}

/**
 * Whether this request is one that must stay frameable or isn't a page:
 * wp-admin, the Customizer preview, post previews, embeds, AJAX, cron.
 *
 * @param WP|null $wp The request.
 * @return bool
 */
function lis_directory_security_headers_skip( $wp = null ) {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'IFRAME_REQUEST' ) && IFRAME_REQUEST ) ) {
		return true;
	}
	if ( is_customize_preview() ) {
		return true;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only checks.
	foreach ( array( 'customize_changeset_uuid', 'customize_messenger_channel', 'wp_customize', 'preview', 'embed' ) as $key ) {
		if ( isset( $_GET[ $key ] ) ) {
			return true;
		}
	}
	// phpcs:enable
	$vars = ( $wp instanceof WP && is_array( $wp->query_vars ) ) ? $wp->query_vars : array();
	return ! empty( $vars['embed'] ) || ! empty( $vars['preview'] );
}

add_action(
	'send_headers',
	static function ( $wp = null ) {
		if ( headers_sent() || lis_directory_security_headers_skip( $wp ) ) {
			return;
		}
		$sent = array();
		foreach ( headers_list() as $line ) {
			$sent[ strtolower( trim( strtok( $line, ':' ) ) ) ] = true;
		}
		foreach ( lis_directory_security_headers( $wp ) as $name => $value ) {
			$name  = preg_replace( '/[^A-Za-z0-9-]/', '', (string) $name );
			$value = str_replace( array( "\r", "\n" ), '', (string) $value );
			if ( '' === $name || '' === $value || isset( $sent[ strtolower( $name ) ] ) ) {
				continue;
			}
			header( $name . ': ' . $value );
		}
	}
);
