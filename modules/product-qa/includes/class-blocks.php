<?php
/**
 * Product Q&A as editor blocks and Elementor widgets. Both draw the shortcodes.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Qa_Blocks class.
 */
class ShopGlut_Product_Qa_Blocks {

	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'elementor/widgets/register', array( $this, 'elementor' ) );
	}

	public function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		require_once $this->module->dir . 'includes/class-studio.php';
		$this->module->view();
		// The editor preview needs the styles too, or a chosen style looks like any other.
		wp_register_style( 'sg-qa', $this->module->url . 'assets/qa.css', array(), $this->module->css_version() );
		wp_register_script( 'sg-qa-blocks', $this->module->url . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), SHOPGLUT_VERSION, true );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_data' ) );
		register_block_type( 'shopglut/product-qa', array( 'api_version' => 3, 'editor_script' => 'sg-qa-blocks', 'editor_style' => 'sg-qa', 'attributes' => array( 'id' => array( 'type' => 'number', 'default' => 0 ) ) + self::look_attributes(), 'render_callback' => array( $this, 'product_block' ) ) );
		$string = array( 'type' => 'string', 'default' => '' );
		register_block_type( 'shopglut/faqs', array( 'api_version' => 3, 'editor_script' => 'sg-qa-blocks', 'editor_style' => 'sg-qa', 'attributes' => array( 'category' => $string, 'search' => array( 'type' => 'boolean', 'default' => false ), 'filter' => array( 'type' => 'boolean', 'default' => false ), 'per_page' => array( 'type' => 'number', 'default' => 0 ) ) + self::look_attributes(), 'render_callback' => array( $this, 'faq_block' ) ) );
	}

	/** Style attributes both blocks have. */
	private static function look_attributes() {
		$string = array( 'type' => 'string', 'default' => '' );
		return array_fill_keys( array( 'layout', 'icon', 'icon_side', 'q_color', 'a_color', 'accent_color' ), $string );
	}

	public function product_block( $attributes ) {
		return $this->module->shortcode( array( 'id' => (int) ( $attributes['id'] ?? 0 ) ) + ShopGlut_Product_Qa_View::look_atts( $attributes ) );
	}

	public function faq_block( $attributes ) {
		return $this->module->view()->shortcode( array( 'category' => sanitize_text_field( $attributes['category'] ?? '' ), 'search' => empty( $attributes['search'] ) ? 'no' : 'yes', 'filter' => empty( $attributes['filter'] ) ? 'no' : 'yes', 'per_page' => (int) ( $attributes['per_page'] ?? 0 ) ) + ShopGlut_Product_Qa_View::look_atts( $attributes ) );
	}

	public function editor_data() {
		wp_localize_script( 'sg-qa-blocks', 'sgQaBlocks', array( 'layouts' => ShopGlut_Product_Qa_Studio::layouts(), 'icons' => ShopGlut_Product_Qa_Studio::icons() ) );
	}

	public function elementor( $widgets ) {
		require_once $this->module->dir . 'includes/elementor-widgets.php';
		$widgets->register( new ShopGlut_Qa_Product_Widget() );
		$widgets->register( new ShopGlut_Qa_Faq_Widget() );
	}
}
