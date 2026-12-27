<?php
/**
 * Product Tabs tools: drag ordering of tabs, import / export of saved tabs, tab data in the product CSV.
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
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_post_sg_tabs_order', array( $this, 'save_order' ) );
		add_action( 'admin_post_sg_tabs_export', array( $this, 'export' ) );
		add_action( 'admin_post_sg_tabs_import', array( $this, 'import_upload' ) );
		add_filter( 'woocommerce_product_export_meta_value', array( $this, 'csv_export' ), 10, 2 );
		add_filter( 'woocommerce_product_import_pre_insert_product_object', array( $this, 'csv_import' ), 10, 2 );
	}

	public function menu() {
		ShopGlut_Admin::add_page( 'product-tabs', __( 'Tab order and tools', 'shopglut' ), 'manage_woocommerce', 'sg-tab-order', array( $this, 'page' ), 'tab-order' );
	}

	/** Standard and saved tabs in their current order: key => array( name, position ). */
	public static function rows() {
		$order = (array) get_option( 'shopglut_tab_default_order', array() );
		$rows  = array();
		foreach ( array(
			'description'            => array( __( 'Description', 'shopglut' ), 'description', 10 ),
			'additional_information' => array( __( 'Additional information', 'shopglut' ), 'additional', 20 ),
			'reviews'                => array( __( 'Reviews', 'shopglut' ), 'reviews', 30 ),
		) as $key => $info ) {
			$set          = (string) ( $order[ $key ] ?? shopglut_get_module_setting( 'product-tabs', 'priority_' . $info[1], '' ) );
			$rows[ $key ] = array( $info[0], '' === trim( $set ) ? $info[2] : absint( $set ) );
		}
		foreach ( (array) get_option( 'shopglut_tab_seen', array() ) as $key => $info ) {
			$rows[ 'ext_' . $key ] = array( $info['title'] . ' (' . __( 'other plugin', 'shopglut' ) . ')', absint( $order[ 'ext_' . $key ] ?? $info['priority'] ) );
		}
		foreach ( ShopGlut_Product_Rules::published( ShopGlut_Module_Product_Tabs::POST_TYPE ) as $post ) {
			$rows[ 'saved_' . $post->ID ] = array( $post->post_title, ShopGlut_Module_Product_Tabs::tab_data( $post->ID )['priority'] );
		}
		uasort(
			$rows,
			static function ( $a, $b ) {
				return $a[1] <=> $b[1];
			}
		);
		return $rows;
	}

	/**
	 * Store a new order: positions 10, 20, 30...
	 *
	 * @param string[] $keys Keys of rows(), first to last.
	 */
	public static function apply_order( $keys ) {
		$known    = self::rows();
		$defaults = array();
		$at       = 0;
		foreach ( $keys as $key ) {
			if ( ! isset( $known[ $key ] ) ) {
				continue;
			}
			$at += 10;
			if ( 0 === strpos( $key, 'saved_' ) ) {
				$id               = (int) substr( $key, 6 );
				$data             = ShopGlut_Module_Product_Tabs::tab_data( $id );
				$data['priority'] = $at;
				$data['place']    = '';
				update_post_meta( $id, ShopGlut_Module_Product_Tabs::META, wp_slash( $data ) );
			} else {
				$defaults[ $key ] = $at;
			}
		}
		update_option( 'shopglut_tab_default_order', $defaults );
	}

	public function page() {
		wp_enqueue_script( 'jquery-ui-sortable' );
		$action = esc_url( admin_url( 'admin-post.php' ) );
		ShopGlut_Screen::open( __( 'Tab order and tools', 'shopglut' ) );
		ShopGlut_Screen::card( __( 'Order of the tabs', 'shopglut' ), __( 'Drag the tabs into the order you want and save. This order replaces the position settings.', 'shopglut' ) );
		echo '<form method="post" action="' . $action . '"><input type="hidden" name="action" value="sg_tabs_order">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_nonce_field( 'sg_tabs_order' );
		echo '<ul id="sg-order" class="sg-ui-sort">';
		foreach ( self::rows() as $key => $row ) {
			echo '<li><span class="dashicons dashicons-menu" aria-hidden="true"></span> ' . esc_html( $row[0] ) . '<input type="hidden" name="order[]" value="' . esc_attr( $key ) . '"></li>';
		}
		echo '</ul><div class="sg-ui-row"><button class="button button-primary">' . esc_html__( 'Save order', 'shopglut' ) . '</button> <button class="button" name="reset" value="1">' . esc_html__( 'Use the position settings for the standard tabs', 'shopglut' ) . '</button></div></form>';
		echo '<script>jQuery(function($){$("#sg-order").sortable();});</script>';
		ShopGlut_Screen::card( __( 'Export saved tabs', 'shopglut' ), __( 'A file with every tab you made.', 'shopglut' ), 'is-half' );
		echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sg_tabs_export' ), 'sg_tabs_export' ) ) . '">' . esc_html__( 'Export saved tabs', 'shopglut' ) . '</a></p>';
		ShopGlut_Screen::card( __( 'Import saved tabs', 'shopglut' ), __( 'Imported tabs are drafts. Category and tag choices match only on the same store.', 'shopglut' ), 'is-half' );
		echo '<form method="post" enctype="multipart/form-data" action="' . $action . '"><input type="hidden" name="action" value="sg_tabs_import">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_nonce_field( 'sg_tabs_import' );
		echo '<p><input type="file" name="sg_tabs_file" accept=".json" aria-label="' . esc_attr__( 'File with tabs', 'shopglut' ) . '"></p><button class="button">' . esc_html__( 'Import', 'shopglut' ) . '</button></form>';
		ShopGlut_Screen::close();
	}

	private static function guard( $action ) {
		check_admin_referer( $action );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
	}

	private static function back() {
		wp_safe_redirect( ShopGlut_Admin::tab_url( 'product-tabs', 'tab-order' ) );
		exit;
	}

	public function save_order() {
		self::guard( 'sg_tabs_order' );
		if ( isset( $_POST['reset'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			delete_option( 'shopglut_tab_default_order' );
		} else {
			self::apply_order( array_map( 'sanitize_key', isset( $_POST['order'] ) ? (array) wp_unslash( $_POST['order'] ) : array() ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
		self::back();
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
		self::guard( 'sg_tabs_export' );
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=product-tabs.json' );
		echo wp_json_encode( self::export_data() );
		exit;
	}

	public function import_upload() {
		self::guard( 'sg_tabs_import' );
		$file = isset( $_FILES['sg_tabs_file']['tmp_name'] ) ? $_FILES['sg_tabs_file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- The nonce was checked at the start of this request.
		if ( $file && is_uploaded_file( $file ) && filesize( $file ) < 2 * MB_IN_BYTES ) {
			self::import_data( json_decode( (string) file_get_contents( $file ), true ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		self::back();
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
