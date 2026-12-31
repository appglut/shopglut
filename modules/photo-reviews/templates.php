<?php
/**
 * Photo Reviews: the options of a template, the layouts of the 35 templates, and the sample of the demo page.
 * See includes/kit/class-shopglut-kit.php.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return array(
	'settings' => array( 'max_photos', 'max_mb', 'video', 'video_mb', 'no_mobile', 'verified_only', 'require_photo', 'reminder', 'reminder_*', 'order_page', 'exclude_*', 'only_categories', 'skip_free', 'track_opens', 'who_can', 'review_statuses', 'captcha', 'captcha_*', 'coupon', 'coupon_*', 'post_types', 'identifiers', 'product_feed', 'referrals', 'shop_rating', 'pro_second', 'pro_repeat', 'pro_coupon_*', 'pro_sms', 'pro_sms_*', 'pro_google_*', 'pro_alert', 'pro_hold_*', 'pro_one', 'pro_hour', 'pro_country_days', 'pro_skip_*', 'pro_template', 'pro_footer', 'pro_gcr_*', 'pro_care_*', 'pro_reply_email' ),
	'look'     => array( 'style', 'summary_style', 'color_mode', 'initials', 'star_color', 'bar_color', 'pro_card_style', 'pro_upload_style' ),
	'colors'   => array( 'accent' => 'bar_color' ),
	'pages'    => 'product',
	'focus'    => '#reviews',
	'width'    => 820,
	'titles'   => array( __( 'Settings', 'shopglut' ) => __( 'Summary and photos', 'shopglut' ), __( 'Display', 'shopglut' ) => __( 'Reviews', 'shopglut' ) ),
	'variants' => array(
		'theme' => array( __( 'Rating bars', 'shopglut' ), array() ),
		'cards' => array( __( 'Rating bars and review cards', 'shopglut' ), array( 'style' => 'cards', 'summary_style' => 'bars', 'initials' => 1 ) ),
		'lines' => array( __( 'Large number and lines', 'shopglut' ), array( 'style' => 'lines', 'summary_style' => 'number', 'initials' => 1 ) ),
		'bubbles' => array( __( 'Number beside the bars and speech bubbles', 'shopglut' ), array( 'style' => 'bubbles', 'summary_style' => 'columns', 'initials' => 1 ) ),
		'columns' => array( __( 'Number beside the bars and two columns', 'shopglut' ), array( 'style' => 'columns', 'summary_style' => 'columns', 'initials' => 1 ) ),
		'chips' => array( __( 'Small buttons and review cards', 'shopglut' ), array( 'style' => 'cards', 'summary_style' => 'chips', 'initials' => 1 ) ),
		'chiplines' => array( __( 'Small buttons and lines', 'shopglut' ), array( 'style' => 'lines', 'summary_style' => 'chips', 'initials' => 1 ) ),
		'numcards' => array( __( 'Large number and review cards', 'shopglut' ), array( 'style' => 'cards', 'summary_style' => 'number', 'initials' => 1 ) ),
		'numbub' => array( __( 'Large number and speech bubbles', 'shopglut' ), array( 'style' => 'bubbles', 'summary_style' => 'number', 'initials' => 1 ) ),
	),
	'map'      => array(
		1 => 'theme', 2 => 'cards', 3 => 'bubbles', 4 => 'columns', 5 => 'lines',
		6 => 'numcards', 7 => 'chips', 8 => 'numbub', 9 => 'bubbles', 10 => 'columns',
		11 => 'chiplines', 12 => 'cards', 13 => 'lines', 14 => 'numbub', 15 => 'numcards',
		16 => 'columns', 17 => 'numbub', 18 => 'numcards', 19 => 'chips', 20 => 'lines',
		21 => 'cards', 22 => 'bubbles', 23 => 'numcards', 24 => 'columns', 25 => 'chiplines',
		26 => 'cards', 27 => 'lines', 28 => 'numbub', 29 => 'chips', 30 => 'bubbles',
		31 => 'columns', 32 => 'numcards', 33 => 'chiplines', 34 => 'cards', 35 => 'numbub',
	),
	'demo'     => static function ( $m ) {
		return $m->demo();
	},
);
