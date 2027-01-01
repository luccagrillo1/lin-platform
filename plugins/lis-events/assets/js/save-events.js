/**
 * ☆ Save / ★ Saved for events (v1.12.0, idea 18).
 *
 * One delegated click handler for every [data-lis-save-event] button — on the
 * event page and in expanded calendar rows. Signed out (1.22.0): a sheet slides
 * up with Sign in / Create a free account; the event is remembered in
 * localStorage and saved as soon as the visitor comes back signed in (within a
 * day). Config: window.LIS_EVENTS_SAVE (includes/saved.php).
 * window.lisEventSaved( id ) tells calendar.js whether to draw a row as saved.
 */
( function () {
	var cfg = window.LIS_EVENTS_SAVE;
	if ( ! cfg ) return;
	var saved = {};
	( cfg.saved || [] ).forEach( function ( id ) { saved[ String( id ) ] = true; } );

	window.lisEventSaved = function ( id ) { return !! saved[ String( id ) ]; };

	function paint( id ) {
		document.querySelectorAll( '[data-lis-save-event="' + id + '"]' ).forEach( function ( btn ) {
			var on = !! saved[ id ];
			btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			// Calendar pills (1.15.8) keep their star icon and swap only the label.
			var label = btn.querySelector( '.lis-save-label' );
			if ( label ) label.textContent = on ? 'Saved' : 'Save';
			else btn.textContent = on ? '★ Saved' : '☆ Save';
		} );
	}

	function track( name, id ) {
		if ( typeof window.lisTrack === 'function' ) window.lisTrack( name, { event_id: String( id ) } );
	}

	var PENDING = 'lis_events_pending_save';
	function store( v ) {
		try {
			if ( v ) window.localStorage.setItem( PENDING, JSON.stringify( v ) );
			else window.localStorage.removeItem( PENDING );
		} catch ( err ) {}
	}
	function pending() {
		try { return JSON.parse( window.localStorage.getItem( PENDING ) || 'null' ); } catch ( err ) { return null; }
	}
	function withRedirect( url ) {
		if ( ! url ) return '';
		return url + ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'redirect_to=' + encodeURIComponent( window.location.href );
	}

	var CSS = '.lis-save-sheet{position:fixed;inset:0;z-index:99990;display:none}' +
		'.lis-save-sheet.is-open{display:block}' +
		'.lis-save-sheet-bg{position:absolute;inset:0;background:rgba(10,18,14,.45);animation:lisSaveFade .2s ease}' +
		'.lis-save-sheet-panel{position:absolute;left:0;right:0;bottom:0;max-width:460px;margin:0 auto;box-sizing:border-box;background:#FBFAF6;border-radius:22px 22px 0 0;padding:10px 20px calc(26px + env(safe-area-inset-bottom));font:400 16px/1.45 "Source Sans 3",system-ui,sans-serif;color:#1A1D19;animation:lisSaveUp .34s cubic-bezier(.2,.8,.2,1);box-shadow:0 -10px 40px rgba(10,20,15,.18)}' +
		'.lis-save-sheet-panel:before{content:"";display:block;width:40px;height:4px;border-radius:4px;background:#C9CBC2;margin:0 auto 16px}' +
		'.lis-save-sheet-star{display:grid;place-items:center;width:48px;height:48px;border-radius:50%;background:#F3EDE4;color:#A94F2C;font-size:24px;line-height:1;margin-bottom:10px}' +
		'.lis-save-sheet-panel h2{margin:0 0 4px;font:700 22px/1.2 Gabarito,"Source Sans 3",system-ui,sans-serif;letter-spacing:0;color:#1A1D19}' +
		'.lis-save-sheet-panel p{margin:0 0 16px;color:#5C6159}' +
		'.lis-save-sheet-panel p b{color:#1A1D19}' +
		'.lis-save-sheet-panel a,.lis-save-sheet-panel button{all:unset;box-sizing:border-box;cursor:pointer;display:flex;align-items:center;justify-content:center;width:100%;min-height:50px;border-radius:12px;font:600 17px "Source Sans 3",system-ui,sans-serif;margin-top:10px;text-decoration:none}' +
		'.lis-save-sheet-panel a:focus-visible,.lis-save-sheet-panel button:focus-visible{outline:2px solid #A94F2C;outline-offset:2px}' +
		'.lis-save-sheet-panel .lis-save-sheet-in{background:#16281F;color:#fff!important}' +
		'.lis-save-sheet-panel .lis-save-sheet-up{border:1px solid #C9CBC2;color:#16281F!important;background:#fff}' +
		'.lis-save-sheet-panel .lis-save-sheet-x{min-height:40px!important;color:#5C6159;font-weight:400!important;font-size:15px!important}' +
		'.lis-save-toast{position:fixed;z-index:99990;left:12px;right:12px;bottom:24px;max-width:440px;margin:0 auto;box-sizing:border-box;padding:14px 16px;border-radius:14px;background:#16281F;color:#fff;font:400 15px/1.35 "Source Sans 3",system-ui,sans-serif;box-shadow:0 14px 34px -12px rgba(0,0,0,.5);opacity:0;transform:translateY(20px);pointer-events:none;transition:opacity .25s,transform .3s cubic-bezier(.2,.8,.2,1)}' +
		'.lis-save-toast.is-on{opacity:1;transform:none}' +
		'@keyframes lisSaveUp{from{transform:translateY(100%)}to{transform:none}}' +
		'@keyframes lisSaveFade{from{opacity:0}}' +
		'@media (prefers-reduced-motion:reduce){.lis-save-sheet-bg,.lis-save-sheet-panel{animation:none}.lis-save-toast{transition:none}}';
	var sheet = null, lastFocus = null, styled = false;
	function css() {
		if ( styled ) return;
		styled = true;
		var st = document.createElement( 'style' );
		st.textContent = CSS;
		document.head.appendChild( st );
	}
	function closeSheet() {
		if ( ! sheet ) return;
		sheet.classList.remove( 'is-open' );
		if ( lastFocus && lastFocus.focus ) lastFocus.focus();
	}
	function openSheet( id, title ) {
		css();
		if ( ! sheet ) {
			sheet = document.createElement( 'div' );
			sheet.className = 'lis-save-sheet';
			sheet.innerHTML = '<div class="lis-save-sheet-bg"></div>' +
				'<div class="lis-save-sheet-panel" role="dialog" aria-modal="true" aria-labelledby="lis-save-sheet-h">' +
				'<div class="lis-save-sheet-star" aria-hidden="true">★</div>' +
				'<h2 id="lis-save-sheet-h">Save this event</h2>' +
				'<p>Sign in and we’ll save <b class="lis-save-sheet-t"></b> straight away. Your saved events show up under Account → Saved.</p>' +
				'<a class="lis-save-sheet-in" href="#">Sign in</a>' +
				( cfg.registerUrl ? '<a class="lis-save-sheet-up" href="#">Create a free account</a>' : '' ) +
				'<button type="button" class="lis-save-sheet-x">Not now</button></div>';
			document.body.appendChild( sheet );
			sheet.addEventListener( 'click', function ( e ) {
				if ( e.target.classList.contains( 'lis-save-sheet-bg' ) || e.target.classList.contains( 'lis-save-sheet-x' ) ) {
					store( null );
					closeSheet();
				}
			} );
			document.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Escape' && sheet.classList.contains( 'is-open' ) ) { store( null ); closeSheet(); }
			} );
		}
		sheet.querySelector( '.lis-save-sheet-t' ).textContent = title || 'this event';
		sheet.querySelector( '.lis-save-sheet-in' ).href = withRedirect( cfg.loginUrl );
		var up = sheet.querySelector( '.lis-save-sheet-up' );
		if ( up ) up.href = withRedirect( cfg.registerUrl );
		store( { id: id, t: Date.now() } );
		lastFocus = document.activeElement;
		sheet.classList.add( 'is-open' );
		sheet.querySelector( '.lis-save-sheet-in' ).focus();
		track( 'save_event_signin_prompt', id );
	}
	function toast( msg ) {
		var t = document.createElement( 'div' );
		t.className = 'lis-save-toast';
		t.setAttribute( 'role', 'status' );
		t.textContent = msg;
		css();
		document.body.appendChild( t );
		requestAnimationFrame( function () { requestAnimationFrame( function () { t.classList.add( 'is-on' ); } ); } );
		setTimeout( function () { t.classList.remove( 'is-on' ); setTimeout( function () { t.remove(); }, 400 ); }, 3800 );
	}
	function titleFor( btn ) {
		var row = btn.closest( '.lis-sb-event, .lis-cal-agenda-item, li, article' );
		var el = row && row.querySelector( '.lis-sb-title-link, .lis-sb-title, .lis-wk-name, h1, h2, h3' );
		if ( ! el ) el = document.querySelector( 'h1' );
		return el ? el.textContent.trim() : '';
	}

	function toggle( id, btn, done ) {
		if ( btn ) btn.disabled = true;
		var body = new URLSearchParams();
		body.append( 'action', 'lis_events_toggle_save' );
		body.append( 'nonce', cfg.nonce );
		body.append( 'event_id', id );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				if ( ! res || ! res.success ) return;
				if ( res.data.saved ) saved[ id ] = true;
				else delete saved[ id ];
				paint( id );
				track( res.data.saved ? 'save_event' : 'unsave_event', id );
				if ( done ) done( res.data.saved );
			} )
			.catch( function () {} )
			.then( function () { if ( btn ) btn.disabled = false; } );
	}

	// Back from signing in: save the event they tapped (once, within a day).
	var p = pending();
	if ( p && cfg.loggedIn ) {
		store( null );
		var pid = String( p.id || '' );
		if ( pid && Date.now() - ( +p.t || 0 ) < 864e5 && ! saved[ pid ] ) {
			toggle( pid, null, function ( on ) {
				if ( on ) toast( cfg.savedUrl ? 'Saved. Find it under Account → Saved.' : 'Saved.' );
			} );
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '[data-lis-save-event]' );
		if ( ! btn ) return;
		e.preventDefault();
		e.stopPropagation(); // don't collapse the calendar row
		var id = String( btn.getAttribute( 'data-lis-save-event' ) );
		if ( ! cfg.loggedIn ) {
			openSheet( id, titleFor( btn ) );
			return;
		}
		if ( btn.disabled ) return;
		toggle( id, btn );
	}, true );
} )();
