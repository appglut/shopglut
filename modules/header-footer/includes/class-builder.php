<?php
/**
 * Header, Footer & Mega Menu: the editor and the list of headers and footers.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Site_Builder class.
 */
class ShopGlut_Site_Builder {

	/** @var ShopGlut_Module_Header_Footer */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		$type         = ShopGlut_Site_Parts::POST_TYPE;
		add_action( 'add_meta_boxes_' . $type, array( $this, 'box' ) );
		add_action( 'save_post_' . $type, array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'enter_title_here', array( $this, 'title_hint' ), 10, 2 );
		add_filter( 'manage_' . $type . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 11, 2 );
		add_filter( 'post_updated_messages', array( $this, 'messages' ) );
		add_action( 'admin_notices', array( $this, 'tools' ) );
		add_action( 'wp_ajax_sghf_draft', array( $this, 'draft' ) );
		add_action( 'admin_post_sghf_export', array( $this, 'export' ) );
		add_action( 'admin_post_sghf_import', array( $this, 'import' ) );
		ShopGlut_Product_Rules::duplicable( $type, ShopGlut_Site_Parts::META );
	}

	public function messages( $messages ) {
		$saved = __( 'Saved. Your shop shows it now.', 'shopglut' );
		$draft = __( 'Draft saved. Publish it to show it in your shop.', 'shopglut' );
		$messages[ ShopGlut_Site_Parts::POST_TYPE ] = array( 0 => '', 1 => $saved, 4 => $saved, 6 => $saved, 7 => $saved, 8 => $draft, 9 => $draft, 10 => $draft );
		return $messages;
	}

	public function title_hint( $text, $post ) {
		return ShopGlut_Site_Parts::POST_TYPE === $post->post_type ? __( 'Name, for example: Main header', 'shopglut' ) : $text;
	}

	public function box( $post ) {
		add_meta_box( 'sghf_builder', __( 'Editor', 'shopglut' ), array( $this, 'editor' ), $post->post_type, 'normal', 'high' );
	}

	public function editor() {
		wp_nonce_field( 'sghf_save', 'sghf_nonce' );
		echo '<input type="hidden" name="sghf_data" id="sghf-data" value=""><div id="sghf-builder"><p>' . esc_html__( 'The editor needs JavaScript.', 'shopglut' ) . '</p></div>';
	}

	public function save( $post_id ) {
		if ( ! isset( $_POST['sghf_nonce'], $_POST['sghf_data'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sghf_nonce'] ), 'sghf_save' ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$data = json_decode( (string) wp_unslash( $_POST['sghf_data'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() sanitizes every value.
		// Empty when the script did not run: the saved part stays.
		if ( is_array( $data ) ) {
			update_post_meta( $post_id, ShopGlut_Site_Parts::META, wp_slash( ShopGlut_Site_Parts::clean( $data ) ) );
		}
	}

	/** Keep the unsaved part for the preview. */
	public function draft() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		check_ajax_referer( 'sghf_preview_' . $id );
		if ( ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( array(), 403 );
		}
		$data = json_decode( isset( $_POST['data'] ) ? (string) wp_unslash( $_POST['data'] ) : '', true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() sanitizes every value.
		set_transient( 'sghf_d_' . get_current_user_id() . '_' . $id, ShopGlut_Site_Parts::clean( $data ), HOUR_IN_SECONDS );
		wp_send_json_success();
	}

	public function assets() {
		$screen = get_current_screen();
		if ( ! $screen || ShopGlut_Site_Parts::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'sg-site-admin', $this->module->url . 'assets/builder.css', array( 'dashicons' ), SHOPGLUT_VERSION );
		if ( 'post' !== $screen->base ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'sg-site-builder', $this->module->url . 'assets/builder.js', array( 'jquery', 'jquery-ui-sortable' ), SHOPGLUT_VERSION, true );
		$post  = get_post();
		$saved = get_post_meta( $post->ID, ShopGlut_Site_Parts::META, true );
		$pages = array();
		foreach ( get_pages( array( 'number' => 200 ) ) as $page ) {
			$pages[] = array( $page->ID, $page->post_title );
		}
		$data = array(
			'id'       => $post->ID,
			'part'     => is_array( $saved ) ? ShopGlut_Site_Parts::get( $post->ID ) : null,
			'blank'    => ShopGlut_Site_Parts::blank(),
			'types'    => ShopGlut_Site_Parts::types(),
			'elements' => ShopGlut_Site_Elements::all(),
			'groups'   => ShopGlut_Site_Elements::groups(),
			'look'     => ShopGlut_Site_Parts::look_keys(),
			'row'      => ShopGlut_Site_Parts::row_keys(),
			'rules'    => (object) ShopGlut_Site_Parts::rule_keys(),
			'places'   => ShopGlut_Site_Parts::places(),
			// Scripts sort the key 404 to the front.
			'order'    => array_map( 'strval', array_keys( ShopGlut_Site_Parts::places() ) ),
			'pages'    => $pages,
			'starters' => ShopGlut_Site_Starters::all(),
			'ajax'     => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'sghf_preview_' . $post->ID ),
			'preview'  => add_query_arg( array( 'sghf_preview' => $post->ID, '_wpnonce' => wp_create_nonce( 'sghf_preview_' . $post->ID ) ), home_url( '/' ) ),
			'menus'    => admin_url( 'nav-menus.php' ),
			'pro'      => (bool) apply_filters( 'shopglut_site_pro', false ),
			'break'    => (int) $this->module->opt( 'breakpoint', 1000 ),
			'i18n'     => self::texts(),
		);
		wp_add_inline_script( 'sg-site-builder', 'window.sghfBuilder=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	private static function texts() {
		return array(
			'start'     => __( 'What do you want to build?', 'shopglut' ),
			'design'    => __( 'Start from a design', 'shopglut' ),
			'empty'     => __( 'Start empty', 'shopglut' ),
			'inPro'     => __( 'In Pro', 'shopglut' ),
			'layout'    => __( 'Layout', 'shopglut' ),
			'look'      => __( 'Look', 'shopglut' ),
			'where'     => __( 'Where it shows', 'shopglut' ),
			'computer'  => __( 'Computer', 'shopglut' ),
			'phone'     => __( 'Phone', 'shopglut' ),
			'preview'   => __( 'Preview', 'shopglut' ),
			'loading'   => __( 'Loading the preview…', 'shopglut' ),
			'failed'    => __( 'The preview could not be loaded. Your changes are still here.', 'shopglut' ),
			'row'       => __( 'Row', 'shopglut' ),
			'addRow'    => __( 'Add a row', 'shopglut' ),
			'column'    => __( 'Column', 'shopglut' ),
			'columns'   => __( 'Columns', 'shopglut' ),
			'add'       => __( 'Add', 'shopglut' ),
			'addTitle'  => __( 'Add an element', 'shopglut' ),
			'close'     => __( 'Close', 'shopglut' ),
			'settings'  => __( 'Settings', 'shopglut' ),
			'up'        => __( 'Move up', 'shopglut' ),
			'down'      => __( 'Move down', 'shopglut' ),
			'back'      => __( 'Move to the start', 'shopglut' ),
			'forth'     => __( 'Move to the end', 'shopglut' ),
			'copy'      => __( 'Copy', 'shopglut' ),
			'remove'    => __( 'Remove', 'shopglut' ),
			'pick'      => __( 'Choose a row or an element to change it.', 'shopglut' ),
			'hide'      => __( 'Hide', 'shopglut' ),
			'never'     => __( 'Never', 'shopglut' ),
			'onPhone'   => __( 'On phones', 'shopglut' ),
			'onDesktop' => __( 'On computers', 'shopglut' ),
			'onlyPhone' => __( 'Phones only', 'shopglut' ),
			'onlyPc'    => __( 'Computers only', 'shopglut' ),
			'choose'    => __( 'Choose', 'shopglut' ),
			'clear'     => __( 'Clear', 'shopglut' ),
			'show'      => __( 'Show on', 'shopglut' ),
			'notOn'     => __( 'But not on', 'shopglut' ),
			'pagesIn'   => __( 'Show on these pages and products (IDs)', 'shopglut' ),
			'pagesOut'  => __( 'But not on these (IDs)', 'shopglut' ),
			'addPage'   => __( 'Add a page…', 'shopglut' ),
			'users'     => __( 'Visitors', 'shopglut' ),
			'usersAll'  => __( 'Everyone', 'shopglut' ),
			'usersIn'   => __( 'Logged-in customers', 'shopglut' ),
			'usersOut'  => __( 'People who are not logged in', 'shopglut' ),
			'whereHint' => __( 'When several fit a page, the one with the most exact place shows: a page by its ID, then a kind of page, then the whole site.', 'shopglut' ),
			'menus'     => __( 'Edit menus and mega menus', 'shopglut' ),
			'code'      => __( 'Show this one anywhere with', 'shopglut' ),
			'undo'      => __( 'Undo', 'shopglut' ),
			'gone'      => __( 'Removed.', 'shopglut' ),
			'nothing'   => __( 'Nothing here yet. Add a row.', 'shopglut' ),
			'auto'      => __( 'Theme color', 'shopglut' ),
		);
	}

	/* ---------------------------------------------------------------------
	 * List
	 * ------------------------------------------------------------------- */

	public function columns( $columns ) {
		return array( 'cb' => $columns['cb'], 'title' => $columns['title'], 'sg_type' => __( 'Kind', 'shopglut' ), 'sg_where' => __( 'Shows on', 'shopglut' ), 'date' => $columns['date'] );
	}

	public function column( $column, $post_id ) {
		if ( ! in_array( $column, array( 'sg_type', 'sg_where' ), true ) ) {
			return;
		}
		$data = ShopGlut_Site_Parts::get( $post_id );
		if ( 'sg_type' === $column ) {
			echo esc_html( ShopGlut_Site_Parts::types()[ $data['type'] ] ?? '' );
			return;
		}
		$names = array_intersect_key( ShopGlut_Site_Parts::places(), array_flip( $data['in'] ) );
		if ( $data['in_ids'] ) {
			/* translators: %s: IDs. */
			$names[] = sprintf( __( 'pages %s', 'shopglut' ), $data['in_ids'] );
		}
		echo $names ? esc_html( implode( ', ', $names ) ) : '—';
	}

	public function row_actions( $actions, $post ) {
		if ( ShopGlut_Site_Parts::POST_TYPE === $post->post_type && current_user_can( 'edit_post', $post->ID ) ) {
			unset( $actions['inline hide-if-no-js'] );
			$actions['sghf_export'] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sghf_export&post=' . $post->ID ), 'sghf_export' ) ) . '">' . esc_html__( 'Export', 'shopglut' ) . '</a>';
		}
		return $actions;
	}

	private static function can() {
		$type = get_post_type_object( ShopGlut_Site_Parts::POST_TYPE );
		return $type && current_user_can( $type->cap->edit_others_posts );
	}

	public function tools() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-' . ShopGlut_Site_Parts::POST_TYPE !== $screen->id || ! self::can() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses a message.
		$done = isset( $_GET['sghf_done'] ) ? sanitize_key( $_GET['sghf_done'] ) : '';
		if ( $done ) {
			echo '<div class="notice notice-' . ( 'ok' === $done ? 'success' : 'error' ) . '"><p>' . ( 'ok' === $done ? esc_html__( 'Imported as a draft. Look at it and publish it.', 'shopglut' ) : esc_html__( 'This file is not an export of a header or footer.', 'shopglut' ) ) . '</p></div>';
		}
		echo '<details class="sghf-tools"><summary>' . esc_html__( 'Import a header or footer', 'shopglut' ) . '</summary><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sghf_import">';
		wp_nonce_field( 'sghf_import' );
		echo '<label for="sghf-file">' . esc_html__( 'File from "Export"', 'shopglut' ) . '</label> <input type="file" id="sghf-file" name="file" accept=".json" required> <button class="button">' . esc_html__( 'Import', 'shopglut' ) . '</button></form></details>';
	}

	public function export() {
		check_admin_referer( 'sghf_export' );
		$post = get_post( isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0 );
		if ( ! $post || ShopGlut_Site_Parts::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) {
			wp_die( esc_html__( 'You cannot export this.', 'shopglut' ) );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( 'shopglut-' . ( $post->post_name ? $post->post_name : $post->ID ) ) . '.json"' );
		echo wp_json_encode( array( 'shopglut' => 'site-part', 'title' => $post->post_title, 'data' => ShopGlut_Site_Parts::get( $post->ID ) ), JSON_PRETTY_PRINT );
		exit;
	}

	public function import() {
		check_admin_referer( 'sghf_import' );
		if ( ! self::can() ) {
			wp_die( esc_html__( 'You cannot import this.', 'shopglut' ) );
		}
		$path = isset( $_FILES['file']['tmp_name'] ) ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a path PHP made, checked on the next line.
		$file = $path && is_uploaded_file( $path ) && filesize( $path ) < MB_IN_BYTES ? json_decode( (string) file_get_contents( $path ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- an uploaded file on this server.
		$ok   = is_array( $file ) && 'site-part' === ( $file['shopglut'] ?? '' ) && is_array( $file['data'] ?? null );
		if ( $ok ) {
			$title = is_string( $file['title'] ?? null ) ? sanitize_text_field( $file['title'] ) : '';
			$id    = wp_insert_post( array( 'post_type' => ShopGlut_Site_Parts::POST_TYPE, 'post_status' => 'draft', 'post_title' => wp_slash( $title ) ) );
			update_post_meta( $id, ShopGlut_Site_Parts::META, wp_slash( ShopGlut_Site_Parts::clean( $file['data'] ) ) );
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . ShopGlut_Site_Parts::POST_TYPE . '&sghf_done=' . ( $ok ? 'ok' : 'no' ) ) );
		exit;
	}
}
