<?php
/**
 * AI Review Summary: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array( 'minimum', 'update', 'language', 'combine', 'low', 'low_rating', 'translate', 'moderate', 'feeds', 'pro_ai_pick', 'pro_instructions' ),
	'look'     => array( 'layout', 'topics', 'takeaways', 'bars', 'facts', 'share' ),
	'colors'   => array(),
	'pages'    => 'product',
	'focus'    => '.sg-review-summary',
	'width'    => 640,
	'titles'   => array( __( 'Settings', 'shopglut' ) => __( 'Places, texts and behavior', 'shopglut' ) ),
	'variants' => array(
		'plain' => array( __( 'Text with the liked and disliked points', 'shopglut' ), array() ),
		'bars' => array( __( 'Text and rating bars', 'shopglut' ), array( 'bars' => 1 ) ),
		'columns' => array( __( 'Rating bars beside the text', 'shopglut' ), array( 'layout' => 'columns', 'bars' => 1 ) ),
		'number' => array( __( 'Big number first', 'shopglut' ), array( 'layout' => 'number' ) ),
		'numbars' => array( __( 'Big number with rating bars', 'shopglut' ), array( 'layout' => 'number', 'bars' => 1, 'takeaways' => 0 ) ),
		'quote' => array( __( 'Centered quote', 'shopglut' ), array( 'layout' => 'quote', 'facts' => 0 ) ),
		'strip' => array( __( 'Points in one row', 'shopglut' ), array( 'layout' => 'strip' ) ),
		'cards' => array( __( 'Points as cards', 'shopglut' ), array( 'layout' => 'cards' ) ),
		'topics' => array( __( 'Text with topics', 'shopglut' ), array( 'topics' => 1, 'takeaways' => 0 ) ),
	),
	'map'      => array(
		1 => 'plain', 2 => 'bars', 3 => 'columns', 4 => 'number', 5 => 'quote', 6 => 'cards', 7 => 'strip', 8 =>
		'topics', 9 => 'quote', 10 => 'columns', 11 => 'number', 12 => 'bars', 13 => 'quote', 14 => 'cards', 15 =>
		'numbars', 16 => 'columns', 17 => 'number', 18 => 'quote', 19 => 'numbars', 20 => 'cards', 21 => 'strip', 22
		=> 'topics', 23 => 'quote', 24 => 'cards', 25 => 'columns', 26 => 'number', 27 => 'bars', 28 => 'strip', 29 =>
		'cards', 30 => 'quote', 31 => 'numbars', 32 => 'plain', 33 => 'columns', 34 => 'topics', 35 => 'number'
	),
	'demo'     => static function ( $m ) {
		$saved = array(
			'text'	  => __( 'Customers say the lamp gives a warm, steady light and feels well made. Many like how small it is. Some would like a longer cable.', 'shopglut' ),
			'takeaways' => array(
				array( 's' => 'positive', 't' => __( 'Warm light', 'shopglut' ) ),
				array( 's' => 'positive', 't' => __( 'Solid build', 'shopglut' ) ),
				array( 's' => 'negative', 't' => __( 'Short cable', 'shopglut' ) ),
			),
			'topics'	=> array( __( 'Light', 'shopglut' ), __( 'Quality', 'shopglut' ), __( 'Size', 'shopglut' ), __( 'Cable', 'shopglut' ) ),
			'count'	 => 12,
		);
		ob_start();
		$m->box( $saved, array( 5 => 30, 4 => 14, 3 => 3, 2 => 1, 1 => 2 ) );
		return ob_get_clean();
	},
);
