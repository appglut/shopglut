<?php
/**
 * Measurement Price: price per pack, list filter, stock counted by
 * amount, the cart's link back to the size, block and page builder widgets.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Measure_More class.
 */
class ShopGlut_Measure_More {

	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'restrict_manage_posts', array( $this, 'filter_box' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_query' ) );
		add_filter( 'woocommerce_order_item_quantity', array( $this, 'stock_taken' ), 20, 3 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'stock_add' ), 25, 2 );
		add_action( 'woocommerce_check_cart_items', array( $this, 'stock_cart' ) );
		add_filter( 'woocommerce_cart_item_permalink', array( $this, 'permalink' ), 20, 3 );
		if ( did_action( 'init' ) ) {
			$this->block();
		} else {
			add_action( 'init', array( $this, 'block' ) );
		}
		add_action( 'elementor/widgets/register', array( $this, 'elementor' ) );
		add_action( 'vc_before_init', array( $this, 'wpbakery' ) );
	}

	public function filter_box( $type ) {
		if ( 'product' !== $type ) {
			return;
		}
		$now = isset( $_GET['sg_measure_filter'] ) ? sanitize_key( wp_unslash( $_GET['sg_measure_filter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<select name="sg_measure_filter"><option value="">' . esc_html__( 'Measured: all products', 'shopglut' ) . '</option>';
		foreach ( array( 'any' => __( 'Measured only', 'shopglut' ), 'area' => 'area', 'amount' => 'amount', 'length' => 'length', 'volume' => 'volume', 'perimeter' => 'perimeter', 'walls' => 'walls', 'weight' => 'weight', 'liquid' => 'liquid' ) as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $now, $value, false ) . '>' . esc_html( ucfirst( $label ) ) . '</option>';
		}
		echo '</select>';
	}

	public function filter_query( $query ) {
		$pick = isset( $_GET['sg_measure_filter'] ) ? sanitize_key( wp_unslash( $_GET['sg_measure_filter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $pick || ! is_admin() || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) ) {
			return;
		}
		$meta   = (array) $query->get( 'meta_query' );
		$meta[] = 'any' === $pick ? array( 'key' => '_sg_measure', 'value' => '', 'compare' => '!=' ) : array( 'key' => '_sg_measure', 'value' => $pick );
		$query->set( 'meta_query', $meta );
	}

	/** Whether this product's stock counts the measured amount. */
	private function counts( $p ) {
		if ( $p && $p->is_type( 'variation' ) ) {
			$p = wc_get_product( $p->get_parent_id() );
		}
		return $p && $this->module->mode( $p ) && 'yes' === $p->get_meta( '_sg_measure_stock_units' );
	}

	/** Stock reduced (and later restored) by WooCommerce: the measured amount instead of the quantity. */
	public function stock_taken( $quantity, $order, $item ) {
		$amount = (float) $item->get_meta( '_sg_measure_amount' );
		return $amount > 0 && $this->counts( $item->get_product() ) ? (int) ceil( $amount * $quantity - 0.000001 ) : $quantity;
	}

	/** Amount already in the cart for the product whose stock this product uses. */
	private function in_cart( $stock_id ) {
		$sum = 0;
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
			if ( ! empty( $item['sg_measure'] ) && $item['data']->get_stock_managed_by_id() === $stock_id ) {
				$sum += (float) $item['sg_measure']['amount'] * $item['quantity'];
			}
		}
		return $sum;
	}

	private function short( $p, $needed ) {
		return $p->managing_stock() && ! $p->backorders_allowed() && ceil( $needed - 0.000001 ) > (float) $p->get_stock_quantity();
	}

	private function notice( $p ) {
		/* translators: 1: product, 2: amount in stock. */
		return sprintf( __( 'There is not enough "%1$s" in stock for that size. In stock: %2$s.', 'shopglut' ), $p->get_name(), wc_format_localized_decimal( $p->get_stock_quantity() ) );
	}

	public function stock_add( $ok, $product_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- add to cart form.
		$id = isset( $_REQUEST['variation_id'] ) && absint( $_REQUEST['variation_id'] ) ? absint( $_REQUEST['variation_id'] ) : $product_id;
		$p  = wc_get_product( $id );
		if ( ! $ok || ! $p || ! $this->counts( $p ) ) {
			return $ok;
		}
		$m = $this->module->posted( wc_get_product( $product_id ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$quantity = isset( $_REQUEST['quantity'] ) && is_scalar( $_REQUEST['quantity'] ) ? max( 1, absint( $_REQUEST['quantity'] ) ) : 1;
		if ( is_array( $m ) && $this->short( $p, $this->in_cart( $p->get_stock_managed_by_id() ) + $m['amount'] * $quantity ) ) {
			wc_add_notice( $this->notice( $p ), 'error' );
			return false;
		}
		return $ok;
	}

	/** Quantity changes in the cart are checked here, before checkout. */
	public function stock_cart() {
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! empty( $item['sg_measure'] ) && $this->counts( $item['data'] ) && $this->short( $item['data'], $this->in_cart( $item['data']->get_stock_managed_by_id() ) ) ) {
				wc_add_notice( $this->notice( $item['data'] ), 'error' );
				return;
			}
		}
	}

	/** The cart's product link (classic and block) opens the product with the line's size. */
	public function permalink( $url, $item, $key ) {
		return ! empty( $item['sg_measure'] ) && $url ? add_query_arg( 'sg_edit', $key, $url ) : $url;
	}

	public function render( $atts ) {
		// The shop's templates are not loaded in the block editor's preview.
		if ( ! function_exists( 'woocommerce_template_single_add_to_cart' ) ) {
			return '<p>' . esc_html__( 'Measurement calculator: shown on the page.', 'shopglut' ) . '</p>';
		}
		return $this->module->shortcode( $atts );
	}

	public function block() {
		wp_register_script( 'shopglut-measure-block', plugins_url( 'block.js', __FILE__ ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ), (string) filemtime( __DIR__ . '/block.js' ), true );
		register_block_type(
			'shopglut/measure-calculator',
			array(
				'api_version'           => 3,
				'editor_script_handles' => array( 'shopglut-measure-block' ),
				'attributes'            => array( 'id' => array( 'type' => 'number', 'default' => 0 ) ),
				'render_callback'       => array( $this, 'render' ),
			)
		);
	}

	public function elementor( $widgets ) {
		require_once __DIR__ . '/class-elementor.php';
		$widgets->register( new ShopGlut_Measure_Elementor() );
	}

	public function wpbakery() {
		vc_map( array( 'name' => __( 'ShopGlut measurement calculator', 'shopglut' ), 'base' => 'shopglut_measure_calculator', 'category' => 'ShopGlut', 'params' => array( array( 'type' => 'textfield', 'heading' => __( 'Product ID (empty: the current product)', 'shopglut' ), 'param_name' => 'id' ) ) ) );
	}
}
