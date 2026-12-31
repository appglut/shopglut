<?php
/**
 * Settings of Product Tabs: only what belongs to the store. Everything about the tabs themselves (names, order,
 * content, look, behavior) is in the Customize screen of a template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
$shopglut_tabs_options = 'shopglut_product_tabs_options';
ShopGlut_Schema::createOptions( $shopglut_tabs_options, array( 'menu_slug' => $shopglut_tabs_options, 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection(
	$shopglut_tabs_options,
	array(
		'title'  => __( 'General', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => sprintf(
					/* translators: %s: link to the Templates tab. */
					__( 'To add tabs, or change their names, order and look, open %s and click Customize on a template.', 'shopglut' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-product-tabs&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
				),
			),
			array(
				'id'      => 'variation_tabs',
				'type'    => 'switcher',
				'title'   => __( 'One tab per variation', 'shopglut' ),
				'desc'    => __( 'For variations that have a description. Their place is then set in the list of tabs.', 'shopglut' ),
				'default' => 0,
			),
		),
	)
);
ShopGlut_Schema::createSection(
	$shopglut_tabs_options,
	array(
		'title'  => __( 'Import and export', 'shopglut' ),
		'fields' => array(
			array(
				'type'     => 'callback',
				'function' => array( 'ShopGlut_Product_Tabs_Tools', 'panel' ),
			),
		),
	)
);
