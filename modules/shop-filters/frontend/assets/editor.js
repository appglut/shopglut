/* Shop Filters: the list of filters in the Customize screen. Each closed row says what it filters and has its switch. */
jQuery( function ( $ ) {
	'use strict';
	var t = window.sgFiltersEditor || {};
	var $rep = $( '.sgff-list .agf-repeater' ).first();
	if ( ! $rep.length ) {
		return;
	}
	function field( $row, id ) {
		return $row.children( '.agf-repeater-body' ).children( '.agf-field[data-field-id="' + id + '"]' );
	}
	function mark() {
		$rep.children( '.agf-repeater-items' ).children( '.agf-repeater-item' ).each( function () {
			var $row = $( this );
			var $head = $row.children( '.agf-repeater-head' );
			var on = field( $row, 'filter-enabled' ).find( ':checkbox' ).prop( 'checked' );
			var type = field( $row, 'filter-type' ).find( 'select option:selected' ).text();
			var $title = $head.find( '.agf-repeater-title' );
			var $button = $head.children( '.sgff-switch' );
			$row.toggleClass( 'sgff-off', ! on );
			$title.next( '.sgff-tag' ).remove();
			if ( type && type !== $title.text() ) {
				$( '<span class="sgff-tag"></span>' ).text( type ).insertAfter( $title );
			}
			if ( ! $button.length ) {
				$button = $( '<button type="button" class="sgff-switch"></button>' ).insertBefore( $head.children( '.agf-repeater-actions' ) );
			}
			$button.text( on ? t.on : t.off ).attr( { 'aria-pressed': on ? 'true' : 'false', 'aria-label': t.show + ': ' + ( $title.text() || type ) } );
		} );
	}
	$rep.on( 'click', '.sgff-switch', function ( e ) {
		e.preventDefault();
		e.stopPropagation();
		field( $( this ).closest( '.agf-repeater-item' ), 'filter-enabled' ).find( ':checkbox' ).trigger( 'click' );
		mark();
	} );
	$rep.on( 'change', mark );
	$rep.on( 'click', '.agf-repeater-add, .agf-repeater-clone', function () {
		window.setTimeout( mark, 50 );
	} );
	mark();
} );
