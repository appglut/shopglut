<?php
/**
 * "Would you recommend it?", Elementor widgets, the order QR code, and emails in the order's language.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Review_Extras class.
 */
class ShopGlut_Review_Extras {

	const META = '_sg_recommend';

	/** @var ShopGlut_Module_Photo_Reviews */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'shopglut_review_form_top', array( $this, 'field' ), 5 );
		add_action( 'comment_post', array( $this, 'save' ), 22 );
		add_action( 'woocommerce_review_after_comment_text', array( $this, 'show' ), 4 );
		add_filter( 'shopglut_review_summary_extra', array( $this, 'summary' ), 5, 2 );
		add_action( 'elementor/widgets/register', array( $this, 'elementor' ) );
		add_action( 'shopglut_review_before_send', array( $this, 'language' ) );
		add_action( 'shopglut_review_after_send', array( $this, 'language_back' ) );
		add_action( 'init', array( $this, 'strings' ), 20 );
		add_filter( 'shopglut_review_string', array( $this, 'translate' ), 10, 2 );
	}

	private function on() {
		return (bool) shopglut_get_module_setting( 'photo-reviews', 'recommend', 0 );
	}

	public function field() {
		if ( $this->on() ) {
			echo '<p class="comment-form-sg-recommend"><label>' . esc_html__( 'Would you recommend it?', 'shopglut' ) . ' <select name="sg_recommend"><option value="">—</option><option value="yes">' . esc_html__( 'Yes', 'shopglut' ) . '</option><option value="no">' . esc_html__( 'No', 'shopglut' ) . '</option></select></label></p>';
		}
	}

	public function save( $comment_id ) {
		$comment = get_comment( $comment_id );
		$value   = isset( $_POST['sg_recommend'] ) ? sanitize_key( $_POST['sg_recommend'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress checked the form.
		if ( $this->on() && $comment && ! $comment->comment_parent && 'product' === get_post_type( $comment->comment_post_ID ) && in_array( $value, array( 'yes', 'no' ), true ) ) {
			update_comment_meta( $comment_id, self::META, $value );
		}
	}

	public function show( $comment ) {
		$value = get_comment_meta( $comment->comment_ID, self::META, true );
		if ( $value ) {
			echo '<p class="sg-review-recommend">' . esc_html( 'yes' === $value ? __( '👍 Recommends this product', 'shopglut' ) : __( '👎 Does not recommend this product', 'shopglut' ) ) . '</p>';
		}
	}

	/** Share of reviewers who recommend the product. */
	public function percent( $product_id ) {
		$all = get_comments( array( 'post_id' => $product_id, 'status' => 'approve', 'meta_key' => self::META, 'number' => 1000 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$yes = 0;
		foreach ( $all as $c ) {
			$yes += 'yes' === get_comment_meta( $c->comment_ID, self::META, true ) ? 1 : 0;
		}
		return $all ? array( (int) round( 100 * $yes / count( $all ) ), count( $all ) ) : null;
	}

	public function summary( $html, $product ) {
		$p = $this->on() ? $this->percent( $product->get_id() ) : null;
		/* translators: 1: percent, 2: number of answers. */
		return $p ? $html . '<p class="sg-recommend-share">' . esc_html( sprintf( __( '%1$d%% recommend it (%2$d answers)', 'shopglut' ), $p[0], $p[1] ) ) . '</p>' : $html;
	}

	/** Shortcodes offered as Elementor widgets: tag => title, attributes. */
	public static function elements() {
		return apply_filters(
			'shopglut_review_elements',
			array(
				'shopglut_reviews'       => array( 'title' => __( 'Customer reviews', 'shopglut' ), 'atts' => array( 'layout' => 'grid', 'number' => '12', 'columns' => '3', 'product' => '', 'category' => '', 'rating' => '', 'photos' => '', 'sort' => 'newest' ) ),
				'shopglut_review_form'   => array( 'title' => __( 'Review form', 'shopglut' ), 'atts' => array( 'id' => '' ) ),
				'shopglut_review_photos' => array( 'title' => __( 'Review photos', 'shopglut' ), 'atts' => array( 'id' => '' ) ),
				'shopglut_trust_badge'   => array( 'title' => __( 'Review trust badge', 'shopglut' ), 'atts' => array() ),
				'shopglut_shop_reviews'  => array( 'title' => __( 'Shop reviews', 'shopglut' ), 'atts' => array( 'number' => '10' ) ),
			)
		);
	}

	public function elementor( $manager ) {
		require_once __DIR__ . '/class-elementor.php';
		foreach ( array_keys( self::elements() ) as $tag ) {
			$manager->register( new ShopGlut_Reviews_Elementor( array(), array( 'sg_tag' => $tag ) ) );
		}
	}

	/** Polylang: let the shop's own texts be translated. */
	public function strings() {
		if ( ! function_exists( 'pll_register_string' ) ) {
			return;
		}
		foreach ( array( 'reminder_subject', 'reminder_text', 'consent_text' ) as $key ) {
			$value = (string) shopglut_get_module_setting( 'photo-reviews', $key, '' );
			if ( $value ) {
				pll_register_string( $key, $value, 'ShopGlut', 'reminder_text' === $key );
			}
		}
	}

	public function translate( $text, $order ) {
		if ( function_exists( 'pll_get_post_language' ) && function_exists( 'pll_translate_string' ) ) {
			$lang = (string) $order->get_meta( '_pll_language' );
			$lang = $lang ? $lang : (string) $order->get_meta( 'lang' );
			return $lang ? pll_translate_string( $text, $lang ) : $text;
		}
		return $text;
	}

	/** WPML: write the request in the language the customer ordered in. */
	public function language( $order ) {
		$lang = $order->get_meta( 'wpml_language' );
		if ( $lang ) {
			do_action( 'wpml_switch_language', $lang );
		}
	}

	public function language_back() {
		do_action( 'wpml_switch_language', null );
	}
}
