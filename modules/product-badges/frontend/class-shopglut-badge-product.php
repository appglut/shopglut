<?php
/**
 * Product Badges: a product's own saved badge, and the badge filter of the products list.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Badge_Product class.
 */
class ShopGlut_Badge_Product {

	const META = '_shopglut_badges';

	public function __construct() {
		add_action( 'restrict_manage_posts', array( $this, 'filter_box' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_products' ) );
	}

	/** Product list: "Products where a badge set applies". */
	public function filter_box( $post_type ) {
		if ( 'product' !== $post_type ) {
			return;
		}
		$sets = ShopGlut_Layouts::active( 'product-badges' );
		if ( ! $sets ) {
			return;
		}
		$now = isset( $_GET['sg_badge_set'] ) ? absint( $_GET['sg_badge_set'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a list filter.
		echo '<select name="sg_badge_set"><option value="">' . esc_html__( 'All products (badge)', 'shopglut' ) . '</option>';
		foreach ( $sets as $set ) {
			echo '<option value="' . (int) $set['id'] . '"' . selected( $now, (int) $set['id'], false ) . '>' . esc_html( sprintf( /* translators: %s: badge set name */ __( 'Badge: %s', 'shopglut' ), $set['name'] ) ) . '</option>';
		}
		echo '</select>';
	}

	public function filter_products( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) || empty( $_GET['sg_badge_set'] ) || empty( $GLOBALS['shopglut_product_badges'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a list filter.
			return;
		}
		$set = absint( $_GET['sg_badge_set'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ids = array();
		foreach ( wc_get_products( array( 'limit' => 3000, 'return' => 'objects', 'status' => array( 'publish', 'draft', 'private' ) ) ) as $product ) {
			if ( $GLOBALS['shopglut_product_badges']->set_matches( $set, $product ) ) {
				$ids[] = $product->get_id();
			}
		}
		$query->set( 'post__in', $ids ? $ids : array( 0 ) );
	}

	public static function get( $product_id ) {
		$data = get_post_meta( $product_id, self::META, true );
		return wp_parse_args( is_array( $data ) ? $data : array(), array( 'off' => '', 'hide' => array(), 'text' => '', 'bg' => '#111827', 'color' => '#ffffff', 'position' => 'top-left', 'shape' => '', 'picture' => '', 'mode' => 'add' ) );
	}
}
