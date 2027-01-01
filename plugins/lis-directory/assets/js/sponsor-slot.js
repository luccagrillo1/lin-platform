/**
 * Page sponsor slot — includes/sponsors-display.php. Since 0.85.0 a card stack.
 *
 * The server puts the site's "Sponsor this page" card first, so without JS it
 * sits on top. Here, in the browser, the sponsor cards after it are shuffled
 * and the stack starts on a random card, house card included (decision
 * 2026-12-21, 0.87.6), so a cached page still gives every sponsor a fair turn
 * at being seen first and no paying sponsor is always last.
 *
 * Every data-interval ms the top card slides off and tucks in at the back, and
 * the next one comes up. Each card's place in the stack is its data-pos (0 is
 * on top); the CSS draws the tilt from that. Pauses while hovered, while a
 * card has focus, and while the tab is hidden. With reduced motion it never
 * rotates on its own; the dots still work. Cards that aren't on top are inert,
 * so their links can't be tabbed to or read out.
 */
( function () {
	'use strict';

	function setup( slot ) {
		var stack = slot.querySelector( '.lis-sponsor-slot__stack' );
		var slides = Array.prototype.slice.call( slot.querySelectorAll( '[data-lis-sponsor-slide]' ) );
		var ghosts = Array.prototype.slice.call( slot.querySelectorAll( '.lis-sponsor-slot__ghost' ) );
		var caption = slot.querySelector( '[data-lis-sponsor-caption]' );
		if ( ! stack || slides.length < 2 ) {
			return;
		}

		// Shuffle the sponsors (everything after the first card).
		var rest = slides.slice( 1 );
		for ( var i = rest.length - 1; i > 0; i-- ) {
			var j = Math.floor( Math.random() * ( i + 1 ) );
			var tmp = rest[ i ];
			rest[ i ] = rest[ j ];
			rest[ j ] = tmp;
		}
		slides = [ slides[ 0 ] ].concat( rest );

		var dotsWrap = slot.querySelector( '[data-lis-sponsor-dots]' );
		var dots = dotsWrap ? Array.prototype.slice.call( dotsWrap.querySelectorAll( '[data-lis-sponsor-dot]' ) ) : [];
		if ( dotsWrap ) {
			dotsWrap.hidden = false;
		}

		var interval = parseInt( slot.getAttribute( 'data-interval' ), 10 ) || 6000;
		var reduced = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var current = Math.floor( Math.random() * slides.length );
		var hovering = false;
		var focused = false;
		var timer = null;

		function layout( leaving ) {
			var n = slides.length;
			slides.forEach( function ( slide, k ) {
				var pos = ( k - current + n ) % n;
				slide.classList.toggle( 'is-current', 0 === pos );
				if ( 0 === pos ) {
					slide.removeAttribute( 'inert' );
				} else {
					slide.setAttribute( 'inert', '' );
				}
				if ( slide === leaving ) {
					// Slide it off to the side first, then tuck it in at the back.
					slide.classList.add( 'is-leaving' );
					window.setTimeout( function () {
						slide.classList.remove( 'is-leaving' );
						slide.setAttribute( 'data-pos', String( ( slides.indexOf( slide ) - current + n ) % n ) );
					}, reduced ? 0 : 420 );
				} else {
					slide.setAttribute( 'data-pos', String( pos ) );
				}
			} );
			ghosts.forEach( function ( g, k ) {
				g.setAttribute( 'data-pos', String( n + k ) );
			} );
			dots.forEach( function ( dot ) {
				// Dots follow the server order; map each to its slide.
				var slide = slot.querySelectorAll( '[data-lis-sponsor-slide]' )[ parseInt( dot.getAttribute( 'data-lis-sponsor-dot' ), 10 ) ];
				dot.setAttribute( 'aria-pressed', slide === slides[ current ] ? 'true' : 'false' );
			} );
			if ( caption ) {
				var name = slides[ current ].getAttribute( 'data-name' );
				caption.textContent = name
					? ( slot.getAttribute( 'data-caption-one' ) || 'Sponsor' ) + ' · ' + name
					: ( slot.getAttribute( 'data-caption-house' ) || 'Sponsor this page' );
			}
		}

		function show( index, animate ) {
			var leaving = animate ? slides[ current ] : null;
			current = ( index + slides.length ) % slides.length;
			layout( leaving );
		}

		function tick() {
			if ( ! hovering && ! focused && ! document.hidden ) {
				show( current + 1, true );
			}
		}

		function start() {
			if ( reduced || timer ) {
				return;
			}
			timer = window.setInterval( tick, interval );
		}

		dots.forEach( function ( dot ) {
			dot.addEventListener( 'click', function () {
				var slide = slot.querySelectorAll( '[data-lis-sponsor-slide]' )[ parseInt( dot.getAttribute( 'data-lis-sponsor-dot' ), 10 ) ];
				var k = slides.indexOf( slide );
				if ( k !== current ) {
					show( k, true );
				}
			} );
		} );

		slot.addEventListener( 'mouseenter', function () { hovering = true; } );
		slot.addEventListener( 'mouseleave', function () { hovering = false; } );
		slot.addEventListener( 'focusin', function () { focused = true; } );
		slot.addEventListener( 'focusout', function () { focused = false; } );

		// The first layout jumps straight to the random start, with no slide-in.
		slot.classList.add( 'is-starting' );
		layout( null );
		window.requestAnimationFrame( function () {
			window.requestAnimationFrame( function () {
				slot.classList.remove( 'is-starting' );
			} );
		} );
		start();
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-lis-sponsor-slot]' ), setup );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
