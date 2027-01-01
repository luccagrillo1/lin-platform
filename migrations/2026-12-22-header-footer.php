<?php
/**
 * Switch on the `lin` header, phone menu and footer for everyone (plan §8, step 2).
 *
 * Sets the option `lin_header_enabled` to '1'. The theme reads it in
 * lin_header_on() (themes/lin/inc/header-footer.php); without it the site keeps
 * Astra's header and footer. Menus, theme locations and Astra's settings are not
 * touched, so the rollback is just the option going back.
 *
 *   wp eval-file 2026-12-22-header-footer.php                    dry run
 *   wp eval-file 2026-12-22-header-footer.php apply
 *   wp eval-file 2026-12-22-header-footer.php rollback [apply]   Astra's header again
 *
 * Needs 2026-12-22-activate-lin first, and a deployed `lin` theme whose
 * lin_header_on() reads the option (0.2.3 or later). Only `apply` writes
 * anything. On a test copy ?lin_header=0 still shows Astra's header for a
 * side-by-side check after the switch.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_HF_OPTION = 'lin_header_enabled';
const LIN_MIG_HF_BACKUP = 'lin_mig_2026_12_22_header_footer_before';

$lis_now = get_option( LIN_MIG_HF_OPTION, null );
WP_CLI::log( 'Site: ' . home_url() . ' (' . wp_get_environment_type() . '). Theme "' . get_stylesheet() . '". ' . LIN_MIG_HF_OPTION . ': ' . ( null === $lis_now ? 'not set' : '"' . $lis_now . '"' ) . '.' );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_HF_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . ( $lis_before['existed'] ? 'set ' . LIN_MIG_HF_OPTION . ' back to "' . $lis_before['value'] . '"' : 'delete ' . LIN_MIG_HF_OPTION ) . ', so Astra\'s header and footer come back.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	if ( $lis_before['existed'] ) {
		update_option( LIN_MIG_HF_OPTION, $lis_before['value'], true );
	} else {
		delete_option( LIN_MIG_HF_OPTION );
	}
	delete_option( LIN_MIG_HF_BACKUP );
	WP_CLI::success( 'Astra\'s header and footer are back. Clear the edge cache so cached pages show it.' );
	return;
}

if ( '1' === (string) $lis_now ) {
	WP_CLI::log( 'Already done: the lin header is on.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
$lis_file = get_theme_root() . '/lin/inc/header-footer.php';
if ( ! file_exists( $lis_file ) || false === strpos( (string) file_get_contents( $lis_file ), LIN_MIG_HF_OPTION ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
	WP_CLI::error( 'The deployed lin theme does not read ' . LIN_MIG_HF_OPTION . ' yet. Deploy lin 0.2.3 or later first.' );
}
foreach ( array( 'lin-header', 'lin-drawer', 'lin-footer' ) as $lis_part ) {
	if ( ! file_exists( get_theme_root() . '/lin/template-parts/' . $lis_part . '.php' ) ) {
		WP_CLI::error( 'lin/template-parts/' . $lis_part . '.php is not on this site. Deploy the theme first.' );
	}
}
$lis_locations = get_nav_menu_locations();
foreach ( array( 'primary', 'mobile_menu', 'footer_menu' ) as $lis_loc ) {
	WP_CLI::log( 'Menu location "' . $lis_loc . '": ' . ( empty( $lis_locations[ $lis_loc ] ) ? 'EMPTY (that part of the lin header or footer would be blank)' : 'menu #' . $lis_locations[ $lis_loc ] ) . '.' );
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'set ' . LIN_MIG_HF_OPTION . ' to "1": every page gets the lin header, phone menu and footer.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_HF_BACKUP,
	array(
		'existed' => null !== $lis_now,
		'value'   => null === $lis_now ? '' : (string) $lis_now,
	),
	false
);
update_option( LIN_MIG_HF_OPTION, '1', true );
if ( '1' !== (string) get_option( LIN_MIG_HF_OPTION ) ) {
	WP_CLI::error( 'The option did not save. Run "rollback apply".' );
}
WP_CLI::success( 'The lin header and footer are on. Clear the edge cache, then load a few pages signed out and signed in.' );
