<?php
/**
 * Shop, category, tag and product search pages of a design. Products come from WooCommerce's main query;
 * filtering uses the query arguments WooCommerce itself reads (price, rating, attributes, sorting).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Design_Shop class.
 */
class ShopGlut_Design_Shop extends ShopGlut_Design_View {

	/**
	 * The whole page (inside the theme's header and footer).
	 *
	 * @return string
	 */
	public function render() {
		$side    = $this->show( 'filters' ) ? (string) $this->r( 'side', '' ) : '';
		$title   = woocommerce_page_title( false );
		$term    = is_product_taxonomy() ? get_queried_object() : null;
		$image   = $term ? (string) wp_get_attachment_url( (int) get_term_meta( $term->term_id, 'thumbnail_id', true ) ) : '';
		$sub     = $term ? wp_strip_all_tags( $term->description ) : '';
		$filters = (array) $this->r( 'filters', array( 'cats', 'price', 'rating' ) );

		ob_start();
		woocommerce_output_all_notices();
		$notices = ob_get_clean();

		// The Shop Filters module takes the design's filter place over when it has a filter set for this page.
		$this->module_filters = ShopGlut_Slots::controls( 'filters' );
		// A design without a filter place of its own can open a column for the module's filters.
		if ( ! $side && $this->module_filters && $this->show( 'filters' ) ) {
			// A layout with filter dropdowns gets a drawer; any other opens a column on the left.
			$side = (string) $this->r( 'module_side', 'dropdowns' === $this->r( 'toolbar', '' ) ? '' : 'left' );
		}

		$body  = $this->promo( (string) $this->r( 'promo_in', '' ) );
		$body .= $this->toolbar();
		if ( $this->has_drawer( $side ) ) {
			$body .= '<div class="drawer" hidden>' . ShopGlut_Slots::draw( 'filters' ) . '</div>';
		}
		$body .= $this->listing();

		$html  = $this->open();
		$html .= $this->title_area( $title, $sub, $image );
		$html .= '<div class="wrap">' . $notices . ShopGlut_Slots::draw( 'brand_header' ) . self::fields( 'archive_top' ) . '</div>';
		// A design without a banner place of its own shows the owner's banner above the products.
		if ( $this->r( 'hero', '' ) || ! $this->r( 'promo_in', '' ) ) {
			$hero  = $this->promo( 'wide' );
			$html .= $hero ? '<div class="wrap herobox">' . $hero . '</div>' : '';
		}
		if ( $this->r( 'catrow', '' ) && $this->show( 'categories' ) ) {
			$html .= $this->category_row( (string) $this->r( 'catrow' ) );
		}

		if ( 'left' === $side || 'right' === $side ) {
			$aside   = '<aside class="sfilters sf-' . esc_attr( $this->r( 'sidestyle', 'plain' ) ) . '">' . $this->filter_area( $filters ) . '</aside>';
			$content = '<div>' . $body . '</div>';
			$html   .= '<div class="wrap shop withfilters ' . esc_attr( $side ) . '">' . self::filter_button() . ( 'left' === $side ? $aside . $content : $content . $aside ) . '</div>';
		} elseif ( 'menu' === $side ) {
			$html .= '<div class="wrap shop withfilters left">' . ( $this->module_filters ? self::filter_button() : '' ) . '<aside class="' . ( $this->module_filters ? 'sfilters sf-plain' : 'catmenu' ) . '">' . ( $this->module_filters ? ShopGlut_Slots::draw( 'filters' ) : $this->category_menu() ) . '</aside><div>' . $body . '</div></div>';
		} elseif ( 'top' === $side ) {
			$html .= '<div class="wrap shop"><div class="topfilters' . ( $this->module_filters ? ' sgd-module-filters' : '' ) . '">' . $this->filter_area( array_slice( $filters, 0, 4 ) ) . '</div>' . $body . '</div>';
		} else {
			$html .= '<div class="wrap shop">' . $body . '</div>';
		}
		foreach ( (array) $this->r( 'below', array() ) as $block ) {
			if ( 'perks' === $block ) {
				$html .= $this->perks( 'row' );
			} elseif ( 'brands' === $block ) {
				$html .= self::brand_strip();
			}
		}
		$fields = self::fields( 'archive_bottom' );
		return $html . ( $fields ? '<div class="wrap">' . $fields . '</div>' : '' ) . $this->perks_default() . $this->close();
	}

	/** Opens the filters on a phone. @return string */
	private static function filter_button() {
		return '<button type="button" class="fbtn sgd-mobile-filters" data-mobile-filters aria-expanded="false">' . esc_html__( 'Filters', 'shopglut' ) . '</button>';
	}

	/** The Custom Fields module's part of a list page. @param string $spot Place. @return string */
	private static function fields( $spot ) {
		$html = ShopGlut_Slots::draw( 'custom_fields', null, $spot );
		return $html ? '<div class="sgd-slot sgd-slot-custom_fields">' . $html . '</div>' : '';
	}

	/** The store's brands, with their logos. @return string */
	private static function brand_strip() {
		$terms = taxonomy_exists( 'product_brand' ) ? get_terms(
			array(
				'taxonomy'   => 'product_brand',
				'hide_empty' => true,
				'number'     => 12,
			)
		) : array();
		$out = '';
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$logo = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			$logo = $logo ? wp_get_attachment_image( $logo, 'medium', false, array( 'alt' => $term->name ) ) : '';
			$out .= '<a href="' . esc_url( get_term_link( $term ) ) . '">' . ( $logo ? $logo : esc_html( $term->name ) ) . '</a>';
		}
		return $out ? '<div class="wrap"><nav class="sgd-brandstrip" aria-label="' . esc_attr__( 'Brands', 'shopglut' ) . '">' . $out . '</nav></div>' : '';
	}

	/**
	 * Whether the Shop Filters module fills the filter place.
	 *
	 * @var bool
	 */
	private $module_filters = false;

	/**
	 * Whether the filters sit in a drawer opened from the toolbar: filter dropdowns cannot hold the module's panel.
	 *
	 * @param string $side Side of the design's filters ('' for none).
	 * @return bool
	 */
	private function has_drawer( $side ) {
		return ! $side && $this->module_filters && $this->show( 'filters' ) && 'dropdowns' === $this->r( 'toolbar', '' );
	}

	/**
	 * Content of the filter place: the module's panel, or the design's own widgets.
	 *
	 * @param array $which Widgets of the design.
	 * @return string
	 */
	private function filter_area( $which ) {
		return $this->module_filters ? ShopGlut_Slots::draw( 'filters' ) : $this->filters( $which );
	}

	/**
	 * Designs without a promises strip of their own still show it when the owner writes one.
	 *
	 * @return string
	 */
	private function perks_default() {
		return in_array( 'perks', (array) $this->r( 'below', array() ), true ) ? '' : $this->perks( 'row' );
	}

	/**
	 * Promotion banner from the owner's text.
	 *
	 * @param string $kind wide | duo | text | ''.
	 * @return string
	 */
	private function promo( $kind ) {
		$title = (string) $this->opt( 'promo', 'promo_title' );
		if ( ! $kind || '' === $title || ! $this->show( 'promo' ) ) {
			return '';
		}
		$text = (string) $this->opt( 'promo', 'promo_text' );
		if ( 'text' === $kind ) {
			$link = esc_url( (string) $this->opt( 'promo', 'promo_link' ) );
			return '<div class="introtext sgd-promo"><h2>' . ( $link ? '<a href="' . $link . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</h2><p>' . esc_html( $text ) . '</p></div>';
		}
		$link    = esc_url( (string) $this->opt( 'promo', 'promo_link', wc_get_page_permalink( 'shop' ) ) );
		$feature = wc_get_products(
			array(
				'limit'    => 1,
				'status'   => 'publish',
				'featured' => true,
			)
		);
		$img = $feature ? $feature[0]->get_image( 'large' ) : '';
		return '<a class="promo promo-wide sgd-promo" href="' . $link . '">' . $img . '<span><small>' . esc_html( $text ) . '</small><b>' . esc_html( $title ) . '</b></span></a>';
	}

	/**
	 * Top categories.
	 *
	 * @param int $number How many.
	 * @return array
	 */
	private static function categories( $number ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'parent'     => 0,
				'number'     => $number,
			)
		);
		return is_wp_error( $terms ) ? array() : $terms;
	}

	/** Category tiles. @param string $kind Style. @return string */
	private function category_row( $kind ) {
		$out = '';
		foreach ( self::categories( 5 ) as $term ) {
			$id   = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			$img  = $id ? wp_get_attachment_image( $id, 'woocommerce_thumbnail' ) : wc_placeholder_img( 'woocommerce_thumbnail' );
			/* translators: %d: products */
			$out .= '<a href="' . esc_url( get_term_link( $term ) ) . '">' . $img . '<b>' . esc_html( $term->name ) . '</b><small>' . esc_html( sprintf( _n( '%d item', '%d items', $term->count, 'shopglut' ), $term->count ) ) . '</small></a>';
		}
		return $out ? '<div class="wrap"><div class="catrow catrow-' . esc_attr( $kind ) . '">' . $out . '</div></div>' : '';
	}

	/** Category rail. @return string */
	private function category_menu() {
		$out = '<a class="' . ( is_shop() ? 'on' : '' ) . '" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'All products', 'shopglut' ) . '</a>';
		foreach ( self::categories( 14 ) as $term ) {
			$out .= '<a class="' . ( is_product_category( $term->term_id ) ? 'on' : '' ) . '" href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
		}
		return $out;
	}

	/** The first page of this listing, without filters. @return string */
	private static function list_url() {
		return strtok( preg_replace( '#/page/\d+/?#', '/', remove_query_arg( array( 'paged', 'product-page' ) ) ), '?' );
	}

	/**
	 * A link of this listing with one filter changed.
	 *
	 * @param string $key   Argument.
	 * @param string $value Value ('' removes it).
	 * @return string
	 */
	private static function filter_url( $key, $value ) {
		$url = remove_query_arg( array( $key, 'paged', 'product-page' ) );
		$url = preg_replace( '#/page/\d+/?#', '/', $url );
		return '' === $value ? $url : add_query_arg( $key, $value, $url );
	}

	/**
	 * Current value of a query argument.
	 *
	 * @param string $key Argument.
	 * @return string
	 */
	private static function arg( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only listing filter.
		return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	/**
	 * Hidden fields that keep the other filters when a form is sent.
	 *
	 * @param array $skip Arguments the form sets itself.
	 * @return string
	 */
	private static function keep_fields( $skip ) {
		$out = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only listing filter.
		foreach ( $_GET as $key => $value ) {
			if ( ! in_array( $key, array_merge( $skip, array( 'paged' ) ), true ) && is_scalar( $value ) ) {
				$out .= '<input type="hidden" name="' . esc_attr( sanitize_key( $key ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $value ) ) ) . '">';
			}
		}
		return $out;
	}

	/**
	 * Filter widgets.
	 *
	 * @param array $which Widget names.
	 * @return string
	 */
	private function filters( $which ) {
		$out = '';
		foreach ( $which as $name ) {
			$body  = '';
			$title = '';
			switch ( $name ) {
				case 'search':
					$title = __( 'Search', 'shopglut' );
					$body  = get_product_search_form( false );
					break;
				case 'cats':
					$title = __( 'Categories', 'shopglut' );
					$list  = wp_list_categories(
						array(
							'taxonomy'   => 'product_cat',
							'title_li'   => '',
							'show_count' => true,
							'hide_empty' => true,
							'depth'      => 2,
							'echo'       => false,
						)
					);
					$body  = '<ul class="catlist">' . $list . '</ul>';
					break;
				case 'checks':
				case 'tags':
					$title = __( 'Popular tags', 'shopglut' );
					$terms = get_terms(
						array(
							'taxonomy'   => 'product_tag',
							'hide_empty' => true,
							'number'     => 10,
							'orderby'    => 'count',
							'order'      => 'DESC',
						)
					);
					foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
						$body .= '<a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
					}
					$body = $body ? '<div class="tags">' . $body . '</div>' : '';
					break;
				case 'price':
					$title = __( 'Filter by price', 'shopglut' );
					$body  = '<form method="get" action="' . esc_url( self::list_url() ) . '" class="sgd-price">' . self::keep_fields( array( 'min_price', 'max_price' ) )
						. '<div class="minmax"><input type="number" min="0" name="min_price" value="' . esc_attr( self::arg( 'min_price' ) ) . '" placeholder="' . esc_attr__( 'Min', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Lowest price', 'shopglut' ) . '">'
						. '<input type="number" min="0" name="max_price" value="' . esc_attr( self::arg( 'max_price' ) ) . '" placeholder="' . esc_attr__( 'Max', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Highest price', 'shopglut' ) . '"></div>'
						. '<button type="submit" class="btn sm">' . esc_html__( 'Apply', 'shopglut' ) . '</button></form>';
					break;
				case 'rating':
					$title = __( 'Rating', 'shopglut' );
					foreach ( array( 5, 4, 3 ) as $n ) {
						$on    = (string) $n === self::arg( 'rating_filter' );
						$body .= '<a class="sgd-check' . ( $on ? ' on' : '' ) . '" href="' . esc_url( self::filter_url( 'rating_filter', $on ? '' : (string) $n ) ) . '" rel="nofollow"><span class="stars">' . str_repeat( '★', $n ) . '<i>' . str_repeat( '★', 5 - $n ) . '</i></span></a>';
					}
					break;
				case 'colour':
				case 'size':
					$slug     = 'colour' === $name ? array( 'color', 'colour' ) : array( 'size' );
					$taxonomy = '';
					foreach ( $slug as $s ) {
						if ( taxonomy_exists( 'pa_' . $s ) ) {
							$taxonomy = 'pa_' . $s;
							break;
						}
					}
					if ( $taxonomy ) {
						$title = wc_attribute_label( $taxonomy );
						$key   = 'filter_' . substr( $taxonomy, 3 );
						$terms = get_terms(
							array(
								'taxonomy'   => $taxonomy,
								'hide_empty' => true,
								'number'     => 16,
							)
						);
						foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
							$on    = self::arg( $key ) === $term->slug;
							$body .= '<a class="' . ( $on ? 'on' : '' ) . '" href="' . esc_url( self::filter_url( $key, $on ? '' : $term->slug ) ) . '" rel="nofollow">' . esc_html( $term->name ) . '</a>';
						}
						$body = $body ? '<div class="tags">' . $body . '</div>' : '';
					}
					break;
				case 'toprated':
					$title = __( 'Top rated', 'shopglut' );
					$ids   = get_posts(
						array(
							'post_type'   => 'product',
							'post_status' => 'publish',
							'numberposts' => 3,
							'fields'      => 'ids',
							'meta_key'    => '_wc_average_rating', // phpcs:ignore WordPress.DB.SlowDBQuery
							'orderby'     => 'meta_value_num',
							'order'       => 'DESC',
						)
					);
					foreach ( self::products( $ids ) as $p ) {
						$body .= '<a class="mini" href="' . esc_url( $p->get_permalink() ) . '">' . $p->get_image( 'woocommerce_gallery_thumbnail' ) . '<span><b>' . esc_html( $p->get_name() ) . '</b>' . self::stars( $p ) . '<span class="price">' . $p->get_price_html() . '</span></span></a>';
					}
					break;
			}
			if ( $body ) {
				$out .= '<div class="widget"><h4>' . esc_html( $title ) . '</h4>' . $body . '</div>';
			}
		}
		return $out;
	}

	/** Result count and sorting, in the design's toolbar style. @return string */
	private function toolbar() {
		$kind = $this->r( 'toolbar', 'plain' );
		$some = woocommerce_product_loop();
		// With no product found, filters that live in the toolbar must stay, or they could not be changed.
		if ( ! $this->show( 'toolbar' ) || ( ! $some && ( 'dropdowns' !== $kind || ! $this->show( 'filters' ) ) ) ) {
			return '';
		}
		$count = '';
		$sort  = '';
		if ( $some ) {
			ob_start();
			woocommerce_result_count();
			$count = ob_get_clean();
			ob_start();
			woocommerce_catalog_ordering();
			$sort = ob_get_clean();
		}
		$mid  = '';
		if ( 'dropdowns' === $kind && ! $this->module_filters && $this->show( 'filters' ) ) {
			foreach ( array( 'cats', 'price', 'rating' ) as $name ) {
				$mid .= '<details class="dd"><summary>' . esc_html( array( 'cats' => __( 'Category', 'shopglut' ), 'price' => __( 'Price', 'shopglut' ), 'rating' => __( 'Rating', 'shopglut' ) )[ $name ] ) . '</summary><div>' . $this->filters( array( $name ) ) . '</div></details>';
			}
			$mid = '<div class="dds">' . $mid . '</div>';
		}
		$drawer = $this->has_drawer( (string) $this->r( 'side', '' ) ) ? '<button type="button" class="fbtn" data-drawer aria-expanded="false">' . esc_html__( 'Filters', 'shopglut' ) . '</button>' : '';
		return '<div class="toolbar' . ( in_array( $kind, array( 'boxed', 'dropdowns' ), true ) ? ' boxed' : '' ) . '">' . ( $mid ? $mid : '<span class="count">' . $count . '</span>' ) . $drawer . $sort . '</div>';
	}

	/** The products of the main query, in the design's listing style, with pagination. @return string */
	private function listing() {
		if ( ! woocommerce_product_loop() ) {
			ob_start();
			do_action( 'woocommerce_no_products_found' );
			return '<div class="sgd-listing">' . ob_get_clean() . '</div>';
		}
		$kind  = $this->r( 'grid', 'grid' );
		$style = $this->r( 'card', 'minimal' );
		$cols  = (int) $this->opt( 'products', 'columns', $this->r( 'cols', 3 ) );
		$items = array();
		wc_set_loop_prop( 'name', 'sgd-shop' );
		while ( have_posts() ) {
			the_post();
			$p = wc_get_product( get_the_ID() );
			if ( $p ) {
				$items[] = $p;
			}
		}
		wp_reset_postdata();

		$out = '';
		foreach ( $items as $p ) {
			$GLOBALS['product'] = $p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			$out               .= $this->item( $p, $kind, $style );
		}
		$wrap = array(
			'list'  => array( '<div class="llist">', '</div>' ),
			'list2' => array( '<div class="llist two">', '</div>' ),
			'metro' => array( '<div class="metro c' . $cols . '">', '</div>' ),
			'tiles' => array( '<div class="grid g' . $cols . ' tight">', '</div>' ),
			'table' => array( '<div class="tscroll"><table class="ordertable"><thead><tr><th></th><th>' . esc_html__( 'Product', 'shopglut' ) . '</th><th>' . esc_html__( 'Rating', 'shopglut' ) . '</th><th>' . esc_html__( 'Price', 'shopglut' ) . '</th><th></th></tr></thead><tbody>', '</tbody></table></div>' ),
		);
		$pair = $wrap[ $kind ] ?? array( '<div class="grid g' . $cols . ' listing">', '</div>' );
		return '<div class="sgd-listing">' . $pair[0] . $out . $pair[1] . '</div>' . $this->pager();
	}

	/**
	 * One product of the listing.
	 *
	 * @param WC_Product $p     Product.
	 * @param string     $kind  Listing style.
	 * @param string     $style Card style.
	 * @return string
	 */
	private function item( $p, $kind, $style ) {
		$link  = esc_url( $p->get_permalink() );
		$name  = '<a href="' . $link . '">' . esc_html( $p->get_name() ) . '</a>';
		$img   = $p->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) );
		$price = '<span class="price">' . $p->get_price_html() . '</span>';
		$stars = self::stars( $p );
		$terms = get_the_terms( $p->get_id(), 'product_cat' );
		$cat   = ( $terms && ! is_wp_error( $terms ) ) ? esc_html( $terms[0]->name ) : '';
		$text  = wp_trim_words( wp_strip_all_tags( $p->get_short_description() ), 20 );
		$open  = ' product" data-product="' . (int) $p->get_id() . '">';
		$flags = '';
		if ( in_array( $kind, array( 'list', 'list2', 'metro', 'raised', 'tiles' ), true ) ) {
			$flags = ShopGlut_Slots::draw( 'card_badges', $p, 'image' );
			$name  = ShopGlut_Slots::draw( 'card_badges', $p, 'title' ) . $name;
		}
		$footer = ShopGlut_Design_View::card_footer( $p );
		switch ( $kind ) {
			case 'list':
				return '<article class="lrow' . $open . '<div class="pic"><a href="' . $link . '">' . $img . '</a>' . $flags . '</div><div><small>' . $cat . '</small><h3>' . $name . '</h3>' . $stars . '<p>' . esc_html( $text ) . '</p></div><div class="lbuy">' . $price . self::add_button( $p ) . $this->card_extras( $p ) . '</div>' . $footer . '</article>';
			case 'list2':
				return '<article class="lrow compact' . $open . '<div class="pic"><a href="' . $link . '">' . $img . '</a>' . $flags . '</div><div><h3>' . $name . '</h3>' . $stars . $price . self::add_button( $p ) . $this->card_extras( $p ) . '</div>' . $footer . '</article>';
			case 'metro':
				return '<article class="tile h' . ( $p->get_id() % 3 ) . $open . '<a href="' . $link . '">' . $img . '<span><b>' . esc_html( $p->get_name() ) . '</b>' . $price . '</span></a>' . $flags . $this->card_extras( $p ) . '' . $footer . '</article>';
			case 'raised':
				return '<article class="raised' . $open . '<div class="pic"><a href="' . $link . '">' . $img . '</a>' . $flags . '</div><h3>' . $name . '</h3><p>' . esc_html( $text ) . '</p><div class="row">' . $price . self::add_button( $p, 'sq', '+' ) . '</div>' . $this->card_extras( $p ) . '' . $footer . '</article>';
			case 'tiles':
				return '<article class="mtile' . $open . '<h3>' . $name . '</h3><small>' . $cat . '</small>' . $price . '<div class="pic"><a href="' . $link . '">' . $img . '</a>' . $flags . '</div>' . self::add_button( $p, 'sq', '+' ) . $this->card_extras( $p ) . $footer . '</article>';
			case 'table':
				$name = ShopGlut_Slots::draw( 'card_badges', $p, 'title' ) . $name;
				return '<tr class="product"><td class="sgd-pic">' . $img . ShopGlut_Slots::draw( 'card_badges', $p, 'image' ) . '</td><td><b>' . $name . '</b><small>' . $cat . '</small></td><td>' . $stars . '</td><td>' . $price . '</td><td>' . self::add_button( $p ) . $this->card_extras( $p ) . '</td></tr>';
			default:
				return $this->card( $p, $style );
		}
	}

	/** Page links, a load more button or loading as you scroll. @return string */
	private function pager() {
		if ( ! $this->show( 'pager' ) || (int) wc_get_loop_prop( 'total_pages' ) < 2 ) {
			return '';
		}
		ob_start();
		woocommerce_pagination();
		$links = ob_get_clean();
		$kind  = $this->r( 'pager', 'pages' );
		if ( 'pages' === $kind ) {
			return '<div class="sgd-pager">' . $links . '</div>';
		}
		// The page links stay for visitors without scripts and for search engines.
		return '<div class="sgd-pager sgd-pager-' . esc_attr( $kind ) . '" data-more="' . esc_attr( $kind ) . '"><div class="loadmore"><button type="button" class="btn ghost" data-load hidden>' . esc_html__( 'Load more products', 'shopglut' ) . '</button></div>' . $links . '</div>';
	}
}
