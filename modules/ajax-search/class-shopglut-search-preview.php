<?php
/**
 * Live preview beside the Design settings of Ajax Search: a page of the shop with only the search box in it, so
 * the active theme styles it, and the parts for it made from the settings on screen, saved or not.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Search_Preview class.
 */
class ShopGlut_Search_Preview {

	const ACTION = 'sg_search_preview';

	/** @var ShopGlut_Module_Ajax_Search */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'template_redirect', array( $this, 'page' ), -10 );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'parts' ) );
		add_action( 'shopglut_admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	private static function allowed() {
		return current_user_can( ShopGlut_Admin::cap( 'module:ajax-search' ) );
	}

	public function enqueue( $page ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads the address.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '';
		if ( 'shopglut-ajax-search' !== $page || ! in_array( $tab, array( '', 'settings' ), true ) || ! self::allowed() ) {
			return;
		}
		$url = $this->module->url . 'assets/';
		wp_enqueue_style( 'sg-search-preview', $url . 'preview.css', array(), (string) filemtime( __DIR__ . '/assets/preview.css' ) );
		wp_enqueue_script( 'sg-search-preview', $url . 'preview.js', array(), (string) filemtime( __DIR__ . '/assets/preview.js' ), true );
		wp_localize_script(
			'sg-search-preview',
			'sgSearchPreview',
			array(
				'page'   => esc_url_raw( add_query_arg( array( self::ACTION => 1, '_wpnonce' => wp_create_nonce( self::ACTION ) ), home_url( '/' ) ) ),
				'ajax'   => admin_url( 'admin-ajax.php' ),
				'action' => self::ACTION,
				'nonce'  => wp_create_nonce( self::ACTION ),
				'option' => ShopGlut_Panels::module_option( 'ajax-search' ),
				'title'  => __( 'Preview', 'shopglut' ),
				'text'   => __( 'Shows your changes in the active theme before you save.', 'shopglut' ),
				'failed' => __( 'The preview could not be updated.', 'shopglut' ),
				'retry'  => __( 'Try again', 'shopglut' ),
				'views'  => array(
					'box'   => __( 'Search box', 'shopglut' ),
					'popup' => __( 'Popup', 'shopglut' ),
					'theme' => __( 'Small theme box', 'shopglut' ),
				),
			)
		);
	}

	/** The page in the frame. */
	public function page() {
		if ( empty( $_GET[ self::ACTION ] ) ) {
			return;
		}
		if ( ! self::allowed() || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), self::ACTION ) ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'shopglut' ), 403 );
		}
		nocache_headers();
		add_filter( 'show_admin_bar', '__return_false', 999 );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		add_action( 'wp_enqueue_scripts', array( $this->module, 'assets' ) );
		$version = (string) filemtime( __DIR__ . '/assets/preview-page.js' );
		wp_register_script( 'sg-search-preview-page', $this->module->url . 'assets/preview-page.js', array( 'sg-search' ), $version, true );
		wp_localize_script( 'sg-search-preview-page', 'sgSearchPreviewPage', array( 'admin' => self::origin( admin_url() ) ) );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
<style>
html,body{min-height:0!important;height:auto!important;margin:0!important;padding:0!important}
html{overflow:hidden!important}body{overflow:visible!important}
body::before,body::after{display:none!important}
#sgsp{padding:16px}
#sgsp-page{display:none;padding:24px;opacity:.5}
#sgsp-page i{display:block;height:14px;margin:0 0 14px;border-radius:4px;background:currentColor;opacity:.25}
#sgsp-page i:first-child{height:120px}#sgsp-page i:last-child{width:60%}
.is-popup #sgsp-page{display:block}.is-popup #sgsp{padding:0}
.is-theme #sgsp form{width:220px;margin:0}.is-theme #sgsp input{width:100%;box-sizing:border-box}
:where(.is-theme #sgsp input){height:42px;padding:0 12px;border:1px solid rgba(0,0,0,.25);font:inherit}
</style>
</head>
<body <?php body_class(); ?>>
<div id="sgsp-page" aria-hidden="true"><?php echo str_repeat( '<i></i>', 24 ); ?></div>
<div id="sgsp"></div>
		<?php
		// Not wp_footer(): popups, carts and other extras of the shop do not belong here.
		wp_scripts()->do_items( array( 'sg-search', 'sg-search-preview-page' ) );
		?>
</body>
</html>
		<?php
		exit;
	}

	private static function origin( $url ) {
		$p = wp_parse_url( $url );
		return $p['scheme'] . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	}

	/** Form, styles, texts and results for the settings on screen. */
	public function parts() {
		check_ajax_referer( self::ACTION, 'nonce' );
		if ( ! self::allowed() ) {
			wp_send_json_error( null, 403 );
		}
		$option = ShopGlut_Panels::module_option( 'ajax-search' );
		$panel  = AppGlut::container( $option );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_fields() cleans each one as saving does.
		$posted = isset( $_POST[ $option ] ) ? (array) wp_unslash( $_POST[ $option ] ) : array();
		$draft  = $panel && $posted ? AppGlut::sanitize_fields( $panel->fields(), $posted, $panel->get_values() ) : array();
		// The sample search is neither remembered nor counted.
		$draft = array( 'cache' => 0, 'log' => 0, 'min_chars' => 1 ) + $draft;
		add_filter(
			'shopglut_module_setting',
			static function ( $value, $module, $key ) use ( $draft ) {
				return 'ajax-search' === $module && array_key_exists( $key, $draft ) ? $draft[ $key ] : $value;
			},
			999,
			3
		);
		$word = $this->word();
		$data = $this->module->search( $word );
		if ( ! $data['products'] ) {
			$word             = __( 'Sample', 'shopglut' );
			$data['products'] = $this->samples();
		}
		wp_send_json_success(
			array(
				'form'   => $this->module->form(),
				'bar'    => $this->module->form( array( 'layout' => 'bar' ) ),
				'css'    => 'html:root{' . $this->module->style_root() . '}',
				'script' => $this->module->script_data(),
				'word'   => $word,
				'data'   => $data,
				'width'  => max( 0, (int) $this->module->opt( 'max_width', 0 ) ),
				'min'    => max( 200, min( 800, (int) $this->module->opt( 'results_min', 340 ) ) ),
			)
		);
	}

	/** Start of a word most product names share, so the preview has several results, with pictures if there are any. */
	private function word() {
		$count = array();
		foreach ( wc_get_products( array( 'status' => 'publish', 'visibility' => 'search', 'limit' => 60, 'orderby' => 'date', 'order' => 'DESC' ) ) as $product ) {
			$words = preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $product->get_name() ), -1, PREG_SPLIT_NO_EMPTY );
			foreach ( array_unique( $words ) as $word ) {
				if ( mb_strlen( $word ) > 3 ) {
					$count[ $word ] = ( $count[ $word ] ?? 0 ) + ( $product->get_image_id() ? 10 : 1 );
				}
			}
		}
		arsort( $count );
		return (string) key( $count );
	}

	/** Results for a shop that has no products yet. */
	private function samples() {
		$rows = array();
		foreach ( array( 1 => 25, 2 => 40, 3 => 15 ) as $n => $price ) {
			$rows[] = array(
				'id'     => 0,
				/* translators: %d: number. */
				'name'   => sprintf( __( 'Sample product %d', 'shopglut' ), $n ),
				'url'    => '#',
				'price'  => $this->module->opt( 'show_price', 1 ) ? html_entity_decode( wp_strip_all_tags( wc_price( $price ) ), ENT_QUOTES, 'UTF-8' ) : '',
				'image'  => $this->module->opt( 'show_image', 1 ) ? wc_placeholder_img_src( 'thumbnail' ) : '',
				'badges' => 1 === $n && $this->module->opt( 'show_sale', 1 ) ? array( __( 'Sale', 'shopglut' ) ) : array(),
				'cart'   => (bool) $this->module->opt( 'add_to_cart', 0 ),
			);
		}
		return $rows;
	}
}
