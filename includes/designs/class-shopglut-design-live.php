<?php
/**
 * Live preview in the layout editor of a product page design, and of the modules that name pages for it.
 *
 * The editor sends its unsaved settings here; they are kept as a draft of this user for a short time. The
 * demo beside the settings is a real product page (?shopglut_preview=ID&sg_live=1) drawn with that draft.
 * Nothing is saved to the layout, and only the person editing sees it.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Design_Live class.
 */
class ShopGlut_Design_Live {

	/** How long a draft is kept. */
	const KEEP = HOUR_IN_SECONDS;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_shopglut_live_draft', array( __CLASS__, 'save_draft' ) );
		add_action( 'shopglut_admin_enqueue_scripts', array( __CLASS__, 'editor_assets' ) );
		add_action( 'template_redirect', array( __CLASS__, 'frame' ), 1 );
	}

	/**
	 * Draft key of this user and a layout.
	 *
	 * @param int $id Layout ID.
	 * @return string
	 */
	private static function key( $id ) {
		return 'shopglut_live_' . get_current_user_id() . '_' . (int) $id;
	}

	/**
	 * Whether this request is the editor's demo.
	 *
	 * @return bool
	 */
	public static function is_frame() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only; the draft belongs to the current user.
		return ! empty( $_GET['sg_live'] ) && ! empty( $_GET['shopglut_preview'] ) && is_user_logged_in();
	}

	/**
	 * The layout with the editor's unsaved settings, on the demo only.
	 *
	 * @param array $layout Layout (the caller has checked that the user may preview it).
	 * @return array
	 */
	public static function with_draft( $layout ) {
		if ( ! self::is_frame() ) {
			return $layout;
		}
		$draft = get_transient( self::key( $layout['id'] ) );
		if ( is_array( $draft ) ) {
			$layout['settings'] = $draft;
		}
		return $layout;
	}

	/**
	 * Keep the editor's unsaved settings.
	 *
	 * @return void
	 */
	public static function save_draft() {
		$unique = isset( $_POST['unique'] ) ? sanitize_key( wp_unslash( $_POST['unique'] ) ) : '';
		check_ajax_referer( 'appglut_' . $unique, 'nonce' );
		$id     = preg_match( '/^shopglut_layout_(\d+)$/', $unique, $m ) ? (int) $m[1] : 0;
		$layout = $id ? ShopGlut_Layouts::get( $id ) : null;
		$panel  = $layout ? ShopGlut_Panels::layout_panel( $id ) : null;
		if ( ! $panel || ! current_user_can( ShopGlut_Admin::cap( 'module:' . $layout['module'] ) ) ) {
			wp_send_json_error( null, 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is sanitized by its field below.
		$data = isset( $_POST['data'] ) ? json_decode( wp_unslash( $_POST['data'] ), true ) : null;
		// The form nests its fields under the panel's ID, as in the panel's own save.
		$data = isset( $data[ $unique ] ) ? $data[ $unique ] : null;
		if ( ! is_array( $data ) ) {
			wp_send_json_error( null, 400 );
		}
		$draft = AppGlut::sanitize_fields( $panel->fields(), $data, $panel->get_values() );
		// The same rules as saving: what the panel does not show stays as it is stored.
		foreach ( (array) $layout['settings'] as $key => $stored ) {
			if ( 'modules' === $key || ( 0 === strpos( (string) $key, 'sgm_' ) && empty( $draft[ $key ] ) && ! shopglut_module_enabled( substr( $key, 4 ) ) ) ) {
				$draft[ $key ] = $stored;
			}
		}
		set_transient( self::key( $id ), $draft, self::KEEP );
		wp_send_json_success();
	}

	/**
	 * The demo page: no toolbar, never cached, and links do not lead away from it.
	 *
	 * @return void
	 */
	public static function frame() {
		if ( ! self::is_frame() ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		show_admin_bar( false );
		remove_action( 'template_redirect', array( 'ShopGlut_Design_Router', 'remember_viewed' ), 30 );
		add_action( 'wp_footer', array( __CLASS__, 'guard' ), 99 );
	}

	/**
	 * Keep the demo on its page: ordinary links and form posts do nothing. Tabs, popups, swatches and the
	 * other buttons of the page still work.
	 *
	 * @return void
	 */
	public static function guard() {
		?>
		<script>
		(function () {
			document.addEventListener('click', function (e) {
				var a = e.target.closest('a[href]');
				/* a link that stays inside the demo, such as a chosen filter, works */
				if (a && a.getAttribute('href').charAt(0) !== '#' && !/[?&]sg_live=1/.test(a.href)) { e.preventDefault(); }
			}, true);
			document.addEventListener('submit', function (e) { e.preventDefault(); }, true);
		}());
		</script>
		<?php
	}

	/**
	 * Products the demo can show: a few of every type.
	 *
	 * @param array $layout Layout.
	 * @return array List of name and url.
	 */
	public static function products( $layout ) {
		$out = array();
		foreach ( array( 'variable', 'simple', 'grouped', 'external' ) as $type ) {
			$found = wc_get_products(
				array(
					'limit'  => 'simple' === $type || 'variable' === $type ? 15 : 4,
					'status' => 'publish',
					'type'   => $type,
				)
			);
			foreach ( $found as $product ) {
				$out[] = array(
					'name' => $product->get_name() . ' (' . $type . ')',
					'url'  => add_query_arg(
						array(
							'shopglut_preview' => (int) $layout['id'],
							'sg_live'          => 1,
						),
						$product->get_permalink()
					),
				);
			}
		}
		return $out;
	}

	/**
	 * The split editor of a product page design.
	 *
	 * @param string $page Admin page.
	 * @return void
	 */
	public static function editor_assets( $page ) {
		if ( 'shopglut-layout' !== $page ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- picks the editor's layout; read only.
		$layout = ShopGlut_Layouts::get( isset( $_GET['layout_id'] ) ? absint( $_GET['layout_id'] ) : 0 );
		if ( ! $layout || ! function_exists( 'wc_get_products' ) ) {
			return;
		}
		$product = ShopGlut_Design_Modules::is_product_design( $layout ) || 'product-tabs' === $layout['module'];
		/**
		 * Pages of the live demo beside a layout's options. Without any the editor shows the options only.
		 *
		 * @param array[] $pages  Pages: name, url. They are drawn with the unsaved options (see with_draft()).
		 * @param array   $layout Layout.
		 */
		$pages = (array) apply_filters( 'shopglut_live_editor_pages', $product ? self::products( $layout ) : array(), $layout );
		if ( ! $product && ! $pages ) {
			return;
		}
		$url = SHOPGLUT_URL . 'includes/designs/assets/';
		$dir = SHOPGLUT_PATH . 'includes/designs/assets/';
		wp_enqueue_style( 'shopglut-live-editor', $url . 'live-editor.css', array(), filemtime( $dir . 'live-editor.css' ) );
		wp_enqueue_script( 'shopglut-live-editor', $url . 'live-editor.js', array( 'jquery' ), filemtime( $dir . 'live-editor.js' ), true );
		wp_localize_script(
			'shopglut-live-editor',
			'shopglutLive',
			array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'products' => $pages,
				// The part of the page the demo opens at.
				'focus'    => (string) apply_filters( 'shopglut_live_editor_focus', 'product-tabs' === $layout['module'] ? '.woocommerce-tabs, .sgd-tabs' : '', $layout ),
				'i18n'     => array(
					'hide'     => __( 'Hide settings', 'shopglut' ),
					'show'     => __( 'Show settings', 'shopglut' ),
					'product'  => __( 'Demo product', 'shopglut' ),
					'desktop'  => __( 'Desktop', 'shopglut' ),
					'tablet'   => __( 'Tablet', 'shopglut' ),
					'phone'    => __( 'Phone', 'shopglut' ),
					'reload'   => __( 'Reload', 'shopglut' ),
					'save'     => __( 'Save Changes', 'shopglut' ),
					'updating' => __( 'Updating the demo…', 'shopglut' ),
					'unsaved'  => __( 'Demo shows unsaved changes', 'shopglut' ),
					'current'  => __( 'Demo is up to date', 'shopglut' ),
					'error'    => __( 'The demo could not be updated. Reload the editor and try again.', 'shopglut' ),
					'empty'    => __( 'Add a published product to see the demo.', 'shopglut' ),
					'title'    => __( 'Live demo of the product page', 'shopglut' ),
				),
			)
		);
	}
}
