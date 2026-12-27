<?php
/**
 * Variation Swatches: color, image, button, radio and bicolor swatches for variation attributes.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Product_Swatches class.
 */
class ShopGlut_Module_Product_Swatches extends ShopGlut_Module {

	/**
	 * Module ID.
	 *
	 * @return string
	 */
	public function id() {
		return 'product-swatches';
	}

	/**
	 * Module info.
	 *
	 * @return array
	 */
	public function info() {
		return array(
			'title'        => __( 'Variation Swatches', 'shopglut' ),
			'description'  => __( 'Replace variation dropdowns with color, image, label and radio swatches.', 'shopglut' ),
			'icon'         => 'faPalette',
			'category'     => 'product',
			'order'        => 60,
			'layouts'      => true,
			'layout_label' => __( 'Swatch style', 'shopglut' ),
			'layouts_label' => __( 'Swatch styles', 'shopglut' ),
			'features'     => array(
				__( '9 free swatch templates', 'shopglut' ),
				__( 'Color, image, button, radio and dropdown swatches, with tooltips', 'shopglut' ),
				__( 'A template and its own appearance for each attribute', 'shopglut' ),
				__( 'Unavailable and out of stock styles, address bar and auto select options', 'shopglut' ),
				__( 'Colors and images filled in for you, shortcode, block and REST API', 'shopglut' ),
			),
			'pro_features' => array(
				__( '41 more swatch templates (9 and 11 – 50)', 'shopglut' ),
				__( 'Swatches and add to cart on shop and archive cards', 'shopglut' ),
				__( 'Dual and multi colour swatches, own tooltip text and picture', 'shopglut' ),
				__( 'Show more, slider and accordion layouts, groups, stock left, extra fees', 'shopglut' ),
				__( 'Cart swatches, swatch filter, bulk terms, import and export', 'shopglut' ),
			),
			'pro_details'  => array(
				array(
					'title' => __( 'Templates and looks', 'shopglut' ),
					'text'  => __( 'Make colour, image and label choices match your brand.', 'shopglut' ),
					'items' => array(
						__( '41 more swatch templates (9 and 11 – 50)', 'shopglut' ),
						__( 'Two-color and multi-color swatches', 'shopglut' ),
						__( 'Your own tooltip text and picture for each value', 'shopglut' ),
					),
				),
				array(
					'title' => __( 'Layouts on the product page', 'shopglut' ),
					'text'  => __( 'Keep long option lists tidy and help shoppers choose faster.', 'shopglut' ),
					'items' => array(
						__( '“+N more”, side scroll, up-down scroll, slider, accordion and dropdown of swatches', 'shopglut' ),
						__( 'One chosen attribute shown larger', 'shopglut' ),
						__( 'Values shown in named groups', 'shopglut' ),
						__( 'A description above each attribute’s swatches', 'shopglut' ),
						__( 'The product photo changes from one attribute, on click or hover', 'shopglut' ),
						__( 'Stock left on swatches, in your own colors', 'shopglut' ),
						__( 'Out-of-stock marks for products with many variations', 'shopglut' ),
						__( 'A button that copies a link to the chosen variation', 'shopglut' ),
					),
				),
				array(
					'title' => __( 'Shop and archive cards', 'shopglut' ),
					'text'  => __( 'Let shoppers pick an option and add to cart without opening the product.', 'shopglut' ),
					'items' => array(
						__( 'Swatches on shop, category, tag and search cards', 'shopglut' ),
						__( 'Position, alignment, size, shape and attribute name', 'shopglut' ),
						__( 'All attributes, the first one or chosen ones, also per category', 'shopglut' ),
						__( 'A limit with “+N more”', 'shopglut' ),
						__( 'Card photo and price follow the choice, on click or hover', 'shopglut' ),
						__( 'Add to cart from the card with your own button text, and Buy now', 'shopglut' ),
						__( 'The choice is carried to the product page, and default values can be preselected', 'shopglut' ),
						__( 'Show always, on hover, over the image or in a popup, with tooltips', 'shopglut' ),
						__( '[shopglut_card_swatches] shortcode', 'shopglut' ),
					),
				),
				array(
					'title' => __( 'Cart, filters and tools', 'shopglut' ),
					'text'  => __( 'Carry the chosen swatches through the cart and save time managing terms.', 'shopglut' ),
					'items' => array(
						__( 'Swatches beside cart items (classic cart, checkout and mini cart)', 'shopglut' ),
						__( 'An extra fee for a value, added in the cart', 'shopglut' ),
						__( 'Swatches in the attribute filter widget and a [shopglut_swatch_filter] shortcode', 'shopglut' ),
						__( 'Add many values with their colors at once', 'shopglut' ),
						__( 'Export and import attributes, values and swatches as CSV', 'shopglut' ),
						__( 'A developer filter to choose which cards show swatches', 'shopglut' ),
					),
				),
			),
		);
	}

	/**
	 * Templates.
	 *
	 * @return array
	 */
	public function templates() {
		$templates = $this->numbered_templates( 50, 10, $this->url . 'images/product-swatches-%s.jpg' );
		// Image with name is a Pro look.
		$templates['template9']['pro'] = true;
		return $this->named_templates(
			$templates,
			array(
				1  => array( __( 'Dropdown', 'shopglut' ), '' ),
				2  => array( __( 'Buttons', 'shopglut' ), '' ),
				3  => array( __( 'Round color', 'shopglut' ), '' ),
				4  => array( __( 'Square color', 'shopglut' ), '' ),
				5  => array( __( 'Image thumbnail', 'shopglut' ), '' ),
				6  => array( __( 'Pill label', 'shopglut' ), '' ),
				7  => array( __( 'Radio list', 'shopglut' ), '' ),
				8  => array( __( 'Color with name', 'shopglut' ), '' ),
				9  => array( __( 'Image with name', 'shopglut' ), '' ),
				10 => array( __( 'Underline', 'shopglut' ), '' ),
				11 => array( __( 'Soft pills', 'shopglut' ), '' ),
				12 => array( __( 'Solid select', 'shopglut' ), '' ),
				13 => array( __( 'Accent outline', 'shopglut' ), '' ),
				14 => array( __( 'Raised keys', 'shopglut' ), '' ),
				15 => array( __( 'Segmented bar', 'shopglut' ), '' ),
				16 => array( __( 'Ticked chips', 'shopglut' ), '' ),
				17 => array( __( 'Ringed colors', 'shopglut' ), '' ),
				18 => array( __( 'Ticked colors', 'shopglut' ), '' ),
				19 => array( __( 'Color tiles', 'shopglut' ), '' ),
				20 => array( __( 'Small dots', 'shopglut' ), '' ),
				21 => array( __( 'Color bars', 'shopglut' ), '' ),
				22 => array( __( 'Diamonds', 'shopglut' ), '' ),
				23 => array( __( 'Framed photos', 'shopglut' ), '' ),
				24 => array( __( 'Round photos', 'shopglut' ), '' ),
				25 => array( __( 'Photo cards', 'shopglut' ), '' ),
				26 => array( __( 'Photo list', 'shopglut' ), '' ),
				27 => array( __( 'Color list', 'shopglut' ), '' ),
				28 => array( __( 'Radio cards', 'shopglut' ), '' ),
				29 => array( __( 'Bold underline', 'shopglut' ), '' ),
				30 => array( __( 'Night chips', 'shopglut' ), '' ),
				31 => array( __( 'Gradient pills', 'shopglut' ), '' ),
				32 => array( __( 'Corner tick', 'shopglut' ), '' ),
				33 => array( __( 'Folder tabs', 'shopglut' ), '' ),
				34 => array( __( 'Slash text', 'shopglut' ), '' ),
				35 => array( __( 'Overlap circles', 'shopglut' ), '' ),
				36 => array( __( 'Glow colors', 'shopglut' ), '' ),
				37 => array( __( 'Gallery photos', 'shopglut' ), '' ),
				38 => array( __( 'Photo labels', 'shopglut' ), '' ),
				39 => array( __( 'Check rows', 'shopglut' ), '' ),
				40 => array( __( 'Neon outline', 'shopglut' ), '' ),
				41 => array( __( 'Photo chips', 'shopglut' ), '' ),
				42 => array( __( 'Glossy pebbles', 'shopglut' ), '' ),
				43 => array( __( 'Ribbon select', 'shopglut' ), '' ),
				44 => array( __( 'Ring dots', 'shopglut' ), '' ),
				45 => array( __( 'Size boxes', 'shopglut' ), '' ),
				46 => array( __( 'Highlighter', 'shopglut' ), '' ),
				47 => array( __( 'Ring photos', 'shopglut' ), '' ),
				48 => array( __( 'Stamp circles', 'shopglut' ), '' ),
				49 => array( __( 'Radio pills', 'shopglut' ), '' ),
				50 => array( __( 'Frosted chips', 'shopglut' ), '' ),
			)
		);
	}

	/**
	 * Layout options.
	 *
	 * @param string $template Template ID.
	 * @param array  $layout   Layout row.
	 * @return array
	 */
	public function layout_sections( $template, $layout ) {
		$sections = $this->template_sections( $template, $layout );

		// The template a style is built on (an added look names the one it builds on).
		$n      = (int) preg_replace( '/\D/', '', $template );
		$number = $n;
		if ( $n > 10 ) {
			$variant = apply_filters( 'shopglut_swatch_variant', null, (string) $template );
			$n       = is_array( $variant ) && ! empty( $variant['base'] ) ? (int) $variant['base'] : $n;
		}
		// Pictures only (template 5): label colours, text size and per-value colours do not apply to them.
		$drop = 5 === $n ? array( 'background', 'text_color', 'hover_background', 'hover_text', 'selected_background', 'selected_text', 'font_size', 'per_term_styling' ) : array();
		// Options a look has no place for: its rows have no border, its shape is its idea, and so on.
		$line   = array( 'size', 'shape', 'background', 'border_color' );
		$fixed  = array(
			7  => array( 'shape', 'background' ),
			10 => $line,
			15 => array( 'gap', 'background', 'border_width', 'hover_border' ),
			27 => array( 'shape' ),
			28 => array( 'shape' ),
			29 => array_merge( $line, array( 'gap' ) ),
			33 => array( 'shape' ),
			34 => array( 'gap', 'shape', 'background', 'border_color', 'border_width', 'hover_border' ),
			35 => array( 'gap' ),
			38 => array( 'shape' ),
			39 => array( 'shape' ),
			41 => array( 'shape' ),
			46 => array( 'size', 'shape', 'background', 'border_color', 'border_width', 'hover_border' ),
			49 => array( 'shape' ),
		);
		$drop   = array_merge( $drop, $fixed[ $number ] ?? array() );

		// Per-value colours only for the attribute the style is for.
		$labels = null;
		$only   = array_values( array_filter( (array) ( $layout['settings']['display']['attributes'] ?? array() ) ) );
		if ( $only && function_exists( 'wc_attribute_label' ) ) {
			$labels = array_map( 'wc_attribute_label', $only );
		}
		return $this->prune_fields( $sections, $drop, $labels );
	}

	/**
	 * Leave out fields that do not apply to a style, and the per-value colours of other attributes.
	 *
	 * @param array         $items  Sections or fields.
	 * @param string[]      $drop   Field IDs to leave out.
	 * @param string[]|null $labels Attribute names whose values are kept (null: all).
	 * @return array
	 */
	private function prune_fields( $items, $drop, $labels ) {
		$out = array();
		foreach ( $items as $key => $item ) {
			if ( ! is_array( $item ) ) {
				$out[ $key ] = $item;
				continue;
			}
			if ( isset( $item['id'] ) && in_array( $item['id'], $drop, true ) ) {
				continue;
			}
			if ( null !== $labels && isset( $item['accordions'] ) ) {
				$item['accordions'] = array_values(
					array_filter(
						$item['accordions'],
						static function ( $accordion ) use ( $labels ) {
							return in_array( $accordion['title'] ?? '', $labels, true );
						}
					)
				);
				if ( ! $item['accordions'] ) {
					continue;
				}
			}
			$out[ $key ] = $this->prune_fields( $item, $drop, $labels );
		}
		return $out;
	}

	/**
	 * Front end: swatches instead of variation dropdowns; the Attributes tab in the admin.
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once $this->dir . 'frontend/class-shopglut-swatches.php';
		require_once $this->dir . 'admin/class-shopglut-swatches-admin.php';
		new ShopGlut_Swatches( $this->url );
		new ShopGlut_Swatches_Admin();
		require_once $this->dir . 'admin/class-shopglut-swatches-extras.php';
		new ShopGlut_Swatches_Extras();
		if ( is_admin() ) {
			require_once $this->dir . 'admin/class-shopglut-swatches-attributes.php';
			new ShopGlut_Swatches_Attributes( $this );
		}
	}

	/**
	 * Store-wide settings.
	 *
	 * @return array
	 */
	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	/**
	 * Whether a style applies to an attribute.
	 *
	 * @param array $layout  Layout.
	 * @param array $context taxonomy.
	 * @return bool
	 */
	public function layout_matches( $layout, $context ) {
		$only = (array) ( $layout['settings']['display']['attributes'] ?? array() );
		return ! $only || in_array( (string) ( $context['taxonomy'] ?? '' ), $only, true );
	}
}

return 'ShopGlut_Module_Product_Swatches';
