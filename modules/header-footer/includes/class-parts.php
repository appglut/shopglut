<?php
/**
 * Header, Footer & Mega Menu: the saved parts, their clean data and which one shows where.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Site_Parts class.
 */
class ShopGlut_Site_Parts {

	const POST_TYPE = 'sg_site_part';
	const META      = '_sg_site_part';

	/** Kinds of parts. */
	public static function types() {
		/**
		 * Kinds of site parts: key => name.
		 *
		 * @param array $types Kinds.
		 */
		return (array) apply_filters(
			'shopglut_site_types',
			array(
				'header' => __( 'Header', 'shopglut' ),
				'footer' => __( 'Footer', 'shopglut' ),
				'above'  => __( 'Section above the footer', 'shopglut' ),
				'bar'    => __( 'Bar at the bottom of phones', 'shopglut' ),
			)
		);
	}

	/** Places a part can show on. */
	public static function places() {
		return array(
			'all'      => __( 'Whole site', 'shopglut' ),
			'front'    => __( 'Front page', 'shopglut' ),
			'shop'     => __( 'Shop page', 'shopglut' ),
			'category' => __( 'Product categories, tags and brands', 'shopglut' ),
			'product'  => __( 'Products', 'shopglut' ),
			'cart'     => __( 'Cart', 'shopglut' ),
			'checkout' => __( 'Checkout', 'shopglut' ),
			'thankyou' => __( 'Thank You page', 'shopglut' ),
			'account'  => __( 'My Account', 'shopglut' ),
			'blog'     => __( 'Blog and its archives', 'shopglut' ),
			'post'     => __( 'Blog posts', 'shopglut' ),
			'page'     => __( 'Other pages', 'shopglut' ),
			'search'   => __( 'Search results', 'shopglut' ),
			'404'      => __( 'Page not found', 'shopglut' ),
		);
	}

	/** Settings of the whole part, in the form of ShopGlut_Site_Elements::setting(). */
	public static function look_keys() {
		$s   = array( 'ShopGlut_Site_Elements', 'setting' );
		$top = array( 'only' => 'header' );
		/**
		 * Settings of the whole part: key => kind, label, default, options, only (kind of part), desc.
		 *
		 * @param array $keys Settings.
		 */
		return (array) apply_filters(
			'shopglut_site_look',
			array(
				'sticky'      => $s( 'choice', __( 'Stays on the screen', 'shopglut' ), '', $top + array( 'options' => array( '' => __( 'No', 'shopglut' ), 'always' => __( 'Always', 'shopglut' ), 'up' => __( 'Only when scrolling up', 'shopglut' ) ) ) ),
				'shrink'      => $s( 'switch', __( 'Gets smaller after scrolling', 'shopglut' ), 0, $top ),
				'transparent' => $s( 'switch', __( 'Transparent over the top of the page', 'shopglut' ), 0, $top + array( 'desc' => __( 'For pages that start with a large picture. Choose those pages under "Where it shows".', 'shopglut' ) ) ),
				'over_color'  => $s( 'color', __( 'Text color while transparent', 'shopglut' ), '', $top ),
				'shadow'      => $s( 'switch', __( 'Shadow', 'shopglut' ), 0, $top ),
				'line'        => $s( 'switch', __( 'Line under the header', 'shopglut' ), 1, $top ),
				'bg'          => $s( 'color', __( 'Background', 'shopglut' ) ),
				'color'       => $s( 'color', __( 'Text color', 'shopglut' ) ),
				'accent'      => $s( 'color', __( 'Accent color', 'shopglut' ) ),
				'size'        => $s( 'number', __( 'Text size, in pixels', 'shopglut' ), 15 ),
				'class'       => $s( 'class', __( 'CSS class', 'shopglut' ) ),
			)
		);
	}

	/** Settings of a row. */
	public static function row_keys() {
		$s = array( 'ShopGlut_Site_Elements', 'setting' );
		/**
		 * Settings of a row, like shopglut_site_look.
		 *
		 * @param array $keys Settings.
		 */
		return (array) apply_filters(
			'shopglut_site_row',
			array(
				'fit'   => $s( 'choice', __( 'Widths of the columns', 'shopglut' ), 'sides', array( 'options' => array( 'sides' => __( 'Outer ones as small as they can be', 'shopglut' ), 'middle' => __( 'Middle one exactly in the center (3 columns)', 'shopglut' ), 'equal' => __( 'All the same', 'shopglut' ), 'first' => __( 'First one wider', 'shopglut' ), 'last' => __( 'Last one wider', 'shopglut' ) ) ) ),
				'hide'  => $s( 'choice', __( 'Hide this row', 'shopglut' ), '', array( 'options' => array( '' => __( 'Never', 'shopglut' ), 'phone' => __( 'On phones', 'shopglut' ), 'desktop' => __( 'On computers', 'shopglut' ), 'stuck' => __( 'After scrolling (headers that stay)', 'shopglut' ) ) ) ),
				'phone' => $s( 'choice', __( 'On phones the columns', 'shopglut' ), 'keep', array( 'options' => array( 'keep' => __( 'Stay side by side (two in a row from four on)', 'shopglut' ), 'stack' => __( 'Go under each other, centered', 'shopglut' ), 'fold' => __( 'Go under each other', 'shopglut' ) ) ) ),
				'width' => $s( 'choice', __( 'Width', 'shopglut' ), 'box', array( 'options' => array( 'box' => __( 'Width of the content', 'shopglut' ), 'full' => __( 'Whole screen', 'shopglut' ) ) ) ),
				'bg'    => $s( 'color', __( 'Background', 'shopglut' ) ),
				'color' => $s( 'color', __( 'Text color', 'shopglut' ) ),
				'image' => $s( 'url', __( 'Background picture', 'shopglut' ), '', array( 'media' => 1 ) ),
				'line'  => $s( 'choice', __( 'Line', 'shopglut' ), '', array( 'options' => array( '' => __( 'None', 'shopglut' ), 'top' => __( 'Above', 'shopglut' ), 'bottom' => __( 'Below', 'shopglut' ) ) ) ),
				'pad'   => $s( 'number', __( 'Space above and below, in pixels', 'shopglut' ), 14 ),
				'gap'   => $s( 'number', __( 'Space between columns, in pixels', 'shopglut' ), 24 ),
			)
		);
	}

	/** More rules of where a part shows; add-ons use this. */
	public static function rule_keys() {
		/**
		 * More rules, like shopglut_site_look. Check them with the filter shopglut_site_score.
		 *
		 * @param array $keys Settings.
		 */
		return (array) apply_filters( 'shopglut_site_rules', array() );
	}

	/** Clean values for a list of settings. */
	public static function values( $keys, $raw ) {
		$out = array();
		foreach ( $keys as $key => $one ) {
			$out[ $key ] = is_array( $raw ) && isset( $raw[ $key ] ) ? self::value( $one['kind'], $raw[ $key ], $one['default'], array_keys( $one['options'] ?? array() ) ) : $one['default'];
		}
		return $out;
	}

	/** An empty part. */
	public static function blank( $type = 'header' ) {
		return array( 'type' => $type, 'rows' => array(), 'look' => self::values( self::look_keys(), array() ), 'rules' => self::values( self::rule_keys(), array() ), 'in' => array( 'all' ), 'in_ids' => '', 'out' => array(), 'out_ids' => '', 'users' => '' );
	}

	/** One clean value. */
	public static function value( $kind, $value, $default, $choices = array() ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return $default;
		}
		$value = (string) $value;
		switch ( $kind ) {
			case 'switch':
				return in_array( $value, array( '1', 'true' ), true ) ? 1 : 0;
			case 'number':
				return '' === $value ? '' : max( 0, min( 2000, round( (float) $value, 2 ) ) );
			case 'color':
				$color = preg_match( '/^#[0-9a-f]{3,8}$/i', $value ) ? $value : '';
				return $color;
			case 'choice':
				return in_array( $value, array_map( 'strval', $choices ), true ) ? $value : $default;
			case 'url':
				return esc_url_raw( trim( $value ) );
			case 'html':
				return trim( wp_kses( $value, ShopGlut_Product_Rules::allowed_html() ) );
			case 'lines':
				return sanitize_textarea_field( $value );
			case 'code':
				return trim( wp_kses_post( $value ) );
			case 'class':
				return implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', $value ) ) ) );
			case 'ids':
				return self::ids( $value );
			case 'date':
				return preg_match( '/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?$/', $value ) ? $value : '';
			case 'id':
				return absint( $value );
		}
		return sanitize_text_field( $value );
	}

	public static function ids( $text ) {
		return implode( ', ', array_filter( array_map( 'absint', preg_split( '/[\s,]+/', is_scalar( $text ) ? (string) $text : '' ) ) ) );
	}

	/**
	 * Clean the data of a part.
	 *
	 * @param mixed $raw Data from the editor or a file.
	 * @return array
	 */
	public static function clean( $raw ) {
		$raw  = is_array( $raw ) ? $raw : array();
		$type = isset( self::types()[ $raw['type'] ?? '' ] ) ? $raw['type'] : 'header';
		$out  = self::blank( $type );
		$out['look']  = self::values( self::look_keys(), $raw['look'] ?? array() );
		$out['rules'] = self::values( self::rule_keys(), $raw['rules'] ?? array() );
		$rows         = self::row_keys();
		$known = ShopGlut_Site_Elements::all();
		foreach ( array_slice( is_array( $raw['rows'] ?? null ) ? array_values( $raw['rows'] ) : array(), 0, 12 ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$clean         = self::values( $rows, $row );
			$clean['cols'] = array();
			foreach ( array_slice( is_array( $row['cols'] ?? null ) ? array_values( $row['cols'] ) : array(), 0, 6 ) as $col ) {
				$items = array();
				foreach ( array_slice( is_array( $col ) ? array_values( $col ) : array(), 0, 20 ) as $item ) {
					$name = is_array( $item ) ? (string) ( $item['type'] ?? '' ) : '';
					if ( ! isset( $known[ $name ] ) ) {
						continue;
					}
					$items[] = array( 'type' => $name, 'hide' => self::value( 'choice', $item['hide'] ?? '', '', array( '', 'phone', 'desktop' ) ), 'set' => self::values( $known[ $name ]['settings'], $item['set'] ?? array() ) );
				}
				$clean['cols'][] = $items;
			}
			$clean['cols'] = $clean['cols'] ? $clean['cols'] : array( array() );
			$out['rows'][] = $clean;
		}
		$places         = array_map( 'strval', array_keys( self::places() ) );
		$out['in']      = array_values( array_intersect( $places, array_map( 'strval', array_filter( (array) ( $raw['in'] ?? array( 'all' ) ), 'is_scalar' ) ) ) );
		$out['out']     = array_values( array_intersect( $places, array_map( 'strval', array_filter( (array) ( $raw['out'] ?? array() ), 'is_scalar' ) ) ) );
		$out['in_ids']  = self::ids( $raw['in_ids'] ?? '' );
		$out['out_ids'] = self::ids( $raw['out_ids'] ?? '' );
		$out['users']   = self::value( 'choice', $raw['users'] ?? '', '', array( '', 'in', 'out' ) );
		/**
		 * Clean data of a part; add-ons keep their own settings.
		 *
		 * @param array $out Clean data.
		 * @param array $raw Raw data.
		 */
		return (array) apply_filters( 'shopglut_site_clean', $out, $raw );
	}

	/** Data of a saved part. */
	public static function get( $id ) {
		$data = get_post_meta( $id, self::META, true );
		if ( ! is_array( $data ) ) {
			return self::blank();
		}
		// Settings that came with a later version get their start value.
		$blank         = self::blank( $data['type'] );
		$data         += $blank;
		$data['look'] += $blank['look'];
		$data['rules'] = (array) $data['rules'] + $blank['rules'];
		return $data;
	}

	/** The places of the current page, from the exact one to the general one. */
	public static function here() {
		if ( is_404() ) {
			return array( '404' );
		}
		if ( function_exists( 'is_woocommerce' ) ) {
			if ( is_order_received_page() ) {
				return array( 'thankyou' );
			}
			if ( is_checkout() ) {
				return array( 'checkout' );
			}
			if ( is_cart() ) {
				return array( 'cart' );
			}
			if ( is_account_page() ) {
				return array( 'account' );
			}
			if ( is_product() ) {
				return array( 'product' );
			}
			if ( is_product_taxonomy() ) {
				return array( 'category' );
			}
			if ( is_search() ) {
				return array( 'search' );
			}
			if ( is_shop() ) {
				return is_front_page() ? array( 'front', 'shop' ) : array( 'shop' );
			}
		}
		if ( is_search() ) {
			return array( 'search' );
		}
		if ( is_front_page() ) {
			return array( 'front' );
		}
		if ( is_home() || is_archive() ) {
			return array( 'blog' );
		}
		return is_singular( 'post' ) ? array( 'post' ) : array( 'page' );
	}

	/** How well a part fits the current page; 0: it does not show. */
	private static function score( $data ) {
		$here = self::here();
		$id   = function_exists( 'is_shop' ) && is_shop() ? wc_get_page_id( 'shop' ) : ( is_singular() ? get_queried_object_id() : 0 );
		$in   = static function ( $text ) use ( $id ) {
			return $id && in_array( $id, array_map( 'absint', explode( ',', $text ) ), true );
		};
		if ( ( 'in' === $data['users'] && ! is_user_logged_in() ) || ( 'out' === $data['users'] && is_user_logged_in() ) ) {
			return 0;
		}
		if ( $in( $data['out_ids'] ) || array_intersect( $here, array_map( 'strval', $data['out'] ) ) ) {
			return 0;
		}
		$score = $in( $data['in_ids'] ) ? 100 : ( array_intersect( $here, array_map( 'strval', $data['in'] ) ) ? 50 : ( in_array( 'all', $data['in'], true ) ? 10 : 0 ) );
		$score = $score && $data['users'] ? $score + 5 : $score;
		/**
		 * How well a part fits the current page. The highest shows; 0 does not.
		 *
		 * @param int   $score Score.
		 * @param array $data  Part.
		 */
		return (int) apply_filters( 'shopglut_site_score', $score, $data );
	}

	/** All published parts, by their order. */
	public static function published() {
		static $all = null;
		if ( null === $all ) {
			$all = get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => array( 'menu_order' => 'ASC', 'ID' => 'DESC' ), 'suppress_filters' => false ) );
		}
		return $all;
	}

	/**
	 * The part of a kind for the current page.
	 *
	 * @param string $type Kind.
	 * @return array|null Data with its id.
	 */
	public static function find( $type ) {
		$best = null;
		$top  = 0;
		foreach ( self::published() as $post ) {
			$data = self::get( $post->ID );
			if ( $data['type'] !== $type || ! $data['rows'] ) {
				continue;
			}
			$score = self::score( $data );
			if ( $score > $top ) {
				$top  = $score;
				$best = array( 'id' => $post->ID ) + $data;
			}
		}
		return $best;
	}
}
