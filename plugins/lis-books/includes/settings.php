<?php
/**
 * Plugin settings — stored in a single option, with sane defaults.
 *
 *  - payback_rate : percent of a lead project's take-home that flows back to
 *                   the business (default 20).
 *  - wc_statuses  : which WooCommerce order statuses count as income.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LIS_BOOKS_OPTION = 'lis_books_settings';

function lis_books_default_settings() {
	return array(
		'payback_rate' => 20.0,
		'wc_statuses'  => array( 'completed', 'processing' ),
	);
}

function lis_books_get_settings() {
	$saved = get_option( LIS_BOOKS_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, lis_books_default_settings() );
}

function lis_books_get_setting( $key ) {
	$settings = lis_books_get_settings();
	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

/**
 * The lead-project payback rate as a fraction (0.20 for 20%).
 */
function lis_books_payback_fraction() {
	$rate = (float) lis_books_get_setting( 'payback_rate' );
	return max( 0.0, $rate ) / 100.0;
}

/**
 * Sanitize + persist settings from the settings form. Returns the saved array.
 */
function lis_books_save_settings( array $input ) {
	$defaults = lis_books_default_settings();

	$payback = isset( $input['payback_rate'] ) ? (float) $input['payback_rate'] : $defaults['payback_rate'];
	$payback = min( 100.0, max( 0.0, $payback ) );

	$statuses = array();
	if ( ! empty( $input['wc_statuses'] ) && is_array( $input['wc_statuses'] ) ) {
		foreach ( $input['wc_statuses'] as $status ) {
			$statuses[] = sanitize_key( $status );
		}
	}
	if ( empty( $statuses ) ) {
		$statuses = $defaults['wc_statuses'];
	}

	$saved = array(
		'payback_rate' => $payback,
		'wc_statuses'  => array_values( array_unique( $statuses ) ),
	);
	update_option( LIS_BOOKS_OPTION, $saved );
	return $saved;
}
