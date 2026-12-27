<?php
/**
 * Cart Page Builder.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Cart_Page class.
 */
class ShopGlut_Module_Cart_Page extends ShopGlut_Module {

	/**
	 * Module ID.
	 *
	 * @return string
	 */
	public function id() {
		return 'cart-page';
	}

	/**
	 * Module info.
	 *
	 * @return array
	 */
	public function info() {
		return array(
			'title'        => __( 'Cart Page Builder', 'shopglut' ),
			'description'  => __( 'Custom cart page: product table, quantity controls, coupon box, order summary and trust badges.', 'shopglut' ),
			'icon'         => 'faCartShopping',
			'category'     => 'builders',
			'order'        => 30,
			'layouts'      => true,
			'layout_label' => __( 'Layout', 'shopglut' ),
			'features'     => array(
				__( 'Ready cart page designs', 'shopglut' ),
				__( 'Product table, +/- quantity, discount code and summary styling', 'shopglut' ),
				__( 'Security badges and continue-shopping link', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'Pro cart page designs', 'shopglut' ),
				__( 'Free shipping progress bar and cart upsells', 'shopglut' ),
			),
		);
	}

	/**
	 * [shopglut_cart] was drawn by the cart templates that are gone: pages that still hold it show
	 * WooCommerce's cart.
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		foreach ( array( 'shopglut_cart', 'cartpageglut_cart_page' ) as $tag ) {
			add_shortcode(
				$tag,
				static function () {
					return do_shortcode( '[woocommerce_cart]' );
				}
			);
		}
	}

	/**
	 * The layout of the cart page being shown.
	 *
	 * @return array|null
	 */
	public function current_layout() {
		if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
			return null;
		}
		// A page design, including a draft being previewed, is the layout of its page.
		$design = ShopGlut_Designs::active( 'cart' );
		return $design ? $design[0] : shopglut_get_active_layout( 'cart-page' );
	}
}

return 'ShopGlut_Module_Cart_Page';
