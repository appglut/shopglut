<?php
/**
 * Product Badges: sale, new, out-of-stock and custom badges on product images and titles.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Product_Badges class.
 */
class ShopGlut_Module_Product_Badges extends ShopGlut_Module {

	/** Version of the picture files: changes when they are redrawn, so browsers load the new ones. */
	const ART = '3';

	/**
	 * Module ID.
	 *
	 * @return string
	 */
	public function id() {
		return 'product-badges';
	}

	/**
	 * Module info.
	 *
	 * @return array
	 */
	public function info() {
		return array(
			'title'        => __( 'Product Badges', 'shopglut' ),
			'description'  => __( 'Sale, new, out-of-stock and custom badges with conditions, positions and full styling.', 'shopglut' ),
			'icon'         => 'faTags',
			'category'     => 'product',
			'order'        => 70,
			'layouts'      => true,
			'layout_label' => __( 'Badge', 'shopglut' ),
			'layouts_label' => __( 'Badges', 'shopglut' ),
			'features'     => array(
				__( 'Unlimited badge sets: sale, new, out of stock, backorder, low stock, featured, best seller and custom', 'shopglut' ),
				__( '144 ready-made pictures, 33 ready-made designs, 16 shapes, 14 icons and your own pictures', 'shopglut' ),
				__( '13 image positions, 10 places on the page, pixel offsets, rotation, flip, size, hover-only and layers', 'shopglut' ),
				__( 'Text variables for price, discount, discount range, stock, rating, category and countdown; follows the chosen variation', 'shopglut' ),
				__( 'Condition builder with AND / OR, rules by product, brand, attribute, price, stock, page, role, months, weeks and dates, with exclusions', 'shopglut' ),
				__( 'Your own HTML and CSS, shortcodes, tooltips with pictures, links, product list filter, widgets, mini cart, WPML and Polylang', 'shopglut' ),
			),
			'pro_features' => array(
				__( '144 more ready-made pictures (the same wording as the free ones, in richer designs) and 54 more designs', 'shopglut' ),
				__( 'Ten movements, 3D tilt, glow ring, and drag and drop position on the picture', 'shopglut' ),
				__( 'Inside-the-title place', 'shopglut' ),
				__( 'More conditions: customer, cart, purchases, country, device, page, seller, membership, ACF, any taxonomy and pricing rules', 'shopglut' ),
				__( 'Calculated text, countdown boxes, evergreen countdown and stock bar', 'shopglut' ),
			),
		);
	}

	/**
	 * The badge templates: the text badge, then every ready-made picture. Each opens the editor with its picture
	 * chosen. The Pro pictures show here locked until ShopGlut Pro is active.
	 *
	 * @return array
	 */
	public function templates() {
		require_once $this->dir . 'frontend/class-shopglut-badge-options.php';
		$out = array(
			'badge' => array(
				'title'       => __( 'Badge', 'shopglut' ),
				'description' => __( 'Text badge with conditions and styling.', 'shopglut' ),
				'image'       => $this->url . 'images/badge-text.svg?v=' . self::ART,
			),
		);
		foreach ( self::free_pictures() as $id => $name ) {
			$out[ 'pic-' . $id ] = array(
				'title'       => $name,
				'description' => __( 'Ready-made picture badge. Choose when it shows in the editor.', 'shopglut' ),
				'image'       => $this->url . 'images/pictures/' . $id . '.svg?v=' . self::ART,
			);
		}
		$pro = include $this->dir . 'frontend/pro-pictures.php';
		foreach ( $pro as $id => $name ) {
			$out[ 'pic-pro-' . $id ] = array(
				'title'       => $name,
				'description' => __( 'Ready-made picture badge (Pro).', 'shopglut' ),
				'image'       => $this->url . 'images/pro-previews/' . $id . '.svg?v=' . self::ART,
				'pro'         => true,
			);
		}
		return $out;
	}

	/** The free pictures: id => name (the Pro ones, added by a filter, are left out). */
	public static function free_pictures() {
		static $list = null;
		if ( null === $list ) {
			$list = array();
			foreach ( ShopGlut_Badge_Options::pictures() as $id => $name ) {
				if ( 0 !== strpos( $id, 'pro-' ) ) {
					$list[ $id ] = is_array( $name ) ? $name[0] : $name;
				}
			}
		}
		return $list;
	}

	/** Which badge type a picture belongs to, from its name: sale, new, sold out… else always shown. */
	public static function picture_type( $id ) {
		$id  = (string) preg_replace( '/^pro-/', '', $id );
		$map = array(
			'/^(sale|big-sale|flash-sale|clearance|special-offer|hot-deal|deal-of-day|save-more|cashback|final-sale|black-friday|cyber-monday|\d+-off|\d+off)/' => 'sale',
			'/^(new|just-in|restocked|back-in-stock)/'                    => 'new',
			'/^(sold-out)/'                                               => 'out_of_stock',
			'/^(last-one|last-chance)/'                                   => 'low_stock',
			'/^(pre-order|coming-soon)/'                                  => 'backorder',
			'/^(best-seller)/'                                            => 'bestseller',
			'/^(featured|staff-pick|exclusive|premium)/'                  => 'featured',
		);
		foreach ( $map as $re => $type ) {
			if ( preg_match( $re, $id ) ) {
				return $type;
			}
		}
		return 'custom';
	}

	/** A new badge set made from a picture template starts with that picture and its badge type. */
	public static function seed_picture_template( $settings, $module, $template ) {
		if ( ! $module || 'product-badges' !== $module->id() || 0 !== strpos( (string) $template, 'pic-' ) ) {
			return $settings;
		}
		$picture = substr( (string) $template, 4 );
		$type    = self::picture_type( $picture );
		return array(
			'shopglut_product_badge_settings' => array(
				'enable_badge'          => true,
				'display-locations'     => array( 'All Products' ),
				'badge_type'            => array( $type ),
				'product_badge-settings' => array( $type . '_x_picture' => $picture ),
			),
		);
	}

	/**
	 * Layout options.
	 *
	 * @param string $template Template ID.
	 * @param array  $layout   Layout row.
	 * @return array
	 */
	public function layout_sections( $template, $layout ) {
		require_once $this->dir . 'frontend/class-shopglut-badge-options.php';
		return self::extend( self::add_types( $this->schema( $this->dir . 'settings/badge.php' ) ) );
	}

	/** Add the shared fields to every type tab, and the set rules after the tabs. */
	public static function extend( $fields ) {
		foreach ( $fields as $key => $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			if ( 'fieldset' === ( $field['type'] ?? '' ) && 'shopglut_product_badge_settings' === ( $field['id'] ?? '' ) ) {
				foreach ( $field['fields'] as $i => $inner ) {
					if ( 'product_badge-settings' !== ( $inner['id'] ?? '' ) ) {
						continue;
					}
					foreach ( $inner['tabs'] as $t => $tab ) {
						$type = self::tab_type( $tab );
						if ( ! $type ) {
							continue;
						}
						foreach ( $tab['fields'] as $n => $sub ) {
							$id = $sub['id'] ?? '';
							if ( $type . '_display_area' === $id ) {
								$tab['fields'][ $n ]['options'] = ShopGlut_Badge_Options::areas();
							} elseif ( $type . '_position_image' === $id ) {
								$tab['fields'][ $n ]['options'] = ShopGlut_Badge_Options::image_positions();
							}
						}
						$field['fields'][ $i ]['tabs'][ $t ]['fields'] = array_merge( $tab['fields'], ShopGlut_Badge_Options::type_fields( $type ), ShopGlut_Badge_Options::rule_fields( $type ) );
					}
				}
				$field['fields'] = array_merge( $field['fields'], ShopGlut_Badge_Options::set_fields() );
			} else {
				$field = self::extend( $field );
			}
			$fields[ $key ] = $field;
		}
		return $fields;
	}

	/** The badge type of an editor tab, from its condition (plain or normalized form). */
	public static function tab_type( $tab ) {
		$dep = $tab['dependency'] ?? array();
		$dep = is_array( $dep[0] ?? null ) ? $dep[0] : $dep;
		return (string) ( $dep[2] ?? '' );
	}

	/** Module settings. */
	public function settings_sections() {
		require_once $this->dir . 'frontend/class-shopglut-badge-options.php';
		return ShopGlut_Badge_Options::settings();
	}

	/** Badge types added to the three of the settings file: type => name, default text, default color. */
	public static function more_types() {
		return array(
			'featured'   => array( __( 'Featured', 'shopglut' ), __( 'Featured', 'shopglut' ), '#7c3aed' ),
			'bestseller' => array( __( 'Best seller', 'shopglut' ), __( 'Best seller', 'shopglut' ), '#b45309' ),
			'backorder'  => array( __( 'On backorder', 'shopglut' ), __( 'Pre-order', 'shopglut' ), '#1d4ed8' ),
			'low_stock'  => array( __( 'Low stock', 'shopglut' ), __( 'Only {stock} left', 'shopglut' ), '#c2410c' ),
			'custom'     => array( __( 'Custom (always shown)', 'shopglut' ), __( 'New collection', 'shopglut' ), '#111827' ),
		);
	}

	/**
	 * Put the extra types and their settings into the editor's sections.
	 *
	 * @param array $fields Sections or fields, at any depth.
	 * @return array
	 */
	public static function add_types( $fields ) {
		foreach ( $fields as $key => $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$id = isset( $field['id'] ) ? $field['id'] : '';
			if ( 'badge_type' === $id ) {
				foreach ( self::more_types() as $type => $info ) {
					$field['options'][ $type ] = $info[0];
				}
				$field['desc'] = __( 'Text can hold {percent}, {amount}, {stock}, {price}, {regular_price}, {sale_price}, {currency}, {sku}, {days_left}, {rating}, {reviews}, {sales}, {category}, {tag}, {brand}, {countdown} and {br}.', 'shopglut' );
			} elseif ( 'product_badge-settings' === $id && isset( $field['tabs'] ) ) {
				foreach ( self::more_types() as $type => $info ) {
					$field['tabs'][] = self::type_tab( $type, $info );
				}
			} else {
				$field = self::add_types( $field );
			}
			$fields[ $key ] = $field;
		}
		return $fields;
	}

	private static function type_tab( $type, $info ) {
		$f = static function ( $key, $kind, $title, $default, $extra = array() ) use ( $type ) {
			return array( 'id' => $type . '_' . $key, 'type' => $kind, 'title' => $title, 'default' => $default ) + $extra;
		};
		$fields = array(
			$f( 'badge_text', 'text', __( 'Badge text', 'shopglut' ), $info[1] ),
		);
		if ( 'bestseller' === $type ) {
			$fields[] = $f( 'top', 'number', __( 'The best selling products counted as best sellers', 'shopglut' ), 10 );
		}
		if ( 'low_stock' === $type ) {
			$fields[] = $f( 'at', 'number', __( 'Show when stock is at or below', 'shopglut' ), 5 );
		}
		$fields = array_merge(
			$fields,
			array(
				$f( 'display_area', 'select', __( 'Show it', 'shopglut' ), 'product_image', array( 'options' => array( 'product_image' => __( 'On the picture', 'shopglut' ), 'before_product_title' => __( 'Before the title', 'shopglut' ) ) ) ),
				$f( 'position_image', 'select', __( 'Corner of the picture', 'shopglut' ), 'top-left', array( 'options' => array( 'top-left' => __( 'Top left', 'shopglut' ), 'top-center' => __( 'Top center', 'shopglut' ), 'top-right' => __( 'Top right', 'shopglut' ), 'bottom-left' => __( 'Bottom left', 'shopglut' ), 'bottom-center' => __( 'Bottom center', 'shopglut' ), 'bottom-right' => __( 'Bottom right', 'shopglut' ) ) ) ),
				$f( 'position_inline', 'select', __( 'Before the title: side', 'shopglut' ), 'left', array( 'options' => array( 'left' => __( 'Left', 'shopglut' ), 'center' => __( 'Center', 'shopglut' ), 'right' => __( 'Right', 'shopglut' ) ) ) ),
				$f( 'badge_text_color', 'color', __( 'Text color', 'shopglut' ), '#ffffff' ),
				$f( 'badge_bg_color', 'color', __( 'Background color', 'shopglut' ), $info[2] ),
				$f( 'badge_font_size', 'number', __( 'Text size (px)', 'shopglut' ), 12 ),
				$f( 'badge_border_radius', 'number', __( 'Round corners (px)', 'shopglut' ), 3 ),
			)
		);
		$fields = array_merge( $fields, ShopGlut_Badge_Options::style_fields( $type ) );
		/** Settings of one badge type. Pro adds shapes and more. */
		return array( 'title' => $info[0], 'icon' => 'fas fa-tag', 'dependency' => array( array( 'badge_type', 'any', $type ) ), 'fields' => (array) apply_filters( 'shopglut_badge_type_fields', $fields, $type ) );
	}

	/**
	 * Front end: badges on product images and before titles.
	 *
	 * @return void
	 */
	/**
	 * Badge places of page designs.
	 *
	 * @return array
	 */
	public function design_slots() {
		return array(
			'badges'      => array( $this, 'design_badges' ),
			'card_badges' => array( $this, 'design_badges' ),
		);
	}

	/** With no badge set up, a design keeps its own sale and sold out flag. */
	public function design_slot_ready( $slot ) {
		return ! empty( $GLOBALS['shopglut_product_badges'] ) && $GLOBALS['shopglut_product_badges']->has_badges();
	}

	/**
	 * Badges of a product: over the photo, or before the title.
	 *
	 * @param WC_Product|null      $product Product.
	 * @param ShopGlut_Design_View $view    View.
	 * @param string               $spot    image | title.
	 * @return string
	 */
	public function design_badges( $product, $view, $spot ) {
		if ( empty( $GLOBALS['shopglut_product_badges'] ) ) {
			return '';
		}
		$badges = $GLOBALS['shopglut_product_badges'];
		return 'title' === $spot ? $badges->title_html( $product ) : $badges->image_html( $product );
	}

	public function boot() {
		add_filter( 'shopglut_new_layout_settings', array( __CLASS__, 'seed_picture_template' ), 10, 3 );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once $this->dir . 'frontend/class-shopglut-badge-options.php';
		require_once $this->dir . 'frontend/class-shopglut-badge-product.php';
		require_once $this->dir . 'frontend/class-shopglut-product-badges.php';
		if ( is_admin() ) {
			new ShopGlut_Badge_Product();
		}
		$GLOBALS['shopglut_product_badges'] = new ShopGlut_Product_Badges();
	}
}

return 'ShopGlut_Module_Product_Badges';
