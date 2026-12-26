<?php
/**
 * Login & Register: signing in with Google, Facebook and the providers add-ons bring (OAuth 2, code flow).
 *
 * An existing account is joined only when the provider says the email address is verified; otherwise the person
 * types the password of that account once. Accounts that manage the site are never joined by email address alone.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Login_Social class.
 */
class ShopGlut_Login_Social {

	const META   = '_sglr_social_';
	const COOKIE = 'sglr_state';
	const JOIN   = 'sglr_join';

	/** @var ShopGlut_Module_Login_Register */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'wp_loaded', array( $this, 'handle' ), 5 );
		add_action( 'wp_login', array( $this, 'join' ), 10, 2 );
		add_action( 'woocommerce_after_edit_account_form', array( $this, 'connected' ) );
	}

	private function opt( $key ) {
		return trim( (string) $this->module->opt( $key ) );
	}

	/** Texts for the page people come back to: code => text. */
	public static function messages() {
		return array(
			'confirmed' => __( 'Your email address is confirmed. You can log in now.', 'shopglut' ),
			'badlink'   => __( 'This link is too old or was used already. Log in to get a new one.', 'shopglut' ),
			'social'    => __( 'That did not work. Please try again or log in with your password.', 'shopglut' ),
			'join'      => __( 'You already have an account with this email address. Log in with your password once to connect the two.', 'shopglut' ),
			'noemail'   => __( 'We did not get your email address from there. Please register with the form.', 'shopglut' ),
			'closed'    => __( 'New accounts are closed.', 'shopglut' ),
			'connected' => __( 'Connected. Next time you can log in with one click.', 'shopglut' ),
			'taken'     => __( 'That profile belongs to another account here.', 'shopglut' ),
			'waiting'   => __( 'Your account is made. We will email you when you can log in.', 'shopglut' ),
			'confirm'   => __( 'Please confirm your email address first: open the link in the email we sent you.', 'shopglut' ),
		);
	}

	/**
	 * Providers that are set up.
	 *
	 * @return array id => array( name, color, icon, authorize, token, scope, profile callable, args )
	 */
	public function providers() {
		$all = array(
			'google'   => array(
				'name'      => 'Google',
				'color'     => '#ffffff',
				'icon'      => '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.4h6.5a5.500 5.500 0 0 1-2.400 3.600v3h3.900c2.200-2 3.500-5 3.500-8.700z"/><path fill="#34A853" d="M12 24c3.200 0 6-1.100 8-2.900l-3.900-3c-1.100.7-2.500 1.200-4.100 1.200-3.100 0-5.800-2.100-6.700-5H1.300v3.100A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.300 14.300a7.200 7.200 0 0 1 0-4.600V6.600h-4a12 12 0 0 0 0 10.800l4-3.100z"/><path fill="#EA4335" d="M12 4.800c1.800 0 3.300.6 4.600 1.800l3.400-3.400A12 12 0 0 0 1.300 6.600l4 3.100c.9-2.800 3.600-4.900 6.700-4.900z"/></svg>',
				'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
				'token'     => 'https://oauth2.googleapis.com/token',
				'scope'     => 'openid email profile',
				'pkce'      => 1,
				'profile'   => array( __CLASS__, 'id_token_profile' ),
				'issuers'   => array( 'https://accounts.google.com', 'accounts.google.com' ),
				'args'      => array( 'prompt' => 'select_account' ),
			),
			'facebook' => array(
				'name'      => 'Facebook',
				'color'     => '#1877f2',
				'icon'      => '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M24 12a12 12 0 1 0-13.900 11.900v-8.400H7.100V12h3V9.400c0-3 1.800-4.700 4.500-4.700 1.300 0 2.700.2 2.700.2v3h-1.500c-1.500 0-2 .9-2 1.900V12h3.400l-.5 3.500h-2.900v8.400A12 12 0 0 0 24 12z"/></svg>',
				'authorize' => 'https://www.facebook.com/v23.0/dialog/oauth',
				'token'     => 'https://graph.facebook.com/v23.0/oauth/access_token',
				'scope'     => 'email,public_profile',
				'profile'   => array( $this, 'facebook_profile' ),
				'args'      => array(),
			),
		);
		/**
		 * Providers people can sign in with. Each needs the settings {id}_id and {id}_secret.
		 *
		 * @param array $all Providers.
		 */
		$all = (array) apply_filters( 'shopglut_login_providers', $all );
		foreach ( $all as $id => $provider ) {
			if ( ! $this->opt( $id . '_id' ) || ( empty( $provider['secret'] ) && ! $this->opt( $id . '_secret' ) ) ) {
				unset( $all[ $id ] );
			}
		}
		return $all;
	}

	/** The address to register with a provider. */
	public static function callback_url( $id ) {
		return add_query_arg( 'sglr_social', $id, home_url( '/' ) );
	}

	/** The buttons. */
	public function buttons() {
		$list = $this->providers();
		/** More buttons beside the providers, such as an emailed link. */
		$more = (string) apply_filters( 'shopglut_login_more_buttons', '' );
		if ( ! $list && '' === $more ) {
			return '';
		}
		$html = '<div class="sglr-or"><span>' . esc_html__( 'or', 'shopglut' ) . '</span></div><div class="sglr-social">' . $more;
		foreach ( $list as $id => $provider ) {
			$light = in_array( strtolower( $provider['color'] ), array( '#ffffff', '#fff' ), true );
			/* translators: %s: Google, Facebook … */
			$html .= '<a rel="nofollow" class="sglr-social-btn' . ( $light ? ' is-light' : '' ) . '" data-provider="' . esc_attr( $id ) . '" style="--c:' . esc_attr( $provider['color'] ) . '" href="' . esc_url( add_query_arg( 'sglr_go', $id, home_url( '/' ) ) ) . '">' . $provider['icon'] . '<span>' . esc_html( sprintf( __( 'Continue with %s', 'shopglut' ), $provider['name'] ) ) . '</span></a>';
		}
		return $html . '</div>';
	}

	/* ---------------------------------------------------------------------
	 * The way there and back
	 * ------------------------------------------------------------------- */

	private static function cookie( $name, $value, $time ) {
		if ( headers_sent() ) {
			return;
		}
		setcookie( $name, $value, array( 'expires' => $value ? time() + $time : 1, 'path' => COOKIEPATH ? COOKIEPATH : '/', 'domain' => COOKIE_DOMAIN ? COOKIE_DOMAIN : '', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	}

	private static function back( $code, $to = '' ) {
		$to = $to ? $to : wc_get_page_permalink( 'myaccount' );
		wp_safe_redirect( $code ? add_query_arg( 'sglr_msg', $code, $to ) : $to );
		exit;
	}

	public function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The state, tied to a cookie, is the proof; connecting needs a nonce.
		if ( isset( $_GET['sglr_go'] ) ) {
			$this->go( sanitize_key( wp_unslash( $_GET['sglr_go'] ) ) );
		} elseif ( isset( $_GET['sglr_social'] ) ) {
			$this->come_back( sanitize_key( wp_unslash( $_GET['sglr_social'] ) ) );
		} elseif ( isset( $_GET['sglr_disconnect'], $_GET['_wpnonce'] ) && is_user_logged_in() ) {
			$id = sanitize_key( wp_unslash( $_GET['sglr_disconnect'] ) );
			if ( wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'sglr_social' ) ) {
				delete_user_meta( get_current_user_id(), self::META . $id );
			}
			self::back( '', wc_get_account_endpoint_url( 'edit-account' ) );
		}
		// phpcs:enable
	}

	private function go( $id ) {
		nocache_headers();
		$provider = $this->providers()[ $id ] ?? null;
		if ( ! $provider ) {
			self::back( 'social' );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$to   = isset( $_GET['to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['to'] ) ), '' ) : '';
		$join = is_user_logged_in();
		if ( $join && ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'sglr_social' ) ) ) {
			self::back( '' );
		}
		// phpcs:enable
		$state    = wp_generate_password( 40, false );
		$verifier = wp_generate_password( 64, false );
		$data     = array( 'provider' => $id, 'to' => $to, 'verifier' => $verifier, 'nonce' => wp_generate_password( 24, false ), 'user' => $join ? get_current_user_id() : 0 );
		set_transient( 'sglr_s_' . md5( $state ), $data, 15 * MINUTE_IN_SECONDS );
		self::cookie( self::COOKIE, $state, 15 * MINUTE_IN_SECONDS );
		$args = $provider['args'] + array( 'response_type' => 'code', 'client_id' => $this->opt( $id . '_id' ), 'redirect_uri' => self::callback_url( $id ), 'scope' => $provider['scope'], 'state' => $state );
		if ( ! empty( $provider['issuers'] ) ) {
			$args['nonce'] = $data['nonce'];
		}
		if ( ! empty( $provider['pkce'] ) ) {
			$args['code_challenge']        = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the format of the standard.
			$args['code_challenge_method'] = 'S256';
		}
		wp_redirect( $provider['authorize'] . '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the provider's own address, from the list above.
		exit;
	}

	private function come_back( $id ) {
		nocache_headers();
		// phpcs:disable WordPress.Security.NonceVerification -- the state is the proof.
		// Apple answers with a form from its own site, which comes without our cookie: load the address once more.
		if ( isset( $_POST['state'] ) && ! isset( $_GET['state'] ) ) {
			$args = array();
			foreach ( array( 'state', 'code', 'user', 'error' ) as $key ) {
				if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
					$args[ $key ] = rawurlencode( wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- encoded, cleaned when it is read.
				}
			}
			wp_safe_redirect( add_query_arg( $args, self::callback_url( $id ) ), 303 );
			exit;
		}
		$state  = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code   = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		$cookie = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		// phpcs:enable
		$data     = $state ? get_transient( 'sglr_s_' . md5( $state ) ) : false;
		$provider = $this->providers()[ $id ] ?? null;
		if ( ! $state || ! $cookie || ! hash_equals( $cookie, $state ) || ! is_array( $data ) || $data['provider'] !== $id || ! $provider ) {
			self::back( 'social' );
		}
		// Used once.
		delete_transient( 'sglr_s_' . md5( $state ) );
		self::cookie( self::COOKIE, '', 0 );
		if ( ! $code ) {
			self::back( 'social', $data['to'] );
		}
		$body = array( 'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => self::callback_url( $id ), 'client_id' => $this->opt( $id . '_id' ), 'client_secret' => empty( $provider['secret'] ) ? $this->opt( $id . '_secret' ) : call_user_func( $provider['secret'] ) );
		$head = array( 'Accept' => 'application/json' );
		if ( ! empty( $provider['pkce'] ) ) {
			$body['code_verifier'] = $data['verifier'];
		}
		if ( ! empty( $provider['basic'] ) ) {
			$head['Authorization'] = 'Basic ' . base64_encode( rawurlencode( $body['client_id'] ) . ':' . rawurlencode( $body['client_secret'] ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the format of the standard.
			unset( $body['client_secret'] );
		}
		$answer = wp_remote_post( $provider['token'], array( 'timeout' => 12, 'headers' => $head, 'body' => $body ) );
		$tokens = is_wp_error( $answer ) ? null : json_decode( wp_remote_retrieve_body( $answer ), true );
		$who    = is_array( $tokens ) ? call_user_func( $provider['profile'], $tokens, array( 'client' => $this->opt( $id . '_id' ), 'nonce' => $data['nonce'], 'issuers' => $provider['issuers'] ?? array() ) ) : null;
		if ( ! is_array( $who ) || empty( $who['id'] ) ) {
			self::back( 'social', $data['to'] );
		}
		$result = $this->enter_with( $id, $who, (int) $data['user'] );
		if ( is_string( $result ) ) {
			self::back( $result, $data['user'] ? wc_get_account_endpoint_url( 'edit-account' ) : $data['to'] );
		}
		$go = $data['to'];
		if ( ! $go || $result['new'] ) {
			$own = $this->module->auth->after( $result['new'] ? 'register' : 'login', $result['user'] );
			$go  = $own ? $own : $go;
		}
		self::back( '', $go );
	}

	/**
	 * Find, join or make the account of a profile, and sign in.
	 *
	 * @param string $id   Provider.
	 * @param array  $who  id, email, verified, first, last.
	 * @param int    $join User who is connecting a profile while signed in.
	 * @return array|string array( user, new ), or the code of a message.
	 */
	public function enter_with( $id, $who, $join = 0 ) {
		$meta  = self::META . $id;
		$found = get_users( array( 'meta_key' => $meta, 'meta_value' => (string) $who['id'], 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- one account, while signing in.
		$user  = $found ? $found[0] : null;
		if ( $join ) {
			if ( $user && $user->ID !== $join ) {
				return 'taken';
			}
			// The person may have signed out meanwhile.
			if ( get_current_user_id() !== $join ) {
				return 'social';
			}
			update_user_meta( $join, $meta, wp_slash( (string) $who['id'] ) );
			return 'connected';
		}
		$new = false;
		if ( ! $user ) {
			$email = sanitize_email( $who['email'] ?? '' );
			if ( ! is_email( $email ) ) {
				return 'noemail';
			}
			$user = get_user_by( 'email', $email );
			if ( $user ) {
				$staff = user_can( $user, 'edit_posts' ) || user_can( $user, 'manage_woocommerce' );
				// An address nobody confirmed here could be typed by someone else, so it is not enough either.
				if ( empty( $who['verified'] ) || $staff || get_user_meta( $user->ID, ShopGlut_Login_Auth::WAITING, true ) ) {
					$key = wp_generate_password( 40, false );
					set_transient( 'sglr_j_' . md5( $key ), array( 'meta' => $meta, 'id' => (string) $who['id'], 'user' => $user->ID ), 15 * MINUTE_IN_SECONDS );
					self::cookie( self::JOIN, $key, 15 * MINUTE_IN_SECONDS );
					return 'join';
				}
			} else {
				if ( ! $this->module->forms->can_register() ) {
					return 'closed';
				}
				$created = wc_create_new_customer( $email, wc_create_new_customer_username( $email ), wp_generate_password( 24 ), array_filter( array( 'first_name' => sanitize_text_field( $who['first'] ?? '' ), 'last_name' => sanitize_text_field( $who['last'] ?? '' ) ) ) );
				if ( is_wp_error( $created ) ) {
					return 'social';
				}
				$user = get_user_by( 'id', $created );
				$new  = true;
			}
			update_user_meta( $user->ID, $meta, wp_slash( (string) $who['id'] ) );
			if ( $new ) {
				if ( empty( $who['verified'] ) && $this->module->opt( 'confirm', 0 ) ) {
					update_user_meta( $user->ID, ShopGlut_Login_Auth::WAITING, 1 );
					$this->module->auth->send_confirmation( $user );
				}
				/** This action is documented in class-auth.php */
				do_action( 'shopglut_login_registered', $user->ID );
			}
		}
		$entered = ShopGlut_Login_Auth::enter( $user );
		if ( is_wp_error( $entered ) ) {
			return 'sglr_unconfirmed' === $entered->get_error_code() ? 'confirm' : 'waiting';
		}
		return array( 'user' => $user, 'new' => $new );
	}

	/** After a sign-in with the password: connect the profile that waited for it. */
	public function join( $login, $user = null ) {
		$key = isset( $_COOKIE[ self::JOIN ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::JOIN ] ) ) : '';
		if ( ! $key || ! $user instanceof WP_User ) {
			return;
		}
		$data = get_transient( 'sglr_j_' . md5( $key ) );
		if ( is_array( $data ) && $data['user'] === $user->ID ) {
			update_user_meta( $user->ID, $data['meta'], wp_slash( $data['id'] ) );
			delete_transient( 'sglr_j_' . md5( $key ) );
			self::cookie( self::JOIN, '', 0 );
		}
	}

	/** "Connected accounts" on the account details page. */
	public function connected() {
		$list = $this->providers();
		if ( ! $list ) {
			return;
		}
		echo '<h3>' . esc_html__( 'Log in with one click', 'shopglut' ) . '</h3><ul class="sglr-connected">';
		foreach ( $list as $id => $provider ) {
			$on  = (bool) get_user_meta( get_current_user_id(), self::META . $id, true );
			$url = wp_nonce_url( add_query_arg( $on ? 'sglr_disconnect' : 'sglr_go', $id, home_url( '/' ) ), 'sglr_social' );
			echo '<li>' . esc_html( $provider['name'] ) . ': ' . ( $on ? esc_html__( 'connected', 'shopglut' ) . ' · ' : '' ) . '<a href="' . esc_url( $url ) . '">' . ( $on ? esc_html__( 'Disconnect', 'shopglut' ) : esc_html__( 'Connect', 'shopglut' ) ) . '</a></li>';
		}
		echo '</ul>';
	}

	/* ---------------------------------------------------------------------
	 * Profiles
	 * ------------------------------------------------------------------- */

	/** The part of an ID token that says who it is. */
	public static function claims( $jwt ) {
		$parts = explode( '.', (string) $jwt );
		$json  = 3 === count( $parts ) ? base64_decode( strtr( $parts[1], '-_', '+/' ) ) : ''; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- the format of the standard.
		$data  = json_decode( (string) $json, true );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * A profile from an ID token that came straight from the provider over HTTPS (no signature check is needed
	 * then, OpenID Connect Core 3.1.3.7).
	 */
	public static function id_token_profile( $tokens, $check ) {
		$claims = self::claims( $tokens['id_token'] ?? '' );
		$aud    = (array) ( $claims['aud'] ?? array() );
		if ( ! in_array( $check['client'], $aud, true ) || ! in_array( $claims['iss'] ?? '', $check['issuers'], true ) || (int) ( $claims['exp'] ?? 0 ) < time() - 60 || ( null !== $check['nonce'] && ( $claims['nonce'] ?? '' ) !== $check['nonce'] ) ) {
			return null;
		}
		return array(
			'id'       => $claims['sub'] ?? '',
			'email'    => $claims['email'] ?? '',
			'verified' => in_array( $claims['email_verified'] ?? false, array( true, 'true', 1 ), true ),
			'first'    => $claims['given_name'] ?? '',
			'last'     => $claims['family_name'] ?? '',
		);
	}

	/** Read a provider's address with the access token. */
	public static function read( $url, $token ) {
		$answer = wp_remote_get( $url, array( 'timeout' => 12, 'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json' ) ) );
		$data   = is_wp_error( $answer ) || 200 !== wp_remote_retrieve_response_code( $answer ) ? null : json_decode( wp_remote_retrieve_body( $answer ), true );
		return is_array( $data ) ? $data : array();
	}

	/** Facebook does not say whether an address is verified, so it counts as not verified. */
	public function facebook_profile( $tokens ) {
		$token = (string) ( $tokens['access_token'] ?? '' );
		if ( ! $token ) {
			return null;
		}
		$me = self::read( add_query_arg( array( 'fields' => 'id,email,first_name,last_name', 'appsecret_proof' => hash_hmac( 'sha256', $token, $this->opt( 'facebook_secret' ) ) ), 'https://graph.facebook.com/v23.0/me' ), $token );
		return array( 'id' => $me['id'] ?? '', 'email' => $me['email'] ?? '', 'verified' => false, 'first' => $me['first_name'] ?? '', 'last' => $me['last_name'] ?? '' );
	}
}
