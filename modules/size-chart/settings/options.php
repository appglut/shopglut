<?php
/**
 * Settings of Size Chart: only what belongs to the store. The size charts themselves, their look and their place are
 * in the Customize screen of a template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
$shopglut_size_options = 'shopglut_size_chart_options';
ShopGlut_Schema::createOptions( $shopglut_size_options, array( 'menu_slug' => $shopglut_size_options, 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection(
	$shopglut_size_options,
	array(
		'id'     => 'general',
		'title'  => __( 'General', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => sprintf(
					/* translators: %s: link to the Templates tab. */
					__( 'To add size charts, or change their numbers, products and look, open %s and click Customize on a template.', 'shopglut' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-size-chart&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
				),
			),
			array(
				'id'      => 'cache_hours',
				'type'    => 'number',
				'title'   => __( 'Remember which charts match a product', 'shopglut' ),
				'desc'    => __( 'For stores with many charts and products. 0 = off. Saving a chart or a product starts again.', 'shopglut' ),
				'unit'    => __( 'hours', 'shopglut' ),
				'min'     => 0,
				'default' => 0,
			),
		),
	)
);
ShopGlut_Schema::createSection(
	$shopglut_size_options,
	array(
		'id'     => 'transfer',
		'title'  => __( 'Import and export', 'shopglut' ),
		'fields' => array(
			array(
				'type'     => 'callback',
				'function' => array( 'ShopGlut_Size_Chart_Admin', 'panel' ),
			),
		),
	)
);
