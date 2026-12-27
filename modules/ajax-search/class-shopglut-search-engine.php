<?php
/**
 * Search index and matching. One row per post and source (title, sku, content …), so each source can be
 * switched off or weighted without rebuilding anything else.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB -- Own index table; table names come from $wpdb, values are prepared.

/**
 * ShopGlut_Search_Engine class.
 */
class ShopGlut_Search_Engine {

	const STATE = 'shopglut_search_index_state';
	const CRON  = 'shopglut_search_index_batch';
	const BATCH = 200;

	/** Score of a match in each source. */
	const WEIGHTS = array( 'title' => 100, 'sku' => 80, 'id' => 60, 'terms' => 30, 'excerpt' => 15, 'content' => 10, 'fields' => 10, 'author' => 5, 'comments' => 3 );

	/** @var callable Reads a module setting: ( key, default ). */
	private $opt;

	public function __construct( $opt ) {
		$this->opt = $opt;
	}

	private function opt( $key, $default = '' ) {
		return call_user_func( $this->opt, $key, $default );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'shopglut_search_index';
	}

	/** Post types that are indexed. */
	public function post_types() {
		$types = array( 'product' );
		if ( $this->opt( 'in_posts', 0 ) ) {
			$types[] = 'post';
		}
		if ( $this->opt( 'in_pages', 0 ) ) {
			$types[] = 'page';
		}
		$types = array_merge( $types, self::csv( $this->opt( 'custom_types', '' ) ) );
		return array_values( array_filter( array_unique( (array) apply_filters( 'shopglut_search_post_types', $types ) ), 'post_type_exists' ) );
	}

	public static function csv( $text ) {
		return array_values( array_filter( array_map( 'trim', preg_split( '/[,\r\n]+/', (string) $text ) ), 'strlen' ) );
	}

	/** Lower case, no tags, punctuation as spaces, with a space at both ends so whole words can be matched. */
	public static function normalize( $text ) {
		$text = mb_strtolower( html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $text ) ), ENT_QUOTES, 'UTF-8' ) );
		$text = trim( preg_replace( '/[^\p{L}\p{M}\p{N}]+/u', ' ', $text ) );
		return '' === $text ? '' : ' ' . $text . ' ';
	}

	/* ---------- Building ---------- */

	public function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
			post_id bigint(20) unsigned NOT NULL,
			post_type varchar(20) NOT NULL,
			source varchar(20) NOT NULL,
			body longtext NOT NULL,
			PRIMARY KEY  (post_id,source),
			KEY post_type (post_type)
		) " . $wpdb->get_charset_collate() . ';'
		);
	}

	/** Texts of one post, by source. */
	public function sources( $post ) {
		$out = array(
			'title'   => $post->post_title,
			'excerpt' => $post->post_excerpt,
			'content' => $post->post_content,
			'id'      => (string) $post->ID,
		);
		$taxonomies = array();
		if ( 'product' === $post->post_type ) {
			global $wpdb;
			$skus       = $wpdb->get_col( $wpdb->prepare( "SELECT l.sku FROM {$wpdb->wc_product_meta_lookup} l JOIN {$wpdb->posts} v ON v.ID = l.product_id WHERE (v.ID = %d OR v.post_parent = %d) AND v.post_status = 'publish' AND l.sku <> ''", $post->ID, $post->ID ) );
			$out['sku'] = implode( ' ', $skus );
			$taxonomies = array_merge( array( 'product_cat', 'product_tag', 'product_brand' ), wc_get_attribute_taxonomy_names() );
			// Attributes typed on the product itself.
			$product = wc_get_product( $post->ID );
			$custom  = array();
			foreach ( $product ? $product->get_attributes() : array() as $attribute ) {
				if ( is_object( $attribute ) && ! $attribute->is_taxonomy() ) {
					$custom = array_merge( $custom, $attribute->get_options() );
				}
			}
			$out['terms'] = implode( ' ', $custom );
		} else {
			$taxonomies = get_object_taxonomies( $post->post_type );
		}
		$taxonomies = array_filter( $taxonomies, 'taxonomy_exists' );
		$names      = $taxonomies ? wp_get_object_terms( $post->ID, $taxonomies, array( 'fields' => 'names' ) ) : array();
		$out['terms'] = trim( ( $out['terms'] ?? '' ) . ' ' . ( is_wp_error( $names ) ? '' : implode( ' ', $names ) ) );

		$fields = array();
		foreach ( self::csv( $this->opt( 'custom_fields', '' ) ) as $key ) {
			foreach ( get_post_meta( $post->ID, $key ) as $value ) {
				if ( is_scalar( $value ) ) {
					$fields[] = $value;
				}
			}
		}
		$out['fields'] = implode( ' ', $fields );
		$out['author'] = (string) get_the_author_meta( 'display_name', $post->post_author );
		if ( $this->opt( 'in_comments', 0 ) ) {
			$out['comments'] = implode( ' ', wp_list_pluck( get_comments( array( 'post_id' => $post->ID, 'status' => 'approve', 'number' => 100 ) ), 'comment_content' ) );
		}
		return (array) apply_filters( 'shopglut_search_sources', $out, $post );
	}

	public function index_post( $id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'post_id' => $id ) );
		$post = get_post( $id );
		if ( ! $post || 'publish' !== $post->post_status || '' !== $post->post_password || ! in_array( $post->post_type, $this->post_types(), true ) ) {
			return;
		}
		foreach ( $this->sources( $post ) as $source => $text ) {
			$body = self::normalize( $text );
			// SKUs and codes are also kept as typed, so "ab-12" and "ab12" both match.
			if ( in_array( $source, array( 'sku', 'gtin' ), true ) && '' !== $body ) {
				$body .= mb_strtolower( $text ) . ' ' . preg_replace( '/[^\p{L}\p{N} ]+/u', '', mb_strtolower( $text ) ) . ' ';
			}
			if ( '' !== $body ) {
				$wpdb->replace( self::table(), array( 'post_id' => $id, 'post_type' => $post->post_type, 'source' => $source, 'body' => $body ) );
			}
		}
	}

	/** Forget the index; it is built again from the start. */
	public static function reset() {
		delete_option( self::STATE );
		self::flush();
	}

	/**
	 * Settings were saved. The index is only built again when a setting changed what is stored in it.
	 *
	 * @param mixed $old   Settings before.
	 * @param mixed $saved Settings now.
	 */
	public static function settings_changed( $old, $saved ) {
		$old   = is_array( $old ) ? $old : array();
		$saved = is_array( $saved ) ? $saved : array();
		/** Settings that decide what the index holds. */
		$keys = (array) apply_filters( 'shopglut_search_index_settings', array( 'custom_fields', 'in_comments', 'in_posts', 'in_pages', 'custom_types' ) );
		foreach ( $keys as $key ) {
			if ( (string) ( $old[ $key ] ?? '' ) !== (string) ( $saved[ $key ] ?? '' ) ) {
				self::reset();
				return;
			}
		}
		self::flush();
	}

	/** New cache version, so old cached answers are not used. */
	public static function flush() {
		update_option( 'shopglut_search_version', (string) microtime( true ), false );
		delete_transient( 'sg_search_words' );
	}

	public function state() {
		return wp_parse_args( (array) get_option( self::STATE, array() ), array( 'last' => 0, 'done' => false ) );
	}

	/** Index the next batch. */
	public function build_batch() {
		global $wpdb;
		$state = $this->state();
		if ( $state['done'] ) {
			return;
		}
		if ( ! $state['last'] ) {
			$this->install();
			$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		$types = $this->post_types();
		if ( ! $types ) {
			return;
		}
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ') AND ID > %d ORDER BY ID LIMIT %d', array_merge( $types, array( $state['last'], self::BATCH ) ) ) );
		foreach ( $ids as $id ) {
			$this->index_post( (int) $id );
			$state['last'] = (int) $id;
		}
		$state['done'] = count( $ids ) < self::BATCH;
		update_option( self::STATE, $state, false );
		self::flush();
		if ( ! $state['done'] && ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + 5, self::CRON );
		}
	}

	/* ---------- Finding ---------- */

	/** Words of a search without stop words, at most six. */
	public function words( $q ) {
		$words = array_values( array_unique( array_filter( explode( ' ', trim( self::normalize( $q ) ) ), 'strlen' ) ) );
		$stop  = array_map( 'mb_strtolower', self::csv( $this->opt( 'stop_words', '' ) ) );
		$kept  = array_values( array_diff( $words, $stop ) );
		return array_slice( $kept ? $kept : $words, 0, 6 );
	}

	/** A category ID list with everything below those categories. */
	public static function with_children( $ids, $taxonomy = 'product_cat' ) {
		$ids = array_filter( array_map( 'absint', (array) $ids ) );
		foreach ( $ids as $id ) {
			$children = get_term_children( $id, $taxonomy );
			$ids      = array_merge( $ids, is_wp_error( $children ) ? array() : $children );
		}
		return array_values( array_unique( $ids ) );
	}

	/** A word and its singular / plural forms (English endings). */
	public function forms( $word ) {
		$forms = array( $word );
		if ( $this->opt( 'plurals', 1 ) && mb_strlen( $word ) > 3 ) {
			if ( preg_match( '/^(.+)ies$/u', $word, $m ) ) {
				$forms[] = $m[1] . 'y';
			} elseif ( preg_match( '/^(.+(?:ch|sh|ss|x))es$/u', $word, $m ) ) {
				$forms[] = $m[1];
			} elseif ( preg_match( '/^(.+[^s])s$/u', $word, $m ) ) {
				$forms[] = $m[1];
			} elseif ( preg_match( '/^(.+[^aeiou])y$/u', $word, $m ) ) {
				$forms[] = $m[1] . 'ies';
			} elseif ( $this->opt( 'exact', 0 ) && ! preg_match( '/s$/u', $word ) ) {
				// Without "whole words only", the word itself already matches its longer form.
				$forms[] = $word . ( preg_match( '/(?:ch|sh|x)$/u', $word ) ? 'es' : 's' );
			}
		}
		return $forms;
	}

	/** Sources switched on. */
	public function active_sources() {
		$map = array( 'title' => 'in_title', 'sku' => 'sku', 'excerpt' => 'in_excerpt', 'content' => 'content', 'terms' => 'terms', 'id' => 'in_id', 'author' => 'in_author', 'comments' => 'in_comments' );
		$off = array( 'in_id', 'in_author', 'in_comments' );
		$out = array();
		foreach ( $map as $source => $key ) {
			if ( $this->opt( $key, in_array( $key, $off, true ) ? 0 : 1 ) ) {
				$out[ $source ] = (int) $this->opt( 'weight_' . $source, self::WEIGHTS[ $source ] );
			}
		}
		if ( self::csv( $this->opt( 'custom_fields', '' ) ) ) {
			$out['fields'] = self::WEIGHTS['fields'];
		}
		return (array) apply_filters( 'shopglut_search_active_sources', $out );
	}

	/**
	 * Matching post IDs, best first.
	 *
	 * @param string $q    Text.
	 * @param array  $args type, limit, offset, category (term ID), orderby.
	 * @return array ids, total.
	 */
	public function find( $q, $args = array() ) {
		global $wpdb;
		$args    = wp_parse_args( $args, array( 'type' => 'product', 'limit' => 8, 'offset' => 0, 'category' => 0, 'orderby' => $this->opt( 'orderby', 'relevance' ) ) );
		$words   = $this->words( $q );
		$sources = $this->active_sources();
		$none    = array( 'ids' => array(), 'total' => 0 );
		if ( ! $words || ! $sources ) {
			return $none;
		}
		if ( ! $this->state()['done'] ) {
			$this->build_batch();
		}
		$exact = $this->opt( 'exact', 0 );
		$like  = static function ( $word ) use ( $wpdb, $exact ) {
			return '%' . ( $exact ? ' ' : '' ) . $wpdb->esc_like( $word ) . ( $exact ? ' ' : '' ) . '%';
		};
		$score  = array();
		$having = array();
		$any    = array();
		$sv     = array();
		$hv     = array();
		$av     = array();
		foreach ( $words as $word ) {
			$one = array();
			foreach ( $this->forms( $word ) as $form ) {
				$one[] = 'i.body LIKE %s';
				$hv[]  = $like( $form );
				$av[]  = $like( $form );
			}
			$one      = '(' . implode( ' OR ', $one ) . ')';
			$any[]    = $one;
			$having[] = "SUM($one) > 0";
		}
		// Score: each word in each source, with a bonus for the whole phrase in the name.
		foreach ( $words as $word ) {
			$forms = $this->forms( $word );
			$cases = '';
			foreach ( $sources as $source => $weight ) {
				foreach ( $forms as $form ) {
					$cases .= ' WHEN i.source = %s AND i.body LIKE %s THEN %d';
					array_push( $sv, $source, '% ' . $wpdb->esc_like( $form ) . '%', 2 * $weight );
				}
				foreach ( $forms as $form ) {
					$cases .= ' WHEN i.source = %s AND i.body LIKE %s THEN %d';
					array_push( $sv, $source, $like( $form ), $weight );
				}
			}
			$score[] = "SUM(CASE$cases ELSE 0 END)";
		}
		$phrase = ' ' . implode( ' ', $words );
		$names  = array_keys( $sources );
		$where  = array( 'p.post_status = \'publish\'', 'i.post_type = %s', 'i.source IN (' . implode( ',', array_fill( 0, count( $names ), '%s' ) ) . ')', '(' . implode( ' OR ', $any ) . ')' );
		$wv     = array_merge( array( $args['type'] ), $names, $av );

		$in_terms = static function ( $ids, $taxonomy ) use ( $wpdb ) {
			$ids = implode( ',', array_map( 'intval', $ids ) );
			return "SELECT r.object_id FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = r.term_taxonomy_id WHERE x.taxonomy = '" . esc_sql( $taxonomy ) . "' AND x.term_id IN ($ids)";
		};
		$excluded = array_filter( array_map( 'absint', self::csv( $this->opt( 'exclude_ids', '' ) ) ) );
		if ( $excluded ) {
			$where[] = 'i.post_id NOT IN (' . implode( ',', $excluded ) . ')';
		}
		if ( 'product' === $args['type'] ) {
			$cats = self::with_children( self::csv( $this->opt( 'exclude_cats', '' ) ) );
			if ( $cats ) {
				$where[] = 'i.post_id NOT IN (' . $in_terms( $cats, 'product_cat' ) . ')';
			}
			if ( $args['category'] ) {
				$where[] = 'i.post_id IN (' . $in_terms( self::with_children( $args['category'] ), 'product_cat' ) . ')';
			}
			$visibility = wc_get_product_visibility_term_ids();
			$hidden     = array( $visibility['exclude-from-search'] ?? 0 );
			if ( $this->opt( 'hide_out', 0 ) ) {
				$hidden[] = $visibility['outofstock'] ?? 0;
			}
			$where[] = "i.post_id NOT IN (SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN (" . implode( ',', array_map( 'intval', $hidden ) ) . '))';
		}
		/** Extra SQL conditions on i.post_id (Pro rules and filters). Values must already be escaped. */
		$extra = (array) apply_filters( 'shopglut_search_where', array(), $args );

		$orders = array(
			'relevance' => 'score DESC, p.menu_order, p.post_title',
			'title'     => 'p.post_title ASC',
			'newest'    => 'p.post_date DESC',
			'price_low' => 'price ASC, score DESC',
			'price_high' => 'price DESC, score DESC',
			'popular'   => 'sales DESC, score DESC',
		);
		$order  = $orders[ $args['orderby'] ] ?? $orders['relevance'];
		$join   = "JOIN {$wpdb->posts} p ON p.ID = i.post_id LEFT JOIN {$wpdb->wc_product_meta_lookup} l ON l.product_id = i.post_id";
		$sql    = 'SELECT SQL_CALC_FOUND_ROWS i.post_id, ' . implode( ' + ', $score ) . ' + MAX(CASE WHEN i.source = \'title\' AND i.body LIKE %s THEN 1000 ELSE 0 END) AS score, MAX(l.min_price) AS price, MAX(l.total_sales) AS sales FROM ' . self::table() . " i $join WHERE " . implode( ' AND ', $where );
		$values = array_merge( $sv, array( $wpdb->esc_like( $phrase ) . '%' ), $wv );
		$sql    = $wpdb->prepare( $sql, $values );
		if ( $extra ) {
			$sql .= ' AND ' . implode( ' AND ', $extra );
		}
		$logic = 'or' === $this->opt( 'logic', 'and' ) ? '' : ' HAVING ' . $wpdb->prepare( implode( ' AND ', $having ), $hv );
		$sql  .= " GROUP BY i.post_id$logic ORDER BY $order, i.post_id DESC " . $wpdb->prepare( 'LIMIT %d, %d', max( 0, (int) $args['offset'] ), max( 1, (int) $args['limit'] ) );
		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB -- Every value in $sql was prepared above; the rest is fixed text.
		$ids   = array_map( 'intval', $wpdb->get_col( $sql ) );
		return array( 'ids' => $ids, 'total' => (int) $wpdb->get_var( 'SELECT FOUND_ROWS()' ) );
	}

	/** Words of the published product names. */
	public function dictionary() {
		$words = get_transient( 'sg_search_words' );
		if ( ! is_array( $words ) ) {
			global $wpdb;
			$words = array();
			foreach ( $wpdb->get_col( "SELECT post_title FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND post_password = '' LIMIT 3000" ) as $title ) {
				foreach ( explode( ' ', trim( self::normalize( $title ) ) ) as $word ) {
					if ( mb_strlen( $word ) > 2 && strlen( $word ) < 60 ) {
						$words[ $word ] = true;
					}
				}
			}
			$words = array_map( 'strval', array_slice( array_keys( $words ), 0, 5000 ) );
			set_transient( 'sg_search_words', $words, 6 * HOUR_IN_SECONDS );
		}
		return $words;
	}

	/** A likely spelling: each unknown word swapped for the closest word of a product name. '' when none. */
	public function correct( $q ) {
		$words   = $this->dictionary();
		$out     = array();
		$changed = false;
		foreach ( $this->words( $q ) as $word ) {
			$best = $word;
			$gap  = mb_strlen( $word ) > 5 ? 3 : 2;
			if ( mb_strlen( $word ) > 2 && strlen( $word ) < 60 && ! in_array( $word, $words, true ) ) {
				foreach ( $words as $known ) {
					$distance = levenshtein( $word, $known );
					if ( $distance < $gap ) {
						$gap  = $distance;
						$best = $known;
					}
				}
			}
			$changed = $changed || $best !== $word;
			$out[]   = $best;
		}
		return $changed ? implode( ' ', $out ) : '';
	}

	/** Searches that complete the typed text, taken from product names. */
	public function suggest( $q, $limit = 5 ) {
		$q = trim( self::normalize( $q ) );
		if ( '' === $q ) {
			return array();
		}
		$parts = explode( ' ', $q );
		$last  = array_pop( $parts );
		$out   = array();
		foreach ( $this->dictionary() as $word ) {
			if ( $word !== $last && 0 === strpos( $word, $last ) ) {
				$out[] = trim( implode( ' ', $parts ) . ' ' . $word );
				if ( count( $out ) >= $limit ) {
					break;
				}
			}
		}
		return $out;
	}
}
