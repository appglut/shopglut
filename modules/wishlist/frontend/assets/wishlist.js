/**
 * ShopGlut Wishlist: buttons, variations, wishlist page (quantity, bulk actions, add to cart, undo),
 * sharing, QR code and print.
 *
 * Add-ons (ShopGlut Pro) use window.shopglutWishlistApi and these DOM events on document:
 *   shopglut:wishlist:beforeadd  (cancelable) detail { id, button } — call preventDefault() to take over,
 *                                 then api.toggle( id, { list: 'abc' } ).
 *   shopglut:wishlist:changed    detail { id, added, count, data }.
 */
( function () {
	'use strict';

	var cfg = window.shopglutWishlist || {};
	var i18n = cfg.i18n || {};
	var known = ( cfg.ids || [] ).map( Number );

	function post( data ) {
		var body = new URLSearchParams();
		Object.keys( data ).forEach( function ( k ) {
			if ( undefined !== data[ k ] && null !== data[ k ] ) {
				body.append( k, data[ k ] );
			}
		} );
		body.append( 'nonce', cfg.nonce || '' );
		return fetch( cfg.ajax, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString()
		} ).then( function ( r ) {
			return r.json();
		} );
	}

	/**
	 * Toast. action: { label, run } adds a button (undo); null shows the toast even when notifications are off.
	 */
	function notify( message, added, action ) {
		if ( ! message ) {
			return;
		}
		if ( 'notification-off' === cfg.notification && undefined === action ) {
			return;
		}
		var box = document.querySelector( '.shopglut-wl-note' );
		if ( ! box ) {
			box = document.createElement( 'div' );
			box.setAttribute( 'role', 'status' );
			document.body.appendChild( box );
		}
		var popup = 'popup-notification' === cfg.notification;
		box.className = 'shopglut-wl-note ' + ( popup ? 'is-popup' : 'is-side pos-' + ( cfg.position || 'bottom-right' ) ) + ( added ? ' is-added' : ' is-removed' );
		box.innerHTML = '';
		var text = document.createElement( 'span' );
		text.textContent = message;
		box.appendChild( text );
		if ( action ) {
			var undo = document.createElement( 'button' );
			undo.type = 'button';
			undo.textContent = action.label;
			undo.addEventListener( 'click', function () {
				box.classList.remove( 'is-visible' );
				action.run();
			} );
			box.appendChild( undo );
		} else if ( added && cfg.page ) {
			var link = document.createElement( 'a' );
			link.href = cfg.page;
			link.textContent = i18n.view;
			box.appendChild( link );
		}
		box.classList.add( 'is-visible' );
		clearTimeout( box._t );
		box._t = setTimeout( function () {
			box.classList.remove( 'is-visible' );
		}, action ? 6000 : 3500 );
	}

	function setCount( count ) {
		document.querySelectorAll( '.shopglut-wl-count' ).forEach( function ( el ) {
			el.textContent = count;
			el.hidden = ! count && el.hasAttribute( 'data-hide-empty' );
		} );
	}

	function setState( id, added ) {
		id = Number( id );
		known = known.filter( function ( k ) {
			return k !== id;
		} );
		if ( added ) {
			known.push( id );
		}
		document.querySelectorAll( '.shopglut-wl-btn[data-product="' + id + '"]' ).forEach( function ( b ) {
			b.classList.toggle( 'is-added', added );
			b.setAttribute( 'aria-pressed', added ? 'true' : 'false' );
			var t = b.querySelector( '.shopglut-wl-text' );
			if ( t ) {
				t.textContent = added ? t.getAttribute( 'data-on' ) : t.getAttribute( 'data-off' );
				b.title = t.textContent;
			}
		} );
	}

	function emit( name, detail, cancelable ) {
		var ev = new CustomEvent( 'shopglut:wishlist:' + name, { detail: detail, cancelable: !! cancelable } );
		document.dispatchEvent( ev );
		return ev;
	}

	function toggle( id, opts ) {
		opts = opts || {};
		var buttons = document.querySelectorAll( '.shopglut-wl-btn[data-product="' + id + '"]' );
		buttons.forEach( function ( b ) {
			b.classList.add( 'is-loading' );
		} );
		return post( { action: 'shopglut_wishlist_toggle', product_id: id, mode: opts.mode || 'toggle', list: opts.list || '' } ).then( function ( r ) {
			buttons.forEach( function ( b ) {
				b.classList.remove( 'is-loading' );
			} );
			if ( ! r.success ) {
				if ( r.data && r.data.login ) {
					// The Login & Register module opens its box here and adds the product after the sign-in.
					if ( window.shopglutLogin && window.shopglutLogin.open( 'login', { resume: '.shopglut-wl-btn[data-product="' + id + '"]:not(.is-added)' } ) ) {
						return r;
					}
					window.location.href = r.data.login;
					return r;
				}
				notify( r.data && r.data.message, false );
				return r;
			}
			setState( r.data.id, r.data.in_any );
			setCount( r.data.count );
			emit( 'changed', { id: r.data.id, added: r.data.added, count: r.data.count, data: r.data } );
			if ( r.data.added && 'redirect' === cfg.afterAdd && cfg.page && ! opts.quiet ) {
				window.location.href = cfg.page;
				return r;
			}
			if ( ! opts.quiet ) {
				notify( r.data.message, r.data.added );
			}
			return r;
		} );
	}

	/* Variable products: the button follows the chosen variation. */
	function initVariations() {
		if ( ! window.jQuery ) {
			return;
		}
		var $ = window.jQuery;
		$( 'form.variations_form' ).each( function () {
			var form = this;
			var scope = form.closest( '.product' ) || document;
			var btn = scope.querySelector( '.shopglut-wl-btn[data-parent]' );
			if ( ! btn ) {
				return;
			}
			var parent = btn.getAttribute( 'data-parent' );
			var show = function ( id ) {
				btn.setAttribute( 'data-product', id );
				setState( id, known.indexOf( Number( id ) ) > -1 );
			};
			$( form ).on( 'found_variation', function ( e, variation ) {
				if ( variation && variation.variation_id ) {
					show( variation.variation_id );
				}
			} ).on( 'reset_data', function () {
				show( parent );
			} );
		} );
	}

	/* Cache-safe states: ask the server which products are in the wishlist. */
	function loadState() {
		if ( ! cfg.ajaxState || ! document.querySelector( '.shopglut-wl-btn, .shopglut-wl-count' ) ) {
			return;
		}
		post( { action: 'shopglut_wishlist_state' } ).then( function ( r ) {
			if ( ! r.success ) {
				return;
			}
			known = r.data.ids.map( Number );
			document.querySelectorAll( '.shopglut-wl-btn' ).forEach( function ( b ) {
				setState( b.getAttribute( 'data-product' ), known.indexOf( Number( b.getAttribute( 'data-product' ) ) ) > -1 );
			} );
			setCount( r.data.count );
		} );
	}

	/* Wishlist page */
	function pageOf( el ) {
		return el.closest( '.shopglut-wl-page' );
	}

	function pageData( page ) {
		return { context: page ? page.getAttribute( 'data-context' ) : 'page', list: page ? page.getAttribute( 'data-list' ) : '' };
	}

	function rowsFor( page, ids ) {
		return ids.map( function ( id ) {
			return page.querySelector( 'tr[data-product="' + id + '"]' );
		} ).filter( Boolean );
	}

	function dropRows( page, ids ) {
		rowsFor( page, ids ).forEach( function ( row ) {
			row.remove();
		} );
		if ( ! page.querySelector( 'tbody tr' ) ) {
			window.location.reload();
		}
	}

	function selected( page ) {
		return Array.prototype.map.call( page.querySelectorAll( '.shopglut-wl-check:checked' ), function ( c ) {
			return c.value;
		} );
	}

	function allIds( page ) {
		var all = page.querySelector( '.shopglut-wl-all' );
		if ( all && all.getAttribute( 'data-ids' ) ) {
			return all.getAttribute( 'data-ids' ).split( ',' );
		}
		return Array.prototype.map.call( page.querySelectorAll( 'tbody tr[data-product]' ), function ( r ) {
			return r.getAttribute( 'data-product' );
		} );
	}

	function qtys( page, ids ) {
		return ids.map( function ( id ) {
			var row = page.querySelector( 'tr[data-product="' + id + '"]' );
			var input = row && row.querySelector( '.shopglut-wl-qty' );
			return input ? input.value : ( row ? row.getAttribute( 'data-qty' ) : 1 );
		} );
	}

	function bulk( page, op, ids, extra ) {
		var d = pageData( page );
		var data = { action: 'shopglut_wishlist_bulk', op: op, ids: ids.join( ',' ), qtys: qtys( page, ids ).join( ',' ), context: d.context, list: d.list };
		Object.keys( extra || {} ).forEach( function ( k ) {
			data[ k ] = extra[ k ];
		} );
		page.classList.add( 'is-busy' );
		return post( data ).then( function ( r ) {
			page.classList.remove( 'is-busy' );
			if ( ! r.success ) {
				notify( r.data && r.data.message, false, null );
				return r;
			}
			if ( r.data.redirect ) {
				window.location.href = r.data.redirect;
				return r;
			}
			if ( 'cart' === op && 'cart' === d.context && r.data.added && r.data.added.length ) {
				window.location.reload(); // Wishlist box on the cart page: show the new cart.
				return r;
			}
			if ( r.data.reload ) {
				window.location.reload();
				return r;
			}
			if ( undefined !== r.data.count ) {
				setCount( r.data.count );
			}
			if ( r.data.removed && r.data.removed.length ) {
				dropRows( page, r.data.removed.map( String ) );
			}
			if ( 'cart' === op && window.jQuery ) {
				window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
			}
			if ( r.data.message ) {
				notify( r.data.message, 'cart' === op || ! r.data.failed || ! r.data.failed.length, 'cart' === op ? null : undefined );
			}
			return r;
		} );
	}

	/* Mini wishlist: a dropdown under the counter, or a side drawer. */
	var mini = null;

	function closeMini() {
		if ( mini ) {
			mini.remove();
			mini = null;
		}
		document.body.classList.remove( 'shopglut-wl-drawer-open' );
	}

	function openMini( counter ) {
		var type = counter.getAttribute( 'data-mini' ) || cfg.mini;
		closeMini();
		mini = document.createElement( 'div' );
		mini.className = 'shopglut-wl-mini is-' + type;
		mini.setAttribute( 'role', 'dialog' );
		mini.innerHTML = '<div class="shopglut-wl-mini-panel"><div class="shopglut-wl-mini-head"><strong></strong><button type="button" class="shopglut-wl-mini-close" aria-label="Close">&times;</button></div><div class="shopglut-wl-mini-body is-loading"></div></div>';
		document.body.appendChild( mini );
		if ( 'dropdown' === type ) {
			var box = counter.getBoundingClientRect();
			var panel = mini.querySelector( '.shopglut-wl-mini-panel' );
			panel.style.top = ( box.bottom + window.scrollY + 8 ) + 'px';
			panel.style.left = Math.max( 8, Math.min( box.right + window.scrollX - 320, document.documentElement.clientWidth - 328 ) ) + 'px';
		} else {
			document.body.classList.add( 'shopglut-wl-drawer-open' );
		}
		requestAnimationFrame( function () {
			if ( mini ) {
				mini.classList.add( 'is-open' );
			}
		} );
		post( { action: 'shopglut_wishlist_mini' } ).then( function ( r ) {
			if ( ! mini || ! r.success ) {
				return;
			}
			mini.querySelector( '.shopglut-wl-mini-head strong' ).textContent = r.data.title;
			var body = mini.querySelector( '.shopglut-wl-mini-body' );
			body.classList.remove( 'is-loading' );
			body.innerHTML = r.data.html;
			setCount( r.data.count );
		} );
	}

	if ( 'hover' === cfg.miniOpen ) {
		document.addEventListener( 'mouseover', function ( e ) {
			var counter = e.target.closest && e.target.closest( '.shopglut-wl-counter[data-mini="dropdown"]' );
			if ( counter && ! mini ) {
				openMini( counter );
			}
		} );
		document.addEventListener( 'mouseout', function ( e ) {
			if ( mini && mini.classList.contains( 'is-dropdown' ) && ! ( e.relatedTarget && ( e.relatedTarget.closest( '.shopglut-wl-mini' ) || e.relatedTarget.closest( '.shopglut-wl-counter' ) ) ) ) {
				closeMini();
			}
		} );
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			closeMini();
		}
	} );

	document.addEventListener( 'click', function ( e ) {
		var counter = e.target.closest( '.shopglut-wl-counter[data-mini]' );
		if ( counter ) {
			e.preventDefault();
			if ( mini ) {
				closeMini();
			} else {
				openMini( counter );
			}
			return;
		}
		if ( mini && ( e.target.closest( '.shopglut-wl-mini-close' ) || e.target === mini ) ) {
			closeMini();
			return;
		}
		if ( mini && 'dropdown' === cfg.mini && ! e.target.closest( '.shopglut-wl-mini' ) ) {
			closeMini();
		}
		var miniRemove = e.target.closest( '.shopglut-wl-mini-remove' );
		if ( miniRemove ) {
			var mid = miniRemove.getAttribute( 'data-product' );
			var item = miniRemove.closest( '.shopglut-wl-mini-item' );
			item.style.opacity = '.4';
			post( { action: 'shopglut_wishlist_toggle', product_id: mid, mode: 'remove' } ).then( function ( r ) {
				if ( r.success ) {
					item.remove();
					setCount( r.data.count );
					setState( mid, r.data.in_any );
				}
			} );
			return;
		}

		var btn = e.target.closest( '.shopglut-wl-btn' );
		if ( btn ) {
			e.preventDefault();
			e.stopPropagation();
			var id = btn.getAttribute( 'data-product' );
			if ( btn.classList.contains( 'is-added' ) ) {
				var second = btn.getAttribute( 'data-second' );
				if ( 'goto-wishlist' === second ) {
					window.location.href = cfg.page;
					return;
				}
				if ( 'redirect-to-checkout' === second ) {
					window.location.href = cfg.checkout;
					return;
				}
				if ( 'show-already-exist' === second ) {
					notify( i18n.already, true );
					return;
				}
			} else if ( emit( 'beforeadd', { id: id, button: btn }, true ).defaultPrevented ) {
				return;
			}
			toggle( id );
			return;
		}

		var remove = e.target.closest( '.shopglut-wl-remove' );
		if ( remove ) {
			e.preventDefault();
			var page = pageOf( remove );
			var row = remove.closest( 'tr' );
			var rid = remove.getAttribute( 'data-product' );
			var d = pageData( page );
			if ( row ) {
				row.style.opacity = '.4';
			}
			post( { action: 'shopglut_wishlist_toggle', product_id: rid, mode: 'remove', list: d.list } ).then( function ( r ) {
				if ( ! r.success ) {
					if ( row ) {
						row.style.opacity = '';
					}
					return;
				}
				setCount( r.data.count );
				setState( rid, r.data.in_any );
				if ( ! cfg.undo ) {
					notify( r.data.message, false );
					dropRows( page, [ rid ] );
					return;
				}
				if ( row ) {
					row.hidden = true;
					// When Undo is gone, drop the row; the last one reloads into the empty message.
					clearTimeout( row._drop );
					row._drop = setTimeout( function () {
						if ( row.hidden ) {
							dropRows( page, [ rid ] );
						}
					}, 6200 );
				}
				notify( r.data.message, false, {
					label: i18n.undo,
					run: function () {
						if ( row ) {
							clearTimeout( row._drop );
						}
						toggle( rid, { mode: 'add', list: d.list, quiet: true } ).then( function () {
							if ( row ) {
								row.hidden = false;
								row.style.opacity = '';
							}
						} );
					}
				} );
			} );
			return;
		}

		var cart = e.target.closest( '.shopglut-wl-cart, .shopglut-wl-buy' );
		if ( cart ) {
			e.preventDefault();
			bulk( pageOf( cart ), 'cart', [ cart.getAttribute( 'data-product' ) ], cart.classList.contains( 'shopglut-wl-buy' ) ? { go: 'buy' } : {} );
			return;
		}

		var all = e.target.closest( '.shopglut-wl-all-cart' );
		if ( all ) {
			var allPage = pageOf( all );
			bulk( allPage, 'cart', allIds( allPage ) );
			return;
		}

		var empty = e.target.closest( '.shopglut-wl-empty-btn' );
		if ( empty ) {
			// eslint-disable-next-line no-alert
			if ( window.confirm( empty.getAttribute( 'data-confirm' ) ) ) {
				bulk( pageOf( empty ), 'empty', [] );
			}
			return;
		}

		var apply = e.target.closest( '.shopglut-wl-bulk-apply' );
		if ( apply ) {
			var bPage = pageOf( apply );
			var op = bPage.querySelector( '.shopglut-wl-bulk-op' ).value;
			var ids = selected( bPage );
			if ( ! op ) {
				return;
			}
			if ( ! ids.length ) {
				notify( i18n.select, false, null );
				return;
			}
			bulk( bPage, op, ids );
			return;
		}

		var copy = e.target.closest( '.shopglut-wl-copy' );
		if ( copy ) {
			var url = copy.getAttribute( 'data-url' );
			( navigator.clipboard ? navigator.clipboard.writeText( url ) : Promise.reject() ).then( function () {
				notify( i18n.copied, false, null );
			}, function () {
				// No clipboard API without HTTPS: copy through a hidden field, and show the link only if that fails too.
				var field = document.createElement( 'textarea' );
				field.value = url;
				field.style.position = 'fixed';
				field.style.opacity = '0';
				document.body.appendChild( field );
				field.select();
				var done = document.execCommand( 'copy' );
				field.remove();
				if ( done ) {
					notify( i18n.copied, false, null );
				} else {
					window.prompt( '', url ); // eslint-disable-line no-alert
				}
			} );
			return;
		}

		var qr = e.target.closest( '.shopglut-wl-qr-btn' );
		if ( qr && typeof window.qrcode === 'function' ) {
			var box = qr.closest( '.shopglut-wl-share' ).querySelector( '.shopglut-wl-qr' );
			if ( ! box.hasChildNodes() ) {
				var code = window.qrcode( 0, 'M' );
				code.addData( qr.getAttribute( 'data-url' ) );
				code.make();
				box.innerHTML = code.createSvgTag( { cellSize: 5, margin: 2, scalable: true } );
			}
			box.hidden = ! box.hidden;
			return;
		}

		if ( e.target.closest( '.shopglut-wl-print' ) ) {
			window.print();
		}
	}, true );

	document.addEventListener( 'change', function ( e ) {
		var all = e.target.closest( '.shopglut-wl-check-all' );
		if ( all ) {
			pageOf( all ).querySelectorAll( '.shopglut-wl-check' ).forEach( function ( c ) {
				c.checked = all.checked;
			} );
			return;
		}
		var qty = e.target.closest( '.shopglut-wl-qty' );
		if ( qty ) {
			var d = pageData( pageOf( qty ) );
			post( { action: 'shopglut_wishlist_qty', product_id: qty.getAttribute( 'data-product' ), qty: qty.value, list: d.list } );
		}
	} );

	window.shopglutWishlistApi = {
		toggle: toggle,
		post: post,
		notify: notify,
		setCount: setCount,
		setState: setState,
		bulk: bulk,
		openMini: openMini,
		closeMini: closeMini,
		config: cfg
	};

	/* "On the product image" on the product page: move the button onto the gallery. */
	function placeGalleryButtons() {
		document.querySelectorAll( '.shopglut-wl-gallery-slot' ).forEach( function ( slot ) {
			var scope = slot.closest( '.product' ) || slot.parentNode;
			var gallery = scope.querySelector( '.woocommerce-product-gallery' );
			var btn = slot.querySelector( '.shopglut-wl-btn' );
			if ( gallery && btn ) {
				gallery.style.position = 'relative';
				gallery.appendChild( btn );
			}
		} );
	}

	function ready() {
		placeGalleryButtons();
		initVariations();
		loadState();
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
}() );
