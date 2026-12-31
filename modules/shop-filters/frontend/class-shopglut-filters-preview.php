<?php
/**
 * Demo of the Shop Filters templates: the filters over the store's own products, for the Preview button and the live
 * demo beside the Customize screen. The filters work there; other links and the cart do not. Only shop managers see it.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Filters_Preview class.
 */
class ShopGlut_Filters_Preview {

	/** Address argument: the template to show. */
	const ARG = 'sg_filter_demo';

	/** @var ShopGlut_Shop_Filters */
	private $front;

	/** @var array|false|null Layout of this demo. False: not a demo. */
	private static $layout = null;

	/** @var array Shared options as they are in the editor, not saved yet. */
	private static $shared = array();

	public function __construct( $front ) {
		$this->front = $front;
		add_action( 'template_redirect', array( $this, 'page' ), -10 );
		add_filter( 'shopglut_live_editor_pages', array( $this, 'live_pages' ), 10, 2 );
		add_filter( 'shopglut_live_editor_focus', array( $this, 'focus' ), 10, 2 );
		add_filter( 'shopglut_module_setting', array( $this, 'setting' ), 5, 3 );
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
			if ( ( $live || $template ) && current_user_can( ShopGlut_Admin::cap( 'module:shop-filters' ) ) ) {
				$row = $live ? ShopGlut_Layouts::get( absint( $_GET['shopglut_preview'] ) ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- is_frame() checked that it is set.
				$n   = ShopGlut_Filters_Templates::number( $template );
				if ( $row && 'shop-filters' === $row['module'] ) {
					$draft = ShopGlut_Design_Live::with_draft( $row );
					if ( isset( $draft['settings'][ ShopGlut_Filters_Fields::PLACE ] ) ) {
						list( $draft['settings'], self::$shared ) = ShopGlut_Filters_Fields::from_editor( $draft['settings'], $row['settings'], ShopGlut_Filters_Templates::number( $row['template'] ) );
					}
					self::$layout = $draft;
				} elseif ( ! $live && ShopGlut_Filters_Templates::available( $n ) ) {
					self::$layout = array( 'id' => 0, 'module' => 'shop-filters', 'template' => 'template' . $n, 'settings' => ShopGlut_Filters_Templates::settings( 'template' . $n ) );
				}
			}
			// phpcs:enable
		}
		return self::$layout ? self::$layout : null;
	}

	/** The editor's unsaved shared options, on its demo only. */
	public function setting( $value, $module, $key ) {
		return 'shop-filters' === $module && self::layout() && array_key_exists( $key, self::$shared ) ? self::$shared[ $key ] : $value;
	}

	/** Arguments that keep an address inside the demo. */
	public static function args() {
		$out = array();
		if ( self::layout() ) {
			foreach ( array( self::ARG, 'shopglut_preview', 'sg_live' ) as $key ) {
				if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					$out[ $key ] = sanitize_key( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				}
			}
		}
		return $out;
	}

	/** The shop's address, also when no shop page is set. */
	private static function shop() {
		$id = (int) wc_get_page_id( 'shop' );
		return $id > 0 && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : add_query_arg( 'post_type', 'product', home_url( '/' ) );
	}

	/** Address of a template's demo. */
	public static function url( $template, $args = array() ) {
		return add_query_arg( array( self::ARG => $template ) + $args, self::shop() );
	}

	/**
	 * Pages of the live demo: the demo page, then real pages of the store.
	 *
	 * @param array[] $pages  Pages: name, url.
	 * @param array   $layout Layout.
	 * @return array[]
	 */
	public function live_pages( $pages, $layout ) {
		if ( 'shop-filters' !== $layout['module'] ) {
			return $pages;
		}
		$args = array( 'shopglut_preview' => (int) $layout['id'], 'sg_live' => 1 );
		$out  = array(
			array( 'name' => __( 'Demo page', 'shopglut' ), 'url' => self::url( $layout['template'], $args ) ),
			array( 'name' => __( 'Your shop page', 'shopglut' ), 'url' => add_query_arg( $args, self::shop() ) ),
		);
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => 3 ) );
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				/* translators: %s: category name */
				$out[] = array( 'name' => sprintf( __( 'Category: %s', 'shopglut' ), $term->name ), 'url' => add_query_arg( $args, $link ) );
			}
		}
		return $out;
	}

	public function focus( $selector, $layout ) {
		return 'shop-filters' === $layout['module'] ? '.shopglut-filters' : $selector;
	}

	/** The demo page. Its products are the shop's main query, so every filter works as in the shop. */
	public function page() {
		if ( empty( $_GET[ self::ARG ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
			return;
		}
		$layout = self::layout();
		if ( ! $layout ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'shopglut' ), 403 );
		}
		nocache_headers();
		status_header( 200 );
		add_filter( 'show_admin_bar', '__return_false', 999 );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
<style>
body.sgfd{margin:0;padding:0}
.sgfd-page{display:block;box-sizing:border-box;max-width:1180px;margin:0 auto;padding:32px 24px 60px}
.sgfd-list.sgfd-list.sgfd-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:22px;margin:0;padding:0;list-style:none}
.sgfd-list.sgfd-list::before,.sgfd-list.sgfd-list::after{content:none!important;display:none!important}
.sgfd-list.sgfd-list.sgfd-list>li{float:none!important;width:auto!important;max-width:none!important;margin:0!important;padding:0!important;border:0;background:none;box-shadow:none;text-align:left}
.sgfd-pic{display:block;width:100%;aspect-ratio:1;margin-bottom:10px;border-radius:8px;background:rgba(127,127,127,.14);overflow:hidden}
.sgfd-list.sgfd-list .sgfd-pic img{display:block;width:100%!important;max-width:none;height:100%!important;margin:0!important;object-fit:cover}
.sgfd-list b{display:block;margin-bottom:4px;font-size:15px;line-height:1.35}
.sgfd-list .price,.sgfd-list .amount{font-size:14px}
.sgfd-none{padding:30px 0}
</style>
</head>
<body <?php body_class( 'sgfd' ); ?>>
<main class="sgfd-page"><div class="woocommerce">
		<?php echo $this->front->beside( $layout, $this->products() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?>
</div></main>
		<?php
		// Not wp_footer(): popups, carts and other extras of the shop do not belong here.
		wp_scripts()->do_items( array( 'shopglut-filters', 'shopglut-filters-extras' ) );
		?>
<script>
document.addEventListener('click', function (e) {
	var a = e.target.closest('a[href]');
	var apply = e.target.closest('.sgf-apply');
	/* The Preview window does not let forms submit; the filters listen for the event, not for the submit itself. */
	if (apply) {
		e.preventDefault();
		apply.closest('form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
	} else if (a && !a.closest('.shopglut-filters')) {
		e.preventDefault();
	}
}, true);
</script>
</body>
</html>
		<?php
		exit;
	}

	/** The products of the query, as simple cards. */
	private function products() {
		global $wp_query;
		$html = '';
		foreach ( (array) $wp_query->posts as $post ) {
			$item = wc_get_product( $post );
			if ( $item ) {
				$html .= '<li class="product"><span class="sgfd-pic">' . ( $item->get_image_id() ? wp_get_attachment_image( $item->get_image_id(), 'woocommerce_thumbnail' ) : '' ) . '</span><b>' . esc_html( $item->get_name() ) . '</b><span class="price">' . wp_kses_post( $item->get_price_html() ) . '</span></li>';
			}
		}
		return $html ? '<ul class="products sgfd-list">' . $html . '</ul>' : '<ul class="products sgfd-list" hidden></ul><p class="sgfd-none">' . esc_html__( 'No products match these filters.', 'shopglut' ) . '</p>';
	}
}
