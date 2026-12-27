/* Inside the preview frame: draws what the settings screen sends, and says how high it is. */
( function () {
	'use strict';
	var root = document.getElementById( 'sgsp' );
	var admin = window.sgSearchPreviewPage.admin;
	var style = document.head.appendChild( document.createElement( 'style' ) );
	var last;

	function say( message ) {
		window.parent.postMessage( Object.assign( { sgSearchPreview: 1 }, message ), admin );
	}
	function size() {
		var bottom = 0;
		root.querySelectorAll( 'form, .sg-search-bar, .sg-search-results' ).forEach( function ( n ) {
			bottom = Math.max( bottom, n.getBoundingClientRect().bottom );
		} );
		say( { height: Math.ceil( bottom ) + ( 'popup' === last.view ? 48 : 40 ) } );
	}
	function draw() {
		var d = last.parts, form;
		var old = document.getElementById( 'sg-search-inline-css' );
		if ( old ) {
			old.remove();
		}
		style.textContent = d.css;
		document.body.classList.remove( 'is-box', 'is-popup', 'is-theme' );
		document.body.classList.add( 'is-' + last.view );
		Object.assign( window.sgSearch, d.script, { overlay: 0, keep: 0 } );
		if ( 'theme' === last.view ) {
			root.innerHTML = '<form role="search"><input type="search" name="s"></form>';
			root.querySelector( 'input' ).placeholder = root.querySelector( 'input' ).ariaLabel = d.script.search;
			window.sgSearch.attachTo( root.querySelector( 'input' ) );
			form = root.querySelector( 'form' );
		} else {
			root.innerHTML = 'popup' === last.view ? '<div id="sg-search-popup">' + d.bar + '</div>' : d.form;
			form = root.querySelector( 'form' );
			form.classList.add( 'sg-open' );
			window.sgSearch.setup( form );
		}
		form.querySelector( '.search-field' ).value = d.word;
		form.sgShow( d.data, d.word );
		var clear = form.querySelector( '.sg-search-clear' );
		if ( clear ) {
			clear.hidden = false;
		}
		/* The first result as it looks when it is selected. */
		var first = form.querySelector( '.sg-s-products a' );
		if ( first ) {
			first.classList.add( 'on' );
		}
		size();
		root.querySelectorAll( 'img' ).forEach( function ( img ) {
			img.addEventListener( 'load', size );
		} );
	}

	/* It is a picture to look at: nothing in it may open a page or fill a cart. */
	[ 'click', 'mousedown', 'submit', 'keydown' ].forEach( function ( type ) {
		window.addEventListener( type, function ( e ) {
			e.preventDefault();
			e.stopImmediatePropagation();
		}, true );
	} );
	window.addEventListener( 'message', function ( e ) {
		if ( e.source === window.parent && e.origin === admin && e.data && e.data.parts ) {
			last = e.data;
			draw();
		}
	} );
	say( { ready: 1 } );
}() );
