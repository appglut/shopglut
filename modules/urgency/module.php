<?php
/**
 * Sale Countdown & Low Stock: countdowns to real deadlines (the product's sale dates, or a campaign you set
 * in the module's Countdowns list), and messages from the real stock. Nothing is made up.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Urgency class.
 */
class ShopGlut_Module_Urgency extends ShopGlut_Module {

	const POST_TYPE = 'sg_countdown';
	const META      = '_sg_countdown_data';

	public function id() {
		return 'urgency';
	}

	public function info() {
		return array(
			'title'        => __( 'Sale Countdown & Low Stock', 'shopglut' ),
			'description'  => __( 'A live countdown for sales and campaigns and an "only X left" message, from real dates and stock.', 'shopglut' ),
			'icon'         => 'faBullhorn',
			'category'     => 'engagement',
			'post_type'   => self::POST_TYPE,
			'items_label' => __( 'Countdowns', 'shopglut' ),
			'order'        => 110,
			'features'     => array(
				__( 'Countdown to the sale start or end, also for the chosen variation', 'shopglut' ),
				__( 'Campaign countdowns for all or chosen products, with what happens at the end', 'shopglut' ),
				__( 'Four countdown looks, your colors, many places', 'shopglut' ),
				__( 'Low stock message and stock bar from real stock and sales, with a sales goal', 'shopglut' ),
			__( 'Count down to a campaign\'s start and add a button to it', 'shopglut' ),
			),
		);
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'urgency', $key, $default );
	}

	public function boot() {
		require_once SHOPGLUT_PATH . 'includes/class-shopglut-product-rules.php';
		add_action( 'init', array( $this, 'register_type' ) );
		add_shortcode( 'shopglut_urgency', array( $this, 'shortcode' ) );
		add_shortcode( 'shopglut_countdown', array( $this, 'campaign_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_Urgency_Admin( $this );
		}
		$places   = array(
			'under_title'  => array( 'woocommerce_single_product_summary', 6 ),
			'under_price'  => array( 'woocommerce_single_product_summary', 11 ),
			'before_form'  => array( 'woocommerce_before_add_to_cart_form', 10 ),
			'after_button' => array( 'woocommerce_after_add_to_cart_form', 10 ),
			'after_meta'   => array( 'woocommerce_single_product_summary', 41 ),
		);
		$position = (string) $this->opt( 'position', 'under_price' );
		list( $hook, $priority ) = $places[ $position ] ?? $places['under_price'];
		add_action( $hook, array( $this, 'hook_single' ), $priority );
		if ( $this->opt( 'loop_countdown', 0 ) || $this->opt( 'loop_stock', 0 ) ) {
			add_action( 'woocommerce_after_shop_loop_item_title', array( $this, 'hook_loop' ), 15 );
		}
		add_filter( 'woocommerce_available_variation', array( $this, 'variation_data' ), 10, 3 );
		add_filter( 'woocommerce_is_purchasable', array( $this, 'purchasable' ), 20, 2 );
		add_action( 'woocommerce_product_options_inventory_product_data', array( $this, 'goal_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_goal' ) );
	}

	/** A sales goal for the stock bar. */
	public function goal_field() {
		woocommerce_wp_text_input( array( 'id' => '_sg_sales_goal', 'label' => __( 'Sales goal', 'shopglut' ), 'type' => 'number', 'custom_attributes' => array( 'min' => 0, 'step' => 1 ), 'desc_tip' => true, 'description' => __( 'The stock bar then shows sales against this number. Counted from this product\'s total sales.', 'shopglut' ) ) );
	}

	public function save_goal( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the product nonce.
		$goal = isset( $_POST['_sg_sales_goal'] ) ? absint( $_POST['_sg_sales_goal'] ) : 0;
		$product->update_meta_data( '_sg_sales_goal', $goal ? $goal : '' );
	}

	public function register_type() {
		ShopGlut_Product_Rules::register_type( self::POST_TYPE, __( 'Countdowns', 'shopglut' ), __( 'Countdown', 'shopglut' ), array( 'title', 'page-attributes' ) );
	}

	/**
	 * Sanitize campaign data. Start and end are "Y-m-d\TH:i" in the store's time zone.
	 *
	 * @param array $raw Raw data.
	 * @return array
	 */
	public static function clean_data( $raw ) {
		$time = static function ( $value ) {
			return preg_match( '/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}$/', (string) $value ) ? str_replace( ' ', 'T', $value ) : '';
		};
		$end  = (string) ( $raw['at_end'] ?? 'hide' );
		return array(
			'start'      => $time( $raw['start'] ?? '' ),
			'end'        => $time( $raw['end'] ?? '' ),
			'text'       => sanitize_text_field( (string) ( $raw['text'] ?? '' ) ),
			'ended_text' => sanitize_text_field( (string) ( $raw['ended_text'] ?? '' ) ),
			'at_end'     => in_array( $end, array( 'hide', 'message', 'stop_selling' ), true ) ? $end : 'hide',
			'to_start'   => empty( $raw['to_start'] ) ? 0 : 1,
			'start_text' => sanitize_text_field( (string) ( $raw['start_text'] ?? '' ) ),
			'button'     => sanitize_text_field( (string) ( $raw['button'] ?? '' ) ),
			'button_url' => esc_url_raw( (string) ( $raw['button_url'] ?? '' ), array( 'http', 'https' ) ),
		) + ShopGlut_Product_Rules::clean( $raw );
	}

	public static function campaign_data( $id ) {
		$data = get_post_meta( $id, self::META, true );
		/**
		 * Data of a countdown campaign.
		 *
		 * @param array $data Data.
		 * @param int   $id   Campaign ID.
		 */
		return (array) apply_filters( 'shopglut_countdown_data', self::clean_data( is_array( $data ) ? $data : array() ), $id );
	}

	/** Timestamp of a stored store-time value, or 0. */
	public static function time( $value ) {
		if ( ! $value ) {
			return 0;
		}
		$date = date_create_immutable( $value, wp_timezone() );
		return $date ? $date->getTimestamp() : 0;
	}

	/**
	 * Where a campaign stands.
	 *
	 * @param array $data Campaign data.
	 * @param int   $now  Time.
	 * @return array state (waiting | running | ended | unset), start, end.
	 */
	public static function state( $data, $now = 0 ) {
		$now   = $now ? $now : time();
		$start = self::time( $data['start'] );
		$end   = self::time( $data['end'] );
		/**
		 * The current run of a campaign. Pro moves repeating campaigns to their current run.
		 *
		 * @param int[] $run  start, end.
		 * @param array $data Campaign.
		 * @param int   $now  Time.
		 */
		list( $start, $end ) = apply_filters( 'shopglut_countdown_run', array( $start, $end ), $data, $now );
		if ( ! $end ) {
			$state = 'unset';
		} elseif ( $now >= $end ) {
			$state = 'ended';
		} else {
			$state = $start && $now < $start ? 'waiting' : 'running';
		}
		return array( 'state' => $state, 'start' => $start, 'end' => $end );
	}

	/**
	 * The campaign of a product: the first one, in list order, whose rules match and that has something to show.
	 *
	 * @param int $product_id Product ID.
	 * @return array|null id, data, state, start, end.
	 */
	public function campaign_for( $product_id ) {
		foreach ( ShopGlut_Product_Rules::published( self::POST_TYPE ) as $post ) {
			$data = self::campaign_data( $post->ID );
			if ( ! ShopGlut_Product_Rules::matches( $data, $product_id ) || ! self::applies( $data, $post->ID ) ) {
				continue;
			}
			$state = self::state( $data );
			if ( 'running' === $state['state'] || ( 'ended' === $state['state'] && 'hide' !== $data['at_end'] ) || ( 'waiting' === $state['state'] && $data['to_start'] ) ) {
				return array( 'id' => $post->ID, 'data' => $data ) + $state;
			}
		}
		return null;
	}

	/** Whether a campaign is for the current visitor. Pro limits campaigns to roles. */
	public static function applies( $data, $id ) {
		return (bool) apply_filters( 'shopglut_countdown_applies', true, $data, $id );
	}

	/** A running or waiting campaign as a countdown, or its end message, or ''. */
	public function campaign_html( $data, $state, $end, $start ) {
		if ( 'running' === $state ) {
			return $this->countdown( $end, $data['text'], 'hide' === $data['at_end'] ? '' : $data['ended_text'], array( $data['button'], $data['button_url'] ) );
		}
		if ( 'waiting' === $state && $data['to_start'] ) {
			return $this->countdown( $start, '' !== $data['start_text'] ? $data['start_text'] : (string) $this->opt( 'starting_text', __( 'Sale starts in', 'shopglut' ) ) );
		}
		if ( 'ended' === $state && 'hide' !== $data['at_end'] && $data['ended_text'] ) {
			$this->enqueue();
			return '<p class="sg-countdown is-over">' . esc_html( $data['ended_text'] ) . '</p>';
		}
		return '';
	}

	/** A campaign that ended with "stop selling" closes its products. */
	public function purchasable( $purchasable, $product ) {
		if ( ! $purchasable ) {
			return $purchasable;
		}
		$campaign = $this->campaign_for( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() );
		return ! ( $campaign && 'ended' === $campaign['state'] && 'stop_selling' === $campaign['data']['at_end'] );
	}

	/**
	 * The product's sale deadline: its end while it runs, or its start before it begins.
	 *
	 * @param WC_Product $product Product.
	 * @return array end timestamp (0 = none), starts (bool).
	 */
	public function sale_times( $product ) {
		$ends   = array();
		$starts = array();
		$list   = $product->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $product->get_children() ) ) : array( $product );
		foreach ( $list as $item ) {
			$from = $item->get_date_on_sale_from();
			$to   = $item->get_date_on_sale_to();
			if ( $item->is_on_sale() && $to && $to->getTimestamp() > time() ) {
				$ends[] = $to->getTimestamp();
			} elseif ( $from && $from->getTimestamp() > time() && '' !== (string) $item->get_sale_price( 'edit' ) ) {
				$starts[] = $from->getTimestamp();
			}
		}
		if ( $ends ) {
			return array( min( $ends ), false );
		}
		return $starts && $this->opt( 'starting', 0 ) ? array( min( $starts ), true ) : array( 0, false );
	}

	/** Sale end timestamp, or 0. */
	public function sale_end( $product ) {
		list( $time, $starts ) = $this->sale_times( $product );
		return $starts ? 0 : $time;
	}

	/**
	 * Countdown HTML. The browser counts from the timestamp, so cached pages stay right.
	 *
	 * @param int    $end   Deadline.
	 * @param string $text  Words before it.
	 * @param string $ended Words once it is over ('' hides it).
	 * @param array  $button Link after it: text, address.
	 * @return string
	 */
	public function countdown( $end, $text = '', $ended = '', $button = array() ) {
		$this->enqueue();
		$style = (string) $this->opt( 'style', 'inline' );
		$style = in_array( $style, array( 'inline', 'boxes', 'round', 'dark' ), true ) ? $style : 'inline';
		$text  = '' !== $text ? $text : (string) $this->opt( 'countdown_text', __( 'Sale ends in', 'shopglut' ) );
		$color = '';
		foreach ( array( 'color' => '--sgcd-color', 'box_color' => '--sgcd-box' ) as $key => $var ) {
			$value  = sanitize_hex_color( (string) $this->opt( $key ) );
			$color .= $value ? $var . ':' . $value . ';' : '';
		}
		$labels = array( __( 'days', 'shopglut' ), __( 'hours', 'shopglut' ), __( 'min', 'shopglut' ), __( 'sec', 'shopglut' ) );
		$own    = array_map( 'trim', explode( ',', (string) $this->opt( 'labels' ) ) );
		if ( 4 === count( $own ) ) {
			$labels = $own;
		}
		$units  = '';
		foreach ( $labels as $label ) {
			$units .= '<span class="sg-cd-unit"><b>00</b><small>' . esc_html( $label ) . '</small></span>';
		}
		$link = ! empty( $button[0] ) && ! empty( $button[1] ) ? ' <a class="sg-cd-button" href="' . esc_url( $button[1] ) . '">' . esc_html( $button[0] ) . '</a>' : '';
		return '<div class="sg-countdown is-' . $style . '" style="' . esc_attr( $color ) . '" data-end="' . (int) $end . '" data-ended="' . esc_attr( $ended ) . '"><span class="sg-cd-text">' . esc_html( $text ) . '</span> <span class="sg-countdown-time" role="timer">' . $units . '</span>' . $link . '</div>';
	}

	/** Whether a message can say how many are left. */
	private function stock_left( $product ) {
		if ( ! $product->managing_stock() || ! $product->is_in_stock() ) {
			return 0;
		}
		return max( 0, (int) $product->get_stock_quantity() );
	}

	/**
	 * Low stock message, or ''.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function low_stock( $product ) {
		$stock = $this->stock_left( $product );
		if ( ! $this->opt( 'low_stock', 1 ) || ! $stock || $stock > (int) $this->opt( 'low_stock_at', 5 ) ) {
			return '';
		}
		$text = str_replace( '{stock}', (string) $stock, (string) $this->opt( 'low_stock_text', __( 'Only {stock} left in stock, order soon!', 'shopglut' ) ) );
		return '<p class="sg-low-stock">' . esc_html( $text ) . '</p>';
	}

	/**
	 * A bar of sold against left: WooCommerce's total sales and the current stock.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function stock_bar( $product ) {
		$left = $this->stock_left( $product );
		$goal = (int) $product->get_meta( '_sg_sales_goal' );
		$sold = max( 0, (int) $product->get_total_sales() );
		if ( $goal > 0 && $product->is_in_stock() ) {
			$left    = $left ? $left : max( 0, $goal - $sold );
			$percent = (int) min( 100, round( 100 * $sold / $goal ) );
		} elseif ( $left ) {
			$percent = (int) round( 100 * $sold / ( $sold + $left ) );
		} else {
			return '';
		}
		$text = str_replace( array( '{sold}', '{left}', '{percent}', '{goal}' ), array( $sold, $left, $percent, $goal ? $goal : $sold + $left ), (string) $this->opt( 'bar_text', __( 'Sold: {sold} · Left: {left}', 'shopglut' ) ) );
		// The bar changes color as the product runs out.
		$level = '';
		if ( $this->opt( 'bar_levels', 1 ) ) {
			$level = $left <= (int) $this->opt( 'low_stock_at', 5 ) || $percent >= 85 ? ' is-high' : ( $percent >= 50 ? ' is-mid' : ' is-calm' );
		}
		$this->enqueue();
		return '<div class="sg-stock-bar' . $level . '"><span>' . esc_html( $text ) . '</span><i role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $percent . '"><b style="width:' . $percent . '%"></b></i></div>';
	}

	/** Everything for one product. */
	public function html( $product ) {
		$out      = '';
		$campaign = $this->campaign_for( $product->get_id() );
		if ( $campaign ) {
			$out .= $this->campaign_html( $campaign['data'], $campaign['state'], $campaign['end'], $campaign['start'] );
		} elseif ( $this->opt( 'countdown', 1 ) ) {
			list( $time, $starts ) = $this->sale_times( $product );
			if ( $time ) {
				$out .= $this->countdown( $time, $starts ? (string) $this->opt( 'starting_text', __( 'Sale starts in', 'shopglut' ) ) : '' );
			}
		}
		$out .= $this->low_stock( $product );
		if ( $this->opt( 'stock_bar', 0 ) ) {
			$out .= $this->stock_bar( $product );
		}
		if ( '' !== $out ) {
			$this->enqueue();
		}
		/**
		 * The urgency block of a product.
		 *
		 * @param string     $out     HTML (callbacks escape what they add).
		 * @param WC_Product $product Product.
		 */
		return (string) apply_filters( 'shopglut_urgency_html', $out, $product );
	}

	public function single() {
		global $product;
		if ( $product ) {
			echo $this->html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped where it is built.
		}
	}

	public function loop() {
		global $product;
		if ( ! $product ) {
			return;
		}
		if ( $this->opt( 'loop_countdown', 0 ) ) {
			$campaign = $this->campaign_for( $product->get_id() );
			if ( $campaign && 'running' === $campaign['state'] ) {
				echo $this->countdown( $campaign['end'], $campaign['data']['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} elseif ( $this->sale_end( $product ) ) {
				echo $this->countdown( $this->sale_end( $product ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}
		if ( $this->opt( 'loop_stock', 0 ) ) {
			echo $this->low_stock( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$this->enqueue();
		}
	}

	/**
	 * The shop card countdown and stock message of one product, for cards a page design or a theme draws itself.
	 *
	 * @param WC_Product $item Product.
	 * @return string Empty when both are switched off for cards.
	 */
	public function card_notes( $item ) {
		$was                = $GLOBALS['product'] ?? null;
		$GLOBALS['product'] = $item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		ob_start();
		$this->loop();
		$GLOBALS['product'] = $was; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		return (string) ob_get_clean();
	}

	/** A variation's own countdown and stock message. */
	public function variation_data( $data, $product, $variation ) {
		$out = '';
		$to  = $variation->get_date_on_sale_to();
		if ( $this->opt( 'countdown', 1 ) && $variation->is_on_sale() && $to && $to->getTimestamp() > time() && ! $this->campaign_for( $product->get_id() ) ) {
			$out .= $this->countdown( $to->getTimestamp() );
		}
		$out .= $this->low_stock( $variation );
		if ( $out ) {
			$this->enqueue();
			$data['sg_urgency_html'] = $out;
		}
		return $data;
	}

	/** The product page hook. On page designs the design's countdown and stock place is used instead. */
	public function hook_single() {
		if ( ! ShopGlut_Slots::held( 'urgency' ) ) {
			$this->single();
		}
	}

	/** The shop card hook. */
	public function hook_loop() {
		if ( ! ShopGlut_Slots::held( 'urgency' ) ) {
			$this->loop();
		}
	}

	public function design_slots() {
		return array( 'urgency' => array( $this, 'single' ) );
	}

	public function register_assets() {
		wp_register_style( 'sg-urgency', $this->url . 'assets/urgency.css', array(), SHOPGLUT_VERSION );
		wp_register_script( 'sg-urgency', $this->url . 'assets/urgency.js', array(), SHOPGLUT_VERSION, true );
		if ( function_exists( 'is_product' ) && is_product() ) {
			wp_enqueue_style( 'sg-urgency' );
			wp_enqueue_script( 'sg-urgency' );
		}
	}

	private function enqueue() {
		if ( ! wp_script_is( 'sg-urgency', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'sg-urgency' );
		wp_enqueue_script( 'sg-urgency' );
	}

	/**
	 * Shortcode [shopglut_urgency id=""]: the same output as on the product page, anywhere.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		return $this->shortcode_for_product( $atts, array( $this, 'single' ) );
	}

	/** Shortcode [shopglut_countdown id="campaign"]: a campaign's countdown on any page. */
	public function campaign_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'shopglut_countdown' );
		$post = get_post( absint( $atts['id'] ) );
		if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return '';
		}
		$data = self::campaign_data( $post->ID );
		if ( ! self::applies( $data, $post->ID ) ) {
			return '';
		}
		$state = self::state( $data );
		return $this->campaign_html( $data, $state['state'], $state['end'], $state['start'] );
	}
}

return 'ShopGlut_Module_Urgency';
