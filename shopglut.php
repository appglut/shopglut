<?php
/**
 * Plugin Name: ShopGlut – Page builders, Variation Swatches, Wishlist, Shop Filters, Checkout Page Editor, 50+ Free Ready Themes, 30+ modules for WooCommerce
 * Plugin URI:  https://wordpress.org/plugins/shopglut/
 * Description: Page builders with designs from 53 free and 61 Pro store themes, Variation Swatches, Wishlist, Shop Filters, Checkout Editor and 30+ modules for WooCommerce.
 * Version:     2.9.0
 * Author:      AppGlut
 * Author URI:  https://www.appglut.com
 * License:     GPLv2 or later
 * Text Domain: shopglut
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

define( 'SHOPGLUT_VERSION', '2.9.0' );
define( 'SHOPGLUT_FILE', __FILE__ );
define( 'SHOPGLUT_BASENAME', plugin_basename( __FILE__ ) );
define( 'SHOPGLUT_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHOPGLUT_URL', plugin_dir_url( __FILE__ ) );
define( 'SHOPGLUT_DB_VERSION', '2' );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SHOPGLUT_FILE, true );
		}
	}
);

/** Version of the admin extension API (window.shopglut) that ShopGlut Pro and other add-ons build on. */
define( 'SHOPGLUT_EXTEND_API', 1 );

define( 'SHOPGLUT_UPGRADE_URL', 'https://www.appglut.com/shopglut/' );

// Options framework: the first loaded copy of AppGlut wins, so a newer copy in another plugin is fine too.
require_once SHOPGLUT_PATH . 'libraries/appglut-framework/appglut-framework.php';

require_once SHOPGLUT_PATH . 'includes/functions.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-db.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-module.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-modules.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-layouts.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-schema.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-panels.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-settings.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-frontend.php';
require_once SHOPGLUT_PATH . 'includes/kit/class-shopglut-kit.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-screen.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-lists.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-csv.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-admin.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-ajax.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-library.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-presentation.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-theme.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-theme-hooks.php';
require_once SHOPGLUT_PATH . 'includes/class-shopglut-setup.php';
foreach ( array( 'slots', 'designs', 'module-designs', 'design-modules', 'design-live', 'design-view', 'design-product', 'design-shop', 'design-flow', 'design-router' ) as $shopglut_file ) {
	require_once SHOPGLUT_PATH . 'includes/designs/class-shopglut-' . $shopglut_file . '.php';
}

// Setup first: it tells a new install from an update by the tables not being there yet.
register_activation_hook( __FILE__, array( 'ShopGlut_Setup', 'on_activate' ) );
register_activation_hook( __FILE__, array( 'ShopGlut_DB', 'install' ) );

// On init: modules use translated strings, which WordPress loads from init on.
add_action( 'init', 'shopglut_init', 1 );

/**
 * Start ShopGlut. Modules register on 'shopglut_register_modules' (ShopGlut Pro adds its own there).
 *
 * @return void
 */
function shopglut_init() {
	ShopGlut_DB::maybe_upgrade();

	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'shopglut_woocommerce_missing_notice' );
		return;
	}

	ShopGlut_Designs::init();
	ShopGlut_Module_Designs::init();
	ShopGlut_Design_Modules::init();
	ShopGlut_Design_Live::init();
	ShopGlut_Modules::instance()->load();
	ShopGlut_Design_Router::init();
	ShopGlut_Settings::instance();
	ShopGlut_Panels::instance();
	ShopGlut_Frontend::instance();
	ShopGlut_Theme::init();
	ShopGlut_Theme_Hooks::init();

	if ( is_admin() ) {
		ShopGlut_Admin::instance();
		ShopGlut_Setup::init();
		ShopGlut_Ajax::instance();
	}

	/**
	 * ShopGlut and its enabled modules are loaded.
	 *
	 * @param ShopGlut_Modules $modules Module registry.
	 */
	do_action( 'shopglut_loaded', ShopGlut_Modules::instance() );
}

/**
 * Admin notice when WooCommerce is not active.
 *
 * @return void
 */
function shopglut_woocommerce_missing_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>' . esc_html__( 'ShopGlut needs WooCommerce. Install and activate WooCommerce to use it.', 'shopglut' ) . '</p></div>';
}
