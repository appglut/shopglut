<?php
/**
 * Product Comparison: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array( 'max', 'same_category', 'page', 'pro_page', 'pro_count' ),
	'look'     => array( 'design', 'accent', 'highlight', 'only_differences', 'search' ),
	'colors'   => array( 'accent' => 'accent' ),
	'pages'    => 'shop',
	'focus'    => '.sgcmp-toggle',
	'width'    => 1100,
	'titles'   => array( __( 'Settings', 'shopglut' ) => __( 'Places, texts and behavior', 'shopglut' ) ),
	'variants' => array(
		'classic' => array( __( 'Window over the page', 'shopglut' ), array() ),
		'striped' => array( __( 'Striped rows', 'shopglut' ), array( 'design' => 'cmp-striped' ) ),
		'cards' => array( __( 'Cards side by side', 'shopglut' ), array( 'design' => 'cmp-cards' ) ),
		'sheet' => array( __( 'Sheet from the bottom', 'shopglut' ), array( 'design' => 'cmp-sheet' ) ),
		'drawer' => array( __( 'Drawer from the right', 'shopglut' ), array( 'design' => 'cmp-drawer' ) ),
		'full' => array( __( 'Full screen', 'shopglut' ), array( 'design' => 'cmp-full' ) ),
		'minimal' => array( __( 'Minimal lines', 'shopglut' ), array( 'design' => 'cmp-minimal' ) ),
		'boxed' => array( __( 'Boxed grid', 'shopglut' ), array( 'design' => 'cmp-boxed' ) ),
		'accent' => array( __( 'Colored header', 'shopglut' ), array( 'design' => 'cmp-accent' ) ),
	),
	'map'      => array(
		1 => 'classic', 2 => 'striped', 3 => 'cards', 4 => 'drawer', 5 => 'boxed', 6 => 'accent', 7 => 'striped', 8 =>
		'sheet', 9 => 'cards', 10 => 'classic', 11 => 'boxed', 12 => 'minimal', 13 => 'minimal', 14 => 'cards', 15 =>
		'accent', 16 => 'cards', 17 => 'accent', 18 => 'minimal', 19 => 'full', 20 => 'boxed', 21 => 'striped', 22 =>
		'cards', 23 => 'classic', 24 => 'drawer', 25 => 'boxed', 26 => 'accent', 27 => 'striped', 28 => 'full', 29 =>
		'classic', 30 => 'sheet', 31 => 'cards', 32 => 'minimal', 33 => 'striped', 34 => 'drawer', 35 => 'full'
	),
	'demo'     => static function ( $m ) {
		return $m->demo_window();
	},
);
