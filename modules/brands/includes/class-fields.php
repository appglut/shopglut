<?php
/**
 * The Customize screen of a Brands template: its look, then the options every template shares.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Brands_Fields class.
 */
class ShopGlut_Brands_Fields {

	/**
	 * Sections of the editor.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function sections( $layout ) {
		$n      = ShopGlut_Brands_Templates::number( $layout );
		$groups = array( ShopGlut_Brands_Templates::LOOK => array( 'title' => __( 'Colors and sizes', 'shopglut' ), 'icon' => 'dashicons-admin-appearance', 'fields' => self::look( $n ) ) ) + self::shared( $n );
		$out    = array();
		foreach ( $groups as $id => $group ) {
			$fields = array( array( 'id' => $id, 'type' => 'fieldset', 'fields' => $group['fields'] ) );
			if ( ShopGlut_Brands_Templates::LOOK === $id ) {
				array_unshift( $fields, array( 'type' => 'notice', 'style' => 'info', 'content' => esc_html__( 'These belong to this template. The sections below are shared: they stay the same when you use another template.', 'shopglut' ) ) );
			}
			$out[] = array( 'id' => $id, 'title' => $group['title'], 'icon' => $group['icon'], 'fields' => $fields );
		}
		return $out;
	}

	/** Look of a template: only the settings it uses, with its own sizes as hints. */
	private static function look( $n ) {
		$size = static function ( $id, $title ) use ( $n ) {
			return self::field( 'number', $id, $title, '', array( 'unit' => 'px', 'min' => 0, 'max' => 'size' === $id ? 40 : 999, 'attributes' => array( 'placeholder' => ShopGlut_Brands_Templates::own_size( $n, $id ) ) ) );
		};
		$out = array();
		if ( ShopGlut_Brands_Templates::uses( $n, 'accent' ) ) {
			$out[] = self::field( 'color', 'accent', __( 'Accent color', 'shopglut' ), '', array( 'desc' => __( 'Lines, fills and hover. Empty: the color of your theme.', 'shopglut' ) ) );
		}
		if ( ShopGlut_Brands_Templates::uses( $n, 'accent2' ) ) {
			$out[] = self::field( 'color', 'accent2', __( 'Second color', 'shopglut' ), '', array( 'desc' => __( 'Empty: made from the accent color.', 'shopglut' ) ) );
		}
		$out[] = self::field( 'color', 'text', __( 'Text color', 'shopglut' ) );
		if ( ShopGlut_Brands_Templates::uses( $n, 'bg' ) ) {
			$out[] = self::field( 'color', 'bg', __( 'Background', 'shopglut' ) );
		}
		if ( ShopGlut_Brands_Templates::uses( $n, 'border' ) ) {
			$out[] = self::field( 'color', 'border', __( 'Border color', 'shopglut' ) );
		}
		if ( ShopGlut_Brands_Templates::uses( $n, 'radius' ) ) {
			$out[] = $size( 'radius', __( 'Corner radius', 'shopglut' ) );
		}
		$out[] = $size( 'size', __( 'Size of brand names', 'shopglut' ) );
		if ( $n ) {
			$out[] = $size( 'pad', __( 'Space inside boxes', 'shopglut' ) );
		}
		return $out;
	}

	/**
	 * Options shared by all templates: section ID => title, icon, fields.
	 *
	 * @param int $n Template number.
	 * @return array
	 */
	public static function shared( $n ) {
		$show   = array( 'logo' => __( 'Logo (name if no logo)', 'shopglut' ), 'name' => __( 'Name', 'shopglut' ), 'both' => __( 'Logo and name', 'shopglut' ) );
		$places = array( 'before' => __( 'Above the products', 'shopglut' ), 'after' => __( 'Under the products', 'shopglut' ), 'hide' => __( 'Hidden', 'shopglut' ) );
		$if     = static function ( $key ) {
			return array( 'dependency' => array( $key, '==', '1' ) );
		};
		$out = array(
			'brand_single' => array(
				'title'  => __( 'Product page', 'shopglut' ),
				'icon'   => 'dashicons-products',
				'fields' => array(
					self::field( 'switcher', 'show_single', __( 'Show the brand on the product page', 'shopglut' ), 1 ),
					self::select( 'single_display', __( 'Show it as', 'shopglut' ), 'logo', $show, $if( 'show_single' ) ),
					self::select(
						'single_position',
						__( 'Place on the product page', 'shopglut' ),
						'under_title',
						array(
							'after_image'   => __( 'Under the product images', 'shopglut' ),
							'above_title'   => __( 'Above the title', 'shopglut' ),
							'title_before'  => __( 'In the title line, before the title', 'shopglut' ),
							'title_after'   => __( 'In the title line, after the title', 'shopglut' ),
							'under_title'   => __( 'Under the title', 'shopglut' ),
							'under_price'   => __( 'Under the price', 'shopglut' ),
							'under_excerpt' => __( 'Under the short description', 'shopglut' ),
							'above_cart'    => __( 'Above add to cart', 'shopglut' ),
							'under_cart'    => __( 'Under add to cart', 'shopglut' ),
							'in_meta'       => __( 'With the categories and SKU', 'shopglut' ),
							'under_meta'    => __( 'Under the categories and SKU', 'shopglut' ),
							'under_sharing' => __( 'Under sharing', 'shopglut' ),
						),
						$if( 'show_single' ) + array( 'desc' => __( 'A ShopGlut page design has its own place for the brand.', 'shopglut' ) )
					),
					self::field( 'text', 'single_label', __( 'Words before the brand (optional)', 'shopglut' ), '', $if( 'show_single' ) ),
					self::field( 'switcher', 'brand_tab', __( 'A "Brand" tab on product pages', 'shopglut' ), 0 ),
					self::field( 'text', 'brand_tab_title', __( 'Brand tab title', 'shopglut' ), 'Brand', $if( 'brand_tab' ) ),
					self::field( 'switcher', 'breadcrumb', __( 'Add the brand to the product breadcrumb', 'shopglut' ), 0 ),
				),
			),
			'brand_cards'  => array(
				'title'  => __( 'Shop cards', 'shopglut' ),
				'icon'   => 'dashicons-grid-view',
				'fields' => array(
					self::field( 'switcher', 'show_loop', __( 'Show the brand on shop cards', 'shopglut' ), 0 ),
					self::select(
						'loop_position',
						__( 'Place on shop cards', 'shopglut' ),
						'above_title',
						array(
							'above_image'  => __( 'Above the picture', 'shopglut' ),
							'above_title'  => __( 'Above the title', 'shopglut' ),
							'under_title'  => __( 'Under the title', 'shopglut' ),
							'under_rating' => __( 'Under the rating', 'shopglut' ),
							'under_price'  => __( 'Under the price', 'shopglut' ),
							'above_cart'   => __( 'Above the button', 'shopglut' ),
							'under_card'   => __( 'Under the button', 'shopglut' ),
						),
						$if( 'show_loop' )
					),
					self::select( 'loop_display', __( 'Show it on cards as', 'shopglut' ), 'name', $show, $if( 'show_loop' ) ),
					self::field( 'switcher', 'loop_link', __( 'Link the brand on cards to its page', 'shopglut' ), 0, $if( 'show_loop' ) ),
				),
			),
			'brand_page'   => array(
				'title'  => __( 'Brand pages', 'shopglut' ),
				'icon'   => 'dashicons-store',
				'fields' => array(
					self::field( 'switcher', 'archive_header', __( 'Show banner, logo and website on brand pages', 'shopglut' ), 1 ),
					self::select( 'header_position', __( 'Place of the banner and logo', 'shopglut' ), 'before', $places, $if( 'archive_header' ) ),
					self::select( 'desc_position', __( 'Place of the description', 'shopglut' ), 'before', $places ),
					self::field( 'text', 'url_text', __( 'Website link text', 'shopglut' ), '', array( 'desc' => __( 'Empty: "Brand website".', 'shopglut' ) ) ),
					self::field( 'switcher', 'url_new_tab', __( 'Open brand websites in a new tab', 'shopglut' ), 1 ),
				),
			),
			'brand_logos'  => array(
				'title'  => __( 'Logos', 'shopglut' ),
				'icon'   => 'dashicons-format-image',
				'fields' => array(
					self::field( 'number', 'logo_height', __( 'Logo height on product pages (px)', 'shopglut' ), 40 ),
					self::field( 'number', 'logo_width', __( 'Logo width (px, 0 = automatic)', 'shopglut' ), 0 ),
					self::select( 'logo_fit', __( 'How a logo fills that size', 'shopglut' ), 'contain', array( 'contain' => __( 'Fit inside', 'shopglut' ), 'cover' => __( 'Cover and crop', 'shopglut' ), 'fill' => __( 'Stretch', 'shopglut' ), 'none' => __( 'Original size, cropped', 'shopglut' ) ) ),
					self::select( 'logo_align', __( 'Alignment on product pages', 'shopglut' ), 'left', array( 'left' => __( 'Start', 'shopglut' ), 'center' => __( 'Center', 'shopglut' ), 'right' => __( 'End', 'shopglut' ) ) ),
					self::field( 'text', 'default_logo', __( 'Picture address for brands without a logo', 'shopglut' ) ),
					self::field( 'switcher', 'grayscale', __( 'Grey logos, in color on hover', 'shopglut' ), 0 ),
				),
			),
			'brand_lists'  => array(
				'title'  => __( 'Carousels', 'shopglut' ),
				'icon'   => 'dashicons-images-alt2',
				'fields' => array(
					self::field( 'number', 'car_autoplay', __( 'Move by themselves every … seconds (0 = off)', 'shopglut' ), 0 ),
					self::field( 'switcher', 'car_pause', __( 'Stop while the visitor is on it', 'shopglut' ), 1 ),
					self::field( 'switcher', 'car_arrows', __( 'Arrows', 'shopglut' ), 1 ),
					self::field( 'switcher', 'car_dots', __( 'Dots', 'shopglut' ), 0 ),
					self::field( 'number', 'car_scroll', __( 'Brands or products per step (0 = a full row)', 'shopglut' ), 0 ),
					self::field( 'switcher', 'car_loop', __( 'Start again after the last one', 'shopglut' ), 1 ),
					self::field( 'number', 'car_speed', __( 'Change speed (ms)', 'shopglut' ), 500 ),
					self::select( 'car_effect', __( 'Effect', 'shopglut' ), 'slide', array( 'slide' => __( 'Slide', 'shopglut' ), 'fade' => __( 'Fade', 'shopglut' ) ) ),
					self::select( 'car_easing', __( 'Easing of the slide', 'shopglut' ), 'ease', array( 'ease' => 'Ease', 'linear' => 'Linear', 'ease-in' => 'Ease in', 'ease-out' => 'Ease out', 'ease-in-out' => 'Ease in-out' ) ),
					self::field( 'switcher', 'car_rtl', __( 'Right to left', 'shopglut' ), 0 ),
				),
			),
			'brand_css'    => array(
				'title'  => __( 'Custom CSS', 'shopglut' ),
				'icon'   => 'dashicons-editor-code',
				'fields' => array( self::field( 'textarea', 'custom_css', __( 'Extra CSS for brands', 'shopglut' ) ) ),
			),
		);
		if ( ! $n ) {
			$out['brand_style'] = array(
				'title'  => __( 'Page design style', 'shopglut' ),
				'icon'   => 'dashicons-art',
				'fields' => array(
					self::select(
						ShopGlut_Module_Designs::KEY,
						__( 'Style on ShopGlut page designs', 'shopglut' ),
						'',
						array( '' => __( 'The module’s own look', 'shopglut' ) ) + ShopGlut_Module_Designs::designs( 'brands' ),
						array( 'desc' => __( 'Only with this template. Each page design can choose another one in its editor.', 'shopglut' ) )
					),
				),
			);
		}
		/**
		 * Options shared by all Brands templates. ShopGlut Pro adds its own.
		 *
		 * @param array $groups Section ID => title, icon, fields.
		 * @param int   $n      Template number, 0 for the theme look.
		 */
		return (array) apply_filters( 'shopglut_brands_design_fields', $out, $n );
	}

	/** One field. */
	private static function field( $type, $id, $title, $default = '', $extra = array() ) {
		return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
	}

	private static function select( $id, $title, $default, $options, $extra = array() ) {
		return self::field( 'select', $id, $title, $default, array( 'options' => $options ) + $extra );
	}
}
