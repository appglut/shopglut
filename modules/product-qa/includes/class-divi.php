<?php
/**
 * Divi (4) module: FAQs, the help center, or product questions. Draws the shortcodes.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-studio.php';

/**
 * ShopGlut_Product_Qa_Divi class.
 */
class ShopGlut_Product_Qa_Divi extends ET_Builder_Module {

	public $slug       = 'sg_qa_divi';
	public $vb_support = 'partial';

	public function init() {
		$this->name = __( 'ShopGlut Q&A and FAQs', 'shopglut' );
	}

	public function get_fields() {
		$text = static function ( $label ) {
			return array( 'label' => $label, 'type' => 'text' );
		};
		$yes  = static function ( $label ) {
			return array( 'label' => $label, 'type' => 'yes_no_button', 'options' => array( 'off' => __( 'No', 'shopglut' ), 'on' => __( 'Yes', 'shopglut' ) ), 'default' => 'off' );
		};
		return array(
			'type'         => array( 'label' => __( 'Show', 'shopglut' ), 'type' => 'select', 'options' => ShopGlut_Product_Qa_Studio::types(), 'default' => 'faqs' ),
			'category'     => $text( __( 'FAQ category slugs', 'shopglut' ) ),
			'product_id'   => $text( __( 'Product ID (empty: current)', 'shopglut' ) ),
			'search'       => $yes( __( 'Search box', 'shopglut' ) ),
			'filter'       => $yes( __( 'Category buttons', 'shopglut' ) ),
			'faq_layout'   => array( 'label' => __( 'Style', 'shopglut' ), 'type' => 'select', 'options' => array( '' => __( 'As in the template', 'shopglut' ) ) + ShopGlut_Product_Qa_Studio::layouts(), 'default' => '' ),
			'faq_icon'     => array( 'label' => __( 'Icon', 'shopglut' ), 'type' => 'select', 'options' => array( '' => __( 'As in the template', 'shopglut' ) ) + ShopGlut_Product_Qa_Studio::icons(), 'default' => '' ),
			'accent_color' => array( 'label' => __( 'Accent colour', 'shopglut' ), 'type' => 'color-alpha' ),
		);
	}

	public function render( $attrs, $content = null, $render_slug = '' ) {
		$p = $this->props;
		return do_shortcode(
			ShopGlut_Product_Qa_Studio::build(
				array(
					'type'         => $p['type'] ?? 'faqs',
					'category'     => $p['category'] ?? '',
					'id'           => $p['product_id'] ?? '',
					'search'       => 'on' === ( $p['search'] ?? '' ) ? 'yes' : '',
					'filter'       => 'on' === ( $p['filter'] ?? '' ) ? 'yes' : '',
					'layout'       => $p['faq_layout'] ?? '',
					'icon'         => $p['faq_icon'] ?? '',
					'accent_color' => $p['accent_color'] ?? '',
				)
			)
		);
	}
}

new ShopGlut_Product_Qa_Divi();
