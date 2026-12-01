/**
 * Home page reviews: a row of cards that turns a page at a time on its own.
 * Four cards show on a computer, two on a tablet and one on a phone (set in
 * store.css). It pauses while the visitor points at it, touches or tabs into it.
 */
( function () {
	var root = document.querySelector( '[data-bs-rslider]' );
	if ( ! root ) {
		return;
	}
	var track = root.querySelector( '.bs-reviews--slider' );
	var cards = Array.prototype.slice.call( track.children );
	var calm = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var timer = null;
	var held = false;
	var controls = null;
	var dots = [];

	function perView() {
		var width = cards[ 0 ].getBoundingClientRect().width;
		return width ? Math.max( 1, Math.round( track.clientWidth / width ) ) : 1;
	}

	function pages() {
		return Math.ceil( cards.length / perView() );
	}

	function current() {
		// Scrolled to the end counts as the last page, even when it holds fewer cards.
		if ( track.scrollLeft >= track.scrollWidth - track.clientWidth - 2 ) {
			return pages() - 1;
		}
		var step = cards.length > 1 ? cards[ 1 ].offsetLeft - cards[ 0 ].offsetLeft : track.clientWidth;
		return Math.round( track.scrollLeft / ( step * perView() ) );
	}

	function go( page ) {
		var total = pages();
		page = ( page + total ) % total;
		var card = cards[ Math.min( page * perView(), cards.length - 1 ) ];
		track.scrollTo( { left: card.offsetLeft - cards[ 0 ].offsetLeft, behavior: calm ? 'auto' : 'smooth' } );
	}

	function button( className, label, onClick ) {
		var el = document.createElement( 'button' );
		el.type = 'button';
		el.className = className;
		el.setAttribute( 'aria-label', label );
		el.addEventListener( 'click', onClick );
		return el;
	}

	var counter = null;

	function mark() {
		var page = current();
		dots.forEach( function ( dot, i ) {
			dot.setAttribute( 'aria-current', i === page ? 'true' : 'false' );
		} );
		if ( counter ) {
			counter.textContent = ( page + 1 ) + ' / ' + pages();
		}
	}

	// Controls only when there are more reviews than fit, rebuilt when the screen size changes.
	function build() {
		if ( controls ) {
			controls.remove();
			controls = null;
			dots = [];
		}
		var total = pages();
		root.classList.toggle( 'is-sliding', total > 1 );
		if ( total < 2 ) {
			return;
		}
		controls = document.createElement( 'div' );
		controls.className = 'bs-rslider__controls';
		controls.appendChild( button( 'bs-rslider__arrow bs-rslider__arrow--prev', root.dataset.prev, function () {
			go( current() - 1 );
		} ) );
		var list = document.createElement( 'div' );
		list.className = 'bs-rslider__dots';
		counter = null;
		// Many pages, as on a phone with lots of reviews: a short "3 / 12" instead of a long row of dots.
		if ( total > 8 ) {
			counter = document.createElement( 'span' );
			counter.className = 'bs-rslider__count';
			counter.setAttribute( 'aria-live', 'polite' );
			list.appendChild( counter );
		}
		for ( var i = 0; i < total && ! counter; i++ ) {
			( function ( page ) {
				var dot = button( 'bs-rslider__dot', root.dataset.page + ' ' + ( page + 1 ), function () {
					go( page );
				} );
				dots.push( dot );
				list.appendChild( dot );
			}( i ) );
		}
		controls.appendChild( list );
		controls.appendChild( button( 'bs-rslider__arrow bs-rslider__arrow--next', root.dataset.next, function () {
			go( current() + 1 );
		} ) );
		root.appendChild( controls );
		mark();
	}

	function stop() {
		clearInterval( timer );
		timer = null;
	}
	function start() {
		if ( ! calm && ! held && ! timer && pages() > 1 ) {
			timer = setInterval( function () {
				go( current() + 1 );
			}, 5000 );
		}
	}
	function hold() {
		held = true;
		stop();
	}
	function release() {
		held = false;
		start();
	}

	var settle = null;
	track.addEventListener( 'scroll', function () {
		clearTimeout( settle );
		settle = setTimeout( mark, 80 );
	} );

	var resized = null;
	window.addEventListener( 'resize', function () {
		clearTimeout( resized );
		resized = setTimeout( function () {
			stop();
			build();
			start();
		}, 200 );
	} );

	root.addEventListener( 'mouseenter', hold );
	root.addEventListener( 'mouseleave', release );
	root.addEventListener( 'focusin', hold );
	root.addEventListener( 'focusout', release );
	root.addEventListener( 'touchstart', hold, { passive: true } );

	build();
	start();
}() );
