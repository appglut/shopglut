<?php
/**
 * Quick View templates: 15 free (1-15) and 20 Pro (16-35). A template is a popup design (a CSS class) and a set of
 * starting values for its options. A saved template (a layout) stores only what was changed from them.
 *
 * Where the button shows, the texts and how the popup behaves are the same for every template: they are edited in the
 * Customize screen too, but stay in the module's option, so changing the template never loses them.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Quick_View_Templates class.
 */
class ShopGlut_Quick_View_Templates {

	const MODULE = 'quick-view';

	/** The last free template. */
	const FREE = 15;

	/** Set once older settings were moved to a template. */
	const READY = 'shopglut_quick_view_moved';

	/** Options of a template: section of the Customize screen => options. ShopGlut Pro's start with pro_. */
	const LOOK = array(
		'qv_popup'   => array( 'effect', 'width', 'height', 'radius', 'popup_padding', 'inline', 'close_button', 'close_size', 'page_design_style', 'pro_image_width' ),
		'qv_colors'  => array( 'accent', 'color_bg', 'color_text', 'color_soft', 'color_overlay', 'color_title', 'color_price', 'color_regular', 'color_stars', 'color_close', 'loading_color', 'title_size', 'price_size', 'custom_css', 'pro_atc_bg', 'pro_atc_color', 'pro_atc_radius' ),
		'qv_media'   => array( 'show_image', 'image_size', 'show_gallery', 'thumbs', 'thumb_size', 'zoom', 'show_sale', 'pro_slider', 'pro_lightbox' ),
		'qv_content' => array( 'show_title', 'show_rating', 'show_price', 'description', 'description_place', 'show_cart', 'show_quantity', 'buy_now', 'show_meta', 'show_link', 'pro_details', 'pro_full_tabs', 'pro_related', 'pro_share', 'pro_wishlist', 'pro_compare', 'pro_loop_cart' ),
		'qv_button'  => array( 'button_type', 'button_content', 'icon', 'icon_url', 'icon_side', 'icon_size', 'button_bg', 'button_color', 'button_border', 'button_bg_hover', 'button_color_hover', 'button_radius', 'button_padding', 'pro_button_style' ),
	);

	/** Options that are the same for every template. */
	const SHARED = array(
		'qv_place' => array( 'on_shop', 'position', 'in_cart', 'in_mini_cart', 'mobile', 'categories', 'pro_only', 'pro_never', 'pro_click_card' ),
		'qv_texts' => array( 'button_text', 'heading', 'link_text', 'buy_text', 'loading_text', 'pro_extra' ),
		'qv_use'   => array( 'after_add', 'close_outside', 'arrows', 'z_index', 'button_class', 'pro_after' ),
	);

	/** @var int Template a page design chose for its own popup; 0: the one in use. */
	private static $forced = 0;

	/** @var array Values of the template in use, by forced template. */
	private static $values = array();

	/** Hooks. */
	public static function init() {
		// Before a product page design changes a setting for its own page (priority 10).
		add_filter( 'shopglut_module_setting', array( __CLASS__, 'setting' ), 5, 3 );
		add_filter( 'shopglut_layout_read', array( __CLASS__, 'read' ), 10, 2 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 10, 2 );
		add_filter( 'pre_update_option_' . self::option(), array( __CLASS__, 'keep' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'upgrade' ), 30 );
	}

	/** Option with the module's settings. */
	private static function option() {
		return ShopGlut_Panels::module_option( self::MODULE );
	}

	/**
	 * All templates: number => array( name, line, design, starting values ).
	 *
	 * @return array
	 */
	public static function defs() {
		$list = array(
			1  => array( __( 'Classic', 'shopglut' ), __( 'A centred window with the picture on the left.', 'shopglut' ), 'qv-center', array() ),
			2  => array( __( 'Picture right', 'shopglut' ), __( 'The same window with the picture on the right.', 'shopglut' ), 'qv-reverse', array() ),
			3  => array( __( 'Tall', 'shopglut' ), __( 'A narrow window with the picture on top.', 'shopglut' ), 'qv-stacked', array() ),
			4  => array( __( 'Drawer from the right', 'shopglut' ), __( 'A panel that slides in over the right side of the page.', 'shopglut' ), 'qv-right', array() ),
			5  => array( __( 'Drawer from the left', 'shopglut' ), __( 'A panel that slides in over the left side of the page.', 'shopglut' ), 'qv-left', array() ),
			6  => array( __( 'Bottom sheet', 'shopglut' ), __( 'A wide sheet that comes up from the bottom, as in a phone app.', 'shopglut' ), 'qv-sheet', array() ),
			7  => array( __( 'Full screen', 'shopglut' ), __( 'The product fills the whole window.', 'shopglut' ), 'qv-full', array() ),
			8  => array( __( 'Compact', 'shopglut' ), __( 'A small window with the price and add to cart only.', 'shopglut' ), 'qv-compact', array( 'description' => 'none', 'show_gallery' => 0 ) ),
			9  => array( __( 'Large picture', 'shopglut' ), __( 'A wide window where the picture reaches the edges.', 'shopglut' ), 'qv-gallery', array() ),
			10 => array( __( 'Dark', 'shopglut' ), __( 'A dark window with a blue button.', 'shopglut' ), 'qv-dark', array( 'accent' => '#5b7cfa', 'button_bg' => '#15171e', 'button_color' => '#ffffff' ) ),
			11 => array( __( 'Minimal', 'shopglut' ), __( 'White page cover, square corners and thin lines; a text link as button.', 'shopglut' ), 'qv-minimal', array( 'button_type' => 'link', 'effect' => 'fade' ) ),
			12 => array( __( 'Soft card', 'shopglut' ), __( 'Round corners, a framed picture and a pill button.', 'shopglut' ), 'qv-soft', array( 'button_content' => 'both', 'button_radius' => 99 ) ),
			13 => array( __( 'Side thumbnails', 'shopglut' ), __( 'Thumbnails in a column beside the picture, which zooms under the pointer.', 'shopglut' ), 'qv-column', array( 'thumbs' => 'left', 'thumb_size' => 64, 'zoom' => 1 ) ),
			14 => array( __( 'In the page', 'shopglut' ), __( 'Opens under the product\'s row and moves the other products down, without covering the page.', 'shopglut' ), 'qv-row', array( 'inline' => 1, 'button_content' => 'both', 'icon' => 'expand' ) ),
			15 => array( __( 'Warm paper', 'shopglut' ), __( 'Cream paper, brown text and serif product names.', 'shopglut' ), 'qv-warm', array( 'accent' => '#8a4b2a', 'button_bg' => '#fbf5ea', 'button_color' => '#5b3a24', 'button_border' => '#d9c6ab', 'button_radius' => 4 ) ),
			// ShopGlut Pro: the starting values and CSS come with it.
			16 => array( __( 'Frosted glass', 'shopglut' ), __( 'A see-through window over the blurred page.', 'shopglut' ), 'qvp-glass', array() ),
			17 => array( __( 'Soft rounded', 'shopglut' ), __( 'Very round corners inside and out, with a round button.', 'shopglut' ), 'qvp-round', array() ),
			18 => array( __( 'Half screen picture', 'shopglut' ), __( 'The picture fills one half of the screen, the details the other.', 'shopglut' ), 'qvp-half', array() ),
			19 => array( __( 'Magazine', 'shopglut' ), __( 'A large serif name with plenty of space, and capital letters on the button.', 'shopglut' ), 'qvp-editorial', array() ),
			20 => array( __( 'Accent panel', 'shopglut' ), __( 'The details on a light tint of your accent color.', 'shopglut' ), 'qvp-accent', array() ),
			21 => array( __( 'Framed', 'shopglut' ), __( 'A thick frame in your accent color.', 'shopglut' ), 'qvp-frame', array() ),
			22 => array( __( 'Drops from the top', 'shopglut' ), __( 'A wide panel that comes down from the top of the window.', 'shopglut' ), 'qvp-top', array() ),
			23 => array( __( 'Corner card', 'shopglut' ), __( 'A small card in the corner; the page stays in view.', 'shopglut' ), 'qvp-corner', array() ),
			24 => array( __( 'Centred text', 'shopglut' ), __( 'One column with everything in the middle.', 'shopglut' ), 'qvp-centred', array() ),
			25 => array( __( 'Midnight drawer', 'shopglut' ), __( 'A dark blue panel from the right with a colored edge.', 'shopglut' ), 'qvp-midnight', array() ),
			26 => array( __( 'All details', 'shopglut' ), __( 'Stock, attributes, the full description and share links in one window.', 'shopglut' ), 'qvp-details', array() ),
			27 => array( __( 'Picture slider', 'shopglut' ), __( 'A gallery with arrows; a click shows the picture full screen.', 'shopglut' ), 'qvp-slider', array() ),
			28 => array( __( 'Neon', 'shopglut' ), __( 'A night-blue window with a glowing edge.', 'shopglut' ), 'qvp-neon', array() ),
			29 => array( __( 'Gradient', 'shopglut' ), __( 'The picture on a bright two-color background, and a matching button.', 'shopglut' ), 'qvp-gradient', array() ),
			30 => array( __( 'Ticket', 'shopglut' ), __( 'A ticket with a dashed line and notches between picture and details.', 'shopglut' ), 'qvp-ticket', array() ),
			31 => array( __( 'Instant photo', 'shopglut' ), __( 'The picture as a slightly tilted photo print.', 'shopglut' ), 'qvp-photo', array() ),
			32 => array( __( 'Two cards', 'shopglut' ), __( 'Picture and details as two separate cards over the page.', 'shopglut' ), 'qvp-cards', array() ),
			33 => array( __( 'Poster', 'shopglut' ), __( 'A very large picture, with the details on a panel that overlaps it.', 'shopglut' ), 'qvp-poster', array() ),
			34 => array( __( 'Boutique', 'shopglut' ), __( 'Black with fine gold lines and serif names.', 'shopglut' ), 'qvp-luxe', array() ),
			35 => array( __( 'With more products', 'shopglut' ), __( 'Related products in a row under the details.', 'shopglut' ), 'qvp-more', array() ),
		);
		/**
		 * Quick View templates.
		 *
		 * @param array $list number => array( name, line, design, starting values ).
		 */
		return (array) apply_filters( 'shopglut_quick_view_template_defs', $list );
	}

	/** Options that do nothing in a template, so its Customize screen leaves them out. */
	public static function without( $n ) {
		$design = self::defs()[ $n ][2] ?? '';
		$sides  = array( 'height', 'radius', 'inline', 'pro_image_width' );
		$map    = array(
			'qv-right'     => $sides,
			'qv-left'      => $sides,
			'qvp-midnight' => $sides,
			'qv-full'      => array( 'width', 'height', 'radius', 'inline' ),
			'qvp-half'     => array( 'width', 'height', 'radius', 'inline' ),
			'qv-sheet'     => array( 'radius', 'inline' ),
			'qvp-top'      => array( 'radius', 'inline' ),
			'qv-row'       => array( 'width', 'height', 'effect', 'color_overlay' ),
			'qv-stacked'   => array( 'pro_image_width' ),
			'qvp-centred'  => array( 'pro_image_width' ),
			'qvp-corner'   => array( 'pro_image_width', 'inline' ),
			'qvp-ticket'   => array( 'pro_image_width', 'inline' ),
			'qvp-poster'   => array( 'pro_image_width', 'inline', 'color_soft' ),
			'qvp-cards'    => array( 'inline' ),
		);
		return $map[ $design ] ?? array();
	}

	/** Number of a layout's template. */
	public static function number( $layout ) {
		return (int) preg_replace( '/\D/', '', (string) ( $layout['template'] ?? '' ) );
	}

	/** Number of the template with a design; 0 for none. */
	public static function of_design( $design ) {
		foreach ( self::defs() as $n => $def ) {
			if ( $def[2] === $design ) {
				return $n;
			}
		}
		return 0;
	}

	/** Starting values of a layout's template. */
	public static function preset( $layout ) {
		return (array) ( self::defs()[ self::number( $layout ) ][3] ?? array() );
	}

	/** The layout to draw: the one being previewed, else the one in use. Null: none. */
	public static function layout() {
		$preview = ShopGlut_Quick_View_Preview::layout();
		return $preview ? $preview : shopglut_get_active_layout( self::MODULE );
	}

	/** Use another template on this page, as a page design may choose one. */
	public static function force( $design ) {
		if ( ! ShopGlut_Quick_View_Preview::layout() ) {
			$n            = self::of_design( $design );
			self::$forced = $n && self::number( self::layout() ) !== $n ? $n : 0;
		}
	}

	/** Whether this page draws a template that is not the one in use. */
	public static function is_forced() {
		return (bool) self::$forced;
	}

	/** Popup design of this page. */
	public static function design() {
		$n      = self::$forced ? self::$forced : self::number( self::layout() );
		$design = self::defs()[ $n ][2] ?? 'qv-center';
		return array_key_exists( $design, ShopGlut_Module_Designs::designs( self::MODULE ) ) ? $design : 'qv-center';
	}

	/** Values of the template on this page. */
	private static function values() {
		if ( ! isset( self::$values[ self::$forced ] ) ) {
			$layout = self::$forced ? array( 'template' => 'template' . self::$forced ) : self::layout();
			$out    = $layout ? self::preset( $layout ) : array();
			foreach ( array_keys( self::LOOK ) as $group ) {
				$out = array_merge( $out, (array) ( $layout['settings'][ $group ] ?? array() ) );
			}
			self::$values[ self::$forced ] = $out;
		}
		return self::$values[ self::$forced ];
	}

	/**
	 * A setting of the module: the options of a template come from the template on this page.
	 *
	 * @param mixed  $value  Value.
	 * @param string $module Module ID.
	 * @param string $key    Setting.
	 * @return mixed
	 */
	public static function setting( $value, $module, $key ) {
		if ( self::MODULE !== $module ) {
			return $value;
		}
		foreach ( self::SHARED as $group => $keys ) {
			if ( in_array( $key, $keys, true ) ) {
				$layout = ShopGlut_Quick_View_Preview::layout();
				return $layout['settings'][ $group ][ $key ] ?? $value;
			}
		}
		foreach ( self::LOOK as $keys ) {
			if ( in_array( $key, $keys, true ) ) {
				$values = self::values();
				return array_key_exists( $key, $values ) ? $values[ $key ] : $value;
			}
		}
		return $value;
	}

	/** Give the Customize screen the shared options with the template's own. */
	public static function read( $settings, $layout ) {
		if ( self::MODULE !== ( $layout['module'] ?? '' ) ) {
			return $settings;
		}
		$settings = (array) $settings;
		$stored   = (array) get_option( self::option(), array() );
		foreach ( self::SHARED as $group => $keys ) {
			$settings[ $group ] = array_intersect_key( $stored, array_flip( $keys ) );
		}
		return $settings;
	}

	/**
	 * Store the shared options in the module's option, and with the template only what differs from how it came, so
	 * Reset and "customized" are right.
	 *
	 * @param array $values Clean values.
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function write( $values, $layout ) {
		if ( self::MODULE !== ( $layout['module'] ?? '' ) ) {
			return $values;
		}
		$shared = array();
		foreach ( self::SHARED as $group => $keys ) {
			$shared += array_intersect_key( (array) ( $values[ $group ] ?? array() ), array_flip( $keys ) );
			unset( $values[ $group ] );
		}
		if ( $shared ) {
			update_option( self::option(), $shared + (array) get_option( self::option(), array() ) );
		}
		require_once __DIR__ . '/class-fields.php';
		$plain = static function ( $value ) {
			return is_bool( $value ) ? (string) (int) $value : ( is_scalar( $value ) ? strtolower( (string) $value ) : '' );
		};
		foreach ( ShopGlut_Quick_View_Fields::sections( $layout ) as $section ) {
			$group = $section['id'];
			if ( ! isset( self::LOOK[ $group ], $values[ $group ] ) || ! is_array( $values[ $group ] ) ) {
				continue;
			}
			foreach ( $section['fields'][0]['fields'] as $field ) {
				$id = $field['id'] ?? '';
				if ( ! $id || ! array_key_exists( $id, $values[ $group ] ) ) {
					continue;
				}
				if ( is_bool( $values[ $group ][ $id ] ) ) {
					$values[ $group ][ $id ] = (int) $values[ $group ][ $id ];
				}
				if ( $plain( $values[ $group ][ $id ] ) === $plain( $field['default'] ?? '' ) ) {
					unset( $values[ $group ][ $id ] );
				}
			}
			if ( ! $values[ $group ] ) {
				unset( $values[ $group ] );
			}
		}
		return $values;
	}

	/** The Settings tab and the Customize screen each save their part of the option: what the other one has stays. */
	public static function keep( $new, $old ) {
		return is_array( $new ) && is_array( $old ) && ! doing_action( 'init' ) ? $new + $old : $new;
	}

	/** Once: every store starts with a template in use that draws the settings saved before there were templates. */
	public static function upgrade() {
		if ( get_option( self::READY ) || ! add_option( self::READY, SHOPGLUT_VERSION ) ) {
			return;
		}
		if ( ShopGlut_Layouts::count( self::MODULE ) ) {
			return;
		}
		$old = get_option( self::option(), array() );
		$old = is_array( $old ) ? $old : array();
		// Options that were in ShopGlut Pro first.
		foreach ( array( 'pro_icon' => 'icon_url', 'pro_zoom' => 'zoom', 'pro_buy_now' => 'buy_now', 'pro_buy_text' => 'buy_text', 'pro_arrows' => 'arrows' ) as $from => $to ) {
			if ( ! empty( $old[ $from ] ) && empty( $old[ $to ] ) ) {
				$old[ $to ] = $old[ $from ];
			}
			unset( $old[ $from ] );
		}
		$design = (string) ( $old['design'] ?? 'qv-center' );
		$n      = self::of_design( $design );
		$n      = $n && $n <= self::FREE ? $n : 1;
		// Page designs did not follow the popup look chosen for the standard shop cards.
		if ( 1 !== $n && empty( $old['page_design_style'] ) ) {
			$old['page_design_style'] = 'qv-center';
		}
		$layout = array( 'module' => self::MODULE, 'template' => 'template' . $n, 'settings' => array() );
		$moved  = array( 'design' );
		foreach ( self::LOOK as $group => $keys ) {
			$moved = array_merge( $moved, $keys );
			$mine  = array_filter( array_intersect_key( $old, array_flip( $keys ) ), 'is_scalar' );
			if ( $mine ) {
				$layout['settings'][ $group ] = $mine;
			}
		}
		$made = ShopGlut_Layouts::create(
			self::MODULE,
			array(
				'name'     => self::defs()[ $n ][0],
				'template' => $layout['template'],
				'status'   => 'active',
				'settings' => self::write( $layout['settings'], $layout ),
			)
		);
		if ( ! $made ) {
			delete_option( self::READY );
			return;
		}
		if ( $old ) {
			update_option( self::option(), array_diff_key( $old, array_flip( $moved ) ) );
		}
	}
}
