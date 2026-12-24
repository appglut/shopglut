<?php
/**
 * Preview files of a product: storage, file type detection, URL / path resolution and the
 * payload the frontend viewer receives.
 *
 * Each product stores a list in the `_sg_preview_files` meta:
 *   [ 'key' => 'f1a2…', 'source' => 'download'|'media'|'url', 'ref' => download id | attachment id | URL,
 *     'label' => 'Sample chapter', 'enabled' => true ]
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product preview files.
 */
class ShopGlut_File_Preview_Files {

	const META         = '_sg_preview_files';
	const META_DISPLAY = '_sg_preview_display';

	/** Meta of our stand-alone LayoutGlut plugin: read until the product is saved here, so a store that moves over keeps its files. */
	const OLD_META         = '_layoutglut_files';
	const OLD_META_DISPLAY = '_layoutglut_display';

	/**
	 * A product's own value, or the one LayoutGlut saved.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $key        Meta key.
	 * @param string $old        LayoutGlut's meta key.
	 * @return array
	 */
	private static function read( $product_id, $key, $old ) {
		$value = get_post_meta( $product_id, metadata_exists( 'post', $product_id, $key ) ? $key : $old, true );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * A setting of the module.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	private static function opt( $key, $default ) {
		return shopglut_get_module_setting( 'file-preview', $key, $default );
	}

	/**
	 * File type groups and their labels.
	 *
	 * @return array
	 */
	public static function group_labels() {
		return array(
			'pdf'        => __( 'PDF', 'shopglut' ),
			'word'       => __( 'Word (DOC, DOCX, ODT, RTF)', 'shopglut' ),
			'excel'      => __( 'Excel (XLS, XLSX, ODS, CSV)', 'shopglut' ),
			'powerpoint' => __( 'PowerPoint (PPT, PPTX, ODP)', 'shopglut' ),
			'image'      => __( 'Images', 'shopglut' ),
			'video'      => __( 'Video', 'shopglut' ),
			'audio'      => __( 'Audio', 'shopglut' ),
			'text'       => __( 'Text (TXT, MD, JSON, XML)', 'shopglut' ),
		);
	}

	/**
	 * Extension → group.
	 *
	 * @return array
	 */
	public static function extensions() {
		$map = array(
			'pdf'  => 'pdf',
			'doc'  => 'word',
			'docx' => 'word',
			'odt'  => 'word',
			'rtf'  => 'word',
			'xls'  => 'excel',
			'xlsx' => 'excel',
			'xlsm' => 'excel',
			'ods'  => 'excel',
			'csv'  => 'excel',
			'tsv'  => 'excel',
			'ppt'  => 'powerpoint',
			'pptx' => 'powerpoint',
			'pps'  => 'powerpoint',
			'ppsx' => 'powerpoint',
			'odp'  => 'powerpoint',
			'jpg'  => 'image',
			'jpeg' => 'image',
			'png'  => 'image',
			'gif'  => 'image',
			'webp' => 'image',
			'avif' => 'image',
			'svg'  => 'image',
			'bmp'  => 'image',
			'mp4'  => 'video',
			'webm' => 'video',
			'ogv'  => 'video',
			'mov'  => 'video',
			'm4v'  => 'video',
			'mp3'  => 'audio',
			'wav'  => 'audio',
			'ogg'  => 'audio',
			'oga'  => 'audio',
			'm4a'  => 'audio',
			'flac' => 'audio',
			'aac'  => 'audio',
			'txt'  => 'text',
			'md'   => 'text',
			'json' => 'text',
			'xml'  => 'text',
			'log'  => 'text',
		);

		/**
		 * File extension → group map. Add-ons add new formats here (and a renderer with
		 * shopglut_file_preview_renderer).
		 *
		 * @param array $map Extension => group.
		 */
		return apply_filters( 'shopglut_file_preview_extensions', $map );
	}

	/**
	 * Extension of a URL or path, lower case, without query string.
	 *
	 * @param string $url URL or path.
	 * @return string
	 */
	public static function extension( $url ) {
		$path = wp_parse_url( (string) $url, PHP_URL_PATH );
		return strtolower( pathinfo( (string) $path, PATHINFO_EXTENSION ) );
	}

	/**
	 * Group of an extension ('' if not previewable).
	 *
	 * @param string $ext Extension.
	 * @return string
	 */
	public static function group( $ext ) {
		$map = self::extensions();
		return isset( $map[ $ext ] ) ? $map[ $ext ] : '';
	}

	/**
	 * Raw stored items.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	public static function items( $product_id ) {
		return array_values( array_filter( self::read( $product_id, self::META, self::OLD_META ), 'is_array' ) );
	}

	/**
	 * Store items (sanitised).
	 *
	 * @param int   $product_id Product ID.
	 * @param array $items      Items.
	 * @return array Stored items.
	 */
	public static function save_items( $product_id, array $items ) {
		$clean = array();
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$source = isset( $item['source'] ) && in_array( $item['source'], array( 'download', 'media', 'url' ), true ) ? $item['source'] : '';
			$ref    = isset( $item['ref'] ) ? trim( (string) $item['ref'] ) : '';
			if ( '' === $source || '' === $ref ) {
				continue;
			}
			if ( 'media' === $source ) {
				$ref = (string) absint( $ref );
			} elseif ( 'url' === $source ) {
				$ref = esc_url_raw( $ref );
			} else {
				$ref = sanitize_text_field( $ref );
			}
			if ( '' === $ref || '0' === $ref ) {
				continue;
			}
			$key     = isset( $item['key'] ) && preg_match( '/^[a-z0-9]{6,32}$/', $item['key'] ) ? $item['key'] : strtolower( wp_generate_password( 12, false ) );
			$clean[] = array(
				'key'     => $key,
				'source'  => $source,
				'ref'     => $ref,
				'label'   => isset( $item['label'] ) ? sanitize_text_field( $item['label'] ) : '',
				'enabled' => ! empty( $item['enabled'] ),
			);
		}

		/**
		 * Preview items about to be saved for a product.
		 *
		 * @param array $clean      Items.
		 * @param int   $product_id Product ID.
		 * @param array $items      Raw input.
		 */
		$clean = apply_filters( 'shopglut_file_preview_save_items', $clean, $product_id, $items );

		// An empty list is kept when LayoutGlut left files here, so removed files do not come back.
		if ( $clean || metadata_exists( 'post', $product_id, self::OLD_META ) ) {
			update_post_meta( $product_id, self::META, $clean );
		} else {
			delete_post_meta( $product_id, self::META );
		}
		return $clean;
	}

	/**
	 * Per-product display overrides.
	 *
	 * @param int $product_id Product ID.
	 * @return array { product: default|show|hide, shop: default|show|hide }
	 */
	public static function display( $product_id ) {
		return wp_parse_args(
			self::read( $product_id, self::META_DISPLAY, self::OLD_META_DISPLAY ),
			array(
				'product' => 'default',
				'shop'    => 'default',
			)
		);
	}

	/**
	 * Store the display overrides.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $raw        product, shop: default | show | hide.
	 * @return void
	 */
	public static function save_display( $product_id, array $raw ) {
		$clean = array();
		foreach ( array( 'product', 'shop' ) as $where ) {
			$value           = isset( $raw[ $where ] ) && is_string( $raw[ $where ] ) ? sanitize_key( $raw[ $where ] ) : 'default';
			$clean[ $where ] = in_array( $value, array( 'default', 'show', 'hide' ), true ) ? $value : 'default';
		}
		if ( array( 'default' ) !== array_values( array_unique( $clean ) ) || metadata_exists( 'post', $product_id, self::OLD_META_DISPLAY ) ) {
			update_post_meta( $product_id, self::META_DISPLAY, $clean );
		} else {
			delete_post_meta( $product_id, self::META_DISPLAY );
		}
	}

	/**
	 * Resolve one stored item into a file description.
	 *
	 * @param array      $item    Stored item.
	 * @param WC_Product $product Product.
	 * @return array|null
	 */
	public static function resolve( array $item, $product ) {
		$url   = '';
		$path  = '';
		$name  = '';
		$mime  = '';

		switch ( $item['source'] ) {
			case 'download':
				$downloads = $product ? $product->get_downloads() : array();
				if ( ! isset( $downloads[ $item['ref'] ] ) ) {
					return null;
				}
				$download = $downloads[ $item['ref'] ];
				$url      = $download->get_file();
				$name     = $download->get_name();
				if ( is_numeric( $url ) ) { // Attachment ID stored as file (some importers do this).
					$path = (string) get_attached_file( (int) $url );
					$url  = (string) wp_get_attachment_url( (int) $url );
				}
				break;
			case 'media':
				$attachment_id = (int) $item['ref'];
				$url           = (string) wp_get_attachment_url( $attachment_id );
				$path          = (string) get_attached_file( $attachment_id );
				$name          = get_the_title( $attachment_id );
				$mime          = (string) get_post_mime_type( $attachment_id );
				break;
			case 'url':
				$url = $item['ref'];
				break;
		}

		if ( '' === $url ) {
			return null;
		}
		if ( '' === $path ) {
			$path = self::local_path( $url );
		}

		$ext   = self::extension( '' !== $path ? $path : $url );
		$group = self::group( $ext );
		if ( '' === $name ) {
			$name = rawurldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
		}

		return array(
			'key'       => $item['key'],
			'source'    => $item['source'],
			'ref'       => $item['ref'],
			'label'     => '' !== $item['label'] ? $item['label'] : $name,
			'name'      => $name,
			'enabled'   => ! empty( $item['enabled'] ),
			'url'       => $url,
			'path'      => $path,
			'ext'       => $ext,
			'group'     => $group,
			'mime'      => $mime,
			'size'      => ( '' !== $path && is_readable( $path ) ) ? (int) filesize( $path ) : 0,
			'protected' => self::is_protected( $url, $path ),
		);
	}

	/**
	 * All resolved files of a product (enabled or not).
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	public static function resolved( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array();
		}
		$out = array();
		foreach ( self::items( $product_id ) as $item ) {
			$file = self::resolve( $item, $product );
			if ( $file ) {
				$out[] = $file;
			}
		}
		return $out;
	}

	/**
	 * Files a visitor can preview, as sent to the viewer.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	public static function for_viewer( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || ( 'publish' !== get_post_status( $product_id ) && ! current_user_can( 'edit_post', $product_id ) ) || post_password_required( $product_id ) ) {
			return array();
		}

		$out = array();

		foreach ( self::resolved( $product_id ) as $file ) {
			if ( ! $file['enabled'] || '' === $file['group'] || ! self::opt( 'type_' . $file['group'], 1 ) ) {
				continue;
			}
			$payload = self::payload( $file, $product );
			if ( $payload ) {
				$out[] = $payload;
			}
		}

		/**
		 * Files sent to the viewer for a product.
		 *
		 * @param array      $out     Payloads.
		 * @param WC_Product $product Product.
		 */
		return apply_filters( 'shopglut_file_preview_files', $out, $product );
	}

	/**
	 * Whether a product has at least one previewable file.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	public static function has_files( $product_id ) {
		if ( ! self::items( $product_id ) ) {
			return false;
		}
		return (bool) self::for_viewer( $product_id );
	}

	/**
	 * Renderer of a file type.
	 *
	 * @param string $group Group.
	 * @param string $ext   Extension.
	 * @return string
	 */
	public static function default_renderer( $group, $ext = '' ) {
		$map = array(
			'image' => 'image',
			'pdf'   => 'native',
			'video' => 'video',
			'audio' => 'audio',
		);
		if ( isset( $map[ $group ] ) ) {
			return $map[ $group ];
		}
		// Read in the visitor's browser from the file itself: works on any site, no third party.
		if ( 'docx' === $ext ) {
			return 'localdoc';
		}
		if ( in_array( $ext, array( 'xlsx', 'xls', 'ods', 'csv' ), true ) ) {
			return 'localsheet';
		}
		if ( 'text' === $group ) {
			return 'localtext';
		}
		return 'google';
	}

	/**
	 * Payload of one file for the viewer, or null when no renderer can show it.
	 *
	 * @param array      $file    Resolved file.
	 * @param WC_Product $product Product.
	 * @return array|null
	 */
	public static function payload( array $file, $product ) {
		$renderer = self::default_renderer( $file['group'], $file['ext'] );

		// "Show only the first pages": PDFs are then drawn page by page.
		$page_limit = 'pdf' === $file['ext'] ? absint( self::opt( 'pdf_page_limit', 0 ) ) : 0;
		if ( $page_limit > 0 ) {
			$renderer = 'pdfpages';
		}

		/**
		 * Renderer that shows a file: native (browser PDF viewer), pdfpages, localdoc, localsheet, localtext,
		 * google, image, video or audio. An add-on's own renderer must be registered in the browser with
		 * shopglutFileViewer.registerRenderer().
		 *
		 * @param string     $renderer Renderer name.
		 * @param array      $file     Resolved file.
		 * @param WC_Product $product  Product.
		 */
		$renderer = apply_filters( 'shopglut_file_preview_renderer', $renderer, $file, $product );

		// Files in the protected WooCommerce folder (or on a private site) are never handed out by URL.
		$public_url = $file['protected'] ? '' : $file['url'];

		$payload = array(
			'key'      => $file['key'],
			'label'    => $file['label'],
			'ext'      => $file['ext'],
			'group'    => $file['group'],
			'size'     => $file['size'] ? size_format( $file['size'] ) : '',
			'renderer' => $renderer,
			'url'      => $public_url,
			'open_url' => $public_url,
			'service'  => (string) self::opt( 'doc_service', 'google' ),
		);

		if ( 'pdfpages' === $renderer && $page_limit > 0 ) {
			$payload['limit']    = $page_limit;
			$payload['open_url'] = ''; // A link to the whole file would undo the limit.
		}

		/**
		 * Payload of one file for the viewer. A payload without `url` is not shown.
		 *
		 * @param array      $payload Payload.
		 * @param array      $file    Resolved file (has the local path; never sent to the browser).
		 * @param WC_Product $product Product.
		 */
		$payload = apply_filters( 'shopglut_file_preview_payload', $payload, $file, $product );

		if ( empty( $payload['url'] ) || empty( $payload['renderer'] ) ) {
			return null;
		}
		return $payload;
	}

	/**
	 * Local path of a URL on this site ('' when remote or not found).
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function local_path( $url ) {
		$url     = strtok( (string) $url, '?#' );
		$uploads = wp_get_upload_dir();
		$bases   = array(
			array( set_url_scheme( $uploads['baseurl'] ), $uploads['basedir'] ),
			array( set_url_scheme( content_url() ), WP_CONTENT_DIR ),
			array( set_url_scheme( site_url() ), ABSPATH ),
		);
		$url = set_url_scheme( $url );

		foreach ( $bases as $base ) {
			list( $base_url, $base_dir ) = $base;
			$base_url                   = untrailingslashit( $base_url ) . '/';
			if ( 0 === strpos( $url, $base_url ) ) {
				$relative = rawurldecode( substr( $url, strlen( $base_url ) ) );
				$path     = realpath( trailingslashit( $base_dir ) . $relative );
				$root     = realpath( $base_dir );
				if ( $path && $root && 0 === strpos( $path, $root . DIRECTORY_SEPARATOR ) && is_file( $path ) ) {
					return $path;
				}
				return '';
			}
		}

		// Absolute path stored as the download file (WooCommerce allows it).
		if ( '' !== $url && '/' === $url[0] && is_file( $url ) ) {
			$path = realpath( $url );
			$root = realpath( ABSPATH );
			if ( $path && $root && 0 === strpos( $path, $root ) ) {
				return $path;
			}
		}
		return '';
	}

	/**
	 * Whether a file must not be handed out by its URL: it sits in the WooCommerce protected
	 * downloads folder, or the URL is a server path.
	 *
	 * @param string $url  URL.
	 * @param string $path Local path.
	 * @return bool
	 */
	public static function is_protected( $url, $path ) {
		$uploads = wp_get_upload_dir();
		$wc_dir  = realpath( trailingslashit( $uploads['basedir'] ) . 'woocommerce_uploads' );
		$is_prot = ( $wc_dir && '' !== $path && 0 === strpos( $path, $wc_dir ) )
			|| false !== strpos( (string) $url, '/woocommerce_uploads/' )
			|| ! preg_match( '#^https?://#i', (string) $url );

		/**
		 * Whether a preview file is protected (not reachable by its URL).
		 *
		 * @param bool   $is_prot Protected.
		 * @param string $url     URL.
		 * @param string $path    Local path.
		 */
		return (bool) apply_filters( 'shopglut_file_preview_is_protected', $is_prot, $url, $path );
	}

	/**
	 * Whether the site can be reached from the internet (the Google viewer must download the file).
	 *
	 * @return bool
	 */
	public static function site_is_public() {
		$host   = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$public = ! (
			'localhost' === $host
			|| preg_match( '/\.(local|test|localhost|invalid|example|lan|internal)$/', $host )
			|| preg_match( '/^(127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|::1)/', $host )
		);
		return (bool) apply_filters( 'shopglut_file_preview_site_is_public', $public );
	}
}
