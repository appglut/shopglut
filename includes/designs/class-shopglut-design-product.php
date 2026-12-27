<?php
/**
 * Single product page of a design, built from the product's real data and WooCommerce's own add to cart
 * form, so variations, swatches, gateways and other plugins keep working.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Design_Product class.
 */
class ShopGlut_Design_Product extends ShopGlut_Design_View {

	/** WooCommerce's own summary parts: the design prints these itself. */
	const CORE_SUMMARY = array(
		'woocommerce_template_single_title',
		'woocommerce_template_single_rating',
		'woocommerce_template_single_price',
		'woocommerce_template_single_excerpt',
		'woocommerce_template_single_add_to_cart',
		'woocommerce_template_single_meta',
		'woocommerce_template_single_sharing',
	);

	/**
	 * Run a WooCommerce template function and return its output.
	 *
	 * @param callable $function Function.
	 * @return string
	 */
	private static function capture( $function ) {
		ob_start();
		call_user_func( $function );
		return trim( ob_get_clean() );
	}

	/**
	 * The whole page.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function render( $product ) {
		if ( post_password_required() ) {
			return $this->open() . '<div class="wrap">' . get_the_password_form() . '</div></div>';
		}
		// WooCommerce's add to cart parts; block themes unhook them.
		foreach ( array( 'simple', 'grouped', 'variable', 'external' ) as $type ) {
			if ( false === has_action( 'woocommerce_' . $type . '_add_to_cart', 'woocommerce_' . $type . '_add_to_cart' ) ) {
				add_action( 'woocommerce_' . $type . '_add_to_cart', 'woocommerce_' . $type . '_add_to_cart', 30 );
			}
		}
		foreach ( array(
			'woocommerce_single_variation'       => 10,
			'woocommerce_single_variation_add_to_cart_button' => 20,
		) as $function => $priority ) {
			if ( false === has_action( 'woocommerce_single_variation', $function ) ) {
				add_action( 'woocommerce_single_variation', $function, $priority );
			}
		}

		$layout = $this->r( 'layout', 'two' );
		$tabs   = $this->tabs( $product );
		$inside = (bool) $this->r( 'tabs_inside', false );
		$info   = '<div class="pinfo summary entry-summary">' . $this->summary( $product ) . ( $inside ? $tabs : '' ) . '</div>';

		switch ( $layout ) {
			case 'reverse':
			case 'sticky-reverse':
				$main = '<div class="pmain two reverse' . ( 'sticky-reverse' === $layout ? ' sticky-info' : '' ) . '">' . $info . $this->gallery( $product ) . '</div>';
				break;
			case 'sticky':
				$main = '<div class="pmain two sticky-info">' . $this->gallery( $product ) . $info . '</div>';
				break;
			case 'three':
			case 'three-acc':
				$main = '<div class="pmain three">' . $this->gallery( $product )
					. '<div class="pinfo summary entry-summary">' . $this->summary( $product, array( 'buy' ) ) . $this->facts . '</div>'
					. '<aside class="buybox summary entry-summary">' . $this->summary( $product, array(), array( 'buy' ) ) . '</aside></div>';
				break;
			case 'wide-top':
				$main = '<div class="pmain widetop">' . $this->gallery( $product ) . '<div class="cols">'
					. '<div class="pinfo summary entry-summary">' . $this->summary( $product, array( 'buy' ) ) . '</div>'
					. '<div class="buybox summary entry-summary">' . $this->summary( $product, array(), array( 'buy' ) ) . '</div></div></div>';
				break;
			case 'centred':
				$main = '<div class="pmain centred">' . $this->gallery( $product ) . $info . '</div>';
				break;
			case 'side-left':
			case 'side-right':
			case 'side-top':
				$side = $this->sidebar( $product );
				$body = '<div><div class="pmain two">' . $this->gallery( $product ) . $info . '</div>' . $tabs . '</div>';
				$tabs = '';
				$main = '<div class="withside ' . ( 'side-left' === $layout ? 'side-left' : 'side-right' ) . '">' . ( 'side-left' === $layout ? $side . $body : $body . $side ) . '</div>';
				break;
			default:
				$main = '<div class="pmain two">' . $this->gallery( $product ) . $info . '</div>';
		}

		$notices = function_exists( 'woocommerce_output_all_notices' ) ? self::capture( 'woocommerce_output_all_notices' ) : '';
		$before  = self::hook_extras( 'woocommerce_before_single_product', array( 'woocommerce_output_all_notices' ) );
		$after   = self::hook_extras( 'woocommerce_after_single_product_summary', array( 'woocommerce_output_product_data_tabs', 'woocommerce_upsell_display', 'woocommerce_output_related_products' ) );

		$html  = $this->open();
		$html .= $this->title_area( $product->get_name(), '', (string) wp_get_attachment_image_url( $product->get_image_id(), 'full' ) );
		$html .= '<div class="wrap woocommerce-notices">' . $notices . $before . '</div>';
		$html .= '<div id="product-' . (int) $product->get_id() . '" class="' . esc_attr( implode( ' ', wc_get_product_class( '', $product ) ) ) . ' sgd-product">';
		$files = static function ( $spot, $slot = 'file_preview' ) use ( $product ) {
			$part = ShopGlut_Slots::draw( $slot, $product, $spot );
			return $part ? '<div class="sgd-slot sgd-slot-' . $slot . '">' . $part . '</div>' : '';
		};
		$html .= '<div class="wrap product-main' . ( $this->show( 'gallery' ) ? '' : ' sgd-nogal' ) . '">' . $main . $files( 'before_tabs' ) . ( $inside ? '' : $tabs ) . $files( 'after_tabs' ) . $files( 'after_tabs', 'custom_fields' ) . $after . '</div>';
		$html .= $this->below( $product ) . '</div>';
		$html .= $this->sticky_bar( $product );
		$html .= self::hook_extras( 'woocommerce_after_single_product', array() );
		return $html . $this->close();
	}

	/**
	 * The summary: sections in the owner's order. Plugins and modules hooked into
	 * woocommerce_single_product_summary print at their usual place between them.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $without Sections to leave out.
	 * @param array      $only    Only these sections (without other plugins' output).
	 * @return string
	 */
	private function summary( $product, $without = array(), $only = array() ) {
		$parts = array();
		foreach ( ShopGlut_Designs::sections( 'product' ) as $key => $info ) {
			if ( ! isset( $info['order'] ) || in_array( $key, $without, true ) || ( $only && ! in_array( $key, $only, true ) ) || ! $this->show( $key ) ) {
				continue;
			}
			$html = trim( (string) call_user_func( array( $this, 'part_' . $key ), $product ) );
			if ( '' !== $html ) {
				$parts[] = array( (int) $this->opt( $key, 'order', $info['order'] ), $key, '<div class="sgd-s sgd-s-' . esc_attr( $key ) . '">' . $html . '</div>' );
			}
		}
		usort(
			$parts,
			static function ( $a, $b ) {
				return $a[0] <=> $b[0];
			}
		);
		$out = $this->with_modules( $product, $parts, $without, $only );
		if ( $only ) {
			return $out;
		}
		$extras = self::hook_extras( 'woocommerce_single_product_summary', self::CORE_SUMMARY );
		/**
		 * Module output of a design's product summary. A module prints only for a slot the design has.
		 *
		 * @param string               $html    Output.
		 * @param WC_Product           $product Product.
		 * @param ShopGlut_Design_View $view    View.
		 */
		$extras .= (string) apply_filters( 'shopglut_design_product_actions', '', $product, $this );
		return $out . ( $extras ? '<div class="sgd-s sgd-s-modules">' . $extras . '</div>' : '' );
	}

	/**
	 * The summary sections with the module parts next to the section each one belongs to. When that section
	 * is empty or hidden, its module parts follow the others, so they are not lost.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $parts   Sections in order: array( order, key, html ).
	 * @param array      $without Sections this column leaves out.
	 * @param array      $only    The only sections of this column.
	 * @return string
	 */
	private function with_modules( $product, $parts, $without, $only ) {
		// section => array( before | after => array( array( slot, spot ) ) ).
		$places = array(
			'name'    => array(
				'before' => array( array( 'badges', 'title' ), array( 'wishlist', 'before-title' ) ),
				'after'  => array( array( 'brands', '' ), array( 'custom_fields', 'after_title' ), array( 'wishlist', 'after-title' ) ),
			),
			'price'   => array( 'after' => array( array( 'custom_fields', 'after_price' ), array( 'wishlist', 'after-price' ) ) ),
			'summary' => array( 'after' => array( array( 'custom_fields', 'after_excerpt' ), array( 'wishlist', 'after-excerpt' ) ) ),
			'buy'     => array(
				'before' => array( array( 'custom_fields', 'before_cart' ), array( 'size_chart', '' ), array( 'wishlist', 'before-cart' ) ),
				'after'  => array( array( 'wishlist', 'after-cart' ), array( 'video', 'summary' ), array( 'file_preview', 'summary' ), array( 'custom_fields', 'after_cart' ) ),
			),
			'details' => array( 'after' => array( array( 'custom_fields', 'after_meta' ), array( 'wishlist', 'after-product-meta' ) ) ),
		);
		$shown = array_column( $parts, 1 );
		$wrap  = function ( $list ) use ( $product ) {
			$out = '';
			foreach ( $list as $item ) {
				$html = ShopGlut_Slots::draw( $item[0], $product, $item[1] );
				if ( '' !== $html ) {
					$out .= '<div class="sgd-slot sgd-slot-' . esc_attr( $item[0] ) . '">' . $html . '</div>';
				}
			}
			return $out;
		};
		$before = array();
		$after  = array();
		$rest   = '';
		foreach ( $places as $section => $sides ) {
			// Each column of the page looks after its own sections only.
			if ( in_array( $section, $without, true ) || ( $only && ! in_array( $section, $only, true ) ) ) {
				continue;
			}
			if ( in_array( $section, $shown, true ) ) {
				$before[ $section ] = isset( $sides['before'] ) ? $wrap( $sides['before'] ) : '';
				$after[ $section ]  = isset( $sides['after'] ) ? $wrap( $sides['after'] ) : '';
			} else {
				$rest .= $wrap( array_merge( $sides['before'] ?? array(), $sides['after'] ?? array() ) );
			}
		}
		$out = '';
		foreach ( $parts as $part ) {
			$out .= ( $before[ $part[1] ] ?? '' ) . $part[2] . ( $after[ $part[1] ] ?? '' );
		}
		return $out . $rest;
	}

	/** Name and rating. @param WC_Product $p Product. @return string */
	protected function part_name( $p ) {
		$terms  = get_the_terms( $p->get_id(), 'product_cat' );
		$kicker = ( $terms && ! is_wp_error( $terms ) ) ? '<small class="kicker">' . esc_html( $terms[0]->name ) . '</small>' : '';
		$rating = '';
		if ( $p->get_review_count() && wc_review_ratings_enabled() ) {
			/* translators: %d: number of reviews */
			$rating = '<div class="rline">' . self::stars( $p ) . ' <a href="#reviews" class="woocommerce-review-link">' . esc_html( sprintf( _n( '%d review', '%d reviews', $p->get_review_count(), 'shopglut' ), $p->get_review_count() ) ) . '</a></div>';
		}
		return $kicker . '<h1 class="product_title entry-title">' . esc_html( $p->get_name() ) . '</h1>' . $rating;
	}

	/** Price. @param WC_Product $p Product. @return string */
	protected function part_price( $p ) {
		$off  = self::off( $p );
		$html = $p->get_price_html();
		/* translators: %d: percent */
		return $html ? '<div class="priceline"><p class="price">' . $html . '</p>' . ( $off ? '<span class="save">' . esc_html( sprintf( __( '%d%% less', 'shopglut' ), $off ) ) . '</span>' : '' ) . '</div>' : '';
	}

	/** Short description. @param WC_Product $p Product. @return string */
	protected function part_summary( $p ) {
		$text = apply_filters( 'woocommerce_short_description', $p->get_short_description() );
		return $text ? '<div class="blurb woocommerce-product-details__short-description">' . wp_kses_post( $text ) . '</div>' : '';
	}

	/** Real sales, sale end and low stock. @param WC_Product $p Product. @return string */
	protected function part_urgency( $p ) {
		$wanted = array_merge( (array) $this->r( 'top', array() ), (array) $this->r( 'mid', array() ) );
		$out    = '';
		if ( in_array( 'hot', $wanted, true ) && $p->get_total_sales() >= 5 ) {
			/* translators: %s: number sold */
			$out .= '<p class="hot">▲ ' . esc_html( sprintf( __( '%s sold so far', 'shopglut' ), number_format_i18n( $p->get_total_sales() ) ) ) . '</p>';
		}
		// The Sale Countdown & Low Stock module takes this place over, so the design does not repeat it.
		if ( ShopGlut_Slots::controls( 'urgency' ) ) {
			return $out . ShopGlut_Slots::draw( 'urgency', $p );
		}
		$to = $p->get_date_on_sale_to();
		if ( in_array( 'countdown', $wanted, true ) && $p->is_on_sale() && $to && $to->getTimestamp() > time() ) {
			$cells = '';
			foreach ( array(
				'days' => __( 'days', 'shopglut' ),
				'hrs'  => __( 'hrs', 'shopglut' ),
				'min'  => __( 'min', 'shopglut' ),
				'sec'  => __( 'sec', 'shopglut' ),
			) as $key => $label ) {
				$cells .= '<span><b data-cd="' . $key . '">00</b>' . esc_html( $label ) . '</span>';
			}
			$out .= '<div class="countdown" data-end="' . (int) $to->getTimestamp() . '"><p>' . esc_html__( 'This price ends in', 'shopglut' ) . '</p><div>' . $cells . '</div></div>';
		}
		if ( in_array( 'stockbar', $wanted, true ) && $p->managing_stock() && $p->is_in_stock() ) {
			$stock = (int) $p->get_stock_quantity();
			if ( $stock > 0 && $stock <= 30 ) {
				/* translators: %d: items left */
				$out .= '<div class="stockbar"><p>' . esc_html( sprintf( __( 'Only %d left in stock', 'shopglut' ), $stock ) ) . '</p><i><u style="width:' . (int) round( min( 100, $stock / 30 * 100 ) ) . '%"></u></i></div>';
			}
		}
		return $out;
	}

	/** WooCommerce's add to cart form. @param WC_Product $p Product. @return string */
	protected function part_buy( $p ) {
		$stock = $p->is_type( 'simple' ) ? '' : wc_get_stock_html( $p );
		$html  = self::capture( 'woocommerce_template_single_add_to_cart' );
		return $html ? '<div class="sgd-buy sgd-buy-' . esc_attr( $this->r( 'buy', 'row' ) ) . '">' . $stock . $html . '</div>' : '';
	}

	/** SKU, categories, tags. @return string */
	protected function part_details() {
		return in_array( 'meta', (array) $this->r( 'blocks', array( 'meta' ) ), true ) ? self::capture( 'woocommerce_template_single_meta' ) : '';
	}

	/** The owner's delivery notes, payment names and highlights. @return string */
	protected function part_assurance() {
		$out   = '';
		$ticks = $this->lines( 'assurance', 'highlights' );
		if ( $ticks ) {
			$out .= '<ul class="ticks"><li>' . implode( '</li><li>', array_map( 'esc_html', $ticks ) ) . '</li></ul>';
		}
		$delivery = $this->lines( 'assurance', 'delivery_lines' );
		if ( $delivery ) {
			$icons = array( 'truck', 'back', 'box' );
			$out  .= '<ul class="deliv">';
			foreach ( $delivery as $i => $line ) {
				$out .= '<li>' . self::icon( $icons[ $i % 3 ] ) . ' ' . esc_html( $line ) . '</li>';
			}
			$out .= '</ul>';
		}
		$pay = $this->lines( 'assurance', 'payment_lines' );
		if ( $pay ) {
			$out .= '<fieldset class="trust"><legend>' . esc_html__( 'Ways to pay', 'shopglut' ) . '</legend><span>' . implode( '</span><span>', array_map( 'esc_html', $pay ) ) . '</span></fieldset>';
		}
		return $out;
	}

	/** Share links. @param WC_Product $p Product. @return string */
	protected function part_share( $p ) {
		$out = '';
		if ( in_array( 'share', (array) $this->r( 'end', array( 'share' ) ), true ) ) {
			$url   = rawurlencode( get_permalink( $p->get_id() ) );
			$title = rawurlencode( $p->get_name() );
			$out  .= '<div class="share">' . esc_html__( 'Share:', 'shopglut' )
				. ' <a href="https://www.facebook.com/sharer/sharer.php?u=' . $url . '" target="_blank" rel="noopener nofollow">Facebook</a>'
				. ' <a href="https://wa.me/?text=' . $title . '%20' . $url . '" target="_blank" rel="noopener nofollow">WhatsApp</a>'
				. ' <a href="mailto:?subject=' . $title . '&amp;body=' . $url . '">' . esc_html__( 'Email', 'shopglut' ) . '</a></div>';
		}
		ob_start();
		do_action( 'woocommerce_share' );
		return $out . ob_get_clean();
	}

	/**
	 * Gallery in the design's arrangement.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private function gallery( $product ) {
		if ( ! $this->show( 'gallery' ) ) {
			return '';
		}
		$kind = $this->r( 'gallery', 'bottom' );
		$ids  = array_values( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) );
		$off  = self::off( $product );
		$flag = $off ? '<span class="badge">-' . $off . '%</span>' : ( $product->is_on_sale() ? '<span class="badge onsale">' . esc_html__( 'Sale', 'shopglut' ) . '</span>' : '' );
		if ( ShopGlut_Slots::controls( 'badges' ) ) {
			$flag = ShopGlut_Slots::draw( 'badges', $product, 'image' );
		}
		$flag .= self::hook_extras( 'woocommerce_before_single_product_summary', array( 'woocommerce_show_product_sale_flash', 'woocommerce_show_product_images' ) );
		$heart = ShopGlut_Slots::draw( 'wishlist', $product, 'on-image' );
		$flag .= $heart ? '<div class="sgd-gallery-heart">' . $heart . '</div>' : '';
		// A video gallery from a module takes the place of the design's pictures; badges stay on it.
		$own = ShopGlut_Slots::draw( 'video', $product, 'replace' );
		if ( $own ) {
			return '<div class="sgd-media sgd-own-gallery">' . preg_replace_callback(
				'/<div class="sg-stage">/',
				static function ( $found ) use ( $flag ) {
					return $found[0] . $flag;
				},
				$own,
				1
			) . '</div>';
		}
		$video = ShopGlut_Slots::draw( 'video', $product, 'gallery' );
		// Pictures and preview files in one gallery, from the File Preview module; a video stays under it.
		$own = ShopGlut_Slots::draw( 'file_preview', $product, 'replace' );
		if ( $own ) {
			return '<div class="sgd-media"><div class="sgd-files-gallery">' . $flag . $own . '</div>' . $video . '</div>';
		}

		if ( ! $ids ) {
			$stage = '<div class="stage" data-stage><img src="' . esc_url( wc_placeholder_img_src( 'woocommerce_single' ) ) . '" alt="' . esc_attr( $product->get_name() ) . '">' . $flag . '</div>';
			return '<div class="sgd-media"><div class="gal gal-single images">' . $stage . '</div>' . $video . '</div>';
		}
		$figure = static function ( $id, $size ) {
			return '<a href="' . esc_url( (string) wp_get_attachment_image_url( $id, 'full' ) ) . '" data-zoom>' . wp_get_attachment_image( $id, $size ) . '</a>';
		};
		// Grids and strips need several photos; with one photo every arrangement is one large picture.
		if ( in_array( $kind, array( 'grid', 'stack', 'mosaic', 'row' ), true ) && count( $ids ) > 1 ) {
			$out = '';
			foreach ( $ids as $i => $id ) {
				$out .= '<figure' . ( 0 === $i ? ' data-stage' : '' ) . '>' . $figure( $id, 'woocommerce_single' ) . ( 0 === $i ? $flag : '' ) . '</figure>';
			}
			return '<div class="sgd-media"><div class="gal gal-' . esc_attr( $kind ) . ' images">' . $out . '</div>' . $video . '</div>';
		}
		$stage  = '<div class="stage" data-stage>' . $figure( $ids[0], 'woocommerce_single' ) . $flag . '</div>';
		$thumbs = '';
		// Also on a design with one large picture: shoppers must be able to reach the other photos.
		if ( count( $ids ) > 1 ) {
			foreach ( $ids as $i => $id ) {
				$thumbs .= '<button type="button" class="' . ( 0 === $i ? 'on' : '' ) . '" data-thumb="' . esc_url( (string) wp_get_attachment_image_url( $id, 'woocommerce_single' ) ) . '" data-full="' . esc_url( (string) wp_get_attachment_image_url( $id, 'full' ) ) . '">' . wp_get_attachment_image( $id, 'woocommerce_gallery_thumbnail' ) . '</button>';
			}
			$thumbs = '<div class="thumbs">' . $thumbs . '</div>';
		}
		$class = ! $thumbs ? 'single' : ( in_array( $kind, array( 'left', 'right', 'bottom' ), true ) ? $kind : 'bottom' );
		$gallery = '<div class="gal gal-' . esc_attr( $class ) . ' images">' . $stage . $thumbs . '</div>';
		return $video ? '<div class="sgd-media">' . $gallery . $video . '</div>' : $gallery;
	}

	/**
	 * The folded description and facts of the accordion column.
	 *
	 * @var string
	 */
	private $facts = '';

	/**
	 * Tabs as folds, the first one open.
	 *
	 * @param array $panes Lists of key, title, body.
	 * @return string
	 */
	private static function accordion( $panes ) {
		$out = '';
		foreach ( $panes as $i => $pane ) {
			$out .= '<details id="tab-' . esc_attr( $pane[0] ) . '"' . ( 0 === $i ? ' open' : '' ) . '><summary>' . wp_kses_post( $pane[1] ) . '</summary><div>' . $pane[2] . '</div></details>';
		}
		return '<div class="sgd-tabs acc">' . $out . '</div>';
	}

	/**
	 * Description, details, reviews and every tab plugins add, in the design's tab style.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private function tabs( $product ) {
		$kind = $this->r( 'tabs', 'underline' );
		if ( ! $kind || ! $this->show( 'tabs' ) ) {
			return '';
		}
		$tabs = apply_filters( 'woocommerce_product_tabs', array() );
		if ( function_exists( 'woocommerce_sort_product_tabs' ) ) {
			uasort(
				$tabs,
				static function ( $a, $b ) {
					return ( $a['priority'] ?? 50 ) <=> ( $b['priority'] ?? 50 );
				}
			);
		}
		$panes = array();
		foreach ( $tabs as $key => $tab ) {
			if ( empty( $tab['callback'] ) ) {
				continue;
			}
			ob_start();
			call_user_func( $tab['callback'], $key, $tab );
			$body = ob_get_clean();
			if ( 'reviews' === $key ) {
				$body = ShopGlut_Slots::draw( 'reviews', $product ) . $body;
			}
			if ( '' !== trim( $body ) ) {
				$panes[] = array( sanitize_key( $key ), (string) apply_filters( 'woocommerce_product_' . $key . '_tab_title', $tab['title'], $key ), $body );
			}
		}
		if ( ! $panes ) {
			return '';
		}
		// The accordion column folds the description and facts beside the price; the other tabs stay below.
		if ( 'three-acc' === $this->r( 'layout' ) && 'accordion' !== $kind && ! ( class_exists( 'ShopGlut_Product_Tabs_Templates' ) && ShopGlut_Product_Tabs_Templates::active_layout() ) ) {
			$facts = array();
			foreach ( $panes as $i => $pane ) {
				if ( in_array( $pane[0], array( 'description', 'additional_information' ), true ) ) {
					$facts[] = $pane;
					unset( $panes[ $i ] );
				}
			}
			$panes       = array_values( $panes );
			$this->facts = $facts ? self::accordion( $facts ) : '';
			if ( ! $panes ) {
				return '';
			}
		}
		if ( 'desc-media' === $kind ) {
			$media = '';
			foreach ( array_slice( $product->get_gallery_image_ids(), 0, 2 ) as $id ) {
				$media .= wp_get_attachment_image( $id, 'woocommerce_single' );
			}
			if ( $media && 'description' === $panes[0][0] ) {
				$panes[0][2] = '<div class="dsplit"><div>' . $panes[0][2] . '</div><div class="dmedia">' . $media . '</div></div>';
			}
			$kind = 'centre';
		}
		// A Product Tabs design is in use: show tabs, also where this page design folds or stacks them.
		if ( in_array( $kind, array( 'accordion', 'sections' ), true ) && class_exists( 'ShopGlut_Product_Tabs_Templates' ) && ShopGlut_Product_Tabs_Templates::active_layout() ) {
			$kind = 'underline';
		}
		if ( 'accordion' === $kind ) {
			return self::accordion( $panes );
		}
		if ( 'sections' === $kind ) {
			$out = '';
			foreach ( $panes as $pane ) {
				$out .= '<div class="stacksec" id="tab-' . esc_attr( $pane[0] ) . '"><h2>' . wp_kses_post( $pane[1] ) . '</h2><div>' . $pane[2] . '</div></div>';
			}
			return '<div class="sgd-tabs">' . $out . '</div>';
		}
		$heads  = '';
		$bodies = '';
		foreach ( $panes as $i => $pane ) {
			$heads  .= '<button type="button" role="tab" class="' . ( 0 === $i ? 'on' : '' ) . '" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '" data-tab="' . (int) $i . '" data-key="' . esc_attr( $pane[0] ) . '">' . wp_kses_post( $pane[1] ) . '</button>';
			$bodies .= '<div role="tabpanel" class="pane' . ( 0 === $i ? ' on' : '' ) . '" data-pane="' . (int) $i . '" id="tab-' . esc_attr( $pane[0] ) . '">' . $pane[2] . '</div>';
		}
		return '<div class="sgd-tabs tabs tabs-' . esc_attr( $kind ) . '" data-tabs><div class="th" role="tablist">' . $heads . '</div><div class="tb">' . $bodies . '</div></div>';
	}

	/**
	 * Sidebar of the sidebar layouts.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private function sidebar( $product ) {
		$which = (array) $this->r( 'side', array( 'cats', 'perks', 'trending' ) );
		$out   = '';
		if ( in_array( 'cats', $which, true ) ) {
			$list = wp_list_categories(
				array(
					'taxonomy'   => 'product_cat',
					'title_li'   => '',
					'show_count' => true,
					'depth'      => 1,
					'number'     => 8,
					'echo'       => false,
				)
			);
			$out .= '<div class="widget"><h4>' . esc_html__( 'Browse', 'shopglut' ) . '</h4><ul class="catlist">' . $list . '</ul></div>';
		}
		if ( in_array( 'perks', $which, true ) ) {
			$out .= $this->perks( 'col' );
		}
		if ( in_array( 'trending', $which, true ) || in_array( 'banner', $which, true ) ) {
			$rows = '';
			$best = wc_get_products(
				array(
					'limit'   => 5,
					'status'  => 'publish',
					'orderby' => 'popularity',
					// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A short, fixed list of items to leave out.
					'exclude' => array( $product->get_id() ),
				)
			);
			foreach ( $best as $p ) {
				$rows .= '<a class="mini" href="' . esc_url( $p->get_permalink() ) . '">' . $p->get_image( 'woocommerce_gallery_thumbnail' ) . '<span><b>' . esc_html( $p->get_name() ) . '</b>' . self::stars( $p ) . '<span class="price">' . $p->get_price_html() . '</span></span></a>';
			}
			if ( $rows ) {
				$out .= '<div class="widget"><h4>' . esc_html__( 'Popular products', 'shopglut' ) . '</h4>' . $rows . '</div>';
			}
		}
		return '<aside class="pside">' . $out . '</aside>';
	}

	/**
	 * Sections under the product: related, recently viewed and the store promises.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private function below( $product ) {
		$card  = $this->r( 'card', 'minimal' );
		$below = (array) $this->r( 'below', array( 'related' ) );
		$out   = '';
		$ups   = self::products( $product->get_upsell_ids() );
		if ( $ups ) {
			$out .= $this->section( __( 'You may prefer', 'shopglut' ), $this->grid( array_slice( $ups, 0, 4 ), $card ), 'sgd-related' );
		}
		// "Frequently bought together" sits where the design puts it, otherwise above the other sections.
		if ( ! in_array( 'bundle', $below, true ) ) {
			array_unshift( $below, 'bundle' );
		}
		// A design without a promises strip of its own shows the owner's at the end.
		$aside = 0 === strpos( (string) $this->r( 'layout', 'two' ), 'side-' ) && in_array( 'perks', (array) $this->r( 'side', array( 'cats', 'perks', 'trending' ) ), true );
		if ( ! $aside && ! in_array( 'perks', $below, true ) ) {
			$below[] = 'perks';
		}
		foreach ( $below as $block ) {
			if ( 'bundle' === $block ) {
				$bundle = ShopGlut_Slots::draw( 'bought_together', $product );
				$out   .= $bundle ? '<div class="wrap sgd-bundle">' . $bundle . '</div>' : '';
			} elseif ( in_array( $block, array( 'related', 'related5', 'rail' ), true ) && $this->show( 'related' ) ) {
				$count    = 'related' === $block ? 4 : ( 'related5' === $block ? 5 : 8 );
				$products = self::products( wc_get_related_products( $product->get_id(), $count ) );
				$body     = $this->grid( $products, $card, 'related5' === $block ? 5 : 4 );
				if ( 'rail' === $block && $body ) {
					$body = preg_replace( '/^<div class="grid g\d">/', '<div class="rail">', $body );
				}
				$out .= $this->section( $this->heading( 'related', __( 'You may also like', 'shopglut' ) ), $body, 'sgd-related' );
			} elseif ( 'recent' === $block && $this->show( 'recent' ) ) {
				$seen = isset( $_COOKIE['sg_recent'] ) ? array_diff( array_map( 'absint', explode( '.', sanitize_text_field( wp_unslash( $_COOKIE['sg_recent'] ) ) ) ), array( $product->get_id() ) ) : array();
				$out .= $this->section( $this->heading( 'recent', __( 'Recently viewed', 'shopglut' ) ), $this->grid( self::products( array_slice( $seen, 0, 4 ) ), $card ), 'alt sgd-recent' );
			} elseif ( 'perks' === $block ) {
				$out .= $this->perks( 'row' );
			}
		}
		return $out;
	}

	/**
	 * Buy bar that appears once the main button scrolls out of view.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private function sticky_bar( $product ) {
		if ( ! $this->r( 'stickybar', false ) || ! $this->show( 'sticky' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return '';
		}
		return '<div class="stickybar sgd-sticky" hidden>' . $product->get_image( 'woocommerce_gallery_thumbnail' ) . '<span><b>' . esc_html( $product->get_name() ) . '</b><span class="price">' . $product->get_price_html() . '</span></span><button type="button" class="btn" data-sticky-buy>' . esc_html( $product->single_add_to_cart_text() ) . '</button></div>';
	}
}
