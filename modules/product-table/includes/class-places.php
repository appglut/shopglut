<?php
/**
 * Product Table in the store's own places: the shop and category pages, and a variable product's options.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Table_Places class.
 */
class ShopGlut_Product_Table_Places {

	/** @var ShopGlut_Module_Product_Table */
	private $m;

	public function __construct( $module ) {
		$this->m = $module;
		add_action( 'wp', array( $this, 'setup' ), 20 );
	}

	public function setup() {
		if ( is_admin() ) {
			return;
		}
		// "Stop using" on the template takes its tables off the store pages; a saved table does not need one.
		$used  = (bool) ShopGlut_Product_Table_Preview::layout() || (bool) shopglut_get_active_layout( 'product-table' );
		$table = (string) $this->m->opt( 'archive_table', '' );
		if ( $table && ( $used || absint( $table ) ) && $this->is_chosen_archive() ) {
			remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
			remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
			add_action( 'woocommerce_before_shop_loop', array( $this, 'archive' ), 40 );
			add_filter( 'render_block_woocommerce/product-collection', array( $this, 'archive_block' ) );
		}
		$mode = (string) $this->m->opt( 'variation_table', '' );
		if ( $mode && $used && is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			/** Whether this variable product gets the table. */
			if ( $product && $product->is_type( 'variable' ) && apply_filters( 'shopglut_pt_variation_table', true, $product ) ) {
				if ( 'replace' === $mode ) {
					remove_action( 'woocommerce_variable_add_to_cart', 'woocommerce_variable_add_to_cart', 30 );
					add_action( 'woocommerce_variable_add_to_cart', array( $this, 'variations' ), 30 );
				} else {
					add_action( 'woocommerce_after_single_product_summary', array( $this, 'variations' ), 6 );
				}
			}
		}
	}

	private function is_chosen_archive() {
		if ( is_search() ) {
			return 'product' === get_query_var( 'post_type' ) && $this->m->opt( 'archive_search', 0 );
		}
		return ( is_shop() && $this->m->opt( 'archive_shop', 0 ) ) || ( is_product_category() && $this->m->opt( 'archive_category', 0 ) ) || ( is_product_tag() && $this->m->opt( 'archive_tag', 0 ) );
	}

	/** The table of the page being shown. */
	private function archive_html() {
		$id    = absint( $this->m->opt( 'archive_table', '' ) );
		$given = $id ? array( 'id' => $id ) : array();
		if ( is_product_category() ) {
			$given['category'] = get_queried_object()->slug;
		} elseif ( is_product_tag() ) {
			$given['tag'] = get_queried_object()->slug;
		} elseif ( is_search() ) {
			$found         = array_filter( (array) WC_Data_Store::load( 'product' )->search_products( get_search_query( false ), '', false, false, 500 ) );
			$given['ids']  = $found ? implode( ',', $found ) : '-1';
		}
		// A catalog may be large: its pages come from the server.
		return $this->m->view->table( $this->m->atts( $given + array( 'ajax' => 'yes' ) ) );
	}

	public function archive() {
		echo $this->archive_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the view escapes.
		// The grid and its page numbers are not drawn.
		wc_set_loop_prop( 'total', 0 );
		wc_set_loop_prop( 'total_pages', 0 );
	}

	public function archive_block() {
		static $done = false;
		if ( $done ) {
			return '';
		}
		$done = true;
		return $this->archive_html();
	}

	public function variations() {
		global $product;
		if ( ! $product ) {
			return;
		}
		$columns = (string) $this->m->opt( 'variation_columns', '' );
		$atts = $this->m->atts( array( 'product' => $product->get_id(), 'columns' => $columns ? $columns : 'image,name,sku,price,stock,qty,cart', 'search' => 'no', 'filter' => 'no', 'sort_menu' => 'no', 'ajax' => 'no', 'pagination' => 'none', 'source' => '', 'roles' => '' ) );
		echo $this->m->view->table( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the view escapes.
	}
}
