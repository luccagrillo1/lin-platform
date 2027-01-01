/**
 * Required publish fields in the block editor (v1.12.0, idea 25).
 * Capturing click on the Publish buttons: when the event has no start time
 * (and isn't All day / multi-day), no venue, or no category, the click is
 * stopped and an error notice lists what's missing. Updating a live event is
 * never blocked. includes/publish-checks.php re-checks on the server.
 */
( function ( wp ) {
	if ( ! wp || ! wp.data ) return;

	function problems() {
		var out = [];
		var q = function ( sel ) { return document.querySelector( sel ); };
		var allDay = q( '#lis_all_day' );
		var multi = q( 'input[name="_lis_timing_mode"][value="multiday"]' );
		var time = q( 'input[name="_lis_start_time"]' );
		if ( time && ! time.value && ! ( allDay && allDay.checked ) && ! ( multi && multi.checked ) ) {
			out.push( 'a start time (or All day)' );
		}
		var venue = q( 'input[name="_lis_location_name"]' );
		if ( venue && ! venue.value.trim() ) out.push( 'a venue' );
		var cats = wp.data.select( 'core/editor' ).getEditedPostAttribute( 'lis_event_category' );
		if ( Array.isArray( cats ) && ! cats.length ) out.push( 'a category' );
		return out;
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '.editor-post-publish-button, .editor-post-publish-panel__toggle' );
		if ( ! btn ) return;
		var status = wp.data.select( 'core/editor' ).getCurrentPostAttribute( 'status' );
		if ( status === 'publish' || status === 'future' ) return;
		var missing = problems();
		if ( ! missing.length ) return;
		e.preventDefault();
		e.stopPropagation();
		wp.data.dispatch( 'core/notices' ).createErrorNotice( 'Can’t publish yet. Needs ' + missing.join( ', ' ) + '.', { id: 'lis-publish-check', isDismissible: true } );
	}, true );
} )( window.wp );
