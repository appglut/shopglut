<?php
/**
 * Shop Filters front end.
 *
 * The active filter panel shows above the products on the shop and product archive pages (classic:
 * woocommerce_before_shop_loop; blocks: before the Product Collection block), or anywhere with
 * [shopglut_filter id="N"]. Choices are sent as URL parameters; WooCommerce's own parameters are used
 * where they exist (min_price / max_price, rating_filter, filter_{attribute} + query_type_{attribute}),
 * the rest (sgf_cat, sgf_tag, sgf_stock, sgf_onsale) are applied to the main product query here.
 *
 * Saved shape: settings[shopg_filter_options_settings][shopglut-filter-settings-main-tab]
 * [shopg-filter-add-new][i][field]; layouts saved up to 2.8.0 have [i][shopg-filter-accordion][shopg-filter-sub-tabbed][field].
 * The Customize screen shows it in sections of its own (ShopGlut_Filters_Fields).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Shop_Filters class.
 */
class ShopGlut_Shop_Filters {

	/** Where a layout keeps the panel: settings[ BOX ][ TAB ]. */
	const BOX = 'shopg_filter_options_settings';
	const TAB = 'shopglut-filter-settings-main-tab';

	/**
	 * Module URL.
	 *
	 * @var string
	 */
	private $url;

	/**
	 * Whether the panel was printed on this page.
	 *
	 * @var bool
	 */
	private $printed = false;

	/**
	 * Whether a sidebar wrapper is open around the products.
	 *
	 * @var bool
	 */
	private $open = false;

	/**
	 * Constructor.
	 *
	 * @param string $url Module URL.
	 */
	public function __construct( $url ) {
		$this->url = $url;
		add_action( 'pre_get_posts', array( $this, 'filter_query' ), 20 );
		add_filter( 'wp_robots', array( $this, 'robots' ) );
		add_action( 'woocommerce_before_shop_loop', array( $this, 'classic_panel' ), 5 );
		add_action( 'woocommerce_no_products_found', array( $this, 'classic_panel' ), 5 );
		add_action( 'woocommerce_after_shop_loop', array( $this, 'close_sidebar' ), 100 );
		add_action( 'woocommerce_no_products_found', array( $this, 'close_sidebar' ), 100 );
		add_filter( 'loop_shop_columns', array( $this, 'columns' ), 100 );
		add_filter( 'render_block_woocommerce/product-collection', array( $this, 'block_panel' ), 10, 2 );
		add_shortcode( 'shopglut_filter', array( $this, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 30 );
		add_filter( 'posts_search', array( $this, 'sku_search' ), 20, 2 );
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------- */

	/**
	 * The filter panel layout for this page. On a demo, the one being looked at.
	 *
	 * @return array|null
	 */
	private static function layout() {
		$preview = ShopGlut_Filters_Preview::layout();
		return $preview ? $preview : shopglut_get_active_layout( 'shop-filters' );
	}

	/**
	 * Settings of the panel.
	 *
	 * @param array $layout Layout.
	 * @return array
	 */
	public static function settings( $layout ) {
		$s = $layout['settings'][ self::BOX ][ self::TAB ] ?? array();
		return is_array( $s ) ? $s : array();
	}

	/**
	 * Filters of the panel (flat field arrays).
	 *
	 * @param array $layout Layout.
	 * @return array
	 */
	private static function items( $layout ) {
		$s   = self::settings( $layout );
		$out = array();
		foreach ( (array) ( $s['shopg-filter-add-new'] ?? array() ) as $row ) {
			$item = $row['shopg-filter-accordion']['shopg-filter-sub-tabbed'] ?? $row;
			// Each filter has its own switch; a filter saved before the switch existed is on.
			if ( is_array( $item ) && ! empty( $item['filter-type'] ) && ( ! isset( $item['filter-enabled'] ) || $item['filter-enabled'] ) ) {
				$out[] = $item;
			}
		}
		return $out;
	}

	/**
	 * Whether the panel shows on this page ("Show on").
	 *
	 * @param array $layout Layout.
	 * @return bool
	 */
	private static function shows_here( $layout ) {
		if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
			return false;
		}
		$where = (string) ( self::settings( $layout )['sgf-show-on'] ?? '' );
		return '' === $where || ( 'shop' === $where ) === is_shop();
	}

	/* ---------------------------------------------------------------------
	 * Query
	 * ------------------------------------------------------------------- */

	/**
	 * Comma list from the URL.
	 *
	 * @param string $key Parameter.
	 * @return string[]
	 */
	private static function param_list( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public filter parameters.
		$raw = isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		return array_values( array_filter( array_map( 'sanitize_title', explode( ',', $raw ) ) ) );
	}

	/** The typed search of the search box filter. */
	public static function search_text() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public filter parameters.
		return isset( $_GET['sgf_s'] ) ? substr( sanitize_text_field( wp_unslash( $_GET['sgf_s'] ) ), 0, 100 ) : '';
	}

	/** Whether the address carries a filter choice. */
	public static function filtered() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		foreach ( array_keys( $_GET ) as $key ) {
			if ( 0 === strpos( (string) $key, 'sgf_' ) || 0 === strpos( (string) $key, 'filter_' ) || in_array( $key, array( 'min_price', 'max_price', 'rating_filter' ), true ) ) {
				return true;
			}
		}
		return false;
	}

	public function robots( $robots ) {
		if ( shopglut_get_module_setting( 'shop-filters', 'noindex', 1 ) && function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) && self::filtered() ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/**
	 * Apply sgf_* parameters to the main product query.
	 *
	 * @param WP_Query $q Query.
	 * @return void
	 */
	public function filter_query( $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! ( $q->is_post_type_archive( 'product' ) || $q->is_tax( get_object_taxonomies( 'product' ) ) ) ) {
			return;
		}
		$tax = (array) $q->get( 'tax_query' );
		foreach ( array( 'sgf_cat' => 'product_cat', 'sgf_tag' => 'product_tag', 'sgf_brand' => 'product_brand' ) as $param => $taxonomy ) {
			$terms = taxonomy_exists( $taxonomy ) ? self::param_list( $param ) : array();
			if ( $terms ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$and   = isset( $_GET[ $param . '_type' ] ) && 'and' === $_GET[ $param . '_type' ];
				$tax[] = array(
					'taxonomy' => $taxonomy,
					'field'    => 'slug',
					'terms'    => $terms,
					'operator' => $and ? 'AND' : 'IN',
				);
			}
		}
		if ( count( $tax ) > 0 ) {
			$q->set( 'tax_query', $tax );
		}
		foreach ( self::extra_taxonomies() as $name => $label ) {
			$terms = self::param_list( 'sgf_tx_' . $name );
			if ( $terms ) {
				$tax   = (array) $q->get( 'tax_query' );
				$tax[] = array( 'taxonomy' => $name, 'field' => 'slug', 'terms' => $terms );
				$q->set( 'tax_query', $tax );
			}
		}
		$search = self::search_text();
		if ( '' !== $search ) {
			$q->set( 's', $search );
		}
		/**
		 * Apply more filters to the product query.
		 *
		 * @param WP_Query $q Query.
		 */
		do_action( 'shopglut_filter_query', $q );
		$stock = array_intersect( self::param_list( 'sgf_stock' ), array( 'instock', 'outofstock', 'onbackorder' ) );
		if ( $stock ) {
			$meta   = (array) $q->get( 'meta_query' );
			$meta[] = array(
				'key'     => '_stock_status',
				'value'   => array_values( $stock ),
				'compare' => 'IN',
			);
			$q->set( 'meta_query', $meta );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['sgf_onsale'] ) ) {
			$ids = wc_get_product_ids_on_sale();
			$in  = (array) $q->get( 'post__in' );
			$q->set( 'post__in', $in ? array_intersect( $in, $ids ) : ( $ids ? $ids : array( 0 ) ) );
		}
	}

	private static function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'shop-filters', $key, $default );
	}

	/** Public product taxonomies other than the ones with their own filter type. */
	public static function extra_taxonomies() {
		$out = array();
		foreach ( get_object_taxonomies( 'product', 'objects' ) as $name => $tax ) {
			if ( $tax->public && ! in_array( $name, array( 'product_cat', 'product_tag', 'product_brand', 'product_shipping_class' ), true ) && ! taxonomy_is_product_attribute( $name ) ) {
				$out[ $name ] = $tax->labels->singular_name;
			}
		}
		return $out;
	}

	/** The search box also finds products by SKU (also a variation's). */
	public function sku_search( $search, $q ) {
		global $wpdb;
		$text = self::search_text();
		if ( '' === $text || '' === $search || ! $q->is_main_query() || is_admin() || ! self::opt( 'sku', 0 ) ) {
			return $search;
		}
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT IF(p.post_parent > 0, p.post_parent, p.ID) FROM {$wpdb->wc_product_meta_lookup} l JOIN {$wpdb->posts} p ON p.ID = l.product_id WHERE l.sku LIKE %s LIMIT 500", '%' . $wpdb->esc_like( $text ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $ids ) {
			return $search;
		}
		// $search starts with " AND "; either it or the SKU match.
		return ' AND (1=1 ' . $search . " OR {$wpdb->posts}.ID IN (" . implode( ',', array_map( 'absint', $ids ) ) . ') AND ' . $wpdb->posts . ".post_type = 'product')";
	}

	/**
	 * How many of the products now listed carry each term of a taxonomy (a parent counts its children's).
	 *
	 * @return array|null term ID => count; null when it cannot be worked out.
	 */
	private function live_counts( $taxonomy ) {
		global $wpdb, $wp_query;
		if ( ! self::filtered() || empty( $wp_query->request ) || ! $wp_query->is_main_query() ) {
			return null;
		}
		$sql = preg_replace( array( '/\s+LIMIT\s+\d+(\s*,\s*\d+)?\s*$/i', '/SQL_CALC_FOUND_ROWS/i' ), '', $wp_query->request );
		// Kept until a product changes, at most ten minutes.
		$cache = 'sgf_c_' . md5( $taxonomy . $wpdb->remove_placeholder_escape( $sql ) . WC_Cache_Helper::get_transient_version( 'product' ) );
		$saved = get_transient( $cache );
		if ( is_array( $saved ) ) {
			return $saved;
		}
		// phpcs:ignore WordPress.DB -- WordPress's own prepared main query without its LIMIT.
		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB -- WordPress's own prepared main query.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT tr.object_id, tt.term_id FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = %s WHERE tr.object_id IN (SELECT x.ID FROM (", $taxonomy ) . $sql . ') AS x) LIMIT 50000' );
		if ( $wpdb->last_error ) {
			return null;
		}
		$seen = array();
		foreach ( $rows as $row ) {
			foreach ( array_merge( array( (int) $row->term_id ), get_ancestors( (int) $row->term_id, $taxonomy, 'taxonomy' ) ) as $term_id ) {
				$seen[ $term_id ][ $row->object_id ] = true;
			}
		}
		$counts = array_map( 'count', $seen );
		set_transient( $cache, $counts, 10 * MINUTE_IN_SECONDS );
		return $counts;
	}

	/* ---------------------------------------------------------------------
	 * Output
	 * ------------------------------------------------------------------- */

	/**
	 * Classic themes: above the products.
	 *
	 * @return void
	 */
	public function classic_panel() {
		$layout = self::layout();
		if ( ! $this->printed && ! is_active_widget( false, false, 'shopglut_filters', true ) && ! ShopGlut_Slots::held( 'shop-filters' ) && shopglut_classic_hooks() && $layout && self::shows_here( $layout ) ) {
			$panel = $this->panel( $layout );
			if ( $panel && 'top' !== self::position( $layout ) ) {
				// Closed after the products and their page numbers.
				echo $this->sidebar_start( $layout, $panel ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
				$this->open = true;
				return;
			}
			echo $panel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in panel().
		}
	}

	/** Close the sidebar wrapper. */
	public function close_sidebar() {
		if ( $this->open ) {
			$this->open = false;
			echo '</div></div>';
		}
	}

	/**
	 * Where the panel goes: top, left or right. A drawer has only a button, so it stays on top.
	 *
	 * @param array $layout Layout.
	 * @return string
	 */
	private static function position( $layout ) {
		$position = (string) ( self::settings( $layout )['filter-position'] ?? 'top' );
		if ( ShopGlut_Filters_Templates::is_drawer( ShopGlut_Filters_Templates::number( $layout['template'] ?? '' ) ) ) {
			return 'top';
		}
		return in_array( $position, array( 'left', 'right' ), true ) ? $position : 'top';
	}

	/** The sidebar with the panel, and the open column for the products. */
	private function sidebar_start( $layout, $panel ) {
		/**
		 * Class and CSS of the sidebar wrapper.
		 *
		 * @param array $atts     class, style.
		 * @param array $settings Layout settings.
		 */
		$atts = (array) apply_filters( 'shopglut_filter_sidebar', array( 'class' => 'sgf-layout sgf-pos-' . self::position( $layout ), 'style' => '' ), self::settings( $layout ) );
		return '<div class="' . esc_attr( $atts['class'] ) . '" style="' . esc_attr( $atts['style'] ) . '"><div class="sgf-side">' . $panel . '</div><div class="sgf-results">';
	}

	/**
	 * A panel with a list of products, as the layout places them.
	 *
	 * @param array  $layout Layout.
	 * @param string $list   Escaped HTML of the products.
	 * @return string
	 */
	public function beside( $layout, $list ) {
		$panel = $this->panel( $layout );
		return $panel && 'top' !== self::position( $layout ) ? $this->sidebar_start( $layout, $panel ) . $list . '</div></div>' : $panel . $list;
	}

	/** Fewer products in a row beside a sidebar. */
	public function columns( $columns ) {
		$layout = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ? self::layout() : null;
		return $layout && 'top' !== self::position( $layout ) && ! ShopGlut_Slots::held( 'shop-filters' ) ? min( 3, (int) $columns ) : $columns;
	}

	/**
	 * Block themes: before the shop's Product Collection block.
	 *
	 * @param string $html  Block HTML.
	 * @param array  $block Block.
	 * @return string
	 */
	public function block_panel( $html, $block ) {
		if ( $this->printed || ShopGlut_Slots::held( 'shop-filters' ) || empty( $block['attrs']['query']['inherit'] ) ) {
			return $html;
		}
		$layout = self::layout();
		if ( ! $layout || ! self::shows_here( $layout ) ) {
			return $html;
		}
		return $this->beside( $layout, $html );
	}

	/**
	 * Whether a filter set with filters shows on this page.
	 *
	 * @return bool
	 */
	public function ready() {
		$layout = self::layout();
		return $layout && self::shows_here( $layout ) && self::items( $layout );
	}

	/**
	 * The panel of this page, for the filter place of a page design.
	 *
	 * @return string
	 */
	public function design_panel() {
		return $this->ready() ? $this->panel( self::layout() ) : '';
	}

	/**
	 * [shopglut_filter id="N"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts   = shortcode_atts( array( 'id' => 0 ), $atts );
		$layout = $atts['id'] ? ShopGlut_Layouts::get( absint( $atts['id'] ) ) : self::layout();
		return ( $layout && 'shop-filters' === $layout['module'] ) ? $this->panel( $layout ) : '';
	}

	/**
	 * Base URL of the results (the current shop / archive page, without paging and our parameters).
	 *
	 * @return string
	 */
	private static function base_url() {
		if ( is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'shopglut_filtered_products' ) ) {
			return get_permalink( get_queried_object_id() );
		}
		if ( is_product_taxonomy() ) {
			$url = get_term_link( get_queried_object() );
		} else {
			$url = wc_get_page_permalink( 'shop' );
		}
		return add_query_arg( ShopGlut_Filters_Preview::args(), is_wp_error( $url ) ? home_url( '/' ) : $url );
	}

	/**
	 * The panel.
	 *
	 * @param array $layout Layout.
	 * @return string
	 */
	public function panel( $layout ) {
		$this->printed = true;
		wp_enqueue_style( 'shopglut-filters' );
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_script( 'shopglut-filters' );
		wp_enqueue_script( 'shopglut-filters-extras' );
		$items = self::items( $layout );
		if ( ! $items ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- keep the sort order.
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
		$settings = self::settings( $layout );
		$number   = ShopGlut_Filters_Templates::number( $layout['template'] ?? '' );
		$css      = ShopGlut_Filters_Templates::css( $number );
		$class    = 'shopglut-filters' . ( self::opt( 'drawer', 0 ) ? ' sgf-drawer' : '' ) . ShopGlut_Filters_Templates::form_class( $number );
		$apply    = trim( (string) ( $settings['filter-apply-button-text'] ?? '' ) );
		$reset    = trim( (string) ( $settings['filter-reset-button-text'] ?? '' ) );
		$heading  = trim( (string) ( $settings['sgf-heading'] ?? '' ) );
		ob_start();
		if ( $css ) {
			echo '<style>' . wp_strip_all_tags( $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- our own style sheet.
		}
		?>
		<form class="<?php echo esc_attr( (string) apply_filters( 'shopglut_filter_form_class', $class ) ); ?>" style="<?php echo esc_attr( self::style_vars( (array) ( $settings['sgf-style'] ?? array() ) ) ); ?>" method="get" action="<?php echo esc_url( self::base_url() ); ?>" data-layout="<?php echo esc_attr( $layout['id'] ); ?>">
			<div class="sgf-head">
				<button type="button" class="sgf-toggle" aria-expanded="true"><?php echo shopglut_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html( $heading ? $heading : __( 'Filters', 'shopglut' ) ); ?></button>
				<?php echo $this->active_chips(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			</div>
			<div class="sgf-groups">
				<?php
				foreach ( $items as $i => $item ) {
					echo $this->group( $item, $i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
				}
				?>
			</div>
			<?php if ( $orderby && ! in_array( 'product-orderby', wp_list_pluck( $items, 'filter-type' ), true ) ) : ?>
				<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>">
			<?php endif; ?>
			<div class="sgf-actions">
				<button type="submit" class="sgf-apply wp-element-button"><?php echo esc_html( $apply ? $apply : __( 'Apply filters', 'shopglut' ) ); ?></button>
				<a class="sgf-reset" href="<?php echo esc_url( self::base_url() ); ?>"><?php echo esc_html( $reset ? $reset : __( 'Reset', 'shopglut' ) ); ?></a>
			</div>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/** A hex color, or ''. */
	private static function color( $value ) {
		return preg_match( '/^#[0-9a-fA-F]{3,8}$/', (string) $value ) ? (string) $value : '';
	}

	/** CSS variables of the layout's own colors. */
	private static function style_vars( $style ) {
		$out = '';
		foreach ( array( 'accent' => 'accent', 'panel' => 'panel', 'card' => 'bg', 'text' => 'fg' ) as $key => $var ) {
			$color = self::color( $style[ $key ] ?? '' );
			if ( $color ) {
				$out .= '--sgf-' . $var . ':' . $color . ';';
				if ( 'accent' === $key ) {
					$out .= '--sgf-on:' . ShopGlut_Filters_Templates::text_on( $color ) . ';';
				}
			}
		}
		if ( isset( $style['radius'] ) && is_numeric( $style['radius'] ) ) {
			$out .= '--sgf-radius:' . min( 60, absint( $style['radius'] ) ) . 'px;';
		}
		if ( ! empty( $style['size'] ) && is_numeric( $style['size'] ) ) {
			$out .= 'font-size:' . min( 24, max( 10, absint( $style['size'] ) ) ) . 'px;';
		}
		return $out;
	}

	/**
	 * Chips for the filters in use.
	 *
	 * @return string
	 */
	private function active_chips() {
		$chips = array();
		$base  = remove_query_arg( 'paged' );
		$taxonomies = array( 'sgf_cat' => 'product_cat', 'sgf_tag' => 'product_tag', 'sgf_brand' => 'product_brand' );
		foreach ( self::extra_taxonomies() as $name => $label ) {
			$taxonomies[ 'sgf_tx_' . $name ] = $name;
		}
		foreach ( $taxonomies as $param => $taxonomy ) {
			foreach ( self::param_list( $param ) as $slug ) {
				$term = get_term_by( 'slug', $slug, $taxonomy );
				if ( $term ) {
					$rest    = array_diff( self::param_list( $param ), array( $slug ) );
					$chips[] = array( $term->name, $rest ? add_query_arg( $param, implode( ',', $rest ), $base ) : remove_query_arg( $param, $base ) );
				}
			}
		}
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			$param = 'filter_' . wc_attribute_taxonomy_slug( $taxonomy );
			foreach ( self::param_list( $param ) as $slug ) {
				$term = get_term_by( 'slug', $slug, $taxonomy );
				if ( $term ) {
					$rest    = array_diff( self::param_list( $param ), array( $slug ) );
					$chips[] = array( $term->name, $rest ? add_query_arg( $param, implode( ',', $rest ), $base ) : remove_query_arg( array( $param, 'query_type_' . wc_attribute_taxonomy_slug( $taxonomy ) ), $base ) );
				}
			}
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['min_price'] ) || isset( $_GET['max_price'] ) ) {
			$min     = isset( $_GET['min_price'] ) ? (float) $_GET['min_price'] : 0;
			$max     = isset( $_GET['max_price'] ) ? (float) $_GET['max_price'] : 0;
			$chips[] = array( wp_strip_all_tags( wc_price( $min ) ) . ( $max ? ' – ' . wp_strip_all_tags( wc_price( $max ) ) : '+' ), remove_query_arg( array( 'min_price', 'max_price' ), $base ) );
		}
		if ( ! empty( $_GET['rating_filter'] ) ) {
			/* translators: %s: rating */
			$chips[] = array( sprintf( __( 'Rated %s+', 'shopglut' ), min( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['rating_filter'] ) ) ) ) ) ), remove_query_arg( 'rating_filter', $base ) );
		}
		if ( ! empty( $_GET['sgf_onsale'] ) ) {
			$chips[] = array( __( 'On sale', 'shopglut' ), remove_query_arg( 'sgf_onsale', $base ) );
		}
		// phpcs:enable
		$names = array(
			'instock'     => __( 'In stock', 'shopglut' ),
			'onbackorder' => __( 'On backorder', 'shopglut' ),
			'outofstock'  => __( 'Out of stock', 'shopglut' ),
		);
		foreach ( self::param_list( 'sgf_stock' ) as $s ) {
			if ( isset( $names[ $s ] ) ) {
				$rest    = array_diff( self::param_list( 'sgf_stock' ), array( $s ) );
				$chips[] = array( $names[ $s ], $rest ? add_query_arg( 'sgf_stock', implode( ',', $rest ), $base ) : remove_query_arg( 'sgf_stock', $base ) );
			}
		}
		if ( ! $chips ) {
			return '';
		}
		$html = '<div class="sgf-chips">';
		foreach ( $chips as $chip ) {
			/* translators: %s: filter value */
			$html .= '<a class="sgf-chip" href="' . esc_url( $chip[1] ) . '" aria-label="' . esc_attr( sprintf( __( 'Remove filter: %s', 'shopglut' ), $chip[0] ) ) . '">' . esc_html( $chip[0] ) . ' ' . shopglut_icon( 'times' ) . '</a>';
		}
		return $html . '</div>';
	}

	/**
	 * One filter group.
	 *
	 * @param array $item Filter settings.
	 * @param int   $i    Index.
	 * @return string
	 */
	private function group( $item, $i ) {
		$type  = (string) $item['filter-type'];
		$title = trim( (string) ( $item['accordion-title'] ?? '' ) );
		if ( '' === $title ) {
			$title = self::default_title( $type );
		} else {
			// Own titles can be translated with WPML or Polylang.
			do_action( 'wpml_register_single_string', 'shopglut', 'filter: ' . $title, $title );
			if ( function_exists( 'pll_register_string' ) ) {
				pll_register_string( 'filter: ' . $title, $title, 'ShopGlut' );
				$title = pll__( $title );
			}
			$title = (string) apply_filters( 'wpml_translate_single_string', $title, 'shopglut', 'filter: ' . $title );
		}
		$body = $this->group_body( $item, $type );
		if ( '' === $body ) {
			return '';
		}
		$collapsed = ! empty( $item['filter-collapsed'] );
		$style     = '';
		$bg        = (string) ( $item['filter-content-bg-color'] ?? '' );
		$fg        = (string) ( $item['filter-content-font-color'] ?? '' );
		if ( preg_match( '/^#[0-9a-fA-F]{3,8}$/', $bg ) ) {
			$style .= '--sgf-bg:' . $bg . ';';
		}
		if ( preg_match( '/^#[0-9a-fA-F]{3,8}$/', $fg ) ) {
			$style .= '--sgf-fg:' . $fg . ';';
		}
		$accent = self::color( $item['filter-accent'] ?? '' );
		if ( $accent ) {
			$style .= '--sgf-accent:' . $accent . ';';
			$style .= '--sgf-on:' . ShopGlut_Filters_Templates::text_on( $accent ) . ';';
		}
		$limit = absint( $item['filter-term-limit'] ?? 0 );
		$id    = 'sgf-g-' . $i;
		$html = '<div class="sgf-group sgf-type-' . esc_attr( sanitize_html_class( $type ) ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . ( $limit ? ' data-limit="' . $limit . '"' : '' ) . '>';
		if ( ! isset( $item['filter-show-title'] ) || $item['filter-show-title'] ) {
			$html .= '<button type="button" class="sgf-title" aria-expanded="' . ( $collapsed ? 'false' : 'true' ) . '" aria-controls="' . esc_attr( $id ) . '">' . ( empty( $item['filter-icon'] ) ? '' : '<span class="dashicons ' . esc_attr( sanitize_html_class( $item['filter-icon'] ) ) . '" aria-hidden="true"></span> ' ) . esc_html( $title ) . shopglut_icon( 'chevron-down' ) . '</button>';
		}
		$html .= '<div class="sgf-body" id="' . esc_attr( $id ) . '"' . ( $collapsed ? ' hidden' : '' ) . '>' . $body . '</div></div>';
		return $html;
	}

	/**
	 * Title of a filter type.
	 *
	 * @param string $type Type.
	 * @return string
	 */
	private static function default_title( $type ) {
		$titles = array(
			'product-categories' => __( 'Categories', 'shopglut' ),
			'product-tags'       => __( 'Tags', 'shopglut' ),
			'product-price'      => __( 'Price', 'shopglut' ),
			'product-rating'     => __( 'Rating', 'shopglut' ),
			'product-stock'      => __( 'Availability', 'shopglut' ),
			'product-onsale'     => __( 'Deals', 'shopglut' ),
			'product-brand'      => __( 'Brands', 'shopglut' ),
			'product-search'     => __( 'Search', 'shopglut' ),
			'product-orderby'    => __( 'Sort by', 'shopglut' ),
		);
		if ( isset( $titles[ $type ] ) ) {
			return $titles[ $type ];
		}
		if ( 0 === strpos( $type, 'tax-' ) ) {
			return self::extra_taxonomies()[ substr( $type, 4 ) ] ?? $type;
		}
		return taxonomy_exists( $type ) ? wc_attribute_label( $type ) : $type;
	}

	/**
	 * Where a filter of terms keeps its settings; empty for the other types.
	 *
	 * @param string $type Filter type.
	 * @return array taxonomy, param (address), design, mode (all, include, exclude), include, exclude.
	 */
	public static function term_keys( $type ) {
		$known = array( 'product-categories' => array( 'product_cat', 'sgf_cat', 'category' ), 'product-tags' => array( 'product_tag', 'sgf_tag', 'tag' ), 'product-brand' => array( 'product_brand', 'sgf_brand', 'product_brand' ) );
		$look  = 'filter-term-appearance';
		if ( isset( $known[ $type ] ) ) {
			list( $taxonomy, $param, $name ) = $known[ $type ];
		} elseif ( 0 === strpos( $type, 'tax-' ) ) {
			$taxonomy = substr( $type, 4 );
			$name     = $taxonomy;
			$param    = 'sgf_tx_' . $taxonomy;
			if ( ! isset( self::extra_taxonomies()[ $taxonomy ] ) ) {
				return array();
			}
		} elseif ( taxonomy_is_product_attribute( $type ) ) {
			$taxonomy = $type;
			$name     = $type;
			$param    = 'filter_' . wc_attribute_taxonomy_slug( $type );
			$look     = 'filter-' . $type . '-appearance';
		} else {
			return array();
		}
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}
		return array( 'taxonomy' => $taxonomy, 'param' => $param, 'design' => $look, 'mode' => 'filter-' . $name . '-exclude-include-button', 'include' => 'shopg-filter-include-' . $name, 'exclude' => 'shopg-filter-exclude-' . $name ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A key of our own data, not a post query.
	}

	/**
	 * Inside of a filter group.
	 *
	 * @param array  $item Filter settings.
	 * @param string $type Type.
	 * @return string
	 */
	private function group_body( $item, $type ) {
		$keys = self::term_keys( $type );
		if ( $keys ) {
			return $this->terms_body( $item, $keys['taxonomy'], $keys['param'], (string) ( $item[ $keys['design'] ] ?? 'check-list' ), ! empty( $item['show-count'] ), (string) ( $item[ $keys['mode'] ] ?? 'all' ), (array) ( $item[ $keys['include'] ] ?? array() ), (array) ( $item[ $keys['exclude'] ] ?? array() ) );
		}
		switch ( $type ) {
			case 'product-price':
				return $this->price_body( $item );
			case 'product-rating':
				return $this->rating_body( $item );
			case 'product-stock':
				return $this->stock_body( $item );
			case 'product-search':
				$hint = trim( (string) ( $item['filter-search-placeholder'] ?? '' ) );
				$hint = $hint ? $hint : __( 'Search these products', 'shopglut' );
				return '<input type="search" class="sgf-search" name="sgf_s" value="' . esc_attr( self::search_text() ) . '" placeholder="' . esc_attr( $hint ) . '" aria-label="' . esc_attr__( 'Search these products', 'shopglut' ) . '" style="width:100%">';
			case 'product-orderby':
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$now  = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
				$look = (string) ( $item['filter-orderby-appearance'] ?? 'radio' );
				$html = '<div class="sgf-terms sgf-d-' . esc_attr( $look ) . '">';
				$all  = array( 'popularity' => __( 'Popularity', 'shopglut' ), 'rating' => __( 'Average rating', 'shopglut' ), 'date' => __( 'Newest', 'shopglut' ), 'price' => __( 'Price: low to high', 'shopglut' ), 'price-desc' => __( 'Price: high to low', 'shopglut' ) );
				$keep = array_intersect_key( $all, array_flip( array_filter( (array) ( $item['filter-orderby-options'] ?? array() ), 'is_string' ) ) );
				if ( 'dropdown' === $look ) {
					$html .= '<select class="sgf-select" name="orderby" aria-label="' . esc_attr__( 'Sort by', 'shopglut' ) . '"><option value="">' . esc_html__( 'Default sorting', 'shopglut' ) . '</option>';
					foreach ( $keep ? $keep : $all as $key => $label ) {
						$html .= '<option value="' . esc_attr( $key ) . '"' . selected( $now, $key, false ) . '>' . esc_html( $label ) . '</option>';
					}
					return $html . '</select></div>';
				}
				foreach ( $keep ? $keep : $all as $key => $label ) {
					$html .= '<label class="sgf-opt' . ( $now === $key ? ' is-on' : '' ) . '"><input type="radio" name="orderby" value="' . esc_attr( $key ) . '"' . checked( $now, $key, false ) . '> <span class="sgf-name">' . esc_html( $label ) . '</span></label>';
				}
				return $html . '</div>';
			case 'product-onsale':
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$on = ! empty( $_GET['sgf_onsale'] );
				return '<div class="sgf-terms sgf-d-' . esc_attr( (string) ( $item['filter-onsale-appearance'] ?? 'check-list' ) ) . '"><label class="sgf-opt' . ( $on ? ' is-on' : '' ) . '"><input type="checkbox" name="sgf_onsale" value="1"' . checked( $on, true, false ) . '> <span class="sgf-name">' . esc_html( trim( (string) ( $item['filter-onsale-label'] ?? '' ) ) ?: __( 'On sale only', 'shopglut' ) ) . '</span></label></div>';
		}
		/**
		 * The inside of a filter type added by an extension.
		 *
		 * @param string $html Escaped HTML.
		 * @param array  $item Filter settings.
		 * @param string $type Type.
		 */
		return (string) apply_filters( 'shopglut_filter_group_body', '', $item, $type );
	}

	/**
	 * Term choices (categories, tags, attributes).
	 *
	 * @param array  $item     Filter settings.
	 * @param string $taxonomy Taxonomy.
	 * @param string $param    URL parameter.
	 * @param string $design   check-list | radio | dropdown | button | grid | cloud | color | image.
	 * @param bool   $count    Show counts.
	 * @param string $mode     all | include | exclude.
	 * @param array  $include  Term IDs to show.
	 * @param array  $exclude  Term IDs to hide.
	 * @return string
	 */
	private function terms_body( $item, $taxonomy, $param, $design, $count, $mode, $include, $exclude ) {
		$args = array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
		);
		if ( 'include' === $mode && $include ) {
			$args['include'] = array_map( 'absint', $include );
		} elseif ( 'exclude' === $mode && $exclude ) {
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A term query with the few terms the shop chose to leave out.
			$args['exclude'] = array_map( 'absint', $exclude );
		}
		if ( 'product_cat' === $taxonomy ) {
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A term query with the few terms the shop chose to leave out.
			$args['exclude']   = array_merge( (array) ( $args['exclude'] ?? array() ), array( (int) get_option( 'default_product_cat' ) ) );
			$args['orderby']   = 'name';
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || ! $terms ) {
			return '';
		}
		$chosen    = self::param_list( $param );
		// A group with its own choice keeps the full numbers, so more can still be picked.
		$live = self::opt( 'live_counts', 0 ) && ! $chosen ? $this->live_counts( $taxonomy ) : null;
		if ( null !== $live ) {
			foreach ( $terms as $i => $term ) {
				$terms[ $i ]        = clone $term;
				$terms[ $i ]->count = (int) ( $live[ $term->term_id ] ?? 0 );
			}
			$terms = array_values( $terms );
			if ( self::opt( 'hide_empty', 1 ) ) {
				$terms = array_filter( $terms, static function ( $t ) {
					return $t->count > 0;
				} );
			}
			if ( ! $terms ) {
				return '';
			}
		}
		/** The choices of a taxonomy filter, in the order shown. */
		$terms     = (array) apply_filters( 'shopglut_filter_terms', array_values( $terms ), $taxonomy );
		$order     = (string) ( $item['filter-term-order'] ?? '' );
		if ( 'name' === $order ) {
			usort( $terms, static function ( $a, $b ) {
				return strnatcasecmp( $a->name, $b->name );
			} );
		} elseif ( 'count' === $order ) {
			usort( $terms, static function ( $a, $b ) {
				return $b->count - $a->count;
			} );
		}
		$is_attr   = 0 === strpos( $param, 'filter_' );
		$query_key = $is_attr ? 'query_type_' . substr( $param, 7 ) : $param . '_type';
		$qtype     = ( 'and' === ( $item['filter-query-type'] ?? 'or' ) ) ? 'and' : 'or';
		$colors    = (array) ( $item[ 'filter-product-' . $taxonomy . '-color' ] ?? array() );
		$images    = (array) ( $item[ 'filter-product-' . $taxonomy . '-images' ] ?? array() );
		$single    = in_array( $design, array( 'radio', 'dropdown' ), true );
		$design    = isset( ShopGlut_Filters_Appearance::choices( 'term' )[ $design ] ) ? $design : 'check-list';
		$is_color  = in_array( $design, ShopGlut_Filters_Appearance::COLOR, true );
		$is_image  = in_array( $design, ShopGlut_Filters_Appearance::IMAGE, true );

		$html = '<div class="sgf-terms sgf-d-' . esc_attr( $design ) . ( $is_color ? ' sgf-k-color' : '' ) . ( $is_image ? ' sgf-k-image' : '' ) . '" data-param="' . esc_attr( $param ) . '"' . ( $single ? ' data-single="1"' : '' ) . '>';
		if ( 'dropdown' === $design ) {
			$html .= '<select class="sgf-select" aria-label="' . esc_attr( self::default_title( $taxonomy ) ) . '"><option value="">' . esc_html__( 'Any', 'shopglut' ) . '</option>';
			foreach ( $terms as $term ) {
				$html .= '<option value="' . esc_attr( $term->slug ) . '"' . selected( in_array( $term->slug, $chosen, true ), true, false ) . '>' . esc_html( $term->name ) . ( $count ? ' (' . (int) $term->count . ')' : '' ) . '</option>';
			}
			$html .= '</select>';
		} else {
			$input = 'radio' === $design ? 'radio' : 'checkbox';
			if ( 'multi' === $design ) {
				$picked = array();
				foreach ( $terms as $term ) {
					if ( in_array( $term->slug, $chosen, true ) ) {
						$picked[] = $term->name;
					}
				}
				$html .= '<details class="sgf-multi"><summary>' . esc_html( $picked ? implode( ', ', $picked ) : __( 'Any', 'shopglut' ) ) . '</summary><div class="sgf-multi-list">';
			}
			foreach ( $terms as $term ) {
				$on     = in_array( $term->slug, $chosen, true );
				$swatch = '';
				if ( $is_color ) {
					$swatch = '<span class="sgf-swatch" style="background:' . esc_attr( ShopGlut_Filters_Appearance::color( $term, $colors ) ) . '"></span>';
				} elseif ( $is_image ) {
					$img    = ShopGlut_Filters_Appearance::image( $term, $images );
					$swatch = $img ? '<img class="sgf-swatch" src="' . esc_url( $img ) . '" alt="" loading="lazy">' : '<span class="sgf-swatch"></span>';
				}
				$html .= '<label class="sgf-opt' . ( $on ? ' is-on' : '' ) . ( null !== $live && ! $term->count ? ' is-empty' : '' ) . '" title="' . esc_attr( $term->description ? wp_strip_all_tags( $term->description ) : $term->name ) . '"><input' . ( null !== $live && ! $term->count && ! $on ? ' disabled' : '' ) . ' type="' . $input . '" name="' . esc_attr( $param . '_' . ( 'radio' === $input ? 'r' : 'c' ) ) . '" value="' . esc_attr( $term->slug ) . '"' . checked( $on, true, false ) . '>'
					. $swatch . '<span class="sgf-name">' . esc_html( $term->name ) . '</span>' . ( $count ? '<span class="sgf-count">' . (int) $term->count . '</span>' : '' ) . '</label>';
			}
			if ( 'multi' === $design ) {
				$html .= '</div></details>';
			}
		}
		$html .= '<input type="hidden" name="' . esc_attr( $param ) . '" value="' . esc_attr( implode( ',', $chosen ) ) . '">';
		if ( ! $single ) {
			$html .= '<input type="hidden" name="' . esc_attr( $query_key ) . '" value="' . esc_attr( $qtype ) . '">';
		}
		return $html . '</div>';
	}

	/**
	 * Lowest and highest product price.
	 *
	 * @return float[]
	 */
	private static function price_range() {
		global $wpdb;
		$range = wp_cache_get( 'shopglut_price_range', 'shopglut' );
		if ( false === $range ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WooCommerce lookup table, cached.
			$row   = $wpdb->get_row( "SELECT MIN(min_price) AS lo, MAX(max_price) AS hi FROM {$wpdb->wc_product_meta_lookup}" );
			$range = array( $row ? floor( (float) $row->lo ) : 0, $row ? ceil( (float) $row->hi ) : 100 );
			wp_cache_set( 'shopglut_price_range', $range, 'shopglut', HOUR_IN_SECONDS );
		}
		return $range;
	}

	/**
	 * Price filter.
	 *
	 * @param array $item Filter settings.
	 * @return string
	 */
	private function price_body( $item ) {
		list( $lo, $hi ) = self::price_range();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$min = isset( $_GET['min_price'] ) ? (float) $_GET['min_price'] : $lo;
		$max = isset( $_GET['max_price'] ) ? (float) $_GET['max_price'] : $hi;
		// phpcs:enable
		$symbol = get_woocommerce_currency_symbol();
		$look   = (string) ( $item['filter-product-price-appearance'] ?? 'price-range-slider' );
		if ( in_array( $look, array( 'price-range-radio', 'price-range-button', 'price-range-dropdown' ), true ) ) {
			$lines = preg_split( '/\r\n|\r|\n|\\\\n/', (string) ( $item['filter-price-ranges'] ?? "0-25\n25-50\n50-100\n100-" ) );
			$drop  = 'price-range-dropdown' === $look;
			$html  = '<div class="sgf-terms sgf-d-' . ( 'price-range-button' === $look ? 'cloud' : 'radio' ) . ' sgf-price-ranges">';
			$html .= $drop ? '<select class="sgf-select sgf-price-select" name="sgf_price_range" aria-label="' . esc_attr__( 'Price', 'shopglut' ) . '"><option value="">' . esc_html__( 'Any price', 'shopglut' ) . '</option>' : '';
			foreach ( $lines as $line ) {
				if ( ! preg_match( '/^\s*(\d+(?:\.\d+)?)\s*-\s*(\d+(?:\.\d+)?)?\s*$/', $line, $m ) ) {
					continue;
				}
				$a     = (float) $m[1];
				$b     = isset( $m[2] ) && '' !== $m[2] ? (float) $m[2] : 0;
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$on    = isset( $_GET['min_price'] ) && (float) $min === $a && ( $b ? (float) $max === $b : ! isset( $_GET['max_price'] ) );
				$label = $b ? wp_strip_all_tags( wc_price( $a ) ) . ' – ' . wp_strip_all_tags( wc_price( $b ) ) : wp_strip_all_tags( wc_price( $a ) ) . '+';
				if ( $drop ) {
					$html .= '<option data-min="' . esc_attr( $a ) . '" data-max="' . esc_attr( $b ? $b : '' ) . '"' . selected( $on, true, false ) . '>' . esc_html( $label ) . '</option>';
					continue;
				}
				$html .= '<label class="sgf-opt' . ( $on ? ' is-on' : '' ) . '"><input type="radio" name="sgf_price_range" data-min="' . esc_attr( $a ) . '" data-max="' . esc_attr( $b ? $b : '' ) . '"' . checked( $on, true, false ) . '> <span class="sgf-name">' . esc_html( $label ) . '</span></label>';
			}
			$html .= $drop ? '</select>' : '';
			$html .= '<input type="hidden" name="min_price" value="' . ( isset( $_GET['min_price'] ) ? esc_attr( $min ) : '' ) . '" data-empty-off><input type="hidden" name="max_price" value="' . ( isset( $_GET['max_price'] ) ? esc_attr( $max ) : '' ) . '" data-empty-off></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $html;
		}
		$step = max( 0.01, (float) ( $item['filter-product-price-step'] ?? 1 ) );
		$range = '<div class="sgf-range"><input type="range" class="sgf-r-min" min="' . esc_attr( $lo ) . '" max="' . esc_attr( $hi ) . '" step="' . esc_attr( $step ) . '" value="' . esc_attr( $min ) . '" aria-label="' . esc_attr__( 'Minimum price', 'shopglut' ) . '">'
			. '<input type="range" class="sgf-r-max" min="' . esc_attr( $lo ) . '" max="' . esc_attr( $hi ) . '" step="' . esc_attr( $step ) . '" value="' . esc_attr( $max ) . '" aria-label="' . esc_attr__( 'Maximum price', 'shopglut' ) . '"></div>';
		$range = 'price-range-inputs' === $look ? '' : $range;
		$graph = 'price-range-histogram' === $look ? ShopGlut_Filters_Appearance::histogram( $lo, $hi ) : '';
		return '<div class="sgf-price" data-lo="' . esc_attr( $lo ) . '" data-hi="' . esc_attr( $hi ) . '">' . $graph . $range
			. '<div class="sgf-price-fields"><label>' . esc_html( $symbol ) . '<input type="number" name="min_price" value="' . esc_attr( $min ) . '" min="' . esc_attr( $lo ) . '" max="' . esc_attr( $hi ) . '" step="' . esc_attr( $step ) . '" data-default="' . esc_attr( $lo ) . '"></label><span>–</span>'
			. '<label>' . esc_html( $symbol ) . '<input type="number" name="max_price" value="' . esc_attr( $max ) . '" min="' . esc_attr( $lo ) . '" max="' . esc_attr( $hi ) . '" step="' . esc_attr( $step ) . '" data-default="' . esc_attr( $hi ) . '"></label></div></div>';
	}

	/**
	 * Rating filter ("4 stars & up").
	 *
	 * @param array $item Filter settings.
	 * @return string
	 */
	private function rating_body( $item ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['rating_filter'] ) ? min( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['rating_filter'] ) ) ) ) ) : 0;
		$look    = (string) ( $item['filter-product-rating-appearance'] ?? 'star-rating' );
		$type    = 'checkbox-rating' === $look ? 'checkbox' : 'radio';
		$html    = '<div class="sgf-terms sgf-rating sgf-d-' . esc_attr( $look ) . '">';
		if ( 'dropdown-rating' === $look ) {
			$html .= '<select class="sgf-select" name="sgf_rating" aria-label="' . esc_attr__( 'Rating', 'shopglut' ) . '"><option value="">' . esc_html__( 'Any rating', 'shopglut' ) . '</option>';
			foreach ( array( 4, 3, 2, 1 ) as $n ) {
				/* translators: %d: number of stars */
				$html .= '<option value="' . esc_attr( implode( ',', range( $n, 5 ) ) ) . '"' . selected( $current, $n, false ) . '>' . esc_html( sprintf( __( '%d stars and up', 'shopglut' ), $n ) ) . '</option>';
			}
			$html .= '</select>';
		} else {
			foreach ( array( 4, 3, 2, 1 ) as $n ) {
				$stars = 'pill-rating' === $look ? $n . '★' : str_repeat( '★', $n ) . '<span class="sgf-star-off">' . str_repeat( '★', 5 - $n ) . '</span>';
				/* translators: %d: number of stars */
				$html .= '<label class="sgf-opt' . ( $current === $n ? ' is-on' : '' ) . '"><input type="' . $type . '" name="sgf_rating" value="' . esc_attr( implode( ',', range( $n, 5 ) ) ) . '"' . checked( $current, $n, false ) . '> <span class="sgf-stars" aria-label="' . esc_attr( sprintf( __( '%d stars and up', 'shopglut' ), $n ) ) . '">' . $stars . '</span> <span class="sgf-name">' . esc_html__( '& up', 'shopglut' ) . '</span></label>';
			}
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$html .= '<input type="hidden" name="rating_filter" value="' . esc_attr( isset( $_GET['rating_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['rating_filter'] ) ) : '' ) . '" data-empty-off></div>';
		return $html;
	}

	/**
	 * Stock status filter.
	 *
	 * @param array $item Filter settings.
	 * @return string
	 */
	private function stock_body( $item ) {
		$names  = array(
			'instock'     => __( 'In stock', 'shopglut' ),
			'onbackorder' => __( 'On backorder', 'shopglut' ),
			'outofstock'  => __( 'Out of stock', 'shopglut' ),
		);
		$show   = array_intersect_key( $names, array_flip( (array) ( $item['filter-stock-options'] ?? array_keys( $names ) ) ) );
		$chosen = self::param_list( 'sgf_stock' );
		$html   = '<div class="sgf-terms sgf-d-' . esc_attr( (string) ( $item['filter-stock-appearance'] ?? 'check-list' ) ) . '" data-param="sgf_stock">';
		foreach ( $show as $key => $label ) {
			$on    = in_array( $key, $chosen, true );
			$html .= '<label class="sgf-opt' . ( $on ? ' is-on' : '' ) . '"><input type="checkbox" name="sgf_stock_c" value="' . esc_attr( $key ) . '"' . checked( $on, true, false ) . '> <span class="sgf-name">' . esc_html( $label ) . '</span></label>';
		}
		return $html . '<input type="hidden" name="sgf_stock" value="' . esc_attr( implode( ',', $chosen ) ) . '"></div>';
	}

	/**
	 * Register assets (enqueued when a panel prints).
	 *
	 * @return void
	 */
	public function enqueue() {
		wp_register_style( 'shopglut-filters', $this->url . 'frontend/assets/filters.css', array(), SHOPGLUT_VERSION . '.' . filemtime( __DIR__ . '/assets/filters.css' ) );
		wp_register_script( 'shopglut-filters', $this->url . 'frontend/assets/filters.js', array(), SHOPGLUT_VERSION . '.' . filemtime( __DIR__ . '/assets/filters.js' ), true );
		wp_localize_script( 'shopglut-filters', 'shopglutFilters', array(
			'ajax'      => (bool) self::opt( 'ajax', 1 ),
			'scrollTop' => (bool) self::opt( 'scroll_top', 0 ),
			'more'      => (string) self::opt( 'load_more', '' ),
			'limit'     => (int) self::opt( 'long_list', 0 ),
			'i18n'      => array( 'more' => __( 'Show more', 'shopglut' ), 'less' => __( 'Show less', 'shopglut' ), 'search' => __( 'Find…', 'shopglut' ), 'load' => __( 'Load more products', 'shopglut' ) ),
		) );
		// The style goes in the head on pages with a panel, so a sidebar does not jump into place.
		$layout = self::layout();
		if ( $layout && self::shows_here( $layout ) ) {
			wp_enqueue_style( 'shopglut-filters' );
		}
		// Load more works on any shop page, with or without a panel.
		if ( self::opt( 'load_more', '' ) && function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			wp_enqueue_script( 'shopglut-filters' );
		}
	}
}
