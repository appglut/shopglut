<?php
/**
 * More on review requests: send now (one order or many), a log, open tracking, and links to other review sites.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Review_Requests class.
 */
class ShopGlut_Review_Requests {

	const LOG = 'shopglut_review_log';

	/** @var ShopGlut_Module_Photo_Reviews */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_filter( 'shopglut_review_reminder_more', array( $this, 'platform_lines' ), 30 );
		add_filter( 'shopglut_review_reminder_message', array( $this, 'track' ), 30, 2 );
		add_action( 'shopglut_review_reminder_sent', array( $this, 'log' ), 15, 2 );
		add_action( 'template_redirect', array( $this, 'pixel' ), 1 );
		add_action( 'shopglut_review_order_box', array( $this, 'button' ), 5 );
		add_action( 'admin_post_sg_review_send', array( $this, 'send_one' ) );
		foreach ( array( 'edit-shop_order', 'woocommerce_page_wc-orders' ) as $screen ) {
			add_filter( 'bulk_actions-' . $screen, array( $this, 'bulk_action' ) );
			add_filter( 'handle_bulk_actions-' . $screen, array( $this, 'bulk_handle' ), 10, 3 );
		}
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'admin_menu', array( $this, 'menu' ), 100 );
		add_filter( 'shopglut_review_thanks', array( $this, 'platform_thanks' ), 30 );
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'photo-reviews', $key, $default );
	}

	/** "Name | address" lines of other review sites: name => address. */
	public function platforms() {
		$out = array();
		foreach ( explode( "\n", (string) $this->opt( 'platform_links' ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( 2 === count( $parts ) && $parts[0] && wp_http_validate_url( $parts[1] ) ) {
				$out[ $parts[0] ] = esc_url_raw( $parts[1] );
			}
		}
		return $out;
	}

	/** Every customer gets the same links, whatever they would rate. */
	public function platform_lines( $more ) {
		foreach ( $this->platforms() as $name => $url ) {
			/* translators: %s: site name. */
			$more .= sprintf( __( 'You can also review us on %s:', 'shopglut' ), $name ) . "\n" . $url . "\n\n";
		}
		return $more;
	}

	public function platform_thanks( $text ) {
		$links = $this->platforms();
		return $links && ! is_admin() && ! empty( $_GET['sg_review_order'] ) ? $text . ' ' . sprintf( /* translators: %s: addresses. */ __( 'You can also review us here: %s', 'shopglut' ), implode( ' ', $links ) ) : $text; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	private static function open_sig( $order_id ) {
		return substr( wp_hash( 'sg_review_open|' . (int) $order_id ), 0, 20 );
	}

	/** With open tracking on, the email is HTML with a one-pixel image. */
	public function track( $message, $order ) {
		if ( ! $this->opt( 'track_opens', 0 ) ) {
			return $message;
		}
		if ( ! in_array( 'Content-Type: text/html; charset=UTF-8', $message['headers'], true ) ) {
			$message['body']      = '<div style="font-family:sans-serif">' . nl2br( make_clickable( esc_html( $message['body'] ) ) ) . '</div>';
			$message['headers'][] = 'Content-Type: text/html; charset=UTF-8';
		}
		$message['body'] .= '<img width="1" height="1" alt="" src="' . esc_url( add_query_arg( array( 'sg_review_open' => $order->get_id(), 'sg_sig' => self::open_sig( $order->get_id() ) ), home_url( '/' ) ) ) . '">';
		return $message;
	}

	public function pixel() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- signed.
		if ( empty( $_GET['sg_review_open'] ) || empty( $_GET['sg_sig'] ) ) {
			return;
		}
		$id = absint( $_GET['sg_review_open'] );
		if ( ! hash_equals( self::open_sig( $id ), sanitize_key( $_GET['sg_sig'] ) ) ) {
			return;
		}
		// phpcs:enable
		$order = wc_get_order( $id );
		if ( $order && ! $order->get_meta( '_sg_review_opened' ) ) {
			$order->update_meta_data( '_sg_review_opened', time() );
			$order->save();
			ShopGlut_Review_Data::bump( 'opened' );
		}
		nocache_headers();
		header( 'Content-Type: image/gif' );
		echo base64_decode( 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7' ); // phpcs:ignore
		exit;
	}

	public function log( $order, $number ) {
		$log   = (array) get_option( self::LOG, array() );
		$log[] = array( 'time' => time(), 'order' => $order->get_id(), 'number' => (int) $number );
		update_option( self::LOG, array_slice( $log, -300 ), false );
	}

	/** Send a request now, even one the customer already had. False when none may go. */
	public function send_now( $order ) {
		do_action( 'shopglut_review_before_send', $order );
		$message = $this->module->reminders->message( $order );
		if ( $message ) {
			$number = 1 + (int) $order->get_meta( '_sg_review_asked' );
			wp_mail( $message['to'], $message['subject'], $message['body'], $message['headers'] );
			$order->update_meta_data( '_sg_review_asked', $number );
			$order->save();
			// Follow-ups and SMS belong to the automatic requests; a manual one is only logged and counted.
			$this->log( $order, $number );
			ShopGlut_Review_Data::bump( 'sent' );
		}
		do_action( 'shopglut_review_after_send', $order );
		return (bool) $message;
	}

	public function button( $order ) {
		echo '<p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sg_review_send&order=' . $order->get_id() ), 'sg_review_send_' . $order->get_id() ) ) . '">' . esc_html__( 'Email the request now', 'shopglut' ) . '</a></p>';
	}

	public function send_one() {
		$id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
		check_admin_referer( 'sg_review_send_' . $id );
		$order = wc_get_order( $id );
		if ( ! current_user_can( 'manage_woocommerce' ) || ! $order ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
		wp_safe_redirect( add_query_arg( 'sg_requested', (int) $this->send_now( $order ), ShopGlut_Item_Screens::url( 'photo-reviews', 'order', $id ) ) );
		exit;
	}

	public function bulk_action( $actions ) {
		$actions['sg_review_request'] = __( 'Send review request', 'shopglut' );
		return $actions;
	}

	public function bulk_handle( $redirect, $action, $ids ) {
		if ( 'sg_review_request' !== $action || ! current_user_can( 'manage_woocommerce' ) ) {
			return $redirect;
		}
		$n = 0;
		foreach ( array_slice( (array) $ids, 0, 100 ) as $id ) {
			$order = wc_get_order( $id );
			$n    += $order && $this->send_now( $order ) ? 1 : 0;
		}
		return add_query_arg( 'sg_requested', $n, $redirect );
	}

	public function notice() {
		if ( isset( $_GET['sg_requested'] ) && current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %d: emails. */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'Review requests sent: %d. None goes to an order that is not completed, has nothing left to review, or whose customer stopped these emails.', 'shopglut' ), absint( $_GET['sg_requested'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}

	public function menu() {
		ShopGlut_Admin::add_page( 'photo-reviews', __( 'Review request log', 'shopglut' ), 'manage_woocommerce', 'sg-review-log', array( $this, 'screen' ) );
	}

	public function screen() {
		echo '<div class="wrap"><h1>' . esc_html__( 'Review request log', 'shopglut' ) . '</h1><table class="widefat striped" style="max-width:640px"><thead><tr><th>' . esc_html__( 'Sent', 'shopglut' ) . '</th><th>' . esc_html__( 'Order', 'shopglut' ) . '</th><th>' . esc_html__( 'Request', 'shopglut' ) . '</th><th>' . esc_html__( 'Opened', 'shopglut' ) . '</th></tr></thead><tbody>';
		foreach ( array_reverse( (array) get_option( self::LOG, array() ) ) as $row ) {
			$order  = wc_get_order( $row['order'] );
			$opened = $order ? (int) $order->get_meta( '_sg_review_opened' ) : 0;
			echo '<tr><td>' . esc_html( wp_date( 'Y-m-d H:i', $row['time'] ) ) . '</td><td>' . ( $order ? '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>' : (int) $row['order'] ) . '</td><td>' . (int) $row['number'] . '</td><td>' . ( $opened ? esc_html( wp_date( 'Y-m-d H:i', $opened ) ) : '—' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}
}
