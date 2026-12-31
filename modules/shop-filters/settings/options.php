<?php
/**
 * Settings of Shop Filters: only what belongs to the store. The filters, their look and how they work are in the
 * Customize screen of a template (frontend/class-shopglut-filters-fields.php).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
$shopglut_filter_options = 'shopglut_shop_filters_options';
ShopGlut_Schema::createOptions( $shopglut_filter_options, array( 'menu_slug' => $shopglut_filter_options, 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection(
	$shopglut_filter_options,
	array(
		'title'  => __( 'General', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => sprintf(
					/* translators: %s: link to the Templates tab. */
					__( 'To choose the filters, and how they look and work, open %s and click Customize on a template.', 'shopglut' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-shop-filters&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
				),
			),
			array(
				'type'     => 'callback',
				'function' => array( 'ShopGlut_Filters_Tools', 'panel' ),
			),
		),
	)
);
ShopGlut_Schema::createSection(
	$shopglut_filter_options,
	array(
		'title'  => __( 'Search engines', 'shopglut' ),
		'fields' => array(
			array( 'id' => 'noindex', 'type' => 'switcher', 'title' => __( 'Ask search engines not to list filtered pages', 'shopglut' ), 'default' => 1 ),
			array( 'id' => 'canonical', 'type' => 'switcher', 'title' => __( 'Point filtered pages to the unfiltered address (canonical)', 'shopglut' ), 'default' => 0 ),
			array( 'id' => 'schema', 'type' => 'switcher', 'title' => __( 'Add a product list for search engines (structured data)', 'shopglut' ), 'default' => 0 ),
		),
	)
);
ShopGlut_Schema::createSection(
	$shopglut_filter_options,
	array(
		'title'  => __( 'Shortcodes', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'content',
				'content' => '<p>' . esc_html__( 'The filters show on your shop by themselves. These put them elsewhere; there is also a block, a widget and an Elementor widget.', 'shopglut' ) . '</p><p><code>[shopglut_filter]</code> ' . esc_html__( 'The filters of the template in use.', 'shopglut' ) . '</p><p><code>[shopglut_filtered_products per_page="12" columns="4"]</code> ' . esc_html__( 'Products that follow the filters, for a page of your own.', 'shopglut' ) . '</p>',
			),
		),
	)
);
