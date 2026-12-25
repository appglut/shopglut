<?php
/**
 * Product Badges front end: shows the active badge layouts on product images or before product titles,
 * in classic themes (WooCommerce hooks) and block themes (Product Collection / single product blocks).
 *
 * Conditions and styling are ported from ProductBadges Glut. Saved settings shape:
 * settings[shopglut_product_badge_settings][ enable_badge | display-locations | badge_type | product_badge-settings[...] ].
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Badges class.
 */
class ShopGlut_Product_Badges {

	const BOX = 'shopglut_product_badge_settings';

	/**
	 * Image positions offered by the settings.
	 *
	 * @var string[]
	 */
	const POSITIONS = array( 'top-left', 'top-center', 'top-right', 'middle-left', 'middle-center', 'middle-right', 'bottom-left', 'bottom-center', 'bottom-right', 'top-bar', 'bottom-bar', 'left-edge', 'right-edge' );

	/** Rows of the condition builder per badge type. */
	const RULES = 6;

	public static function rule_operators() {
		return array(
			'is'   => __( 'is', 'shopglut' ),
			'not'  => __( 'is not', 'shopglut' ),
			'more' => __( 'is at least', 'shopglut' ),
			'less' => __( 'is at most', 'shopglut' ),
			'has'  => __( 'contains', 'shopglut' ),
		);
	}

	/** What a condition can look at. ShopGlut Pro adds customer, cart and integration subjects. */
	public static function rule_subjects() {
		$list = array(
			''             => __( '— none —', 'shopglut' ),
			'stock_status' => __( 'Stock status (instock, outofstock, onbackorder)', 'shopglut' ),
			'stock'        => __( 'Stock quantity', 'shopglut' ),
			'price'        => __( 'Price', 'shopglut' ),
			'on_sale'      => __( 'On sale (yes / no)', 'shopglut' ),
			'discount'     => __( 'Discount percent', 'shopglut' ),
			'featured'     => __( 'Featured (yes / no)', 'shopglut' ),
			'visibility'   => __( 'Catalog visibility (visible, catalog, search, hidden)', 'shopglut' ),
			'category'     => __( 'Category (name, slug or ID)', 'shopglut' ),
			'tag'          => __( 'Tag (name, slug or ID)', 'shopglut' ),
			'brand'        => __( 'Brand (name, slug or ID)', 'shopglut' ),
			'product'      => __( 'Product ID', 'shopglut' ),
			'title'        => __( 'Product name', 'shopglut' ),
			'sku'          => __( 'SKU', 'shopglut' ),
			'type'         => __( 'Product type (simple, variable, grouped, external)', 'shopglut' ),
			'sales'        => __( 'Number sold', 'shopglut' ),
			'rating'       => __( 'Average rating', 'shopglut' ),
			'reviews'      => __( 'Number of reviews', 'shopglut' ),
			'age'          => __( 'Days since the product was added', 'shopglut' ),
			'role'         => __( "Visitor's role (guest: not signed in)", 'shopglut' ),
			'logged_in'    => __( 'Visitor is signed in (yes / no)', 'shopglut' ),
		);
		/** More condition subjects (ShopGlut Pro). */
		return apply_filters( 'shopglut_badge_rule_subjects', $list );
	}

	/** @return array The product's or visitor's values, and the wanted text. */
	public static function rule_actual( $what, $wanted, $product ) {
		$id    = $product->get_id();
		$terms = static function ( $taxonomy ) use ( $id ) {
			$out = array();
			foreach ( taxonomy_exists( $taxonomy ) ? (array) get_the_terms( $id, $taxonomy ) : array() as $term ) {
				if ( $term instanceof WP_Term ) {
					$out[] = $term->name;
					$out[] = $term->slug;
					$out[] = (string) $term->term_id;
				}
			}
			return $out;
		};
		$yes = static function ( $true ) {
			return array( $true ? 'yes' : 'no' );
		};
		switch ( $what ) {
			case 'stock_status':
				return array( array( $product->get_stock_status() ), $wanted );
			case 'stock':
				return array( array( (int) $product->get_stock_quantity() ), $wanted );
			case 'price':
				return array( array( (float) $product->get_price() ), $wanted );
			case 'on_sale':
				return array( $yes( $product->is_on_sale() ), $wanted );
			case 'discount':
				$best = self::best_discount( $product );
				return array( array( (int) round( $best[0] ) ), $wanted );
			case 'featured':
				return array( $yes( $product->is_featured() ), $wanted );
			case 'visibility':
				return array( array( $product->get_catalog_visibility() ), $wanted );
			case 'category':
				return array( $terms( 'product_cat' ), $wanted );
			case 'tag':
				return array( $terms( 'product_tag' ), $wanted );
			case 'brand':
				return array( $terms( 'product_brand' ), $wanted );
			case 'product':
				return array( array( (string) $id, (string) $product->get_parent_id() ), $wanted );
			case 'title':
				return array( array( $product->get_name() ), $wanted );
			case 'sku':
				return array( array( $product->get_sku() ), $wanted );
			case 'type':
				return array( array( $product->get_type() ), $wanted );
			case 'sales':
				return array( array( $product->get_total_sales() ), $wanted );
			case 'rating':
				return array( array( (float) $product->get_average_rating() ), $wanted );
			case 'reviews':
				return array( array( $product->get_review_count() ), $wanted );
			case 'age':
				$created = $product->get_date_created();
				return array( array( $created ? floor( ( time() - $created->getTimestamp() ) / DAY_IN_SECONDS ) : 0 ), $wanted );
			case 'role':
				$user = wp_get_current_user();
				return array( $user->exists() ? $user->roles : array( 'guest' ), $wanted );
			case 'logged_in':
				return array( $yes( is_user_logged_in() ), $wanted );
		}
		/** The value of a Pro subject. */
		return apply_filters( 'shopglut_badge_rule_actual', array( array(), $wanted ), $what, $wanted, $product );
	}

	public static function compare( $pair, $how ) {
		list( $values, $wanted ) = $pair;
		$list                    = array_map( 'trim', explode( ',', strtolower( $wanted ) ) );
		$values                  = array_map(
			static function ( $value ) {
				return strtolower( (string) $value );
			},
			$values
		);
		if ( 'more' === $how || 'less' === $how ) {
			if ( ! is_numeric( $wanted ) || ! $values ) {
				return false;
			}
			return 'more' === $how ? (float) $values[0] >= (float) $wanted : (float) $values[0] <= (float) $wanted;
		}
		if ( 'has' === $how ) {
			foreach ( $values as $value ) {
				foreach ( $list as $part ) {
					if ( '' !== $part && false !== strpos( $value, $part ) ) {
						return true;
					}
				}
			}
			return false;
		}
		$same = (bool) array_intersect( $values, $list );
		return 'not' === $how ? ! $same : $same;
	}

	/** The condition builder of a badge type: all rows, or one row, must be true. */
	private static function builder_met( $conf, $type, $product ) {
		$results = array();
		for ( $n = 1; $n <= self::RULES; $n++ ) {
			$what = (string) self::val( $conf, "{$type}_x_r{$n}_what", '' );
			if ( '' === $what || ! isset( self::rule_subjects()[ $what ] ) ) {
				continue;
			}
			$how       = (string) self::val( $conf, "{$type}_x_r{$n}_how", 'is' );
			$results[] = self::compare( self::rule_actual( $what, (string) self::val( $conf, "{$type}_x_r{$n}_value", '' ), $product ), $how ? $how : 'is' );
		}
		if ( ! $results ) {
			return true;
		}
		return 'any' === self::val( $conf, "{$type}_x_match", 'all' ) ? in_array( true, $results, true ) : ! in_array( false, $results, true );
	}

	/**
	 * Whether a badge set would show on a product (the page is left out). Used by the product list filter.
	 *
	 * @param int        $layout_id Badge set.
	 * @param WC_Product $product   Product.
	 * @return bool
	 */
	public function set_matches( $layout_id, $product ) {
		$box = $this->badges()[ (int) $layout_id ] ?? null;
		if ( ! $box || ! self::rules_met_without_page( $box, $product ) ) {
			return false;
		}
		$conf = self::conf( $box );
		foreach ( $box['badge_type'] as $type ) {
			$type = sanitize_key( $type );
			if ( $this->condition_met( $conf, $type, $product ) && self::builder_met( $conf, $type, $product ) ) {
				return true;
			}
		}
		return false;
	}

	private static function rules_met_without_page( $box, $product ) {
		unset( $box['r_pages'] );
		return self::rules_met( $box, $product );
	}

	/**
	 * Enabled badges (layout id => settings box), loaded once.
	 *
	 * @var array|null
	 */
	private $badges = null;

	/**
	 * Hook into WooCommerce.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 30 );

		// Classic themes: wrap the loop thumbnail so image badges sit on the image.
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'loop_image_open' ), 9 );
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'loop_image_close' ), 11 );
		add_action( 'woocommerce_shop_loop_item_title', array( $this, 'before_title' ), 5 );

		// Classic themes: single product.
		add_action( 'woocommerce_before_single_product_summary', array( $this, 'single_image' ), 15 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'before_title' ), 4 );

		// Block themes.
		add_filter( 'render_block_woocommerce/product-image', array( $this, 'block_image' ), 10, 3 );
		add_filter( 'render_block_woocommerce/product-image-gallery', array( $this, 'block_gallery' ), 10, 3 );
		add_filter( 'render_block_core/post-title', array( $this, 'block_title' ), 10, 3 );

		// Product blocks also fire some classic hooks; while they render, the block filters above handle badges.
		add_filter( 'render_block_data', array( $this, 'enter_block' ) );
		add_filter( 'render_block', array( $this, 'leave_block' ), 10, 2 );

		// WooCommerce's own "Sale!" flash is replaced by a sale badge when one is active.
		add_filter( 'woocommerce_sale_flash', array( $this, 'sale_flash' ), 20 );

		// Other places.
		foreach ( array(
			array( 'woocommerce_after_shop_loop_item_title', 15, 'after_price' ),
			array( 'woocommerce_after_shop_loop_item', 15, 'after_cart' ),
			array( 'woocommerce_single_product_summary', 11, 'after_price' ),
			array( 'woocommerce_single_product_summary', 35, 'after_cart' ),
			array( 'woocommerce_single_product_summary', 45, 'after_meta' ),
			array( 'woocommerce_after_shop_loop_item_title', 4, 'before_price' ),
			array( 'woocommerce_single_product_summary', 9, 'before_price' ),
			array( 'woocommerce_after_shop_loop_item', 9, 'before_cart' ),
			array( 'woocommerce_single_product_summary', 29, 'before_cart' ),
			array( 'woocommerce_after_single_product_summary', 9, 'before_tabs' ),
			array( 'woocommerce_after_single_product_summary', 11, 'after_tabs' ),
			array( 'woocommerce_after_single_product_summary', 19, 'before_related' ),
		) as $spot ) {
			add_action(
				$spot[0],
				function () use ( $spot ) {
					global $product;
					if ( $this->classic_hooks() && $product instanceof WC_Product ) {
						echo $this->row_html( $product, $spot[2] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in badge_html().
					}
				},
				$spot[1]
			);
		}
		add_action( 'woocommerce_widget_product_item_start', array( $this, 'widget_item' ) );
		add_action( 'woocommerce_before_mini_cart_contents', function () { $this->in_mini = true; } );
		add_action( 'woocommerce_mini_cart_contents', function () { $this->in_mini = false; } );
		add_filter( 'woocommerce_cart_item_name', array( $this, 'mini_cart_name' ), 20, 2 );
		add_shortcode( 'shopglut_badges', array( $this, 'shortcode' ) );
	}

	/** [shopglut_badges product_id="" area="before_product_title"] */
	public function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'product_id' => 0, 'area' => '' ), $atts, 'shopglut_badges' );
		$product = $atts['product_id'] ? wc_get_product( absint( $atts['product_id'] ) ) : ( $GLOBALS['product'] ?? null );
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$this->enqueue();
		$areas = $atts['area'] ? array( sanitize_key( $atts['area'] ) ) : array_keys( ShopGlut_Badge_Options::areas() );
		$html  = '';
		foreach ( $areas as $area ) {
			$html .= $this->row_html( $product, $area );
		}
		return $html;
	}

	/**
	 * Blocks that render products themselves (their classic hooks are ignored).
	 *
	 * @var string[]
	 */
	const PRODUCT_BLOCKS = array( 'woocommerce/product-collection', 'woocommerce/product-template', 'core/post-template', 'woocommerce/single-product', 'woocommerce/product-image-gallery', 'woocommerce/related-products' );

	/**
	 * How many product blocks are rendering now.
	 *
	 * @var int
	 */
	private $block_depth = 0;

	/**
	 * A product block starts rendering.
	 *
	 * @param array $block Parsed block.
	 * @return array
	 */
	public function enter_block( $block ) {
		if ( isset( $block['blockName'] ) && in_array( $block['blockName'], self::PRODUCT_BLOCKS, true ) ) {
			++$this->block_depth;
		}
		if ( isset( $block['blockName'] ) && 'woocommerce/legacy-template' === $block['blockName'] ) {
			++$this->legacy_depth;
		}
		return $block;
	}

	/**
	 * How many legacy (classic PHP) WooCommerce templates are rendering inside a block theme.
	 *
	 * @var int
	 */
	private $legacy_depth = 0;

	/**
	 * Whether the classic WooCommerce hooks should print badges now. In block themes WooCommerce fires
	 * them for compatibility, but the block filters already add the badges.
	 *
	 * @return bool
	 */
	private function classic_hooks() {
		if ( $this->block_depth > 0 || ShopGlut_Slots::held( 'product-badges' ) ) {
			return false;
		}
		return ! wp_is_block_theme() || $this->legacy_depth > 0;
	}

	/**
	 * A product block finished rendering.
	 *
	 * @param string $html  Block HTML.
	 * @param array  $block Parsed block.
	 * @return string
	 */
	public function leave_block( $html, $block ) {
		if ( isset( $block['blockName'] ) && in_array( $block['blockName'], self::PRODUCT_BLOCKS, true ) && $this->block_depth > 0 ) {
			--$this->block_depth;
		}
		if ( isset( $block['blockName'] ) && 'woocommerce/legacy-template' === $block['blockName'] && $this->legacy_depth > 0 ) {
			--$this->legacy_depth;
		}
		return $html;
	}

	/* ---------------------------------------------------------------------
	 * Data
	 * ------------------------------------------------------------------- */

	/**
	 * Enabled badge layouts.
	 *
	 * @return array id => settings box
	 */
	private function badges() {
		if ( null === $this->badges ) {
			$this->badges = array();
			$only = (int) ShopGlut_Design_Modules::value( 'product-badges', 'o_layout' ); // One badge chosen by the design.
			foreach ( ShopGlut_Layouts::active( 'product-badges' ) as $layout ) {
				if ( $only && (int) $layout['id'] !== $only ) {
					continue;
				}
				$box = isset( $layout['settings'][ self::BOX ] ) && is_array( $layout['settings'][ self::BOX ] ) ? $layout['settings'][ self::BOX ] : array();
				if ( empty( $box['enable_badge'] ) || empty( $box['badge_type'] ) || ! is_array( $box['badge_type'] ) ) {
					continue;
				}
				$this->badges[ (int) $layout['id'] ] = $box;
			}
		}
		return $this->badges;
	}

	/**
	 * Settings of the badge configuration tabs.
	 *
	 * @param array $box Badge settings box.
	 * @return array
	 */
	private static function conf( $box ) {
		return isset( $box['product_badge-settings'] ) && is_array( $box['product_badge-settings'] ) ? $box['product_badge-settings'] : array();
	}

	/**
	 * A setting of one badge type (sale, new, out_of_stock).
	 *
	 * @param array  $conf    Configuration.
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	private static function val( $conf, $key, $default ) {
		if ( ! isset( $conf[ $key ] ) || '' === $conf[ $key ] ) {
			return $default;
		}
		$value = $conf[ $key ];
		// Old saves wrapped some numbers: array( key => value ).
		if ( is_array( $value ) && isset( $value[ $key ] ) ) {
			$value = $value[ $key ];
		}
		return $value;
	}

	/**
	 * Whether any enabled badge uses a badge type.
	 *
	 * @param string $type Badge type.
	 * @return bool
	 */
	private function uses_type( $type ) {
		foreach ( $this->badges() as $box ) {
			if ( in_array( $type, $box['badge_type'], true ) ) {
				return true;
			}
		}
		return false;
	}

	/* ---------------------------------------------------------------------
	 * Conditions
	 * ------------------------------------------------------------------- */

	/**
	 * Whether a badge applies on this page to this product ("Display Badge On").
	 *
	 * @param array      $box     Badge settings box.
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	private function location_matches( $box, $product ) {
		$where = isset( $box['display-locations'] ) ? (array) $box['display-locations'] : array();
		if ( ! $where ) {
			return false;
		}
		$id = $product->get_id();
		foreach ( $where as $place ) {
			$place = (string) $place;
			switch ( $place ) {
				case 'All Products':
					return true;
				case 'Woo Shop Page':
					if ( function_exists( 'is_shop' ) && is_shop() ) {
						return true;
					}
					break;
				case 'Single Product Template1':
					if ( is_product() && (int) get_queried_object_id() === $id ) {
						return true;
					}
					break;
				case 'All Categories':
					if ( is_product_category() ) {
						return true;
					}
					break;
				case 'All Tags':
					if ( is_product_tag() ) {
						return true;
					}
					break;
				default:
					if ( 0 === strpos( $place, 'cat_' ) && has_term( (int) substr( $place, 4 ), 'product_cat', $id ) ) {
						return true;
					}
					if ( 0 === strpos( $place, 'tag_' ) && has_term( (int) substr( $place, 4 ), 'product_tag', $id ) ) {
						return true;
					}
					if ( 0 === strpos( $place, 'product_' ) && (int) substr( $place, 8 ) === $id ) {
						return true;
					}
			}
		}
		return false;
	}

	/**
	 * Whether a badge type's condition is met by a product.
	 *
	 * @param array      $conf    Configuration.
	 * @param string     $type    sale | new | out_of_stock.
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	private function condition_met( $conf, $type, $product ) {
		switch ( $type ) {
			case 'backorder':
				return $product->is_on_backorder();
			case 'featured':
				return $product->is_featured();
			case 'custom':
				return true;
			case 'low_stock':
				$stock = $product->managing_stock() && $product->is_in_stock() ? (int) $product->get_stock_quantity() : 0;
				return $stock > 0 && $stock <= max( 1, (int) self::val( $conf, 'low_stock_at', 5 ) );
			case 'bestseller':
				return in_array( $product->get_id(), self::best_sellers( (int) self::val( $conf, 'bestseller_top', 10 ) ), true );
			case 'sale':
				if ( ! $product->is_on_sale() ) {
					return false;
				}
				$condition = self::val( $conf, 'sale_condition', 'any_sale' );
				if ( 'any_sale' === $condition ) {
					return true;
				}
				list( $percent, $amount ) = self::best_discount( $product );
				$min_percent = (float) self::val( $conf, 'min_discount_percentage', 10 );
				$min_amount  = (float) self::val( $conf, 'min_discount_amount', 5 );
				if ( 'percentage_sale' === $condition ) {
					return $percent >= $min_percent;
				}
				if ( 'fixed_sale' === $condition ) {
					return $amount >= $min_amount;
				}
				return $percent >= $min_percent || $amount >= $min_amount; // min_discount.
			case 'new':
				$created = $product->get_date_created();
				if ( ! $created ) {
					return false;
				}
				$days = (int) self::val( $conf, 'new_product_days', 7 );
				return ( time() - $created->getTimestamp() ) / DAY_IN_SECONDS <= $days;
			case 'out_of_stock':
				if ( $product->is_in_stock() ) {
					return false;
				}
				$types = self::val( $conf, 'out_of_stock_types', 'all' );
				if ( 'simple_only' === $types ) {
					return $product->is_type( 'simple' );
				}
				if ( 'variable_only' === $types ) {
					return $product->is_type( 'variable' );
				}
				return true;
		}
		return false;
	}

	/** Rules of a whole badge set: limits, exclusions, page, visitor and time. */
	public static function rules_met( $box, $product ) {
		$id    = $product->get_id();
		$list  = static function ( $key ) use ( $box ) {
			return array_filter( array_map( 'strval', (array) ( $box[ $key ] ?? array() ) ), 'strlen' );
		};
		$num   = static function ( $key ) use ( $box ) {
			return isset( $box[ $key ] ) && is_numeric( $box[ $key ] ) ? (float) $box[ $key ] : null;
		};
		$terms = static function ( $key, $taxonomy ) use ( $list, $id ) {
			$ids = array_map( 'intval', $list( $key ) );
			return $ids && taxonomy_exists( $taxonomy ) && has_term( $ids, $taxonomy, $id );
		};

		if ( in_array( (string) $id, $list( 'ex_products' ), true ) || $terms( 'ex_cats', 'product_cat' ) || $terms( 'ex_tags', 'product_tag' ) || $terms( 'ex_brands', 'product_brand' ) ) {
			return false;
		}
		if ( $list( 'r_products' ) && ! in_array( (string) $id, $list( 'r_products' ), true ) ) {
			return false;
		}
		if ( $list( 'r_brands' ) && ! $terms( 'r_brands', 'product_brand' ) ) {
			return false;
		}
		if ( $list( 'r_types' ) && ! in_array( $product->get_type(), $list( 'r_types' ), true ) ) {
			return false;
		}
		if ( $list( 'r_attributes' ) ) {
			$found = false;
			foreach ( $list( 'r_attributes' ) as $pair ) {
				list( $taxonomy, $term ) = array_pad( explode( ':', $pair, 2 ), 2, 0 );
				if ( taxonomy_exists( $taxonomy ) && has_term( (int) $term, $taxonomy, $id ) ) {
					$found = true;
					break;
				}
			}
			if ( ! $found ) {
				return false;
			}
		}
		$price = (float) $product->get_price();
		if ( ( null !== $num( 'r_price_min' ) && $price < $num( 'r_price_min' ) ) || ( null !== $num( 'r_price_max' ) && $price > $num( 'r_price_max' ) ) ) {
			return false;
		}
		if ( null !== $num( 'r_rating_min' ) && (float) $product->get_average_rating() < $num( 'r_rating_min' ) ) {
			return false;
		}
		if ( null !== $num( 'r_stock_min' ) || null !== $num( 'r_stock_max' ) ) {
			$stock = $product->get_stock_quantity();
			if ( null === $stock || ( null !== $num( 'r_stock_min' ) && $stock < $num( 'r_stock_min' ) ) || ( null !== $num( 'r_stock_max' ) && $stock > $num( 'r_stock_max' ) ) ) {
				return false;
			}
		}
		if ( $list( 'r_pages' ) && ! in_array( self::page_kind( $id ), $list( 'r_pages' ), true ) ) {
			return false;
		}
		if ( $list( 'r_roles' ) ) {
			$user = wp_get_current_user();
			if ( $user->exists() ? ! array_intersect( $list( 'r_roles' ), $user->roles ) : ! in_array( 'guest', $list( 'r_roles' ), true ) ) {
				return false;
			}
		}
		// Dates and times are compared as text, in the site's time zone.
		$now  = current_time( 'Y-m-d\TH:i' );
		$from = str_replace( ' ', 'T', (string) ( $box['r_from'] ?? '' ) );
		$to   = str_replace( ' ', 'T', (string) ( $box['r_to'] ?? '' ) );
		if ( ( $from && $now < $from ) || ( $to && $now > ( 10 === strlen( $to ) ? $to . 'T23:59' : $to ) ) ) {
			return false;
		}
		if ( $list( 'r_weekdays' ) && ! in_array( current_time( 'N' ), $list( 'r_weekdays' ), true ) ) {
			return false;
		}
		if ( $list( 'r_months' ) && ! in_array( current_time( 'n' ), $list( 'r_months' ), true ) ) {
			return false;
		}
		if ( ! empty( $box['r_weeks'] ) ) {
			$weeks = array();
			foreach ( explode( ',', (string) $box['r_weeks'] ) as $part ) {
				$range = array_map( 'intval', explode( '-', trim( $part ) ) );
				if ( $range[0] ) {
					$weeks = array_merge( $weeks, range( $range[0], isset( $range[1] ) && $range[1] >= $range[0] ? $range[1] : $range[0] ) );
				}
			}
			if ( $weeks && ! in_array( (int) current_time( 'W' ), $weeks, true ) ) {
				return false;
			}
		}
		$time  = current_time( 'H:i' );
		$start = (string) ( $box['r_time_from'] ?? '' );
		$end   = (string) ( $box['r_time_to'] ?? '' );
		if ( $start && $end && $start > $end ) { // Over midnight.
			return $time >= $start || $time <= $end;
		}
		return ! ( ( $start && $time < $start ) || ( $end && $time > $end ) );
	}

	/** The kind of list or page a product is being shown in. */
	private static function page_kind( $product_id ) {
		if ( function_exists( 'wc_get_loop_prop' ) && in_array( wc_get_loop_prop( 'name' ), array( 'related', 'up-sells', 'cross-sells' ), true ) ) {
			return 'related';
		}
		if ( is_search() ) {
			return 'search';
		}
		if ( is_product() && (int) get_queried_object_id() === $product_id ) {
			return 'single';
		}
		if ( is_shop() ) {
			return 'shop';
		}
		if ( is_front_page() || is_home() ) {
			return 'home';
		}
		if ( is_product_category() ) {
			return 'category';
		}
		return is_product_tag() ? 'tag' : 'other';
	}

	/** IDs of the products that have sold the most (kept for an hour). Products that never sold are not counted. */
	public static function best_sellers( $count ) {
		$count = max( 1, min( 100, $count ) );
		$ids   = get_transient( 'sg_badge_best' );
		if ( ! is_array( $ids ) ) {
			global $wpdb;
			$ids = array_map( 'intval', $wpdb->get_col( "SELECT l.product_id FROM {$wpdb->wc_product_meta_lookup} l JOIN {$wpdb->posts} p ON p.ID = l.product_id AND p.post_type = 'product' AND p.post_status = 'publish' WHERE l.total_sales > 0 ORDER BY l.total_sales DESC LIMIT 100" ) ); // phpcs:ignore WordPress.DB
			set_transient( 'sg_badge_best', $ids, HOUR_IN_SECONDS );
		}
		return array_slice( $ids, 0, $count );
	}

	/** Put the product's numbers into a badge's text. */
	/**
	 * Badge words through WPML or Polylang, when one of them is active.
	 *
	 * @param string $text Words typed in the editor.
	 * @param string $name Internal name of the string.
	 * @return string
	 */
	public static function translate( $text, $name ) {
		if ( '' === $text ) {
			return $text;
		}
		if ( has_filter( 'wpml_translate_single_string' ) ) {
			do_action( 'wpml_register_single_string', 'ShopGlut Badges', $name, $text );
			return (string) apply_filters( 'wpml_translate_single_string', $text, 'ShopGlut Badges', $name );
		}
		if ( function_exists( 'pll__' ) && function_exists( 'pll_register_string' ) ) {
			pll_register_string( $name, $text, 'ShopGlut Badges' );
			return (string) pll__( $text );
		}
		return $text;
	}

	/** Shortcodes written in a badge's words. */
	public static function shortcodes( $text ) {
		return false !== strpos( $text, '[' ) ? do_shortcode( $text ) : $text;
	}

	public static function fill_text( $text, $product ) {
		if ( false === strpos( $text, '{' ) ) {
			return $text;
		}
		list( $percent, $amount ) = self::best_discount( $product );
		$names = static function ( $taxonomy ) use ( $product ) {
			$terms = taxonomy_exists( $taxonomy ) ? get_the_terms( $product->get_id(), $taxonomy ) : false;
			return $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
		};
		$money = static function ( $value ) {
			return '' === (string) $value ? '' : html_entity_decode( wp_strip_all_tags( wc_price( $value ) ) );
		};
		$ends  = $product->get_date_on_sale_to();
		$text  = strtr(
			$text,
			array(
				'{price}'         => $money( $product->get_price() ),
				'{regular_price}' => $money( $product->is_type( 'variable' ) ? $product->get_variation_regular_price() : $product->get_regular_price() ),
				'{sale_price}'    => $money( $product->is_type( 'variable' ) ? $product->get_variation_sale_price() : $product->get_sale_price() ),
				'{currency}'      => html_entity_decode( get_woocommerce_currency_symbol() ),
				'{sku}'           => $product->get_sku(),
				'{days_left}'     => $ends ? (string) max( 0, (int) ceil( ( $ends->getTimestamp() - time() ) / DAY_IN_SECONDS ) ) : '',
				'{rating}'        => (string) round( (float) $product->get_average_rating(), 1 ),
				'{reviews}'       => (string) $product->get_review_count(),
				'{sales}'         => (string) $product->get_total_sales(),
				'{category}'      => $names( 'product_cat' ),
				'{tag}'           => $names( 'product_tag' ),
				'{brand}'         => $names( 'product_brand' ),
				'{stock_status}'  => ( function_exists( 'wc_get_product_stock_status_options' ) ? ( wc_get_product_stock_status_options()[ $product->get_stock_status() ] ?? $product->get_stock_status() ) : $product->get_stock_status() ),
				'{sale_ends}'     => $ends ? wp_date( get_option( 'date_format' ), $ends->getTimestamp() ) : '',
			)
		);
		/** More text variables (ShopGlut Pro). */
		$text = apply_filters( 'shopglut_badge_text', $text, $product );
		$range = self::discount_range( $product );
		return strtr(
			$text,
			array(
				'{percent_min}'   => (string) $range[0],
				'{percent_max}'   => (string) $range[1],
				'{percent_range}' => $range[0] === $range[1] ? (string) $range[1] : $range[0] . '-' . $range[1],
				'{percent}' => (string) (int) round( $percent ),
				'{amount}'  => html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ) ),
				'{stock}'   => $product->managing_stock() ? (string) (int) $product->get_stock_quantity() : '',
			)
		);
	}

	/** Smallest and largest discount percent among a variable product's variations. */
	private static function discount_range( $product ) {
		$all = array();
		if ( $product->is_type( 'variable' ) ) {
			$prices = $product->get_variation_prices();
			foreach ( $prices['regular_price'] as $vid => $regular ) {
				$sale  = isset( $prices['sale_price'][ $vid ] ) ? (float) $prices['sale_price'][ $vid ] : (float) $regular;
				$all[] = $regular > 0 && $sale < $regular ? (int) round( ( $regular - $sale ) / $regular * 100 ) : 0;
			}
		} else {
			$all[] = (int) round( self::best_discount( $product )[0] );
		}
		$all = array_filter( $all );
		return $all ? array( min( $all ), max( $all ) ) : array( 0, 0 );
	}

	/**
	 * Largest discount of a product (or of its variations).
	 *
	 * @param WC_Product $product Product.
	 * @return float[] percent, amount
	 */
	private static function best_discount( $product ) {
		$pairs = array();
		if ( $product->is_type( 'variable' ) ) {
			$prices = $product->get_variation_prices();
			foreach ( $prices['regular_price'] as $vid => $regular ) {
				$pairs[] = array( (float) $regular, isset( $prices['sale_price'][ $vid ] ) ? (float) $prices['sale_price'][ $vid ] : (float) $regular );
			}
		} else {
			$pairs[] = array( (float) $product->get_regular_price(), (float) $product->get_sale_price() );
		}
		$percent = 0;
		$amount  = 0;
		foreach ( $pairs as $pair ) {
			list( $regular, $sale ) = $pair;
			if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
				$percent = max( $percent, ( $regular - $sale ) / $regular * 100 );
				$amount  = max( $amount, $regular - $sale );
			}
		}
		return array( $percent, $amount );
	}

	/**
	 * Badges to show for a product in an area.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $area    product_image | before_product_title.
	 * @return array List of array( id, type, text, position ).
	 */
	private function badges_for( $product, $area ) {
		$own = ShopGlut_Badge_Product::get( $product->get_id() );
		if ( $own['off'] ) {
			return array();
		}
		$max_all  = (int) shopglut_get_module_setting( 'product-badges', 'max_product', 0 );
		$max_spot = (int) shopglut_get_module_setting( 'product-badges', 'max_position', 0 );
		$all      = array();

		$own_picture = ShopGlut_Badge_Options::picture_url( $own['picture'] ?? '' );
		$mode     = (string) apply_filters( 'shopglut_badge_own_mode', 'before', $own ); // Pro: before | add | replace.
		$own_list = array();
		if ( '' !== $own['text'] || $own_picture ) {
			$own_list[] = array(
				'image'    => $own_picture,
				'image_width' => 80,
				'id'       => 0,
				'type'     => 'product',
				'area'     => 'product_image',
				'text'     => self::fill_text( $own['text'], $product ),
				'position' => $own['position'],
				'classes'  => array_merge( $own['shape'] ? array( 'sgb-' . $own['shape'] ) : array(), $own_picture ? array( 'sgb-picture' ) : array() ),
				'style'    => 'color:' . sanitize_hex_color( $own['color'] ) . ';background:' . sanitize_hex_color( $own['bg'] ) . ';font-size:12px;font-weight:700;padding:5px 10px;',
			);
		}
		if ( 'before' === $mode ) {
			$all = $own_list;
		}
		foreach ( 'replace' === $mode && $own_list ? array() : $this->badges() as $id => $box ) {
			if ( in_array( $id, array_map( 'intval', $own['hide'] ), true ) || ! $this->location_matches( $box, $product ) || ! self::rules_met( $box, $product ) ) {
				continue;
			}
			$conf = self::conf( $box );
			foreach ( $box['badge_type'] as $type ) {
				$type = sanitize_key( $type );
				if ( ! $this->condition_met( $conf, $type, $product ) || ! self::builder_met( $conf, $type, $product ) ) {
					continue;
				}
				$badge = $this->build( $id, $type, $conf, $box, $product );
				if ( $badge ) {
					$all[] = $badge;
				}
			}
		}

		if ( 'before' !== $mode ) {
			$all = array_merge( $all, $own_list );
		}
		// The limits count every place a product shows badges.
		if ( $max_all > 0 ) {
			$all = array_slice( $all, 0, $max_all );
		}
		$out   = array();
		$spots = array();
		foreach ( $all as $badge ) {
			if ( $badge['area'] !== $area ) {
				continue;
			}
			$n = $spots[ $badge['position'] ] = ( $spots[ $badge['position'] ] ?? 0 ) + 1;
			if ( $max_spot <= 0 || $n <= $max_spot ) {
				$out[] = $badge;
			}
		}
		return $out;
	}

	/** One badge of a set, ready to draw. */
	private function build( $id, $type, $conf, $box, $product ) {
		$x        = static function ( $key, $default = '' ) use ( $conf, $type ) {
			return self::val( $conf, $type . '_x_' . $key, $default );
		};
		$area     = self::val( $conf, $type . '_display_area', 'product_image' );
		$defaults = wp_list_pluck( ShopGlut_Module_Product_Badges::more_types(), 1 ) + array(
			'sale'         => __( 'SALE!', 'shopglut' ),
			'new'          => __( 'NEW!', 'shopglut' ),
			'out_of_stock' => __( 'OUT OF STOCK', 'shopglut' ),
		);
		$text     = (string) self::val( $conf, $type . '_badge_text', $defaults[ $type ] ?? strtoupper( $type ) );
		$classes  = array();

		$designs = ShopGlut_Badge_Options::designs();
		$design  = $designs[ $x( 'design' ) ] ?? null;
		$shape   = $design ? $design[5] : $x( 'shape', self::val( $conf, $type . '_pro_shape', '' ) );
		if ( $design && $x( 'design_text', false ) ) {
			$text = $design[1];
		}
		if ( $shape && isset( ShopGlut_Badge_Options::shapes()[ $shape ] ) ) {
			$classes[] = 'sgb-' . $shape;
		}
		if ( ! empty( $box['r_device'] ) ) {
			$classes[] = 'sgb-only-' . $box['r_device'];
		}
		foreach ( preg_split( '/\s+/', (string) $x( 'class' ), -1, PREG_SPLIT_NO_EMPTY ) as $class ) {
			$classes[] = $class;
		}

		$style = '';
		if ( $design ) {
			$style .= 'color:' . $design[2] . ';background:linear-gradient(135deg,' . $design[3] . ',' . $design[4] . ');';
			if ( 'outline' === $design[5] ) {
				$style = 'color:' . $design[3] . ';';
			}
		}
		foreach ( array( 'width' => 'width', 'height' => 'height', 'spacing' => 'letter-spacing' ) as $key => $css ) {
			if ( is_numeric( $x( $key ) ) && (float) $x( $key ) > 0 ) {
				$style .= $css . ':' . (float) $x( $key ) . 'px;';
			}
		}
		if ( is_numeric( $x( 'rotate' ) ) && (float) $x( 'rotate' ) ) {
			$style .= 'rotate:' . (float) $x( 'rotate' ) . 'deg;';
		}
		if ( $x( 'flip' ) ) {
			$style .= 'scale:' . ( 'h' === $x( 'flip' ) ? '-1 1' : '1 -1' ) . ';';
		}
		$opacity = (float) $x( 'opacity', 100 );
		if ( $opacity > 0 && $opacity < 100 ) {
			$style .= 'opacity:' . ( $opacity / 100 ) . ';';
		}
		if ( (float) $x( 'move_x', 0 ) || (float) $x( 'move_y', 0 ) ) {
			$style .= 'translate:' . (float) $x( 'move_x', 0 ) . 'px ' . (float) $x( 'move_y', 0 ) . 'px;';
		}

		$scale = (float) $x( 'scale', 100 );
		if ( is_numeric( $x( 'scale_single' ) ) && (float) $x( 'scale_single' ) > 0 && 'single' === self::page_kind( $product->get_id() ) ) {
			$scale = (float) $x( 'scale_single' );
		}
		if ( $scale > 10 && 100 !== (int) $scale ) {
			$style .= 'zoom:' . ( $scale / 100 ) . ';';
		}
		if ( is_numeric( $x( 'margin' ) ) && (float) $x( 'margin' ) > 0 ) {
			$style .= 'margin:' . (float) $x( 'margin' ) . 'px;';
		}
		if ( is_numeric( $x( 'zindex' ) ) && '' !== (string) $x( 'zindex' ) ) {
			$style .= 'z-index:' . (int) $x( 'zindex' ) . ';';
		}
		if ( $x( 'hover', false ) ) {
			$classes[] = 'sgb-hover';
		}
		if ( '' !== trim( (string) $x( 'css' ) ) ) {
			$style .= rtrim( str_replace( array( '{', '}', '<', '>' ), '', (string) $x( 'css' ) ), ';' ) . ';';
		}
		$own_html = trim( (string) $x( 'html' ) );

		$image = $x( 'image' );
		$image = is_array( $image ) ? ( $image['url'] ?? '' ) : (string) $image;
		$image = $image ? $image : (string) self::val( $conf, $type . '_pro_image', '' );
		$image = $image ? $image : ShopGlut_Badge_Options::picture_url( $x( 'picture' ) );
		if ( $image ) {
			$classes[] = 'sgb-picture';
		}

		$end = 0;
		if ( false !== strpos( $text, '{countdown}' ) ) {
			if ( ! empty( $box['r_to'] ) ) {
				$until = date_create( (string) $box['r_to'], wp_timezone() );
				$end   = $until ? $until->getTimestamp() : 0;
			} elseif ( $product->get_date_on_sale_to() ) {
				$end = $product->get_date_on_sale_to()->getTimestamp();
			}
		}

		$text = '' !== $own_html ? $own_html : $text;
		$text = self::translate( $text, 'badge-' . $id . '-' . $type );
		$tip  = self::translate( (string) $x( 'tooltip' ), 'tooltip-' . $id . '-' . $type );
		$tpl  = ( $product->is_type( 'variable' ) && preg_match( '/\{(percent|amount|sale_price|regular_price|price)\}/', $text ) ) ? $text : '';

		$badge = array(
			'id'          => $id,
			'type'        => $type,
			'area'        => $area,
			'text'        => self::shortcodes( self::fill_text( $text, $product ) ),
			'html'        => '' !== $own_html || false !== strpos( $text, '[' ),
			'icon'        => sanitize_key( (string) $x( 'icon' ) ),
			'tpl'         => $tpl,
			'position'    => 'product_image' === $area ? self::val( $conf, $type . '_position_image', 'top-left' ) : self::val( $conf, $type . '_position_inline', 'left' ),
			'classes'     => $classes,
			'style'       => $style,
			'image'       => $image,
			'image_width' => absint( $x( 'image_width', 80 ) ),
			'link'        => str_replace( '{product_url}', $product->get_permalink(), (string) $x( 'link' ) ),
			'link_new'    => (bool) $x( 'link_new', false ),
			'tooltip'     => self::fill_text( $tip, $product ),
			'tip_image'   => (string) ( is_array( $x( 'tooltip_image' ) ) ? ( $x( 'tooltip_image' )['url'] ?? '' ) : $x( 'tooltip_image' ) ),
			'tip_mode'    => 'click' === $x( 'tooltip_mode', 'hover' ) ? 'click' : 'hover',
			'tip_delay'   => max( 0, (int) $x( 'tooltip_delay', 0 ) ),
			'countdown'   => $end > time() ? $end : 0,
		);
		/**
		 * One badge before it is drawn. Return null to leave it out.
		 *
		 * @param array      $badge   Badge.
		 * @param array      $conf    Settings of the badge set.
		 * @param WC_Product $product Product.
		 */
		return apply_filters( 'shopglut_badge', $badge, $conf, $product );
	}

	/* ---------------------------------------------------------------------
	 * Output
	 * ------------------------------------------------------------------- */

	/**
	 * Whether any badge is set up.
	 *
	 * @return bool
	 */
	public function has_badges() {
		return (bool) $this->badges();
	}

	/**
	 * One badge.
	 *
	 * @param array $badge Badge.
	 * @return string
	 */
	private static function badge_html( $badge ) {
		$classes = '';
		foreach ( (array) ( $badge['classes'] ?? array() ) as $class ) {
			$classes .= ' ' . sanitize_html_class( $class );
		}
		if ( ! empty( $badge['image'] ) ) {
			$inner = '<img src="' . esc_url( $badge['image'] ) . '" alt="' . esc_attr( $badge['text'] ) . '" style="width:' . (int) ( ! empty( $badge['image_width'] ) ? $badge['image_width'] : 80 ) . 'px">';
		} else {
			$inner = ! empty( $badge['html'] ) ? wp_kses_post( $badge['text'] ) : esc_html( $badge['text'] );
			if ( ! empty( $badge['icon'] ) ) {
				$inner = ShopGlut_Badge_Options::icon_svg( $badge['icon'] ) . ' ' . $inner;
			}
			$inner = str_replace(
				array( '{br}', '{countdown}' ),
				array( '<br>', empty( $badge['countdown'] ) ? '' : '<span data-sg-end="' . (int) $badge['countdown'] . '"' . ( empty( $badge['boxes'] ) ? '' : ' data-sg-boxes="1"' ) . '></span>' ),
				$inner
			);
		}
		$attrs = '';
		if ( ! empty( $badge['style'] ) ) {
			$attrs .= ' style="' . esc_attr( $badge['style'] ) . '"';
		}
		if ( ! empty( $badge['link'] ) && esc_url( $badge['link'] ) ) {
			// A badge often sits inside the product's own link, so it is not an <a> element.
			$attrs .= ' role="link" tabindex="0" data-sg-href="' . esc_url( $badge['link'] ) . '"' . ( empty( $badge['link_new'] ) ? '' : ' data-sg-new="1"' );
		}
		if ( ! empty( $badge['tpl'] ) ) {
			$attrs .= ' data-sg-tpl="' . esc_attr( $badge['tpl'] ) . '"';
		}
		if ( ! empty( $badge['tooltip'] ) || ! empty( $badge['tip_image'] ) ) {
			$attrs .= ' tabindex="0" data-sg-tip="' . esc_attr( (string) ( $badge['tooltip'] ?? '' ) ) . '" data-sg-mode="' . esc_attr( (string) ( $badge['tip_mode'] ?? 'hover' ) ) . '" data-sg-delay="' . (int) ( $badge['tip_delay'] ?? 0 ) . '"';
			if ( ! empty( $badge['tip_image'] ) && esc_url( $badge['tip_image'] ) ) {
				$attrs .= ' data-sg-img="' . esc_url( $badge['tip_image'] ) . '"';
			}
		}
		return sprintf(
			'<span class="shopglut-badge shopglut-badge-%1$d shopglut-badge--%2$s%3$s"%4$s>%5$s</span>',
			(int) $badge['id'],
			esc_attr( str_replace( '_', '-', $badge['type'] ) ),
			esc_attr( $classes ),
			$attrs,
			$inner
		) . ( $badge['after'] ?? '' );
	}

	/**
	 * Badges of an area as plain spans (for inside a title, a widget or a cell).
	 *
	 * @param WC_Product $product Product.
	 * @param string     $area    Area id.
	 * @return string
	 */
	public function spans_html( $product, $area ) {
		return $product instanceof WC_Product ? implode( '', array_map( array( __CLASS__, 'badge_html' ), $this->badges_for( $product, $area ) ) ) : '';
	}

	/** @var bool Inside the mini cart's item loop. */
	private $in_mini = false;

	/** Mini cart: the badges of an item after its name. */
	public function mini_cart_name( $name, $item ) {
		if ( ! $this->in_mini || ! shopglut_get_module_setting( 'product-badges', 'show_mini_cart', false ) || empty( $item['data'] ) ) {
			return $name;
		}
		$product = wc_get_product( $item['product_id'] );
		$html    = $this->spans_html( $product, 'product_image' ) . $this->spans_html( $product, 'before_product_title' );
		if ( '' === $html ) {
			return $name;
		}
		$this->enqueue();
		return $name . ' <span class="shopglut-badges-inline shopglut-badges-widget">' . $html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in badge_html().
	}

	/** Product widgets: all badges of the product in one small row. */
	public function widget_item() {
		global $product;
		if ( ! $product instanceof WC_Product || ! shopglut_get_module_setting( 'product-badges', 'show_widgets', false ) ) {
			return;
		}
		$this->enqueue();
		$html = $this->spans_html( $product, 'product_image' ) . $this->spans_html( $product, 'before_product_title' );
		if ( '' !== $html ) {
			echo '<span class="shopglut-badges-inline shopglut-badges-widget">' . $html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in badge_html().
		}
	}

	/** Badges of one area as markup: over the image, or a row. */
	public function row_html( $product, $area ) {
		if ( 'product_image' === $area ) {
			return $this->image_html( $product );
		}
		$badges = $product instanceof WC_Product ? $this->badges_for( $product, $area ) : array();
		if ( ! $badges ) {
			return '';
		}
		$align = in_array( $badges[0]['position'], array( 'left', 'center', 'right' ), true ) ? $badges[0]['position'] : 'left';
		return '<div class="shopglut-badges-inline shopglut-badges-inline--' . esc_attr( $align ) . '">' . implode( '', array_map( array( __CLASS__, 'badge_html' ), $badges ) ) . '</div>';
	}

	/**
	 * Image badges of a product, grouped by corner.
	 *
	 * @param WC_Product|null $product Product.
	 * @return string
	 */
	public function image_html( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$groups = array();
		$whole  = ''; // Markup that covers the whole image (kept outside the position boxes).
		foreach ( $this->badges_for( $product, 'product_image' ) as $badge ) {
			$whole .= wp_kses_post( $badge['host'] ?? '' );
			if ( 'free' === $badge['position'] ) {
				// Placed by percent from the corner of the picture (ShopGlut Pro).
				$whole .= self::badge_html( $badge );
				continue;
			}
			$pos              = in_array( $badge['position'], self::POSITIONS, true ) ? $badge['position'] : 'top-left';
			$groups[ $pos ][] = self::badge_html( $badge );
		}
		$html = $whole;
		foreach ( $groups as $pos => $items ) {
			$html .= '<div class="shopglut-badges shopglut-badges--' . esc_attr( $pos ) . '">' . implode( '', $items ) . '</div>';
		}
		return $html;
	}

	/**
	 * Badges shown before the product title.
	 *
	 * @param WC_Product|null $product Product.
	 * @return string
	 */
	public function title_html( $product ) {
		return $this->row_html( $product, 'before_product_title' );
	}

	/**
	 * Classic loop: open the image wrapper.
	 *
	 * @return void
	 */
	public function loop_image_open() {
		if ( ! $this->classic_hooks() ) {
			return;
		}
		global $product;
		$badges = $this->image_html( $product );
		if ( '' === $badges ) {
			return;
		}
		echo '<div class="shopglut-badge-host">' . $badges; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in badge_html().
		$this->open = true;
	}

	/**
	 * Whether loop_image_open() opened a wrapper for the current product.
	 *
	 * @var bool
	 */
	private $open = false;

	/**
	 * Classic loop: close the image wrapper.
	 *
	 * @return void
	 */
	public function loop_image_close() {
		if ( $this->open ) {
			echo '</div>';
			$this->open = false;
		}
	}

	/**
	 * Classic single product: badges over the gallery (moved into it by a small script).
	 *
	 * @return void
	 */
	public function single_image() {
		if ( ! $this->classic_hooks() ) {
			return;
		}
		global $product;
		$badges = $this->image_html( $product );
		if ( '' !== $badges ) {
			echo '<div class="shopglut-badges-single" hidden>' . $badges . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in badge_html().
		}
	}

	/**
	 * Classic themes: badges before the product title.
	 *
	 * @return void
	 */
	public function before_title() {
		if ( ! $this->classic_hooks() ) {
			return;
		}
		global $product;
		echo $this->title_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in badge_html().
	}

	/**
	 * Product of a block (from its context).
	 *
	 * @param WP_Block|null $instance Block.
	 * @return WC_Product|null
	 */
	private static function block_product( $instance ) {
		$id = ( $instance && isset( $instance->context['postId'] ) ) ? (int) $instance->context['postId'] : 0;
		if ( ! $id || 'product' !== get_post_type( $id ) ) {
			return null;
		}
		$product = wc_get_product( $id );
		return $product ? $product : null;
	}

	/**
	 * Block themes: Product Image block (Product Collection, related products…).
	 *
	 * @param string   $html     Block HTML.
	 * @param array    $block    Parsed block.
	 * @param WP_Block $instance Block instance.
	 * @return string
	 */
	public function block_image( $html, $block, $instance = null ) {
		$badges = $this->image_html( self::block_product( $instance ) );
		return '' === $badges ? $html : '<div class="shopglut-badge-host">' . $badges . $html . '</div>';
	}

	/**
	 * Block themes: single product gallery block.
	 *
	 * @param string   $html     Block HTML.
	 * @param array    $block    Parsed block.
	 * @param WP_Block $instance Block instance.
	 * @return string
	 */
	public function block_gallery( $html, $block, $instance = null ) {
		$product = self::block_product( $instance );
		if ( ! $product ) {
			global $product;
		}
		$badges = $this->image_html( $product );
		return '' === $badges ? $html : '<div class="shopglut-badge-host">' . $badges . $html . '</div>';
	}

	/**
	 * Block themes: badges before a product's title.
	 *
	 * @param string   $html     Block HTML.
	 * @param array    $block    Parsed block.
	 * @param WP_Block $instance Block instance.
	 * @return string
	 */
	public function block_title( $html, $block, $instance = null ) {
		return $this->title_html( self::block_product( $instance ) ) . $html;
	}

	/**
	 * Hide WooCommerce's "Sale!" flash when a sale badge replaces it.
	 *
	 * @param string $html Flash HTML.
	 * @return string
	 */
	public function sale_flash( $html ) {
		return $this->hides_sale() ? '' : $html;
	}

	private function hides_sale() {
		$mode = shopglut_get_module_setting( 'product-badges', 'hide_sale', 'auto' );
		return 'always' === $mode || ( 'auto' === $mode && $this->uses_type( 'sale' ) );
	}

	/* ---------------------------------------------------------------------
	 * Styles
	 * ------------------------------------------------------------------- */

	/**
	 * Print the badge styles (only when badges exist).
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( wp_style_is( 'shopglut-badges' ) || ( ! $this->badges() && ! get_option( 'shopglut_own_badges' ) ) ) {
			return;
		}
		wp_register_style( 'shopglut-badges', false, array(), SHOPGLUT_VERSION );
		wp_enqueue_style( 'shopglut-badges' );
		wp_add_inline_style( 'shopglut-badges', $this->css() );

		// Classic single product: put the badges inside the gallery so they sit on the image.
		wp_register_script( 'shopglut-badges', false, array(), SHOPGLUT_VERSION, true );
		wp_enqueue_script( 'shopglut-badges' );
		wp_add_inline_script( 'shopglut-badges', "document.querySelectorAll('.shopglut-badges-single').forEach(function(b){var g=b.parentNode.querySelector('.woocommerce-product-gallery');if(g){g.classList.add('shopglut-badge-host');while(b.firstChild){g.appendChild(b.firstChild);}}b.remove();});" );
		// The badge follows the chosen variation: {percent}, {amount}, {price}, {sale_price} and {regular_price}.
		$cur = array( 's' => html_entity_decode( get_woocommerce_currency_symbol() ), 'd' => wc_get_price_decimals(), 'dp' => wc_get_price_decimal_separator(), 'tp' => wc_get_price_thousand_separator(), 'f' => get_option( 'woocommerce_currency_pos', 'left' ) );
		wp_add_inline_script( 'shopglut-badges', 'window.shopglutBadgeCur=' . wp_json_encode( $cur ) . ";(function(){var c=window.shopglutBadgeCur;function m(n){var p=Math.abs(n).toFixed(c.d).split('.');p[0]=p[0].replace(/\\B(?=(\\d{3})+(?!\\d))/g,c.tp);var v=p.join(c.d>0?c.dp:'');var f=c.f;return f==='right'?v+c.s:f==='left_space'?c.s+' '+v:f==='right_space'?v+' '+c.s:c.s+v}function upd(v){document.querySelectorAll('.shopglut-badge[data-sg-tpl]').forEach(function(b){if(!b.hasAttribute('data-sg-orig'))b.setAttribute('data-sg-orig',b.innerHTML);var t=b.getAttribute('data-sg-tpl');var r=parseFloat(v.display_regular_price),s=parseFloat(v.display_price);var pc=r>s?Math.round((r-s)/r*100):0;if(!pc&&/\\{(percent|amount)\\}/.test(t)){b.style.display='none';return}b.style.display='';var out=t.replace(/\\{percent\\}/g,pc).replace(/\\{amount\\}/g,m(r-s)).replace(/\\{price\\}|\\{sale_price\\}/g,m(s)).replace(/\\{regular_price\\}/g,m(r));var i=b.querySelector('.sgb-icon');b.textContent=out;if(i)b.insertBefore(i,b.firstChild)})}function back(){document.querySelectorAll('.shopglut-badge[data-sg-orig]').forEach(function(b){b.innerHTML=b.getAttribute('data-sg-orig');b.style.display=''})}if(window.jQuery){jQuery(document).on('found_variation','form.variations_form',function(e,v){upd(v)}).on('reset_data','form.variations_form',back)}})();" );
		// Tooltips: on hover or click, with a delay and an optional picture.
		wp_add_inline_script( 'shopglut-badges', "(function(){var t=null,w=null;function off(){clearTimeout(w);if(t){t.remove();t=null}}function on(b){off();var s=function(){var e=document.createElement('div');e.className='sg-tip';if(b.dataset.sgImg){var i=document.createElement('img');i.src=b.dataset.sgImg;e.appendChild(i)}var x=document.createElement('span');x.textContent=b.dataset.sgTip||'';e.appendChild(x);document.body.appendChild(e);var r=b.getBoundingClientRect();e.style.left=Math.max(6,r.left+scrollX+r.width/2-e.offsetWidth/2)+'px';e.style.top=(r.bottom+scrollY+8)+'px';t=e};var d=parseInt(b.dataset.sgDelay||0,10);d>0?w=setTimeout(s,d):s()}document.addEventListener('mouseover',function(e){var b=e.target.closest&&e.target.closest('[data-sg-tip],[data-sg-img]');if(b&&b.dataset.sgMode!=='click')on(b)});document.addEventListener('mouseout',function(e){var b=e.target.closest&&e.target.closest('[data-sg-tip],[data-sg-img]');if(b&&b.dataset.sgMode!=='click')off()});document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('[data-sg-tip],[data-sg-img]');if(b&&b.dataset.sgMode==='click'){t?off():on(b)}else off()});document.addEventListener('focusin',function(e){var b=e.target.closest&&e.target.closest('[data-sg-tip],[data-sg-img]');if(b&&b.dataset.sgMode!=='click')on(b)});document.addEventListener('focusout',off)})();" );
		// Linked badges and countdowns.
		wp_add_inline_script( 'shopglut-badges', "(function(){function go(e){var b=e.target.closest&&e.target.closest('[data-sg-href]');if(!b||(e.type==='keydown'&&e.key!=='Enter'))return;e.preventDefault();e.stopPropagation();if(b.dataset.sgNew){window.open(b.dataset.sgHref,'_blank','noopener');}else{location.href=b.dataset.sgHref;}}document.addEventListener('click',go,true);document.addEventListener('keydown',go,true);function p(n){return(n<10?'0':'')+n}function tick(){document.querySelectorAll('[data-sg-end]').forEach(function(el){var s=Math.max(0,Math.floor(el.dataset.sgEnd-Date.now()/1000)),d=Math.floor(s/86400);if(el.dataset.sgBoxes){el.innerHTML='<i>'+d+'<small>d</small></i><i>'+p(Math.floor(s%86400/3600))+'<small>h</small></i><i>'+p(Math.floor(s%3600/60))+'<small>m</small></i><i>'+p(s%60)+'<small>s</small></i>'}else{el.textContent=(d?d+'d ':'')+p(Math.floor(s%86400/3600))+':'+p(Math.floor(s%3600/60))+':'+p(s%60)}})}tick();setInterval(tick,1000)})();" );
	}

	/**
	 * Badge CSS: layout plus one rule per badge and type.
	 *
	 * @return string
	 */
	private function css() {
		$css  = '.shopglut-badge-host{position:relative}';
		$css .= '.shopglut-badges{position:absolute;z-index:9;display:flex;flex-direction:column;gap:6px;pointer-events:none;max-width:calc(100% - 20px)}';
		$css .= '.shopglut-badges--top-left{top:10px;left:10px;align-items:flex-start}.shopglut-badges--top-right{top:10px;right:10px;align-items:flex-end}';
		$css .= '.shopglut-badges--top-center{top:10px;left:50%;transform:translateX(-50%);align-items:center}';
		$css .= '.shopglut-badges--bottom-left{bottom:10px;left:10px;align-items:flex-start}.shopglut-badges--bottom-right{bottom:10px;right:10px;align-items:flex-end}';
		$css .= '.shopglut-badges--bottom-center{bottom:10px;left:50%;transform:translateX(-50%);align-items:center}';
		$css .= '.shopglut-badges-inline{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}.shopglut-badges-inline--center{justify-content:center}.shopglut-badges-inline--right{justify-content:flex-end}';
		$css .= '.shopglut-badges--middle-left,.shopglut-badges--middle-right,.shopglut-badges--middle-center{top:50%;transform:translateY(-50%)}.shopglut-badges--middle-left{left:10px;align-items:flex-start}.shopglut-badges--middle-right{right:10px;align-items:flex-end}.shopglut-badges--middle-center{left:50%;transform:translate(-50%,-50%);align-items:center}';
		$css .= '.shopglut-badge{display:inline-block;line-height:1.2;text-align:center;white-space:nowrap;box-sizing:border-box;font-size:12px;font-weight:700}';
		$css .= '.shopglut-badge[data-sg-href],.shopglut-badge[title]{pointer-events:auto}.shopglut-badge[data-sg-href]{cursor:pointer}.shopglut-badge.sgb-picture{background:none!important;padding:0!important;border:0!important;box-shadow:none!important}.shopglut-badge.sgb-picture img{max-width:100%;height:auto;display:block}';
		$css .= '.shopglut-badges--top-bar{top:0;left:0;right:0;max-width:none;align-items:stretch}.shopglut-badges--bottom-bar{bottom:0;left:0;right:0;max-width:none;align-items:stretch}.shopglut-badges--top-bar .shopglut-badge,.shopglut-badges--bottom-bar .shopglut-badge{width:100%;border-radius:0!important}';
		$css .= '.shopglut-badges--left-edge{top:50%;left:0;transform:translateY(-50%);max-width:none}.shopglut-badges--right-edge{top:50%;right:0;transform:translateY(-50%);max-width:none}.shopglut-badges--left-edge .shopglut-badge,.shopglut-badges--right-edge .shopglut-badge{writing-mode:vertical-rl}.shopglut-badges--left-edge .shopglut-badge{transform:rotate(180deg)}';
		$css .= '.shopglut-badge-host .sgb-hover{opacity:0;transition:opacity .2s}.shopglut-badge-host:hover .sgb-hover,.shopglut-badge-host:focus-within .sgb-hover{opacity:1}@media(hover:none){.shopglut-badge-host .sgb-hover{opacity:1}}';
		$css .= '.sg-tip{position:absolute;z-index:99999;max-width:240px;padding:8px 10px;border-radius:6px;background:#111827;color:#fff;font:400 12px/1.4 system-ui,sans-serif;box-shadow:0 6px 20px rgba(0,0,0,.25);pointer-events:none}.sg-tip img{display:block;max-width:100%;height:auto;margin-bottom:6px;border-radius:4px}.shopglut-badge[data-sg-tip],.shopglut-badge[data-sg-img]{pointer-events:auto}';
		$css .= '.shopglut-badge .sgb-icon{vertical-align:-.15em;margin-right:2px}.shopglut-badge.sgb-free{position:absolute;z-index:9}.shopglut-badges-widget{display:flex;flex-wrap:wrap;margin:4px 0}.shopglut-badge.sgb-picture img{display:block;max-width:100%;height:auto}';
		$gap  = absint( shopglut_get_module_setting( 'product-badges', 'gap', 6 ) );
		$css .= '.shopglut-badges,.shopglut-badges-inline{gap:' . $gap . 'px}';
		if ( 'row' === shopglut_get_module_setting( 'product-badges', 'direction', 'column' ) ) {
			$css .= '.shopglut-badges{flex-direction:row;flex-wrap:wrap}';
		}
		$scale = max( 30, min( 150, absint( shopglut_get_module_setting( 'product-badges', 'mobile_scale', 85 ) ) ) );
		$css  .= '@media(max-width:768px){.shopglut-badges .shopglut-badge{zoom:' . ( $scale / 100 ) . '}.shopglut-badge.sgb-only-desktop{display:none!important}' . ( shopglut_get_module_setting( 'product-badges', 'mobile_hide', false ) ? '.shopglut-badges,.shopglut-badges-inline{display:none!important}' : '' ) . '}';
		$css  .= '@media(min-width:769px){.shopglut-badge.sgb-only-mobile{display:none!important}}';
		if ( shopglut_get_module_setting( 'product-badges', 'hide_oos', false ) ) {
			$css .= '.ast-shop-product-out-of-stock,.woocommerce .out-of-stock-badge,.woocommerce ul.products li.product .soldout{display:none!important}';
		}
		if ( $this->hides_sale() ) {
			$css .= '.wc-block-components-product-sale-badge,.wp-block-woocommerce-product-sale-badge,.woocommerce span.onsale,.ast-onsale-card,.ast-on-card-button.ast-onsale-card{display:none!important}';
		}

		foreach ( $this->badges() as $id => $box ) {
			$conf = self::conf( $box );
			foreach ( $box['badge_type'] as $type ) {
				$type = sanitize_key( $type );
				$p    = $type . '_badge_';
				$base = wp_list_pluck( ShopGlut_Module_Product_Badges::more_types(), 2 ) + array( 'new' => '#008000', 'out_of_stock' => '#666666' );
				$bg   = sanitize_hex_color( (string) self::val( $conf, $p . 'bg_color', $base[ $type ] ?? '#ff0000' ) );
				$css .= sprintf( '.shopglut-badge-%d.shopglut-badge--%s{', (int) $id, esc_attr( str_replace( '_', '-', $type ) ) );
				$text_color = sanitize_hex_color( (string) self::val( $conf, $p . 'text_color', '#ffffff' ) );
				if ( self::val( $conf, $type . '_x_auto_text', false ) && $bg ) {
					$rgb        = sscanf( strlen( $bg ) === 4 ? '#' . $bg[1] . $bg[1] . $bg[2] . $bg[2] . $bg[3] . $bg[3] : $bg, '#%02x%02x%02x' );
					$text_color = ( 0.299 * $rgb[0] + 0.587 * $rgb[1] + 0.114 * $rgb[2] ) > 160 ? '#111111' : '#ffffff';
				}
				$css .= 'color:' . $text_color . ';';
				$css .= 'font-size:' . absint( self::val( $conf, $p . 'font_size', 12 ) ) . 'px;';
				$css .= 'font-weight:' . absint( self::val( $conf, $p . 'font_weight', 700 ) ) . ';';
				$css .= 'text-transform:' . sanitize_key( (string) self::val( $conf, $p . 'text_transform', 'uppercase' ) ) . ';';
				$css .= 'padding:' . absint( self::val( $conf, $p . 'padding_v', 5 ) ) . 'px ' . absint( self::val( $conf, $p . 'padding_h', 10 ) ) . 'px;';
				$css .= 'border-radius:' . absint( self::val( $conf, $p . 'border_radius', 3 ) ) . 'px;';
				$gradient = sanitize_hex_color( (string) self::val( $conf, $p . 'gradient_color', '' ) );
				$css     .= ( self::val( $conf, $p . 'enable_gradient', false ) && $gradient )
					? 'background:linear-gradient(135deg,' . $bg . ',' . $gradient . ');'
					: 'background:' . $bg . ';';
				$border = absint( self::val( $conf, $p . 'border_width', 0 ) );
				if ( $border ) {
					$css .= 'border:' . $border . 'px solid ' . sanitize_hex_color( (string) self::val( $conf, $p . 'border_color', '#000000' ) ) . ';';
				}
				if ( self::val( $conf, $p . 'enable_shadow', false ) ) {
					$shadow = preg_replace( '/[^a-zA-Z0-9#(),.\s%]/', '', (string) self::val( $conf, $p . 'shadow_color', 'rgba(0,0,0,.2)' ) );
					$css   .= 'box-shadow:0 2px ' . absint( self::val( $conf, $p . 'shadow_blur', 4 ) ) . 'px ' . $shadow . ';';
				}
				$css .= '}';
			}
		}
		// After the type rules, so a shape wins over the type's padding and corners.
		$css .= ShopGlut_Badge_Options::shape_css();
		/** More badge styles. */
		return $css . apply_filters( 'shopglut_badge_css', '' ) . wp_strip_all_tags( (string) shopglut_get_module_setting( 'product-badges', 'css', '' ) );
	}
}
