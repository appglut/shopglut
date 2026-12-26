<?php
/**
 * Module places for any theme.
 *
 * A theme shows a module with one line in a template:
 *
 *     do_action( 'shopglut_size_chart' );
 *
 * The action has the same name as the module's shortcode (one exception: SHORTCODES below) and prints the same thing. The module decides:
 * switched off, or with nothing to show for this product, it prints nothing. Without ShopGlut the line does
 * nothing at all.
 *
 * A theme that places a module itself says so once, and the module's automatic place there stays quiet:
 *
 *     add_theme_support( 'shopglut-places', array( 'product' => array( 'size-chart' ), 'card' => array( 'wishlist' ) ) );
 *
 * Guide with every hook: docs/THEME-MODULE-GUIDE.md.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Theme_Hooks class.
 */
class ShopGlut_Theme_Hooks {

	/** Actions of modules that belong to one product: action (and shortcode) => module. */
	const PRODUCT = array(
		'shopglut_badges'             => 'product-badges',
		'shopglut_bought_together'    => 'bought-together',
		'shopglut_compare_button'     => 'product-comparison',
		'shopglut_custom_fields'      => 'custom-fields',
		'shopglut_file_preview'       => 'file-preview',
		'shopglut_measure_calculator' => 'measurement-price',
		'shopglut_product_brand'      => 'brands',
		'shopglut_product_qa'         => 'product-qa',
		'shopglut_product_tabs'       => 'product-tabs',
		'shopglut_product_video'      => 'product-video',
		'shopglut_quick_view'         => 'quick-view',
		'shopglut_review_photos'      => 'photo-reviews',
		'shopglut_review_summary_box' => 'review-summary',
		'shopglut_size_chart'         => 'size-chart',
		'shopglut_swatches'           => 'product-swatches',
		'shopglut_urgency'            => 'urgency',
		'shopglut_wishlist_button'    => 'wishlist',
	);

	/** Actions of modules that belong to the whole store or a page: action (and shortcode) => module. */
	const STORE = array(
		'shopglut_account'          => 'login-register',
		'shopglut_brands'           => 'brands',
		'shopglut_compare_link'     => 'product-comparison',
		'shopglut_filter'           => 'shop-filters',
		'shopglut_login'            => 'login-register',
		'shopglut_login_button'     => 'login-register',
		'shopglut_order_bumps'      => 'order-bump',
		'shopglut_order_tracking'   => 'order-tracking',
		'shopglut_popup'            => 'popups',
		'shopglut_popup_button'     => 'popups',
		'shopglut_product_table'    => 'product-table',
		'shopglut_search'           => 'ajax-search',
		'shopglut_side_cart_button' => 'side-cart',
		'shopglut_stores'           => 'store-locator',
		'shopglut_wishlist'         => 'wishlist',
		'shopglut_wishlist_counter' => 'wishlist',
	);

	/**
	 * Actions named differently from their shortcode. shopglut_review_summary is the background job that writes a
	 * summary with AI, so a theme must never fire it.
	 */
	const SHORTCODES = array( 'shopglut_review_summary_box' => 'shopglut_review_summary' );

	/** Actions for a product card a theme draws itself: action => parts of ShopGlut_Theme::card_extras(). */
	const CARD = array(
		'shopglut_card_image'   => array( 'heart', 'badges' ),
		'shopglut_card_title'   => array( 'title' ),
		'shopglut_card_buttons' => array( 'swatches', 'buttons' ),
	);

	/** Product tabs modules add by themselves: module => tab. */
	const TABS = array(
		'bought-together' => 'sg_fbt',
		'brands'          => 'sg_brand',
		'file-preview'    => 'sg_files',
		'product-qa'      => 'sg_qa',
		'product-video'   => 'sg_video',
		'size-chart'      => 'sg_size_chart',
	);

	/** WooCommerce hooks that run inside a product card. */
	const CARD_HOOKS = array(
		'woocommerce_before_shop_loop_item',
		'woocommerce_before_shop_loop_item_title',
		'woocommerce_shop_loop_item_title',
		'woocommerce_after_shop_loop_item_title',
		'woocommerce_after_shop_loop_item',
	);

	/**
	 * Listen to the actions.
	 *
	 * @return void
	 */
	public static function init() {
		foreach ( array_merge( array_keys( self::PRODUCT ), array_keys( self::STORE ) ) as $hook ) {
			add_action(
				$hook,
				static function ( $args = array() ) use ( $hook ) {
					echo self::html( $hook, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the module's own, escaped output.
				}
			);
		}
		foreach ( self::CARD as $hook => $parts ) {
			add_action(
				$hook,
				static function ( $args = array() ) use ( $parts ) {
					echo self::card( $parts, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the modules' own, escaped output.
				}
			);
		}
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'tabs' ), 1000 );
		add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'own_tabs' ), 1 );
	}

	/**
	 * What a module shows for an action.
	 *
	 * @param string $hook Action.
	 * @param mixed  $args Product, product ID, or the attributes of the shortcode with the same name.
	 * @return string
	 */
	public static function html( $hook, $args = array() ) {
		$module = self::PRODUCT[ $hook ] ?? ( self::STORE[ $hook ] ?? '' );
		$tag    = self::SHORTCODES[ $hook ] ?? $hook;
		if ( ! $module || ! shopglut_module_enabled( $module ) || ! shortcode_exists( $tag ) ) {
			return '';
		}
		$atts = is_array( $args ) ? $args : array();
		if ( isset( self::PRODUCT[ $hook ] ) ) {
			$product = self::product( $args );
			if ( ! $product ) {
				return '';
			}
			$atts['id'] = $product->get_id();
			if ( 'shopglut_badges' === $hook ) {
				$atts['product_id'] = $atts['id']; // The older attribute name of this shortcode.
			}
		}
		return (string) ShopGlut_Slots::during(
			array( $module ),
			static function () use ( $tag, $atts ) {
				global $shortcode_tags;
				return call_user_func( $shortcode_tags[ $tag ], $atts, '', $tag );
			}
		);
	}

	/**
	 * Module parts of a product card.
	 *
	 * @param array $parts Parts.
	 * @param mixed $args  Product or product ID.
	 * @return string
	 */
	private static function card( $parts, $args ) {
		$product = self::product( $args );
		if ( ! $product ) {
			return '';
		}
		// The three actions of one card follow each other, so the parts of the last card are kept.
		static $last = array( 0, array() );
		if ( $last[0] !== $product->get_id() || 'heart' === $parts[0] ) {
			$last = array( $product->get_id(), ShopGlut_Theme::card_extras( $product ) );
		}
		return implode( '', array_intersect_key( $last[1], array_flip( $parts ) ) );
	}

	/**
	 * The product an action is about: the one given, else the current one.
	 *
	 * @param mixed $args Product, product ID or attributes with an id.
	 * @return WC_Product|null
	 */
	private static function product( $args ) {
		if ( is_array( $args ) ) {
			$args = $args['id'] ?? ( $args['product_id'] ?? 0 );
		}
		if ( ! $args instanceof WC_Product ) {
			$current = $GLOBALS['product'] ?? null;
			$args    = absint( $args );
			$args    = ! $args && $current instanceof WC_Product ? $current : wc_get_product( $args ? $args : get_the_ID() );
		}
		return $args instanceof WC_Product ? $args : null;
	}

	/**
	 * Whether the theme places a module itself in the part of the store that is being drawn, so the module's
	 * automatic place must stay quiet. A ShopGlut page design has its own places and is not affected.
	 *
	 * @param string $module Module ID.
	 * @return bool
	 */
	public static function placed( $module ) {
		$support = get_theme_support( 'shopglut-places' );
		if ( ! is_array( $support ) || ! is_array( $support[0] ?? null ) || ShopGlut_Slots::is_open() ) {
			return false;
		}
		return in_array( $module, (array) ( $support[0][ self::area() ] ?? array() ), true );
	}

	/**
	 * The part of the store that is being drawn.
	 *
	 * @return string card | product | shop | checkout | ''.
	 */
	private static function area() {
		foreach ( self::CARD_HOOKS as $hook ) {
			if ( doing_action( $hook ) ) {
				return 'card';
			}
		}
		if ( is_product() ) {
			return 'product';
		}
		if ( is_shop() || is_product_taxonomy() ) {
			return 'shop';
		}
		return is_checkout() ? 'checkout' : '';
	}

	/**
	 * Leave out the tabs of modules the theme places itself.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tabs( $tabs ) {
		foreach ( self::TABS as $module => $tab ) {
			if ( isset( $tabs[ $tab ] ) && self::placed( $module ) ) {
				unset( $tabs[ $tab ] );
			}
		}
		return $tabs;
	}

	/**
	 * A theme that places the product tabs itself does not get WooCommerce's as well.
	 *
	 * @return void
	 */
	public static function own_tabs() {
		if ( self::placed( 'product-tabs' ) ) {
			remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
		}
	}
}
