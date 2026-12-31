<?php
/**
 * The Customize screen of a Product Table template. Every field starts with the template's own value.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Table_Fields class.
 */
class ShopGlut_Product_Table_Fields {

	/** @var int Number of the template. */
	private static $n = 1;

	/** @var array Values of the layout, as text. */
	private static $now = array();

	/**
	 * Sections of the editor. The options of each are saved together, under the section's ID.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function sections( $layout ) {
		self::$n   = ShopGlut_Product_Table_Templates::number( $layout );
		self::$now = ShopGlut_Product_Table_Templates::values( $layout ) + ShopGlut_Module_Product_Table::defaults();
		$out       = array(
			self::group( 'table_columns', __( 'Columns', 'shopglut' ), 'dashicons-editor-table', self::column_list() ),
			self::group( 'table_products', __( 'Products', 'shopglut' ), 'dashicons-products', self::products() ),
			self::group( 'table_tools', __( 'Search, filters and pages', 'shopglut' ), 'dashicons-filter', self::tools() ),
			self::group( 'table_cart', __( 'Adding to the cart', 'shopglut' ), 'dashicons-cart', self::cart() ),
			self::group( 'table_look', __( 'Colors, sizes and pictures', 'shopglut' ), 'dashicons-admin-appearance', self::look() ),
			self::group( ShopGlut_Product_Table_Templates::PLACES, __( 'Store pages', 'shopglut' ), 'dashicons-location', self::places() ),
		);
		/**
		 * Sections of the Customize screen of a Product Table template. ShopGlut Pro adds its options.
		 *
		 * @param array $sections Sections. The options of one are in fields[0]['fields'].
		 * @param int   $n        Template number.
		 */
		return (array) apply_filters( 'shopglut_product_table_design_sections', $out, self::$n );
	}

	private static function group( $id, $title, $icon, $fields ) {
		return array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'fields' => array( array( 'id' => $id, 'type' => 'fieldset', 'fields' => $fields ) ) );
	}

	/** One field, starting with the template's value. */
	private static function field( $type, $id, $title, $extra = array() ) {
		return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => ShopGlut_Product_Table_Templates::start( self::$n, $id ) ) + $extra;
	}

	private static function select( $id, $title, $options, $extra = array() ) {
		return self::field( 'select', $id, $title, array( 'options' => $options ) + $extra );
	}

	/** Several values, kept as text in a table's attributes. */
	private static function many( $id, $title, $options, $extra = array() ) {
		$field = self::field( 'select', $id, $title, array( 'multiple' => true, 'options' => $options ) + $extra );
		if ( is_array( $options ) ) {
			// Values that are not among the choices (a removed category, tax:something) stay until they are taken out.
			foreach ( ShopGlut_Product_Table_Templates::split( self::$now[ $id ] ?? '' ) as $value ) {
				$field['options'] += array( $value => $value );
			}
		}
		$field['default'] = ShopGlut_Product_Table_Templates::split( $field['default'] );
		return $field;
	}

	private static function size( $id, $title, $max = 200 ) {
		return self::field( 'number', $id, $title, array( 'unit' => 'px', 'min' => 0, 'max' => $max ) );
	}

	private static function when( $id, $is, $value ) {
		return array( 'dependency' => array( $id, $is, $value ) );
	}

	/** Columns a table can have: key => name. */
	public static function columns() {
		static $out = null;
		if ( null === $out ) {
			$names = array( 'image' => __( 'Picture', 'shopglut' ), 'cart' => __( 'Add button', 'shopglut' ), 'total' => __( 'Line total', 'shopglut' ), 'qty' => __( 'Quantity', 'shopglut' ), 'sale' => __( 'Sale mark', 'shopglut' ), 'view' => __( 'View button', 'shopglut' ), 'quickview' => __( 'Quick view button', 'shopglut' ) );
			$out   = array();
			foreach ( array( 'image', 'name', 'sku', 'price', 'stock', 'qty', 'cart', 'total', 'category', 'tags', 'brand', 'weight', 'dimensions', 'description', 'rating', 'reviews', 'id', 'date', 'sale', 'view', 'quickview' ) as $key ) {
				$out[ $key ] = $names[ $key ] ?? (string) ShopGlut_Module_Product_Table::column_label( $key );
			}
			foreach ( wc_get_attribute_taxonomies() as $attribute ) {
				$out[ 'attr:' . wc_attribute_taxonomy_name( $attribute->attribute_name ) ] = $attribute->attribute_label;
			}
		}
		return $out;
	}

	private static function column_list() {
		$fields = array(
			array( 'id' => 'key', 'type' => 'select', 'title' => __( 'Shows', 'shopglut' ), 'default' => 'name', 'options' => self::columns() + array( 'custom' => __( 'A custom field or taxonomy', 'shopglut' ) ) ),
			array( 'id' => 'custom', 'type' => 'text', 'title' => __( 'Which one', 'shopglut' ), 'default' => '', 'placeholder' => 'field:my_key', 'desc' => __( 'field:key for a custom field, tax:name for a taxonomy.', 'shopglut' ) ) + self::when( 'key', '==', 'custom' ),
			array( 'id' => 'label', 'type' => 'text', 'title' => __( 'Own heading', 'shopglut' ), 'default' => '' ),
			array( 'id' => 'phone', 'type' => 'switcher', 'title' => __( 'Hide on phones', 'shopglut' ), 'default' => 0 ),
		);
		return array(
			array(
				'id'           => 'cols',
				'type'         => 'group',
				'title_field'  => 'key',
				'item_title'   => __( 'Column', 'shopglut' ),
				'button_title' => __( 'Add a column', 'shopglut' ),
				'class'        => 'sgpt-columns',
				'desc'         => __( 'Drag to change the order; click a column to edit it.', 'shopglut' ),
				'default'      => ShopGlut_Product_Table_Templates::start_rows( self::$n ),
				/**
				 * Options of one column in the Customize screen of a Product Table template.
				 *
				 * @param array $fields Fields.
				 */
				'fields'       => (array) apply_filters( 'shopglut_pt_column_fields', $fields ),
			),
		);
	}

	private static function terms( $taxonomy ) {
		$out   = array();
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$out[ $term->slug ] = $term->name;
		}
		return $out;
	}

	private static function products() {
		$pick = array( 'ajax' => true, 'query_args' => array( 'post_type' => 'product' ), 'placeholder' => __( 'Search for a product…', 'shopglut' ) );
		return array(
			/** Sources of a table's products: key => name. */
			self::select( 'source', __( 'Which products', 'shopglut' ), (array) apply_filters( 'shopglut_pt_sources', array( '' => __( 'All that match below', 'shopglut' ), 'on_sale' => __( 'On sale', 'shopglut' ), 'featured' => __( 'Featured', 'shopglut' ), 'best_selling' => __( 'Best selling first', 'shopglut' ), 'related' => __( 'Related to the product of the page', 'shopglut' ), 'upsells' => __( 'Upsells of the product of the page', 'shopglut' ), 'crosssells' => __( 'Cross-sells of the product of the page', 'shopglut' ) ) ) ),
			self::many( 'category', __( 'Categories', 'shopglut' ), self::terms( 'product_cat' ) ),
			self::many( 'tag', __( 'Tags', 'shopglut' ), self::terms( 'product_tag' ) ),
			self::many( 'exclude_category', __( 'Not these categories', 'shopglut' ), self::terms( 'product_cat' ) ),
			self::many( 'ids', __( 'Only these products', 'shopglut' ), 'posts', $pick ),
			self::many( 'exclude', __( 'Not these products', 'shopglut' ), 'posts', $pick ),
			self::field( 'number', 'min_price', __( 'Lowest price', 'shopglut' ), array( 'min' => 0, 'step' => 'any' ) ),
			self::field( 'number', 'max_price', __( 'Highest price', 'shopglut' ), array( 'min' => 0, 'step' => 'any' ) ),
			self::field( 'switcher', 'in_stock', __( 'In stock only', 'shopglut' ) ),
			self::select( 'variations', __( 'Variable products', 'shopglut' ), array( 'yes' => __( 'A row for each variation', 'shopglut' ), 'dropdown' => __( 'One row with option boxes', 'shopglut' ), 'no' => __( 'One row linking to the product', 'shopglut' ) ) ),
			self::select( 'orderby', __( 'Order by', 'shopglut' ), array( 'title' => __( 'Name', 'shopglut' ), 'price' => __( 'Price', 'shopglut' ), 'date' => __( 'Date', 'shopglut' ), 'popularity' => __( 'Sales', 'shopglut' ), 'rating' => __( 'Rating', 'shopglut' ), 'sku' => __( 'SKU', 'shopglut' ), 'menu_order' => __( 'Menu order', 'shopglut' ), 'rand' => __( 'Random', 'shopglut' ) ) ),
			self::select( 'order', __( 'Direction', 'shopglut' ), array( 'asc' => __( 'Up', 'shopglut' ), 'desc' => __( 'Down', 'shopglut' ) ) ),
		);
	}

	private static function tools() {
		$filters = array( 'category' => __( 'Category', 'shopglut' ), 'tag' => __( 'Tag', 'shopglut' ), 'brand' => __( 'Brand', 'shopglut' ), 'price' => __( 'Price', 'shopglut' ), 'stock' => __( 'In stock only', 'shopglut' ), 'sale' => __( 'On sale only', 'shopglut' ) );
		foreach ( self::columns() as $key => $name ) {
			if ( 0 === strpos( $key, 'attr:' ) ) {
				$filters[ $key ] = $name;
			}
		}
		return array(
			self::field( 'switcher', 'search', __( 'Search box', 'shopglut' ) ),
			self::many( 'filters', __( 'Filters', 'shopglut' ), $filters, array( 'desc' => __( 'A list with only one choice is left out.', 'shopglut' ) ) ),
			self::field( 'switcher', 'sort', __( 'Sort by clicking headings', 'shopglut' ) ),
			self::field( 'switcher', 'sort_menu', __( 'Sort menu', 'shopglut' ) ),
			self::field( 'number', 'page_size', __( 'Rows per page', 'shopglut' ), array( 'min' => 1, 'max' => 500 ) ),
			self::select( 'pagination', __( 'More rows', 'shopglut' ), array( 'pages' => __( 'Pages', 'shopglut' ), 'more' => __( '"Load more" button', 'shopglut' ), 'none' => __( 'All at once', 'shopglut' ) ) ),
			self::field( 'switcher', 'ajax', __( 'Load from the server', 'shopglut' ), array( 'desc' => __( 'For large catalogs: pages, search and filters are fetched as needed. Tables on store pages always do.', 'shopglut' ) ) ),
			self::field( 'number', 'per_page', __( 'Most products at once', 'shopglut' ), array( 'min' => 1, 'max' => 500 ) + self::when( 'ajax', '!=', '1' ) ),
		);
	}

	private static function cart() {
		return array(
			self::field( 'switcher', 'select', __( 'Tick boxes and "Add selected to cart"', 'shopglut' ) ),
			self::field( 'switcher', 'total', __( 'Selected total', 'shopglut' ), self::when( 'select', '==', '1' ) ),
			self::select( 'qty_default', __( 'Quantity starts at', 'shopglut' ), array( '1' => '1', '0' => '0' ) ),
			self::select( 'after_add', __( 'After adding', 'shopglut' ), array( 'stay' => __( 'Stay and say so', 'shopglut' ), 'cart' => __( 'Go to the cart', 'shopglut' ), 'checkout' => __( 'Go to the checkout', 'shopglut' ) ) ),
		);
	}

	private static function look() {
		$out = array(
			self::field( 'color', 'accent', __( 'Buttons and accent', 'shopglut' ) ),
			self::field( 'color', 'btn_text', __( 'Button text (empty: black or white by itself)', 'shopglut' ) ),
			self::field( 'color', 'head_bg', __( 'Heading background', 'shopglut' ) ),
			self::field( 'color', 'head_color', __( 'Heading text', 'shopglut' ) ),
			self::field( 'color', 'bg', __( 'Row background', 'shopglut' ) ),
			self::field( 'color', 'text', __( 'Row text', 'shopglut' ) ),
			self::field( 'color', 'stripe', __( 'Background of every second row', 'shopglut' ) ),
			self::field( 'color', 'line', __( 'Lines', 'shopglut' ) ),
			self::size( 'radius', __( 'Corner radius', 'shopglut' ), 99 ),
			self::size( 'size', __( 'Text size', 'shopglut' ), 40 ),
			self::size( 'pad', __( 'Row spacing', 'shopglut' ), 60 ),
			self::size( 'img', __( 'Picture size', 'shopglut' ), 400 ),
			self::select( 'img_shape', __( 'Picture corners', 'shopglut' ), array( '' => __( 'Theme', 'shopglut' ), 'square' => __( 'Square', 'shopglut' ), 'rounded' => __( 'Rounded', 'shopglut' ), 'round' => __( 'Round', 'shopglut' ) ) ),
			self::field( 'switcher', 'zoom', __( 'Enlarge pictures on click', 'shopglut' ) ),
		);
		if ( 1 === self::$n ) {
			array_unshift( $out, self::select( 'style', __( 'Style', 'shopglut' ), array( 'default' => __( 'Theme', 'shopglut' ), 'striped' => __( 'Striped', 'shopglut' ), 'bordered' => __( 'Bordered', 'shopglut' ), 'dark' => __( 'Dark heading', 'shopglut' ) ) ) );
		}
		return $out;
	}

	/** Shared by all templates. */
	private static function places() {
		$tables = array( '' => __( 'Off', 'shopglut' ), 'default' => __( 'A table with the template in use', 'shopglut' ) );
		foreach ( get_posts( array( 'post_type' => ShopGlut_Module_Product_Table::POST_TYPE, 'numberposts' => 100, 'post_status' => 'publish' ) ) as $post ) {
			/* translators: %s: name of a saved table. */
			$tables[ $post->ID ] = sprintf( __( 'Saved table: %s', 'shopglut' ), $post->post_title ? $post->post_title : '#' . $post->ID );
		}
		$on  = self::when( 'archive_table', '!=', '' );
		$row = static function ( $type, $id, $title, $default, $extra = array() ) {
			return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
		};
		return array(
			array( 'type' => 'notice', 'style' => 'info', 'content' => esc_html__( 'These options belong to the store: they stay the same when you change the template.', 'shopglut' ) ),
			$row( 'select', 'archive_table', __( 'Table instead of the product grid', 'shopglut' ), '', array( 'options' => $tables ) ),
			$row( 'switcher', 'archive_shop', __( 'On the shop page', 'shopglut' ), 0, $on ),
			$row( 'switcher', 'archive_category', __( 'On category pages', 'shopglut' ), 0, $on ),
			$row( 'switcher', 'archive_tag', __( 'On tag pages', 'shopglut' ), 0, $on ),
			$row( 'switcher', 'archive_search', __( 'On product search results', 'shopglut' ), 0, $on ),
			$row( 'select', 'variation_table', __( 'Variation table on variable products', 'shopglut' ), '', array( 'options' => array( '' => __( 'Off', 'shopglut' ), 'replace' => __( 'Instead of the option boxes', 'shopglut' ), 'below' => __( 'Under the summary', 'shopglut' ) ) ) ),
			$row( 'text', 'variation_columns', __( 'Columns of the variation table', 'shopglut' ), 'image,name,sku,price,stock,qty,cart', array( 'desc' => __( 'In order, separated by commas: image, name, sku, price, stock, qty, cart, total, weight, dimensions, sale. "name:Item" gives a heading.', 'shopglut' ) ) + self::when( 'variation_table', '!=', '' ) ),
		);
	}
}
