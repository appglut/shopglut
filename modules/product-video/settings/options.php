<?php
/**
 * Settings of Product Video: only what belongs to the store. Where the videos show, their look and how they play are in
 * the Customize screen of a template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
$shopglut_video_options = 'shopglut_product_video_options';
ShopGlut_Schema::createOptions( $shopglut_video_options, array( 'menu_slug' => $shopglut_video_options, 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection(
	$shopglut_video_options,
	array(
		'title'  => __( 'General', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => sprintf(
					/* translators: %s: link to the Templates tab. */
					__( 'To change where the videos show, their look and how they play, open %s and click Customize on a template.', 'shopglut' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-product-video&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
				),
			),
			array( 'id' => 'schema', 'type' => 'switcher', 'title' => __( 'Describe videos to search engines (VideoObject)', 'shopglut' ), 'default' => 1 ),
			array( 'id' => 'stats', 'type' => 'switcher', 'title' => __( 'Count views and plays (stored on this site, no cookie)', 'shopglut' ), 'default' => 0 ),
			array( 'id' => 'external_url', 'type' => 'switcher', 'title' => __( 'Use an external product\'s address as its video when it is a video', 'shopglut' ), 'default' => 0 ),
			array( 'id' => 'post_types', 'type' => 'text', 'title' => __( 'Featured video for these content types', 'shopglut' ), 'default' => '', 'desc' => __( 'For example: post, page. The video replaces the featured image on that entry\'s own page.', 'shopglut' ) ),
			array( 'id' => 'post_archives', 'type' => 'switcher', 'title' => __( 'Show those videos on blog and category pages too', 'shopglut' ), 'default' => 0 ),
		),
	)
);
ShopGlut_Schema::createSection(
	$shopglut_video_options,
	array(
		'title'  => __( 'Videos and import', 'shopglut' ),
		'fields' => array(
			array(
				'type'     => 'callback',
				'function' => array( 'ShopGlut_Product_Video_Stats', 'panel' ),
			),
		),
	)
);
