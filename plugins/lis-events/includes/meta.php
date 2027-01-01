<?php
/**
 * Post meta registration + Unix timestamp computation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Decode HTML entities for display.
 *
 * WordPress stores ampersands in titles and term names pre-encoded ("Arts &amp;
 * Culture"). Running that through esc_html() — or through escapeHtml() in JS —
 * escapes it a second time, so the page renders the literal text "&amp;".
 * Decoding first means one escape pass produces the character the admin typed.
 *
 * Runs twice because some content arrives double-encoded ("&amp;amp;"); a second
 * pass over already-clean text is a safe no-op.
 */
function lis_events_decode_entities( $text ) {
	$text = html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return $text;
}

/**
 * Remove "Source: https://…" attribution lines from event text for display
 * (v1.9.0). Imported events end with one; it's internal provenance, not
 * something visitors should see. Display-only: stored post_content is never
 * changed, and the frontend edit form still shows the full text. Handles a
 * whole <p>Source: …</p> paragraph, a "<br>Source: …" trailing line, and a
 * plain-text line.
 */
function lis_events_strip_source_lines( $text ) {
	$text = (string) $text;
	if ( false === stripos( $text, 'source:' ) ) {
		return $text;
	}
	// <p>Source: …</p> (optionally with inline tags like <strong> before it).
	$text = preg_replace( '#<p\b[^>]*>\s*(?:<[^>/][^>]*>\s*)*Source:.*?</p>\s*#is', '', $text );
	// "<br>Source: …" up to the next tag boundary or line end.
	$text = preg_replace( '#<br\s*/?>\s*(?:<[^>/][^>]*>\s*)*Source:.*?(?=</p>|<br\s*/?>|\z)#is', '', $text );
	// Plain-text / block-editor line starting with Source:
	$text = preg_replace( '#^[ \t]*Source:.*(?:\r?\n|$)#mi', '', $text );
	// Gutenberg paragraph block wrappers left empty.
	$text = preg_replace( '#<!-- wp:paragraph -->\s*<!-- /wp:paragraph -->\s*#', '', $text );
	return rtrim( $text );
}

/**
 * Front-end display filters for lis_event content and excerpts. Skipped in
 * wp-admin and for REST edit contexts so editors keep seeing the raw text.
 */
function lis_events_filter_source_lines( $text ) {
	if ( is_admin() ) {
		return $text;
	}
	$post = get_post();
	if ( ! $post || 'lis_event' !== $post->post_type ) {
		return $text;
	}
	return lis_events_strip_source_lines( $text );
}
add_filter( 'the_content', 'lis_events_filter_source_lines', 5 );
add_filter( 'get_the_excerpt', 'lis_events_filter_source_lines', 20 );

function lis_events_get_meta_schema() {
	return [
		'_lis_start_date'         => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
		'_lis_start_time'         => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
		'_lis_end_date'           => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
		'_lis_end_time'           => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
		'_lis_all_day'            => [ 'type' => 'boolean', 'sanitize' => 'lis_events_sanitize_bool' ],
		'_lis_duration_minutes'   => [ 'type' => 'integer', 'sanitize' => 'absint' ],
		'_lis_use_end_time_mode'  => [ 'type' => 'boolean', 'sanitize' => 'lis_events_sanitize_bool' ],
		'_lis_start_unix'         => [ 'type' => 'integer', 'sanitize' => 'absint' ],
		'_lis_end_unix'           => [ 'type' => 'integer', 'sanitize' => 'absint' ],
		'_lis_location_name'      => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
		'_lis_location_address'   => [ 'type' => 'string',  'sanitize' => 'sanitize_textarea_field' ],
		// v1.9.1: venue → directory listing override. 0 = auto-match by venue
		// name, -1 = don't link, otherwise a lis_listing ID. Admin-only.
		'_lis_venue_listing_id'   => [ 'type' => 'integer', 'sanitize' => 'intval',                  'private' => true ],
		'_lis_organizer_name'     => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
		'_lis_organizer_email'    => [ 'type' => 'string',  'sanitize' => 'sanitize_email', 'private' => true ], // On the event page, not in REST (security review #5).
		'_lis_organizer_phone'    => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field', 'private' => true ], // On the event page, not in REST (security review #5).
		'_lis_event_url'          => [ 'type' => 'string',  'sanitize' => 'esc_url_raw' ],
		'_lis_ticket_url'         => [ 'type' => 'string',  'sanitize' => 'esc_url_raw' ],
		'_lis_price'              => [ 'type' => 'string',  'sanitize' => 'lis_events_sanitize_price' ],
		'_lis_featured'           => [ 'type' => 'boolean', 'sanitize' => 'lis_events_sanitize_bool' ],
		'_lis_attributes'         => [ 'type' => 'string',  'sanitize' => 'lis_events_sanitize_attributes' ],
		// 'private' => true keeps a key out of the REST API entirely. See
		// lis_events_register_meta() for why auth_callback isn't enough.
		'_lis_submitter_name'     => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field',     'private' => true ],
		'_lis_submitter_email'    => [ 'type' => 'string',  'sanitize' => 'sanitize_email',          'private' => true ],
		'_lis_source'             => [ 'type' => 'string',  'sanitize' => 'sanitize_textarea_field', 'private' => true ],
		'_lis_admin_notes'        => [ 'type' => 'string',  'sanitize' => 'sanitize_textarea_field', 'private' => true ],
		'_lis_proposed_category'  => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field',     'private' => true ],
		'_lis_recurrence_type'    => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
		'_lis_recurrence_data'    => [ 'type' => 'string',  'sanitize' => 'wp_kses_post' ],
	];
}

/**
 * Register the meta schema.
 *
 * auth_callback only gates WRITES. WordPress does not consult it when reading
 * meta through the REST API, so any key with show_in_rest => true is readable by
 * anyone who can read the post — which for a published event means the public.
 * Keys flagged 'private' therefore opt out of REST altogether rather than relying
 * on the auth callback to protect them. They remain fully available server-side
 * via get_post_meta() and in wp-admin.
 */
function lis_events_register_meta() {
	foreach ( lis_events_get_meta_schema() as $key => $config ) {
		$is_private = ! empty( $config['private'] );

		register_post_meta( 'lis_event', $key, [
			'type'              => $config['type'],
			'single'            => true,
			'show_in_rest'      => ! $is_private,
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
			'sanitize_callback' => $config['sanitize'],
		] );
	}
}
add_action( 'init', 'lis_events_register_meta' );

function lis_events_sanitize_bool( $value ) {
	return (bool) $value ? '1' : '0';
}

/**
 * Normalise a term name for comparison (v0.12.8, generalised v0.14.0).
 *
 * Decodes entities, collapses runs of whitespace, and case-folds — so
 * "arts  &  culture" and a stored "Arts &amp; Culture" reduce to the same string.
 * Used for categories, and now for the auto-created Organizer/Venue taxonomies.
 */
function lis_events_normalize_term_name( $name ) {
	$name = lis_events_decode_entities( (string) $name );
	$name = preg_replace( '/\s+/u', ' ', trim( $name ) );
	return function_exists( 'mb_strtolower' )
		? mb_strtolower( $name, 'UTF-8' )
		: strtolower( $name );
}

/**
 * Find an existing term by name in the given taxonomy, tolerant of encoding and
 * case (v0.12.8, generalised v0.14.0).
 *
 * Replaces get_term_by( 'name', ... ), which compares against the *stored* name —
 * and WordPress stores term names HTML-encoded ("Arts &amp; Culture"). Comparing
 * normalised names catches "Arts & Culture" vs "Arts &amp; Culture", and the
 * ordinary "live music" vs "Live Music" case too.
 *
 * Scans the full taxonomy rather than querying, because the comparison has to
 * happen after decoding — there is no SQL form of "equal once decoded". Fine at
 * this site's scale (tens to low hundreds of terms, low-frequency code paths:
 * admin category approval, and once per event save for organizer/venue).
 */
function lis_events_find_term_by_name( $name, $taxonomy ) {
	$needle = lis_events_normalize_term_name( $name );
	if ( $needle === '' ) {
		return null;
	}

	$terms = get_terms( [
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
	] );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return null;
	}

	foreach ( $terms as $term ) {
		if ( lis_events_normalize_term_name( $term->name ) === $needle ) {
			return $term;
		}
	}

	return null;
}

function lis_events_calculate_timestamps( $post_id, $post ) {
	if ( $post->post_type !== 'lis_event' ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	$start_date     = get_post_meta( $post_id, '_lis_start_date', true );
	$end_date       = get_post_meta( $post_id, '_lis_end_date', true );
	$start_time     = get_post_meta( $post_id, '_lis_start_time', true );
	$end_time       = get_post_meta( $post_id, '_lis_end_time', true );
	$all_day        = get_post_meta( $post_id, '_lis_all_day', true );
	$duration_mins  = (int) get_post_meta( $post_id, '_lis_duration_minutes', true );
	$use_end_time   = get_post_meta( $post_id, '_lis_use_end_time_mode', true );

	if ( ! $start_date ) {
		return;
	}

	try {
		$tz = new DateTimeZone( 'America/Los_Angeles' );

		if ( $all_day ) {
			$end_date_eff = $end_date ?: $start_date;
			$start_dt = new DateTime( $start_date . ' 00:00:00', $tz );
			$end_dt   = new DateTime( $end_date_eff . ' 23:59:59', $tz );
		} else {
			$st = $start_time ?: '00:00';
			$start_dt = new DateTime( $start_date . ' ' . $st . ':00', $tz );

			// Duration mode: compute end from start + duration.
			// End-time mode: use explicit end_date + end_time.
			if ( ! $use_end_time && $duration_mins > 0 ) {
				$end_dt = clone $start_dt;
				$end_dt->modify( '+' . $duration_mins . ' minutes' );
				// Sync the user-facing end_date / end_time fields so admin meta box reflects truth.
				update_post_meta( $post_id, '_lis_end_date', $end_dt->format( 'Y-m-d' ) );
				update_post_meta( $post_id, '_lis_end_time', $end_dt->format( 'H:i' ) );
			} else {
				$end_date_eff = $end_date ?: $start_date;
				$et = $end_time ?: $start_time ?: '23:59';
				$end_dt = new DateTime( $end_date_eff . ' ' . $et . ':00', $tz );
				// Default 2-hour fallback when no end time supplied at all
				if ( ! $end_time && $start_time && $end_date_eff === $start_date ) {
					$end_dt = clone $start_dt;
					$end_dt->modify( '+2 hours' );
				}
				// Keep duration_minutes in sync (derived from end - start).
				if ( ! $use_end_time ) {
					$mins = (int) round( ( $end_dt->getTimestamp() - $start_dt->getTimestamp() ) / 60 );
					if ( $mins > 0 ) {
						update_post_meta( $post_id, '_lis_duration_minutes', $mins );
					}
				}
			}
		}

		update_post_meta( $post_id, '_lis_start_unix', $start_dt->getTimestamp() );
		update_post_meta( $post_id, '_lis_end_unix', $end_dt->getTimestamp() );
	} catch ( Exception $e ) {
		if ( WP_DEBUG ) {
			error_log( '[LIS Events] Timestamp calc failed for post ' . $post_id . ': ' . $e->getMessage() );
		}
	}
}
add_action( 'save_post', 'lis_events_calculate_timestamps', 20, 2 );

/**
 * "Time TBD" (v1.8.0, audit B11).
 *
 * The curation workflow stores an event whose time isn't known yet as
 * 00:00–23:59 Pacific, without the All Day flag. Rendering that literally reads
 * "12:00 am – 11:59 pm", which looks like a real (and odd) time, so every
 * front-end time label shows "Time TBD" instead.
 *
 * Keyed off the Unix timestamps, not the _lis_start_time / _lis_end_time HH:MM
 * strings: the timestamps are what place the event on the calendar, they're
 * recalculated on every save, and recurring occurrences carry their own while
 * the HH:MM strings only exist on the master post. A genuine All Day event also
 * spans 00:00–23:59, so the All Day flag always wins and keeps its own label.
 */
function lis_events_is_time_tbd( $start_unix, $end_unix, $all_day = false ) {
	if ( $all_day || ! $start_unix || ! $end_unix ) {
		return false;
	}
	$tz    = new DateTimeZone( 'America/Los_Angeles' );
	$start = ( new DateTime( '@' . (int) $start_unix ) )->setTimezone( $tz );
	$end   = ( new DateTime( '@' . (int) $end_unix ) )->setTimezone( $tz );
	return $start->format( 'H:i' ) === '00:00' && $end->format( 'H:i' ) === '23:59';
}
