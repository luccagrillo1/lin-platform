/**
 * Add Listing, 0.79.0: the verified pieces of the paid form.
 * - Signed out: fresh nonces on load (the page is edge-cached), and Get verified's
 *   account step on the email question: an existing email signs in right there,
 *   a new one picks a name and password and the account is made on send.
 * - Proof photo preview, shrunk in the browser like Get verified's.
 * - "Get verified" links (step 1 note, Free plan card) carry what's typed over:
 *   they write Get verified's own sessionStorage draft, which that form restores.
 */
( function () {
	var C = window.LIS_LV || {};
	var form = document.querySelector( '.lis-listing-submit-form' );
	if ( ! form ) { return; }

	function post( action, data ) {
		var fd = new FormData();
		fd.append( 'action', action );
		Object.keys( data ).forEach( function ( k ) { fd.append( k, data[ k ] ); } );
		return fetch( C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
	}
	var nonceField = form.querySelector( '[name="lis_listing_submit_nonce"]' );
	var acctNonce = '';
	function freshNonces() {
		return post( 'lis_vf_nonces', {} ).then( function ( r ) {
			if ( r && r.success ) {
				acctNonce = r.data.acct;
				if ( nonceField && ! C.signedIn ) { nonceField.value = r.data.listing; }
			}
		} ).catch( function () {} );
	}
	var fresh = C.signedIn ? Promise.resolve() : freshNonces();

	/* ---------- account step (signed out) ---------- */
	var panel = form.querySelector( '[data-lis-acct]' );
	if ( panel ) {
		var mail = panel.querySelector( '#lis_listing_email' ), box = panel.querySelector( '.lis-acct' );
		var msg = box.querySelector( '.lis-acct-msg' ), known = {}, slowMsg = '';
		var newBox = box.querySelector( '.lis-acct-new' ), oldBox = box.querySelector( '.lis-acct-existing' ), inBox = box.querySelector( '.lis-acct-in' );
		var say = function ( t ) { msg.textContent = t; msg.hidden = ! t; };
		var setMode = function ( m ) {
			box.dataset.mode = m;
			oldBox.hidden = m !== 'existing';
			newBox.hidden = m !== 'new';
			inBox.hidden = m !== 'in';
			newBox.querySelectorAll( 'input' ).forEach( function ( i ) { i.disabled = m !== 'new'; } );
		};
		mail.addEventListener( 'input', function () {
			if ( box.dataset.mode === 'in' ) { return; }
			setMode( known[ mail.value.trim().toLowerCase() ] || '' ); say( '' );
		} );
		var check = function () {
			var v = mail.value.trim().toLowerCase();
			if ( known[ v ] ) { return Promise.resolve( known[ v ] ); }
			var ask = function ( again ) {
				return post( 'lis_vf_email_check', { email: v, nonce: acctNonce } ).then( function ( r ) {
					if ( r && r.success ) { return r.data.exists ? 'existing' : 'new'; }
					if ( ! again && r && r.data && r.data.reason === 'nonce' ) { return freshNonces().then( function () { return ask( true ); } ); }
					if ( r && r.data && r.data.reason === 'slow' ) { slowMsg = r.data.msg || ''; }
					return 'error';
				} );
			};
			return fresh.then( function () { return ask( false ); } ).catch( function () { return 'error'; } ).then( function ( m ) {
				if ( m !== 'error' ) { known[ v ] = m; }
				return m;
			} );
		};
		panel.lisBeforeNext = function () {
			var mode = box.dataset.mode;
			if ( mode === 'in' ) { return true; }
			if ( mode === 'new' ) { return true; } // name + password already passed :invalid.
			return check().then( function ( m ) {
				if ( m === 'error' ) { setMode( '' ); say( slowMsg || 'We couldn’t check that email. Try again.' ); slowMsg = ''; return false; }
				setMode( m );
				var first = m === 'existing' ? oldBox.querySelector( 'input' ) : newBox.querySelector( 'input' );
				if ( first ) { first.focus(); }
				return false; // stay: sign in, or fill name + password, then Continue.
			} );
		};
		var pw = oldBox.querySelector( '#lis_acct_pw' ), pwMsg = oldBox.querySelector( '.lis-acct-pwmsg' ), btn = oldBox.querySelector( '[data-lis-signin]' );
		var signIn = function () {
			if ( ! pw.value ) { pwMsg.textContent = 'Enter your password.'; pw.focus(); return; }
			btn.disabled = true; btn.textContent = 'Signing in…'; pwMsg.textContent = '';
			post( 'lis_vf_signin', { email: mail.value.trim(), password: pw.value, nonce: acctNonce } ).then( function ( r ) {
				btn.disabled = false; btn.textContent = 'Sign in';
				if ( ! r || ! r.success ) {
					pwMsg.textContent = ( r && r.data && r.data.msg ) || 'That didn’t work. Try again.';
					if ( r && r.data && r.data.locked ) { btn.disabled = true; }
					if ( r && r.data && r.data.url ) {
						var a = document.createElement( 'a' );
						a.href = r.data.url; a.textContent = 'Go to the login page';
						pwMsg.appendChild( document.createTextNode( ' ' ) ); pwMsg.appendChild( a );
						if ( r.data.staff ) { pw.value = ''; }
					}
					return;
				}
				pw.value = '';
				C.signedIn = true;
				if ( nonceField ) { nonceField.value = r.data.listing; }
				mail.readOnly = true;
				inBox.textContent = 'Signed in as ' + ( r.data.name || r.data.email ) + '.';
				setMode( 'in' );
				var next = panel.querySelector( '.lis-listing-wizard-next' );
				if ( next ) { next.click(); }
			} ).catch( function () { btn.disabled = false; btn.textContent = 'Sign in'; pwMsg.textContent = 'We couldn’t reach the site. Check your connection and try again.'; } );
		};
		btn.addEventListener( 'click', signIn );
		pw.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' ) { e.preventDefault(); signIn(); } } );
		var np = newBox.querySelector( '#lis_account_pass' );
		np.addEventListener( 'input', function () { np.setCustomValidity( np.value && np.value.length < 8 ? 'Use at least 8 characters.' : '' ); } );
	}

	/* ---------- photos: shrink (longest side 2000px, JPEG 0.8) ---------- */
	function decode( f ) {
		var viaImg = function () { return new Promise( function ( ok, no ) { var i = new Image(); i.onload = function () { ok( i ); }; i.onerror = no; i.src = URL.createObjectURL( f ); } ); };
		return window.createImageBitmap ? createImageBitmap( f, { imageOrientation: 'from-image' } ).catch( viaImg ) : viaImg();
	}
	function shrinkBlob( f, max, keepPng ) {
		return decode( f ).then( function ( img ) {
			var w = img.naturalWidth || img.width, h = img.naturalHeight || img.height, k = Math.min( 1, max / Math.max( w, h ) );
			var cv = document.createElement( 'canvas' ); cv.width = Math.round( w * k ); cv.height = Math.round( h * k );
			var cx = cv.getContext( '2d' );
			if ( ! keepPng ) { cx.fillStyle = '#fff'; cx.fillRect( 0, 0, cv.width, cv.height ); }
			cx.drawImage( img, 0, 0, cv.width, cv.height );
			return new Promise( function ( ok ) { cv.toBlob( ok, keepPng ? 'image/png' : 'image/jpeg', 0.8 ); } );
		} );
	}
	var proof = form.querySelector( '#lis_vf_proof_photo' ), prev = form.querySelector( '.lis-proof-prev' );
	if ( proof ) {
		proof.addEventListener( 'change', function () {
			var f = proof.files && proof.files[0];
			prev.innerHTML = '';
			if ( ! f ) { return; }
			var showAdded = function () { prev.innerHTML = '<span class="lis-proof-added">Photo added</span><img alt="" hidden>'; };
			if ( proof.dataset.shrunk === f.name ) { return; }
			shrinkBlob( f, 2000, false ).then( function ( b ) {
				if ( b && window.DataTransfer && ( b.size < f.size || ! /^image\/(jpeg|png|webp)$/.test( f.type ) ) ) {
					var nf = new File( [ b ], f.name.replace( /\.[^.]+$/, '' ) + '.jpg', { type: 'image/jpeg' } );
					var dt = new DataTransfer(); dt.items.add( nf ); proof.dataset.shrunk = nf.name; proof.files = dt.files;
				}
				var img = document.createElement( 'img' ); img.alt = 'Your proof photo'; img.src = URL.createObjectURL( proof.files[0] );
				prev.appendChild( img );
			} ).catch( showAdded ); // HEIC in Chrome: can't draw it, it uploads as is and the server converts it.
		} );
	}

	/* ---------- hand-off to Get verified ---------- */
	function text( el ) { return el ? String( el.value || '' ).trim() : ''; }
	function description() {
		var html = '';
		if ( window.tinymce && window.tinymce.get( 'lis_listing_description' ) ) { html = window.tinymce.get( 'lis_listing_description' ).getContent(); }
		else { html = text( form.querySelector( '#lis_listing_description' ) ); }
		var d = document.createElement( 'div' ); d.innerHTML = html;
		return ( d.textContent || '' ).replace( /\s+/g, ' ' ).trim().slice( 0, 150 );
	}
	function stash( file, key, max, keepPng ) {
		if ( ! file ) { return Promise.resolve(); }
		var put = function ( blob, name ) {
			return new Promise( function ( ok ) {
				var r = new FileReader();
				r.onload = function () { try { sessionStorage.setItem( 'lis_vf_draft_f_' + key, JSON.stringify( { n: name, t: blob.type, d: r.result } ) ); } catch ( e ) {} ok(); };
				r.onerror = function () { ok(); };
				r.readAsDataURL( blob );
			} );
		};
		return shrinkBlob( file, max, keepPng ).then( function ( b ) {
			return b ? put( b, file.name.replace( /\.[^.]+$/, '' ) + ( keepPng ? '.png' : '.jpg' ) ) : null;
		}, function () { return file.size < 1.6 * 1048576 ? put( file, file.name ) : null; } );
	}
	function coverFile() {
		var input = form.querySelector( '#lis_listing_photos' );
		if ( ! input || ! input.files || ! input.files.length ) { return null; }
		var pick = form.querySelector( 'input[name="lis_listing_cover_photo"]:checked' ), i = 0;
		if ( pick && /^new-(\d+)$/.test( pick.value ) ) { i = parseInt( pick.value.slice( 4 ), 10 ); }
		return input.files[ i ] || input.files[0];
	}
	form.addEventListener( 'click', function ( e ) {
		var a = e.target.closest( 'a[data-vf-handoff]' );
		if ( ! a ) { return; }
		e.preventDefault();
		var v = {
			name: text( form.querySelector( '#lis_listing_business_name' ) ),
			category: text( form.querySelector( '#lis_listing_category' ) ),
			description: description(),
			address: text( form.querySelector( '#lis_listing_address' ) ),
			phone: text( form.querySelector( '#lis_listing_phone' ) ),
			website: text( form.querySelector( '#lis_listing_website' ) ),
			email: text( form.querySelector( '#lis_listing_email' ) ),
			your_name: text( form.querySelector( '#lis_account_name' ) ),
			proof_gbp: text( form.querySelector( '#lis_vf_proof_gbp' ) )
		};
		Object.keys( v ).forEach( function ( k ) { if ( ! v[ k ] ) { delete v[ k ]; } } );
		try {
			sessionStorage.setItem( 'lis_vf_draft', JSON.stringify( { v: v, step: 0, t: Date.now() } ) );
			[ 'photo', 'logo', 'proof_photo' ].forEach( function ( k ) { sessionStorage.removeItem( 'lis_vf_draft_f_' + k ); } );
		} catch ( err ) {}
		var logo = form.querySelector( '#lis_pv_logo_color' );
		a.setAttribute( 'aria-busy', 'true' );
		Promise.all( [
			stash( coverFile(), 'photo', 1600, false ),
			stash( logo && logo.files && logo.files[0], 'logo', 1000, true ),
			stash( proof && proof.files && proof.files[0], 'proof_photo', 1600, false )
		] ).then( function () { location.href = a.href; } );
	} );
}() );
