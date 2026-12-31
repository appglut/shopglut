<?php
/**
 * Settings of Brands: only what belongs to the store. How and where brands show is in the Customize screen of a
 * template (includes/class-fields.php).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
$sg_brand_options = 'shopglut_brands_options';
ShopGlut_Schema::createOptions( $sg_brand_options, array( 'menu_slug' => $sg_brand_options, 'show_bar_menu' => false ) );

$sg_brand_pages = array( '' => __( 'The one ShopGlut created, if any', 'shopglut' ) );
if ( is_admin() ) {
	foreach ( (array) get_pages() as $sg_brand_page ) {
		$sg_brand_pages[ $sg_brand_page->ID ] = $sg_brand_page->post_title;
	}
}

ShopGlut_Schema::createSection(
	$sg_brand_options,
	array(
		'title'  => __( 'General', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => sprintf(
					/* translators: %s: link to the Templates tab. */
					__( 'To change how and where brands show, open %s and click Customize on a template.', 'shopglut' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-brands&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
				),
			),
			array(
				'type'     => 'callback',
				'function' => array( 'ShopGlut_Brands_Admin', 'panel' ),
			),
			array(
				'id'      => 'brands_page',
				'type'    => 'select',
				'title'   => __( 'Your brands page (linked in breadcrumbs)', 'shopglut' ),
				'default' => '',
				'options' => $sg_brand_pages,
			),
			array(
				'id'      => 'cache',
				'type'    => 'switcher',
				'title'   => __( 'Remember brand lists for faster pages', 'shopglut' ),
				'desc'    => __( 'Cleared by itself when brands or products change; also with the button under the list of brands.', 'shopglut' ),
				'default' => 0,
			),
		),
	)
);

ShopGlut_Schema::createSection(
	$sg_brand_options,
	array(
		'title'  => __( 'Shortcodes', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'content',
				'content' => '<p>' . esc_html__( 'Put these on any page. They use the template you chose.', 'shopglut' ) . '</p><p><code>[shopglut_brands]</code> ' . esc_html__( 'Grid; add style="carousel" for a carousel.', 'shopglut' ) . '</p><p><code>[shopglut_brand_list]</code> ' . esc_html__( 'A–Z list.', 'shopglut' ) . '</p><p><code>[shopglut_brand_products brand="slug"]</code> ' . esc_html__( 'Products of a brand.', 'shopglut' ) . '</p><p><code>[shopglut_product_brand]</code> ' . esc_html__( 'Brand of a product.', 'shopglut' ) . '</p><p><code>[shopglut_brand_info brand="slug"]</code> ' . esc_html__( 'About a brand.', 'shopglut' ) . '</p>',
			),
		),
	)
);
