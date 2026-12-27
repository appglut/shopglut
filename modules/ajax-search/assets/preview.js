/* Settings > Design: a live preview beside the fields. */
( function () {
	'use strict';
	var cfg = window.sgSearchPreview;
	var app = document.querySelector( '.agf-app' );
	var panel = app && app.querySelector( '.agf-panel[data-section="design"]' );
	if ( ! cfg || ! panel ) {
		return;
	}
	var form = app.querySelector( 'form' );
	var view = 'box', parts = null, ready = false, asked = 0, sent = '', timer;

	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		node.className = cls || '';
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}
	var side = el( 'aside', 'sgsp' );
	side.setAttribute( 'aria-label', cfg.title );
	var head = side.appendChild( el( 'div', 'sgsp-head' ) );
	head.appendChild( el( 'strong', '', cfg.title ) );
	var tabs = head.appendChild( el( 'div', 'sgsp-views' ) );
	tabs.setAttribute( 'role', 'group' );
	Object.keys( cfg.views ).forEach( function ( key ) {
		var b = tabs.appendChild( el( 'button', '', cfg.views[ key ] ) );
		b.type = 'button';
		b.setAttribute( 'aria-pressed', key === view );
		b.addEventListener( 'click', function () {
			view = key;
			tabs.querySelectorAll( 'button' ).forEach( function ( x ) {
				x.setAttribute( 'aria-pressed', x === b );
			} );
			draw();
		} );
	} );
	var stage = side.appendChild( el( 'div', 'sgsp-stage is-busy' ) );
	var hold = stage.appendChild( el( 'div', 'sgsp-hold' ) ); // As high as the scaled frame looks.
	var frame = document.createElement( 'iframe' );
	frame.title = cfg.title;
	frame.tabIndex = -1;
	var note = side.appendChild( el( 'p', 'sgsp-note', cfg.text ) );
	note.setAttribute( 'role', 'status' );
	panel.classList.add( 'has-sgsp' );
	panel.appendChild( side );

	/* The frame is as wide as the widest thing in it, and made smaller to fit. */
	function fit( height ) {
		var room = stage.clientWidth, wide = room;
		if ( parts && 'box' === view && parts.width ) {
			wide = parts.width + 32;
		} else if ( 'popup' === view ) {
			wide = 440; // Narrower, its buttons do not fit on one line.
		} else if ( parts && 'theme' === view ) {
			wide = Math.ceil( parts.min / 0.9 );
		}
		wide = Math.max( room, wide );
		frame.style.width = wide + 'px';
		frame.style.transform = 'scale(' + room / wide + ')';
		if ( height ) {
			frame.style.height = height + 'px';
			hold.style.height = Math.ceil( height * room / wide ) + 'px';
		}
	}
	function draw() {
		if ( ready && parts ) {
			fit();
			frame.contentWindow.postMessage( { view: view, parts: parts }, new URL( cfg.page ).origin );
		}
	}
	function values() {
		var out = new URLSearchParams();
		new FormData( form ).forEach( function ( value, name ) {
			if ( 0 === name.indexOf( cfg.option + '[' ) && 'string' === typeof value ) {
				out.append( name, value );
			}
		} );
		return out;
	}
	function failed() {
		note.textContent = cfg.failed + ' ';
		var again = note.appendChild( el( 'button', 'button-link', cfg.retry ) );
		again.type = 'button';
		again.addEventListener( 'click', update );
	}
	function update() {
		var body = values(), ticket = ++asked;
		sent = body.toString();
		body.append( 'action', cfg.action );
		body.append( 'nonce', cfg.nonce );
		stage.classList.add( 'is-busy' );
		fetch( cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function ( r ) {
			return r.json();
		} ).then( function ( answer ) {
			if ( ticket !== asked ) {
				return;
			}
			if ( ! answer || ! answer.success ) {
				throw new Error();
			}
			parts = answer.data;
			note.textContent = cfg.text;
			draw();
		} ).catch( function () {
			if ( ticket === asked ) {
				failed();
			}
		} ).then( function () {
			if ( ticket === asked ) {
				stage.classList.remove( 'is-busy' );
			}
		} );
	}
	/* Colour pickers and dropdowns set their fields by script: compare the values instead of trusting one event. */
	function look() {
		if ( ready && panel.offsetParent && ! document.hidden && values().toString() !== sent ) {
			clearTimeout( timer );
			timer = setTimeout( update, 250 );
			sent = values().toString();
		}
	}

	window.addEventListener( 'message', function ( e ) {
		if ( e.source !== frame.contentWindow || ! e.data || ! e.data.sgSearchPreview ) {
			return;
		}
		if ( e.data.ready ) {
			ready = true;
			update();
		} else if ( e.data.height ) {
			fit( e.data.height );
		}
	} );
	window.addEventListener( 'resize', draw );
	/* Load the page only when the Design section is opened. */
	new IntersectionObserver( function ( entries, watcher ) {
		if ( entries.some( function ( x ) { return x.isIntersecting; } ) ) {
			watcher.disconnect();
			frame.src = cfg.page;
			hold.appendChild( frame );
			setInterval( look, 400 );
		}
	} ).observe( panel );
}() );
