<?php
/**
 * Settings of swatch templates 3–10 (one file, defaults per template). Included by templateN.php with
 * $shopglut_swatch_template set to N.
 *
 * Saved as settings[shopg_product_swatches_settings_templateN][field].
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- file-scope variables, included inside a function by the loader.
$shopglut_swatch_designs = array(
	3  => array( __( 'Round color', 'shopglut' ), 'circle', 32 ),
	4  => array( __( 'Square color', 'shopglut' ), 'rounded', 34 ),
	5  => array( __( 'Image thumbnail', 'shopglut' ), 'rounded', 56 ),
	6  => array( __( 'Pill label', 'shopglut' ), 'pill', 36 ),
	7  => array( __( 'Radio list', 'shopglut' ), 'square', 18, array( 'gap' => 6 ) ),
	8  => array( __( 'Color with name', 'shopglut' ), 'circle', 22 ),
	9  => array( __( 'Image with name', 'shopglut' ), 'rounded', 44 ),
	10 => array( __( 'Underline', 'shopglut' ), 'square', 34 ),
);
/**
 * Swatch styles: number => array( name, shape, size ). Extensions add theirs.
 *
 * @param array $designs Styles.
 */
$shopglut_swatch_designs = (array) apply_filters( 'shopglut_swatch_style_designs', $shopglut_swatch_designs );
$shopglut_swatch_n      = isset( $shopglut_swatch_template ) ? (int) $shopglut_swatch_template : 3;
// The template an added look builds on decides which layout options make sense.
$shopglut_swatch_base = $shopglut_swatch_n;
if ( $shopglut_swatch_n > 10 ) {
	$shopglut_swatch_variant = apply_filters( 'shopglut_swatch_variant', null, 'template' . $shopglut_swatch_n );
	$shopglut_swatch_base    = is_array( $shopglut_swatch_variant ) && ! empty( $shopglut_swatch_variant['base'] ) ? (int) $shopglut_swatch_variant['base'] : $shopglut_swatch_n;
}
$shopglut_swatch_design = $shopglut_swatch_designs[ $shopglut_swatch_n ] ?? $shopglut_swatch_designs[3];
$shopglut_swatch_colors = array_merge(
	array(
		'background' => '#ffffff',
		'text'       => '#1f2937',
		'border'     => '#d1d5db',
		'active'     => '',
		'gap'        => 8,
	),
	(array) ( $shopglut_swatch_design[3] ?? array() )
);
$shopglut_swatch_box    = 'shopg_product_swatches_settings_template' . $shopglut_swatch_n;

ShopGlut_Schema::createMetabox(
	$shopglut_swatch_box,
	array(
		/* translators: %s: swatch design name */
		'title'     => sprintf( __( 'Swatch style: %s', 'shopglut' ), $shopglut_swatch_design[0] ),
		'post_type' => 'product_swatches',
		'context'   => 'side',
	)
);

ShopGlut_Schema::createSection(
	$shopglut_swatch_box,
	array(
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => __( 'Colors, images and labels of each value are set under Attributes › Configure terms (or in the picture row above the settings for image templates).', 'shopglut' ),
			),
			array(
				'id'     => 'swatch_style',
				'type'   => 'fieldset',
				'title'  => __( 'Swatches', 'shopglut' ),
				'fields' => array(
					array(
						'id'      => 'size',
						'type'    => 'slider',
						'title'   => __( 'Size', 'shopglut' ),
						'unit'    => 'px',
						'min'     => 14,
						'max'     => 90,
						'default' => $shopglut_swatch_design[2],
					),
					array(
						'id'      => 'shape',
						'type'    => 'button_set',
						'title'   => __( 'Shape', 'shopglut' ),
						'options' => array(
							'circle'  => __( 'Circle', 'shopglut' ),
							'rounded' => __( 'Rounded', 'shopglut' ),
							'square'  => __( 'Square', 'shopglut' ),
							'pill'    => __( 'Pill', 'shopglut' ),
						),
						'default' => $shopglut_swatch_design[1],
					),
					array(
						'id'      => 'gap',
						'type'    => 'slider',
						'title'   => __( 'Space between', 'shopglut' ),
						'unit'    => 'px',
						'min'     => 0,
						'max'     => 30,
						'default' => $shopglut_swatch_colors['gap'],
					),
					array(
						'id'      => 'background',
						'type'    => 'color',
						'title'   => __( 'Background (labels)', 'shopglut' ),
						'default' => $shopglut_swatch_colors['background'],
					),
					array(
						'id'      => 'text_color',
						'type'    => 'color',
						'title'   => __( 'Text color', 'shopglut' ),
						'default' => $shopglut_swatch_colors['text'],
					),
					array(
						'id'      => 'border_color',
						'type'    => 'color',
						'title'   => __( 'Border', 'shopglut' ),
						'default' => $shopglut_swatch_colors['border'],
					),
					array(
						'id'      => 'active_color',
						'type'    => 'color',
						'title'   => __( 'Selected', 'shopglut' ),
						'desc'    => __( 'Empty uses the store accent color.', 'shopglut' ),
						'default' => $shopglut_swatch_colors['active'],
					),
					array(
						'type'    => 'subheading',
						'content' => __( 'More appearance (empty or 0 keeps the template’s own look)', 'shopglut' ),
					),
					array(
						'id'      => 'per_row',
						'type'    => 'slider',
						'title'   => __( 'Most swatches in one row', 'shopglut' ),
						'desc'    => __( '0 = as many as fit.', 'shopglut' ),
						'min'     => 0,
						'max'     => 20,
						'default' => 0,
					),
					array(
						'id'      => 'align',
						'type'    => 'button_set',
						'title'   => __( 'Alignment', 'shopglut' ),
						'options' => array(
							''       => __( 'Left', 'shopglut' ),
							'center' => __( 'Center', 'shopglut' ),
							'right'  => __( 'Right', 'shopglut' ),
						),
						'default' => '',
					),
					array(
						'id'      => 'height',
						'type'    => 'slider',
						'title'   => __( 'Height (if different from the size)', 'shopglut' ),
						'unit'    => 'px',
						'min'     => 0,
						'max'     => 140,
						'default' => 0,
					),
					array(
						'id'      => 'font_size',
						'type'    => 'slider',
						'title'   => __( 'Text size', 'shopglut' ),
						'unit'    => 'px',
						'min'     => 0,
						'max'     => 30,
						'default' => 0,
					),
					...( in_array( $shopglut_swatch_base, array( 5, 9 ), true ) ? array(
						array(
							'id'      => 'ratio',
							'type'    => 'select',
							'title'   => __( 'Image swatch ratio', 'shopglut' ),
							'options' => array( '' => '1:1', '4-3' => '4:3', '3-4' => '3:4', '16-9' => '16:9', '9-16' => '9:16', '3-2' => '3:2', '2-3' => '2:3', '5-4' => '5:4', '4-5' => '4:5' ),
							'default' => '',
						),
					) : array() ),
					...( in_array( $shopglut_swatch_base, array( 2, 6 ), true ) ? array(
						array(
							'id'      => 'stretch',
							'type'    => 'switcher',
							'title'   => __( 'Stretch buttons across the row', 'shopglut' ),
							'default' => false,
						),
					) : array() ),
					...( in_array( $shopglut_swatch_base, array( 3, 4 ), true ) ? array(
						array(
							'id'      => 'name_inside',
							'type'    => 'switcher',
							'title'   => __( 'Write the name inside colour swatches', 'shopglut' ),
							'default' => false,
						),
					) : array() ),
					array(
						'id'      => 'border_width',
						'type'    => 'slider',
						'title'   => __( 'Border width', 'shopglut' ),
						'unit'    => 'px',
						'min'     => 0,
						'max'     => 8,
						'default' => 0,
					),
					array(
						'id'      => 'hover_background',
						'type'    => 'color',
						'title'   => __( 'Hover background', 'shopglut' ),
						'default' => '',
					),
					array(
						'id'      => 'hover_text',
						'type'    => 'color',
						'title'   => __( 'Hover text', 'shopglut' ),
						'default' => '',
					),
					array(
						'id'      => 'hover_border',
						'type'    => 'color',
						'title'   => __( 'Hover border', 'shopglut' ),
						'default' => '',
					),
					array(
						'id'      => 'selected_background',
						'type'    => 'color',
						'title'   => __( 'Selected background', 'shopglut' ),
						'default' => '',
					),
					array(
						'id'      => 'selected_text',
						'type'    => 'color',
						'title'   => __( 'Selected text', 'shopglut' ),
						'default' => '',
					),
					array(
						'id'      => 'tick',
						'type'    => 'switcher',
						'title'   => __( 'Tick on the selected swatch', 'shopglut' ),
						'default' => false,
					),
					array(
						'id'      => 'name_color',
						'type'    => 'color',
						'title'   => __( 'Attribute name color', 'shopglut' ),
						'default' => '',
					),
					array(
						'id'      => 'name_size',
						'type'    => 'slider',
						'title'   => __( 'Attribute name size', 'shopglut' ),
						'unit'    => 'px',
						'min'     => 0,
						'max'     => 30,
						'default' => 0,
					),
				),
			),
			require __DIR__ . '/swatch-behavior.php',
			array(
				'id'   => 'per_term_styling',
				'type' => 'term_styling',
			),
		),
	)
);
