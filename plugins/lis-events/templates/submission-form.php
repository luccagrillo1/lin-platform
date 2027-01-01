<?php
/**
 * Submission form template — v0.6.0
 *
 * UX changes from prior versions:
 *   - Default: start time + duration (hours + minutes). End date/time hidden by default.
 *   - Optional "Set explicit end date/time" checkbox switches to end-time mode.
 *   - Categories: two-step parent → child select. "Other" is the default parent (= no category).
 *
 * Edit mode (v1.2.0): if the includer sets $edit_post (a WP_Post) before
 * including this template, the form pre-fills from that post's meta and
 * posts to the edit handler instead of the create one. Used by
 * includes/account.php's "My Events" edit flow. Only ever passed a
 * non-recurring event — account.php gates that before including this file.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_edit = isset( $edit_post ) && $edit_post instanceof WP_Post;

// Phone steps + Start / Ends time picker (v1.19.0). Footer script, so enqueuing here still prints.
wp_enqueue_script( 'lis-events-submit-steps', LIS_EVENTS_URL . 'assets/js/submit-steps.js', [], LIS_EVENTS_VERSION, true );

$top_terms = get_terms( [
	'taxonomy'   => 'lis_event_category',
	'hide_empty' => false,
	'parent'     => 0,
] );

// Build children map keyed by parent term ID.
$children_map = [];
if ( ! is_wp_error( $top_terms ) ) {
	foreach ( $top_terms as $top ) {
		$kids = get_terms( [
			'taxonomy'   => 'lis_event_category',
			'hide_empty' => false,
			'parent'     => $top->term_id,
		] );
		$children_map[ $top->term_id ] = is_wp_error( $kids ) ? [] : array_map( function ( $t ) {
			// Decoded here because the cascade writes these via textContent, which
			// would otherwise show a literal "&amp;".
			return [ 'id' => $t->term_id, 'name' => lis_events_decode_entities( $t->name ) ];
		}, $kids );
	}
}

// Prefill values. Defaults match the create form's own hardcoded defaults
// (duration 1h/0m, everything else blank) so edit mode with nothing set
// looks the same as the create form always has.
$prefill = [
	'title'             => '',
	'description'       => '',
	'start_date'        => '',
	'start_time'        => '',
	'end_date'          => '',
	'end_time'          => '',
	'all_day'           => false,
	'time_tbd'          => false,
	'use_end_time'      => false,
	'duration_hours'    => 1,
	'duration_minutes'  => 0,
	'location_name'     => '',
	'location_address'  => '',
	'organizer_name'    => '',
	'organizer_email'   => '',
	'organizer_phone'   => '',
	'event_url'         => '',
	'ticket_url'        => '',
	'price'             => '',
	'attributes'        => [],
	'submitter_name'    => '',
	'submitter_email'   => '',
	'parent_category'   => 0,
	'child_category'    => 0,
];

// "Add an event here" link from a directory listing (v1.14.0, idea 35):
// ?venue=<listing id> fills in that business's name and address.
if ( ! $is_edit && ! empty( $_GET['venue'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$venue_post = absint( $_GET['venue'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $venue_post && 'lis_listing' === get_post_type( $venue_post ) && 'publish' === get_post_status( $venue_post ) ) {
		$venue_name                  = lis_events_decode_entities( get_the_title( $venue_post ) );
		$venue_map                   = function_exists( 'lis_events_venue_suggestions' ) ? lis_events_venue_suggestions() : [];
		$prefill['location_name']    = $venue_name;
		$prefill['location_address'] = isset( $venue_map[ $venue_name ] ) ? (string) $venue_map[ $venue_name ] : '';
	}
}

if ( $is_edit ) {
	$eid           = $edit_post->ID;
	$duration_mins = (int) get_post_meta( $eid, '_lis_duration_minutes', true );

	$prefill = array_merge( $prefill, [
		'title'            => lis_events_decode_entities( $edit_post->post_title ),
		'description'      => lis_events_decode_entities( $edit_post->post_content ),
		'start_date'       => get_post_meta( $eid, '_lis_start_date', true ),
		'start_time'       => get_post_meta( $eid, '_lis_start_time', true ),
		'end_date'         => get_post_meta( $eid, '_lis_end_date', true ),
		'end_time'         => get_post_meta( $eid, '_lis_end_time', true ),
		'all_day'          => (bool) get_post_meta( $eid, '_lis_all_day', true ),
		'time_tbd'         => lis_events_is_time_tbd( (int) get_post_meta( $eid, '_lis_start_unix', true ), (int) get_post_meta( $eid, '_lis_end_unix', true ), (bool) get_post_meta( $eid, '_lis_all_day', true ) ),
		'use_end_time'     => (bool) get_post_meta( $eid, '_lis_use_end_time_mode', true ),
		'duration_hours'   => intdiv( $duration_mins, 60 ),
		'duration_minutes' => $duration_mins % 60,
		'location_name'    => lis_events_decode_entities( get_post_meta( $eid, '_lis_location_name', true ) ),
		'location_address' => lis_events_decode_entities( get_post_meta( $eid, '_lis_location_address', true ) ),
		'organizer_name'   => lis_events_decode_entities( get_post_meta( $eid, '_lis_organizer_name', true ) ),
		'organizer_email'  => get_post_meta( $eid, '_lis_organizer_email', true ),
		'organizer_phone'  => get_post_meta( $eid, '_lis_organizer_phone', true ),
		'event_url'        => get_post_meta( $eid, '_lis_event_url', true ),
		'ticket_url'       => get_post_meta( $eid, '_lis_ticket_url', true ),
		'price'            => lis_events_decode_entities( get_post_meta( $eid, '_lis_price', true ) ),
		'attributes'       => lis_events_get_stored_attributes( $eid ),
		'submitter_name'   => get_post_meta( $eid, '_lis_submitter_name', true ),
		'submitter_email'  => get_post_meta( $eid, '_lis_submitter_email', true ),
	] );

	if ( $prefill['duration_hours'] === 0 && $prefill['duration_minutes'] === 0 ) {
		$prefill['duration_hours'] = 1;
	}

	$cur_terms = get_the_terms( $eid, 'lis_event_category' );
	if ( ! is_wp_error( $cur_terms ) && $cur_terms ) {
		$cur_term = $cur_terms[0];
		if ( (int) $cur_term->parent > 0 ) {
			$prefill['parent_category'] = (int) $cur_term->parent;
			$prefill['child_category']  = (int) $cur_term->term_id;
		} else {
			$prefill['parent_category'] = (int) $cur_term->term_id;
		}
	}
}

// Signed in (v1.9.0): Your Name / Your Email come from the account and the
// fields are hidden. Edit mode keeps what was stored on the event, falling
// back to the account if it's blank.
$use_account_contact = is_user_logged_in();
if ( $use_account_contact ) {
	$account_contact = lis_events_current_user_contact();
	if ( ! $is_edit || $prefill['submitter_name'] === '' ) {
		$prefill['submitter_name'] = $account_contact['name'];
	}
	if ( ! $is_edit || $prefill['submitter_email'] === '' ) {
		$prefill['submitter_email'] = $account_contact['email'];
	}
}

$submitted = isset( $_GET['lis_submitted'] );
$published = isset( $_GET['lis_published'] );
$errors    = isset( $_GET['lis_errors'] ) ? sanitize_text_field( wp_unslash( $_GET['lis_errors'] ) ) : '';
?>
<div class="lis-events-submit-form">
	<?php if ( $is_edit ) : ?>
		<h3 class="lis-events-edit-heading">Edit: <?php echo esc_html( lis_events_decode_entities( $edit_post->post_title ) ); ?></h3>
	<?php endif; ?>
	<?php if ( $published ) : ?>
		<div class="lis-notice lis-notice-success">
			<p><strong>Thank you!</strong> Your event is live on the calendar. You can edit or withdraw it any time from My Events.</p>
		</div>
	<?php endif; ?>
	<?php if ( $submitted ) : ?>
		<div class="lis-notice lis-notice-success">
			<p><strong>Thank you!</strong> Your event has been submitted and is under review. We'll email you when it's approved and live on the calendar<?php echo is_user_logged_in() ? '; until then it shows as Pending in My Events' : ''; ?>.</p>
		</div>
	<?php endif; ?>
	<?php if ( $errors ) : ?>
		<div class="lis-notice lis-notice-error">
			<p><strong>Please fix the following:</strong></p>
			<p><?php echo esc_html( $errors ); ?></p>
		</div>
	<?php endif; ?>

	<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data" class="lis-form" data-lis-submit-form>
		<?php if ( $is_edit ) : ?>
			<input type="hidden" name="action" value="lis_event_edit" />
			<input type="hidden" name="lis_event_id" value="<?php echo esc_attr( $edit_post->ID ); ?>" />
			<?php wp_nonce_field( 'lis_events_edit_' . $edit_post->ID, 'lis_events_nonce' ); ?>
		<?php else : ?>
			<input type="hidden" name="action" value="lis_event_submit" />
			<?php wp_nonce_field( 'lis_events_submit', 'lis_events_nonce' ); ?>
		<?php endif; ?>

		<div aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;">
			<label>If you're human, leave this empty:
				<input type="text" name="lis_website" value="" tabindex="-1" autocomplete="off" />
			</label>
		</div>

		<fieldset>
			<legend>Event Details</legend>

			<p>
				<label for="lis_title">Event Title <span class="required">*</span></label>
				<input type="text" name="lis_title" id="lis_title" value="<?php echo esc_attr( $prefill['title'] ); ?>" maxlength="<?php echo (int) LIS_EVENTS_TITLE_MAX; ?>" required />
			</p>

			<p>
				<label for="lis_description">Description</label>
				<textarea name="lis_description" id="lis_description" rows="5"><?php echo esc_textarea( $prefill['description'] ); ?></textarea>
			</p>

			<div class="lis-form-row">
				<div class="lis-form-col">
					<label for="lis_start_date">Start Date <span class="required">*</span></label>
					<input type="date" name="lis_start_date" id="lis_start_date" value="<?php echo esc_attr( $prefill['start_date'] ); ?>" required />
				</div>
				<div class="lis-form-col">
					<label for="lis_start_time">Start Time <span class="required">*</span></label>
					<input type="time" name="lis_start_time" id="lis_start_time" value="<?php echo esc_attr( $prefill['start_time'] ); ?>" />
				</div>
			</div>

			<!-- Duration mode (default) -->
			<div class="lis-form-row" data-lis-duration-row style="<?php echo $prefill['use_end_time'] ? 'display:none' : ''; ?>">
				<div class="lis-form-col">
					<label for="lis_duration_hours">Duration: Hours</label>
					<input type="number" name="lis_duration_hours" id="lis_duration_hours" min="0" max="240" value="<?php echo esc_attr( $prefill['duration_hours'] ); ?>" />
				</div>
				<div class="lis-form-col">
					<label for="lis_duration_minutes">Duration: Minutes</label>
					<input type="number" name="lis_duration_minutes" id="lis_duration_minutes" min="0" max="59" value="<?php echo esc_attr( $prefill['duration_minutes'] ); ?>" />
				</div>
			</div>

			<!-- End-time mode (hidden by default) -->
			<div data-lis-endtime-wrap style="<?php echo $prefill['use_end_time'] ? '' : 'display:none'; ?>">
				<div class="lis-form-row">
					<div class="lis-form-col">
						<label for="lis_end_date">End Date</label>
						<input type="date" name="lis_end_date" id="lis_end_date" value="<?php echo esc_attr( $prefill['end_date'] ); ?>" />
					</div>
					<div class="lis-form-col">
						<label for="lis_end_time">End Time</label>
						<input type="time" name="lis_end_time" id="lis_end_time" value="<?php echo esc_attr( $prefill['end_time'] ); ?>" />
					</div>
				</div>
			</div>

			<p class="lis-form-checkbox">
				<label><input type="checkbox" name="lis_use_end_time" value="1" data-lis-toggle-endtime <?php checked( $prefill['use_end_time'] ); ?> /> Set end date/time explicitly (multi-day events, or events without a fixed duration)</label>
			</p>

			<p class="lis-form-checkbox">
				<label><input type="checkbox" name="lis_all_day" value="1" data-lis-all-day <?php checked( $prefill['all_day'] ); ?> /> This is an all-day event</label>
			</p>

			<p class="lis-form-checkbox">
				<label><input type="checkbox" name="lis_time_tbd" value="1" data-lis-time-tbd <?php checked( $prefill['time_tbd'] ); ?> /> Time not announced yet</label>
			</p>

			<!-- Two-step category picker -->
			<p>
				<label for="lis_parent_category">Category</label>
				<select name="lis_parent_category" id="lis_parent_category" data-lis-parent-cat>
					<option value="0" <?php selected( $prefill['parent_category'], 0 ); ?>>— Other —</option>
					<?php foreach ( $top_terms as $top ) : ?>
						<option value="<?php echo esc_attr( $top->term_id ); ?>" <?php selected( $prefill['parent_category'], $top->term_id ); ?>><?php echo esc_html( lis_events_decode_entities( $top->name ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<small class="lis-form-help">Pick the closest category, or leave as "Other".</small>
			</p>

			<p data-lis-child-wrap style="<?php echo $prefill['parent_category'] && ! empty( $children_map[ $prefill['parent_category'] ] ) ? '' : 'display:none'; ?>">
				<label for="lis_child_category">Sub-category (optional)</label>
				<select name="lis_child_category" id="lis_child_category" data-lis-child-cat>
					<option value="">— None —</option>
					<?php if ( $prefill['parent_category'] && ! empty( $children_map[ $prefill['parent_category'] ] ) ) : ?>
						<?php foreach ( $children_map[ $prefill['parent_category'] ] as $kid ) : ?>
							<option value="<?php echo esc_attr( $kid['id'] ); ?>" <?php selected( $prefill['child_category'], $kid['id'] ); ?>><?php echo esc_html( $kid['name'] ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</p>

			<p class="lis-form-checkbox">
				<label>
					<input type="checkbox" id="lis_propose_toggle" data-lis-propose-toggle />
					Nothing fits? Propose a new category
				</label>
			</p>

			<p data-lis-propose-wrap style="display:none">
				<label for="lis_proposed_category">Proposed category name</label>
				<input type="text" name="lis_proposed_category" id="lis_proposed_category" maxlength="60" placeholder="e.g. Trail Running" />
				<small class="lis-form-help">
					A suggestion only — our team reviews it along with your event. If it's approved
					the category is created and applied; if not, we'll file the event under the
					closest existing one. If it fits the calendar, it gets published.
				</small>
			</p>

			<p>
				<label for="lis_event_url">Event Website</label>
				<input type="url" name="lis_event_url" id="lis_event_url" value="<?php echo esc_attr( $prefill['event_url'] ); ?>" placeholder="https://" />
			</p>

			<p>
				<label for="lis_ticket_url">Tickets link <small>(optional)</small></label>
				<input type="url" name="lis_ticket_url" id="lis_ticket_url" value="<?php echo esc_attr( $prefill['ticket_url'] ); ?>" placeholder="https://" />
				<small class="lis-form-help">Where people buy or reserve. Leave blank if it's the same as the website.</small>
			</p>

			<p>
				<label for="lis_price">Price</label>
				<input type="text" name="lis_price" id="lis_price" value="<?php echo esc_attr( $prefill['price'] ); ?>" maxlength="60" placeholder="e.g. Free, $15, $10 advance / $15 door" />
			</p>

			<div class="lis-form-attrs" role="group" aria-labelledby="lis_attrs_label">
				<span class="lis-form-label" id="lis_attrs_label">Good to know <small>(tick any that apply)</small></span>
				<?php lis_events_render_attribute_checkboxes( 'lis_attributes', $prefill['attributes'] ); ?>
			</div>

			<p>
				<label for="lis_featured_image">Event Image<?php echo $is_edit ? '' : ' (optional)'; ?></label>
				<?php if ( $is_edit && has_post_thumbnail( $edit_post->ID ) ) : ?>
					<span class="lis-current-image">
						<?php echo get_the_post_thumbnail( $edit_post->ID, 'thumbnail' ); ?>
						<small class="lis-form-help">Current image. Choose a new file to replace it, or leave blank to keep it.</small>
					</span>
				<?php endif; ?>
				<input type="file" name="lis_featured_image" id="lis_featured_image" accept="image/jpeg,image/png,image/webp" />
				<small class="lis-form-help">JPG, PNG, or WebP. Max 5MB.</small>
			</p>
		</fieldset>

		<fieldset>
			<legend>Location</legend>
			<p>
				<label for="lis_location_name">Venue Name <span class="required">*</span></label>
				<?php $venue_suggestions = function_exists( 'lis_events_venue_suggestions' ) ? lis_events_venue_suggestions() : []; ?>
				<input type="text" name="lis_location_name" id="lis_location_name" value="<?php echo esc_attr( $prefill['location_name'] ); ?>" required<?php echo $venue_suggestions ? ' list="lis_venue_suggestions" autocomplete="off" data-lis-venue-input' : ''; ?> />
				<?php if ( $venue_suggestions ) : ?>
					<datalist id="lis_venue_suggestions">
						<?php foreach ( $venue_suggestions as $venue_name => $venue_address ) : ?>
							<option value="<?php echo esc_attr( $venue_name ); ?>"><?php echo esc_html( $venue_address ); ?></option>
						<?php endforeach; ?>
					</datalist>
					<small class="lis-form-help">Start typing to pick a local business; its address fills in for you.</small>
					<script type="application/json" id="lis_venue_addresses"><?php echo wp_json_encode( $venue_suggestions, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
				<?php endif; ?>
			</p>
			<p>
				<label for="lis_location_address">Address</label>
				<textarea name="lis_location_address" id="lis_location_address" rows="2"><?php echo esc_textarea( $prefill['location_address'] ); ?></textarea>
			</p>
		</fieldset>

		<fieldset>
			<legend>Organizer</legend>
			<p>
				<label for="lis_organizer_name">Organizer Name</label>
				<input type="text" name="lis_organizer_name" id="lis_organizer_name" value="<?php echo esc_attr( $prefill['organizer_name'] ); ?>" />
			</p>
			<p>
				<label for="lis_organizer_email">Organizer Email</label>
				<input type="email" name="lis_organizer_email" id="lis_organizer_email" value="<?php echo esc_attr( $prefill['organizer_email'] ); ?>" />
			</p>
			<p>
				<label for="lis_organizer_phone">Organizer Phone</label>
				<input type="text" name="lis_organizer_phone" id="lis_organizer_phone" value="<?php echo esc_attr( $prefill['organizer_phone'] ); ?>" />
				<small class="lis-form-help">Organizer name, email, and phone are shown publicly on the event page.</small>
			</p>
		</fieldset>

		<?php if ( $use_account_contact ) : ?>
			<input type="hidden" name="lis_submitter_name" value="<?php echo esc_attr( $prefill['submitter_name'] ); ?>" />
			<input type="hidden" name="lis_submitter_email" value="<?php echo esc_attr( $prefill['submitter_email'] ); ?>" />
			<p class="lis-form-help-block lis-form-account-contact">
				We'll send updates about this event to <strong><?php echo esc_html( $prefill['submitter_email'] ); ?></strong> (your account email). Never shown publicly.
			</p>
		<?php else : ?>
		<fieldset>
			<legend>Your Info</legend>
			<p class="lis-form-help-block">So we can contact you about this submission, send a confirmation, and let you know when the event goes live. Never shown publicly.</p>
			<p>
				<label for="lis_submitter_name">Your Name <span class="required">*</span></label>
				<input type="text" name="lis_submitter_name" id="lis_submitter_name" value="<?php echo esc_attr( $prefill['submitter_name'] ); ?>" required />
			</p>
			<p>
				<label for="lis_submitter_email">Your Email <span class="required">*</span></label>
				<input type="email" name="lis_submitter_email" id="lis_submitter_email" value="<?php echo esc_attr( $prefill['submitter_email'] ); ?>" required />
			</p>
		</fieldset>
		<?php endif; ?>

		<p class="lis-form-submit">
			<button type="submit" class="lis-btn lis-btn-primary"><?php echo $is_edit ? 'Save Changes' : 'Submit Event for Review'; ?></button>
		</p>
	</form>
</div>

<script>
(function () {
	'use strict';
	var form = document.querySelector( '[data-lis-submit-form]' );
	if ( ! form ) return;

	// Start time is required unless All day or Time TBD is ticked (v1.12.0).
	var startTime = form.querySelector( '#lis_start_time' );
	var allDayCb  = form.querySelector( '[data-lis-all-day]' );
	var tbdCb     = form.querySelector( '[data-lis-time-tbd]' );
	function syncTimeRequired() {
		if ( ! startTime ) return;
		var off = ( allDayCb && allDayCb.checked ) || ( tbdCb && tbdCb.checked );
		startTime.required = ! off;
		startTime.disabled = !! ( tbdCb && tbdCb.checked && ! ( allDayCb && allDayCb.checked ) );
	}
	if ( allDayCb ) allDayCb.addEventListener( 'change', syncTimeRequired );
	if ( tbdCb ) tbdCb.addEventListener( 'change', syncTimeRequired );
	syncTimeRequired();

	// Venue picker (v1.12.0): picking a directory business fills an empty or
	// previously auto-filled address.
	var venueInput = form.querySelector( '[data-lis-venue-input]' );
	var venueMap   = document.getElementById( 'lis_venue_addresses' );
	var addrField  = form.querySelector( '#lis_location_address' );
	if ( venueInput && venueMap && addrField ) {
		var addresses = {};
		try { addresses = JSON.parse( venueMap.textContent ) || {}; } catch ( e ) {}
		var autoFilled = '';
		venueInput.addEventListener( 'input', function () {
			var addr = addresses[ venueInput.value ];
			if ( addr && ( ! addrField.value.trim() || addrField.value === autoFilled ) ) {
				addrField.value = addr;
				autoFilled = addr;
			}
		} );
	}

	// Duration <-> End time toggle
	var toggle = form.querySelector( '[data-lis-toggle-endtime]' );
	var durRow = form.querySelector( '[data-lis-duration-row]' );
	var endWrap = form.querySelector( '[data-lis-endtime-wrap]' );
	if ( toggle ) {
		toggle.addEventListener( 'change', function () {
			if ( toggle.checked ) {
				if ( durRow ) durRow.style.display = 'none';
				if ( endWrap ) endWrap.style.display = '';
			} else {
				if ( durRow ) durRow.style.display = '';
				if ( endWrap ) endWrap.style.display = 'none';
			}
		} );
	}

	// "Propose a new category" reveal
	var proposeToggle = form.querySelector( '[data-lis-propose-toggle]' );
	var proposeWrap   = form.querySelector( '[data-lis-propose-wrap]' );
	var proposeInput  = form.querySelector( '#lis_proposed_category' );
	if ( proposeToggle && proposeWrap ) {
		proposeToggle.addEventListener( 'change', function () {
			proposeWrap.style.display = proposeToggle.checked ? '' : 'none';
			// Clear on collapse so an abandoned suggestion isn't submitted invisibly.
			if ( ! proposeToggle.checked && proposeInput ) proposeInput.value = '';
			if ( proposeToggle.checked && proposeInput ) proposeInput.focus();
		} );
	}

	// Parent → child category cascade
	var parentSel = form.querySelector( '[data-lis-parent-cat]' );
	var childSel  = form.querySelector( '[data-lis-child-cat]' );
	var childWrap = form.querySelector( '[data-lis-child-wrap]' );
	var childrenMap = <?php echo wp_json_encode( $children_map ); ?>;

	function populateChildren( pid, selectedId ) {
		var kids = childrenMap[ pid ] || [];
		if ( ! pid || pid === '0' || kids.length === 0 ) {
			childWrap.style.display = 'none';
			childSel.value = '';
			return;
		}
		childSel.innerHTML = '<option value="">— None —</option>';
		kids.forEach( function ( k ) {
			var opt = document.createElement( 'option' );
			opt.value = k.id;
			opt.textContent = k.name;
			childSel.appendChild( opt );
		} );
		if ( selectedId ) childSel.value = String( selectedId );
		childWrap.style.display = '';
	}

	if ( parentSel && childSel && childWrap ) {
		parentSel.addEventListener( 'change', function () {
			populateChildren( parentSel.value, null );
		} );
	}
})();
</script>
