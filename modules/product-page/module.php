<?php
/**
 * Product Page Builder: layouts for the single product page.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Product_Page class.
 */
class ShopGlut_Module_Product_Page extends ShopGlut_Module {

	/**
	 * Module ID.
	 *
	 * @return string
	 */
	public function id() {
		return 'product-page';
	}

	/**
	 * Module info.
	 *
	 * @return array
	 */
	public function info() {
		return array(
			'title'        => __( 'Product Page Builder', 'shopglut' ),
			'description'  => __( 'Design the single product page with ready templates: gallery, summary, tabs, related products and more.', 'shopglut' ),
			'icon'         => 'faShirt',
			'category'     => 'builders',
			'order'        => 10,
			'layouts'      => true,
			'layout_label' => __( 'Layout', 'shopglut' ),
			'features'     => array(
				__( 'Ready page designs with live preview', 'shopglut' ),
				__( 'Gallery, summary, attributes, tabs and related products styling', 'shopglut' ),
				__( 'Apply to all products, categories or chosen products', 'shopglut' ),
				__( 'Works with classic and block themes', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'Pro page designs', 'shopglut' ),
				__( 'Countdown, stock progress bar and advanced gallery effects', 'shopglut' ),
			),
		);
	}

	/**
	 * Where the layout applies. The free plugin shows the first active layout on every product; ShopGlut
	 * Pro adds the choice of categories and products.
	 *
	 * @return array
	 */
	public function display_fields() {
		$free = array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => esc_html__( 'This layout is used for all products. Applying another design replaces it. ShopGlut Pro can use different layouts for chosen products and categories.', 'shopglut' ),
			),
		);
		/**
		 * "Where to show" fields of a product page layout.
		 *
		 * @param array $fields Fields.
		 */
		return (array) apply_filters( 'shopglut_product_page_display_fields', $free );
	}

	/**
	 * Whether a layout applies to a product.
	 *
	 * @param array $layout  Layout.
	 * @param array $context product_id.
	 * @return bool
	 */
	public function layout_matches( $layout, $context ) {
		$rules = isset( $layout['settings']['display'] ) ? (array) $layout['settings']['display'] : array();
		// A layout limited to chosen products stays off without ShopGlut Pro, rather than taking over every product.
		$matches = 'all' === ( $rules['apply_to'] ?? 'all' ) && empty( $rules['exclude'] );
		/**
		 * Whether a product page layout applies to a product.
		 *
		 * @param bool  $matches Applies.
		 * @param array $layout  Layout.
		 * @param array $context product_id.
		 */
		return (bool) apply_filters( 'shopglut_product_page_layout_matches', $matches, $layout, $context );
	}

	/**
	 * The layout of the product page being shown.
	 *
	 * @return array|null
	 */
	public function current_layout() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return null;
		}
		// A page design, including a draft being previewed, is the layout of its page.
		$design = ShopGlut_Designs::active( 'product', array( 'product_id' => (int) get_queried_object_id() ) );
		return $design ? $design[0] : null;
	}
}

return 'ShopGlut_Module_Product_Page';
