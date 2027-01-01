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
		add_action( 'admin_post_sg_review_send', array( $this, 'send_picked' ) );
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

	/** Send the request for the orders picked on the "Send now" tab. */
	public function send_picked() {
		list( $ids ) = ShopGlut_Lists::posted( 'sg_review_send', 'manage_woocommerce' );
		$n           = 0;
		foreach ( array_slice( $ids, 0, 100 ) as $id ) {
			$order = wc_get_order( $id );
			$n    += $order && $this->send_now( $order ) ? 1 : 0;
		}
		ShopGlut_Lists::back( 'photo-reviews', 'send', $n );
	}

	public function send_screen() {
		ShopGlut_Screen::open( __( 'Send now', 'shopglut' ), __( 'Pick completed orders and ask their customers for a review. No email goes to an order with nothing left to review or a customer who opted out.', 'shopglut' ) );
		ShopGlut_Screen::card();
		ShopGlut_Lists::show(
			array(
				'module' => 'photo-reviews',
				'tab'    => 'send',
				'type'   => 'orders',
				'query'  => array( 'status' => array( 'completed' ) ),
				'head'   => array( __( 'Order', 'shopglut' ), __( 'Date', 'shopglut' ), __( 'Times asked', 'shopglut' ) ),
				'row'    => static function ( $order ) {
					return array( ShopGlut_Lists::order_link( $order ), esc_html( wc_format_datetime( $order->get_date_created() ) ), (int) $order->get_meta( '_sg_review_asked' ) );
				},
				'bulk'   => array( 'send' => __( 'Send review request', 'shopglut' ) ),
				'action' => 'sg_review_send',
				'empty'  => __( 'No completed orders.', 'shopglut' ),
			)
		);
		ShopGlut_Screen::close();
	}

	public function menu() {
		ShopGlut_Admin::add_tab( 'photo-reviews', __( 'Send now', 'shopglut' ), 'manage_woocommerce', 'send', array( $this, 'send_screen' ) );
		ShopGlut_Admin::add_page( 'photo-reviews', __( 'Review request log', 'shopglut' ), 'manage_woocommerce', 'sg-review-log', array( $this, 'screen' ), 'request-log' );
	}

	public function screen() {
		$rows = array();
		foreach ( array_reverse( (array) get_option( self::LOG, array() ) ) as $row ) {
			$order  = wc_get_order( $row['order'] );
			$opened = $order ? (int) $order->get_meta( '_sg_review_opened' ) : 0;
			$rows[] = array(
				$order ? '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>' : (int) $row['order'],
				esc_html( wp_date( 'Y-m-d H:i', $row['time'] ) ),
				(int) $row['number'],
				$opened ? esc_html( wp_date( 'Y-m-d H:i', $opened ) ) : '—',
			);
		}
		ShopGlut_Screen::open( __( 'Review request log', 'shopglut' ), __( 'Every request email that was sent, newest first.', 'shopglut' ) );
		ShopGlut_Screen::card();
		ShopGlut_Screen::table( array( __( 'Order', 'shopglut' ), __( 'Sent', 'shopglut' ), __( 'Request', 'shopglut' ), __( 'Opened', 'shopglut' ) ), $rows, __( 'No request has been sent yet.', 'shopglut' ), array( 2 ) );
		ShopGlut_Screen::close();
	}
}
