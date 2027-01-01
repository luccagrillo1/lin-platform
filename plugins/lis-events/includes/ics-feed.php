<?php
/**
 * iCal subscribe feeds (v1.12.0, idea 20).
 *
 * /?lis_events_feed=ics             every published event
 * /?lis_events_feed=ics&cat=<slug>  one top-level category (its children too)
 * /?lis_events_feed=ics&tags=free   events carrying a tag (attributes.php)
 *
 * Window: 30 days back to 180 days ahead, weekly series expanded into their
 * dates. Cached per URL for an hour (transient), cleared when an event is
 * saved. The calendar shows "Subscribe" links (webcal:// + Google Calendar).
 * Filter: lis_events_ics_feed_events.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_events_ics_feed_url( $cat = '', $tags = '' ) {
	$args = [ 'lis_events_feed' => 'ics' ];
	if ( $cat ) {
		$args['cat'] = sanitize_title( $cat );
	}
	if ( $tags ) {
		$args['tags'] = lis_events_sanitize_attributes( $tags );
	}
	return add_query_arg( $args, home_url( '/' ) );
}

/** RFC 5545 text escaping. */
function lis_events_ics_escape( $text ) {
	$text = wp_strip_all_tags( lis_events_decode_entities( (string) $text ) );
	$text = str_replace( [ '\\', ';', ',', "\r\n", "\n", "\r" ], [ '\\\\', '\;', '\,', '\n', '\n', '' ], $text );
	return $text;
}

/** Fold a content line at 75 octets without splitting a UTF-8 character. */
function lis_events_ics_fold( $line ) {
	$out = '';
	while ( strlen( $line ) > 75 ) {
		$cut = 75;
		while ( $cut > 0 && ( ord( $line[ $cut ] ) & 0xC0 ) === 0x80 ) {
			$cut--;
		}
		$out .= substr( $line, 0, $cut ) . "\r\n ";
		$line = substr( $line, $cut );
	}
	return $out . $line . "\r\n";
}

function lis_events_ics_feed_body( $cat, $tags ) {
	$now    = time();
	$range  = lis_events_query_range( $now - 30 * DAY_IN_SECONDS, $now + 180 * DAY_IN_SECONDS );
	$events = (array) $range['events'];

	$cat_term = $cat ? get_term_by( 'slug', $cat, 'lis_event_category' ) : null;
	$want     = $tags ? explode( ',', $tags ) : [];

	$events = array_filter( $events, function ( $ev ) use ( $cat_term, $want ) {
		if ( $cat_term && ! in_array( (int) $cat_term->term_id, array_map( 'intval', (array) $ev['parent_categories'] ), true ) ) {
			$direct = wp_list_pluck( (array) $ev['categories'], 'id' );
			if ( ! in_array( (int) $cat_term->term_id, array_map( 'intval', $direct ), true ) ) {
				return false;
			}
		}
		foreach ( $want as $tag ) {
			if ( ! in_array( $tag, (array) ( $ev['attributes'] ?? [] ), true ) ) {
				return false;
			}
		}
		return true;
	} );
	$events = apply_filters( 'lis_events_ics_feed_events', $events, $cat, $tags );

	$name = get_bloginfo( 'name' ) . ' events' . ( $cat_term ? ': ' . lis_events_decode_entities( $cat_term->name ) : '' );
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$tz   = wp_timezone();

	$out  = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//LIS Events//" . LIS_EVENTS_VERSION . "//EN\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n";
	$out .= lis_events_ics_fold( 'X-WR-CALNAME:' . lis_events_ics_escape( $name ) );
	$out .= 'X-WR-TIMEZONE:' . $tz->getName() . "\r\nREFRESH-INTERVAL;VALUE=DURATION:PT6H\r\nX-PUBLISHED-TTL:PT6H\r\n";
	$stamp = gmdate( 'Ymd\THis\Z' );

	foreach ( $events as $ev ) {
		$start = (int) $ev['start_unix'];
		$end   = max( $start, (int) $ev['end_unix'] );
		$out  .= "BEGIN:VEVENT\r\n";
		$out  .= 'UID:lis-event-' . preg_replace( '/[^0-9a-z-]/i', '', (string) $ev['id'] ) . '@' . $host . "\r\n";
		$out  .= 'DTSTAMP:' . $stamp . "\r\n";
		if ( ! empty( $ev['all_day'] ) ) {
			$s    = ( new DateTime( '@' . $start ) )->setTimezone( $tz );
			$e    = ( new DateTime( '@' . $end ) )->setTimezone( $tz )->modify( '+1 day' );
			$out .= 'DTSTART;VALUE=DATE:' . $s->format( 'Ymd' ) . "\r\nDTEND;VALUE=DATE:" . $e->format( 'Ymd' ) . "\r\n";
		} else {
			$out .= 'DTSTART:' . gmdate( 'Ymd\THis\Z', $start ) . "\r\nDTEND:" . gmdate( 'Ymd\THis\Z', $end > $start ? $end : $start + HOUR_IN_SECONDS ) . "\r\n";
		}
		$out .= lis_events_ics_fold( 'SUMMARY:' . lis_events_ics_escape( $ev['title'] ) );
		$where = trim( ( $ev['venue'] ?? '' ) . ( ! empty( $ev['address'] ) ? ', ' . $ev['address'] : '' ), ', ' );
		if ( $where ) {
			$out .= lis_events_ics_fold( 'LOCATION:' . lis_events_ics_escape( $where ) );
		}
		$desc = trim( ( ! empty( $ev['price'] ) ? $ev['price'] . "\n" : '' ) . ( $ev['description'] ?? '' ) . "\n" . $ev['permalink'] );
		$out .= lis_events_ics_fold( 'DESCRIPTION:' . lis_events_ics_escape( $desc ) );
		$out .= lis_events_ics_fold( 'URL:' . esc_url_raw( $ev['permalink'] ) );
		$out .= "END:VEVENT\r\n";
	}
	return $out . "END:VCALENDAR\r\n";
}

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['lis_events_feed'] ) || 'ics' !== $_GET['lis_events_feed'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$cat  = isset( $_GET['cat'] ) ? sanitize_title( wp_unslash( $_GET['cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$tags = isset( $_GET['tags'] ) ? lis_events_sanitize_attributes( wp_unslash( $_GET['tags'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$key  = 'lis_ev_ics_' . md5( $cat . '|' . $tags . '|' . LIS_EVENTS_VERSION . '|' . get_option( 'lis_events_ics_gen', 0 ) );
	$body = get_transient( $key );
	if ( false === $body ) {
		$body = lis_events_ics_feed_body( $cat, $tags );
		set_transient( $key, $body, HOUR_IN_SECONDS );
	}
	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: inline; filename="sandpoint-events' . ( $cat ? '-' . $cat : '' ) . '.ics"' );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- iCalendar text, escaped per RFC 5545 above.
	exit;
}, 1 );

// Any event change starts a new cache generation.
add_action( 'save_post_lis_event', function () {
	update_option( 'lis_events_ics_gen', time(), false );
} );
