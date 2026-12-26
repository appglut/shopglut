<?php
/**
 * Product Tabs: saved tabs assigned to products (the module's Tabs list), any number of tabs typed on one product,
 * and the name, place and visibility of WooCommerce's own tabs.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Product_Tabs class.
 */
class ShopGlut_Module_Product_Tabs extends ShopGlut_Module {

	const POST_TYPE = 'sg_product_tab';
	const META      = '_sg_product_tab_data';

	public function id() {
		return 'product-tabs';
	}

	public function info() {
		return array(
			'title'        => __( 'Product Tabs', 'shopglut' ),
			'description'  => __( 'Extra tabs on product pages (shipping, warranty, FAQ), a tab per product, and rename or hide the default tabs.', 'shopglut' ),
			'icon'         => 'faListCheck',
			'category'     => 'product',
			'post_type'   => self::POST_TYPE,
			'items_label' => __( 'Tabs', 'shopglut' ),
			'order'        => 72,
			'wide_cards' => true,
			'layouts'       => true,
			'single_design' => true,
			'layout_label' => __( 'Tab design', 'shopglut' ),
			'layouts_label' => __( 'Tab designs', 'shopglut' ),
			'features'     => array(
				__( 'Unlimited saved tabs, shown on all products or by category, tag, brand or attribute', 'shopglut' ),
				__( 'Any number of tabs on one product, and hide any tab there', 'shopglut' ),
				__( 'Rename, reorder or hide the standard tabs; accordion on phones', 'shopglut' ),
				__( '10 ready tab designs; colors, corners, spacing, alignment and layout work on every one', 'shopglut' ),
			),
			'pro_features' => array(
				__( '17 more tab designs: folder, gradient, glass, neon, stepper, numbered and others', 'shopglut' ),
				__( 'A different design for chosen products, categories or tags', 'shopglut' ),
				__( 'Content types (video, gallery, downloads, map, form, FAQ), conditions, icons, animation and search', 'shopglut' ),
			),
		);
	}

	/**
	 * The 27 tab designs: 1-10 free, 11-27 Pro. Each has a picture of its look.
	 *
	 * @return array
	 */
	public function templates() {
		$out = array();
		foreach ( ShopGlut_Product_Tabs_Templates::names() as $n => $name ) {
			$out[ 'template' . $n ] = array(
				'title'       => $name[0],
				'description' => $name[1],
				'image'       => $this->url . 'images/templates/template' . $n . '.svg?v=10',
				'pro'         => $n > ShopGlut_Product_Tabs_Templates::FREE,
			);
		}
		return $out;
	}

	/** Every template has the same settings. */
	public function layout_sections( $template, $layout ) {
		return $this->schema( $this->dir . 'settings/design.php' );
	}

	/** Free: one design for all products. Pro adds products, categories and tags. */
	public function display_fields() {
		$free = array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => esc_html__( 'This design is used for the tabs of all products. Applying another design replaces it. ShopGlut Pro can use different designs for chosen products, categories or tags.', 'shopglut' ),
			),
		);
		/**
		 * "Where to show" fields of a Product Tabs design.
		 *
		 * @param array $fields Fields.
		 */
		return (array) apply_filters( 'shopglut_product_tabs_display_fields', $free );
	}

	/** Whether a design applies to a product. Without Pro only "all products" does. */
	public function layout_matches( $layout, $context ) {
		$rules   = isset( $layout['settings']['display'] ) ? (array) $layout['settings']['display'] : array();
		$matches = 'all' === ( $rules['apply_to'] ?? 'all' ) && empty( $rules['exclude'] );
		return (bool) apply_filters( 'shopglut_product_tabs_layout_matches', $matches, $layout, $context );
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'product-tabs', $key, $default );
	}

	public function boot() {
		require_once SHOPGLUT_PATH . 'includes/class-shopglut-product-rules.php';
		require_once $this->dir . 'includes/class-templates.php';
		add_action( 'init', array( $this, 'register_type' ) );
		add_shortcode( 'shopglut_product_tabs', array( $this, 'shortcode' ) );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'elementor/widgets/register', array( $this, 'elementor_widget' ) );
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_Product_Tabs_Admin( $this );
		}
		require_once $this->dir . 'includes/class-display.php';
		require_once $this->dir . 'includes/class-tools.php';
		new ShopGlut_Product_Tabs_Display( $this );
		new ShopGlut_Product_Tabs_Tools();
		add_filter( 'woocommerce_product_tabs', array( $this, 'tabs' ), 98 );
	}

	public function register_type() {
		ShopGlut_Product_Rules::register_type( self::POST_TYPE, __( 'Product Tabs', 'shopglut' ), __( 'Product Tab', 'shopglut' ) );
	}

	/**
	 * Sanitize the data of a saved tab.
	 *
	 * @param array $raw Raw data.
	 * @return array
	 */
	public static function clean_data( $raw ) {
		$priority = (string) ( $raw['priority'] ?? '' );
		$choice   = static function ( $value, $allowed ) {
			return in_array( $value, $allowed, true ) ? $value : $allowed[0];
		};
		// A quick place replaces the position number.
		$place = $choice( $raw['place'] ?? '', array_keys( self::places() ) );
		if ( '' !== $place ) {
			$priority = (string) self::places()[ $place ][1];
		}
		return array(
			'priority' => '' === $priority ? max( 0, min( 999, absint( shopglut_get_module_setting( 'product-tabs', 'new_priority', 40 ) ) ) ) : min( 999, absint( $priority ) ),
			'icon'     => sanitize_text_field( (string) ( $raw['icon'] ?? '' ) ),
			'nickname' => sanitize_text_field( (string) ( $raw['nickname'] ?? '' ) ),
			'place'    => $choice( $raw['place'] ?? '', array_keys( self::places() ) ),
			'label'    => sanitize_text_field( (string) ( $raw['label'] ?? '' ) ),
			'slug'     => sanitize_title( (string) ( $raw['slug'] ?? '' ) ),
			'type'     => $choice( $raw['type'] ?? '', array( 'content', 'latest', 'related' ) ),
			'limit'    => max( 1, min( 24, absint( $raw['limit'] ?? 4 ) ) ),
			'match'    => $choice( $raw['match'] ?? '', array( 'any', 'all' ) ),
			'visitors' => $choice( $raw['visitors'] ?? '', array( 'everyone', 'users', 'guests' ) ),
			'roles'    => array_values( array_filter( array_map( 'sanitize_key', (array) ( $raw['roles'] ?? array() ) ) ) ),
		) + ShopGlut_Product_Rules::clean( $raw );
	}

	/**
	 * Whether a saved tab's rules cover a product. "all": every chosen group (categories, tags...) must match.
	 *
	 * @param array $data       Cleaned data.
	 * @param int   $product_id Product ID.
	 * @return bool
	 */
	public static function covers( $data, $product_id ) {
		if ( 'rules' !== $data['mode'] || 'all' !== $data['match'] || ! $data['terms'] || in_array( $product_id, $data['products'], true ) ) {
			return ShopGlut_Product_Rules::matches( $data, $product_id );
		}
		foreach ( $data['terms'] as $taxonomy => $ids ) {
			if ( ! ShopGlut_Product_Rules::matches( array( 'terms' => array( $taxonomy => $ids ), 'products' => array() ) + $data, $product_id ) ) {
				return false;
			}
		}
		return true;
	}

	/** Whether the current visitor may see a tab. Roles imply a signed-in visitor, except "guest". */
	public static function visitor_allowed( $data ) {
		$user = wp_get_current_user();
		if ( ( 'users' === $data['visitors'] && ! $user->exists() ) || ( 'guests' === $data['visitors'] && $user->exists() ) ) {
			return false;
		}
		if ( ! $data['roles'] ) {
			return true;
		}
		return $user->exists() ? (bool) array_intersect( $data['roles'], (array) $user->roles ) : in_array( 'guest', $data['roles'], true );
	}

	/** Saved data of a tab. */
	public static function tab_data( $id ) {
		$data = get_post_meta( $id, self::META, true );
		$data = is_array( $data ) ? $data : array();
		// Roles were a Pro field before: keep what was saved there.
		if ( ! isset( $data['roles'] ) ) {
			$pro           = get_post_meta( $id, '_sg_product_tab_pro', true );
			$data['roles'] = is_array( $pro ) ? (array) ( $pro['roles'] ?? array() ) : array();
		}
		return self::clean_data( $data );
	}

	/**
	 * Tabs typed on one product: title, content, priority. A tab saved by the older one-tab fields comes first.
	 *
	 * @param WC_Product $product Product.
	 * @return array[]
	 */
	public static function own_tabs( $product ) {
		$out   = array();
		$title = (string) $product->get_meta( '_sg_tab_title' );
		if ( '' !== trim( $title ) ) {
			$out[] = array( 'title' => $title, 'content' => (string) $product->get_meta( '_sg_tab_content' ), 'priority' => 45 );
		}
		foreach ( (array) $product->get_meta( '_sg_product_tabs' ) as $tab ) {
			if ( is_array( $tab ) && isset( $tab['title'], $tab['content'] ) ) {
				$out[] = $tab + array( 'priority' => 45 );
			}
		}
		return $out;
	}

	/**
	 * Change the tab list.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function tabs( $tabs ) {
		if ( ShopGlut_Design_Modules::hidden( 'product-tabs' ) ) {
			return $tabs;
		}
		global $product;
		$item   = $product instanceof WC_Product ? $product : null;
		$hidden = $item ? array_filter( (array) $item->get_meta( '_sg_hidden_tabs' ) ) : array();

		// WooCommerce's own tabs: store-wide name, place and visibility.
		foreach ( array( 'description' => 'description', 'additional_information' => 'additional', 'reviews' => 'reviews' ) as $key => $short ) {
			if ( ! isset( $tabs[ $key ] ) ) {
				continue;
			}
			if ( in_array( $key, $hidden, true ) || ( 'description' !== $key && $this->opt( 'hide_' . $short, 0 ) ) || ( 'description' === $key && $this->opt( 'hide_description', 0 ) ) ) {
				unset( $tabs[ $key ] );
				continue;
			}
			$rename = trim( (string) $this->opt( 'rename_' . $short ) );
			if ( '' !== $rename ) {
				$count                 = $item ? $item->get_review_count() : 0;
				$tabs[ $key ]['title'] = str_replace( '{count}', (string) $count, self::translate( $rename, 'rename-' . $key ) );
			}
			$order    = (array) get_option( 'shopglut_tab_default_order', array() );
			$priority = (string) ( $order[ $key ] ?? $this->opt( 'priority_' . $short ) );
			if ( '' !== trim( $priority ) ) {
				$tabs[ $key ]['priority'] = absint( $priority );
			}
		}

		// Tabs added by other plugins: remember them, so they can be ordered on the Tab order page.
		$order = (array) get_option( 'shopglut_tab_default_order', array() );
		$seen  = array();
		foreach ( $tabs as $key => $tab ) {
			if ( 0 === strpos( (string) $key, 'sg_' ) || in_array( $key, array( 'description', 'additional_information', 'reviews' ), true ) || empty( $tab['title'] ) ) {
				continue;
			}
			$seen[ $key ] = array( 'title' => wp_strip_all_tags( (string) $tab['title'] ), 'priority' => (int) ( $tab['priority'] ?? 50 ) );
			if ( isset( $order[ 'ext_' . $key ] ) ) {
				$tabs[ $key ]['priority'] = absint( $order[ 'ext_' . $key ] );
			}
		}
		if ( $seen && is_admin() === false ) {
			$stored = (array) get_option( 'shopglut_tab_seen', array() );
			$merged = array_slice( array_merge( $stored, $seen ), -40, null, true );
			if ( $merged !== $stored ) {
				update_option( 'shopglut_tab_seen', $merged, false );
			}
		}

		// The three quick tabs of the settings.
		for ( $i = 1; $i <= 3; $i++ ) {
			$title   = trim( (string) $this->opt( 'tab' . $i . '_title' ) );
			$content = (string) $this->opt( 'tab' . $i . '_content' );
			if ( '' !== $title && '' !== trim( $content ) ) {
				$tabs[ 'sg_tab_' . $i ] = array( 'title' => $title, 'priority' => 40 + $i, 'callback' => $this->render( $content ) );
			}
		}
		if ( ! $item ) {
			return $tabs;
		}

		// Saved tabs: those picked on the product and those whose rules match it.
		$picked    = array_map( 'intval', array_filter( (array) $item->get_meta( '_sg_product_tab_ids' ) ) );
		$overrides = (array) $item->get_meta( '_sg_tab_overrides' );
		foreach ( ShopGlut_Product_Rules::published( self::POST_TYPE ) as $post ) {
			$data = self::tab_data( $post->ID );
			if ( in_array( 'saved_' . $post->ID, $hidden, true ) || ( ! in_array( $post->ID, $picked, true ) && ! self::covers( $data, $item->get_id() ) ) || ! self::visitor_allowed( $data ) ) {
				continue;
			}
			/**
			 * Whether a saved tab shows on a product.
			 *
			 * @param bool       $show Show it.
			 * @param WP_Post    $post Tab.
			 * @param WC_Product $item Product.
			 */
			if ( ! apply_filters( 'shopglut_product_tab_visible', true, $post, $item ) ) {
				continue;
			}
			$own = isset( $overrides[ $post->ID ] ) ? trim( (string) $overrides[ $post->ID ] ) : '';
			/**
			 * Content of a saved tab, as typed (or as changed on the product).
			 *
			 * @param string     $content Content.
			 * @param WP_Post    $post    Tab.
			 * @param WC_Product $item    Product.
			 */
			$content = (string) apply_filters( 'shopglut_product_tab_content', '' !== $own ? $own : $post->post_content, $post, $item );
			/**
			 * Ready, escaped HTML added after the content (forms, galleries, product lists).
			 *
			 * @param string     $html HTML.
			 * @param WP_Post    $post Tab.
			 * @param WC_Product $item Product.
			 */
			$extra = (string) apply_filters( 'shopglut_product_tab_html', '', $post, $item );
			$list  = 'content' === $data['type'] ? array() : self::product_ids( $data, $item );
			if ( '' === trim( $content ) && '' === $extra && ! $list ) {
				continue;
			}
			$key   = 'sg_saved_' . $post->ID;
			$key   = $data['slug'] && ! isset( $tabs[ $data['slug'] ] ) ? $data['slug'] : $key;
			$title = self::translate( '' !== $data['label'] ? $data['label'] : $post->post_title, 'tab-' . $post->ID );
			$tabs[ $key ] = array(
				/**
				 * Name on a saved tab.
				 *
				 * @param string  $title Name with its symbol.
				 * @param WP_Post $post  Tab.
				 */
				'title'    => apply_filters( 'shopglut_product_tab_title', '' === $data['icon'] ? esc_html( $title ) : self::icon_html( $data['icon'] ) . '<span class="sg-tab-name">' . esc_html( $title ) . '</span>', $post ),
				'priority' => $data['priority'],
				'callback' => $this->render( $content, $extra, $list ),
				'sg_id'    => $post->ID,
			);
		}

		foreach ( self::own_tabs( $item ) as $i => $tab ) {
			if ( '' !== trim( $tab['title'] ) && '' !== trim( $tab['content'] ) ) {
				$tabs[ 'sg_tab_product' . ( $i ? '_' . $i : '' ) ] = array( 'title' => $tab['title'], 'priority' => (int) $tab['priority'], 'callback' => $this->render( $tab['content'] ) );
			}
		}

		if ( $this->opt( 'variation_tabs', 0 ) && $item->is_type( 'variable' ) ) {
			$at = absint( $this->opt( 'variation_priority', 50 ) );
			foreach ( $item->get_children() as $i => $child ) {
				$variation = wc_get_product( $child );
				if ( ! $variation || 'publish' !== $variation->get_status() || '' === trim( $variation->get_description() ) ) {
					continue;
				}
				$tabs[ 'sg_variation_' . $child ] = array(
					'title'    => wc_get_formatted_variation( $variation, true, false ),
					'priority' => $at + $i,
					'callback' => $this->render( $variation->get_description() ),
				);
			}
		}
		/**
		 * The finished tab list of a product.
		 *
		 * @param array      $tabs Tabs.
		 * @param WC_Product $item Product.
		 */
		$tabs = apply_filters( 'shopglut_product_tabs_list', $tabs, $item );
		// A tab design with icons: tabs that have none get a default one.
		$design = ShopGlut_Product_Tabs_Templates::active_layout();
		if ( $design && ShopGlut_Product_Tabs_Templates::icons_on( $design ) ) {
			foreach ( $tabs as $key => $tab ) {
				$title = (string) ( $tab['title'] ?? '' );
				if ( '' === $title || false !== strpos( $title, 'dashicons' ) || false !== strpos( $title, 'sg-tab-icon' ) ) {
					continue;
				}
				$tabs[ $key ]['title'] = self::icon_html( ShopGlut_Product_Tabs_Templates::default_icon( $key ) ) . '<span class="sg-tab-name">' . $title . '</span>';
			}
		}
		return $tabs;
	}

	/**
	 * A tab name in the visitor's language (WPML or Polylang string translation). Unchanged without them.
	 *
	 * @param string $text Name.
	 * @param string $name String name.
	 * @return string
	 */
	public static function translate( $text, $name ) {
		if ( has_filter( 'wpml_translate_single_string' ) ) {
			do_action( 'wpml_register_single_string', 'ShopGlut Product Tabs', $name, $text );
			return (string) apply_filters( 'wpml_translate_single_string', $text, 'ShopGlut Product Tabs', $name );
		}
		return function_exists( 'pll__' ) ? pll__( $text ) : $text;
	}

	/** Make a tab name translatable in WPML and Polylang. */
	public static function register_string( $text, $name ) {
		if ( '' === trim( $text ) ) {
			return;
		}
		do_action( 'wpml_register_single_string', 'ShopGlut Product Tabs', $name, $text );
		if ( function_exists( 'pll_register_string' ) ) {
			pll_register_string( $name, $text, 'ShopGlut Product Tabs' );
		}
	}

	/** Quick places: key => array( label, position ). WooCommerce uses 10, 20 and 30 for its tabs. */
	public static function places() {
		return array(
			''                 => array( __( 'Use the position number', 'shopglut' ), 0 ),
			'before_desc'      => array( __( 'Before Description', 'shopglut' ), 5 ),
			'after_desc'       => array( __( 'Between Description and Additional information', 'shopglut' ), 15 ),
			'after_additional' => array( __( 'Between Additional information and Reviews', 'shopglut' ), 25 ),
			'after_all'        => array( __( 'After all the standard tabs', 'shopglut' ), 99 ),
		);
	}

	/** Name of a saved tab in admin lists: the nickname when there is one. */
	public static function admin_name( $id ) {
		$nick = (string) ( self::tab_data( $id )['nickname'] ?? '' );
		return '' !== $nick ? $nick : get_the_title( $id );
	}

	/** Icon before a tab name: a Dashicons name becomes an icon, anything else (an emoji) stays as text. */
	public static function icon_html( $icon ) {
		if ( preg_match( '/^dashicons-[a-z0-9-]+$/', $icon ) ) {
			wp_enqueue_style( 'dashicons' );
			return '<span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span> ';
		}
		return '' === $icon ? '' : esc_html( $icon ) . ' ';
	}

	/** Gutenberg block: one saved tab, or the tabs of the current product. */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		$saved = array();
		if ( is_admin() ) {
			foreach ( ShopGlut_Product_Rules::published( self::POST_TYPE ) as $post ) {
				$saved[] = array( 'value' => $post->ID, 'label' => self::admin_name( $post->ID ) );
			}
		}
		wp_register_script( 'sg-product-tabs-block', plugins_url( 'assets/block.js', __FILE__ ), array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), SHOPGLUT_VERSION, true );
		wp_localize_script( 'sg-product-tabs-block', 'sgTabsBlock', array( 'tabs' => $saved ) );
		register_block_type(
			'shopglut/product-tab',
			array(
				'api_version'     => 2,
				'title'           => __( 'ShopGlut product tabs', 'shopglut' ),
				'editor_script'   => 'sg-product-tabs-block',
				'attributes'      => array( 'tab' => array( 'type' => 'integer', 'default' => 0 ) ),
				'render_callback' => function ( $attrs ) {
					$id = absint( $attrs['tab'] ?? 0 );
					return do_shortcode( $id ? '[shopglut_tab id="' . $id . '"]' : '[shopglut_product_tabs]' );
				},
			)
		);
	}

	/** Elementor widget with the same choice as the block. */
	public function elementor_widget( $manager ) {
		if ( class_exists( '\Elementor\Widget_Base' ) ) {
			require_once $this->dir . 'includes/class-elementor.php';
			$manager->register( new ShopGlut_Product_Tabs_Elementor() );
		}
	}

	/** Products of a "latest" or "related" tab. */
	private static function product_ids( $data, $item ) {
		if ( 'related' === $data['type'] ) {
			return wc_get_related_products( $item->get_id(), $data['limit'] );
		}
		// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A short, fixed list of items to leave out.
		return wc_get_products( array( 'status' => 'publish', 'limit' => $data['limit'], 'orderby' => 'date', 'order' => 'DESC', 'exclude' => array( $item->get_id() ), 'visibility' => 'catalog', 'return' => 'ids' ) );
	}

	/**
	 * Tab callback that prints the content.
	 *
	 * @param string $content Content as typed.
	 * @param string $extra   Escaped HTML.
	 * @param int[]  $list    Products to list.
	 * @return callable
	 */
	private function render( $content, $extra = '', $list = array() ) {
		return function () use ( $content, $extra, $list ) {
			// html() filters the typed content before shortcodes run, so forms printed by shortcodes stay whole.
			echo '<div class="sg-tab-content">' . ShopGlut_Product_Rules::html( $content ) . $extra // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				. ( $list ? do_shortcode( '[products ids="' . implode( ',', array_map( 'absint', $list ) ) . '" columns="4" orderby="post__in"]' ) : '' ) . '</div>';
		};
	}

	/**
	 * Shortcode [shopglut_product_tabs id=""]: the same output as on the product page, anywhere.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		return $this->shortcode_for_product( $atts, 'woocommerce_output_product_data_tabs' );
	}
}

return 'ShopGlut_Module_Product_Tabs';
