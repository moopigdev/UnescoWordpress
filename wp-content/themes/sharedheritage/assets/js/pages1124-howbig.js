/**
 * 5.3 How BIG? How small? (D68-6): pick a piece in the carousel → its lower part is shown, the others hidden.
 * Arrows step to the previous / next piece (wrapping). Nothing is selected at first (Figma default frame 1639).
 * Without this script every lower part stays visible (CSS hides them only under html.sh-js).
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-sh-howbig]' );
	if ( ! root ) {
		return;
	}
	var picks = Array.prototype.slice.call( root.querySelectorAll( '[data-sh-hb-pick]' ) );
	var panels = Array.prototype.slice.call( root.querySelectorAll( '[data-sh-hb-panel]' ) );
	var current = 0;

	function select( n ) {
		current = n;
		picks.forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', String( parseInt( b.getAttribute( 'data-sh-hb-pick' ), 10 ) === n ) );
		} );
		panels.forEach( function ( p ) {
			p.classList.toggle( 'is-active', parseInt( p.getAttribute( 'data-sh-hb-panel' ), 10 ) === n );
		} );
	}

	picks.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			select( parseInt( b.getAttribute( 'data-sh-hb-pick' ), 10 ) );
		} );
	} );

	Array.prototype.forEach.call( root.querySelectorAll( '[data-sh-hb-step]' ), function ( b ) {
		b.addEventListener( 'click', function () {
			var ids = picks.map( function ( p ) {
				return parseInt( p.getAttribute( 'data-sh-hb-pick' ), 10 );
			} );
			if ( ! ids.length ) {
				return;
			}
			var step = parseInt( b.getAttribute( 'data-sh-hb-step' ), 10 );
			var i = ids.indexOf( current );
			if ( i < 0 ) {
				i = step > 0 ? -1 : 0;
			}
			select( ids[ ( i + step + ids.length ) % ids.length ] );
		} );
	} );
}() );
