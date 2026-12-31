<?php
/**
 * File Preview: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array( 'type_*', 'doc_service', 'load_timeout', 'pdf_page_limit' ),
	'look'     => array( 'list_look', 'open_mode', 'gallery_look', 'button_look', 'icons', 'sizes', 'height', 'popup_width', 'accent', 'button_text_color', 'radius' ),
	'colors'   => array( 'accent' => 'accent', 'on' => 'button_text_color', 'radius' => 'radius' ),
	'pages'    => 'product',
	'focus'    => '.sgfp',
	'width'    => 760,
	'titles'   => array( __( 'Style', 'shopglut' ) => __( 'Custom CSS', 'shopglut' ), __( 'Viewer', 'shopglut' ) => __( 'Viewer', 'shopglut' ) ),
	'variants' => array(
		'classic' => array( __( 'List with the viewer under it', 'shopglut' ), array() ),
		'cards' => array( __( 'Cards that open a popup', 'shopglut' ), array( 'list_look' => 'cards', 'gallery_look' => 'left', 'button_look' => 'outline', 'height' => 420, 'open_mode' => 'modal' ) ),
		'pills' => array( __( 'Small buttons with the viewer', 'shopglut' ), array( 'list_look' => 'pills', 'gallery_look' => 'dots', 'button_look' => 'block', 'height' => 420 ) ),
		'hero' => array( __( 'Viewer first', 'shopglut' ), array( 'list_look' => 'hero', 'gallery_look' => 'below', 'button_look' => 'solid', 'height' => 420 ) ),
		'sidebar' => array( __( 'Files beside the viewer', 'shopglut' ), array( 'list_look' => 'sidebar', 'gallery_look' => 'left', 'button_look' => 'outline', 'height' => 420 ) ),
		'lines' => array( __( 'Lines that open a popup', 'shopglut' ), array( 'list_look' => 'lines', 'gallery_look' => 'grid', 'button_look' => 'link', 'height' => 420, 'open_mode' => 'modal' ) ),
		'tiles' => array( __( 'Tiles that open a popup', 'shopglut' ), array( 'list_look' => 'tiles', 'gallery_look' => 'right', 'button_look' => 'icon', 'height' => 420, 'open_mode' => 'modal' ) ),
		'list' => array( __( 'List that opens a popup', 'shopglut' ), array( 'list_look' => 'classic', 'gallery_look' => 'right', 'button_look' => 'solid', 'height' => 420, 'open_mode' => 'modal' ) ),
		'tilesin' => array( __( 'Tiles with the viewer', 'shopglut' ), array( 'list_look' => 'tiles', 'gallery_look' => 'dots', 'button_look' => 'block', 'height' => 420 ) ),
	),
	'map'      => array(
		1 => 'classic', 2 => 'list', 3 => 'cards', 4 => 'sidebar', 5 => 'lines',
		6 => 'tiles', 7 => 'pills', 8 => 'list', 9 => 'tiles', 10 => 'cards',
		11 => 'list', 12 => 'lines', 13 => 'lines', 14 => 'tilesin', 15 => 'list',
		16 => 'cards', 17 => 'tiles', 18 => 'lines', 19 => 'hero', 20 => 'list',
		21 => 'sidebar', 22 => 'pills', 23 => 'lines', 24 => 'tiles', 25 => 'list',
		26 => 'cards', 27 => 'lines', 28 => 'sidebar', 29 => 'list', 30 => 'tilesin',
		31 => 'hero', 32 => 'lines', 33 => 'tiles', 34 => 'list', 35 => 'cards',
	),
	'demo'     => static function ( $m ) {
		return $m->demo();
	},
);
