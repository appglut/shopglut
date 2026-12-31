/* Measurement Price: ready calculators under the list in the Customize screen. */
jQuery( function ( $ ) {
	'use strict';
	var data = window.sgMeasureEditor || {};
	var $rep = $( '.sgmc-list .agf-repeater' ).first();
	if ( ! $rep.length || ! ( data.starters || [] ).length ) {
		return;
	}
	var $box = $( '<div class="sgmc-starters"></div>' ).append( $( '<span></span>' ).text( data.ready ) );
	data.starters.forEach( function ( one ) {
		$( '<button type="button"></button>' ).text( one.name ).on( 'click', function () {
			$rep.children( '.agf-repeater-footer' ).find( '.agf-repeater-add' ).trigger( 'click' );
			var $row = $rep.children( '.agf-repeater-items' ).children( '.agf-repeater-item' ).last();
			Object.keys( one ).forEach( function ( id ) {
				var $input = $row.find( '.agf-field[data-field-id="' + id + '"]' ).find( ':input[name]' );
				var $check = $input.filter( ':checkbox' );
				if ( $check.length ) {
					$check.prop( 'checked', !! one[ id ] ).trigger( 'change' );
				} else {
					$input.first().val( one[ id ] ).trigger( 'input' ).trigger( 'change' );
				}
			} );
		} ).appendTo( $box );
	} );
	$rep.append( $box );
} );
