( function ( $ ) {
	var list = $( '#sglra-list' ), n = list.children().length;
	function choices( row ) {
		var type = row.find( '.sglra-type' ).val();
		row.attr( 'data-choices', [ 'select', 'radio', 'checks' ].indexOf( type ) >= 0 ? 1 : 0 );
	}
	list.children().each( function () { choices( $( this ) ); } );
	list.sortable( { handle: '.sglra-drag', placeholder: 'sglra-ghost', forcePlaceholderSize: true } );
	list.on( 'change', '.sglra-type', function () { var row = $( this ).closest( '.sglra-row' ); choices( row ); if ( row.attr( 'data-choices' ) === '1' ) { row.find( 'details' ).prop( 'open', true ); } } );
	list.on( 'change', '.sglra-on input', function () { $( this ).closest( '.sglra-row' ).toggleClass( 'is-on', this.checked ); } );
	list.on( 'click', '.sglra-remove', function () { $( this ).closest( '.sglra-row' ).remove(); } );
	$( '#sglra-add' ).on( 'click', function () {
		var row = $( $( '#sglra-new' ).html().replace( /__i__/g, 'n' + ( n++ ) ).trim() );
		list.append( row );
		choices( row );
		row.find( '.sglra-label' ).trigger( 'focus' );
	} );
} )( jQuery );
