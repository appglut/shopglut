/* Product Table: names of the columns in the Customize screen. */
jQuery( function ( $ ) {
	'use strict';
	var $list = $( '.sgpt-columns' );
	if ( ! $list.length ) {
		return;
	}
	/* The title of a row is the name of its column, with its own heading, not the stored key. */
	function names() {
		$list.find( '.agf-repeater-item' ).each( function () {
			var $body = $( this ).children( '.agf-repeater-body' );
			var field = function ( id ) {
				return $body.children( '.agf-field[data-field-id="' + id + '"]' ).find( ':input[name]' ).first();
			};
			var name = 'custom' === field( 'key' ).val() ? field( 'custom' ).val() : field( 'key' ).find( 'option:selected' ).text();
			var own = field( 'label' ).val();
			var text = ( name || '' ) + ( own ? ' – ' + own : '' );
			var $title = $( this ).find( '> .agf-repeater-head .agf-repeater-title' );
			if ( text && $title.text() !== text ) {
				$title.text( text );
			}
		} );
	}
	names();
	/* The panel writes the title again after every change, move, copy and removal. */
	new MutationObserver( names ).observe( $list[ 0 ], { childList: true, subtree: true } );
	$list.on( 'input change', function () {
		window.setTimeout( names, 0 );
	} );
} );
