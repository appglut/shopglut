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
		add_action( 'woocommerce_product_options_related', array( $this, 'product_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product' ) );
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_filter( 'comments_list_table_query_args', array( $this, 'list_questions' ), 20 );
		add_action( 'add_meta_boxes_product', array( $this, 'product_boxes' ) );
		add_action( 'save_post_product', array( $this, 'save_boxes' ) );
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
		$edit   = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && in_array( $screen->post_type, array( 'product', ShopGlut_Module_Product_Qa::FAQ ), true );
		if ( $list || $edit || false !== strpos( $hook, 'sg-qa' ) ) {
			wp_enqueue_script( 'sg-qa-admin', $this->module->url . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), SHOPGLUT_VERSION, true );
			if ( false !== strpos( $hook, 'sg-qa-studio' ) ) {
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

	public function product_boxes() {
		add_meta_box( 'sg-own-faqs', __( 'FAQs of this product', 'shopglut' ), array( $this, 'own_box' ), 'product' );
		add_meta_box( 'sg-product-qa', __( 'Customer questions', 'shopglut' ), array( $this, 'qa_box' ), 'product' );
	}

	/** One editable FAQ row. */
	private static function own_row( $i, $q, $a ) {
		return '<div class="sg-own-row" style="border:1px solid #dcdcde;padding:8px;margin:6px 0;background:#fff"><p style="display:flex;gap:8px;align-items:center;margin:0 0 6px"><span class="dashicons dashicons-menu" style="cursor:move"></span><input type="text" style="flex:1" name="sg_own[' . esc_attr( $i ) . '][q]" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr__( 'Question', 'shopglut' ) . '"><button type="button" class="button-link-delete sg-own-remove">' . esc_html__( 'Remove', 'shopglut' ) . '</button></p><textarea style="width:100%" rows="3" name="sg_own[' . esc_attr( $i ) . '][a]" placeholder="' . esc_attr__( 'Answer (HTML allowed)', 'shopglut' ) . '">' . esc_textarea( $a ) . '</textarea></div>';
	}

	public function own_box( $post ) {
		wp_nonce_field( 'sg_qa_box', 'sg_qa_box_nonce' );
		echo '<div id="sg-own-list">';
		foreach ( array_values( array_filter( (array) get_post_meta( $post->ID, '_sg_own_faqs', true ) ) ) as $i => $row ) {
			echo self::own_row( $i, $row['q'], $row['a'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in own_row().
		}
		echo '</div><script type="text/html" id="sg-own-tpl">' . self::own_row( '__i__', '', '' ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><button type="button" class="button" id="sg-own-add">' . esc_html__( 'Add FAQ', 'shopglut' ) . '</button> ';
		echo '<button type="button" class="button" id="sg-own-fill" data-product="' . (int) $post->ID . '">' . esc_html__( 'Fill from product data', 'shopglut' ) . '</button> ';
		echo '<button type="button" class="button" id="sg-own-ai" data-product="' . (int) $post->ID . '">' . esc_html__( 'Write with AI', 'shopglut' ) . '</button> <select id="sg-own-ai-count"><option>3</option><option selected>5</option><option>10</option></select> <span class="description" id="sg-own-ai-note">' . esc_html__( 'Uses the AI connected in Settings > Connectors. Check every answer before saving.', 'shopglut' ) . '</span></p>';
	}

	public function qa_box( $post ) {
		$questions = get_comments( array( 'post_id' => $post->ID, 'type' => ShopGlut_Module_Product_Qa::TYPE, 'parent' => 0, 'status' => 'all', 'number' => 50 ) );
		// The dragged order; questions without a place stay on top.
		$place = static function ( $q ) {
			$at = get_comment_meta( $q->comment_ID, '_sg_order', true );
			return '' === $at ? -1 : (int) $at;
		};
		usort(
			$questions,
			static function ( $a, $b ) use ( $place ) {
				return $place( $a ) <=> $place( $b );
			}
		);
		echo '<input type="hidden" name="sg_q_sorted" id="sg-q-sorted" value=""><div id="sg-q-list">';
		foreach ( $questions as $q ) {
			$id = (int) $q->comment_ID;
			echo '<div class="sg-q-row" style="border-bottom:1px solid #dcdcde;padding:8px 0;background:#fff"><input type="hidden" name="sg_q_order[]" value="' . esc_attr( $id ) . '"><p><span class="dashicons dashicons-menu" style="cursor:move" title="' . esc_attr__( 'Drag to reorder', 'shopglut' ) . '"></span> <strong>' . esc_html( $q->comment_content ) . '</strong> — ' . esc_html( $q->comment_author ) . ( '1' === (string) $q->comment_approved ? '' : ' <em>(' . esc_html__( 'held', 'shopglut' ) . ')</em>' ) . '</p>';
			foreach ( get_comments( array( 'parent' => $id, 'status' => 'all', 'order' => 'ASC' ) ) as $a ) {
				echo '<p style="margin-left:20px">' . esc_html( wp_strip_all_tags( $a->comment_content ) ) . ' <a href="' . esc_url( get_edit_comment_link( $a ) ) . '">' . esc_html__( 'Edit', 'shopglut' ) . '</a></p>';
			}
			echo '<textarea rows="2" style="width:100%" id="sg-reply-' . $id . '" name="sg_q[' . $id . '][answer]" placeholder="' . esc_attr__( 'Write an answer', 'shopglut' ) . '"></textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<p>';
			if ( '1' !== (string) $q->comment_approved ) {
				echo '<label><input type="checkbox" name="sg_q[' . $id . '][approve]" value="1"> ' . esc_html__( 'Approve', 'shopglut' ) . '</label> &nbsp; '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '<label><input type="checkbox" name="sg_q[' . $id . '][trash]" value="1"> ' . esc_html__( 'Delete', 'shopglut' ) . '</label> &nbsp; <a href="' . esc_url( get_edit_comment_link( $q ) ) . '">' . esc_html__( 'Edit question', 'shopglut' ) . '</a> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo apply_filters( 'shopglut_qa_box_actions', '', $q ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div><p><strong>' . esc_html__( 'Add a question and answer yourself', 'shopglut' ) . '</strong></p><p><input type="text" style="width:100%" name="sg_new_q" placeholder="' . esc_attr__( 'Question', 'shopglut' ) . '"></p><p><textarea rows="2" style="width:100%" name="sg_new_a" placeholder="' . esc_attr__( 'Answer', 'shopglut' ) . '"></textarea></p><p class="description">' . esc_html__( 'Saved together with the product.', 'shopglut' ) . '</p>';
	}

	/** A comment written by the current user. */
	private function store_comment( $post_id, $text, $parent = 0 ) {
		$user = wp_get_current_user();
		return wp_insert_comment( wp_slash( array( 'comment_post_ID' => $post_id, 'comment_parent' => $parent, 'comment_content' => $text, 'comment_type' => $parent ? 'comment' : ShopGlut_Module_Product_Qa::TYPE, 'comment_author' => $user->display_name, 'comment_author_email' => $user->user_email, 'user_id' => $user->ID, 'comment_approved' => 1 ) ) );
	}

	public function save_boxes( $post_id ) {
		if ( ! isset( $_POST['sg_qa_box_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sg_qa_box_nonce'] ), 'sg_qa_box' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$own = array();
		foreach ( (array) wp_unslash( isset( $_POST['sg_own'] ) ? $_POST['sg_own'] : array() ) as $row ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$q = sanitize_text_field( $row['q'] ?? '' );
			$a = wp_kses_post( $row['a'] ?? '' );
			if ( '' !== $q && '' !== trim( $a ) ) {
				$own[] = array( 'q' => $q, 'a' => $a );
			}
		}
		update_post_meta( $post_id, '_sg_own_faqs', wp_slash( $own ) );
		// Saving must not run again for the comments written below.
		remove_action( 'save_post_product', array( $this, 'save_boxes' ) );
		if ( current_user_can( 'moderate_comments' ) ) {
			foreach ( (array) wp_unslash( isset( $_POST['sg_q'] ) ? $_POST['sg_q'] : array() ) as $id => $do ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$q = get_comment( absint( $id ) );
				if ( ! $q || ShopGlut_Module_Product_Qa::TYPE !== $q->comment_type || (int) $q->comment_post_ID !== (int) $post_id ) {
					continue;
				}
				if ( ! empty( $do['trash'] ) ) {
					wp_trash_comment( $q->comment_ID );
					continue;
				}
				$answer = sanitize_textarea_field( $do['answer'] ?? '' );
				if ( ! empty( $do['approve'] ) || '' !== $answer ) {
					wp_set_comment_status( $q->comment_ID, 'approve' );
				}
				if ( '' !== $answer ) {
					$this->store_comment( $post_id, $answer, (int) $q->comment_ID );
				}
			}
			if ( ! empty( $_POST['sg_q_sorted'] ) ) {
				foreach ( ShopGlut_Product_Rules::ids( isset( $_POST['sg_q_order'] ) ? wp_unslash( $_POST['sg_q_order'] ) : array() ) as $at => $id ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					$q = get_comment( $id );
					if ( $q && ShopGlut_Module_Product_Qa::TYPE === $q->comment_type && (int) $q->comment_post_ID === (int) $post_id ) {
						update_comment_meta( $id, '_sg_order', $at );
					}
				}
			}
			$question = sanitize_text_field( wp_unslash( isset( $_POST['sg_new_q'] ) ? $_POST['sg_new_q'] : '' ) );
			$answer   = sanitize_textarea_field( wp_unslash( isset( $_POST['sg_new_a'] ) ? $_POST['sg_new_a'] : '' ) );
			if ( '' !== $question ) {
				$qid = $this->store_comment( $post_id, $question );
				if ( $qid && '' !== $answer ) {
					$this->store_comment( $post_id, $answer, $qid );
				}
			}
		}
		add_action( 'save_post_product', array( $this, 'save_boxes' ) );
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

	public function product_field() {
		global $post;
		$faqs = ShopGlut_Product_Rules::published( ShopGlut_Module_Product_Qa::FAQ );
		if ( ! $faqs ) {
			return;
		}
		$picked = array_map( 'intval', array_filter( (array) get_post_meta( $post->ID, '_sg_faq_ids', true ) ) );
		echo '<fieldset class="form-field"><legend>' . esc_html__( 'Add FAQs', 'shopglut' ) . '</legend><input type="hidden" name="sg_faq_panel" value="1"><span style="display:block">';
		foreach ( $faqs as $faq ) {
			echo '<label style="float:none;width:auto;margin:0;display:block"><input type="checkbox" name="sg_faq_ids[]" value="' . (int) $faq->ID . '" ' . checked( in_array( $faq->ID, $picked, true ), true, false ) . '> ' . esc_html( $faq->post_title ) . '</label>';
		}
		echo '</span></fieldset>';
	}

	public function save_product( $product ) {
		if ( isset( $_POST['sg_faq_panel'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by WooCommerce.
			$product->update_meta_data( '_sg_faq_ids', ShopGlut_Product_Rules::ids( isset( $_POST['sg_faq_ids'] ) ? wp_unslash( $_POST['sg_faq_ids'] ) : array() ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
	}
}
