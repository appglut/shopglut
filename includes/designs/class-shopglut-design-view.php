<?php
/**
 * Page designs on the front end: what every page type shares.
 *
 * A view is one design applied by one layout. It knows the section settings, prints the wrapper with the
 * design's colours and fonts, and has the shared parts (page title, product cards, headings, promises).
 * Everything shown comes from the store: a part without real data or without the owner's text is left out.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Design_View class.
 */
class ShopGlut_Design_View {

	/**
	 * Design.
	 *
	 * @var array
	 */
	public $design;

	/**
	 * Layout row.
	 *
	 * @var array
	 */
	public $layout;

	/**
	 * Layout recipe.
	 *
	 * @var array
	 */
	public $r;

	/**
	 * Constructor.
	 *
	 * @param array $layout Layout.
	 * @param array $design Design.
	 */
	public function __construct( $layout, $design ) {
		$this->layout = $layout;
		$this->design = $design;
		$this->r      = (array) $design['recipe'];
	}

	/**
	 * A recipe value.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	public function r( $key, $default = '' ) {
		return array_key_exists( $key, $this->r ) ? $this->r[ $key ] : $default;
	}

	/**
	 * A section setting.
	 *
	 * @param string $section Section.
	 * @param string $key     Key.
	 * @param mixed  $default Default (also used for an empty value).
	 * @return mixed
	 */
	public function opt( $section, $key, $default = '' ) {
		$value = $this->layout['settings'][ 'sgd_' . $section ][ $key ] ?? '';
		if ( is_array( $value ) ) {
			$value = reset( $value );
		}
		return ( '' === $value || null === $value || false === $value && 'show' !== $key ) ? $default : $value;
	}

	/**
	 * Which fonts the page uses: the design's own, or the site's. The WooCommerce default pages start with
	 * the site's.
	 *
	 * @return string design | site.
	 */
	public function fonts() {
		return (string) $this->opt( 'page', 'fonts', empty( $this->design['default'] ) ? 'design' : 'site' );
	}

	/**
	 * Whether a section is shown.
	 *
	 * @param string $section Section.
	 * @return bool
	 */
	public function show( $section ) {
		$values = $this->layout['settings'][ 'sgd_' . $section ] ?? array();
		return ! array_key_exists( 'show', (array) $values ) || ! empty( $values['show'] );
	}

	/**
	 * Lines of a text setting.
	 *
	 * @param string $section Section.
	 * @param string $key     Key.
	 * @return array
	 */
	public function lines( $section, $key ) {
		return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $this->opt( $section, $key ) ) ) ) );
	}

	/**
	 * Section heading: the owner's, or the section's usual one.
	 *
	 * @param string $section  Section.
	 * @param string $fallback Usual heading.
	 * @return string
	 */
	public function heading( $section, $fallback ) {
		return (string) $this->opt( $section, 'heading', $fallback );
	}

	/**
	 * Whether the design has a module slot.
	 *
	 * @param string $slot Slot.
	 * @return bool
	 */
	public function has_slot( $slot ) {
		return in_array( $slot, (array) ( $this->design['slots'] ?? array() ), true );
	}

	/**
	 * A checked colour.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function color( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		return preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9.,\s%]+\)|transparent)$/', $value ) ? $value : '';
	}

	/* ---------------------------------------------------------------------
	 * Wrapper and styles
	 * ------------------------------------------------------------------- */

	/**
	 * The page's accent colour: the owner's, else the design's.
	 *
	 * @return string
	 */
	public function accent() {
		$accent = self::color( $this->opt( 'page', 'accent' ) );
		return $accent ? $accent : self::color( $this->design['style']['accent'] ?? '' );
	}

	/**
	 * Load the design styles, script and fonts.
	 *
	 * @return void
	 */
	public function enqueue() {
		$url = SHOPGLUT_URL . 'includes/designs/assets/';
		$dir = SHOPGLUT_PATH . 'includes/designs/assets/';
		wp_enqueue_style( 'shopglut-design', $url . 'design.css', array(), filemtime( $dir . 'design.css' ) );
		wp_enqueue_style( 'shopglut-design-woo', $url . 'design-woo.css', array( 'shopglut-design' ), filemtime( $dir . 'design-woo.css' ) );
		wp_enqueue_script( 'shopglut-design', $url . 'design.js', array(), filemtime( $dir . 'design.js' ), true );
		$fonts = (string) ( $this->design['style']['fonts'] ?? '' );
		if ( 'site' !== $this->fonts() && 0 === strpos( $fonts, 'https://fonts.googleapis.com/' ) ) {
			wp_enqueue_style( 'shopglut-design-font-' . md5( $fonts ), $fonts, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- external font sheet.
		}
	}

	/**
	 * Opening wrapper.
	 *
	 * @return string
	 */
	public function open() {
		$style = (array) ( $this->design['style'] ?? array() );
		$vars  = array();
		$acc   = $this->accent();
		if ( $acc ) {
			$vars['--acc'] = $acc;
		}
		if ( 'site' !== $this->fonts() ) {
			foreach ( array(
				'hf' => '--hf',
				'bf' => '--bf',
			) as $key => $var ) {
				$font = preg_replace( '/[^A-Za-z0-9 \-]/', '', (string) ( $style[ $key ] ?? '' ) );
				if ( $font ) {
					$vars[ $var ] = "'" . $font . "'";
				}
			}
		} else {
			$vars['--hf'] = 'inherit';
			$vars['--bf'] = 'inherit';
		}
		foreach ( array( 'paper', 'ink', 'stone', 'soft', 'line' ) as $key ) {
			$value = self::color( $this->opt( 'page', $key ) );
			if ( $value ) {
				$vars[ '--' . $key ] = $value;
			}
		}
		if ( '' !== $this->opt( 'page', 'radius' ) ) {
			$vars['--r'] = (int) $this->opt( 'page', 'radius' ) . 'px';
		}
		if ( $this->opt( 'page', 'width' ) ) {
			$vars['--sgd-width'] = (int) $this->opt( 'page', 'width' ) . 'px';
		}
		$css = '';
		foreach ( $vars as $var => $value ) {
			$css .= $var . ':' . $value . ';';
		}
		// The WooCommerce default pages leave these two to the theme until the owner sets them.
		$css .= isset( $vars['--paper'] ) ? 'background:var(--paper);' : '';
		$css .= isset( $vars['--ink'] ) ? 'color:var(--ink);' : '';
		if ( $this->opt( 'page', 'font_size' ) ) {
			$css .= 'font-size:' . (int) $this->opt( 'page', 'font_size' ) . 'px;';
		}
		$kind    = $this->design['kind'];
		$classes = array( 'sg-design', 'sgt', 'sg-clip', 'sgt-' . $kind, 'sgd-l' . (int) $this->layout['id'] );
		if ( ! empty( $this->design['default'] ) ) {
			$classes[] = 'sgd-woo-default';
		}
		if ( ! empty( $this->r['dark'] ) ) {
			$classes[] = 'sgt-dark';
		}
		foreach ( array( 'layout', 'items', 'secstyle', 'sumstyle', 'pay', 'shipstyle', 'navstyle', 'auth' ) as $key ) {
			if ( ! empty( $this->r[ $key ] ) ) {
				$classes[] = 'sgd-' . $key . '-' . sanitize_html_class( $this->r[ $key ] );
			}
		}
		foreach ( array( 'numbered', 'compact', 'saved', 'footcards' ) as $key ) {
			if ( ! empty( $this->r[ $key ] ) ) {
				$classes[] = 'sgd-is-' . $key;
			}
		}
		/**
		 * Classes of a design page. Module designs add theirs here.
		 *
		 * @param array                $classes Classes.
		 * @param ShopGlut_Design_View $view    View.
		 */
		$classes = (array) apply_filters( 'shopglut_design_classes', $classes, $this );

		return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-design="' . esc_attr( $this->design['id'] ) . '" style="' . esc_attr( $css ) . '">';
	}

	/**
	 * Closing wrapper, with the section styles.
	 *
	 * @return string
	 */
	public function close() {
		return $this->section_css() . '</div>';
	}

	/**
	 * CSS of the section settings.
	 *
	 * @return string
	 */
	public function section_css() {
		$root = '.sg-design.sgd-l' . (int) $this->layout['id'];
		$css  = '';
		foreach ( ShopGlut_Designs::sections( $this->design['kind'] ) as $key => $info ) {
			$selectors = array_map( 'trim', explode( ',', $info[1] ) );
			$base      = array();
			foreach ( $selectors as $selector ) {
				$base[] = $root . ' ' . $selector;
			}
			$target = implode( ',', $base );
			if ( ! $this->show( $key ) ) {
				$css .= $target . '{display:none!important}';
				continue;
			}
			$rules = '';
			$text  = self::color( $this->opt( $key, 'text' ) );
			if ( $text ) {
				$rules .= '--ink:' . $text . ';--stone:' . $text . ';color:' . $text . '!important;';
			}
			$bg = self::color( $this->opt( $key, 'bg' ) );
			if ( $bg ) {
				$rules .= 'background:' . $bg . '!important;';
			}
			$accent = self::color( $this->opt( $key, 'accent' ) );
			if ( $accent ) {
				$rules .= '--acc:' . $accent . ';--acc-d:color-mix(in srgb,' . $accent . ' 80%,#000);--tint:color-mix(in srgb,' . $accent . ' 8%,var(--paper));';
			}
			if ( $this->opt( $key, 'size' ) ) {
				$rules .= 'font-size:' . (int) $this->opt( $key, 'size' ) . 'px!important;';
				$css   .= implode( ',', array_map( static function ( $s ) {
					return $s . ' :is(h1,h2,h3,p,a,li,dt,dd,td,th,label,button,.price,.amount,span,.product_meta,.share)';
				}, $base ) ) . '{font-size:inherit!important}';
			}
			if ( '' !== $this->opt( $key, 'pad' ) ) {
				// The title keeps the page's side space.
				$rules .= ( 'title_area' === $key ? 'padding-block:' : 'padding:' ) . (int) $this->opt( $key, 'pad' ) . 'px!important;';
			}
			if ( '' !== $this->opt( $key, 'gap' ) ) {
				$rules .= 'margin-top:' . (int) $this->opt( $key, 'gap' ) . 'px!important;';
			}
			if ( '' !== $this->opt( $key, 'radius' ) ) {
				$rules .= '--r:' . (int) $this->opt( $key, 'radius' ) . 'px;border-radius:var(--r)!important;';
			}
			if ( $rules ) {
				$css .= $target . '{' . $rules . '}';
			}
			// The Urgency module colours its own lines; a colour chosen for the section wins.
			if ( 'urgency' === $key && ( $text || $accent ) ) {
				$css .= $target . ' :is(.sg-countdown,.sg-low-stock){color:' . ( $text ? $text : $accent ) . '!important}';
			}
			// Page numbers look as the theme draws them until the owner picks a colour.
			if ( $accent && 'pager' === $key ) {
				$css .= $target . ' .page-numbers.current{background:' . $accent . '!important;border-color:' . $accent . '!important;color:#fff!important}' . $target . ' a.page-numbers:hover{color:' . $accent . '!important}';
			}
		}
		return $css ? '<style>' . wp_strip_all_tags( $css ) . '</style>' : '';
	}

	/* ---------------------------------------------------------------------
	 * Shared parts
	 * ------------------------------------------------------------------- */

	/**
	 * Line icon.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'cart'  => '<path d="M3 4h2l2.4 11h10.2L20 7H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/>',
			'bag'   => '<path d="M5 8h14l-1 12H6zM9 8V6a3 3 0 0 1 6 0v2"/>',
			'truck' => '<path d="M3 6h11v10H3zM14 9h4l3 3.500V16h-7"/><circle cx="7" cy="18" r="1.700"/><circle cx="17" cy="18" r="1.700"/>',
			'back'  => '<path d="M4 10h11a5 5 0 0 1 0 10h-4M4 10l4-4M4 10l4 4"/>',
			'lock'  => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
			'chat'  => '<path d="M4 5h16v11H9l-5 4z"/>',
			'check' => '<path d="M4 12.500l5 5L20 6.500"/>',
			'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4.500 4.200-6 8-6s7 1.500 8 6"/>',
			'box'   => '<path d="M12 3l9 4.500v9L12 21l-9-4.500v-9zM3 7.500l9 4.500 9-4.500M12 12v9"/>',
			'gift'  => '<path d="M4 10h16v10H4zM3 7h18v3H3zM12 7v13M12 7c-5 0-5-5-2-4s2 4 2 4zm0 0c5 0 5-5 2-4s-2 4-2 4z"/>',
			'pin'   => '<path d="M12 21s7-6 7-11.500a7 7 0 0 0-14 0C5 15 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
			'card'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',
		);
		return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . ( $paths[ $name ] ?? $paths['check'] ) . '</svg>';
	}

	/**
	 * Page title area in the design's style.
	 *
	 * @param string $title Title.
	 * @param string $sub   Text under it.
	 * @param string $image Photo for the photo style.
	 * @return string
	 */
	public function title_area( $title, $sub = '', $image = '' ) {
		$kind = $this->r( 'title', 'centre' );
		if ( 'hidden' === $kind || ! $this->show( 'title_area' ) ) {
			return '';
		}
		$crumbs = '';
		if ( function_exists( 'woocommerce_breadcrumb' ) ) {
			ob_start();
			woocommerce_breadcrumb(
				array(
					'wrap_before' => '<nav class="crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'shopglut' ) . '">',
					'wrap_after'  => '</nav>',
					'delimiter'   => '<i>/</i>',
				)
			);
			$crumbs = ob_get_clean();
		}
		$h = '<h1>' . esc_html( $title ) . '</h1>';
		$s = $sub ? '<p>' . esc_html( $sub ) . '</p>' : '';
		if ( 'crumbs' === $kind ) {
			// The breadcrumb is the title to look at; a product prints its name itself, other pages need a heading for search engines and screen readers.
			$name = 'product' === $this->design['kind'] ? '' : '<h1 class="sgd-sr">' . esc_html( $title ) . '</h1>';
			return '<div class="wrap crumbline">' . $name . $crumbs . $s . '</div>';
		}
		if ( 'woo' === $kind ) {
			return '<div class="wrap pagehead">' . $crumbs . $h . $s . '</div>';
		}
		if ( 'none' === $kind ) {
			return '<div class="wrap pagehead">' . $h . $s . '</div>';
		}
		if ( 'split' === $kind ) {
			return '<header class="ta ta-split"><div class="wrap">' . ( $s ? '<div>' . $h . $s . '</div>' : $h ) . $crumbs . '</div></header>';
		}
		if ( 'photo' === $kind ) {
			$img = $image ? '<img src="' . esc_url( $image ) . '" alt="">' : '';
			return '<header class="ta ta-photo' . ( $image ? '' : ' ta-nophoto' ) . '">' . $img . '<div class="wrap">' . $h . $s . $crumbs . '</div></header>';
		}
		if ( 'band' === $kind || 'soft' === $kind ) {
			return '<header class="ta ta-' . $kind . '"><div class="wrap">' . $crumbs . $h . $s . '</div></header>';
		}
		return '<header class="ta ta-centre"><div class="wrap">' . $h . $s . $crumbs . '</div></header>';
	}

	/**
	 * Store promises strip, from the owner's lines "Title | text".
	 *
	 * @param string $kind row | col.
	 * @return string
	 */
	public function perks( $kind = 'row' ) {
		$lines = $this->lines( 'perks', 'perk_lines' );
		if ( ! $lines || ! $this->show( 'perks' ) ) {
			return '';
		}
		$icons = array( 'truck', 'back', 'lock', 'chat' );
		$out   = '';
		foreach ( $lines as $i => $line ) {
			$part = array_map( 'trim', explode( '|', $line, 2 ) );
			$out .= '<li>' . self::icon( $icons[ $i % 4 ] ) . '<span><b>' . esc_html( $part[0] ) . '</b>' . ( isset( $part[1] ) ? '<small>' . esc_html( $part[1] ) . '</small>' : '' ) . '</span></li>';
		}
		return '<section class="sec sgd-perks"><div class="wrap"><ul class="perks perks-' . esc_attr( $kind ) . '">' . $out . '</ul></div></section>';
	}

	/**
	 * A titled page section.
	 *
	 * @param string $title Heading.
	 * @param string $body  HTML.
	 * @param string $class Class.
	 * @return string
	 */
	public function section( $title, $body, $class = '' ) {
		if ( '' === trim( $body ) ) {
			return '';
		}
		return '<section class="sec ' . esc_attr( $class ) . '"><div class="wrap"><div class="shead shead-left"><h2>' . esc_html( $title ) . '</h2></div>' . $body . '</div></section>';
	}

	/**
	 * Run a WooCommerce hook without some of its default callbacks, so only what plugins and modules
	 * added is printed (the design prints the default parts itself).
	 *
	 * @param string $hook   Hook.
	 * @param array  $remove Default callbacks to leave out.
	 * @return string
	 */
	public static function hook_extras( $hook, $remove ) {
		$put_back = array();
		foreach ( $remove as $callback ) {
			$priority = has_action( $hook, $callback );
			if ( false !== $priority ) {
				remove_action( $hook, $callback, $priority );
				$put_back[] = array( $callback, $priority );
			}
		}
		ob_start();
		do_action( $hook );
		$out = trim( ob_get_clean() );
		foreach ( $put_back as $item ) {
			add_action( $hook, $item[0], $item[1] );
		}
		return $out;
	}

	/**
	 * Add to cart control of a product card.
	 *
	 * @param WC_Product $p     Product.
	 * @param string     $class Button classes.
	 * @param string     $inner Button content ('' for the product's own button text).
	 * @return string
	 */
	public static function add_button( $p, $class = 'btn sm', $inner = '' ) {
		$ajax = $p->is_purchasable() && $p->is_in_stock() && $p->supports( 'ajax_add_to_cart' );
		return sprintf(
			'<a href="%1$s" data-quantity="1" data-product_id="%2$d" data-product_sku="%3$s" class="%4$s%5$s" rel="nofollow" aria-label="%6$s">%7$s</a>',
			esc_url( $p->add_to_cart_url() ),
			(int) $p->get_id(),
			esc_attr( $p->get_sku() ),
			esc_attr( $class . ' product_type_' . $p->get_type() ),
			$ajax ? ' add_to_cart_button ajax_add_to_cart' : '',
			esc_attr( wp_strip_all_tags( $p->add_to_cart_description() ) ),
			$inner ? $inner : esc_html( $p->add_to_cart_text() )
		);
	}

	/**
	 * Star rating from the product's real reviews ('' without reviews).
	 *
	 * @param WC_Product $p Product.
	 * @return string
	 */
	public static function stars( $p ) {
		$average = (float) $p->get_average_rating();
		if ( $average <= 0 ) {
			return '';
		}
		$full = (int) round( $average );
		/* translators: %s: rating */
		return '<span class="stars" role="img" aria-label="' . esc_attr( sprintf( __( 'Rated %s out of 5', 'shopglut' ), $average ) ) . '">' . str_repeat( '★', $full ) . '<i>' . str_repeat( '★', 5 - $full ) . '</i></span>';
	}

	/**
	 * Sale percentage of a product (0 when it is not on sale).
	 *
	 * @param WC_Product $p Product.
	 * @return int
	 */
	public static function off( $p ) {
		if ( ! $p->is_on_sale() || $p->is_type( 'variable' ) || $p->is_type( 'grouped' ) ) {
			return 0;
		}
		$regular = (float) $p->get_regular_price();
		return $regular > 0 ? (int) round( ( 1 - (float) $p->get_price() / $regular ) * 100 ) : 0;
	}

	/**
	 * What other plugins and modules add to a product card (wishlist, quick view, compare, badges…).
	 *
	 * @param WC_Product $p Product.
	 * @return string
	 */
	public function card_extras( $p ) {
		$old_product        = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
		$GLOBALS['product'] = $p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$out  = self::hook_extras( 'woocommerce_after_shop_loop_item', array( 'woocommerce_template_loop_product_link_close', 'woocommerce_template_loop_add_to_cart' ) );
		$out .= ShopGlut_Slots::draw( 'card_wishlist', $p );
		/**
		 * Module buttons of a product card. A module prints only for a slot the design has.
		 *
		 * @param string               $html Buttons.
		 * @param WC_Product           $p    Product.
		 * @param ShopGlut_Design_View $view View.
		 */
		$out                .= (string) apply_filters( 'shopglut_design_card_actions', '', $p, $this );
		$GLOBALS['product'] = $old_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		return '' === $out ? '' : '<div class="sgd-card-extras">' . $out . '</div>';
	}

	/**
	 * A product card in one of the designs' card styles.
	 *
	 * @param WC_Product $p     Product.
	 * @param string     $style centre | overlay | button | framed | minimal | pill.
	 * @return string
	 */
	public function card( $p, $style = 'minimal' ) {
		$link  = esc_url( $p->get_permalink() );
		$off   = self::off( $p );
		$badge = $off ? '<span class="badge">-' . $off . '%</span>' : ( $p->is_on_sale() ? '<span class="badge">' . esc_html__( 'Sale', 'shopglut' ) . '</span>' : '' );
		if ( ! $p->is_in_stock() ) {
			$badge = '<span class="badge">' . esc_html__( 'Sold out', 'shopglut' ) . '</span>';
		}
		// The Badges module replaces the design's own sale and sold out flag.
		if ( ShopGlut_Slots::controls( 'card_badges' ) ) {
			$badge = ShopGlut_Slots::draw( 'card_badges', $p, 'image' );
		}
		$extras = $this->card_extras( $p );
		$pic    = '<div class="pic"><a href="' . $link . '" tabindex="-1" aria-hidden="true">' . $p->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) . '</a>' . $badge . $extras;
		$name   = ShopGlut_Slots::draw( 'card_badges', $p, 'title' ) . '<h3><a href="' . $link . '">' . esc_html( $p->get_name() ) . '</a></h3>';
		$terms  = get_the_terms( $p->get_id(), 'product_cat' );
		$cat    = ( $terms && ! is_wp_error( $terms ) ) ? '<small>' . esc_html( $terms[0]->name ) . '</small>' : '';
		$price  = '<span class="price">' . $p->get_price_html() . '</span>';
		$stars  = self::stars( $p );
		$add    = self::add_button( $p );
		$open   = '<article class="pc pc-' . esc_attr( $style ) . ' product" data-product="' . (int) $p->get_id() . '">';

		switch ( $style ) {
			case 'centre':
				$html = $pic . '<div class="slide">' . $add . '</div></div><div class="pb">' . $cat . $name . $stars . $price . '</div>';
				break;
			case 'overlay':
				$html = $pic . '<div class="cap">' . $cat . $name . $price . self::add_button( $p, 'round', self::icon( 'bag' ) ) . '</div></div>';
				break;
			case 'button':
				$html = $pic . '</div><div class="pb">' . $name . $stars . $price . $add . '</div>';
				break;
			case 'framed':
				$offer = $off ? sprintf( /* translators: %d: percent */ __( 'Save %d%% now', 'shopglut' ), $off ) : '';
				$rate  = $p->get_average_rating() > 0 ? '<span class="rate">★ ' . esc_html( number_format_i18n( (float) $p->get_average_rating(), 1 ) ) . '</span>' : '';
				$html  = $pic . $rate . '</div><div class="pb">' . $cat . $name . $price . ( $offer ? '<p class="offer">' . esc_html( $offer ) . '</p>' : '' ) . $add . '</div>';
				break;
			case 'pill':
				$chip = $p->get_average_rating() > 0 ? '<span class="chip">★ ' . esc_html( number_format_i18n( (float) $p->get_average_rating(), 1 ) ) . '</span>' : '';
				$html = $pic . '</div><div class="pb"><div class="row">' . $cat . $chip . '</div>' . $name . '<div class="row">' . $price . self::add_button( $p, 'sq', '+' ) . '</div></div>';
				break;
			default:
				$html = $pic . '</div><div class="pb">' . $name . $cat . $price . $add . '</div>';
		}
		return $open . $html . self::card_footer( $p ) . '</article>';
	}

	/**
	 * What modules add under a product card (swatches; brand, countdown and stock when switched on for shop cards).
	 *
	 * @param WC_Product $p Product.
	 * @return string
	 */
	public static function card_footer( $p ) {
		/**
		 * Content under a product card of a page design.
		 *
		 * @param string     $html HTML.
		 * @param WC_Product $p    Product.
		 */
		$html = (string) apply_filters( 'shopglut_design_card_footer', '', $p );
		foreach ( array( 'brands' => 'card_brand', 'urgency' => 'card_notes' ) as $id => $method ) {
			$module = shopglut_module_enabled( $id ) && ! ShopGlut_Design_Modules::hidden( $id ) ? ShopGlut_Modules::instance()->get( $id ) : null;
			$html  .= $module ? $module->$method( $p ) : '';
		}
		return $html;
	}

	/**
	 * A grid of cards.
	 *
	 * @param array  $products Products.
	 * @param string $style    Card style.
	 * @param int    $cols     Columns.
	 * @return string
	 */
	public function grid( $products, $style, $cols = 4 ) {
		$out = '';
		foreach ( $products as $p ) {
			if ( $p instanceof WC_Product && $p->is_visible() ) {
				$out .= $this->card( $p, $style );
			}
		}
		return $out ? '<div class="grid g' . (int) $cols . '">' . $out . '</div>' : '';
	}

	/**
	 * Products from IDs.
	 *
	 * @param array $ids IDs.
	 * @return array
	 */
	public static function products( $ids ) {
		return array_filter( array_map( 'wc_get_product', array_filter( array_map( 'absint', (array) $ids ) ) ) );
	}
}
