<?php
/**
 * Header, Footer & Mega Menu module: build the header, the footer and the phone bar of the store without a page
 * builder, and turn menu items into mega menus.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

require_once SHOPGLUT_PATH . 'includes/class-shopglut-product-rules.php';
foreach ( array( 'parts', 'elements', 'menu', 'render' ) as $shopglut_file ) {
	require_once __DIR__ . '/includes/class-' . $shopglut_file . '.php';
}

/**
 * ShopGlut_Module_Header_Footer class.
 */
class ShopGlut_Module_Header_Footer extends ShopGlut_Module {

	/** @var ShopGlut_Site_Render */
	public $render;

	public function id() {
		return 'header-footer';
	}

	public function info() {
		return array(
			'title'        => __( 'Header, Footer & Mega Menu', 'shopglut' ),
			'description'  => __( 'Build the header, the footer and the phone bar of your store, with mega menus made for shops.', 'shopglut' ),
			'icon'         => 'faStore',
			'category'     => 'builders',
			'order'        => 65,
			'default_on'   => false,
			'post_type'    => ShopGlut_Site_Parts::POST_TYPE,
			'items_label'  => __( 'Headers & footers', 'shopglut' ),
			'features'     => array(
				__( 'Drag and drop headers and footers with a live preview, no page builder needed', 'shopglut' ),
				__( 'Works with classic and block themes, and keeps the colors of your ShopGlut theme', 'shopglut' ),
				__( 'Logo, menus, product search, account, wishlist, compare, cart, free delivery bar and more', 'shopglut' ),
				__( 'Mega menus with columns, category pictures or a row of products', 'shopglut' ),
				__( 'Sticky, transparent and shrinking headers, phone menu and phone bar', 'shopglut' ),
				__( 'Different headers and footers for the shop, products, cart, checkout and any page', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'Mega menus with tabs, brands, a banner or any content you build', 'shopglut' ),
				__( 'Another header when sticky, with its own logo', 'shopglut' ),
				__( 'Show by customer role, country, category and date', 'shopglut' ),
				__( 'All-categories menu with pictures and products', 'shopglut' ),
				__( 'Ten more header and footer designs', 'shopglut' ),
			),
		);
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	public function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'header-footer', $key, $default );
	}

	public function boot() {
		add_action( 'init', array( $this, 'register_type' ) );
		$this->render = new ShopGlut_Site_Render( $this );
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-starters.php';
			require_once $this->dir . 'includes/class-builder.php';
			require_once $this->dir . 'includes/class-menus-screen.php';
			new ShopGlut_Site_Builder( $this );
			new ShopGlut_Site_Menus_Screen( $this );
		}
	}

	public function register_type() {
		ShopGlut_Product_Rules::register_type( ShopGlut_Site_Parts::POST_TYPE, __( 'Headers & Footers', 'shopglut' ), __( 'Header or footer', 'shopglut' ), array( 'title', 'page-attributes' ) );
	}
}

return 'ShopGlut_Module_Header_Footer';
