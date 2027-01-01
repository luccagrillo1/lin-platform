<?php
/**
 * Saved 301 redirects for URLs that went away (0.88.5).
 *
 * Rule 7 (CLAUDE.md, plan §3.3): no URL disappears without a 301 in the same
 * release. Code Snippets #49 and #53 did this so far, but new snippets are out
 * (deployments plan), so redirects are now data: option `lis_directory_redirects`,
 * an array of old path => new path, both relative to the site's home, e.g.
 *
 *   'services/merchandise' => '/services/'
 *
 * Only migration scripts write it (each one adds its own entries and its
 * rollback takes them out again), so the list differs per site and nothing
 * site-specific lives in this file. With the option empty or absent nothing
 * happens.
 *
 * Same behaviour as the snippets: the path is matched exactly (with or
 * without a trailing slash on the request), the query string is dropped,
 * and it runs on template_redirect at priority 1, before WordPress's own
 * canonical and old-slug guesses. A redirect wins even if a page is still
 * published at the old path, so a migration can add it in the same step that
 * trashes the page.
 *
 * @package lis-directory
 */

defined( 'ABSPATH' ) || exit;

/**
 * The saved redirects: old path (no slashes at either end) => target path.
 *
 * @return array<string,string>
 */
function lis_directory_redirect_map() {
	$map = get_option( 'lis_directory_redirects', array() );
	return is_array( $map ) ? $map : array();
}

/**
 * The request's path relative to the site's home, without slashes at either end.
 *
 * @return string
 */
function lis_directory_redirect_request_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
	$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $home && 0 === strpos( $path . '/', $home . '/' ) ) {
		$path = trim( substr( $path, strlen( $home ) ), '/' );
	}
	return $path;
}

/**
 * 301 the request if its path is in the saved list.
 */
function lis_directory_saved_redirects() {
	$map = lis_directory_redirect_map();
	if ( ! $map ) {
		return;
	}
	$path = lis_directory_redirect_request_path();
	if ( '' === $path || ! isset( $map[ $path ] ) ) {
		return;
	}
	$target = '/' . ltrim( (string) $map[ $path ], '/' );
	if ( trim( $target, '/' ) === $path ) {
		return; // Never redirect a page to itself.
	}
	wp_safe_redirect( home_url( $target ), 301 );
	exit;
}
add_action( 'template_redirect', 'lis_directory_saved_redirects', 1 );
