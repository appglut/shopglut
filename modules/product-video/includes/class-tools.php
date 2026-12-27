<?php
/**
 * Product Video tools: add videos to many products (files, lines or a CSV file), remove them by product,
 * carry them in the WooCommerce product CSV, and forget videos deleted from the Media Library.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Video_Tools class.
 */
class ShopGlut_Product_Video_Tools {

	/** Product CSV column. */
	const COLUMN = 'sg_videos';

	/** Order of the parts of one video in the CSV cell. */
	const PARTS = array( 'url', 'title', 'poster', 'image', 'description', 'date' );

	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_filter( 'shopglut_video_admin_tabs', array( $this, 'tabs' ) );
		add_action( 'shopglut_video_admin_tab_bulk', array( $this, 'bulk_page' ) );
		add_action( 'shopglut_video_admin_tab_remove', array( $this, 'remove_page' ) );
		add_filter( 'woocommerce_product_export_column_names', array( $this, 'columns' ) );
		add_filter( 'woocommerce_product_export_product_default_columns', array( $this, 'columns' ) );
		add_filter( 'woocommerce_product_export_product_column_' . self::COLUMN, array( $this, 'export' ), 10, 2 );
		add_filter( 'woocommerce_csv_product_import_mapping_options', array( $this, 'columns' ) );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( $this, 'mapping' ) );
		add_filter( 'woocommerce_product_importer_pre_insert_product_object', array( $this, 'import' ), 10, 2 );
		add_action( 'delete_attachment', array( $this, 'forget' ) );
	}

	public function tabs( $tabs ) {
		return $tabs + array( 'bulk' => __( 'Bulk add', 'shopglut' ), 'remove' => __( 'Remove', 'shopglut' ) );
	}

	/**
	 * Product ID for a SKU or an ID.
	 *
	 * @param string $key SKU or ID.
	 * @return int
	 */
	public static function find( $key ) {
		$id = wc_get_product_id_by_sku( $key );
		return $id ? (int) $id : ( ctype_digit( $key ) && wc_get_product( (int) $key ) ? (int) $key : 0 );
	}

	/**
	 * Add one video to a product the current user may edit. A video it already has is not added twice.
	 *
	 * @return bool
	 */
	public static function add( $id, $url, $title = '' ) {
		$product = $id ? wc_get_product( $id ) : null;
		if ( ! $product || ! $url || ( get_current_user_id() && ! current_user_can( 'edit_post', $id ) ) ) {
			return false;
		}
		$videos = ShopGlut_Module_Product_Video::stored( $product );
		if ( in_array( $url, wp_list_pluck( $videos, 'url' ), true ) ) {
			return false;
		}
		$videos[] = array( 'url' => $url, 'title' => $title, 'poster' => '', 'image' => 0 );
		self::save( $product, $videos );
		return true;
	}

	private static function save( $product, $videos ) {
		$product->update_meta_data( '_sg_videos', array_values( $videos ) );
		$product->delete_meta_data( ShopGlut_Module_Product_Video::META );
		$product->save();
	}

	/**
	 * Add videos from lines of "SKU or product ID, video address, caption".
	 *
	 * @param string $text Lines.
	 * @return array added, skipped (line numbers).
	 */
	public static function import_lines( $text ) {
		$added   = 0;
		$skipped = array();
		foreach ( array_slice( preg_split( '/\R/', (string) $text ), 0, 2000 ) as $n => $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$cells = array_map( 'trim', str_getcsv( $line, ',', '"', '' ) );
			$url   = esc_url_raw( $cells[1] ?? '', array( 'http', 'https' ) );
			if ( self::add( self::find( $cells[0] ), $url, sanitize_text_field( $cells[2] ?? '' ) ) ) {
				++$added;
			} else {
				$skipped[] = $n + 1;
			}
		}
		return array( 'added' => $added, 'skipped' => $skipped );
	}

	/** Upload video files named after a SKU or product ID ("SKU.mp4", "SKU__2.mp4") and attach each. */
	private function upload_files() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$added   = 0;
		$skipped = array();
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Checked by the caller; WordPress checks the file.
		$files = $_FILES['sg_video_files'] ?? array( 'name' => array() );
		foreach ( (array) $files['name'] as $i => $name ) {
			if ( '' === (string) $name ) {
				continue;
			}
			$name = sanitize_file_name( wp_unslash( $name ) );
			$id   = self::find( preg_replace( '/__\d+$/', '', pathinfo( $name, PATHINFO_FILENAME ) ) );
			if ( ! $id || ! current_user_can( 'edit_post', $id ) || ! preg_match( '/\.(mp4|m4v|webm|ogv|mov)$/i', $name ) ) {
				$skipped[] = $name;
				continue;
			}
			$_FILES['sg_one'] = array( 'name' => $name, 'type' => $files['type'][ $i ], 'tmp_name' => $files['tmp_name'][ $i ], 'error' => $files['error'][ $i ], 'size' => $files['size'][ $i ] );
			$attachment       = media_handle_upload( 'sg_one', $id );
			if ( is_wp_error( $attachment ) || ! self::add( $id, (string) wp_get_attachment_url( $attachment ) ) ) {
				$skipped[] = $name;
			} else {
				++$added;
			}
		}
		// phpcs:enable
		return array( 'added' => $added, 'skipped' => $skipped );
	}

	private static function result( $result ) {
		/* translators: 1: number added, 2: lines or files skipped. */
		ShopGlut_Screen::note( sprintf( __( '%1$d videos added. Skipped: %2$s', 'shopglut' ), $result['added'], $result['skipped'] ? implode( ', ', $result['skipped'] ) : '0' ) );
	}

	private static function posted() {
		// Each screen checks the nonce itself, right after this.
		return isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && current_user_can( 'manage_woocommerce' );
	}

	public function bulk_page() {
		if ( self::posted() ) {
			check_admin_referer( 'sg_video_tools' );
			$text = isset( $_POST['sg_video_lines'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sg_video_lines'] ) ) : '';
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- A temporary upload; read only.
			if ( ! empty( $_FILES['sg_video_csv']['tmp_name'] ) && is_uploaded_file( $_FILES['sg_video_csv']['tmp_name'] ) ) {
				$text .= "\n" . sanitize_textarea_field( (string) file_get_contents( $_FILES['sg_video_csv']['tmp_name'], false, null, 0, MB_IN_BYTES ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions
			}
			if ( '' !== trim( $text ) ) {
				self::result( self::import_lines( $text ) );
			}
			if ( ! empty( $_FILES['sg_video_files']['name'][0] ) && current_user_can( 'upload_files' ) ) {
				self::result( $this->upload_files() );
			}
		}
		echo '<form method="post" enctype="multipart/form-data"><div class="sg-ui-body">';
		wp_nonce_field( 'sg_video_tools' );
		ShopGlut_Screen::card( __( 'By address', 'shopglut' ), __( 'One video per line: SKU or product ID, video address, optional caption.', 'shopglut' ), 'is-half' );
		echo '<p><textarea aria-label="' . esc_attr__( 'By address', 'shopglut' ) . '" name="sg_video_lines" rows="10" class="large-text code" placeholder="woo-cap,https://youtu.be/…"></textarea></p>';
		echo '<label class="sg-ui-field"><span>' . esc_html__( 'Or a CSV / TXT file with the same columns:', 'shopglut' ) . '</span><input type="file" name="sg_video_csv" accept=".csv,.txt,text/csv,text/plain"></label>';
		ShopGlut_Screen::card( __( 'Video files', 'shopglut' ), __( 'Name each file after the SKU or product ID, for example woo-cap.mp4, and woo-cap__2.mp4 for a second one.', 'shopglut' ), 'is-half' );
		/* translators: %s: size. */
		echo '<p><input type="file" name="sg_video_files[]" accept="video/*" multiple aria-label="' . esc_attr__( 'Video files', 'shopglut' ) . '"></p><p class="description">' . esc_html( sprintf( __( 'All together at most %s.', 'shopglut' ), size_format( wp_max_upload_size() ) ) ) . '</p>';
		ShopGlut_Screen::end_card();
		echo '</div><p style="margin-top:20px"><button class="button button-primary">' . esc_html__( 'Add videos', 'shopglut' ) . '</button></p></form>';
	}

	/**
	 * Remove the videos of products and of their variations. Files stay in the Media Library.
	 *
	 * @param int[] $ids Products.
	 * @return int Products changed.
	 */
	public static function remove( $ids ) {
		$done = 0;
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$had = (bool) ShopGlut_Module_Product_Video::stored( $product );
			foreach ( $product->is_type( 'variable' ) ? $product->get_children() : array() as $child ) {
				if ( '' !== (string) get_post_meta( $child, ShopGlut_Module_Product_Video::META, true ) ) {
					delete_post_meta( $child, ShopGlut_Module_Product_Video::META );
					$had = true;
				}
			}
			if ( $had ) {
				$product->delete_meta_data( '_sg_videos' );
				$product->delete_meta_data( ShopGlut_Module_Product_Video::META );
				$product->save();
				++$done;
			}
		}
		return $done;
	}

	public function remove_page() {
		if ( self::posted() ) {
			check_admin_referer( 'sg_video_tools' );
			if ( ! empty( $_POST['sg_video_sure'] ) ) {
				$done = self::remove( wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['sg_video_ids'] ?? '' ) ) ) );
				/* translators: %d: products. */
				ShopGlut_Screen::note( sprintf( __( 'Videos removed from %d products.', 'shopglut' ), $done ) );
			}
		}
		ShopGlut_Screen::card( __( 'Remove videos', 'shopglut' ), __( 'Removes the videos from the products you list, and from their variations. Files stay in the Media Library. This cannot be undone.', 'shopglut' ) );
		echo '<form method="post">';
		wp_nonce_field( 'sg_video_tools' );
		echo '<label class="sg-ui-field"><span>' . esc_html__( 'Product IDs', 'shopglut' ) . '</span><input type="text" name="sg_video_ids" class="regular-text" placeholder="12, 15, 20" required></label><p><label><input type="checkbox" name="sg_video_sure" value="1" required> ' . esc_html__( 'Yes, remove them', 'shopglut' ) . '</label></p><p><button class="button is-danger">' . esc_html__( 'Remove videos', 'shopglut' ) . '</button></p></form>';
	}

	public function columns( $columns ) {
		$columns[ self::COLUMN ] = __( 'Videos (ShopGlut)', 'shopglut' );
		return $columns;
	}

	public function mapping( $columns ) {
		$columns[ __( 'Videos (ShopGlut)', 'shopglut' ) ] = self::COLUMN;
		return $columns;
	}

	/** One video per line: address|caption|cover|picture|description|date. */
	public function export( $value, $product ) {
		$videos = $product->is_type( 'variation' )
			? array_filter( array( array( 'url' => (string) $product->get_meta( ShopGlut_Module_Product_Video::META ) ) ), static function ( $v ) { return '' !== $v['url']; } )
			: ShopGlut_Module_Product_Video::stored( $product );
		$lines  = array();
		foreach ( $videos as $video ) {
			$parts = array();
			foreach ( self::PARTS as $part ) {
				$parts[] = str_replace( array( '|', "\r", "\n" ), ' ', (string) ( empty( $video[ $part ] ) ? '' : $video[ $part ] ) );
			}
			$lines[] = rtrim( implode( '|', $parts ), '|' );
		}
		return implode( "\n", $lines );
	}

	/** An empty cell leaves the product's videos as they are. */
	public function import( $product, $data ) {
		$cell = trim( (string) ( $data[ self::COLUMN ] ?? '' ) );
		if ( '' === $cell || ! $product instanceof WC_Product ) {
			return $product;
		}
		$videos = array();
		foreach ( preg_split( '/\R|\\\\n/', $cell ) as $line ) {
			$parts = array_combine( self::PARTS, array_pad( array_slice( explode( '|', $line ), 0, count( self::PARTS ) ), count( self::PARTS ), '' ) );
			$url   = esc_url_raw( trim( $parts['url'] ), array( 'http', 'https' ) );
			if ( $url ) {
				$videos[] = array(
					'url'         => $url,
					'title'       => sanitize_text_field( $parts['title'] ),
					'poster'      => esc_url_raw( trim( $parts['poster'] ), array( 'http', 'https' ) ),
					'image'       => absint( $parts['image'] ),
					'description' => sanitize_text_field( $parts['description'] ),
					'date'        => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $parts['date'] ) ? $parts['date'] : '',
				);
			}
		}
		if ( ! $videos ) {
			return $product;
		}
		if ( $product->is_type( 'variation' ) ) {
			$product->update_meta_data( ShopGlut_Module_Product_Video::META, $videos[0]['url'] );
		} else {
			$product->update_meta_data( '_sg_videos', $videos );
			$product->delete_meta_data( ShopGlut_Module_Product_Video::META );
		}
		return $product;
	}

	/** A file deleted from the Media Library leaves the products that used it. */
	public function forget( $attachment ) {
		global $wpdb;
		$url = (string) wp_get_attachment_url( $attachment );
		if ( ! $url || ! ( wp_attachment_is( 'video', $attachment ) || wp_attachment_is( 'image', $attachment ) ) ) {
			return;
		}
		// Addresses as this plugin saves them; a cover may be a smaller size of the picture.
		$stem  = preg_replace( '/\.\w+$/', '', $url );
		$match = '~^' . preg_quote( $stem, '~' ) . '(-\d+x\d+|-scaled)?\.\w+(\.webp)?$~';
		$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ('_sg_videos','_sg_video_url','_sg_featured_video') AND (meta_value LIKE %s OR meta_value LIKE %s)", '%' . $wpdb->esc_like( wp_basename( $stem ) ) . '%', '%' . $wpdb->esc_like( 'i:' . (int) $attachment . ';' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$is    = static function ( $value ) use ( $url, $match ) {
			return $value === $url || preg_match( $match, (string) $value );
		};
		$video = wp_attachment_is( 'video', $attachment );
		foreach ( $ids as $id ) {
			foreach ( array( ShopGlut_Module_Product_Video::META, '_sg_featured_video' ) as $key ) {
				if ( $video && get_post_meta( $id, $key, true ) === $url ) {
					delete_post_meta( $id, $key );
				}
			}
			$list = get_post_meta( $id, '_sg_videos', true );
			if ( ! is_array( $list ) ) {
				continue;
			}
			$new = array();
			foreach ( $list as $item ) {
				if ( $video && ( $item['url'] ?? '' ) === $url ) {
					continue;
				}
				if ( ! $video && ! empty( $item['poster'] ) && $is( $item['poster'] ) ) {
					$item['poster'] = '';
				}
				if ( ! $video && (int) ( $item['image'] ?? 0 ) === (int) $attachment ) {
					$item['image'] = 0;
				}
				$new[] = $item;
			}
			if ( $new !== $list ) {
				update_post_meta( $id, '_sg_videos', $new );
			}
		}
	}
}
