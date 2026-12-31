<?php
/**
 * Coming Soon & Maintenance: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array( 'mode', 'scope', 'date', 'auto_open', 'contact_to', 'bypass_roles', 'open_paths', 'seo_title', 'seo_description', 'analytics_id', 'noindex', 'pro_*' ),
	'look'     => array( 'layout', 'count_style', 'background', 'background2', 'text_color', 'accent' ),
	'colors'   => array( 'bg' => 'background', 'ink' => 'text_color', 'accent' => 'accent' ),
	'pages'    => '',
	'focus'    => '',
	'width'    => 900,
	'whole_page' => true,
	'titles'   => array( __( 'Settings', 'shopglut' ) => __( 'Texts, pictures and forms', 'shopglut' ) ),
	'variants' => array(
		'center' => array( __( 'Centered words', 'shopglut' ), array() ),
		'card' => array( __( 'Words in a card', 'shopglut' ), array( 'layout' => 'card' ) ),
		'cardplain' => array( __( 'Card with large numbers', 'shopglut' ), array( 'layout' => 'card', 'count_style' => 'plain' ) ),
		'cardsolid' => array( __( 'Card with filled boxes', 'shopglut' ), array( 'layout' => 'card', 'count_style' => 'solid' ) ),
		'left' => array( __( 'Words on the left', 'shopglut' ), array( 'layout' => 'left', 'count_style' => 'line' ) ),
		'frame' => array( __( 'Framed page', 'shopglut' ), array( 'layout' => 'frame', 'count_style' => 'line' ) ),
		'split' => array( __( 'Two halves', 'shopglut' ), array( 'layout' => 'split', 'count_style' => 'solid' ) ),
		'bottom' => array( __( 'Large words at the bottom', 'shopglut' ), array( 'layout' => 'bottom', 'count_style' => 'plain' ) ),
		'columns' => array( __( 'Two columns', 'shopglut' ), array( 'layout' => 'columns' ) ),
		'big' => array( __( 'Centered with large numbers', 'shopglut' ), array( 'count_style' => 'plain' ) ),
		'solid' => array( __( 'Centered with filled boxes', 'shopglut' ), array( 'count_style' => 'solid' ) ),
	),
	'map'      => array(
		1 => 'center', 2 => 'card', 3 => 'columns', 4 => 'big', 5 => 'frame',
		6 => 'split', 7 => 'solid', 8 => 'bottom', 9 => 'card', 10 => 'cardsolid',
		11 => 'cardplain', 12 => 'card', 13 => 'frame', 14 => 'cardsolid', 15 => 'card',
		16 => 'card', 17 => 'cardplain', 18 => 'frame', 19 => 'card', 20 => 'cardsolid',
		21 => 'left', 22 => 'columns', 23 => 'frame', 24 => 'split', 25 => 'card',
		26 => 'card', 27 => 'card', 28 => 'bottom', 29 => 'card', 30 => 'cardplain',
		31 => 'columns', 32 => 'card', 33 => 'card', 34 => 'left', 35 => 'bottom',
	),
	'demo'     => static function ( $m, $kit ) {
		add_filter(
			'shopglut_module_setting',
			static function ( $value, $module, $key ) use ( $kit ) {
				if ( 'coming-soon' !== $module ) {
					return $value;
				}
				if ( 'date' === $key && ( ! $value || strtotime( $value ) < time() ) ) {
					return wp_date( 'Y-m-d H:i', time() + 12 * DAY_IN_SECONDS + 5 * HOUR_IN_SECONDS );
				}
				return $kit->is_sample() && 'subscribe' === $key ? 1 : $value;
			},
			20,
			3
		);
		return $m->page();
	},
);
