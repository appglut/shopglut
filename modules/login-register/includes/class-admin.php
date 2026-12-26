<?php
/**
 * Login & Register: the tabs "Form fields" and "Locked sign-ins", and own fields on the user's profile.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Login_Admin class.
 */
class ShopGlut_Login_Admin {

	/** @var ShopGlut_Module_Login_Register */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_sglr_fields', array( $this, 'save' ) );
		add_action( 'admin_post_sglr_unlock', array( $this, 'unlock' ) );
		add_action( 'show_user_profile', array( $this, 'profile' ) );
		add_action( 'edit_user_profile', array( $this, 'profile' ) );
		add_action( 'personal_options_update', array( $this, 'save_profile' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_profile' ) );
	}

	public function menu() {
		ShopGlut_Admin::add_page( 'login-register', __( 'Form fields', 'shopglut' ), 'manage_woocommerce', 'sg-login-fields', array( $this, 'fields_page' ) );
		if ( $this->module->opt( 'limit', 1 ) ) {
			ShopGlut_Admin::add_page( 'login-register', __( 'Locked sign-ins', 'shopglut' ), 'manage_woocommerce', 'sg-login-locks', array( $this, 'locks_page' ) );
		}
	}

	private static function page() {
		return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks styles.
	}

	public function assets() {
		if ( 'sg-login-fields' !== self::page() ) {
			return;
		}
		$this->module->forms->register_assets();
		wp_enqueue_style( 'sg-login' );
		wp_enqueue_style( 'sg-login-admin', $this->module->url . 'assets/admin.css', array(), SHOPGLUT_VERSION );
		wp_enqueue_script( 'sg-login-admin', $this->module->url . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), SHOPGLUT_VERSION, true );
		do_action( 'shopglut_login_admin_enqueue' );
	}

	public function fields_page() {
		$designs = ShopGlut_Module_Login_Register::designs();
		$design  = $this->module->opt( 'design', 'clean' );
		echo '<div class="wrap"><h1>' . esc_html__( 'Fields of the registration form', 'shopglut' ) . '</h1>';
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows a message.
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Fields saved.', 'shopglut' ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'Tick the fields new customers fill in, rename them and drag them into order. The same fields show in the popup, on My Account and in shortcodes.', 'shopglut' ) . '</p><div class="sglra">';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sglra-form"><input type="hidden" name="action" value="sglr_fields">';
		wp_nonce_field( 'sglr_fields' );
		echo '<ul class="sglra-list" id="sglra-list">';
		$i = 0;
		foreach ( ShopGlut_Login_Fields::all() as $field ) {
			$this->row( $field, $i++ );
		}
		echo '</ul><template id="sglra-new">';
		$this->row( array( 'id' => '', 'own' => 1, 'on' => 1, 'label' => '', 'type' => 'text', 'required' => 0, 'width' => 'full', 'hint' => '', 'options' => '' ), '__i__' );
		echo '</template><p class="sglra-actions"><button type="button" class="button" id="sglra-add">' . esc_html__( 'Add your own field', 'shopglut' ) . '</button> <button type="submit" class="button button-primary">' . esc_html__( 'Save fields', 'shopglut' ) . '</button></p></form>';
		/* translators: %s: name of the design. */
		echo '<div class="sglra-preview"><h2>' . esc_html__( 'Preview of the saved form', 'shopglut' ) . '</h2><p class="description">' . esc_html( sprintf( __( 'Design: %s. Change it under Settings. Your theme gives it its own font.', 'shopglut' ), $designs[ $design ] ?? reset( $designs ) ) ) . '</p><div inert>';
		echo $this->module->forms->html( array( 'form' => 'register' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		echo '</div></div></div></div>';
	}

	private function row( $field, $i ) {
		$name  = 'fields[' . $i . ']';
		$types = ShopGlut_Login_Fields::types();
		$fixed = 'email' === $field['id'];
		$must  = in_array( $field['id'], array( 'email', 'username', 'password', 'password2' ), true );
		echo '<li class="sglra-row' . ( $field['on'] ? ' is-on' : '' ) . '"><span class="sglra-drag dashicons dashicons-menu" aria-hidden="true"></span>';
		echo '<input type="hidden" name="' . esc_attr( $name ) . '[id]" value="' . esc_attr( $field['id'] ) . '">';
		echo '<label class="sglra-on"><input type="checkbox" name="' . esc_attr( $name ) . '[on]" value="1"' . checked( ! empty( $field['on'] ), true, false ) . ( $fixed ? ' disabled' : '' ) . '><span class="screen-reader-text">' . esc_html__( 'Show this field', 'shopglut' ) . '</span></label>';
		echo '<input type="text" class="sglra-label" name="' . esc_attr( $name ) . '[label]" value="' . esc_attr( $field['label'] ) . '" aria-label="' . esc_attr__( 'Label', 'shopglut' ) . '" placeholder="' . esc_attr__( 'Label', 'shopglut' ) . '">';
		if ( $field['own'] ) {
			echo '<select name="' . esc_attr( $name ) . '[type]" class="sglra-type" aria-label="' . esc_attr__( 'Type', 'shopglut' ) . '">';
			foreach ( $types as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '"' . selected( $field['type'], $key, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		}
		echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[required]" value="1"' . checked( ! empty( $field['required'] ), true, false ) . ( $must ? ' disabled' : '' ) . '> ' . esc_html__( 'Required', 'shopglut' ) . '</label>';
		echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[width]" value="half"' . checked( $field['width'], 'half', false ) . '> ' . esc_html__( 'Half width', 'shopglut' ) . '</label>';
		echo '<details><summary>' . esc_html__( 'More', 'shopglut' ) . '</summary><div class="sglra-more"><label>' . esc_html__( 'Example inside the field', 'shopglut' ) . ' <input type="text" name="' . esc_attr( $name ) . '[hint]" value="' . esc_attr( $field['hint'] ?? '' ) . '"></label>';
		if ( $field['own'] ) {
			echo '<label class="sglra-options">' . esc_html__( 'Choices, one per line', 'shopglut' ) . ' <textarea rows="3" name="' . esc_attr( $name ) . '[options]">' . esc_textarea( $field['options'] ?? '' ) . '</textarea></label>';
		}
		if ( 'checkbox' === $field['type'] || $field['own'] ) {
			echo '<p class="description">' . esc_html__( 'In a tick box, {terms} and {privacy} become links to those pages.', 'shopglut' ) . '</p>';
		}
		/** More settings of one field. */
		do_action( 'shopglut_login_field_row', $field, $name );
		if ( $field['own'] ) {
			echo '<button type="button" class="button-link sglra-remove">' . esc_html__( 'Remove this field', 'shopglut' ) . '</button>';
		}
		echo '</div></details></li>';
	}

	public function save() {
		check_admin_referer( 'sglr_fields' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You cannot change this form.', 'shopglut' ) );
		}
		$rows = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() sanitizes every value.
		update_option( ShopGlut_Login_Fields::OPTION, ShopGlut_Login_Fields::clean( $rows ), false );
		wp_safe_redirect( admin_url( 'admin.php?page=sg-login-fields&saved=1' ) );
		exit;
	}

	public function locks_page() {
		$locks = ShopGlut_Login_Guard::locks();
		echo '<div class="wrap"><h1>' . esc_html__( 'Locked sign-ins', 'shopglut' ) . '</h1><p>' . esc_html__( 'After too many wrong passwords a sign-in is closed for a while. Open it here for a customer who asks for help.', 'shopglut' ) . '</p>';
		if ( ! $locks ) {
			echo '<p><strong>' . esc_html__( 'Nothing is locked now.', 'shopglut' ) . '</strong></p></div>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Typed name or email', 'shopglut' ) . '</th><th>' . esc_html__( 'IP address', 'shopglut' ) . '</th><th>' . esc_html__( 'Opens again', 'shopglut' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $locks as $key => $lock ) {
			/* translators: %s: time, like "12 minutes". */
			echo '<tr><td>' . esc_html( $lock['login'] ? $lock['login'] : __( 'Everyone at this address', 'shopglut' ) ) . '</td><td>' . esc_html( $lock['ip'] ) . '</td><td>' . esc_html( sprintf( __( 'in %s', 'shopglut' ), human_time_diff( time(), $lock['until'] ) ) ) . '</td><td><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sglr_unlock&key=' . $key ), 'sglr_unlock' ) ) . '">' . esc_html__( 'Open now', 'shopglut' ) . '</a></td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public function unlock() {
		check_admin_referer( 'sglr_unlock' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You cannot do this.', 'shopglut' ) );
		}
		ShopGlut_Login_Guard::unlock( isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '' );
		wp_safe_redirect( admin_url( 'admin.php?page=sg-login-locks' ) );
		exit;
	}

	/** Answers to the owner's own fields on the user's profile. */
	public function profile( $user ) {
		$own     = array_filter( ShopGlut_Login_Fields::all(), static function ( $field ) {
			return ! empty( $field['own'] );
		} );
		$waiting = get_user_meta( $user->ID, ShopGlut_Login_Auth::WAITING, true ) && current_user_can( 'edit_users' );
		if ( ! $own && ! $waiting ) {
			return;
		}
		echo '<h2>' . esc_html__( 'From the registration form', 'shopglut' ) . '</h2><table class="form-table" role="presentation">';
		wp_nonce_field( 'sglr_profile', 'sglr_profile_nonce' );
		foreach ( $own as $id => $field ) {
			$value = get_user_meta( $user->ID, ShopGlut_Login_Fields::PREFIX . $id, true );
			$name  = 'sglr_profile[' . $id . ']';
			echo '<tr><th><label for="sglr-' . esc_attr( $id ) . '">' . esc_html( wp_strip_all_tags( ShopGlut_Login_Fields::label( $field ) ) ) . '</label></th><td>';
			if ( 'checkbox' === $field['type'] ) {
				echo '<input type="checkbox" id="sglr-' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $value, true, false ) . '>';
			} elseif ( in_array( $field['type'], array( 'textarea', 'checks' ), true ) ) {
				echo '<textarea id="sglr-' . esc_attr( $id ) . '" rows="3" class="regular-text" name="' . esc_attr( $name ) . '">' . esc_textarea( is_array( $value ) ? implode( "\n", $value ) : $value ) . '</textarea>';
			} else {
				echo '<input type="text" id="sglr-' . esc_attr( $id ) . '" class="regular-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( is_scalar( $value ) ? $value : '' ) . '">';
			}
			echo '</td></tr>';
		}
		if ( $waiting ) {
			echo '<tr><th>' . esc_html__( 'Email address', 'shopglut' ) . '</th><td><label><input type="checkbox" name="sglr_confirm" value="1"> ' . esc_html__( 'Not confirmed yet. Tick to confirm it by hand, so this person can log in.', 'shopglut' ) . '</label></td></tr>';
		}
		echo '</table>';
	}

	public function save_profile( $user_id ) {
		if ( ! isset( $_POST['sglr_profile_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sglr_profile_nonce'] ), 'sglr_profile' ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		$posted = isset( $_POST['sglr_profile'] ) && is_array( $_POST['sglr_profile'] ) ? array_map( 'sanitize_textarea_field', wp_unslash( $_POST['sglr_profile'] ) ) : array();
		foreach ( ShopGlut_Login_Fields::all() as $id => $field ) {
			if ( empty( $field['own'] ) ) {
				continue;
			}
			$value = $posted[ $id ] ?? '';
			$value = 'checks' === $field['type'] ? array_values( array_filter( array_map( 'trim', explode( "\n", $value ) ), 'strlen' ) ) : $value;
			update_user_meta( $user_id, ShopGlut_Login_Fields::PREFIX . $id, wp_slash( $value ) );
		}
		if ( ! empty( $_POST['sglr_confirm'] ) && current_user_can( 'edit_users' ) ) {
			ShopGlut_Login_Auth::mark_confirmed( $user_id );
		}
	}
}
