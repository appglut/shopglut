<?php
/**
 * Coming Soon admin: the sign-up list, its download, and the preview link.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Coming_Soon_Admin class.
 */
class ShopGlut_Coming_Soon_Admin {

	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'admin_menu', array( $this, 'menu' ), 70 );
		add_action( 'admin_post_sg_cs_export', array( $this, 'export' ) );
	}

	public function menu() {
		ShopGlut_Admin::add_page( 'coming-soon', __( 'Coming Soon page', 'shopglut' ), 'manage_woocommerce', 'sg-coming-soon', array( $this, 'page' ), 'preview-signups' );
	}

	public function export() {
		check_admin_referer( 'sg_cs_export' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=coming-soon-signups.csv' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'email', 'date' ), ',', '"', '' );
		foreach ( (array) get_option( ShopGlut_Module_Coming_Soon::LIST_OPTION, array() ) as $email => $time ) {
			fputcsv( $out, array( preg_match( '/^[=+\-@]/', $email ) ? "'" . $email : $email, wp_date( 'Y-m-d H:i', $time ) ), ',', '"', '' );
		}
		exit;
	}

	public function page() {
		$notice = '';
		if ( isset( $_POST['sg_cs_action'] ) && current_user_can( 'manage_woocommerce' ) && check_admin_referer( 'sg_cs_manage' ) ) {
			if ( 'new_key' === $_POST['sg_cs_action'] ) {
				delete_option( 'shopglut_coming_soon_key' );
				$notice = __( 'The preview link is new. The old one no longer works.', 'shopglut' );
			} elseif ( 'clear' === $_POST['sg_cs_action'] ) {
				delete_option( ShopGlut_Module_Coming_Soon::LIST_OPTION );
				$notice = __( 'The list of addresses was deleted.', 'shopglut' );
			}
		}
		$list = (array) get_option( ShopGlut_Module_Coming_Soon::LIST_OPTION, array() );
		$link = add_query_arg( ShopGlut_Module_Coming_Soon::COOKIE, ShopGlut_Module_Coming_Soon::preview_key(), home_url( '/' ) );
		ShopGlut_Screen::open( __( 'Coming Soon page', 'shopglut' ), __( 'Show the real site to people you choose, and see who wants to hear when you open.', 'shopglut' ) );
		if ( $notice ) {
			ShopGlut_Screen::note( $notice );
		}
		ShopGlut_Screen::card( __( 'Preview link', 'shopglut' ), __( 'Anyone with this link sees the real site for one day. Share it only with people you trust.', 'shopglut' ) );
		echo '<p><input type="text" readonly class="large-text code" aria-label="' . esc_attr__( 'Preview link', 'shopglut' ) . '" value="' . esc_attr( $link ) . '" onclick="this.select()"></p><form method="post">';
		wp_nonce_field( 'sg_cs_manage' );
		echo '<button class="button" name="sg_cs_action" value="new_key">' . esc_html__( 'Make a new link (the old one stops working)', 'shopglut' ) . '</button></form>';

		/* translators: %d: number of addresses. */
		ShopGlut_Screen::card( __( 'Sign-ups', 'shopglut' ), sprintf( _n( '%d email address', '%d email addresses', count( $list ), 'shopglut' ), count( $list ) ) );
		$rows = array();
		foreach ( array_slice( array_reverse( $list, true ), 0, 20, true ) as $email => $time ) {
			$rows[] = array( esc_html( $email ), esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $time ) ) );
		}
		if ( $list ) {
			echo '<form method="post" class="sg-ui-row">';
			wp_nonce_field( 'sg_cs_manage' );
			echo ShopGlut_Screen::button( wp_nonce_url( admin_url( 'admin-post.php?action=sg_cs_export' ), 'sg_cs_export' ), __( 'Download CSV', 'shopglut' ), true ) . ' <button class="button is-danger" name="sg_cs_action" value="clear" onclick="return confirm(\'' . esc_js( __( 'Delete every collected address?', 'shopglut' ) ) . '\')">' . esc_html__( 'Delete the list', 'shopglut' ) . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
		}
		ShopGlut_Screen::table( array( __( 'Email address', 'shopglut' ), __( 'Newest first', 'shopglut' ) ), $rows, __( 'Nobody has signed up yet.', 'shopglut' ) );
		ShopGlut_Screen::close();
	}
}
