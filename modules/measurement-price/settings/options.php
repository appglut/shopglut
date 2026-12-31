<?php
/**
 * Settings of Measurement Price: only what belongs to the store. The calculators and their look are in the Customize
 * screen of a template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
$shopglut_measure_options = 'shopglut_measurement_price_options';
ShopGlut_Schema::createOptions( $shopglut_measure_options, array( 'menu_slug' => $shopglut_measure_options, 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection(
	$shopglut_measure_options,
	array(
		'title'  => __( 'General', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => sprintf(
					/* translators: %s: link to the Templates tab. */
					__( 'To choose the products sold by measurement, their units, packs and price rules, and the look of the calculator, open %s and click Customize on a template.', 'shopglut' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-measurement-price&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
				),
			),
			array( 'id' => 'default_waste', 'type' => 'number', 'title' => __( 'Waste (%) where a calculator leaves it empty', 'shopglut' ), 'default' => 0, 'min' => 0, 'max' => 100 ),
			array( 'id' => 'unit_names', 'type' => 'textarea', 'title' => __( 'Own unit names', 'shopglut' ), 'default' => '', 'desc' => __( 'One per line: unit as shown = your name. Lengths and area units are separate, e.g. m = metre and m² = sq. metre', 'shopglut' ) ),
		),
	)
);
ShopGlut_Schema::createSection(
	$shopglut_measure_options,
	array(
		'title'  => __( 'Products and shortcode', 'shopglut' ),
		'fields' => array(
			array(
				'type'     => 'callback',
				'function' => array( 'ShopGlut_Measure_More', 'panel' ),
			),
		),
	)
);
