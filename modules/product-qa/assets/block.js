/* Editor side of the Product Q&A and FAQ blocks; the server draws both. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	function block( name, title, controls ) {
		wp.blocks.registerBlockType( name, {
			apiVersion: 3,
			title: title,
			icon: 'editor-help',
			category: 'widgets',
			edit: function ( props ) {
				return el( 'div', wp.blockEditor.useBlockProps(),
					el( wp.blockEditor.InspectorControls, null, el( wp.components.PanelBody, { title: title }, controls( props ) ) ),
					el( wp.components.Disabled, null, el( wp.serverSideRender, { block: name, attributes: props.attributes } ) )
				);
			},
			save: function () {
				return null;
			}
		} );
	}
	function field( Control, props, key, label, map ) {
		var args = { key: key, label: label, onChange: function ( value ) {
			var set = {};
			set[ key ] = map ? map( value ) : value;
			props.setAttributes( set );
		} };
		args[ Control === wp.components.ToggleControl ? 'checked' : 'value' ] = props.attributes[ key ] || ( Control === wp.components.ToggleControl ? false : '' );
		return el( Control, args );
	}
	function number( value ) {
		return parseInt( value, 10 ) || 0;
	}
	function select( props, key, label, choices ) {
		var options = [ { value: '', label: __( 'As in the template', 'shopglut' ) } ].concat( Object.keys( choices || {} ).map( function ( value ) {
			return { value: value, label: choices[ value ] };
		} ) );
		return el( wp.components.SelectControl, { key: key, label: label, value: props.attributes[ key ] || '', options: options, onChange: function ( value ) {
			var set = {};
			set[ key ] = value;
			props.setAttributes( set );
		} } );
	}
	function look( props ) {
		var data = window.sgQaBlocks || {};
		return [
			select( props, 'layout', __( 'Style', 'shopglut' ), data.layouts ),
			select( props, 'icon', __( 'Icon', 'shopglut' ), data.icons ),
			select( props, 'icon_side', __( 'Icon side', 'shopglut' ), { start: __( 'Before the question', 'shopglut' ), end: __( 'After the question', 'shopglut' ) } ),
			field( wp.components.TextControl, props, 'q_color', __( 'Question colour (#hex)', 'shopglut' ) ),
			field( wp.components.TextControl, props, 'a_color', __( 'Answer colour (#hex)', 'shopglut' ) ),
			field( wp.components.TextControl, props, 'accent_color', __( 'Accent colour (#hex)', 'shopglut' ) )
		];
	}
	block( 'shopglut/product-qa', __( 'Product Q&A', 'shopglut' ), function ( props ) {
		return [ field( wp.components.TextControl, props, 'id', __( 'Product ID (empty: current)', 'shopglut' ), number ) ].concat( look( props ) );
	} );
	block( 'shopglut/faqs', __( 'ShopGlut FAQs', 'shopglut' ), function ( props ) {
		return [
			field( wp.components.TextControl, props, 'category', __( 'Category slugs', 'shopglut' ) ),
			field( wp.components.ToggleControl, props, 'search', __( 'Search box', 'shopglut' ) ),
			field( wp.components.ToggleControl, props, 'filter', __( 'Category buttons', 'shopglut' ) ),
			field( wp.components.TextControl, props, 'per_page', __( 'Shown before "Show more"', 'shopglut' ), number )
		].concat( look( props ) );
	} );
}( window.wp ) );
