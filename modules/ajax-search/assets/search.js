/* Live product search. Text from the server is always put in as text, never as HTML. */
( function () {
	'use strict';
	var cfg = window.sgSearch;
	if ( ! cfg ) {
		return;
	}
	var KEY = 'sgRecentSearches';
	function recent() {
		try {
			return JSON.parse( window.localStorage.getItem( KEY ) ) || [];
		} catch ( e ) {
			return [];
		}
	}
	function remember( q ) {
		if ( ! cfg.keep || ! q ) {
			return;
		}
		try {
			window.localStorage.setItem( KEY, JSON.stringify( [ q ].concat( recent().filter( function ( x ) { return x !== q; } ) ).slice( 0, cfg.keep ) ) );
		} catch ( e ) {}
	}
	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}
	function marked( text, q ) {
		var node = el( 'span' );
		var words = cfg.highlight ? q.toLowerCase().split( /\s+/ ).filter( Boolean ) : [];
		var lower = text.toLowerCase();
		var at = 0;
		while ( at < text.length ) {
			var best = -1, size = 0;
			words.forEach( function ( w ) {
				var i = lower.indexOf( w, at );
				if ( i > -1 && ( best < 0 || i < best ) ) {
					best = i;
					size = w.length;
				}
			} );
			if ( best < 0 ) {
				node.appendChild( document.createTextNode( text.slice( at ) ) );
				break;
			}
			node.appendChild( document.createTextNode( text.slice( at, best ) ) );
			node.appendChild( el( 'mark', '', text.slice( best, best + size ) ) );
			at = best + size;
		}
		return node;
	}
	function link( url, cls ) {
		var a = el( 'a', cls );
		a.href = url;
		a.setAttribute( 'role', 'option' );
		if ( cfg.newTab && url !== '#' ) {
			a.target = '_blank';
			a.rel = 'noopener';
		}
		return a;
	}
	function picture( url ) {
		var img = el( 'img' );
		img.src = url;
		img.alt = '';
		return img;
	}
	function addButton( p, qty ) {
		var b = el( 'button', 'sg-s-add', cfg.add );
		b.type = 'button';
		b.addEventListener( 'click', function () {
			b.disabled = true;
			var body = new URLSearchParams( { product_id: p.id, quantity: qty ? qty.value : 1 } );
			fetch( cfg.cartUrl, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function ( r ) {
				return r.json();
			} ).then( function ( data ) {
				if ( ! data || data.error ) {
					window.location.href = p.url;
					return;
				}
				b.textContent = cfg.added;
				if ( window.jQuery ) {
					window.jQuery( document.body ).trigger( 'added_to_cart', [ data.fragments, data.cart_hash, window.jQuery( b ) ] );
				}
			} ).catch( function () {
				b.disabled = false;
			} );
		} );
		return b;
	}
	var tracked = '';
	function track( q ) {
		if ( cfg.ga && window.gtag && q && q !== tracked ) {
			tracked = q;
			window.gtag( 'event', 'search', { search_term: q } );
		}
	}

	/* A drop-down wider than the thing it hangs on must not leave the screen. */
	function keepInView( node ) {
		node.style.marginLeft = '';
		if ( node.hidden || 'absolute' !== window.getComputedStyle( node ).position ) {
			return;
		}
		var place = node.getBoundingClientRect();
		var over = place.right - document.documentElement.clientWidth + 8;
		if ( over > 0 ) {
			node.style.marginLeft = -Math.min( over, Math.max( 0, place.left - 8 ) ) + 'px';
		} else if ( place.left < 8 && place.width ) {
			node.style.marginLeft = Math.min( 8 - place.left, -over ) + 'px';
		}
	}

	function setup( form ) {
		var input = form.querySelector( '.search-field' );
		var box = form.querySelector( '.sg-search-results' );
		if ( cfg.look && ! box.sgLook ) {
			box.sgLook = true;
			box.className += ' ' + cfg.look;
			box.style.cssText += cfg.lookVars;
		}
		var spin = form.querySelector( '.sg-search-spin' );
		var clear = form.querySelector( '.sg-search-clear' );
		var opener = form.querySelector( '.sg-search-open' );
		var timer, gaTimer, on = -1, wanted = 0, list, panel;

		function open( visible ) {
			box.hidden = ! visible;
			input.setAttribute( 'aria-expanded', visible ? 'true' : 'false' );
			keepInView( box );
		}
		function reset() {
			box.textContent = '';
			on = -1;
			list = box.appendChild( el( 'div', 'sg-s-list' ) );
			panel = null;
		}
		function heading( text ) {
			list.appendChild( el( 'div', 'sg-s-h', text ) );
		}
		function again( q ) {
			var a = link( '#' );
			a.textContent = q;
			a.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				input.value = q;
				input.dispatchEvent( new Event( 'input' ) );
				input.focus();
			} );
			list.appendChild( a );
		}
		function details( p ) {
			if ( ! cfg.details ) {
				return;
			}
			if ( ! panel ) {
				panel = box.appendChild( el( 'div', 'sg-s-panel' ) );
			}
			panel.textContent = '';
			if ( p.big ) {
				panel.appendChild( picture( p.big ) );
			}
			panel.appendChild( el( 'strong', '', p.name ) );
			[ p.price, p.sku, p.stock, p.full ].forEach( function ( t, i ) {
				if ( t ) {
					var part = panel.appendChild( el( 'div', '', t ) );
					if ( ! i && p.was ) {
						part.insertBefore( document.createTextNode( ' ' ), part.firstChild );
						part.insertBefore( el( 'del', '', p.was ), part.firstChild );
					}
				}
			} );
			if ( p.cart ) {
				var qty = el( 'input' );
				qty.type = 'number';
				qty.min = 1;
				qty.value = 1;
				qty.setAttribute( 'aria-label', cfg.qty );
				panel.appendChild( qty );
				panel.appendChild( addButton( p, qty ) );
			} else {
				var view = link( p.url );
				view.textContent = cfg.view;
				panel.appendChild( view );
			}
		}
		function product( p, q ) {
			var row = el( 'div', 'sg-s-row' );
			var a = link( p.url );
			if ( p.image ) {
				a.appendChild( picture( p.image ) );
			}
			var text = el( 'span' );
			text.appendChild( marked( p.name, q ) );
			( p.badges || [] ).forEach( function ( b ) {
				text.appendChild( el( 'span', 'sg-s-badge', b ) );
			} );
			var line = el( 'small', 'sg-s-meta' );
			if ( p.price ) {
				if ( p.was ) {
					line.appendChild( el( 'del', '', p.was ) );
					line.appendChild( document.createTextNode( ' ' ) );
				}
				line.appendChild( el( 'span', 'sg-s-price', p.price ) );
			}
			var rest = [ p.sku, p.stock, p.rating ].filter( Boolean ).join( ' · ' );
			if ( rest ) {
				line.appendChild( document.createTextNode( ( p.price ? ' · ' : '' ) + rest ) );
			}
			text.appendChild( line );
			[ p.desc, p.meta ].forEach( function ( t ) {
				if ( t ) {
					text.appendChild( el( 'small', '', t ) );
				}
			} );
			a.appendChild( text );
			row.appendChild( a );
			if ( cfg.addButton && p.cart ) {
				row.appendChild( addButton( p ) );
			}
			row.addEventListener( 'mouseenter', function () { details( p ); } );
			a.addEventListener( 'focus', function () { details( p ); } );
			a.sgProduct = p;
			return row;
		}
		function params() {
			var extra = '';
			form.querySelectorAll( '[data-sg-param]' ).forEach( function ( f ) {
				var option = f.options ? f.options[ f.selectedIndex ] : f;
				var value = option.getAttribute( 'data-sg-value' ) || ( f.options ? '' : f.value );
				if ( value ) {
					extra += '&' + encodeURIComponent( f.getAttribute( 'data-sg-param' ) ) + '=' + encodeURIComponent( value );
				}
			} );
			return extra;
		}
		function request( q, page ) {
			return fetch( cfg.api + ( cfg.api.indexOf( '?' ) > -1 ? '&' : '?' ) + 'q=' + encodeURIComponent( q ) + '&page=' + page + params() ).then( function ( r ) {
				return r.json();
			} );
		}
		function more( q, page, products, button ) {
			var ticket = wanted;
			button.disabled = true;
			request( q, page ).then( function ( data ) {
				if ( ticket !== wanted || ! data.products ) {
					return;
				}
				data.products.forEach( function ( p ) {
					products.appendChild( product( p, data.corrected || q ) );
				} );
				button.disabled = false;
				if ( ! data.more ) {
					button.remove();
				} else {
					page += 1;
				}
			} );
		}
		function show( data, q ) {
			reset();
			if ( data.banner && data.banner.text ) {
				var banner = data.banner.url ? link( data.banner.url, 'sg-s-banner' ) : el( 'div', 'sg-s-banner' );
				banner.textContent = data.banner.text;
				list.appendChild( banner );
			}
			if ( data.corrected ) {
				heading( cfg.meant.replace( '%s', data.corrected ) );
			}
			if ( data.suggestions.length ) {
				heading( cfg.suggested );
				data.suggestions.forEach( again );
			}
			data.groups.forEach( function ( group ) {
				heading( group.label );
				group.items.forEach( function ( item ) {
					var a = link( item.url );
					if ( item.image ) {
						a.appendChild( picture( item.image ) );
					}
					a.appendChild( marked( item.name, q ) );
					if ( item.count ) {
						a.appendChild( el( 'small', '', ' (' + item.count + ')' ) );
					}
					list.appendChild( a );
				} );
			} );
			if ( data.products.length ) {
				heading( cfg.products );
				var products = list.appendChild( el( 'div', 'sg-s-products' ) );
				data.products.forEach( function ( p ) {
					products.appendChild( product( p, data.corrected || q ) );
				} );
				if ( cfg.loadMore && data.more ) {
					var next = list.appendChild( el( 'button', 'sg-s-more', cfg.loadMore ) );
					var page = 2;
					next.type = 'button';
					next.addEventListener( 'click', function () {
						more( q, page++, products, next );
					} );
				}
				var all = link( data.all, 'sg-s-all' );
				all.textContent = cfg.all;
				list.appendChild( all );
				details( data.products[ 0 ] );
			} else if ( ! data.groups.length ) {
				heading( cfg.none );
			}
			open( true );
		}
		form.sgShow = show; // For the demo of a template.
		function showRecent() {
			var items = cfg.keep ? recent() : [];
			if ( input.value.trim() || ! items.length ) {
				return;
			}
			reset();
			heading( cfg.recent );
			items.forEach( again );
			open( true );
		}
		function run() {
			clearTimeout( timer );
			clearTimeout( gaTimer );
			var q = input.value.trim();
			var ticket = ++wanted;
			if ( clear ) {
				clear.hidden = ! input.value;
			}
			if ( spin ) {
				spin.hidden = true;
			}
			if ( q.length < ( parseInt( input.getAttribute( 'data-min' ), 10 ) || 2 ) ) {
				open( false );
				showRecent();
				return;
			}
			gaTimer = setTimeout( function () { track( q ); }, 1500 );
			timer = setTimeout( function () {
				if ( spin ) {
					spin.hidden = false;
				}
				request( q, 1 ).then( function ( data ) {
					/* A slow earlier answer must not replace a newer one. */
					if ( ticket === wanted && data.products ) {
						show( data, q );
					}
				} ).catch( function () {} ).then( function () {
					if ( spin && ticket === wanted ) {
						spin.hidden = true;
					}
				} );
			}, 220 );
		}
		function full( on ) {
			form.classList.toggle( 'sg-full', on );
			document.documentElement.classList.toggle( 'sg-search-lock', on );
			if ( opener ) {
				keepInView( form.querySelector( '.sg-search-bar' ) );
			}
		}
		function close() {
			open( false );
			full( false );
			form.classList.remove( 'sg-open' );
			if ( opener ) {
				opener.setAttribute( 'aria-expanded', 'false' );
			}
		}

		input.addEventListener( 'focus', function () {
			if ( cfg.overlay && window.innerWidth <= cfg.overlay ) {
				full( true );
			}
			showRecent();
		} );
		input.addEventListener( 'input', run );
		form.addEventListener( 'change', function ( e ) {
			if ( e.target.hasAttribute( 'data-sg-param' ) ) {
				run();
			}
		} );
		if ( clear ) {
			clear.addEventListener( 'click', function () {
				input.value = '';
				input.focus();
				run();
			} );
		}
		if ( opener ) {
			opener.addEventListener( 'click', function () {
				var show = ! form.classList.contains( 'sg-open' );
				if ( ! show ) {
					close();
					return;
				}
				form.classList.add( 'sg-open' );
				opener.setAttribute( 'aria-expanded', 'true' );
				keepInView( form.querySelector( '.sg-search-bar' ) );
				input.focus();
			} );
		}
		/* The theme may not name its field or limit the search to products. */
		if ( form.classList.contains( 'sg-search-attached' ) ) {
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				e.stopImmediatePropagation();
				var q = input.value.trim();
				if ( q ) {
					remember( q );
					track( q );
					window.location.href = cfg.home + ( cfg.home.indexOf( '?' ) > -1 ? '&' : '?' ) + 's=' + encodeURIComponent( q ) + '&post_type=product';
				}
			}, true );
		}
		form.querySelector( '.sg-search-close' ).addEventListener( 'click', function () {
			input.blur();
			close();
		} );
		box.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( 'a' ) ) {
				remember( input.value.trim() );
			}
		} );
		form.addEventListener( 'submit', function () {
			remember( input.value.trim() );
			track( input.value.trim() );
			/* Empty choosers and price fields stay out of the address (an empty highest price would mean 0). */
			var empty = [].filter.call( form.querySelectorAll( 'select[name], [data-sg-param][name]' ), function ( s ) { return ! s.value; } );
			empty.forEach( function ( s ) { s.disabled = true; } );
			setTimeout( function () {
				empty.forEach( function ( s ) { s.disabled = false; } );
			}, 0 );
		} );
		input.addEventListener( 'keydown', function ( e ) {
			var links = box.querySelectorAll( '.sg-s-list a' );
			if ( 'Escape' === e.key ) {
				close();
				return;
			}
			if ( box.hidden || ! links.length ) {
				return;
			}
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				on = ( on + ( 'ArrowDown' === e.key ? 1 : -1 ) + links.length ) % links.length;
				links.forEach( function ( a, i ) { a.classList.toggle( 'on', i === on ); } );
				links[ on ].scrollIntoView( { block: 'nearest' } );
				if ( links[ on ].sgProduct ) {
					details( links[ on ].sgProduct );
				}
			} else if ( 'Enter' === e.key && on > -1 ) {
				e.preventDefault();
				links[ on ].click();
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			/* composedPath: the clicked node may already have been replaced. */
			if ( e.composedPath().indexOf( form ) < 0 ) {
				close();
			}
		} );
	}
	/* A search box the theme drew itself: keep its look, add the live results. */
	function attach( input ) {
		var form = input.form;
		if ( ! form || form.closest( '.sg-search, #wpadminbar' ) || form.classList.contains( 'sg-search-attached' ) ) {
			return;
		}
		/* Only site search: a theme's search box, not the filter box of a list, table or map. */
		var marked = 'search' === form.getAttribute( 'role' ) || 's' === input.name || form.closest( 'header, [role="search"]' );
		if ( ! marked ) {
			return;
		}
		form.classList.add( 'sg-search-attached' );
		form.removeAttribute( 'onsubmit' );
		input.classList.add( 'search-field' );
		input.setAttribute( 'autocomplete', 'off' );
		input.setAttribute( 'data-min', cfg.min );
		var close = el( 'button', 'sg-search-close', '\u00d7' );
		close.type = 'button';
		close.setAttribute( 'aria-label', cfg.close );
		var box = el( 'div', 'sg-search-results' );
		box.setAttribute( 'role', 'listbox' );
		box.hidden = true;
		form.appendChild( close );
		form.appendChild( box );
		setup( form );
	}
	/* A search icon in the header (no box beside it) opens ours. */
	function icons() {
		var popup = document.getElementById( 'sg-search-popup' );
		if ( ! popup ) {
			return;
		}
		function hide() {
			popup.hidden = true;
		}
		document.addEventListener( 'click', function ( e ) {
			var icon = e.target.closest( 'header a, header button' );
			/* Ours, one labelled "Search", or one showing only a magnifying glass. */
			if ( icon && isSearchIcon( icon ) ) {
				e.preventDefault();
				e.stopPropagation();
				popup.hidden = false;
				popup.querySelector( '.search-field' ).focus();
			} else if ( e.target === popup || e.target.closest( '#sg-search-popup .sg-search-close' ) ) {
				hide();
			}
		}, true );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				hide();
			}
		} );
	}

	/* A header with no search at all gets an icon beside the cart, or after its last link. */
	function addIcon() {
		var header = [].filter.call( document.querySelectorAll( 'header' ), function ( h ) {
			return ! h.closest( 'main, article, #sg-search-popup' ) && h.offsetHeight;
		} )[ 0 ];
		if ( ! header || ! document.getElementById( 'sg-search-popup' ) || document.querySelector( '.sghf--header, header .sg-search, header .sg-search-attached, aside .sg-search-attached' ) ) {
			return;
		}
		var items = [].slice.call( header.querySelectorAll( 'a, button' ) );
		if ( items.some( isSearchIcon ) ) {
			return;
		}
		var shown = items.filter( function ( a ) { return a.offsetWidth; } );
		var cart = shown.filter( function ( a ) { return a.href && cfg.cartPage && a.href === cfg.cartPage; } )[ 0 ];
		var near = cart || shown[ shown.length - 1 ];
		var button = el( 'button', 'sg-search-added' );
		button.type = 'button';
		button.setAttribute( 'aria-label', cfg.search );
		button.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>';
		if ( near ) {
			near.parentNode.insertBefore( button, cart ? near : near.nextSibling );
		} else {
			header.appendChild( button );
		}
	}
	function isSearchIcon( node ) {
		return ! node.closest( 'form, .sg-search' ) && ( node.classList.contains( 'sg-search-added' ) || 'Search' === node.getAttribute( 'aria-label' ) || ( ! node.textContent.trim() && !! node.querySelector( '.fa-magnifying-glass, .fa-search' ) ) );
	}

	cfg.setup = setup;
	cfg.attachTo = attach;
	function start() {
		document.querySelectorAll( '.sg-search' ).forEach( setup );
		if ( cfg.attach ) {
			document.querySelectorAll( 'input[type="search"], input[name="s"]:not([type="hidden"])' ).forEach( attach );
			icons();
			if ( cfg.addIcon ) {
				addIcon();
			}
		}
	}
	/* The popup is printed in the footer, possibly after this script. */
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
