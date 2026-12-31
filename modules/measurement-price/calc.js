/* Live price of a measured product. The server works the price out again when it is added to the cart. */
( function () {
	'use strict';
	/* The same small formula language as the server: no eval. */
	function formula( text, vars ) {
		var t = String( text ).toLowerCase().match( /\d+(?:\.\d+)?|[a-z_]+|<=|>=|==|!=|[-+*\/(),<>]|\S/g ) || [], i = 0;
		function fail() { throw new Error( 'formula' ); }
		function value() {
			var x = t[ i++ ];
			if ( /^\d/.test( x ) ) { return parseFloat( x ); }
			if ( '-' === x ) { return -value(); }
			if ( Object.prototype.hasOwnProperty.call( vars, x ) ) { return vars[ x ]; }
			var call = [ 'round', 'ceil', 'floor', 'abs', 'min', 'max', 'if' ].indexOf( x ) > -1;
			if ( call ? '(' !== t[ i++ ] : '(' !== x ) { fail(); }
			var args = [ compare() ];
			while ( call && ',' === t[ i ] ) { i++; args.push( compare() ); }
			if ( ')' !== t[ i++ ] ) { fail(); }
			if ( 'if' === x ) { return 3 === args.length ? ( args[ 0 ] ? args[ 1 ] : args[ 2 ] ) : fail(); }
			return call ? Math[ x ].apply( null, args ) : args[ 0 ];
		}
		function product() {
			var v = value();
			while ( '*' === t[ i ] || '/' === t[ i ] ) {
				var op = t[ i++ ], r = value();
				v = '*' === op ? v * r : ( r ? v / r : 0 );
			}
			return v;
		}
		function sum() {
			var v = product();
			while ( '+' === t[ i ] || '-' === t[ i ] ) {
				v = '+' === t[ i++ ] ? v + product() : v - product();
			}
			return v;
		}
		function compare() {
			var v = sum();
			if ( [ '<', '>', '<=', '>=', '==', '!=' ].indexOf( t[ i ] ) > -1 ) {
				var op = t[ i++ ], d = v - sum(), eq = Math.abs( d ) < 0.0000001;
				v = { '<': d < 0 && ! eq, '>': d > 0 && ! eq, '<=': d < 0 || eq, '>=': d > 0 || eq, '==': eq, '!=': ! eq }[ op ] ? 1 : 0;
			}
			return v;
		}
		try {
			var out = compare();
			return i === t.length && isFinite( out ) ? out : null;
		} catch ( e ) {
			return null;
		}
	}

	document.querySelectorAll( '.sg-measure' ).forEach( function ( box ) {
		var c = JSON.parse( box.getAttribute( 'data-calc' ) );
		var out = box.querySelector( '.sg-measure-total strong' );
		var key = 'sgMeasure' + c.mode;
		function field( name ) { return box.querySelector( '[name=sg_m_' + name + ']' ); }
		var pop = box.closest( '.sg-measure-pop' );
		function value( name ) {
			var inches = c.ftin && field( name + '_in' ) ? ( parseFloat( field( name + '_in' ).value ) || 0 ) / 12 : 0;
			return ( field( name ) ? parseFloat( field( name ).value ) || 0 : 0 ) + inches;
		}
		var note = box.querySelector( '.sg-measure-note' ), list = box.querySelector( '.sg-measure-lines' );
		var packInput = box.querySelector( '.sg-m-packs' );
		function money( amount ) {
			var n = amount.toFixed( c.dec );
			return 0 === c.pos.indexOf( 'left' ) ? c.symbol + ( 'left_space' === c.pos ? ' ' : '' ) + n : n + ( 'right_space' === c.pos ? ' ' : '' ) + c.symbol;
		}
		function update() {
			var w = value( 'width' ), l = value( 'length' ), h = value( 'height' );
			var raw = { area: w * l, length: l, volume: w * l * h, perimeter: w > 0 && l > 0 ? 2 * ( w + l ) : 0, walls: w > 0 && l > 0 ? 2 * ( w + l ) * h : 0 }[ c.mode ];
			raw = undefined === raw ? value( 'amount' ) : raw;
			if ( ! ( raw > 0 ) ) {
				out.textContent = '—';
				note.textContent = '';
				list.textContent = '';
				return;
			}
			var waste = c.wasteAsk && ! ( field( 'waste' ) && field( 'waste' ).checked ) ? 0 : c.waste;
			var amount = Math.max( raw * c.factor * ( 1 + waste / 100 ), c.min ), packs = 0;
			if ( c.pack > 0 ) {
				packs = Math.ceil( amount / c.pack - 0.000001 );
				amount = packs * c.pack;
			}
			if ( packInput && document.activeElement !== packInput ) {
				packInput.value = packs || '';
			}
			var warn = raw * c.factor * ( 1 + waste / 100 ) < c.min ? c.minNote : '';
			note.textContent = c.stock && amount > c.stock ? c.lowNote : warn;
			var price = ( c.perPack && packs ? packs : amount ) * c.rate;
			if ( c.matrix.length ) {
				var fit = c.matrix.filter( function ( row ) { return w <= row[ 0 ] && l <= row[ 1 ]; } ).map( function ( row ) { return row[ 2 ]; } );
				if ( ! fit.length ) {
					out.textContent = '—';
					return;
				}
				price = Math.min.apply( null, fit );
			} else if ( c.formula ) {
				var vars = { width: w, length: l, height: h, amount: amount, packs: packs, price: c.rate };
				box.querySelectorAll( '[data-var]' ).forEach( function ( input ) {
					vars[ input.getAttribute( 'data-var' ) ] = parseFloat( input.value ) || 0;
				} );
				var f = formula( c.formula, vars );
				price = null === f ? price : Math.max( 0, f );
			}
			var off = 0, from = 0, sum = 0;
			c.tiers.forEach( function ( tier ) {
				if ( c.graduated ? amount > tier[ 0 ] : amount >= tier[ 0 ] ) {
					sum += ( tier[ 0 ] - from ) * ( 100 - off ) / 100;
					from = tier[ 0 ];
					off = tier[ 1 ];
				}
			} );
			if ( c.graduated ) {
				off = 100 - 100 * ( sum + ( amount - from ) * ( 100 - off ) / 100 ) / amount;
			}
			price = Math.max( price * ( 100 - off ) / 100, c.minPrice );
			var material = price;
			var extras = 0;
			c.extras.forEach( function ( extra, i ) {
				var input = box.querySelector( '[name="sg_m_extra[' + i + ']"]' );
				if ( input && 'radio' === input.type ) { input = box.querySelector( '[name="sg_m_extra[' + i + ']"]:checked' ); }
				var pick = input && ( 'checkbox' !== input.type || input.checked ) ? extra.choices[ input.value ] : null;
				extras += pick ? pick[ 1 ] : 0;
			} );
			price += extras + ( c.fee || 0 );
			list.textContent = '';
			var round = function ( n ) { return Math.round( n * 1000 ) / 1000 + ' ' + c.unit; };
			if ( waste ) {
				var wasted = document.createElement( 'li' );
				wasted.textContent = c.wasteLine.replace( '%1$s', round( raw * c.factor ) ).replace( '%2$s%%', waste + '%' ).replace( '%3$s', round( raw * c.factor * ( 1 + waste / 100 ) ) );
				list.appendChild( wasted );
			}
			if ( c.lines ) {
				[ [ c.lines.base, material ], [ c.lines.extras, extras ], [ c.lines.fee, c.fee || 0 ] ].forEach( function ( row ) {
					if ( row[ 1 ] ) {
						var li = document.createElement( 'li' );
						li.textContent = row[ 0 ] + ': ' + money( row[ 1 ] );
						list.appendChild( li );
					}
				} );
			}
			var summary = Math.round( amount * 1000 ) / 1000 + ' ' + c.unit + ( packs ? ', ' + c.packs.replace( '%d', packs ) : '' );
			if ( c.regular > c.rate && ! c.formula && ! c.matrix.length ) {
				summary += ', ' + c.save.replace( '%s', money( ( c.regular - c.rate ) * amount * ( 100 - off ) / 100 ) );
			}
			var small = document.createElement( 'small' );
			small.textContent = ' (' + summary + ')';
			out.textContent = money( price );
			out.appendChild( small );
			if ( pop ) { pop.querySelector( '.sg-measure-chosen' ).textContent = out.textContent; }
			/* The ready size that is typed now. */
			box.querySelectorAll( '.sg-m-pick' ).forEach( function ( button ) {
				var same = button.dataset.size.split( 'x' ).every( function ( n, i ) { return sizes()[ i ] && parseFloat( sizes()[ i ].value ) === parseFloat( n ); } );
				button.setAttribute( 'aria-pressed', same ? 'true' : 'false' );
			} );
			box.querySelectorAll( '.sg-m-slide' ).forEach( function ( slide ) {
				var typed = field( slide.dataset.for.slice( 5 ) );
				if ( typed && typed.value && document.activeElement !== slide ) { slide.value = typed.value; }
			} );
		}
		function sizes() { return box.querySelectorAll( '.sgm-dim input[type=number]' ); }
		function fill( size ) {
			var parts = size.split( 'x' );
			sizes().forEach( function ( input, i ) {
				if ( undefined !== parts[ i ] && ! input.readOnly ) { input.value = parts[ i ]; }
			} );
			remember();
			update();
		}
		function remember() {
			try {
				window.sessionStorage.setItem( key, JSON.stringify( [ value( 'width' ), value( 'length' ), value( 'height' ), value( 'amount' ) ] ) );
			} catch ( e ) {}
		}
		try {
			( c.prefill ? [] : ( ! c.demo && JSON.parse( window.sessionStorage.getItem( key ) ) ) || c.demo || [] ).forEach( function ( v, i ) {
				var input = field( [ 'width', 'length', 'height', 'amount' ][ i ] );
				if ( input && v ) { input.value = v; }
			} );
		} catch ( e ) {}
		/* Packs and room size both fill in the area; the area is what is sent. */
		function setPacks( n ) {
			var area = field( 'amount' );
			var waste = c.wasteAsk && ! ( field( 'waste' ) && field( 'waste' ).checked ) ? 0 : c.waste;
			if ( area && n > 0 ) {
				area.value = Math.floor( n * c.pack / c.factor / ( 1 + waste / 100 ) * 10000 ) / 10000;
				packInput.value = n;
			}
		}
		box.addEventListener( 'click', function ( event ) {
			var pick = event.target.closest( '.sg-m-pick' );
			if ( pick ) { fill( pick.dataset.size ); return; }
			var plus = event.target.classList.contains( 'sg-m-plus' );
			if ( plus || event.target.classList.contains( 'sg-m-minus' ) ) {
				setPacks( Math.max( 1, ( parseInt( packInput.value, 10 ) || 0 ) + ( plus ? 1 : -1 ) ) );
				remember();
				update();
			}
		} );
		if ( c.prefill ) {
			[ 'width', 'length', 'height', 'amount' ].forEach( function ( name ) {
				var input = field( name ), n = c.prefill[ name ];
				if ( ! input || ! n ) {
					return;
				}
				if ( c.ftin && field( name + '_in' ) ) {
					input.value = Math.floor( n );
					field( name + '_in' ).value = Math.round( ( n - Math.floor( n ) ) * 12000 ) / 1000;
				} else {
					input.value = n;
				}
			} );
			Object.keys( c.prefill.picks || {} ).forEach( function ( i ) {
				var pick = c.prefill.picks[ i ];
				var radio = box.querySelector( '[name="sg_m_extra[' + i + ']"][type=radio][value="' + pick + '"]' );
				var other = box.querySelector( '[name="sg_m_extra[' + i + ']"]' );
				if ( radio ) {
					radio.checked = true;
				} else if ( other && 'checkbox' === other.type ) {
					other.checked = true;
				} else if ( other ) {
					other.value = pick;
				}
			} );
			Object.keys( c.prefill.fields || {} ).forEach( function ( name ) {
				var input = box.querySelector( '[name="sg_m_field[' + name + ']"]' );
				if ( input ) { input.value = c.prefill.fields[ name ]; }
			} );
			var form = box.closest( 'form.cart' ), quantity = form && form.querySelector( 'input[name=quantity]' );
			if ( quantity && c.prefill.quantity ) { quantity.value = c.prefill.quantity; }
		}
		box.addEventListener( 'input', function ( event ) {
			if ( event.target.classList.contains( 'sg-m-slide' ) ) {
				field( event.target.dataset.for.slice( 5 ) ).value = event.target.value;
			}
			if ( event.target === packInput ) {
				setPacks( parseInt( packInput.value, 10 ) );
			}
			var rw = box.querySelector( '.sg-m-rw' ), rl = box.querySelector( '.sg-m-rl' );
			if ( ( event.target === rw || event.target === rl ) && rw && rl.value > 0 && rw.value > 0 ) {
				field( 'amount' ).value = Math.round( rw.value * rl.value * 10000 ) / 10000;
			}
			remember();
			update();
		} );
		box.addEventListener( 'change', function ( event ) {
			if ( event.target.classList.contains( 'sg-m-size' ) && event.target.value ) {
				fill( event.target.value );
			}
			update();
		} );
		if ( window.jQuery ) {
			var rate = c.rate, pack = c.pack;
			window.jQuery( box ).closest( 'form.variations_form' ).on( 'found_variation', function ( event, variation ) {
				c.rate = parseFloat( variation.display_price ) || rate;
				c.pack = variation.sg_pack || pack;
				update();
			} );
		}
		update();
		if ( pop ) {
			var dialog = pop.querySelector( 'dialog' );
			var open = function () { if ( ! dialog.open ) { dialog.showModal(); } };
			pop.querySelector( '.sg-measure-open' ).addEventListener( 'click', open );
			pop.querySelectorAll( '.sg-measure-close, .sg-measure-done' ).forEach( function ( button ) {
				button.addEventListener( 'click', function () { dialog.close(); } );
			} );
			/* A size left out is shown in the popup, not silently refused. */
			dialog.addEventListener( 'invalid', open, true );
		}
	} );
}() );
