<?php
/**
 * Store Locator: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array( 'stores', 'help', 'pro_*' ),
	'look'     => array( 'layout', 'item_style', 'photo_place', 'bar_style', 'link_style', 'map_tone', 'map_height', 'pin_color' ),
	'colors'   => array( 'accent' => 'pin_color' ),
	'pages'    => 'content:[shopglut_stores',
	'focus'    => '.sg-stores',
	'width'    => 1060,
	'titles'   => array( __( 'Settings', 'shopglut' ) => __( 'Texts, search and map', 'shopglut' ) ),
	'variants' => array(
		'classic'  => array( __( 'List beside the map', 'shopglut' ), array() ),
		'lines'    => array( __( 'Plain list beside the map', 'shopglut' ), array( 'item_style' => 'lines', 'photo_place' => 'left' ) ),
		'filled'   => array( __( 'Filled cards beside the map', 'shopglut' ), array( 'item_style' => 'filled', 'photo_place' => 'left', 'link_style' => 'button' ) ),
		'overlay'  => array( __( 'List over a large map', 'shopglut' ), array( 'layout' => 'overlay', 'item_style' => 'lines', 'map_height' => 540 ) ),
		'overcard' => array( __( 'Cards over a large map', 'shopglut' ), array( 'layout' => 'overlay', 'item_style' => 'filled', 'photo_place' => 'left', 'map_height' => 540, 'link_style' => 'button' ) ),
		'left'     => array( __( 'Map on the left', 'shopglut' ), array( 'layout' => 'left', 'photo_place' => 'left' ) ),
		'leftband' => array( __( 'Map on the left, search in a colored band', 'shopglut' ), array( 'layout' => 'left', 'item_style' => 'filled', 'bar_style' => 'band' ) ),
		'tiles'    => array( __( 'Map above photo cards', 'shopglut' ), array( 'layout' => 'above', 'item_style' => 'tiles', 'photo_place' => 'top', 'map_height' => 300 ) ),
		'tilebtn'  => array( __( 'Search band, map and photo cards', 'shopglut' ), array( 'layout' => 'above', 'item_style' => 'tiles', 'photo_place' => 'top', 'map_height' => 280, 'bar_style' => 'band', 'link_style' => 'button' ) ),
		'below'    => array( __( 'Photo cards above the map', 'shopglut' ), array( 'layout' => 'below', 'item_style' => 'tiles', 'photo_place' => 'top', 'map_height' => 300, 'link_style' => 'outline' ) ),
		'compact'  => array( __( 'Short rows beside the map', 'shopglut' ), array( 'item_style' => 'compact' ) ),
		'band'     => array( __( 'Search in a colored band', 'shopglut' ), array( 'bar_style' => 'band', 'photo_place' => 'left' ) ),
	),
	'map'      => array(
		1 => 'classic', 2 => 'lines', 3 => 'filled', 4 => 'overlay', 5 => 'left', 6 => 'tiles', 7 => 'filled', 8 => 'tilebtn',
		9 => 'leftband', 10 => 'overcard', 11 => 'compact', 12 => 'lines', 13 => 'below', 14 => 'overcard', 15 => 'band',
		16 => 'overlay', 17 => 'tiles', 18 => 'left', 19 => 'compact', 20 => 'tilebtn', 21 => 'filled', 22 => 'overcard',
		23 => 'lines', 24 => 'below', 25 => 'left', 26 => 'overcard', 27 => 'lines', 28 => 'band', 29 => 'tiles',
		30 => 'tilebtn', 31 => 'filled', 32 => 'compact', 33 => 'overlay', 34 => 'overcard', 35 => 'leftband',
	),
	'extra'    => array(
		4 => array( 'map_tone' => 'dark' ), 18 => array( 'map_tone' => 'dark' ), 19 => array( 'map_tone' => 'dark' ), 25 => array( 'map_tone' => 'dark' ), 28 => array( 'map_tone' => 'dark' ), 31 => array( 'map_tone' => 'dark' ), 34 => array( 'map_tone' => 'dark' ),
		3 => array( 'map_tone' => 'gray' ), 5 => array( 'map_tone' => 'gray' ), 32 => array( 'map_tone' => 'gray' ), 35 => array( 'map_tone' => 'gray' ),
		8 => array( 'map_tone' => 'soft' ), 13 => array( 'map_tone' => 'soft' ), 21 => array( 'map_tone' => 'soft' ), 27 => array( 'map_tone' => 'soft' ),
	),
	'demo'     => static function ( $m ) {
		return $m->demo();
	},
);
