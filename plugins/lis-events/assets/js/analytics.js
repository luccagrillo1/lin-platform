/**
 * LIS Events — GA4 events (1.10.0).
 *
 * Sends calendar and event-page interactions to the site's existing GA4 tag
 * (window.gtag; falls back to a dataLayer push). Nothing is sent when no tag
 * is on the page. All listeners are delegated on document, so the calendar's
 * re-rendered markup needs no wiring.
 *
 * Events (GA4 → Reports → Engagement → Events):
 *   event_expand       inline expand of an event in the list / grid
 *   add_to_calendar    method: google | ics
 *   get_directions     Directions link (event page or expanded row)
 *   share              method: native | copy, content_type: event (event page)
 *   learn_more_click   outbound "Learn more" (organiser's site)
 *   tickets_click      outbound Tickets button (v1.11.0)
 *   calendar_chip      chip: today | weekend | week (also when turned off)
 *   calendar_filter    category chip on/off, or "only"
 * Every event carries event_id and event_title where known.
 */
( function () {
	'use strict';

	function send( name, params ) {
		params = params || {};
		try {
			if ( typeof window.gtag === 'function' ) {
				window.gtag( 'event', name, params );
			} else if ( Array.isArray( window.dataLayer ) ) {
				var o = { event: name };
				for ( var k in params ) { if ( Object.prototype.hasOwnProperty.call( params, k ) ) o[ k ] = params[ k ]; }
				window.dataLayer.push( o );
			}
		} catch ( e ) {}
	}
	window.lisTrack = send;

	function single() {
		return window.LIS_EVENT_DATA || null;
	}

	// Event id / title for a click inside a calendar row, or the single page.
	function eventFor( el ) {
		var row = el.closest( '[data-sb-event-id], [data-event-id]' );
		if ( row ) {
			var id = row.getAttribute( 'data-sb-event-id' ) || row.getAttribute( 'data-event-id' );
			var t  = row.querySelector( '.lis-sb-title-link, .lis-ev-title' );
			return { event_id: String( id ).split( '_' )[0], event_title: t ? t.textContent.trim() : ( row.getAttribute( 'title' ) || '' ) };
		}
		var d = single();
		if ( d ) {
			return { event_id: String( d.id || d.post_id || '' ), event_title: d.title || document.title };
		}
		return {};
	}

	function subFeedName( link ) {
		var box = link.closest( '[data-lis-sub]' );
		var sel = box && box.querySelector( '[data-lis-sub-feed]' );
		return sel && sel.selectedIndex > -1 ? sel.options[ sel.selectedIndex ].text : '';
	}

	function merge( a, b ) {
		var o = {}, k;
		for ( k in a ) { if ( Object.prototype.hasOwnProperty.call( a, k ) ) o[ k ] = a[ k ]; }
		for ( k in b ) { if ( Object.prototype.hasOwnProperty.call( b, k ) ) o[ k ] = b[ k ]; }
		return o;
	}

	document.addEventListener( 'click', function ( e ) {
		if ( e.button !== 0 ) return;
		var t = e.target;
		if ( ! t || ! t.closest ) return;

		// Add to calendar.
		var item = t.closest( '.lis-ics-item, [data-ics-download], a[href*="calendar.google.com"]' );
		if ( item ) {
			var google = item.tagName === 'A' && /google\.com/.test( item.getAttribute( 'href' ) || '' );
			send( 'add_to_calendar', merge( eventFor( item ), { method: google ? 'google' : 'ics' } ) );
			return;
		}

		var a = t.closest( 'a[href]' );
		if ( a ) {
			var href = a.getAttribute( 'href' ) || '';
			if ( /google\.[a-z.]+\/maps|maps\.google\.|maps\.apple\.com/.test( href ) ) {
				send( 'get_directions', eventFor( a ) );
				return;
			}
			if ( a.hasAttribute( 'data-lis-tickets' ) ) {
				send( 'tickets_click', merge( eventFor( a ), { link_url: a.href, outbound: a.host !== location.host } ) );
				return;
			}
			if ( /^\s*learn more\s*$/i.test( a.textContent ) || a.hasAttribute( 'data-lis-learn-more' ) ) {
				send( 'learn_more_click', merge( eventFor( a ), { link_url: a.href, outbound: a.host !== location.host } ) );
				return;
			}
		}

		// Share on the event page (native sheet vs. copy is known after the click).
		var share = t.closest( '#lis-single-share' );
		if ( share ) {
			send( 'share', merge( eventFor( share ), { method: navigator.share ? 'native' : 'copy', content_type: 'event', item_id: eventFor( share ).event_id } ) );
			return;
		}

		// Calendar subscribe links (v1.12.0; v1.26.0 reads the feed picker).
		var sub = t.closest( '[data-lis-subscribe]' );
		if ( sub ) {
			send( 'calendar_subscribe', { method: sub.getAttribute( 'data-lis-subscribe' ), feed: subFeedName( sub ) } );
			return;
		}

		// Tag chips (v1.11.0).
		var attrChip = t.closest( '[data-cal-attr]' );
		if ( attrChip ) {
			send( 'calendar_tag', { tag: attrChip.getAttribute( 'data-cal-attr' ), state: attrChip.getAttribute( 'aria-pressed' ) === 'true' ? 'off' : 'on' } );
			return;
		}

		// Quick chips: record which chip and whether it was switched on.
		var chip = t.closest( '[data-cal-quick-range]' );
		if ( chip ) {
			var wasOn = chip.getAttribute( 'aria-pressed' ) === 'true';
			send( 'calendar_chip', { chip: chip.getAttribute( 'data-cal-quick-range' ), state: wasOn ? 'off' : 'on' } );
			return;
		}

		// Category "only" shortcut (the checkboxes themselves are tracked on change).
		var only = t.closest( '[data-cal-filter-only]' );
		if ( only ) {
			var box = only.closest( '.lis-cal-filter' );
			var lbl = box ? box.querySelector( '.lis-cal-filter-label' ) : null;
			send( 'calendar_filter', { category: lbl ? lbl.textContent.trim() : '', action: 'only' } );
			return;
		}

		// Inline expand: a click on a row (not on a link or button inside it).
		if ( t.closest( 'a, button, input, label, select' ) ) return;
		var row = t.closest( '[data-sb-event-id], .lis-ev-bar[data-event-id]' );
		if ( row ) {
			var info = eventFor( row );
			var rowId = row.getAttribute( 'data-sb-event-id' ) || row.getAttribute( 'data-event-id' );
			var source = row.hasAttribute( 'data-sb-event-id' ) ? 'list' : 'grid';
			// The calendar re-renders on click; look for the opened row afterwards.
			setTimeout( function () {
				var open = document.querySelector( '.lis-sb-expanded[data-sb-event-id="' + String( rowId ).replace( /["\\]/g, '' ) + '"]' );
				if ( open ) send( 'event_expand', merge( info, { source: source } ) );
			}, 0 );
		}
	}, true );

	// Category checkboxes: one event per change (a label click also fires a
	// synthetic click on its input, so clicks would double count).
	document.addEventListener( 'change', function ( e ) {
		var input = e.target;
		if ( ! input || ! input.closest || ! input.closest( '[data-cal-filter-list]' ) ) return;
		var box = input.closest( '.lis-cal-filter' );
		var lbl = box ? box.querySelector( '.lis-cal-filter-label' ) : null;
		send( 'calendar_filter', {
			category: input.hasAttribute( 'data-filter-all' ) ? 'All' : ( lbl ? lbl.textContent.trim() : '' ),
			action: input.checked ? 'on' : 'off'
		} );
	}, true );
} )();
