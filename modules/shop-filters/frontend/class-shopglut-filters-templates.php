<?php
/**
 * Shop Filters templates: 35 ready filter sets, 15 Free (1-7, 25-32) and 20 Pro (8-24, 33-35). A template is a set of
 * filters, each with its own settings and an on/off switch, plus a style sheet. The Pro style sheets ship with
 * ShopGlut Pro. The numbers are in saved layouts, so a new template gets the next number.
 *
 * In a style sheet "&" stands for the filter form of that template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Filters_Templates class.
 */
class ShopGlut_Filters_Templates {

	/** Whether a template is a Pro one. */
	public static function is_pro( $n ) {
		return ( $n >= 8 && $n <= 24 ) || $n >= 33;
	}

	/** Templates that open over the page from a button, so they have no place beside the products. */
	public static function is_drawer( $n ) {
		return in_array( (int) $n, array( 9, 34 ), true );
	}

	/** Whether a template can be drawn here: a Pro one needs its style sheet. */
	public static function available( $n ) {
		return isset( self::names()[ $n ], self::defs()[ $n ] );
	}

	/** A template's own corner radius, for the hint in an empty field. */
	public static function own_radius( $n ) {
		return preg_match( '/--sgf-radius:(\d+)px/', (string) ( self::defs()[ $n ] ?? '' ), $m ) ? $m[1] : '';
	}

	/** The accent color of the page design or ShopGlut theme in use, else a dark neutral. */
	private static function theme_accent() {
		$hex = function_exists( 'sgwt_data' ) ? (string) sanitize_hex_color( (string) ( sgwt_data()['colors']['accent'] ?? '' ) ) : '';
		return 'var(--acc,' . ( $hex ? 'var(--accent,' . $hex . ')' : '#1f2937' ) . ');--sgf-on:' . ( $hex ? 'var(--on-accent,' . self::text_on( $hex ) . ')' : '#fff' );
	}

	/** Text color that can be read on a color: dark on light ones, else white. */
	public static function text_on( $color ) {
		if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})/i', $color, $m ) ) {
			$hex = 3 === strlen( $m[1] ) ? preg_replace( '/(.)/', '$1$1', $m[1] ) : $m[1];
			$rgb = array_map( 'hexdec', str_split( $hex, 2 ) );
		} elseif ( ! preg_match( '/^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/i', $color, $m ) ) {
			return '#fff';
		} else {
			$rgb = array_slice( $m, 1 );
		}
		return $rgb[0] * .299 + $rgb[1] * .587 + $rgb[2] * .114 > 165 ? '#111827' : '#fff';
	}

	/**
	 * Names of all templates: number => array( name, line ).
	 *
	 * @return array
	 */
	public static function names() {
		return array(
			1  => array( __( 'Classic panel', 'shopglut' ), __( 'Cards in a soft panel: categories, price, color, size, rating and stock.', 'shopglut' ) ),
			2  => array( __( 'Clean sidebar', 'shopglut' ), __( 'No boxes, just sections with thin dividers and a search box.', 'shopglut' ) ),
			3  => array( __( 'Boxed cards', 'shopglut' ), __( 'Every filter in its own card with a soft shadow.', 'shopglut' ) ),
			4  => array( __( 'Top bar', 'shopglut' ), __( 'Filters side by side above the products, with dropdowns.', 'shopglut' ) ),
			5  => array( __( 'Chips', 'shopglut' ), __( 'Round pill buttons for categories and sizes, color circles.', 'shopglut' ) ),
			6  => array( __( 'Compact list', 'shopglut' ), __( 'Small, dense and folded, for long filter lists.', 'shopglut' ) ),
			7  => array( __( 'Accent headers', 'shopglut' ), __( 'A solid colored title bar on every filter.', 'shopglut' ) ),
			8  => array( __( 'Dropdown bar', 'shopglut' ), __( 'One row of buttons; each opens its filter as a dropdown.', 'shopglut' ) ),
			9  => array( __( 'Off-canvas drawer', 'shopglut' ), __( 'A single "Filters" button opens a side drawer on every screen.', 'shopglut' ) ),
			10 => array( __( 'Midnight', 'shopglut' ), __( 'Dark panel with bright accents.', 'shopglut' ) ),
			11 => array( __( 'Glass', 'shopglut' ), __( 'Frosted glass cards on a soft gradient.', 'shopglut' ) ),
			12 => array( __( 'Neon', 'shopglut' ), __( 'Black panel with glowing outlines.', 'shopglut' ) ),
			13 => array( __( 'Minimal underline', 'shopglut' ), __( 'Spaced capitals and hairlines, no backgrounds.', 'shopglut' ) ),
			14 => array( __( 'Swatch studio', 'shopglut' ), __( 'Large color circles and square size tiles for fashion.', 'shopglut' ) ),
			15 => array( __( 'Tech spec', 'shopglut' ), __( 'Square corners and data-sheet type for electronics.', 'shopglut' ) ),
			16 => array( __( 'Fresh market', 'shopglut' ), __( 'Round green tiles for grocery categories.', 'shopglut' ) ),
			17 => array( __( 'Luxury serif', 'shopglut' ), __( 'Serif titles and fine gold lines.', 'shopglut' ) ),
			18 => array( __( 'Bold blocks', 'shopglut' ), __( 'Thick black borders with offset shadows.', 'shopglut' ) ),
			19 => array( __( 'Soft pastel', 'shopglut' ), __( 'Very round, light pastel cards.', 'shopglut' ) ),
			20 => array( __( 'Gradient header', 'shopglut' ), __( 'A gradient band on top and gradient buttons.', 'shopglut' ) ),
			21 => array( __( 'Numbered steps', 'shopglut' ), __( 'Each filter is numbered, like a guided choice.', 'shopglut' ) ),
			22 => array( __( 'Accent rail', 'shopglut' ), __( 'A line down the side with a dot at every filter.', 'shopglut' ) ),
			23 => array( __( 'Mega panel', 'shopglut' ), __( 'A wide multi-column panel with everything in view.', 'shopglut' ) ),
			24 => array( __( 'Deals and new', 'shopglut' ), __( 'Sale, new arrivals and price first, for campaigns.', 'shopglut' ) ),
			25 => array( __( 'Theme look', 'shopglut' ), __( 'No boxes and no colors of its own: the type and accent of your theme.', 'shopglut' ) ),
			26 => array( __( 'Side line', 'shopglut' ), __( 'Light boxes with an accent line at the side.', 'shopglut' ) ),
			27 => array( __( 'Dashed outline', 'shopglut' ), __( 'Dashed boxes with buttons and round sizes.', 'shopglut' ) ),
			28 => array( __( 'Switch board', 'shopglut' ), __( 'One card where every choice is a switch.', 'shopglut' ) ),
			29 => array( __( 'Picture tiles', 'shopglut' ), __( 'Categories as picture cards, colors with their names.', 'shopglut' ) ),
			30 => array( __( 'Label rows', 'shopglut' ), __( 'Titles in one column, choices beside them, a row for each filter.', 'shopglut' ) ),
			31 => array( __( 'Big tiles', 'shopglut' ), __( 'Large tiles that are easy to tap.', 'shopglut' ) ),
			32 => array( __( 'Sharp grid', 'shopglut' ), __( 'Square cells joined by strong lines.', 'shopglut' ) ),
			33 => array( __( 'Mega menu', 'shopglut' ), __( 'A row of names; each opens a panel as wide as the page.', 'shopglut' ) ),
			34 => array( __( 'Bottom sheet', 'shopglut' ), __( 'One button; the filters slide up from the bottom of the screen.', 'shopglut' ) ),
			35 => array( __( 'Soft relief', 'shopglut' ), __( 'Shapes raised from the background with light and shade.', 'shopglut' ) ),
		);
	}

	/**
	 * What each template switches on, in order: kind => settings. Kinds: search, cat, tag, brand, price, color, size,
	 * material, rating, stock, sale, sort, date (Pro). The other kinds are listed too, switched off.
	 *
	 * @param int $n Template number.
	 * @return array
	 */
	private static function picks( $n ) {
		$picks = array(
			1  => array( 'cat' => array( 'filter-term-appearance' => 'check-list', 'show-count' => true ), 'price' => array( 'filter-product-price-appearance' => 'price-range-slider' ), 'color' => array( 'design' => 'color' ), 'size' => array( 'design' => 'button' ), 'rating' => array( 'filter-product-rating-appearance' => 'star-rating' ), 'stock' => array( 'filter-stock-appearance' => 'check-list' ) ),
			2  => array( 'search' => array(), 'cat' => array( 'filter-term-appearance' => 'list' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-inputs' ), 'color' => array( 'design' => 'color-list' ), 'size' => array( 'design' => 'box' ), 'rating' => array( 'filter-product-rating-appearance' => 'list-rating' ), 'stock' => array( 'filter-stock-appearance' => 'switch' ), 'sale' => array( 'filter-onsale-appearance' => 'switch' ) ),
			3  => array( 'cat' => array( 'filter-term-appearance' => 'image-list', 'show-count' => true ), 'brand' => array( 'filter-term-appearance' => 'check-list', 'show-count' => true ), 'price' => array( 'filter-product-price-appearance' => 'price-range-histogram' ), 'color' => array( 'design' => 'color-square' ), 'size' => array( 'design' => 'circle' ) ),
			4  => array( 'cat' => array( 'filter-term-appearance' => 'multi' ), 'color' => array( 'design' => 'multi' ), 'size' => array( 'design' => 'dropdown' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-dropdown' ), 'sort' => array( 'filter-orderby-appearance' => 'dropdown' ) ),
			5  => array( 'cat' => array( 'filter-term-appearance' => 'cloud' ), 'color' => array( 'design' => 'color-pill' ), 'size' => array( 'design' => 'circle' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-button' ), 'rating' => array( 'filter-product-rating-appearance' => 'pill-rating' ), 'sale' => array( 'filter-onsale-appearance' => 'cloud' ) ),
			6  => array( 'cat' => array( 'filter-term-appearance' => 'columns', 'show-count' => true ), 'tag' => array( 'filter-term-appearance' => 'cloud', 'filter-collapsed' => true ), 'color' => array( 'design' => 'color-square' ), 'size' => array( 'design' => 'segment' ), 'material' => array( 'design' => 'switch', 'filter-collapsed' => true ), 'stock' => array( 'filter-stock-appearance' => 'switch', 'filter-collapsed' => true ) ),
			7  => array( 'search' => array(), 'cat' => array( 'filter-term-appearance' => 'radio', 'show-count' => true ), 'price' => array( 'filter-product-price-appearance' => 'price-range-radio' ), 'rating' => array( 'filter-product-rating-appearance' => 'checkbox-rating' ), 'sort' => array( 'filter-orderby-appearance' => 'dropdown' ) ),
			8  => array( 'cat' => array( 'filter-term-appearance' => 'image-list', 'show-count' => true ), 'color' => array( 'design' => 'color-list' ), 'size' => array( 'design' => 'box' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-histogram' ), 'rating' => array( 'filter-product-rating-appearance' => 'star-rating' ), 'sort' => array( 'filter-orderby-appearance' => 'radio' ) ),
			9  => array( 'search' => array(), 'cat' => array( 'filter-term-appearance' => 'image-card' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-histogram' ), 'color' => array( 'design' => 'color' ), 'size' => array( 'design' => 'box' ), 'rating' => array( 'filter-product-rating-appearance' => 'pill-rating' ), 'stock' => array( 'filter-stock-appearance' => 'switch' ), 'sale' => array( 'filter-onsale-appearance' => 'switch' ) ),
			10 => array( 'cat' => array( 'filter-term-appearance' => 'switch', 'show-count' => true ), 'price' => array( 'filter-product-price-appearance' => 'price-range-histogram' ), 'color' => array( 'design' => 'color' ), 'rating' => array( 'filter-product-rating-appearance' => 'list-rating' ), 'stock' => array( 'filter-stock-appearance' => 'switch' ) ),
			11 => array( 'search' => array(), 'cat' => array( 'filter-term-appearance' => 'image' ), 'color' => array( 'design' => 'color-pill' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-slider' ), 'rating' => array( 'filter-product-rating-appearance' => 'pill-rating' ) ),
			12 => array( 'cat' => array( 'filter-term-appearance' => 'button' ), 'size' => array( 'design' => 'segment' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-button' ), 'sale' => array( 'filter-onsale-appearance' => 'switch' ) ),
			13 => array( 'cat' => array( 'filter-term-appearance' => 'list', 'show-count' => true ), 'color' => array( 'design' => 'color-list' ), 'size' => array( 'design' => 'list' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-inputs' ), 'sort' => array( 'filter-orderby-appearance' => 'list' ) ),
			14 => array( 'color' => array( 'design' => 'color' ), 'size' => array( 'design' => 'box' ), 'cat' => array( 'filter-term-appearance' => 'image-card' ), 'material' => array( 'design' => 'cloud' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-slider' ) ),
			15 => array( 'search' => array(), 'brand' => array( 'filter-term-appearance' => 'columns', 'show-count' => true ), 'cat' => array( 'filter-term-appearance' => 'check-list', 'show-count' => true ), 'price' => array( 'filter-product-price-appearance' => 'price-range-histogram' ), 'stock' => array( 'filter-stock-appearance' => 'switch' ), 'rating' => array( 'filter-product-rating-appearance' => 'checkbox-rating' ) ),
			16 => array( 'search' => array(), 'cat' => array( 'filter-term-appearance' => 'image-card' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-button' ), 'stock' => array( 'filter-stock-appearance' => 'switch' ), 'sale' => array( 'filter-onsale-appearance' => 'switch' ) ),
			17 => array( 'cat' => array( 'filter-term-appearance' => 'list', 'show-count' => true ), 'material' => array( 'design' => 'list' ), 'color' => array( 'design' => 'color-square' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-inputs' ) ),
			18 => array( 'cat' => array( 'filter-term-appearance' => 'grid' ), 'color' => array( 'design' => 'color-square' ), 'size' => array( 'design' => 'box' ), 'sale' => array( 'filter-onsale-appearance' => 'cloud' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-button' ) ),
			19 => array( 'cat' => array( 'filter-term-appearance' => 'image' ), 'color' => array( 'design' => 'color' ), 'size' => array( 'design' => 'circle' ), 'rating' => array( 'filter-product-rating-appearance' => 'pill-rating' ) ),
			20 => array( 'search' => array(), 'cat' => array( 'filter-term-appearance' => 'button' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-histogram' ), 'rating' => array( 'filter-product-rating-appearance' => 'star-rating' ), 'sort' => array( 'filter-orderby-appearance' => 'cloud' ) ),
			21 => array( 'cat' => array( 'filter-term-appearance' => 'image-card' ), 'size' => array( 'design' => 'circle' ), 'color' => array( 'design' => 'color-pill' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-radio' ) ),
			22 => array( 'cat' => array( 'filter-term-appearance' => 'list', 'show-count' => true ), 'brand' => array( 'filter-term-appearance' => 'switch' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-slider' ), 'rating' => array( 'filter-product-rating-appearance' => 'list-rating' ), 'stock' => array( 'filter-stock-appearance' => 'switch' ) ),
			23 => array( 'cat' => array( 'filter-term-appearance' => 'image-list', 'show-count' => true ), 'tag' => array( 'filter-term-appearance' => 'cloud' ), 'color' => array( 'design' => 'color-list' ), 'size' => array( 'design' => 'box' ), 'material' => array( 'design' => 'columns' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-histogram' ), 'rating' => array( 'filter-product-rating-appearance' => 'star-rating' ), 'stock' => array( 'filter-stock-appearance' => 'cloud' ) ),
			24 => array( 'sale' => array( 'filter-onsale-appearance' => 'switch' ), 'date' => array( 'filter-date-appearance' => 'cloud' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-button' ), 'cat' => array( 'filter-term-appearance' => 'image-card' ), 'sort' => array( 'filter-orderby-appearance' => 'cloud' ) ),
			25 => array( 'cat' => array( 'filter-term-appearance' => 'check-list', 'show-count' => true ), 'price' => array( 'filter-product-price-appearance' => 'price-range-slider' ), 'color' => array( 'design' => 'color-list' ), 'size' => array( 'design' => 'box' ), 'stock' => array( 'filter-stock-appearance' => 'check-list' ) ),
			26 => array( 'search' => array(), 'cat' => array( 'filter-term-appearance' => 'radio', 'show-count' => true ), 'price' => array( 'filter-product-price-appearance' => 'price-range-inputs' ), 'color' => array( 'design' => 'color-pill' ), 'stock' => array( 'filter-stock-appearance' => 'cloud' ) ),
			27 => array( 'cat' => array( 'filter-term-appearance' => 'button' ), 'size' => array( 'design' => 'circle' ), 'color' => array( 'design' => 'color' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-button' ), 'rating' => array( 'filter-product-rating-appearance' => 'pill-rating' ) ),
			28 => array( 'cat' => array( 'filter-term-appearance' => 'switch', 'show-count' => true ), 'stock' => array( 'filter-stock-appearance' => 'switch' ), 'sale' => array( 'filter-onsale-appearance' => 'switch' ), 'size' => array( 'design' => 'switch' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-slider' ) ),
			29 => array( 'cat' => array( 'filter-term-appearance' => 'image-card' ), 'color' => array( 'design' => 'color-list' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-histogram' ), 'rating' => array( 'filter-product-rating-appearance' => 'star-rating' ) ),
			30 => array( 'cat' => array( 'filter-term-appearance' => 'cloud' ), 'color' => array( 'design' => 'color' ), 'size' => array( 'design' => 'box' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-button' ), 'sort' => array( 'filter-orderby-appearance' => 'cloud' ) ),
			31 => array( 'cat' => array( 'filter-term-appearance' => 'grid' ), 'size' => array( 'design' => 'box' ), 'color' => array( 'design' => 'color-square' ), 'rating' => array( 'filter-product-rating-appearance' => 'list-rating' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-slider' ) ),
			32 => array( 'cat' => array( 'filter-term-appearance' => 'columns', 'show-count' => true ), 'color' => array( 'design' => 'color-square' ), 'size' => array( 'design' => 'segment' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-inputs' ), 'sort' => array( 'filter-orderby-appearance' => 'dropdown' ) ),
			33 => array( 'cat' => array( 'filter-term-appearance' => 'image-card' ), 'color' => array( 'design' => 'color-list' ), 'size' => array( 'design' => 'box' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-histogram' ), 'rating' => array( 'filter-product-rating-appearance' => 'star-rating' ), 'sort' => array( 'filter-orderby-appearance' => 'cloud' ) ),
			34 => array( 'cat' => array( 'filter-term-appearance' => 'image' ), 'color' => array( 'design' => 'color' ), 'size' => array( 'design' => 'circle' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-histogram' ), 'rating' => array( 'filter-product-rating-appearance' => 'pill-rating' ), 'stock' => array( 'filter-stock-appearance' => 'switch' ) ),
			35 => array( 'cat' => array( 'filter-term-appearance' => 'button' ), 'color' => array( 'design' => 'color' ), 'size' => array( 'design' => 'circle' ), 'price' => array( 'filter-product-price-appearance' => 'price-range-slider' ), 'rating' => array( 'filter-product-rating-appearance' => 'pill-rating' ), 'stock' => array( 'filter-stock-appearance' => 'switch' ) ),
		);
		return $picks[ $n ] ?? $picks[1];
	}

	/** The store's attribute taxonomy for a kind ("color", "size", "material"), or ''. */
	private static function attribute( $kind ) {
		$words = array( 'color' => '/colou?r/i', 'size' => '/size/i', 'material' => '/material|fabric/i' );
		foreach ( (array) wc_get_attribute_taxonomies() as $attribute ) {
			if ( preg_match( $words[ $kind ], $attribute->attribute_name ) ) {
				return wc_attribute_taxonomy_name( $attribute->attribute_name );
			}
		}
		return '';
	}

	/** The filter type of a kind, or '' when the store has nothing for it. */
	private static function type( $kind ) {
		$types = array(
			'search' => 'product-search',
			'cat'    => 'product-categories',
			'tag'    => 'product-tags',
			'price'  => 'product-price',
			'rating' => 'product-rating',
			'stock'  => 'product-stock',
			'sale'   => 'product-onsale',
			'sort'   => 'product-orderby',
		);
		if ( isset( $types[ $kind ] ) ) {
			return $types[ $kind ];
		}
		if ( 'brand' === $kind ) {
			return taxonomy_exists( 'product_brand' ) ? 'product-brand' : '';
		}
		if ( 'date' === $kind ) {
			return shopglut_is_pro() ? 'product-date' : '';
		}
		return self::attribute( $kind );
	}

	/**
	 * The filters a template starts with: its own switched on, then the others switched off.
	 *
	 * @param int $n Template number.
	 * @return array Rows of the editor.
	 */
	public static function rows( $n ) {
		$picks = self::picks( $n );
		$all   = $picks;
		foreach ( array( 'search', 'cat', 'tag', 'brand', 'price', 'color', 'size', 'material', 'rating', 'stock', 'sale', 'sort' ) as $kind ) {
			if ( ! isset( $all[ $kind ] ) ) {
				$all[ $kind ] = 'color' === $kind ? array( 'design' => 'color' ) : array();
			}
		}
		$titles = array(
			'search'   => __( 'Search', 'shopglut' ),
			'cat'      => __( 'Categories', 'shopglut' ),
			'tag'      => __( 'Tags', 'shopglut' ),
			'brand'    => __( 'Brands', 'shopglut' ),
			'price'    => __( 'Price', 'shopglut' ),
			'color'    => __( 'Color', 'shopglut' ),
			'size'     => __( 'Size', 'shopglut' ),
			'material' => __( 'Material', 'shopglut' ),
			'rating'   => __( 'Rating', 'shopglut' ),
			'stock'    => __( 'Availability', 'shopglut' ),
			'sale'     => __( 'Deals', 'shopglut' ),
			'sort'     => __( 'Sort by', 'shopglut' ),
			'date'     => __( 'New arrivals', 'shopglut' ),
		);
		$rows = array();
		foreach ( $all as $kind => $own ) {
			$type = self::type( $kind );
			if ( '' === $type ) {
				continue;
			}
			$item = array(
				'filter-enabled'  => isset( $picks[ $kind ] ) ? '1' : '0',
				'accordion-title' => $titles[ $kind ],
				'filter-type'     => $type,
			);
			if ( isset( $own['design'] ) ) {
				$item[ 'filter-' . $type . '-appearance' ] = $own['design'];
				unset( $own['design'] );
			}
			// As the Customize screen saves it, so an untouched template does not count as changed.
			$rows[] = ShopGlut_Filters_Fields::trim_row( $item + $own );
		}
		return $rows;
	}

	/**
	 * Settings a new layout of a template starts with.
	 *
	 * @param string $template Template ID.
	 * @return array
	 */
	public static function settings( $template ) {
		return array(
			ShopGlut_Shop_Filters::BOX => array(
				ShopGlut_Shop_Filters::TAB => array(
					'shopg-filter-add-new' => self::rows( self::number( $template ) ),
					'filter-show-on-pages' => array( 'Woo Shop Page' ),
					'filter-position'      => self::position( self::number( $template ) ),
				),
			),
		);
	}

	/** Where a template puts its panel. */
	public static function position( $n ) {
		return in_array( $n, array( 2, 6, 14, 22, 25, 26, 28 ), true ) ? 'left' : 'top';
	}

	/** Number of a template ID ("template12" => 12). */
	public static function number( $template ) {
		return max( 1, (int) preg_replace( '/\D/', '', (string) $template ) );
	}

	/**
	 * Style sheets: number => css. The free ones here, the others from ShopGlut Pro.
	 *
	 * @return array
	 */
	public static function defs() {
		$free = array(
			1 => '',
			2 => '&{--sgf-panel:transparent;--sgf-bg:transparent;border:0;border-radius:0;padding:0}& .sgf-groups{gap:0 28px}& .sgf-group{border:0;border-bottom:1px solid #e5e7eb;border-radius:0;padding:16px 0}& .sgf-title{text-transform:uppercase;font-size:13px;letter-spacing:.06em}',
			3 => '&{--sgf-panel:transparent;border:0;padding:0}& .sgf-groups{gap:18px}& .sgf-group{border:0;box-shadow:0 6px 24px rgba(15,23,42,.09);padding:18px}& .sgf-title{border-bottom:1px solid #eef0f4;margin-bottom:10px}& .sgf-title[aria-expanded=false]{border:0;margin:0}',
			4 => '&{--sgf-panel:#fff;--sgf-radius:10px;padding:14px 16px}& .sgf-groups{display:flex;flex-wrap:wrap;gap:14px;align-items:flex-start}& .sgf-group{flex:1 1 170px;border:0;padding:0}& .sgf-title{font-size:12px;text-transform:uppercase;color:#6b7280;padding-bottom:6px}& .sgf-title[aria-expanded=true] .shopglut-ic{display:none}& .sgf-body{max-height:132px}& .sgf-actions{justify-content:flex-end;border-top:1px solid #eef0f4;padding-top:12px}',
			5 => '&{--sgf-panel:#fff;--sgf-radius:18px;--sgf-accent:#111827}& .sgf-group{border:0;padding:6px 0}& .sgf-d-cloud .sgf-opt,& .sgf-d-button .sgf-opt{border-radius:999px;padding:7px 15px}& .sgf-price-ranges{display:flex;flex-wrap:wrap;gap:6px}& .sgf-price-ranges .sgf-opt{border:1px solid #d1d5db;border-radius:999px;padding:6px 13px}& .sgf-price-ranges .sgf-opt input{position:absolute;opacity:0;width:1px;height:1px}& .sgf-price-ranges .sgf-opt.is-on{background:var(--sgf-accent);border-color:var(--sgf-accent);color:#fff}& .sgf-apply{border-radius:999px}',
			6 => '&{--sgf-panel:#fff;--sgf-radius:6px;font-size:13px;padding:4px 14px 14px}& .sgf-groups{gap:0;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));column-gap:18px}& .sgf-group{border:0;border-bottom:1px solid #eef0f4;border-radius:0;padding:9px 0}& .sgf-title{padding-bottom:4px}& .sgf-opt{padding:2px 0}& .sgf-body{max-height:180px}& .sgf-actions{margin-top:10px}& .sgf-apply{padding:7px 14px}',
			7 => '&{--sgf-accent:#0f766e;--sgf-panel:transparent;--sgf-radius:8px;border:0;padding:0}& .sgf-group{padding:0;overflow:hidden;border-color:#e5e7eb}& .sgf-title{background:var(--sgf-accent);color:#fff;padding:10px 14px}& .sgf-title[aria-expanded=false]{padding-bottom:10px}& .sgf-body{padding:10px 14px}',
			25 => '&{--sgf-accent:' . self::theme_accent() . ';--sgf-panel:transparent;--sgf-bg:transparent;--sgf-radius:0px;border:0;padding:0;font-size:inherit}& .sgf-groups{gap:22px}& .sgf-group{border:0;padding:0}& .sgf-title{padding-bottom:10px;font-size:1.05em}& .sgf-count{background:none;color:inherit;opacity:.6}& .sgf-apply{border-radius:0}',
			26 => '&{--sgf-accent:#2563eb;--sgf-panel:transparent;--sgf-bg:#f4f6fb;--sgf-radius:0px;border:0;padding:0}& .sgf-group{border:0;border-left:4px solid var(--sgf-accent);border-radius:0 var(--sgf-radius) var(--sgf-radius) 0;padding:14px 16px}& .sgf-count{background:#fff}& .sgf-apply{border-radius:0}',
			27 => '&{--sgf-accent:#b45309;--sgf-panel:transparent;--sgf-bg:transparent;--sgf-radius:12px;border:0;padding:0}& .sgf-group{border:2px dashed #cbbfae;padding:14px 16px}& .sgf-group:focus-within,& .sgf-group:hover{border-color:var(--sgf-accent)}& .sgf-d-button .sgf-opt,& .sgf-d-circle .sgf-opt,& .sgf-d-cloud .sgf-opt,& .sgf-d-pill-rating .sgf-opt{border-style:dashed}& .is-on.sgf-opt{border-style:solid}& .sgf-apply{border:2px dashed #fff;outline:2px solid var(--sgf-accent)}',
			28 => '&{--sgf-accent:#16a34a;--sgf-panel:#fff;--sgf-radius:16px;padding:8px 20px 20px;box-shadow:0 8px 28px rgba(15,23,42,.08)}& .sgf-head{margin:10px 0 4px}& .sgf-groups{gap:0 32px}& .sgf-group{border:0;border-top:1px solid #eef0f4;border-radius:0;padding:14px 0}& .sgf-title{font-size:12px;text-transform:uppercase;letter-spacing:.08em;color:#6b7280}& .sgf-d-switch .sgf-opt{padding:8px 0;font-weight:500}& .sgf-apply{flex:1;border-radius:999px;text-align:center}',
			29 => '&{--sgf-accent:#db2777;--sgf-panel:#fff;--sgf-bg:transparent;--sgf-radius:14px;padding:22px}& .sgf-groups{grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:24px}& .sgf-group{border:0;padding:0}& .sgf-type-product-categories{grid-column:1/-1}& .sgf-d-image-card{grid-template-columns:repeat(auto-fill,minmax(104px,1fr));gap:12px}& .sgf-d-image-card .sgf-opt{padding:0 0 8px;overflow:hidden;font-size:13px;font-weight:600}& .sgf-d-image-card .sgf-swatch{border-radius:0}& .sgf-apply{border-radius:999px}',
			30 => '&{--sgf-accent:#0f172a;--sgf-panel:#fff;--sgf-bg:transparent;--sgf-radius:8px;padding:6px 20px 18px}& .sgf-head{margin:12px 0 8px}& .sgf-groups{display:block}& .sgf-group{display:grid;grid-template-columns:150px minmax(0,1fr);gap:6px 20px;align-items:center;border:0;border-top:1px solid #e5e7eb;border-radius:0;padding:12px 0}& .sgf-title{padding:0;font-size:14px;color:#6b7280}& .sgf-title .shopglut-ic{display:none}& .sgf-actions{margin-top:0;border-top:1px solid #e5e7eb;padding-top:16px}.sgf-side & .sgf-group{display:block}.sgf-side & .sgf-title{padding-bottom:8px}@media(max-width:600px){& .sgf-group{display:block}& .sgf-title{padding-bottom:8px}}',
			31 => '&{--sgf-accent:#7c2d12;--sgf-panel:#faf5ef;--sgf-bg:transparent;--sgf-radius:14px;border:0;padding:24px}& .sgf-groups{grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:24px}& .sgf-group{border:0;padding:0}& .sgf-title{font-size:17px;padding-bottom:12px}& .sgf-body{max-height:none}& .sgf-terms.sgf-d-grid{grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:10px}& .sgf-d-grid .sgf-opt{min-height:54px;justify-content:center;border:0;border-radius:12px;text-align:center;font-weight:600;color:#1f2937;box-shadow:0 1px 3px rgba(0,0,0,.12)}& .sgf-d-grid .sgf-opt.is-on{color:var(--sgf-on,#fff)}& .sgf-d-box .sgf-opt{min-width:58px;height:54px;border:0;border-radius:12px;font-size:15px;box-shadow:0 1px 3px rgba(0,0,0,.12)}& .sgf-d-color-square .sgf-swatch{width:48px;height:48px;border-radius:12px}& .sgf-d-list-rating .sgf-opt{padding:8px 10px;font-size:17px}& .sgf-apply{padding:15px 34px;border-radius:12px;font-size:16px}',
			32 => '&{--sgf-accent:#111;--sgf-panel:#fff;--sgf-fg:#111;--sgf-radius:0px;border:2px solid #111;padding:0}& .sgf-head{margin:0;padding:12px 16px;border-bottom:2px solid #111}& .sgf-groups{gap:0;background:#fff;overflow:hidden}& .sgf-group{margin:0 -2px -2px 0;border:0;border-right:2px solid #111;border-bottom:2px solid #111;padding:14px 16px}& .sgf-title{text-transform:uppercase;letter-spacing:.08em;font-size:13px}& .sgf-opt,& .sgf-opt .sgf-swatch,& .sgf-select,& .sgf-price-fields label,& .sgf-apply,& .sgf-count{border-radius:0}& .sgf-terms.sgf-d-segment .sgf-opt,& .sgf-select,& .sgf-price-fields label{border-color:#111;border-radius:0}& .sgf-actions{margin:0;padding:12px 16px;border-top:2px solid #111}',
		);
		/**
		 * Style sheets of the filter templates.
		 *
		 * @param array $defs number => css.
		 */
		return (array) apply_filters( 'shopglut_filter_template_defs', $free );
	}

	/**
	 * The style sheet of a template, written for its form.
	 *
	 * @param int $n Template number.
	 * @return string
	 */
	public static function css( $n ) {
		$defs = self::defs();
		return str_replace( '&', '.shopglut-filters.sgf-tpl-' . (int) $n, (string) ( $defs[ $n ] ?? '' ) );
	}

	/** Templates whose form behaves differently: a bar of dropdowns, or a drawer. */
	public static function form_class( $n ) {
		$extra = array( 8 => ' sgf-bar', 9 => ' sgf-offcanvas', 33 => ' sgf-bar', 34 => ' sgf-offcanvas' );
		return ' sgf-tpl-' . (int) $n . ( $extra[ $n ] ?? '' );
	}
}
