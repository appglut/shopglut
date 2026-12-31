<?php
/**
 * Size Chart admin: scripts of the Customize screen and the Settings, import and export, and old addresses.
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
		add_action( 'admin_init', array( $this, 'old_addresses' ), 1 );
		add_action( 'shopglut_admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_sgsc_export', array( $this, 'export' ) );
		add_action( 'wp_ajax_sgsc_import', array( $this, 'import' ) );
	}

	private static function allowed() {
		return current_user_can( ShopGlut_Admin::cap( 'module:size-chart' ) );
	}

	/** Bookmarks of the earlier list, chart editor and setup wizard lead to the templates. */
	public function old_addresses() {
		global $pagenow;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- compared and cast only.
		$type = isset( $_GET['post_type'] ) ? $_GET['post_type'] : ( 'post.php' === $pagenow && isset( $_GET['post'] ) && is_scalar( $_GET['post'] ) ? get_post_type( absint( $_GET['post'] ) ) : '' );
		$list = in_array( $pagenow, array( 'edit.php', 'post-new.php', 'post.php' ), true ) && ShopGlut_Module_Size_Chart::POST_TYPE === $type;
		$page = isset( $_GET['page'] ) ? $_GET['page'] : '';
		$tool = 'sgsc-wizard' === $page || ( 'shopglut-size-chart' === $page && isset( $_GET['tab'] ) && 'setup' === $_GET['tab'] );
		// phpcs:enable
		if ( ( $list || $tool ) && self::allowed() ) {
			wp_safe_redirect( ShopGlut_Admin::tab_url( 'size-chart', 'templates' ) );
			exit;
		}
	}

	/** Script and style of the list of charts (Customize) and of the import (Settings). */
	public function assets( $page ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- picks the scripts of the open screen; read only.
		$layout = 'shopglut-layout' === $page && isset( $_GET['layout_id'] ) ? ShopGlut_Layouts::get( absint( $_GET['layout_id'] ) ) : null;
		$editor = $layout && 'size-chart' === $layout['module'];
		if ( ! $editor && ! ( 'shopglut-size-chart' === $page && isset( $_GET['tab'] ) && 'settings' === $_GET['tab'] ) ) {
			return;
		}
		// phpcs:enable
		$dir = $this->module->dir . 'assets/';
		wp_enqueue_script( 'sg-size-chart-editor', $this->module->url . 'assets/editor.js', array( 'jquery' ), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'editor.js' ), true );
		wp_enqueue_style( 'sg-size-chart-editor', $this->module->url . 'assets/editor.css', array(), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'editor.css' ) );
		$presets = array();
		foreach ( $editor ? require $this->module->dir . 'includes/presets.php' : array() as $id => $p ) {
			$presets[] = array( 'title' => $p[0], 'unit' => $p[1], 'rows' => $p[2] );
		}
		wp_localize_script(
			'sg-size-chart-editor',
			'sgSizeEditor',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'presets' => $presets,
				/**
				 * Short facts shown beside a chart in the list.
				 *
				 * @param array $tags Chart ID => text.
				 */
				'tags'    => (object) ( $editor ? apply_filters( 'shopglut_size_chart_row_tags', array() ) : array() ),
				'i18n'    => array(
					'ready'     => __( 'Or start from a ready chart:', 'shopglut' ),
					'choose'    => __( 'Choose…', 'shopglut' ),
					'fill'      => __( 'Fill with a ready chart…', 'shopglut' ),
					'replace'   => __( 'Replace the table you have now?', 'shopglut' ),
					'addRow'    => __( 'Add row', 'shopglut' ),
					'addCol'    => __( 'Add column', 'shopglut' ),
					'delRow'    => __( 'Remove row', 'shopglut' ),
					'delCol'    => __( 'Remove column', 'shopglut' ),
					/* translators: 1: row number, 2: column number. */
					'cell'      => __( 'Row %1$d, column %2$d', 'shopglut' ),
					'importCsv' => __( 'Import CSV', 'shopglut' ),
					'exportCsv' => __( 'Export CSV', 'shopglut' ),
					'badFile'   => __( 'No rows were found in that file.', 'shopglut' ),
					'hidden'    => __( 'Hidden', 'shopglut' ),
					'all'       => __( 'All products', 'shopglut' ),
					'rules'     => __( 'Chosen products', 'shopglut' ),
					'manual'    => __( 'Shortcode only', 'shopglut' ),
					'shortcode' => __( 'Show this chart elsewhere with', 'shopglut' ),
					'sample'    => __( 'Insert ready text', 'shopglut' ),
					'pickFile'  => __( 'Choose a file first.', 'shopglut' ),
					'working'   => __( 'Importing…', 'shopglut' ),
					'failed'    => __( 'The file could not be imported.', 'shopglut' ),
				),
				'how'     => '<h4>' . esc_html__( 'How to measure', 'shopglut' ) . '</h4><ul><li><strong>' . esc_html__( 'Chest / bust', 'shopglut' ) . '</strong>: ' . esc_html__( 'around the fullest part, under the arms, with the tape level.', 'shopglut' ) . '</li><li><strong>' . esc_html__( 'Waist', 'shopglut' ) . '</strong>: ' . esc_html__( 'around the narrowest part, without pulling the tape tight.', 'shopglut' ) . '</li><li><strong>' . esc_html__( 'Hips', 'shopglut' ) . '</strong>: ' . esc_html__( 'around the widest part, feet together.', 'shopglut' ) . '</li><li><strong>' . esc_html__( 'Foot length', 'shopglut' ) . '</strong>: ' . esc_html__( 'from the back of the heel to the tip of the longest toe.', 'shopglut' ) . '</li></ul>',
			)
		);
	}

	/** The "Import and export" part of the Settings. A button and a script, not a form: it is inside the settings form. */
	public static function panel() {
		echo '<p><a class="agf-btn agf-btn-secondary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sgsc_export' ), 'sgsc_export' ) ) . '">' . esc_html__( 'Export all charts', 'shopglut' ) . '</a></p>';
		echo '<p class="agf-desc">' . esc_html__( 'A file with every size chart, for another store or as a backup.', 'shopglut' ) . '</p>';
		echo '<p style="margin-top:20px"><label>' . esc_html__( 'File with size charts', 'shopglut' ) . '<br><input type="file" id="sgsc-file" accept=".json,application/json"></label></p>';
		echo '<p><button type="button" class="agf-btn agf-btn-secondary" id="sgsc-import" data-nonce="' . esc_attr( wp_create_nonce( 'sgsc_import' ) ) . '">' . esc_html__( 'Import charts', 'shopglut' ) . '</button> <span id="sgsc-import-note" role="status"></span></p>';
		echo '<p class="agf-desc">' . esc_html__( 'Imported charts are hidden until you show them: Templates, Customize, Size charts.', 'shopglut' ) . '</p>';
	}

	/** Meta keys that travel with an exported chart: key => cleaning callback. */
	private function export_meta() {
		return (array) apply_filters( 'shopglut_size_chart_export_meta', array( ShopGlut_Module_Size_Chart::META => array( 'ShopGlut_Module_Size_Chart', 'clean_data' ) ) );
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
		if ( ! self::allowed() ) {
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

	/** AJAX: import a file. */
	public function import() {
		check_ajax_referer( 'sgsc_import', 'nonce' );
		if ( ! self::allowed() ) {
			wp_send_json_error( array( 'message' => __( 'You cannot do this.', 'shopglut' ) ), 403 );
		}
		$file = isset( $_FILES['file']['tmp_name'] ) ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a path PHP made; checked by is_uploaded_file().
		$data = $file && is_uploaded_file( $file ) && filesize( $file ) <= 2 * MB_IN_BYTES ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$ids  = $this->import_data( $data );
		if ( ! is_array( $data ) || empty( $data['shopglut_size_charts'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No size charts were found in this file.', 'shopglut' ) ) );
		}
		/**
		 * A size chart file was imported.
		 *
		 * @param mixed $data Decoded file.
		 */
		do_action( 'shopglut_size_chart_imported', $data );
		/* translators: %d: number of charts. */
		wp_send_json_success( array( 'message' => sprintf( _n( '%d chart imported.', '%d charts imported.', count( $ids ), 'shopglut' ), count( $ids ) ) ) );
	}
}
