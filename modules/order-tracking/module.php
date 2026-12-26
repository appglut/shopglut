<?php
/**
 * Order Tracking page: [shopglut_order_tracking] lets customers look up an order with its number and their
 * billing email or phone, and see the status, items, updates and the shipment tracking link (from
 * BusinessGlut's Shipment Tracking / Courier modules when present).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Order_Tracking class.
 */
class ShopGlut_Module_Order_Tracking extends ShopGlut_Module {

	const CSS = '.sg-track input[type=text]{width:100%;max-width:420px}.sg-track-result{margin-top:1.2em;padding:16px;border:1px solid rgba(0,0,0,.1);border-radius:10px}.sg-track-status{display:inline-block;padding:2px 10px;border-radius:99px;background:rgba(0,0,0,.07);font-weight:600}.sg-track-error{color:#b42318}.sg-track-result ul{margin:.5em 0 0 1.2em}.sg-track-steps{display:flex;gap:0;list-style:none;margin:16px 0!important;padding:0;counter-reset:s}.sg-track-steps li{flex:1;text-align:center;border-top:4px solid rgba(0,0,0,.12);padding:8px 4px;opacity:.55}.sg-track-steps li.is-done{border-top-color:#067647;opacity:1}.sg-track-steps span{display:block;font-weight:600}.sg-track-steps small{opacity:.7}.sg-track-items{list-style:none;margin:12px 0!important;padding:0}.sg-track-items li{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid rgba(0,0,0,.08)}.sg-track-items img{width:48px;height:48px;object-fit:cover;border-radius:6px;margin:0}.sg-ti-name{flex:1}.sg-ti-sum{font-weight:700}@media(max-width:560px){.sg-track-steps{flex-direction:column}.sg-track-steps li{border-top:0;border-left:4px solid rgba(0,0,0,.12);text-align:left}.sg-track-steps li.is-done{border-left-color:#067647}}@media print{.sg-track-form,.sg-track-parcel,.sg-track-print,header,footer,#wpadminbar{display:none!important}}';

	public function id() {
		return 'order-tracking';
	}

	public function info() {
		return array(
			'title'        => __( 'Order Tracking Page', 'shopglut' ),
			'description'  => __( 'A page where customers look up an order by number and email or phone, and see its status and tracking.', 'shopglut' ),
			'icon'         => 'faCircleCheck',
			'category'     => 'builders',
			'order'        => 130,
			'layouts'      => true,
			'layout_label' => __( 'Layout', 'shopglut' ),
			'pro_features' => array(
				__( 'Pro tracking page designs', 'shopglut' ),
				__( 'Estimated delivery date', 'shopglut' ),
				__( 'Bulk upload, cancellation requests and product suggestions', 'shopglut' ),
			),
			'features'     => array(
				__( 'Ready tracking page designs with Customize and Preview', 'shopglut' ),
				__( 'No login needed: order number + email or phone', 'shopglut' ),
				__( 'Status, items and order updates', 'shopglut' ),
				__( 'Tracking numbers sent through the REST API, with 15 carriers and your own, shown in emails and My Account', 'shopglut' ),
				__( 'Progress steps, optional "Shipped" status, limit on wrong lookups', 'shopglut' ),
				__( 'Works with custom order numbers', 'shopglut' ),
			),
		);
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'order-tracking', $key, $default );
	}

	/** @var ShopGlut_Shipments|null Tracking numbers. */
	public $shipments = null;

	public function boot() {
		if ( class_exists( 'WooCommerce' ) ) {
			add_shortcode( 'shopglut_order_tracking', array( $this, 'shortcode' ) );
			require_once $this->dir . 'includes/class-shipments.php';
			$this->shipments = new ShopGlut_Shipments( $this );
			add_action( 'admin_post_sg_track_page', array( $this, 'create_page' ) );
		}
	}

	/** @var array|null The lookup of this request. */
	private $looked = null;

	/** @var string|null Address of the tracking page. */
	private $page = null;

	/** The published page with the tracking shortcode, '' when there is none. */
	public function page_url() {
		if ( null === $this->page ) {
			$found      = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1, 's' => '[shopglut_order_tracking', 'orderby' => 'ID', 'order' => 'ASC' ) );
			$this->page = $found ? (string) get_permalink( $found[0] ) : '';
		}
		return $this->page;
	}

	/** "Create the tracking page" in the settings. */
	public function create_page() {
		check_admin_referer( 'sg_track_page' );
		if ( ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
		if ( ! $this->page_url() ) {
			wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => __( 'Track your order', 'shopglut' ), 'post_content' => '[shopglut_order_tracking]' ) );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=shopglut-order-tracking' ) );
		exit;
	}

	/** Whether this visitor has tried too many wrong lookups this hour. */
	public function blocked( $ip ) {
		$limit = max( 0, (int) $this->opt( 'lookup_limit', 10 ) );
		return $limit && (int) get_transient( 'sg_track_' . substr( wp_hash( $ip ), 0, 16 ) ) >= $limit;
	}

	/** Count a lookup that found nothing. */
	public function failed( $ip ) {
		$key = 'sg_track_' . substr( wp_hash( $ip ), 0, 16 );
		set_transient( $key, 1 + (int) get_transient( $key ), HOUR_IN_SECONDS );
	}

	/**
	 * Find an order by its shown number (custom number or id) that matches the email or phone.
	 *
	 * @param string $number  Order number.
	 * @param string $contact Email or phone.
	 * @return WC_Order|null
	 */
	public function find( $number, $contact ) {
		$number  = trim( ltrim( (string) $number, '#' ) );
		$contact = trim( (string) $contact );
		if ( '' === $number || '' === $contact ) {
			return null;
		}
		$found = wc_get_orders( array( 'limit' => 5, 'meta_key' => '_bgl_order_number', 'meta_value' => $number ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( ! $found && ctype_digit( $number ) ) {
			$o     = wc_get_order( (int) $number );
			$found = ( $o && 'shop_order' === $o->get_type() ) ? array( $o ) : array();
		}
		$digits = substr( preg_replace( '/\D+/', '', $contact ), -10 );
		foreach ( $found as $order ) {
			if ( (string) $order->get_order_number() !== $number ) {
				continue;
			}
			$email_ok = is_email( $contact ) && 0 === strcasecmp( $contact, $order->get_billing_email() );
			$phone_ok = strlen( $digits ) >= 8 && substr( preg_replace( '/\D+/', '', $order->get_billing_phone() ), -10 ) === $digits;
			if ( $email_ok || $phone_ok ) {
				return $order;
			}
		}
		return null;
	}

	/**
	 * Find the order that has a tracking number (only when the shop allows tracking by number).
	 *
	 * @param string $number Tracking number.
	 * @return WC_Order|null
	 */
	public function find_by_tracking( $number ) {
		$number = trim( (string) $number );
		if ( strlen( $number ) < 8 || ! $this->opt( 'by_tracking', 0 ) ) {
			return null;
		}
		$orders = wc_get_orders( array( 'limit' => 10, 'meta_query' => array( array( 'key' => ShopGlut_Shipments::META, 'value' => '"' . $number . '"', 'compare' => 'LIKE' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( $orders as $order ) {
			foreach ( ShopGlut_Shipments::of( $order ) as $entry ) {
				if ( 0 === strcasecmp( $entry['number'], $number ) ) {
					return $order;
				}
			}
		}
		return null;
	}

	/**
	 * What this request asks to see. Worked out once, so a wrong try is counted once.
	 *
	 * @return array order (WC_Order|null), error, number, contact, limited (only status and tracking), sample.
	 */
	public function lookup() {
		if ( null !== $this->looked ) {
			return $this->looked;
		}
		$look = array( 'order' => null, 'error' => '', 'number' => '', 'contact' => '', 'limited' => false, 'sample' => false );
		// phpcs:disable WordPress.Security.NonceVerification -- the nonce is checked below; the links only fill the form or show one's own order.
		if ( isset( $_POST['sg_track_number'] ) || isset( $_POST['sg_track_parcel'] ) ) {
			$look['number']  = sanitize_text_field( wp_unslash( $_POST['sg_track_number'] ?? '' ) );
			$look['contact'] = sanitize_text_field( wp_unslash( $_POST['sg_track_contact'] ?? '' ) );
			$parcel          = sanitize_text_field( wp_unslash( $_POST['sg_track_parcel'] ?? '' ) );
			$valid           = isset( $_POST['sg_track_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sg_track_nonce'] ) ), 'sg_track' );
			$ip              = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
			if ( $this->blocked( $ip ) ) {
				$look['error'] = __( 'Too many tries. Please wait an hour and try again.', 'shopglut' );
			} elseif ( ! $valid ) {
				$look['error'] = __( 'The page was open too long. Please send the form again.', 'shopglut' );
			} else {
				if ( '' !== $parcel ) {
					$look['order']   = $this->find_by_tracking( $parcel );
					$look['limited'] = true;
				} else {
					$look['order'] = $this->find( $look['number'], $look['contact'] );
				}
				if ( ! $look['order'] ) {
					$this->failed( $ip );
					$look['error'] = __( 'No order found with these details. Please check what you typed.', 'shopglut' );
				}
			}
		} elseif ( isset( $_GET['sg_order'] ) && is_user_logged_in() ) {
			$order = wc_get_order( absint( $_GET['sg_order'] ) );
			if ( $order && 'shop_order' === $order->get_type() && (int) $order->get_customer_id() === get_current_user_id() ) {
				$look['order'] = $order;
			}
		} elseif ( isset( $_GET['sg_track'] ) ) {
			$look['number'] = sanitize_text_field( wp_unslash( $_GET['sg_track'] ) );
		}
		// A shop manager looking at a design sees it with the latest order.
		if ( ! $look['order'] && ! $look['error'] && ( isset( $_GET['shopglut_preview'] ) || isset( $_GET['shopglut_original'] ) ) && current_user_can( 'manage_woocommerce' ) ) {
			$orders = wc_get_orders( array( 'limit' => 1, 'type' => 'shop_order', 'status' => array( 'processing', 'completed', 'on-hold' ) ) );
			if ( $orders ) {
				$look['order']  = $orders[0];
				$look['sample'] = true;
			}
		}
		// phpcs:enable
		$this->looked = $look;
		return $look;
	}

	/** Forget the lookup (tests). */
	public function forget() {
		$this->looked = null;
		$this->page   = null;
	}

	/** The lookup form. */
	public function form() {
		$look = $this->lookup();
		$out  = '<form method="post" class="sg-track-form">' . wp_nonce_field( 'sg_track', 'sg_track_nonce', true, false );
		$out .= '<p><label>' . esc_html__( 'Order number', 'shopglut' ) . '<br><input type="text" name="sg_track_number" required value="' . esc_attr( $look['number'] ) . '"></label></p>';
		$out .= '<p><label>' . esc_html__( 'Billing email or phone', 'shopglut' ) . '<br><input type="text" name="sg_track_contact" required value="' . esc_attr( $look['contact'] ) . '"></label></p>';
		$out .= '<p class="sg-track-go"><button type="submit" class="button btn">' . esc_html__( 'Track', 'shopglut' ) . '</button></p></form>';
		if ( $this->opt( 'by_tracking', 0 ) ) {
			$out .= '<details class="sg-track-parcel"><summary>' . esc_html__( 'I only have a tracking number', 'shopglut' ) . '</summary><form method="post" class="sg-track-form">' . wp_nonce_field( 'sg_track', 'sg_track_nonce', true, false )
				. '<p><label>' . esc_html__( 'Tracking number', 'shopglut' ) . '<br><input type="text" name="sg_track_parcel" required minlength="8"></label></p><p class="sg-track-go"><button type="submit" class="button btn">' . esc_html__( 'Track', 'shopglut' ) . '</button></p></form></details>';
		}
		return $out;
	}

	/**
	 * Delivery address with the personal parts hidden: first name, town, region and country.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function masked_address( $order ) {
		$get  = static function ( $part ) use ( $order ) {
			$method = 'get_shipping_' . $part;
			$value  = (string) $order->$method();
			if ( '' !== $value ) {
				return $value;
			}
			$method = 'get_billing_' . $part;
			return (string) $order->$method();
		};
		$code = $get( 'postcode' );
		$name = $get( 'first_name' );
		$out  = array_filter(
			array(
				$name ? mb_substr( $name, 0, 1 ) . '***' : '',
				$get( 'address_1' ) ? '•••' : '',
				trim( $get( 'city' ) . ' ' . ( $code ? mb_substr( $code, 0, 2 ) . '••' : '' ) ),
				$get( 'country' ) && isset( WC()->countries->countries[ $get( 'country' ) ] ) ? WC()->countries->countries[ $get( 'country' ) ] : $get( 'country' ),
			)
		);
		return implode( ', ', $out );
	}

	/**
	 * The ordered items with pictures and amounts.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public function items_html( $order ) {
		if ( ! $this->opt( 'show_items', 1 ) ) {
			return '';
		}
		$rows = '';
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			$image   = $product && $this->opt( 'show_images', 1 ) ? $product->get_image( 'woocommerce_gallery_thumbnail' ) : '';
			$total   = $this->opt( 'show_totals', 1 ) ? '<span class="sg-ti-total">' . wp_kses_post( $order->get_formatted_line_subtotal( $item ) ) . '</span>' : '';
			$rows   .= '<li>' . $image . '<span class="sg-ti-name">' . esc_html( $item->get_name() ) . ' × ' . esc_html( $item->get_quantity() ) . '</span>' . $total . '</li>';
		}
		if ( $rows && $this->opt( 'show_totals', 1 ) ) {
			$rows .= '<li class="sg-ti-sum"><span class="sg-ti-name">' . esc_html__( 'Total', 'shopglut' ) . '</span><span class="sg-ti-total">' . wp_kses_post( $order->get_formatted_order_total() ) . '</span></li>';
		}
		return $rows ? '<ul class="sg-track-items">' . $rows . '</ul>' : '';
	}

	/** The delivery address block, when the settings show it. */
	public function address_html( $order ) {
		$address = $this->opt( 'show_address', 0 ) ? self::masked_address( $order ) : '';
		return $address ? '<p class="sg-track-address"><strong>' . esc_html__( 'Delivering to', 'shopglut' ) . '</strong><br>' . esc_html( $address ) . '</p>' : '';
	}

	/** The print button, when the settings show it. */
	public function print_button() {
		return $this->opt( 'print_button', 1 ) ? '<p class="sg-track-print"><button type="button" class="button btn ghost" onclick="window.print()">' . esc_html__( 'Print', 'shopglut' ) . '</button></p>' : '';
	}

	/**
	 * [shopglut_order_tracking]
	 *
	 * @return string
	 */
	public function shortcode() {
		$look = $this->lookup();
		$out  = '<div class="sg-track"><h3>' . esc_html( $this->opt( 'title', __( 'Track your order', 'shopglut' ) ) ) . '</h3>' . $this->form();
		if ( $look['error'] ) {
			$out .= '<p class="sg-track-error">' . esc_html( $look['error'] ) . '</p>';
		}
		if ( $look['order'] ) {
			$out .= $this->result( $look['order'], $look['limited'] );
		}
		return $out . '</div><style>' . self::CSS . '</style>';
	}

	/**
	 * Result block.
	 *
	 * @param WC_Order $order   Order.
	 * @param bool     $limited Only status and tracking (found by tracking number).
	 * @return string
	 */
	private function result( $order, $limited = false ) {
		$out  = '<div class="sg-track-result">';
		$out .= $limited ? '' : '<p>' . esc_html__( 'Order', 'shopglut' ) . ' <strong>#' . esc_html( $order->get_order_number() ) . '</strong> · ' . esc_html( wc_format_datetime( $order->get_date_created() ) ) . '</p>';
		$out .= '<p>' . esc_html__( 'Status:', 'shopglut' ) . ' <span class="sg-track-status">' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</span>';
		$cs   = (string) $order->get_meta( '_bgl_courier_status' );
		$out .= $cs ? ' · ' . esc_html__( 'Courier:', 'shopglut' ) . ' ' . esc_html( ucwords( str_replace( '_', ' ', $cs ) ) ) : '';
		$out .= '</p>';
		if ( $this->opt( 'timeline', 1 ) ) {
			$out .= $this->timeline( $order );
		}
		$out .= $this->tracking_line( $order );
		if ( ! $limited ) {
			$out .= $this->items_html( $order ) . $this->address_html( $order ) . $this->updates( $order );
			$out .= (string) apply_filters( 'shopglut_tracking_after', '', $order ) . $this->print_button();
		}
		return $out . '</div>';
	}

	/**
	 * Steps of an order, from what the order itself records.
	 *
	 * @param WC_Order $order Order.
	 * @return array[] label, done, date.
	 */
	public function steps( $order ) {
		$status    = $order->get_status();
		$shipments = $this->shipments ? ShopGlut_Shipments::of( $order ) : array();
		$listed    = static function ( $text ) {
			return array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) $text ) ) ) );
		};
		$completed = 'completed' === $status;
		$shipped   = $completed || 'sg-shipped' === $status || (bool) $shipments || in_array( $status, $listed( $this->opt( 'shipped_statuses' ) ), true );
		$working   = 'processing' === $status || in_array( $status, $listed( $this->opt( 'processing_statuses' ) ), true );
		$format    = static function ( $date ) {
			return $date ? wc_format_datetime( $date ) : '';
		};
		$steps = array(
			array( __( 'Order placed', 'shopglut' ), true, $format( $order->get_date_created() ) ),
			array( __( 'Processing', 'shopglut' ), $shipped || $working || (bool) $order->get_date_paid(), $format( $order->get_date_paid() ) ),
			array( __( 'Shipped', 'shopglut' ), $shipped, $shipments ? wp_date( get_option( 'date_format' ), strtotime( $shipments[0]['date'] . ' 12:00' ) ) : '' ),
			array( __( 'Completed', 'shopglut' ), $completed, $format( $order->get_date_completed() ) ),
		);
		/**
		 * Steps of an order. Pro adds delivery steps.
		 *
		 * @param array[]  $steps label, done, date.
		 * @param WC_Order $order Order.
		 */
		return (array) apply_filters( 'shopglut_tracking_steps', $steps, $order );
	}

	public function timeline( $order ) {
		if ( $order->has_status( array( 'cancelled', 'failed', 'refunded' ) ) ) {
			return '';
		}
		$out = '<ol class="sg-track-steps">';
		foreach ( $this->steps( $order ) as $step ) {
			$out .= '<li class="' . ( $step[1] ? 'is-done' : '' ) . '"><span>' . esc_html( $step[0] ) . '</span>' . ( $step[1] && $step[2] ? '<small>' . esc_html( $step[2] ) . '</small>' : '' ) . '</li>';
		}
		return $out . '</ol>';
	}

	/**
	 * Courier tracking number, with its link when BusinessGlut knows it.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public function tracking_line( $order ) {
		$out = $this->shipments ? $this->shipments->html( $order ) : '';
		$t   = $order->get_meta( '_bgl_tracking' );
		if ( is_array( $t ) && ! empty( $t['number'] ) ) {
			$link = '';
			if ( class_exists( 'BusinessGlut_Modules' ) ) {
				$mod  = BusinessGlut_Modules::get_instance()->instance( 'shipment-tracking' );
				$link = $mod ? $mod->link( $t ) : '';
			}
			$num  = $link ? '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html( $t['number'] ) . '</a>' : esc_html( $t['number'] );
			$out .= '<p>' . esc_html__( 'Tracking:', 'shopglut' ) . ' ' . esc_html( ucfirst( (string) $t['courier'] ) ) . ' ' . $num . '</p>';
		}
		return $out;
	}

	/**
	 * Order updates written for the customer, when the settings show them.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public function updates( $order ) {
		$out = '';
		if ( $this->opt( 'show_notes', 1 ) ) {
			$notes = $order->get_customer_order_notes();
			if ( $notes ) {
				$out .= '<p><strong>' . esc_html__( 'Updates', 'shopglut' ) . '</strong></p><ul>';
				foreach ( $notes as $note ) {
					$out .= '<li>' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $note->comment_date ) ) ) . ': ' . wp_kses_post( wpautop( wptexturize( $note->comment_content ) ) ) . '</li>';
				}
				$out .= '</ul>';
			}
		}
		return $out;
	}

	public function design_slots() {
		return array( 'order_tracking' => array( $this, 'design_tracking' ) );
	}

	/**
	 * Under a page design's order steps: courier, tracking number and updates. The design has already checked
	 * that the visitor may see this order.
	 *
	 * @param WC_Product|null      $product Unused.
	 * @param ShopGlut_Design_View $view    View.
	 * @param WC_Order             $order   Order.
	 * @return string
	 */
	public function design_tracking( $product, $view, $order ) {
		if ( ! $order instanceof WC_Order ) {
			return '';
		}
		$courier = (string) $order->get_meta( '_bgl_courier_status' );
		$out     = $courier ? '<p>' . esc_html__( 'Courier:', 'shopglut' ) . ' ' . esc_html( ucwords( str_replace( '_', ' ', $courier ) ) ) . '</p>' : '';
		$out    .= $this->tracking_line( $order ) . $this->updates( $order );
		return $out ? '<div class="sg-track-result">' . $out . '</div>' : '';
	}
}

return 'ShopGlut_Module_Order_Tracking';
