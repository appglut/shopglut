<?php
/**
 * Custom Fields: the group editor and the tools of the groups list (starters, import, export).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_Builder class.
 */
class ShopGlut_Field_Builder {

	/** @var ShopGlut_Module_Custom_Fields */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		$type         = ShopGlut_Field_Groups::POST_TYPE;
		add_action( 'add_meta_boxes_' . $type, array( $this, 'box' ) );
		add_action( 'save_post_' . $type, array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'enter_title_here', array( $this, 'title_hint' ), 10, 2 );
		add_filter( 'manage_' . $type . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 11, 2 );
		add_filter( 'bulk_actions-edit-' . $type, array( $this, 'bulk' ) );
		add_filter( 'handle_bulk_actions-edit-' . $type, array( $this, 'bulk_export' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'tools' ) );
		add_filter( 'post_updated_messages', array( $this, 'messages' ) );
		add_action( 'wp_ajax_sgcf_preview', array( $this, 'preview' ) );
		foreach ( array( 'export', 'import', 'copy', 'starter' ) as $action ) {
			add_action( 'admin_post_sgcf_' . $action, array( $this, $action ) );
		}
		ShopGlut_Product_Rules::duplicable( $type, ShopGlut_Field_Groups::META );
	}

	/** Whether the current user may manage groups. */
	public static function can() {
		$type = get_post_type_object( ShopGlut_Field_Groups::POST_TYPE );
		return $type && current_user_can( $type->cap->edit_others_posts );
	}

	/** "Field group saved" instead of WordPress's "Post updated". */
	public function messages( $messages ) {
		$saved = __( 'Field group saved.', 'shopglut' );
		$draft = __( 'Draft saved. Publish the group to use it.', 'shopglut' );
		$messages[ ShopGlut_Field_Groups::POST_TYPE ] = array( 0 => '', 1 => $saved, 4 => $saved, 6 => $saved, 7 => $saved, 8 => $draft, 9 => $draft, 10 => $draft );
		return $messages;
	}

	public function title_hint( $text, $post ) {
		return ShopGlut_Field_Groups::POST_TYPE === $post->post_type ? __( 'Name of this group, for example: Specifications', 'shopglut' ) : $text;
	}

	/* ---------------------------------------------------------------------
	 * Editor
	 * ------------------------------------------------------------------- */

	public function box( $post ) {
		add_meta_box( 'sgcf_builder', __( 'Field group', 'shopglut' ), array( $this, 'builder' ), $post->post_type, 'normal', 'high' );
	}

	public function builder( $post ) {
		wp_nonce_field( 'sgcf_group', 'sgcf_group_nonce' );
		echo '<input type="hidden" name="sgcf_data" id="sgcf-data" value=""><div id="sgcf-builder" data-slug="' . esc_attr( $post->post_name ) . '" data-id="' . (int) $post->ID . '"><p>' . esc_html__( 'The editor needs JavaScript.', 'shopglut' ) . '</p></div>';
	}

	public function save( $post_id ) {
		if ( ! isset( $_POST['sgcf_group_nonce'], $_POST['sgcf_data'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sgcf_group_nonce'] ), 'sgcf_group' ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$data = json_decode( (string) wp_unslash( $_POST['sgcf_data'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() sanitizes every value.
		// Empty when the script did not run: the saved group stays.
		if ( is_array( $data ) ) {
			update_post_meta( $post_id, ShopGlut_Field_Groups::META, wp_slash( ShopGlut_Field_Groups::clean( $data ) ) );
			ShopGlut_Field_Groups::flush();
		}
	}

	public function assets() {
		$screen = get_current_screen();
		if ( ! $screen || ShopGlut_Field_Groups::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'sg-fields-builder', $this->module->url . 'assets/builder.css', array(), SHOPGLUT_VERSION );
		if ( 'post' !== $screen->base ) {
			return;
		}
		$this->module->display->register_assets();
		wp_enqueue_style( 'sg-fields' );
		wp_enqueue_script( 'sg-fields-builder', $this->module->url . 'assets/builder.js', array( 'jquery', 'jquery-ui-sortable' ), SHOPGLUT_VERSION, true );
		$types = array();
		foreach ( ShopGlut_Field_Types::all() as $id => $type ) {
			$types[ $id ] = array( 'label' => $type['label'], 'section' => $type['section'], 'settings' => $type['settings'], 'layout' => ShopGlut_Field_Types::is_layout( $id ) );
		}
		$icons = array();
		foreach ( ShopGlut_Field_Types::icons() as $id => $icon ) {
			$icons[ $id ] = $icon[0];
		}
		$looks = array();
		foreach ( ShopGlut_Field_Display::looks() as $id => $look ) {
			$looks[ $id ] = $look[0];
		}
		$others = array();
		$own    = get_the_ID();
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( $group['id'] !== $own ) {
				$others[ $group['id'] ] = $group['name'];
			}
		}
		$data = array(
			'ajax'       => admin_url( 'admin-ajax.php' ),
			'search'     => wp_create_nonce( 'sgcf_search' ),
			'nonce'      => wp_create_nonce( 'sgcf_preview' ),
			'group'      => ShopGlut_Field_Groups::from_post( get_post() ),
			'types'      => $types,
			'proTypes'   => ShopGlut_Field_Types::pro_types(),
			'sections'   => ShopGlut_Field_Types::sections(),
			'common'     => ShopGlut_Field_Types::common(),
			'icons'      => $icons,
			'kinds'      => ShopGlut_Field_Groups::kinds(),
			'proKinds'   => ShopGlut_Field_Groups::pro_kinds(),
			'places'     => ShopGlut_Field_Groups::places(),
			'params'     => ShopGlut_Field_Groups::rule_params(),
			'postTypes'  => ShopGlut_Field_Groups::post_types(),
			'taxonomies' => ShopGlut_Field_Groups::taxonomies(),
			/** Options pages of ShopGlut Pro: slug => name. */
			'pages'      => (object) apply_filters( 'shopglut_field_options_pages', array() ),
			'looks'      => $looks,
			'proLooks'   => ShopGlut_Field_Display::pro_looks(),
			'roles'      => array_map( 'translate_user_role', wp_list_pluck( wp_roles()->roles, 'name' ) ),
			'groups'     => (object) $others,
			'i18n'       => self::texts(),
		);
		wp_add_inline_script( 'sg-fields-builder', 'window.sgcfBuilder=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/** Texts of the editor. */
	private static function texts() {
		return array(
			'fields'     => __( 'Fields', 'shopglut' ),
			'where'      => __( 'Where to fill them in', 'shopglut' ),
			'site'       => __( 'On the site', 'shopglut' ),
			'add'        => __( 'Add field', 'shopglut' ),
			'empty'      => __( 'No fields yet. Add the first one, for example "Material".', 'shopglut' ),
			'choose'     => __( 'Choose a field type', 'shopglut' ),
			'close'      => __( 'Close', 'shopglut' ),
			'edit'       => __( 'Edit', 'shopglut' ),
			'copy'       => __( 'Duplicate', 'shopglut' ),
			'remove'     => __( 'Remove', 'shopglut' ),
			'removeAsk'  => __( 'Click again to remove', 'shopglut' ),
			'up'         => __( 'Move up', 'shopglut' ),
			'down'       => __( 'Move down', 'shopglut' ),
			'label'      => __( 'Label', 'shopglut' ),
			'name'       => __( 'Name', 'shopglut' ),
			'nameHelp'   => __( 'The key values are saved under. If you change it, values saved before stay under the old name.', 'shopglut' ),
			'type'       => __( 'Type', 'shopglut' ),
			'more'       => __( 'More settings', 'shopglut' ),
			'noLabel'    => __( '(no label)', 'shopglut' ),
			'cond'       => __( 'Show this field only when', 'shopglut' ),
			'condAdd'    => __( 'Add a condition', 'shopglut' ),
			'and'        => __( 'and', 'shopglut' ),
			'or'         => __( 'or', 'shopglut' ),
			'orAdd'      => __( 'Add "or"', 'shopglut' ),
			'condNone'   => __( 'Conditions need another field in this group.', 'shopglut' ),
			'ops'        => array( '==' => __( 'is', 'shopglut' ), '!=' => __( 'is not', 'shopglut' ), 'contains' => __( 'contains', 'shopglut' ), '>' => __( 'is more than', 'shopglut' ), '<' => __( 'is less than', 'shopglut' ), 'filled' => __( 'is filled in', 'shopglut' ), 'empty' => __( 'is empty', 'shopglut' ) ),
			'ruleOps'    => array( 'is' => __( 'is one of', 'shopglut' ), 'not' => __( 'is none of', 'shopglut' ), '>' => __( 'is more than', 'shopglut' ), '<' => __( 'is less than', 'shopglut' ) ),
			'on'         => __( 'These fields belong to', 'shopglut' ),
			'postTypes'  => __( 'Post types', 'shopglut' ),
			'taxonomies' => __( 'Lists of categories, tags or brands', 'shopglut' ),
			'pages'      => __( 'Options pages', 'shopglut' ),
			'noPages'    => __( 'There are no options pages yet. Add them in ShopGlut › All Modules › Custom Fields › Settings › Pro.', 'shopglut' ),
			'rules'      => __( 'Only for some of them', 'shopglut' ),
			'rulesNone'  => __( 'No rules: the group is on all of them.', 'shopglut' ),
			'ruleAdd'    => __( 'Add a rule', 'shopglut' ),
			'box'        => __( 'Place of the box', 'shopglut' ),
			'boxes'      => array( 'normal' => __( 'Main column', 'shopglut' ), 'side' => __( 'Side column', 'shopglut' ) ),
			'intro'      => __( 'Text above the fields', 'shopglut' ),
			'place'      => __( 'Place on the page', 'shopglut' ),
			'look'       => __( 'Look', 'shopglut' ),
			'title'      => __( 'Heading above the fields', 'shopglut' ),
			'titleHelp'  => __( 'Empty: no heading. In a tab this is the name of the tab; empty uses the name of the group.', 'shopglut' ),
			'card'       => __( 'Also show on product cards in the shop', 'shopglut' ),
			'cardLook'   => __( 'Look on cards', 'shopglut' ),
			'rest'       => __( 'Include in the REST API', 'shopglut' ),
			'account'    => __( 'Customers can fill these in under My Account', 'shopglut' ),
			'emails'     => __( 'Show in the customer\'s order emails', 'shopglut' ),
			'preview'    => __( 'Preview with sample values', 'shopglut' ),
			'previewNo'  => __( 'Add a field to see the preview.', 'shopglut' ),
			'code'       => __( 'Shortcodes', 'shopglut' ),
			'codeHelp'   => __( 'Themes can use do_action( \'shopglut_custom_fields\' ) and shopglut_get_field( \'name\' ).', 'shopglut' ),
			'search'     => __( 'Type to search…', 'shopglut' ),
			'none'       => __( 'Nothing found.', 'shopglut' ),
			'pro'        => __( 'Pro', 'shopglut' ),
			'layout'     => __( 'Layout', 'shopglut' ),
			'layoutAdd'  => __( 'Add layout', 'shopglut' ),
			'lost'       => __( 'This type needs ShopGlut Pro. The field and its values are kept.', 'shopglut' ),
			'leave'      => __( 'Unsaved changes', 'shopglut' ),
		);
	}

	/** The group on the site, with made-up values. */
	public function preview() {
		check_ajax_referer( 'sgcf_preview', 'nonce' );
		if ( ! self::can() ) {
			wp_send_json_error( null, 403 );
		}
		$raw   = json_decode( (string) wp_unslash( $_POST['data'] ?? '' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() sanitizes every value.
		$group = array( 'id' => 0, 'name' => '', 'slug' => '' ) + ShopGlut_Field_Groups::clean( $raw );
		/** This filter is documented in class-groups.php */
		$group['fields'] = (array) apply_filters( 'shopglut_field_group_fields', $group['fields'], $group, ShopGlut_Field_Groups::all() );
		$values          = array();
		foreach ( $group['fields'] as $i => $field ) {
			$values[ $field['id'] ] = ShopGlut_Field_Types::is_layout( $field['type'] ) ? '' : ShopGlut_Field_Types::sample( $field );
			unset( $group['fields'][ $i ]['conditions'] );
		}
		wp_send_json_success( $this->module->display->draw( $group, $values ) );
	}

	/* ---------------------------------------------------------------------
	 * List
	 * ------------------------------------------------------------------- */

	public function columns( $columns ) {
		return array_slice( $columns, 0, 2, true ) + array( 'sgcf_n' => __( 'Fields', 'shopglut' ), 'sgcf_on' => __( 'Belongs to', 'shopglut' ), 'sgcf_place' => __( 'On the site', 'shopglut' ), 'sgcf_code' => __( 'Shortcode', 'shopglut' ) ) + array_slice( $columns, 2, null, true );
	}

	public function column( $column, $post_id ) {
		if ( 0 !== strpos( $column, 'sgcf_' ) ) {
			return;
		}
		$group = ShopGlut_Field_Groups::from_post( get_post( $post_id ) );
		if ( 'sgcf_n' === $column ) {
			echo (int) count( $group['fields'] );
		} elseif ( 'sgcf_on' === $column ) {
			$kinds = ShopGlut_Field_Groups::kinds() + ShopGlut_Field_Groups::pro_kinds();
			$names = array_intersect_key( ShopGlut_Field_Groups::post_types() + ShopGlut_Field_Groups::taxonomies(), array_flip( $group['on_types'] ) );
			echo esc_html( $names ? implode( ', ', $names ) : ( $kinds[ $group['on'] ] ?? '' ) );
			echo $group['rules'] ? '<br><small>' . esc_html__( 'with rules', 'shopglut' ) . '</small>' : '';
		} elseif ( 'sgcf_place' === $column ) {
			echo esc_html( ShopGlut_Field_Groups::places()[ $group['on'] ][ $group['place'] ] ?? '—' );
		} else {
			echo '<code>[shopglut_custom_fields group="' . esc_html( $group['slug'] ? $group['slug'] : $post_id ) . '"]</code>';
		}
	}

	public function row_actions( $actions, $post ) {
		if ( ShopGlut_Field_Groups::POST_TYPE === $post->post_type && self::can() ) {
			unset( $actions['inline hide-if-no-js'] );
			$actions['sgcf_export'] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sgcf_export&group=' . $post->ID ), 'sgcf_tools' ) ) . '">' . esc_html__( 'Export', 'shopglut' ) . '</a>';
		}
		return $actions;
	}

	public function bulk( $actions ) {
		return $actions + array( 'sgcf_export' => __( 'Export as JSON', 'shopglut' ) );
	}

	public function bulk_export( $url, $action, $ids ) {
		if ( 'sgcf_export' === $action && self::can() ) {
			self::download( $ids );
		}
		return $url;
	}

	/** Starters, import and copy, above the list. */
	public function tools() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-' . ShopGlut_Field_Groups::POST_TYPE !== $screen->id || ! self::can() ) {
			return;
		}
		$key    = 'sgcf_result_' . get_current_user_id();
		$result = get_transient( $key );
		if ( is_array( $result ) ) {
			delete_transient( $key );
			echo '<div class="notice notice-' . esc_attr( $result[0] ) . ' is-dismissible"><p>' . implode( '<br>', array_map( 'esc_html', $result[1] ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by array_map.
		}
		$form = static function ( $action, $inside, $extra = '' ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . $extra . '><input type="hidden" name="action" value="sgcf_' . esc_attr( $action ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a fixed attribute.
			wp_nonce_field( 'sgcf_tools' );
			echo $inside . '</form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built.
		};
		$any = array_sum( (array) wp_count_posts( ShopGlut_Field_Groups::POST_TYPE ) );
		echo '<details class="sgcf-tools"' . ( $any ? '' : ' open' ) . '><summary>' . esc_html__( 'Ready groups, import and export', 'shopglut' ) . '</summary><div class="sgcf-tools-grid">';
		foreach ( require $this->module->dir . 'includes/starters.php' as $id => $starter ) {
			$form( 'starter', '<h3>' . esc_html( $starter['name'] ) . '</h3><p>' . esc_html( $starter['about'] ) . '</p><button class="button" name="starter" value="' . esc_attr( $id ) . '">' . esc_html__( 'Use this group', 'shopglut' ) . '</button>' );
		}
		$form( 'import', '<h3>' . esc_html__( 'Import a file', 'shopglut' ) . '</h3><p>' . esc_html__( 'JSON from ShopGlut, Advanced Custom Fields or Secure Custom Fields.', 'shopglut' ) . '</p><input type="file" name="file" accept=".json,application/json" required aria-label="' . esc_attr__( 'JSON file', 'shopglut' ) . '"> <button class="button">' . esc_html__( 'Import', 'shopglut' ) . '</button>', ' enctype="multipart/form-data"' );
		foreach ( ShopGlut_Field_Import::found() as $id => $found ) {
			/* translators: 1: number, 2: plugin name. */
			$form( 'copy', '<h3>' . esc_html( $found[0] ) . '</h3><p>' . esc_html( sprintf( _n( '%d group on this site. The copy is a draft and reads the values you already saved.', '%d groups on this site. The copies are drafts and read the values you already saved.', $found[1], 'shopglut' ), $found[1] ) ) . '</p><button class="button" name="from" value="' . esc_attr( $id ) . '">' . esc_html__( 'Copy the groups', 'shopglut' ) . '</button>' );
		}
		echo '</div></details>';
	}

	/** Check a tools request. */
	private static function check() {
		check_admin_referer( 'sgcf_tools' );
		if ( ! self::can() ) {
			wp_die( esc_html__( 'You cannot manage field groups.', 'shopglut' ), '', array( 'response' => 403 ) );
		}
	}

	private static function back( $type, $lines ) {
		set_transient( 'sgcf_result_' . get_current_user_id(), array( $type, $lines ), 60 );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . ShopGlut_Field_Groups::POST_TYPE ) );
		exit;
	}

	private static function done( $result ) {
		if ( is_wp_error( $result ) ) {
			self::back( 'error', array( $result->get_error_message() ) );
		}
		/* translators: %d: number. */
		self::back( 'success', array_merge( array( sprintf( _n( '%d group was added as a draft. Check it, then publish it.', '%d groups were added as drafts. Check them, then publish them.', count( $result['made'] ), 'shopglut' ), count( $result['made'] ) ) ), $result['notes'] ) );
	}

	/** Send groups as a file. */
	private static function download( $ids ) {
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="shopglut-field-groups-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( ShopGlut_Field_Groups::export( array_map( 'absint', $ids ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}

	public function export() {
		self::check();
		self::download( array( isset( $_GET['group'] ) ? absint( $_GET['group'] ) : 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in check().
	}

	public function import() {
		self::check();
		$file = isset( $_FILES['file']['tmp_name'] ) ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification.Missing -- a path made by PHP, checked on the next line; nonce checked in check().
		if ( ! $file || ! is_uploaded_file( $file ) || filesize( $file ) > 2 * MB_IN_BYTES ) {
			self::back( 'error', array( __( 'Choose a JSON file of at most 2 MB.', 'shopglut' ) ) );
		}
		self::done( ShopGlut_Field_Import::json( (string) file_get_contents( $file ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- an uploaded file.
	}

	public function copy() {
		self::check();
		self::done( ShopGlut_Field_Import::run( isset( $_POST['from'] ) ? sanitize_key( wp_unslash( $_POST['from'] ) ) : '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in check().
	}

	public function starter() {
		self::check();
		$list = require $this->module->dir . 'includes/starters.php';
		$id   = isset( $_POST['starter'] ) ? sanitize_key( wp_unslash( $_POST['starter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in check().
		$new  = isset( $list[ $id ] ) ? ShopGlut_Field_Groups::insert( $list[ $id ]['name'], $list[ $id ]['data'], 'draft' ) : 0;
		wp_safe_redirect( $new ? admin_url( 'post.php?action=edit&post=' . $new ) : admin_url( 'edit.php?post_type=' . ShopGlut_Field_Groups::POST_TYPE ) );
		exit;
	}
}
