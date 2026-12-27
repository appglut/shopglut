<?php
/**
 * Store Locator admin: store details, and CSV import / export.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Store_Locator_Admin class.
 */
class ShopGlut_Store_Locator_Admin {

	private $module;

	/** CSV columns. */
	const COLUMNS = array( 'name', 'address', 'phone', 'email', 'website', 'lat', 'lng', 'categories', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun', 'about', 'closed', 'holidays' );

	public function __construct( $module ) {
		$this->module = $module;
		$type         = ShopGlut_Module_Store_Locator::POST_TYPE;
		add_action( 'add_meta_boxes_' . $type, array( $this, 'meta_boxes' ) );
		add_action( 'save_post_' . $type, array( $this, 'save' ) );
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_sg_stores_export', array( $this, 'export' ) );
	}

	public function meta_boxes( $post ) {
		add_meta_box( 'sgstore', __( 'Store details', 'shopglut' ), array( $this, 'box' ), $post->post_type, 'normal', 'high' );
	}

	public function box( $post ) {
		$d = ShopGlut_Module_Store_Locator::store_data( $post->ID );
		wp_nonce_field( 'sgstore_save', 'sgstore_nonce' );
		$fields = array( 'address' => __( 'Address', 'shopglut' ), 'phone' => __( 'Phone', 'shopglut' ), 'email' => __( 'Email', 'shopglut' ), 'website' => __( 'Website', 'shopglut' ), 'lat' => __( 'Latitude', 'shopglut' ), 'lng' => __( 'Longitude', 'shopglut' ), 'hours_text' => __( 'Short hours note', 'shopglut' ) );
		foreach ( $fields as $key => $label ) {
			echo '<p><label style="display:inline-block;width:130px">' . esc_html( $label ) . '</label><input type="text" class="regular-text" name="sgstore[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $d[ $key ] ) . '"></p>';
		}
		echo '<p class="description">' . esc_html__( 'Latitude and longitude put the store on the map. In OpenStreetMap or Google Maps, right-click the spot to copy them.', 'shopglut' ) . '</p><h4>' . esc_html__( 'Opening hours', 'shopglut' ) . '</h4><p class="description">' . esc_html__( 'Like 09:00-18:00, or 09:00-13:00, 14:00-22:00. Empty means closed that day; leave every day empty to show no hours.', 'shopglut' ) . '</p>';
		echo '<p><label><input type="checkbox" name="sgstore[find]" value="1"> ' . esc_html__( 'When saving, find latitude and longitude from the address (asks OpenStreetMap)', 'shopglut' ) . '</label></p>';
		echo '<p><label><input type="checkbox" name="sgstore[closed]" value="1"' . checked( $d['closed'], 1, false ) . '> ' . esc_html__( 'Temporarily closed', 'shopglut' ) . '</label></p>';
		echo '<p><label style="display:inline-block;width:130px">' . esc_html__( 'Holidays', 'shopglut' ) . '</label><input type="text" class="regular-text" name="sgstore[holidays]" value="' . esc_attr( $d['holidays'] ) . '" placeholder="2026-12-25, 2027-01-01"></p>';
		global $wp_locale;
		foreach ( ShopGlut_Module_Store_Locator::DAYS as $i => $day ) {
			echo '<p style="margin:4px 0"><label style="display:inline-block;width:130px">' . esc_html( $wp_locale->get_weekday( ( $i + 1 ) % 7 ) ) . '</label><input type="text" name="sgstore[hours][' . esc_attr( $day ) . ']" value="' . esc_attr( $d['hours'][ $day ] ) . '"></p>';
		}
	}

	public function save( $post_id ) {
		if ( ! isset( $_POST['sgstore_nonce'], $_POST['sgstore'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sgstore_nonce'] ), 'sgstore_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw  = (array) wp_unslash( $_POST['sgstore'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_data() sanitizes.
		$data = ShopGlut_Module_Store_Locator::clean_data( $raw );
		if ( ! empty( $raw['find'] ) ) {
			$found = ShopGlut_Module_Store_Locator::geocode( $data['address'] );
			if ( $found ) {
				list( $data['lat'], $data['lng'] ) = $found;
			}
		}
		update_post_meta( $post_id, ShopGlut_Module_Store_Locator::META, wp_slash( $data ) );
	}

	public function menu() {
		ShopGlut_Admin::add_list( 'store-locator', __( 'Store categories', 'shopglut' ), 'manage_categories', 'edit-tags.php?taxonomy=' . ShopGlut_Module_Store_Locator::TAX . '&post_type=' . ShopGlut_Module_Store_Locator::POST_TYPE );
		ShopGlut_Admin::add_page( 'store-locator', __( 'Import / export', 'shopglut' ), 'edit_others_pages', 'sg-stores-transfer', array( $this, 'page' ), 'import-export' );
	}

	/** Stores as CSV rows, header first. */
	public function export_rows() {
		$rows = array( self::COLUMNS );
		foreach ( get_posts( array( 'post_type' => ShopGlut_Module_Store_Locator::POST_TYPE, 'post_status' => 'publish', 'numberposts' => 5000 ) ) as $post ) {
			$d     = ShopGlut_Module_Store_Locator::store_data( $post->ID );
			$terms = get_the_terms( $post, ShopGlut_Module_Store_Locator::TAX );
			$row   = array( $post->post_title, $d['address'], $d['phone'], $d['email'], $d['website'], (string) $d['lat'], (string) $d['lng'], is_array( $terms ) ? implode( '; ', wp_list_pluck( $terms, 'name' ) ) : '' );
			foreach ( ShopGlut_Module_Store_Locator::DAYS as $day ) {
				$row[] = $d['hours'][ $day ];
			}
			$row[]  = wp_strip_all_tags( $post->post_content );
			$row[]  = $d['closed'] ? '1' : '';
			$row[]  = $d['holidays'];
			$rows[] = array_map(
				static function ( $cell ) {
					// A leading = + @ would run as a formula; a leading minus is left alone for coordinates.
					return preg_match( '/^[=+@\t\r]|^-(?![\d.])/', (string) $cell ) ? "'" . $cell : (string) $cell;
				},
				$row
			);
		}
		return $rows;
	}

	/**
	 * Read CSV text into store rows keyed by column name. The first line must name the columns.
	 *
	 * @param string $text CSV.
	 * @return array[]
	 */
	public static function parse_csv( $text ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- An in-memory stream to parse CSV text; no file is touched.
		$stream = fopen( 'php://temp', 'r+' );
		fwrite( $stream, preg_replace( '/^\xEF\xBB\xBF/', '', (string) $text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		rewind( $stream );
		$head = array_map( 'strtolower', array_map( 'trim', (array) fgetcsv( $stream, 0, ',', '"', '' ) ) );
		$out  = array();
		while ( false !== ( $cells = fgetcsv( $stream, 0, ',', '"', '' ) ) && count( $out ) < 2000 ) { // phpcs:ignore WordPress.CodeAnalysis
			$row = array();
			foreach ( $head as $i => $name ) {
				if ( in_array( $name, self::COLUMNS, true ) ) {
					$row[ $name ] = (string) ( $cells[ $i ] ?? '' );
				}
			}
			if ( ! empty( $row['name'] ) ) {
				$out[] = $row;
			}
		}
		fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return $out;
	}

	/**
	 * Create stores from rows.
	 *
	 * @param array[] $rows Rows.
	 * @return int[] New IDs.
	 */
	public function import( $rows ) {
		$made = array();
		foreach ( $rows as $row ) {
			$id = wp_insert_post( wp_slash( array( 'post_type' => ShopGlut_Module_Store_Locator::POST_TYPE, 'post_status' => 'publish', 'post_title' => sanitize_text_field( $row['name'] ), 'post_content' => sanitize_textarea_field( $row['about'] ?? '' ) ) ) );
			if ( ! $id ) {
				continue;
			}
			$row['hours'] = array_intersect_key( $row, array_flip( ShopGlut_Module_Store_Locator::DAYS ) );
			update_post_meta( $id, ShopGlut_Module_Store_Locator::META, wp_slash( ShopGlut_Module_Store_Locator::clean_data( $row ) ) );
			$names = array_filter( array_map( 'sanitize_text_field', explode( ';', $row['categories'] ?? '' ) ) );
			if ( $names ) {
				wp_set_object_terms( $id, array_map( 'trim', $names ), ShopGlut_Module_Store_Locator::TAX );
			}
			$made[] = $id;
		}
		return $made;
	}

	public function export() {
		check_admin_referer( 'sg_stores_export' );
		if ( ! current_user_can( 'edit_others_pages' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=stores.csv' );
		$out = fopen( 'php://output', 'w' );
		foreach ( $this->export_rows() as $row ) {
			fputcsv( $out, $row, ',', '"', '' );
		}
		exit;
	}

	public function page() {
		ShopGlut_Screen::open( __( 'Import and export stores', 'shopglut' ), '', ShopGlut_Screen::button( wp_nonce_url( admin_url( 'admin-post.php?action=sg_stores_export' ), 'sg_stores_export' ), __( 'Export CSV', 'shopglut' ), true ) );
		if ( isset( $_POST['sg_stores_csv'] ) && current_user_can( 'edit_others_pages' ) && check_admin_referer( 'sg_stores_import' ) ) {
			/* translators: %d: number of stores. */
			ShopGlut_Screen::note( sprintf( __( '%d stores added.', 'shopglut' ), count( $this->import( self::parse_csv( wp_unslash( $_POST['sg_stores_csv'] ) ) ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- import() sanitizes each cell.
		}
		ShopGlut_Screen::card( __( 'Add stores from a CSV', 'shopglut' ), __( 'Paste CSV. The first line names the columns:', 'shopglut' ) );
		echo '<p><code>' . esc_html( implode( ',', self::COLUMNS ) ) . '</code></p><form method="post">';
		wp_nonce_field( 'sg_stores_import' );
		echo '<p><textarea name="sg_stores_csv" rows="10" class="large-text code" aria-label="' . esc_attr__( 'Stores as CSV', 'shopglut' ) . '"></textarea></p><button class="button button-primary">' . esc_html__( 'Add these stores', 'shopglut' ) . '</button></form>';
		ShopGlut_Screen::close();
	}
}
