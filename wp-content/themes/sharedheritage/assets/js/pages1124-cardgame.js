/**
 * 5.2 Card-and-Art Game (D68-5 · DESIGN-SPEC §11.6 / §11.9).
 *  - click a row → a random card of that row's group replaces the card back (flip 0.4 s) · again = another card
 *  - "download template" → PNG A4 landscape 3508×2480 built in a canvas: the A5 template twice (x=6 and x=1754),
 *    a dashed cut line down the middle, the 3 drawn cards in the Spirit / Body / Power boxes of BOTH halves.
 *    Groups not drawn yet leave their box empty. All pictures are same-origin, so the canvas is never tainted.
 * Data comes from data-sh-cardgame (JSON): {cards:{spirit:[{src,alt}],…}, template, filename, i18n}.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-sh-cardgame]' );
	if ( ! root ) {
		return;
	}
	var data;
	try {
		data = JSON.parse( root.getAttribute( 'data-sh-cardgame' ) );
	} catch ( e ) {
		return;
	}
	var status = root.querySelector( '[data-sh-cg-status]' );
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var drawn = {}; // group → index in data.cards[group]

	// A4 @300 dpi and the A5 template layout (DESIGN-SPEC §11.9 · measured on the template file).
	var A4 = { w: 3508, h: 2480 };
	var A5 = { w: 1748, h: 2481, leftX: 6, rightX: 1754 };
	var BOXES = { // top-left of each box's outline in A5 pixels
		spirit: { x: 79, y: 1751, w: 510, h: 654 },
		body: { x: 623, y: 1751, w: 509, h: 654 },
		power: { x: 1166, y: 1751, w: 509, h: 654 }
	};
	var PAD = 20;

	function say( text ) {
		if ( status ) {
			status.textContent = text;
		}
	}

	function pick( group ) {
		var list = data.cards[ group ] || [];
		if ( ! list.length ) {
			return -1;
		}
		if ( list.length === 1 ) {
			return 0;
		}
		var i;
		do {
			i = Math.floor( Math.random() * list.length );
		} while ( i === drawn[ group ] );
		return i;
	}

	function show( img, src, alt ) {
		function swap() {
			img.src = src;
			img.alt = alt || '';
			img.classList.remove( 'is-flipping' );
		}
		var loader = new Image();
		loader.onload = function () {
			if ( reduce ) {
				swap();
				return;
			}
			img.classList.add( 'is-flipping' );
			window.setTimeout( swap, 200 ); // half of the 0.4 s flip
		};
		loader.onerror = swap;
		loader.src = src;
	}

	Array.prototype.forEach.call( root.querySelectorAll( '[data-sh-cg-row]' ), function ( row ) {
		var group = row.getAttribute( 'data-sh-cg-row' );
		var img = row.querySelector( 'img' );
		row.addEventListener( 'click', function () {
			var i = pick( group );
			if ( i < 0 || ! img ) {
				return;
			}
			drawn[ group ] = i;
			var card = data.cards[ group ][ i ];
			show( img, card.src, card.alt );
			say( ( data.i18n.drawn || '%s' ).replace( '%s', card.alt || '' ) );
		} );
	} );

	function load( src ) {
		return new Promise( function ( resolve, reject ) {
			var im = new Image();
			im.onload = function () {
				resolve( im );
			};
			im.onerror = function () {
				reject( new Error( 'load ' + src ) );
			};
			im.src = src;
		} );
	}

	function containIn( im, box ) { // card picture kept in proportion, centred in the box minus padding
		var iw = box.w - 2 * PAD;
		var ih = box.h - 2 * PAD;
		var s = Math.min( iw / im.naturalWidth, ih / im.naturalHeight );
		var w = Math.round( im.naturalWidth * s );
		var h = Math.round( im.naturalHeight * s );
		return { x: box.x + PAD + Math.round( ( iw - w ) / 2 ), y: box.y + PAD + Math.round( ( ih - h ) / 2 ), w: w, h: h };
	}

	function build() {
		var jobs = [ load( data.template ) ];
		var groups = Object.keys( BOXES ).filter( function ( g ) {
			return typeof drawn[ g ] === 'number';
		} );
		groups.forEach( function ( g ) {
			jobs.push( load( data.cards[ g ][ drawn[ g ] ].src ) );
		} );
		return Promise.all( jobs ).then( function ( ims ) {
			var canvas = document.createElement( 'canvas' );
			canvas.width = A4.w;
			canvas.height = A4.h;
			var ctx = canvas.getContext( '2d' );
			ctx.fillStyle = '#ffffff';
			ctx.fillRect( 0, 0, A4.w, A4.h );
			ctx.imageSmoothingQuality = 'high';
			[ A5.leftX, A5.rightX ].forEach( function ( ox ) {
				ctx.drawImage( ims[ 0 ], ox, 0, A5.w, A5.h );
			} );
			groups.forEach( function ( g, k ) {
				var im = ims[ k + 1 ];
				var r = containIn( im, BOXES[ g ] );
				[ A5.leftX, A5.rightX ].forEach( function ( ox ) {
					ctx.drawImage( im, ox + r.x, r.y, r.w, r.h );
				} );
			} );
			ctx.save(); // dashed cut line on the seam of the two A5 sheets
			ctx.strokeStyle = '#6c757d';
			ctx.lineWidth = 3;
			ctx.setLineDash( [ 24, 16 ] );
			ctx.beginPath();
			ctx.moveTo( A5.rightX, 0 );
			ctx.lineTo( A5.rightX, A4.h );
			ctx.stroke();
			ctx.restore();
			return new Promise( function ( resolve, reject ) {
				canvas.toBlob( function ( blob ) {
					return blob ? resolve( blob ) : reject( new Error( 'toBlob' ) );
				}, 'image/png' );
			} );
		} );
	}

	var button = root.querySelector( '[data-sh-cg-download]' );
	if ( button && data.template ) {
		button.addEventListener( 'click', function () {
			if ( button.getAttribute( 'aria-busy' ) === 'true' ) {
				return;
			}
			button.setAttribute( 'aria-busy', 'true' );
			say( data.i18n.working || '' );
			build().then( function ( blob ) {
				var url = URL.createObjectURL( blob );
				var a = document.createElement( 'a' );
				a.href = url;
				a.download = ( data.filename || 'template' ) + '.png';
				document.body.appendChild( a );
				a.click();
				document.body.removeChild( a );
				window.setTimeout( function () {
					URL.revokeObjectURL( url );
				}, 10000 );
				say( data.i18n.done || '' );
			} ).catch( function () {
				say( data.i18n.error || '' );
			} ).then( function () {
				button.removeAttribute( 'aria-busy' );
			} );
		} );
	}
}() );
