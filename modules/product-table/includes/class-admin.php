<?php
/**
 * Product Table admin: the Settings tab, the script of the Customize screen, and the screen of a table saved before
 * there were templates.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Table_Admin class.
 */
class ShopGlut_Product_Table_Admin {

	public function __construct() {
		$type = ShopGlut_Module_Product_Table::POST_TYPE;
		add_action( 'add_meta_boxes_' . $type, array( $this, 'meta_boxes' ) );
		add_action( 'save_post_' . $type, array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ) );
		add_filter( 'manage_' . $type . '_posts_columns', array( $this, 'list_columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( $this, 'list_column' ), 10, 2 );
		add_action( 'admin_menu', array( $this, 'menu' ), 98 );
		add_action( 'shopglut_admin_enqueue_scripts', array( $this, 'editor' ) );
		ShopGlut_Product_Rules::duplicable( $type, ShopGlut_Module_Product_Table::META );
	}

	/** The saved tables have no tab: the Settings open them where there are some. */
	public function menu() {
		$type = get_post_type_object( ShopGlut_Module_Product_Table::POST_TYPE );
		if ( $type ) {
			ShopGlut_Admin::add_list( 'product-table', __( 'Saved tables', 'shopglut' ), $type->cap->edit_posts, 'edit.php?post_type=' . $type->name );
			ShopGlut_Admin::hide_tab( 'product-table', $type->name );
		}
	}

	/** Column names in the Customize screen. */
	public function editor( $page ) {
		$layout = 'shopglut-layout' === $page && isset( $_GET['layout_id'] ) ? ShopGlut_Layouts::get( absint( $_GET['layout_id'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- picks the script; read only.
		if ( $layout && 'product-table' === $layout['module'] ) {
			$file = 'assets/editor.js';
			wp_enqueue_script( 'sg-ptable-editor', plugins_url( $file, __DIR__ ), array( 'jquery' ), SHOPGLUT_VERSION . '.' . filemtime( dirname( __DIR__ ) . '/' . $file ), true );
		}
	}

	/** The Settings tab: how to put a table on a page, and the saved tables. */
	public static function panel() {
		$codes = array(
			'[shopglut_product_table]'                     => __( 'A table with the template in use.', 'shopglut' ),
			'[shopglut_product_table template="5"]'        => __( 'Another template, with the options you saved in its Customize screen. So every page can have a table of its own.', 'shopglut' ),
			'[shopglut_product_table category="hoodies"]'  => __( 'Attributes change single options: category, tag, ids, columns, page_size, search and others.', 'shopglut' ),
		);
		/**
		 * Shortcodes explained in the Product Table settings: code => text.
		 *
		 * @param array $codes Codes.
		 */
		echo '<style>.agf-save,.agf-reset-section,.agf-reset-all,.agf-footer{display:none!important}</style>'; // Nothing to save on this screen.
		echo '<h3>' . esc_html__( 'Put a table on a page', 'shopglut' ) . '</h3>';
		foreach ( (array) apply_filters( 'shopglut_pt_codes', $codes ) as $code => $text ) {
			echo '<p><code>' . esc_html( $code ) . '</code><br>' . esc_html( $text ) . '</p>';
		}
		echo '<h3>' . esc_html__( 'Numbers of the templates', 'shopglut' ) . '</h3><p>';
		$names = array();
		foreach ( ShopGlut_Product_Table_Templates::defs() as $n => $def ) {
			if ( ShopGlut_Product_Table_Templates::available( $n ) ) {
				$names[] = '<strong>' . (int) $n . '</strong> ' . esc_html( $def[0] );
			}
		}
		echo implode( ' &middot; ', $names ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		$count = (int) ( wp_count_posts( ShopGlut_Module_Product_Table::POST_TYPE )->publish ?? 0 );
		if ( $count ) {
			echo '<h3>' . esc_html__( 'Saved tables', 'shopglut' ) . '</h3><p>' . esc_html__( 'Tables you saved in an earlier version still work with their shortcode, in the look of the template in use.', 'shopglut' ) . '</p><p><a class="agf-btn agf-btn-primary" href="' . esc_url( admin_url( 'edit.php?post_type=' . ShopGlut_Module_Product_Table::POST_TYPE ) ) . '">' . esc_html( sprintf( /* translators: %d: number of tables. */ _n( 'Edit %d saved table', 'Edit %d saved tables', $count, 'shopglut' ), $count ) ) . '</a></p>';
		}
	}

	public function scripts() {
		$screen = get_current_screen();
		if ( $screen && ShopGlut_Module_Product_Table::POST_TYPE === $screen->post_type && 'post' === $screen->base ) {
			wp_enqueue_script( 'wc-enhanced-select' );
			wp_enqueue_script( 'jquery-ui-sortable' );
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	}

	public function list_columns( $columns ) {
		return $columns + array( 'sg_code' => __( 'Shortcode', 'shopglut' ) );
	}

	public function list_column( $column, $id ) {
		if ( 'sg_code' === $column ) {
			echo '<code>[shopglut_product_table id="' . (int) $id . '"]</code>';
		}
	}

	public function meta_boxes( $post ) {
		add_meta_box( 'sgpt_code', __( 'Shortcode', 'shopglut' ), array( $this, 'code_box' ), $post->post_type, 'side' );
		add_meta_box( 'sgpt_cols', __( 'Columns (tick and drag into order)', 'shopglut' ), array( $this, 'columns_box' ), $post->post_type, 'normal', 'high' );
		add_meta_box( 'sgpt', __( 'Table', 'shopglut' ), array( $this, 'box' ), $post->post_type, 'normal' );
	}

	public function code_box( $post ) {
		echo '<p><input type="text" readonly class="widefat" onfocus="this.select()" value="' . esc_attr( '[shopglut_product_table id="' . $post->ID . '"]' ) . '"></p>';
	}

	private static function saved( $id ) {
		$saved = get_post_meta( $id, ShopGlut_Module_Product_Table::META, true );
		return array_merge( ShopGlut_Module_Product_Table::defaults(), is_array( $saved ) ? $saved : array() );
	}

	public function columns_box( $post ) {
		$d       = self::saved( $post->ID );
		$chosen  = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', $d['columns'] ) ) ) as $column ) {
			list( $key, $label ) = ShopGlut_Module_Product_Table::column_parts( $column );
			$chosen[ $key ]      = (string) $label;
		}
		$all = array( 'image', 'name', 'sku', 'price', 'stock', 'qty', 'cart', 'total', 'category', 'tags', 'brand', 'weight', 'dimensions', 'description', 'rating', 'reviews', 'id', 'date', 'sale', 'view', 'quickview' );
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$all[] = 'attr:' . wc_attribute_taxonomy_name( $attribute->attribute_name );
		}
		$names = array( 'image' => __( 'Picture', 'shopglut' ), 'cart' => __( 'Add button', 'shopglut' ), 'view' => __( 'View button', 'shopglut' ), 'quickview' => __( 'Quick view button', 'shopglut' ) );
		echo '<ul class="sgpt-cols">';
		foreach ( array_unique( array_merge( array_keys( $chosen ), $all ) ) as $key ) {
			$name = $names[ $key ] ?? ShopGlut_Module_Product_Table::column_label( $key );
			echo '<li style="cursor:move;display:flex;gap:10px;align-items:center;margin:0 0 4px;background:#fff"><span class="dashicons dashicons-menu"></span><label style="width:200px"><input type="checkbox" name="sgpt_col[]" value="' . esc_attr( $key ) . '"' . checked( isset( $chosen[ $key ] ), true, false ) . '> ' . esc_html( $name ? $name : $key ) . '</label><input type="text" name="sgpt_head[' . esc_attr( $key ) . ']" value="' . esc_attr( $chosen[ $key ] ?? '' ) . '" placeholder="' . esc_attr__( 'Own heading', 'shopglut' ) . '"></li>';
		}
		echo '</ul><p><label>' . esc_html__( 'More columns: tax:taxonomy or field:key, separated by commas', 'shopglut' ) . '<br><input type="text" name="sgpt_more" class="large-text"></label></p><script>jQuery(function($){$(".sgpt-cols").sortable();});</script>';
	}

	private static function row( $label, $control, $hint = '' ) {
		echo '<tr><th scope="row" style="width:200px">' . esc_html( $label ) . '</th><td>' . $control . ( $hint ? '<p class="description">' . esc_html( $hint ) . '</p>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}

	private static function input( $key, $value, $type = 'text' ) {
		return '<input type="' . esc_attr( $type ) . '" step="any" name="sgpt[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" class="' . ( 'number' === $type ? 'small-text' : 'regular-text' ) . '">';
	}

	private static function select( $key, $options, $value ) {
		$html = '<select name="sgpt[' . esc_attr( $key ) . ']">';
		foreach ( $options as $option => $label ) {
			$html .= '<option value="' . esc_attr( $option ) . '" ' . selected( (string) $value, (string) $option, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select>';
	}

	private static function yes( $key, $value ) {
		return self::select( $key, array( 'yes' => __( 'Yes', 'shopglut' ), 'no' => __( 'No', 'shopglut' ) ), $value );
	}

	private static function terms( $key, $taxonomy, $value ) {
		$chosen = array_filter( array_map( 'trim', explode( ',', $value ) ) );
		$html   = '<select class="wc-enhanced-select" multiple="multiple" style="width:400px" name="sgpt[' . esc_attr( $key ) . '][]">';
		$terms  = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$html .= '<option value="' . esc_attr( $term->slug ) . '"' . ( in_array( $term->slug, $chosen, true ) ? ' selected' : '' ) . '>' . esc_html( $term->name ) . '</option>';
		}
		return $html . '</select>';
	}

	private static function products( $key, $value ) {
		$html = '<select class="wc-product-search" multiple="multiple" style="width:400px" name="sgpt[' . esc_attr( $key ) . '][]" data-action="woocommerce_json_search_products" data-sortable="true" data-placeholder="' . esc_attr__( 'Search for a product…', 'shopglut' ) . '">';
		foreach ( array_filter( array_map( 'absint', explode( ',', $value ) ) ) as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$html .= '<option value="' . (int) $id . '" selected>' . esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) . '</option>';
			}
		}
		return $html . '</select>';
	}

	public function box( $post ) {
		$d = self::saved( $post->ID );
		wp_nonce_field( 'sgpt_save', 'sgpt_nonce' );
		echo '<h3>' . esc_html__( 'Which products', 'shopglut' ) . '</h3><table class="form-table">';
		self::row( __( 'Source', 'shopglut' ), self::select( 'source', (array) apply_filters( 'shopglut_pt_sources', array( '' => __( 'All that match below', 'shopglut' ), 'on_sale' => __( 'On sale', 'shopglut' ), 'featured' => __( 'Featured', 'shopglut' ), 'best_selling' => __( 'Best selling first', 'shopglut' ), 'related' => __( 'Related to the product of the page', 'shopglut' ), 'upsells' => __( 'Upsells of the product of the page', 'shopglut' ), 'crosssells' => __( 'Cross-sells of the product of the page', 'shopglut' ) ) ), $d['source'] ) );
		self::row( __( 'Categories', 'shopglut' ), self::terms( 'category', 'product_cat', $d['category'] ) );
		self::row( __( 'Tags', 'shopglut' ), self::terms( 'tag', 'product_tag', $d['tag'] ) );
		self::row( __( 'Not these categories', 'shopglut' ), self::terms( 'exclude_category', 'product_cat', $d['exclude_category'] ) );
		self::row( __( 'Only these products', 'shopglut' ), self::products( 'ids', $d['ids'] ) );
		self::row( __( 'Not these products', 'shopglut' ), self::products( 'exclude', $d['exclude'] ) );
		self::row( __( 'Price', 'shopglut' ), self::input( 'min_price', $d['min_price'], 'number' ) . ' – ' . self::input( 'max_price', $d['max_price'], 'number' ) );
		self::row( __( 'In stock only', 'shopglut' ), self::yes( 'in_stock', $d['in_stock'] ) );
		self::row( __( 'Variable products', 'shopglut' ), self::select( 'variations', array( 'yes' => __( 'A row for each variation', 'shopglut' ), 'dropdown' => __( 'One row with option boxes', 'shopglut' ), 'no' => __( 'One row linking to the product', 'shopglut' ) ), $d['variations'] ) );
		self::row( __( 'Order by', 'shopglut' ), self::select( 'orderby', array( 'title' => __( 'Name', 'shopglut' ), 'price' => __( 'Price', 'shopglut' ), 'date' => __( 'Date', 'shopglut' ), 'popularity' => __( 'Sales', 'shopglut' ), 'rating' => __( 'Rating', 'shopglut' ), 'sku' => __( 'SKU', 'shopglut' ), 'menu_order' => __( 'Menu order', 'shopglut' ), 'rand' => __( 'Random', 'shopglut' ) ), $d['orderby'] ) . ' ' . self::select( 'order', array( 'asc' => __( 'Up', 'shopglut' ), 'desc' => __( 'Down', 'shopglut' ) ), $d['order'] ) );
		echo '</table><h3>' . esc_html__( 'How it works', 'shopglut' ) . '</h3><table class="form-table">';
		self::row( __( 'Load from the server', 'shopglut' ), self::yes( 'ajax', $d['ajax'] ), __( 'For large catalogs: pages, search and filters are fetched as needed.', 'shopglut' ) );
		self::row( __( 'Most products at once', 'shopglut' ), self::input( 'per_page', $d['per_page'], 'number' ), __( 'Without server loading; up to 500.', 'shopglut' ) );
		self::row( __( 'Rows per page', 'shopglut' ), self::input( 'page_size', $d['page_size'], 'number' ) . ' ' . self::select( 'pagination', array( 'pages' => __( 'Pages', 'shopglut' ), 'more' => __( '"Load more" button', 'shopglut' ), 'none' => __( 'All at once', 'shopglut' ) ), $d['pagination'] ) );
		self::row( __( 'Search box', 'shopglut' ), self::yes( 'search', $d['search'] ) );
		self::row( __( 'Filters', 'shopglut' ), self::yes( 'filter', $d['filter'] ) . ' ' . self::input( 'filters', $d['filters'] ), __( 'category, tag, brand, attr:pa_color, price, stock, sale', 'shopglut' ) );
		self::row( __( 'Sort by headings', 'shopglut' ), self::yes( 'sort', $d['sort'] ) );
		self::row( __( 'Sort menu', 'shopglut' ), self::yes( 'sort_menu', $d['sort_menu'] ) );
		self::row( __( 'Tick boxes and "add selected"', 'shopglut' ), self::yes( 'select', $d['select'] ) );
		self::row( __( 'Selected total', 'shopglut' ), self::yes( 'total', $d['total'] ) );
		self::row( __( 'Quantity starts at', 'shopglut' ), self::select( 'qty_default', array( 1 => '1', 0 => '0' ), $d['qty_default'] ) );
		self::row( __( 'After adding', 'shopglut' ), self::select( 'after_add', array( 'stay' => __( 'Stay and say so', 'shopglut' ), 'cart' => __( 'Go to the cart', 'shopglut' ), 'checkout' => __( 'Go to the checkout', 'shopglut' ) ), $d['after_add'] ) );
		self::row( __( 'Look', 'shopglut' ), self::select( 'style', array( 'default' => __( 'Theme', 'shopglut' ), 'striped' => __( 'Striped', 'shopglut' ), 'bordered' => __( 'Bordered', 'shopglut' ), 'dark' => __( 'Dark heading', 'shopglut' ) ), $d['style'] ) );
		self::row( __( 'Columns hidden on phones', 'shopglut' ), self::input( 'mobile_hide', $d['mobile_hide'] ), __( 'For example: sku,weight', 'shopglut' ) );
		self::row( __( 'Enlarge pictures on click', 'shopglut' ), self::yes( 'zoom', $d['zoom'] ) );
		do_action( 'shopglut_pt_admin_rows', $d );
		echo '</table>';
	}

	/** Attributes as saved, from the posted form. */
	public static function clean( $raw, $columns ) {
		$out = array();
		foreach ( ShopGlut_Module_Product_Table::defaults() as $key => $default ) {
			if ( in_array( $key, array( 'columns', 'id', 'template' ), true ) || 'product' === $key || ! isset( $raw[ $key ] ) ) {
				continue;
			}
			$value       = is_array( $raw[ $key ] ) ? implode( ',', $raw[ $key ] ) : $raw[ $key ];
			$out[ $key ] = sanitize_text_field( $value );
		}
		// An emptied multiple choice is not posted at all.
		foreach ( array( 'category', 'tag', 'exclude_category', 'ids', 'exclude' ) as $empty ) {
			$out += array( $empty => '' );
		}
		if ( $columns ) {
			$out['columns'] = implode( ',', $columns );
		}
		return $out;
	}

	public function save( $post_id ) {
		if ( ! isset( $_POST['sgpt_nonce'], $_POST['sgpt'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sgpt_nonce'] ), 'sgpt_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$heads   = isset( $_POST['sgpt_head'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['sgpt_head'] ) ) : array();
		$columns = array();
		foreach ( isset( $_POST['sgpt_col'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['sgpt_col'] ) ) : array() as $key ) {
			// A comma or colon would split the heading.
			$head      = trim( str_replace( array( ',', ':' ), ' ', $heads[ $key ] ?? '' ) );
			$columns[] = '' === $head ? $key : $key . ':' . $head;
		}
		if ( ! empty( $_POST['sgpt_more'] ) ) {
			$columns = array_merge( $columns, array_filter( array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['sgpt_more'] ) ) ) ) ) );
		}
		update_post_meta( $post_id, ShopGlut_Module_Product_Table::META, wp_slash( self::clean( (array) wp_unslash( $_POST['sgpt'] ), $columns ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() sanitizes.
	}
}
