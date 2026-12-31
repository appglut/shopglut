/* Store locator: filters, distances and a small OpenStreetMap tile map with a pin per store. */
( function () {
	'use strict';
	var T = 256;
	function worldX( lng, z ) {
		return ( lng + 180 ) / 360 * T * Math.pow( 2, z );
	}
	function worldY( lat, z ) {
		var s = Math.sin( Math.max( -85.05, Math.min( 85.05, lat ) ) * Math.PI / 180 );
		return ( 0.5 - Math.log( ( 1 + s ) / ( 1 - s ) ) / ( 4 * Math.PI ) ) * T * Math.pow( 2, z );
	}
	function lngOf( x, z ) {
		return x / ( T * Math.pow( 2, z ) ) * 360 - 180;
	}
	function latOf( y, z ) {
		var n = Math.PI - 2 * Math.PI * y / ( T * Math.pow( 2, z ) );
		return 180 / Math.PI * Math.atan( 0.5 * ( Math.exp( n ) - Math.exp( -n ) ) );
	}
	function distance( a, b, c, d ) {
		var r = Math.PI / 180;
		var h = Math.pow( Math.sin( ( c - a ) * r / 2 ), 2 ) + Math.cos( a * r ) * Math.cos( c * r ) * Math.pow( Math.sin( ( d - b ) * r / 2 ), 2 );
		return 12742 * Math.asin( Math.sqrt( h ) );
	}

	function TileMap( el, onPick ) {
		var self = this;
		this.el = el;
		this.pins = [];
		this.lat = 0;
		this.lng = 0;
		this.z = 2;
		el.innerHTML = '<div class="sg-map-layer"></div><div class="sg-map-zoom"><button type="button">+</button><button type="button">&minus;</button></div><a class="sg-map-credit" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">&copy; OpenStreetMap</a>';
		if ( window.sgStores.tile ) {
			el.querySelector( '.sg-map-credit' ).remove();
		}
		this.layer = el.firstChild;
		var buttons = el.querySelectorAll( 'button' );
		buttons[ 0 ].setAttribute( 'aria-label', window.sgStores.zoomIn );
		buttons[ 1 ].setAttribute( 'aria-label', window.sgStores.zoomOut );
		buttons[ 0 ].addEventListener( 'click', function () { self.go( self.lat, self.lng, self.z + 1 ); } );
		buttons[ 1 ].addEventListener( 'click', function () { self.go( self.lat, self.lng, self.z - 1 ); } );
		var from = null;
		el.addEventListener( 'pointerdown', function ( e ) {
			if ( e.target.closest( 'button,a,.sg-map-pop' ) ) {
				return;
			}
			from = [ e.clientX, e.clientY, worldX( self.lng, self.z ), worldY( self.lat, self.z ) ];
			el.setPointerCapture( e.pointerId );
		} );
		el.addEventListener( 'pointermove', function ( e ) {
			if ( from ) {
				self.go( latOf( from[ 3 ] - e.clientY + from[ 1 ], self.z ), lngOf( from[ 2 ] - e.clientX + from[ 0 ], self.z ), self.z );
			}
		} );
		el.addEventListener( 'pointerup', function () { from = null; } );
		el.addEventListener( 'dblclick', function () { self.go( self.lat, self.lng, self.z + 1 ); } );
		window.addEventListener( 'resize', function () { self.draw(); } );
		this.onPick = onPick;
	}
	TileMap.prototype.go = function ( lat, lng, z ) {
		this.lat = lat;
		this.lng = lng;
		this.z = Math.max( 2, Math.min( 18, z ) );
		this.draw();
	};
	TileMap.prototype.fit = function () {
		if ( ! this.pins.length ) {
			return;
		}
		var lats = this.pins.map( function ( p ) { return p.lat; } );
		var lngs = this.pins.map( function ( p ) { return p.lng; } );
		var n = Math.max.apply( null, lats ), s = Math.min.apply( null, lats ), e = Math.max.apply( null, lngs ), w = Math.min.apply( null, lngs );
		/* A list that lies over the map takes room from it. */
		var list = this.el.closest( '.layout-overlay' ) && this.el.parentNode.querySelector( '.sg-stores-list' );
		var cover = list && 'absolute' === getComputedStyle( list ).position ? list.offsetWidth + 14 : 0;
		var z = 15;
		while ( z > 2 && ( worldX( e, z ) - worldX( w, z ) > this.el.clientWidth - cover - 60 || worldY( s, z ) - worldY( n, z ) > this.el.clientHeight - 80 ) ) {
			z--;
		}
		this.go( latOf( ( worldY( n, z ) + worldY( s, z ) ) / 2, z ), lngOf( worldX( ( e + w ) / 2, z ) + ( cover && 'rtl' === getComputedStyle( list ).direction ? cover : -cover ) / 2, z ), z );
	};
	TileMap.prototype.draw = function () {
		var width = this.el.clientWidth, height = this.el.clientHeight;
		var left = worldX( this.lng, this.z ) - width / 2, top = worldY( this.lat, this.z ) - height / 2;
		var count = Math.pow( 2, this.z ), html = [], layer = this.layer, self = this;
		var keep = {};
		for ( var x = Math.floor( left / T ); x * T < left + width; x++ ) {
			for ( var y = Math.max( 0, Math.floor( top / T ) ); y * T < top + height && y < count; y++ ) {
				html.push( [ this.z + '/' + ( ( x % count + count ) % count ) + '/' + y, Math.round( x * T - left ), Math.round( y * T - top ), x + ':' + y + ':' + this.z ] );
			}
		}
		html.forEach( function ( t ) {
			var img = layer.querySelector( 'img[data-k="' + t[ 3 ] + '"]' );
			if ( ! img ) {
				img = new Image( T, T );
				img.alt = '';
				img.draggable = false;
				img.setAttribute( 'data-k', t[ 3 ] );
				img.src = window.sgStores.tile || 'https://tile.openstreetmap.org/' + t[ 0 ] + '.png'; /* The demo has a drawn map. */
				layer.appendChild( img );
			}
			img.style.transform = 'translate(' + t[ 1 ] + 'px,' + t[ 2 ] + 'px)';
			keep[ t[ 3 ] ] = true;
		} );
		layer.querySelectorAll( 'img' ).forEach( function ( img ) {
			if ( ! keep[ img.getAttribute( 'data-k' ) ] ) {
				img.remove();
			}
		} );
		this.el.querySelectorAll( '.sg-map-cluster' ).forEach( function ( n ) { n.remove(); } );
		var groups = [];
		this.pins.forEach( function ( p ) {
			if ( ! p.node ) {
				p.node = document.createElement( 'button' );
				p.node.type = 'button';
				p.node.className = 'sg-map-pin';
				p.node.title = p.name;
				p.node.setAttribute( 'aria-label', p.name );
				if ( p.color ) {
					p.node.style.background = p.color;
				}
				p.node.addEventListener( 'click', function () { self.onPick( p ); self.popup( p ); } );
			}
			if ( ! p.node.parentNode ) {
				self.el.appendChild( p.node );
			}
			var at = [ worldX( p.lng, self.z ) - left, worldY( p.lat, self.z ) - top ];
			p.node.style.left = at[ 0 ] + 'px';
			p.node.style.top = at[ 1 ] + 'px';
			/* Markers closer than 36 pixels are shown as one number. */
			var group = self.z < 17 && groups.filter( function ( g ) { return Math.abs( g.x - at[ 0 ] ) < 36 && Math.abs( g.y - at[ 1 ] ) < 36; } )[ 0 ];
			if ( group ) {
				group.pins.push( p );
			} else {
				groups.push( { x: at[ 0 ], y: at[ 1 ], pins: [ p ] } );
			}
		} );
		groups.forEach( function ( g ) {
			g.pins.forEach( function ( p ) { p.node.hidden = g.pins.length > 1; } );
			if ( g.pins.length < 2 ) {
				return;
			}
			var node = document.createElement( 'button' );
			node.type = 'button';
			node.className = 'sg-map-cluster';
			node.textContent = g.pins.length;
			node.setAttribute( 'aria-label', window.sgStores.count.replace( '%d', g.pins.length ) );
			node.style.left = g.x + 'px';
			node.style.top = g.y + 'px';
			node.addEventListener( 'click', function () {
				self.go( g.pins[ 0 ].lat, g.pins[ 0 ].lng, self.z + 2 );
			} );
			self.el.appendChild( node );
		} );
		if ( this.pop ) {
			this.pop.node.style.left = ( worldX( this.pop.pin.lng, this.z ) - left ) + 'px';
			this.pop.node.style.top = ( worldY( this.pop.pin.lat, this.z ) - top ) + 'px';
		}
	};
	TileMap.prototype.closePopup = function () {
		if ( this.pop ) {
			this.pop.node.remove();
			this.pop = null;
		}
	};
	TileMap.prototype.popup = function ( p ) {
		this.closePopup();
		var self = this;
		var node = document.createElement( 'div' );
		node.className = 'sg-map-pop';
		var title = document.createElement( 'strong' );
		title.textContent = p.name;
		node.appendChild( title );
		[ '.sg-store-address', '.sg-store-directions' ].forEach( function ( selector ) {
			var part = p.li.querySelector( selector );
			if ( part ) {
				node.appendChild( part.cloneNode( true ) );
			}
		} );
		var close = document.createElement( 'button' );
		close.type = 'button';
		close.textContent = '\u00d7';
		close.setAttribute( 'aria-label', window.sgStores.close );
		close.addEventListener( 'click', function () { self.closePopup(); } );
		node.appendChild( close );
		this.el.appendChild( node );
		this.pop = { pin: p, node: node };
		this.draw();
	};

	/* "Open now" is worked out here too, in the store's time zone, so cached pages stay right. */
	function openNow() {
		var now = new Date( Date.now() + window.sgStores.offset * 60000 );
		var day = ( now.getUTCDay() + 6 ) % 7, minute = now.getUTCHours() * 60 + now.getUTCMinutes();
		var days = [ 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ];
		document.querySelectorAll( '.sg-store-open' ).forEach( function ( el ) {
			var week = JSON.parse( el.getAttribute( 'data-hours' ) );
			var off = JSON.parse( el.getAttribute( 'data-holidays' ) || '[]' );
			var today = now.toISOString().slice( 0, 10 );
			var before = new Date( now.getTime() - 86400000 ).toISOString().slice( 0, 10 );
			var open = ( off.indexOf( today ) > -1 ? [] : week[ days[ day ] ] || [] ).some( function ( p ) {
				return p[ 1 ] > p[ 0 ] ? minute >= p[ 0 ] && minute < p[ 1 ] : minute >= p[ 0 ];
			} ) || ( off.indexOf( before ) > -1 ? [] : week[ days[ ( day + 6 ) % 7 ] ] || [] ).some( function ( p ) {
				return p[ 1 ] <= p[ 0 ] && minute < p[ 1 ];
			} );
			el.textContent = open ? window.sgStores.open : window.sgStores.closed;
			el.classList.toggle( 'is-open', open );
		} );
	}

	openNow();
	setInterval( openNow, 60000 );

	document.querySelectorAll( '.sg-stores' ).forEach( function ( box ) {
		var list = box.querySelector( '.sg-stores-list' );
		var items = Array.prototype.slice.call( list.children );
		var query = box.querySelector( '.sg-stores-q' );
		var category = box.querySelector( '.sg-stores-cat' );
		var near = box.querySelector( '.sg-stores-near' );
		var mapEl = box.querySelector( '.sg-stores-map' );
		var radius = box.querySelector( '.sg-stores-radius' );
		var find = box.querySelector( '.sg-stores-find' );
		var message = box.querySelector( '.sg-stores-msg' );
		var miles = 'mi' === box.getAttribute( 'data-unit' );
		var map = null;
		var pins = items.filter( function ( li ) { return li.hasAttribute( 'data-lat' ); } ).map( function ( li ) {
			return { li: li, name: li.getAttribute( 'data-name' ), lat: parseFloat( li.getAttribute( 'data-lat' ) ), lng: parseFloat( li.getAttribute( 'data-lng' ) ), color: li.getAttribute( 'data-color' ) };
		} );
		function pick( li, pan ) {
			items.forEach( function ( x ) { x.classList.toggle( 'on', x === li ); } );
			pins.forEach( function ( p ) {
				if ( p.node ) {
					p.node.classList.toggle( 'on', p.li === li );
				}
				if ( p.li === li && pan && map ) {
					map.go( p.lat, p.lng, Math.max( map.z, 15 ) );
				}
			} );
		}
		function filter() {
			var q = query.value.trim().toLowerCase();
			var c = category ? category.value : '';
			var r = radius ? parseFloat( radius.value ) : 0;
			var shown = 0;
			items.forEach( function ( li ) {
				var pin = pins.filter( function ( p ) { return p.li === li; } )[ 0 ];
				var near = ! r || ( pin && undefined !== pin.km && ( miles ? pin.km / 1.609344 : pin.km ) <= r );
				var ok = near && ( ! q || li.textContent.toLowerCase().indexOf( q ) > -1 ) && ( ! c || li.getAttribute( 'data-cat' ).split( ' ' ).indexOf( c ) > -1 );
				li.hidden = ! ok;
				shown += ok ? 1 : 0;
			} );
			box.querySelector( '.sg-stores-none' ).hidden = shown > 0;
			message.textContent = q || c || r ? ( 1 === shown ? window.sgStores.one : window.sgStores.count.replace( '%d', shown ) ) : '';
			if ( map ) {
				map.closePopup();
				map.pins.forEach( function ( p ) {
					if ( p.node ) {
						p.node.remove();
					}
				} );
				map.pins = pins.filter( function ( p ) { return ! p.li.hidden; } );
				map.fit();
			}
		}
		if ( mapEl ) {
			map = new TileMap( mapEl, function ( p ) {
				pick( p.li, false );
				p.li.scrollIntoView( { block: 'nearest' } );
			} );
			map.pins = pins.slice();
			map.fit();
		}
		query.addEventListener( 'input', filter );
		if ( category ) {
			category.addEventListener( 'change', filter );
		}
		items.forEach( function ( li ) {
			li.addEventListener( 'click', function ( e ) {
				if ( ! e.target.closest( 'a,summary' ) ) {
					pick( li, true );
				}
			} );
			li.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key && e.target === li ) {
					pick( li, true );
				}
			} );
		} );
		/* Distances from a place, nearest first. */
		function from( lat, lng ) {
			pins.forEach( function ( p ) {
				p.km = distance( lat, lng, p.lat, p.lng );
				p.li.querySelector( '.sg-store-distance' ).textContent = ( miles ? p.km / 1.609344 : p.km ).toFixed( 1 ) + ( miles ? ' mi' : ' km' );
			} );
			pins.slice().sort( function ( a, b ) { return b.km - a.km; } ).forEach( function ( p ) { list.prepend( p.li ); } );
			if ( radius ) {
				radius.hidden = false;
			}
			filter();
		}
		if ( radius ) {
			radius.addEventListener( 'change', filter );
		}
		query.addEventListener( 'change', function () {
			document.dispatchEvent( new CustomEvent( 'sg-stores-search', { detail: query.value } ) );
		} );
		if ( find ) {
			var search = function () {
				var place = query.value.trim();
				if ( ! place ) {
					query.focus();
					return;
				}
				document.dispatchEvent( new CustomEvent( 'sg-stores-search', { detail: place } ) );
				fetch( 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent( place ) )
					.then( function ( r ) { return r.json(); } )
					.then( function ( found ) {
						if ( ! found[ 0 ] ) {
							message.textContent = window.sgStores.notFound;
							return;
						}
						query.value = '';
						from( parseFloat( found[ 0 ].lat ), parseFloat( found[ 0 ].lon ) );
					} )
					.catch( function () { message.textContent = window.sgStores.notFound; } );
			};
			find.addEventListener( 'click', search );
			query.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key ) {
					search();
				}
			} );
		}
		if ( near ) {
			near.addEventListener( 'click', function () {
				if ( ! navigator.geolocation ) {
					message.textContent = window.sgStores.denied;
					return;
				}
				/* The position stays in the browser. */
				navigator.geolocation.getCurrentPosition( function ( pos ) {
					from( pos.coords.latitude, pos.coords.longitude );
				}, function () {
					message.textContent = window.sgStores.denied;
				} );
			} );
		}
	} );
}() );
