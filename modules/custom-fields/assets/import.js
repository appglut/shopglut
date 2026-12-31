/* Custom Fields: import of field groups in the Settings. */
jQuery( function ( $ ) {
	'use strict';
	var data = window.sgcfImport;
	var $note = $( '#sgcf-import-note' ).css( 'white-space', 'pre-line' );
	var $buttons = $( '.sgcf-import' );
	$buttons.on( 'click', function () {
		var from = this.getAttribute( 'data-from' );
		var body = new window.FormData();
		body.append( 'action', 'sgcf_import' );
		body.append( 'nonce', data.nonce );
		body.append( 'from', from );
		if ( 'file' === from ) {
			var file = document.getElementById( 'sgcf-file' ).files[ 0 ];
			if ( ! file ) {
				$note.text( data.choose );
				return;
			}
			body.append( 'file', file );
		}
		$buttons.prop( 'disabled', true );
		$note.text( data.working );
		$.ajax( { url: data.ajax, method: 'POST', data: body, processData: false, contentType: false } )
			.done( function ( res ) {
				$note.text( res && res.data && res.data.message ? res.data.message : data.failed );
			} )
			.fail( function () {
				$note.text( data.failed );
			} )
			.always( function () {
				$buttons.prop( 'disabled', false );
			} );
	} );
} );
