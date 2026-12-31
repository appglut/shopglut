<?php
/**
 * Product Tabs on the shop side: script, looks, expanded view and shortcodes.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Tabs_Display class.
 */
class ShopGlut_Product_Tabs_Display {

	/** @var ShopGlut_Module_Product_Tabs */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_shortcode( 'shopglut_tab', array( $this, 'tab' ) );
		add_shortcode( 'shopglut_tab_group', array( $this, 'group' ) );
		add_shortcode( 'shopglut_product_meta', array( $this, 'meta' ) );
		add_shortcode( 'shopglut_product_field', array( $this, 'field' ) );
		foreach ( array( 'description', 'additional_information' ) as $tab ) {
			add_filter( 'woocommerce_product_' . $tab . '_heading', array( $this, 'heading' ) );
		}
	}

	/** A setting of the design in use. */
	private function opt( $key, $default = '' ) {
		return ShopGlut_Product_Tabs_Templates::value( $key, $default );
	}

	/** Heading inside a standard tab. */
	public function heading( $heading ) {
		return $this->opt( 'hide_headings' ) ? '' : $heading;
	}

	/** Width up to which a screen counts as small. */
	private function breakpoint() {
		return max( 320, absint( $this->opt( 'breakpoint', 768 ) ) );
	}

	/** Screens on which the tabs take a form (accordion, expand, scroll), as a media query. Empty: none. */
	private function screens( $form ) {
		$wide  = $form === $this->opt( 'desktop' );
		$small = $form === $this->opt( 'phone' );
		$at    = $this->breakpoint();
		if ( $wide && $small ) {
			return 'all';
		}
		return $wide ? '(min-width:' . ( $at + 1 ) . 'px)' : ( $small ? '(max-width:' . $at . 'px)' : '' );
	}

	/** CSS built from the design's settings, for WooCommerce's tabs and for those a ShopGlut page design draws. */
	public function css() {
		$layout = ShopGlut_Product_Tabs_Templates::active_layout();
		if ( ! $layout ) {
			return '';
		}
		$drawn  = (bool) ShopGlut_Product_Tabs_Templates::active_design();
		$box    = '.woocommerce div.product .woocommerce-tabs.woocommerce-tabs'; // Twice: over WooCommerce's and the theme's rules.
		$tabs   = "$box ul.tabs";
		$design = '.sg-design.sgt .sgd-tabs.sgd-tabs';
		$head   = "$design .th>button";
		$css    = $drawn ? ShopGlut_Product_Tabs_Templates::css( $layout ) : '';

		if ( ! $drawn ) {
			$reset = "$tabs{padding:0;border:0;overflow:visible}$tabs::before{display:none}$tabs li{margin:0;padding:0;border:0;border-radius:0;background:none}$tabs li::before,$tabs li::after{display:none}$tabs li a{display:block;padding:10px 18px}";
			$looks = array(
				'connected' => "$reset$tabs li a{border:1px solid rgba(0,0,0,.15);margin-right:-1px}$tabs li.active a{border-bottom-color:transparent}$box .woocommerce-Tabs-panel{border:1px solid rgba(0,0,0,.15);padding:20px;margin-top:-1px}"
					. "$head{border:1px solid rgba(0,0,0,.15);margin:0 -1px 0 0;padding:10px 18px}$head.on{border-bottom-color:transparent}",
				'contrast'  => "$reset$tabs li a{background:rgba(0,0,0,.06)}$tabs li.active a{background:#1d2327;color:#fff}"
					. "$head{background:rgba(0,0,0,.06);padding:10px 18px;border:0}$head.on{background:#1d2327;color:#fff}",
			);
			$css  .= $looks[ (string) $this->opt( 'look' ) ] ?? '';
			$rules = array(
				'bg'       => array( "$tabs li a,$head,$design summary", 'background' ),
				'panel_bg' => array( "$box .woocommerce-Tabs-panel,$design .pane,$design details>div,$design .stacksec>div", 'background' ),
				'text'     => array( "$tabs li a,$head,$design summary", 'color' ),
				'on_text'  => array( "$tabs li.active a,$head.on,$design details[open]>summary", 'color' ),
			);
			foreach ( $rules as $key => $rule ) {
				$color = sanitize_hex_color( (string) $this->opt( $key ) );
				$css  .= $color ? "{$rule[0]}{{$rule[1]}:$color}" : '';
			}
			$size = absint( $this->opt( 'size' ) );
			$css .= $size ? "$tabs li a,$head,$design summary{font-size:{$size}px}" : '';
		}

		$layout = (string) $this->opt( 'layout' );
		if ( in_array( $layout, array( 'vertical-left', 'vertical-right' ), true ) ) {
			$side = 'vertical-right' === $layout ? 'row-reverse' : 'row';
			$css .= "@media(min-width:769px){{$box}{display:flex;flex-direction:$side;gap:24px;align-items:flex-start}$tabs{flex:0 0 220px;display:block!important;margin:0 0 20px}$tabs li{display:block;float:none;margin:0 0 4px}$tabs li a{display:block}$box .woocommerce-Tabs-panel{flex:1;min-width:0;margin:0;float:none;width:auto}"
				. "$design{display:flex;flex-direction:$side;gap:24px;align-items:flex-start}$design .th{flex:0 0 220px;display:flex;flex-direction:column}$design .tb{flex:1;min-width:0}}";
		}
		$align = (string) $this->opt( 'align' );
		if ( in_array( $align, array( 'flex-start', 'center', 'flex-end' ), true ) ) {
			$css .= "$tabs,$design .th{display:flex;flex-wrap:wrap;justify-content:$align}";
		} elseif ( 'justify' === $align ) {
			$css .= "$tabs{display:flex;flex-wrap:wrap}$tabs li{flex:1;text-align:center}$design .th{display:flex}$head{flex:1}";
		}

		$screens = $this->screens( 'expand' );
		if ( $screens ) {
			$css .= "@media $screens{{$box},$design{display:block}$tabs.tabs.tabs,$design.sgd-tabs .th{display:none!important}$box .woocommerce-Tabs-panel,$design .pane{display:block!important;box-sizing:border-box;float:none!important;width:100%!important;margin-bottom:32px}}";
		}
		$screens = $this->screens( 'scroll' );
		if ( $screens ) {
			$css .= "@media $screens{{$tabs}.tabs.tabs,$design.sgd-tabs .th{display:flex!important;flex-flow:row nowrap;justify-content:flex-start;overflow:auto hidden;scrollbar-width:thin;scroll-snap-type:x proximity}$tabs li,$head{flex:0 0 auto;white-space:nowrap;scroll-snap-align:start}}";
		}
		if ( $this->opt( 'tables' ) ) {
			$css .= '.sg-tab-content table{display:block;overflow-x:auto;border-collapse:collapse}.sg-tab-content th{background:rgba(0,0,0,.08)}.sg-tab-content th,.sg-tab-content td{padding:8px 12px;border:1px solid rgba(0,0,0,.12)}.sg-tab-content tr:nth-child(even) td{background:rgba(0,0,0,.03)}';
		}
		return $css . str_replace( '<', '', wp_strip_all_tags( (string) $this->opt( 'custom_css' ) ) );
	}

	public function assets() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$url = plugins_url( 'assets/', __DIR__ );
		$dir = dirname( __DIR__ ) . '/assets/';
		wp_enqueue_script( 'sg-product-tabs', $url . 'tabs.js', array(), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'tabs.js' ), true );
		wp_localize_script(
			'sg-product-tabs',
			'sgProductTabs',
			array(
				'accordion' => $this->screens( 'accordion' ),
				'hover'     => 'hover' === $this->opt( 'event' ) ? 1 : 0,
				'first'     => sanitize_title( (string) $this->opt( 'open_first' ) ),
			)
		);
		wp_enqueue_style( 'sg-product-tabs', $url . 'tabs.css', array(), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'tabs.css' ) );
		if ( ShopGlut_Product_Tabs_Templates::active_layout() ) {
			wp_enqueue_style( 'dashicons' );
		}
		wp_add_inline_style( 'sg-product-tabs', $this->css() );
	}

	/** A published saved tab's content, if the visitor may see it. */
	private function content( $id ) {
		static $open = array();
		$post = get_post( $id );
		if ( ! $post || ShopGlut_Module_Product_Tabs::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status || isset( $open[ $id ] )
			|| ! ShopGlut_Module_Product_Tabs::visitor_allowed( ShopGlut_Module_Product_Tabs::tab_data( $id ) ) ) {
			return '';
		}
		// A tab that contains its own shortcode must not repeat for ever.
		$open[ $id ] = true;
		$html        = ShopGlut_Product_Rules::html( $post->post_content );
		unset( $open[ $id ] );
		return $html;
	}

	/** [shopglut_tab id=""]: one saved tab's content. */
	public function tab( $atts ) {
		$html = $this->content( absint( $atts['id'] ?? 0 ) );
		return $html ? '<div class="sg-tab-content">' . $html . '</div>' : '';
	}

	/** [shopglut_tab_group ids="1,2"]: saved tabs as tabs on any page. */
	public function group( $atts ) {
		static $n = 0;
		++$n;
		$nav    = '';
		$panels = '';
		foreach ( ShopGlut_Product_Rules::ids( $atts['ids'] ?? '' ) as $id ) {
			$html = $this->content( $id );
			if ( '' === $html ) {
				continue;
			}
			$data    = ShopGlut_Module_Product_Tabs::tab_data( $id );
			$title   = trim( $data['icon'] . ' ' . ( $data['label'] ? $data['label'] : get_post_field( 'post_title', $id ) ) );
			$key     = "sg-group-$n-$id";
			$first   = '' === $nav;
			$nav    .= '<button type="button" role="tab" aria-controls="' . esc_attr( $key ) . '" aria-selected="' . ( $first ? 'true' : 'false' ) . '">' . esc_html( $title ) . '</button>';
			$panels .= '<div role="tabpanel" id="' . esc_attr( $key ) . '"' . ( $first ? '' : ' hidden' ) . '>' . $html . '</div>';
		}
		if ( '' === $nav ) {
			return '';
		}
		wp_enqueue_script( 'sg-tab-group', plugins_url( 'assets/group.js', __DIR__ ), array(), SHOPGLUT_VERSION, true );
		wp_enqueue_style( 'sg-product-tabs', plugins_url( 'assets/tabs.css', __DIR__ ), array(), SHOPGLUT_VERSION );
		return '<div class="sg-tab-group"><div role="tablist">' . $nav . '</div>' . $panels . '</div>';
	}

	/** [shopglut_product_meta key=""]: a public custom field of the current product. */
	public function meta( $atts ) {
		global $product;
		$key = (string) ( $atts['key'] ?? '' );
		// Keys that start with "_" are private (cost, download paths, ...).
		if ( ! $product instanceof WC_Product || '' === $key || '_' === $key[0] ) {
			return '';
		}
		$value = $product->get_meta( $key );
		return esc_html( (string) apply_filters( 'shopglut_field_text', is_scalar( $value ) ? (string) $value : '', $key, $product->get_id() ) );
	}

	/** [shopglut_product_field name="sku"]: a basic value of the current product. */
	public function field( $atts ) {
		global $product;
		$name    = (string) ( $atts['name'] ?? '' );
		$allowed = array( 'name', 'sku', 'price', 'regular_price', 'sale_price', 'stock_quantity', 'stock_status', 'weight', 'length', 'width', 'height' );
		if ( ! $product instanceof WC_Product || ! in_array( $name, $allowed, true ) ) {
			return '';
		}
		return esc_html( (string) $product->{"get_$name"}() );
	}
}
