<?php
/**
 * Shop Filters tools: automatic setup, duplicate and earlier versions of a filter set, a filtered products
 * shortcode, an own loading picture, a read-only REST route and a WP-CLI command.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Filters_Tools class.
 */
class ShopGlut_Filters_Tools {

	const PAGE     = 'sgf-tools';
	const VERSIONS = 'shopglut_filter_versions_';
	const KEEP     = 5;

	public function boot() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'shopglut_admin_enqueue_scripts', array( $this, 'editor' ) );
		add_action( 'admin_post_sgf_tool', array( $this, 'run' ) );
		add_action( 'shopglut_layout_created', array( $this, 'snapshot' ) );
		add_action( 'shopglut_layout_updated', array( $this, 'snapshot' ) );
		add_action( 'shopglut_layout_deleted', array( $this, 'forget' ) );
		add_shortcode( 'shopglut_filtered_products', array( $this, 'products' ) );
		add_action( 'wp_head', array( $this, 'loader' ) );
		add_action( 'rest_api_init', array( $this, 'route' ) );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::add_command( 'shopglut filters', array( $this, 'cli' ) );
		}
	}

	/* Versions: the last few saved states of every filter set. */

	public function snapshot( $id ) {
		$layout = ShopGlut_Layouts::get( $id );
		if ( ! $layout || 'shop-filters' !== $layout['module'] ) {
			return;
		}
		$list = (array) get_option( self::VERSIONS . $id, array() );
		$last = end( $list );
		if ( $last && $last['settings'] === $layout['settings'] ) {
			return;
		}
		$list[] = array( 'at' => time(), 'settings' => $layout['settings'] );
		update_option( self::VERSIONS . $id, array_slice( $list, -self::KEEP ), false );
	}

	public function forget( $id ) {
		delete_option( self::VERSIONS . $id );
	}

	/* The tools screen. */

	public function menu() {
		ShopGlut_Admin::add_page( 'shop-filters', __( 'Filter tools', 'shopglut' ), 'manage_woocommerce', self::PAGE, array( $this, 'page' ), 'tools' );
		// It opens from the Settings tab.
		ShopGlut_Admin::hide_tab( 'shop-filters', 'tools' );
	}

	/** Top of the Settings tab: the template in use, and the screens that work with filters. */
	public static function panel() {
		$layout = shopglut_get_active_layout( 'shop-filters' );
		$links  = array( ShopGlut_Admin::tab_url( 'shop-filters', 'tools' ) => __( 'Filter tools', 'shopglut' ) );
		if ( $layout ) {
			$links = array( ShopGlut_Admin::layout_url( $layout ) => __( 'Customize the filters', 'shopglut' ) ) + $links;
		}
		/**
		 * Links of the Shop Filters Settings tab: address => label. ShopGlut Pro adds its report.
		 *
		 * @param array $links Links.
		 */
		$links = (array) apply_filters( 'shopglut_filter_settings_links', $links );
		/* translators: %s: template name. */
		echo '<p>' . esc_html( $layout ? sprintf( __( 'In use on your shop: %s.', 'shopglut' ), $layout['name'] ) : __( 'No template is in use, so your shop shows no filters.', 'shopglut' ) ) . ' ' . esc_html__( 'Filter tools make a set from your products, copy one, or bring back an earlier version.', 'shopglut' ) . '</p><p>';
		$first = true;
		foreach ( $links as $url => $label ) {
			echo '<a class="agf-btn ' . ( $first ? 'agf-btn-primary' : 'agf-btn-ghost' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a> ';
			$first = false;
		}
		echo '</p>';
	}

	/** Script and style of the list of filters in the Customize screen. */
	public function editor( $page ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- picks the scripts of the open screen; read only.
		$layout = 'shopglut-layout' === $page && isset( $_GET['layout_id'] ) ? ShopGlut_Layouts::get( absint( $_GET['layout_id'] ) ) : null;
		if ( ! $layout || 'shop-filters' !== $layout['module'] ) {
			return;
		}
		$url = plugins_url( 'assets/', __FILE__ );
		wp_enqueue_script( 'sg-filters-editor', $url . 'editor.js', array( 'jquery' ), SHOPGLUT_VERSION . '.' . filemtime( __DIR__ . '/assets/editor.js' ), true );
		wp_enqueue_style( 'sg-filters-editor', $url . 'editor.css', array(), SHOPGLUT_VERSION . '.' . filemtime( __DIR__ . '/assets/editor.css' ) );
		wp_localize_script( 'sg-filters-editor', 'sgFiltersEditor', array( 'on' => __( 'On', 'shopglut' ), 'off' => __( 'Off', 'shopglut' ), 'show' => __( 'Show this filter', 'shopglut' ) ) );
	}

	private static function sets() {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT id, name, template, status FROM %i WHERE module = %s ORDER BY id', ShopGlut_DB::layouts_table(), 'shop-filters' ) ); // phpcs:ignore WordPress.DB
	}

	private function button( $do, $label, $id = 0, $at = 0 ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=sgf_tool&do=' . $do . '&id=' . $id . '&at=' . $at ), 'sgf_tool_' . $do . '_' . $id );
		return '<a class="button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}

	public function page() {
		ShopGlut_Screen::open( __( 'Filter tools', 'shopglut' ), __( 'Make a filter set in one step, copy one, or go back to an earlier version.', 'shopglut' ) );
		if ( isset( $_GET['done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			ShopGlut_Screen::note( __( 'Done. A new filter set is a draft until you use it on the shop.', 'shopglut' ) );
		}
		ShopGlut_Screen::card( __( 'Automatic setup', 'shopglut' ), __( 'Makes a draft filter set from your categories, attributes, price, rating and stock.', 'shopglut' ) );
		echo $this->button( 'auto', __( 'Create from my products', 'shopglut' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		$rows = array();
		foreach ( self::sets() as $set ) {
			$list = (array) get_option( self::VERSIONS . $set->id, array() );
			array_pop( $list ); // The newest is what is saved now.
			$old = array();
			foreach ( array_reverse( $list ) as $version ) {
				/* translators: %s: date and time. */
				$old[] = $this->button( 'restore', sprintf( __( 'Restore %s', 'shopglut' ), wp_date( 'M j, H:i:s', $version['at'] ) ), (int) $set->id, (int) $version['at'] );
			}
			$rows[] = array(
				esc_html( $set->name ),
				'<span class="sg-ui-tag' . ( 'active' === $set->status ? ' is-good' : '' ) . '">' . esc_html( $set->status ) . '</span>',
				$old ? '<div class="sg-ui-row" style="margin:0">' . implode( '', $old ) . '</div>' : '<span class="description">' . esc_html__( 'No earlier version yet', 'shopglut' ) . '</span>',
				'<div class="sg-ui-row" style="margin:0"><a class="button" href="' . esc_url( ShopGlut_Admin::layout_url( array( 'module' => 'shop-filters' ) + (array) $set ) ) . '">' . esc_html__( 'Customize', 'shopglut' ) . '</a>'
					. $this->button( 'duplicate', __( 'Duplicate', 'shopglut' ), (int) $set->id )
					. ( 'active' === $set->status ? '' : $this->button( 'use', __( 'Use on the shop', 'shopglut' ), (int) $set->id ) ) . '</div>',
			);
		}
		ShopGlut_Screen::card( __( 'Your filter sets', 'shopglut' ) );
		ShopGlut_Screen::table( array( __( 'Filter set', 'shopglut' ), __( 'Status', 'shopglut' ), __( 'Earlier versions', 'shopglut' ), '' ), $rows, __( 'No filter set yet.', 'shopglut' ) );
		ShopGlut_Screen::close();
	}

	public function run() {
		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'sgf_tool_' . $do . '_' . $id );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		$layout = $id ? ShopGlut_Layouts::get( $id ) : null;
		if ( 'auto' === $do ) {
			self::auto();
		} elseif ( $layout && 'shop-filters' === $layout['module'] && 'duplicate' === $do ) {
			ShopGlut_Layouts::duplicate( $id );
		} elseif ( $layout && 'shop-filters' === $layout['module'] && 'use' === $do && ( shopglut_is_pro() || ! ShopGlut_Filters_Templates::is_pro( ShopGlut_Filters_Templates::number( $layout['template'] ) ) ) ) {
			// One set at a time.
			foreach ( ShopGlut_Layouts::active( 'shop-filters' ) as $other ) {
				if ( (int) $other['id'] !== $id ) {
					ShopGlut_Layouts::update( $other['id'], array( 'status' => 'draft' ) );
				}
			}
			ShopGlut_Layouts::update( $id, array( 'status' => 'active' ) );
		} elseif ( $layout && 'shop-filters' === $layout['module'] && 'restore' === $do ) {
			$at = isset( $_GET['at'] ) ? absint( $_GET['at'] ) : 0;
			foreach ( (array) get_option( self::VERSIONS . $id, array() ) as $version ) {
				if ( (int) $version['at'] === $at ) {
					ShopGlut_Layouts::update( $id, array( 'settings' => $version['settings'] ) );
					break;
				}
			}
		}
		wp_safe_redirect( ShopGlut_Admin::tab_url( 'shop-filters', 'tools', array( 'done' => 1 ) ) );
		exit;
	}

	/** A draft filter set from what the store has. @return int|false */
	public static function auto() {
		$items = array(
			array( 'accordion-title' => __( 'Categories', 'shopglut' ), 'filter-type' => 'product-categories', 'filter-term-appearance' => 'check-list', 'show-count' => true ),
			array( 'accordion-title' => __( 'Price', 'shopglut' ), 'filter-type' => 'product-price', 'filter-product-price-appearance' => 'price-range-slider', 'filter-product-price-step' => 1 ),
		);
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$name = wc_attribute_taxonomy_name( $attribute->attribute_name );
			if ( ! wp_count_terms( array( 'taxonomy' => $name, 'hide_empty' => true ) ) ) {
				continue;
			}
			$items[] = array( 'accordion-title' => $attribute->attribute_label, 'filter-type' => $name, 'filter-' . $name . '-appearance' => 'color' === $attribute->attribute_type ? 'color' : 'check-list', 'show-count' => true );
		}
		$items[] = array( 'accordion-title' => __( 'Rating', 'shopglut' ), 'filter-type' => 'product-rating' );
		$items[] = array( 'accordion-title' => __( 'Availability', 'shopglut' ), 'filter-type' => 'product-stock' );
		$rows    = array();
		foreach ( $items as $item ) {
			$rows[] = ShopGlut_Filters_Fields::trim_row( $item );
		}
		return ShopGlut_Layouts::create(
			'shop-filters',
			array(
				'name'     => __( 'Filters from my products', 'shopglut' ),
				'status'   => 'draft',
				'settings' => array( ShopGlut_Shop_Filters::BOX => array( ShopGlut_Shop_Filters::TAB => array( 'shopg-filter-add-new' => $rows, 'filter-show-on-pages' => array( 'Woo Shop Page' ) ) ) ),
			)
		);
	}

	/* [shopglut_filtered_products per_page="12" columns="4"]: a product list that follows the filter choices. */

	public function products( $atts ) {
		$atts = shortcode_atts( array( 'per_page' => 12, 'columns' => 4 ), $atts );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return '';
		}
		add_filter( 'woocommerce_shortcode_products_query', array( $this, 'apply' ) );
		$html = do_shortcode( '[products paginate="true" cache="false" limit="' . max( 1, min( 100, absint( $atts['per_page'] ) ) ) . '" columns="' . max( 1, min( 6, absint( $atts['columns'] ) ) ) . '"]' );
		remove_filter( 'woocommerce_shortcode_products_query', array( $this, 'apply' ) );
		return $html;
	}

	private static function listed( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- public filter parameters, sanitized here.
		$raw = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		return array_values( array_filter( array_map( 'sanitize_title', explode( ',', $raw ) ) ) );
	}

	/** The choices in the address, applied to a product query that is not the main one. */
	public function apply( $args ) {
		$tax        = (array) ( $args['tax_query'] ?? array() );
		$meta       = (array) ( $args['meta_query'] ?? array() );
		$taxonomies = array( 'sgf_cat' => 'product_cat', 'sgf_tag' => 'product_tag', 'sgf_brand' => 'product_brand' );
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomies[ 'filter_' . $attribute->attribute_name ] = wc_attribute_taxonomy_name( $attribute->attribute_name );
		}
		foreach ( $taxonomies as $param => $taxonomy ) {
			$terms = self::listed( $param );
			if ( $terms && taxonomy_exists( $taxonomy ) ) {
				$tax[] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $terms );
			}
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public filter parameters.
		foreach ( array( 'min_price' => '>=', 'max_price' => '<=' ) as $param => $compare ) {
			if ( isset( $_GET[ $param ] ) && is_numeric( $_GET[ $param ] ) ) {
				$meta[] = array( 'key' => '_price', 'value' => (float) $_GET[ $param ], 'compare' => $compare, 'type' => 'DECIMAL(10,2)' );
			}
		}
		$ratings = array_filter( array_map( 'absint', self::listed( 'rating_filter' ) ) );
		if ( $ratings ) {
			$meta[] = array( 'key' => '_wc_average_rating', 'value' => min( $ratings ) - 0.5, 'compare' => '>=', 'type' => 'DECIMAL(3,2)' );
		}
		$stock = array_intersect( self::listed( 'sgf_stock' ), array( 'instock', 'outofstock', 'onbackorder' ) );
		if ( $stock ) {
			$meta[] = array( 'key' => '_stock_status', 'value' => array_values( $stock ), 'compare' => 'IN' );
		}
		if ( ! empty( $_GET['sgf_onsale'] ) ) {
			$sale             = wc_get_product_ids_on_sale();
			$args['post__in'] = $sale ? $sale : array( 0 );
		}
		if ( ShopGlut_Shop_Filters::search_text() ) {
			$args['s'] = ShopGlut_Shop_Filters::search_text();
		}
		// phpcs:enable
		$args['tax_query']  = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery
		return $args;
	}

	/** The shop's own picture over the products while they update. */
	public function loader() {
		$url = esc_url_raw( (string) shopglut_get_module_setting( 'shop-filters', 'loader', '' ) );
		if ( $url && function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			echo '<style>[aria-busy="true"]{position:relative}[aria-busy="true"]::after{content:"";position:absolute;inset:0;min-height:80px;background:url("' . esc_url( $url ) . '") center 40px/48px no-repeat}</style>';
		}
	}

	/** The active filter sets, for managers. */
	public function route() {
		register_rest_route(
			'shopglut/v1',
			'/filter-sets',
			array(
				'methods'             => 'GET',
				'permission_callback' => static function () {
					return current_user_can( 'manage_woocommerce' );
				},
				'callback'            => static function () {
					return rest_ensure_response( self::sets() );
				},
			)
		);
	}

	/**
	 * List filter sets, or create one from the products.
	 *
	 * ## OPTIONS
	 *
	 * <list|auto>
	 * : What to do.
	 */
	public function cli( $args ) {
		if ( 'auto' === ( $args[0] ?? '' ) ) {
			WP_CLI::success( 'Draft filter set ' . (int) self::auto() );
			return;
		}
		foreach ( self::sets() as $set ) {
			WP_CLI::log( $set->id . "\t" . $set->status . "\t" . $set->name );
		}
	}
}
