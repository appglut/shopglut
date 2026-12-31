/* Size Chart: the list of size charts with its table editor (Customize), and the import (Settings). */
jQuery( function ( $ ) {
	'use strict';
	var data = window.sgSizeEditor || {};
	var t = data.i18n || {};
	var $rep = $( '.sgsc-list .agf-repeater' ).first();

	function items() {
		return $rep.children( '.agf-repeater-items' ).children( '.agf-repeater-item' );
	}
	function field( $row, id ) {
		return $row.find( '.agf-field[data-field-id="' + id + '"]' ).first();
	}
	function input( $row, id ) {
		return field( $row, id ).find( ':input[name]' );
	}
	function token() {
		return 'n' + ( Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2, 8 ) ).slice( 0, 18 );
	}
	/* No tags or percent signs: the server would strip them from a text field. */
	function encode( rows ) {
		return JSON.stringify( rows ).replace( /[<>&%]/g, function ( c ) {
			return '\\u' + ( '000' + c.charCodeAt( 0 ).toString( 16 ) ).slice( -4 );
		} );
	}
	function decode( text ) {
		try {
			var rows = JSON.parse( text );
			return Array.isArray( rows ) ? rows : [];
		} catch ( e ) {
			return [];
		}
	}
	function button( text, run, name ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.textContent = text;
		if ( name ) {
			b.className = 'sgsc-x';
			b.title = name;
			b.setAttribute( 'aria-label', name );
		}
		b.addEventListener( 'click', run );
		return b;
	}
	function presets( first ) {
		var select = document.createElement( 'select' );
		select.setAttribute( 'aria-label', first );
		select.add( new Option( first, '' ) );
		( data.presets || [] ).forEach( function ( p, i ) {
			select.add( new Option( p.title, i ) );
		} );
		return select;
	}

	/* CSV / TSV with quoted cells. */
	function parse( text, sep ) {
		var out = [], row = [], cell = '', quoted = false;
		for ( var i = 0; i < text.length; i++ ) {
			var ch = text[ i ];
			if ( quoted ) {
				if ( '"' === ch && '"' === text[ i + 1 ] ) {
					cell += '"';
					i++;
				} else if ( '"' === ch ) {
					quoted = false;
				} else {
					cell += ch;
				}
			} else if ( '"' === ch && '' === cell ) {
				quoted = true;
			} else if ( ch === sep ) {
				row.push( cell );
				cell = '';
			} else if ( '\n' === ch ) {
				row.push( cell );
				out.push( row );
				row = [];
				cell = '';
			} else if ( '\r' !== ch ) {
				cell += ch;
			}
		}
		row.push( cell );
		out.push( row );
		return out.filter( function ( r ) { return r.join( '' ).trim(); } );
	}

	/* The table of one chart as a grid of boxes over its (hidden) text field. */
	function table( $row ) {
		var store = field( $row, 'table' ).find( 'textarea' )[ 0 ];
		if ( ! store || store.sgscReady ) {
			return;
		}
		store.sgscReady = true;
		$( store ).siblings( '.sgsc-editor' ).remove();
		var rows = decode( store.value );
		var box = document.createElement( 'div' );
		var bar = document.createElement( 'div' );
		var scroll = document.createElement( 'div' );
		var grid = document.createElement( 'table' );
		box.className = 'sgsc-editor';
		bar.className = 'sgsc-bar';
		scroll.className = 'sgsc-scroll';
		grid.className = 'sgsc-grid';
		scroll.appendChild( grid );
		box.appendChild( bar );
		box.appendChild( scroll );
		store.parentNode.insertBefore( box, store );

		function width() {
			return rows.reduce( function ( w, r ) { return Math.max( w, r.length ); }, 1 );
		}
		function filled() {
			return rows.some( function ( r ) { return r.join( '' ).trim(); } );
		}
		function save() {
			store.value = filled() ? encode( rows ) : '';
		}
		function pad() {
			while ( rows.length < 2 ) {
				rows.push( [ '', '' ] );
			}
			var w = width();
			rows.forEach( function ( r ) {
				while ( r.length < w ) {
					r.push( '' );
				}
			} );
		}
		function paste( text, r, c ) {
			parse( text.replace( /\r?\n$/, '' ), '\t' ).forEach( function ( line, i ) {
				while ( rows.length <= r + i ) {
					rows.push( [] );
				}
				line.forEach( function ( cell, j ) {
					while ( rows[ r + i ].length < c + j ) {
						rows[ r + i ].push( '' );
					}
					rows[ r + i ][ c + j ] = cell;
				} );
			} );
			draw();
		}
		function draw() {
			pad();
			grid.innerHTML = '';
			var top = grid.insertRow();
			rows[ 0 ].forEach( function ( unused, c ) {
				var cell = top.insertCell();
				cell.className = 'is-tool';
				cell.appendChild( button( '×', function () {
					if ( width() > 1 ) {
						rows.forEach( function ( r ) { r.splice( c, 1 ); } );
						draw();
						save();
					}
				}, t.delCol ) );
			} );
			top.insertCell().className = 'is-tool';
			rows.forEach( function ( row, r ) {
				var tr = grid.insertRow();
				tr.className = r ? '' : 'is-head';
				row.forEach( function ( value, c ) {
					/* No name: only the text field below is sent. */
					var one = document.createElement( 'input' );
					one.type = 'text';
					one.value = value;
					one.setAttribute( 'aria-label', t.cell.replace( '%1$d', r + 1 ).replace( '%2$d', c + 1 ) );
					one.addEventListener( 'input', function () {
						rows[ r ][ c ] = one.value;
						save();
					} );
					one.addEventListener( 'keydown', function ( e ) {
						if ( 'Enter' === e.key ) {
							e.preventDefault();
							var next = grid.rows[ r + 2 ];
							if ( next ) {
								next.cells[ c ].firstChild.focus();
							}
						}
					} );
					one.addEventListener( 'paste', function ( e ) {
						var text = ( e.clipboardData || window.clipboardData ).getData( 'text' );
						if ( -1 === text.indexOf( '\t' ) && -1 === text.trim().indexOf( '\n' ) ) {
							return;
						}
						e.preventDefault();
						paste( text, r, c );
						save();
					} );
					tr.insertCell().appendChild( one );
				} );
				var last = tr.insertCell();
				last.className = 'is-tool';
				last.appendChild( button( '×', function () {
					if ( rows.length > 2 ) {
						rows.splice( r, 1 );
						draw();
						save();
					}
				}, t.delRow ) );
			} );
		}

		var ready = presets( t.fill );
		ready.addEventListener( 'change', function () {
			var p = data.presets[ ready.value ];
			if ( p && ( ! filled() || window.confirm( t.replace ) ) ) {
				rows = JSON.parse( JSON.stringify( p.rows ) );
				input( $row, 'unit' ).val( p.unit ).trigger( 'change' );
				var $name = input( $row, 'title' );
				if ( ! $name.val() ) {
					$name.val( p.title ).trigger( 'input' ).trigger( 'change' );
				}
				draw();
				save();
			}
			ready.value = '';
		} );
		bar.appendChild( ready );
		bar.appendChild( button( t.addRow, function () {
			rows.push( [] );
			draw();
			grid.rows[ rows.length ].cells[ 0 ].firstChild.focus();
		} ) );
		bar.appendChild( button( t.addCol, function () {
			rows[ 0 ].push( '' );
			draw();
			grid.rows[ 1 ].cells[ rows[ 0 ].length - 1 ].firstChild.focus();
		} ) );
		var pick = document.createElement( 'label' );
		var file = document.createElement( 'input' );
		file.type = 'file';
		file.accept = '.csv,.tsv,.txt';
		pick.textContent = t.importCsv;
		pick.appendChild( file );
		file.addEventListener( 'change', function () {
			if ( ! file.files[ 0 ] ) {
				return;
			}
			file.files[ 0 ].text().then( function ( text ) {
				text = text.replace( /^\uFEFF/, '' );
				/* Count separators outside quotes: a quoted header may hold commas. */
				var first = text.split( '\n' )[ 0 ].replace( /"[^"]*"/g, '' );
				var sep = -1 !== first.indexOf( '\t' ) ? '\t' : ( first.split( ';' ).length > first.split( ',' ).length ? ';' : ',' );
				var found = parse( text, sep );
				if ( found.length ) {
					rows = found;
					draw();
					save();
				} else {
					window.alert( t.badFile );
				}
				file.value = '';
			} );
		} );
		bar.appendChild( pick );
		bar.appendChild( button( t.exportCsv, function () {
			var csv = rows.map( function ( r ) {
				return r.map( function ( c ) {
					/* A leading = + @ would run as a formula in a spreadsheet. */
					var v = /^[=+@]/.test( c ) ? "'" + c : c;
					return /[",\n]/.test( v ) ? '"' + v.replace( /"/g, '""' ) + '"' : v;
				} ).join( ',' );
			} ).join( '\r\n' );
			var a = document.createElement( 'a' );
			a.href = URL.createObjectURL( new Blob( [ csv ], { type: 'text/csv' } ) );
			a.download = 'size-chart.csv';
			a.click();
			URL.revokeObjectURL( a.href );
		} ) );
		draw();
	}

	/* Every row has a key of its own: a new or copied chart gets one, so saving twice does not make it twice. */
	function mark() {
		var used = {};
		items().each( function () {
			var $row = $( this );
			var $key = input( $row, 'key' );
			if ( ! $key.val() || used[ $key.val() ] ) {
				$key.val( token() );
				$row.find( '.sgsc-code' ).remove();
			}
			used[ $key.val() ] = true;
			table( $row );
			var on = input( $row, 'show' ).filter( ':checkbox' ).prop( 'checked' );
			var $title = $row.find( '> .agf-repeater-head .agf-repeater-title' );
			$row.toggleClass( 'sgsc-off', ! on );
			$title.nextAll( '.sgsc-tag' ).remove();
			var tag = [ t[ input( $row, 'mode' ).val() ], on ? '' : t.hidden, ( data.tags || {} )[ $key.val() ] ].filter( Boolean ).join( ' · ' );
			if ( tag ) {
				$( '<span class="sgsc-tag"></span>' ).text( tag ).insertAfter( $title );
			}
			if ( /^\d+$/.test( $key.val() ) && ! $row.find( '.sgsc-code' ).length ) {
				$( '<p class="sgsc-code"></p>' ).text( t.shortcode + ' ' ).append( $( '<code></code>' ).text( '[shopglut_size_chart chart="' + $key.val() + '"]' ) ).appendTo( $row.children( '.agf-repeater-body' ) );
			}
			var $how = field( $row, 'how' );
			if ( ! $how.find( '.sgsc-how' ).length ) {
				$( '<button type="button" class="sgsc-how"></button>' ).text( t.sample ).on( 'click', function () {
					var area = $how.find( 'textarea' )[ 0 ];
					var rich = window.tinymce && window.tinymce.get( area.id );
					if ( rich && ! rich.isHidden() ) {
						rich.setContent( rich.getContent() + data.how );
						rich.save();
					} else {
						area.value += data.how;
					}
					$( area ).trigger( 'change' );
				} ).insertBefore( $how.find( '.agf-wp-editor' ) );
			}
		} );
	}

	if ( $rep.length ) {
		mark();
		$( document ).on( 'change', '.sgsc-list', mark );

		/* What was saved can be removed later; rows this page never had are left alone by the server. */
		$( '.agf-app' ).on( 'agf:saved', function () {
			var $loaded = $( '.sgsc-loaded :input[name]' );
			var keys = ( $loaded.val() || '' ).split( ',' ).filter( Boolean );
			items().each( function () {
				var key = input( $( this ), 'key' ).val();
				if ( keys.indexOf( key ) < 0 ) {
					keys.push( key );
				}
			} );
			$loaded.val( keys.join( ',' ) );
		} );

		var start = presets( t.choose );
		start.setAttribute( 'aria-label', t.ready );
		start.addEventListener( 'change', function () {
			var value = start.value;
			start.value = '';
			if ( '' === value ) {
				return;
			}
			$rep.children( '.agf-repeater-footer' ).find( '.agf-repeater-add' ).trigger( 'click' );
			var fill = items().last().find( '.sgsc-bar select' )[ 0 ];
			fill.value = value;
			fill.dispatchEvent( new Event( 'change' ) );
			mark();
		} );
		$( '<div class="sgsc-ready"></div>' ).append( $( '<span></span>' ).text( t.ready ) ).append( start ).appendTo( $rep );
	}

	$( '#sgsc-import' ).on( 'click', function () {
		var one = this;
		var $note = $( '#sgsc-import-note' );
		var file = document.getElementById( 'sgsc-file' ).files[ 0 ];
		if ( ! file ) {
			$note.text( t.pickFile );
			return;
		}
		var body = new window.FormData();
		body.append( 'action', 'sgsc_import' );
		body.append( 'nonce', one.getAttribute( 'data-nonce' ) );
		body.append( 'file', file );
		one.disabled = true;
		$note.text( t.working );
		$.ajax( { url: data.ajax, method: 'POST', data: body, processData: false, contentType: false } )
			.done( function ( res ) {
				$note.text( res && res.data && res.data.message ? res.data.message : t.failed );
			} )
			.fail( function () {
				$note.text( t.failed );
			} )
			.always( function () {
				one.disabled = false;
			} );
	} );
} );
