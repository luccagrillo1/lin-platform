<?php
/**
 * Grandfathered Standard customers get Featured (decision 2026-12-20,
 * docs/plans/LIN_Standard_to_Featured_Plan.md). Needs LIS Directory 0.87.0+.
 *
 * Grants Featured (flagged `_lis_listing_featured_via_standard`) to every
 * listing that pays for Standard itself through an active subscription.
 * Billing is not touched. Listings on a one-time Standard order, or whose
 * subscription isn't active, are listed and skipped.
 *
 * Run through 2026-12-20-standard-to-featured.sh (dry run by default).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @param bool $apply false = only report.
 * @return array[] One row per Standard listing: id, title, status, sub, action.
 */
function lis_mig_standard_to_featured( $apply ) {
	if ( ! function_exists( 'lis_directory_sync_featured_via_standard' ) ) {
		return array( array( 'id' => 0, 'title' => '', 'status' => '', 'sub' => '', 'action' => 'ERROR: LIS Directory 0.87.0+ is not active' ) );
	}
	$rows = array();
	$ids  = get_posts( array(
		'post_type'      => 'lis_listing',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'meta_query'     => array( array( 'key' => '_lis_listing_standard_active', 'value' => '1' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	foreach ( $ids as $id ) {
		$row = array( 'id' => $id, 'title' => get_the_title( $id ), 'status' => get_post_status( $id ), 'sub' => '', 'action' => '' );
		if ( ! lis_directory_listing_has_own_standard( $id ) ) {
			$row['action'] = 'skip: Standard comes with Featured or Showcase';
		} elseif ( get_post_meta( $id, '_lis_listing_featured', true ) ) {
			$row['action'] = get_post_meta( $id, '_lis_listing_featured_via_standard', true ) ? 'skip: already done' : 'skip: already Featured';
		} else {
			$linked = (int) get_post_meta( $id, '_lis_listing_standard_order_id', true );
			$sub    = ( $linked && function_exists( 'wcs_get_subscription' ) ) ? wcs_get_subscription( $linked ) : false;
			$row['sub'] = $sub ? '#' . $linked . ' ' . $sub->get_status() : ( $linked ? '#' . $linked . ' (not a subscription)' : 'none' );
			if ( ! $sub || ! in_array( $sub->get_status(), array( 'active', 'pending-cancel' ), true ) ) {
				$row['action'] = 'skip: no active Standard subscription';
			} elseif ( $apply ) {
				$row['action'] = 'granted' === lis_directory_sync_featured_via_standard( $id ) ? 'GRANTED' : 'skip: nothing changed';
			} else {
				$row['action'] = 'would grant';
			}
		}
		$rows[] = $row;
	}
	return $rows;
}

/** Undo: take back every Featured this migration (or the 0.87.0 code) gave. */
function lis_mig_standard_to_featured_rollback( $apply ) {
	$rows = array();
	$ids  = get_posts( array(
		'post_type'      => 'lis_listing',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => '_lis_listing_featured_via_standard', 'value' => '1' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	foreach ( $ids as $id ) {
		if ( $apply ) {
			delete_post_meta( $id, '_lis_listing_featured_via_standard' );
			update_post_meta( $id, '_lis_listing_featured', false );
		}
		$rows[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'status' => get_post_status( $id ), 'sub' => '', 'action' => $apply ? 'REVOKED' : 'would revoke' );
	}
	return $rows;
}

if ( defined( 'WP_CLI' ) && WP_CLI && ! defined( 'LIS_MIG_NO_RUN' ) ) {
	$lis_args     = isset( $args ) ? (array) $args : array();
	$lis_apply    = in_array( '--apply', $lis_args, true ) || in_array( 'apply', $lis_args, true );
	$lis_rollback = in_array( 'rollback', $lis_args, true );
	$lis_rows     = $lis_rollback ? lis_mig_standard_to_featured_rollback( $lis_apply ) : lis_mig_standard_to_featured( $lis_apply );
	WP_CLI\Utils\format_items( 'table', $lis_rows, array( 'id', 'title', 'status', 'sub', 'action' ) );
	$lis_counts = array_count_values( wp_list_pluck( $lis_rows, 'action' ) );
	foreach ( $lis_counts as $lis_action => $lis_n ) {
		WP_CLI::log( $lis_n . ' × ' . $lis_action );
	}
	WP_CLI::log( $lis_apply ? 'Applied.' : 'Dry run: nothing changed. Run again with "apply" to make the change.' );
}
