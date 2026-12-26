<?php
/**
 * Custom Fields: the REST API, and WooCommerce's product CSV import and export.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_Data class.
 */
class ShopGlut_Field_Data {

	const REST = 'shopglut_fields';

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'rest' ) );
		add_filter( 'woocommerce_product_export_product_default_columns', array( $this, 'export_columns' ) );
		add_filter( 'woocommerce_product_export_row_data', array( $this, 'export_row' ), 10, 2 );
		add_filter( 'woocommerce_csv_product_import_mapping_options', array( $this, 'import_options' ) );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( $this, 'import_columns' ) );
		add_action( 'woocommerce_product_import_inserted_product_object', array( $this, 'import_row' ), 10, 2 );
	}

	/* ---------------------------------------------------------------------
	 * REST
	 * ------------------------------------------------------------------- */

	/** Add shopglut_fields to products, posts and terms that have a group. */
	public function rest() {
		$objects = array();
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( $group['rest'] && in_array( $group['on'], array( 'product', 'post', 'term' ), true ) ) {
				foreach ( 'product' === $group['on'] ? array( 'product' ) : $group['on_types'] as $type ) {
					// The REST API calls tags "tag".
					$objects[ 'post_tag' === $type ? 'tag' : $type ] = array( $group['on'], $type );
				}
			}
		}
		foreach ( $objects as $object => $info ) {
			register_rest_field(
				$object,
				self::REST,
				array(
					'get_callback'    => static function ( $data ) use ( $info ) {
						return (object) self::read( $info[0], (int) ( $data['id'] ?? 0 ), $info[1] );
					},
					'update_callback' => static function ( $values, $target ) use ( $info ) {
						$done = self::write( $values, $info[0], $target, $info[1] );
						// WooCommerce's API ignores a returned error and only stops on its own exception.
						if ( is_wp_error( $done ) && $target instanceof WC_Data ) {
							throw new WC_REST_Exception( esc_html( $done->get_error_code() ), esc_html( $done->get_error_message() ), (int) $done->get_error_data()['status'] );
						}
						return $done;
					},
					'schema'          => array( 'type' => 'object', 'description' => __( 'ShopGlut custom fields by name.', 'shopglut' ), 'context' => array( 'view', 'edit' ), 'additionalProperties' => true ),
				)
			);
		}
	}

	/** Whether the current user may change an object. */
	private static function can_edit( $kind, $id ) {
		return current_user_can( 'term' === $kind ? 'edit_term' : 'edit_post', $id );
	}

	/** Values by name. Private fields only for people who can edit the object. */
	private static function read( $kind, $id, $type ) {
		$out  = array();
		$edit = $id && self::can_edit( $kind, $id );
		if ( ! $id || ( ! $edit && 'term' !== $kind && post_password_required( $id ) ) ) {
			return $out;
		}
		foreach ( ShopGlut_Field_Groups::of( $kind, $id, $type ) as $group ) {
			if ( ! $group['rest'] ) {
				continue;
			}
			foreach ( $group['fields'] as $field ) {
				if ( ! ShopGlut_Field_Types::is_layout( $field['type'] ) && ( $edit || ShopGlut_Field_Types::can_view( $field ) ) ) {
					$value                 = ShopGlut_Fields::value( $field, $kind, $id );
					$out[ $field['name'] ] = $edit ? $value : self::public_value( $field, $value );
				}
			}
		}
		return $out;
	}

	/** A value without the private sub-fields inside it. */
	private static function public_value( $field, $value ) {
		if ( 'group' === $field['type'] && is_array( $value ) ) {
			return self::public_row( $field['sub'] ?? array(), $value );
		}
		if ( 'repeater' === $field['type'] || 'flexible' === $field['type'] ) {
			$out = array();
			foreach ( (array) $value as $row ) {
				$sub = $field['sub'] ?? array();
				foreach ( $field['layouts'] ?? array() as $layout ) {
					$sub = ( $row['_layout'] ?? '' ) === $layout['name'] ? $layout['sub'] : $sub;
				}
				$out[] = array_intersect_key( $row, array( '_layout' => 1 ) ) + self::public_row( $sub, $row );
			}
			return $out;
		}
		return $value;
	}

	private static function public_row( $fields, $row ) {
		$out = array();
		foreach ( $fields as $sub ) {
			if ( isset( $row[ $sub['name'] ] ) && ShopGlut_Field_Types::can_view( $sub ) ) {
				$out[ $sub['name'] ] = self::public_value( $sub, $row[ $sub['name'] ] );
			}
		}
		return $out;
	}

	/** Save the values that were sent. */
	private static function write( $values, $kind, $target, $type ) {
		$id = $target instanceof WC_Data ? $target->get_id() : ( $target instanceof WP_Term ? $target->term_id : (int) ( $target->ID ?? 0 ) );
		if ( ! $id || ! self::can_edit( $kind, $id ) ) {
			return new WP_Error( 'shopglut_fields_forbidden', __( 'You cannot change these fields.', 'shopglut' ), array( 'status' => rest_authorization_required_code() ) );
		}
		$known = array();
		foreach ( ShopGlut_Field_Groups::of( $kind, $id, $type ) as $group ) {
			if ( $group['rest'] ) {
				$known += array_column( $group['fields'], null, 'name' );
			}
		}
		$clean = array();
		foreach ( (array) $values as $name => $value ) {
			$field = '' === (string) $name ? null : ( $known[ $name ] ?? null );
			if ( ! $field || ! ShopGlut_Field_Forms::editable( $field ) ) {
				/* translators: %s: field name. */
				return new WP_Error( 'shopglut_fields_unknown', sprintf( __( 'There is no field "%s" you can change here.', 'shopglut' ), $name ), array( 'status' => 400 ) );
			}
			$new     = null === $value ? null : ShopGlut_Field_Types::sanitize( $field, $value, ShopGlut_Fields::value( $field, $kind, $id ) );
			$problem = ShopGlut_Field_Types::problem( $field, $new, $value );
			if ( '' !== $problem ) {
				return new WP_Error( 'shopglut_fields_invalid', $problem, array( 'status' => 400 ) );
			}
			$clean[ $name ] = $new;
		}
		foreach ( $clean as $name => $value ) {
			ShopGlut_Fields::put( $kind, $id, (string) $name, $value );
		}
		return true;
	}

	/* ---------------------------------------------------------------------
	 * CSV
	 * ------------------------------------------------------------------- */

	/** Fields a CSV can hold, by name: products, and variations with ShopGlut Pro. */
	private static function csv_fields() {
		$out = array();
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( in_array( $group['on'], array( 'product', 'variation' ), true ) ) {
				foreach ( $group['fields'] as $field ) {
					if ( ! ShopGlut_Field_Types::is_layout( $field['type'] ) && ! isset( $out[ $field['name'] ] ) ) {
						$out[ $field['name'] ] = $field;
					}
				}
			}
		}
		return $out;
	}

	/** Heading of a field in the file. The name in brackets finds the field again. */
	private static function heading( $field ) {
		/* translators: 1: field label, 2: field name. */
		return sprintf( __( 'Field: %1$s [%2$s]', 'shopglut' ), $field['label'], $field['name'] );
	}

	public function export_columns( $columns ) {
		foreach ( self::csv_fields() as $name => $field ) {
			$columns[ 'sgcf_' . $name ] = self::heading( $field );
		}
		return $columns;
	}

	/** Values of a row. Set here because WooCommerce changes the column ID in the name of its per-column filter. */
	public function export_row( $row, $product ) {
		$target = ShopGlut_Fields::target( $product );
		foreach ( self::csv_fields() as $name => $field ) {
			if ( array_key_exists( 'sgcf_' . $name, $row ) ) {
				$known                  = ShopGlut_Fields::saved( $field, $target[0], $target[1] );
				$row[ 'sgcf_' . $name ] = $known ? self::to_cell( $field, ShopGlut_Fields::value( $field, $target[0], $target[1] ) ) : '';
			}
		}
		return $row;
	}

	/** A value as one cell: lists split with "|", files as addresses, rows as JSON. */
	public static function to_cell( $field, $value ) {
		if ( in_array( $field['type'], array( 'group', 'repeater', 'flexible', 'link' ), true ) ) {
			return ShopGlut_Field_Types::is_empty( $value ) ? '' : (string) wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		$out = array();
		foreach ( (array) $value as $item ) {
			$out[] = in_array( $field['type'], array( 'image', 'gallery', 'file' ), true ) ? (string) wp_get_attachment_url( (int) $item ) : (string) $item;
		}
		return implode( ' | ', array_filter( $out, 'strlen' ) );
	}

	/** A cell as a raw value. */
	public static function from_cell( $field, $cell ) {
		$cell = trim( (string) $cell );
		if ( in_array( $field['type'], array( 'group', 'repeater', 'flexible', 'link' ), true ) ) {
			$value = json_decode( $cell, true );
			return is_array( $value ) ? $value : ( 'link' === $field['type'] ? $cell : array() );
		}
		return ShopGlut_Field_Types::is_multi( $field ) ? array_map( 'trim', explode( '|', $cell ) ) : $cell;
	}

	public function import_options( $options ) {
		foreach ( self::csv_fields() as $name => $field ) {
			$options[ 'sgcf_' . $name ] = self::heading( $field );
		}
		return $options;
	}

	public function import_columns( $columns ) {
		foreach ( self::csv_fields() as $name => $field ) {
			$columns[ self::heading( $field ) ] = 'sgcf_' . $name;
		}
		return $columns;
	}

	/** Save the fields of an imported product. An empty cell changes nothing. */
	public function import_row( $product, $data ) {
		$target = ShopGlut_Fields::target( $product );
		foreach ( self::csv_fields() as $name => $field ) {
			$cell = $data[ 'sgcf_' . $name ] ?? '';
			if ( ! is_scalar( $cell ) || '' === trim( (string) $cell ) || ! ShopGlut_Field_Forms::editable( $field ) ) {
				continue;
			}
			$value = ShopGlut_Field_Types::sanitize( $field, self::from_cell( $field, $cell ) );
			if ( ! ShopGlut_Field_Types::is_empty( $value ) && '' === ShopGlut_Field_Types::problem( $field, $value, $cell ) ) {
				ShopGlut_Fields::put( $target[0], $target[1], $name, $value );
			}
		}
	}
}
