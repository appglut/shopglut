/* Settings of menu items on the Menus tab: show only the fields that fit the item. */
jQuery( function ( $ ) {
	'use strict';
	function fresh( item ) {
		var top = '0' === item.dataset.depth, box = $( item ).find( '.sghf-item-set' ), mega = box.find( '[data-key=mega] select' ).val();
		box.find( '.sghf-set' ).each( function () {
			var m = this.dataset.mega, show = ! this.dataset.top || top;
			if ( show && m ) { show = !! mega && ( '*' === m || -1 !== m.split( ' ' ).indexOf( mega ) ); }
			this.hidden = ! show;
		} );
	}
	$( '.sghf-item' ).each( function () { fresh( this ); } )
		.on( 'change', '[data-key=mega] select', function () { fresh( $( this ).closest( '.sghf-item' )[ 0 ] ); } )
		.on( 'click', '.sghf-media', function () {
			var input = $( this ).prev( 'input' ), frame = window.wp.media( { title: window.sghfMenus.pick, library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () { input.val( frame.state().get( 'selection' ).first().toJSON().url ).trigger( 'change' ); } );
			frame.open();
		} );
} );
