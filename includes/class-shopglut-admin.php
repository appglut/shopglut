<?php
/**
 * Admin pages.
 *
 * Every ShopGlut screen is a WordPress admin page drawn by a React app (resources/<entry>.js)
 * under a shared header, with the WordPress menu, toolbar and notices hidden. Option screens
 * (Global Settings, module Settings, the layout editor) print an AppGlut panel from PHP and the
 * React app only draws the header above it.
 *
 * Pages:
 *   shopglut                     Dashboard        (dashboard)
 *   shopglut-modules             Modules          (modules)
 *   shopglut-modules&category=X  Modules of one type: each type is a menu item (modules)
 *   shopglut-{module}            Module: layouts list, or its Settings panel (layouts | panel), not in the menu
 *   shopglut-{module}&tab=settings  Module Settings panel                   (panel)
 *   shopglut-layout&layout_id=N  Layout editor    (panel)
 *   shopglut-settings            Global Settings  (panel)
 *   shopglut-themes           Woo Themes, the template library (templates)
 *   shopglut-setup               Store Setup: a Woo Theme, default Woo pages or the theme's own (templates)
 *   shopglut-tools               Tools            (tools)
 *   shopglut-pro                 Pro features     (app)
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Admin class.
 */
class ShopGlut_Admin {

	/** Top-level menu slug. */
	const MENU = 'shopglut';

	/** Modules with a second page that shows only their ready-made templates (shopglut-{module}-templates). */
	const TEMPLATE_PAGES = array( 'product-swatches' );

	/**
	 * Single instance.
	 *
	 * @var ShopGlut_Admin|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return ShopGlut_Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		// Woo Themes moved from page=shopglut-templates; old links and bookmarks still work.
		add_action(
			'admin_menu',
			static function () {
				global $pagenow;
				if ( 'admin.php' === $pagenow && isset( $_GET['page'] ) && 'shopglut-templates' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					wp_safe_redirect( admin_url( 'admin.php?page=shopglut-themes' ) );
					exit;
				}
			},
			0
		);
		// Before the layout panel is built (priority 5), which needs the layout's ID.
		add_action( 'admin_init', array( $this, 'resolve_layout_url' ), 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_head', array( $this, 'menu_icon_styles' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_filter( 'script_loader_tag', array( $this, 'module_attribute' ), 10, 2 );
		add_filter( 'plugin_action_links_' . SHOPGLUT_BASENAME, array( $this, 'action_links' ) );
		add_action( 'current_screen', array( $this, 'hidden_page_title' ) );
		add_action( 'in_admin_header', array( $this, 'plain_page_header' ) );
		add_filter( 'parent_file', array( $this, 'items_parent' ) );
		add_action( 'admin_menu', array( $this, 'finish_menus' ), PHP_INT_MAX );
	}

	/**
	 * ShopGlut pages whose content is plain PHP: they get the same header (and menu) as the others.
	 *
	 * @return string[] Page slugs.
	 */
	private function plain_pages() {
		/**
		 * Plain PHP admin pages shown under the ShopGlut header.
		 *
		 * @param string[] $pages Page slugs.
		 */
		return (array) apply_filters( 'shopglut_plain_admin_pages', array() );
	}

	/**
	 * Header root of a plain PHP page, printed above the page content.
	 *
	 * @return void
	 */
	public function plain_page_header() {
		if ( ! $this->screen_key() && ! in_array( $this->page(), $this->plain_pages(), true ) ) {
			return;
		}
		$this->print_chrome_css();
		echo '<style>body.shopglut-admin-page #wpbody-content > .wrap { margin: 20px 28px 40px; }</style>';
		$screen = get_current_screen();
		if ( $screen && $screen->is_block_editor() ) {
			// The block editor fills the window: start it under the header. Its own back button leads to the list.
			echo '<style>body.shopglut-admin-page .interface-interface-skeleton { top: 60px !important; left: 0 !important; } body.shopglut-admin-page .editor-header { top: 0 !important; } .sg-root .sg-body-tight { display: none; }</style>';
		}
		echo '<div id="shopglut-root" class="sg-root"><div class="sg-skel-header"></div></div>';
	}

	/**
	 * Hidden pages have no menu title, which WordPress uses for <title>: give the layout editor and the
	 * module pages one.
	 *
	 * @return void
	 */
	public function hidden_page_title() {
		$page = $this->page();
		$key  = '' !== $page ? $this->screen_key() : '';
		if ( $key ) {
			$GLOBALS['title'] = self::$screens[ $key ]['label']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Read by admin-header.php.
			return;
		}
		if ( 'shopglut-layout' === $page ) {
			$GLOBALS['title'] = __( 'Edit Layout', 'shopglut' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Read by admin-header.php.
			return;
		}
		$module = $this->page_module( $page );
		if ( $module ) {
			$GLOBALS['title'] = $module->get_info()['title']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Read by admin-header.php.
			} elseif ( 'shopglut-pro' === $page && empty( $GLOBALS['title'] ) ) {
			$GLOBALS['title'] = __( 'Pro Features', 'shopglut' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Read by admin-header.php.
		}
	}

	/**
	 * Module types, in menu order. Each one is a menu item that opens the Modules page filtered to it.
	 *
	 * Types without a module are left out.
	 *
	 * @return array Category key => label.
	 */
	public static function categories() {
		$used = array();
		foreach ( ShopGlut_Modules::instance()->all() as $module ) {
			$used[ $module->get_info()['category'] ] = true;
		}

		/**
		 * Module types shown in the WordPress menu and on the Modules page.
		 *
		 * @param array $categories Category key => label.
		 */
		$categories = (array) apply_filters(
			'shopglut_module_categories',
			array(
				'builders'   => __( 'Page Builders', 'shopglut' ),
				'product'    => __( 'Product Enhancements', 'shopglut' ),
				'cart'       => __( 'Cart & Checkout', 'shopglut' ),
				'engagement' => __( 'Engagement', 'shopglut' ),
			)
		);
		return array_intersect_key( $categories, $used );
	}

	/**
	 * Module type picked on the Modules page (?category=), or '' for all.
	 *
	 * @return string
	 */
	private function current_category() {
		$category = isset( $_GET['category'] ) ? sanitize_key( wp_unslash( $_GET['category'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return isset( self::categories()[ $category ] ) && ! in_array( $category, ShopGlut_Modules::locked_categories(), true ) ? $category : '';
	}

	/**
	 * Capability for a part of ShopGlut.
	 *
	 * @param string $context menu | dashboard | modules | templates | settings | tools | module:{id}.
	 * @return string
	 */
	public static function cap( $context ) {
		/**
		 * Capability required for a part of ShopGlut.
		 *
		 * @param string $cap     Capability (manage_woocommerce).
		 * @param string $context menu | dashboard | modules | templates | settings | tools | module:{id}.
		 */
		return (string) apply_filters( 'shopglut_capability', 'manage_woocommerce', (string) $context );
	}

	/**
	 * Current page slug.
	 *
	 * @return string
	 */
	private function page() {
		return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}

	/**
	 * Admin URL of a ShopGlut page.
	 *
	 * @param string $slug Page slug.
	 * @param array  $args Query args.
	 * @return string
	 */
	public static function url( $slug, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $slug ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Address of a layout's editor. A module with fixed templates (`template_url` in its info) names the
	 * template instead of the layout; a second layout of the same template keeps its ID.
	 *
	 * @param array $layout Layout row.
	 * @return string
	 */
	public static function layout_url( $layout ) {
		$module = ShopGlut_Modules::instance()->get( $layout['module'] );
		if ( $module && ! empty( $module->get_info()['template_url'] ) ) {
			$templates = $module->get_templates();
			$mine      = ShopGlut_Designs::layouts_by_template( $module );
			if ( isset( $templates[ $layout['template'] ], $mine[ $layout['template'] ] ) && (int) $layout['id'] === $mine[ $layout['template'] ] ) {
				return self::url(
					'shopglut-layout',
					array(
						'module'   => $module->id(),
						'template' => sanitize_title( $templates[ $layout['template'] ]['title'] ),
					)
				);
			}
		}
		return self::url( 'shopglut-layout', array( 'layout_id' => (int) $layout['id'] ) );
	}

	/**
	 * Open the editor by template name: find the template's saved copy, or make it. An address with the ID of
	 * that copy is sent to the name.
	 *
	 * @return void
	 */
	public function resolve_layout_url() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only picks which layout the editor opens.
		if ( wp_doing_ajax() || ! isset( $_GET['page'] ) || 'shopglut-layout' !== $_GET['page'] ) {
			return;
		}
		if ( ! empty( $_GET['layout_id'] ) ) {
			$layout = ShopGlut_Layouts::get( absint( $_GET['layout_id'] ) );
			if ( $layout && 'GET' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) && false !== strpos( self::layout_url( $layout ), 'template=' ) ) {
				wp_safe_redirect( self::layout_url( $layout ) );
				exit;
			}
			return;
		}
		if ( ! isset( $_GET['module'], $_GET['template'] ) ) {
			return;
		}
		$module = ShopGlut_Modules::instance()->get( sanitize_key( wp_unslash( $_GET['module'] ) ) );
		if ( ! $module || empty( $module->get_info()['template_url'] ) || ! current_user_can( self::cap( 'module:' . $module->id() ) ) ) {
			return;
		}
		$slug = sanitize_title( wp_unslash( $_GET['template'] ) );
		// phpcs:enable
		foreach ( $module->get_templates() as $id => $template ) {
			if ( sanitize_title( $template['title'] ) !== $slug || $template['locked'] ) {
				continue;
			}
			$mine = ShopGlut_Designs::layouts_by_template( $module );
			$new  = $mine[ $id ] ?? (int) ShopGlut_Layouts::create(
				$module->id(),
				array(
					'name'     => $template['title'],
					'template' => $id,
					'status'   => 'draft',
					'settings' => apply_filters( 'shopglut_new_layout_settings', array(), $module, $id ),
				)
			);
			if ( $new ) {
				$_GET['layout_id']     = $new;
				$_REQUEST['layout_id'] = $new;
			}
			return;
		}
	}

	/**
	 * Page slug of a module.
	 *
	 * @param string $module Module ID.
	 * @return string
	 */
	public static function module_slug( $module ) {
		return 'shopglut-' . $module;
	}

	/**
	 * The module a page belongs to.
	 *
	 * @param string $page Page slug.
	 * @return ShopGlut_Module|null
	 */
	private function page_module( $page ) {
		if ( 0 !== strpos( $page, 'shopglut-' ) ) {
			return null;
		}
		$id = substr( $page, strlen( 'shopglut-' ) );
		// A module can have a second page that shows only its ready-made templates: shopglut-{module}-templates.
		if ( ! ShopGlut_Modules::instance()->get( $id ) && '-templates' === substr( $id, -10 ) && strlen( $id ) > 10 ) {
			$id = substr( $id, 0, -10 );
			if ( ! in_array( $id, self::TEMPLATE_PAGES, true ) ) {
				return null;
			}
		}
		return ShopGlut_Modules::instance()->get( $id );
	}

	/**
	 * Screens of the modules besides their Settings: lists, reports and tools. Each is a tab of its module.
	 *
	 * @var array[] Key => array( module, label, cap, file, count ).
	 */
	private static $screens = array();

	/**
	 * Earlier page addresses of the tabs.
	 *
	 * @var string[] Page slug => key in $screens.
	 */
	private static $aliases = array();

	/**
	 * Add a page to a module, as a tab of the module's own page. Its page slug goes on working as an
	 * address: it leads to the tab. Call it on admin_menu.
	 *
	 * @param string   $module   Module ID.
	 * @param string   $label    Tab and page title.
	 * @param string   $cap      Capability.
	 * @param string   $slug     Page slug.
	 * @param callable $callback Prints the page.
	 * @param string   $tab      Tab name in the address. Default: the page slug without its prefix.
	 * @return void
	 */
	public static function add_page( $module, $label, $cap, $slug, $callback, $tab = '' ) {
		$tab = $tab ? $tab : preg_replace( '/^(sg|shopglut)-/', '', $slug );
		self::add_tab( $module, $label, $cap, $tab, $callback );
		self::$aliases[ $slug ] = $module . ':' . $tab;
	}

	/**
	 * Add a tab to a module's own page: admin.php?page=shopglut-{module}&tab={tab}. Call it on admin_menu.
	 *
	 * @param string   $module   Module ID. It needs a page of its own (settings or layouts).
	 * @param string   $label    Tab and page title.
	 * @param string   $cap      Capability. People who have only this one can open this tab and not the others.
	 * @param string   $tab      Tab name in the address.
	 * @param callable $callback Prints the tab.
	 * @return void
	 */
	public static function add_tab( $module, $label, $cap, $tab, $callback ) {
		self::$screens[ $module . ':' . $tab ] = array(
			'module'   => $module,
			'label'    => $label,
			'cap'      => $cap,
			'file'     => 'admin.php?page=' . self::module_slug( $module ) . '&tab=' . $tab,
			'count'    => 0,
			'callback' => $callback,
		);
	}

	/**
	 * Leave a tab out of the module's tabs row. It keeps its address, and the module's main list is marked
	 * while it is open. Call it after add_tab(), add_page() or add_list().
	 *
	 * @param string $module Module ID.
	 * @param string $tab    Tab name, or the key (post type, taxonomy) of a list.
	 * @return void
	 */
	public static function hide_tab( $module, $tab ) {
		$key = isset( self::$screens[ $module . ':' . $tab ] ) ? $module . ':' . $tab : $tab;
		if ( isset( self::$screens[ $key ] ) && $module === self::$screens[ $key ]['module'] ) {
			self::$screens[ $key ]['hidden'] = true;
		}
	}

	/**
	 * Address of a tab of a module.
	 *
	 * @param string $module Module ID.
	 * @param string $tab    Tab name.
	 * @param array  $args   More query args.
	 * @return string
	 */
	public static function tab_url( $module, $tab, $args = array() ) {
		return self::url( self::module_slug( $module ), array( 'tab' => $tab ) + $args );
	}

	/**
	 * Whether a tab of a module is the page that is open.
	 *
	 * @param string $module Module ID.
	 * @param string $tab    Tab name.
	 * @return bool
	 */
	public static function is_tab( $module, $tab ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads the address.
		return isset( $_GET['page'], $_GET['tab'] ) && self::module_slug( $module ) === $_GET['page'] && $tab === $_GET['tab'];
	}

	/**
	 * Key of the open tab added with add_tab(), or an empty string.
	 *
	 * @return string
	 */
	private function tab_key() {
		$page = $this->page();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $tab || 0 !== strpos( $page, 'shopglut-' ) ) {
			return '';
		}
		$key = substr( $page, strlen( 'shopglut-' ) ) . ':' . $tab;
		return isset( self::$screens[ $key ] ) ? $key : '';
	}

	/**
	 * Add an existing admin screen to a module: a post type or taxonomy list, or a comments list. Its
	 * editor screens get the ShopGlut header too.
	 *
	 * @param string $module Module ID.
	 * @param string $label  Tab title.
	 * @param string $cap    Capability.
	 * @param string $file   Address inside wp-admin, for example edit.php?post_type=sg_store.
	 * @param int    $count  Waiting items, shown beside the label.
	 * @return void
	 */
	public static function add_list( $module, $label, $cap, $file, $count = 0 ) {
		wp_parse_str( (string) wp_parse_url( $file, PHP_URL_QUERY ), $args );
		$key = $args['page'] ?? ( $args['taxonomy'] ?? ( $args['comment_type'] ?? ( $args['post_type'] ?? basename( $file, '.php' ) ) ) );
		if ( isset( self::$aliases[ $key ] ) ) {
			// A tab that was added as a page: only its count is new.
			self::$screens[ self::$aliases[ $key ] ]['count'] = (int) $count;
			return;
		}
		self::$screens[ $key ] = array(
			'module' => $module,
			'label'  => $label,
			'cap'    => $cap,
			'file'   => $file,
			'count'  => (int) $count,
		);
	}

	/**
	 * Key of the module screen that is open, or an empty string.
	 *
	 * @return string
	 */
	private function screen_key() {
		$page = $this->page();
		if ( '' !== $page ) {
			return isset( self::$screens[ $page ] ) ? $page : $this->tab_key();
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return '';
		}
		$key = '';
		if ( 'nav-menus' === $screen->base ) {
			$key = 'nav-menus';
		} elseif ( in_array( $screen->base, array( 'edit-tags', 'term' ), true ) ) {
			$key = $screen->taxonomy;
		} elseif ( in_array( $screen->base, array( 'edit', 'post' ), true ) ) {
			$key = $screen->post_type;
		} elseif ( 'edit-comments' === $screen->base && isset( $_GET['comment_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$key = sanitize_key( wp_unslash( $_GET['comment_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		return isset( self::$screens[ $key ] ) ? $key : '';
	}

	/**
	 * Runs after every module added its screens: old addresses, the count bubble, and a small menu for
	 * people who may use some screens but not the rest of ShopGlut.
	 *
	 * @return void
	 */
	public function finish_menus() {
		global $pagenow, $menu;
		$page = $this->page();
		// These pages used to be under Products, WooCommerce and Tools: old links and bookmarks go on working.
		if ( 'admin.php' !== $pagenow && isset( self::$screens[ $page ] ) && isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === $_SERVER['REQUEST_METHOD'] ) {
			$args = map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification
			unset( $args['post_type'] );
			wp_safe_redirect( add_query_arg( urlencode_deep( $args ), admin_url( 'admin.php' ) ) );
			exit;
		}
		if ( isset( self::$aliases[ $page ] ) && isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === $_SERVER['REQUEST_METHOD'] ) {
			$args = map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( isset( $args['tab'] ) ) {
				// Tabs inside the old page.
				$args['view'] = $args['tab'];
			}
			unset( $args['page'], $args['tab'], $args['post_type'] );
			wp_safe_redirect( add_query_arg( urlencode_deep( $args ), admin_url( self::$screens[ self::$aliases[ $page ] ]['file'] ) ) );
			exit;
		}
		foreach ( self::$screens as $one ) {
			$slug = self::module_slug( $one['module'] );
			if ( isset( $one['callback'] ) && ! current_user_can( self::cap( 'module:' . $one['module'] ) ) && current_user_can( $one['cap'] ) ) {
				// WordPress has noted the module page as refused for this person: open it, render_module() guards the other tabs.
				unset( $GLOBALS['_wp_submenu_nopriv'][''][ $slug ] );
				add_submenu_page( '', $one['label'], '', $one['cap'], $slug, array( $this, 'render_module' ) );
			}
		}
		if ( ! current_user_can( self::cap( 'menu' ) ) ) {
			$mine = array_filter( self::$screens, static function ( $one ) {
				return current_user_can( $one['cap'] );
			} );
			if ( $mine ) {
				$first = reset( $mine );
				add_menu_page( __( 'ShopGlut', 'shopglut' ), __( 'ShopGlut', 'shopglut' ), $first['cap'], $first['file'], '', SHOPGLUT_URL . 'global-assets/images/logo-small.png', 56 );
				foreach ( $mine as $one ) {
					add_submenu_page( $first['file'], $one['label'], esc_html( $one['label'] ), $one['cap'], $one['file'] );
				}
			}
		}
		$count = 0;
		foreach ( self::$screens as $one ) {
			$count += current_user_can( $one['cap'] ) ? $one['count'] : 0;
		}
		foreach ( $count ? (array) $menu : array() as $i => $item ) {
			if ( self::MENU === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod">' . (int) $count . '</span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the way to add a count.
			}
		}
	}

	/**
	 * WordPress menu: keep ShopGlut marked while a module's list or item is open.
	 *
	 * @param string $parent Parent file.
	 * @return string
	 */
	public function items_parent( $parent ) {
		if ( ! $this->screen_key() || ! current_user_can( self::cap( 'menu' ) ) ) {
			return $parent;
		}
		$GLOBALS['submenu_file'] = 'shopglut-modules'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the way to mark a submenu item.
		return self::MENU;
	}

	/**
	 * Register menu pages.
	 *
	 * @return void
	 */
	public function register_menus() {
		$registry = ShopGlut_Modules::instance();

		add_menu_page( __( 'ShopGlut', 'shopglut' ), __( 'ShopGlut', 'shopglut' ), self::cap( 'menu' ), self::MENU, array( $this, 'render_app' ), SHOPGLUT_URL . 'global-assets/images/logo-small.png', 56 );
		add_submenu_page( self::MENU, __( 'Dashboard', 'shopglut' ), __( 'Dashboard', 'shopglut' ), self::cap( 'dashboard' ), self::MENU, array( $this, 'render_app' ) );
		add_submenu_page( self::MENU, __( 'Modules', 'shopglut' ), __( 'All Modules', 'shopglut' ), self::cap( 'modules' ), 'shopglut-modules', array( $this, 'render_app' ) );

		// One menu item per module type: it opens the Modules page showing that type only.
		$locked = ShopGlut_Modules::locked_categories();
		foreach ( self::categories() as $category => $label ) {
			// A blocked type stays in the menu, greyed out and without a link.
			if ( in_array( $category, $locked, true ) ) {
				add_submenu_page( self::MENU, $label, '<span class="sg-menu-locked" aria-disabled="true">' . esc_html( $label ) . '</span>', self::cap( 'modules' ), '#sg-locked-' . $category );
				continue;
			}
			add_submenu_page( self::MENU, $label, $label, self::cap( 'modules' ), 'admin.php?page=shopglut-modules&category=' . $category );
		}
		add_submenu_page( self::MENU, __( 'Store Setup', 'shopglut' ), __( 'Store Setup', 'shopglut' ), self::cap( 'settings' ), ShopGlut_Setup::PAGE, array( $this, 'render_app' ) );
		add_submenu_page( self::MENU, __( 'Woo Themes', 'shopglut' ), __( 'Woo Themes', 'shopglut' ), self::cap( 'templates' ), 'shopglut-themes', array( $this, 'render_app' ) );

		// Module pages are reached from their type's page, so they stay out of the menu.
		foreach ( $registry->all() as $id => $module ) {
			if ( ! $registry->is_enabled( $id ) ) {
				continue;
			}
			$info = $module->get_info();
			$type = $info['post_type'] ? get_post_type_object( $info['post_type'] ) : null;
			if ( $type ) {
				self::add_list( $id, $info['items_label'] ? $info['items_label'] : $info['title'], $type->cap->edit_posts, 'edit.php?post_type=' . $info['post_type'] );
			}
			if ( ! $info['layouts'] && ! $module->has_settings() ) {
				continue;
			}
			add_submenu_page( '', $info['title'], '', self::cap( 'module:' . $id ), self::module_slug( $id ), array( $this, 'render_module' ) );
			if ( in_array( $id, self::TEMPLATE_PAGES, true ) ) {
				add_submenu_page( '', $info['title'], '', self::cap( 'module:' . $id ), self::module_slug( $id ) . '-templates', array( $this, 'render_module' ) );
			}
		}

		/**
		 * Add-ons add their pages here (add_submenu_page with this parent). A page drawn by the ShopGlut
		 * app is listed in shopglut_admin_entry_map as 'app' and uses render_app() as its callback.
		 *
		 * @param string         $parent Parent slug.
		 * @param ShopGlut_Admin $admin  This class.
		 */
		do_action( 'shopglut_admin_menu', self::MENU, $this );

		add_submenu_page( self::MENU, __( 'Global Settings', 'shopglut' ), __( 'Global Settings', 'shopglut' ), self::cap( 'settings' ), 'shopglut-settings', array( $this, 'render_settings' ) );
		add_submenu_page( self::MENU, __( 'Tools', 'shopglut' ), __( 'Tools', 'shopglut' ), self::cap( 'tools' ), 'shopglut-tools', array( $this, 'render_app' ) );

		if ( apply_filters( 'shopglut_show_pro_menu', ! shopglut_is_pro() ) ) {
			add_submenu_page( self::MENU, __( 'ShopGlut Pro', 'shopglut' ), '<span style="color:#fbbf24">' . esc_html__( '⭐ Go Pro', 'shopglut' ) . '</span>', self::cap( 'menu' ), 'shopglut-pro', array( $this, 'render_app' ) );
		} else {
			// No menu item, but the "Pro Features" button of a module still opens its list.
			add_submenu_page( '', __( 'Pro Features', 'shopglut' ), '', self::cap( 'menu' ), 'shopglut-pro', array( $this, 'render_app' ) );
		}

		// Hidden: layout editor.
		// The editor of a layout belongs to its module: whoever may open the module may open it.
		$layout = 'shopglut-layout' === $this->page() && isset( $_GET['layout_id'] ) ? ShopGlut_Layouts::get( absint( $_GET['layout_id'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
		add_submenu_page( '', __( 'Edit Layout', 'shopglut' ), '', self::cap( $layout ? 'module:' . $layout['module'] : 'menu' ), 'shopglut-layout', array( $this, 'render_layout_editor' ) );
	}

	/**
	 * Icon size in the WordPress menu.
	 *
	 * @return void
	 */
	public function menu_icon_styles() {
		echo '<style>#toplevel_page_shopglut .wp-menu-image img{width:20px;height:20px;padding:7px 0 0;opacity:1}#toplevel_page_shopglut a[href^="#sg-locked-"]{pointer-events:none;cursor:not-allowed;opacity:.4}</style>';
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( self::MENU ) ) . '">' . esc_html__( 'Dashboard', 'shopglut' ) . '</a>' );
		if ( ! shopglut_is_pro() ) {
			$links[] = '<a href="' . esc_url( SHOPGLUT_UPGRADE_URL ) . '" target="_blank" rel="noopener" style="color:#e94560;font-weight:600">' . esc_html__( 'Go Pro', 'shopglut' ) . '</a>';
		}
		return $links;
	}

	/**
	 * Whether this is a ShopGlut admin page.
	 *
	 * @return bool
	 */
	private function is_shopglut_page() {
		$page = $this->page();
		return '' !== $this->screen_key() || self::MENU === $page || 0 === strpos( $page, 'shopglut-' );
	}

	/**
	 * Body class on ShopGlut pages.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		return $this->is_shopglut_page() ? $classes . ' shopglut-admin-page' . ( $this->screen_key() && ! $this->tab_key() ? ' sg-list-screen' : '' ) : $classes;
	}

	/**
	 * App entry (resources/<entry>.js) of the current page.
	 *
	 * @return string
	 */
	private function entry() {
		if ( $this->screen_key() ) {
			return 'panel';
		}
		$page = $this->page();
		$map  = array(
			self::MENU          => 'dashboard',
			'shopglut-modules'  => 'modules',
			'shopglut-settings' => 'panel',
			'shopglut-layout'   => 'panel',
			'shopglut-tools'    => 'tools',
			'shopglut-themes' => 'templates',
			// Store Setup is the Woo Themes screen with the other two choices above the themes.
			ShopGlut_Setup::PAGE => 'templates',
			'shopglut-pro'      => 'app',
		);
		// The panel app draws only the header, which is all a plain PHP page needs.
		$map += array_fill_keys( $this->plain_pages(), 'panel' );
		$module = $this->page_module( $page );
		if ( $module ) {
			$map[ $page ] = $this->module_shows_layouts( $module ) ? 'layouts' : 'panel';
		}

		/**
		 * Admin pages drawn by the ShopGlut app. Add-on pages use 'app', which draws the component
		 * registered with the JS filter shopglut.adminPages.
		 *
		 * @param array $map Page slug => entry.
		 */
		$map = apply_filters( 'shopglut_admin_entry_map', $map );
		return isset( $map[ $page ] ) ? $map[ $page ] : '';
	}

	/**
	 * Whether a module page shows its layouts list (not its Settings panel).
	 *
	 * @param ShopGlut_Module $module Module.
	 * @return bool
	 */
	private function module_shows_layouts( $module ) {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return $module->get_info()['layouts'] && 'settings' !== $tab;
	}

	/**
	 * The AppGlut panel shown on the current page, if any.
	 *
	 * @return ShopGlut_Options_Panel|null
	 */
	private function current_panel() {
		$page = $this->page();
		if ( 'shopglut-settings' === $page ) {
			return AppGlut::container( ShopGlut_Settings::OPTION );
		}
		if ( 'shopglut-layout' === $page ) {
			$id = isset( $_GET['layout_id'] ) ? absint( $_GET['layout_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			return $id ? ShopGlut_Panels::layout_panel( $id ) : null;
		}
		$module = $this->tab_key() ? null : $this->page_module( $page );
		if ( $module && ! $this->module_shows_layouts( $module ) ) {
			return AppGlut::container( ShopGlut_Panels::module_option( $module->id() ) );
		}
		return null;
	}

	/**
	 * Enqueue the app of the current page and the data it reads (window.shopglut_admin).
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->is_shopglut_page() ) {
			return;
		}
		$page  = $this->page();
		$entry = $this->entry();
		if ( '' === $entry ) {
			return;
		}

		$handle = 'shopglut-' . $entry;
		$file   = SHOPGLUT_PATH . 'resources/' . $entry . '.js';

		wp_enqueue_script( 'wp-i18n' );
		wp_enqueue_script( 'wp-hooks' );
		if ( file_exists( $file ) ) {
			wp_enqueue_script( $handle, SHOPGLUT_URL . 'resources/' . $entry . '.js', array( 'react', 'react-dom', 'wp-i18n', 'wp-hooks' ), $this->asset_version( $entry . '.js' ), true );
			wp_set_script_translations( $handle, 'shopglut', SHOPGLUT_PATH . 'languages' );
		}
		foreach ( $this->entry_css( $entry ) as $css ) {
			wp_enqueue_style( 'shopglut-' . sanitize_key( pathinfo( $css, PATHINFO_FILENAME ) ), SHOPGLUT_URL . 'resources/' . $css, array(), $this->asset_version( $css ) );
		}

		if ( $this->screen_key() ) {
			$css = 'global-assets/css/screens.css';
			wp_enqueue_style( 'shopglut-screens', SHOPGLUT_URL . $css, array( 'dashicons' ), SHOPGLUT_VERSION . '.' . filemtime( SHOPGLUT_PATH . $css ) );
		}

		$panel = $this->current_panel();
		if ( $panel ) {
			wp_enqueue_media();
			$panel->enqueue_assets();
		}

		wp_localize_script( file_exists( $file ) ? $handle : 'wp-i18n', 'shopglut_admin', apply_filters( 'shopglut_admin_localize_data', $this->localize_data( $page ), $page ) );

		/**
		 * Enqueue add-on scripts for a ShopGlut page. Make them depend on $handle: they run after the
		 * app has set up window.shopglut and before it draws the page. Module scripts must be listed
		 * in the shopglut_module_script_handles filter.
		 *
		 * @param string $page   Page slug.
		 * @param string $handle App script handle.
		 * @param string $entry  App entry.
		 */
		do_action( 'shopglut_admin_enqueue_scripts', $page, $handle, $entry );
	}

	/**
	 * Version of a built file. It changes on every build: without that, browsers keep an old entry script,
	 * which loads old chunks, and some pages show an outdated header.
	 *
	 * @param string $path Path relative to resources/.
	 * @return string
	 */
	private function asset_version( $path ) {
		$file = SHOPGLUT_PATH . 'resources/' . $path;
		return file_exists( $file ) ? SHOPGLUT_VERSION . '.' . filemtime( $file ) : SHOPGLUT_VERSION;
	}

	/**
	 * CSS files of an app entry and the chunks it imports, from the Vite manifest.
	 *
	 * @param string $entry App entry.
	 * @return string[] Paths relative to resources/.
	 */
	private function entry_css( $entry ) {
		$file     = SHOPGLUT_PATH . 'resources/.vite/manifest.json';
		$manifest = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
		if ( ! is_array( $manifest ) ) {
			return array();
		}
		$css  = array();
		$seen = array();
		$walk = function ( $key ) use ( &$walk, &$css, &$seen, $manifest ) {
			if ( isset( $seen[ $key ] ) || ! isset( $manifest[ $key ] ) ) {
				return;
			}
			$seen[ $key ] = true;
			foreach ( (array) ( $manifest[ $key ]['imports'] ?? array() ) as $import ) {
				$walk( $import );
			}
			foreach ( (array) ( $manifest[ $key ]['css'] ?? array() ) as $path ) {
				$css[ $path ] = $path;
			}
		};
		$walk( 'assets/src/pages/index-' . $entry . '.jsx' );
		return array_values( $css );
	}

	/**
	 * Data for the admin app.
	 *
	 * @param string $page Page slug.
	 * @return array
	 */
	private function localize_data( $page ) {
		$registry = ShopGlut_Modules::instance();
		$modules  = array();
		$screens  = array();
		foreach ( self::$screens as $key => $one ) {
			if ( empty( $one['hidden'] ) && current_user_can( $one['cap'] ) ) {
				$screens[ $one['module'] ][] = array(
					'key'   => 'screen:' . $key,
					'label' => $one['count'] ? $one['label'] . ' (' . $one['count'] . ')' : $one['label'],
					'url'   => admin_url( $one['file'] ),
				);
			}
		}
		foreach ( $registry->all() as $id => $module ) {
			$info           = $module->get_info();
			$main           = self::$screens[ $info['post_type'] ? $info['post_type'] : $info['main_screen'] ] ?? null;
			$modules[ $id ] = array(
				'id'           => $id,
				'title'        => $info['title'],
				'icon'         => $info['icon'],
				'category'     => $info['category'],
				'layouts'      => (bool) $info['layouts'],
				'layout_label' => $info['layout_label'],
				'layouts_label' => $info['layouts_label'],
				'wide_cards'   => (bool) $info['wide_cards'],
				'pro'          => (bool) $info['pro'],
				'enabled'      => $registry->is_enabled( $id ),
				'has_settings' => $module->has_settings(),
				'screens'      => $screens[ $id ] ?? array(),
				// A module with its own list opens on it.
				'list_label'   => $main ? $main['label'] : '',
				'url'          => $main ? admin_url( $main['file'] ) : self::url( self::module_slug( $id ) ),
				'module_url'   => self::url( self::module_slug( $id ) ),
				'settings_url' => self::url( self::module_slug( $id ), array( 'tab' => 'settings' ) ),
			);
		}

		$data = array(
			'ajax_url'      => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'shopglut_admin' ),
			'version'       => SHOPGLUT_VERSION,
			'api_version'   => SHOPGLUT_EXTEND_API,
			'pro_enabled'   => shopglut_is_pro(),
			'pro_url'       => SHOPGLUT_UPGRADE_URL,
			'plugin_url'    => SHOPGLUT_URL,
			'dashboard_url' => admin_url( 'index.php' ),
			'page'          => $page,
			// May open some module screens only: no links to the rest of ShopGlut.
			'limited'       => ! current_user_can( self::cap( 'menu' ) ),
			'pages'         => array(
				'dashboard' => self::url( self::MENU ),
				'modules'   => self::url( 'shopglut-modules' ),
				'settings'  => self::url( 'shopglut-settings' ),
				'tools'     => self::url( 'shopglut-tools' ),
				'templates' => self::url( 'shopglut-themes' ),
				'setup'     => self::url( ShopGlut_Setup::PAGE ),
				'pro'       => shopglut_is_pro() ? '' : self::url( 'shopglut-pro' ),
				// Always set: the list of what Pro adds to a module.
				'pro_page'  => self::url( 'shopglut-pro' ),
				'layout'    => self::url( 'shopglut-layout' ),
			),
			'modules'       => $modules,
			'module'        => '',
			'tab'           => isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'category'      => $this->current_category(),
			'categories'    => self::categories(),
			'lockedCategories' => ShopGlut_Modules::locked_categories(),
		);

		$module = $this->page_module( $page );
		if ( $module ) {
			$data['module'] = $module->id();
			$data['tab']    = $this->tab_key() ? 'screen:' . $this->tab_key() : $data['tab'];
			if ( ! empty( self::$screens[ $this->tab_key() ]['hidden'] ) ) {
				// The module's list; without one the tab is opened from the Settings.
				$data['tab'] = $module->get_info()['post_type'] ? 'screen:' . $module->get_info()['post_type'] : 'settings';
			}
		} elseif ( $this->screen_key() ) {
			$data['module'] = self::$screens[ $this->screen_key() ]['module'];
			$data['tab']    = empty( self::$screens[ $this->screen_key() ]['hidden'] ) ? 'screen:' . $this->screen_key() : 'settings';
		}

		if ( 'shopglut-layout' === $page ) {
			$layout = ShopGlut_Layouts::get( isset( $_GET['layout_id'] ) ? absint( $_GET['layout_id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( $layout ) {
				$mod            = $registry->get( $layout['module'] );
				$templates      = $mod ? $mod->get_templates() : array();
				$data['module'] = $layout['module'];
				$data['layout'] = array(
					'id'             => $layout['id'],
					'name'           => $layout['name'],
					'template'       => $layout['template'],
					'template_title' => isset( $templates[ $layout['template'] ] ) ? $templates[ $layout['template'] ]['title'] : $layout['template'],
					'status'         => $layout['status'],
					'priority'       => $layout['priority'],
					// Product designs set modules in the editor itself.
					'module_areas'   => (bool) ShopGlut_Presentation::owned_areas( $layout['module'] ) && ! ShopGlut_Design_Modules::is_product_design( $layout ),
					'is_design'      => ShopGlut_Designs::is_design( $layout['template'] ),
					// A module with a templates page shows its look live above the settings, not as a picture of the original.
					'original'       => isset( $templates[ $layout['template'] ] ) && ! in_array( $layout['module'], self::TEMPLATE_PAGES, true ) ? ShopGlut_Designs::original( $templates[ $layout['template'] ] ) : null,
					'preview_url'    => $mod ? (string) apply_filters( 'shopglut_layout_preview_url', ShopGlut_Designs::preview_url( $layout ), $layout, $mod ) : '',
				);
			}
		}
		return $data;
	}

	/**
	 * Load app scripts as ES modules.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Handle.
	 * @return string
	 */
	public function module_attribute( $tag, $handle ) {
		$handles = apply_filters( 'shopglut_module_script_handles', array( 'shopglut-dashboard', 'shopglut-modules', 'shopglut-layouts', 'shopglut-panel', 'shopglut-tools', 'shopglut-templates', 'shopglut-app' ) );
		if ( in_array( $handle, $handles, true ) && false === strpos( $tag, 'type="module"' ) ) {
			$tag = str_replace( '<script ', '<script type="module" ', $tag );
		}
		return $tag;
	}

	/* ── Page renderers ─────────────────────────────────────────────────── */

	/**
	 * Check the capability of the current page.
	 *
	 * @param string $context Capability context.
	 * @return void
	 */
	private function guard( $context ) {
		if ( ! current_user_can( self::cap( $context ) ) ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'shopglut' ) );
		}
	}

	/**
	 * React page: root with a loading skeleton.
	 *
	 * @return void
	 */
	public function render_app() {
		$this->print_chrome_css();
		echo '<div id="shopglut-root" class="sg-root">';
		echo '<div class="sg-skel-header"></div><div class="sg-skel-body">';
		echo '<div class="sg-skel sg-skel-title"></div><div class="sg-skel sg-skel-sub"></div>';
		echo '<div class="sg-skel-grid">';
		for ( $i = 0; $i < 6; $i++ ) {
			echo '<div class="sg-skel sg-skel-card"></div>';
		}
		echo '</div></div></div>';
	}

	/**
	 * Module page: layouts list (React) or the module's Settings panel.
	 *
	 * @return void
	 */
	public function render_module() {
		$module = $this->page_module( $this->page() );
		if ( ! $module ) {
			wp_die( esc_html__( 'Unknown module.', 'shopglut' ) );
		}
		$key = $this->tab_key();
		if ( $key ) {
			if ( ! current_user_can( self::$screens[ $key ]['cap'] ) ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'shopglut' ), 403 );
			}
			// The header is already printed by plain_page_header().
			call_user_func( self::$screens[ $key ]['callback'] );
			return;
		}
		$this->guard( 'module:' . $module->id() );
		if ( $this->module_shows_layouts( $module ) ) {
			$this->render_app();
			return;
		}
		$this->render_panel_page( $this->current_panel() );
	}

	/**
	 * Global Settings page.
	 *
	 * @return void
	 */
	public function render_settings() {
		$this->guard( 'settings' );
		$this->render_panel_page( $this->current_panel() );
	}

	/**
	 * Layout editor page.
	 *
	 * @return void
	 */
	public function render_layout_editor() {
		$panel = $this->current_panel();
		if ( ! $panel instanceof ShopGlut_Layout_Panel ) {
			wp_die( esc_html__( 'This layout does not exist.', 'shopglut' ) );
		}
		$layout = ShopGlut_Layouts::get( $panel->layout_id );
		$this->guard( 'module:' . $layout['module'] );
		$this->render_panel_page( $panel );
	}

	/**
	 * Header root (React) and an AppGlut panel under it.
	 *
	 * @param ShopGlut_Options_Panel|null $panel Panel.
	 * @return void
	 */
	private function render_panel_page( $panel ) {
		$this->print_chrome_css();
		echo '<div class="sg-panel-page' . ( $panel instanceof ShopGlut_Layout_Panel ? ' is-layout' : '' ) . '">';
		echo '<div id="shopglut-root" class="sg-root"><div class="sg-skel-header"></div></div>';
		echo '<div class="sg-panel-wrap">';
		if ( $panel ) {
			$panel->render_page();
		} else {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Nothing to configure here.', 'shopglut' ) . '</p></div>';
		}
		echo '</div></div>';
	}

	/**
	 * Hide the WordPress menu, toolbar and notices on ShopGlut pages, and the skeleton styles.
	 *
	 * @return void
	 */
	private function print_chrome_css() {
		?>
		<style>
			#adminmenumain, #wpadminbar, #wpfooter, .update-nag, #wpbody-content > .notice, #wpbody-content > .error, #wpbody-content > .updated { display: none !important; }
			html.wp-toolbar { padding-top: 0 !important; }
			#wpcontent { margin-left: 0 !important; padding-left: 0 !important; }
			#wpbody-content { padding-bottom: 0 !important; }
			body.shopglut-admin-page { background: #f5f6fa; }
			.sg-skel-header { height: 60px; background: #1a1a2e; }
			.sg-skel-body { padding: 28px 28px 0; }
			.sg-skel { background: #e8ecf1; animation: sg-pulse 1.4s ease-in-out infinite; border-radius: 8px; }
			.sg-skel-title { width: 220px; height: 30px; margin-bottom: 10px; }
			.sg-skel-sub { width: 360px; height: 16px; margin-bottom: 28px; }
			.sg-skel-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 18px; }
			.sg-skel-card { height: 150px; border-radius: 14px; }
			@keyframes sg-pulse { 0%, 100% { opacity: 1; } 50% { opacity: .55; } }
		</style>
		<?php
	}
}
