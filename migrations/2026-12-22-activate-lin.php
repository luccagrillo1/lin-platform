<?php
/**
 * Switch the site from Astra to `lin`, Astra's child theme (plan §1).
 *
 * WordPress keeps theme mods (logo, Customizer values, menu locations) and
 * Additional CSS per theme, so a plain switch drops them. This copies both to
 * `lin` first, then switches. Astra's own settings are in the shared
 * `astra-settings` option and carry over on their own. No page changes here:
 * the site has to look exactly the same afterwards.
 *
 *   wp eval-file 2026-12-22-activate-lin.php                    dry run
 *   wp eval-file 2026-12-22-activate-lin.php apply
 *   wp eval-file 2026-12-22-activate-lin.php rollback [apply]   back to Astra
 *
 * Files first: `lin` has to be deployed before this runs (plan §2.3). It stops
 * if `lin` is missing or broken, or if the active theme isn't the expected one.
 *
 * Astra's own mods and CSS are never written, so the rollback only switches
 * back. The widget layout is saved before the switch and restored by the
 * rollback, because WordPress may reshuffle widgets when the theme changes.
 * Customizer changes made while `lin` is active stay with `lin`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_AL_FROM   = 'astra';
const LIN_MIG_AL_TO     = 'lin';
const LIN_MIG_AL_BACKUP = 'lin_mig_2026_12_22_activate_before';

/** Widgets per area, without the bookkeeping key. */
function lin_mig_al_widgets() {
	$w = (array) get_option( 'sidebars_widgets', array() );
	unset( $w['array_version'] );
	return $w;
}

$lis_now = get_stylesheet();
WP_CLI::log( 'Site: ' . home_url() . '. Active theme: ' . $lis_now );

if ( $lis_rollback ) {
	if ( LIN_MIG_AL_FROM === $lis_now ) {
		WP_CLI::log( 'Astra is already active. Nothing to roll back.' );
		return;
	}
	$lis_before = get_option( LIN_MIG_AL_BACKUP );
	if ( LIN_MIG_AL_TO !== $lis_now || ! is_array( $lis_before ) ) {
		WP_CLI::error( 'This script did not make the current switch. Not touching anything.' );
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'switch back to Astra and restore the widget layout.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	switch_theme( LIN_MIG_AL_FROM );
	delete_option( 'theme_switched' ); // Skips the widget reshuffle on the next load.
	update_option( 'theme_mods_' . LIN_MIG_AL_FROM, $lis_before['mods'] );
	update_option( 'sidebars_widgets', $lis_before['widgets'] );
	delete_option( LIN_MIG_AL_BACKUP );
	wp_cache_flush();
	WP_CLI::success( 'Astra is active again.' );
	return;
}

if ( LIN_MIG_AL_TO === $lis_now ) {
	WP_CLI::log( 'Already done: lin is active.' );
	return;
}
if ( LIN_MIG_AL_FROM !== $lis_now ) {
	WP_CLI::error( 'Expected Astra to be active. Not touching anything.' );
}
$lis_theme = wp_get_theme( LIN_MIG_AL_TO );
if ( ! $lis_theme->exists() || $lis_theme->errors() ) {
	WP_CLI::error( 'The lin theme is missing or broken on this site. Deploy it first.' );
}
if ( LIN_MIG_AL_FROM !== $lis_theme->get_template() ) {
	WP_CLI::error( 'lin is not a child of Astra here. Not touching anything.' );
}

$lis_mods = (array) get_option( 'theme_mods_' . LIN_MIG_AL_FROM, array() );
$lis_css  = (string) wp_get_custom_css( LIN_MIG_AL_FROM );

WP_CLI::log( 'Theme mods to copy: ' . count( $lis_mods ) . ' (logo ' . ( $lis_mods['custom_logo'] ?? 'none' ) . ', menu locations ' . wp_json_encode( $lis_mods['nav_menu_locations'] ?? array() ) . ')' );
WP_CLI::log( 'Additional CSS to copy: ' . strlen( $lis_css ) . ' bytes' );
foreach ( lin_mig_al_widgets() as $lis_area => $lis_list ) {
	if ( $lis_list ) {
		WP_CLI::log( 'Widgets in ' . $lis_area . ': ' . count( (array) $lis_list ) );
	}
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'copy those to lin ' . $lis_theme->get( 'Version' ) . ' and switch to it.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

$lis_widgets = get_option( 'sidebars_widgets', array() );
update_option( LIN_MIG_AL_BACKUP, array( 'mods' => $lis_mods, 'widgets' => $lis_widgets ), false );

$lis_new_mods = $lis_mods;
unset( $lis_new_mods['custom_css_post_id'], $lis_new_mods['sidebars_widgets'] );
if ( '' !== $lis_css ) {
	// WP-CLI has no user, so kses would turn ">" in selectors into "&gt;".
	kses_remove_filters();
	$lis_post = wp_update_custom_css_post( $lis_css, array( 'stylesheet' => LIN_MIG_AL_TO ) );
	if ( is_wp_error( $lis_post ) ) {
		WP_CLI::error( 'Additional CSS was not copied: ' . $lis_post->get_error_message() );
	}
	if ( $lis_css !== $lis_post->post_content ) {
		WP_CLI::error( 'The copied Additional CSS differs from the original. Theme not switched.' );
	}
	$lis_new_mods['custom_css_post_id'] = $lis_post->ID;
}
update_option( 'theme_mods_' . LIN_MIG_AL_TO, $lis_new_mods );

switch_theme( LIN_MIG_AL_TO );
delete_option( 'theme_switched' ); // Same widget areas (child theme), so no reshuffle.
update_option( 'theme_mods_' . LIN_MIG_AL_TO, $lis_new_mods );
update_option( 'sidebars_widgets', $lis_widgets );
wp_cache_flush();

if ( LIN_MIG_AL_TO !== get_option( 'stylesheet' ) || LIN_MIG_AL_FROM !== get_option( 'template' ) ) {
	WP_CLI::error( 'The switch did not take. Run "rollback apply".' );
}
WP_CLI::success( 'lin is active. Check the home page, /about/, a listing and checkout against the baseline.' );
