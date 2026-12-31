<?php
/**
 * Custom Fields admin: the field group editor in the Customize screen of a template, and import and export in the Settings.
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
		add_action( 'admin_init', array( $this, 'old_addresses' ), 1 );
		add_action( 'shopglut_admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_sgcf_preview', array( $this, 'preview' ) );
		add_action( 'wp_ajax_sgcf_import', array( $this, 'import' ) );
		add_action( 'admin_post_sgcf_export', array( $this, 'export' ) );
	}

	/** Bookmarks of the earlier list of groups and its editor lead to the templates. */
	public function old_addresses() {
		global $pagenow;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- compared and cast only.
		$type = isset( $_GET['post_type'] ) ? $_GET['post_type'] : ( 'post.php' === $pagenow && isset( $_GET['post'] ) && is_scalar( $_GET['post'] ) ? get_post_type( absint( $_GET['post'] ) ) : '' );
		// phpcs:enable
		if ( in_array( $pagenow, array( 'edit.php', 'post-new.php', 'post.php' ), true ) && ShopGlut_Field_Groups::POST_TYPE === $type && current_user_can( ShopGlut_Admin::cap( 'module:custom-fields' ) ) ) {
			wp_safe_redirect( ShopGlut_Admin::tab_url( 'custom-fields', 'templates' ) );
			exit;
		}
	}

	/* ---------------------------------------------------------------------
	 * Editor
	 * ------------------------------------------------------------------- */

	public function assets( $page ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- picks the scripts of the open screen; read only.
		$layout   = 'shopglut-layout' === $page && isset( $_GET['layout_id'] ) ? ShopGlut_Layouts::get( absint( $_GET['layout_id'] ) ) : null;
		$settings = 'shopglut-custom-fields' === $page && isset( $_GET['tab'] ) && 'settings' === $_GET['tab'];
		// phpcs:enable
		$dir = $this->module->dir . 'assets/';
		$url = $this->module->url . 'assets/';
		if ( $settings ) {
			wp_enqueue_script( 'sg-fields-import', $url . 'import.js', array( 'jquery' ), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'import.js' ), true );
			wp_localize_script( 'sg-fields-import', 'sgcfImport', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'sgcf_import' ), 'choose' => __( 'Choose a file first.', 'shopglut' ), 'working' => __( 'Importing…', 'shopglut' ), 'failed' => __( 'The import did not work.', 'shopglut' ) ) );
			return;
		}
		if ( ! $layout || ShopGlut_Field_Templates::MODULE !== $layout['module'] ) {
			return;
		}
		wp_enqueue_style( 'sg-fields-builder', $url . 'builder.css', array(), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'builder.css' ) );
		$this->module->display->register_assets();
		wp_enqueue_style( 'sg-fields' );
		wp_enqueue_script( 'sg-fields-builder', $url . 'builder.js', array( 'jquery', 'jquery-ui-sortable' ), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'builder.js' ), true );
		/** The field group editor is on this screen: add the styles of more looks. */
		do_action( 'shopglut_field_editor_assets' );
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
		$starters = array();
		foreach ( require $this->module->dir . 'includes/starters.php' as $starter ) {
			$starters[] = array( 'name' => $starter['name'], 'about' => $starter['about'], 'data' => ShopGlut_Field_Groups::clean( $starter['data'] ) );
		}
		$data = array(
			'ajax'       => admin_url( 'admin-ajax.php' ),
			'search'     => wp_create_nonce( 'sgcf_search' ),
			'nonce'      => wp_create_nonce( 'sgcf_preview' ),
			'groups'     => ShopGlut_Field_List::rows(),
			'fresh'      => ShopGlut_Field_Groups::clean( array() ),
			'starters'   => $starters,
			'export'     => html_entity_decode( wp_nonce_url( admin_url( 'admin-post.php?action=sgcf_export' ), 'sgcf_tools' ) ),
			'types'      => $types,
			'proTypes'   => (object) ShopGlut_Field_Types::pro_types(),
			'sections'   => ShopGlut_Field_Types::sections(),
			'common'     => ShopGlut_Field_Types::common(),
			'icons'      => $icons,
			'kinds'      => ShopGlut_Field_Groups::kinds(),
			'proKinds'   => (object) ShopGlut_Field_Groups::pro_kinds(),
			'places'     => ShopGlut_Field_Groups::places(),
			'params'     => ShopGlut_Field_Groups::rule_params(),
			'postTypes'  => ShopGlut_Field_Groups::post_types(),
			'taxonomies' => ShopGlut_Field_Groups::taxonomies(),
			/** Options pages of ShopGlut Pro: slug => name. */
			'pages'      => (object) apply_filters( 'shopglut_field_options_pages', array() ),
			'looks'      => $looks,
			'proLooks'   => (object) ShopGlut_Field_Display::pro_looks(),
			'roles'      => array_map( 'translate_user_role', wp_list_pluck( wp_roles()->roles, 'name' ) ),
			'i18n'       => self::texts(),
		);
		wp_add_inline_script( 'sg-fields-builder', 'window.sgcfBuilder=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/** Texts of the editor. */
	private static function texts() {
		return array(
			'fields'     => __( 'Fields', 'shopglut' ),
			'where'      => __( 'Belongs to', 'shopglut' ),
			'about'      => __( 'This list belongs to the store: every template shows the same groups. A field without a value shows sample text in the demo; the store shows nothing there.', 'shopglut' ),
			'noGroups'   => __( 'No groups yet. The demo shows a sample; add your first group to replace it.', 'shopglut' ),
			'groupAdd'   => __( 'Add a group', 'shopglut' ),
			'groupNew'   => __( 'New group', 'shopglut' ),
			'groupName'  => __( 'Name of the group', 'shopglut' ),
			'groupHelp'  => __( 'For you; shoppers see the heading set under On the site.', 'shopglut' ),
			'start'      => __( 'Or start from:', 'shopglut' ),
			'back'       => __( 'All groups', 'shopglut' ),
			'show'       => __( 'Show', 'shopglut' ),
			'hidden'     => __( 'Hidden', 'shopglut' ),
			'export'     => __( 'Export', 'shopglut' ),
			/* translators: %s: name of a group. */
			'copyOf'     => __( '%s (copy)', 'shopglut' ),
			'codeSave'   => __( 'The shortcode of the whole group is here after you save and open this page again.', 'shopglut' ),
			'specHelp'   => __( 'These fields become rows of the theme\'s own table, so the template does not change how they look. Choose another place to use the template.', 'shopglut' ),
			'asTemplate' => __( 'As the template', 'shopglut' ),
			'site'       => __( 'On the site', 'shopglut' ),
			'add'        => __( 'Add field', 'shopglut' ),
			'empty'      => __( 'No fields yet. Add the first one, for example "Material".', 'shopglut' ),
			'choose'     => __( 'Choose a field type', 'shopglut' ),
			'close'      => __( 'Close', 'shopglut' ),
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
			'preview'    => __( 'Sample (the demo page does not show these groups)', 'shopglut' ),
			'previewNo'  => __( 'Add a field to see the preview.', 'shopglut' ),
			'code'       => __( 'Shortcodes', 'shopglut' ),
			'codeHelp'   => __( 'Themes can use do_action( \'shopglut_custom_fields\' ) and shopglut_get_field( \'name\' ).', 'shopglut' ),
			'search'     => __( 'Type to search…', 'shopglut' ),
			'none'       => __( 'Nothing found.', 'shopglut' ),
			'pro'        => __( 'Pro', 'shopglut' ),
			'layout'     => __( 'Layout', 'shopglut' ),
			'layoutAdd'  => __( 'Add layout', 'shopglut' ),
			'lost'       => __( 'This type needs ShopGlut Pro. The field and its values are kept.', 'shopglut' ),
		);
	}

	/** The group on the site, with made-up values. */
	public function preview() {
		check_ajax_referer( 'sgcf_preview', 'nonce' );
		if ( ! ShopGlut_Field_List::can() ) {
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
	 * Import and export, in the module's Settings
	 * ------------------------------------------------------------------- */

	/** Buttons and a script, not forms: this is inside the settings form. */
	public static function panel() {
		$button = static function ( $attrs, $text ) {
			return '<button type="button" class="agf-btn agf-btn-secondary sgcf-import" ' . $attrs . '>' . esc_html( $text ) . '</button>';
		};
		echo '<p><a class="agf-btn agf-btn-secondary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sgcf_export' ), 'sgcf_tools' ) ) . '">' . esc_html__( 'Export your field groups', 'shopglut' ) . '</a></p>';
		echo '<p class="agf-desc">' . esc_html__( 'A JSON file with every group, for another store or as a backup. The values of products are not in it.', 'shopglut' ) . '</p>';
		echo '<p style="margin-top:20px"><label>' . esc_html__( 'JSON file from ShopGlut, Advanced Custom Fields or Secure Custom Fields', 'shopglut' ) . '<br><input type="file" id="sgcf-file" accept=".json,application/json"></label></p>';
		echo '<p>' . $button( 'data-from="file"', __( 'Import the file', 'shopglut' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built.
		foreach ( ShopGlut_Field_Import::found() as $id => $found ) {
			/* translators: 1: plugin name, 2: number. */
			$text = sprintf( _n( 'Copy %2$d group of %1$s', 'Copy %2$d groups of %1$s', $found[1], 'shopglut' ), $found[0], $found[1] );
			echo '<p>' . $button( 'data-from="' . esc_attr( $id ) . '"', $text ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built.
		}
		echo '<p id="sgcf-import-note" role="status"></p>';
		echo '<p class="agf-desc">' . esc_html__( 'Imported groups are hidden until you show them: Templates, Customize, Field groups. Copies read the values the other plugin already saved.', 'shopglut' ) . '</p>';
	}

	/** Send one group, or all, as a file. */
	public function export() {
		check_admin_referer( 'sgcf_tools' );
		if ( ! ShopGlut_Field_List::can() ) {
			wp_die( esc_html__( 'You cannot manage field groups.', 'shopglut' ), '', array( 'response' => 403 ) );
		}
		$one = isset( $_GET['group'] ) ? absint( $_GET['group'] ) : 0;
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="shopglut-field-groups-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( ShopGlut_Field_Groups::export( $one ? array( $one ) : array_map( 'intval', array_column( ShopGlut_Field_List::rows(), 'key' ) ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/** AJAX: groups from a file or from another plugin on this site. */
	public function import() {
		check_ajax_referer( 'sgcf_import', 'nonce' );
		if ( ! ShopGlut_Field_List::can() ) {
			wp_send_json_error( array( 'message' => __( 'You cannot manage field groups.', 'shopglut' ) ), 403 );
		}
		$from = isset( $_POST['from'] ) ? sanitize_key( wp_unslash( $_POST['from'] ) ) : '';
		if ( 'file' === $from ) {
			$file = isset( $_FILES['file']['tmp_name'] ) ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a path made by PHP, checked on the next line.
			if ( ! $file || ! is_uploaded_file( $file ) || filesize( $file ) > 2 * MB_IN_BYTES ) {
				wp_send_json_error( array( 'message' => __( 'Choose a JSON file of at most 2 MB.', 'shopglut' ) ) );
			}
			$result = ShopGlut_Field_Import::json( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- an uploaded file.
		} else {
			$result = ShopGlut_Field_Import::run( $from );
		}
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		if ( ! $result['made'] ) {
			wp_send_json_error( array( 'message' => __( 'No field groups were found.', 'shopglut' ) ) );
		}
		/* translators: %d: number. */
		$text = sprintf( _n( '%d group was added, hidden.', '%d groups were added, hidden.', count( $result['made'] ), 'shopglut' ), count( $result['made'] ) );
		wp_send_json_success( array( 'message' => implode( "\n", array_merge( array( $text ), $result['notes'] ) ) ) );
	}
}
