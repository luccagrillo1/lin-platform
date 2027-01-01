/**
 * Phone calendar controls (v1.20.0, mockup 09 "Chip row" + slim banner).
 *
 * On screens 768px and narrower the calendar's controls move into:
 *   - a sticky bar that scrolls sideways: a search button, the quick-date chips, the tag
 *     chips, and a "Filters" button with a count (categories narrowed + search text);
 *   - a search row under the bar, opened by the search button (stays open while it has text);
 *   - a bottom sheet: Categories and Subscribe.
 * Wider screens get the nodes put back where the template had them. calendar.js keeps
 * its own references to these elements, so moving them doesn't break anything.
 * The page banner is slimmed in CSS via the lis-has-cal-hero body class (calendar.php).
 */
( function () {
	'use strict';
	var d = document, app = d.querySelector( '[data-lis-calendar]' );
	if ( ! app || ! window.matchMedia ) return;
	var main = app.querySelector( '.lis-cal-main' );
	if ( ! main ) return;

	var N = {
		search: app.querySelector( '.lis-cal-search' ),
		quick: app.querySelector( '[data-cal-quick]' ),
		attrs: app.querySelector( '[data-cal-attrs]' ),
		list: app.querySelector( '[data-cal-filter-list]' ),
		sub: app.querySelector( '.lis-cal-subscribe' )
	};
	var home = {};
	Object.keys( N ).forEach( function ( k ) { if ( N[ k ] ) home[ k ] = [ N[ k ].parentNode, N[ k ].nextSibling ]; } );

	function el( html ) { var t = d.createElement( 'div' ); t.innerHTML = html; return t.firstChild; }
	var ICON = '<svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 4h12M4 8h8M6 12h4"/></svg>';
	var bar = el( '<div class="lis-cal-pf-bar"></div>' );
	var sbtn = el( '<button type="button" class="lis-cal-pf-sbtn" aria-label="Search events" aria-expanded="false"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="7" cy="7" r="5"/><path d="m11 11 4 4"/></svg></button>' );
	var srow = el( '<div class="lis-cal-pf-srow" hidden></div>' );
	var fbtn = el( '<button type="button" class="lis-cal-pf-btn" aria-haspopup="dialog">' + ICON + 'Filters<b aria-label="filters on"></b></button>' );
	var sheet = el( '<div class="lis-cal-pf-sheet" role="dialog" aria-modal="true" aria-label="Filters" hidden>' +
		'<div class="lis-cal-pf-bg" data-pf-close></div><div class="lis-cal-pf-panel">' +
		'<div class="lis-cal-pf-head"><h3>Filters</h3><button type="button" data-pf-close>Done</button></div>' +
		'<div class="lis-cal-pf-body">' +
		'<div data-pf="list"><h4>Categories</h4></div><div data-pf="sub"></div></div>' +
		'<div class="lis-cal-pf-foot"><button type="button" class="lis-cal-pf-reset">Clear all</button>' +
		'<button type="button" class="lis-cal-pf-go" data-pf-close>Show events</button></div></div></div>' );
	function slot( k ) { return sheet.querySelector( '[data-pf="' + k + '"]' ); }

	var mq = window.matchMedia( '(max-width: 768px)' ), on = false;
	function phone() {
		if ( on ) return; on = true;
		main.insertBefore( bar, main.firstChild );
		bar.after( srow );
		app.appendChild( sheet );
		if ( N.search ) { bar.appendChild( sbtn ); srow.appendChild( N.search ); }
		if ( N.quick ) bar.appendChild( N.quick );
		if ( N.attrs ) bar.appendChild( N.attrs );
		bar.appendChild( fbtn );
		var q = app.querySelector( '[data-cal-search]' );
		showSearch( !! ( q && q.value.trim() ) );
		[ 'list', 'sub' ].forEach( function ( k ) { if ( N[ k ] ) slot( k ).appendChild( N[ k ] ); } );
		app.classList.add( 'is-phone-filters' );
		count();
	}
	function wide() {
		if ( ! on ) return; on = false;
		close();
		Object.keys( home ).forEach( function ( k ) {
			var p = home[ k ][ 0 ], next = home[ k ][ 1 ];
			p.insertBefore( N[ k ], next && next.parentNode === p ? next : null );
		} );
		if ( bar.parentNode ) bar.parentNode.removeChild( bar );
		if ( srow.parentNode ) srow.parentNode.removeChild( srow );
		if ( sheet.parentNode ) sheet.parentNode.removeChild( sheet );
		app.classList.remove( 'is-phone-filters' );
	}
	function sync() { if ( mq.matches ) phone(); else wide(); }

	function showSearch( yes ) {
		srow.hidden = ! yes;
		sbtn.setAttribute( 'aria-expanded', yes ? 'true' : 'false' );
		sbtn.classList.toggle( 'is-on', yes );
	}
	function count() {
		// Chips show their own state, so the badge counts what's out of sight:
		// one for a narrowed category list, one for search text.
		var n = app.querySelector( '[data-cal-filter-list] [data-filter-id]:not(:checked)' ) ? 1 : 0;
		var q = app.querySelector( '[data-cal-search]' );
		if ( q && q.value.trim() ) n++;
		sbtn.classList.toggle( 'has-text', !! ( q && q.value.trim() ) );
		fbtn.classList.toggle( 'has-n', n > 0 );
		fbtn.querySelector( 'b' ).textContent = n ? String( n ) : '';
	}
	var lastFocus = null;
	function open() {
		lastFocus = d.activeElement;
		sheet.hidden = false;
		d.documentElement.classList.add( 'lis-cal-pf-open' );
		var done = sheet.querySelector( '.lis-cal-pf-head button' );
		if ( done ) done.focus();
	}
	function close() {
		if ( sheet.hidden ) return;
		sheet.hidden = true;
		d.documentElement.classList.remove( 'lis-cal-pf-open' );
		count();
		if ( lastFocus && lastFocus.focus ) lastFocus.focus();
	}

	fbtn.addEventListener( 'click', open );
	sbtn.addEventListener( 'click', function () {
		var q = app.querySelector( '[data-cal-search]' );
		var opening = srow.hidden;
		if ( ! opening && q && q.value.trim() ) { q.focus(); return; } // keep it open while it has text
		showSearch( opening );
		if ( opening && q ) q.focus();
	} );
	sheet.addEventListener( 'click', function ( e ) { if ( e.target.closest( '[data-pf-close]' ) ) close(); } );
	d.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' ) close(); } );
	sheet.querySelector( '.lis-cal-pf-reset' ).addEventListener( 'click', function () {
		[].forEach.call( app.querySelectorAll( '[data-cal-quick] [aria-pressed="true"], [data-cal-attrs] [aria-pressed="true"]' ), function ( b ) { b.click(); } );
		var q = app.querySelector( '[data-cal-search]' );
		if ( q && q.value ) { q.value = ''; q.dispatchEvent( new Event( 'input', { bubbles: true } ) ); showSearch( false ); }
		var all = app.querySelector( '[data-cal-filter-list] [data-filter-all]' );
		if ( all && ( ! all.checked || all.indeterminate ) ) { all.checked = true; all.indeterminate = false; all.dispatchEvent( new Event( 'change', { bubbles: true } ) ); }
		setTimeout( count, 50 );
	} );
	app.addEventListener( 'click', function () { setTimeout( count, 0 ); } );
	app.addEventListener( 'input', count );
	app.addEventListener( 'change', count );

	if ( mq.addEventListener ) mq.addEventListener( 'change', sync ); else if ( mq.addListener ) mq.addListener( sync );
	sync();
	// calendar.js fills the category list after its data loads; recount once it has.
	setTimeout( count, 600 ); setTimeout( count, 2000 );
} )();
