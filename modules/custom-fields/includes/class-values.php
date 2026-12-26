<?php
/**
 * Custom Fields: reading and saving values, and the functions themes use.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Fields class.
 */
class ShopGlut_Fields {

	/** Option that holds the values of the options pages. */
	const OPTIONS = 'shopglut_field_options';

	/** Where the values of a kind are stored. */
	private static function store( $kind ) {
		return in_array( $kind, array( 'product', 'variation', 'post' ), true ) ? 'post' : $kind;
	}

	/**
	 * What an ID given by a theme or shortcode means: array( kind, id, type ).
	 *
	 * @param mixed $object Nothing (the current product or post), a post ID, a product, a term, a user, an order, "term_12", "user_5" or "options".
	 * @return array|null
	 */
	public static function target( $object = null ) {
		if ( null === $object || '' === $object || false === $object || 0 === $object || '0' === $object ) {
			global $product;
			if ( $product instanceof WC_Product ) {
				$object = $product;
			} elseif ( ( is_tax() || is_category() || is_tag() ) && ! in_the_loop() ) {
				$object = get_queried_object();
			} else {
				$object = get_the_ID();
			}
		}
		if ( $object instanceof WC_Order || ( is_string( $object ) && preg_match( '/^order_(\d+)$/', $object, $found ) ) ) {
			return array( 'order', $object instanceof WC_Order ? $object->get_id() : (int) $found[1], '' );
		}
		if ( $object instanceof WC_Product ) {
			return array( $object->is_type( 'variation' ) ? 'variation' : 'product', $object->get_id(), 'product' );
		}
		if ( is_string( $object ) && preg_match( '/^term_(\d+)$/', $object, $found ) ) {
			$object = get_term( (int) $found[1] );
		}
		if ( $object instanceof WP_Term ) {
			return array( 'term', $object->term_id, $object->taxonomy );
		}
		if ( $object instanceof WP_User || ( is_string( $object ) && preg_match( '/^user_(\d+)$/', $object, $found ) ) ) {
			return array( 'user', $object instanceof WP_User ? $object->ID : (int) $found[1], '' );
		}
		if ( 'options' === $object || 'option' === $object ) {
			return array( 'options', 'options', '' );
		}
		$id   = $object instanceof WP_Post ? $object->ID : ( is_numeric( $object ) ? (int) $object : 0 );
		$type = $id ? get_post_type( $id ) : '';
		return $type ? array( 'product' === $type ? 'product' : ( 'product_variation' === $type ? 'variation' : 'post' ), $id, 'product_variation' === $type ? 'product' : $type ) : null;
	}

	/** Whether the visitor may see values of an object: published, or theirs to edit. */
	public static function readable( $kind, $id ) {
		switch ( $kind ) {
			case 'variation':
				$id = (int) wp_get_post_parent_id( $id );
				// The product decides.
			case 'product':
			case 'post':
				return ( is_post_publicly_viewable( $id ) && ! post_password_required( $id ) ) || current_user_can( 'edit_post', $id );
			case 'term':
				$term = get_term( $id );
				return $term instanceof WP_Term && ( is_taxonomy_viewable( $term->taxonomy ) || current_user_can( 'edit_term', $id ) );
			case 'user':
				return get_current_user_id() === (int) $id || current_user_can( 'edit_user', $id );
			case 'order':
				$order = wc_get_order( $id );
				return $order && ( current_user_can( 'edit_shop_orders' ) || ( get_current_user_id() && $order->get_customer_id() === get_current_user_id() ) );
		}
		return 'options' === $kind;
	}

	/* ---------------------------------------------------------------------
	 * Raw values
	 * ------------------------------------------------------------------- */

	/** All stored rows of a key: array() when nothing was ever saved. */
	private static function rows( $kind, $id, $key ) {
		$store = self::store( $kind );
		if ( 'options' === $store ) {
			$all = get_option( self::OPTIONS, array() );
			if ( is_array( $all ) && array_key_exists( $key, $all ) ) {
				return array( $all[ $key ] );
			}
			// Advanced Custom Fields keeps its options pages as options_{name}.
			$other = get_option( 'options_' . $key, null );
			return null === $other ? array() : array( $other );
		}
		if ( 'order' === $store ) {
			$order = wc_get_order( $id );
			return $order && $order->meta_exists( $key ) ? array( $order->get_meta( $key ) ) : array();
		}
		return metadata_exists( $store, $id, $key ) ? (array) get_metadata( $store, $id, $key, false ) : array();
	}

	/** The single stored value of a key, or null. For fields that read rows saved by other plugins. */
	public static function raw( $kind, $id, $key ) {
		$rows = self::rows( $kind, $id, $key );
		return $rows ? $rows[0] : null;
	}

	/** Save a value. null removes it. */
	public static function put( $kind, $id, $key, $value ) {
		$store = self::store( $kind );
		if ( 'options' === $store ) {
			$all = (array) get_option( self::OPTIONS, array() );
			if ( null === $value ) {
				unset( $all[ $key ] );
			} else {
				$all[ $key ] = $value;
			}
			update_option( self::OPTIONS, $all );
			return;
		}
		if ( 'order' === $store ) {
			$order = wc_get_order( $id );
			if ( $order ) {
				null === $value ? $order->delete_meta_data( $key ) : $order->update_meta_data( $key, $value );
				$order->save_meta_data();
			}
			return;
		}
		// Other plugins keep a list as several rows with one key; one row holds the whole list here.
		if ( null === $value || count( self::rows( $kind, $id, $key ) ) > 1 ) {
			delete_metadata( $store, $id, $key );
		}
		if ( null !== $value ) {
			update_metadata( $store, $id, $key, wp_slash( $value ) );
		}
		if ( 'post' === $store && class_exists( 'WC_Cache_Helper' ) ) {
			WC_Cache_Helper::invalidate_cache_group( 'object_' . $id );
		}
	}

	/* ---------------------------------------------------------------------
	 * Values of fields
	 * ------------------------------------------------------------------- */

	/** Whether a value was ever saved for a field. */
	public static function saved( $field, $kind, $id ) {
		return (bool) self::rows( $kind, $id, $field['name'] );
	}

	/**
	 * The value of a field: what was saved, else the value it starts with.
	 *
	 * @param array  $field Field.
	 * @param string $kind  Kind.
	 * @param mixed  $id    Object ID.
	 * @return mixed
	 */
	public static function value( $field, $kind, $id ) {
		$rows = self::rows( $kind, $id, $field['name'] );
		if ( 'group' === $field['type'] ) {
			$value = $rows && is_array( $rows[0] ) ? $rows[0] : self::acf_row( $field['sub'] ?? array(), $field['name'], $kind, $id );
		} elseif ( ! $rows ) {
			$value = ShopGlut_Field_Types::default_value( $field );
		} elseif ( ShopGlut_Field_Types::is_multi( $field ) ) {
			$value = array();
			foreach ( $rows as $row ) {
				if ( is_string( $row ) && in_array( $field['type'], array( 'gallery', 'post', 'product', 'term', 'user' ), true ) ) {
					$row = explode( ',', $row );
				}
				$value = array_merge( $value, is_array( $row ) && ! isset( $row['url'] ) ? array_values( $row ) : array( $row ) );
			}
			$value = array_values( array_filter( $value, static function ( $item ) { return ! ShopGlut_Field_Types::is_empty( $item ); } ) );
		} else {
			$value = $rows[0];
			if ( is_array( $value ) && ! in_array( $field['type'], array( 'link', 'repeater', 'flexible' ), true ) ) {
				$value = reset( $value );
			}
		}
		/**
		 * The value of a field.
		 *
		 * @param mixed  $value Value.
		 * @param array  $field Field.
		 * @param string $kind  product | variation | post | term | user | order | options.
		 * @param mixed  $id    Object ID.
		 */
		return apply_filters( 'shopglut_field_value', $value, $field, $kind, $id );
	}

	/** The sub-fields of a group or row as Advanced Custom Fields saves them: one key per sub-field, {name}_{sub}. */
	public static function acf_row( $fields, $prefix, $kind, $id ) {
		$out = array();
		foreach ( $fields as $sub ) {
			if ( ShopGlut_Field_Types::is_layout( $sub['type'] ) ) {
				continue;
			}
			$inner = array( 'name' => $prefix . '_' . $sub['name'] ) + $sub;
			if ( 'group' === $sub['type'] || self::saved( $inner, $kind, $id ) ) {
				$out[ $sub['name'] ] = self::value( $inner, $kind, $id );
			}
		}
		return array_filter( $out, static function ( $value ) { return array() !== $value; } );
	}

	/** Values of a list of fields by field ID. */
	public static function values( $fields, $kind, $id ) {
		$out = array();
		foreach ( $fields as $field ) {
			if ( ! ShopGlut_Field_Types::is_layout( $field['type'] ) ) {
				$out[ $field['id'] ] = self::value( $field, $kind, $id );
			}
		}
		return $out;
	}

	/** The definition of a field by name: from the groups of the object, else from any group of that kind. */
	public static function find( $name, $kind, $id, $type = '' ) {
		$own = 'options' === $kind ? array_filter( ShopGlut_Field_Groups::all(), static function ( $g ) { return 'options' === $g['on']; } ) : ShopGlut_Field_Groups::of( $kind, $id, $type );
		foreach ( array( $own, ShopGlut_Field_Groups::all() ) as $i => $groups ) {
			foreach ( $groups as $group ) {
				if ( $i && $group['on'] !== $kind ) {
					continue;
				}
				foreach ( $group['fields'] as $field ) {
					if ( '' !== $field['name'] && $field['name'] === $name ) {
						return $field;
					}
				}
			}
		}
		return null;
	}

	/** Save a value given to the API: cleaned, or removed when null. False when the field is not known or not valid. */
	public static function update( $name, $value, $object = null ) {
		$target = self::target( $object );
		$field  = $target ? self::find( $name, $target[0], $target[1], $target[2] ) : null;
		if ( ! $field ) {
			return false;
		}
		if ( null !== $value ) {
			$raw   = $value;
			$value = ShopGlut_Field_Types::sanitize( $field, $value, self::value( $field, $target[0], $target[1] ) );
			if ( '' !== ShopGlut_Field_Types::problem( $field, $value, $raw ) ) {
				return false;
			}
		}
		self::put( $target[0], $target[1], $name, $value );
		return true;
	}
}

if ( ! function_exists( 'shopglut_get_field' ) ) {
	/**
	 * The value of a custom field.
	 *
	 * @param string $name   Field name.
	 * @param mixed  $object Empty for the current product or post; a post ID, product, term, user or order; "options".
	 * @return mixed Value in its stored form (attachment IDs, Ymd dates, lists), or null when there is no such field.
	 */
	function shopglut_get_field( $name, $object = null ) {
		$target = ShopGlut_Fields::target( $object );
		$field  = $target ? ShopGlut_Fields::find( (string) $name, $target[0], $target[1], $target[2] ) : null;
		return $field ? ShopGlut_Fields::value( $field, $target[0], $target[1] ) : null;
	}

	/**
	 * A custom field as escaped HTML, the way it shows on the site ('' when empty or private).
	 *
	 * @param string $name   Field name.
	 * @param mixed  $object See shopglut_get_field().
	 * @return string
	 */
	function shopglut_get_field_html( $name, $object = null ) {
		$target = ShopGlut_Fields::target( $object );
		$field  = $target ? ShopGlut_Fields::find( (string) $name, $target[0], $target[1], $target[2] ) : null;
		return $field && ShopGlut_Field_Types::can_view( $field ) ? ShopGlut_Field_Types::html( $field, ShopGlut_Fields::value( $field, $target[0], $target[1] ) ) : '';
	}

	/**
	 * Save a custom field.
	 *
	 * @param string $name   Field name.
	 * @param mixed  $value  Value; null removes it.
	 * @param mixed  $object See shopglut_get_field().
	 * @return bool
	 */
	function shopglut_update_field( $name, $value, $object = null ) {
		return ShopGlut_Fields::update( (string) $name, $value, $object );
	}
}
