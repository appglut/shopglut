<?php
/**
 * "Which products does this cover": the shared assignment rules of module content that is its own post type
 * (size charts, product tabs). Data keys: mode (all | rules | manual), terms, products, exclude.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Rules class.
 */
class ShopGlut_Product_Rules {

	/** Taxonomies something can be assigned by: taxonomy => label. */
	public static function taxonomies() {
		$out = array();
		foreach ( array( 'product_cat', 'product_tag', 'product_brand', 'product_shipping_class' ) as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				$out[ $taxonomy ] = get_taxonomy( $taxonomy )->labels->name;
			}
		}
		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( wc_get_attribute_taxonomies() as $attribute ) {
				$out[ wc_attribute_taxonomy_name( $attribute->attribute_name ) ] = $attribute->attribute_label;
			}
		}
		// Product taxonomies other plugins add (collections, labels…). Type and visibility have their own rules.
		foreach ( get_object_taxonomies( 'product', 'objects' ) as $taxonomy => $object ) {
			if ( ! isset( $out[ $taxonomy ] ) && $object->show_ui && 0 !== strpos( $taxonomy, 'pa_' ) && ! in_array( $taxonomy, array( 'product_type', 'product_visibility' ), true ) ) {
				$out[ $taxonomy ] = $object->labels->name;
			}
		}
		return $out;
	}

	/**
	 * A list of positive IDs from an array or a comma-separated string.
	 *
	 * @param mixed $value Value.
	 * @return int[]
	 */
	public static function ids( $value ) {
		return array_values( array_unique( array_filter( array_map( 'absint', is_array( $value ) ? $value : explode( ',', (string) $value ) ) ) ) );
	}

	/**
	 * Sanitize the rule keys.
	 *
	 * @param array $raw Raw data.
	 * @return array
	 */
	public static function clean( $raw ) {
		$terms = array();
		foreach ( (array) ( $raw['terms'] ?? array() ) as $taxonomy => $list ) {
			$list = self::ids( $list );
			if ( $list ) {
				$terms[ sanitize_key( $taxonomy ) ] = $list;
			}
		}
		$mode = (string) ( $raw['mode'] ?? 'manual' );
		return array(
			'mode'     => in_array( $mode, array( 'all', 'rules', 'manual' ), true ) ? $mode : 'manual',
			'terms'    => $terms,
			'products' => self::ids( $raw['products'] ?? array() ),
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A key of our own data, not a post query.
			'exclude'  => self::ids( $raw['exclude'] ?? array() ),
		);
	}

	/**
	 * Whether the rules cover a product.
	 *
	 * @param array $data       Cleaned rules.
	 * @param int   $product_id Product ID.
	 * @return bool
	 */
	public static function matches( $data, $product_id ) {
		if ( in_array( $product_id, $data['exclude'], true ) || 'manual' === $data['mode'] ) {
			return false;
		}
		if ( 'all' === $data['mode'] || in_array( $product_id, $data['products'], true ) ) {
			return true;
		}
		foreach ( $data['terms'] as $taxonomy => $ids ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			$have = wc_get_product_term_ids( $product_id, $taxonomy );
			// A rule on a category also covers its sub-categories.
			foreach ( $have as $term_id ) {
				$have = array_merge( $have, get_ancestors( $term_id, $taxonomy, 'taxonomy' ) );
			}
			if ( array_intersect( $ids, array_map( 'intval', $have ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The rule fields of an edit screen.
	 *
	 * @param array  $data  Cleaned rules.
	 * @param string $name  Form field name, e.g. sgsc.
	 * @param string $thing Lower-case name of what is assigned, e.g. "chart".
	 */
	public static function fields( $data, $name, $thing ) {
		echo '<style>.sg-rules-pick label{display:block;margin:2px 0}.sg-rules-list{max-height:150px;overflow:auto;border:1px solid #dcdcde;padding:6px 8px;background:#fff}.sg-rules-cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}</style>';
		echo '<p class="sg-rules-pick">';
		$modes = array(
			/* translators: %s: what is assigned, e.g. chart or tab. */
			'manual' => sprintf( __( 'Only products that pick this %s', 'shopglut' ), $thing ),
			'all'    => __( 'All products', 'shopglut' ),
			'rules'  => __( 'Products that match any choice below', 'shopglut' ),
		);
		foreach ( $modes as $key => $label ) {
			echo '<label><input type="radio" name="' . esc_attr( $name ) . '[mode]" value="' . esc_attr( $key ) . '" ' . checked( $data['mode'], $key, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		echo '</p><div class="sg-rules-cols">';
		foreach ( self::taxonomies() as $taxonomy => $label ) {
			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => 500 ) );
			if ( is_wp_error( $terms ) || ! $terms ) {
				continue;
			}
			echo '<div><strong>' . esc_html( $label ) . '</strong><div class="sg-rules-list sg-rules-pick">';
			foreach ( $terms as $term ) {
				$checked = in_array( (int) $term->term_id, $data['terms'][ $taxonomy ] ?? array(), true );
				echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[terms][' . esc_attr( $taxonomy ) . '][]" value="' . (int) $term->term_id . '" ' . checked( $checked, true, false ) . '> ' . esc_html( $term->name ) . '</label>';
			}
			echo '</div></div>';
		}
		echo '</div>';
		// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A key of our own data, not a post query.
		foreach ( array( 'products' => __( 'Also these product IDs', 'shopglut' ), 'exclude' => __( 'Never these product IDs', 'shopglut' ) ) as $key => $label ) {
			echo '<p><label><strong>' . esc_html( $label ) . '</strong> <input type="text" name="' . esc_attr( $name . '[' . $key . ']' ) . '" class="regular-text" value="' . esc_attr( implode( ', ', $data[ $key ] ) ) . '"></label></p>';
		}
		echo '<p class="description">' . esc_html__( 'When several match, the lower "Order" number (Page Attributes box) comes first.', 'shopglut' ) . '</p>';
	}

	/**
	 * Add "Duplicate" to the list of a post type; the copy is a draft with the same meta.
	 *
	 * @param string $type Post type.
	 * @param string $meta Meta key to copy.
	 */
	public static function duplicable( $type, $meta ) {
		add_filter(
			'post_row_actions',
			static function ( $actions, $post ) use ( $type ) {
				if ( $type === $post->post_type && current_user_can( 'edit_post', $post->ID ) ) {
					$url                = wp_nonce_url( admin_url( 'admin.php?action=sg_copy_' . $type . '&post=' . $post->ID ), 'sg_copy_' . $post->ID );
					$actions['sg_copy'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'shopglut' ) . '</a>';
				}
				return $actions;
			},
			10,
			2
		);
		add_action(
			'admin_action_sg_copy_' . $type,
			static function () use ( $type, $meta ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The ID names the nonce checked on the next line.
				$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
				check_admin_referer( 'sg_copy_' . $id );
				$post = get_post( $id );
				if ( ! $post || $type !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) {
					wp_die( esc_html__( 'You cannot copy this item.', 'shopglut' ) );
				}
				self::copy( $post, $meta );
				wp_safe_redirect( admin_url( 'edit.php?post_type=' . $type ) );
				exit;
			}
		);
	}

	/**
	 * Copy a post and one meta value as a draft.
	 *
	 * @param WP_Post $post Post.
	 * @param string  $meta Meta key.
	 * @return int New ID.
	 */
	public static function copy( $post, $meta ) {
		$new = (int) wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $post->post_type,
					'post_status'  => 'draft',
					/* translators: %s: name of the copied item. */
					'post_title'   => sprintf( __( '%s (copy)', 'shopglut' ), $post->post_title ),
					'post_content' => $post->post_content,
					'menu_order'   => $post->menu_order,
				)
			)
		);
		if ( $new ) {
			update_post_meta( $new, $meta, wp_slash( get_post_meta( $post->ID, $meta, true ) ) );
		}
		return $new;
	}

	/**
	 * Register a content type of a module, editable by whoever may edit products.
	 *
	 * @param string $type     Post type.
	 * @param string $plural   Plural name.
	 * @param string $singular Singular name.
	 * @param array  $supports Editor features.
	 */
	public static function register_type( $type, $plural, $singular, $supports = array( 'title', 'editor', 'page-attributes' ), $extra = array() ) {
		register_post_type(
			$type,
			$extra + array(
				'labels'          => array(
					'name'          => $plural,
					'singular_name' => $singular,
					/* translators: %s: singular name. */
					'add_new_item'  => sprintf( __( 'Add new: %s', 'shopglut' ), $singular ),
					/* translators: %s: singular name. */
					'edit_item'     => sprintf( __( 'Edit: %s', 'shopglut' ), $singular ),
					'not_found'     => __( 'Nothing here yet.', 'shopglut' ),
					'all_items'     => $plural,
				),
				'public'          => false,
				'show_ui'         => true,
				// Listed as a tab of its module, see ShopGlut_Admin::add_list().
				'show_in_menu'    => false,
				'supports'        => $supports,
				'capability_type' => 'product',
				'map_meta_cap'    => true,
				'can_export'      => true,
			)
		);
	}

	/**
	 * Published items of a content type, in their set order.
	 *
	 * @param string $type Post type.
	 * @return WP_Post[]
	 */
	public static function published( $type ) {
		return get_posts(
			array(
				'post_type'   => $type,
				'post_status' => 'publish',
				'numberposts' => 200,
				'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			)
		);
	}

	/**
	 * Editor content of such a post as HTML. Not the_content: other plugins add their own blocks to it.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function html( $content ) {
		$content = trim( (string) $content );
		if ( '' === $content ) {
			return '';
		}
		global $wp_embed;
		$content = do_blocks( $content );
		if ( $wp_embed ) {
			$content = $wp_embed->autoembed( $content );
		}
		$content = shortcode_unautop( wpautop( $content ) );
		return do_shortcode( wp_kses( $content, self::allowed_html() ) );
	}

	/** Post HTML plus video and map frames. */
	public static function allowed_html() {
		$allowed           = wp_kses_allowed_html( 'post' );
		$allowed['iframe'] = array( 'src' => true, 'width' => true, 'height' => true, 'frameborder' => true, 'allow' => true, 'allowfullscreen' => true, 'title' => true, 'loading' => true, 'referrerpolicy' => true );
		return $allowed;
	}
}
