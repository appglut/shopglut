/* Settings of one product, order or page. */
jQuery( function ( $ ) {
	'use strict';
	var form = $( '.sg-item form#post' ), type = form.data( 'type' );
	if ( type ) {
		// "show_if_variable" and the like, as on WooCommerce's edit screen.
		form.find( '[class*="show_if_"]' ).each( function () {
			var kinds = ( this.className.match( /show_if_(simple|variable|grouped|external|virtual|downloadable)\b/g ) || [] );
			if ( kinds.length && -1 === kinds.indexOf( 'show_if_' + type ) ) { $( this ).addClass( 'sg-item-off' ); }
		} );
		form.find( '.hide_if_' + type ).addClass( 'sg-item-off' );
	}
	form.on( 'click', '.sg-item-tab', function ( e ) { e.preventDefault(); } );
	// Editors that start when their tab is opened.
	setTimeout( function () { form.find( '.sg-item-tab' ).trigger( 'click' ); }, 0 );
	$( document.body ).trigger( 'wc-enhanced-select-init' );
} );
