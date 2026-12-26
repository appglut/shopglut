<?php
/**
 * Login & Register: the fields of the registration form.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Login_Fields class.
 */
class ShopGlut_Login_Fields {

	const OPTION = 'shopglut_login_fields';

	/** Own fields are saved in user meta with this prefix. */
	const PREFIX = 'sglr_';

	/** Types of the owner's own fields. */
	public static function types() {
		return array(
			'text'     => __( 'Text', 'shopglut' ),
			'textarea' => __( 'Long text', 'shopglut' ),
			'number'   => __( 'Number', 'shopglut' ),
			'tel'      => __( 'Phone', 'shopglut' ),
			'url'      => __( 'Web address', 'shopglut' ),
			'date'     => __( 'Date', 'shopglut' ),
			'select'   => __( 'List', 'shopglut' ),
			'radio'    => __( 'Choose one', 'shopglut' ),
			'checks'   => __( 'Choose several', 'shopglut' ),
			'checkbox' => __( 'Tick box', 'shopglut' ),
		);
	}

	/** Ready fields: id => array( label, type, on, required, width, autocomplete ). */
	public static function ready() {
		$rows = array(
			'first_name'        => array( __( 'First name', 'shopglut' ), 'text', 0, 0, 'half', 'given-name' ),
			'last_name'         => array( __( 'Last name', 'shopglut' ), 'text', 0, 0, 'half', 'family-name' ),
			'username'          => array( __( 'Username', 'shopglut' ), 'text', 0, 1, 'full', 'username' ),
			'email'             => array( __( 'Email address', 'shopglut' ), 'email', 1, 1, 'full', 'email' ),
			'password'          => array( __( 'Password', 'shopglut' ), 'password', 1, 1, 'full', 'new-password' ),
			'password2'         => array( __( 'Repeat the password', 'shopglut' ), 'password', 0, 1, 'full', 'new-password' ),
			'billing_phone'     => array( __( 'Phone', 'shopglut' ), 'tel', 0, 0, 'full', 'tel' ),
			'billing_company'   => array( __( 'Company', 'shopglut' ), 'text', 0, 0, 'full', 'organization' ),
			'billing_country'   => array( __( 'Country', 'shopglut' ), 'country', 0, 0, 'full', 'country' ),
			'billing_address_1' => array( __( 'Address', 'shopglut' ), 'text', 0, 0, 'full', 'address-line1' ),
			'billing_address_2' => array( __( 'Apartment, suite', 'shopglut' ), 'text', 0, 0, 'full', 'address-line2' ),
			'billing_city'      => array( __( 'City', 'shopglut' ), 'text', 0, 0, 'half', 'address-level2' ),
			'billing_postcode'  => array( __( 'Postcode', 'shopglut' ), 'text', 0, 0, 'half', 'postal-code' ),
			'terms'             => array( __( 'I agree to the {terms}', 'shopglut' ), 'checkbox', 0, 1, 'full', '' ),
		);
		$out  = array();
		foreach ( $rows as $id => $row ) {
			$out[ $id ] = array( 'id' => $id, 'own' => 0, 'label' => $row[0], 'type' => $row[1], 'on' => $row[2], 'required' => $row[3], 'width' => $row[4], 'auto' => $row[5], 'hint' => '', 'options' => '' );
		}
		return $out;
	}

	/** Every field in the owner's order, those switched off included. */
	public static function all() {
		$ready = self::ready();
		$saved = get_option( self::OPTION, array() );
		$out   = array();
		foreach ( is_array( $saved ) ? $saved : array() as $row ) {
			if ( isset( $ready[ $row['id'] ] ) ) {
				$out[ $row['id'] ] = array( 'type' => $ready[ $row['id'] ]['type'], 'own' => 0 ) + $row + $ready[ $row['id'] ];
			} elseif ( ! empty( $row['own'] ) ) {
				$out[ $row['id'] ] = $row + array( 'auto' => '' );
			}
		}
		$out += $ready;
		$out['email']['on']       = 1;
		$out['email']['required'] = 1;
		$out['password']['required']  = 1;
		$out['password2']['required'] = 1;
		$out['username']['required']  = 1;
		if ( empty( $out['password']['on'] ) ) {
			$out['password2']['on'] = 0;
		}
		return $out;
	}

	/** The fields shoppers see. */
	public static function active() {
		$on = array_filter( self::all(), static function ( $field ) {
			return ! empty( $field['on'] );
		} );
		/**
		 * Fields of the registration form.
		 *
		 * @param array $on id => field.
		 */
		return (array) apply_filters( 'shopglut_login_fields', $on );
	}

	/** Clean rows from the editor. */
	public static function clean( $rows ) {
		$ready = self::ready();
		$types = self::types();
		$out   = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$row = (array) $row;
			$id  = sanitize_key( $row['id'] ?? '' );
			$own = ! isset( $ready[ $id ] );
			$label = sanitize_text_field( $row['label'] ?? '' );
			if ( $own ) {
				if ( '' === $label ) {
					continue;
				}
				$id = $id ? $id : sanitize_key( str_replace( '-', '_', sanitize_title( $label ) ) );
				$id = substr( $id ? $id : 'field', 0, 40 );
				for ( $n = 2, $base = $id; isset( $out[ $id ] ) || isset( $ready[ $id ] ); $n++ ) {
					$id = $base . '_' . $n;
				}
			}
			$type       = (string) ( $row['type'] ?? '' );
			$out[ $id ] = array(
				'id'       => $id,
				'own'      => $own ? 1 : 0,
				'on'       => empty( $row['on'] ) ? 0 : 1,
				'label'    => '' === $label ? $ready[ $id ]['label'] : $label,
				'type'     => $own ? ( isset( $types[ $type ] ) ? $type : 'text' ) : $ready[ $id ]['type'],
				'required' => empty( $row['required'] ) ? 0 : 1,
				'width'    => 'half' === ( $row['width'] ?? '' ) ? 'half' : 'full',
				'hint'     => sanitize_text_field( $row['hint'] ?? '' ),
				'options'  => sanitize_textarea_field( $row['options'] ?? '' ),
			);
			/** Add-ons keep their own settings of a field. */
			$out[ $id ] = (array) apply_filters( 'shopglut_login_field_clean', $out[ $id ], $row );
		}
		return array_values( $out );
	}

	/** Choices of a field. */
	public static function choices( $field ) {
		$lines = array_filter( array_map( 'trim', preg_split( '/[\r\n]+/', (string) ( $field['options'] ?? '' ) ) ), 'strlen' );
		return array_values( $lines );
	}

	/** The label; {terms} and {privacy} become links. */
	public static function label( $field ) {
		$label = esc_html( $field['label'] );
		if ( 'checkbox' !== $field['type'] ) {
			return $label;
		}
		$link = static function ( $id, $text ) {
			$url = $id > 0 ? get_permalink( $id ) : '';
			return $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a>' : esc_html( $text );
		};
		return str_replace(
			array( '{terms}', '{privacy}' ),
			array( $link( wc_terms_and_conditions_page_id(), __( 'terms and conditions', 'shopglut' ) ), $link( (int) get_option( 'wp_page_for_privacy_policy' ), __( 'privacy policy', 'shopglut' ) ) ),
			$label
		);
	}

	/** One field of the form. */
	public static function html( $field, $uid, $value = '' ) {
		$id    = $field['id'];
		$name  = $field['own'] ? self::PREFIX . $id : $id;
		$dom   = $uid . '-' . $id;
		$type  = $field['type'];
		$need  = ! empty( $field['required'] );
		$star  = $need ? ' <span class="sglr-star" aria-hidden="true">*</span>' : '';
		$attrs = ' id="' . esc_attr( $dom ) . '" name="' . esc_attr( $name ) . '"' . ( $need ? ' required' : '' ) . ( empty( $field['auto'] ) ? '' : ' autocomplete="' . esc_attr( $field['auto'] ) . '"' ) . ( empty( $field['hint'] ) ? '' : ' placeholder="' . esc_attr( $field['hint'] ) . '"' );
		$label = '<label for="' . esc_attr( $dom ) . '">' . self::label( $field ) . $star . '</label>';
		if ( 'checkbox' === $type ) {
			$body = '<label class="sglr-tick"><input type="checkbox" value="1"' . $attrs . checked( (bool) $value, true, false ) . '> <span>' . self::label( $field ) . $star . '</span></label>';
		} elseif ( 'textarea' === $type ) {
			$body = $label . '<textarea rows="3"' . $attrs . '>' . esc_textarea( $value ) . '</textarea>';
		} elseif ( 'select' === $type || 'country' === $type ) {
			$options = 'country' === $type ? WC()->countries->get_allowed_countries() : array();
			foreach ( 'select' === $type ? self::choices( $field ) : array() as $choice ) {
				$options[ $choice ] = $choice;
			}
			$body = $label . '<select' . $attrs . '><option value="">' . esc_html__( 'Choose…', 'shopglut' ) . '</option>';
			foreach ( $options as $key => $text ) {
				$body .= '<option value="' . esc_attr( $key ) . '"' . selected( (string) $value, (string) $key, false ) . '>' . esc_html( $text ) . '</option>';
			}
			$body .= '</select>';
		} elseif ( 'radio' === $type || 'checks' === $type ) {
			$body = '<fieldset><legend>' . self::label( $field ) . $star . '</legend>';
			foreach ( self::choices( $field ) as $choice ) {
				$body .= '<label class="sglr-tick"><input type="' . ( 'radio' === $type ? 'radio' : 'checkbox' ) . '" name="' . esc_attr( $name . ( 'checks' === $type ? '[]' : '' ) ) . '" value="' . esc_attr( $choice ) . '"' . ( $need && 'radio' === $type ? ' required' : '' ) . checked( in_array( $choice, (array) $value, true ), true, false ) . '> <span>' . esc_html( $choice ) . '</span></label>';
			}
			$body .= '</fieldset>';
		} elseif ( 'password' === $type ) {
			$body = $label . '<span class="sglr-pass"><input type="password"' . $attrs . '><button type="button" class="sglr-eye" aria-label="' . esc_attr__( 'Show the password', 'shopglut' ) . '" aria-pressed="false">' . ShopGlut_Login_Forms::icon( 'eye' ) . '</button></span>';
			if ( 'password' === $id ) {
				$body .= '<span class="sglr-meter" data-meter aria-live="polite"><i></i><em></em></span>';
			}
		} else {
			$body = $label . '<input type="' . esc_attr( $type ) . '"' . $attrs . ' value="' . esc_attr( is_scalar( $value ) ? $value : '' ) . '">';
		}
		/** Add-ons add attributes such as a step or a condition. */
		$extra = (string) apply_filters( 'shopglut_login_field_attributes', '', $field );
		return '<div class="sglr-field sglr-field--' . esc_attr( $type ) . ( 'half' === $field['width'] ? ' is-half' : '' ) . '" data-field="' . esc_attr( $name ) . '"' . $extra . '>' . $body . '</div>';
	}

	/** Posted values of the active fields, cleaned: id => value. */
	public static function posted() {
		$out = array();
		foreach ( self::active() as $id => $field ) {
			$name = $field['own'] ? self::PREFIX . $id : $id;
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The caller checked the nonce; sanitized below by type.
			$raw = isset( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : '';
			if ( 'password' === $field['type'] ) {
				$out[ $id ] = is_string( $raw ) ? $raw : '';
			} elseif ( 'checks' === $field['type'] ) {
				$out[ $id ] = array_values( array_intersect( self::choices( $field ), array_map( 'sanitize_text_field', array_filter( (array) $raw, 'is_string' ) ) ) );
			} elseif ( ! is_string( $raw ) ) {
				$out[ $id ] = '';
			} elseif ( 'textarea' === $field['type'] ) {
				$out[ $id ] = mb_substr( sanitize_textarea_field( $raw ), 0, 2000 );
			} elseif ( 'checkbox' === $field['type'] ) {
				$out[ $id ] = $raw ? '1' : '';
			} elseif ( 'url' === $field['type'] ) {
				$out[ $id ] = esc_url_raw( $raw );
			} elseif ( 'email' === $field['type'] ) {
				$out[ $id ] = sanitize_email( $raw );
			} else {
				$out[ $id ] = mb_substr( sanitize_text_field( $raw ), 0, 200 );
			}
		}
		return $out;
	}

	/** Check posted values. The email, username and password itself are checked by WooCommerce. */
	public static function check( $errors, $values ) {
		foreach ( self::active() as $id => $field ) {
			/** Whether a field counts: false for one whose condition is not met. */
			if ( ! apply_filters( 'shopglut_login_field_counts', true, $field, $values ) ) {
				continue;
			}
			$value = $values[ $id ] ?? '';
			$name  = wp_strip_all_tags( self::label( $field ) );
			$empty = is_array( $value ) ? ! $value : '' === trim( $value );
			if ( $empty ) {
				if ( ! empty( $field['required'] ) && ! in_array( $id, array( 'email', 'username', 'password' ), true ) ) {
					/* translators: %s: field label. */
					$errors->add( 'sglr_' . $id, 'checkbox' === $field['type'] ? sprintf( __( 'Please tick: %s', 'shopglut' ), $name ) : sprintf( __( 'Please fill in: %s', 'shopglut' ), $name ) );
				}
				continue;
			}
			$bad = false;
			if ( 'select' === $field['type'] || 'radio' === $field['type'] ) {
				$bad = ! in_array( $value, self::choices( $field ), true );
			} elseif ( 'country' === $field['type'] ) {
				$bad = ! array_key_exists( $value, WC()->countries->get_allowed_countries() );
			} elseif ( 'number' === $field['type'] ) {
				$bad = ! is_numeric( $value );
			} elseif ( 'date' === $field['type'] ) {
				$bad = ! preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', $value, $d ) || ! checkdate( (int) $d[2], (int) $d[3], (int) $d[1] );
			} elseif ( 'tel' === $field['type'] ) {
				$bad = ! WC_Validation::is_phone( $value );
			} elseif ( 'password2' === $id ) {
				if ( ! hash_equals( (string) ( $values['password'] ?? '' ), $value ) ) {
					$errors->add( 'sglr_password2', __( 'The two passwords are not the same.', 'shopglut' ) );
				}
			}
			if ( $bad ) {
				/* translators: %s: field label. */
				$errors->add( 'sglr_' . $id, sprintf( __( 'Please check: %s', 'shopglut' ), $name ) );
			}
		}
		return $errors;
	}

	/** Save the values of a new customer. */
	public static function save( $user_id, $values ) {
		foreach ( self::active() as $id => $field ) {
			$value = $values[ $id ] ?? '';
			if ( in_array( $id, array( 'email', 'username', 'password', 'password2' ), true ) || '' === $value || array() === $value || ! apply_filters( 'shopglut_login_field_counts', true, $field, $values ) ) {
				continue;
			}
			if ( 'terms' === $id ) {
				$value = (string) time(); // When they agreed.
			}
			$ready = ! $field['own'] && 'terms' !== $id;
			update_user_meta( $user_id, $ready ? $id : self::PREFIX . $id, wp_slash( $value ) );
			if ( 'first_name' === $id || 'last_name' === $id ) {
				update_user_meta( $user_id, 'billing_' . $id, wp_slash( $value ) );
			}
		}
		$name = trim( ( $values['first_name'] ?? '' ) . ' ' . ( $values['last_name'] ?? '' ) );
		if ( '' !== $name ) {
			wp_update_user( array( 'ID' => $user_id, 'display_name' => $name ) );
		}
	}
}
