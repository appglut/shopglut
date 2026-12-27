<?php
/**
 * Behavior options every swatch template has (Buttons and templates 3 and up).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'     => 'swatch_behavior',
	'type'   => 'fieldset',
	'title'  => __( 'Behavior', 'shopglut' ),
	'fields' => array(
		array(
			'id'      => 'show_selected',
			'type'    => 'switcher',
			'title'   => __( 'Show the chosen value ("Color: Red")', 'shopglut' ),
			'default' => true,
		),
		array(
			'id'      => 'tooltip',
			'type'    => 'switcher',
			'title'   => __( 'Tooltip with the name', 'shopglut' ),
			'default' => true,
		),
		array(
			'id'      => 'unavailable',
			'type'    => 'select',
			'title'   => __( 'Choices that do not fit the other choices', 'shopglut' ),
			'options' => array(
				'cross'      => __( 'Cross out', 'shopglut' ),
				'blur'       => __( 'Fade', 'shopglut' ),
				'blur-cross' => __( 'Blur with a cross', 'shopglut' ),
				'gray'       => __( 'Grayscale', 'shopglut' ),
				'hide'       => __( 'Hide', 'shopglut' ),
			),
			'default' => 'cross',
		),
		array(
			'id'      => 'deselect',
			'type'    => 'switcher',
			'title'   => __( 'Click again to deselect', 'shopglut' ),
			'default' => true,
		),
	),
);
