<?php
/**
 * Product Tabs admin: scripts of the Customize screen and the Settings, and old addresses of the tabs.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Tabs_Admin class.
 */
class ShopGlut_Product_Tabs_Admin {

	public function __construct() {
		add_action( 'admin_init', array( $this, 'old_addresses' ), 1 );
		add_action( 'shopglut_admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/** Bookmarks of the earlier list, tab editor and order page lead to the templates. */
	public function old_addresses() {
		global $pagenow;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- compared and cast only.
		$type = isset( $_GET['post_type'] ) ? $_GET['post_type'] : ( 'post.php' === $pagenow && isset( $_GET['post'] ) && is_scalar( $_GET['post'] ) ? get_post_type( absint( $_GET['post'] ) ) : '' );
		$list = in_array( $pagenow, array( 'edit.php', 'post-new.php', 'post.php' ), true ) && ShopGlut_Module_Product_Tabs::POST_TYPE === $type;
		$page = isset( $_GET['page'] ) ? $_GET['page'] : '';
		$tool = 'sg-tab-order' === $page || ( 'shopglut-product-tabs' === $page && isset( $_GET['tab'] ) && 'tab-order' === $_GET['tab'] );
		// phpcs:enable
		if ( ( $list || $tool ) && current_user_can( ShopGlut_Admin::cap( 'module:product-tabs' ) ) ) {
			wp_safe_redirect( ShopGlut_Admin::tab_url( 'product-tabs', 'templates' ) );
			exit;
		}
	}

	/** Ready-made tabs offered under the list: name => HTML. */
	private static function starters() {
		$rows = array( array( 'S', '86-91', '71-76' ), array( 'M', '91-97', '76-81' ), array( 'L', '97-104', '81-89' ) );
		$html = '<table><thead><tr><th>' . esc_html__( 'Size', 'shopglut' ) . '</th><th>' . esc_html__( 'Chest (cm)', 'shopglut' ) . '</th><th>' . esc_html__( 'Waist (cm)', 'shopglut' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$html .= '<tr><td>' . implode( '</td><td>', $row ) . '</td></tr>';
		}
		$list = array( array( 'title' => __( 'Size table', 'shopglut' ), 'content' => $html . '</tbody></table>' ) );
		/**
		 * Ready-made tabs of the Customize screen.
		 *
		 * @param array[] $list List of title and content (HTML).
		 */
		return array_values( (array) apply_filters( 'shopglut_product_tab_starters', $list ) );
	}

	public function assets( $page ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- picks the scripts of the open screen; read only.
		$layout = 'shopglut-layout' === $page && isset( $_GET['layout_id'] ) ? ShopGlut_Layouts::get( absint( $_GET['layout_id'] ) ) : null;
		$editor = $layout && 'product-tabs' === $layout['module'];
		if ( ! $editor && ! ( 'shopglut-product-tabs' === $page && isset( $_GET['tab'] ) && 'settings' === $_GET['tab'] ) ) {
			return;
		}
		// phpcs:enable
		$dir = dirname( __DIR__ ) . '/assets/';
		$url = plugins_url( 'assets/', __DIR__ );
		wp_enqueue_script( 'sg-product-tabs-editor', $url . 'editor.js', array( 'jquery' ), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'editor.js' ), true );
		wp_enqueue_style( 'sg-product-tabs-editor', $url . 'editor.css', array(), SHOPGLUT_VERSION . '.' . filemtime( $dir . 'editor.css' ) );
		wp_localize_script(
			'sg-product-tabs-editor',
			'sgTabsEditor',
			array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'starters' => $editor ? self::starters() : array(),
				'i18n'     => array(
					'ready'     => __( 'Or start from:', 'shopglut' ),
					'standard'  => __( 'WooCommerce', 'shopglut' ),
					'plugin'    => __( 'Other plugin or module', 'shopglut' ),
					'hidden'    => __( 'Hidden', 'shopglut' ),
					'shortcode' => __( 'Show this content elsewhere with', 'shopglut' ),
					'choose'    => __( 'Choose a file first.', 'shopglut' ),
					'working'   => __( 'Importing…', 'shopglut' ),
					'failed'    => __( 'The file could not be imported.', 'shopglut' ),
				),
			)
		);
	}
}
