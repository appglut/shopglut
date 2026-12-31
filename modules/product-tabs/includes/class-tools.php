<?php
/**
 * Product Tabs tools: import / export of saved tabs (in the module's Settings), tab data in the product CSV.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Tabs_Tools class.
 */
class ShopGlut_Product_Tabs_Tools {

	/** Product meta that holds arrays, so the CSV needs it as JSON. */
	const PRODUCT_META = array( '_sg_product_tabs', '_sg_tab_overrides', '_sg_product_tab_ids', '_sg_hidden_tabs' );

	public function __construct() {
		add_action( 'admin_post_sg_tabs_export', array( $this, 'export' ) );
		add_action( 'wp_ajax_sg_tabs_import', array( $this, 'import_upload' ) );
		add_filter( 'woocommerce_product_export_meta_value', array( $this, 'csv_export' ), 10, 2 );
		add_filter( 'woocommerce_product_import_pre_insert_product_object', array( $this, 'csv_import' ), 10, 2 );
	}

	/** The "Import and export" part of the Settings. A button and a script, not a form: it is inside the settings form. */
	public static function panel() {
		echo '<p><a class="agf-btn agf-btn-secondary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sg_tabs_export' ), 'sg_tabs_export' ) ) . '">' . esc_html__( 'Export your tabs', 'shopglut' ) . '</a></p>';
		echo '<p class="agf-desc">' . esc_html__( 'A file with every tab you made, for another store or as a backup.', 'shopglut' ) . '</p>';
		echo '<p style="margin-top:20px"><label>' . esc_html__( 'File with tabs', 'shopglut' ) . '<br><input type="file" id="sgpt-file" accept=".json,application/json"></label></p>';
		echo '<p><button type="button" class="agf-btn agf-btn-secondary" id="sgpt-import" data-nonce="' . esc_attr( wp_create_nonce( 'sg_tabs_import' ) ) . '">' . esc_html__( 'Import tabs', 'shopglut' ) . '</button> <span id="sgpt-import-note" role="status"></span></p>';
		echo '<p class="agf-desc">' . esc_html__( 'Imported tabs are hidden until you show them: Templates, Customize, Tabs. Category and tag choices match only on the same store.', 'shopglut' ) . '</p>';
	}

	/** Saved tabs as an array. */
	public static function export_data() {
		$out = array();
		foreach ( get_posts( array( 'post_type' => ShopGlut_Module_Product_Tabs::POST_TYPE, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 500 ) ) as $post ) {
			$out[] = apply_filters( 'shopglut_product_tab_export', array( 'title' => $post->post_title, 'content' => $post->post_content, 'order' => $post->menu_order, 'data' => ShopGlut_Module_Product_Tabs::tab_data( $post->ID ) ), $post );
		}
		return $out;
	}

	/**
	 * Create draft tabs from exported data.
	 *
	 * @param mixed $items Items.
	 * @return int[] New IDs.
	 */
	public static function import_data( $items ) {
		$made = array();
		foreach ( array_slice( (array) $items, 0, 500 ) as $item ) {
			if ( ! is_array( $item ) || empty( $item['title'] ) ) {
				continue;
			}
			$id = wp_insert_post( wp_slash( array( 'post_type' => ShopGlut_Module_Product_Tabs::POST_TYPE, 'post_status' => 'draft', 'post_title' => sanitize_text_field( $item['title'] ), 'post_content' => wp_kses( (string) ( $item['content'] ?? '' ), ShopGlut_Product_Rules::allowed_html() ), 'menu_order' => (int) ( $item['order'] ?? 0 ) ) ) );
			if ( $id ) {
				update_post_meta( $id, ShopGlut_Module_Product_Tabs::META, wp_slash( ShopGlut_Module_Product_Tabs::clean_data( (array) ( $item['data'] ?? array() ) ) ) );
				do_action( 'shopglut_product_tab_imported', $id, $item );
				$made[] = $id;
			}
		}
		return $made;
	}

	public function export() {
		check_admin_referer( 'sg_tabs_export' );
		if ( ! current_user_can( ShopGlut_Admin::cap( 'module:product-tabs' ) ) ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=product-tabs.json' );
		echo wp_json_encode( self::export_data() );
		exit;
	}

	/** AJAX: import a file. */
	public function import_upload() {
		check_ajax_referer( 'sg_tabs_import', 'nonce' );
		if ( ! current_user_can( ShopGlut_Admin::cap( 'module:product-tabs' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'shopglut' ) ), 403 );
		}
		$file = isset( $_FILES['file']['tmp_name'] ) ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a path PHP made; checked by is_uploaded_file().
		$made = array();
		if ( $file && is_uploaded_file( $file ) && filesize( $file ) < 2 * MB_IN_BYTES ) {
			$made = self::import_data( json_decode( (string) file_get_contents( $file ), true ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( ! $made ) {
			wp_send_json_error( array( 'message' => __( 'No tabs were found in this file.', 'shopglut' ) ) );
		}
		/* translators: %d: number of tabs. */
		wp_send_json_success( array( 'message' => sprintf( _n( '%d tab imported.', '%d tabs imported.', count( $made ), 'shopglut' ), count( $made ) ) ) );
	}

	public function csv_export( $value, $meta ) {
		return in_array( $meta->key, self::PRODUCT_META, true ) && is_array( $value ) ? wp_json_encode( $value ) : $value;
	}

	public function csv_import( $product, $data ) {
		foreach ( (array) ( $data['meta_data'] ?? array() ) as $meta ) {
			if ( in_array( $meta['key'], self::PRODUCT_META, true ) && is_string( $meta['value'] ) ) {
				$list = json_decode( $meta['value'], true );
				if ( is_array( $list ) ) {
					array_walk_recursive(
						$list,
						static function ( &$v ) {
							$v = is_string( $v ) ? wp_kses( $v, ShopGlut_Product_Rules::allowed_html() ) : $v;
						}
					);
					$product->update_meta_data( $meta['key'], $list );
				}
			}
		}
		return $product;
	}
}
