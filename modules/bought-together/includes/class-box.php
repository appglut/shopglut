<?php
/**
 * Bought Together: the box on the product page and the pop-up after add to cart.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Bought_Together_Box class.
 */
class ShopGlut_Bought_Together_Box {

	/** @var ShopGlut_Module_Bought_Together */
	private $m;

	/** @var int Boxes drawn, for unique field ids. */
	private $n = 0;

	public function __construct( $module ) {
		$this->m = $module;
		if ( $module->opt( 'popup', 0 ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'popup_assets' ), 30 );
			add_action( 'wp_footer', array( $this, 'popup_footer' ), 30 );
			add_action( 'wp_ajax_sg_fbt_popup', array( $this, 'popup_ajax' ) );
			add_action( 'wp_ajax_nopriv_sg_fbt_popup', array( $this, 'popup_ajax' ) );
		}
	}

	private function assets() {
		wp_enqueue_style( 'sg-fbt', $this->m->asset( 'fbt.css' ), array(), SHOPGLUT_VERSION );
		wp_enqueue_script( 'sg-fbt', $this->m->asset( 'fbt.js' ), array(), SHOPGLUT_VERSION, true );
		$css = '';
		foreach ( array( 'color_heading' => '.sg-fbt h2', 'color_price' => '.sg-fbt .sg-fbt-price,.sg-fbt .sg-fbt-price *,.sg-fbt .sg-fbt-total strong', 'color_button' => '.sg-fbt .sg-fbt-form button.button', 'color_badge' => '.sg-fbt .sg-fbt-badge' ) as $key => $selector ) {
			$color = sanitize_hex_color( (string) $this->m->opt( $key, '' ) );
			if ( $color ) {
				$prop = in_array( $key, array( 'color_button', 'color_badge' ), true ) ? 'background' : 'color';
				$css .= $selector . '{' . $prop . ':' . $color . '!important}';
			}
		}
		if ( $css ) {
			wp_add_inline_style( 'sg-fbt', $css );
		}
	}

	/** Name link as the owner chose. */
	private function name_html( $item ) {
		$mode = (string) $this->m->opt( 'item_link', 'same' );
		if ( 'none' === $mode ) {
			return esc_html( $item->get_name() );
		}
		$extra = 'new' === $mode ? ' target="_blank" rel="noopener"' : '';
		if ( 'quickview' === $mode ) {
			// The Quick View module opens the product in a window when it is on.
			$extra = ' data-sg-quickview="' . (int) ( $item->get_parent_id() ? $item->get_parent_id() : $item->get_id() ) . '"';
		}
		return '<a href="' . esc_url( $item->get_permalink() ) . '"' . $extra . '>' . esc_html( $item->get_name() ) . '</a>';
	}

	/** Option selects of a variable product, with what the script needs to price the choice. */
	private function choices( $item ) {
		$list = array();
		foreach ( $item->get_available_variations() as $v ) {
			if ( ! empty( $v['is_in_stock'] ) && ! empty( $v['is_purchasable'] ) ) {
				$list[] = array( 'id' => (int) $v['variation_id'], 'a' => $v['attributes'], 'p' => (float) $v['display_price'] );
			}
		}
		$html = '<span class="sg-fbt-options" data-variations="' . esc_attr( wp_json_encode( $list ) ) . '">';
		foreach ( $item->get_variation_attributes() as $name => $values ) {
			$key   = 'attribute_' . sanitize_title( $name );
			$label = wc_attribute_label( $name, $item );
			$html .= '<select name="sg_fbt_attr[' . (int) $item->get_id() . '][' . esc_attr( $key ) . ']" data-attribute="' . esc_attr( $key ) . '" aria-label="' . esc_attr( $label ) . '"><option value="">' . esc_html( $label ) . '</option>';
			if ( taxonomy_exists( $name ) ) {
				foreach ( wc_get_product_terms( $item->get_id(), $name, array( 'fields' => 'all' ) ) as $term ) {
					if ( in_array( $term->slug, $values, true ) ) {
						$html .= '<option value="' . esc_attr( $term->slug ) . '">' . esc_html( $term->name ) . '</option>';
					}
				}
			} else {
				foreach ( $values as $value ) {
					$html .= '<option value="' . esc_attr( $value ) . '">' . esc_html( $value ) . '</option>';
				}
			}
			$html .= '</select>';
		}
		return $html . '<input type="hidden" name="sg_fbt_var[' . (int) $item->get_id() . ']" value=""></span>';
	}

	private static function badge( $cut ) {
		if ( ! $cut ) {
			return '';
		}
		$value = 'percent' === $cut['type'] ? (float) $cut['amount'] . '%' : wp_strip_all_tags( wc_price( $cut['amount'] ) );
		return '<em class="sg-fbt-badge">-' . esc_html( $value ) . '</em>';
	}

	public function show( $product ) {
		$m = $this->m;
		if ( ! $m->sellable( $product ) || $m->hidden_for( $product ) ) {
			return;
		}
		$items = $m->suggestions( $product );
		$this->box( $product, $items );
	}

	/** The box with these products. */
	public function box( $product, $items ) {
		$m = $this->m;
		if ( ! $items || count( $items ) < (int) $m->opt( 'min_items', 1 ) ) {
			return;
		}
		++$this->n;
		array_unshift( $items, $product );
		$checked  = (bool) $m->opt( 'checked', 1 );
		$discount = $m->discount_of( $product, count( $items ) );
		$cuts     = $m->item_cuts( $product );
		$layout   = (string) $m->opt( 'layout', 'list' );
		$layout   = in_array( $layout, array( 'grid', 'carousel', 'compact', 'split', 'table' ), true ) ? $layout : 'list';
		$images   = (bool) $m->opt( 'show_thumbnail', 1 );
		$badges   = (bool) $m->opt( 'badge', 0 );
		$need     = (int) $m->opt( 'discount_min', 0 );
		$need     = $need > 1 ? min( $need, count( $items ) ) : count( $items );

		$wide = in_array( $layout, array( 'grid', 'carousel' ), true );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- box() escapes the attributes it returns.
		echo '<section ' . ShopGlut_Kit::box( 'bought-together', 'sg-fbt sg-fbt-' . $layout ) . '><h2>' . esc_html( $m->title_of( $product ) ) . '</h2>';
		$above = (string) $product->get_meta( '_sg_fbt_text' );
		$above = '' !== $above ? $above : trim( (string) $m->opt( 'text_above', '' ) );
		if ( '' !== $above ) {
			echo '<div class="sg-fbt-above">' . wp_kses_post( wpautop( $above ) ) . '</div>';
		}
		if ( 'list' === $layout && $m->opt( 'images_row', 1 ) ) {
			echo '<div class="sg-fbt-row" aria-hidden="true">';
			foreach ( $items as $i => $p ) {
				$cut = $i ? ( $cuts[ $p->get_id() ] ?? null ) : ( $cuts['main'] ?? null );
				echo ( $i ? '<span>+</span>' : '' ) . '<figure data-id="' . (int) $p->get_id() . '">' . wp_kses_post( $p->get_image( 'thumbnail' ) ) . ( $badges ? self::badge( $cut ) : '' ) . '</figure>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.
			}
			echo '</div>';
		}
		echo '<form method="post" class="sg-fbt-form">';
		wp_nonce_field( 'sg_fbt', 'sg_fbt_nonce', true, true );
		echo '<input type="hidden" name="sg_fbt_main" value="' . (int) $product->get_id() . '"><ul>';
		foreach ( $items as $i => $p ) {
			$id       = $p->get_id();
			$variable = $p->is_type( 'variable' );
			$price    = (float) ( $variable ? wc_get_price_to_display( $p, array( 'price' => $p->get_variation_price( 'min' ) ) ) : wc_get_price_to_display( $p ) );
			$cut      = $i ? ( $cuts[ $id ] ?? null ) : ( $cuts['main'] ?? null );
			$field    = 'sg-fbt-' . $this->n . '-' . $id;
			echo '<li data-id="' . (int) $id . '"><input type="checkbox" id="' . esc_attr( $field ) . '" name="sg_fbt[]" value="' . esc_attr( $id ) . '" data-price="' . esc_attr( $price ) . '" data-main="' . ( $i ? '0' : '1' ) . '"' . ( $cut ? ' data-cut="' . esc_attr( wp_json_encode( $cut ) ) . '"' : '' ) . ( ( 0 === $i || $checked ) ? ' checked' : '' ) . '>';
			if ( $images && ( 'list' !== $layout || ! $m->opt( 'images_row', 1 ) || $m->opt( 'list_thumbnail', 1 ) ) ) {
				echo '<label class="sg-fbt-thumb" for="' . esc_attr( $field ) . '">' . wp_kses_post( $p->get_image( $wide ? 'woocommerce_thumbnail' : 'thumbnail' ) ) . ( $badges ? self::badge( $cut ) : '' ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.
			}
			echo '<span class="sg-fbt-name">';
			if ( 0 === $i && $m->opt( 'show_this_item', 1 ) ) {
				echo '<strong>' . esc_html( $m->text( 'this_item', __( 'This item:', 'shopglut' ) ) ) . '</strong> ';
			}
			echo $i ? $this->name_html( $p ) : esc_html( $p->get_name() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- name_html() escapes.
			if ( $m->opt( 'show_description', 0 ) && $p->get_short_description() ) {
				echo '<small>' . esc_html( wp_trim_words( wp_strip_all_tags( $p->get_short_description() ), 18 ) ) . '</small>';
			}
			if ( $variable ) {
				echo $this->choices( $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			}
			echo '</span>';
			if ( $m->opt( 'quantity', 0 ) ) {
				echo '<input type="number" class="sg-fbt-qty" name="sg_fbt_qty[' . (int) $id . ']" value="1" min="1" max="' . esc_attr( $p->get_max_purchase_quantity() > 0 ? $p->get_max_purchase_quantity() : 999 ) . '" aria-label="' . esc_attr__( 'Quantity', 'shopglut' ) . '">';
			}
			if ( $m->opt( 'show_price', 1 ) ) {
				echo '<span class="sg-fbt-price">';
				if ( $cut && ! $variable ) {
					echo '<del>' . wp_kses_post( wc_price( $price ) ) . '</del> ' . wp_kses_post( wc_price( $price - $m::off( $cut, $price ) ) );
				} else {
					echo wp_kses_post( $p->get_price_html() );
				}
				echo '</span>';
			}
			echo '</li>';
		}
		echo '</ul>';
		if ( $discount['amount'] > 0 ) {
			$value = 'percent' === $discount['type'] ? (float) $discount['amount'] . '%' : wp_strip_all_tags( wc_price( $discount['amount'] ) );
			echo '<p class="sg-fbt-offer">' . esc_html( str_replace( '{discount}', $value, $m->text( 'discount_text', __( 'Buy them all and save {discount}.', 'shopglut' ) ) ) ) . '</p>';
		}
		$fmt = array(
			'symbol'   => html_entity_decode( get_woocommerce_currency_symbol() ),
			'pos'      => get_option( 'woocommerce_currency_pos' ),
			'dec'      => wc_get_price_decimals(),
			'point'    => wc_get_price_decimal_separator(),
			'thousand' => wc_get_price_thousand_separator(),
			'need'     => $need,
			'type'     => $discount['type'],
			'off'      => (float) $discount['amount'],
			'saveText' => $m->text( 'save_text', __( 'You save {amount}', 'shopglut' ) ),
		);
		$button = $m->text( 'button', __( 'Add selected to cart', 'shopglut' ) );
		echo '<p class="sg-fbt-total">' . esc_html( $m->text( 'total_label', __( 'Total:', 'shopglut' ) ) ) . ' <del hidden></del> <strong data-fmt="' . esc_attr( wp_json_encode( $fmt ) ) . '">' . wp_kses_post( wc_price( 0 ) ) . '</strong> <span class="sg-fbt-saved" hidden></span></p>';
		echo '<button type="submit" class="button alt" data-label="' . esc_attr( $button ) . '">' . esc_html( str_replace( array( '{count}', '{total}' ), '', $button ) ) . '</button></form>';
		$below = trim( (string) $m->opt( 'text_below', '' ) );
		if ( '' !== $below ) {
			echo '<div class="sg-fbt-below">' . wp_kses_post( wpautop( $below ) ) . '</div>';
		}
		echo '</section>';
		$this->assets();
		do_action( 'shopglut_fbt_shown', $product );
	}

	/* ---------------- Pop-up after add to cart ---------------- */

	/** The pop-up's inside for a product that was just added, or ''. */
	public function popup_body( $product ) {
		$m = $this->m;
		if ( ! $product || $m->hidden_for( $product ) ) {
			return '';
		}
		$in_cart = function_exists( 'WC' ) && WC()->cart ? wp_list_pluck( WC()->cart->get_cart(), 'product_id' ) : array();
		$rows    = '';
		foreach ( $m->suggestions( $product ) as $item ) {
			if ( in_array( $item->get_id(), $in_cart, true ) ) {
				continue;
			}
			$button = $item->is_type( 'simple' )
				? '<a href="' . esc_url( $item->add_to_cart_url() ) . '" data-quantity="1" data-product_id="' . (int) $item->get_id() . '" class="button add_to_cart_button ajax_add_to_cart" rel="nofollow">' . esc_html__( 'Add', 'shopglut' ) . '</a>'
				: '<a href="' . esc_url( $item->get_permalink() ) . '" class="button">' . esc_html__( 'Choose options', 'shopglut' ) . '</a>';
			$rows  .= '<li>' . wp_kses_post( $item->get_image( array( 64, 64 ) ) ) . '<span><a href="' . esc_url( $item->get_permalink() ) . '">' . esc_html( $item->get_name() ) . '</a><small>' . wp_kses_post( $item->get_price_html() ) . '</small></span>' . $button . '</li>';
		}
		if ( '' === $rows ) {
			return '';
		}
		$heading = str_replace( '{product}', $product->get_name(), $m->text( 'popup_title', __( '{product} is in your cart. Often bought with it:', 'shopglut' ) ) );
		return '<h3>' . esc_html( $heading ) . '</h3><ul>' . $rows . '</ul><p class="sg-fbt-pop-actions"><a class="button" href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'View cart', 'shopglut' ) . '</a> <a class="button alt" href="' . esc_url( wc_get_checkout_url() ) . '">' . esc_html__( 'Checkout', 'shopglut' ) . '</a></p>';
	}

	public function popup_assets() {
		$this->assets();
		wp_enqueue_script( 'wc-add-to-cart' );
		wp_localize_script( 'sg-fbt', 'sgFbtPopup', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'once' => (int) $this->m->opt( 'popup_once', 0 ), 'events' => (int) $this->m->opt( 'popup_events', 0 ) ) );
	}

	public function popup_footer() {
		if ( is_cart() || is_checkout() ) {
			return;
		}
		$body = '';
		// A normal (not AJAX) add on this page load.
		if ( did_action( 'woocommerce_add_to_cart' ) && ! wp_doing_ajax() && isset( $_REQUEST['add-to-cart'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$body = $this->popup_body( wc_get_product( absint( wp_unslash( $_REQUEST['add-to-cart'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		echo '<div class="sg-fbt-pop" hidden role="dialog" aria-modal="true"><div ' . ShopGlut_Kit::box( 'bought-together', 'sg-fbt-pop-box' ) . '><button type="button" class="sg-fbt-pop-close" aria-label="' . esc_attr__( 'Close', 'shopglut' ) . '">&times;</button><div class="sg-fbt-pop-body">' . $body . '</div></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}

	public function popup_ajax() {
		// Read only: the same list any visitor of the product page sees.
		$id = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$p  = $id ? wc_get_product( $id ) : false;
		if ( $p && $p->get_parent_id() ) {
			$p = wc_get_product( $p->get_parent_id() );
		}
		wp_send_json_success( array( 'html' => $p && 'publish' === $p->get_status() ? $this->popup_body( $p ) : '' ) );
	}
}
