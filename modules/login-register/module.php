<?php
/**
 * Login & Register module: sign-in, registration and lost password in a popup, a side panel or inside a page.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'fields', 'guard', 'forms', 'auth', 'social' ) as $shopglut_file ) {
	require_once __DIR__ . '/includes/class-' . $shopglut_file . '.php';
}

/**
 * ShopGlut_Module_Login_Register class.
 */
class ShopGlut_Module_Login_Register extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	/** @var ShopGlut_Login_Forms */
	public $forms;

	/** @var ShopGlut_Login_Auth */
	public $auth;

	/** @var ShopGlut_Login_Social */
	public $social;

	public function id() {
		return 'login-register';
	}

	public function info() {
		return array(
			'title'        => __( 'Login & Register', 'shopglut' ),
			'description'  => __( 'Sign in, register and reset a password in a popup, a side panel or inside any page.', 'shopglut' ),
			'icon'         => 'faUser',
			'category'     => 'engagement',
			'layouts'      => true,
			'single_design' => true,
			'wide_cards'   => true,
			'layout_label' => __( 'Template', 'shopglut' ),
			'layouts_label' => __( 'Templates', 'shopglut' ),
			'order'        => 60,
			'default_on'   => false,
			'features'     => array(
				__( 'Popup, side panel, My Account, checkout and inside a page, without reloading', 'shopglut' ),
				__( 'Opens where a sign-in is needed and returns the shopper to the same place', 'shopglut' ),
				__( 'Your own registration fields: turn on, rename, reorder and add', 'shopglut' ),
				__( 'Google and Facebook sign-in', 'shopglut' ),
				__( 'Limited tries, CAPTCHA, spam trap, email confirmation and password rules', 'shopglut' ),
				__( '15 free templates, account menu and a WordPress login page in your colors', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'Sign in with an emailed code or link, and a second step for chosen roles', 'shopglut' ),
				__( 'Google One Tap, Apple, Microsoft, X, LinkedIn, GitHub and Discord', 'shopglut' ),
				__( 'New accounts wait for your approval', 'shopglut' ),
				__( 'Registration in steps, fields that depend on each other, checkout fields', 'shopglut' ),
				__( 'A coupon for registering, put in the cart', 'shopglut' ),
				__( 'Redirects by role, own login address and 20 more templates', 'shopglut' ),
			),
		);
	}

	public function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'login-register', $key, $default );
	}

	/** Designs of the forms: key => name. */
	public static function designs() {
		/**
		 * Designs of the login forms: key => name. The key becomes the class sglr--{key}.
		 *
		 * @param array $designs Designs.
		 */
		return (array) apply_filters(
			'shopglut_login_designs',
			array(
				'clean'   => __( 'Clean', 'shopglut' ),
				'split'   => __( 'Split, with a side panel', 'shopglut' ),
				'minimal' => __( 'Minimal lines', 'shopglut' ),
				'tabs'    => __( 'Big tabs', 'shopglut' ),
				'dark'    => __( 'Dark', 'shopglut' ),
			)
		);
	}

	public function boot() {
		$this->kit()->boot();
		ShopGlut_Login_Guard::init( $this );
		$this->forms  = new ShopGlut_Login_Forms( $this );
		$this->auth   = new ShopGlut_Login_Auth( $this );
		$this->social = new ShopGlut_Login_Social( $this );
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_Login_Admin( $this );
		}
	}
}

return 'ShopGlut_Module_Login_Register';
