<?php
/**
 * File Preview admin: the box on the product edit screen, and the Files column and filter of the products list.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_File_Preview_Admin class.
 */
class ShopGlut_File_Preview_Admin {

	public function __construct() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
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

	/**
	 * Register the box.
	 *
	 * @return void
	 */
	public static function add() {
		add_meta_box( 'sg-file-preview', __( 'File Preview', 'shopglut' ), array( __CLASS__, 'render' ), 'product', 'normal', 'default' );
	}

	/**
	 * Scripts on the product screen.
	 *
	 * @param string $hook Admin page.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'product' !== get_post_type() ) {
			return;
		}
		wp_enqueue_media();
		$dir = plugin_dir_path( __DIR__ ) . 'assets/';
		$url = plugin_dir_url( __DIR__ ) . 'assets/';
		wp_enqueue_style( 'sg-file-preview-admin', $url . 'admin.css', array(), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'admin.css' ) );
		wp_enqueue_script( 'sg-file-preview-admin', $url . 'admin.js', array( 'jquery', 'jquery-ui-sortable' ), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'admin.js' ), true );
		wp_localize_script(
			'sg-file-preview-admin',
			'sgFilePreviewAdmin',
			array(
				'extensions' => ShopGlut_File_Preview_Files::extensions(),
				'i18n'       => array(
					'choose'      => __( 'Choose a preview file', 'shopglut' ),
					'use'         => __( 'Use this file', 'shopglut' ),
					'unsupported' => __( 'This file type cannot be previewed.', 'shopglut' ),
					'none'        => __( 'No file chosen', 'shopglut' ),
				),
			)
		);
	}

	/**
	 * Box markup.
	 *
	 * @param WP_Post $post Product post.
	 * @return void
	 */
	public static function render( $post ) {
		$product   = wc_get_product( $post->ID );
		$downloads = $product ? $product->get_downloads() : array();
		$items     = ShopGlut_File_Preview_Files::items( $post->ID );
		$display   = ShopGlut_File_Preview_Files::display( $post->ID );
		$resolved  = array();
		foreach ( ShopGlut_File_Preview_Files::resolved( $post->ID ) as $file ) {
			$resolved[ $file['key'] ] = $file;
		}

		wp_nonce_field( 'shopglut_save_preview_files', 'sgfp_nonce' );

		$download_options = array();
		foreach ( $downloads as $id => $download ) {
			$download_options[ $id ] = $download->get_name() ? $download->get_name() : basename( (string) $download->get_file() );
		}
		?>
		<div class="sgfp-mb">
			<p class="sgfp-mb-intro">
				<?php esc_html_e( 'Choose the files customers can preview. Use one of the product\'s downloadable files, a file from the media library (e.g. a free sample) or a link.', 'shopglut' ); ?>
			</p>

			<?php if ( ! ShopGlut_File_Preview_Files::site_is_public() ) : ?>
				<div class="sgfp-mb-note sgfp-mb-warn">
					<?php esc_html_e( 'This site cannot be reached from the internet (a local site), so PowerPoint, DOC, ODT and RTF files cannot be shown here: they use an online viewer. The other types work.', 'shopglut' ); ?>
				</div>
			<?php endif; ?>

			<table class="sgfp-mb-table widefat">
				<thead>
					<tr>
						<th class="sgfp-col-sort"></th>
						<th class="sgfp-col-source"><?php esc_html_e( 'Source', 'shopglut' ); ?></th>
						<th class="sgfp-col-file"><?php esc_html_e( 'File', 'shopglut' ); ?></th>
						<th class="sgfp-col-label"><?php esc_html_e( 'Label shown to customers', 'shopglut' ); ?></th>
						<th class="sgfp-col-on"><?php esc_html_e( 'Show', 'shopglut' ); ?></th>
						<th class="sgfp-col-del"></th>
					</tr>
				</thead>
				<tbody class="sgfp-mb-rows">
					<?php
					foreach ( $items as $i => $item ) {
						self::row( $i, $item, $download_options, isset( $resolved[ $item['key'] ] ) ? $resolved[ $item['key'] ] : null );
					}
					?>
				</tbody>
			</table>

			<p class="sgfp-mb-empty" <?php echo $items ? 'hidden' : ''; ?>><?php esc_html_e( 'No preview files yet.', 'shopglut' ); ?></p>

			<p class="sgfp-mb-actions">
				<button type="button" class="button button-primary sgfp-mb-add"><?php esc_html_e( '+ Add preview file', 'shopglut' ); ?></button>
				<?php if ( $download_options ) : ?>
					<button type="button" class="button sgfp-mb-add-downloads"><?php esc_html_e( 'Add all downloadable files', 'shopglut' ); ?></button>
				<?php endif; ?>
			</p>
			<?php if ( $product && $product->is_downloadable() && ! $download_options ) : ?>
				<p class="description"><?php esc_html_e( 'Downloadable files appear here after the product is saved.', 'shopglut' ); ?></p>
			<?php endif; ?>

			<div class="sgfp-mb-display">
				<label>
					<?php esc_html_e( 'Product page', 'shopglut' ); ?>
					<select name="sgfp_display[product]">
						<?php self::display_options( $display['product'] ); ?>
					</select>
				</label>
				<label>
					<?php esc_html_e( 'Shop / archive cards', 'shopglut' ); ?>
					<select name="sgfp_display[shop]">
						<?php self::display_options( $display['shop'] ); ?>
					</select>
				</label>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=shopglut-file-preview' ) ); ?>" target="_blank"><?php esc_html_e( 'All settings', 'shopglut' ); ?></a>
			</div>

			<?php
			/**
			 * More options in the File Preview box.
			 *
			 * @param WC_Product|false $product Product.
			 */
			do_action( 'shopglut_file_preview_box', $product );
			?>

			<script type="text/html" id="tmpl-sgfp-row">
				<?php self::row( '__i__', array( 'key' => '', 'source' => $download_options ? 'download' : 'media', 'ref' => '', 'label' => '', 'enabled' => true ), $download_options, null ); ?>
			</script>
		</div>
		<?php
	}

	/**
	 * Default / show / hide options.
	 *
	 * @param string $current Current value.
	 * @return void
	 */
	private static function display_options( $current ) {
		$opts = array(
			'default' => __( 'Use global setting', 'shopglut' ),
			'show'    => __( 'Always show', 'shopglut' ),
			'hide'    => __( 'Hide', 'shopglut' ),
		);
		foreach ( $opts as $value => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
		}
	}

	/**
	 * One file row.
	 *
	 * @param int|string $i         Row index.
	 * @param array      $item      Stored item.
	 * @param array      $downloads Download id => name.
	 * @param array|null $file      Resolved file.
	 * @return void
	 */
	private static function row( $i, array $item, array $downloads, $file ) {
		$name   = 'sgfp_files[' . $i . ']';
		$source = $item['source'];
		$notice = '';
		if ( $file ) {
			if ( '' === $file['group'] ) {
				$notice = __( 'This file type cannot be previewed.', 'shopglut' );
			} elseif ( $file['protected'] ) {
				$notice = __( 'Not shown: this file is in WooCommerce\'s protected downloads folder, so customers get it only after paying. Upload a sample to the media library and choose that.', 'shopglut' );
			}
		} elseif ( '' !== $item['ref'] ) {
			$notice = __( 'File not found. It may have been removed from the product.', 'shopglut' );
		}
		$media_name = '';
		if ( 'media' === $source && $item['ref'] ) {
			$media_name = basename( (string) get_attached_file( (int) $item['ref'] ) );
		}
		?>
		<tr class="sgfp-mb-row" data-source="<?php echo esc_attr( $source ); ?>">
			<td class="sgfp-col-sort"><span class="sgfp-handle dashicons dashicons-menu" title="<?php esc_attr_e( 'Drag to reorder', 'shopglut' ); ?>"></span>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[key]" value="<?php echo esc_attr( $item['key'] ); ?>">
			</td>
			<td class="sgfp-col-source">
				<select class="sgfp-source" name="<?php echo esc_attr( $name ); ?>[source]">
					<?php if ( $downloads || 'download' === $source ) : ?>
						<option value="download" <?php selected( $source, 'download' ); ?>><?php esc_html_e( 'Downloadable file', 'shopglut' ); ?></option>
					<?php endif; ?>
					<option value="media" <?php selected( $source, 'media' ); ?>><?php esc_html_e( 'Media library', 'shopglut' ); ?></option>
					<option value="url" <?php selected( $source, 'url' ); ?>><?php esc_html_e( 'Link (URL)', 'shopglut' ); ?></option>
				</select>
			</td>
			<td class="sgfp-col-file">
				<div class="sgfp-src sgfp-src-download">
					<select class="sgfp-ref" data-for="download" name="<?php echo esc_attr( 'download' === $source ? $name . '[ref]' : '' ); ?>">
						<?php foreach ( $downloads as $id => $label ) : ?>
							<option value="<?php echo esc_attr( $id ); ?>" <?php selected( 'download' === $source ? $item['ref'] : '', $id ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="sgfp-src sgfp-src-media">
					<input type="hidden" class="sgfp-ref" data-for="media" name="<?php echo esc_attr( 'media' === $source ? $name . '[ref]' : '' ); ?>" value="<?php echo esc_attr( 'media' === $source ? $item['ref'] : '' ); ?>">
					<button type="button" class="button sgfp-choose"><?php esc_html_e( 'Choose file', 'shopglut' ); ?></button>
					<span class="sgfp-media-name"><?php echo esc_html( $media_name ); ?></span>
				</div>
				<div class="sgfp-src sgfp-src-url">
					<input type="url" class="sgfp-ref widefat" data-for="url" placeholder="https://" name="<?php echo esc_attr( 'url' === $source ? $name . '[ref]' : '' ); ?>" value="<?php echo esc_attr( 'url' === $source ? $item['ref'] : '' ); ?>">
				</div>
				<?php if ( $file && '' !== $file['ext'] ) : ?>
					<span class="sgfp-badge sgfp-badge-<?php echo esc_attr( $file['group'] ? $file['group'] : 'none' ); ?>"><?php echo esc_html( strtoupper( $file['ext'] ) ); ?></span>
					<?php if ( $file['size'] ) : ?>
						<span class="sgfp-size"><?php echo esc_html( size_format( $file['size'] ) ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ( $notice ) : ?>
					<p class="sgfp-row-notice"><?php echo esc_html( $notice ); ?></p>
				<?php endif; ?>
			</td>
			<td class="sgfp-col-label"><input type="text" class="widefat" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $item['label'] ); ?>" placeholder="<?php esc_attr_e( 'Defaults to the file name', 'shopglut' ); ?>"></td>
			<td class="sgfp-col-on"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( ! empty( $item['enabled'] ) ); ?>></td>
			<td class="sgfp-col-del"><button type="button" class="button-link sgfp-remove" aria-label="<?php esc_attr_e( 'Remove', 'shopglut' ); ?>"><span class="dashicons dashicons-trash"></span></button></td>
		</tr>
		<?php
	}

	/**
	 * Save the box.
	 *
	 * @param int $product_id Product ID.
	 * @return void
	 */
	public static function save( $product_id ) {
		if ( ! isset( $_POST['sgfp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sgfp_nonce'] ) ), 'shopglut_save_preview_files' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $product_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in save_items().
		$raw = isset( $_POST['sgfp_files'] ) && is_array( $_POST['sgfp_files'] ) ? wp_unslash( $_POST['sgfp_files'] ) : array();
		unset( $raw['__i__'] );
		ShopGlut_File_Preview_Files::save_items( $product_id, array_values( $raw ) );

		$display = isset( $_POST['sgfp_display'] ) && is_array( $_POST['sgfp_display'] ) ? wp_unslash( $_POST['sgfp_display'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in save_display().
		ShopGlut_File_Preview_Files::save_display( $product_id, $display );

		/**
		 * After the File Preview box was saved.
		 *
		 * @param int $product_id Product ID.
		 */
		do_action( 'shopglut_file_preview_saved', $product_id );
	}
}
