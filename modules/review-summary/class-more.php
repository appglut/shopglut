<?php
/**
 * Review Summary, more: keeping the summary fresh (also daily or weekly), reviews of all language versions,
 * the low-rating list, and the block and Elementor widget.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Review_Summary_More class.
 */
class ShopGlut_Review_Summary_More {

	const DUE      = '_sg_rs_due';
	const DUE_HOOK = 'shopglut_review_summary_due';
	const SCHEDULE = 'shopglut_review_summary_schedule';

	/** @var ShopGlut_Module_Review_Summary */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
	}

	public function boot() {
		// A new, approved, held, edited or deleted review all change what the summary should say.
		add_action( 'comment_post', array( $this, 'changed' ), 30 );
		add_action( 'wp_set_comment_status', array( $this, 'changed' ), 20 );
		add_action( 'edit_comment', array( $this, 'changed' ), 20 );
		add_action( 'deleted_comment', array( $this, 'changed' ), 20, 2 );
		add_action( self::DUE_HOOK, array( $this, 'run_due' ) );
		add_action( 'admin_init', array( $this, 'schedule' ) );
		add_filter( 'comments_template_query_args', array( $this, 'all_languages' ) );
		add_action( 'admin_menu', array( $this, 'low_menu' ), 98 );
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'elementor/widgets/register', array( $this, 'elementor_widget' ) );
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'review-summary', $key, $default );
	}

	/** The product and, when chosen, its other language versions. @return int[] */
	public function product_ids( $product_id ) {
		$product_id = (int) $product_id;
		$ids        = array( $product_id );
		if ( ! $this->opt( 'combine', 0 ) ) {
			return $ids;
		}
		if ( function_exists( 'pll_get_post_translations' ) ) {
			$ids = array_merge( $ids, array_values( (array) pll_get_post_translations( $product_id ) ) );
		} elseif ( has_filter( 'wpml_get_element_translations' ) ) {
			$trid = apply_filters( 'wpml_element_trid', null, $product_id, 'post_product' );
			foreach ( (array) apply_filters( 'wpml_get_element_translations', null, $trid, 'post_product' ) as $translation ) {
				$ids[] = (int) ( $translation->element_id ?? 0 );
			}
		}
		/** The products whose reviews count as one. */
		$ids = (array) apply_filters( 'shopglut_review_translations', $ids, $product_id );
		return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	}

	/** The review list of a product page shows the reviews of all its language versions. */
	public function all_languages( $args ) {
		if ( ! is_singular( 'product' ) || empty( $args['post_id'] ) ) {
			return $args;
		}
		$ids = $this->product_ids( $args['post_id'] );
		if ( count( $ids ) > 1 ) {
			$args['post__in'] = $ids;
			unset( $args['post_id'] );
		}
		return $args;
	}

	/**
	 * A review changed: write again now, or note it for the daily or weekly run.
	 *
	 * @param int             $comment_id Comment id.
	 * @param WP_Comment|null $comment    The comment, when it is already deleted.
	 */
	public function changed( $comment_id, $comment = null ) {
		$comment = $comment instanceof WP_Comment ? $comment : get_comment( $comment_id );
		if ( ! $comment || 'review' !== $comment->comment_type ) {
			return;
		}
		foreach ( $this->product_ids( $comment->comment_post_ID ) as $id ) {
			if ( 'review' === $this->opt( 'update', 'review' ) ) {
				$this->module->queue( $id );
			} else {
				update_post_meta( $id, self::DUE, 1 );
			}
		}
	}

	/** Keep the recurring run in step with the setting. */
	public function schedule() {
		if ( ! function_exists( 'as_schedule_recurring_action' ) ) {
			return;
		}
		$want = (string) $this->opt( 'update', 'review' );
		$has  = (string) get_option( self::SCHEDULE, '' );
		if ( 'daily' !== $want && 'weekly' !== $want ) {
			if ( $has ) {
				as_unschedule_all_actions( self::DUE_HOOK, array(), 'shopglut' );
				delete_option( self::SCHEDULE );
				$this->run_due();
			}
			return;
		}
		if ( $has !== $want || ! as_has_scheduled_action( self::DUE_HOOK, array(), 'shopglut' ) ) {
			as_unschedule_all_actions( self::DUE_HOOK, array(), 'shopglut' );
			as_schedule_recurring_action( time() + HOUR_IN_SECONDS, 'weekly' === $want ? WEEK_IN_SECONDS : DAY_IN_SECONDS, self::DUE_HOOK, array(), 'shopglut' );
			update_option( self::SCHEDULE, $want, false );
		}
	}

	/** Queue every product whose reviews changed since the last run. */
	public function run_due() {
		$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'meta_key' => self::DUE, 'fields' => 'ids', 'numberposts' => 200 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( $ids as $id ) {
			delete_post_meta( $id, self::DUE );
			$this->module->queue( $id );
		}
	}

	/* Products rated low. */

	public function low_rated( $limit = 10 ) {
		global $wpdb;
		$max = (float) $this->opt( 'low_rating', 2.5 );
		return $wpdb->get_results( $wpdb->prepare( "SELECT l.product_id, l.average_rating, l.rating_count FROM {$wpdb->wc_product_meta_lookup} l JOIN {$wpdb->posts} p ON p.ID = l.product_id AND p.post_status = 'publish' AND p.post_type = 'product' WHERE l.rating_count >= %d AND l.average_rating <= %f ORDER BY l.average_rating ASC, l.rating_count DESC LIMIT %d", $this->module->minimum(), $max, $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/** A tab of the module. */
	public function low_menu() {
		if ( $this->opt( 'low', 1 ) ) {
			ShopGlut_Admin::add_page( 'review-summary', __( 'Low ratings', 'shopglut' ), 'edit_products', 'sg-low-ratings', array( $this, 'low_page' ), 'low-ratings' );
		}
	}

	public function low_page() {
		$rows = array();
		foreach ( $this->low_rated( 50 ) as $row ) {
			$saved      = get_post_meta( $row->product_id, ShopGlut_Module_Review_Summary::META, true );
			$complaints = array();
			foreach ( (array) ( is_array( $saved ) ? ( $saved['takeaways'] ?? array() ) : array() ) as $point ) {
				if ( 'negative' === $point['s'] ) {
					$complaints[] = $point['t'];
				}
			}
			$rows[] = array(
				'<a href="' . esc_url( (string) get_edit_post_link( $row->product_id, 'raw' ) ) . '">' . esc_html( get_the_title( $row->product_id ) ) . '</a>',
				$complaints ? esc_html( implode( '; ', $complaints ) ) : '—',
				(int) $row->rating_count,
				esc_html( number_format_i18n( (float) $row->average_rating, 1 ) ) . ' / 5',
			);
		}
		/* translators: %s: rating. */
		ShopGlut_Screen::open( __( 'Products with a low rating', 'shopglut' ), sprintf( __( 'An average of %s out of 5 or less, lowest first.', 'shopglut' ), number_format_i18n( (float) $this->opt( 'low_rating', 2.5 ), 1 ) ) );
		ShopGlut_Screen::card();
		ShopGlut_Screen::table( array( __( 'Product', 'shopglut' ), __( 'Complaints in the summary', 'shopglut' ), __( 'Ratings', 'shopglut' ), __( 'Average', 'shopglut' ) ), $rows, __( 'No product has a low rating.', 'shopglut' ), array( 2, 3 ) );
		ShopGlut_Screen::close();
	}

	/* Block and Elementor widget: both print the shortcode. */

	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script( 'sg-review-summary-block', plugins_url( 'assets/block.js', __FILE__ ), array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), SHOPGLUT_VERSION, true );
		register_block_type(
			'shopglut/review-summary',
			array(
				'api_version'     => 2,
				'title'           => __( 'ShopGlut review summary', 'shopglut' ),
				'editor_script'   => 'sg-review-summary-block',
				'attributes'      => array( 'id' => array( 'type' => 'integer', 'default' => 0 ) ),
				'render_callback' => function ( $attributes ) {
					return $this->module->shortcode( array( 'id' => absint( $attributes['id'] ?? 0 ) ) );
				},
			)
		);
	}

	public function elementor_widget( $manager ) {
		if ( class_exists( '\Elementor\Widget_Base' ) ) {
			require_once __DIR__ . '/includes/class-elementor.php';
			$manager->register( new ShopGlut_Review_Summary_Elementor() );
		}
	}
}
