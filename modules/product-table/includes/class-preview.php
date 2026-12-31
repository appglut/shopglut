<?php
/**
 * Demo of the Product Table templates: the table with the store's own products, for the Preview button and the live
 * demo beside the Customize screen. Search, filters, sorting and pages work there; nothing goes into the cart.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Table_Preview class.
 */
class ShopGlut_Product_Table_Preview {

	/** Address argument: the template to show. */
	const ARG = 'sg_table_demo';

	/** @var ShopGlut_Module_Product_Table */
	private $module;

	/** @var array|false|null Layout of this demo. False: not a demo. */
	private static $layout = null;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'template_redirect', array( $this, 'page' ), -10 );
		add_filter( 'shopglut_live_editor_pages', array( $this, 'live_pages' ), 10, 2 );
		add_filter( 'shopglut_live_editor_focus', array( $this, 'focus' ), 10, 2 );
	}

	/**
	 * The layout a shop manager is looking at: the one in the editor with its unsaved options, or a template as it
	 * comes. Null on every other page.
	 *
	 * @return array|null
	 */
	public static function layout() {
		if ( null === self::$layout ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read only, and only for shop managers.
			if ( empty( $_GET[ self::ARG ] ) && empty( $_GET['shopglut_preview'] ) ) {
				self::$layout = false;
				return null;
			}
			if ( ! did_action( 'init' ) ) {
				return null; // The visitor is not known yet.
			}
			self::$layout = false;
			$live         = class_exists( 'ShopGlut_Design_Live' ) && ShopGlut_Design_Live::is_frame();
			$template     = isset( $_GET[ self::ARG ] ) && is_string( $_GET[ self::ARG ] ) ? shopglut_sanitize_template( sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) ) ) : '';
			if ( ( $live || $template ) && current_user_can( ShopGlut_Admin::cap( 'module:product-table' ) ) ) {
				$row = $live ? ShopGlut_Layouts::get( absint( $_GET['shopglut_preview'] ) ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- is_frame() checked that it is set.
				$n   = ShopGlut_Product_Table_Templates::number( array( 'template' => $template ) );
				if ( $row && 'product-table' === $row['module'] ) {
					self::$layout = ShopGlut_Design_Live::with_draft( $row );
				} elseif ( ! $live && ShopGlut_Product_Table_Templates::available( $n ) ) {
					self::$layout = array( 'id' => 0, 'module' => 'product-table', 'template' => 'template' . $n, 'settings' => array() );
				}
			}
			// phpcs:enable
		}
		return self::$layout ? self::$layout : null;
	}

	/** Address of a template's demo. */
	public static function url( $template, $args = array() ) {
		return add_query_arg( array( self::ARG => $template ) + $args, home_url( '/' ) );
	}

	/**
	 * Pages of the live demo: the table alone, then the store pages it can be on.
	 *
	 * @param array[] $pages  Pages: name, url.
	 * @param array   $layout Layout.
	 * @return array[]
	 */
	public function live_pages( $pages, $layout ) {
		if ( 'product-table' !== $layout['module'] ) {
			return $pages;
		}
		$args = array( 'shopglut_preview' => (int) $layout['id'], 'sg_live' => 1 );
		$out  = array( array( 'name' => __( 'The table', 'shopglut' ), 'url' => self::url( $layout['template'], $args ) ) );
		$shop = wc_get_page_permalink( 'shop', '' );
		if ( $shop ) {
			$out[] = array( 'name' => __( 'Shop page (see Store pages)', 'shopglut' ), 'url' => add_query_arg( $args, $shop ) );
		}
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => 1 ) );
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				/* translators: %s: category name */
				$out[] = array( 'name' => sprintf( __( 'Category: %s', 'shopglut' ), $term->name ), 'url' => add_query_arg( $args, $link ) );
			}
		}
		foreach ( wc_get_products( array( 'type' => 'variable', 'status' => 'publish', 'limit' => 2 ) ) as $product ) {
			/* translators: %s: product name */
			$out[] = array( 'name' => sprintf( __( 'Variable product: %s', 'shopglut' ), $product->get_name() ), 'url' => add_query_arg( $args, $product->get_permalink() ) );
		}
		return $out;
	}

	/** The part of the page the demo opens at. */
	public function focus( $selector, $layout ) {
		return 'product-table' === $layout['module'] ? '.sg-ptable-form' : $selector;
	}

	/** The table of the demo page. */
	private function table() {
		// A shop manager may have none of the roles a table is for.
		$atts   = array( 'roles' => '' );
		$source = $this->module->atts( $atts )['source'];
		$note   = '';
		if ( in_array( $source, array( 'related', 'upsells', 'crosssells' ), true ) ) {
			$note = __( 'On a product page this table shows the products that belong to it. Here it shows all products.', 'shopglut' );
		} elseif ( '' !== $source && ! $this->module->rows( $this->module->atts( $atts ) ) ) {
			$note = __( 'No product fits the choice under Products now. Here the table shows all products.', 'shopglut' );
		}
		if ( $note ) {
			$atts['source'] = '';
		}
		return ( $note ? '<p class="sgpd-note">' . esc_html( $note ) . '</p>' : '' ) . $this->module->view->table( $this->module->atts( $atts ) );
	}

	/** The demo page. */
	public function page() {
		if ( empty( $_GET[ self::ARG ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
			return;
		}
		if ( ! self::layout() ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'shopglut' ), 403 );
		}
		nocache_headers();
		status_header( 200 );
		add_filter( 'show_admin_bar', '__return_false', 999 );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		// Drawn first, so its styles are in the head.
		add_action( 'wp_enqueue_scripts', function () {
			$this->html = $this->table();
		}, 99 );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
<style>
body.sgpd{margin:0;padding:0}
.sgpd-page{box-sizing:border-box;max-width:1120px;margin:0 auto;padding:32px 24px 60px}
.sgpd-note{margin:0 0 20px;padding:10px 14px;border-left:3px solid currentColor;background:rgba(127,127,127,.12);font-size:14px}
</style>
</head>
<body <?php body_class( 'sgpd woocommerce' ); ?>>
<div class="sgpd-page">
		<?php echo $this->html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the view escapes. ?>
</div>
		<?php
		ShopGlut_Design_Live::guard();
		// Not wp_footer(): popups, carts and other extras of the shop do not belong here.
		wp_scripts()->do_items( array( 'sg-ptable' ) );
		?>
</body>
</html>
		<?php
		exit;
	}

	/** @var string */
	private $html = '';
}
