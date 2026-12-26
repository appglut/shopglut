<?php
/**
 * Variation Swatches in the admin: swatch types, term fields and quick edit, per-attribute shape and
 * size, the term picker and "Swatches" tab of the product screen, REST fields and tools.
 *
 * Term meta: shopglut_swatch_color / _image / _label. ShopGlut Pro adds fields with the
 * shopglut_swatch_term_fields and shopglut_swatch_term_save actions.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Swatches_Admin class.
 */
class ShopGlut_Swatches_Admin {

	/**
	 * Module URL.
	 *
	 * @var string
	 */
	private $url;

	/**
	 * Constructor.
	 *
	 * @param string $url Module URL.
	 */
	public function __construct( $url ) {
		$this->url = $url;
		// REST requests are not "admin" requests, and the type must be known to them too.
		add_filter( 'product_attributes_type_selector', array( $this, 'attribute_types' ) );
		add_action( 'rest_api_init', array( $this, 'rest_fields' ) );
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_init', array( $this, 'term_hooks' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_shopglut_swatch_term', array( $this, 'ajax_term' ) );


		add_action( 'woocommerce_product_option_terms', array( $this, 'term_picker' ), 10, 3 );

		add_action( 'admin_post_shopglut_swatch_tool', array( $this, 'run_tool' ) );
		add_action( 'admin_notices', array( $this, 'tool_notice' ) );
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
	 * Add the swatch fields to every attribute taxonomy.
	 *
	 * @return void
	 */
	public function term_hooks() {
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', array( $this, 'add_fields' ) );
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'edit_fields' ) );
			add_action( 'created_' . $taxonomy, array( $this, 'save_fields' ) );
			add_action( 'edited_' . $taxonomy, array( $this, 'save_fields' ) );
			add_filter( 'manage_edit-' . $taxonomy . '_columns', array( $this, 'columns' ) );
			add_filter( 'manage_' . $taxonomy . '_custom_column', array( $this, 'column' ), 10, 3 );
		}
	}

	/**
	 * Color picker, media library and quick edit on the screens that use them.
	 *
	 * @return void
	 */
	public function assets() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$terms   = $screen->taxonomy && in_array( $screen->taxonomy, wc_get_attribute_taxonomy_names(), true );
		$product = 'product' === $screen->id;
		if ( ! $terms && ! $product ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_add_inline_style(
			'wp-color-picker',
			'.shopglut-swatch-field{margin:0 0 16px}.shopglut-swatch-field>label{display:block;margin:0 0 6px;font-weight:600;float:none;width:auto}.shopglut-swatch-image{display:flex;align-items:center;gap:10px}'
			. '.sgs-dotview{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;border:1px solid #c3c4c7;object-fit:cover;background:#fff;overflow:hidden;font-size:11px;vertical-align:middle}'
			. '.sgs-quick{background:none;border:0;padding:0;cursor:pointer}.sgs-pop{position:absolute;z-index:100050;width:290px;padding:14px;background:#fff;border:1px solid #c3c4c7;border-radius:8px;box-shadow:0 12px 30px rgba(0,0,0,.18)}'
		);
		wp_enqueue_media();
		wp_enqueue_script( 'shopglut-swatch-terms', $this->url . 'frontend/assets/swatch-terms.js', array( 'jquery', 'wp-color-picker' ), SHOPGLUT_VERSION . '.' . filemtime( dirname( __DIR__ ) . '/frontend/assets/swatch-terms.js' ), true );
		wp_localize_script(
			'shopglut-swatch-terms',
			'shopglutSwatchTerms',
			array(
				'choose' => __( 'Choose an image', 'shopglut' ),
				'use'    => __( 'Use this image', 'shopglut' ),
				'save'   => __( 'Save', 'shopglut' ),
				'cancel' => __( 'Cancel', 'shopglut' ),
				'failed' => __( 'The swatch could not be saved.', 'shopglut' ),
				'ajax'   => admin_url( 'admin-ajax.php' ),
				'nonce'  => wp_create_nonce( 'shopglut_swatch_quick' ),
			)
		);
		/**
		 * Swatch admin assets are loading.
		 */
		do_action( 'shopglut_swatch_admin_assets' );
	}

	/**
	 * Fields HTML.
	 *
	 * @param WP_Term|null $term Term.
	 * @return string
	 */
	public function fields_html( $term = null ) {
		$color = $term ? (string) get_term_meta( $term->term_id, ShopGlut_Swatches::META_COLOR, true ) : '';
		$image = $term ? (int) get_term_meta( $term->term_id, ShopGlut_Swatches::META_IMAGE, true ) : 0;
		$label = $term ? (string) get_term_meta( $term->term_id, ShopGlut_Swatches::META_LABEL, true ) : '';
		$src   = $image ? wp_get_attachment_image_url( $image, 'thumbnail' ) : '';
		ob_start();
		wp_nonce_field( 'shopglut_swatch_term', 'shopglut_swatch_nonce', false );
		?>
		<div class="shopglut-swatch-field">
			<label><?php esc_html_e( 'Swatch color', 'shopglut' ); ?></label>
			<input type="text" name="shopglut_swatch_color" class="shopglut-color-field" value="<?php echo esc_attr( $color ); ?>">
		</div>
		<div class="shopglut-swatch-field">
			<label><?php esc_html_e( 'Swatch image', 'shopglut' ); ?></label>
			<div class="shopglut-swatch-image">
				<img src="<?php echo esc_url( (string) $src ); ?>" alt="" style="width:60px;height:60px;object-fit:cover;border-radius:6px;<?php echo $src ? '' : 'display:none;'; ?>">
				<input type="hidden" name="shopglut_swatch_image" value="<?php echo esc_attr( $image ? $image : '' ); ?>">
				<button type="button" class="button shopglut-swatch-pick"><?php esc_html_e( 'Choose image', 'shopglut' ); ?></button>
				<button type="button" class="button-link shopglut-swatch-remove"<?php echo $src ? '' : ' style="display:none"'; ?>><?php esc_html_e( 'Remove', 'shopglut' ); ?></button>
			</div>
		</div>
		<div class="shopglut-swatch-field">
			<label><?php esc_html_e( 'Short label', 'shopglut' ); ?></label>
			<input type="text" name="shopglut_swatch_label" value="<?php echo esc_attr( $label ); ?>" maxlength="20">
			<p class="description"><?php esc_html_e( 'Shown on button swatches instead of the name, e.g. "XL".', 'shopglut' ); ?></p>
		</div>
		<?php
		/**
		 * More swatch fields of a term.
		 *
		 * @param WP_Term|null $term Term (null on the "Add term" form).
		 */
		do_action( 'shopglut_swatch_term_fields', $term );
		return (string) ob_get_clean();
	}

	/**
	 * Add term screen.
	 *
	 * @return void
	 */
	public function add_fields() {
		echo '<div class="form-field">' . $this->fields_html() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fields_html().
	}

	/**
	 * Edit term screen.
	 *
	 * @param WP_Term $term Term.
	 * @return void
	 */
	public function edit_fields( $term ) {
		echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Swatch', 'shopglut' ) . '</th><td>' . $this->fields_html( $term ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fields_html().
	}

	/**
	 * Save term fields (term screens and quick edit send the same fields).
	 *
	 * @param int $term_id Term.
	 * @return void
	 */
	public function save_fields( $term_id ) {
		if ( ! isset( $_POST['shopglut_swatch_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['shopglut_swatch_nonce'] ) ), 'shopglut_swatch_term' ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		self::set_term(
			$term_id,
			array(
				'color' => isset( $_POST['shopglut_swatch_color'] ) ? sanitize_text_field( wp_unslash( $_POST['shopglut_swatch_color'] ) ) : '',
				'image' => isset( $_POST['shopglut_swatch_image'] ) ? absint( $_POST['shopglut_swatch_image'] ) : 0,
				'label' => isset( $_POST['shopglut_swatch_label'] ) ? sanitize_text_field( wp_unslash( $_POST['shopglut_swatch_label'] ) ) : '',
			)
		);
		/**
		 * A term's swatch fields were saved; the request is already checked.
		 *
		 * @param int $term_id Term.
		 */
		do_action( 'shopglut_swatch_term_save', $term_id );
	}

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

	/**
	 * A round picture of a term's swatch.
	 *
	 * @param WP_Term $term Term.
	 * @return string
	 */
	public static function preview( $term ) {
		$data = ShopGlut_Swatches::term_data( $term );
		$html = '<span class="sgs-dotview">' . ( $data['label'] ? esc_html( mb_substr( $data['label'], 0, 3 ) ) : '&ndash;' ) . '</span>';
		if ( $data['image'] ) {
			$html = '<img class="sgs-dotview" src="' . esc_url( $data['image'] ) . '" alt="">';
		} elseif ( $data['color'] ) {
			$html = '<span class="sgs-dotview" style="background:' . esc_attr( $data['color'] ) . '"></span>';
		}
		/**
		 * Preview of a term's swatch in the admin.
		 *
		 * @param string  $html HTML.
		 * @param WP_Term $term Term.
		 */
		return (string) apply_filters( 'shopglut_swatch_term_preview', $html, $term );
	}

	/**
	 * A preview that opens the quick editor.
	 *
	 * @param WP_Term $term Term.
	 * @return string
	 */
	private static function quick_button( $term ) {
		if ( ! current_user_can( 'manage_product_terms' ) ) {
			return self::preview( $term );
		}
		/* translators: %s: term name */
		return '<button type="button" class="sgs-quick" data-term="' . (int) $term->term_id . '" title="' . esc_attr( sprintf( __( 'Edit the swatch of %s', 'shopglut' ), $term->name ) ) . '">' . self::preview( $term ) . '</button>';
	}

	/**
	 * Quick edit: send the fields of a term, or save them.
	 *
	 * @return void
	 */
	public function ajax_term() {
		check_ajax_referer( 'shopglut_swatch_quick', 'nonce' );
		$term = get_term( isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0 );
		if ( ! current_user_can( 'manage_product_terms' ) || ! $term instanceof WP_Term || ! in_array( $term->taxonomy, wc_get_attribute_taxonomy_names(), true ) ) {
			wp_send_json_error( array(), 403 );
		}
		if ( isset( $_POST['shopglut_swatch_nonce'] ) ) {
			$this->save_fields( $term->term_id );
			wp_send_json_success( array( 'preview' => self::preview( $term ) ) );
		}
		wp_send_json_success(
			array(
				'name'   => $term->name,
				'fields' => $this->fields_html( $term ),
			)
		);
	}

	/**
	 * Swatch column in the term list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'name' === $key ) {
				$new['shopglut_swatch'] = __( 'Swatch', 'shopglut' );
			}
			$new[ $key ] = $label;
		}
		return $new;
	}

	/**
	 * Swatch column content.
	 *
	 * @param string $out     Output.
	 * @param string $column  Column.
	 * @param int    $term_id Term.
	 * @return string
	 */
	public function column( $out, $column, $term_id ) {
		$term = 'shopglut_swatch' === $column ? get_term( $term_id ) : null;
		return $term instanceof WP_Term ? self::quick_button( $term ) : $out;
	}

	/* ---------------------------------------------------------------------
	 * Attribute screen: shape and size of one attribute
	 * ------------------------------------------------------------------- */

	/**
	 * The three fields.
	 *
	 * @param array $values Saved values.
	 * @return array label => control.
	 */
	private static function attribute_controls( $values ) {
		$shapes = array(
			''        => __( 'As the style or settings say', 'shopglut' ),
			'circle'  => __( 'Circle', 'shopglut' ),
			'rounded' => __( 'Rounded', 'shopglut' ),
			'square'  => __( 'Square', 'shopglut' ),
			'pill'    => __( 'Pill', 'shopglut' ),
		);
		$select = '<select name="sgs_attr[shape]">';
		foreach ( $shapes as $key => $label ) {
			$select .= '<option value="' . esc_attr( $key ) . '"' . selected( $values['shape'] ?? '', $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$number = static function ( $key ) use ( $values ) {
			return '<input type="number" min="0" max="200" name="sgs_attr[' . $key . ']" value="' . esc_attr( ! empty( $values[ $key ] ) ? $values[ $key ] : '' ) . '"> px';
		};
		return array(
			__( 'Swatch shape', 'shopglut' )  => $select . '</select>',
			__( 'Swatch width', 'shopglut' )  => $number( 'width' ),
			__( 'Swatch height', 'shopglut' ) => $number( 'height' ),
		);
	}

	/**
	 * "Add attribute" form.
	 *
	 * @return void
	 */
	public function attribute_add_fields() {
		foreach ( self::attribute_controls( array() ) as $label => $control ) {
			echo '<div class="form-field"><label>' . esc_html( $label ) . '</label>' . $control . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in attribute_controls().
		}
	}

	/**
	 * "Edit attribute" form.
	 *
	 * @return void
	 */
	public function attribute_edit_fields() {
		$id        = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$attribute = $id ? wc_get_attribute( $id ) : null;
		$values    = $attribute ? ShopGlut_Swatches::attribute_settings( $attribute->slug ) : array();
		foreach ( self::attribute_controls( $values ) as $label => $control ) {
			echo '<tr class="form-field"><th scope="row"><label>' . esc_html( $label ) . '</label></th><td>' . $control . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in attribute_controls().
		}
	}

	/**
	 * Save them. WooCommerce has checked its own form nonce by the time these actions run.
	 *
	 * @param int   $id   Attribute ID.
	 * @param array $data Attribute row.
	 * @return void
	 */
	public function save_attribute( $id, $data ) {
		if ( ! isset( $_POST['sgs_attr'] ) || ! is_array( $_POST['sgs_attr'] ) || ! current_user_can( 'manage_product_terms' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		$in    = array_map( 'sanitize_text_field', wp_unslash( $_POST['sgs_attr'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$clean = array_filter(
			array(
				'shape'  => in_array( $in['shape'] ?? '', array( 'circle', 'rounded', 'square', 'pill' ), true ) ? $in['shape'] : '',
				'width'  => min( 200, absint( $in['width'] ?? 0 ) ),
				'height' => min( 200, absint( $in['height'] ?? 0 ) ),
			)
		);
		$all  = (array) get_option( 'shopglut_swatch_attributes', array() );
		$name = (string) ( $data['attribute_name'] ?? '' );
		unset( $all[ $name ] );
		if ( $clean && $name ) {
			$all[ $name ] = $clean;
		}
		update_option( 'shopglut_swatch_attributes', $all );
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
			'colors'  => array( __( 'Fill colors from names', 'shopglut' ), __( 'Gives color swatches without a color the color their name stands for.', 'shopglut' ) ),
			'images'  => array( __( 'Take images from variations', 'shopglut' ), __( 'Gives image swatches without an image the picture of a variation with that value.', 'shopglut' ) ),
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
			$out .= '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html( $tool[0] ) . '</a><br><span class="description">' . esc_html( $tool[1] ) . '</span></p>';
		}
		return $out;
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
		if ( 'colors' === $tool ) {
			$count = self::fill_colors();
		} elseif ( 'images' === $tool ) {
			$count = self::fill_images();
		} elseif ( 'restore' === $tool ) {
			$count = self::restore_types();
		}
		wp_safe_redirect( add_query_arg( 'sgs_done', $count, wp_get_referer() ? wp_get_referer() : admin_url() ) );
		exit;
	}

	/**
	 * Say what a tool did.
	 *
	 * @return void
	 */
	public function tool_notice() {
		if ( isset( $_GET['sgs_done'] ) && current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- shows a number only.
			/* translators: %d: items changed */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'Swatch tool finished: %d changed.', 'shopglut' ), absint( $_GET['sgs_done'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}

	/**
	 * Terms of every attribute of one type.
	 *
	 * @param string $type Attribute type.
	 * @return WP_Term[]
	 */
	private static function terms_of_type( $type ) {
		$out = array();
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			if ( $type !== $attribute->attribute_type ) {
				continue;
			}
			$terms = get_terms(
				array(
					'taxonomy'   => wc_attribute_taxonomy_name( $attribute->attribute_name ),
					'hide_empty' => false,
				)
			);
			$out   = array_merge( $out, is_wp_error( $terms ) ? array() : $terms );
		}
		return $out;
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
	 * Tool: give color terms without a color the one their name stands for.
	 *
	 * @return int Terms changed.
	 */
	public static function fill_colors() {
		$count = 0;
		foreach ( self::terms_of_type( 'color' ) as $term ) {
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
	 * Tool: give image terms without an image a picture of a variation that has the value.
	 *
	 * @return int Terms changed.
	 */
	public static function fill_images() {
		$count = 0;
		foreach ( self::terms_of_type( 'image' ) as $term ) {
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
