<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_PRODUCT_VIDEO_OPTIONS = 'shopglut_product_video_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_PRODUCT_VIDEO_OPTIONS, array( 'menu_slug' => 'shopglut_product_video_options', 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection( $SHOPGLUT_PRODUCT_VIDEO_OPTIONS, array(
	'title'  => __( 'Settings', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'position', 'type' => 'select', 'title' => __( 'Show the videos', 'shopglut' ), 'options' => array( 'after_gallery' => __( 'Under the product images', 'shopglut' ), 'gallery' => __( 'Inside the image gallery (standard product page)', 'shopglut' ), 'tab' => __( 'In a Video tab', 'shopglut' ), 'summary' => __( 'Under the add to cart button', 'shopglut' ) ), 'default' => 'after_gallery', 'desc' => __( 'Add videos under "Product videos" above (Bulk add or the video maker). Page designs have no gallery slide place; they show videos under the images.', 'shopglut' ) ),
		array( 'id' => 'gallery_place', 'type' => 'select', 'title' => __( 'Place in the image gallery', 'shopglut' ), 'options' => array( 'after_main' => __( 'After the main picture', 'shopglut' ), 'start' => __( 'Before all pictures', 'shopglut' ), 'end' => __( 'After all pictures', 'shopglut' ) ), 'default' => 'after_main' ),
		array( 'id' => 'tab_title', 'type' => 'text', 'title' => __( 'Video tab title', 'shopglut' ), 'default' => 'Video' ),
		array( 'id' => 'ratio', 'type' => 'select', 'title' => __( 'Shape', 'shopglut' ), 'options' => array( '16:9' => '16:9', '4:3' => '4:3', '1:1' => '1:1', '4:5' => '4:5', '9:16' => __( '9:16 (phone video)', 'shopglut' ), 'auto' => __( 'Auto (the video file\'s own shape, else the product picture\'s)', 'shopglut' ) ), 'default' => '16:9' ),
		array( 'id' => 'play_mode', 'type' => 'select', 'title' => __( 'When a visitor presses play', 'shopglut' ), 'options' => array( 'inline' => __( 'Play in place', 'shopglut' ), 'popup' => __( 'Open in a popup', 'shopglut' ) ), 'default' => 'inline' ),
		array( 'id' => 'hover_play', 'type' => 'switcher', 'title' => __( 'Play while the pointer is over a video (without sound)', 'shopglut' ), 'default' => 0, 'desc' => __( 'Video files, YouTube, Vimeo and Dailymotion.', 'shopglut' ) ),
		array( 'id' => 'grid', 'type' => 'switcher', 'title' => __( 'Two videos side by side', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'autoplay', 'type' => 'switcher', 'title' => __( 'Autoplay (always without sound)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'loop', 'type' => 'switcher', 'title' => __( 'Repeat', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'muted', 'type' => 'switcher', 'title' => __( 'Start without sound', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'controls', 'type' => 'switcher', 'title' => __( 'Show player controls', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'pip', 'type' => 'switcher', 'title' => __( 'Allow picture in picture (video files)', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'download', 'type' => 'switcher', 'title' => __( 'Allow download (video files)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'icon_style', 'type' => 'select', 'title' => __( 'Play icon style', 'shopglut' ), 'options' => array( 'circle' => __( 'Circle', 'shopglut' ), 'rounded' => __( 'Rounded square', 'shopglut' ), 'square' => __( 'Square', 'shopglut' ), 'wide' => __( 'Wide button', 'shopglut' ), 'ring' => __( 'Ring', 'shopglut' ), 'double' => __( 'Double ring', 'shopglut' ), 'bare' => __( 'Triangle only', 'shopglut' ), 'pulse' => __( 'Pulsing circle', 'shopglut' ) ), 'default' => 'circle' ),
		array( 'id' => 'default_thumb', 'type' => 'text', 'title' => __( 'Gallery thumbnail for videos without a cover (image address)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'external_url', 'type' => 'switcher', 'title' => __( 'Use an external product\'s address as its video when it is a video', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'icon_color', 'type' => 'color', 'title' => __( 'Play icon colour', 'shopglut' ), 'default' => '#ffffff' ),
		array( 'id' => 'icon_background', 'type' => 'color', 'title' => __( 'Play icon background', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'schema', 'type' => 'switcher', 'title' => __( 'Describe videos to search engines (VideoObject)', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'card_video', 'type' => 'select', 'title' => __( 'Video on shop cards', 'shopglut' ), 'options' => array( '' => __( 'Product picture only', 'shopglut' ), 'hover' => __( 'Play while the pointer is over the card', 'shopglut' ), 'always' => __( 'Show the video in place of the picture', 'shopglut' ) ), 'default' => '' ),
		array( 'id' => 'card_button', 'type' => 'switcher', 'title' => __( '"Watch video" button on shop cards', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'card_text', 'type' => 'text', 'title' => __( 'Shop card button text', 'shopglut' ), 'default' => 'Watch video' ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_PRODUCT_VIDEO_OPTIONS, array(
	'title'  => __( 'Slider gallery', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'slider', 'type' => 'switcher', 'title' => __( 'Replace the product gallery with ShopGlut\'s slider', 'shopglut' ), 'default' => 0, 'desc' => __( 'Videos and pictures in one slider. The options below apply only when this is on.', 'shopglut' ) ),
		array( 'id' => 'slider_thumbs', 'type' => 'select', 'title' => __( 'Thumbnails', 'shopglut' ), 'options' => array( 'bottom' => __( 'Below', 'shopglut' ), 'left' => __( 'Left', 'shopglut' ), 'right' => __( 'Right', 'shopglut' ), 'none' => __( 'Hidden', 'shopglut' ) ), 'default' => 'bottom' ),
		array( 'id' => 'slider_count', 'type' => 'number', 'title' => __( 'Thumbnails in view (3 to 8)', 'shopglut' ), 'default' => 4 ),
		array( 'id' => 'slider_arrows', 'type' => 'switcher', 'title' => __( 'Arrows', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'slider_arrow_color', 'type' => 'color', 'title' => __( 'Arrow colour', 'shopglut' ), 'default' => '#111111' ),
		array( 'id' => 'slider_arrow_background', 'type' => 'color', 'title' => __( 'Arrow background', 'shopglut' ), 'default' => '#ffffff' ),
		array( 'id' => 'slider_loop', 'type' => 'switcher', 'title' => __( 'Go round from last to first', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'slider_auto', 'type' => 'number', 'title' => __( 'Change slide every N seconds (0: never)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'slider_fade', 'type' => 'switcher', 'title' => __( 'Fade between slides', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'slider_zoom', 'type' => 'select', 'title' => __( 'Zoom on pointer', 'shopglut' ), 'options' => array( 'off' => __( 'Off', 'shopglut' ), 'inner' => __( 'Inside the picture', 'shopglut' ), 'lens' => __( 'Round lens', 'shopglut' ), 'window' => __( 'Window beside the picture', 'shopglut' ) ), 'default' => 'inner' ),
		array( 'id' => 'slider_zoom_level', 'type' => 'number', 'title' => __( 'Zoom strength (1.5 to 4)', 'shopglut' ), 'default' => 2 ),
		array( 'id' => 'slider_thumb_arrows', 'type' => 'switcher', 'title' => __( 'Arrows on the thumbnails', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'slider_adaptive', 'type' => 'switcher', 'title' => __( 'Fit the height to the slide on show', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'slider_lightbox', 'type' => 'switcher', 'title' => __( 'Enlarge button', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'slider_lightbox_mode', 'type' => 'select', 'title' => __( 'The button opens', 'shopglut' ), 'options' => array( 'lightbox' => __( 'A lightbox with all pictures and videos', 'shopglut' ), 'full' => __( 'The slider in full screen', 'shopglut' ) ), 'default' => 'lightbox' ),
		array( 'id' => 'slider_lightbox_icon', 'type' => 'select', 'title' => __( 'Button icon', 'shopglut' ), 'options' => array( 'expand' => __( 'Expand', 'shopglut' ), 'zoom' => __( 'Magnifying glass', 'shopglut' ) ), 'default' => 'expand' ),
		array( 'id' => 'slider_lightbox_position', 'type' => 'select', 'title' => __( 'Button position', 'shopglut' ), 'options' => array( 'tr' => __( 'Top right', 'shopglut' ), 'tl' => __( 'Top left', 'shopglut' ), 'br' => __( 'Bottom right', 'shopglut' ), 'bl' => __( 'Bottom left', 'shopglut' ) ), 'default' => 'tr' ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_PRODUCT_VIDEO_OPTIONS, array(
	'title'  => __( 'Sticky button and reports', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'sticky', 'type' => 'switcher', 'title' => __( 'Play button fixed at the bottom of the page, opening a popup player', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'sticky_where', 'type' => 'select', 'title' => __( 'Show the button on', 'shopglut' ), 'options' => array( 'product' => __( 'Product pages (that product\'s videos)', 'shopglut' ), 'all' => __( 'Every page', 'shopglut' ), 'front' => __( 'The front page', 'shopglut' ), 'shop' => __( 'Shop and category pages', 'shopglut' ), 'posts' => __( 'Posts and pages', 'shopglut' ), 'ids' => __( 'Only the entries listed below', 'shopglut' ) ), 'default' => 'product' ),
		array( 'id' => 'sticky_ids', 'type' => 'text', 'title' => __( 'Entry IDs for "Only the entries listed"', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'sticky_exclude', 'type' => 'text', 'title' => __( 'Never show the button on these entry IDs', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'sticky_videos', 'type' => 'textarea', 'title' => __( 'Videos for other pages (one address per line)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'post_types', 'type' => 'text', 'title' => __( 'Featured video for these content types', 'shopglut' ), 'default' => '', 'desc' => __( 'For example: post, page. The video replaces the featured image on that entry\'s own page.', 'shopglut' ) ),
		array( 'id' => 'post_archives', 'type' => 'switcher', 'title' => __( 'Show those videos on blog and category pages too', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'stats', 'type' => 'switcher', 'title' => __( 'Count views and plays (stored on this site, no cookie)', 'shopglut' ), 'default' => 0 ),
	),
) );
