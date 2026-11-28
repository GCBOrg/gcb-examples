/**
 * Path — the block's own small driver, on a wide screen. The page as printed is whole (the line drawn, every stop in
 * place); this plays it: how far the line is drawn follows the scroll, a stop appears as the line reaches it, and a
 * box that rides travels with the line's tip.
 *   a held line   stays in the middle of the screen while its holder (several screens tall) scrolls past: 0 at its
 *                 top, 1 at its foot;
 *   a tall line   runs down the page and is drawn as far as the middle of the screen.
 * A person who asked for less motion, and a phone, get the page as printed. No library.
 */
( function () {
	var wide = window.matchMedia( '(min-width: 782px)' );
	var still = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var live = [];

	function setUp( root ) {
		if ( root.hasAttribute( 'data-gcb-ready' ) ) {
			return;
		}
		root.setAttribute( 'data-gcb-ready', '' );
		var line = root.querySelector( '.gcb-path__line' );
		var stage = root.querySelector( '.gcb-path__stage' );
		var hold = root.querySelector( '.gcb-path__hold' );
		var stops = [];
		try {
			stops = JSON.parse( root.getAttribute( 'data-gcb-stops' ) || '[]' );
		} catch ( e ) {}
		if ( ! line || ! stage || ! hold || ! line.getTotalLength ) {
			return;
		}
		var dots = root.querySelectorAll( '.gcb-path__dot' );
		var boxes = root.querySelectorAll( '.gcb-path__boxes .gcb-layout__box' );
		var long = line.getTotalLength();
		/* the line sampled, in the art's own units (1000 by 1000 over the stage): a place for any share of its length */
		var N = 200, samples = [];
		for ( var k = 0; k <= N; k++ ) {
			samples.push( line.getPointAtLength( ( long * k ) / N ) );
		}
		var tall = root.classList.contains( 'is-tall' );
		
		line.removeAttribute( 'pathLength' );
		var reach = [ 0 ];
		function measure() {
			var sx = stage.clientWidth / 1000, sy = stage.clientHeight / 1000;
			for ( var i = 1; i <= N; i++ ) {
				reach[ i ] = reach[ i - 1 ] + Math.hypot( ( samples[ i ].x - samples[ i - 1 ].x ) * sx, ( samples[ i ].y - samples[ i - 1 ].y ) * sy );
			}
		}
		function drawn( p ) {
			var at = Math.max( 0, Math.min( 1, p ) ) * N, k = Math.min( N - 1, Math.floor( at ) );
			return reach[ k ] + ( reach[ k + 1 ] - reach[ k ] ) * ( at - k );
		}

		/* the place a share of the way along the line, between the two samples it falls among */
		function place( p ) {
			var at = Math.max( 0, Math.min( 1, p ) ) * N, k = Math.min( N - 1, Math.floor( at ) ), t = at - k;
			return { x: samples[ k ].x + ( samples[ k + 1 ].x - samples[ k ].x ) * t, y: samples[ k ].y + ( samples[ k + 1 ].y - samples[ k ].y ) * t };
		}

		function progress() {
			var h = window.innerHeight;
			if ( ! tall ) {
				/* held in the middle of the screen from when its holder's top reaches that place until its foot does:
				   0 as it is caught, 1 as it is let go */
				var r = hold.getBoundingClientRect();
				var top = Math.max( 0, ( h - stage.offsetHeight ) / 2 );
				root.style.setProperty( '--gcb-path-top', top + 'px' );
				return Math.max( 0, Math.min( 1, ( top - r.top ) / Math.max( 1, r.height - stage.offsetHeight ) ) );
			}
			/* a tall line: as far along as the first place it reaches the middle of the screen */
			var s = stage.getBoundingClientRect();
			var y = ( ( h / 2 - s.top ) / Math.max( 1, s.height ) ) * 1000;
			
			for ( var i = 0; i <= N; i++ ) {
				if ( samples[ i ].y >= y ) {
					if ( i === 0 ) {
						return 0;
					}
					var gap = samples[ i ].y - samples[ i - 1 ].y;
					return ( i - 1 + ( gap > 0 ? ( y - samples[ i - 1 ].y ) / gap : 1 ) ) / N;
				}
			}
			return 1;
		}

		
		var boxesEl = root.querySelector( '.gcb-path__boxes' );
		var held = tall && boxesEl && window.CSS && CSS.supports( 'position', 'sticky' ) && stops.filter( function ( stop ) {
			return stop.box && stop.ride;
		} ).length === 1;
		var rode = null, rodeHigh = 0, rodeUp = 0, set = {};
		/* how tall the riding box is, and how far its own rule shifts it up or down from where it is laid (a box
		   beside the line is centred on the tip: shifted up by half its height) */
		function sized( box ) {
			rodeHigh = box.offsetHeight;
			rodeUp = window.DOMMatrix ? new DOMMatrix( getComputedStyle( box ).transform ).m42 : 0;
		}
		function style( el, key, value ) {
			if ( set[ key ] !== value ) {
				set[ key ] = value;
				el.style[ key ] = value;
			}
		}
		function hold_( box, stop, p ) {
			if ( rode !== box ) {
				rode = box;
				box.classList.add( 'is-riding' );
				sized( box );
				if ( window.ResizeObserver ) {
					new ResizeObserver( function () {
						if ( box.offsetHeight !== rodeHigh ) {
							sized( box );
							draw();
						}
					} ).observe( box );
				}
			}
			var w = stage.clientWidth, h = stage.clientHeight;
			var q = place( Math.max( stop.at, p ) );
			style( box, 'left', 'auto' );
			style( box, 'top', Math.round( window.innerHeight / 2 + stop.box[ 1 ] * h ) + 'px' );
			
			var from = Math.max( -rodeUp, ( place( stop.at ).y / 1000 + stop.box[ 1 ] ) * h );
			var to = Math.max( from, Math.min( h - rodeUp - rodeHigh, ( samples[ N ].y / 1000 + stop.box[ 1 ] ) * h ) );
			style( box, 'marginTop', from + 'px' );
			style( box, 'marginLeft', ( q.x / 1000 + stop.box[ 0 ] ) * w + 'px' );
			if ( set.high !== ( set.high = Math.round( to + rodeHigh ) + 'px' ) ) {
				boxesEl.style.height = set.high;
			}
		}
		function letGo() {
			if ( rode ) {
				rode.classList.remove( 'is-riding' );
				rode.style.left = rode.style.top = rode.style.marginTop = rode.style.marginLeft = '';
				boxesEl.style.height = '';
				rode = null;
				set = {};
			}
		}

		function draw() {
			/* played only where the stage is shown: a wide screen and a Path with the room (style.css: 720px) */
			var on = wide.matches && ! still.matches && root.clientWidth >= 720;
			root.classList.toggle( 'is-live', on );
			if ( ! on ) {
				line.style.strokeDasharray = '';
				letGo();
				return;
			}
			var p = progress();
			measure();
			line.style.strokeDasharray = drawn( p ) + 'px ' + ( reach[ N ] + 100 ) + 'px';
			var b = 0, at = null;
			stops.forEach( function ( stop, i ) {
				/* a stop that is always shown is there from the start; the rest appear as the line reaches them */
				var status = stop.always || stop.at <= p + 0.002 ? 'reached' : 'ahead';
				if ( dots[ i ] ) {
					dots[ i ].setAttribute( 'data-status', status );
				}
				if ( ! stop.box ) {
					return;
				}
				var box = boxes[ b++ ];
				if ( ! box ) {
					return;
				}
				box.setAttribute( 'data-status', status );
				/* the box the line reached last (one that rides is not a place on the line) */
				if ( ! stop.ride && stop.at <= p + 0.002 ) {
					at = box;
				}
				if ( stop.ride && held ) {
					hold_( box, stop, p );
				} else if ( stop.ride ) {
					/* with the tip of the line once it has passed the dot */
					var q = place( Math.max( stop.at, p ) );
					box.style.left = q.x / 10 + stop.box[ 0 ] * 100 + '%';
					box.style.top = q.y / 10 + stop.box[ 1 ] * 100 + '%';
				}
			} );
			tell( at );
		}
		/* WHICH BOX THE LINE IS AT, SAID ALOUD: when the box the line reached last changes, the path says so with a
		   `gcb:reached` event on itself (detail.box: that box, null before the first) and keeps it as `_gcbReached`
		   for anything that starts later. A Rider (blocks/path-rider) listens and shows what that box gives. */
		var told;
		function tell( box ) {
			if ( box === told ) {
				return;
			}
			told = box;
			root._gcbReached = box;
			root.dispatchEvent( new CustomEvent( 'gcb:reached', { detail: { box: box } } ) );
		}
		live.push( draw );
		draw();
	}

	function all() {
		document.querySelectorAll( '.gcb-path' ).forEach( setUp );
	}
	function redraw() {
		live.forEach( function ( draw ) {
			draw();
		} );
	}
	function start() {
		all();
		window.addEventListener( 'scroll', redraw, { passive: true } );
		window.addEventListener( 'resize', redraw );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
