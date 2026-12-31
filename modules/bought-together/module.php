<?php
/**
 * Frequently Bought Together: on the product page, the product plus a few products that were bought with it
 * in past orders (or chosen by the owner), with tick boxes, the total price and one button that adds the
 * ticked products to the cart. Discounts for the set or per item, and an optional pop-up after add to cart.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Bought_Together class.
 */
class ShopGlut_Module_Bought_Together extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	public function id() {
		return 'bought-together';
	}

	public function info() {
		return array(
			'title'        => __( 'Frequently Bought Together', 'shopglut' ),
			'description'  => __( 'Show products often bought with this one and add them all to the cart with one click.', 'shopglut' ),
			'icon'         => 'faCartShopping',
			'category'     => 'cart',
			'layouts'       => true,
			'single_design' => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Box template', 'shopglut' ),
			'layouts_label' => __( 'Box templates', 'shopglut' ),
			'order'        => 115,
			'features'     => array(
				__( 'Suggestions by category or tag, or from past orders', 'shopglut' ),
				__( 'Variable products, quantities, set and per-item discounts', 'shopglut' ),
				__( 'List, grid or carousel; pop-up after add to cart', 'shopglut' ),
				__( '15 free templates with Preview and Customize, 20 more in Pro', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'Bigger discount for bigger sets', 'shopglut' ),
				__( 'Offers on the cart, checkout and thank you pages and in the side cart', 'shopglut' ),
				__( 'Report: views, adds, sales and best pairs', 'shopglut' ),
			),
		);
	}

	public function opt( $key, $default = '' ) {
		$value = shopglut_get_module_setting( 'bought-together', $key, $default );
		return is_array( $value ) ? $default : $value;
	}

	/** A text setting; an empty box means the default wording. */
	public function text( $key, $default ) {
		$value = trim( (string) $this->opt( $key, '' ) );
		return '' === $value ? $default : $value;
	}

	/** Address of a file of this module. */
	public function asset( $path ) {
		return $this->url . 'assets/' . $path;
	}

	public function boot() {
		$this->kit()->boot();
		add_shortcode( 'shopglut_bought_together', array( $this, 'shortcode' ) );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once $this->dir . 'includes/class-box.php';
		$this->box = new ShopGlut_Bought_Together_Box( $this );
		$places = array(
			'after_summary' => array( 'woocommerce_after_single_product_summary', 8 ),
			'after_form'    => array( 'woocommerce_after_add_to_cart_form', 15 ),
			'before_form'   => array( 'woocommerce_before_add_to_cart_form', 5 ),
			'after_tabs'    => array( 'woocommerce_after_single_product_summary', 12 ),
		);
		$position = (string) $this->opt( 'position', 'after_summary' );
		if ( 'tab' === $position ) {
			add_filter( 'woocommerce_product_tabs', array( $this, 'tab' ), 25 );
		} elseif ( 'shortcode' !== $position ) {
			list( $hook, $priority ) = $places[ $position ] ?? $places['after_summary'];
			add_action( $hook, array( $this, 'hook_show' ), $priority );
		}
		add_action( 'wp_loaded', array( $this, 'add_to_cart' ), 25 );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'cart_discount' ) );
		add_filter( 'woocommerce_get_item_data', array( $this, 'line_note' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'order_line' ), 10, 3 );
		add_action( 'woocommerce_cart_item_removed', array( $this, 'remove_with_main' ), 20, 2 );
	}

	/** @var ShopGlut_Bought_Together_Box */
	public $box;

	/**
	 * Products bought in the same orders as this one (cached a day).
	 *
	 * @param int $product_id Product id.
	 * @param int $limit      Count.
	 * @return int[]
	 */
	public function from_orders( $product_id, $limit ) {
		$key = 'sg_fbt_' . $product_id;
		$ids = get_transient( $key );
		if ( false === $ids ) {
			global $wpdb;
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb->prefix.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT b.product_id FROM {$wpdb->prefix}wc_order_product_lookup a JOIN {$wpdb->prefix}wc_order_product_lookup b ON a.order_id = b.order_id AND b.product_id <> a.product_id WHERE a.product_id = %d GROUP BY b.product_id ORDER BY COUNT(*) DESC LIMIT 10", $product_id ) );
			// phpcs:enable
			$ids = array_map( 'intval', (array) $ids );
			set_transient( $key, $ids, DAY_IN_SECONDS );
		}
		return array_slice( $ids, 0, $limit );
	}

	/**
	 * The discount a product offers when its set is bought: array( type percent|fixed, amount ).
	 *
	 * @param WC_Product $product Main product.
	 * @param int        $size    Products in the set bought; 0 = the whole box.
	 */
	public function discount_of( $product, $size = 0 ) {
		$own    = (string) $product->get_meta( '_sg_fbt_discount' );
		$amount = '' !== $own ? (float) $own : (float) $this->opt( 'discount', 0 );
		$type   = '' !== $own ? (string) $product->get_meta( '_sg_fbt_discount_type' ) : (string) $this->opt( 'discount_type', 'percent' );
		$type   = 'fixed' === $type ? 'fixed' : 'percent';
		$amount = max( 0, 'percent' === $type ? min( 90, $amount ) : $amount );
		/**
		 * The set discount of a product.
		 *
		 * @param array      $discount type, amount.
		 * @param WC_Product $product  Product.
		 * @param int        $size     Products in the set, 0 = the whole box.
		 */
		return (array) apply_filters( 'shopglut_fbt_discount', array( 'type' => $type, 'amount' => $amount ), $product, (int) $size );
	}

	/**
	 * A price cut typed as "10%" or "5".
	 *
	 * @return array|null type, amount.
	 */
	public static function cut( $text ) {
		$text = trim( str_replace( ',', '.', (string) $text ) );
		if ( ! preg_match( '/^(\d+(?:\.\d+)?)\s*(%?)$/', $text, $m ) || (float) $m[1] <= 0 ) {
			return null;
		}
		return array( 'type' => '%' === $m[2] ? 'percent' : 'fixed', 'amount' => '%' === $m[2] ? min( 100, (float) $m[1] ) : (float) $m[1] );
	}

	/** Money off one unit of a price. */
	public static function off( $cut, $price ) {
		if ( ! $cut ) {
			return 0.0;
		}
		return 'percent' === $cut['type'] ? $price * $cut['amount'] / 100 : min( $price, $cut['amount'] );
	}

	/** The cuts set on a product's own items: item product ID => cut; key "main" cuts the product itself. */
	public function item_cuts( $main ) {
		$out = array();
		foreach ( array_filter( (array) $main->get_meta( '_sg_fbt_items' ) ) as $id => $text ) {
			$cut = self::cut( $text );
			if ( $cut ) {
				$out[ $id ] = $cut;
			}
		}
		return $out;
	}

	/** Whether a product can be in the box. */
	public function sellable( $item ) {
		return $item && ( $item->is_type( 'simple' ) || $item->is_type( 'variation' ) || $item->is_type( 'variable' ) ) && $item->is_purchasable() && $item->is_in_stock()
			&& 'publish' === get_post_status( $item->get_parent_id() ? $item->get_parent_id() : $item->get_id() )
			&& ( ! $item->is_type( 'variation' ) || ! in_array( '', $item->get_variation_attributes(), true ) );
	}

	/** "category:slug = 1, 2" lines (a bare slug means a category). */
	public static function parse_rules( $text ) {
		$out = array();
		foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
			$parts = array_map( 'trim', explode( '=', $line, 2 ) );
			if ( ! isset( $parts[1] ) || '' === $parts[0] ) {
				continue;
			}
			$key = array_map( 'trim', explode( ':', $parts[0], 2 ) );
			$tax = isset( $key[1] ) ? ( array( 'category' => 'product_cat', 'tag' => 'product_tag', 'brand' => 'product_brand' )[ strtolower( $key[0] ) ] ?? '' ) : 'product_cat';
			$ids = array_values( array_filter( array_map( 'absint', explode( ',', $parts[1] ) ) ) );
			if ( $tax && $ids ) {
				$out[] = array( 'tax' => $tax, 'slug' => sanitize_title( $key[1] ?? $key[0] ), 'ids' => $ids );
			}
		}
		return $out;
	}

	/** Products a rule gives to this product, or none. */
	private function rule_ids( $product ) {
		$text = (string) $this->opt( 'rules', '' );
		// "pro_rules" is where category rules were kept when they were part of Pro.
		if ( '' === trim( $text ) ) {
			$text = (string) $this->opt( 'pro_rules', '' );
		}
		$all    = (bool) $this->opt( 'rules_all', 0 );
		$out    = array();
		foreach ( self::parse_rules( $text ) as $rule ) {
			if ( taxonomy_exists( $rule['tax'] ) && has_term( $rule['slug'], $rule['tax'], $product->get_id() ) ) {
				$out = array_merge( $out, $rule['ids'] );
				if ( ! $all ) {
					break;
				}
			}
		}
		return $out;
	}

	/** Whether the owner switched the box off for this product or visitor. */
	public function hidden_for( $product ) {
		if ( 'yes' === $product->get_meta( '_sg_fbt_off' ) ) {
			return true;
		}
		$ids = array_filter( array_map( 'absint', explode( ',', (string) $this->opt( 'exclude_ids', '' ) ) ) );
		if ( in_array( $product->get_id(), $ids, true ) ) {
			return true;
		}
		$slugs = array_filter( array_map( 'sanitize_title', explode( ',', (string) $this->opt( 'exclude_categories', '' ) ) ) );
		if ( $slugs && has_term( $slugs, 'product_cat', $product->get_id() ) ) {
			return true;
		}
		$roles = array_filter( array_map( 'sanitize_key', explode( ',', (string) $this->opt( 'roles', '' ) ) ) );
		if ( $roles ) {
			$user = wp_get_current_user();
			return $user->exists() ? ! array_intersect( $roles, $user->roles ) : ! in_array( 'guest', $roles, true );
		}
		return false;
	}

	/**
	 * Suggested products that can be bought: those chosen on the product, else a rule, else the chosen source.
	 *
	 * @param WC_Product $product Product.
	 * @return WC_Product[]
	 */
	public function suggestions( $product ) {
		$limit  = max( 1, min( 8, (int) $this->opt( 'count', 2 ) ) );
		$source = $this->opt( 'source', 'orders' );
		$chosen = array_filter( array_map( 'absint', (array) $product->get_meta( '_sg_fbt_ids' ) ) );
		$rule   = $chosen ? array() : $this->rule_ids( $product );
		if ( $chosen ) {
			$ids   = $chosen;
			$limit = 8;
		} elseif ( $rule ) {
			$ids = $rule;
		} else {
			$ids = array();
			if ( 'orders' === $source ) {
				$ids = $this->from_orders( $product->get_id(), 10 );
			}
			if ( 'cross' === $source ) {
				$ids = $product->get_cross_sell_ids();
			}
			if ( 'related' === $source ) {
				$ids = wc_get_related_products( $product->get_id(), 12 );
			}
			$ids = array_merge( $ids, $product->get_upsell_ids() );
			if ( 'category' === $source || ( ! $ids && $this->opt( 'fallback_category', 0 ) ) ) {
				$ids = array_merge(
					$ids,
					// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A short, fixed list of items to leave out.
					wc_get_products( array( 'status' => 'publish', 'limit' => 12, 'return' => 'ids', 'exclude' => array( $product->get_id() ), 'orderby' => 'popularity', 'product_category_id' => $product->get_category_ids() ? $product->get_category_ids() : array( 0 ) ) )
				);
			}
		}
		$ids = (array) apply_filters( 'shopglut_fbt_ids', $ids, $product );
		$out = array();
		foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
			$item = wc_get_product( $id );
			if ( $this->sellable( $item ) && $item->get_id() !== $product->get_id() && ( $item->is_type( 'variation' ) || $item->is_visible() ) ) {
				$out[] = $item;
			}
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
		return $out;
	}

	public function show() {
		global $product;
		if ( $this->box && $product ) {
			$this->box->show( $product );
		}
	}

	/** The product page hook. On page designs the design's bundle place is used instead. */
	public function hook_show() {
		if ( ! ShopGlut_Slots::held( 'bought-together' ) ) {
			$this->show();
		}
	}

	public function design_slots() {
		return array( 'bought_together' => array( $this, 'show' ) );
	}

	/** The box as a product tab. */
	public function tab( $tabs ) {
		global $product;
		if ( $product && $this->sellable( $product ) && ! $this->hidden_for( $product ) && $this->suggestions( $product ) ) {
			$tabs['sg_fbt'] = array(
				'title'    => $this->title_of( $product ),
				'priority' => 25,
				'callback' => array( $this, 'show' ),
			);
		}
		return $tabs;
	}

	public function title_of( $product ) {
		$own = (string) $product->get_meta( '_sg_fbt_title' );
		return '' !== $own ? $own : $this->text( 'title', __( 'Frequently bought together', 'shopglut' ) );
	}

	/**
	 * Add the ticked products to the cart. When enough of the box was added, the cart is told so.
	 *
	 * @return int Added count.
	 */
	public function add_to_cart() {
		if ( empty( $_POST['sg_fbt'] ) || ! isset( $_POST['sg_fbt_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sg_fbt_nonce'] ) ), 'sg_fbt' ) || ! WC()->cart ) {
			return 0;
		}
		$ids        = array_unique( array_map( 'absint', (array) wp_unslash( $_POST['sg_fbt'] ) ) );
		$quantities = isset( $_POST['sg_fbt_qty'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['sg_fbt_qty'] ) ) : array();
		$variations = isset( $_POST['sg_fbt_var'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['sg_fbt_var'] ) ) : array();
		$attributes = isset( $_POST['sg_fbt_attr'] ) ? (array) map_deep( wp_unslash( $_POST['sg_fbt_attr'] ), 'sanitize_text_field' ) : array();
		$main       = wc_get_product( isset( $_POST['sg_fbt_main'] ) ? absint( $_POST['sg_fbt_main'] ) : 0 );
		$box        = array();
		if ( $main ) {
			$box = array_merge( array( $main->get_id() ), array_map( static function ( $p ) { return $p->get_id(); }, $this->suggestions( $main ) ) );
		}
		$added = array();
		$count = 0;
		foreach ( array_slice( $ids, 0, 10 ) as $id ) {
			$p = wc_get_product( $id );
			if ( ! $this->sellable( $p ) ) {
				continue;
			}
			$qty = $this->opt( 'quantity', 0 ) ? max( 1, min( 999, $quantities[ $id ] ?? 1 ) ) : 1;
			// Lines that came from a box remember the product whose page it was on.
			$data = $main && in_array( $id, $box, true ) && $id !== $main->get_id() ? array( 'sg_fbt_with' => $main->get_id() ) : array();
			if ( $p->is_type( 'variation' ) ) {
				$line_id = $id;
				$key     = WC()->cart->add_to_cart( $p->get_parent_id(), $qty, $id, $p->get_variation_attributes(), $data );
			} elseif ( $p->is_type( 'variable' ) ) {
				$line_id = $variations[ $id ] ?? 0;
				$child   = wc_get_product( $line_id );
				if ( ! $child || $child->get_parent_id() !== $id ) {
					/* translators: %s: product name. */
					wc_add_notice( sprintf( __( 'Choose the options of %s.', 'shopglut' ), $p->get_name() ), 'error' );
					continue;
				}
				// WooCommerce checks the chosen values against the variation.
				$key = WC()->cart->add_to_cart( $id, $qty, $line_id, (array) ( $attributes[ $id ] ?? array() ), $data );
			} else {
				$line_id = $id;
				$key     = WC()->cart->add_to_cart( $id, $qty, 0, array(), $data );
			}
			if ( $key ) {
				++$count;
				$added[ $id ] = $line_id;
			}
		}
		if ( $main && WC()->session ) {
			$in_box = array_intersect_key( $added, array_flip( $box ) );
			$need   = (int) $this->opt( 'discount_min', 0 );
			$need   = $need > 1 ? min( $need, count( $box ) ) : count( $box );
			// The set is remembered only when enough of the box was added, including the page's product.
			if ( isset( $in_box[ $main->get_id() ] ) && count( $in_box ) >= $need && count( $in_box ) > 1 ) {
				$sets = (array) WC()->session->get( 'sg_fbt_sets', array() );
				$list = array_values( $in_box );
				sort( $list );
				$sets[ $main->get_id() . ':' . implode( '-', $list ) ] = array( 'main' => $main->get_id(), 'ids' => $list );
				WC()->session->set( 'sg_fbt_sets', $sets );
			}
		}
		if ( $count && $main ) {
			do_action( 'shopglut_fbt_added', $main, $count );
		}
		if ( $count && ! defined( 'SHOPGLUT_TESTING' ) ) {
			$after = (string) $this->opt( 'after_add', 'cart' );
			$to    = wc_get_cart_url();
			if ( 'stay' === $after ) {
				wc_add_notice( __( 'The ticked products were added to your cart.', 'shopglut' ), 'success' );
				$to = wp_get_referer() ? wp_get_referer() : get_permalink( $main ? $main->get_id() : 0 );
			}
			/** Where the browser goes after the box was added. */
			wp_safe_redirect( apply_filters( 'shopglut_fbt_redirect', $to ) );
			exit;
		}
		return $count;
	}

	/**
	 * Discount of each set that is still complete in the cart. A product counted for one set is not counted again.
	 *
	 * @param array $sets   Key => array( main, ids ), or the older main ID => IDs.
	 * @param array $lines  Cart lines: product or variation ID => array( qty, unit price ).
	 * @return array Key => money off.
	 */
	public function set_discounts( $sets, $lines ) {
		$out  = array();
		$left = array_map( static function ( $l ) { return $l[0]; }, $lines );
		foreach ( $sets as $key => $set ) {
			$main_id = isset( $set['ids'] ) ? $set['main'] : $key;
			$ids     = isset( $set['ids'] ) ? $set['ids'] : $set;
			$main    = wc_get_product( $main_id );
			if ( ! $main ) {
				continue;
			}
			$discount = $this->discount_of( $main, count( $ids ) );
			if ( $discount['amount'] <= 0 ) {
				continue;
			}
			// As many whole sets as the cart holds.
			$times = PHP_INT_MAX;
			$sum   = 0;
			foreach ( $ids as $id ) {
				$times = min( $times, (int) ( $left[ $id ] ?? 0 ) );
				$sum  += (float) ( $lines[ $id ][1] ?? 0 );
			}
			if ( $times < 1 || PHP_INT_MAX === $times ) {
				continue;
			}
			foreach ( $ids as $id ) {
				$left[ $id ] -= $times;
			}
			$off         = 'percent' === $discount['type'] ? $sum * $discount['amount'] / 100 : min( $sum, (float) $discount['amount'] );
			$out[ $key ] = round( $off * $times, wc_get_price_decimals() );
		}
		return $out;
	}

	/**
	 * Per-item cuts: a boxed item is cheaper while the page's product is in the cart, and that product can be
	 * cheaper while one of its items is.
	 *
	 * @param array $items Cart items.
	 * @return float
	 */
	public function item_discounts( $items ) {
		$qty = array();
		foreach ( $items as $item ) {
			$qty[ $item['product_id'] ] = ( $qty[ $item['product_id'] ] ?? 0 ) + $item['quantity'];
		}
		$total  = 0.0;
		$linked = array();
		$cuts   = array();
		foreach ( $items as $item ) {
			$main_id = (int) ( $item['sg_fbt_with'] ?? 0 );
			if ( ! $main_id || empty( $qty[ $main_id ] ) ) {
				continue;
			}
			if ( ! isset( $cuts[ $main_id ] ) ) {
				$main             = wc_get_product( $main_id );
				$cuts[ $main_id ] = $main ? $this->item_cuts( $main ) : array();
			}
			$linked[ $main_id ] = ( $linked[ $main_id ] ?? 0 ) + $item['quantity'];
			$cut                = $cuts[ $main_id ][ $item['variation_id'] ] ?? $cuts[ $main_id ][ $item['product_id'] ] ?? null;
			$total             += self::off( $cut, (float) $item['data']->get_price() ) * min( $item['quantity'], $qty[ $main_id ] );
		}
		foreach ( $linked as $main_id => $with ) {
			if ( empty( $cuts[ $main_id ]['main'] ) ) {
				continue;
			}
			$left = min( $with, $qty[ $main_id ] );
			foreach ( $items as $item ) {
				if ( (int) $item['product_id'] === $main_id && $left > 0 ) {
					$units  = min( $left, $item['quantity'] );
					$total += self::off( $cuts[ $main_id ]['main'], (float) $item['data']->get_price() ) * $units;
					$left  -= $units;
				}
			}
		}
		return round( $total, wc_get_price_decimals() );
	}

	/** The discount shows as its own line in the cart. */
	public function cart_discount( $cart ) {
		$sets  = WC()->session ? (array) WC()->session->get( 'sg_fbt_sets', array() ) : array();
		$lines = array();
		foreach ( $cart->get_cart() as $item ) {
			$id           = $item['variation_id'] ? $item['variation_id'] : $item['product_id'];
			$unit         = (float) $item['data']->get_price();
			$lines[ $id ] = array( ( $lines[ $id ][0] ?? 0 ) + $item['quantity'], $unit );
		}
		$total = ( $sets ? array_sum( $this->set_discounts( $sets, $lines ) ) : 0 ) + $this->item_discounts( $cart->get_cart() );
		$total = min( $total, (float) $cart->get_subtotal() );
		if ( $total > 0 ) {
			// Taxed like the goods it reduces.
			$cart->add_fee( $this->text( 'fee_label', __( 'Bought together discount', 'shopglut' ) ), -$total, wc_tax_enabled(), '' );
		}
	}

	/** "Bought together with: X" under a cart line. */
	public function line_note( $data, $item ) {
		if ( ! empty( $item['sg_fbt_with'] ) && $this->opt( 'show_with', 0 ) ) {
			$data[] = array(
				'key'   => $this->text( 'with_label', __( 'Bought together with', 'shopglut' ) ),
				'value' => wp_strip_all_tags( get_the_title( $item['sg_fbt_with'] ) ),
			);
		}
		return $data;
	}

	public function order_line( $line, $key, $values ) {
		if ( ! empty( $values['sg_fbt_with'] ) ) {
			$line->add_meta_data( '_sg_fbt_with', (int) $values['sg_fbt_with'], true );
			// A second, visible line for the order and its emails.
			if ( $this->opt( 'show_with', 0 ) ) {
				$line->add_meta_data( $this->text( 'with_label', __( 'Bought together with', 'shopglut' ) ), wp_strip_all_tags( get_the_title( $values['sg_fbt_with'] ) ), true );
			}
		}
	}

	/** Taking the main product out can take its boxed items with it. */
	public function remove_with_main( $key, $cart ) {
		static $busy = false;
		$gone = $cart->removed_cart_contents[ $key ] ?? array();
		if ( $busy || empty( $gone['product_id'] ) || ! $this->opt( 'remove_with_main', 0 ) ) {
			return;
		}
		$linked = array();
		foreach ( $cart->get_cart() as $other => $item ) {
			if ( (int) $item['product_id'] === (int) $gone['product_id'] ) {
				return;
			}
			if ( (int) ( $item['sg_fbt_with'] ?? 0 ) === (int) $gone['product_id'] ) {
				$linked[] = $other;
			}
		}
		$busy = true;
		foreach ( $linked as $other ) {
			$cart->remove_cart_item( $other );
		}
		$busy = false;
	}

	/**
	 * Shortcode [shopglut_bought_together id=""]: the same output as on the product page, anywhere.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		return $this->shortcode_for_product( $atts, array( $this, 'show' ) );
	}
}

return 'ShopGlut_Module_Bought_Together';
