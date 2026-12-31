<?php
/**
 * Cart, checkout, My Account and order received pages of a design.
 *
 * Cart, checkout and account use WooCommerce's own forms (the classic shortcodes), arranged and styled by
 * the design, so coupons, shipping, gateways and extensions keep working.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Design_Flow class.
 */
class ShopGlut_Design_Flow extends ShopGlut_Design_View {

	/**
	 * Step indicator: bag, details, done.
	 *
	 * @param int $current Current step.
	 * @return string
	 */
	private function steps( $current ) {
		$kind = $this->r( 'steps', '' );
		if ( ! $kind || ! $this->show( 'steps' ) ) {
			return '';
		}
		$names = array( __( 'Bag', 'shopglut' ), __( 'Details', 'shopglut' ), __( 'Done', 'shopglut' ) );
		$out   = '';
		foreach ( $names as $i => $name ) {
			$n    = $i + 1;
			$out .= '<li class="' . ( $n < $current ? 'done' : ( $n === $current ? 'on' : '' ) ) . '"><b>' . ( $n < $current ? self::icon( 'check' ) : $n ) . '</b><span>' . esc_html( $name ) . '</span></li>';
		}
		return '<div class="wrap sgd-steps"><ol class="steps steps-' . esc_attr( $kind ) . '">' . $out . '</ol></div>';
	}

	/**
	 * Lowest "minimum order amount" of an enabled free shipping method (0 = none).
	 *
	 * @return float
	 */
	private static function free_shipping_minimum() {
		if ( ! WC()->cart || ! WC()->cart->needs_shipping() ) {
			return 0;
		}
		$packages = WC()->cart->get_shipping_packages();
		if ( ! $packages ) {
			return 0;
		}
		$zone = WC_Shipping_Zones::get_zone_matching_package( reset( $packages ) );
		$min  = 0;
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( 'free_shipping' === $method->id && in_array( $method->requires, array( 'min_amount', 'either' ), true ) && $method->min_amount > 0 ) {
				$min = $min ? min( $min, (float) $method->min_amount ) : (float) $method->min_amount;
			}
		}
		return $min;
	}

	/** Free shipping progress, from the shop's real free shipping rule. @return string */
	private function free_bar() {
		$min = self::free_shipping_minimum();
		if ( ! $min ) {
			return '';
		}
		$have = (float) WC()->cart->get_displayed_subtotal() - (float) WC()->cart->get_discount_total();
		$left = max( 0, $min - $have );
		/* translators: %s: amount */
		$text = $left ? sprintf( __( 'Add %s more for free shipping.', 'shopglut' ), wc_price( $left ) ) : esc_html__( 'Your order ships free.', 'shopglut' );
		return '<div class="freebar">' . self::icon( 'truck' ) . '<div><p>' . wp_kses_post( $text ) . '</p><i class="bar"><u style="width:' . (int) min( 100, $have / $min * 100 ) . '%"></u></i></div></div>';
	}

	/**
	 * A block of the page above the main part.
	 *
	 * @return string
	 */
	private function notices_block() {
		if ( ! $this->show( 'notices' ) ) {
			return '';
		}
		$before = (array) $this->r( 'before', array() );
		$out    = '';
		if ( in_array( 'freebar', $before, true ) || in_array( 'freebar-done', $before, true ) ) {
			$out .= $this->free_bar();
		}
		return $out ? '<div class="sgd-before">' . $out . '</div>' : '';
	}

	/**
	 * Suggestions from the cart's cross-sells, as design cards.
	 *
	 * @return string
	 */
	private function cross_sells() {
		if ( ! $this->has_slot( 'cross_sells' ) || ! $this->show( 'cross' ) || ! WC()->cart ) {
			return '';
		}
		$products = self::products( array_slice( WC()->cart->get_cross_sells(), 0, 8 ) );
		$card     = $this->r( 'card', 'minimal' );
		$body     = $this->grid( $products, $card, 4 );
		if ( $body && in_array( 'cross-rail', (array) $this->r( 'below', array() ), true ) ) {
			$body = preg_replace( '/^<div class="grid g\d">/', '<div class="rail">', $body );
		}
		return $this->section( $this->heading( 'cross', __( 'You may be interested in', 'shopglut' ) ), $body, 'sgd-cross' );
	}

	/** Saved products under the cart, on designs with a wishlist place there (Wishlist module). @return string */
	private function saved_for_later() {
		if ( ! $this->show( 'saved' ) || ! $this->has_slot( 'wishlist' ) || ! shopglut_module_enabled( 'wishlist' ) || ! shortcode_exists( 'shopglut_wishlist' ) ) {
			return '';
		}
		// A design that names the block in its recipe always shows it; every other cart shows it once something is saved.
		if ( ! in_array( 'wishlist', (array) $this->r( 'below', array() ), true ) && ! self::has_saved() ) {
			return '';
		}
		return $this->section( $this->heading( 'saved', __( 'Saved products', 'shopglut' ) ), do_shortcode( '[shopglut_wishlist]' ), 'sgd-saved' );
	}

	/** Whether the visitor has saved a product (Wishlist module). @return bool */
	private static function has_saved() {
		return class_exists( 'ShopGlut_Wishlist' ) && ShopGlut_Wishlist::visitor_has_items();
	}

	/** Cart page. @return string */
	public function cart() {
		remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
		$empty = ! WC()->cart || WC()->cart->is_empty();
		$html  = $this->open();
		$html .= $this->title_area( __( 'Your cart', 'shopglut' ) );
		$html .= $this->steps( 1 );
		$html .= '<div class="wrap sgd-cart">' . ( $empty ? '' : $this->notices_block() ) . do_shortcode( '[woocommerce_cart]' ) . '</div>';
		$html .= $this->saved_for_later();
		$html .= $empty ? '' : $this->cross_sells();
		return $html . $this->perks( 'row' ) . $this->close();
	}

	/** Checkout page. @return string */
	public function checkout() {
		$html  = $this->open();
		$html .= $this->title_area( __( 'Checkout', 'shopglut' ) );
		$html .= $this->steps( 2 );
		$html .= '<div class="wrap sgd-checkout">' . $this->notices_block() . do_shortcode( '[woocommerce_checkout]' ) . '</div>';
		return $html . $this->perks( 'row' ) . $this->close();
	}

	/** My Account page: sign in, or the account. @return string */
	public function account() {
		$out = ! is_user_logged_in();
		if ( ! $out ) {
			add_action( 'woocommerce_account_dashboard', array( $this, 'dashboard' ), 5 );
		}
		$body = do_shortcode( '[woocommerce_my_account]' );
		$html = $this->open();
		$html .= $this->title_area( $out ? __( 'Sign in', 'shopglut' ) : __( 'My account', 'shopglut' ) );
		if ( $out ) {
			$benefits = '';
			foreach ( $this->lines( 'signin', 'benefit_lines' ) as $line ) {
				$part      = array_map( 'trim', explode( '|', $line, 2 ) );
				$benefits .= '<li>' . self::icon( 'check' ) . '<span><b>' . esc_html( $part[0] ) . '</b>' . ( isset( $part[1] ) ? '<small>' . esc_html( $part[1] ) . '</small>' : '' ) . '</span></li>';
			}
			$html .= '<div class="wrap sgd-auth">' . ( $benefits ? '<ul class="sgd-benefits">' . $benefits . '</ul>' : '' ) . $body . '</div>';
		} else {
			$html .= '<div class="wrap sgd-account">' . $body . '</div>';
		}
		return $html . $this->close();
	}

	/**
	 * The design's dashboard blocks, from the customer's real orders and addresses.
	 *
	 * @return void
	 */
	public function dashboard() {
		if ( ! $this->show( 'dashboard' ) ) {
			return;
		}
		$user   = wp_get_current_user();
		$orders = wc_get_orders(
			array(
				'customer_id' => $user->ID,
				'limit'       => 5,
			)
		);
		$out    = '';
		$blocks = (array) $this->r( 'dash', array() );
		// Places every account design has: the latest order's parcel and the saved products (each shows only with something to show).
		if ( ! in_array( 'track', $blocks, true ) && $this->has_slot( 'order_tracking' ) ) {
			$blocks[] = 'parcel';
		}
		if ( ! in_array( 'saved', $blocks, true ) && $this->has_slot( 'wishlist' ) ) {
			$blocks[] = 'savedextra';
		}
		foreach ( $blocks as $block ) {
			$method = 'dash_' . preg_replace( '/[^a-z]/', '', $block );
			if ( method_exists( $this, $method ) ) {
				$out .= $this->$method( $user, $orders );
			}
		}
		echo $out ? '<div class="sgd-dash">' . $out . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by each block.
	}

	/** Greeting. @return string */
	private function dash_hello( $user ) {
		/* translators: %s: customer name */
		return '<div class="sgd-hello"><h2>' . esc_html( sprintf( __( 'Hello, %s', 'shopglut' ), $user->display_name ) ) . '</h2></div>';
	}

	/** Order numbers. @return string */
	private function dash_stats( $user, $orders ) {
		$open = wc_get_orders(
			array(
				'customer_id' => $user->ID,
				'status'      => array( 'pending', 'processing', 'on-hold' ),
				'return'      => 'ids',
				'limit'       => -1,
			)
		);
		$cells = array(
			array( 'box', wc_get_customer_order_count( $user->ID ), __( 'Orders', 'shopglut' ) ),
			array( 'truck', count( $open ), __( 'In progress', 'shopglut' ) ),
			array( 'card', wc_price( wc_get_customer_total_spent( $user->ID ) ), __( 'Spent', 'shopglut' ) ),
		);
		$out = '';
		foreach ( $cells as $c ) {
			$out .= '<li>' . self::icon( $c[0] ) . '<span><b>' . wp_kses_post( (string) $c[1] ) . '</b><small>' . esc_html( $c[2] ) . '</small></span></li>';
		}
		return '<ul class="sgd-stats">' . $out . '</ul>';
	}

	/** Recent orders table. @return string */
	private function dash_orders( $user, $orders ) {
		if ( ! $orders ) {
			return '';
		}
		$rows = '';
		foreach ( $orders as $order ) {
			$rows .= '<tr><td><a href="' . esc_url( $order->get_view_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a></td><td>' . esc_html( wc_format_datetime( $order->get_date_created() ) ) . '</td><td><span class="sgd-status s-' . esc_attr( $order->get_status() ) . '">' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</span></td><td>' . wp_kses_post( $order->get_formatted_order_total() ) . '</td></tr>';
		}
		return '<div class="sgd-block"><h3>' . esc_html__( 'Recent orders', 'shopglut' ) . '</h3><div class="tscroll"><table class="shop_table"><thead><tr><th>' . esc_html__( 'Order', 'shopglut' ) . '</th><th>' . esc_html__( 'Date', 'shopglut' ) . '</th><th>' . esc_html__( 'Status', 'shopglut' ) . '</th><th>' . esc_html__( 'Total', 'shopglut' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div></div>';
	}

	/** Orders as cards with product photos. @return string */
	private function dash_ordercards( $user, $orders ) {
		$out = '';
		foreach ( $orders as $order ) {
			$pics = '';
			foreach ( array_slice( $order->get_items(), 0, 4 ) as $item ) {
				$p     = $item->get_product();
				$pics .= $p ? $p->get_image( 'woocommerce_gallery_thumbnail' ) : '';
			}
			$out .= '<a class="sgd-ordercard" href="' . esc_url( $order->get_view_order_url() ) . '"><span class="row"><b>#' . esc_html( $order->get_order_number() ) . '</b><span class="sgd-status s-' . esc_attr( $order->get_status() ) . '">' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</span></span><span class="pics">' . $pics . '</span><span class="row"><small>' . esc_html( wc_format_datetime( $order->get_date_created() ) ) . '</small>' . wp_kses_post( $order->get_formatted_order_total() ) . '</span></a>';
		}
		return $out ? '<div class="sgd-ordercards">' . $out . '</div>' : '';
	}

	/** Saved addresses. @return string */
	private function dash_addresses( $user ) {
		$out = '';
		foreach ( array(
			'billing'  => __( 'Billing address', 'shopglut' ),
			'shipping' => __( 'Shipping address', 'shopglut' ),
		) as $type => $label ) {
			$address = wc_get_account_formatted_address( $type, $user->ID );
			$out    .= '<div class="sgd-block"><h3>' . esc_html( $label ) . '</h3><address>' . ( $address ? wp_kses_post( $address ) : esc_html__( 'Not added yet.', 'shopglut' ) ) . '</address><a href="' . esc_url( wc_get_endpoint_url( 'edit-address', $type, wc_get_page_permalink( 'myaccount' ) ) ) . '">' . esc_html__( 'Edit', 'shopglut' ) . '</a></div>';
		}
		return '<div class="sgd-two">' . $out . '</div>';
	}

	/** Account details. @return string */
	private function dash_info( $user ) {
		return '<div class="sgd-block"><h3>' . esc_html__( 'Your details', 'shopglut' ) . '</h3><p><b>' . esc_html( trim( $user->first_name . ' ' . $user->last_name ) ?: $user->display_name ) . '</b><br>' . esc_html( $user->user_email ) . '</p><a href="' . esc_url( wc_get_endpoint_url( 'edit-account', '', wc_get_page_permalink( 'myaccount' ) ) ) . '">' . esc_html__( 'Edit details', 'shopglut' ) . '</a></div>';
	}

	/** The account details block of the "details" designs. @return string */
	private function dash_details( $user ) {
		return $this->dash_info( $user );
	}

	/** Account menu as tiles. @return string */
	private function dash_tiles() {
		$out = '';
		foreach ( wc_get_account_menu_items() as $endpoint => $label ) {
			if ( in_array( $endpoint, array( 'dashboard', 'customer-logout' ), true ) ) {
				continue;
			}
			$out .= '<a href="' . esc_url( wc_get_account_endpoint_url( $endpoint ) ) . '">' . self::icon( 'orders' === $endpoint ? 'box' : ( 'edit-address' === $endpoint ? 'pin' : 'user' ) ) . '<b>' . esc_html( $label ) . '</b></a>';
		}
		return '<div class="sgd-tiles">' . $out . '</div>';
	}

	/** Status of the latest order. @return string */
	private function dash_track( $user, $orders ) {
		return $orders ? '<div class="sgd-block"><h3>' . esc_html( sprintf( /* translators: %s: order number */ __( 'Order #%s', 'shopglut' ), $orders[0]->get_order_number() ) ) . '</h3>' . $this->timeline( $orders[0] ) . '</div>' : '';
	}

	/** The latest order's courier and tracking number, for dashboards without an order steps block. @return string */
	private function dash_parcel( $user, $orders ) {
		$parcel = $orders ? ShopGlut_Slots::draw( 'order_tracking', null, $orders[0] ) : '';
		return $parcel ? '<div class="sgd-block"><h3>' . esc_html( sprintf( /* translators: %s: order number */ __( 'Order #%s', 'shopglut' ), $orders[0]->get_order_number() ) ) . '</h3>' . $parcel . '</div>' : '';
	}

	/** Saved products on dashboards that have no block of their own for them. @return string */
	private function dash_savedextra() {
		return self::has_saved() ? $this->dash_saved() : '';
	}

	/** Downloads the customer owns. @return string */
	private function dash_downloads() {
		$out = '';
		foreach ( array_slice( WC()->customer->get_downloadable_products(), 0, 5 ) as $d ) {
			$out .= '<li><a href="' . esc_url( $d['download_url'] ) . '">' . esc_html( $d['product_name'] . ' — ' . $d['download_name'] ) . '</a></li>';
		}
		return $out ? '<div class="sgd-block"><h3>' . esc_html__( 'Your downloads', 'shopglut' ) . '</h3><ul>' . $out . '</ul></div>' : '';
	}

	/** The owner's reward message. @return string */
	private function dash_reward() {
		$text = (string) $this->opt( 'dashboard', 'reward_text' );
		return $text ? '<div class="sgd-reward">' . self::icon( 'gift' ) . '<p>' . esc_html( $text ) . '</p></div>' : '';
	}

	/** Saved (wishlist) products, when the Wishlist module is on. @return string */
	private function dash_saved() {
		if ( ! shopglut_module_enabled( 'wishlist' ) || ! shortcode_exists( 'shopglut_wishlist' ) ) {
			return '';
		}
		return '<div class="sgd-block"><h3>' . esc_html__( 'Saved products', 'shopglut' ) . '</h3>' . do_shortcode( '[shopglut_wishlist]' ) . '</div>';
	}

	/**
	 * Where an order is: received, preparing, completed.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	private function timeline( $order ) {
		$status = $order->get_status();
		if ( in_array( $status, array( 'cancelled', 'refunded', 'failed' ), true ) ) {
			return '<p class="sgd-status s-' . esc_attr( $status ) . '">' . esc_html( wc_get_order_status_name( $status ) ) . '</p>';
		}
		$at    = 'completed' === $status ? 3 : ( 'processing' === $status ? 2 : 1 );
		$names = array( __( 'Order received', 'shopglut' ), __( 'Being prepared', 'shopglut' ), __( 'Completed', 'shopglut' ) );
		$out   = '';
		foreach ( $names as $i => $name ) {
			$out .= '<li class="' . ( $i < $at ? 'done' : '' ) . '"><b>' . ( $i < $at ? self::icon( 'check' ) : ( $i + 1 ) ) . '</b><span>' . esc_html( $name ) . '</span></li>';
		}
		return '<ol class="steps steps-line sgd-timeline">' . $out . '</ol>' . ShopGlut_Slots::draw( 'order_tracking', null, $order );
	}

	/**
	 * Order received page.
	 *
	 * @param WC_Order $order Order (already checked against its key).
	 * @return string
	 */
	public function complete( $order ) {
		$hero  = $this->r( 'hero', 'centre' );
		$title = $this->heading( 'hero', __( 'Thank you. Your order has been received.', 'shopglut' ) );
		/* translators: %s: email */
		$sub    = sprintf( __( 'A confirmation was sent to %s.', 'shopglut' ), $order->get_billing_email() );
		$failed = $order->has_status( 'failed' );
		$closed = $order->has_status( array( 'cancelled', 'refunded' ) );
		// The order number is in the facts strip and the summary block; a design with neither says it under the thank-you.
		$zones    = array_merge( (array) $this->r( 'main', array() ), (array) $this->r( 'aside', array() ), (array) $this->r( 'after', array() ) );
		$numbered = ( $this->r( 'strip', '' ) && $this->show( 'strip' ) ) || ( in_array( 'summary', $zones, true ) && $this->show( 'body' ) );
		if ( ! $numbered ) {
			/* translators: 1: order number, 2: email */
			$sub = sprintf( __( 'Order #%1$s. A confirmation was sent to %2$s.', 'shopglut' ), $order->get_order_number(), $order->get_billing_email() );
		}

		$html = $this->open();
		ob_start();
		do_action( 'woocommerce_before_thankyou', $order->get_id() );
		$before = trim( (string) ob_get_clean() );
		$html  .= $this->title_area( __( 'Order complete', 'shopglut' ) );
		$html  .= $before ? '<div class="wrap">' . $before . '</div>' : '';
		$html  .= $this->steps( 3 );
		if ( $closed ) {
			/* translators: 1: order number, 2: status, for example Cancelled */
			$html .= '<div class="wrap"><p class="woocommerce-info">' . esc_html( sprintf( __( 'Order #%1$s: %2$s.', 'shopglut' ), $order->get_order_number(), wc_get_order_status_name( $order->get_status() ) ) ) . '</p></div>';
		} elseif ( $failed ) {
			$html .= '<div class="wrap"><p class="woocommerce-error">' . esc_html__( 'Your payment did not go through.', 'shopglut' ) . ' <a href="' . esc_url( $order->get_checkout_payment_url() ) . '">' . esc_html__( 'Try the payment again', 'shopglut' ) . '</a></p></div>';
		} elseif ( $this->show( 'hero' ) ) {
			$img = '';
			if ( 'photo' === $hero ) {
				$items = $order->get_items();
				$first = $items ? reset( $items )->get_product() : null;
				$img   = $first ? $first->get_image( 'full' ) : '';
			}
			$html .= '<div class="thanks ' . esc_attr( $hero ) . '">' . $img . '<div class="wrap"><span class="tick okmark">' . self::icon( 'check' ) . '</span><div><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $sub ) . '</p></div></div></div>';
		}
		if ( $this->r( 'strip', '' ) && $this->show( 'strip' ) ) {
			$facts = array(
				__( 'Order', 'shopglut' )   => '#' . $order->get_order_number(),
				__( 'Date', 'shopglut' )    => wc_format_datetime( $order->get_date_created() ),
				__( 'Total', 'shopglut' )   => $order->get_formatted_order_total(),
				__( 'Payment', 'shopglut' ) => $order->get_payment_method_title(),
			);
			$out = '';
			foreach ( $facts as $label => $value ) {
				if ( '' !== (string) $value ) {
					$out .= '<li><small>' . esc_html( $label ) . '</small><b>' . wp_kses_post( $value ) . '</b></li>';
				}
			}
			$html .= '<div class="wrap"><ul class="ostrip ' . esc_attr( $this->r( 'strip' ) ) . '">' . $out . '</ul></div>';
		}

		if ( $this->show( 'body' ) ) {
			$columns = array();
			foreach ( array( 'main', 'aside', 'after' ) as $zone ) {
				$out = '';
				foreach ( (array) $this->r( $zone, array() ) as $block ) {
					$method = 'block_' . preg_replace( '/[^a-z]/', '', $block );
					if ( method_exists( $this, $method ) ) {
						$out .= $this->$method( $order );
					}
				}
				$columns[ $zone ] = $out;
			}
			$layout = $this->r( 'layout', 'centred' );
			$html  .= '<div class="wrap sgd-complete co-' . esc_attr( $layout ) . '"><div class="co-main">' . $columns['main'] . '</div>' . ( $columns['aside'] ? '<aside class="co-aside">' . $columns['aside'] . '</aside>' : '' ) . '</div>';
			$html  .= $columns['after'] ? '<div class="wrap sgd-complete">' . $columns['after'] . '</div>' : '';
			$extra = $this->block_downloads( $order ) . $this->block_note( $order );
			$html .= $extra ? '<div class="wrap sgd-complete">' . $extra . '</div>' : '';
			// A design without order steps still has a place for the courier and tracking number.
			if ( ! in_array( 'timeline', (array) $this->r( 'main', array() ), true ) ) {
				$tracking = ShopGlut_Slots::draw( 'order_tracking', null, $order );
				$html    .= $tracking ? '<div class="wrap sgd-complete">' . $tracking . '</div>' : '';
			}
		}

		// Payment gateways and plugins print here (bank details, tracking codes).
		remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
		ob_start();
		do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
		do_action( 'woocommerce_thankyou', $order->get_id() );
		do_action( 'shopglut_order_complete_after_layout', $order, $this->layout );
		$html .= '<div class="wrap sgd-gateway">' . ob_get_clean() . '</div>';

		if ( in_array( 'cross', (array) $this->r( 'below', array() ), true ) && $this->show( 'cross' ) ) {
			$ids = array();
			foreach ( $order->get_items() as $item ) {
				$p   = $item->get_product();
				$ids = $p ? array_merge( $ids, $p->get_cross_sell_ids(), wc_get_related_products( $p->get_id(), 4 ) ) : $ids;
			}
			$html .= $this->section( $this->heading( 'cross', __( 'You may also like', 'shopglut' ) ), $this->grid( self::products( array_slice( array_unique( $ids ), 0, 4 ) ), $this->r( 'card', 'minimal' ) ), 'sgd-cross' );
		}
		return $html . $this->perks( 'row' ) . $this->close();
	}

	/**
	 * Order tracking page: the lookup form, then the order that was found. The module decides what may be seen.
	 *
	 * @return string
	 */
	public function tracking() {
		$module = ShopGlut_Modules::instance()->get( 'order-tracking' );
		$look   = $module->lookup();
		$order  = $look['order'];

		$html  = $this->open();
		$html .= $this->title_area( __( 'Order tracking', 'shopglut' ) );

		// The form: on its own before a lookup, small and closed above a result.
		$intro = (string) $this->opt( 'form', 'intro_text' );
		$form  = '<h2>' . esc_html( $this->heading( 'form', __( 'Where is my order?', 'shopglut' ) ) ) . '</h2>' . ( $intro ? '<p>' . esc_html( $intro ) . '</p>' : '' ) . $module->form();
		$form .= $look['error'] ? '<p class="sg-track-error" role="alert">' . esc_html( $look['error'] ) . '</p>' : '';
		if ( $order && ! $look['sample'] ) {
			$form = '<details class="sgd-again"><summary>' . esc_html__( 'Track another order', 'shopglut' ) . '</summary>' . $form . '</details>';
		}
		$html .= $this->show( 'form' ) || ! $order ? '<div class="wrap sgd-find sgd-find-' . esc_attr( $this->r( 'form', 'card' ) ) . '">' . $form . '</div>' : '';

		if ( $order ) {
			$html .= $look['sample'] ? '<div class="wrap"><p class="woocommerce-info">' . esc_html__( 'Preview with your latest order. Visitors see the form first.', 'shopglut' ) . '</p></div>' : '';
			$html .= $this->tracked( $module, $order, $look['limited'] );
		}
		$html .= $this->perks( 'row' ) . $this->close();
		return $html . '<style>' . ShopGlut_Module_Order_Tracking::CSS . '</style>';
	}

	/** The found order. @return string */
	private function tracked( $module, $order, $limited ) {
		$html = '';
		if ( $this->r( 'strip', '' ) && $this->show( 'status' ) ) {
			$facts = $limited ? array() : array(
				__( 'Order', 'shopglut' ) => '#' . $order->get_order_number(),
				__( 'Date', 'shopglut' )  => wc_format_datetime( $order->get_date_created() ),
				__( 'Total', 'shopglut' ) => $order->get_formatted_order_total(),
			);
			$facts[ __( 'Status', 'shopglut' ) ] = wc_get_order_status_name( $order->get_status() );
			$out = '';
			foreach ( $facts as $label => $value ) {
				$out .= '<li><small>' . esc_html( $label ) . '</small><b>' . wp_kses_post( $value ) . '</b></li>';
			}
			$html .= '<div class="wrap sgd-facts"><ul class="ostrip ' . esc_attr( $this->r( 'strip' ) ) . '">' . $out . '</ul></div>';
		}

		if ( $this->show( 'steps' ) && ! $order->has_status( array( 'cancelled', 'failed', 'refunded' ) ) ) {
			$steps = '';
			foreach ( $module->steps( $order ) as $i => $step ) {
				$steps .= '<li class="' . ( $step[1] ? 'is-done' : '' ) . '"><b>' . ( $step[1] ? self::icon( 'check' ) : (int) $i + 1 ) . '</b><span>' . esc_html( $step[0] ) . '</span>' . ( $step[1] && $step[2] ? '<small>' . esc_html( $step[2] ) . '</small>' : '' ) . '</li>';
			}
			$html .= '<div class="wrap sgd-progress"><ol class="sgd-trk-steps trk-' . esc_attr( $this->r( 'steps', 'line' ) ) . '">' . $steps . '</ol></div>';
		}

		if ( $this->show( 'body' ) ) {
			$blocks = array(
				'status'  => '<h3>' . esc_html__( 'Status', 'shopglut' ) . '</h3><p><span class="sg-track-status">' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</span></p>',
				'parcels' => $module->tracking_line( $order ),
				'items'   => $limited ? '' : $module->items_html( $order ),
				'address' => $limited ? '' : $module->address_html( $order ),
				'updates' => $limited ? '' : $module->updates( $order ),
				'help'    => '',
				'actions' => $limited ? '' : (string) apply_filters( 'shopglut_tracking_after', '', $order ) . $module->print_button(),
			);
			$help = (string) $this->opt( 'body', 'help_text' );
			if ( $help ) {
				$blocks['help'] = '<h3>' . esc_html__( 'Need help?', 'shopglut' ) . '</h3><p>' . esc_html( $help ) . '</p>';
			}
			$zones = array();
			foreach ( array( 'main', 'aside' ) as $zone ) {
				$out = '';
				foreach ( (array) $this->r( $zone, array() ) as $block ) {
					// The status block only matters where there is no facts strip.
					if ( ! empty( $blocks[ $block ] ) ) {
						$out .= 'actions' === $block ? '<div class="sgd-actions">' . $blocks[ $block ] . '</div>' : '<div class="sgd-block sgd-b-' . $block . '">' . $blocks[ $block ] . '</div>';
					}
				}
				$zones[ $zone ] = $out;
			}
			$html .= '<div class="wrap sgd-complete sgd-tracked sg-track-result co-' . esc_attr( $this->r( 'layout', 'centred' ) ) . '"><div class="co-main">' . $zones['main'] . '</div>' . ( $zones['aside'] ? '<aside class="co-aside">' . $zones['aside'] . '</aside>' : '' ) . '</div>';
		}

		/**
		 * Products to suggest on the tracking page (Pro).
		 *
		 * @param int[]    $ids   Product IDs.
		 * @param WC_Order $order Order.
		 */
		$ids = $limited || ! $this->show( 'cross' ) ? array() : (array) apply_filters( 'shopglut_tracking_suggestions', array(), $order );
		if ( $ids ) {
			$html .= $this->section( $this->heading( 'cross', __( 'You may also like', 'shopglut' ) ), $this->grid( self::products( $ids ), $this->r( 'card', 'minimal' ) ), 'sgd-cross' );
		}
		return $html;
	}

	/** Full order details (WooCommerce's table with addresses off). @return string */
	private function block_details( $order ) {
		return '<div class="sgd-block">' . $this->block_table( $order ) . '</div>';
	}

	/** Files the customer may download now. @return string */
	private function block_downloads( $order ) {
		$out = '';
		if ( $order->has_downloadable_item() && $order->is_download_permitted() ) {
			foreach ( $order->get_downloadable_items() as $file ) {
				$out .= '<li><a href="' . esc_url( $file['download_url'] ) . '">' . esc_html( $file['product_name'] . ' — ' . $file['download_name'] ) . '</a></li>';
			}
		}
		return $out ? '<div class="sgd-block sgd-files"><h3>' . esc_html__( 'Your downloads', 'shopglut' ) . '</h3><ul>' . $out . '</ul></div>' : '';
	}

	/** What the customer wrote at checkout. @return string */
	private function block_note( $order ) {
		$note = trim( (string) $order->get_customer_note() );
		return $note ? '<div class="sgd-block sgd-note"><h3>' . esc_html__( 'Your note', 'shopglut' ) . '</h3><p>' . nl2br( esc_html( $note ) ) . '</p></div>' : '';
	}

	/** Items and totals. @return string */
	private function block_table( $order ) {
		$rows = '';
		foreach ( $order->get_items() as $item ) {
			$meta  = wc_display_item_meta( $item, array( 'echo' => false ) );
			$rows .= '<tr><td>' . esc_html( $item->get_name() ) . ' <b>× ' . esc_html( $item->get_quantity() ) . '</b>' . wp_kses_post( $meta ) . '</td><td>' . wp_kses_post( $order->get_formatted_line_subtotal( $item ) ) . '</td></tr>';
		}
		$foot = '';
		foreach ( $order->get_order_item_totals() as $row ) {
			$foot .= '<tr><th>' . esc_html( $row['label'] ) . '</th><td>' . wp_kses_post( $row['value'] ) . '</td></tr>';
		}
		return '<h3>' . esc_html__( 'Order details', 'shopglut' ) . '</h3><div class="tscroll"><table class="shop_table"><thead><tr><th>' . esc_html__( 'Product', 'shopglut' ) . '</th><th>' . esc_html__( 'Total', 'shopglut' ) . '</th></tr></thead><tbody>' . $rows . '</tbody><tfoot>' . $foot . '</tfoot></table></div>';
	}

	/** Addresses. @return string */
	private function block_addresses( $order ) {
		$out = '<div class="sgd-block"><h3>' . esc_html__( 'Billing address', 'shopglut' ) . '</h3><address>' . wp_kses_post( $order->get_formatted_billing_address() ) . '</address></div>';
		if ( $order->needs_shipping_address() && $order->get_formatted_shipping_address() ) {
			$out .= '<div class="sgd-block"><h3>' . esc_html__( 'Shipping address', 'shopglut' ) . '</h3><address>' . wp_kses_post( $order->get_formatted_shipping_address() ) . '</address></div>';
		}
		return '<div class="sgd-two">' . $out . '</div>';
	}

	/** Totals only. @return string */
	private function block_totals( $order ) {
		$rows  = '';
		$items = $order->get_order_item_totals();
		foreach ( $items as $key => $row ) {
			$rows .= '<div class="' . ( 'order_total' === $key ? 'grand' : '' ) . '"><dt>' . esc_html( $row['label'] ) . '</dt><dd>' . wp_kses_post( $row['value'] ) . '</dd></div>';
		}
		return '<div class="sgd-block"><h3>' . esc_html__( 'Totals', 'shopglut' ) . '</h3><dl class="totals">' . $rows . '</dl></div>';
	}

	/** Short summary. @return string */
	private function block_summary( $order ) {
		return '<div class="sgd-block"><h3>' . esc_html__( 'Summary', 'shopglut' ) . '</h3><dl class="totals"><div><dt>' . esc_html__( 'Order', 'shopglut' ) . '</dt><dd>#' . esc_html( $order->get_order_number() ) . '</dd></div><div><dt>' . esc_html__( 'Date', 'shopglut' ) . '</dt><dd>' . esc_html( wc_format_datetime( $order->get_date_created() ) ) . '</dd></div><div><dt>' . esc_html__( 'Payment', 'shopglut' ) . '</dt><dd>' . esc_html( $order->get_payment_method_title() ) . '</dd></div><div class="grand"><dt>' . esc_html__( 'Total', 'shopglut' ) . '</dt><dd>' . wp_kses_post( $order->get_formatted_order_total() ) . '</dd></div></dl></div>';
	}

	/** Ordered product photos. @return string */
	private function block_gallery( $order ) {
		$out = '';
		foreach ( $order->get_items() as $item ) {
			$p    = $item->get_product();
			$out .= $p ? '<figure>' . $p->get_image( 'woocommerce_thumbnail' ) . '<figcaption>' . esc_html( $item->get_name() ) . '</figcaption></figure>' : '';
		}
		return $out ? '<div class="sgd-parcel">' . $out . '</div>' : '';
	}

	/** Order status. @return string */
	private function block_timeline( $order ) {
		return '<div class="sgd-block">' . $this->timeline( $order ) . '</div>';
	}

	/** The owner's next steps. @return string */
	private function block_next() {
		$lines = $this->lines( 'body', 'next_lines' );
		return $lines ? '<div class="sgd-block"><h3>' . esc_html__( 'What happens next', 'shopglut' ) . '</h3><ol class="sgd-next"><li>' . implode( '</li><li>', array_map( 'esc_html', $lines ) ) . '</li></ol></div>' : '';
	}

	/** The owner's help text. @return string */
	private function block_help() {
		$text = (string) $this->opt( 'body', 'help_text' );
		return $text ? '<div class="sgd-block"><h3>' . esc_html__( 'Need help?', 'shopglut' ) . '</h3><p>' . esc_html( $text ) . '</p></div>' : '';
	}

	/** The owner's reward text. @return string */
	private function block_reward() {
		$text = (string) $this->opt( 'body', 'reward_text' );
		return $text ? '<div class="sgd-reward">' . self::icon( 'gift' ) . '<p>' . esc_html( $text ) . '</p></div>' : '';
	}

	/** Account prompt for guests, when the shop allows registration. @return string */
	private function block_account() {
		if ( is_user_logged_in() || 'yes' !== get_option( 'woocommerce_enable_myaccount_registration' ) ) {
			return '';
		}
		return '<div class="sgd-block"><h3>' . esc_html__( 'Create an account', 'shopglut' ) . '</h3><p>' . esc_html__( 'Follow your orders and check out faster next time.', 'shopglut' ) . '</p><a class="btn sm" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Create account', 'shopglut' ) . '</a></div>';
	}

	/** Buttons. @return string */
	private function block_buttons( $order ) {
		$out = '<a class="btn" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Continue shopping', 'shopglut' ) . '</a>';
		if ( $order->get_customer_id() && get_current_user_id() === $order->get_customer_id() ) {
			$out .= ' <a class="btn ghost" href="' . esc_url( $order->get_view_order_url() ) . '">' . esc_html__( 'View order', 'shopglut' ) . '</a>';
		}
		return '<p class="sgd-buttons">' . $out . '</p>';
	}

	/** The owner's promises inside the page. @return string */
	private function block_perks() {
		return '';
	}
}
