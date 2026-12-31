<?php
/**
 * Custom Fields: field groups. A group is a post of type sg_field_group; its fields, where they are filled in and
 * where shoppers see them are one array in post meta.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_Groups class.
 */
class ShopGlut_Field_Groups {

	const POST_TYPE = 'sg_field_group';
	const META      = '_sg_field_group';

	/** @var array[]|null Published groups. */
	private static $all = null;

	/** @var array Terms of posts, with parents, once per request. */
	private static $terms = array();

	/** What a group can belong to: id => label. */
	public static function kinds() {
		/**
		 * What a field group can belong to. ShopGlut Pro adds variations, orders, customers and options pages.
		 *
		 * @param array $kinds id => label.
		 */
		return (array) apply_filters(
			'shopglut_field_group_kinds',
			array(
				'product' => __( 'Products', 'shopglut' ),
				'post'    => __( 'Posts, pages or another post type', 'shopglut' ),
				'term'    => __( 'Categories, tags, brands or attributes', 'shopglut' ),
			)
		);
	}

	/** Kinds of ShopGlut Pro, for the picker of a store without it. */
	public static function pro_kinds() {
		return array_diff_key(
			array(
				'variation' => __( 'Product variations', 'shopglut' ),
				'order'     => __( 'Orders', 'shopglut' ),
				'user'      => __( 'Customers and users', 'shopglut' ),
				'options'   => __( 'An options page', 'shopglut' ),
			),
			self::kinds()
		);
	}

	/** Places on the site: kind => id => label. */
	public static function places() {
		$manual = array( 'none' => __( 'Nowhere by itself (shortcode, block or theme)', 'shopglut' ) );
		$places = array(
			'product' => array(
				'before_cart'   => __( 'Above the add to cart form', 'shopglut' ),
				'after_title'   => __( 'Under the title', 'shopglut' ),
				'after_price'   => __( 'Under the price', 'shopglut' ),
				'after_excerpt' => __( 'Under the short description', 'shopglut' ),
				'after_cart'    => __( 'Under the add to cart form', 'shopglut' ),
				'after_meta'    => __( 'Under the categories and SKU', 'shopglut' ),
				'tab'           => __( 'In a tab of its own', 'shopglut' ),
				'spec'          => __( 'In the "Additional information" table', 'shopglut' ),
				'after_tabs'    => __( 'Under the tabs, full width', 'shopglut' ),
			) + $manual,
			'post'    => array(
				'after_content'  => __( 'Under the content', 'shopglut' ),
				'before_content' => __( 'Above the content', 'shopglut' ),
			) + $manual,
			'term'    => array(
				'archive_top'    => __( 'On its page, under the description', 'shopglut' ),
				'archive_bottom' => __( 'On its page, under the products', 'shopglut' ),
			) + $manual,
		);
		/** Places on the site: kind => id => label. */
		return (array) apply_filters( 'shopglut_field_places', $places );
	}

	/** What a rule can look at: id => label, kinds, type (terms | posts | select | number), options or taxonomy. */
	public static function rule_params() {
		$types = function_exists( 'wc_get_product_types' ) ? wc_get_product_types() : array();
		$out   = array(
			'product_type' => array( 'label' => __( 'Product type', 'shopglut' ), 'kinds' => array( 'product' ), 'type' => 'select', 'options' => $types + array( 'virtual' => __( 'Virtual', 'shopglut' ), 'downloadable' => __( 'Downloadable', 'shopglut' ) ) ),
		);
		foreach ( ShopGlut_Product_Rules::taxonomies() as $taxonomy => $label ) {
			// Attribute rules belong to ShopGlut Pro.
			if ( 0 !== strpos( $taxonomy, 'pa_' ) ) {
				$out[ 'tax:' . $taxonomy ] = array( 'label' => $label, 'kinds' => array( 'product', 'variation' ), 'type' => 'terms', 'taxonomy' => $taxonomy );
			}
		}
		$out['product'] = array( 'label' => __( 'Product', 'shopglut' ), 'kinds' => array( 'product', 'variation' ), 'type' => 'posts', 'post_type' => 'product' );
		foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $taxonomy => $object ) {
			if ( ! isset( $out[ 'tax:' . $taxonomy ] ) && 0 !== strpos( $taxonomy, 'pa_' ) && array_diff( $object->object_type, array( 'product', 'product_variation' ) ) ) {
				$out[ 'tax:' . $taxonomy ] = array( 'label' => $object->labels->name, 'kinds' => array( 'post' ), 'type' => 'terms', 'taxonomy' => $taxonomy );
			}
		}
		$out['post']     = array( 'label' => __( 'Post or page', 'shopglut' ), 'kinds' => array( 'post' ), 'type' => 'posts', 'post_type' => 'any' );
		$templates       = array( 'default' => __( 'Default template', 'shopglut' ) ) + array_flip( wp_get_theme()->get_page_templates( null, 'page' ) );
		$out['template'] = array( 'label' => __( 'Page template', 'shopglut' ), 'kinds' => array( 'post' ), 'type' => 'select', 'options' => $templates );
		$roles           = array();
		foreach ( wp_roles()->roles as $key => $role ) {
			$roles[ $key ] = translate_user_role( $role['name'] );
		}
		$out['role'] = array( 'label' => __( 'Role of the person editing', 'shopglut' ), 'kinds' => array( 'product', 'post', 'term', 'variation', 'order', 'options' ), 'type' => 'select', 'options' => $roles );
		/**
		 * What a rule can look at. ShopGlut Pro adds attributes, stock, price and more.
		 *
		 * @param array $out id => label, kinds, type, options, taxonomy, post_type.
		 */
		return (array) apply_filters( 'shopglut_field_rule_params', $out );
	}

	/** Post types a "post" group can belong to. */
	public static function post_types() {
		$out = array();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type => $object ) {
			if ( ! in_array( $type, array( 'product', 'attachment', 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part', 'shop_order', 'shop_coupon', self::POST_TYPE ), true ) && 0 !== strpos( $type, 'sg_' ) && 0 !== strpos( $type, 'acf-' ) ) {
				$out[ $type ] = $object->labels->name;
			}
		}
		return $out;
	}

	/** Taxonomies a "term" group can belong to. */
	public static function taxonomies() {
		$out = array();
		foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $taxonomy => $object ) {
			$out[ $taxonomy ] = $object->labels->name;
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Data
	 * ------------------------------------------------------------------- */

	/**
	 * Clean the data of a group.
	 *
	 * @param mixed $raw Raw data.
	 * @return array
	 */
	public static function clean( $raw ) {
		$raw    = is_array( $raw ) ? $raw : array();
		$on     = sanitize_key( (string) ( $raw['on'] ?? 'product' ) );
		$on     = isset( self::kinds()[ $on ] ) || in_array( $on, array( 'variation', 'order', 'user', 'options' ), true ) ? $on : 'product';
		$places = self::places()[ $on ] ?? array( 'none' => '' );
		$place  = sanitize_key( (string) ( $raw['place'] ?? '' ) );
		$rules  = array();
		foreach ( array_slice( (array) ( $raw['rules'] ?? array() ), 0, 30 ) as $any ) {
			$all = array();
			foreach ( array_slice( (array) $any, 0, 30 ) as $rule ) {
				$rule  = (array) $rule;
				$param = (string) preg_replace( '/[^A-Za-z0-9_:\-]/', '', (string) ( $rule['param'] ?? '' ) );
				$value = array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', array_filter( (array) ( $rule['value'] ?? array() ), 'is_scalar' ) ) ), 'strlen' ) );
				$op    = (string) ( $rule['op'] ?? 'is' );
				if ( $param && $value ) {
					$all[] = array( 'param' => $param, 'op' => in_array( $op, array( 'is', 'not', '>', '<' ), true ) ? $op : 'is', 'value' => $value );
				}
			}
			if ( $all ) {
				$rules[] = $all;
			}
		}
		return array(
			'fields'     => ShopGlut_Field_Types::clean_fields( $raw['fields'] ?? array() ),
			'on'         => $on,
			'on_types'   => array_values( array_unique( array_filter( array_map( 'sanitize_key', array_filter( (array) ( $raw['on_types'] ?? array() ), 'is_scalar' ) ) ) ) ),
			'rules'      => $rules,
			'box'        => 'side' === ( $raw['box'] ?? '' ) ? 'side' : 'normal',
			'intro'      => sanitize_text_field( (string) ( $raw['intro'] ?? '' ) ),
			'place'      => isset( $places[ $place ] ) || ( '' !== $place && ! isset( self::places()[ $on ] ) ) ? $place : (string) key( $places ),
			'card'       => empty( $raw['card'] ) ? 0 : 1,
			'look'       => sanitize_key( (string) ( $raw['look'] ?? '' ) ),
			'card_look'  => sanitize_key( (string) ( $raw['card_look'] ?? '' ) ),
			'title'      => sanitize_text_field( (string) ( $raw['title'] ?? '' ) ),
			'rest'       => isset( $raw['rest'] ) && ! $raw['rest'] ? 0 : 1,
			'account'    => empty( $raw['account'] ) ? 0 : 1,
			'emails'     => empty( $raw['emails'] ) ? 0 : 1,
		);
	}

	/** A post as a group. */
	public static function from_post( $post ) {
		$data = get_post_meta( $post->ID, self::META, true );
		return array( 'id' => $post->ID, 'name' => $post->post_title, 'slug' => $post->post_name, 'order' => $post->menu_order ) + self::clean( is_array( $data ) ? $data : array() );
	}

	/** Every published group in its set order: ID => group. */
	public static function all() {
		if ( null === self::$all ) {
			$draft     = did_action( 'init' ) ? ShopGlut_Field_Templates::draft_groups() : null;
			self::$all = (array) $draft;
			foreach ( null === $draft ? ShopGlut_Product_Rules::published( self::POST_TYPE ) : array() as $post ) {
				$group = self::from_post( $post );
				if ( isset( self::kinds()[ $group['on'] ] ) ) {
					self::$all[ $post->ID ] = $group;
				}
			}
			foreach ( self::$all as $id => $group ) {
				/**
				 * Fields of a group. ShopGlut Pro puts the fields of a reused group in their place here.
				 *
				 * @param array   $fields Fields.
				 * @param array   $group  Group.
				 * @param array[] $all    Every group.
				 */
				self::$all[ $id ]['fields'] = (array) apply_filters( 'shopglut_field_group_fields', $group['fields'], $group, self::$all );
			}
		}
		return self::$all;
	}

	/** Read the groups again. */
	public static function flush() {
		self::$all   = null;
		self::$terms = array();
	}

	/** Read the terms of posts again. */
	public static function flush_terms() {
		self::$terms = array();
	}

	/** A published group by ID or slug. */
	public static function get( $which ) {
		foreach ( self::all() as $group ) {
			if ( (string) $group['id'] === (string) $which || $group['slug'] === (string) $which ) {
				return $group;
			}
		}
		return null;
	}

	/* ---------------------------------------------------------------------
	 * Which groups belong to something
	 * ------------------------------------------------------------------- */

	/** Terms of a post in a taxonomy, with the parents of each. */
	private static function terms_of( $post_id, $taxonomy ) {
		$key = $post_id . ':' . $taxonomy;
		if ( ! isset( self::$terms[ $key ] ) ) {
			$ids   = array();
			$terms = taxonomy_exists( $taxonomy ) ? get_the_terms( $post_id, $taxonomy ) : array();
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$ids[] = $term->term_id;
				$ids   = array_merge( $ids, get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) );
			}
			self::$terms[ $key ] = array_map( 'strval', $ids );
		}
		return self::$terms[ $key ];
	}

	/**
	 * Whether one rule holds for an object.
	 *
	 * @param array  $rule Rule.
	 * @param string $kind Kind.
	 * @param mixed  $id   Object ID.
	 * @param string $for  edit | show. The role rule is about editing only.
	 * @return bool
	 */
	public static function rule_holds( $rule, $kind, $id, $for = 'edit' ) {
		$param = $rule['param'];
		$post  = 'variation' === $kind ? (int) wp_get_post_parent_id( (int) $id ) : (int) $id;
		if ( 'role' === $param ) {
			if ( 'show' === $for ) {
				return true;
			}
			$have = wp_get_current_user()->roles;
		} elseif ( 0 === strpos( $param, 'tax:' ) ) {
			$have = self::terms_of( $post, substr( $param, 4 ) );
		} elseif ( 'product' === $param || 'post' === $param ) {
			$have = array( (string) $post );
		} elseif ( 'template' === $param ) {
			$slug = (string) get_page_template_slug( $post );
			$have = array( '' === $slug ? 'default' : $slug );
		} elseif ( 'product_type' === $param ) {
			$product = wc_get_product( $post );
			$have    = $product ? array_filter( array( $product->get_type(), $product->is_virtual() ? 'virtual' : '', $product->is_downloadable() ? 'downloadable' : '' ) ) : array( 'simple' );
		} else {
			/**
			 * What an object has for a rule of an add-on: a list of values, or null when the rule is not known.
			 *
			 * @param array|null $have  Values.
			 * @param string     $param Rule.
			 * @param int        $post  Post ID.
			 * @param array      $rule  Whole rule.
			 */
			$have = apply_filters( 'shopglut_field_rule_have', null, $param, $post, $rule );
			if ( null === $have ) {
				return false;
			}
		}
		if ( in_array( $rule['op'], array( '>', '<' ), true ) ) {
			$number = reset( $have );
			return is_numeric( $number ) && ( '>' === $rule['op'] ? $number > (float) $rule['value'][0] : $number < (float) $rule['value'][0] );
		}
		$hit = (bool) array_intersect( array_map( 'strval', $have ), $rule['value'] );
		return 'not' === $rule['op'] ? ! $hit : $hit;
	}

	/** Whether a group belongs to a kind of thing at all: its post type or taxonomy. */
	public static function fits( $group, $kind, $type = '' ) {
		return $group['on'] === $kind && ( ! in_array( $kind, array( 'post', 'term', 'options' ), true ) || in_array( $type, $group['on_types'], true ) );
	}

	/**
	 * Whether a group belongs to an object.
	 *
	 * @param array  $group Group.
	 * @param string $kind  product | post | term | variation | order | user | options.
	 * @param mixed  $id    Object ID.
	 * @param string $type  Post type or taxonomy.
	 * @param string $for   edit | show.
	 * @return bool
	 */
	public static function matches( $group, $kind, $id, $type = '', $for = 'show' ) {
		if ( ! self::fits( $group, $kind, $type ) ) {
			return false;
		}
		if ( ! $group['rules'] ) {
			return true;
		}
		foreach ( $group['rules'] as $all ) {
			$ok = true;
			foreach ( $all as $rule ) {
				if ( ! self::rule_holds( $rule, $kind, $id, $for ) ) {
					$ok = false;
					break;
				}
			}
			if ( $ok ) {
				return true;
			}
		}
		return false;
	}

	/** Groups of an object: ID => group. */
	public static function of( $kind, $id, $type = '', $for = 'show' ) {
		return array_filter(
			self::all(),
			static function ( $group ) use ( $kind, $id, $type, $for ) {
				return self::matches( $group, $kind, $id, $type, $for );
			}
		);
	}

	/* ---------------------------------------------------------------------
	 * Files
	 * ------------------------------------------------------------------- */

	/** Groups as an array for a JSON file. */
	public static function export( $ids ) {
		$out = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( $post && self::POST_TYPE === $post->post_type ) {
				$group = self::from_post( $post );
				unset( $group['id'] );
				$out[] = $group;
			}
		}
		return array( 'shopglut_field_groups' => 1, 'groups' => $out );
	}

	/** Save a group as a new post. Returns its ID. */
	public static function insert( $name, $data, $status = 'publish', $order = 0 ) {
		$id = (int) wp_insert_post( wp_slash( array( 'post_type' => self::POST_TYPE, 'post_status' => $status, 'post_title' => sanitize_text_field( $name ), 'menu_order' => (int) $order ) ) );
		if ( $id ) {
			update_post_meta( $id, self::META, wp_slash( self::clean( $data ) ) );
			self::flush();
		}
		return $id;
	}
}
