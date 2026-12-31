<?php
/**
 * Product Table: the HTML of a table.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Table_View class.
 */
class ShopGlut_Product_Table_View {

	/** @var ShopGlut_Module_Product_Table */
	private $m;

	public function __construct( $module ) {
		$this->m = $module;
	}

	/** Whether this visitor may see the table. */
	public function allowed( $atts ) {
		return (bool) apply_filters( 'shopglut_pt_allowed', true, $atts );
	}

	/** @var array Templates whose CSS is on the page. */
	private $styled = array();

	private function assets( $template ) {
		wp_enqueue_style( 'sg-ptable', $this->m->asset( 'table.css' ), array(), SHOPGLUT_VERSION . '.' . filemtime( $this->m->dir . 'assets/table.css' ) );
		if ( ! isset( $this->styled[ $template ] ) ) {
			$this->styled[ $template ] = true;
			wp_add_inline_style( 'sg-ptable', ShopGlut_Product_Table_Templates::css( $template ) );
		}
		if ( wp_script_is( 'sg-ptable', 'enqueued' ) ) {
			return;
		}
		wp_enqueue_script( 'sg-ptable', $this->m->asset( 'table.js' ), array( 'jquery' ), SHOPGLUT_VERSION . '.' . filemtime( $this->m->dir . 'assets/table.js' ), true );
		wp_localize_script(
			'sg-ptable',
			'sgPtable',
			array(
				'add'      => WC_AJAX::get_endpoint( 'sg_pt_add' ),
				'rows'     => WC_AJAX::get_endpoint( 'sg_pt_rows' ),
				'cart'     => wc_get_cart_url(),
				'checkout' => wc_get_checkout_url(),
				// On the demo of a template nothing goes into the cart.
				'demo'     => ShopGlut_Product_Table_Preview::layout() ? __( 'This is a demo: nothing was added to the cart.', 'shopglut' ) : '',
				'viewCart' => __( 'View cart', 'shopglut' ),
				'none'     => __( 'Tick at least one product.', 'shopglut' ),
				'options'  => __( 'Choose the product options first.', 'shopglut' ),
				'error'    => __( 'That did not work. Please try again.', 'shopglut' ),
			)
		);
	}

	/** Option selects for a variable product shown as one row. */
	private function choices( $p ) {
		$list = array();
		foreach ( $p->get_available_variations() as $v ) {
			if ( ! empty( $v['is_in_stock'] ) && ! empty( $v['is_purchasable'] ) ) {
				$list[] = array( 'id' => (int) $v['variation_id'], 'a' => $v['attributes'], 'p' => (float) $v['display_price'], 'h' => wc_price( $v['display_price'] ) );
			}
		}
		$html = '<span class="sg-pt-options" data-variations="' . esc_attr( wp_json_encode( $list ) ) . '">';
		foreach ( $p->get_variation_attributes() as $name => $values ) {
			$key   = 'attribute_' . sanitize_title( $name );
			$label = wc_attribute_label( $name, $p );
			$html .= '<select name="sg_pt_attr[' . (int) $p->get_id() . '][' . esc_attr( $key ) . ']" data-attribute="' . esc_attr( $key ) . '" aria-label="' . esc_attr( $label ) . '"><option value="">' . esc_html( $label ) . '</option>';
			$pairs = array();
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
				$html .= '<option value="' . esc_attr( $value ) . '">' . esc_html( $text ) . '</option>';
			}
			$html .= '</select>';
		}
		return $html . '<input type="hidden" name="sg_pt_var[' . (int) $p->get_id() . ']" value=""></span>';
	}

	private function terms( $id, $taxonomy ) {
		$terms = get_the_terms( $id, $taxonomy );
		return esc_html( is_array( $terms ) ? implode( ', ', wp_list_pluck( $terms, 'name' ) ) : '' );
	}

	private function quantity( $p, $atts ) {
		$max = $p->get_max_purchase_quantity();
		$min = (int) $atts['qty_default'] > 0 ? $p->get_min_purchase_quantity() : 0;
		return '<input type="number" class="qty" name="sg_pt_qty[' . (int) $p->get_id() . ']" value="' . esc_attr( (int) $atts['qty_default'] > 0 ? max( $min, 1 ) : 0 ) . '" min="' . esc_attr( $min ) . '"' . ( $max > 0 ? ' max="' . esc_attr( $max ) . '"' : '' ) . ' step="1" aria-label="' . esc_attr__( 'Quantity', 'shopglut' ) . '">';
	}

	/** One cell: HTML. */
	private function cell( $column, $p, $atts, $has_options ) {
		$parent = $p->get_parent_id() ? $p->get_parent_id() : $p->get_id();
		switch ( $column ) {
			case 'image':
				$img  = wp_kses_post( $p->get_image( 'thumbnail' ) );
				$full = 'yes' === $atts['zoom'] ? wp_get_attachment_image_url( $p->get_image_id(), 'large' ) : '';
				return $full ? '<a href="' . esc_url( $full ) . '" class="sg-pt-zoom">' . $img . '</a>' : $img;
			case 'name':
				return '<a href="' . esc_url( $p->get_permalink() ) . '">' . esc_html( $p->get_name() ) . '</a>' . ( $has_options ? $this->choices( $p ) : '' );
			case 'sku':
				return esc_html( $p->get_sku() );
			case 'price':
				return '<span class="sg-pt-money">' . wp_kses_post( $p->get_price_html() ) . '</span>';
			case 'stock':
				return '<span class="' . ( $p->is_in_stock() ? 'sg-pt-in' : 'sg-pt-out' ) . '">' . esc_html( $p->is_in_stock() ? ( $p->managing_stock() ? (string) $p->get_stock_quantity() : __( 'In stock', 'shopglut' ) ) : __( 'Out of stock', 'shopglut' ) ) . '</span>';
			case 'qty':
				return $this->quantity( $p, $atts );
			case 'cart':
				if ( $p->is_type( 'variable' ) && ! $has_options ) {
					return '<a class="button" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html__( 'Choose options', 'shopglut' ) . '</a>';
				}
				return '<button type="button" class="button sg-pt-add"' . disabled( ! $p->is_in_stock(), true, false ) . '>' . esc_html__( 'Add', 'shopglut' ) . '</button>';
			case 'total':
				return '<span class="sg-pt-line"></span>';
			case 'category':
				return $this->terms( $parent, 'product_cat' );
			case 'tags':
				return $this->terms( $parent, 'product_tag' );
			case 'brand':
				return taxonomy_exists( 'product_brand' ) ? $this->terms( $parent, 'product_brand' ) : '';
			case 'weight':
				return esc_html( $p->has_weight() ? wc_format_weight( $p->get_weight() ) : '' );
			case 'dimensions':
				return esc_html( $p->has_dimensions() ? wc_format_dimensions( $p->get_dimensions( false ) ) : '' );
			case 'description':
				return esc_html( wp_trim_words( wp_strip_all_tags( $p->get_short_description() ? $p->get_short_description() : $p->get_description() ), 15 ) );
			case 'rating':
				return wp_kses_post( wc_get_rating_html( $p->get_average_rating() ) );
			case 'reviews':
				return (string) (int) $p->get_review_count();
			case 'id':
				return (string) (int) $p->get_id();
			case 'date':
				return esc_html( $p->get_date_created() ? wc_format_datetime( $p->get_date_created() ) : '' );
			case 'sale':
				return $p->is_on_sale() ? '<span class="sg-pt-sale">' . esc_html__( 'Sale', 'shopglut' ) . '</span>' : '';
			case 'view':
				return '<a class="button" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html__( 'View', 'shopglut' ) . '</a>';
			case 'quickview':
				// Opened by the Quick View module when it is on.
				return '<a class="button" href="' . esc_url( $p->get_permalink() ) . '" data-sg-quickview="' . (int) $parent . '">' . esc_html__( 'Quick view', 'shopglut' ) . '</a>';
		}
		if ( 0 === strpos( $column, 'attr:' ) ) {
			$name  = substr( $column, 5 );
			$value = $p->get_attribute( $name );
			if ( '' === $value && $p->is_type( 'variation' ) ) {
				$value = wc_get_product( $parent )->get_attribute( $name );
			}
			return esc_html( $value );
		}
		if ( 0 === strpos( $column, 'tax:' ) ) {
			return $this->terms( $parent, substr( $column, 4 ) );
		}
		$value = $p->get_meta( substr( $column, 6 ) );
		/** The Custom Fields module writes labels instead of stored values, and nothing for a private field. */
		return esc_html( (string) apply_filters( 'shopglut_field_text', is_scalar( $value ) ? (string) $value : '', substr( $column, 6 ), $p->get_id() ) );
	}

	/** The filters a table offers: key => array( label, type ). */
	private function filter_list( $atts ) {
		$out = array();
		if ( 'yes' !== $atts['filter'] ) {
			return $out;
		}
		foreach ( array_filter( array_map( 'trim', explode( ',', (string) $atts['filters'] ) ) ) as $name ) {
			$tax = array( 'category' => 'product_cat', 'tag' => 'product_tag', 'brand' => 'product_brand' )[ $name ] ?? ( 0 === strpos( $name, 'attr:' ) ? substr( $name, 5 ) : ( 0 === strpos( $name, 'tax:' ) ? substr( $name, 4 ) : '' ) );
			if ( $tax && taxonomy_exists( $tax ) && is_object_in_taxonomy( 'product', $tax ) ) {
				$labels      = get_taxonomy( $tax )->labels;
				$out[ $tax ] = array( 0 === strpos( $tax, 'pa_' ) ? wc_attribute_label( $tax ) : $labels->singular_name, 'terms' );
			} elseif ( in_array( $name, array( 'price', 'stock', 'sale' ), true ) ) {
				$out[ $name ] = array( array( 'price' => __( 'Price', 'shopglut' ), 'stock' => __( 'In stock only', 'shopglut' ), 'sale' => __( 'On sale only', 'shopglut' ) )[ $name ], $name );
			}
		}
		return $out;
	}

	private function tools( $rows, $atts ) {
		$h = '';
		if ( 'yes' === $atts['search'] ) {
			$h .= '<input type="search" class="sg-pt-search" placeholder="' . esc_attr__( 'Search products', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Search products', 'shopglut' ) . '">';
		}
		$server = 'yes' === $atts['ajax'];
		$any    = false;
		foreach ( $this->filter_list( $atts ) as $name => $filter ) {
			list( $label, $type ) = $filter;
			if ( 'price' === $type ) {
				$h  .= '<span class="sg-pt-range"><input type="number" min="0" step="any" data-filter="min_price" placeholder="' . esc_attr__( 'Min price', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Min price', 'shopglut' ) . '"><input type="number" min="0" step="any" data-filter="max_price" placeholder="' . esc_attr__( 'Max price', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Max price', 'shopglut' ) . '"></span>';
				$any = true;
				continue;
			}
			if ( 'terms' !== $type ) {
				$h  .= '<label class="sg-pt-flag"><input type="checkbox" value="1" data-filter="' . esc_attr( $name ) . '"> ' . esc_html( $label ) . '</label>';
				$any = true;
				continue;
			}
			// A table that holds all its rows offers only the values they have.
			$terms = array();
			if ( $server ) {
				foreach ( get_terms( array( 'taxonomy' => $name, 'hide_empty' => true ) ) as $term ) {
					$terms[ $term->slug ] = $term->name;
				}
			} else {
				foreach ( $rows as $p ) {
					$list = get_the_terms( $p->get_parent_id() ? $p->get_parent_id() : $p->get_id(), $name );
					foreach ( is_array( $list ) ? $list : array() as $term ) {
						$terms[ $term->slug ] = $term->name;
					}
				}
			}
			if ( count( $terms ) < 2 ) {
				continue;
			}
			asort( $terms );
			$any = true;
			/* translators: %s: category, tag or attribute. */
			$h .= '<select data-filter="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $label ) . '"><option value="">' . esc_html( sprintf( __( 'All: %s', 'shopglut' ), $label ) ) . '</option>';
			foreach ( $terms as $slug => $text ) {
				$h .= '<option value="' . esc_attr( $slug ) . '">' . esc_html( $text ) . '</option>';
			}
			$h .= '</select>';
		}
		if ( 'yes' === $atts['sort_menu'] ) {
			$h .= '<select class="sg-pt-order" aria-label="' . esc_attr__( 'Sort by', 'shopglut' ) . '"><option value="">' . esc_html__( 'Sort by', 'shopglut' ) . '</option>';
			foreach ( array( 'title:asc' => __( 'Name', 'shopglut' ), 'price:asc' => __( 'Price: low to high', 'shopglut' ), 'price:desc' => __( 'Price: high to low', 'shopglut' ), 'date:desc' => __( 'Newest', 'shopglut' ), 'popularity:desc' => __( 'Most bought', 'shopglut' ), 'rating:desc' => __( 'Best rated', 'shopglut' ) ) as $value => $text ) {
				$h .= '<option value="' . esc_attr( $value ) . '">' . esc_html( $text ) . '</option>';
			}
			$h .= '</select>';
		}
		if ( $any || 'yes' === $atts['search'] ) {
			$h .= '<button type="button" class="sg-pt-reset" hidden>' . esc_html__( 'Reset', 'shopglut' ) . '</button>';
		}
		/** More tools above the table. */
		return $h . apply_filters( 'shopglut_product_table_tools', '', $rows, $atts );
	}

	/** The rows' HTML. */
	public function body( $rows, $cols, $atts ) {
		$body   = '';
		$hidden = array_filter( array_map( 'trim', explode( ',', (string) $atts['mobile_hide'] ) ) );
		$taxes  = array_keys( array_filter( $this->filter_list( $atts ), static function ( $f ) { return 'terms' === $f[1]; } ) );
		foreach ( $rows as $p ) {
			$id     = $p->get_id();
			$parent = $p->get_parent_id() ? $p->get_parent_id() : $id;
			$terms  = array();
			foreach ( $taxes as $tax ) {
				$list = get_the_terms( $parent, $tax );
				foreach ( is_array( $list ) ? $list : array() as $term ) {
					$terms[] = $tax . '=' . $term->slug;
				}
			}
			$variable = $p->is_type( 'variable' );
			$options  = $variable && 'dropdown' === $atts['variations'];
			$pick     = $p->is_in_stock() && ( ! $variable || $options );
			$price    = $variable ? wc_get_price_to_display( $p, array( 'price' => $p->get_variation_price( 'min' ) ) ) : wc_get_price_to_display( $p );
			$body    .= '<tr data-id="' . (int) $id . '" data-terms="' . esc_attr( implode( ' ', $terms ) ) . '" data-price="' . esc_attr( (float) $price ) . '" data-stock="' . ( $p->is_in_stock() ? 1 : 0 ) . '" data-sale="' . ( $p->is_on_sale() ? 1 : 0 ) . '">';
			// A row that cannot be ticked keeps an unusable box, so that the columns stay in line.
			$body .= '<td class="sg-pt-check"' . ( 'yes' === $atts['select'] ? '' : ' hidden' ) . '><input type="checkbox" name="sg_pt_pick[]" value="' . (int) $id . '"' . disabled( ! $pick, true, false ) . ' aria-label="' . esc_attr( $p->get_name() ) . '"></td>';
			// With options chosen in the row, the name column carries them; without one, the first column does.
			$options_at = isset( $cols['name'] ) ? 'name' : (string) array_key_first( $cols );
			foreach ( $cols as $key => $label ) {
				$sort  = 'price' === $key ? ' data-sgpt-sort="' . esc_attr( (float) $price ) . '"' : '';
				$class = 'sg-pt-' . sanitize_html_class( str_replace( ':', '-', $key ) ) . ( in_array( $key, $hidden, true ) ? ' sg-pt-nomobile' : '' );
				$cell  = $this->cell( $key, $p, $atts, $options );
				if ( $options && $key === $options_at && 'name' !== $key ) {
					$cell .= $this->choices( $p );
				}
				$body .= '<td class="' . esc_attr( $class ) . '" data-label="' . esc_attr( $label ) . '"' . $sort . '>' . $cell . '</td>';
			}
			$body .= '</tr>';
		}
		return $body;
	}

	public function table( $atts ) {
		if ( ! $this->allowed( $atts ) ) {
			return (string) apply_filters( 'shopglut_pt_denied', '', $atts );
		}
		$cols   = ShopGlut_Module_Product_Table::columns( $atts );
		$server = 'yes' === $atts['ajax'];
		$result = ShopGlut_Product_Table_Query::run( $atts );
		$rows   = $result['rows'];
		if ( ! $rows ) {
			return '<p>' . esc_html__( 'No products found.', 'shopglut' ) . '</p>';
		}
		$template = max( 1, (int) ( $atts['template'] ?? 1 ) );
		$this->assets( $template );
		$json = wp_json_encode( $atts );
		$fmt  = array( 'symbol' => html_entity_decode( get_woocommerce_currency_symbol() ), 'pos' => get_option( 'woocommerce_currency_pos' ), 'dec' => wc_get_price_decimals() );
		$conf = array( 'page' => 'none' === $atts['pagination'] ? 0 : max( 0, (int) $atts['page_size'] ), 'more' => 'more' === $atts['pagination'], 'server' => $server, 'pages' => $result['pages'], 'money' => $fmt, 'after' => $atts['after_add'] );
		if ( $server ) {
			$conf += array( 'atts' => $json, 'sig' => wp_hash( 'sgpt' . $json ) );
		}
		$style = in_array( $atts['style'], array( 'striped', 'bordered', 'dark' ), true ) ? ' sg-ptable-' . $atts['style'] : '';
		$h     = '<form method="post" class="sg-ptable-form sg-pt-t' . $template . '" data-config="' . esc_attr( wp_json_encode( $conf ) ) . '">' . wp_nonce_field( 'sg_ptable', 'sg_ptable_nonce', true, false );
		$h    .= '<div class="sg-ptable-tools">' . $this->tools( $rows, $atts ) . '</div>';
		$h    .= '<div class="sg-ptable-wrap"><table class="sg-ptable shop_table' . esc_attr( $style ) . ( 'yes' === $atts['sort'] ? ' is-sortable' : '' ) . '"><thead><tr><th class="sg-pt-check"' . ( 'yes' === $atts['select'] ? '' : ' hidden' ) . '><input type="checkbox" class="sg-pt-all" aria-label="' . esc_attr__( 'Select all shown', 'shopglut' ) . '"></th>';
		$hidden = array_filter( array_map( 'trim', explode( ',', (string) $atts['mobile_hide'] ) ) );
		foreach ( $cols as $key => $label ) {
			$h .= '<th data-col="' . esc_attr( $key ) . '"' . ( in_array( $key, $hidden, true ) ? ' class="sg-pt-nomobile"' : '' ) . '>' . esc_html( $label ) . '</th>';
		}
		$h .= '</tr></thead><tbody>' . $this->body( $rows, $cols, $atts ) . '</tbody></table></div>';
		$h .= '<p class="sg-pt-empty" hidden>' . esc_html__( 'No products match.', 'shopglut' ) . '</p>';
		$h .= '<p class="sg-pt-pages" hidden><button type="button" class="button sg-pt-prev">&larr;</button> <span></span> <button type="button" class="button sg-pt-next">&rarr;</button></p>';
		$h .= '<p class="sg-pt-more" hidden><button type="button" class="button">' . esc_html__( 'Load more', 'shopglut' ) . '</button></p>';
		$h .= '<p class="sg-pt-message" role="status" hidden></p>';
		if ( 'yes' === $atts['select'] ) {
			$h .= '<p class="sg-pt-foot">';
			if ( 'yes' === $atts['total'] ) {
				$h .= '<span class="sg-pt-total">' . esc_html__( 'Selected:', 'shopglut' ) . ' <strong>0</strong></span> ';
			}
			$h .= '<button type="submit" class="button alt">' . esc_html__( 'Add selected to cart', 'shopglut' ) . '</button></p>';
		}
		return $h . '</form>';
	}
}
