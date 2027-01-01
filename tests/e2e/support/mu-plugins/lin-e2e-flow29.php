<?php
/**
 * Test-only helpers for flow 29 (fixes from the 2026-12-25 signed-in checks on
 * staging). Inert off localhost, like lin-e2e.php.
 *
 *   /?lin_e2e=f29_seed    the account tabs (shared block 4439, as after
 *                         migrations/2026-12-22-account-tabs.php) on /account/
 *                         and two pages under it; /account/ as WooCommerce's My
 *                         Account page (as on staging and production, page 4361);
 *                         two pages on lin's Register template, one with WP User
 *                         Manager's signed-in notice in place of the form, one
 *                         with a form; a subscriber. Returns their URLs.
 *   /?lin_e2e=f29_reset   puts WooCommerce's My Account page setting back
 *
 * WP User Manager isn't installed here, so the Register pages carry the markup it
 * prints (copied from staging, 2026-12-25) instead of its shortcode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f29_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f29_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

/** Shared block 4439 with the markup migrations/2026-12-22-account-tabs.php writes. */
function lin_f29_tabs_block() {
	$home = untrailingslashit( home_url() );
	$tabs = array( 'Overview' => '/account', 'Listings' => '/account/listings/', 'Events' => '/account/events/', 'Saved' => '/account/saved/', 'Settings' => '/account/settings/' );
	$out  = array();
	foreach ( $tabs as $label => $path ) {
		$out[] = "<!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"{$home}{$path}\">{$label}</a></div>\n<!-- /wp:button -->";
	}
	$content = "<!-- wp:buttons {\"className\":\"lin-account-tabs\"} -->\n<div class=\"wp-block-buttons lin-account-tabs\">" . implode( "\n\n", $out ) . "</div>\n<!-- /wp:buttons -->";
	if ( get_post( 4439 ) ) {
		wp_update_post( array( 'ID' => 4439, 'post_content' => $content ) );
	} else {
		wp_insert_post( array( 'import_id' => 4439, 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Account tabs', 'post_content' => $content ) );
	}
	return 4439;
}

add_action( 'template_redirect', function () {
	$action = isset( $_GET['lin_e2e'] ) ? sanitize_key( wp_unslash( $_GET['lin_e2e'] ) ) : ''; // phpcs:ignore

	if ( 'f29_seed' === $action ) {
		$ref     = lin_f29_tabs_block();
		$tabs    = '<!-- wp:block {"ref":' . $ref . '} /-->' . "\n\n";
		$account = lin_e2e_page( 'account', 'Account', $tabs . "<!-- wp:shortcode -->\n[lis_account_overview]\n<!-- /wp:shortcode -->" );
		$saved   = lin_e2e_page( 'account/saved', 'Saved', $tabs . '<!-- wp:paragraph --><p>E2E saved.</p><!-- /wp:paragraph -->', $account );
		$set     = lin_e2e_page( 'account/settings', 'Settings', $tabs . '<!-- wp:paragraph --><p>E2E settings.</p><!-- /wp:paragraph -->', $account );

		if ( false === get_option( 'lin_e2e_f29_backup', false ) ) {
			update_option( 'lin_e2e_f29_backup', array( 'myaccount' => get_option( 'woocommerce_myaccount_page_id', '' ) ), false );
		}
		update_option( 'woocommerce_myaccount_page_id', $account );

		$card = static function ( $inner ) {
			return '<!-- wp:group {"className":"lin-account-card-body"} -->' . "\n" . '<div class="wp-block-group lin-account-card-body">' . $inner . "\n\n" . '<!-- wp:paragraph -->' . "\n" . '<p>By creating an account, you agree to our Terms of Service and Privacy Policy and confirm you are 18 or older.</p>' . "\n" . '<!-- /wp:paragraph --></div>' . "\n" . '<!-- /wp:group -->';
		};
		$reg_in  = lin_e2e_page( 'e2e-f29-register-in', 'E2E Register signed in', $card( '<!-- wp:html --><div class="wpum-already-logged-in wpum-message info">You are currently logged in as E2E. <a href="/account/">View profile</a></div><!-- /wp:html -->' ) );
		$reg_out = lin_e2e_page( 'e2e-f29-register-out', 'E2E Register form', $card( '<!-- wp:html --><form class="wpum-form"><input type="email" name="user_email" aria-label="Email"></form><!-- /wp:html -->' ) );
		foreach ( array( $reg_in, $reg_out ) as $id ) {
			update_post_meta( $id, '_wp_page_template', 'templates/account-register.php' );
		}

		lin_e2e_user( 'e2e-f29', 'e2e-f29@example.test', 'Flow29 Member' );
		$add = get_page_by_path( 'services/local-directory/add-listing' );

		wp_send_json(
			array(
				'account'     => get_permalink( $account ),
				'saved'       => get_permalink( $saved ),
				'settings'    => get_permalink( $set ),
				'orders'      => function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : '',
				'reg_in'      => get_permalink( $reg_in ),
				'reg_out'     => get_permalink( $reg_out ),
				'add_listing' => $add ? get_permalink( $add ) : '',
				'user'        => 'e2e-f29',
				'pass'        => LIN_E2E_PASS,
			)
		);
	}

	if ( 'f29_reset' === $action ) {
		$backup = get_option( 'lin_e2e_f29_backup', false );
		if ( is_array( $backup ) ) {
			update_option( 'woocommerce_myaccount_page_id', $backup['myaccount'] );
			delete_option( 'lin_e2e_f29_backup' );
		}
		wp_send_json( array( 'ok' => true ) );
	}
}, 0 );
