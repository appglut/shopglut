<?php
/**
 * Measurement Price calculators: which products are sold by measurement, and how. The list belongs to the store: it is
 * edited in the Customize screen of any template and every template uses the same one, so choosing another look never
 * changes a price. A product set up before there were calculators keeps its own values (its _sg_measure… meta).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Measure_Calculators class.
 */
class ShopGlut_Measure_Calculators {

	/** Where the list is kept. */
	const OPTION = 'shopglut_measure_calculators';

	/** Its key in the values of the Customize screen. It is never stored in a template. */
	const FIELD = 'calculators';

	/** Values that are "yes" or empty in the product meta. */
	const FLAGS = array( 'waste_ask', 'graduated', 'ftin', 'per_pack', 'stock_units' );

	/** Hooks. */
	public static function init() {
		add_filter( 'shopglut_layout_read', array( __CLASS__, 'read' ), 10, 2 );
		// Before the template's own values are cleaned.
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 5, 2 );
	}

	/** Give the Customize screen the store's list. */
	public static function read( $values, $layout ) {
		if ( 'measurement-price' === $layout['module'] ) {
			$values                = (array) $values;
			$values[ self::FIELD ] = array_values( (array) get_option( self::OPTION, array() ) );
		}
		return $values;
	}

	/** Take the list out of a template's values and keep it for the store. */
	public static function write( $values, $layout ) {
		if ( 'measurement-price' === $layout['module'] ) {
			if ( isset( $values[ self::FIELD ] ) && is_array( $values[ self::FIELD ] ) ) {
				update_option( self::OPTION, array_values( $values[ self::FIELD ] ) );
				self::$found = array();
				self::$rows  = null;
			}
			unset( $values[ self::FIELD ] );
		}
		return $values;
	}

	/** @var array|null Rows in use. */
	private static $rows = null;

	/** @var array Product ID => its row, or null. */
	private static $found = array();

	/** One row with the values of its folded parts beside the others. */
	private static function flat( $row ) {
		$more = (array) ( $row['more'] ?? array() );
		unset( $row['more'] );
		return $row + $more;
	}

	/**
	 * The calculators that are switched on; on the demo beside the Customize screen, the unsaved ones.
	 *
	 * @return array[]
	 */
	public static function all() {
		if ( null === self::$rows ) {
			$layout = did_action( 'init' ) ? ShopGlut_Measure_Templates::preview() : null;
			$rows   = $layout && isset( $layout['settings'][ self::FIELD ] ) ? $layout['settings'][ self::FIELD ] : get_option( self::OPTION, array() );
			$out    = array();
			foreach ( (array) $rows as $row ) {
				$row = self::flat( (array) $row );
				if ( ! empty( $row['on'] ) && isset( ShopGlut_Module_Measurement_Price::MODES[ $row['mode'] ?? '' ] ) ) {
					$out[] = $row;
				}
			}
			if ( ! did_action( 'init' ) ) {
				return $out;
			}
			self::$rows = $out;
		}
		return self::$rows;
	}

	/** Categories with those below them. */
	private static function with_children( $ids ) {
		$out = array();
		foreach ( $ids as $id ) {
			$out[]    = $id;
			$children = get_term_children( $id, 'product_cat' );
			$out      = is_array( $children ) ? array_merge( $out, $children ) : $out;
		}
		return array_unique( array_map( 'absint', $out ) );
	}

	private static function ids( $row, $key ) {
		return array_values( array_filter( array_map( 'absint', (array) ( $row[ $key ] ?? array() ) ) ) );
	}

	/**
	 * The calculator of a product: one that names the product, else one for its category, else one for all products.
	 *
	 * @param int $id Product (not a variation).
	 * @return array|null
	 */
	public static function for_product( $id ) {
		$id = absint( $id );
		if ( ! $id ) {
			return null;
		}
		if ( ! array_key_exists( $id, self::$found ) ) {
			$best = array();
			foreach ( self::all() as $row ) {
				$for = $row['for'] ?? 'chosen';
				if ( in_array( $id, self::ids( $row, 'exclude' ), true ) ) {
					continue;
				}
				if ( 'all' === $for ) {
					$best += array( 1 => $row );
				} elseif ( in_array( $id, self::ids( $row, 'products' ), true ) ) {
					$best += array( 3 => $row );
				} elseif ( self::ids( $row, 'categories' ) && has_term( self::with_children( self::ids( $row, 'categories' ) ), 'product_cat', $id ) ) {
					$best += array( 2 => $row );
				}
			}
			$found = $best ? $best[ max( array_keys( $best ) ) ] : null;
			if ( ! $found && ShopGlut_Measure_Templates::preview() && did_action( 'wp' ) && (int) get_queried_object_id() === $id ) {
				// The demo shows a calculator on any product.
				$found = self::all()[0] ?? self::sample();
			}
			if ( ! did_action( 'init' ) ) {
				return $found;
			}
			self::$found[ $id ] = $found;
		}
		return self::$found[ $id ];
	}

	/** What the demo shows while the store has no calculator. */
	public static function sample() {
		return array(
			'on'         => 1,
			'mode'       => 'area',
			'unit'       => 'm',
			'dim_min'    => 0.5,
			'dim_max'    => 12,
			'step'       => 0.1,
			'waste'      => 5,
			'waste_ask'  => 1,
			'extras'     => __( 'Edge: Plain = 0, Rounded = 4, Bound = 8', 'shopglut' ) . "\n" . __( 'Gift wrap = 3', 'shopglut' ),
			'sizes'      => __( 'Small = 1.2x1.8', 'shopglut' ) . "\n" . __( 'Medium = 1.6x2.3', 'shopglut' ) . "\n" . __( 'Large = 2.4x3.4', 'shopglut' ),
			'_is_sample' => 1,
		);
	}

	/**
	 * A calculator value of a product, by its meta key: the product's own, else its calculator's.
	 *
	 * @param WC_Product|false $p   Product or variation.
	 * @param string           $key Meta key: _sg_measure, _sg_measure_unit…
	 * @return mixed
	 */
	public static function value( $p, $key ) {
		if ( $p instanceof WC_Product && $p->is_type( 'variation' ) ) {
			$p = wc_get_product( $p->get_parent_id() );
		}
		if ( ! $p instanceof WC_Product ) {
			return '';
		}
		$row = isset( ShopGlut_Module_Measurement_Price::MODES[ (string) $p->get_meta( '_sg_measure' ) ] ) ? null : self::for_product( $p->get_id() );
		if ( ! $row ) {
			return $p->get_meta( $key );
		}
		$name  = '_sg_measure' === $key ? 'mode' : substr( $key, strlen( '_sg_measure_' ) );
		$value = $row[ $name ] ?? '';
		return in_array( $name, self::FLAGS, true ) ? ( $value ? 'yes' : '' ) : $value;
	}

	/**
	 * Products that have a calculator, own or from the list.
	 *
	 * @param string $mode  Only this mode; empty for any.
	 * @param int    $limit Most products to look at.
	 * @return int[]
	 */
	public static function products( $mode = '', $limit = 2000 ) {
		$ask = array( 'post_type' => 'product', 'post_status' => 'any', 'posts_per_page' => $limit, 'fields' => 'ids', 'no_found_rows' => true );
		$ids = get_posts( $ask + array( 'meta_query' => array( array( 'key' => '_sg_measure', 'value' => array_keys( ShopGlut_Module_Measurement_Price::MODES ), 'compare' => 'IN' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- Admin list and editor only.
		foreach ( self::all() as $row ) {
			if ( 'all' === ( $row['for'] ?? '' ) ) {
				$ids = array_merge( $ids, get_posts( $ask ) );
				continue;
			}
			$ids = array_merge( $ids, self::ids( $row, 'products' ) );
			if ( self::ids( $row, 'categories' ) ) {
				$ids = array_merge( $ids, get_posts( $ask + array( 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'terms' => self::ids( $row, 'categories' ) ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			}
		}
		$out = array();
		foreach ( array_unique( array_map( 'absint', $ids ) ) as $id ) {
			$p    = wc_get_product( $id );
			$mine = $p && ( $p->is_type( 'simple' ) || $p->is_type( 'variable' ) ) ? (string) self::value( $p, '_sg_measure' ) : '';
			if ( '' !== $mine && ( '' === $mode || $mode === $mine ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/* Cleaning. */

	/** Lines typed by the shop: tags are never kept, but < and > of a formula are. */
	public static function clean_lines( $value ) {
		$value = is_scalar( $value ) ? wp_check_invalid_utf8( (string) $value ) : '';
		return trim( preg_replace( '/[^\S\n]+/u', ' ', preg_replace( '~<(?=/?[a-z!?])[^>]*>~i', '', str_replace( "\r", '', $value ) ) ) );
	}

	/** A formula: only the characters its language has. */
	public static function clean_formula( $value ) {
		return trim( substr( preg_replace( '/[^a-z0-9_+\-*\/().,<>=! ]+/i', '', is_scalar( $value ) ? (string) $value : '' ), 0, 500 ) );
	}
}
