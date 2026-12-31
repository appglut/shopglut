<?php
/**
 * The Customize screen of a Quick View template. Every field starts with the template's own value, and options that do
 * nothing in the template are left out.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Quick_View_Fields class.
 */
class ShopGlut_Quick_View_Fields {

	/** @var array Starting values of the template. */
	private static $preset = array();

	/**
	 * Sections of the editor. The options of each are saved together, under the section's ID.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function sections( $layout ) {
		self::$preset = ShopGlut_Quick_View_Templates::preset( $layout );
		$out          = array(
			self::group( 'qv_popup', __( 'Popup shape and opening', 'shopglut' ), 'dashicons-welcome-widgets-menus', self::popup() ),
			self::group( 'qv_colors', __( 'Colors and text sizes', 'shopglut' ), 'dashicons-admin-appearance', self::colors() ),
			self::group( 'qv_media', __( 'Pictures', 'shopglut' ), 'dashicons-format-image', self::media() ),
			self::group( 'qv_content', __( 'What the popup shows', 'shopglut' ), 'dashicons-list-view', self::content() ),
			self::group( 'qv_button', __( 'Button look', 'shopglut' ), 'dashicons-button', self::button() ),
			self::group( 'qv_place', __( 'Where the button shows', 'shopglut' ), 'dashicons-location', self::place() ),
			self::group( 'qv_texts', __( 'Texts', 'shopglut' ), 'dashicons-editor-textcolor', self::texts() ),
			self::group( 'qv_use', __( 'Behavior', 'shopglut' ), 'dashicons-admin-generic', self::behavior() ),
		);
		/**
		 * Sections of the Customize screen of a Quick View template. ShopGlut Pro adds its options.
		 *
		 * @param array $sections Sections. The options of one are in fields[0]['fields'].
		 * @param array $preset   Starting values of the template.
		 */
		$out     = (array) apply_filters( 'shopglut_quick_view_design_sections', $out, self::$preset );
		$without = ShopGlut_Quick_View_Templates::without( ShopGlut_Quick_View_Templates::number( $layout ) );
		foreach ( $out as $i => $section ) {
			$out[ $i ]['fields'][0]['fields'] = array_values(
				array_filter(
					$section['fields'][0]['fields'],
					static function ( $field ) use ( $without ) {
						return ! in_array( $field['id'] ?? '', $without, true );
					}
				)
			);
		}
		return $out;
	}

	private static function group( $id, $title, $icon, $fields ) {
		if ( isset( ShopGlut_Quick_View_Templates::SHARED[ $id ] ) ) {
			array_unshift( $fields, array( 'type' => 'notice', 'style' => 'info', 'content' => esc_html__( 'These are the same for every template: they stay when you use another one.', 'shopglut' ) ) );
		}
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

	private static function size( $id, $title, $max = 200, $extra = array() ) {
		return self::field( 'number', $id, $title, '', array( 'unit' => 'px', 'min' => 0, 'max' => $max ) + $extra );
	}

	private static function when( $id, $is, $value ) {
		return array( 'dependency' => array( $id, $is, $value ) );
	}

	private static function popup() {
		return array(
			self::select(
				'effect',
				__( 'Opening effect', 'shopglut' ),
				array( '' => __( 'The template\'s own', 'shopglut' ), 'fade' => __( 'Fade', 'shopglut' ), 'zoomout' => __( 'Zoom out', 'shopglut' ), 'up' => __( 'From below', 'shopglut' ), 'down' => __( 'From above', 'shopglut' ), 'side' => __( 'From the side', 'shopglut' ), 'flip' => __( 'Flip', 'shopglut' ), 'newspaper' => __( 'Newspaper', 'shopglut' ), 'none' => __( 'None', 'shopglut' ) ),
				''
			),
			self::size( 'width', __( 'Width (empty: the template\'s own)', 'shopglut' ), 2000 ),
			self::size( 'height', __( 'Height (empty: fits the content)', 'shopglut' ), 2000 ),
			self::size( 'radius', __( 'Corner roundness', 'shopglut' ) ),
			self::size( 'popup_padding', __( 'Space around the text', 'shopglut' ) ),
			self::on( 'inline', __( 'Open inside the page, under the product\'s row, instead of over it', 'shopglut' ) ),
			self::on( 'close_button', __( 'Close button', 'shopglut' ), 1 ),
			self::size( 'close_size', __( 'Close icon size', 'shopglut' ), 60, self::when( 'close_button', '==', '1' ) ),
			self::select(
				ShopGlut_Module_Designs::KEY,
				__( 'Popup on ShopGlut page designs', 'shopglut' ),
				array( '' => __( 'This template', 'shopglut' ) ) + ShopGlut_Module_Designs::designs( ShopGlut_Quick_View_Templates::MODULE ),
				'',
				array( 'desc' => __( 'Each page design can choose another one in its editor.', 'shopglut' ) )
			),
		);
	}

	private static function colors() {
		$own = array( 'desc' => __( 'Empty: the template\'s own colors.', 'shopglut' ) );
		return array(
			self::field( 'color', 'accent', __( 'Accent color', 'shopglut' ), '', array( 'desc' => __( 'Add to cart button, price and links. Empty: dark, or the color of a ShopGlut page design.', 'shopglut' ) ) ),
			self::field( 'color', 'color_bg', __( 'Background', 'shopglut' ), '', $own ),
			self::field( 'color', 'color_text', __( 'Text', 'shopglut' ) ),
			self::field( 'color', 'color_soft', __( 'Picture area', 'shopglut' ) ),
			self::field( 'color', 'color_overlay', __( 'Page cover', 'shopglut' ) ),
			self::field( 'color', 'color_title', __( 'Name', 'shopglut' ) ),
			self::field( 'color', 'color_price', __( 'Price', 'shopglut' ) ),
			self::field( 'color', 'color_regular', __( 'Old price (on sale)', 'shopglut' ) ),
			self::field( 'color', 'color_stars', __( 'Stars', 'shopglut' ) ),
			self::field( 'color', 'color_close', __( 'Close icon', 'shopglut' ) ),
			self::field( 'color', 'loading_color', __( 'Text while loading', 'shopglut' ) ),
			self::size( 'title_size', __( 'Name size', 'shopglut' ), 100 ),
			self::size( 'price_size', __( 'Price size', 'shopglut' ), 100 ),
			self::field( 'textarea', 'custom_css', __( 'Custom CSS', 'shopglut' ) ),
		);
	}

	private static function media() {
		$image   = array( 'show_image', '==', '1' );
		$gallery = array( 'dependency' => array( $image, array( 'show_gallery', '==', '1' ) ) );
		$only    = array( 'dependency' => $image );
		return array(
			self::on( 'show_image', __( 'Picture', 'shopglut' ), 1 ),
			self::select( 'image_size', __( 'Picture size', 'shopglut' ), array( 'woocommerce_single' => __( 'Product page size', 'shopglut' ), 'woocommerce_thumbnail' => __( 'Card size', 'shopglut' ), 'large' => __( 'Large', 'shopglut' ), 'full' => __( 'Original', 'shopglut' ) ), 'woocommerce_single', $only ),
			self::on( 'show_gallery', __( 'Gallery thumbnails', 'shopglut' ), 1, $only ),
			self::select( 'thumbs', __( 'Thumbnails position', 'shopglut' ), array( 'below' => __( 'Under the picture', 'shopglut' ), 'left' => __( 'Left of the picture', 'shopglut' ), 'right' => __( 'Right of the picture', 'shopglut' ) ), 'below', $gallery ),
			self::size( 'thumb_size', __( 'Thumbnail size', 'shopglut' ), 200, $gallery ),
			self::on( 'zoom', __( 'Zoom the picture on hover', 'shopglut' ), 0, $only ),
			self::on( 'show_sale', __( 'Sale badge', 'shopglut' ), 1, $only ),
		);
	}

	private static function content() {
		return array(
			self::on( 'show_title', __( 'Name', 'shopglut' ), 1 ),
			self::on( 'show_rating', __( 'Rating', 'shopglut' ), 1 ),
			self::on( 'show_price', __( 'Price', 'shopglut' ), 1 ),
			self::select( 'description', __( 'Description', 'shopglut' ), array( 'short' => __( 'Short', 'shopglut' ), 'full' => __( 'Full', 'shopglut' ), 'none' => __( 'None', 'shopglut' ) ), 'short' ),
			self::select( 'description_place', __( 'Description sits', 'shopglut' ), array( 'before_cart' => __( 'Above add to cart', 'shopglut' ), 'after_cart' => __( 'Under add to cart', 'shopglut' ) ), 'before_cart', self::when( 'description', '!=', 'none' ) ),
			self::on( 'show_cart', __( 'Add to cart', 'shopglut' ), 1 ),
			self::on( 'show_quantity', __( 'Quantity box', 'shopglut' ), 1, self::when( 'show_cart', '==', '1' ) ),
			self::on( 'buy_now', __( '"Buy now" for simple products (goes to checkout)', 'shopglut' ), 0, self::when( 'show_cart', '==', '1' ) ),
			self::on( 'show_meta', __( 'SKU, categories and tags', 'shopglut' ) ),
			self::on( 'show_link', __( '"View full details" link', 'shopglut' ), 1 ),
		);
	}

	private static function button() {
		$icon = self::when( 'button_content', '!=', 'text' );
		return array(
			self::select( 'button_type', __( 'Style', 'shopglut' ), array( 'button' => __( 'Button', 'shopglut' ), 'link' => __( 'Link', 'shopglut' ) ), 'button' ),
			self::select( 'button_content', __( 'Shows', 'shopglut' ), array( 'text' => __( 'Text', 'shopglut' ), 'icon' => __( 'Icon', 'shopglut' ), 'both' => __( 'Icon and text', 'shopglut' ) ), 'text' ),
			self::select( 'icon', __( 'Icon', 'shopglut' ), array( 'eye' => __( 'Eye', 'shopglut' ), 'search' => __( 'Magnifier', 'shopglut' ), 'zoom' => __( 'Magnifier with plus', 'shopglut' ), 'plus' => __( 'Plus', 'shopglut' ), 'expand' => __( 'Expand', 'shopglut' ), 'info' => __( 'Information', 'shopglut' ) ), 'eye', $icon ),
			self::field( 'text', 'icon_url', __( 'Own icon (image address)', 'shopglut' ), '', $icon ),
			self::select( 'icon_side', __( 'Icon side', 'shopglut' ), array( 'left' => __( 'Before the text', 'shopglut' ), 'right' => __( 'After the text', 'shopglut' ) ), 'left', self::when( 'button_content', '==', 'both' ) ),
			self::size( 'icon_size', __( 'Icon size', 'shopglut' ), 100, $icon ),
			self::field( 'color', 'button_bg', __( 'Background', 'shopglut' ) ),
			self::field( 'color', 'button_color', __( 'Text color', 'shopglut' ) ),
			self::field( 'color', 'button_border', __( 'Border', 'shopglut' ) ),
			self::field( 'color', 'button_bg_hover', __( 'Background on hover', 'shopglut' ) ),
			self::field( 'color', 'button_color_hover', __( 'Text color on hover', 'shopglut' ) ),
			self::size( 'button_radius', __( 'Corner roundness', 'shopglut' ) ),
			self::field( 'text', 'button_padding', __( 'Padding in px, e.g. 9 14', 'shopglut' ) ),
		);
	}

	private static function place() {
		return array(
			self::on( 'on_shop', __( 'Button on shop and category cards', 'shopglut' ), 1, array( 'desc' => __( 'ShopGlut page designs show the button in their own place for it.', 'shopglut' ) ) ),
			self::select(
				'position',
				__( 'Position on the card', 'shopglut' ),
				(array) apply_filters( 'shopglut_quick_view_position_names', array( 'after' => __( 'After add to cart', 'shopglut' ), 'before' => __( 'Before add to cart', 'shopglut' ), 'above_title' => __( 'Above the name', 'shopglut' ), 'title' => __( 'Under the name', 'shopglut' ), 'rating' => __( 'Under the rating', 'shopglut' ), 'price' => __( 'Under the price', 'shopglut' ), 'image' => __( 'On the picture', 'shopglut' ) ) ),
				'after',
				self::when( 'on_shop', '==', '1' )
			),
			self::on( 'in_cart', __( 'Also on the cart page (classic cart)', 'shopglut' ) ),
			self::on( 'in_mini_cart', __( 'Also in the mini cart (classic mini cart)', 'shopglut' ) ),
			self::on( 'mobile', __( 'Show on phones', 'shopglut' ), 1 ),
			self::field( 'text', 'categories', __( 'Only for these category IDs (comma separated)', 'shopglut' ) ),
		);
	}

	private static function texts() {
		return array(
			self::field( 'text', 'button_text', __( 'Button', 'shopglut' ), __( 'Quick view', 'shopglut' ) ),
			self::field( 'text', 'heading', __( 'Heading at the top of the popup', 'shopglut' ) ),
			self::field( 'text', 'link_text', __( 'Link to the product page', 'shopglut' ), '', array( 'placeholder' => __( 'View full details', 'shopglut' ) ) ),
			self::field( 'text', 'buy_text', __( '"Buy now" button', 'shopglut' ), __( 'Buy now', 'shopglut' ) ),
			self::field( 'text', 'loading_text', __( 'While loading', 'shopglut' ), '', array( 'placeholder' => '…' ) ),
		);
	}

	private static function behavior() {
		return array(
			self::select( 'after_add', __( 'After adding to the cart', 'shopglut' ), array( 'stay' => __( 'Stay in the popup', 'shopglut' ), 'close' => __( 'Close the popup', 'shopglut' ) ), 'stay' ),
			self::on( 'close_outside', __( 'Close when clicking outside', 'shopglut' ), 1 ),
			self::on( 'arrows', __( 'Previous and next product arrows', 'shopglut' ) ),
			self::field( 'number', 'z_index', __( 'Stacking order (z-index), when something of your theme covers the popup', 'shopglut' ), '', array( 'min' => 0 ) ),
			self::field( 'text', 'button_class', __( 'Extra CSS class of the button', 'shopglut' ) ),
		);
	}
}
