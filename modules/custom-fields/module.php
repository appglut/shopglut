<?php
/**
 * Custom Fields module: the owner's own fields for products, posts and categories, shown in the store.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

require_once SHOPGLUT_PATH . 'includes/class-shopglut-product-rules.php';
foreach ( array( 'types', 'groups', 'values', 'forms', 'display' ) as $shopglut_file ) {
	require_once __DIR__ . '/includes/class-' . $shopglut_file . '.php';
}

/**
 * ShopGlut_Module_Custom_Fields class.
 */
class ShopGlut_Module_Custom_Fields extends ShopGlut_Module {

	/** @var ShopGlut_Field_Display */
	public $display;

	public function id() {
		return 'custom-fields';
	}

	public function info() {
		return array(
			'title'       => __( 'Custom Fields', 'shopglut' ),
			'description' => __( 'Add your own fields to products, categories and posts, and show them in the store without code.', 'shopglut' ),
			'icon'        => 'faListCheck',
			'category'    => 'product',
			'order'       => 78,
			'default_on'  => false,
			'post_type'   => ShopGlut_Field_Groups::POST_TYPE,
			'items_label' => __( 'Field groups', 'shopglut' ),
			'features'    => array(
				__( '30 field types: text, choices, dates, pictures, gallery, files, products and more', 'shopglut' ),
				__( 'Rules by product type, category, tag and brand, and fields that depend on each other', 'shopglut' ),
				__( 'Ready places on product pages and shop cards, as a spec table, icon list or badges', 'shopglut' ),
				__( 'Copies field groups of ACF, SCF, Meta Box and Pods and reads their values', 'shopglut' ),
				__( 'Product CSV import and export, REST API, block and shortcodes', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'Repeater, flexible content and reused groups', 'shopglut' ),
				__( 'Fields on each variation that change when a shopper picks one', 'shopglut' ),
				__( 'Fields on orders, customers and options pages', 'shopglut' ),
				__( 'Rules by attribute, stock and price, and role limits for each field', 'shopglut' ),
				__( 'Four more looks, product schema, quick edit and bulk edit', 'shopglut' ),
				__( 'Fields in Comparison, Shop Filters and Ajax Search', 'shopglut' ),
			),
		);
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	public function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'custom-fields', $key, $default );
	}

	/** Places on a page design. */
	public function design_slots() {
		return array(
			'custom_fields' => function ( $product, $view, $part ) {
				return 0 === strpos( (string) $part, 'archive_' ) ? $this->display->term_place( $part ) : $this->display->product_place( $part, $product );
			},
		);
	}

	public function boot() {
		add_action( 'init', array( $this, 'register_type' ) );
		add_action( 'save_post_' . ShopGlut_Field_Groups::POST_TYPE, array( 'ShopGlut_Field_Groups', 'flush' ) );
		add_action( 'deleted_post', array( 'ShopGlut_Field_Groups', 'flush' ) );
		add_action( 'trashed_post', array( 'ShopGlut_Field_Groups', 'flush' ) );
		add_action( 'set_object_terms', array( 'ShopGlut_Field_Groups', 'flush_terms' ) );
		$this->display = new ShopGlut_Field_Display( $this );
		add_action( 'shopglut_quick_view_assets', array( $this->display, 'enqueue' ) );
		require_once $this->dir . 'includes/class-data.php';
		new ShopGlut_Field_Data();
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-import.php';
			require_once $this->dir . 'includes/class-builder.php';
			new ShopGlut_Field_Forms();
			new ShopGlut_Field_Builder( $this );
		}
	}

	/** Whoever manages the shop may edit them. */
	public function register_type() {
		ShopGlut_Product_Rules::register_type( ShopGlut_Field_Groups::POST_TYPE, __( 'Custom Fields', 'shopglut' ), __( 'Field Group', 'shopglut' ), array( 'title', 'page-attributes' ) );
	}
}

return 'ShopGlut_Module_Custom_Fields';
