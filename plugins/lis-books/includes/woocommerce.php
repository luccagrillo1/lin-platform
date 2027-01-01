<?php
/**
 * WooCommerce revenue — read live from orders, never duplicated into our own
 * storage, so the numbers always match the store.
 *
 * "Money coming in" = order total minus refunds, for the order statuses chosen
 * in Books → Settings (default: completed + processing), counted by the order's
 * created date.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is WooCommerce available to query?
 */
function lis_books_wc_active() {
	return function_exists( 'wc_get_orders' );
}

/**
 * Net WooCommerce revenue for a YYYY-MM month.
 *
 * @return float
 */
function lis_books_wc_income_for_month( $ym ) {
	if ( ! lis_books_wc_active() ) {
		return 0.0;
	}

	list( $first, $last ) = lis_books_month_bounds( $ym );
	$statuses = (array) lis_books_get_setting( 'wc_statuses' );

	$orders = wc_get_orders( array(
		'limit'        => -1,
		'status'       => $statuses,
		'type'         => 'shop_order',
		'date_created' => $first . '...' . $last,
		'return'       => 'objects',
	) );

	$total = 0.0;
	foreach ( $orders as $order ) {
		if ( ! is_a( $order, 'WC_Order' ) ) {
			continue;
		}
		// Net of refunds: get_total() is gross, get_total_refunded() is positive.
		$total += (float) $order->get_total() - (float) $order->get_total_refunded();
	}

	return round( $total, 2 );
}

/**
 * Net WooCommerce revenue for an arbitrary Y-m-d..Y-m-d date range.
 *
 * @return float
 */
function lis_books_wc_income_for_range( $from, $to ) {
	if ( ! lis_books_wc_active() ) {
		return 0.0;
	}
	$orders = wc_get_orders( array(
		'limit'        => -1,
		'status'       => (array) lis_books_get_setting( 'wc_statuses' ),
		'type'         => 'shop_order',
		'date_created' => $from . '...' . $to,
		'return'       => 'objects',
	) );

	$total = 0.0;
	foreach ( $orders as $order ) {
		if ( ! is_a( $order, 'WC_Order' ) ) {
			continue;
		}
		$total += (float) $order->get_total() - (float) $order->get_total_refunded();
	}
	return round( $total, 2 );
}

/**
 * Order count for a date range.
 */
function lis_books_wc_order_count_for_range( $from, $to ) {
	if ( ! lis_books_wc_active() ) {
		return 0;
	}
	$orders = wc_get_orders( array(
		'limit'        => -1,
		'status'       => (array) lis_books_get_setting( 'wc_statuses' ),
		'type'         => 'shop_order',
		'date_created' => $from . '...' . $to,
		'return'       => 'ids',
	) );
	return count( $orders );
}

/**
 * Order count for a month — used in the summary for context.
 */
function lis_books_wc_order_count_for_month( $ym ) {
	if ( ! lis_books_wc_active() ) {
		return 0;
	}
	list( $first, $last ) = lis_books_month_bounds( $ym );
	$orders = wc_get_orders( array(
		'limit'        => -1,
		'status'       => (array) lis_books_get_setting( 'wc_statuses' ),
		'type'         => 'shop_order',
		'date_created' => $first . '...' . $last,
		'return'       => 'ids',
	) );
	return count( $orders );
}
