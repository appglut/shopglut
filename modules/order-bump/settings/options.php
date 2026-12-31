<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_ORDER_BUMP_OPTIONS = 'shopglut_order_bump_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_ORDER_BUMP_OPTIONS, array( 'menu_slug' => 'shopglut_order_bump_options', 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection( $SHOPGLUT_ORDER_BUMP_OPTIONS, array(
	'title'  => __( 'Settings', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'product_id', 'type' => 'number', 'title' => __( 'Quick offer: product ID', 'shopglut' ), 'default' => 0, 'desc' => __( 'Used only while there is no offer in the Order bumps tab above, which allow several offers with conditions.', 'shopglut' ) ),
		array( 'id' => 'discount', 'type' => 'number', 'title' => __( 'Discount on the offer (%)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'headline', 'type' => 'text', 'title' => __( 'Headline', 'shopglut' ), 'default' => 'Yes! Add this to my order' ),
		array( 'id' => 'text', 'type' => 'textarea', 'title' => __( 'Text', 'shopglut' ), 'default' => 'Only at checkout: get {product} for {price}.' ),
		array( 'id' => 'min_total', 'type' => 'number', 'title' => __( 'Show only when the cart is at least', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'position', 'type' => 'select', 'title' => __( 'Place on the checkout', 'shopglut' ), 'options' => array( 'before_submit' => __( 'Above "Place order"', 'shopglut' ), 'after_submit' => __( 'Under "Place order"', 'shopglut' ), 'before_payment' => __( 'Above the payment methods', 'shopglut' ), 'after_payment' => __( 'Under the payment area', 'shopglut' ), 'before_review' => __( 'Above the order summary', 'shopglut' ), 'after_customer' => __( 'Under the customer details', 'shopglut' ), 'before_billing' => __( 'Above the billing fields', 'shopglut' ), 'after_notes' => __( 'Under the order notes', 'shopglut' ), 'popup' => __( 'In a pop-up, once per visit', 'shopglut' ), 'shortcode' => __( 'Only [shopglut_order_bumps]', 'shopglut' ) ), 'default' => 'before_submit', 'desc' => __( 'Each offer may have its own place.', 'shopglut' ) ),
		array( 'id' => 'design', 'type' => 'select', 'title' => __( 'Design', 'shopglut' ), 'options' => array( 'dashed' => __( 'Dashed box', 'shopglut' ), 'card' => __( 'Card', 'shopglut' ), 'minimal' => __( 'Plain lines', 'shopglut' ), 'banner' => __( 'Heading bar', 'shopglut' ), 'picture' => __( 'Large picture', 'shopglut' ), 'compact' => __( 'One line', 'shopglut' ), 'button' => __( 'Button to add', 'shopglut' ) ), 'default' => 'dashed' ),
		array( 'id' => 'show_image', 'type' => 'switcher', 'title' => __( 'Product picture', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'show_price', 'type' => 'switcher', 'title' => __( 'Price line', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'limit', 'type' => 'number', 'title' => __( 'Most offers shown at once', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'border_color', 'type' => 'color', 'title' => __( 'Border color', 'shopglut' ), 'default' => '#d97706' ),
		array( 'id' => 'bg_color', 'type' => 'color', 'title' => __( 'Background color', 'shopglut' ), 'default' => '#fffbeb' ),
		array( 'id' => 'text_color', 'type' => 'color', 'title' => __( 'Text color', 'shopglut' ), 'default' => '#1d2327' ),
		array( 'id' => 'accent_color', 'type' => 'color', 'title' => __( 'Ribbon, price and tick color', 'shopglut' ), 'default' => '#d97706' ),
	),
) );
