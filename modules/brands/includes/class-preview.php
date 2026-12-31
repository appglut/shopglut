<?php
/**
 * Demo of the Brands templates: a page of the shop with every place a brand shows, for the Preview
 * button and the live demo beside the Customize screen. The Preview shows sample brands, the editor the store's own
 * where it has some. Samples exist on these demos only.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Brands_Preview class.
 */
class ShopGlut_Brands_Preview {

	/** Address argument: the template to show. */
	const ARG = 'sg_brand_demo';

	/** Term IDs of the sample brands start here; no term has such a number. */
	const SAMPLE_ID = 2000000000;

	/** @var ShopGlut_Module_Brands */
	private $module;

	/** @var array|false|null Layout of this demo. False: not a demo. */
	private static $layout = null;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'template_redirect', array( $this, 'page' ), -10 );
		add_filter( 'shopglut_live_editor_pages', array( $this, 'live_pages' ), 10, 2 );
	}

	/**
	 * The layout a shop manager is looking at: the one in the editor with its unsaved settings, or a template as it
	 * comes. Null on every other page.
	 *
	 * @return array|null
	 */
	public static function layout() {
		if ( null === self::$layout ) {
			self::$layout = false;
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read only, and only for shop managers.
			$live     = class_exists( 'ShopGlut_Design_Live' ) && ShopGlut_Design_Live::is_frame();
			$template = isset( $_GET[ self::ARG ] ) ? shopglut_sanitize_template( sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) ) ) : '';
			if ( ( $live || $template ) && current_user_can( ShopGlut_Admin::cap( 'module:brands' ) ) ) {
				$row = $live ? ShopGlut_Layouts::get( absint( $_GET['shopglut_preview'] ) ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- is_frame() checked that it is set.
				if ( $row && 'brands' === $row['module'] ) {
					self::$layout = ShopGlut_Design_Live::with_draft( $row );
				} elseif ( $template && isset( ShopGlut_Brands_Templates::names()[ ShopGlut_Brands_Templates::number( array( 'template' => $template ) ) ] ) ) {
					self::$layout = array( 'id' => 0, 'module' => 'brands', 'template' => $template, 'settings' => array() );
				}
			}
			// phpcs:enable
		}
		return self::$layout ? self::$layout : null;
	}

	/**
	 * Whether to draw the sample brands: always for a template as it comes, so every preview shows logos;
	 * in the editor only when the store has no brands there.
	 *
	 * @param array $terms Brands found.
	 * @return bool
	 */
	public static function wants_samples( $terms ) {
		$layout = self::layout();
		return $layout && ( ! $terms || ! $layout['id'] );
	}

	/** Address of a template's demo. */
	public static function url( $template, $args = array() ) {
		return add_query_arg( array( self::ARG => $template ) + $args, home_url( '/' ) );
	}

	/**
	 * Sample brands.
	 *
	 * @param string $tax Taxonomy.
	 * @return WP_Term[]
	 */
	public static function samples( $tax ) {
		$out = array();
		foreach ( array( 'Northwind', 'Bluepeak', 'Cedar & Co', 'Lumen', 'Oakline', 'Tidewell' ) as $i => $name ) {
			$out[] = new WP_Term(
				(object) array(
					'term_id'          => self::SAMPLE_ID + $i + 1,
					'term_taxonomy_id' => self::SAMPLE_ID + $i + 1,
					'name'             => $name,
					'slug'             => sanitize_title( $name ),
					'taxonomy'         => $tax,
					'description'      => __( 'A sample brand. Your own brands take its place.', 'shopglut' ),
					'parent'           => 0,
					'count'            => 12 - $i,
					'filter'           => 'raw',
				)
			);
		}
		return $out;
	}

	/** Logo file of a sample brand, '' for a real one. */
	public static function sample_logo( $term_id ) {
		if ( $term_id <= self::SAMPLE_ID ) {
			return '';
		}
		$square = in_array( ShopGlut_Brands_Templates::number( self::layout() ), ShopGlut_Brands_Templates::SQUARE, true );
		return plugins_url( 'images/sample-' . ( $square ? 'icon-' : '' ) . ( $term_id - self::SAMPLE_ID ) . '.svg', __DIR__ );
	}

	/**
	 * Pages of the live demo: all places at once, then real pages of the store.
	 *
	 * @param array[] $pages  Pages: name, url.
	 * @param array   $layout Layout.
	 * @return array[]
	 */
	public function live_pages( $pages, $layout ) {
		if ( 'brands' !== $layout['module'] ) {
			return $pages;
		}
		$args = array( 'shopglut_preview' => (int) $layout['id'], 'sg_live' => 1 );
		$out  = array( array( 'name' => __( 'All places on one page', 'shopglut' ), 'url' => self::url( $layout['template'], $args ) ) );
		foreach ( $this->products( 5 ) as $product ) {
			/* translators: %s: product name */
			$out[] = array( 'name' => sprintf( __( 'Product page: %s', 'shopglut' ), $product->get_name() ), 'url' => add_query_arg( $args, $product->get_permalink() ) );
		}
		$shop = wc_get_page_permalink( 'shop', '' );
		if ( $shop ) {
			$out[] = array( 'name' => __( 'Shop page (cards)', 'shopglut' ), 'url' => add_query_arg( $args, $shop ) );
		}
		foreach ( $this->module->terms( array( 'hide_empty' => 1, 'orderby' => 'count', 'limit' => 3 ) ) as $term ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				/* translators: %s: brand name */
				$out[] = array( 'name' => sprintf( __( 'Brand page: %s', 'shopglut' ), $term->name ), 'url' => add_query_arg( $args, $link ) );
			}
		}
		$page = $this->module->brands_page();
		if ( $page ) {
			$out[] = array( 'name' => get_the_title( $page ), 'url' => add_query_arg( $args, get_permalink( $page ) ) );
		}
		return $out;
	}

	/** Products for the demo, those with a brand first. */
	private function products( $limit ) {
		$terms = get_terms( array( 'taxonomy' => $this->module->tax(), 'hide_empty' => true, 'fields' => 'ids', 'number' => 20 ) );
		$ids   = is_wp_error( $terms ) || ! $terms ? array() : get_objects_in_term( $terms, $this->module->tax() );
		$args  = array( 'limit' => $limit, 'status' => 'publish', 'visibility' => 'catalog' );
		$found = $ids && ! is_wp_error( $ids ) ? wc_get_products( $args + array( 'include' => array_map( 'intval', $ids ) ) ) : array();
		return $found ? $found : wc_get_products( $args );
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
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
<style>
body.sgbd{margin:0;padding:0}
.sgbd-page{box-sizing:border-box;max-width:1080px;margin:0 auto;padding:32px 24px 60px}
.sgbd-part{margin:0 0 44px}
.sgbd-cap{display:flex;gap:10px;align-items:baseline;margin:0 0 16px;padding:0 0 8px;border-bottom:1px solid rgba(127,127,127,.3);font:600 13px/1.4 system-ui,sans-serif;opacity:.75}
.sgbd-cap i{font-weight:400}
.sgbd-off>:not(.sgbd-cap){opacity:.45}
.sgbd-product{display:grid;grid-template-columns:260px 1fr;gap:32px;align-items:center}
.sgbd-pic{display:grid;place-items:center;aspect-ratio:1;border-radius:8px;background:rgba(127,127,127,.14);overflow:hidden}
.sgbd-pic img{width:100%;height:100%;object-fit:cover}
.sgbd-product h2{margin:0 0 10px;font-size:28px;line-height:1.25}
.sgbd-cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:20px}
.sgbd-cards b{display:block;margin:4px 0;line-height:1.35}
.sgbd-cards .sgbd-pic{margin-bottom:10px}
@media(max-width:700px){.sgbd-product{grid-template-columns:1fr}.sgbd-cards{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
</head>
<body <?php body_class( 'sgbd' ); ?>>
<div class="sgbd-page">
		<?php $this->places(); ?>
</div>
		<?php
		ShopGlut_Design_Live::guard();
		// Not wp_footer(): popups, carts and other extras of the shop do not belong here.
		wp_scripts()->do_items( array( 'sg-brands' ) );
		?>
</body>
</html>
		<?php
		exit;
	}

	/** One part of the page. $off: the option that shows it is off. */
	private static function part( $title, $html, $off = false ) {
		echo '<section class="sgbd-part ' . ( $off ? 'sgbd-off' : '' ) . '"><p class="sgbd-cap">' . esc_html( $title ) . ( $off ? ' <i>' . esc_html__( 'Switched off in the settings', 'shopglut' ) . '</i>' : '' ) . '</p>' . $html . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from the module's own escaped output.
	}

	/** Every place a brand shows. */
	private function places() {
		global $product;
		$products = $this->products( 4 );
		$products = $products ? $products : array( new WC_Product_Simple() );
		$cards    = '';
		$single   = '';
		foreach ( $products as $i => $product ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the module reads the product being shown; the page ends after this.
			$name = $product->get_name() ? $product->get_name() : __( 'Sample product', 'shopglut' );
			$pic  = '<div class="sgbd-pic">' . ( $product->get_image_id() ? wp_get_attachment_image( $product->get_image_id(), 'woocommerce_thumbnail' ) : '' ) . '</div>';
			if ( 0 === $i ) {
				ob_start();
				$this->module->single();
				$single = '<div class="sgbd-product">' . $pic . '<div><h2>' . esc_html( $name ) . '</h2>' . ob_get_clean() . '<p>' . wp_kses_post( $product->get_price_html() ) . '</p></div></div>';
			}
			ob_start();
			$this->module->loop();
			$cards .= '<div>' . $pic . ob_get_clean() . '<b>' . esc_html( $name ) . '</b>' . wp_kses_post( $product->get_price_html() ) . '</div>';
		}
		$terms = $this->module->terms( array( 'hide_empty' => 1, 'orderby' => 'count', 'limit' => 1 ) );
		$slug  = $terms ? $terms[0] : null;

		self::part( __( 'Product page', 'shopglut' ), $single, ! $this->module->opt( 'show_single', 1 ) );
		self::part( __( 'Shop cards', 'shopglut' ), '<div class="sgbd-cards">' . $cards . '</div>', !  $this->module->opt( 'show_loop', 0 ) );
		self::part( __( 'Brands grid', 'shopglut' ), $this->module->grid( array( 'columns' => 4, 'limit' => 8 ) ) );
		self::part( __( 'Brands carousel', 'shopglut' ), $this->module->grid( array( 'columns' => 3, 'limit' => 12, 'style' => 'carousel' ) ) );
		self::part( __( 'Brand page header', 'shopglut' ), $this->module->header_html( $slug ), !  $this->module->opt( 'archive_header', 1 ) );
		self::part( __( 'A–Z list', 'shopglut' ), $this->module->az_list( array( 'tabs' => 1 ) ) );
		self::part( __( 'Brand tab', 'shopglut' ), $slug ? $this->module->about( $slug ) : '', !  $this->module->opt( 'brand_tab', 0 ) );
	}
}
