<?php
/**
 * Import wishlists from other plugins (the Import section of the Wishlist settings).
 *
 * Copies customers' wishlists from YITH, TI, MoreConvert and WPC Smart Wishlist (the tables or options
 * those plugins leave behind, even when they are deactivated). Default lists go to the customer's
 * wishlist; other named lists become extra lists (shown with ShopGlut Pro).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Wishlist_Import class.
 */
class ShopGlut_Wishlist_Import {

	const ACTION = 'shopglut_wishlist_import';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'import' ) );
	}

	/**
	 * Capability.
	 *
	 * @return string
	 */
	private static function cap() {
		return ShopGlut_Admin::cap( 'module:wishlist' );
	}

	/**
	 * The Import section. Links, not forms: it is shown inside the settings form.
	 *
	 * @return string
	 */
	public static function html() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reads the address, shows numbers only.
		// The settings are also built on other requests; count only when the screen is open.
		if ( ! is_admin() || ! isset( $_GET['page'] ) || ShopGlut_Admin::module_slug( 'wishlist' ) !== $_GET['page'] || ! current_user_can( self::cap() ) ) {
			return '';
		}
		$out = '';
		if ( isset( $_GET['imported'] ) ) {
			$n = array_map( 'intval', explode( '-', sanitize_text_field( wp_unslash( $_GET['imported'] ) ) ) ) + array( 0, 0, 0 );
			/* translators: 1: customers, 2: products, 3: lists */
			$out .= '<p role="status"><strong>' . esc_html( sprintf( __( 'Imported: %1$d customers, %2$d saved products, %3$d extra lists.', 'shopglut' ), $n[0], $n[1], $n[2] ) ) . '</strong></p>';
		}
		// phpcs:enable
		$out    .= '<p>' . esc_html__( 'Copies the saved products of logged-in customers. Products already in a customer\'s wishlist are not duplicated, so running an import twice is safe. Guest lists are kept in browsers and cannot be imported.', 'shopglut' ) . '</p>';
		$sources = array_filter( self::sources() );
		if ( ! $sources ) {
			return $out . '<p><em>' . esc_html__( 'No YITH, TI, MoreConvert or WPC wishlist data was found on this site.', 'shopglut' ) . '</em></p>';
		}
		$out .= '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Plugin', 'shopglut' ) . '</th><th>' . esc_html__( 'On this site', 'shopglut' ) . '</th><th><span class="screen-reader-text">' . esc_html__( 'Actions', 'shopglut' ) . '</span></th></tr></thead><tbody>';
		foreach ( $sources as $key => $count ) {
			$label = self::labels()[ $key ];
			$url   = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . '&source=' . $key ), self::ACTION );
			/* translators: %d: number of saved products */
			$found = sprintf( _n( '%d saved product found', '%d saved products found', $count, 'shopglut' ), $count );
			/* translators: %s: plugin name */
			$aria = sprintf( __( 'Import from %s', 'shopglut' ), $label );
			$out .= '<tr><td>' . esc_html( $label ) . '</td><td>' . esc_html( $found ) . '</td><td><a class="button" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $aria ) . '">' . esc_html__( 'Import', 'shopglut' ) . '</a></td></tr>';
		}
		return $out . '</tbody></table>';
	}

	/**
	 * Source names.
	 *
	 * @return array
	 */
	private static function labels() {
		return array(
			'yith' => 'YITH WooCommerce Wishlist',
			'ti'   => 'TI WooCommerce Wishlist',
			'mc'   => 'MoreConvert Wishlist',
			'wpc'  => 'WPC Smart Wishlist',
		);
	}

	/**
	 * Whether a table exists.
	 *
	 * @param string $table Table.
	 * @return bool
	 */
	private static function table( $table ) {
		global $wpdb;
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Saved products found per source.
	 *
	 * @return array source => count
	 */
	public static function sources() {
		global $wpdb;
		$out = array_fill_keys( array_keys( self::labels() ), 0 );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- reading other plugins' tables once, on an admin screen.
		if ( self::table( $wpdb->prefix . 'yith_wcwl' ) ) {
			$out['yith'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id > 0', $wpdb->prefix . 'yith_wcwl' ) );
		}
		if ( self::table( $wpdb->prefix . 'tinvwl_items' ) ) {
			$out['ti'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE author > 0', $wpdb->prefix . 'tinvwl_items' ) );
		}
		if ( self::table( $wpdb->prefix . 'wlfmc_wishlist_items' ) && self::table( $wpdb->prefix . 'wlfmc_wishlists' ) ) {
			$out['mc'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i i JOIN %i l ON l.ID = i.wishlist_id WHERE COALESCE(i.user_id, l.user_id) > 0', $wpdb->prefix . 'wlfmc_wishlist_items', $wpdb->prefix . 'wlfmc_wishlists' ) );
		}
		$out['wpc'] = count( self::rows( 'wpc' ) ); // Its lists are options, one per customer.
		// phpcs:enable
		return $out;
	}

	/**
	 * Rows of a source: user, list (ext ID, name, privacy, default), product, qty, price, time, note.
	 *
	 * @param string $source Source.
	 * @return array[]
	 */
	private static function rows( $source ) {
		global $wpdb;
		$rows = array();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- one-off import from other plugins' tables.
		if ( 'yith' === $source ) {
			$privacy = array( 'public', 'shared', 'private' );
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT i.prod_id, i.quantity, i.user_id, i.wishlist_id, i.original_price, i.dateadded, l.wishlist_name, l.wishlist_privacy, l.is_default FROM %i i LEFT JOIN %i l ON l.ID = i.wishlist_id WHERE i.user_id > 0', $wpdb->prefix . 'yith_wcwl', $wpdb->prefix . 'yith_wcwl_lists' ), ARRAY_A ) as $r ) {
				$rows[] = array( (int) $r['user_id'], 'yith:' . $r['wishlist_id'], (string) $r['wishlist_name'], $privacy[ (int) $r['wishlist_privacy'] ] ?? 'shared', (bool) $r['is_default'] || null === $r['is_default'], (int) $r['prod_id'], (int) $r['quantity'], $r['original_price'], strtotime( (string) $r['dateadded'] ), '' );
			}
		} elseif ( 'ti' === $source ) {
			$privacy = array(
				'public'  => 'public',
				'share'   => 'shared',
				'private' => 'private',
			);
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT i.product_id, i.variation_id, i.author, i.wishlist_id, i.quantity, i.price, i.date, l.title, l.status, l.type FROM %i i LEFT JOIN %i l ON l.ID = i.wishlist_id WHERE i.author > 0', $wpdb->prefix . 'tinvwl_items', $wpdb->prefix . 'tinvwl_lists' ), ARRAY_A ) as $r ) {
				$rows[] = array( (int) $r['author'], 'ti:' . $r['wishlist_id'], (string) $r['title'], $privacy[ (string) $r['status'] ] ?? 'shared', 'list' !== $r['type'], (int) $r['variation_id'] ? (int) $r['variation_id'] : (int) $r['product_id'], (int) $r['quantity'], $r['price'], strtotime( (string) $r['date'] ), '' );
			}
		} elseif ( 'mc' === $source ) {
			$privacy = array( 'public', 'shared', 'private' );
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT i.prod_id, i.quantity, COALESCE(i.user_id, l.user_id) AS uid, i.wishlist_id, i.note, i.original_price, i.dateadded, l.wishlist_name, l.wishlist_slug, l.wishlist_privacy, l.is_default FROM %i i JOIN %i l ON l.ID = i.wishlist_id WHERE COALESCE(i.user_id, l.user_id) > 0', $wpdb->prefix . 'wlfmc_wishlist_items', $wpdb->prefix . 'wlfmc_wishlists' ), ARRAY_A ) as $r ) {
				$rows[] = array( (int) $r['uid'], 'mc:' . $r['wishlist_id'], (string) ( $r['wishlist_name'] ? $r['wishlist_name'] : $r['wishlist_slug'] ), $privacy[ (int) $r['wishlist_privacy'] ] ?? 'shared', (bool) $r['is_default'], (int) $r['prod_id'], (int) $r['quantity'], $r['original_price'], strtotime( (string) $r['dateadded'] ), (string) $r['note'] );
			}
		} elseif ( 'wpc' === $source ) {
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s", 'woosw_key' ), ARRAY_A ) as $u ) {
				foreach ( (array) get_option( 'woosw_list_' . $u['meta_value'], array() ) as $pid => $data ) {
					$data   = is_array( $data ) ? $data : array( 'time' => (int) $data );
					$rows[] = array( (int) $u['user_id'], 'wpc', '', 'shared', true, (int) $pid, 1, $data['price'] ?? '', (int) ( $data['time'] ?? 0 ), (string) ( $data['note'] ?? '' ) );
				}
			}
		}
		// phpcs:enable
		return $rows;
	}

	/**
	 * Import one source.
	 *
	 * @return void
	 */
	public function import() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		check_admin_referer( self::ACTION );
		$source = isset( $_GET['source'] ) ? sanitize_key( wp_unslash( $_GET['source'] ) ) : '';
		if ( ! isset( self::labels()[ $source ] ) ) {
			wp_die( esc_html__( 'Unknown source.', 'shopglut' ) );
		}
		$by_user = array();
		foreach ( self::rows( $source ) as $r ) {
			if ( $r[0] && $r[5] && get_userdata( $r[0] ) && wc_get_product( $r[5] ) ) {
				$by_user[ $r[0] ][] = $r;
			}
		}
		$items_n = 0;
		$lists_n = 0;
		foreach ( $by_user as $user_id => $rows ) {
			$default = ShopGlut_Wishlist::user_items( $user_id );
			$lists   = ShopGlut_Wishlist::user_lists( $user_id );
			$have    = array_keys( $default );
			foreach ( $lists as $l ) {
				$have = array_merge( $have, array_keys( (array) ( $l['items'] ?? array() ) ) );
			}
			$have = array_map( 'intval', $have );
			$map  = array(); // Source list => our list ID.
			foreach ( $lists as $id => $l ) {
				if ( ! empty( $l['src'] ) ) {
					$map[ $l['src'] ] = (string) $id;
				}
			}
			foreach ( $rows as $r ) {
				list( , $ext, $name, $privacy, $is_default, $pid, $qty, $price, $time, $note ) = $r;
				$item = array(
					't' => $time ? $time : time(),
					'p' => '' !== (string) $price && null !== $price ? (float) $price : '',
					'q' => max( 1, (int) $qty ),
					'n' => sanitize_textarea_field( $note ),
				);
				if ( $is_default ) {
					if ( ! isset( $default[ $pid ] ) ) {
						$default[ $pid ] = $item;
						++$items_n;
					}
				} else {
					if ( ! isset( $map[ $ext ] ) ) {
						$id           = 'l' . strtolower( wp_generate_password( 7, false ) );
						$lists[ $id ] = array(
							'name'    => '' !== $name ? $name : __( 'Imported list', 'shopglut' ),
							'privacy' => $privacy,
							'created' => time(),
							'items'   => array(),
							'src'     => $ext,
						);
						$map[ $ext ]  = $id;
						++$lists_n;
					}
					if ( ! isset( $lists[ $map[ $ext ] ]['items'][ $pid ] ) ) {
						$lists[ $map[ $ext ] ]['items'][ $pid ] = $item;
						++$items_n;
					}
				}
				if ( ! in_array( $pid, $have, true ) ) {
					ShopGlut_Wishlist::bump( $pid, 1 );
					$have[] = $pid;
				}
			}
			ShopGlut_Wishlist::save_user_items( $user_id, $default );
			if ( $lists ) {
				ShopGlut_Wishlist::save_user_lists( $user_id, $lists );
			}
		}
		wp_safe_redirect( ShopGlut_Admin::tab_url( 'wishlist', 'settings', array( 'imported' => count( $by_user ) . '-' . $items_n . '-' . $lists_n ) ) . '#tab=import_tab' );
		exit;
	}
}
