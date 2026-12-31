<?php
/**
 * Settings of Quick View: only what belongs to the store. The popup, its button, texts and behavior are in the
 * Customize screen of a template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
$shopglut_qv_options = 'shopglut_quick_view_options';
ShopGlut_Schema::createOptions( $shopglut_qv_options, array( 'menu_slug' => $shopglut_qv_options, 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection(
	$shopglut_qv_options,
	array(
		'title'  => __( 'General', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => sprintf(
					/* translators: %s: link to the Templates tab. */
					__( 'To change the popup, its button and where the button shows, open %s and click Customize on a template.', 'shopglut' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-quick-view&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
				),
			),
			array(
				'id'      => 'history',
				'type'    => 'switcher',
				'title'   => __( 'The browser\'s Back button closes the popup', 'shopglut' ),
				'desc'    => __( 'The address bar then follows the popup while it is open.', 'shopglut' ),
				'default' => 0,
			),
		),
	)
);
ShopGlut_Schema::createSection(
	$shopglut_qv_options,
	array(
		'title'  => __( 'Button on any page', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'content',
				'content' => '<p>' . esc_html__( 'Use the Quick View block, or this shortcode with a product ID. The label is optional.', 'shopglut' ) . '</p><p><code>[shopglut_quick_view id="12" label=""]</code></p>',
			),
		),
	)
);
