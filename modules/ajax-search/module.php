<?php
/**
 * Ajax Search: live product search as you type (name, SKU, categories) with image and price, a
 * [shopglut_search] shortcode, and the theme's product search form upgraded. Results come from a small
 * REST endpoint (shopglut/v1/search).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-shopglut-search-engine.php';
require_once __DIR__ . '/class-shopglut-search-report.php';

/**
 * ShopGlut_Module_Ajax_Search class.
 */
class ShopGlut_Module_Ajax_Search extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	public function id() {
		return 'ajax-search';
	}

	public function info() {
		return array(
			'title'       => __( 'Ajax Product Search', 'shopglut' ),
			'description' => __( 'Live product search as you type, with images, prices, SKUs and categories.', 'shopglut' ),
			'icon'        => 'faFilter',
			'category'    => 'product',
			'layouts'      => true,
			'single_design' => true,
			'wide_cards'   => true,
			'layout_label' => __( 'Template', 'shopglut' ),
			'layouts_label' => __( 'Templates', 'shopglut' ),
			'order'       => 65,
			'features'    => array(
				__( 'Results while typing, keyboard friendly', 'shopglut' ),
				__( 'Names, descriptions, SKUs, categories, attributes, custom fields, posts and pages, best match first', 'shopglut' ),
				__( 'Spelling correction, synonyms, suggestions, add to cart, details panel, search report', 'shopglut' ),
				__( 'Block, widget, shortcode, menu item, theme search form, full screen on phones', 'shopglut' ),
				__( '15 free templates with Preview and Customize, 20 more in Pro', 'shopglut' ),
			),
		);
	}

	public function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'ajax-search', $key, $default );
	}

	/** @var ShopGlut_Search_Engine|null */
	private $engine;

	public function engine() {
		if ( ! $this->engine ) {
			$this->engine = new ShopGlut_Search_Engine( array( $this, 'opt' ) );
		}
		return $this->engine;
	}

	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		$this->kit()->boot();
		$this->move_old_settings();
		add_shortcode( 'shopglut_search', array( $this, 'form' ) );
		add_action( 'rest_api_init', array( $this, 'route' ) );
		if ( $this->opt( 'replace_form', 1 ) ) {
			add_filter( 'get_product_search_form', array( $this, 'theme_form' ), 20 );
		}
		if ( $this->opt( 'theme_boxes', 1 ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
			add_action( 'wp_footer', array( $this, 'popup' ), 5 );
		}
		if ( $this->opt( 'results_page', 1 ) ) {
			add_filter( 'posts_search', array( $this, 'results_page_search' ), 20, 2 );
			add_filter( 'posts_orderby', array( $this, 'results_page_order' ), 20, 2 );
		}
		add_filter( 'wp_nav_menu_items', array( $this, 'menu_item' ), 20, 2 );
		// The loader may boot modules after WordPress has set up its widgets, or after init.
		if ( did_action( 'widgets_init' ) ) {
			$this->widget();
			$GLOBALS['wp_widget_factory']->widgets['ShopGlut_Search_Widget']->_register();
		} else {
			add_action( 'widgets_init', array( $this, 'widget' ) );
		}
		if ( did_action( 'init' ) ) {
			$this->block();
		} else {
			add_action( 'init', array( $this, 'block' ) );
		}

		// Keep the index in step.
		add_action( 'save_post', array( $this, 'changed' ), 99 );
		add_action( 'woocommerce_update_product', array( $this, 'changed' ), 99 );
		add_action( 'before_delete_post', array( $this, 'removed' ) );
		add_action( 'trashed_post', array( $this, 'changed' ) );
		add_action( 'set_object_terms', array( $this, 'changed' ), 99 );
		add_action( 'woocommerce_product_set_stock_status', array( 'ShopGlut_Search_Engine', 'flush' ) );
		add_action( 'edited_term', array( 'ShopGlut_Search_Engine', 'reset' ) );
		add_action( ShopGlut_Search_Engine::CRON, array( $this->engine(), 'build_batch' ) );
		$option = ShopGlut_Panels::module_option( 'ajax-search' );
		add_action( 'update_option_' . $option, array( 'ShopGlut_Search_Engine', 'settings_changed' ), 10, 2 );
		add_action(
			'add_option_' . $option,
			static function ( $name, $value ) {
				ShopGlut_Search_Engine::settings_changed( array(), $value );
			},
			10,
			2
		);
		if ( $this->opt( 'in_comments', 0 ) ) {
			add_action( 'wp_update_comment_count', array( $this, 'changed' ), 99 );
		}

		if ( is_admin() ) {
			add_action( 'admin_menu', array( $this, 'report_menu' ), 99 );
			add_action( 'admin_post_sg_search_csv', array( 'ShopGlut_Search_Report', 'export' ) );
		}
	}

	/** Synonyms and the search count were Pro settings before; keep what a shop had entered. */
	private function move_old_settings() {
		$name  = ShopGlut_Panels::module_option( 'ajax-search' );
		$saved = get_option( $name );
		if ( ! is_array( $saved ) || ( empty( $saved['pro_synonyms'] ) && empty( $saved['pro_log'] ) ) ) {
			return;
		}
		if ( ! empty( $saved['pro_synonyms'] ) ) {
			$saved['synonyms'] = trim( ( $saved['synonyms'] ?? '' ) . "\n" . $saved['pro_synonyms'] );
		}
		if ( ! empty( $saved['pro_log'] ) ) {
			$saved['log'] = $saved['pro_log'];
		}
		unset( $saved['pro_synonyms'], $saved['pro_log'] );
		update_option( $name, $saved );
	}

	public function changed( $id ) {
		$id = is_object( $id ) ? $id->get_id() : (int) $id;
		if ( 'product_variation' === get_post_type( $id ) ) {
			$id = (int) wp_get_post_parent_id( $id );
		}
		if ( ! $id || wp_is_post_revision( $id ) || ! $this->engine()->state()['done'] ) {
			return;
		}
		$this->engine()->index_post( $id );
		ShopGlut_Search_Engine::flush();
	}

	public function removed( $id ) {
		if ( $this->engine()->state()['done'] ) {
			global $wpdb;
			$wpdb->delete( ShopGlut_Search_Engine::table(), array( 'post_id' => (int) $id ) ); // phpcs:ignore WordPress.DB
			ShopGlut_Search_Engine::flush();
		}
	}

	public function report_menu() {
		ShopGlut_Admin::add_page(
			'ajax-search',
			__( 'Search report', 'shopglut' ),
			'view_woocommerce_reports',
			'sg-search-report',
			function () {
				ShopGlut_Search_Report::page( $this->engine(), (bool) $this->opt( 'log', 0 ) );
			}
		);
	}

	public function widget() {
		require_once __DIR__ . '/class-shopglut-search-widget.php';
		register_widget( 'ShopGlut_Search_Widget' );
	}

	public function block() {
		wp_register_script( 'sg-search-block', $this->url . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ), SHOPGLUT_VERSION, true );
		register_block_type(
			'shopglut/product-search',
			array(
				'api_version'           => 3,
				'editor_script_handles' => array( 'sg-search-block' ),
				'attributes'            => array( 'placeholder' => array( 'type' => 'string', 'default' => '' ), 'layout' => array( 'type' => 'string', 'default' => '' ) ),
				'render_callback'       => array( $this, 'form' ),
			)
		);
	}

	public function menu_item( $items, $args ) {
		if ( ! empty( $args->theme_location ) && in_array( $args->theme_location, ShopGlut_Search_Engine::csv( $this->opt( 'menu_location', '' ) ), true ) ) {
			$items .= '<li class="menu-item sg-search-menu">' . $this->form( array( 'layout' => 'icon' ) ) . '</li>';
		}
		return $items;
	}

	public function route() {
		register_rest_route(
			'shopglut/v1',
			'/search',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( $this, 'rest' ),
				'args'                => array(
					'q'    => array( 'type' => 'string', 'required' => true ),
					'cat'  => array( 'type' => 'integer', 'default' => 0 ),
					'page' => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1, 'maximum' => 50 ),
				),
			)
		);
	}

	public function rest( $request ) {
		$args = array( 'category' => absint( $request->get_param( 'cat' ) ), 'page' => max( 1, (int) $request->get_param( 'page' ) ) );
		/** Further request values a Pro filter or form uses. */
		$args = (array) apply_filters( 'shopglut_search_request', $args, $request );
		return rest_ensure_response( $this->search( $request->get_param( 'q' ), $args ) );
	}

	/** Synonyms applied to the typed text. */
	public function term( $q ) {
		$map = array();
		foreach ( preg_split( '/\R/', (string) $this->opt( 'synonyms', '' ) ) as $line ) {
			$parts = array_map( 'trim', explode( '=', mb_strtolower( $line ), 2 ) );
			if ( isset( $parts[1] ) && '' !== $parts[0] && '' !== $parts[1] ) {
				$map[ $parts[0] ] = $parts[1];
			}
		}
		$key = mb_strtolower( $q );
		if ( isset( $map[ $key ] ) ) {
			$q = $map[ $key ];
		} else {
			$q = implode( ' ', array_map( static function ( $w ) use ( $map ) { return $map[ mb_strtolower( $w ) ] ?? $w; }, preg_split( '/\s+/u', $q ) ) );
		}
		return (string) apply_filters( 'shopglut_search_term', $q );
	}

	/** Current language of WPML or Polylang, '' without them. */
	public static function language() {
		if ( function_exists( 'pll_current_language' ) ) {
			return (string) pll_current_language();
		}
		return (string) apply_filters( 'wpml_current_language', '' );
	}

	/** Keep the posts of the current language. */
	private function in_language( $ids ) {
		$lang = self::language();
		if ( ! $lang ) {
			return $ids;
		}
		return array_values(
			array_filter(
				$ids,
				static function ( $id ) use ( $lang ) {
					if ( function_exists( 'pll_get_post_language' ) ) {
						return in_array( pll_get_post_language( $id ), array( $lang, false ), true );
					}
					$own = apply_filters( 'wpml_element_language_code', null, array( 'element_id' => $id, 'element_type' => get_post_type( $id ) ) );
					return ! $own || $own === $lang;
				}
			)
		);
	}

	/** One product of the answer. */
	public function product_row( $p ) {
		$text = static function ( $html ) {
			return trim( wp_strip_all_tags( html_entity_decode( preg_replace( '#<span class="screen-reader-text">[^<]*</span>#', '', $html ), ENT_QUOTES, 'UTF-8' ) ) );
		};
		$details = (bool) $this->opt( 'details', 0 );
		$price   = $this->opt( 'show_price', 1 ) ? $p->get_price_html() : '';
		$was     = preg_match( '#<del\b.*?</del>#s', $price, $m ) ? $m[0] : ''; // The price before a sale, shown crossed out.
		$short   = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $p->get_short_description() ? $p->get_short_description() : $p->get_description() ) ), ENT_QUOTES, 'UTF-8' );
		$can_add = $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock();
		$row     = array(
			'id'     => $p->get_id(),
			'name'   => html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' ),
			'url'    => $p->get_permalink(),
			'price'  => $text( $was ? str_replace( $was, '', $price ) : $price ),
			'was'    => $text( $was ),
			'image'  => $this->opt( 'show_image', 1 ) ? (string) wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ) : '',
			'sku'    => $this->opt( 'show_sku', 1 ) ? $p->get_sku() : '',
			'desc'   => $this->opt( 'show_desc', 0 ) ? wp_trim_words( $short, max( 1, (int) $this->opt( 'desc_words', 12 ) ), '…' ) : '',
			'stock'  => $this->opt( 'show_stock', 1 ) && ! $p->is_in_stock() ? __( 'Out of stock', 'shopglut' ) : '',
			'rating' => $this->opt( 'show_rating', 0 ) && $p->get_average_rating() > 0 ? '★ ' . number_format_i18n( (float) $p->get_average_rating(), 1 ) : '',
			'badges' => array_values( array_filter( array(
				$this->opt( 'show_sale', 1 ) && $p->is_on_sale() ? __( 'Sale', 'shopglut' ) : '',
				$this->opt( 'show_featured', 0 ) && $p->is_featured() ? __( 'Featured', 'shopglut' ) : '',
			) ) ),
			'cart'   => $this->opt( 'add_to_cart', 0 ) || $details ? $can_add : false,
		);
		if ( $details ) {
			$row['big']  = (string) wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' );
			$row['full'] = wp_trim_words( $short, 40, '…' );
		}
		return (array) apply_filters( 'shopglut_search_product', $row, $p );
	}

	/** Matching terms of a taxonomy as a group of links. */
	public function term_group( $taxonomy, $label, $q, $number = 3 ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return null;
		}
		$args = array( 'taxonomy' => $taxonomy, 'name__like' => $q, 'number' => $number, 'hide_empty' => true );
		if ( 'product_cat' === $taxonomy ) {
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A term query with the few terms the shop chose to leave out.
			$args['exclude'] = ShopGlut_Search_Engine::with_children( ShopGlut_Search_Engine::csv( $this->opt( 'exclude_cats', '' ) ) );
		}
		$items = array();
		$found = get_terms( $args );
		foreach ( is_wp_error( $found ) ? array() : $found as $t ) {
			$items[] = (array) apply_filters( 'shopglut_search_term_row', array( 'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), 'url' => get_term_link( $t ), 'count' => (int) $t->count ), $t );
		}
		return $items ? array( 'key' => $taxonomy, 'label' => $label, 'items' => $items ) : null;
	}

	/**
	 * Search results.
	 *
	 * @param string $q    Text.
	 * @param array  $args category, page, and what Pro adds.
	 * @return array
	 */
	public function search( $q, $args = array() ) {
		$q     = mb_substr( trim( wp_strip_all_tags( (string) $q ) ), 0, 100 );
		$args  = wp_parse_args( $args, array( 'category' => 0, 'page' => 1 ) );
		$empty = array( 'products' => array(), 'groups' => array(), 'suggestions' => array(), 'corrected' => '', 'all' => '', 'total' => 0, 'more' => false );
		if ( mb_strlen( $q ) < max( 1, (int) $this->opt( 'min_chars', 2 ) ) ) {
			return $empty;
		}
		$key    = 'sg_s_' . md5( wp_json_encode( array( $q, $args, get_option( 'shopglut_search_version' ), self::language(), wp_get_current_user()->roles, get_woocommerce_currency(), WC()->customer ? WC()->customer->get_taxable_address() : '' ) ) );
		$result = $this->opt( 'cache', 1 ) ? get_transient( $key ) : false;
		if ( ! is_array( $result ) ) {
			$result = $this->answer( $q, $args, $empty );
			if ( $this->opt( 'cache', 1 ) ) {
				set_transient( $key, $result, 10 * MINUTE_IN_SECONDS );
			}
		}
		if ( 1 === (int) $args['page'] && $this->opt( 'log', 0 ) && ! $this->by_manager() ) {
			ShopGlut_Search_Report::log( $q, $result['total'] );
		}
		return (array) apply_filters( 'shopglut_search_results', $result, $q, $args );
	}

	/** The live box asks without a login token, so WordPress treats everyone as a visitor; read the login cookie. */
	private function by_manager() {
		$user = get_current_user_id();
		$user = $user ? $user : (int) wp_validate_auth_cookie( '', 'logged_in' );
		return $user && user_can( $user, 'manage_woocommerce' );
	}

	private function answer( $q, $args, $result ) {
		$engine = $this->engine();
		$limit  = max( 1, min( 20, (int) $this->opt( 'limit', 8 ) ) );
		$find   = array( 'limit' => $limit, 'offset' => ( $args['page'] - 1 ) * $limit, 'category' => $args['category'] ) + $args;
		$term   = $this->term( $q );
		$found  = $engine->find( $term, $find );
		if ( ! $found['total'] && $this->opt( 'spelling', 1 ) ) {
			$fixed = $engine->correct( $term );
			if ( '' !== $fixed ) {
				$found = $engine->find( $fixed, $find );
				if ( $found['total'] ) {
					$result['corrected'] = $fixed;
					$term                = $fixed;
				}
			}
		}
		$ids = $this->in_language( (array) apply_filters( 'shopglut_search_ids', $found['ids'], $q, $args ) );
		foreach ( array_slice( $ids, 0, $limit ) as $id ) {
			$p = wc_get_product( $id );
			if ( $p && 'publish' === $p->get_status() && ( $p->is_type( 'variation' ) || in_array( $p->get_catalog_visibility(), array( 'visible', 'search' ), true ) ) ) {
				$result['products'][] = $this->product_row( $p );
			}
		}
		$result['total'] = max( $found['total'], count( $result['products'] ) );
		$result['more']  = $args['page'] * $limit < $found['total'];

		if ( 1 === (int) $args['page'] ) {
			$taxonomies = array(
				'categories' => array( 'product_cat', __( 'Categories', 'shopglut' ), 1 ),
				'tags'       => array( 'product_tag', __( 'Tags', 'shopglut' ), 0 ),
				'brands'     => array( 'product_brand', __( 'Brands', 'shopglut' ), 0 ),
			);
			foreach ( $taxonomies as $setting => $t ) {
				if ( $this->opt( $setting, $t[2] ) ) {
					$result['groups'][] = $this->term_group( $t[0], $t[1], $term );
				}
			}
			foreach ( array_diff( $engine->post_types(), array( 'product' ) ) as $type ) {
				$object = get_post_type_object( $type );
				if ( ! $object || ! $object->public ) {
					continue;
				}
				$posts = $engine->find( $term, array( 'type' => $type, 'limit' => 3, 'orderby' => 'relevance' ) );
				$items = array();
				foreach ( $this->in_language( $posts['ids'] ) as $id ) {
					$items[] = array( 'name' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $id ), 'image' => (string) get_the_post_thumbnail_url( $id, 'thumbnail' ) );
				}
				if ( $items ) {
					$result['groups'][] = array( 'key' => $type, 'label' => $object->labels->name, 'items' => $items );
				}
			}
			$result['groups'] = array_values( array_filter( (array) apply_filters( 'shopglut_search_groups', $result['groups'], $term, $this ) ) );
			if ( $this->opt( 'suggestions', 0 ) ) {
				$result['suggestions'] = $engine->suggest( $q );
			}
		}
		$all           = array( 's' => rawurlencode( $result['corrected'] ? $result['corrected'] : $q ), 'post_type' => 'product' );
		$category      = $args['category'] ? get_term( $args['category'], 'product_cat' ) : null;
		if ( $category && ! is_wp_error( $category ) ) {
			$all['product_cat'] = $category->slug;
		}
		$result['all'] = add_query_arg( $all, home_url( '/' ) );
		return $result;
	}

	private function is_results_page( $query ) {
		return ! is_admin() && $query->is_main_query() && $query->is_search() && 'product' === $query->get( 'post_type' );
	}

	/**
	 * Make the product search results page find what the live box finds.
	 *
	 * @param string   $sql   Search part of the query.
	 * @param WP_Query $query Query.
	 * @return string
	 */
	public function results_page_search( $sql, $query ) {
		if ( ! $this->is_results_page( $query ) || '' === $sql ) {
			return $sql;
		}
		$engine = $this->engine();
		$term   = $this->term( mb_substr( (string) $query->get( 's' ), 0, 100 ) );
		$found  = $engine->find( $term, array( 'limit' => 500 ) );
		if ( ! $found['ids'] && $this->opt( 'spelling', 1 ) ) {
			$fixed = $engine->correct( $term );
			$found = '' !== $fixed ? $engine->find( $fixed, array( 'limit' => 500 ) ) : $found;
		}
		if ( ! $found['ids'] ) {
			// Nothing matches. WordPress' own search would bring back what the settings leave out.
			return $engine->state()['done'] && $engine->words( $term ) ? ' AND 1=0 ' : $sql;
		}
		global $wpdb;
		$query->set( 'shopglut_search_ids', $found['ids'] );
		return " AND {$wpdb->posts}.ID IN (" . implode( ',', array_map( 'intval', $found['ids'] ) ) . ') ';
	}

	/** Best match first, unless the shopper chose another order. */
	public function results_page_order( $orderby, $query ) {
		$ids = $query->get( 'shopglut_search_ids' );
		if ( ! $ids || ( isset( $_GET['orderby'] ) && 'relevance' !== $_GET['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return $orderby;
		}
		global $wpdb;
		return "FIELD({$wpdb->posts}.ID," . implode( ',', array_map( 'intval', $ids ) ) . ')';
	}

	/** The theme passes its own form; ours takes its place. */
	public function theme_form() {
		return $this->form();
	}

	/** Design settings as CSS variables (set ones only; the rest come from the style or the theme). */
	private function vars() {
		$presets = array(
			'soft'  => array( 'radius' => 10, 'shadow' => 'soft', 'field' => 8 ),
			'sharp' => array( 'radius' => 0, 'shadow' => 'none', 'field' => 0 ),
			'pill'  => array( 'radius' => 18, 'shadow' => 'soft', 'field' => 999 ),
			'flat'  => array( 'radius' => 0, 'shadow' => 'none', 'field' => 4 ),
		);
		$shadows = array(
			'none'   => 'none',
			'soft'   => '0 10px 30px rgba(0,0,0,.12)',
			'strong' => '0 18px 50px rgba(0,0,0,.28)',
		);
		$preset = $this->opt( 'preset', 'theme' );
		$p      = $presets[ $preset ] ?? null; // 'theme' = leave corners and shadow to the theme.
		$custom = '' !== trim( (string) $this->opt( 'radius', '' ) );
		$out    = array();
		if ( $p || $custom ) {
			$p      = $p ? $p : $presets['soft'];
			$radius = $custom ? max( 0, min( 40, (int) $this->opt( 'radius', 0 ) ) ) : $p['radius'];
			$out['--sgs-radius'] = $radius . 'px';
			$out['--sgs-field']  = ( $custom ? min( 999, $radius ) : $p['field'] ) . 'px';
		}
		if ( $p || '' !== $this->opt( 'shadow', '' ) ) {
			$out['--sgs-shadow'] = $shadows[ $this->opt( 'shadow', '' ) ] ?? $shadows[ $p['shadow'] ?? 'soft' ];
		}
		$out += array(
			'--sgs-fs'      => max( 11, min( 22, (int) $this->opt( 'font_size', 14 ) ) ) . 'px',
			'--sgs-img'     => max( 24, min( 120, (int) $this->opt( 'image_size', 44 ) ) ) . 'px',
			'--sgs-space'   => max( 4, min( 24, (int) $this->opt( 'row_space', 10 ) ) ) . 'px',
			'--sgs-minw'    => max( 200, min( 800, (int) $this->opt( 'results_min', 340 ) ) ) . 'px',
			'--sgs-maxh'    => max( 200, min( 900, (int) $this->opt( 'results_height', 480 ) ) ) . 'px',
		);
		foreach ( array( 'bg', 'text', 'accent', 'hover', 'mark', 'border', 'input', 'button', 'button_text', 'overlay' ) as $name ) {
			$value = trim( (string) $this->opt( 'color_' . $name, '' ) );
			if ( preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([0-9., %]+\))$/i', $value ) ) {
				$out[ '--sgs-' . str_replace( '_', '-', $name ) ] = $value;
			}
		}
		if ( isset( $out['--sgs-accent'] ) ) {
			$out['--sgs-price'] = $out['--sgs-accent']; // A theme may set a price colour of its own.
		}
		if ( isset( $out['--sgs-accent'] ) && $this->kit()->style() ) {
			// Tints of the template's accent, not of the theme's.
			$out += array(
				'--sgs-hover' => 'color-mix(in srgb,' . $out['--sgs-accent'] . ' 13%,transparent)',
				'--sgs-mark'  => 'color-mix(in srgb,' . $out['--sgs-accent'] . ' 30%,transparent)',
			);
		}
		return $out;
	}

	/** Classes of the search box and the results, from their styles. */
	private function look() {
		$box  = (string) $this->opt( 'box_style', 'split' );
		$rows = (string) $this->opt( 'results_style', 'list' );
		return array(
			'form'    => ( in_array( $box, array( 'joined', 'inside', 'line' ), true ) ? ' sg-box-' . $box : '' ) . ( $this->kit()->style() ? ' sg-skin' : '' ),
			'results' => trim( ( in_array( $rows, array( 'cards', 'compact', 'large' ), true ) ? 'sg-rows-' . $rows . ' ' : '' ) . $this->kit()->classes() ),
		);
	}

	/** The variables as one declaration list. */
	private function style() {
		$out = '';
		foreach ( $this->vars() as $k => $v ) {
			$out .= $k . ':' . $v . ';';
		}
		$width = (int) $this->opt( 'max_width', 0 );
		$out  .= $this->kit()->style();
		return $out . ( $width > 0 ? 'max-width:' . $width . 'px;' : '' );
	}

	/** Variables without the box width, for the whole page. */
	public function style_root() {
		$out = '';
		foreach ( $this->vars() as $k => $v ) {
			$out .= $k . ':' . $v . ';';
		}
		return $out;
	}

	public function assets() {
		wp_enqueue_style( 'sg-search', $this->url . 'assets/search.css', array(), (string) filemtime( __DIR__ . '/assets/search.css' ) );
		// On the page itself, so the theme's own search boxes and the popup follow the Design settings too.
		wp_add_inline_style( 'sg-search', 'html:root{' . $this->style_root() . '}' );
		wp_enqueue_script( 'sg-search', $this->url . 'assets/search.js', array(), (string) filemtime( __DIR__ . '/assets/search.js' ), true );
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		wp_localize_script( 'sg-search', 'sgSearch', $this->script_data() );
	}

	/**
	 * Settings and texts for search.js.
	 *
	 * @return array
	 */
	public function script_data() {
		return (array) apply_filters(
			'shopglut_search_script',
			array(
				'look'      => $this->look()['results'],
				'lookVars'  => $this->kit()->style(),
				'api'       => esc_url_raw( rest_url( 'shopglut/v1/search' ) ),
				'cartUrl'   => esc_url_raw( WC_AJAX::get_endpoint( 'add_to_cart' ) ),
				'products'  => __( 'Products', 'shopglut' ),
				'none'      => $this->opt( 'none_text', '' ) ? $this->opt( 'none_text', '' ) : __( 'No products found', 'shopglut' ),
				/* translators: %s: corrected search. */
				'meant'     => __( 'Showing results for "%s"', 'shopglut' ),
				'all'       => $this->opt( 'all_text', '' ) ? $this->opt( 'all_text', '' ) : __( 'See all results', 'shopglut' ),
				'recent'    => __( 'Your recent searches', 'shopglut' ),
				'suggested' => __( 'Suggested searches', 'shopglut' ),
				'add'       => __( 'Add to cart', 'shopglut' ),
				'added'     => __( 'Added', 'shopglut' ),
				'view'      => __( 'View product', 'shopglut' ),
				'qty'       => __( 'Quantity', 'shopglut' ),
				'keep'      => $this->opt( 'recent', 1 ) ? 5 : '', // Numbers reach the page as text, and "0" would count as on.
				'highlight' => (bool) $this->opt( 'highlight', 1 ),
				'attach'    => (bool) $this->opt( 'theme_boxes', 1 ),
				'addIcon'   => (bool) $this->opt( 'add_icon', 1 ),
				'cartPage'  => esc_url_raw( wc_get_cart_url() ),
				'search'    => __( 'Search', 'shopglut' ),
				'min'       => max( 1, (int) $this->opt( 'min_chars', 2 ) ),
				'home'      => esc_url_raw( home_url( '/' ) ),
				'close'     => __( 'Close', 'shopglut' ),
				'addButton' => (bool) $this->opt( 'add_to_cart', 0 ),
				'details'   => (bool) $this->opt( 'details', 0 ),
				'overlay'   => $this->opt( 'mobile_overlay', 1 ) ? max( 0, (int) $this->opt( 'breakpoint', 768 ) ) : 0,
				'ga'        => (bool) $this->opt( 'analytics', 0 ),
			)
		);
	}

	/** Hidden search box that a theme's search icon opens. */
	public function popup() {
		echo '<div id="sg-search-popup" hidden>' . $this->form( array( 'layout' => 'bar' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- form() escapes its parts.
	}

	/**
	 * Search form with live results.
	 *
	 * @param array $atts placeholder, layout (bar | icon), category (term ID), form (a Pro saved form).
	 * @return string
	 */
	public function form( $atts = array() ) {
		static $n = 0;
		++$n;
		$id   = 'sg-search-' . $n;
		$atts = is_array( $atts ) ? $atts : array();
		$this->assets();
		$layout      = ! empty( $atts['layout'] ) ? $atts['layout'] : $this->opt( 'layout', 'bar' );
		$placeholder = ! empty( $atts['placeholder'] ) ? $atts['placeholder'] : $this->opt( 'placeholder', __( 'Search products…', 'shopglut' ) );
		$class       = 'sg-search woocommerce-product-search' . $this->look()['form'] . ( 'icon' === $layout ? ' sg-is-icon' : '' );

		$html = '<form role="search" method="get" class="' . esc_attr( (string) apply_filters( 'shopglut_search_form_class', $class, $atts ) ) . '" style="' . esc_attr( $this->style() ) . '" action="' . esc_url( home_url( '/' ) ) . '">';
		if ( 'icon' === $layout ) {
			$html .= '<button type="button" class="sg-search-open" aria-label="' . esc_attr__( 'Search', 'shopglut' ) . '" aria-expanded="false"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></button>';
		}
		$html .= '<div class="sg-search-bar">';
		if ( ! empty( $atts['category'] ) ) {
			$term = get_term( absint( $atts['category'] ), 'product_cat' );
			if ( $term && ! is_wp_error( $term ) ) {
				$html .= '<input type="hidden" name="product_cat" data-sg-param="cat" data-sg-value="' . esc_attr( $term->term_id ) . '" value="' . esc_attr( $term->slug ) . '">';
			}
		} elseif ( $this->opt( 'category_select', 0 ) ) {
			$html .= '<select name="product_cat" data-sg-param="cat" aria-label="' . esc_attr__( 'Category', 'shopglut' ) . '"><option value="">' . esc_html__( 'All categories', 'shopglut' ) . '</option>';
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A term query with the few terms the shop chose to leave out.
			$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'exclude' => array_filter( array_map( 'absint', ShopGlut_Search_Engine::csv( $this->opt( 'exclude_cats', '' ) ) ) ) ) );
			foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
				$html .= '<option value="' . esc_attr( $t->slug ) . '" data-sg-value="' . esc_attr( $t->term_id ) . '">' . esc_html( $t->name ) . '</option>';
			}
			$html .= '</select>';
		}
		$html .= '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( 'Search for:', 'shopglut' ) . '</label>';
		$html .= '<span class="sg-search-field"><input type="search" id="' . esc_attr( $id ) . '" class="search-field" name="s" autocomplete="off" placeholder="' . esc_attr( $placeholder ) . '" value="' . esc_attr( get_search_query() ) . '" data-min="' . esc_attr( (int) $this->opt( 'min_chars', 2 ) ) . '" role="combobox" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '-r" aria-autocomplete="list">';
		if ( $this->opt( 'loader', 1 ) ) {
			$html .= '<span class="sg-search-spin" hidden></span>';
		}
		if ( $this->opt( 'clear_button', 1 ) ) {
			$html .= '<button type="button" class="sg-search-clear" aria-label="' . esc_attr__( 'Clear', 'shopglut' ) . '" hidden>&times;</button>';
		}
		$html .= '</span>';
		$html .= (string) apply_filters( 'shopglut_search_form_extra', '', $atts );
		$html .= '<input type="hidden" name="post_type" value="product">';
		if ( $this->opt( 'show_button', 1 ) ) {
			$html .= '<button type="submit">' . esc_html( $this->opt( 'button_text', __( 'Search', 'shopglut' ) ) ) . '</button>';
		}
		return $html . '<button type="button" class="sg-search-close" aria-label="' . esc_attr__( 'Close', 'shopglut' ) . '">&times;</button><div class="sg-search-results" id="' . esc_attr( $id ) . '-r" role="listbox" hidden></div></div></form>';
	}

	/** The open search box with sample results, for the template's demo page. */
	public function demo() {
		$rows = array();
		foreach ( array( 1, 2, 3, 4 ) as $n ) {
			$p      = ShopGlut_Kit::sample( $n );
			$rows[] = array_merge(
				$this->product_row( $p ),
				array( 'url' => '#', 'image' => $this->opt( 'show_image', 1 ) ? ShopGlut_Kit::sample_image( $n ) : '' )
			);
		}
		$groups = $this->opt( 'categories', 1 ) ? array( array( 'label' => __( 'Categories', 'shopglut' ), 'items' => array( array( 'name' => __( 'Lamps', 'shopglut' ), 'url' => '#', 'count' => 8 ) ) ) ) : array();
		$data   = array( 'products' => $rows, 'groups' => $groups, 'suggestions' => array(), 'all' => '#', 'more' => false );
		$html   = $this->form();
		ob_start();
		wp_styles()->do_items( 'sg-search' );
		wp_scripts()->do_items( 'sg-search' );
		$html .= ob_get_clean() . wp_get_inline_script_tag( 'document.addEventListener("DOMContentLoaded",function(){var f=document.querySelector(".sg-search");sgSearch.overlay=0;f.classList.add("sg-open");f.querySelector(".search-field").value="la";f.sgShow(' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ',"la");var a=f.querySelector(".sg-s-products a");if(a){a.classList.add("on")}});' );
		return '<div style="min-height:560px">' . $html . '</div>';
	}
}

return 'ShopGlut_Module_Ajax_Search';
