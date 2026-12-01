/**
 * Gentle falling snow over the page. Clicks pass straight through it. It rests
 * while the tab is hidden and does not run when the device asks for less motion.
 */
( function () {
	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		return;
	}
	var canvas = document.createElement( 'canvas' );
	canvas.className = 'bs-snow';
	canvas.setAttribute( 'aria-hidden', 'true' );
	canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:9990';
	document.body.appendChild( canvas );

	var ctx = canvas.getContext( '2d' );
	var ratio = Math.min( window.devicePixelRatio || 1, 2 );
	var width = 0;
	var height = 0;
	var flakes = [];
	var running = false;
	var last = 0;

	function flake( anywhere ) {
		return {
			x: Math.random() * width,
			y: anywhere ? Math.random() * height : -10,
			r: 1.5 + Math.random() * 2.5,
			speed: 25 + Math.random() * 45,
			drift: Math.random() * Math.PI * 2,
			sway: 10 + Math.random() * 20,
		};
	}

	function size() {
		width = window.innerWidth;
		height = window.innerHeight;
		canvas.width = width * ratio;
		canvas.height = height * ratio;
		ctx.setTransform( ratio, 0, 0, ratio, 0, 0 );
		// Fewer flakes on a phone: light on the battery and the eye.
		var count = Math.round( Math.min( 90, Math.max( 30, width / 14 ) ) );
		while ( flakes.length < count ) {
			flakes.push( flake( true ) );
		}
		flakes.length = count;
	}

	function draw( time ) {
		if ( ! running ) {
			return;
		}
		var step = last ? Math.min( ( time - last ) / 1000, 0.05 ) : 0;
		last = time;
		ctx.clearRect( 0, 0, width, height );
		// White flakes with a soft shadow, so they show on light pages too.
		ctx.fillStyle = 'rgba(255,255,255,.95)';
		ctx.shadowColor = 'rgba(90,35,64,.35)';
		ctx.shadowBlur = 3;
		for ( var i = 0; i < flakes.length; i++ ) {
			var f = flakes[ i ];
			f.y += f.speed * step;
			f.drift += step;
			var x = f.x + Math.sin( f.drift ) * f.sway;
			if ( f.y > height + 10 ) {
				flakes[ i ] = flake( false );
				continue;
			}
			ctx.beginPath();
			ctx.arc( x, f.y, f.r, 0, Math.PI * 2 );
			ctx.fill();
		}
		window.requestAnimationFrame( draw );
	}

	function play() {
		if ( ! running && ! document.hidden ) {
			running = true;
			last = 0;
			window.requestAnimationFrame( draw );
		}
	}

	size();
	window.addEventListener( 'resize', size );
	document.addEventListener( 'visibilitychange', function () {
		if ( document.hidden ) {
			running = false;
		} else {
			play();
		}
	} );
	play();
}() );
