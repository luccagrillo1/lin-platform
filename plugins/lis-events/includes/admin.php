<?php
/**
 * Admin UI for lis_event.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_events_add_meta_boxes( $post = null ) {
	add_meta_box( 'lis_event_details', 'Event Details', 'lis_events_render_details_box', 'lis_event', 'normal', 'high' );
	add_meta_box( 'lis_event_location', 'Location', 'lis_events_render_location_box', 'lis_event', 'normal', 'default' );
	add_meta_box( 'lis_event_organizer', 'Organizer', 'lis_events_render_organizer_box', 'lis_event', 'normal', 'default' );

	// Only surfaced when there's actually a proposal to rule on, so the editor
	// isn't carrying a permanently empty box.
	if ( $post && get_post_meta( $post->ID, '_lis_proposed_category', true ) ) {
		add_meta_box( 'lis_event_proposed_cat', 'Proposed Category', 'lis_events_render_proposed_cat_box', 'lis_event', 'side', 'high' );
	}

	add_meta_box( 'lis_event_submitter', 'Submitter / Assigned User', 'lis_events_render_submitter_box', 'lis_event', 'side', 'default' );
	add_meta_box( 'lis_event_admin_notes', 'Admin Notes (internal)', 'lis_events_render_admin_notes_box', 'lis_event', 'side', 'default' );
}
add_action( 'add_meta_boxes_lis_event', 'lis_events_add_meta_boxes' );

function lis_events_render_details_box( $post ) {
	wp_nonce_field( 'lis_event_save', 'lis_event_nonce' );
	$start_date    = get_post_meta( $post->ID, '_lis_start_date', true );
	$start_time    = get_post_meta( $post->ID, '_lis_start_time', true );
	$end_date      = get_post_meta( $post->ID, '_lis_end_date', true );
	$end_time      = get_post_meta( $post->ID, '_lis_end_time', true );
	$all_day       = get_post_meta( $post->ID, '_lis_all_day', true );
	$duration_mins = (int) get_post_meta( $post->ID, '_lis_duration_minutes', true );
	$use_end_time  = get_post_meta( $post->ID, '_lis_use_end_time_mode', true );
	$event_url     = get_post_meta( $post->ID, '_lis_event_url', true );
	$price         = get_post_meta( $post->ID, '_lis_price', true );
	$ticket_url    = get_post_meta( $post->ID, '_lis_ticket_url', true );

	// For new events, default duration mode with 60-min duration.
	if ( ! $start_date && ! $duration_mins ) {
		$duration_mins = 60;
	}
	$dur_hours = (int) floor( $duration_mins / 60 );
	$dur_mins  = $duration_mins % 60;

	// Which of the three timing modes is currently in effect (v0.15.0). Multi-day
	// wins if set — it's the only one of the three backed by _lis_recurrence_type,
	// so it's unambiguous which mode a saved event is actually in.
	$recurrence_type = get_post_meta( $post->ID, '_lis_recurrence_type', true );
	$timing_mode     = 'duration';
	if ( $recurrence_type === 'date_list' ) {
		$timing_mode = 'multiday';
	} elseif ( $use_end_time ) {
		$timing_mode = 'explicit';
	}

	$md_rows      = lis_events_get_multiday_rows( $post );
	$md_same_time = lis_events_multiday_rows_share_time( $md_rows );
	?>
	<table class="form-table">
		<tr>
			<th><label for="lis_start_date">Start Date <span style="color:#d63638">*</span></label></th>
			<td><input type="date" name="_lis_start_date" id="lis_start_date" value="<?php echo esc_attr( $start_date ); ?>" /></td>
		</tr>
		<tr>
			<th><label for="lis_start_time">Start Time</label></th>
			<td><input type="time" name="_lis_start_time" id="lis_start_time" value="<?php echo esc_attr( $start_time ); ?>" /></td>
		</tr>

		<tr>
			<th><label>Timing</label></th>
			<td>
				<label style="display:block;margin-bottom:0.4rem;">
					<input type="radio" name="_lis_timing_mode" value="duration" <?php checked( $timing_mode, 'duration' ); ?> data-lis-timing-radio>
					<strong>Duration</strong> — starts at a time, runs for a set length
				</label>
				<label style="display:block;margin-bottom:0.4rem;">
					<input type="radio" name="_lis_timing_mode" value="explicit" <?php checked( $timing_mode, 'explicit' ); ?> data-lis-timing-radio>
					<strong>Explicit end date/time</strong> — one continuous block with its own end
				</label>
				<label style="display:block;">
					<input type="radio" name="_lis_timing_mode" value="multiday" <?php checked( $timing_mode, 'multiday' ); ?> data-lis-timing-radio>
					<strong>Multi-day event</strong> — runs on specific days, each with its own hours
				</label>
			</td>
		</tr>

		<tr class="lis-duration-row" <?php echo $timing_mode !== 'duration' ? 'style="display:none"' : ''; ?>>
			<th><label>Duration</label></th>
			<td>
				<input type="number" name="_lis_duration_hours" min="0" max="240" value="<?php echo esc_attr( $dur_hours ); ?>" style="width:5em" /> hours
				&nbsp;
				<input type="number" name="_lis_duration_minutes_input" min="0" max="59" value="<?php echo esc_attr( $dur_mins ); ?>" style="width:5em" /> minutes
				<p class="description">How long the event lasts. End date/time is calculated automatically.</p>
			</td>
		</tr>

		<tr class="lis-endtime-row" <?php echo $timing_mode !== 'explicit' ? 'style="display:none"' : ''; ?>>
			<th><label for="lis_end_date">End Date</label></th>
			<td><input type="date" name="_lis_end_date" id="lis_end_date" value="<?php echo esc_attr( $end_date ); ?>" />
			<p class="description">If left blank, defaults to the start date.</p></td>
		</tr>
		<tr class="lis-endtime-row" <?php echo $timing_mode !== 'explicit' ? 'style="display:none"' : ''; ?>>
			<th><label for="lis_end_time">End Time</label></th>
			<td><input type="time" name="_lis_end_time" id="lis_end_time" value="<?php echo esc_attr( $end_time ); ?>" /></td>
		</tr>

		<?php // Hidden while _lis_use_end_time_mode still exists as a stored field but is
		// no longer an input of its own — the timing-mode radio above now drives it. ?>
		<input type="hidden" name="_lis_use_end_time_mode" value="<?php echo $timing_mode === 'explicit' ? '1' : '0'; ?>" data-lis-use-end-hidden>

		<tr class="lis-multiday-row" <?php echo $timing_mode !== 'multiday' ? 'style="display:none"' : ''; ?>>
			<th><label>Days &amp; Hours</label></th>
			<td>
				<p class="description" style="margin-top:0;">
					Add each day this event runs. Use "Fill a date range" to add every day in a
					span at once, then adjust any day's hours if they're different — a farmers
					market open 9–5 Saturday and 9–4 Sunday, say.
				</p>

				<p style="margin-bottom:0.75rem;">
					<label>
						<input type="checkbox" id="lis_md_same_time" <?php checked( $md_same_time ); ?>>
						Same hours every day
					</label>
					<span id="lis_md_shared_wrap" style="<?php echo $md_same_time ? '' : 'display:none;'; ?>margin-left:0.75rem;">
						<label>Start <input type="time" id="lis_md_shared_start" value="<?php echo esc_attr( $md_rows[0]['start_time'] ?? '09:00' ); ?>"></label>
						<label style="margin-left:0.5rem;">End <input type="time" id="lis_md_shared_end" value="<?php echo esc_attr( $md_rows[0]['end_time'] ?? '' ); ?>"></label>
					</span>
				</p>

				<p style="margin-bottom:0.5rem;">
					<label>Fill date range:</label>
					<input type="date" id="lis_md_fill_from">
					<label>to</label>
					<input type="date" id="lis_md_fill_to">
					<button type="button" class="button" id="lis_md_fill_btn">+ Add days</button>
				</p>

				<table class="widefat" id="lis_md_table" style="max-width:520px;">
					<thead>
						<tr><th>Date</th><th>Start</th><th>End</th><th></th></tr>
					</thead>
					<tbody id="lis_md_rows">
						<?php foreach ( $md_rows as $row ) : ?>
							<tr class="lis-md-row">
								<td><input type="date" name="_lis_md_date[]" value="<?php echo esc_attr( $row['date'] ); ?>"></td>
								<td class="lis-md-time-cell" <?php echo $md_same_time ? 'style="display:none"' : ''; ?>><input type="time" name="_lis_md_start[]" value="<?php echo esc_attr( $row['start_time'] ); ?>"></td>
								<td class="lis-md-time-cell" <?php echo $md_same_time ? 'style="display:none"' : ''; ?>><input type="time" name="_lis_md_end[]" value="<?php echo esc_attr( $row['end_time'] ); ?>"></td>
								<td><button type="button" class="button-link lis-md-remove" aria-label="Remove day">✕</button></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><button type="button" class="button" id="lis_md_add_row">+ Add a day</button></p>
			</td>
		</tr>

		<tr>
			<th><label for="lis_all_day">All Day</label></th>
			<td><label><input type="checkbox" name="_lis_all_day" id="lis_all_day" value="1" <?php checked( $all_day, '1' ); ?> /> This event runs all day</label></td>
		</tr>
		<tr>
			<th><label for="lis_event_url">Event Website</label></th>
			<td><input type="url" name="_lis_event_url" id="lis_event_url" value="<?php echo esc_attr( $event_url ); ?>" class="large-text" placeholder="https://" /></td>
		</tr>
		<tr>
			<th><label for="lis_ticket_url">Tickets link</label></th>
			<td><input type="url" name="_lis_ticket_url" id="lis_ticket_url" value="<?php echo esc_attr( $ticket_url ); ?>" class="large-text" placeholder="https://" />
			<p class="description">Where to buy or reserve. Shows as its own Tickets button.</p></td>
		</tr>
		<tr>
			<th><label for="lis_price">Price</label></th>
			<td><input type="text" name="_lis_price" id="lis_price" value="<?php echo esc_attr( $price ); ?>" class="regular-text" maxlength="60" placeholder="Free, $15, $10 advance / $15 door" />
			<p class="description">"Free" (or $0 / No cover) also tags the event Free.</p></td>
		</tr>
	</table>

	<script>
	(function(){
		var durRow  = document.querySelector('.lis-duration-row');
		var endRows = document.querySelectorAll('.lis-endtime-row');
		var mdRow   = document.querySelector('.lis-multiday-row');
		var useEndHidden = document.querySelector('[data-lis-use-end-hidden]');
		var timingRadios = document.querySelectorAll('[data-lis-timing-radio]');

		function syncTiming() {
			var v = 'duration';
			timingRadios.forEach(function(r){ if (r.checked) v = r.value; });
			if (durRow)  durRow.style.display  = (v === 'duration') ? '' : 'none';
			endRows.forEach(function(r){ r.style.display = (v === 'explicit') ? '' : 'none'; });
			if (mdRow)   mdRow.style.display   = (v === 'multiday') ? '' : 'none';
			if (useEndHidden) useEndHidden.value = (v === 'explicit') ? '1' : '0';
		}
		timingRadios.forEach(function(r){ r.addEventListener('change', syncTiming); });
		syncTiming();

		// ---- Multi-day rows editor ----
		var tbody      = document.getElementById('lis_md_rows');
		var addBtn     = document.getElementById('lis_md_add_row');
		var fillBtn    = document.getElementById('lis_md_fill_btn');
		var fillFrom   = document.getElementById('lis_md_fill_from');
		var fillTo     = document.getElementById('lis_md_fill_to');
		var sameTime   = document.getElementById('lis_md_same_time');
		var sharedWrap = document.getElementById('lis_md_shared_wrap');
		var sharedStart = document.getElementById('lis_md_shared_start');
		var sharedEnd   = document.getElementById('lis_md_shared_end');
		if (!tbody) return;

		function makeRow(date, start, end) {
			var tr = document.createElement('tr');
			tr.className = 'lis-md-row';
			tr.innerHTML =
				'<td><input type="date" name="_lis_md_date[]"></td>' +
				'<td class="lis-md-time-cell"><input type="time" name="_lis_md_start[]"></td>' +
				'<td class="lis-md-time-cell"><input type="time" name="_lis_md_end[]"></td>' +
				'<td><button type="button" class="button-link lis-md-remove" aria-label="Remove day">✕</button></td>';
			tr.querySelector('input[name="_lis_md_date[]"]').value = date || '';
			tr.querySelector('input[name="_lis_md_start[]"]').value = start || '';
			tr.querySelector('input[name="_lis_md_end[]"]').value = end || '';
			return tr;
		}

		function syncSameTime() {
			var on = sameTime.checked;
			if (sharedWrap) sharedWrap.style.display = on ? '' : 'none';
			document.querySelectorAll('.lis-md-time-cell').forEach(function(td){
				td.style.display = on ? 'none' : '';
			});
			if (on) applySharedTime();
		}

		function applySharedTime() {
			if (!sameTime.checked) return;
			var s = sharedStart ? sharedStart.value : '';
			var e = sharedEnd ? sharedEnd.value : '';
			tbody.querySelectorAll('.lis-md-row').forEach(function(row){
				row.querySelector('input[name="_lis_md_start[]"]').value = s;
				row.querySelector('input[name="_lis_md_end[]"]').value = e;
			});
		}

		if (sameTime) {
			sameTime.addEventListener('change', syncSameTime);
			syncSameTime();
		}
		if (sharedStart) sharedStart.addEventListener('input', applySharedTime);
		if (sharedEnd) sharedEnd.addEventListener('input', applySharedTime);

		if (addBtn) {
			addBtn.addEventListener('click', function () {
				var s = sameTime && sameTime.checked && sharedStart ? sharedStart.value : '';
				var e = sameTime && sameTime.checked && sharedEnd ? sharedEnd.value : '';
				tbody.appendChild(makeRow('', s, e));
			});
		}

		tbody.addEventListener('click', function (e) {
			var btn = e.target.closest('.lis-md-remove');
			if (!btn) return;
			var row = btn.closest('.lis-md-row');
			if (row) row.remove();
		});

		if (fillBtn) {
			fillBtn.addEventListener('click', function () {
				var from = fillFrom.value, to = fillTo.value;
				if (!from || !to) return;
				var start = new Date(from + 'T00:00:00');
				var end   = new Date(to + 'T00:00:00');
				if (end < start) { var t = start; start = end; end = t; }
				// Cap the fill so a typo'd year can't try to generate thousands of rows.
				var days = Math.round((end - start) / 86400000) + 1;
				if (days > 60) days = 60;
				var s = sameTime && sameTime.checked && sharedStart ? sharedStart.value : '';
				var e = sameTime && sameTime.checked && sharedEnd ? sharedEnd.value : '';
				var cursor = new Date(start);
				for (var i = 0; i < days; i++) {
					var iso = cursor.getFullYear() + '-' +
						String(cursor.getMonth() + 1).padStart(2, '0') + '-' +
						String(cursor.getDate()).padStart(2, '0');
					tbody.appendChild(makeRow(iso, s, e));
					cursor.setDate(cursor.getDate() + 1);
				}
			});
		}
	})();
	</script>
	<?php
}

function lis_events_render_location_box( $post ) {
	$name    = get_post_meta( $post->ID, '_lis_location_name', true );
	$address = get_post_meta( $post->ID, '_lis_location_address', true );
	?>
	<p><label for="lis_location_name"><strong>Venue Name</strong></label><br>
		<input type="text" name="_lis_location_name" id="lis_location_name" value="<?php echo esc_attr( $name ); ?>" class="large-text" /></p>
	<p><label for="lis_location_address"><strong>Address</strong></label><br>
		<textarea name="_lis_location_address" id="lis_location_address" rows="2" class="large-text"><?php echo esc_textarea( $address ); ?></textarea></p>
	<?php
	// v1.9.1: venue → LIS Directory listing override.
	if ( post_type_exists( 'lis_listing' ) ) :
		$override = (int) get_post_meta( $post->ID, '_lis_venue_listing_id', true );
		$auto_id  = $name ? lis_events_match_venue_listing( $name ) : 0;
		$listings = get_posts( [
			'post_type'              => 'lis_listing',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		] );
		?>
		<p><label for="lis_venue_listing_id"><strong>Directory listing</strong></label><br>
			<select name="_lis_venue_listing_id" id="lis_venue_listing_id" class="large-text">
				<option value="0" <?php selected( $override, 0 ); ?>>
					<?php echo esc_html( $auto_id ? 'Auto-match (currently: ' . lis_events_decode_entities( get_the_title( $auto_id ) ) . ')' : 'Auto-match (no listing matches this venue)' ); ?>
				</option>
				<option value="-1" <?php selected( $override, -1 ); ?>>Don&rsquo;t link to a listing</option>
				<?php foreach ( $listings as $listing ) : ?>
					<option value="<?php echo esc_attr( $listing->ID ); ?>" <?php selected( $override, $listing->ID ); ?>><?php echo esc_html( lis_events_decode_entities( $listing->post_title ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="description">The venue name on the event page links to this listing. Auto-match finds a listing whose name appears in the venue name.</span>
		</p>
		<?php
	endif;
}

function lis_events_render_organizer_box( $post ) {
	$name  = get_post_meta( $post->ID, '_lis_organizer_name', true );
	$email = get_post_meta( $post->ID, '_lis_organizer_email', true );
	$phone = get_post_meta( $post->ID, '_lis_organizer_phone', true );
	?>
	<p><label for="lis_organizer_name"><strong>Name</strong></label><br>
		<input type="text" name="_lis_organizer_name" id="lis_organizer_name" value="<?php echo esc_attr( $name ); ?>" class="large-text" /></p>
	<p><label for="lis_organizer_email"><strong>Email</strong></label><br>
		<input type="email" name="_lis_organizer_email" id="lis_organizer_email" value="<?php echo esc_attr( $email ); ?>" class="large-text" /></p>
	<p><label for="lis_organizer_phone"><strong>Phone</strong></label><br>
		<input type="text" name="_lis_organizer_phone" id="lis_organizer_phone" value="<?php echo esc_attr( $phone ); ?>" class="large-text" /></p>
	<?php
}

function lis_events_render_submitter_box( $post ) {
	$name  = get_post_meta( $post->ID, '_lis_submitter_name', true );
	$email = get_post_meta( $post->ID, '_lis_submitter_email', true );
	?>
	<p>
		<label for="lis_assigned_user"><strong>Assign to user</strong></label><br>
		<?php
		wp_dropdown_users( [
			'name'              => '_lis_assigned_user',
			'id'                => 'lis_assigned_user',
			'selected'          => (int) $post->post_author,
			'include_selected'  => true,
			'show_option_none'  => '— Leave as is —',
			'option_none_value' => 0,
			'class'             => 'widefat',
		] );
		?>
		<span class="description">
			Sets the event's author. Use this when someone emails an event in and you're
			entering it for them. If the name/email below are blank, they'll be filled
			from this user's profile on save — which is also where the approval email goes.
		</span>
	</p>

	<hr>

	<p>
		<label for="lis_submitter_name"><strong>Submitter name</strong></label><br>
		<input type="text" name="_lis_submitter_name" id="lis_submitter_name" class="widefat" value="<?php echo esc_attr( $name ); ?>" />
	</p>
	<p>
		<label for="lis_submitter_email"><strong>Submitter email</strong></label><br>
		<input type="email" name="_lis_submitter_email" id="lis_submitter_email" class="widefat" value="<?php echo esc_attr( $email ); ?>" />
		<?php if ( $email ) : ?>
			<span class="description"><a href="mailto:<?php echo esc_attr( $email ); ?>">Email this person</a></span>
		<?php endif; ?>
	</p>
	<p class="description">
		Captured at submission, editable here. Not shown publicly. The approval email
		is sent to this address when the event is published.
	</p>
	<?php
}

/**
 * Review UI for a category proposed by a public submitter (v0.12.0).
 *
 * The proposal is only ever a string on the event — no term exists until an admin
 * approves it here, so the public form can't add to the site's vocabulary.
 */
function lis_events_render_proposed_cat_box( $post ) {
	$proposed = get_post_meta( $post->ID, '_lis_proposed_category', true );
	if ( ! $proposed ) {
		return;
	}

	$existing = lis_events_find_term_by_name( $proposed, 'lis_event_category' );

	$top_terms = get_terms( [
		'taxonomy'   => 'lis_event_category',
		'hide_empty' => false,
		'parent'     => 0,
		'orderby'    => 'name',
	] );
	if ( is_wp_error( $top_terms ) ) {
		$top_terms = [];
	}
	?>
	<p style="font-size:1.05em;margin:0 0 0.75rem;">
		Suggested by the submitter:<br>
		<strong style="font-size:1.15em;">&ldquo;<?php echo esc_html( $proposed ); ?>&rdquo;</strong>
	</p>

	<?php if ( $existing ) : ?>
		<p class="description" style="color:#996800;">
			A category named &ldquo;<?php echo esc_html( lis_events_decode_entities( $existing->name ) ); ?>&rdquo; already exists.
			Approving will assign that existing one rather than creating a duplicate.
		</p>
	<?php endif; ?>

	<p>
		<label><input type="radio" name="_lis_proposed_cat_action" value="pending" checked> <strong>Decide later</strong></label><br>
		<label><input type="radio" name="_lis_proposed_cat_action" value="approve"> <strong>Approve</strong> — create &amp; assign it</label><br>
		<label><input type="radio" name="_lis_proposed_cat_action" value="reject"> <strong>Reject</strong> — discard the suggestion</label>
	</p>

	<?php if ( ! $existing ) : ?>
		<p>
			<label for="lis_proposed_cat_parent">Create under</label><br>
			<select name="_lis_proposed_cat_parent" id="lis_proposed_cat_parent" class="widefat">
				<option value="0">— Top level —</option>
				<?php foreach ( $top_terms as $top ) : ?>
					<option value="<?php echo esc_attr( $top->term_id ); ?>"><?php echo esc_html( lis_events_decode_entities( $top->name ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="description">Only used when approving. Nesting it keeps the calendar's filter bar short.</span>
		</p>
	<?php endif; ?>

	<p class="description">
		Rejecting only discards the suggestion — the event itself is unaffected and keeps
		whatever category it was filed under.
	</p>
	<?php
}

function lis_events_render_admin_notes_box( $post ) {
	$notes = get_post_meta( $post->ID, '_lis_admin_notes', true );
	?>
	<textarea name="_lis_admin_notes" rows="6" class="large-text"><?php echo esc_textarea( $notes ); ?></textarea>
	<p class="description">Not shown publicly.</p>
	<p><label for="lis_source"><strong>Source</strong></label>
	<textarea name="_lis_source" id="lis_source" rows="2" class="large-text" placeholder="Source: https://…"><?php echo esc_textarea( get_post_meta( $post->ID, '_lis_source', true ) ); ?></textarea>
	<span class="description">Where this listing came from. Private. &ldquo;Source:&rdquo; lines typed in the description move here on save.</span></p>
	<?php
}

function lis_events_save_post( $post_id, $post ) {
	if ( $post->post_type !== 'lis_event' ) return;
	if ( ! isset( $_POST['lis_event_nonce'] ) || ! wp_verify_nonce( $_POST['lis_event_nonce'], 'lis_event_save' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;

	$schema = lis_events_get_meta_schema();

	// Submitter name/email are editable from the meta box as of v0.12.0 (for events
	// entered on someone's behalf), so they're no longer skipped. The proposed
	// category is skipped because lis_events_handle_proposed_category() owns it —
	// letting the generic loop write it would clear the proposal on every save.
	$skip = [ '_lis_proposed_category', '_lis_start_unix', '_lis_end_unix' ];

	foreach ( $schema as $key => $config ) {
		if ( in_array( $key, $skip, true ) ) continue;
		if ( $key === '_lis_all_day' || $key === '_lis_use_end_time_mode' || $key === '_lis_featured' ) {
			update_post_meta( $post_id, $key, ! empty( $_POST[ $key ] ) ? '1' : '0' );
			continue;
		}
		// Duration minutes comes from two inputs (hours + mins)
		if ( $key === '_lis_duration_minutes' ) {
			$h = isset( $_POST['_lis_duration_hours'] ) ? (int) $_POST['_lis_duration_hours'] : 0;
			$m = isset( $_POST['_lis_duration_minutes_input'] ) ? (int) $_POST['_lis_duration_minutes_input'] : 0;
			$total = max( 0, $h * 60 + $m );
			if ( $total > 0 ) {
				update_post_meta( $post_id, $key, $total );
			}
			continue;
		}
		if ( isset( $_POST[ $key ] ) ) {
			$value = call_user_func( $config['sanitize'], wp_unslash( $_POST[ $key ] ) );
			update_post_meta( $post_id, $key, $value );
		}
	}

	// Backfill submitter details from the assigned user's profile, but only where
	// the admin left them blank — a manually entered name/email always wins, since
	// the person who emailed the event in may not match their account details.
	$assigned = isset( $_POST['_lis_assigned_user'] ) ? (int) $_POST['_lis_assigned_user'] : 0;
	if ( $assigned > 0 ) {
		$user = get_userdata( $assigned );
		if ( $user ) {
			if ( ! get_post_meta( $post_id, '_lis_submitter_name', true ) ) {
				update_post_meta( $post_id, '_lis_submitter_name', $user->display_name );
			}
			if ( ! get_post_meta( $post_id, '_lis_submitter_email', true ) ) {
				update_post_meta( $post_id, '_lis_submitter_email', $user->user_email );
			}
		}
	}
}
add_action( 'save_post_lis_event', 'lis_events_save_post', 10, 2 );

/**
 * Persist the "Multi-day event" timing mode (v0.15.0).
 *
 * Runs at priority 11 — after lis_events_save_post() (10) has written the raw
 * Start Date/Time fields from $_POST, before lis_events_handle_proposed_category()
 * (12) and lis_events_save_recurrence() (15). When _lis_timing_mode is
 * 'multiday', this function is the sole owner of _lis_recurrence_type /
 * _lis_recurrence_data for this save — lis_events_save_recurrence() checks the
 * same field and returns immediately rather than fighting over it. When it's
 * 'duration' or 'explicit', this function does nothing, and the Duration/
 * explicit-end fields (already written at priority 10) and the separate
 * Recurrence box's own None/Weekly-pattern radio (handled at priority 15) behave
 * exactly as they did before this version.
 */
function lis_events_save_timing_mode( $post_id, $post ) {
	if ( $post->post_type !== 'lis_event' ) return;
	if ( ! isset( $_POST['lis_event_nonce'] ) || ! wp_verify_nonce( $_POST['lis_event_nonce'], 'lis_event_save' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;

	$mode = sanitize_text_field( $_POST['_lis_timing_mode'] ?? 'duration' );
	if ( $mode !== 'multiday' ) {
		return;
	}

	$raw_dates = isset( $_POST['_lis_md_date'] )  ? (array) $_POST['_lis_md_date']  : [];
	$raw_start = isset( $_POST['_lis_md_start'] ) ? (array) $_POST['_lis_md_start'] : [];
	$raw_end   = isset( $_POST['_lis_md_end'] )   ? (array) $_POST['_lis_md_end']   : [];

	$rows = [];
	foreach ( $raw_dates as $i => $raw_date ) {
		$date = sanitize_text_field( wp_unslash( $raw_date ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			continue; // Blank/incomplete row (e.g. added then left empty) — skip it.
		}
		$start = isset( $raw_start[ $i ] ) ? sanitize_text_field( wp_unslash( $raw_start[ $i ] ) ) : '';
		$end   = isset( $raw_end[ $i ] )   ? sanitize_text_field( wp_unslash( $raw_end[ $i ] ) )   : '';
		$rows[ $date ] = [ 'date' => $date, 'start_time' => $start, 'end_time' => $end ]; // keyed by date: de-dupes a date entered twice, last one wins
	}
	ksort( $rows );
	$rows = array_values( $rows );

	if ( empty( $rows ) ) {
		// Nothing usable was submitted — fall back to a plain single-occurrence
		// event rather than silently creating a date_list with zero dates, which
		// would vanish from the calendar entirely (excluded from the main query
		// once recurrence_type isn't 'none', and expand_recurrence() returns
		// nothing for an empty list either way).
		update_post_meta( $post_id, '_lis_recurrence_type', 'none' );
		update_post_meta( $post_id, '_lis_recurrence_data', wp_json_encode( [] ) );
		return;
	}

	update_post_meta( $post_id, '_lis_recurrence_type', 'date_list' );
	update_post_meta( $post_id, '_lis_recurrence_data', wp_json_encode( [ 'dates' => $rows ] ) );

	// Keep the master's own bounding start/end in sync with the actual date list,
	// so the admin "Starts" column, sorting, and anything else that reads a
	// single timestamp see a sensible outer span (earliest day's start through
	// latest day's end) rather than stale values from whichever mode was
	// selected before. _lis_use_end_time_mode=1 makes calculate_timestamps()
	// (meta.php) compute the span from these explicit fields rather than
	// duration math.
	$first = reset( $rows );
	$last  = end( $rows );
	update_post_meta( $post_id, '_lis_start_date', $first['date'] );
	update_post_meta( $post_id, '_lis_start_time', $first['start_time'] ?: '00:00' );
	update_post_meta( $post_id, '_lis_end_date', $last['date'] );
	update_post_meta( $post_id, '_lis_end_time', $last['end_time'] ?: ( $last['start_time'] ?: '23:59' ) );
	update_post_meta( $post_id, '_lis_use_end_time_mode', '1' );
}
add_action( 'save_post_lis_event', 'lis_events_save_timing_mode', 11, 2 );

/**
 * Apply the "Assign to user" selection as the post author (v0.12.0).
 *
 * Done via wp_insert_post_data rather than wp_update_post() inside save_post:
 * updating the post from within its own save hook re-enters the whole save chain.
 * This filter runs before the row is written, so the author is simply part of the
 * same insert.
 */
function lis_events_apply_assigned_author( $data, $postarr ) {
	if ( empty( $data['post_type'] ) || $data['post_type'] !== 'lis_event' ) {
		return $data;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return $data;
	}
	if ( ! isset( $_POST['lis_event_nonce'] ) || ! wp_verify_nonce( $_POST['lis_event_nonce'], 'lis_event_save' ) ) {
		return $data;
	}
	if ( ! isset( $_POST['_lis_assigned_user'] ) ) {
		return $data;
	}

	$user_id = (int) $_POST['_lis_assigned_user'];
	if ( $user_id > 0 && get_userdata( $user_id ) ) {
		$data['post_author'] = $user_id;
	}

	return $data;
}
add_filter( 'wp_insert_post_data', 'lis_events_apply_assigned_author', 10, 2 );

/**
 * Approve or reject a proposed category (v0.12.0).
 *
 * Runs at priority 12 — after the main meta save (10), before recurrence (15).
 */
function lis_events_handle_proposed_category( $post_id, $post ) {
	if ( $post->post_type !== 'lis_event' ) return;
	if ( ! isset( $_POST['lis_event_nonce'] ) || ! wp_verify_nonce( $_POST['lis_event_nonce'], 'lis_event_save' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;

	$proposed = get_post_meta( $post_id, '_lis_proposed_category', true );
	if ( ! $proposed ) {
		return;
	}

	$action = sanitize_text_field( $_POST['_lis_proposed_cat_action'] ?? 'pending' );

	if ( $action === 'reject' ) {
		delete_post_meta( $post_id, '_lis_proposed_category' );
		return;
	}
	if ( $action !== 'approve' ) {
		return; // 'pending' — leave the proposal in place for a later decision.
	}

	// Creating terms is a separate capability from editing a post; don't let an
	// author-level user grow the taxonomy just because they can edit this event.
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}

	$parent  = isset( $_POST['_lis_proposed_cat_parent'] ) ? (int) $_POST['_lis_proposed_cat_parent'] : 0;
	$term_id = 0;

	// Reuse an identically-named term rather than creating a near-duplicate.
	$existing = lis_events_find_term_by_name( $proposed, 'lis_event_category' );
	if ( $existing && ! is_wp_error( $existing ) ) {
		$term_id = (int) $existing->term_id;
	} else {
		$result = wp_insert_term( $proposed, 'lis_event_category', [ 'parent' => $parent ] );
		if ( is_wp_error( $result ) ) {
			// A term_exists error still carries the existing id — use it.
			$existing_id = $result->get_error_data( 'term_exists' );
			if ( $existing_id ) {
				$term_id = (int) $existing_id;
			} else {
				return; // Leave the proposal pending rather than losing it.
			}
		} else {
			$term_id = (int) $result['term_id'];
		}
	}

	if ( $term_id > 0 ) {
		// Append, so approving a proposal doesn't strip the category the event was
		// already filed under.
		wp_set_post_terms( $post_id, [ $term_id ], 'lis_event_category', true );
		delete_post_meta( $post_id, '_lis_proposed_category' );
	}
}
add_action( 'save_post_lis_event', 'lis_events_handle_proposed_category', 12, 2 );

/**
 * Flag events carrying an undecided category proposal in the admin list.
 */
function lis_events_proposed_cat_post_state( $states, $post ) {
	if ( $post->post_type === 'lis_event' && get_post_meta( $post->ID, '_lis_proposed_category', true ) ) {
		$states['lis_proposed_cat'] = 'New category proposed';
	}
	return $states;
}
add_filter( 'display_post_states', 'lis_events_proposed_cat_post_state', 10, 2 );

function lis_events_admin_columns( $columns ) {
	$new = [];
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( $key === 'title' ) {
			$new['lis_start'] = 'Starts';
			$new['lis_venue'] = 'Venue';
		}
	}
	return $new;
}
add_filter( 'manage_lis_event_posts_columns', 'lis_events_admin_columns' );

function lis_events_admin_column_content( $column, $post_id ) {
	if ( $column === 'lis_start' ) {
		$unix = (int) get_post_meta( $post_id, '_lis_start_unix', true );
		echo $unix ? esc_html( wp_date( 'M j, Y g:i a', $unix ) ) : '—';
	}
	if ( $column === 'lis_venue' ) {
		echo esc_html( get_post_meta( $post_id, '_lis_location_name', true ) ?: '—' );
	}
}
add_action( 'manage_lis_event_posts_custom_column', 'lis_events_admin_column_content', 10, 2 );

function lis_events_admin_sortable_columns( $columns ) {
	$columns['lis_start'] = 'lis_start';
	return $columns;
}
add_filter( 'manage_edit-lis_event_sortable_columns', 'lis_events_admin_sortable_columns' );

function lis_events_admin_sort_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) return;
	if ( $query->get( 'post_type' ) !== 'lis_event' ) return;
	if ( $query->get( 'orderby' ) === 'lis_start' ) {
		$query->set( 'meta_key', '_lis_start_unix' );
		$query->set( 'orderby', 'meta_value_num' );
	}
}
add_action( 'pre_get_posts', 'lis_events_admin_sort_query' );

/**
 * Bulk approve (v0.9.0).
 *
 * Approving submissions one at a time meant opening each pending post and
 * clicking Publish. This adds a bulk action so a batch can be approved from
 * the list screen.
 *
 * Publishing here goes through wp_update_post(), which fires
 * transition_post_status per post — the same signal an individual Publish
 * gives. That keeps the approval-email hook (and any external activity
 * logging) working identically on both routes.
 */
function lis_events_register_bulk_publish( $bulk_actions ) {
	$bulk_actions['lis_publish'] = 'Publish (approve)';
	return $bulk_actions;
}
add_filter( 'bulk_actions-edit-lis_event', 'lis_events_register_bulk_publish' );

function lis_events_handle_bulk_publish( $redirect_to, $action, $post_ids ) {
	if ( $action !== 'lis_publish' ) {
		return $redirect_to;
	}

	$published = 0;
	$skipped   = 0;

	foreach ( $post_ids as $post_id ) {
		$post_id = (int) $post_id;

		if ( ! current_user_can( 'publish_post', $post_id ) ) {
			$skipped++;
			continue;
		}

		$post = get_post( $post_id );
		if ( ! $post || $post->post_type !== 'lis_event' ) {
			$skipped++;
			continue;
		}
		if ( $post->post_status === 'publish' ) {
			$skipped++;
			continue;
		}
		// Required publish fields (v1.12.0): time, venue, category.
		if ( function_exists( 'lis_events_publish_problems' ) && lis_events_publish_problems( $post_id ) ) {
			$incomplete = isset( $incomplete ) ? $incomplete + 1 : 1;
			continue;
		}

		$result = wp_update_post( [
			'ID'          => $post_id,
			'post_status' => 'publish',
		], true );

		if ( is_wp_error( $result ) ) {
			$skipped++;
		} else {
			$published++;
		}
	}

	return add_query_arg( [
		'lis_bulk_published'  => $published,
		'lis_bulk_skipped'    => $skipped,
		'lis_bulk_incomplete' => isset( $incomplete ) ? $incomplete : 0,
	], $redirect_to );
}
add_filter( 'handle_bulk_actions-edit-lis_event', 'lis_events_handle_bulk_publish', 10, 3 );

function lis_events_bulk_publish_notice() {
	if ( ! isset( $_GET['lis_bulk_published'] ) ) {
		return;
	}

	$published  = (int) $_GET['lis_bulk_published'];
	$skipped    = (int) $_GET['lis_bulk_skipped'];
	$incomplete = isset( $_GET['lis_bulk_incomplete'] ) ? (int) $_GET['lis_bulk_incomplete'] : 0;

	if ( ! $published && ! $skipped && ! $incomplete ) {
		return;
	}

	$parts = [];
	if ( $published ) {
		$parts[] = sprintf( '%d event%s published.', $published, $published === 1 ? '' : 's' );
	}
	if ( $skipped ) {
		$parts[] = sprintf( '%d skipped (already published or not permitted).', $skipped );
	}
	if ( $incomplete ) {
		$parts[] = sprintf( '%d not published: missing a start time, venue or category (open each to see which).', $incomplete );
	}

	$class = $published ? 'notice-success' : 'notice-warning';

	printf(
		'<div class="notice %s is-dismissible"><p>%s</p></div>',
		esc_attr( $class ),
		esc_html( implode( ' ', $parts ) )
	);
}
add_action( 'admin_notices', 'lis_events_bulk_publish_notice' );
