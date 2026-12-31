<?php
/**
 * Elementor widgets of Product Q&A. Loaded only when Elementor registers widgets.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/** Style controls both widgets have. */
function shopglut_qa_look_controls( $widget ) {
	$same = array( '' => __( 'As in the template', 'shopglut' ) );
	$widget->start_controls_section( 'look', array( 'label' => __( 'Style', 'shopglut' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
	$widget->add_control( 'layout', array( 'label' => __( 'Style', 'shopglut' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => $same + ShopGlut_Product_Qa_Studio::layouts() ) );
	$widget->add_control( 'icon', array( 'label' => __( 'Icon', 'shopglut' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => $same + ShopGlut_Product_Qa_Studio::icons() ) );
	$widget->add_control( 'icon_side', array( 'label' => __( 'Icon side', 'shopglut' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => $same + array( 'start' => __( 'Before the question', 'shopglut' ), 'end' => __( 'After the question', 'shopglut' ) ) ) );
	foreach ( array( 'q_color' => __( 'Question colour', 'shopglut' ), 'a_color' => __( 'Answer colour', 'shopglut' ), 'accent_color' => __( 'Accent colour', 'shopglut' ) ) as $id => $label ) {
		$widget->add_control( $id, array( 'label' => $label, 'type' => \Elementor\Controls_Manager::COLOR ) );
	}
	$widget->end_controls_section();
}

/** Product questions and answers. */
class ShopGlut_Qa_Product_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'shopglut_product_qa';
	}

	public function get_title() {
		return __( 'Product Q&A', 'shopglut' );
	}

	public function get_icon() {
		return 'eicon-help-o';
	}

	public function get_categories() {
		return array( 'general' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => $this->get_title() ) );
		$this->add_control( 'product', array( 'label' => __( 'Product ID (empty: current)', 'shopglut' ), 'type' => \Elementor\Controls_Manager::NUMBER ) );
		$this->end_controls_section();
		shopglut_qa_look_controls( $this );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo do_shortcode( ShopGlut_Product_Qa_Studio::build( array( 'type' => 'product_qa', 'id' => absint( $s['product'] ) ) + ShopGlut_Product_Qa_View::look_atts( $s ) ) );
	}
}

/** FAQ library. */
class ShopGlut_Qa_Faq_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'shopglut_faqs';
	}

	public function get_title() {
		return __( 'ShopGlut FAQs', 'shopglut' );
	}

	public function get_icon() {
		return 'eicon-accordion';
	}

	public function get_categories() {
		return array( 'general' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => $this->get_title() ) );
		$this->add_control( 'category', array( 'label' => __( 'Category slugs', 'shopglut' ), 'type' => \Elementor\Controls_Manager::TEXT ) );
		$this->add_control( 'search', array( 'label' => __( 'Search box', 'shopglut' ), 'type' => \Elementor\Controls_Manager::SWITCHER ) );
		$this->add_control( 'filter', array( 'label' => __( 'Category buttons', 'shopglut' ), 'type' => \Elementor\Controls_Manager::SWITCHER ) );
		$this->end_controls_section();
		shopglut_qa_look_controls( $this );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo do_shortcode( ShopGlut_Product_Qa_Studio::build( array( 'type' => 'faqs', 'category' => preg_replace( '/[^a-z0-9_,\-%]/i', '', (string) $s['category'] ), 'search' => $s['search'] ? 'yes' : 'no', 'filter' => $s['filter'] ? 'yes' : 'no' ) + ShopGlut_Product_Qa_View::look_atts( $s ) ) );
	}
}
