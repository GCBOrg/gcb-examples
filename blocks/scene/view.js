/**
 * Scene: each layer's keys (data-keys) become the keyframes of one Web Animation, paused, and the page's scroll moves
 * its time: 0 when the stage sticks to the top of the screen, 100 when it lets go (a scene that is not held runs as
 * the stage crosses the screen). The browser does the easing, so a key's CSS can be anything it can animate.
 * framesOf is src/controls/scene-keys.js's framesOf. Still for a visitor who asked for less motion.
 *
 * A KEY THAT PLAYS BY ITSELF (`plays`, its seconds) is not part of that: it is a small animation of its own, from
 * however the layer stands to what the key says, played forward when the scroll passes its moment and back when the
 * scroll goes back past it (scene-keys.js's selfOn). While any is playing the page is told (the event gcb:moved), so
 * a block that watches for being shown (a Headline) can look again though nothing scrolled.
 */
( function () {
	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches || ! window.Element || ! Element.prototype.animate ) {
		return;
	}
	function cssOf( text ) {
		var out = {};
		String( text || '' ).split( ';' ).forEach( function ( said ) {
			var colon = said.indexOf( ':' );
			var prop = said.slice( 0, colon ).trim();
			var value = said.slice( colon + 1 ).trim();
			if ( colon > 0 && /^[a-z-]+$/i.test( prop ) && value ) {
				out[ prop.indexOf( '--' ) === 0 ? prop : prop.replace( /-([a-z])/g, function ( m, c ) { return c.toUpperCase(); } ) ] = value;
			}
		} );
		return out;
	}
	function framesOf( keys, fills ) {
		return ( keys || [] ).map( function ( k ) {
			var f = cssOf( k.css );
			f.plays = k.plays > 0 ? Math.min( 10, k.plays ) : 0;
			/* a layer is centred by its translate: a key's own is added to that (scene-keys.js's centred) */
			if ( ! fills && f.translate ) {
				var parts = String( f.translate ).trim().split( /\s+(?![^(]*\))/ );
				f.translate = parts[ 0 ] === 'none' ? '-50% -50%' : 'calc(-50% + ' + parts[ 0 ] + ') calc(-50% + ' + ( parts[ 1 ] || '0px' ) + ')';
			}
			f.offset = k.at / 100;
			if ( ! fills && typeof k.across === 'number' ) { f.left = k.across + '%'; }
			if ( ! fills && typeof k.down === 'number' ) { f.top = k.down + '%'; }
			if ( ! fills && typeof k.width === 'number' ) { f.width = k.width + '%'; }
			return f;
		} );
	}
	/* before a property's first key it is as that key has it, and after its last as that one has it (scene-keys.js's
	   padded): else the browser eases from and back to how the layer stands with no animation */
	function padded( frames ) {
		if ( ! frames.length ) {
			return frames;
		}
		var first = {}, last = {}, prop;
		frames.forEach( function ( f ) {
			for ( prop in f ) {
				if ( prop !== 'offset' ) {
					if ( ! ( prop in first ) ) { first[ prop ] = f[ prop ]; }
					last[ prop ] = f[ prop ];
				}
			}
		} );
		var fill = function ( into, from ) {
			for ( var p in from ) { if ( ! ( p in into ) ) { into[ p ] = from[ p ]; } }
			return into;
		};
		var out = frames.slice();
		if ( out[ 0 ].offset > 0 ) { out.unshift( fill( { offset: 0 }, first ) ); } else { fill( out[ 0 ], first ); }
		var end = out[ out.length - 1 ];
		if ( end.offset < 1 ) { out.push( fill( { offset: 1 }, last ) ); } else { fill( end, last ); }
		return out;
	}
	function read( text ) {
		try { return JSON.parse( text || 'null' ); } catch ( e ) { return null; }
	}
	var scenes = [];
	var due = false;
	function place() {
		due = false;
		scenes.forEach( function ( s ) {
			var stage = s.stage.offsetHeight;
			var held = s.el.offsetHeight - stage;
			var top = s.el.getBoundingClientRect().top;
			/* held: how far through its hold; not held: how far across the screen the stage has come */
			var share = held > 0 ? -top / held : ( window.innerHeight - top ) / ( window.innerHeight + stage );
			var now = Math.max( 0, Math.min( 1, share ) ) * 100;
			s.plays.forEach( function ( a ) { a.currentTime = now; } );
			s.selfs.forEach( function ( one ) {
				var on = now >= one.at;
				if ( ! s.placed ) {
					one.a.pause();
					one.a.currentTime = on ? one.length : 0;
				} else if ( on !== one.on ) {
					var t = Number( one.a.currentTime ) || 0;
					one.a.playbackRate = on ? 1 : -1;
					if ( on ? t < one.length : t > 0 ) {
						one.a.play();
						tell();
					}
				}
				one.on = on;
			} );
			s.placed = true;
		} );
	}
	/* while a key is playing by itself: say so each frame, and once more when the last has finished */
	var telling = false;
	function tell() {
		if ( telling ) {
			return;
		}
		telling = true;
		var step = function () {
			var busy = scenes.some( function ( s ) {
				return s.selfs.some( function ( one ) { return one.a.playState === 'running'; } );
			} );
			window.dispatchEvent( new Event( 'gcb:moved' ) );
			if ( busy ) {
				window.requestAnimationFrame( step );
			} else {
				telling = false;
			}
		};
		window.requestAnimationFrame( step );
	}
	function ask() {
		if ( ! due ) {
			due = true;
			window.requestAnimationFrame( place );
		}
	}
	function all() {
		document.querySelectorAll( '[data-gcb-scene]:not([data-gcb-ready])' ).forEach( function ( el ) {
			el.setAttribute( 'data-gcb-ready', '' );
			var stage = el.querySelector( ':scope > .gcb-scene__stage' );
			if ( ! stage ) {
				return;
			}
			var plays = [];
			var selfs = [];
			var play = function ( layer, keys, fills ) {
				var every = framesOf( keys, fills );
				var frames = padded( every.filter( function ( f ) { return ! f.plays; } ).map( function ( f ) { delete f.plays; return f; } ) );
				if ( frames.length > 1 ) {
					var a = layer.animate( frames, { duration: 100, fill: 'both' } );
					a.pause();
					plays.push( a );
				}
				/* made after the scroll's own, and in order of time: the later one has the last word */
				every.filter( function ( f ) { return f.plays; } ).forEach( function ( f ) {
					var length = f.plays * 1000;
					var at = f.offset * 100;
					delete f.plays;
					delete f.offset;
					var b = layer.animate( [ f ], { duration: length, fill: 'both', easing: 'ease' } );
					/* kept: a browser drops a finished animation once a later one sets the same thing, and this one must still
					   be there to play back when the scroll returns (two colour switches on one stage) */
					if ( b.persist ) { b.persist(); }
					b.pause();
					b.currentTime = 0;
					selfs.push( { a: b, at: at, length: length, on: false } );
				} );
			};
			/* the stage's own keys: CSS only (its background, say) */
			play( stage, read( stage.getAttribute( 'data-keys' ) ), true );
			Array.prototype.forEach.call( stage.querySelectorAll( ':scope > img[data-keys]' ), function ( img ) {
				play( img, read( img.getAttribute( 'data-keys' ) ), img.classList.contains( 'is-fill' ) );
			} );
			var inner = stage.querySelector( ':scope > .gcb-scene__inner' );
			var told = ( inner && read( inner.getAttribute( 'data-keys' ) ) ) || {};
			Array.prototype.forEach.call( inner ? inner.children : [], function ( c, k ) {
				play( c, told[ k ], false );
			} );
			scenes.push( { el: el, stage: stage, plays: plays, selfs: selfs, placed: false } );
		} );
		place();
	}
	window.addEventListener( 'scroll', ask, { passive: true } );
	window.addEventListener( 'resize', ask );
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', all );
	} else {
		all();
	}
} )();
