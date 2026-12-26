<?php
/**
 * Header, Footer & Mega Menu: the Menus tab, WordPress's own menu editor with the settings of each item.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Site_Menus_Screen class.
 */
class ShopGlut_Site_Menus_Screen {

	/** @var ShopGlut_Module_Header_Footer */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		// Block themes hide WordPress's menu editor; headers built here need it.
		add_theme_support( 'menus' );
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'wp_nav_menu_item_custom_fields', array( $this, 'fields' ), 10, 3 );
		add_action( 'wp_update_nav_menu_item', array( $this, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function menu() {
		ShopGlut_Admin::add_list( 'header-footer', __( 'Menus', 'shopglut' ), 'edit_theme_options', 'nav-menus.php' );
	}

	public function assets( $hook ) {
		if ( 'nav-menus.php' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_media();
		wp_enqueue_style( 'sg-site-admin', $this->module->url . 'assets/builder.css', array(), SHOPGLUT_VERSION );
		wp_enqueue_script( 'sg-site-menus', $this->module->url . 'assets/menus.js', array( 'jquery' ), SHOPGLUT_VERSION, true );
		wp_add_inline_script( 'sg-site-menus', 'window.sghfMenus=' . wp_json_encode( array( 'pick' => __( 'Choose a picture', 'shopglut' ) ), JSON_HEX_TAG ) . ';', 'before' );
	}

	public function fields( $id, $item, $depth ) {
		$set  = ShopGlut_Site_Menu::item( (int) $id );
		echo '<fieldset class="sghf-item-set description-wide" data-depth="' . (int) $depth . '"><legend>' . esc_html__( 'ShopGlut header', 'shopglut' ) . '</legend>';
		foreach ( ShopGlut_Site_Menu::keys() as $key => $one ) {
			$name  = 'sghf_item[' . (int) $id . '][' . $key . ']';
			$field = 'sghf-' . $key . '-' . (int) $id;
			$value = (string) $set[ $key ];
			echo '<p class="sghf-set" data-key="' . esc_attr( $key ) . '"' . ( empty( $one['top'] ) ? '' : ' data-top="1"' ) . ( empty( $one['mega'] ) ? '' : ' data-mega="' . esc_attr( $one['mega'] ) . '"' ) . '><label for="' . esc_attr( $field ) . '">' . esc_html( $one['label'] ) . '</label>';
			if ( ! empty( $one['terms'] ) ) {
				wp_dropdown_categories( array( 'taxonomy' => $one['terms'], 'name' => $name, 'id' => $field, 'selected' => (int) $value, 'hierarchical' => true, 'show_option_none' => '—', 'option_none_value' => '0', 'hide_empty' => false ) );
			} elseif ( 'choice' === $one['kind'] ) {
				echo '<select id="' . esc_attr( $field ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $one['options'] as $option => $label ) {
					echo '<option value="' . esc_attr( $option ) . '"' . selected( $value, (string) $option, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
			} elseif ( 'html' === $one['kind'] || 'lines' === $one['kind'] ) {
				echo '<textarea id="' . esc_attr( $field ) . '" name="' . esc_attr( $name ) . '" rows="3">' . esc_textarea( $value ) . '</textarea>';
			} else {
				$type = 'number' === $one['kind'] ? 'number' : 'text';
				echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $field ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( 'color' === $one['kind'] ? ' placeholder="#e11d48" maxlength="9"' : '' ) . '>';
				if ( ! empty( $one['media'] ) ) {
					echo '<button type="button" class="button sghf-media">' . esc_html__( 'Choose', 'shopglut' ) . '</button>';
				}
			}
			echo '</p>';
		}
		echo '</fieldset>';
	}

	public function save( $menu_id, $item_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WordPress checked the nonce of its menu screen before this hook.
		if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['sghf_item'][ $item_id ] ) || ! is_array( $_POST['sghf_item'][ $item_id ] ) ) {
			return;
		}
		$set = ShopGlut_Site_Menu::clean( wp_unslash( $_POST['sghf_item'][ $item_id ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() sanitizes every value.
		// phpcs:enable
		update_post_meta( $item_id, ShopGlut_Site_Menu::META, wp_slash( $set ) );
	}
}
