/**
 * LIS Events — single event page.
 *
 * "+ Add to calendar" opens a small menu (v1.9.0): a Google Calendar link
 * (built server-side) and "Apple / Outlook (.ics)", which generates an
 * RFC 5545 .ics client side — same output as the calendar view so a given
 * event produces an identical file from either surface.
 */
( function () {
	'use strict';

	// Share (v1.9.0): native share sheet where supported, otherwise copy the
	// link and say so. Independent of the .ics code below.
	( function () {
		var share  = document.getElementById( 'lis-single-share' );
		var status = document.getElementById( 'lis-single-share-status' );
		if ( ! share ) return;
		var url   = share.getAttribute( 'data-share-url' ) || window.location.href;
		var title = share.getAttribute( 'data-share-title' ) || document.title;

		function say( msg ) {
			if ( status ) status.textContent = msg;
		}
		function legacyCopy() {
			var ta = document.createElement( 'textarea' );
			ta.value = url;
			ta.setAttribute( 'readonly', '' );
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild( ta );
			ta.select();
			var ok = false;
			try { ok = document.execCommand( 'copy' ); } catch ( e ) { ok = false; }
			document.body.removeChild( ta );
			say( ok ? 'Link copied.' : 'Copy this link: ' + url );
		}
		share.addEventListener( 'click', function () {
			if ( navigator.share ) {
				navigator.share( { title: title, url: url } ).catch( function () {} );
				return;
			}
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( url ).then( function () { say( 'Link copied.' ); }, legacyCopy );
				return;
			}
			legacyCopy();
		} );
	}() );

	var toggle = document.getElementById( 'lis-single-ics' );
	var wrap   = toggle ? toggle.closest( '[data-lis-ics]' ) : null;
	var menu   = wrap ? wrap.querySelector( '.lis-ics-menu' ) : null;
	var btn    = wrap ? wrap.querySelector( '[data-ics-download]' ) : null;
	var status = wrap ? wrap.querySelector( '.lis-ics-status' ) : null;
	if ( ! toggle || ! menu || ! btn || typeof LIS_EVENT_DATA === 'undefined' ) {
		return;
	}

	function setOpen( open ) {
		menu.hidden = ! open;
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}
	toggle.addEventListener( 'click', function ( e ) {
		var open = menu.hidden;
		setOpen( open );
		// Move focus into the menu only for the keyboard (Enter/Space give a
		// click with detail 0). After a tap or mouse click, focusing the first
		// item drew a focus ring as if the keyboard were used (audit flows L8).
		if ( open && e.detail === 0 ) {
			var first = menu.querySelector( '.lis-ics-item' );
			if ( first ) first.focus();
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		if ( ! wrap.contains( e.target ) ) setOpen( false );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' && ! menu.hidden ) {
			setOpen( false );
			toggle.focus();
		}
	} );

	var ev = LIS_EVENT_DATA;

	function fmtUtc( unix ) {
		var d = new Date( unix * 1000 );
		return d.getUTCFullYear()
			+ String( d.getUTCMonth() + 1 ).padStart( 2, '0' )
			+ String( d.getUTCDate() ).padStart( 2, '0' )
			+ 'T'
			+ String( d.getUTCHours() ).padStart( 2, '0' )
			+ String( d.getUTCMinutes() ).padStart( 2, '0' )
			+ '00Z';
	}

	function esc( s ) {
		return String( s || '' )
			.replace( /\\/g, '\\\\' )
			.replace( /,/g, '\\,' )
			.replace( /;/g, '\\;' )
			.replace( /\n/g, '\\n' );
	}

	btn.addEventListener( 'click', function () {
		var start = parseInt( ev.start_unix, 10 );
		var end   = parseInt( ev.end_unix, 10 );

		if ( ! start ) {
			return;
		}
		// Guard against missing/!valid end — default to a one-hour block.
		if ( ! end || end <= start ) {
			end = start + 3600;
		}

		var lines = [
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//Living in Sandpoint//LIS Events//EN',
			'BEGIN:VEVENT',
			'UID:lis-event-' + ev.id + '@livinginsandpoint.com',
			'DTSTAMP:' + fmtUtc( Math.floor( Date.now() / 1000 ) ),
			'DTSTART:' + fmtUtc( start ),
			'DTEND:' + fmtUtc( end ),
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

		a.href     = url;
		a.download = String( ev.title || 'event' ).replace( /[^a-z0-9]/gi, '-' ).toLowerCase() + '.ics';

		document.body.appendChild( a );
		a.click();
		document.body.removeChild( a );
		URL.revokeObjectURL( url );

		if ( status ) status.textContent = 'Downloaded — open the file to add it to your calendar.';
	} );
}() );
