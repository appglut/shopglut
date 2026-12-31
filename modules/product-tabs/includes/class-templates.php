<?php
/**
 * Product Tabs templates: the theme's own tabs (0) and 27 designs (10 Free, 17 Pro). A template is a style sheet written with selector tokens
 * and CSS variables; the settings of the layout (colors, radius, spacing, alignment...) fill the variables, so any
 * setting works on any template. The same style sheet draws WooCommerce's tabs and the tabs of a ShopGlut page design.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Tabs_Templates class.
 */
class ShopGlut_Product_Tabs_Templates {

	/** Settings box of a tab layout. The values sit in its "tab_style" fieldset. */
	const BOX = 'shopg_product_tabs_settings';

	/** The other groups of settings, each a section of the Customize screen. */
	const GROUPS = array( 'tab_behavior', 'tab_content', 'tab_css' );

	/** The last free template. */
	const FREE = 10;

	/**
	 * Names of all templates: number => array( name, line ). 0-10 are free, 11-27 are Pro (their style sheets ship with ShopGlut Pro).
	 * 0 has no style sheet: the tabs keep the look of the theme.
	 *
	 * @return array
	 */
	public static function names() {
		return array(
			0  => array( __( 'Theme tabs', 'shopglut' ), __( 'The look of your theme, with your own order, colors and behavior.', 'shopglut' ) ),
			1  => array( __( 'Underline', 'shopglut' ), __( 'Plain text tabs with a line under the open one.', 'shopglut' ) ),
			2  => array( __( 'Top line with icons', 'shopglut' ), __( 'Icon and name side by side, a colored line over the open tab.', 'shopglut' ) ),
			3  => array( __( 'Pills with icons', 'shopglut' ), __( 'Round pills with an icon before the name.', 'shopglut' ) ),
			4  => array( __( 'Icon on top', 'shopglut' ), __( 'Equal-width tabs, a big icon above each name.', 'shopglut' ) ),
			5  => array( __( 'Circle icons', 'shopglut' ), __( 'Each icon in a circle with the name under it; the open one is filled.', 'shopglut' ) ),
			6  => array( __( 'Arrow tabs', 'shopglut' ), __( 'Chevron-shaped tabs that point to the next one.', 'shopglut' ) ),
			7  => array( __( 'Boxed tabs', 'shopglut' ), __( 'Connected boxes that open into a bordered panel.', 'shopglut' ) ),
			8  => array( __( 'Segmented', 'shopglut' ), __( 'One grey bar with a white button for the open tab.', 'shopglut' ) ),
			9  => array( __( 'Side tabs', 'shopglut' ), __( 'Tabs with icons down the left, panel beside them.', 'shopglut' ) ),
			10 => array( __( 'Icon tiles', 'shopglut' ), __( 'Square tiles in a grid, icon above the name.', 'shopglut' ) ),
			11 => array( __( 'Folder tabs', 'shopglut' ), __( 'Classic file-folder tabs joined to the panel.', 'shopglut' ) ),
			12 => array( __( 'Pointer arrow', 'shopglut' ), __( 'Filled open tab with a small arrow pointing at the panel.', 'shopglut' ) ),
			13 => array( __( 'Numbered stepper', 'shopglut' ), __( 'Numbered dots on a line, like steps.', 'shopglut' ) ),
			14 => array( __( 'Icon stepper', 'shopglut' ), __( 'Icon circles on a line, the open one filled.', 'shopglut' ) ),
			15 => array( __( 'Hexagon icons', 'shopglut' ), __( 'Icons in hexagons with the name below.', 'shopglut' ) ),
			16 => array( __( 'Bottom bar', 'shopglut' ), __( 'App-style bar of icon tabs under the panel.', 'shopglut' ) ),
			17 => array( __( 'Right side tabs', 'shopglut' ), __( 'Tabs on the right with the icon after the name.', 'shopglut' ) ),
			18 => array( __( 'Numbered cards', 'shopglut' ), __( 'Stacked cards on the left, each with a number badge.', 'shopglut' ) ),
			19 => array( __( 'Dark bar', 'shopglut' ), __( 'A dark navigation bar with a glowing open tab and icons.', 'shopglut' ) ),
			20 => array( __( 'Neon', 'shopglut' ), __( 'Dark panel with a glowing outline.', 'shopglut' ) ),
			21 => array( __( 'Glass', 'shopglut' ), __( 'Frosted glass tabs and panel on a soft gradient.', 'shopglut' ) ),
			22 => array( __( 'Speech bubbles', 'shopglut' ), __( 'Chat-bubble tabs with an icon.', 'shopglut' ) ),
			23 => array( __( 'Gradient line', 'shopglut' ), __( 'Capital letters with a thick gradient line under the open tab.', 'shopglut' ) ),
			24 => array( __( 'Badge tabs', 'shopglut' ), __( 'The icon sits in a colored block at the start of each tab, then the title.', 'shopglut' ) ),
			25 => array( __( 'Split card', 'shopglut' ), __( 'Underlined tabs with icons and a panel with a thick accent edge.', 'shopglut' ) ),
			26 => array( __( 'Raised keys', 'shopglut' ), __( 'Keyboard-style buttons that press down when open.', 'shopglut' ) ),
			27 => array( __( 'Sunrise capsule', 'shopglut' ), __( 'A warm gradient capsule with a white open tab.', 'shopglut' ) ),
		);
	}

	/**
	 * Default values of the CSS variables. A template changes some of them; the layout's settings change any.
	 *
	 * @return array
	 */
	private static function base_vars() {
		return array(
			'accent'   => '#2271b1',
			'text'     => '#3c434a',
			'bg'       => 'transparent',
			'on_text'  => 'var(--sgt-accent)',
			'panel_bg' => 'transparent',
			'border'   => 'rgba(0,0,0,.15)',
			'radius'   => '0px',
			'gap'      => '0px',
			'size'     => 'inherit',
			'padx'     => '18px',
			'pady'     => '10px',
			'icon'     => '18px',
			'icon_bg'  => 'rgba(0,0,0,.07)',
		);
	}

	/**
	 * The Free templates: number => array( vars (changes), css ). Selector tokens: {box} the whole tabs,
	 * {nav} the row of tab names, {li} and {a} one tab name, {on} the open one, {wrap} the panels' parent, {panel} a panel.
	 *
	 * @return array
	 */
	private static function free_defs() {
		$fa = array( 'pos' => 'none', 'shape' => 'none', 'on' => false );
		return array(
			1  => array( array(), '{nav}{border-bottom:1px solid var(--sgt-border)}{a}{border-bottom:3px solid transparent;margin-bottom:-1px}{on}{border-bottom-color:var(--sgt-accent)}{panel}{padding-top:20px}', $fa ),
			2  => array( array( 'bg' => '#f3f4f6', 'panel_bg' => '#ffffff', 'on_text' => '#111827', 'gap' => '2px' ), '{a}{border-top:3px solid transparent}{on}{border-top-color:var(--sgt-accent);background:var(--sgt-panel-bg)}{panel}{border:1px solid var(--sgt-border);padding:22px}', array( 'pos' => 'left', 'shape' => 'none', 'on' => true ) ),
			3  => array( array( 'bg' => 'rgba(0,0,0,.06)', 'on_text' => '#ffffff', 'radius' => '999px', 'gap' => '8px' ), '{on}{background:var(--sgt-accent)}{panel}{padding-top:20px}', array( 'pos' => 'left', 'shape' => 'none', 'on' => true ) ),
			4  => array( array( 'gap' => '0px', 'icon' => '26px', 'pady' => '14px' ), '{nav}{border-bottom:1px solid var(--sgt-border)}{li},{li}.active{flex:1}{a}{border-bottom:3px solid transparent;margin-bottom:-1px}{on}{border-bottom-color:var(--sgt-accent)}{panel}{padding-top:20px}', array( 'pos' => 'top', 'shape' => 'none', 'on' => true ) ),
			5  => array( array( 'gap' => '26px', 'icon' => '22px', 'on_text' => '#111827' ), '{nav}{justify-content:center}{a}{background:transparent;padding:6px 8px;font-size:.9em}{on}{font-weight:700}{panel}{padding-top:22px}', array( 'pos' => 'top', 'shape' => 'circle', 'on' => true ) ),
			6  => array( array( 'bg' => '#e5e7eb', 'on_text' => '#ffffff', 'padx' => '30px' ), '{nav}{gap:0;margin-bottom:18px}{li},{li}.active{margin:0 -13px 0 0}{a}{clip-path:polygon(0 0,calc(100% - 16px) 0,100% 50%,calc(100% - 16px) 100%,0 100%,16px 50%)}{on}{background:var(--sgt-accent)}', array( 'pos' => 'left', 'shape' => 'none', 'on' => true ) ),
			7  => array( array( 'bg' => '#f6f7f7', 'panel_bg' => '#ffffff', 'on_text' => '#1d2327' ), '{a}{border:1px solid var(--sgt-border);margin-right:-1px}{on}{background:var(--sgt-panel-bg);border-bottom-color:transparent}{panel}{border:1px solid var(--sgt-border);padding:22px;margin-top:-1px}', $fa ),
			8  => array( array( 'radius' => '10px', 'on_text' => '#111827' ), '{nav}{display:inline-flex!important;background:rgba(0,0,0,.07);padding:4px;border-radius:var(--sgt-radius)}{a}{border-radius:calc(var(--sgt-radius) - 3px)}{on}{background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.2)}{panel}{margin-top:16px}', array( 'pos' => 'left', 'shape' => 'none', 'on' => true ) ),
			9  => array( array( 'on_text' => '#111827' ), '{box}{display:flex;gap:24px;align-items:flex-start}{nav}{flex:0 0 220px;flex-direction:column}{a}{border-left:3px solid transparent}{on}{border-left-color:var(--sgt-accent);background:rgba(0,0,0,.04)}{wrap}{flex:1;min-width:0;margin:0}@media(max-width:768px){ {box}{display:block} {nav}{flex-direction:row;margin-bottom:14px} }', array( 'pos' => 'left', 'shape' => 'none', 'on' => true ) ),
			10 => array( array( 'radius' => '12px', 'gap' => '10px', 'icon' => '24px', 'on_text' => '#111827' ), '{nav}{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(110px,1fr))}{a}{border:1px solid var(--sgt-border);padding:16px 10px;font-size:.9em}{on}{border-color:var(--sgt-accent);box-shadow:0 0 0 1px var(--sgt-accent)}{panel}{padding-top:20px}', array( 'pos' => 'top', 'shape' => 'rounded', 'on' => true ) ),
		);
	}

	/**
	 * All style sheets: the free ones and, from ShopGlut Pro, templates 11-27.
	 *
	 * @return array number => array( vars, css ).
	 */
	public static function defs() {
		/**
		 * Style sheets of the Product Tabs templates.
		 *
		 * @param array $defs number => array( vars (changes to the defaults), css with tokens ).
		 */
		return (array) apply_filters( 'shopglut_product_tabs_template_defs', self::free_defs() );
	}

	/**
	 * Selectors of a template's tokens for WooCommerce's tabs and for the tabs of a ShopGlut page design.
	 *
	 * @param string $kind 'woo' or 'design'.
	 * @return array token => selector.
	 */
	private static function tokens( $kind ) {
		if ( 'design' === $kind ) {
			// Two classes more than the page design's own tab styles, so the tab design wins.
			$box = '.sg-design.sgt .sgd-tabs.sgd-tabs';
			return array(
				'{box}'   => $box,
				'{nav}'   => "$box .th",
				'{li}'    => "$box .th>button",
				'{a}'     => "$box .th>button",
				'{on}'    => "$box .th>button.on",
				'{wrap}'  => "$box .tb",
				'{panel}' => "$box .pane",
			);
		}
		$box = '.woocommerce div.product .woocommerce-tabs';
		return array(
			'{box}'   => $box,
			'{nav}'   => "$box ul.tabs",
			'{li}'    => "$box ul.tabs li",
			'{a}'     => "$box ul.tabs li a",
			'{on}'    => "$box ul.tabs li.active a",
			'{wrap}'  => "$box .woocommerce-Tabs-panel",
			'{panel}' => "$box .woocommerce-Tabs-panel",
		);
	}

	/** Templates drawn on their own dark or gradient bar: they keep their colors on every theme. */
	const OWN_COLORS = array( 19, 20, 27 );

	/**
	 * Names of the color variables on a page: ShopGlut page designs and ShopGlut Woo Themes name them differently.
	 *
	 * @param string $kind "design" or "woo".
	 * @return array
	 */
	private static function palette( $kind ) {
		if ( 'design' === $kind ) {
			return array( 'accent' => 'var(--acc)', 'atext' => 'var(--acc)', 'on' => 'var(--on-accent,#fff)', 'ink' => 'var(--ink)', 'line' => 'var(--line)', 'soft' => 'var(--soft)', 'paper' => 'var(--paper)' );
		}
		// Standard WooCommerce pages are light in every ShopGlut Woo Theme, also in a dark one: only the accent comes
		// from the theme, and a light accent is darkened where it colors text.
		$hex   = function_exists( 'sgwt_data' ) ? (string) ( sgwt_data()['colors']['accent'] ?? '' ) : '';
		$light = preg_match( '/^#[0-9a-f]{6}$/i', $hex ) && 0.299 * hexdec( substr( $hex, 1, 2 ) ) + 0.587 * hexdec( substr( $hex, 3, 2 ) ) + 0.114 * hexdec( substr( $hex, 5, 2 ) ) > 170;
		// The theme's accent from its own data: not every theme's style sheet declares --accent.
		$accent = 'var(--accent,' . ( preg_match( '/^#[0-9a-f]{6}$/i', $hex ) ? $hex : '#2271b1' ) . ')';
		return array( 'accent' => $accent, 'atext' => $light ? 'color-mix(in srgb,' . $accent . ' 45%,#000)' : $accent, 'on' => 'var(--on-accent,#fff)' );
	}

	/** Colors written inside a template's CSS, replaced by the page's own. */
	private static function theme_colors( $kind ) {
		$c   = self::palette( $kind );
		$out = array( 'color:#fff' => 'color:' . $c['on'] );
		if ( isset( $c['paper'] ) ) {
			$out['background:#fff'] = 'background:' . $c['paper'];
		}
		return $out;
	}

	/**
	 * Variables that follow the theme: those the layout's settings did not set.
	 *
	 * @param string $kind   "design" or "woo".
	 * @param int    $n      Template number.
	 * @param array  $def    The template's own changes to the default variables.
	 * @param array  $values The layout's settings.
	 * @return string CSS declarations that replace the defaults.
	 */
	private static function theme_vars( $kind, $n, $def, $values ) {
		if ( in_array( $n, self::OWN_COLORS, true ) ) {
			return '';
		}
		$c    = self::palette( $kind );
		$base = self::base_vars();
		$vars = array();
		if ( ! isset( $def['accent'] ) ) {
			$vars['accent'] = $c['accent'];
		}
		if ( isset( $c['ink'] ) && ! isset( $def['text'] ) ) {
			$vars['text'] = $c['ink'];
		}
		if ( isset( $c['line'] ) && ! isset( $def['border'] ) ) {
			$vars['border'] = $c['line'];
		}
		$on = $def['on_text'] ?? $base['on_text'];
		if ( $base['on_text'] === $on ) {
			// The accent itself is the open tab's color; themes with a light accent name a readable one.
			$vars['on_text'] = empty( $values['accent'] ) ? $c['atext'] : 'var(--sgt-accent)';
		} elseif ( '#ffffff' === $on ) {
			$vars['on_text'] = $c['on'];
		} elseif ( isset( $c['ink'] ) && in_array( $on, array( '#111827', '#1d2327' ), true ) ) {
			$vars['on_text'] = $c['ink'];
		}
		if ( isset( $c['soft'] ) && in_array( $def['bg'] ?? '', array( '#f3f4f6', '#f6f7f7', '#e9ecef', '#e5e7eb' ), true ) ) {
			$vars['bg'] = $c['soft'];
		}
		if ( isset( $c['paper'] ) && in_array( $def['panel_bg'] ?? '', array( '#ffffff', '#f9fafb' ), true ) ) {
			$vars['panel_bg'] = $c['paper'];
		}
		if ( isset( $c['paper'], $def['icon_bg'] ) && '#ffffff' === $def['icon_bg'] ) {
			$vars['icon_bg'] = $c['paper'];
		}
		$css = '';
		foreach ( $vars as $key => $value ) {
			if ( empty( $values[ $key ] ) ) {
				$css .= '--sgt-' . str_replace( '_', '-', $key ) . ':' . $value . ';';
			}
		}
		return $css;
	}

	/** A page design draws its own boxed, centred or vertical tabs: take that off before the template. */
	private static function design_reset() {
		return ''
			. '{box}{display:block;border:0;border-radius:0;background:none}'
			. '{box} .th{display:flex;flex-direction:row;justify-content:flex-start;padding:0;margin:0;border:0;background:none;gap:var(--sgt-gap)}'
			. '{box} .th>button{border:0;box-shadow:none;background:none;text-transform:none;letter-spacing:normal;text-align:left;font-family:inherit}'
			. '{box} .tb{padding:0}{box} .tb>.pane{padding:20px 0}';
	}

	/** Rules every template starts from: they remove the theme's own tab look. */
	private static function reset() {
		return ''
			. '{nav}{display:flex;flex-wrap:wrap;gap:var(--sgt-gap);padding:0;margin:0 0 0;border:0;overflow:visible;list-style:none;background:none}{nav}::before,{nav}::after{display:none}'
			. '{li},{li}.active{margin:0;padding:0;border:0;border-radius:0;background:none;box-shadow:none;display:block;float:none;position:static}{li}::before,{li}::after{display:none}'
			. '{a}{display:block;padding:var(--sgt-pady) var(--sgt-padx);color:var(--sgt-text);background:var(--sgt-bg);font-size:var(--sgt-size);font-weight:500;text-decoration:none;border-radius:var(--sgt-radius);line-height:1.3;cursor:pointer;transition:background .2s,color .2s,border-color .2s}'
			. '{on},{on}:hover{color:var(--sgt-on-text)}'
			. '{panel}{background:var(--sgt-panel-bg)}';
	}

	/**
	 * Values of the layout settings, empty ones left out.
	 *
	 * @param array|null $layout Layout row.
	 * @return array
	 */
	public static function values( $layout ) {
		$all = (array) ( $layout['settings'][ self::BOX ]['tab_style'] ?? array() );
		foreach ( self::GROUPS as $group ) {
			$all += (array) ( $layout['settings'][ $group ] ?? array() );
		}
		return array_filter(
			$all,
			static function ( $value ) {
				return '' !== $value && null !== $value && false !== $value;
			}
		);
	}

	/**
	 * One setting of the design in use.
	 *
	 * @param string $key     Setting.
	 * @param mixed  $default Value when it is not set, or no design is in use.
	 * @return mixed
	 */
	public static function value( $key, $default = '' ) {
		$layout = self::active_layout();
		return $layout ? ( self::values( $layout )[ $key ] ?? $default ) : $default;
	}

	/** Number of a layout's template. */
	public static function number( $layout ) {
		return (int) preg_replace( '/\D/', '', (string) ( $layout['template'] ?? '' ) );
	}

	/**
	 * The active Product Tabs layout for the product being shown (cached for the request).
	 *
	 * @return array|null
	 */
	public static function active_layout() {
		static $cache = array();
		$id = function_exists( 'is_product' ) && is_product() ? (int) get_queried_object_id() : 0;
		if ( ! array_key_exists( $id, $cache ) ) {
			$preview = self::preview();
			if ( ! $preview && ! function_exists( 'shopglut_get_active_layout' ) ) {
				return null;
			}
			$cache[ $id ] = $preview ? $preview : shopglut_get_active_layout( 'product-tabs', array( 'product_id' => $id ) );
		}
		return $cache[ $id ];
	}

	/**
	 * The active layout when it draws tabs of its own: not "Theme tabs", which keeps the look the page has.
	 *
	 * @return array|null
	 */
	public static function active_design() {
		$layout = self::active_layout();
		return $layout && self::number( $layout ) ? $layout : null;
	}

	/**
	 * The layout being edited, with its unsaved settings: on the demo beside the Customize screen only.
	 *
	 * @return array|null
	 */
	public static function preview() {
		static $layout = null;
		if ( null === $layout ) {
			$layout = false;
			if ( class_exists( 'ShopGlut_Design_Live' ) && ShopGlut_Design_Live::is_frame() && current_user_can( ShopGlut_Admin::cap( 'module:product-tabs' ) ) ) {
				$found = ShopGlut_Layouts::get( absint( $_GET['shopglut_preview'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- is_frame() checked that it is set; read only.
				if ( $found && 'product-tabs' === $found['module'] ) {
					$layout = ShopGlut_Design_Live::with_draft( $found );
				}
			}
		}
		return $layout ? $layout : null;
	}

	/**
	 * Whether a template's look uses a variable, so its setting changes something.
	 *
	 * @param int    $n   Template number.
	 * @param string $var Variable, for example border.
	 * @return bool
	 */
	public static function uses( $n, $var ) {
		$def = self::defs()[ $n ] ?? null;
		if ( ! $def ) {
			return false;
		}
		$vars = array_merge( self::base_vars(), (array) $def[0] );
		return false !== strpos( $def[1] . $vars['on_text'], '--sgt-' . $var . ')' ) || ( 'accent' === $var && 'none' !== ( $def[2]['shape'] ?? 'none' ) );
	}

	/**
	 * A template's own value of a size, as a number: the hint in an empty field.
	 *
	 * @param int    $n   Template number.
	 * @param string $var Variable.
	 * @return string
	 */
	public static function own_size( $n, $var ) {
		$vars = array_merge( self::base_vars(), (array) ( self::defs()[ $n ][0] ?? array() ) );
		return preg_match( '/^(\d+)px$/', (string) ( $vars[ $var ] ?? '' ), $m ) ? $m[1] : '';
	}

	/**
	 * Icon settings of a template and layout: position (none, left, top, right, only) and shape (none, circle, rounded, square).
	 *
	 * @param array $layout Layout row.
	 * @return array pos, shape, on.
	 */
	public static function icon_mode( $layout ) {
		$n      = self::number( $layout );
		$defs   = self::defs();
		$own    = (array) ( $defs[ $n ][2] ?? array() ) + array( 'pos' => 'none', 'shape' => 'none', 'on' => false );
		$values = self::values( $layout );
		$pos    = in_array( $values['icon_pos'] ?? '', array( 'none', 'left', 'top', 'right' ), true ) ? $values['icon_pos'] : $own['pos'];
		$shape  = in_array( $values['icon_shape'] ?? '', array( 'none', 'circle', 'rounded', 'square' ), true ) ? $values['icon_shape'] : $own['shape'];
		$on     = $own['on'];
		if ( 'on' === ( $values['default_icons'] ?? '' ) ) {
			$on = true;
		} elseif ( 'off' === ( $values['default_icons'] ?? '' ) ) {
			$on = false;
		}
		return array( 'pos' => $pos, 'shape' => $shape, 'on' => $on );
	}

	/** Whether tabs without an icon get a default one. */
	public static function icons_on( $layout ) {
		return self::icon_mode( $layout )['on'] && 'none' !== self::icon_mode( $layout )['pos'];
	}

	/** Default icon of a tab by its key. */
	public static function default_icon( $key ) {
		$map = array(
			'description'            => 'dashicons-media-text',
			'additional_information' => 'dashicons-list-view',
			'reviews'                => 'dashicons-star-filled',
			'shipping'               => 'dashicons-airplane',
			'faq'                    => 'dashicons-editor-help',
			'video'                  => 'dashicons-video-alt3',
			'map'                    => 'dashicons-location',
		);
		foreach ( $map as $word => $icon ) {
			if ( false !== strpos( (string) $key, $word ) ) {
				return $icon;
			}
		}
		return 'dashicons-text-page';
	}

	/** CSS of the icon position and shape. */
	private static function icon_css( $mode ) {
		if ( 'none' === $mode['pos'] ) {
			// The design draws no icons of its own; a tab that has one still shows it before the title.
			return '{a} .dashicons{width:var(--sgt-icon);height:var(--sgt-icon);font-size:var(--sgt-icon);line-height:1;vertical-align:middle;margin-right:6px}';
		}
		$css = '{a}{position:relative}{a} .dashicons{width:var(--sgt-icon);height:var(--sgt-icon);font-size:var(--sgt-icon);line-height:1;flex:none}';
		$pos = array(
			'left'  => '{a}{display:flex;align-items:center;gap:8px}',
			'top'   => '{a}{display:flex;flex-direction:column;align-items:center;gap:8px;text-align:center}',
			'right' => '{a}{display:flex;flex-direction:row-reverse;align-items:center;justify-content:flex-end;gap:8px}',
		);
		$css .= $pos[ $mode['pos'] ];
		$round = array( 'circle' => '50%', 'rounded' => '12px', 'square' => '0' );
		if ( isset( $round[ $mode['shape'] ] ) ) {
			$css .= '{a} .dashicons{box-sizing:content-box;padding:12px;border-radius:' . $round[ $mode['shape'] ] . ';background:var(--sgt-icon-bg);transition:background .2s,color .2s}{on} .dashicons{background:var(--sgt-accent);color:#fff}';
		}
		return $css;
	}

	/**
	 * CSS of a layout: the template with the layout's settings applied.
	 *
	 * @param array $layout    Layout row.
	 * @param string $prefix   Optional selector in front of every rule (previews).
	 * @return string
	 */
	public static function css( $layout, $prefix = '' ) {
		$n    = self::number( $layout );
		$defs = self::defs();
		if ( ! isset( $defs[ $n ] ) ) {
			return '';
		}
		$vars   = array_merge( self::base_vars(), (array) $defs[ $n ][0] );
		$values = self::values( $layout );
		foreach ( array( 'accent', 'text', 'bg', 'panel_bg', 'border' ) as $key ) {
			$color = isset( $values[ $key ] ) ? sanitize_hex_color( (string) $values[ $key ] ) : '';
			if ( $color ) {
				$vars[ $key ] = $color;
			}
		}
		if ( ! empty( $values['on_text'] ) && sanitize_hex_color( (string) $values['on_text'] ) ) {
			$vars['on_text'] = sanitize_hex_color( (string) $values['on_text'] );
		}
		foreach ( array( 'radius', 'gap', 'padx', 'pady' ) as $key ) {
			if ( isset( $values[ $key ] ) && is_numeric( $values[ $key ] ) ) {
				$vars[ $key ] = absint( $values[ $key ] ) . 'px';
			}
		}
		if ( isset( $values['icon_size'] ) && absint( $values['icon_size'] ) ) {
			$vars['icon'] = min( 80, absint( $values['icon_size'] ) ) . 'px';
		}
		if ( isset( $values['size'] ) && absint( $values['size'] ) ) {
			$vars['size'] = absint( $values['size'] ) . 'px';
		}
		$list = '';
		foreach ( $vars as $key => $value ) {
			$list .= '--sgt-' . str_replace( '_', '-', $key ) . ':' . $value . ';';
		}
		$css = '';
		foreach ( array( 'woo', 'design' ) as $kind ) {
			$tokens = self::tokens( $kind );
			if ( $prefix ) {
				$tokens = array_map(
					static function ( $selector ) use ( $prefix ) {
						return $prefix . ' ' . $selector;
					},
					$tokens
				);
			}
			$look  = $defs[ $n ][1];
			$theme = '';
			// Page designs always bring their colors; standard pages when a ShopGlut Woo Theme is active.
			if ( 'design' === $kind || function_exists( 'sgwt_data' ) ) {
				$theme = self::theme_vars( $kind, $n, (array) $defs[ $n ][0], $values );
				if ( ! in_array( $n, self::OWN_COLORS, true ) ) {
					$look = strtr( $look, self::theme_colors( $kind ) );
				}
			}
			// "Tabs on top" on a design that draws them at the side (the side choices are added by the display class).
			if ( 'horizontal' === ( $values['layout'] ?? '' ) ) {
				$look .= '{box}{display:block}{nav}{flex-direction:row;margin-bottom:14px}';
			}
			$sheet = '{box}{' . $list . $theme . '}' . ( 'design' === $kind ? self::design_reset() : '' ) . self::reset() . $look . self::icon_css( self::icon_mode( $layout ) );
			$css  .= strtr( $sheet, $tokens );
		}
		return $css;
	}
}
