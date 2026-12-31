<?php
/**
 * Order Bump: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array(),
	'look'     => array( 'design', 'show_image', 'show_price', 'border_color', 'bg_color', 'text_color', 'accent_color' ),
	'colors'   => array( 'line' => 'border_color', 'bg' => 'bg_color', 'ink' => 'text_color', 'accent' => 'accent_color' ),
	'pages'    => '',
	'focus'    => '',
	'width'    => 520,
	'titles'   => array( __( 'Settings', 'shopglut' ) => __( 'Places, texts and behavior', 'shopglut' ) ),
	'variants' => array(
		'dashed' => array( __( 'Dashed box', 'shopglut' ), array() ),
		'card' => array( __( 'Card', 'shopglut' ), array( 'design' => 'card' ) ),
		'minimal' => array( __( 'Plain lines', 'shopglut' ), array( 'design' => 'minimal' ) ),
		'banner' => array( __( 'Heading bar', 'shopglut' ), array( 'design' => 'banner' ) ),
		'picture' => array( __( 'Large picture', 'shopglut' ), array( 'design' => 'picture' ) ),
		'compact' => array( __( 'One line', 'shopglut' ), array( 'design' => 'compact' ) ),
		'button' => array( __( 'Button to add', 'shopglut' ), array( 'design' => 'button' ) ),
		'text' => array( __( 'Card without a picture', 'shopglut' ), array( 'design' => 'card', 'show_image' => 0 ) ),
	),
	'map'      => array(
		1 => 'dashed', 2 => 'card', 3 => 'compact', 4 => 'banner', 5 => 'picture', 6 => 'button', 7 => 'card', 8 =>
		'banner', 9 => 'button', 10 => 'picture', 11 => 'dashed', 12 => 'text', 13 => 'minimal', 14 => 'button', 15 =>
		'card', 16 => 'card', 17 => 'picture', 18 => 'banner', 19 => 'button', 20 => 'card', 21 => 'picture', 22 =>
		'button', 23 => 'card', 24 => 'compact', 25 => 'banner', 26 => 'button', 27 => 'card', 28 => 'compact', 29 =>
		'picture', 30 => 'banner', 31 => 'button', 32 => 'dashed', 33 => 'card', 34 => 'banner', 35 => 'picture'
	),
	'demo'     => static function ( $m ) {
		$box = new ShopGlut_Order_Bump_Checkout( $m );
		$box->assets();
		$offer = ShopGlut_Module_Order_Bump::clean_data( array( 'product' => 1, 'discount' => 25, 'headline' => __( 'Yes! Add this to my order', 'shopglut' ), 'text' => __( 'Only at checkout: get {product} for {price}.', 'shopglut' ), 'highlight' => __( 'One-time offer', 'shopglut' ) ) );
		return '<div class="sg-bumps">' . $box->box( -1, $offer, ShopGlut_Kit::sample( 2 ) ) . '</div>';
	},
);
