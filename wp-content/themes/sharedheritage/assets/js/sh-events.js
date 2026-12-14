/*
 * Events and Activities (task events · D83 · DESIGN-SPEC §15) — comfort only; every control works without this file (links · GET forms · anchors).
 *  - month / year selects submit by themselves (the Go button is hidden by CSS .sh-js) and send one `month=YYYY-MM`
 *  - Filter panel: checkboxes joined into `category=a,b` · Esc / outside click close it · first checkbox gets focus
 *  - small calendar: a click on a day scrolls to that day (List heading / Grid cell), marks it, keeps the address in sync, moves focus
 *  - Grid on a phone: a click on a day switches the day panel under the table (no reload)
 *  - small calendar folds under 1024 (opened again from 1024 up)
 *  - Details: Back = history.back() when the visitor came from the calendar page
 */
( function () {
	'use strict';
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var doc = document;

	function focusEl( el ) {
		if ( ! el ) {
			return;
		}
		if ( ! el.hasAttribute( 'tabindex' ) ) {
			el.setAttribute( 'tabindex', '-1' );
		}
		el.focus( { preventScroll: true } );
	}

	// Month / year selects.
	var pick = doc.querySelector( '[data-sh-ev-pick]' );
	if ( pick ) {
		pick.addEventListener( 'change', function () {
			var m = pick.elements.ev_m, y = pick.elements.ev_y;
			var h = doc.createElement( 'input' );
			h.type = 'hidden';
			h.name = 'month';
			h.value = y.value + '-' + ( '0' + m.value ).slice( -2 );
			pick.appendChild( h );
			m.disabled = true;
			y.disabled = true;
			pick.submit();
		} );
	}

	// Filter.
	var filter = doc.querySelector( '.sh-ev-filter' );
	if ( filter ) {
		var form = filter.querySelector( '[data-sh-ev-filter]' );
		var sum = filter.querySelector( 'summary' );
		if ( form ) {
			form.addEventListener( 'submit', function () {
				var boxes = Array.prototype.slice.call( form.querySelectorAll( 'input[name="category[]"]' ) );
				var on = boxes.filter( function ( b ) { return b.checked; } ).map( function ( b ) { return b.value; } );
				boxes.forEach( function ( b ) { b.disabled = true; } );
				if ( on.length ) {
					var h = doc.createElement( 'input' );
					h.type = 'hidden';
					h.name = 'category';
					h.value = on.join( ',' );
					form.appendChild( h );
				}
			} );
		}
		filter.addEventListener( 'toggle', function () {
			if ( filter.open ) {
				var first = filter.querySelector( 'input[type="checkbox"]' );
				if ( first ) {
					first.focus();
				}
			}
		} );
		doc.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && filter.open ) {
				filter.open = false;
				if ( sum ) {
					sum.focus();
				}
			}
		} );
		doc.addEventListener( 'click', function ( e ) {
			if ( filter.open && ! filter.contains( e.target ) ) {
				filter.open = false;
			}
		} );
	}

	// Small calendar → day.
	var cal = doc.querySelector( '.sh-ev-cal' );
	function markMini( date ) {
		Array.prototype.forEach.call( doc.querySelectorAll( '.sh-ev-minical a[data-sh-ev-day]' ), function ( a ) {
			if ( a.getAttribute( 'data-sh-ev-day' ) === date ) {
				a.setAttribute( 'data-selected', '' );
			} else {
				a.removeAttribute( 'data-selected' );
			}
		} );
	}
	if ( cal ) {
		cal.addEventListener( 'click', function ( e ) {
			var a = e.target.closest ? e.target.closest( 'a[data-sh-ev-day]' ) : null;
			if ( ! a ) {
				return;
			}
			var date = a.getAttribute( 'data-sh-ev-day' );
			var target = doc.getElementById( 'd-' + date );
			if ( ! target ) {
				return;
			}
			e.preventDefault();
			markMini( date );
			target.scrollIntoView( { block: 'start', behavior: reduce ? 'auto' : 'smooth' } );
			if ( window.history && history.replaceState ) {
				history.replaceState( null, '', a.getAttribute( 'href' ) );
			}
			focusEl( target );
		} );
		// Folds under 1024 (opened again from 1024 up — there the heading is not a button).
		var wide = window.matchMedia ? window.matchMedia( '(min-width: 1024px)' ) : null;
		if ( wide ) {
			cal.open = wide.matches;
			var sync = function () { if ( wide.matches ) { cal.open = true; } };
			if ( wide.addEventListener ) {
				wide.addEventListener( 'change', sync );
			}
		}
	}

	// Grid on a phone: day panel.
	var phone = window.matchMedia ? window.matchMedia( '(max-width: 767px)' ) : null;
	var panel = doc.getElementById( 'sh-ev-day-panel' );
	if ( panel ) {
		doc.addEventListener( 'click', function ( e ) {
			var a = e.target.closest ? e.target.closest( 'a[data-sh-ev-pickday]' ) : null;
			if ( ! a || ! phone || ! phone.matches ) {
				return;
			}
			var date = a.getAttribute( 'data-sh-ev-pickday' );
			var sec = doc.getElementById( 'sh-ev-day-' + date );
			if ( ! sec ) {
				return;
			}
			e.preventDefault();
			Array.prototype.forEach.call( panel.children, function ( s ) { s.hidden = s !== sec; } );
			Array.prototype.forEach.call( doc.querySelectorAll( '.sh-ev-grid__cell' ), function ( td ) {
				td.classList.toggle( 'is-selected', td.id === 'd-' + date );
			} );
			if ( window.history && history.replaceState ) {
				history.replaceState( null, '', a.getAttribute( 'href' ) );
			}
			sec.scrollIntoView( { block: 'nearest', behavior: reduce ? 'auto' : 'smooth' } );
			focusEl( sec.querySelector( '.sh-ev-day' ) );
		} );
	}

	// Details: Back.
	var back = doc.querySelector( '[data-sh-ev-back]' );
	if ( back ) {
		back.addEventListener( 'click', function ( e ) {
			try {
				var ref = doc.referrer ? new URL( doc.referrer ) : null;
				if ( ref && ref.origin === window.location.origin && ref.pathname === back.pathname && window.history.length > 1 ) {
					e.preventDefault();
					window.history.back();
				}
			} catch ( err ) { /* follow the link */ }
		} );
	}
}() );
