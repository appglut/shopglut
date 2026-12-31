/* Product Tabs: the list of tabs in the Customize screen, and the import in the Settings. */
jQuery( function ( $ ) {
	'use strict';
	var data = window.sgTabsEditor || {};
	var t = data.i18n || {};
	var $list = $( '.sgpt-list' );
	var $rep = $list.find( '.agf-repeater' ).first();

	function rows() {
		return $rep.children( '.agf-repeater-items' ).children( '.agf-repeater-item' );
	}
	function input( $row, id ) {
		return $row.children( '.agf-repeater-body' ).children( '.agf-field[data-field-id="' + id + '"]' ).find( ':input[name]' );
	}
	function token() {
		return 'n' + ( Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2, 8 ) ).slice( 0, 18 );
	}

	/* Every row has a key of its own: a new or copied tab gets one, so saving twice does not make it twice. */
	function mark() {
		var used = {};
		rows().each( function () {
			var $row = $( this );
			var $key = input( $row, 'key' );
			if ( ! $key.val() || used[ $key.val() ] ) {
				if ( $key.val() ) {
					/* A copy: the link name belongs to the first one. */
					$row.find( '.agf-field[data-field-id=slug] input' ).val( '' );
				}
				$key.val( token() );
				$row.find( '.sgpt-code' ).remove();
			}
			used[ $key.val() ] = true;
			var kind = input( $row, 'kind' ).val() || 'custom';
			var on = input( $row, 'show' ).filter( ':checkbox' ).prop( 'checked' );
			$row.attr( 'data-kind', kind ).toggleClass( 'sgpt-off', ! on );
			var $title = $row.find( '> .agf-repeater-head .agf-repeater-title' );
			$title.next( '.sgpt-tag' ).remove();
			var tag = [ t[ kind ], on ? '' : t.hidden ].filter( Boolean ).join( ' · ' );
			if ( tag ) {
				$( '<span class="sgpt-tag"></span>' ).text( tag ).insertAfter( $title );
			}
			if ( 'custom' === kind && /^\d+$/.test( $key.val() ) && ! $row.find( '.sgpt-code' ).length ) {
				$( '<p class="sgpt-code"></p>' ).text( t.shortcode + ' ' ).append( $( '<code></code>' ).text( '[shopglut_tab id="' + $key.val() + '"]' ) ).appendTo( $row.children( '.agf-repeater-body' ) );
			}
		} );
	}

	if ( $rep.length ) {
		mark();
		$( document ).on( 'change', '.sgpt-list', mark );

		/* What was saved can be removed later; rows this page never had are left alone by the server. */
		$( '.agf-app' ).on( 'agf:saved', function () {
			var $loaded = $( '.sgpt-loaded :input[name]' );
			var keys = ( $loaded.val() || '' ).split( ',' ).filter( Boolean );
			rows().each( function () {
				var key = input( $( this ), 'key' ).val();
				if ( keys.indexOf( key ) < 0 ) {
					keys.push( key );
				}
			} );
			$loaded.val( keys.join( ',' ) );
		} );

		if ( data.starters && data.starters.length ) {
			var $box = $( '<div class="sgpt-starters"></div>' ).append( $( '<span></span>' ).text( t.ready ) );
			data.starters.forEach( function ( one ) {
				$( '<button type="button"></button>' ).text( one.title ).on( 'click', function () {
					/* The new row is made from the template: fill that for a moment, so the editor starts with the text. */
					var tpl = $rep.children( 'template' )[ 0 ];
					var before = tpl.innerHTML;
					$( tpl.content ).find( '[data-field-id=title] input' ).first().attr( 'value', one.title );
					$( tpl.content ).find( '[data-field-id=content] textarea' ).first().text( one.content );
					$rep.children( '.agf-repeater-footer' ).find( '.agf-repeater-add' ).trigger( 'click' );
					tpl.innerHTML = before;
				} ).appendTo( $box );
			} );
			$rep.append( $box );
		}
	}

	$( '#sgpt-import' ).on( 'click', function () {
		var button = this;
		var $note = $( '#sgpt-import-note' );
		var file = document.getElementById( 'sgpt-file' ).files[ 0 ];
		if ( ! file ) {
			$note.text( t.choose );
			return;
		}
		var body = new window.FormData();
		body.append( 'action', 'sg_tabs_import' );
		body.append( 'nonce', button.getAttribute( 'data-nonce' ) );
		body.append( 'file', file );
		button.disabled = true;
		$note.text( t.working );
		$.ajax( { url: data.ajax, method: 'POST', data: body, processData: false, contentType: false } )
			.done( function ( res ) {
				$note.text( res && res.data && res.data.message ? res.data.message : t.failed );
			} )
			.fail( function () {
				$note.text( t.failed );
			} )
			.always( function () {
				button.disabled = false;
			} );
	} );
} );
