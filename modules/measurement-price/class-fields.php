<?php
/**
 * The Customize screen of a Measurement Price template: the store's calculators, then the options of this template. Every
 * option of a template starts with the template's own value.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Measure_Fields class.
 */
class ShopGlut_Measure_Fields {

	/** @var array Starting values of the template. */
	private static $preset = array();

	/**
	 * Sections of the editor.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function sections( $layout ) {
		self::$preset = ShopGlut_Measure_Templates::preset( $layout );
		$out          = array(
			array(
				'id'     => 'measure_calculators',
				'title'  => __( 'Calculators and products', 'shopglut' ),
				'icon'   => 'dashicons-calculator',
				'fields' => array(
					array(
						'type'    => 'notice',
						'style'   => 'info',
						'content' => esc_html__( 'A calculator says which products are sold by measurement and what the price is for. This list belongs to the store: every template uses the same one, so another template never changes a price. The demo shows a sample while the list is empty.', 'shopglut' ),
					),
					array(
						'id'           => ShopGlut_Measure_Calculators::FIELD,
						'type'         => 'group',
						'title_field'  => 'name',
						'item_title'   => __( 'New calculator', 'shopglut' ),
						'button_title' => __( 'Add a calculator', 'shopglut' ),
						'empty_text'   => __( 'No calculators yet.', 'shopglut' ),
						'class'        => 'sgmc-list',
						'default'      => array(),
						'fields'       => self::calculator(),
					),
				),
			),
			self::group( 'measure_layout', __( 'Layout', 'shopglut' ), 'dashicons-layout', self::layout() ),
			self::group( 'measure_texts', __( 'Texts', 'shopglut' ), 'dashicons-editor-textcolor', self::texts() ),
			self::group( 'measure_look', __( 'Colors, sizes and CSS', 'shopglut' ), 'dashicons-admin-appearance', self::look() ),
		);
		/**
		 * Sections of the Customize screen of a Measurement Price template. ShopGlut Pro adds its options.
		 *
		 * @param array $sections Sections. The options of a template's section are in fields[0]['fields'].
		 * @param array $preset   Starting values of the template.
		 */
		return (array) apply_filters( 'shopglut_measure_design_sections', $out, self::$preset );
	}

	private static function group( $id, $title, $icon, $fields ) {
		return array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'fields' => array( array( 'id' => $id, 'type' => 'fieldset', 'fields' => $fields ) ) );
	}

	/** One field with a fixed default: for the calculators. */
	private static function plain( $type, $id, $title, $default = '', $extra = array() ) {
		return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
	}

	/** One field of the template. */
	private static function field( $type, $id, $title, $default = '', $extra = array() ) {
		return self::plain( $type, $id, $title, self::$preset[ $id ] ?? $default, $extra );
	}

	private static function on( $id, $title, $default = 0, $extra = array() ) {
		return self::field( 'switcher', $id, $title, $default, $extra );
	}

	private static function select( $id, $title, $options, $extra = array() ) {
		return self::field( 'select', $id, $title, (string) array_key_first( $options ), array( 'options' => $options ) + $extra );
	}

	private static function size( $id, $title, $max = 100 ) {
		return self::field( 'number', $id, $title, '', array( 'unit' => 'px', 'min' => 0, 'max' => $max ) );
	}

	private static function when( $id, $is, $value ) {
		return array( 'dependency' => array( $id, $is, $value ) );
	}

	/* The calculators. */

	private static function number( $id, $title, $extra = array() ) {
		return self::plain( 'number', $id, $title, '', $extra + array( 'min' => 0, 'step' => 'any' ) );
	}

	private static function lines( $id, $title, $desc, $extra = array() ) {
		return self::plain( 'textarea', $id, $title, '', array( 'desc' => $desc, 'sanitize' => array( 'ShopGlut_Measure_Calculators', 'clean_lines' ) ) + $extra );
	}

	private static function products( $id, $title, $extra = array() ) {
		return self::plain( 'select', $id, $title, array(), array( 'multiple' => true, 'ajax' => true, 'options' => 'post_type', 'query_args' => array( 'post_type' => 'product' ) ) + $extra );
	}

	/** Fields of one calculator. */
	private static function calculator() {
		$units  = array_keys( ShopGlut_Module_Measurement_Price::UNITS + ShopGlut_Module_Measurement_Price::WEIGHTS + ShopGlut_Module_Measurement_Price::LIQUIDS );
		$units  = array_combine( $units, $units );
		$chosen = self::when( 'for', '==', 'chosen' );
		return array(
			self::plain( 'text', 'name', __( 'Name (only you see it)', 'shopglut' ) ),
			self::plain( 'switcher', 'on', __( 'Use this calculator', 'shopglut' ), 1 ),
			self::plain(
				'select',
				'for',
				__( 'Products sold this way', 'shopglut' ),
				'chosen',
				array(
					'options' => array( 'chosen' => __( 'Chosen products and categories', 'shopglut' ), 'all' => __( 'All products', 'shopglut' ) ),
					'desc'    => __( 'A calculator that names the product wins over one for its category, and that one over one for all products. Simple and variable products.', 'shopglut' ),
				)
			),
			self::products( 'products', __( 'Products', 'shopglut' ), $chosen ),
			self::plain( 'select', 'categories', __( 'Categories', 'shopglut' ), array(), array( 'multiple' => true, 'ajax' => true, 'options' => 'terms', 'query_args' => array( 'taxonomy' => 'product_cat' ) ) + $chosen ),
			self::products( 'exclude', __( 'Except these products', 'shopglut' ) ),
			self::plain(
				'select',
				'mode',
				__( 'The customer enters', 'shopglut' ),
				'area',
				array(
					'options' => array(
						'area'      => __( 'Area (width × length)', 'shopglut' ),
						'amount'    => __( 'Area typed directly', 'shopglut' ),
						'length'    => __( 'Length', 'shopglut' ),
						'volume'    => __( 'Volume (width × length × height)', 'shopglut' ),
						'weight'    => __( 'Weight', 'shopglut' ),
						'liquid'    => __( 'Liquid volume', 'shopglut' ),
						'perimeter' => __( 'Room edge (perimeter)', 'shopglut' ),
						'walls'     => __( 'Room walls (perimeter × height)', 'shopglut' ),
					),
					'desc'    => __( 'The product\'s price becomes the price of one unit (square or cubic for areas and volumes). For variable products it is the variation\'s price.', 'shopglut' ),
				)
			),
			self::plain( 'select', 'unit', __( 'In this unit', 'shopglut' ), '', array( 'options' => array( '' => __( 'Usual one (m, kg, l)', 'shopglut' ) ) + $units, 'desc' => __( 'A unit that does not fit, such as kg for an area, is not used.', 'shopglut' ) ) ),
			self::plain( 'select', 'price_unit', __( 'The price is for one', 'shopglut' ), '', array( 'options' => array( '' => __( 'The same unit', 'shopglut' ) ) + $units ) ),
			array( 'id' => 'more', 'type' => 'accordion', 'first_open' => false, 'accordions' => self::panels() ),
		);
	}

	/** The folded parts of a calculator. */
	private static function panels() {
		$panels = array(
			array(
				'title'  => __( 'Size limits', 'shopglut' ),
				'fields' => array(
					self::number( 'dim_min', __( 'Smallest size allowed', 'shopglut' ) ),
					self::number( 'dim_max', __( 'Largest size allowed', 'shopglut' ), array( 'desc' => __( 'With both, a template can show sliders.', 'shopglut' ) ) ),
					self::number( 'step', __( 'Size step (empty: any)', 'shopglut' ) ),
					self::plain( 'switcher', 'ftin', __( 'Feet and inches (with the unit ft)', 'shopglut' ), 0 ),
					self::number( 'fixed_width', __( 'Fixed width (customers cannot change it)', 'shopglut' ) ),
					self::number( 'fixed_length', __( 'Fixed length', 'shopglut' ) ),
					self::number( 'fixed_height', __( 'Fixed height', 'shopglut' ) ),
				),
			),
			array(
				'title'  => __( 'Packs and waste', 'shopglut' ),
				'fields' => array(
					self::number( 'pack', __( 'One pack covers (in price units; empty: not sold in packs)', 'shopglut' ) ),
					self::plain( 'text', 'pack_name', __( 'A pack is called', 'shopglut' ), '', array( 'placeholder' => __( 'pack, roll, box, tin', 'shopglut' ) ) ),
					self::plain( 'switcher', 'per_pack', __( 'The product\'s price is for one pack', 'shopglut' ), 0 ),
					self::number( 'waste', __( 'Extra for cutting and waste (%)', 'shopglut' ), array( 'max' => 100 ) ),
					self::plain( 'switcher', 'waste_ask', __( 'The customer ticks a box to add it', 'shopglut' ), 0 ),
				),
			),
			array(
				'title'  => __( 'Price rules', 'shopglut' ),
				'fields' => array(
					self::number( 'min', __( 'Smallest amount charged (in price units)', 'shopglut' ) ),
					self::number( 'min_price', __( 'Smallest price charged', 'shopglut' ) ),
					self::lines( 'bands', __( 'Quantity tiers', 'shopglut' ), __( 'One per line: from this amount = percent off. Example: 20 = 5', 'shopglut' ) ),
					self::plain( 'switcher', 'graduated', __( 'A tier\'s discount is only for the amount above its start', 'shopglut' ), 0 ),
					self::lines( 'matrix', __( 'Size price table', 'shopglut' ), __( 'One per line: up to width x length = price. Example: 100x200 = 45. It replaces the price per unit.', 'shopglut' ) ),
					self::plain( 'textarea', 'formula', __( 'Own price formula', 'shopglut' ), '', array( 'sanitize' => array( 'ShopGlut_Measure_Calculators', 'clean_formula' ), 'desc' => __( 'Variables: width, length, height, amount, packs, price. Functions: round ceil floor abs min max if. Example: max(amount * price, 30)', 'shopglut' ) ) ),
				),
			),
			array(
				'title'  => __( 'Ready sizes, extras and fields', 'shopglut' ),
				'fields' => array(
					self::lines( 'sizes', __( 'Ready sizes', 'shopglut' ), __( 'One per line. Example: Door = 90x200', 'shopglut' ) ),
					self::lines( 'extras', __( 'Paid extras', 'shopglut' ), __( 'One per line. A tick box: Gift wrap = 3. A list: Edge: Plain = 0, Bound = 8', 'shopglut' ) ),
					self::lines( 'fields', __( 'More fields', 'shopglut' ), __( 'One per line: name | Label | default, for a number the formula can use; text | Label, for a note from the customer.', 'shopglut' ) ),
					self::plain( 'textarea', 'note', __( 'How to measure (shown above the boxes)', 'shopglut' ), '', array( 'allow_html' => true, 'desc' => __( 'Simple HTML is allowed.', 'shopglut' ) ) ),
				),
			),
			array(
				'title'  => __( 'Quantity and stock', 'shopglut' ),
				'fields' => array(
					self::plain( 'number', 'qty_min', __( 'Smallest quantity', 'shopglut' ), '', array( 'min' => 0 ) ),
					self::plain( 'number', 'qty_max', __( 'Largest quantity', 'shopglut' ), '', array( 'min' => 0 ) ),
					self::plain( 'number', 'qty_step', __( 'Quantity step', 'shopglut' ), '', array( 'min' => 0 ) ),
					self::plain( 'switcher', 'stock_units', __( 'Stock counts the measured amount', 'shopglut' ), 0, array( 'desc' => __( 'With stock management on, an order takes its amount (rounded up) from the stock, not its quantity.', 'shopglut' ) ) ),
				),
			),
		);
		/**
		 * Folded parts of a calculator in the Customize screen. Values are saved in the row's "more".
		 *
		 * @param array $panels List of title and fields.
		 */
		return (array) apply_filters( 'shopglut_measure_calculator_panels', $panels );
	}

	/* The template. */

	private static function layout() {
		return array(
			self::select( 'layout', __( 'Boxes', 'shopglut' ), array( '' => __( 'Side by side', 'shopglut' ), 'columns' => __( 'In columns', 'shopglut' ), 'stacked' => __( 'One per line', 'shopglut' ), 'popup' => __( 'In a popup, behind a button', 'shopglut' ) ) ),
			self::field( 'text', 'popup_button', __( 'Popup button text', 'shopglut' ), __( 'Enter your size', 'shopglut' ), self::when( 'layout', '==', 'popup' ) ),
			self::select( 'unit_place', __( 'Unit', 'shopglut' ), array( 'label' => __( 'After the name', 'shopglut' ), 'inside' => __( 'Inside the box', 'shopglut' ) ) ),
			self::select( 'total_place', __( 'Price', 'shopglut' ), array( 'bottom' => __( 'Below the boxes', 'shopglut' ), 'top' => __( 'Above the boxes', 'shopglut' ) ) ),
			self::select( 'size_style', __( 'Ready sizes show as', 'shopglut' ), array( 'select' => __( 'Dropdown', 'shopglut' ), 'buttons' => __( 'Buttons', 'shopglut' ) ) ),
			self::select( 'extra_style', __( 'Lists of paid extras show as', 'shopglut' ), array( 'select' => __( 'Dropdown', 'shopglut' ), 'radio' => __( 'Radio buttons', 'shopglut' ), 'cards' => __( 'Cards', 'shopglut' ) ) ),
			self::on( 'slider', __( 'Slider under sizes that have a smallest and largest size', 'shopglut' ) ),
			self::on( 'room_helper', __( 'Offer "work it out from the room size" for typed areas', 'shopglut' ), 1 ),
			self::on( 'breakdown', __( 'Show what the price is made of', 'shopglut' ) ),
			self::on( 'pack_price', __( 'Show the price per pack (or per unit) beside the product price', 'shopglut' ), 1 ),
		);
	}

	private static function texts() {
		return array(
			self::field( 'text', 'title', __( 'Heading above the calculator', 'shopglut' ) ),
			self::field( 'text', 'width_label', __( 'Width', 'shopglut' ), __( 'Width', 'shopglut' ) ),
			self::field( 'text', 'length_label', __( 'Length', 'shopglut' ), __( 'Length', 'shopglut' ) ),
			self::field( 'text', 'height_label', __( 'Height', 'shopglut' ), __( 'Height', 'shopglut' ) ),
			self::field( 'text', 'price_label', __( 'Price', 'shopglut' ), __( 'Price:', 'shopglut' ) ),
		);
	}

	private static function look() {
		$none = 'none' === ( self::$preset['field_border'] ?? '' );
		$look = array(
			self::field( 'color', 'color', __( 'Main color (empty: the theme\'s)', 'shopglut' ) ),
			self::field( 'color', 'text_color', __( 'Text', 'shopglut' ) ),
			self::field( 'color', 'panel_bg', __( 'Background', 'shopglut' ) ),
			self::field( 'color', 'panel_border', __( 'Border', 'shopglut' ) ),
			self::field( 'color', 'accent', __( 'Line on the left', 'shopglut' ) ),
			self::size( 'radius', __( 'Corner radius', 'shopglut' ) ),
			self::size( 'panel_pad', __( 'Space inside', 'shopglut' ) ),
			self::field( 'color', 'field_bg', __( 'Boxes: background', 'shopglut' ) ),
			self::field( 'color', 'field_color', __( 'Boxes: text', 'shopglut' ) ),
			self::field( 'color', 'field_border', __( 'Boxes: border', 'shopglut' ), '', $none ? array( 'desc' => __( 'This template has boxes without a border.', 'shopglut' ) ) : array() ),
			self::size( 'field_radius', __( 'Boxes: corner radius', 'shopglut' ), 999 ),
			self::field( 'color', 'total_color', __( 'Price: text', 'shopglut' ) ),
			self::field( 'color', 'total_bg', __( 'Price: background', 'shopglut' ) ),
			self::size( 'total_size', __( 'Price: text size', 'shopglut' ), 80 ),
			self::field( 'textarea', 'custom_css', __( 'Custom CSS', 'shopglut' ) ),
		);
		if ( $none ) {
			// "none" is no color: the field is empty, and empty keeps the template's look.
			$look[9]['default'] = '';
		}
		return $look;
	}
}
