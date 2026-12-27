<?php
/**
 * The shop side: edit a review's photos and details, send requests for past orders, test email.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Review_Admin class.
 */
class ShopGlut_Review_Admin {

	/** @var ShopGlut_Module_Photo_Reviews */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'add_meta_boxes', array( $this, 'boxes' ) );
		add_action( 'edit_comment', array( $this, 'save' ) );
		add_action( 'admin_menu', array( $this, 'menu' ), 98 );
		add_action( 'admin_post_sg_review_requests', array( $this, 'requests' ) );
	}

	public function boxes( $screen ) {
		if ( 'comment' === $screen ) {
			add_meta_box( 'sg-review-photos', __( 'Review photos and details', 'shopglut' ), array( $this, 'photos_box' ), 'comment', 'normal' );
		}
	}

	public function photos_box( $comment ) {
		wp_nonce_field( 'sg_review_edit', 'sg_review_edit_nonce' );
		$ids = array_filter( array_map( 'absint', (array) get_comment_meta( $comment->comment_ID, ShopGlut_Module_Photo_Reviews::META, true ) ) );
		if ( ! $ids ) {
			echo '<p>' . esc_html__( 'No photos on this review.', 'shopglut' ) . '</p>';
		}
		foreach ( $ids as $id ) {
			echo '<label style="display:inline-block;margin:0 12px 8px 0;text-align:center">' . wp_get_attachment_image( $id, 'thumbnail', false, array( 'style' => 'width:90px;height:90px;object-fit:cover;display:block' ) ) . '<input type="checkbox" name="sg_remove_photo[]" value="' . (int) $id . '"> ' . esc_html__( 'Remove', 'shopglut' ) . '</label>';
		}
		do_action( 'shopglut_review_admin_box', $comment );
	}

	/** Remove ticked photos from a review; files the review itself uploaded are deleted. */
	public function remove_photos( $comment_id, $remove ) {
		$ids = array_filter( array_map( 'absint', (array) get_comment_meta( $comment_id, ShopGlut_Module_Photo_Reviews::META, true ) ) );
		foreach ( array_intersect( $ids, array_map( 'absint', $remove ) ) as $id ) {
			if ( (int) get_post_meta( $id, '_sg_review_upload', true ) === (int) $comment_id && 'attachment' === get_post_type( $id ) ) {
				wp_delete_attachment( $id, true );
			}
		}
		$left = array_values( array_diff( $ids, array_map( 'absint', $remove ) ) );
		$left ? update_comment_meta( $comment_id, ShopGlut_Module_Photo_Reviews::META, $left ) : delete_comment_meta( $comment_id, ShopGlut_Module_Photo_Reviews::META );
	}

	public function save( $comment_id ) {
		if ( ! isset( $_POST['sg_review_edit_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sg_review_edit_nonce'] ), 'sg_review_edit' ) || ! current_user_can( 'edit_comment', $comment_id ) ) {
			return;
		}
		if ( ! empty( $_POST['sg_remove_photo'] ) ) {
			$this->remove_photos( $comment_id, array_map( 'absint', (array) $_POST['sg_remove_photo'] ) );
		}
		do_action( 'shopglut_review_admin_save', $comment_id );
	}

	public function menu() {
		ShopGlut_Admin::add_page( 'photo-reviews', __( 'Review requests', 'shopglut' ), 'manage_woocommerce', 'sg-review-requests', array( $this, 'screen' ), 'requests' );
	}

	public function screen() {
		ShopGlut_Screen::open( __( 'Review requests', 'shopglut' ), __( 'Ask customers of earlier orders for a review, and check how the email looks.', 'shopglut' ) );
		if ( isset( $_GET['sg_done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %d: count. */
			ShopGlut_Screen::note( sprintf( __( 'Done: %d.', 'shopglut' ), absint( $_GET['sg_done'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( ! shopglut_get_module_setting( 'photo-reviews', 'reminder', 0 ) ) {
			ShopGlut_Screen::note( __( 'Switch on review request emails in the Photo Reviews settings first.', 'shopglut' ), 'info', '<a href="' . esc_url( ShopGlut_Admin::tab_url( 'photo-reviews', 'settings' ) ) . '">' . esc_html__( 'Open Settings', 'shopglut' ) . '</a>' );
		}
		ShopGlut_Screen::card( __( 'Past orders', 'shopglut' ), __( 'For orders of this period that were not asked yet, up to 200 at a time.', 'shopglut' ), 'is-half' );
		$this->form();
		echo '<div class="sg-ui-row"><label class="sg-ui-field"><span>' . esc_html__( 'Orders of the last (days)', 'shopglut' ) . '</span><input type="number" name="days" min="1" max="365" value="30"></label> <button class="button button-primary" name="what" value="past">' . esc_html__( 'Schedule requests', 'shopglut' ) . '</button></div></form>';
		ShopGlut_Screen::card( __( 'Test', 'shopglut' ), __( 'Goes to the email address of your own account.', 'shopglut' ), 'is-half' );
		$this->form();
		echo '<button class="button" name="what" value="test">' . esc_html__( 'Send a test email to me', 'shopglut' ) . '</button></form>';
		ShopGlut_Screen::close();
	}

	private function form() {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sg_review_requests">';
		wp_nonce_field( 'sg_review_requests' );
	}

	public function requests() {
		check_admin_referer( 'sg_review_requests' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
		$done = 0;
		if ( isset( $_POST['what'] ) && 'test' === $_POST['what'] ) {
			$swap = array( '{name}' => wp_get_current_user()->display_name, '{site}' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
			$done = (int) wp_mail( wp_get_current_user()->user_email, strtr( (string) shopglut_get_module_setting( 'photo-reviews', 'reminder_subject', 'How was your order from {site}?' ), $swap ), strtr( (string) shopglut_get_module_setting( 'photo-reviews', 'reminder_text', 'Hi {name}, thank you for shopping at {site}. Would you tell other shoppers what you think?' ), $swap ) );
		} elseif ( shopglut_get_module_setting( 'photo-reviews', 'reminder', 0 ) ) {
			$done = $this->module->reminders->schedule_past( isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 30 );
		}
		wp_safe_redirect( ShopGlut_Admin::tab_url( 'photo-reviews', 'requests', array( 'sg_done' => $done ) ) );
		exit;
	}
}
