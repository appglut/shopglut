<?php
/**
 * Product Table: lists products in a table with search, filters, quantities and "add selected to cart".
 * [shopglut_product_table] draws the template in use, [shopglut_product_table template="5"] another one; attributes
 * change single options. It can also stand in for the shop and category pages, and for the options of a variable
 * product. Tables saved before there were templates ([shopglut_product_table id="12"]) still work.
 *
 * The module has two tabs. Templates: choose one, and in its Customize screen every option of the table. Settings:
 * what belongs to no template.
 *
 * Attributes: see defaults(). Columns: image,name,sku,price,stock,qty,cart,total,category,tags,brand,weight,
 * dimensions,description,rating,reviews,id,date,sale,view,quickview,attr:pa_color,tax:taxonomy,field:my_key.
 * A column may carry its own heading: "name:Item".
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Product_Table class.
 */
class ShopGlut_Module_Product_Table extends ShopGlut_Module {

	const POST_TYPE = 'sg_product_table';
	const META      = '_sg_table_atts';

	/** @var ShopGlut_Product_Table_View */
	public $view;

	public function id() {
		return 'product-table';
	}

	public function info() {
		return array(
			'title'        => __( 'Product Table', 'shopglut' ),
			'description'  => __( 'A product table with quantities and one "add selected to cart" button, for fast and wholesale ordering.', 'shopglut' ),
			'icon'         => 'faListCheck',
			'category'     => 'cart',
			'order'        => 118,
			'layouts'       => true,
			'single_design' => true,
			'template_url'  => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Table template', 'shopglut' ),
			'layouts_label' => __( 'Table templates', 'shopglut' ),
			'features'     => array(
				__( '15 ready templates, with a live demo while you edit', 'shopglut' ),
				__( '[shopglut_product_table] on any page, with the columns you choose', 'shopglut' ),
				__( 'Search, filters, sorting, pages, AJAX add to cart', 'shopglut' ),
				__( 'Variations as rows or dropdowns; table on shop and product pages', 'shopglut' ),
			),
			'pro_features' => array(
				__( '20 more templates: glass, neon, invoice, tickets, picture cards, side filters and others', 'shopglut' ),
				__( 'Tables and columns per user role', 'shopglut' ),
				__( 'A "bought before" table for quick re-ordering', 'shopglut' ),
				__( 'Quick order by SKU or file, price list download, print', 'shopglut' ),
			),
		);
	}

	/** The templates. The Preview button shows each one with the store's products; a Pro one without Pro its picture. */
	public function templates() {
		$this->load();
		$out = array();
		foreach ( ShopGlut_Product_Table_Templates::defs() as $n => $def ) {
			$out[ 'template' . $n ] = array(
				'title'       => $def[0],
				'description' => $def[1],
				'image'       => $this->url . 'images/templates/template' . $n . '.webp?v=1',
				'pro'         => $n > ShopGlut_Product_Table_Templates::FREE,
				'preview'     => ShopGlut_Product_Table_Templates::available( $n ) ? ShopGlut_Product_Table_Preview::url( 'template' . $n ) : '',
			);
		}
		return $out;
	}

	/** The Customize screen. */
	public function layout_sections( $template, $layout ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return array();
		}
		$this->load();
		return ShopGlut_Product_Table_Fields::sections( $layout );
	}

	private function load() {
		foreach ( array( 'templates', 'fields', 'preview' ) as $file ) {
			require_once $this->dir . 'includes/class-' . $file . '.php';
		}
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	public function opt( $key, $default = '' ) {
		$value = shopglut_get_module_setting( 'product-table', $key, $default );
		return is_array( $value ) ? $default : $value;
	}

	public function asset( $path ) {
		return $this->url . 'assets/' . $path;
	}

	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once SHOPGLUT_PATH . 'includes/class-shopglut-product-rules.php';
		require_once $this->dir . 'includes/class-query.php';
		require_once $this->dir . 'includes/class-view.php';
		require_once $this->dir . 'includes/class-places.php';
		$this->load();
		ShopGlut_Product_Table_Templates::init();
		new ShopGlut_Product_Table_Preview( $this );
		$this->view = new ShopGlut_Product_Table_View( $this );
		new ShopGlut_Product_Table_Places( $this );
		add_action( 'init', array( $this, 'register_type' ) );
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_Product_Table_Admin();
		}
		add_shortcode( 'shopglut_product_table', array( $this, 'shortcode' ) );
		add_action( 'wp_loaded', array( $this, 'add_to_cart' ), 25 );
		add_action( 'wc_ajax_sg_pt_add', array( $this, 'ajax_add' ) );
		add_action( 'wc_ajax_sg_pt_rows', array( $this, 'ajax_rows' ) );
	}

	public function register_type() {
		ShopGlut_Product_Rules::register_type( self::POST_TYPE, __( 'Product Tables', 'shopglut' ), __( 'Product Table', 'shopglut' ), array( 'title' ) );
	}

	/** Shortcode attributes with their built-in defaults. */
	public static function defaults() {
		// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A key of our own data, not a post query.
		return array( 'id' => '', 'template' => '', 'category' => '', 'tag' => '', 'ids' => '', 'exclude' => '', 'exclude_category' => '', 'source' => '', 'product' => '', 'min_price' => '', 'max_price' => '', 'per_page' => 200, 'page_size' => 25, 'variations' => 'yes', 'columns' => 'image,name,sku,price,stock,qty', 'orderby' => 'title', 'order' => 'asc', 'in_stock' => 'no', 'search' => 'yes', 'filter' => 'yes', 'filters' => 'category', 'sort' => 'yes', 'sort_menu' => 'no', 'total' => 'yes', 'select' => 'yes', 'ajax' => 'no', 'pagination' => 'pages', 'qty_default' => 1, 'after_add' => 'stay', 'style' => 'default', 'mobile_hide' => '', 'zoom' => 'no', 'roles' => '', 'guest_hide' => '', 'download' => 'yes', 'print' => 'no' );
	}

	/** The attributes of a table: built-in, then its template's options, then the saved table, then the shortcode. */
	public function atts( $given ) {
		$given    = array_intersect_key( (array) $given, self::defaults() );
		$n        = absint( preg_replace( '/\D/', '', (string) ( $given['template'] ?? '' ) ) );
		$layout   = $n ? ShopGlut_Product_Table_Templates::layout( $n ) : ShopGlut_Product_Table_Templates::current();
		$defaults = self::defaults();
		$atts     = array_merge( $defaults, array_intersect_key( ShopGlut_Product_Table_Templates::values( $layout ), $defaults ) );
		$id       = absint( $given['id'] ?? 0 );
		if ( $id && self::POST_TYPE === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			$saved = get_post_meta( $id, self::META, true );
			$atts  = array_merge( $atts, array_intersect_key( is_array( $saved ) ? $saved : array(), $atts ) );
		}
		// What was asked for may not exist: the number of the template that is drawn.
		return array_merge( $atts, $given, array( 'template' => ShopGlut_Product_Table_Templates::number( $layout ) ) );
	}

	/** Heading of a column; null when the column is not allowed. A heading may follow the key after ":". */
	public static function column_label( $column ) {
		list( $key, $label ) = self::column_parts( $column );
		$labels              = array( 'image' => '', 'name' => __( 'Product', 'shopglut' ), 'sku' => __( 'SKU', 'shopglut' ), 'price' => __( 'Price', 'shopglut' ), 'stock' => __( 'Stock', 'shopglut' ), 'qty' => __( 'Qty', 'shopglut' ), 'cart' => '', 'total' => __( 'Total', 'shopglut' ), 'category' => __( 'Category', 'shopglut' ), 'tags' => __( 'Tags', 'shopglut' ), 'brand' => __( 'Brand', 'shopglut' ), 'weight' => __( 'Weight', 'shopglut' ), 'dimensions' => __( 'Dimensions', 'shopglut' ), 'description' => __( 'Description', 'shopglut' ), 'rating' => __( 'Rating', 'shopglut' ), 'reviews' => __( 'Reviews', 'shopglut' ), 'id' => __( 'ID', 'shopglut' ), 'date' => __( 'Date', 'shopglut' ), 'sale' => __( 'Sale', 'shopglut' ), 'view' => '', 'quickview' => '' );
		if ( isset( $labels[ $key ] ) ) {
			return null === $label ? $labels[ $key ] : $label;
		}
		if ( 0 === strpos( $key, 'attr:' ) ) {
			return null === $label ? wc_attribute_label( substr( $key, 5 ) ) : $label;
		}
		if ( 0 === strpos( $key, 'tax:' ) ) {
			$tax = get_taxonomy( substr( $key, 4 ) );
			return $tax && $tax->public ? ( null === $label ? $tax->labels->singular_name : $label ) : null;
		}
		// A key that starts with "_" is private data and is never shown.
		if ( 0 === strpos( $key, 'field:' ) && '' !== substr( $key, 6 ) && '_' !== substr( $key, 6, 1 ) ) {
			return null === $label ? (string) apply_filters( 'shopglut_field_label', ucfirst( str_replace( array( '_', '-' ), ' ', substr( $key, 6 ) ) ), substr( $key, 6 ) ) : $label;
		}
		return null;
	}

	/** "name:Item" => name, Item. "attr:pa_color:Shade" => attr:pa_color, Shade. */
	public static function column_parts( $column ) {
		$parts = explode( ':', trim( (string) $column ) );
		$key   = array_shift( $parts );
		if ( in_array( $key, array( 'attr', 'tax', 'field' ), true ) && $parts ) {
			$key .= ':' . array_shift( $parts );
		}
		return array( $key, $parts ? implode( ':', $parts ) : null );
	}

	/** Allowed columns of a table: key => heading. */
	public static function columns( $atts ) {
		$out = array();
		foreach ( explode( ',', (string) $atts['columns'] ) as $column ) {
			$label = self::column_label( $column );
			if ( null !== $label ) {
				$out[ self::column_parts( $column )[0] ] = $label;
			}
		}
		return (array) apply_filters( 'shopglut_pt_columns', $out, $atts );
	}

	/** The rows of a table (its first load): products and variations. */
	public function rows( $atts ) {
		$atts += self::defaults();
		return ShopGlut_Product_Table_Query::run( $atts )['rows'];
	}

	public function shortcode( $atts ) {
		return $this->view->table( $this->atts( (array) $atts ) );
	}

	/**
	 * Put items in the cart.
	 *
	 * @param array $items Each: id, qty, variation, attributes.
	 * @return array added (count), failed (names).
	 */
	public function add_items( $items ) {
		$added  = 0;
		$failed = array();
		foreach ( array_slice( (array) $items, 0, 200 ) as $item ) {
			$id  = absint( $item['id'] ?? 0 );
			$p   = $id ? wc_get_product( $id ) : null;
			$qty = max( 1, (float) wc_stock_amount( $item['qty'] ?? 1 ) );
			if ( ! $p || ! $p->is_purchasable() || 'publish' !== get_post_status( $p->get_parent_id() ? $p->get_parent_id() : $id ) ) {
				continue;
			}
			$ok = false;
			if ( $p->is_type( 'variation' ) ) {
				$ok = WC()->cart->add_to_cart( $p->get_parent_id(), $qty, $id, $p->get_variation_attributes() );
			} elseif ( $p->is_type( 'variable' ) ) {
				$child = wc_get_product( absint( $item['variation'] ?? 0 ) );
				if ( $child && $child->get_parent_id() === $id ) {
					$ok = WC()->cart->add_to_cart( $id, $qty, $child->get_id(), (array) ( $item['attributes'] ?? array() ) );
				} else {
					/* translators: %s: product name. */
					wc_add_notice( sprintf( __( 'Choose the options of %s.', 'shopglut' ), $p->get_name() ), 'error' );
				}
			} else {
				$ok = WC()->cart->add_to_cart( $id, $qty );
			}
			if ( $ok ) {
				++$added;
			} else {
				$failed[] = $p->get_name();
			}
		}
		return array( 'added' => $added, 'failed' => $failed );
	}

	/**
	 * Add ticked rows with their quantities (the form posted without script).
	 *
	 * @return int Lines added.
	 */
	public function add_to_cart() {
		if ( empty( $_POST['sg_pt_pick'] ) || ! isset( $_POST['sg_ptable_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sg_ptable_nonce'] ) ), 'sg_ptable' ) || ! WC()->cart ) {
			return 0;
		}
		$qtys  = isset( $_POST['sg_pt_qty'] ) && is_array( $_POST['sg_pt_qty'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['sg_pt_qty'] ) ) : array();
		$vars  = isset( $_POST['sg_pt_var'] ) && is_array( $_POST['sg_pt_var'] ) ? array_map( 'absint', wp_unslash( $_POST['sg_pt_var'] ) ) : array();
		$attrs = isset( $_POST['sg_pt_attr'] ) && is_array( $_POST['sg_pt_attr'] ) ? (array) map_deep( wp_unslash( $_POST['sg_pt_attr'] ), 'sanitize_text_field' ) : array();
		$items = array();
		foreach ( array_map( 'absint', (array) wp_unslash( $_POST['sg_pt_pick'] ) ) as $id ) {
			$items[] = array( 'id' => $id, 'qty' => $qtys[ $id ] ?? 1, 'variation' => $vars[ $id ] ?? 0, 'attributes' => $attrs[ $id ] ?? array() );
		}
		$added = $this->add_items( $items )['added'];
		if ( $added ) {
			/* translators: %d: count */
			wc_add_notice( sprintf( _n( '%d product added to your cart.', '%d products added to your cart.', $added, 'shopglut' ), $added ) );
			if ( ! defined( 'SHOPGLUT_TESTING' ) ) {
				wp_safe_redirect( wc_get_cart_url() );
				exit;
			}
		}
		return $added;
	}

	public function ajax_add() {
		check_ajax_referer( 'sg_ptable', 'nonce' );
		$items = isset( $_POST['items'] ) ? json_decode( wp_unslash( $_POST['items'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is cast or cleaned below.
		$clean = array();
		foreach ( is_array( $items ) ? $items : array() as $item ) {
			$clean[] = array( 'id' => absint( $item['id'] ?? 0 ), 'qty' => (float) ( $item['qty'] ?? 1 ), 'variation' => absint( $item['variation'] ?? 0 ), 'attributes' => (array) wc_clean( $item['attributes'] ?? array() ) );
		}
		$result = $this->add_items( $clean );
		$errors = array();
		foreach ( wc_get_notices( 'error' ) as $notice ) {
			$errors[] = wp_strip_all_tags( is_array( $notice ) ? $notice['notice'] : $notice );
		}
		wc_clear_notices();
		ob_start();
		woocommerce_mini_cart();
		$mini = ob_get_clean();
		wp_send_json_success(
			array(
				'added'     => $result['added'],
				'errors'    => $errors,
				'message'   => $result['added'] ? sprintf( /* translators: %d: count */ _n( '%d product added to your cart.', '%d products added to your cart.', $result['added'], 'shopglut' ), $result['added'] ) : '',
				'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' ) ),
				'hash'      => WC()->cart->get_cart_hash(),
			)
		);
	}

	/** Another page, search or filter of a table that loads from the server. */
	public function ajax_rows() {
		// Read only. The table's attributes are signed, so a visitor cannot ask for other columns or products.
		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$json = isset( $_POST['atts'] ) ? (string) wp_unslash( $_POST['atts'] ) : '';
		$sig  = isset( $_POST['sig'] ) ? sanitize_text_field( wp_unslash( $_POST['sig'] ) ) : '';
		$atts = json_decode( $json, true );
		if ( ! is_array( $atts ) || ! hash_equals( wp_hash( 'sgpt' . $json ), $sig ) || ! $this->view->allowed( $atts ) ) {
			wp_send_json_error();
		}
		$state = array(
			'page'    => isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1,
			'search'  => isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '',
			'filters' => isset( $_POST['filters'] ) ? (array) wc_clean( wp_unslash( $_POST['filters'] ) ) : array(),
			'orderby' => isset( $_POST['orderby'] ) ? sanitize_key( $_POST['orderby'] ) : '',
			'order'   => isset( $_POST['order'] ) ? sanitize_key( $_POST['order'] ) : '',
		);
		// phpcs:enable
		$result = ShopGlut_Product_Table_Query::run( $atts, $state );
		wp_send_json_success( array( 'html' => $this->view->body( $result['rows'], self::columns( $atts ), $atts ), 'page' => $state['page'], 'pages' => $result['pages'] ) );
	}
}

return 'ShopGlut_Module_Product_Table';
