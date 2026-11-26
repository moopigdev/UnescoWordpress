/*
 * Page 5.5 (sh55p · DESIGN-SPEC §13.3): active section in the sticky menu (IntersectionObserver) · Esc closes the drop-down ·
 * a click on a menu link updates the address hash. Without JS everything still works: plain #anchors + CSS smooth scroll.
 */
( function () {
	'use strict';
	var menu = document.getElementById( 'sh-sections' );
	if ( ! menu ) {
		return;
	}
	var links = Array.prototype.slice.call( menu.querySelectorAll( '.sh55-menu__link' ) );
	var list = menu.firstElementChild; // .sh55-menu__list — the horizontally scrolling strip
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function setActive( id ) {
		links.forEach( function ( a ) {
			var on = a.getAttribute( 'data-sh55-target' ) === id;
			a.classList.toggle( 'is-active', on );
			if ( on ) {
				a.setAttribute( 'aria-current', 'location' );
				if ( menu.scrollWidth > menu.clientWidth || menu.firstElementChild.scrollWidth > menu.firstElementChild.clientWidth ) {
					// scroll ONLY the menu strip sideways — scrollIntoView() also moves the document and fights the reader's own scroll (mobile bounce / stuck)
					var rl = list.getBoundingClientRect(), ra = a.getBoundingClientRect();
					list.scrollTo( { left: list.scrollLeft + ra.left - rl.left - ( list.clientWidth - ra.width ) / 2, behavior: reduce ? 'auto' : 'smooth' } );
				}
			} else {
				a.removeAttribute( 'aria-current' );
			}
		} );
	}

	if ( 'IntersectionObserver' in window ) {
		var seen = {};
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) {
				seen[ e.target.id ] = e.isIntersecting;
			} );
			var current = '';
			links.forEach( function ( a ) {
				var id = a.getAttribute( 'data-sh55-target' );
				if ( seen[ id ] ) {
					current = id;
				}
			} );
			if ( current ) {
				setActive( current );
			} else if ( window.scrollY < 10 ) {
				setActive( '' );
			}
		}, { rootMargin: '-45% 0px -50% 0px' } );
		links.forEach( function ( a ) {
			var el = document.getElementById( a.getAttribute( 'data-sh55-target' ) );
			if ( el ) {
				io.observe( el );
			}
		} );
	}

	menu.addEventListener( 'keydown', function ( ev ) {
		if ( 'Escape' !== ev.key ) {
			return;
		}
		var item = ev.target.closest ? ev.target.closest( '.sh55-menu__item--has-sub' ) : null;
		if ( item ) {
			item.classList.add( 'is-closed' );
			var top = item.querySelector( '.sh55-menu__link' );
			if ( top ) {
				top.focus();
			}
		}
	} );
	menu.addEventListener( 'focusin', function ( ev ) { // keyboard / click back into an item re-opens its drop-down
		var item = ev.target.closest ? ev.target.closest( '.sh55-menu__item--has-sub' ) : null;
		if ( item && ev.target !== item.querySelector( '.sh55-menu__link' ) ) {
			item.classList.remove( 'is-closed' );
		}
	} );
	menu.addEventListener( 'keydown', function ( ev ) {
		if ( 'Escape' === ev.key ) {
			return;
		}
		var item = ev.target.closest ? ev.target.closest( '.sh55-menu__item--has-sub' ) : null;
		if ( item && ( 'ArrowDown' === ev.key || 'Enter' === ev.key || ' ' === ev.key ) ) {
			item.classList.remove( 'is-closed' );
		}
	} );
	menu.addEventListener( 'mouseleave', function () {
		Array.prototype.forEach.call( menu.querySelectorAll( '.is-closed' ), function ( i ) {
			i.classList.remove( 'is-closed' );
		} );
	}, true );
}() );
