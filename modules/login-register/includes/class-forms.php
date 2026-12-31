<?php
/**
 * Login & Register: what shoppers see. The forms, the popup or side panel, the account menu, and the places
 * they go: My Account, checkout, menus, shortcodes and the WordPress login page.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Login_Forms class.
 */
class ShopGlut_Login_Forms {

	/** @var ShopGlut_Module_Login_Register */
	private $module;

	/** @var bool Whether our own registration form is being printed, so its fields are not printed twice. */
	private $own = false;

	/** @var int */
	private static $n = 0;

	public function __construct( $module ) {
		$this->module = $module;
		add_shortcode( 'shopglut_login', array( $this, 'shortcode' ) );
		add_shortcode( 'shopglut_login_button', array( $this, 'button' ) );
		add_shortcode( 'shopglut_account', array( $this, 'account' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_footer', array( $this, 'popup' ), 5 );
		add_filter( 'wc_get_template', array( $this, 'template' ), 20, 2 );
		add_action( 'woocommerce_register_form', array( $this, 'wc_fields' ), 5 );
		add_action( 'woocommerce_thankyou', array( $this, 'thankyou' ), 5 );
		add_filter( 'wp_nav_menu_objects', array( $this, 'menu' ) );
		add_filter( 'render_block_core/navigation-link', array( $this, 'menu_block' ), 10, 2 );
		add_action( 'login_enqueue_scripts', array( $this, 'wp_login' ) );
		add_filter( 'login_headerurl', array( $this, 'wp_login_url' ) );
		foreach ( array( 'woocommerce_registration_generate_password', 'woocommerce_registration_generate_username', 'woocommerce_enable_myaccount_registration', 'woocommerce_enable_checkout_login_reminder' ) as $option ) {
			add_filter( 'pre_option_' . $option, array( $this, 'wc_option' ), 10, 2 );
		}
	}

	private function opt( $key, $default = '' ) {
		return $this->module->opt( $key, $default );
	}

	/** Our settings and fields decide these WooCommerce options in the store (not on WooCommerce's settings page). */
	public function wc_option( $value, $option ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $value;
		}
		static $on = null;
		if ( null === $on ) {
			$on = wp_list_pluck( ShopGlut_Login_Fields::all(), 'on' );
		}
		switch ( $option ) {
			case 'woocommerce_registration_generate_password':
				// The checkout follows WooCommerce's own choice.
				return self::in_checkout() ? $value : ( $on['password'] ? 'no' : 'yes' );
			case 'woocommerce_registration_generate_username':
				return self::in_checkout() ? $value : ( $on['username'] ? 'no' : 'yes' );
			case 'woocommerce_enable_checkout_login_reminder':
				return $this->opt( 'checkout', 1 ) ? 'yes' : $value;
			default:
				return $this->opt( 'register', 1 ) ? 'yes' : 'no';
		}
	}

	private static function in_checkout() {
		return ( did_action( 'wp' ) && function_exists( 'is_checkout' ) && is_checkout() ) || doing_action( 'wc_ajax_checkout' ) || ( defined( 'WOOCOMMERCE_CHECKOUT' ) && WOOCOMMERCE_CHECKOUT ) || WC()->is_rest_api_request();
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------- */

	public static function icon( $name ) {
		$paths = array(
			'eye'   => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
			'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
			'bag'   => '<path d="M5 8h14l1 13H4L5 8zM9 8V6a3 3 0 0 1 6 0v2"/>',
			'heart' => '<path d="M12 21s-7.5-4.6-9.3-9.2C1.4 8.5 3.6 5 7 5c2 0 3.5 1.1 5 3 1.5-1.9 3-3 5-3 3.4 0 5.6 3.5 4.3 6.8C19.5 16.4 12 21 12 21z"/>',
			'truck' => '<path d="M2 6h12v11H2zM14 10h4l4 4v3h-8z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
			'mail'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		);
		return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $paths[ $name ] ?? '' ) . '</svg>';
	}

	public function register_assets() {
		if ( wp_style_is( 'sg-login', 'registered' ) ) {
			return;
		}
		$url = $this->module->url . 'assets/';
		wp_register_style( 'sg-login', $url . 'login.css', array(), SHOPGLUT_VERSION );
		wp_register_script( 'sg-login', $url . 'login.js', array(), SHOPGLUT_VERSION, true );
		$css    = '';
		$values = array( 'accent' => 'accent', 'accent_text' => 'on-accent', 'background' => 'bg', 'text' => 'ink' );
		foreach ( $values as $key => $var ) {
			$color = sanitize_hex_color( (string) $this->opt( $key ) );
			$css  .= $color ? '--sglr-' . $var . ':' . $color . ';' : '';
		}
		$radius = $this->opt( 'radius', '' );
		$css   .= '' !== (string) $radius ? '--sglr-r:' . (int) $radius . 'px;' : '';
		$width  = (int) $this->opt( 'width', 0 );
		$css   .= $width ? '--sglr-w:' . max( 280, min( 900, $width ) ) . 'px;' : '';
		$image  = esc_url_raw( (string) $this->opt( 'image' ) );
		$css   .= $image ? '--sglr-image:url("' . str_replace( array( '"', '\\', '<' ), '', $image ) . '");' : '';
		if ( $css ) {
			wp_add_inline_style( 'sg-login', '.sglr,.sglr-account,.sglr-dialog{' . $css . '}' );
		}
		$account = wc_get_page_permalink( 'myaccount' );
		$data    = array(
			'ajax'      => admin_url( 'admin-ajax.php' ),
			'account'   => (string) wp_parse_url( $account, PHP_URL_PATH ),
			'intercept' => (bool) $this->opt( 'intercept', 1 ),
			'on'        => 'off' !== $this->opt( 'popup', 'popup' ),
			'messages'  => ShopGlut_Login_Social::messages(),
			'i18n'      => array(
				'fail'  => __( 'Something went wrong. Please try again.', 'shopglut' ),
				'next'   => __( 'Continue', 'shopglut' ),
				'resend' => __( 'Send the email again', 'shopglut' ),
				'show'  => __( 'Show the password', 'shopglut' ),
				'hide'  => __( 'Hide the password', 'shopglut' ),
				'meter' => array( __( 'Too short', 'shopglut' ), __( 'Weak', 'shopglut' ), __( 'Fair', 'shopglut' ), __( 'Good', 'shopglut' ), __( 'Strong', 'shopglut' ) ),
			),
			'min'       => max( 6, (int) $this->opt( 'password_min', 8 ) ),
		);
		wp_add_inline_script( 'sg-login', 'window.sglrData=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	public function enqueue() {
		$this->register_assets();
		wp_enqueue_style( 'sg-login' );
		wp_enqueue_script( 'sg-login' );
		/** Styles and scripts of add-ons. */
		do_action( 'shopglut_login_enqueue' );
	}

	public function assets() {
		$this->register_assets();
		if ( ! is_user_logged_in() ) {
			$this->enqueue();
		}
	}

	/* ---------------------------------------------------------------------
	 * The forms
	 * ------------------------------------------------------------------- */

	private function text( $key, $default ) {
		$text = trim( (string) $this->opt( $key ) );
		return '' === $text ? $default : $text;
	}

	/** Can people make an account? */
	public function can_register() {
		return (bool) $this->opt( 'register', 1 );
	}

	/**
	 * The forms.
	 *
	 * @param array $args form (login | register | lost | start), only (one form without links to the others), design,
	 *                    redirect, where (popup | page).
	 * @return string
	 */
	public function html( $args = array() ) {
		$args    = $args + array( 'form' => 'login', 'only' => 0, 'design' => '', 'redirect' => '', 'where' => 'page' );
		$designs = ShopGlut_Module_Login_Register::designs();
		$design  = isset( $designs[ $args['design'] ] ) ? $args['design'] : $this->opt( 'design', 'clean' );
		$design  = isset( $designs[ $design ] ) ? $design : 'clean';
		$uid     = 'sglr-' . ( ++self::$n );
		$start   = $this->opt( 'email_first', 0 ) && ! $args['only'] && $this->can_register();
		$form    = in_array( $args['form'], array( 'login', 'register', 'lost' ), true ) ? $args['form'] : 'login';
		$form    = 'register' === $form && ! $this->can_register() ? 'login' : $form;
		$first   = $start && 'login' === $form ? 'start' : $form;
		$this->enqueue();

		// In the popup the window has the template's box.
		$attr = 'popup' === $args['where'] ? 'class="sglr sglr--' . esc_attr( $design ) . '"' : ShopGlut_Kit::box( 'login-register', 'sglr sglr--' . $design );
		$out  = '<div ' . $attr . ' id="' . esc_attr( $uid ) . '" data-first="' . esc_attr( $first ) . '" data-redirect="' . esc_url( $args['redirect'] ) . '">';
		if ( 'split' === $design || apply_filters( 'shopglut_login_design_side', false, $design ) ) {
			$out .= '<div class="sglr-side"><strong>' . esc_html( $this->text( 'side_title', get_bloginfo( 'name' ) ) ) . '</strong><p>' . esc_html( $this->text( 'side_text', __( 'Sign in to follow your orders, keep your wishlist and check out faster.', 'shopglut' ) ) ) . '</p></div>';
		}
		$out .= '<div class="sglr-main"><div class="sglr-note" role="alert" tabindex="-1" hidden></div>';
		if ( ! $args['only'] && $this->can_register() && ! $start ) {
			$out .= '<div class="sglr-tabs">';
			foreach ( array( 'login' => $this->text( 'tab_login', __( 'Log in', 'shopglut' ) ), 'register' => $this->text( 'tab_register', __( 'Create account', 'shopglut' ) ) ) as $key => $label ) {
				$out .= '<button type="button" data-pane="' . esc_attr( $key ) . '" aria-pressed="' . ( $form === $key ? 'true' : 'false' ) . '">' . esc_html( $label ) . '</button>';
			}
			$out .= '</div>';
		}
		$panes = array();
		if ( $start ) {
			$panes['start'] = $this->start_form( $uid );
		}
		if ( ! $args['only'] || 'login' === $form ) {
			$panes['login'] = $this->login_form( $uid, $args );
		}
		if ( $this->can_register() && ( ! $args['only'] || 'register' === $form ) ) {
			$panes['register'] = $this->register_form( $uid, $args );
		}
		$panes['lost'] = $this->lost_form( $uid );
		/**
		 * More forms inside the same box, such as the code form of ShopGlut Pro.
		 *
		 * @param array  $panes Name => HTML.
		 * @param string $uid   Prefix of element IDs.
		 */
		$panes = (array) apply_filters( 'shopglut_login_panes', $panes, $uid );
		foreach ( $panes as $key => $pane ) {
			$out .= '<div class="sglr-pane" data-name="' . esc_attr( $key ) . '"' . ( $key === $first ? '' : ' hidden' ) . '>' . $pane . '</div>';
		}
		$out .= '<div class="sglr-pane sglr-done" data-name="done" hidden></div>';
		$out .= '</div></div>';
		return $out;
	}

	private static function heading( $title, $text = '' ) {
		return '<h2 class="sglr-title">' . esc_html( $title ) . '</h2>' . ( '' === $text ? '' : '<p class="sglr-text">' . esc_html( $text ) . '</p>' );
	}

	private static function submit( $label, $name = '' ) {
		return '<button type="submit" class="sglr-submit"' . ( $name ? ' name="' . esc_attr( $name ) . '" value="1"' : '' ) . '><span>' . esc_html( $label ) . '</span></button>';
	}

	private static function hidden( $name, $value ) {
		return '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
	}

	/** What a hook prints. */
	private static function hook( $name ) {
		ob_start();
		do_action( $name ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- WooCommerce's own form hooks, so other plugins' fields show here too.
		return (string) ob_get_clean();
	}

	private function start_form( $uid ) {
		return self::heading( $this->text( 'title_start', __( 'Log in or create an account', 'shopglut' ) ), __( 'Type your email address to go on.', 'shopglut' ) )
			. '<form class="sglr-form" data-do="check" novalidate><div class="sglr-field"><label for="' . esc_attr( $uid ) . '-se">' . esc_html__( 'Email address', 'shopglut' ) . '</label><input type="email" id="' . esc_attr( $uid ) . '-se" name="email" autocomplete="email" required></div>'
			. self::submit( __( 'Continue', 'shopglut' ) ) . '</form>' . $this->module->social->buttons();
	}

	private function login_form( $uid, $args ) {
		$html  = self::heading( $this->text( 'title_login', __( 'Welcome back', 'shopglut' ) ), trim( (string) $this->opt( 'text_login' ) ) );
		$html .= '<form class="sglr-form" data-do="login" method="post" novalidate>' . self::hook( 'woocommerce_login_form_start' );
		$html .= '<div class="sglr-field"><label for="' . esc_attr( $uid ) . '-u">' . esc_html__( 'Email address or username', 'shopglut' ) . '</label><input type="text" id="' . esc_attr( $uid ) . '-u" name="username" autocomplete="username" required></div>';
		$html .= '<div class="sglr-field"><label for="' . esc_attr( $uid ) . '-p">' . esc_html__( 'Password', 'shopglut' ) . '</label><span class="sglr-pass"><input type="password" id="' . esc_attr( $uid ) . '-p" name="password" autocomplete="current-password" required><button type="button" class="sglr-eye" aria-label="' . esc_attr__( 'Show the password', 'shopglut' ) . '" aria-pressed="false">' . self::icon( 'eye' ) . '</button></span></div>';
		$html .= self::hook( 'woocommerce_login_form' );
		$html .= '<div class="sglr-row"><label class="sglr-tick"><input type="checkbox" name="rememberme" value="forever"' . checked( (bool) $this->opt( 'remember', 1 ), true, false ) . '> <span>' . esc_html__( 'Keep me signed in', 'shopglut' ) . '</span></label>';
		$html .= '<a href="' . esc_url( wc_lostpassword_url() ) . '" data-pane="lost">' . esc_html__( 'Forgot your password?', 'shopglut' ) . '</a></div>';
		$html .= self::hidden( 'woocommerce-login-nonce', wp_create_nonce( 'woocommerce-login' ) ) . self::hidden( 'redirect', $args['redirect'] );
		$html .= self::submit( $this->text( 'button_login', __( 'Log in', 'shopglut' ) ), 'login' ) . self::hook( 'woocommerce_login_form_end' ) . '</form>';
		/** More ways to sign in, under the button. */
		$html .= (string) apply_filters( 'shopglut_login_after_login', '', $uid );
		$html .= $this->module->social->buttons();
		$track = (string) $this->opt( 'track_url' );
		if ( '' !== $track ) {
			$html .= '<p class="sglr-foot"><a href="' . esc_url( $track ) . '">' . self::icon( 'truck' ) . ' ' . esc_html__( 'Bought without an account? Follow your order', 'shopglut' ) . '</a></p>';
		}
		return $html;
	}

	private function register_form( $uid, $args ) {
		$html  = self::heading( $this->text( 'title_register', __( 'Create your account', 'shopglut' ) ), trim( (string) $this->opt( 'text_register' ) ) );
		$html .= '<form class="sglr-form" data-do="register" method="post" novalidate>';
		$this->own = true;
		$html     .= self::hook( 'woocommerce_register_form_start' ) . '<div class="sglr-fields">';
		foreach ( ShopGlut_Login_Fields::active() as $field ) {
			$html .= ShopGlut_Login_Fields::html( $field, $uid . '-r' );
		}
		$html .= '</div>';
		if ( empty( ShopGlut_Login_Fields::active()['password'] ) ) {
			$html .= '<p class="sglr-text">' . esc_html__( 'We email you a link to choose a password.', 'shopglut' ) . '</p>';
		}
		$html     .= '<div class="sglr-extra">' . self::hook( 'woocommerce_register_form' ) . '</div>';
		$this->own = false;
		$html     .= self::hidden( 'woocommerce-register-nonce', wp_create_nonce( 'woocommerce-register' ) ) . self::hidden( 'redirect', $args['redirect'] );
		$html     .= self::submit( $this->text( 'button_register', __( 'Create account', 'shopglut' ) ), 'register' ) . self::hook( 'woocommerce_register_form_end' ) . '</form>';
		return $html . $this->module->social->buttons();
	}

	private function lost_form( $uid ) {
		return self::heading( $this->text( 'title_lost', __( 'Forgot your password?', 'shopglut' ) ), __( 'Type your email address or username. We send you a link to choose a new password.', 'shopglut' ) )
			. '<form class="sglr-form" data-do="lost" novalidate><div class="sglr-field"><label for="' . esc_attr( $uid ) . '-l">' . esc_html__( 'Email address or username', 'shopglut' ) . '</label><input type="text" id="' . esc_attr( $uid ) . '-l" name="user_login" autocomplete="username" required></div>'
			. ShopGlut_Login_Guard::trap() . ShopGlut_Login_Guard::captcha_html( 'lost' ) . self::submit( __( 'Send the link', 'shopglut' ) ) . '</form><p class="sglr-foot"><button type="button" data-pane="login">' . esc_html__( 'Back to log in', 'shopglut' ) . '</button></p>';
	}

	/** Our extra fields in WooCommerce's own registration form. */
	public function wc_fields() {
		if ( $this->own ) {
			return;
		}
		$this->enqueue();
		$values = ShopGlut_Login_Fields::posted();
		echo '<div class="sglr-fields sglr-fields--plain">';
		foreach ( ShopGlut_Login_Fields::active() as $id => $field ) {
			if ( ! in_array( $id, array( 'email', 'username', 'password' ), true ) ) {
				echo ShopGlut_Login_Fields::html( $field, 'sglr-wc', 'password' === $field['type'] ? '' : ( $values[ $id ] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
			}
		}
		echo '</div>';
	}

	/* ---------------------------------------------------------------------
	 * Places
	 * ------------------------------------------------------------------- */

	/** The popup or side panel at the end of the page. */
	public function popup() {
		$place = $this->opt( 'popup', 'popup' );
		if ( is_user_logged_in() || 'off' === $place ) {
			return;
		}
		echo '<dialog ' . ShopGlut_Kit::box( 'login-register', 'sglr-dialog sglr-dialog--' . ( 'panel' === $place ? 'panel' : 'popup' ) ) . ' id="sglr-dialog" aria-label="' . esc_attr__( 'Log in or create an account', 'shopglut' ) . '"><button type="button" class="sglr-close" data-sglr-close aria-label="' . esc_attr__( 'Close', 'shopglut' ) . '">' . self::icon( 'close' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed icon.
		echo $this->html( array( 'where' => 'popup' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		echo '</dialog>';
	}

	/** [shopglut_login form="login|register|lost" only="1" design="" redirect=""] */
	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'form' => 'login', 'only' => 0, 'design' => '', 'redirect' => '' ), is_array( $atts ) ? $atts : array(), 'shopglut_login' );
		if ( is_user_logged_in() ) {
			$user = wp_get_current_user();
			/* translators: %s: name. */
			return '<div class="sglr sglr--in"><p>' . esc_html( sprintf( __( 'You are signed in as %s.', 'shopglut' ), $user->display_name ) ) . ' <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'My account', 'shopglut' ) . '</a> · <a href="' . esc_url( wc_logout_url() ) . '">' . esc_html__( 'Log out', 'shopglut' ) . '</a></p></div>';
		}
		$atts['only']     = in_array( (string) $atts['only'], array( '1', 'yes', 'true' ), true );
		$atts['redirect'] = $atts['redirect'] ? wp_validate_redirect( $atts['redirect'], '' ) : '';
		return $this->html( $atts );
	}

	/** [shopglut_login_button form="login" text="Log in"] */
	public function button( $atts ) {
		$atts = shortcode_atts( array( 'form' => 'login', 'text' => __( 'Log in', 'shopglut' ), 'class' => 'button' ), is_array( $atts ) ? $atts : array(), 'shopglut_login_button' );
		if ( is_user_logged_in() ) {
			return '<a class="' . esc_attr( $atts['class'] ) . '" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'My account', 'shopglut' ) . '</a>';
		}
		$this->enqueue();
		return '<a class="' . esc_attr( $atts['class'] ) . '" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '" data-sglr-open="' . ( 'register' === $atts['form'] ? 'register' : 'login' ) . '">' . esc_html( $atts['text'] ) . '</a>';
	}

	/** [shopglut_account]: icon that opens the login, or a menu with orders, addresses and log out. */
	public function account( $atts ) {
		$atts = shortcode_atts( array( 'label' => 1, 'icon' => 1, 'text' => __( 'Log in', 'shopglut' ) ), is_array( $atts ) ? $atts : array(), 'shopglut_account' );
		$this->register_assets();
		wp_enqueue_style( 'sg-login' );
		wp_enqueue_script( 'sg-login' );
		$icon = $atts['icon'] ? self::icon( 'user' ) : '';
		$url  = wc_get_page_permalink( 'myaccount' );
		$name = static function ( $text ) use ( $atts ) {
			return '<span class="' . ( $atts['label'] ? 'sglr-account-text' : 'screen-reader-text' ) . '">' . esc_html( $text ) . '</span>';
		};
		if ( ! is_user_logged_in() ) {
			return '<span class="sglr-account"><a class="sglr-account-link" href="' . esc_url( $url ) . '" data-sglr-open="login" data-sglr-go>' . $icon . $name( $atts['text'] ) . '</a></span>';
		}
		$user = wp_get_current_user();
		/* translators: %s: first name. */
		$out  = '<details class="sglr-account"><summary class="sglr-account-link">' . $icon . $name( $user->first_name ? sprintf( __( 'Hi, %s', 'shopglut' ), $user->first_name ) : __( 'My account', 'shopglut' ) ) . '</summary>';
		return $out . self::account_menu() . '</details>';
	}

	/** The customer's account pages as a list. */
	private static function account_menu() {
		$out = '<ul>';
		foreach ( wc_get_account_menu_items() as $key => $label ) {
			$out .= '<li><a href="' . esc_url( 'customer-logout' === $key ? wc_logout_url() : wc_get_account_endpoint_url( $key ) ) . '">' . esc_html( $label ) . '</a></li>';
		}
		return $out . '</ul>';
	}

	/**
	 * A theme's own account icon with this module behind it: it opens the login box for visitors and the account
	 * menu for customers, and keeps the theme's look. A link with words stays a link for customers.
	 *
	 * @param string $open  The theme's opening a tag, already escaped.
	 * @param string $inner What is inside the link, already escaped.
	 * @return string
	 */
	public function theme_link( $open, $inner ) {
		$this->register_assets();
		wp_enqueue_style( 'sg-login' );
		wp_enqueue_script( 'sg-login' );
		if ( ! is_user_logged_in() ) {
			return preg_replace( '~>$~', ' data-sglr-open="login" data-sglr-go>', $open ) . $inner . '</a>';
		}
		if ( '' !== trim( wp_strip_all_tags( $inner ) ) ) {
			return $open . $inner . '</a>';
		}
		$class = preg_match( '~\bclass="([^"]*)"~', $open, $m ) ? $m[1] : '';
		return '<details class="sglr-account sglr-account--theme"><summary class="' . $class . '" aria-label="' . esc_attr__( 'My account', 'shopglut' ) . '">' . $inner . '</summary>' . self::account_menu() . '</details>';
	}

	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script( 'sg-login-block', $this->module->url . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), SHOPGLUT_VERSION, true );
		register_block_type(
			'shopglut/login',
			array(
				'api_version'     => 2,
				'title'           => __( 'ShopGlut login and register', 'shopglut' ),
				'editor_script'   => 'sg-login-block',
				'attributes'      => array( 'show' => array( 'type' => 'string', 'default' => 'form' ), 'form' => array( 'type' => 'string', 'default' => 'login' ) ),
				'render_callback' => function ( $attributes ) {
					$atts = array( 'form' => $attributes['form'] ?? 'login' );
					$show = $attributes['show'] ?? 'form';
					return 'button' === $show ? $this->button( $atts ) : ( 'account' === $show ? $this->account( array() ) : $this->shortcode( $atts ) );
				},
			)
		);
	}

	/** Our forms instead of WooCommerce's on My Account and at checkout. */
	public function template( $file, $name ) {
		if ( is_user_logged_in() ) {
			return $file;
		}
		if ( 'myaccount/form-login.php' === $name && $this->opt( 'my_account', 1 ) ) {
			return $this->module->dir . 'templates/account.php';
		}
		if ( 'checkout/form-login.php' === $name && $this->opt( 'checkout', 1 ) ) {
			return $this->module->dir . 'templates/checkout.php';
		}
		return $file;
	}

	/** One click makes an account from an order; the password link goes to the order's email address. */
	public function thankyou( $order_id ) {
		$order = $this->opt( 'thankyou', 1 ) && ! is_user_logged_in() ? wc_get_order( $order_id ) : null;
		if ( ! $order || $order->get_customer_id() || ! $order->get_billing_email() || ! $this->can_register() ) {
			return;
		}
		$this->enqueue();
		echo '<div class="sglr sglr-order"><div class="sglr-note" role="alert" tabindex="-1" hidden></div><form class="sglr-form" data-do="order"><strong>' . esc_html__( 'Keep this order in an account', 'shopglut' ) . '</strong><p class="sglr-text">';
		/* translators: %s: email address. */
		echo esc_html( sprintf( __( 'We send a link to %s to choose a password. Next time you check out faster.', 'shopglut' ), $order->get_billing_email() ) );
		echo '</p>' . self::hidden( 'order', $order->get_id() ) . self::hidden( 'key', $order->get_order_key() ) . self::submit( __( 'Create my account', 'shopglut' ) ) . '</form></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helpers.
	}

	/** Menu items with the address #login, #register, #account and #logout. */
	private static function menu_url( $url ) {
		$hash = strstr( (string) $url, '#' );
		if ( ! in_array( $hash, array( '#login', '#register', '#logout', '#account' ), true ) ) {
			return null;
		}
		$in = is_user_logged_in();
		if ( ( $in && in_array( $hash, array( '#login', '#register' ), true ) ) || ( ! $in && '#logout' === $hash ) ) {
			return false;
		}
		return '#logout' === $hash ? wc_logout_url() : wc_get_page_permalink( 'myaccount' ) . ( $in ? '' : ( '#register' === $hash ? '#register' : '#login' ) );
	}

	public function menu( $items ) {
		foreach ( $items as $i => $item ) {
			$url = self::menu_url( $item->url );
			if ( false === $url ) {
				unset( $items[ $i ] );
			} elseif ( null !== $url ) {
				$item->url = $url;
			}
		}
		return $items;
	}

	public function menu_block( $html, $block ) {
		$old = $block['attrs']['url'] ?? '';
		$url = self::menu_url( $old );
		if ( null === $url ) {
			return $html;
		}
		return false === $url ? '' : str_replace( 'href="' . esc_url( $old ) . '"', 'href="' . esc_url( $url ) . '"', $html );
	}

	/* ---------------------------------------------------------------------
	 * The WordPress login page
	 * ------------------------------------------------------------------- */

	public function wp_login() {
		if ( ! $this->opt( 'wp_design', 0 ) ) {
			return;
		}
		$accent = sanitize_hex_color( (string) $this->opt( 'accent' ) );
		$accent = $accent ? $accent : '#1f2937';
		$on     = sanitize_hex_color( (string) $this->opt( 'accent_text' ) );
		$back   = sanitize_hex_color( (string) $this->opt( 'wp_background', '#f3f4f6' ) );
		$clean  = static function ( $url ) {
			return str_replace( array( '"', '\\', '<' ), '', esc_url_raw( (string) $url ) );
		};
		$logo   = $clean( $this->opt( 'wp_logo' ) );
		if ( ! $logo && has_custom_logo() ) {
			$logo = $clean( wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'medium' ) );
		}
		$image  = $clean( $this->opt( 'wp_image' ) );
		$css    = 'body.login{background:' . ( $back ? $back : '#f3f4f6' ) . ( $image ? ' url("' . $image . '") center/cover no-repeat fixed' : '' ) . '}'
			. '.login form{border:0;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.1)}.login form .input{border-radius:8px}'
			. '.login .button-primary{background:' . $accent . '!important;border-color:' . $accent . '!important;color:' . ( $on ? $on : '#fff' ) . '!important;border-radius:8px}'
			. '.login #backtoblog a,.login #nav a,.login .message a{color:' . $accent . '}'
			. ( $logo ? '.login h1 a{background-image:url("' . $logo . '")!important;background-size:contain!important;width:220px!important;height:80px!important}' : '' );
		wp_add_inline_style( 'login', $css );
	}

	public function wp_login_url( $url ) {
		return $this->opt( 'wp_design', 0 ) ? home_url( '/' ) : $url;
	}
}
