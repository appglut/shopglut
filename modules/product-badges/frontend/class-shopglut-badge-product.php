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
		add_action( 'admin_menu', array( $this, 'menu' ) );
	}

	public static function get( $product_id ) {
		$data = get_post_meta( $product_id, self::META, true );
		return wp_parse_args( is_array( $data ) ? $data : array(), array( 'off' => '', 'hide' => array(), 'text' => '', 'bg' => '#111827', 'color' => '#ffffff', 'position' => 'top-left', 'shape' => '', 'picture' => '', 'mode' => 'add' ) );
	}

	public function menu() {
		ShopGlut_Admin::add_tab( 'product-badges', __( 'Products with badges', 'shopglut' ), 'edit_products', 'products', array( $this, 'screen' ) );
	}

	/** Which products a badge set applies to. */
	public function screen() {
		$sets    = ShopGlut_Layouts::active( 'product-badges' );
		$badges  = $GLOBALS['shopglut_product_badges'] ?? null;
		$picked  = isset( $_GET['set'] ) ? absint( $_GET['set'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a list filter.
		$ids     = array();
		$matches = array();
		foreach ( $sets && $badges ? wc_get_products( array( 'limit' => 3000, 'status' => array( 'publish', 'draft', 'private' ) ) ) : array() as $product ) {
			foreach ( $sets as $set ) {
				if ( ( ! $picked || $picked === (int) $set['id'] ) && $badges->set_matches( $set['id'], $product ) ) {
					$ids[]                             = $product->get_id();
					$matches[ $product->get_id() ][] = $set['name'];
				}
			}
		}
		$filter = '<label class="sg-ui-field"><span>' . esc_html__( 'Badge set', 'shopglut' ) . '</span><select name="set"><option value="">' . esc_html__( 'Any', 'shopglut' ) . '</option>';
		foreach ( (array) $sets as $set ) {
			$filter .= '<option value="' . (int) $set['id'] . '"' . selected( $picked, (int) $set['id'], false ) . '>' . esc_html( $set['name'] ) . '</option>';
		}
		ShopGlut_Screen::open( __( 'Products with badges', 'shopglut' ), __( 'Products where an active badge set applies.', 'shopglut' ) );
		ShopGlut_Screen::card();
		ShopGlut_Lists::show(
			array(
				'module' => 'product-badges',
				'tab'    => 'products',
				'query'  => array( 'post__in' => $ids ? array_unique( $ids ) : array( 0 ) ),
				'filter' => $filter . '</select></label>',
				'head'   => array( __( 'Product', 'shopglut' ), __( 'Badge sets', 'shopglut' ) ),
				'row'    => static function ( $product ) use ( $matches ) {
					return array( ShopGlut_Lists::product_link( $product ), esc_html( implode( ', ', array_unique( $matches[ $product->get_id() ] ?? array() ) ) ) );
				},
				'empty'  => __( 'No badge set applies to any product.', 'shopglut' ),
			)
		);
		ShopGlut_Screen::close();
	}
}
