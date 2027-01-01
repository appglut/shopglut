<?php
/**
 * File Preview admin: the Files column and filter of the products list.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_File_Preview_Admin class.
 */
class ShopGlut_File_Preview_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
	}

	/**
	 * Types of a product's preview files; the ones visitors cannot see are crossed out.
	 *
	 * @param int $id Product ID.
	 * @return string HTML.
	 */
	public static function types( $id ) {
		$files = ShopGlut_File_Preview_Files::items( $id ) ? ShopGlut_File_Preview_Files::resolved( $id ) : array();
		$out   = array();
		foreach ( $files as $file ) {
			$shown = $file['enabled'] && '' !== $file['group'] && ! $file['protected'];
			$ext   = '' !== $file['ext'] ? strtoupper( $file['ext'] ) : '?';
			$out[] = $shown
				? '<span title="' . esc_attr( $file['label'] ) . '">' . esc_html( $ext ) . '</span>'
				/* translators: %s: file name */
				: '<del title="' . esc_attr( sprintf( __( '%s: not shown to customers', 'shopglut' ), $file['label'] ) ) . '">' . esc_html( $ext ) . '</del>';
		}
		return $out ? implode( ', ', $out ) : '<span aria-hidden="true">–</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	public static function menu() {
		ShopGlut_Admin::add_tab( 'file-preview', __( 'Products with files', 'shopglut' ), 'edit_products', 'products', array( __CLASS__, 'screen' ) );
	}

	public static function screen() {
		ShopGlut_Screen::open( __( 'Products with files', 'shopglut' ), __( 'Products that have preview files. A crossed-out type is not shown to customers.', 'shopglut' ) );
		ShopGlut_Screen::card();
		ShopGlut_Lists::show(
			array(
				'module' => 'file-preview',
				'tab'    => 'products',
				'query'  => array(
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- Admin list only.
						'relation' => 'OR',
						array( 'key' => ShopGlut_File_Preview_Files::META, 'value' => 'a:0:{}', 'compare' => '!=' ),
						array(
							'relation' => 'AND',
							array( 'key' => ShopGlut_File_Preview_Files::META, 'compare' => 'NOT EXISTS' ),
							array( 'key' => ShopGlut_File_Preview_Files::OLD_META, 'compare' => 'EXISTS' ),
						),
					),
				),
				'head'   => array( __( 'Product', 'shopglut' ), __( 'Files', 'shopglut' ) ),
				'row'    => static function ( $product ) {
					return array( ShopGlut_Lists::product_link( $product ), self::types( $product->get_id() ) );
				},
				'empty'  => __( 'No product has preview files.', 'shopglut' ),
			)
		);
		ShopGlut_Screen::close();
	}
}
