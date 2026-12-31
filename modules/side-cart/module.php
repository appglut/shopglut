<?php
/**
 * Side Cart: sliding mini cart with a floating cart button.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Side_Cart class.
 */
class ShopGlut_Module_Side_Cart extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	/**
	 * Module ID.
	 *
	 * @return string
	 */
	public function id() {
		return 'side-cart';
	}

	/**
	 * Module info.
	 *
	 * @return array
	 */
	public function info() {
		return array(
			'title'        => __( 'Side Cart', 'shopglut' ),
			'description'  => __( 'AJAX side cart that slides in on add to cart, with a floating cart button and quantity controls.', 'shopglut' ),
			'icon'         => 'faBagShopping',
			'category'     => 'cart',
			'layouts'      => true,
			'single_design' => true,
			'wide_cards'   => true,
			'layout_label' => __( 'Template', 'shopglut' ),
			'layouts_label' => __( 'Templates', 'shopglut' ),
			'order'        => 100,
			'features'     => array(
				__( 'Floating cart icon with item count', 'shopglut' ),
				__( 'Slide, fade or scale animation from left or right', 'shopglut' ),
				__( 'Auto-open on add to cart, +/- quantity, product images', 'shopglut' ),
				__( 'Menu cart item, shortcode and cart sharing by email', 'shopglut' ),
				__( '15 free templates with Preview and Customize, 20 more in Pro', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'Rewards the cart gives itself: discount, free shipping, free gift', 'shopglut' ),
				__( 'Save for later and a shipping calculator inside the cart', 'shopglut' ),
				__( 'Hand-picked suggestions and a suggestion slider', 'shopglut' ),
				__( 'Own cart icon and a note under the cart', 'shopglut' ),
			),
		);
	}

	/**
	 * Settings panel.
	 *
	 * @return array
	 */

	/**
	 * Front end: drawer, floating button, menu item, shortcodes and AJAX.
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		$this->kit()->boot();
		require_once $this->dir . 'frontend/class-shopglut-side-cart.php';
		require_once $this->dir . 'includes/class-extras.php';
		new ShopGlut_Side_Cart_Extras();
		ShopGlut_Side_Cart::$url = $this->url;
		new ShopGlut_Side_Cart();
	}
}

return 'ShopGlut_Module_Side_Cart';
