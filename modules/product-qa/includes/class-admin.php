<?php
/**
 * Product Q&A admin: the FAQ screen, FAQs picked on a product, and a "Product questions" menu that opens the
 * comment list on unanswered questions.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Qa_Admin class.
 */
class ShopGlut_Product_Qa_Admin {

	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'add_meta_boxes_' . ShopGlut_Module_Product_Qa::FAQ, array( $this, 'meta_boxes' ) );
		add_action( 'save_post_' . ShopGlut_Module_Product_Qa::FAQ, array( $this, 'save' ) );
		ShopGlut_Product_Rules::duplicable( ShopGlut_Module_Product_Qa::FAQ, ShopGlut_Module_Product_Qa::FAQ_META );
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_filter( 'comments_list_table_query_args', array( $this, 'list_questions' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_sg_faq_order', array( $this, 'ajax_order' ) );
		add_action( 'pre_get_posts', array( $this, 'list_order' ) );
		add_filter( 'manage_' . ShopGlut_Module_Product_Qa::FAQ . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . ShopGlut_Module_Product_Qa::FAQ . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
	}

	/** Content types whose comments can be questions. */
	private function types() {
		return (array) apply_filters( 'shopglut_qa_post_types', array( 'product' ) );
	}

	public function assets( $hook ) {
		$screen = get_current_screen();
		$list   = 'edit.php' === $hook && ShopGlut_Module_Product_Qa::FAQ === $screen->post_type;
		$edit   = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && in_array( $screen->post_type, array( ShopGlut_Module_Product_Qa::FAQ ), true );
		$studio = ShopGlut_Admin::is_tab( 'product-qa', 'faq-studio' );
		if ( $list || $edit || $studio || ShopGlut_Admin::is_tab( 'product-qa', 'tools' ) || ShopGlut_Admin::is_tab( 'product-qa', 'report' ) ) {
			wp_enqueue_script( 'sg-qa-admin', $this->module->url . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), SHOPGLUT_VERSION, true );
			if ( $studio ) {
				wp_enqueue_style( 'sg-qa', $this->module->url . 'assets/qa.css', array(), SHOPGLUT_VERSION );
			}
			wp_localize_script( 'sg-qa-admin', 'sgQaAdmin', array( 'nonce' => wp_create_nonce( 'sg_qa_admin' ), 'sortList' => $list, 'working' => __( 'Working…', 'shopglut' ), 'failed' => __( 'That did not work.', 'shopglut' ) ) );
		}
	}

	/** The FAQ list is shown in its own order, so rows can be dragged. */
	public function list_order( $query ) {
		if ( is_admin() && $query->is_main_query() && ShopGlut_Module_Product_Qa::FAQ === $query->get( 'post_type' ) && ! $query->get( 'orderby' ) ) {
			$query->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
		}
	}

	/** Save the dragged order. The FAQs of one screen swap their order numbers among themselves. */
	public function ajax_order() {
		check_ajax_referer( 'sg_qa_admin' );
		$ids = array_values( array_filter( ShopGlut_Product_Rules::ids( isset( $_POST['ids'] ) ? wp_unslash( $_POST['ids'] ) : array() ), static function ( $id ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			return ShopGlut_Module_Product_Qa::FAQ === get_post_type( $id ) && current_user_can( 'edit_post', $id );
		} ) );
		if ( ! $ids ) {
			wp_send_json_error();
		}
		$start = min( array_map( static function ( $id ) {
			return (int) get_post_field( 'menu_order', $id );
		}, $ids ) );
		foreach ( $ids as $i => $id ) {
			wp_update_post( array( 'ID' => $id, 'menu_order' => $start + $i ) );
		}
		wp_send_json_success();
	}

	public function columns( $columns ) {
		return $columns + array( 'sg_views' => __( 'Opened', 'shopglut' ), 'sg_helpful' => __( 'Helpful yes / no', 'shopglut' ) );
	}

	public function column( $column, $id ) {
		if ( 'sg_views' === $column ) {
			echo (int) get_post_meta( $id, '_sg_views', true );
		} elseif ( 'sg_helpful' === $column ) {
			echo (int) get_post_meta( $id, '_sg_yes', true ) . ' / ' . (int) get_post_meta( $id, '_sg_no', true );
		}
	}

	/**
	 * WooCommerce takes all product comments off the Comments screen, which would leave the "Product questions"
	 * list empty. Put them back for that list only.
	 *
	 * @param array $args Comment query of the list table.
	 * @return array
	 */
	public function list_questions( $args ) {
		if ( is_array( $args ) && isset( $args['type'] ) && ShopGlut_Module_Product_Qa::TYPE === $args['type'] ) {
			$args['post_type'] = $this->types();
		}
		return $args;
	}

	public function menu() {
		ShopGlut_Admin::add_list( 'product-qa', __( 'Questions', 'shopglut' ), 'moderate_comments', 'edit-comments.php?comment_type=' . ShopGlut_Module_Product_Qa::TYPE, $this->unanswered_count() );
		ShopGlut_Admin::add_list( 'product-qa', __( 'FAQ categories', 'shopglut' ), 'manage_categories', 'edit-tags.php?taxonomy=sg_faq_cat&post_type=' . ShopGlut_Module_Product_Qa::FAQ );
	}

	/** Approved or held questions that have no approved answer. */
	public function unanswered_count() {
		global $wpdb;
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->comments} q WHERE q.comment_type = %s AND q.comment_parent = 0 AND q.comment_approved IN ('0','1') AND NOT EXISTS (SELECT 1 FROM {$wpdb->comments} a WHERE a.comment_parent = q.comment_ID AND a.comment_approved = '1')",
				ShopGlut_Module_Product_Qa::TYPE
			)
		);
	}

	public function meta_boxes( $post ) {
		add_meta_box( 'sgfaq', __( 'Where this FAQ shows', 'shopglut' ), array( $this, 'box' ), $post->post_type, 'normal', 'high' );
	}

	public function box( $post ) {
		wp_nonce_field( 'sgfaq_save', 'sgfaq_nonce' );
		echo '<p class="description">' . esc_html__( 'The title is the question; the text above is the answer.', 'shopglut' ) . '</p>';
		echo '<p><button type="button" class="button" id="sg-faq-improve">' . esc_html__( 'Improve the answer with AI', 'shopglut' ) . '</button> <select id="sg-faq-tone"><option value="improve">' . esc_html__( 'Improve', 'shopglut' ) . '</option><option value="shorter">' . esc_html__( 'Shorter', 'shopglut' ) . '</option><option value="longer">' . esc_html__( 'Longer', 'shopglut' ) . '</option><option value="friendly">' . esc_html__( 'Friendlier', 'shopglut' ) . '</option><option value="professional">' . esc_html__( 'More professional', 'shopglut' ) . '</option></select></p><textarea id="sg-faq-improved" rows="4" style="width:100%;display:none"></textarea>';
		ShopGlut_Product_Rules::fields( ShopGlut_Product_Rules::clean( (array) get_post_meta( $post->ID, ShopGlut_Module_Product_Qa::FAQ_META, true ) ), 'sgfaq', __( 'FAQ', 'shopglut' ) );
	}

	public function save( $post_id ) {
		if ( ! isset( $_POST['sgfaq_nonce'], $_POST['sgfaq'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sgfaq_nonce'] ), 'sgfaq_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, ShopGlut_Module_Product_Qa::FAQ_META, ShopGlut_Product_Rules::clean( (array) wp_unslash( $_POST['sgfaq'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() sanitizes.
	}
}
