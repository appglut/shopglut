<?php
/**
 * Variation Swatches: the swatches of attribute values in the module's CSV file.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Swatches_Extras class.
 */
class ShopGlut_Swatches_Extras {

	const COLUMN = 'shopglut_swatches';

	public function __construct() {
		ShopGlut_Csv::register( 'product-swatches', array(
			'columns' => static function () {
				return array( self::COLUMN => __( 'Swatches', 'shopglut' ) );
			},
			'get'     => function ( $product ) {
				return $this->export_value( '', $product );
			},
			'set'     => array( $this, 'import_value' ),
		) );
	}

	/* CSV: the swatches of the product's attribute values, and the "plain dropdowns" choice. */

	public function export_value( $value, $product ) {
		$terms = array();
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->is_taxonomy() ) {
				continue;
			}
			foreach ( (array) $attribute->get_terms() as $term ) {
				$data = array_filter(
					array(
						'color' => get_term_meta( $term->term_id, ShopGlut_Swatches::META_COLOR, true ),
						'image' => (string) wp_get_attachment_url( (int) get_term_meta( $term->term_id, ShopGlut_Swatches::META_IMAGE, true ) ),
						'label' => get_term_meta( $term->term_id, ShopGlut_Swatches::META_LABEL, true ),
					)
				);
				if ( $data ) {
					$terms[ $term->taxonomy ][ $term->slug ] = $data;
				}
			}
		}
		$out = array_filter( array( 'off' => $product->get_meta( '_shopglut_swatches_off' ), 'terms' => $terms ) );
		return $out ? wp_json_encode( $out ) : '';
	}

	public function import_value( $product, $data ) {
		$in = isset( $data[ self::COLUMN ] ) ? json_decode( (string) $data[ self::COLUMN ], true ) : null;
		if ( ! is_array( $in ) ) {
			return;
		}
		if ( 'yes' === ( $in['off'] ?? '' ) ) {
			$product->update_meta_data( '_shopglut_swatches_off', 'yes' );
			$product->save();
		}
		if ( ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		foreach ( (array) ( $in['terms'] ?? array() ) as $taxonomy => $values ) {
			if ( 0 !== strpos( (string) $taxonomy, 'pa_' ) || ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			foreach ( (array) $values as $slug => $swatch ) {
				$term = get_term_by( 'slug', sanitize_title( $slug ), $taxonomy );
				if ( ! $term || ! is_array( $swatch ) ) {
					continue;
				}
				// Only pictures already in this site's media library are linked; nothing is downloaded.
				if ( isset( $swatch['image'] ) ) {
					$swatch['image'] = attachment_url_to_postid( esc_url_raw( (string) $swatch['image'] ) );
					if ( ! $swatch['image'] ) {
						unset( $swatch['image'] );
					}
				}
				ShopGlut_Swatches_Admin::set_term( $term->term_id, $swatch );
			}
		}
	}
}
