<?php
/**
 * Custom Fields: the field types. Each type knows its settings, its input, how a value is cleaned and how it shows.
 *
 * Values are stored in the same shape Advanced Custom Fields uses (attachment IDs, Ymd dates, lists of values),
 * so values that plugin saved can be read as they are.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_Types class.
 */
class ShopGlut_Field_Types {

	/** @var array|null */
	private static $all = null;

	/** One setting of a type. */
	public static function setting( $key, $type, $label, $extra = array() ) {
		return array( 'key' => $key, 'type' => $type, 'label' => $label ) + $extra;
	}

	/** Groups of types in the picker. */
	public static function sections() {
		return array(
			'basic'    => __( 'Text and numbers', 'shopglut' ),
			'choice'   => __( 'Choices', 'shopglut' ),
			'date'     => __( 'Date, time and color', 'shopglut' ),
			'media'    => __( 'Files and links', 'shopglut' ),
			'relation' => __( 'Products, posts and people', 'shopglut' ),
			'layout'   => __( 'Layout', 'shopglut' ),
			'rows'     => __( 'Rows and reuse', 'shopglut' ),
		);
	}

	/**
	 * Every field type: id => label, section, settings, and optional callbacks input, sanitize, html, text, sample.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$all ) {
			return self::$all;
		}
		$s       = array( __CLASS__, 'setting' );
		$pre     = $s( 'prefix', 'text', __( 'Text before the value', 'shopglut' ) );
		$suf     = $s( 'suffix', 'text', __( 'Text after the value', 'shopglut' ), array( 'help' => __( 'For example: cm, kg, hours.', 'shopglut' ) ) );
		$ph      = $s( 'placeholder', 'text', __( 'Placeholder', 'shopglut' ) );
		$repeat  = $s( 'repeat', 'switch', __( 'Allow several values', 'shopglut' ) );
		$many    = $s( 'multiple', 'switch', __( 'Allow several choices', 'shopglut' ) );
		$choices = $s( 'choices', 'choices', __( 'Choices, one per line', 'shopglut' ), array( 'help' => __( 'Write "Label", or "value : Label" to set the saved value yourself.', 'shopglut' ) ) );
		$min     = $s( 'min', 'number', __( 'Lowest number', 'shopglut' ) );
		$max     = $s( 'max', 'number', __( 'Highest number', 'shopglut' ) );
		$step    = $s( 'step', 'number', __( 'Step', 'shopglut' ), array( 'help' => __( 'Empty: any number.', 'shopglut' ) ) );
		$size    = $s( 'size', 'select', __( 'Picture size on the site', 'shopglut' ), array( 'options' => array( 'thumbnail' => __( 'Small', 'shopglut' ), 'medium' => __( 'Medium', 'shopglut' ), 'large' => __( 'Large', 'shopglut' ), 'full' => __( 'Original', 'shopglut' ) ) ) );
		$date    = $s( 'format', 'text', __( 'Date format on the site', 'shopglut' ), array( 'help' => __( 'Empty: the format of your site. Example: d/m/Y', 'shopglut' ) ) );
		$show_as = $s( 'show_as', 'select', __( 'Show as', 'shopglut' ), array( 'options' => array( 'links' => __( 'Links', 'shopglut' ), 'cards' => __( 'Cards with picture', 'shopglut' ), 'text' => __( 'Names only', 'shopglut' ) ) ) );
		$link    = $s( 'link_text', 'text', __( 'Link text', 'shopglut' ), array( 'help' => __( 'Empty: the address itself.', 'shopglut' ) ) );

		$types = array(
			'text'     => array( __( 'Text', 'shopglut' ), 'basic', array( $ph, $pre, $suf, $s( 'maxlength', 'number', __( 'Most characters', 'shopglut' ) ), $repeat ) ),
			'textarea' => array( __( 'Text, several lines', 'shopglut' ), 'basic', array( $ph, $s( 'rows', 'number', __( 'Lines of the box', 'shopglut' ) ), $s( 'maxlength', 'number', __( 'Most characters', 'shopglut' ) ) ) ),
			'editor'   => array( __( 'Text editor', 'shopglut' ), 'basic', array() ),
			'number'   => array( __( 'Number', 'shopglut' ), 'basic', array( $ph, $pre, $suf, $min, $max, $step, $repeat ) ),
			'range'    => array( __( 'Slider', 'shopglut' ), 'basic', array( $pre, $suf, $min, $max, $step, $s( 'bar', 'switch', __( 'Show as a bar on the site', 'shopglut' ) ) ) ),
			'email'    => array( __( 'Email', 'shopglut' ), 'basic', array( $ph, $repeat ) ),
			'phone'    => array( __( 'Phone', 'shopglut' ), 'basic', array( $ph, $repeat ) ),
			'url'      => array( __( 'Web address', 'shopglut' ), 'basic', array( $ph, $link, $repeat ) ),
			'select'   => array( __( 'Dropdown', 'shopglut' ), 'choice', array( $choices, $many ) ),
			'checkbox' => array( __( 'Checkboxes', 'shopglut' ), 'choice', array( $choices ) ),
			'radio'    => array( __( 'Radio buttons', 'shopglut' ), 'choice', array( $choices ) ),
			'buttons'  => array( __( 'Button group', 'shopglut' ), 'choice', array( $choices ) ),
			'switch'   => array( __( 'Yes / No', 'shopglut' ), 'choice', array( $s( 'on_text', 'text', __( 'Text for Yes', 'shopglut' ) ), $s( 'off_text', 'text', __( 'Text for No', 'shopglut' ), array( 'help' => __( 'Empty: nothing shows when the answer is No.', 'shopglut' ) ) ) ) ),
			'date'     => array( __( 'Date', 'shopglut' ), 'date', array( $date, $repeat ) ),
			'datetime' => array( __( 'Date and time', 'shopglut' ), 'date', array( $date ) ),
			'time'     => array( __( 'Time', 'shopglut' ), 'date', array( $date ) ),
			'color'    => array( __( 'Color', 'shopglut' ), 'date', array( $s( 'code', 'switch', __( 'Show the color code beside the color', 'shopglut' ) ) ) ),
			'link'     => array( __( 'Link with text', 'shopglut' ), 'media', array( $repeat ) ),
			'image'    => array( __( 'Picture', 'shopglut' ), 'media', array( $size ) ),
			'gallery'  => array( __( 'Gallery', 'shopglut' ), 'media', array( $size, $s( 'max', 'number', __( 'Most pictures', 'shopglut' ) ) ) ),
			'file'     => array( __( 'File', 'shopglut' ), 'media', array( $link, $repeat ) ),
			'embed'    => array( __( 'Video or embed', 'shopglut' ), 'media', array( $ph ) ),
			'product'  => array( __( 'Products', 'shopglut' ), 'relation', array( $many, $show_as ) ),
			'post'     => array( __( 'Posts or pages', 'shopglut' ), 'relation', array( $s( 'post_types', 'post_types', __( 'Post types', 'shopglut' ) ), $many, $show_as ) ),
			'term'     => array( __( 'Categories, tags or brands', 'shopglut' ), 'relation', array( $s( 'taxonomy', 'taxonomy', __( 'Taken from', 'shopglut' ) ), $many ) ),
			'user'     => array( __( 'User', 'shopglut' ), 'relation', array( $many ) ),
			'tab'      => array( __( 'Tab', 'shopglut' ), 'layout', array() ),
			'accordion' => array( __( 'Accordion', 'shopglut' ), 'layout', array( $s( 'open', 'switch', __( 'Open at the start', 'shopglut' ) ) ) ),
			'message'  => array( __( 'Message', 'shopglut' ), 'layout', array( $s( 'message', 'html', __( 'Message for the person filling in the fields', 'shopglut' ) ) ) ),
			'group'    => array( __( 'Group of fields', 'shopglut' ), 'layout', array( $s( 'sub', 'sub', __( 'Fields in this group', 'shopglut' ) ) ) ),
		);
		foreach ( $types as $id => $type ) {
			$types[ $id ] = array( 'label' => $type[0], 'section' => $type[1], 'settings' => $type[2] );
		}
		/**
		 * Field types. ShopGlut Pro adds repeater, flexible and clone.
		 *
		 * @param array $types id => label, section, settings, and optional callbacks input, sanitize, html, text, sample.
		 */
		self::$all = (array) apply_filters( 'shopglut_field_types', $types );
		return self::$all;
	}

	/** Types of ShopGlut Pro, for the picker of a store without it. */
	public static function pro_types() {
		return array_diff_key(
			array(
				'repeater' => __( 'Repeater (rows of fields)', 'shopglut' ),
				'flexible' => __( 'Flexible content', 'shopglut' ),
				'clone'    => __( 'Reuse another group', 'shopglut' ),
			),
			self::all()
		);
	}

	/** Settings every field with a value has. */
	public static function common() {
		$s = array( __CLASS__, 'setting' );
		/**
		 * Settings every field with a value has. A "when" key names the kinds of group it is for.
		 *
		 * @param array $settings Settings.
		 */
		return (array) apply_filters(
			'shopglut_field_common_settings',
			array(
				$s( 'help', 'text', __( 'Help text under the field', 'shopglut' ) ),
				$s( 'default', 'text', __( 'Value to start with', 'shopglut' ), array( 'help' => __( 'Used until something is saved. For several choices, separate the values with commas.', 'shopglut' ) ) ),
				$s( 'width', 'select', __( 'Width while editing', 'shopglut' ), array( 'options' => array( '100' => '100%', '75' => '75%', '66' => '66%', '50' => '50%', '33' => '33%', '25' => '25%' ) ) ),
				$s( 'required', 'switch', __( 'Must be filled in', 'shopglut' ) ),
				$s( 'show', 'select', __( 'On the site', 'shopglut' ), array( 'options' => array( 'yes' => __( 'Show with the group', 'shopglut' ), 'manual' => __( 'Only where I put its shortcode or block', 'shopglut' ), 'no' => __( 'Never show (private)', 'shopglut' ) ) ) ),
				$s( 'icon', 'icon', __( 'Icon', 'shopglut' ), array( 'help' => __( 'For the icon list and badge looks.', 'shopglut' ) ) ),
				$s( 'nolabel', 'switch', __( 'Hide the label on the site', 'shopglut' ) ),
				$s( 'column', 'switch', __( 'Show as a column in the admin list', 'shopglut' ) ),
			)
		);
	}

	/** Whether a type only arranges other fields and holds no value. */
	public static function is_layout( $type ) {
		return in_array( $type, array( 'tab', 'accordion', 'message' ), true );
	}

	/** Whether the value is a list. */
	public static function is_multi( $field ) {
		return in_array( $field['type'], array( 'checkbox', 'gallery' ), true ) || ! empty( $field['multiple'] ) || self::repeats( $field );
	}

	/** Whether one input can be added several times. */
	public static function repeats( $field ) {
		return ! empty( $field['repeat'] ) && in_array( $field['type'], array( 'text', 'number', 'email', 'phone', 'url', 'date', 'link', 'file' ), true );
	}

	/** The icons of the icon list and badges: id => label, path. */
	public static function icons() {
		return array(
			'check'   => array( __( 'Check mark', 'shopglut' ), 'M5 12.5l4.5 4.5L19 7.5' ),
			'leaf'    => array( __( 'Leaf', 'shopglut' ), 'M5 19c0-9 5-14 15-14 0 10-5 14-12 14M5 21c1-6 4-9 8-11' ),
			'drop'    => array( __( 'Drop', 'shopglut' ), 'M12 3c4 5 6 8 6 11a6 6 0 0 1-12 0c0-3 2-6 6-11z' ),
			'sun'     => array( __( 'Sun', 'shopglut' ), 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2' ),
			'flame'   => array( __( 'Flame', 'shopglut' ), 'M12 3c1 4 6 6 6 11a6 6 0 0 1-12 0c0-2 1-4 2-5 1 2 2 2 3 2 0-3-1-5 1-8z' ),
			'shield'  => array( __( 'Shield', 'shopglut' ), 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z' ),
			'truck'   => array( __( 'Truck', 'shopglut' ), 'M2 6h12v10H2zM14 10h4l4 3v3h-8M7 16a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM17 16a2 2 0 1 0 0 4 2 2 0 0 0 0-4z' ),
			'box'     => array( __( 'Box', 'shopglut' ), 'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10' ),
			'ruler'   => array( __( 'Ruler', 'shopglut' ), 'M3 8h18v8H3zM7 8v3M11 8v4M15 8v3M19 8v4' ),
			'weight'  => array( __( 'Weight', 'shopglut' ), 'M6 8h12l2 13H4zM12 3a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z' ),
			'clock'   => array( __( 'Clock', 'shopglut' ), 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3 3' ),
			'star'    => array( __( 'Star', 'shopglut' ), 'M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z' ),
			'heart'   => array( __( 'Heart', 'shopglut' ), 'M12 20C5 15 3 11.5 3 8.5A4.5 4.5 0 0 1 12 6.5a4.5 4.5 0 0 1 9 2c0 3-2 6.5-9 11.5z' ),
			'battery' => array( __( 'Battery', 'shopglut' ), 'M2 8h17v8H2zM22 11v2M5 11v2M9 11v2M13 11v2' ),
			'plug'    => array( __( 'Plug', 'shopglut' ), 'M8 3v5M16 3v5M5 8h14v3a7 7 0 0 1-14 0zM12 18v3' ),
			'recycle' => array( __( 'Recycle', 'shopglut' ), 'M4 12a8 8 0 0 1 14-5l2 2M20 5v4h-4M20 12a8 8 0 0 1-14 5l-2-2M4 19v-4h4' ),
			'tag'     => array( __( 'Tag', 'shopglut' ), 'M3 3h8l10 10-8 8L3 11zM7.5 7.5h.01' ),
			'globe'   => array( __( 'Globe', 'shopglut' ), 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18' ),
			'book'    => array( __( 'Book', 'shopglut' ), 'M4 4h6a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H4zM20 4h-6a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h6z' ),
			'file'    => array( __( 'File', 'shopglut' ), 'M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6' ),
			'info'    => array( __( 'Info', 'shopglut' ), 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 11v5M12 8h.01' ),
		);
	}

	/** An icon as SVG. */
	public static function icon( $id ) {
		$icons = self::icons();
		$path  = $icons[ $id ][1] ?? '';
		return $path ? '<svg class="sgcf-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( $path ) . '"/></svg>' : '';
	}

	/* ---------------------------------------------------------------------
	 * Field definitions
	 * ------------------------------------------------------------------- */

	/** A new field ID. */
	public static function new_id() {
		return 'f' . strtolower( wp_generate_password( 9, false ) );
	}

	/** A saved name (meta key): letters, numbers, _ and -, never starting with "_" (those are private in WordPress). */
	public static function clean_name( $name ) {
		$name = ltrim( (string) preg_replace( '/[^A-Za-z0-9_\-]+/', '_', trim( remove_accents( (string) $name ) ) ), '_' );
		$name = rtrim( substr( $name, 0, 80 ), '_' );
		// WooCommerce keeps its sales counter under this public key.
		return 'total_sales' === $name ? 'total_sales_field' : $name;
	}

	/** Choices from lines or from a list: array of array( value, label ). */
	public static function clean_choices( $raw ) {
		$out = array();
		if ( is_string( $raw ) ) {
			$raw = preg_split( '/\R/', $raw );
		}
		foreach ( array_slice( (array) $raw, 0, 500 ) as $line ) {
			if ( is_array( $line ) ) {
				list( $value, $label ) = array_pad( array_values( $line ), 2, '' );
			} else {
				$parts = explode( ' : ', (string) $line, 2 );
				$value = $parts[0];
				$label = $parts[1] ?? $parts[0];
			}
			$value = sanitize_text_field( (string) $value );
			$label = sanitize_text_field( (string) $label );
			if ( '' !== $value ) {
				$out[ $value ] = array( $value, '' === $label ? $value : $label );
			}
		}
		return array_values( $out );
	}

	/** Conditions: OR list of AND lists of field, op, value. */
	public static function clean_conditions( $raw ) {
		$out = array();
		foreach ( array_slice( (array) $raw, 0, 20 ) as $any ) {
			$all = array();
			foreach ( array_slice( (array) $any, 0, 20 ) as $rule ) {
				$rule = (array) $rule;
				$id   = self::clean_id( $rule['field'] ?? '' );
				$op   = (string) ( $rule['op'] ?? '==' );
				if ( $id ) {
					$all[] = array( 'field' => $id, 'op' => in_array( $op, array( '==', '!=', 'contains', '>', '<', 'empty', 'filled' ), true ) ? $op : '==', 'value' => sanitize_text_field( (string) ( $rule['value'] ?? '' ) ) );
				}
			}
			if ( $all ) {
				$out[] = $all;
			}
		}
		return $out;
	}

	/** A field ID. */
	public static function clean_id( $id ) {
		return substr( (string) preg_replace( '/[^A-Za-z0-9_\-]/', '', is_scalar( $id ) ? (string) $id : '' ), 0, 80 );
	}

	/**
	 * Clean one setting value.
	 *
	 * @param array $setting Setting.
	 * @param mixed $value   Raw value.
	 * @param int   $depth   Nesting depth.
	 * @return mixed
	 */
	private static function clean_setting( $setting, $value, $depth ) {
		$scalar = is_scalar( $value ) ? (string) $value : '';
		switch ( $setting['type'] ) {
			case 'switch':
				return ! empty( $value ) && 'false' !== $value ? 1 : 0;
			case 'number':
				return is_numeric( $scalar ) ? $scalar + 0 : '';
			case 'select':
				return isset( $setting['options'][ $scalar ] ) ? $scalar : (string) key( $setting['options'] );
			case 'icon':
				return isset( self::icons()[ $scalar ] ) ? $scalar : '';
			case 'html':
				return wp_kses_post( $scalar );
			case 'textarea':
				return sanitize_textarea_field( $scalar );
			case 'choices':
				return self::clean_choices( $value );
			case 'taxonomy':
			case 'key':
				return sanitize_key( $scalar );
			case 'post_types':
			case 'roles':
				return array_values( array_unique( array_filter( array_map( 'sanitize_key', array_filter( (array) $value, 'is_scalar' ) ) ) ) );
			case 'sub':
				return self::clean_fields( $value, $depth + 1 );
			case 'layouts':
				$out = array();
				foreach ( array_slice( (array) $value, 0, 50 ) as $layout ) {
					$layout = (array) $layout;
					$label  = sanitize_text_field( (string) ( $layout['label'] ?? '' ) );
					$name   = self::clean_name( '' !== (string) ( $layout['name'] ?? '' ) ? $layout['name'] : strtolower( $label ) );
					if ( '' === $name ) {
						$name = 'layout_' . ( count( $out ) + 1 );
					}
					$out[] = array( 'id' => self::clean_id( $layout['id'] ?? '' ) ? self::clean_id( $layout['id'] ) : self::new_id(), 'label' => '' === $label ? $name : $label, 'name' => $name, 'sub' => self::clean_fields( $layout['sub'] ?? array(), $depth + 1 ) );
				}
				return $out;
		}
		return sanitize_text_field( $scalar );
	}

	/**
	 * Clean a list of field definitions. A type that is not known now (ShopGlut Pro is off) keeps its settings.
	 *
	 * @param mixed $raw   Raw list.
	 * @param int   $depth Nesting depth.
	 * @return array
	 */
	public static function clean_fields( $raw, $depth = 0 ) {
		$out   = array();
		$names = array();
		$ids   = array();
		if ( $depth > 5 ) {
			return $out;
		}
		$types = self::all();
		foreach ( array_slice( array_values( (array) $raw ), 0, 300 ) as $item ) {
			if ( ! is_array( $item ) || empty( $item['type'] ) ) {
				continue;
			}
			$type  = sanitize_key( (string) $item['type'] );
			$label = sanitize_text_field( (string) ( $item['label'] ?? '' ) );
			$id    = self::clean_id( $item['id'] ?? '' );
			while ( '' === $id || isset( $ids[ $id ] ) ) {
				$id = self::new_id();
			}
			$ids[ $id ] = 1;
			$name       = self::is_layout( $type ) ? '' : self::clean_name( '' !== (string) ( $item['name'] ?? '' ) ? $item['name'] : strtolower( $label ) );
			if ( '' === $name && ! self::is_layout( $type ) ) {
				$name = 'field_' . $id;
			}
			if ( '' !== $name ) {
				$base = $name;
				for ( $i = 2; isset( $names[ $name ] ); $i++ ) {
					$name = $base . '_' . $i;
				}
				$names[ $name ] = 1;
			}
			$known = array();
			foreach ( array_merge( $types[ $type ]['settings'] ?? array(), self::common() ) as $setting ) {
				$known[ $setting['key'] ] = $setting;
			}
			$field = array( 'id' => $id, 'type' => $type, 'label' => $label, 'name' => $name );
			foreach ( $item as $key => $value ) {
				$key = sanitize_key( $key );
				if ( isset( $field[ $key ] ) || '' === $key || 'conditions' === $key ) {
					continue;
				}
				if ( isset( $known[ $key ] ) ) {
					$value = self::clean_setting( $known[ $key ], $value, $depth );
				} elseif ( 'sub' === $key || 'layouts' === $key ) {
					$value = self::clean_setting( array( 'type' => $key ), $value, $depth );
				} else {
					$value = map_deep( $value, 'sanitize_text_field' );
				}
				// Empty settings are not stored.
				if ( '' !== $value && array() !== $value && 0 !== $value || ( 0 === $value && 'number' === ( $known[ $key ]['type'] ?? '' ) ) ) {
					$field[ $key ] = $value;
				}
			}
			$conditions = self::clean_conditions( $item['conditions'] ?? array() );
			if ( $conditions && ! in_array( $type, array( 'tab', 'accordion' ), true ) ) {
				$field['conditions'] = $conditions;
			}
			$out[] = $field;
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Values
	 * ------------------------------------------------------------------- */

	/** Whether a value counts as "nothing". A No answer, 0 and "0" are values. */
	public static function is_empty( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				if ( ! self::is_empty( $item ) ) {
					return false;
				}
			}
			return true;
		}
		return null === $value || false === $value || '' === trim( (string) $value );
	}

	/** Allowed values of a choice field: value => label. */
	public static function choices( $field ) {
		$out = array();
		foreach ( (array) ( $field['choices'] ?? array() ) as $choice ) {
			$out[ (string) $choice[0] ] = (string) $choice[1];
		}
		return $out;
	}

	/** A date text in any common form as a DateTime in UTC, or null. */
	public static function date( $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $value || '0' === $value || 0 === strpos( $value, '0000' ) ) {
			return null;
		}
		// Meta Box and Pods can store a time stamp; eight digits are Ymd.
		if ( ctype_digit( $value ) && strlen( $value ) >= 9 ) {
			$value = '@' . $value;
		}
		$date = date_create( $value, new DateTimeZone( 'UTC' ) );
		return $date ? $date : null;
	}

	/** Value of a date field as its input wants it. */
	private static function input_date( $type, $value ) {
		$date = self::date( $value );
		return $date ? $date->format( 'date' === $type ? 'Y-m-d' : ( 'time' === $type ? 'H:i' : 'Y-m-d\TH:i' ) ) : '';
	}

	/**
	 * Clean a value that was typed, posted, imported or sent to the REST API.
	 *
	 * @param array $field Field.
	 * @param mixed $value Raw value (unslashed).
	 * @param mixed $old   Value saved now, so parts that were not sent are kept.
	 * @return mixed
	 */
	public static function sanitize( $field, $value, $old = null ) {
		$type = self::all()[ $field['type'] ] ?? null;
		if ( ! $type ) {
			return $old;
		}
		if ( isset( $type['sanitize'] ) ) {
			return call_user_func( $type['sanitize'], $field, $value, $old );
		}
		if ( 'group' === $field['type'] ) {
			return self::sanitize_row( $field['sub'] ?? array(), $value, is_array( $old ) ? $old : array() );
		}
		if ( self::is_multi( $field ) ) {
			if ( ! is_array( $value ) || ( 'link' === $field['type'] && isset( $value['url'] ) ) ) {
				$value = is_scalar( $value ) && in_array( $field['type'], array( 'gallery', 'post', 'product', 'term', 'user', 'file' ), true ) ? explode( ',', (string) $value ) : array( $value );
			}
			$out = array();
			foreach ( array_slice( $value, 0, 500 ) as $item ) {
				$item = self::sanitize_one( $field, $item );
				if ( ! self::is_empty( $item ) && ! in_array( $item, $out, true ) ) {
					$out[] = $item;
				}
			}
			if ( 'gallery' === $field['type'] && ! empty( $field['max'] ) ) {
				$out = array_slice( $out, 0, (int) $field['max'] );
			}
			return $out;
		}
		if ( is_array( $value ) && 'link' !== $field['type'] ) {
			$value = reset( $value );
		}
		return self::sanitize_one( $field, $value );
	}

	/** Clean the values of a set of sub-fields, keyed by name. Raw values may be keyed by ID (form) or name (API). */
	public static function sanitize_row( $fields, $raw, $old = array() ) {
		$out = array();
		$raw = is_array( $raw ) ? $raw : array();
		foreach ( $fields as $field ) {
			if ( self::is_layout( $field['type'] ) ) {
				continue;
			}
			$name = $field['name'];
			$key  = array_key_exists( $field['id'], $raw ) ? $field['id'] : $name;
			if ( array_key_exists( $key, $raw ) ) {
				$out[ $name ] = self::sanitize( $field, $raw[ $key ], $old[ $name ] ?? null );
			} elseif ( array_key_exists( $name, $old ) ) {
				$out[ $name ] = $old[ $name ];
			}
		}
		return $out;
	}

	/** Clean a single value. */
	private static function sanitize_one( $field, $value ) {
		if ( 'link' === $field['type'] ) {
			$value = is_array( $value ) ? $value : array( 'url' => $value );
			$url   = esc_url_raw( trim( (string) ( $value['url'] ?? '' ) ) );
			return '' === $url ? '' : array( 'title' => sanitize_text_field( (string) ( $value['title'] ?? '' ) ), 'url' => $url, 'target' => empty( $value['target'] ) ? '' : '_blank' );
		}
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		switch ( $field['type'] ) {
			case 'textarea':
				$value = sanitize_textarea_field( $value );
				break;
			case 'editor':
				return wp_kses_post( $value );
			case 'number':
			case 'range':
				$value = str_replace( ' ', '', $value );
				return is_numeric( $value ) ? $value : '';
			case 'email':
				return sanitize_email( $value );
			case 'phone':
				return trim( (string) preg_replace( '/[^0-9+()\-.\/ x#*]/', '', $value ) );
			case 'url':
			case 'embed':
				return esc_url_raw( $value, array( 'http', 'https' ) );
			case 'select':
			case 'checkbox':
			case 'radio':
			case 'buttons':
				$choices = self::choices( $field );
				if ( isset( $choices[ $value ] ) ) {
					return $value;
				}
				// An import may hold the label.
				$found = array_search( $value, $choices, true );
				return false === $found ? '' : (string) $found;
			case 'switch':
				return in_array( strtolower( $value ), array( '', '0', 'no', 'false', 'off' ), true ) ? '0' : '1';
			case 'date':
			case 'datetime':
			case 'time':
				$date = self::date( $value );
				return $date ? $date->format( 'date' === $field['type'] ? 'Ymd' : ( 'time' === $field['type'] ? 'H:i:s' : 'Y-m-d H:i:s' ) ) : '';
			case 'color':
				return (string) sanitize_hex_color( $value );
			case 'image':
			case 'gallery':
			case 'file':
				$id = ctype_digit( $value ) ? (int) $value : ( $value ? attachment_url_to_postid( $value ) : 0 );
				return $id && 'attachment' === get_post_type( $id ) && ( 'file' === $field['type'] || wp_attachment_is_image( $id ) ) ? $id : '';
			case 'product':
			case 'post':
				$id   = absint( $value );
				$type = $id ? get_post_type( $id ) : '';
				return $type && in_array( $type, self::post_types( $field ), true ) ? $id : '';
			case 'term':
				$term = get_term( absint( $value ), (string) ( $field['taxonomy'] ?? 'product_cat' ) );
				return $term instanceof WP_Term ? $term->term_id : '';
			case 'user':
				return get_userdata( absint( $value ) ) ? absint( $value ) : '';
			default:
				$value = sanitize_text_field( $value );
		}
		return ! empty( $field['maxlength'] ) ? mb_substr( $value, 0, (int) $field['maxlength'] ) : $value;
	}

	/** Post types a posts or products field can hold. */
	public static function post_types( $field ) {
		if ( 'product' === $field['type'] ) {
			return array( 'product' );
		}
		$types = array_filter( (array) ( $field['post_types'] ?? array() ), 'post_type_exists' );
		return $types ? array_values( $types ) : array( 'post', 'page' );
	}

	/**
	 * What is wrong with a cleaned value, or ''.
	 *
	 * @param array $field Field.
	 * @param mixed $value Cleaned value.
	 * @param mixed $raw   What was typed.
	 * @return string
	 */
	public static function problem( $field, $value, $raw = null ) {
		$label = '' !== $field['label'] ? $field['label'] : $field['name'];
		if ( self::is_empty( $value ) || ( 'switch' === $field['type'] && ! $value ) ) {
			if ( ! empty( $field['required'] ) ) {
				/* translators: %s: field label. */
				return sprintf( __( '%s must be filled in.', 'shopglut' ), $label );
			}
			if ( ! self::is_empty( $raw ) && in_array( $field['type'], array( 'email', 'url', 'number', 'range', 'date', 'datetime', 'time', 'color', 'embed' ), true ) ) {
				/* translators: %s: field label. */
				return sprintf( __( '%s was not saved: the value is not valid.', 'shopglut' ), $label );
			}
			return '';
		}
		if ( in_array( $field['type'], array( 'number', 'range' ), true ) ) {
			foreach ( (array) $value as $number ) {
				if ( isset( $field['min'] ) && is_numeric( $field['min'] ) && $number < $field['min'] ) {
					/* translators: 1: field label, 2: number. */
					return sprintf( __( '%1$s must be %2$s or more.', 'shopglut' ), $label, $field['min'] );
				}
				if ( isset( $field['max'] ) && is_numeric( $field['max'] ) && $number > $field['max'] ) {
					/* translators: 1: field label, 2: number. */
					return sprintf( __( '%1$s must be %2$s or less.', 'shopglut' ), $label, $field['max'] );
				}
			}
		}
		return '';
	}

	/** The value a field starts with. */
	public static function default_value( $field ) {
		$default = (string) ( $field['default'] ?? '' );
		if ( '' === $default || 'group' === $field['type'] ) {
			return self::is_multi( $field ) || 'group' === $field['type'] ? array() : '';
		}
		return self::sanitize( $field, self::is_multi( $field ) ? array_map( 'trim', explode( ',', $default ) ) : $default );
	}

	/**
	 * Whether a field's conditions hold.
	 *
	 * @param array $field  Field.
	 * @param array $values field ID => value of the fields around it.
	 * @return bool
	 */
	public static function condition_met( $field, $values ) {
		if ( empty( $field['conditions'] ) ) {
			return true;
		}
		foreach ( $field['conditions'] as $all ) {
			$ok = true;
			foreach ( $all as $rule ) {
				$value = $values[ $rule['field'] ] ?? '';
				$list  = array_map( 'strval', array_filter( is_array( $value ) ? $value : array( $value ), 'is_scalar' ) );
				$first = (string) ( $list[0] ?? '' );
				$want  = $rule['value'];
				switch ( $rule['op'] ) {
					case '!=':
						$hit = ! in_array( $want, $list, true );
						break;
					case 'contains':
						$hit = '' !== $want && false !== stripos( implode( "\n", $list ), $want );
						break;
					case '>':
						$hit = is_numeric( $first ) && $first > (float) $want;
						break;
					case '<':
						$hit = is_numeric( $first ) && $first < (float) $want;
						break;
					case 'empty':
						$hit = self::is_empty( $value ) || array( '0' ) === $list;
						break;
					case 'filled':
						$hit = ! self::is_empty( $value ) && array( '0' ) !== $list;
						break;
					default:
						$hit = in_array( $want, $list, true ) || ( '' === $want || '0' === $want ) && '' === $first;
				}
				if ( ! $hit ) {
					$ok = false;
					break;
				}
			}
			if ( $ok ) {
				return true;
			}
		}
		return false;
	}

	/* ---------------------------------------------------------------------
	 * On the site
	 * ------------------------------------------------------------------- */

	/** A value as plain text. */
	public static function text( $field, $value ) {
		if ( self::is_empty( $value ) ) {
			return '';
		}
		$type = self::all()[ $field['type'] ] ?? array();
		if ( isset( $type['text'] ) ) {
			return (string) call_user_func( $type['text'], $field, $value );
		}
		if ( 'group' === $field['type'] ) {
			return self::row_text( $field['sub'] ?? array(), $value );
		}
		$list = self::is_multi( $field ) ? (array) $value : array( $value );
		$out  = array();
		foreach ( $list as $item ) {
			$out[] = self::text_one( $field, $item );
		}
		return implode( ', ', array_filter( $out, 'strlen' ) );
	}

	/** The values of a set of sub-fields as "Label: value" pairs. */
	public static function row_text( $fields, $row ) {
		$out = array();
		foreach ( $fields as $sub ) {
			$text = self::is_layout( $sub['type'] ) || 'no' === ( $sub['show'] ?? '' ) ? '' : self::text( $sub, $row[ $sub['name'] ] ?? '' );
			if ( '' !== $text ) {
				$out[] = $sub['label'] . ': ' . $text;
			}
		}
		return implode( ', ', $out );
	}

	/** A single value as plain text. */
	private static function text_one( $field, $value ) {
		$plain = is_scalar( $value ) ? (string) $value : '';
		switch ( $field['type'] ) {
			case 'number':
			case 'range':
				$plain = self::number( $plain );
				break;
			case 'editor':
				return trim( wp_strip_all_tags( $plain ) );
			case 'select':
			case 'checkbox':
			case 'radio':
			case 'buttons':
				return self::choices( $field )[ $plain ] ?? $plain;
			case 'switch':
				return $plain ? ( $field['on_text'] ?? __( 'Yes', 'shopglut' ) ) : ( $field['off_text'] ?? '' );
			case 'date':
			case 'datetime':
			case 'time':
				$date = self::date( $plain );
				if ( ! $date ) {
					return '';
				}
				$own = array( 'date' => get_option( 'date_format' ), 'time' => get_option( 'time_format' ), 'datetime' => get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
				return date_i18n( empty( $field['format'] ) ? $own[ $field['type'] ] : $field['format'], $date->getTimestamp() );
			case 'link':
				$value = is_array( $value ) ? $value : array( 'url' => $plain );
				return '' !== (string) ( $value['title'] ?? '' ) ? $value['title'] : (string) ( $value['url'] ?? '' );
			case 'image':
			case 'gallery':
			case 'file':
				return is_numeric( $plain ) ? html_entity_decode( get_the_title( (int) $plain ), ENT_QUOTES, 'UTF-8' ) : $plain;
			case 'product':
			case 'post':
				return self::viewable( (int) $plain ) ? html_entity_decode( get_the_title( (int) $plain ), ENT_QUOTES, 'UTF-8' ) : '';
			case 'term':
				$term = get_term( (int) $plain );
				return $term instanceof WP_Term ? html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) : '';
			case 'user':
				$user = get_userdata( (int) $plain );
				return $user ? $user->display_name : '';
		}
		return trim( ( $field['prefix'] ?? '' ) . ( empty( $field['prefix'] ) ? '' : ' ' ) . $plain . ( empty( $field['suffix'] ) ? '' : ' ' . $field['suffix'] ) );
	}

	/** A number as the site writes numbers, with the decimals that were typed. */
	private static function number( $value ) {
		if ( ! is_numeric( $value ) ) {
			return $value;
		}
		$dot = strpos( $value, '.' );
		return number_format_i18n( (float) $value, false === $dot || false !== stripos( $value, 'e' ) ? 0 : strlen( $value ) - $dot - 1 );
	}

	/** Whether a shopper can open a post. */
	private static function viewable( $id ) {
		return $id && 'publish' === get_post_status( $id );
	}

	/**
	 * A value as HTML, escaped.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function html( $field, $value ) {
		if ( self::is_empty( $value ) ) {
			return '';
		}
		$type = self::all()[ $field['type'] ] ?? array();
		if ( isset( $type['html'] ) ) {
			return (string) call_user_func( $type['html'], $field, $value );
		}
		if ( 'group' === $field['type'] ) {
			return self::row_html( $field['sub'] ?? array(), $value );
		}
		$list = self::is_multi( $field ) ? array_values( (array) $value ) : array( $value );
		$out  = array();
		foreach ( $list as $item ) {
			$html = self::html_one( $field, $item );
			if ( '' !== $html ) {
				$out[] = $html;
			}
		}
		if ( ! $out ) {
			return '';
		}
		if ( 'gallery' === $field['type'] ) {
			return '<span class="sgcf-gallery sgcf-gallery-' . esc_attr( $field['size'] ?? 'thumbnail' ) . '">' . implode( '', $out ) . '</span>';
		}
		if ( in_array( $field['type'], array( 'product', 'post' ), true ) && 'cards' === ( $field['show_as'] ?? '' ) ) {
			return '<span class="sgcf-cards">' . implode( '', $out ) . '</span>';
		}
		return 'file' === $field['type'] && count( $out ) > 1 ? '<span class="sgcf-files">' . implode( '', $out ) . '</span>' : implode( ', ', $out );
	}

	/** Sub-fields as a small definition list. */
	public static function row_html( $fields, $row ) {
		$out    = '';
		$values = array();
		foreach ( $fields as $sub ) {
			$values[ $sub['id'] ] = $row[ $sub['name'] ] ?? '';
		}
		foreach ( $fields as $sub ) {
			if ( self::is_layout( $sub['type'] ) || 'yes' !== ( $sub['show'] ?? 'yes' ) || ! self::condition_met( $sub, $values ) || ! self::can_view( $sub ) ) {
				continue;
			}
			$html = self::html( $sub, $values[ $sub['id'] ] );
			if ( '' !== $html ) {
				$out .= '<div>' . ( empty( $sub['nolabel'] ) && '' !== $sub['label'] ? '<dt>' . esc_html( $sub['label'] ) . '</dt>' : '' ) . '<dd>' . $html . '</dd></div>';
			}
		}
		return $out ? '<dl class="sgcf-sub">' . $out . '</dl>' : '';
	}

	/** Whether the visitor may see a field. */
	public static function can_view( $field ) {
		/** Pro: only some roles see the field. */
		return 'no' !== ( $field['show'] ?? 'yes' ) && apply_filters( 'shopglut_field_visible', true, $field );
	}

	/** A single value as HTML. */
	private static function html_one( $field, $value ) {
		$plain = is_scalar( $value ) ? (string) $value : '';
		switch ( $field['type'] ) {
			case 'textarea':
				return nl2br( esc_html( $plain ) );
			case 'editor':
				return '<div class="sgcf-text">' . wp_kses_post( wpautop( $plain ) ) . '</div>';
			case 'email':
				return '<a href="' . esc_url( 'mailto:' . antispambot( $plain ) ) . '">' . esc_html( antispambot( $plain ) ) . '</a>';
			case 'phone':
				return '<a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $plain ) ) . '">' . esc_html( $plain ) . '</a>';
			case 'url':
				return '<a href="' . esc_url( $plain ) . '">' . esc_html( ! empty( $field['link_text'] ) ? $field['link_text'] : preg_replace( '#^https?://(www\.)?|/$#', '', $plain ) ) . '</a>';
			case 'range':
				$text = '<span>' . esc_html( self::text_one( $field, $plain ) ) . '</span>';
				if ( empty( $field['bar'] ) ) {
					return $text;
				}
				$min  = (float) ( $field['min'] ?? 0 );
				$max  = (float) ( $field['max'] ?? 100 );
				$part = $max > $min ? max( 0, min( 100, ( (float) $plain - $min ) / ( $max - $min ) * 100 ) ) : 0;
				return '<span class="sgcf-bar"><span class="sgcf-bar-line" aria-hidden="true"><i style="width:' . esc_attr( (string) round( $part, 1 ) ) . '%"></i></span>' . $text . '</span>';
			case 'color':
				$color = (string) sanitize_hex_color( $plain );
				return $color ? '<span class="sgcf-color"><i style="background:' . esc_attr( $color ) . '"' . ( empty( $field['code'] ) ? ' role="img" aria-label="' . esc_attr( $color ) . '"' : '' ) . '></i>' . ( empty( $field['code'] ) ? '' : esc_html( $color ) ) . '</span>' : '';
			case 'link':
				$link   = is_array( $value ) ? $value : array( 'url' => $plain );
				$target = empty( $link['target'] ) ? '' : ' target="_blank" rel="noopener"';
				return empty( $link['url'] ) ? '' : '<a href="' . esc_url( $link['url'] ) . '"' . $target . '>' . esc_html( self::text_one( $field, $link ) ) . '</a>';
			case 'image':
				return wp_get_attachment_image( (int) $plain, $field['size'] ?? 'thumbnail', false, array( 'class' => 'sgcf-image' ) );
			case 'gallery':
				$image = wp_get_attachment_image( (int) $plain, $field['size'] ?? 'thumbnail' );
				return $image ? '<a href="' . esc_url( (string) wp_get_attachment_image_url( (int) $plain, 'full' ) ) . '">' . $image . '</a>' : '';
			case 'file':
				$url = is_numeric( $plain ) ? wp_get_attachment_url( (int) $plain ) : '';
				if ( ! $url ) {
					return '';
				}
				$path = get_attached_file( (int) $plain );
				$kind = strtoupper( (string) pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
				$size = $path && file_exists( $path ) ? size_format( filesize( $path ) ) : '';
				return '<a class="sgcf-file" href="' . esc_url( $url ) . '">' . self::icon( 'file' ) . '<span>' . esc_html( ! empty( $field['link_text'] ) ? $field['link_text'] : get_the_title( (int) $plain ) ) . ' <small>' . esc_html( trim( $kind . ( $size ? ', ' . $size : '' ), ', ' ) ) . '</small></span></a>';
			case 'embed':
				$html = $GLOBALS['wp_embed'] instanceof WP_Embed ? $GLOBALS['wp_embed']->shortcode( array(), $plain ) : '';
				return $html ? '<div class="sgcf-embed">' . $html . '</div>' : '<a href="' . esc_url( $plain ) . '">' . esc_html( $plain ) . '</a>';
			case 'product':
			case 'post':
				$id = (int) $plain;
				if ( ! self::viewable( $id ) ) {
					return '';
				}
				$name = esc_html( self::text_one( $field, $id ) );
				if ( 'text' === ( $field['show_as'] ?? '' ) ) {
					return $name;
				}
				if ( 'cards' === ( $field['show_as'] ?? '' ) ) {
					$product = 'product' === get_post_type( $id ) && function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
					$image   = $product ? $product->get_image( 'woocommerce_thumbnail' ) : get_the_post_thumbnail( $id, 'medium' );
					return '<a class="sgcf-card" href="' . esc_url( get_permalink( $id ) ) . '">' . $image . '<span>' . $name . '</span>' . ( $product ? '<span class="price">' . $product->get_price_html() . '</span>' : '' ) . '</a>';
				}
				return '<a href="' . esc_url( get_permalink( $id ) ) . '">' . $name . '</a>';
			case 'term':
				$term = get_term( (int) $plain );
				$url  = $term instanceof WP_Term ? get_term_link( $term ) : '';
				return $term instanceof WP_Term ? ( is_string( $url ) && $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a>' : esc_html( $term->name ) ) : '';
		}
		return esc_html( self::text_one( $field, $value ) );
	}

	/** A made-up value, for the preview in the builder. */
	public static function sample( $field ) {
		$type = self::all()[ $field['type'] ] ?? array();
		if ( isset( $type['sample'] ) ) {
			return call_user_func( $type['sample'], $field );
		}
		if ( 'group' === $field['type'] ) {
			$row = array();
			foreach ( $field['sub'] ?? array() as $sub ) {
				$row[ $sub['name'] ] = self::is_layout( $sub['type'] ) ? '' : self::sample( $sub );
			}
			return $row;
		}
		$default = self::default_value( $field );
		if ( ! self::is_empty( $default ) ) {
			return $default;
		}
		$choices = array_keys( self::choices( $field ) );
		$recent  = static function ( $args ) use ( $field ) {
			$ids = get_posts( $args + array( 'numberposts' => 3, 'fields' => 'ids', 'post_status' => 'publish' ) );
			return self::is_multi( $field ) ? $ids : ( $ids[0] ?? '' );
		};
		switch ( $field['type'] ) {
			case 'number':
			case 'range':
				$value = (string) max( (float) ( $field['min'] ?? 0 ), min( (float) ( $field['max'] ?? 24 ), 24 ) );
				break;
			case 'email':
				$value = 'name@example.com';
				break;
			case 'phone':
				$value = '+1 555 0100';
				break;
			case 'url':
			case 'embed':
				return 'url' === $field['type'] ? ( self::is_multi( $field ) ? array( 'https://example.com' ) : 'https://example.com' ) : '';
			case 'link':
				$value = array( 'title' => __( 'Read more', 'shopglut' ), 'url' => 'https://example.com', 'target' => '' );
				break;
			case 'select':
			case 'radio':
			case 'buttons':
			case 'checkbox':
				$value = $choices[0] ?? '';
				if ( 'checkbox' === $field['type'] ) {
					return array_slice( $choices, 0, 2 );
				}
				break;
			case 'switch':
				return '1';
			case 'date':
				$value = gmdate( 'Ymd' );
				break;
			case 'datetime':
				return gmdate( 'Y-m-d 10:00:00' );
			case 'time':
				return '10:00:00';
			case 'color':
				return '#2f5d50';
			case 'image':
			case 'gallery':
				return $recent( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'post_status' => 'inherit' ) );
			case 'file':
				return $recent( array( 'post_type' => 'attachment', 'post_status' => 'inherit' ) );
			case 'product':
			case 'post':
				return $recent( array( 'post_type' => self::post_types( $field ) ) );
			case 'term':
				$ids = get_terms( array( 'taxonomy' => $field['taxonomy'] ?? 'product_cat', 'number' => 2, 'fields' => 'ids', 'hide_empty' => false ) );
				$ids = is_wp_error( $ids ) ? array() : $ids;
				return self::is_multi( $field ) ? $ids : ( $ids[0] ?? '' );
			case 'user':
				return self::is_multi( $field ) ? array( get_current_user_id() ) : get_current_user_id();
			case 'editor':
			case 'textarea':
				return __( 'Some longer text about this product.', 'shopglut' );
			default:
				$value = __( 'Sample text', 'shopglut' );
		}
		return self::is_multi( $field ) ? array( $value ) : $value;
	}
}
