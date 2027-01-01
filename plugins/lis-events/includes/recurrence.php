<?php
/**
 * Recurring events: weekly patterns + date lists.
 *
 * DATA MODEL
 *   _lis_recurrence_type:  'none' | 'weekly_pattern' | 'date_list'
 *   _lis_recurrence_data:  JSON blob, shape depends on type:
 *
 *     weekly_pattern: {
 *       weekdays:    ['mon', 'wed', ...]   (lowercase 3-letter codes)
 *       range_start: '2026-06-22'
 *       range_end:   '2026-08-10'
 *       exclusions:  ['2026-07-20', ...]   (skip dates)
 *     }
 *
 *     date_list: {
 *       dates: [
 *         { date: '2026-08-08', start_time: '09:00', end_time: '17:00' },
 *         { date: '2026-08-09', start_time: '09:00', end_time: '16:00' },
 *         ...
 *       ]
 *     }
 *
 * date_list is set via the "Multi-day event" option in the Event Details box
 * (includes/admin.php), not from this file's own meta box — see
 * lis_events_save_recurrence()'s early return below. Each entry carries its own
 * start_time/end_time (v0.15.0) so a multi-day event can have different hours on
 * different days; an occurrence with no per-date time falls back to the master's
 * start_time + duration, which also keeps pre-v0.15.0 saved events (a flat array
 * of plain date strings, no per-date times) working unchanged.
 *
 * The master event's start_time, duration (or end_time), all_day, and all other
 * fields apply to every occurrence EXCEPT where a date_list entry overrides the
 * time. Each occurrence is a single-day event.
 *
 * EXPANSION
 *   lis_events_expand_recurrence($post_id, $window_start_unix, $window_end_unix)
 *   returns an array of "virtual occurrence" event objects, each with a compound
 *   ID like "1234-20260622" and master_id set to the original post.
 *
 * ADMIN UI
 *   Meta box "Recurrence" — None / Weekly pattern only. Hidden by JS in
 *   includes/admin.php when the Event Details "Multi-day event" timing mode is
 *   selected, since the two are mutually exclusive (one _lis_recurrence_type).
 *   Save: parses POST data into JSON and stores.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Constant-ish list of valid weekday codes.
 */
function lis_events_recurrence_weekday_codes() {
	return [ 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ];
}

function lis_events_recurrence_weekday_labels() {
	return [
		'sun' => 'Sun', 'mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed',
		'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat',
	];
}

/**
 * Query all events with a non-none recurrence type. Returns an array of post IDs.
 */
function lis_events_get_recurring_event_ids() {
	$q = new WP_Query( [
		'post_type'      => 'lis_event',
		'post_status'    => 'publish',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'meta_query'     => [
			[
				'key'     => '_lis_recurrence_type',
				'value'   => [ 'weekly_pattern', 'date_list' ],
				'compare' => 'IN',
			],
		],
	] );
	return $q->posts;
}

/**
 * Expand a single recurring event into occurrences within the given window.
 * Returns an array of virtual event objects ready for client consumption.
 */
function lis_events_expand_recurrence( $master_post_id, $window_start_unix, $window_end_unix ) {
	$type = get_post_meta( $master_post_id, '_lis_recurrence_type', true );
	if ( ! $type || $type === 'none' ) {
		return [];
	}

	$data_json = get_post_meta( $master_post_id, '_lis_recurrence_data', true );
	$data = is_string( $data_json ) ? json_decode( $data_json, true ) : null;
	if ( ! is_array( $data ) ) {
		return [];
	}

	// Master timing: start_time + duration are used to compute each occurrence's bounds.
	$start_time     = get_post_meta( $master_post_id, '_lis_start_time', true ) ?: '00:00';
	$duration_mins  = (int) get_post_meta( $master_post_id, '_lis_duration_minutes', true );
	$all_day        = get_post_meta( $master_post_id, '_lis_all_day', true );

	// Fallback: if no duration stored, compute from end - start (single-day assumption).
	if ( $duration_mins <= 0 ) {
		$s = (int) get_post_meta( $master_post_id, '_lis_start_unix', true );
		$e = (int) get_post_meta( $master_post_id, '_lis_end_unix', true );
		if ( $s && $e && $e > $s ) {
			$duration_mins = (int) round( ( $e - $s ) / 60 );
		} else {
			$duration_mins = 60;
		}
	}

	$tz = new DateTimeZone( 'America/Los_Angeles' );

	// Collect ISO dates of occurrences within window.
	$window_start_iso = wp_date( 'Y-m-d', $window_start_unix );
	$window_end_iso   = wp_date( 'Y-m-d', $window_end_unix );
	$iso_occurrences  = [];
	// Per-date time overrides for date_list entries that carry their own hours —
	// keyed by ISO date so the occurrence-building loop below can look them up
	// regardless of which type populated $iso_occurrences.
	$per_date_times = [];

	if ( $type === 'weekly_pattern' ) {
		$weekdays    = isset( $data['weekdays'] ) ? (array) $data['weekdays'] : [];
		$range_start = $data['range_start'] ?? '';
		$range_end   = $data['range_end'] ?? '';
		$indefinite  = ! empty( $data['indefinite'] );
		$exclusions  = isset( $data['exclusions'] ) ? array_flip( (array) $data['exclusions'] ) : [];

		// An indefinite series has no end date by design. Everything else still
		// needs one — a blank end date on a bounded series means the pattern was
		// never finished being configured, and expanding it would be a guess.
		if ( empty( $weekdays ) || ! $range_start ) {
			return [];
		}
		if ( ! $indefinite && ! $range_end ) {
			return [];
		}

		$day_map = [ 'sun' => 0, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6 ];
		$weekday_nums = [];
		foreach ( $weekdays as $w ) {
			if ( isset( $day_map[ $w ] ) ) {
				$weekday_nums[] = $day_map[ $w ];
			}
		}
		if ( empty( $weekday_nums ) ) {
			return [];
		}

		// Iterate the intersection of the recurrence range and the requested window.
		// For an indefinite series there is no far edge to intersect with, so the
		// window's own end is the stop — which is what keeps "forever" bounded:
		// expansion is always driven by what was asked for, never by the rule.
		$iter_start = ( $range_start > $window_start_iso ) ? $range_start : $window_start_iso;
		$iter_end   = $indefinite
			? $window_end_iso
			: ( ( $range_end < $window_end_iso ) ? $range_end : $window_end_iso );

		if ( $iter_start > $iter_end ) {
			return [];
		}

		try {
			$cursor = new DateTime( $iter_start, $tz );
			$stop   = new DateTime( $iter_end, $tz );
		} catch ( Exception $e ) {
			return [];
		}

		// Backstop against a runaway loop. The real bound is $iter_end, which can
		// never exceed the requested window, and the REST endpoint rejects windows
		// larger than 366 days — so this ceiling sits comfortably above any legitimate
		// request and can't silently truncate one. It only catches a genuinely
		// impossible state (e.g. a corrupted cursor that stops advancing).
		$max_iter = 800;
		$count    = 0;
		while ( $cursor <= $stop && $count < $max_iter ) {
			$dow = (int) $cursor->format( 'w' ); // 0 = Sun, 6 = Sat
			$iso = $cursor->format( 'Y-m-d' );
			if ( in_array( $dow, $weekday_nums, true ) && ! isset( $exclusions[ $iso ] ) ) {
				$iso_occurrences[] = $iso;
			}
			$cursor->modify( '+1 day' );
			$count++;
		}
	} elseif ( $type === 'date_list' ) {
		$dates = isset( $data['dates'] ) ? (array) $data['dates'] : [];
		foreach ( $dates as $entry ) {
			// Two supported shapes: an object carrying its own start_time/end_time
			// for that date (v0.15.0, the "Multi-day event" editor), or a plain
			// 'YYYY-MM-DD' string (pre-v0.15.0 saves) — the latter just falls
			// through to the master's own start_time + duration below, same as
			// it always did.
			if ( is_array( $entry ) ) {
				$d         = isset( $entry['date'] ) ? (string) $entry['date'] : '';
				$row_start = isset( $entry['start_time'] ) ? (string) $entry['start_time'] : '';
				$row_end   = isset( $entry['end_time'] ) ? (string) $entry['end_time'] : '';
			} else {
				$d         = (string) $entry;
				$row_start = '';
				$row_end   = '';
			}
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) {
				continue;
			}
			if ( $d >= $window_start_iso && $d <= $window_end_iso ) {
				$iso_occurrences[] = $d;
				if ( $row_start ) {
					$per_date_times[ $d ] = [ 'start' => $row_start, 'end' => $row_end ];
				}
			}
		}
	}

	if ( empty( $iso_occurrences ) ) {
		return [];
	}

	// Build the base serialized event once, then clone per-occurrence with adjusted timing.
	$base = lis_events_serialize_event( $master_post_id );
	// "Every Tuesday" etc. — the List view collapses a series to one row and
	// shows this on it (v1.11.0, idea 8). Not for multi-day (date_list) events.
	if ( 'date_list' !== $type && function_exists( 'lis_events_recurrence_summary' ) ) {
		$base['recurrence_summary'] = (string) lis_events_recurrence_summary( $master_post_id );
	}

	$result = [];
	foreach ( $iso_occurrences as $iso ) {
		try {
			if ( isset( $per_date_times[ $iso ] ) && ! $all_day ) {
				// This date carries its own hours — use them directly instead of
				// the master's start_time + duration. This is the whole point of
				// per-date overrides: a market open 9–5 Saturday and 9–4 Sunday
				// gets each day's real hours, not one blended/averaged block.
				$row      = $per_date_times[ $iso ];
				$start_dt = new DateTime( $iso . ' ' . $row['start'] . ':00', $tz );
				if ( $row['end'] ) {
					$end_dt = new DateTime( $iso . ' ' . $row['end'] . ':00', $tz );
					if ( $end_dt <= $start_dt ) {
						// An end time typo'd earlier than start on the same date —
						// fall back to a 1-hour block rather than a negative one.
						$end_dt = clone $start_dt;
						$end_dt->modify( '+1 hour' );
					}
				} else {
					$end_dt = clone $start_dt;
					$end_dt->modify( '+' . $duration_mins . ' minutes' );
				}
			} elseif ( $all_day ) {
				$start_dt = new DateTime( $iso . ' 00:00:00', $tz );
				$end_dt   = new DateTime( $iso . ' 23:59:59', $tz );
			} else {
				$start_dt = new DateTime( $iso . ' ' . $start_time . ':00', $tz );
				$end_dt   = clone $start_dt;
				$end_dt->modify( '+' . $duration_mins . ' minutes' );
			}
		} catch ( Exception $e ) {
			continue;
		}

		$occ                    = $base;
		$occ['id']              = $master_post_id . '-' . str_replace( '-', '', $iso );
		$occ['master_id']       = $master_post_id;
		$occ['is_occurrence']   = true;
		// Read by calendar.js's Upcoming Events dedup: a weekly-recurring series
		// collapses to its next occurrence, but each date_list day is its own
		// distinct thing worth surfacing — see upcomingEvents() in calendar.js.
		$occ['recurrence_type'] = $type;
		$occ['start_unix']      = $start_dt->getTimestamp();
		$occ['end_unix']        = $end_dt->getTimestamp();
		$occ['start_date']      = $iso;
		$occ['end_date']        = $iso;
		$occ['start_time']      = $start_dt->format( 'g:i a' );
		$occ['end_time']        = $end_dt->format( 'g:i a' );
		$occ['all_day']         = (bool) $all_day;
		$occ['time_tbd']        = lis_events_is_time_tbd( $occ['start_unix'], $occ['end_unix'], $all_day );
		$result[] = $occ;
	}

	return $result;
}

/**
 * Recurrence meta box for wp-admin.
 */
function lis_events_add_recurrence_meta_box() {
	add_meta_box(
		'lis_event_recurrence',
		'Recurrence',
		'lis_events_render_recurrence_box',
		'lis_event',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes_lis_event', 'lis_events_add_recurrence_meta_box' );

/**
 * Rows for the "Multi-day event" editor in Event Details (v0.15.0): one entry
 * per date, each with its own start/end time.
 *
 * Reads whatever's already stored — new-format date_list entries directly, or
 * legacy flat-string date_list entries (pre-v0.15.0 saves — no per-date times)
 * with the master's own start/end time filled in as a starting point. When
 * there's no date_list at all yet, seeds a single row from the event's current
 * start date/time, so switching INTO Multi-day mode starts from something
 * sensible rather than a blank table.
 */
function lis_events_get_multiday_rows( $post ) {
	$type      = get_post_meta( $post->ID, '_lis_recurrence_type', true );
	$data_json = get_post_meta( $post->ID, '_lis_recurrence_data', true );
	$data      = is_string( $data_json ) ? json_decode( $data_json, true ) : null;

	if ( $type === 'date_list' && is_array( $data ) && ! empty( $data['dates'] ) ) {
		$fallback_start = get_post_meta( $post->ID, '_lis_start_time', true ) ?: '09:00';
		$fallback_end   = get_post_meta( $post->ID, '_lis_end_time', true ) ?: '';

		$rows = [];
		foreach ( (array) $data['dates'] as $entry ) {
			if ( is_array( $entry ) ) {
				$rows[] = [
					'date'       => $entry['date'] ?? '',
					'start_time' => $entry['start_time'] ?? $fallback_start,
					'end_time'   => $entry['end_time'] ?? $fallback_end,
				];
			} else {
				$rows[] = [
					'date'       => (string) $entry,
					'start_time' => $fallback_start,
					'end_time'   => $fallback_end,
				];
			}
		}
		usort( $rows, function ( $a, $b ) {
			return strcmp( $a['date'], $b['date'] );
		} );
		return $rows;
	}

	$start_date = get_post_meta( $post->ID, '_lis_start_date', true );
	if ( ! $start_date ) {
		return [];
	}
	return [ [
		'date'       => $start_date,
		'start_time' => get_post_meta( $post->ID, '_lis_start_time', true ) ?: '09:00',
		'end_time'   => get_post_meta( $post->ID, '_lis_end_time', true ) ?: '',
	] ];
}

/**
 * Whether every row in $rows shares identical start/end times — used to decide
 * the initial state of the "Same hours every day" checkbox. Trivially true for
 * 0 or 1 rows. False (revealing the per-row times immediately) the moment any
 * row differs, since that's exactly the situation worth surfacing right away.
 */
function lis_events_multiday_rows_share_time( $rows ) {
	if ( count( $rows ) < 2 ) {
		return true;
	}
	$first_start = $rows[0]['start_time'];
	$first_end   = $rows[0]['end_time'];
	foreach ( $rows as $row ) {
		if ( $row['start_time'] !== $first_start || $row['end_time'] !== $first_end ) {
			return false;
		}
	}
	return true;
}

function lis_events_render_recurrence_box( $post ) {
	$type = get_post_meta( $post->ID, '_lis_recurrence_type', true ) ?: 'none';
	// A 'date_list' event is configured by the "Multi-day event" option in the
	// Event Details box now, not here — this box only offers the two remaining
	// options. Its own JS hides this whole box when Multi-day is selected there.
	if ( $type === 'date_list' ) {
		$type = 'none';
	}
	$data_json = get_post_meta( $post->ID, '_lis_recurrence_data', true );
	$data = is_string( $data_json ) ? json_decode( $data_json, true ) : [];
	if ( ! is_array( $data ) ) {
		$data = [];
	}

	$weekdays    = isset( $data['weekdays'] ) ? (array) $data['weekdays'] : [];
	$range_start = $data['range_start'] ?? '';
	$range_end   = $data['range_end'] ?? '';
	$indefinite  = ! empty( $data['indefinite'] );
	$exclusions  = isset( $data['exclusions'] ) ? (array) $data['exclusions'] : [];
	$labels      = lis_events_recurrence_weekday_labels();
	?>
	<p class="description" id="lis-rec-hidden-note" style="display:none;">
		This box doesn't apply — the event's timing is set by "Multi-day event" in
		the Event Details box above.
	</p>
	<div id="lis-rec-normal-ui">
	<p>
		<label><input type="radio" name="_lis_recurrence_type" value="none" <?php checked( $type, 'none' ); ?>> <strong>None</strong> — single occurrence (default)</label>
	</p>
	<p>
		<label><input type="radio" name="_lis_recurrence_type" value="weekly_pattern" <?php checked( $type, 'weekly_pattern' ); ?>> <strong>Weekly pattern</strong> — repeats on specific weekdays within a date range</label>
	</p>

	<hr>

	<div class="lis-rec-weekly" <?php echo $type !== 'weekly_pattern' ? 'style="display:none"' : ''; ?>>
		<h4>Weekly Pattern</h4>
		<p><strong>Weekdays:</strong></p>
		<p>
			<?php foreach ( $labels as $code => $label ) : ?>
				<label style="margin-right:1rem">
					<input type="checkbox" name="_lis_recurrence_weekdays[]" value="<?php echo esc_attr( $code ); ?>" <?php checked( in_array( $code, $weekdays, true ) ); ?>>
					<?php echo esc_html( $label ); ?>
				</label>
			<?php endforeach; ?>
		</p>
		<table class="form-table">
			<tr>
				<th><label for="lis_rec_range_start">Range start</label></th>
				<td><input type="date" name="_lis_recurrence_range_start" id="lis_rec_range_start" value="<?php echo esc_attr( $range_start ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="lis_rec_range_end">Range end</label></th>
				<td>
					<input type="date" name="_lis_recurrence_range_end" id="lis_rec_range_end" value="<?php echo esc_attr( $range_end ); ?>" <?php disabled( $indefinite ); ?> />
					<p style="margin:0.5rem 0 0;">
						<label>
							<input type="checkbox" name="_lis_recurrence_indefinite" id="lis_rec_indefinite" value="1" <?php checked( $indefinite ); ?>>
							<strong>Repeat indefinitely</strong> — no end date
						</label>
					</p>
					<p class="description" style="margin-top:0.35rem;">
						For ongoing events with no planned last date — weekly support groups, standing meetings.
						The series keeps appearing however far ahead anyone looks on the calendar.
						Exclusion dates still work either way.
					</p>
				</td>
			</tr>
			<tr>
				<th><label for="lis_rec_exclusions">Exclusion dates</label></th>
				<td>
					<textarea name="_lis_recurrence_exclusions" id="lis_rec_exclusions" rows="4" class="large-text" placeholder="2026-07-20
2026-07-27"><?php echo esc_textarea( implode( "\n", $exclusions ) ); ?></textarea>
					<p class="description">One date per line, format YYYY-MM-DD. These dates will be skipped.</p>
				</td>
			</tr>
		</table>
		<p class="description"><strong>Example:</strong> Cuban Salsa, Mondays from 2026-06-22 to 2026-08-10, except 2026-07-20.</p>
	</div>

	<p class="description">
		<strong>Note:</strong> Every occurrence inherits the master event's start time and duration.
		The master event's start date should match (or be before) the range start.
	</p>
	</div><!-- #lis-rec-normal-ui -->

	<script>
	(function () {
		var radios = document.getElementsByName( '_lis_recurrence_type' );
		var weeklyDiv = document.querySelector( '.lis-rec-weekly' );
		function sync() {
			var v = '';
			for ( var i = 0; i < radios.length; i++ ) {
				if ( radios[ i ].checked ) { v = radios[ i ].value; break; }
			}
			if ( weeklyDiv ) weeklyDiv.style.display = ( v === 'weekly_pattern' ) ? '' : 'none';
		}
		for ( var i = 0; i < radios.length; i++ ) {
			radios[ i ].addEventListener( 'change', sync );
		}

		// "Repeat indefinitely" greys out the end date so the two can't disagree.
		var indef   = document.getElementById( 'lis_rec_indefinite' );
		var rangeEnd = document.getElementById( 'lis_rec_range_end' );
		if ( indef && rangeEnd ) {
			var syncIndef = function () {
				rangeEnd.disabled = indef.checked;
				rangeEnd.style.opacity = indef.checked ? '0.45' : '';
			};
			indef.addEventListener( 'change', syncIndef );
			syncIndef();
		}

		// Hide this whole box when Event Details' "Multi-day event" timing mode is
		// selected — the two write to the same _lis_recurrence_type and can't both
		// apply. lis_timing_mode lives in the Event Details box, rendered above
		// this one on the same screen.
		var timingRadios = document.getElementsByName( '_lis_timing_mode' );
		var normalUi = document.getElementById( 'lis-rec-normal-ui' );
		var hiddenNote = document.getElementById( 'lis-rec-hidden-note' );
		function syncTimingMode() {
			var v = '';
			for ( var i = 0; i < timingRadios.length; i++ ) {
				if ( timingRadios[ i ].checked ) { v = timingRadios[ i ].value; break; }
			}
			var isMultiday = ( v === 'multiday' );
			if ( normalUi )  normalUi.style.display  = isMultiday ? 'none' : '';
			if ( hiddenNote ) hiddenNote.style.display = isMultiday ? '' : 'none';
		}
		if ( timingRadios.length ) {
			for ( var j = 0; j < timingRadios.length; j++ ) {
				timingRadios[ j ].addEventListener( 'change', syncTimingMode );
			}
			syncTimingMode();
		}
	})();
	</script>
	<?php
}

/**
 * Save handler for recurrence data. Called from the main save_post action.
 * Parses POST and writes _lis_recurrence_type + _lis_recurrence_data.
 *
 * Skips entirely when the Event Details "Multi-day event" timing mode is
 * selected — lis_events_save_timing_mode() (includes/admin.php, priority 11,
 * runs before this at priority 15) owns _lis_recurrence_type/_lis_recurrence_data
 * in that case. Both writing here would mean whichever runs last wins by
 * accident; this makes it explicit instead.
 */
function lis_events_save_recurrence( $post_id ) {
	if ( ! isset( $_POST['lis_event_nonce'] ) || ! wp_verify_nonce( $_POST['lis_event_nonce'], 'lis_event_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['_lis_timing_mode'] ) && $_POST['_lis_timing_mode'] === 'multiday' ) {
		return;
	}

	// 'date_list' is no longer a value this box's own radio can submit — it's
	// owned by the Multi-day path above — but stay tolerant of it defensively
	// (e.g. a stale cached form) rather than erroring.
	$type = sanitize_text_field( $_POST['_lis_recurrence_type'] ?? 'none' );
	if ( ! in_array( $type, [ 'none', 'weekly_pattern' ], true ) ) {
		$type = 'none';
	}
	update_post_meta( $post_id, '_lis_recurrence_type', $type );

	$data = [];

	if ( $type === 'weekly_pattern' ) {
		$valid_codes = lis_events_recurrence_weekday_codes();
		$weekdays_raw = isset( $_POST['_lis_recurrence_weekdays'] ) ? (array) $_POST['_lis_recurrence_weekdays'] : [];
		$weekdays = array_values( array_intersect( array_map( 'sanitize_text_field', $weekdays_raw ), $valid_codes ) );

		$range_start = sanitize_text_field( $_POST['_lis_recurrence_range_start'] ?? '' );
		$range_end   = sanitize_text_field( $_POST['_lis_recurrence_range_end'] ?? '' );
		$indefinite  = ! empty( $_POST['_lis_recurrence_indefinite'] );

		// The end-date input is disabled while "repeat indefinitely" is checked, and
		// browsers don't submit disabled fields — so it arrives empty. Carry the
		// previously stored value forward instead of discarding it, so unchecking
		// the box later restores the old end date rather than silently losing it.
		if ( $indefinite && ! $range_end ) {
			$prev = json_decode( (string) get_post_meta( $post_id, '_lis_recurrence_data', true ), true );
			if ( is_array( $prev ) && ! empty( $prev['range_end'] ) ) {
				$range_end = sanitize_text_field( $prev['range_end'] );
			}
		}

		$exclusions_raw = isset( $_POST['_lis_recurrence_exclusions'] ) ? wp_unslash( $_POST['_lis_recurrence_exclusions'] ) : '';
		$exclusions = [];
		foreach ( preg_split( "/\r\n|\n|\r/", $exclusions_raw ) as $line ) {
			$line = trim( $line );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $line ) ) {
				$exclusions[] = $line;
			}
		}

		$data = [
			'weekdays'    => $weekdays,
			'range_start' => $range_start,
			'range_end'   => $range_end,
			'indefinite'  => $indefinite,
			'exclusions'  => $exclusions,
		];
	}

	update_post_meta( $post_id, '_lis_recurrence_data', wp_json_encode( $data ) );
}
add_action( 'save_post_lis_event', 'lis_events_save_recurrence', 15, 1 );

/**
 * Admin list column: show a small badge for recurring events.
 */
function lis_events_recurrence_admin_column( $column, $post_id ) {
	if ( $column === 'lis_start' ) {
		$type = get_post_meta( $post_id, '_lis_recurrence_type', true );
		if ( $type && $type !== 'none' ) {
			$label = $type === 'weekly_pattern' ? 'Weekly' : 'Dates';

			// Mark ongoing series so they're identifiable at a glance in the list —
			// an indefinite event never ages out and is worth spotting.
			if ( $type === 'weekly_pattern' ) {
				$rec_data = json_decode( (string) get_post_meta( $post_id, '_lis_recurrence_data', true ), true );
				if ( is_array( $rec_data ) && ! empty( $rec_data['indefinite'] ) ) {
					$label .= ' ∞';
				}
			}

			echo ' <span style="background:#8e44ad;color:#fff;padding:1px 6px;border-radius:3px;font-size:0.7em;font-weight:600;vertical-align:middle;">↻ ' . esc_html( $label ) . '</span>';
		}
	}
}
add_action( 'manage_lis_event_posts_custom_column', 'lis_events_recurrence_admin_column', 20, 2 );
