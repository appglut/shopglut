<?php
/**
 * Store setup: how the WooCommerce pages of the store look.
 *
 * Three choices, offered once after a new install and at any time under ShopGlut → Store Setup:
 *
 *   theme    a ShopGlut Woo Theme (see ShopGlut_Theme);
 *   default  ShopGlut's own WooCommerce default pages, inside whatever WordPress theme is active;
 *   keep     the active theme draws the pages itself. The modules still work on them.
 *
 * Changing the choice gives back what the store showed before. No layout is deleted, so settings made in the
 * builders are there again when a choice is picked again.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Setup class.
 */
class ShopGlut_Setup {

	/** Option: mode (default | keep), state (what "default" changed, so it can be undone). */
	const OPTION = 'shopglut_setup';

	/** Option set on a new install until a choice is made: 'redirect' (setup not opened yet) or 'pending'. */
	const PENDING = 'shopglut_setup_pending';

	/** Admin page. */
	const PAGE = 'shopglut-setup';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'unlock_finished' ) );
		add_action( 'admin_init', array( __CLASS__, 'redirect' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * Plugin activation. Only a new install is asked: a store that already used ShopGlut is left alone.
	 *
	 * Runs before the tables are created.
	 *
	 * @return void
	 */
	public static function on_activate() {
		if ( false === get_option( 'shopglut_db_version' ) && false === get_option( self::OPTION ) ) {
			update_option( self::PENDING, 'redirect', false );
			// Every module can be used. The larger ones start switched off, so a new store is not changed in
			// many places at once. add_option() keeps anything already saved.
			add_option( ShopGlut_Modules::OPTION, array_fill_keys( self::NEW_INSTALL_OFF_MODULES, false ) );
		}
	}

	/** Modules that start switched off on a new install. */
	const NEW_INSTALL_OFF_MODULES = array(
		'measurement-price', 'shop-filters', 'review-summary', 'product-video', 'photo-reviews', 'product-qa',
		'size-chart', 'brands', 'quick-view', 'popups', 'product-comparison', 'urgency', 'coming-soon', 'store-locator',
		'bought-together', 'order-bump', 'order-tracking', 'checkout-fields', 'side-cart', 'file-preview', 'custom-fields',
		'login-register', 'header-footer',
	);

	/**
	 * Earlier releases closed modules on new installs. All of them can be used now: the ones that were closed
	 * stay switched off, so an update changes nothing on the store.
	 *
	 * @return void
	 */
	public static function unlock_finished() {
		if ( false === get_option( 'shopglut_locked_modules' ) && false === get_option( 'shopglut_locked_categories' ) ) {
			return;
		}
		$modules = ShopGlut_Modules::instance();
		$states  = get_option( ShopGlut_Modules::OPTION, array() );
		$states  = is_array( $states ) ? $states : array();
		foreach ( array_keys( $modules->all() ) as $id ) {
			if ( $modules->is_locked( $id ) ) {
				$states[ $id ] = false;
			}
		}
		update_option( ShopGlut_Modules::OPTION, $states );
		delete_option( 'shopglut_locked_modules' );
		delete_option( 'shopglut_locked_categories' );
		delete_option( 'shopglut_unlocked_for' );
	}

	/**
	 * Open the setup once, right after a new install.
	 *
	 * @return void
	 */
	public static function redirect() {
		if ( 'redirect' !== get_option( self::PENDING ) || wp_doing_ajax() || is_network_admin() || ! current_user_can( ShopGlut_Admin::cap( 'settings' ) ) ) {
			return;
		}
		update_option( self::PENDING, 'pending', false );
		// Several plugins activated together: stay on the Plugins screen, the notice leads to the setup.
		if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_safe_redirect( ShopGlut_Admin::url( self::PAGE ) );
		exit;
	}

	/**
	 * Reminder on the Dashboard and Plugins screens while no choice is made.
	 *
	 * @return void
	 */
	public static function notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! get_option( self::PENDING ) || ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || ! current_user_can( ShopGlut_Admin::cap( 'settings' ) ) ) {
			return;
		}
		echo '<div class="notice notice-info"><p>' . esc_html__( 'ShopGlut: choose how your store pages look.', 'shopglut' ) . ' <a href="' . esc_url( ShopGlut_Admin::url( self::PAGE ) ) . '">' . esc_html__( 'Open Store Setup', 'shopglut' ) . '</a></p></div>';
	}

	/**
	 * The saved choice without a theme: what the store goes back to when no ShopGlut theme is active.
	 *
	 * @return array mode, state.
	 */
	private static function saved() {
		$saved = get_option( self::OPTION );
		return array(
			'mode'  => is_array( $saved ) && in_array( $saved['mode'] ?? '', array( 'default', 'keep' ), true ) ? $saved['mode'] : '',
			'state' => is_array( $saved ) ? (array) ( $saved['state'] ?? array() ) : array(),
		);
	}

	/**
	 * The choice in effect.
	 *
	 * @return string theme | default | keep | '' (none made).
	 */
	public static function mode() {
		return ShopGlut_Theme::active() ? 'theme' : self::saved()['mode'];
	}

	/**
	 * Save a choice made on this screen.
	 *
	 * @param string $mode  default | keep.
	 * @param array  $state State.
	 * @return void
	 */
	private static function save( $mode, $state ) {
		update_option(
			self::OPTION,
			array(
				'mode'  => $mode,
				'state' => $state,
			),
			false
		);
		delete_option( self::PENDING );
	}

	/**
	 * Apply a choice. A theme is chosen with ShopGlut_Theme::activate().
	 *
	 * @param string $mode default | keep.
	 * @return array Status.
	 * @throws Exception When the choice is unknown or cannot be applied.
	 */
	public static function choose( $mode ) {
		if ( ! in_array( $mode, array( 'default', 'keep' ), true ) ) {
			throw new Exception( esc_html( __( 'This choice does not exist.', 'shopglut' ) ) );
		}
		// Leaving a ShopGlut theme: the earlier WordPress theme and its layouts come back first.
		if ( ShopGlut_Theme::active() ) {
			ShopGlut_Theme::deactivate();
		}
		if ( 'default' === $mode ) {
			self::use_defaults();
		} else {
			self::keep_theme();
		}
		return self::status();
	}

	/**
	 * Put ShopGlut's default page on all six WooCommerce pages.
	 *
	 * @return void
	 * @throws Exception When no page could be set.
	 */
	private static function use_defaults() {
		$saved = self::saved();
		// Choosing it again keeps the memory of what the store showed the first time.
		$state   = 'default' === $saved['mode'] ? $saved['state'] : array();
		$modules = ShopGlut_Modules::instance();
		$done    = 0;
		foreach ( ShopGlut_Designs::builders() as $kind => $builder ) {
			// The tracking page is not one of WooCommerce's pages: it keeps its look unless a design is applied.
			if ( 'order-tracking' === $kind ) {
				continue;
			}
			$template = 'd-free-' . $kind . '-woo-default';
			$design   = ShopGlut_Designs::get( $template );
			$module   = $modules->get( $builder );
			if ( ! $design || ! $module ) {
				continue;
			}
			if ( ! $modules->is_enabled( $builder ) ) {
				if ( ! $modules->set_enabled( $builder, true ) ) {
					continue;
				}
				$state['enabled'][] = $builder;
			}
			if ( ! isset( $state['before'][ $builder ] ) ) {
				$state['before'][ $builder ] = array_map( 'intval', wp_list_pluck( ShopGlut_Layouts::active( $builder ), 'id' ) );
			}
			$existing = ShopGlut_Designs::layouts_by_template( $module, true );
			$id       = isset( $existing[ $template ] ) ? (int) $existing[ $template ] : 0;
			if ( ! $id ) {
				$id = (int) ShopGlut_Layouts::create(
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
				$state['layouts'][ $builder ] = array_values( array_unique( array_merge( (array) ( $state['layouts'][ $builder ] ?? array() ), array( $id ) ) ) );
				++$done;
			}
		}
		if ( ! $done ) {
			throw new Exception( esc_html( __( 'The default pages could not be set up. Check that the ShopGlut database table exists (deactivate and activate ShopGlut).', 'shopglut' ) ) );
		}
		self::save( 'default', $state );
	}

	/**
	 * Leave the pages to the active theme: only what the default pages changed is undone. On a store that
	 * never used them, nothing changes.
	 *
	 * @return void
	 */
	private static function keep_theme() {
		$saved = self::saved();
		if ( 'default' === $saved['mode'] ) {
			ShopGlut_Theme::restore_layouts( $saved['state'] );
		}
		self::save( 'keep', array() );
	}

	/**
	 * What the setup screen shows: the choice, the WordPress theme, and what draws each Woo page now.
	 *
	 * @return array mode, theme (name, block), pages.
	 */
	public static function status() {
		$labels = array(
			'shop'           => __( 'Shop', 'shopglut' ),
			'product'        => __( 'Product', 'shopglut' ),
			'cart'           => __( 'Cart', 'shopglut' ),
			'checkout'       => __( 'Checkout', 'shopglut' ),
			'my-account'     => __( 'My account', 'shopglut' ),
			'order-complete' => __( 'Order complete', 'shopglut' ),
		);
		$builders = ShopGlut_Designs::builders();
		$pages    = array();
		foreach ( $labels as $kind => $label ) {
			$builder = $builders[ $kind ];
			$module  = ShopGlut_Modules::instance()->get( $builder );
			$layout  = $module && shopglut_module_enabled( $builder ) ? ShopGlut_Designs::live_layout( $module ) : null;
			// Also finds the designs of an installed Woo Theme.
			$design  = $layout ? ShopGlut_Designs::get( $layout['template'] ) : null;
			$source  = ! $layout ? 'theme' : ( ! $design ? 'template' : ( empty( $design['default'] ) ? 'design' : 'default' ) );
			$pages[] = array(
				'kind'     => $kind,
				'label'    => $label,
				'source'   => $source,
				'name'     => $layout ? (string) $layout['name'] : '',
				'edit_url' => $layout ? ShopGlut_Admin::url( 'shopglut-layout', array( 'layout_id' => (int) $layout['id'] ) ) : '',
				'view_url' => $design ? ShopGlut_Designs::preview_url( $layout ) : '',
			);
		}
		$theme = wp_get_theme();
		return array(
			'mode'  => self::mode(),
			'theme' => array(
				'name'  => (string) $theme->get( 'Name' ),
				'block' => wp_is_block_theme(),
			),
			'pages' => $pages,
		);
	}
}
