/**
 * LIS Calendar — v0.3.0
 *
 * Changes from v0.2.0:
 *   - Event bars on the main grid no longer show time (title only).
 *   - Mini calendar is now a clickable button that opens a year-view modal.
 *   - Year view: 12 mini months in a grid, each clickable to jump to that month.
 *   - Year view supports its own year navigation independent of main view.
 *   - Year-view mini months show event dots (reusing the main mini-grid renderer).
 *   - Sidebar event list moved to a full-width grid below the calendar.
 */

(function () {
	'use strict';

	if ( ! window.LIS_CALENDAR_DATA ) {
		console.warn( '[LIS Calendar] No initial data found. Aborting.' );
		return;
	}

	var data = window.LIS_CALENDAR_DATA;

	// ---------- STATE ----------

	var state = {
		year:            data.current_year,
		month:           data.current_month, // 1-12
		categories:      data.initial_categories || [],
		eventCache:      {},                   // { "2026-05": [event, ...] }
		activeFilters:   new Set(),            // category IDs HIDDEN
		// Two separate ideas that used to share one field:
		//   selectedEventId — hoists an event to the top of the list. Set by clicking
		//     in the CALENDAR, where you need taking to the event you just picked.
		//   expandedEventId — opens an event's detail view in place. Set by clicking a
		//     row in the LIST, which must not reorder anything under the cursor.
		selectedEventId: null,
		expandedEventId: null,
		selectedDate:    null,
		loading:         false,
		yearModalOpen:   false,
		yearModalYear:   data.current_year,    // independent year nav inside modal
		// 'list' (Upcoming) rows or the 'month' grid (v1.8.0, audit B24). Set in
		// init(): ?view=, then the visitor's saved pick, else 'month' — or
		// 'list' on phones (v1.15.7; was 'list' everywhere from v1.11.0).
		view:            'month',
		viewChosen:      false,
		// List view in the current month starts at today (v1.9.0); this flips
		// when the visitor asks for "earlier this month". Reset on navigation.
		agendaShowPast:  false,
		// Quick range chip (v1.9.0): null | 'today' | 'weekend' | 'week'. While
		// set, the List view shows exactly that range (across months if needed).
		quickRange:      null,
		// Keyword search (v1.10.0): matches title, venue, description and
		// category names. While set, the List view covers today + 60 days.
		keyword:         '',
		// Tag chips (v1.11.0): tag keys that are ON. An event must carry all of them.
		attrFilters:     new Set(),
		viewBeforeSearch: null,
		viewBeforeQuick: null,
	};

	// The calendar opens on the Month grid, or the Upcoming list on phones
	// (under 768px, where the grid's titles are cut to a word) (v1.15.7); a visitor's own pick of
	// Upcoming or Month is remembered in this browser under this key. New key
	// in 1.15.5 so picks saved while Upcoming was the default don't carry over.
	var VIEW_STORAGE_KEY = 'lis_cal_view_v2';

	// Seed cache with initial 3-month payload.
	(function seedCache() {
		var months = new Set();
		var bucketStart = new Date( state.year, state.month - 2, 1 );
		var bucketEnd   = new Date( state.year, state.month + 2, 0 );
		var cursor = new Date( bucketStart );
		while ( cursor <= bucketEnd ) {
			months.add( ymKey( cursor.getFullYear(), cursor.getMonth() + 1 ) );
			cursor.setMonth( cursor.getMonth() + 1 );
		}
		months.forEach( function ( key ) {
			state.eventCache[ key ] = [];
		} );

		( data.initial_events || [] ).forEach( function ( ev ) {
			var s = new Date( ev.start_unix * 1000 );
			var e = new Date( ev.end_unix * 1000 );
			var cur = new Date( s.getFullYear(), s.getMonth(), 1 );
			while ( cur <= e ) {
				var key = ymKey( cur.getFullYear(), cur.getMonth() + 1 );
				if ( state.eventCache[ key ] ) {
					state.eventCache[ key ].push( ev );
				}
				cur.setMonth( cur.getMonth() + 1 );
			}
		} );
	})();

	// ---------- DOM REFS ----------

	var $root = document.querySelector( '[data-lis-calendar]' );
	if ( ! $root ) return;

	var $monthLabel   = $root.querySelector( '[data-cal-month-label]' );
	var $grid         = $root.querySelector( '[data-cal-grid]' );
	var $miniLabel    = $root.querySelector( '[data-cal-mini-label]' );
	var $miniGrid     = $root.querySelector( '[data-cal-mini-grid]' );
	var $miniTrigger  = $root.querySelector( '[data-cal-mini-trigger]' );
	var $filterList   = $root.querySelector( '[data-cal-filter-list]' );
	var $sidebarList  = $root.querySelector( '[data-cal-sidebar-list]' );
	var $sidebarTitle = $root.querySelector( '[data-cal-sidebar-title]' );
	var $sidebarEmpty = $root.querySelector( '[data-cal-sidebar-empty]' );
	var $btnPrev      = $root.querySelector( '[data-cal-prev]' );
	var $btnNext      = $root.querySelector( '[data-cal-next]' );
	var $btnToday     = $root.querySelector( '[data-cal-today]' );
	var $btnAdd       = $root.querySelector( '[data-cal-add-btn]' );
	var $viewToggle   = $root.querySelector( '[data-cal-view-toggle]' );
	var $agenda       = $root.querySelector( '[data-cal-agenda]' );
	var $quick        = $root.querySelector( '[data-cal-quick]' );
	var $search       = $root.querySelector( '[data-cal-search]' );
	var $attrs        = $root.querySelector( '[data-cal-attrs]' );
	var ATTR_CHOICES  = data.attribute_choices || {};

	var $yearModal    = $root.querySelector( '[data-cal-year-modal]' );
	var $yearOverlay  = $root.querySelector( '[data-cal-year-overlay]' );
	var $yearLabel    = $root.querySelector( '[data-cal-year-label]' );
	var $yearGrid     = $root.querySelector( '[data-cal-year-grid]' );
	var $yearPrev     = $root.querySelector( '[data-cal-year-prev]' );
	var $yearNext     = $root.querySelector( '[data-cal-year-next]' );
	var $yearClose    = $root.querySelector( '[data-cal-year-close]' );

	// ---------- HELPERS ----------

	var MONTH_NAMES = [ 'January', 'February', 'March', 'April', 'May', 'June',
		'July', 'August', 'September', 'October', 'November', 'December' ];
	var MONTH_SHORT = [ 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
		'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' ];

	function ymKey( year, month ) {
		return year + '-' + String( month ).padStart( 2, '0' );
	}

	function isoDate( year, month, day ) {
		return year + '-' + String( month ).padStart( 2, '0' ) + '-' + String( day ).padStart( 2, '0' );
	}

	function todayIso() {
		var d = new Date();
		return isoDate( d.getFullYear(), d.getMonth() + 1, d.getDate() );
	}

	/**
	 * Sentinel id for the "Other" filter, covering events with no category at all.
	 * Safe as 0 because WordPress never issues a term_id of 0.
	 */
	var UNCATEGORIZED_ID = 0;

	function keywordMatches( ev ) {
		var q = state.keyword;
		if ( ! q ) return true;
		var hay = [ ev.title, ev.venue, ev.description, ev.address, ev.price ]
			.concat( ( ev.categories || [] ).map( function ( c ) { return c.name; } ) )
			.join( ' ' ).toLowerCase();
		return q.toLowerCase().split( /\s+/ ).every( function ( w ) { return ! w || hay.indexOf( w ) !== -1; } );
	}

	function attrsMatch( ev ) {
		if ( state.attrFilters.size === 0 ) return true;
		var have = ev.attributes || [];
		var ok = true;
		state.attrFilters.forEach( function ( k ) { if ( have.indexOf( k ) === -1 ) ok = false; } );
		return ok;
	}

	function eventVisible( ev ) {
		if ( ! keywordMatches( ev ) ) return false;
		if ( ! attrsMatch( ev ) ) return false;
		if ( state.activeFilters.size === 0 ) return true;
		// Use parent_categories (top-level ancestors). Falls back to direct categories
		// for events serialized by older plugin versions.
		var checkIds = ev.parent_categories && ev.parent_categories.length
			? ev.parent_categories
			: ( ev.categories || [] ).map( function ( c ) { return c.id; } );
		// Uncategorized events answer to the "Other" toggle. They used to be
		// unconditionally visible, which left no way to hide them — and since the
		// submission form defaults to "Other", that is a lot of events.
		if ( checkIds.length === 0 ) {
			return ! state.activeFilters.has( UNCATEGORIZED_ID );
		}
		return checkIds.some( function ( id ) {
			return ! state.activeFilters.has( id );
		} );
	}

	function primaryColor( ev ) {
		if ( ev.categories && ev.categories.length ) {
			return ev.categories[0].color;
		}
		return '#777';
	}

	function eventsForDate( iso ) {
		var monthKey = iso.substring( 0, 7 );
		var bucket = state.eventCache[ monthKey ] || [];
		return bucket.filter( function ( ev ) {
			return iso >= ev.start_date && iso <= ev.end_date && eventVisible( ev );
		} ).sort( function ( a, b ) {
			// Multi-day events first so they keep a consistent slot across cells.
			var aMulti = a.start_date !== a.end_date ? 0 : 1;
			var bMulti = b.start_date !== b.end_date ? 0 : 1;
			if ( aMulti !== bMulti ) return aMulti - bMulti;
			return a.start_unix - b.start_unix;
		} );
	}

	function eventsForMonth() {
		var key = ymKey( state.year, state.month );
		var bucket = state.eventCache[ key ] || [];
		var seen = new Set();
		return bucket.filter( function ( ev ) {
			var k = String( ev.id );
			if ( seen.has( k ) ) return false;
			seen.add( k );
			return eventVisible( ev );
		} ).sort( function ( a, b ) {
			return a.start_unix - b.start_unix;
		} );
	}

	/**
	 * Events from today through today+31 days, across all cached months.
	 * Used for the bottom "Upcoming Events" list.
	 *
	 * For recurring events: dedupes by master_id, so only the NEXT occurrence
	 * of each series appears (not all 8 Mondays of Cuban Salsa, just the next one).
	 */
	function upcomingEvents() {
		var todayStart = new Date();
		todayStart.setHours( 0, 0, 0, 0 );
		var todayTs = Math.floor( todayStart.getTime() / 1000 );
		var endTs   = todayTs + ( 31 * 86400 );

		// Collect candidates first, sorted by start_unix.
		var candidates = [];
		Object.keys( state.eventCache ).forEach( function ( key ) {
			( state.eventCache[ key ] || [] ).forEach( function ( ev ) {
				if ( ev.start_unix < todayTs ) return;
				if ( ev.start_unix > endTs ) return;
				if ( ! eventVisible( ev ) ) return;
				candidates.push( ev );
			} );
		} );
		candidates.sort( function ( a, b ) {
			return a.start_unix - b.start_unix;
		} );

		// Now dedupe — but only for a genuinely repeating series. A weekly-pattern
		// event (e.g. Cuban Salsa every Monday) collapses to its next occurrence,
		// by master_id, so it doesn't fill the list with 8 identical rows. A
		// date_list "Multi-day event" (v0.15.0) is the opposite: each day is its
		// own distinct thing worth surfacing on its own — a two-day farmers market
		// should show BOTH Saturday and Sunday, not just Saturday with Sunday
		// silently dropped as if it were "the same thing happening again". So only
		// weekly_pattern occurrences key on master_id; everything else (including
		// date_list occurrences and ordinary non-recurring events) keys on its own
		// id and is never collapsed.
		// Earliest-first sort guarantees we keep the next occurrence of each series.
		var seen = new Set();
		var events = [];
		candidates.forEach( function ( ev ) {
			var key = ( ev.master_id && ev.recurrence_type === 'weekly_pattern' )
				? String( ev.master_id )
				: String( ev.id );
			if ( seen.has( key ) ) return;
			seen.add( key );
			events.push( ev );
		} );
		return events;
	}

	function escapeHtml( s ) {
		if ( s == null ) return '';
		return String( s )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#39;' );
	}

	// ---------- FETCH ----------

	async function ensureMonthLoaded( year, month ) {
		var key = ymKey( year, month );
		if ( state.eventCache[ key ] ) return;

		state.loading = true;

		var start = Math.floor( new Date( year, month - 1, 1 ).getTime() / 1000 ) - 86400;
		var end   = Math.floor( new Date( year, month, 0, 23, 59, 59 ).getTime() / 1000 ) + 86400;

		try {
			var resp = await fetch( data.rest_url + '?start=' + start + '&end=' + end, {
				headers: { 'Accept': 'application/json' }
			} );
			if ( ! resp.ok ) throw new Error( 'HTTP ' + resp.status );
			var json = await resp.json();

			state.eventCache[ key ] = json.events || [];
			// Multi-month events: also bucket into other months they span.
			( json.events || [] ).forEach( function ( ev ) {
				var s = new Date( ev.start_unix * 1000 );
				var e = new Date( ev.end_unix * 1000 );
				var cur = new Date( s.getFullYear(), s.getMonth(), 1 );
				while ( cur <= e ) {
					var k2 = ymKey( cur.getFullYear(), cur.getMonth() + 1 );
					if ( k2 !== key && state.eventCache[ k2 ] ) {
						if ( ! state.eventCache[ k2 ].some( function ( x ) { return x.id === ev.id; } ) ) {
							state.eventCache[ k2 ].push( ev );
						}
					}
					cur.setMonth( cur.getMonth() + 1 );
				}
			} );
			if ( json.categories ) state.categories = json.categories;
		} catch ( e ) {
			console.error( '[LIS Calendar] Fetch failed for ' + key, e );
			state.eventCache[ key ] = [];
		}
		state.loading = false;
	}

	/**
	 * Bulk fetch a whole year — used when opening the year view modal.
	 * Cheaper than 12 separate fetches.
	 */
	async function ensureYearLoaded( year ) {
		// Check if any month in the year isn't cached yet.
		var anyMissing = false;
		for ( var m = 1; m <= 12; m++ ) {
			if ( ! state.eventCache[ ymKey( year, m ) ] ) { anyMissing = true; break; }
		}
		if ( ! anyMissing ) return;

		var start = Math.floor( new Date( year, 0, 1 ).getTime() / 1000 );
		var end   = Math.floor( new Date( year, 11, 31, 23, 59, 59 ).getTime() / 1000 );

		try {
			var resp = await fetch( data.rest_url + '?start=' + start + '&end=' + end );
			if ( ! resp.ok ) throw new Error( 'HTTP ' + resp.status );
			var json = await resp.json();

			// Initialize empty buckets for all months in the year, then distribute events.
			for ( var m = 1; m <= 12; m++ ) {
				if ( ! state.eventCache[ ymKey( year, m ) ] ) {
					state.eventCache[ ymKey( year, m ) ] = [];
				}
			}
			( json.events || [] ).forEach( function ( ev ) {
				var s = new Date( ev.start_unix * 1000 );
				var e = new Date( ev.end_unix * 1000 );
				var cur = new Date( s.getFullYear(), s.getMonth(), 1 );
				while ( cur <= e ) {
					var k2 = ymKey( cur.getFullYear(), cur.getMonth() + 1 );
					if ( state.eventCache[ k2 ] ) {
						if ( ! state.eventCache[ k2 ].some( function ( x ) { return x.id === ev.id; } ) ) {
							state.eventCache[ k2 ].push( ev );
						}
					}
					cur.setMonth( cur.getMonth() + 1 );
				}
			} );
			if ( json.categories ) state.categories = json.categories;
		} catch ( e ) {
			console.error( '[LIS Calendar] Year fetch failed for ' + year, e );
		}
	}

	// ---------- MINI GRID RENDERER (reusable) ----------

	/**
	 * Generate HTML for a mini month grid. Used for the sidebar mini cal AND for each
	 * cell in the year view modal.
	 */
	function buildMiniGridHTML( year, month, opts ) {
		opts = opts || {};
		var html = '<div class="lis-mini-weekrow"><span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span></div>';
		var firstOfMonth = new Date( year, month - 1, 1 );
		var startWeekday = firstOfMonth.getDay();
		var daysInMonth  = new Date( year, month, 0 ).getDate();
		var today = todayIso();

		html += '<div class="lis-mini-days">';
		for ( var i = 0; i < startWeekday; i++ ) {
			html += '<span class="lis-mini-day lis-mini-empty"></span>';
		}
		for ( var d = 1; d <= daysInMonth; d++ ) {
			var iso = isoDate( year, month, d );
			var hasEvents = eventsForDate( iso ).length > 0;
			var cls = 'lis-mini-day';
			if ( iso === today ) cls += ' lis-mini-today';
			if ( iso === state.selectedDate ) cls += ' lis-mini-selected';
			if ( hasEvents ) cls += ' lis-mini-has';
			html += '<span class="' + cls + '" data-date="' + iso + '">' + d + '</span>';
		}
		html += '</div>';
		return html;
	}

	// ---------- MAIN RENDERERS ----------

	function renderMonthLabel() {
		$monthLabel.textContent = MONTH_NAMES[ state.month - 1 ] + ' ' + state.year;
		if ( $miniLabel ) {
			$miniLabel.textContent = MONTH_NAMES[ state.month - 1 ] + ' ' + state.year;
		}
	}

	function renderGrid() {
		var html = '';
		var firstOfMonth = new Date( state.year, state.month - 1, 1 );
		var startWeekday = firstOfMonth.getDay();
		var daysInMonth  = new Date( state.year, state.month, 0 ).getDate();
		var daysInPrev   = new Date( state.year, state.month - 1, 0 ).getDate();
		var today        = todayIso();

		// Render only the number of rows needed to fit the month.
		// 5 rows when the month fits, 6 rows when it needs the extra row.
		var totalCells = Math.ceil( ( startWeekday + daysInMonth ) / 7 ) * 7;

		// Multi-day events get ONE row per week (v1.9.0). Before, each one took a
		// slot on every day it spanned, so two or three festivals filled all
		// visible slots and pushed single-day events behind "+N more". Per week,
		// the multi-day event covering the most days of that week (earliest start
		// on a tie) owns the top row; any other multi-day events that week go in
		// "+N more", and single-day events get the remaining slots.
		var MAX_SLOTS = 3;
		var weekFeatured = {};
		function cellIsoAt( idx ) {
			var d = new Date( state.year, state.month - 1, 1 - startWeekday + idx );
			return isoDate( d.getFullYear(), d.getMonth() + 1, d.getDate() );
		}
		function featuredMultiForWeek( week ) {
			if ( Object.prototype.hasOwnProperty.call( weekFeatured, week ) ) return weekFeatured[ week ];
			var counts = {};
			var byId = {};
			for ( var c = week * 7; c < week * 7 + 7; c++ ) {
				eventsForDate( cellIsoAt( c ) ).forEach( function ( ev ) {
					if ( ev.start_date === ev.end_date ) return;
					var k = String( ev.id );
					counts[ k ] = ( counts[ k ] || 0 ) + 1;
					byId[ k ] = ev;
				} );
			}
			var best = null;
			Object.keys( counts ).forEach( function ( k ) {
				if ( ! best
					|| counts[ k ] > counts[ String( best.id ) ]
					|| ( counts[ k ] === counts[ String( best.id ) ] && byId[ k ].start_unix < best.start_unix ) ) {
					best = byId[ k ];
				}
			} );
			weekFeatured[ week ] = best;
			return best;
		}

		for ( var i = 0; i < totalCells; i++ ) {
			var dayNum, cellYear, cellMonth, isCurMonth;
			if ( i < startWeekday ) {
				dayNum     = daysInPrev - startWeekday + i + 1;
				isCurMonth = false;
				cellYear   = state.month === 1 ? state.year - 1 : state.year;
				cellMonth  = state.month === 1 ? 12 : state.month - 1;
			} else if ( i < startWeekday + daysInMonth ) {
				dayNum     = i - startWeekday + 1;
				isCurMonth = true;
				cellYear   = state.year;
				cellMonth  = state.month;
			} else {
				dayNum     = i - startWeekday - daysInMonth + 1;
				isCurMonth = false;
				cellYear   = state.month === 12 ? state.year + 1 : state.year;
				cellMonth  = state.month === 12 ? 1 : state.month + 1;
			}

			var iso  = isoDate( cellYear, cellMonth, dayNum );
			var evs      = eventsForDate( iso );
			var featured = featuredMultiForWeek( Math.floor( i / 7 ) );
			var multiBar = null;
			var singles  = [];
			var extras   = [];
			evs.forEach( function ( ev ) {
				if ( ev.start_date === ev.end_date ) singles.push( ev );
				else if ( featured && sameEventId( ev.id, featured.id ) ) multiBar = ev;
				else extras.push( ev );
			} );
			var singleSlots = MAX_SLOTS - ( multiBar ? 1 : 0 );
			var shown  = ( multiBar ? [ multiBar ] : [] ).concat( singles.slice( 0, singleSlots ) );
			var hidden = singles.slice( singleSlots ).concat( extras );
			var more   = hidden.length;

			var classes = 'lis-day';
			if ( ! isCurMonth ) classes += ' lis-day-other';
			if ( iso === today ) classes += ' lis-day-today';
			if ( iso === state.selectedDate ) classes += ' lis-day-selected';

			// Keyboard (v1.14.0, idea 40): every day is a focusable button.
			var dayLabel = new Date( iso + 'T12:00:00' ).toLocaleDateString( 'en-US', { weekday: 'long', month: 'long', day: 'numeric' } ) +
				( evs.length ? ', ' + evs.length + ( evs.length === 1 ? ' event' : ' events' ) : ', no events' );
			html += '<div class="' + classes + '" data-date="' + iso + '" role="button" tabindex="0" aria-label="' + escapeHtml( dayLabel ) + '"' + ( iso === state.selectedDate ? ' aria-pressed="true"' : '' ) + '>';
			html += '<div class="lis-day-num">' + dayNum + '</div>';
			html += '<div class="lis-day-events">';

			shown.forEach( function ( ev ) {
				var color = primaryColor( ev );
				var selectedCls = sameEventId( ev.id, state.selectedEventId ) ? ' lis-ev-selected' : '';

				// Multi-day rendering: continuous bar across cells.
				// Visual treatment: round corners only where the bar actually starts/ends in the
				// visible row. Week-wrap (Sat / Sun boundary) forces a visual segment break.
				var classes = 'lis-ev-bar' + selectedCls;
				var showTitle = true;

				if ( ev.start_date !== ev.end_date ) {
					classes += ' lis-ev-multi';
					var weekday = new Date( iso + 'T12:00:00' ).getDay(); // 0 = Sun, 6 = Sat
					var isEventStart = ( iso === ev.start_date );
					var isEventEnd   = ( iso === ev.end_date );
					var visualStart  = isEventStart || weekday === 0; // Sun = new visual segment
					var visualEnd    = isEventEnd   || weekday === 6; // Sat = visual segment ends

					if ( visualStart && visualEnd ) {
						// Single-cell segment (e.g., week-wrap leftover). Show title, round both sides.
						classes += ' lis-ev-multi-solo';
					} else if ( visualStart ) {
						classes += ' lis-ev-multi-start';
					} else if ( visualEnd ) {
						classes += ' lis-ev-multi-end';
					} else {
						classes += ' lis-ev-multi-mid';
					}

					// Title only on visual start (first cell of each segment).
					showTitle = visualStart;
				}

				var titleAttr = ev.title; // tooltip always full title
				var displayText = showTitle ? escapeHtml( ev.title ) : '&nbsp;';

				var barA11y = showTitle ? ' role="button" tabindex="0"' : ' aria-hidden="true"';
				html += '<div class="' + classes + '" data-event-id="' + ev.id + '" style="--lis-ev-cat-color:' + color + '" title="' + escapeHtml( titleAttr ) + '"' + barA11y + '>';
				html += displayText;
				html += '</div>';
			} );

			if ( more > 0 ) {
				html += '<div class="lis-ev-more" data-date="' + iso + '" tabindex="0">';
				html += '+' + more + ' more';
				html += '<div class="lis-more-popup">';
				hidden.forEach( function ( hev ) {
					var hColor = primaryColor( hev );
					var hTime  = compactTimeLabel( hev );
					html += '<div class="lis-more-popup-row" data-popup-event-id="' + hev.id + '" data-popup-date="' + hev.start_date + '" role="button" tabindex="0">';
					html += '<span class="lis-more-popup-swatch" style="--lis-ev-cat-color:' + hColor + '"></span>';
					html += '<span class="lis-more-popup-title">' + escapeHtml( hev.title ) + '</span>';
					if ( hTime ) {
						html += '<span class="lis-more-popup-time">' + escapeHtml( hTime ) + '</span>';
					}
					html += '</div>';
				} );
				html += '</div>'; // .lis-more-popup
				html += '</div>'; // .lis-ev-more
			}

			html += '</div></div>';
		}

		$grid.innerHTML = html;
	}

	function renderMiniGrid() {
		if ( ! $miniGrid ) return;
		$miniGrid.innerHTML = buildMiniGridHTML( state.year, state.month );
	}

	function renderFilters() {
		// Only top-level categories show as filter chips. Children are folded
		// into their parent via parent_categories on each event.
		var parents = state.categories.filter( function ( c ) {
			return ! c.parent || c.parent === 0;
		} );

		// "Other" is always offered, as the last row. It's the submission form's
		// default, so there are usually events behind it — and a filter list that
		// gained and lost a row as you paged between months would be worse than a
		// row that occasionally matches nothing.
		var togglable = parents.concat( [ {
			id:    UNCATEGORIZED_ID,
			name:  'Other',
			color: '#9e9e9e',
			other: true
		} ] );

		var html = '';

		// "Select all" toggle
		var allChecked = state.activeFilters.size === 0;
		var noneChecked = togglable.every( function ( c ) {
			return state.activeFilters.has( c.id );
		} );
		html += '<label class="lis-cal-filter lis-cal-filter-all">';
		html += '<input type="checkbox" data-filter-all ' + ( allChecked ? 'checked' : '' ) + ' />';
		html += '<span class="lis-cal-filter-label">Select all</span>';
		html += '</label>';

		togglable.forEach( function ( cat ) {
			var checked = ! state.activeFilters.has( cat.id ) ? 'checked' : '';
			html += '<label class="lis-cal-filter' + ( cat.other ? ' lis-cal-filter-other' : '' ) + '">';
			html += '<input type="checkbox" data-filter-id="' + cat.id + '" ' + checked + ' />';
			html += '<span class="lis-cal-filter-swatch" style="--lis-ev-cat-color:' + cat.color + '"></span>';
			html += '<span class="lis-cal-filter-label">' + escapeHtml( cat.name ) + '</span>';
			html += '<button type="button" class="lis-cal-filter-only" data-cal-filter-only="' + cat.id + '" aria-label="Show only ' + escapeHtml( cat.name ) + '">only</button>';
			html += '</label>';
		} );

		$filterList.innerHTML = html;

		// Set indeterminate state on Select All when partial.
		var allCb = $filterList.querySelector( '[data-filter-all]' );
		if ( allCb && ! allChecked && ! noneChecked ) {
			allCb.indeterminate = true;
		}
	}

	function renderSidebar() {
		$sidebarTitle.textContent = 'Upcoming Events';

		var upcoming = upcomingEvents();
		var hoistedIds = new Set();
		var hoistedEvents = [];
		var hoistLabel = null;

		if ( state.selectedEventId ) {
			var ev = findEventById( state.selectedEventId );
			if ( ev ) {
				hoistedEvents.push( ev );
				hoistedIds.add( ev.id );
				hoistLabel = escapeHtml( ev.title );
			}
		} else if ( state.selectedDate ) {
			var dayEvs = eventsForDate( state.selectedDate );
			dayEvs.forEach( function ( e ) {
				hoistedEvents.push( e );
				hoistedIds.add( e.id );
			} );
			var parts = state.selectedDate.split( '-' );
			var dObj = new Date( Number( parts[0] ), Number( parts[1] ) - 1, Number( parts[2] ) );
			hoistLabel = dObj.toLocaleDateString( undefined, {
				weekday: 'long', month: 'short', day: 'numeric'
			} );
			if ( dayEvs.length === 0 ) {
				hoistLabel += ' — no events';
			}
		}

		var remaining = upcoming.filter( function ( e ) {
			return ! hoistedIds.has( e.id );
		} );

		if ( hoistedEvents.length === 0 && remaining.length === 0 && ! state.selectedDate ) {
			$sidebarList.innerHTML = '';
			$sidebarEmpty.hidden = false;
			return;
		}
		$sidebarEmpty.hidden = true;

		var html = '';

		// Hoisted section (selected event or selected day)
		if ( hoistLabel ) {
			html += '<div class="lis-sb-hoist-header">';
			html += '<span class="lis-sb-hoist-label">' + hoistLabel + '</span>';
			html += '<button type="button" class="lis-sb-clear" data-clear-selection aria-label="Clear selection">−</button>';
			html += '</div>';

			hoistedEvents.forEach( function ( ev ) {
				html += renderSidebarBlock( ev );
			} );

			if ( remaining.length > 0 ) {
				html += '<div class="lis-sb-separator"><span>Other upcoming</span></div>';
			}
		}

		remaining.forEach( function ( ev ) {
			html += renderSidebarBlock( ev );
		} );

		$sidebarList.innerHTML = html;
	}

	/**
	 * Small inline icons for the expanded detail rows. Stroke-based so they inherit
	 * colour, sized in CSS so a theme reset can't collapse them.
	 */
	/**
	 * Add to calendar (v1.9.0): labeled button that opens a small menu — Google
	 * Calendar link, or an .ics download for Apple Calendar / Outlook. Inline
	 * (1.15.8) = a pill in an expanded card's action row; otherwise the icon
	 * button on the right of a collapsed row.
	 */
	function icsHtml( ev, inline ) {
		// Calendar outline with a large plus centred in the body.
		var icon = '<svg' + ( inline ? ' class="lis-sb-btn-ico"' : '' ) + ' width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' +
			'<rect x="3" y="4" width="18" height="18" rx="2"></rect>' +
			'<line x1="16" y1="2" x2="16" y2="6"></line>' +
			'<line x1="8" y1="2" x2="8" y2="6"></line>' +
			'<line x1="3" y1="10" x2="21" y2="10"></line>' +
			'<line x1="12" y1="13.5" x2="12" y2="19"></line>' +
			'<line x1="9.25" y1="16.25" x2="14.75" y2="16.25"></line>' +
			'</svg>';
		var html = '<div class="lis-ics' + ( inline ? ' lis-sb-ics-inline' : '' ) + '" data-lis-ics>';
		html += '<button type="button" class="' + ( inline ? 'lis-sb-btn lis-sb-btn-outline' : 'lis-sb-ics-btn' ) + '" data-ics-toggle aria-expanded="false" aria-haspopup="true">';
		html += icon + '<span class="lis-sb-ics-label">Add to calendar</span>';
		html += '</button>';
		html += '<div class="lis-ics-menu" hidden>';
		html += '<a class="lis-ics-item" href="' + escapeHtml( googleCalendarUrl( ev ) ) + '" target="_blank" rel="noopener">Google Calendar</a>';
		html += '<button type="button" class="lis-ics-item" data-add-ics="' + ev.id + '">Apple / Outlook (.ics)</button>';
		html += '<span class="lis-ics-status" aria-live="polite"></span>';
		html += '</div>';
		html += '</div>';
		return html;
	}

	function sbIcon( name ) {
		var paths = {
			clock: '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3.5 2"></path>',
			pin:   '<path d="M12 21s-7-5.2-7-10a7 7 0 0 1 14 0c0 4.8-7 10-7 10z"></path><circle cx="12" cy="11" r="2.5"></circle>',
			tag:   '<path d="M3 11V4a1 1 0 0 1 1-1h7l10 10-8 8L3 11z"></path><circle cx="7.5" cy="7.5" r="1.5"></circle>',
			ticket: '<path d="M3 8a2 2 0 0 0 0 4v0a2 2 0 0 1 0 4v2h18v-2a2 2 0 0 1 0-4 2 2 0 0 0 0-4V6H3z"></path><path d="M14 6v12" stroke-dasharray="2 2"></path>'
		};
		return '<svg class="lis-sb-ico" width="15" height="15" viewBox="0 0 24 24" fill="none" ' +
			'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" ' +
			'aria-hidden="true" focusable="false">' + ( paths[ name ] || '' ) + '</svg>';
	}

	/**
	 * Human time for the expanded view: "All day", a same-day range, or a
	 * multi-day span with both dates so a festival doesn't read as a single evening.
	 */
	function fullTimeLabel( ev ) {
		if ( ev.time_tbd ) {
			if ( ev.start_date && ev.end_date && ev.start_date !== ev.end_date ) {
				return 'Time TBD · ' + shortDate( ev.start_unix ) + ' – ' + shortDate( ev.end_unix );
			}
			return 'Time TBD';
		}
		if ( ev.all_day ) {
			if ( ev.start_date && ev.end_date && ev.start_date !== ev.end_date ) {
				return 'All day · ' + shortDate( ev.start_unix ) + ' – ' + shortDate( ev.end_unix );
			}
			return 'All day';
		}
		if ( ev.start_date && ev.end_date && ev.start_date !== ev.end_date ) {
			return shortDate( ev.start_unix ) + ', ' + ev.start_time +
				' – ' + shortDate( ev.end_unix ) + ', ' + ev.end_time;
		}
		return ev.end_time && ev.end_time !== ev.start_time
			? ev.start_time + ' – ' + ev.end_time
			: ev.start_time;
	}

	/**
	 * Short time for date badges and the "+N more" popup: "All day", "Time TBD"
	 * (v1.8.0 — 00:00–23:59 placeholder, see lis_events_is_time_tbd()), or "7PM".
	 */
	function compactTimeLabel( ev ) {
		if ( ev.all_day ) return 'All day';
		if ( ev.time_tbd ) return 'Time TBD';
		return ( ev.start_time || '' ).replace( /:00 /, '' ).replace( / /, '' ).toUpperCase();
	}

	function shortDate( unix ) {
		return new Date( unix * 1000 ).toLocaleDateString( undefined, { month: 'short', day: 'numeric' } );
	}

	function renderSidebarBlock( ev ) {
		var color = primaryColor( ev );
		var expanded = sameEventId( ev.id, state.expandedEventId );
		var d = new Date( ev.start_unix * 1000 );
		var dateLabel, timeLabel;

		var today = new Date();
		today.setHours( 0, 0, 0, 0 );
		var evDate = new Date( d );
		evDate.setHours( 0, 0, 0, 0 );
		var dayDiff = Math.round( ( evDate - today ) / 86400000 );

		if ( ev._lisOngoing )      dateLabel = 'Ongoing';
		else if ( dayDiff === 0 )  dateLabel = 'Today';
		else if ( dayDiff === 1 )  dateLabel = 'Tomorrow';
		else if ( dayDiff > 1 && dayDiff < 7 ) dateLabel = d.toLocaleDateString( undefined, { weekday: 'long' } );
		else                       dateLabel = d.toLocaleDateString( undefined, { month: 'short', day: 'numeric' } );

		timeLabel = compactTimeLabel( ev );

		var html = '<article class="lis-sb-event' + ( expanded ? ' lis-sb-expanded' : '' ) + '" data-sb-event-id="' + ev.id + '">';
		html += '<div class="lis-sb-date-badge" style="--lis-ev-cat-color:' + color + '">';
		html += '<div class="lis-sb-date-label">' + escapeHtml( dateLabel ) + '</div>';
		html += '<div class="lis-sb-date-time">' + escapeHtml( timeLabel ) + '</div>';
		html += '</div>';

		html += '<div class="lis-sb-body">';

		// The title is a real link to the event's own page. Clicking anywhere else on
		// the row expands it in place — so the row gives you a preview and the title
		// gives you the full page, without one stealing the other's click.
		html += '<h4 class="lis-sb-title">';
		html += '<a class="lis-sb-title-link" data-sb-title-link href="' + escapeHtml( ev.permalink ) + '">' + escapeHtml( ev.title ) + '</a>';
		html += '</h4>';
		if ( ev.featured ) html += '<span class="lis-sb-pick">Don’t miss</span>';
		html += repeatsLine( ev );

		if ( ! expanded ) {
			// Collapsed: one tight line of venue + excerpt.
			var metaParts = [];
			if ( ev.price ) {
				metaParts.push( '<span class="lis-sb-price">' + escapeHtml( ev.price ) + '</span>' );
			}
			if ( ev.venue ) {
				metaParts.push( '<span class="lis-sb-venue">' + escapeHtml( ev.venue ) + '</span>' );
			}
			if ( ev.description ) {
				metaParts.push( '<span class="lis-sb-desc-inline">' + escapeHtml( ev.description ) + '</span>' );
			}
			if ( metaParts.length ) {
				html += '<div class="lis-sb-meta">' + metaParts.join( '<span class="lis-sb-meta-sep">·</span>' ) + '</div>';
			}
		} else {
			// Expanded: labelled detail rows, then description, then actions.
			html += '<div class="lis-sb-details">';

			html += '<div class="lis-sb-detail">' + sbIcon( 'clock' ) +
				'<span>' + escapeHtml( fullTimeLabel( ev ) ) + '</span></div>';
			if ( ev.price ) {
				html += '<div class="lis-sb-detail">' + sbIcon( 'ticket' ) +
					'<span>' + escapeHtml( ev.price ) + '</span></div>';
			}

			if ( ev.venue || ev.address ) {
				html += '<div class="lis-sb-detail">' + sbIcon( 'pin' ) + '<span>';
				if ( ev.venue ) {
					html += '<strong>' + escapeHtml( ev.venue ) + '</strong>';
				}
				if ( ev.address ) {
					html += ( ev.venue ? '<br>' : '' ) +
						'<span class="lis-sb-detail-sub">' + escapeHtml( ev.address ) + '</span>';
				}
				html += '</span></div>';
			}

			if ( ev.categories && ev.categories.length ) {
				html += '<div class="lis-sb-detail">' + sbIcon( 'tag' ) + '<span class="lis-sb-cats">';
				ev.categories.forEach( function ( c ) {
					html += '<span class="lis-sb-cat">' +
						'<i style="--lis-ev-cat-color:' + escapeHtml( c.color || '#777' ) + '"></i>' +
						escapeHtml( c.name ) + '</span>';
				} );
				html += '</span></div>';
			}

			if ( ev.attributes && ev.attributes.length ) {
				html += '<div class="lis-sb-attrs">' + ev.attributes.map( function ( a ) {
					return ATTR_CHOICES[ a ] ? '<span class="lis-sb-attr">' + escapeHtml( ATTR_CHOICES[ a ] ) + '</span>' : '';
				} ).join( '' ) + '</div>';
			}

			html += '</div>'; // .lis-sb-details

			if ( ev.description ) {
				html += '<p class="lis-sb-desc">' + escapeHtml( ev.description ) + '</p>';
			}

			// Actions (1.15.8): one row of same-height pills — View event, Add to
			// calendar (with its Google / .ics menu), Save, then outside links.
			html += '<div class="lis-sb-actions">';
			html += '<a class="lis-sb-btn lis-sb-btn-primary" href="' + escapeHtml( ev.permalink ) + '">View event</a>';
			html += icsHtml( ev, true );
			if ( typeof window.lisEventSaved === 'function' ) {
				var saveId = ev.master_id || ev.id;
				var isSaved = window.lisEventSaved( saveId );
				html += '<button type="button" class="lis-sb-btn lis-sb-btn-outline lis-save-event" data-lis-save-event="' + escapeHtml( String( saveId ) ) + '" aria-pressed="' + ( isSaved ? 'true' : 'false' ) + '">' +
					'<svg class="lis-sb-btn-ico lis-save-star" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3.2l2.7 5.5 6 .9-4.35 4.25 1.03 6-5.38-2.83-5.38 2.83 1.03-6L3.3 9.6l6-.9z"></path></svg>' +
					'<span class="lis-save-label">' + ( isSaved ? 'Saved' : 'Save' ) + '</span></button>';
			}
			if ( ev.ticket_url ) {
				html += '<a class="lis-sb-btn lis-sb-btn-outline" href="' + escapeHtml( ev.ticket_url ) + '" target="_blank" rel="noopener" data-lis-tickets>Tickets ↗</a>';
			}
			if ( ev.event_url && ev.event_url !== ev.ticket_url ) {
				html += '<a class="lis-sb-btn lis-sb-btn-outline" href="' + escapeHtml( ev.event_url ) + '" target="_blank" rel="noopener">Website ↗</a>';
			}
			html += '</div>';
		}

		html += '</div>'; // .lis-sb-body

		// Collapsed rows keep the Add to calendar button on the right; expanded
		// rows have it in the action row instead (1.15.8).
		if ( ! expanded ) {
			html += icsHtml( ev, false );
		}

		html += '</article>';
		return html;
	}

	// ---------- LIST VIEW (v1.8.0) ----------

	// ---------- QUICK RANGES + URL STATE (v1.9.0) ----------

	var QUICK_LABELS = { today: 'Today', weekend: 'This weekend', week: 'Next 7 days' };

	function isoOf( d ) {
		return isoDate( d.getFullYear(), d.getMonth() + 1, d.getDate() );
	}

	/**
	 * Today: today. This weekend: Fri–Sun of this week (from today if it's
	 * already Sat/Sun). Next 7 days: today + the following 6 days.
	 */
	function quickRangeBounds( key ) {
		var now = new Date();
		now.setHours( 12, 0, 0, 0 );
		var start = new Date( now );
		var end   = new Date( now );
		if ( key === 'weekend' ) {
			var dow = now.getDay(); // 0 Sun … 6 Sat
			if ( dow === 0 ) {
				// Sunday: just today.
			} else if ( dow === 6 ) {
				end.setDate( end.getDate() + 1 );
			} else {
				start.setDate( start.getDate() + ( 5 - dow ) );
				end.setDate( end.getDate() + ( 7 - dow ) );
			}
		} else if ( key === 'week' ) {
			end.setDate( end.getDate() + 6 );
		}
		return { start: isoOf( start ), end: isoOf( end ) };
	}

	/** Keyword search covers today + 60 days (three cached months at most). */
	function keywordBounds() {
		var d = new Date();
		d.setHours( 12, 0, 0, 0 );
		var start = isoOf( d );
		d.setDate( d.getDate() + 60 );
		return { start: start, end: isoOf( d ) };
	}

	/** Visible events overlapping [startIso, endIso], across cached months. */
	function eventsInRange( startIso, endIso ) {
		var keys = [];
		var cur  = new Date( Number( startIso.substr( 0, 4 ) ), Number( startIso.substr( 5, 2 ) ) - 1, 1 );
		var stop = endIso.substr( 0, 7 );
		while ( keys.length < 3 ) {
			var k = ymKey( cur.getFullYear(), cur.getMonth() + 1 );
			keys.push( k );
			if ( k >= stop ) break;
			cur.setMonth( cur.getMonth() + 1 );
		}
		var seen = new Set();
		var out  = [];
		keys.forEach( function ( k ) {
			( state.eventCache[ k ] || [] ).forEach( function ( ev ) {
				var id = String( ev.id );
				if ( seen.has( id ) ) return;
				if ( ev.end_date < startIso || ev.start_date > endIso ) return;
				if ( ! eventVisible( ev ) ) return;
				seen.add( id );
				out.push( ev );
			} );
		} );
		return out.sort( function ( a, b ) { return a.start_unix - b.start_unix; } );
	}

	async function setQuickRange( key ) {
		if ( ! key || state.quickRange === key ) {
			clearQuickRange();
			render();
			return;
		}
		if ( ! state.quickRange ) state.viewBeforeQuick = state.view;
		state.quickRange = key;
		state.view = 'list';
		state.selectedDate = null;
		state.selectedEventId = null;
		state.expandedEventId = null;
		var b = quickRangeBounds( key );
		state.year  = Number( b.start.substr( 0, 4 ) );
		state.month = Number( b.start.substr( 5, 2 ) );
		render();
		await ensureMonthLoaded( state.year, state.month );
		if ( b.end.substr( 0, 7 ) !== b.start.substr( 0, 7 ) ) {
			await ensureMonthLoaded( Number( b.end.substr( 0, 4 ) ), Number( b.end.substr( 5, 2 ) ) );
		}
		render();
	}

	/**
	 * Keyword search (v1.10.0). Typing switches to the List view (today + 60
	 * days, or the active chip's range); clearing it restores the view.
	 */
	async function setKeyword( value ) {
		var q = String( value || '' ).trim().slice( 0, 80 );
		if ( q === state.keyword ) return;
		var had = !! state.keyword;
		state.keyword = q;
		state.selectedEventId = null;
		state.expandedEventId = null;
		if ( q && ! had && ! state.quickRange ) {
			state.viewBeforeSearch = state.view;
			state.view = 'list';
		} else if ( ! q && had && ! state.quickRange && state.viewBeforeSearch ) {
			state.view = state.viewBeforeSearch;
			state.viewBeforeSearch = null;
		}
		render();
		if ( q && ! state.quickRange ) {
			var kb = keywordBounds();
			var y = Number( kb.start.substr( 0, 4 ) ), m = Number( kb.start.substr( 5, 2 ) );
			for ( var i = 0; i < 3; i++ ) {
				await ensureMonthLoaded( y, m );
				m += 1; if ( m > 12 ) { m = 1; y += 1; }
			}
			if ( state.keyword === q ) render();
		}
	}

	function clearQuickRange() {
		if ( ! state.quickRange ) return;
		state.quickRange = null;
		if ( state.viewBeforeQuick ) state.view = state.viewBeforeQuick;
		state.viewBeforeQuick = null;
	}

	function topLevelCategories() {
		return state.categories.filter( function ( c ) { return ! c.parent || c.parent === 0; } );
	}

	/**
	 * Read ?when= and ?cats= (visible top-level category slugs, "other" for
	 * uncategorized, "none" for nothing) into state before the first render.
	 */
	function readUrlState() {
		var params;
		try { params = new URLSearchParams( window.location.search ); } catch ( e ) { return; }
		var when = params.get( 'when' );
		if ( when && QUICK_LABELS[ when ] ) {
			state.viewBeforeQuick = state.view;
			state.quickRange = when;
			state.view = 'list';
			var b = quickRangeBounds( when );
			state.year  = Number( b.start.substr( 0, 4 ) );
			state.month = Number( b.start.substr( 5, 2 ) );
		}
		var kw = params.get( 'q' );
		if ( kw && kw.trim() ) {
			state.keyword = kw.trim().slice( 0, 80 );
			if ( ! state.quickRange ) { state.viewBeforeSearch = state.view; state.view = 'list'; }
			if ( $search ) $search.value = state.keyword;
		}
		var tags = params.get( 'tags' );
		if ( tags ) {
			tags.split( ',' ).forEach( function ( t ) {
				t = t.trim().toLowerCase();
				if ( ATTR_CHOICES[ t ] ) state.attrFilters.add( t );
			} );
		}
		var cats = params.get( 'cats' );
		if ( cats !== null && cats !== '' ) {
			var want = cats === 'none' ? [] : cats.split( ',' ).map( function ( s ) { return s.trim().toLowerCase(); } );
			state.activeFilters.clear();
			topLevelCategories().forEach( function ( c ) {
				if ( want.indexOf( String( c.slug ).toLowerCase() ) === -1 ) state.activeFilters.add( c.id );
			} );
			if ( want.indexOf( 'other' ) === -1 ) state.activeFilters.add( UNCATEGORIZED_ID );
		}
	}

	/** Mirror the chip + category filters into the URL (replaceState, no reload). */
	function syncUrlState() {
		if ( ! window.history || ! window.history.replaceState || ! window.URL ) return;
		var url;
		try { url = new URL( window.location.href ); } catch ( e ) { return; }
		if ( state.quickRange ) url.searchParams.set( 'when', state.quickRange );
		else url.searchParams.delete( 'when' );
		if ( state.keyword ) url.searchParams.set( 'q', state.keyword );
		else url.searchParams.delete( 'q' );
		if ( state.attrFilters.size ) url.searchParams.set( 'tags', Array.from( state.attrFilters ).join( ',' ) );
		else url.searchParams.delete( 'tags' );
		if ( state.activeFilters.size === 0 ) {
			url.searchParams.delete( 'cats' );
		} else {
			var visible = topLevelCategories().filter( function ( c ) {
				return ! state.activeFilters.has( c.id );
			} ).map( function ( c ) { return c.slug; } );
			if ( ! state.activeFilters.has( UNCATEGORIZED_ID ) ) visible.push( 'other' );
			url.searchParams.set( 'cats', visible.length ? visible.join( ',' ) : 'none' );
		}
		var next = url.pathname + url.search.replace( /%2C/gi, ',' ) + url.hash;
		if ( next !== window.location.pathname + window.location.search + window.location.hash ) {
			window.history.replaceState( window.history.state, '', next );
		}
	}

	/**
	 * Tag chips (v1.11.0). Shows a chip for each tag at least one loaded event
	 * carries (plus any that are on, so they can be turned off again).
	 */
	function renderAttrChips() {
		if ( ! $attrs ) return;
		var used = {};
		Object.keys( state.eventCache ).forEach( function ( k ) {
			( state.eventCache[ k ] || [] ).forEach( function ( ev ) {
				( ev.attributes || [] ).forEach( function ( a ) { used[ a ] = true; } );
			} );
		} );
		var html = '';
		Object.keys( ATTR_CHOICES ).forEach( function ( key ) {
			var on = state.attrFilters.has( key );
			if ( ! used[ key ] && ! on ) return;
			html += '<button type="button" class="lis-cal-attr-chip" data-cal-attr="' + escapeHtml( key ) + '" aria-pressed="' + ( on ? 'true' : 'false' ) + '">'
				+ escapeHtml( ATTR_CHOICES[ key ] ) + '</button>';
		} );
		$attrs.innerHTML = html;
		$attrs.hidden = ! html;
	}

	function toggleAttr( key ) {
		if ( ! ATTR_CHOICES[ key ] ) return;
		if ( state.attrFilters.has( key ) ) state.attrFilters.delete( key );
		else state.attrFilters.add( key );
		state.selectedEventId = null;
		state.expandedEventId = null;
		render();
	}

	function renderQuickChips() {
		if ( ! $quick ) return;
		$quick.querySelectorAll( '[data-cal-quick-range]' ).forEach( function ( btn ) {
			btn.setAttribute( 'aria-pressed', btn.getAttribute( 'data-cal-quick-range' ) === state.quickRange ? 'true' : 'false' );
		} );
	}

	/**
	 * First and last ISO day the List view covers for the displayed month
	 * (v1.9.0): today → month end when the current month is shown, otherwise
	 * the 1st → month end. Never a padding day from a neighbouring month.
	 */
	function agendaRange() {
		if ( state.quickRange ) {
			var q = quickRangeBounds( state.quickRange );
			return { start: q.start, end: q.end, first: q.start, clipped: false, quick: true };
		}
		if ( state.keyword ) {
			var kb = keywordBounds();
			return { start: kb.start, end: kb.end, first: kb.start, clipped: false, search: true };
		}
		var first = isoDate( state.year, state.month, 1 );
		var last  = isoDate( state.year, state.month, new Date( state.year, state.month, 0 ).getDate() );
		var today = todayIso();
		var start = first;
		if ( ! state.agendaShowPast && today > first && today <= last ) {
			start = today;
		}
		return { start: start, end: last, first: first, clipped: start !== first };
	}

	/**
	 * Events for the List view. Single- and multi-day events that start inside
	 * the range are listed by start time; a multi-day event already running when
	 * the range opens is listed once at the top as "Ongoing" rather than under
	 * its real (earlier, possibly previous-month) start date.
	 */
	function agendaEvents( range ) {
		var ongoing = [];
		var starting = [];
		eventsInRange( range.start, range.end ).forEach( function ( ev ) {
			if ( ev.end_date < range.start || ev.start_date > range.end ) return;
			if ( ev.start_date < range.start ) {
				ongoing.push( Object.assign( {}, ev, { _lisOngoing: true } ) );
			} else {
				starting.push( ev );
			}
		} );
		ongoing.sort( function ( a, b ) { return a.end_unix - b.end_unix; } );
		return ongoing.concat( starting );
	}

	/**
	 * Collapse repeats in the List view (v1.11.0, idea 8). A weekly series — or
	 * separate posts with the same title, venue, weekday and start time — shows
	 * once, at its first date in the range, with the later dates listed on the
	 * row. A second post for the same title + venue on the same day is a
	 * duplicate and is dropped.
	 */
	function repeatKey( ev ) {
		if ( ev._lisOngoing ) return null;
		if ( ev.master_id && ev.recurrence_type && ev.recurrence_type !== 'date_list' ) return 'm' + ev.master_id;
		var title = String( ev.title || '' ).toLowerCase().replace( /[^a-z0-9]+/g, ' ' ).trim();
		if ( ! title ) return null;
		var venue = String( ev.venue || '' ).toLowerCase().replace( /[^a-z0-9]+/g, ' ' ).trim();
		var day = new Date( ev.start_unix * 1000 ).getDay();
		return 't' + title + '|' + venue + '|' + day + '|' + ( ev.all_day ? 'all' : ev.start_time );
	}

	function collapseRepeats( evs ) {
		var firstByKey = {};
		var out = [];
		evs.forEach( function ( ev ) {
			var key = repeatKey( ev );
			if ( key === null ) { out.push( ev ); return; }
			var first = firstByKey[ key ];
			if ( ! first ) {
				first = Object.assign( {}, ev, { _lisRepeats: [] } );
				firstByKey[ key ] = first;
				out.push( first );
				return;
			}
			if ( ev.start_date === first.start_date || first._lisRepeats.indexOf( ev.start_date ) !== -1 ) return;
			first._lisRepeats.push( ev.start_date );
		} );
		return out;
	}

	function repeatsLine( ev ) {
		if ( ! ev._lisRepeats || ! ev._lisRepeats.length ) return '';
		var dates = ev._lisRepeats.map( function ( iso ) {
			return new Date( iso + 'T12:00:00' ).toLocaleDateString( undefined, { month: 'short', day: 'numeric' } );
		} );
		var shown = dates.slice( 0, 3 ).join( ', ' ) + ( dates.length > 3 ? ' + ' + ( dates.length - 3 ) + ' more' : '' );
		return '<div class="lis-sb-repeats">↻ ' + ( ev.recurrence_summary ? escapeHtml( ev.recurrence_summary ) + ' · ' : '' )
			+ 'also ' + escapeHtml( shown ) + '</div>';
	}

	/**
	 * List view rows under day headings, and — on a busy day (4+ events across
	 * two or more parts of the day) — Morning / Afternoon / Evening sub-heads
	 * (v1.11.0, idea 7). Running multi-day events sit under "Happening now".
	 */
	function siteHour( ev ) {
		var m = /^(\d{1,2})(?::\d{2})?\s*([ap])\.?m/i.exec( String( ev.start_time || '' ).trim() );
		if ( ! m ) {
			var m24 = /^(\d{1,2}):\d{2}$/.exec( String( ev.start_time || '' ).trim() );
			return m24 ? parseInt( m24[1], 10 ) : new Date( ev.start_unix * 1000 ).getHours();
		}
		var h = parseInt( m[1], 10 ) % 12;
		return m[2].toLowerCase() === 'p' ? h + 12 : h;
	}

	function dayPart( ev ) {
		if ( ev.all_day || ev.time_tbd ) return 'All day';
		// Read the hour from the site-local start_time ("11:00 am"), not from
		// start_unix: getHours() uses the visitor's time zone, so an 11 AM
		// Pacific event landed under "Afternoon" for a Mountain-time visitor.
		var h = siteHour( ev );
		return h < 12 ? 'Morning' : ( h < 17 ? 'Afternoon' : 'Evening' );
	}

	function dayHeading( iso ) {
		var d = new Date( iso + 'T12:00:00' );
		var today = todayIso();
		var t = new Date( today + 'T12:00:00' );
		var diff = Math.round( ( d - t ) / 86400000 );
		var full = d.toLocaleDateString( undefined, { weekday: 'long', month: 'long', day: 'numeric' } );
		if ( diff === 0 ) return 'Today · ' + full;
		if ( diff === 1 ) return 'Tomorrow · ' + full;
		return full;
	}

	function agendaRowsHtml( evs ) {
		var perDay = {};
		evs.forEach( function ( ev ) {
			if ( ev._lisOngoing ) return;
			var d = perDay[ ev.start_date ] || ( perDay[ ev.start_date ] = { n: 0, parts: {} } );
			d.n++;
			d.parts[ dayPart( ev ) ] = true;
		} );
		var html = '';
		var lastDay = null;
		var lastPart = null;
		evs.forEach( function ( ev ) {
			var day = ev._lisOngoing ? 'ongoing' : ev.start_date;
			if ( day !== lastDay ) {
				html += '<h3 class="lis-cal-agenda-day">' + escapeHtml( day === 'ongoing' ? 'Happening now' : dayHeading( day ) ) + '</h3>';
				lastDay = day;
				lastPart = null;
			}
			var info = perDay[ day ];
			if ( info && info.n >= 4 && Object.keys( info.parts ).length >= 2 ) {
				var part = dayPart( ev );
				if ( part !== lastPart ) {
					html += '<p class="lis-cal-agenda-part" role="heading" aria-level="4">' + part + '</p>';
					lastPart = part;
				}
			}
			html += renderSidebarBlock( ev );
		} );
		return html;
	}

	/**
	 * "Don't miss this week" (v1.11.0, idea 9): featured events in the next 7
	 * days, above the List view when it's showing the current month unfiltered
	 * by chip, search or tag. Category filters still apply.
	 */
	function picksHtml( range ) {
		if ( range.quick || range.search || state.attrFilters.size ) return '';
		var today = todayIso();
		if ( today < range.first || today > range.end ) return '';
		var d = new Date( today + 'T12:00:00' );
		d.setDate( d.getDate() + 7 );
		var seen = {};
		var picks = eventsInRange( today, isoOf( d ) ).filter( function ( ev ) {
			if ( ! ev.featured ) return false;
			var k = ev.master_id ? 'm' + ev.master_id : 'e' + ev.id;
			if ( seen[ k ] || ev.end_unix * 1000 < Date.now() ) return false;
			seen[ k ] = true;
			return true;
		} ).slice( 0, 4 );
		if ( ! picks.length ) return '';
		var html = '<section class="lis-cal-picks" aria-labelledby="lis-cal-picks-title"><h3 class="lis-cal-picks-title" id="lis-cal-picks-title">Don’t miss this week</h3><ul>';
		picks.forEach( function ( ev ) {
			var when = new Date( ev.start_unix * 1000 ).toLocaleDateString( undefined, { weekday: 'short' } ) + ' ' + compactTimeLabel( ev );
			html += '<li><a href="' + escapeHtml( ev.permalink ) + '">' + escapeHtml( ev.title ) + '</a>'
				+ '<span>' + escapeHtml( when ) + ( ev.venue ? ' · ' + escapeHtml( ev.venue ) : '' ) + '</span></li>';
		} );
		return html + '</ul></section>';
	}

	/** Empty List view text: says why (search, filters, range). */
	function emptyMessage( range ) {
		if ( state.keyword ) {
			return 'No events match “' + escapeHtml( state.keyword ) + '”' + ( state.activeFilters.size ? ' in the selected categories.' : '.' )
				+ ' <button type="button" class="lis-cal-quick-clear" data-cal-search-clear>Clear search</button>';
		}
		if ( state.attrFilters.size ) {
			return 'No events with ' + Array.from( state.attrFilters ).map( function ( k ) { return '“' + escapeHtml( ATTR_CHOICES[ k ] || k ) + '”'; } ).join( ' + ' ) + ' here.'
				+ ' <button type="button" class="lis-cal-quick-clear" data-cal-attrs-clear>Clear tags</button>';
		}
		if ( state.activeFilters.size ) {
			return 'No events match these filters.'
				+ ' <button type="button" class="lis-cal-quick-clear" data-cal-filters-reset>Show all categories</button>';
		}
		return range.quick ? 'No events in this range.' : ( range.clipped ? 'No more events this month.' : 'No events this month.' );
	}

	/**
	 * List view: the displayed month's events as the same rows the Upcoming list
	 * uses, in place of the grid. Month nav, filters and Today all still apply.
	 */
	function renderAgenda() {
		if ( ! $agenda ) return;
		var isList = state.view === 'list';
		$root.classList.toggle( 'lis-cal-view-list', isList );
		$agenda.hidden = ! isList;
		if ( $viewToggle ) {
			$viewToggle.querySelectorAll( '[data-cal-view]' ).forEach( function ( btn ) {
				btn.setAttribute( 'aria-pressed', btn.getAttribute( 'data-cal-view' ) === state.view ? 'true' : 'false' );
			} );
		}
		if ( ! isList ) {
			$agenda.innerHTML = '';
			return;
		}
		var range = agendaRange();
		var evs   = collapseRepeats( agendaEvents( range ) );
		var html  = '';
		if ( range.quick ) {
			html += '<p class="lis-cal-quick-summary">Showing <strong>' + escapeHtml( QUICK_LABELS[ state.quickRange ] ) + '</strong>'
				+ ( state.keyword ? ' matching <strong>“' + escapeHtml( state.keyword ) + '”</strong>' : '' )
				+ ' · <button type="button" class="lis-cal-quick-clear" data-cal-quick-clear>Show full month</button></p>';
		}
		if ( range.search ) {
			html += '<p class="lis-cal-quick-summary">Events matching <strong>“' + escapeHtml( state.keyword ) + '”</strong> in the next 60 days'
				+ ' · <button type="button" class="lis-cal-quick-clear" data-cal-search-clear>Clear search</button></p>';
		}
		html += picksHtml( range );
		if ( range.clipped ) {
			html += '<button type="button" class="lis-cal-agenda-earlier" data-agenda-earlier>Show earlier events this month</button>';
		}
		html += evs.length
			? agendaRowsHtml( evs )
			: '<p class="lis-cal-agenda-empty">' + emptyMessage( range ) + '</p>';
		$agenda.innerHTML = html;
	}

	/**
	 * Scroll the List view to today's first event (or the next one after
	 * today). Used by the Today button.
	 */
	function scrollAgendaToToday() {
		if ( ! $agenda || state.view !== 'list' ) return;
		var rows = $agenda.querySelectorAll( '[data-sb-event-id]' );
		var target = null;
		var evs = collapseRepeats( agendaEvents( agendaRange() ) );
		var today = todayIso();
		for ( var i = 0; i < evs.length && i < rows.length; i++ ) {
			if ( evs[ i ].start_date >= today ) { target = rows[ i ]; break; }
		}
		target = target || rows[0] || $agenda;
		var reduced = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		window.requestAnimationFrame( function () {
			if ( target.scrollIntoView ) target.scrollIntoView( { behavior: reduced ? 'auto' : 'smooth', block: 'start' } );
		} );
	}

	function setView( view, chosen ) {
		if ( view !== 'month' && view !== 'list' ) return;
		// Choosing Month (or List) by hand leaves the quick range.
		if ( chosen && state.quickRange ) {
			state.quickRange = null;
			state.viewBeforeQuick = null;
		}
		state.view = view;
		if ( chosen ) state.viewChosen = true;
		render();
	}

	// ---------- YEAR VIEW MODAL ----------

	function renderYearView() {
		if ( ! state.yearModalOpen ) return;
		$yearLabel.textContent = state.yearModalYear;

		var html = '';
		for ( var m = 1; m <= 12; m++ ) {
			var isCurrent = ( state.yearModalYear === state.year && m === state.month );
			var cls = 'lis-year-month' + ( isCurrent ? ' lis-year-month-current' : '' );
			html += '<button type="button" class="' + cls + '" data-year-month="' + m + '">';
			html += '<div class="lis-year-month-label">' + MONTH_SHORT[ m - 1 ] + '</div>';
			html += '<div class="lis-year-month-grid">';
			html += buildMiniGridHTML( state.yearModalYear, m );
			html += '</div>';
			html += '</button>';
		}
		$yearGrid.innerHTML = html;
	}

	async function openYearModal() {
		state.yearModalOpen = true;
		state.yearModalYear = state.year;
		$yearModal.hidden = false;
		document.body.style.overflow = 'hidden';
		// Render skeleton immediately so user sees something.
		renderYearView();
		// Fetch full year then re-render so dots are accurate.
		await ensureYearLoaded( state.yearModalYear );
		renderYearView();
	}

	function closeYearModal() {
		state.yearModalOpen = false;
		$yearModal.hidden = true;
		document.body.style.overflow = '';
	}

	async function navigateYearModal( delta ) {
		state.yearModalYear += delta;
		renderYearView();
		await ensureYearLoaded( state.yearModalYear );
		renderYearView();
	}

	async function selectMonthFromYearModal( month ) {
		state.year  = state.yearModalYear;
		state.month = month;
		clearQuickRange();
		state.agendaShowPast = false;
		state.selectedDate = null;
		state.selectedEventId = null;
		state.expandedEventId = null;
		closeYearModal();
		await ensureMonthLoaded( state.year, state.month );
		render();
	}

	// ---------- TOP-LEVEL RENDER ----------

	function render() {
		renderQuickChips();
		renderAttrChips();
		renderMonthLabel();
		renderFilters();
		renderGrid();
		renderAgenda();
		renderMiniGrid();
		renderSidebar();
		if ( state.yearModalOpen ) renderYearView();
		syncUrlState();
	}

	// ---------- NAVIGATION ----------

	async function navigateMonth( delta ) {
		var m = state.month + delta;
		var y = state.year;
		while ( m < 1 )  { m += 12; y -= 1; }
		while ( m > 12 ) { m -= 12; y += 1; }
		clearQuickRange();
		state.month = m;
		state.year  = y;
		state.agendaShowPast = false;
		state.selectedDate = null;
		state.selectedEventId = null;
		state.expandedEventId = null;

		await ensureMonthLoaded( y, m );
		ensureMonthLoaded( m === 12 ? y + 1 : y, m === 12 ? 1 : m + 1 );
		ensureMonthLoaded( m === 1  ? y - 1 : y, m === 1  ? 12 : m - 1 );

		render();
	}

	async function goToToday() {
		var now = new Date();
		clearQuickRange();
		state.month = now.getMonth() + 1;
		state.year  = now.getFullYear();
		state.agendaShowPast = false;
		state.selectedDate = todayIso();
		state.selectedEventId = null;
		state.expandedEventId = null;
		await ensureMonthLoaded( state.year, state.month );
		render();
		scrollAgendaToToday();
	}

	// ---------- ICS DOWNLOAD ----------

	/**
	 * Google Calendar "add event" link (v1.9.0). All-day events use the
	 * date-only form with an exclusive end date, as Google expects.
	 */
	function googleCalendarUrl( ev ) {
		var utc = function ( unix ) {
			return new Date( unix * 1000 ).toISOString().replace( /[-:]/g, '' ).replace( /\.\d{3}/, '' );
		};
		var start = ev.start_unix;
		var end   = ev.end_unix && ev.end_unix > ev.start_unix ? ev.end_unix : ev.start_unix + 3600;
		var dates;
		if ( ev.all_day && ev.start_date ) {
			var endDay = new Date( ( ev.end_date || ev.start_date ) + 'T12:00:00' );
			endDay.setDate( endDay.getDate() + 1 );
			dates = ev.start_date.replace( /-/g, '' ) + '/' + isoDate( endDay.getFullYear(), endDay.getMonth() + 1, endDay.getDate() ).replace( /-/g, '' );
		} else {
			dates = utc( start ) + '/' + utc( end );
		}
		var params = [
			'action=TEMPLATE',
			'text=' + encodeURIComponent( ev.title || '' ),
			'dates=' + dates,
			'details=' + encodeURIComponent( ( ev.description ? ev.description + '\n\n' : '' ) + ( ev.permalink || '' ) ),
			'location=' + encodeURIComponent( [ ev.venue, ev.address ].filter( Boolean ).join( ', ' ) )
		];
		return 'https://calendar.google.com/calendar/render?' + params.join( '&' );
	}

	function closeIcsMenus( except ) {
		$root.querySelectorAll( '[data-lis-ics]' ).forEach( function ( wrap ) {
			if ( wrap === except ) return;
			var menu = wrap.querySelector( '.lis-ics-menu' );
			var btn  = wrap.querySelector( '[data-ics-toggle]' );
			if ( menu ) menu.hidden = true;
			if ( btn ) btn.setAttribute( 'aria-expanded', 'false' );
		} );
	}

	function downloadIcs( ev ) {
		var fmt = function ( unix ) {
			var d = new Date( unix * 1000 );
			return d.getUTCFullYear()
				+ String( d.getUTCMonth() + 1 ).padStart( 2, '0' )
				+ String( d.getUTCDate() ).padStart( 2, '0' )
				+ 'T'
				+ String( d.getUTCHours() ).padStart( 2, '0' )
				+ String( d.getUTCMinutes() ).padStart( 2, '0' )
				+ '00Z';
		};
		var esc = function ( s ) {
			return String( s || '' ).replace( /\\/g, '\\\\' ).replace( /,/g, '\\,' ).replace( /;/g, '\\;' ).replace( /\n/g, '\\n' );
		};

		var lines = [
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//Living in Sandpoint//LIS Events//EN',
			'BEGIN:VEVENT',
			'UID:lis-event-' + ev.id + '@livinginsandpoint.com',
			'DTSTAMP:' + fmt( Math.floor( Date.now() / 1000 ) ),
			'DTSTART:' + fmt( ev.start_unix ),
			'DTEND:' + fmt( ev.end_unix ),
			'SUMMARY:' + esc( ev.title ),
			'DESCRIPTION:' + esc( ev.description ),
			'LOCATION:' + esc( [ ev.venue, ev.address ].filter( Boolean ).join( ', ' ) ),
			'URL:' + esc( ev.permalink ),
			'END:VEVENT',
			'END:VCALENDAR'
		];

		var blob = new Blob( [ lines.join( '\r\n' ) ], { type: 'text/calendar;charset=utf-8' } );
		var url  = URL.createObjectURL( blob );
		var a    = document.createElement( 'a' );
		a.href = url;
		a.download = ev.title.replace( /[^a-z0-9]/gi, '-' ).toLowerCase() + '.ics';
		document.body.appendChild( a );
		a.click();
		document.body.removeChild( a );
		URL.revokeObjectURL( url );
	}

	/**
	 * Compare two event ids safely.
	 *
	 * Ordinary events carry an integer id straight from PHP; recurring occurrences
	 * carry a compound string ("1234-20260622"); and anything read back out of a
	 * data-attribute is always a string. A strict === between those silently
	 * returns false for every ordinary event, which is what broke both the grid's
	 * selected-highlight and the list's expand state until v0.13.1.
	 */
	function sameEventId( a, b ) {
		return a !== null && b !== null && a !== undefined && b !== undefined
			&& String( a ) === String( b );
	}

	function findEventById( id ) {
		var key = String( id );
		for ( var bucket in state.eventCache ) {
			var found = state.eventCache[ bucket ].find( function ( e ) { return String( e.id ) === key; } );
			if ( found ) return found;
		}
		return null;
	}

	// ---------- WIRING ----------

	function init() {
		$btnPrev.addEventListener( 'click', function () { navigateMonth( -1 ); } );
		$btnNext.addEventListener( 'click', function () { navigateMonth( 1 ); } );
		$btnToday.addEventListener( 'click', goToToday );

		if ( $btnAdd ) {
			$btnAdd.setAttribute( 'href', data.submit_url );
		}

		// Mini calendar — entire block is one button that opens the year view.
		if ( $miniTrigger ) {
			$miniTrigger.addEventListener( 'click', openYearModal );
		}

		// Year modal controls
		if ( $yearOverlay ) $yearOverlay.addEventListener( 'click', closeYearModal );
		if ( $yearClose ) $yearClose.addEventListener( 'click', closeYearModal );
		if ( $yearPrev ) $yearPrev.addEventListener( 'click', function () { navigateYearModal( -1 ); } );
		if ( $yearNext ) $yearNext.addEventListener( 'click', function () { navigateYearModal( 1 ); } );

		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && state.yearModalOpen ) closeYearModal();
			if ( e.key === 'Escape' ) closeIcsMenus( null );
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '[data-lis-ics]' ) ) closeIcsMenus( null );
		} );

		$yearGrid.addEventListener( 'click', function ( e ) {
			var monthBtn = e.target.closest( '[data-year-month]' );
			if ( ! monthBtn ) return;
			var m = Number( monthBtn.getAttribute( 'data-year-month' ) );
			selectMonthFromYearModal( m );
		} );

		// Subscribe picker (v1.26.0): point both buttons at the picked feed.
		var $subFeed = $root.querySelector( '[data-lis-sub-feed]' );
		if ( $subFeed ) {
			$subFeed.addEventListener( 'change', function () {
				var box = $subFeed.closest( '[data-lis-sub]' );
				var ics = box.querySelector( '[data-lis-subscribe="ics"]' );
				var g = box.querySelector( '[data-lis-subscribe="google"]' );
				if ( ics ) ics.setAttribute( 'href', $subFeed.value );
				if ( g ) g.setAttribute( 'href', 'https://calendar.google.com/calendar/render?cid=' + encodeURIComponent( $subFeed.value ) );
			} );
		}

		// Filter checkboxes — supports Select all + individual category toggles
		// "only" (v1.10.0): hide every other category, including Other.
		$filterList.addEventListener( 'click', function ( e ) {
			var only = e.target.closest( '[data-cal-filter-only]' );
			if ( ! only ) return;
			e.preventDefault();
			var keep = Number( only.getAttribute( 'data-cal-filter-only' ) );
			state.activeFilters.clear();
			topLevelCategories().forEach( function ( c ) {
				if ( c.id !== keep ) state.activeFilters.add( c.id );
			} );
			if ( keep !== UNCATEGORIZED_ID ) state.activeFilters.add( UNCATEGORIZED_ID );
			render();
			var again = $filterList.querySelector( '[data-filter-id="' + keep + '"]' );
			if ( again ) again.focus();
		} );

		$filterList.addEventListener( 'change', function ( e ) {
			var cb = e.target;
			if ( cb.matches( '[data-filter-all]' ) ) {
				if ( cb.checked ) {
					state.activeFilters.clear();
				} else {
					var parents = state.categories.filter( function ( c ) {
						return ! c.parent || c.parent === 0;
					} );
					parents.forEach( function ( c ) {
						state.activeFilters.add( c.id );
					} );
					// Deselect-all has to hide "Other" too, or unticking everything
					// still leaves the uncategorized events on screen.
					state.activeFilters.add( UNCATEGORIZED_ID );
				}
				render();
				return;
			}
			if ( cb.matches( '[data-filter-id]' ) ) {
				var id = Number( cb.getAttribute( 'data-filter-id' ) );
				if ( cb.checked ) {
					state.activeFilters.delete( id );
				} else {
					state.activeFilters.add( id );
				}
				render();
			}
		} );

		// Keyboard (v1.14.0, idea 40): Enter / Space on a focused day, event bar
		// or "+N more" row acts like a click.
		$grid.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'Enter' && e.key !== ' ' ) return;
			var t = e.target;
			if ( ! t.matches || ! t.matches( '.lis-day[data-date], [data-event-id][role="button"], [data-popup-event-id], .lis-ev-more' ) ) return;
			e.preventDefault();
			// The grid re-renders on click; put focus back on the same day.
			var cell = t.closest( '.lis-day' );
			var date = cell ? cell.getAttribute( 'data-date' ) : null;
			t.click();
			if ( date ) {
				var again = $grid.querySelector( '.lis-day[data-date="' + date + '"]' );
				if ( again && document.activeElement !== again && ! again.contains( document.activeElement ) ) again.focus();
			}
		} );

		// Main grid clicks
		$grid.addEventListener( 'click', function ( e ) {
			var bar = e.target.closest( '[data-event-id]' );
			if ( bar ) {
				var id = bar.getAttribute( 'data-event-id' );
				var barWasSelected = sameEventId( state.selectedEventId, id );
				// From the grid: hoist it AND open it, since you're being taken to a
				// list that may be off-screen and want to land on the thing you picked.
				state.selectedEventId = barWasSelected ? null : id;
				state.expandedEventId = barWasSelected ? null : id;
				var ev = findEventById( id );
				if ( ev ) state.selectedDate = ev.start_date;
				render();
				if ( ! barWasSelected ) {
					scrollSidebarToSelected();
				}
				return;
			}
			var popupRow = e.target.closest( '.lis-more-popup-row' );
			if ( popupRow ) {
				e.stopPropagation();
				var pid = popupRow.getAttribute( 'data-popup-event-id' );
				state.selectedEventId = pid;
				state.expandedEventId = pid;
				state.selectedDate = popupRow.getAttribute( 'data-popup-date' );
				render();
				scrollSidebarToSelected();
				return;
			}
			var more = e.target.closest( '[data-cal-grid] .lis-ev-more' );
			if ( more ) {
				state.selectedDate = more.getAttribute( 'data-date' );
				state.selectedEventId = null;
				state.expandedEventId = null;
				render();
				scrollSidebarToSelected();
				return;
			}
			var day = e.target.closest( '.lis-day' );
			if ( day ) {
				var date = day.getAttribute( 'data-date' );
				var dayWasSelected = state.selectedDate === date;
				state.selectedDate = dayWasSelected ? null : date;
				state.selectedEventId = null;
				// A day selection shows several events collapsed; leaving one expanded
				// from an earlier click would be arbitrary.
				state.expandedEventId = null;
				render();
				if ( ! dayWasSelected ) {
					scrollSidebarToSelected();
				}
			}
		} );

		// Mini cal is one big button (opens year view). No per-day handling.

		// Sidebar (now at bottom) clicks — the list view's rows share the handler.
		function onEventListClick( e ) {
			var clearBtn = e.target.closest( '[data-clear-selection]' );
			if ( clearBtn ) {
				e.stopPropagation();
				state.selectedEventId = null;
				state.expandedEventId = null;
				state.selectedDate = null;
				render();
				return;
			}
			if ( e.target.closest( '[data-cal-quick-clear]' ) ) {
				clearQuickRange();
				render();
				return;
			}
			if ( e.target.closest( '[data-cal-search-clear]' ) ) {
				setKeyword( '' );
				if ( $search ) { $search.value = ''; $search.focus(); }
				return;
			}
			if ( e.target.closest( '[data-cal-attrs-clear]' ) ) {
				state.attrFilters.clear();
				render();
				return;
			}
			if ( e.target.closest( '[data-cal-filters-reset]' ) ) {
				state.activeFilters.clear();
				render();
				return;
			}
			if ( e.target.closest( '[data-agenda-earlier]' ) ) {
				state.agendaShowPast = true;
				render();
				return;
			}
			var icsToggle = e.target.closest( '[data-ics-toggle]' );
			if ( icsToggle ) {
				e.stopPropagation();
				var wrap = icsToggle.closest( '[data-lis-ics]' );
				var menu = wrap && wrap.querySelector( '.lis-ics-menu' );
				if ( menu ) {
					var open = menu.hidden;
					closeIcsMenus( wrap );
					menu.hidden = ! open;
					icsToggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
					if ( open ) {
						var first = menu.querySelector( '.lis-ics-item' );
						if ( first ) first.focus();
					}
				}
				return;
			}
			var ics = e.target.closest( '[data-add-ics]' );
			if ( ics ) {
				e.stopPropagation();
				var ev = findEventById( ics.getAttribute( 'data-add-ics' ) );
				if ( ev ) {
					downloadIcs( ev );
					var status = ics.parentNode.querySelector( '.lis-ics-status' );
					if ( status ) status.textContent = 'Downloaded — open the file to add it.';
				}
				return;
			}
			if ( e.target.closest( '.lis-ics-menu' ) ) {
				return; // Google link handled by the a[href] bail below; padding clicks do nothing.
			}
			// Any real link inside a row — the title, "View event", "Website" — is a
			// navigation, not a toggle. Bail before the expand/collapse branch so the
			// browser just follows it.
			if ( e.target.closest( 'a[href]' ) ) {
				return;
			}
			var block = e.target.closest( '[data-sb-event-id]' );
			if ( block ) {
				var id = block.getAttribute( 'data-sb-event-id' );
				// Expand in place. Deliberately does NOT touch selectedEventId or
				// selectedDate, and does not scroll: the row you clicked has to stay
				// exactly where it is under the cursor. Reordering the list out from
				// under a click is what made this feel like it "jumped".
				state.expandedEventId = sameEventId( state.expandedEventId, id ) ? null : id;
				render();
			}
		}
		$sidebarList.addEventListener( 'click', onEventListClick );
		if ( $agenda ) $agenda.addEventListener( 'click', onEventListClick );

		// Upcoming / Month toggle (v1.11.0, idea 3): every device opens on the
		// Month grid, phones on Upcoming (v1.15.7). ?view= picks one; a manual pick is remembered
		// in this browser (a convenience only — no storage, no problem).
		if ( $viewToggle ) {
			$viewToggle.hidden = false;
			$viewToggle.addEventListener( 'click', function ( e ) {
				var btn = e.target.closest( '[data-cal-view]' );
				if ( ! btn ) return;
				setView( btn.getAttribute( 'data-cal-view' ), true );
				try { window.localStorage.setItem( VIEW_STORAGE_KEY, state.view ); } catch ( err ) {}
			} );
			var urlView = null;
			try { urlView = new URLSearchParams( window.location.search ).get( 'view' ); } catch ( err ) {}
			var savedView = null;
			try { savedView = window.localStorage.getItem( VIEW_STORAGE_KEY ); } catch ( err ) {}
			var startView = urlView || savedView;
			var isPhone = !! ( window.matchMedia && window.matchMedia( '(max-width: 767px)' ).matches );
			state.view = ( startView === 'month' || startView === 'list' ) ? startView : ( isPhone ? 'list' : 'month' );
		}

		if ( $quick ) {
			$quick.hidden = false;
			if ( $search ) {
				$search.hidden = false;
				var searchTimer = null;
				$search.addEventListener( 'input', function () {
					clearTimeout( searchTimer );
					searchTimer = setTimeout( function () { setKeyword( $search.value ); }, 180 );
				} );
				$search.addEventListener( 'keydown', function ( e ) {
					if ( e.key === 'Escape' && $search.value ) { $search.value = ''; setKeyword( '' ); }
				} );
			}
			$quick.addEventListener( 'click', function ( e ) {
				var chip = e.target.closest( '[data-cal-quick-range]' );
				if ( chip ) setQuickRange( chip.getAttribute( 'data-cal-quick-range' ) );
			} );
		}

		if ( $attrs ) {
			$attrs.addEventListener( 'click', function ( e ) {
				var chip = e.target.closest( '[data-cal-attr]' );
				if ( chip ) toggleAttr( chip.getAttribute( 'data-cal-attr' ) );
			} );
		}

		readUrlState();
		render();

		if ( state.keyword && ! state.quickRange ) {
			state.keyword = state.keyword + ' ';
			setKeyword( state.keyword.trim() ); // loads today + 60 days, then re-renders
		}

		if ( state.quickRange ) {
			var qb = quickRangeBounds( state.quickRange );
			if ( qb.end.substr( 0, 7 ) !== qb.start.substr( 0, 7 ) ) {
				ensureMonthLoaded( Number( qb.end.substr( 0, 4 ) ), Number( qb.end.substr( 5, 2 ) ) ).then( render );
			}
		}

		// Background prefetch adjacent months
		ensureMonthLoaded( state.month === 12 ? state.year + 1 : state.year, state.month === 12 ? 1 : state.month + 1 );
		ensureMonthLoaded( state.month === 1  ? state.year - 1 : state.year, state.month === 1  ? 12 : state.month - 1 );
	}

	/**
	 * Bring the Upcoming Events section into view after a selection.
	 *
	 * Selecting an event hoists it to the top of that list — useless if the list
	 * is off-screen, which it is whenever you click a bar in the grid or a row
	 * far down the page. Scrolling to the section (rather than to the card)
	 * lands the "Upcoming Events" heading and the hoisted event together, so the
	 * result of the click is obvious wherever the click came from.
	 *
	 * Only scrolls on select. Clearing a selection leaves the page where it is —
	 * yanking the viewport on deselect feels like losing your place.
	 */
	function scrollSidebarToSelected() {
		if ( ! state.selectedEventId && ! state.selectedDate ) return;

		var target = $root.querySelector( '.lis-cal-bottom' ) || $sidebarList;
		if ( ! target || ! target.scrollIntoView ) return;

		var reduced = window.matchMedia
			&& window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		// rAF: render() has just replaced the list markup; wait for layout so the
		// scroll target measures at its final position.
		window.requestAnimationFrame( function () {
			target.scrollIntoView( {
				behavior: reduced ? 'auto' : 'smooth',
				block: 'start'
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
})();
