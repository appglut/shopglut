<?php
/**
 * Product and order lists of the module screens: search, pages and bulk actions, all inside ShopGlut.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Lists class.
 */
class ShopGlut_Lists {

	/** @var bool An order search of one of these lists is running. */
	public static $searching = false;

	/** Rows on a page. */
	const PER = 30;

	/**
	 * A list inside a card.
	 *
	 * Keys: module, tab, type (products | orders), head (string[]), row (callable: object to cells of HTML),
	 * query (more WP_Query or wc_get_orders args), filter (HTML of more search inputs), bulk (key => label),
	 * action (admin-post action of the bulk form), empty.
	 *
	 * @param array $o Options.
	 */
	public static function show( $o ) {
		$o += array( 'type' => 'products', 'query' => array(), 'filter' => '', 'bulk' => array(), 'action' => '', 'empty' => '' );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only reads which part of the list to show.
		$search = isset( $_GET['sg_s'] ) ? sanitize_text_field( wp_unslash( $_GET['sg_s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		if ( isset( $_GET['sg_done'] ) ) {
			/* translators: %d: items. */
			ShopGlut_Screen::note( sprintf( __( 'Done: %d.', 'shopglut' ), absint( $_GET['sg_done'] ) ) );
		}
		// phpcs:enable

		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="' . esc_attr( ShopGlut_Admin::module_slug( $o['module'] ) ) . '"><input type="hidden" name="tab" value="' . esc_attr( $o['tab'] ) . '">';
		echo '<div class="sg-ui-row"><label class="sg-ui-field"><span>' . esc_html__( 'Search', 'shopglut' ) . '</span><input type="search" name="sg_s" value="' . esc_attr( $search ) . '"></label>';
		echo $o['filter']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML by contract.
		echo ' <button class="button">' . esc_html__( 'Show', 'shopglut' ) . '</button></div></form>';

		if ( 'orders' === $o['type'] ) {
			list( $items, $pages ) = self::orders( $search, $paged, $o['query'] );
		} else {
			list( $items, $pages ) = self::products( $search, $paged, $o['query'] );
		}

		$head = $o['head'];
		$rows = array();
		foreach ( $items as $item ) {
			$cells = call_user_func( $o['row'], $item );
			if ( $o['bulk'] ) {
				/* translators: %s: item number. */
				array_unshift( $cells, '<input type="checkbox" name="ids[]" value="' . (int) $item->get_id() . '" aria-label="' . esc_attr( sprintf( __( 'Pick %s', 'shopglut' ), $item->get_id() ) ) . '">' );
			}
			$rows[] = $cells;
		}
		if ( $o['bulk'] && $rows ) {
			array_unshift( $head, __( 'Pick', 'shopglut' ) );
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( $o['action'] ) . '">';
			wp_nonce_field( $o['action'] );
		}
		ShopGlut_Screen::table( $head, $rows, $o['empty'] );
		if ( $o['bulk'] && $rows ) {
			echo '<div class="sg-ui-row"><label><input type="checkbox" onclick="for(const b of this.form.elements[\'ids[]\'].length?this.form.elements[\'ids[]\']:[this.form.elements[\'ids[]\']])b.checked=this.checked"> ' . esc_html__( 'All on this page', 'shopglut' ) . '</label> <select name="do" aria-label="' . esc_attr__( 'Action for the picked rows', 'shopglut' ) . '">';
			foreach ( $o['bulk'] as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
			}
			echo '</select> <button class="button button-primary">' . esc_html__( 'Apply to picked', 'shopglut' ) . '</button></div></form>';
		}
		if ( $pages > 1 ) {
			echo '<p class="sg-ui-pages">' . wp_kses_post( (string) paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $pages ) ) ) . '</p>';
		}
	}

	private static function products( $search, $paged, $more ) {
		$query = new WP_Query( $more + array( 'post_type' => 'product', 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ), 's' => $search, 'paged' => $paged, 'posts_per_page' => self::PER, 'fields' => 'ids', 'orderby' => 'title', 'order' => 'ASC' ) );
		return array( array_values( array_filter( array_map( 'wc_get_product', $query->posts ) ) ), (int) $query->max_num_pages );
	}

	private static function orders( $search, $paged, $more ) {
		if ( '' !== $search ) {
			self::$searching = true;
			$found           = array_slice( array_reverse( (array) wc_order_search( $search ) ), 0, 100 );
			self::$searching = false;
			return array( array_values( array_filter( array_map( 'wc_get_order', $found ), static function ( $order ) {
				return $order instanceof WC_Order;
			} ) ), 1 );
		}
		$result = wc_get_orders( $more + array( 'type' => 'shop_order', 'limit' => self::PER, 'paged' => $paged, 'paginate' => true ) );
		return array( $result->orders, (int) $result->max_num_pages );
	}

	/** Link to an order, for a cell. */
	public static function order_link( $order ) {
		return '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a> ' . esc_html( $order->get_formatted_billing_full_name() );
	}

	/** Link to a product, for a cell. */
	public static function product_link( $product ) {
		return '<a href="' . esc_url( (string) get_edit_post_link( $product->get_id() ) ) . '">' . esc_html( $product->get_name() ) . '</a>';
	}

	/**
	 * A bulk form was sent: check it and give the picked IDs and the action.
	 *
	 * @param string $action Admin-post action.
	 * @param string $cap    Needed capability.
	 * @return array IDs, chosen action.
	 */
	public static function posted( $action, $cap ) {
		check_admin_referer( $action );
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		$ids = isset( $_POST['ids'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) : array();
		return array( $ids, isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '' );
	}

	/** Back to the tab after a bulk action. */
	public static function back( $module, $tab, $done ) {
		wp_safe_redirect( ShopGlut_Admin::tab_url( $module, $tab, array( 'sg_done' => (int) $done ) ) );
		exit;
	}
}
