/* Settings of menu items in WordPress's menu editor. */
jQuery( function ( $ ) {
	'use strict';
	function fresh( li ) {
		var top = $( li ).hasClass( 'menu-item-depth-0' ), box = $( li ).find( '.sghf-item-set' ), mega = box.find( '[data-key=mega] select' ).val();
		box.find( '.sghf-set' ).each( function () {
			var m = this.dataset.mega, show = ! this.dataset.top || top;
			if ( show && m ) { show = !! mega && ( '*' === m || -1 !== m.split( ' ' ).indexOf( mega ) ); }
			this.hidden = ! show;
		} );
	}
	var menu = $( '#menu-to-edit' );
	function every() { menu.children( 'li' ).each( function () { fresh( this ); } ); }
	every();
	menu.on( 'change', '[data-key=mega] select', function () { fresh( $( this ).closest( 'li' )[ 0 ] ); } );
	menu.on( 'click', '.item-edit', function () { fresh( $( this ).closest( 'li' )[ 0 ] ); } );
	menu.on( 'sortstop', function () { setTimeout( every, 50 ); } );
	$( document ).on( 'menu-item-added', every );
	menu.on( 'click', '.sghf-media', function () {
		var input = $( this ).prev( 'input' ), frame = window.wp.media( { title: window.sghfMenus.pick, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () { input.val( frame.state().get( 'selection' ).first().toJSON().url ).trigger( 'change' ); } );
		frame.open();
	} );
} );
