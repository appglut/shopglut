<?php
/**
 * Sale Countdown & Low Stock: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array(),
	'look'     => array( 'style', 'color', 'box_color', 'stock_bar', 'bar_levels' ),
	'colors'   => array( 'accent' => 'color', 'soft' => 'box_color' ),
	'pages'    => 'product',
	'focus'    => '.sg-urgency, .sg-countdown',
	'width'    => 520,
	'titles'   => array( __( 'Settings', 'shopglut' ) => __( 'Places, texts and behavior', 'shopglut' ) ),
	'variants' => array(
		'inline' => array( __( 'Countdown in one line', 'shopglut' ), array() ),
		'boxes' => array( __( 'Countdown in boxes', 'shopglut' ), array( 'style' => 'boxes' ) ),
		'round' => array( __( 'Countdown in circles', 'shopglut' ), array( 'style' => 'round' ) ),
		'dark' => array( __( 'Countdown in solid boxes', 'shopglut' ), array( 'style' => 'dark' ) ),
		'big' => array( __( 'Big numbers', 'shopglut' ), array( 'style' => 'big' ) ),
		'flip' => array( __( 'Flip clock', 'shopglut' ), array( 'style' => 'flip' ) ),
		'bar' => array( __( 'Filled strip', 'shopglut' ), array( 'style' => 'bar' ) ),
		'boxesbar' => array( __( 'Boxes with a stock bar', 'shopglut' ), array( 'style' => 'boxes', 'stock_bar' => 1 ) ),
		'bigbar' => array( __( 'Big numbers with a stock bar', 'shopglut' ), array( 'style' => 'big', 'stock_bar' => 1 ) ),
		'inlinebar' => array( __( 'One line with a stock bar', 'shopglut' ), array( 'stock_bar' => 1 ) ),
		'roundbar' => array( __( 'Circles with a stock bar', 'shopglut' ), array( 'style' => 'round', 'stock_bar' => 1 ) ),
	),
	'map'      => array(
		1 => 'inline', 2 => 'boxes', 3 => 'dark', 4 => 'flip', 5 => 'big', 6 => 'round', 7 => 'boxesbar', 8 => 'bar',
		9 => 'roundbar', 10 => 'bigbar', 11 => 'inline', 12 => 'big', 13 => 'boxes', 14 => 'dark', 15 => 'inlinebar',
		16 => 'boxes', 17 => 'roundbar', 18 => 'big', 19 => 'flip', 20 => 'dark', 21 => 'boxesbar', 22 => 'round', 23
		=> 'big', 24 => 'bigbar', 25 => 'flip', 26 => 'bar', 27 => 'inlinebar', 28 => 'dark', 29 => 'boxes', 30 =>
		'roundbar', 31 => 'flip', 32 => 'inline', 33 => 'bigbar', 34 => 'boxes', 35 => 'big'
	),
	'demo'     => static function ( $m ) {
		$html = $m->countdown( time() + 2 * DAY_IN_SECONDS + 5 * HOUR_IN_SECONDS + 1260 );
		$p	= ShopGlut_Kit::sample( 1 );
		$p->set_manage_stock( true );
		$p->set_stock_quantity( 4 );
		$p->set_total_sales( 21 );
		$html .= $m->low_stock( $p );
		if ( shopglut_get_module_setting( 'urgency', 'stock_bar', 0 ) ) {
			$html .= $m->stock_bar( $p );
		}
		$skinned = ShopGlut_Kit::wrap( 'urgency', $html, 'sg-urgency' );
		return '<h2 style="margin:0 0 4px">' . esc_html( $p->get_name() ) . '</h2><p class="price">' . $p->get_price_html() . '</p>' . $skinned;
	},
);
