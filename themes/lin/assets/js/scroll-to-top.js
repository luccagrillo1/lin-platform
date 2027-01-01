/**
 * Scroll to top, as Astra 4.14.0's frontend.js does it (astScrollToTopHandler,
 * astraSmoothScroll). Loaded by themes/lin/inc/scroll-to-top.php only when
 * Astra is not loaded.
 */
( function () {
	var astScrollTop = document.getElementById( 'ast-scroll-top' );
	if ( ! astScrollTop ) {
		return;
	}
	var masthead = document.querySelector( '#page header' );

	function smoothScroll( e, top ) {
		e.preventDefault();
		window.scrollTo( { top: top, left: 0, behavior: 'smooth' } );
	}

	function handler() {
		var content = getComputedStyle( astScrollTop ).content,
			device = astScrollTop.dataset.onDevices;
		content = content.replace( /[^0-9]/g, '' );

		if ( 'both' == device || ( 'desktop' == device && '769' == content ) || ( 'mobile' == device && '' == content ) ) {
			var scrollTop = window.pageYOffset || document.body.scrollTop;
			// Astra tests masthead.length, which an element doesn't have, so
			// the 300 px rule is the one that always applies; kept as is.
			if ( masthead && masthead.length ) {
				astScrollTop.style.display = scrollTop > masthead.offsetHeight + 100 ? 'block' : 'none';
			} else {
				astScrollTop.style.display = window.pageYOffset > 300 ? 'block' : 'none';
			}
		} else {
			astScrollTop.style.display = 'none';
		}
	}

	handler();
	window.addEventListener( 'scroll', handler );
	astScrollTop.onclick = function ( e ) {
		smoothScroll( e, 0 );
	};
	astScrollTop.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Enter' ) {
			smoothScroll( e, 0 );
		}
	} );
} )();
