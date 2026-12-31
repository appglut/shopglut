<?php
/**
 * Module registry: loads modules/<id>/module.php, keeps the on/off state and boots enabled modules.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Modules class.
 */
class ShopGlut_Modules {

	/** Option that stores the on/off state: array( id => bool ). */
	const OPTION = 'shopglut_modules';

	/**
	 * Modules that are loaded, by ID. A module left out of this list keeps its code and saved settings, but has no
	 * menu, settings or front end.
	 */
	const LOADED = array(
		// Page builders and the order tracking page.
		'product-page', 'shop-archive', 'cart-page', 'checkout-page', 'account-page', 'order-complete', 'order-tracking',
		// Product and shop parts.
		'wishlist', 'quick-view', 'product-comparison', 'product-swatches', 'product-badges', 'shop-filters', 'product-tabs',
		'size-chart', 'product-video', 'file-preview', 'custom-fields', 'brands', 'urgency', 'bought-together', 'product-qa', 'photo-reviews', 'review-summary',
		// Cart, checkout and orders.
		'checkout-fields', 'side-cart', 'order-bump',
		// Others.
		'ajax-search', 'popups', 'measurement-price', 'product-table', 'store-locator', 'coming-soon', 'login-register', 'header-footer',
	);

	/** Shortcodes of modules: one that is switched off or not loaded shows nothing instead of its code. */
	const HIDDEN_SHORTCODES = array(
		'shopglut_ai_assistant',
		'shopglut_lock',
		'shopglut_search',
		'shopglut_brands',
		'shopglut_bought_together',
		'shopglut_popup_button',
		'shopglut_review_photos',
		'shopglut_product_qa',
		'shopglut_product_video',
		'shopglut_file_preview',
		'shopglut_custom_fields',
		'shopglut_field',
		'shopglut_login',
		'shopglut_login_button',
		'shopglut_account',
		'shopglut_site_part',
		'shopglut_review_summary',
		'shopglut_product_table',
		'shopglut_product_tabs',
		'shopglut_stores',
		'shopglut_filter',
		'shopglut_urgency',
		'shopglut_size_chart',
		'shopglut_side_cart',
		'sidercart_glut_mini_cart',
		'shopglut_cart_share',
		'sidercart_glut_cart_share',
		'shopglut_side_cart_basket',
		'sidercart_glut_basket',
		'shopglut_side_cart_button',
		'sidercart_glut_icon',
		'shopglut_wishlist',
		'shopglut_wishlist_counter',
		'shopglut_wishlist_button',
		'shopglut_popular_wishlist',
		'wishglut_wishlist',
		'shopglut_badges',
		'shopglut_brand_info',
		'shopglut_brand_list',
		'shopglut_brand_products',
		'shopglut_compare',
		'shopglut_compare_button',
		'shopglut_compare_link',
		'shopglut_countdown',
		'shopglut_faqs',
		'shopglut_featured_video',
		'shopglut_filtered_products',
		'shopglut_help_center',
		'shopglut_measure_calculator',
		'shopglut_order_bumps',
		'shopglut_order_tracking',
		'shopglut_popup',
		'shopglut_product_brand',
		'shopglut_product_field',
		'shopglut_product_meta',
		'shopglut_qa_all',
		'shopglut_qa_form',
		'shopglut_quick_view',
		'shopglut_rating_badge',
		'shopglut_review_form',
		'shopglut_reviews',
		'shopglut_shop_reviews',
		'shopglut_size_table',
		'shopglut_swatches',
		'shopglut_tab',
		'shopglut_tab_group',
		'shopglut_trust_badge',
	);

	/**
	 * Single instance.
	 *
	 * @var ShopGlut_Modules|null
	 */
	private static $instance = null;

	/**
	 * Registered modules.
	 *
	 * @var ShopGlut_Module[]
	 */
	private $modules = array();

	/**
	 * Get singleton instance.
	 *
	 * @return ShopGlut_Modules
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Load the built-in modules, let add-ons register theirs, then boot the enabled ones.
	 *
	 * @return void
	 */
	public function load() {
		/**
		 * IDs of the modules to load.
		 *
		 * @param string[] $ids Module IDs.
		 */
		$ids = (array) apply_filters( 'shopglut_loaded_modules', self::LOADED );

		foreach ( (array) glob( SHOPGLUT_PATH . 'modules/*/module.php' ) as $file ) {
			if ( ! in_array( basename( dirname( $file ) ), $ids, true ) ) {
				continue;
			}
			$class = require_once $file;
			if ( is_string( $class ) && class_exists( $class ) ) {
				$this->register( new $class(), dirname( $file ) );
			}
		}

		/**
		 * Register more modules: $modules->register( new My_Module(), __DIR__ ).
		 *
		 * @param ShopGlut_Modules $modules Registry.
		 */
		do_action( 'shopglut_register_modules', $this );

		// Modules of add-ons follow the same list.
		$this->modules = array_intersect_key( $this->modules, array_flip( $ids ) );

		uasort(
			$this->modules,
			static function ( $a, $b ) {
				return $a->get_info()['order'] <=> $b->get_info()['order'];
			}
		);

		foreach ( $this->modules as $id => $module ) {
			if ( $this->is_enabled( $id ) ) {
				$module->boot();
				/**
				 * A module has booted.
				 *
				 * @param ShopGlut_Module $module Module.
				 */
				do_action( 'shopglut_module_booted_' . $id, $module );
			}
		}

		// Pages that still hold a shortcode of a module that is off or not loaded show nothing instead of its code.
		foreach ( self::HIDDEN_SHORTCODES as $tag ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, '__return_empty_string' );
			}
		}
	}

	/**
	 * Register a module.
	 *
	 * @param ShopGlut_Module $module Module.
	 * @param string          $dir    Module directory.
	 * @return void
	 */
	public function register( ShopGlut_Module $module, $dir = '' ) {
		if ( $dir ) {
			$module->dir = trailingslashit( wp_normalize_path( $dir ) );
			$module->url = trailingslashit( plugins_url( '', trailingslashit( $dir ) . 'module.php' ) );
		}
		$this->modules[ $module->id() ] = $module;
	}

	/**
	 * A module by ID.
	 *
	 * @param string $id Module ID.
	 * @return ShopGlut_Module|null
	 */
	public function get( $id ) {
		return isset( $this->modules[ $id ] ) ? $this->modules[ $id ] : null;
	}

	/**
	 * All modules.
	 *
	 * @return ShopGlut_Module[]
	 */
	public function all() {
		return $this->modules;
	}

	/**
	 * Saved on/off state.
	 *
	 * @return array
	 */
	private function states() {
		$states = get_option( self::OPTION, array() );
		return is_array( $states ) ? $states : array();
	}

	/**
	 * Module types blocked on this site: they cannot be switched on or opened.
	 *
	 * @return string[] Category keys.
	 */
	public static function locked_categories() {
		return (array) apply_filters( 'shopglut_locked_module_categories', (array) get_option( 'shopglut_locked_categories', array() ) );
	}

	/** Whether a module is blocked on this site, by itself or through its type. */
	public function is_locked( $id ) {
		$module = $this->get( $id );
		$single = (array) apply_filters( 'shopglut_locked_modules', (array) get_option( 'shopglut_locked_modules', array() ) );
		return in_array( $id, $single, true ) || ( $module && in_array( $module->get_info()['category'], self::locked_categories(), true ) );
	}

	/**
	 * Whether a module can be switched on (Pro modules need ShopGlut Pro, coming-soon ones cannot).
	 *
	 * @param string $id Module ID.
	 * @return bool
	 */
	public function is_available( $id ) {
		$module = $this->get( $id );
		if ( ! $module ) {
			return false;
		}
		$info = $module->get_info();
		if ( $this->is_locked( $id ) ) {
			return false;
		}
		return 'coming_soon' !== $info['status'] && ( ! $info['pro'] || shopglut_is_pro() );
	}

	/**
	 * Whether a module is on.
	 *
	 * @param string $id Module ID.
	 * @return bool
	 */
	public function is_enabled( $id ) {
		if ( ! $this->is_available( $id ) ) {
			return false;
		}
		$states = $this->states();
		$on     = array_key_exists( $id, $states ) ? (bool) $states[ $id ] : (bool) $this->get( $id )->get_info()['default_on'];

		/**
		 * Whether a module is on.
		 *
		 * @param bool   $on Module is on.
		 * @param string $id Module ID.
		 */
		return (bool) apply_filters( 'shopglut_module_enabled', $on, $id );
	}

	/**
	 * Switch a module on or off.
	 *
	 * @param string $id Module ID.
	 * @param bool   $on New state.
	 * @return bool False when the module cannot be switched on.
	 */
	public function set_enabled( $id, $on ) {
		if ( $on && ! $this->is_available( $id ) ) {
			return false;
		}
		$states        = $this->states();
		$states[ $id ] = (bool) $on;
		update_option( self::OPTION, $states );
		do_action( 'shopglut_module_toggled', $id, (bool) $on );
		return true;
	}

	/**
	 * Module data for the admin app.
	 *
	 * @param ShopGlut_Module $module Module.
	 * @return array
	 */
	public function to_array( ShopGlut_Module $module ) {
		$id   = $module->id();
		$info = $module->get_info();
		$own  = $info['layouts'] && $this->is_enabled( $id ) && $module->template_store() ? $module->template_store()->counts() : null;

		return array(
			'id'           => $id,
			'title'        => $info['title'],
			'description'  => $info['description'],
			'icon'         => $info['icon'],
			'category'     => $info['category'],
			'layouts'      => (bool) $info['layouts'],
			'layout_label' => $info['layout_label'],
			'layouts_label' => $info['layouts_label'],
			'pro'          => (bool) $info['pro'],
			'status'       => $info['status'],
			'features'     => array_values( (array) $info['features'] ),
			'pro_features' => array_values( (array) $info['pro_features'] ),
			'pro_details'  => array_values( (array) $info['pro_details'] ),
			'available'    => $this->is_available( $id ),
			'blocked'      => $this->is_locked( $id ),
			'enabled'      => $this->is_enabled( $id ),
			'has_settings' => $module->has_settings(),
			'has_presentation' => ! empty( $module->presentation() ),
			'layout_count' => $own ? $own[0] : ( $info['layouts'] ? ShopGlut_Layouts::count( $id ) : 0 ),
			'active_count' => $own ? $own[1] : ( $info['layouts'] ? ShopGlut_Layouts::count( $id, 'active' ) : 0 ),
		);
	}
}
