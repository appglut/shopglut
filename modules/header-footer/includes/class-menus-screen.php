<?php
/**
 * Header, Footer & Mega Menu: the Menus tab, the header settings of each menu item.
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
		add_action( 'admin_post_sghf_menu_item', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function menu() {
		ShopGlut_Admin::add_tab( 'header-footer', __( 'Menus', 'shopglut' ), 'edit_theme_options', 'menus', array( $this, 'screen' ) );
	}

	public function assets() {
		if ( ! ShopGlut_Admin::is_tab( 'header-footer', 'menus' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'sg-site-admin', $this->module->url . 'assets/builder.css', array(), SHOPGLUT_VERSION );
		wp_enqueue_script( 'sg-site-menus', $this->module->url . 'assets/menus.js', array( 'jquery' ), SHOPGLUT_VERSION, true );
		wp_add_inline_script( 'sg-site-menus', 'window.sghfMenus=' . wp_json_encode( array( 'pick' => __( 'Choose a picture', 'shopglut' ) ), JSON_HEX_TAG ) . ';', 'before' );
	}

	/** Pick a menu, open an item, change its header settings. Each item saves by itself. */
	public function screen() {
		$menus = wp_get_nav_menus();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only chooses what is shown.
		$menu = isset( $_GET['menu'] ) ? absint( $_GET['menu'] ) : 0;
		$menu = $menu && is_nav_menu( $menu ) ? $menu : (int) ( $menus ? $menus[0]->term_id : 0 );
		$open = isset( $_GET['item'] ) ? absint( $_GET['item'] ) : 0;
		$done = isset( $_GET['saved'] );
		// phpcs:enable
		$edit = admin_url( 'nav-menus.php' . ( $menu ? '?action=edit&menu=' . $menu : '' ) );
		ShopGlut_Screen::open( __( 'Menus', 'shopglut' ), __( 'Header and mega menu settings of each menu item.', 'shopglut' ), ShopGlut_Screen::button( $edit, __( 'Add or arrange items', 'shopglut' ) ) );
		if ( $done ) {
			ShopGlut_Screen::note( __( 'Item saved.', 'shopglut' ) );
		}
		ShopGlut_Screen::card();
		if ( ! $menu ) {
			echo '<p class="sg-ui-nothing">' . esc_html__( 'No menu yet. Make one with "Add or arrange items".', 'shopglut' ) . '</p>';
			ShopGlut_Screen::close();
			return;
		}
		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="shopglut-header-footer"><input type="hidden" name="tab" value="menus"><div class="sg-ui-row"><label class="sg-ui-field"><span>' . esc_html__( 'Menu', 'shopglut' ) . '</span><select name="menu">';
		foreach ( $menus as $one ) {
			echo '<option value="' . (int) $one->term_id . '"' . selected( $menu, (int) $one->term_id, false ) . '>' . esc_html( $one->name ) . '</option>';
		}
		echo '</select></label> <button class="button">' . esc_html__( 'Show', 'shopglut' ) . '</button></div></form>';
		$depth = array();
		foreach ( (array) wp_get_nav_menu_items( $menu ) as $item ) {
			$deep               = $item->menu_item_parent ? ( $depth[ (int) $item->menu_item_parent ] ?? 0 ) + 1 : 0;
			$depth[ $item->ID ] = $deep;
			echo '<details class="sghf-item" id="sghf-item-' . (int) $item->ID . '" data-depth="' . (int) $deep . '" style="margin-left:' . (int) min( $deep, 4 ) * 24 . 'px"' . ( $open === (int) $item->ID ? ' open' : '' ) . '><summary>' . esc_html( wp_strip_all_tags( $item->title ) ) . '</summary>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sghf_menu_item"><input type="hidden" name="menu" value="' . (int) $menu . '"><input type="hidden" name="item" value="' . (int) $item->ID . '">';
			wp_nonce_field( 'sghf_menu_item_' . $item->ID );
			$this->fields( $item->ID );
			echo '<p><button class="button button-primary">' . esc_html__( 'Save item', 'shopglut' ) . '</button></p></form></details>';
		}
		ShopGlut_Screen::close();
	}

	private function fields( $id ) {
		$set = ShopGlut_Site_Menu::item( (int) $id );
		echo '<fieldset class="sghf-item-set"><legend class="screen-reader-text">' . esc_html__( 'Header settings', 'shopglut' ) . '</legend>';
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

	public function save() {
		$menu = isset( $_POST['menu'] ) ? absint( $_POST['menu'] ) : 0;
		$item = isset( $_POST['item'] ) ? absint( $_POST['item'] ) : 0;
		check_admin_referer( 'sghf_menu_item_' . $item );
		if ( ! current_user_can( 'edit_theme_options' ) || ! is_nav_menu_item( $item ) ) {
			wp_die( esc_html__( 'You cannot change this menu.', 'shopglut' ) );
		}
		if ( isset( $_POST['sghf_item'][ $item ] ) && is_array( $_POST['sghf_item'][ $item ] ) ) {
			$set = ShopGlut_Site_Menu::clean( wp_unslash( $_POST['sghf_item'][ $item ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() sanitizes every value.
			update_post_meta( $item, ShopGlut_Site_Menu::META, wp_slash( $set ) );
			// The notice WordPress gives when a menu is saved, so that cached menus are drawn again.
			do_action( 'wp_update_nav_menu', $menu );
		}
		wp_safe_redirect( ShopGlut_Admin::tab_url( 'header-footer', 'menus', array( 'menu' => $menu, 'item' => $item, 'saved' => 1 ) ) . '#sghf-item-' . $item );
		exit;
	}
}
