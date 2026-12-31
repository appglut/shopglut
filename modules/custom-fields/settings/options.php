<?php
/**
 * Settings of Custom Fields: only what belongs to the store. The field groups, their places and their look are in the
 * Customize screen of a template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
$shopglut_fields_options = 'shopglut_custom_fields_options';
ShopGlut_Schema::createOptions( $shopglut_fields_options, array( 'menu_slug' => $shopglut_fields_options, 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection(
	$shopglut_fields_options,
	array(
		'title'  => __( 'General', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => sprintf(
					/* translators: %s: link to the Templates tab. */
					__( 'To add fields, or change where they show and how they look, open %s and click Customize on a template.', 'shopglut' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-custom-fields&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
				),
			),
		),
	)
);
ShopGlut_Schema::createSection(
	$shopglut_fields_options,
	array(
		'title'  => __( 'Import and export', 'shopglut' ),
		'fields' => array(
			array(
				'type'     => 'callback',
				'function' => array( 'ShopGlut_Field_Builder', 'panel' ),
			),
		),
	)
);
