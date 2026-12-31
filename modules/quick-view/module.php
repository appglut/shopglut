<?php
/**
 * Quick View: see and buy a product in a popup, from the product cards of the shop.
 *
 * The module has two screens. Templates: choose one, and in its Customize screen everything about the popup and its
 * button. Settings: what belongs to the store and to no template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Quick_View class.
 */
class ShopGlut_Module_Quick_View extends ShopGlut_Module {

	/**
	 * Whether a button was printed on this page.
	 *
	 * @var string Design of the popup ('' = no button).
	 */
	private $design = '';

	public function id() {
		return 'quick-view';
	}

	public function info() {
		return array(
			'title'       => __( 'Quick View', 'shopglut' ),
			'description' => __( 'Product popup from product cards: photos, options and add to cart without leaving the page.', 'shopglut' ),
			'icon'        => 'faEye',
			'category'    => 'product',
			'order'       => 85,
			'layouts'       => true,
			'single_design' => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Popup template', 'shopglut' ),
			'layouts_label' => __( 'Popup templates', 'shopglut' ),
			'pro_features' => array(
				__( '20 more templates: glass, poster, ticket, neon, two cards, picture slider and others', 'shopglut' ),
				__( 'Hover button, button designs, picture slider and full screen, own content, related products, wishlist, compare, sharing, statistics', 'shopglut' ),
			),
			'features'    => array(
				__( '15 ready templates (windows, drawers, bottom sheet, full screen, in the page), with a live demo while you edit', 'shopglut' ),
				__( 'Variations and add to cart inside the popup, previous / next products', 'shopglut' ),
				__( 'Button position, icon, colours, effects and which parts show', 'shopglut' ),
				__( 'On standard shop pages, on page designs, by block and shortcode', 'shopglut' ),
			),
		);
	}

	/**
	 * Popup designs of the free templates: CSS class => name. Page designs can choose one of them.
	 *
	 * @return array
	 */
	public static function designs() {
		require_once __DIR__ . '/includes/class-templates.php';
		$out = array();
		foreach ( ShopGlut_Quick_View_Templates::defs() as $n => $def ) {
			if ( $n <= ShopGlut_Quick_View_Templates::FREE ) {
				$out[ $def[2] ] = $def[0];
			}
		}
		return $out;
	}

	/**
	 * Templates, each with a picture and a demo page.
	 *
	 * @return array
	 */
	public function templates() {
		require_once $this->dir . 'includes/class-templates.php';
		require_once $this->dir . 'includes/class-preview.php';
		$out = array();
		foreach ( ShopGlut_Quick_View_Templates::defs() as $n => $def ) {
			$pro                    = $n > ShopGlut_Quick_View_Templates::FREE;
			$out[ 'template' . $n ] = array(
				'title'       => $def[0],
				'description' => $def[1],
				'image'       => $this->url . 'images/templates/template' . $n . '.webp?v=1',
				// Without ShopGlut Pro its designs have no CSS to draw a page with: their picture is shown.
				'preview'     => ! $pro || shopglut_is_pro() ? ShopGlut_Quick_View_Preview::url( 'template' . $n ) : '',
				'pro'         => $pro,
			);
		}
		return $out;
	}

	/** The Customize screen. */
	public function layout_sections( $template, $layout ) {
		require_once $this->dir . 'includes/class-templates.php';
		require_once $this->dir . 'includes/class-fields.php';
		return ShopGlut_Quick_View_Fields::sections( $layout );
	}

	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once $this->dir . 'includes/class-templates.php';
		require_once $this->dir . 'includes/class-preview.php';
		ShopGlut_Quick_View_Templates::init();
		new ShopGlut_Quick_View_Preview( $this );
		add_filter( 'shopglut_module_design_list', array( $this, 'design_list' ), 10, 2 );
		add_filter( 'shopglut_design_card_actions', array( $this, 'button' ), 10, 3 );
		add_action( 'wc_ajax_shopglut_quick_view', array( $this, 'ajax' ) );
		add_action( 'wc_ajax_shopglut_quick_view_add', array( $this, 'add_to_cart' ) );
		add_action( 'wp_footer', array( $this, 'footer' ), 5 );
		// Standard WooCommerce shop cards. Page designs have their own card places.
		if ( $this->opt( 'on_shop', 1 ) ) {
			/** Positions: key => array( hook, priority ). Pro adds more. */
			$places = (array) apply_filters(
				'shopglut_quick_view_positions',
				array(
					'after'  => array( 'woocommerce_after_shop_loop_item', 15 ),
					'before' => array( 'woocommerce_after_shop_loop_item', 7 ),
					'title'  => array( 'woocommerce_after_shop_loop_item_title', 1 ),
					'above_title' => array( 'woocommerce_shop_loop_item_title', 5 ),
					'rating' => array( 'woocommerce_after_shop_loop_item_title', 7 ),
					'price'  => array( 'woocommerce_after_shop_loop_item_title', 15 ),
					'image'  => array( 'woocommerce_before_shop_loop_item_title', 15 ),
				)
			);
			$place  = $places[ $this->opt( 'position', 'after' ) ] ?? $places['after'];
			add_action( $place[0], array( $this, 'loop_button' ), $place[1] );
		}
		add_shortcode( 'shopglut_quick_view', array( $this, 'shortcode' ) );
		if ( $this->opt( 'in_cart', 0 ) ) {
			add_filter( 'woocommerce_cart_item_name', array( $this, 'in_cart_page' ), 30, 2 );
		}
		if ( $this->opt( 'in_mini_cart', 0 ) ) {
			add_filter( 'woocommerce_widget_cart_item_quantity', array( $this, 'in_mini_cart' ), 30, 2 );
			// The mini cart is refreshed by Ajax, so the popup is loaded on every page.
			add_action( 'wp_enqueue_scripts', array( $this, 'everywhere' ), 20 );
		}
		if ( did_action( 'init' ) ) {
			$this->block();
		} else {
			add_action( 'init', array( $this, 'block' ) );
		}
	}

	public function everywhere() {
		$this->assets();
	}

	/** A button after a cart line's product. */
	private function line_button( $item ) {
		$p = wc_get_product( $item['product_id'] ?? 0 );
		return $p && $p->is_visible() && $this->wanted( $p->get_id() ) ? ' ' . $this->standard_button( $p, '', 'sgqv-incart', 'link' ) : '';
	}

	public function in_cart_page( $name, $item ) {
		return is_cart() ? $name . $this->line_button( $item ) : $name;
	}

	public function in_mini_cart( $html, $item ) {
		return $html . $this->line_button( $item );
	}

	public function block() {
		wp_register_script( 'shopglut-quick-view-block', $this->url . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ), (string) filemtime( __DIR__ . '/assets/block.js' ), true );
		register_block_type(
			'shopglut/quick-view-button',
			array(
				'api_version'           => 3,
				'editor_script_handles' => array( 'shopglut-quick-view-block' ),
				'attributes'            => array( 'id' => array( 'type' => 'number', 'default' => 0 ), 'label' => array( 'type' => 'string', 'default' => '' ) ),
				'render_callback'       => array( $this, 'shortcode' ),
			)
		);
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	public function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'quick-view', $key, $default );
	}

	/**
	 * Load the popup. The first button of a page decides its look.
	 *
	 * @param string $design Design a page design chose; '' for the template in use.
	 * @param string $accent Accent color of a page design.
	 */
	private function assets( $design = '', $accent = '' ) {
		static $printed = false;
		if ( ! $printed && $design ) {
			ShopGlut_Quick_View_Templates::force( $design );
		}
		wp_enqueue_style( 'shopglut-quick-view', $this->url . 'assets/quick-view.css', array(), filemtime( __DIR__ . '/assets/quick-view.css' ) );
		wp_enqueue_script( 'shopglut-quick-view', $this->url . 'assets/quick-view.js', array( 'jquery' ), filemtime( __DIR__ . '/assets/quick-view.js' ), true );
		wp_enqueue_script( 'wc-add-to-cart-variation' );
		wp_enqueue_script( 'wc-add-to-cart' );
		if ( $printed ) {
			return;
		}
		$printed      = true;
		$this->design = ShopGlut_Quick_View_Templates::design();
		$own          = (string) sanitize_hex_color( (string) $this->opt( 'accent' ) );
		// A template a page design chose keeps the page's color; the one in use has its own first.
		$accent       = ShopGlut_Quick_View_Templates::is_forced() && $accent ? $accent : ( $own ? $own : $accent );
		$url          = WC_AJAX::get_endpoint( 'shopglut_quick_view' );
		wp_localize_script(
			'shopglut-quick-view',
			'shopglutQuickView',
			(array) apply_filters( 'shopglut_quick_view_script', array(
				'url'    => ShopGlut_Quick_View_Templates::is_forced() ? add_query_arg( 'sgqv_design', $this->design, $url ) : $url,
				'add'    => WC_AJAX::get_endpoint( 'shopglut_quick_view_add' ),
				'design' => $this->design,
				'accent' => $accent,
				'on'     => $accent && self::is_light( $accent ) ? '#111111' : '',
				'close'  => __( 'Close quick view', 'shopglut' ),
				'error'  => __( 'The product could not be loaded.', 'shopglut' ),
				'added'  => __( 'Added to your cart.', 'shopglut' ),
				'effect'  => sanitize_html_class( (string) $this->opt( 'effect', '' ) ),
				'outside' => (bool) $this->opt( 'close_outside', 1 ),
				'arrows'  => (bool) $this->opt( 'arrows', 0 ),
				'history' => (bool) $this->opt( 'history', 0 ),
				'inline'  => (bool) $this->opt( 'inline', 0 ),
				'zoom'    => (bool) $this->opt( 'zoom', 0 ),
				'loading' => (string) $this->opt( 'loading_text', '' ),
				'mobile'  => (bool) $this->opt( 'mobile', 1 ),
				'prev'    => __( 'Previous product', 'shopglut' ),
				'next'    => __( 'Next product', 'shopglut' ),
				'after'   => 'close' === $this->opt( 'after_add', 'stay' ) ? 'close' : 'stay',
				'cart'    => wc_get_cart_url(),
				'checkout' => wc_get_checkout_url(),
			) )
		);
		wp_add_inline_style( 'shopglut-quick-view', $this->css() );
		do_action( 'shopglut_quick_view_assets' );
	}

	/** Whether dark text reads better on a color. */
	private static function is_light( $hex ) {
		$hex = 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
		return 0.299 * hexdec( substr( $hex, 1, 2 ) ) + 0.587 * hexdec( substr( $hex, 3, 2 ) ) + 0.114 * hexdec( substr( $hex, 5, 2 ) ) > 160;
	}

	/** Color and size settings. .sgqv is written three times to win over the designs. */
	private function css() {
		$color = function ( $key ) {
			$value = trim( (string) $this->opt( $key, '' ) );
			return preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([0-9., %]+\))$/i', $value ) ? $value : '';
		};
		$out  = '';
		$vars = array( 'color_bg' => '--paper', 'color_text' => '--ink', 'color_soft' => '--soft', 'color_price' => '--price', 'color_stars' => '--stars' );
		foreach ( $vars as $key => $var ) {
			if ( $color( $key ) ) {
				$out .= '.sgqv.sgqv.sgqv{' . $var . ':' . $color( $key ) . '}';
			}
		}
		$rules = array(
			'color_overlay'  => '.sgqv.sgqv.sgqv{background:%s}',
			'color_close'    => '.sgqv.sgqv.sgqv .sgqv-close{color:%s}',
			'button_bg'      => '.sgqv-open.sgqv-open.sgqv-open.sgqv-open.sgqv-open{background:%s}',
			'button_color'   => '.sgqv-open.sgqv-open.sgqv-open.sgqv-open.sgqv-open{color:%s}',
			'button_border'  => '.sgqv-open.sgqv-open.sgqv-open.sgqv-open.sgqv-open{border:1px solid %s}',
			'button_bg_hover'    => '.sgqv-open.sgqv-open.sgqv-open.sgqv-open.sgqv-open:hover{background:%s}',
			'button_color_hover' => '.sgqv-open.sgqv-open.sgqv-open.sgqv-open.sgqv-open:hover{color:%s}',
			'color_title'    => '.sgqv.sgqv.sgqv .sgqv-info h2{color:%s}',
			'color_regular'  => '.sgqv.sgqv.sgqv .sgqv-price del{color:%s;opacity:1}',
			'loading_color'  => '.sgqv.sgqv.sgqv .sgqv-loading{color:%s}',
		);
		foreach ( $rules as $key => $rule ) {
			if ( $color( $key ) ) {
				$out .= sprintf( $rule, $color( $key ) );
			}
		}
		if ( '' !== (string) $this->opt( 'button_radius', '' ) ) {
			$out .= '.sgqv-open.sgqv-open.sgqv-open.sgqv-open.sgqv-open{border-radius:' . absint( $this->opt( 'button_radius' ) ) . 'px}';
		}
		if ( absint( $this->opt( 'width', 0 ) ) ) {
			$out .= '@media(min-width:701px){.sgqv.sgqv.sgqv:not(.sgqv-full):not(.sgqv-inline) .sgqv-box{width:min(' . absint( $this->opt( 'width' ) ) . 'px,100%)}}';
		}
		$sizes = array(
			'height'         => '@media(min-width:701px){.sgqv.sgqv.sgqv:not(.sgqv-full):not(.sgqv-right):not(.sgqv-left):not(.sgqv-inline) .sgqv-box{height:min(%dpx,calc(100vh - 40px))}}',
			'radius'         => '.sgqv.sgqv.sgqv:not(.sgqv-full):not(.sgqv-right):not(.sgqv-left):not(.sgqv-sheet) .sgqv-box{border-radius:%dpx}',
			'z_index'        => '.sgqv.sgqv.sgqv{z-index:%d}',
			'title_size'     => '.sgqv.sgqv.sgqv .sgqv-info h2{font-size:%dpx}',
			'price_size'     => '.sgqv.sgqv.sgqv .sgqv-price{font-size:%dpx}',
			'popup_padding'  => '.sgqv.sgqv.sgqv .sgqv-info{padding:%dpx}',
			'close_size'     => '.sgqv.sgqv.sgqv .sgqv-close{font-size:%dpx}',
			'thumb_size'     => '.sgqv.sgqv.sgqv .sgqv-thumbs img{width:%1$dpx;height:%1$dpx}',
			'icon_size'      => '.sgqv-open.sgqv-open svg,.sgqv-open.sgqv-open img{width:%1$dpx;height:%1$dpx}',
		);
		foreach ( $sizes as $key => $rule ) {
			if ( absint( $this->opt( $key, 0 ) ) ) {
				$out .= sprintf( $rule, absint( $this->opt( $key ) ) );
			}
		}
		if ( '' !== trim( (string) $this->opt( 'button_padding', '' ) ) && preg_match( '/^\d{1,3}(px)?( +\d{1,3}(px)?){0,3}$/', trim( (string) $this->opt( 'button_padding' ) ) ) ) {
			$out .= '.sgqv-open.sgqv-open.sgqv-open.sgqv-open.sgqv-open{padding:' . preg_replace( '/(\d+)(px)?/', '$1px', trim( (string) $this->opt( 'button_padding' ) ) ) . '}';
		}
		if ( 'left' === $this->opt( 'thumbs', 'below' ) || 'right' === $this->opt( 'thumbs', 'below' ) ) {
			$out .= '.sgqv.sgqv.sgqv .sgqv-media{display:flex;gap:10px;align-items:flex-start}.sgqv.sgqv.sgqv .sgqv-photo{flex:1;min-width:0}.sgqv.sgqv.sgqv .sgqv-thumbs{flex-direction:column;flex-wrap:nowrap;margin:0;max-height:420px;overflow:auto;order:' . ( 'left' === $this->opt( 'thumbs' ) ? -1 : 1 ) . '}';
		}
		if ( ! $this->opt( 'close_button', 1 ) ) {
			// Still there for the keyboard and screen readers.
			$out .= '.sgqv.sgqv.sgqv .sgqv-close{opacity:0}.sgqv.sgqv.sgqv .sgqv-close:focus-visible{opacity:1}';
		}
		if ( ! $this->opt( 'show_quantity', 1 ) ) {
			$out .= '.sgqv.sgqv.sgqv form.cart:not(.grouped_form) .quantity{display:none!important}';
		}
		if ( ! $this->opt( 'mobile', 1 ) ) {
			$out .= '@media(max-width:700px){.sgqv-open{display:none!important}}';
		}
		// Custom CSS typed by the shop; tags cannot end the style element.
		return $out . wp_strip_all_tags( (string) $this->opt( 'custom_css', '' ) );
	}

	/** Whether the product's cards get a button (category choice). */
	private function wanted( $id ) {
		$cats = array_filter( array_map( 'absint', explode( ',', (string) $this->opt( 'categories', '' ) ) ) );
		/** Whether this product's cards get a button. */
		return (bool) apply_filters( 'shopglut_quick_view_wanted', ! $cats || has_term( $cats, 'product_cat', $id ), $id );
	}

	/**
	 * The button's HTML for a product.
	 *
	 * @param WC_Product $p     Product.
	 * @param string     $label Text instead of the setting's.
	 * @param string     $class Extra classes.
	 * @return string
	 */
	public function standard_button( $p, $label = '', $class = '', $kind = '' ) {
		$text = '' !== $label ? $label : (string) $this->opt( 'button_text', __( 'Quick view', 'shopglut' ) );
		$type = $kind ? $kind : (string) $this->opt( 'button_type', 'button' );
		// A locked product is opened on its own page, where the password is asked for.
		if ( post_password_required( $p->get_id() ) ) {
			return '<a class="sgqv-open sgqv-link" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html( $text ) . '</a>';
		}
		$this->assets();
		$class = trim( ( 'link' === $type ? 'sgqv-link' : 'button' ) . ' sgqv-open sgqv-standard ' . $class . ' ' . $this->opt( 'button_class', '' ) );
		if ( 'image' === $this->opt( 'position', 'after' ) && ! $kind ) {
			$class .= ' sgqv-onimage';
		}
		return $this->tag( $p, (string) apply_filters( 'shopglut_quick_view_button_class', $class ), $this->inside( $text ) );
	}

	/** The button element. $inner is escaped. */
	private function tag( $p, $class, $inner ) {
		/* translators: %s: product name */
		return '<button type="button" class="' . esc_attr( $class ) . '" data-quick-view="' . (int) $p->get_id() . '" aria-haspopup="dialog" aria-label="' . esc_attr( sprintf( __( 'Quick view: %s', 'shopglut' ), $p->get_name() ) ) . '">' . $inner . '</button>';
	}

	/** Icon and text of the button. */
	private function inside( $text ) {
		$show  = (string) $this->opt( 'button_content', 'text' );
		$paths = array(
			'eye'    => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'search' => '<circle cx="11" cy="11" r="7"/><path d="M16 16l5 5"/>',
			'zoom'   => '<circle cx="11" cy="11" r="7"/><path d="M16 16l5 5M8 11h6M11 8v6"/>',
			'plus'   => '<path d="M12 5v14M5 12h14"/>',
			'expand' => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
			'info'   => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.5"/>',
		);
		$own   = (string) $this->opt( 'icon_url', '' );
		$icon  = $own
			? '<img src="' . esc_url( $own ) . '" alt="" width="16" height="16">'
			: '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2">' . ( $paths[ $this->opt( 'icon', 'eye' ) ] ?? $paths['eye'] ) . '</svg>';
		$icon  = (string) apply_filters( 'shopglut_quick_view_icon', $icon );
		$words = 'icon' !== $show ? '<span>' . esc_html( $text ) . '</span>' : '';
		$icon  = 'text' !== $show ? $icon : '';
		return 'right' === $this->opt( 'icon_side', 'left' ) ? $words . $icon : $icon . $words;
	}

	public function loop_button() {
		global $product;
		if ( $product instanceof WC_Product && ! ShopGlut_Slots::held( 'quick-view' ) && $this->wanted( $product->get_id() ) ) {
			echo $this->standard_button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- standard_button() escapes.
		}
	}

	/** [shopglut_quick_view id="" label="" class=""] */
	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0, 'label' => '', 'class' => '' ), (array) $atts, 'shopglut_quick_view' );
		$p    = wc_get_product( absint( $atts['id'] ) ? absint( $atts['id'] ) : (int) get_the_ID() );
		return $p && 'publish' === $p->get_status() ? $this->standard_button( $p, sanitize_text_field( $atts['label'] ), sanitize_text_field( $atts['class'] ) ) : '';
	}

	public function design_list( $list, $module ) {
		return 'quick-view' === $module ? self::designs() : $list;
	}

	/**
	 * The card button, only on page designs with a Quick View place.
	 *
	 * @param string               $html Buttons.
	 * @param WC_Product           $p    Product.
	 * @param ShopGlut_Design_View $view View.
	 * @return string
	 */
	public function button( $html, $p, $view ) {
		if ( ! $view->has_slot( 'card_quick_view' ) || ShopGlut_Design_Modules::hidden( 'quick-view' ) || ! $this->wanted( $p->get_id() ) ) {
			return $html;
		}
		$this->assets( ShopGlut_Module_Designs::chosen( 'quick-view', $view ), $view->accent() );
		$class = trim( 'sgqv-open ' . ( 'link' === $this->opt( 'button_type', 'button' ) ? 'sgqv-link ' : '' ) . $this->opt( 'button_class', '' ) );
		return $html . $this->tag( $p, $class, $this->inside( (string) $this->opt( 'button_text', __( 'Quick view', 'shopglut' ) ) ) );
	}

	/**
	 * Pictures of a product: address, large and small picture.
	 *
	 * @param WC_Product $p    Product.
	 * @param bool       $all  With the gallery.
	 * @param string     $size Picture size.
	 * @return array[]
	 */
	private function pictures( $p, $all, $size ) {
		$out = array();
		foreach ( ShopGlut_Quick_View_Preview::sample_images( $p->get_id() ) as $url ) {
			$image = '<img src="' . esc_url( $url ) . '" alt="" width="600" height="600">';
			$out[] = array( $url, $image, $image );
		}
		if ( ! $out ) {
			foreach ( array_filter( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ) ) as $id ) {
				$out[] = array( (string) wp_get_attachment_image_url( $id, $size ), wp_get_attachment_image( $id, $size ), wp_get_attachment_image( $id, 'woocommerce_gallery_thumbnail' ) );
			}
		}
		return array_slice( $out, 0, $all ? 8 : 1 );
	}

	/** The popup's parts as the settings choose them. */
	private function content( $p ) {
		$show  = function ( $key, $default = 1 ) {
			return (bool) $this->opt( 'show_' . $key, $default );
		};
		$size  = (string) $this->opt( 'image_size', 'woocommerce_single' );
		$media = '';
		if ( $show( 'image' ) ) {
			$images = $this->pictures( $p, $show( 'gallery' ), $size );
			$photo  = $images ? $images[0][1] : wc_placeholder_img( $size );
			$thumbs = '';
			if ( count( $images ) > 1 ) {
				foreach ( $images as $i => $image ) {
					/* translators: %d: number of the picture */
					$thumbs .= '<button type="button" data-qv-thumb="' . esc_url( $image[0] ) . '" aria-label="' . esc_attr( sprintf( __( 'Picture %d', 'shopglut' ), $i + 1 ) ) . '">' . $image[2] . '</button>';
				}
				$thumbs = '<div class="sgqv-thumbs">' . $thumbs . '</div>';
			}
			$flash = $show( 'sale' ) && $p->is_on_sale() ? '<span class="sgqv-sale">' . esc_html__( 'Sale', 'shopglut' ) . '</span>' : '';
			$media = '<div class="sgqv-media"><div class="sgqv-photo">' . $flash . $photo . '</div>' . $thumbs . '</div>';
		}
		$info = '';
		if ( $show( 'title' ) ) {
			$info .= '<h2 id="sgqv-title">' . esc_html( $p->get_name() ) . '</h2>';
		}
		if ( $show( 'rating' ) ) {
			$info .= ShopGlut_Design_View::stars( $p );
		}
		if ( $show( 'price' ) ) {
			$info .= '<p class="sgqv-price">' . $p->get_price_html() . '</p>';
		}
		$which = (string) $this->opt( 'description', 'short' );
		$text  = 'full' === $which ? $p->get_description() : ( 'short' === $which ? $p->get_short_description() : '' );
		if ( '' !== $text ) {
			$info .= '<div class="sgqv-text">' . wp_kses_post( wpautop( do_shortcode( wptexturize( $text ) ) ) ) . '</div>';
		}
		if ( $show( 'cart' ) ) {
			ob_start();
			woocommerce_template_single_add_to_cart();
			$cart = ob_get_clean();
			if ( $this->opt( 'buy_now', 0 ) && $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock() ) {
				$cart .= '<p><a class="button alt sgqv-buy" rel="nofollow" href="' . esc_url( add_query_arg( 'add-to-cart', $p->get_id(), wc_get_checkout_url() ) ) . '">' . esc_html( (string) $this->opt( 'buy_text', __( 'Buy now', 'shopglut' ) ) ) . '</a></p>';
			}
			$cart = (string) apply_filters( 'shopglut_quick_view_cart_html', $cart, $p );
			// The description can sit under the add to cart instead of above it.
			if ( '' !== $text && 'after_cart' === $this->opt( 'description_place', 'before_cart' ) ) {
				$block = '<div class="sgqv-text">' . wp_kses_post( wpautop( do_shortcode( wptexturize( $text ) ) ) ) . '</div>';
				$info  = str_replace( $block, '', $info );
				$cart .= $block;
			}
			$info .= $cart;
		}
		if ( $show( 'meta', 0 ) ) {
			$meta = '';
			if ( $p->get_sku() ) {
				$meta .= '<div>' . esc_html__( 'SKU:', 'shopglut' ) . ' ' . esc_html( $p->get_sku() ) . '</div>';
			}
			$meta .= wc_get_product_category_list( $p->get_id(), ', ', '<div>' . esc_html__( 'Categories:', 'shopglut' ) . ' ', '</div>' );
			$meta .= wc_get_product_tag_list( $p->get_id(), ', ', '<div>' . esc_html__( 'Tags:', 'shopglut' ) . ' ', '</div>' );
			$info .= '<div class="sgqv-meta">' . $meta . '</div>';
		}
		if ( $show( 'link' ) ) {
			$more  = (string) $this->opt( 'link_text', '' );
			$info .= '<p><a class="sgqv-more" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html( $more ? $more : __( 'View full details', 'shopglut' ) ) . '</a></p>';
		}
		$heading = trim( (string) $this->opt( 'heading', '' ) );
		$heading = '' === $heading ? '' : '<div class="sgqv-heading">' . esc_html( $heading ) . '</div>';
		return $heading . $media . '<div class="sgqv-info product' . ( $media ? '' : ' sgqv-wide' ) . '">' . $info . '</div>';
	}

	/** The variation template WooCommerce's script needs, for popups of variable products. */
	public function footer() {
		if ( $this->design ) {
			wc_get_template( 'single-product/add-to-cart/variation.php' );
		}
	}

	/**
	 * Add from the popup. WooCommerce's own request leaves out the chosen attributes and other product
	 * fields, so the whole form comes here. Like WooCommerce's, it takes no nonce: it only fills the visitor's cart.
	 */
	public function add_to_cart() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$id        = isset( $_POST['sg_product'] ) ? absint( $_POST['sg_product'] ) : 0;
		$quantity  = isset( $_POST['quantity'] ) && ! is_array( $_POST['quantity'] ) ? wc_stock_amount( sanitize_text_field( wp_unslash( $_POST['quantity'] ) ) ) : 1;
		$variation = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		$chosen    = array();
		foreach ( $_POST as $key => $value ) {
			if ( 0 === strpos( (string) $key, 'attribute_' ) && ! is_array( $value ) ) {
				$chosen[ sanitize_title( $key ) ] = html_entity_decode( wc_clean( wp_unslash( $value ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
			}
		}
		// phpcs:enable
		$p  = $id ? wc_get_product( $id ) : false;
		$ok = $p && 'publish' === $p->get_status() && ! post_password_required( $id ) && $quantity > 0
			&& apply_filters( 'woocommerce_add_to_cart_validation', true, $id, $quantity, $variation, $chosen )
			&& false !== WC()->cart->add_to_cart( $id, $quantity, $variation, $chosen );
		if ( ! $ok ) {
			$errors = wp_list_pluck( wc_get_notices( 'error' ), 'notice' );
			wc_clear_notices();
			wp_send_json( array( 'error' => true, 'message' => wp_strip_all_tags( implode( ' ', $errors ) ) ) );
		}
		do_action( 'woocommerce_ajax_added_to_cart', $id );
		wc_clear_notices();
		WC_AJAX::get_refreshed_fragments();
	}

	/** The popup content. Public and read only: the same information as the product page. */
	public function ajax() {
		$id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$design = isset( $_GET['sgqv_design'] ) ? sanitize_key( wp_unslash( $_GET['sgqv_design'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $design ) {
			ShopGlut_Quick_View_Templates::force( $design );
		}
		$sample = ShopGlut_Quick_View_Preview::sample( $id );
		if ( $sample ) {
			$GLOBALS['product'] = $sample; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			add_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
			wp_send_json_success( array( 'html' => (string) apply_filters( 'shopglut_quick_view_html', $this->content( $sample ), $sample ) ) );
		}
		$p  = $id ? wc_get_product( $id ) : false;
		if ( ! $p || $p->is_type( 'variation' ) || 'publish' !== $p->get_status() || ! $p->is_visible() || post_password_required( $id ) ) {
			wp_send_json_error( null, 404 );
		}
		$GLOBALS['post']    = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$GLOBALS['product'] = $p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $GLOBALS['post'] );
		foreach ( array( 'simple', 'grouped', 'variable', 'external' ) as $type ) {
			if ( false === has_action( 'woocommerce_' . $type . '_add_to_cart', 'woocommerce_' . $type . '_add_to_cart' ) ) {
				add_action( 'woocommerce_' . $type . '_add_to_cart', 'woocommerce_' . $type . '_add_to_cart', 30 );
			}
		}
		if ( false === has_action( 'woocommerce_single_variation', 'woocommerce_single_variation' ) ) {
			add_action( 'woocommerce_single_variation', 'woocommerce_single_variation', 10 );
			add_action( 'woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button', 20 );
		}
		$html = $this->content( $p );
		/**
		 * The popup content.
		 *
		 * @param string     $html HTML (callbacks escape what they add).
		 * @param WC_Product $p    Product.
		 */
		wp_send_json_success( array( 'html' => (string) apply_filters( 'shopglut_quick_view_html', $html, $p ) ) );
	}
}

return 'ShopGlut_Module_Quick_View';
