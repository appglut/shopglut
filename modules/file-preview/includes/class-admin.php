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
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'cell' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filter' ), 20 );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_query' ) );
	}

	/** Files column of the products list. */
	public static function column( $columns ) {
		$columns['sg_files'] = __( 'Files', 'shopglut' );
		return $columns;
	}

	/**
	 * Types of a product's preview files; the ones visitors cannot see are crossed out.
	 *
	 * @param string $column Column.
	 * @param int    $id     Product ID.
	 * @return void
	 */
	public static function cell( $column, $id ) {
		if ( 'sg_files' !== $column ) {
			return;
		}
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
		echo $out ? implode( ', ', $out ) : '<span aria-hidden="true">–</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/** Whether the products list is filtered to products with preview files. */
	private static function filtering() {
		return isset( $_GET['sg_files'] ) && 'yes' === $_GET['sg_files']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- list filter.
	}

	public static function filter( $type ) {
		if ( 'product' === $type ) {
			echo '<select name="sg_files"><option value="">' . esc_html__( 'With or without preview files', 'shopglut' ) . '</option><option value="yes"' . selected( self::filtering(), true, false ) . '>' . esc_html__( 'With preview files', 'shopglut' ) . '</option></select>';
		}
	}

	public static function filter_query( $query ) {
		if ( ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) || ! self::filtering() ) {
			return;
		}
		$meta   = (array) $query->get( 'meta_query' );
		$meta[] = array(
			'relation' => 'OR',
			array(
				'key'     => ShopGlut_File_Preview_Files::META,
				'value'   => 'a:0:{}',
				'compare' => '!=',
			),
			array(
				'relation' => 'AND',
				array(
					'key'     => ShopGlut_File_Preview_Files::META,
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => ShopGlut_File_Preview_Files::OLD_META,
					'compare' => 'EXISTS',
				),
			),
		);
		$query->set( 'meta_query', $meta );
	}
}
