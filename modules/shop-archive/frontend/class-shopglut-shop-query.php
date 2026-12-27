<?php
/**
 * Shop & Archive query: the products a shop design leaves out. The page itself is drawn by
 * ShopGlut_Design_Router.
 *
 * Saved shape: settings[shopg_options_settings][field]; values are looked up by key at any depth.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Shop_Query class.
 */
class ShopGlut_Shop_Query {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'pre_get_posts', array( $this, 'query' ), 15 );
	}

	/**
	 * Exclude rules on the main product query.
	 *
	 * @param WP_Query $q Query.
	 * @return void
	 */
	public function query( $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! ( $q->is_post_type_archive( 'product' ) || $q->is_tax( get_object_taxonomies( 'product' ) ) || ( $q->is_search() && 'product' === $q->get( 'post_type' ) ) ) ) {
			return;
		}
		// Display Rules need the queried object, which exists once the query is parsed.
		$ctx = array( 'page' => 'shop' );
		if ( $q->is_search() ) {
			$ctx['page'] = 'search';
		} elseif ( $q->is_tax( 'product_cat' ) ) {
			$term = get_term_by( 'slug', (string) $q->get( 'product_cat' ), 'product_cat' );
			$ctx  = array(
				'page'    => 'categories',
				'term_id' => $term ? (int) $term->term_id : 0,
			);
		} elseif ( $q->is_tax( 'product_tag' ) ) {
			$ctx['page'] = 'tags';
		}
		// Also a draft being previewed.
		$active = ShopGlut_Designs::active( 'shop', $ctx );
		if ( ! $active ) {
			return;
		}
		$layout   = $active[0];
		$settings = (array) ( $layout['settings']['shopg_options_settings'] ?? array() );
		$exclude  = self::ids( $settings, 'shopg-layouts-exclude-products' );
		if ( $exclude ) {
			$q->set( 'post__not_in', array_merge( (array) $q->get( 'post__not_in' ), $exclude ) );
		}
		$tax = (array) $q->get( 'tax_query' );
		foreach ( array( 'shopg-layouts-exclude-categories' => 'product_cat', 'shopg-layouts-exclude-tags' => 'product_tag' ) as $key => $taxonomy ) {
			$ids = self::ids( $settings, $key );
			if ( $ids ) {
				$tax[] = array(
					'taxonomy' => $taxonomy,
					'field'    => 'term_id',
					'terms'    => $ids,
					'operator' => 'NOT IN',
				);
			}
		}
		if ( $tax ) {
			$q->set( 'tax_query', $tax );
		}
	}

	/**
	 * The IDs a setting holds, at any depth.
	 *
	 * @param array  $settings Settings.
	 * @param string $key      Key.
	 * @return int[]
	 */
	private static function ids( $settings, $key ) {
		foreach ( $settings as $k => $v ) {
			if ( $k === $key ) {
				return array_filter( array_map( 'absint', (array) $v ) );
			}
			if ( is_array( $v ) ) {
				$found = self::ids( $v, $key );
				if ( $found ) {
					return $found;
				}
			}
		}
		return array();
	}
}
