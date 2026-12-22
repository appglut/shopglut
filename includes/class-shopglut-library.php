<?php
/**
 * Template library: WooCommerce store websites (Woo Themes), free and Pro. Each theme has several versions of
 * every Woo page.
 *
 * Nothing ships in the plugin. The list and the preview pages are hosted on appglut.com and are
 * requested only when someone opens the Templates screen.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Library class.
 */
class ShopGlut_Library {

	/** Where the library is hosted. */
	const BASE = 'https://www.appglut.com/wp-content/uploads/shopglut-library/';

	/** Store websites are shared with the BuilderGlut library, so they are not hosted twice. */
	const STORES_BASE = 'https://www.appglut.com/wp-content/uploads/builderglut-library/';

	/** Public page where the Pro themes and all their pages can be previewed. */
	const PRO_PREVIEW = 'https://www.appglut.com/shopglut-woo-themes/';

	/** Folder inside uploads where the theme thumbnails are kept. */
	const THUMB_DIR = 'shopglut-thumbnails';

	/** Option: theme ID => checksum of the thumbnail saved on this site. */
	const THUMBS = 'shopglut_theme_thumbnails';

	/** Option holding the counts of the last loaded list, shown on the dashboard. */
	const COUNTS = 'shopglut_library_counts';

	/**
	 * Counts of the last list that was loaded. Makes no request.
	 *
	 * @return array|null Null until the Woo Themes screen has loaded the library once.
	 */
	public static function counts() {
		$counts = get_option( self::COUNTS );
		return is_array( $counts ) && isset( $counts['pages'], $counts['stores'], $counts['types'] ) ? $counts : null;
	}

	/**
	 * Free and Pro totals of a library list.
	 *
	 * @param array $data Cleaned list.
	 * @return array pages (Woo page versions inside the themes), stores (total, free, pro) and types (id => total).
	 */
	private static function count_library( $data ) {
		$tiers = static function ( $tiers ) {
			$free = count( array_keys( $tiers, 'free', true ) );
			return array(
				'total' => count( $tiers ),
				'free'  => $free,
				'pro'   => count( $tiers ) - $free,
			);
		};
		$versions = array();
		$types    = array();
		foreach ( $data['stores'] as $store ) {
			foreach ( $store['pages'] as $page ) {
				if ( 'other' === $page['kind'] ) {
					continue;
				}
				$versions[]             = $store['tier'];
				$types[ $page['kind'] ] = ( $types[ $page['kind'] ] ?? 0 ) + 1;
			}
		}
		return array(
			'pages'  => $tiers( $versions ),
			'stores' => $tiers( wp_list_pluck( $data['stores'], 'tier' ) ),
			'types'  => $types,
		);
	}

	/**
	 * Library address. Change it with the shopglut_library_base option or filter (to test a local copy).
	 *
	 * @return string With a trailing slash.
	 */
	public static function base() {
		$base = (string) get_option( 'shopglut_library_base', '' );
		/**
		 * Address of the template library.
		 *
		 * @param string $base URL.
		 */
		$base = (string) apply_filters( 'shopglut_library_base', $base ? $base : self::BASE );
		return trailingslashit( esc_url_raw( $base ) );
	}

	/**
	 * Address of the store website previews and thumbnails.
	 *
	 * @return string With a trailing slash.
	 */
	public static function stores_base() {
		$base = (string) get_option( 'shopglut_stores_base', '' );
		/**
		 * Address of the store websites.
		 *
		 * @param string $base URL.
		 */
		$base = (string) apply_filters( 'shopglut_stores_base', $base ? $base : self::STORES_BASE );
		return trailingslashit( esc_url_raw( $base ) );
	}

	/**
	 * The library list as this site may see it: a theme the site cannot use (a Pro theme without ShopGlut Pro) is
	 * marked locked and comes without its pages.
	 *
	 * @param bool $refresh Skip the cached copy.
	 * @return array base, stores_base, types, stores.
	 * @throws Exception When the library cannot be loaded.
	 */
	public static function index( $refresh = false ) {
		$data   = self::full( $refresh );
		$thumbs = self::thumbnails( $refresh );
		foreach ( $data['stores'] as $i => $store ) {
			$data['stores'][ $i ]['thumb'] = $thumbs[ $store['id'] ] ?? '';

			$locked = ! ShopGlut_Theme::allowed( $store['tier'] );

			$data['stores'][ $i ]['locked']     = $locked;
			$data['stores'][ $i ]['page_count'] = count( $store['pages'] );
			$data['stores'][ $i ]['designs']    = count( $store['pages'] ) - count( array_keys( wp_list_pluck( $store['pages'], 'kind' ), 'other', true ) );
			if ( $locked ) {
				$data['stores'][ $i ]['pages'] = array();
				unset( $data['stores'][ $i ]['style'] );
			}
		}
		/**
		 * Page where locked (Pro) themes are previewed. A theme is opened with #theme-{id}.
		 *
		 * @param string $url URL.
		 */
		$data['pro_preview_url'] = esc_url_raw( (string) apply_filters( 'shopglut_pro_preview_url', self::PRO_PREVIEW ) );
		return $data;
	}

	/**
	 * Theme thumbnails kept on this site. They are copied from the library the first time the themes are listed and
	 * checked again twice a day. Without a connection the copies already saved are used, and it tries again later.
	 *
	 * @param bool $refresh Check now.
	 * @return array Theme ID => image URL.
	 */
	public static function thumbnails( $refresh = false ) {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) ) {
			return array();
		}
		$dir   = trailingslashit( $uploads['basedir'] ) . self::THUMB_DIR . '/';
		$saved = (array) get_option( self::THUMBS, array() );

		if ( $refresh || ! get_transient( 'shopglut_thumbnails_checked' ) ) {
			// Set first, so an unreachable server is not asked again on every screen load.
			set_transient( 'shopglut_thumbnails_checked', 1, 12 * HOUR_IN_SECONDS );
			$saved = self::download_thumbnails( $dir, $saved );
		}

		$urls = array();
		foreach ( $saved as $id => $hash ) {
			$file = sanitize_key( $id ) . '.webp';
			if ( is_file( $dir . $file ) ) {
				$urls[ $id ] = set_url_scheme( trailingslashit( $uploads['baseurl'] ) . self::THUMB_DIR . '/' . $file ) . '?v=' . substr( (string) $hash, 0, 8 );
			}
		}
		return $urls;
	}

	/**
	 * Copy the thumbnails that are new or changed. Only a WebP image that matches its listed checksum is saved.
	 *
	 * @param string $dir   Folder, with a trailing slash.
	 * @param array  $saved Theme ID => checksum already saved.
	 * @return array The new list.
	 */
	private static function download_thumbnails( $dir, $saved ) {
		$base     = self::base() . 'thumbnails/';
		$response = wp_remote_get( $base . 'index.json', array( 'timeout' => 8 ) );
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return $saved;
		}
		$list = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $list['files'] ) || ! is_array( $list['files'] ) || ! wp_mkdir_p( $dir ) ) {
			return $saved;
		}
		foreach ( $list['files'] as $id => $hash ) {
			$id = sanitize_key( $id );
			if ( ! $id || ! is_string( $hash ) || ! preg_match( '/^[a-f0-9]{32}$/', $hash ) ) {
				continue;
			}
			if ( ( $saved[ $id ] ?? '' ) === $hash && is_file( $dir . $id . '.webp' ) ) {
				continue;
			}
			$image = wp_remote_get( $base . $id . '.webp', array( 'timeout' => 8, 'limit_response_size' => 512 * KB_IN_BYTES ) );
			if ( is_wp_error( $image ) || 200 !== wp_remote_retrieve_response_code( $image ) ) {
				continue;
			}
			$bytes = wp_remote_retrieve_body( $image );
			if ( md5( $bytes ) !== $hash || 'RIFF' !== substr( $bytes, 0, 4 ) || 'WEBP' !== substr( $bytes, 8, 4 ) ) {
				continue;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A checked image, written into uploads.
			if ( false !== file_put_contents( $dir . $id . '.webp', $bytes ) ) {
				$saved[ $id ] = $hash;
			}
		}
		update_option( self::THUMBS, $saved, false );
		return $saved;
	}

	/**
	 * The whole library list. For use on the server; the admin screen gets index().
	 *
	 * @param bool $refresh Skip the cached copy.
	 * @return array base, stores_base, types, stores.
	 * @throws Exception When the library cannot be loaded.
	 */
	public static function full( $refresh = false ) {
		$base = self::base();
		$key  = 'shopglut_library_3_' . md5( $base . SHOPGLUT_VERSION );
		$data = $refresh ? false : get_transient( $key );

		if ( ! is_array( $data ) ) {
			// The address is set by the site owner (constant, option or filter), and may be a local test copy.
			$response = wp_remote_get( $base . 'data/index.json', array( 'timeout' => 15 ) );
			$json     = null;
			if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
				$json = json_decode( wp_remote_retrieve_body( $response ), true );
			}
			if ( ! is_array( $json ) || ! isset( $json['stores'], $json['types'] ) ) {
				throw new Exception( esc_html__( 'The template library could not be loaded. Check the internet connection of your server and try again.', 'shopglut' ) );
			}
			$data = self::clean( $json );
			set_transient( $key, $data, 12 * HOUR_IN_SECONDS );
		}

		$counts = self::count_library( $data );
		if ( get_option( self::COUNTS ) !== $counts ) {
			update_option( self::COUNTS, $counts, false );
		}

		$data['base']        = $base;
		$data['stores_base'] = self::stores_base();
		return $data;
	}

	/**
	 * Keep only the fields the screen uses, as plain text, with preview paths that stay inside the library.
	 *
	 * @param array $json Remote list.
	 * @return array
	 */
	private static function clean( $json ) {
		$text = static function ( $item, $key ) {
			return isset( $item[ $key ] ) && is_scalar( $item[ $key ] ) ? sanitize_text_field( (string) $item[ $key ] ) : '';
		};
		$path = static function ( $item, $key ) {
			$value = isset( $item[ $key ] ) && is_string( $item[ $key ] ) ? $item[ $key ] : '';
			return preg_match( '#^[A-Za-z0-9_-][A-Za-z0-9_./-]*$#', $value ) && false === strpos( $value, '..' ) ? $value : '';
		};
		$tier = static function ( $item ) {
			return isset( $item['tier'] ) && 'free' === $item['tier'] ? 'free' : 'pro';
		};
		$list = static function ( $item ) {
			return array_filter( is_array( $item ) ? $item : array(), 'is_array' );
		};

		$out = array(
			'types'  => array(),
			'stores' => array(),
		);
		foreach ( $list( $json['types'] ) as $type ) {
			$out['types'][] = array(
				'id'    => sanitize_key( $text( $type, 'id' ) ),
				'label' => $text( $type, 'label' ),
			);
		}
		foreach ( $list( $json['stores'] ) as $item ) {
			$pages = array();
			foreach ( $list( $item['pages'] ?? array() ) as $page ) {
				if ( $path( $page, 'pv' ) ) {
					$pages[] = array(
						'title' => $text( $page, 'title' ),
						'kind'  => sanitize_key( $text( $page, 'kind' ) ),
						'pv'    => $path( $page, 'pv' ),
						// Versions are hosted in this library, the theme's own pages with the store websites.
						'lib'   => ! empty( $page['lib'] ),
					);
				}
			}
			if ( ! $pages ) {
				continue;
			}
			$out['stores'][] = array(
				'id'    => sanitize_key( $text( $item, 'id' ) ),
				'title' => $text( $item, 'title' ),
				'tier'  => $tier( $item ),
				'group' => $text( $item, 'group' ),
				'desc'  => $text( $item, 'desc' ),
				'pv'    => $path( $item, 'pv' ),
				'image' => $path( $item, 'image' ),
				'pages' => $pages,
				'style' => ShopGlut_Theme::clean_style( $item['style'] ?? array() ),
			);
		}
		return $out;
	}
}
