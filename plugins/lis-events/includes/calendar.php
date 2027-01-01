<?php
/**
 * Calendar view: shortcode + REST endpoint.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_events_calendar_shortcode( $atts ) {
	$atts = shortcode_atts( [
		'submit_url' => '',
	], $atts, 'lis_events_calendar' );

	$submit_url = $atts['submit_url']
		? esc_url( $atts['submit_url'] )
		: lis_events_find_submit_page_url();

	$tz       = new DateTimeZone( 'America/Los_Angeles' );
	$now      = new DateTime( 'now', $tz );
	$month    = (int) $now->format( 'n' );
	$year     = (int) $now->format( 'Y' );

	$range_start = ( new DateTime( "$year-$month-01 00:00:00", $tz ) )->modify( '-1 month' );
	$range_end   = ( new DateTime( "$year-$month-01 00:00:00", $tz ) )->modify( '+2 months' )->modify( '-1 second' );

	$initial_data = lis_events_query_range( $range_start->getTimestamp(), $range_end->getTimestamp() );

	// Server-rendered Upcoming Events (v1.8.0, audit E1/B12) so the list is in the
	// raw HTML for crawlers and no-JS visitors. calendar.js replaces it on init.
	$upcoming      = lis_events_upcoming_from( $initial_data['events'], $now );
	$upcoming_html = '';
	foreach ( $upcoming as $upcoming_ev ) {
		$upcoming_html .= lis_events_render_upcoming_row( $upcoming_ev, $now );
	}

	ob_start();
	include LIS_EVENTS_PATH . 'templates/calendar.php';
	$html = ob_get_clean();

	$data = [
		'initial_events'     => $initial_data['events'],
		'initial_categories' => $initial_data['categories'],
		'current_month'      => $month,
		'current_year'       => $year,
		'submit_url'         => $submit_url,
		'rest_url'           => esc_url_raw( rest_url( 'lis-events/v1/range' ) ),
		'palette'            => lis_events_get_color_palette(),
		'attribute_choices'  => lis_events_attribute_choices(),
	];

	$json = wp_json_encode( $data );
	$script = '<script>window.LIS_CALENDAR_DATA = ' . $json . ';</script>';

	return $script . lis_events_calendar_itemlist_jsonld( $upcoming ) . lis_events_render_calendar_hero( $submit_url ) . $html;
}
add_shortcode( 'lis_events_calendar', 'lis_events_calendar_shortcode' );

/** Whether the calendar draws its own Directory-style header (v1.28.0). Filter lis_events_calendar_header → false for the old photo banner. */
function lis_events_calendar_header_on() {
	return (bool) apply_filters( 'lis_events_calendar_header', true );
}

/**
 * The calendar page header (v1.28.0), in the Local Directory / Jobs board
 * style: kicker, big headline, a line, a big search with "Try" chips, and an
 * add-your-event link. On the right, LIS Directory's page sponsor card stack.
 * It replaces the page's photo banner (the first Spectra block, hidden by
 * calendar.css under body.lis-cal-v2), so the page content isn't touched.
 *
 * Without JS the search and chips reload the page with ?q= / ?when=, which the
 * calendar reads. With JS (cal-hero.js) they drive the calendar's own search
 * box and quick-range chips in place, and those are hidden on desktop. Phones
 * keep the calendar's sticky search, so the header drops its search there.
 */
function lis_events_render_calendar_hero( $submit_url ) {
	if ( ! lis_events_calendar_header_on() ) {
		return '';
	}
	$text = apply_filters( 'lis_events_calendar_header_text', array(
		'kicker'   => 'Event Calendar',
		'headline' => 'Get out of<br>the <em>house</em>.',
		'dek'      => 'Live music, markets, trivia nights and the Festival, added by the people putting them on.',
	) );
	$slot = function_exists( 'lis_directory_render_sponsor_slot' ) ? lis_directory_render_sponsor_slot( 'events' ) : '';
	$here = get_permalink();
	$try  = array(
		'today'   => 'Today',
		'weekend' => 'This weekend',
		'week'    => 'Next 7 days',
	);
	wp_enqueue_script( 'lis-events-cal-hero', LIS_EVENTS_URL . 'assets/js/cal-hero.js', [ 'lis-events-calendar' ], LIS_EVENTS_VERSION, true );

	ob_start();
	?>
	<section class="lis-cal-hero<?php echo $slot ? ' has-stack' : ''; ?>" data-lis-cal-hero>
		<div class="lis-cal-hero__copy">
			<p class="lis-cal-hero__kick"><?php echo esc_html( $text['kicker'] ); ?></p>
			<h1 class="lis-cal-hero__h1"><?php echo wp_kses( $text['headline'], [ 'br' => [], 'em' => [] ] ); ?></h1>
			<p class="lis-cal-hero__dek"><?php echo esc_html( $text['dek'] ); ?></p>
			<form class="lis-cal-hero__search" role="search" method="get" action="<?php echo esc_url( $here ); ?>" data-lis-cal-hero-search>
				<label>
					<svg viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="9" cy="9" r="6"/><path d="m13.5 13.5 4 4"/></svg>
					<span class="screen-reader-text">Search events</span>
					<input type="search" name="q" placeholder="Search events (music, trivia, Panida)" autocomplete="off" maxlength="80">
				</label>
				<button type="submit">Search</button>
			</form>
			<p class="lis-cal-hero__try">
				<span>Try</span>
				<?php foreach ( $try as $range => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'when', $range, $here ) ); ?>" data-range="<?php echo esc_attr( $range ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</p>
			<?php if ( $submit_url ) : ?>
				<p class="lis-cal-hero__line">Putting something on? <a href="<?php echo esc_url( $submit_url ); ?>">Add your event free&nbsp;<span aria-hidden="true">&rarr;</span></a></p>
			<?php endif; ?>
		</div>
		<?php if ( $slot ) : ?>
			<div class="lis-cal-hero__side"><?php echo $slot; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by LIS Directory. ?></div>
		<?php endif; ?>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * ItemList schema for the calendar page (v1.21.0, phone audit item 37): the next
 * month's events (up to 30), each pointing at its own event page, which carries the
 * full Event schema. This is Google's "summary page" pattern for lists.
 */
function lis_events_calendar_itemlist_jsonld( $upcoming ) {
	$items = [];
	$seen  = [];
	foreach ( $upcoming as $ev ) {
		$url = $ev['permalink'] ?? '';
		if ( ! $url || isset( $seen[ $url ] ) ) {
			continue;
		}
		$seen[ $url ] = true;
		$items[]      = [
			'@type'    => 'ListItem',
			'position' => count( $items ) + 1,
			'url'      => $url,
			'name'     => $ev['title'],
		];
		if ( count( $items ) >= 30 ) {
			break;
		}
	}
	if ( ! $items ) {
		return '';
	}
	$list = [
		'@context'        => 'https://schema.org',
		'@type'           => 'ItemList',
		'name'            => 'Upcoming events in Sandpoint, Idaho',
		'itemListOrder'   => 'https://schema.org/ItemListOrderAscending',
		'numberOfItems'   => count( $items ),
		'itemListElement' => $items,
	];
	return '<script type="application/ld+json">' . wp_json_encode( $list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
}

/**
 * PHP mirror of upcomingEvents() in calendar.js (v1.8.0, audit E1/B12).
 *
 * Same rules, so the server-rendered list matches what the script draws over it:
 * events starting from today 00:00 Pacific through +31 days, earliest first, and
 * a weekly_pattern series collapsed to its next occurrence (date_list days and
 * ordinary events are never collapsed). No category filter applies — the
 * calendar opens with every category visible. Keep the two in step.
 *
 * @param array    $events Serialized events (lis_events_serialize_event() shape).
 * @param DateTime $now    "Now" in America/Los_Angeles.
 * @return array
 */
function lis_events_upcoming_from( $events, DateTime $now ) {
	$today = clone $now;
	$today->setTime( 0, 0, 0 );
	$from = $today->getTimestamp();
	$to   = $from + 31 * DAY_IN_SECONDS;

	$candidates = array_filter( $events, function ( $ev ) use ( $from, $to ) {
		return $ev['start_unix'] >= $from && $ev['start_unix'] <= $to;
	} );
	usort( $candidates, function ( $a, $b ) {
		return $a['start_unix'] - $b['start_unix'];
	} );

	$seen = [];
	$out  = [];
	foreach ( $candidates as $ev ) {
		$key = ( ! empty( $ev['master_id'] ) && ( $ev['recurrence_type'] ?? '' ) === 'weekly_pattern' )
			? 'm' . $ev['master_id']
			: 'e' . $ev['id'];
		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$out[]        = $ev;
	}
	return $out;
}

/**
 * One collapsed Upcoming Events row — same markup renderSidebarBlock() emits in
 * calendar.js, so the page looks identical before and after the script runs.
 */
function lis_events_render_upcoming_row( $ev, DateTime $now ) {
	$tz    = $now->getTimezone();
	$start = ( new DateTime( '@' . (int) $ev['start_unix'] ) )->setTimezone( $tz );
	$today = new DateTime( $now->format( 'Y-m-d' ), $tz );
	$day   = new DateTime( $start->format( 'Y-m-d' ), $tz );
	$diff  = (int) $today->diff( $day )->format( '%r%a' );

	if ( $diff === 0 ) {
		$date_label = 'Today';
	} elseif ( $diff === 1 ) {
		$date_label = 'Tomorrow';
	} elseif ( $diff > 1 && $diff < 7 ) {
		$date_label = $start->format( 'l' );
	} else {
		$date_label = $start->format( 'M j' );
	}

	if ( ! empty( $ev['all_day'] ) ) {
		$time_label = 'All day';
	} elseif ( ! empty( $ev['time_tbd'] ) ) {
		$time_label = 'Time TBD';
	} else {
		$time_label = strtoupper( str_replace( [ ':00 ', ' ' ], '', $ev['start_time'] ) );
	}

	$color = ! empty( $ev['categories'] ) ? $ev['categories'][0]['color'] : '#777';

	$meta = [];
	if ( $ev['venue'] ) {
		$meta[] = '<span class="lis-sb-venue">' . esc_html( $ev['venue'] ) . '</span>';
	}
	if ( $ev['description'] ) {
		$meta[] = '<span class="lis-sb-desc-inline">' . esc_html( $ev['description'] ) . '</span>';
	}

	$html  = '<article class="lis-sb-event" data-sb-event-id="' . esc_attr( $ev['id'] ) . '">';
	$html .= '<div class="lis-sb-date-badge" style="--lis-ev-cat-color:' . esc_attr( $color ) . '">';
	$html .= '<div class="lis-sb-date-label">' . esc_html( $date_label ) . '</div>';
	$html .= '<div class="lis-sb-date-time">' . esc_html( $time_label ) . '</div>';
	$html .= '</div>';
	$html .= '<div class="lis-sb-body">';
	$html .= '<h4 class="lis-sb-title"><a class="lis-sb-title-link" data-sb-title-link href="' . esc_url( $ev['permalink'] ) . '">' . esc_html( $ev['title'] ) . '</a></h4>';
	if ( $meta ) {
		$html .= '<div class="lis-sb-meta">' . implode( '<span class="lis-sb-meta-sep">·</span>', $meta ) . '</div>';
	}
	$html .= '</div>';
	$html .= '<button type="button" class="lis-sb-ics-btn" data-add-ics="' . esc_attr( $ev['id'] ) . '" aria-label="Add to calendar" title="Add to calendar">';
	$html .= '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
	$html .= '<rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line><line x1="12" y1="13.5" x2="12" y2="19"></line><line x1="9.25" y1="16.25" x2="14.75" y2="16.25"></line>';
	$html .= '</svg></button>';
	$html .= '</article>';
	return $html;
}

/**
 * The public calendar page (v1.9.0) — where "All events" links and where the
 * bare /events/ post-type archive now 301s. Defaults to the page at
 * /services/event-calendar/; override with the lis_events_calendar_page_url
 * filter if the calendar moves.
 */
function lis_events_calendar_page_url() {
	static $cached = null;
	if ( null === $cached ) {
		$page   = get_page_by_path( 'services/event-calendar' );
		$cached = $page ? get_permalink( $page ) : home_url( '/services/event-calendar/' );
	}
	return apply_filters( 'lis_events_calendar_page_url', $cached );
}

/**
 * 301 the lis_event post-type archive (/events/, /events/page/N/) to the
 * calendar page. Feeds are left alone so /events/feed/ keeps working.
 */
function lis_events_redirect_archive_to_calendar() {
	if ( ! is_post_type_archive( 'lis_event' ) || is_feed() || is_admin() ) {
		return;
	}
	$target = lis_events_calendar_page_url();
	if ( ! $target ) {
		return;
	}
	$here = home_url( add_query_arg( [] ) );
	if ( untrailingslashit( strtok( $here, '?' ) ) === untrailingslashit( strtok( $target, '?' ) ) ) {
		return; // Never loop if the calendar page itself is the archive URL.
	}
	wp_safe_redirect( $target, 301 );
	exit;
}
add_action( 'template_redirect', 'lis_events_redirect_archive_to_calendar' );

/**
 * Astra's breadcrumbs on single events and event term pages link "Events" to
 * the post-type archive (/events/), which 301s to the calendar page. Point the
 * link straight at the calendar (SEO audit 2026-12-23, F2). Only the link
 * changes; /events/ keeps its 301, and get_post_type_archive_link() is left
 * alone so /events/feed/ still works.
 */
function lis_events_breadcrumb_calendar_link( $items ) {
	$archive = get_post_type_archive_link( 'lis_event' );
	$target  = lis_events_calendar_page_url();
	if ( ! $archive || ! $target || ! is_array( $items ) ) {
		return $items;
	}
	$from = 'href="' . esc_url( $archive ) . '"';
	$to   = 'href="' . esc_url( $target ) . '"';
	foreach ( $items as $i => $item ) {
		if ( is_string( $item ) && false !== strpos( $item, $from ) ) {
			$items[ $i ] = str_replace( $from, $to, $item );
		}
	}
	return $items;
}
add_filter( 'astra_breadcrumb_trail_items', 'lis_events_breadcrumb_calendar_link' );

/**
 * Keep /events/ (the post-type archive, which 301s to the calendar) out of
 * SEOPress's lis_event sitemap; the calendar page is already in the page
 * sitemap (SEO audit 2026-12-23, F2). No URL changes.
 */
function lis_events_sitemap_no_archive( $url_xml, $post_type = '' ) {
	return 'lis_event' === $post_type ? '' : $url_xml;
}
add_filter( 'seopress_sitemaps_no_archive_link', 'lis_events_sitemap_no_archive', 10, 2 );

function lis_events_find_submit_page_url() {
	static $cached = null;
	if ( $cached !== null ) {
		return $cached;
	}

	$q = new WP_Query( [
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		's'              => '[lis_submit_event',
		'fields'         => 'ids',
	] );

	if ( ! empty( $q->posts ) ) {
		$cached = get_permalink( $q->posts[0] );
	} else {
		$cached = lis_events_calendar_page_url() ?: home_url( '/' );
	}
	wp_reset_postdata();
	return $cached;
}

function lis_events_register_rest_routes() {
	register_rest_route( 'lis-events/v1', '/range', [
		'methods'             => 'GET',
		'callback'            => 'lis_events_rest_range',
		'permission_callback' => '__return_true',
		'args'                => [
			'start' => [ 'required' => true, 'type' => 'integer', 'sanitize_callback' => 'absint' ],
			'end'   => [ 'required' => true, 'type' => 'integer', 'sanitize_callback' => 'absint' ],
		],
	] );
}
add_action( 'rest_api_init', 'lis_events_register_rest_routes' );

function lis_events_rest_range( WP_REST_Request $request ) {
	$start = (int) $request->get_param( 'start' );
	$end   = (int) $request->get_param( 'end' );

	if ( $end <= $start ) {
		return new WP_Error( 'lis_bad_range', 'end must be greater than start', [ 'status' => 400 ] );
	}
	if ( ( $end - $start ) > 60 * 60 * 24 * 366 ) {
		return new WP_Error( 'lis_range_too_large', 'requested range exceeds 1 year', [ 'status' => 400 ] );
	}

	return rest_ensure_response( lis_events_query_range( $start, $end ) );
}

function lis_events_query_range( $window_start, $window_end ) {
	// Query 1: non-recurring events (or events with recurrence_type = 'none') whose
	// own date range overlaps the window. Includes pre-v0.7.0 events with no
	// recurrence meta set.
	$query = new WP_Query( [
		'post_type'      => 'lis_event',
		'post_status'    => 'publish',
		'posts_per_page' => 500,
		'meta_query'     => [
			'relation' => 'AND',
			[
				'key'     => '_lis_start_unix',
				'value'   => $window_end,
				'compare' => '<=',
				'type'    => 'NUMERIC',
			],
			[
				'key'     => '_lis_end_unix',
				'value'   => $window_start,
				'compare' => '>=',
				'type'    => 'NUMERIC',
			],
			[
				'relation' => 'OR',
				[
					'key'     => '_lis_recurrence_type',
					'compare' => 'NOT EXISTS',
				],
				[
					'key'     => '_lis_recurrence_type',
					'value'   => 'none',
					'compare' => '=',
				],
				[
					'key'     => '_lis_recurrence_type',
					'value'   => '',
					'compare' => '=',
				],
			],
		],
		'meta_key'       => '_lis_start_unix',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
	] );

	$events = [];
	while ( $query->have_posts() ) {
		$query->the_post();
		$events[] = lis_events_serialize_event( get_the_ID() );
	}
	wp_reset_postdata();

	// Query 2: recurring events — expand into occurrences within the window.
	$recurring_ids = lis_events_get_recurring_event_ids();
	foreach ( $recurring_ids as $rec_id ) {
		$occurrences = lis_events_expand_recurrence( $rec_id, $window_start, $window_end );
		if ( ! empty( $occurrences ) ) {
			$events = array_merge( $events, $occurrences );
		}
	}

	// Sort combined list by start_unix.
	usort( $events, function ( $a, $b ) {
		return $a['start_unix'] - $b['start_unix'];
	} );

	$categories = [];
	$terms = get_terms( [ 'taxonomy' => 'lis_event_category', 'hide_empty' => false ] );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$categories[] = [
				'id'     => $term->term_id,
				'name'   => lis_events_decode_entities( $term->name ),
				'slug'   => $term->slug,
				'color'  => lis_events_get_category_color( $term->term_id ),
				'parent' => (int) $term->parent,
			];
		}
	}

	return [
		'events'     => $events,
		'categories' => $categories,
	];
}

/**
 * Resolve a term up the hierarchy to its top-level ancestor.
 * Caches results per-request to avoid redundant get_term calls.
 */
function lis_events_get_top_ancestor_id( $term_id ) {
	static $cache = [];
	if ( isset( $cache[ $term_id ] ) ) {
		return $cache[ $term_id ];
	}
	$term = get_term( $term_id, 'lis_event_category' );
	if ( is_wp_error( $term ) || ! $term ) {
		return $cache[ $term_id ] = (int) $term_id;
	}
	// Walk up while parent > 0
	while ( $term->parent > 0 ) {
		$parent = get_term( $term->parent, 'lis_event_category' );
		if ( is_wp_error( $parent ) || ! $parent ) break;
		$term = $parent;
	}
	return $cache[ $term_id ] = (int) $term->term_id;
}

function lis_events_serialize_event( $post_id ) {
	$start_unix = (int) get_post_meta( $post_id, '_lis_start_unix', true );
	$end_unix   = (int) get_post_meta( $post_id, '_lis_end_unix', true );
	$all_day    = get_post_meta( $post_id, '_lis_all_day', true );

	$thumb_url = get_the_post_thumbnail_url( $post_id, 'medium' ) ?: '';

	$cats          = [];
	$parent_ids    = [];
	$terms         = get_the_terms( $post_id, 'lis_event_category' );
	if ( ! is_wp_error( $terms ) && $terms ) {
		foreach ( $terms as $term ) {
			$cats[] = [
				'id'     => $term->term_id,
				'name'   => lis_events_decode_entities( $term->name ),
				'slug'   => $term->slug,
				'color'  => lis_events_get_category_color( $term->term_id ),
				'parent' => (int) $term->parent,
			];
			$parent_ids[] = lis_events_get_top_ancestor_id( $term->term_id );
		}
	}
	$parent_ids = array_values( array_unique( $parent_ids ) );

	// Decode HTML entities so `&#038;` and `&hellip;` render correctly client-side.
	// Some content arrives double-encoded (e.g. copy-pasted from a source that was
	// already entity-escaped, then escaped again on save: `&amp;#038;` -> single
	// decode gives the literal string "&#038;", not "&"). Decode twice to unwind
	// that. A second pass on already-clean text is a safe no-op (no entity refs left).
	$decode = 'lis_events_decode_entities';

	$content = lis_events_strip_source_lines( get_post_field( 'post_content', $post_id ) );
	$stripped = wp_strip_all_tags( $content );
	// wp_trim_words()'s default $more is the literal HTML entity string
	// '&hellip;' — fine for direct HTML output, but this value goes into a JSON
	// payload that calendar.js inserts via escapeHtml(), which escapes the "&"
	// and renders the literal text "&hellip;" instead of an ellipsis. Passing a
	// real Unicode character keeps this field genuine plain text end to end.
	$excerpt  = wp_trim_words( $decode( $stripped ), 35, '…' );

	return [
		'id'                 => $post_id,
		'title'              => $decode( get_the_title( $post_id ) ),
		'permalink'          => get_permalink( $post_id ),
		'start_unix'         => $start_unix,
		'end_unix'           => $end_unix,
		'start_date'         => $start_unix ? wp_date( 'Y-m-d', $start_unix ) : '',
		'end_date'           => $end_unix ? wp_date( 'Y-m-d', $end_unix ) : '',
		'start_time'         => $start_unix ? wp_date( 'g:i a', $start_unix ) : '',
		'end_time'           => $end_unix ? wp_date( 'g:i a', $end_unix ) : '',
		'all_day'            => (bool) $all_day,
		'time_tbd'           => lis_events_is_time_tbd( $start_unix, $end_unix, $all_day ),
		'venue'              => $decode( get_post_meta( $post_id, '_lis_location_name', true ) ),
		'address'            => $decode( get_post_meta( $post_id, '_lis_location_address', true ) ),
		'event_url'          => get_post_meta( $post_id, '_lis_event_url', true ),
		'ticket_url'         => get_post_meta( $post_id, '_lis_ticket_url', true ),
		'price'              => lis_events_decode_entities( get_post_meta( $post_id, '_lis_price', true ) ),
		'featured'           => (bool) get_post_meta( $post_id, '_lis_featured', true ),
		'attributes'         => lis_events_get_event_attributes( $post_id ),
		'description'        => $excerpt,
		'categories'         => $cats,
		'parent_categories'  => $parent_ids,
		'thumbnail'          => $thumb_url,
	];
}

function lis_events_calendar_assets() {
	global $post;
	if ( ! $post || ! has_shortcode( $post->post_content, 'lis_events_calendar' ) ) {
		return;
	}

	wp_enqueue_style(
		'lis-events-calendar',
		LIS_EVENTS_URL . 'assets/css/calendar.css',
		[],
		LIS_EVENTS_VERSION
	);

	wp_enqueue_script(
		'lis-events-calendar',
		LIS_EVENTS_URL . 'assets/js/calendar.js',
		[],
		LIS_EVENTS_VERSION,
		true
	);

	// Phone controls (v1.19.0): sticky search + Filters sheet. Runs after calendar.js.
	wp_enqueue_script( 'lis-events-phone-filters', LIS_EVENTS_URL . 'assets/js/phone-filters.js', [ 'lis-events-calendar' ], LIS_EVENTS_VERSION, true );

	wp_enqueue_script( 'lis-events-analytics', LIS_EVENTS_URL . 'assets/js/analytics.js', [], LIS_EVENTS_VERSION, true );
	lis_events_enqueue_save_script();
}
add_action( 'wp_enqueue_scripts', 'lis_events_calendar_assets' );

/**
 * Body class on calendar pages (v1.19.0) so calendar.css can slim the page banner
 * (the first Spectra container) and hide the breadcrumbs on phones.
 */
function lis_events_calendar_body_class( $classes ) {
	$post = get_post();
	if ( is_singular() && $post && has_shortcode( $post->post_content, 'lis_events_calendar' ) ) {
		$classes[] = 'lis-has-cal-hero';
		if ( lis_events_calendar_header_on() ) {
			$classes[] = 'lis-cal-v2'; // v1.28.0: our own header replaces the page banner.
		}
	}
	return $classes;
}
add_filter( 'body_class', 'lis_events_calendar_body_class' );

/**
 * With our header on, the page's old photo banner (everything in the content
 * before the header) is hidden by CSS (calendar.css on the Spectra page, lin's
 * event-calendar.css on the lin one), but its "event calendar" h1 was still a
 * second h1 next to the header's (SEO audit 2026-12-23, F4). Those hidden
 * headings become h2, so the visible headline is the page's one h1. Nothing
 * a visitor sees changes; the stored page content isn't touched.
 */
function lis_events_calendar_demote_banner_h1( $content ) {
	$post = get_post();
	if ( ! is_singular() || ! $post || ! in_the_loop() || ! is_main_query() || (int) get_queried_object_id() !== (int) $post->ID
		|| ! has_shortcode( $post->post_content, 'lis_events_calendar' ) || ! lis_events_calendar_header_on() ) {
		return $content;
	}
	$at = strpos( $content, '<section class="lis-cal-hero' );
	if ( false === $at || false === stripos( substr( $content, 0, $at ), '<h1' ) ) {
		return $content;
	}
	$banner = preg_replace( '#<h1(\s[^>]*)?>(.*?)</h1>#is', '<h2$1>$2</h2>', substr( $content, 0, $at ) );
	return $banner . substr( $content, $at );
}
add_filter( 'the_content', 'lis_events_calendar_demote_banner_h1', 20 );

/**
 * Shorter page hero on the calendar page (v1.14.0, idea 39): the page's first
 * full-width block is only a title, and at 342px tall it pushed the calendar
 * below the fold on phones. Filter lis_events_compact_calendar_hero → false
 * to keep the theme's size.
 */
add_filter( 'body_class', function ( $classes ) {
	global $post;
	if ( is_singular() && $post && has_shortcode( $post->post_content, 'lis_events_calendar' ) && apply_filters( 'lis_events_compact_calendar_hero', true ) ) {
		$classes[] = 'lis-calendar-page';
	}
	return $classes;
} );
