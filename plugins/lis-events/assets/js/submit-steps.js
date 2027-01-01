/**
 * Submit-event form on phones (v1.19.0, from mockup 22 "4 steps + Start / Ends").
 *
 * At 768px and narrower (checked once on load) the form becomes short steps with a
 * progress bar and a sticky Back / Next bar: The event, When & where, Extras, You.
 * Signed-in visitors have no "You" fields, so they get three steps.
 *
 * Time: one segment (Set times / All day / Not announced), a Starts box and an Ends
 * list ("9 pm (2 hr)"), plus "Runs more than one day". It writes into the form's own
 * fields (lis_start_time, lis_duration_*, lis_all_day, lis_time_tbd, lis_use_end_time,
 * lis_end_*), so the server handler is unchanged. The old rows stay in the DOM, hidden.
 */
( function () {
	'use strict';
	var f = document.querySelector( 'form[data-lis-submit-form]' );
	if ( ! f ) return;
	// Steps only on phones (checked once on load); the time picker and autofill hints
	// run on every screen size since 1.21.1.
	var phone = !! ( window.matchMedia && window.matchMedia( '(max-width: 768px)' ).matches );
	function $( s ) { return f.querySelector( s ); }
	function el( html ) { var t = document.createElement( 'div' ); t.innerHTML = html; return t.firstChild; }
	function fire( node, type ) { if ( node ) node.dispatchEvent( new Event( type, { bubbles: true } ) ); }
	function wrapOf( id ) {
		var e = f.querySelector( '#' + id );
		return e && e.closest( 'p,.lis-form-row,.lis-form-attrs,[data-lis-child-wrap],[data-lis-propose-wrap]' );
	}

	var startReal = $( '#lis_start_time' ), dateIn = $( '#lis_start_date' );
	var hrs = $( '#lis_duration_hours' ), mns = $( '#lis_duration_minutes' );
	var allDay = $( '[data-lis-all-day]' ), tbd = $( '[data-lis-time-tbd]' ), multiCb = $( '[data-lis-toggle-endtime]' );
	var endDate = $( '#lis_end_date' ), endTime = $( '#lis_end_time' );
	if ( ! startReal || ! dateIn || ! hrs || ! mns ) return;

	// Autofill hints.
	[ [ 'lis_submitter_name', 'name' ], [ 'lis_submitter_email', 'email' ], [ 'lis_organizer_email', 'email' ], [ 'lis_organizer_phone', 'tel' ] ].forEach( function ( a ) {
		var e = $( '#' + a[ 0 ] ); if ( e ) { e.autocomplete = a[ 1 ]; if ( a[ 1 ] === 'tel' ) e.type = 'tel'; }
	} );

	var hasYou = !! $( '#lis_submitter_name' );
	var editing = !! f.querySelector( 'input[name="action"][value="lis_event_edit"]' );
	var STEPS = [
		{ t: 'The event', s: 'What is it?', ids: [ 'lis_title', 'lis_description', 'lis_parent_category', 'lis_child_category', 'lis_propose_toggle', 'lis_proposed_category', 'lis_featured_image' ] },
		{ t: 'When & where', s: 'Pick a venue and its address fills in.', ids: [ 'lis_start_date', '@time', 'lis_location_name', 'lis_location_address' ] },
		{ t: 'Extras', s: 'All optional. Helps people decide.', ids: [ 'lis_event_url', 'lis_ticket_url', 'lis_price', '@attrs', 'lis_organizer_name', 'lis_organizer_email', 'lis_organizer_phone', '@account' ] }
	];
	if ( hasYou ) STEPS.push( { t: 'You', s: 'So we can tell you when it goes live. Never shown publicly.', ids: [ 'lis_submitter_name', 'lis_submitter_email' ] } );

	// ---------- time picker ----------
	function pad( n ) { return ( n < 10 ? '0' : '' ) + n; }
	function mins( v ) { if ( ! v ) return null; var p = v.split( ':' ); return +p[ 0 ] * 60 + +p[ 1 ]; }
	function fmt( m ) { m = ( ( m % 1440 ) + 1440 ) % 1440; var h = Math.floor( m / 60 ), mm = m % 60; return ( ( h % 12 ) || 12 ) + ( mm ? ':' + pad( mm ) : '' ) + ( h < 12 ? ' am' : ' pm' ); }
	function len( d ) { return d < 60 ? d + ' min' : ( d % 60 ? ( d / 60 ).toFixed( 1 ).replace( '.5', '½' ).replace( /\.0$/, '' ) : d / 60 ) + ' hr'; }

	var time = el( '<div class="lis-st-time">' +
		'<div class="lis-st-seg" role="group" aria-label="Time"><button type="button" data-m="set">Set times</button><button type="button" data-m="allday">All day</button><button type="button" data-m="tbd">Not announced</button></div>' +
		'<div class="lis-st-set"><div class="lis-st-grid2">' +
		'<label><span class="lis-st-lbl">Starts <span class="required">*</span></span><input type="time" data-st-start></label>' +
		'<label><span class="lis-st-lbl">Ends</span><select data-st-end></select></label></div>' +
		'<p class="lis-st-note" data-st-sum aria-live="polite"></p></div>' +
		'<label class="lis-st-multi"><input type="checkbox" data-st-multi> Runs more than one day</label>' +
		'<div class="lis-st-grid2 lis-st-enddate" hidden><label><span class="lis-st-lbl">Last day</span><input type="date" data-st-ed></label>' +
		'<label><span class="lis-st-lbl">Ends at</span><input type="time" data-st-et></label></div></div>' );
	var tStart = time.querySelector( '[data-st-start]' ), tEnd = time.querySelector( '[data-st-end]' );
	var tMulti = time.querySelector( '[data-st-multi]' ), tEd = time.querySelector( '[data-st-ed]' ), tEt = time.querySelector( '[data-st-et]' );
	var mode = allDay && allDay.checked ? 'allday' : ( tbd && tbd.checked ? 'tbd' : 'set' );
	var DURS = [ 30, 60, 90, 120, 150, 180, 240, 300, 360, 480 ];
	var dur = ( +hrs.value || 0 ) * 60 + ( +mns.value || 0 ) || 60;
	if ( DURS.indexOf( dur ) < 0 ) { DURS.push( dur ); DURS.sort( function ( a, b ) { return a - b; } ); }
	tStart.value = startReal.value;
	tMulti.checked = !! ( multiCb && multiCb.checked );
	if ( endDate ) tEd.value = endDate.value;
	if ( endTime ) tEt.value = endTime.value;

	function fillEnd() {
		var s = mins( tStart.value );
		tEnd.innerHTML = DURS.map( function ( d ) {
			var label = s === null ? len( d ) + ' long' : fmt( s + d ) + ' (' + len( d ) + ')';
			return '<option value="' + d + '"' + ( d === dur ? ' selected' : '' ) + '>' + label + '</option>';
		} ).join( '' );
	}
	function sync() {
		[].forEach.call( time.querySelectorAll( '.lis-st-seg button' ), function ( b ) { b.setAttribute( 'aria-pressed', b.getAttribute( 'data-m' ) === mode ? 'true' : 'false' ); } );
		time.querySelector( '.lis-st-set' ).hidden = mode !== 'set';
		time.querySelector( '.lis-st-enddate' ).hidden = ! tMulti.checked;
		tStart.required = mode === 'set';
		tEd.required = tMulti.checked;
		if ( allDay && allDay.checked !== ( mode === 'allday' ) ) { allDay.checked = mode === 'allday'; fire( allDay, 'change' ); }
		if ( tbd && tbd.checked !== ( mode === 'tbd' ) ) { tbd.checked = mode === 'tbd'; fire( tbd, 'change' ); }
		startReal.value = mode === 'set' ? tStart.value : '';
		hrs.value = Math.floor( dur / 60 ); mns.value = dur % 60;
		if ( multiCb && multiCb.checked !== tMulti.checked ) { multiCb.checked = tMulti.checked; fire( multiCb, 'change' ); }
		if ( tMulti.checked ) { if ( endDate ) endDate.value = tEd.value; if ( endTime ) endTime.value = tEt.value; }
		var s = mins( tStart.value );
		time.querySelector( '[data-st-sum]' ).textContent = mode === 'set' && s !== null && ! tMulti.checked ? fmt( s ) + ' to ' + fmt( s + dur ) : '';
	}
	time.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.lis-st-seg button' ); if ( ! b ) return;
		mode = b.getAttribute( 'data-m' ); sync();
	} );
	time.addEventListener( 'input', function ( e ) { if ( e.target === tStart ) fillEnd(); sync(); } );
	time.addEventListener( 'change', function ( e ) {
		if ( e.target === tEnd ) dur = +tEnd.value;
		if ( e.target === tMulti && tMulti.checked && ! tEd.value ) tEd.value = dateIn.value;
		sync();
	} );
	fillEnd();
	// The picker's own Starts box carries "required"; the hidden real field must not,
	// or the browser blocks submit on a field nobody can see.
	startReal.required = false;

	var oldRows = [ $( '[data-lis-duration-row]' ), $( '[data-lis-endtime-wrap]' ) ].concat( [].map.call( f.querySelectorAll( '[data-lis-toggle-endtime],[data-lis-all-day],[data-lis-time-tbd]' ), function ( c ) { return c.closest( 'p' ); } ) );
	if ( ! phone ) {
		// Desktop: picker goes right after the date row; the old rows stay (hidden) where they are.
		var dateRow = dateIn.closest( '.lis-form-row' ) || dateIn.closest( 'p' );
		dateRow.parentNode.insertBefore( time, dateRow.nextSibling );
		oldRows.forEach( function ( n ) { if ( n ) n.classList.add( 'lis-st-old' ); } );
		var sc = startReal.closest( '.lis-form-col' );
		if ( sc ) sc.classList.add( 'lis-st-old' );
		f.classList.add( 'has-st-time' );
		f.addEventListener( 'submit', sync, true );
		sync();
		return;
	}

	// ---------- steps ----------
	f.classList.add( 'is-steps' );
	var firstFs = f.querySelector( 'fieldset' ), submitP = $( '.lis-form-submit' );
	var host = el( '<div class="lis-st-host"></div>' );
	firstFs.parentNode.insertBefore( host, firstFs );
	var prog = el( '<div class="lis-st-prog" aria-hidden="true"><ol style="grid-template-columns:repeat(' + STEPS.length + ',1fr)">' + STEPS.map( function ( s ) { return '<li>' + s.t + '</li>'; } ).join( '' ) + '</ol></div>' );
	host.appendChild( prog );
	var built = STEPS.map( function ( s, i ) {
		var st = el( '<section class="lis-st-step" aria-label="Step ' + ( i + 1 ) + ' of ' + STEPS.length + ': ' + s.t + '"><h3>' + s.t + '</h3><p class="lis-st-sub">' + s.s + '</p></section>' );
		host.appendChild( st );
		s.ids.forEach( function ( id ) {
			var node = id === '@time' ? time
				: id === '@attrs' ? $( '.lis-form-attrs' )
				: id === '@account' ? $( '.lis-form-account-contact' )
				: id === 'lis_start_date' ? dateIn.closest( '.lis-form-row' )
				: wrapOf( id );
			if ( node ) st.appendChild( node );
		} );
		return st;
	} );
	// The old time rows go with the time picker (hidden by CSS) so the form's own script still finds them.
	oldRows.forEach( function ( n ) {
		if ( n ) { n.classList.add( 'lis-st-old' ); built[ 1 ].insertBefore( n, time ); }
	} );
	var startCol = startReal.closest( '.lis-form-col' );
	if ( startCol ) startCol.classList.add( 'lis-st-old' );
	// Emptied fieldsets go.
	[].forEach.call( f.querySelectorAll( 'fieldset' ), function ( fs ) {
		if ( ! fs.querySelector( 'input,select,textarea' ) ) fs.parentNode.removeChild( fs );
	} );
	if ( submitP ) built[ built.length - 1 ].appendChild( submitP );

	var last = STEPS.length - 1;
	var nav = el( '<div class="lis-st-nav"><button type="button" class="lis-st-back">Back</button><button type="button" class="lis-st-next"></button></div>' );
	var cur = 0;
	function bad( step ) {
		return [].filter.call( step.querySelectorAll( 'input,select,textarea' ), function ( x ) {
			return ! x.disabled && x.offsetParent !== null && ! x.checkValidity();
		} )[ 0 ];
	}
	function show( i ) {
		cur = Math.max( 0, Math.min( last, i ) );
		built.forEach( function ( b, k ) { b.classList.toggle( 'is-on', k === cur ); } );
		[].forEach.call( prog.querySelectorAll( 'li' ), function ( l, k ) { l.className = k < cur ? 'is-done' : ( k === cur ? 'is-on' : '' ); } );
		built[ cur ].appendChild( nav );
		nav.querySelector( '.lis-st-back' ).style.visibility = cur ? '' : 'hidden';
		nav.querySelector( '.lis-st-next' ).textContent = cur === last ? ( editing ? 'Save changes' : 'Submit event' ) : 'Next: ' + STEPS[ cur + 1 ].t;
		var top = prog.getBoundingClientRect().top + window.scrollY - 10;
		if ( window.scrollY > top ) window.scrollTo( 0, top );
	}
	function next() {
		var b = bad( built[ cur ] );
		if ( b ) { b.reportValidity(); return; }
		if ( cur === last ) {
			sync();
			if ( f.requestSubmit ) f.requestSubmit(); else f.submit();
		} else show( cur + 1 );
	}
	nav.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '.lis-st-back' ) ) show( cur - 1 );
		if ( e.target.closest( '.lis-st-next' ) ) next();
	} );
	// Enter in a text box moves on instead of submitting from step 1.
	f.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Enter' && cur < last && e.target.matches( 'input:not([type=checkbox]):not([type=file])' ) ) { e.preventDefault(); next(); }
	} );
	// A field that fails on submit jumps back to its step.
	f.addEventListener( 'invalid', function ( e ) {
		var i = built.indexOf( e.target.closest( '.lis-st-step' ) );
		if ( i > -1 && i !== cur ) show( i );
	}, true );
	f.addEventListener( 'submit', sync, true );
	sync();
	show( 0 );
} )();
