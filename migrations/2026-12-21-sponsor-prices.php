<?php
/**
 * Page sponsor price (decision 2026-12-21): $250 / month for each page,
 * monthly only. The yearly variations lose their price, which takes them off
 * sale (LIS Directory refuses unpriced sponsor variations). The old prices
 * are saved in an option so a rollback puts them back.
 *
 * Run through 2026-12-21-sponsor-prices.sh (dry run by default).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LIS_MIG_SP_PRICES = array( 'month' => '250', 'year' => '' );
const LIS_MIG_SP_BACKUP = 'lis_mig_2026_12_21_sponsor_prices_before';

/** @return WC_Product_Variation[] */
function lis_mig_sp_variations() {
	$pid = function_exists( 'lis_directory_get_sponsor_product_id' ) ? (int) lis_directory_get_sponsor_product_id() : 0;
	$product = $pid ? wc_get_product( $pid ) : null;
	if ( ! $product ) {
		return array();
	}
	$out = array();
	foreach ( $product->get_children() as $vid ) {
		$v = wc_get_product( $vid );
		if ( $v ) {
			$out[] = $v;
		}
	}
	return $out;
}

function lis_mig_sp_set( $v, $price ) {
	$v->set_regular_price( $price );
	$v->set_price( $price );
	$v->save();
	if ( '' === $price ) {
		delete_post_meta( $v->get_id(), '_subscription_price' );
	} else {
		update_post_meta( $v->get_id(), '_subscription_price', $price );
	}
}

function lis_mig_sponsor_prices( $apply, $rollback ) {
	$vars = lis_mig_sp_variations();
	if ( ! $vars ) {
		return array( array( 'id' => 0, 'page' => '', 'billing' => '', 'now' => '', 'new' => '', 'action' => 'nothing to do: no sponsor product on this site' ) );
	}
	$backup = get_option( LIS_MIG_SP_BACKUP, array() );
	$rows   = array();
	foreach ( $vars as $v ) {
		$id      = $v->get_id();
		$billing = (string) get_post_meta( $id, '_lis_sp_billing_period', true );
		$now     = (string) $v->get_regular_price();
		if ( $rollback ) {
			if ( ! array_key_exists( $id, $backup ) ) {
				$new = $now;
				$act = 'skip: no saved price';
			} else {
				$new = (string) $backup[ $id ];
				$act = $new === $now ? 'skip: already' : ( $apply ? 'RESTORED' : 'would restore' );
			}
		} else {
			$new = array_key_exists( $billing, LIS_MIG_SP_PRICES ) ? LIS_MIG_SP_PRICES[ $billing ] : $now;
			$act = $new === $now ? 'skip: already' : ( $apply ? 'SET' : 'would set' );
		}
		if ( $apply && 0 === strpos( $act, 'SET' ) ) {
			if ( ! array_key_exists( $id, $backup ) ) {
				$backup[ $id ] = $now;
			}
			lis_mig_sp_set( $v, $new );
		} elseif ( $apply && 'RESTORED' === $act ) {
			lis_mig_sp_set( $v, $new );
		}
		$rows[] = array( 'id' => $id, 'page' => (string) get_post_meta( $id, '_lis_sp_placement', true ), 'billing' => $billing, 'now' => '' === $now ? '(none)' : $now, 'new' => '' === $new ? '(none, off sale)' : $new, 'action' => $act );
	}
	if ( $apply ) {
		if ( $rollback ) {
			delete_option( LIS_MIG_SP_BACKUP );
		} else {
			update_option( LIS_MIG_SP_BACKUP, $backup, false );
		}
		WC_Product_Variable::sync( $vars[0]->get_parent_id() );
		wc_delete_product_transients( $vars[0]->get_parent_id() );
	}
	return $rows;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	$lis_args     = isset( $args ) ? (array) $args : array();
	$lis_apply    = in_array( 'apply', $lis_args, true );
	$lis_rollback = in_array( 'rollback', $lis_args, true );
	$lis_rows     = lis_mig_sponsor_prices( $lis_apply, $lis_rollback );
	WP_CLI\Utils\format_items( 'table', $lis_rows, array( 'id', 'page', 'billing', 'now', 'new', 'action' ) );
	WP_CLI::log( $lis_apply ? 'Applied.' : 'Dry run: nothing changed. Run again with "apply" to make the change.' );
}
