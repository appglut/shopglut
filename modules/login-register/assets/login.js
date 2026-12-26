/**
 * ShopGlut Login & Register: the popup, switching between the forms and sending them without a page load.
 */
( function () {
	'use strict';
	var D = window.sglrData || {}, T = D.i18n || {}, nonce = null, last = null, goAfter = '', resume = null;

	function each( list, fn ) { Array.prototype.forEach.call( list, fn ); }
	function dialog() { return document.getElementById( 'sglr-dialog' ); }
	function fire( name, el, detail ) { return el.dispatchEvent( new CustomEvent( name, { bubbles: true, cancelable: true, detail: detail || {} } ) ); }

	/* Forms ---------------------------------------------------------- */

	function note( box, text, good ) {
		var n = box.querySelector( '.sglr-note' );
		if ( ! n ) { return; }
		n.textContent = text || '';
		n.hidden = ! text;
		n.classList.toggle( 'is-good', !! good );
	}

	function show( box, name, focus ) {
		var pane = box.querySelector( '.sglr-pane[data-name="' + name + '"]' );
		if ( ! pane ) { return false; }
		each( box.querySelectorAll( '.sglr-pane' ), function ( p ) { p.hidden = p !== pane; } );
		each( box.querySelectorAll( '.sglr-tabs [data-pane]' ), function ( b ) { b.setAttribute( 'aria-pressed', b.dataset.pane === name ? 'true' : 'false' ); } );
		var tabs = box.querySelector( '.sglr-tabs' );
		if ( tabs ) { tabs.hidden = name !== 'login' && name !== 'register'; }
		captcha( pane );
		if ( focus !== false ) {
			var first = pane.querySelector( 'input:not([type=hidden]):not([tabindex="-1"]),select,textarea,button' );
			if ( first ) { first.focus(); }
		}
		fire( 'sglr:pane', box, { name: name } );
		return true;
	}

	/* The CAPTCHA script loads when a form with one is seen. */
	var loading = {};
	function captcha( pane ) {
		each( pane.querySelectorAll( '.sglr-captcha' ), function ( slot ) {
			if ( slot.dataset.id !== undefined ) { return; }
			var name = slot.dataset.captcha, tries = 0;
			if ( ! window[ name ] && ! loading[ name ] ) {
				loading[ name ] = 1;
				var s = document.createElement( 'script' );
				s.src = slot.dataset.src; s.async = true;
				document.head.appendChild( s );
			}
			( function wait() {
				if ( window[ name ] && window[ name ].render ) {
					if ( slot.dataset.id === undefined ) { slot.dataset.id = window[ name ].render( slot, { sitekey: slot.dataset.sitekey } ); }
				} else if ( tries++ < 60 ) { setTimeout( wait, 200 ); }
			} )();
		} );
	}
	function resetCaptcha( form ) {
		each( form.querySelectorAll( '.sglr-captcha' ), function ( slot ) {
			var api = window[ slot.dataset.captcha ];
			if ( api && api.reset && slot.dataset.id !== undefined ) { try { api.reset( slot.dataset.id ); } catch ( e ) {} }
		} );
	}

	/** Send a request: { do: …, … } or a form. */
	function send( what, body ) {
		function post() {
			body.set( 'action', 'sglr' );
			body.set( 'do', what );
			body.set( 'sglr_nonce', nonce );
			return fetch( D.ajax, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) { return r.json(); } );
		}
		function fresh() {
			return fetch( D.ajax + '?action=sglr&do=nonce', { credentials: 'same-origin', cache: 'no-store' } ).then( function ( r ) { return r.json(); } ).then( function ( r ) { nonce = r.data.nonce; } );
		}
		return ( nonce ? Promise.resolve() : fresh() ).then( post ).then( function ( r ) {
			if ( r && ! r.success && r.data && r.data.code === 'nonce' ) { return fresh().then( post ); }
			return r;
		} );
	}

	/** Go on after a sign-in. */
	function leave( box, data ) {
		if ( resume ) { try { sessionStorage.setItem( 'sglrResume', JSON.stringify( { url: location.pathname + location.search, sel: resume, t: Date.now() } ) ); } catch ( e ) {} }
		var to = data.redirect || goAfter || box.dataset.redirect;
		if ( to && to.split( '#' )[ 0 ] !== location.href.split( '#' )[ 0 ] ) { location.href = to; return; }
		if ( location.hash === '#login' || location.hash === '#register' || /sglr_msg=/.test( location.search ) ) {
			var u = new URL( location.href ); u.hash = ''; u.searchParams.delete( 'sglr_msg' );
			history.replaceState( null, '', u );
		}
		location.reload();
	}

	/** What the server answered. */
	function answer( box, form, r ) {
		var d = ( r && r.data ) || {};
		if ( ! r || ! r.success ) {
			note( box, d.message || T.fail );
			if ( d.pane ) { if ( d.fill || d.token ) { fill( box, d ); } show( box, d.pane ); }
			if ( d.resend ) { resend( box, form ); }
			resetCaptcha( form );
			var n = box.querySelector( '.sglr-note' );
			if ( n && ! d.pane ) { n.focus(); }
			return;
		}
		if ( d.pane ) { fill( box, d ); note( box, d.message || '', true ); show( box, d.pane ); return; }
		if ( d.done ) {
			var done = box.querySelector( '.sglr-done' );
			note( box, '' );
			if ( ! done ) { note( box, d.message, true ); form.hidden = true; return; }
			done.innerHTML = '<p class="sglr-done-text" tabindex="-1"></p>' + ( d.more || '' );
			done.firstChild.textContent = d.message;
			if ( d.redirect !== undefined ) {
				var go = document.createElement( 'button' );
				go.type = 'button'; go.className = 'sglr-submit'; go.textContent = T.next || 'OK';
				go.addEventListener( 'click', function () { leave( box, d ); } );
				done.appendChild( go );
			}
			show( box, 'done', false );
			done.firstChild.focus();
			return;
		}
		if ( d.redirect !== undefined ) { note( box, d.message, true ); leave( box, d ); return; }
		note( box, d.message, true );
	}

	function fill( box, d ) {
		each( box.querySelectorAll( '[name="token"]' ), function ( i ) { if ( d.token ) { i.value = d.token; } } );
		if ( ! d.fill ) { return; }
		each( box.querySelectorAll( '[name="username"],[name="email"],[name="user_login"]' ), function ( i ) {
			if ( i.closest( '[data-do="register"]' ) && i.name === 'username' ) { return; }
			i.value = d.fill;
		} );
	}

	function resend( box, form ) {
		var n = box.querySelector( '.sglr-note' ), b = document.createElement( 'button' ), who = form.querySelector( '[name="username"],[name="email"]' );
		if ( ! n || ! who ) { return; }
		b.type = 'button'; b.className = 'sglr-link'; b.textContent = T.resend || 'Send again';
		b.addEventListener( 'click', function () {
			var f = new FormData(); f.set( 'username', who.value );
			b.disabled = true;
			send( 'resend', f ).then( function ( r ) { note( box, ( r.data && r.data.message ) || T.fail, r.success ); } );
		} );
		n.appendChild( document.createTextNode( ' ' ) );
		n.appendChild( b );
	}

	document.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest( '.sglr-form' );
		if ( ! form || ! form.dataset.do || ! D.ajax ) { return; }
		e.preventDefault();
		var box = form.closest( '.sglr' );
		// The script hides fields that do not count; the browser must not ask for them.
		each( form.elements, function ( i ) { if ( i.closest( '[data-off]' ) ) { i.disabled = true; } } );
		var ok = ! form.checkValidity || form.checkValidity();
		if ( ! ok ) { form.reportValidity(); return; }
		if ( ! fire( 'sglr:submit', form ) ) { return; }
		var button = form.querySelector( '.sglr-submit' ), body = new FormData( form );
		if ( goAfter && ! body.get( 'redirect' ) ) { body.set( 'redirect', goAfter ); }
		note( box, '' );
		button.disabled = true; button.classList.add( 'is-busy' );
		send( form.dataset.do, body ).then( function ( r ) { answer( box, form, r ); } ).catch( function () { note( box, T.fail ); } ).then( function () {
			button.disabled = false; button.classList.remove( 'is-busy' );
		} );
	} );

	/* The popup ------------------------------------------------------ */

	function open( name, options ) {
		var d = dialog(), box = d && d.querySelector( '.sglr' );
		if ( ! box ) { return false; }
		options = options || {};
		last = document.activeElement;
		goAfter = options.go || '';
		resume = options.resume || null;
		note( box, options.message || '', options.good );
		if ( ! d.open ) { d.showModal(); document.documentElement.classList.add( 'sglr-open' ); }
		if ( name === 'login' || ! name || ! show( box, name ) ) { show( box, box.dataset.first ); }
		return true;
	}
	function close() { var d = dialog(); if ( d && d.open ) { d.close(); } }

	function path( url ) { try { var u = new URL( url, location.href ); return u.origin === location.origin ? u.pathname.replace( /\/+$/, '' ) : null; } catch ( e ) { return null; } }

	document.addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( ! t.closest ) { return; }
		var pane = t.closest( '.sglr [data-pane]' );
		if ( pane ) {
			e.preventDefault();
			var box = pane.closest( '.sglr' );
			note( box, '' );
			show( box, pane.dataset.pane );
			return;
		}
		var eye = t.closest( '.sglr-eye' );
		if ( eye ) {
			var input = eye.parentNode.querySelector( 'input' ), on = input.type === 'password';
			input.type = on ? 'text' : 'password';
			eye.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			eye.setAttribute( 'aria-label', on ? T.hide : T.show );
			return;
		}
		if ( t.closest( '[data-sglr-close]' ) || ( t.id === 'sglr-dialog' ) ) { close(); return; }
		var social = t.closest( '.sglr-social-btn' );
		if ( social && social.href ) {
			var to = goAfter || ( social.closest( '.sglr' ) || { dataset: {} } ).dataset.redirect || location.href.split( '#' )[ 0 ];
			var u = new URL( social.href ); u.searchParams.set( 'to', to );
			social.href = u.toString();
			return;
		}
		if ( ! dialog() || e.metaKey || e.ctrlKey || e.shiftKey || e.button ) { return; }
		var a = t.closest( 'a,[data-sglr-open]' );
		if ( ! a || a.closest( '.sglr' ) ) { return; }
		var name = a.dataset.sglrOpen, hash = ( a.getAttribute( 'href' ) || '' ).split( '#' )[ 1 ], header = a.closest( 'header,nav,footer,.sgwt-top,.sgwt-bottom,.sglr-account' );
		if ( ! name && ( hash === 'login' || hash === 'register' ) ) { name = hash; }
		if ( ! name && D.intercept && a.href && D.account && path( a.href ) === path( D.account ) && path( a.href ) !== '' ) { name = /action=register/.test( a.href ) ? 'register' : 'login'; }
		// The checkout block links to the WordPress login page.
		if ( ! name && D.intercept && a.href && /wp-login\.php(\?redirect_to=|$)/.test( a.href ) && ! a.closest( '#wpadminbar' ) ) { name = 'login'; }
		if ( ! name ) { return; }
		// On My Account the forms are on the page already.
		var onPage = document.querySelector( '.sglr-account-page .sglr' );
		if ( onPage ) { e.preventDefault(); show( onPage, name === 'register' ? 'register' : onPage.dataset.first ); return; }
		// A link in the header means "my account"; one in the page means "let me do this here".
		var go = ( a.hasAttribute( 'data-sglr-go' ) || ( header && a.href && path( a.href ) === path( D.account ) ) ) ? a.href.split( '#' )[ 0 ] : '', back = a.href && /[?&]redirect_to=([^&#]+)/.exec( a.href );
		if ( back ) { go = decodeURIComponent( back[ 1 ] ); }
		if ( open( name, { go: go } ) ) { e.preventDefault(); e.stopPropagation(); }
	}, true );

	document.addEventListener( 'close', function ( e ) {
		if ( e.target.id !== 'sglr-dialog' ) { return; }
		document.documentElement.classList.remove( 'sglr-open' );
		if ( last && last.focus ) { last.focus(); }
	}, true );

	// The account menu closes when another place is clicked.
	document.addEventListener( 'click', function ( e ) {
		each( document.querySelectorAll( 'details.sglr-account[open]' ), function ( d ) { if ( ! d.contains( e.target ) ) { d.open = false; } } );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) { each( document.querySelectorAll( 'details.sglr-account[open]' ), function ( d ) { d.open = false; d.firstElementChild.focus(); } ); }
	} );

	/* Password strength ---------------------------------------------- */

	function strength( p ) {
		if ( p.length < ( D.min || 8 ) ) { return 0; }
		var kinds = [ /[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/ ].filter( function ( r ) { return r.test( p ); } ).length, different = new Set( p ).size;
		var score = ( p.length >= 16 ? 3 : p.length >= 12 ? 2 : 1 ) + ( kinds >= 3 ? 1 : 0 );
		return different < 5 ? 1 : Math.min( 4, score );
	}
	document.addEventListener( 'input', function ( e ) {
		var f = e.target.closest && e.target.closest( '.sglr-field' ), m = f && f.querySelector( '[data-meter]' );
		if ( ! m || e.target.tagName !== 'INPUT' ) { return; }
		var n = strength( e.target.value );
		m.dataset.score = e.target.value ? n : '';
		m.querySelector( 'em' ).textContent = e.target.value ? ( T.meter || [] )[ n ] : '';
	} );

	/* Start ----------------------------------------------------------- */

	function start() {
		each( document.querySelectorAll( '.sglr' ), function ( box ) {
			if ( ! box.closest( 'dialog' ) ) {
				each( box.querySelectorAll( '.sglr-pane:not([hidden])' ), captcha );
				if ( ! box.querySelector( '.sglr-pane' ) ) { captcha( box ); }
			}
		} );
		each( document.querySelectorAll( 'form.register, form.login' ), captcha );
		var code = /[?&]sglr_msg=([a-z]+)/.exec( location.search ), text = code && ( D.messages || {} )[ code[ 1 ] ], page = document.querySelector( '.sglr-account-page .sglr' );
		var name = location.hash === '#register' ? 'register' : 'login', good = code && [ 'confirmed', 'connected', 'waiting' ].indexOf( code[ 1 ] ) >= 0;
		if ( page ) {
			if ( text ) { note( page, text, good ); }
			if ( location.hash === '#register' ) { show( page, 'register', false ); }
		} else if ( ( text && dialog() ) || ( ( location.hash === '#login' || location.hash === '#register' ) && dialog() ) ) {
			open( name, { message: text || '', good: good } );
		} else if ( text ) {
			var where = document.querySelector( '.woocommerce-MyAccount-content' );
			if ( where ) { var p = document.createElement( 'div' ); p.className = good ? 'woocommerce-message' : 'woocommerce-error'; p.setAttribute( 'role', 'alert' ); p.textContent = text; where.insertBefore( p, where.firstChild ); }
		}
		// What the shopper was doing before the sign-in goes on by itself.
		try {
			var r = JSON.parse( sessionStorage.getItem( 'sglrResume' ) || 'null' );
			if ( r && ! dialog() ) {
				sessionStorage.removeItem( 'sglrResume' );
				if ( Date.now() - r.t < 120000 && r.url === location.pathname + location.search ) { setTimeout( function () { var b = document.querySelector( r.sel ); if ( b ) { b.click(); } }, 400 ); }
			}
		} catch ( e ) {}
	}
	/** For themes and other modules. open() answers false when there is no login box on the page. */
	window.shopglutLogin = { open: open, close: close, show: show, send: send, answer: answer, note: note };
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', start ); } else { start(); }
} )();
