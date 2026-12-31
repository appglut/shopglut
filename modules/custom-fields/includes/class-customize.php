<?php
/**
 * The Customize screen of a Custom Fields template: the field groups (shared by all templates), then the look of this
 * one. Every look option starts with the template's own value.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_Customize class.
 */
class ShopGlut_Field_Customize {

	/** @var array Starting values of the template. */
	private static $preset = array();

	/**
	 * Sections of the editor. The look options of each are saved together, under the section's ID.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function sections( $layout ) {
		self::$preset = ShopGlut_Field_Templates::preset( $layout );
		$out          = array(
			array(
				'id'     => ShopGlut_Field_List::FIELD,
				'title'  => __( 'Field groups', 'shopglut' ),
				'icon'   => 'dashicons-forms',
				'fields' => array(
					array( 'type' => 'content', 'content' => '<div id="sgcf-builder"><p>' . esc_html__( 'The editor needs JavaScript.', 'shopglut' ) . '</p></div>' ),
					array( 'id' => ShopGlut_Field_List::FIELD, 'type' => 'hidden', 'default' => '', 'class' => 'sgcf-data', 'sanitize' => array( 'ShopGlut_Field_List', 'clean' ) ),
					array( 'id' => ShopGlut_Field_List::LOADED, 'type' => 'hidden', 'default' => '', 'class' => 'sgcf-loaded' ),
				),
			),
			self::group( 'cf_layout', __( 'Look and labels', 'shopglut' ), 'dashicons-layout', self::layout() ),
			self::group( 'cf_colors', __( 'Colors', 'shopglut' ), 'dashicons-art', self::colors() ),
			self::group( 'cf_sizes', __( 'Sizes and spacing', 'shopglut' ), 'dashicons-editor-expand', self::sizes() ),
			self::group( 'cf_cards', __( 'Shop cards', 'shopglut' ), 'dashicons-grid-view', self::cards() ),
			self::group( 'cf_css', __( 'Custom CSS', 'shopglut' ), 'dashicons-editor-code', array( self::field( 'textarea', 'css', __( 'Your own CSS', 'shopglut' ), '', array( 'desc' => __( 'A group on a page is .sgcf.sgcf-t, on a shop card .sgcf-on-card.', 'shopglut' ) ) ) ) ),
		);
		/**
		 * Sections of the Customize screen of a Custom Fields template.
		 *
		 * @param array $sections Sections. The options of a look section are in fields[0]['fields'].
		 * @param array $preset   Starting values of the template.
		 */
		return (array) apply_filters( 'shopglut_field_design_sections', $out, self::$preset );
	}

	private static function group( $id, $title, $icon, $fields ) {
		return array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'fields' => array( array( 'id' => $id, 'type' => 'fieldset', 'fields' => $fields ) ) );
	}

	/** One field. */
	private static function field( $type, $id, $title, $default = '', $extra = array() ) {
		return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => self::$preset[ $id ] ?? $default ) + $extra;
	}

	private static function select( $id, $title, $options, $default, $extra = array() ) {
		return self::field( 'select', $id, $title, $default, array( 'options' => $options ) + $extra );
	}

	private static function size( $id, $title, $desc = '' ) {
		return self::field( 'number', $id, $title, '', array( 'unit' => 'px', 'min' => 0, 'max' => 200 ) + ( $desc ? array( 'desc' => $desc ) : array() ) );
	}

	/** Looks this store can use: id => label. */
	private static function looks() {
		return array_map(
			static function ( $look ) {
				return $look[0];
			},
			ShopGlut_Field_Display::looks()
		);
	}

	private static function layout() {
		return array(
			self::select( 'look', __( 'Look of a group', 'shopglut' ), self::looks(), 'table', array( 'desc' => __( 'A group can choose another one: Field groups, a group, On the site.', 'shopglut' ) ) ),
			self::select( 'columns', __( 'Columns', 'shopglut' ), array( '' => __( 'Automatic', 'shopglut' ), '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ), '', array( 'desc' => __( 'For lists, plain text, cards, columns and figures. Narrow places show fewer.', 'shopglut' ) ) ),
			self::select( 'heading_tag', __( 'Heading tag', 'shopglut' ), array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'p' => __( 'Paragraph', 'shopglut' ) ), 'h3' ),
			self::field( 'number', 'label_width', __( 'Width of the labels in the spec table', 'shopglut' ), 35, array( 'unit' => '%', 'min' => 10, 'max' => 70 ) ),
			self::select( 'label_case', __( 'Labels', 'shopglut' ), array( '' => __( 'As typed', 'shopglut' ), 'upper' => __( 'Small capitals', 'shopglut' ) ), '' ),
			self::field( 'switcher', 'colon', __( 'Colon after the label (plain text)', 'shopglut' ), 1 ),
			self::field( 'switcher', 'show_icons', __( 'Show the icons of the fields', 'shopglut' ), 1 ),
			self::select(
				ShopGlut_Module_Designs::KEY,
				__( 'Box style on ShopGlut page designs', 'shopglut' ),
				array( '' => __( 'This template\'s look', 'shopglut' ) ) + ShopGlut_Module_Designs::designs( ShopGlut_Field_Templates::MODULE ),
				'',
				array( 'desc' => __( 'Each page design can choose another one in its editor.', 'shopglut' ) )
			),
		);
	}

	private static function colors() {
		return array(
			self::field( 'color', 'accent', __( 'Accent: icons, bars and fills', 'shopglut' ), '', array( 'desc' => __( 'Empty colors follow the template and your theme.', 'shopglut' ) ) ),
			self::field( 'color', 'accent_text', __( 'Text on the accent color', 'shopglut' ) ),
			self::field( 'color', 'label_color', __( 'Labels', 'shopglut' ) ),
			self::field( 'color', 'value_color', __( 'Values', 'shopglut' ) ),
			self::field( 'color', 'title_color', __( 'Heading', 'shopglut' ) ),
			self::field( 'color', 'line', __( 'Lines', 'shopglut' ) ),
			self::field( 'color', 'stripe', __( 'Every second row of the spec table', 'shopglut' ) ),
			self::field( 'color', 'panel_bg', __( 'Background of the group', 'shopglut' ) ),
			self::field( 'color', 'panel_border', __( 'Border of the group', 'shopglut' ) ),
		);
	}

	private static function sizes() {
		return array(
			self::size( 'size', __( 'Text size', 'shopglut' ) ),
			self::size( 'title_size', __( 'Heading size', 'shopglut' ) ),
			self::size( 'gap', __( 'Space between fields', 'shopglut' ) ),
			self::size( 'panel_pad', __( 'Space inside the group', 'shopglut' ) ),
			self::size( 'radius', __( 'Corner radius', 'shopglut' ), __( 'Of the group, its cards and badges.', 'shopglut' ) ),
		);
	}

	private static function cards() {
		return array(
			array( 'type' => 'notice', 'style' => 'info', 'content' => esc_html__( 'Which groups show on shop cards is set in the group (On the site). Choose "Shop page (cards)" above the demo to see them.', 'shopglut' ) ),
			self::select( 'card_look', __( 'Look on shop cards', 'shopglut' ), self::looks(), 'badges' ),
			self::size( 'card_size', __( 'Text size on shop cards', 'shopglut' ) ),
		);
	}
}
