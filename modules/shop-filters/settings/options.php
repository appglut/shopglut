<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_SHOP_FILTERS_OPTIONS = 'shopglut_shop_filters_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_SHOP_FILTERS_OPTIONS, array( 'menu_slug' => 'shopglut_shop_filters_options', 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection( $SHOPGLUT_SHOP_FILTERS_OPTIONS, array(
	'title'  => __( 'Settings', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'ajax', 'type' => 'switcher', 'title' => __( 'Update the products without reloading the page', 'shopglut' ), 'default' => 1, 'desc' => __( 'Works with the standard WooCommerce product list. Where it cannot find that list, the page loads as usual.', 'shopglut' ) ),
		array( 'id' => 'live_counts', 'type' => 'switcher', 'title' => __( 'Counts follow the filtered results', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'hide_empty', 'type' => 'switcher', 'title' => __( 'Hide choices with no results (with the setting above)', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'long_list', 'type' => 'number', 'title' => __( 'Choices shown before "Show more" and a search box (0 = all)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'sku', 'type' => 'switcher', 'title' => __( 'The search box also finds SKUs', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'load_more', 'type' => 'select', 'title' => __( 'Next products', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'Page numbers', 'shopglut' ), 'button' => __( 'Load more button', 'shopglut' ), 'scroll' => __( 'Load while scrolling', 'shopglut' ) ) ),
		array( 'id' => 'scroll_top', 'type' => 'switcher', 'title' => __( 'Scroll to the products after filtering', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'drawer', 'type' => 'switcher', 'title' => __( 'On phones, open filters as a drawer from a button', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'horizontal', 'type' => 'switcher', 'title' => __( 'Lay the filters out side by side', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'steps', 'type' => 'switcher', 'title' => __( 'Step by step: one filter at a time', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'suggest', 'type' => 'switcher', 'title' => __( 'Suggest products while typing in the search box', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'save_searches', 'type' => 'switcher', 'title' => __( 'Let shoppers save searches (kept in their browser)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'variation_stock', 'type' => 'switcher', 'title' => __( 'Hide variable products whose chosen variation is sold out', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'variation_link', 'type' => 'switcher', 'title' => __( 'Open variable products with the filtered choice selected', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'canonical', 'type' => 'switcher', 'title' => __( 'Point filtered pages to the unfiltered address (canonical)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'schema', 'type' => 'switcher', 'title' => __( 'Add a product list for search engines (structured data)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'term_order', 'type' => 'select', 'title' => __( 'Order of the choices', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'As in WordPress', 'shopglut' ), 'name' => __( 'By name', 'shopglut' ), 'count' => __( 'Most products first', 'shopglut' ) ) ),
		array( 'id' => 'loader', 'type' => 'text', 'title' => __( 'Own loading picture (address)', 'shopglut' ), 'desc' => sprintf( /* translators: %s: link. */ __( 'Automatic setup, duplicate and earlier versions: %s', 'shopglut' ), '<a href="' . esc_url( ShopGlut_Admin::tab_url( 'shop-filters', 'tools' ) ) . '">' . esc_html__( 'Filter tools', 'shopglut' ) . '</a>' ) ),
		array( 'id' => 'css', 'type' => 'textarea', 'title' => __( 'Custom CSS', 'shopglut' ) ),
		array( 'id' => 'noindex', 'type' => 'switcher', 'title' => __( 'Ask search engines not to list filtered pages', 'shopglut' ), 'default' => 1 ),
	),
) );
