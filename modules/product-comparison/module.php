<?php
/**
 * Product Comparison: pick products and see them side by side, on page designs that have a place for it.
 * The list is kept in the visitor's browser.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Product_Comparison class.
 */
class ShopGlut_Module_Product_Comparison extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	/** Most products in one comparison. */
	const MAX = 4;

	public function id() {
		return 'product-comparison';
	}

	public function info() {
		return array(
			'title'       => __( 'Product Comparison', 'shopglut' ),
			'description' => __( 'A floating compare bar and a side-by-side table with add to cart.', 'shopglut' ),
			'icon'        => 'faScaleBalanced',
			'category'    => 'engagement',
			'layouts'       => true,
			'single_design' => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Table template', 'shopglut' ),
			'layouts_label' => __( 'Table templates', 'shopglut' ),
			'order'       => 110,
			'pro_features' => array(
				__( '20 more templates', 'shopglut' ),
			),
			'features'    => array(
				__( '15 free templates with Preview and Customize', 'shopglut' ),
				__( 'Price, rating, stock, SKU and attributes of up to 4 products', 'shopglut' ),
				__( 'On standard shop and product pages, on page designs, and as a page by shortcode', 'shopglut' ),
				__( 'Choose the rows, highlight or show only differences', 'shopglut' ),
				__( 'Search and add inside the table, reorder columns, saved list for signed in customers', 'shopglut' ),
			),
		);
	}

	/**
	 * The ten table designs.
	 *
	 * @return array
	 */
	public static function designs() {
		return array(
			'cmp-classic' => __( 'Classic popup', 'shopglut' ),
			'cmp-striped' => __( 'Striped rows', 'shopglut' ),
			'cmp-cards'   => __( 'Cards side by side', 'shopglut' ),
			'cmp-sheet'   => __( 'Bottom sheet', 'shopglut' ),
			'cmp-drawer'  => __( 'Drawer from the right', 'shopglut' ),
			'cmp-full'    => __( 'Full screen', 'shopglut' ),
			'cmp-minimal' => __( 'Minimal lines', 'shopglut' ),
			'cmp-boxed'   => __( 'Boxed grid', 'shopglut' ),
			'cmp-accent'  => __( 'Accent header', 'shopglut' ),
			'cmp-dark'    => __( 'Dark', 'shopglut' ),
		);
	}

	public function boot() {
		$this->kit()->boot();
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'shopglut_module_design_list', array( $this, 'design_list' ), 10, 2 );
		add_filter( 'shopglut_design_card_actions', array( $this, 'card_button' ), 20, 3 );
		add_filter( 'shopglut_design_product_actions', array( $this, 'product_button' ), 20, 3 );
		add_action( 'wc_ajax_shopglut_compare', array( $this, 'ajax' ) );
		// Standard WooCommerce pages. Page designs have their own places.
		if ( $this->opt( 'on_shop', 1 ) ) {
			add_action( 'woocommerce_after_shop_loop_item', array( $this, 'standard' ), 'before' === $this->opt( 'shop_position', 'after' ) ? 8 : 16 );
		}
		if ( $this->opt( 'on_single', 1 ) ) {
			add_action( 'before' === $this->opt( 'single_position', 'after' ) ? 'woocommerce_before_add_to_cart_form' : 'woocommerce_after_add_to_cart_form', array( $this, 'standard' ), 25 );
		}
		add_shortcode( 'shopglut_compare', array( $this, 'shortcode' ) );
		add_shortcode( 'shopglut_compare_button', array( $this, 'button_shortcode' ) );
		add_shortcode( 'shopglut_compare_link', array( $this, 'link_shortcode' ) );
		add_action( 'wc_ajax_shopglut_compare_search', array( $this, 'ajax_search' ) );
		add_action( 'wc_ajax_shopglut_compare_save', array( $this, 'ajax_save' ) );
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'product-comparison', $key, $default );
	}

	/** Most products at once. */
	public function limit() {
		return max( 2, min( 6, (int) $this->opt( 'max', self::MAX ) ) );
	}

	const SAVED = '_shopglut_compare';

	private function assets( $design, $accent ) {
		wp_enqueue_style( 'shopglut-compare', $this->url . 'assets/compare.css', array(), filemtime( __DIR__ . '/assets/compare.css' ) );
		wp_enqueue_script( 'wc-add-to-cart' );
		if ( wp_script_is( 'shopglut-compare' ) ) {
			return;
		}
		wp_enqueue_script( 'shopglut-compare', $this->url . 'assets/compare.js', array(), filemtime( __DIR__ . '/assets/compare.js' ), true );
		$designs = (array) apply_filters( 'shopglut_module_design_list', self::designs(), 'product-comparison' );
		$page    = (int) $this->opt( 'page', 0 );
		$config  = array(
			'url'      => WC_AJAX::get_endpoint( 'shopglut_compare' ),
			'search'   => $this->opt( 'search', 1 ) ? WC_AJAX::get_endpoint( 'shopglut_compare_search' ) : '',
			'save'     => is_user_logged_in() ? WC_AJAX::get_endpoint( 'shopglut_compare_save' ) : '',
			'nonce'    => is_user_logged_in() ? wp_create_nonce( 'sg_compare' ) : '',
			'saved'    => is_user_logged_in() ? self::saved( get_current_user_id() ) : array(),
			'user'     => get_current_user_id(),
			'design'   => isset( $designs[ $design ] ) ? $design : 'cmp-classic',
			'accent'   => $accent,
			'skin'     => $this->kit()->classes(),
			'style'    => $this->kit()->style(),
			'max'      => $this->limit(),
			'page'     => $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : '',
			'toPage'   => 'page' === $this->opt( 'open_in', 'popup' ),
			'autoOpen' => (bool) $this->opt( 'auto_open', 0 ),
			'sameCat'  => (bool) $this->opt( 'same_category', 0 ),
			'i18n'     => array(
				'add'     => $this->text( 'text_add', __( 'Compare', 'shopglut' ) ),
				'added'   => $this->text( 'text_added', __( 'Added to compare', 'shopglut' ) ),
				'open'    => __( 'Compare now', 'shopglut' ),
				'clear'   => __( 'Clear', 'shopglut' ),
				/* translators: %d: number of products */
				'count'   => __( '%d to compare', 'shopglut' ),
				/* translators: %d: number of products */
				'full'    => __( 'You can compare up to %d products.', 'shopglut' ),
				'other'   => __( 'Compare products from the same category.', 'shopglut' ),
				'close'   => __( 'Close comparison', 'shopglut' ),
				'error'   => __( 'The comparison could not be loaded.', 'shopglut' ),
				'search'  => __( 'Add a product: type its name', 'shopglut' ),
				'nothing' => __( 'No products found.', 'shopglut' ),
				'empty'   => __( 'No products to compare yet.', 'shopglut' ),
				'remove'  => __( 'Remove', 'shopglut' ),
			),
		);
		wp_add_inline_script( 'shopglut-compare', 'window.shopglutCompare=' . wp_json_encode( $config ) . ';', 'before' );
	}

	private function text( $key, $default ) {
		$text = trim( (string) $this->opt( $key ) );
		return '' === $text ? $default : $text;
	}

	/** A signed in customer's list. */
	public static function saved( $user_id ) {
		return array_values( array_filter( array_map( 'absint', (array) get_user_meta( $user_id, self::SAVED, true ) ) ) );
	}

	public function ajax_save() {
		if ( ! is_user_logged_in() || ! check_ajax_referer( 'sg_compare', 'nonce', false ) ) {
			wp_send_json_error( null, 403 );
		}
		$this->save_list( get_current_user_id(), isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '' );
		wp_send_json_success();
	}

	public function save_list( $user_id, $ids ) {
		$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $ids ) ) ) ) ), 0, $this->limit() );
		if ( $ids ) {
			update_user_meta( $user_id, self::SAVED, $ids );
		} else {
			delete_user_meta( $user_id, self::SAVED );
		}
		return $ids;
	}

	/** Products matching a name or SKU, for the search box in the comparison. */
	public function find( $term ) {
		$found = array();
		if ( strlen( trim( $term ) ) < 2 ) {
			return $found;
		}
		foreach ( WC_Data_Store::load( 'product' )->search_products( $term, '', false, false, 30 ) as $id ) {
			$p = wc_get_product( $id );
			if ( $p && $this->may_compare( $p ) && ! post_password_required( $p->get_id() ) ) {
				$found[] = array( 'name' => wp_strip_all_tags( $p->get_name() ) ) + $this->card( $p );
				if ( count( $found ) >= 8 ) {
					break;
				}
			}
		}
		return $found;
	}

	public function ajax_search() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read only search.
		wp_send_json_success( $this->find( isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '' ) );
	}

	/** Whether the store offers this product for comparison. */
	public function may_compare( $p ) {
		if ( ! $p || $p->is_type( 'variation' ) || 'publish' !== $p->get_status() || ! $p->is_visible() ) {
			return false;
		}
		$hidden = array_filter( array_map( 'sanitize_title', explode( ',', (string) $this->opt( 'hide_cats' ) ) ) );
		return ! $hidden || ! has_term( $hidden, 'product_cat', $p->get_id() );
	}

	/** What the bar needs to know about a product. */
	private function card( $p ) {
		$image = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' );
		return array(
			'id'   => $p->get_id(),
			'img'  => (string) $image,
			'cats' => implode( ',', $p->get_category_ids() ),
		);
	}

	/** One compare button. */
	public function toggle( $p, $classes = '' ) {
		$card = $this->card( $p );
		return '<button type="button" class="sgcmp-toggle' . ( $classes ? ' ' . esc_attr( $classes ) : '' ) . '" data-compare="' . (int) $card['id'] . '" data-img="' . esc_url( $card['img'] ) . '" data-cats="' . esc_attr( $card['cats'] ) . '" data-name="' . esc_attr( wp_strip_all_tags( $p->get_name() ) ) . '" aria-pressed="false">' . esc_html( $this->text( 'text_add', __( 'Compare', 'shopglut' ) ) ) . '</button>';
	}

	private function standard_assets() {
		$this->assets( (string) $this->opt( 'design', 'cmp-classic' ), (string) sanitize_hex_color( (string) $this->opt( 'accent' ) ) );
	}

	public function standard() {
		global $product;
		if ( $product instanceof WC_Product && ! ShopGlut_Slots::held( 'product-comparison' ) && $this->may_compare( $product ) ) {
			$this->standard_assets();
			echo $this->toggle( $product, 'button sgcmp-standard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in toggle().
		}
	}

	/** [shopglut_compare_button id=""]: a button for a product (the current one without id). */
	public function button_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'shopglut_compare_button' );
		$p    = wc_get_product( $atts['id'] ? absint( $atts['id'] ) : get_the_ID() );
		if ( ! $p || ! $this->may_compare( $p ) ) {
			return '';
		}
		$this->standard_assets();
		return $this->toggle( $p, 'button' );
	}

	/** [shopglut_compare_link text=""]: opens the comparison and shows how many are in it. */
	public function link_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'text' => __( 'Compare', 'shopglut' ) ), $atts, 'shopglut_compare_link' );
		$this->standard_assets();
		return '<a href="#" class="sgcmp-link" data-sgcmp-open>' . esc_html( $atts['text'] ) . ' (<span data-sgcmp-count>0</span>)</a>';
	}

	public function design_list( $list, $module ) {
		return 'product-comparison' === $module ? self::designs() : $list;
	}

	public function card_button( $html, $p, $view ) {
		return $view->has_slot( 'card_compare' ) && ! ShopGlut_Design_Modules::hidden( 'product-comparison' ) ? $html . $this->button( $p, $view ) : $html;
	}

	public function product_button( $html, $p, $view ) {
		return $view->has_slot( 'compare' ) && ! ShopGlut_Design_Modules::hidden( 'product-comparison' ) ? $html . $this->button( $p, $view ) : $html;
	}

	/**
	 * A compare button, with the script and styles.
	 *
	 * @param WC_Product           $p    Product.
	 * @param ShopGlut_Design_View $view View.
	 * @return string
	 */
	private function button( $p, $view ) {
		$chosen = ShopGlut_Module_Designs::chosen( 'product-comparison', $view );
		$this->assets( $chosen ? $chosen : 'cmp-classic', $view->accent() );
		return $this->may_compare( $p ) ? $this->toggle( $p ) : '';
	}

	/** Rows the shop can show or hide: key => label. */
	public static function field_choices() {
		return array(
			'price'       => __( 'Price', 'shopglut' ),
			'rating'      => __( 'Rating', 'shopglut' ),
			'stock'       => __( 'Availability', 'shopglut' ),
			'sku'         => __( 'SKU', 'shopglut' ),
			'description' => __( 'Description', 'shopglut' ),
			'weight'      => __( 'Weight', 'shopglut' ),
			'dimensions'  => __( 'Dimensions', 'shopglut' ),
			'attributes'  => __( 'Attributes', 'shopglut' ),
			'categories'  => __( 'Categories', 'shopglut' ),
			'tags'        => __( 'Tags', 'shopglut' ),
			'brand'       => __( 'Brand', 'shopglut' ),
			'reviews'     => __( 'Reviews', 'shopglut' ),
		);
	}

	/** Products from a list of IDs that anyone may see. */
	public function visible_products( $text ) {
		$ids      = array_slice( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $text ) ) ) ), 0, $this->limit() );
		$products = array();
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p && ! $p->is_type( 'variation' ) && 'publish' === $p->get_status() && $p->is_visible() && ! post_password_required( $id ) ) {
				$products[] = $p;
			}
		}
		return $products;
	}

	/**
	 * The comparison table. Public and read only: the same information as the product pages.
	 *
	 * @param WC_Product[] $products Products.
	 * @param bool         $remove   With remove buttons (the popup).
	 * @return string
	 */
	public function table( $products, $remove = true ) {
		$choices = self::field_choices();
		$chosen  = array_filter( array_map( 'trim', explode( ',', (string) $this->opt( 'fields', 'price,rating,stock,sku,description,attributes' ) ) ) );
		$names   = array();
		if ( in_array( 'attributes', $chosen, true ) ) {
			foreach ( $products as $p ) {
				foreach ( $p->get_attributes() as $attribute ) {
					if ( is_object( $attribute ) && $attribute->get_visible() ) {
						$names[ $attribute->get_name() ] = wc_attribute_label( $attribute->get_name() );
					}
				}
			}
		}
		$rows = array();
		$head = array();
		foreach ( $products as $i => $p ) {
			$move = '';
			if ( $remove && count( $products ) > 1 ) {
				$move = '<span class="sgcmp-move"><button type="button" data-move="-1" data-id="' . (int) $p->get_id() . '" aria-label="' . esc_attr__( 'Move left', 'shopglut' ) . '"' . ( 0 === $i ? ' disabled' : '' ) . '>‹</button><button type="button" data-move="1" data-id="' . (int) $p->get_id() . '" aria-label="' . esc_attr__( 'Move right', 'shopglut' ) . '"' . ( count( $products ) - 1 === $i ? ' disabled' : '' ) . '>›</button></span>';
			}
			$head[] = ( $remove ? '<button type="button" class="sgcmp-remove" data-remove="' . (int) $p->get_id() . '" aria-label="' . esc_attr__( 'Remove', 'shopglut' ) . '">×</button>' : '' ) . $move . '<a href="' . esc_url( $p->get_permalink() ) . '">' . $p->get_image( 'woocommerce_thumbnail' ) . '<b>' . esc_html( $p->get_name() ) . '</b></a>' . ShopGlut_Design_View::add_button( $p, 'sgcmp-add' );
			foreach ( $chosen as $key ) {
				if ( ! isset( $choices[ $key ] ) || 'attributes' === $key ) {
					continue;
				}
				$stock = $p->get_availability();
				switch ( $key ) {
					case 'price':
						$value = '<span class="sgcmp-price">' . $p->get_price_html() . '</span>';
						break;
					case 'rating':
						$value = ShopGlut_Design_View::stars( $p ) ?: '—';
						break;
					case 'stock':
						$value = esc_html( $stock['availability'] ? $stock['availability'] : ( $p->is_in_stock() ? __( 'In stock', 'shopglut' ) : __( 'Out of stock', 'shopglut' ) ) );
						break;
					case 'sku':
						$value = esc_html( $p->get_sku() ?: '—' );
						break;
					case 'weight':
						$value = esc_html( $p->has_weight() ? wc_format_weight( $p->get_weight() ) : '—' );
						break;
					case 'dimensions':
						$value = esc_html( $p->has_dimensions() ? wc_format_dimensions( $p->get_dimensions( false ) ) : '—' );
						break;
					case 'categories':
					case 'tags':
					case 'brand':
						$taxonomy = array( 'categories' => 'product_cat', 'tags' => 'product_tag', 'brand' => 'product_brand' )[ $key ];
						$terms    = taxonomy_exists( $taxonomy ) ? wp_get_post_terms( $p->get_id(), $taxonomy, array( 'fields' => 'names' ) ) : array();
						$value    = esc_html( is_wp_error( $terms ) || ! $terms ? '—' : implode( ', ', $terms ) );
						break;
					case 'reviews':
						$value = esc_html( (string) $p->get_review_count() );
						break;
					default:
						$value = esc_html( wp_trim_words( wp_strip_all_tags( $p->get_short_description() ), 30 ) ?: '—' );
				}
				$rows[ $choices[ $key ] ][ $i ] = $value;
			}
			foreach ( $names as $name => $label ) {
				$rows[ $label ][ $i ] = esc_html( $p->get_attribute( $name ) ?: '—' );
			}
		}
		/**
		 * Rows of the comparison: label => one cell per product (escaped HTML).
		 *
		 * @param array        $rows     Rows.
		 * @param WC_Product[] $products Products.
		 */
		$rows  = (array) apply_filters( 'shopglut_compare_rows', $rows, $products );
		$html  = '<tr><th scope="row"></th><td>' . implode( '</td><td>', $head ) . '</td></tr>';
		$mixed = false;
		foreach ( $rows as $label => $cells ) {
			$same  = count( $products ) > 1 && 1 === count( array_unique( $cells ) );
			$mixed = $mixed || ( ! $same && count( $products ) > 1 );
			$html .= '<tr class="' . ( $same ? 'is-same' : ( count( $products ) > 1 && $this->opt( 'highlight', 1 ) ? 'is-different' : '' ) ) . '"><th scope="row">' . esc_html( $label ) . '</th><td>' . implode( '</td><td>', $cells ) . '</td></tr>';
		}
		$tools = $mixed && $this->opt( 'only_differences', 1 ) ? '<p class="sgcmp-tools"><label><input type="checkbox" onchange="this.closest(\'.sgcmp-tools\').parentNode.querySelector(\'.sgcmp-table\').classList.toggle(\'only-different\',this.checked)"> ' . esc_html__( 'Show only differences', 'shopglut' ) . '</label></p>' : '';
		/** Tools above the table. */
		$tools .= apply_filters( 'shopglut_compare_tools', '', $products );
		return $tools . '<div class="sgcmp-scroll"><table class="sgcmp-table">' . $html . '</table></div><style>.sgcmp-table.only-different tr.is-same{display:none}.sgcmp-table tr.is-different td{background:rgba(234,179,8,.10)}.sgcmp-tools{margin:0 0 8px}</style>';
	}

	/** The comparison open with sample products, for the demo of a template. */
	public function demo_window() {
		$this->standard_assets();
		$html = $this->table( array( ShopGlut_Kit::sample( 1 ), ShopGlut_Kit::sample( 3 ), ShopGlut_Kit::sample( 4 ) ) );
		wp_add_inline_script( 'shopglut-compare', 'window.shopglutCompareDemo=' . wp_json_encode( $html, JSON_HEX_TAG ) . ';', 'before' );
		return '<p style="min-height:90vh">' . $this->toggle( ShopGlut_Kit::sample( 1 ), 'button sgcmp-standard' ) . '</p>';
	}

	public function ajax() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$products = $this->visible_products( isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '' );
		$cards    = array_map( function ( $p ) { return array( 'name' => wp_strip_all_tags( $p->get_name() ) ) + $this->card( $p ); }, $products );
		if ( ! $products ) {
			wp_send_json_error( null, 404 );
		}
		do_action( 'shopglut_compared', $products );
		wp_send_json_success( array( 'html' => $this->table( $products ), 'items' => $cards ) );
	}

	/** [shopglut_compare ids="1,2"]: a comparison on a page; without ids, the address list or the visitor's own. */
	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'ids' => '' ), $atts, 'shopglut_compare' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only list of public products.
		$ids = $atts['ids'] ? $atts['ids'] : ( isset( $_GET['sg_compare'] ) ? sanitize_text_field( wp_unslash( $_GET['sg_compare'] ) ) : '' );
		$this->standard_assets();
		$design = str_replace( 'cmp-', '', (string) $this->opt( 'design', 'cmp-classic' ) );
		$accent = sanitize_hex_color( (string) $this->opt( 'accent' ) );
		$open   = '<div ' . $this->kit()->attr( 'sgcmp-page sgcmp-' . $design, $accent ? '--acc:' . $accent : '' );
		if ( ! $ids ) {
			// The script fills this with the visitor's list.
			return $open . ' data-sgcmp-page><p>' . esc_html__( 'No products to compare yet.', 'shopglut' ) . '</p></div>';
		}
		$products = $this->visible_products( $ids );
		return $open . '>' . ( $products ? $this->table( $products, false ) : '<p>' . esc_html__( 'No products to compare yet.', 'shopglut' ) . '</p>' ) . '</div>';
	}
}

return 'ShopGlut_Module_Product_Comparison';
