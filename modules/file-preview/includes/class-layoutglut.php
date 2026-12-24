<?php
/**
 * File Preview together with our stand-alone LayoutGlut plugin (free on WordPress.org).
 *
 * The built-in viewer needs no other plugin. A store that wants LayoutGlut's own page designs and tools can
 * install it from the settings of this module. While it is active it draws all previews: on the theme's own
 * pages by itself, and in the places of ShopGlut's page designs, theme cards and Quick View through the module.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * The bridge to LayoutGlut.
 */
class ShopGlut_File_Preview_LayoutGlut {

	const PLUGIN = 'layoutglut/layoutglut.php';

	/** Whether LayoutGlut is active and has the parts used here. */
	public static function active() {
		return defined( 'LAYOUTGLUT_VERSION' ) && class_exists( 'LayoutGlut_Frontend' ) && class_exists( 'LayoutGlut_Files' );
	}

	/** Hooks, only while LayoutGlut is active. */
	public static function boot() {
		add_action( 'admin_init', array( __CLASS__, 'move_files' ) );
		add_action( 'wp', array( __CLASS__, 'hold_hooks' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ), 5 );
		add_action( 'layoutglut_enqueue_viewer', array( __CLASS__, 'colors' ) );
	}

	/**
	 * LayoutGlut was just switched on: move the files now, so the shop shows them without a gap.
	 *
	 * @param string $plugin Plugin file.
	 */
	public static function activated( $plugin ) {
		if ( self::PLUGIN === $plugin ) {
			self::move_files();
		}
	}

	/**
	 * Files added in this module move to LayoutGlut's fields, so there is one set of files. The module reads
	 * those fields too: nothing is lost when LayoutGlut is switched off again.
	 */
	public static function move_files() {
		global $wpdb;
		$keys = array(
			ShopGlut_File_Preview_Files::META         => ShopGlut_File_Preview_Files::OLD_META,
			ShopGlut_File_Preview_Files::META_DISPLAY => ShopGlut_File_Preview_Files::OLD_META_DISPLAY,
		);
		foreach ( $keys as $from => $to ) {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s LIMIT 200", $from ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a short list of products, only while LayoutGlut is active.
			foreach ( array_map( 'intval', $ids ) as $id ) {
				$value = get_post_meta( $id, $from, true );
				if ( $value && is_array( $value ) ) {
					update_post_meta( $id, $to, wp_slash( $value ) );
					if ( get_post_meta( $id, $to, true ) !== $value ) {
						continue; // Not stored: keep ours.
					}
				} else {
					delete_post_meta( $id, $to );
				}
				delete_post_meta( $id, $from );
			}
		}
	}

	/** Page designs show the files in their own places, so LayoutGlut's own hooks, also its full page design, stay silent there. */
	public static function hold_hooks() {
		foreach ( array(
			array( 'woocommerce_after_shop_loop_item', 'LayoutGlut_Frontend', 'print_card_button_once', 15 ),
			array( 'woocommerce_after_shop_loop_item_title', 'LayoutGlut_Frontend', 'print_card_button', 4 ),
			array( 'woocommerce_shop_loop_item_title', 'LayoutGlut_Frontend', 'print_card_button', 5 ),
			array( 'woocommerce_before_single_product_summary', 'LayoutGlut_Frontend', 'replace_gallery', 19 ),
			array( 'woocommerce_before_single_product', 'LayoutGlut_Page', 'takeover', 1 ),
		) as $hook ) {
			$callback = array( $hook[1], $hook[2] );
			if ( remove_action( $hook[0], $callback, $hook[3] ) ) {
				add_action(
					$hook[0],
					static function () use ( $callback ) {
						if ( ! ShopGlut_Slots::held( 'file-preview' ) ) {
							call_user_func( $callback );
						}
					},
					$hook[3]
				);
			}
		}
	}

	/**
	 * Whether a product shows its files, by LayoutGlut's settings. It has no choice for a theme's home page
	 * and Quick View: they follow its switch for product cards.
	 *
	 * @param int    $id    Product ID.
	 * @param string $where product | shop.
	 * @param string $list  Product list of a card.
	 * @return bool
	 */
	public static function shows( $id, $where, $list ) {
		if ( 'shop' === $where && in_array( $list, array( 'home', 'quick_view' ), true ) ) {
			$own = LayoutGlut_Files::display( $id )['shop'];
			return 'show' === $own || ( 'hide' !== $own && LayoutGlut_Settings::get( 'shop_enabled' ) );
		}
		return LayoutGlut_Frontend::shows( $id, $where );
	}

	/** Themes and page designs reset plain buttons; LayoutGlut's keep their look. Loads before LayoutGlut's own styles. */
	public static function styles() {
		$file = 'modules/file-preview/assets/layoutglut.css';
		wp_enqueue_style( 'shopglut-layoutglut', SHOPGLUT_URL . $file, array(), (string) filemtime( SHOPGLUT_PATH . $file ) );
	}

	/** The theme's or page design's color, unless the owner picked one in LayoutGlut. */
	public static function colors() {
		$picked = class_exists( 'LayoutGlut_Settings' ) ? strtolower( (string) LayoutGlut_Settings::get( 'accent_color' ) ) : '';
		if ( $picked && '#4f46e5' !== $picked ) {
			return;
		}
		$theme = ShopGlut_Theme::package_data( get_template() );
		$color = sanitize_hex_color( (string) ( $theme['style']['accent'] ?? '' ) );
		wp_add_inline_style( 'layoutglut-viewer', '.layoutglut,.lg-modal{--lg-accent:var(--acc,' . ( $color ? $color : '#4f46e5' ) . ')}' );
	}

	/**
	 * What the settings screen says about LayoutGlut: install, activate, or open its settings.
	 *
	 * @return string HTML.
	 */
	public static function notice() {
		if ( ! is_admin() || ! function_exists( 'wp_nonce_url' ) ) {
			return '';
		}
		if ( defined( 'LAYOUTGLUT_VERSION' ) ) {
			return esc_html__( 'The LayoutGlut plugin is active and shows your files, with the looks and buttons chosen in its own settings. From this screen only "Show the files" is used, for page designs. Deactivate LayoutGlut to use the built-in viewer again: your files stay.', 'shopglut' )
				. self::link( admin_url( 'admin.php?page=layoutglut-settings' ), __( 'Open LayoutGlut settings', 'shopglut' ) );
		}
		if ( file_exists( WP_PLUGIN_DIR . '/' . self::PLUGIN ) ) {
			return current_user_can( 'activate_plugin', self::PLUGIN )
				? esc_html__( 'LayoutGlut is installed but not active. Activate it to let it show your files, with its own page designs and tools. The files you added here move with it.', 'shopglut' )
					. self::link( wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( self::PLUGIN ) ), 'activate-plugin_' . self::PLUGIN ), __( 'Activate LayoutGlut', 'shopglut' ) )
				: '';
		}
		return current_user_can( 'install_plugins' )
			? esc_html__( 'The built-in viewer works without another plugin. For full product page designs, a page builder and export tools, you can also install our free LayoutGlut plugin from WordPress.org. The files you added here move with it.', 'shopglut' )
				. self::link( wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=layoutglut' ), 'install-plugin_layoutglut' ), __( 'Install LayoutGlut', 'shopglut' ) )
				. self::link( 'https://wordpress.org/plugins/layoutglut/', __( 'About LayoutGlut', 'shopglut' ) )
			: '';
	}

	private static function link( $url, $text ) {
		return ' <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a>';
	}
}
