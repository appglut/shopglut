<?php
/**
 * Custom Fields module: the owner's own fields for products, posts and categories, shown in the store.
 *
 * The module has two screens. Templates: choose a look, and in its Customize screen everything about the fields (the
 * field groups, places, look). Settings: what belongs to the store and to no template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

require_once SHOPGLUT_PATH . 'includes/class-shopglut-product-rules.php';
foreach ( array( 'types', 'groups', 'templates', 'list', 'values', 'forms', 'display' ) as $shopglut_file ) {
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
			'layouts'       => true,
			'single_design' => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Field template', 'shopglut' ),
			'layouts_label' => __( 'Field templates', 'shopglut' ),
			'features'    => array(
				__( '30 field types: text, choices, dates, pictures, gallery, files, products and more', 'shopglut' ),
				__( 'Rules by product type, category, tag and brand, and fields that depend on each other', 'shopglut' ),
				__( '15 ready templates, with a live demo of your product page while you edit', 'shopglut' ),
				__( 'Ready places on product pages and shop cards', 'shopglut' ),
				__( 'Copies field groups of ACF, SCF, Meta Box and Pods and reads their values', 'shopglut' ),
				__( 'Product CSV import and export, REST API, block and shortcodes', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'Repeater, flexible content and reused groups', 'shopglut' ),
				__( 'Fields on each variation that change when a shopper picks one', 'shopglut' ),
				__( 'Fields on orders, customers and options pages', 'shopglut' ),
				__( 'Rules by attribute, stock and price, and role limits for each field', 'shopglut' ),
				__( '20 more templates: icon cards, accordion, glass, receipt, blueprint, ticket and others', 'shopglut' ),
				__( 'A different template for chosen products, categories or tags', 'shopglut' ),
				__( 'Product schema', 'shopglut' ),
				__( 'Fields in Comparison, Shop Filters and Ajax Search', 'shopglut' ),
			),
		);
	}

	/** Templates, each with a picture of its look. */
	public function templates() {
		$out = array();
		foreach ( ShopGlut_Field_Templates::defs() as $n => $def ) {
			$out[ 'template' . $n ] = array(
				'title'       => $def[0],
				'description' => $def[1],
				'image'       => $this->url . 'images/templates/template' . $n . '.webp?v=1',
				'pro'         => $n > ShopGlut_Field_Templates::FREE,
			);
		}
		return $out;
	}

	/** The Customize screen. */
	public function layout_sections( $template, $layout ) {
		require_once $this->dir . 'includes/class-customize.php';
		return ShopGlut_Field_Customize::sections( $layout );
	}

	/** Free: one template for the whole store. Pro adds products, categories and tags. */
	public function display_fields() {
		$free = array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => esc_html__( 'This template is used for the custom fields of the whole store. Applying another template replaces it. ShopGlut Pro can use different templates for chosen products, categories or tags.', 'shopglut' ),
			),
		);
		/**
		 * "Where to show" fields of a Custom Fields template.
		 *
		 * @param array $fields Fields.
		 */
		return (array) apply_filters( 'shopglut_custom_fields_display_fields', $free );
	}

	/** Whether a template applies to a product. Without Pro only "all products" does. */
	public function layout_matches( $layout, $context ) {
		$rules   = isset( $layout['settings']['display'] ) ? (array) $layout['settings']['display'] : array();
		$matches = 'all' === ( $rules['apply_to'] ?? 'all' ) && empty( $rules['exclude'] );
		return (bool) apply_filters( 'shopglut_custom_fields_layout_matches', $matches, $layout, $context );
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	/** A setting: of the template in use, or of the store (ShopGlut_Field_Templates::setting()). */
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
		ShopGlut_Field_Templates::init();
		ShopGlut_Field_List::init();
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
			require_once __DIR__ . '/includes/class-values-screen.php';
			new ShopGlut_Field_Values_Screen();
			new ShopGlut_Field_Builder( $this );
		}
	}

	/** No admin screens of its own: groups are edited in the Customize screen of a template. */
	public function register_type() {
		ShopGlut_Product_Rules::register_type( ShopGlut_Field_Groups::POST_TYPE, __( 'Custom Fields', 'shopglut' ), __( 'Field Group', 'shopglut' ), array( 'title', 'page-attributes' ), array( 'show_ui' => false ) );
	}
}

return 'ShopGlut_Module_Custom_Fields';
