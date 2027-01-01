<?php
/**
 * Branded share images (v1.14.0, idea 12).
 *
 * An event with no featured image gets a 1200×630 PNG for Facebook/X/iMessage
 * previews: green card, date line, the title, venue and time. Drawn with GD
 * and the bundled Inter Bold (SIL OFL, assets/fonts/OFL.txt), saved under
 * uploads/lis-events-share/ and named by a hash of what's on it, so an edit
 * makes a new file. Events with their own image keep it. Without GD/FreeType
 * nothing changes. Filter: lis_events_share_image_enabled.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_events_share_image_supported() {
	return function_exists( 'imagecreatetruecolor' ) && function_exists( 'imagettftext' ) && function_exists( 'imagepng' );
}

/** Wrap $text to $max_w pixels; returns lines. */
function lis_events_share_wrap( $text, $font, $size, $max_w ) {
	$words = preg_split( '/\s+/u', trim( $text ) );
	$lines = [];
	$line  = '';
	foreach ( $words as $word ) {
		$try = '' === $line ? $word : $line . ' ' . $word;
		$box = imagettfbbox( $size, 0, $font, $try );
		if ( $box && ( $box[2] - $box[0] ) > $max_w && '' !== $line ) {
			$lines[] = $line;
			$line    = $word;
		} else {
			$line = $try;
		}
	}
	if ( '' !== $line ) {
		$lines[] = $line;
	}
	return $lines;
}

/** Text lines for an event's card: [ date, title, details ]. */
function lis_events_share_text( $post_id ) {
	$ev    = lis_events_serialize_event( $post_id );
	$tz    = wp_timezone();
	$start = ( new DateTime( '@' . (int) $ev['start_unix'] ) )->setTimezone( $tz );
	$date  = ! empty( $ev['recurrence_summary'] ) ? $ev['recurrence_summary'] : $start->format( 'l, F j' );
	$time  = '';
	if ( ! empty( $ev['all_day'] ) ) {
		$time = 'All day';
	} elseif ( empty( $ev['time_tbd'] ) ) {
		$time = str_replace( ':00', '', $start->format( 'g:i a' ) );
	}
	$details = trim( implode( ' · ', array_filter( [ isset( $ev['venue'] ) ? $ev['venue'] : '', $time ] ) ) );
	return [ (string) $date, lis_events_decode_entities( get_the_title( $post_id ) ), lis_events_decode_entities( $details ) ];
}

/** URL of the event's share PNG (drawn on first use), or ''. */
function lis_events_share_image_url( $post_id ) {
	if ( ! apply_filters( 'lis_events_share_image_enabled', true, $post_id ) || ! lis_events_share_image_supported() || has_post_thumbnail( $post_id ) ) {
		return '';
	}
	$font = LIS_EVENTS_PATH . 'assets/fonts/Inter-Bold.ttf';
	if ( ! is_readable( $font ) ) {
		return '';
	}
	list( $date, $title, $details ) = lis_events_share_text( $post_id );
	$site    = lis_events_decode_entities( get_bloginfo( 'name' ) );
	$uploads = wp_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return '';
	}
	$name = (int) $post_id . '-' . substr( md5( implode( '|', [ $date, $title, $details, $site, '1' ] ) ), 0, 10 ) . '.png';
	$dir  = trailingslashit( $uploads['basedir'] ) . 'lis-events-share';
	$file = $dir . '/' . $name;
	$url  = trailingslashit( $uploads['baseurl'] ) . 'lis-events-share/' . $name;
	if ( file_exists( $file ) ) {
		return $url;
	}
	if ( ! wp_mkdir_p( $dir ) ) {
		return '';
	}
	// Old versions of this event's card.
	foreach ( (array) glob( $dir . '/' . (int) $post_id . '-*.png' ) as $old ) {
		wp_delete_file( $old );
	}

	$w   = 1200;
	$h   = 630;
	$pad = 80;
	$img = imagecreatetruecolor( $w, $h );
	$bg  = imagecolorallocate( $img, 0x2C, 0x52, 0x40 );
	$ink = imagecolorallocate( $img, 0xFF, 0xFF, 0xFF );
	$sub = imagecolorallocate( $img, 0xD9, 0xE4, 0xDC );
	$acc = imagecolorallocate( $img, 0xF2, 0xE9, 0xD8 );
	imagefilledrectangle( $img, 0, 0, $w, $h, $bg );
	imagefilledrectangle( $img, 0, $h - 14, $w, $h, $acc );

	$max_w = $w - 2 * $pad;
	$size  = 66;
	$lines = lis_events_share_wrap( $title, $font, $size, $max_w );
	while ( count( $lines ) > 3 && $size > 40 ) {
		$size -= 6;
		$lines = lis_events_share_wrap( $title, $font, $size, $max_w );
	}
	if ( count( $lines ) > 3 ) {
		$lines    = array_slice( $lines, 0, 3 );
		$lines[2] = rtrim( $lines[2], ' .,;:' ) . '…';
	}

	imagettftext( $img, 30, 0, $pad, $pad + 30, $acc, $font, $date );
	$y = $pad + 30 + 40 + $size;
	foreach ( $lines as $line ) {
		imagettftext( $img, $size, 0, $pad, $y, $ink, $font, $line );
		$y += (int) round( $size * 1.25 );
	}
	if ( '' !== $details ) {
		$d = lis_events_share_wrap( $details, $font, 30, $max_w );
		imagettftext( $img, 30, 0, $pad, $y + 14, $sub, $font, $d[0] . ( count( $d ) > 1 ? '…' : '' ) );
	}
	imagettftext( $img, 26, 0, $pad, $h - $pad + 20, $sub, $font, $site );

	$ok = imagepng( $img, $file, 6 );
	return $ok ? $url : '';
}

// SEOPress og:image / twitter:image on event pages without their own image.
add_action( 'wp', function () {
	if ( ! is_singular( 'lis_event' ) ) {
		return;
	}
	$post_id = get_queried_object_id();
	$swap    = function ( $html ) use ( $post_id ) {
		$img = lis_events_share_image_url( $post_id );
		if ( ! $img ) {
			return $html;
		}
		$is_twitter = 'seopress_social_twitter_card_thumb' === current_filter();
		if ( is_string( $html ) && preg_match( '/content="(https?:[^"]+)"/', $html, $m ) ) {
			$html = str_replace( $m[1], esc_url( $img ), $html );
			$html = preg_replace( '/<meta[^>]+(?:og:image:(?:width|height|alt)|twitter:image:alt)[^>]*>\s*/', '', $html );
		} else {
			$html = $is_twitter ? '<meta name="twitter:image" content="' . esc_url( $img ) . '">' . "\n" : '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";
		}
		if ( ! $is_twitter ) {
			$html .= '<meta property="og:image:width" content="1200">' . "\n" . '<meta property="og:image:height" content="630">' . "\n";
		}
		return $html;
	};
	add_filter( 'seopress_social_og_thumb', $swap, 99 );
	add_filter( 'seopress_social_twitter_card_thumb', $swap, 99 );
} );
