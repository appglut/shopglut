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
		ShopGlut_Admin::add_page( 'coming-soon', __( 'Coming Soon page', 'shopglut' ), 'manage_woocommerce', 'sg-coming-soon', array( $this, 'page' ) );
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
		if ( isset( $_POST['sg_cs_action'] ) && current_user_can( 'manage_woocommerce' ) && check_admin_referer( 'sg_cs_manage' ) ) {
			if ( 'new_key' === $_POST['sg_cs_action'] ) {
				delete_option( 'shopglut_coming_soon_key' );
			} elseif ( 'clear' === $_POST['sg_cs_action'] ) {
				delete_option( ShopGlut_Module_Coming_Soon::LIST_OPTION );
			}
		}
		$list = (array) get_option( ShopGlut_Module_Coming_Soon::LIST_OPTION, array() );
		$link = add_query_arg( ShopGlut_Module_Coming_Soon::COOKIE, ShopGlut_Module_Coming_Soon::preview_key(), home_url( '/' ) );
		echo '<div class="wrap"><h1>' . esc_html__( 'Coming Soon page', 'shopglut' ) . '</h1><h2>' . esc_html__( 'Preview link', 'shopglut' ) . '</h2><p>' . esc_html__( 'Anyone with this link sees the real site for one day. Share it only with people you trust.', 'shopglut' ) . '</p><p><input type="text" readonly class="large-text code" value="' . esc_attr( $link ) . '" onclick="this.select()"></p><form method="post">';
		wp_nonce_field( 'sg_cs_manage' );
		echo '<button class="button" name="sg_cs_action" value="new_key">' . esc_html__( 'Make a new link (the old one stops working)', 'shopglut' ) . '</button><h2>' . esc_html__( 'Sign-ups', 'shopglut' ) . '</h2>';
		/* translators: %d: number of addresses. */
		echo '<p>' . esc_html( sprintf( _n( '%d email address', '%d email addresses', count( $list ), 'shopglut' ), count( $list ) ) ) . '</p>';
		if ( $list ) {
			echo '<p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sg_cs_export' ), 'sg_cs_export' ) ) . '">' . esc_html__( 'Download CSV', 'shopglut' ) . '</a> <button class="button" name="sg_cs_action" value="clear" onclick="return confirm(\'' . esc_js( __( 'Delete every collected address?', 'shopglut' ) ) . '\')">' . esc_html__( 'Delete the list', 'shopglut' ) . '</button></p>';
		}
		echo '</form></div>';
	}
}
