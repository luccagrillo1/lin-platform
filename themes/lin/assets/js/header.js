/**
 * Header menus: desktop dropdowns from the keyboard and touch, and the phone
 * menu (a <dialog>, so the browser handles focus, Escape and the page behind).
 * Hovering is CSS only.
 */
( function () {
	'use strict';
	var header = document.getElementById( 'masthead' );
	var drawer = document.getElementById( 'lin-drawer' );
	if ( ! header ) {
		return;
	}
	var nav = header.querySelector( '.lin-nav' );

	function set( item, open ) {
		item.classList.toggle( 'is-open', open );
		item.querySelector( '.lin-sub-toggle' ).setAttribute( 'aria-expanded', open );
	}
	function closeAll( root, except ) {
		root.querySelectorAll( '.is-open' ).forEach( function ( item ) {
			if ( item !== except ) {
				set( item, false );
			}
		} );
	}

	if ( nav ) {
		var pointer = '';
		nav.addEventListener( 'pointerdown', function ( e ) {
			pointer = e.pointerType;
		} );
		nav.addEventListener( 'click', function ( e ) {
			var button = e.target.closest( '.lin-sub-toggle' );
			if ( ! button ) {
				return;
			}
			var item = button.parentElement;
			// With a mouse the menu is already open from hovering, so the arrow is
			// part of the link, as it always was.
			if ( e.detail && pointer === 'mouse' ) {
				item.querySelector( 'a' ).click();
				return;
			}
			closeAll( nav, item );
			set( item, ! item.classList.contains( 'is-open' ) );
		} );
		nav.addEventListener( 'focusout', function ( e ) {
			var item = e.target.closest( '.is-open' );
			if ( item && e.relatedTarget && ! item.contains( e.relatedTarget ) ) {
				set( item, false );
			}
		} );
		document.addEventListener( 'pointerdown', function ( e ) {
			if ( ! nav.contains( e.target ) ) {
				closeAll( nav );
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'Escape' ) {
				return;
			}
			var item = nav.querySelector( '.is-open' );
			if ( item ) {
				set( item, false );
				item.querySelector( '.lin-sub-toggle' ).focus();
			}
			// Escape also puts away a menu held open by the mouse, until it leaves.
			nav.classList.toggle( 'is-dismissed', nav.matches( ':hover' ) );
		} );
		nav.addEventListener( 'pointerleave', function () {
			nav.classList.remove( 'is-dismissed' );
		} );
	}

	var menu = header.querySelector( '.lin-header__menu' );
	if ( ! drawer || ! menu || ! drawer.showModal ) {
		return;
	}
	menu.addEventListener( 'click', function () {
		drawer.showModal();
		menu.setAttribute( 'aria-expanded', 'true' );
	} );
	drawer.addEventListener( 'close', function () {
		menu.setAttribute( 'aria-expanded', 'false' );
		closeAll( drawer );
	} );
	drawer.addEventListener( 'click', function ( e ) {
		var button = e.target.closest( '.lin-sub-toggle' );
		if ( button ) {
			set( button.parentElement, ! button.parentElement.classList.contains( 'is-open' ) );
		} else if ( e.target.closest( '.lin-drawer__close, a[href*="#"]' ) ) {
			drawer.close();
		}
	} );
	window.matchMedia( '(min-width:922px)' ).addEventListener( 'change', function ( e ) {
		if ( e.matches && drawer.open ) {
			drawer.close();
		}
	} );
} )();
