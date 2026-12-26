<?php
/**
 * Variation Swatches: bulk edit of values, swatches in the product CSV and a setup wizard.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Swatches_Extras class.
 */
class ShopGlut_Swatches_Extras {

	const PAGE   = 'sgs-wizard';
	const COLUMN = 'shopglut_swatches';

	public function __construct() {
		add_action( 'admin_init', array( $this, 'bulk_hooks' ) );
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_sgs_wizard', array( $this, 'save_wizard' ) );
		add_filter( 'shopglut_swatch_tools', array( $this, 'tool' ) );

		add_filter( 'woocommerce_product_export_column_names', array( $this, 'export_columns' ) );
		add_filter( 'woocommerce_product_export_product_default_columns', array( $this, 'export_columns' ) );
		add_filter( 'woocommerce_product_export_product_column_' . self::COLUMN, array( $this, 'export_value' ), 10, 2 );
		add_filter( 'woocommerce_csv_product_import_mapping_options', array( $this, 'export_columns' ) );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( $this, 'import_default' ) );
		add_action( 'woocommerce_product_import_inserted_product_object', array( $this, 'import_value' ), 10, 2 );
	}

	/* Bulk edit of attribute values. */

	public function bulk_hooks() {
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			add_filter( 'bulk_actions-edit-' . $taxonomy, array( $this, 'bulk_actions' ) );
			add_filter( 'handle_bulk_actions-edit-' . $taxonomy, array( $this, 'bulk_run' ), 10, 3 );
		}
	}

	public function bulk_actions( $actions ) {
		return $actions + array(
			'sgs_colors' => __( 'Swatch: color from the name', 'shopglut' ),
			'sgs_labels' => __( 'Swatch: label from the name', 'shopglut' ),
			'sgs_clear'  => __( 'Swatch: remove color, image and label', 'shopglut' ),
		);
	}

	/** WordPress checks the nonce of the list form before this filter runs. */
	public function bulk_run( $redirect, $action, $ids ) {
		if ( 0 !== strpos( $action, 'sgs_' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return $redirect;
		}
		$count = 0;
		foreach ( $ids as $id ) {
			$term = get_term( (int) $id );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}
			if ( 'sgs_clear' === $action ) {
				$data = array( 'color' => '', 'image' => 0, 'label' => '' );
			} elseif ( 'sgs_labels' === $action ) {
				$data = array( 'label' => $term->name );
			} else {
				$color = (string) ShopGlut_Swatches::name_color( $term->name );
				// Color names the browser knows are stored as hex.
				$named = array( 'black' => '#000000', 'white' => '#ffffff', 'red' => '#ff0000', 'green' => '#008000', 'blue' => '#0000ff', 'yellow' => '#ffff00', 'orange' => '#ffa500', 'purple' => '#800080', 'pink' => '#ffc0cb', 'brown' => '#a52a2a', 'gray' => '#808080', 'grey' => '#808080', 'navy' => '#000080' );
				$color = $named[ strtolower( $color ) ] ?? $color;
				if ( ! sanitize_hex_color( $color ) ) {
					continue;
				}
				$data = array( 'color' => $color );
			}
			ShopGlut_Swatches_Admin::set_term( $term->term_id, $data );
			++$count;
		}
		return add_query_arg( 'sgs_done', $count, $redirect );
	}

	/* Product CSV: the swatches of the product's attribute values, and the "plain dropdowns" choice. */

	public function export_columns( $columns ) {
		$columns[ self::COLUMN ] = __( 'Swatches', 'shopglut' );
		return $columns;
	}

	public function import_default( $columns ) {
		$columns[ __( 'Swatches', 'shopglut' ) ] = self::COLUMN;
		return $columns;
	}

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

	/* Setup wizard. */

	public function menu() {
		ShopGlut_Admin::add_page( 'product-swatches', __( 'Swatch setup', 'shopglut' ), 'manage_woocommerce', self::PAGE, array( $this, 'page' ) );
	}

	public function tool( $tools ) {
		return array( 'wizard' => array( __( 'Setup wizard', 'shopglut' ), __( 'Choose a swatch type for each attribute and fill colors and images.', 'shopglut' ), admin_url( 'admin.php?page=' . self::PAGE ) ) ) + $tools;
	}

	private static function types() {
		return array(
			'select' => __( 'Dropdown (no swatches)', 'shopglut' ),
			'color'  => __( 'Color swatch', 'shopglut' ),
			'image'  => __( 'Image swatch', 'shopglut' ),
			'button' => __( 'Button / label', 'shopglut' ),
			'radio'  => __( 'Radio list', 'shopglut' ),
		);
	}

	public function page() {
		echo '<div class="wrap"><h1>' . esc_html__( 'Swatch setup', 'shopglut' ) . '</h1>';
		if ( isset( $_GET['sgs_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Saved. Open a variable product to see the swatches.', 'shopglut' ) . '</p></div>';
		}
		$attributes = wc_get_attribute_taxonomies();
		if ( ! $attributes ) {
			echo '<p>' . esc_html__( 'There are no product attributes yet. Add them under Products, then come back.', 'shopglut' ) . '</p></div>';
			return;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sgs_wizard">';
		wp_nonce_field( 'sgs_wizard' );
		echo '<h2>' . esc_html__( '1. How should each attribute look?', 'shopglut' ) . '</h2><table class="form-table">';
		foreach ( $attributes as $attribute ) {
			echo '<tr><th>' . esc_html( $attribute->attribute_label ) . '</th><td><select name="type[' . (int) $attribute->attribute_id . ']">';
			foreach ( self::types() as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '"' . selected( $attribute->attribute_type, $key, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select></td></tr>';
		}
		echo '</table><h2>' . esc_html__( '2. Fill what is missing', 'shopglut' ) . '</h2>';
		echo '<p><label><input type="checkbox" name="colors" value="1" checked> ' . esc_html__( 'Colors from the value names', 'shopglut' ) . '</label></p>';
		echo '<p><label><input type="checkbox" name="images" value="1" checked> ' . esc_html__( 'Images from the variations', 'shopglut' ) . '</label></p>';
		submit_button( __( 'Save', 'shopglut' ) );
		echo '</form></div>';
	}

	public function save_wizard() {
		check_admin_referer( 'sgs_wizard' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		$types = isset( $_POST['type'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['type'] ) ) : array();
		global $wpdb;
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$type = $types[ $attribute->attribute_id ] ?? '';
			if ( isset( self::types()[ $type ] ) && $type !== $attribute->attribute_type ) {
				// Only the type changes; the name, slug and order stay as they are.
				$wpdb->update( $wpdb->prefix . 'woocommerce_attribute_taxonomies', array( 'attribute_type' => $type ), array( 'attribute_id' => (int) $attribute->attribute_id ) ); // phpcs:ignore WordPress.DB
			}
		}
		delete_transient( 'wc_attribute_taxonomies' );
		WC_Cache_Helper::invalidate_cache_group( 'woocommerce-attributes' );
		if ( ! empty( $_POST['colors'] ) ) {
			ShopGlut_Swatches_Admin::fill_colors();
		}
		if ( ! empty( $_POST['images'] ) ) {
			ShopGlut_Swatches_Admin::fill_images();
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&sgs_saved=1' ) );
		exit;
	}
}
