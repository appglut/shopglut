<?php
/**
 * Ready field groups for the "Start from" list.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

$sgcf = static function ( $type, $label, $name, $more = array() ) {
	return array( 'type' => $type, 'label' => $label, 'name' => $name ) + $more;
};

return array(
	'specs'    => array(
		'name'  => __( 'Specifications', 'shopglut' ),
		'about' => __( 'Model, size, power and warranty in the Additional information table.', 'shopglut' ),
		'data'  => array(
			'place'  => 'spec',
			'look'   => 'table',
			'fields' => array(
				$sgcf( 'text', __( 'Model', 'shopglut' ), 'model' ),
				$sgcf( 'text', __( 'Dimensions', 'shopglut' ), 'spec_dimensions', array( 'placeholder' => '30 × 20 × 10', 'suffix' => 'cm', 'width' => '50' ) ),
				$sgcf( 'number', __( 'Power', 'shopglut' ), 'power', array( 'suffix' => 'W', 'min' => 0, 'width' => '50' ) ),
				$sgcf( 'text', __( 'In the box', 'shopglut' ), 'in_the_box', array( 'repeat' => 1 ) ),
				$sgcf( 'select', __( 'Warranty', 'shopglut' ), 'warranty', array( 'choices' => array( array( '1', __( '1 year', 'shopglut' ) ), array( '2', __( '2 years', 'shopglut' ) ), array( '5', __( '5 years', 'shopglut' ) ) ) ) ),
				$sgcf( 'file', __( 'Manual', 'shopglut' ), 'manual', array( 'link_text' => __( 'Download the manual', 'shopglut' ) ) ),
			),
		),
	),
	'clothing' => array(
		'name'  => __( 'Material and care', 'shopglut' ),
		'about' => __( 'Fabric, fit and washing as an icon list under the price area.', 'shopglut' ),
		'data'  => array(
			'place'  => 'after_excerpt',
			'look'   => 'list',
			'title'  => __( 'Material and care', 'shopglut' ),
			'fields' => array(
				$sgcf( 'text', __( 'Material', 'shopglut' ), 'material', array( 'icon' => 'tag', 'placeholder' => '80% cotton, 20% linen' ) ),
				$sgcf( 'buttons', __( 'Fit', 'shopglut' ), 'fit', array( 'icon' => 'ruler', 'choices' => array( array( 'slim', __( 'Slim', 'shopglut' ) ), array( 'regular', __( 'Regular', 'shopglut' ) ), array( 'loose', __( 'Loose', 'shopglut' ) ) ) ) ),
				$sgcf( 'checkbox', __( 'Care', 'shopglut' ), 'care', array( 'icon' => 'drop', 'choices' => array( array( 'wash30', __( 'Wash at 30°', 'shopglut' ) ), array( 'hand', __( 'Hand wash', 'shopglut' ) ), array( 'noiron', __( 'Do not iron', 'shopglut' ) ), array( 'nodry', __( 'Do not tumble dry', 'shopglut' ) ) ) ) ),
				$sgcf( 'text', __( 'Made in', 'shopglut' ), 'made_in', array( 'icon' => 'globe' ) ),
			),
		),
	),
	'food'     => array(
		'name'  => __( 'Food facts', 'shopglut' ),
		'about' => __( 'Vegan, organic and allergens as badges, also on shop cards.', 'shopglut' ),
		'data'  => array(
			'place'     => 'after_price',
			'look'      => 'badges',
			'card'      => 1,
			'card_look' => 'badges',
			'fields'    => array(
				$sgcf( 'switch', __( 'Vegan', 'shopglut' ), 'vegan', array( 'icon' => 'leaf', 'width' => '33' ) ),
				$sgcf( 'switch', __( 'Organic', 'shopglut' ), 'organic', array( 'icon' => 'sun', 'width' => '33' ) ),
				$sgcf( 'switch', __( 'Gluten free', 'shopglut' ), 'gluten_free', array( 'icon' => 'check', 'width' => '33' ) ),
				$sgcf( 'checkbox', __( 'Allergens', 'shopglut' ), 'allergens', array( 'choices' => array( array( 'milk', __( 'Milk', 'shopglut' ) ), array( 'nuts', __( 'Nuts', 'shopglut' ) ), array( 'eggs', __( 'Eggs', 'shopglut' ) ), array( 'soy', __( 'Soy', 'shopglut' ) ) ) ) ),
				$sgcf( 'textarea', __( 'Ingredients', 'shopglut' ), 'ingredients', array( 'show' => 'manual' ) ),
			),
		),
	),
	'category' => array(
		'name'  => __( 'Category guide', 'shopglut' ),
		'about' => __( 'A buying guide and a picture on product category pages.', 'shopglut' ),
		'data'  => array(
			'on'       => 'term',
			'on_types' => array( 'product_cat' ),
			'place'    => 'archive_bottom',
			'look'     => 'plain',
			'fields'   => array(
				$sgcf( 'editor', __( 'Buying guide', 'shopglut' ), 'buying_guide', array( 'nolabel' => 1 ) ),
				$sgcf( 'image', __( 'Guide picture', 'shopglut' ), 'guide_picture', array( 'size' => 'large', 'nolabel' => 1 ) ),
			),
		),
	),
);
