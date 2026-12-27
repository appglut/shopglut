<?php
/**
 * ShopGlut → Subscribers: people who subscribed through a popup. Search, delete and CSV export.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Subscribers_Admin class.
 */
class ShopGlut_Subscribers_Admin {

	const SLUG = 'shopglut-subscribers';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'shopglut_admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_shopglut_subscribers_export', array( $this, 'export' ) );
		add_action( 'admin_post_shopglut_subscribers_delete', array( $this, 'delete' ) );
	}

	/**
	 * Capability.
	 *
	 * @return string
	 */
	private static function cap() {
		return ShopGlut_Admin::cap( 'module:popups' );
	}

	/**
	 * Add the page.
	 *
	 * @param string $parent Parent slug.
	 * @return void
	 */
	public function menu( $parent ) {
		add_submenu_page( $parent, __( 'Subscribers', 'shopglut' ), __( 'Subscribers', 'shopglut' ), self::cap(), 'admin.php?page=' . ShopGlut_Admin::module_slug( 'popups' ) . '&tab=subscribers' );
		ShopGlut_Admin::add_page( 'popups', __( 'Subscribers', 'shopglut' ), self::cap(), self::SLUG, array( $this, 'page' ), 'subscribers' );
	}

	/**
	 * The list.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		global $wpdb;
		$table = ShopGlut_Popups::table();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$per   = 50;
		$like = '%' . $wpdb->esc_like( $search ) . '%';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- custom table.
		if ( '' !== $search ) {
			$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE email LIKE %s OR name LIKE %s', $table, $like, $like ) );
			$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE email LIKE %s OR name LIKE %s ORDER BY id DESC LIMIT %d OFFSET %d', $table, $like, $like, $per, ( $paged - 1 ) * $per ), ARRAY_A );
		} else {
			$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
			$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d OFFSET %d', $table, $per, ( $paged - 1 ) * $per ), ARRAY_A );
		}
		// phpcs:enable
		$cells = array();
		foreach ( $rows as $row ) {
			$popup   = ShopGlut_Layouts::get( (int) $row['popup_id'] );
			$cells[] = array(
				esc_html( $row['email'] ),
				esc_html( $row['name'] ),
				$popup ? esc_html( $popup['name'] ) : '&ndash;',
				$row['consent'] ? '<span class="sg-ui-tag is-good">' . esc_html__( 'Yes', 'shopglut' ) . '</span>' : '<span class="sg-ui-tag">' . esc_html__( 'No', 'shopglut' ) . '</span>',
				$row['page_url'] ? '<a href="' . esc_url( $row['page_url'] ) . '" target="_blank" rel="noopener">' . esc_html( (string) wp_parse_url( $row['page_url'], PHP_URL_PATH ) ) . '</a>' : '&ndash;',
				esc_html( get_date_from_gmt( $row['created_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ),
				'<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=shopglut_subscribers_delete&id=' . (int) $row['id'] ), 'shopglut_subscribers_delete_' . (int) $row['id'] ) ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this subscriber?', 'shopglut' ) ) . '\')">' . esc_html__( 'Delete', 'shopglut' ) . '</a>',
			);
		}
		ShopGlut_Screen::open( __( 'Subscribers', 'shopglut' ), __( 'People who subscribed through a ShopGlut subscribe popup.', 'shopglut' ), ShopGlut_Screen::button( wp_nonce_url( admin_url( 'admin-post.php?action=shopglut_subscribers_export' ), 'shopglut_subscribers_export' ), __( 'Export CSV', 'shopglut' ), true ) );
		/* translators: %d: number of subscribers */
		ShopGlut_Screen::card( sprintf( _n( '%d subscriber', '%d subscribers', $total, 'shopglut' ), $total ) );
		echo '<form method="get" class="sg-ui-row"><input type="hidden" name="page" value="' . esc_attr( ShopGlut_Admin::module_slug( 'popups' ) ) . '"><input type="hidden" name="tab" value="subscribers"><input type="search" name="s" aria-label="' . esc_attr__( 'Search', 'shopglut' ) . '" value="' . esc_attr( $search ) . '"> <button class="button">' . esc_html__( 'Search', 'shopglut' ) . '</button></form>';
		ShopGlut_Screen::table( array( __( 'Email', 'shopglut' ), __( 'Name', 'shopglut' ), __( 'Popup', 'shopglut' ), __( 'Consent', 'shopglut' ), __( 'Page', 'shopglut' ), __( 'Date', 'shopglut' ), '' ), $cells, '' !== $search ? __( 'Nobody matches this search.', 'shopglut' ) : __( 'No subscribers yet.', 'shopglut' ) );
		$pages = (int) ceil( $total / $per );
		if ( $pages > 1 ) {
			$base = ShopGlut_Admin::tab_url( 'popups', 'subscribers', '' !== $search ? array( 's' => rawurlencode( $search ) ) : array() );
			echo '<div class="sg-ui-pages">' . wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', $base ), 'format' => '', 'current' => $paged, 'total' => $pages ) ) ) . '</div>';
		}
		ShopGlut_Screen::close();
	}

	/**
	 * CSV download.
	 *
	 * @return void
	 */
	public function export() {
		if ( ! current_user_can( self::cap() ) || ! check_admin_referer( 'shopglut_subscribers_export' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'shopglut' ) );
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT email, name, popup_id, consent, page_url, created_at FROM %i ORDER BY id ASC', ShopGlut_Popups::table() ), ARRAY_A );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=shopglut-subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fputcsv( $out, array( 'email', 'name', 'popup_id', 'consent', 'page_url', 'created_at_utc' ) );
		foreach ( $rows as $row ) {
			// Stop spreadsheet formula injection.
			fputcsv(
				$out,
				array_map(
					static function ( $v ) {
						return preg_match( '/^[=+\-@]/', (string) $v ) ? "'" . $v : $v;
					},
					$row
				)
			);
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Delete one subscriber.
	 *
	 * @return void
	 */
	public function delete() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! $id || ! current_user_can( self::cap() ) || ! check_admin_referer( 'shopglut_subscribers_delete_' . $id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'shopglut' ) );
		}
		global $wpdb;
		$wpdb->delete( ShopGlut_Popups::table(), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_safe_redirect( ShopGlut_Admin::tab_url( 'popups', 'subscribers' ) );
		exit;
	}
}
