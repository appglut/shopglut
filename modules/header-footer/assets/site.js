/* ShopGlut headers and footers. */
( function () {
	'use strict';
	var D = window.sghfData || {}, hover = window.matchMedia( '(hover:hover) and (pointer:fine)' );
	function all( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); }

	/* ---- Submenus and mega menus ---- */
	function set( li, open ) {
		li.classList.toggle( 'is-open', open );
		var b = li.querySelector( ':scope > .sghf-arrow, :scope > .sghf-cats-b' );
		if ( b ) { b.setAttribute( 'aria-expanded', open ? 'true' : 'false' ); }
		if ( ! open ) { all( '.is-open', li ).forEach( function ( x ) { set( x, false ); } ); return; }
		var panel = li.querySelector( ':scope > .sghf-sub, :scope > .sghf-mega, :scope > .sghf-cats-l' );
		if ( ! panel || li.closest( '.sghf-folded' ) ) { return; }
		if ( li.matches( '.is-full' ) ) { return; }
		// Keep it on the screen: submenus of submenus open to the other side, the rest moves over.
		panel.classList.remove( 'is-flip' );
		panel.style.marginLeft = '';
		var r = panel.getBoundingClientRect(), wide = document.documentElement.clientWidth, over = Math.max( 0, r.right - wide + 8 ) || Math.min( 0, r.left - 8 );
		if ( ! over ) { return; }
		if ( li.closest( '.sghf-sub, .sghf-cats-l' ) ) { panel.classList.add( 'is-flip' ); } else { panel.style.marginLeft = -over + 'px'; }
	}
	function shut( li ) { all( ':scope > .is-open', li.parentNode ).forEach( function ( x ) { if ( x !== li ) { set( x, false ); } } ); }
	function flies( li ) { return li && ! li.closest( '.sghf-folded' ); }
	var timers = new WeakMap();
	document.addEventListener( 'pointerover', function ( e ) {
		if ( 'click' === D.open || ! hover.matches || 'touch' === e.pointerType || ! e.target.closest ) { return; }
		for ( var li = e.target.closest( '.sghf .has-sub' ); li; li = li.parentElement && li.parentElement.closest( '.has-sub' ) ) {
			if ( ! flies( li ) ) { continue; }
			clearTimeout( timers.get( li ) );
			if ( ! li.classList.contains( 'is-open' ) ) {
				( function ( one ) { timers.set( one, setTimeout( function () { shut( one ); set( one, true ); }, 90 ) ); }( li ) );
			}
		}
	} );
	document.addEventListener( 'pointerout', function ( e ) {
		if ( 'click' === D.open || ! hover.matches || 'touch' === e.pointerType || ! e.target.closest ) { return; }
		for ( var li = e.target.closest( '.sghf .has-sub' ); li; li = li.parentElement && li.parentElement.closest( '.has-sub' ) ) {
			if ( ! flies( li ) || ( e.relatedTarget && li.contains( e.relatedTarget ) ) ) { continue; }
			clearTimeout( timers.get( li ) );
			( function ( one ) { timers.set( one, setTimeout( function () { set( one, false ); }, 220 ) ); }( li ) );
		}
	} );

	/* ---- Clicks ---- */
	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target : document.body, b, li, d;
		b = t.closest( '.sghf-arrow, .sghf-cats-b' );
		if ( b ) {
			li = b.parentNode;
			clearTimeout( timers.get( li ) );
			var open = ! li.classList.contains( 'is-open' );
			if ( flies( li ) ) { shut( li ); }
			set( li, open );
			return;
		}
		// "Opens with a click", and the first touch on an item with a submenu.
		b = t.closest( '.sghf .has-sub > .sghf-link' );
		if ( b && flies( b.parentNode ) && 'click' === D.open && ! b.parentNode.classList.contains( 'is-open' ) ) {
			e.preventDefault();
			shut( b.parentNode );
			set( b.parentNode, true );
			return;
		}
		b = t.closest( '[data-sghf-open]' );
		if ( b ) {
			d = document.getElementById( b.getAttribute( 'data-sghf-open' ) );
			if ( d && ! d.open ) {
				d.showModal();
				d._from = b;
				var f = d.classList.contains( 'sghf-search-top' ) && d.querySelector( 'input[type=search]' );
				if ( f ) { f.focus(); }
			}
			return;
		}
		b = t.closest( 'dialog.sghf' );
		if ( b && ( t === b || t.closest( '[data-sghf-close]' ) || ( t.closest( 'a[href]' ) && /#/.test( t.closest( 'a[href]' ).getAttribute( 'href' ) ) ) ) ) {
			// A click on the dark part around it counts as a click on the dialog itself.
			var r = b.getBoundingClientRect();
			if ( t !== b || e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom ) { b.close(); }
		}
		b = t.closest( '[data-fold]' );
		if ( b ) {
			li = b.closest( '.sghf-fold' );
			b.setAttribute( 'aria-expanded', li.classList.toggle( 'is-open' ) ? 'true' : 'false' );
			return;
		}
		if ( t.closest( '[data-sghf-top]' ) ) {
			window.scrollTo( { top: 0, behavior: window.matchMedia( '(prefers-reduced-motion:reduce)' ).matches ? 'auto' : 'smooth' } );
			return;
		}
		b = t.closest( '[data-news-next]' );
		if ( b ) { news( b.closest( '.sghf-news' ) ); return; }
		b = t.closest( '[data-news-close]' );
		if ( b ) {
			b = b.closest( '.sghf-news' );
			try { localStorage.setItem( 'sghf-news-' + b.dataset.key, '1' ); } catch ( x ) {} // eslint-disable-line no-empty
			b.closest( '.sghf-row' ).hidden = true;
			return;
		}
		if ( ! t.closest( '.sghf .is-open' ) ) {
			all( '.sghf .is-open' ).forEach( function ( x ) { if ( flies( x ) && ! x.matches( '.sghf-fold,.is-pinned' ) ) { set( x, false ); } } );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key || ! e.target.closest ) { return; }
		var li = e.target.closest( '.sghf .is-open:not(.sghf-fold):not(.is-pinned)' ) || document.querySelector( '.sghf .has-sub.is-open, .sghf-cats.is-open:not(.is-pinned)' );
		if ( li && flies( li ) ) {
			set( li, false );
			var b = li.querySelector( ':scope > .sghf-arrow, :scope > .sghf-cats-b' );
			if ( b && li.contains( e.target ) ) { b.focus(); }
		}
	} );
	document.addEventListener( 'focusout', function ( e ) {
		var li = e.target.closest && e.target.closest( '.sghf .is-open:not(.sghf-fold):not(.is-pinned)' );
		while ( li ) {
			if ( flies( li ) && e.relatedTarget && ! li.contains( e.relatedTarget ) ) { set( li, false ); }
			li = li.parentElement && li.parentElement.closest( '.is-open:not(.sghf-fold):not(.is-pinned)' );
		}
	} );

	/* ---- Header that stays ---- */
	var last = window.scrollY, busy = false;
	function scroll() {
		busy = false;
		var y = Math.max( 0, window.scrollY );
		all( '.sghf--header' ).forEach( function ( h ) {
			var stuck = h.classList.contains( 'is-stuck' ), tall = h.offsetHeight;
			if ( stuck ? y <= 4 : y > ( h.matches( '.is-over' ) ? 30 : tall + 40 ) ) { h.classList.toggle( 'is-stuck' ); }
			if ( h.classList.contains( 'is-up' ) && Math.abs( y - last ) > 4 ) {
				h.classList.toggle( 'is-away', y > last && y > tall + 60 && ! h.querySelector( '.is-open' ) && ! h.contains( document.activeElement ) );
			}
		} );
		if ( Math.abs( y - last ) > 4 ) { last = y; }
	}
	window.addEventListener( 'scroll', function () { if ( ! busy ) { busy = true; requestAnimationFrame( scroll ); } }, { passive: true } );

	/* ---- News, countdown, newsletter ---- */
	function news( box ) {
		var li = all( 'li', box ), i = li.findIndex( function ( x ) { return ! x.hidden; } );
		li[ i ].hidden = true;
		li[ ( i + 1 ) % li.length ].hidden = false;
	}
	function tick() {
		all( '.sghf-count' ).forEach( function ( box ) {
			var s = Math.max( 0, Math.floor( box.dataset.end - Date.now() / 1000 ) ), v = { d: Math.floor( s / 86400 ), h: Math.floor( s / 3600 ) % 24, m: Math.floor( s / 60 ) % 60, s: s % 60 };
			all( '[data-t]', box ).forEach( function ( x ) { x.textContent = v[ x.dataset.t ]; } );
			if ( ! s ) { box.hidden = true; }
		} );
	}
	document.addEventListener( 'submit', function ( e ) {
		var f = e.target;
		if ( ! f.matches || ! f.matches( '[data-sghf-mail]' ) ) { return; }
		e.preventDefault();
		var data = new FormData( f ), note = f.querySelector( '[role=status]' ), b = f.querySelector( 'button' );
		data.append( 'action', 'sghf_subscribe' );
		data.append( 'page', location.href.split( '?' )[ 0 ] );
		b.disabled = true;
		fetch( D.ajax, { method: 'POST', body: data, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } ).then( function ( r ) {
			note.textContent = r.data.message;
			if ( r.success ) { f.reset(); }
		} ).catch( function () { note.textContent = D.fail; } ).then( function () { note.hidden = false; b.disabled = false; } );
	} );

	function start() {
		all( '.sghf-news' ).forEach( function ( box ) {
			var gone = false;
			try { gone = box.querySelector( '[data-news-close]' ) && localStorage.getItem( 'sghf-news-' + box.dataset.key ); } catch ( x ) {} // eslint-disable-line no-empty
			if ( gone ) { box.closest( '.sghf-row' ).hidden = true; return; }
			if ( box.querySelectorAll( 'li' ).length > 1 ) {
				setInterval( function () { if ( ! box.matches( ':hover,:focus-within' ) ) { news( box ); } }, 1000 * box.dataset.seconds );
			}
		} );
		all( '.sghf--header.is-sticky:not(.is-over)' ).forEach( function ( h ) {
			// Some themes wrap the header in a box of its own height, where it could not stay.
			var p = h.parentElement;
			if ( p !== document.body && p.offsetHeight < h.offsetHeight + 60 ) {
				p.style.minHeight = h.offsetHeight + 'px';
				h.classList.add( 'is-loose' );
			}
		} );
		if ( document.querySelector( '.sghf-count' ) ) { tick(); setInterval( tick, 1000 ); }
		scroll();
	}
	if ( 'loading' === document.readyState ) { document.addEventListener( 'DOMContentLoaded', start ); } else { start(); }
}() );
