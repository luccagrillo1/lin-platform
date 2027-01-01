<?php
/**
 * "My Events" — self-service management for logged-in submitters (v1.1.0).
 *
 * Two ways in: the [lis_my_events] shortcode (place it anywhere), and — when
 * WooCommerce is active — an automatic "My Events" tab on the WooCommerce My
 * Account page, so there's nothing to go find and paste a shortcode into.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Events "belonging" to a user: authored by them (submissions made while
 * logged in auto-set post_author, see submission.php), or — for anonymous
 * submissions made before that existed, or made without logging in — matched
 * by submitter email against the account's own email. WP_Query ANDs 'author'
 * with meta_query rather than ORing them, so the two sets are fetched
 * separately and merged by ID here instead.
 */
function lis_events_get_user_events( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return [];
	}

	$statuses = [ 'publish', 'pending', 'draft', 'future' ];

	$by_author = get_posts( [
		'post_type'      => 'lis_event',
		'post_status'    => $statuses,
		'posts_per_page' => -1,
		'author'         => $user_id,
	] );

	$by_email = get_posts( [
		'post_type'      => 'lis_event',
		'post_status'    => $statuses,
		'posts_per_page' => -1,
		'meta_key'       => '_lis_submitter_email',
		'meta_value'     => $user->user_email,
	] );

	$merged = [];
	foreach ( array_merge( $by_author, $by_email ) as $p ) {
		$merged[ $p->ID ] = $p;
	}

	uasort( $merged, function ( $a, $b ) {
		return strtotime( $b->post_date ) <=> strtotime( $a->post_date );
	} );

	return array_values( $merged );
}

/**
 * Ownership check for the withdraw action — same author-or-email rule as the
 * listing above, checked again server-side rather than trusting that a post
 * only appearing in that listing is safe to act on.
 */
function lis_events_user_owns_event( $post_id, $user_id ) {
	$post = get_post( $post_id );
	if ( ! $post || $post->post_type !== 'lis_event' ) {
		return false;
	}
	if ( (int) $post->post_author === (int) $user_id ) {
		return true;
	}

	$user      = get_userdata( $user_id );
	$sub_email = get_post_meta( $post_id, '_lis_submitter_email', true );
	return $user && $sub_email && strcasecmp( $sub_email, $user->user_email ) === 0;
}

function lis_events_status_label( $status ) {
	$labels = [
		'publish' => 'Live',
		'pending' => 'Pending',
		'draft'   => 'Draft',
		'future'  => 'Scheduled',
	];
	return $labels[ $status ] ?? ucfirst( $status );
}

/**
 * A recurring/multi-day master isn't safely editable through this plain
 * single-occurrence form (it has no UI for date_list/weekly_pattern data),
 * so those events only offer Withdraw here — correcting one still goes
 * through wp-admin.
 */
function lis_events_is_frontend_editable( $post_id ) {
	$type = get_post_meta( $post_id, '_lis_recurrence_type', true );
	return ! $type || $type === 'none';
}

/**
 * Shared renderer used by both the shortcode and the WooCommerce account tab.
 * Also handles the ?lis_edit={id} state (v1.2.0): a valid, owned, editable
 * event swaps the whole listing for the edit form instead.
 */
function lis_events_render_my_events( $submit_url = '' ) {
	if ( ! is_user_logged_in() ) {
		ob_start();
		?>
		<div class="lis-my-events lis-my-events-guest">
			<p>Please <a href="<?php echo esc_url( wp_login_url( get_permalink() ?: home_url() ) ); ?>">log in</a> to manage your submitted events.</p>
		</div>
		<?php
		return ob_get_clean();
	}

	$user_id = get_current_user_id();

	$edit_id     = isset( $_GET['lis_edit'] ) ? (int) $_GET['lis_edit'] : 0;
	$edit_denied = false;
	if ( $edit_id ) {
		if ( ! lis_events_user_owns_event( $edit_id, $user_id ) || ! lis_events_is_frontend_editable( $edit_id ) ) {
			$edit_id     = 0;
			$edit_denied = true;
		}
	}

	if ( $edit_id ) {
		return lis_events_render_edit_form( $edit_id );
	}

	$events = lis_events_get_user_events( $user_id );

	// The empty state always offers a way to add one (v1.9.0), even when the
	// shortcode wasn't given submit_url; the list-footer button stays opt-in.
	$empty_submit_url = $submit_url ?: lis_events_find_submit_page_url();

	ob_start();
	?>
	<div class="lis-my-events">
		<?php if ( isset( $_GET['lis_withdrawn'] ) ) : ?>
			<p class="lis-my-events-notice">Event withdrawn.</p>
		<?php elseif ( isset( $_GET['lis_edited'] ) ) : ?>
			<p class="lis-my-events-notice">Your changes have been saved.</p>
		<?php elseif ( $edit_denied ) : ?>
			<p class="lis-my-events-notice lis-my-events-notice-error">That event can't be edited here — it's either not yours, or it's a recurring/multi-day event, which needs an admin edit.</p>
		<?php endif; ?>

		<?php if ( ! $events ) : ?>
			<div class="lis-my-events-empty-wrap">
				<p class="lis-my-events-empty">You haven't submitted any events yet.</p>
				<?php if ( $empty_submit_url ) : ?>
					<p class="lis-my-events-empty-actions">
						<a href="<?php echo esc_url( $empty_submit_url ); ?>" class="lis-btn lis-btn-primary">Submit an event</a>
					</p>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<div class="lis-my-events-table-wrap">
				<table class="lis-my-events-table">
					<thead>
						<tr>
							<th>Event</th>
							<th>Date</th>
							<th>Status</th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $events as $event ) :
							$start_unix = (int) get_post_meta( $event->ID, '_lis_start_unix', true );
							$permalink  = get_permalink( $event );
							$editable   = lis_events_is_frontend_editable( $event->ID );
							?>
							<tr>
								<td class="lis-my-events-title">
									<?php if ( $event->post_status === 'publish' ) : ?>
										<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( lis_events_decode_entities( $event->post_title ) ); ?></a>
									<?php else : ?>
										<?php echo esc_html( lis_events_decode_entities( $event->post_title ) ); ?>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( $start_unix ? wp_date( 'M j, Y', $start_unix ) : '—' ); ?></td>
								<td>
									<span class="lis-my-events-status lis-status-<?php echo esc_attr( $event->post_status ); ?>">
										<?php echo esc_html( lis_events_status_label( $event->post_status ) ); ?>
									</span>
								</td>
								<td class="lis-my-events-actions">
									<?php if ( $editable ) : ?>
										<a href="<?php echo esc_url( add_query_arg( 'lis_edit', $event->ID ) ); ?>" class="lis-btn lis-btn-outline lis-btn-small">Edit</a>
									<?php endif; ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Withdraw this event? It will be removed from the calendar.');">
										<input type="hidden" name="action" value="lis_event_withdraw">
										<input type="hidden" name="post_id" value="<?php echo esc_attr( $event->ID ); ?>">
										<?php wp_nonce_field( 'lis_events_withdraw_' . $event->ID, 'lis_events_withdraw_nonce' ); ?>
										<button type="submit" class="lis-btn lis-btn-outline lis-btn-small">Withdraw</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<?php if ( $submit_url && $events ) : ?>
			<p class="lis-my-events-submit-new">
				<a href="<?php echo esc_url( $submit_url ); ?>" class="lis-btn lis-btn-primary">Submit a New Event</a>
			</p>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Renders the pre-filled submission-form.php template for an owned, editable
 * event, in place of the listing. $edit_post is picked up by the included
 * template via PHP's normal include-shares-caller-scope behaviour.
 */
function lis_events_render_edit_form( $post_id ) {
	$edit_post = get_post( $post_id );

	ob_start();
	?>
	<div class="lis-my-events lis-my-events-edit">
		<p class="lis-my-events-edit-back">
			<a href="<?php echo esc_url( remove_query_arg( [ 'lis_edit', 'lis_errors' ] ) ); ?>">&larr; Back to My Events</a>
		</p>
		<?php include LIS_EVENTS_PATH . 'templates/submission-form.php'; ?>
	</div>
	<?php
	return ob_get_clean();
}

function lis_events_my_events_shortcode( $atts ) {
	$atts = shortcode_atts( [
		// Optional: link target for "Submit a New Event". Left blank, the button
		// is omitted rather than guessing which page holds [lis_submit_event].
		'submit_url' => '',
	], $atts, 'lis_my_events' );

	return lis_events_render_my_events( $atts['submit_url'] );
}
add_shortcode( 'lis_my_events', 'lis_events_my_events_shortcode' );

/**
 * Withdraw = move to trash, not permanent delete — an admin can restore it
 * from wp-admin if it was withdrawn by mistake. No nopriv hook is registered,
 * so a logged-out request to this action is simply never dispatched by
 * admin-post.php; the explicit is_user_logged_in() check below is defense in
 * depth on top of that.
 */
function lis_events_handle_withdraw() {
	if ( ! is_user_logged_in() ) {
		wp_die( 'You must be logged in to do that.', 'Error', [ 'response' => 403 ] );
	}

	$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
	$nonce   = $_POST['lis_events_withdraw_nonce'] ?? '';
	if ( ! $post_id || ! wp_verify_nonce( $nonce, 'lis_events_withdraw_' . $post_id ) ) {
		wp_die( 'Security check failed. Please go back and try again.', 'Error', [ 'response' => 403 ] );
	}

	if ( ! lis_events_user_owns_event( $post_id, get_current_user_id() ) ) {
		wp_die( "You don't have permission to manage that event.", 'Error', [ 'response' => 403 ] );
	}

	wp_trash_post( $post_id );

	$referer = wp_get_referer() ?: home_url();
	$referer = remove_query_arg( 'lis_withdrawn', $referer );
	wp_safe_redirect( add_query_arg( 'lis_withdrawn', '1', $referer ) );
	exit;
}
add_action( 'admin_post_lis_event_withdraw', 'lis_events_handle_withdraw' );

/**
 * Frontend edit of an already-submitted event (v1.2.0). Reuses
 * lis_events_parse_submission_fields()/lis_events_apply_submission_fields()
 * from submission.php so a create and an edit can never write different meta
 * for the "same" field set. No nopriv hook, same reasoning as withdraw above.
 *
 * A live (published) event stays live after an edit — silently unpublishing
 * someone's event because they fixed a typo would be a worse surprise than
 * the alternative, so instead the admin gets an email to spot-check it.
 */
function lis_events_handle_edit_submission() {
	if ( ! is_user_logged_in() ) {
		wp_die( 'You must be logged in to do that.', 'Error', [ 'response' => 403 ] );
	}

	$post_id = isset( $_POST['lis_event_id'] ) ? (int) $_POST['lis_event_id'] : 0;
	$nonce   = $_POST['lis_events_nonce'] ?? '';
	if ( ! $post_id || ! wp_verify_nonce( $nonce, 'lis_events_edit_' . $post_id ) ) {
		wp_die( 'Security check failed. Please go back and try again.', 'Error', [ 'response' => 403 ] );
	}

	if ( ! lis_events_user_owns_event( $post_id, get_current_user_id() ) || ! lis_events_is_frontend_editable( $post_id ) ) {
		wp_die( "You don't have permission to edit that event.", 'Error', [ 'response' => 403 ] );
	}

	$referer = wp_get_referer() ?: home_url();

	[ $fields, $errors ] = lis_events_parse_submission_fields( get_post_field( 'post_title', $post_id, 'raw' ) );

	if ( $errors ) {
		$url = add_query_arg( [
			'lis_edit'   => $post_id,
			'lis_errors' => urlencode( implode( ' | ', $errors ) ),
		], $referer );
		wp_safe_redirect( $url );
		exit;
	}

	wp_update_post( [
		'ID'           => $post_id,
		'post_title'   => $fields['title'],
		'post_content' => $fields['description'],
	] );

	lis_events_apply_submission_fields( $post_id, $fields );

	if ( ! empty( $_FILES['lis_featured_image']['name'] ) ) {
		lis_events_handle_image_upload( $post_id );
	}

	do_action( 'save_post', $post_id, get_post( $post_id ), true );

	$post = get_post( $post_id );
	if ( $post && $post->post_status === 'publish' ) {
		lis_events_notify_admin_of_edit( $post_id, $fields['submitter_name'], $fields['submitter_email'] );
	}

	$referer = remove_query_arg( [ 'lis_edit', 'lis_errors' ], $referer );
	wp_safe_redirect( add_query_arg( 'lis_edited', '1', $referer ) );
	exit;
}
add_action( 'admin_post_lis_event_edit', 'lis_events_handle_edit_submission' );

function lis_events_notify_admin_of_edit( $post_id, $submitter_name, $submitter_email ) {
	$admin_email = get_option( 'admin_email' );
	$title       = lis_events_decode_entities( get_the_title( $post_id ) );
	$edit_url    = admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	$site_name   = get_bloginfo( 'name' );

	if ( $submitter_name && $submitter_email ) {
		$submitter_line = "$submitter_name <$submitter_email>";
	} elseif ( $submitter_email ) {
		$submitter_line = $submitter_email;
	} else {
		$submitter_line = $submitter_name ?: 'Unknown';
	}

	$subject  = '[' . $site_name . '] Live event updated by submitter: ' . $title;
	$message  = "A submitter edited their own event, which is already live on the calendar.\n\n";
	$message .= "Title:     $title\n";
	$message .= "Edited by: $submitter_line\n\n";
	$message .= "Review the change:\n$edit_url\n";

	wp_mail( $admin_email, $subject, $message );
}

/**
 * WooCommerce My Account integration. Entirely optional and safe to no-op:
 * if WooCommerce isn't active, none of this fires and [lis_my_events] still
 * works standalone wherever it's placed manually.
 */
function lis_events_wc_add_rewrite_endpoint() {
	add_rewrite_endpoint( 'my-events', EP_ROOT | EP_PAGES );
}
add_action( 'init', 'lis_events_wc_add_rewrite_endpoint' );

function lis_events_wc_account_menu_items( $items ) {
	$new_items = [];
	$inserted  = false;

	foreach ( $items as $key => $label ) {
		// "Orders" is the most natural neighbor when present.
		if ( $key === 'customer-logout' && ! $inserted ) {
			$new_items['my-events'] = 'My Events';
			$inserted = true;
		}
		$new_items[ $key ] = $label;
		if ( $key === 'orders' && ! $inserted ) {
			$new_items['my-events'] = 'My Events';
			$inserted = true;
		}
	}

	if ( ! $inserted ) {
		$new_items['my-events'] = 'My Events';
	}

	return $new_items;
}

function lis_events_wc_account_content() {
	echo lis_events_render_my_events();
}

function lis_events_wc_maybe_hook() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	add_filter( 'woocommerce_account_menu_items', 'lis_events_wc_account_menu_items' );
	add_action( 'woocommerce_account_my-events_endpoint', 'lis_events_wc_account_content' );
}
add_action( 'init', 'lis_events_wc_maybe_hook', 20 );
