<?php
/**
 * Order Bump admin: the offer screen and the offer list's figures.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Order_Bump_Admin class.
 */
class ShopGlut_Order_Bump_Admin {

	public function __construct() {
		$type = ShopGlut_Module_Order_Bump::POST_TYPE;
		add_action( 'add_meta_boxes_' . $type, array( $this, 'meta_boxes' ) );
		add_action( 'save_post_' . $type, array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ) );
		add_filter( 'manage_' . $type . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		ShopGlut_Product_Rules::duplicable( $type, ShopGlut_Module_Order_Bump::META );
	}

	/** The search boxes WooCommerce uses on its own screens. */
	public function scripts() {
		$screen = get_current_screen();
		if ( $screen && ShopGlut_Module_Order_Bump::POST_TYPE === $screen->post_type ) {
			wp_enqueue_script( 'wc-enhanced-select' );
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	}

	public function meta_boxes( $post ) {
		add_meta_box( 'sgbump', __( 'Offer', 'shopglut' ), array( $this, 'box' ), $post->post_type, 'normal', 'high' );
	}

	private static function row( $label, $control, $hint = '' ) {
		echo '<tr><th scope="row" style="width:200px">' . esc_html( $label ) . '</th><td>' . $control . ( $hint ? '<p class="description">' . esc_html( $hint ) . '</p>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the controls are built from escaped parts.
	}

	private static function input( $key, $value, $type = 'text', $extra = '' ) {
		return '<input type="' . esc_attr( $type ) . '" step="any" min="0" name="sgbump[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" class="' . ( 'number' === $type ? 'small-text' : 'regular-text' ) . '" ' . $extra . '>';
	}

	private static function select( $key, $options, $value ) {
		$html = '<select name="sgbump[' . esc_attr( $key ) . ']">';
		foreach ( $options as $option => $label ) {
			$html .= '<option value="' . esc_attr( $option ) . '" ' . selected( (string) $value, (string) $option, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select>';
	}

	private static function products( $key, $ids, $multiple = true ) {
		$html = '<select class="wc-product-search" style="width:400px" name="sgbump[' . esc_attr( $key ) . ']' . ( $multiple ? '[]" multiple="multiple' : '' ) . '" data-action="woocommerce_json_search_products_and_variations" data-allow_clear="true" data-placeholder="' . esc_attr__( 'Search for a product…', 'shopglut' ) . '">';
		foreach ( array_filter( (array) $ids ) as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$html .= '<option value="' . (int) $id . '" selected>' . esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) . '</option>';
			}
		}
		return $html . '</select>';
	}

	private static function terms( $key, $taxonomy, $chosen ) {
		$html  = '<select class="wc-enhanced-select" style="width:400px" multiple="multiple" name="sgbump[' . esc_attr( $key ) . '][]">';
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$html .= '<option value="' . (int) $term->term_id . '"' . ( in_array( $term->term_id, $chosen, true ) ? ' selected' : '' ) . '>' . esc_html( $term->name ) . '</option>';
		}
		return $html . '</select>';
	}

	private static function checks( $key, $options, $chosen ) {
		$html = '';
		foreach ( $options as $value => $label ) {
			$html .= '<label style="margin-right:14px;display:inline-block"><input type="checkbox" name="sgbump[' . esc_attr( $key ) . '][]" value="' . esc_attr( $value ) . '"' . checked( in_array( (string) $value, $chosen, true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		return $html;
	}

	/** Places an offer can be shown in. */
	public static function places() {
		return array(
			'before_submit'  => __( 'Above "Place order"', 'shopglut' ),
			'after_submit'   => __( 'Under "Place order"', 'shopglut' ),
			'before_payment' => __( 'Above the payment methods', 'shopglut' ),
			'after_payment'  => __( 'Under the payment area', 'shopglut' ),
			'before_review'  => __( 'Above the order summary', 'shopglut' ),
			'after_customer' => __( 'Under the customer details', 'shopglut' ),
			'before_billing' => __( 'Above the billing fields', 'shopglut' ),
			'after_notes'    => __( 'Under the order notes', 'shopglut' ),
			'popup'          => __( 'In a pop-up, once per visit', 'shopglut' ),
			'shortcode'      => __( 'Only [shopglut_order_bumps]', 'shopglut' ),
		);
	}

	public static function designs() {
		return array( 'dashed' => __( 'Dashed box', 'shopglut' ), 'card' => __( 'Card', 'shopglut' ), 'minimal' => __( 'Plain lines', 'shopglut' ), 'banner' => __( 'Heading bar', 'shopglut' ), 'picture' => __( 'Large picture', 'shopglut' ), 'compact' => __( 'One line', 'shopglut' ), 'button' => __( 'Button to add', 'shopglut' ) );
	}

	public function box( $post ) {
		$d = ShopGlut_Module_Order_Bump::offer_data( $post->ID, false );
		wp_nonce_field( 'sgbump_save', 'sgbump_nonce' );
		$or_blank = static function ( $v ) {
			return $v ? $v : '';
		};
		echo '<h3>' . esc_html__( 'What is offered', 'shopglut' ) . '</h3><table class="form-table">';
		self::row( __( 'Product', 'shopglut' ), self::products( 'product', array( $d['product'] ), false ), __( 'A variable product lets the customer choose its options in the box.', 'shopglut' ) );
		self::row( __( 'Quantity', 'shopglut' ), self::input( 'qty', $d['qty'], 'number' ) );
		self::row( __( 'Discount', 'shopglut' ), self::select( 'discount_type', array( 'percent' => __( 'Percent off (100 = free)', 'shopglut' ), 'fixed' => __( 'Amount off', 'shopglut' ), 'price' => __( 'Fixed offer price', 'shopglut' ) ), $d['discount_type'] ) . ' ' . self::input( 'discount', $d['discount'], 'number' ) );
		self::row( __( 'Taken from', 'shopglut' ), self::select( 'base', array( 'current' => __( 'Today\'s price', 'shopglut' ), 'regular' => __( 'Regular price (never above today\'s)', 'shopglut' ) ), $d['base'] ) );
		self::row( __( 'Upgrade', 'shopglut' ), '<label><input type="checkbox" name="sgbump[replace]" value="1"' . checked( $d['replace'], 1, false ) . '> ' . esc_html__( 'Take the place of a product in the cart', 'shopglut' ) . '</label>', __( 'The product named by the conditions below is swapped, else the first one. Unticking brings it back.', 'shopglut' ) );
		echo '</table><h3>' . esc_html__( 'How it looks', 'shopglut' ) . '</h3><table class="form-table">';
		self::row( __( 'Tick box label', 'shopglut' ), self::input( 'headline', $d['headline'] ) );
		self::row( __( 'Ribbon text', 'shopglut' ), self::input( 'highlight', $d['highlight'] ), __( 'For example: Save {saved}', 'shopglut' ) );
		self::row( __( 'Title', 'shopglut' ), self::input( 'title', $d['title'] ) );
		self::row( __( 'Text', 'shopglut' ), '<textarea name="sgbump[text]" rows="3" class="large-text">' . esc_textarea( $d['text'] ) . '</textarea>', __( '{product}, {price}, {regular} and {saved} are filled in.', 'shopglut' ) );
		self::row( __( 'Own picture (address)', 'shopglut' ), self::input( 'image', $d['image'], 'url' ), __( 'Empty: the product picture.', 'shopglut' ) );
		self::row( __( 'Design', 'shopglut' ), self::select( 'design', array( '' => __( 'Store setting', 'shopglut' ) ) + self::designs(), $d['design'] ) );
		self::row( __( 'Place', 'shopglut' ), self::select( 'position', array( '' => __( 'Store setting', 'shopglut' ) ) + self::places(), $d['position'] ) );
		echo '</table><h3>' . esc_html__( 'Show it when (empty = no condition)', 'shopglut' ) . '</h3><table class="form-table">';
		self::row( __( 'Cart total', 'shopglut' ), self::input( 'min_total', $or_blank( $d['min_total'] ), 'number' ) . ' – ' . self::input( 'max_total', $or_blank( $d['max_total'] ), 'number' ) );
		self::row( __( 'Pieces in the cart', 'shopglut' ), self::input( 'min_items', $or_blank( $d['min_items'] ), 'number' ) . ' – ' . self::input( 'max_items', $or_blank( $d['max_items'] ), 'number' ) );
		self::row( __( 'Cart has one of these products', 'shopglut' ), self::products( 'need_products', $d['need_products'] ) );
		self::row( __( 'Or of these categories', 'shopglut' ), self::terms( 'need_cats', 'product_cat', $d['need_cats'] ) );
		self::row( __( 'With one of these tags', 'shopglut' ), self::terms( 'need_tags', 'product_tag', $d['need_tags'] ) );
		self::row( __( 'Not with these products', 'shopglut' ), self::products( 'not_products', $d['not_products'] ) );
		self::row( __( 'Not with these categories', 'shopglut' ), self::terms( 'not_cats', 'product_cat', $d['not_cats'] ) );
		self::row( __( 'Coupon applied', 'shopglut' ), self::input( 'coupon', $d['coupon'] ) );
		$roles = array( 'guest' => __( 'Not signed in', 'shopglut' ) );
		foreach ( wp_roles()->roles as $key => $role ) {
			$roles[ $key ] = translate_user_role( $role['name'] );
		}
		self::row( __( 'Customer role', 'shopglut' ), self::checks( 'roles', $roles, $d['roles'] ) );
		self::row( __( 'Dates', 'shopglut' ), self::input( 'from', $d['from'], 'date' ) . ' – ' . self::input( 'to', $d['to'], 'date' ) );
		global $wp_locale;
		self::row( __( 'Days of the week', 'shopglut' ), self::checks( 'days', array_map( array( $wp_locale, 'get_weekday' ), range( 0, 6 ) ), $d['days'] ) );
		self::row( __( 'Orders that may take it', 'shopglut' ), self::input( 'max_uses', $or_blank( $d['max_uses'] ), 'number' ) );
		self::row( __( 'Per customer', 'shopglut' ), self::input( 'per_customer', $or_blank( $d['per_customer'] ), 'number' ), __( 'Counted for signed in customers.', 'shopglut' ) );
		echo '</table><p class="description">' . esc_html__( 'The first offers (by Order number) whose conditions are met are shown.', 'shopglut' ) . '</p>';
	}

	public function save( $post_id ) {
		if ( ! isset( $_POST['sgbump_nonce'], $_POST['sgbump'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sgbump_nonce'] ), 'sgbump_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, ShopGlut_Module_Order_Bump::META, wp_slash( ShopGlut_Module_Order_Bump::clean_data( (array) wp_unslash( $_POST['sgbump'] ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_data() sanitizes.
	}

	public function columns( $columns ) {
		return $columns + array( 'sg_views' => __( 'Seen', 'shopglut' ), 'sg_orders' => __( 'Orders', 'shopglut' ), 'sg_rate' => __( 'Accepted', 'shopglut' ), 'sg_revenue' => __( 'Offer sales', 'shopglut' ) );
	}

	public function column( $column, $id ) {
		$views  = (int) get_post_meta( $id, '_sg_bump_views', true );
		$orders = (int) get_post_meta( $id, '_sg_bump_orders', true );
		if ( 'sg_views' === $column ) {
			echo (int) $views;
		} elseif ( 'sg_orders' === $column ) {
			echo (int) $orders;
		} elseif ( 'sg_rate' === $column ) {
			echo esc_html( $views ? min( 100, round( 100 * $orders / $views, 1 ) ) . '%' : '—' );
		} elseif ( 'sg_revenue' === $column ) {
			echo wp_kses_post( wc_price( (float) get_post_meta( $id, '_sg_bump_revenue', true ) ) );
		}
	}
}
