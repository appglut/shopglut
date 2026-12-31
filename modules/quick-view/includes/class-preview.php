<?php
/**
 * Demo of the Quick View templates: product cards with the button, and the popup open over them. For the Preview
 * button (sample products) and the live demo beside the Customize screen (the store's products). Shop managers only.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Quick_View_Preview class.
 */
class ShopGlut_Quick_View_Preview {

	/** Address argument: the template to show. */
	const ARG = 'sg_qv_demo';

	/** Address argument: product the popup opens with; 0 keeps it closed. */
	const OPEN = 'sg_qv_open';

	/** IDs of the sample products start here; no product has such a number. */
	const SAMPLE_ID = 2000000000;

	/** @var ShopGlut_Module_Quick_View */
	private $module;

	/** @var array|false|null Layout of this demo. False: not a demo. */
	private static $layout = null;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'template_redirect', array( $this, 'page' ), -10 );
		add_filter( 'shopglut_live_editor_pages', array( $this, 'live_pages' ), 10, 2 );
		add_filter( 'shopglut_quick_view_script', array( $this, 'script' ), 99 );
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
			if ( ( $live || $template ) && current_user_can( ShopGlut_Admin::cap( 'module:quick-view' ) ) ) {
				$row = $live ? ShopGlut_Layouts::get( absint( $_GET['shopglut_preview'] ) ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- is_frame() checked that it is set.
				if ( $row && 'quick-view' === $row['module'] ) {
					self::$layout = ShopGlut_Design_Live::with_draft( $row );
				} elseif ( $template && isset( ShopGlut_Quick_View_Templates::defs()[ ShopGlut_Quick_View_Templates::number( array( 'template' => $template ) ) ] ) ) {
					self::$layout = array( 'id' => 0, 'module' => 'quick-view', 'template' => $template, 'settings' => array() );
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

	/** On a demo the popup asks for the same template, and nothing goes into the cart. */
	public function script( $data ) {
		$layout = self::layout();
		if ( ! $layout ) {
			return $data;
		}
		$args        = $layout['id'] ? array( 'shopglut_preview' => $layout['id'], 'sg_live' => 1 ) : array( self::ARG => $layout['template'] );
		$data['url'] = add_query_arg( $args, $data['url'] );
		return array( 'demo' => true, 'history' => false ) + $data;
	}

	/* Sample products. */

	/**
	 * A sample product: number 1-4. They exist on the demo only.
	 *
	 * @param int $id Product ID.
	 * @return WC_Product|null
	 */
	public static function sample( $id ) {
		$all = array(
			1 => array( __( 'Table lamp', 'shopglut' ), '64', '49' ),
			2 => array( __( 'Stoneware mug', 'shopglut' ), '18', '' ),
			3 => array( __( 'Wall clock', 'shopglut' ), '39', '' ),
			4 => array( __( 'Ribbed vase', 'shopglut' ), '27', '' ),
		);
		$n   = (int) $id - self::SAMPLE_ID;
		if ( ! isset( $all[ $n ] ) || ! self::layout() ) {
			return null;
		}
		$p = new WC_Product_Simple();
		$p->set_id( $id );
		$p->set_status( 'publish' );
		$p->set_name( $all[ $n ][0] );
		$p->set_regular_price( $all[ $n ][1] );
		$p->set_sale_price( $all[ $n ][2] );
		$p->set_price( $all[ $n ][2] ? $all[ $n ][2] : $all[ $n ][1] );
		$p->set_short_description( __( 'A sample product. Your own products take its place: this is where the short description goes, in one or two lines.', 'shopglut' ) );
		$p->set_description( __( 'The full description of a product, with everything a customer wants to know before buying.', 'shopglut' ) );
		$p->set_average_rating( 4.5 );
		$p->set_rating_counts( array( 5 => 7, 4 => 5 ) );
		$p->set_review_count( 12 );
		$attribute = new WC_Product_Attribute();
		$attribute->set_name( __( 'Material', 'shopglut' ) );
		$attribute->set_options( array( __( 'Oak and linen', 'shopglut' ) ) );
		$attribute->set_visible( true );
		$p->set_attributes( array( $attribute ) );
		return $p;
	}

	/**
	 * Pictures of a sample product; none for a real one.
	 *
	 * @param int $id Product ID.
	 * @return string[] Addresses.
	 */
	public static function sample_images( $id ) {
		$n = (int) $id - self::SAMPLE_ID;
		if ( $n < 1 || $n > 4 ) {
			return array();
		}
		$out = array();
		foreach ( 1 === $n ? array( '1', '1b', '1c' ) : array( (string) $n ) as $file ) {
			$out[] = plugins_url( 'images/sample-' . $file . '.svg', __DIR__ );
		}
		return $out;
	}

	/** Sample products for the row of related products in ShopGlut Pro: name, picture. */
	public static function sample_related( $id ) {
		$out = array();
		if ( $id > self::SAMPLE_ID && self::layout() ) {
			foreach ( array( 2, 3, 4 ) as $n ) {
				$out[] = array( self::sample( self::SAMPLE_ID + $n )->get_name(), self::sample_images( self::SAMPLE_ID + $n )[0] );
			}
		}
		return $out;
	}

	/* The demo page. */

	/** Products of the store to show: some with options, some without, those with a picture first. */
	private function products( $limit ) {
		$out  = array();
		$bare = array();
		foreach ( array( 'simple', 'variable', 'grouped', 'external' ) as $type ) {
			foreach ( wc_get_products( array( 'type' => $type, 'limit' => 12, 'status' => 'publish', 'visibility' => 'catalog' ) ) as $i => $product ) {
				if ( ! $product->is_visible() || post_password_required( $product->get_id() ) ) {
					continue;
				}
				if ( $product->get_image_id() ) {
					// One of each type in turn.
					$out[ $i * 10 + count( $out ) / 100 . '' ] = $product;
				} else {
					$bare[] = $product;
				}
			}
		}
		ksort( $out, SORT_NUMERIC );
		return array_slice( array_merge( array_values( $out ), $bare ), 0, $limit );
	}

	/**
	 * Pages of the live demo.
	 *
	 * @param array[] $pages  Pages: name, url.
	 * @param array   $layout Layout.
	 * @return array[]
	 */
	public function live_pages( $pages, $layout ) {
		if ( 'quick-view' !== $layout['module'] ) {
			return $pages;
		}
		$args     = array( 'shopglut_preview' => (int) $layout['id'], 'sg_live' => 1 );
		$out      = array();
		$products = $this->products( 12 );
		foreach ( $products as $product ) {
			/* translators: 1: product name, 2: product type */
			$out[] = array( 'name' => sprintf( __( 'Popup: %1$s (%2$s)', 'shopglut' ), $product->get_name(), $product->get_type() ), 'url' => self::url( $layout['template'], $args + array( self::OPEN => $product->get_id() ) ) );
		}
		$sample = array( 'name' => __( 'Popup: sample product', 'shopglut' ), 'url' => self::url( $layout['template'], $args + array( self::OPEN => self::SAMPLE_ID + 1 ) ) );
		if ( $out ) {
			array_splice( $out, 1, 0, array( array( 'name' => __( 'Button on product cards', 'shopglut' ), 'url' => self::url( $layout['template'], $args + array( self::OPEN => 0 ) ) ) ) );
			$out[] = $sample;
		} else {
			$out = array( $sample, array( 'name' => __( 'Button on product cards', 'shopglut' ), 'url' => self::url( $layout['template'], $args + array( self::OPEN => 0 ) ) ) );
		}
		$shop = wc_get_page_permalink( 'shop', '' );
		if ( $shop ) {
			$out[] = array( 'name' => __( 'Your shop page', 'shopglut' ), 'url' => add_query_arg( $args, $shop ) );
		}
		return $out;
	}

	/** The demo page. */
	public function page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		if ( empty( $_GET[ self::ARG ] ) || ! empty( $_GET['wc-ajax'] ) ) {
			return;
		}
		if ( ! self::layout() ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'shopglut' ), 403 );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		$open   = isset( $_GET[ self::OPEN ] ) ? absint( $_GET[ self::OPEN ] ) : self::SAMPLE_ID + 1;
		$cards  = $open > self::SAMPLE_ID ? array() : $this->products( 8 );
		$chosen = $open && $open < self::SAMPLE_ID ? wc_get_product( $open ) : null;
		if ( $chosen && $chosen->is_visible() ) {
			// The product of the popup is the first card.
			$cards = array_merge( array( $chosen ), array_filter( $cards, static function ( $p ) use ( $open ) { return $p->get_id() !== $open; } ) );
		}
		$cards = array_slice( $cards, 0, 8 );
		if ( ! $cards ) {
			$open  = $open ? self::SAMPLE_ID + 1 : 0;
			$cards = array_map( static function ( $n ) { return self::sample( self::SAMPLE_ID + $n ); }, array( 1, 2, 3, 4 ) );
		}
		nocache_headers();
		status_header( 200 );
		add_filter( 'show_admin_bar', '__return_false', 999 );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		$before = array();
		add_action( 'wp_enqueue_scripts', static function () use ( &$before ) { $before = wp_scripts()->queue; }, 998 );
		add_action( 'wp_enqueue_scripts', array( $this->module, 'everywhere' ), 999 );
		ob_start();
		wp_head();
		$head = ob_get_clean();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php echo $head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_head() output. ?>
<style>
body.sgqvd{margin:0;padding:0}
.sgqvd-cards{box-sizing:border-box;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:28px 22px;max-width:1160px;margin:0 auto;padding:32px 24px 60px}
.sgqvd-cards>article{margin:0;padding:0;text-align:center}
.sgqvd-pic{position:relative;overflow:hidden;aspect-ratio:1;margin-bottom:10px;border-radius:8px;background:rgba(127,127,127,.12)}
.sgqvd-pic img{display:block;width:100%;height:100%;object-fit:cover}
.sgqvd-card-name{display:block;margin:4px 0;font-weight:600;line-height:1.35}
.sgqvd-stars{color:#e8a317;letter-spacing:2px}
.sgqvd-cart{display:block;margin:8px 0;padding:9px;border:1px solid rgba(127,127,127,.45);border-radius:6px;font-size:13px}
@media(max-width:900px){.sgqvd-cards{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
</head>
<body <?php body_class( 'sgqvd woocommerce' ); ?>>
<div class="sgqvd-cards">
		<?php
		foreach ( $cards as $card ) {
			$this->card( $card );
		}
		?>
</div>
		<?php
		$this->module->footer();
		ShopGlut_Design_Live::guard();
		// Not wp_footer(): popups, carts and other extras of the shop do not belong here. Only what the popup needs.
		wp_scripts()->do_items( array_values( array_unique( array_merge( array( 'shopglut-quick-view', 'wc-add-to-cart-variation' ), array_diff( wp_scripts()->queue, $before ), preg_grep( '/^(shopglut-swatches|shopglut-product-swatches|sg-pro-quick-view)/', wp_scripts()->queue ) ) ) ) );
		if ( $open ) {
			echo '<script>(function(){var b=document.querySelector(\'[data-quick-view="' . (int) $open . '"]\');if(b){b.click();}else if(window.shopglutQuickViewOpen){window.shopglutQuickViewOpen(' . (int) $open . ');}}());</script>';
		}
		?>
</body>
</html>
		<?php
		exit;
	}

	/** One product card, with the button where the settings put it. */
	private function card( $product ) {
		$sample = self::sample_images( $product->get_id() );
		$image  = $sample ? '<img src="' . esc_url( $sample[0] ) . '" alt="">' : $product->get_image( 'woocommerce_thumbnail' );
		$place  = $this->module->opt( 'on_shop', 1 ) ? (string) $this->module->opt( 'position', 'after' ) : '';
		$button = $place ? $this->module->standard_button( $product ) : '';
		$at     = static function ( $here ) use ( $place, $button ) {
			return $here === $place ? $button : '';
		};
		$known  = in_array( $place, array( '', 'above_title', 'title', 'rating', 'price', 'before', 'image', 'hover' ), true );
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the module's and WooCommerce's own escaped output.
		echo '<article class="product"><div class="sgqvd-pic">' . $image . '</div>' . $at( 'image' ) . $at( 'hover' ) . $at( 'above_title' )
			. '<span class="sgqvd-card-name woocommerce-loop-product__title">' . esc_html( $product->get_name() ) . '</span>' . $at( 'title' )
			. '<span class="sgqvd-stars" aria-hidden="true">★★★★★</span><br>' . $at( 'rating' )
			. '<span class="price">' . $product->get_price_html() . '</span>' . $at( 'price' ) . $at( 'before' )
			. '<span class="sgqvd-cart">' . esc_html__( 'Add to cart', 'shopglut' ) . '</span>' . ( $known ? '' : $button ) . '</article>';
		// phpcs:enable
	}
}
