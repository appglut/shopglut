<?php
/**
 * Login & Register: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array( 'intercept', 'my_account', 'checkout', 'thankyou', 'register', 'track_url', 'codes', 'after_login', 'after_login_url', 'after_register', 'after_register_url', 'after_logout', 'after_logout_url', 'remember', 'limit', 'limit_tries', 'limit_minutes', 'register_limit', 'password_min', 'confirm', 'captcha', 'captcha_site', 'captcha_secret', 'captcha_login', 'captcha_register', 'captcha_lost', 'social_note', 'google_id', 'google_secret', 'facebook_id', 'facebook_secret', 'wp_design', 'wp_logo', 'wp_background', 'wp_image', 'pro_*' ),
	'look'     => array( 'design', 'accent', 'accent_text', 'background', 'text', 'radius', 'width' ),
	'colors'   => array( 'accent' => 'accent', 'on' => 'accent_text', 'bg' => 'background', 'ink' => 'text', 'radius' => 'radius' ),
	'pages'    => '',
	'focus'    => '',
	'width'    => 900,
	'titles'   => array( __( 'Places', 'shopglut' ) => __( 'Popup and form', 'shopglut' ), __( 'Design', 'shopglut' ) => __( 'Picture and side panel', 'shopglut' ) ),
	'variants' => array(
		'clean' => array( __( 'Simple form', 'shopglut' ), array() ),
		'split' => array( __( 'Form with a side panel', 'shopglut' ), array( 'design' => 'split' ) ),
		'minimal' => array( __( 'Fields with only a line', 'shopglut' ), array( 'design' => 'minimal' ) ),
		'tabs' => array( __( 'Large tabs', 'shopglut' ), array( 'design' => 'tabs' ) ),
		'narrow' => array( __( 'Narrow form', 'shopglut' ), array( 'width' => 360 ) ),
		'photo' => array( __( 'Form on a picture', 'shopglut' ), array( 'design' => 'photo' ) ),
		'band' => array( __( 'Color band on top', 'shopglut' ), array( 'design' => 'band' ) ),
		'soft' => array( __( 'Round fields', 'shopglut' ), array( 'design' => 'soft' ) ),
		'frame' => array( __( 'Double frame', 'shopglut' ), array( 'design' => 'frame' ) ),
		'mirror' => array( __( 'Side panel on the right', 'shopglut' ), array( 'design' => 'mirror' ) ),
	),
	'map'      => array(
		1 => 'clean', 2 => 'split', 3 => 'tabs', 4 => 'clean', 5 => 'minimal',
		6 => 'split', 7 => 'tabs', 8 => 'split', 9 => 'clean', 10 => 'tabs',
		11 => 'clean', 12 => 'minimal', 13 => 'minimal', 14 => 'split', 15 => 'clean',
		16 => 'clean', 17 => 'mirror', 18 => 'frame', 19 => 'tabs', 20 => 'clean',
		21 => 'photo', 22 => 'soft', 23 => 'minimal', 24 => 'soft', 25 => 'tabs',
		26 => 'mirror', 27 => 'clean', 28 => 'split', 29 => 'clean', 30 => 'band',
		31 => 'minimal', 32 => 'clean', 33 => 'photo', 34 => 'band', 35 => 'split',
	),
	'demo'     => static function ( $m ) {
		return $m->forms->html();
	},
);
