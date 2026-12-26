<?php
/**
 * Beyond product reviews: reviews of the shop, ratings on other post types, product identifiers, the Google
 * Shopping product feed and referral links.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Review_Shop class.
 */
class ShopGlut_Review_Shop {

	const TYPE = 'sg_shop_review';

	/** @var ShopGlut_Module_Photo_Reviews */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_shortcode( 'shopglut_shop_reviews', array( $this, 'shortcode' ) );
		add_action( 'shopglut_review_page_bottom', array( $this, 'order_form' ) );
		// Other post types.
		add_action( 'comment_form_logged_in_after', array( $this, 'rating_field' ), 9 );
		add_action( 'comment_form_after_fields', array( $this, 'rating_field' ), 9 );
		add_action( 'comment_post', array( $this, 'save_rating' ), 19 );
		add_filter( 'comment_text', array( $this, 'show_on_post' ), 20, 2 );
		// Identifiers.
		add_filter( 'woocommerce_structured_data_product', array( $this, 'identifier_data' ), 10, 2 );
		add_action( 'template_redirect', array( $this, 'feed' ) );
		// Referrals.
		add_action( 'template_redirect', array( $this, 'remember_referrer' ), 2 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'referred' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'referred' ) );
		add_action( 'woocommerce_account_dashboard', array( $this, 'referral_link' ) );
		add_action( 'woocommerce_thankyou', array( $this, 'referral_link' ), 30 );
	}

	private static function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'photo-reviews', $key, $default );
	}

	/** Post types other than products that take ratings and photos. */
	public static function post_types() {
		return array_diff( array_filter( array_map( 'sanitize_key', explode( ',', (string) self::opt( 'post_types' ) ) ) ), array( 'product' ) );
	}

	/** Whether comments on this post are reviews. */
	public static function reviewable( $post_id ) {
		$type = get_post_type( $post_id );
		return 'product' === $type || ( $type && in_array( $type, self::post_types(), true ) );
	}

	private function other( $post_id ) {
		return in_array( get_post_type( $post_id ), self::post_types(), true );
	}

	private static function stars( $n ) {
		return str_repeat( '★', $n ) . str_repeat( '☆', max( 0, 5 - $n ) );
	}

	private static function rating_select( $id, $name, $required ) {
		$out = '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . ( $required ? ' required' : '' ) . '><option value="">—</option>';
		for ( $n = 5; $n >= 1; $n-- ) {
			/* translators: %d: stars. */
			$out .= '<option value="' . $n . '">' . esc_html( sprintf( _n( '%d star', '%d stars', $n, 'shopglut' ), $n ) ) . '</option>';
		}
		return $out . '</select>';
	}

	public function rating_field() {
		if ( is_singular() && $this->other( get_the_ID() ) ) {
			$this->module->enqueue();
			echo '<p class="comment-form-sg-rating"><label for="sg_post_rating">' . esc_html__( 'Your rating', 'shopglut' ) . '</label> ' . self::rating_select( 'sg_post_rating', 'sg_post_rating', false ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	public function save_rating( $comment_id ) {
		$comment = get_comment( $comment_id );
		$rating  = isset( $_POST['sg_post_rating'] ) ? absint( $_POST['sg_post_rating'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress checked the form.
		if ( $comment && ! $comment->comment_parent && $this->other( $comment->comment_post_ID ) && $rating >= 1 && $rating <= 5 ) {
			update_comment_meta( $comment_id, 'rating', $rating );
		}
	}

	public function show_on_post( $text, $comment = null ) {
		if ( is_admin() || ! $comment || ! $this->other( $comment->comment_post_ID ) ) {
			return $text;
		}
		$rating = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
		$thumbs = $this->module->thumbs( array_filter( array_map( 'absint', (array) get_comment_meta( $comment->comment_ID, ShopGlut_Module_Photo_Reviews::META, true ) ) ) );
		if ( $thumbs ) {
			$this->module->enqueue();
		}
		return ( $rating ? '<span class="sg-stars">' . self::stars( $rating ) . '</span> ' : '' ) . $text . ( $thumbs ? '<span class="sg-review-photos">' . $thumbs . '</span>' : '' );
	}

	/** The page shop reviews hang on. */
	private function shop_page() {
		$id = (int) wc_get_page_id( 'shop' );
		return $id > 0 ? $id : (int) get_option( 'page_on_front' );
	}

	/** "Rate our shop" at the end of an order's review page. */
	public function order_form( $order ) {
		if ( ! self::opt( 'shop_rating', 0 ) || $order->get_meta( '_sg_shop_rated' ) || ! $this->shop_page() ) {
			return;
		}
		echo '<section id="sg-shop"><h2>' . esc_html__( 'Rate our shop', 'shopglut' ) . '</h2><form class="sg-review-form sg-shop-form" method="post" action="' . esc_url( ShopGlut_Review_Order_Form::url( $order ) ) . '"><p><label for="sg_shop_rating">' . esc_html__( 'Your rating', 'shopglut' ) . '</label> ' . self::rating_select( 'sg_shop_rating', 'sg_shop_rating', true ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><label for="sg_shop_text">' . esc_html__( 'Your review', 'shopglut' ) . '</label><textarea id="sg_shop_text" name="sg_shop_text" rows="3" required></textarea></p><p><button type="submit" class="button">' . esc_html__( 'Send review', 'shopglut' ) . '</button></p></form></section>';
	}

	/** Save a shop review sent from the order page. */
	public function submit( $order ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- the signed key in the address is the proof.
		$rating = isset( $_POST['sg_shop_rating'] ) ? absint( $_POST['sg_shop_rating'] ) : 0;
		$text   = isset( $_POST['sg_shop_text'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['sg_shop_text'] ) ) ) : '';
		// phpcs:enable
		if ( ! self::opt( 'shop_rating', 0 ) || $order->get_meta( '_sg_shop_rated' ) || ! $this->shop_page() ) {
			return new WP_Error( 'sg_done', __( 'The shop was already reviewed for this order.', 'shopglut' ) );
		}
		if ( $rating < 1 || $rating > 5 || '' === $text ) {
			return new WP_Error( 'sg_missing', __( 'Please give a rating and write your review.', 'shopglut' ) );
		}
		$name = trim( $order->get_billing_first_name() . ' ' . mb_substr( (string) $order->get_billing_last_name(), 0, 1 ) );
		$id   = wp_new_comment(
			wp_slash(
				array(
					'comment_post_ID'      => $this->shop_page(),
					'comment_author'       => $name ? $name : __( 'Customer', 'shopglut' ),
					'comment_author_email' => $order->get_billing_email(),
					'comment_author_url'   => '',
					'comment_content'      => $text,
					'comment_type'         => self::TYPE,
					'comment_parent'       => 0,
					'user_id'              => (int) $order->get_customer_id(),
					'comment_meta'         => array( 'rating' => $rating ),
				)
			),
			true
		);
		if ( ! is_wp_error( $id ) ) {
			$order->update_meta_data( '_sg_shop_rated', (int) $id );
			$order->save();
		}
		return $id;
	}

	/** [shopglut_shop_reviews number="10"]: average and list of the published shop reviews. */
	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'number' => 10 ), $atts );
		$all  = get_comments( array( 'type' => self::TYPE, 'status' => 'approve', 'number' => 1000 ) );
		if ( ! $all ) {
			return '';
		}
		$this->module->enqueue();
		$sum = 0;
		foreach ( $all as $c ) {
			$sum += (int) get_comment_meta( $c->comment_ID, 'rating', true );
		}
		/* translators: 1: average, 2: number of reviews. */
		$out = '<p class="sg-shop-average"><strong>' . esc_html( sprintf( __( '%1$s out of 5 from %2$s reviews', 'shopglut' ), number_format_i18n( $sum / count( $all ), 1 ), number_format_i18n( count( $all ) ) ) ) . '</strong></p><div class="sg-reviews is-grid">';
		foreach ( array_slice( $all, 0, min( 100, max( 1, (int) $atts['number'] ) ) ) as $c ) {
			$out .= '<article class="sg-review-card"><div class="sg-stars">' . self::stars( (int) get_comment_meta( $c->comment_ID, 'rating', true ) ) . '</div><p>' . esc_html( $c->comment_content ) . '</p><footer><strong>' . esc_html( $c->comment_author ) . '</strong> · ' . esc_html( get_comment_date( '', $c ) ) . '</footer></article>';
		}
		return $out . '</div>';
	}

	public static function identifiers( $product ) {
		$gtin = method_exists( $product, 'get_global_unique_id' ) ? $product->get_global_unique_id() : '';
		return array(
			'gtin'  => (string) $gtin,
			'mpn'   => (string) $product->get_meta( '_sg_mpn' ),
			'brand' => (string) $product->get_meta( '_sg_brand' ),
		);
	}

	public function identifier_data( $data, $product ) {
		if ( self::opt( 'identifiers', 0 ) ) {
			$ids = self::identifiers( $product );
			if ( $ids['mpn'] ) {
				$data['mpn'] = $ids['mpn'];
			}
			if ( $ids['brand'] ) {
				$data['brand'] = array( '@type' => 'Brand', 'name' => $ids['brand'] );
			}
		}
		return $data;
	}

	/** The product feed for Google Merchant Center. */
	public function xml() {
		$x   = static function ( $text ) {
			return htmlspecialchars( wp_strip_all_tags( (string) $text ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
		};
		$out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel><title>' . $x( get_bloginfo( 'name' ) ) . '</title><link>' . $x( home_url( '/' ) ) . '</link><description>' . $x( get_bloginfo( 'description' ) ) . '</description>';
		foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => 2000, 'visibility' => 'catalog' ) ) as $product ) {
			$image = wp_get_attachment_image_url( $product->get_image_id(), 'full' );
			$price = $product->get_price();
			if ( ! $image || '' === $price ) {
				continue;
			}
			$ids  = self::identifiers( $product );
			$out .= '<item><g:id>' . (int) $product->get_id() . '</g:id><g:title>' . $x( $product->get_name() ) . '</g:title><g:description>' . $x( $product->get_short_description() ? $product->get_short_description() : ( $product->get_description() ? $product->get_description() : $product->get_name() ) ) . '</g:description>';
			$out .= '<g:link>' . $x( $product->get_permalink() ) . '</g:link><g:image_link>' . $x( $image ) . '</g:image_link><g:availability>' . ( $product->is_in_stock() ? 'in_stock' : 'out_of_stock' ) . '</g:availability><g:condition>new</g:condition>';
			$out .= '<g:price>' . $x( wc_format_decimal( wc_get_price_to_display( $product, array( 'price' => $price ) ), 2 ) . ' ' . get_woocommerce_currency() ) . '</g:price>';
			foreach ( array( 'gtin', 'mpn', 'brand' ) as $key ) {
				if ( $ids[ $key ] ) {
					$out .= "<g:$key>" . $x( $ids[ $key ] ) . "</g:$key>";
				}
			}
			$out .= '</item>';
		}
		return $out . '</channel></rss>';
	}

	public function feed() {
		if ( empty( $_GET['sg_product_feed'] ) || ! self::opt( 'product_feed', 0 ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		header( 'Content-Type: application/xml; charset=utf-8' );
		echo $this->xml(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in xml().
		exit;
	}

	private static function code( $user_id ) {
		return $user_id . '-' . substr( wp_hash( 'sg_ref|' . $user_id ), 0, 8 );
	}

	/** The user a referral code belongs to, or 0. */
	public static function referrer( $code ) {
		$id = (int) $code;
		return $id && hash_equals( self::code( $id ), (string) $code ) && get_userdata( $id ) ? $id : 0;
	}

	public function remember_referrer() {
		$code = isset( $_GET['sg_ref'] ) ? sanitize_key( $_GET['sg_ref'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $code && self::opt( 'referrals', 0 ) && self::referrer( $code ) && ! headers_sent() ) {
			setcookie( 'sg_ref', $code, time() + 30 * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		}
	}

	public function referred( $order ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
		$user  = isset( $_COOKIE['sg_ref'] ) ? self::referrer( sanitize_key( $_COOKIE['sg_ref'] ) ) : 0;
		if ( ! $order || ! $user || ! self::opt( 'referrals', 0 ) || $order->get_meta( '_sg_referrer' ) || (int) $order->get_customer_id() === $user ) {
			return;
		}
		$order->update_meta_data( '_sg_referrer', $user );
		$order->add_order_note( sprintf( /* translators: %s: user name. */ __( 'Referred by %s.', 'shopglut' ), get_userdata( $user )->display_name ) );
		$order->save();
		ShopGlut_Review_Data::bump( 'referred' );
	}

	public function referral_link() {
		if ( self::opt( 'referrals', 0 ) && is_user_logged_in() ) {
			echo '<p class="sg-referral"><label>' . esc_html__( 'Share your link with a friend', 'shopglut' ) . ' <input type="text" readonly onfocus="this.select()" style="width:100%;max-width:420px" value="' . esc_attr( add_query_arg( 'sg_ref', self::code( get_current_user_id() ), home_url( '/' ) ) ) . '"></label></p>';
		}
	}
}
