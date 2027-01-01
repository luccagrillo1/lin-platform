<?php
/**
 * Single-event template routing + per-event assets.
 *
 * Before v0.9.0 a single event rendered through the theme's default single-post
 * template — title + content, no event data. This routes it to the plugin's
 * dedicated template instead, while still letting a theme win if it wants to.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Route single lis_event views to the plugin template.
 *
 * Theme override: drop `single-lis_event.php` in the (child) theme root and it
 * takes precedence — locate_template() is checked first, so we never stomp a
 * theme that has deliberately styled events.
 */
function lis_events_single_template( $template ) {
	if ( ! is_singular( 'lis_event' ) ) {
		return $template;
	}

	$theme_template = locate_template( [ 'single-lis_event.php' ] );
	if ( $theme_template ) {
		return $theme_template;
	}

	return LIS_EVENTS_PATH . 'templates/single-event.php';
}
add_filter( 'single_template', 'lis_events_single_template' );

/**
 * Build the data payload the single-event page needs for its .ics download.
 *
 * Reuses lis_events_serialize_event() so field handling (entity decoding,
 * timestamps, venue/address) stays in one place. The only override is the
 * description: the serializer trims to 35 words for calendar bars, which is
 * too short for a calendar entry, so we re-derive a longer one here.
 */
function lis_events_single_event_payload( $post_id ) {
	$payload = lis_events_serialize_event( $post_id );

	$content = wp_strip_all_tags( lis_events_strip_source_lines( get_post_field( 'post_content', $post_id ) ) );
	$content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	$payload['description'] = wp_trim_words( $content, 120 );

	return $payload;
}

/**
 * Enqueue assets for the single-event page.
 *
 * frontend.css is already handled by lis_events_enqueue_frontend_assets()
 * (its is_singular('lis_event') branch), so this only adds the script.
 */
function lis_events_single_assets() {
	if ( ! is_singular( 'lis_event' ) ) {
		return;
	}

	wp_enqueue_script(
		'lis-events-single',
		LIS_EVENTS_URL . 'assets/js/single-event.js',
		[],
		LIS_EVENTS_VERSION,
		true
	);

	wp_enqueue_script( 'lis-events-analytics', LIS_EVENTS_URL . 'assets/js/analytics.js', [], LIS_EVENTS_VERSION, true );
	lis_events_enqueue_save_script();

	wp_localize_script(
		'lis-events-single',
		'LIS_EVENT_DATA',
		lis_events_single_event_payload( get_queried_object_id() )
	);
}
add_action( 'wp_enqueue_scripts', 'lis_events_single_assets' );

/**
 * Published LIS Directory listing for an event's venue, so the venue name can
 * link to the business's directory page.
 *
 * v1.9.1: per-event override first (meta _lis_venue_listing_id, set in the
 * Location box: a listing ID, or -1 for "don't link"), then a loose title
 * match. v1.9.0 matched exact titles only, so "Barrel 33 Sandpoint" missed the
 * "Barrel 33" listing. 0 when LIS Directory isn't active or nothing matches.
 * Filter: lis_events_venue_listing_id.
 */
function lis_events_find_venue_listing_id( $venue, $post_id = 0 ) {
	$venue = trim( (string) $venue );
	if ( ! post_type_exists( 'lis_listing' ) ) {
		return 0;
	}

	$id = 0;
	$override = $post_id ? (int) get_post_meta( $post_id, '_lis_venue_listing_id', true ) : 0;
	if ( $override < 0 ) {
		$id = 0;
	} elseif ( $override > 0 && 'lis_listing' === get_post_type( $override ) && 'publish' === get_post_status( $override ) ) {
		$id = $override;
	} elseif ( '' !== $venue ) {
		$id = lis_events_match_venue_listing( $venue );
	}

	return (int) apply_filters( 'lis_events_venue_listing_id', $id, $venue, $post_id );
}

/**
 * Lowercase, accent-free, punctuation-free form of a name for loose matching:
 * "Barrel 33 – Sandpoint" and "barrel 33 sandpoint" both become
 * "barrel 33 sandpoint". "&" reads as "and"; a leading "the" is dropped.
 */
function lis_events_normalize_venue_name( $name ) {
	$name = lis_events_decode_entities( (string) $name );
	$name = function_exists( 'remove_accents' ) ? remove_accents( $name ) : $name;
	$name = strtolower( str_replace( '&', ' and ', $name ) );
	$name = str_replace( [ "'", "\u{2019}" ], '', $name );
	$name = preg_replace( '/[^a-z0-9]+/', ' ', $name );
	$name = trim( preg_replace( '/\s+/', ' ', $name ) );
	return preg_replace( '/^the /', '', $name );
}

/**
 * Published listing titles, normalized: [ id => normalized title ]. Cached in
 * a transient that is cleared whenever a listing is saved or changes status.
 */
function lis_events_listing_title_index() {
	static $index = null;
	if ( null !== $index ) {
		return $index;
	}
	$index = get_transient( 'lis_events_listing_titles' );
	if ( is_array( $index ) ) {
		return $index;
	}
	global $wpdb;
	$rows  = $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'lis_listing' AND post_status = 'publish' ORDER BY ID ASC" );
	$index = [];
	foreach ( (array) $rows as $row ) {
		$norm = lis_events_normalize_venue_name( $row->post_title );
		if ( '' !== $norm ) {
			$index[ (int) $row->ID ] = $norm;
		}
	}
	set_transient( 'lis_events_listing_titles', $index, 12 * HOUR_IN_SECONDS );
	return $index;
}

function lis_events_flush_listing_title_index( $new_status = '', $old_status = '', $post = null ) {
	if ( $post && 'lis_listing' !== $post->post_type ) {
		return;
	}
	delete_transient( 'lis_events_listing_titles' );
}
add_action( 'transition_post_status', 'lis_events_flush_listing_title_index', 10, 3 );
add_action( 'save_post_lis_listing', function () {
	delete_transient( 'lis_events_listing_titles' );
} );

/**
 * Loose venue → listing match. Exact normalized title wins; otherwise the
 * longest listing title that appears in the venue name as whole words
 * ("barrel 33" inside "barrel 33 sandpoint"). One-word titles that are just a
 * place name (filter lis_events_venue_match_stopwords) and titles under 4
 * characters never match by containment, so a listing called "Sandpoint"
 * can't claim every venue in town.
 */
function lis_events_match_venue_listing( $venue ) {
	$norm = lis_events_normalize_venue_name( $venue );
	if ( '' === $norm ) {
		return 0;
	}
	$index = lis_events_listing_title_index();

	$exact = array_search( $norm, $index, true );
	if ( false !== $exact ) {
		return (int) $exact;
	}

	$stop = (array) apply_filters( 'lis_events_venue_match_stopwords', [
		'sandpoint', 'ponderay', 'dover', 'sagle', 'kootenai', 'hope', 'clark fork',
		'priest river', 'bonner county', 'north idaho', 'idaho', 'downtown',
	] );

	$best = 0;
	$best_len = 0;
	$haystack = ' ' . $norm . ' ';
	foreach ( $index as $id => $title ) {
		$len = strlen( $title );
		if ( $len < 4 || $len <= $best_len || in_array( $title, $stop, true ) ) {
			continue;
		}
		if ( false !== strpos( $haystack, ' ' . $title . ' ' ) ) {
			$best     = (int) $id;
			$best_len = $len;
		}
	}
	return $best;
}

/**
 * No Jetpack Related Posts on single events (v1.9.1). Jetpack (third-party)
 * picks "Similar posts" by text and publish date, with no notion of an event's
 * start date, so the block showed past events and repeats of the same event.
 * It can't be limited to upcoming events, so it's switched off here through
 * Jetpack's own filter. Posts and other post types keep it.
 */
function lis_events_disable_jetpack_related_posts( $enabled ) {
	return is_singular( 'lis_event' ) ? false : $enabled;
}
add_filter( 'jetpack_relatedposts_filter_enabled_for_request', 'lis_events_disable_jetpack_related_posts' );

/**
 * Google Calendar "add event" URL for a serialized event payload (v1.9.0).
 * All-day events use the date-only form with an exclusive end date.
 */
function lis_events_google_calendar_url( $ev ) {
	$start = (int) ( $ev['start_unix'] ?? 0 );
	if ( ! $start ) {
		return '';
	}
	$end = (int) ( $ev['end_unix'] ?? 0 );
	if ( $end <= $start ) {
		$end = $start + HOUR_IN_SECONDS;
	}

	if ( ! empty( $ev['all_day'] ) && ! empty( $ev['start_date'] ) ) {
		$end_day = gmdate( 'Ymd', strtotime( ( $ev['end_date'] ?: $ev['start_date'] ) . ' 12:00:00 UTC' ) + DAY_IN_SECONDS );
		$dates   = str_replace( '-', '', $ev['start_date'] ) . '/' . $end_day;
	} else {
		$dates = gmdate( 'Ymd\THis\Z', $start ) . '/' . gmdate( 'Ymd\THis\Z', $end );
	}

	$details = trim( ( $ev['description'] ?? '' ) . "\n\n" . ( $ev['permalink'] ?? '' ) );
	$where   = implode( ', ', array_filter( [ $ev['venue'] ?? '', $ev['address'] ?? '' ] ) );

	return 'https://calendar.google.com/calendar/render?action=TEMPLATE'
		. '&text=' . rawurlencode( $ev['title'] ?? '' )
		. '&dates=' . $dates
		. '&details=' . rawurlencode( $details )
		. '&location=' . rawurlencode( $where );
}

/**
 * Human-readable recurrence summary for display on the single-event page.
 * Returns '' for non-recurring events.
 */
function lis_events_recurrence_summary( $post_id ) {
	$type = get_post_meta( $post_id, '_lis_recurrence_type', true );
	if ( ! $type || $type === 'none' ) {
		return '';
	}

	$data = json_decode( (string) get_post_meta( $post_id, '_lis_recurrence_data', true ), true );
	if ( ! is_array( $data ) ) {
		return '';
	}

	// Y-m-d parses as UTC midnight, which wp_date() shows as the day before in
	// Pacific time; noon UTC is the same calendar day everywhere in the US.
	if ( $type === 'weekly_pattern' ) {
		$labels   = lis_events_recurrence_weekday_labels();
		$weekdays = isset( $data['weekdays'] ) && is_array( $data['weekdays'] ) ? $data['weekdays'] : [];

		$names = [];
		foreach ( $weekdays as $code ) {
			if ( isset( $labels[ $code ] ) ) {
				$names[] = $labels[ $code ];
			}
		}
		if ( ! $names ) {
			return '';
		}

		$summary = 7 === count( array_unique( $names ) ) ? 'Daily' : 'Repeats ' . implode( ', ', $names );

		if ( ! empty( $data['indefinite'] ) ) {
			// Ongoing series — there is no end date to show, so anchor it to the start.
			$from = ! empty( $data['range_start'] ) ? strtotime( $data['range_start'] . ' 12:00' ) : 0;
			$summary .= $from
				? ' · ongoing from ' . wp_date( 'M j, Y', $from )
				: ' · ongoing';
		} elseif ( ! empty( $data['range_start'] ) && ! empty( $data['range_end'] ) ) {
			$from = strtotime( $data['range_start'] . ' 12:00' );
			$to   = strtotime( $data['range_end'] . ' 12:00' );
			if ( $from && $to ) {
				$summary .= ' · ' . wp_date( 'M j', $from ) . ' – ' . wp_date( 'M j, Y', $to );
			}
		}

		if ( ! empty( $data['exclusions'] ) && is_array( $data['exclusions'] ) ) {
			$skips = [];
			foreach ( $data['exclusions'] as $iso ) {
				$ts = strtotime( $iso . ' 12:00' );
				if ( $ts ) {
					$skips[] = wp_date( 'M j', $ts );
				}
			}
			if ( $skips ) {
				$summary .= ' (no event ' . implode( ', ', $skips ) . ')';
			}
		}

		return $summary;
	}

	if ( $type === 'date_list' ) {
		// "Multi-day event" (v0.15.0): each entry is either an object carrying its
		// own start_time/end_time, or (pre-v0.15.0 saves) a plain 'YYYY-MM-DD'
		// string with no per-date time. Produces e.g.
		// "Aug 8: 9:00 am–5:00 pm · Aug 9: 9:00 am–4:00 pm" when times are set, or
		// just "Aug 8, Aug 9" when they aren't.
		//
		// No "Also on" prefix: the master's own start_date is excluded from the
		// main calendar query once recurrence_type is set (see
		// lis_events_query_range() in calendar.php), so these dates are the WHOLE
		// event, not something happening "also" alongside a separately-rendered
		// primary occurrence.
		$dates = isset( $data['dates'] ) && is_array( $data['dates'] ) ? $data['dates'] : [];
		$out   = [];
		foreach ( $dates as $entry ) {
			if ( is_array( $entry ) ) {
				$iso   = $entry['date'] ?? '';
				$start = $entry['start_time'] ?? '';
				$end   = $entry['end_time'] ?? '';
			} else {
				$iso   = (string) $entry;
				$start = '';
				$end   = '';
			}
			$ts = strtotime( $iso . ' 12:00' );
			if ( ! $ts ) {
				continue;
			}

			$label = wp_date( 'M j', $ts );
			// Times are wall-clock in the site's zone; strtotime() would read them as UTC.
			$fmt_time = function ( $time ) use ( $iso ) {
				$dt = $time ? date_create( $iso . ' ' . $time, wp_timezone() ) : false;
				return $dt ? $dt->format( 'g:i a' ) : '';
			};
			$start_label = $fmt_time( $start );
			if ( '' !== $start_label ) {
				$label    .= ': ' . $start_label;
				$end_label = $fmt_time( $end );
				if ( '' !== $end_label ) {
					$label .= '–' . $end_label;
				}
			}
			$out[] = $label;
		}
		if ( ! $out ) {
			return '';
		}
		return implode( ' · ', $out );
	}

	return '';
}
