<?php
/**
 * Puts the active page design on the WooCommerce pages: the theme's header and footer around the design.
 *
 * A page type uses a design when the active layout of its builder module was made from one. Everything
 * else is left to the theme (or to the module's older templates).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Design_Router class.
 */
class ShopGlut_Design_Router {

	/**
	 * The view of this request.
	 *
	 * @var ShopGlut_Design_View|null
	 */
	private static $view = null;

	/**
	 * Page type being shown.
	 *
	 * @var string
	 */
	private static $kind = '';

	/**
	 * Order of the order received page.
	 *
	 * @var WC_Order|null
	 */
	private static $order = null;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_filter( 'loop_shop_per_page', array( __CLASS__, 'per_page' ), 99 );
		add_action( 'template_redirect', array( __CLASS__, 'remember_viewed' ), 30 );
	}

	/**
	 * Page type and display rule context of the request.
	 *
	 * @return array kind ('' for other pages), context.
	 */
	public static function request() {
		if ( is_feed() || is_embed() ) {
			return array( '', array() );
		}
		if ( is_product() ) {
			return array( 'product', array( 'product_id' => (int) get_queried_object_id() ) );
		}
		if ( is_search() && 'product' === get_query_var( 'post_type' ) ) {
			return array( 'shop', array( 'page' => 'search' ) );
		}
		if ( is_product_category() ) {
			return array(
				'shop',
				array(
					'page'    => 'categories',
					'term_id' => (int) get_queried_object_id(),
				),
			);
		}
		if ( is_product_tag() ) {
			return array( 'shop', array( 'page' => 'tags' ) );
		}
		// Brand and attribute archives are shop pages too.
		if ( is_shop() || is_product_taxonomy() ) {
			return array( 'shop', array( 'page' => 'shop' ) );
		}
		if ( is_cart() ) {
			return array( 'cart', array() );
		}
		if ( is_checkout() ) {
			if ( is_wc_endpoint_url( 'order-received' ) ) {
				return array( 'order-complete', array() );
			}
			return is_wc_endpoint_url( 'order-pay' ) ? array( '', array() ) : array( 'checkout', array() );
		}
		if ( is_account_page() ) {
			return array( 'my-account', array() );
		}
		if ( is_page() && ! post_password_required() && shopglut_module_enabled( 'order-tracking' ) && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'shopglut_order_tracking' ) ) {
			return array( 'order-tracking', array() );
		}
		return array( '', array() );
	}

	/**
	 * The order of the order received page, only for someone who may see it.
	 *
	 * @return WC_Order|null
	 */
	private static function current_order() {
		$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
		if ( ! $order ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the order key in the URL is the access check, as in WooCommerce.
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		if ( ! hash_equals( $order->get_order_key(), (string) $key ) ) {
			return null;
		}
		$customer = $order->get_customer_id();
		if ( $customer && get_current_user_id() !== $customer && ! current_user_can( 'edit_shop_orders' ) ) {
			return null;
		}
		// An older guest order asks for the email address first: WooCommerce's own page has that form.
		$users = 'Automattic\\WooCommerce\\Internal\\Utilities\\Users';
		if ( is_callable( array( $users, 'should_user_verify_order_email' ) ) ) {
			$email = null;
			if ( isset( $_POST['check_submission'], $_POST['email'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['check_submission'] ) ), 'wc_verify_email' ) ) {
				$email = sanitize_email( wp_unslash( $_POST['email'] ) );
			}
			if ( $users::should_user_verify_order_email( $order->get_id(), $email, 'order-received' ) ) {
				return null;
			}
		}
		return $order;
	}

	/**
	 * Build a view.
	 *
	 * @param string $kind   Page type.
	 * @param array  $layout Layout.
	 * @param array  $design Design.
	 * @return ShopGlut_Design_View
	 */
	public static function make( $kind, $layout, $design ) {
		$classes = array(
			'product' => 'ShopGlut_Design_Product',
			'shop'    => 'ShopGlut_Design_Shop',
		);
		$class   = $classes[ $kind ] ?? 'ShopGlut_Design_Flow';
		return new $class( $layout, $design );
	}

	/**
	 * The view of this request.
	 *
	 * @return ShopGlut_Design_View|null
	 */
	public static function view() {
		return self::$view;
	}

	/**
	 * Use the design page template.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	public static function template( $template ) {
		list( $kind, $context ) = self::request();
		if ( ! $kind ) {
			return $template;
		}
		$active = ShopGlut_Designs::active( $kind, $context );
		if ( ! $active ) {
			return $template;
		}
		if ( 'order-complete' === $kind ) {
			self::$order = self::current_order();
			if ( ! self::$order ) {
				return $template;
			}
		}
		self::$kind = $kind;
		self::$view = self::make( $kind, $active[0], $active[1] );
		if ( wp_is_block_theme() ) {
			add_filter( 'woocommerce_disable_compatibility_layer', '__return_true' );
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'scripts' ), 999 );
		return __DIR__ . '/design-page.php';
	}

	/**
	 * WooCommerce scripts the page type needs (block themes leave them out).
	 *
	 * @return void
	 */
	public static function scripts() {
		$needs = array(
			'product'  => array( 'wc-add-to-cart', 'wc-add-to-cart-variation', 'wc-single-product' ),
			'shop'     => array( 'wc-add-to-cart' ),
			'cart'     => array( 'wc-cart', 'wc-add-to-cart' ),
			'checkout' => array( 'wc-checkout' ),
		);
		foreach ( $needs[ self::$kind ] ?? array() as $handle ) {
			wp_enqueue_script( $handle );
		}
		wp_enqueue_style( 'woocommerce-general' );
		wp_enqueue_style( 'woocommerce-layout' );
	}

	/**
	 * The page's HTML.
	 *
	 * @return string
	 */
	public static function render() {
		$view = self::$view;
		if ( ! $view ) {
			return '';
		}
		// Badges and other modules print through the classic WooCommerce hooks here.
		if ( class_exists( 'ShopGlut_Legacy_Template' ) ) {
			++ShopGlut_Legacy_Template::$depth;
		}
		$view->enqueue();
		ShopGlut_Slots::open( $view );
		$html = '';
		switch ( self::$kind ) {
			case 'product':
				while ( have_posts() ) {
					the_post();
					$product = wc_get_product( get_the_ID() );
					if ( $product ) {
						$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
						$html              .= $view->render( $product );
					}
				}
				break;
			case 'shop':
				$html = $view->render();
				break;
			case 'cart':
				$html = $view->cart();
				break;
			case 'checkout':
				$html = $view->checkout();
				break;
			case 'my-account':
				$html = $view->account();
				break;
			case 'order-tracking':
				$html = $view->tracking();
				break;
			case 'order-complete':
				// WooCommerce empties the cart of a finished order here, as its own template does.
				do_action( 'before_woocommerce_pay' );
				$html = $view->complete( self::$order );
				// Not while a shop manager looks at a template: that is their own cart.
				if ( ! ShopGlut_Designs::is_preview() ) {
					if ( WC()->session ) {
						unset( WC()->session->order_awaiting_payment );
					}
					wc_empty_cart();
				}
				break;
		}
		ShopGlut_Slots::close();
		if ( class_exists( 'ShopGlut_Legacy_Template' ) ) {
			--ShopGlut_Legacy_Template::$depth;
		}
		return $html;
	}

	/**
	 * Products per page of a shop design.
	 *
	 * @param int $number Number.
	 * @return int
	 */
	public static function per_page( $number ) {
		if ( is_admin() ) {
			return $number;
		}
		$context = is_search() ? array( 'page' => 'search' ) : ( is_product_category() ? array(
			'page'    => 'categories',
			'term_id' => (int) get_queried_object_id(),
		) : array( 'page' => is_product_tag() ? 'tags' : 'shop' ) );
		$active  = ShopGlut_Designs::active( 'shop', $context );
		if ( ! $active ) {
			return $number;
		}
		$view = new ShopGlut_Design_Shop( $active[0], $active[1] );
		return max( 1, (int) $view->opt( 'products', 'per_page', $view->r( 'n', $number ) ) );
	}

	/**
	 * Remember viewed products for the "Recently viewed" section (product IDs only, in a cookie).
	 *
	 * @return void
	 */
	public static function remember_viewed() {
		if ( ! is_product() || headers_sent() ) {
			return;
		}
		$active = ShopGlut_Designs::active( 'product', array( 'product_id' => (int) get_queried_object_id() ) );
		if ( ! $active || ! in_array( 'recent', (array) ( $active[1]['recipe']['below'] ?? array() ), true ) ) {
			return;
		}
		$seen = isset( $_COOKIE['sg_recent'] ) ? array_filter( array_map( 'absint', explode( '.', sanitize_text_field( wp_unslash( $_COOKIE['sg_recent'] ) ) ) ) ) : array();
		$seen = array_slice( array_unique( array_merge( array( (int) get_queried_object_id() ), $seen ) ), 0, 9 );
		wc_setcookie( 'sg_recent', implode( '.', $seen ), time() + WEEK_IN_SECONDS );
	}
}
