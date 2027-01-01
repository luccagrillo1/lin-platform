<?php
/**
 * Page sponsor setup: the same result as Sponsor Settings → Quick setup
 * ("Create Page Sponsor product", "Create the sponsor page"), plus publishing
 * the product. Prices are a separate script (2026-12-21-sponsor-prices.*);
 * until that runs, every variation is unpriced, so nothing can be bought.
 *
 * What it records: the IDs it created, in LIS_MIG_SS_LOG, so a rollback
 * trashes only those (never a product or page that was there before).
 *
 * Run through 2026-12-21-sponsor-setup.sh (dry run by default).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LIS_MIG_SS_LOG = 'lis_mig_2026_12_21_sponsor_setup';

function lis_mig_ss_row( $what, $now, $new, $action ) {
	return array( 'what' => $what, 'now' => $now, 'new' => $new, 'action' => $action );
}

/** Missing pieces of LIS Directory mean the code isn't deployed here yet. */
function lis_mig_ss_ready() {
	foreach ( array( 'lis_directory_generate_sponsor_product', 'lis_directory_get_sponsor_product_id', 'lis_directory_get_sponsor_variation', 'lis_directory_sponsor_placements', 'lis_directory_sponsor_billing_labels' ) as $fn ) {
		if ( ! function_exists( $fn ) ) {
			return 'LIS Directory 0.87.0+ is not active here (missing ' . $fn . '). Deploy first.';
		}
	}
	if ( ! class_exists( 'WooCommerce' ) ) {
		return 'WooCommerce is not active.';
	}
	if ( ! class_exists( 'WC_Subscriptions' ) ) {
		return 'WooCommerce Subscriptions is not active: the product would be a one-time purchase. Stopping.';
	}
	return '';
}

/** The page the sponsor card links to: the saved one, else a page at /sponsor/. */
function lis_mig_ss_find_page() {
	$id = (int) get_option( 'lis_directory_sponsor_page_id' );
	if ( $id && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
		return $id;
	}
	$page = get_page_by_path( 'sponsor', OBJECT, 'page' );
	return $page ? (int) $page->ID : 0;
}

function lis_mig_ss_setup( $apply ) {
	$rows = array();
	$log  = get_option( LIS_MIG_SS_LOG, array() );

	// Product and variations.
	$pid     = (int) lis_directory_get_sponsor_product_id();
	$product = $pid ? wc_get_product( $pid ) : null;
	$missing = array();
	foreach ( lis_directory_sponsor_placements() as $placement => $page_label ) {
		foreach ( lis_directory_sponsor_billing_labels() as $period => $bill_label ) {
			if ( ! $product || ! lis_directory_get_sponsor_variation( $placement, $period ) ) {
				$missing[] = $page_label . ' / ' . $bill_label;
			}
		}
	}
	if ( ! $product ) {
		$rows[] = lis_mig_ss_row( 'Page Sponsor product', '(none)', 'variable subscription, ' . count( $missing ) . ' variations', $apply ? 'CREATED' : 'would create' );
	} elseif ( $missing ) {
		$rows[] = lis_mig_ss_row( 'Page Sponsor product #' . $pid, 'missing: ' . implode( ', ', $missing ), 'all variations', $apply ? 'ADDED' : 'would add' );
	} else {
		$rows[] = lis_mig_ss_row( 'Page Sponsor product #' . $pid, 'all variations', 'all variations', 'skip: already' );
	}
	if ( $apply && ( ! $product || $missing ) ) {
		$result = lis_directory_generate_sponsor_product();
		if ( is_wp_error( $result ) ) {
			WP_CLI::error( 'Product: ' . $result->get_error_message() );
		}
		if ( ! $product ) {
			$log['product_id'] = (int) $result['product_id'];
		}
		$pid     = (int) $result['product_id'];
		$product = wc_get_product( $pid );
	}

	// Publish it (Quick setup leaves a draft). Unpriced variations stay unbuyable.
	$status = $product ? $product->get_status() : 'draft';
	if ( 'publish' === $status ) {
		$rows[] = lis_mig_ss_row( 'Product status', 'publish', 'publish', 'skip: already' );
	} else {
		$rows[] = lis_mig_ss_row( 'Product status', $status, 'publish (hidden from the shop)', $apply ? 'PUBLISHED' : 'would publish' );
		if ( $apply && $product ) {
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'hidden' );
			$product->save();
		}
	}

	// The /sponsor/ page.
	$page_id = lis_mig_ss_find_page();
	if ( $page_id ) {
		$content = (string) get_post_field( 'post_content', $page_id );
		if ( false === strpos( $content, '[lis_sponsor_offer]' ) ) {
			WP_CLI::error( 'Page #' . $page_id . ' (' . get_permalink( $page_id ) . ') exists but has no [lis_sponsor_offer]. Not touching it; sort it out by hand.' );
		}
		$pstatus = get_post_status( $page_id );
		$saved   = (int) get_option( 'lis_directory_sponsor_page_id' ) === $page_id;
		if ( 'publish' === $pstatus && $saved ) {
			$rows[] = lis_mig_ss_row( 'Sponsor page #' . $page_id, 'published, saved', 'same', 'skip: already' );
		} else {
			$rows[] = lis_mig_ss_row( 'Sponsor page #' . $page_id, $pstatus . ( $saved ? ', saved' : ', not saved' ), 'published, saved', $apply ? 'FIXED' : 'would fix' );
			if ( $apply ) {
				if ( 'publish' !== $pstatus ) {
					wp_update_post( array( 'ID' => $page_id, 'post_status' => 'publish' ) );
				}
				update_option( 'lis_directory_sponsor_page_id', $page_id );
			}
		}
	} else {
		$rows[] = lis_mig_ss_row( 'Sponsor page', '(none)', '"Sponsor a Page" at /sponsor/', $apply ? 'CREATED' : 'would create' );
		if ( $apply ) {
			$new = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => 'Sponsor a Page',
					'post_name'    => 'sponsor',
					'post_content' => '[lis_sponsor_offer]',
				),
				true
			);
			if ( is_wp_error( $new ) ) {
				WP_CLI::error( 'Page: ' . $new->get_error_message() );
			}
			update_option( 'lis_directory_sponsor_page_id', (int) $new );
			$log['page_id'] = (int) $new;
		}
	}

	$rows[] = lis_mig_ss_row( 'Show on the site', lis_mig_ss_slots_label(), lis_mig_ss_slots_label(), 'not changed (use "slots on")' );

	if ( $apply && $log ) {
		update_option( LIS_MIG_SS_LOG, $log, false );
	}
	return $rows;
}

function lis_mig_ss_slots_label() {
	return '1' === (string) get_option( 'lis_directory_sponsor_slots_enabled', '0' ) ? 'on' : 'off (admins only)';
}

function lis_mig_ss_slots( $on, $apply ) {
	$now = lis_mig_ss_slots_label();
	$new = $on ? 'on' : 'off (admins only)';
	if ( $now === $new ) {
		return array( lis_mig_ss_row( 'Show on the site', $now, $new, 'skip: already' ) );
	}
	if ( $on && ! (int) get_option( 'lis_directory_sponsor_page_id' ) ) {
		WP_CLI::error( 'No sponsor page yet: run the setup (apply) first.' );
	}
	if ( $apply ) {
		update_option( 'lis_directory_sponsor_slots_enabled', $on ? '1' : '0' );
	}
	return array( lis_mig_ss_row( 'Show on the site', $now, $new, $apply ? 'SET' : 'would set' ) );
}

function lis_mig_ss_rollback( $apply ) {
	$log  = get_option( LIS_MIG_SS_LOG, array() );
	$rows = array();
	if ( ! $log ) {
		return array( lis_mig_ss_row( 'Rollback', '', '', 'nothing to do: this script created nothing here' ) );
	}
	if ( ! empty( $log['product_id'] ) ) {
		$pid  = (int) $log['product_id'];
		$subs = function_exists( 'lis_directory_get_active_sponsors' )
			? count( lis_directory_get_active_sponsors( 'events' ) ) + count( lis_directory_get_active_sponsors( 'jobs' ) )
			: 0;
		if ( $subs ) {
			WP_CLI::error( $subs . ' active sponsor(s) exist. Cancel them first; rolling back would orphan paying customers.' );
		}
		$rows[] = lis_mig_ss_row( 'Page Sponsor product #' . $pid, (string) get_post_status( $pid ), 'trash (with variations)', $apply ? 'TRASHED' : 'would trash' );
		if ( $apply ) {
			$p = wc_get_product( $pid );
			if ( $p ) {
				foreach ( $p->get_children() as $vid ) {
					wp_trash_post( $vid );
				}
			}
			wp_trash_post( $pid );
			delete_option( 'lis_directory_sponsor_product_id' );
		}
	}
	if ( ! empty( $log['page_id'] ) ) {
		$page_id = (int) $log['page_id'];
		$rows[]  = lis_mig_ss_row( 'Sponsor page #' . $page_id, (string) get_post_status( $page_id ), 'trash', $apply ? 'TRASHED' : 'would trash' );
		if ( $apply ) {
			wp_trash_post( $page_id );
			delete_option( 'lis_directory_sponsor_page_id' );
		}
	}
	$rows[] = lis_mig_ss_row( 'Show on the site', lis_mig_ss_slots_label(), 'off (admins only)', $apply ? 'SET' : 'would set' );
	if ( $apply ) {
		update_option( 'lis_directory_sponsor_slots_enabled', '0' );
		delete_option( LIS_MIG_SS_LOG );
	}
	return $rows;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	$lis_args  = isset( $args ) ? (array) $args : array();
	$lis_apply = in_array( 'apply', $lis_args, true );
	$lis_why   = lis_mig_ss_ready();
	if ( $lis_why ) {
		WP_CLI::error( $lis_why );
	}
	if ( in_array( 'rollback', $lis_args, true ) ) {
		$lis_rows = lis_mig_ss_rollback( $lis_apply );
	} elseif ( in_array( 'slots', $lis_args, true ) ) {
		if ( in_array( 'on', $lis_args, true ) ) {
			$lis_rows = lis_mig_ss_slots( true, $lis_apply );
		} elseif ( in_array( 'off', $lis_args, true ) ) {
			$lis_rows = lis_mig_ss_slots( false, $lis_apply );
		} else {
			WP_CLI::error( 'Say "slots on" or "slots off".' );
		}
	} else {
		$lis_rows = lis_mig_ss_setup( $lis_apply );
	}
	WP_CLI\Utils\format_items( 'table', $lis_rows, array( 'what', 'now', 'new', 'action' ) );
	WP_CLI::log( $lis_apply ? 'Applied.' : 'Dry run: nothing changed. Run again with "apply" to make the change.' );
}
