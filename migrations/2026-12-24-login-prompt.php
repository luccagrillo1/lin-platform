<?php
/**
 * Hand the sign-in card over from Code Snippets to lis-directory (0.88.11,
 * includes/login-prompt.php).
 *
 * `apply` turns off, together:
 *   #18 "LIS REST API Login Endpoint v2.1"  (POST /wp-json/lis/v1/login, lisAjax)
 *   #45 "LIS Login Prompt v3.2 ..."         (the #lis-login-card sign-in card)
 * The snippets are only turned off, never deleted: their code stays in the
 * table. lis-directory runs its own copy only while #18's
 * lis_rest_login_handler() doesn't exist, so it takes over on the very next
 * request and the site never has two cards or none.
 *
 *   wp eval-file 2026-12-24-login-prompt.php                    dry run
 *   wp eval-file 2026-12-24-login-prompt.php apply
 *   wp eval-file 2026-12-24-login-prompt.php rollback [apply]   turns both back on
 *
 * Needs lis-directory 0.88.11 or later active first (apply stops without it,
 * so the card can't go away before its replacement is there). Everything is
 * checked before anything is written: it stops if either snippet's name or
 * code differs from staging's on 2026-12-24 (md5 below), or if only one of the
 * two is active. Snippet #46 (page skin) styles the card by id and isn't
 * touched.
 *
 * Backup: option lin_mig_2026_12_24_login_prompt_before keeps each snippet's
 * active flag. Rollback turns back on only the snippets this script turned
 * off, and only if their code is still the same. Writes go through Code
 * Snippets' own activate/deactivate functions, which clear its cache.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_LP_BACKUP = 'lin_mig_2026_12_24_login_prompt_before';
const LIN_MIG_LP_NEEDS  = '0.88.11';

// id => name prefix, md5 of the code on staging 2026-12-24 (production's is the same length).
$lis_snippets = array(
	18 => array( 'LIS REST API Login Endpoint v2.1', '7687f4b41e8c42eda11b9dcf83bab15e' ),
	45 => array( 'LIS Login Prompt v3.2', '3f8e2f7762a5723ba235e2d7c55fec90' ),
);

/** A snippet's row (id, name, code, active), or null. */
function lin_mig_lp_row( $id ) {
	global $wpdb;
	$table = $wpdb->prefix . 'snippets';
	return $wpdb->get_row( $wpdb->prepare( "SELECT id, name, code, active FROM {$table} WHERE id = %d", $id ), ARRAY_A );
}

WP_CLI::log( 'Site: ' . home_url() );

foreach ( array( 'Code_Snippets\\activate_snippet', 'Code_Snippets\\deactivate_snippet' ) as $lis_fn ) {
	if ( ! function_exists( $lis_fn ) ) {
		WP_CLI::error( "Code Snippets isn't active here ($lis_fn is missing). Not touching anything." );
	}
}

// Check both snippets before anything else.
$lis_rows = array();
foreach ( $lis_snippets as $lis_id => $lis_want ) {
	$lis_row = lin_mig_lp_row( $lis_id );
	if ( ! $lis_row ) {
		WP_CLI::error( "Snippet #$lis_id is gone. Not touching anything." );
	}
	if ( 0 !== strpos( (string) $lis_row['name'], $lis_want[0] ) ) {
		WP_CLI::error( "Snippet #$lis_id is \"{$lis_row['name']}\", not \"{$lis_want[0]}...\". Not touching anything." );
	}
	if ( md5( (string) $lis_row['code'] ) !== $lis_want[1] ) {
		WP_CLI::error( "Snippet #$lis_id's code changed since 2026-12-24 (md5 " . md5( (string) $lis_row['code'] ) . "). Compare it with includes/login-prompt.php first. Not touching anything." );
	}
	$lis_rows[ $lis_id ] = $lis_row;
}

/* ------------------------------------------------------------------ */
/* Rollback                                                             */
/* ------------------------------------------------------------------ */

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_LP_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here (or was rolled back already).' );
		return;
	}
	foreach ( $lis_before as $lis_id => $lis_was_active ) {
		$lis_now = (int) $lis_rows[ $lis_id ]['active'];
		if ( 1 === (int) $lis_was_active && 1 !== $lis_now ) {
			WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "turn snippet #$lis_id back on." );
			if ( $lis_apply ) {
				$lis_res = Code_Snippets\activate_snippet( (int) $lis_id );
				if ( is_string( $lis_res ) || ! $lis_res ) {
					WP_CLI::error( "Code Snippets refused to turn #$lis_id back on: " . ( is_string( $lis_res ) ? $lis_res : 'no reason given' ) . '. The other snippet may already be on; run "rollback apply" again once fixed.' );
				}
			}
		} else {
			WP_CLI::log( "Snippet #$lis_id: leaving it as it is (active=$lis_now)." );
		}
	}
	if ( $lis_apply ) {
		delete_option( LIN_MIG_LP_BACKUP );
		WP_CLI::success( 'Rolled back: the snippets run the card again, and lis-directory stands down on the next request.' );
	} else {
		WP_CLI::log( 'Dry run: nothing written. Add "apply" to roll back.' );
	}
	return;
}

/* ------------------------------------------------------------------ */
/* Apply                                                                */
/* ------------------------------------------------------------------ */

if ( ! defined( 'LIS_DIRECTORY_VERSION' ) || version_compare( LIS_DIRECTORY_VERSION, LIN_MIG_LP_NEEDS, '<' ) || ! function_exists( 'lis_directory_login_prompt_owned' ) ) {
	$lis_msg = 'lis-directory ' . LIN_MIG_LP_NEEDS . ' or later must be active first (found ' . ( defined( 'LIS_DIRECTORY_VERSION' ) ? LIS_DIRECTORY_VERSION : 'none' ) . ').';
	if ( $lis_apply ) {
		WP_CLI::error( $lis_msg . ' Not touching anything.' );
	}
	WP_CLI::warning( $lis_msg . ' "apply" will stop here until it is.' );
}

$lis_active = array_map(
	static function ( $r ) {
		return (int) $r['active'];
	},
	$lis_rows
);

if ( 0 === array_sum( $lis_active ) ) {
	WP_CLI::log( 'Both snippets are already off: nothing to do.' );
	return;
}
if ( 1 !== min( $lis_active ) ) {
	WP_CLI::error( 'Only one of #18 and #45 is active (' . wp_json_encode( $lis_active ) . '). The card and its sign-in only work together; look at the site before running this. Not touching anything.' );
}
if ( get_option( LIN_MIG_LP_BACKUP ) ) {
	WP_CLI::error( 'A backup from an earlier run is still saved (' . LIN_MIG_LP_BACKUP . ') but the snippets are on again. Roll back or delete that option first. Not touching anything.' );
}

foreach ( $lis_rows as $lis_id => $lis_row ) {
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "turn off snippet #$lis_id \"{$lis_row['name']}\" (code kept)." );
}

if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing written. Add "apply" to run it.' );
	return;
}

update_option( LIN_MIG_LP_BACKUP, $lis_active, false );
foreach ( array_keys( $lis_rows ) as $lis_id ) {
	Code_Snippets\deactivate_snippet( (int) $lis_id );
	$lis_after = lin_mig_lp_row( $lis_id );
	if ( ! $lis_after || 0 !== (int) $lis_after['active'] ) {
		WP_CLI::error( "Snippet #$lis_id is still on after turning it off. Run \"rollback apply\" to put both back, then look." );
	}
}

WP_CLI::success( 'Snippets #18 and #45 are off; lis-directory serves the sign-in card and /wp-json/lis/v1/login from the next request. Check a gated link signed out (for example /add-listing/) and /account/login/.' );
