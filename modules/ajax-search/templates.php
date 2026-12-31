<?php
/**
 * Ajax Search: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array( 'min_chars', 'replace_form', 'theme_boxes', 'add_icon', 'menu_location', 'in_*', 'sku', 'content', 'terms', 'custom_fields', 'custom_types', 'logic', 'exact', 'plurals', 'spelling', 'synonyms', 'stop_words', 'orderby', 'weight_*', 'cache', 'results_page', 'hide_out', 'exclude_ids', 'exclude_cats', 'log', 'analytics', 'pro_gtin', 'pro_taxonomies', 'pro_variations', 'pro_files', 'pro_file_types', 'pro_user_roles', 'pro_only_*', 'pro_include_cats', 'pro_exclude_tags', 'pro_forms', 'pro_pins', 'pro_banners', 'pro_schedule' ),
	'look'     => array( 'layout', 'show_button', 'category_select', 'show_image', 'show_price', 'show_sku', 'show_desc', 'show_stock', 'show_sale', 'show_featured', 'show_rating', 'add_to_cart', 'details', 'box_style', 'results_style', 'preset', 'radius', 'shadow', 'font_size', 'image_size', 'row_space', 'results_min', 'results_height', 'max_width', 'color_bg', 'color_text', 'color_accent', 'color_hover', 'color_mark', 'color_border', 'color_input', 'color_button', 'color_button_text', 'color_overlay', 'pro_layout' ),
	'colors'   => array( 'bg' => 'color_bg', 'ink' => 'color_text', 'accent' => array( 'color_accent', 'color_button' ), 'on' => 'color_button_text', 'line' => 'color_border', 'soft' => 'color_input', 'radius' => 'radius' ),
	'pages'    => 'home',
	'focus'    => '.sg-search',
	'width'    => 620,
	'titles'   => array( __( 'Search box', 'shopglut' ) => __( 'Texts and phones', 'shopglut' ), __( 'Results', 'shopglut' ) => __( 'Groups and texts', 'shopglut' ) ),
	'variants' => array(
		'split' => array( __( 'Button beside the box and a list', 'shopglut' ), array() ),
		'joined' => array( __( 'Joined button and small rows', 'shopglut' ), array( 'box_style' => 'joined', 'results_style' => 'compact' ) ),
		'inside' => array( __( 'Button inside the box and a list', 'shopglut' ), array( 'box_style' => 'inside', 'results_style' => 'list' ) ),
		'line' => array( __( 'A line with small rows', 'shopglut' ), array( 'box_style' => 'line', 'results_style' => 'compact' ) ),
		'cards' => array( __( 'Joined button and product cards', 'shopglut' ), array( 'box_style' => 'joined', 'results_style' => 'cards', 'show_sku' => 0 ) ),
		'large' => array( __( 'Large pictures with stars', 'shopglut' ), array( 'box_style' => 'inside', 'results_style' => 'large', 'show_rating' => 1, 'show_sku' => 0 ) ),
		'shop' => array( __( 'List with add to cart buttons', 'shopglut' ), array( 'box_style' => 'split', 'results_style' => 'list', 'add_to_cart' => 1, 'show_sku' => 0 ) ),
		'text' => array( __( 'Names and prices without pictures', 'shopglut' ), array( 'box_style' => 'split', 'results_style' => 'list', 'show_image' => 0 ) ),
		'solo' => array( __( 'Box without a button', 'shopglut' ), array( 'box_style' => 'split', 'results_style' => 'list', 'show_button' => 0, 'show_sku' => 0 ) ),
		'insidecards' => array( __( 'Button inside the box and product cards', 'shopglut' ), array( 'box_style' => 'inside', 'results_style' => 'cards', 'show_sku' => 0 ) ),
	),
	'map'      => array(
		1 => 'split', 2 => 'joined', 3 => 'solo', 4 => 'inside', 5 => 'line',
		6 => 'cards', 7 => 'shop', 8 => 'large', 9 => 'insidecards', 10 => 'large',
		11 => 'text', 12 => 'joined', 13 => 'line', 14 => 'inside', 15 => 'cards',
		16 => 'insidecards', 17 => 'large', 18 => 'line', 19 => 'solo', 20 => 'joined',
		21 => 'shop', 22 => 'inside', 23 => 'text', 24 => 'cards', 25 => 'joined',
		26 => 'insidecards', 27 => 'line', 28 => 'shop', 29 => 'solo', 30 => 'large',
		31 => 'inside', 32 => 'text', 33 => 'cards', 34 => 'joined', 35 => 'insidecards',
	),
	'demo'     => static function ( $m ) {
		return $m->demo();
	},
);
