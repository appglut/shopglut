<?php
/**
 * Header, Footer & Mega Menu: drawing the parts and putting them in the place of the theme's own.
 *
 * Classic themes: header.php and footer.php are loaded here, one moment before WordPress does it (it then skips
 * them, because they are loaded once), and the theme's <header> or <footer> in their output is replaced. What the
 * theme opens around the page stays, so its layout does not break. Block themes: the header and footer template
 * parts are replaced.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Site_Render class.
 */
class ShopGlut_Site_Render {

	/** @var ShopGlut_Module_Header_Footer */
	private $module;

	/** @var array Kind => drawn HTML or ''. */
	private $drawn = array();

	/** @var array Kinds already on the page. */
	private $done = array();

	/** @var array|null Data being edited, in the preview. */
	private $draft;

	/** @var array Panels that open over the page, printed at its end. */
	private $drawers = array();

	/** @var int */
	private $n = 0;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'wp', array( $this, 'preview' ), 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'prepare' ), 30 );
		add_action( 'get_header', array( $this, 'classic_header' ), 9999 );
		add_action( 'get_footer', array( $this, 'classic_footer' ), 9999 );
		add_filter( 'render_block_core/template-part', array( $this, 'block_part' ), 20, 2 );
		add_action( 'wp_body_open', array( $this, 'body_open' ), 20 );
		add_action( 'wp_footer', array( $this, 'page_end' ), 4 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'fragments' ) );
		add_shortcode( 'shopglut_site_part', array( $this, 'shortcode' ) );
		add_action( 'wp_ajax_sghf_subscribe', array( $this, 'subscribe' ) );
		add_action( 'wp_ajax_nopriv_sghf_subscribe', array( $this, 'subscribe' ) );
	}

	/* ---------------------------------------------------------------------
	 * Which part, and its HTML
	 * ------------------------------------------------------------------- */

	/** The editor's preview: the front page with the unsaved part. */
	public function preview() {
		if ( ! isset( $_GET['sghf_preview'], $_GET['_wpnonce'] ) ) {
			return;
		}
		$id = absint( $_GET['sghf_preview'] );
		if ( ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'sghf_preview_' . $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$data        = get_transient( 'sghf_d_' . get_current_user_id() . '_' . $id );
		$this->draft = array( 'id' => $id ) + ( is_array( $data ) ? $data : ShopGlut_Site_Parts::get( $id ) );
		add_filter( 'show_admin_bar', '__return_false' );
		nocache_headers();
	}

	/** HTML of a design that is not saved, for its preview page. */
	public function sample( $data ) {
		$this->draft = array( 'id' => 0 ) + $data;
		return $this->draw( $this->draft );
	}

	/** Panels that open over the page. */
	public function drawers() {
		return implode( '', $this->drawers );
	}

	/** Whether the editor's preview is drawn. */
	public function is_preview() {
		return (bool) $this->draft;
	}

	/** The part of a kind on this page. */
	public function part( $type ) {
		if ( $this->draft && $this->draft['type'] === $type ) {
			return $this->draft;
		}
		$part = ShopGlut_Site_Parts::find( $type );
		/**
		 * The part that shows on this page.
		 *
		 * @param array|null $part Part.
		 * @param string     $type header | footer | above | bar.
		 */
		return apply_filters( 'shopglut_site_part', $part, $type );
	}

	/** HTML of a kind on this page, '' when the theme keeps its own. */
	public function get( $type ) {
		if ( ! isset( $this->drawn[ $type ] ) ) {
			$this->drawn[ $type ] = '';
			$part                 = is_embed() || is_feed() ? null : $this->part( $type );
			$this->drawn[ $type ] = $part ? $this->draw( $part ) : '';
		}
		return $this->drawn[ $type ];
	}

	/** Draw before the head is printed, so styles of the elements are in the head. */
	public function prepare() {
		foreach ( array_keys( ShopGlut_Site_Parts::types() ) as $type ) {
			$this->get( $type );
		}
	}

	public function assets() {
		$url = $this->module->url . 'assets/';
		wp_register_style( 'sg-site', $url . 'site.css', array(), SHOPGLUT_VERSION );
		wp_register_script( 'sg-site', $url . 'site.js', array(), SHOPGLUT_VERSION, true );
		$break = max( 320, min( 1600, (int) $this->module->opt( 'breakpoint', 1000 ) ) );
		$css   = ':root{--sghf-w:' . max( 600, (int) $this->module->opt( 'width', 1280 ) ) . 'px';
		foreach ( array( 'accent' => 'a', 'accent_text' => 'o' ) as $key => $var ) {
			$color = sanitize_hex_color( (string) $this->module->opt( $key ) );
			$css  .= $color ? ';--sghf-' . $var . ':' . $color : '';
		}
		$css .= '}@media(max-width:' . ( $break - .02 ) . 'px){.sghf .sghf-no-phone,.sghf.sghf-no-phone{display:none!important}.sghf-row.is-stack .sghf-cols{grid-template-columns:minmax(0,1fr)!important}.sghf-row.is-stack .sghf-col{justify-content:center;text-align:center}.sghf-row.is-pairs .sghf-cols{grid-template-columns:1fr 1fr!important}.sghf-fold>.sghf-fold-body{display:none}.sghf-fold.is-open>.sghf-fold-body{display:block}.sghf-fold>.sghf-h button{pointer-events:auto}.sghf-fold>.sghf-h .sghf-i{display:block}.sghf-row.is-fold .sghf-cols{grid-template-columns:minmax(0,1fr)!important;gap:20px!important}.sghf-row.is-fold .sghf-col{justify-content:flex-start}body.has-sghf-bar{padding-bottom:62px}body.has-sghf-bar .shopglut-floating-cart{margin-bottom:66px}body.has-sghf-bar:has(.sghf--bar .sghf-cart-n) .shopglut-floating-cart{display:none!important}}'
			. '@media(min-width:' . $break . 'px){.sghf .sghf-no-desktop,.sghf.sghf-no-desktop{display:none!important}.sghf--bar{display:none!important}}';
		wp_add_inline_style( 'sg-site', $css );
		wp_add_inline_script( 'sg-site', 'window.sghfData=' . wp_json_encode( array( 'ajax' => admin_url( 'admin-ajax.php' ), 'open' => $this->module->opt( 'mega_open', 'hover' ), 'fail' => __( 'Something went wrong. Please try again.', 'shopglut' ) ), JSON_HEX_TAG ) . ';', 'before' );
	}

	/**
	 * Draw a part.
	 *
	 * @param array $part Data with id.
	 * @return string
	 */
	public function draw( $part ) {
		$this->assets_on();
		$type  = $part['type'];
		$look  = $part['look'];
		$tag   = 'header' === $type ? 'header' : ( 'footer' === $type ? 'footer' : ( 'bar' === $type ? 'nav' : 'div' ) );
		$class = array( 'sghf', 'sghf--' . $type );
		$style = '';
		foreach ( array( 'bg' => 'bg', 'color' => 'c', 'accent' => 'a', 'over_color' => 'over' ) as $key => $var ) {
			$style .= $look[ $key ] ? '--sghf-' . $var . ':' . $look[ $key ] . ';' : '';
		}
		$style .= $look['size'] ? '--sghf-fs:' . (float) $look['size'] . 'px;' : '';
		if ( 'header' === $type ) {
			$class[] = $look['sticky'] ? 'is-sticky' : '';
			$class[] = 'up' === $look['sticky'] ? 'is-up' : '';
			$class[] = $look['transparent'] ? 'is-over' : '';
			// Light text gets a soft shade behind it: a page may start with something light.
			$class[] = $look['transparent'] && self::light( $look['over_color'] ) ? 'has-shade' : '';
			$class[] = $look['shrink'] ? 'is-shrink' : '';
			$class[] = $look['shadow'] ? 'has-shadow' : '';
			$class[] = $look['line'] ? 'has-line' : '';
		}
		$class[] = $look['class'];
		$html    = '';
		foreach ( $part['rows'] as $i => $row ) {
			/**
			 * Whether a row shows.
			 *
			 * @param bool  $show Show it.
			 * @param array $row  Row.
			 */
			$html .= apply_filters( 'shopglut_site_row_show', true, $row ) || $this->draft ? $this->row( $row, $type, $this->draft && $this->draft['id'] === $part['id'] ? $i : null ) : '';
		}
		$out = '<' . $tag . ' class="' . esc_attr( implode( ' ', array_filter( $class ) ) ) . '" data-part="' . (int) $part['id'] . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . ( 'bar' === $type ? ' aria-label="' . esc_attr__( 'Quick links', 'shopglut' ) . '"' : '' ) . '>' . $html . '</' . $tag . '>';
		/**
		 * HTML of a part.
		 *
		 * @param string $out  HTML.
		 * @param array  $part Part.
		 */
		return (string) apply_filters( 'shopglut_site_html', $out, $part );
	}

	/** Whether a color is light. */
	private static function light( $color ) {
		$hex = ltrim( (string) $color, '#' );
		$hex = strlen( $hex ) < 6 ? preg_replace( '/(.)/', '$1$1', substr( $hex, 0, 3 ) ) : substr( $hex, 0, 6 );
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return false;
		}
		list( $r, $g, $b ) = array_map( 'hexdec', str_split( $hex, 2 ) );
		return .299 * $r + .587 * $g + .114 * $b > 150;
	}

	private function assets_on() {
		if ( ! wp_style_is( 'sg-site', 'registered' ) ) {
			$this->assets();
		}
		wp_enqueue_style( 'sg-site' );
		wp_enqueue_script( 'sg-site' );
	}

	private function row( $row, $type, $at = null ) {
		$n     = count( $row['cols'] );
		$grids = array( 'middle' => '1fr auto 1fr', 'equal' => 'repeat(' . $n . ',minmax(0,1fr))', 'first' => $n > 1 ? 'minmax(0,1.8fr) repeat(' . ( $n - 1 ) . ',minmax(0,1fr))' : 'minmax(0,1fr)', 'last' => $n > 1 ? 'repeat(' . ( $n - 1 ) . ',minmax(0,1fr)) minmax(0,1.8fr)' : 'minmax(0,1fr)' );
		// "Sides": the outer columns are as wide as they need, the middle gets the rest.
		$grid  = $grids[ $row['fit'] ] ?? ( 1 === $n ? 'minmax(0,1fr)' : ( 2 === $n ? 'minmax(0,1fr) auto' : 'auto minmax(0,1fr) auto' ) );
		if ( 'middle' === $row['fit'] && 3 !== $n ) {
			$grid = $grids['equal'];
		}
		if ( 'bar' === $type ) {
			$grid = 'minmax(0,1fr)';
		}
		$class = 'sghf-row' . ( $row['hide'] ? ' sghf-no-' . $row['hide'] : '' ) . ( 'full' === $row['width'] ? ' is-full' : '' ) . ( $row['line'] ? ' line-' . $row['line'] : '' ) . ( in_array( $row['fit'], array( 'equal', 'first', 'last' ), true ) ? ' is-columns' : '' );
		$class .= 'stack' === $row['phone'] ? ' is-stack' : ( 'fold' === $row['phone'] ? ' is-fold' : ( $n > 3 ? ' is-pairs' : '' ) );
		$style = '--pad:' . (float) $row['pad'] . 'px;--gap:' . (float) $row['gap'] . 'px;' . ( $row['bg'] ? '--rbg:' . $row['bg'] . ';' : '' ) . ( $row['color'] ? 'color:' . $row['color'] . ';--sghf-c:' . $row['color'] . ';' : '' );
		$style .= $row['image'] ? 'background-image:url("' . str_replace( array( '"', '\\', ')' ), '', esc_url_raw( $row['image'] ) ) . '");' : '';
		$html  = '<div class="' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '"><div class="sghf-cols" style="grid-template-columns:' . esc_attr( $grid ) . '">';
		foreach ( $row['cols'] as $i => $col ) {
			$place = $n > 1 && $i === $n - 1 ? 'end' : ( 3 === $n && 1 === $i ? 'mid' : 'start' );
			$html .= '<div class="sghf-col at-' . $place . '">';
			foreach ( $col as $j => $item ) {
				$body  = $this->element( $item );
				$html .= $body ? '<div class="sghf-el sghf-el--' . esc_attr( $item['type'] ) . ( $item['hide'] ? ' sghf-no-' . esc_attr( $item['hide'] ) : '' ) . '"' . ( null === $at ? '' : ' data-at="' . $at . '-' . $i . '-' . $j . '"' ) . '>' . $body . '</div>' : '';
			}
			$html .= '</div>';
		}
		return $html . '</div></div>';
	}

	/* ---------------------------------------------------------------------
	 * Elements
	 * ------------------------------------------------------------------- */

	/**
	 * HTML of one element.
	 *
	 * @param array $item  type and set.
	 * @param bool  $plain Skip the drawing of an add-on, for an add-on that changes the usual one.
	 * @return string
	 */
	public function element( $item, $plain = false ) {
		$known = ShopGlut_Site_Elements::all()[ $item['type'] ] ?? null;
		if ( ! $known ) {
			return '';
		}
		$set = $item['set'];
		foreach ( $known['settings'] as $key => $one ) {
			$set += array( $key => $one['default'] );
		}
		if ( ! $plain && ! empty( $known['draw'] ) ) {
			return (string) call_user_func( $known['draw'], $set, $this );
		}
		$method = 'el_' . $item['type'];
		return method_exists( $this, $method ) ? (string) $this->$method( $set ) : '';
	}

	private static function icon( $name ) {
		return ShopGlut_Site_Elements::icon( $name );
	}

	private static function on( $module ) {
		return shopglut_module_enabled( $module );
	}

	private static function word( $text, $show ) {
		return '<span class="' . ( $show ? 'sghf-word' : 'screen-reader-text' ) . '">' . esc_html( $text ) . '</span>';
	}

	/** "text | link" lines. */
	private static function lines( $text ) {
		$out = array();
		foreach ( preg_split( '/[\r\n]+/', (string) $text ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( '' !== $parts[0] ) {
				$url   = $parts[1] ?? '';
				$out[] = array( $parts[0], 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ? home_url( $url ) : $url );
			}
		}
		return $out;
	}

	private function el_logo( $set ) {
		$name = '' !== $set['text'] ? $set['text'] : get_bloginfo( 'name' );
		$url  = $set['image'];
		if ( ! $url && has_custom_logo() ) {
			$url = (string) wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' );
		}
		/**
		 * More pictures of the logo, such as the one of a sticky header.
		 *
		 * @param string $html HTML.
		 * @param array  $set  Settings.
		 */
		$more = (string) apply_filters( 'shopglut_site_logo', '', $set );
		$html = $url ? '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( '' === $set['text'] ? $name : '' ) . '" style="height:' . (int) $set['height'] . 'px" class="sghf-logo-img" decoding="async">' . $more : '';
		if ( ! $url || '' !== $set['text'] ) {
			$html .= '<span class="sghf-name" style="font-size:' . (int) $set['size'] . 'px">' . esc_html( $name ) . '</span>';
		}
		return '<a class="sghf-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $html . '</a>';
	}

	private function el_menu( $set ) {
		return '<div style="--mg:' . (float) $set['gap'] . 'px;--mw:' . (int) $set['weight'] . '">' . ShopGlut_Site_Menu::row( (int) $set['menu'], $set['style'] ) . '</div>';
	}

	private function el_burger( $set ) {
		$id   = 'sghf-drawer-' . ( ++$this->n );
		$html = '<dialog class="sghf sghf-drawer from-' . esc_attr( $set['side'] ) . '" id="' . $id . '" aria-label="' . esc_attr__( 'Menu', 'shopglut' ) . '"><div class="sghf-drawer-h"><strong>' . esc_html__( 'Menu', 'shopglut' ) . '</strong><button type="button" class="sghf-btn-i" data-sghf-close aria-label="' . esc_attr__( 'Close', 'shopglut' ) . '">' . self::icon( 'close' ) . '</button></div>';
		$html .= $set['search'] ? $this->el_search( array( 'look' => 'bar', 'hint' => '' ) ) : '';
		$html .= '<nav aria-label="' . esc_attr__( 'Menu', 'shopglut' ) . '">' . ShopGlut_Site_Menu::folded( (int) $set['menu'] ) . '</nav>';
		if ( $set['account'] ) {
			$html .= '<ul class="sghf-drawer-f"><li><a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . self::icon( 'user' ) . ' ' . ( is_user_logged_in() ? esc_html__( 'My account', 'shopglut' ) : esc_html__( 'Log in', 'shopglut' ) ) . '</a></li>';
			$wish  = $this->wishlist_url();
			$html .= $wish ? '<li><a href="' . esc_url( $wish ) . '">' . self::icon( 'heart' ) . ' ' . esc_html__( 'Wishlist', 'shopglut' ) . '</a></li>' : '';
			$html .= '</ul>';
		}
		$html .= '' !== $set['text'] ? '<div class="sghf-drawer-t">' . do_shortcode( wpautop( $set['text'] ) ) . '</div>' : '';
		$this->drawers[ $id ] = $html . '</dialog>';
		return '<button type="button" class="sghf-btn-i" data-sghf-open="' . $id . '" aria-haspopup="dialog">' . self::icon( 'menu' ) . self::word( __( 'Menu', 'shopglut' ), $set['label'] ) . '</button>';
	}

	private function el_search( $set ) {
		$hint = '' !== $set['hint'] ? $set['hint'] : __( 'Search products…', 'shopglut' );
		if ( self::on( 'ajax-search' ) && shortcode_exists( 'shopglut_search' ) ) {
			$form = (string) call_user_func( $GLOBALS['shortcode_tags']['shopglut_search'], array( 'placeholder' => $hint, 'layout' => 'bar' ), '', 'shopglut_search' );
		} else {
			$form = '<form role="search" method="get" class="sghf-search" action="' . esc_url( home_url( '/' ) ) . '"><label><span class="screen-reader-text">' . esc_html__( 'Search for:', 'shopglut' ) . '</span><input type="search" name="s" placeholder="' . esc_attr( $hint ) . '" value="' . esc_attr( get_search_query() ) . '"></label><input type="hidden" name="post_type" value="product"><button type="submit" aria-label="' . esc_attr__( 'Search', 'shopglut' ) . '">' . self::icon( 'search' ) . '</button></form>';
		}
		if ( 'icon' !== $set['look'] ) {
			return '<div class="sghf-search-bar">' . $form . '</div>';
		}
		$id                   = 'sghf-search-' . ( ++$this->n );
		$this->drawers[ $id ] = '<dialog class="sghf sghf-search-top" id="' . $id . '" aria-label="' . esc_attr__( 'Search', 'shopglut' ) . '"><div>' . $form . '<button type="button" class="sghf-btn-i" data-sghf-close aria-label="' . esc_attr__( 'Close', 'shopglut' ) . '">' . self::icon( 'close' ) . '</button></div></dialog>';
		return '<button type="button" class="sghf-btn-i" data-sghf-open="' . $id . '" aria-haspopup="dialog" aria-label="' . esc_attr__( 'Search', 'shopglut' ) . '">' . self::icon( 'search' ) . '</button>';
	}

	private function el_categories( $set ) {
		$html = '';
		foreach ( ShopGlut_Site_Menu::categories( 0, $set['number'] ? $set['number'] : 10 ) as $term ) {
			$subs = '';
			foreach ( $set['subs'] ? ShopGlut_Site_Menu::categories( $term->term_id, 12 ) : array() as $sub ) {
				$subs .= '<li class="sghf-item"><a class="sghf-link" href="' . esc_url( get_term_link( $sub ) ) . '"><span>' . esc_html( $sub->name ) . '</span></a></li>';
			}
			/**
			 * What opens beside a main category.
			 *
			 * @param string  $panel HTML.
			 * @param WP_Term $term  Category.
			 * @param array   $set   Settings.
			 */
			$panel = (string) apply_filters( 'shopglut_site_category_panel', $subs ? '<ul class="sghf-sub">' . $subs . '</ul>' : '', $term, $set );
			$html .= '<li class="sghf-item' . ( $panel ? ' has-sub' : '' ) . '"><a class="sghf-link" href="' . esc_url( get_term_link( $term ) ) . '">' . ( $set['pictures'] ? '<i class="sghf-mini">' . ShopGlut_Site_Menu::picture( $term, 'thumbnail' ) . '</i>' : '' ) . '<span>' . esc_html( $term->name ) . '</span></a>' . ( $panel ? '<button type="button" class="sghf-arrow" aria-expanded="false" aria-label="' . esc_attr( $term->name ) . '">' . self::icon( 'right' ) . '</button>' . $panel : '' ) . '</li>';
		}
		return $html ? '<div class="sghf-cats"><button type="button" class="sghf-cats-b" aria-expanded="false">' . self::icon( 'menu' ) . '<span>' . esc_html( $set['title'] ) . '</span>' . self::icon( 'down' ) . '</button><ul class="sghf-cats-l">' . $html . '</ul></div>' : '';
	}

	private function el_account( $set ) {
		if ( self::on( 'login-register' ) && shortcode_exists( 'shopglut_account' ) ) {
			return do_shortcode( '[shopglut_account label="' . ( $set['label'] ? 1 : 0 ) . '"]' );
		}
		return '<a class="sghf-btn-i" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . self::icon( 'user' ) . self::word( is_user_logged_in() ? __( 'My account', 'shopglut' ) : __( 'Log in', 'shopglut' ), $set['label'] ) . '</a>';
	}

	private function wishlist_url() {
		if ( ! self::on( 'wishlist' ) || ! class_exists( 'ShopGlut_Theme' ) || null === ShopGlut_Theme::wishlist_count() ) {
			return '';
		}
		return preg_match( '/href="([^"]+)"/', do_shortcode( '[shopglut_wishlist_counter]' ), $m ) ? html_entity_decode( $m[1] ) : '';
	}

	private function el_wishlist( $set ) {
		$url = $this->wishlist_url();
		return $url ? '<a class="sghf-btn-i" href="' . esc_url( $url ) . '">' . self::icon( 'heart' ) . self::word( __( 'Wishlist', 'shopglut' ), $set['label'] ) . '<b class="sghf-n shopglut-wl-count">' . (int) ShopGlut_Theme::wishlist_count() . '</b></a>' : '';
	}

	private function el_compare( $set ) {
		if ( ! self::on( 'product-comparison' ) || ! shortcode_exists( 'shopglut_compare_link' ) ) {
			return '';
		}
		// The module's own link loads its script and knows the number.
		$link  = do_shortcode( '[shopglut_compare_link]' );
		$count = preg_match( '/data-sgcmp-count[^>]*>(\d+)/', $link, $m ) ? (int) $m[1] : 0;
		return '<a href="#" class="sghf-btn-i" data-sgcmp-open>' . self::icon( 'compare' ) . self::word( __( 'Compare', 'shopglut' ), $set['label'] ) . '<b class="sghf-n" data-sgcmp-count>' . $count . '</b></a>';
	}

	private static function cart_count() {
		if ( ! WC()->cart ) {
			return 0;
		}
		// The same number as the side cart's button: pieces, or different products.
		$pieces = ! self::on( 'side-cart' ) || 'quantity' === shopglut_get_module_setting( 'side-cart', 'basket-count-type', 'items' );
		return $pieces ? (int) WC()->cart->get_cart_contents_count() : count( WC()->cart->get_cart() );
	}

	private static function count_html() {
		return '<b class="sghf-n sghf-cart-n">' . self::cart_count() . '</b>';
	}

	private static function total_html() {
		return '<span class="sghf-cart-t">' . ( WC()->cart ? WC()->cart->get_cart_subtotal() : '' ) . '</span>';
	}

	private function el_cart( $set ) {
		wp_enqueue_script( 'wc-cart-fragments' );
		$side = 'side' === $set['opens'] && self::on( 'side-cart' );
		return '<a class="' . ( 'button' === $set['style'] ? 'sghf-button' : 'sghf-btn-i' ) . ( $side ? ' shopglut-cart-trigger' : '' ) . '" href="' . esc_url( wc_get_cart_url() ) . '">' . self::icon( 'cart' ) . self::word( __( 'Cart', 'shopglut' ), $set['label'] ) . ( $set['total'] ? self::total_html() : '' ) . self::count_html() . '</a>';
	}

	/** Amount for free delivery: typed, or the lowest one in WooCommerce's shipping. */
	private static function free_from( $typed ) {
		if ( (float) $typed > 0 ) {
			return (float) $typed;
		}
		$key  = 'sghf_free_' . WC_Cache_Helper::get_transient_version( 'shipping' );
		$free = get_transient( $key );
		if ( false === $free ) {
			$free  = 0;
			$zones = WC_Shipping_Zones::get_zones();
			$zones[] = array( 'shipping_methods' => ( new WC_Shipping_Zone( 0 ) )->get_shipping_methods( true ) );
			foreach ( $zones as $zone ) {
				foreach ( $zone['shipping_methods'] as $method ) {
					$min = 'free_shipping' === $method->id && 'yes' === $method->enabled && in_array( $method->requires, array( 'min_amount', 'either' ), true ) ? (float) $method->min_amount : 0;
					$free = $min > 0 && ( ! $free || $min < $free ) ? $min : $free;
				}
			}
			set_transient( $key, $free, DAY_IN_SECONDS );
		}
		return (float) $free;
	}

	private static function delivery_html( $set ) {
		$from = self::free_from( $set['amount'] );
		if ( $from <= 0 ) {
			return '';
		}
		$have = WC()->cart ? (float) WC()->cart->get_displayed_subtotal() : 0;
		$left = max( 0, $from - $have );
		$text = $left > 0 ? str_replace( '{left}', '<strong>' . wp_strip_all_tags( wc_price( $left ) ) . '</strong>', esc_html( $set['text'] ) ) : esc_html( $set['done'] );
		return '<span class="sghf-delivery-in">' . self::icon( 'truck' ) . '<span>' . $text . '</span></span>' . ( $set['bar'] ? '<span class="sghf-progress" role="presentation"><i style="width:' . round( min( 100, 100 * $have / $from ) ) . '%"></i></span>' : '' );
	}

	private function el_delivery( $set ) {
		$html = self::delivery_html( $set );
		if ( ! $html ) {
			return '';
		}
		wp_enqueue_script( 'wc-cart-fragments' );
		$key = substr( md5( wp_json_encode( $set ) ), 0, 8 );
		// The cart asks for this text again after each change; the settings are kept by their key.
		if ( get_transient( 'sghf_dl_' . $key ) !== $set ) {
			set_transient( 'sghf_dl_' . $key, $set, WEEK_IN_SECONDS );
		}
		$keys = (array) get_option( 'shopglut_site_delivery', array() );
		if ( ! in_array( $key, $keys, true ) && ! $this->draft ) {
			update_option( 'shopglut_site_delivery', array_slice( array_merge( array( $key ), $keys ), 0, 10 ) );
		}
		return '<div class="sghf-delivery" data-dl="' . $key . '">' . $html . '</div>';
	}

	/** Numbers and texts the cart refreshes. */
	public function fragments( $fragments ) {
		$fragments['b.sghf-cart-n']    = self::count_html();
		$fragments['span.sghf-cart-t'] = self::total_html();
		foreach ( (array) get_option( 'shopglut_site_delivery', array() ) as $key ) {
			$set = get_transient( 'sghf_dl_' . $key );
			if ( is_array( $set ) ) {
				$fragments[ '.sghf-delivery[data-dl="' . $key . '"]' ] = '<div class="sghf-delivery" data-dl="' . esc_attr( $key ) . '">' . self::delivery_html( $set ) . '</div>';
			}
		}
		return $fragments;
	}

	private function el_news( $set ) {
		$html = '';
		foreach ( self::lines( $set['lines'] ) as $i => $line ) {
			$html .= '<li' . ( $i ? ' hidden' : '' ) . '>' . ( $line[1] ? '<a href="' . esc_url( $line[1] ) . '">' . esc_html( $line[0] ) . '</a>' : esc_html( $line[0] ) ) . '</li>';
		}
		if ( ! $html ) {
			return '';
		}
		$many = false !== strpos( $html, 'hidden' );
		return '<div class="sghf-news" data-seconds="' . max( 2, (int) $set['seconds'] ) . '" data-key="' . substr( md5( $set['lines'] ), 0, 8 ) . '"><ul>' . $html . '</ul>' . ( $many ? '<button type="button" class="sghf-btn-i" data-news-next aria-label="' . esc_attr__( 'Next', 'shopglut' ) . '">' . self::icon( 'right' ) . '</button>' : '' ) . ( $set['close'] ? '<button type="button" class="sghf-btn-i" data-news-close aria-label="' . esc_attr__( 'Close', 'shopglut' ) . '">' . self::icon( 'close' ) . '</button>' : '' ) . '</div>';
	}

	private function el_countdown( $set ) {
		$date = preg_match( '/^\d{4}-\d{2}-\d{2}([ T]\d{1,2}:\d{2})?$/', trim( $set['end'] ) ) ? date_create_immutable( trim( $set['end'] ), wp_timezone() ) : null;
		if ( ! $date && $this->draft ) {
			// While it is being built: three days, until a date is typed.
			$date = current_datetime()->modify( '+3 days' );
		}
		if ( ! $date || $date->getTimestamp() <= time() ) {
			return '';
		}
		$cells = '';
		foreach ( array( 'd' => __( 'days', 'shopglut' ), 'h' => __( 'hours', 'shopglut' ), 'm' => __( 'min', 'shopglut' ), 's' => __( 'sec', 'shopglut' ) ) as $key => $label ) {
			$cells .= '<span><b data-t="' . $key . '">–</b> ' . esc_html( $label ) . '</span>';
		}
		return '<div class="sghf-count" data-end="' . $date->getTimestamp() . '"><span>' . esc_html( $set['text'] ) . '</span><time datetime="' . esc_attr( $date->format( 'c' ) ) . '">' . $cells . '</time></div>';
	}

	private function el_heading( $set ) {
		return '<p class="sghf-h" style="font-size:' . (int) $set['size'] . 'px">' . esc_html( $set['text'] ) . '</p>';
	}

	private function el_text( $set ) {
		return '<div class="sghf-text">' . do_shortcode( wpautop( $set['text'] ) ) . '</div>';
	}

	private function el_button( $set ) {
		$class = array( 'fill' => 'sghf-button', 'line' => 'sghf-button is-line', 'text' => 'sghf-textlink' );
		return '<a class="' . $class[ $set['style'] ] . '" href="' . esc_url( $set['link'] ? $set['link'] : wc_get_page_permalink( 'shop' ) ) . '">' . esc_html( $set['text'] ) . '</a>';
	}

	private function el_links( $set ) {
		$lines = self::lines( $set['lines'] );
		$list  = '';
		foreach ( $lines as $line ) {
			$list .= '<li class="sghf-item"><a class="sghf-link" href="' . esc_url( $line[1] ? $line[1] : '#' ) . '"><span>' . esc_html( $line[0] ) . '</span></a></li>';
		}
		$list = $lines ? '<ul>' . $list . '</ul>' : ShopGlut_Site_Menu::plain( (int) $set['menu'] );
		if ( '' === $set['title'] ) {
			return '<div class="sghf-links">' . $list . '</div>';
		}
		if ( ! $set['fold'] ) {
			return '<div class="sghf-links"><h2 class="sghf-h">' . esc_html( $set['title'] ) . '</h2>' . $list . '</div>';
		}
		return '<div class="sghf-links sghf-fold"><h2 class="sghf-h"><button type="button" aria-expanded="false" data-fold>' . esc_html( $set['title'] ) . self::icon( 'down' ) . '</button></h2><div class="sghf-fold-body">' . $list . '</div></div>';
	}

	private function el_contact( $set ) {
		$html = '';
		if ( '' !== $set['phone'] ) {
			$html .= '<li>' . self::icon( 'phone' ) . '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $set['phone'] ) ) . '">' . esc_html( $set['phone'] ) . '</a></li>';
		}
		if ( '' !== $set['email'] ) {
			$html .= '<li>' . self::icon( 'mail' ) . '<a href="mailto:' . esc_attr( antispambot( $set['email'] ) ) . '">' . esc_html( antispambot( $set['email'] ) ) . '</a></li>';
		}
		foreach ( array( 'address' => 'pin', 'hours' => 'clock' ) as $key => $icon ) {
			$html .= '' !== $set[ $key ] ? '<li>' . self::icon( $icon ) . '<span>' . nl2br( esc_html( $set[ $key ] ) ) . '</span></li>' : '';
		}
		return $html ? '<div class="sghf-contact' . ( $set['row'] ? ' is-row' : '' ) . '">' . ( '' !== $set['title'] ? '<h2 class="sghf-h">' . esc_html( $set['title'] ) . '</h2>' : '' ) . '<ul>' . $html . '</ul></div>' : '';
	}

	private function el_social( $set ) {
		$html = '';
		foreach ( self::lines( $set['lines'] ) as $line ) {
			$name  = strtolower( $line[0] );
			$html .= '<li><a href="' . esc_url( $line[1] ? $line[1] : '#' ) . '" rel="noopener"' . ( 0 === strpos( $line[1], 'http' ) ? ' target="_blank"' : '' ) . '>' . ( 'words' === $set['style'] ? esc_html( ucfirst( $line[0] ) ) : self::icon( $name ) . '<span class="screen-reader-text">' . esc_html( ucfirst( $line[0] ) ) . '</span>' ) . '</a></li>';
		}
		return $html ? '<ul class="sghf-social is-' . esc_attr( $set['style'] ) . '">' . $html . '</ul>' : '';
	}

	private function el_newsletter( $set ) {
		// Subscribers are kept by the Popups module.
		if ( ! self::on( 'popups' ) ) {
			return $this->draft ? '<p><em>' . esc_html__( 'Newsletter: switch on the Popups module, which keeps the subscribers.', 'shopglut' ) . '</em></p>' : '';
		}
		$id = 'sghf-mail-' . ( ++$this->n );
		return '<div class="sghf-newsletter">' . ( '' !== $set['title'] ? '<h2 class="sghf-h">' . esc_html( $set['title'] ) . '</h2>' : '' ) . ( '' !== $set['text'] ? '<p>' . esc_html( $set['text'] ) . '</p>' : '' ) . '<form data-sghf-mail><div><label class="screen-reader-text" for="' . $id . '">' . esc_html__( 'Email address', 'shopglut' ) . '</label><input type="email" id="' . $id . '" name="email" required autocomplete="email" placeholder="' . esc_attr__( 'Email address', 'shopglut' ) . '"><button type="submit">' . esc_html( $set['button'] ) . '</button></div><input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">' . ( '' !== $set['consent'] ? '<label class="sghf-consent"><input type="checkbox" name="consent" value="1" required> ' . esc_html( $set['consent'] ) . '</label>' : '' ) . '<p role="status" hidden></p></form></div>';
	}

	/** Save a newsletter address. No nonce, so cached pages work; a trap and a limit protect it, as in Popups. */
	public function subscribe() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form on cached pages, see above.
		$email   = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$consent = ! empty( $_POST['consent'] );
		$page    = isset( $_POST['page'] ) && is_string( $_POST['page'] ) ? esc_url_raw( wp_unslash( $_POST['page'] ) ) : '';
		$thanks  = array( 'message' => __( 'Thank you! You are on the list.', 'shopglut' ) );
		if ( ! empty( $_POST['website'] ) ) {
			wp_send_json_success( $thanks );
		}
		// phpcs:enable
		if ( ! is_email( $email ) || ! self::on( 'popups' ) || ! class_exists( 'ShopGlut_Popups' ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'shopglut' ) ) );
		}
		$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$hash = hash( 'sha256', $ip . wp_salt( 'auth' ) );
		$rate = 'shopglut_sub_' . substr( $hash, 0, 20 );
		$n    = (int) get_transient( $rate );
		if ( $n >= 10 ) {
			wp_send_json_error( array( 'message' => __( 'Too many attempts. Please try again later.', 'shopglut' ) ) );
		}
		set_transient( $rate, $n + 1, HOUR_IN_SECONDS );
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE email = %s', ShopGlut_Popups::table(), $email ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom table.
			$wpdb->insert( ShopGlut_Popups::table(), array( 'email' => $email, 'name' => '', 'popup_id' => 0, 'consent' => $consent ? 1 : 0, 'page_url' => substr( $page, 0, 255 ), 'ip_hash' => $hash, 'created_at' => current_time( 'mysql', true ) ), array( '%s', '%s', '%d', '%d', '%s', '%s', '%s' ) );
			/** This action is documented in modules/popups/frontend/class-shopglut-popups.php */
			do_action( 'shopglut_popup_subscribed', $email, '', array( 'id' => 0, 'module' => 'popups', 'template' => 'subscribe', 'settings' => array() ), $consent );
		}
		wp_send_json_success( $thanks );
	}

	private function el_payments( $set ) {
		$html = '';
		foreach ( self::lines( $set['lines'] ) as $line ) {
			$html .= '<li>' . esc_html( $line[0] ) . '</li>';
		}
		return $html ? '<ul class="sghf-pay" aria-label="' . esc_attr__( 'Payment methods', 'shopglut' ) . '">' . $html . '</ul>' : '';
	}

	private function el_copyright( $set ) {
		return '<div class="sghf-text sghf-small">' . do_shortcode( str_replace( array( '{year}', '{site}' ), array( wp_date( 'Y' ), esc_html( get_bloginfo( 'name' ) ) ), $set['text'] ) ) . '</div>';
	}

	private function el_top( $set ) {
		return '<button type="button" class="sghf-btn-i" data-sghf-top>' . self::icon( 'up' ) . self::word( $set['text'], true ) . '</button>';
	}

	private function el_image( $set ) {
		if ( ! $set['image'] ) {
			return '';
		}
		$html = '<img src="' . esc_url( $set['image'] ) . '" alt="' . esc_attr( $set['alt'] ) . '" style="width:' . (int) $set['width'] . 'px" loading="lazy" decoding="async">';
		return $set['link'] ? '<a href="' . esc_url( $set['link'] ) . '">' . $html . '</a>' : $html;
	}

	private function el_line( $set ) {
		return '<span class="sghf-line' . ( $set['upright'] ? ' is-up' : '' ) . '" role="presentation"></span>';
	}

	private function el_shortcode( $set ) {
		return do_shortcode( $set['code'] );
	}

	private function el_item( $set ) {
		$what  = $set['what'];
		$words = array( 'home' => __( 'Home', 'shopglut' ), 'shop' => __( 'Shop', 'shopglut' ), 'menu' => __( 'Menu', 'shopglut' ), 'search' => __( 'Search', 'shopglut' ), 'wishlist' => __( 'Wishlist', 'shopglut' ), 'cart' => __( 'Cart', 'shopglut' ), 'account' => __( 'Account', 'shopglut' ), 'phone' => __( 'Call', 'shopglut' ), 'link' => __( 'Link', 'shopglut' ) );
		$icons = array( 'account' => 'user', 'wishlist' => 'heart' );
		$text  = '' !== $set['text'] ? $set['text'] : $words[ $what ];
		$body  = self::icon( $icons[ $what ] ?? $what );
		$word  = '<span>' . esc_html( $text ) . '</span>';
		if ( 'menu' === $what || 'search' === $what ) {
			$html = 'menu' === $what ? $this->el_burger( array( 'menu' => 0, 'label' => 0, 'side' => 'left', 'search' => 0, 'account' => 1, 'text' => '' ) ) : $this->el_search( array( 'look' => 'icon', 'hint' => '' ) );
			return preg_match( '/data-sghf-open="([^"]+)"/', $html, $m ) ? '<button type="button" class="sghf-tab" data-sghf-open="' . esc_attr( $m[1] ) . '" aria-haspopup="dialog">' . $body . $word . '</button>' : '';
		}
		$now   = false;
		$class = 'sghf-tab';
		switch ( $what ) {
			case 'home':
				$url = home_url( '/' );
				$now = is_front_page();
				break;
			case 'shop':
				$url = wc_get_page_permalink( 'shop' );
				$now = is_shop() || is_product_taxonomy();
				break;
			case 'account':
				$url = wc_get_page_permalink( 'myaccount' );
				$now = is_account_page();
				break;
			case 'wishlist':
				$url = $this->wishlist_url();
				if ( ! $url ) {
					return '';
				}
				$body .= '<b class="sghf-n shopglut-wl-count">' . (int) ShopGlut_Theme::wishlist_count() . '</b>';
				break;
			case 'cart':
				wp_enqueue_script( 'wc-cart-fragments' );
				$url    = wc_get_cart_url();
				$now    = is_cart();
				$class .= self::on( 'side-cart' ) ? ' shopglut-cart-trigger' : '';
				$body  .= self::count_html();
				break;
			case 'phone':
				$url = 'tel:' . preg_replace( '/[^\d+]/', '', $set['link'] );
				break;
			default:
				$url = $set['link'] ? $set['link'] : '#';
		}
		return '<a class="' . $class . '" href="' . esc_url( $url, array( 'http', 'https', 'tel', 'mailto' ) ) . '"' . ( $now ? ' aria-current="page"' : '' ) . '>' . $body . $word . '</a>';
	}

	/* ---------------------------------------------------------------------
	 * In the place of the theme's own
	 * ------------------------------------------------------------------- */

	/** Load a theme file now; WordPress loads it only once, so it does not print it again. */
	private static function theme_file( $kind, $name, $args ) {
		$files = array();
		if ( is_string( $name ) && '' !== $name ) {
			$files[] = $kind . '-' . $name . '.php';
		}
		$files[] = $kind . '.php';
		ob_start();
		locate_template( $files, true, true, is_array( $args ) ? $args : array() );
		return (string) ob_get_clean();
	}

	public function classic_header( $name = null ) {
		$html = $this->get( 'header' );
		if ( ! $html || isset( $this->done['header'] ) || wp_is_block_theme() ) {
			return;
		}
		$this->done['header'] = 1;
		$args = func_get_args();
		echo self::swap( self::theme_file( 'header', $name, $args[1] ?? array() ), $html, 'header', (string) $this->module->opt( 'selector_header' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own output and ours, escaped where it is made.
	}

	public function classic_footer( $name = null ) {
		$html  = $this->get( 'footer' );
		$above = $this->get( 'above' );
		if ( ( ! $html && ! $above ) || isset( $this->done['footer'] ) || wp_is_block_theme() ) {
			return;
		}
		$this->done['footer'] = 1;
		$args = func_get_args();
		$page = self::theme_file( 'footer', $name, $args[1] ?? array() );
		$own  = (string) $this->module->opt( 'selector_footer' );
		if ( $html ) {
			$page = self::swap( $page, $above . $html, 'footer', $own );
		} else {
			// The theme's footer stays and gets the section above it.
			$spot = self::find( $page, 'footer', $own );
			$page = $spot ? substr_replace( $page, $above, $spot[0], 0 ) : $above . $page;
		}
		echo $page; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own output and ours, escaped where it is made.
	}

	/** Where an element that starts at a position ends. */
	private static function end_of( $html, $at, $tag ) {
		$deep = 0;
		$from = $at;
		while ( preg_match( '~<(/?)' . $tag . '\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE, $from ) ) {
			$from  = $m[0][1] + strlen( $m[0][0] );
			$deep += '/' === $m[1][0] ? -1 : 1;
			if ( 0 === $deep ) {
				return $from;
			}
		}
		return 0;
	}

	/**
	 * The theme's header or footer in the output of its file.
	 *
	 * @param string $html Output.
	 * @param string $kind header | footer.
	 * @param string $own  CSS class or ID the owner typed.
	 * @return array|null Start and end.
	 */
	public static function find( $html, $kind, $own = '' ) {
		$body  = 'header' === $kind && preg_match( '~<body\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE ) ? $m[0][1] : 0;
		$tries = array();
		$own   = trim( $own );
		if ( '' !== $own ) {
			$name    = preg_quote( ltrim( $own, '.#' ), '~' );
			$tries[] = '~<([a-z][a-z0-9]*)\b[^>]*\b' . ( '#' === $own[0] ? 'id="' . $name . '"' : 'class="(?:[^"]*\s)?' . $name . '(?:\s[^"]*)?"' ) . '[^>]*>~i';
		}
		// ShopGlut themes keep the bar, the header and the phone menu in one box.
		$tries[] = '~<(div)\b[^>]*\bclass="[^"]*\bsgwt-' . ( 'header' === $kind ? 'top' : 'bottom' ) . '\b[^"]*"[^>]*>~i';
		$tries[] = '~<(' . $kind . ')\b[^>]*>~i';
		foreach ( $tries as $try ) {
			if ( preg_match( $try, $html, $m, PREG_OFFSET_CAPTURE, $body ) ) {
				$end = self::end_of( $html, $m[0][1], $m[1][0] );
				if ( $end ) {
					return array( $m[0][1], $end );
				}
			}
		}
		return null;
	}

	/** Put our part in the place of the theme's. */
	public static function swap( $html, $new, $kind, $own = '' ) {
		$spot = self::find( $html, $kind, $own );
		if ( $spot ) {
			return substr( $html, 0, $spot[0] ) . $new . substr( $html, $spot[1] );
		}
		if ( 'header' === $kind ) {
			return preg_match( '~<body\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE ) ? substr_replace( $html, $new, $m[0][1] + strlen( $m[0][0] ), 0 ) : $html . $new;
		}
		return $new . $html;
	}

	/** Block themes. */
	public function block_part( $html, $block ) {
		$attrs = $block['attrs'] ?? array();
		$area  = $attrs['area'] ?? '';
		if ( ! $area && isset( $attrs['tagName'] ) && in_array( $attrs['tagName'], array( 'header', 'footer' ), true ) ) {
			$area = $attrs['tagName'];
		}
		if ( ! $area && ! empty( $attrs['slug'] ) ) {
			$found = get_block_template( ( $attrs['theme'] ?? get_stylesheet() ) . '//' . $attrs['slug'], 'wp_template_part' );
			$area  = $found ? $found->area : '';
		}
		if ( ! in_array( $area, array( 'header', 'footer' ), true ) || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $html;
		}
		$new   = $this->get( $area );
		$above = 'footer' === $area && ! isset( $this->done['above'] ) ? $this->get( 'above' ) : '';
		if ( $above ) {
			$this->done['above'] = 1;
		}
		if ( ! $new ) {
			return $above . $html;
		}
		$first                = ! isset( $this->done[ $area ] );
		$this->done[ $area ] = 1;
		return $first ? $above . $new : '';
	}

	/** A block theme's page without a header part gets ours here. */
	public function body_open() {
		if ( wp_is_block_theme() && ! isset( $this->done['header'] ) && $this->get( 'header' ) ) {
			$this->done['header'] = 1;
			echo $this->get( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		}
	}

	/** The phone bar and the panels that open over the page. */
	public function page_end() {
		if ( wp_is_block_theme() && ! isset( $this->done['footer'] ) && $this->get( 'footer' ) ) {
			echo $this->get( 'footer' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		}
		echo $this->get( 'bar' ) . implode( '', $this->drawers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
	}

	public function body_class( $classes ) {
		$part = $this->get( 'header' ) ? $this->part( 'header' ) : null;
		if ( $part ) {
			$classes[] = 'has-sghf-header';
			if ( $part['look']['transparent'] ) {
				$classes[] = 'has-sghf-over';
			}
		}
		if ( $this->get( 'bar' ) ) {
			$classes[] = 'has-sghf-bar';
		}
		return $classes;
	}

	/** [shopglut_site_part id="12"]: a saved part anywhere. */
	public function shortcode( $atts ) {
		static $deep = 0;
		$id = absint( is_array( $atts ) ? ( $atts['id'] ?? 0 ) : 0 );
		if ( ! $id || $deep > 1 || ShopGlut_Site_Parts::POST_TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		++$deep;
		$part = array( 'id' => $id ) + ShopGlut_Site_Parts::get( $id );
		if ( 'header' === $part['type'] ) {
			$part['look']['sticky'] = '';
		}
		$html = $this->draw( $part );
		--$deep;
		return $html;
	}
}
