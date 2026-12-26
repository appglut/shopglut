<?php
/**
 * The shop side: edit a review's photos and details, send requests for past orders, test email, WhatsApp link.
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
		foreach ( array( 'shop_order', 'woocommerce_page_wc-orders' ) as $order_screen ) {
			add_meta_box( 'sg-review-link', __( 'Review request', 'shopglut' ), array( $this, 'order_box' ), $order_screen, 'side' );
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

	/** A WhatsApp "click to chat" address with the review page link; '' without a phone number. */
	public function whatsapp( $order ) {
		$phone = preg_replace( '/\D/', '', (string) $order->get_billing_phone() );
		if ( strlen( $phone ) < 7 ) {
			return '';
		}
		/* translators: 1: name, 2: shop, 3: link. */
		$text = sprintf( __( 'Hi %1$s, thank you for shopping at %2$s. You can review your order here: %3$s', 'shopglut' ), $order->get_billing_first_name(), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), ShopGlut_Review_Order_Form::url( $order ) );
		return 'https://wa.me/' . $phone . '?text=' . rawurlencode( $text );
	}

	public function order_box( $post_or_order ) {
		$order = $post_or_order instanceof WP_Post ? wc_get_order( $post_or_order->ID ) : $post_or_order;
		if ( ! $order ) {
			return;
		}
		echo '<p><label>' . esc_html__( 'Review page of this order', 'shopglut' ) . '<input type="text" readonly class="widefat" onfocus="this.select()" value="' . esc_attr( ShopGlut_Review_Order_Form::url( $order ) ) . '"></label></p>';
		do_action( 'shopglut_review_order_box', $order );
		$wa = $this->whatsapp( $order );
		if ( $wa ) {
			echo '<p><a class="button" target="_blank" rel="noopener noreferrer" href="' . esc_url( $wa ) . '">' . esc_html__( 'Send by WhatsApp', 'shopglut' ) . '</a><br><small>' . esc_html__( 'The phone number needs its country code.', 'shopglut' ) . '</small></p>';
		}
	}

	public function menu() {
		ShopGlut_Admin::add_page( 'photo-reviews', __( 'Review requests', 'shopglut' ), 'manage_woocommerce', 'sg-review-requests', array( $this, 'screen' ) );
	}

	public function screen() {
		echo '<div class="wrap"><h1>' . esc_html__( 'Review requests', 'shopglut' ) . '</h1>';
		if ( isset( $_GET['sg_done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %d: count. */
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Done: %d.', 'shopglut' ), absint( $_GET['sg_done'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( ! shopglut_get_module_setting( 'photo-reviews', 'reminder', 0 ) ) {
			echo '<p>' . esc_html__( 'Switch on review request emails in the Photo Reviews settings first.', 'shopglut' ) . '</p>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sg_review_requests">';
		wp_nonce_field( 'sg_review_requests' );
		echo '<h2>' . esc_html__( 'Past orders', 'shopglut' ) . '</h2><p><label>' . esc_html__( 'Orders of the last (days)', 'shopglut' ) . ' <input type="number" name="days" min="1" max="365" value="30"></label> <button class="button button-primary" name="what" value="past">' . esc_html__( 'Schedule requests', 'shopglut' ) . '</button></p>';
		echo '<h2>' . esc_html__( 'Test', 'shopglut' ) . '</h2><p><button class="button" name="what" value="test">' . esc_html__( 'Send a test email to me', 'shopglut' ) . '</button></p></form></div>';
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
		wp_safe_redirect( add_query_arg( 'sg_done', $done, admin_url( 'admin.php?page=sg-review-requests' ) ) );
		exit;
	}
}
