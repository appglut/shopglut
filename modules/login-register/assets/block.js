( function ( blocks, el, components, editor, i18n ) {
	var __ = i18n.__;
	blocks.registerBlockType( 'shopglut/login', {
		apiVersion: 2,
		title: __( 'ShopGlut login and register', 'shopglut' ),
		icon: 'admin-users',
		category: 'widgets',
		attributes: { show: { type: 'string', default: 'form' }, form: { type: 'string', default: 'login' } },
		edit: function ( props ) {
			var a = props.attributes, names = { form: __( 'The forms', 'shopglut' ), button: __( 'A button', 'shopglut' ), account: __( 'Account icon with a menu', 'shopglut' ) };
			return el( 'div', editor.useBlockProps(),
				el( editor.InspectorControls, {}, el( components.PanelBody, { title: __( 'Login', 'shopglut' ) },
					el( components.SelectControl, { label: __( 'Show', 'shopglut' ), value: a.show, options: Object.keys( names ).map( function ( k ) { return { value: k, label: names[ k ] }; } ), onChange: function ( v ) { props.setAttributes( { show: v } ); } } ),
					el( components.SelectControl, { label: __( 'Open on', 'shopglut' ), value: a.form, options: [ { value: 'login', label: __( 'Log in', 'shopglut' ) }, { value: 'register', label: __( 'Create account', 'shopglut' ) } ], onChange: function ( v ) { props.setAttributes( { form: v } ); } } )
				) ),
				el( components.Placeholder, { icon: 'admin-users', label: __( 'ShopGlut login and register', 'shopglut' ), instructions: names[ a.show ] + '. ' + __( 'Visitors who are not signed in see it on the page.', 'shopglut' ) } )
			);
		},
		save: function () { return null; }
	} );
} )( wp.blocks, wp.element.createElement, wp.components, wp.blockEditor, wp.i18n );
