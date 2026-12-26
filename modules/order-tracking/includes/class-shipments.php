<?php
/**
 * Tracking numbers on orders: add them on the order screen; customers see them on the tracking page, in order
 * emails and in My Account. An optional "Shipped" order status.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Shipments class.
 */
class ShopGlut_Shipments {

	const META = '_sg_shipments';

	/** @var ShopGlut_Module_Order_Tracking */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'add_meta_boxes', array( $this, 'meta_box' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save_box' ), 45 );
		add_action( 'woocommerce_email_order_meta', array( $this, 'email' ), 20, 3 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'account' ) );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'track_action' ), 10, 2 );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'column' ), 20 );
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'column' ), 20 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'column_value' ), 10, 2 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'column_value' ), 10, 2 );
		if ( $this->opt( 'shipped_status', 0 ) ) {
			add_action( 'init', array( $this, 'register_status' ) );
			add_filter( 'wc_order_statuses', array( $this, 'statuses' ) );
			add_filter( 'woocommerce_order_is_paid_statuses', array( $this, 'paid' ) );
			add_filter( 'woocommerce_reports_order_statuses', array( $this, 'report_statuses' ) );
		}
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'order-tracking', $key, $default );
	}

	/** Carriers: key => array( name, tracking address with {number} ). */
	public function carriers() {
		$out = array(
			'dhl'          => array( 'DHL Express', 'https://www.dhl.com/en/express/tracking.html?AWB={number}' ),
			'fedex'        => array( 'FedEx', 'https://www.fedex.com/fedextrack/?trknbr={number}' ),
			'ups'          => array( 'UPS', 'https://www.ups.com/track?tracknum={number}' ),
			'usps'         => array( 'USPS', 'https://tools.usps.com/go/TrackConfirmAction?tLabels={number}' ),
			'royalmail'    => array( 'Royal Mail', 'https://www.royalmail.com/track-your-item#/tracking-results/{number}' ),
			'dpd_uk'       => array( 'DPD UK', 'https://track.dpd.co.uk/parcels/{number}' ),
			'evri'         => array( 'Evri', 'https://www.evri.com/track/parcel/{number}' ),
			'canadapost'   => array( 'Canada Post', 'https://www.canadapost-postescanada.ca/track-reperage/en#/details/{number}' ),
			'auspost'      => array( 'Australia Post', 'https://auspost.com.au/mypost/track/details/{number}' ),
			'aramex'       => array( 'Aramex', 'https://www.aramex.com/track/results?ShipmentNumber={number}' ),
			'gls'          => array( 'GLS', 'https://gls-group.com/track/{number}' ),
			'bluedart'     => array( 'Blue Dart', 'https://www.bluedart.com/trackdartresultthirdparty?trackFor=0&trackNo={number}' ),
			'delhivery'    => array( 'Delhivery', 'https://www.delhivery.com/track/package/{number}' ),
			'yunexpress'   => array( 'YunExpress', 'https://www.yuntrack.com/parcelTracking?id={number}' ),
			'17track'      => array( '17TRACK (other carriers)', 'https://t.17track.net/en#nums={number}' ),
		);
		// The shop's own carriers: "Name | https://…{number}".
		foreach ( preg_split( '/\R/', (string) $this->opt( 'custom_carriers' ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( '' !== $parts[0] ) {
				$url = isset( $parts[1] ) ? esc_url_raw( str_replace( '{number}', 'SGNUMBER', $parts[1] ), array( 'http', 'https' ) ) : '';
				$out[ 'c_' . sanitize_title( $parts[0] ) ] = array( sanitize_text_field( $parts[0] ), str_replace( 'SGNUMBER', '{number}', $url ) );
			}
		}
		return (array) apply_filters( 'shopglut_carriers', $out );
	}

	/**
	 * Tracking entries of an order: carrier, number, date (Y-m-d).
	 *
	 * @param WC_Order $order Order.
	 * @return array[]
	 */
	public static function of( $order ) {
		$list = $order->get_meta( self::META );
		return is_array( $list ) ? array_values( $list ) : array();
	}

	/** Sanitize one entry; null without a number. */
	public function clean( $raw ) {
		$number = sanitize_text_field( (string) ( $raw['number'] ?? '' ) );
		if ( '' === $number ) {
			return null;
		}
		$carrier = (string) ( $raw['carrier'] ?? '' );
		$date    = (string) ( $raw['date'] ?? '' );
		return array(
			'carrier' => isset( $this->carriers()[ $carrier ] ) ? $carrier : '',
			'number'  => substr( $number, 0, 100 ),
			'date'    => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : current_time( 'Y-m-d' ),
		);
	}

	/**
	 * Add a tracking number (once) without saving the order.
	 *
	 * @return bool Added.
	 */
	public function add( $order, $raw ) {
		$entry = $this->clean( $raw );
		if ( ! $entry ) {
			return false;
		}
		$list = self::of( $order );
		foreach ( $list as $have ) {
			if ( $have['number'] === $entry['number'] && $have['carrier'] === $entry['carrier'] ) {
				return false;
			}
		}
		$list[] = $entry;
		$order->update_meta_data( self::META, $list );
		do_action( 'shopglut_tracking_added', $order, $entry );
		return true;
	}

	/** HTML list of an order's tracking numbers. */
	public function html( $order ) {
		$carriers = $this->carriers();
		$items    = '';
		foreach ( self::of( $order ) as $entry ) {
			$carrier = $carriers[ $entry['carrier'] ] ?? array( '', '' );
			$url     = $carrier[1] ? str_replace( '{number}', rawurlencode( $entry['number'] ), $carrier[1] ) : '';
			$number  = $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $entry['number'] ) . '</a>' : esc_html( $entry['number'] );
			$items  .= '<li>' . esc_html( $carrier[0] ? $carrier[0] . ': ' : '' ) . $number . ' <small>(' . esc_html( wp_date( get_option( 'date_format' ), strtotime( $entry['date'] . ' 12:00' ) ) ) . ')</small>' . apply_filters( 'shopglut_tracking_line_more', '', $entry, $order ) . '</li>';
		}
		return $items ? '<div class="sg-shipments"><p><strong>' . esc_html__( 'Tracking', 'shopglut' ) . '</strong></p><ul>' . $items . '</ul></div>' : '';
	}

	public function meta_box() {
		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		add_meta_box( 'sg-shipments', __( 'Tracking numbers', 'shopglut' ), array( $this, 'box' ), $screen, 'side', 'high' );
	}

	public function box( $post_or_order ) {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}
		wp_nonce_field( 'sg_shipments', 'sg_shipments_nonce' );
		$carriers = $this->carriers();
		foreach ( self::of( $order ) as $i => $entry ) {
			echo '<p><label><input type="checkbox" name="sg_ship_remove[]" value="' . (int) $i . '"> ' . esc_html__( 'Remove', 'shopglut' ) . '</label> ' . esc_html( ( $carriers[ $entry['carrier'] ][0] ?? '' ) . ' ' . $entry['number'] . ' (' . $entry['date'] . ')' ) . '</p>';
		}
		echo '<p><label>' . esc_html__( 'Carrier', 'shopglut' ) . '<br><select name="sg_ship[carrier]" style="width:100%"><option value="">—</option>';
		$last = (string) get_user_meta( get_current_user_id(), 'sg_last_carrier', true );
		foreach ( $carriers as $key => $carrier ) {
			echo '<option value="' . esc_attr( $key ) . '" ' . selected( $last, $key, false ) . '>' . esc_html( $carrier[0] ) . '</option>';
		}
		echo '</select></label></p><p><label>' . esc_html__( 'Tracking number', 'shopglut' ) . '<br><input type="text" name="sg_ship[number]" style="width:100%"></label></p><p><label>' . esc_html__( 'Date shipped', 'shopglut' ) . '<br><input type="date" name="sg_ship[date]" value="' . esc_attr( current_time( 'Y-m-d' ) ) . '"></label></p>';
		/** More fields of a new tracking number. */
		do_action( 'shopglut_tracking_fields', $order );
		echo '<p><label><input type="checkbox" name="sg_ship_status" value="1"> ' . esc_html( $this->opt( 'shipped_status', 0 ) ? __( 'Mark as Shipped', 'shopglut' ) : __( 'Mark as Completed', 'shopglut' ) ) . '</label></p><p class="description">' . esc_html__( 'Marking the order sends WooCommerce\'s email for that status when it has one.', 'shopglut' ) . '</p>';
	}

	public function save_box( $order_id ) {
		if ( ! isset( $_POST['sg_shipments_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sg_shipments_nonce'] ), 'sg_shipments' ) || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$remove = array_map( 'absint', isset( $_POST['sg_ship_remove'] ) ? (array) wp_unslash( $_POST['sg_ship_remove'] ) : array() );
		if ( $remove ) {
			$order->update_meta_data( self::META, array_values( array_diff_key( self::of( $order ), array_flip( $remove ) ) ) );
		}
		$raw   = isset( $_POST['sg_ship'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['sg_ship'] ) ) : array();
		$added = $this->add( $order, $raw );
		if ( $added && ! empty( $raw['carrier'] ) ) {
			update_user_meta( get_current_user_id(), 'sg_last_carrier', sanitize_key( $raw['carrier'] ) );
		}
		$order->save();
		if ( $added && ! empty( $_POST['sg_ship_status'] ) ) {
			$order->update_status( $this->opt( 'shipped_status', 0 ) ? 'sg-shipped' : 'completed' );
		}
	}

	public function email( $order, $sent_to_admin, $plain ) {
		if ( $sent_to_admin ) {
			return;
		}
		$page = $this->opt( 'email_link', 1 ) ? $this->module->page_url() : '';
		if ( $page ) {
			// Only the order number goes in the address; the email or phone is typed on the page.
			$link = add_query_arg( 'sg_track', rawurlencode( $order->get_order_number() ), $page );
			echo $plain ? esc_html__( 'Track your order:', 'shopglut' ) . ' ' . esc_url_raw( $link ) . "\n" : '<p><a href="' . esc_url( $link ) . '">' . esc_html__( 'Track your order', 'shopglut' ) . '</a></p>';
		}
		if ( ! $this->opt( 'in_emails', 1 ) || ! self::of( $order ) ) {
			return;
		}
		$html = $this->html( $order );
		echo $plain ? esc_html( "\n" . trim( wp_strip_all_tags( str_replace( '<li>', "\n- ", $html ) ) ) . "\n" ) : wp_kses_post( $html );
	}

	public function account( $order ) {
		echo wp_kses_post( $this->html( $order ) );
	}

	public function track_action( $actions, $order ) {
		$list = self::of( $order );
		$last = $list ? end( $list ) : null;
		$url  = $last && ! empty( $this->carriers()[ $last['carrier'] ][1] ) ? str_replace( '{number}', rawurlencode( $last['number'] ), $this->carriers()[ $last['carrier'] ][1] ) : '';
		// The shop's own tracking page first; the carrier's page when there is none.
		if ( $this->module->page_url() ) {
			$url = add_query_arg( 'sg_order', $order->get_id(), $this->module->page_url() );
		}
		if ( $url ) {
			$actions['sg_track'] = array( 'url' => $url, 'name' => __( 'Track', 'shopglut' ) );
		}
		return $actions;
	}

	/** Let other services send tracking numbers: POST shopglut/v1/orders/<id>/tracking (number, carrier, date). */
	public function routes() {
		register_rest_route(
			'shopglut/v1',
			'/orders/(?P<id>\d+)/tracking',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => array( $this, 'rest_allowed' ),
					'callback'            => array( $this, 'rest_list' ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => array( $this, 'rest_allowed' ),
					'callback'            => array( $this, 'rest_add' ),
					'args'                => array( 'number' => array( 'required' => true, 'type' => 'string' ) ),
				),
			)
		);
	}

	public function rest_allowed() {
		return current_user_can( 'edit_shop_orders' );
	}

	private function rest_order( $request ) {
		$order = wc_get_order( absint( $request['id'] ) );
		return $order && 'shop_order' === $order->get_type() ? $order : null;
	}

	public function rest_list( $request ) {
		$order = $this->rest_order( $request );
		return $order ? rest_ensure_response( self::of( $order ) ) : new WP_Error( 'sg_no_order', __( 'No such order.', 'shopglut' ), array( 'status' => 404 ) );
	}

	public function rest_add( $request ) {
		$order = $this->rest_order( $request );
		if ( ! $order ) {
			return new WP_Error( 'sg_no_order', __( 'No such order.', 'shopglut' ), array( 'status' => 404 ) );
		}
		if ( $this->add( $order, array( 'number' => $request['number'], 'carrier' => $request['carrier'], 'date' => $request['date'] ) ) ) {
			$order->save();
		}
		return rest_ensure_response( self::of( $order ) );
	}

	/** Tracking numbers in the order list. */
	public function column( $columns ) {
		$columns['sg_tracking'] = __( 'Tracking', 'shopglut' );
		return $columns;
	}

	public function column_value( $column, $order_or_id ) {
		if ( 'sg_tracking' !== $column ) {
			return;
		}
		$order = $order_or_id instanceof WC_Order ? $order_or_id : wc_get_order( $order_or_id );
		echo $order ? esc_html( implode( ', ', wp_list_pluck( self::of( $order ), 'number' ) ) ) : '';
	}

	public function register_status() {
		register_post_status(
			'wc-sg-shipped',
			array(
				'label'                     => _x( 'Shipped', 'Order status', 'shopglut' ),
				'public'                    => true,
				'show_in_admin_status_list' => true,
				'show_in_admin_all_list'    => true,
				/* translators: %s: count. */
				'label_count'               => _n_noop( 'Shipped <span class="count">(%s)</span>', 'Shipped <span class="count">(%s)</span>', 'shopglut' ),
			)
		);
	}

	public function statuses( $statuses ) {
		$statuses['wc-sg-shipped'] = _x( 'Shipped', 'Order status', 'shopglut' );
		return $statuses;
	}

	public function paid( $statuses ) {
		$statuses[] = 'sg-shipped';
		return $statuses;
	}

	public function report_statuses( $statuses ) {
		if ( is_array( $statuses ) && in_array( 'completed', $statuses, true ) ) {
			$statuses[] = 'sg-shipped';
		}
		return $statuses;
	}
}
