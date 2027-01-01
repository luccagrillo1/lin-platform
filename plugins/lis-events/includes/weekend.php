<?php
/**
 * "This weekend in Sandpoint" strip (1.10.0) — [lis_events_weekend].
 *
 * A compact row of this weekend's events for the homepage, linking to the
 * calendar's This weekend view (?when=weekend). "Weekend" matches the
 * calendar's chip exactly: Friday–Sunday of this week, from today when it's
 * already Saturday or Sunday. Events already over are left out; a weekly
 * series shows once.
 *
 * Attributes: limit (default 6, 1–12), title (default "This weekend in
 * Sandpoint"; title="" hides it), more (link text), layout ("days" or
 * "grid"; default days, or grid when exclude is set as on event pages).
 *
 * Days layout (1.15.0): one column per remaining weekend day (Fri / Sat /
 * Sun), up to 3 events each. Don't miss picks first, then one event per
 * category before repeats, at most one live-music event a day unless nothing
 * else is on, then by time. Days fill to 3 when the day has 3 events at all,
 * repeating a multi-day event already shown earlier only as a last resort.
 * No images: every card is the same compact size (time, title, venue). A
 * headliner (Don't miss, else not live music, then earliest) is always
 * picked; since 1.17.3 cards show in time order (Don't miss first, running
 * events last). Stacks on phones.
 *
 * Design (1.17.0, days layout): the title splits before " in " into two big
 * lines that drift apart as you scroll past. A quiet "See the whole calendar"
 * link (more_days attribute) replaces the count link. One column per day,
 * each headed by a date tile; the first (today, or the weekend's first day)
 * is open: wide, with a short description under each event. The others stay
 * readable as compact lists; clicking one opens it. Every event is always
 * visible, so later days never hide behind a click. Phones stack the columns.
 * An event that started earlier says "Thru Dec 24" / "Until 9 PM", never
 * "Ongoing".
 *
 * Motion + day bar (1.16.0, days layout only; the reveal is one rise of the
 * day columns since 1.17.0):
 * - Phones (1.23.0): only three events show — each day's top pick in turn —
 *   and the day bar is hidden.
 * - Day bar (hidden on phones since 1.23.0): a sticky Today / Sat /
 *   Sun bar sits above the days. Each entry is a real #anchor to its day, so
 *   it works without JS; the script adds the current-day highlight and a
 *   smooth jump that clears the bar.
 * - Cascade: the heading, then each day in order (its name, then its cards)
 *   rise in as they reach the screen. A head script adds html.lis-wk-cascade
 *   before the strip is parsed so nothing flashes; reduced motion or no
 *   requestAnimationFrame means it is never added, and it removes itself
 *   after 3s if the arm script never ran. Reveal uses a scroll check, not
 *   IntersectionObserver (a fast scroll or a day-bar jump can skip an element
 *   and IO would never fire); anything already passed shows at once.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'lis_events_weekend', 'lis_events_weekend_shortcode' );

/**
 * This weekend's first and last day (00:00 / 23:59:59, site timezone).
 *
 * @return DateTime[] array( start, end )
 */
function lis_events_weekend_bounds( DateTime $now ) {
	$tz    = $now->getTimezone();
	$start = new DateTime( $now->format( 'Y-m-d' ) . ' 00:00:00', $tz );
	$dow   = (int) $now->format( 'w' ); // 0 Sun … 6 Sat.
	$end   = clone $start;
	if ( 6 === $dow ) {
		$end->modify( '+1 day' );
	} elseif ( 0 !== $dow ) {
		$start->modify( '+' . ( 5 - $dow ) . ' days' );
		$end->modify( '+' . ( 7 - $dow ) . ' days' );
	}
	$end->setTime( 23, 59, 59 );
	return array( $start, $end );
}

/**
 * This weekend's events: those starting this weekend by time, then ones
 * already running; weekly series and same-title-same-time duplicates shown
 * once; events already over dropped.
 */
function lis_events_weekend_events( DateTime $now ) {
	list( $start, $end ) = lis_events_weekend_bounds( $now );
	$from   = $start->getTimestamp();
	$to     = $end->getTimestamp();
	$nowts  = $now->getTimestamp();
	$range  = lis_events_query_range( $from, $to );
	$events = isset( $range['events'] ) ? (array) $range['events'] : array();

	$events = array_filter( $events, function ( $ev ) use ( $from, $to, $nowts ) {
		$s = (int) $ev['start_unix'];
		$e = max( $s, (int) $ev['end_unix'] );
		// Started before the weekend: only if it runs into it past the
		// late-night cutoff (a Thursday show ending at 12:30 isn't Friday's).
		$in = $s >= $from ? $s <= $to : lis_events_weekend_runs_into( $e, $from );
		return $in && $e >= $nowts;
	} );
	// Don't miss (featured) first, then starting this weekend by time;
	// already-running events after them.
	usort( $events, function ( $a, $b ) use ( $from ) {
		$af = ! empty( $a['featured'] );
		$bf = ! empty( $b['featured'] );
		if ( $af !== $bf ) {
			return $af ? -1 : 1;
		}
		$ao = (int) $a['start_unix'] < $from;
		$bo = (int) $b['start_unix'] < $from;
		if ( $ao !== $bo ) {
			return $ao ? 1 : -1;
		}
		return (int) $a['start_unix'] - (int) $b['start_unix'];
	} );

	$seen = array();
	$out  = array();
	foreach ( $events as $ev ) {
		$key = ! empty( $ev['master_id'] ) ? 'm' . $ev['master_id'] : 'e' . $ev['id'];
		// Same title at the same time = a duplicate post; show it once.
		$dup = 't' . strtolower( preg_replace( '/[^a-z0-9]+/i', '', (string) $ev['title'] ) ) . '@' . (int) $ev['start_unix'];
		if ( isset( $seen[ $key ] ) || isset( $seen[ $dup ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$seen[ $dup ] = true;
		$out[]        = $ev;
	}
	return $out;
}

/**
 * "Fri 7 PM", "Sat · All day", "Thru Dec 24" — short label for a weekend card.
 */
function lis_events_weekend_when( $ev, DateTime $now, $from ) {
	$tz    = $now->getTimezone();
	$start = ( new DateTime( '@' . (int) $ev['start_unix'] ) )->setTimezone( $tz );
	if ( (int) $ev['start_unix'] < $from ) {
		return lis_events_weekend_thru( $ev, $now->format( 'Y-m-d' ) );
	}
	$day = $start->format( 'Y-m-d' ) === $now->format( 'Y-m-d' ) ? 'Today' : $start->format( 'D' );
	if ( ! empty( $ev['all_day'] ) ) {
		return $day . ' · All day';
	}
	if ( ! empty( $ev['time_tbd'] ) ) {
		return $day . ' · Time TBD';
	}
	return $day . ' ' . strtoupper( str_replace( array( ':00 ', ' ' ), array( ' ', ' ' ), $start->format( 'g:i a' ) ) );
}

/**
 * Weekend events split into days for the days layout: the weekend's days
 * from today on, each with up to $per events (see the file header for the
 * order). Already-running events only fill gaps and aren't repeated.
 *
 * @return array[] array( array( label, date, start, events ) ).
 */
function lis_events_weekend_days( $events, DateTime $now, $per = 3 ) {
	list( $start, $end ) = lis_events_weekend_bounds( $now );
	$tz      = $now->getTimezone();
	$nowts   = $now->getTimestamp();
	$days    = array();
	$ongoing = array();
	for ( $d = clone $start; $d <= $end; $d->modify( '+1 day' ) ) {
		$day_start = new DateTime( $d->format( 'Y-m-d' ) . ' 00:00:00', $tz );
		$day_end   = new DateTime( $d->format( 'Y-m-d' ) . ' 23:59:59', $tz );
		$ds        = $day_start->getTimestamp();
		$de        = $day_end->getTimestamp();
		$starting  = array();
		$running   = array();
		foreach ( $events as $ev ) {
			$s = (int) $ev['start_unix'];
			$e = max( $s, (int) $ev['end_unix'] );
			if ( $e < $nowts ) {
				continue;
			}
			if ( $s >= $ds && $s <= $de ) {
				$starting[] = $ev;
			} elseif ( $s < $ds && lis_events_weekend_runs_into( $e, $ds ) ) {
				$running[] = $ev;
			}
		}
		usort( $starting, function ( $a, $b ) {
			return (int) $a['start_unix'] - (int) $b['start_unix'];
		} );
		$picked = lis_events_weekend_pick( $starting, $running, $per, $ongoing );
		$days[] = array(
			'label'  => $day_start->format( 'Y-m-d' ) === $now->format( 'Y-m-d' ) ? 'Today' : $day_start->format( 'l' ),
			'date'   => $day_start,
			'start'  => $ds,
			'events' => $picked,
		);
	}
	return $days;
}

/**
 * Does an event that started on an earlier day still count on the day
 * starting at $day_start? Only if it ends after the late-night cutoff (5 AM;
 * filter lis_events_late_night_cutoff, hours): a 9 PM–midnight show, or one
 * running to 1 AM, belongs to the night it started.
 */
function lis_events_weekend_runs_into( $end, $day_start ) {
	$hours = (int) apply_filters( 'lis_events_late_night_cutoff', 5 );
	return (int) $end > (int) $day_start + max( 0, $hours ) * HOUR_IN_SECONDS;
}

/** True for live-music events: the Live music tag, or "live music" in the title. */
function lis_events_weekend_is_live_music( $ev ) {
	return in_array( 'live_music', (array) ( $ev['attributes'] ?? array() ), true ) || preg_match( '/\blive music\b/i', (string) $ev['title'] );
}

/** An event's top-level category id (0 when none). */
function lis_events_weekend_cat( $ev ) {
	if ( ! empty( $ev['parent_categories'] ) ) {
		return (int) reset( $ev['parent_categories'] );
	}
	return ! empty( $ev['categories'] ) ? (int) $ev['categories'][0]['id'] : 0;
}

/**
 * Up to $per events for one day: Don't miss first, then a new category each,
 * at most one live-music event unless nothing else is left, then by time.
 * Running events (started earlier) fill what's left; one already shown on an
 * earlier day ($ongoing holds every key shown so far) only when the day would
 * otherwise have fewer than $per.
 */
function lis_events_weekend_pick( $starting, $running, $per, &$ongoing ) {
	$key = function ( $ev ) {
		return ! empty( $ev['master_id'] ) ? 'm' . $ev['master_id'] : 'e' . $ev['id'];
	};
	$picked = array();
	$keys   = array();
	$cats   = array();
	$live   = 0;
	$take   = function ( $ev ) use ( &$picked, &$keys, &$cats, &$live, $key ) {
		$picked[]                              = $ev;
		$keys[ $key( $ev ) ]                   = true;
		$cats[ lis_events_weekend_cat( $ev ) ] = true;
		$live += lis_events_weekend_is_live_music( $ev ) ? 1 : 0;
	};
	$fresh = array_values( array_filter( $running, function ( $ev ) use ( $ongoing, $key ) {
		return ! isset( $ongoing[ $key( $ev ) ] );
	} ) );
	$again  = array_values( array_filter( $running, function ( $ev ) use ( $ongoing, $key ) {
		return isset( $ongoing[ $key( $ev ) ] );
	} ) );
	$pool   = array_merge( $starting, $fresh );
	// Headliner (the day's top card) when nothing is Don't miss: not live
	// music, then the earliest. Starting events first; an already-running one
	// only when nothing starts that day.
	$head = null;
	$has_pick = (bool) array_filter( $pool, function ( $ev ) { return ! empty( $ev['featured'] ); } );
	if ( ! $has_pick && $pool ) {
		$cands = $starting ? $starting : $fresh;
		usort( $cands, function ( $a, $b ) {
			$al = lis_events_weekend_is_live_music( $a );
			$bl = lis_events_weekend_is_live_music( $b );
			if ( $al !== $bl ) {
				return $al ? 1 : -1;
			}
			return (int) $a['start_unix'] - (int) $b['start_unix'];
		} );
		$head = $cands[0];
		$take( $head );
	}
	$passes = array(
		function ( $ev ) { return ! empty( $ev['featured'] ); },
		function ( $ev ) use ( &$cats, &$live ) { return ! isset( $cats[ lis_events_weekend_cat( $ev ) ] ) && ! ( $live && lis_events_weekend_is_live_music( $ev ) ); },
		function ( $ev ) use ( &$live ) { return ! ( $live && lis_events_weekend_is_live_music( $ev ) ); },
		function () { return true; },
	);
	foreach ( $passes as $ok ) {
		foreach ( $pool as $ev ) {
			if ( count( $picked ) >= $per ) {
				break 2;
			}
			if ( ! isset( $keys[ $key( $ev ) ] ) && $ok( $ev ) ) {
				$take( $ev );
			}
		}
	}
	// Still short: a multi-day event that's really on today but was shown on
	// an earlier day (e.g. the second day of a two-day fair).
	foreach ( $again as $ev ) {
		if ( count( $picked ) >= $per ) {
			break;
		}
		if ( ! isset( $keys[ $key( $ev ) ] ) ) {
			$take( $ev );
		}
	}
	// Remember everything shown so a multi-day event isn't repeated later
	// as an "Ongoing" filler.
	foreach ( $picked as $ev ) {
		$ongoing[ $key( $ev ) ] = true;
	}
	// Don't miss first, then by time; running events last. (Before 1.17.3 the
	// headliner was pinned on top for the old headliner card; the 1.17 design
	// has no headliner look, so it's only used to choose events now.)
	usort( $picked, function ( $a, $b ) use ( $starting ) {
		$af = ! empty( $a['featured'] );
		$bf = ! empty( $b['featured'] );
		if ( $af !== $bf ) {
			return $af ? -1 : 1;
		}
		$ar = ! in_array( $a, $starting, true );
		$br = ! in_array( $b, $starting, true );
		if ( $ar !== $br ) {
			return $ar ? 1 : -1;
		}
		return (int) $a['start_unix'] - (int) $b['start_unix'];
	} );
	return $picked;
}

/**
 * Label for an event that started before the day it's shown on (1.17.0, was
 * "Ongoing"): "Until 9 PM" when it ends that day, else "Thru Dec 24".
 */
function lis_events_weekend_thru( $ev, $ymd ) {
	$end = ( new DateTime( '@' . max( (int) $ev['start_unix'], (int) $ev['end_unix'] ) ) )->setTimezone( wp_timezone() );
	if ( $end->format( 'Y-m-d' ) === $ymd && empty( $ev['all_day'] ) ) {
		return 'Until ' . strtoupper( str_replace( ':00 ', ' ', $end->format( 'g:i a' ) ) );
	}
	return 'Thru ' . $end->format( 'M j' );
}

/** "7 PM", "All day", "Time TBD", "Thru Dec 24" — time label inside a day column. */
function lis_events_weekend_time( $ev, $day_start ) {
	if ( (int) $ev['start_unix'] < (int) $day_start ) {
		return lis_events_weekend_thru( $ev, wp_date( 'Y-m-d', (int) $day_start ) );
	}
	if ( ! empty( $ev['all_day'] ) ) {
		return 'All day';
	}
	if ( ! empty( $ev['time_tbd'] ) ) {
		return 'Time TBD';
	}
	$start = ( new DateTime( '@' . (int) $ev['start_unix'] ) )->setTimezone( wp_timezone() );
	return strtoupper( str_replace( ':00 ', ' ', $start->format( 'g:i a' ) ) );
}

function lis_events_weekend_shortcode( $atts ) {
	$atts  = shortcode_atts(
		array(
			'limit' => 6,
			'title' => 'This weekend in Sandpoint',
			'more'  => 'See everything this weekend',
			// 1.17.0: the days layout links to the whole calendar instead.
			'more_days' => 'See the whole calendar',
			// v1.11.0 (idea 16): event pages pass their own id to leave it out,
			// and hide_empty="1" prints nothing when the weekend has no events.
			'exclude'    => 0,
			'hide_empty' => '',
			'layout'     => '',
		),
		$atts,
		'lis_events_weekend'
	);
	$limit = min( 12, max( 1, (int) $atts['limit'] ) );
	$now   = new DateTime( 'now', wp_timezone() );
	list( $start ) = lis_events_weekend_bounds( $now );
	$from  = $start->getTimestamp();

	$events   = lis_events_weekend_events( $now );
	$exclude  = (int) $atts['exclude'];
	if ( $exclude ) {
		$events = array_values( array_filter( $events, function ( $ev ) use ( $exclude ) {
			$id = ! empty( $ev['master_id'] ) ? (int) $ev['master_id'] : (int) $ev['id'];
			return $id !== $exclude;
		} ) );
	}
	if ( ! $events && '' !== (string) $atts['hide_empty'] && '0' !== (string) $atts['hide_empty'] ) {
		return '';
	}
	$total    = count( $events );
	$layout   = '' !== (string) $atts['layout'] ? sanitize_key( $atts['layout'] ) : ( $exclude ? 'grid' : 'days' );
	$days     = 'days' === $layout ? lis_events_weekend_days( $events, $now, 3 ) : array();
	$shown    = $days ? array_sum( array_map( function ( $d ) { return count( $d['events'] ); }, $days ) ) : 0;
	// 1.23.0: phones show only three events — each day's top pick in turn (round-robin), no repeats.
	$phone = array();
	if ( $days ) {
		$seen = array();
		for ( $pass = 0; $pass < 3 && count( $phone ) < 3; $pass++ ) {
			foreach ( $days as $di => $d ) {
				if ( count( $phone ) >= 3 ) {
					break;
				}
				foreach ( $d['events'] as $ei => $ev ) {
					$k = $ev['master_id'] ?? $ev['id'] ?? $ei;
					if ( isset( $phone[ $di . '-' . $ei ] ) ) {
						continue;
					}
					if ( isset( $seen[ $k ] ) ) {
						continue;
					}
					$phone[ $di . '-' . $ei ] = true;
					$seen[ $k ]               = true;
					break;
				}
			}
		}
	}
	$events   = array_slice( $events, 0, $limit );
	if ( $days ) {
		$events = $shown ? $events : array();
	}
	$calendar = lis_events_calendar_page_url();
	$more_url = add_query_arg( 'when', 'weekend', $calendar ? $calendar : home_url( '/' ) );

	static $css_done = false;
	ob_start();
	if ( ! $css_done ) {
		$css_done = true;
		?>
		<style id="lis-weekend-css">
		.lis-weekend { margin: 0 auto; }
		.lis-weekend-head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 6px 16px; margin: 0 0 14px; }
		.lis-weekend-title { margin: 0; }
		.lis-weekend-more { font-weight: 600; white-space: nowrap; }
		.lis-weekend-grid { list-style: none; margin: 0; padding: 0; display: grid; gap: 12px; grid-template-columns: repeat(3, minmax(0, 1fr)); }
		@media (max-width: 900px) { .lis-weekend-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
		@media (max-width: 560px) { .lis-weekend-grid { grid-template-columns: minmax(0, 1fr); } }
		.lis-weekend-card { margin: 0; }
		.lis-weekend-card a { display: flex; flex-direction: column; gap: 4px; height: 100%; box-sizing: border-box; padding: 14px 16px 14px 18px; border-radius: var(--lis-ev-radius, 10px); background: var(--lis-ev-surface, var(--lis-surface, #fff)); border: 1px solid var(--lis-ev-line, var(--lis-line, #DEDFD8)); border-left: 4px solid var(--lis-ev-cat-color, #5C6159); color: inherit; text-decoration: none; transition: border-color .15s ease, transform .15s ease; }
		.lis-weekend-card a:hover, .lis-weekend-card a:focus-visible { transform: translateY(-1px); border-color: var(--lis-ev-cat-color, #5C6159); }
		.lis-weekend-when { font-size: 13px; font-weight: 700; letter-spacing: .02em; text-transform: uppercase; opacity: .75; }
		.lis-weekend-name { overflow-wrap: anywhere; font-size: 17px; font-weight: 600; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
		.lis-weekend-venue { font-size: 14px; opacity: .75; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
		.lis-weekend-pick { display: inline-block; margin-left: 6px; padding: 1px 7px; border-radius: 999px; background: var(--lis-ev-brand, var(--lis-pine-700, #2C5240)); color: #fff; font-size: 11px; letter-spacing: .04em; vertical-align: 1px; }
		.lis-weekend-empty { margin: 0; }
		.lis-weekend-more-block { margin: 40px 0 8px; padding-top: 24px; border-top: 1px solid var(--lis-ev-line, var(--lis-line, #DEDFD8)); }
		.lis-weekend-more-block .lis-weekend-title { font-size: 1.35rem; }
		/* Days layout (1.17.0): kinetic two-line title, then one column per day; the open day is wide with details, the others stay readable as compact lists. */
		.lis-weekend--days { --lwk-ink: var(--lis-ink-900, #1A1D19); --lwk-soft: var(--lis-ink-600, #5C6159); --lwk-pine: var(--lis-pine-700, #2C5240); --lwk-tint: var(--lis-pine-100, #E4EBE4); --lwk-clay: var(--lis-clay-400, #D07B4F); --lwk-clay-ink: var(--lis-clay-600, #A94F2C); --lwk-ease: cubic-bezier(.22, 1, .36, 1); color: var(--lwk-ink); padding-bottom: 96px; }
		.lis-weekend--days a, .lis-weekend--days a:hover, .lis-weekend--days a:focus { color: inherit; text-decoration: none; }
		.lis-wk-poster { --lwk-vw: calc(100vw - var(--lis-sbw, 0px)); width: var(--lwk-vw); margin: 0 calc(50% - var(--lwk-vw) / 2); padding: 0 calc(var(--lwk-vw) / 2 - 50%); box-sizing: border-box; overflow: hidden; overflow: clip; }
		.lis-weekend--days .lis-wk-title { margin: 0; padding: .04em 0 .1em; font-family: 'Gabarito', sans-serif; font-weight: 800; font-size: clamp(52px, 10.5vw, 148px); line-height: .88; letter-spacing: -.045em; color: var(--lwk-ink); }
		.lis-wk-l { display: block; white-space: nowrap; will-change: transform; }
		.lis-wk-l + .lis-wk-l { padding-left: .9em; color: var(--lwk-pine); }
		.lis-wk-l b { color: var(--lwk-clay); font-weight: 800; }
		.lis-weekend--days .lis-wk-poster { margin-bottom: 44px; }
		.lis-weekend--days .lis-wk-row { display: flex; justify-content: center; margin: 30px 0 0; }
		.lis-weekend--days .lis-wk-more, .lis-weekend--days .lis-wk-more:visited { display: inline-flex; align-items: center; gap: 8px; padding: 10px 14px; border-radius: 10px; color: var(--lwk-soft); font-size: 16px; font-weight: 600; line-height: 1; white-space: nowrap; text-decoration: none; transition: background-color .2s ease, color .2s ease; }
		.lis-weekend--days .lis-wk-more:hover, .lis-weekend--days .lis-wk-more:focus-visible { background: var(--lis-pine-100, #E4EBE4); color: var(--lwk-pine); }
		.lis-wk-more span { transition: transform .3s var(--lwk-ease); }
		.lis-wk-more:hover span { transform: translateX(3px); }
		.lis-wk-cols { display: grid; grid-template-columns: var(--cols, repeat(3, minmax(0, 1fr))); gap: 14px; transition: grid-template-columns .6s var(--lwk-ease); }
		.lis-wk-col { min-width: 0; border-radius: 22px; background: var(--lwk-tint); padding: 10px; transition: background-color .3s ease, box-shadow .3s ease; cursor: pointer; scroll-margin-top: 72px; }
		.lis-wk-col.is-open { background: #fff; cursor: auto; box-shadow: 0 0 0 1px var(--lis-line, #DEDFD8), 0 24px 50px -30px rgba(22, 40, 31, .45); }
		.lis-wk-col:not(.is-open):hover { background: #D9E3DB; }
		.lis-weekend--days .lis-wk-tile, .lis-weekend--days .lis-wk-tile:hover, .lis-weekend--days .lis-wk-tile:focus, .lis-weekend--days .lis-wk-tile:active { appearance: none; box-sizing: border-box; width: 100%; margin: 0; display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 0 14px; padding: 12px 12px 14px; border: 0; border-radius: 14px; background: none; box-shadow: none; color: var(--lis-pine-900, #16281F); font: inherit; text-align: left; text-transform: none; letter-spacing: 0; cursor: pointer; }
		.lis-weekend--days .lis-wk-tile:focus-visible { outline: 2px solid var(--lwk-clay-ink); outline-offset: 2px; }
		.lis-wk-tile .n { font-family: 'Gabarito', sans-serif; font-weight: 800; font-size: 46px; line-height: .9; letter-spacing: -.04em; font-variant-numeric: tabular-nums; }
		.lis-wk-col.is-open .lis-wk-tile .n { color: var(--lwk-pine); }
		.lis-wk-tile .d { font-family: 'Gabarito', sans-serif; font-weight: 700; font-size: 19px; line-height: 1.05; }
		.lis-wk-tile .d small { display: block; margin-top: 3px; font-family: 'Source Sans 3', sans-serif; font-size: 13px; font-weight: 600; line-height: 1.2; color: var(--lwk-soft); }
		.lis-wk-tile .flag { padding: 6px 10px; border-radius: 999px; background: var(--lwk-clay); color: #fff; font-size: 11px; font-weight: 700; line-height: 1; letter-spacing: .1em; text-transform: uppercase; }
		.lis-wk-list { list-style: none; margin: 0; padding: 2px; display: grid; gap: 8px; }
		.lis-wk-ev { margin: 0; }
		.lis-weekend--days .lis-wk-ev a { display: grid; gap: 5px; padding: 9px 12px; border-radius: 14px; background: transparent; border: 1px solid transparent; transition: border-color .2s ease, transform .25s var(--lwk-ease), background-color .3s ease; }
		.lis-weekend--days .lis-wk-col.is-open .lis-wk-ev a { padding: 12px 14px; background: var(--lis-canvas, #FBFAF6); }
		.lis-weekend--days .lis-wk-ev a:hover, .lis-weekend--days .lis-wk-ev a:focus-visible { border-color: var(--lis-ev-cat-color, #5C6159); }
		.lis-weekend--days .lis-wk-col.is-open .lis-wk-ev a:hover { transform: translateY(-2px); }
		.lis-wk-m { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; font-size: 13px; font-weight: 700; line-height: 1.2; letter-spacing: .06em; text-transform: uppercase; color: var(--lwk-soft); font-variant-numeric: tabular-nums; }
		.lis-wk-m i { width: 8px; height: 8px; border-radius: 50%; background: var(--lis-ev-cat-color, #5C6159); flex: none; }
		.lis-wk-m .lis-weekend-pick { margin: 0; letter-spacing: .04em; }
		.lis-wk-name { font-family: 'Gabarito', sans-serif; font-weight: 700; font-size: 17px; line-height: 1.2; letter-spacing: -.01em; transition: font-size .4s var(--lwk-ease); }
		.lis-wk-col.is-open .lis-wk-name { font-size: 21px; }
		.lis-wk-v { font-size: 14px; color: var(--lwk-soft); }
		.lis-wk-more-text { display: grid; grid-template-rows: 0fr; opacity: 0; transition: grid-template-rows .5s var(--lwk-ease), opacity .4s ease; }
		.lis-wk-more-text > span { overflow: hidden; font-size: 15px; line-height: 1.45; color: var(--lwk-soft); }
		.lis-wk-col.is-open .lis-wk-more-text { grid-template-rows: 1fr; opacity: 1; }
		.lis-wk-empty { margin: 4px 12px 12px; font-size: 15px; color: var(--lwk-soft); }
		@media (max-width: 860px) {
			.lis-weekend--days .lis-wk-title { font-size: clamp(44px, 14.5vw, 90px); }
			.lis-wk-l + .lis-wk-l { padding-left: .45em; }
			.lis-weekend--days .lis-wk-poster { margin-bottom: 28px; }
			.lis-weekend--days .lis-wk-row { margin-top: 22px; }
			.lis-wk-cols { grid-template-columns: 1fr !important; }
			.lis-wk-col { cursor: auto; }
			.lis-weekend--days { padding-bottom: 64px; }
		}
		.lis-weekend-daybar { display: none; }
		/* 1.23.0: phones show three events from the whole weekend; other events, empty days and the day bar are hidden. */
		@media (max-width: 760px) {
			.lis-weekend--days .lis-wk-ev:not(.lis-wk-ph), .lis-weekend--days .lis-wk-col:not(.lis-wk-has-ph) { display: none; }
			.lis-weekend--days .lis-wk-cols { gap: 12px; }
		}
		@media (max-width: 760px) {
			.lis-weekend .lis-weekend-daybar { display: none !important; gap: 6px; position: sticky; top: 0; z-index: 20; margin: 0 0 14px; padding: 10px 0; background: var(--lis-ev-page, var(--ast-global-color-4, var(--lis-canvas, #FBFAF6))); box-shadow: 0 0 0 100vmax var(--lis-ev-page, var(--ast-global-color-4, var(--lis-canvas, #FBFAF6))); clip-path: inset(0 -100vmax); }
			.lis-weekend .lis-weekend-daybar a, .lis-weekend .lis-weekend-daybar a:hover, .lis-weekend .lis-weekend-daybar a:focus-visible { flex: 1 1 0; display: flex; align-items: center; justify-content: center; min-height: 40px; border-radius: 999px; font-size: 14px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: inherit; text-decoration: none; opacity: .6; transition: background-color .25s ease, opacity .25s ease; -webkit-tap-highlight-color: transparent; }
			.lis-weekend .lis-weekend-daybar a[aria-current] { opacity: 1; background: var(--lis-ev-daybar-active, var(--lis-pine-100, #E4EBE4)); }
		}
		/* Reveal: the day columns rise in together when they reach the screen (hidden state is added before first paint). */
		html.lis-wk-cascade .lis-weekend--days .lis-wk-cols { opacity: 0; transform: translate3d(0, 22px, 0); transition: opacity .7s cubic-bezier(.22, 1, .36, 1), transform .9s cubic-bezier(.22, 1, .36, 1), grid-template-columns .6s cubic-bezier(.22, 1, .36, 1); }
		html.lis-wk-cascade .lis-weekend--days .lis-wk-cols.lis-wk-in { opacity: 1; transform: none; }
		/* Then each day's events slide in from the right, one after another. */
		.lis-weekend--days .lis-wk-cols { overflow-x: clip; }
		html.lis-wk-cascade .lis-weekend--days .lis-wk-ev { opacity: 0; transform: translate3d(32px, 0, 0); transition: opacity .6s cubic-bezier(.22, 1, .36, 1), transform .8s cubic-bezier(.22, 1, .36, 1); transition-delay: var(--lis-wk-d, 0ms); }
		html.lis-wk-cascade .lis-weekend--days .lis-wk-ev.lis-wk-ev-in { opacity: 1; transform: none; }
		@media (prefers-reduced-motion: reduce) { .lis-wk-cols, .lis-wk-col, .lis-wk-ev a, .lis-wk-name, .lis-wk-more-text { transition: none !important; } }
		@media (prefers-reduced-motion: reduce) { .lis-weekend-card a { transition: none; } .lis-weekend-card a:hover { transform: none; } }
		</style>
		<?php
	}
	?>
	<?php
	$title_id = 'lis-weekend-title' . ( $exclude ? '-more' : '' );
	$by_day   = $events && $days;
	static $strip_n = 0;
	$strip_n++;
	if ( $by_day ) :
		// Before the strip is parsed, so the cascade's hidden state is there from the first paint.
		?>
		<script>(function(d){if(!window.requestAnimationFrame||(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches))return;d.classList.add('lis-wk-cascade');setTimeout(function(){if(!d.classList.contains('lis-wk-armed'))d.classList.remove('lis-wk-cascade');},3000);})(document.documentElement);</script>
	<?php endif; ?>
	<?php if ( $by_day ) : ?>
		<?php
		$title_txt = trim( (string) $atts['title'] );
		$cut       = stripos( $title_txt, ' in ' );
		$open      = 0;
		$tomorrow  = ( clone $now )->modify( '+1 day' )->format( 'Y-m-d' );
		$cols      = implode( ' ', array_map( function ( $i ) use ( $open ) { return $i === $open ? 'minmax(0, 1.9fr)' : 'minmax(0, 1fr)'; }, array_keys( $days ) ) );
		?>
		<section class="lis-weekend lis-weekend--days" aria-labelledby="<?php echo esc_attr( $title_id ); ?>" data-lis-wk="days">
			<?php if ( '' !== $title_txt ) : ?>
				<div class="lis-wk-poster">
					<h2 class="lis-weekend-title lis-wk-title" id="<?php echo esc_attr( $title_id ); ?>">
						<?php if ( false !== $cut ) : ?>
							<span class="lis-wk-l"><?php echo esc_html( substr( $title_txt, 0, $cut ) ); ?></span>
							<span class="lis-wk-l"><?php echo esc_html( substr( $title_txt, $cut + 1 ) ); ?><b aria-hidden="true">.</b></span>
						<?php else : ?>
							<span class="lis-wk-l"><?php echo esc_html( $title_txt ); ?></span>
						<?php endif; ?>
					</h2>
				</div>
			<?php endif; ?>
			<?php if ( count( $days ) > 1 ) : ?>
				<nav class="lis-weekend-daybar" aria-label="Jump to a day">
					<?php foreach ( $days as $day ) : ?>
						<?php $short = 'Today' === $day['label'] ? 'Today' : $day['date']->format( 'D' ); ?>
						<a href="#lis-wk-<?php echo (int) $strip_n; ?>-<?php echo esc_attr( $day['date']->format( 'Ymd' ) ); ?>" aria-label="<?php echo esc_attr( $day['label'] . ', ' . $day['date']->format( 'M j' ) ); ?>"><?php echo esc_html( $short ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
			<div class="lis-wk-cols" style="--cols:<?php echo esc_attr( $cols ); ?>">
				<?php foreach ( $days as $di => $day ) : ?>
					<?php
					$is_today = 'Today' === $day['label'];
					$name     = $is_today ? 'Today' : ( $tomorrow === $day['date']->format( 'Y-m-d' ) ? 'Tomorrow' : $day['label'] );
					$col_id   = 'lis-wk-' . (int) $strip_n . '-' . $day['date']->format( 'Ymd' );
					?>
					<?php $has_ph = (bool) array_filter( array_keys( $phone ), function ( $k ) use ( $di ) { return 0 === strpos( $k, $di . '-' ); } ); ?>
					<div class="lis-wk-col<?php echo $di === $open ? ' is-open' : ''; ?><?php echo $has_ph ? ' lis-wk-has-ph' : ''; ?>" id="<?php echo esc_attr( $col_id ); ?>">
						<button class="lis-wk-tile" type="button" aria-expanded="<?php echo $di === $open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $col_id ); ?>-list">
							<span class="n"><?php echo esc_html( $day['date']->format( 'j' ) ); ?></span>
							<span class="d"><?php echo esc_html( $name ); ?><small><?php echo esc_html( $day['date']->format( 'D, M j' ) ); ?></small></span>
							<?php if ( $is_today ) : ?><span class="flag">Today</span><?php else : ?><span></span><?php endif; ?>
						</button>
						<?php if ( $day['events'] ) : ?>
							<ul class="lis-wk-list" id="<?php echo esc_attr( $col_id ); ?>-list">
								<?php foreach ( $day['events'] as $ei => $ev ) : ?>
									<?php
									$color = ! empty( $ev['categories'] ) ? $ev['categories'][0]['color'] : '#5C6159';
									$blurb = wp_trim_words( (string) ( $ev['description'] ?? '' ), 20, '…' );
									?>
									<li class="lis-wk-ev<?php echo isset( $phone[ $di . '-' . $ei ] ) ? ' lis-wk-ph' : ''; ?>" style="--lis-ev-cat-color:<?php echo esc_attr( $color ); ?>">
										<a href="<?php echo esc_url( $ev['permalink'] ); ?>">
											<span class="lis-wk-m"><i aria-hidden="true"></i><?php echo esc_html( lis_events_weekend_time( $ev, $day['start'] ) ); ?><?php if ( ! empty( $ev['featured'] ) ) : ?> <span class="lis-weekend-pick">Don&rsquo;t miss</span><?php endif; ?></span>
											<span class="lis-wk-name"><?php echo esc_html( $ev['title'] ); ?></span>
											<?php if ( ! empty( $ev['venue'] ) ) : ?>
												<span class="lis-wk-v"><?php echo esc_html( $ev['venue'] ); ?></span>
											<?php endif; ?>
											<?php if ( '' !== $blurb ) : ?>
												<span class="lis-wk-more-text"><span><?php echo esc_html( $blurb ); ?></span></span>
											<?php endif; ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="lis-wk-empty">Nothing listed yet.</p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="lis-wk-row">
				<a class="lis-wk-more" href="<?php echo esc_url( $calendar ? $calendar : home_url( '/' ) ); ?>"><?php echo esc_html( $atts['more_days'] ); ?> <span aria-hidden="true">&rarr;</span></a>
			</p>
		</section>
	<?php else : ?>
	<section class="lis-weekend<?php echo $exclude ? ' lis-weekend-more-block' : ''; ?>" aria-labelledby="<?php echo esc_attr( $title_id ); ?>">
		<div class="lis-weekend-head">
			<?php if ( '' !== trim( (string) $atts['title'] ) ) : ?>
				<h2 class="lis-weekend-title" id="<?php echo esc_attr( $title_id ); ?>"><?php echo esc_html( $atts['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $events ) : ?>
				<a class="lis-weekend-more" href="<?php echo esc_url( $more_url ); ?>"><?php echo esc_html( $atts['more'] ); ?><?php echo $total > count( $events ) ? ' (' . (int) $total . ')' : ''; ?> &rarr;</a>
			<?php endif; ?>
		</div>
		<?php if ( $events ) : ?>
			<ul class="lis-weekend-grid">
				<?php foreach ( $events as $ev ) : ?>
					<?php $color = ! empty( $ev['categories'] ) ? $ev['categories'][0]['color'] : '#5C6159'; ?>
					<li class="lis-weekend-card" style="--lis-ev-cat-color:<?php echo esc_attr( $color ); ?>">
						<a href="<?php echo esc_url( $ev['permalink'] ); ?>">
							<span class="lis-weekend-when"><?php echo esc_html( lis_events_weekend_when( $ev, $now, $from ) ); ?><?php if ( ! empty( $ev['featured'] ) ) : ?> <span class="lis-weekend-pick">Don&rsquo;t miss</span><?php endif; ?></span>
							<span class="lis-weekend-name"><?php echo esc_html( $ev['title'] ); ?></span>
							<?php if ( ! empty( $ev['venue'] ) ) : ?>
								<span class="lis-weekend-venue"><?php echo esc_html( $ev['venue'] ); ?></span>
							<?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="lis-weekend-empty">Nothing is listed for this weekend yet. <a href="<?php echo esc_url( $calendar ? $calendar : home_url( '/' ) ); ?>">See what&rsquo;s coming up &rarr;</a></p>
		<?php endif; ?>
	</section>
	<?php endif; ?>
	<?php
	static $js_done = false;
	if ( $by_day && ! $js_done ) :
		$js_done = true;
		?>
		<script>
		(function(){
			var root=document.documentElement;
			var reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
			var secs=[].slice.call(document.querySelectorAll('.lis-weekend[data-lis-wk="days"]'));
			function sbw(){root.style.setProperty('--lis-sbw',Math.max(0,window.innerWidth-root.clientWidth)+'px');}
			sbw();window.addEventListener('resize',sbw);
			/* Two-line title: line 1 drifts left, line 2 right, tied to scroll. Each line only
			   drifts as far as keeps its text on screen with a 20 px margin (phone audit L2:
			   at 320 px the full drift cut "This weekend" and "in Sandpoint." off at the edges). */
			function poster(sec){
				var l=sec.querySelectorAll('.lis-wk-l');if(l.length<2||reduce)return;
				var raf=0,lim=null;
				function span(e){var t=e.style.transform;e.style.transform='none';var g=document.createRange();g.selectNodeContents(e);var b=g.getBoundingClientRect();e.style.transform=t;return b;}
				function bounds(){var w=document.documentElement.clientWidth;lim=[].map.call(l,function(e){var b=span(e);return [Math.min(0,20-b.left),Math.max(0,w-20-b.right)];});}
				function cl(v,i){return Math.max(lim[i][0],Math.min(lim[i][1],v));}
				function f(){
					raf=0;if(!lim)bounds();var r=sec.getBoundingClientRect(),vh=window.innerHeight,end=-Math.min(sec.offsetHeight,vh*1.2);
					var p=Math.max(0,Math.min(1,(vh-r.top)/(vh-end))),k=(p-0.3)*260;
					l[0].style.transform='translate3d('+cl(-k,0).toFixed(1)+'px,0,0)';
					l[1].style.transform='translate3d('+cl(k,1).toFixed(1)+'px,0,0)';
				}
				function req(){if(!raf)raf=requestAnimationFrame(f);}
				window.addEventListener('scroll',req,{passive:true});window.addEventListener('resize',function(){lim=null;req();});
				if(document.fonts&&document.fonts.ready)document.fonts.ready.then(function(){lim=null;req();});
				f();
			}
			/* Columns rise in once they reach 88% of the screen. A scroll check, not IO, so a fast scroll or a day-bar jump never skips it. */
			function reveal(sec){
				var el=sec.querySelector('.lis-wk-cols');if(!el)return;
				var raf=0;
				function check(){raf=0;if(el.getBoundingClientRect().top<window.innerHeight*0.88){el.classList.add('lis-wk-in');window.removeEventListener('scroll',req);window.removeEventListener('resize',req);}}
				function req(){if(!raf)raf=requestAnimationFrame(check);}
				window.addEventListener('scroll',req,{passive:true});window.addEventListener('resize',req);
				requestAnimationFrame(function(){requestAnimationFrame(check);});
			}
			/* Events: when a column reaches 88% of the screen its events slide in in turn; columns arriving together go left to right. */
			function events(sec){
				var waiting=[].slice.call(sec.querySelectorAll('.lis-wk-col'));if(!waiting.length)return;
				var raf=0;
				function check(){
					raf=0;var k=0,vh=window.innerHeight;
					waiting=waiting.filter(function(col){
						var r=col.getBoundingClientRect();if(r.top>=vh*0.88)return true;
						[].forEach.call(col.querySelectorAll('.lis-wk-ev'),function(ev,j){ev.style.setProperty('--lis-wk-d',(r.bottom<=0?0:180+k*120+j*90)+'ms');ev.classList.add('lis-wk-ev-in');});
						k++;return false;
					});
					if(!waiting.length){window.removeEventListener('scroll',req);window.removeEventListener('resize',req);}
				}
				function req(){if(!raf)raf=requestAnimationFrame(check);}
				window.addEventListener('scroll',req,{passive:true});window.addEventListener('resize',req);
				requestAnimationFrame(function(){requestAnimationFrame(check);});
			}
			/* Open day: the picked column goes wide and shows details; the others stay as compact lists. */
			function picker(sec){
				var wrap=sec.querySelector('.lis-wk-cols');if(!wrap)return;
				var cols=[].slice.call(wrap.querySelectorAll('.lis-wk-col'));
				function open(i){
					cols.forEach(function(c,j){c.classList.toggle('is-open',j===i);var b=c.querySelector('.lis-wk-tile');if(b)b.setAttribute('aria-expanded',j===i?'true':'false');});
					wrap.style.setProperty('--cols',cols.map(function(_,j){return j===i?'minmax(0, 1.9fr)':'minmax(0, 1fr)';}).join(' '));
				}
				cols.forEach(function(c,i){
					var b=c.querySelector('.lis-wk-tile');if(b)b.addEventListener('click',function(){open(i);});
					c.addEventListener('click',function(e){if(!c.classList.contains('is-open')&&!e.target.closest('a'))open(i);});
				});
			}
			function daybar(sec){
				var bar=sec.querySelector('.lis-weekend-daybar');if(!bar)return;
				var links=[].slice.call(bar.querySelectorAll('a'));
				var days=links.map(function(a){return document.getElementById(a.getAttribute('href').slice(1));});
				links.forEach(function(a,i){
					a.addEventListener('click',function(e){
						var d=days[i];if(!d)return;e.preventDefault();
						window.scrollTo({top:d.getBoundingClientRect().top+window.scrollY-bar.offsetHeight-10,behavior:reduce?'auto':'smooth'});
					});
				});
				var cur=-1,raf=0;
				function track(){
					raf=0;if(getComputedStyle(bar).display==='none')return;
					var line=bar.getBoundingClientRect().bottom+120,idx=0;
					days.forEach(function(d,i){if(d&&d.getBoundingClientRect().top<=line)idx=i;});
					if(idx===cur)return;cur=idx;
					links.forEach(function(a,j){if(j===idx)a.setAttribute('aria-current','true');else a.removeAttribute('aria-current');});
				}
				function req(){if(!raf)raf=requestAnimationFrame(track);}
				window.addEventListener('scroll',req,{passive:true});
				window.addEventListener('resize',function(){cur=-1;req();});
				track();
			}
			var anim=root.classList.contains('lis-wk-cascade');
			if(anim)root.classList.add('lis-wk-armed');
			secs.forEach(function(sec){poster(sec);if(anim){reveal(sec);events(sec);}picker(sec);daybar(sec);});
		})();
		</script>
		<?php
	endif;
	return ob_get_clean();
}

/* ---------------------------------------------------------------------------
 * Share preview for the calendar's This weekend view (?when=weekend).
 *
 * The calendar page's SEOPress tags describe the calendar in general, and its
 * og:url points at the bare page, so a shared ?when=weekend link previewed as
 * "Event Calendar". On that view only, the title, description, og:url and
 * image describe this weekend: "This weekend in Sandpoint · Nov 20–22",
 * "14 events: Fri – …; Sat – …", and the first landscape photo of an event
 * starting this weekend (or the
 * image in option lis_events_weekend_og_image_id; filter
 * lis_events_weekend_og_image). The canonical link stays the bare calendar.
 * ------------------------------------------------------------------------- */

add_action( 'template_redirect', 'lis_events_weekend_share_setup' );

function lis_events_is_weekend_view() {
	if ( ! isset( $_GET['when'] ) || 'weekend' !== sanitize_key( wp_unslash( $_GET['when'] ) ) || ! is_page() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return false;
	}
	$cal = lis_events_calendar_page_url();
	return $cal && untrailingslashit( get_permalink( get_queried_object_id() ) ) === untrailingslashit( $cal );
}

/**
 * Title, description, url and image for the weekend share preview.
 */
function lis_events_weekend_share_data() {
	static $data = null;
	if ( null !== $data ) {
		return $data;
	}
	$now = new DateTime( 'now', wp_timezone() );
	list( $start, $end ) = lis_events_weekend_bounds( $now );
	$events = lis_events_weekend_events( $now );

	$range = $start->format( 'M j' );
	if ( $start->format( 'Y-m-d' ) !== $end->format( 'Y-m-d' ) ) {
		$range .= '–' . ( $start->format( 'm' ) === $end->format( 'm' ) ? $end->format( 'j' ) : $end->format( 'M j' ) );
	}
	$title = 'This weekend in Sandpoint · ' . $range;

	$by_day = array();
	foreach ( $events as $ev ) {
		$day = (int) $ev['start_unix'] < $start->getTimestamp() ? 'Ongoing' : wp_date( 'D', (int) $ev['start_unix'] );
		$by_day[ $day ][] = $ev['title'];
	}
	$parts = array();
	foreach ( $by_day as $day => $titles ) {
		$parts[] = $day . ' – ' . implode( ', ', array_slice( $titles, 0, 3 ) ) . ( count( $titles ) > 3 ? ' +' . ( count( $titles ) - 3 ) : '' );
	}
	$count = count( $events );
	$desc  = $count
		? sprintf( _n( '%d event', '%d events', $count, 'lis-events' ), $count ) . ': ' . implode( '; ', $parts )
		: 'Concerts, markets, classes and more in Sandpoint, Idaho.';
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $desc ) > 200 ) {
		$desc = rtrim( mb_substr( $desc, 0, 197 ) ) . '…';
	}

	$image = '';
	$opt   = (int) get_option( 'lis_events_weekend_og_image_id', 0 );
	if ( $opt ) {
		$image = (string) wp_get_attachment_image_url( $opt, 'large' );
	}
	if ( ! $image ) {
		// Landscape photos only (share cards are 1.91:1; posters crop badly),
		// from events that start this weekend rather than long-running ones.
		foreach ( $events as $ev ) {
			if ( (int) $ev['start_unix'] < $start->getTimestamp() ) {
				continue;
			}
			$pid   = ! empty( $ev['master_id'] ) ? (int) $ev['master_id'] : (int) $ev['id'];
			$thumb = get_post_thumbnail_id( $pid );
			if ( $thumb ) {
				$meta = wp_get_attachment_metadata( $thumb );
				if ( ! empty( $meta['width'] ) && (int) $meta['width'] >= 600 && (int) $meta['width'] >= (int) $meta['height'] ) {
					$image = (string) wp_get_attachment_image_url( $thumb, 'large' );
					break;
				}
			}
		}
	}
	$image = (string) apply_filters( 'lis_events_weekend_og_image', $image, $events );

	$data = array(
		'title' => $title,
		'desc'  => $desc,
		'url'   => add_query_arg( 'when', 'weekend', lis_events_calendar_page_url() ),
		'image' => $image,
	);
	return $data;
}

/** Swap the content="" of a SEOPress meta tag string. */
function lis_events_swap_meta_content( $html, $value ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	return preg_replace( '/content="[^"]*"/', 'content="' . esc_attr( $value ) . '"', $html, 1 );
}

function lis_events_weekend_share_setup() {
	if ( ! lis_events_is_weekend_view() ) {
		return;
	}
	$text = function ( $key ) {
		return function ( $html ) use ( $key ) {
			return lis_events_swap_meta_content( $html, lis_events_weekend_share_data()[ $key ] );
		};
	};
	// The image filters get every og:image* tag in one string: swap the URL
	// wherever it appears and drop the old size/alt tags that no longer fit.
	$image = function ( $html ) {
		$img = lis_events_weekend_share_data()['image'];
		if ( ! $img || ! is_string( $html ) || ! preg_match( '/content="(https?:[^"]+)"/', $html, $m ) ) {
			return $html;
		}
		$html = str_replace( $m[1], esc_url( $img ), $html );
		return preg_replace( '/<meta[^>]+(?:og:image:(?:width|height|alt)|twitter:image:alt)[^>]*>\s*/', '', $html );
	};

	// SEOPress (the site's SEO plugin).
	add_filter( 'seopress_titles_title', function () { return lis_events_weekend_share_data()['title']; }, 99 );
	add_filter( 'seopress_titles_desc', function () { return lis_events_weekend_share_data()['desc']; }, 99 );
	add_filter( 'seopress_social_og_title', $text( 'title' ), 99 );
	add_filter( 'seopress_social_og_desc', $text( 'desc' ), 99 );
	add_filter( 'seopress_social_og_url', $text( 'url' ), 99 );
	add_filter( 'seopress_social_twitter_card_title', $text( 'title' ), 99 );
	add_filter( 'seopress_social_twitter_card_desc', $text( 'desc' ), 99 );
	add_filter( 'seopress_social_og_thumb', $image, 99 );
	add_filter( 'seopress_social_twitter_card_thumb', $image, 99 );
	// Without an SEO plugin: the document title.
	add_filter( 'pre_get_document_title', function ( $t ) { return defined( 'SEOPRESS_VERSION' ) ? $t : lis_events_weekend_share_data()['title']; }, 99 );
}
