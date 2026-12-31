<?php
/**
 * Measurement Price templates. A template is a set of starting values for the options of the Customize screen, and a few
 * lines of CSS. A saved template (a layout) stores only what was changed from them. What is measured and what it costs is
 * not part of a template: see class-calculators.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Measure_Templates class.
 */
class ShopGlut_Measure_Templates {

	const MODULE = 'measurement-price';

	/** The last free template. */
	const FREE = 15;

	/** Sections of the Customize screen that hold values of a template, and the options in each. Pro's start with pro_. */
	const GROUPS = array(
		'measure_layout' => array( 'layout', 'popup_button', 'unit_place', 'total_place', 'size_style', 'extra_style', 'slider', 'room_helper', 'breakdown', 'pack_price', 'pro_drawing', 'pro_sticky', 'pro_sticky_text' ),
		'measure_texts'  => array( 'title', 'width_label', 'length_label', 'height_label', 'price_label' ),
		'measure_look'   => array( 'color', 'text_color', 'panel_bg', 'panel_border', 'accent', 'radius', 'panel_pad', 'field_bg', 'field_color', 'field_border', 'field_radius', 'total_color', 'total_bg', 'total_size', 'custom_css' ),
	);

	/** Options of the store, on the Settings tab. All others belong to a template. */
	const STORE = array( 'unit_names', 'default_waste' );

	/** @var int Product whose settings are read now (see for_product()). */
	private static $product = 0;

	/** Hooks. */
	public static function init() {
		// Before a product page design changes a setting for its own page (priority 10).
		add_filter( 'shopglut_module_setting', array( __CLASS__, 'setting' ), 5, 3 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 10, 2 );
		add_filter( 'shopglut_live_editor_pages', array( __CLASS__, 'pages' ), 10, 2 );
		add_filter( 'shopglut_live_editor_focus', array( __CLASS__, 'focus' ), 10, 2 );
	}

	/**
	 * All templates: number => array( name, line, starting values, CSS ). 1-15 are free, 16-35 Pro. {b} is the calculator.
	 *
	 * @return array
	 */
	public static function defs() {
		$heading = __( 'Enter your size', 'shopglut' );
		$list    = array(
			1  => array( __( 'Classic', 'shopglut' ), __( 'Plain size boxes in a row, in the look of your theme.', 'shopglut' ), array(), '' ),
			2  => array(
				__( 'Framed card', 'shopglut' ),
				__( 'A white card with a thin border, two columns and the unit inside the box.', 'shopglut' ),
				array( 'layout' => 'columns', 'unit_place' => 'inside', 'title' => $heading, 'panel_bg' => '#ffffff', 'text_color' => '#1f2937', 'panel_border' => '#e5e7eb', 'panel_pad' => 20, 'radius' => 12, 'field_bg' => '#ffffff', 'field_color' => '#111827', 'field_border' => '#d1d5db', 'field_radius' => 8, 'total_size' => 20 ),
				'{b}{box-shadow:0 8px 24px rgba(0,0,0,.06)}{b} .sg-measure-total{border-top:1px solid #e5e7eb;padding-top:14px}',
			),
			3  => array(
				__( 'Name and box rows', 'shopglut' ),
				__( 'A light panel with the name on the left and the box on the right, one size per row.', 'shopglut' ),
				array( 'layout' => 'stacked', 'unit_place' => 'inside', 'panel_bg' => '#f3f4f6', 'text_color' => '#1f2937', 'panel_pad' => 18, 'radius' => 8, 'field_bg' => '#ffffff', 'field_color' => '#111827', 'field_border' => '#d1d5db', 'field_radius' => 6 ),
				'{b} .sgm-f:not(.is-check){display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}{b} .sgm-f:not(.is-check)>.sgm-l{flex:1 1 90px;margin:0}{b} .sgm-f:not(.is-check)>.sgm-in,{b} .sgm-f>select{flex:0 1 170px;width:170px!important}{b} .sg-m-slide{flex:1 1 100%}{b} .sgm-fields .sgm-f+.sgm-f,{b} .sgm-more .sgm-f+.sgm-f{border-top:1px solid rgba(0,0,0,.08);padding-top:10px}',
			),
			4  => array(
				__( 'One line', 'shopglut' ),
				__( 'The sizes in one frame with a × between them, as on a measuring sheet.', 'shopglut' ),
				array( 'unit_place' => 'inside', 'field_border' => 'none', 'total_size' => 20 ),
				'{b} .sgm-fields{display:flex;align-items:flex-end;border:1px solid var(--m-line);border-radius:10px;padding:10px 6px;flex-wrap:wrap;margin-bottom:14px}{b} .sgm-sizes select,{b} .sgm-more select{border:1px solid var(--m-line)!important;border-radius:8px}{b} .sgm-fields .sgm-f{flex:1 1 90px;margin:0;padding:0 12px;position:relative}{b} .sgm-fields .sgm-f .sgm-l{font-size:12px;opacity:.75}{b} .sgm-fields .sgm-in{width:100%}{b} .sgm-fields .sgm-in input{width:100%!important;padding-left:0!important;font-size:18px;background:transparent}{b} .sgm-fields .sgm-dim+.sgm-dim::before{content:"×";position:absolute;left:-6px;bottom:8px;font-size:18px;opacity:.6}{b} .sgm-fields .sg-m-room{flex:1 1 100%;padding:8px 12px 0}',
			),
			5  => array(
				__( 'Big price', 'shopglut' ),
				__( 'The price in large type on a block of your main color.', 'shopglut' ),
				array( 'layout' => 'columns', 'unit_place' => 'inside', 'field_radius' => 8, 'total_size' => 28, 'radius' => 10 ),
				'{b} .sg-measure-total{background:var(--m-c);color:var(--m-on);padding:16px 20px;border-radius:10px;display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:4px 14px}{b} .sg-measure-total .sgm-tl{font-size:14px;font-weight:500}{b} .sg-measure-total strong small{display:block;text-align:right}',
			),
			6  => array(
				__( 'Sliders', 'shopglut' ),
				__( 'A slider under every size that has a smallest and a largest value.', 'shopglut' ),
				array( 'layout' => 'stacked', 'unit_place' => 'inside', 'slider' => 1, 'panel_border' => '#d9dde3', 'panel_pad' => 18, 'radius' => 12, 'field_radius' => 999 ),
				'{b} .sgm-dim{display:grid;grid-template-columns:1fr 130px;align-items:center;gap:4px 14px}{b} .sgm-dim .sgm-l{margin:0;font-weight:600}{b} .sgm-dim .sgm-in input{text-align:center}{b} .sgm-dim .sg-m-slide{grid-column:1/-1;margin:2px 0 10px}',
			),
			7  => array(
				__( 'Popup', 'shopglut' ),
				__( 'A button on the product page opens the calculator in a window.', 'shopglut' ),
				array( 'layout' => 'popup', 'unit_place' => 'inside', 'title' => $heading, 'field_radius' => 8, 'field_border' => '#d1d5db', 'field_bg' => '#ffffff', 'field_color' => '#111827', 'text_color' => '#1f2937', 'total_size' => 20 ),
				'{b} .sg-measure-total{border-top:1px solid #e5e7eb;padding-top:14px}',
			),
			8  => array(
				__( 'Size buttons', 'shopglut' ),
				__( 'Your ready sizes as buttons, with the own-size boxes under them.', 'shopglut' ),
				array( 'layout' => 'columns', 'size_style' => 'buttons', 'unit_place' => 'inside', 'field_radius' => 8 ),
				'{b} .sgm-fields{border-top:1px solid var(--m-line);padding-top:14px}',
			),
			9  => array(
				__( 'Choice cards', 'shopglut' ),
				__( 'Paid extras as cards to click, with their price.', 'shopglut' ),
				array( 'layout' => 'columns', 'extra_style' => 'cards', 'size_style' => 'buttons', 'unit_place' => 'inside', 'field_radius' => 10, 'title' => $heading, 'total_size' => 22 ),
				'{b} .sgm-title{border-bottom:2px solid var(--m-c);padding-bottom:8px}',
			),
			10 => array(
				__( 'Underlined', 'shopglut' ),
				__( 'Boxes with only a line below them, and plenty of space.', 'shopglut' ),
				array( 'layout' => 'columns', 'unit_place' => 'inside', 'field_border' => 'none', 'field_radius' => 0, 'total_size' => 22 ),
				'{b} .sgm-fields,{b} .sgm-more{column-gap:28px;row-gap:18px}{b} .sgm-in input,{b} select,{b} .sgm-f>input[type=text]{border-bottom:2px solid var(--m-line)!important;background-color:transparent;padding-left:0!important}{b} .sgm-in input:focus,{b} select:focus{border-bottom-color:var(--m-c)!important;outline:0;box-shadow:none}{b} .sgm-l{font-size:12px;letter-spacing:.06em;text-transform:uppercase;opacity:.75}',
			),
			11 => array(
				__( 'Round', 'shopglut' ),
				__( 'Pill-shaped boxes and a pill with the price.', 'shopglut' ),
				array( 'layout' => 'columns', 'size_style' => 'buttons', 'extra_style' => 'cards', 'unit_place' => 'inside', 'field_radius' => 999, 'total_size' => 18 ),
				'{b} .sgm-in input,{b} select{padding-left:18px!important}{b} .sgm-choice,{b} .sgm-sizes button{border-radius:999px!important}{b} .sg-measure-total{display:inline-block;border:2px solid var(--m-c);border-radius:999px;padding:8px 20px}',
			),
			12 => array(
				__( 'Dark panel', 'shopglut' ),
				__( 'A dark panel with light text and dark boxes.', 'shopglut' ),
				array( 'layout' => 'columns', 'unit_place' => 'inside', 'title' => $heading, 'panel_bg' => '#111827', 'text_color' => '#e5e7eb', 'panel_pad' => 22, 'radius' => 12, 'field_bg' => '#1f2937', 'field_color' => '#ffffff', 'field_border' => '#4b5563', 'field_radius' => 8, 'total_color' => '#ffffff', 'total_size' => 24 ),
				'{b}{--m-line:rgba(255,255,255,.25)}{b} .sg-measure-total{border-top:1px solid #374151;padding-top:14px}',
			),
			13 => array(
				__( 'Receipt', 'shopglut' ),
				__( 'What the price is made of, line by line, with the total below.', 'shopglut' ),
				array( 'layout' => 'columns', 'breakdown' => 1, 'unit_place' => 'inside', 'panel_bg' => '#fffdf7', 'text_color' => '#292524', 'panel_border' => '#e7e2d3', 'panel_pad' => 20, 'radius' => 4, 'field_bg' => '#ffffff', 'field_color' => '#292524', 'field_border' => '#d6d3c8', 'field_radius' => 4, 'total_size' => 20 ),
				'{b} .sg-measure-lines,{b} .sg-measure-total{font-family:ui-monospace,Menlo,Consolas,monospace}{b} .sg-measure-lines{border-top:2px dashed #cfc8b4;padding-top:10px}{b} .sg-measure-total{border-top:2px dashed #cfc8b4;padding-top:10px;display:flex;flex-wrap:wrap;justify-content:space-between;gap:4px 12px}',
			),
			14 => array(
				__( 'Price on top', 'shopglut' ),
				__( 'The price above the boxes, so it is seen first while typing.', 'shopglut' ),
				array( 'layout' => 'columns', 'total_place' => 'top', 'unit_place' => 'inside', 'field_radius' => 8, 'total_size' => 26 ),
				'{b} .sg-measure-total{border-bottom:3px solid var(--m-c);padding-bottom:12px;margin-bottom:16px}{b} .sg-measure-total .sgm-tl{font-size:14px;font-weight:500}',
			),
			15 => array(
				__( 'Color edge', 'shopglut' ),
				__( 'A soft tint of your main color with a thick line on the left.', 'shopglut' ),
				array( 'layout' => 'columns', 'unit_place' => 'inside', 'title' => $heading, 'panel_pad' => 20, 'field_bg' => '#ffffff', 'field_color' => '#111827', 'field_border' => '#d1d5db', 'field_radius' => 6, 'total_size' => 20 ),
				'{b}{background:color-mix(in srgb,var(--m-c) 9%,transparent);border-left:6px solid var(--m-c);border-radius:0 10px 10px 0}',
			),
			// ShopGlut Pro: names only, the values and CSS come with it.
			16 => array( __( 'Blueprint', 'shopglut' ), __( 'White lines on blue squared paper, with a drawing of the typed size.', 'shopglut' ), array(), '' ),
			17 => array( __( 'Shop receipt', 'shopglut' ), __( 'A paper strip with a torn edge and every cost on its own line.', 'shopglut' ), array(), '' ),
			18 => array( __( 'Glass', 'shopglut' ), __( 'A frosted panel on a soft color background.', 'shopglut' ), array(), '' ),
			19 => array( __( 'Neon', 'shopglut' ), __( 'A dark panel with glowing boxes and price.', 'shopglut' ), array(), '' ),
			20 => array( __( 'Tape measure', 'shopglut' ), __( 'A yellow measuring tape along the top edge.', 'shopglut' ), array(), '' ),
			21 => array( __( 'Workshop', 'shopglut' ), __( 'A wooden board with cream boxes, for timber and boards.', 'shopglut' ), array(), '' ),
			22 => array( __( 'Soft raised', 'shopglut' ), __( 'A light panel with soft shadows, as if pressed out of the page.', 'shopglut' ), array(), '' ),
			23 => array( __( 'Gradient border', 'shopglut' ), __( 'A bright three-color border and a price in the same colors.', 'shopglut' ), array(), '' ),
			24 => array( __( 'Numbered steps', 'shopglut' ), __( 'Sizes, options and price as steps one, two and three.', 'shopglut' ), array(), '' ),
			25 => array( __( 'Ticket', 'shopglut' ), __( 'A ticket with notches and the price on the tear-off part.', 'shopglut' ), array(), '' ),
			26 => array( __( 'Chalkboard', 'shopglut' ), __( 'Chalk lines on a dark green board with a wooden frame.', 'shopglut' ), array(), '' ),
			27 => array( __( 'Split', 'shopglut' ), __( 'The boxes on the left, the price in a colored column on the right.', 'shopglut' ), array(), '' ),
			28 => array( __( 'Names on the border', 'shopglut' ), __( 'Outlined boxes with the name set into the line.', 'shopglut' ), array(), '' ),
			29 => array( __( 'Large numbers', 'shopglut' ), __( 'Very large numbers to type, for few fields and quick orders.', 'shopglut' ), array(), '' ),
			30 => array( __( 'Tile choices', 'shopglut' ), __( 'Paid choices as large picture or color tiles.', 'shopglut' ), array(), '' ),
			31 => array( __( 'Fixed price bar', 'shopglut' ), __( 'The price and the button stay on screen while the visitor scrolls.', 'shopglut' ), array(), '' ),
			32 => array( __( 'Live drawing', 'shopglut' ), __( 'A drawing beside the boxes that takes the shape of the typed size.', 'shopglut' ), array(), '' ),
			33 => array( __( 'Digital scale', 'shopglut' ), __( 'A gray device with the price on a green display.', 'shopglut' ), array(), '' ),
			34 => array( __( 'Magazine', 'shopglut' ), __( 'Serif type, thin lines and a large italic price.', 'shopglut' ), array(), '' ),
			35 => array( __( 'Color header', 'shopglut' ), __( 'A title bar and a price bar in your main color around the boxes.', 'shopglut' ), array(), '' ),
		);
		/**
		 * Measurement Price templates.
		 *
		 * @param array $list number => array( name, line, starting values, CSS ).
		 */
		return (array) apply_filters( 'shopglut_measure_template_defs', $list );
	}

	/** Number of a layout's template. */
	public static function number( $layout ) {
		return (int) preg_replace( '/\D/', '', (string) ( $layout['template'] ?? '' ) );
	}

	/** Starting values of a layout's template. */
	public static function preset( $layout ) {
		return (array) ( self::defs()[ self::number( $layout ) ][2] ?? array() );
	}

	/**
	 * Values of a layout: the template's, and what was changed.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function values( $layout ) {
		$out = self::preset( $layout );
		foreach ( array_keys( self::GROUPS ) as $group ) {
			$out = array_merge( $out, (array) ( $layout['settings'][ $group ] ?? array() ) );
		}
		// Boxes without a border stay so until a color is chosen; the color field itself cannot hold "none".
		if ( '' === ( $out['field_border'] ?? null ) ) {
			$out['field_border'] = self::preset( $layout )['field_border'] ?? '';
		}
		return $out;
	}

	/**
	 * The template used for a product, as array( layout ID, template number, values ); null when none is in use.
	 *
	 * @param int $id Product; 0 for the product read now, or of the page.
	 * @return array|null
	 */
	public static function current( $id = 0 ) {
		static $cache = array();
		$id = $id ? $id : self::$product;
		if ( ! $id && did_action( 'wp' ) && function_exists( 'is_product' ) && is_product() ) {
			$id = (int) get_queried_object_id();
		}
		if ( ! did_action( 'init' ) ) {
			return null;
		}
		if ( ! array_key_exists( $id, $cache ) ) {
			$layout       = self::preview();
			$layout       = $layout ? $layout : shopglut_get_active_layout( self::MODULE, array( 'product_id' => $id ) );
			$cache[ $id ] = $layout ? array( (int) $layout['id'], self::number( $layout ), self::values( $layout ) ) : null;
		}
		return $cache[ $id ];
	}

	/**
	 * Read settings for one product: the shop, the cart and shortcodes show products that are not the page's own.
	 *
	 * @param WC_Product|int $product Product or its ID.
	 * @param callable       $read    Reads the settings.
	 * @return mixed What it returns.
	 */
	public static function for_product( $product, $read ) {
		$was           = self::$product;
		self::$product = $product instanceof WC_Product ? ( $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id() ) : absint( $product );
		try {
			return $read();
		} finally {
			self::$product = $was;
		}
	}

	/**
	 * A setting of the module: the options of a template come from the template in use.
	 *
	 * @param mixed  $value  Value.
	 * @param string $module Module ID.
	 * @param string $key    Setting.
	 * @return mixed
	 */
	public static function setting( $value, $module, $key ) {
		if ( self::MODULE !== $module || in_array( $key, self::STORE, true ) ) {
			return $value;
		}
		$now = self::current();
		return $now && array_key_exists( $key, $now[2] ) ? $now[2][ $key ] : $value;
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
			if ( ShopGlut_Design_Live::is_frame() && current_user_can( ShopGlut_Admin::cap( 'module:' . self::MODULE ) ) ) {
				$found = ShopGlut_Layouts::get( absint( $_GET['shopglut_preview'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- is_frame() checked that it is set; read only.
				if ( $found && self::MODULE === $found['module'] ) {
					$layout = ShopGlut_Design_Live::with_draft( $found );
				}
			}
		}
		return $layout ? $layout : null;
	}

	/** The accent of a ShopGlut Woo Theme from its own data: not every theme's style sheet declares --accent. */
	public static function theme_color() {
		$hex = function_exists( 'sgwt_data' ) ? (string) sanitize_hex_color( (string) ( sgwt_data()['colors']['accent'] ?? '' ) ) : '';
		return $hex ? '.sg-measure{--m-c:var(--acc,var(--accent,' . $hex . '));--m-on:var(--on-accent,' . self::on( $hex ) . ')}' : '';
	}

	/** Black or white, whichever is read more easily on a color. */
	private static function on( $hex ) {
		$hex = ltrim( $hex, '#' );
		$hex = 3 === strlen( $hex ) ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex;
		return 0.299 * hexdec( substr( $hex, 0, 2 ) ) + 0.587 * hexdec( substr( $hex, 2, 2 ) ) + 0.114 * hexdec( substr( $hex, 4, 2 ) ) > 160 ? '#111111' : '#ffffff';
	}

	/**
	 * CSS of a template with its options.
	 *
	 * @param array $now See current().
	 * @return string
	 */
	public static function css( $now ) {
		list( $id, $n, $v ) = $now;
		$box   = '.sg-measure.sgm-l' . $id;
		$color = static function ( $key ) use ( $v ) {
			return (string) sanitize_hex_color( (string) ( $v[ $key ] ?? '' ) );
		};
		$size  = static function ( $key ) use ( $v ) {
			return isset( $v[ $key ] ) && is_numeric( $v[ $key ] ) ? min( 999, absint( $v[ $key ] ) ) : null;
		};
		// The template first, so that an option changed in the Customize screen wins over it.
		$css  = str_replace( '{b}', $box, (string) ( self::defs()[ $n ][3] ?? '' ) );
		$main = $color( 'color' );
		$own  = $main ? "--m-c:$main;--m-on:" . self::on( $main ) . ';' : '';
		if ( $color( 'text_color' ) ) {
			$own .= 'color:' . $color( 'text_color' ) . ';';
			$css .= "$box label,$box legend,$box summary,$box .sgm-title,$box p{color:inherit}";
		}
		$own .= $color( 'panel_bg' ) ? 'background-color:' . $color( 'panel_bg' ) . ';' : '';
		$own .= $color( 'panel_border' ) ? 'border:1px solid ' . $color( 'panel_border' ) . ';' : '';
		$own .= null !== $size( 'panel_pad' ) ? 'padding:' . $size( 'panel_pad' ) . 'px;' : ( $color( 'panel_bg' ) || $color( 'panel_border' ) ? 'padding:16px;' : '' );
		$own .= null !== $size( 'radius' ) ? 'border-radius:' . $size( 'radius' ) . 'px;' : '';
		// The line on the left comes after the border it is part of.
		$own .= $color( 'accent' ) ? 'border-left:3px solid ' . $color( 'accent' ) . ';' . ( null === $size( 'panel_pad' ) ? 'padding-left:12px;' : '' ) : '';
		$css .= $own ? $box . '{' . $own . '}' : '';

		$field  = $color( 'field_bg' ) ? 'background-color:' . $color( 'field_bg' ) . ';' : '';
		$field .= $color( 'field_color' ) ? 'color:' . $color( 'field_color' ) . ';' : '';
		$field .= 'none' === ( $v['field_border'] ?? '' ) ? 'border:0;box-shadow:none;' : ( $color( 'field_border' ) ? 'border:1px solid ' . $color( 'field_border' ) . ';' : '' );
		$field .= null !== $size( 'field_radius' ) ? 'border-radius:' . $size( 'field_radius' ) . 'px;' : '';
		$css   .= $field ? "$box input[type=number],$box input[type=text],$box select{" . $field . '}' : '';
		$css   .= $color( 'field_color' ) ? "$box .sgm-in .sgm-u{color:" . $color( 'field_color' ) . '}' : '';
		$css   .= null !== $size( 'field_radius' ) ? "$box .sgm-choice,$box .sgm-sizes button{border-radius:" . min( 14, $size( 'field_radius' ) ) . 'px}' : '';

		$total  = $color( 'total_color' ) ? 'color:' . $color( 'total_color' ) . ';' : '';
		$total .= $color( 'total_bg' ) ? 'background:' . $color( 'total_bg' ) . ';padding:12px 16px;border-radius:' . min( 14, (int) $size( 'radius' ) ) . 'px;' : '';
		$total .= $size( 'total_size' ) ? 'font-size:' . min( 80, $size( 'total_size' ) ) . 'px;' : '';
		$css   .= $total ? $box . ' .sg-measure-total{' . $total . '}' : '';
		return $css . str_replace( '</', '<\/', wp_strip_all_tags( (string) ( $v['custom_css'] ?? '' ) ) );
	}

	/**
	 * Save only what differs from the template, so Reset and "customized" are right.
	 *
	 * @param array $values Clean values.
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function write( $values, $layout ) {
		if ( self::MODULE !== ( $layout['module'] ?? '' ) ) {
			return $values;
		}
		require_once __DIR__ . '/class-fields.php';
		$plain = static function ( $value ) {
			return is_bool( $value ) ? (string) (int) $value : ( is_scalar( $value ) ? strtolower( (string) $value ) : '' );
		};
		foreach ( ShopGlut_Measure_Fields::sections( $layout ) as $section ) {
			$group = $section['id'];
			if ( ! isset( self::GROUPS[ $group ], $values[ $group ] ) || ! is_array( $values[ $group ] ) ) {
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

	/* The live demo beside the Customize screen. */

	/** Products to show, those sold by measurement first. */
	public static function pages( $pages, $layout ) {
		if ( self::MODULE !== $layout['module'] ) {
			return $pages;
		}
		$out = array();
		foreach ( ShopGlut_Measure_Calculators::products( '', 200 ) as $id ) {
			if ( count( $out ) < 15 && 'publish' === get_post_status( $id ) ) {
				$url         = add_query_arg( array( 'shopglut_preview' => (int) $layout['id'], 'sg_live' => 1 ), get_permalink( $id ) );
				/* translators: %s: product name. */
				$out[ $url ] = array( 'name' => sprintf( __( '%s (sold by measurement)', 'shopglut' ), html_entity_decode( get_the_title( $id ) ) ), 'url' => $url );
			}
		}
		// Then the others: they show the first calculator, or a sample. External and grouped products have none.
		$later = array();
		foreach ( ShopGlut_Design_Live::products( $layout ) as $page ) {
			$product = wc_get_product( url_to_postid( $page['url'] ) );
			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
				continue;
			}
			if ( $product->is_type( 'simple' ) ) {
				$out += array( $page['url'] => $page );
			} elseif ( $product->is_type( 'variable' ) ) {
				$later[ $page['url'] ] = $page;
			}
		}
		return array_values( $out + $later );
	}

	/** The part of the page the demo opens at. */
	public static function focus( $selector, $layout ) {
		return self::MODULE === $layout['module'] ? '.sg-measure-pop,.sg-measure' : $selector;
	}

	/* Settings saved before there were templates. */

	/** Move them to the template Classic, once, so the store looks as before. */
	public static function upgrade() {
		if ( get_option( 'shopglut_measure_moved' ) || ! add_option( 'shopglut_measure_moved', 1 ) ) {
			return;
		}
		if ( ShopGlut_Layouts::count( self::MODULE ) ) {
			return;
		}
		$name   = ShopGlut_Panels::module_option( self::MODULE );
		$old    = get_option( $name, array() );
		$old    = is_array( $old ) ? $old : array();
		$layout = array( 'module' => self::MODULE, 'template' => 'template1', 'settings' => array() );
		foreach ( self::GROUPS as $group => $keys ) {
			$mine = array_filter( array_intersect_key( $old, array_flip( $keys ) ), 'is_scalar' );
			if ( $mine ) {
				$layout['settings'][ $group ] = $mine;
			}
		}
		$made = ShopGlut_Layouts::create(
			self::MODULE,
			array(
				'name'     => self::defs()[1][0],
				'template' => 'template1',
				'status'   => 'active',
				'settings' => self::write( $layout['settings'], $layout ),
			)
		);
		if ( ! $made ) {
			delete_option( 'shopglut_measure_moved' );
			return;
		}
		if ( $old ) {
			update_option( $name, array_intersect_key( $old, array_flip( self::STORE ) ) );
		}
	}
}
