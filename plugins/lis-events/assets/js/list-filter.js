/**
 * LIS Events — client-side filtering for [lis_events].
 *
 * Filters, ANDed together:
 *   - search     substring over title + venue + excerpt (data-search)
 *   - category   top-level category id (data-cats)
 *   - organizer  single term id, opt-in via organizer_filter="yes" (data-organizer)
 *   - venue      single term id, opt-in via venue_filter="yes" (data-venue)
 *   - range      start timestamp vs a server-supplied boundary (data-start)
 *
 * Everything operates on the already-rendered cards — no fetch, no reload. The
 * trade-off is that only the server-rendered pool (60 events by default) can be
 * filtered; anything past that was never sent to the browser.
 */
( function () {
	'use strict';

	function init( bar ) {
		var wrap = bar.closest( '.lis-events-list-wrap' );
		if ( ! wrap ) {
			return;
		}

		var cards       = Array.prototype.slice.call( wrap.querySelectorAll( '.lis-event-card' ) );
		var noResult    = wrap.querySelector( '.lis-list-noresults' );
		var input       = bar.querySelector( '[data-lis-search]' );
		var orgSelect   = bar.querySelector( '[data-lis-organizer]' );
		var venueSelect = bar.querySelector( '[data-lis-venue]' );

		if ( ! cards.length ) {
			return;
		}

		var bounds = {
			now:   parseInt( bar.getAttribute( 'data-now' ), 10 ) || 0,
			week:  parseInt( bar.getAttribute( 'data-week-end' ), 10 ) || 0,
			month: parseInt( bar.getAttribute( 'data-month-end' ), 10 ) || 0
		};

		var state = {
			search:    '',
			cat:       'all',
			organizer: 'all',
			venue:     'all',
			range:     'all'
		};

		function matches( card ) {
			// Search
			if ( state.search ) {
				var blob = card.getAttribute( 'data-search' ) || '';
				if ( blob.indexOf( state.search ) === -1 ) {
					return false;
				}
			}

			// Category
			if ( state.cat !== 'all' ) {
				var raw = card.getAttribute( 'data-cats' ) || '';
				var ids = raw ? raw.split( ',' ) : [];
				if ( ids.indexOf( state.cat ) === -1 ) {
					return false;
				}
			}

			// Organizer — single term id, exact match.
			if ( state.organizer !== 'all' ) {
				if ( ( card.getAttribute( 'data-organizer' ) || '' ) !== state.organizer ) {
					return false;
				}
			}

			// Venue — single term id, exact match.
			if ( state.venue !== 'all' ) {
				if ( ( card.getAttribute( 'data-venue' ) || '' ) !== state.venue ) {
					return false;
				}
			}

			// Date range
			if ( state.range !== 'all' ) {
				var start = parseInt( card.getAttribute( 'data-start' ), 10 ) || 0;
				var limit = state.range === 'week' ? bounds.week : bounds.month;
				if ( ! start || ! limit || start > limit ) {
					return false;
				}
			}

			return true;
		}

		function apply() {
			var shown = 0;

			cards.forEach( function ( card ) {
				if ( matches( card ) ) {
					card.hidden = false;
					shown++;
				} else {
					card.hidden = true;
				}
			} );

			if ( noResult ) {
				noResult.hidden = shown > 0;
			}
		}

		function setActive( group, btn ) {
			group.forEach( function ( b ) {
				b.classList.toggle( 'is-active', b === btn );
			} );
		}

		// Search — debounced so typing doesn't thrash the DOM on long lists.
		if ( input ) {
			var timer = null;
			input.addEventListener( 'input', function () {
				window.clearTimeout( timer );
				timer = window.setTimeout( function () {
					state.search = input.value.trim().toLowerCase();
					apply();
				}, 120 );
			} );
		}

		var catBtns = Array.prototype.slice.call( bar.querySelectorAll( '[data-lis-cat]' ) );
		catBtns.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				state.cat = btn.getAttribute( 'data-lis-cat' );
				setActive( catBtns, btn );
				apply();
			} );
		} );

		if ( orgSelect ) {
			orgSelect.addEventListener( 'change', function () {
				state.organizer = orgSelect.value;
				apply();
			} );
		}

		if ( venueSelect ) {
			venueSelect.addEventListener( 'change', function () {
				state.venue = venueSelect.value;
				apply();
			} );
		}

		var rangeBtns = Array.prototype.slice.call( bar.querySelectorAll( '[data-lis-range]' ) );
		rangeBtns.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				state.range = btn.getAttribute( 'data-lis-range' );
				setActive( rangeBtns, btn );
				apply();
			} );
		} );
	}

	function boot() {
		var bars = document.querySelectorAll( '[data-lis-list-filter]' );
		Array.prototype.forEach.call( bars, init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
