<?php
/**
 * Login & Register: protection. Limited tries, CAPTCHA, the trap field, one answer for every wrong sign-in, and
 * password rules.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Login_Guard class.
 */
class ShopGlut_Login_Guard {

	/** Locked sign-ins the owner can see and open again: key => array( login, ip, until, times ). */
	const LOCKS = 'shopglut_login_locks';

	/** @var ShopGlut_Module_Login_Register */
	private static $module;

	/** @var bool Whether a registration form is being handled in this request. */
	public static $registering = false;

	public static function init( $module ) {
		self::$module = $module;
		add_filter( 'authenticate', array( __CLASS__, 'authenticate' ), 99, 2 );
		add_action( 'wp_login_failed', array( __CLASS__, 'failed' ), 10, 2 );
		add_action( 'wp_login', array( __CLASS__, 'passed' ) );
		add_filter( 'woocommerce_process_login_errors', array( __CLASS__, 'check_login' ), 5 );
		add_filter( 'woocommerce_process_registration_errors', array( __CLASS__, 'check_register' ), 5, 4 );
		add_action( 'woocommerce_login_form', array( __CLASS__, 'login_extras' ), 30 );
		add_action( 'woocommerce_register_form', array( __CLASS__, 'register_extras' ), 30 );
	}

	private static function opt( $key, $default = '' ) {
		return self::$module->opt( $key, $default );
	}

	/** The visitor's address. */
	public static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/**
		 * The visitor's IP address. A shop behind a proxy can return the address the proxy gives; never trust a
		 * header visitors can write themselves.
		 *
		 * @param string $ip IP address.
		 */
		return (string) apply_filters( 'shopglut_login_ip', $ip );
	}

	/** Count one more use of something; false when there were too many. */
	public static function throttle( $what, $max, $seconds ) {
		$key  = 'sglr_t_' . md5( $what . '|' . self::ip() );
		$seen = (array) get_transient( $key );
		$end  = (int) ( $seen[1] ?? 0 );
		$n    = $end > time() ? (int) $seen[0] : 0;
		if ( ! $n ) {
			$end = time() + $seconds;
		}
		if ( $n >= $max ) {
			return false;
		}
		set_transient( $key, array( $n + 1, $end ), max( 1, $end - time() ) );
		return true;
	}

	/* ---------------------------------------------------------------------
	 * Limited tries
	 * ------------------------------------------------------------------- */

	/** The same person under a username and an email address. */
	private static function key( $login ) {
		$login = strtolower( trim( (string) $login ) );
		$user  = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
		return md5( self::ip() . '|' . ( $user ? 'u' . $user->ID : $login ) );
	}

	/** Seconds a sign-in stays locked, 0 when it is open. */
	public static function locked( $login ) {
		if ( ! self::opt( 'limit', 1 ) ) {
			return 0;
		}
		$until = max( (int) get_transient( 'sglr_l_' . self::key( $login ) ), (int) get_transient( 'sglr_l_' . md5( self::ip() ) ) );
		return max( 0, $until - time() );
	}

	public static function failed( $login, $error = null ) {
		if ( ! self::opt( 'limit', 1 ) || ( is_wp_error( $error ) && 0 === strpos( (string) $error->get_error_code(), 'sglr_' ) ) ) {
			return;
		}
		$max     = max( 2, (int) self::opt( 'limit_tries', 5 ) );
		$minutes = max( 1, (int) self::opt( 'limit_minutes', 15 ) );
		// One person's sign-in, and everything from one address, which gets more tries: a whole office can share it.
		foreach ( array( self::key( $login ) => $max, md5( self::ip() ) => $max * 5 ) as $key => $limit ) {
			$n = (int) get_transient( 'sglr_n_' . $key ) + 1;
			if ( $n < $limit ) {
				set_transient( 'sglr_n_' . $key, $n, $minutes * MINUTE_IN_SECONDS );
				continue;
			}
			delete_transient( 'sglr_n_' . $key );
			$until = time() + $minutes * MINUTE_IN_SECONDS;
			set_transient( 'sglr_l_' . $key, $until, $minutes * MINUTE_IN_SECONDS );
			$locks = self::locks();
			$locks[ $key ] = array( 'login' => $limit === $max ? mb_substr( sanitize_text_field( $login ), 0, 80 ) : '', 'ip' => self::ip(), 'until' => $until );
			update_option( self::LOCKS, array_slice( $locks, -100, null, true ), false );
		}
	}

	public static function passed( $login ) {
		delete_transient( 'sglr_n_' . self::key( $login ) );
	}

	/** Locks that still count. */
	public static function locks() {
		$locks = get_option( self::LOCKS, array() );
		return array_filter( is_array( $locks ) ? $locks : array(), static function ( $lock ) {
			return $lock['until'] > time();
		} );
	}

	public static function unlock( $key ) {
		$locks = self::locks();
		unset( $locks[ $key ] );
		update_option( self::LOCKS, $locks, false );
		delete_transient( 'sglr_l_' . $key );
		delete_transient( 'sglr_n_' . $key );
	}

	/** After WordPress checked the name and password: the lock, the same answer for every mistake, and other rules. */
	public static function authenticate( $user, $login ) {
		if ( '' === (string) $login ) {
			return $user;
		}
		$left = self::locked( $login );
		if ( $left ) {
			/* translators: %d: minutes. */
			return new WP_Error( 'sglr_locked', sprintf( _n( 'Too many tries. Please wait %d minute, or reset your password.', 'Too many tries. Please wait %d minutes, or reset your password.', (int) ceil( $left / 60 ), 'shopglut' ), (int) ceil( $left / 60 ) ) );
		}
		if ( is_wp_error( $user ) && array_intersect( array( 'invalid_username', 'invalid_email', 'incorrect_password' ), $user->get_error_codes() ) ) {
			return new WP_Error( 'incorrect_password', esc_html( self::opt( 'msg_wrong', '' ) ? self::opt( 'msg_wrong' ) : __( 'The email address or the password is not right.', 'shopglut' ) ) );
		}
		if ( $user instanceof WP_User ) {
			$allowed = ShopGlut_Login_Auth::allowed( $user );
			if ( is_wp_error( $allowed ) ) {
				return $allowed;
			}
		}
		return $user;
	}

	/* ---------------------------------------------------------------------
	 * CAPTCHA, trap, password rules
	 * ------------------------------------------------------------------- */

	/** The chosen service: script, widget class, posted field, address that checks it, JavaScript object. */
	public static function captcha( $form ) {
		$services = array(
			'recaptcha' => array( 'https://www.google.com/recaptcha/api.js?render=explicit', 'g-recaptcha', 'g-recaptcha-response', 'https://www.google.com/recaptcha/api/siteverify', 'grecaptcha' ),
			'hcaptcha'  => array( 'https://js.hcaptcha.com/1/api.js?render=explicit', 'h-captcha', 'h-captcha-response', 'https://api.hcaptcha.com/siteverify', 'hcaptcha' ),
			// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- The CAPTCHA service the shop chose; it only works from its own server. Listed in the readme.
			'turnstile' => array( 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', 'cf-turnstile', 'cf-turnstile-response', 'https://challenges.cloudflare.com/turnstile/v0/siteverify', 'turnstile' ),
		);
		$key = self::opt( 'captcha', 'none' );
		return isset( $services[ $key ] ) && self::opt( 'captcha_site' ) && self::opt( 'captcha_secret' ) && self::opt( 'captcha_' . $form, 1 ) ? $services[ $key ] : null;
	}

	/** The place of the CAPTCHA in a form. */
	public static function captcha_html( $form ) {
		$service = self::captcha( $form );
		return $service ? '<div class="sglr-captcha" data-captcha="' . esc_attr( $service[4] ) . '" data-src="' . esc_url( $service[0] ) . '" data-sitekey="' . esc_attr( self::opt( 'captcha_site' ) ) . '"></div>' : '';
	}

	/** Whether the visitor passed the trap and the CAPTCHA. */
	public static function human( $form ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The caller checked the nonce.
		if ( ! empty( $_POST['sglr_website'] ) ) {
			return false;
		}
		$service = self::captcha( $form );
		if ( ! $service ) {
			return true;
		}
		$token = isset( $_POST[ $service[2] ] ) ? sanitize_text_field( wp_unslash( $_POST[ $service[2] ] ) ) : '';
		// phpcs:enable
		if ( '' === $token ) {
			return false;
		}
		$answer = wp_remote_post( $service[3], array( 'timeout' => 8, 'body' => array( 'secret' => self::opt( 'captcha_secret' ), 'response' => $token ) ) );
		$body   = is_wp_error( $answer ) ? null : json_decode( wp_remote_retrieve_body( $answer ), true );
		return ! empty( $body['success'] );
	}

	public static function not_human() {
		return __( 'Please confirm that you are not a robot, then try again.', 'shopglut' );
	}

	/** A field people never see; only programs that fill in forms do. */
	public static function trap() {
		return '<p class="sglr-trap" aria-hidden="true" style="position:absolute;left:-9999px"><input type="text" name="sglr_website" tabindex="-1" autocomplete="off"></p>';
	}

	public static function login_extras() {
		self::extras( 'login' );
	}

	public static function register_extras() {
		self::extras( 'register' );
	}

	private static function extras( $form ) {
		echo self::trap() . self::captcha_html( $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		if ( self::captcha( $form ) ) {
			self::$module->forms->enqueue();
		}
	}

	public static function check_login( $errors ) {
		if ( ! self::human( 'login' ) ) {
			$errors->add( 'sglr_human', self::not_human() );
		}
		return $errors;
	}

	/** Every registration, ours and WooCommerce's own form. */
	public static function check_register( $errors, $username = '', $password = '', $email = '' ) {
		if ( ! self::$module->forms->can_register() ) {
			$errors->add( 'sglr_closed', __( 'New accounts are closed.', 'shopglut' ) );
			return $errors;
		}
		self::$registering = true;
		if ( ! self::throttle( 'register', max( 3, (int) self::opt( 'register_limit', 10 ) ), HOUR_IN_SECONDS ) ) {
			$errors->add( 'sglr_busy', __( 'Too many new accounts from here. Please try again in an hour.', 'shopglut' ) );
			return $errors;
		}
		if ( ! self::human( 'register' ) ) {
			$errors->add( 'sglr_human', self::not_human() );
			return $errors;
		}
		$values = ShopGlut_Login_Fields::posted();
		if ( isset( ShopGlut_Login_Fields::active()['password'] ) && '' !== (string) $password ) {
			$bad = self::weak( $password, array( $username, $email ) );
			if ( $bad ) {
				$errors->add( 'sglr_password', $bad );
			}
		}
		return ShopGlut_Login_Fields::check( $errors, $values );
	}

	/** Why a password is not good enough, or ''. */
	public static function weak( $password, $names = array() ) {
		$min = max( 6, (int) self::opt( 'password_min', 8 ) );
		if ( mb_strlen( $password ) < $min ) {
			/* translators: %d: number of characters. */
			return sprintf( __( 'Use a password of at least %d characters.', 'shopglut' ), $min );
		}
		$low    = strtolower( $password );
		$common = array( 'password', 'password1', 'password123', '12345678', '123456789', '1234567890', 'qwertyui', 'qwerty123', 'iloveyou', '11111111', '00000000', 'abcd1234', 'letmein1', 'welcome1' );
		foreach ( $names as $name ) {
			$common[] = strtolower( (string) $name );
			$common[] = strtolower( strtok( (string) $name . '@', '@' ) );
		}
		return in_array( $low, $common, true ) || 1 === count( array_unique( str_split( $low ) ) ) ? __( 'That password is easy to guess. Please choose another one.', 'shopglut' ) : '';
	}
}
