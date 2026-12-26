<?php
/**
 * Product Badges: the badge box on a product's edit screen.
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
		add_action( 'add_meta_boxes_product', array( $this, 'add' ) );
		add_action( 'save_post_product', array( $this, 'save' ) );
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

	public function add() {
		add_meta_box( 'shopglut-badges', __( 'Badges', 'shopglut' ), array( $this, 'box' ), 'product', 'side' );
	}

	private static function select( $name, $options, $value ) {
		echo '<select name="sg_badges[' . esc_attr( $name ) . ']" style="width:100%">';
		foreach ( $options as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $value, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	public function box( $post ) {
		$data = self::get( $post->ID );
		wp_nonce_field( 'sg_badges', 'sg_badges_nonce' );
		echo '<p><label><input type="checkbox" name="sg_badges[off]" value="1"' . checked( $data['off'], '1', false ) . '> ' . esc_html__( 'No badges on this product', 'shopglut' ) . '</label></p>';
		$sets = ShopGlut_Layouts::active( 'product-badges' );
		if ( $sets ) {
			echo '<p><strong>' . esc_html__( 'Leave out these badge sets', 'shopglut' ) . '</strong></p>';
			foreach ( $sets as $set ) {
				echo '<label style="display:block"><input type="checkbox" name="sg_badges[hide][]" value="' . (int) $set['id'] . '"' . checked( in_array( (int) $set['id'], array_map( 'intval', $data['hide'] ), true ), true, false ) . '> ' . esc_html( $set['name'] ) . '</label>';
			}
		}
		echo '<p><strong>' . esc_html__( 'A badge for this product only', 'shopglut' ) . '</strong></p>';
		echo '<p><input type="text" name="sg_badges[text]" value="' . esc_attr( $data['text'] ) . '" placeholder="' . esc_attr__( 'Badge text (empty: none)', 'shopglut' ) . '" style="width:100%"></p>';
		echo '<p><label>' . esc_html__( 'Background', 'shopglut' ) . ' <input type="color" name="sg_badges[bg]" value="' . esc_attr( $data['bg'] ) . '"></label> <label>' . esc_html__( 'Text', 'shopglut' ) . ' <input type="color" name="sg_badges[color]" value="' . esc_attr( $data['color'] ) . '"></label></p><p>';
		self::select( 'position', ShopGlut_Badge_Options::image_positions(), $data['position'] );
		echo '</p><p>';
		self::select( 'shape', ShopGlut_Badge_Options::shapes(), $data['shape'] );
		echo '</p><p><strong>' . esc_html__( 'Or a ready-made picture', 'shopglut' ) . '</strong></p><p>';
		self::select( 'picture', array( '' => __( 'None', 'shopglut' ) ) + array_map( static function ( $v ) { return is_array( $v ) ? $v[0] : $v; }, ShopGlut_Badge_Options::pictures() ), $data['picture'] );
		echo '</p>';
		/** More fields in the product's badge box (ShopGlut Pro). */
		do_action( 'shopglut_badge_product_box', $data, $post );
	}

	public function save( $post_id ) {
		if ( ! isset( $_POST['sg_badges_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sg_badges_nonce'] ), 'sg_badges' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$in   = isset( $_POST['sg_badges'] ) ? (array) wp_unslash( $_POST['sg_badges'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each value is sanitized below.
		$data = array(
			'off'      => empty( $in['off'] ) ? '' : '1',
			'hide'     => array_map( 'absint', (array) ( $in['hide'] ?? array() ) ),
			'text'     => sanitize_text_field( $in['text'] ?? '' ),
			'bg'       => (string) sanitize_hex_color( $in['bg'] ?? '#111827' ),
			'color'    => (string) sanitize_hex_color( $in['color'] ?? '#ffffff' ),
			'position' => sanitize_key( $in['position'] ?? 'top-left' ),
			'shape'    => sanitize_key( $in['shape'] ?? '' ),
			'picture'  => sanitize_file_name( $in['picture'] ?? '' ),
			'mode'     => in_array( $in['mode'] ?? '', array( 'add', 'replace', 'before' ), true ) ? $in['mode'] : 'add',
		);
		if ( $data['off'] || $data['hide'] || '' !== $data['text'] || '' !== $data['picture'] ) {
			update_post_meta( $post_id, self::META, $data );
			if ( '' !== $data['text'] || '' !== $data['picture'] ) {
				update_option( 'shopglut_own_badges', 1 ); // The badge styles are then needed even without badge sets.
			}
		} else {
			delete_post_meta( $post_id, self::META );
		}
	}
}
