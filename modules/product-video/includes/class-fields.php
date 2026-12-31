<?php
/**
 * The Customize screen of a Product Video template. Every field starts with the template's own value.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Video_Fields class.
 */
class ShopGlut_Product_Video_Fields {

	/** @var array Starting values of the template. */
	private static $preset = array();

	/**
	 * Sections of the editor. The options of each are saved together, under the section's ID.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function sections( $layout ) {
		self::$preset = ShopGlut_Product_Video_Templates::preset( $layout );
		$out          = array(
			self::group( 'video_place', __( 'Where the videos show', 'shopglut' ), 'dashicons-location', self::place() ),
			self::group( 'video_look', __( 'Shape, colors and captions', 'shopglut' ), 'dashicons-admin-appearance', self::look() ),
			self::group( 'video_icon', __( 'Play icon', 'shopglut' ), 'dashicons-controls-play', self::icon() ),
			self::group( 'video_play', __( 'Playing', 'shopglut' ), 'dashicons-video-alt3', self::play() ),
			self::group( 'video_slider', __( 'Slider gallery', 'shopglut' ), 'dashicons-images-alt2', self::slider() ),
			self::group( 'video_cards', __( 'Shop cards', 'shopglut' ), 'dashicons-grid-view', self::cards() ),
			self::group( 'video_sticky', __( 'Sticky play button', 'shopglut' ), 'dashicons-sticky', self::sticky() ),
		);
		/**
		 * Sections of the Customize screen of a Product Video template. ShopGlut Pro adds its options.
		 *
		 * @param array $sections Sections. The options of one are in fields[0]['fields'].
		 * @param array $preset   Starting values of the template.
		 */
		return (array) apply_filters( 'shopglut_product_video_design_sections', $out, self::$preset );
	}

	private static function group( $id, $title, $icon, $fields ) {
		return array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'fields' => array( array( 'id' => $id, 'type' => 'fieldset', 'fields' => $fields ) ) );
	}

	/** One field. */
	private static function field( $type, $id, $title, $default = '', $extra = array() ) {
		return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => self::$preset[ $id ] ?? $default ) + $extra;
	}

	private static function on( $id, $title, $default = 0, $extra = array() ) {
		return self::field( 'switcher', $id, $title, $default, $extra );
	}

	private static function select( $id, $title, $options, $default, $extra = array() ) {
		return self::field( 'select', $id, $title, $default, array( 'options' => $options ) + $extra );
	}

	private static function size( $id, $title, $hint = '' ) {
		return self::field( 'number', $id, $title, '', array( 'unit' => 'px', 'min' => 0, 'max' => 200, 'placeholder' => $hint ) );
	}

	private static function when( $id, $is, $value ) {
		return array( 'dependency' => array( $id, $is, $value ) );
	}

	private static function place() {
		return array(
			self::select(
				'position',
				__( 'Show the videos', 'shopglut' ),
				array(
					'after_gallery' => __( 'Under the product images', 'shopglut' ),
					'gallery'       => __( 'Inside the image gallery (standard product page)', 'shopglut' ),
					'tab'           => __( 'In a Video tab', 'shopglut' ),
					'summary'       => __( 'Under the add to cart button', 'shopglut' ),
				),
				'after_gallery',
				array( 'desc' => __( 'Page designs have no place inside the gallery; they show the videos under the images. With the slider gallery on, the videos are in the slider.', 'shopglut' ) )
			),
			self::select( 'gallery_place', __( 'Place among the pictures (gallery and slider)', 'shopglut' ), array( 'after_main' => __( 'After the main picture', 'shopglut' ), 'start' => __( 'Before all pictures', 'shopglut' ), 'end' => __( 'After all pictures', 'shopglut' ) ), 'after_main' ),
			self::field( 'text', 'tab_title', __( 'Video tab title', 'shopglut' ), __( 'Video', 'shopglut' ), self::when( 'position', '==', 'tab' ) ),
		);
	}

	private static function look() {
		return array(
			self::select(
				'ratio',
				__( 'Shape', 'shopglut' ),
				array( '16:9' => '16:9', '4:3' => '4:3', '1:1' => '1:1', '4:5' => '4:5', '9:16' => __( '9:16 (phone video)', 'shopglut' ), 'auto' => __( 'Auto (the video file\'s own shape, else the product picture\'s)', 'shopglut' ) ),
				'16:9'
			),
			self::on( 'grid', __( 'Two videos side by side', 'shopglut' ) ),
			self::size( 'gap', __( 'Space between videos', 'shopglut' ), '12' ),
			self::size( 'radius', __( 'Corner radius', 'shopglut' ), '8' ),
			self::field( 'color', 'panel_bg', __( 'Background around the videos', 'shopglut' ) ),
			self::field( 'color', 'panel_border', __( 'Border around the videos', 'shopglut' ) ),
			self::size( 'panel_pad', __( 'Space inside the border', 'shopglut' ), '0' ),
			self::on( 'caption_show', __( 'Show the captions', 'shopglut' ), 1 ),
			self::field( 'color', 'caption_color', __( 'Caption color', 'shopglut' ), '', self::when( 'caption_show', '==', '1' ) ),
			self::size( 'caption_size', __( 'Caption text size', 'shopglut' ) ) + self::when( 'caption_show', '==', '1' ),
			self::field( 'text', 'default_thumb', __( 'Gallery thumbnail for videos without a cover (image address)', 'shopglut' ) ),
			self::select(
				ShopGlut_Module_Designs::KEY,
				__( 'Box style on ShopGlut page designs', 'shopglut' ),
				array( '' => __( 'This template\'s look', 'shopglut' ) ) + ShopGlut_Module_Designs::designs( ShopGlut_Product_Video_Templates::MODULE ),
				'',
				array( 'desc' => __( 'Each page design can choose another one in its editor.', 'shopglut' ) )
			),
		);
	}

	private static function icon() {
		return array(
			self::select(
				'icon_style',
				__( 'Style', 'shopglut' ),
				array( 'circle' => __( 'Circle', 'shopglut' ), 'rounded' => __( 'Rounded square', 'shopglut' ), 'square' => __( 'Square', 'shopglut' ), 'wide' => __( 'Wide button', 'shopglut' ), 'ring' => __( 'Ring', 'shopglut' ), 'double' => __( 'Double ring', 'shopglut' ), 'bare' => __( 'Triangle only', 'shopglut' ), 'pulse' => __( 'Pulsing circle', 'shopglut' ) ),
				'circle',
				array( 'desc' => __( 'On videos of a service (YouTube, Vimeo...) and on all videos that open in a popup. Video files that play in place have the browser\'s own controls.', 'shopglut' ) )
			),
			self::field( 'color', 'icon_color', __( 'Color', 'shopglut' ), '#ffffff' ),
			self::field( 'color', 'icon_background', __( 'Background', 'shopglut' ) ),
		);
	}

	private static function play() {
		return array(
			self::select( 'play_mode', __( 'When a visitor presses play', 'shopglut' ), array( 'inline' => __( 'Play in place', 'shopglut' ), 'popup' => __( 'Open in a popup', 'shopglut' ) ), 'inline' ),
			self::on( 'hover_play', __( 'Play while the pointer is over a video (without sound)', 'shopglut' ), 0, array( 'desc' => __( 'Video files, YouTube, Vimeo and Dailymotion.', 'shopglut' ) ) ),
			self::on( 'autoplay', __( 'Autoplay (always without sound)', 'shopglut' ), 0, self::when( 'play_mode', '==', 'inline' ) ),
			self::on( 'loop', __( 'Repeat', 'shopglut' ) ),
			self::on( 'muted', __( 'Start without sound', 'shopglut' ) ),
			self::on( 'controls', __( 'Show player controls', 'shopglut' ), 1 ),
			self::on( 'pip', __( 'Allow picture in picture (video files)', 'shopglut' ), 1 ),
			self::on( 'download', __( 'Allow download (video files)', 'shopglut' ) ),
		);
	}

	private static function slider() {
		$on     = array( 'slider', '==', '1' );
		$fields = array(
			self::select( 'slider_thumbs', __( 'Thumbnails', 'shopglut' ), array( 'bottom' => __( 'Below', 'shopglut' ), 'left' => __( 'Left', 'shopglut' ), 'right' => __( 'Right', 'shopglut' ), 'none' => __( 'Hidden', 'shopglut' ) ), 'bottom' ),
			self::field( 'number', 'slider_count', __( 'Thumbnails in view (3 to 8)', 'shopglut' ), 4, array( 'min' => 3, 'max' => 8 ) + self::when( 'slider_thumbs', '!=', 'none' ) ),
			self::on( 'slider_thumb_arrows', __( 'Arrows on the thumbnails', 'shopglut' ), 0, self::when( 'slider_thumbs', '!=', 'none' ) ),
			self::on( 'slider_arrows', __( 'Arrows', 'shopglut' ), 1 ),
			self::field( 'color', 'slider_arrow_color', __( 'Arrow color', 'shopglut' ), '#111111' ),
			self::field( 'color', 'slider_arrow_background', __( 'Arrow background', 'shopglut' ), '#ffffff' ),
			self::on( 'slider_loop', __( 'Go round from last to first', 'shopglut' ), 1 ),
			self::field( 'number', 'slider_auto', __( 'Change slide every N seconds (0: never)', 'shopglut' ), 0, array( 'min' => 0 ) ),
			self::on( 'slider_fade', __( 'Fade between slides', 'shopglut' ) ),
			self::on( 'slider_adaptive', __( 'Fit the height to the slide on show', 'shopglut' ), 1 ),
			self::select( 'slider_zoom', __( 'Zoom on pointer', 'shopglut' ), array( 'off' => __( 'Off', 'shopglut' ), 'inner' => __( 'Inside the picture', 'shopglut' ), 'lens' => __( 'Round lens', 'shopglut' ), 'window' => __( 'Window beside the picture', 'shopglut' ) ), 'inner' ),
			self::field( 'number', 'slider_zoom_level', __( 'Zoom strength (1.5 to 4)', 'shopglut' ), 2, array( 'min' => 1.5, 'max' => 4, 'step' => 0.1 ) + self::when( 'slider_zoom', '!=', 'off' ) ),
			self::on( 'slider_lightbox', __( 'Enlarge button', 'shopglut' ), 1 ),
			self::select( 'slider_lightbox_mode', __( 'The button opens', 'shopglut' ), array( 'lightbox' => __( 'A lightbox with all pictures and videos', 'shopglut' ), 'full' => __( 'The slider in full screen', 'shopglut' ) ), 'lightbox', self::when( 'slider_lightbox', '==', '1' ) ),
			self::select( 'slider_lightbox_icon', __( 'Button icon', 'shopglut' ), array( 'expand' => __( 'Expand', 'shopglut' ), 'zoom' => __( 'Magnifying glass', 'shopglut' ) ), 'expand', self::when( 'slider_lightbox', '==', '1' ) ),
			self::select( 'slider_lightbox_position', __( 'Button position', 'shopglut' ), array( 'tr' => __( 'Top right', 'shopglut' ), 'tl' => __( 'Top left', 'shopglut' ), 'br' => __( 'Bottom right', 'shopglut' ), 'bl' => __( 'Bottom left', 'shopglut' ) ), 'tr', self::when( 'slider_lightbox', '==', '1' ) ),
		);
		foreach ( $fields as $i => $field ) {
			$fields[ $i ]['dependency'] = isset( $field['dependency'] ) ? array( $on, $field['dependency'] ) : $on;
		}
		array_unshift( $fields, self::on( 'slider', __( 'Replace the product gallery with ShopGlut\'s slider', 'shopglut' ), 0, array( 'desc' => __( 'Videos and pictures in one slider.', 'shopglut' ) ) ) );
		return $fields;
	}

	private static function cards() {
		return array(
			array( 'type' => 'notice', 'style' => 'info', 'content' => esc_html__( 'Shop and category pages use the template that is applied to all products. In the demo you see this on the related products.', 'shopglut' ) ),
			self::select( 'card_video', __( 'Video on shop cards', 'shopglut' ), array( '' => __( 'Product picture only', 'shopglut' ), 'hover' => __( 'Play while the pointer is over the card', 'shopglut' ), 'always' => __( 'Show the video in place of the picture', 'shopglut' ) ), '' ),
			self::on( 'card_button', __( '"Watch video" button on shop cards', 'shopglut' ) ),
			self::field( 'text', 'card_text', __( 'Button text', 'shopglut' ), __( 'Watch video', 'shopglut' ), self::when( 'card_button', '==', '1' ) ),
		);
	}

	private static function sticky() {
		$on     = array( 'sticky', '==', '1' );
		$listed = array( 'dependency' => array( $on, array( 'sticky_where', '==', 'ids' ) ) );
		$others = array( 'dependency' => array( $on, array( 'sticky_where', '!=', 'product' ) ) );
		return array(
			self::on( 'sticky', __( 'Play button fixed at the bottom of the page, opening a popup player', 'shopglut' ) ),
			self::select( 'sticky_where', __( 'Show the button on', 'shopglut' ), array( 'product' => __( 'Product pages (that product\'s videos)', 'shopglut' ), 'all' => __( 'Every page', 'shopglut' ), 'front' => __( 'The front page', 'shopglut' ), 'shop' => __( 'Shop and category pages', 'shopglut' ), 'posts' => __( 'Posts and pages', 'shopglut' ), 'ids' => __( 'Only the entries listed below', 'shopglut' ) ), 'product', array( 'dependency' => $on ) ),
			self::field( 'text', 'sticky_ids', __( 'Entry IDs', 'shopglut' ), '', $listed ),
			self::field( 'textarea', 'sticky_videos', __( 'Videos for other pages (one address per line)', 'shopglut' ), '', $others ),
			self::field( 'text', 'sticky_exclude', __( 'Never show the button on these entry IDs', 'shopglut' ), '', array( 'dependency' => $on ) ),
		);
	}
}
