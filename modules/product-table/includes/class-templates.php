<?php
/**
 * Product Table templates. A template is a set of starting values for the options of the Customize screen, and a few
 * lines of CSS. A saved template (a layout) stores only what was changed from them.
 *
 * The CSS is scoped to the template's own class, so tables of different templates can be on one page. Where a table
 * takes the place of the store's own lists (section "Store pages") is shared by all templates and stays in the
 * module's option: another template never switches it off.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Table_Templates class.
 */
class ShopGlut_Product_Table_Templates {

	const MODULE = 'product-table';

	/** The last free template. */
	const FREE = 15;

	/** Set once the settings of versions before the templates were moved. */
	const MOVED = 'shopglut_table_moved';

	/** Sections of the Customize screen that belong to the template. */
	const GROUPS = array( 'table_columns', 'table_products', 'table_tools', 'table_cart', 'table_look', 'table_access' );

	/** The section shared by all templates, and its options. */
	const PLACES = 'table_places';
	const SHARED = array( 'archive_table', 'archive_shop', 'archive_category', 'archive_tag', 'archive_search', 'variation_table', 'variation_columns' );

	/** Options that are yes or no in a table's attributes and a switch on the screen. */
	const SWITCHES = array( 'in_stock', 'search', 'sort', 'sort_menu', 'total', 'select', 'ajax', 'zoom', 'download', 'print' );

	/** Hooks. */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'upgrade' ), 30 );
		add_filter( 'shopglut_module_setting', array( __CLASS__, 'setting' ), 5, 3 );
		add_filter( 'shopglut_layout_read', array( __CLASS__, 'read' ), 10, 2 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 10, 2 );
		add_filter( 'pre_update_option_' . self::option(), array( __CLASS__, 'keep' ), 10, 2 );
	}

	/** Option with the shared settings. */
	private static function option() {
		return ShopGlut_Panels::module_option( self::MODULE );
	}

	/**
	 * All templates: number => array( name, line, starting values, CSS ). 1-15 are free, 16-35 Pro.
	 *
	 * Tokens of the CSS: {f} the form around everything, {w} the box around the table, {t} the table, {h} a heading,
	 * {r} a row, {d} a cell, {b} buttons, {tools} the bar above, {foot} the line below. Colors and sizes of the
	 * Customize screen are the variables --pt-accent, --pt-on (text on it), --pt-head, --pt-head-text, --pt-bg,
	 * --pt-text, --pt-stripe, --pt-line, --pt-radius, --pt-size, --pt-pad and --pt-img.
	 *
	 * @return array
	 */
	public static function defs() {
		static $list = null;
		if ( null !== $list ) {
			return $list;
		}
		$wide = '@media(min-width:601px)';
		$list = array(
			1  => array( __( 'Theme table', 'shopglut' ), __( 'The look of your theme, with your own columns and tools.', 'shopglut' ), array(), '' ),
			2  => array(
				__( 'Striped rows', 'shopglut' ),
				__( 'Every second row on a light background, no lines.', 'shopglut' ),
				array( 'head_bg' => '#e5e7eb', 'head_color' => '#111827', 'bg' => '#ffffff', 'text' => '#1f2937', 'stripe' => '#f3f4f6', 'radius' => 8, 'pad' => 12 ),
				'{h},{d}{border:0}',
			),
			3  => array(
				__( 'Full grid', 'shopglut' ),
				__( 'Lines around every cell, like a spreadsheet.', 'shopglut' ),
				array( 'head_bg' => '#f9fafb', 'head_color' => '#374151', 'bg' => '#ffffff', 'text' => '#374151', 'line' => '#d1d5db', 'pad' => 10 ),
				'{t}{border-collapse:collapse}' . $wide . '{{h},{d}{border:1px solid var(--pt-line)}}',
			),
			4  => array(
				__( 'Dark heading', 'shopglut' ),
				__( 'White rows under a near-black heading.', 'shopglut' ),
				array( 'head_bg' => '#111827', 'head_color' => '#ffffff', 'bg' => '#ffffff', 'text' => '#1f2937', 'line' => '#e5e7eb', 'accent' => '#111827', 'radius' => 6, 'pad' => 13 ),
				'{h}{border:0}',
			),
			5  => array(
				__( 'Clean lines', 'shopglut' ),
				__( 'No pictures and no boxes: small capitals and hairlines.', 'shopglut' ),
				array( 'columns' => 'name,sku,price,stock,qty,cart', 'select' => 0, 'total' => 0, 'line' => '#d9d9d9', 'pad' => 14 ),
				'{h},{d}{background:transparent;border-width:0 0 1px}{h}{border-bottom:2px solid currentColor;font-size:.76em;letter-spacing:.1em;text-transform:uppercase}{d} .sg-pt-add{background:none!important;border:0!important;padding:4px 0!important;color:var(--pt-accent,inherit)!important;text-decoration:underline;text-underline-offset:4px;box-shadow:none}',
			),
			6  => array(
				__( 'White card', 'shopglut' ),
				__( 'The whole table on a white card with round corners and a soft shadow.', 'shopglut' ),
				array( 'bg' => '#ffffff', 'text' => '#1f2937', 'head_bg' => '#ffffff', 'head_color' => '#6b7280', 'line' => '#eef0f3', 'radius' => 18, 'pad' => 14, 'img' => 52, 'img_shape' => 'rounded' ),
				'{w}{padding:8px 14px;background:var(--pt-bg);box-shadow:0 10px 34px rgba(17,24,39,.12);margin-bottom:22px}{h}{font-weight:600;font-size:.85em}{r}:last-child td{border-bottom:0}',
			),
			7  => array(
				__( 'Separate rows', 'shopglut' ),
				__( 'Every product is a white strip of its own, with space between them.', 'shopglut' ),
				array( 'columns' => 'image,name,price,stock,qty,cart', 'bg' => '#ffffff', 'text' => '#1f2937', 'radius' => 12, 'pad' => 14, 'img_shape' => 'rounded' ),
				'{w}{padding:0 4px 10px;border-radius:0}{t}{border-collapse:separate;border-spacing:0 10px;border:0;background:transparent}{h}{background:transparent;border:0;padding-top:0;padding-bottom:0;font-size:.85em}' . $wide . '{{r}{filter:drop-shadow(0 2px 5px rgba(17,24,39,.13))}{d}{border:0}{d}:first-child,{d}[hidden]+td{border-radius:var(--pt-radius) 0 0 var(--pt-radius)}{d}:last-child{border-radius:0 var(--pt-radius) var(--pt-radius) 0}}',
			),
			8  => array(
				__( 'Order sheet', 'shopglut' ),
				__( 'Small rows for long lists: SKU first, line totals, quantities start at 0.', 'shopglut' ),
				array( 'columns' => 'sku,image,name,stock,price,qty,total', 'qty_default' => '0', 'page_size' => 50, 'filters' => 'category,stock', 'head_bg' => '#e8eef4', 'head_color' => '#1e3a5f', 'bg' => '#ffffff', 'text' => '#1f2937', 'line' => '#d5dde5', 'accent' => '#1e3a5f', 'size' => 13, 'pad' => 5, 'img' => 28 ),
				$wide . '{{h},{d}{border:1px solid var(--pt-line)}}{d}.sg-pt-sku{font-family:ui-monospace,Consolas,monospace}{d}.sg-pt-total,{d}.sg-pt-price{font-variant-numeric:tabular-nums}{d} input.qty{height:26px;min-height:0;padding:2px 6px;border-radius:4px}',
			),
			9  => array(
				__( 'Big pictures', 'shopglut' ),
				__( 'Large product pictures with a short description.', 'shopglut' ),
				array( 'columns' => 'image,name,description,price,cart', 'mobile_hide' => 'description', 'select' => 0, 'total' => 0, 'zoom' => 1, 'line' => '#e5e7eb', 'pad' => 16, 'img' => 120, 'img_shape' => 'rounded' ),
				'{h}{background:transparent;border-top:0}{d}{border-top:0}{d}.sg-pt-name{font-size:1.15em;font-weight:600}{d}.sg-pt-description{opacity:.8;max-width:340px}{d}.sg-pt-price{white-space:nowrap}',
			),
			10 => array(
				__( 'Color heading', 'shopglut' ),
				__( 'Heading and round buttons in your accent color.', 'shopglut' ),
				array( 'columns' => 'image,name,category,price,qty,cart', 'head_bg' => '#2563eb', 'head_color' => '#ffffff', 'bg' => '#ffffff', 'text' => '#1e293b', 'stripe' => '#eff6ff', 'line' => '#dbeafe', 'accent' => '#2563eb', 'radius' => 14, 'pad' => 12, 'img_shape' => 'round' ),
				'{h}{border:0}{b}{border-radius:99px!important;padding-left:20px;padding-right:20px}',
			),
			11 => array(
				__( 'Side line', 'shopglut' ),
				__( 'A colored line at the start of every row that grows under the pointer.', 'shopglut' ),
				array( 'columns' => 'image,name,sku,price,qty,cart', 'bg' => '#f8fafc', 'text' => '#1f2937', 'accent' => '#0f766e', 'pad' => 12 ),
				'{w}{border-radius:0}{t}{border-collapse:separate;border-spacing:0 6px;border:0;background:transparent}{h}{background:transparent;border:0}{d}{border:0}{r}>td:first-child,{r}>td[hidden]+td{box-shadow:inset 4px 0 0 var(--pt-accent);transition:box-shadow .2s}{r}:hover>td:first-child,{r}:hover>td[hidden]+td{box-shadow:inset 9px 0 0 var(--pt-accent)}@media(max-width:600px){{r}{border-left:4px solid var(--pt-accent);margin-bottom:10px}{r}>td:first-child,{r}>td[hidden]+td,{r}:hover>td:first-child,{r}:hover>td[hidden]+td{box-shadow:none}}',
			),
			12 => array(
				__( 'Price list', 'shopglut' ),
				__( 'Name, a line about it and the price, with dotted lines between.', 'shopglut' ),
				array( 'columns' => 'name,description,price,cart', 'select' => 0, 'total' => 0, 'filters' => '', 'variations' => 'no', 'line' => '#b9b2a6', 'pad' => 14 ),
				'{t}{border:0}{t} thead{display:none}{d}{background:transparent;border:0;border-bottom:1px dotted var(--pt-line)}{d}.sg-pt-name{font-size:1.12em;font-weight:600}{d}.sg-pt-description{opacity:.75;font-size:.92em}{d}.sg-pt-price{text-align:right;font-weight:600;white-space:nowrap}{d}.sg-pt-cart{text-align:right;white-space:nowrap}' . $wide . '{{d}.sg-pt-cart{width:1%}}',
			),
			13 => array(
				__( 'Option boxes', 'shopglut' ),
				__( 'One row for each product; size and color are chosen in the row.', 'shopglut' ),
				array( 'columns' => 'image,name,price,qty,cart', 'variations' => 'dropdown', 'bg' => '#ffffff', 'text' => '#292524', 'head_bg' => '#f5f5f4', 'head_color' => '#57534e', 'line' => '#e7e5e4', 'accent' => '#b45309', 'radius' => 10, 'pad' => 14, 'img' => 64, 'img_shape' => 'rounded' ),
				'{w}{border:1px solid var(--pt-line)}{h}{border:0}{d}{border-top:0}{r}:last-child td{border-bottom:0}{d}.sg-pt-name>a{font-weight:600}{d} .sg-pt-options select{border:1px solid var(--pt-line);border-radius:6px;background-color:#fff;color:inherit}',
			),
			14 => array(
				__( 'Product cards', 'shopglut' ),
				__( 'The rows as cards in a grid, with quantity and button on each.', 'shopglut' ),
				array( 'columns' => 'image,name,price,qty,cart', 'variations' => 'dropdown', 'page_size' => 12, 'sort' => 0, 'sort_menu' => 1, 'bg' => '#ffffff', 'text' => '#1f2937', 'line' => '#e5e7eb', 'radius' => 14, 'pad' => 6, 'img' => 180, 'img_shape' => 'rounded' ),
				self::cards( 220 ) . '{r}{border:1px solid var(--pt-line);padding:14px}{r}:hover{box-shadow:0 10px 24px rgba(17,24,39,.12)}{d}.sg-pt-image img{width:100%!important}{d}.sg-pt-name{font-weight:600}{d}.sg-pt-cart{margin-top:auto}{d}.sg-pt-cart .button{width:100%;text-align:center}',
			),
			15 => array(
				__( 'Dark table', 'shopglut' ),
				__( 'Light text on a dark panel, tools and totals included.', 'shopglut' ),
				array( 'head_bg' => '#1f2937', 'head_color' => '#9ca3af', 'bg' => '#111827', 'text' => '#e5e7eb', 'line' => '#273244', 'accent' => '#f59e0b', 'radius' => 14, 'pad' => 12, 'img_shape' => 'rounded' ),
				self::panel( '#1f2937', '#374151' ) . '{h}{border:0}{d}{border-top:0}',
			),
			// ShopGlut Pro: names only, the values and CSS come with it.
			16 => array( __( 'Gradient heading', 'shopglut' ), __( 'Two colors flow across the heading and the buttons.', 'shopglut' ), array(), '' ),
			17 => array( __( 'Glass', 'shopglut' ), __( 'See-through rows over a soft color background.', 'shopglut' ), array(), '' ),
			18 => array( __( 'Neon', 'shopglut' ), __( 'A dark panel with a glowing border and glowing prices.', 'shopglut' ), array(), '' ),
			19 => array( __( 'Gold line', 'shopglut' ), __( 'Black, fine gold lines and serif names.', 'shopglut' ), array(), '' ),
			20 => array( __( 'Invoice', 'shopglut' ), __( 'A sheet of paper with line totals and the sum at the foot.', 'shopglut' ), array(), '' ),
			21 => array( __( 'Soft raised', 'shopglut' ), __( 'Rows raised from the background with light and shade.', 'shopglut' ), array(), '' ),
			22 => array( __( 'Hard shadow', 'shopglut' ), __( 'Thick outlines and a solid shadow.', 'shopglut' ), array(), '' ),
			23 => array( __( 'Ticket rows', 'shopglut' ), __( 'Each row is a ticket with a tear-off end for the button.', 'shopglut' ), array(), '' ),
			24 => array( __( 'Magazine', 'shopglut' ), __( 'Large serif names, big pictures and a lot of space.', 'shopglut' ), array(), '' ),
			25 => array( __( 'Picture cards', 'shopglut' ), __( 'Tall pictures with the name and price written over them.', 'shopglut' ), array(), '' ),
			26 => array( __( 'Two-column list', 'shopglut' ), __( 'Wide cards side by side: picture at the start, details beside it.', 'shopglut' ), array(), '' ),
			27 => array( __( 'Order bar', 'shopglut' ), __( 'The total and the button stay at the bottom of the screen.', 'shopglut' ), array(), '' ),
			28 => array( __( 'Side filters', 'shopglut' ), __( 'Search and filters in a column beside the table.', 'shopglut' ), array(), '' ),
			29 => array( __( 'Price highlight', 'shopglut' ), __( 'The price column stands out on a colored band.', 'shopglut' ), array(), '' ),
			30 => array( __( 'Notebook', 'shopglut' ), __( 'Ruled paper with a red margin line.', 'shopglut' ), array(), '' ),
			31 => array( __( 'Terminal', 'shopglut' ), __( 'Green letters of one width on black.', 'shopglut' ), array(), '' ),
			32 => array( __( 'Menu card', 'shopglut' ), __( 'Two columns with dots from the name to the price, as in a restaurant.', 'shopglut' ), array(), '' ),
			33 => array( __( 'Pill rows', 'shopglut' ), __( 'Fully round rows with round pictures.', 'shopglut' ), array(), '' ),
			34 => array( __( 'Spreadsheet', 'shopglut' ), __( 'Row numbers, cell lines and a heading that stays in view.', 'shopglut' ), array(), '' ),
			35 => array( __( 'Wholesale board', 'shopglut' ), __( 'SKU, stock lights and line totals for trade customers.', 'shopglut' ), array(), '' ),
		);
		/**
		 * Product Table templates.
		 *
		 * @param array $list number => array( name, line, starting values, CSS with tokens ).
		 */
		$all = (array) apply_filters( 'shopglut_product_table_template_defs', $list );
		// Kept only once ShopGlut Pro had its turn.
		$list = did_action( 'init' ) ? $all : null;
		return $all;
	}

	/** CSS: rows as cards in a grid, on phones too. The headings are gone, so sorting is by the menu. */
	public static function cards( $width ) {
		return '{w}{overflow:visible;border-radius:0}{t},{t} tbody{display:block;border:0;background:transparent}{t} thead{display:none}{t} tbody{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(' . (int) $width . 'px,100%),1fr));gap:18px}{r}{display:flex;flex-direction:column;position:relative;box-sizing:border-box;background:var(--pt-bg);border-radius:var(--pt-radius);transition:box-shadow .2s}{d}{display:block;border:0;background:transparent!important;padding:calc(var(--pt-pad)/2) 0;text-align:left;width:auto}{d}::before{content:none}{d}.sg-pt-check{position:absolute;z-index:2;top:20px;left:20px;padding:0;line-height:1}{d}.sg-pt-check input{width:20px;height:20px;margin:0}';
	}

	/** CSS: the whole form on a panel in the row color, with fields to match. */
	public static function panel( $field, $border ) {
		return '{f}{box-sizing:border-box;padding:18px;border-radius:var(--pt-radius);background:var(--pt-bg);color:var(--pt-text)}{f} input:not([type=checkbox]),{f} select{background-color:' . $field . ';color:var(--pt-text);border:1px solid ' . $border . '}{f} input::placeholder{color:inherit;opacity:.65}{f} .sg-pt-foot,{f} .sg-pt-empty{color:inherit;margin-bottom:0}';
	}

	/** Number of a layout's template. */
	public static function number( $layout ) {
		return (int) preg_replace( '/\D/', '', (string) ( $layout['template'] ?? '' ) );
	}

	/** Whether a template can be drawn: a free one, or a Pro one with ShopGlut Pro. */
	public static function available( $n ) {
		$defs = self::defs();
		return isset( $defs[ $n ] ) && ( $n <= self::FREE || ( shopglut_is_pro() && '' !== $defs[ $n ][3] ) );
	}

	/* ---------------------------------------------------------------------
	 * Which layout
	 * ------------------------------------------------------------------- */

	/** The layout used by tables that name no template. Without one in use: the first template, as it comes. */
	public static function current() {
		$layout = ShopGlut_Product_Table_Preview::layout();
		$layout = $layout ? $layout : shopglut_get_active_layout( self::MODULE );
		return $layout && self::available( self::number( $layout ) ) ? $layout : self::bare( 1 );
	}

	private static function bare( $n ) {
		return array( 'id' => 0, 'module' => self::MODULE, 'template' => 'template' . $n, 'settings' => array() );
	}

	/**
	 * The layout of a template: with its saved options, else as it comes.
	 *
	 * @param int $n Template number.
	 * @return array
	 */
	public static function layout( $n ) {
		static $rows = null;
		$current = self::current();
		if ( $n === self::number( $current ) || ! self::available( $n ) ) {
			return $current;
		}
		$rows = null === $rows ? ShopGlut_Designs::layouts_by_template( ShopGlut_Modules::instance()->get( self::MODULE ) ) : $rows;
		$row  = isset( $rows[ 'template' . $n ] ) ? ShopGlut_Layouts::get( $rows[ 'template' . $n ] ) : null;
		return $row ? $row : self::bare( $n );
	}

	/* ---------------------------------------------------------------------
	 * Values
	 * ------------------------------------------------------------------- */

	/** Starting value of an option of a template, as its field holds it. */
	public static function start( $n, $key ) {
		$preset = (array) ( self::defs()[ $n ][2] ?? array() );
		$value  = $preset[ $key ] ?? ( ShopGlut_Module_Product_Table::defaults()[ $key ] ?? '' );
		return in_array( $key, self::SWITCHES, true ) ? (int) ( $value && 'no' !== $value ) : $value;
	}

	/** "a, b,c" => array( a, b, c ). */
	public static function split( $text ) {
		return array_values( array_filter( array_map( 'trim', explode( ',', (string) $text ) ), 'strlen' ) );
	}

	/** Columns of a template as rows of the editor. */
	public static function start_rows( $n ) {
		return self::rows( self::start( $n, 'columns' ), self::start( $n, 'mobile_hide' ), self::start( $n, 'guest_hide' ) );
	}

	/**
	 * Columns written as text => rows of the editor.
	 *
	 * @param string $columns Columns with their headings: "name:Item,price".
	 * @param string $phones  Keys hidden on phones.
	 * @param string $guests  Keys hidden from visitors who are not signed in.
	 * @return array[]
	 */
	public static function rows( $columns, $phones = '', $guests = '' ) {
		$known  = ShopGlut_Product_Table_Fields::columns();
		$phones = self::split( $phones );
		$guests = self::split( $guests );
		$out    = array();
		foreach ( self::split( $columns ) as $column ) {
			list( $key, $label ) = ShopGlut_Module_Product_Table::column_parts( $column );
			$out[]               = array(
				'key'    => isset( $known[ $key ] ) ? $key : 'custom',
				'custom' => isset( $known[ $key ] ) ? '' : $key,
				'label'  => (string) $label,
				'phone'  => (int) in_array( $key, $phones, true ),
				'guest'  => (int) in_array( $key, $guests, true ),
			);
		}
		return $out;
	}

	/** Rows of the editor => columns, mobile_hide and guest_hide as text. */
	public static function columns( $rows ) {
		$out = array( 'columns' => array(), 'mobile_hide' => array(), 'guest_hide' => array() );
		foreach ( (array) $rows as $row ) {
			// A comma or a space would split the list, a colon the heading.
			$key = 'custom' === ( $row['key'] ?? '' ) ? preg_replace( '/[^\w:-]/', '', (string) ( $row['custom'] ?? '' ) ) : (string) ( $row['key'] ?? '' );
			if ( '' === $key || isset( $out['columns'][ $key ] ) ) {
				continue;
			}
			$label                  = trim( str_replace( array( ',', ':' ), ' ', (string) ( $row['label'] ?? '' ) ) );
			$out['columns'][ $key ] = '' === $label ? $key : $key . ':' . $label;
			if ( ! empty( $row['phone'] ) ) {
				$out['mobile_hide'][] = $key;
			}
			if ( ! empty( $row['guest'] ) ) {
				$out['guest_hide'][] = $key;
			}
		}
		return array_map( static function ( $list ) { return implode( ',', $list ); }, $out );
	}

	/**
	 * Attributes and look of a layout: the template's, and what was changed.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function values( $layout ) {
		$out = (array) ( self::defs()[ self::number( $layout ) ][2] ?? array() );
		foreach ( self::GROUPS as $group ) {
			foreach ( (array) ( $layout['settings'][ $group ] ?? array() ) as $key => $value ) {
				if ( 'cols' === $key ) {
					$cols = self::columns( $value );
					// A table without any column would be empty: then the template's own.
					$out = '' === $cols['columns'] ? $out : array_merge( $out, $cols );
				} else {
					$out[ $key ] = is_array( $value ) ? implode( ',', array_filter( $value, 'is_scalar' ) ) : $value;
				}
			}
		}
		foreach ( self::SWITCHES as $key ) {
			if ( isset( $out[ $key ] ) ) {
				$out[ $key ] = $out[ $key ] && 'no' !== $out[ $key ] ? 'yes' : 'no';
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Look
	 * ------------------------------------------------------------------- */

	private static function is_light( $hex ) {
		$hex = 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
		return 0.299 * hexdec( substr( $hex, 1, 2 ) ) + 0.587 * hexdec( substr( $hex, 3, 2 ) ) + 0.114 * hexdec( substr( $hex, 5, 2 ) ) > 160;
	}

	/**
	 * CSS of a template with its colors and sizes.
	 *
	 * @param int $n Template number.
	 * @return string
	 */
	public static function css( $n ) {
		$v   = self::values( self::layout( $n ) );
		$var = array();
		foreach ( array( 'accent' => 'accent', 'btn_text' => 'on', 'head_bg' => 'head', 'head_color' => 'head-text', 'bg' => 'bg', 'text' => 'text', 'stripe' => 'stripe', 'line' => 'line' ) as $key => $name ) {
			$color = sanitize_hex_color( (string) ( $v[ $key ] ?? '' ) );
			if ( $color ) {
				$var[ $name ] = $color;
			}
		}
		foreach ( array( 'radius', 'size', 'pad', 'img' ) as $key ) {
			if ( isset( $v[ $key ] ) && is_numeric( $v[ $key ] ) ) {
				$var[ $key ] = min( 600, absint( $v[ $key ] ) ) . 'px';
			}
		}
		if ( isset( $var['accent'] ) && ! isset( $var['on'] ) ) {
			// Black or white on the accent, whichever reads better.
			$var['on'] = self::is_light( $var['accent'] ) ? '#111111' : '#ffffff';
		}
		// Rules for what is set; everything else keeps the look of the theme.
		$rules = array(
			'accent'    => '{b}{background:var(--pt-accent)!important;border-color:var(--pt-accent)!important}',
			'on'        => '{b}{color:var(--pt-on)!important}',
			'head'      => '{h}{background:var(--pt-head)!important}',
			'head-text' => '{h}{color:var(--pt-head-text)!important}',
			'bg'        => '{d}{background:var(--pt-bg)}',
			'text'      => '{d},{d} a:not(.button){color:var(--pt-text)}',
			'stripe'    => '{t} tbody tr:nth-child(even of :not([hidden])) td{background:var(--pt-stripe)}',
			'line'      => '{d}{border-color:var(--pt-line);border-bottom:1px solid var(--pt-line)}',
			'radius'    => '{w}{border-radius:var(--pt-radius)}',
			'size'      => '{t}{font-size:var(--pt-size)}',
			'pad'       => '{h},{d}{padding:var(--pt-pad) 12px}',
			'img'       => '{d}.sg-pt-image img{width:var(--pt-img)!important;height:var(--pt-img)!important;max-width:none}',
		);
		// Every design draws plain links and fields the same way, whatever the theme does; the first one is the theme's.
		$css  = 1 === $n ? '' : '{t}{border:0}{d} a:not(.button){color:inherit;text-decoration:none}{d} a:not(.button):hover{text-decoration:underline}{d} ins{background:none;color:inherit;text-decoration:none}{d} del{opacity:.55;font-weight:400}{f} input:not([type=checkbox]),{f} select{box-sizing:border-box;height:38px;margin:0;padding:5px 11px;border:1px solid rgba(127,127,127,.45);border-radius:8px;background-color:#fff;color:#1f2937;font-size:14px;line-height:1.3}{f} .sg-pt-options select{height:32px;padding:3px 8px;font-size:13px}{f} .sg-ptable-tools{margin-bottom:16px}';
		$list = '';
		foreach ( $var as $name => $value ) {
			$list .= '--pt-' . $name . ':' . $value . ';';
			$css  .= $rules[ $name ];
		}
		$shape = array( 'square' => '0', 'rounded' => '10px', 'round' => '50%' )[ $v['img_shape'] ?? '' ] ?? '';
		if ( '' !== $shape ) {
			$css .= '{d}.sg-pt-image img{border-radius:' . $shape . '}';
		}
		if ( $list ) {
			$css .= '{t} thead th{border-color:var(--pt-line,currentColor)}@media(max-width:600px){{d}{border-width:0;padding:5px 12px}}';
		}
		$css = ( $list ? '{f}{' . $list . '}' : '' ) . $css . (string) ( self::defs()[ $n ][3] ?? '' );
		$f   = '.sg-ptable-form.sg-pt-t' . (int) $n;
		$t   = $f . ' .sg-ptable.shop_table';
		return strtr(
			$css,
			array(
				'{f}'     => $f,
				'{w}'     => $f . ' .sg-ptable-wrap',
				'{t}'     => $t,
				'{h}'     => $t . ' thead th',
				'{r}'     => $t . ' tbody tr:not([hidden])',
				'{d}'     => $t . ' tbody td',
				'{b}'     => $f . ' .button.button',
				'{tools}' => $f . ' .sg-ptable-tools',
				'{foot}'  => $f . ' .sg-pt-foot',
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * The Customize screen
	 * ------------------------------------------------------------------- */

	/** A shared setting: the unsaved one on the editor's demo. */
	public static function setting( $value, $module, $key ) {
		if ( self::MODULE !== $module || ! in_array( $key, self::SHARED, true ) ) {
			return $value;
		}
		$layout = ShopGlut_Product_Table_Preview::layout();
		return $layout['settings'][ self::PLACES ][ $key ] ?? $value;
	}

	/** Give the Customize screen the shared settings with the template's own. */
	public static function read( $settings, $layout ) {
		if ( self::MODULE !== $layout['module'] ) {
			return $settings;
		}
		$settings                 = (array) $settings;
		$settings[ self::PLACES ] = array_intersect_key( (array) get_option( self::option(), array() ), array_flip( self::SHARED ) );
		return $settings;
	}

	/** Store the shared settings in the module's option, and with the template only what differs from how it came. */
	public static function write( $values, $layout ) {
		if ( self::MODULE !== ( $layout['module'] ?? '' ) ) {
			return $values;
		}
		if ( isset( $values[ self::PLACES ] ) ) {
			update_option( self::option(), (array) $values[ self::PLACES ] + (array) get_option( self::option(), array() ) );
			unset( $values[ self::PLACES ] );
		}
		return self::changes( $values, $layout );
	}

	/** The values of a layout that differ from its template. */
	private static function changes( $values, $layout ) {
		$n     = self::number( $layout );
		$plain = static function ( $value ) {
			$value = is_bool( $value ) ? (int) $value : $value;
			return strtolower( is_array( $value ) ? implode( ',', array_filter( $value, 'is_scalar' ) ) : (string) $value );
		};
		foreach ( self::GROUPS as $group ) {
			foreach ( (array) ( $values[ $group ] ?? array() ) as $key => $value ) {
				$same = 'cols' === $key ? self::columns( $value ) === self::columns( self::start_rows( $n ) ) : $plain( $value ) === $plain( self::start( $n, $key ) );
				if ( $same ) {
					unset( $values[ $group ][ $key ] );
				}
			}
			if ( empty( $values[ $group ] ) ) {
				unset( $values[ $group ] );
			}
		}
		return $values;
	}

	/** The Settings tab has none of these options: saving it does not lose them. */
	public static function keep( $new, $old ) {
		return is_array( $new ) && is_array( $old ) ? $new + $old : $new;
	}

	/* ---------------------------------------------------------------------
	 * Settings saved before there were templates
	 * ------------------------------------------------------------------- */

	/** Move them to the first template, once, and put it in use, so the store looks as before. */
	public static function upgrade() {
		if ( get_option( self::MOVED ) || ! add_option( self::MOVED, SHOPGLUT_VERSION ) ) {
			return;
		}
		if ( ShopGlut_Layouts::count( self::MODULE ) ) {
			return;
		}
		$old    = get_option( self::option(), array() );
		$old    = is_array( $old ) ? array_filter( $old, 'is_scalar' ) : array();
		$layout = self::bare( 1 );
		$take   = static function ( $keys ) use ( $old ) {
			$out = array();
			foreach ( $keys as $from => $to ) {
				$from = is_int( $from ) ? $to : $from;
				if ( isset( $old[ $from ] ) && ( '' !== $old[ $from ] || in_array( $to, self::SWITCHES, true ) ) ) {
					$out[ $to ] = $old[ $from ];
				}
			}
			return $out;
		};
		$values = array(
			'table_products' => $take( array( 'variations', 'orderby', 'order' ) ),
			'table_tools'    => $take( array( 'search', 'sort', 'sort_menu', 'page_size', 'pagination' ) ),
			'table_cart'     => $take( array( 'total', 'qty_default', 'after_add' ) ),
			'table_look'     => $take( array( 'style', 'head_bg', 'head_color', 'button_color' => 'accent', 'zoom' ) ),
			'table_access'   => $take( array( 'pro_download' => 'download', 'pro_print' => 'print' ) ),
		);
		if ( ! empty( $old['columns'] ) || ! empty( $old['mobile_hide'] ) ) {
			$values['table_columns'] = array( 'cols' => self::rows( empty( $old['columns'] ) ? self::start( 1, 'columns' ) : $old['columns'], $old['mobile_hide'] ?? '' ) );
		}
		if ( ! empty( $old['filters'] ) ) {
			$values['table_tools']['filters'] = self::split( $old['filters'] );
		}
		$made = ShopGlut_Layouts::create(
			self::MODULE,
			array(
				'name'     => self::defs()[1][0],
				'template' => 'template1',
				'status'   => 'active',
				'settings' => self::changes( $values, $layout ),
			)
		);
		if ( ! $made ) {
			delete_option( self::MOVED );
		}
	}
}
