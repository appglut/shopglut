<?php
/**
 * Page designs: ready-made layouts for the WooCommerce pages, shown with the store's real data.
 *
 * A design is data (designs/designs.json, written by woo-templates/_build/export_designs.py): a layout
 * recipe, the colours and fonts of one Woo theme, and the module slots the layout has. Each design is a
 * template of the builder module of its page type. ShopGlut Pro adds its designs with the
 * shopglut_designs filter.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Designs class.
 */
class ShopGlut_Designs {

	/**
	 * Designs of this request.
	 *
	 * @var array|null
	 */
	private static $all = null;

	/**
	 * Builder templates of this request, by page type.
	 *
	 * @var array
	 */
	private static $templates = array();

	/**
	 * Page type => builder module.
	 *
	 * @return array
	 */
	public static function builders() {
		return array(
			'product'        => 'product-page',
			'shop'           => 'shop-archive',
			'cart'           => 'cart-page',
			'checkout'       => 'checkout-page',
			'my-account'     => 'account-page',
			'order-complete' => 'order-complete',
			'order-tracking' => 'order-tracking',
		);
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'shopglut_module_templates', array( __CLASS__, 'templates' ), 5, 2 );
		add_filter( 'shopglut_layout_sections', array( __CLASS__, 'layout_sections' ), 5, 3 );
	}

	/**
	 * All designs, by ID.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$all ) {
			// ShopGlut's own WooCommerce default pages come first in every builder.
			$designs = array_merge(
				self::read( SHOPGLUT_PATH . 'designs/woo-default.json' ),
				self::read( SHOPGLUT_PATH . 'designs/designs.json' ),
				// The tracking page designs are hand written, so the exporter's list stays its own.
				self::read( SHOPGLUT_PATH . 'designs/order-tracking.json' ),
				// Every Woo page version of the free Woo Themes.
				self::theme_list( SHOPGLUT_PATH . 'designs/theme-designs.json' )
			);
			/**
			 * Page designs. ShopGlut Pro adds its own.
			 *
			 * @param array $designs Designs.
			 */
			$designs   = (array) apply_filters( 'shopglut_designs', $designs );
			self::$all = array();
			foreach ( $designs as $design ) {
				if ( ! empty( $design['id'] ) && isset( self::builders()[ $design['kind'] ?? '' ] ) ) {
					self::$all[ $design['id'] ] = self::with_slots( $design );
				}
			}
		}
		return self::$all;
	}

	/**
	 * Places every layout of a page type has room for, whatever list its design came from.
	 *
	 * A theme package or a design list names the slots of its layouts when it is built. Places that every layout
	 * of a page type can draw are added here, so a theme that is already installed gets them without being built
	 * again. The same rules are in woo-templates/_build/export_designs.py (slots()), so a new build agrees.
	 *
	 * @param array $design Design.
	 * @return array
	 */
	private static function with_slots( $design ) {
		// A page with a video place has one for preview files too, and cards with a Quick view button one for Preview.
		$slots = (array) ( $design['slots'] ?? array() );
		if ( 'product' === ( $design['kind'] ?? '' ) && in_array( 'video', $slots, true ) ) {
			$slots[] = 'file_preview';
		}
		// Every product and shop page has room for the store's own fields.
		if ( in_array( $design['kind'] ?? '', array( 'product', 'shop' ), true ) ) {
			array_push( $slots, 'custom_fields', 'card_custom_fields' );
		}
		if ( in_array( 'card_quick_view', $slots, true ) ) {
			$slots[] = 'card_file_preview';
		}
		$design['slots'] = array_values( array_unique( $slots ) );
		// The default WooCommerce pages are drawn by WooCommerce itself and keep their own list.
		if ( empty( $design['recipe'] ) || '-woo-default' === substr( (string) $design['id'], -12 ) ) {
			return $design;
		}
		$extra = array();
		switch ( $design['kind'] ) {
			case 'shop':
				// Every product card style has room for the module buttons; the filter panel opens a column when the layout has none.
				$extra = array( 'card_wishlist', 'card_quick_view', 'card_compare', 'card_file_preview', 'card_badges', 'filters' );
				break;
			case 'cart':
				$extra = array( 'wishlist' ); // Saved products under the cart.
				break;
			case 'my-account':
				$extra = array( 'order_tracking', 'wishlist' ); // The latest order's parcel and the saved products.
				break;
			case 'order-complete':
				$extra = array( 'order_tracking' ); // Courier and tracking number.
				break;
		}
		$design['slots'] = array_values( array_unique( array_merge( (array) ( $design['slots'] ?? array() ), $extra ) ) );
		return $design;
	}

	/**
	 * Read the list again (a Woo Theme with its own designs was just installed).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$all       = null;
		self::$templates = array();
	}

	/**
	 * The designs of a Woo Theme page list (written by woo-templates/_build/export_theme_designs.py). Themes and
	 * layouts are stored once; each design is a layout in the colours and fonts of one theme.
	 *
	 * @param string $file Path.
	 * @param string $tier free | pro.
	 * @return array Designs. Entries of the free plugin's Pro list have no recipe, only what a locked card shows.
	 */
	public static function theme_list( $file, $tier = 'free' ) {
		$data = self::read( $file );
		$out  = array();
		foreach ( (array) ( $data['designs'] ?? array() ) as $row ) {
			$theme  = $data['themes'][ $row[0] ] ?? null;
			$layout = $data['layouts'][ $row[1] ] ?? null;
			if ( ! $theme || ! $layout ) {
				continue;
			}
			$out[] = array(
				// The same ID as in an installed theme package.
				'id'      => 't-' . $row[0] . '-' . $row[1],
				'kind'    => $layout['kind'],
				'tier'    => $tier,
				'title'   => $theme['name'] . ': ' . $layout['title'],
				'theme'   => array(
					'id'   => $row[0],
					'name' => $theme['name'],
				),
				'preview' => (string) ( $row[2] ?? '' ),
				'style'   => (array) ( $theme['style'] ?? array() ),
				'recipe'  => (array) ( $layout['recipe'] ?? array() ),
				'slots'   => (array) ( $layout['slots'] ?? array() ),
			);
		}
		return $out;
	}

	/**
	 * A design list file.
	 *
	 * @param string $file Path.
	 * @return array
	 */
	public static function read( $file ) {
		$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file.
		return is_array( $data ) ? $data : array();
	}

	/**
	 * One design.
	 *
	 * @param string $id Design ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Whether a layout template is a page design.
	 *
	 * @param string $template Template ID.
	 * @return bool
	 */
	public static function is_design( $template ) {
		// "d-" for ShopGlut's designs, "t-" for the pages of the Woo Themes.
		return 1 === preg_match( '/^[dt]-/', (string) $template );
	}

	/**
	 * How many designs each builder lists (Free and Pro), by page type. Shown on the dashboard.
	 *
	 * @return array
	 */
	public static function counts() {
		$counts = array();
		foreach ( self::builders() as $kind => $id ) {
			$module          = ShopGlut_Modules::instance()->get( $id );
			$counts[ $kind ] = $module ? count( self::templates( array(), $module ) ) : 0;
		}
		return $counts;
	}

	/**
	 * The designs as templates of their builder module.
	 *
	 * @param array           $templates Templates.
	 * @param ShopGlut_Module $module    Module.
	 * @return array
	 */
	public static function templates( $templates, $module ) {
		$kind = array_search( $module->id(), self::builders(), true );
		if ( ! $kind ) {
			return $templates;
		}
		if ( isset( self::$templates[ $kind ] ) ) {
			return self::$templates[ $kind ] + $templates;
		}
		$list = self::all();
		// Without ShopGlut Pro its designs are listed (locked) from their names and pictures only.
		$teasers = array_merge( self::read( SHOPGLUT_PATH . 'designs/pro-list.json' ), self::read( SHOPGLUT_PATH . 'designs/order-tracking-pro-list.json' ), self::theme_list( SHOPGLUT_PATH . 'designs/theme-pro-list.json', 'pro' ) );
		foreach ( $teasers as $teaser ) {
			if ( ! isset( $list[ $teaser['id'] ] ) ) {
				$list[ $teaser['id'] ] = $teaser;
			}
		}
		$out = array();
		foreach ( $list as $id => $design ) {
			if ( $design['kind'] !== $kind ) {
				continue;
			}
			$theme_page = 0 === strpos( $id, 't-' );
			$image      = 'designs/images/' . $id . '.jpg';
			$image      = ! $theme_page && is_readable( SHOPGLUT_PATH . $image ) ? SHOPGLUT_URL . $image : (string) ( $design['image'] ?? '' );
			$out[ $id ] = array(
				'title'       => $design['title'],
				'image'       => $image,
				'theme'       => empty( $design['default'] ) ? (string) $design['theme']['name'] : '',
				// The preview page, shown in full from the card (and drawn small on it when there is no picture).
				'preview'     => empty( $design['preview'] ) ? '' : ShopGlut_Library::base() . $design['preview'],
				'pro'         => 'pro' === $design['tier'],
				'description' => ! empty( $design['default'] )
					? __( 'Looks like WooCommerce’s own page, uses your site’s fonts and works with every module', 'shopglut' )
					/* translators: %s: theme name */
					: sprintf( __( 'From the %s theme', 'shopglut' ), $design['theme']['name'] ),
			);
		}
		self::$templates[ $kind ] = $out;
		return $out + $templates;
	}

	/**
	 * The active design layout of a page type.
	 *
	 * @param string $kind    Page type.
	 * @param array  $context Display rule context.
	 * @return array|null array( layout, design ).
	 */
	public static function active( $kind, $context = array() ) {
		$layout = self::preview_layout( $kind );
		$layout = $layout ? $layout : shopglut_get_active_layout( self::builders()[ $kind ], $context );
		if ( ! $layout || ! self::is_design( $layout['template'] ) ) {
			return null;
		}
		$design = self::get( $layout['template'] );
		return $design ? array( $layout, $design ) : null;
	}

	/* ---------------------------------------------------------------------
	 * Using a design: preview a saved draft, apply it to the store
	 * ------------------------------------------------------------------- */

	/**
	 * The draft a shop manager asked to preview (?shopglut_preview=ID). Nobody else sees it.
	 *
	 * @param string $kind Page type.
	 * @return array|null Layout.
	 */
	public static function preview_layout( $kind ) {
		$original = self::original_layout( $kind );
		if ( $original ) {
			return $original;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only, and only for shop managers.
		$id = isset( $_GET['shopglut_preview'] ) ? absint( $_GET['shopglut_preview'] ) : 0;
		if ( ! $id || ! isset( self::builders()[ $kind ] ) || ! current_user_can( ShopGlut_Admin::cap( 'module:' . self::builders()[ $kind ] ) ) ) {
			return null;
		}
		$layout = ShopGlut_Layouts::get( $id );
		return ( $layout && self::builders()[ $kind ] === $layout['module'] && self::get( $layout['template'] ) ) ? ShopGlut_Design_Live::with_draft( $layout ) : null;
	}

	/**
	 * Address that shows a layout's saved draft on a real page ('' when the store has no such page yet).
	 *
	 * @param array $layout Layout.
	 * @return string
	 */
	public static function preview_url( $layout ) {
		$design = self::is_design( $layout['template'] ) ? self::get( $layout['template'] ) : null;
		$url    = $design ? self::sample_url( $design['kind'] ) : '';
		return $url ? add_query_arg( 'shopglut_preview', (int) $layout['id'], $url ) : '';
	}

	/**
	 * A real page of the store for a page type ('' when the store has none yet).
	 *
	 * @param string $kind Page type.
	 * @return string
	 */
	private static function sample_url( $kind ) {
		if ( ! function_exists( 'wc_get_page_permalink' ) ) {
			return '';
		}
		switch ( $kind ) {
			case 'product':
				$products = wc_get_products(
					array(
						'limit'  => 1,
						'status' => 'publish',
						'type'   => array( 'variable', 'simple' ),
					)
				);
				return $products ? $products[0]->get_permalink() : '';
			case 'order-complete':
				$orders = wc_get_orders(
					array(
						'limit' => 1,
						'type'  => 'shop_order',
					)
				);
				return $orders ? $orders[0]->get_checkout_order_received_url() : '';
			case 'my-account':
				return (string) wc_get_page_permalink( 'myaccount' );
			case 'order-tracking':
				$module = ShopGlut_Modules::instance()->get( 'order-tracking' );
				return $module ? $module->page_url() : '';
			default:
				return (string) wc_get_page_permalink( $kind );
		}
	}

	/**
	 * Whether a shop manager looks at a template on a page of the store.
	 *
	 * @return bool
	 */
	public static function is_preview() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		return ( isset( $_GET['shopglut_original'] ) || isset( $_GET['shopglut_preview'] ) ) && current_user_can( ShopGlut_Admin::cap( 'menu' ) );
	}

	/**
	 * A design as it comes, without anyone's changes (?shopglut_original=ID), for shop managers.
	 *
	 * @param string $kind Page type.
	 * @return array|null A layout that is not saved.
	 */
	private static function original_layout( $kind ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only, and only for shop managers.
		$id     = isset( $_GET['shopglut_original'] ) ? sanitize_key( wp_unslash( $_GET['shopglut_original'] ) ) : '';
		$design = $id ? self::get( $id ) : null;
		if ( ! $design || $design['kind'] !== $kind || ! current_user_can( ShopGlut_Admin::cap( 'module:' . self::builders()[ $kind ] ) ) ) {
			return null;
		}
		return array(
			'id'       => 0,
			'module'   => self::builders()[ $kind ],
			'template' => $design['id'],
			'name'     => $design['title'],
			'status'   => 'draft',
			'priority' => 0,
			'settings' => array(),
		);
	}

	/**
	 * The original look of a template, for the preview window: the theme page a design comes from, else the
	 * design as it comes on a page of the store, else the template's picture.
	 *
	 * @param array $template Template (see ShopGlut_Module::get_templates()).
	 * @return array|null array( type: page | image, url ).
	 */
	public static function original( $template ) {
		// A design with a preview page shows it, also while it is locked.
		if ( ! empty( $template['preview'] ) ) {
			return array(
				'type' => 'page',
				'url'  => $template['preview'],
			);
		}
		$design = empty( $template['locked'] ) && self::is_design( $template['id'] ?? '' ) ? self::get( $template['id'] ) : null;
		if ( $design ) {
			if ( ! empty( $design['preview'] ) ) {
				return array(
					'type' => 'page',
					'url'  => ShopGlut_Library::base() . $design['preview'],
				);
			}
			$url = self::sample_url( $design['kind'] );
			if ( $url ) {
				return array(
					'type' => 'page',
					'url'  => add_query_arg( 'shopglut_original', $design['id'], $url ),
				);
			}
		}
		return empty( $template['image'] ) ? null : array(
			'type' => 'image',
			'url'  => $template['image'],
		);
	}

	/**
	 * Whether a layout is meant for the whole page type, not for chosen products.
	 *
	 * @param array $layout Layout.
	 * @return bool
	 */
	public static function is_general( $layout ) {
		return 0 === ShopGlut_Layouts::specificity( $layout );
	}

	/**
	 * The layout the store shows by default for a builder: the first active general one that can run.
	 *
	 * @param ShopGlut_Module $module Module.
	 * @return array|null
	 */
	public static function live_layout( $module ) {
		$templates = $module->get_templates();
		foreach ( ShopGlut_Layouts::active( $module->id() ) as $layout ) {
			if ( self::is_general( $layout ) && isset( $templates[ $layout['template'] ] ) && ! $templates[ $layout['template'] ]['locked'] ) {
				return $layout;
			}
		}
		return null;
	}

	/**
	 * The newest layout made from each template of a builder, preferring the one the store shows.
	 *
	 * @param ShopGlut_Module $module  Module.
	 * @param bool            $general Only layouts for the whole page type.
	 * @return array template => layout ID.
	 */
	public static function layouts_by_template( $module, $general = false ) {
		$result = ShopGlut_Layouts::query(
			$module->id(),
			array(
				'per_page' => 200,
				'orderby'  => 'id',
				'order'    => 'desc',
			)
		);
		$out    = array();
		foreach ( $result['items'] as $row ) {
			if ( ! isset( $out[ $row['template'] ] ) && ( ! $general || self::is_general( $row ) ) ) {
				$out[ $row['template'] ] = (int) $row['id'];
			}
		}
		// An active layout wins over a newer draft of the same template.
		foreach ( array_reverse( ShopGlut_Layouts::active( $module->id() ) ) as $row ) {
			if ( ! $general || self::is_general( $row ) ) {
				$out[ $row['template'] ] = (int) $row['id'];
			}
		}
		$live = self::live_layout( $module );
		if ( $live ) {
			$out[ $live['template'] ] = (int) $live['id'];
		}
		return $out;
	}

	/**
	 * Pages of a shop layout that is meant for every category; other builders have one kind of page.
	 *
	 * @param array $layout Layout.
	 * @return array
	 */
	private static function pages( $layout ) {
		if ( 'shop-archive' !== $layout['module'] ) {
			return array( 'all' );
		}
		$pages = (array) ( $layout['settings']['display']['pages'] ?? array() );
		return $pages ? $pages : array( 'shop', 'categories', 'tags', 'search' );
	}

	/**
	 * Templates the store shows now: template => 'all' for a whole page type, 'some' for chosen products,
	 * categories or pages only.
	 *
	 * @param ShopGlut_Module $module Module.
	 * @return array
	 */
	public static function in_use( $module ) {
		$templates = $module->get_templates();
		$out       = array();
		$covered   = array();
		foreach ( ShopGlut_Layouts::active( $module->id() ) as $layout ) {
			$id = $layout['template'];
			if ( ! isset( $templates[ $id ] ) || $templates[ $id ]['locked'] ) {
				continue;
			}
			if ( ! self::is_general( $layout ) ) {
				$out[ $id ] = $out[ $id ] ?? 'some';
				continue;
			}
			$pages = self::pages( $layout );
			// Another layout with a higher place shows on all of its pages.
			if ( array_diff( $pages, $covered ) ) {
				$out[ $id ] = count( $pages ) < 4 && 'shop-archive' === $module->id() ? 'some' : 'all';
				$covered    = array_merge( $covered, $pages );
			}
		}
		return $out;
	}

	/**
	 * Make one layout the store's design for its page type: it is switched on and the other layouts for the
	 * whole page type become drafts (kept, with their settings). Layouts for chosen products stay, and so does
	 * a shop layout for pages this one is not used on; on pages both have, the one applied last shows.
	 *
	 * @param ShopGlut_Module $module Module.
	 * @param array           $layout Layout of the module.
	 * @return int Number of layouts switched to draft.
	 */
	public static function apply( $module, $layout ) {
		$off = 0;
		$top = 0;
		foreach ( ShopGlut_Layouts::active( $module->id() ) as $other ) {
			if ( (int) $other['id'] !== (int) $layout['id'] && self::is_general( $layout ) && self::is_general( $other ) ) {
				if ( ! array_diff( self::pages( $other ), self::pages( $layout ) ) ) {
					ShopGlut_Layouts::update( $other['id'], array( 'status' => 'draft' ) );
					++$off;
				} else {
					$top = max( $top, (int) $other['priority'] + 1 );
				}
			}
		}
		$data = array( 'status' => 'active' );
		if ( $top > (int) $layout['priority'] ) {
			$data['priority'] = $top;
		}
		// An applied shop design covers every product list, unless the owner chose pages in its editor.
		if ( 'shop-archive' === $module->id() && empty( $layout['settings']['display']['pages'] ) ) {
			$settings                     = $layout['settings'];
			$settings['display']['pages'] = array( 'shop', 'categories', 'tags', 'search' );
			$data['settings']             = $settings;
		}
		ShopGlut_Layouts::update( $layout['id'], $data );
		return $off;
	}

	/* ---------------------------------------------------------------------
	 * Sections: what each page is made of, and how each part can be changed
	 * ------------------------------------------------------------------- */

	/**
	 * Sections of a page type: key => array( label, CSS selector, extra fields ).
	 *
	 * @param string $kind Page type.
	 * @return array
	 */
	public static function sections( $kind ) {
		$title = array( __( 'Page title area', 'shopglut' ), '.ta, .crumbline, .pagehead' );
		$map   = array(
			'product'        => array(
				'title_area'  => $title,
				'gallery'     => array( __( 'Gallery', 'shopglut' ), '.gal' ),
				'name'        => array( __( 'Product name and rating', 'shopglut' ), '.sgd-s-name', 'order' => 10 ),
				'price'       => array( __( 'Price', 'shopglut' ), '.sgd-s-price', 'order' => 20 ),
				'summary'     => array( __( 'Short description', 'shopglut' ), '.sgd-s-summary', 'order' => 30 ),
				'urgency'     => array( __( 'Sales, stock and countdown', 'shopglut' ), '.sgd-s-urgency', 'order' => 40 ),
				'buy'         => array( __( 'Options and add to cart', 'shopglut' ), '.sgd-s-buy', 'order' => 50 ),
				'details'     => array( __( 'SKU, categories and tags', 'shopglut' ), '.sgd-s-details', 'order' => 60 ),
				'assurance'   => array( __( 'Delivery and payment notes', 'shopglut' ), '.sgd-s-assurance', 'order' => 70, 'texts' => array( 'delivery_lines' => __( 'Delivery notes (one per line)', 'shopglut' ), 'payment_lines' => __( 'Payment methods to name (one per line)', 'shopglut' ), 'highlights' => __( 'Product highlights (one per line)', 'shopglut' ) ) ),
				'share'       => array( __( 'Share links', 'shopglut' ), '.sgd-s-share', 'order' => 80 ),
				'tabs'        => array( __( 'Tabs and details', 'shopglut' ), '.sgd-tabs' ),
				'related'     => array( __( 'Related products', 'shopglut' ), '.sgd-related', 'heading' => __( 'You may also like', 'shopglut' ) ),
				'recent'      => array( __( 'Recently viewed', 'shopglut' ), '.sgd-recent', 'heading' => __( 'Recently viewed', 'shopglut' ) ),
				'perks'       => array( __( 'Store promises strip', 'shopglut' ), '.sgd-perks', 'texts' => array( 'perk_lines' => __( 'One per line: Title | short text', 'shopglut' ) ) ),
				'sticky'      => array( __( 'Sticky buy bar', 'shopglut' ), '.stickybar' ),
			),
			'shop'           => array(
				'title_area' => $title,
				'promo'      => array( __( 'Promotion banner', 'shopglut' ), '.sgd-promo', 'texts' => array( 'promo_title' => __( 'Banner heading (empty hides the banner)', 'shopglut' ), 'promo_text' => __( 'Small text', 'shopglut' ), 'promo_link' => __( 'Link', 'shopglut' ) ) ),
				'categories' => array( __( 'Category row', 'shopglut' ), '.catrow' ),
				'filters'    => array( __( 'Filters', 'shopglut' ), '.sfilters, .catmenu, .topfilters, .drawer' ),
				'toolbar'    => array( __( 'Toolbar', 'shopglut' ), '.toolbar, .applied' ),
				'products'   => array( __( 'Products', 'shopglut' ), '.sgd-listing', 'columns' => true ),
				'pager'      => array( __( 'Pagination', 'shopglut' ), '.sgd-pager' ),
				'perks'      => array( __( 'Store promises strip', 'shopglut' ), '.sgd-perks', 'texts' => array( 'perk_lines' => __( 'One per line: Title | short text', 'shopglut' ) ) ),
			),
			'cart'           => array(
				'title_area' => $title,
				'steps'      => array( __( 'Steps', 'shopglut' ), '.sgd-steps' ),
				'notices'    => array( __( 'Free shipping bar', 'shopglut' ), '.sgd-before' ),
				'items'      => array( __( 'Cart items', 'shopglut' ), '.woocommerce-cart-form' ),
				'totals'     => array( __( 'Totals', 'shopglut' ), '.cart_totals' ),
				'saved'      => array( __( 'Saved products', 'shopglut' ), '.sgd-saved', 'heading' => __( 'Saved products', 'shopglut' ) ),
				'cross'      => array( __( 'Suggestions', 'shopglut' ), '.sgd-cross', 'heading' => __( 'You may be interested in', 'shopglut' ) ),
				'perks'      => array( __( 'Store promises strip', 'shopglut' ), '.sgd-perks', 'texts' => array( 'perk_lines' => __( 'One per line: Title | short text', 'shopglut' ) ) ),
			),
			'checkout'       => array(
				'title_area' => $title,
				'steps'      => array( __( 'Steps', 'shopglut' ), '.sgd-steps' ),
				'notices'    => array( __( 'Free shipping bar', 'shopglut' ), '.sgd-before' ),
				'fields'     => array( __( 'Customer details', 'shopglut' ), '#customer_details' ),
				'summary'    => array( __( 'Order summary', 'shopglut' ), '.woocommerce-checkout-review-order-table' ),
				'payment'    => array( __( 'Payment', 'shopglut' ), '#payment' ),
				'perks'      => array( __( 'Store promises strip', 'shopglut' ), '.sgd-perks', 'texts' => array( 'perk_lines' => __( 'One per line: Title | short text', 'shopglut' ) ) ),
			),
			'my-account'     => array(
				'title_area' => $title,
				'signin'     => array( __( 'Sign in and register', 'shopglut' ), '.sgd-auth', 'texts' => array( 'benefit_lines' => __( 'Account benefits, one per line: Title | short text', 'shopglut' ) ) ),
				'menu'       => array( __( 'Account menu', 'shopglut' ), '.woocommerce-MyAccount-navigation' ),
				'content'    => array( __( 'Content area', 'shopglut' ), '.woocommerce-MyAccount-content' ),
				'dashboard'  => array( __( 'Dashboard blocks', 'shopglut' ), '.sgd-dash', 'texts' => array( 'reward_text' => __( 'Reward message (empty hides it)', 'shopglut' ) ) ),
			),
			'order-complete' => array(
				'title_area' => $title,
				'steps'      => array( __( 'Steps', 'shopglut' ), '.sgd-steps' ),
				'hero'       => array( __( 'Thank-you message', 'shopglut' ), '.thanks', 'heading' => __( 'Thank you. Your order has been received.', 'shopglut' ) ),
				'strip'      => array( __( 'Order facts strip', 'shopglut' ), '.ostrip' ),
				'body'       => array( __( 'Order details', 'shopglut' ), '.sgd-complete', 'texts' => array( 'next_lines' => __( 'What happens next, one per line', 'shopglut' ), 'help_text' => __( 'Help message (empty hides it)', 'shopglut' ), 'reward_text' => __( 'Reward message (empty hides it)', 'shopglut' ) ) ),
				'cross'      => array( __( 'Suggestions', 'shopglut' ), '.sgd-cross', 'heading' => __( 'You may also like', 'shopglut' ) ),
				'perks'      => array( __( 'Store promises strip', 'shopglut' ), '.sgd-perks', 'texts' => array( 'perk_lines' => __( 'One per line: Title | short text', 'shopglut' ) ) ),
			),
			'order-tracking' => array(
				'title_area' => $title,
				'form'       => array( __( 'Lookup form', 'shopglut' ), '.sgd-find', 'heading' => __( 'Where is my order?', 'shopglut' ), 'texts' => array( 'intro_text' => __( 'Words above the form', 'shopglut' ) ) ),
				'status'     => array( __( 'Order facts', 'shopglut' ), '.sgd-facts' ),
				'steps'      => array( __( 'Progress steps', 'shopglut' ), '.sgd-progress' ),
				'body'       => array( __( 'Order details', 'shopglut' ), '.sgd-tracked', 'texts' => array( 'help_text' => __( 'Help message (empty hides it)', 'shopglut' ) ) ),
				'cross'      => array( __( 'Suggestions', 'shopglut' ), '.sgd-cross', 'heading' => __( 'You may also like', 'shopglut' ) ),
				'perks'      => array( __( 'Store promises strip', 'shopglut' ), '.sgd-perks', 'texts' => array( 'perk_lines' => __( 'One per line: Title | short text', 'shopglut' ) ) ),
			),
		);
		return isset( $map[ $kind ] ) ? $map[ $kind ] : array();
	}

	/**
	 * Whether a design draws a section at all. The settings of one it never draws are not offered.
	 *
	 * @param array  $design Design.
	 * @param string $key    Section.
	 * @return bool
	 */
	private static function draws( $design, $key ) {
		$recipe = (array) ( $design['recipe'] ?? array() );
		if ( 'shop' === $design['kind'] ) {
			return 'categories' !== $key || ! empty( $recipe['catrow'] );
		}
		if ( in_array( $design['kind'], array( 'cart', 'checkout', 'order-complete' ), true ) ) {
			$slots = (array) ( $design['slots'] ?? array() );
			if ( 'steps' === $key ) {
				return ! empty( $recipe['steps'] );
			}
			if ( 'notices' === $key ) {
				return (bool) array_intersect( array( 'freebar', 'freebar-done' ), (array) ( $recipe['before'] ?? array() ) );
			}
			if ( 'cart' === $design['kind'] && 'cross' === $key ) {
				return in_array( 'cross_sells', $slots, true );
			}
			if ( 'saved' === $key ) {
				return in_array( 'wishlist', $slots, true ) && shopglut_module_enabled( 'wishlist' );
			}
		}
		if ( 'product' === $design['kind'] ) {
			if ( 'recent' === $key ) {
				return in_array( 'recent', (array) ( $recipe['below'] ?? array() ), true );
			}
			if ( 'sticky' === $key ) {
				return ! empty( $recipe['stickybar'] );
			}
		}
		return true;
	}

	/**
	 * Fields of a section that change nothing on a design.
	 *
	 * @param array  $design Design.
	 * @param string $key    Section.
	 * @return array Field IDs.
	 */
	private static function idle_fields( $design, $key ) {
		$recipe = (array) ( $design['recipe'] ?? array() );
		$idle   = array();
		if ( 'shop' === $design['kind'] ) {
			// Lists and tables have one product per row.
			if ( 'products' === $key && in_array( $recipe['grid'] ?? '', array( 'list', 'list2', 'table' ), true ) ) {
				$idle[] = 'columns';
			}
			if ( 'toolbar' === $key && ! in_array( $recipe['toolbar'] ?? '', array( 'boxed', 'dropdowns' ), true ) ) {
				$idle[] = 'accent';
			}
			// The Shop Filters module has its own colours.
			if ( 'filters' === $key && shopglut_module_enabled( 'shop-filters' ) ) {
				$idle[] = 'accent';
			}
		}
		if ( 'product' === $design['kind'] ) {
			if ( 'gallery' === $key ) {
				$idle[] = 'text';
			}
			// Fixed to the bottom of the window.
			if ( 'sticky' === $key ) {
				$idle[] = 'gap';
			}
			// The buy box has a column of its own.
			if ( 'buy' === $key && in_array( $recipe['layout'] ?? '', array( 'three', 'wide-top' ), true ) ) {
				$idle[] = 'order';
			}
		}
		return $idle;
	}

	/**
	 * Editor options of a design layout: colours and fonts of the page, then every section.
	 *
	 * @param array           $sections Sections so far.
	 * @param array           $layout   Layout row.
	 * @param ShopGlut_Module $module   Module.
	 * @return array
	 */
	public static function layout_sections( $sections, $layout, $module ) {
		$design = self::is_design( $layout['template'] ) ? self::get( $layout['template'] ) : null;
		if ( ! $design ) {
			return $sections;
		}
		$color = static function ( $id, $title ) {
			return array(
				'id'    => $id,
				'type'  => 'color',
				'title' => $title,
			);
		};
		$number = static function ( $id, $title, $min, $max, $unit = 'px' ) {
			return array(
				'id'    => $id,
				'type'  => 'spinner',
				'title' => $title,
				'min'   => $min,
				'max'   => $max,
				'unit'  => $unit,
			);
		};
		$box = static function ( $id, $title, $icon, $fields ) {
			return array(
				'id'     => $id,
				'title'  => $title,
				'icon'   => $icon,
				'fields' => array(
					array(
						'id'     => $id,
						'type'   => 'fieldset',
						'fields' => $fields,
					),
				),
			);
		};

		// Without fonts of its own a design always uses the site's.
		$fonts = array(
			'id'      => 'fonts',
			'type'    => 'button_set',
			'title'   => __( 'Fonts', 'shopglut' ),
			'options' => array(
				'design' => __( 'Design fonts (Google Fonts)', 'shopglut' ),
				'site'   => __( 'Site fonts', 'shopglut' ),
			),
			'default' => empty( $design['default'] ) ? 'design' : 'site',
		);

		$own = array(
			$box(
				'sgd_page',
				__( 'Colours and fonts', 'shopglut' ),
				'dashicons-art',
				array_filter( array_merge( array(
					array(
						'type'    => 'notice',
						'style'   => 'info',
						'content' => esc_html(
							! empty( $design['default'] )
								? __( 'ShopGlut’s own WooCommerce default page. Leave a field empty to keep the design’s own value.', 'shopglut' )
								/* translators: 1: design name 2: theme name */
								: sprintf( __( '“%1$s” from the %2$s theme. Leave a field empty to keep the design’s own value.', 'shopglut' ), $design['title'], $design['theme']['name'] )
						),
					),
					$color( 'accent', __( 'Accent colour', 'shopglut' ) ),
					$color( 'paper', __( 'Page background', 'shopglut' ) ),
					$color( 'ink', __( 'Text colour', 'shopglut' ) ),
					$color( 'stone', __( 'Muted text colour', 'shopglut' ) ),
					// The default cart has no panels.
					! empty( $design['default'] ) && 'cart' === $design['kind'] ? null : $color( 'soft', __( 'Panel background', 'shopglut' ) ),
					$color( 'line', __( 'Border colour', 'shopglut' ) ),
					$number( 'radius', __( 'Corner radius', 'shopglut' ), 0, 40 ),
					$number( 'width', __( 'Content width', 'shopglut' ), 800, 1800 ),
					$number( 'font_size', __( 'Base text size', 'shopglut' ), 12, 22 ),
				), empty( $design['style']['hf'] ) && empty( $design['style']['bf'] ) ? array() : array( $fonts ) ) )
			),
		);

		foreach ( self::sections( $design['kind'] ) as $key => $info ) {
			if ( ! self::draws( $design, $key ) ) {
				continue;
			}
			$fields = array(
				array(
					'id'      => 'show',
					'type'    => 'switcher',
					'title'   => __( 'Show this section', 'shopglut' ),
					'default' => true,
				),
			);
			if ( isset( $info['order'] ) ) {
				$fields[] = array(
					'id'      => 'order',
					'type'    => 'spinner',
					'title'   => __( 'Order in the product summary (lower comes first)', 'shopglut' ),
					'min'     => 1,
					'max'     => 200,
					'default' => $info['order'],
				);
			}
			if ( isset( $info['heading'] ) ) {
				$fields[] = array(
					'id'         => 'heading',
					'type'       => 'text',
					'title'      => __( 'Heading', 'shopglut' ),
					'attributes' => array( 'placeholder' => $info['heading'] ),
				);
			}
			if ( ! empty( $info['columns'] ) ) {
				$fields[] = $number( 'columns', __( 'Products per row', 'shopglut' ), 1, 6, '' );
				$fields[] = $number( 'per_page', __( 'Products per page', 'shopglut' ), 1, 96, '' );
			}
			foreach ( (array) ( $info['texts'] ?? array() ) as $id => $label ) {
				$fields[] = array(
					'id'    => $id,
					'type'  => false !== strpos( $id, 'lines' ) || 'highlights' === $id ? 'textarea' : 'text',
					'title' => $label,
				);
			}
			$fields[] = $color( 'text', __( 'Text colour', 'shopglut' ) );
			$fields[] = $color( 'bg', __( 'Background', 'shopglut' ) );
			$fields[] = $color( 'accent', __( 'Accent colour', 'shopglut' ) );
			$fields[] = $number( 'size', __( 'Text size', 'shopglut' ), 10, 60 );
			$fields[] = $number( 'pad', __( 'Inner spacing', 'shopglut' ), 0, 80 );
			$fields[] = $number( 'gap', __( 'Space above', 'shopglut' ), 0, 120 );
			$fields[] = $number( 'radius', __( 'Corner radius', 'shopglut' ), 0, 40 );

			$idle   = self::idle_fields( $design, $key );
			$fields = array_values(
				array_filter(
					$fields,
					static function ( $field ) use ( $idle ) {
						return ! in_array( $field['id'], $idle, true );
					}
				)
			);

			$own[] = $box( 'sgd_' . $key, $info[0], 'dashicons-layout', $fields );
		}
		return array_merge( $own, $sections );
	}
}
