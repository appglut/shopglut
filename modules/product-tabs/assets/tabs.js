/* Product tabs: open a tab from a link (#tab-name), at first or on mouse over, and show the tabs as an accordion on
   the chosen screens. Works on WooCommerce's tabs and on those a ShopGlut page design draws. */
( function () {
	'use strict';
	var options = window.sgProductTabs || {};
	var woo = document.querySelector( '.woocommerce-tabs' );
	var box = woo || document.querySelector( '.sgd-tabs' );
	if ( ! box ) {
		return;
	}
	var tabs = [];
	box.querySelectorAll( woo ? 'ul.tabs a[href^="#tab-"]' : ':scope>.th>button[data-key]' ).forEach( function ( head ) {
		var key = woo ? head.getAttribute( 'href' ).slice( 5 ) : head.getAttribute( 'data-key' );
		var panel = document.getElementById( 'tab-' + key );
		if ( panel ) {
			tabs.push( { key: key, head: head, panel: panel } );
		}
	} );
	function find( key ) {
		return tabs.filter( function ( tab ) {
			return tab.key === key;
		} )[ 0 ];
	}
	function open( key ) {
		var tab = find( key );
		if ( tab ) {
			tab.head.click();
			if ( tab.fold ) {
				fold( tab, true );
			}
			return tab.panel;
		}
		/* A page design can fold its tabs or show them all. */
		var panel = document.getElementById( 'tab-' + key );
		if ( panel && box.contains( panel ) && 'DETAILS' === panel.tagName ) {
			panel.open = true;
		}
		return panel;
	}

	function fromHash() {
		if ( 0 === location.hash.indexOf( '#tab-' ) && open( location.hash.slice( 5 ) ) ) {
			box.scrollIntoView();
		}
	}

	if ( options.first && ! location.hash ) {
		open( options.first );
	}
	if ( parseInt( options.hover, 10 ) ) {
		tabs.forEach( function ( tab ) {
			tab.head.addEventListener( 'mouseenter', function () {
				tab.head.click();
			} );
		} );
	}

	function fold( tab, on ) {
		tab.fold.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
		tab.panel.classList.toggle( 'sg-acc-open', on );
	}
	if ( options.accordion && tabs.length ) {
		var first = location.hash.slice( 5 ) || options.first;
		tabs.forEach( function ( tab, i ) {
			tab.fold = document.createElement( 'button' );
			tab.fold.type = 'button';
			tab.fold.className = 'sg-acc-head';
			tab.fold.textContent = tab.head.textContent.trim();
			tab.fold.setAttribute( 'aria-controls', tab.panel.id );
			tab.panel.parentNode.insertBefore( tab.fold, tab.panel );
			tab.fold.addEventListener( 'click', function () {
				fold( tab, 'true' !== tab.fold.getAttribute( 'aria-expanded' ) );
			} );
			fold( tab, find( first ) ? tab.key === first : 0 === i );
		} );
		var query = window.matchMedia( options.accordion );
		var apply = function () {
			box.classList.toggle( 'sg-accordion', query.matches );
		};
		query.addEventListener( 'change', apply );
		apply();
	}

	window.addEventListener( 'hashchange', fromHash );
	window.addEventListener( 'load', fromHash );
}() );
