/* Product table: search, filters, sorting, pages, selection that survives them, and adding to the cart. */
( function ( $ ) {
	'use strict';

	function table( form ) {
		var cfg = JSON.parse( form.getAttribute( 'data-config' ) );
		var body = form.querySelector( 'tbody' );
		var search = form.querySelector( '.sg-pt-search' );
		var order = form.querySelector( '.sg-pt-order' );
		var pages = form.querySelector( '.sg-pt-pages' );
		var more = form.querySelector( '.sg-pt-more' );
		var reset = form.querySelector( '.sg-pt-reset' );
		var all = form.querySelector( '.sg-pt-all' );
		var message = form.querySelector( '.sg-pt-message' );
		var filters = Array.prototype.slice.call( form.querySelectorAll( '[data-filter]' ) );
		var rows = Array.prototype.slice.call( body.rows );
		var picked = {};
		var page = 0;
		var shown = 1;
		var serverPages = cfg.pages;
		var sorted = { orderby: '', order: '' };
		var timer = 0;
		var request = 0;

		function money( value ) {
			var text = value.toFixed( cfg.money.dec );
			return 0 === cfg.money.pos.indexOf( 'left' ) ? cfg.money.symbol + text : text + cfg.money.symbol;
		}
		function box( row ) {
			return row.querySelector( '.sg-pt-check input' );
		}
		function qtyOf( row ) {
			var q = row.querySelector( 'input.qty' );
			return q ? parseFloat( q.value ) || 0 : 1;
		}
		/* The variation chosen in a row with option boxes. */
		function chosen( row ) {
			var holder = row.querySelector( '.sg-pt-options' );
			var out = { variation: 0, attributes: {}, found: null, needed: !! holder };
			if ( ! holder ) {
				return out;
			}
			holder.querySelectorAll( 'select' ).forEach( function ( s ) {
				out.attributes[ s.getAttribute( 'data-attribute' ) ] = s.value;
			} );
			out.found = JSON.parse( holder.getAttribute( 'data-variations' ) ).filter( function ( v ) {
				return Object.keys( out.attributes ).every( function ( key ) {
					return '' !== out.attributes[ key ] && ( ! v.a[ key ] || v.a[ key ] === out.attributes[ key ] );
				} );
			} )[0] || null;
			out.variation = out.found ? out.found.id : 0;
			return out;
		}
		function item( row ) {
			var pick = chosen( row );
			return { id: parseInt( row.getAttribute( 'data-id' ), 10 ), qty: qtyOf( row ), price: parseFloat( row.getAttribute( 'data-price' ) ) || 0, variation: pick.variation, attributes: pick.attributes, needed: pick.needed };
		}
		function line( row ) {
			var cell = row.querySelector( '.sg-pt-line' );
			if ( cell ) {
				cell.textContent = money( qtyOf( row ) * ( parseFloat( row.getAttribute( 'data-price' ) ) || 0 ) );
			}
		}
		function total() {
			var out = form.querySelector( '.sg-pt-total strong' );
			if ( ! out ) {
				return;
			}
			var sum = 0, items = 0;
			Object.keys( picked ).forEach( function ( id ) {
				items += picked[ id ].qty;
				sum += picked[ id ].qty * picked[ id ].price;
			} );
			out.textContent = items + ' · ' + money( sum );
		}
		function remember( row ) {
			var id = row.getAttribute( 'data-id' );
			if ( box( row ).checked ) {
				picked[ id ] = item( row );
			} else {
				delete picked[ id ];
			}
		}
		function say( text, bad, link ) {
			message.hidden = ! text;
			message.classList.toggle( 'is-error', !! bad );
			message.textContent = text || '';
			if ( link ) {
				var a = document.createElement( 'a' );
				a.href = cfg.cartUrl;
				a.textContent = sgPtable.viewCart;
				a.className = 'sg-pt-viewcart';
				message.append( ' ', a );
			}
		}
		function values() {
			var out = {};
			filters.forEach( function ( f ) {
				var value = 'checkbox' === f.type ? ( f.checked ? '1' : '' ) : f.value;
				if ( '' !== value ) {
					out[ f.getAttribute( 'data-filter' ) ] = value;
				}
			} );
			return out;
		}
		function matches( row, q, wanted ) {
			if ( q && row.textContent.toLowerCase().indexOf( q ) < 0 ) {
				return false;
			}
			var price = parseFloat( row.getAttribute( 'data-price' ) ) || 0;
			var terms = row.getAttribute( 'data-terms' ).split( ' ' );
			return Object.keys( wanted ).every( function ( key ) {
				if ( 'min_price' === key ) {
					return price >= parseFloat( wanted[ key ] );
				}
				if ( 'max_price' === key ) {
					return price <= parseFloat( wanted[ key ] );
				}
				if ( 'stock' === key || 'sale' === key ) {
					return '1' === row.getAttribute( 'data-' + key );
				}
				return terms.indexOf( key + '=' + wanted[ key ] ) > -1;
			} );
		}
		/* A table that holds all its rows: show the ones that match, page by page. */
		function draw() {
			var q = search ? search.value.trim().toLowerCase() : '';
			var wanted = values();
			if ( reset ) {
				reset.hidden = ! q && ! Object.keys( wanted ).length;
			}
			var matched = cfg.server ? rows : rows.filter( function ( row ) {
				return matches( row, q, wanted );
			} );
			var size = cfg.server ? 0 : cfg.page;
			// The server says how many pages there are; counting the rows it sent would jump back to page 1.
			var count = cfg.server ? Math.max( 1, serverPages ) : ( size ? Math.max( 1, Math.ceil( matched.length / size ) ) : 1 );
			page = Math.min( page, count - 1 );
			/* Rows stay in the form when hidden, so ticks survive searching and paging. */
			rows.forEach( function ( row ) { row.hidden = true; } );
			var visible = ! size ? matched : ( cfg.more ? matched.slice( 0, shown * size ) : matched.slice( page * size, ( page + 1 ) * size ) );
			visible.forEach( function ( row ) { row.hidden = false; } );
			form.querySelector( '.sg-pt-empty' ).hidden = matched.length > 0;
			pages.hidden = cfg.more || count < 2;
			pages.querySelector( 'span' ).textContent = ( page + 1 ) + ' / ' + count;
			more.hidden = ! cfg.more || ( cfg.server ? page + 1 >= serverPages : visible.length >= matched.length );
		}
		/* A table that asks the server. */
		function fetchRows( append ) {
			var mine = ++request;
			form.classList.add( 'is-busy' );
			$.post( sgPtable.rows, { atts: cfg.atts, sig: cfg.sig, page: page + 1, search: search ? search.value.trim() : '', filters: values(), orderby: sorted.orderby, order: sorted.order } ).done( function ( r ) {
				if ( mine !== request ) {
					return;
				}
				if ( ! r || ! r.success ) {
					say( sgPtable.error, true );
					return;
				}
				var holder = document.createElement( 'tbody' );
				holder.innerHTML = r.data.html;
				if ( ! append ) {
					body.textContent = '';
				}
				while ( holder.firstChild ) {
					body.appendChild( holder.firstChild );
				}
				rows = Array.prototype.slice.call( body.rows );
				serverPages = r.data.pages;
				rows.forEach( function ( row ) {
					var was = picked[ row.getAttribute( 'data-id' ) ];
					if ( was ) {
						box( row ).checked = true;
						var q = row.querySelector( 'input.qty' );
						if ( q ) {
							q.value = was.qty;
						}
						Object.keys( was.attributes ).forEach( function ( key ) {
							var s = row.querySelector( 'select[data-attribute="' + key + '"]' );
							if ( s ) {
								s.value = was.attributes[ key ];
								choose( row );
							}
						} );
					}
					line( row );
				} );
				draw();
			} ).fail( function () {
				say( sgPtable.error, true );
			} ).always( function () {
				form.classList.remove( 'is-busy' );
			} );
		}
		function changed() {
			page = 0;
			shown = 1;
			if ( cfg.server ) {
				if ( reset ) {
					reset.hidden = ! ( search && search.value ) && ! Object.keys( values() ).length;
				}
				clearTimeout( timer );
				timer = setTimeout( function () { fetchRows( false ); }, 350 );
			} else {
				draw();
			}
		}
		function choose( row ) {
			var holder = row.querySelector( '.sg-pt-options' );
			var pick = chosen( row );
			holder.querySelector( 'input[type=hidden]' ).value = pick.variation || '';
			holder.classList.remove( 'is-missing' );
			if ( pick.found ) {
				row.setAttribute( 'data-price', pick.found.p );
				var cell = row.querySelector( '.sg-pt-money' );
				if ( cell ) {
					cell.innerHTML = pick.found.h;
				}
			}
		}
		function add( items, done ) {
			if ( ! items.length ) {
				say( sgPtable.none, true );
				return;
			}
			var missing = items.filter( function ( i ) { return i.needed && ! i.variation; } )[0];
			if ( missing ) {
				var row = body.querySelector( 'tr[data-id="' + missing.id + '"]' );
				if ( row ) {
					row.querySelector( '.sg-pt-options' ).classList.add( 'is-missing' );
					row.querySelector( 'select' ).focus();
				}
				say( sgPtable.options, true );
				return;
			}
			if ( sgPtable.demo ) {
				say( sgPtable.demo );
				return;
			}
			form.classList.add( 'is-busy' );
			say( '' );
			$.post( sgPtable.add, { nonce: form.querySelector( '[name=sg_ptable_nonce]' ).value, items: JSON.stringify( items ) } ).done( function ( r ) {
				if ( ! r || ! r.success || ! r.data.added ) {
					say( r && r.data && r.data.errors.length ? r.data.errors.join( ' ' ) : sgPtable.error, true );
					return;
				}
				if ( 'cart' === cfg.after || 'checkout' === cfg.after ) {
					window.location.href = sgPtable[ cfg.after ];
					return;
				}
				$.each( r.data.fragments, function ( selector, html ) {
					$( selector ).replaceWith( html );
				} );
				$( document.body ).trigger( 'added_to_cart', [ r.data.fragments, r.data.hash ] );
				if ( window.wp && window.wp.data && window.wp.data.dispatch( 'wc/store/cart' ) ) {
					window.wp.data.dispatch( 'wc/store/cart' ).invalidateResolutionForStore();
				}
				cfg.cartUrl = sgPtable.cart;
				say( r.data.message + ( r.data.errors.length ? ' ' + r.data.errors.join( ' ' ) : '' ), r.data.errors.length, true );
				if ( done ) {
					done();
				}
			} ).fail( function () {
				say( sgPtable.error, true );
			} ).always( function () {
				form.classList.remove( 'is-busy' );
			} );
		}

		if ( search ) {
			search.addEventListener( 'input', changed );
			search.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key ) {
					e.preventDefault();
				}
			} );
		}
		filters.forEach( function ( f ) {
			f.addEventListener( 'number' === f.type ? 'input' : 'change', changed );
		} );
		if ( reset ) {
			reset.addEventListener( 'click', function () {
				if ( search ) {
					search.value = '';
				}
				filters.forEach( function ( f ) {
					if ( 'checkbox' === f.type ) {
						f.checked = false;
					} else {
						f.value = '';
					}
				} );
				changed();
			} );
		}
		function go( to ) {
			page = to;
			if ( cfg.server ) {
				fetchRows( false );
			} else {
				draw();
			}
		}
		pages.querySelector( '.sg-pt-prev' ).addEventListener( 'click', function () { go( Math.max( 0, page - 1 ) ); } );
		pages.querySelector( '.sg-pt-next' ).addEventListener( 'click', function () {
			var count = cfg.server ? serverPages : Infinity;
			if ( page + 1 < count ) {
				go( page + 1 );
			}
		} );
		more.querySelector( 'button' ).addEventListener( 'click', function () {
			if ( cfg.server ) {
				page++;
				fetchRows( true );
			} else {
				shown++;
				draw();
			}
		} );
		if ( all ) {
			all.addEventListener( 'change', function () {
				var on = this.checked;
				rows.forEach( function ( row ) {
					if ( ! row.hidden && ! box( row ).disabled ) {
						box( row ).checked = on;
						remember( row );
					}
				} );
				total();
			} );
		}
		function edited( e ) {
			var row = e.target.closest( 'tr' );
			if ( e.target.closest( '.sg-pt-options' ) ) {
				choose( row );
			}
			if ( e.target.classList.contains( 'qty' ) ) {
				if ( ! box( row ).disabled ) {
					box( row ).checked = e.target.value > 0;
				}
			}
			line( row );
			remember( row );
			total();
		}
		body.addEventListener( 'input', edited );
		body.addEventListener( 'change', edited );
		body.addEventListener( 'click', function ( e ) {
			var button = e.target.closest( '.sg-pt-add' );
			if ( button ) {
				var one = item( button.closest( 'tr' ) );
				one.qty = one.qty || 1;
				add( [ one ] );
				return;
			}
			var view = e.target.closest( 'a[data-sg-quickview]' );
			if ( view && window.shopglutQuickViewOpen ) {
				e.preventDefault();
				window.shopglutQuickViewOpen( view.getAttribute( 'data-sg-quickview' ) );
				return;
			}
			var zoom = e.target.closest( 'a.sg-pt-zoom' );
			if ( zoom ) {
				e.preventDefault();
				var over = document.createElement( 'div' );
				over.className = 'sg-pt-overlay';
				var img = document.createElement( 'img' );
				img.src = zoom.href;
				img.alt = '';
				over.appendChild( img );
				var close = function () {
					over.remove();
					document.removeEventListener( 'keydown', esc );
				};
				var esc = function ( k ) {
					if ( 'Escape' === k.key ) {
						close();
					}
				};
				over.addEventListener( 'click', close );
				document.addEventListener( 'keydown', esc );
				document.body.appendChild( over );
			}
		} );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			add( Object.keys( picked ).map( function ( id ) {
				var one = picked[ id ];
				one.qty = one.qty || 1;
				return one;
			} ), function () {
				picked = {};
				rows.forEach( function ( row ) {
					box( row ).checked = false;
				} );
				if ( all ) {
					all.checked = false;
				}
				total();
			} );
		} );
		function sortBy( orderby, way ) {
			sorted = { orderby: orderby, order: way };
			if ( cfg.server ) {
				page = 0;
				fetchRows( false );
				return;
			}
			rows.sort( function ( a, b ) {
				var key = function ( row ) {
					if ( 'price' === orderby ) {
						return row.getAttribute( 'data-price' );
					}
					var cell = row.querySelector( '.sg-pt-name' );
					return cell ? cell.textContent.trim() : '';
				};
				return ( 'desc' === way ? -1 : 1 ) * key( a ).localeCompare( key( b ), undefined, { numeric: true } );
			} );
			rows.forEach( function ( row ) { body.appendChild( row ); } );
			page = 0;
			draw();
		}
		if ( order ) {
			order.addEventListener( 'change', function () {
				if ( ! order.value ) {
					return;
				}
				var parts = order.value.split( ':' );
				/* Dates, sales and ratings are not in the rows; such a table asks the server. */
				if ( ! cfg.server && [ 'title', 'price' ].indexOf( parts[0] ) < 0 ) {
					return;
				}
				sortBy( parts[0], parts[1] );
			} );
			if ( ! cfg.server ) {
				Array.prototype.slice.call( order.options ).forEach( function ( o ) {
					if ( o.value && 0 !== o.value.indexOf( 'title' ) && 0 !== o.value.indexOf( 'price' ) ) {
						o.remove();
					}
				} );
			}
		}
		if ( form.querySelector( '.sg-ptable.is-sortable' ) ) {
			form.querySelectorAll( 'th[data-col]' ).forEach( function ( th ) {
				var col = th.getAttribute( 'data-col' );
				var known = { name: 'title', price: 'price', sku: 'sku', date: 'date', rating: 'rating', id: 'id' };
				if ( [ 'image', 'qty', 'cart', 'view', 'quickview', 'total' ].indexOf( col ) > -1 || ( cfg.server && ! known[ col ] ) ) {
					return;
				}
				th.tabIndex = 0;
				th.style.cursor = 'pointer';
				function sort() {
					var index = th.cellIndex;
					var way = 'ascending' === th.getAttribute( 'aria-sort' ) ? -1 : 1;
					form.querySelectorAll( 'th[aria-sort]' ).forEach( function ( x ) { x.removeAttribute( 'aria-sort' ); } );
					th.setAttribute( 'aria-sort', 1 === way ? 'ascending' : 'descending' );
					if ( cfg.server ) {
						sortBy( known[ col ], 1 === way ? 'asc' : 'desc' );
						return;
					}
					var key = function ( row ) {
						var cell = row.cells[ index ];
						return cell.hasAttribute( 'data-sgpt-sort' ) ? cell.getAttribute( 'data-sgpt-sort' ) : cell.textContent.trim();
					};
					rows.sort( function ( a, b ) {
						return way * key( a ).localeCompare( key( b ), undefined, { numeric: true } );
					} );
					rows.forEach( function ( row ) { body.appendChild( row ); } );
					page = 0;
					draw();
				}
				th.addEventListener( 'click', sort );
				th.addEventListener( 'keydown', function ( e ) {
					if ( 'Enter' === e.key ) {
						sort();
					}
				} );
			} );
		}
		rows.forEach( line );
		draw();
		total();
	}

	document.querySelectorAll( '.sg-ptable-form' ).forEach( table );
}( window.jQuery ) );
