<?php
/**
 * Switch lin pages to lin's own page shell (Astra-drop plan,
 * docs/theme/audits/2026-12-23-astra-dependency.md §3 step 6).
 *
 * Sets the option `lin_shell_enabled` to '1'. The theme reads it in
 * lin_shell_on() (themes/lin/inc/shell.php): lin templates then load
 * header-lin.php / footer-lin.php instead of Astra's header.php / footer.php.
 * While Astra is the parent the HTML is the same either way (E2E flow 24), so
 * this changes nothing visible; it's the step that lets Astra go later. Pages
 * without a lin template, and the plugins' templates, keep Astra's shell.
 *
 *   wp eval-file 2026-12-24-lin-shell.php                    dry run
 *   wp eval-file 2026-12-24-lin-shell.php apply
 *   wp eval-file 2026-12-24-lin-shell.php rollback [apply]   Astra's shell again
 *
 * Needs a deployed lin 0.3.14 or later (header-lin.php, footer-lin.php and
 * inc/shell.php). Only `apply` writes anything. On a test copy ?lin_shell=0
 * still shows Astra's shell for a side-by-side check after the switch.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_SH_OPTION = 'lin_shell_enabled';
const LIN_MIG_SH_BACKUP = 'lin_mig_2026_12_24_lin_shell_before';

$lis_now = get_option( LIN_MIG_SH_OPTION, null );
WP_CLI::log( 'Site: ' . home_url() . ' (' . wp_get_environment_type() . '). Theme "' . get_stylesheet() . '". ' . LIN_MIG_SH_OPTION . ': ' . ( null === $lis_now ? 'not set' : '"' . $lis_now . '"' ) . '.' );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_SH_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . ( $lis_before['existed'] ? 'set ' . LIN_MIG_SH_OPTION . ' back to "' . $lis_before['value'] . '"' : 'delete ' . LIN_MIG_SH_OPTION ) . ', so lin pages load Astra\'s header.php / footer.php again.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	if ( $lis_before['existed'] ) {
		update_option( LIN_MIG_SH_OPTION, $lis_before['value'], true );
	} else {
		delete_option( LIN_MIG_SH_OPTION );
	}
	delete_option( LIN_MIG_SH_BACKUP );
	WP_CLI::success( 'lin pages use Astra\'s shell again. Clear the edge cache.' );
	return;
}

if ( '1' === (string) $lis_now ) {
	WP_CLI::log( 'Already done: lin\'s shell is on.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Activate it first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
foreach ( array( 'inc/shell.php', 'header-lin.php', 'footer-lin.php' ) as $lis_part ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_part ) ) {
		WP_CLI::error( 'lin/' . $lis_part . ' is not on this site. Deploy lin 0.3.14 or later first.' );
	}
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'set ' . LIN_MIG_SH_OPTION . ' to "1": lin pages load header-lin.php / footer-lin.php instead of Astra\'s.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_SH_BACKUP,
	array(
		'existed' => null !== $lis_now,
		'value'   => null === $lis_now ? '' : (string) $lis_now,
	),
	false
);
update_option( LIN_MIG_SH_OPTION, '1', true );
if ( '1' !== (string) get_option( LIN_MIG_SH_OPTION ) ) {
	WP_CLI::error( 'The option did not save. Run "rollback apply".' );
}
WP_CLI::success( 'lin\'s shell is on. Clear the edge cache, then compare a few lin pages with ?lin_shell=0 (signed out and signed in).' );
