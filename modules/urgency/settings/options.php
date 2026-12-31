<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_URGENCY_OPTIONS = 'shopglut_urgency_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_URGENCY_OPTIONS, array( 'menu_slug' => 'shopglut_urgency_options', 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection( $SHOPGLUT_URGENCY_OPTIONS, array(
	'title'  => __( 'Settings', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'countdown', 'type' => 'switcher', 'title' => __( 'Countdown on products with a scheduled sale end', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'countdown_text', 'type' => 'text', 'title' => __( 'Countdown text', 'shopglut' ), 'default' => 'Sale ends in' ),
		array( 'id' => 'starting', 'type' => 'switcher', 'title' => __( 'Countdown to the start of a scheduled sale', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'starting_text', 'type' => 'text', 'title' => __( 'Sale start text', 'shopglut' ), 'default' => 'Sale starts in' ),
		array( 'id' => 'style', 'type' => 'select', 'title' => __( 'Countdown look', 'shopglut' ), 'options' => array( 'inline' => __( 'One line', 'shopglut' ), 'boxes' => __( 'Boxes', 'shopglut' ), 'round' => __( 'Circles', 'shopglut' ), 'dark' => __( 'Solid boxes', 'shopglut' ), 'big' => __( 'Big numbers', 'shopglut' ), 'flip' => __( 'Flip clock', 'shopglut' ), 'bar' => __( 'Filled strip', 'shopglut' ) ), 'default' => 'inline' ),
		array( 'id' => 'color', 'type' => 'color', 'title' => __( 'Countdown text color', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'box_color', 'type' => 'color', 'title' => __( 'Countdown box color', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'labels', 'type' => 'text', 'title' => __( 'Your own words for days, hours, min, sec', 'shopglut' ), 'default' => '', 'desc' => __( 'Four words separated by commas.', 'shopglut' ) ),
		array( 'id' => 'position', 'type' => 'select', 'title' => __( 'Place on the product page', 'shopglut' ), 'options' => array( 'under_title' => __( 'Under the title', 'shopglut' ), 'under_price' => __( 'Under the price', 'shopglut' ), 'before_form' => __( 'Above add to cart', 'shopglut' ), 'after_button' => __( 'Under add to cart', 'shopglut' ), 'after_meta' => __( 'Under the categories and SKU', 'shopglut' ) ), 'default' => 'under_price' ),
		array( 'id' => 'low_stock', 'type' => 'switcher', 'title' => __( 'Low stock message', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'low_stock_at', 'type' => 'number', 'title' => __( 'Show it when stock is at or below', 'shopglut' ), 'default' => 5 ),
		array( 'id' => 'low_stock_text', 'type' => 'text', 'title' => __( 'Low stock text', 'shopglut' ), 'default' => 'Only {stock} left in stock, order soon!' ),
		array( 'id' => 'stock_bar', 'type' => 'switcher', 'title' => __( 'Stock bar (sold against left, for products that track stock)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'bar_text', 'type' => 'text', 'title' => __( 'Stock bar text: {sold} {left} {percent} {goal}', 'shopglut' ), 'default' => 'Sold: {sold} · Left: {left}' ),
		array( 'id' => 'bar_levels', 'type' => 'switcher', 'title' => __( 'Stock bar changes color as it fills', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'loop_stock', 'type' => 'switcher', 'title' => __( 'Low stock message on shop cards', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'loop_countdown', 'type' => 'switcher', 'title' => __( 'Countdown on shop cards too', 'shopglut' ), 'desc' => __( 'For campaigns with their own deadline, add them in the Countdowns tab above.', 'shopglut' ), 'default' => 0 ),
	),
) );
