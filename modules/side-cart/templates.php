<?php
/**
 * Side Cart: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array( 'enable-mini-cart', 'skip-cart-page', 'hide-on-cart', 'hide-on-checkout', 'hide-on-ids', 'pro_rewards' ),
	'look'     => array( 'layout', 'item-style', 'header-style', 'cart-position', 'cart-width', 'animation-style', 'show-product-images', 'product-thumbnail-size', 'product-thumbnail-shape', 'primary-color', 'background-color', 'text-color', 'border-color', 'button-hover-color', 'floating-icon-size', 'floating-icon-bg-color', 'floating-icon-color', 'floating-icon-badge-color', 'floating-icon-badge-text-color', 'sidebar-header-bg', 'sidebar-header-text', 'cart-item-border', 'cart-item-hover-bg', 'remove-button-color', 'checkout-button-bg', 'checkout-button-text' ),
	'colors'   => array( 'bg' => array( 'background-color' ), 'ink' => array( 'text-color', 'remove-button-color' ), 'accent' => array( 'primary-color', 'button-hover-color', 'floating-icon-bg-color', 'sidebar-header-bg', 'checkout-button-bg' ), 'on' => array( 'checkout-button-text', 'sidebar-header-text', 'floating-icon-color' ), 'line' => array( 'border-color', 'cart-item-border' ), 'soft' => array( 'cart-item-hover-bg' ) ),
	'pages'    => 'shop',
	'focus'    => '.shopglut-floating-cart, .shopglut-menu-cart',
	'width'    => 1200,
	'titles'   => array( __( 'Settings', 'shopglut' ) => __( 'Behavior', 'shopglut' ), __( 'General', 'shopglut' ) => __( 'Behavior and texts', 'shopglut' ) ),
	'variants' => array(
		'drawer' => array( __( 'Drawer from the side', 'shopglut' ), array() ),
		'lines' => array( __( 'Drawer with lines', 'shopglut' ), array( 'layout' => 'drawer', 'item-style' => 'lines', 'header-style' => 'plain' ) ),
		'compact' => array( __( 'Drawer with small rows', 'shopglut' ), array( 'layout' => 'drawer', 'item-style' => 'compact', 'header-style' => 'filled' ) ),
		'tint' => array( __( 'Drawer with tinted blocks', 'shopglut' ), array( 'layout' => 'drawer', 'item-style' => 'tint', 'header-style' => 'center' ) ),
		'popup' => array( __( 'Window in the middle', 'shopglut' ), array( 'layout' => 'popup', 'item-style' => 'lines', 'header-style' => 'plain' ) ),
		'popcards' => array( __( 'Window with cards', 'shopglut' ), array( 'layout' => 'popup', 'item-style' => 'cards', 'header-style' => 'filled' ) ),
		'float' => array( __( 'Drawer clear of the edges', 'shopglut' ), array( 'layout' => 'floating', 'item-style' => 'cards', 'header-style' => 'plain' ) ),
		'floatfill' => array( __( 'Drawer clear of the edges, with small rows', 'shopglut' ), array( 'layout' => 'floating', 'item-style' => 'compact', 'header-style' => 'filled' ) ),
		'left' => array( __( 'Drawer from the left', 'shopglut' ), array( 'layout' => 'drawer', 'item-style' => 'lines', 'header-style' => 'filled', 'cart-position' => 'left' ) ),
		'round' => array( __( 'Drawer with round pictures', 'shopglut' ), array( 'layout' => 'drawer', 'item-style' => 'lines', 'header-style' => 'center', 'product-thumbnail-shape' => 'circle' ) ),
	),
	'map'      => array(
		1 => 'drawer', 2 => 'lines', 3 => 'tint', 4 => 'compact', 5 => 'popup',
		6 => 'float', 7 => 'drawer', 8 => 'floatfill', 9 => 'popcards', 10 => 'float',
		11 => 'lines', 12 => 'left', 13 => 'round', 14 => 'popcards', 15 => 'lines',
		16 => 'float', 17 => 'popup', 18 => 'lines', 19 => 'floatfill', 20 => 'popcards',
		21 => 'drawer', 22 => 'round', 23 => 'popup', 24 => 'tint', 25 => 'compact',
		26 => 'float', 27 => 'lines', 28 => 'compact', 29 => 'popup', 30 => 'popcards',
		31 => 'drawer', 32 => 'popup', 33 => 'tint', 34 => 'left', 35 => 'float',
	),
	'demo'     => static function () {
		return ( new ShopGlut_Side_Cart() )->demo();
	},
);
