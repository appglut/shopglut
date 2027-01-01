<?php
/**
 * The Import / export tab of a module: its product data as a CSV file, inside ShopGlut.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Csv class.
 */
class ShopGlut_Csv {

	/** @var array[] Module ID => options. */
	private static $modules = array();

	/**
	 * Give a module the tab. Keys: columns (callable: key => heading), get (callable: product, key -> cell),
	 * set (callable: product, key => cell; only filled cells), variations (bool).
	 *
	 * @param string $module Module ID.
	 * @param array  $o      Options.
	 */
	public static function register( $module, $o ) {
		self::$modules[ $module ] = $o + array( 'variations' => false );
		add_action( 'admin_menu', static function () use ( $module ) {
			ShopGlut_Admin::add_tab( $module, __( 'Import / export', 'shopglut' ), 'edit_products', 'csv', static function () use ( $module ) {
				self::screen( $module );
			} );
		}, 101 );
		add_action( 'admin_post_sg_csv_export_' . $module, static function () use ( $module ) {
			self::export( $module );
		} );
		add_action( 'admin_post_sg_csv_import_' . $module, static function () use ( $module ) {
			self::import( $module );
		} );
	}

	private static function screen( $module ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- shows numbers only.
		if ( isset( $_GET['sg_done'] ) ) {
			/* translators: 1: products changed, 2: rows skipped. */
			ShopGlut_Screen::note( sprintf( __( '%1$d products updated, %2$d rows skipped.', 'shopglut' ), absint( $_GET['sg_done'] ), absint( $_GET['sg_skipped'] ?? 0 ) ) );
		}
		// phpcs:enable
		ShopGlut_Screen::open( __( 'Import / export', 'shopglut' ), __( 'A CSV file with one row per product. Rows are matched by ID, then by SKU.', 'shopglut' ) );
		ShopGlut_Screen::card( __( 'Export', 'shopglut' ) );
		echo '<p>' . ShopGlut_Screen::button( wp_nonce_url( admin_url( 'admin-post.php?action=sg_csv_export_' . $module ), 'sg_csv_' . $module ), __( 'Download CSV', 'shopglut' ), true ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by button().
		ShopGlut_Screen::card( __( 'Import', 'shopglut' ), __( 'An empty cell changes nothing. Keep the headings of the exported file.', 'shopglut' ) );
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( 'sg_csv_import_' . $module ) . '">';
		wp_nonce_field( 'sg_csv_' . $module );
		echo '<p><input type="file" name="file" accept=".csv,text/csv" required> <button class="button button-primary">' . esc_html__( 'Import CSV', 'shopglut' ) . '</button></p></form>';
		ShopGlut_Screen::close();
	}

	/** After the nonce check of the caller. */
	private static function check() {
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 0 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}
	}

	/** A cell a spreadsheet would run as a formula gets a quote before it. */
	private static function safe( $value ) {
		$value = (string) $value;
		return '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) && ! is_numeric( $value ) ? "'" . $value : $value;
	}

	private static function unsafe( $value ) {
		return strlen( $value ) > 1 && "'" === $value[0] && false !== strpos( "=+-@\t\r", $value[1] ) ? substr( $value, 1 ) : $value;
	}

	private static function export( $module ) {
		check_admin_referer( 'sg_csv_' . $module );
		self::check();
		$o       = self::$modules[ $module ];
		$columns = (array) call_user_func( $o['columns'] );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=shopglut-' . $module . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $out, array_merge( array( 'ID', 'SKU', 'Name' ), array_values( $columns ) ), ',', '"', '' );
		$page = 1;
		do {
			$ids = get_posts( array( 'post_type' => $o['variations'] ? array( 'product', 'product_variation' ) : 'product', 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ), 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'posts_per_page' => 200, 'paged' => $page++ ) );
			foreach ( $ids as $id ) {
				$product = wc_get_product( $id );
				if ( ! $product || ! current_user_can( 'edit_post', $product->get_parent_id() ? $product->get_parent_id() : $id ) ) {
					continue;
				}
				$row = array( $id, self::safe( $product->get_sku( 'edit' ) ), self::safe( $product->get_name() ) );
				foreach ( array_keys( $columns ) as $key ) {
					$row[] = self::safe( call_user_func( $o['get'], $product, $key ) );
				}
				fputcsv( $out, $row, ',', '"', '' );
			}
		} while ( 200 === count( $ids ) );
		exit;
	}

	private static function import( $module ) {
		check_admin_referer( 'sg_csv_' . $module );
		self::check();
		$o     = self::$modules[ $module ];
		$done  = 0;
		$skip  = 0;
		$path  = isset( $_FILES['file']['tmp_name'] ) ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a path PHP made; checked below.
		$file  = $path && is_uploaded_file( $path ) ? fopen( $path, 'r' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$head  = $file ? fgetcsv( $file, 0, ',', '"', '' ) : false;
		if ( $head ) {
			$head[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $head[0] );
			$keys    = array_flip( (array) call_user_func( $o['columns'] ) );
			while ( false !== ( $row = fgetcsv( $file, 0, ',', '"', '' ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
				$id    = 0;
				$sku   = '';
				$cells = array();
				foreach ( $head as $i => $heading ) {
					$value = self::unsafe( trim( (string) ( $row[ $i ] ?? '' ) ) );
					if ( 'ID' === $heading ) {
						$id = absint( $value );
					} elseif ( 'SKU' === $heading ) {
						$sku = $value;
					} elseif ( isset( $keys[ $heading ] ) && '' !== $value ) {
						$cells[ $keys[ $heading ] ] = $value;
					}
				}
				$product = $id ? wc_get_product( $id ) : null;
				// An ID of another store points at another product: the SKU must agree when both are there.
				if ( ! $product || ( '' !== $sku && $product->get_sku( 'edit' ) !== $sku ) ) {
					$product = '' !== $sku ? wc_get_product( wc_get_product_id_by_sku( $sku ) ) : null;
				}
				if ( ! $cells || ! $product || ! current_user_can( 'edit_post', $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) ) {
					++$skip;
					continue;
				}
				call_user_func( $o['set'], $product, $cells );
				++$done;
			}
		}
		if ( $file ) {
			fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		wp_safe_redirect( ShopGlut_Admin::tab_url( $module, 'csv', array( 'sg_done' => $done, 'sg_skipped' => $skip ) ) );
		exit;
	}
}
