<?php
/**
 * Switch on the phone polish stylesheet for every page (plan §3.6).
 *
 * Sets the option `lin_mobile_native` to '1'. The theme reads it in
 * lin_mobile_native_on() (themes/lin/inc/mobile-native.php); without it no page
 * loads assets/css/mobile-native.css. Nothing else is touched, so the rollback
 * is just the option going back. Check: docs/theme/audits/2026-12-22-mobile-native.md.
 *
 *   wp eval-file 2026-12-22-mobile-native.php                    dry run
 *   wp eval-file 2026-12-22-mobile-native.php apply
 *   wp eval-file 2026-12-22-mobile-native.php rollback [apply]   off again
 *
 * Needs 2026-12-22-activate-lin first, and a deployed `lin` theme that
 * requires inc/mobile-native.php. Only `apply` writes anything. On a test copy
 * ?lin_mobile=0 still leaves it out for a side-by-side check after the switch.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_MN_OPTION = 'lin_mobile_native';
const LIN_MIG_MN_BACKUP = 'lin_mig_2026_12_22_mobile_native_before';

$lis_now = get_option( LIN_MIG_MN_OPTION, null );
WP_CLI::log( 'Site: ' . home_url() . ' (' . wp_get_environment_type() . '). Theme "' . get_stylesheet() . '". ' . LIN_MIG_MN_OPTION . ': ' . ( null === $lis_now ? 'not set' : '"' . $lis_now . '"' ) . '.' );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_MN_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . ( $lis_before['existed'] ? 'set ' . LIN_MIG_MN_OPTION . ' back to "' . $lis_before['value'] . '"' : 'delete ' . LIN_MIG_MN_OPTION ) . ', so no page loads mobile-native.css.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	if ( $lis_before['existed'] ) {
		update_option( LIN_MIG_MN_OPTION, $lis_before['value'], true );
	} else {
		delete_option( LIN_MIG_MN_OPTION );
	}
	delete_option( LIN_MIG_MN_BACKUP );
	WP_CLI::success( 'mobile-native.css is off. Clear the edge cache so cached pages drop it.' );
	return;
}

if ( '1' === (string) $lis_now ) {
	WP_CLI::log( 'Already done: mobile-native.css is on.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
$lis_file = get_theme_root() . '/lin/inc/mobile-native.php';
if ( ! file_exists( $lis_file ) || false === strpos( (string) file_get_contents( $lis_file ), LIN_MIG_MN_OPTION ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
	WP_CLI::error( 'The deployed lin theme does not have inc/mobile-native.php reading ' . LIN_MIG_MN_OPTION . '. Deploy it first.' );
}
if ( false === strpos( (string) file_get_contents( get_theme_root() . '/lin/functions.php' ), 'inc/mobile-native.php' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
	WP_CLI::error( 'The deployed lin functions.php does not require inc/mobile-native.php, so the option would do nothing.' );
}
if ( ! file_exists( get_theme_root() . '/lin/assets/css/mobile-native.css' ) ) {
	WP_CLI::error( 'lin/assets/css/mobile-native.css is not on this site. Deploy the theme first.' );
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'set ' . LIN_MIG_MN_OPTION . ' to "1": every page loads mobile-native.css (no tap flash, touch press states, touch-action, dvh).' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_MN_BACKUP,
	array(
		'existed' => null !== $lis_now,
		'value'   => null === $lis_now ? '' : (string) $lis_now,
	),
	false
);
update_option( LIN_MIG_MN_OPTION, '1', true );
if ( '1' !== (string) get_option( LIN_MIG_MN_OPTION ) ) {
	WP_CLI::error( 'The option did not save. Run "rollback apply".' );
}
WP_CLI::success( 'mobile-native.css is on. Clear the edge cache, then check a few pages on a real phone.' );
