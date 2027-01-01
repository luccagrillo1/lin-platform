<?php
/**
 * Custom post types for the ledger.
 *
 * Everything the user enters by hand is a CPT so we get WordPress's admin list
 * tables, search, and edit screens for free — no custom DB tables to maintain.
 * WooCommerce revenue is NOT stored here; it's read live from orders (see
 * woocommerce.php) so it always reflects the real order data.
 *
 * All CPTs are admin-only (public = false) and hang under the "Books" top-level
 * menu, which is registered in admin-pages.php.
 *
 *   lis_expense      — a business expense
 *   lis_ext_income   — income from outside WooCommerce
 *   lis_lead_project — a web-design project sourced from a business lead;
 *                      drives the 20% payback
 *   lis_payee        — a person who receives payouts, with a %/fixed rule
 *   lis_payout       — a recorded payout for a given month (pending/paid)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LIS_BOOKS_MENU = 'lis-books';

add_action( 'init', 'lis_books_register_cpts' );

function lis_books_register_cpts() {
	$common = array(
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => LIS_BOOKS_MENU,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'show_in_rest'        => false,
		'supports'            => array( 'title' ),
		'capability_type'     => 'post',
		'map_meta_cap'        => true,
	);

	register_post_type( 'lis_expense', array_merge( $common, array(
		'labels' => lis_books_cpt_labels( 'Expense', 'Expenses' ),
	) ) );

	register_post_type( 'lis_ext_income', array_merge( $common, array(
		'labels' => lis_books_cpt_labels( 'External Income', 'External Income' ),
	) ) );

	register_post_type( 'lis_lead_project', array_merge( $common, array(
		'labels' => lis_books_cpt_labels( 'Lead Project', 'Lead Projects' ),
	) ) );

	register_post_type( 'lis_payee', array_merge( $common, array(
		'labels' => lis_books_cpt_labels( 'Payee', 'Payees' ),
	) ) );

	register_post_type( 'lis_payout', array_merge( $common, array(
		'labels'  => lis_books_cpt_labels( 'Payout', 'Payouts' ),
		// Payouts are generated from the Payouts screen, not hand-added.
		'capabilities' => array( 'create_posts' => 'do_not_allow' ),
	) ) );

	// Expense categories — a reusable list behind the Category dropdown.
	// UI is our own single-select control (meta_box_cb => false), but the
	// taxonomy is what makes categories persist and auto-populate across
	// expenses, and what powers the list-table filter.
	register_taxonomy( 'lis_expense_cat', 'lis_expense', array(
		'labels'            => array(
			'name'          => 'Expense Categories',
			'singular_name' => 'Expense Category',
		),
		'public'            => false,
		'show_ui'           => false,
		'show_in_menu'      => false,
		'meta_box_cb'       => false,
		'show_admin_column' => false,
		'hierarchical'      => false,
		'query_var'         => true,
		'rewrite'           => false,
		'show_in_rest'      => false,
	) );
}

/**
 * Build a labels array from singular/plural names.
 */
function lis_books_cpt_labels( $singular, $plural ) {
	return array(
		'name'               => $plural,
		'singular_name'      => $singular,
		'add_new'            => 'Add New',
		'add_new_item'       => 'Add ' . $singular,
		'edit_item'          => 'Edit ' . $singular,
		'new_item'           => 'New ' . $singular,
		'view_item'          => 'View ' . $singular,
		'search_items'       => 'Search ' . $plural,
		'not_found'          => 'No ' . strtolower( $plural ) . ' found',
		'not_found_in_trash' => 'No ' . strtolower( $plural ) . ' in Trash',
		'all_items'          => $plural,
		'menu_name'          => $plural,
	);
}

/**
 * All ledger CPT slugs, for convenience elsewhere.
 */
function lis_books_cpt_slugs() {
	return array( 'lis_expense', 'lis_ext_income', 'lis_lead_project', 'lis_payee', 'lis_payout' );
}
