<?php
/**
 * Variation Swatches in the admin: swatch types, WooCommerce's term picker, REST fields and tools.
 * Values and their swatches are edited in the Attributes tab (class-shopglut-swatches-attributes.php).
 *
 * Term meta: shopglut_swatch_color / _image / _label.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Swatches_Admin class.
 */
class ShopGlut_Swatches_Admin {

	/**
	 * Look options that are part of the templates now. What a store saved for them still draws its
	 * swatches without a template, so saving the settings must not lose them.
	 */
	const OLD_LOOK = array( 'shape', 'width', 'height', 'gap', 'font_size', 'unavailable', 'indicator', 'tick_color', 'tooltip', 'show_selected', 'deselect', 'normal_bg', 'normal_text', 'normal_border', 'hover_bg', 'hover_text', 'hover_border', 'selected_bg', 'selected_text', 'selected_border' );

	/**
	 * Constructor.
	 */
	public function __construct() {
		// REST requests are not "admin" requests, and the type must be known to them too.
		add_filter( 'product_attributes_type_selector', array( $this, 'attribute_types' ) );
		add_action( 'rest_api_init', array( $this, 'rest_fields' ) );
		add_filter( 'pre_update_option_shopglut_mod_product_swatches', array( $this, 'keep_old_look' ), 10, 2 );
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'woocommerce_product_option_terms', array( $this, 'term_picker' ), 10, 3 );
		add_action( 'admin_post_shopglut_swatch_tool', array( $this, 'run_tool' ) );
	}

	/**
	 * Carry the old look options over when the settings are saved.
	 *
	 * @param mixed $new New settings.
	 * @param mixed $old Saved settings.
	 * @return mixed
	 */
	public function keep_old_look( $new, $old ) {
		return is_array( $new ) && is_array( $old ) ? $new + array_intersect_key( $old, array_flip( self::OLD_LOOK ) ) : $new;
	}

	/**
	 * Swatch types in the attribute "Type" list.
	 *
	 * @param array $types Types.
	 * @return array
	 */
	public function attribute_types( $types ) {
		// Attributes are managed in ShopGlut → Variation Swatches → Attributes; WooCommerce's own screen stays plain.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only tells which screen this is.
		if ( is_admin() && isset( $_GET['page'] ) && 'product_attributes' === $_GET['page'] ) {
			return $types;
		}
		return $types + array(
			'color'  => __( 'Color swatch', 'shopglut' ),
			'image'  => __( 'Image swatch', 'shopglut' ),
			'button' => __( 'Button / label', 'shopglut' ),
			'radio'  => __( 'Radio list', 'shopglut' ),
		);
	}

	/* ---------------------------------------------------------------------
	 * Terms
	 * ------------------------------------------------------------------- */

	/**
	 * Store swatch data of a term. Keys that are not given stay as they are.
	 *
	 * @param int   $term_id Term.
	 * @param array $data    color, image, label.
	 * @return void
	 */
	public static function set_term( $term_id, $data ) {
		$clean = array(
			'color' => array( ShopGlut_Swatches::META_COLOR, static function ( $v ) {
				return sanitize_hex_color( (string) $v );
			} ),
			'image' => array( ShopGlut_Swatches::META_IMAGE, 'absint' ),
			'label' => array( ShopGlut_Swatches::META_LABEL, 'sanitize_text_field' ),
		);
		foreach ( $clean as $key => $how ) {
			if ( ! array_key_exists( $key, $data ) ) {
				continue;
			}
			$value = call_user_func( $how[1], $data[ $key ] );
			if ( $value ) {
				update_term_meta( $term_id, $how[0], $value );
			} else {
				delete_term_meta( $term_id, $how[0] );
			}
		}
	}

	/* ---------------------------------------------------------------------
	 * Product screen
	 * ------------------------------------------------------------------- */

	/**
	 * WooCommerce shows its term list only for "Text" attributes; for swatch types it asks the plugin
	 * that added the type. The markup is WooCommerce's own, so its search and "Create value" work.
	 *
	 * @param object|null          $taxonomy  Attribute row.
	 * @param int                  $i         Row number.
	 * @param WC_Product_Attribute $attribute Attribute.
	 * @return void
	 */
	public function term_picker( $taxonomy, $i, $attribute = null ) {
		if ( ! $taxonomy || ! $attribute || ! in_array( $taxonomy->attribute_type, array( 'color', 'image', 'button', 'radio' ), true ) ) {
			return;
		}
		$orderby = ! empty( $taxonomy->attribute_orderby ) ? $taxonomy->attribute_orderby : 'name';
		?>
		<select multiple="multiple" data-minimum_input_length="0" data-limit="50" data-return_id="id"
			data-placeholder="<?php esc_attr_e( 'Select values', 'shopglut' ); ?>" data-orderby="<?php echo esc_attr( $orderby ); ?>"
			class="multiselect attribute_values wc-taxonomy-term-search" name="attribute_values[<?php echo esc_attr( $i ); ?>][]"
			data-taxonomy="<?php echo esc_attr( $attribute->get_taxonomy() ); ?>">
			<?php foreach ( (array) $attribute->get_terms() as $term ) : ?>
				<?php if ( $term ) : ?>
					<option value="<?php echo esc_attr( $term->term_id ); ?>" selected="selected"><?php echo esc_html( apply_filters( 'woocommerce_product_attribute_term_name', $term->name, $term ) ); ?></option>
				<?php endif; ?>
			<?php endforeach; ?>
		</select>
		<button class="button plus select_all_attributes"><?php esc_html_e( 'Select all', 'shopglut' ); ?></button>
		<button class="button minus select_no_attributes"><?php esc_html_e( 'Select none', 'shopglut' ); ?></button>
		<button class="button fr plus add_new_attribute"><?php esc_html_e( 'Create value', 'shopglut' ); ?></button>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * REST
	 * ------------------------------------------------------------------- */

	/**
	 * "shopglut_swatch" on WooCommerce's and WordPress's attribute term routes.
	 *
	 * @return void
	 */
	public function rest_fields() {
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			add_filter( 'woocommerce_rest_prepare_' . $taxonomy, array( $this, 'rest_prepare' ), 10, 2 );
			add_action( 'woocommerce_rest_insert_' . $taxonomy, array( $this, 'rest_save' ), 10, 2 );
		}
	}

	/**
	 * Add the swatch to a term response.
	 *
	 * @param WP_REST_Response $response Response.
	 * @param WP_Term          $term     Term.
	 * @return WP_REST_Response
	 */
	public function rest_prepare( $response, $term ) {
		$image                              = (int) get_term_meta( $term->term_id, ShopGlut_Swatches::META_IMAGE, true );
		$response->data['shopglut_swatch'] = array(
			'color'     => (string) get_term_meta( $term->term_id, ShopGlut_Swatches::META_COLOR, true ),
			'image_id'  => $image,
			'image_url' => $image ? (string) wp_get_attachment_url( $image ) : '',
			'label'     => (string) get_term_meta( $term->term_id, ShopGlut_Swatches::META_LABEL, true ),
		);
		return $response;
	}

	/**
	 * Save the swatch of a term sent to the REST API (WooCommerce has checked the permission).
	 *
	 * @param WP_Term         $term    Term.
	 * @param WP_REST_Request $request Request.
	 * @return void
	 */
	public function rest_save( $term, $request ) {
		$in = $request['shopglut_swatch'];
		if ( ! is_array( $in ) ) {
			return;
		}
		if ( array_key_exists( 'image_id', $in ) ) {
			$in['image'] = $in['image_id'];
		}
		self::set_term( $term->term_id, $in );
	}

	/* ---------------------------------------------------------------------
	 * Tools
	 * ------------------------------------------------------------------- */

	/**
	 * The tool links of the settings screen.
	 *
	 * @return string
	 */
	public static function tools_html() {
		$tools = array(
			'restore' => array( __( 'Set every swatch attribute back to Text', 'shopglut' ), __( 'Use before removing ShopGlut. Term colors and images are kept.', 'shopglut' ) ),
		);
		/**
		 * Swatch tools.
		 *
		 * @param array $tools key => array( button text, description ).
		 */
		$tools = (array) apply_filters( 'shopglut_swatch_tools', $tools );
		$out   = '';
		foreach ( $tools as $key => $tool ) {
			$url  = $tool[2] ?? wp_nonce_url( admin_url( 'admin-post.php?action=shopglut_swatch_tool&tool=' . $key ), 'shopglut_swatch_tool_' . $key );
			$out .= '<details><summary class="button">' . esc_html( $tool[0] ) . '</summary><p><a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Yes, do it now', 'shopglut' ) . '</a></p></details><p class="description">' . esc_html( $tool[1] ) . '</p>';
		}
		return self::tool_notice() . $out;
	}

	/**
	 * Run a tool.
	 *
	 * @return void
	 */
	public function run_tool() {
		$tool = isset( $_GET['tool'] ) ? sanitize_key( wp_unslash( $_GET['tool'] ) ) : '';
		check_admin_referer( 'shopglut_swatch_tool_' . $tool );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		$count = 0;
		if ( 'restore' === $tool ) {
			$count = self::restore_types();
		}
		wp_safe_redirect( add_query_arg( 'sgs_done', $count, ShopGlut_Admin::tab_url( 'product-swatches', 'settings' ) ) . '#tab=tools' );
		exit;
	}

	/**
	 * Say what a tool did.
	 *
	 * @return string
	 */
	private static function tool_notice() {
		if ( isset( $_GET['sgs_done'] ) && current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- shows a number only.
			/* translators: %d: items changed */
			return '<p role="status"><strong>' . esc_html( sprintf( __( 'Done: %d attributes changed.', 'shopglut' ), absint( $_GET['sgs_done'] ) ) ) . '</strong></p>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		return '';
	}

	/**
	 * The six-digit form of a CSS color name or code ('' when unknown).
	 *
	 * @param string $color Color.
	 * @return string
	 */
	private static function hex( $color ) {
		if ( 0 === strpos( $color, '#' ) ) {
			return $color;
		}
		$names = array( 'black' => '#000000', 'white' => '#ffffff', 'red' => '#ff0000', 'green' => '#008000', 'blue' => '#0000ff', 'yellow' => '#ffff00', 'orange' => '#ffa500', 'purple' => '#800080', 'pink' => '#ffc0cb', 'brown' => '#a52a2a', 'gray' => '#808080', 'grey' => '#808080', 'silver' => '#c0c0c0', 'gold' => '#ffd700', 'navy' => '#000080', 'teal' => '#008080', 'maroon' => '#800000', 'olive' => '#808000', 'lime' => '#00ff00', 'aqua' => '#00ffff', 'cyan' => '#00ffff', 'magenta' => '#ff00ff', 'beige' => '#f5f5dc', 'ivory' => '#fffff0', 'khaki' => '#f0e68c', 'coral' => '#ff7f50', 'salmon' => '#fa8072', 'tan' => '#d2b48c', 'violet' => '#ee82ee', 'indigo' => '#4b0082', 'turquoise' => '#40e0d0', 'lavender' => '#e6e6fa', 'plum' => '#dda0dd', 'orchid' => '#da70d6', 'crimson' => '#dc143c', 'chocolate' => '#d2691e', 'tomato' => '#ff6347', 'skyblue' => '#87ceeb', 'royalblue' => '#4169e1', 'darkgreen' => '#006400', 'darkblue' => '#00008b', 'darkred' => '#8b0000' );
		return $names[ $color ] ?? '';
	}

	/**
	 * Give terms without a color the one their name stands for.
	 *
	 * @param WP_Term[] $terms Terms.
	 * @return int Terms changed.
	 */
	public static function fill_colors( $terms ) {
		$count = 0;
		foreach ( $terms as $term ) {
			if ( get_term_meta( $term->term_id, ShopGlut_Swatches::META_COLOR, true ) ) {
				continue;
			}
			$color = self::hex( ShopGlut_Swatches::name_color( $term->name ) );
			if ( $color ) {
				self::set_term( $term->term_id, array( 'color' => $color ) );
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Give terms without an image a picture of a variation that has the value.
	 *
	 * @param WP_Term[] $terms Terms.
	 * @return int Terms changed.
	 */
	public static function fill_images( $terms ) {
		$count = 0;
		foreach ( $terms as $term ) {
			if ( get_term_meta( $term->term_id, ShopGlut_Swatches::META_IMAGE, true ) ) {
				continue;
			}
			$found = get_posts(
				array(
					'post_type'   => 'product_variation',
					'post_status' => 'publish',
					'numberposts' => 1,
					'fields'      => 'ids',
					'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- run by hand.
						array(
							'key'   => 'attribute_' . $term->taxonomy,
							'value' => $term->slug,
						),
						array(
							'key'     => '_thumbnail_id',
							'value'   => 0,
							'compare' => '>',
							'type'    => 'NUMERIC',
						),
					),
				)
			);
			if ( $found ) {
				self::set_term( $term->term_id, array( 'image' => (int) get_post_meta( $found[0], '_thumbnail_id', true ) ) );
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Tool: every swatch attribute becomes a "Text" attribute again.
	 *
	 * @return int Attributes changed.
	 */
	public static function restore_types() {
		$count = 0;
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			if ( ! in_array( $attribute->attribute_type, array( 'color', 'image', 'button', 'radio' ), true ) ) {
				continue;
			}
			$result = wc_update_attribute(
				(int) $attribute->attribute_id,
				array(
					'name'         => $attribute->attribute_label,
					'slug'         => $attribute->attribute_name,
					'type'         => 'select',
					'order_by'     => $attribute->attribute_orderby,
					'has_archives' => (bool) $attribute->attribute_public,
				)
			);
			$count += is_wp_error( $result ) ? 0 : 1;
		}
		return $count;
	}
}
