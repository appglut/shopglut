<?php
/**
 * Size Chart admin: the "Size Charts" list (under Products), the table editor, where each chart shows, and the
 * choice of charts on a product.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Size_Chart_Admin class.
 */
class ShopGlut_Size_Chart_Admin {

	/**
	 * Module.
	 *
	 * @var ShopGlut_Module_Size_Chart
	 */
	private $module;

	/**
	 * Constructor.
	 *
	 * @param ShopGlut_Module_Size_Chart $module Module.
	 */
	public function __construct( $module ) {
		$this->module = $module;
		$type         = ShopGlut_Module_Size_Chart::POST_TYPE;
		add_action( 'add_meta_boxes_' . $type, array( $this, 'meta_boxes' ) );
		add_action( 'save_post_' . $type, array( $this, 'save_chart' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		ShopGlut_Product_Rules::duplicable( $type, ShopGlut_Module_Size_Chart::META );
		add_filter( 'manage_' . $type . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'tools' ) );
		add_action( 'admin_post_sgsc_export', array( $this, 'export' ) );
		add_action( 'admin_post_sgsc_import', array( $this, 'import' ) );
		add_action( 'admin_post_sgsc_ready', array( $this, 'ready' ) );
		add_action( 'wp_ajax_sgsc_preview', array( $this, 'preview' ) );
	}

	/** Script and style of the table editor, on the chart screen only. */
	public function assets() {
		$screen = get_current_screen();
		if ( ! $screen || ShopGlut_Module_Size_Chart::POST_TYPE !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}
		wp_enqueue_media();
		// The shopper's styles and script, for the full preview.
		wp_enqueue_style( 'sg-size-chart-front', $this->module->url . 'assets/front.css', array(), SHOPGLUT_VERSION );
		wp_enqueue_script( 'sg-size-chart-front', $this->module->url . 'assets/front.js', array(), SHOPGLUT_VERSION, true );
		wp_enqueue_script( 'sg-size-chart-admin', $this->module->url . 'assets/admin.js', array(), SHOPGLUT_VERSION, true );
		$presets = array();
		foreach ( require $this->module->dir . 'includes/presets.php' as $id => $p ) {
			$presets[ $id ] = array( 'title' => $p[0], 'unit' => $p[1], 'rows' => $p[2] );
		}
		wp_localize_script(
			'sg-size-chart-admin',
			'sgSizeChart',
			array(
				'presets' => $presets,
				'replace' => __( 'Replace the table you have now?', 'shopglut' ),
				'remove'  => __( 'Remove', 'shopglut' ),
				'badFile' => __( 'No rows were found in that file.', 'shopglut' ),
				'sample'  => '<h4>' . esc_html__( 'How to measure', 'shopglut' ) . '</h4><ul><li><strong>' . esc_html__( 'Chest / bust', 'shopglut' ) . '</strong>: ' . esc_html__( 'around the fullest part, under the arms, with the tape level.', 'shopglut' ) . '</li><li><strong>' . esc_html__( 'Waist', 'shopglut' ) . '</strong>: ' . esc_html__( 'around the narrowest part, without pulling the tape tight.', 'shopglut' ) . '</li><li><strong>' . esc_html__( 'Hips', 'shopglut' ) . '</strong>: ' . esc_html__( 'around the widest part, feet together.', 'shopglut' ) . '</li><li><strong>' . esc_html__( 'Foot length', 'shopglut' ) . '</strong>: ' . esc_html__( 'from the back of the heel to the tip of the longest toe.', 'shopglut' ) . '</li></ul>',
			)
		);
		wp_register_style( 'sg-size-chart-admin', false, array(), SHOPGLUT_VERSION );
		wp_enqueue_style( 'sg-size-chart-admin' );
		wp_add_inline_style( 'sg-size-chart-admin', '.sgsc-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0 0 10px}.sgsc-scroll{overflow-x:auto}.sgsc-grid{border-collapse:collapse}.sgsc-grid td{padding:2px}.sgsc-grid input{width:130px}.sgsc-grid tr.is-head input{font-weight:600;background:#f0f0f1}.sgsc-x{border:0;background:none;color:#b32d2e;cursor:pointer;font-size:16px}.sgsc-preview table{border-collapse:collapse;margin:0 0 10px}.sgsc-preview th,.sgsc-preview td{border:1px solid #c3c4c7;padding:5px 10px;text-align:center}.sgsc-preview th{background:#f3f4f6}' );
	}

	/** Boxes of the chart screen. */
	public function meta_boxes( $post ) {
		add_meta_box( 'sgsc_table', __( 'Size table', 'shopglut' ), array( $this, 'table_box' ), $post->post_type, 'normal', 'high' );
		add_meta_box( 'sgsc_how', __( 'How to measure (shows as a second tab beside the table)', 'shopglut' ), array( $this, 'how_box' ), $post->post_type, 'normal' );
		add_meta_box( 'sgsc_look', __( 'How this chart looks', 'shopglut' ), array( $this, 'look_box' ), $post->post_type, 'side' );
		add_meta_box( 'sgsc_where', __( 'Where this chart shows', 'shopglut' ), array( $this, 'where_box' ), $post->post_type, 'normal', 'high' );
	}

	/**
	 * "How to measure" text.
	 *
	 * @param WP_Post $post Chart.
	 */
	public function how_box( $post ) {
		$data = ShopGlut_Module_Size_Chart::chart_data( $post->ID );
		echo '<p><button type="button" class="button" id="sgsc-how-sample">' . esc_html__( 'Insert ready text', 'shopglut' ) . '</button> <button type="button" class="button" id="sgsc-how-picture">' . esc_html__( 'Add picture', 'shopglut' ) . '</button></p>';
		echo '<textarea name="sgsc[how]" id="sgsc-how" rows="6" class="large-text">' . esc_textarea( $data['how'] ) . '</textarea>';
		echo '<p class="description">' . esc_html__( 'Text and HTML. Leave empty for no second tab.', 'shopglut' ) . '</p>';
	}

	/** The chart as shoppers will see it, from the values on the edit screen. */
	public function preview() {
		check_ajax_referer( 'sgsc_save', 'nonce' );
		$post_id = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) || ShopGlut_Module_Size_Chart::POST_TYPE !== get_post_type( $post_id ) ) {
			wp_send_json_error( null, 403 );
		}
		parse_str( (string) wp_unslash( $_POST['fields'] ?? '' ), $fields ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_data() sanitizes every value.
		$raw         = (array) ( $fields['sgsc'] ?? array() );
		$raw['rows'] = (array) json_decode( (string) ( $raw['rows'] ?? '[]' ), true );
		$content     = wp_kses_post( wp_unslash( $_POST['content'] ?? '' ) );
		$chart       = $this->module->build_chart( ShopGlut_Module_Size_Chart::clean_data( $raw ), $content, $post_id, get_the_title( $post_id ) );
		wp_send_json_success( $this->module->render_charts( array( $chart ) ) );
	}

	/**
	 * Table editor.
	 *
	 * @param WP_Post $post Chart.
	 */
	public function table_box( $post ) {
		$data = ShopGlut_Module_Size_Chart::chart_data( $post->ID );
		wp_nonce_field( 'sgsc_save', 'sgsc_nonce' );
		?>
		<div class="sgsc-bar">
			<select id="sgsc-preset"><option value=""><?php esc_html_e( 'Start from a ready chart…', 'shopglut' ); ?></option></select>
			<button type="button" class="button" id="sgsc-add-row"><?php esc_html_e( 'Add row', 'shopglut' ); ?></button>
			<button type="button" class="button" id="sgsc-add-col"><?php esc_html_e( 'Add column', 'shopglut' ); ?></button>
			<label><?php esc_html_e( 'How many', 'shopglut' ); ?> <input type="number" id="sgsc-count" min="1" max="50" value="1" style="width:60px"></label>
			<button type="button" class="button" id="sgsc-del-row"><?php esc_html_e( 'Remove last rows', 'shopglut' ); ?></button>
			<button type="button" class="button" id="sgsc-del-col"><?php esc_html_e( 'Remove last columns', 'shopglut' ); ?></button>
			<button type="button" class="button" id="sgsc-full-preview" data-post="<?php echo (int) $post->ID; ?>"><?php esc_html_e( 'Preview as shoppers see it', 'shopglut' ); ?></button>
			<label class="button"><?php esc_html_e( 'Import CSV', 'shopglut' ); ?><input type="file" id="sgsc-import" accept=".csv,.tsv,.txt" hidden></label>
			<button type="button" class="button" id="sgsc-export"><?php esc_html_e( 'Export CSV', 'shopglut' ); ?></button>
			<label><?php esc_html_e( 'Numbers are in', 'shopglut' ); ?>
				<select name="sgsc[unit]" id="sgsc-unit">
					<option value="" <?php selected( $data['unit'], '' ); ?>><?php esc_html_e( 'no unit (no cm / inch switch)', 'shopglut' ); ?></option>
					<option value="cm" <?php selected( $data['unit'], 'cm' ); ?>>cm</option>
					<option value="in" <?php selected( $data['unit'], 'in' ); ?>><?php esc_html_e( 'inches', 'shopglut' ); ?></option>
				</select>
			</label>
		</div>
		<div class="sgsc-scroll"><table class="sgsc-grid" id="sgsc-grid"></table></div>
		<input type="hidden" name="sgsc[rows]" id="sgsc-rows" value="<?php echo esc_attr( wp_json_encode( $data['rows'] ) ); ?>">
		<p class="description"><?php esc_html_e( 'The first row is the header. You can also paste cells copied from a spreadsheet into any box. The first column and columns named Size, Age, EU, UK or US are never converted between cm and inches.', 'shopglut' ); ?></p>
		<p><strong><?php esc_html_e( 'Preview', 'shopglut' ); ?></strong></p>
		<div class="sgsc-scroll sgsc-preview" id="sgsc-preview"></div>
		<dialog class="sg-size-dialog" id="sgsc-full"><form method="dialog"><button class="sg-size-close" aria-label="<?php esc_attr_e( 'Close', 'shopglut' ); ?>">×</button></form><div></div></dialog>
		<p class="description"><?php esc_html_e( 'A row whose first cell starts with *** is a section title across the table.', 'shopglut' ); ?></p>
		<p class="description"><?php esc_html_e( 'For several tables in one chart, start a row with ## and a title: the next row is that table\'s header. In the text editor above you can use any block (columns, images, "Details" for accordions); type [shopglut_size_table] where the table should go between them.', 'shopglut' ); ?></p>
		<p><label for="sgsc-note"><strong><?php esc_html_e( 'Note under the table', 'shopglut' ); ?></strong></label><br>
		<textarea name="sgsc[note]" id="sgsc-note" rows="2" class="large-text"><?php echo esc_textarea( $data['note'] ); ?></textarea></p>
		<?php
	}

	/**
	 * Assignment box.
	 *
	 * @param WP_Post $post Chart.
	 */
	public function where_box( $post ) {
		$data = ShopGlut_Module_Size_Chart::chart_data( $post->ID );
		?>
		<?php
		ShopGlut_Product_Rules::fields( $data, 'sgsc', __( 'chart (or the shortcode)', 'shopglut' ) );
		foreach ( array( 'types' => array( __( 'Product types', 'shopglut' ), wc_get_product_types() ), 'visibility' => array( __( 'Catalog visibility', 'shopglut' ), wc_get_product_visibility_options() ) ) as $key => $group ) {
			echo '<p><strong>' . esc_html( $group[0] ) . '</strong> ';
			foreach ( $group[1] as $value => $name ) {
				echo '<label style="margin-right:12px"><input type="checkbox" name="sgsc[' . esc_attr( $key ) . '][]" value="' . esc_attr( $value ) . '" ' . checked( in_array( $value, $data[ $key ], true ), true, false ) . '> ' . esc_html( $name ) . '</label>';
			}
			echo '</p>';
		}
		echo '<p><label><strong>' . esc_html__( 'Also categories whose name has one of these words', 'shopglut' ) . '</strong> <input type="text" class="regular-text" name="sgsc[keywords]" value="' . esc_attr( $data['keywords'] ) . '" placeholder="shirt, hoodie"></label></p>';
	}

	/**
	 * Own look of a chart.
	 *
	 * @param WP_Post $post Chart.
	 */
	public function look_box( $post ) {
		$data   = ShopGlut_Module_Size_Chart::chart_data( $post->ID );
		$select = static function ( $key, $label, $options ) use ( $data ) {
			echo '<p><label>' . esc_html( $label ) . '<br><select name="sgsc[' . esc_attr( $key ) . ']" class="widefat">';
			foreach ( $options as $value => $name ) {
				echo '<option value="' . esc_attr( $value ) . '" ' . selected( $data[ $key ], $value, false ) . '>' . esc_html( $name ) . '</option>';
			}
			echo '</select></label></p>';
		};
		$same = __( 'As in the settings', 'shopglut' );
		$select( 'show_as', __( 'Show as', 'shopglut' ), array( '' => $same, 'popup' => __( 'Popup', 'shopglut' ), 'tab' => __( 'Product tab', 'shopglut' ), 'inline' => __( 'Table on the page', 'shopglut' ) ) );
		$icons = array( '' => $same );
		foreach ( ShopGlut_Module_Size_Chart::icons() as $key => $icon ) {
			$icons[ $key ] = $icon[0];
		}
		$select( 'icon', __( 'Link icon', 'shopglut' ), $icons );
		$select( 'image_pos', __( 'Featured image', 'shopglut' ), array( '' => __( 'Above the table', 'shopglut' ), 'below' => __( 'Below the table', 'shopglut' ), 'left' => __( 'Left of the table', 'shopglut' ), 'right' => __( 'Right of the table', 'shopglut' ) ) );
		$select( 'style', __( 'Table style', 'shopglut' ), array( '' => $same, 'grid' => __( 'Grid', 'shopglut' ), 'striped' => __( 'Striped', 'shopglut' ), 'lines' => __( 'Lines only', 'shopglut' ) ) );
		echo '<p><label>' . esc_html__( 'Own link or tab text', 'shopglut' ) . '<br><input type="text" class="widefat" name="sgsc[label]" value="' . esc_attr( $data['label'] ) . '"></label></p>';
		foreach ( array( 'head_bg' => __( 'Header background (#hex)', 'shopglut' ), 'head_color' => __( 'Header text (#hex)', 'shopglut' ) ) as $key => $label ) {
			echo '<p><label>' . esc_html( $label ) . '<br><input type="text" class="widefat" name="sgsc[' . esc_attr( $key ) . ']" value="' . esc_attr( $data[ $key ] ) . '" placeholder="#f3f4f6"></label></p>';
		}
	}

	/** Meta keys that travel with an exported chart: key => cleaning callback. */
	private function export_meta() {
		return (array) apply_filters( 'shopglut_size_chart_export_meta', array( ShopGlut_Module_Size_Chart::META => array( 'ShopGlut_Module_Size_Chart', 'clean_data' ) ) );
	}

	private function allowed() {
		$type = get_post_type_object( ShopGlut_Module_Size_Chart::POST_TYPE );
		return $type && current_user_can( $type->cap->edit_posts );
	}

	/** Ready charts, export and import above the chart list. */
	public function tools() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-' . ShopGlut_Module_Size_Chart::POST_TYPE !== $screen->id || ! $this->allowed() ) {
			return;
		}
		$url = admin_url( 'admin-post.php' );
		if ( isset( $_GET['sgsc_imported'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %d: number of charts. */
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Charts imported as drafts: %d', 'shopglut' ), absint( $_GET['sgsc_imported'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		echo '<div class="notice notice-info" style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;padding:10px 12px">';
		echo '<a class="button button-primary" href="' . esc_url( ShopGlut_Size_Chart_Wizard::url() ) . '">' . esc_html__( 'Setup wizard', 'shopglut' ) . '</a>';
		echo '<form method="post" action="' . esc_url( $url ) . '"><input type="hidden" name="action" value="sgsc_ready">';
		wp_nonce_field( 'sgsc_ready' );
		echo '<select name="preset">';
		foreach ( require $this->module->dir . 'includes/presets.php' as $id => $preset ) {
			echo '<option value="' . esc_attr( $id ) . '">' . esc_html( $preset[0] ) . '</option>';
		}
		echo '</select> <button class="button">' . esc_html__( 'Create from ready chart', 'shopglut' ) . '</button></form>';
		echo '<a class="button" href="' . esc_url( wp_nonce_url( $url . '?action=sgsc_export', 'sgsc_export' ) ) . '">' . esc_html__( 'Export all charts', 'shopglut' ) . '</a>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( $url ) . '"><input type="hidden" name="action" value="sgsc_import">';
		wp_nonce_field( 'sgsc_import' );
		echo '<input type="file" name="file" accept=".json" required> <button class="button">' . esc_html__( 'Import charts', 'shopglut' ) . '</button></form></div>';
	}

	/** A new draft from a ready chart. */
	public function ready() {
		check_admin_referer( 'sgsc_ready' );
		$presets = require $this->module->dir . 'includes/presets.php';
		$id      = isset( $_POST['preset'] ) ? sanitize_key( $_POST['preset'] ) : '';
		if ( ! $this->allowed() || ! isset( $presets[ $id ] ) ) {
			wp_die( esc_html__( 'You cannot do this.', 'shopglut' ) );
		}
		$new = wp_insert_post( wp_slash( array( 'post_type' => ShopGlut_Module_Size_Chart::POST_TYPE, 'post_status' => 'draft', 'post_title' => $presets[ $id ][0] ) ) );
		update_post_meta( $new, ShopGlut_Module_Size_Chart::META, wp_slash( ShopGlut_Module_Size_Chart::clean_data( array( 'unit' => $presets[ $id ][1], 'rows' => $presets[ $id ][2] ) ) ) );
		wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . (int) $new ) );
		exit;
	}

	/**
	 * Every chart as data that can move between sites: rule terms are written as slugs.
	 *
	 * @return array
	 */
	public function export_data() {
		$out = array();
		foreach ( get_posts( array( 'post_type' => ShopGlut_Module_Size_Chart::POST_TYPE, 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => -1 ) ) as $post ) {
			$meta = array();
			foreach ( array_keys( $this->export_meta() ) as $key ) {
				$value = get_post_meta( $post->ID, $key, true );
				if ( is_array( $value ) ) {
					foreach ( (array) ( $value['terms'] ?? array() ) as $taxonomy => $ids ) {
						$slugs = array();
						foreach ( $ids as $id ) {
							$term = get_term( $id, $taxonomy );
							if ( $term && ! is_wp_error( $term ) ) {
								$slugs[] = $term->slug;
							}
						}
						$value['terms'][ $taxonomy ] = $slugs;
					}
					$meta[ $key ] = $value;
				}
			}
			$out[] = array( 'title' => $post->post_title, 'content' => $post->post_content, 'order' => $post->menu_order, 'meta' => $meta );
		}
		return array( 'shopglut_size_charts' => 1, 'charts' => $out );
	}

	/**
	 * Create draft charts from exported data.
	 *
	 * @param mixed $data Decoded file.
	 * @return int[] New chart IDs.
	 */
	public function import_data( $data ) {
		$ids = array();
		if ( ! is_array( $data ) || empty( $data['shopglut_size_charts'] ) ) {
			return $ids;
		}
		foreach ( array_slice( (array) ( $data['charts'] ?? array() ), 0, 500 ) as $chart ) {
			$new = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => ShopGlut_Module_Size_Chart::POST_TYPE,
						'post_status'  => 'draft',
						'post_title'   => sanitize_text_field( (string) ( $chart['title'] ?? '' ) ),
						'post_content' => wp_kses_post( (string) ( $chart['content'] ?? '' ) ),
						'menu_order'   => (int) ( $chart['order'] ?? 0 ),
					)
				)
			);
			if ( ! $new ) {
				continue;
			}
			foreach ( $this->export_meta() as $key => $clean ) {
				$value = $chart['meta'][ $key ] ?? null;
				if ( ! is_array( $value ) ) {
					continue;
				}
				foreach ( (array) ( $value['terms'] ?? array() ) as $taxonomy => $slugs ) {
					$found = array();
					foreach ( (array) $slugs as $slug ) {
						$term = get_term_by( 'slug', sanitize_title( $slug ), $taxonomy );
						if ( $term ) {
							$found[] = $term->term_id;
						}
					}
					$value['terms'][ $taxonomy ] = $found;
				}
				// Product IDs belong to the site they came from.
				if ( ( $data['site'] ?? '' ) !== home_url() ) {
					unset( $value['products'], $value['exclude'] );
				}
				update_post_meta( $new, $key, wp_slash( call_user_func( $clean, $value ) ) );
			}
			$ids[] = $new;
		}
		return $ids;
	}

	public function export() {
		check_admin_referer( 'sgsc_export' );
		if ( ! $this->allowed() ) {
			wp_die( esc_html__( 'You cannot do this.', 'shopglut' ) );
		}
		nocache_headers();
		header( 'Content-Type: application/json' );
		header( 'Content-Disposition: attachment; filename="size-charts.json"' );
		/**
		 * Contents of an exported file.
		 *
		 * @param array $data Charts and the site they came from.
		 */
		echo wp_json_encode( apply_filters( 'shopglut_size_chart_export_data', $this->export_data() + array( 'site' => home_url() ) ) );
		exit;
	}

	public function import() {
		check_admin_referer( 'sgsc_import' );
		$file = isset( $_FILES['file']['tmp_name'] ) ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $this->allowed() || ! $file || ! is_uploaded_file( $file ) || filesize( $file ) > 2 * MB_IN_BYTES ) {
			wp_die( esc_html__( 'That file cannot be imported.', 'shopglut' ) );
		}
		$data = json_decode( (string) file_get_contents( $file ), true );
		$ids  = $this->import_data( $data );
		/**
		 * A size chart file was imported.
		 *
		 * @param mixed $data Decoded file.
		 */
		do_action( 'shopglut_size_chart_imported', $data );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . ShopGlut_Module_Size_Chart::POST_TYPE . '&sgsc_imported=' . count( $ids ) ) );
		exit;
	}

	/**
	 * Save a chart.
	 *
	 * @param int $post_id Chart ID.
	 */
	public function save_chart( $post_id ) {
		if ( ! isset( $_POST['sgsc_nonce'], $_POST['sgsc'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sgsc_nonce'] ), 'sgsc_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw  = (array) wp_unslash( $_POST['sgsc'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_data() sanitizes every value.
		$rows = json_decode( (string) ( $raw['rows'] ?? '[]' ), true );
		$raw['rows'] = is_array( $rows ) ? $rows : array();
		update_post_meta( $post_id, ShopGlut_Module_Size_Chart::META, wp_slash( ShopGlut_Module_Size_Chart::clean_data( $raw ) ) );
	}

	/** List columns. */
	public function columns( $columns ) {
		$date = $columns['date'] ?? '';
		unset( $columns['date'] );
		$columns['sgsc_where']     = __( 'Shows on', 'shopglut' );
		$columns['sgsc_shortcode'] = __( 'Shortcode', 'shopglut' );
		if ( $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/** One list cell. */
	public function column( $column, $post_id ) {
		if ( 'sgsc_shortcode' === $column ) {
			echo '<code>[shopglut_size_chart chart="' . (int) $post_id . '"]</code>';
		} elseif ( 'sgsc_where' === $column ) {
			$data   = ShopGlut_Module_Size_Chart::chart_data( $post_id );
			$labels = array(
				'all'    => __( 'All products', 'shopglut' ),
				'rules'  => __( 'Matching products', 'shopglut' ),
				'manual' => __( 'Picked products only', 'shopglut' ),
			);
			echo esc_html( $labels[ $data['mode'] ] );
		}
	}
}
