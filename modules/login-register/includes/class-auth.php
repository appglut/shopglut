<?php
/**
 * Login & Register: signing in, making accounts, lost passwords and confirming email addresses.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Login_Auth class.
 */
class ShopGlut_Login_Auth {

	/** User meta: the account waits for its email address to be confirmed. */
	const WAITING = '_sglr_unconfirmed';

	/** User meta: hash of the last confirmation link and when it ends. */
	const TOKEN = '_sglr_confirm';

	/** @var ShopGlut_Module_Login_Register */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'wp_ajax_sglr', array( $this, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_sglr', array( $this, 'ajax' ) );
		add_action( 'woocommerce_created_customer', array( $this, 'created' ), 5 );
		add_filter( 'woocommerce_registration_auth_new_customer', array( $this, 'sign_in_new' ), 20, 2 );
		add_filter( 'shopglut_login_allowed', array( $this, 'confirmed' ), 10, 2 );
		add_action( 'template_redirect', array( $this, 'confirm' ), 1 );
		add_filter( 'woocommerce_login_redirect', array( $this, 'wc_login_redirect' ), 20, 2 );
		add_filter( 'woocommerce_registration_redirect', array( $this, 'wc_register_redirect' ), 20 );
		add_filter( 'woocommerce_logout_default_redirect_url', array( $this, 'logout_redirect' ) );
		add_action( 'after_password_reset', array( $this, 'reset_confirms' ) );
	}

	private function opt( $key, $default = '' ) {
		return $this->module->opt( $key, $default );
	}

	/**
	 * Whether an account may sign in now.
	 *
	 * @param WP_User $user User.
	 * @return true|WP_Error
	 */
	public static function allowed( $user ) {
		/**
		 * Whether an account may sign in: true, or an error that says why not.
		 *
		 * @param true|WP_Error $allowed Allowed.
		 * @param WP_User       $user    User.
		 */
		return apply_filters( 'shopglut_login_allowed', true, $user );
	}

	/** Sign a person in who proved who they are in another way than with a password. */
	public static function enter( $user, $remember = true ) {
		$allowed = self::allowed( $user );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, $remember, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own hook after a sign-in.
		return true;
	}

	/* ---------------------------------------------------------------------
	 * Requests of the forms
	 * ------------------------------------------------------------------- */

	private static function post( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ajax() checks the nonce; sanitized here.
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	public function ajax() {
		nocache_headers();
		$do = isset( $_REQUEST['do'] ) ? sanitize_key( wp_unslash( $_REQUEST['do'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below.
		// A cached page can carry an old nonce, so the script asks for a fresh one first.
		if ( 'nonce' === $do ) {
			wp_send_json_success( array( 'nonce' => wp_create_nonce( 'sglr' ) ) );
		}
		if ( ! check_ajax_referer( 'sglr', 'sglr_nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'This page was open for a long time. Please try again.', 'shopglut' ), 'code' => 'nonce' ) );
		}
		if ( is_user_logged_in() && 'order' !== $do ) {
			wp_send_json_success( array( 'redirect' => $this->after( 'login', wp_get_current_user() ), 'message' => __( 'You are signed in already.', 'shopglut' ) ) );
		}
		switch ( $do ) {
			case 'login':
				$answer = $this->login();
				break;
			case 'register':
				$answer = $this->register();
				break;
			case 'lost':
				$answer = $this->lost();
				break;
			case 'check':
				$answer = $this->check();
				break;
			case 'resend':
				$answer = $this->resend();
				break;
			case 'order':
				$answer = $this->from_order();
				break;
			default:
				/**
				 * Other requests of the login forms, checked by nonce already.
				 *
				 * @param null|array|WP_Error $answer Answer: message, pane, redirect, or an error.
				 * @param string              $do     What is asked.
				 */
				$answer = apply_filters( 'shopglut_login_request', null, $do );
		}
		if ( is_wp_error( $answer ) ) {
			$data = $answer->get_error_data();
			wp_send_json_error( ( is_array( $data ) ? $data : array() ) + array( 'message' => implode( ' ', array_unique( array_map( 'wp_strip_all_tags', $answer->get_error_messages() ) ) ), 'code' => $answer->get_error_code() ) );
		}
		if ( ! is_array( $answer ) ) {
			wp_send_json_error( array( 'message' => __( 'Something went wrong. Please try again.', 'shopglut' ) ) );
		}
		wp_send_json_success( $answer );
	}

	private function login() {
		// The password goes to WordPress as it came, the way WooCommerce does it.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- ajax() checked the nonce; a password must not be changed.
		$password = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? $_POST['password'] : '';
		$login    = trim( self::post( 'username' ) );
		if ( '' === $login || '' === $password ) {
			return new WP_Error( 'empty', __( 'Please type your email address and your password.', 'shopglut' ) );
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook, so other plugins' checks run too.
		$errors = apply_filters( 'woocommerce_process_login_errors', new WP_Error(), $login, $password );
		if ( $errors->has_errors() ) {
			return $errors;
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.
		$user = wp_signon( apply_filters( 'woocommerce_login_credentials', array( 'user_login' => $login, 'user_password' => $password, 'remember' => '' !== self::post( 'rememberme' ) ) ), is_ssl() );
		if ( is_wp_error( $user ) ) {
			return $user;
		}
		return array( 'redirect' => $this->after( 'login', $user ), 'message' => __( 'You are signed in.', 'shopglut' ) );
	}

	private function register() {
		if ( ! $this->module->forms->can_register() ) {
			return new WP_Error( 'closed', __( 'New accounts are closed.', 'shopglut' ) );
		}
		$fields   = ShopGlut_Login_Fields::active();
		$email    = sanitize_email( self::post( 'email' ) );
		$username = isset( $fields['username'] ) ? sanitize_user( self::post( 'username' ), true ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- ajax() checked the nonce; a password must not be changed.
		$password = isset( $fields['password'], $_POST['password'] ) && is_string( $_POST['password'] ) ? $_POST['password'] : '';
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'email', __( 'Please type a real email address.', 'shopglut' ) );
		}
		if ( isset( $fields['password'] ) && '' === $password ) {
			return new WP_Error( 'password', __( 'Please choose a password.', 'shopglut' ) );
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook, so other plugins' checks run too.
		$errors = apply_filters( 'woocommerce_process_registration_errors', new WP_Error(), $username, $password, $email );
		if ( $errors->has_errors() ) {
			return $errors;
		}
		$id = wc_create_new_customer( $email, $username, $password );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		return $this->welcome( get_user_by( 'id', $id ) );
	}

	/**
	 * The answer after a new account: signed in, or what has to happen first.
	 *
	 * @param WP_User $user New user.
	 * @return array
	 */
	public function welcome( $user ) {
		$entered = self::enter( $user );
		/**
		 * Shown after registering, under the message: HTML from the plugin, such as a coupon.
		 *
		 * @param string  $html HTML.
		 * @param WP_User $user User.
		 */
		$more = (string) apply_filters( 'shopglut_login_welcome', '', $user );
		if ( is_wp_error( $entered ) ) {
			$data = $entered->get_error_data();
			return ( is_array( $data ) ? $data : array() ) + array( 'done' => 1, 'message' => wp_strip_all_tags( $entered->get_error_message() ), 'more' => $more );
		}
		$text = trim( (string) $this->opt( 'msg_registered' ) );
		return array( 'redirect' => $this->after( 'register', $user ), 'done' => '' === $more ? 0 : 1, 'more' => $more, 'message' => $text ? $text : __( 'Your account is ready. Welcome!', 'shopglut' ) );
	}

	/** The same answer whether the account exists or not. */
	private function lost() {
		$login = trim( self::post( 'user_login' ) );
		if ( '' === $login ) {
			return new WP_Error( 'empty', __( 'Please type your email address or username.', 'shopglut' ) );
		}
		if ( ! ShopGlut_Login_Guard::human( 'lost' ) ) {
			return new WP_Error( 'human', ShopGlut_Login_Guard::not_human() );
		}
		if ( ! ShopGlut_Login_Guard::throttle( 'lost', 5, 15 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'busy', __( 'Too many requests. Please try again in a few minutes.', 'shopglut' ) );
		}
		$user = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own hook.
		if ( $user && true === apply_filters( 'allow_password_reset', true, $user->ID ) ) {
			self::password_link( $user );
		}
		$text = trim( (string) $this->opt( 'msg_lost' ) );
		return array( 'done' => 1, 'message' => $text ? $text : __( 'If there is an account with that name, we sent an email with a link to choose a new password. Look in the spam folder too.', 'shopglut' ) );
	}

	/** WooCommerce's own "reset your password" email. */
	public static function password_link( $user ) {
		$key = get_password_reset_key( $user );
		if ( ! is_wp_error( $key ) ) {
			WC()->mailer();
			do_action( 'woocommerce_reset_password_notification', $user->user_login, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- sends WooCommerce's email.
		}
	}

	/** "Email first": which form comes next. Off by default, because it tells whether an address has an account. */
	private function check() {
		$email = sanitize_email( self::post( 'email' ) );
		if ( ! $this->opt( 'email_first', 0 ) || ! is_email( $email ) ) {
			return new WP_Error( 'email', __( 'Please type a real email address.', 'shopglut' ) );
		}
		if ( ! ShopGlut_Login_Guard::throttle( 'check', 15, 15 * MINUTE_IN_SECONDS ) ) {
			return array( 'pane' => 'login', 'fill' => $email );
		}
		return array( 'pane' => email_exists( $email ) ? 'login' : 'register', 'fill' => $email );
	}

	/** An account from the Thank You page. It gets this order only; the password link proves the email address. */
	private function from_order() {
		$order = wc_get_order( absint( self::post( 'order' ) ) );
		if ( ! $this->opt( 'thankyou', 1 ) || ! $order || ! hash_equals( $order->get_order_key(), self::post( 'key' ) ) || $order->get_customer_id() || ! ShopGlut_Login_Guard::throttle( 'order', 5, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'order', __( 'We could not make an account from this order.', 'shopglut' ) );
		}
		$email = $order->get_billing_email();
		if ( ! email_exists( $email ) ) {
			$id = wc_create_new_customer( $email, '', wp_generate_password( 24 ), array( 'first_name' => $order->get_billing_first_name(), 'last_name' => $order->get_billing_last_name() ) );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$order->set_customer_id( $id );
			$order->save();
			foreach ( $order->get_address( 'billing' ) as $key => $value ) {
				if ( '' !== (string) $value ) {
					update_user_meta( $id, 'billing_' . $key, wp_slash( $value ) );
				}
			}
			self::password_link( get_user_by( 'id', $id ) );
		}
		return array( 'done' => 1, 'message' => __( 'Check your email: the link in it lets you choose a password. If you had an account already, log in with it.', 'shopglut' ) );
	}

	/* ---------------------------------------------------------------------
	 * New accounts and confirming the email address
	 * ------------------------------------------------------------------- */

	/** A new customer from one of the registration forms. */
	public function created( $id ) {
		if ( ! ShopGlut_Login_Guard::$registering ) {
			return;
		}
		ShopGlut_Login_Fields::save( $id, ShopGlut_Login_Fields::posted() );
		if ( $this->opt( 'confirm', 0 ) ) {
			update_user_meta( $id, self::WAITING, 1 );
			$this->send_confirmation( get_user_by( 'id', $id ) );
		}
		/** A person registered with a form of the store. */
		do_action( 'shopglut_login_registered', $id );
	}

	public function sign_in_new( $sign_in, $id ) {
		$user    = get_user_by( 'id', $id );
		$allowed = $user ? self::allowed( $user ) : true;
		if ( is_wp_error( $allowed ) ) {
			wc_add_notice( wp_strip_all_tags( $allowed->get_error_message() ), 'notice' );
			return false;
		}
		return $sign_in;
	}

	public function confirmed( $allowed, $user ) {
		if ( true === $allowed && $this->opt( 'confirm', 0 ) && get_user_meta( $user->ID, self::WAITING, true ) ) {
			return new WP_Error( 'sglr_unconfirmed', __( 'Please confirm your email address first: open the link in the email we sent you.', 'shopglut' ), array( 'resend' => 1 ) );
		}
		return $allowed;
	}

	/** Send the confirmation email. */
	public function send_confirmation( $user ) {
		/** Replace the confirmation link, for example with a code. True: it was sent. */
		if ( apply_filters( 'shopglut_login_send_confirmation', false, $user ) ) {
			return;
		}
		$token = wp_generate_password( 32, false );
		update_user_meta( $user->ID, self::TOKEN, array( 'hash' => wp_hash_password( $token ), 'end' => time() + DAY_IN_SECONDS ) );
		$url = add_query_arg( array( 'sglr_confirm' => $user->ID, 'token' => $token ), wc_get_page_permalink( 'myaccount' ) );
		self::mail(
			$user->user_email,
			/* translators: %s: site name. */
			sprintf( __( 'Confirm your email address for %s', 'shopglut' ), get_bloginfo( 'name' ) ),
			__( 'Confirm your email address', 'shopglut' ),
			'<p>' . esc_html__( 'Thank you for registering. Click the button to confirm that this is your email address. The link works for one day.', 'shopglut' ) . '</p><p><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:12px 22px;border-radius:6px;background:#1f2937;color:#ffffff;text-decoration:none">' . esc_html__( 'Confirm my email address', 'shopglut' ) . '</a></p><p>' . esc_html__( 'If you did not register, you can ignore this email.', 'shopglut' ) . '</p>'
		);
	}

	/** An email in the shop's own style. */
	public static function mail( $to, $subject, $heading, $body ) {
		$mailer = WC()->mailer();
		return $mailer->send( $to, wp_specialchars_decode( $subject, ENT_QUOTES ), $mailer->wrap_message( $heading, $body ) );
	}

	/** Send the email again; the answer never tells whether there is such an account. */
	private function resend() {
		$login = trim( self::post( 'username' ) );
		if ( ! ShopGlut_Login_Guard::throttle( 'resend', 3, 15 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'busy', __( 'Too many requests. Please try again in a few minutes.', 'shopglut' ) );
		}
		$user = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
		if ( $user && get_user_meta( $user->ID, self::WAITING, true ) ) {
			$this->send_confirmation( $user );
		}
		return array( 'message' => __( 'If this account still waits for confirmation, a new email is on its way.', 'shopglut' ) );
	}

	/** The link in the email. */
	public function confirm() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the token in the link is the proof.
		if ( ! isset( $_GET['sglr_confirm'], $_GET['token'] ) ) {
			return;
		}
		$id    = absint( $_GET['sglr_confirm'] );
		$token = sanitize_text_field( wp_unslash( $_GET['token'] ) );
		// phpcs:enable
		$user  = get_user_by( 'id', $id );
		$saved = $user ? get_user_meta( $id, self::TOKEN, true ) : '';
		$good  = is_array( $saved ) && $saved['end'] > time() && ShopGlut_Login_Guard::throttle( 'confirm', 20, 15 * MINUTE_IN_SECONDS ) && wp_check_password( $token, $saved['hash'] );
		if ( $good ) {
			self::mark_confirmed( $id );
		}
		nocache_headers();
		wp_safe_redirect( add_query_arg( 'sglr_msg', $good ? 'confirmed' : 'badlink', wc_get_page_permalink( 'myaccount' ) ) );
		exit;
	}

	public static function mark_confirmed( $id ) {
		delete_user_meta( $id, self::WAITING );
		delete_user_meta( $id, self::TOKEN );
		/** A new customer confirmed the email address. */
		do_action( 'shopglut_login_confirmed', $id );
	}

	/** Choosing a password with an emailed link proves the address too. */
	public function reset_confirms( $user ) {
		if ( get_user_meta( $user->ID, self::WAITING, true ) ) {
			self::mark_confirmed( $user->ID );
		}
	}

	/* ---------------------------------------------------------------------
	 * Where people go afterwards
	 * ------------------------------------------------------------------- */

	/**
	 * Address after signing in or registering; '' stays on the page.
	 *
	 * @param string  $what login | register.
	 * @param WP_User $user User.
	 * @return string
	 */
	public function after( $what, $user ) {
		$asked = self::post( 'redirect' );
		$url   = $asked ? wp_validate_redirect( esc_url_raw( $asked ), '' ) : '';
		if ( ! $url ) {
			$url = $this->target( 'after_' . $what );
		}
		/**
		 * Address after signing in or registering; '' stays on the page.
		 *
		 * @param string  $url  Address.
		 * @param string  $what login | register.
		 * @param WP_User $user User.
		 * @param bool    $asked Whether the form itself names the address.
		 */
		return (string) apply_filters( 'shopglut_login_after', $url, $what, $user, (bool) $asked );
	}

	private function target( $key ) {
		switch ( $this->opt( $key, 'same' ) ) {
			case 'account':
				return wc_get_page_permalink( 'myaccount' );
			case 'shop':
				return wc_get_page_permalink( 'shop' );
			case 'home':
				return home_url( '/' );
			case 'url':
				return wp_validate_redirect( esc_url_raw( (string) $this->opt( $key . '_url' ) ), '' );
		}
		return '';
	}

	/** WooCommerce's own forms, and ours without JavaScript. */
	public function wc_login_redirect( $url, $user ) {
		$mine = $this->after( 'login', $user );
		return $mine ? $mine : $url;
	}

	public function wc_register_redirect( $url ) {
		$mine = $this->after( 'register', wp_get_current_user() );
		return $mine ? $mine : $url;
	}

	public function logout_redirect( $url ) {
		$mine = $this->target( 'after_logout' );
		return $mine ? $mine : $url;
	}
}
