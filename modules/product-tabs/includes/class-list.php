<?php
/**
 * The list of tabs: WooCommerce's own tabs, tabs of other plugins and modules, and the saved tabs, in one order.
 * It is edited in the Customize screen of any Product Tabs template (section "Tabs") and is shared by all of them:
 * changing the template never touches a tab.
 *
 * Stored as before: saved tabs are posts (sg_product_tab), the rest are three options.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Tabs_List class.
 */
class ShopGlut_Product_Tabs_List {

	/** Name, icon and visibility of tabs that are not saved tabs: key => array( name, icon, hide ). */
	const STANDARD = 'shopglut_tab_standard';

	/** Positions of the same tabs: key => number. */
	const ORDER = 'shopglut_tab_default_order';

	/** Tabs of other plugins and modules seen on product pages: key => array( title, priority ). */
	const SEEN = 'shopglut_tab_seen';

	/** Meta of a saved tab: the name its row had in the editor before the tab existed. */
	const TOKEN = '_sg_tab_token';

	/** Keys of the editor's values in a layout's settings. They are never stored there. */
	const FIELD  = 'tabs';
	const LOADED = 'tabs_loaded';

	/** @var array|null Unsaved tabs of the editor's demo: posts, standard, order. False: not a demo. */
	private static $draft = null;

	/** Hooks. */
	public static function init() {
		add_filter( 'shopglut_layout_read', array( __CLASS__, 'read' ), 10, 2 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 10, 2 );
	}

	/** WooCommerce's tabs: key => array( name, position ). */
	public static function standard_tabs() {
		return array(
			'description'            => array( __( 'Description', 'shopglut' ), 10 ),
			'additional_information' => array( __( 'Additional information', 'shopglut' ), 20 ),
			'reviews'                => array( __( 'Reviews', 'shopglut' ), 30 ),
		);
	}

	/* ---------------------------------------------------------------------
	 * Reading
	 * ------------------------------------------------------------------- */

	/** Name, icon and visibility set for a standard tab, or a tab of another plugin ("ext_" and its key). */
	public static function standard( $key ) {
		$draft = self::draft();
		$all   = $draft ? $draft['standard'] : (array) get_option( self::STANDARD, array() );
		return (array) ( $all[ $key ] ?? array() ) + array( 'name' => '', 'icon' => '', 'hide' => 0 );
	}

	/** Position of a standard tab, a tab of another plugin or the variation tabs. */
	public static function position( $key, $default = null ) {
		$draft = self::draft();
		$all   = $draft ? $draft['order'] : (array) get_option( self::ORDER, array() );
		return isset( $all[ $key ] ) ? absint( $all[ $key ] ) : $default;
	}

	/**
	 * Saved tabs that are shown.
	 *
	 * @return WP_Post[]
	 */
	public static function saved() {
		$draft = self::draft();
		return $draft ? $draft['posts'] : ShopGlut_Product_Rules::published( ShopGlut_Module_Product_Tabs::POST_TYPE );
	}

	/** Saved tabs, also hidden ones. */
	private static function all_saved() {
		return get_posts(
			array(
				'post_type'   => ShopGlut_Module_Product_Tabs::POST_TYPE,
				'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
				'numberposts' => 300,
				'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			)
		);
	}

	/**
	 * The whole list as it is stored: key => array( name, position, post or null ), first to last.
	 *
	 * @return array[]
	 */
	public static function stored() {
		$order = (array) get_option( self::ORDER, array() );
		$rows  = array();
		foreach ( self::standard_tabs() as $key => $info ) {
			$rows[ $key ] = array( $info[0], absint( $order[ $key ] ?? $info[1] ), null );
		}
		foreach ( (array) get_option( self::SEEN, array() ) as $key => $info ) {
			$rows[ 'ext_' . $key ] = array( (string) $info['title'], absint( $order[ 'ext_' . $key ] ?? $info['priority'] ), null );
		}
		foreach ( self::all_saved() as $post ) {
			$rows[ (string) $post->ID ] = array( $post->post_title, ShopGlut_Module_Product_Tabs::tab_data( $post->ID )['priority'], $post );
		}
		if ( shopglut_get_module_setting( 'product-tabs', 'variation_tabs', 0 ) ) {
			$rows['variations'] = array( __( 'Variations (one tab each)', 'shopglut' ), absint( $order['variations'] ?? 50 ), null );
		}
		uasort(
			$rows,
			static function ( $a, $b ) {
				return $a[1] <=> $b[1];
			}
		);
		return $rows;
	}

	/** The editor's rows. */
	public static function rows() {
		$out = array();
		foreach ( self::stored() as $key => $info ) {
			$key = (string) $key;
			if ( $info[2] ) {
				$out[] = self::row( $info[2] );
				continue;
			}
			$set   = (array) ( ( (array) get_option( self::STANDARD, array() ) )[ $key ] ?? array() );
			$out[] = array(
				'kind'  => self::kind( $key ),
				'key'   => $key,
				'title' => '' !== (string) ( $set['name'] ?? '' ) ? $set['name'] : $info[0],
				'show'  => empty( $set['hide'] ) ? 1 : 0,
				'icon'  => (string) ( $set['icon'] ?? '' ),
			);
		}
		return $out;
	}

	/** Kind of a row by its key: standard, plugin, variations or custom. */
	private static function kind( $key ) {
		if ( isset( self::standard_tabs()[ $key ] ) ) {
			return 'standard';
		}
		return 'variations' === $key ? 'variations' : ( 0 === strpos( $key, 'ext_' ) ? 'plugin' : 'custom' );
	}

	/** Editor row of a saved tab. */
	private static function row( $post ) {
		$d    = ShopGlut_Module_Product_Tabs::tab_data( $post->ID );
		$icon = (bool) preg_match( '/^dashicons-[a-z0-9-]+$/', $d['icon'] );
		// A tab could have a title for the admin and another name for customers: the title becomes the admin name.
		$nick = '' === $d['nickname'] && '' !== $d['label'] && $d['label'] !== $post->post_title ? $post->post_title : $d['nickname'];
		$more = array(
			'emoji'    => $icon ? '' : $d['icon'],
			'mode'     => $d['mode'],
			'products' => $d['products'],
			'exclude'  => $d['exclude'], // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A saved setting, not a query argument.
			'match'    => $d['match'],
			'visitors' => $d['visitors'],
			'roles'    => $d['roles'],
			'type'     => $d['type'],
			'limit'    => $d['limit'],
			'nickname' => $nick,
			'slug'     => $d['slug'],
		);
		foreach ( $d['terms'] as $taxonomy => $ids ) {
			$more[ 'terms_' . $taxonomy ] = $ids;
		}
		$row = array(
			'kind'    => 'custom',
			'key'     => (string) $post->ID,
			'title'   => '' !== $d['label'] ? $d['label'] : $post->post_title,
			'show'    => 'publish' === $post->post_status ? 1 : 0,
			'icon'    => $icon ? $d['icon'] : '',
			'content' => $post->post_content,
			'more'    => $more,
		);
		/**
		 * Editor row of a saved tab. ShopGlut Pro adds its values to "more".
		 *
		 * @param array   $row  Row.
		 * @param WP_Post $post Tab.
		 */
		return (array) apply_filters( 'shopglut_product_tab_row', $row, $post );
	}

	/**
	 * What a row stores with its tab.
	 *
	 * @param array $row      Row.
	 * @param int   $priority Position.
	 * @return array Meta key => value.
	 */
	private static function meta( $row, $priority ) {
		$more  = (array) ( $row['more'] ?? array() );
		$terms = array();
		foreach ( $more as $key => $ids ) {
			if ( 0 === strpos( (string) $key, 'terms_' ) ) {
				$terms[ substr( $key, 6 ) ] = $ids;
			}
		}
		$emoji = trim( (string) ( $more['emoji'] ?? '' ) );
		$data  = array(
			'priority' => $priority,
			'icon'     => '' !== $emoji ? $emoji : (string) ( $row['icon'] ?? '' ),
			'terms'    => $terms,
		) + $more;
		/**
		 * Meta of a tab edited in the Customize screen. ShopGlut Pro adds its own.
		 *
		 * @param array $meta Meta key => value.
		 * @param array $row  Row of the editor.
		 */
		return (array) apply_filters( 'shopglut_product_tab_row_meta', array( ShopGlut_Module_Product_Tabs::META => ShopGlut_Module_Product_Tabs::clean_data( $data ) ), $row );
	}

	/* ---------------------------------------------------------------------
	 * The editor's demo
	 * ------------------------------------------------------------------- */

	/** The unsaved list, on the editor's demo page only. */
	private static function draft() {
		if ( null !== self::$draft ) {
			return self::$draft;
		}
		if ( ! did_action( 'init' ) ) {
			return false;
		}
		self::$draft = false;
		$layout      = ShopGlut_Product_Tabs_Templates::preview();
		if ( ! $layout || ! isset( $layout['settings'][ self::FIELD ] ) ) {
			return false;
		}
		$out   = array( 'posts' => array(), 'standard' => array(), 'order' => array() );
		$metas = array();
		foreach ( (array) $layout['settings'][ self::FIELD ] as $i => $row ) {
			$key = (string) ( $row['key'] ?? '' );
			if ( 'custom' !== self::kind( $key ) ) {
				$out['standard'][ $key ] = self::standard_row( $key, $row );
				$out['order'][ $key ]    = ( $i + 1 ) * 10;
				continue;
			}
			if ( empty( $row['show'] ) ) {
				continue;
			}
			// A tab not saved yet gets a number no post has.
			$id             = ctype_digit( $key ) && ! isset( $metas[ (int) $key ] ) ? (int) $key : 2000000000 + $i;
			$metas[ $id ]   = self::meta( $row, ( $i + 1 ) * 10 );
			$out['posts'][] = new WP_Post(
				(object) array(
					'ID'           => $id,
					'post_type'    => ShopGlut_Module_Product_Tabs::POST_TYPE,
					'post_status'  => 'publish',
					'post_title'   => (string) $row['title'],
					'post_content' => (string) ( $row['content'] ?? '' ),
					'filter'       => 'raw',
				)
			);
		}
		// Everything that reads the tab's data, also in ShopGlut Pro, gets the unsaved values.
		add_filter(
			'get_post_metadata',
			static function ( $value, $id, $key ) use ( $metas ) {
				return isset( $metas[ $id ][ $key ] ) ? array( $metas[ $id ][ $key ] ) : $value;
			},
			10,
			3
		);
		self::$draft = $out;
		return $out;
	}

	/** Stored values of a row that is not a saved tab. A name left as it was is not stored. */
	private static function standard_row( $key, $row ) {
		$name    = sanitize_text_field( (string) ( $row['title'] ?? '' ) );
		$seen    = (array) get_option( self::SEEN, array() );
		$default = self::standard_tabs()[ $key ][0] ?? ( $seen[ substr( $key, 4 ) ]['title'] ?? '' );
		return array(
			'name' => 'variations' === $key || $name === (string) $default ? '' : $name,
			'icon' => sanitize_html_class( (string) ( $row['icon'] ?? '' ) ),
			'hide' => empty( $row['show'] ) ? 1 : 0,
		);
	}

	/* ---------------------------------------------------------------------
	 * The editor
	 * ------------------------------------------------------------------- */

	/** Give the editor the list with the layout's own settings. */
	public static function read( $settings, $layout ) {
		if ( 'product-tabs' !== $layout['module'] ) {
			return $settings;
		}
		$settings                 = (array) $settings;
		$settings[ self::FIELD ]  = self::rows();
		$settings[ self::LOADED ] = implode( ',', array_column( $settings[ self::FIELD ], 'key' ) );
		return $settings;
	}

	/** Take the list out of the layout's settings and store it for all templates. */
	public static function write( $settings, $layout ) {
		if ( 'product-tabs' !== $layout['module'] ) {
			return $settings;
		}
		if ( isset( $settings[ self::FIELD ] ) ) {
			self::save( (array) $settings[ self::FIELD ], array_filter( explode( ',', (string) ( $settings[ self::LOADED ] ?? '' ) ), 'strlen' ) );
		}
		unset( $settings[ self::FIELD ], $settings[ self::LOADED ] );
		// Values that say nothing are left out, so saving an untouched template does not mark it as customized.
		$idle = array( 'breakpoint' => 768, 'event' => 'click' );
		foreach ( ShopGlut_Product_Tabs_Templates::GROUPS as $group ) {
			foreach ( (array) ( $settings[ $group ] ?? array() ) as $key => $value ) {
				if ( ! $value || ( isset( $idle[ $key ] ) && (string) $idle[ $key ] === (string) $value ) ) {
					unset( $settings[ $group ][ $key ] );
				}
			}
		}
		$box = ShopGlut_Product_Tabs_Templates::BOX;
		foreach ( (array) ( $settings[ $box ]['tab_style'] ?? array() ) as $key => $value ) {
			if ( '' === $value || null === $value || false === $value ) {
				unset( $settings[ $box ]['tab_style'][ $key ] );
			}
		}
		return $settings;
	}

	/** The saved tab a row's key stands for: a post ID, or the name the row had before it was first saved. */
	private static function find( $key ) {
		if ( ctype_digit( $key ) ) {
			return ShopGlut_Module_Product_Tabs::POST_TYPE === get_post_type( (int) $key ) && 'trash' !== get_post_status( (int) $key ) ? (int) $key : 0;
		}
		if ( ! preg_match( '/^n[a-z0-9]{6,20}$/', $key ) ) {
			return 0;
		}
		$found = get_posts(
			array(
				'post_type'   => ShopGlut_Module_Product_Tabs::POST_TYPE,
				'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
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
	 * @param array[]  $rows   Rows of the editor, first to last.
	 * @param string[] $loaded Keys of the rows the editor had. Only these can be removed: a tab somebody else added
	 *                         meanwhile stays. Empty (a reset): nothing is removed.
	 */
	public static function save( $rows, $loaded ) {
		$before   = self::stored();
		$standard = (array) get_option( self::STANDARD, array() );
		$list     = array(); // Key of stored() => row. New tabs have the key "new-…" until they are made.
		foreach ( $rows as $i => $row ) {
			$key = (string) ( $row['key'] ?? '' );
			if ( 'custom' !== self::kind( $key ) ) {
				if ( isset( $before[ $key ] ) && ! isset( $list[ $key ] ) ) {
					$list[ $key ] = $row;
				}
				continue;
			}
			$id = self::find( $key );
			if ( $id && ! isset( $list[ $id ] ) ) {
				$list[ $id ] = $row;
			} elseif ( '' !== trim( (string) ( $row['title'] ?? '' ) . wp_strip_all_tags( (string) ( $row['content'] ?? '' ) ) ) ) {
				$list[ 'new-' . $i ] = $row;
			}
		}
		if ( ! $list ) {
			return;
		}

		// Keep the numbers while the order is the same: new tabs at the end follow, anything else renumbers all.
		$keys     = array_map( 'strval', array_keys( $list ) );
		$old      = array_values( array_filter( $keys, static function ( $key ) use ( $before ) {
			return isset( $before[ $key ] );
		} ) );
		$same     = array_slice( $keys, 0, count( $old ) ) === $old && array_values( array_intersect( array_map( 'strval', array_keys( $before ) ), $old ) ) === $old;
		$at       = 0;
		$position = array();
		foreach ( $keys as $key ) {
			$at               = $same && isset( $before[ $key ] ) ? $before[ $key ][1] : $at + 10;
			$position[ $key ] = $at;
		}

		$order = (array) get_option( self::ORDER, array() );
		foreach ( $list as $key => $row ) {
			$key = (string) $key;
			if ( 'custom' === self::kind( $key ) ) {
				self::save_tab( ctype_digit( $key ) ? (int) $key : 0, $row, $position[ $key ] );
				continue;
			}
			$standard[ $key ] = self::standard_row( $key, $row );
			if ( ! array_filter( $standard[ $key ] ) ) {
				unset( $standard[ $key ] );
			}
			if ( ! $same ) {
				$order[ $key ] = $position[ $key ];
			}
		}

		$seen = (array) get_option( self::SEEN, array() );
		foreach ( $loaded as $key ) {
			$key = (string) $key;
			if ( 'plugin' === self::kind( $key ) && ! isset( $list[ $key ] ) ) {
				// It comes back when a product page still has it.
				unset( $seen[ substr( $key, 4 ) ], $standard[ $key ], $order[ $key ] );
			} elseif ( 'custom' === self::kind( $key ) ) {
				$id = self::find( $key );
				if ( $id && ! isset( $list[ $id ] ) && current_user_can( 'delete_post', $id ) ) {
					wp_trash_post( $id );
				}
			}
		}
		update_option( self::SEEN, $seen, false );
		update_option( self::STANDARD, $standard );
		update_option( self::ORDER, $order );
	}

	/**
	 * Store one tab.
	 *
	 * @param int   $id       Post ID, 0 for a new tab.
	 * @param array $row      Row.
	 * @param int   $priority Position.
	 */
	private static function save_tab( $id, $row, $priority ) {
		$old   = $id ? get_post( $id ) : null;
		$title = sanitize_text_field( (string) ( $row['title'] ?? '' ) );
		if ( '' === $title ) {
			$title = $old ? $old->post_title : __( 'Tab', 'shopglut' );
		}
		$post = array(
			'post_type'    => ShopGlut_Module_Product_Tabs::POST_TYPE,
			'post_title'   => $title,
			'post_content' => (string) ( $row['content'] ?? '' ),
			'post_status'  => empty( $row['show'] ) ? ( $old && 'publish' !== $old->post_status ? $old->post_status : 'draft' ) : 'publish',
		);
		if ( ! $old ) {
			$id = (int) wp_insert_post( wp_slash( $post ) );
			if ( ! $id ) {
				return;
			}
			$token = (string) ( $row['key'] ?? '' );
			if ( preg_match( '/^n[a-z0-9]{6,20}$/', $token ) ) {
				update_post_meta( $id, self::TOKEN, $token );
			}
		} elseif ( ! current_user_can( 'edit_post', $id ) ) {
			return;
		} elseif ( $post['post_title'] !== $old->post_title || $post['post_content'] !== $old->post_content || $post['post_status'] !== $old->post_status ) {
			wp_update_post( wp_slash( array( 'ID' => $id ) + $post ) );
		}
		foreach ( self::meta( $row, $priority ) as $key => $value ) {
			update_post_meta( $id, $key, wp_slash( $value ) );
		}
		ShopGlut_Module_Product_Tabs::register_string( $title, 'tab-' . $id );
	}

	/** Tabs that can be open at first: link name => name. */
	public static function openable() {
		$out = array( '' => __( 'The first tab', 'shopglut' ) );
		foreach ( self::stored() as $key => $info ) {
			if ( 'variations' === $key ) {
				continue;
			}
			$slug = $info[2] ? ShopGlut_Module_Product_Tabs::tab_data( $info[2]->ID )['slug'] : '';
			$key  = $info[2] ? ( $slug ? $slug : 'sg_saved_' . $info[2]->ID ) : preg_replace( '/^ext_/', '', (string) $key );
			$out[ $key ] = $info[2] ? ShopGlut_Module_Product_Tabs::admin_name( $info[2]->ID ) : $info[0];
		}
		return $out;
	}
}
