<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_BRANDS_OPTIONS = 'shopglut_brands_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_BRANDS_OPTIONS, array( 'menu_slug' => 'shopglut_brands_options', 'show_bar_menu' => false ) );

$sg_field  = static function ( $type, $id, $title, $default = '', $extra = array() ) {
	return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
};
$sg_select = static function ( $id, $title, $default, $options ) use ( $sg_field ) {
	return $sg_field( 'select', $id, $title, $default, array( 'options' => $options ) );
};
$sg_show   = array( 'logo' => __( 'Logo (name if no logo)', 'shopglut' ), 'name' => __( 'Name', 'shopglut' ), 'both' => __( 'Logo and name', 'shopglut' ) );
$sg_places = array( 'before' => __( 'Above the products', 'shopglut' ), 'after' => __( 'Under the products', 'shopglut' ), 'hide' => __( 'Hidden', 'shopglut' ) );
$sg_pages  = array( '' => __( 'The one ShopGlut created, if any', 'shopglut' ) );
if ( is_admin() ) {
	foreach ( (array) get_pages() as $sg_page ) {
		$sg_pages[ $sg_page->ID ] = $sg_page->post_title;
	}
}

ShopGlut_Schema::createSection( $SHOPGLUT_BRANDS_OPTIONS, array(
	'title'  => __( 'Product page', 'shopglut' ),
	'fields' => array(
		$sg_field( 'switcher', 'show_single', __( 'Show the brand on the product page', 'shopglut' ), 1 ),
		$sg_select( 'single_display', __( 'Show it as', 'shopglut' ), 'logo', $sg_show ),
		$sg_select( 'single_position', __( 'Place on the product page', 'shopglut' ), 'under_title', array(
			'after_image'   => __( 'Under the product images', 'shopglut' ),
			'above_title'   => __( 'Above the title', 'shopglut' ),
			'title_before'  => __( 'In the title line, before the title', 'shopglut' ),
			'title_after'   => __( 'In the title line, after the title', 'shopglut' ),
			'under_title'   => __( 'Under the title', 'shopglut' ),
			'under_price'   => __( 'Under the price', 'shopglut' ),
			'under_excerpt' => __( 'Under the short description', 'shopglut' ),
			'above_cart'    => __( 'Above add to cart', 'shopglut' ),
			'under_cart'    => __( 'Under add to cart', 'shopglut' ),
			'in_meta'       => __( 'With the categories and SKU', 'shopglut' ),
			'under_meta'    => __( 'Under the categories and SKU', 'shopglut' ),
			'under_sharing' => __( 'Under sharing', 'shopglut' ),
		) ),
		$sg_field( 'text', 'single_label', __( 'Words before the brand (optional)', 'shopglut' ) ),
		$sg_field( 'number', 'logo_height', __( 'Logo height (px)', 'shopglut' ), 40 ),
		$sg_field( 'number', 'logo_width', __( 'Logo width (px, 0 = automatic)', 'shopglut' ), 0 ),
		$sg_select( 'logo_fit', __( 'How a logo fills that size', 'shopglut' ), 'contain', array( 'contain' => __( 'Fit inside', 'shopglut' ), 'cover' => __( 'Cover and crop', 'shopglut' ), 'fill' => __( 'Stretch', 'shopglut' ), 'none' => __( 'Original size, cropped', 'shopglut' ) ) ),
		$sg_select( 'logo_align', __( 'Alignment', 'shopglut' ), 'left', array( 'left' => __( 'Start', 'shopglut' ), 'center' => __( 'Center', 'shopglut' ), 'right' => __( 'End', 'shopglut' ) ) ),
		$sg_field( 'text', 'default_logo', __( 'Picture address for brands without a logo', 'shopglut' ) ),
		$sg_field( 'switcher', 'brand_tab', __( 'A "Brand" tab on product pages', 'shopglut' ), 0 ),
		$sg_field( 'text', 'brand_tab_title', __( 'Brand tab title', 'shopglut' ), 'Brand' ),
		$sg_field( 'switcher', 'breadcrumb', __( 'Add the brand to the product breadcrumb', 'shopglut' ), 0 ),
	),
) );

ShopGlut_Schema::createSection( $SHOPGLUT_BRANDS_OPTIONS, array(
	'title'  => __( 'Shop cards', 'shopglut' ),
	'fields' => array(
		$sg_field( 'switcher', 'show_loop', __( 'Show the brand on shop cards', 'shopglut' ), 0 ),
		$sg_select( 'loop_position', __( 'Place on shop cards', 'shopglut' ), 'above_title', array(
			'above_image'  => __( 'Above the picture', 'shopglut' ),
			'above_title'  => __( 'Above the title', 'shopglut' ),
			'under_title'  => __( 'Under the title', 'shopglut' ),
			'under_rating' => __( 'Under the rating', 'shopglut' ),
			'under_price'  => __( 'Under the price', 'shopglut' ),
			'above_cart'   => __( 'Above the button', 'shopglut' ),
			'under_card'   => __( 'Under the button', 'shopglut' ),
		) ),
		$sg_select( 'loop_display', __( 'Show it on cards as', 'shopglut' ), 'name', $sg_show ),
		$sg_field( 'switcher', 'loop_link', __( 'Link the brand on cards to its page', 'shopglut' ), 0 ),
	),
) );

ShopGlut_Schema::createSection( $SHOPGLUT_BRANDS_OPTIONS, array(
	'title'  => __( 'Brand pages', 'shopglut' ),
	'fields' => array(
		$sg_field( 'switcher', 'archive_header', __( 'Show banner, logo and website on brand pages', 'shopglut' ), 1 ),
		$sg_select( 'header_position', __( 'Place of the banner and logo', 'shopglut' ), 'before', $sg_places ),
		$sg_select( 'desc_position', __( 'Place of the description', 'shopglut' ), 'before', $sg_places ),
		$sg_field( 'text', 'url_text', __( 'Website link text', 'shopglut' ), '', array( 'desc' => __( 'Empty: "Brand website".', 'shopglut' ) ) ),
		$sg_field( 'switcher', 'url_new_tab', __( 'Open brand websites in a new tab', 'shopglut' ), 1 ),
		$sg_select( 'brands_page', __( 'Your brands page (linked in breadcrumbs)', 'shopglut' ), '', $sg_pages ),
	),
) );

ShopGlut_Schema::createSection( $SHOPGLUT_BRANDS_OPTIONS, array(
	'title'  => __( 'Carousels', 'shopglut' ),
	'fields' => array(
		$sg_field( 'number', 'car_autoplay', __( 'Move by themselves every … seconds (0 = off)', 'shopglut' ), 0 ),
		$sg_field( 'switcher', 'car_pause', __( 'Stop while the visitor is on it', 'shopglut' ), 1 ),
		$sg_field( 'switcher', 'car_arrows', __( 'Arrows', 'shopglut' ), 1 ),
		$sg_field( 'switcher', 'car_dots', __( 'Dots', 'shopglut' ), 0 ),
		$sg_field( 'number', 'car_scroll', __( 'Brands or products per step (0 = a full row)', 'shopglut' ), 0 ),
		$sg_field( 'switcher', 'car_loop', __( 'Start again after the last one', 'shopglut' ), 1 ),
		$sg_field( 'number', 'car_speed', __( 'Change speed (ms)', 'shopglut' ), 500 ),
		$sg_select( 'car_effect', __( 'Effect', 'shopglut' ), 'slide', array( 'slide' => __( 'Slide', 'shopglut' ), 'fade' => __( 'Fade', 'shopglut' ) ) ),
		$sg_select( 'car_easing', __( 'Easing of the slide', 'shopglut' ), 'ease', array( 'ease' => 'Ease', 'linear' => 'Linear', 'ease-in' => 'Ease in', 'ease-out' => 'Ease out', 'ease-in-out' => 'Ease in-out' ) ),
		$sg_field( 'switcher', 'car_rtl', __( 'Right to left', 'shopglut' ), 0 ),
	),
) );

ShopGlut_Schema::createSection( $SHOPGLUT_BRANDS_OPTIONS, array(
	'title'  => __( 'Look and speed', 'shopglut' ),
	'fields' => array(
		$sg_field( 'switcher', 'grayscale', __( 'Grey logos, in color on hover', 'shopglut' ), 0 ),
		$sg_field( 'textarea', 'custom_css', __( 'Extra CSS for brands', 'shopglut' ) ),
		$sg_field( 'switcher', 'cache', __( 'Remember brand lists for faster pages', 'shopglut' ), 0, array( 'desc' => __( 'Cleared by itself when brands or products change; also with the button in the Brands tab above.', 'shopglut' ) ) ),
		$sg_field( 'content', 'note', __( 'Shortcodes', 'shopglut' ), '', array( 'content' => '<code>[shopglut_brands]</code> <code>[shopglut_brand_list]</code> <code>[shopglut_brand_products brand="slug"]</code> <code>[shopglut_product_brand]</code> <code>[shopglut_brand_info brand="slug"]</code>' ) ),
	),
) );
