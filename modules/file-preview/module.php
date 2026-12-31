<?php
/**
 * File Preview: customers look inside a product's files (PDF, Word, Excel, PowerPoint, text, images, video, audio)
 * before they buy, on the product page, in a popup from product cards, or anywhere with a shortcode.
 * It is our LayoutGlut plugin as a module; files saved with LayoutGlut are read too.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-files.php';
require_once __DIR__ . '/includes/class-view.php';
require_once __DIR__ . '/includes/class-layoutglut.php';

/**
 * ShopGlut_Module_File_Preview class.
 */
class ShopGlut_Module_File_Preview extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	/** @var array Viewer files by product ID. */
	private $files = array();

	/** @var int Product whose shop card already has its button. */
	private $card_done = 0;

	public function id() {
		return 'file-preview';
	}

	public function info() {
		return array(
			'title'       => __( 'File Preview', 'shopglut' ),
			'description' => __( 'Customers look inside a product\'s PDF, Word, Excel, image, video and other files before they buy.', 'shopglut' ),
			'icon'        => 'faEye',
			'category'    => 'product',
			'layouts'      => true,
			'single_design' => true,
			'wide_cards'   => true,
			'layout_label' => __( 'Template', 'shopglut' ),
			'layouts_label' => __( 'Templates', 'shopglut' ),
			'order'       => 77,
			'default_on'  => false,
			'features'    => array(
				__( 'PDF, Word, Excel, PowerPoint, text, images, video and audio', 'shopglut' ),
				__( 'In a product tab, under add to cart, or together with the product pictures in one gallery', 'shopglut' ),
				__( 'Preview button on product cards that opens a popup', 'shopglut' ),
				__( 'Show only the first pages of a PDF', 'shopglut' ),
				__( '15 free templates with Preview and Customize, 20 more in Pro', 'shopglut' ),
			),
		);
	}

	public function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'file-preview', $key, $default );
	}

	/** Whether our stand-alone LayoutGlut plugin is active: it then draws the previews (class-layoutglut.php). */
	public static function standalone() {
		return defined( 'LAYOUTGLUT_VERSION' );
	}

	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		$this->kit()->boot();
		add_shortcode( 'shopglut_file_preview', array( $this, 'shortcode' ) );
		add_filter( 'woocommerce_product_tabs', array( $this, 'tab' ), 25 );
		add_filter( 'shopglut_design_card_actions', array( $this, 'design_card' ), 20, 3 );
		add_filter( 'shopglut_quick_view_cart_html', array( $this, 'quick_view' ), 10, 2 );
		add_action( 'shopglut_quick_view_assets', array( $this, 'enqueue' ) );
		if ( self::standalone() ) {
			ShopGlut_File_Preview_LayoutGlut::boot();
			return;
		}
		add_action( 'activated_plugin', array( 'ShopGlut_File_Preview_LayoutGlut', 'activated' ) );
		add_action( 'wp_ajax_shopglut_preview_files', array( $this, 'ajax_files' ) );
		add_action( 'wp_ajax_nopriv_shopglut_preview_files', array( $this, 'ajax_files' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'page_assets' ), 20 );
		add_action( 'wp', array( $this, 'place' ) );
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_File_Preview_Admin();
		}
	}

	/* ---------------------------------------------------------------------
	 * Files
	 * ------------------------------------------------------------------- */

	/**
	 * Files a visitor can open, once per request.
	 *
	 * @param WC_Product $product Product.
	 * @return array
	 */
	private function files( $product ) {
		$id = $product->get_id();
		if ( self::standalone() ) {
			return ShopGlut_File_Preview_LayoutGlut::active() ? LayoutGlut_Frontend::files( $id ) : array();
		}
		if ( ! isset( $this->files[ $id ] ) ) {
			$this->files[ $id ] = ShopGlut_File_Preview_Files::items( $id ) ? ShopGlut_File_Preview_Files::for_viewer( $id ) : array();
		}
		return $this->files[ $id ];
	}

	/**
	 * Whether a product shows its files in a place. The product's own choice beats the settings.
	 *
	 * @param WC_Product|mixed $product Product.
	 * @param string           $where   product | shop.
	 * @param string           $list    Product list of a card: shop | archive | search | related | home | quick_view.
	 * @return bool
	 */
	private function shows( $product, $where, $list = '' ) {
		if ( ! $product instanceof WC_Product || ShopGlut_Design_Modules::hidden( 'file-preview' ) || ! $this->files( $product ) ) {
			return false;
		}
		if ( self::standalone() ) {
			return ShopGlut_File_Preview_LayoutGlut::shows( $product->get_id(), $where, $list ) && ( 'product' !== $where || 'shortcode' !== $this->opt( 'position', 'tab' ) );
		}
		$own  = ShopGlut_File_Preview_Files::display( $product->get_id() )[ $where ];
		$show = 'show' === $own;
		if ( 'default' === $own ) {
			if ( 'product' === $where ) {
				$show = 'shortcode' !== $this->opt( 'position', 'tab' );
			} else {
				$show = 'quick_view' === $list ? $this->opt( 'quick_view', 1 ) : ( $this->opt( 'cards', 1 ) && $this->opt( 'on_' . $list, 1 ) );
			}
		}
		/**
		 * Whether a product shows its preview files.
		 *
		 * @param bool       $show    Show.
		 * @param WC_Product $product Product.
		 * @param string     $where   product | shop.
		 */
		return (bool) apply_filters( 'shopglut_file_preview_show', $show, $product, $where );
	}

	/** Which product list is being drawn. */
	private static function current_list() {
		if ( is_search() ) {
			return 'search';
		}
		if ( is_shop() ) {
			return 'shop';
		}
		if ( is_product_taxonomy() ) {
			return 'archive';
		}
		return is_front_page() ? 'home' : 'related';
	}

	/** The viewer's file list. Public, and asked for when a preview opens, so a page cache cannot make it old. */
	public function ajax_files() {
		// phpcs:ignore WordPress.Security.NonceVerification -- Public read of published products; for_viewer() checks access.
		$product = wc_get_product( isset( $_REQUEST['product_id'] ) ? absint( $_REQUEST['product_id'] ) : 0 );
		$files   = $product ? $this->files( $product ) : array();
		if ( ! $files ) {
			wp_send_json_error( array( 'message' => __( 'No preview available for this product.', 'shopglut' ) ), 404 );
		}
		nocache_headers();
		/**
		 * What the viewer receives.
		 *
		 * @param array      $response product (id, name, url), files.
		 * @param WC_Product $product  Product.
		 */
		wp_send_json_success(
			apply_filters(
				'shopglut_file_preview_response',
				array(
					'product' => array(
						'id'   => $product->get_id(),
						'name' => wp_strip_all_tags( $product->get_name() ),
						'url'  => get_permalink( $product->get_id() ),
					),
					'files'   => $files,
				),
				$product
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------- */

	private function register_assets() {
		$ver = function ( $file ) {
			return SHOPGLUT_VERSION . '.' . filemtime( $this->dir . 'assets/' . $file );
		};
		wp_register_style( 'sg-file-preview', $this->url . 'assets/viewer.css', array(), $ver( 'viewer.css' ) );
		wp_register_script( 'sg-file-preview', $this->url . 'assets/viewer.js', array(), $ver( 'viewer.js' ), true );
		wp_localize_script(
			'sg-file-preview',
			'sgFilePreview',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'timeout'      => max( 3, absint( $this->opt( 'load_timeout', 12 ) ) ),
				'showOpenLink' => $this->opt( 'open_link', 1 ) ? 'yes' : 'no', // wp_localize_script turns false into text.
				'vendorUrl'    => $this->url . 'assets/vendor/',
				'vendorVer'    => $ver( 'vendor/xlsx.full.min.js' ),
				'pdfVer'       => $ver( 'vendor/pdfjs/pdf.min.js' ),
				'sitePublic'   => ShopGlut_File_Preview_Files::site_is_public() ? 'yes' : 'no',
				'i18n'         => array(
					'close'       => __( 'Close', 'shopglut' ),
					'fullscreen'  => __( 'Full screen', 'shopglut' ),
					'open'        => __( 'Open in new tab', 'shopglut' ),
					'loading'     => __( 'Loading preview…', 'shopglut' ),
					'slow'        => __( 'The preview is taking longer than usual.', 'shopglut' ),
					'reload'      => __( 'Reload preview', 'shopglut' ),
					'error'       => __( 'This file could not be previewed.', 'shopglut' ),
					'noFiles'     => __( 'No preview available for this product.', 'shopglut' ),
					'unsupported' => __( 'This file type cannot be previewed here.', 'shopglut' ),
					'files'       => __( 'Files', 'shopglut' ),
					'notPublic'   => __( 'This file type needs a site that is reachable from the internet. Open the file to view it.', 'shopglut' ),
					'download'    => __( 'Open file', 'shopglut' ),
					'previous'    => __( 'Previous file', 'shopglut' ),
					'next'        => __( 'Next file', 'shopglut' ),
					/* translators: 1: pages shown, 2: pages in the file */
					'firstPages'  => __( 'This preview shows the first %1$d of %2$d pages.', 'shopglut' ),
				),
			)
		);
		wp_add_inline_style( 'sg-file-preview', $this->css() );
	}

	/** Colors and sizes from the settings. Without a color, the page design's own accent is used. */
	private function css() {
		$vars = '--sgfp-height:' . min( 2000, max( 240, absint( $this->opt( 'height', 640 ) ) ) ) . 'px;--sgfp-modal-width:' . min( 2400, max( 400, absint( $this->opt( 'popup_width', 1000 ) ) ) ) . 'px;';
		foreach ( array( 'accent' => '--sgfp-accent', 'button_text_color' => '--sgfp-btn-text' ) as $key => $var ) {
			$color = sanitize_hex_color( (string) $this->opt( $key, '' ) );
			$vars .= $color ? $var . ':' . $color . ';' : '';
		}
		// On the own pages of a ShopGlut theme: the theme's color. A page design brings its color itself (--acc).
		if ( ! sanitize_hex_color( (string) $this->opt( 'accent', '' ) ) ) {
			$theme = ShopGlut_Theme::package_data( get_template() );
			$color = sanitize_hex_color( (string) ( $theme['style']['accent'] ?? '' ) );
			$vars .= $color ? '--sgfp-accent:var(--acc,' . $color . ');' : '';
		}
		$radius = (string) $this->opt( 'radius', '' );
		$vars  .= '' !== $radius ? '--sgfp-radius:' . min( 40, absint( $radius ) ) . 'px;' : '';
		return '.sgfp{' . $vars . '}' . wp_strip_all_tags( (string) $this->opt( 'custom_css', '' ) );
	}

	/** Load the viewer. Safe while the page is being printed. */
	public function enqueue() {
		if ( self::standalone() ) {
			if ( ShopGlut_File_Preview_LayoutGlut::active() ) {
				LayoutGlut_Frontend::enqueue();
			}
			return;
		}
		if ( ! wp_script_is( 'sg-file-preview', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'sg-file-preview' );
		wp_enqueue_script( 'sg-file-preview' );
		/** The viewer is loaded: add-ons load their renderers here (dependency: sg-file-preview). */
		if ( ! did_action( 'shopglut_file_preview_assets' ) ) {
			do_action( 'shopglut_file_preview_assets' );
		}
	}

	/** Product pages with files get the styles in the head. */
	public function page_assets() {
		if ( is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product && $this->files( $product ) ) {
				$this->enqueue();
			}
		}
	}

	/* ---------------------------------------------------------------------
	 * Output
	 * ------------------------------------------------------------------- */

	/**
	 * The file list of a product.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $args    Overrides: look, mode, heading.
	 * @return string
	 */
	private function section( $product, $args = array() ) {
		$files = $this->files( $product );
		if ( ! $files ) {
			return '';
		}
		$this->enqueue();
		if ( self::standalone() ) {
			return LayoutGlut_Frontend::section( $product->get_id(), array_intersect_key( $args, array( 'mode' => 1, 'heading' => 1 ) ) );
		}
		return ShopGlut_File_Preview_View::section(
			$product,
			$files,
			$args + array(
				'look'    => (string) $this->opt( 'list_look', 'classic' ),
				'mode'    => (string) $this->opt( 'open_mode', 'inline' ),
				'heading' => (string) $this->opt( 'heading', __( 'Preview files', 'shopglut' ) ),
				'icons'   => (bool) $this->opt( 'icons', 1 ),
				'sizes'   => (bool) $this->opt( 'sizes', 1 ),
			)
		);
	}

	private function gallery( $product ) {
		$this->enqueue();
		if ( self::standalone() ) {
			return LayoutGlut_Frontend::gallery( $product->get_id() );
		}
		return ShopGlut_File_Preview_View::gallery( $product, $this->files( $product ), (string) $this->opt( 'gallery_look', 'below' ), 'files' === $this->opt( 'gallery_first', 'images' ) );
	}

	private function button( $product, $text = '' ) {
		$this->enqueue();
		if ( self::standalone() ) {
			return LayoutGlut_Frontend::button( $product->get_id(), $text );
		}
		return ShopGlut_File_Preview_View::button( $product, (string) $this->opt( 'button_look', 'solid' ), '' !== $text ? $text : (string) $this->opt( 'button_text', __( 'Preview', 'shopglut' ) ) );
	}

	/** Where the files of the current product page go. "Always show" on a product needs a place, so it uses the tab. */
	private function position() {
		$position = (string) $this->opt( 'position', 'tab' );
		return in_array( $position, array( 'summary', 'before_tabs', 'after_tabs', 'gallery' ), true ) ? $position : 'tab';
	}

	/* ---------------------------------------------------------------------
	 * The theme's own pages
	 * ------------------------------------------------------------------- */

	public function place() {
		$places = array(
			'summary'     => array( 'woocommerce_single_product_summary', 35 ),
			'before_tabs' => array( 'woocommerce_after_single_product_summary', 5 ),
			'after_tabs'  => array( 'woocommerce_after_single_product_summary', 12 ),
		);
		$position = $this->position();
		if ( isset( $places[ $position ] ) ) {
			add_action( $places[ $position ][0], array( $this, 'hook_section' ), $places[ $position ][1] );
		} elseif ( 'gallery' === $position ) {
			add_action( 'woocommerce_before_single_product_summary', array( $this, 'hook_gallery' ), 19 );
			add_filter( 'render_block_woocommerce/product-image-gallery', array( $this, 'block_gallery' ) );
			add_filter( 'render_block_woocommerce/product-gallery', array( $this, 'block_gallery' ) );
		}
		if ( 'title' === $this->opt( 'card_position', 'cart' ) ) {
			add_action( 'woocommerce_after_shop_loop_item_title', array( $this, 'hook_card' ), 4 );
			return;
		}
		add_action( 'woocommerce_after_shop_loop_item', array( $this, 'hook_card' ), 15 );
	}

	public function hook_section() {
		global $product;
		if ( ! ShopGlut_Slots::held( 'file-preview' ) && $this->shows( $product, 'product' ) ) {
			echo $this->section( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ShopGlut_File_Preview_View.
		}
	}

	/** Pictures and files in one gallery, instead of the theme's. Products without files keep the theme's. */
	public function hook_gallery() {
		global $product;
		// Block themes also fire this hook, above the page; there the gallery block is replaced (block_gallery()).
		if ( ! shopglut_classic_hooks() || ShopGlut_Slots::held( 'file-preview' ) || ! $this->shows( $product, 'product' ) ) {
			return;
		}
		remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
		echo '<div class="woocommerce-product-gallery images sgfp-theme-gallery">' . $this->gallery( $product ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ShopGlut_File_Preview_View.
	}

	public function block_gallery( $html ) {
		$product = is_product() ? wc_get_product( get_queried_object_id() ) : null;
		return $this->shows( $product, 'product' ) ? $this->gallery( $product ) : $html;
	}

	public function hook_card() {
		global $product;
		if ( ! ShopGlut_Slots::held( 'file-preview' ) && $this->shows( $product, 'shop', self::current_list() ) ) {
			echo $this->button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ShopGlut_File_Preview_View.
		}
	}

	/** The product tab, on theme pages and page designs. */
	public function tab( $tabs ) {
		global $product;
		// On the theme's own pages an active LayoutGlut places the files itself.
		if ( self::standalone() && ! ShopGlut_Slots::held( 'file-preview' ) ) {
			return $tabs;
		}
		if ( 'tab' === $this->position() && $this->shows( $product, 'product' ) ) {
			$tabs['sg_files'] = array(
				'title'    => (string) $this->opt( 'tab_title', __( 'File Preview', 'shopglut' ) ),
				'priority' => absint( $this->opt( 'tab_order', 25 ) ),
				'callback' => function () use ( $product ) {
					echo $this->section( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ShopGlut_File_Preview_View.
				},
			);
		}
		return $tabs;
	}

	/* ---------------------------------------------------------------------
	 * ShopGlut page designs and themes
	 * ------------------------------------------------------------------- */

	public function design_slots() {
		return array( 'file_preview' => array( $this, 'design_place' ) );
	}

	/**
	 * The files at the place chosen in the settings.
	 *
	 * @param WC_Product|null      $product Product.
	 * @param ShopGlut_Design_View $view    View.
	 * @param string               $spot    replace (the pictures) | summary | before_tabs | after_tabs.
	 * @return string
	 */
	public function design_place( $product, $view, $spot ) {
		$position = $this->position();
		// A layout without tabs shows the files where its tabs would be.
		if ( 'tab' === $position && ( ! $view->r( 'tabs', 'underline' ) || ! $view->show( 'tabs' ) ) ) {
			$position = 'before_tabs';
		}
		$wanted = 'gallery' === $position ? 'replace' : $position;
		if ( $spot !== $wanted || ! $this->shows( $product, 'product' ) ) {
			return '';
		}
		return 'replace' === $spot ? $this->gallery( $product ) : $this->section( $product );
	}

	/**
	 * The button on a product card of a page design or of a theme's home page.
	 *
	 * @param string               $html Buttons.
	 * @param WC_Product           $p    Product.
	 * @param ShopGlut_Design_View $view View.
	 * @return string
	 */
	public function design_card( $html, $p, $view ) {
		return $view->has_slot( 'card_file_preview' ) && $this->shows( $p, 'shop', self::current_list() ) ? $html . $this->button( $p ) : $html;
	}

	/** The button under add to cart in the Quick View popup. */
	public function quick_view( $html, $p ) {
		return $this->shows( $p, 'shop', 'quick_view' ) ? $html . $this->button( $p ) : $html;
	}

	/**
	 * Shortcode [shopglut_file_preview id="" mode="inline|modal|button" look="" heading="" text=""].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$given = (array) $atts;
		$atts  = shortcode_atts( array( 'id' => 0, 'mode' => '', 'look' => '', 'heading' => '', 'text' => '' ), $given, 'shopglut_file_preview' );
		return $this->shortcode_for_product(
			array( 'id' => $atts['id'] ),
			function () use ( $atts, $given ) {
				global $product;
				if ( ! $this->files( $product ) ) {
					return;
				}
				$args = array_filter( array( 'look' => sanitize_key( $atts['look'] ), 'mode' => sanitize_key( $atts['mode'] ) ) );
				if ( isset( $given['heading'] ) ) {
					$args['heading'] = sanitize_text_field( $atts['heading'] );
				}
				echo 'button' === $atts['mode'] ? $this->button( $product, sanitize_text_field( $atts['text'] ) ) : $this->section( $product, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ShopGlut_File_Preview_View.
			}
		);
	}

	/** The file list with sample files, for the template's demo page. */
	public function demo() {
		if ( ! wp_script_is( 'sg-file-preview', 'registered' ) ) {
			$this->register_assets();
		}
		$files = array();
		foreach ( array( array( __( 'Assembly guide', 'shopglut' ), 'pdf', 'pdf', '2 MB' ), array( __( 'Sizes and weights', 'shopglut' ), 'xlsx', 'excel', '48 KB' ), array( __( 'Care instructions', 'shopglut' ), 'docx', 'word', '120 KB' ) ) as $i => $one ) {
			$files[] = array( 'key' => 'f' . $i, 'label' => $one[0], 'ext' => $one[1], 'group' => $one[2], 'size' => $one[3], 'renderer' => 'image', 'url' => ShopGlut_Kit::sample_image( $i + 1 ), 'open_url' => '' );
		}
		// The viewer asks the server for the files of a product: the sample answers by itself.
		wp_add_inline_script( 'sg-file-preview', 'window.fetch=function(){return Promise.resolve(new Response(' . wp_json_encode( wp_json_encode( array( 'success' => true, 'data' => array( 'product' => array( 'id' => 1 ), 'files' => $files ) ) ), JSON_HEX_TAG | JSON_HEX_AMP ) . '))};', 'before' );
		wp_enqueue_style( 'sg-file-preview' );
		wp_enqueue_script( 'sg-file-preview' );
		$p    = ShopGlut_Kit::sample( 1 );
		$html = ShopGlut_File_Preview_View::section(
			$p,
			$files,
			array(
				'look'    => (string) $this->opt( 'list_look', 'classic' ),
				'mode'    => (string) $this->opt( 'open_mode', 'inline' ),
				'heading' => (string) $this->opt( 'heading', __( 'Preview files', 'shopglut' ) ),
				'icons'   => (bool) $this->opt( 'icons', 1 ),
				'sizes'   => (bool) $this->opt( 'sizes', 1 ),
			)
		);
		$text = (string) $this->opt( 'button_text', __( 'Preview', 'shopglut' ) );
		return $html . '<h3 style="margin:28px 0 8px;font-size:16px">' . esc_html__( 'Button on product cards', 'shopglut' ) . '</h3>' . ShopGlut_File_Preview_View::button( $p, (string) $this->opt( 'button_look', 'solid' ), $text );
	}
}

return 'ShopGlut_Module_File_Preview';
