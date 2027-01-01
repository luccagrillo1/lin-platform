<?php
/**
 * 0.83.0: owners can hide, show or delete their own listing.
 *
 * Hide  = post_status private + _lis_owner_hidden. Private keeps it out of the
 *         directory, search, sitemaps and its public URL (404 signed out), and
 *         nothing republishes it: renewals only publish draft/pending listings,
 *         and the expiry sweep only looks at published ones. Badge, photos,
 *         plan and every other meta are untouched.
 * Show  = back to publish. Only a listing its owner hid can be shown this way.
 * Delete = Trash (never a permanent delete), with _lis_owner_deleted so an
 *         admin's Restore puts it back the way it was. Photos stay in Media.
 *
 * Neither ever touches a subscription: a paid listing shows a one-line note
 * pointing at My Account → Subscriptions instead. Only the post author sees
 * the buttons; staff controls (wp-admin, Verified queue) are unchanged.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_lis_directory_owner_visibility', 'lis_directory_handle_owner_visibility' );
add_action( 'transition_post_status', 'lis_directory_owner_hidden_cleanup', 10, 3 );
add_filter( 'wp_untrash_post_status', 'lis_directory_owner_untrash_status', 10, 3 );
add_filter( 'display_post_states', 'lis_directory_owner_post_states', 10, 2 );
add_filter( 'private_title_format', 'lis_directory_owner_hidden_title_format', 10, 2 );

/** Hidden by its owner (private + flag). Staff-private "no listing" cards are not. */
function lis_directory_listing_owner_hidden( $listing_id ) {
	return 'private' === get_post_status( $listing_id ) && get_post_meta( $listing_id, '_lis_owner_hidden', true );
}

/** Any live subscription paying for this listing (active, on hold, or cancelled but not yet ended). */
function lis_directory_listing_has_live_plan( $listing_id ) {
	if ( ! function_exists( 'lis_directory_get_listing_subscriptions' ) ) {
		return false;
	}
	foreach ( lis_directory_get_listing_subscriptions( $listing_id ) as $sub ) {
		if ( $sub->has_status( array( 'active', 'on-hold', 'pending-cancel', 'pending' ) ) ) {
			return true;
		}
	}
	return false;
}

function lis_directory_owner_cancel_plan_url() {
	return function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'subscriptions' ) : home_url( '/account/' );
}

/** The listing's owner, signed in, and the listing is one they can act on. */
function lis_directory_owner_can_manage( $listing ) {
	return $listing && 'lis_listing' === $listing->post_type && is_user_logged_in()
		&& (int) $listing->post_author === get_current_user_id()
		&& in_array( $listing->post_status, array( 'publish', 'private', 'draft', 'pending' ), true )
		&& ( 'private' !== $listing->post_status || lis_directory_listing_owner_hidden( $listing->ID ) );
}

/**
 * Hide/Show + Delete controls for one listing. $context 'row' (My Listings)
 * or 'panel' (under the Edit Listing form).
 */
function lis_directory_render_owner_visibility_controls( $listing, $redirect_to, $context = 'row' ) {
	if ( ! lis_directory_owner_can_manage( $listing ) ) {
		return '';
	}
	$id     = (int) $listing->ID;
	$hidden = lis_directory_listing_owner_hidden( $id );
	$paid   = lis_directory_listing_has_live_plan( $id );
	$field  = function ( $do ) use ( $id, $redirect_to ) {
		return '<input type="hidden" name="action" value="lis_directory_owner_visibility">'
			. '<input type="hidden" name="listing_id" value="' . $id . '">'
			. '<input type="hidden" name="do" value="' . esc_attr( $do ) . '">'
			. '<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '">'
			. wp_nonce_field( 'lis_owner_vis_' . $id, 'lis_owner_vis_nonce', true, false );
	};
	$post_url = esc_url( admin_url( 'admin-post.php' ) );

	ob_start();
	?>
	<div class="lis-owner-vis lis-owner-vis--<?php echo esc_attr( $context ); ?>">
		<?php if ( 'panel' === $context ) : ?>
			<h3 class="lis-owner-vis-title">Hide or delete this listing</h3>
			<p class="lis-owner-vis-lead"><?php echo $hidden ? 'This listing is hidden. Nobody can see it until you show it again.' : 'Hiding takes it off the directory and search until you show it again. Your badge, photos and plan are kept.'; ?></p>
		<?php endif; ?>
		<div class="lis-owner-vis-buttons">
			<?php if ( $hidden ) : ?>
				<form method="post" action="<?php echo $post_url; // phpcs:ignore ?>" class="lis-listing-dashboard-inline-form"><?php echo $field( 'show' ); // phpcs:ignore ?><button type="submit" class="lis-listing-dashboard-link-button lis-owner-vis-show">Show listing</button></form>
			<?php elseif ( 'publish' === $listing->post_status ) : ?>
				<form method="post" action="<?php echo $post_url; // phpcs:ignore ?>" class="lis-listing-dashboard-inline-form"><?php echo $field( 'hide' ); // phpcs:ignore ?><button type="submit" class="lis-listing-dashboard-link-button lis-owner-vis-hide">Hide listing</button></form>
			<?php endif; ?>
			<details class="lis-owner-vis-delete">
				<summary class="lis-listing-dashboard-link-button">Delete listing</summary>
				<form method="post" action="<?php echo $post_url; // phpcs:ignore ?>" class="lis-owner-vis-confirm">
					<?php echo $field( 'delete' ); // phpcs:ignore ?>
					<label for="lis-owner-del-<?php echo $id; // phpcs:ignore ?>">This removes your listing from Living in Sandpoint. Type DELETE to confirm.</label>
					<span class="lis-owner-vis-confirm-row">
						<input id="lis-owner-del-<?php echo $id; // phpcs:ignore ?>" type="text" name="confirm" required pattern="DELETE" autocomplete="off" autocapitalize="characters" spellcheck="false" inputmode="text">
						<button type="submit" class="lis-owner-vis-delete-btn">Delete listing</button>
					</span>
				</form>
			</details>
		</div>
		<?php if ( $paid ) : ?>
			<p class="lis-owner-vis-plan">Hiding or deleting doesn’t cancel your plan. <a href="<?php echo esc_url( lis_directory_owner_cancel_plan_url() ); ?>">Cancel it in My Account</a>.</p>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/** One-line result after a hide/show/delete, read from ?lis_owner=. */
function lis_directory_owner_visibility_notice() {
	$done = isset( $_GET['lis_owner'] ) ? sanitize_key( wp_unslash( $_GET['lis_owner'] ) ) : ''; // phpcs:ignore
	$msgs = array(
		'hidden'  => 'Your listing is hidden. Use Show listing to bring it back.',
		'shown'   => 'Your listing is showing again.',
		'deleted' => 'Your listing was deleted.',
		'expired' => 'Your listing’s term ended while it was hidden, so it’s now Expired. Renew it below to show it again.',
		'confirm' => 'Type DELETE to confirm, then press Delete listing.',
	);
	if ( ! isset( $msgs[ $done ] ) ) {
		return '';
	}
	return '<p class="lis-owner-vis-notice lis-owner-vis-notice--' . esc_attr( $done ) . '" role="status">' . esc_html( $msgs[ $done ] ) . '</p>';
}

function lis_directory_handle_owner_visibility() {
	if ( ! is_user_logged_in() ) {
		wp_die( 'You must be logged in to do that.' );
	}
	$id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
	if ( ! isset( $_POST['lis_owner_vis_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lis_owner_vis_nonce'] ) ), 'lis_owner_vis_' . $id ) ) {
		wp_die( 'Security check failed. Please go back and try again.' );
	}
	$listing = get_post( $id );
	if ( ! lis_directory_owner_can_manage( $listing ) ) {
		wp_die( 'You can only do that for your own listings.' );
	}
	$do       = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
	$redirect = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
	$redirect = wp_validate_redirect( $redirect, home_url( '/account/listings/' ) );
	$redirect = remove_query_arg( array( 'lis_owner', 'lis_listing_updated', 'lis_listing_error' ), $redirect );
	$result   = '';

	if ( 'hide' === $do && 'publish' === $listing->post_status ) {
		// Flag first: the status change below fires the cleanup hook.
		update_post_meta( $id, '_lis_owner_hidden', 1 );
		update_post_meta( $id, '_lis_owner_hidden_at', current_time( 'mysql' ) );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'private' ) );
		$result = 'hidden';
	} elseif ( 'show' === $do && lis_directory_listing_owner_hidden( $id ) ) {
		// A term that ran out while hidden ends the way the daily sweep ends it,
		// so Show can't restart a fresh window (real estate restamps on publish).
		$expiry = function_exists( 'lis_directory_get_listing_expiry' ) ? (string) lis_directory_get_listing_expiry( $id ) : '';
		if ( '' !== $expiry && ! get_post_meta( $id, '_lis_listing_never_expire', true ) && strtotime( $expiry ) < current_time( 'timestamp' ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
			update_post_meta( $id, '_lis_listing_expired', 1 );
			do_action( 'lis_directory_listing_expired', $id );
			$result = 'expired';
		} else {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			$result = 'shown';
		}
	} elseif ( 'delete' === $do ) {
		$confirm = isset( $_POST['confirm'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['confirm'] ) ) ) : '';
		if ( 'DELETE' !== $confirm ) {
			wp_safe_redirect( add_query_arg( 'lis_owner', 'confirm', $redirect ) );
			exit;
		}
		$paid = lis_directory_listing_has_live_plan( $id );
		update_post_meta( $id, '_lis_owner_deleted', current_time( 'mysql' ) );
		wp_trash_post( $id ); // Trash, never a hard delete. Attachments are left alone.
		lis_directory_owner_delete_alert( $listing, $paid );
		$result = 'deleted';
		// The Edit page can't show a trashed listing: land on My Listings.
		if ( false !== strpos( $redirect, 'listing_id=' ) ) {
			$redirect = home_url( '/account/listings/' );
		}
	}
	if ( function_exists( 'lis_directory_clear_listing_caches' ) ) {
		lis_directory_clear_listing_caches( $id );
	}
	wp_safe_redirect( $result ? add_query_arg( 'lis_owner', $result, $redirect ) : $redirect );
	exit;
}

/** Admin alert on an owner delete only (not hide/show), to the Verified alert address. */
function lis_directory_owner_delete_alert( $listing, $paid ) {
	$to = (string) get_option( 'lis_directory_vf_notify', '' );
	if ( ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}
	$owner = get_userdata( (int) $listing->post_author );
	$who   = $owner ? ( $owner->display_name . ' (' . $owner->user_email . ')' ) : 'user #' . (int) $listing->post_author;
	$plan  = $paid ? 'Yes, a paid plan is still active. Deleting did not cancel it.' : 'No paid plan.';
	$body  = "The owner deleted this listing. It's in Trash, so you can restore it.\n\n"
		. 'Listing: ' . $listing->post_title . ' (#' . (int) $listing->ID . ")\n"
		. 'Owner: ' . $who . "\n"
		. 'Paid plan: ' . $plan . "\n\n"
		. 'Trash: ' . admin_url( 'edit.php?post_status=trash&post_type=lis_listing' ) . "\n";
	return wp_mail( $to, 'Listing deleted by owner: ' . $listing->post_title, $body );
}

/** The hidden flag only means something while the listing is private. */
function lis_directory_owner_hidden_cleanup( $new, $old, $post ) {
	if ( 'lis_listing' !== $post->post_type || $new === $old ) {
		return;
	}
	if ( 'private' === $old && in_array( $new, array( 'publish', 'draft', 'pending' ), true ) ) {
		delete_post_meta( $post->ID, '_lis_owner_hidden' );
		delete_post_meta( $post->ID, '_lis_owner_hidden_at' );
	}
	if ( 'trash' === $old ) {
		delete_post_meta( $post->ID, '_lis_owner_deleted' );
	}
}

/** Restore from Trash puts an owner-deleted listing back as it was (live, or hidden). */
function lis_directory_owner_untrash_status( $status, $post_id, $previous ) {
	if ( 'lis_listing' === get_post_type( $post_id ) && get_post_meta( $post_id, '_lis_owner_deleted', true ) && in_array( $previous, array( 'publish', 'private', 'draft', 'pending' ), true ) ) {
		return $previous;
	}
	return $status;
}

/** wp-admin Listings: "Hidden by owner" instead of "Private". */
function lis_directory_owner_post_states( $states, $post ) {
	if ( 'lis_listing' === $post->post_type && lis_directory_listing_owner_hidden( $post->ID ) ) {
		unset( $states['private'] );
		$states['lis_owner_hidden'] = 'Hidden by owner';
	}
	return $states;
}

/** No "Private: " prefix on an owner-hidden listing's title (My Listings, emails, admin). */
function lis_directory_owner_hidden_title_format( $format, $post ) {
	return ( $post && 'lis_listing' === $post->post_type ) ? '%s' : $format;
}
