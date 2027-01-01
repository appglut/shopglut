<?php
/**
 * Checkout Field Editor front end.
 *
 * Classic checkout: rows in the Billing / Shipping / Order lists change core fields (label, placeholder,
 * width, required, order, hide) or add new fields. New fields are saved on the order (meta key = the row's
 * name) and shown in the order admin, the customer's order page and emails.
 *
 * Block checkout: new fields are registered as WooCommerce "additional checkout fields" (billing → contact
 * step, shipping → address, order → order step); WooCommerce saves and shows them itself.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Checkout_Fields class.
 */
class ShopGlut_Checkout_Fields {

	/**
	 * Lists and their WooCommerce field group.
	 *
	 * @var array
	 */
	const LISTS = array(
		'billing_fields'  => 'billing',
		'shipping_fields' => 'shipping',
		'order_fields'    => 'order',
	);

	/**
	 * Module options.
	 *
	 * @var array
	 */
	private $options;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$values        = appglut_get_option( ShopGlut_Panels::module_option( 'checkout-fields' ) );
		$this->options = is_array( $values ) ? $values : array();
		add_action( 'admin_menu', array( $this, 'answers_menu' ) );

		add_filter( 'woocommerce_checkout_fields', array( $this, 'classic_fields' ), 1000 );
		add_filter( 'woocommerce_country_locale_field_selectors', array( $this, 'locale_selectors' ), 1000 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save' ), 20, 2 );

		add_action( 'woocommerce_order_details_after_customer_details', array( $this, 'customer_details' ) );
		add_action( 'shopglut_order_complete_after_layout', array( $this, 'thankyou_layout_details' ) );
		add_filter( 'woocommerce_email_order_meta_fields', array( $this, 'email_fields' ), 10, 3 );

		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 20, 2 );
		add_filter( 'woocommerce_form_field_heading', array( $this, 'static_field' ), 10, 4 );
		add_filter( 'woocommerce_form_field_paragraph', array( $this, 'static_field' ), 10, 4 );
		add_filter( 'woocommerce_form_field_checkboxes', array( $this, 'checkbox_group' ), 10, 4 );

		add_filter( 'woocommerce_form_field_multiselect', array( $this, 'multiselect' ), 10, 4 );
		add_filter( 'woocommerce_form_field_image', array( $this, 'static_field' ), 10, 4 );
		add_filter( 'woocommerce_form_field_color', array( $this, 'color_field' ), 10, 4 );
		$this->store_options();

		if ( $this->opt( 'block_checkout', true ) ) {
			// Not before Pro has added its settings to the rows.
			if ( did_action( 'wp_loaded' ) ) {
				$this->register_block_fields();
			} else {
				add_action( 'wp_loaded', array( $this, 'register_block_fields' ), 5 );
			}
			add_action( 'woocommerce_validate_additional_field', array( $this, 'validate_block_field' ), 10, 3 );
			add_filter( 'woocommerce_filter_fields_for_order_confirmation', array( $this, 'show_block_field' ), 10, 4 );
			add_action( 'wp', array( $this, 'account_block_fields' ), 5 );
		}
		add_filter( 'woocommerce_get_country_locale', array( $this, 'block_locale' ), 1000 );
		add_action( 'wp', array( $this, 'fresh_locale' ), 6 );
	}

	/** Field types of the classic checkout. Pro adds its own. */
	public static function types() {
		return (array) apply_filters( 'shopglut_checkout_types', array( 'text', 'textarea', 'email', 'tel', 'number', 'select', 'radio', 'checkbox', 'toggle', 'date', 'time', 'datetime-local', 'month', 'week', 'color', 'url', 'country', 'multiselect', 'hidden', 'checkboxes', 'heading', 'paragraph', 'image' ) );
	}

	/** Shipping address, account, notes and messages around the checkout. */
	private function store_options() {
		if ( $this->opt( 'force_shipping', false ) ) {
			add_filter( 'woocommerce_ship_to_different_address_checked', '__return_true', 20 );
			add_action( 'woocommerce_before_checkout_shipping_form', static function () {
				echo '<style>#ship-to-different-address{pointer-events:none}#ship-to-different-address input{display:none}</style>';
			} );
		}
		if ( $this->opt( 'force_account', false ) ) {
			add_filter( 'woocommerce_checkout_registration_required', '__return_true', 20 );
			// Without a sign-up form on the checkout, guests could not order at all.
			add_filter( 'woocommerce_checkout_registration_enabled', '__return_true', 20 );
		}
		if ( $this->opt( 'remove_notes', false ) ) {
			add_filter( 'woocommerce_enable_order_notes_field', '__return_false', 20 );
		}
		foreach ( array( 'message_before' => 'woocommerce_before_checkout_form', 'message_after' => 'woocommerce_after_checkout_form' ) as $key => $hook ) {
			$text = trim( (string) $this->opt( $key, '' ) );
			if ( '' !== $text ) {
				add_action( $hook, static function () use ( $text, $key ) {
					echo '<div class="shopglut-checkout-message ' . esc_attr( $key ) . '">' . wp_kses_post( wpautop( $text ) ) . '</div>';
				}, 'message_before' === $key ? 5 : 20 );
			}
		}
	}

	/**
	 * A general option.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	private function opt( $key, $default ) {
		return array_key_exists( $key, $this->options ) ? $this->options[ $key ] : $default;
	}

	/**
	 * Rows of a list, cleaned up.
	 *
	 * @param string $list billing_fields | shipping_fields | order_fields.
	 * @return array
	 */
	private function rows( $list ) {
		$rows = isset( $this->options[ $list ] ) && is_array( $this->options[ $list ] ) ? $this->options[ $list ] : array();
		$out  = array();
		foreach ( array_values( $rows ) as $i => $raw ) {
			$row = is_array( $raw ) ? self::clean_row( $raw, ( $i + 1 ) * 10 ) : null;
			// Two rows with one name would write over each other: the first one counts.
			if ( $row && ! isset( $out[ $row['name'] ] ) ) {
				$out[ $row['name'] ] = $row;
			}
		}
		return array_values( $out );
	}

	/**
	 * One saved row with every setting filled in, or null without a name.
	 *
	 * @param array $row      Saved row.
	 * @param int   $priority Position.
	 * @return array|null
	 */
	public static function clean_row( $row, $priority = 200 ) {
		$name = self::clean_name( $row['name'] ?? '' );
		if ( '' === $name ) {
			return null;
		}
		return (array) apply_filters( 'shopglut_checkout_row', array(
			'description'   => isset( $row['description'] ) ? (string) $row['description'] : '',
			'min'           => isset( $row['min'] ) ? trim( (string) $row['min'] ) : '',
			'max'           => isset( $row['max'] ) ? trim( (string) $row['max'] ) : '',
			'name'          => $name,
			'label'         => isset( $row['label'] ) ? (string) $row['label'] : '',
			'type'          => isset( $row['type'] ) ? sanitize_key( $row['type'] ) : 'text',
			'width'         => isset( $row['width'] ) && in_array( $row['width'], array( 'form-row-wide', 'form-row-first', 'form-row-last' ), true ) ? $row['width'] : 'form-row-wide',
			'placeholder'   => isset( $row['placeholder'] ) ? (string) $row['placeholder'] : '',
			'default'       => isset( $row['default'] ) ? (string) $row['default'] : '',
			'options'       => self::parse_options( isset( $row['options'] ) ? (string) $row['options'] : '' ),
			'required'      => ! empty( $row['required'] ),
			'enabled'       => ! isset( $row['enabled'] ) || ! empty( $row['enabled'] ),
			'show_in_order' => ! isset( $row['show_in_order'] ) || ! empty( $row['show_in_order'] ),
			'show_in_email' => ! isset( $row['show_in_email'] ) || ! empty( $row['show_in_email'] ),
			'show_customer' => ! isset( $row['show_customer'] ) || ! empty( $row['show_customer'] ),
			'validate'      => isset( $row['validate'] ) && in_array( $row['validate'], array( 'email', 'phone', 'postcode', 'digits', 'letters' ), true ) ? $row['validate'] : '',
			'class'         => isset( $row['class'] ) ? implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $row['class'] ) ) ) ) : '',
			'priority'      => $priority,
		), $row );
	}

	/** A field name as it is used on the checkout. */
	public static function clean_name( $name ) {
		return strtolower( preg_replace( '/[^A-Za-z0-9_]/', '', (string) $name ) );
	}

	/** The label of a row, made from its name when it has none. */
	public static function label_of( $row ) {
		return '' !== $row['label'] ? $row['label'] : ucwords( str_replace( '_', ' ', $row['name'] ) );
	}

	/**
	 * Gives every saved row a name of its own: one without a name gets it from its label, a second one with
	 * the same name gets a number. Both used to be dropped at the checkout without a word.
	 *
	 * @param array $data Settings about to be saved.
	 * @return array
	 */
	public static function name_rows( $data ) {
		$used = array();
		foreach ( array_keys( self::LISTS ) as $list ) {
			if ( empty( $data[ $list ] ) || ! is_array( $data[ $list ] ) ) {
				continue;
			}
			foreach ( $data[ $list ] as $i => $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$name = self::clean_name( $row['name'] ?? '' );
				if ( '' === $name ) {
					$name = trim( substr( self::clean_name( str_replace( '-', '_', sanitize_title( remove_accents( (string) ( $row['label'] ?? '' ) ) ) ) ), 0, 40 ), '_' );
					$name = '' !== $name ? $name : 'field';
				} elseif ( ! isset( $used[ $name ] ) ) {
					$used[ $name ] = true;
					continue;
				}
				$base = $name;
				for ( $n = 2; isset( $used[ $name ] ); $n++ ) {
					$name = $base . '_' . $n;
				}
				$used[ $name ]                = true;
				$data[ $list ][ $i ]['name'] = $name;
			}
		}
		return $data;
	}

	/**
	 * "value | Label" lines to an options array.
	 *
	 * @param string $text Lines.
	 * @return array value => label
	 */
	private static function parse_options( $text ) {
		$options = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			// "value | Label"; Pro reads a price as a third part.
			$parts                          = array_map( 'trim', explode( '|', $line, 3 ) );
			$options[ sanitize_text_field( $parts[0] ) ] = isset( $parts[1] ) && '' !== $parts[1] ? $parts[1] : $parts[0];
		}
		return $options;
	}

	/**
	 * Core field names WooCommerce knows for a group (so rows with these names edit instead of add).
	 *
	 * @param array  $fields Checkout fields.
	 * @param string $group  Group.
	 * @return array
	 */
	private static function core_names( $fields, $group ) {
		return isset( $fields[ $group ] ) ? array_keys( $fields[ $group ] ) : array();
	}

	/**
	 * Classic checkout fields.
	 *
	 * @param array $fields Checkout fields by group.
	 * @return array
	 */
	public function classic_fields( $fields ) {
		foreach ( self::LISTS as $list => $group ) {
			if ( ! isset( $fields[ $group ] ) ) {
				$fields[ $group ] = array();
			}
			$core = self::core_names( $fields, $group );
			$rows = $this->positions( $this->rows( $list ), $fields[ $group ] );
			foreach ( $rows as $row ) {
				$name = $row['name'];
				if ( in_array( $name, $core, true ) ) {
					if ( ! $row['enabled'] ) {
						unset( $fields[ $group ][ $name ] );
						continue;
					}
					$field = $fields[ $group ][ $name ];
					if ( $this->opt( 'enable_label_override', true ) && '' !== $row['label'] ) {
						$field['label'] = $row['label'];
					}
					if ( $this->opt( 'enable_placeholder_override', true ) && '' !== $row['placeholder'] ) {
						$field['placeholder'] = $row['placeholder'];
					}
					if ( $this->opt( 'enable_class_override', true ) ) {
						$classes        = array_diff( isset( $field['class'] ) ? (array) $field['class'] : array(), array( 'form-row-wide', 'form-row-first', 'form-row-last' ) );
						$field['class'] = array_values( array_filter( array_merge( array( $row['width'] ), $classes, explode( ' ', $row['class'] ) ) ) );
					}
					if ( $this->opt( 'enable_required_override', true ) ) {
						$field['required'] = $row['required'];
					}
					if ( $this->opt( 'enable_priority_override', true ) ) {
						$field['priority'] = $row['priority'];
					}
					$field = $this->core_extras( $field, $row );
					/**
					 * One of WooCommerce's own fields with the row's settings. Return null to leave it out.
					 *
					 * @param array $field Field.
					 * @param array $row   Row settings.
					 */
					$field = apply_filters( 'shopglut_checkout_core_field', $field, $row );
					if ( $field ) {
						$fields[ $group ][ $name ] = $field;
					} else {
						unset( $fields[ $group ][ $name ] );
					}
					continue;
				}
				if ( ! $row['enabled'] ) {
					continue;
				}
				$field = self::classic_field( $row );
				/**
				 * A new classic checkout field. Return null to leave it out.
				 *
				 * @param array  $field Field.
				 * @param array  $row   Row settings.
				 * @param string $group Group.
				 */
				$field = apply_filters( 'shopglut_checkout_classic_field', $field, $row, $group );
				if ( $field ) {
					/** Pro places a field in its own group, drawn elsewhere on the checkout. */
					$fields[ (string) apply_filters( 'shopglut_checkout_row_group', $group, $row ) ][ $name ] = $field;
				}
			}
		}
		if ( $this->opt( 'confirm_email', false ) && isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['sg_email_again'] = array(
				'type'     => 'email',
				'label'    => __( 'Confirm email address', 'shopglut' ),
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'validate' => array( 'email' ),
				'priority' => (int) ( $fields['billing']['billing_email']['priority'] ?? 110 ) + 1,
				'default'  => function_exists( 'WC' ) && WC()->customer ? WC()->customer->get_billing_email() : '',
			);
		}
		return $fields;
	}

	/**
	 * Positions of the rows among WooCommerce's fields. WooCommerce's fields in the list share out the places
	 * they already have, in the list's order. A new field goes right before the next WooCommerce field of the
	 * list, or after all fields when none follows.
	 *
	 * @param array $rows   Rows.
	 * @param array $fields Fields of the group.
	 * @return array Rows with their "priority".
	 */
	private function positions( $rows, $fields ) {
		$places = array();
		foreach ( $rows as $row ) {
			if ( isset( $fields[ $row['name'] ] ) ) {
				$places[ $row['name'] ] = (int) ( $fields[ $row['name'] ]['priority'] ?? 100 );
			}
		}
		if ( $this->opt( 'enable_priority_override', true ) ) {
			$sorted = array_values( $places );
			sort( $sorted );
			$places = $places ? array_combine( array_keys( $places ), $sorted ) : array();
		}
		$waiting = array();
		foreach ( $rows as $i => $row ) {
			if ( ! isset( $places[ $row['name'] ] ) ) {
				$rows[ $i ]['priority'] = 200 + $i;
				$waiting[]              = $i;
				continue;
			}
			$rows[ $i ]['priority'] = $places[ $row['name'] ];
			foreach ( $waiting as $n => $w ) {
				$rows[ $w ]['priority'] = $places[ $row['name'] ] - max( 1, min( 9, count( $waiting ) - $n ) );
			}
			$waiting = array();
		}
		return $rows;
	}

	/** Help text, default value, limits and the answer check on one of WooCommerce's own fields. */
	private function core_extras( $field, $row ) {
		if ( '' !== $row['description'] ) {
			$field['description'] = $row['description'];
		}
		if ( '' !== $row['default'] ) {
			$field['default'] = $row['default'];
		}
		if ( in_array( $field['type'] ?? 'text', array( 'text', 'textarea' ), true ) ) {
			foreach ( array( 'min', 'max' ) as $end ) {
				if ( ctype_digit( $row[ $end ] ) ) {
					$field['custom_attributes'][ $end . 'length' ] = $row[ $end ];
				}
			}
		}
		return $field;
	}

	/**
	 * WooCommerce's checkout script re-applies per-country labels, required flags, widths and order to the
	 * address fields in the browser. Fields the store has customised are taken out of that list, so the
	 * customised values stay.
	 *
	 * @param array $selectors key => "#billing_x_field, #shipping_x_field".
	 * @return array
	 */
	public function locale_selectors( $selectors ) {
		foreach ( array( 'billing_fields' => 'billing', 'shipping_fields' => 'shipping' ) as $list => $group ) {
			$rows = $this->rows( $list );
			if ( ! $rows ) {
				continue;
			}
			$countries = WC()->countries;
			$base      = $countries->get_address_fields( $countries->get_base_country(), $group . '_' );
			// Moving WooCommerce's fields around counts as a change to all that are listed.
			$listed = array_values( array_intersect( wp_list_pluck( $rows, 'name' ), array_keys( $base ) ) );
			$moved  = array_values( array_intersect( array_keys( $base ), $listed ) ) !== $listed;
			foreach ( $rows as $row ) {
				$key = substr( $row['name'], strlen( $group ) + 1 );
				if ( 0 !== strpos( $row['name'], $group . '_' ) || ! isset( $selectors[ $key ] ) ) {
					continue;
				}
				// A row that only repeats WooCommerce's settings keeps the per-country wording.
				if ( ! $moved && isset( $base[ $row['name'] ] ) && self::unchanged( $row, $base[ $row['name'] ] ) ) {
					continue;
				}
				$parts              = array_map( 'trim', explode( ',', $selectors[ $key ] ) );
				$parts              = array_diff( $parts, array( '#' . $row['name'] . '_field' ) );
				$selectors[ $key ] = implode( ', ', $parts );
				if ( '' === $selectors[ $key ] ) {
					unset( $selectors[ $key ] );
				}
			}
		}
		return $selectors;
	}

	/** Whether a row says nothing that WooCommerce does not say itself. */
	private static function unchanged( $row, $field ) {
		return $row['enabled']
			&& ( '' === $row['label'] || (string) ( $field['label'] ?? '' ) === $row['label'] )
			&& ( '' === $row['placeholder'] || (string) ( $field['placeholder'] ?? '' ) === $row['placeholder'] )
			&& (bool) ( $field['required'] ?? false ) === (bool) $row['required']
			&& in_array( $row['width'], (array) ( $field['class'] ?? array() ), true )
			&& '' === $row['class'];
	}

	/**
	 * A new field in woocommerce_form_field() format.
	 *
	 * @param array $row Row.
	 * @return array
	 */
	public static function classic_field( $row ) {
		$types = self::types();
		$field = array(
			'type'        => in_array( $row['type'], $types, true ) ? $row['type'] : 'text',
			'label'       => self::label_of( $row ),
			'placeholder' => $row['placeholder'],
			'required'    => $row['required'],
			'class'       => array_values( array_filter( array_merge( array( $row['width'] ), explode( ' ', $row['class'] ), array( 'shopglut-checkout-field' ) ) ) ),
			'priority'    => $row['priority'],
			'default'     => $row['default'],
		);
		if ( '' !== $row['description'] && 'paragraph' !== $field['type'] ) {
			$field['description'] = $row['description'];
		}
		if ( 'paragraph' === $field['type'] ) {
			$field['text']     = $row['description'];
			$field['required'] = false;
		}
		if ( 'heading' === $field['type'] ) {
			$field['required'] = false;
		}
		if ( 'hidden' === $field['type'] ) {
			$field['label']    = '';
			$field['required'] = false;
		}
		if ( 'country' === $field['type'] ) {
			// WooCommerce's country type also rewrites the State list of the address, so this is a plain list.
			$field['type']    = 'select';
			$field['options'] = array( '' => __( 'Select a country…', 'shopglut' ) ) + ( function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_countries() : array() );
		}
		if ( in_array( $field['type'], array( 'checkboxes', 'multiselect' ), true ) ) {
			$field['options'] = $row['options'];
		}
		if ( 'radio' === $field['type'] ) {
			// Themes tend to stack each button above its label.
			$field['class'][] = 'sg-radio';
			if ( ! has_action( 'wp_footer', array( __CLASS__, 'radio_css' ) ) ) {
				add_action( 'wp_footer', array( __CLASS__, 'radio_css' ) );
			}
		}
		if ( 'toggle' === $field['type'] ) {
			// A tick box that looks like a switch.
			$field['type']          = 'checkbox';
			$field['label_class']   = array( 'sg-toggle' );
			if ( ! has_action( 'wp_footer', array( __CLASS__, 'toggle_css' ) ) ) {
				add_action( 'wp_footer', array( __CLASS__, 'toggle_css' ) );
			}
		}
		if ( 'image' === $field['type'] ) {
			$field['image']    = esc_url_raw( $row['default'] );
			$field['default']  = '';
			$field['required'] = false;
		}
		$limits = array();
		foreach ( array( 'min', 'max' ) as $end ) {
			if ( '' === $row[ $end ] ) {
				continue;
			}
			if ( 'date' === $field['type'] ) {
				$day = self::day( $row[ $end ] );
				if ( $day ) {
					$limits[ $end ] = $day;
				}
			} elseif ( 'number' === $field['type'] && is_numeric( $row[ $end ] ) ) {
				$limits[ $end ] = $row[ $end ];
			} elseif ( in_array( $field['type'], array( 'text', 'textarea' ), true ) && ctype_digit( $row[ $end ] ) ) {
				$limits[ $end . 'length' ] = $row[ $end ];
			}
		}
		if ( $limits ) {
			$field['custom_attributes'] = $limits;
		}
		if ( in_array( $row['type'], array( 'select', 'radio' ), true ) ) {
			$field['options'] = $row['options'];
			if ( 'select' === $field['type'] && ! $row['required'] ) {
				$field['options'] = array( '' => __( 'Select an option…', 'shopglut' ) ) + $field['options'];
			}
		}
		if ( 'email' === $field['type'] ) {
			$field['validate'] = array( 'email' );
		}
		if ( 'tel' === $field['type'] ) {
			$field['validate'] = array( 'phone' );
		}
		return $field;
	}

	public static function radio_css() {
		echo '<style>.woocommerce form .form-row.sg-radio input.input-radio{display:inline-block;width:auto;margin:0 6px 8px 0;vertical-align:middle}.woocommerce form .form-row.sg-radio label.radio{display:inline-block!important;width:calc(100% - 32px);margin:0 0 8px;vertical-align:middle}.woocommerce form .form-row.sg-radio label.radio .optional{display:none}</style>';
	}

	public static function toggle_css() {
		echo '<style>.form-row .sg-toggle input[type=checkbox]{appearance:none;-webkit-appearance:none;display:inline-block!important;box-sizing:border-box;width:38px!important;min-width:38px;height:20px!important;padding:0;border:0;border-radius:99px;background:#c9ccd1;position:relative;vertical-align:middle;margin-right:8px;cursor:pointer}.form-row .sg-toggle input[type=checkbox]:checked{background:#16a34a}.form-row .sg-toggle input[type=checkbox]:before{content:"";position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:#fff;transition:left .15s;margin:0;transform:none;box-shadow:none}.form-row .sg-toggle input[type=checkbox]:checked:before{left:20px}</style>';
	}

	/** Attributes of a field's outer box: its position and its rules (Pro), which the checkout script reads there. */
	public static function box_attributes( $args ) {
		$out = ' data-priority="' . esc_attr( $args['priority'] ?? '' ) . '"';
		foreach ( (array) ( $args['custom_attributes'] ?? array() ) as $name => $value ) {
			if ( 0 === strpos( (string) $name, 'data-' ) ) {
				$out .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
			}
		}
		return $out;
	}

	/** A colour picker: WooCommerce has no field of this type. */
	public function color_field( $html, $key, $args, $value ) {
		$value = preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $value ) ? $value : (string) ( $args['default'] ?? '' );
		// A browser has no empty colour: until one is picked, nothing is sent.
		$name = preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ? 'name="' . esc_attr( $key ) . '"' : 'oninput="this.name=this.id"';
		return '<p class="form-row ' . esc_attr( implode( ' ', (array) $args['class'] ) ) . '" id="' . esc_attr( $key ) . '_field"' . self::box_attributes( $args ) . '><label for="' . esc_attr( $key ) . '">' . esc_html( $args['label'] ) . ( $args['required'] ? ' <abbr class="required" title="' . esc_attr__( 'required', 'shopglut' ) . '">*</abbr>' : '' ) . '</label><span class="woocommerce-input-wrapper"><input type="color" class="input-text" ' . $name . ' id="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" style="width:64px;height:40px;padding:4px"></span>'
			. ( empty( $args['description'] ) ? '' : '<span class="description" style="display:block">' . wp_kses_post( $args['description'] ) . '</span>' ) . '</p>';
	}

	/** A list where several choices can be picked. */
	public function multiselect( $html, $key, $args, $value ) {
		$have = is_array( $value ) ? $value : array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
		$out  = '<p class="form-row ' . esc_attr( implode( ' ', (array) $args['class'] ) ) . ( $args['required'] ? ' validate-required' : '' ) . '" id="' . esc_attr( $key ) . '_field"' . self::box_attributes( $args ) . '><label for="' . esc_attr( $key ) . '">' . esc_html( $args['label'] ) . ( $args['required'] ? ' <abbr class="required" title="' . esc_attr__( 'required', 'shopglut' ) . '">*</abbr>' : '' ) . '</label><span class="woocommerce-input-wrapper"><select multiple class="select" name="' . esc_attr( $key ) . '[]" id="' . esc_attr( $key ) . '">';
		foreach ( (array) $args['options'] as $option => $text ) {
			$out .= '<option value="' . esc_attr( $option ) . '"' . selected( in_array( (string) $option, $have, true ), true, false ) . '>' . esc_html( $text ) . '</option>';
		}
		$out .= '</select></span>';
		if ( ! empty( $args['description'] ) ) {
			$out .= '<span class="description" style="display:block">' . wp_kses_post( $args['description'] ) . '</span>';
		}
		return $out . '</p>';
	}

	/** A date written as 2026-12-01, or "+3" / "-1" days from today, as Y-m-d; '' otherwise. */
	public static function day( $value ) {
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return $value;
		}
		return preg_match( '/^[+-]?\d{1,4}$/', $value ) ? current_datetime()->modify( (int) $value . ' days' )->format( 'Y-m-d' ) : '';
	}

	/**
	 * What is wrong with a value of a new field, or ''.
	 *
	 * @param array $row   Row.
	 * @param mixed $value Typed value.
	 * @return string
	 */
	public static function check( $row, $value ) {
		$label = self::label_of( $row );
		if ( is_array( $value ) || '' === (string) $value ) {
			return '';
		}
		$value = (string) $value;
		$bad   = false;
		$rules = array(
			'digits'  => '/^\d+$/',
			'letters' => '/^[\p{L} .\'-]+$/u',
		);
		$rule  = $row['validate'] ?? '';
		if ( ( 'email' === $rule && ! is_email( $value ) )
			|| ( 'phone' === $rule && ! preg_match( '/^\+?[0-9 ()\-.]{5,20}$/', $value ) )
			|| ( 'postcode' === $rule && ! preg_match( '/^[A-Za-z0-9][A-Za-z0-9 \-]{1,11}$/', $value ) )
			|| ( isset( $rules[ $rule ] ) && ! preg_match( $rules[ $rule ], $value ) ) ) {
			/* translators: %s: field label. */
			return sprintf( __( '%s is not valid.', 'shopglut' ), $label );
		}
		if ( 'month' === $row['type'] ) {
			$bad = ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $value );
		} elseif ( 'week' === $row['type'] ) {
			$bad = ! preg_match( '/^\d{4}-W(0[1-9]|[1-4]\d|5[0-3])$/', $value );
		} elseif ( 'datetime-local' === $row['type'] ) {
			$bad = ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $value );
		} elseif ( 'color' === $row['type'] ) {
			$bad = ! preg_match( '/^#[0-9a-fA-F]{6}$/', $value );
		} elseif ( 'country' === $row['type'] ) {
			$bad = function_exists( 'WC' ) && ! isset( WC()->countries->get_countries()[ $value ] );
		} elseif ( 'number' === $row['type'] ) {
			$bad = ! is_numeric( $value ) || ( is_numeric( $row['min'] ) && $value < (float) $row['min'] ) || ( is_numeric( $row['max'] ) && $value > (float) $row['max'] );
		} elseif ( 'date' === $row['type'] ) {
			$from = self::day( $row['min'] );
			$to   = self::day( $row['max'] );
			$bad  = ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) || ( $from && $value < $from ) || ( $to && $value > $to );
		} elseif ( 'time' === $row['type'] ) {
			$bad = ! preg_match( '/^\d{2}:\d{2}(:\d{2})?$/', $value );
		} elseif ( 'url' === $row['type'] ) {
			$bad = ! wp_http_validate_url( $value ) && ! preg_match( '~^https?://[^\s]+\.[^\s]+$~i', $value );
		} elseif ( in_array( $row['type'], array( 'text', 'textarea' ), true ) ) {
			$length = function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
			$bad    = ( ctype_digit( $row['min'] ) && $length < (int) $row['min'] ) || ( ctype_digit( $row['max'] ) && $length > (int) $row['max'] );
		} elseif ( in_array( $row['type'], array( 'select', 'radio' ), true ) ) {
			$bad = ! isset( $row['options'][ $value ] );
		}
		/* translators: %s: field label. */
		return $bad ? sprintf( __( '%s is not valid.', 'shopglut' ), $label ) : '';
	}

	/**
	 * Check the new fields and the repeated email.
	 *
	 * @param array    $data   Posted data.
	 * @param WP_Error $errors Errors.
	 */
	public function validate( $data, $errors ) {
		foreach ( array_merge( $this->custom_rows(), $this->core_rows() ) as $item ) {
			$row = $item[1];
			if ( array_key_exists( $row['name'], $data ) && apply_filters( 'shopglut_checkout_field_active', true, $row ) ) {
				$message = self::check( $row, $data[ $row['name'] ] );
				if ( $message ) {
					$errors->add( $row['name'], esc_html( $message ) );
				}
			}
		}
		if ( $this->opt( 'confirm_email', false ) && array_key_exists( 'sg_email_again', $data ) && 0 !== strcasecmp( (string) $data['sg_email_again'], (string) ( $data['billing_email'] ?? '' ) ) ) {
			$errors->add( 'sg_email_again', esc_html__( 'The two email addresses do not match.', 'shopglut' ) );
		}
	}

	/** A heading or a paragraph: no input. */
	public function static_field( $html, $key, $args, $value ) {
		$classes = esc_attr( implode( ' ', (array) $args['class'] ) );
		if ( 'image' === $args['type'] ) {
			return empty( $args['image'] ) ? '' : '<p class="form-row ' . $classes . '" id="' . esc_attr( $key ) . '_field"' . self::box_attributes( $args ) . '><img src="' . esc_url( $args['image'] ) . '" alt="' . esc_attr( $args['label'] ) . '" style="max-width:100%;height:auto"></p>';
		}
		if ( 'heading' === $args['type'] ) {
			return '<h3 class="form-row ' . $classes . '" id="' . esc_attr( $key ) . '_field"' . self::box_attributes( $args ) . '>' . esc_html( $args['label'] ) . '</h3>';
		}
		return '<p class="form-row ' . $classes . '" id="' . esc_attr( $key ) . '_field"' . self::box_attributes( $args ) . '>' . wp_kses_post( $args['text'] ?? '' ) . '</p>';
	}

	/** Several tick boxes that post a list. */
	public function checkbox_group( $html, $key, $args, $value ) {
		$have = is_array( $value ) ? $value : array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
		$out  = '<p class="form-row ' . esc_attr( implode( ' ', (array) $args['class'] ) ) . ( $args['required'] ? ' validate-required' : '' ) . '" id="' . esc_attr( $key ) . '_field"' . self::box_attributes( $args ) . '><span style="display:block">' . esc_html( $args['label'] ) . ( $args['required'] ? ' <abbr class="required" title="' . esc_attr__( 'required', 'shopglut' ) . '">*</abbr>' : '' ) . '</span>';
		foreach ( (array) $args['options'] as $option => $text ) {
			$out .= '<label style="display:block"><input type="checkbox" name="' . esc_attr( $key ) . '[]" value="' . esc_attr( $option ) . '"' . checked( in_array( (string) $option, $have, true ), true, false ) . '> ' . esc_html( $text ) . '</label>';
		}
		if ( ! empty( $args['description'] ) ) {
			$out .= '<span class="description" style="display:block">' . wp_kses_post( $args['description'] ) . '</span>';
		}
		return $out . '</p>';
	}

	/** WooCommerce's own fields, by group. */
	const CORE = array(
		'billing'  => array( 'billing_first_name', 'billing_last_name', 'billing_company', 'billing_country', 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_state', 'billing_postcode', 'billing_phone', 'billing_email' ),
		'shipping' => array( 'shipping_first_name', 'shipping_last_name', 'shipping_company', 'shipping_country', 'shipping_address_1', 'shipping_address_2', 'shipping_city', 'shipping_state', 'shipping_postcode', 'shipping_phone' ),
		'order'    => array( 'order_comments' ),
	);

	/**
	 * New (non-core) rows of every list.
	 *
	 * @param bool $hidden Also the ones that are not on the checkout now.
	 * @return array List of array( group, row ).
	 */
	private function custom_rows( $hidden = false ) {
		$out = array();
		foreach ( self::LISTS as $list => $group ) {
			foreach ( $this->rows( $list ) as $row ) {
				if ( ( $row['enabled'] || $hidden ) && ! in_array( $row['name'], self::CORE[ $group ], true ) && ! isset( $out[ $row['name'] ] ) ) {
					$out[ $row['name'] ] = array( $group, $row );
				}
			}
		}
		return array_values( $out );
	}

	/** Rows that change one of WooCommerce's own fields, checked as text. */
	private function core_rows() {
		$out = array();
		foreach ( self::LISTS as $list => $group ) {
			foreach ( $this->rows( $list ) as $row ) {
				if ( $row['enabled'] && in_array( $row['name'], self::CORE[ $group ], true ) ) {
					$row['type'] = 'text';
					$out[]       = array( $group, $row );
				}
			}
		}
		return $out;
	}

	/**
	 * Save new fields on the order (classic checkout).
	 *
	 * @param WC_Order $order Order.
	 * @param array    $data  Posted checkout data.
	 * @return void
	 */
	public function save( $order, $data ) {
		$kept = array();
		foreach ( $this->custom_rows() as $item ) {
			$row  = $item[1];
			$name = $row['name'];
			if ( ! array_key_exists( $name, $data ) ) {
				continue;
			}
			$value = $data[ $name ];
			if ( ! apply_filters( 'shopglut_checkout_field_active', true, $row ) || in_array( $row['type'], array( 'heading', 'paragraph', 'image' ), true ) ) {
				continue;
			}
			if ( 'checkboxes' === $row['type'] || 'multiselect' === $row['type'] ) {
				// WooCommerce hands a multiple list over as "a, b".
				$value = is_array( $value ) ? $value : array_map( 'trim', explode( ',', (string) $value ) );
				$value = implode( ', ', array_intersect( array_map( 'strval', array_keys( $row['options'] ) ), array_map( 'sanitize_text_field', $value ) ) );
			} elseif ( 'url' === $row['type'] ) {
				$value = esc_url_raw( (string) $value, array( 'http', 'https' ) );
			} elseif ( 'checkbox' === $row['type'] || 'toggle' === $row['type'] ) {
				$value = $value ? '1' : '';
			} elseif ( 'textarea' === $row['type'] ) {
				$value = sanitize_textarea_field( (string) $value );
			} else {
				$value = sanitize_text_field( (string) $value );
			}
			/** What is kept on the order. Pro turns an upload token into its file address. */
			$value = apply_filters( 'shopglut_checkout_save_value', $value, $row );
			$order->update_meta_data( $name, $value );
			if ( '' !== $value ) {
				$kept[ $name ] = array( 'group' => $item[0], 'type' => $row['type'], 'label' => self::label_of( $row ), 'text' => self::readable( $value, $row ) );
			}
		}
		// The question as it was asked, so the shop can still read the answer after the field is changed or removed.
		if ( $kept ) {
			$order->update_meta_data( self::KEPT, $kept );
		}
	}

	/** Order meta: labels and readable answers of the fields the order was placed with. */
	const KEPT = '_shopglut_checkout_answers';

	/** A saved value as people read it. */
	private static function readable( $value, $row ) {
		$value = (string) $value;
		if ( 'checkbox' === $row['type'] || 'toggle' === $row['type'] ) {
			return $value ? __( 'Yes', 'shopglut' ) : __( 'No', 'shopglut' );
		}
		if ( 'country' === $row['type'] ) {
			return WC()->countries->get_countries()[ $value ] ?? $value;
		}
		if ( 'checkboxes' === $row['type'] || 'multiselect' === $row['type'] ) {
			return implode( ', ', array_map( static function ( $v ) use ( $row ) { return $row['options'][ $v ] ?? $v; }, array_map( 'trim', explode( ',', $value ) ) ) );
		}
		return $row['options'][ $value ] ?? $value;
	}

	/**
	 * Saved values of new fields for display.
	 *
	 * @param WC_Order    $order Order.
	 * @param string|null $group Only this group.
	 * @param string      $where admin | email | customer.
	 * @return array List of array( name, label, value ).
	 */
	private function values( $order, $group = null, $where = 'admin' ) {
		$out  = array();
		$seen = array();
		$flag = array( 'email' => 'show_in_email', 'customer' => 'show_customer' )[ $where ] ?? '';
		// The shop still sees the answers to a field that was taken off the checkout later.
		foreach ( $this->custom_rows( 'admin' === $where ) as $item ) {
			list( $g, $row ) = $item;
			$seen[ $row['name'] ] = true;
			// The shop always sees what was typed; "order & emails" hides it from customers and their emails.
			if ( ( $group && $g !== $group ) || ! $row['show_in_order'] || ( $flag && ! $row[ $flag ] ) ) {
				continue;
			}
			$value = $order->get_meta( $row['name'] );
			if ( '' === $value || null === $value ) {
				$value = $order->get_meta( '_' . $row['name'] );
			}
			if ( '' === $value || null === $value || is_array( $value ) ) {
				continue;
			}
			$out[] = array( $row['name'], self::label_of( $row ), self::readable( $value, $row ) );
		}
		$kept = 'admin' === $where ? $order->get_meta( self::KEPT ) : array();
		foreach ( is_array( $kept ) ? $kept : array() as $name => $one ) {
			if ( ! isset( $seen[ $name ] ) && ( ! $group || $group === $one['group'] ) ) {
				$out[] = array( $name, $one['label'], $one['text'] );
			}
		}
		return $out;
	}

	/**
	 * Print label: value lines.
	 *
	 * @param array $values List of array( name, label, value ).
	 * @return void
	 */
	private static function print_values( $values ) {
		foreach ( $values as $one ) {
			// Addresses of web pages and uploaded files are made into links; a long answer without spaces may break anywhere.
			echo '<p class="shopglut-checkout-field-value" style="overflow-wrap:anywhere"><strong>' . esc_html( $one[1] ) . ':</strong> ' . wp_kses_post( nl2br( make_clickable( esc_html( $one[2] ) ) ) ) . '</p>';
		}
	}

	/**
	 * Customer's order page and thank you page.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public function customer_details( $order ) {
		$values = $this->values( $order, null, 'customer' );
		if ( ! $values ) {
			return;
		}
		echo '<section class="woocommerce-additional-fields shopglut-checkout-fields"><h2>' . esc_html__( 'Additional information', 'shopglut' ) . '</h2>';
		self::print_values( $values );
		echo '</section>';
	}

	/**
	 * Inside a ShopGlut Thank You layout.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public function thankyou_layout_details( $order ) {
		$values = $this->values( $order, null, 'customer' );
		if ( ! $values ) {
			return;
		}
		echo '<div class="shopglut-checkout-fields" style="max-width:800px;margin:24px auto;padding:20px 24px;border:1px solid rgba(128,128,128,.3);border-radius:8px">';
		echo '<h3 style="margin:0 0 12px;font-size:18px">' . esc_html__( 'Additional information', 'shopglut' ) . '</h3>';
		self::print_values( $values );
		echo '</div>';
	}

	/**
	 * Emails.
	 *
	 * @param array    $fields        Fields.
	 * @param bool     $sent_to_admin Sent to admin.
	 * @param WC_Order $order         Order.
	 * @return array
	 */
	public function email_fields( $fields, $sent_to_admin, $order ) {
		if ( ! $order instanceof WC_Order ) {
			return $fields;
		}
		foreach ( $this->values( $order, null, $sent_to_admin ? 'admin' : 'email' ) as $one ) {
			$fields[ 'shopglut_' . $one[0] ] = array(
				'label' => $one[1],
				'value' => $one[2],
			);
		}
		return $fields;
	}

	/* ---------------- Block checkout ---------------- */

	/** Types the block checkout cannot show. */
	const NOT_IN_BLOCKS = array( 'heading', 'paragraph', 'hidden', 'checkboxes', 'multiselect', 'image', 'file' );

	/** Registered block fields: ID => row. */
	private $block_rows = array();

	/**
	 * Whether the checkout page shows WooCommerce's checkout block (a ShopGlut checkout design shows the classic one).
	 *
	 * @return bool
	 */
	public static function uses_block() {
		return class_exists( 'WC_Blocks_Utils' ) && WC_Blocks_Utils::has_block_in_page( wc_get_page_id( 'checkout' ), 'woocommerce/checkout' )
			&& ! ( shopglut_module_enabled( 'checkout-page' ) && shopglut_get_active_layout( 'checkout-page' ) );
	}

	/**
	 * Block checkout: register new fields as additional checkout fields.
	 *
	 * @return void
	 */
	public function register_block_fields() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		$locations = array(
			'billing'  => 'contact',
			'shipping' => 'address',
			'order'    => 'order',
		);
		// The block checkout has only text boxes for these, so the label says how to write the answer.
		$write = array( 'date' => '2026-12-31', 'time' => '14:30', 'datetime-local' => '2026-12-31T14:30', 'month' => '2026-12', 'week' => '2026-W52', 'color' => '#1a2b3c' );
		foreach ( $this->custom_rows() as $i => $item ) {
			list( $group, $row ) = $item;
			if ( in_array( $row['type'], self::NOT_IN_BLOCKS, true ) ) {
				continue;
			}
			$label = self::label_of( $row );
			$args  = array(
				'id'       => 'shopglut/' . str_replace( '_', '-', $row['name'] ),
				'label'    => isset( $write[ $row['type'] ] ) ? $label . ' (' . $write[ $row['type'] ] . ')' : $label,
				'location' => $locations[ $group ],
				'required' => $row['required'],
				// After WooCommerce's own fields, in the list's order.
				'index'    => 200 + $i,
			);
			if ( in_array( $row['type'], array( 'select', 'radio', 'country' ), true ) ) {
				$options = 'country' === $row['type'] ? WC()->countries->get_countries() : $row['options'];
				if ( ! $options ) {
					continue;
				}
				$args['type']    = 'select';
				$args['options'] = array();
				foreach ( $options as $value => $text ) {
					$args['options'][] = array(
						'value' => (string) $value,
						'label' => (string) $text,
					);
				}
			} elseif ( 'checkbox' === $row['type'] || 'toggle' === $row['type'] ) {
				$args['type'] = 'checkbox';
			} else {
				$args['type'] = 'text';
			}
			/**
			 * A new field of the block checkout. Return null to leave it out.
			 *
			 * @param array $args Field.
			 * @param array $row  Row settings.
			 */
			$args = apply_filters( 'shopglut_checkout_block_field', $args, $row );
			if ( ! $args ) {
				continue;
			}
			try {
				woocommerce_register_additional_checkout_field( $args );
			} catch ( Exception $e ) {
				// A field with the same ID is already registered: skip it.
				continue;
			}
			$this->block_rows[ $args['id'] ] = $row;
			if ( '' !== $row['default'] ) {
				add_filter( 'woocommerce_get_default_value_for_' . $args['id'], static function ( $value ) use ( $row ) {
					if ( null !== $value && '' !== $value ) {
						return $value;
					}
					return in_array( $row['type'], array( 'checkbox', 'toggle' ), true ) ? true : $row['default'];
				} );
			}
		}
	}

	/** The same checks as on the classic checkout. */
	public function validate_block_field( $errors, $key, $value ) {
		if ( ! isset( $this->block_rows[ $key ] ) || is_bool( $value ) ) {
			return;
		}
		$row     = $this->block_rows[ $key ];
		$message = self::check( $row, $value );
		if ( ! $message && 'email' === $row['type'] && '' !== (string) $value && ! is_email( (string) $value ) ) {
			/* translators: %s: field label. */
			$message = sprintf( __( '%s is not valid.', 'shopglut' ), self::label_of( $row ) );
		}
		/** What is wrong with an answer, or ''. Pro adds its own checks. */
		$message = apply_filters( 'shopglut_checkout_field_problem', $message, $row, $value );
		if ( $message ) {
			$errors->add( 'shopglut_checkout_field', $message );
		}
	}

	/** Where the answers of a block field are shown: the row's own switches. */
	public function show_block_field( $show, $field, $fields, $context ) {
		$row = $this->block_rows[ $field['id'] ?? '' ] ?? null;
		if ( ! $row || ! $show ) {
			return $show;
		}
		if ( ! $row['show_in_order'] ) {
			return false;
		}
		if ( 0 === strpos( (string) ( $context['caller'] ?? '' ), 'WC_Email' ) ) {
			return ! empty( $context['sent_to_admin'] ) || $row['show_in_email'];
		}
		return $row['show_customer'];
	}

	/**
	 * WooCommerce asks for block checkout fields on the My Account forms too, required ones included. These
	 * fields belong to the checkout; the row's own My Account setting (Pro) adds them there.
	 */
	public function account_block_fields() {
		if ( ! function_exists( '__internal_woocommerce_blocks_deregister_checkout_field' ) || ! is_account_page()
			|| ! ( is_wc_endpoint_url( 'edit-account' ) || is_wc_endpoint_url( 'edit-address' ) ) ) {
			return;
		}
		foreach ( array_keys( $this->block_rows ) as $id ) {
			__internal_woocommerce_blocks_deregister_checkout_field( $id );
		}
	}

	/** Whether this request is about the block checkout. */
	private static function block_request() {
		if ( function_exists( 'WC' ) && method_exists( WC(), 'is_store_api_request' ) && WC()->is_store_api_request() ) {
			return true;
		}
		return did_action( 'wp' ) && is_checkout() && ! is_wc_endpoint_url() && self::uses_block();
	}

	/** The address settings may have been read before the page was known. */
	public function fresh_locale() {
		if ( self::block_request() ) {
			WC()->countries->locale = array();
		}
	}

	/**
	 * Label, required and hidden changes to WooCommerce's address fields on the block checkout. It keeps one
	 * set of address fields for both addresses; the billing list comes first.
	 *
	 * @param array $locale Address settings by country.
	 * @return array
	 */
	public function block_locale( $locale ) {
		if ( ! self::block_request() ) {
			return $locale;
		}
		$rows = array();
		foreach ( array( 'shipping_fields' => 'shipping_', 'billing_fields' => 'billing_' ) as $list => $prefix ) {
			foreach ( $this->rows( $list ) as $row ) {
				$key = 0 === strpos( $row['name'], $prefix ) ? substr( $row['name'], strlen( $prefix ) ) : '';
				if ( in_array( $key, array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'phone' ), true ) ) {
					$rows[ $key ] = $row;
				}
			}
		}
		if ( ! $rows ) {
			return $locale;
		}
		$default = WC()->countries->get_default_address_fields();
		$base    = WC()->countries->get_base_country();
		$changes = array();
		foreach ( $rows as $key => $row ) {
			$now = ( $locale[ $base ][ $key ] ?? array() ) + ( $default[ $key ] ?? array() );
			if ( ! $row['enabled'] ) {
				$changes[ $key ] = array( 'hidden' => true, 'required' => false );
				continue;
			}
			if ( $this->opt( 'enable_label_override', true ) && '' !== $row['label'] && $row['label'] !== (string) ( $now['label'] ?? '' ) ) {
				$changes[ $key ]['label'] = $row['label'];
				/* translators: %s: field label. */
				$changes[ $key ]['optionalLabel'] = sprintf( __( '%s (optional)', 'shopglut' ), $row['label'] );
			}
			if ( $this->opt( 'enable_required_override', true ) && empty( $now['hidden'] ) && ( 'phone' === $key || (bool) ( $now['required'] ?? false ) !== $row['required'] ) ) {
				$changes[ $key ]['required'] = $row['required'];
			}
		}
		if ( $changes ) {
			foreach ( array_keys( WC()->countries->get_countries() ) as $country ) {
				foreach ( $changes as $key => $change ) {
					$locale[ $country ][ $key ] = $change + ( $locale[ $country ][ $key ] ?? array() );
				}
			}
		}
		return $locale;
	}

	public function answers_menu() {
		ShopGlut_Admin::add_tab( 'checkout-fields', __( 'Order answers', 'shopglut' ), 'edit_shop_orders', 'answers', array( $this, 'answers_screen' ) );
	}

	/** What customers typed into your own checkout fields, order by order. */
	public function answers_screen() {
		ShopGlut_Screen::open( __( 'Order answers', 'shopglut' ), __( 'What customers filled into your own checkout fields.', 'shopglut' ) );
		ShopGlut_Screen::card();
		ShopGlut_Lists::show(
			array(
				'module' => 'checkout-fields',
				'tab'    => 'answers',
				'type'   => 'orders',
				'head'   => array( __( 'Order', 'shopglut' ), __( 'Date', 'shopglut' ), __( 'Answers', 'shopglut' ) ),
				'row'    => function ( $order ) {
					ob_start();
					foreach ( array( 'billing', 'shipping', 'order' ) as $group ) {
						self::print_values( $this->values( $order, $group ) );
					}
					$answers = ob_get_clean();
					return array( ShopGlut_Lists::order_link( $order ), esc_html( wc_format_datetime( $order->get_date_created() ) ), $answers ? $answers : '—' );
				},
				'empty'  => __( 'No orders.', 'shopglut' ),
			)
		);
		ShopGlut_Screen::close();
	}
}
