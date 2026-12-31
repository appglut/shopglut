<?php
/**
 * Order Bump on the checkout: the offer boxes for the classic and the block checkout, and the requests behind
 * their tick boxes.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Order_Bump_Checkout class.
 */
class ShopGlut_Order_Bump_Checkout {

	/** @var ShopGlut_Module_Order_Bump */
	private $m;

	public function __construct( $module ) {
		$this->m = $module;
		foreach ( ShopGlut_Module_Order_Bump::PLACES as $place => $hook ) {
			if ( $hook[0] ) {
				add_action(
					$hook[0],
					function () use ( $place ) {
						$this->area( $place );
					},
					$hook[1]
				);
			}
		}
		add_shortcode( 'shopglut_order_bumps', array( $this, 'shortcode' ) );
		add_filter( 'render_block_woocommerce/checkout', array( $this, 'block' ) );
		add_filter( 'woocommerce_update_order_review_fragments', array( $this, 'fragments' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 30 );
		add_action( 'wc_ajax_sg_bump_toggle', array( $this, 'toggle' ) );
		add_action( 'wc_ajax_sg_bump_boxes', array( $this, 'boxes_ajax' ) );
		add_action( 'woocommerce_blocks_loaded', array( $this, 'store_api' ) );
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			$this->store_api();
		}
	}

	/** The block checkout updates its cart through the Store API. */
	public function store_api() {
		if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			woocommerce_store_api_register_update_callback(
				array(
					'namespace' => 'shopglut-order-bump',
					'callback'  => function ( $data ) {
						$error = $this->m->apply_choice( absint( $data['id'] ?? 0 ), ! empty( $data['want'] ), absint( $data['variation'] ?? 0 ), array_map( 'sanitize_text_field', (array) ( $data['attributes'] ?? array() ) ) );
						if ( $error && class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
							throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'sg_bump', esc_html( $error ), 400 );
						}
					},
				)
			);
		}
	}

	public function toggle() {
		check_ajax_referer( 'sg_bump', 'nonce' );
		$error = $this->m->apply_choice(
			isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0,
			! empty( $_POST['want'] ),
			isset( $_POST['variation'] ) ? absint( $_POST['variation'] ) : 0,
			isset( $_POST['attributes'] ) ? (array) map_deep( wp_unslash( $_POST['attributes'] ), 'sanitize_text_field' ) : array()
		);
		WC()->cart->calculate_totals();
		$error ? wp_send_json_error( array( 'message' => $error ) ) : wp_send_json_success();
	}

	/** Fresh boxes after the cart changed on a block checkout. */
	public function boxes_ajax() {
		// Read only: the offers for the visitor's own cart.
		WC()->cart->calculate_totals();
		$out = array();
		foreach ( array_keys( ShopGlut_Module_Order_Bump::PLACES ) as $place ) {
			$out[ $place ] = $this->boxes( $place );
		}
		wp_send_json_success( $out );
	}

	private function wrapper( $place ) {
		$html = $this->boxes( $place );
		if ( 'popup' === $place ) {
			return '<div class="sg-bump-pop" hidden role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Special offer', 'shopglut' ) . '"><div class="sg-bump-pop-box"><button type="button" class="sg-bump-pop-close" aria-label="' . esc_attr__( 'Close', 'shopglut' ) . '">&times;</button><div class="sg-bumps" data-place="popup">' . $html . '</div></div></div>';
		}
		return '<div class="sg-bumps" data-place="' . esc_attr( $place ) . '">' . $html . '</div>';
	}

	/** An area of the classic checkout. It is printed even when empty, so that a changed cart can fill it. */
	public function area( $place ) {
		if ( $this->used( $place ) && ! ShopGlut_Theme_Hooks::placed( 'order-bump' ) ) {
			echo $this->wrapper( $place ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		}
	}

	private function used( $place ) {
		$store = (string) $this->m->opt( 'position', 'before_submit' );
		foreach ( $this->m->offers() as $offer ) {
			if ( ( $offer['position'] ? $offer['position'] : $store ) === $place ) {
				return true;
			}
		}
		return false;
	}

	public function shortcode() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return '';
		}
		$this->assets();
		return $this->wrapper( 'shortcode' );
	}

	public function block( $html ) {
		if ( is_admin() || ! function_exists( 'WC' ) || ! WC()->cart || is_wc_endpoint_url( 'order-received' ) ) {
			return $html;
		}
		$areas = '';
		foreach ( array_keys( ShopGlut_Module_Order_Bump::PLACES ) as $place ) {
			if ( 'shortcode' !== $place && $this->used( $place ) ) {
				$areas .= $this->wrapper( $place );
			}
		}
		if ( '' === $areas ) {
			return $html;
		}
		$this->assets();
		// Held outside the checkout until the script puts each area where it belongs.
		return $html . '<div class="sg-bump-parking">' . $areas . '</div>';
	}

	public function fragments( $fragments ) {
		foreach ( array_keys( ShopGlut_Module_Order_Bump::PLACES ) as $place ) {
			if ( $this->used( $place ) ) {
				$fragments[ '.sg-bumps[data-place="' . $place . '"]' ] = '<div class="sg-bumps" data-place="' . esc_attr( $place ) . '">' . $this->boxes( $place ) . '</div>';
			}
		}
		return $fragments;
	}

	public function enqueue() {
		if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-received' ) ) {
			$this->assets();
		}
	}

	public function assets() {
		if ( wp_script_is( 'sg-bump', 'enqueued' ) ) {
			return;
		}
		wp_enqueue_style( 'sg-bump', $this->m->asset( 'bump.css' ), array(), SHOPGLUT_VERSION );
		$colors = '';
		foreach ( array( 'border_color' => array( '--sgb-line', '#d97706' ), 'bg_color' => array( '--sgb-bg', '#fffbeb' ), 'text_color' => array( '--sgb-ink', '#1d2327' ), 'accent_color' => array( '--sgb-accent', '#d97706' ) ) as $key => $var ) {
			$colors .= $var[0] . ':' . ( sanitize_hex_color( (string) $this->m->opt( $key, $var[1] ) ) ?: $var[1] ) . ';';
		}
		wp_add_inline_style( 'sg-bump', '.sg-bumps{' . $colors . '}' );
		$deps = array( 'jquery' );
		if ( wp_script_is( 'wc-blocks-checkout', 'registered' ) && function_exists( 'has_block' ) && has_block( 'woocommerce/checkout' ) ) {
			array_push( $deps, 'wc-blocks-checkout', 'wp-data' );
		}
		wp_enqueue_script( 'sg-bump', $this->m->asset( 'bump.js' ), $deps, SHOPGLUT_VERSION, true );
		wp_localize_script(
			'sg-bump',
			'sgBump',
			array(
				'toggle' => WC_AJAX::get_endpoint( 'sg_bump_toggle' ),
				'boxes'  => WC_AJAX::get_endpoint( 'sg_bump_boxes' ),
				'nonce'  => wp_create_nonce( 'sg_bump' ),
				'error'  => __( 'The offer could not be changed. Please try again.', 'shopglut' ),
			)
		);
	}

	/** The boxes of one place. */
	public function boxes( $place ) {
		$out = '';
		foreach ( $this->m->showing( $place ) as $id => $row ) {
			$out .= $this->box( $id, $row[0], $row[1] );
		}
		return $out;
	}

	private function money( $product, $price, $qty ) {
		return wc_price( wc_get_price_to_display( $product, array( 'price' => $price, 'qty' => $qty ) ) );
	}

	/** One offer. */
	public function box( $id, $offer, $p ) {
		$key    = $id < 0 ? '' : $this->m->bump_key( $id ); // Below 0: a sample.
		$item   = '' !== $key ? WC()->cart->get_cart_item( $key ) : null;
		$chosen = $item ? (int) $item['variation_id'] : 0;
		$shown  = $chosen && $p->is_type( 'variable' ) ? wc_get_product( $chosen ) : $p;
		$qty    = $offer['qty'];
		$range  = $shown->is_type( 'variable' );
		$regular = (float) ( $range ? $shown->get_variation_regular_price( 'min' ) : $shown->get_regular_price() );
		if ( $range ) {
			$price = $this->m->offer_price( $offer, 'regular' === $offer['base'] ? $regular : (float) $shown->get_variation_price( 'min' ) );
		} else {
			$price = $this->m->price_of( $offer, $shown );
		}
		$regular  = $regular ? $regular : (float) $shown->get_price();
		$strip    = static function ( $html ) {
			return html_entity_decode( wp_strip_all_tags( $html ) );
		};
		$tokens   = array(
			'{product}' => $p->get_name(),
			/* translators: %s: the lowest price. */
			'{price}'   => $range ? sprintf( __( '%s and up', 'shopglut' ), $strip( $this->money( $shown, $price, $qty ) ) ) : $strip( $this->money( $shown, $price, $qty ) ),
			'{regular}' => $strip( $this->money( $shown, $regular, $qty ) ),
			'{saved}'   => $strip( $this->money( $shown, max( 0, $regular - $price ), $qty ) ),
		);
		$headline = $offer['headline'] ? $offer['headline'] : __( 'Yes! Add this to my order', 'shopglut' );
		$text     = $offer['text'] ? $offer['text'] : __( 'Only at checkout: get {product} for {price}.', 'shopglut' );
		$design   = $offer['design'] ? $offer['design'] : (string) $this->m->opt( 'design', 'dashed' );
		$design   = in_array( $design, array( 'dashed', 'card', 'minimal', 'banner', 'picture', 'compact', 'button' ), true ) ? $design : 'dashed';
		$checked  = '' !== $key || apply_filters( 'shopglut_bump_prechecked', false, $id, $offer );

		if ( $id >= 0 ) {
			do_action( 'shopglut_bump_shown', $id );
			$this->count_view( $id );
		}

		$html = '<div ' . ShopGlut_Kit::box( 'order-bump', 'sg-bump sg-bump-' . $design . ( '' !== $key ? ' is-on' : '' ) ) . ' data-id="' . (int) $id . '"' . ( $checked && '' === $key && ! $p->is_type( 'variable' ) ? ' data-precheck="1"' : '' ) . '>';
		if ( $offer['highlight'] ) {
			$html .= '<span class="sg-bump-ribbon">' . esc_html( strtr( $offer['highlight'], $tokens ) ) . '</span>';
		}
		$html .= '<label class="sg-bump-head"><input type="checkbox"' . checked( '' !== $key, true, false ) . '> <strong>' . esc_html( strtr( $headline, $tokens ) ) . '</strong></label>';
		$html .= '<div class="sg-bump-body">';
		if ( $this->m->opt( 'show_image', 1 ) ) {
			$html .= $offer['image'] ? '<img src="' . esc_url( $offer['image'] ) . '" alt="">' : wp_kses_post( $shown->get_image( 'thumbnail' ) );
		}
		$html .= '<div class="sg-bump-info">';
		if ( $offer['title'] ) {
			$html .= '<h4>' . esc_html( strtr( $offer['title'], $tokens ) ) . '</h4>';
		}
		$html .= '<p>' . nl2br( esc_html( strtr( $text, $tokens ) ) ) . '</p>';
		if ( $this->m->opt( 'show_price', 1 ) ) {
			$html .= '<p class="sg-bump-price">' . ( $price < $regular ? '<del>' . $this->money( $shown, $regular, $qty ) . '</del> ' : '' ) . '<ins>' . ( $range ? esc_html__( 'from ', 'shopglut' ) : '' ) . ( $price > 0 ? $this->money( $shown, $price, $qty ) : esc_html__( 'Free', 'shopglut' ) ) . '</ins>' . ( $qty > 1 ? ' <small>&times; ' . (int) $qty . '</small>' : '' ) . '</p>';
		}
		if ( $p->is_type( 'variable' ) ) {
			$html .= $this->choices( $p, $chosen );
		}
		return $html . '</div></div></div>';
	}

	/** Option selects of a variable product. */
	private function choices( $p, $chosen ) {
		$list = array();
		foreach ( $p->get_available_variations() as $v ) {
			if ( ! empty( $v['is_in_stock'] ) && ! empty( $v['is_purchasable'] ) ) {
				$list[] = array( 'id' => (int) $v['variation_id'], 'a' => $v['attributes'] );
			}
		}
		$current = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( isset( $item['sg_bump'] ) && (int) $item['variation_id'] === $chosen ) {
				$current = (array) $item['variation'];
			}
		}
		$html = '<span class="sg-bump-options" data-variations="' . esc_attr( wp_json_encode( $list ) ) . '">';
		foreach ( $p->get_variation_attributes() as $name => $values ) {
			$key    = 'attribute_' . sanitize_title( $name );
			$label  = wc_attribute_label( $name, $p );
			$html  .= '<select data-attribute="' . esc_attr( $key ) . '" aria-label="' . esc_attr( $label ) . '"><option value="">' . esc_html( $label ) . '</option>';
			$pairs  = array();
			if ( taxonomy_exists( $name ) ) {
				foreach ( wc_get_product_terms( $p->get_id(), $name, array( 'fields' => 'all' ) ) as $term ) {
					if ( in_array( $term->slug, $values, true ) ) {
						$pairs[ $term->slug ] = $term->name;
					}
				}
			} else {
				$pairs = array_combine( $values, $values );
			}
			foreach ( $pairs as $value => $text ) {
				$html .= '<option value="' . esc_attr( $value ) . '"' . selected( $current[ $key ] ?? '', (string) $value, false ) . '>' . esc_html( $text ) . '</option>';
			}
			$html .= '</select>';
		}
		return $html . '</span>';
	}

	/** Count one customer seeing an offer: once per session. The shop's own staff are not counted. */
	private function count_view( $id ) {
		if ( ! $id || ! WC()->session || current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$seen = (array) WC()->session->get( 'sg_bump_shown', array() );
		if ( ! in_array( $id, $seen, true ) ) {
			$seen[] = $id;
			WC()->session->set( 'sg_bump_shown', $seen );
			update_post_meta( $id, '_sg_bump_views', 1 + (int) get_post_meta( $id, '_sg_bump_views', true ) );
			do_action( 'shopglut_bump_viewed', $id );
		}
	}
}
