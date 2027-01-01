<?php
/**
 * Admin list-table columns for the ledger CPTs — amount, date, and the key
 * per-type detail visible at a glance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', 'lis_books_register_columns' );

function lis_books_register_columns() {
	add_filter( 'manage_lis_expense_posts_columns', 'lis_books_expense_columns' );
	add_action( 'manage_lis_expense_posts_custom_column', 'lis_books_expense_column', 10, 2 );
	add_action( 'restrict_manage_posts', 'lis_books_expense_cat_filter' );

	add_filter( 'manage_lis_ext_income_posts_columns', 'lis_books_income_columns' );
	add_action( 'manage_lis_ext_income_posts_custom_column', 'lis_books_income_column', 10, 2 );

	add_filter( 'manage_lis_lead_project_posts_columns', 'lis_books_lead_columns' );
	add_action( 'manage_lis_lead_project_posts_custom_column', 'lis_books_lead_column', 10, 2 );

	add_filter( 'manage_lis_payee_posts_columns', 'lis_books_payee_columns' );
	add_action( 'manage_lis_payee_posts_custom_column', 'lis_books_payee_column', 10, 2 );

	add_filter( 'manage_lis_payout_posts_columns', 'lis_books_payout_columns' );
	add_action( 'manage_lis_payout_posts_custom_column', 'lis_books_payout_column', 10, 2 );
}

/** Insert custom columns right after the title column. */
function lis_books_insert_columns( $columns, array $inserts ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			foreach ( $inserts as $ik => $il ) {
				$new[ $ik ] = $il;
			}
		}
	}
	return $new;
}

/* ---- Expenses ---- */
function lis_books_expense_columns( $columns ) {
	return lis_books_insert_columns( $columns, array(
		'lisb_date'     => 'Date',
		'lisb_amount'   => 'Amount',
		'lisb_category' => 'Category',
	) );
}
function lis_books_expense_column( $column, $post_id ) {
	switch ( $column ) {
		case 'lisb_date':
			echo esc_html( get_post_meta( $post_id, '_lisb_date', true ) ?: '—' );
			break;
		case 'lisb_amount':
			echo esc_html( lis_books_money( lis_books_parse_money( get_post_meta( $post_id, '_lisb_amount', true ) ) ) );
			break;
		case 'lisb_category':
			echo esc_html( get_post_meta( $post_id, '_lisb_category', true ) ?: '—' );
			break;
	}
}

/**
 * Category filter dropdown above the Expenses list. Submits the taxonomy query
 * var, which WordPress applies to the list query automatically.
 */
function lis_books_expense_cat_filter( $post_type ) {
	if ( 'lis_expense' !== $post_type ) {
		return;
	}
	$terms = get_terms( array( 'taxonomy' => 'lis_expense_cat', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return;
	}
	$current = isset( $_GET['lis_expense_cat'] ) ? sanitize_text_field( wp_unslash( $_GET['lis_expense_cat'] ) ) : '';
	echo '<select name="lis_expense_cat"><option value="">All categories</option>';
	foreach ( $terms as $term ) {
		printf(
			'<option value="%s" %s>%s</option>',
			esc_attr( $term->slug ),
			selected( $current, $term->slug, false ),
			esc_html( $term->name )
		);
	}
	echo '</select>';
}

/* ---- External income ---- */
function lis_books_income_columns( $columns ) {
	return lis_books_insert_columns( $columns, array(
		'lisb_date'   => 'Date',
		'lisb_amount' => 'Amount',
		'lisb_source' => 'Source',
	) );
}
function lis_books_income_column( $column, $post_id ) {
	switch ( $column ) {
		case 'lisb_date':
			echo esc_html( get_post_meta( $post_id, '_lisb_date', true ) ?: '—' );
			break;
		case 'lisb_amount':
			echo esc_html( lis_books_money( lis_books_parse_money( get_post_meta( $post_id, '_lisb_amount', true ) ) ) );
			break;
		case 'lisb_source':
			echo esc_html( get_post_meta( $post_id, '_lisb_source', true ) ?: '—' );
			break;
	}
}

/* ---- Lead projects ---- */
function lis_books_lead_columns( $columns ) {
	return lis_books_insert_columns( $columns, array(
		'lisb_date'      => 'Date',
		'lisb_take_home' => 'Take-home',
		'lisb_payback'   => 'Payback to business',
		'lisb_client'    => 'Client',
	) );
}
function lis_books_lead_column( $column, $post_id ) {
	switch ( $column ) {
		case 'lisb_date':
			echo esc_html( get_post_meta( $post_id, '_lisb_date', true ) ?: '—' );
			break;
		case 'lisb_take_home':
			echo esc_html( lis_books_money( lis_books_parse_money( get_post_meta( $post_id, '_lisb_take_home', true ) ) ) );
			break;
		case 'lisb_payback':
			$take = lis_books_parse_money( get_post_meta( $post_id, '_lisb_take_home', true ) );
			echo esc_html( lis_books_money( round( $take * lis_books_payback_fraction(), 2 ) ) );
			break;
		case 'lisb_client':
			echo esc_html( get_post_meta( $post_id, '_lisb_client', true ) ?: '—' );
			break;
	}
}

/* ---- Payees ---- */
function lis_books_payee_columns( $columns ) {
	return lis_books_insert_columns( $columns, array(
		'lisb_rule'   => 'Payout rule',
		'lisb_active' => 'Active',
	) );
}
function lis_books_payee_column( $column, $post_id ) {
	switch ( $column ) {
		case 'lisb_rule':
			$type  = get_post_meta( $post_id, '_lisb_rule_type', true );
			$value = lis_books_parse_money( get_post_meta( $post_id, '_lisb_rule_value', true ) );
			if ( 'fixed' === $type ) {
				echo esc_html( lis_books_money( $value ) . ' / month' );
			} else {
				echo esc_html( rtrim( rtrim( number_format( $value, 2 ), '0' ), '.' ) . '% of net' );
			}
			break;
		case 'lisb_active':
			echo get_post_meta( $post_id, '_lisb_active', true ) ? 'Yes' : '—';
			break;
	}
}

/* ---- Payouts ---- */
function lis_books_payout_columns( $columns ) {
	return lis_books_insert_columns( $columns, array(
		'lisb_month'  => 'Month',
		'lisb_amount' => 'Amount',
		'lisb_status' => 'Status',
	) );
}
function lis_books_payout_column( $column, $post_id ) {
	switch ( $column ) {
		case 'lisb_month':
			$ym = get_post_meta( $post_id, '_lisb_month', true );
			echo esc_html( $ym ? lis_books_month_label( $ym ) : '—' );
			break;
		case 'lisb_amount':
			echo esc_html( lis_books_money( lis_books_parse_money( get_post_meta( $post_id, '_lisb_amount', true ) ) ) );
			break;
		case 'lisb_status':
			echo esc_html( ucfirst( get_post_meta( $post_id, '_lisb_status', true ) ?: 'pending' ) );
			break;
	}
}
