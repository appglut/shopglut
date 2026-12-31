<?php
/**
 * Shop Filters: product filters (categories, tags, attributes, price, rating, stock) for the shop.
 *
 * The module has two tabs. Templates: a ready set of filters, and in its Customize screen every option. Settings: what
 * belongs to the store and to no template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Shop_Filters class.
 */
class ShopGlut_Module_Shop_Filters extends ShopGlut_Module {

	/**
	 * Module ID.
	 *
	 * @return string
	 */
	public function id() {
		return 'shop-filters';
	}

	/**
	 * Module info.
	 *
	 * @return array
	 */
	public function info() {
		return array(
			'title'        => __( 'Shop Filters', 'shopglut' ),
			'description'  => __( 'Filter panels for the shop: categories, tags, attributes, price, rating and stock, with ready templates.', 'shopglut' ),
			'icon'         => 'faFilter',
			'category'     => 'product',
			'order'        => 80,
			'layouts'      => true,
			'single_design' => true,
			'template_url'  => true,
			'wide_cards'    => true,
			'layout_label' => __( 'Filter template', 'shopglut' ),
			'layouts_label' => __( 'Filter templates', 'shopglut' ),
			'features'     => array(
				__( 'Category, tag, attribute, price, rating and stock filters', 'shopglut' ),
				__( 'Checkbox, radio, dropdown, button, color, image, slider and tree designs', 'shopglut' ),
				__( '15 ready templates, with a live demo while you switch filters on or off and set them up', 'shopglut' ),
				__( 'Include / exclude terms per filter', 'shopglut' ),
				__( 'Sort by, custom taxonomies, SKU search, counts that follow the results', 'shopglut' ),
				__( 'Load more, endless scroll, mobile drawer, widget', 'shopglut' ),
			),
			'pro_features' => array(
				__( '20 more templates: dropdown bar, side drawer, mega menu, dark, glass and others', 'shopglut' ),
				__( 'Custom field filters and a report of filters used', 'shopglut' ),
				__( '"New in the last days" filter', 'shopglut' ),
				__( 'Chosen filters in the page title', 'shopglut' ),
			),
		);
	}

	/**
	 * The templates. The Preview button shows each one over the products of the shop; a Pro one without Pro its picture.
	 *
	 * @return array
	 */
	public function templates() {
		require_once $this->dir . 'frontend/class-shopglut-filters-templates.php';
		$out   = array();
		$ready = class_exists( 'ShopGlut_Filters_Preview' );
		foreach ( ShopGlut_Filters_Templates::names() as $n => $name ) {
			$out[ 'template' . $n ] = array(
				'title'       => $name[0],
				'description' => $name[1],
				'image'       => $this->url . 'images/templates/template' . $n . '.webp?v=1',
				'pro'         => ShopGlut_Filters_Templates::is_pro( $n ),
				'preview'     => $ready && ShopGlut_Filters_Templates::available( $n ) ? ShopGlut_Filters_Preview::url( 'template' . $n ) : '',
			);
		}
		return $out;
	}

	/** A new layout starts with the template's filters. */
	public function new_settings( $settings, $module, $template ) {
		return $module->id() === $this->id() ? ShopGlut_Filters_Templates::settings( $template ) : $settings;
	}

	/** Layouts made before there were templates become the first one, which looks the same. */
	private function move_old_layouts() {
		if ( get_option( 'shopglut_filters_templates' ) ) {
			return;
		}
		global $wpdb;
		$wpdb->update( ShopGlut_DB::layouts_table(), array( 'template' => 'template1' ), array( 'module' => 'shop-filters', 'template' => 'filter' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_delete( 'active', ShopGlut_Layouts::CACHE );
		update_option( 'shopglut_filters_templates', 1 );
	}

	/** The Customize screen. */
	public function layout_sections( $template, $layout ) {
		return class_exists( 'ShopGlut_Filters_Fields' ) ? ShopGlut_Filters_Fields::sections( $layout ) : array();
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	/**
	 * Front end: filter panel on the shop and archives, [shopglut_filter] shortcode, query filtering.
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once $this->dir . 'frontend/class-shopglut-filters-templates.php';
		require_once $this->dir . 'frontend/class-shopglut-filters-appearance.php';
		require_once $this->dir . 'frontend/class-shopglut-filters-fields.php';
		require_once $this->dir . 'frontend/class-shopglut-filters-preview.php';
		ShopGlut_Filters_Fields::init();
		$this->move_old_layouts();
		add_filter( 'shopglut_new_layout_settings', array( $this, 'new_settings' ), 10, 3 );
		require_once $this->dir . 'frontend/class-shopglut-shop-filters.php';
		$this->front = new ShopGlut_Shop_Filters( $this->url );
		new ShopGlut_Filters_Preview( $this->front );
		require_once $this->dir . 'frontend/class-shopglut-filters-extras.php';
		new ShopGlut_Filters_Extras( $this->url );
		require_once __DIR__ . '/frontend/class-shopglut-filters-tools.php';
		( new ShopGlut_Filters_Tools() )->boot();
		require_once $this->dir . 'frontend/class-shopglut-filters-widget.php';
		$widget = static function () {
			register_widget( 'ShopGlut_Filters_Widget' );
		};
		// The loader may boot modules after WordPress has set up its widgets.
		if ( did_action( 'widgets_init' ) ) {
			$widget();
			$GLOBALS['wp_widget_factory']->widgets['ShopGlut_Filters_Widget']->_register();
		} else {
			add_action( 'widgets_init', $widget );
		}
	}

	/**
	 * Front end, once booted.
	 *
	 * @var ShopGlut_Shop_Filters|null
	 */
	private $front = null;

	public function design_slots() {
		return $this->front ? array( 'filters' => array( $this->front, 'design_panel' ) ) : array();
	}

	/** With no filter set for the page, a design keeps its own filter widgets. */
	public function design_slot_ready( $slot ) {
		return $this->front && $this->front->ready();
	}
}

return 'ShopGlut_Module_Shop_Filters';
