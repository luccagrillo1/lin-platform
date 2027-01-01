<?php
/**
 * Frontend event submission handler.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parse and validate the shared field set that both a new submission (this
 * file) and an edit of an existing one (includes/account.php, v1.2.0) post.
 * Returns [ $fields, $errors ] — $fields is always fully populated even when
 * $errors isn't empty, so a caller can re-render a form with what was typed.
 * $old_title: the event's current title on an edit, so an old title over the
 * limit can be kept as it is (1.28.3).
 */
function lis_events_parse_submission_fields( $old_title = null ) {
	$dur_hours = isset( $_POST['lis_duration_hours'] ) ? max( 0, (int) $_POST['lis_duration_hours'] ) : 0;
	$dur_mins  = isset( $_POST['lis_duration_minutes'] ) ? max( 0, min( 59, (int) $_POST['lis_duration_minutes'] ) ) : 0;

	$fields = [
		'title'             => sanitize_text_field( wp_unslash( $_POST['lis_title'] ?? '' ) ),
		'description'       => wp_kses_post( wp_unslash( $_POST['lis_description'] ?? '' ) ),
		'start_date'        => sanitize_text_field( wp_unslash( $_POST['lis_start_date'] ?? '' ) ),
		'start_time'        => sanitize_text_field( wp_unslash( $_POST['lis_start_time'] ?? '' ) ),
		'end_date'          => sanitize_text_field( wp_unslash( $_POST['lis_end_date'] ?? '' ) ),
		'end_time'          => sanitize_text_field( wp_unslash( $_POST['lis_end_time'] ?? '' ) ),
		'all_day'           => ! empty( $_POST['lis_all_day'] ) ? '1' : '0',
		'time_tbd'          => ! empty( $_POST['lis_time_tbd'] ) ? '1' : '0',
		'use_end'           => ! empty( $_POST['lis_use_end_time'] ) ? '1' : '0',
		'duration'          => $dur_hours * 60 + $dur_mins,
		'location_name'     => sanitize_text_field( wp_unslash( $_POST['lis_location_name'] ?? '' ) ),
		'location_address'  => sanitize_textarea_field( wp_unslash( $_POST['lis_location_address'] ?? '' ) ),
		'organizer_name'    => sanitize_text_field( wp_unslash( $_POST['lis_organizer_name'] ?? '' ) ),
		'organizer_email'   => sanitize_email( wp_unslash( $_POST['lis_organizer_email'] ?? '' ) ),
		'organizer_phone'   => sanitize_text_field( wp_unslash( $_POST['lis_organizer_phone'] ?? '' ) ),
		'event_url'         => esc_url_raw( wp_unslash( $_POST['lis_event_url'] ?? '' ) ),
		'submitter_name'    => sanitize_text_field( wp_unslash( $_POST['lis_submitter_name'] ?? '' ) ),
		'submitter_email'   => sanitize_email( wp_unslash( $_POST['lis_submitter_email'] ?? '' ) ),
		'ticket_url'        => esc_url_raw( wp_unslash( $_POST['lis_ticket_url'] ?? '' ) ),
		'price'             => lis_events_sanitize_price( wp_unslash( $_POST['lis_price'] ?? '' ) ),
		'attributes'        => lis_events_sanitize_attributes( isset( $_POST['lis_attributes'] ) ? (array) wp_unslash( $_POST['lis_attributes'] ) : [] ),
	];

	// Category: prefer child if selected, fall back to parent. "Other" (value 0) = no category.
	$parent_cat        = isset( $_POST['lis_parent_category'] ) ? (int) $_POST['lis_parent_category'] : 0;
	$child_cat         = isset( $_POST['lis_child_category'] ) ? (int) $_POST['lis_child_category'] : 0;
	$fields['category'] = $child_cat > 0 ? $child_cat : $parent_cat;

	// A proposed category is a suggestion, not a term. Nothing is created in the
	// taxonomy here — it's stored on the event for an admin to approve or reject,
	// so a public form can never add terms to the site's own vocabulary.
	$proposed_cat = sanitize_text_field( wp_unslash( $_POST['lis_proposed_category'] ?? '' ) );
	$fields['proposed_category'] = trim( mb_substr( $proposed_cat, 0, 60 ) );

	// Submitter name/email are required: a submission that can't be followed up on
	// is hard to review, and the confirmation/approval emails have nowhere to go.
	$errors = [];
	if ( ! $fields['title'] )           $errors[] = 'Event title is required.';
	if ( lis_events_title_too_long( $fields['title'], $old_title ) ) {
		$errors[] = sprintf( 'Event title can be up to %d characters. Please shorten it.', LIS_EVENTS_TITLE_MAX );
	}
	if ( ! $fields['start_date'] )      $errors[] = 'Start date is required.';
	if ( ! $fields['submitter_name'] )  $errors[] = 'Your name is required.';
	if ( ! $fields['submitter_email'] ) $errors[] = 'A valid email is required.';
	// Required publish fields (v1.12.0, idea 25): a venue, and a start time
	// unless the event is all day or its time isn't announced yet.
	if ( '' === trim( $fields['location_name'] ) ) $errors[] = 'Venue name is required (a business, park, or "Online").';
	if ( ! $fields['start_time'] && '1' !== $fields['all_day'] && '1' !== $fields['time_tbd'] ) {
		$errors[] = 'Add a start time, or tick "All day" or "Time not announced yet".';
	}
	// Time TBD is stored the way the calendar already reads it: 00:00–23:59, not All day.
	if ( '1' === $fields['time_tbd'] && '1' !== $fields['all_day'] ) {
		$fields['start_time'] = '00:00';
		$fields['end_time']   = '23:59';
		$fields['end_date']   = $fields['start_date'];
		$fields['use_end']    = '1';
	}
	if ( $fields['start_date'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $fields['start_date'] ) ) {
		$errors[] = 'Start date must be a valid date.';
	}

	return [ $fields, $errors ];
}

/**
 * Event titles are capped at LIS_EVENTS_TITLE_MAX characters (break-ui D2,
 * 1.28.3), counted as the reader sees them (an entity is one character). An
 * edit that keeps an older, longer title unchanged is allowed.
 */
if ( ! defined( 'LIS_EVENTS_TITLE_MAX' ) ) {
	define( 'LIS_EVENTS_TITLE_MAX', 120 );
}
function lis_events_title_too_long( $title, $old_title = null ) {
	$plain = html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' );
	if ( null !== $old_title && $plain === html_entity_decode( (string) $old_title, ENT_QUOTES, 'UTF-8' ) ) {
		return false;
	}
	return mb_strlen( $plain ) > LIS_EVENTS_TITLE_MAX;
}

/**
 * Write a parsed field set onto an existing post. Shared by create and edit
 * so the two paths can never drift on which meta keys get written.
 */
function lis_events_apply_submission_fields( $post_id, $fields ) {
	update_post_meta( $post_id, '_lis_start_date', $fields['start_date'] );
	update_post_meta( $post_id, '_lis_start_time', $fields['start_time'] );
	update_post_meta( $post_id, '_lis_end_date', $fields['end_date'] ?: $fields['start_date'] );
	update_post_meta( $post_id, '_lis_end_time', $fields['end_time'] );
	update_post_meta( $post_id, '_lis_all_day', $fields['all_day'] );
	update_post_meta( $post_id, '_lis_use_end_time_mode', $fields['use_end'] );
	if ( $fields['duration'] > 0 ) {
		update_post_meta( $post_id, '_lis_duration_minutes', $fields['duration'] );
	}
	update_post_meta( $post_id, '_lis_location_name', $fields['location_name'] );
	update_post_meta( $post_id, '_lis_location_address', $fields['location_address'] );
	update_post_meta( $post_id, '_lis_organizer_name', $fields['organizer_name'] );
	update_post_meta( $post_id, '_lis_organizer_email', $fields['organizer_email'] );
	update_post_meta( $post_id, '_lis_organizer_phone', $fields['organizer_phone'] );
	update_post_meta( $post_id, '_lis_event_url', $fields['event_url'] );
	update_post_meta( $post_id, '_lis_ticket_url', $fields['ticket_url'] );
	update_post_meta( $post_id, '_lis_price', $fields['price'] );
	update_post_meta( $post_id, '_lis_attributes', $fields['attributes'] );
	update_post_meta( $post_id, '_lis_submitter_name', $fields['submitter_name'] );
	update_post_meta( $post_id, '_lis_submitter_email', $fields['submitter_email'] );

	// Explicitly clear to "Other" rather than leaving a stale term when an edit
	// changes the category back to none — wp_set_post_terms( [] ) does that.
	wp_set_post_terms( $post_id, $fields['category'] ? [ $fields['category'] ] : [], 'lis_event_category' );

	if ( $fields['proposed_category'] ) {
		update_post_meta( $post_id, '_lis_proposed_category', $fields['proposed_category'] );
	} else {
		delete_post_meta( $post_id, '_lis_proposed_category' );
	}
}

/**
 * Name and email of a signed-in account, for the submission form's "Your
 * Info" (v1.9.0). First + last name when set, else the display name.
 */
function lis_events_current_user_contact() {
	$user = wp_get_current_user();
	if ( ! $user || ! $user->exists() ) {
		return [ 'name' => '', 'email' => '' ];
	}
	$name = trim( $user->first_name . ' ' . $user->last_name );
	return [
		'name'  => $name !== '' ? $name : $user->display_name,
		'email' => $user->user_email,
	];
}

/**
 * Whether a user's submissions skip the review queue (v1.9.0).
 *
 * True for anyone with edit_others_posts (editors/admins), or for a user
 * flagged as a trusted submitter: user meta `lis_events_trusted_submitter`
 * = '1'. Nothing in the UI sets that flag yet — it's the hook for a future
 * allowlist (set it with update_user_meta() or a user-meta plugin for now).
 * The `lis_events_auto_publish` filter has the final say.
 */
function lis_events_user_can_auto_publish( $user_id ) {
	$user_id = (int) $user_id;
	$allowed = false;
	if ( $user_id ) {
		$allowed = user_can( $user_id, 'edit_others_posts' )
			|| '1' === (string) get_user_meta( $user_id, 'lis_events_trusted_submitter', true );
	}
	return (bool) apply_filters( 'lis_events_auto_publish', $allowed, $user_id );
}

function lis_events_handle_submission() {
	if ( ! isset( $_POST['lis_events_nonce'] ) || ! wp_verify_nonce( $_POST['lis_events_nonce'], 'lis_events_submit' ) ) {
		wp_die( 'Security check failed. Please go back and try again.', 'Error', [ 'response' => 403 ] );
	}

	$referer = wp_get_referer() ?: home_url();

	if ( ! empty( $_POST['lis_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'lis_submitted', '1', $referer ) );
		exit;
	}

	if ( is_user_logged_in() && function_exists( 'lis_account_email_confirmed' ) && ! lis_account_email_confirmed() ) {
		wp_safe_redirect( add_query_arg( [ 'lis_errors' => urlencode( 'Please confirm your email address before submitting an event.' ) ], $referer ) );
		exit;
	}

	// Signed-in submitters don't see Your Name / Your Email (v1.9.0); their
	// account details are used, so fill them in before validation.
	if ( is_user_logged_in() ) {
		$contact = lis_events_current_user_contact();
		$_POST['lis_submitter_name']  = $contact['name'];
		$_POST['lis_submitter_email'] = $contact['email'];
	}

	[ $fields, $errors ] = lis_events_parse_submission_fields();

	if ( $errors ) {
		$url = add_query_arg( [ 'lis_errors' => urlencode( implode( ' | ', $errors ) ) ], $referer );
		wp_safe_redirect( $url );
		exit;
	}

	// Logged-in submitters get post_author set automatically so their event shows
	// up in "My Events" (v1.1.0). Anonymous submissions stay author 0.
	//
	// Publishing straight to the calendar is reserved for editors and admins
	// (edit_others_posts) and for accounts explicitly marked as trusted
	// submitters (v1.9.0). Everyone else — including any newly registered
	// account — goes to the pending review queue, matching the form's
	// "We review every submission" promise. Before 1.9.0 any logged-in
	// account published instantly.
	$auto_publish = lis_events_user_can_auto_publish( get_current_user_id() );

	$post_id = wp_insert_post( [
		'post_type'    => 'lis_event',
		'post_status'  => $auto_publish ? 'publish' : 'pending',
		'post_title'   => $fields['title'],
		'post_content' => $fields['description'],
		'post_author'  => is_user_logged_in() ? get_current_user_id() : 0,
	], true );

	if ( is_wp_error( $post_id ) ) {
		wp_die( 'Could not save event.', 'Error' );
	}

	lis_events_apply_submission_fields( $post_id, $fields );

	// Required publish fields (v1.12.0): an auto-published event that's still
	// missing one (in practice the category) waits in Pending instead.
	if ( $auto_publish && function_exists( 'lis_events_publish_problems' ) ) {
		lis_events_calculate_timestamps( $post_id, get_post( $post_id ) );
		if ( lis_events_publish_problems( $post_id ) ) {
			wp_update_post( [ 'ID' => $post_id, 'post_status' => 'pending' ] );
			$auto_publish = false;
		}
	}

	if ( ! empty( $_FILES['lis_featured_image']['name'] ) ) {
		lis_events_handle_image_upload( $post_id );
	}

	do_action( 'save_post', $post_id, get_post( $post_id ), false );

	if ( $auto_publish ) {
		// The publish transition fired inside wp_insert_post(), before the
		// submitter email meta existed, so the normal approval email had nothing
		// to send to. Mark it sent and send the published-variant emails here.
		update_post_meta( $post_id, '_lis_approval_email_sent', '1' );
	}

	lis_events_notify_admin( $post_id, $fields['submitter_name'], $fields['submitter_email'], $auto_publish );
	lis_events_notify_submitter( $post_id, $fields['submitter_name'], $fields['submitter_email'], $auto_publish );
	wp_safe_redirect( add_query_arg( $auto_publish ? 'lis_published' : 'lis_submitted', '1', $referer ) );
	exit;
}
add_action( 'admin_post_lis_event_submit', 'lis_events_handle_submission' );
add_action( 'admin_post_nopriv_lis_event_submit', 'lis_events_handle_submission' );

function lis_events_handle_image_upload( $post_id ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$allowed_types = [ 'image/jpeg', 'image/png', 'image/webp' ];
	$max_bytes     = 5 * 1024 * 1024;
	$file = $_FILES['lis_featured_image'];

	if ( $file['error'] !== UPLOAD_ERR_OK ) return;
	if ( ! in_array( $file['type'], $allowed_types, true ) ) return;
	if ( $file['size'] > $max_bytes ) return;

	$attachment_id = media_handle_upload( 'lis_featured_image', $post_id );
	if ( ! is_wp_error( $attachment_id ) ) {
		set_post_thumbnail( $post_id, $attachment_id );
	}
}

function lis_events_notify_admin( $post_id, $submitter_name, $submitter_email, $published = false ) {
	$admin_email = get_option( 'admin_email' );
	$title       = lis_events_decode_entities( get_the_title( $post_id ) );
	$edit_url    = admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	$site_name   = get_bloginfo( 'name' );

	// Submitter details are optional, so build that line from whatever was given
	// rather than emitting "Submitter:  <>" for an anonymous submission.
	if ( $submitter_name && $submitter_email ) {
		$submitter_line = "$submitter_name <$submitter_email>";
	} elseif ( $submitter_email ) {
		$submitter_line = $submitter_email;
	} elseif ( $submitter_name ) {
		$submitter_line = "$submitter_name (no email given)";
	} else {
		$submitter_line = 'Anonymous — no contact details given';
	}

	$subject = '[' . $site_name . ( $published ? '] New event published: ' : '] New event submitted: ' ) . $title;
	$message  = $published
		? "A trusted submitter added an event and it was published automatically.\n\n"
		: "A new event has been submitted for review.\n\n";
	$message .= "Title:     $title\n";
	$message .= "Submitter: $submitter_line\n";

	$proposed = get_post_meta( $post_id, '_lis_proposed_category', true );
	if ( $proposed ) {
		$message .= "\nThis submitter proposed a NEW category: \"$proposed\"\n";
		$message .= "Approve or reject it in the \"Proposed Category\" box on the edit screen.\n";
	}

	$message .= $published ? "\nReview or edit:\n$edit_url\n" : "\nReview and approve:\n$edit_url\n";

	wp_mail( $admin_email, $subject, $message );
}

/**
 * Confirmation to the submitter, sent on submission (v0.9.0).
 *
 * Before this, a submitter got no acknowledgement at all — the form redirected
 * and that was the end of it, with no way to tell a successful submission from
 * one that silently failed.
 */
function lis_events_notify_submitter( $post_id, $submitter_name, $submitter_email, $published = false ) {
	if ( ! is_email( $submitter_email ) ) {
		return;
	}

	$title     = lis_events_decode_entities( get_the_title( $post_id ) );
	$site_name = get_bloginfo( 'name' );
	$greeting  = $submitter_name ? 'Hi ' . $submitter_name . ',' : 'Hi,';

	if ( $published ) {
		$subject  = '[' . $site_name . '] Your event is live: ' . $title;
		$message  = "$greeting\n\n";
		$message .= "Thanks for submitting an event to $site_name — it's live on the calendar now.\n\n";
		$message .= "Event: $title\n";
		$message .= 'View it here: ' . get_permalink( $post_id ) . "\n\n";
		$message .= "You can edit or withdraw it any time from My Events.\n\n";
		$message .= "— $site_name\n";
		wp_mail( $submitter_email, $subject, $message );
		return;
	}

	$subject  = '[' . $site_name . '] We received your event: ' . $title;
	$message  = "$greeting\n\n";
	$message .= "Thanks for submitting an event to $site_name. We've received it and it's now waiting for review.\n\n";
	$message .= "Event: $title\n\n";
	$message .= "Someone will look it over shortly. You'll get another email once it's approved and live on the calendar.\n\n";
	if ( function_exists( 'lis_events_status_url' ) ) {
		$message .= 'Check its status any time: ' . lis_events_status_url( $post_id ) . "\n\n";
	}
	$message .= "If anything needs correcting, just reply to this email.\n\n";
	$message .= "— $site_name\n";

	wp_mail( $submitter_email, $subject, $message );
}

/**
 * Approval notice to the submitter, sent when the event goes live (v0.9.0).
 *
 * Fires on transition_post_status so it covers both approval routes: an
 * individual Publish from the editor, and the v0.9.0 bulk "Publish (approve)"
 * action (which calls wp_update_post per post, firing this same hook).
 *
 * Guarded by _lis_approval_email_sent so an admin re-saving or unpublishing and
 * republishing an event doesn't re-notify the submitter.
 */
function lis_events_notify_submitter_on_publish( $new_status, $old_status, $post ) {
	if ( ! $post || $post->post_type !== 'lis_event' ) {
		return;
	}
	if ( $new_status !== 'publish' || $old_status === 'publish' ) {
		return;
	}
	if ( get_post_meta( $post->ID, '_lis_approval_email_sent', true ) ) {
		return;
	}
	// Incomplete events are sent back to Pending (publish-checks.php); wait for
	// the real publish before telling the submitter it's live.
	if ( function_exists( 'lis_events_publish_problems' ) && lis_events_publish_problems( $post->ID ) ) {
		return;
	}

	$submitter_email = get_post_meta( $post->ID, '_lis_submitter_email', true );
	if ( ! is_email( $submitter_email ) ) {
		return;
	}

	$submitter_name = get_post_meta( $post->ID, '_lis_submitter_name', true );
	$title          = lis_events_decode_entities( get_the_title( $post->ID ) );
	$site_name      = get_bloginfo( 'name' );
	$permalink      = get_permalink( $post->ID );
	$greeting       = $submitter_name ? 'Hi ' . $submitter_name . ',' : 'Hi,';

	$subject  = '[' . $site_name . '] Your event is live: ' . $title;
	$message  = "$greeting\n\n";
	$message .= "Good news — your event has been approved and is now on the $site_name calendar.\n\n";
	$message .= "Event: $title\n";
	$message .= "View it here: $permalink\n\n";
	$message .= "Thanks for helping keep the community calendar full.\n\n";
	$message .= "— $site_name\n";

	wp_mail( $submitter_email, $subject, $message );

	update_post_meta( $post->ID, '_lis_approval_email_sent', '1' );
}
add_action( 'transition_post_status', 'lis_events_notify_submitter_on_publish', 10, 3 );
