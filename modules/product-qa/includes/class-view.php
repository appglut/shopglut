<?php
/**
 * Product Q&A: FAQ lists (accordion), their look, and the FAQ shortcode.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Qa_View class.
 */
class ShopGlut_Product_Qa_View {

	const CAT = 'sg_faq_cat';

	private $module;

	/** @var array Look chosen on one block or shortcode; wins over the settings. */
	public $look = array();

	/** @var array FAQPage entries of this page, by question. */
	private static $entries = array();

	/** The free icon sets: key => name. */
	public static function icons() {
		return array(
			'plus'              => __( 'Plus / minus', 'shopglut' ),
			'plus-light'        => __( 'Thin plus / minus', 'shopglut' ),
			'circle'            => __( 'Plus in a circle', 'shopglut' ),
			'square'            => __( 'Plus in a square', 'shopglut' ),
			'solid'             => __( 'Plus in a filled circle', 'shopglut' ),
			'plus-close'        => __( 'Plus to close', 'shopglut' ),
			'plus-close-circle' => __( 'Plus to close, in a circle', 'shopglut' ),
			'chevron'           => __( 'Chevron', 'shopglut' ),
			'chevron-bold'      => __( 'Bold chevron', 'shopglut' ),
			'chevron-circle'    => __( 'Chevron in a circle', 'shopglut' ),
			'chevron-solid'     => __( 'Chevron in a filled circle', 'shopglut' ),
			'chevron-square'    => __( 'Chevron in a square', 'shopglut' ),
			'chevron-right'     => __( 'Chevron right', 'shopglut' ),
			'double-chevron'    => __( 'Double chevron', 'shopglut' ),
			'arrow'             => __( 'Arrow', 'shopglut' ),
			'arrow-circle'      => __( 'Arrow in a circle', 'shopglut' ),
			'arrow-right'       => __( 'Arrow right', 'shopglut' ),
			'caret'             => __( 'Caret', 'shopglut' ),
			'caret-right'       => __( 'Caret right', 'shopglut' ),
			'caret-circle'      => __( 'Caret in a circle', 'shopglut' ),
			'folder'            => __( 'Folder', 'shopglut' ),
			'switch'            => __( 'Switch', 'shopglut' ),
			'none'              => __( 'None', 'shopglut' ),
		);
	}

	/** Look keys a block, widget or shortcode may set. */
	public static function look_atts( $atts ) {
		return array_filter( array_intersect_key( (array) $atts, array_flip( array( 'layout', 'icon', 'icon_side', 'q_color', 'a_color', 'accent_color', 'width' ) ) ) );
	}

	public function __construct( $module ) {
		$this->module = $module;
	}

	private function opt( $key, $default = '' ) {
		return $this->module->setting( $key, $default );
	}

	/**
	 * A FAQ post as a list item.
	 *
	 * @param WP_Post $post       FAQ.
	 * @param int     $product_id Product the list is for (0: none).
	 * @return array
	 */
	public function item( $post, $product_id = 0 ) {
		$cats = taxonomy_exists( self::CAT ) ? get_the_terms( $post, self::CAT ) : array();
		return array(
			'id'   => (int) $post->ID,
			'q'    => $post->post_title,
			/**
			 * Answer HTML of a FAQ.
			 *
			 * @param string $html       HTML.
			 * @param int    $faq_id     FAQ.
			 * @param int    $product_id Product.
			 */
			'a'    => apply_filters( 'shopglut_qa_faq_answer', ShopGlut_Product_Rules::html( $post->post_content ), (int) $post->ID, $product_id ),
			'cats' => $cats && ! is_wp_error( $cats ) ? wp_list_pluck( $cats, 'name', 'term_id' ) : array(),
		);
	}

	/** Classes and colour variables of a wrapper. */
	public function wrapper_attributes( $args = array() ) {
		$args   = array_merge( $this->look, self::look_atts( $args ) );
		// A style chosen on one block or shortcode takes the place of the template.
		$design = isset( $args['layout'] ) ? '' : ShopGlut_Product_Qa_Templates::css_class();
		$layout = sanitize_html_class( $args['layout'] ?? 'plain' );
		$icon   = sanitize_html_class( $args['icon'] ?? $this->opt( 'icon', 'plus' ) );
		$side   = 'start' === ( $args['icon_side'] ?? $this->opt( 'icon_side', 'end' ) ) ? 'start' : 'end';
		$style  = '';
		foreach ( array( 'q_color' => '--sgqa-q', 'a_color' => '--sgqa-a', 'accent_color' => '--sgqa-accent' ) as $key => $var ) {
			$color = ShopGlut_Product_Qa_Templates::color( $args[ $key ] ?? $this->opt( $key ) );
			$style .= $color ? $var . ':' . $color . ';' : '';
			if ( $color && 'accent_color' === $key ) {
				$style .= '--sgqa-on:' . ShopGlut_Product_Qa_Templates::on_color( $color ) . ';';
			}
		}
		foreach ( array( 'q_size' => '--sgqa-qs', 'a_size' => '--sgqa-as' ) as $key => $var ) {
			$size = (int) $this->opt( $key, 0 );
			$style .= $size ? $var . ':' . $size . 'px;' : '';
		}
		$style .= $design ? ShopGlut_Product_Qa_Templates::own_vars() : '';
		$class = 'sg-qa sg-qa-layout-' . $layout . ' sg-qa-icon-' . $icon . ' sg-qa-side-' . $side . ( $design ? ' ' . $design : '' );
		$class = apply_filters( 'shopglut_qa_wrapper_class', $class, $args );
		return 'class="' . esc_attr( $class ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' );
	}

	/**
	 * Category buttons for a list of items.
	 *
	 * @param array $items Items.
	 */
	public function filter_buttons( $items ) {
		$cats = array();
		foreach ( $items as $item ) {
			$cats += $item['cats'];
		}
		if ( count( $cats ) < 2 ) {
			return;
		}
		echo '<p class="sg-qa-cats"><button type="button" class="is-on" data-cat="">' . esc_html__( 'All', 'shopglut' ) . '</button>';
		foreach ( $cats as $id => $name ) {
			echo '<button type="button" data-cat="' . (int) $id . '">' . esc_html( $name ) . '</button>';
		}
		echo '</p>';
	}

	/** Comments under a FAQ, with the standard WordPress comment handling. */
	private function comments( $faq_id ) {
		$list = get_comments( array( 'post_id' => $faq_id, 'status' => 'approve', 'type' => 'comment', 'order' => 'ASC', 'number' => 50 ) );
		echo '<div class="sg-qa-comments">';
		foreach ( $list as $comment ) {
			echo '<p><strong>' . esc_html( $comment->comment_author ) . ':</strong> ' . esc_html( $comment->comment_content ) . '</p>';
		}
		if ( comments_open( $faq_id ) && ( is_user_logged_in() || ! get_option( 'comment_registration' ) ) ) {
			$back = home_url( add_query_arg( array() ) );
			echo '<details class="sg-qa-reply"><summary>' . esc_html__( 'Add a comment', 'shopglut' ) . '</summary><form method="post" action="' . esc_url( site_url( '/wp-comments-post.php' ) ) . '">';
			if ( ! is_user_logged_in() ) {
				echo '<p><input type="text" name="author" required placeholder="' . esc_attr__( 'Your name', 'shopglut' ) . '"> <input type="email" name="email" required placeholder="' . esc_attr__( 'Your email', 'shopglut' ) . '"></p>';
			}
			echo '<p><textarea name="comment" rows="2" required aria-label="' . esc_attr__( 'Your comment', 'shopglut' ) . '"></textarea></p><input type="hidden" name="comment_post_ID" value="' . (int) $faq_id . '"><input type="hidden" name="redirect_to" value="' . esc_url( $back ) . '">';
			do_action( 'comment_form', $faq_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Lets anti-spam plugins add their fields.
			echo '<p><button type="submit" class="button">' . esc_html__( 'Send comment', 'shopglut' ) . '</button></p></form></details>';
		}
		echo '</div>';
	}

	/**
	 * Print FAQ items.
	 *
	 * @param array  $items Items: id, q, a, cats.
	 * @param string $open  none | first | all.
	 */
	public function faq_list( $items, $open = 'none' ) {
		if ( ! $items ) {
			return;
		}
		echo '<div class="sg-qa-faqs">';
		if ( $this->opt( 'expand_all', 0 ) && count( $items ) > 1 ) {
			echo '<p><button type="button" class="sg-qa-all" data-close="' . esc_attr__( 'Close all', 'shopglut' ) . '">' . esc_html__( 'Open all', 'shopglut' ) . '</button></p>';
		}
		foreach ( array_values( $items ) as $i => $item ) {
			$is_open = 'all' === $open || ( 'first' === $open && 0 === $i );
			echo '<details class="sg-qa-faq sg-qa-item"' . ( $item['id'] ? ' id="sg-faq-' . (int) $item['id'] . '" data-faq="' . (int) $item['id'] . '"' : '' ) . ' data-cats="' . esc_attr( implode( ' ', array_keys( $item['cats'] ) ) ) . '"' . ( $is_open ? ' open' : '' ) . '>';
			echo '<summary>' . esc_html( $item['q'] ) . '</summary><div class="sg-qa-answer">' . $item['a']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ShopGlut_Product_Rules::html() filters.
			if ( $item['id'] && $this->opt( 'faq_votes', 0 ) ) {
				echo '<p class="sg-qa-useful">' . esc_html__( 'Was this helpful?', 'shopglut' ) . ' <button type="button" class="sg-qa-vote" data-kind="yes" data-id="' . (int) $item['id'] . '">' . esc_html__( 'Yes', 'shopglut' ) . '</button> <button type="button" class="sg-qa-vote" data-kind="no" data-id="' . (int) $item['id'] . '">' . esc_html__( 'No', 'shopglut' ) . '</button></p>';
			}
			if ( $item['id'] && $this->opt( 'faq_comments', 0 ) ) {
				$this->comments( $item['id'] );
			}
			echo '</div></details>';
		}
		echo '</div>';
	}

	/** Search box. */
	public function search_box() {
		echo '<p><input type="search" class="sg-qa-search" placeholder="' . esc_attr__( 'Search questions and answers', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Search questions and answers', 'shopglut' ) . '"><span class="sg-qa-none" hidden>' . esc_html__( 'Nothing matches.', 'shopglut' ) . '</span></p>';
	}

	/** Collect FAQPage entries; one block per page is printed in the footer, each question once. */
	public function schema( $entries ) {
		if ( ! $entries || ! $this->opt( 'schema', 1 ) || self::seo_has_faq() ) {
			return;
		}
		foreach ( $entries as $entry ) {
			self::$entries[ md5( strtolower( $entry['name'] ) ) ] = $entry;
		}
		if ( ! has_action( 'wp_footer', array( __CLASS__, 'print_schema' ) ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'print_schema' ), 20 );
		}
	}

	/** Whether the page already has the FAQ block of an SEO plugin, which writes its own data. */
	private static function seo_has_faq() {
		$post = is_singular() ? get_post() : null;
		return $post && ( has_block( 'yoast/faq-block', $post ) || has_block( 'rank-math/faq-block', $post ) );
	}

	/** Print what was collected. */
	public static function print_schema() {
		if ( self::$entries ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_values( self::$entries ) ), JSON_HEX_TAG ) . '</script>';
			self::$entries = array();
		}
	}

	/**
	 * [shopglut_faqs]: the FAQ library on any page (help page, category list, chosen items, one product).
	 *
	 * Attributes: category (slugs), ids, product, search, filter, limit, per_page, orderby (order | newest | views),
	 * open (none | first | all), layout, icon.
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'category' => '', 'ids' => '', 'product' => 0, 'search' => 'no', 'filter' => 'no', 'limit' => 200, 'per_page' => 0, 'orderby' => 'order', 'open' => 'none', 'layout' => '', 'icon' => '', 'icon_side' => '', 'q_color' => '', 'a_color' => '', 'accent_color' => '', 'width' => '' ), $atts );
		if ( absint( $atts['product'] ) ) {
			$items = $this->module->faq_items( absint( $atts['product'] ) );
		} else {
			$query = array( 'post_type' => ShopGlut_Module_Product_Qa::FAQ, 'post_status' => 'publish', 'numberposts' => max( 1, min( 500, (int) $atts['limit'] ) ), 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
			if ( 'newest' === $atts['orderby'] ) {
				$query['orderby'] = array( 'date' => 'DESC' );
			} elseif ( 'views' === $atts['orderby'] ) {
				$query['meta_key'] = '_sg_views'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$query['orderby']  = array( 'meta_value_num' => 'DESC' );
			}
			if ( $atts['ids'] ) {
				$query['post__in'] = ShopGlut_Product_Rules::ids( $atts['ids'] );
				$query['orderby']  = 'post__in';
			}
			if ( $atts['category'] ) {
				$query['tax_query'] = array( array( 'taxonomy' => self::CAT, 'field' => 'slug', 'terms' => array_map( 'sanitize_title', explode( ',', $atts['category'] ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			}
			$query['suppress_filters'] = false; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- Translation plugins filter by language.
			$items                     = array_map( array( $this, 'item' ), get_posts( $query ) );
		}
		$items = array_slice( $items, 0, max( 1, (int) $atts['limit'] ) );
		if ( ! $items ) {
			return '';
		}
		$this->module->enqueue();
		ob_start();
		echo '<div ' . $this->wrapper_attributes( $atts ) . ' data-per="' . (int) $atts['per_page'] . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( 'yes' === $atts['search'] ) {
			$this->search_box();
		}
		if ( 'yes' === $atts['filter'] ) {
			$this->filter_buttons( $items );
		}
		$this->faq_list( $items, $atts['open'] );
		if ( (int) $atts['per_page'] && count( $items ) > (int) $atts['per_page'] ) {
			echo '<p><button type="button" class="button sg-qa-more" hidden>' . esc_html( $this->opt( 'more_text', '' ) ?: __( 'Show more', 'shopglut' ) ) . '</button></p>';
		}
		echo '</div>';
		$entries = array();
		foreach ( $items as $item ) {
			if ( '' !== trim( wp_strip_all_tags( $item['a'] ) ) ) {
				$entries[ md5( $item['q'] ) ] = array( '@type' => 'Question', 'name' => $item['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $item['a'] ) ) );
			}
		}
		$this->schema( array_values( $entries ) );
		return ob_get_clean();
	}
}
