<?php
/**
 * Module settings of one product page design.
 *
 * The layout editor of a product design has one section for every module that belongs on a product page.
 * Each design stores only what it changes (settings['sgm_{module}']); an empty value means "same as the
 * module's own settings". The values apply only while that design draws a product page:
 *
 *   - show      "off" hides the module on this design;
 *   - style     the module look (ShopGlut_Module_Designs);
 *   - o_{key}   replaces the module setting {key};
 *   - Wishlist  uses its own place settings ({area}__{field}, see ShopGlut_Presentation).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Design_Modules class.
 */
class ShopGlut_Design_Modules {

	/** Prefix of the layout settings keys. */
	const PREFIX = 'sgm_';

	/** Wishlist places a product design can set. */
	const WISHLIST_AREAS = array( 'product', 'card_related' );

	/**
	 * Layout of this request (false: not looked up yet).
	 *
	 * @var array|null|false
	 */
	private static $layout = false;

	/**
	 * Guard against the lookup asking for itself.
	 *
	 * @var bool
	 */
	private static $looking = false;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'shopglut_layout_sections', array( __CLASS__, 'layout_sections' ), 9, 3 );
		add_filter( 'shopglut_module_setting', array( __CLASS__, 'setting' ), 10, 3 );
		add_filter( 'shopglut_module_options', array( __CLASS__, 'options' ), 10, 2 );
		add_filter( 'shopglut_presentation', array( __CLASS__, 'wishlist' ), 10, 4 );
	}

	/**
	 * Product page modules, in the order of the editor.
	 *
	 * Each: note (where it shows), hide (can be hidden per design), fields (module setting => array( type,
	 * title, default, options )).
	 *
	 * @return array
	 */
	public static function registry() {
		$f = static function ( $type, $title, $default = '', $options = array() ) {
			return compact( 'type', 'title', 'default', 'options' );
		};
		$map = array(
			'wishlist'           => array(
				'note' => __( 'The heart button of the product and of the related product cards.', 'shopglut' ),
				'hide' => false,
			),
			'product-comparison' => array( 'note' => __( 'A Compare button on the product and on related product cards.', 'shopglut' ) ),
			'quick-view'         => array( 'note' => __( 'A Quick view button on related and recently viewed product cards.', 'shopglut' ) ),
			'product-swatches'   => array(
				'note'   => __( 'Swatches instead of variation dropdowns. They need an active layout in Variation Swatches.', 'shopglut' ),
				'fields' => array( 'layout' => $f( 'select', __( 'Swatch layout', 'shopglut' ), '', self::layouts_of( 'product-swatches' ) ) ),
			),
			'size-chart'         => array(
				'note'   => __( 'A link near Add to cart that opens the size table.', 'shopglut' ),
				'fields' => array(
					'link_text' => $f( 'text', __( 'Link text', 'shopglut' ), __( 'Size chart', 'shopglut' ) ),
					'title'     => $f( 'text', __( 'Popup title', 'shopglut' ), __( 'Size chart', 'shopglut' ) ),
					'chart'     => $f( 'textarea', __( 'Chart (one row per line, cells split with |). A product’s own chart still wins.', 'shopglut' ) ),
					'note'      => $f( 'textarea', __( 'Note under the table', 'shopglut' ) ),
				),
			),
			'product-badges'     => array(
				'note'   => __( 'Badges on the gallery and on product cards. They need an active badge in Product Badges.', 'shopglut' ),
				'fields' => array( 'layout' => $f( 'select', __( 'Badge', 'shopglut' ), '', self::layouts_of( 'product-badges' ) ) ),
			),
			'urgency'            => array(
				'note'   => __( 'Sale countdown and low stock message.', 'shopglut' ),
				'fields' => array(
					'countdown'      => $f( 'switch', __( 'Sale countdown', 'shopglut' ), 1 ),
					'countdown_text' => $f( 'text', __( 'Countdown text', 'shopglut' ), __( 'Sale ends in', 'shopglut' ) ),
					'low_stock'      => $f( 'switch', __( 'Low stock message', 'shopglut' ), 1 ),
					'low_stock_at'   => $f( 'number', __( 'Show when stock is at most', 'shopglut' ), 5 ),
					'low_stock_text' => $f( 'text', __( 'Low stock text ({stock} = number left)', 'shopglut' ), __( 'Only {stock} left in stock, order soon!', 'shopglut' ) ),
				),
			),
			'product-video'      => array(
				'note'   => __( 'Shows on products that have a video URL.', 'shopglut' ),
				'fields' => array(
					'position'  => $f(
						'select',
						__( 'Position', 'shopglut' ),
						'after_gallery',
						array(
							'after_gallery' => __( 'Under the product images', 'shopglut' ),
							'tab'           => __( 'In a Video tab', 'shopglut' ),
							'summary'       => __( 'Under the add to cart button', 'shopglut' ),
						)
					),
					'tab_title' => $f( 'text', __( 'Video tab title', 'shopglut' ), __( 'Video', 'shopglut' ) ),
				),
			),
			'file-preview'       => array(
				'note'   => __( 'Shows on products that have preview files.', 'shopglut' ),
				'fields' => array(
					'position'  => $f(
						'select',
						__( 'Position', 'shopglut' ),
						'tab',
						array(
							'tab'         => __( 'In a product tab', 'shopglut' ),
							'summary'     => __( 'Under add to cart', 'shopglut' ),
							'before_tabs' => __( 'Above the tabs, full width', 'shopglut' ),
							'after_tabs'  => __( 'Under the tabs, full width', 'shopglut' ),
							'gallery'     => __( 'In one gallery with the product pictures', 'shopglut' ),
						)
					),
					'tab_title' => $f( 'text', __( 'Tab title', 'shopglut' ), __( 'File Preview', 'shopglut' ) ),
					'heading'   => $f( 'text', __( 'Heading over the file list', 'shopglut' ), __( 'Preview files', 'shopglut' ) ),
					'list_look' => $f(
						'select',
						__( 'File list look', 'shopglut' ),
						'classic',
						array(
							'classic' => __( 'List with icons', 'shopglut' ),
							'cards'   => __( 'Cards', 'shopglut' ),
							'pills'   => __( 'Pill buttons', 'shopglut' ),
							'hero'    => __( 'Viewer first, files under it', 'shopglut' ),
							'sidebar' => __( 'Files on the left, viewer on the right', 'shopglut' ),
						)
					),
				),
			),
			'custom-fields'      => array( 'note' => __( 'Your own fields, in the place each field group is set to (ShopGlut › Custom Fields).', 'shopglut' ) ),
			'brands'             => array(
				'note'   => __( 'The brand under the product name, on products that have a brand.', 'shopglut' ),
				'fields' => array(
					'single_display' => $f(
						'select',
						__( 'Show the brand as', 'shopglut' ),
						'logo',
						array(
							'logo' => __( 'Logo (name when there is no logo)', 'shopglut' ),
							'name' => __( 'Name', 'shopglut' ),
							'both' => __( 'Logo and name', 'shopglut' ),
						)
					),
				),
			),
			'bought-together'    => array(
				'note'   => __( 'A bundle block, on simple products that have suggestions.', 'shopglut' ),
				'fields' => array(
					'title'   => $f( 'text', __( 'Heading', 'shopglut' ), __( 'Frequently bought together', 'shopglut' ) ),
					'source'  => $f(
						'select',
						__( 'Suggestions from', 'shopglut' ),
						'orders',
						array(
							'orders'  => __( 'Past orders, then upsells', 'shopglut' ),
							'upsells' => __( 'Upsells', 'shopglut' ),
							'cross'   => __( 'Cross-sells', 'shopglut' ),
						)
					),
					'count'   => $f( 'number', __( 'Number of suggestions (1 to 5)', 'shopglut' ), 2 ),
					'checked' => $f( 'switch', __( 'Suggestions ticked at the start', 'shopglut' ), 1 ),
					'button'  => $f( 'text', __( 'Button text', 'shopglut' ), __( 'Add selected to cart', 'shopglut' ) ),
				),
			),
			'product-tabs'       => array(
				'note'   => __( 'Your extra tabs, and the names of the standard tabs.', 'shopglut' ),
				'fields' => array(
					'rename_description' => $f( 'text', __( 'New name of the Description tab', 'shopglut' ) ),
					'hide_additional'    => $f( 'switch', __( 'Hide Additional information', 'shopglut' ), 0 ),
					'hide_reviews'       => $f( 'switch', __( 'Hide Reviews', 'shopglut' ), 0 ),
					'tab1_title'         => $f( 'text', __( 'Extra tab 1: title', 'shopglut' ) ),
					'tab1_content'       => $f( 'textarea', __( 'Extra tab 1: content', 'shopglut' ) ),
					'tab2_title'         => $f( 'text', __( 'Extra tab 2: title', 'shopglut' ) ),
					'tab2_content'       => $f( 'textarea', __( 'Extra tab 2: content', 'shopglut' ) ),
					'tab3_title'         => $f( 'text', __( 'Extra tab 3: title', 'shopglut' ) ),
					'tab3_content'       => $f( 'textarea', __( 'Extra tab 3: content', 'shopglut' ) ),
				),
			),
			'product-qa'         => array(
				'note'   => __( 'The questions and answers tab.', 'shopglut' ),
				'fields' => array( 'tab_title' => $f( 'text', __( 'Tab title', 'shopglut' ), __( 'Questions & Answers', 'shopglut' ) ) ),
			),
			'photo-reviews'      => array(
				'note'   => __( 'The strip of customer photos above the reviews.', 'shopglut' ),
				'fields' => array( 'gallery' => $f( 'switch', __( 'Photo strip', 'shopglut' ), 1 ) ),
			),
			'review-summary'     => array( 'note' => __( 'The “Customers say…” box above the reviews, once a summary exists for the product.', 'shopglut' ) ),
			'measurement-price'  => array(
				'note'   => __( 'Size fields before Add to cart, on simple products sold by measurement. They are part of the price, so they cannot be hidden here.', 'shopglut' ),
				'hide'   => false,
				'fields' => array(
					'width_label'  => $f( 'text', __( 'Width label', 'shopglut' ), __( 'Width', 'shopglut' ) ),
					'length_label' => $f( 'text', __( 'Length label', 'shopglut' ), __( 'Length', 'shopglut' ) ),
					'price_label'  => $f( 'text', __( 'Price label', 'shopglut' ), __( 'Price:', 'shopglut' ) ),
				),
			),
			'side-cart'          => array(
				'note'   => __( 'The cart that slides in from the side.', 'shopglut' ),
				'fields' => array(
					'auto-open-on-add'   => $f( 'switch', __( 'Open after Add to cart', 'shopglut' ), 1 ),
					'show-floating-cart' => $f( 'switch', __( 'Floating cart button', 'shopglut' ), 1 ),
					'cart-position'      => $f(
						'select',
						__( 'Side', 'shopglut' ),
						'right',
						array(
							'left'  => __( 'Left', 'shopglut' ),
							'right' => __( 'Right', 'shopglut' ),
						)
					),
					'cart-width'         => $f( 'number', __( 'Width (px)', 'shopglut' ), 400 ),
				),
			),
			'popups'             => array( 'note' => __( 'Popups and banners that would show on this product page. Each popup is designed in Popups & Banners.', 'shopglut' ) ),
		);
		foreach ( $map as $id => $info ) {
			$map[ $id ] = $info + array(
				'hide'   => true,
				'fields' => array(),
			);
		}
		/**
		 * Module settings a product page design can change.
		 *
		 * @param array $map module ID => note, hide, fields.
		 */
		return (array) apply_filters( 'shopglut_design_module_fields', $map );
	}

	/**
	 * Active layouts of a module, for a select.
	 *
	 * @param string $module Module ID.
	 * @return array id => name.
	 */
	private static function layouts_of( $module ) {
		$out = array();
		if ( is_admin() ) {
			foreach ( ShopGlut_Layouts::active( $module ) as $layout ) {
				$out[ (string) $layout['id'] ] = $layout['name'] ? $layout['name'] : '#' . $layout['id'];
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * The design being shown
	 * ------------------------------------------------------------------- */

	/**
	 * The design layout of the product page being shown, or null.
	 *
	 * @return array|null
	 */
	public static function layout() {
		if ( false !== self::$layout ) {
			return self::$layout;
		}
		if ( self::$looking || is_admin() || ! did_action( 'wp' ) || ! function_exists( 'is_product' ) || ! shopglut_module_enabled( 'product-page' ) ) {
			return null;
		}
		self::$looking = true;
		$active        = is_product() ? ShopGlut_Designs::active( 'product', array( 'product_id' => (int) get_queried_object_id() ) ) : null;
		self::$looking = false;
		self::$layout  = $active ? $active[0] : null;
		return self::$layout;
	}

	/**
	 * One stored value of the current design ('' when it does not change it).
	 *
	 * @param string $module Module ID.
	 * @param string $key    Key.
	 * @return string
	 */
	public static function value( $module, $key ) {
		$layout = self::layout();
		$value  = $layout ? ( $layout['settings'][ self::PREFIX . $module ][ $key ] ?? '' ) : '';
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Whether the current design hides a module.
	 *
	 * @param string $module Module ID.
	 * @return bool
	 */
	public static function hidden( $module ) {
		return 'off' === self::value( $module, 'show' );
	}

	/**
	 * A module setting as the current design changes it.
	 *
	 * @param mixed  $value  Store value.
	 * @param string $module Module ID.
	 * @param string $key    Setting.
	 * @return mixed
	 */
	public static function setting( $value, $module, $key ) {
		$own = self::value( $module, 'o_' . $key );
		if ( '' === $own ) {
			return $value;
		}
		return is_numeric( $own ) ? $own + 0 : $own;
	}

	/**
	 * All settings of a module that reads them in one piece.
	 *
	 * @param array  $values Store values.
	 * @param string $module Module ID.
	 * @return array
	 */
	public static function options( $values, $module ) {
		$layout = self::layout();
		$own    = $layout ? (array) ( $layout['settings'][ self::PREFIX . $module ] ?? array() ) : array();
		foreach ( $own as $key => $value ) {
			if ( 0 === strpos( $key, 'o_' ) && is_scalar( $value ) && '' !== (string) $value ) {
				$values[ substr( $key, 2 ) ] = is_numeric( $value ) ? $value + 0 : $value;
			}
		}
		return $values;
	}

	/**
	 * Wishlist place values of a product design.
	 *
	 * @param array      $values Values so far.
	 * @param string     $module Module ID.
	 * @param string     $area   Area.
	 * @param array|null $layout Layout that applies.
	 * @return array
	 */
	public static function wishlist( $values, $module, $area, $layout ) {
		if ( 'wishlist' !== $module || ! $layout || ! in_array( $area, self::WISHLIST_AREAS, true ) || empty( $layout['settings'][ self::PREFIX . 'wishlist' ] ) ) {
			return $values;
		}
		$def = ShopGlut_Presentation::definition( 'wishlist' );
		$own = array();
		foreach ( (array) $layout['settings'][ self::PREFIX . 'wishlist' ] as $key => $value ) {
			if ( 0 === strpos( $key, $area . '__' ) ) {
				$own[ substr( $key, strlen( $area ) + 2 ) ] = $value;
			}
		}
		return array_merge( $values, ShopGlut_Presentation::sanitize_area( $def['areas'][ $area ], $own ) );
	}

	/* ---------------------------------------------------------------------
	 * Layout editor
	 * ------------------------------------------------------------------- */

	/**
	 * Whether a layout is a product page design.
	 *
	 * @param array $layout Layout.
	 * @return bool
	 */
	public static function is_product_design( $layout ) {
		$design = ShopGlut_Designs::is_design( $layout['template'] ) ? ShopGlut_Designs::get( $layout['template'] ) : null;
		return $design && 'product' === $design['kind'];
	}

	/**
	 * "Same as the module settings" label, with the value that means.
	 *
	 * @param string $now Value in words.
	 * @return string
	 */
	private static function same( $now ) {
		/* translators: %s: current value */
		return '' === $now ? __( 'Same as module settings', 'shopglut' ) : sprintf( __( 'Same as module settings (%s)', 'shopglut' ), $now );
	}

	/**
	 * One editor field of a module setting.
	 *
	 * @param string $module Module ID.
	 * @param string $key    Setting.
	 * @param array  $info   type, title, default, options.
	 * @return array AppGlut field.
	 */
	private static function field( $module, $key, $info ) {
		$now   = shopglut_get_module_setting( $module, $key, $info['default'] );
		$now   = is_scalar( $now ) ? (string) $now : '';
		$field = array(
			'id'      => 'o_' . $key,
			'type'    => $info['type'],
			'title'   => $info['title'],
			'default' => '',
		);
		if ( 'switch' === $info['type'] ) {
			$field['type']    = 'select';
			$field['options'] = array(
				''  => self::same( $now ? __( 'On', 'shopglut' ) : __( 'Off', 'shopglut' ) ),
				'1' => __( 'On', 'shopglut' ),
				'0' => __( 'Off', 'shopglut' ),
			);
		} elseif ( 'select' === $info['type'] ) {
			$label            = 'layout' === $key ? __( 'Follow the module’s own rules', 'shopglut' ) : self::same( $info['options'][ $now ] ?? '' );
			$field['options'] = array( '' => $label ) + $info['options'];
		} else {
			$short               = function_exists( 'mb_substr' ) ? mb_substr( $now, 0, 60 ) : substr( $now, 0, 60 );
			$field['attributes'] = array( 'placeholder' => self::same( trim( (string) preg_replace( '/\s+/', ' ', $short ) ) ) );
		}
		return $field;
	}

	/**
	 * Wishlist fields: the places of the product page.
	 *
	 * @return array AppGlut fields.
	 */
	private static function wishlist_fields() {
		$def    = ShopGlut_Presentation::definition( 'wishlist' );
		$fields = array();
		foreach ( self::WISHLIST_AREAS as $area ) {
			if ( empty( $def['areas'][ $area ] ) ) {
				continue;
			}
			$fields[] = array(
				'type'    => 'subheading',
				'content' => $def['areas'][ $area ]['title'],
			);
			foreach ( $def['areas'][ $area ]['fields'] as $key => $info ) {
				// On a design's product cards the button always sits on the picture.
				if ( 'card_related' === $area && 'position' === $key ) {
					continue;
				}
				$now   = (string) ( $info['store'] ?? '' );
				$field = array(
					'id'      => $area . '__' . $key,
					'type'    => $info['type'],
					'title'   => $info['label'],
					'default' => '',
				);
				if ( 'state' === $info['type'] ) {
					$field['type']    = 'select';
					$field['options'] = array(
						''    => self::same( 'on' === $now ? __( 'On', 'shopglut' ) : __( 'Off', 'shopglut' ) ),
						'on'  => __( 'On', 'shopglut' ),
						'off' => __( 'Off', 'shopglut' ),
					);
				} elseif ( 'select' === $info['type'] ) {
					$field['options'] = array( '' => self::same( $info['options'][ $now ] ?? '' ) ) + $info['options'];
				} elseif ( 'text' === $info['type'] ) {
					$field['attributes'] = array( 'placeholder' => self::same( $now ) );
				}
				$fields[] = $field;
			}
		}
		return $fields;
	}

	/**
	 * Editor sections: one for every product page module.
	 *
	 * @param array           $sections Sections.
	 * @param array           $layout   Layout.
	 * @param ShopGlut_Module $module   Module.
	 * @return array
	 */
	public static function layout_sections( $sections, $layout, $module ) {
		if ( ! self::is_product_design( $layout ) ) {
			return $sections;
		}
		$design     = ShopGlut_Designs::get( $layout['template'] );
		$style_map  = ShopGlut_Module_Designs::modules();
		$sections[] = array(
			'id'     => 'sgm',
			'title'  => __( 'Modules', 'shopglut' ),
			'icon'   => 'dashicons-admin-plugins',
			'fields' => array(
				array(
					'type'    => 'notice',
					'style'   => 'info',
					'content' => esc_html__( 'Set every module for this design. A setting you leave as “Same as module settings” follows the module. Changes here do not touch your other designs.', 'shopglut' ),
				),
			),
		);

		foreach ( self::registry() as $id => $info ) {
			$object = ShopGlut_Modules::instance()->get( $id );
			if ( ! $object ) {
				continue;
			}
			$title  = $object->get_info()['title'];
			$on     = shopglut_module_enabled( $id );
			$fields = array(
				array(
					'type'    => 'notice',
					'style'   => 'info',
					'content' => esc_html( $info['note'] ),
				),
			);
			if ( ! $on ) {
				$fields[] = array(
					'type'    => 'notice',
					'style'   => 'warning',
					'content' => sprintf(
						'%s <a href="%s">%s</a>',
						/* translators: %s: module name */
						esc_html( sprintf( __( '%s is switched off, so it shows on no page. Switch it on, then set it here.', 'shopglut' ), $title ) ),
						esc_url( admin_url( 'admin.php?page=shopglut-modules' ) ),
						esc_html__( 'Open Modules', 'shopglut' )
					),
				);
			} else {
				if ( $info['hide'] ) {
					$fields[] = array(
						'id'      => 'show',
						'type'    => 'button_set',
						'title'   => __( 'On this design', 'shopglut' ),
						'options' => array(
							''    => __( 'Show', 'shopglut' ),
							'off' => __( 'Hide', 'shopglut' ),
						),
						'default' => '',
					);
				}
				if ( isset( $style_map[ $id ] ) && array_intersect( $style_map[ $id ][0], (array) $design['slots'] ) ) {
					$fields[] = array(
						'id'      => 'style',
						'type'    => 'select',
						'title'   => __( 'Style', 'shopglut' ),
						'options' => array(
							''     => __( 'Same as module settings', 'shopglut' ),
							'none' => __( 'The module’s own look', 'shopglut' ),
						) + ShopGlut_Module_Designs::designs( $id ),
						'default' => '',
					);
				}
				if ( 'wishlist' === $id ) {
					$fields = array_merge( $fields, self::wishlist_fields() );
				}
				foreach ( $info['fields'] as $key => $setting ) {
					$fields[] = self::field( $id, $key, $setting );
				}
				$settings = $object->has_settings() || $object->get_info()['layouts'];
				if ( $settings ) {
					$fields[] = array(
						'type'    => 'content',
						'content' => sprintf(
							'<a href="%s" target="_blank" rel="noopener">%s</a>',
							esc_url( admin_url( 'admin.php?page=shopglut-' . $id ) ),
							/* translators: %s: module name */
							esc_html( sprintf( __( 'All %s settings (used by every design)', 'shopglut' ), $title ) )
						),
					);
				}
			}
			$sections[] = array(
				'id'     => self::PREFIX . $id,
				'parent' => 'sgm',
				'title'  => $title,
				'icon'   => $on ? 'dashicons-yes-alt' : 'dashicons-marker',
				'fields' => array(
					array(
						'id'     => self::PREFIX . $id,
						'type'   => 'fieldset',
						'fields' => $fields,
					),
				),
			);
		}
		return $sections;
	}
}
