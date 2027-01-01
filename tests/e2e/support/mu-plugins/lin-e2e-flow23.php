<?php
/**
 * Test-only helpers for flow 23 (sign-in card moved from Code Snippets #18 and
 * #45 into lis-directory 0.88.11). Inert off localhost, like lin-e2e.php.
 *
 *   /?lin_e2e=f23_seed      a subscriber, a page with a gated link (/add-listing/)
 *                           and a stand-in WP User Manager login page; their URLs
 *   /?lin_e2e=f23_snippets  a stand-in Code Snippets table ({prefix}snippets) with
 *                           #18 and #45 active, holding the live code
 *                           (lin-e2e/snippet-<id>.txt, from staging 2026-12-24)
 *   /?lin_e2e=f23_migrate&mode=dry|apply|rollback|rollback_apply
 *                           runs migrations/2026-12-24-login-prompt.php here
 *   /?lin_e2e=f23_state     each stand-in snippet's `active` and the backup option
 *   any URL ?lin_e2e_snippet18=1   as if snippet #18 were still running (its
 *                           lis_rest_login_handler() exists): lis-directory stands down
 *   any URL ?lin_e2e_wpum=<id>     wpum_get_core_page_id( 'login' ) answers <id>
 *                           (WP User Manager isn't installed here)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f23_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f23_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

if ( ! empty( $_GET['lin_e2e_snippet18'] ) && ! function_exists( 'lis_rest_login_handler' ) ) { // phpcs:ignore
	function lis_rest_login_handler() {
		return null;
	}
}

if ( ! empty( $_GET['lin_e2e_wpum'] ) && ! function_exists( 'wpum_get_core_page_id' ) ) { // phpcs:ignore
	function wpum_get_core_page_id( $which ) {
		return 'login' === $which ? (int) $_GET['lin_e2e_wpum'] : 0; // phpcs:ignore
	}
}

function lin_f23_table() {
	global $wpdb;
	return $wpdb->prefix . 'snippets';
}

add_action( 'init', function () {
	$do = isset( $_GET['lin_e2e'] ) ? sanitize_key( wp_unslash( $_GET['lin_e2e'] ) ) : ''; // phpcs:ignore
	if ( 0 !== strpos( $do, 'f23_' ) ) {
		return;
	}
	global $wpdb;

	if ( 'f23_seed' === $do ) {
		lin_e2e_user( 'e2e_f23_member', 'e2e-f23-member@example.test', 'Flow23 Member' );
		$gated = lin_e2e_upsert( 'page', 'E2E Flow23 Gated', array( 'post_content' => '<p><a id="f23-gated" href="/add-listing/">Add a listing</a> <a id="f23-open" href="/about/">About</a></p>' ) );
		$login = lin_e2e_upsert( 'page', 'E2E Flow23 Login', array( 'post_content' => '<div class="wpum-login-form"><form method="post"><p>WPUM login form</p></form></div><p class="wpum-action-links">Links</p>' ) );
		wp_send_json( array(
			'gated' => get_permalink( $gated ),
			'login' => get_permalink( $login ),
			'login_id' => $login,
			'user'  => 'e2e_f23_member',
			'pass'  => LIN_E2E_PASS,
		) );
	}

	if ( 'f23_snippets' === $do ) {
		$t = lin_f23_table();
		$wpdb->query( "CREATE TABLE IF NOT EXISTS {$t} (id bigint(20) NOT NULL AUTO_INCREMENT, name tinytext NOT NULL, code longtext NOT NULL, active tinyint(1) NOT NULL DEFAULT 0, PRIMARY KEY (id))" ); // phpcs:ignore
		$rows = array(
			18 => 'LIS REST API Login Endpoint v2.1',
			45 => 'LIS Login Prompt v3.2 (gated clicks only, inline on login page)',
		);
		foreach ( $rows as $id => $name ) {
			$wpdb->delete( $t, array( 'id' => $id ) );
			$wpdb->insert( $t, array( 'id' => $id, 'name' => $name, 'code' => file_get_contents( __DIR__ . "/lin-e2e/snippet-$id.txt" ), 'active' => 1 ) ); // phpcs:ignore
		}
		delete_option( 'lin_mig_2026_12_24_login_prompt_before' );
		wp_send_json( array( 'ok' => true ) );
	}

	if ( 'f23_migrate' === $do ) {
		require_once __DIR__ . '/lin-e2e/code-snippets-stub.php';
		$mode = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'dry'; // phpcs:ignore
		$args = array( 'dry' => array(), 'apply' => array( 'apply' ), 'rollback' => array( 'rollback' ), 'rollback_apply' => array( 'rollback', 'apply' ) );
		wp_send_json( lin_e2e_run_migration( '2026-12-24-login-prompt.php', $args[ $mode ] ?? array() ) );
	}

	if ( 'f23_state' === $do ) {
		$t = lin_f23_table();
		wp_send_json( array(
			'active' => array_map( 'intval', wp_list_pluck( (array) $wpdb->get_results( "SELECT id, active FROM {$t} WHERE id IN (18, 45) ORDER BY id", OBJECT_K ), 'active' ) ), // phpcs:ignore
			'backup' => get_option( 'lin_mig_2026_12_24_login_prompt_before', null ),
		) );
	}
}, 20 );
