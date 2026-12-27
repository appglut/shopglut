<?php
/**
 * Variation Swatches: store-wide settings.
 *
 * The look of swatches (size, shape, colors, tooltips on or off …) belongs to the templates, and which
 * template an attribute uses to the Attributes tab. Here are only the options that hold for the whole store.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.

$shopglut_sgs_box = 'shopglut_product_swatches_options';
ShopGlut_Schema::createOptions( $shopglut_sgs_box, array() );

$shopglut_sgs_switch = static function ( $id, $title, $default = false, $desc = '' ) {
	return array_filter(
		array(
			'id'      => $id,
			'type'    => 'switcher',
			'title'   => $title,
			'desc'    => $desc,
			'default' => $default,
		),
		static function ( $v ) {
			return '' !== $v;
		}
	);
};
$shopglut_sgs_number = static function ( $id, $title, $default, $min, $max, $desc = '', $unit = 'px' ) {
	return array(
		'id'      => $id,
		'type'    => 'spinner',
		'title'   => $title,
		'desc'    => $desc,
		'unit'    => $unit,
		'min'     => $min,
		'max'     => $max,
		'default' => $default,
	);
};
$shopglut_sgs_select = static function ( $id, $title, $options, $default, $desc = '' ) {
	return array(
		'id'      => $id,
		'type'    => 'select',
		'title'   => $title,
		'desc'    => $desc,
		'options' => $options,
		'default' => $default,
	);
};
$shopglut_sgs_color  = static function ( $id, $title, $desc = '' ) {
	return array(
		'id'      => $id,
		'type'    => 'color',
		'title'   => $title,
		'desc'    => $desc,
		'default' => '',
	);
};
$shopglut_sgs_styles = array(
	'cross'      => __( 'Cross out', 'shopglut' ),
	'blur'       => __( 'Fade', 'shopglut' ),
	'blur-cross' => __( 'Blur with a cross', 'shopglut' ),
	'gray'       => __( 'Grayscale', 'shopglut' ),
	'hide'       => __( 'Hide', 'shopglut' ),
	'none'       => __( 'No change', 'shopglut' ),
);

ShopGlut_Schema::createSection(
	$shopglut_sgs_box,
	array(
		'title'  => __( 'General', 'shopglut' ),
		'icon'   => 'dashicons-admin-generic',
		'fields' => array(
			$shopglut_sgs_select(
				'image_size',
				__( 'Swatch image file', 'shopglut' ),
				array(
					'woocommerce_gallery_thumbnail' => __( 'Gallery thumbnail', 'shopglut' ),
					'thumbnail'                     => __( 'WordPress thumbnail', 'shopglut' ),
					'woocommerce_thumbnail'         => __( 'Shop thumbnail', 'shopglut' ),
					'medium'                        => __( 'Medium', 'shopglut' ),
				),
				'woocommerce_gallery_thumbnail',
				__( 'After changing a size in WordPress, regenerate thumbnails.', 'shopglut' )
			),
			$shopglut_sgs_number( 'ajax_threshold', __( 'Variations loaded with the page', 'shopglut' ), 0, 0, 500, __( 'WooCommerce loads availability on demand above 30 variations. Raise it here; 0 keeps WooCommerce’s value.', 'shopglut' ), '' ),
			$shopglut_sgs_switch( 'additional_info', __( 'Swatches in the Additional information tab', 'shopglut' ) ),
			$shopglut_sgs_switch( 'simple_products', __( 'Show swatches on products without variations', 'shopglut' ), false, __( 'Display only, under the short description.', 'shopglut' ) ),
			$shopglut_sgs_switch( 'default_css', __( 'Use the swatch stylesheet', 'shopglut' ), true, __( 'Turn off to style swatches in your theme.', 'shopglut' ) ),
			$shopglut_sgs_switch( 'disable_mobile', __( 'Use plain dropdowns on phones', 'shopglut' ) ),
			$shopglut_sgs_number( 'mobile_size', __( 'Swatch size on phones', 'shopglut' ), 0, 0, 200, __( '0 = same as desktop.', 'shopglut' ) ),
			array(
				'id'      => 'custom_css',
				'type'    => 'textarea',
				'title'   => __( 'Extra CSS for swatches', 'shopglut' ),
				'default' => '',
			),
		),
	)
);

ShopGlut_Schema::createSection(
	$shopglut_sgs_box,
	array(
		'title'  => __( 'Without a template', 'shopglut' ),
		'icon'   => 'dashicons-screenoptions',
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => __( 'For attributes that have no template under Attributes. Their look follows the Round color, Image thumbnail, Buttons or Radio list template, as you adjust it under Templates.', 'shopglut' ),
			),
			$shopglut_sgs_switch( 'without_style', __( 'Swatches for attributes of a swatch type', 'shopglut' ), true, __( 'Attributes of type Color, Image, Button or Radio.', 'shopglut' ) ),
			$shopglut_sgs_switch( 'auto_image', __( 'Use variation pictures as swatches', 'shopglut' ), false, __( 'For a choice where every value has its own picture.', 'shopglut' ) ),
			$shopglut_sgs_switch( 'auto_button', __( 'Turn every other dropdown into buttons', 'shopglut' ) ),
		),
	)
);

ShopGlut_Schema::createSection(
	$shopglut_sgs_box,
	array(
		'title'  => __( 'Names and tooltips', 'shopglut' ),
		'icon'   => 'dashicons-tag',
		'fields' => array(
			$shopglut_sgs_switch( 'hide_label', __( 'Hide the attribute name', 'shopglut' ) ),
			array(
				'id'      => 'separator',
				'type'    => 'text',
				'title'   => __( 'Between the name and the value', 'shopglut' ),
				'default' => ':',
			),
			$shopglut_sgs_select(
				'form_layout',
				__( 'Attribute name position', 'shopglut' ),
				array(
					''        => __( 'The theme’s table', 'shopglut' ),
					'stacked' => __( 'Name above the swatches', 'shopglut' ),
					'inline'  => __( 'Name beside the swatches', 'shopglut' ),
				),
				''
			),
			$shopglut_sgs_select(
				'tip_position',
				__( 'Tooltip position', 'shopglut' ),
				array(
					'top'    => __( 'Above', 'shopglut' ),
					'bottom' => __( 'Below', 'shopglut' ),
					'left'   => __( 'Left', 'shopglut' ),
					'right'  => __( 'Right', 'shopglut' ),
				),
				'top'
			),
			$shopglut_sgs_switch( 'tip_image', __( 'Show the swatch or variation image in the tooltip', 'shopglut' ) ),
			$shopglut_sgs_number( 'tip_image_size', __( 'Tooltip image width', 'shopglut' ), 120, 40, 600, __( 'Make it wide for a large preview of image swatches.', 'shopglut' ) ),
			$shopglut_sgs_color( 'tip_bg', __( 'Tooltip background', 'shopglut' ) ),
			$shopglut_sgs_color( 'tip_color', __( 'Tooltip text', 'shopglut' ) ),
			$shopglut_sgs_number( 'tip_font', __( 'Tooltip text size', 'shopglut' ), 12, 10, 24 ),
			$shopglut_sgs_number( 'tip_width', __( 'Tooltip widest', 'shopglut' ), 220, 80, 500 ),
		),
	)
);

ShopGlut_Schema::createSection(
	$shopglut_sgs_box,
	array(
		'title'  => __( 'Availability', 'shopglut' ),
		'icon'   => 'dashicons-dismiss',
		'fields' => array(
			$shopglut_sgs_switch( 'check_availability', __( 'Mark choices that do not fit the other choices', 'shopglut' ), true, __( 'Turn off if a product with very many variations feels slow.', 'shopglut' ) ),
			$shopglut_sgs_select( 'oos_style', __( 'Out of stock choices', 'shopglut' ), $shopglut_sgs_styles, 'blur-cross', __( 'Works when the variations are loaded with the page (up to the number set under General).', 'shopglut' ) ),
			$shopglut_sgs_switch( 'oos_clickable', __( 'Out of stock choices can be selected', 'shopglut' ), true ),
			$shopglut_sgs_color( 'cross_color', __( 'Cross colour', 'shopglut' ) ),
		),
	)
);

ShopGlut_Schema::createSection(
	$shopglut_sgs_box,
	array(
		'title'  => __( 'Behaviour', 'shopglut' ),
		'icon'   => 'dashicons-controls-repeat',
		'fields' => array(
			$shopglut_sgs_select(
				'clear_link',
				__( 'Clear link', 'shopglut' ),
				array(
					''     => __( 'Show', 'shopglut' ),
					'hide' => __( 'Hide', 'shopglut' ),
				),
				''
			),
			array(
				'id'      => 'clear_text',
				'type'    => 'text',
				'title'   => __( 'Clear link text', 'shopglut' ),
				'default' => '',
			),
			$shopglut_sgs_select(
				'auto_select',
				__( 'Select for the shopper', 'shopglut' ),
				array(
					''      => __( 'No', 'shopglut' ),
					'load'  => __( 'The first choices when the page opens', 'shopglut' ),
					'after' => __( 'The rest after the shopper’s first choice', 'shopglut' ),
				),
				''
			),
			$shopglut_sgs_switch( 'update_url', __( 'Put the choices in the address bar', 'shopglut' ), false, __( 'The address then opens the product with the same choices.', 'shopglut' ) ),
			$shopglut_sgs_switch( 'remember', __( 'Remember choices in the shopper’s browser', 'shopglut' ) ),
			$shopglut_sgs_switch( 'price_update', __( 'Show the chosen variation’s price as the main price', 'shopglut' ) ),
			$shopglut_sgs_switch( 'preloader', __( 'Fade swatches in once they are ready', 'shopglut' ) ),
		),
	)
);

ShopGlut_Schema::createSection(
	$shopglut_sgs_box,
	array(
		'title'  => __( 'Tools', 'shopglut' ),
		'icon'   => 'dashicons-admin-tools',
		'fields' => array(
			array(
				'type'    => 'content',
				'content' => class_exists( 'ShopGlut_Swatches_Admin' ) ? ShopGlut_Swatches_Admin::tools_html() : '',
			),
			array(
				'type'  => 'backup',
				'id'    => 'backup',
				'title' => __( 'Export and import these settings', 'shopglut' ),
			),
		),
	)
);
