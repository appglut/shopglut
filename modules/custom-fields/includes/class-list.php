<?php
/**
 * The list of field groups as the Customize screen edits it. It is shared by every Custom Fields template: changing the
 * template never touches a group. Stored as before: each group is a post (sg_field_group).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_List class.
 */
class ShopGlut_Field_List {

	/** Keys of the editor's values in a layout's settings. They are never stored there. */
	const FIELD  = 'cf_groups';
	const LOADED = 'cf_loaded';

	/** Meta of a group: the key its row had in the editor before the group existed. */
	const TOKEN = '_sgcf_token';

	const STATUSES = array( 'publish', 'draft', 'pending', 'private' );

	/** Hooks. */
	public static function init() {
		add_filter( 'shopglut_layout_read', array( __CLASS__, 'read' ), 10, 2 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 10, 2 );
	}

	/** Whether the current user may change field groups. */
	public static function can() {
		$type = get_post_type_object( ShopGlut_Field_Groups::POST_TYPE );
		return $type && current_user_can( $type->cap->edit_others_posts );
	}

	/** Every group, also hidden ones, first to last. */
	private static function posts() {
		return get_posts(
			array(
				'post_type'   => ShopGlut_Field_Groups::POST_TYPE,
				'post_status' => self::STATUSES,
				'numberposts' => 300,
				'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			)
		);
	}

	/** The editor's rows: the data of a group with key, name, slug and show. */
	public static function rows() {
		$out = array();
		foreach ( self::posts() as $post ) {
			$out[] = array( 'key' => (string) $post->ID, 'show' => 'publish' === $post->post_status ? 1 : 0 ) + ShopGlut_Field_Groups::from_post( $post );
		}
		return $out;
	}

	/**
	 * Clean what the editor sent.
	 *
	 * @param mixed $raw JSON.
	 * @return array[]|string Rows; '' when nothing was sent, so nothing is changed.
	 */
	public static function clean( $raw ) {
		$raw = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		if ( ! is_array( $raw ) ) {
			return '';
		}
		$out = array();
		foreach ( array_slice( array_values( $raw ), 0, 300 ) as $row ) {
			if ( is_array( $row ) ) {
				$out[] = array(
					'key'  => sanitize_key( (string) ( $row['key'] ?? '' ) ),
					'show' => empty( $row['show'] ) ? 0 : 1,
					'name' => sanitize_text_field( (string) ( $row['name'] ?? '' ) ),
					'slug' => sanitize_title( (string) ( $row['slug'] ?? '' ) ),
				) + ShopGlut_Field_Groups::clean( $row );
			}
		}
		return $out;
	}

	/** Give the editor the groups with the layout's own settings. */
	public static function read( $settings, $layout ) {
		if ( ShopGlut_Field_Templates::MODULE !== $layout['module'] ) {
			return $settings;
		}
		$rows                     = self::rows();
		$settings                 = (array) $settings;
		$settings[ self::FIELD ]  = (string) wp_json_encode( $rows );
		$settings[ self::LOADED ] = implode( ',', array_column( $rows, 'key' ) );
		return $settings;
	}

	/** Take the groups out of the layout's settings and store them for all templates. */
	public static function write( $settings, $layout ) {
		if ( ShopGlut_Field_Templates::MODULE !== $layout['module'] ) {
			return $settings;
		}
		// The panel hands over clean rows; a reset hands over nothing, and then no group changes.
		if ( isset( $settings[ self::FIELD ] ) && is_array( $settings[ self::FIELD ] ) && self::can() ) {
			self::save( $settings[ self::FIELD ], array_filter( explode( ',', (string) ( $settings[ self::LOADED ] ?? '' ) ), 'strlen' ) );
		}
		unset( $settings[ self::FIELD ], $settings[ self::LOADED ] );
		return $settings;
	}

	/** The group a row's key stands for: a post ID, or the key the row had before it was first saved. */
	private static function find( $key ) {
		$key = (string) $key;
		if ( ctype_digit( $key ) ) {
			return ShopGlut_Field_Groups::POST_TYPE === get_post_type( (int) $key ) && 'trash' !== get_post_status( (int) $key ) ? (int) $key : 0;
		}
		if ( ! preg_match( '/^n[a-z0-9]{6,24}$/', $key ) ) {
			return 0;
		}
		$found = get_posts(
			array(
				'post_type'   => ShopGlut_Field_Groups::POST_TYPE,
				'post_status' => self::STATUSES,
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => self::TOKEN, // phpcs:ignore WordPress.DB.SlowDBQuery -- one lookup while saving.
				'meta_value'  => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Store the list.
	 *
	 * @param array[]  $rows   Clean rows, first to last.
	 * @param string[] $loaded Keys of the rows the editor had. Only these can be removed: a group somebody else added
	 *                         meanwhile stays.
	 */
	public static function save( $rows, $loaded ) {
		$kept = array();
		foreach ( $rows as $i => $row ) {
			$id = self::find( $row['key'] );
			// The row of a group that was deleted elsewhere is not brought back empty.
			if ( ! $id && ! $row['fields'] && '' === $row['name'] ) {
				continue;
			}
			$id = self::save_group( isset( $kept[ $id ] ) ? 0 : $id, $row, $i );
			if ( $id ) {
				$kept[ $id ] = 1;
			}
		}
		foreach ( $loaded as $key ) {
			$id = self::find( $key );
			if ( $id && ! isset( $kept[ $id ] ) && current_user_can( 'delete_post', $id ) ) {
				wp_trash_post( $id );
			}
		}
		ShopGlut_Field_Groups::flush();
	}

	/**
	 * Store one group.
	 *
	 * @param int   $id    Post ID, 0 for a new group.
	 * @param array $row   Row.
	 * @param int   $order Position.
	 * @return int Post ID.
	 */
	private static function save_group( $id, $row, $order ) {
		$old  = $id ? get_post( $id ) : null;
		$name = '' !== $row['name'] ? $row['name'] : ( $old ? $old->post_title : __( 'Field group', 'shopglut' ) );
		$data = ShopGlut_Field_Groups::clean( $row );
		if ( ! $old ) {
			$id = ShopGlut_Field_Groups::insert( $name, $data, $row['show'] ? 'publish' : 'draft', $order );
			if ( $id && preg_match( '/^n[a-z0-9]{6,24}$/', $row['key'] ) ) {
				update_post_meta( $id, self::TOKEN, $row['key'] );
			}
			return $id;
		}
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return $id;
		}
		$status = $row['show'] ? 'publish' : ( 'publish' === $old->post_status ? 'draft' : $old->post_status );
		if ( $name !== $old->post_title || $status !== $old->post_status || $order !== (int) $old->menu_order ) {
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $name, 'post_status' => $status, 'menu_order' => $order ) ) );
		}
		update_post_meta( $id, ShopGlut_Field_Groups::META, wp_slash( $data ) );
		return $id;
	}
}
