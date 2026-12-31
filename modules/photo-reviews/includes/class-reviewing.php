<?php
/**
 * Writing and reading reviews: who may review, starting values and quick phrases, tags, initial avatars,
 * card style, dark colours, and sending without a page reload.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Review_Reviewing class.
 */
class ShopGlut_Review_Reviewing {

	const TAGS = '_sg_tags';

	/** @var ShopGlut_Module_Photo_Reviews */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_filter( 'preprocess_comment', array( $this, 'permit' ), 12 );
		add_action( 'comment_form_before', array( $this, 'rule_notice' ) );
		add_action( 'comment_form_logged_in_after', array( $this, 'helpers' ), 12 );
		add_action( 'comment_form_after_fields', array( $this, 'helpers' ), 12 );
		add_action( 'comment_post', array( $this, 'auto_tag' ), 30 );
		add_filter( 'comments_template_query_args', array( $this, 'tag_query' ), 25 );
		add_action( 'woocommerce_review_after_comment_text', array( $this, 'show_tags' ), 6 );
		add_action( 'shopglut_review_admin_box', array( $this, 'admin_tags' ), 5 );
		add_action( 'shopglut_review_admin_save', array( $this, 'admin_save' ), 5 );
		add_filter( 'pre_get_avatar', array( $this, 'avatar' ), 20, 3 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'photo-reviews', $key, $default );
	}

	/** Whether this person may review the product. */
	public function may_review( $product_id, $user_id, $email ) {
		$who = (string) $this->opt( 'who_can' );
		if ( 'registered' === $who ) {
			return (bool) $user_id;
		}
		if ( 'buyers' !== $who ) {
			return true;
		}
		$statuses = array_filter( array_map( 'sanitize_key', explode( ',', (string) $this->opt( 'review_statuses', 'completed' ) ) ) );
		$query    = array( 'limit' => 100, 'type' => 'shop_order', 'status' => $statuses ? $statuses : array( 'completed' ) );
		$orders   = array();
		if ( $user_id ) {
			$orders = wc_get_orders( $query + array( 'customer_id' => (int) $user_id ) );
		}
		if ( is_email( $email ) ) {
			$orders = array_merge( $orders, wc_get_orders( $query + array( 'billing_email' => $email ) ) );
		}
		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				if ( (int) $item->get_product_id() === (int) $product_id ) {
					return true;
				}
			}
		}
		return false;
	}

	/** Says the rule before someone writes a review that would be refused. */
	public function rule_notice() {
		if ( ! function_exists( 'is_product' ) || ! is_product() || current_user_can( 'moderate_comments' ) ) {
			return;
		}
		$user = wp_get_current_user();
		if ( $this->may_review( get_the_ID(), $user->ID, $user->user_email ) ) {
			return;
		}
		$text = 'registered' === $this->opt( 'who_can' ) ? __( 'Please sign in to review this product.', 'shopglut' ) : __( 'Only customers who bought this product can review it. Sign in with the account you ordered with.', 'shopglut' );
		echo '<p class="sg-review-rule">' . esc_html( $text ) . ' <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Sign in', 'shopglut' ) . '</a></p>';
	}

	public function permit( $data ) {
		if ( ! ShopGlut_Review_Form::is_review( $data ) || current_user_can( 'moderate_comments' ) ) {
			return $data;
		}
		// A signed order link already proves the purchase.
		if ( ! empty( $_GET['sg_review_order'] ) && ShopGlut_Review_Order_Form::order( absint( $_GET['sg_review_order'] ), isset( $_GET['sg_key'] ) ? sanitize_key( $_GET['sg_key'] ) : '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $data;
		}
		// An address typed by a visitor proves nothing, so only signed-in accounts count as buyers here.
		$user_id = (int) ( $data['user_id'] ?? 0 );
		$user_id = $user_id ? $user_id : (int) ( $data['user_ID'] ?? 0 );
		if ( ! $this->may_review( $data['comment_post_ID'], $user_id, $user_id ? $data['comment_author_email'] : '' ) ) {
			wp_die( esc_html( 'registered' === $this->opt( 'who_can' ) ? __( 'Please sign in to review this product.', 'shopglut' ) : __( 'Only customers who bought this product can review it. Sign in with the account you ordered with.', 'shopglut' ) ), '', array( 'back_link' => true, 'response' => 403 ) );
		}
		return $data;
	}

	/** Quick phrases and starting values for the product's review form. */
	public function helpers() {
		if ( is_product() ) {
			$this->print_helpers();
		}
	}

	public function print_helpers() {
		$stars   = (int) $this->opt( 'default_stars', 0 );
		$text    = (string) $this->opt( 'default_text' );
		$phrases = array_slice( array_filter( array_map( 'trim', explode( "\n", (string) $this->opt( 'canned' ) ) ) ), 0, 20 );
		if ( ! $stars && '' === $text && ! $phrases ) {
			return;
		}
		$this->module->enqueue();
		echo '<div class="sg-review-helpers" data-stars="' . (int) $stars . '" data-text="' . esc_attr( $text ) . '">';
		foreach ( $phrases as $phrase ) {
			echo '<button type="button" class="sg-canned">' . esc_html( $phrase ) . '</button> ';
		}
		echo '</div>';
	}

	/** Tags of a review. */
	public static function tags( $comment_id ) {
		return array_values( array_filter( (array) get_comment_meta( $comment_id, self::TAGS, true ) ) );
	}

	private function clean_tags( $list ) {
		return array_slice( array_values( array_unique( array_filter( array_map( 'sanitize_text_field', array_map( 'trim', (array) $list ) ) ) ) ), 0, 10 );
	}

	/** Tag a new review with each listed word its text holds. */
	public function auto_tag( $comment_id ) {
		$comment = get_comment( $comment_id );
		$words   = array_filter( array_map( 'trim', explode( ',', (string) $this->opt( 'auto_tags' ) ) ) );
		if ( ! $comment || ! $words || 'product' !== get_post_type( $comment->comment_post_ID ) ) {
			return;
		}
		$found = array();
		foreach ( $words as $word ) {
			if ( false !== mb_stripos( $comment->comment_content, $word ) ) {
				$found[] = $word;
			}
		}
		if ( $found ) {
			update_comment_meta( $comment_id, self::TAGS, wp_slash( $this->clean_tags( $found ) ) );
		}
	}

	public function tag_query( $args ) {
		$tag = isset( $_GET['sg_tag'] ) ? sanitize_text_field( wp_unslash( $_GET['sg_tag'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $tag && is_singular( 'product' ) ) {
			$args['meta_query'][] = array( 'key' => self::TAGS, 'value' => '"' . $tag . '"', 'compare' => 'LIKE' );
		}
		return $args;
	}

	public function show_tags( $comment ) {
		$tags = self::tags( $comment->comment_ID );
		if ( ! $tags || 'product' !== get_post_type( $comment->comment_post_ID ) ) {
			return;
		}
		$base = get_permalink( $comment->comment_post_ID );
		echo '<p class="sg-review-tags">';
		foreach ( $tags as $tag ) {
			echo '<a rel="nofollow" href="' . esc_url( add_query_arg( 'sg_tag', rawurlencode( $tag ), $base ) . '#reviews' ) . '">' . esc_html( $tag ) . '</a> ';
		}
		echo '</p>';
	}

	public function admin_tags( $comment ) {
		echo '<p><label>' . esc_html__( 'Tags, comma separated', 'shopglut' ) . ' <input type="text" class="widefat" name="sg_tags" value="' . esc_attr( implode( ', ', self::tags( $comment->comment_ID ) ) ) . '"></label></p>';
	}

	/** Called after the screen checked nonce and rights. */
	public function admin_save( $comment_id ) {
		if ( ! isset( $_POST['sg_tags'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		$tags = $this->clean_tags( explode( ',', sanitize_text_field( wp_unslash( $_POST['sg_tags'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$tags ? update_comment_meta( $comment_id, self::TAGS, wp_slash( $tags ) ) : delete_comment_meta( $comment_id, self::TAGS );
	}

	/** A circle with the reviewer's initials in place of the avatar. */
	public function avatar( $avatar, $id_or_email, $args ) {
		if ( is_admin() || ! $this->opt( 'initials', 0 ) || ! $id_or_email instanceof WP_Comment || 'product' !== get_post_type( $id_or_email->comment_post_ID ) ) {
			return $avatar;
		}
		$text = '';
		foreach ( array_slice( preg_split( '/\s+/', trim( get_comment_author( $id_or_email ) ) ), 0, 2 ) as $word ) {
			$text .= mb_strtoupper( mb_substr( $word, 0, 1 ) );
		}
		$size = max( 20, (int) ( $args['size'] ?? 60 ) );
		return '<span class="avatar sg-initials" aria-hidden="true" style="width:' . $size . 'px;height:' . $size . 'px;font-size:' . (int) round( $size * 0.38 ) . 'px;background:hsl(' . ( crc32( $text ) % 360 ) . ',45%,40%)">' . esc_html( $text ) . '</span>';
	}

	public function body_class( $classes ) {
		if ( in_array( $this->opt( 'style' ), array( 'cards', 'lines', 'bubbles', 'columns' ), true ) ) {
			$classes[] = 'sg-reviews-' . $this->opt( 'style' );
		}
		if ( in_array( $this->opt( 'color_mode' ), array( 'auto', 'dark' ), true ) ) {
			$classes[] = 'sg-reviews-' . $this->opt( 'color_mode' );
		}
		$kit = ShopGlut_Kit::get( 'photo-reviews' );
		if ( $kit && $kit->style() ) {
			$classes[] = 'sg-reviews-skin';
		}
		return $classes;
	}
}
