<?php
/**
 * Order Bump: one-click offers on the checkout ("Yes! Add this to my order"), classic and block checkout.
 * Ticking an offer adds its product to the cart, unticking removes it. The offer price only applies to the
 * line added from the offer, and only while the offer's conditions hold.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Order_Bump class.
 */
class ShopGlut_Module_Order_Bump extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	const POST_TYPE = 'sg_order_bump';
	const META      = '_sg_bump_data';

	/** Place key => classic checkout hook and priority. */
	const PLACES = array(
		'before_submit'  => array( 'woocommerce_review_order_before_submit', 5 ),
		'after_submit'   => array( 'woocommerce_review_order_after_submit', 5 ),
		'before_payment' => array( 'woocommerce_review_order_before_payment', 5 ),
		'after_payment'  => array( 'woocommerce_review_order_after_payment', 5 ),
		'after_customer' => array( 'woocommerce_checkout_after_customer_details', 10 ),
		'before_review'  => array( 'woocommerce_checkout_before_order_review', 5 ),
		'before_billing' => array( 'woocommerce_checkout_before_customer_details', 5 ),
		'after_notes'    => array( 'woocommerce_after_order_notes', 10 ),
		'popup'          => array( 'woocommerce_after_checkout_form', 20 ),
		'shortcode'      => array( '', 0 ),
	);

	public function id() {
		return 'order-bump';
	}

	public function info() {
		return array(
			'title'        => __( 'Order Bump', 'shopglut' ),
			'description'  => __( 'A one-click "add this to my order" offer on the checkout, with an optional checkout-only discount.', 'shopglut' ),
			'icon'         => 'faCartShopping',
			'category'     => 'cart',
			'layouts'       => true,
			'single_design' => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Offer template', 'shopglut' ),
			'layouts_label' => __( 'Offer templates', 'shopglut' ),
			'post_type'   => self::POST_TYPE,
			'items_label' => __( 'Order bumps', 'shopglut' ),
			'order'        => 116,
			'default_on'   => false,
			'features'     => array(
				__( 'Classic and block checkout, eight places or a pop-up', 'shopglut' ),
				__( 'Variable products, quantity, percent, amount, fixed or free', 'shopglut' ),
				__( 'Rules by cart, coupon, role and date; limits and figures', 'shopglut' ),
				__( '15 free templates with Preview and Customize, 20 more in Pro', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'A/B tests and automatic offer products', 'shopglut' ),
				__( 'Customer history, country, payment and shipping rules', 'shopglut' ),
				__( 'Pre-ticked offers and a daily report', 'shopglut' ),
			),
		);
	}

	public function opt( $key, $default = '' ) {
		$value = shopglut_get_module_setting( 'order-bump', $key, $default );
		return is_array( $value ) ? $default : $value;
	}

	public function asset( $path ) {
		return $this->url . 'assets/' . $path;
	}

	/** @var ShopGlut_Order_Bump_Checkout */
	public $checkout;

	public function boot() {
		$this->kit()->boot();
		// The offer's ID on order lines is for the store's figures, not for reading on the order screen.
		add_filter(
			'woocommerce_hidden_order_itemmeta',
			static function ( $keys ) {
				return array_merge( (array) $keys, array( '_sg_bump_id' ) );
			}
		);
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once SHOPGLUT_PATH . 'includes/class-shopglut-product-rules.php';
		require_once $this->dir . 'includes/class-checkout.php';
		add_action( 'init', array( $this, 'register_type' ) );
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_Order_Bump_Admin( $this );
		}
		$this->checkout = new ShopGlut_Order_Bump_Checkout( $this );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'price' ), 30 );
		add_action( 'woocommerce_cart_item_removed', array( $this, 'removed' ), 20, 2 );
		add_action( 'woocommerce_cart_emptied', array( $this, 'emptied' ) );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'order_line' ), 10, 3 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'ordered' ), 20, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'ordered' ), 20, 1 );
	}

	/** Offers are a tab of the module. */
	public function register_type() {
		ShopGlut_Product_Rules::register_type( self::POST_TYPE, __( 'Order Bumps', 'shopglut' ), __( 'Order Bump', 'shopglut' ), array( 'title', 'page-attributes' ) );
	}

	/** Sanitize an offer. */
	public static function clean_data( $raw ) {
		$one = static function ( $value, $allowed, $default ) {
			return in_array( (string) $value, $allowed, true ) ? (string) $value : $default;
		};
		$number = static function ( $value ) {
			return max( 0, (float) $value );
		};
		$date = static function ( $value ) {
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) ? (string) $value : '';
		};
		$type = $one( $raw['discount_type'] ?? '', array( 'percent', 'fixed', 'price' ), 'percent' );
		return array(
			'product'       => absint( $raw['product'] ?? 0 ),
			'qty'           => max( 1, min( 999, absint( $raw['qty'] ?? 1 ) ) ),
			'discount_type' => $type,
			'discount'      => 'percent' === $type ? min( 100, $number( $raw['discount'] ?? 0 ) ) : $number( $raw['discount'] ?? 0 ),
			'base'          => $one( $raw['base'] ?? '', array( 'current', 'regular' ), 'current' ),
			'headline'      => sanitize_text_field( (string) ( $raw['headline'] ?? '' ) ),
			'highlight'     => sanitize_text_field( (string) ( $raw['highlight'] ?? '' ) ),
			'title'         => sanitize_text_field( (string) ( $raw['title'] ?? '' ) ),
			'text'          => sanitize_textarea_field( (string) ( $raw['text'] ?? '' ) ),
			'image'         => esc_url_raw( (string) ( $raw['image'] ?? '' ) ),
			'design'        => $one( $raw['design'] ?? '', array( '', 'dashed', 'card', 'minimal', 'banner', 'picture', 'compact', 'button' ), '' ),
			'position'      => $one( $raw['position'] ?? '', array_merge( array( '' ), array_keys( self::PLACES ) ), '' ),
			'replace'       => empty( $raw['replace'] ) ? 0 : 1,
			'min_total'     => $number( $raw['min_total'] ?? 0 ),
			'max_total'     => $number( $raw['max_total'] ?? 0 ),
			'min_items'     => absint( $raw['min_items'] ?? 0 ),
			'max_items'     => absint( $raw['max_items'] ?? 0 ),
			'need_products' => ShopGlut_Product_Rules::ids( $raw['need_products'] ?? array() ),
			'need_cats'     => ShopGlut_Product_Rules::ids( $raw['need_cats'] ?? array() ),
			'need_tags'     => ShopGlut_Product_Rules::ids( $raw['need_tags'] ?? array() ),
			'not_products'  => ShopGlut_Product_Rules::ids( $raw['not_products'] ?? array() ),
			'not_cats'      => ShopGlut_Product_Rules::ids( $raw['not_cats'] ?? array() ),
			'coupon'        => function_exists( 'wc_format_coupon_code' ) ? wc_format_coupon_code( sanitize_text_field( (string) ( $raw['coupon'] ?? '' ) ) ) : '',
			'roles'         => array_values( array_filter( array_map( 'sanitize_key', (array) ( $raw['roles'] ?? array() ) ) ) ),
			'from'          => $date( $raw['from'] ?? '' ),
			'to'            => $date( $raw['to'] ?? '' ),
			'days'          => array_values( array_intersect( array_map( 'strval', (array) ( $raw['days'] ?? array() ) ), array( '0', '1', '2', '3', '4', '5', '6' ) ) ),
			'max_uses'      => absint( $raw['max_uses'] ?? 0 ),
			'per_customer'  => absint( $raw['per_customer'] ?? 0 ),
		);
	}

	/**
	 * An offer's data.
	 *
	 * @param int  $id     Offer ID.
	 * @param bool $filter Let other code change it (not for the edit screen).
	 */
	public static function offer_data( $id, $filter = true ) {
		$data = get_post_meta( $id, self::META, true );
		$data = is_array( $data ) ? $data : array();
		// Roles and dates used to be kept apart, as a Pro rule.
		if ( ! array_key_exists( 'roles', $data ) ) {
			$old = get_post_meta( $id, '_sg_bump_pro', true );
			if ( is_array( $old ) ) {
				$data += array_intersect_key( $old, array_flip( array( 'roles', 'from', 'to' ) ) );
			}
		}
		$data = self::clean_data( $data ) + array( 'id' => (int) $id );
		return $filter ? (array) apply_filters( 'shopglut_bump_data', $data, $id ) : $data;
	}

	/**
	 * Every offer in order: the published ones, or the single offer of the settings while there are none.
	 * Keys: id (0 for the settings offer).
	 *
	 * @return array[]
	 */
	public function offers() {
		$posts = ShopGlut_Product_Rules::published( self::POST_TYPE );
		$out   = array();
		foreach ( $posts as $post ) {
			$out[ $post->ID ] = self::offer_data( $post->ID );
		}
		if ( ! $posts && (int) $this->opt( 'product_id', 0 ) ) {
			$out[0] = self::clean_data(
				array(
					'product'   => $this->opt( 'product_id', 0 ),
					'discount'  => $this->opt( 'discount', 0 ),
					'headline'  => $this->opt( 'headline', __( 'Yes! Add this to my order', 'shopglut' ) ),
					'text'      => $this->opt( 'text', 'Only at checkout: get {product} for {price}.' ),
					'min_total' => $this->opt( 'min_total', 0 ),
				)
			);
		}
		return $out;
	}

	/**
	 * The offer product, or null.
	 *
	 * @param array $offer Offer.
	 * @return WC_Product|null
	 */
	public function product_of( $offer ) {
		$id = (int) apply_filters( 'shopglut_bump_product_id', $offer['product'], $offer );
		$p  = $id ? wc_get_product( $id ) : null;
		return ( $p && ( $p->is_type( 'simple' ) || $p->is_type( 'variable' ) || ( $p->is_type( 'variation' ) && ! in_array( '', $p->get_variation_attributes(), true ) ) ) && $p->is_purchasable() && $p->is_in_stock() ) ? $p : null;
	}

	/**
	 * Whether the rest of the cart meets an offer's cart conditions.
	 *
	 * @param array   $offer Offer, with the product it offers.
	 * @param array[] $lines Cart lines that are not offers: product_id, variation_id, subtotal, quantity.
	 * @return bool
	 */
	public static function conditions_met( $offer, $lines ) {
		if ( ! $lines ) {
			return false;
		}
		$total    = 0;
		$count    = 0;
		$products = array();
		$cats     = array();
		$tags     = array();
		foreach ( $lines as $line ) {
			$total     += (float) $line['subtotal'];
			$count     += (int) ( $line['quantity'] ?? 1 );
			$products[] = (int) $line['product_id'];
			if ( ! empty( $line['variation_id'] ) ) {
				$products[] = (int) $line['variation_id'];
			}
			if ( ! empty( $offer['need_cats'] ) || ! empty( $offer['not_cats'] ) ) {
				foreach ( wc_get_product_term_ids( $line['product_id'], 'product_cat' ) as $id ) {
					$cats = array_merge( $cats, array( $id ), get_ancestors( $id, 'product_cat', 'taxonomy' ) );
				}
			}
			if ( ! empty( $offer['need_tags'] ) ) {
				$tags = array_merge( $tags, wc_get_product_term_ids( $line['product_id'], 'product_tag' ) );
			}
		}
		$cats = array_map( 'intval', $cats );
		// The offer is not made for something the customer already buys.
		if ( $offer['product'] && in_array( (int) $offer['product'], $products, true ) ) {
			return false;
		}
		return ! ( ( $offer['min_total'] && $total < $offer['min_total'] ) || ( $offer['max_total'] && $total > $offer['max_total'] )
			|| ( ! empty( $offer['min_items'] ) && $count < $offer['min_items'] ) || ( ! empty( $offer['max_items'] ) && $count > $offer['max_items'] )
			|| ( $offer['need_products'] && ! array_intersect( $offer['need_products'], $products ) )
			|| ( $offer['need_cats'] && ! array_intersect( $offer['need_cats'], $cats ) )
			|| ( ! empty( $offer['need_tags'] ) && ! array_intersect( $offer['need_tags'], array_map( 'intval', $tags ) ) )
			|| ( ! empty( $offer['not_products'] ) && array_intersect( $offer['not_products'], $products ) )
			|| ( ! empty( $offer['not_cats'] ) && array_intersect( $offer['not_cats'], $cats ) ) );
	}

	/** Whether the offer may be made to this visitor today. */
	public function allowed( $id, $offer ) {
		$today = current_time( 'Y-m-d' );
		if ( ( $offer['from'] && $today < $offer['from'] ) || ( $offer['to'] && $today > $offer['to'] ) ) {
			return false;
		}
		if ( $offer['days'] && ! in_array( current_time( 'w' ), $offer['days'], true ) ) {
			return false;
		}
		$user = wp_get_current_user();
		if ( $offer['roles'] && ( $user->exists() ? ! array_intersect( $offer['roles'], $user->roles ) : ! in_array( 'guest', $offer['roles'], true ) ) ) {
			return false;
		}
		if ( $offer['coupon'] && ( ! WC()->cart || ! WC()->cart->has_discount( $offer['coupon'] ) ) ) {
			return false;
		}
		if ( $id && $offer['max_uses'] && (int) get_post_meta( $id, '_sg_bump_orders', true ) >= $offer['max_uses'] ) {
			return false;
		}
		// Orders can only be looked up for someone who is signed in.
		if ( $id && $offer['per_customer'] && $user->exists() ) {
			$orders = wc_get_orders( array( 'customer_id' => $user->ID, 'limit' => $offer['per_customer'], 'return' => 'ids', 'meta_key' => '_sg_bump_counted_' . $id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( count( $orders ) >= $offer['per_customer'] ) {
				return false;
			}
		}
		return true;
	}

	/** Every condition of an offer, for the cart as it is. */
	public function eligible( $id, $offer ) {
		$ok = $this->allowed( $id, $offer ) && self::conditions_met( $offer, $this->plain_lines( $id ) );
		/** Whether an offer is made. */
		return (bool) apply_filters( 'shopglut_bump_eligible', $ok, $id, $offer );
	}

	/**
	 * Cart lines that are not offers. For an offer that took a line out of the cart, that line still counts.
	 *
	 * @param int $offer_id Offer, or -1.
	 */
	public function plain_lines( $offer_id = -1 ) {
		$out = array();
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
			if ( ! isset( $item['sg_bump'] ) ) {
				$out[] = array( 'product_id' => $item['product_id'], 'variation_id' => $item['variation_id'], 'quantity' => $item['quantity'], 'subtotal' => (float) $item['data']->get_price() * $item['quantity'] );
			}
		}
		$replaced = WC()->session ? (array) WC()->session->get( 'sg_bump_replaced', array() ) : array();
		if ( isset( $replaced[ $offer_id ] ) ) {
			$old   = $replaced[ $offer_id ];
			$p     = wc_get_product( $old['variation_id'] ? $old['variation_id'] : $old['product_id'] );
			$out[] = array( 'product_id' => $old['product_id'], 'variation_id' => $old['variation_id'], 'quantity' => $old['quantity'], 'subtotal' => $p ? (float) $p->get_price() * $old['quantity'] : 0 );
		}
		return $out;
	}

	/** Cart key of an offer's line, or ''. */
	public function bump_key( $offer_id ) {
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $key => $item ) {
			if ( isset( $item['sg_bump'] ) && (int) $item['sg_bump_id'] === (int) $offer_id ) {
				return $key;
			}
		}
		return '';
	}

	/** Price of an offer for a product price. */
	public function offer_price( $offer, $price ) {
		$price = (float) $price;
		if ( 'price' === $offer['discount_type'] ) {
			$new = $offer['discount'] > 0 ? min( $price, $offer['discount'] ) : $price;
		} elseif ( 'fixed' === $offer['discount_type'] ) {
			$new = max( 0, $price - $offer['discount'] );
		} else {
			$new = $price * ( 1 - $offer['discount'] / 100 );
		}
		return round( $new, wc_get_price_decimals() );
	}

	/** The offer price of a product: from its current or regular price, never above what it costs today. */
	public function price_of( $offer, $product ) {
		$current = (float) $product->get_price();
		$base    = 'regular' === ( $offer['base'] ?? '' ) && '' !== $product->get_regular_price() ? (float) $product->get_regular_price() : $current;
		return min( $current, $this->offer_price( $offer, $base ) );
	}

	/**
	 * Offers to show now: those whose conditions are met.
	 *
	 * @param string $place Only those of this place; '' for all.
	 * @return array ID => array( offer, product, place ).
	 */
	public function showing( $place = '' ) {
		$limit = max( 1, min( 5, (int) $this->opt( 'limit', 1 ) ) );
		$store = (string) $this->opt( 'position', 'before_submit' );
		$out   = array();
		$count = 0;
		foreach ( $this->offers() as $id => $offer ) {
			$product = $this->product_of( $offer );
			if ( ! $product || ! $this->eligible( $id, $offer ) ) {
				continue;
			}
			$at = $offer['position'] ? $offer['position'] : $store;
			$at = isset( self::PLACES[ $at ] ) ? $at : 'before_submit';
			// Offers shown only by the shortcode do not use up the checkout's places.
			if ( 'shortcode' === $at ? 'shortcode' === $place : ( '' === $place || $at === $place ) ) {
				$out[ $id ] = array( $offer, $product, $at );
			}
			if ( 'shortcode' !== $at && ++$count >= $limit ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Tick or untick an offer.
	 *
	 * @param int   $id         Offer.
	 * @param bool  $want       Ticked.
	 * @param int   $variation  Chosen variation of a variable product.
	 * @param array $attributes Chosen values.
	 * @return string An error, or ''.
	 */
	public function apply_choice( $id, $want, $variation = 0, $attributes = array() ) {
		$offers = $this->offers();
		if ( ! isset( $offers[ $id ] ) || ! WC()->cart ) {
			return __( 'This offer is no longer available.', 'shopglut' );
		}
		$offer = $offers[ $id ];
		$key   = $this->bump_key( $id );
		if ( ! $want ) {
			if ( '' !== $key ) {
				WC()->cart->remove_cart_item( $key );
			}
			return '';
		}
		$p = $this->product_of( $offer );
		if ( ! $p || ! $this->eligible( $id, $offer ) ) {
			return __( 'This offer is no longer available.', 'shopglut' );
		}
		$extra = array( 'sg_bump' => 1, 'sg_bump_id' => $id );
		$args  = array( $p->get_id(), $offer['qty'], 0, array(), $extra );
		if ( $p->is_type( 'variation' ) ) {
			$args = array( $p->get_parent_id(), $offer['qty'], $p->get_id(), $p->get_variation_attributes(), $extra );
		} elseif ( $p->is_type( 'variable' ) ) {
			$child = wc_get_product( $variation );
			if ( ! $child || $child->get_parent_id() !== $p->get_id() || ! $child->is_purchasable() || ! $child->is_in_stock() ) {
				return __( 'Choose the product options first.', 'shopglut' );
			}
			$args = array( $p->get_id(), $offer['qty'], $child->get_id(), (array) $attributes, $extra );
		}
		if ( '' !== $key ) {
			$item = WC()->cart->get_cart_item( $key );
			if ( (int) $item['variation_id'] === (int) $args[2] ) {
				return '';
			}
			// Another variation was picked.
			WC()->cart->remove_cart_item( $key );
		}
		$old = $offer['replace'] ? $this->line_to_replace( $offer ) : null;
		if ( ! WC()->cart->add_to_cart( ...$args ) ) {
			return __( 'The product could not be added.', 'shopglut' );
		}
		if ( $old ) {
			$replaced        = (array) WC()->session->get( 'sg_bump_replaced', array() );
			$replaced[ $id ] = array( 'product_id' => $old['product_id'], 'variation_id' => $old['variation_id'], 'variation' => $old['variation'], 'quantity' => $old['quantity'] );
			WC()->session->set( 'sg_bump_replaced', $replaced );
			WC()->cart->remove_cart_item( $old['key'] );
		}
		return '';
	}

	/** The cart line an upgrade offer takes the place of: one its conditions name, else the first. */
	private function line_to_replace( $offer ) {
		$first = null;
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( isset( $item['sg_bump'] ) ) {
				continue;
			}
			$first = null === $first ? $item + array( 'key' => $key ) : $first;
			if ( array_intersect( $offer['need_products'], array( $item['product_id'], $item['variation_id'] ) )
				|| array_intersect( $offer['need_cats'], wc_get_product_term_ids( $item['product_id'], 'product_cat' ) ) ) {
				return $item + array( 'key' => $key );
			}
		}
		return $first;
	}

	/** Taking an upgrade out puts back what it replaced. */
	public function removed( $key, $cart ) {
		$gone = $cart->removed_cart_contents[ $key ] ?? array();
		if ( ! isset( $gone['sg_bump'] ) || ! WC()->session ) {
			return;
		}
		$replaced = (array) WC()->session->get( 'sg_bump_replaced', array() );
		$id       = (int) $gone['sg_bump_id'];
		if ( isset( $replaced[ $id ] ) ) {
			$old = $replaced[ $id ];
			unset( $replaced[ $id ] );
			WC()->session->set( 'sg_bump_replaced', $replaced );
			$cart->add_to_cart( $old['product_id'], $old['quantity'], $old['variation_id'], $old['variation'] );
		}
	}

	public function emptied() {
		if ( WC()->session ) {
			WC()->session->set( 'sg_bump_replaced', null );
		}
	}

	/**
	 * Price the offer lines. A line whose conditions are no longer met (or whose offer is gone) is removed, and
	 * the offer keeps its own quantity.
	 */
	public function price( $cart ) {
		static $busy = false;
		if ( $busy ) {
			return;
		}
		$busy   = true;
		$offers = null;
		foreach ( $cart->get_cart() as $key => $item ) {
			if ( ! isset( $item['sg_bump'] ) || ! $item['data'] instanceof WC_Product ) {
				continue;
			}
			$offers = null === $offers ? $this->offers() : $offers;
			$id     = (int) $item['sg_bump_id'];
			$offer  = $offers[ $id ] ?? null;
			if ( ! $offer || ! $this->eligible( $id, $offer ) ) {
				$cart->remove_cart_item( $key );
				continue;
			}
			if ( $item['quantity'] > $offer['qty'] ) {
				$cart->cart_contents[ $key ]['quantity'] = $offer['qty'];
			}
			$fresh = wc_get_product( $item['data']->get_id() );
			$item['data']->set_price( $this->price_of( $offer, $fresh ) );
		}
		$busy = false;
	}

	/** Mark order lines that came from an offer. */
	public function order_line( $line, $key, $values ) {
		if ( isset( $values['sg_bump'] ) ) {
			$line->add_meta_data( '_sg_bump_id', (int) $values['sg_bump_id'], true );
		}
	}

	/** Count orders and money of accepted offers. */
	public function ordered( $order ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
		if ( ! $order ) {
			return;
		}
		foreach ( $order->get_items() as $line ) {
			$id = (int) $line->get_meta( '_sg_bump_id' );
			if ( $id && ! $order->get_meta( '_sg_bump_counted_' . $id ) ) {
				$order->update_meta_data( '_sg_bump_counted_' . $id, 1 );
				update_post_meta( $id, '_sg_bump_orders', 1 + (int) get_post_meta( $id, '_sg_bump_orders', true ) );
				update_post_meta( $id, '_sg_bump_revenue', wc_format_decimal( (float) get_post_meta( $id, '_sg_bump_revenue', true ) + (float) $line->get_total() ) );
				do_action( 'shopglut_bump_ordered', $id, $order, $line );
			}
		}
		$order->save_meta_data();
		$this->emptied();
	}
}

return 'ShopGlut_Module_Order_Bump';
