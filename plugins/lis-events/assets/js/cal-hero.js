/**
 * Calendar page header (v1.28.0) — includes/calendar.php lis_events_render_calendar_hero().
 *
 * The header's search box and "Try" chips drive the calendar's own search box
 * and quick-range chips, in place, instead of reloading the page (which is
 * what they do without JS). The calendar's own copies are hidden on desktop.
 */
( function () {
	'use strict';

	function init() {
		var hero = document.querySelector( '[data-lis-cal-hero]' );
		var app = document.querySelector( '[data-lis-calendar]' );
		if ( ! hero || ! app ) {
			return;
		}
		var form = hero.querySelector( '[data-lis-cal-hero-search]' );
		var input = form && form.querySelector( 'input' );
		var real = app.querySelector( '[data-cal-search]' );
		var main = app.querySelector( '.lis-cal-main' ) || app;

		function toCalendar() {
			var top = main.getBoundingClientRect().top + window.pageYOffset - 90;
			if ( top > window.pageYOffset ) {
				window.scrollTo( { top: top, behavior: 'smooth' } );
			}
		}

		if ( form && input && real ) {
			input.value = real.value || '';
			var push = function () {
				real.value = input.value;
				real.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			};
			input.addEventListener( 'input', push );
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				push();
				toCalendar();
			} );
			// The calendar's "Clear search" buttons empty its box; follow along.
			document.addEventListener( 'click', function ( e ) {
				if ( e.target.closest && e.target.closest( '[data-cal-search-clear]' ) ) {
					input.value = '';
				}
			} );
		}

		var chips = Array.prototype.slice.call( hero.querySelectorAll( '.lis-cal-hero__try [data-range]' ) );
		function sync() {
			chips.forEach( function ( chip ) {
				var r = app.querySelector( '[data-cal-quick-range="' + chip.getAttribute( 'data-range' ) + '"]' );
				chip.setAttribute( 'aria-pressed', r && 'true' === r.getAttribute( 'aria-pressed' ) ? 'true' : 'false' );
			} );
		}
		chips.forEach( function ( chip ) {
			chip.addEventListener( 'click', function ( e ) {
				var r = app.querySelector( '[data-cal-quick-range="' + chip.getAttribute( 'data-range' ) + '"]' );
				if ( ! r ) {
					return; // Fall back to the link.
				}
				e.preventDefault();
				r.click();
				sync();
				toCalendar();
			} );
		} );
		var quick = app.querySelector( '[data-cal-quick]' );
		if ( quick && window.MutationObserver ) {
			new MutationObserver( sync ).observe( quick, { subtree: true, attributes: true, attributeFilter: [ 'aria-pressed' ] } );
		}
		sync();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
