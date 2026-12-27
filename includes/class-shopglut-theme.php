<?php
/**
 * The active Woo Theme.
 *
 * Activating a theme installs it as a WordPress theme (named “ShopGlut · …”) and switches to it, then makes the
 * chosen version of every Woo page the active design of its ShopGlut builder, so the pages show the store's own
 * products and are set in the builders. Deactivating, or choosing another theme in WordPress, gives back the earlier
 * theme and layouts.
 *
 * A theme package is a zip made by woo-templates/_build/theme_package.py. This plugin installs only a package it is
 * given (the shopglut_theme_package filter, or the folder in the shopglut_theme_packages option): it downloads no
 * code by itself. ShopGlut Pro supplies its own.
 *
 * Free themes can always be activated. Pro themes need ShopGlut Pro, which allows them with the
 * shopglut_theme_allowed filter.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Theme class.
 */
class ShopGlut_Theme {

	/** Option: id, name, tier, style, pages (page type => title, pv, lib). */
	const OPTION = 'shopglut_active_theme';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 99 );
		add_filter( 'shopglut_designs', array( __CLASS__, 'theme_designs' ), 30 );
		add_action( 'switch_theme', array( __CLASS__, 'switched_elsewhere' ), 20, 2 );
	}

	/**
	 * Whether ShopGlut itself is switching the theme right now.
	 *
	 * @var bool
	 */
	private static $switching = false;

	/**
	 * WordPress theme folder of a library theme: "shopglut-" and its name.
	 *
	 * @param string $name Theme name.
	 * @return string
	 */
	public static function slug( $name ) {
		return 'shopglut-' . trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $name ) ), '-' );
	}

	/**
	 * Description of an installed ShopGlut Woo Theme.
	 *
	 * @param string $slug Theme folder.
	 * @return array|null
	 */
	public static function package_data( $slug ) {
		if ( 0 !== strpos( $slug, 'shopglut-' ) ) {
			return null;
		}
		$file = get_theme_root( $slug ) . '/' . $slug . '/shopglut-theme.json';
		$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file.
		return is_array( $data ) && ! empty( $data['id'] ) && isset( $data['designs'], $data['versions'] ) ? $data : null;
	}

	/**
	 * The page designs of the installed ShopGlut Woo Themes. They stay listed while a theme is installed, so
	 * layouts made from them keep working.
	 *
	 * @param array $designs Designs.
	 * @return array
	 */
	public static function theme_designs( $designs ) {
		foreach ( array_keys( wp_get_themes() ) as $slug ) {
			$data = self::package_data( (string) $slug );
			if ( ! $data ) {
				continue;
			}
			$shot = get_theme_root_uri( (string) $slug ) . '/' . $slug . '/screenshot.webp';
			foreach ( (array) $data['designs'] as $design ) {
				// A version with its own preview page is drawn from that page, not from the theme's screenshot.
				$design['image'] = empty( $design['preview'] ) ? $shot : '';
				$designs[]       = $design;
			}
		}
		return $designs;
	}

	/**
	 * Install a theme's package, unless it is installed.
	 *
	 * @param array $theme Library theme.
	 * @return string Theme folder.
	 * @throws Exception When there is no package, or it cannot be installed.
	 */
	private static function install( $theme ) {
		$slug = self::slug( $theme['title'] );
		$data = self::package_data( $slug );
		if ( $data && $data['id'] === $theme['id'] ) {
			return $slug;
		}
		if ( file_exists( get_theme_root() . '/' . $slug ) ) {
			/* translators: %s: folder name */
			throw new Exception( esc_html( sprintf( __( 'The themes folder already has “%s”, which is not this theme. Rename or delete it first.', 'shopglut' ), $slug ) ) );
		}
		if ( ! current_user_can( 'install_themes' ) ) {
			throw new Exception( esc_html( __( 'You are not allowed to install themes on this site.', 'shopglut' ) ) );
		}
		$folder  = (string) get_option( 'shopglut_theme_packages', '' );
		$package = $folder && is_readable( trailingslashit( $folder ) . $slug . '.zip' ) ? trailingslashit( $folder ) . $slug . '.zip' : '';
		/**
		 * Zip of a Woo Theme: a local path or an address. ShopGlut Pro answers for its themes.
		 *
		 * @param string $package Path or URL ('' when there is none).
		 * @param array  $theme   Library theme (id, title, tier).
		 */
		$package = (string) apply_filters( 'shopglut_theme_package', $package, $theme );
		if ( '' === $package ) {
			/* translators: %s: theme name */
			throw new Exception( esc_html( sprintf( __( 'The theme package of “%s” is not available yet, so it cannot be activated.', 'shopglut' ), $theme['title'] ) ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Theme_Upgrader( $skin );
		$result   = $upgrader->install( $package );
		wp_clean_themes_cache();
		if ( true !== $result || ! self::package_data( $slug ) ) {
			$errors = is_wp_error( $result ) ? $result->get_error_message() : $skin->get_error_messages();
			/* translators: %s: reason */
			throw new Exception( esc_html( sprintf( __( 'The theme could not be installed. %s', 'shopglut' ), $errors ) ) );
		}
		return $slug;
	}

	/**
	 * Make the theme's design of some Woo pages the active layout of their builders.
	 *
	 * @param array $data  Package description.
	 * @param array $pages Page type => saved version, for the page types to set.
	 * @param array $state Activation state; gets what was changed, so it can be undone.
	 * @return array
	 */
	private static function apply_designs( $data, $pages, $state ) {
		ShopGlut_Designs::reset();
		$builders = ShopGlut_Designs::builders();
		foreach ( $builders as $kind => $builder ) {
			if ( ! isset( $pages[ $kind ] ) ) {
				continue;
			}
			$template = (string) ( $data['versions'][ $pages[ $kind ]['pv'] ] ?? '' );
			if ( ! $template || ! ShopGlut_Designs::get( $template ) ) {
				foreach ( (array) $data['designs'] as $design ) {
					if ( $design['kind'] === $kind ) {
						$template = $design['id'];
						break;
					}
				}
			}
			$modules = ShopGlut_Modules::instance();
			$module  = $modules->get( $builder );
			if ( ! $module || ! ShopGlut_Designs::get( $template ) ) {
				continue;
			}
			if ( ! $modules->is_enabled( $builder ) ) {
				$modules->set_enabled( $builder, true );
				$state['enabled'][] = $builder;
			}
			// What the store showed before the first activation comes back on deactivation.
			if ( ! isset( $state['before'][ $builder ] ) ) {
				$state['before'][ $builder ] = array_map( 'intval', wp_list_pluck( ShopGlut_Layouts::active( $builder ), 'id' ) );
			}
			$existing = ShopGlut_Designs::layouts_by_template( $module, true );
			$id       = isset( $existing[ $template ] ) ? (int) $existing[ $template ] : 0;
			if ( ! $id ) {
				$design = ShopGlut_Designs::get( $template );
				$id     = (int) ShopGlut_Layouts::create(
					$builder,
					array(
						'name'     => $design['title'],
						'template' => $template,
						'status'   => 'draft',
					)
				);
			}
			$layout = $id ? ShopGlut_Layouts::get( $id ) : null;
			if ( $layout ) {
				ShopGlut_Designs::apply( $module, $layout );
				$state['layouts'][ $builder ][] = $id;
			}
		}
		return $state;
	}

	/**
	 * Give the builders back the layouts they showed before the theme.
	 *
	 * @param array $state Activation state.
	 * @return void
	 */
	public static function restore_layouts( $state ) {
		foreach ( (array) ( $state['layouts'] ?? array() ) as $builder => $ids ) {
			$before = (array) ( $state['before'][ $builder ] ?? array() );
			foreach ( array_diff( array_unique( (array) $ids ), $before ) as $id ) {
				if ( ShopGlut_Layouts::get( $id ) ) {
					ShopGlut_Layouts::update( $id, array( 'status' => 'draft' ) );
				}
			}
			foreach ( $before as $id ) {
				if ( ShopGlut_Layouts::get( $id ) ) {
					ShopGlut_Layouts::update( $id, array( 'status' => 'active' ) );
				}
			}
		}
		foreach ( (array) ( $state['enabled'] ?? array() ) as $builder ) {
			ShopGlut_Modules::instance()->set_enabled( $builder, false );
		}
	}

	/**
	 * Another theme was chosen outside this screen (Appearance → Themes): the earlier layouts come back.
	 *
	 * @param string   $name  New theme name.
	 * @param WP_Theme $theme New theme.
	 * @return void
	 */
	public static function switched_elsewhere( $name, $theme ) {
		$saved = get_option( self::OPTION );
		if ( self::$switching || ! is_array( $saved ) || empty( $saved['slug'] ) || $theme->get_stylesheet() === $saved['slug'] ) {
			return;
		}
		self::restore_layouts( (array) ( $saved['state'] ?? array() ) );
		delete_option( self::OPTION );
	}

	/**
	 * Whether this site may use themes of a tier (see their pages and activate them).
	 *
	 * @param string $tier free | pro.
	 * @return bool
	 */
	public static function allowed( $tier ) {
		/**
		 * Whether this site may use Woo Themes of a tier. ShopGlut Pro returns true for Pro themes.
		 *
		 * @param bool   $allowed True for free themes.
		 * @param string $tier    free | pro.
		 */
		return (bool) apply_filters( 'shopglut_theme_allowed', 'free' === $tier, $tier );
	}

	/**
	 * Keep only safe colour and font values.
	 *
	 * @param mixed $style Raw style.
	 * @return array accent, hf, bf, fonts. Empty strings for values that are not accepted.
	 */
	public static function clean_style( $style ) {
		$style = is_array( $style ) ? $style : array();
		$font  = static function ( $key ) use ( $style ) {
			$value = isset( $style[ $key ] ) && is_string( $style[ $key ] ) ? $style[ $key ] : '';
			return preg_match( '/^[A-Za-z0-9 \-]{1,60}$/', $value ) ? $value : '';
		};
		$fonts = isset( $style['fonts'] ) && is_string( $style['fonts'] ) ? $style['fonts'] : '';
		return array(
			'accent' => (string) sanitize_hex_color( isset( $style['accent'] ) && is_string( $style['accent'] ) ? $style['accent'] : '' ),
			'hf'     => $font( 'hf' ),
			'bf'     => $font( 'bf' ),
			'fonts'  => 0 === strpos( $fonts, 'https://fonts.googleapis.com/css' ) ? esc_url_raw( $fonts ) : '',
		);
	}

	/**
	 * The saved theme.
	 *
	 * @return array|null id, name, tier, style, pages, allowed (false when ShopGlut Pro is needed and missing).
	 */
	public static function active() {
		$saved = get_option( self::OPTION );
		// Active means WordPress really uses the theme.
		if ( ! is_array( $saved ) || empty( $saved['id'] ) || empty( $saved['slug'] ) || get_stylesheet() !== $saved['slug'] ) {
			return null;
		}
		$tier  = isset( $saved['tier'] ) && 'free' === $saved['tier'] ? 'free' : 'pro';
		$pages = array();
		foreach ( (array) ( $saved['pages'] ?? array() ) as $kind => $page ) {
			if ( is_array( $page ) && ! empty( $page['pv'] ) ) {
				$pages[ sanitize_key( $kind ) ] = array(
					'title' => sanitize_text_field( $page['title'] ?? '' ),
					'pv'    => sanitize_text_field( $page['pv'] ),
					'lib'   => ! empty( $page['lib'] ),
				);
			}
		}
		return array(
			'id'      => sanitize_key( $saved['id'] ),
			'name'    => sanitize_text_field( $saved['name'] ?? '' ),
			'tier'    => $tier,
			'style'   => self::clean_style( $saved['style'] ?? array() ),
			'pages'   => $pages,
			'allowed' => self::allowed( $tier ),
			'slug'    => sanitize_key( $saved['slug'] ),
		);
	}

	/**
	 * Activate a theme of the library.
	 *
	 * @param string $id     Theme ID.
	 * @param array  $chosen Page type => preview path of the chosen version. Types left out get their first version.
	 * @return array The active theme.
	 * @throws Exception When the theme does not exist, needs ShopGlut Pro, or a chosen version is not in it.
	 */
	public static function activate( $id, $chosen ) {
		$library = ShopGlut_Library::full();
		$theme   = null;
		foreach ( $library['stores'] as $store ) {
			if ( $store['id'] === $id ) {
				$theme = $store;
				break;
			}
		}
		if ( ! $theme ) {
			throw new Exception( esc_html( __( 'This theme is not in the library. Press Refresh and try again.', 'shopglut' ) ) );
		}
		if ( ! self::allowed( $theme['tier'] ) ) {
			throw new Exception( esc_html( __( 'This is a Pro theme. ShopGlut Pro is needed to activate it.', 'shopglut' ) ) );
		}

		$pages = array();
		foreach ( $library['types'] as $type ) {
			$kind   = $type['id'];
			$wanted = isset( $chosen[ $kind ] ) && is_string( $chosen[ $kind ] ) ? $chosen[ $kind ] : '';
			$match  = null;
			foreach ( $theme['pages'] as $page ) {
				if ( $page['kind'] !== $kind ) {
					continue;
				}
				if ( '' === $wanted ? ( ! $match || ( ! empty( $page['lib'] ) && empty( $match['lib'] ) ) ) : $page['pv'] === $wanted ) {
					$match = $page;
					if ( '' !== $wanted ) {
						break;
					}
				}
			}
			if ( '' !== $wanted && ! $match ) {
				throw new Exception( esc_html( __( 'A chosen page version is no longer in this theme. Press Refresh and choose again.', 'shopglut' ) ) );
			}
			if ( $match ) {
				$pages[ $kind ] = array(
					'title' => $match['title'],
					'pv'    => $match['pv'],
					'lib'   => ! empty( $match['lib'] ),
				);
			}
		}

		$slug  = self::install( $theme );
		$data  = self::package_data( $slug );
		$saved = get_option( self::OPTION );
		$saved = is_array( $saved ) ? $saved : array();
		$same  = ! empty( $saved['slug'] ) && $saved['slug'] === $slug && get_stylesheet() === $slug;
		$state = (array) ( $saved['state'] ?? array() );

		if ( $same ) {
			// Only the pages whose version changed: what the owner set in the other builders stays.
			$changed = array();
			foreach ( $pages as $kind => $page ) {
				if ( ( $saved['pages'][ $kind ]['pv'] ?? '' ) !== $page['pv'] ) {
					$changed[ $kind ] = $page;
				}
			}
		} else {
			if ( ! current_user_can( 'switch_themes' ) ) {
				throw new Exception( esc_html( __( 'You are not allowed to change the theme of this site.', 'shopglut' ) ) );
			}
			$wp_theme = wp_get_theme( $slug );
			if ( $wp_theme->errors() ) {
				throw new Exception( esc_html( $wp_theme->errors()->get_error_message() ) );
			}
			// Coming from another ShopGlut theme, its layouts are put back first.
			if ( ! empty( $saved['slug'] ) && get_stylesheet() === $saved['slug'] ) {
				self::restore_layouts( $state );
				$previous = (string) ( $state['theme'] ?? '' );
			} else {
				$previous = get_stylesheet();
			}
			$state   = array( 'theme' => $previous );
			$changed = $pages;
			self::$switching = true;
			switch_theme( $slug );
			self::$switching = false;
		}
		$state = self::apply_designs( $data, $changed, $state );

		update_option(
			self::OPTION,
			array(
				'id'    => $theme['id'],
				'name'  => $theme['title'],
				'tier'  => $theme['tier'],
				'style' => $theme['style'],
				'pages' => $pages,
				'slug'  => $slug,
				'state' => $state,
			)
		);
		return self::active();
	}

	/**
	 * Deactivate: the earlier WordPress theme and page layouts come back. The theme stays installed.
	 *
	 * @return void
	 * @throws Exception When the user may not change themes.
	 */
	public static function deactivate() {
		$saved = get_option( self::OPTION );
		if ( is_array( $saved ) && ! empty( $saved['slug'] ) && get_stylesheet() === $saved['slug'] ) {
			if ( ! current_user_can( 'switch_themes' ) ) {
				throw new Exception( esc_html( __( 'You are not allowed to change the theme of this site.', 'shopglut' ) ) );
			}
			$previous = (string) ( $saved['state']['theme'] ?? '' );
			if ( ! $previous || ! wp_get_theme( $previous )->exists() ) {
				$previous = WP_DEFAULT_THEME;
			}
			if ( ! wp_get_theme( $previous )->exists() ) {
				throw new Exception( esc_html( __( 'The earlier theme is no longer installed. Choose a theme in Appearance → Themes.', 'shopglut' ) ) );
			}
			self::$switching = true;
			switch_theme( $previous );
			self::$switching = false;
		}
		if ( is_array( $saved ) ) {
			self::restore_layouts( (array) ( $saved['state'] ?? array() ) );
		}
		delete_option( self::OPTION );
	}

	/**
	 * CSS of a style: fonts for the whole storefront, the accent colour for WooCommerce buttons, prices and badges.
	 *
	 * @param array $style Clean style.
	 * @return string
	 */
	public static function css( $style ) {
		$css = '';
		// Fonts are used only with their font sheet: a font name alone would drop the store to a generic font.
		if ( $style['fonts'] && $style['bf'] ) {
			$css .= 'body,body button,body input,body select,body textarea{font-family:"' . $style['bf'] . '",sans-serif}';
		}
		if ( $style['fonts'] && $style['hf'] ) {
			$css .= 'body h1,body h2,body h3,body h4,body h5,body h6,body .wp-block-heading{font-family:"' . $style['hf'] . '",sans-serif}';
		}
		if ( $style['accent'] ) {
			$accent  = $style['accent'];
			$buttons = array(
				'body .woocommerce a.button',
				'body .woocommerce button.button',
				'body .woocommerce input.button',
				'body .woocommerce #respond input#submit',
				'body .woocommerce a.button.alt',
				'body .woocommerce button.button.alt',
				'body .woocommerce input.button.alt',
				'body .wc-block-components-button.contained',
				'body .wc-block-components-product-button .wp-block-button__link',
				'body .wc-block-grid__product-add-to-cart .wp-block-button__link',
				'body .wc-block-cart__submit-button',
			);
			$css    .= ':root{--shopglut-theme-accent:' . $accent . '}';
			$css    .= implode( ',', $buttons ) . '{background-color:' . $accent . ';border-color:' . $accent . ';color:#fff}';
			$css    .= implode( ':hover,', $buttons ) . ':hover{background-color:' . $accent . ';border-color:' . $accent . ';color:#fff;filter:brightness(.9)}';
			$css    .= 'body .woocommerce div.product p.price,body .woocommerce div.product span.price,body .woocommerce ul.products li.product .price,body .wc-block-components-product-price,body .wc-block-grid__product-price{color:' . $accent . '}';
			$css    .= 'body .woocommerce span.onsale,body .wc-block-components-product-sale-badge,body .wc-block-grid__product-onsale{background-color:' . $accent . ';border-color:' . $accent . ';color:#fff}';
			$css    .= 'body .woocommerce-message,body .woocommerce-info{border-top-color:' . $accent . '}';
		}
		return $css;
	}

	/**
	 * Colours and fonts of the active theme on the storefront.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$theme = self::active();
		// The installed theme and its designs carry their own colours and fonts.
		if ( ! $theme || ! $theme['allowed'] || get_stylesheet() === $theme['slug'] ) {
			return;
		}
		if ( $theme['style']['fonts'] ) {
			wp_enqueue_style( 'shopglut-theme-fonts', $theme['style']['fonts'], array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts takes no version.
		}
		$css = self::css( $theme['style'] );
		if ( $css ) {
			wp_register_style( 'shopglut-theme', false, array(), SHOPGLUT_VERSION );
			wp_enqueue_style( 'shopglut-theme' );
			wp_add_inline_style( 'shopglut-theme', $css );
		}
	}

	/**
	 * Module parts for a product card the theme draws itself (home page rows).
	 *
	 * Uses the modules' own settings: nothing shows when a module is off, locked, or switched off for the
	 * product. Swatches come from ShopGlut Pro's card swatches (they add to cart in place) and, without Pro,
	 * from the free swatches, each linking to the product with that choice. In a ShopGlut Woo Theme the parts
	 * take the theme's colours; any other theme gets the modules' standard look.
	 *
	 * @param WC_Product $product Product.
	 * @return array heart and badges (HTML for the image box), title (badges before the product name), swatches
	 *               (brand first; countdown and stock last) and buttons (Quick View, Compare, Preview) under the text.
	 */
	public static function card_extras( $product ) {
		$out = array_fill_keys( array( 'heart', 'badges', 'title', 'swatches', 'buttons' ), '' );
		if ( ! $product instanceof WC_Product ) {
			return $out;
		}
		$modules = array( 'wishlist', 'brands', 'product-swatches', 'product-badges', 'quick-view', 'product-comparison', 'file-preview', 'urgency', 'custom-fields' );
		return ShopGlut_Slots::during(
			$modules,
			static function () use ( $product, $out ) {
				return self::card_parts( $product, $out );
			}
		);
	}

	/**
	 * The parts of card_extras().
	 *
	 * @param WC_Product $product Product.
	 * @param array      $out     Empty parts.
	 * @return array
	 */
	private static function card_parts( $product, $out ) {
		if ( shopglut_module_enabled( 'wishlist' ) && ! empty( $GLOBALS['shopglut_wishlist'] ) ) {
			$wishlist = $GLOBALS['shopglut_wishlist'];
			$view     = $wishlist->view( 'card_related' );
			$view['position'] = 'on-image';
			$out['heart']     = $wishlist->render( $product, $view, 'on-image' );
		}
		$brand = shopglut_module_enabled( 'brands' ) ? ShopGlut_Modules::instance()->get( 'brands' ) : null;
		if ( $brand ) {
			$out['swatches'] = $brand->card_brand( $product );
		}
		if ( shopglut_module_enabled( 'product-swatches' ) && $product->is_type( 'variable' ) ) {
			$html = (string) apply_filters( 'shopglut_design_card_footer', '', $product );
			if ( '' === $html && class_exists( 'ShopGlut_Swatches' ) && ! ShopGlut_Swatches::off_for( $product ) ) {
				$swatches = ShopGlut_Swatches::instance();
				foreach ( $product->get_variation_attributes() as $name => $options ) {
					$html = $swatches->display( $product, $name, $options, true );
					if ( $html ) {
						break;
					}
				}
			}
			$out['swatches'] .= $html;
		}
		$urgency = shopglut_module_enabled( 'urgency' ) ? ShopGlut_Modules::instance()->get( 'urgency' ) : null;
		if ( $urgency ) {
			$out['swatches'] .= $urgency->card_notes( $product );
		}
		$fields = shopglut_module_enabled( 'custom-fields' ) ? ShopGlut_Modules::instance()->get( 'custom-fields' ) : null;
		if ( $fields ) {
			$out['swatches'] .= $fields->display->card_html( $product );
		}
		// Quick View, Compare and Badges draw into a page design's card places; a home card offers the same places.
		$view = self::home_card_view();
		if ( $view && ! ShopGlut_Slots::is_open() ) {
			ShopGlut_Slots::open( $view );
			$out['badges']  = ShopGlut_Slots::draw( 'card_badges', $product, 'image' );
			$out['title']   = ShopGlut_Slots::draw( 'card_badges', $product, 'title' );
			$out['buttons'] = (string) apply_filters( 'shopglut_design_card_actions', '', $product, $view );
			ShopGlut_Slots::close();
			return $out;
		}
		// Any other theme: the standard look.
		if ( shopglut_module_enabled( 'product-badges' ) && ! empty( $GLOBALS['shopglut_product_badges'] ) ) {
			$out['badges'] = $GLOBALS['shopglut_product_badges']->image_html( $product );
			$out['title']  = $GLOBALS['shopglut_product_badges']->title_html( $product );
		}
		foreach ( array( 'shopglut_quick_view', 'shopglut_compare_button' ) as $hook ) {
			$out['buttons'] .= ShopGlut_Theme_Hooks::html( $hook, $product );
		}
		if ( shopglut_module_enabled( 'file-preview' ) ) {
			$out['buttons'] .= ShopGlut_Theme_Hooks::html( 'shopglut_file_preview', array( 'id' => $product->get_id(), 'mode' => 'button' ) );
		}
		return $out;
	}

	/**
	 * The card places of the active theme's home page, in the theme's colours.
	 *
	 * @return ShopGlut_Design_View|null
	 */
	private static function home_card_view() {
		static $view = false;
		if ( false === $view ) {
			$view  = null;
			$file  = get_template_directory() . '/shopglut-theme.json';
			$theme = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file.
			if ( is_array( $theme ) && class_exists( 'ShopGlut_Design_Router' ) ) {
				$design = array(
					'id'    => 't-' . sanitize_key( $theme['id'] ?? '' ) . '-home',
					'kind'  => 'shop',
					'style' => (array) ( $theme['style'] ?? array() ),
					'recipe' => array(),
					'slots' => array( 'card_quick_view', 'card_compare', 'card_file_preview', 'card_badges' ),
				);
				$view   = ShopGlut_Design_Router::make( 'shop', array( 'id' => 0, 'layout_id' => 0, 'template' => $design['id'], 'settings' => array(), 'name' => '' ), $design );
			}
		}
		return $view;
	}

	/**
	 * The account link of a theme's header, with the Login & Register module behind it.
	 *
	 * @param string $open  The theme's opening a tag, already escaped.
	 * @param string $inner What is inside the link, already escaped.
	 * @return string|null Null when the module is off, so the theme keeps its plain link.
	 */
	public static function account_link( $open, $inner ) {
		$module = shopglut_module_enabled( 'login-register' ) ? ShopGlut_Modules::instance()->get( 'login-register' ) : null;
		return $module && ! empty( $module->forms ) ? $module->forms->theme_link( $open, $inner ) : null;
	}

	/**
	 * Saved products of the visitor, for a theme's header or menu link.
	 *
	 * @return int|null Null when the Wishlist module or its header counter is off, so the theme leaves its link out.
	 */
	public static function wishlist_count() {
		if ( ! shopglut_module_enabled( 'wishlist' ) || empty( $GLOBALS['shopglut_wishlist'] ) ) {
			return null;
		}
		return $GLOBALS['shopglut_wishlist']->in_header() ? count( $GLOBALS['shopglut_wishlist']->all_ids() ) : null;
	}
}
