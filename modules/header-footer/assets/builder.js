/* Editor of headers and footers. */
jQuery( function ( $ ) {
	'use strict';
	var B = window.sghfBuilder, T = B.i18n, root = document.getElementById( 'sghf-builder' ), store = document.getElementById( 'sghf-data' );
	if ( ! B || ! root ) { return; }
	var S = B.part, pick = null, tab = 'layout', phone = false, undo = null, timer, frame, uid = 0;

	/* ---- Small helpers ---- */
	function h( tag, attrs ) {
		var el = document.createElement( tag ), i, k;
		for ( k in attrs || {} ) {
			if ( 0 === k.indexOf( 'on' ) ) { el.addEventListener( k.slice( 2 ), attrs[ k ] ); } else if ( true === attrs[ k ] ) { el.setAttribute( k, '' ); } else if ( false !== attrs[ k ] && null !== attrs[ k ] && undefined !== attrs[ k ] ) { el.setAttribute( k, attrs[ k ] ); }
		}
		for ( i = 2; i < arguments.length; i++ ) {
			[].concat( arguments[ i ] ).forEach( function ( c ) { if ( null !== c && undefined !== c && false !== c ) { el.append( c ); } } );
		}
		return el;
	}
	function copy( x ) { return JSON.parse( JSON.stringify( x ) ); }
	function icon( name ) { return h( 'span', { 'class': 'dashicons dashicons-' + name, 'aria-hidden': 'true' } ); }
	function button( name, label, fn, off ) { return h( 'button', { type: 'button', 'class': 'sghfb-ib', title: label, 'aria-label': label, disabled: !! off, onclick: fn }, icon( name ) ); }
	function defaults( keys ) { var o = {}; Object.keys( keys ).forEach( function ( k ) { o[ k ] = keys[ k ]['default']; } ); return o; }
	function newRow( n ) { var r = defaults( B.row ); r.cols = []; while ( n-- ) { r.cols.push( [] ); } return r; }

	/* ---- One setting ---- */
	function field( one, value, set ) {
		var id = 'sghfb-' + ( ++uid ), input, extra = [], wrap;
		function change( v ) { set( v ); touch(); }
		if ( 'switch' === one.kind ) {
			input = h( 'input', { type: 'checkbox', id: id, onchange: function () { change( input.checked ? 1 : 0 ); } } );
			input.checked = !! +value;
			return h( 'div', { 'class': 'sghfb-f is-check' }, h( 'label', { 'for': id }, input, ' ' + one.label ), one.desc ? h( 'p', { 'class': 'description' }, one.desc ) : null );
		}
		if ( 'choice' === one.kind ) {
			input = h( 'select', { id: id, onchange: function () { change( input.value ); } } );
			Object.keys( one.options ).forEach( function ( k ) { input.append( h( 'option', { value: k }, one.options[ k ] ) ); } );
			input.value = String( value );
			if ( -1 === input.selectedIndex ) { input.selectedIndex = 0; }
		} else if ( 'html' === one.kind || 'lines' === one.kind || 'code' === one.kind ) {
			input = h( 'textarea', { id: id, rows: 'code' === one.kind ? 2 : 4, oninput: function () { change( input.value ); } } );
			input.value = value;
		} else if ( 'color' === one.kind ) {
			input = h( 'input', { type: 'text', id: id, placeholder: T.auto, maxlength: 9, oninput: function () { change( input.value ); swatch.value = /^#[0-9a-f]{6}$/i.test( input.value ) ? input.value : '#ffffff'; } } );
			input.value = value;
			var swatch = h( 'input', { type: 'color', 'aria-label': one.label, oninput: function () { input.value = swatch.value; change( swatch.value ); } } );
			swatch.value = /^#[0-9a-f]{6}$/i.test( value ) ? value : '#ffffff';
			extra = [ swatch, h( 'button', { type: 'button', 'class': 'button-link', onclick: function () { input.value = ''; swatch.value = '#ffffff'; change( '' ); } }, T.clear ) ];
		} else {
			input = h( 'input', { type: 'number' === one.kind ? 'number' : ( 'date' === one.kind ? 'datetime-local' : 'text' ), min: 'number' === one.kind ? 0 : null, step: 'number' === one.kind ? 'any' : null, id: id, oninput: function () { change( input.value ); } } );
			input.value = value;
			if ( one.media ) {
				extra = [ h( 'button', { type: 'button', 'class': 'button', onclick: function () {
					var f = window.wp.media( { title: one.label, library: { type: 'image' }, multiple: false } );
					f.on( 'select', function () { input.value = f.state().get( 'selection' ).first().toJSON().url; change( input.value ); } );
					f.open();
				} }, T.choose ) ];
			}
		}
		wrap = h( 'div', { 'class': 'sghfb-f' }, h( 'label', { 'for': id }, one.label ), h( 'div', { 'class': 'sghfb-in' + ( extra.length ? ' has-extra' : '' ) }, input, extra ), one.desc ? h( 'p', { 'class': 'description' }, one.desc ) : null );
		return wrap;
	}
	function fields( keys, values, type ) {
		return Object.keys( keys ).filter( function ( k ) { return ! keys[ k ].only || -1 !== keys[ k ].only.split( ' ' ).indexOf( type ); } ).map( function ( k ) {
			return field( keys[ k ], undefined === values[ k ] ? keys[ k ]['default'] : values[ k ], function ( v ) { values[ k ] = v; } );
		} );
	}

	/* ---- Start screen ---- */
	function wire( data ) {
		return h( 'span', { 'class': 'sghfb-wire', 'aria-hidden': 'true', style: data && data.look.bg ? 'background:' + data.look.bg + ';color:' + data.look.color : null }, ( data ? data.rows : [] ).filter( function ( r ) { return 'desktop' !== r.hide; } ).map( function ( r ) {
			return h( 'span', { 'class': 'sghfb-wr' + ( r.pad > 28 ? ' is-tall' : '' ), style: r.bg ? 'background:' + r.bg + ';color:' + r.color : null }, r.cols.map( function ( c ) {
				return h( 'span', null, c.map( function ( e ) { return h( 'i', { 'class': 'w-' + e.type + ( 'icon' === e.set.look ? ' is-icon' : '' ) } ); } ) );
			} ) );
		} ) );
	}
	function start() {
		var type = 'header', list = h( 'div', { 'class': 'sghfb-designs' } );
		function draw() {
			list.replaceChildren();
			Object.keys( B.starters ).forEach( function ( k ) {
				var one = B.starters[ k ];
				if ( one.type !== type ) { return; }
				list.append( h( 'button', { type: 'button', disabled: ! one.data, onclick: function () { begin( copy( one.data ), one.name ); } }, wire( one.data ), h( 'strong', null, one.name ), one.data ? null : h( 'small', null, T.inPro ) ) );
			} );
			list.append( h( 'button', { type: 'button', onclick: function () { var d = copy( B.blank ); d.type = type; d.rows = [ newRow( 'bar' === type ? 1 : 3 ) ]; begin( d, '' ); } }, h( 'span', { 'class': 'sghfb-wire is-empty', 'aria-hidden': 'true' }, icon( 'plus-alt2' ) ), h( 'strong', null, T.empty ) ) );
		}
		var kinds = h( 'div', { 'class': 'sghfb-kinds', role: 'radiogroup', 'aria-label': T.start }, Object.keys( B.types ).map( function ( k ) {
			var r = h( 'input', { type: 'radio', name: 'sghfb-type', value: k, onchange: function () { type = k; draw(); } } );
			r.checked = k === type;
			return h( 'label', null, r, h( 'span', null, B.types[ k ] ) );
		} ) );
		draw();
		root.replaceChildren( h( 'div', { 'class': 'sghfb-start' }, h( 'h2', null, T.start ), kinds, h( 'h2', null, T.design ), list ) );
	}
	function begin( data, name ) {
		S = data;
		var title = document.getElementById( 'title' );
		if ( title && ! title.value && name ) {
			title.value = B.types[ S.type ] + ': ' + name;
			$( '#title-prompt-text' ).addClass( 'screen-reader-text' );
		}
		phone = 'bar' === S.type;
		editor();
		touch();
	}

	/* ---- Editor ---- */
	var stage, side, board, tabs, bar, size, status;
	function editor() {
		stage = h( 'div', { 'class': 'sghfb-stage' } );
		frame = h( 'iframe', { title: T.preview, tabindex: '-1' } );
		stage.append( frame );
		status = h( 'span', { 'class': 'sghfb-status', role: 'status' } );
		size = h( 'span', { 'class': 'sghfb-size' }, [ [ 'desktop', T.computer, false ], [ 'smartphone', T.phone, true ] ].map( function ( s ) {
			return h( 'button', { type: 'button', 'data-phone': s[ 2 ] ? 1 : 0, onclick: function () { phone = s[ 2 ]; fit(); } }, icon( s[ 0 ] ), s[ 1 ] );
		} ) );
		tabs = h( 'div', { 'class': 'sghfb-tabs', role: 'tablist' }, [ [ 'layout', T.layout ], [ 'look', T.look ], [ 'where', T.where ] ].map( function ( t ) {
			return h( 'button', { type: 'button', role: 'tab', 'data-tab': t[ 0 ], onclick: function () { tab = t[ 0 ]; draw(); } }, t[ 1 ] );
		} ) );
		bar = h( 'div', { 'class': 'sghfb-top' }, tabs, status, size );
		board = h( 'div', { 'class': 'sghfb-board' } );
		side = h( 'div', { 'class': 'sghfb-side' } );
		root.replaceChildren( bar, stage, h( 'div', { 'class': 'sghfb-main' }, board, side ) );
		frame.addEventListener( 'load', loaded );
		draw();
		fit();
		if ( B.part ) { reload(); }
	}
	function draw() {
		$( tabs ).children().each( function () { this.setAttribute( 'aria-selected', this.dataset.tab === tab ? 'true' : 'false' ); } );
		root.querySelector( '.sghfb-main' ).className = 'sghfb-main is-' + tab;
		if ( 'layout' === tab ) { layout(); panel(); } else if ( 'look' === tab ) {
			board.replaceChildren( h( 'div', { 'class': 'sghfb-grid' }, fields( B.look, S.look, S.type ) ) );
			side.replaceChildren();
		} else { where(); }
	}
	function chosen( r, c, i ) { return pick && pick[ 0 ] === r && pick[ 1 ] === c && pick[ 2 ] === i; }
	function describe( item ) {
		var s = item.set, t = s.title || s.text || s.lines || s.phone || s.what || '';
		t = String( t ).replace( /<[^>]*>/g, '' ).split( '\n' )[ 0 ];
		return t.length > 26 ? t.slice( 0, 25 ) + '…' : t;
	}
	function layout() {
		board.replaceChildren();
		if ( ! S.rows.length ) { board.append( h( 'p', { 'class': 'sghfb-none' }, T.nothing ) ); }
		var rows = h( 'div', { 'class': 'sghfb-rows' } );
		S.rows.forEach( function ( row, r ) {
			var n = h( 'select', { 'aria-label': T.columns, onchange: function () { resize( row, +n.value ); touch(); draw(); } }, [ 1, 2, 3, 4, 5, 6 ].map( function ( x ) { return h( 'option', { value: x }, x + ' ' + ( 1 === x ? T.column : T.columns ).toLowerCase() ); } ) );
			n.value = row.cols.length;
			rows.append( h( 'section', { 'class': 'sghfb-row' + ( chosen( r ) ? ' is-on' : '' ), 'data-r': r, 'aria-label': T.row + ' ' + ( r + 1 ) },
				h( 'header', null,
					h( 'span', { 'class': 'sghfb-drag dashicons dashicons-move', 'aria-hidden': 'true' } ),
					h( 'button', { type: 'button', 'class': 'sghfb-name', onclick: function () { pick = [ r ]; draw(); } }, T.row + ' ' + ( r + 1 ) ),
					row.hide ? h( 'small', null, 'phone' === row.hide ? T.onlyPc : ( 'desktop' === row.hide ? T.onlyPhone : B.row.hide.options[ row.hide ] ) ) : null,
					'bar' === S.type ? null : n,
					button( 'arrow-up-alt2', T.up, function () { swap( S.rows, r, r - 1 ); pick = null; touch(); draw(); }, ! r ),
					button( 'arrow-down-alt2', T.down, function () { swap( S.rows, r, r + 1 ); pick = null; touch(); draw(); }, r === S.rows.length - 1 ),
					button( 'admin-page', T.copy, function () { S.rows.splice( r + 1, 0, copy( row ) ); pick = [ r + 1 ]; touch(); draw(); } ),
					button( 'trash', T.remove, function () { drop( S.rows, r ); } ),
					button( 'admin-generic', T.settings, function () { pick = [ r ]; draw(); } )
				),
				h( 'div', { 'class': 'sghfb-cols', style: 'grid-template-columns:repeat(' + row.cols.length + ',minmax(0,1fr))' }, row.cols.map( function ( col, c ) {
					return h( 'div', { 'class': 'sghfb-col', 'data-c': c }, col.map( function ( item, i ) {
						var e = B.elements[ item.type ], what = describe( item );
						return h( 'button', { type: 'button', 'class': 'sghfb-el' + ( chosen( r, c, i ) ? ' is-on' : '' ), 'data-i': i, 'aria-pressed': chosen( r, c, i ) ? 'true' : 'false', onclick: function () { pick = [ r, c, i ]; draw(); } }, icon( e.icon ), h( 'span', null, e.label, what ? h( 'small', null, what ) : null ), item.hide ? h( 'em', null, 'phone' === item.hide ? T.onlyPc : T.onlyPhone ) : null );
					} ), h( 'button', { type: 'button', 'class': 'sghfb-add', onclick: function () { library( r, c ); } }, icon( 'plus-alt2' ), T.add ) );
				} ) )
			) );
		} );
		board.append( rows, h( 'p', { 'class': 'sghfb-foot' }, h( 'button', { type: 'button', 'class': 'button', onclick: function () { S.rows.push( newRow( 'bar' === S.type ? 1 : 3 ) ); pick = [ S.rows.length - 1 ]; touch(); draw(); } }, T.addRow ), h( 'a', { href: B.menus, target: '_blank' }, T.menus ) ) );
		if ( undo ) {
			board.append( h( 'p', { 'class': 'sghfb-undo', role: 'status' }, T.gone + ' ', h( 'button', { type: 'button', 'class': 'button-link', onclick: function () { S = undo; undo = null; pick = null; touch(); draw(); } }, T.undo ) ) );
		}
		$( rows ).sortable( { handle: '.sghfb-drag', axis: 'y', update: function () {
			S.rows = $( rows ).children().map( function () { return S.rows[ this.dataset.r ]; } ).get();
			pick = null; touch(); draw();
		} } );
		$( rows ).find( '.sghfb-col' ).sortable( { items: '> .sghfb-el', connectWith: '.sghfb-col', cancel: '.sghfb-add', distance: 6, placeholder: 'sghfb-ph', tolerance: 'pointer', stop: function () {
			var old = S.rows;
			S.rows = $( rows ).children().map( function () {
				var row = Object.assign( {}, old[ this.dataset.r ] );
				row.cols = $( this ).find( '.sghfb-col' ).map( function () {
					return { list: $( this ).children( '.sghfb-el' ).map( function () { return this._item; } ).get() };
				} ).get().map( function ( x ) { return x.list; } );
				return row;
			} ).get();
			pick = null; touch(); draw();
		} } );
		$( rows ).find( '.sghfb-el' ).each( function () {
			var r = this.closest( '.sghfb-row' ).dataset.r, c = this.closest( '.sghfb-col' ).dataset.c;
			this._item = S.rows[ r ].cols[ c ][ this.dataset.i ];
		} );
	}
	function swap( list, a, b ) { list.splice( b, 0, list.splice( a, 1 )[ 0 ] ); }
	function drop( list, i ) { undo = copy( S ); list.splice( i, 1 ); pick = null; touch(); draw(); }
	function resize( row, n ) {
		while ( row.cols.length < n ) { row.cols.push( [] ); }
		while ( row.cols.length > n ) { var last = row.cols.pop(); row.cols[ row.cols.length - 1 ] = row.cols[ row.cols.length - 1 ].concat( last ); }
	}
	function panel() {
		if ( ! pick || ! S.rows[ pick[ 0 ] ] ) { side.replaceChildren( h( 'p', { 'class': 'description' }, T.pick ) ); return; }
		var row = S.rows[ pick[ 0 ] ], c = pick[ 1 ], i = pick[ 2 ];
		if ( undefined === i ) {
			side.replaceChildren( h( 'h3', null, T.row + ' ' + ( pick[ 0 ] + 1 ) ), h( 'div', null, fields( B.row, row, S.type ) ) );
			return;
		}
		var col = row.cols[ c ], item = col[ i ], e = B.elements[ item.type ];
		function move( to, at ) { col.splice( i, 1 ); row.cols[ to ].splice( at, 0, item ); pick = [ pick[ 0 ], to, at ]; touch(); draw(); }
		side.replaceChildren(
			h( 'h3', null, e.label ),
			h( 'div', { 'class': 'sghfb-acts' },
				button( 'arrow-up-alt2', T.up, function () { move( c, i - 1 ); }, ! i ),
				button( 'arrow-down-alt2', T.down, function () { move( c, i + 1 ); }, i === col.length - 1 ),
				button( 'arrow-left-alt2', T.back, function () { move( c - 1, row.cols[ c - 1 ].length ); }, ! c ),
				button( 'arrow-right-alt2', T.forth, function () { move( c + 1, 0 ); }, c === row.cols.length - 1 ),
				button( 'admin-page', T.copy, function () { col.splice( i + 1, 0, copy( item ) ); pick = [ pick[ 0 ], c, i + 1 ]; touch(); draw(); } ),
				button( 'trash', T.remove, function () { drop( col, i ); } )
			),
			h( 'div', null, fields( e.settings, item.set, S.type ) ),
			e.settings.menu ? h( 'p', null, h( 'a', { href: B.menus, target: '_blank' }, T.menus ) ) : null,
			'bar' === S.type ? null : field( { kind: 'choice', label: T.hide, options: { '': T.never, phone: T.onPhone, desktop: T.onDesktop } }, item.hide, function ( v ) { item.hide = v; } )
		);
	}
	function library( r, c ) {
		var d = h( 'dialog', { 'class': 'sghfb-lib', 'aria-label': T.addTitle } ), first = 'footer' === S.type || 'above' === S.type ? [ 'footer', 'text', 'site', 'shop' ] : ( 'bar' === S.type ? [ 'phone' ] : [ 'site', 'shop', 'text', 'footer' ] );
		d.append( h( 'div', { 'class': 'sghfb-lib-h' }, h( 'h2', null, T.addTitle ), button( 'no-alt', T.close, function () { d.close(); } ) ) );
		Object.keys( B.groups ).forEach( function ( g ) { if ( -1 === first.indexOf( g ) && 'phone' !== g ) { first.push( g ); } } );
		( 'bar' === S.type ? [ 'phone' ] : first ).forEach( function ( g ) {
			var list = Object.keys( B.elements ).filter( function ( k ) { return B.elements[ k ].group === g; } );
			if ( ! list.length ) { return; }
			d.append( h( 'h3', null, B.groups[ g ] ), h( 'div', { 'class': 'sghfb-lib-l' }, list.map( function ( k ) {
				var e = B.elements[ k ];
				return h( 'button', { type: 'button', disabled: !! e.pro, onclick: function () {
					S.rows[ r ].cols[ c ].push( { type: k, hide: '', set: defaults( e.settings ) } );
					pick = [ r, c, S.rows[ r ].cols[ c ].length - 1 ];
					d.close(); touch(); draw();
				} }, icon( e.icon ), e.label, e.pro ? h( 'small', null, T.inPro ) : null );
			} ) ) );
		} );
		d.addEventListener( 'close', function () { d.remove(); } );
		d.addEventListener( 'click', function ( e ) { if ( e.target === d ) { d.close(); } } );
		document.body.append( d );
		d.showModal();
	}
	function where() {
		function boxes( key ) {
			return h( 'div', { 'class': 'sghfb-checks' }, B.order.filter( function ( k ) { return 'in' === key || 'all' !== k; } ).map( function ( k ) {
				var b = h( 'input', { type: 'checkbox', onchange: function () { S[ key ] = S[ key ].filter( function ( x ) { return x !== k; } ); if ( b.checked ) { S[ key ].push( k ); } touch( true ); } } );
				b.checked = -1 !== S[ key ].indexOf( k );
				return h( 'label', null, b, ' ' + B.places[ k ] );
			} ) );
		}
		function ids( key, label ) {
			var f = field( { kind: 'text', label: label }, S[ key ], function ( v ) { S[ key ] = v; } ), input = f.querySelector( 'input' );
			var add = h( 'select', { 'aria-label': T.addPage, onchange: function () { if ( add.value ) { S[ key ] = input.value = input.value.replace( /[\s,]+$/, '' ) + ( input.value.trim() ? ', ' : '' ) + add.value; add.value = ''; touch( true ); } } }, h( 'option', { value: '' }, T.addPage ), B.pages.map( function ( p ) { return h( 'option', { value: p[ 0 ] }, p[ 1 ] ); } ) );
			f.append( add );
			return f;
		}
		board.replaceChildren( h( 'p', { 'class': 'description' }, T.whereHint ), h( 'div', { 'class': 'sghfb-where' },
			h( 'fieldset', null, h( 'legend', null, T.show ), boxes( 'in' ), ids( 'in_ids', T.pagesIn ) ),
			h( 'fieldset', null, h( 'legend', null, T.notOn ), boxes( 'out' ), ids( 'out_ids', T.pagesOut ) ),
			h( 'fieldset', null, h( 'legend', null, T.users ), field( { kind: 'choice', label: T.show, options: { '': T.usersAll, 'in': T.usersIn, out: T.usersOut } }, S.users, function ( v ) { S.users = v; } ), fields( B.rules, S.rules, S.type ) )
		), h( 'p', null, T.code + ' ', h( 'code', null, '[shopglut_site_part id="' + B.id + '"]' ) ) );
		side.replaceChildren();
	}

	/* ---- Saving and preview ---- */
	function touch( quiet ) {
		store.value = JSON.stringify( S );
		if ( quiet ) { return; }
		clearTimeout( timer );
		timer = setTimeout( reload, 500 );
	}
	function reload() {
		var data = new FormData();
		data.append( 'action', 'sghf_draft' );
		data.append( 'id', B.id );
		data.append( '_ajax_nonce', B.nonce );
		data.append( 'data', JSON.stringify( S ) );
		status.textContent = T.loading;
		fetch( B.ajax, { method: 'POST', body: data, credentials: 'same-origin' } ).then( function ( r ) {
			if ( ! r.ok ) { throw new Error(); }
			frame.src = B.preview + '&t=' + Date.now();
		} ).catch( function () { status.textContent = T.failed; } );
	}
	function loaded() {
		var doc;
		try { doc = frame.contentDocument; } catch ( e ) { return; }
		if ( ! doc || ! doc.body || 'about:blank' === doc.URL ) { return; }
		status.textContent = '';
		var part = doc.querySelector( '[data-part="' + B.id + '"]' );
		if ( part && 'header' !== S.type && 'bar' !== S.type ) { part.scrollIntoView( { block: 'end' } ); }
		doc.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( 'a' ), el = e.target.closest( '[data-at]' );
			if ( a ) { e.preventDefault(); }
			if ( el ) {
				var at = el.dataset.at.split( '-' ).map( Number );
				if ( S.rows[ at[ 0 ] ] && S.rows[ at[ 0 ] ].cols[ at[ 1 ] ] && S.rows[ at[ 0 ] ].cols[ at[ 1 ] ][ at[ 2 ] ] ) { pick = at; tab = 'layout'; draw(); }
			}
		}, true );
		doc.addEventListener( 'submit', function ( e ) { e.preventDefault(); }, true );
		fit();
	}
	function fit() {
		$( size ).children().each( function () { this.setAttribute( 'aria-pressed', ( '1' === this.dataset.phone ) === phone ? 'true' : 'false' ); } );
		var room = stage.clientWidth, wide = phone ? 390 : Math.max( 1280, B[ 'break' ] + 40 ), k = Math.min( 1, room / wide ), tall = phone ? 560 : 420;
		stage.style.height = tall + 'px';
		frame.style.cssText = 'width:' + wide + 'px;height:' + tall / k + 'px;transform:scale(' + k + ');left:' + Math.max( 0, ( room - wide * k ) / 2 ) + 'px';
	}
	window.addEventListener( 'resize', function () { if ( frame ) { fit(); } } );
	if ( S ) { phone = 'bar' === S.type; store.value = JSON.stringify( S ); editor(); } else { start(); }
} );
