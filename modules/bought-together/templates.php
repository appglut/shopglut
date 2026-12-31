<?php
/**
 * Bought Together: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array( 'source', 'rules', 'rules_all', 'fallback_category', 'exclude_ids', 'exclude_categories', 'roles', 'pro_random' ),
	'look'     => array( 'layout', 'images_row', 'show_thumbnail', 'list_thumbnail', 'show_price', 'show_description', 'badge', 'color_heading', 'color_price', 'color_button', 'color_badge' ),
	'colors'   => array( 'accent' => 'color_button' ),
	'pages'    => 'product',
	'focus'    => '.sg-fbt',
	'width'    => 760,
	'variants' => array(
		'list' => array( __( 'List with a row of pictures', 'shopglut' ), array() ),
		'plain' => array( __( 'Simple list', 'shopglut' ), array( 'images_row' => 0 ) ),
		'row' => array( __( 'Row of pictures over a short list', 'shopglut' ), array( 'list_thumbnail' => 0 ) ),
		'compact' => array( __( 'Compact list', 'shopglut' ), array( 'layout' => 'compact' ) ),
		'grid' => array( __( 'Product cards', 'shopglut' ), array( 'layout' => 'grid' ) ),
		'carousel' => array( __( 'Cards to slide', 'shopglut' ), array( 'layout' => 'carousel' ) ),
		'split' => array( __( 'List with the total beside it', 'shopglut' ), array( 'layout' => 'split' ) ),
		'table' => array( __( 'Table lines', 'shopglut' ), array( 'layout' => 'table' ) ),
		'wordy' => array( __( 'List with descriptions', 'shopglut' ), array( 'images_row' => 0, 'show_description' => 1 ) ),
		'splitwordy' => array( __( 'Descriptions, with the total beside them', 'shopglut' ), array( 'layout' => 'split', 'show_description' => 1 ) ),
	),
	'map'      => array(
		1 => 'list', 2 => 'split', 3 => 'grid', 4 => 'row', 5 => 'table', 6 => 'plain', 7 => 'carousel', 8 => 'grid',
		9 => 'row', 10 => 'grid', 11 => 'compact', 12 => 'split', 13 => 'table', 14 => 'carousel', 15 => 'wordy', 16
		=> 'grid', 17 => 'row', 18 => 'split', 19 => 'carousel', 20 => 'table', 21 => 'grid', 22 => 'split', 23 =>
		'list', 24 => 'carousel', 25 => 'table', 26 => 'row', 27 => 'wordy', 28 => 'split', 29 => 'grid', 30 =>
		'carousel', 31 => 'table', 32 => 'compact', 33 => 'row', 34 => 'splitwordy', 35 => 'grid'
	),
	'demo'     => static function ( $m ) {
		$box = new ShopGlut_Bought_Together_Box( $m );
		ob_start();
		$box->box( ShopGlut_Kit::sample( 1 ), array( ShopGlut_Kit::sample( 2 ), ShopGlut_Kit::sample( 3 ) ) );
		return ob_get_clean();
	},
);
