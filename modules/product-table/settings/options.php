<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_PRODUCT_TABLE_OPTIONS = 'shopglut_product_table_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_PRODUCT_TABLE_OPTIONS, array( 'menu_slug' => 'shopglut_product_table_options', 'show_bar_menu' => false ) );
$sg_pt_s = static function ( $id, $type, $title, $default = '', $extra = array() ) {
	return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
};
$sg_pt_tables = array( '' => __( 'Off', 'shopglut' ), 'default' => __( 'The settings of this screen', 'shopglut' ) );
foreach ( get_posts( array( 'post_type' => 'sg_product_table', 'numberposts' => 100, 'post_status' => 'publish' ) ) as $sg_pt_post ) {
	$sg_pt_tables[ $sg_pt_post->ID ] = $sg_pt_post->post_title ? $sg_pt_post->post_title : '#' . $sg_pt_post->ID;
}
ShopGlut_Schema::createSection( $SHOPGLUT_PRODUCT_TABLE_OPTIONS, array(
	'title'  => __( 'Table defaults', 'shopglut' ),
	'fields' => array(
		$sg_pt_s( 'columns', 'text', __( 'Columns, in order', 'shopglut' ), 'image,name,sku,price,stock,qty', array( 'desc' => __( 'image, name, sku, price, stock, qty, cart, total, category, tags, brand, weight, dimensions, description, rating, reviews, id, date, sale, view, quickview, attr:pa_color, tax:name, field:key. "name:Item" gives a heading. Saved tables are in the Tables tab above.', 'shopglut' ) ) ),
		$sg_pt_s( 'variations', 'select', __( 'Variable products', 'shopglut' ), 'yes', array( 'options' => array( 'yes' => __( 'A row for each variation', 'shopglut' ), 'dropdown' => __( 'One row with option boxes', 'shopglut' ), 'no' => __( 'One row linking to the product', 'shopglut' ) ) ) ),
		$sg_pt_s( 'page_size', 'number', __( 'Rows per page', 'shopglut' ), 25 ),
		$sg_pt_s( 'pagination', 'select', __( 'More rows', 'shopglut' ), 'pages', array( 'options' => array( 'pages' => __( 'Pages', 'shopglut' ), 'more' => __( '"Load more" button', 'shopglut' ), 'none' => __( 'All at once', 'shopglut' ) ) ) ),
		$sg_pt_s( 'filters', 'text', __( 'Filters', 'shopglut' ), 'category', array( 'desc' => __( 'category, tag, brand, attr:pa_color, price, stock, sale', 'shopglut' ) ) ),
		$sg_pt_s( 'orderby', 'select', __( 'Order by', 'shopglut' ), 'title', array( 'options' => array( 'title' => __( 'Name', 'shopglut' ), 'price' => __( 'Price', 'shopglut' ), 'date' => __( 'Date', 'shopglut' ), 'popularity' => __( 'Sales', 'shopglut' ), 'sku' => __( 'SKU', 'shopglut' ), 'menu_order' => __( 'Menu order', 'shopglut' ) ) ) ),
		$sg_pt_s( 'order', 'select', __( 'Direction', 'shopglut' ), 'asc', array( 'options' => array( 'asc' => __( 'Up', 'shopglut' ), 'desc' => __( 'Down', 'shopglut' ) ) ) ),
		$sg_pt_s( 'search', 'switcher', __( 'Search box', 'shopglut' ), 1 ),
		$sg_pt_s( 'sort', 'switcher', __( 'Sort by clicking headings', 'shopglut' ), 1 ),
		$sg_pt_s( 'sort_menu', 'switcher', __( 'Sort menu', 'shopglut' ), 0 ),
		$sg_pt_s( 'total', 'switcher', __( 'Selected total', 'shopglut' ), 1 ),
		$sg_pt_s( 'zoom', 'switcher', __( 'Enlarge pictures on click', 'shopglut' ), 0 ),
		$sg_pt_s( 'qty_default', 'select', __( 'Quantity starts at', 'shopglut' ), '1', array( 'options' => array( '1' => '1', '0' => '0' ) ) ),
		$sg_pt_s( 'after_add', 'select', __( 'After adding', 'shopglut' ), 'stay', array( 'options' => array( 'stay' => __( 'Stay and say so', 'shopglut' ), 'cart' => __( 'Go to the cart', 'shopglut' ), 'checkout' => __( 'Go to the checkout', 'shopglut' ) ) ) ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_PRODUCT_TABLE_OPTIONS, array(
	'title'  => __( 'Look', 'shopglut' ),
	'fields' => array(
		$sg_pt_s( 'style', 'select', __( 'Style', 'shopglut' ), 'default', array( 'options' => array( 'default' => __( 'Theme', 'shopglut' ), 'striped' => __( 'Striped', 'shopglut' ), 'bordered' => __( 'Bordered', 'shopglut' ), 'dark' => __( 'Dark heading', 'shopglut' ) ) ) ),
		$sg_pt_s( 'head_bg', 'color', __( 'Heading background', 'shopglut' ) ),
		$sg_pt_s( 'head_color', 'color', __( 'Heading text', 'shopglut' ) ),
		$sg_pt_s( 'button_color', 'color', __( 'Button color', 'shopglut' ) ),
		$sg_pt_s( 'mobile_hide', 'text', __( 'Columns hidden on phones', 'shopglut' ) ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_PRODUCT_TABLE_OPTIONS, array(
	'title'  => __( 'Store pages', 'shopglut' ),
	'fields' => array(
		$sg_pt_s( 'archive_table', 'select', __( 'Table instead of the product grid', 'shopglut' ), '', array( 'options' => $sg_pt_tables ) ),
		$sg_pt_s( 'archive_shop', 'switcher', __( 'On the shop page', 'shopglut' ), 0 ),
		$sg_pt_s( 'archive_category', 'switcher', __( 'On category pages', 'shopglut' ), 0 ),
		$sg_pt_s( 'archive_tag', 'switcher', __( 'On tag pages', 'shopglut' ), 0 ),
		$sg_pt_s( 'archive_search', 'switcher', __( 'On product search results', 'shopglut' ), 0 ),
		$sg_pt_s( 'variation_table', 'select', __( 'Variation table on variable products', 'shopglut' ), '', array( 'options' => array( '' => __( 'Off', 'shopglut' ), 'replace' => __( 'Instead of the option boxes', 'shopglut' ), 'below' => __( 'Under the summary', 'shopglut' ) ) ) ),
		$sg_pt_s( 'variation_columns', 'text', __( 'Its columns', 'shopglut' ), 'image,name,sku,price,stock,qty,cart' ),
	),
) );
