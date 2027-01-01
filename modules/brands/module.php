<?php
/**
 * Brands: product brands with logos, shown on product pages, shop cards and a brands page.
 *
 * WooCommerce 9.6+ has its own product_brand taxonomy; ShopGlut uses it, and only registers the same
 * taxonomy on older WooCommerce versions.
 *
 * The module has two tabs. Templates: a look for the brands, and in its Customize screen every option of how and
 * where brands show. Settings: what belongs to the store, with the way to the list of brands.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Brands class.
 */
class ShopGlut_Module_Brands extends ShopGlut_Module {

	const TAX = 'product_brand';

	public function id() {
		return 'brands';
	}

	public function info() {
		return array(
			'title'        => __( 'Brands', 'shopglut' ),
			'description'  => __( 'Product brands with logos on product pages, shop cards, brand pages and a brands grid.', 'shopglut' ),
			'icon'         => 'faStore',
			'category'     => 'product',
			'order'        => 75,
			'layouts'       => true,
			'single_design' => true,
			'template_url'  => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Brand template', 'shopglut' ),
			'layouts_label' => __( 'Brand templates', 'shopglut' ),
			'features'     => array(
				__( 'Uses WooCommerce brands (adds them on older WooCommerce)', 'shopglut' ),
				__( '14 ready templates or the look of your theme, with a live demo while you edit', 'shopglut' ),
				__( 'Logo or name on product pages and shop cards, at the place you choose', 'shopglut' ),
				__( 'Brand banner and website, brand tab, brand search data', 'shopglut' ),
				__( 'Grid, carousel, A–Z list and brand product shortcodes, and a widget', 'shopglut' ),
				__( 'Bring brands over from other brand plugins', 'shopglut' ),
			),
			'pro_features'  => array(
				__( '20 more templates: gradient, glass, neon, ribbon, ticket, hexagon and others', 'shopglut' ),
			),
		);
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	/** The templates. The Preview button shows each one on a page of the shop; a Pro one without Pro its picture. */
	public function templates() {
		require_once $this->dir . 'includes/class-templates.php';
		require_once $this->dir . 'includes/class-preview.php';
		$out  = array();
		$defs = ShopGlut_Brands_Templates::defs();
		foreach ( ShopGlut_Brands_Templates::names() as $n => $name ) {
			$out[ 'template' . $n ] = array(
				'title'       => $name[0],
				'description' => $name[1],
				'image'       => $this->url . 'images/templates/template' . $n . '.webp?v=1',
				'pro'         => $n > ShopGlut_Brands_Templates::FREE,
				'preview'     => ! $n || isset( $defs[ $n ] ) ? ShopGlut_Brands_Preview::url( 'template' . $n ) : '',
			);
		}
		return $out;
	}

	/** The Customize screen. */
	public function layout_sections( $template, $layout ) {
		return ShopGlut_Brands_Fields::sections( $layout );
	}

	/** A setting of the module. */
	public function opt( $key, $default ) {
		return shopglut_get_module_setting( 'brands', $key, $default );
	}

	/** The taxonomy used as brands. ShopGlut Pro can point it at categories, tags or an attribute. */
	public function tax() {
		return (string) apply_filters( 'shopglut_brand_taxonomy', self::TAX );
	}

	/** Product page places: setting => array( hook, priority ). "title_before" and "title_after" share the title's line. */
	const SINGLE_PLACES = array(
		'above_title'   => array( 'woocommerce_single_product_summary', 4 ),
		'under_title'   => array( 'woocommerce_single_product_summary', 6 ),
		'under_price'   => array( 'woocommerce_single_product_summary', 11 ),
		'under_excerpt' => array( 'woocommerce_single_product_summary', 21 ),
		'above_cart'    => array( 'woocommerce_single_product_summary', 29 ),
		'under_cart'    => array( 'woocommerce_single_product_summary', 31 ),
		'under_meta'    => array( 'woocommerce_single_product_summary', 41 ),
		'under_sharing' => array( 'woocommerce_single_product_summary', 51 ),
		'in_meta'       => array( 'woocommerce_product_meta_end', 10 ),
		'after_image'   => array( 'woocommerce_before_single_product_summary', 25 ),
		'title_before'  => array( 'woocommerce_single_product_summary', 5 ),
		'title_after'   => array( 'woocommerce_single_product_summary', 5 ),
	);

	/** Shop card places: setting => array( hook, priority ). */
	const LOOP_PLACES = array(
		'above_image'  => array( 'woocommerce_before_shop_loop_item', 9 ),
		'above_title'  => array( 'woocommerce_shop_loop_item_title', 5 ),
		'under_title'  => array( 'woocommerce_after_shop_loop_item_title', 1 ),
		'under_rating' => array( 'woocommerce_after_shop_loop_item_title', 6 ),
		'under_price'  => array( 'woocommerce_after_shop_loop_item_title', 15 ),
		'above_cart'   => array( 'woocommerce_after_shop_loop_item', 9 ),
		'under_card'   => array( 'woocommerce_after_shop_loop_item', 20 ),
	);

	/** Hook the shop card brand sits on now. */
	private $loop_hook = null;

	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		foreach ( array( 'templates', 'fields', 'preview', 'extras' ) as $file ) {
			require_once $this->dir . 'includes/class-' . $file . '.php';
		}
		ShopGlut_Brands_Templates::init();
		new ShopGlut_Brands_Preview( $this );
		new ShopGlut_Brands_Extras( $this );
		add_action( 'init', array( $this, 'register' ), 20 );
		add_shortcode( 'shopglut_brands', array( $this, 'grid' ) );
		add_shortcode( 'shopglut_brand_list', array( $this, 'az_list' ) );
		add_shortcode( 'shopglut_brand_products', array( $this, 'brand_products' ) );
		add_shortcode( 'shopglut_product_brand', array( $this, 'product_brand_shortcode' ) );
		// The loader may boot modules after WordPress has set up its widgets.
		if ( did_action( 'widgets_init' ) ) {
			$this->widget();
			$GLOBALS['wp_widget_factory']->widgets['ShopGlut_Brands_Widget']->_register();
		} else {
			add_action( 'widgets_init', array( $this, 'widget' ) );
		}
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_Brands_Admin( $this );
		}
		if ( $this->opt( 'show_single', 1 ) ) {
			$this->place_single( (string) $this->opt( 'single_position', 'under_title' ) );
			add_action( 'wp', array( $this, 'one_brand_line' ), 20 );
		}
		if ( $this->opt( 'show_loop', 0 ) ) {
			$place = self::LOOP_PLACES[ (string) $this->opt( 'loop_position', 'above_title' ) ] ?? self::LOOP_PLACES['above_title'];
			$this->set_loop_hook( $place[0], $place[1] );
		}
		add_action( 'wp', array( $this, 'brand_page_hooks' ), 20 );
		if ( $this->opt( 'brand_tab', 0 ) ) {
			add_filter( 'woocommerce_product_tabs', array( $this, 'tab' ), 30 );
		}
		add_filter( 'woocommerce_structured_data_product', array( $this, 'structured_data' ), 30, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	/** WooCommerce prints "Brand: …" with the SKU on its own; with ours on the page that would be a repeat. */
	public function one_brand_line() {
		if ( isset( $GLOBALS['WC_Brands'] ) ) {
			remove_action( 'woocommerce_product_meta_end', array( $GLOBALS['WC_Brands'], 'show_brand' ) );
		}
	}

	private function place_single( $position ) {
		$place = self::SINGLE_PLACES[ $position ] ?? self::SINGLE_PLACES['under_title'];
		if ( ( 'title_before' === $position || 'title_after' === $position ) && wp_is_block_theme() ) {
			// The title is a block of its own there, so the brand goes just before or after it.
			add_action( 'woocommerce_single_product_summary', array( $this, 'hook_single' ), 'title_before' === $position ? 4 : 6 );
			return;
		}
		if ( 'title_before' === $position || 'title_after' === $position ) {
			// The title and the brand share one line, so the theme's title is printed from here.
			add_action(
				'woocommerce_before_single_product',
				function () use ( $position ) {
					if ( ShopGlut_Slots::held( 'brands' ) ) {
						return;
					}
					if ( 5 !== has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title' ) ) {
						// The theme prints the title its own way: the brand goes just before or after it instead.
						add_action( 'woocommerce_single_product_summary', array( $this, 'hook_single' ), 'title_before' === $position ? 4 : 6 );
						return;
					}
					remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
					add_action(
						'woocommerce_single_product_summary',
						function () use ( $position ) {
							echo '<div class="sg-brand-titleline">';
							if ( 'title_before' === $position ) {
								$this->single();
							}
							woocommerce_template_single_title();
							if ( 'title_after' === $position ) {
								$this->single();
							}
							echo '</div>';
						},
						5
					);
				}
			);
			return;
		}
		add_action( $place[0], array( $this, 'hook_single' ), $place[1] );
	}

	/**
	 * Put the shop card brand on a hook, or take it off with an empty one. Also used by ShopGlut Pro.
	 *
	 * @param string $hook     Hook.
	 * @param int    $priority Priority.
	 */
	public function set_loop_hook( $hook, $priority = 10 ) {
		if ( $this->loop_hook ) {
			remove_action( $this->loop_hook[0], array( $this, 'hook_loop' ), $this->loop_hook[1] );
			$this->loop_hook = null;
		}
		if ( $hook ) {
			add_action( $hook, array( $this, 'hook_loop' ), (int) $priority );
			$this->loop_hook = array( $hook, (int) $priority );
		}
	}

	/** Header, description and hand-picked products of a brand page, before or after the products. */
	public function brand_page_hooks() {
		if ( ! is_tax( $this->tax() ) ) {
			return;
		}
		$header = $this->opt( 'archive_header', 1 ) ? (string) $this->opt( 'header_position', 'before' ) : 'hide';
		if ( 'before' === $header && ! wp_is_block_theme() ) {
			add_action( 'woocommerce_archive_description', array( $this, 'hook_archive' ), 5 );
		} elseif ( 'after' === $header ) {
			add_action( 'woocommerce_after_shop_loop', array( $this, 'hook_archive' ), 15 );
		}
		$desc = (string) $this->opt( 'desc_position', 'before' );
		if ( wp_is_block_theme() ) {
			// Block templates print the title and description with blocks, not with WooCommerce's hooks.
			if ( 'before' === $header ) {
				add_filter( 'render_block_core/query-title', array( $this, 'block_header' ) );
			}
			if ( 'before' !== $desc ) {
				add_filter( 'render_block_core/term-description', '__return_empty_string' );
			}
		}
		if ( 'before' !== $desc ) {
			remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
			// WooCommerce's own brand pages print the description themselves as well.
			if ( isset( $GLOBALS['WC_Brands'] ) ) {
				remove_action( 'woocommerce_archive_description', array( $GLOBALS['WC_Brands'], 'brand_description' ) );
			}
			if ( 'after' === $desc ) {
				add_action( 'woocommerce_after_shop_loop', array( $this, 'description_after' ), 16 );
			}
		}
		add_action( 'woocommerce_after_shop_loop', array( $this, 'related_products' ), 25 );
	}

	/** The brand header under the page title of a block template, once. */
	public function block_header( $html ) {
		static $done = false;
		if ( $done || ShopGlut_Slots::held( 'brands' ) ) {
			return $html;
		}
		$done = true;
		return $html . $this->header_html( get_queried_object() );
	}

	public function description_after() {
		$term = get_queried_object();
		if ( $term instanceof WP_Term && $term->description && ! is_paged() ) {
			echo '<div class="term-description sg-brand-desc">' . wc_format_content( wp_kses_post( $term->description ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/** Products picked by hand on the brand. */
	public function related_products() {
		$term = get_queried_object();
		if ( ! $term instanceof WP_Term || is_paged() ) {
			return;
		}
		$ids = wp_parse_id_list( get_term_meta( $term->term_id, 'sg_brand_products', true ) );
		if ( ! $ids ) {
			return;
		}
		$out = WC_Shortcodes::products( array( 'ids' => implode( ',', $ids ), 'orderby' => 'post__in', 'columns' => 4 ) );
		/* translators: %s: brand name. */
		echo '<div class="sg-brand-picked"><h2>' . esc_html( sprintf( __( 'Picked from %s', 'shopglut' ), $term->name ) ) . '</h2>' . $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Print a template. A theme overrides it with shopglut/brands/{name}.php.
	 *
	 * @param string $name Template name.
	 * @param array  $args Variables.
	 * @return string
	 */
	public function template( $name, $args = array() ) {
		$file = locate_template( 'shopglut/brands/' . $name . '.php' );
		$file = $file ? $file : $this->dir . 'templates/' . $name . '.php';
		$file = (string) apply_filters( 'shopglut_brand_template', $file, $name, $args );
		if ( ! is_readable( $file ) ) {
			return '';
		}
		ob_start();
		include $file;
		return trim( (string) ob_get_clean() );
	}

	/**
	 * Register the taxonomy when WooCommerce doesn't.
	 */
	public function register() {
		if ( taxonomy_exists( self::TAX ) ) {
			return;
		}
		register_taxonomy(
			self::TAX,
			array( 'product' ),
			array(
				'labels'            => array(
					'name'          => __( 'Brands', 'shopglut' ),
					'singular_name' => __( 'Brand', 'shopglut' ),
					'add_new_item'  => __( 'Add new brand', 'shopglut' ),
				),
				'hierarchical'      => true,
				'show_admin_column' => true,
				// Managed in the module's Brands tab.
				'show_in_menu'      => false,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'brand' ),
			)
		);
	}

	/**
	 * Brands of a product.
	 *
	 * @param int $product_id Product id.
	 * @return WP_Term[]
	 */
	public function brands( $product_id ) {
		$terms = taxonomy_exists( $this->tax() ) ? get_the_terms( $product_id, $this->tax() ) : array();
		$terms = is_array( $terms ) ? $terms : array();
		return ShopGlut_Brands_Preview::wants_samples( $terms ) ? array_slice( ShopGlut_Brands_Preview::samples( $this->tax() ), $product_id % 4, 1 ) : $terms;
	}

	/**
	 * Logo URL of a brand.
	 *
	 * @param WP_Term $term Brand.
	 * @param string  $size Image size.
	 * @param bool    $fallback Use the default logo when the brand has none.
	 * @return string
	 */
	public function logo( $term, $size = 'medium', $fallback = false ) {
		$sample = ShopGlut_Brands_Preview::sample_logo( $term->term_id );
		if ( $sample ) {
			return $sample;
		}
		$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $id ) {
			return (string) wp_get_attachment_image_url( $id, $size );
		}
		return $fallback ? esc_url_raw( (string) $this->opt( 'default_logo', '' ) ) : '';
	}

	/**
	 * Linked brands of a product, as logo and / or name.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $how        logo | name | both.
	 * @return string
	 */
	public function links( $product_id, $how ) {
		$brands = array();
		foreach ( $this->brands( $product_id ) as $term ) {
			$logo     = 'name' !== $how ? $this->logo( $term, 'medium', true ) : '';
			$link     = get_term_link( $term );
			$brands[] = array(
				'name'    => $term->name,
				'logo'    => $logo,
				'title'   => ! $logo || 'both' === $how,
				'link'    => is_wp_error( $link ) ? '' : $link,
				'tooltip' => (string) get_term_meta( $term->term_id, 'sg_brand_tooltip', true ),
			);
		}
		if ( ! $brands ) {
			return '';
		}
		return $this->template( 'product-brand', array( 'brands' => $brands, 'separator' => (string) apply_filters( 'shopglut_brand_separator', ' ', 'single' ) ) );
	}

	public function single() {
		global $product;
		if ( ! $product ) {
			return;
		}
		$out = $this->links( $product->get_id(), (string) $this->opt( 'single_display', 'logo' ) );
		if ( $out ) {
			$label = trim( (string) $this->opt( 'single_label', '' ) );
			echo '<div class="sg-brand">' . ( $label ? '<b>' . esc_html( $label ) . '</b> ' : '' ) . wp_kses_post( $out ) . '</div>';
		}
	}

	public function loop() {
		global $product;
		$terms = $product ? $this->brands( $product->get_id() ) : array();
		if ( ! $terms ) {
			return;
		}
		$how  = (string) $this->opt( 'loop_display', 'name' );
		$link = (bool) $this->opt( 'loop_link', 0 );
		// Cards are often one big link, and a link inside a link is invalid: the script follows data-sg-href instead.
		$out = array();
		foreach ( $terms as $term ) {
			$logo  = 'name' !== $how ? $this->logo( $term, 'thumbnail', true ) : '';
			$inner = ( $logo ? '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $term->name ) . '">' : '' ) . ( ! $logo || 'both' === $how ? esc_html( $term->name ) : '' );
			$url   = $link ? get_term_link( $term ) : '';
			$out[] = $url && ! is_wp_error( $url ) ? '<span class="sg-brand-go" role="link" tabindex="0" data-sg-href="' . esc_url( $url ) . '">' . $inner . '</span>' : $inner;
		}
		echo '<span class="sg-brand-loop">' . implode( esc_html( (string) apply_filters( 'shopglut_brand_separator', ', ', 'loop' ) ), $out ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/**
	 * The shop card brand of one product, for cards a theme draws itself.
	 *
	 * @param WC_Product $item Product.
	 * @return string Empty when brands are not shown on cards.
	 */
	public function card_brand( $item ) {
		global $product;
		if ( ! $this->opt( 'show_loop', 0 ) ) {
			return '';
		}
		$was     = $product;
		$product = $item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		ob_start();
		$this->loop();
		$product = $was; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		return (string) ob_get_clean();
	}

	/** Banner and logo of a brand page. */
	public function archive() {
		if ( ! is_tax( $this->tax() ) ) {
			return;
		}
		echo $this->header_html( get_queried_object() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the template escapes.
	}

	/**
	 * Link to the brand's own website.
	 *
	 * @param WP_Term $term Brand.
	 * @return string
	 */
	public function website_link( $term ) {
		$url = (string) get_term_meta( $term->term_id, 'sg_brand_url', true );
		if ( ! $url ) {
			return '';
		}
		$text = trim( (string) $this->opt( 'url_text', '' ) );
		$new  = $this->opt( 'url_new_tab', 1 ) ? ' target="_blank"' : '';
		return '<a href="' . esc_url( $url ) . '" rel="noopener"' . $new . '>' . esc_html( $text ? $text : __( 'Brand website', 'shopglut' ) ) . '</a>';
	}

	/**
	 * Brand page header.
	 *
	 * @param WP_Term $term Brand.
	 * @return string
	 */
	public function header_html( $term ) {
		if ( ! $term instanceof WP_Term ) {
			return '';
		}
		$banner_url = (string) get_term_meta( $term->term_id, 'sg_brand_banner_link', true );
		return $this->template(
			'header',
			array(
				'term'        => $term,
				'banner'      => (int) get_term_meta( $term->term_id, 'sg_brand_banner', true ),
				'banner_link' => $banner_url ? $banner_url : (string) get_term_meta( $term->term_id, 'sg_brand_url', true ),
				'new_tab'     => (bool) $this->opt( 'url_new_tab', 1 ),
				'logo'        => $this->logo( $term ),
				'website'     => $this->website_link( $term ),
			)
		);
	}

	/** A tab about the product's brands. */
	public function tab( $tabs ) {
		global $product;
		$terms = $product ? $this->brands( $product->get_id() ) : array();
		if ( ! $terms ) {
			return $tabs;
		}
		$tabs['sg_brand'] = array(
			'title'    => (string) $this->opt( 'brand_tab_title', __( 'Brand', 'shopglut' ) ),
			'priority' => 25,
			'callback' => function () use ( $terms ) {
				foreach ( $terms as $term ) {
					echo $this->about( $term ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- about() escapes.
				}
			},
		);
		return $tabs;
	}

	/**
	 * Name, logo and description of a brand, for the brand tab.
	 *
	 * @param WP_Term $term Brand.
	 * @return string
	 */
	public function about( $term ) {
		$logo = $this->logo( $term, 'medium', true );
		$link = get_term_link( $term );
		return '<div class="sg-brand-about"><h3>' . esc_html( $term->name ) . '</h3>' . ( $logo ? '<img src="' . esc_url( $logo ) . '" alt="">' : '' ) . wp_kses_post( wpautop( $term->description ) )
			/* translators: %s: brand name. */
			. ( is_wp_error( $link ) ? '' : '<p><a href="' . esc_url( $link ) . '">' . esc_html( sprintf( __( 'More from %s', 'shopglut' ), $term->name ) ) . '</a></p>' ) . '</div>';
	}

	/** The store's page with all brands: the one chosen in the settings, else the one ShopGlut made. 0: none. */
	public function brands_page() {
		$page = (int) $this->opt( 'brands_page', 0 );
		$page = $page ? $page : (int) get_option( 'sg_brands_page_id' );
		return $page && 'publish' === get_post_status( $page ) ? $page : 0;
	}

	/**
	 * Tell search engines the brand, unless something already did.
	 *
	 * @param array      $markup  Markup.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function structured_data( $markup, $product ) {
		$terms = $this->brands( $product->get_id() );
		if ( $terms && empty( $markup['brand'] ) ) {
			$markup['brand'] = array( '@type' => 'Brand', 'name' => $terms[0]->name );
		}
		return $markup;
	}

	/** The product, card and brand page hooks. On page designs the design's brand places are used instead. */
	public function hook_single() {
		if ( ! ShopGlut_Slots::held( 'brands' ) ) {
			$this->single();
		}
	}

	public function hook_loop() {
		if ( ! ShopGlut_Slots::held( 'brands' ) ) {
			$this->loop();
		}
	}

	public function hook_archive() {
		if ( ! ShopGlut_Slots::held( 'brands' ) ) {
			$this->archive();
		}
	}

	public function design_slots() {
		$slots = array();
		if ( $this->opt( 'show_single', 1 ) ) {
			$slots['brands'] = array( $this, 'single' );
		}
		if ( $this->opt( 'archive_header', 1 ) && 'hide' !== $this->opt( 'header_position', 'before' ) ) {
			$slots['brand_header'] = array( $this, 'archive' );
		}
		return $slots;
	}

	/**
	 * Brands for a list.
	 *
	 * @param array $atts hide_empty, orderby (name | count | order | random), limit, ids (comma separated IDs or
	 *                    slugs), featured (only featured), featured_first, in_stock, parent (term ID, 0 = top level).
	 * @return WP_Term[]
	 */
	public function terms( $atts = array() ) {
		$terms = $this->find_terms( $atts );
		if ( ShopGlut_Brands_Preview::wants_samples( $terms ) ) {
			$terms = ShopGlut_Brands_Preview::samples( $this->tax() );
			$terms = empty( $atts['limit'] ) ? $terms : array_slice( $terms, 0, absint( $atts['limit'] ) );
		}
		return $terms;
	}

	/** Brands of the store for a list; terms() explains $atts. */
	private function find_terms( $atts ) {
		$tax = $this->tax();
		if ( ! taxonomy_exists( $tax ) ) {
			return array();
		}
		$by  = in_array( $atts['orderby'] ?? '', array( 'count', 'order', 'random' ), true ) ? $atts['orderby'] : 'name';
		$key = '';
		if ( 'random' !== $by && $this->opt( 'cache', 0 ) ) {
			$key = 'sg_brands_' . md5( wp_json_encode( array( $tax, $atts, (int) get_option( 'sg_brands_cache', 0 ), determine_locale() ) ) );
			$ids = get_transient( $key );
			if ( is_array( $ids ) ) {
				return array_values( array_filter( array_map( static function ( $id ) use ( $tax ) {
					$term = get_term( $id, $tax );
					return $term instanceof WP_Term ? $term : null;
				}, $ids ) ) );
			}
		}
		$args = array( 'taxonomy' => $tax, 'hide_empty' => ! empty( $atts['hide_empty'] ), 'orderby' => 'count' === $by ? 'count' : 'name', 'order' => 'count' === $by ? 'DESC' : 'ASC' );
		if ( isset( $atts['parent'] ) && '' !== (string) $atts['parent'] ) {
			$args['parent'] = absint( $atts['parent'] );
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		if ( ! empty( $atts['ids'] ) ) {
			$wanted = array_filter( array_map( 'trim', explode( ',', (string) $atts['ids'] ) ), 'strlen' );
			$terms  = array_filter( $terms, static function ( $term ) use ( $wanted ) {
				return in_array( (string) $term->term_id, $wanted, true ) || in_array( $term->slug, $wanted, true );
			} );
		}
		$featured = static function ( $term ) {
			return (bool) get_term_meta( $term->term_id, 'sg_brand_featured', true );
		};
		if ( ! empty( $atts['featured'] ) ) {
			$terms = array_filter( $terms, $featured );
		}
		if ( ! empty( $atts['in_stock'] ) ) {
			$terms = array_filter( $terms, array( $this, 'in_stock' ) );
		}
		if ( 'random' === $by ) {
			shuffle( $terms );
		} elseif ( 'order' === $by ) {
			// The drag and drop order of Products > Brands.
			usort(
				$terms,
				static function ( $a, $b ) {
					return array( (int) get_term_meta( $a->term_id, 'order', true ), $a->name ) <=> array( (int) get_term_meta( $b->term_id, 'order', true ), $b->name );
				}
			);
		}
		if ( ! empty( $atts['featured_first'] ) ) {
			$terms = array_merge( array_filter( $terms, $featured ), array_filter( $terms, static function ( $term ) use ( $featured ) {
				return ! $featured( $term );
			} ) );
		}
		$limit = absint( $atts['limit'] ?? 0 );
		$terms = array_values( $limit ? array_slice( $terms, 0, $limit ) : $terms );
		if ( $key ) {
			set_transient( $key, wp_list_pluck( $terms, 'term_id' ), 12 * HOUR_IN_SECONDS );
		}
		return $terms;
	}

	/** Whether a brand has at least one published product in stock. */
	public function in_stock( $term ) {
		$found = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( array( 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_query'     => array( array( 'key' => '_stock_status', 'value' => 'outofstock', 'compare' => '!=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return (bool) $found->posts;
	}

	/** One brand tile. $title: before | after | none. */
	private function tile( $term, $title, $count, $size ) {
		$link = get_term_link( $term );
		return $this->template(
			'tile',
			array(
				'term'    => $term,
				'logo'    => $this->logo( $term, $size, true ),
				'link'    => is_wp_error( $link ) ? '' : $link,
				'tooltip' => (string) get_term_meta( $term->term_id, 'sg_brand_tooltip', true ),
				'title'   => $title,
				'count'   => $count,
			)
		);
	}

	/** Carousel attributes a shortcode takes; empty ones follow the module's settings. */
	const CAROUSEL_ATTS = array( 'autoplay' => '', 'arrows' => '', 'dots' => '', 'scroll' => '', 'loop' => '', 'speed' => '', 'effect' => '', 'easing' => '', 'rtl' => '', 'pause' => '' );

	/**
	 * Wrap a row in a carousel; assets/brands.js adds the controls.
	 *
	 * @param string $html  Row.
	 * @param array  $atts  Shortcode attributes.
	 * @param string $extra Extra class.
	 * @return string
	 */
	private function carousel( $html, $atts, $extra = '' ) {
		$defaults = array( 'autoplay' => 0, 'arrows' => 1, 'dots' => 0, 'scroll' => 0, 'loop' => 1, 'speed' => 500, 'effect' => 'slide', 'easing' => 'ease', 'rtl' => 0, 'pause' => 1 );
		$out      = array();
		foreach ( $defaults as $key => $default ) {
			$value       = isset( $atts[ $key ] ) && '' !== (string) $atts[ $key ] ? $atts[ $key ] : $this->opt( 'car_' . $key, $default );
			$out[ $key ] = is_int( $default ) ? max( 0, (int) $value ) : sanitize_key( $value );
		}
		$out['prev'] = __( 'Previous', 'shopglut' );
		$out['next'] = __( 'Next', 'shopglut' );
		return '<div class="sg-brand-carousel' . ( $extra ? ' ' . esc_attr( $extra ) : '' ) . '"' . ( $out['rtl'] ? ' dir="rtl"' : '' ) . ' data-sg="' . esc_attr( wp_json_encode( $out ) ) . '">' . $html . '</div>';
	}

	/**
	 * [shopglut_brands columns="4" hide_empty="1" style="grid|carousel" orderby="name|count|order|random" limit="0"
	 * ids="" title="after|before|none" count="1" image_size="medium" per_page="0" featured="0" featured_first="0"
	 * in_stock="0" parent=""] plus the carousel attributes.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function grid( $atts ) {
		$atts  = shortcode_atts( array( 'columns' => 4, 'hide_empty' => 1, 'style' => 'grid', 'orderby' => 'name', 'limit' => 0, 'ids' => '', 'names' => 1, 'title' => 'after', 'image_size' => 'medium', 'per_page' => 0, 'count' => 1, 'featured' => 0, 'featured_first' => 0, 'in_stock' => 0, 'parent' => '' ) + self::CAROUSEL_ATTS, $atts, 'shopglut_brands' );
		$terms = $this->terms( array_intersect_key( $atts, array_flip( array( 'hide_empty', 'orderby', 'limit', 'ids', 'featured', 'featured_first', 'in_stock', 'parent' ) ) ) );
		if ( ! $terms ) {
			return '';
		}
		$carousel = 'carousel' === $atts['style'];
		$pages    = '';
		$per_page = absint( $atts['per_page'] );
		if ( $per_page && ! $carousel && count( $terms ) > $per_page ) {
			$total = (int) ceil( count( $terms ) / $per_page );
			$page  = max( 1, min( $total, isset( $_GET['brands_page'] ) ? absint( $_GET['brands_page'] ) : 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$terms = array_slice( $terms, ( $page - 1 ) * $per_page, $per_page );
			$pages = '<nav class="sg-brand-pages woocommerce-pagination">' . paginate_links( array( 'base' => esc_url_raw( add_query_arg( 'brands_page', '%#%' ) ), 'format' => '', 'current' => $page, 'total' => $total ) ) . '</nav>';
		}
		$title = (int) $atts['names'] ? (string) $atts['title'] : 'none';
		$cols  = max( 1, min( 8, (int) $atts['columns'] ) );
		$html  = '<div class="sg-brands' . ( $carousel ? ' is-carousel' : '' ) . '" style="--sg-brand-cols:' . $cols . '"' . ( $carousel ? ' tabindex="0"' : '' ) . '>';
		foreach ( $terms as $term ) {
			$html .= $this->tile( $term, $title, (bool) (int) $atts['count'], sanitize_key( $atts['image_size'] ) );
		}
		$html .= '</div>';
		return $carousel ? $this->carousel( $html, $atts ) : $html . $pages;
	}

	/** Product categories of a brand: the ones chosen on it, else those of its products. */
	public function categories( $term ) {
		$ids = wp_parse_id_list( get_term_meta( $term->term_id, 'sg_brand_cats', true ) );
		if ( ! $ids ) {
			$products = get_objects_in_term( $term->term_id, $term->taxonomy );
			$ids      = is_wp_error( $products ) || ! $products ? array() : wp_get_object_terms( array_slice( $products, 0, 200 ), 'product_cat', array( 'fields' => 'ids' ) );
		}
		if ( is_wp_error( $ids ) || ! $ids ) {
			return array();
		}
		$cats = get_terms( array( 'taxonomy' => 'product_cat', 'include' => $ids, 'hide_empty' => false ) );
		return is_wp_error( $cats ) ? array() : $cats;
	}

	/** Group heading of a name. */
	private function letter( $name ) {
		$letter = function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $name, 0, 1 ) ) : strtoupper( substr( $name, 0, 1 ) );
		return preg_match( '/^\p{L}/u', $letter ) ? $letter : '#';
	}

	/**
	 * [shopglut_brand_list hide_empty="1" group="letter|parent|category|tree" parents_only="0" tabs="0" columns="3"]:
	 * brands under their first letter, parent brand or product category, or as a tree that opens on click.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function az_list( $atts ) {
		$atts  = shortcode_atts( array( 'hide_empty' => 1, 'group' => 'letter', 'in_stock' => 0, 'parents_only' => 0, 'tabs' => 0, 'columns' => 3 ), $atts, 'shopglut_brand_list' );
		$args  = array( 'hide_empty' => $atts['hide_empty'], 'in_stock' => $atts['in_stock'] );
		if ( (int) $atts['parents_only'] ) {
			$args['parent'] = 0;
		}
		$terms = $this->terms( $args );
		if ( ! $terms ) {
			return '';
		}
		if ( 'tree' === $atts['group'] ) {
			return '<div class="sg-brand-tree">' . $this->tree( $terms ) . '</div>';
		}
		$groups = array();
		foreach ( $terms as $term ) {
			if ( 'category' === $atts['group'] ) {
				$names = wp_list_pluck( $this->categories( $term ), 'name' );
				$names = $names ? $names : array( __( 'Other', 'shopglut' ) );
			} elseif ( 'parent' === $atts['group'] ) {
				$parent = $term->parent ? get_term( $term->parent, $term->taxonomy ) : $term;
				$names  = array( $parent instanceof WP_Term ? $parent->name : $term->name );
			} else {
				$names = array( $this->letter( $term->name ) );
			}
			foreach ( $names as $name ) {
				$groups[ $name ][] = $term;
			}
		}
		ksort( $groups );
		return $this->template( 'az-list', array( 'groups' => $groups, 'tabs' => (bool) (int) $atts['tabs'], 'columns' => max( 1, min( 6, (int) $atts['columns'] ) ) ) );
	}

	/** Top brands, each opening to its sub-brands. */
	private function tree( $terms ) {
		$ids      = wp_list_pluck( $terms, 'term_id' );
		$children = array();
		foreach ( $terms as $term ) {
			$children[ in_array( $term->parent, $ids, true ) ? $term->parent : 0 ][] = $term;
		}
		$walk = static function ( $parent ) use ( &$walk, &$children ) {
			$out = '<ul>';
			foreach ( $children[ $parent ] ?? array() as $term ) {
				$link = get_term_link( $term );
				$a    = '<a href="' . esc_url( is_wp_error( $link ) ? '' : $link ) . '">' . esc_html( $term->name ) . '</a>';
				$out .= empty( $children[ $term->term_id ] ) ? '<li>' . $a . '</li>' : '<li><details><summary>' . $a . '</summary>' . $walk( $term->term_id ) . '</details></li>';
			}
			return $out . '</ul>';
		};
		return $walk( 0 );
	}

	/**
	 * [shopglut_brand_products brand="slug" category="" limit="8" columns="4" style="grid|carousel" orderby="" order=""]
	 * plus the carousel attributes. brand="all" with a category shows branded and other products of it alike.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function brand_products( $atts ) {
		$atts     = shortcode_atts( array( 'brand' => '', 'category' => '', 'limit' => 8, 'columns' => 4, 'style' => 'grid', 'orderby' => 'title', 'order' => 'ASC' ) + self::CAROUSEL_ATTS, $atts, 'shopglut_brand_products' );
		$slugs    = array_diff( array_filter( array_map( 'sanitize_title', explode( ',', (string) $atts['brand'] ) ) ), array( 'all' ) );
		$category = implode( ',', array_filter( array_map( 'sanitize_title', explode( ',', (string) $atts['category'] ) ) ) );
		$tax      = $this->tax();
		if ( ( ! $slugs && ! $category ) || ! taxonomy_exists( $tax ) ) {
			return '';
		}
		$filter = static function ( $args ) use ( $slugs, $tax ) {
			if ( $slugs ) {
				$args['tax_query'][] = array( 'taxonomy' => $tax, 'field' => 'slug', 'terms' => array_values( $slugs ) );
			}
			return $args;
		};
		add_filter( 'woocommerce_shortcode_products_query', $filter );
		$query = array( 'limit' => max( 1, min( 60, (int) $atts['limit'] ) ), 'columns' => max( 1, min( 8, (int) $atts['columns'] ) ), 'orderby' => sanitize_key( $atts['orderby'] ), 'order' => 'DESC' === strtoupper( (string) $atts['order'] ) ? 'DESC' : 'ASC', 'cache' => false );
		if ( $category ) {
			$query['category'] = $category;
		}
		$out = WC_Shortcodes::products( $query );
		remove_filter( 'woocommerce_shortcode_products_query', $filter );
		if ( 'carousel' !== $atts['style'] || ! $out ) {
			return $out;
		}
		return $this->carousel( $out, $atts, 'is-products' );
	}

	/**
	 * [shopglut_product_brand id="" show="logo|name|both"]
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function product_brand_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0, 'show' => 'logo' ), $atts, 'shopglut_product_brand' );
		$id   = absint( $atts['id'] );
		$id   = $id ? $id : (int) get_the_ID();
		$out  = 'product' === get_post_type( $id ) ? $this->links( $id, (string) $atts['show'] ) : '';
		return $out ? '<div class="sg-brand">' . wp_kses_post( $out ) . '</div>' : '';
	}

	/** The brand list / dropdown widget. */
	public function widget() {
		require_once $this->dir . 'includes/class-widget.php';
		register_widget( 'ShopGlut_Brands_Widget' );
	}

	public function assets() {
		wp_enqueue_style( 'sg-brands', $this->url . 'assets/brands.css', array(), SHOPGLUT_VERSION );
		wp_enqueue_script( 'sg-brands', $this->url . 'assets/brands.js', array(), SHOPGLUT_VERSION, true );
		$size  = max( 16, min( 300, absint( $this->opt( 'logo_height', 40 ) ) ) );
		$width = min( 600, absint( $this->opt( 'logo_width', 0 ) ) );
		$fit   = (string) $this->opt( 'logo_fit', 'contain' );
		$fit   = in_array( $fit, array( 'contain', 'cover', 'fill', 'none' ), true ) ? $fit : 'contain';
		$align = (string) $this->opt( 'logo_align', 'left' );
		$css   = '.sg-brand img{max-height:' . $size . 'px;object-fit:' . $fit . ( $width ? ';width:' . $width . 'px;height:' . $size . 'px' : '' ) . '}';
		if ( 'center' === $align || 'right' === $align ) {
			$css .= '.sg-brand{justify-content:' . ( 'right' === $align ? 'flex-end' : 'center' ) . '}';
		}
		$layout = ShopGlut_Brands_Templates::layout();
		$css   .= $layout ? ShopGlut_Brands_Templates::css( $layout, $size ) : '';
		if ( $this->opt( 'grayscale', 0 ) ) {
			$css .= '.sg-brands img,.sg-brand img,.sg-brand-loop img{filter:grayscale(1);transition:filter .2s}a:hover img,a:focus img,.sg-brand-go:hover img{filter:none}';
		}
		wp_add_inline_style( 'sg-brands', $css . wp_strip_all_tags( (string) $this->opt( 'custom_css', '' ) ) );
	}
}

return 'ShopGlut_Module_Brands';
