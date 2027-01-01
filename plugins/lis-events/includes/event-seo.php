<?php
/**
 * Search fixes for event pages (v1.25.0, site audit 2026-11-23).
 *
 * 1. Ended events leave SEOPress's sitemap. archive.php already adds noindex
 *    through wp_robots 30 days after an event ends, but the site's sitemap is
 *    SEOPress's /sitemaps.xml, and SEOPress printed its own "index" robots tag
 *    beside WordPress's "noindex". Setting SEOPress's own "noindex" post meta
 *    fixes both: its robots tag says noindex and its sitemap drops the page.
 *    We only touch events we marked ourselves (_lis_auto_noindex), so a
 *    noindex set by hand in SEOPress is never undone. Synced daily and on save.
 * 2. Full Event schema printed by the plugin: next date for a series, venue
 *    address (or the linked venue listing's), image (photo or share card),
 *    organizer, and an offer when there's a price, ticket link or Free tag.
 *    Turn off with the lis_events_event_schema filter.
 * 3. A meta description for events without one of their own in SEOPress:
 *    "<date> · <time> at <venue>. <first sentence>", about 155 characters.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- 1. Ended events: SEOPress noindex + sitemap ---------- */

/** Should this event be kept out of search right now? */
function lis_events_seo_should_noindex( $post_id ) {
	$days = function_exists( 'lis_events_noindex_after_days' ) ? lis_events_noindex_after_days() : 0;
	if ( ! $days || ! function_exists( 'lis_events_ended_at' ) ) {
		return false;
	}
	$ended = lis_events_ended_at( $post_id );
	return $ended && $ended < time() - $days * DAY_IN_SECONDS;
}

/** Set or clear SEOPress's noindex for one event. Returns 1 if it changed. */
function lis_events_seo_sync_noindex( $post_id ) {
	$should = lis_events_seo_should_noindex( $post_id );
	$cur    = (string) get_post_meta( $post_id, '_seopress_robots_index', true );
	$auto   = (bool) get_post_meta( $post_id, '_lis_auto_noindex', true );
	if ( $should && 'yes' !== $cur ) {
		update_post_meta( $post_id, '_seopress_robots_index', 'yes' );
		update_post_meta( $post_id, '_lis_auto_noindex', 1 );
		return 1;
	}
	if ( ! $should && $auto ) {
		// A series that got new dates, or an event whose dates were moved.
		delete_post_meta( $post_id, '_seopress_robots_index' );
		delete_post_meta( $post_id, '_lis_auto_noindex' );
		return 1;
	}
	return 0;
}

function lis_events_seo_sync_all() {
	$ids = get_posts( [
		'post_type'      => 'lis_event',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	] );
	$changed = 0;
	foreach ( $ids as $id ) {
		$changed += lis_events_seo_sync_noindex( (int) $id );
	}
	update_option( 'lis_events_seo_synced', [ 'time' => time(), 'version' => LIS_EVENTS_VERSION, 'changed' => $changed ], false );
	return $changed;
}
add_action( 'lis_events_seo_daily', 'lis_events_seo_sync_all' );

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'lis_events_seo_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'lis_events_seo_daily' );
	}
	// First run right after an update, so the backlog clears without waiting a day.
	$synced = get_option( 'lis_events_seo_synced' );
	if ( ( ! is_array( $synced ) || ( $synced['version'] ?? '' ) !== LIS_EVENTS_VERSION ) && ! wp_next_scheduled( 'lis_events_seo_once' ) ) {
		wp_schedule_single_event( time(), 'lis_events_seo_once' );
	}
} );
add_action( 'lis_events_seo_once', 'lis_events_seo_sync_all' );

// After archive/meta code has stored the new timestamps.
add_action( 'save_post_lis_event', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	lis_events_seo_sync_noindex( $post_id );
}, 50 );

/* ---------- 2. Event schema ---------- */

/** "4203 N. Boyer Rd, Sandpoint, ID 83864" → PostalAddress parts. */
function lis_events_seo_postal_address( $address ) {
	$address = trim( preg_replace( '/\s+/u', ' ', str_replace( [ "\r", "\n" ], ', ', (string) $address ) ) );
	$out     = [ '@type' => 'PostalAddress' ];
	$bits    = array_values( array_filter( array_map( 'trim', explode( ',', $address ) ) ) );
	$n       = count( $bits );
	$state_i = -1;
	for ( $i = $n - 1; $i >= 0; $i-- ) {
		if ( preg_match( '/^(ID|Idaho|MT|Montana|WA|Washington)\b\s*(\d{5})?/i', $bits[ $i ], $m ) ) {
			$state_i = $i;
			$map     = [ 'idaho' => 'ID', 'montana' => 'MT', 'washington' => 'WA' ];
			$st      = strtolower( $m[1] );
			$out['addressRegion'] = $map[ $st ] ?? strtoupper( $m[1] );
			if ( ! empty( $m[2] ) ) {
				$out['postalCode'] = $m[2];
			}
			break;
		}
	}
	if ( $state_i > 0 ) {
		$out['addressLocality'] = $bits[ $state_i - 1 ];
		if ( $state_i > 1 ) {
			$out['streetAddress'] = implode( ', ', array_slice( $bits, 0, $state_i - 1 ) );
		}
	} elseif ( $n >= 2 ) {
		$out['streetAddress']   = $bits[0];
		$out['addressLocality'] = $bits[1];
	} elseif ( 1 === $n ) {
		$out['streetAddress'] = $bits[0];
	}
	if ( empty( $out['addressRegion'] ) ) {
		$out['addressRegion'] = 'ID';
	}
	if ( empty( $out['addressLocality'] ) ) {
		$out['addressLocality'] = 'Sandpoint';
	}
	$out['addressCountry'] = 'US';
	return $out;
}

/** Next (or last) start/end for the event, for schema and the description. */
function lis_events_seo_dates( $post_id ) {
	$start = (int) get_post_meta( $post_id, '_lis_start_unix', true );
	$end   = (int) get_post_meta( $post_id, '_lis_end_unix', true );
	$type  = (string) get_post_meta( $post_id, '_lis_recurrence_type', true );
	if ( in_array( $type, [ 'weekly_pattern', 'date_list' ], true ) && function_exists( 'lis_events_expand_recurrence' ) ) {
		$now  = time();
		$next = lis_events_expand_recurrence( $post_id, $now, $now + 400 * DAY_IN_SECONDS );
		if ( ! $next ) {
			$past = lis_events_expand_recurrence( $post_id, $now - YEAR_IN_SECONDS, $now );
			$next = $past ? [ end( $past ) ] : [];
		}
		if ( $next ) {
			usort( $next, function ( $a, $b ) { return (int) $a['start_unix'] - (int) $b['start_unix']; } );
			$start = (int) $next[0]['start_unix'];
			$end   = (int) $next[0]['end_unix'];
		}
	}
	return [ $start, $end ];
}

function lis_events_seo_venue( $post_id ) {
	$name    = lis_events_decode_entities( (string) get_post_meta( $post_id, '_lis_location_name', true ) );
	$address = lis_events_decode_entities( (string) get_post_meta( $post_id, '_lis_location_address', true ) );
	// Honours the per-event override (negative = no listing) and the loose name match.
	$listing = function_exists( 'lis_events_find_venue_listing_id' ) ? (int) lis_events_find_venue_listing_id( $name, $post_id ) : 0;
	if ( '' === trim( $address ) && $listing ) {
		$address = (string) get_post_meta( $listing, '_lis_listing_address', true );
	}
	if ( '' === trim( $name ) && $listing ) {
		$name = lis_events_decode_entities( get_the_title( $listing ) );
	}
	return [ trim( $name ), trim( $address ), $listing ];
}

/** Whether the venue is the internet: "Online", "Virtual", "Zoom", "Livestream", "Webinar", or a web address. */
function lis_events_seo_is_online( $venue, $address ) {
	$venue = strtolower( trim( (string) $venue ) );
	if ( '' !== trim( (string) $address ) && ! preg_match( '#^https?://#i', trim( (string) $address ) ) ) {
		return false;
	}
	return (bool) preg_match( '#^(?:online|virtual|zoom|livestream|live stream|webinar|online event|virtual event)$|^https?://#', $venue );
}

function lis_events_event_jsonld( $post_id ) {
	list( $start, $end ) = lis_events_seo_dates( $post_id );
	if ( ! $start ) {
		return [];
	}
	$tz      = wp_timezone();
	$all_day = (bool) get_post_meta( $post_id, '_lis_all_day', true );
	$tbd     = function_exists( 'lis_events_is_time_tbd' ) && lis_events_is_time_tbd( $start, $end, $all_day );
	$fmt     = ( $all_day || $tbd ) ? 'Y-m-d' : 'c';
	$date    = function ( $unix ) use ( $tz, $fmt ) {
		return ( new DateTime( '@' . (int) $unix ) )->setTimezone( $tz )->format( $fmt );
	};

	$post = get_post( $post_id );
	$text = $post ? ( $post->post_excerpt ?: $post->post_content ) : '';
	if ( function_exists( 'lis_events_strip_source_lines' ) ) {
		$text = lis_events_strip_source_lines( $text );
	}
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) $text ) ) ) );

	$ld = [
		'@context'            => 'https://schema.org',
		'@type'               => 'Event',
		'name'                => lis_events_decode_entities( get_the_title( $post_id ) ),
		'url'                 => get_permalink( $post_id ),
		'startDate'           => $date( $start ),
		'endDate'             => $date( $end ?: $start ),
		'eventStatus'         => 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
	];
	if ( '' !== $text ) {
		$ld['description'] = html_entity_decode( wp_trim_words( $text, 60, '…' ), ENT_QUOTES, 'UTF-8' );
	}

	// Google needs a location on every Event (SEO audit 2026-12-23, F5). An
	// online event ("Online", "Zoom", a web address as the venue) gets a
	// VirtualLocation; one with no venue at all gets the town it's listed in.
	list( $venue, $address, $listing ) = lis_events_seo_venue( $post_id );
	if ( lis_events_seo_is_online( $venue, $address ) ) {
		$link                       = (string) get_post_meta( $post_id, '_lis_event_url', true );
		$ld['eventAttendanceMode']  = 'https://schema.org/OnlineEventAttendanceMode';
		$ld['location']             = [ '@type' => 'VirtualLocation', 'url' => $link ?: get_permalink( $post_id ) ];
	} elseif ( $venue || $address ) {
		$place = [ '@type' => 'Place', 'name' => $venue ?: $address, 'address' => lis_events_seo_postal_address( $address ) ];
		if ( $listing && 'publish' === get_post_status( $listing ) ) {
			$place['url'] = get_permalink( $listing );
		}
		$ld['location'] = $place;
	} else {
		$town           = lis_events_category_place();
		$ld['location'] = [
			'@type'   => 'Place',
			'name'    => $town . ', Idaho',
			'address' => [ '@type' => 'PostalAddress', 'addressLocality' => $town, 'addressRegion' => 'ID', 'addressCountry' => 'US' ],
		];
	}

	$images = [];
	if ( has_post_thumbnail( $post_id ) ) {
		$src = wp_get_attachment_image_url( get_post_thumbnail_id( $post_id ), 'full' );
		if ( $src ) {
			$images[] = $src;
		}
	} elseif ( function_exists( 'lis_events_share_image_url' ) ) {
		$src = lis_events_share_image_url( $post_id );
		if ( $src ) {
			$images[] = $src;
		}
	}
	if ( $images ) {
		$ld['image'] = $images;
	}

	$org = lis_events_decode_entities( (string) get_post_meta( $post_id, '_lis_organizer_name', true ) );
	if ( '' !== trim( $org ) ) {
		$ld['organizer'] = [ '@type' => 'Organization', 'name' => trim( $org ) ];
		$org_url         = (string) get_post_meta( $post_id, '_lis_event_url', true );
		if ( $org_url ) {
			$ld['organizer']['url'] = $org_url;
		}
	}

	$price  = (string) get_post_meta( $post_id, '_lis_price', true );
	$ticket = (string) get_post_meta( $post_id, '_lis_ticket_url', true );
	$attrs  = function_exists( 'lis_events_get_event_attributes' ) ? (array) lis_events_get_event_attributes( $post_id ) : [];
	$free   = in_array( 'free', $attrs, true ) || ( function_exists( 'lis_events_price_is_free' ) && lis_events_price_is_free( $price ) );
	$amount = null;
	if ( $free ) {
		$amount = '0';
	} elseif ( preg_match( '/\$\s*(\d+(?:\.\d{1,2})?)/', $price, $m ) || preg_match( '/^\s*(\d+(?:\.\d{1,2})?)\s*$/', $price, $m ) ) {
		$amount = $m[1];
	}
	if ( null !== $amount || $ticket ) {
		$offer = [
			'@type'        => 'Offer',
			'url'          => $ticket ?: get_permalink( $post_id ),
			'availability' => 'https://schema.org/InStock',
		];
		if ( null !== $amount ) {
			$offer['price']         = $amount;
			$offer['priceCurrency'] = 'USD';
		}
		$ld['offers'] = $offer;
	}

	return (array) apply_filters( 'lis_events_event_jsonld', $ld, $post_id );
}

add_action( 'wp_head', function () {
	if ( ! is_singular( 'lis_event' ) || ! apply_filters( 'lis_events_event_schema', true ) ) {
		return;
	}
	$ld = lis_events_event_jsonld( get_queried_object_id() );
	if ( $ld ) {
		echo '<script type="application/ld+json" class="lis-event-schema">' . wp_json_encode( $ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON.
	}
}, 20 );

/* ---------- 3. Meta description ---------- */

function lis_events_event_meta_desc( $post_id ) {
	static $cache = [];
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	// "Saturday, November 21, 10 am at Bonner County Fairgrounds." / "Repeats Monday, 7 pm at …"
	list( $start, $end ) = lis_events_seo_dates( $post_id );
	$summary = function_exists( 'lis_events_recurrence_summary' ) ? lis_events_recurrence_summary( $post_id ) : '';
	$all_day = (bool) get_post_meta( $post_id, '_lis_all_day', true );
	$when    = $summary ? $summary : ( $start ? wp_date( 'l, F j', $start ) : '' );
	$time    = '';
	// A date list's summary already carries each date's hours ("Nov 21: 10:00 am–4:00 pm · …").
	if ( 'date_list' === (string) get_post_meta( $post_id, '_lis_recurrence_type', true ) && $summary ) {
		$time = '';
	} elseif ( $start && $all_day ) {
		$time = 'all day';
	} elseif ( $start && ! ( function_exists( 'lis_events_is_time_tbd' ) && lis_events_is_time_tbd( $start, $end, $all_day ) ) ) {
		$time = str_replace( ':00', '', wp_date( 'g:i a', $start ) );
	}
	list( $venue ) = lis_events_seo_venue( $post_id );
	$lead = trim( $when . ( $time ? ', ' . $time : '' ) . ( $venue ? ' at ' . $venue : '' ) );
	if ( $lead && ! preg_match( '/[.!?]$/', $lead ) ) {
		$lead .= '.';
	}
	$post = get_post( $post_id );
	$text = $post ? ( $post->post_excerpt ?: $post->post_content ) : '';
	if ( function_exists( 'lis_events_strip_source_lines' ) ) {
		$text = lis_events_strip_source_lines( $text );
	}
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) $text ) ) ) );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );

	$desc = trim( $lead . ' ' . $text );
	if ( '' === $desc ) {
		$desc = lis_events_decode_entities( get_the_title( $post_id ) ) . ' in Sandpoint, Idaho, on the Living in Sandpoint event calendar.';
	}
	if ( mb_strlen( $desc ) > 158 ) {
		$cut  = mb_substr( $desc, 0, 155 );
		$sp   = mb_strrpos( $cut, ' ' );
		$desc = rtrim( $sp > 100 ? mb_substr( $cut, 0, $sp ) : $cut, " ,.;:-·" ) . '…';
	}
	return $cache[ $post_id ] = $desc;
}

function lis_events_event_meta_applies() {
	if ( ! is_singular( 'lis_event' ) ) {
		return false;
	}
	$id = get_queried_object_id();
	return $id && '' === trim( (string) get_post_meta( $id, '_seopress_titles_desc', true ) );
}

$GLOBALS['lis_events_meta_desc_done'] = false;

// Set once SEOPress calls the filter at all, so the fallback never prints a second tag.
add_filter( 'seopress_titles_desc', function ( $desc ) {
	$GLOBALS['lis_events_meta_desc_done'] = true;
	if ( '' === trim( (string) $desc ) && lis_events_event_meta_applies() ) {
		return lis_events_event_meta_desc( get_queried_object_id() );
	}
	return $desc;
} );

// If SEOPress never asked (or isn't active), print the tags ourselves — never both.
add_action( 'wp_head', function () {
	if ( $GLOBALS['lis_events_meta_desc_done'] || ! lis_events_event_meta_applies() ) {
		return;
	}
	$desc = esc_attr( lis_events_event_meta_desc( get_queried_object_id() ) );
	echo '<meta name="description" content="' . $desc . '" />' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
}, 99 );
