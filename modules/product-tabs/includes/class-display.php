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
		if ( $this->opt( 'hide_headings', 0 ) ) {
			add_filter( 'woocommerce_product_description_heading', '__return_empty_string' );
			add_filter( 'woocommerce_product_additional_information_heading', '__return_empty_string' );
		}
	}

	private function opt( $key, $default = '' ) {
		$layout = ShopGlut_Product_Tabs_Templates::active_layout();
		if ( $layout ) {
			// A tab design's settings replace the look settings of the module; its template draws the look.
			$own = ShopGlut_Product_Tabs_Templates::values( $layout );
			$map = array( 'layout' => 'layout', 'align' => 'align', 'tab_color' => 'text', 'tab_active_color' => 'on_text' );
			if ( 'look' === $key ) {
				return '';
			}
			if ( isset( $map[ $key ] ) ) {
				return $own[ $map[ $key ] ] ?? '';
			}
		}
		return shopglut_get_module_setting( 'product-tabs', $key, $default );
	}

	/** CSS built from the display settings. */
	public function css() {
		$box    = '.woocommerce div.product .woocommerce-tabs';
		$tabs   = "$box ul.tabs";
		$reset  = "$tabs{padding:0;border:0;overflow:visible}$tabs::before{display:none}$tabs li{margin:0;padding:0;border:0;border-radius:0;background:none}$tabs li::before,$tabs li::after{display:none}$tabs li a{display:block;padding:10px 18px}";
		$looks  = array(
			'connected' => "$reset$tabs li a{border:1px solid rgba(0,0,0,.15);margin-right:-1px}$tabs li.active a{border-bottom-color:transparent}$box .woocommerce-Tabs-panel{border:1px solid rgba(0,0,0,.15);padding:20px;margin-top:-1px}",
			'contrast'  => "$reset$tabs li a{background:rgba(0,0,0,.06)}$tabs li.active a{background:#1d2327;color:#fff}",
		);
		$css    = $looks[ (string) $this->opt( 'look' ) ] ?? '';
		$layout = (string) $this->opt( 'layout' );
		if ( in_array( $layout, array( 'vertical-left', 'vertical-right' ), true ) ) {
			$flip = 'vertical-right' === $layout ? 'flex-direction:row-reverse;' : '';
			$css .= "@media(min-width:769px){{$box}{display:flex;{$flip}gap:24px;align-items:flex-start}$tabs{flex:0 0 220px;display:block!important;margin:0 0 20px}$tabs li{display:block;float:none;margin:0 0 4px}$tabs li a{display:block}$box .woocommerce-Tabs-panel{flex:1;min-width:0;margin:0;float:none;width:auto}}";
		}
		$align  = (string) $this->opt( 'align' );
		if ( in_array( $align, array( 'flex-start', 'center', 'flex-end' ), true ) ) {
			$css .= "$tabs{display:flex;flex-wrap:wrap;justify-content:$align}";
		} elseif ( 'justify' === $align ) {
			$css .= "$tabs{display:flex;flex-wrap:wrap}$tabs li{flex:1;text-align:center}";
		}
		foreach ( array( 'tab_color' => "$tabs li a", 'tab_active_color' => "$tabs li.active a" ) as $key => $selector ) {
			$color = sanitize_hex_color( (string) $this->opt( $key ) );
			if ( $color ) {
				$css .= "$selector{color:$color}";
			}
		}
		$expand = "$tabs{display:none!important}$box .woocommerce-Tabs-panel{display:block!important;float:none!important;width:100%!important;margin-bottom:32px}";
		if ( $this->opt( 'expand_desktop', 0 ) ) {
			$css .= "@media(min-width:769px){{$expand}}";
		}
		if ( $this->opt( 'expand_mobile', 0 ) ) {
			$css .= "@media(max-width:768px){{$expand}}";
		}
		$side = 'vertical-right' === $layout ? 'row-reverse' : 'row';
		if ( in_array( $layout, array( 'vertical-left', 'vertical-right' ), true ) ) {
			$css .= "@media(min-width:769px){.sg-design.sgt .sgd-tabs.sgd-tabs{display:flex;flex-direction:$side;gap:24px;align-items:flex-start}.sg-design.sgt .sgd-tabs.sgd-tabs .th{flex:0 0 220px;display:flex;flex-direction:column}.sg-design.sgt .sgd-tabs.sgd-tabs .tb{flex:1;min-width:0}}";
		}
		// The same choices for the tabs a ShopGlut product design draws.
		$design = '.sg-design.sgt .sgd-tabs.sgd-tabs';
		$head   = "$design .th>button";
		$looks  = array(
			'connected' => "$head{border:1px solid rgba(0,0,0,.15);margin:0 -1px 0 0;padding:10px 18px}$head.on{border-bottom-color:transparent}",
			'contrast'  => "$head{background:rgba(0,0,0,.06);padding:10px 18px;border:0}$head.on{background:#1d2327;color:#fff}",
		);
		$css   .= $looks[ (string) $this->opt( 'look' ) ] ?? '';
		if ( in_array( $align, array( 'flex-start', 'center', 'flex-end' ), true ) ) {
			$css .= "$design .th{display:flex;flex-wrap:wrap;justify-content:$align}";
		} elseif ( 'justify' === $align ) {
			$css .= "$design .th{display:flex}$head{flex:1}";
		}
		foreach ( array( 'tab_color' => "$head,$design summary", 'tab_active_color' => "$head.on,$design details[open]>summary" ) as $key => $selector ) {
			$color = sanitize_hex_color( (string) $this->opt( $key ) );
			if ( $color ) {
				$css .= "$selector{color:$color}";
			}
		}
		$expand = "$design .th{display:none!important}$design .pane{display:block!important;margin-bottom:32px}";
		if ( $this->opt( 'expand_desktop', 0 ) ) {
			$css .= "@media(min-width:769px){{$expand}}";
		}
		if ( $this->opt( 'expand_mobile', 0 ) ) {
			$css .= "@media(max-width:768px){{$expand}}";
		}
		if ( $this->opt( 'tables', 0 ) ) {
			$css .= '.sg-tab-content table{display:block;overflow-x:auto;border-collapse:collapse}.sg-tab-content th{background:rgba(0,0,0,.08)}.sg-tab-content th,.sg-tab-content td{padding:8px 12px;border:1px solid rgba(0,0,0,.12)}.sg-tab-content tr:nth-child(even) td{background:rgba(0,0,0,.03)}';
		}
		$layout = ShopGlut_Product_Tabs_Templates::active_layout();
		if ( $layout ) {
			$css = ShopGlut_Product_Tabs_Templates::css( $layout ) . $css;
		}
		return $css . str_replace( '<', '', wp_strip_all_tags( (string) $this->opt( 'custom_css' ) ) );
	}

	public function assets() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$url = plugins_url( 'assets/', __DIR__ );
		wp_enqueue_script( 'sg-product-tabs', $url . 'tabs.js', array(), SHOPGLUT_VERSION, true );
		wp_localize_script(
			'sg-product-tabs',
			'sgProductTabs',
			array(
				'accordion' => $this->opt( 'accordion', 0 ) ? max( 320, absint( $this->opt( 'breakpoint', 768 ) ) ) : 0,
				'hover'     => 'hover' === $this->opt( 'event' ) ? 1 : 0,
				'first'     => sanitize_key( (string) $this->opt( 'open_first' ) ),
			)
		);
		wp_enqueue_style( 'sg-product-tabs', $url . 'tabs.css', array(), SHOPGLUT_VERSION );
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
