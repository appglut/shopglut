<?php
/**
 * Settings of Product Table: only what belongs to no template. The columns, products, look and places of a table are in
 * the Customize screen of a template (includes/class-fields.php).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
$shopglut_table_options = 'shopglut_product_table_options';
ShopGlut_Schema::createOptions( $shopglut_table_options, array( 'menu_slug' => $shopglut_table_options, 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection(
	$shopglut_table_options,
	array(
		'title'  => __( 'General', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => sprintf(
					/* translators: %s: link to the Templates tab. */
					__( 'To change the columns, products, look and places of your tables, open %s and click Customize on a template.', 'shopglut' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-product-table&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
				),
			),
			array(
				'type'     => 'callback',
				'function' => array( 'ShopGlut_Product_Table_Admin', 'panel' ),
			),
		),
	)
);
