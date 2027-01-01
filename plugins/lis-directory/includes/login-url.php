<?php
/**
 * Log in links go to the site's own sign-in page (0.87.2).
 *
 * Every "Log in" link the plugins build uses wp_login_url(), which pointed at
 * WordPress's wp-login.php. WP User Manager can send login_url to its sign-in
 * page (/account/login/), but only with its "lock wp-login" option on, which
 * also locks wp-login.php for admins. This hooks the same function without the
 * lock: links go to the LIS sign-in page and come back via redirect_to, while
 * wp-login.php itself keeps working.
 *
 * Off: filter lis_directory_site_login_url → false.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_directory_site_login_url( $login_url, $redirect, $force_reauth ) {
	if ( ! apply_filters( 'lis_directory_site_login_url', true ) || ! function_exists( 'wpum_login_url' ) || ! function_exists( 'wpum_get_core_page_id' ) ) {
		return $login_url;
	}
	$page = (int) wpum_get_core_page_id( 'login' );
	if ( ! $page || 'publish' !== get_post_status( $page ) ) {
		return $login_url;
	}
	return wpum_login_url( $login_url, $redirect, $force_reauth );
}
add_filter( 'login_url', 'lis_directory_site_login_url', 10, 3 );
