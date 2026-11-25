/**
 * 5.3 How BIG? How small? (D68-6 · D72): pick a piece in the carousel → its lower part is shown, the others hidden.
 * The carousel shows a window of 5 slots: with more than 5 pieces the arrows move the row one slot (clamped at both ends) · with
 * 5 or fewer the arrows do nothing (aria-disabled · drawn solid like Figma); at the end of a longer row the arrow is disabled and dimmed. Nothing is selected at first (Figma default frame 1639).
 * Without this script every lower part stays visible (CSS hides them only under html.sh-js).
 */
( function () {
	'use strict';

	var SLOTS = 5;
	var root = document.querySelector( '[data-sh-howbig]' );
	if ( ! root ) {
		return;
	}
	var picks = Array.prototype.slice.call( root.querySelectorAll( '[data-sh-hb-pick]' ) );
	var panels = Array.prototype.slice.call( root.querySelectorAll( '[data-sh-hb-panel]' ) );
	var items = root.querySelector( '[data-sh-hb-items]' );
	var arrows = Array.prototype.slice.call( root.querySelectorAll( '[data-sh-hb-step]' ) );
	var max = Math.max( 0, picks.length - SLOTS );
	var offset = 0;

	function scrollTo( n ) {
		offset = Math.min( max, Math.max( 0, n ) );
		if ( items ) {
			items.style.setProperty( '--sh-hb-off', String( offset ) );
		}
		arrows.forEach( function ( b ) {
			var step = parseInt( b.getAttribute( 'data-sh-hb-step' ), 10 );
			if ( max < 1 ) { // Nothing can scroll (5 pieces or fewer): the arrows stay solid as in Figma, they just do nothing.
				b.setAttribute( 'aria-disabled', 'true' );
				return;
			}
			b.disabled = step < 0 ? offset <= 0 : offset >= max; // More than 5: an arrow at the end of the row is dimmed.
		} );
	}

	/** Bring the slot of pick i into the window (keyboard focus / click). */
	function reveal( i ) {
		if ( i < offset ) {
			scrollTo( i );
		} else if ( i > offset + SLOTS - 1 ) {
			scrollTo( i - SLOTS + 1 );
		}
	}

	function select( n ) {
		picks.forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', String( parseInt( b.getAttribute( 'data-sh-hb-pick' ), 10 ) === n ) );
		} );
		panels.forEach( function ( p ) {
			p.classList.toggle( 'is-active', parseInt( p.getAttribute( 'data-sh-hb-panel' ), 10 ) === n );
		} );
	}

	picks.forEach( function ( b, i ) {
		b.addEventListener( 'click', function () {
			select( parseInt( b.getAttribute( 'data-sh-hb-pick' ), 10 ) );
			reveal( i );
		} );
		b.addEventListener( 'focus', function () {
			reveal( i );
		} );
	} );

	arrows.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			scrollTo( offset + parseInt( b.getAttribute( 'data-sh-hb-step' ), 10 ) );
		} );
	} );

	scrollTo( 0 );
}() );
