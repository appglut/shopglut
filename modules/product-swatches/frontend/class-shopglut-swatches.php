<?php
/**
 * Variation Swatches front end, and the swatch fields of attribute terms.
 *
 * Single product pages: the dropdown of each variation attribute is replaced by swatches. They follow
 * the swatch style (layout) that matches the attribute; without one, the attribute's type and the
 * module's settings. The original <select> stays (hidden) so WooCommerce's variation script keeps
 * working; the swatch script only changes its value.
 *
 * config() decides how one attribute looks, group() draws it. ShopGlut Pro changes both with the
 * shopglut_swatch_* filters and draws shop cards with items().
 *
 * Term data (color, image, short label) is edited in ShopGlut_Swatches_Admin.
 *
 * Templates: 1 dropdown (styled select), 2 buttons, 3 round color, 4 square color, 5 image,
 * 6 pill label, 7 radio list, 8 color + label, 9 image + label, 10 underline.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Swatches class.
 */
class ShopGlut_Swatches {

	const META_COLOR = 'shopglut_swatch_color';
	const META_IMAGE = 'shopglut_swatch_image';
	const META_LABEL = 'shopglut_swatch_label';

	/** Kind of each base template. */
	/** Shape and size each of templates 3 to 10 starts with (the editor's fields start with the same). */
	const DESIGNS = array(
		3  => array( 'circle', 32 ),
		4  => array( 'rounded', 34 ),
		5  => array( 'rounded', 56 ),
		6  => array( 'pill', 36 ),
		7  => array( 'square', 18 ),
		8  => array( 'circle', 22 ),
		9  => array( 'rounded', 44 ),
		10 => array( 'square', 34 ),
	);

	const KINDS = array( 1 => 'dropdown', 2 => 'button', 3 => 'color', 4 => 'color', 5 => 'image', 6 => 'button', 7 => 'radio', 8 => 'color-label', 9 => 'image-label', 10 => 'underline' );

	/**
	 * Module URL.
	 *
	 * @var string
	 */
	private $url;

	/**
	 * Styles printed on this page (key => CSS).
	 *
	 * @var array
	 */
	private $css = array();

	/**
	 * Whether any swatch was drawn on this page.
	 *
	 * @var bool
	 */
	private $used = false;

	/**
	 * The running instance.
	 *
	 * @var ShopGlut_Swatches|null
	 */
	private static $instance = null;

	/**
	 * Constructor.
	 *
	 * @param string $url Module URL.
	 */
	public function __construct( $url ) {
		$this->url      = $url;
		self::$instance = $this;
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( $this, 'swatches' ), 20, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register' ), 30 );
		// The popup's product arrives later, so its pages need the swatch files too.
		add_action( 'shopglut_quick_view_assets', array( $this, 'enqueue' ) );
		add_action( 'wp_footer', array( $this, 'print_css' ), 5 );
		add_filter( 'woocommerce_ajax_variation_threshold', array( $this, 'threshold' ), 20 );
		add_filter( 'woocommerce_attribute', array( $this, 'additional_info' ), 20, 3 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'simple_product' ), 25 );
		add_shortcode( 'shopglut_swatches', array( $this, 'shortcode' ) );
		add_action( 'init', array( $this, 'block' ) );
	}

	/**
	 * The running front end.
	 *
	 * @return ShopGlut_Swatches|null
	 */
	public static function instance() {
		return self::$instance;
	}

	/**
	 * A store-wide setting.
	 *
	 * @param string $key     Setting.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	public static function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'product-swatches', $key, $default );
	}

	/* ---------------------------------------------------------------------
	 * Data
	 * ------------------------------------------------------------------- */

	/**
	 * CSS color names the browser understands (used when a color term has no color set).
	 *
	 * @var string[]
	 */
	const NAMED = array( 'black', 'white', 'red', 'green', 'blue', 'yellow', 'orange', 'purple', 'pink', 'brown', 'gray', 'grey', 'silver', 'gold', 'navy', 'teal', 'maroon', 'olive', 'lime', 'aqua', 'cyan', 'magenta', 'beige', 'ivory', 'khaki', 'coral', 'salmon', 'tan', 'violet', 'indigo', 'turquoise', 'lavender', 'mint', 'plum', 'orchid', 'crimson', 'chocolate', 'tomato', 'skyblue', 'royalblue', 'darkgreen', 'darkblue', 'darkred' );

	/**
	 * More color names, with the color of each.
	 *
	 * @var string[]
	 */
	const COLOR_NAMES = array(
		'mint'        => '#98ff98',
		'burgundy'    => '#800020',
		'wine'        => '#722f37',
		'charcoal'    => '#36454f',
		'offwhite'    => '#faf9f6',
		'cream'       => '#fffdd0',
		'sand'        => '#c2b280',
		'camel'       => '#c19a6b',
		'taupe'       => '#483c32',
		'mustard'     => '#e1ad01',
		'rust'        => '#b7410e',
		'peach'       => '#ffcba4',
		'blush'       => '#de5d83',
		'rose'        => '#ff66cc',
		'lilac'       => '#c8a2c8',
		'mauve'       => '#e0b0ff',
		'emerald'     => '#50c878',
		'sage'        => '#9caf88',
		'forest'      => '#228b22',
		'forestgreen' => '#228b22',
		'olivegreen'  => '#808000',
		'lightgreen'  => '#90ee90',
		'lightblue'   => '#add8e6',
		'babyblue'    => '#89cff0',
		'sky'         => '#87ceeb',
		'denim'       => '#1560bd',
		'cobalt'      => '#0047ab',
		'aquamarine'  => '#7fffd4',
		'lightgray'   => '#d3d3d3',
		'lightgrey'   => '#d3d3d3',
		'darkgray'    => '#a9a9a9',
		'darkgrey'    => '#a9a9a9',
		'bronze'      => '#cd7f32',
		'copper'      => '#b87333',
		'rosegold'    => '#b76e79',
		'champagne'   => '#f7e7ce',
		'nude'        => '#e3bc9a',
		'mocha'       => '#967969',
		'coffee'      => '#6f4e37',
	);

	/**
	 * Swatch data of a term.
	 *
	 * @param WP_Term $term Term.
	 * @return array color, image, label
	 */
	public static function term_data( $term ) {
		if ( ! $term instanceof WP_Term ) {
			return array(
				'color' => '',
				'image' => '',
				'label' => '',
			);
		}
		$color = (string) get_term_meta( $term->term_id, self::META_COLOR, true );
		if ( ! $color ) {
			$color = self::name_color( $term->slug );
		}
		$image = (int) get_term_meta( $term->term_id, self::META_IMAGE, true );
		return array(
			'color' => $color,
			'image' => $image ? self::image_url( $image ) : '',
			'label' => (string) get_term_meta( $term->term_id, self::META_LABEL, true ),
		);
	}

	/**
	 * The color a name stands for ('' when we do not know it). Nothing is looked up online.
	 *
	 * @param string $name Term name or slug.
	 * @return string CSS color.
	 */
	public static function name_color( $name ) {
		$slug = strtolower( preg_replace( '/[^a-z]/i', '', (string) $name ) );
		if ( in_array( $slug, self::NAMED, true ) ) {
			return $slug;
		}
		return self::COLOR_NAMES[ $slug ] ?? '';
	}

	/**
	 * A swatch image in the chosen size.
	 *
	 * @param int $id Attachment.
	 * @return string
	 */
	public static function image_url( $id ) {
		return (string) wp_get_attachment_image_url( $id, sanitize_key( (string) self::opt( 'image_size', 'woocommerce_gallery_thumbnail' ) ) );
	}

	/**
	 * The first variation image of each choice of an attribute.
	 *
	 * @param WC_Product $product   Variable product.
	 * @param string     $attribute Attribute name as WooCommerce gives it.
	 * @return array value => attachment ID (choices without an own image are left out).
	 */
	public static function variation_images( $product, $attribute ) {
		static $cache = array();
		$key = $product->get_id() . '|' . $attribute;
		if ( isset( $cache[ $key ] ) ) {
			return $cache[ $key ];
		}
		$out = array();
		if ( $product->is_type( 'variable' ) ) {
			$meta     = 'attribute_' . sanitize_title( $attribute );
			$children = $product->get_children();
			update_meta_cache( 'post', $children );
			foreach ( $children as $id ) {
				$value = (string) get_post_meta( $id, $meta, true );
				$image = (int) get_post_meta( $id, '_thumbnail_id', true );
				if ( '' !== $value && $image && ! isset( $out[ $value ] ) && 'publish' === get_post_status( $id ) ) {
					$out[ $value ] = $image;
				}
			}
		}
		$cache[ $key ] = $out;
		return $out;
	}

	/**
	 * Settings box of a layout.
	 *
	 * @param array $layout Layout.
	 * @return array
	 */
	public static function box( $layout ) {
		$key = 'shopg_product_swatches_settings_' . shopglut_sanitize_template( $layout['template'] );
		return isset( $layout['settings'][ $key ] ) && is_array( $layout['settings'][ $key ] ) ? $layout['settings'][ $key ] : array();
	}

	/**
	 * A value from a settings fieldset.
	 *
	 * @param array  $box     Box.
	 * @param string $group   Fieldset ID ('' for top level).
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	private static function v( $box, $group, $key, $default ) {
		$src   = ( $group && isset( $box[ $group ] ) && is_array( $box[ $group ] ) ) ? $box[ $group ] : $box;
		$value = array_key_exists( $key, $src ) ? $src[ $key ] : self::find( $box, $key );
		if ( '' === $value || null === $value ) {
			return $default;
		}
		return ( is_array( $value ) && isset( $value[ $key ] ) ) ? $value[ $key ] : $value;
	}

	/**
	 * Find a key at any depth (settings files nest fieldsets inside tabs).
	 *
	 * @param array  $arr Values.
	 * @param string $key Key.
	 * @return mixed|null
	 */
	private static function find( $arr, $key ) {
		foreach ( $arr as $k => $v ) {
			if ( $k === $key ) {
				return $v;
			}
			if ( is_array( $v ) && 'per_term_styling' !== $k ) {
				$found = self::find( $v, $key );
				if ( null !== $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/* ---------------------------------------------------------------------
	 * Front end
	 * ------------------------------------------------------------------- */

	/**
	 * Replace a variation dropdown with swatches.
	 *
	 * @param string $html Dropdown HTML.
	 * @param array  $args Arguments of wc_dropdown_variation_attribute_options().
	 * @return string
	 */
	public function swatches( $html, $args ) {
		$attribute = isset( $args['attribute'] ) ? (string) $args['attribute'] : '';
		$product   = isset( $args['product'] ) ? $args['product'] : null;
		if ( ! $attribute || ! $product instanceof WC_Product || ShopGlut_Design_Modules::hidden( 'product-swatches' ) ) {
			return $html;
		}
		$config = $this->config( $attribute, $product, 'single' );
		if ( ! $config ) {
			return $html;
		}
		$options  = isset( $args['options'] ) ? (array) $args['options'] : array();
		$selected = isset( $args['selected'] ) ? (string) $args['selected'] : '';
		return $this->group( $config, $attribute, $product, $options, $selected, $html );
	}

	/**
	 * Whether swatches are switched off for a product.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function off_for( $product ) {
		return 'yes' === $product->get_meta( '_shopglut_swatches_off' );
	}

	/**
	 * The swatch type of an attribute: color, image, button, radio, or '' for a plain dropdown.
	 *
	 * @param string $attribute Attribute name.
	 * @return string
	 */
	public static function attribute_type( $attribute ) {
		if ( ! taxonomy_exists( $attribute ) ) {
			return '';
		}
		$taxonomy = wc_get_attribute( wc_attribute_taxonomy_id_by_name( $attribute ) );
		$type     = $taxonomy ? (string) $taxonomy->type : '';
		// WooCommerce's own visual attributes hold colors and images.
		$type = 'wc-visual' === $type ? 'color' : $type;
		return in_array( $type, array( 'color', 'image', 'button', 'radio' ), true ) ? $type : '';
	}

	/**
	 * How the swatches of an attribute are drawn, or null for WooCommerce's dropdown.
	 *
	 * @param string     $attribute Attribute name.
	 * @param WC_Product $product   Product.
	 * @param string     $context   single | archive | other.
	 * @return array|null
	 */
	public function config( $attribute, $product, $context = 'single' ) {
		$config = null;
		if ( ! self::off_for( $product ) ) {
			$layout = shopglut_get_active_layout( 'product-swatches', array( 'taxonomy' => $attribute ) );
			// A product page design can name the swatch layout of all its attributes.
			$own = ShopGlut_Layouts::get( (int) ShopGlut_Design_Modules::value( 'product-swatches', 'o_layout' ) );
			if ( $own && 'product-swatches' === $own['module'] && 'active' === $own['status'] ) {
				$layout = $own;
			}
			$config = $layout ? $this->style_config( $layout ) : $this->auto_config( $attribute, $product );
		}
		/**
		 * How the swatches of one attribute are drawn. Null keeps the dropdown.
		 *
		 * @param array|null $config    Configuration.
		 * @param string     $attribute Attribute name.
		 * @param WC_Product $product   Product.
		 * @param string     $context   single | archive | other.
		 */
		$config = apply_filters( 'shopglut_swatch_config', $config, $attribute, $product, $context );
		if ( ! is_array( $config ) ) {
			return null;
		}
		return $config;
	}

	/**
	 * Configuration from a swatch style.
	 *
	 * @param array $layout Layout.
	 * @return array|null
	 */
	public function style_config( $layout ) {
		$box = self::box( $layout );
		$n       = (int) preg_replace( '/\D/', '', $layout['template'] );
		$variant = null;
		if ( $n > 10 ) {
			/**
			 * Swatch look of a template added by an extension, built on one of the swatch templates.
			 *
			 * @param array|null $variant  base (2-10), class, style (CSS address), defaults.
			 * @param string     $template Template ID.
			 */
			$variant = apply_filters( 'shopglut_swatch_variant', null, (string) $layout['template'] );
			$variant = is_array( $variant ) && ! empty( $variant['base'] ) ? $variant : null;
		}
		$n = $variant ? (int) $variant['base'] : ( $n >= 1 && $n <= 10 ? $n : 2 );
		// Image with name (9) is a Pro look: without Pro the style draws as the image thumbnail.
		if ( 9 === $n && ! $variant && ! shopglut_is_pro() ) {
			$n = 5;
		}
		// Saved by an older version: the dropdown template with its dropdown switched off shows buttons.
		if ( 1 === $n && ! self::v( $box, 'product-swatches-settings', 'show_dropdown', true ) ) {
			$n = 2;
		}
		return array(
			'auto'          => false,
			'layout'        => $layout,
			'box'           => $box,
			'n'             => $n,
			'kind'          => self::KINDS[ $n ],
			'variant'       => $variant,
			'tooltip'       => (bool) self::v( $box, 'swatch_behavior', 'tooltip', true ),
			'show_selected' => (bool) self::v( $box, 'swatch_behavior', 'show_selected', true ),
			'unavailable'   => sanitize_key( (string) self::v( $box, 'swatch_behavior', 'unavailable', 'cross' ) ),
			'deselect'      => (bool) self::v( $box, 'swatch_behavior', 'deselect', true ),
			// Layout options of the style's appearance.
			'own_per_row'   => absint( self::v( $box, 'swatch_style', 'per_row', 0 ) ),
			'own_align'     => sanitize_key( (string) self::v( $box, 'swatch_style', 'align', '' ) ),
			'own_ratio'     => sanitize_text_field( (string) self::v( $box, 'swatch_style', 'ratio', '' ) ),
			'own_stretch'   => (bool) self::v( $box, 'swatch_style', 'stretch', false ),
			'own_inside'    => (bool) self::v( $box, 'swatch_style', 'name_inside', false ),
		);
	}

	/**
	 * Configuration of an attribute without a swatch style.
	 *
	 * @param string     $attribute Attribute name.
	 * @param WC_Product $product   Product.
	 * @return array|null
	 */
	private function auto_config( $attribute, $product ) {
		$kind = self::opt( 'without_style', true ) ? self::attribute_type( $attribute ) : '';
		if ( ! $kind && self::opt( 'auto_image', false ) && $product->is_type( 'variable' ) ) {
			$options = (array) ( $product->get_variation_attributes()[ $attribute ] ?? array() );
			$images  = self::variation_images( $product, $attribute );
			if ( $options && count( array_intersect_key( $images, array_flip( $options ) ) ) === count( $options ) && count( array_unique( $images ) ) > 1 ) {
				$kind = 'image';
			}
		}
		if ( ! $kind && self::opt( 'auto_button', false ) ) {
			$kind = 'button';
		}
		return $kind ? self::kind_config( $kind ) : null;
	}

	/** The template that stands for each swatch type. */
	const KIND_TEMPLATES = array(
		'color'  => 3,
		'image'  => 5,
		'button' => 2,
		'radio'  => 7,
	);

	/**
	 * The ready-made template as adjusted under Templates, or null when it was left as it is.
	 *
	 * @param string $template Template ID.
	 * @return array|null Layout.
	 */
	private static function adjusted_template( $template ) {
		static $all = null;
		if ( null === $all ) {
			$all = ShopGlut_Layouts::query( 'product-swatches', array( 'per_page' => 200 ) )['items'];
		}
		foreach ( $all as $layout ) {
			if ( $layout['template'] === $template && ! array_filter( (array) ( $layout['settings']['display']['attributes'] ?? array() ) ) ) {
				return self::box( $layout ) ? $layout : null;
			}
		}
		return null;
	}

	/**
	 * Configuration of a swatch type, for attributes without a template: the type's template when it was
	 * adjusted under Templates, else a plain look.
	 *
	 * @param string $kind color | image | button | radio.
	 * @return array
	 */
	public static function kind_config( $kind ) {
		$kind   = isset( self::KIND_TEMPLATES[ $kind ] ) ? $kind : 'button';
		$n      = self::KIND_TEMPLATES[ $kind ];
		$layout = self::$instance ? self::adjusted_template( 'template' . $n ) : null;
		if ( $layout ) {
			return self::$instance->style_config( $layout );
		}
		// The look options are gone from the settings; what a store saved there before still counts.
		return array(
			'auto'          => true,
			'layout'        => null,
			'box'           => array(),
			'n'             => $n,
			'kind'          => $kind,
			'variant'       => null,
			'tooltip'       => (bool) self::opt( 'tooltip', true ),
			'show_selected' => (bool) self::opt( 'show_selected', true ),
			'unavailable'   => sanitize_key( (string) self::opt( 'unavailable', 'cross' ) ),
			'deselect'      => (bool) self::opt( 'deselect', true ),
		);
	}

	/**
	 * The choices of an attribute: value, name, swatch data and term.
	 *
	 * @param string     $attribute Attribute name.
	 * @param WC_Product $product   Product.
	 * @param array      $options   Values the product offers.
	 * @return array[]
	 */
	public function terms( $attribute, $product, $options ) {
		$out = array();
		if ( taxonomy_exists( $attribute ) ) {
			foreach ( wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) ) as $term ) {
				if ( in_array( $term->slug, $options, true ) ) {
					$out[] = array(
						'value' => $term->slug,
						'name'  => $term->name,
						'data'  => self::term_data( $term ),
						'term'  => $term,
					);
				}
			}
		} else {
			foreach ( $options as $option ) {
				$out[] = array(
					'value' => (string) $option,
					'name'  => (string) $option,
					'data'  => array_merge( self::term_data( null ), array( 'color' => self::name_color( $option ) ) ),
					'term'  => null,
				);
			}
		}
		/**
		 * Choices of a swatch group.
		 *
		 * @param array      $out       value, name, data (color, image, label), term.
		 * @param string     $attribute Attribute name.
		 * @param WC_Product $product   Product.
		 */
		return (array) apply_filters( 'shopglut_swatch_terms', $out, $attribute, $product );
	}

	/**
	 * The buttons of a swatch group.
	 *
	 * @param array      $config    Configuration.
	 * @param string     $attribute Attribute name.
	 * @param WC_Product $product   Product.
	 * @param array      $terms     Choices from terms().
	 * @param string     $selected  Chosen value.
	 * @param bool       $static    Display only: no buttons.
	 * @return array value => HTML.
	 */
	public function items( $config, $attribute, $product, $terms, $selected = '', $static = false ) {
		$kind      = $config['kind'];
		$visual_of = in_array( $kind, array( 'color', 'image', 'color-label', 'image-label' ), true );
		$tip_image = (bool) self::opt( 'tip_image', false );
		$inside    = ! empty( $config['own_inside'] );
		$per_term  = (array) self::v( $config['box'], '', 'per_term_styling', array() );
		$images    = ( $tip_image || 'image' === $kind || 'image-label' === $kind ) ? self::variation_images( $product, $attribute ) : array();
		$total     = count( $terms );
		$first     = true;
		$out       = array();

		foreach ( array_values( $terms ) as $index => $t ) {
			$value = $t['value'];
			$data  = $t['data'];
			$on    = (string) $selected === (string) $value;
			// An image swatch without a term image shows the variation's own.
			if ( ! $data['image'] && isset( $images[ $value ] ) && ( 'image' === $kind || 'image-label' === $kind ) ) {
				$data['image'] = self::image_url( $images[ $value ] );
			}
			$short = $data['label'] ? $data['label'] : $t['name'];
			$style = '';
			if ( isset( $per_term[ $value ] ) && is_array( $per_term[ $value ] ) ) {
				foreach ( array( 'bg_color' => '--sgs-term-bg', 'text_color' => '--sgs-term-text', 'border_color' => '--sgs-term-border' ) as $k => $var ) {
					$c = (string) ( $per_term[ $value ][ $k ] ?? '' );
					if ( preg_match( '/^#[0-9a-fA-F]{3,8}$/', $c ) ) {
						$style .= $var . ':' . $c . ';';
					}
				}
			}
			$visual = '';
			if ( $visual_of ) {
				$color_first = 'color' === $kind || 'color-label' === $kind;
				$as_color    = $data['color'] ? '<span class="sgs-swatch" style="background:' . esc_attr( $data['color'] ) . '"></span>' : '';
				$as_image    = $data['image'] ? '<img class="sgs-swatch" src="' . esc_url( $data['image'] ) . '" alt="" loading="lazy">' : '';
				// A term image wins over a color; without either the name is shown.
				$visual = $color_first || '' === $as_image ? ( $as_image ? $as_image : $as_color ) : $as_image;
			} elseif ( 'radio' === $kind ) {
				$visual = '<span class="sgs-dot"></span>';
			}
			$show_text = in_array( $kind, array( 'button', 'radio', 'color-label', 'image-label', 'underline' ), true ) || '' === $visual || ( $inside && 'color' === $kind );
			$text      = 'button' === $kind || 'underline' === $kind || ( $inside && 'color' === $kind && '' !== $visual ) ? $short : $t['name'];

			// Color and image swatches say their name; with image tooltips, any swatch that has a picture.
			$tip     = '';
			$picture = '';
			if ( $config['tooltip'] ) {
				if ( $tip_image ) {
					// A wide tooltip needs the larger file.
					$file    = absint( self::opt( 'tip_image_size', 120 ) ) > 300 ? 'woocommerce_single' : 'woocommerce_thumbnail';
					$own     = $t['term'] ? (int) get_term_meta( $t['term']->term_id, self::META_IMAGE, true ) : 0;
					$own     = $images[ $value ] ?? $own;
					$picture = $own ? (string) wp_get_attachment_image_url( $own, $file ) : $data['image'];
				}
				if ( 'color' === $kind || 'image' === $kind || $picture ) {
					$tip = $t['name'];
				}
			}

			$item = array(
				'value'   => $value,
				'name'    => $t['name'],
				'data'    => $data,
				'term'    => $t['term'],
				'classes' => array_filter( array( 'sgs-item', $on ? 'is-on' : '', '' === $visual && in_array( $kind, array( 'color', 'image' ), true ) ? 'is-text' : '' ) ),
				'attrs'   => array(
					'data-value' => $value,
					'data-name'  => $t['name'],
				),
				'style'   => $style,
				'visual'  => $visual,
				'text'    => $show_text ? '<span class="sgs-text">' . esc_html( $text ) . '</span>' : '<span class="screen-reader-text">' . esc_html( $t['name'] ) . '</span>',
				'tip'     => $tip,
				'tip_img' => $picture,
				'after'   => '',
				'index'   => $index,
				'total'   => $total,
			);
			/**
			 * One swatch before it is written out.
			 *
			 * @param array      $item      Parts of the swatch.
			 * @param array      $config    Configuration.
			 * @param string     $attribute Attribute name.
			 * @param WC_Product $product   Product.
			 */
			$item = (array) apply_filters( 'shopglut_swatch_item', $item, $config, $attribute, $product );

			$attrs = '';
			foreach ( (array) $item['attrs'] as $name => $attr ) {
				$attrs .= ' ' . sanitize_key( $name ) . '="' . esc_attr( $attr ) . '"';
			}
			$bubble = '';
			if ( '' !== (string) $item['tip'] || '' !== (string) $item['tip_img'] ) {
				$bubble = '<span class="sgs-tip" role="presentation">' . ( $item['tip_img'] ? '<img src="' . esc_url( $item['tip_img'] ) . '" alt="" loading="lazy">' : '' ) . ( '' !== (string) $item['tip'] ? '<span>' . esc_html( $item['tip'] ) . '</span>' : '' ) . '</span>';
			}
			$inner = $item['visual'] . $item['text'] . $item['after'] . $bubble;
			$class = esc_attr( implode( ' ', (array) $item['classes'] ) );
			$css   = $item['style'] ? ' style="' . esc_attr( $item['style'] ) . '"' : '';
			if ( $static ) {
				$out[ $value ] = '<span class="' . $class . ' sgs-static"' . $attrs . $css . '>' . $inner . '</span>';
				continue;
			}
			// One tab stop per group: the chosen swatch, else the first.
			$tab           = $on || ( $first && '' === (string) $selected ) ? '0' : '-1';
			$first         = false;
			$out[ $value ] = '<button type="button" class="' . $class . '"' . $attrs . $css . ' role="radio" aria-checked="' . ( $on ? 'true' : 'false' ) . '" tabindex="' . $tab . '">' . $inner . '</button>';
		}
		return $out;
	}

	/**
	 * Classes of a swatch group.
	 *
	 * @param array  $config    Configuration.
	 * @param string $attribute Attribute name.
	 * @return string[]
	 */
	public function classes( $config, $attribute ) {
		$id      = $config['layout'] ? (int) $config['layout']['id'] : 0;
		$oos     = sanitize_key( (string) self::opt( 'oos_style', 'blur-cross' ) );
		$classes = array(
			'sgs',
			'sgs-t' . (int) $config['n'],
			$config['variant'] ? sanitize_html_class( $config['variant']['class'] ) : '',
			'sgs-' . $config['kind'],
			$config['auto'] ? 'sgs-auto' : 'sgs-l' . $id,
			'sgs-a-' . sanitize_html_class( sanitize_title( $attribute ) ),
			'sgs-un-' . $config['unavailable'],
			'sgs-oos-' . $oos,
			'sgs-tip-' . sanitize_key( (string) self::opt( 'tip_position', 'top' ) ),
			$config['auto'] && 'tick' === self::opt( 'indicator', '' ) ? 'sgs-tick' : '',
			! empty( $config['own_stretch'] ) ? 'sgs-stretch' : '',
			! empty( $config['own_per_row'] ) ? 'sgs-rows' : '',
			! empty( $config['own_ratio'] ) ? 'sgs-has-ratio' : '',
			self::opt( 'disable_mobile', false ) ? 'sgs-nomobile' : '',
			self::opt( 'preloader', false ) ? 'sgs-preload' : '',
		);
		/**
		 * Classes of a swatch group.
		 *
		 * @param string[] $classes   Classes.
		 * @param array    $config    Configuration.
		 * @param string   $attribute Attribute name.
		 */
		return array_filter( (array) apply_filters( 'shopglut_swatch_classes', $classes, $config, $attribute ) );
	}

	/**
	 * A swatch group around WooCommerce's dropdown.
	 *
	 * @param array      $config    Configuration.
	 * @param string     $attribute Attribute name.
	 * @param WC_Product $product   Product.
	 * @param array      $options   Values the product offers.
	 * @param string     $selected  Chosen value.
	 * @param string     $dropdown  WooCommerce's <select>.
	 * @return string
	 */
	public function group( $config, $attribute, $product, $options, $selected, $dropdown ) {
		$this->enqueue();
		$this->add_css( $config, $attribute );
		$name  = 'attribute_' . sanitize_title( $attribute );
		$label = wc_attribute_label( $attribute, $product );

		if ( 'dropdown' === $config['kind'] ) {
			return '<div class="sgs sgs-t1 sgs-l' . (int) $config['layout']['id'] . '" data-attribute="' . esc_attr( $name ) . '">' . $dropdown . '</div>';
		}
		$terms = $this->terms( $attribute, $product, $options );
		if ( ! $terms ) {
			return $dropdown;
		}
		$items = $this->items( $config, $attribute, $product, $terms, $selected );

		$selected_name = '';
		foreach ( $terms as $t ) {
			if ( (string) $t['value'] === (string) $selected ) {
				$selected_name = $t['name'];
			}
		}
		$head = $config['show_selected'] ? '<div class="sgs-chosen" aria-live="polite"><span class="sgs-chosen-label">' . esc_html( $label . (string) self::opt( 'separator', ':' ) ) . '</span> <span class="sgs-chosen-value">' . esc_html( $selected_name ) . '</span></div>' : '';

		$data = array(
			'data-attribute' => $name,
			'data-deselect'  => $config['deselect'] ? '1' : '0',
			'data-check'     => self::opt( 'check_availability', true ) ? '1' : '0',
			'data-oosclick'  => self::opt( 'oos_clickable', true ) ? '1' : '0',
		);
		/**
		 * Attributes of a swatch group.
		 *
		 * @param array      $data      Attributes.
		 * @param array      $config    Configuration.
		 * @param string     $attribute Attribute name.
		 * @param WC_Product $product   Product.
		 */
		$data  = (array) apply_filters( 'shopglut_swatch_group_attributes', $data, $config, $attribute, $product );
		$attrs = '';
		foreach ( $data as $key => $value ) {
			$attrs .= ' ' . sanitize_key( $key ) . '="' . esc_attr( $value ) . '"';
		}
		$list = '<div class="sgs-items" role="radiogroup" aria-label="' . esc_attr( $label ) . '">' . implode( '', $items ) . '</div>';
		/**
		 * The list of swatches of a group (Pro wraps it in sliders, groups and "+N more").
		 *
		 * @param string     $list    HTML.
		 * @param array      $items   value => HTML.
		 * @param array      $config  Configuration.
		 * @param array      $terms   Choices.
		 * @param WC_Product $product Product.
		 */
		$list = (string) apply_filters( 'shopglut_swatch_list', $list, $items, $config, $terms, $product );

		return '<div class="' . esc_attr( implode( ' ', $this->classes( $config, $attribute ) ) ) . '"' . $attrs . '>'
			. $head . $list . '<div class="sgs-select">' . $dropdown . '</div></div>';
	}

	/**
	 * A swatch group for the admin: the first choice is selected. Page assets and page CSS are left alone.
	 *
	 * @param array      $config      Configuration.
	 * @param string     $attribute   Attribute name.
	 * @param WC_Product $product     Product (an empty one in the admin).
	 * @param array      $terms       Choices from terms().
	 * @param bool       $unavailable Show the last choice as unavailable.
	 * @return array html, css, styles (further style sheets).
	 */
	public function preview( $config, $attribute, $product, $terms, $unavailable = false ) {
		$saved     = array( $this->css, $this->used );
		$this->css = array();
		$this->add_css( $config, $attribute );
		$css = $this->global_css() . implode( '', $this->css ) . (string) self::opt( 'custom_css', '' );

		$classes = array_diff( $this->classes( $config, $attribute ), array( 'sgs-preload', 'sgs-nomobile' ) );
		if ( 'dropdown' === $config['kind'] ) {
			$html = '<div class="sgs sgs-t1 sgs-l' . (int) $config['layout']['id'] . '"><select>';
			foreach ( $terms as $t ) {
				$html .= '<option>' . esc_html( $t['name'] ) . '</option>';
			}
			$html .= '</select></div>';
		} else {
			$selected = $terms ? (string) $terms[0]['value'] : '';
			$items    = $this->items( $config, $attribute, $product, $terms, $selected );
			if ( $unavailable && count( $items ) > 1 ) {
				$last           = array_key_last( $items );
				$items[ $last ] = preg_replace( '/class="sgs-item/', 'class="sgs-item is-unavailable', $items[ $last ], 1 );
			}
			$head = $config['show_selected'] && $terms ? '<div class="sgs-chosen"><span class="sgs-chosen-label">' . esc_html( wc_attribute_label( $attribute ) . (string) self::opt( 'separator', ':' ) ) . '</span> <span class="sgs-chosen-value">' . esc_html( $terms[0]['name'] ) . '</span></div>' : '';
			$html = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">' . $head . '<div class="sgs-items">' . implode( '', $items ) . '</div></div>';
		}
		list( $this->css, $this->used ) = $saved;

		return array(
			'html'   => $html,
			'css'    => wp_strip_all_tags( $css ),
			'styles' => $config['variant'] ? array( $config['variant']['style'] ) : array(),
		);
	}

	/**
	 * Display-only swatches of an attribute (product details, products without variations, shortcode).
	 *
	 * @param WC_Product $product   Product.
	 * @param string     $attribute Attribute name.
	 * @param array      $options   Values.
	 * @param bool       $links     Each swatch opens the product with that choice.
	 * @return string '' when the attribute has no swatches.
	 */
	public function display( $product, $attribute, $options, $links = false ) {
		$config = $this->config( $attribute, $product, 'other' );
		if ( ! $config && self::attribute_type( $attribute ) ) {
			$config = self::kind_config( self::attribute_type( $attribute ) );
		}
		if ( ! $config || 'dropdown' === $config['kind'] ) {
			return '';
		}
		$items = $this->items( $config, $attribute, $product, $this->terms( $attribute, $product, $options ), '', true );
		if ( ! $items ) {
			return '';
		}
		if ( $links ) {
			foreach ( $items as $value => $item ) {
				$url             = add_query_arg( 'attribute_' . sanitize_title( $attribute ), rawurlencode( $value ), $product->get_permalink() );
				$items[ $value ] = '<a class="sgs-link" href="' . esc_url( $url ) . '">' . $item . '</a>';
			}
		}
		$this->enqueue();
		$this->add_css( $config, $attribute );
		return '<div class="' . esc_attr( implode( ' ', $this->classes( $config, $attribute ) ) ) . ' sgs-display"><div class="sgs-items">' . implode( '', $items ) . '</div></div>';
	}

	/**
	 * Values of a product attribute: term slugs, or the typed options.
	 *
	 * @param WC_Product           $product   Product.
	 * @param WC_Product_Attribute $attribute Attribute.
	 * @return string[]
	 */
	private static function values( $product, $attribute ) {
		return $attribute->is_taxonomy()
			? (array) wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'slugs' ) )
			: array_map( 'strval', (array) $attribute->get_options() );
	}

	/**
	 * Swatches in the Additional information tab.
	 *
	 * @param string               $html      Text of the attribute.
	 * @param WC_Product_Attribute $attribute Attribute.
	 * @param array                $values    Printed values.
	 * @return string
	 */
	public function additional_info( $html, $attribute, $values ) {
		global $product;
		if ( ! self::opt( 'additional_info', false ) || ! $product instanceof WC_Product || ! $attribute instanceof WC_Product_Attribute || ! $attribute->is_taxonomy() ) {
			return $html;
		}
		$swatches = $this->display( $product, $attribute->get_name(), self::values( $product, $attribute ) );
		return $swatches ? $swatches : $html;
	}

	/**
	 * Swatches under the summary of products without variations.
	 *
	 * @return void
	 */
	public function simple_product() {
		global $product;
		if ( ! self::opt( 'simple_products', false ) || ! $product instanceof WC_Product || $product->is_type( 'variable' ) || self::off_for( $product ) ) {
			return;
		}
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->get_visible() ) {
				continue;
			}
			$swatches = $this->display( $product, $attribute->get_name(), self::values( $product, $attribute ) );
			if ( $swatches ) {
				echo '<div class="sgs-simple"><span class="sgs-chosen-label">' . esc_html( wc_attribute_label( $attribute->get_name(), $product ) ) . '</span>' . $swatches . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in items().
			}
		}
	}

	/**
	 * [shopglut_swatches id="" attribute=""]: the swatches of a product as links to its page.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$atts    = shortcode_atts(
			array(
				'id'        => 0,
				'attribute' => '',
			),
			$atts,
			'shopglut_swatches'
		);
		$product = wc_get_product( absint( $atts['id'] ) ? absint( $atts['id'] ) : get_the_ID() );
		if ( ! $product || 'publish' !== $product->get_status() || ! $product->is_visible() || post_password_required( $product->get_id() ) ) {
			return '';
		}
		$only = sanitize_title( (string) $atts['attribute'] );
		$out  = '';
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute instanceof WC_Product_Attribute || ( ! $attribute->get_visible() && ! $attribute->get_variation() ) ) {
				continue;
			}
			$slug = sanitize_title( $attribute->get_name() );
			if ( $only && $only !== $slug && 'pa_' . $only !== $slug ) {
				continue;
			}
			$out .= $this->display( $product, $attribute->get_name(), self::values( $product, $attribute ), $product->is_type( 'variable' ) );
		}
		return $out ? '<div class="sgs-shortcode">' . $out . '</div>' : '';
	}

	/**
	 * The "Product swatches" block: the shortcode with a settings panel.
	 *
	 * @return void
	 */
	public function block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script( 'shopglut-swatches-block', $this->url . 'frontend/assets/swatches-block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render' ), SHOPGLUT_VERSION, true );
		register_block_type(
			'shopglut/swatches',
			array(
				'api_version'     => 3,
				'title'           => __( 'Product Swatches', 'shopglut' ),
				'category'        => 'woocommerce',
				'icon'            => 'art',
				'editor_script'   => 'shopglut-swatches-block',
				'attributes'      => array(
					'productId' => array(
						'type'    => 'number',
						'default' => 0,
					),
					'attribute' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'render_callback' => function ( $attributes ) {
					return $this->shortcode(
						array(
							'id'        => $attributes['productId'] ?? 0,
							'attribute' => $attributes['attribute'] ?? '',
						)
					);
				},
			)
		);
	}

	/**
	 * Variations a product page carries before WooCommerce loads them on demand.
	 *
	 * @param int $number WooCommerce's number.
	 * @return int
	 */
	public function threshold( $number ) {
		$own = (int) self::opt( 'ajax_threshold', 0 );
		return $own > 0 ? $own : $number;
	}

	/**
	 * Queue the CSS of one group.
	 *
	 * @param array  $config    Configuration.
	 * @param string $attribute Attribute name.
	 * @return void
	 */
	public function add_css( $config, $attribute ) {
		if ( $config['layout'] ) {
			$id = (int) $config['layout']['id'];
			if ( ! isset( $this->css[ 'l' . $id ] ) ) {
				$this->css[ 'l' . $id ] = $this->layout_css( $config['layout'], $config['box'], $config['n'], $config['variant'] );
				if ( 'dropdown' !== $config['kind'] ) {
					$this->css[ 'l' . $id ] .= $this->label_css( '.variations tr:has(.sgs-l' . $id . ') th.label label', $config );
				}
			}
			if ( $config['variant'] ) {
				wp_enqueue_style( 'shopglut-swatch-looks', $config['variant']['style'], array( 'shopglut-swatches' ), SHOPGLUT_VERSION );
			}
		}
		// Rows, alignment and picture ratio of the style (of the attribute when it has none).
		$vars = '';
		if ( ! empty( $config['own_per_row'] ) ) {
			$vars .= '--sgs-per-row:' . min( 20, absint( $config['own_per_row'] ) ) . ';';
		}
		if ( in_array( $config['own_align'] ?? '', array( 'center', 'right' ), true ) ) {
			$vars .= '--sgs-align:' . ( 'right' === $config['own_align'] ? 'flex-end' : 'center' ) . ';';
		}
		$ratio = array_map( 'absint', explode( '-', (string) ( $config['own_ratio'] ?? '' ) ) );
		if ( 2 === count( $ratio ) && $ratio[0] && $ratio[1] && $ratio[0] !== $ratio[1] ) {
			$vars .= '--sgs-ratio:' . round( $ratio[1] / $ratio[0], 4 ) . ';';
		}
		if ( $vars ) {
			$class = $config['layout'] ? 'sgs-l' . (int) $config['layout']['id'] : 'sgs-a-' . sanitize_html_class( sanitize_title( $attribute ) );

			$this->css[ 'v' . $class ] = '.sgs.' . $class . '.' . $class . '[class]{' . $vars . '}';
		}
	}

	/**
	 * A color setting, or '' when it is not one.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function color( $value ) {
		$value = (string) $value;
		return preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9.,\s%]+\))$/', $value ) ? $value : '';
	}

	/**
	 * CSS of the store-wide settings.
	 *
	 * @return string
	 */
	private function global_css() {
		$all  = '';
		$auto = '';
		$out  = '';
		foreach ( array(
			'cross_color' => '--sgs-cross',
			'tick_color'  => '--sgs-tick',
			'tip_bg'      => '--sgs-tip-bg',
			'tip_color'   => '--sgs-tip-color',
		) as $key => $var ) {
			$color = self::color( self::opt( $key, '' ) );
			$all  .= $color ? $var . ':' . $color . ';' : '';
		}
		$all .= '--sgs-tip-fs:' . max( 10, absint( self::opt( 'tip_font', 12 ) ) ) . 'px;--sgs-tip-width:' . max( 80, absint( self::opt( 'tip_width', 220 ) ) ) . 'px;--sgs-tip-img:' . max( 40, absint( self::opt( 'tip_image_size', 120 ) ) ) . 'px;';
		// Image ratio: set per attribute through --sgs-ratio.
		$out .= '.sgs.sgs-image.sgs-has-ratio .sgs-item:not(.is-text){height:calc(var(--sgs-size) * var(--sgs-ratio,1))}';
		$out .= '.sgs[class]{' . $all . '}';

		foreach ( array(
			'normal_bg'       => '--sgs-bg',
			'normal_text'     => '--sgs-text',
			'normal_border'   => '--sgs-border',
			'hover_bg'        => '--sgs-hover-bg',
			'hover_text'      => '--sgs-hover-text',
			'hover_border'    => '--sgs-hover-border',
			'selected_bg'     => '--sgs-active-bg',
			'selected_text'   => '--sgs-active-text',
			'selected_border' => '--sgs-active',
		) as $key => $var ) {
			$color = self::color( self::opt( $key, '' ) );
			$auto .= $color ? $var . ':' . $color . ';' : '';
		}
		$sizes = array(
			'width'     => '--sgs-size',
			'height'    => '--sgs-h',
			'font_size' => '--sgs-fs',
		);
		foreach ( $sizes as $key => $var ) {
			$number = absint( self::opt( $key, 0 ) );
			$auto  .= $number ? $var . ':' . $number . 'px;' : '';
		}
		$auto .= '--sgs-gap:' . absint( self::opt( 'gap', 8 ) ) . 'px;';
		// Each type has its own best size and shape until the settings name one.
		$defaults = array(
			'color'  => array( 32, '50%' ),
			'image'  => array( 52, '8px' ),
			'button' => array( 38, '6px' ),
			'radio'  => array( 18, '2px' ),
		);
		$radius   = array(
			'circle'  => '50%',
			'rounded' => '8px',
			'square'  => '2px',
			'pill'    => '999px',
		);
		$shape    = (string) self::opt( 'shape', '' );
		foreach ( $defaults as $kind => $d ) {
			$out .= '.sgs.sgs-auto.sgs-' . $kind . '{--sgs-size:' . $d[0] . 'px;--sgs-radius:' . ( $radius[ $shape ] ?? $d[1] ) . '}';
		}
		// Twice the class: the settings win over the per-type values above.
		$out .= '.sgs.sgs-auto.sgs-auto.sgs-auto{' . $auto . ( isset( $radius[ $shape ] ) ? '--sgs-radius:' . $radius[ $shape ] . ';' : '' ) . '}';

		$phone = absint( self::opt( 'mobile_size', 0 ) );
		if ( $phone ) {
			$out .= '@media (max-width:767px){.sgs[class][class][class][class]{--sgs-size:' . $phone . 'px}}';
		}
		return $out;
	}

	/**
	 * Attribute name options of templates 1 and 2.
	 *
	 * @param string $selector Label selector.
	 * @param array  $config   Configuration.
	 * @return string
	 */
	private function label_css( $selector, $config ) {
		if ( 2 !== (int) $config['n'] || $config['variant'] ) {
			return '';
		}
		$box  = $config['box'];
		$css  = '';
		$rows = array(
			'attribute_label_color'         => 'color:%s;',
			'attribute_label_font_size'     => 'font-size:%spx;',
			'attribute_label_font_weight'   => 'font-weight:%s;',
			'attribute_label_margin_bottom' => 'margin-bottom:%spx;',
		);
		foreach ( $rows as $key => $rule ) {
			$value = self::v( $box, 'attribute_label_section', $key, '' );
			$value = 'attribute_label_color' === $key ? self::color( $value ) : ( is_numeric( $value ) ? (string) absint( $value ) : '' );
			$css  .= '' !== $value ? sprintf( $rule, $value ) : '';
		}
		return $css ? $selector . '{' . $css . '}' : '';
	}

	/**
	 * The options of template 1 besides the dropdown's own box: arrow, font, states, label and layout.
	 *
	 * @param string $sel Layout selector.
	 * @param array  $box Settings.
	 * @return string
	 */
	private function dropdown_css( $sel, $box ) {
		$get = static function ( $key ) use ( $box ) {
			$value = self::find( $box, $key );
			return null === $value ? '' : $value;
		};
		$css    = '';
		$select = '';
		$weight = $get( 'swatch_dropdown_font_weight' );
		$select .= in_array( (string) $weight, array( '400', '500', '600', '700' ), true ) ? 'font-weight:' . $weight . ';' : '';
		$line    = $get( 'swatch_dropdown_line_height' );
		$select .= is_numeric( $line ) ? 'line-height:' . ( absint( $line ) / 10 ) . ';' : '';
		$family  = (string) $get( 'swatch_dropdown_font_family' );
		$select .= $family && 'inherit' !== $family && preg_match( '/^[A-Za-z ,"-]+$/', $family ) ? 'font-family:' . $family . ';' : '';
		$pad     = $get( 'swatch_dropdown_padding' );
		if ( is_array( $pad ) && isset( $pad['top'] ) ) {
			$select .= 'padding:' . absint( $pad['top'] ) . 'px ' . ( absint( $pad['right'] ?? 14 ) + 24 ) . 'px ' . absint( $pad['bottom'] ?? 10 ) . 'px ' . absint( $pad['left'] ?? 14 ) . 'px;';
		}
		$width   = $get( 'swatch_dropdown_width' );
		$select .= is_numeric( $width ) ? 'width:' . min( 100, max( 20, absint( $width ) ) ) . '%;' : '';
		$arrow   = self::color( $get( 'swatch_dropdown_arrow_color' ) );
		if ( $arrow ) {
			$size    = max( 6, absint( $get( 'swatch_dropdown_arrow_size' ) ? $get( 'swatch_dropdown_arrow_size' ) : 12 ) );
			$select .= '-webkit-appearance:none;appearance:none;background-image:url("data:image/svg+xml,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 12 8"><path d="M1 1l5 5 5-5" fill="none" stroke="' . $arrow . '" stroke-width="2"/></svg>' ) . '");background-repeat:no-repeat;background-position:right 12px center;background-size:' . $size . 'px;';
		}
		$css  .= $select ? $sel . ' select[class],' . $sel . ' select{' . $select . '}' : '';
		$hover = self::color( $get( 'swatch_dropdown_hover_border_color' ) );
		$css  .= $hover ? $sel . ' select:hover{border-color:' . $hover . '}' : '';
		$shade = array(
			'small'  => 2,
			'medium' => 3,
			'large'  => 4,
		);
		$focus = $shade[ (string) $get( 'swatch_dropdown_focus_shadow' ) ] ?? 0;
		$ring  = self::color( $get( 'swatch_dropdown_focus_border_color' ) );
		$css  .= $focus ? $sel . ' select:focus{box-shadow:0 0 0 ' . $focus . 'px color-mix(in srgb,' . ( $ring ? $ring : '#7c3aed' ) . ' 35%,transparent)}' : '';
		$empty = self::color( $get( 'swatch_dropdown_placeholder_color' ) );
		$css  .= $empty ? $sel . ' option[value=""],' . $sel . ' select:has(option[value=""]:checked){color:' . $empty . '}' : '';
		$bg    = self::color( $get( 'swatch_dropdown_option_hover_bg' ) );
		$fg    = self::color( $get( 'swatch_dropdown_option_hover_color' ) );
		// Browsers draw open dropdown lists themselves; most honour these on the highlighted option.
		$css .= $bg || $fg ? $sel . ' option:hover,' . $sel . ' option:checked{' . ( $bg ? 'background-color:' . $bg . ';' : '' ) . ( $fg ? 'color:' . $fg . ';' : '' ) . '}' : '';

		$row   = '.variations tr:has(' . $sel . ')';
		$align = (string) $get( 'swatch_alignment' );
		$css  .= in_array( $align, array( 'center', 'right' ), true ) ? $sel . '{text-align:' . $align . '}' : '';
		$below = $get( 'swatch_wrapper_margin_bottom' );
		$css  .= is_numeric( $below ) ? $sel . '{margin-bottom:' . absint( $below ) . 'px}' : '';

		// Label position and visibility are store-wide settings now; what a style saved before still counts.
		$position = (string) $get( 'swatch_attribute_label_position' );
		$shown    = self::find( $box, 'show_label' );
		if ( ( null !== $shown && ! $shown ) || 'none' === $position ) {
			$css .= $row . ' th.label{display:none}';
		} elseif ( 'stacked' === $position ) {
			$css .= $row . ',' . $row . ' th,' . $row . ' td{display:block;width:100%;text-align:left}';
		}
		$label  = '';
		$color  = self::color( $get( 'swatch_attribute_label_color' ) );
		$label .= $color ? 'color:' . $color . ';' : '';
		$size   = $get( 'swatch_attribute_label_font_size' );
		$label .= is_numeric( $size ) ? 'font-size:' . absint( $size ) . 'px;' : '';
		$bold   = (string) $get( 'swatch_attribute_label_font_weight' );
		$label .= in_array( $bold, array( '400', '500', '600', '700' ), true ) ? 'font-weight:' . $bold . ';' : '';
		$gap    = $get( 'swatch_attribute_label_margin_bottom' );
		$label .= is_numeric( $gap ) ? 'margin-bottom:' . absint( $gap ) . 'px;' : '';
		$css   .= $label ? $row . ' th.label label{' . $label . '}' : '';
		$text   = trim( (string) $get( 'swatch_attribute_label_text' ) );
		if ( '' !== $text ) {
			$css .= $row . ' th.label label{font-size:0}' . $row . ' th.label label::after{content:"' . str_replace( array( '\\', '"', '<', "\n" ), array( '', '', '', ' ' ), $text ) . '";font-size:' . ( is_numeric( $size ) ? absint( $size ) : 14 ) . 'px}';
		}
		return $css;
	}

	/**
	 * Font weight and smallest size of template 2.
	 *
	 * @param string $sel Layout selector.
	 * @param array  $box Settings.
	 * @return string
	 */
	private function button_extra_css( $sel, $box ) {
		$css    = '';
		$weight = (string) self::find( $box, 'button_default_font_weight' );
		$css   .= in_array( $weight, array( '300', '400', '500', '600', '700' ), true ) ? 'font-weight:' . $weight . ';' : '';
		foreach ( array(
			'button_default_min_width'  => 'min-width',
			'button_default_min_height' => 'min-height',
		) as $key => $property ) {
			$value = trim( (string) self::find( $box, $key ) );
			if ( preg_match( '/^\d+(\.\d+)?(px|em|rem|%)?$/', $value ) ) {
				$css .= $property . ':' . ( is_numeric( $value ) ? $value . 'px' : $value ) . ';';
			}
		}
		$css = $css ? $sel . ' .sgs-item{' . $css . '}' : '';
		return $css . ( self::v( $box, 'button_active_section', 'button_active_tick', false ) ? self::tick_css( $sel . $sel ) : '' );
	}

	/**
	 * CSS of a style.
	 *
	 * @param array $layout Layout.
	 * @param array $box    Settings.
	 * @param int   $n      Template.
	 * @return string
	 */
	public function layout_css( $layout, $box, $n, $variant = null ) {
		$c   = function ( $v, $default ) {
			$v = (string) $v;
			return preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9.,\s%]+\))$/', $v ) ? $v : $default;
		};
		$sel = '.sgs-l' . (int) $layout['id'];
		if ( 1 === $n ) {
			$p = 'swatch_dropdown_';
			// WooCommerce and themes style selects through the variations table: this has to count for more.
			$sel = '.sgs.sgs-t1' . $sel . $sel . $sel;
			return $sel . ' select{'
				. 'background-color:' . $c( self::v( $box, 'swatch_dropdown_container_section', $p . 'background', '#ffffff' ), '#ffffff' ) . ';'
				. 'border:' . absint( self::v( $box, 'swatch_dropdown_container_section', $p . 'border_width', 1 ) ) . 'px solid ' . $c( self::v( $box, 'swatch_dropdown_container_section', $p . 'border_color', '#d1d5db' ), '#d1d5db' ) . ';'
				. 'border-radius:' . absint( self::v( $box, 'swatch_dropdown_container_section', $p . 'border_radius', 8 ) ) . 'px;'
				. 'color:' . $c( self::v( $box, 'swatch_dropdown_typography_section', $p . 'text_color', '#1f2937' ), '#1f2937' ) . ';'
				. 'font-size:' . absint( self::v( $box, 'swatch_dropdown_typography_section', $p . 'font_size', 15 ) ) . 'px;'
				. 'min-height:' . absint( self::v( $box, 'swatch_dropdown_container_section', $p . 'min_height', 44 ) ) . 'px;padding:6px 36px 6px 12px;min-width:200px}'
				. $sel . ' select:focus{outline:none;border-color:' . $c( self::v( $box, 'swatch_dropdown_states_section', $p . 'focus_border_color', '#7c3aed' ), '#7c3aed' ) . '}'
				. $this->dropdown_css( $sel, $box );
		}
		if ( 2 === $n && ! $variant ) {
			$d = 'button_default_section';
			$h = 'button_hover_section';
			$a = 'button_active_section';
			return $sel . '{--sgs-bg:' . $c( self::v( $box, $d, 'button_default_background', '#ffffff' ), '#ffffff' )
				. ';--sgs-text:' . $c( self::v( $box, $d, 'button_default_text_color', '#2d3748' ), '#2d3748' )
				. ';--sgs-border:' . $c( self::v( $box, $d, 'button_default_border_color', '#e2e8f0' ), '#e2e8f0' )
				. ';--sgs-bw:' . absint( self::v( $box, $d, 'button_default_border_width', 2 ) ) . 'px'
				. ';--sgs-radius:' . absint( self::v( $box, $d, 'button_default_border_radius', 8 ) ) . 'px'
				. ';--sgs-px:' . absint( self::v( $box, $d, 'button_default_padding_x', 16 ) ) . 'px'
				. ';--sgs-py:' . absint( self::v( $box, $d, 'button_default_padding_y', 8 ) ) . 'px'
				. ';--sgs-fs:' . absint( self::v( $box, $d, 'button_default_font_size', 14 ) ) . 'px'
				. ';--sgs-min:' . absint( self::v( $box, $d, 'button_default_min_width', 44 ) ) . 'px'
				. ';--sgs-gap:' . absint( self::v( $box, $d, 'button_default_gap', 8 ) ) . 'px'
				. ';--sgs-hover-bg:' . $c( self::v( $box, $h, 'button_hover_background', '#f7fafc' ), '#f7fafc' )
				. ';--sgs-hover-border:' . $c( self::v( $box, $h, 'button_hover_border_color', '#667eea' ), '#667eea' )
				. ';--sgs-active-bg:' . $c( self::v( $box, $a, 'button_active_background', '#667eea' ), '#667eea' )
				. ';--sgs-active-text:' . $c( self::v( $box, $a, 'button_active_text_color', '#ffffff' ), '#ffffff' )
				. ';--sgs-active:' . $c( self::v( $box, $a, 'button_active_border_color', '#667eea' ), '#667eea' )
				. ';--sgs-hover-text:' . $c( self::v( $box, $h, 'button_hover_text_color', '' ), 'var(--sgs-text)' ) . '}'
				. $this->button_extra_css( $sel, $box );
		}
		$s      = 'swatch_style';
		$design = self::DESIGNS[ $n ] ?? array( 'circle', 32 );
		$shape  = sanitize_key( (string) self::v( $box, $s, 'shape', $design[0] ) );
		$radius = array(
			'circle'  => '50%',
			'rounded' => '8px',
			'square'  => '2px',
			'pill'    => '999px',
		);
		$start = array_merge(
			array(
				'size'       => $design[1],
				'shape'      => $design[0],
				'gap'        => 7 === $n ? 6 : 8,
				'background' => '#ffffff',
				'text'       => '#1f2937',
				'border'     => '#d1d5db',
				'active'     => '',
			),
			$variant ? (array) $variant['defaults'] : array()
		);
		if ( $variant ) {
			$shape = sanitize_key( (string) self::v( $box, $s, 'shape', $start['shape'] ) );
		}
		$active = $c( self::v( $box, $s, 'active_color', $start['active'] ), 'var(--shopglut-accent, #7c3aed)' );
		return $sel . '{--sgs-size:' . absint( self::v( $box, $s, 'size', $start['size'] ) ) . 'px'
			. ';--sgs-gap:' . absint( self::v( $box, $s, 'gap', $start['gap'] ) ) . 'px'
			. ';--sgs-radius:' . ( $radius[ $shape ] ?? '50%' )
			. ';--sgs-bg:' . $c( self::v( $box, $s, 'background', $start['background'] ), $start['background'] )
			. ';--sgs-text:' . $c( self::v( $box, $s, 'text_color', $start['text'] ), $start['text'] )
			. ';--sgs-border:' . $c( self::v( $box, $s, 'border_color', $start['border'] ), $start['border'] )
			. ';--sgs-active:' . $active . '}'
			. $this->appearance_css( $sel, $box, 7 === $n && ! $variant );
	}

	/**
	 * A tick on the selected swatch.
	 *
	 * @param string $sel Selector of the group.
	 * @return string
	 */
	private static function tick_css( $sel ) {
		return $sel . ' .sgs-item.is-on::after{content:"\\2713";position:absolute;top:-7px;right:-7px;left:auto;bottom:auto;width:16px;height:16px;border:0;border-radius:50%;background:var(--sgs-active);color:var(--sgs-tick,#fff);font-size:11px;line-height:16px;text-align:center;transform:none}';
	}

	/**
	 * The further appearance options of templates 3 to 30. An empty option changes nothing, so each
	 * template keeps its own look.
	 *
	 * @param string $sel Layout selector.
	 * @param array  $box Settings.
	 * @param bool   $dots Plain radio rows: border options go to the dot, the row has no border.
	 * @return string
	 */
	private function appearance_css( $sel, $box, $dots = false ) {
		$group  = (array) ( $box['swatch_style'] ?? array() );
		$number = static function ( $key ) use ( $group ) {
			return absint( is_scalar( $group[ $key ] ?? 0 ) ? $group[ $key ] ?? 0 : 0 );
		};
		$color  = static function ( $key ) use ( $group ) {
			return self::color( is_scalar( $group[ $key ] ?? '' ) ? $group[ $key ] ?? '' : '' );
		};
		// The class several times, so these win over a template's own rules.
		$own = $sel . $sel . $sel . $sel;
		$css = '';

		$vars  = $number( 'height' ) ? '--sgs-h:' . $number( 'height' ) . 'px;' : '';
		$vars .= $number( 'font_size' ) ? '--sgs-fs:' . $number( 'font_size' ) . 'px;' : '';
		$css  .= $vars ? $own . '{' . $vars . '}' : '';
		// Pictures and colours take the height from --sgs-h, everything else grows with its text.
		$css  .= $number( 'height' ) ? $own . ' .sgs-item{min-height:' . $number( 'height' ) . 'px}' : '';
		$css  .= $number( 'font_size' ) ? $own . ' .sgs-item{font-size:' . $number( 'font_size' ) . 'px}' : '';
		$css  .= $number( 'border_width' ) ? $own . ( $dots ? ' .sgs-dot' : ' .sgs-item' ) . '{border-width:' . min( 8, $number( 'border_width' ) ) . 'px}' : '';

		foreach ( array(
			'hover'    => ' .sgs-item:hover',
			'selected' => ' .sgs-item.is-on',
		) as $state => $target ) {
			$rules = '';
			if ( $color( $state . '_background' ) ) {
				$rules .= 'background:' . $color( $state . '_background' ) . ';';
			}
			if ( $color( $state . '_text' ) ) {
				$rules .= 'color:' . $color( $state . '_text' ) . ';';
			}
			if ( 'hover' === $state && $color( 'hover_border' ) ) {
				$rules .= 'border-color:' . $color( 'hover_border' ) . ';';
			}
			$css .= $rules ? $own . $target . '{' . $rules . '}' : '';
			$css .= $dots && 'hover' === $state && $color( 'hover_border' ) ? $own . $target . ' .sgs-dot{border-color:' . $color( 'hover_border' ) . '}' : '';
		}

		if ( ! empty( $group['tick'] ) ) {
			$css .= self::tick_css( $own );
		}
		$name  = $color( 'name_color' ) ? 'color:' . $color( 'name_color' ) . ';' : '';
		$name .= $number( 'name_size' ) ? 'font-size:' . $number( 'name_size' ) . 'px;' : '';
		if ( $name ) {
			$css .= $own . ' .sgs-chosen,.variations tr:has(' . $sel . ') th.label label{' . $name . '}';
		}
		return $css;
	}

	/**
	 * Register assets.
	 *
	 * @return void
	 */
	public function register() {
		$version = SHOPGLUT_VERSION . '.' . max( filemtime( __DIR__ . '/assets/swatches.js' ), filemtime( __DIR__ . '/assets/swatches.css' ) );
		if ( self::opt( 'default_css', true ) ) {
			wp_register_style( 'shopglut-swatches', $this->url . 'frontend/assets/swatches.css', array(), $version );
		} else {
			// Without the stylesheet the real dropdown must still stay out of sight.
			wp_register_style( 'shopglut-swatches', false, array(), $version );
			wp_add_inline_style( 'shopglut-swatches', '.sgs .sgs-select{position:absolute!important;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}.sgs.sgs-t1 .sgs-select{position:static!important;width:auto;height:auto;clip:auto}.sgs-tip{display:none}' );
		}
		wp_register_script( 'shopglut-swatches', $this->url . 'frontend/assets/swatches.js', array( 'jquery', 'wc-add-to-cart-variation' ), $version, true );
		/**
		 * Options of the swatch script.
		 *
		 * @param array $data Options.
		 */
		$data = (array) apply_filters(
			'shopglut_swatch_script',
			array(
				'separator'     => (string) self::opt( 'separator', ':' ),
				'layout'        => sanitize_key( (string) self::opt( 'form_layout', '' ) ),
				'hideLabel'     => (bool) self::opt( 'hide_label', false ),
				'clearLink'     => sanitize_key( (string) self::opt( 'clear_link', '' ) ),
				'clearText'     => (string) self::opt( 'clear_text', '' ),
				'autoSelect'    => sanitize_key( (string) self::opt( 'auto_select', '' ) ),
				'updateUrl'     => (bool) self::opt( 'update_url', false ),
				'remember'      => (bool) self::opt( 'remember', false ),
				'priceUpdate'   => (bool) self::opt( 'price_update', false ),
				'priceSelector' => '.summary .price, .sgd-s-price .price, .wp-block-woocommerce-product-price',
			)
		);
		wp_localize_script( 'shopglut-swatches', 'shopglutSwatches', $data );
	}

	/**
	 * Load the swatch assets.
	 *
	 * @return void
	 */
	public function enqueue() {
		$this->used = true;
		wp_enqueue_style( 'shopglut-swatches' );
		wp_enqueue_script( 'shopglut-swatches' );
	}

	/**
	 * Print the styles of the swatches used on the page.
	 *
	 * @return void
	 */
	public function print_css() {
		if ( ! $this->used ) {
			return;
		}
		$custom = (string) self::opt( 'custom_css', '' );
		$css    = $this->global_css() . implode( '', $this->css ) . $custom;
		if ( ! self::opt( 'default_css', true ) ) {
			$css = $custom;
		}
		if ( $css ) {
			echo '<style id="shopglut-swatches-css">' . wp_strip_all_tags( $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from sanitized values.
		}
	}
}
