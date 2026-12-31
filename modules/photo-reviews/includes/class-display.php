<?php
/**
 * Showing reviews: sorting, verified badge, colours, review lists anywhere, trust badge, search data.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Review_Display class.
 */
class ShopGlut_Review_Display {

	/** @var ShopGlut_Module_Photo_Reviews */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_shortcode( 'shopglut_reviews', array( $this, 'reviews' ) );
		add_shortcode( 'shopglut_review_form', array( $this, 'form' ) );
		add_shortcode( 'shopglut_trust_badge', array( $this, 'trust_badge' ) );
		add_filter( 'comments_template_query_args', array( $this, 'sort_query' ), 20 );
		add_filter( 'woocommerce_product_review_list_args', array( $this, 'keep_order' ) );
		add_action( 'woocommerce_review_before_comment_meta', array( $this, 'badge' ), 20 );
		add_filter( 'woocommerce_structured_data_review', array( $this, 'structured' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'init', array( $this, 'block' ) );
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'photo-reviews', $key, $default );
	}

	public function assets() {
		if ( function_exists( 'is_product' ) && is_product() ) {
			$this->module->enqueue();
		}
	}

	/** Colour settings and custom CSS, added to the stylesheet. */
	public function css() {
		$css  = '';
		$star = sanitize_hex_color( (string) $this->opt( 'star_color' ) );
		$bar  = sanitize_hex_color( (string) $this->opt( 'bar_color' ) );
		if ( $star ) {
			$css .= '.woocommerce #reviews .star-rating span,.sg-reviews .sg-stars{color:' . $star . '}';
		}
		if ( $bar ) {
			$css .= '.sg-review-summary-bars b{background:' . $bar . '}';
		}
		$skin = ShopGlut_Kit::get( 'photo-reviews' );
		$skin = $skin ? $skin->style() : '';
		if ( $skin ) {
			// The template's colors for the reviews themselves; the summary above them has its own box.
			$css .= '#reviews,.sg-reviews{' . $skin . '}';
		}
		return $css . wp_strip_all_tags( (string) $this->opt( 'custom_css' ) );
	}

	public static function sorts() {
		return array(
			'newest'  => __( 'Newest', 'shopglut' ),
			'oldest'  => __( 'Oldest', 'shopglut' ),
			'highest' => __( 'Highest rating', 'shopglut' ),
			'lowest'  => __( 'Lowest rating', 'shopglut' ),
			'helpful' => __( 'Most helpful', 'shopglut' ),
			'photos'  => __( 'Photos first', 'shopglut' ),
		);
	}

	private function chosen_sort() {
		$sort = isset( $_GET['sg_sort'] ) ? sanitize_key( $_GET['sg_sort'] ) : (string) $this->opt( 'default_sort' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( self::sorts()[ $sort ] ) ? $sort : '';
	}

	/** Comment query arguments for a sort order. */
	public static function sort_args( $sort, $args ) {
		$args['orderby'] = 'comment_date_gmt';
		$args['order']   = 'oldest' === $sort ? 'ASC' : 'DESC';
		if ( 'photos' === $sort ) {
			$args['sg_photo_first'] = true;
			if ( ! has_filter( 'comments_clauses', array( __CLASS__, 'photo_first' ) ) ) {
				add_filter( 'comments_clauses', array( __CLASS__, 'photo_first' ), 10, 2 );
			}
		}
		$key             = array( 'highest' => 'rating', 'lowest' => 'rating', 'helpful' => '_sg_helpful' );
		if ( isset( $key[ $sort ] ) ) {
			// Reviews without the value stay in the list.
			$args['meta_query'][] = array(
				'relation' => 'OR',
				'sg_value' => array( 'key' => $key[ $sort ], 'compare' => 'EXISTS', 'type' => 'NUMERIC' ),
				array( 'key' => $key[ $sort ], 'compare' => 'NOT EXISTS' ),
			);
			$args['orderby'] = array( 'sg_value' => 'lowest' === $sort ? 'ASC' : 'DESC', 'comment_date_gmt' => 'DESC' );
		}
		return $args;
	}

	/** Reviews with photos before the rest, newest first within each. */
	public static function photo_first( $clauses, $query ) {
		global $wpdb;
		if ( ! empty( $query->query_vars['sg_photo_first'] ) && empty( $query->query_vars['count'] ) ) {
			$clauses['orderby'] = $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->commentmeta} sgp WHERE sgp.comment_id = {$wpdb->comments}.comment_ID AND sgp.meta_key = %s) DESC, ", '_sg_review_photos' ) . $clauses['orderby']; // phpcs:ignore WordPress.DB.PreparedSQL
		}
		return $clauses;
	}

	public function sort_query( $args ) {
		if ( ! is_singular( 'product' ) ) {
			return $args;
		}
		if ( ! empty( $_GET['sg_verified'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args['meta_query'][] = array( 'key' => 'verified', 'value' => 1 );
		}
		$sort = $this->chosen_sort();
		return $sort ? self::sort_args( $sort, $args ) : $args;
	}

	/** WordPress must not turn our order around. */
	public function keep_order( $args ) {
		if ( $this->chosen_sort() ) {
			$args['reverse_top_level'] = false;
		}
		return $args;
	}

	/** Sort menu and verified filter above the reviews. */
	public function toolbar( $product ) {
		if ( ! $this->opt( 'sorting', 1 ) || ! $product->get_review_count() ) {
			return '';
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$verified = ! empty( $_GET['sg_verified'] );
		$base     = get_permalink( $product->get_id() );
		$out      = '<form class="sg-review-toolbar" method="get" action="' . esc_url( $base ) . '#reviews">';
		// Keep what the address already says (plain permalinks, other filters).
		wp_parse_str( (string) wp_parse_url( $base, PHP_URL_QUERY ), $keep );
		foreach ( array( 'sg_rating', 'sg_photos' ) as $name ) {
			if ( ! empty( $_GET[ $name ] ) ) {
				$keep[ $name ] = absint( $_GET[ $name ] );
			}
		}
		// phpcs:enable
		foreach ( $keep as $name => $value ) {
			$out .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		$out .= '<label>' . esc_html__( 'Sort', 'shopglut' ) . ' <select name="sg_sort">';
		$now  = $this->chosen_sort();
		foreach ( self::sorts() as $key => $label ) {
			$out .= '<option value="' . esc_attr( $key ) . '"' . selected( $now ? $now : 'newest', $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$out .= '</select></label> <label><input type="checkbox" name="sg_verified" value="1"' . checked( $verified, true, false ) . '> ' . esc_html__( 'Verified buyers only', 'shopglut' ) . '</label> <button type="submit" class="button">' . esc_html__( 'Apply', 'shopglut' ) . '</button></form>';
		return $out . $this->tag_bar( $product );
	}

	/** Links that filter a product's reviews by tag. */
	private function tag_bar( $product ) {
		$tags = array();
		foreach ( get_comments( array( 'post_id' => $product->get_id(), 'status' => 'approve', 'meta_key' => ShopGlut_Review_Reviewing::TAGS, 'number' => 200 ) ) as $c ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$tags = array_merge( $tags, ShopGlut_Review_Reviewing::tags( $c->comment_ID ) );
		}
		$tags = array_slice( array_unique( $tags ), 0, 15 );
		if ( ! $tags ) {
			return '';
		}
		$out = '<p class="sg-review-tags">';
		foreach ( $tags as $tag ) {
			$out .= '<a rel="nofollow" href="' . esc_url( add_query_arg( 'sg_tag', rawurlencode( $tag ), get_permalink( $product->get_id() ) ) . '#reviews' ) . '">' . esc_html( $tag ) . '</a> ';
		}
		return $out . '</p>';
	}

	public function badge( $comment ) {
		if ( $this->opt( 'badge', 0 ) && wc_review_is_from_verified_owner( $comment->comment_ID ) ) {
			echo '<span class="sg-verified">✓ ' . esc_html( (string) apply_filters( 'shopglut_review_badge_text', __( 'Verified buyer', 'shopglut' ) ) ) . '</span>';
		}
	}

	/** Review photos in the product's search data. */
	public function structured( $markup, $comment ) {
		$urls = array_values( array_filter( array_map( 'wp_get_attachment_image_url', array_filter( array_map( 'absint', (array) get_comment_meta( $comment->comment_ID, ShopGlut_Module_Photo_Reviews::META, true ) ) ) ) ) );
		if ( $urls ) {
			$markup['image'] = $urls;
		}
		return $markup;
	}

	/** [shopglut_reviews product="" category="" layout="grid" number="12" columns="3" rating="" photos="" sort="newest"] */
	public function reviews( $atts ) {
		$atts = shortcode_atts(
			array( 'product' => '', 'category' => '', 'layout' => 'grid', 'number' => 12, 'columns' => 3, 'rating' => '', 'photos' => '', 'sort' => 'newest', 'show_product' => 'yes' ),
			$atts
		);
		$args = array( 'status' => 'approve', 'type' => 'review', 'post_type' => 'product', 'post_status' => 'publish', 'number' => min( 100, max( 1, (int) $atts['number'] ) ), 'meta_query' => array() ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$ids  = array_filter( array_map( 'absint', explode( ',', $atts['product'] ) ) );
		if ( $atts['category'] ) {
			$in  = get_posts( array( 'post_type' => 'product', 'fields' => 'ids', 'numberposts' => 500, 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array_map( 'sanitize_title', explode( ',', $atts['category'] ) ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$ids = $ids ? array_intersect( $ids, $in ) : $in;
			$ids = $ids ? $ids : array( -1 );
		}
		if ( $ids ) {
			$args['post__in'] = array_values( $ids );
		}
		$ratings = array_filter( array_map( 'absint', explode( ',', $atts['rating'] ) ) );
		if ( $ratings ) {
			$args['meta_query'][] = array( 'key' => 'rating', 'value' => $ratings, 'compare' => 'IN' );
		}
		if ( 'yes' === $atts['photos'] ) {
			$args['meta_query'][] = array( 'key' => ShopGlut_Module_Photo_Reviews::META, 'compare' => 'EXISTS' );
		}
		$reviews = get_comments( self::sort_args( isset( self::sorts()[ $atts['sort'] ] ) ? $atts['sort'] : 'newest', $args ) );
		if ( ! $reviews ) {
			return '';
		}
		$this->module->enqueue();
		$layout = in_array( $atts['layout'], array( 'grid', 'list', 'masonry', 'slider' ), true ) ? $atts['layout'] : 'grid';
		$class  = (string) apply_filters( 'shopglut_reviews_class', 'sg-reviews is-' . $layout, $atts );
		$out    = '<div class="' . esc_attr( $class ) . '" style="--sg-cols:' . min( 6, max( 1, (int) $atts['columns'] ) ) . '">';
		foreach ( $reviews as $c ) {
			$rating = (int) get_comment_meta( $c->comment_ID, 'rating', true );
			$thumbs = $this->module->thumbs( array_filter( array_map( 'absint', (array) get_comment_meta( $c->comment_ID, ShopGlut_Module_Photo_Reviews::META, true ) ) ) );
			$out   .= '<article class="sg-review-card">';
			if ( $thumbs ) {
				$out .= '<div class="sg-review-photos">' . $thumbs . '</div>';
			}
			/* translators: %d: stars. */
			$out .= '<div class="sg-stars" role="img" aria-label="' . esc_attr( sprintf( __( '%d out of 5', 'shopglut' ), $rating ) ) . '">' . str_repeat( '★', $rating ) . str_repeat( '☆', max( 0, 5 - $rating ) ) . '</div>';
			$out .= (string) apply_filters( 'shopglut_review_card_top', '', $c );
			$out .= '<p>' . esc_html( wp_trim_words( $c->comment_content, 60 ) ) . '</p><footer><strong>' . esc_html( get_comment_author( $c ) ) . '</strong> · ' . esc_html( get_comment_date( '', $c ) );
			if ( 'yes' === $atts['show_product'] ) {
				$out .= '<br><a href="' . esc_url( get_permalink( $c->comment_post_ID ) ) . '">' . esc_html( get_the_title( $c->comment_post_ID ) ) . '</a>';
			}
			$out .= '</footer></article>';
		}
		return $out . '</div>';
	}

	/** [shopglut_review_form id=""]: the product's review form on any page. */
	public function form( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts );
		$id   = absint( $atts['id'] ) ? absint( $atts['id'] ) : (int) get_the_ID();
		if ( 'product' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || ! comments_open( $id ) || post_password_required( $id ) ) {
			return '';
		}
		$this->module->enqueue();
		ob_start();
		$this->module->order_form->one_form( $id, null );
		return ob_get_clean();
	}

	/** Average and count over every published review in the shop. */
	public static function totals() {
		$totals = get_transient( 'sg_review_totals' );
		if ( ! is_array( $totals ) ) {
			global $wpdb;
			$row    = $wpdb->get_row( "SELECT COUNT(*) AS n, AVG(m.meta_value) AS a FROM {$wpdb->comments} c JOIN {$wpdb->commentmeta} m ON m.comment_id = c.comment_ID AND m.meta_key = 'rating' JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID AND p.post_type = 'product' AND p.post_status = 'publish' WHERE c.comment_approved = '1' AND c.comment_type = 'review' AND m.meta_value > 0" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$totals = array( 'count' => (int) $row->n, 'average' => round( (float) $row->a, 1 ) );
			set_transient( 'sg_review_totals', $totals, HOUR_IN_SECONDS );
		}
		return $totals;
	}

	public function trust_badge() {
		$t = self::totals();
		if ( ! $t['count'] ) {
			return '';
		}
		$this->module->enqueue();
		/* translators: 1: average, 2: number of reviews. */
		return '<div class="sg-trust-badge"><span class="sg-stars" aria-hidden="true">★</span> ' . esc_html( sprintf( __( '%1$s out of 5 from %2$s reviews', 'shopglut' ), number_format_i18n( $t['average'], 1 ), number_format_i18n( $t['count'] ) ) ) . '</div>';
	}

	/** A "Customer reviews" block that draws the shortcode. */
	public function block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script( 'sg-reviews-block', $this->module->url . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), SHOPGLUT_VERSION, true );
		register_block_type(
			'shopglut/reviews',
			array(
				'api_version'     => 3,
				'editor_script'   => 'sg-reviews-block',
				'attributes'      => array(
					'layout' => array( 'type' => 'string', 'default' => 'grid' ),
					'number' => array( 'type' => 'number', 'default' => 12 ),
				),
				'render_callback' => function ( $atts ) {
					return $this->reviews( $atts );
				},
			)
		);
	}
}
