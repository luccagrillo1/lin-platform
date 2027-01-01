<?php
/**
 * The money math — the one place the arrangement's rules live.
 *
 * Business net (the base for payouts) = WooCommerce income (net of refunds)
 * + external income − expenses. Lead-project paybacks are deliberately EXCLUDED
 * from this base: they are money flowing back into the business "downstream" of
 * the payout calc, so they never loop back to inflate anyone's percent cut.
 *
 * Per payee:
 *   - percent rule → rule_value% of business net
 *   - fixed rule   → a flat monthly amount
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sum a money meta key across all published entries of a CPT whose `_lisb_date`
 * falls inside the given YYYY-MM month.
 */
function lis_books_sum_amount_for_month( $post_type, $amount_key, $ym ) {
	list( $first, $last ) = lis_books_month_bounds( $ym );

	$ids = get_posts( array(
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array(
			array(
				'key'     => '_lisb_date',
				'value'   => array( $first, $last ),
				'compare' => 'BETWEEN',
				'type'    => 'DATE',
			),
		),
	) );

	$total = 0.0;
	foreach ( $ids as $id ) {
		$total += lis_books_parse_money( get_post_meta( $id, $amount_key, true ) );
	}
	return round( $total, 2 );
}

function lis_books_expenses_for_month( $ym ) {
	return lis_books_sum_amount_for_month( 'lis_expense', '_lisb_amount', $ym );
}

function lis_books_ext_income_for_month( $ym ) {
	return lis_books_sum_amount_for_month( 'lis_ext_income', '_lisb_amount', $ym );
}

/**
 * Total lead-project take-home for the month (the base the payback is a cut of).
 */
function lis_books_lead_take_home_for_month( $ym ) {
	return lis_books_sum_amount_for_month( 'lis_lead_project', '_lisb_take_home', $ym );
}

/**
 * Paybacks into the business for the month = payback_rate × lead take-home.
 * Downstream of the payout base by design.
 */
function lis_books_paybacks_for_month( $ym ) {
	return round( lis_books_lead_take_home_for_month( $ym ) * lis_books_payback_fraction(), 2 );
}

/**
 * Business net = WooCommerce income + external income − expenses.
 * Paybacks are NOT part of this base.
 */
function lis_books_business_net( $ym ) {
	$wc  = lis_books_wc_income_for_month( $ym );
	$ext = lis_books_ext_income_for_month( $ym );
	$exp = lis_books_expenses_for_month( $ym );
	return round( $wc + $ext - $exp, 2 );
}

/**
 * Sum a money meta key across published entries of a CPT whose `_lisb_date`
 * falls inside an arbitrary Y-m-d..Y-m-d range.
 */
function lis_books_sum_amount_for_range( $post_type, $amount_key, $from, $to ) {
	$ids = get_posts( array(
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array(
			array(
				'key'     => '_lisb_date',
				'value'   => array( $from, $to ),
				'compare' => 'BETWEEN',
				'type'    => 'DATE',
			),
		),
	) );

	$total = 0.0;
	foreach ( $ids as $id ) {
		$total += lis_books_parse_money( get_post_meta( $id, $amount_key, true ) );
	}
	return round( $total, 2 );
}

/**
 * A whole-range "catch-up" summary — one lump over the entire span, per the
 * agreed design. Percent payees take their cut of the range's total net; fixed
 * payees are counted once per calendar month the range touches. Read-only: this
 * does not create any payout records.
 */
function lis_books_range_summary( $from, $to ) {
	$wc  = lis_books_wc_income_for_range( $from, $to );
	$ext = lis_books_sum_amount_for_range( 'lis_ext_income', '_lisb_amount', $from, $to );
	$exp = lis_books_sum_amount_for_range( 'lis_expense', '_lisb_amount', $from, $to );
	$net = round( $wc + $ext - $exp, 2 );

	$months = lis_books_month_count( $from, $to );

	$payouts = array();
	$payout_total = 0.0;
	foreach ( lis_books_active_payees() as $payee ) {
		$type  = get_post_meta( $payee->ID, '_lisb_rule_type', true ) ?: 'percent';
		$value = lis_books_parse_money( get_post_meta( $payee->ID, '_lisb_rule_value', true ) );

		if ( 'fixed' === $type ) {
			$amount = round( $value * $months, 2 ); // fixed is per-month.
		} else {
			$amount = round( max( 0.0, $net ) * ( $value / 100.0 ), 2 );
		}

		$payouts[] = array(
			'payee_id' => $payee->ID,
			'name'     => get_the_title( $payee ),
			'type'     => $type,
			'value'    => $value,
			'amount'   => $amount,
		);
		$payout_total += $amount;
	}

	$take_home = lis_books_sum_amount_for_range( 'lis_lead_project', '_lisb_take_home', $from, $to );
	$payback   = round( $take_home * lis_books_payback_fraction(), 2 );

	return array(
		'from'              => $from,
		'to'                => $to,
		'months'            => $months,
		'wc_income'         => $wc,
		'wc_order_count'    => lis_books_wc_order_count_for_range( $from, $to ),
		'ext_income'        => $ext,
		'expenses'          => $exp,
		'business_net'      => $net,
		'payouts'           => $payouts,
		'payout_total'      => round( $payout_total, 2 ),
		'lead_take_home'    => $take_home,
		'payback'           => $payback,
		'business_retained' => round( $net - $payout_total + $payback, 2 ),
	);
}

/**
 * All active payees as post objects.
 */
function lis_books_active_payees() {
	return get_posts( array(
		'post_type'      => 'lis_payee',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'meta_query'     => array(
			array(
				'key'     => '_lisb_active',
				'value'   => '1',
				'compare' => '=',
			),
		),
	) );
}

/**
 * The payout amount a payee earns against a given business net.
 * Percent payouts floor at 0 (no negative payout when the business runs a loss);
 * fixed payouts are always due.
 */
function lis_books_payee_amount( $payee_id, $net ) {
	$type  = get_post_meta( $payee_id, '_lisb_rule_type', true );
	$value = lis_books_parse_money( get_post_meta( $payee_id, '_lisb_rule_value', true ) );

	if ( 'fixed' === $type ) {
		return round( $value, 2 );
	}
	// percent
	return round( max( 0.0, (float) $net ) * ( $value / 100.0 ), 2 );
}

/**
 * Full monthly summary as a structured array — the single source the summary
 * screen and payout generation both read from.
 */
function lis_books_month_summary( $ym ) {
	$ym  = lis_books_sanitize_month( $ym );
	$wc  = lis_books_wc_income_for_month( $ym );
	$ext = lis_books_ext_income_for_month( $ym );
	$exp = lis_books_expenses_for_month( $ym );
	$net = round( $wc + $ext - $exp, 2 );

	$payouts = array();
	$payout_total = 0.0;
	foreach ( lis_books_active_payees() as $payee ) {
		$amount = lis_books_payee_amount( $payee->ID, $net );
		$payouts[] = array(
			'payee_id' => $payee->ID,
			'name'     => get_the_title( $payee ),
			'type'     => get_post_meta( $payee->ID, '_lisb_rule_type', true ) ?: 'percent',
			'value'    => lis_books_parse_money( get_post_meta( $payee->ID, '_lisb_rule_value', true ) ),
			'amount'   => $amount,
		);
		$payout_total += $amount;
	}

	$take_home = lis_books_lead_take_home_for_month( $ym );
	$payback   = round( $take_home * lis_books_payback_fraction(), 2 );

	return array(
		'month'            => $ym,
		'wc_income'        => $wc,
		'wc_order_count'   => lis_books_wc_order_count_for_month( $ym ),
		'ext_income'       => $ext,
		'expenses'         => $exp,
		'business_net'     => $net,
		'payouts'          => $payouts,
		'payout_total'     => round( $payout_total, 2 ),
		'lead_take_home'   => $take_home,
		'payback'          => $payback,
		// What the business keeps: net, less distributions, plus paybacks in.
		'business_retained' => round( $net - $payout_total + $payback, 2 ),
	);
}
