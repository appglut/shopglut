<?php
/**
 * Product Questions & Answers: customers ask questions in a product tab; the shop answers by replying in
 * Comments. Questions are comments of type "sg_question" on the product, so moderation, spam checks and
 * replies use WordPress's own tools.
 *
 * The module has two tabs. Templates: a look for the questions, and in its Customize screen every option of how they
 * show and work. Settings: the way to the questions and FAQs, spam protection and the AI key.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Product_Qa class.
 */
class ShopGlut_Module_Product_Qa extends ShopGlut_Module {

	const TYPE     = 'sg_question';
	const FAQ      = 'sg_product_faq';
	const FAQ_META = '_sg_faq_rules';

	public function id() {
		return 'product-qa';
	}

	public function info() {
		return array(
			'title'        => __( 'Product Questions & Answers', 'shopglut' ),
			'description'  => __( 'Customers ask questions on the product page and you answer them; answers help the next buyers.', 'shopglut' ),
			'icon'         => 'faPenToSquare',
			'category'     => 'product',
			'order'        => 78,
			'layouts'       => true,
			'single_design' => true,
			'template_url'  => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Q&A template', 'shopglut' ),
			'layouts_label' => __( 'Q&A templates', 'shopglut' ),
			'features'     => array(
				__( 'Customer questions and answers, in a tab or elsewhere on the product page', 'shopglut' ),
				__( '15 ready templates, with a live demo of your product page while you edit', 'shopglut' ),
				__( 'FAQ library for all, chosen or single products, with categories and starter sets', 'shopglut' ),
				__( 'Search, votes, buyer mark, styles, blocks, Elementor widgets and shortcodes', 'shopglut' ),
				__( 'Moderation, CAPTCHA, consent box; editable emails; AI FAQ writing; CSV import and export', 'shopglut' ),
			),
			'pro_features' => array(
				__( '20 more templates: messenger, timeline, sticky notes, glass, neon, notebook and others', 'shopglut' ),
				__( 'A different template for chosen products, categories or tags', 'shopglut' ),
				__( 'Answers by past buyers, best answer, FAQ columns, branded emails, reports and AI drafts', 'shopglut' ),
			),
		);
	}

	/** The templates. The Preview button shows each one with sample questions; a Pro one without Pro its picture. */
	public function templates() {
		$this->load_templates();
		$out = array();
		foreach ( ShopGlut_Product_Qa_Templates::defs() as $n => $def ) {
			$out[ 'template' . $n ] = array(
				'title'       => $def[0],
				'description' => $def[1],
				'image'       => $this->url . 'images/templates/template' . $n . '.webp?v=1',
				'pro'         => $n > ShopGlut_Product_Qa_Templates::FREE,
				'preview'     => $def[4] ? ShopGlut_Product_Qa_Preview::url( 'template' . $n ) : '',
			);
		}
		return $out;
	}

	private function load_templates() {
		foreach ( array( 'view', 'templates', 'fields', 'preview' ) as $file ) {
			require_once $this->dir . 'includes/class-' . $file . '.php';
		}
	}

	/** The Customize screen. */
	public function layout_sections( $template, $layout ) {
		$this->load_templates();
		return ShopGlut_Product_Qa_Fields::sections( $layout );
	}

	/** Free: one template for all products. Pro adds products, categories and tags. */
	public function display_fields() {
		$free = array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => esc_html__( 'This template is used for the questions of all products. Applying another template replaces it. ShopGlut Pro can use different templates for chosen products, categories or tags.', 'shopglut' ),
			),
		);
		/**
		 * "Where to show" fields of a Product Q&A template.
		 *
		 * @param array $fields Fields.
		 */
		return (array) apply_filters( 'shopglut_product_qa_display_fields', $free );
	}

	/** Whether a template applies to a product. Without Pro only "all products" does. */
	public function layout_matches( $layout, $context ) {
		$rules   = isset( $layout['settings']['display'] ) ? (array) $layout['settings']['display'] : array();
		$matches = 'all' === ( $rules['apply_to'] ?? 'all' ) && empty( $rules['exclude'] );
		return (bool) apply_filters( 'shopglut_product_qa_layout_matches', $matches, $layout, $context );
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	/** @var ShopGlut_Product_Qa_View */
	public $view;

	/** A setting: of the template in use, or of the store (ShopGlut_Product_Qa_Templates::setting()). */
	public function setting( $key, $default = '' ) {
		return shopglut_get_module_setting( 'product-qa', $key, $default );
	}

	private function opt( $key, $default = '' ) {
		return $this->setting( $key, $default );
	}

	/** The FAQ list renderer. */
	public function view() {
		if ( ! $this->view ) {
			require_once $this->dir . 'includes/class-view.php';
			$this->view = new ShopGlut_Product_Qa_View( $this );
		}
		return $this->view;
	}

	public function boot() {
		require_once SHOPGLUT_PATH . 'includes/class-shopglut-product-rules.php';
		$this->load_templates();
		ShopGlut_Product_Qa_Templates::init();
		new ShopGlut_Product_Qa_Preview( $this );
		add_action( 'init', array( $this, 'register_faq' ) );
		add_filter( 'comments_open', array( $this, 'faq_comments_open' ), 20, 2 );
		add_action( 'wp_ajax_sg_qa_preview', array( $this, 'ajax_preview' ) );
		add_action( 'et_builder_ready', array( $this, 'divi' ) );
		require_once $this->dir . 'includes/class-studio.php';
		new ShopGlut_Product_Qa_Studio( $this );
		add_shortcode( 'shopglut_product_qa', array( $this, 'shortcode' ) );
		add_shortcode( 'shopglut_faqs', array( $this->view(), 'shortcode' ) );
		add_shortcode( 'shopglut_qa_form', array( $this, 'form_shortcode' ) );
		add_shortcode( 'shopglut_qa_all', array( $this, 'all_shortcode' ) );
		require_once $this->dir . 'includes/class-blocks.php';
		new ShopGlut_Product_Qa_Blocks( $this );
		add_action( 'wp_ajax_sg_qa_view', array( $this, 'ajax_view' ) );
		add_action( 'wp_ajax_nopriv_sg_qa_view', array( $this, 'ajax_view' ) );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_Product_Qa_Admin( $this );
			require_once $this->dir . 'includes/class-tools.php';
			new ShopGlut_Product_Qa_Tools( $this );
		}
		add_filter( 'woocommerce_product_tabs', array( $this, 'tab' ) );
		add_action( 'wp', array( $this, 'place' ) );
		add_action( 'woocommerce_single_product_summary', array( $this, 'summary_count' ), 11 );
		add_action( 'edit_comment', array( $this, 'answer_changed' ) );
		add_action( 'template_redirect', array( $this, 'submit' ) );
		add_filter( 'admin_comment_types_dropdown', array( $this, 'admin_type' ) );
		// Keep questions out of the review list and rating counts.
		add_action( 'pre_get_comments', array( $this, 'hide_from_reviews' ) );
		// Tell the asker when the answer shows.
		add_action( 'wp_insert_comment', array( $this, 'new_comment' ), 10, 2 );
		add_action( 'transition_comment_status', array( $this, 'status_changed' ), 10, 3 );
		add_action( 'wp_ajax_sg_qa_vote', array( $this, 'ajax_vote' ) );
		add_action( 'wp_ajax_nopriv_sg_qa_vote', array( $this, 'ajax_vote' ) );
	}

	/** Frequently asked questions the shop writes itself. */
	public function register_faq() {
		ShopGlut_Product_Rules::register_type( self::FAQ, __( 'Product FAQs', 'shopglut' ), __( 'Product FAQ', 'shopglut' ), array( 'title', 'editor', 'page-attributes', 'comments' ) );
		register_taxonomy( 'sg_faq_cat', self::FAQ, array( 'label' => __( 'FAQ categories', 'shopglut' ), 'public' => false, 'show_ui' => true, 'show_admin_column' => true, 'show_in_rest' => true, 'hierarchical' => true, 'capabilities' => array( 'manage_terms' => 'manage_product_terms', 'edit_terms' => 'edit_product_terms', 'delete_terms' => 'delete_product_terms', 'assign_terms' => 'assign_product_terms' ) ) );
	}

	public function faq_comments_open( $open, $post_id ) {
		return self::FAQ === get_post_type( $post_id ) ? (bool) $this->opt( 'faq_comments', 0 ) && 'publish' === get_post_status( $post_id ) : $open;
	}

	public function divi() {
		if ( class_exists( 'ET_Builder_Module' ) ) {
			require_once $this->dir . 'includes/class-divi.php';
		}
	}

	/** The shortcode builder's live preview. */
	public function ajax_preview() {
		check_ajax_referer( 'sg_qa_admin' );
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_send_json_error();
		}
		require_once $this->dir . 'includes/class-studio.php';
		$shortcode = ShopGlut_Product_Qa_Studio::build( (array) wp_unslash( isset( $_POST['atts'] ) ? $_POST['atts'] : array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- build() sanitizes.
		wp_send_json_success( array( 'shortcode' => $shortcode, 'html' => do_shortcode( $shortcode ) ) );
	}

	/**
	 * How close a FAQ is to a product: 3 chosen or listed, 2 a sub-category or other child term, 1 a term, 0 all.
	 */
	private function specificity( $post_id, $product_id, $picked ) {
		$rules = ShopGlut_Product_Rules::clean( (array) get_post_meta( $post_id, self::FAQ_META, true ) );
		if ( $picked || in_array( $product_id, $rules['products'], true ) ) {
			return 3;
		}
		if ( 'rules' !== $rules['mode'] ) {
			return 0;
		}
		foreach ( $rules['terms'] as $taxonomy => $ids ) {
			foreach ( $ids as $id ) {
				$term = get_term( $id, $taxonomy );
				if ( $term && ! is_wp_error( $term ) && $term->parent && has_term( $id, $taxonomy, $product_id ) ) {
					return 2;
				}
			}
		}
		return 1;
	}

	/**
	 * FAQs of a product: the matching rules, and those picked on it.
	 *
	 * @param int $product_id Product ID.
	 * @return WP_Post[]
	 */
	public function faqs( $product_id ) {
		$picked = array_map( 'intval', array_filter( (array) get_post_meta( $product_id, '_sg_faq_ids', true ) ) );
		$out    = array();
		$all    = get_posts( array( 'post_type' => self::FAQ, 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'suppress_filters' => false ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- Translation plugins filter by language.
		foreach ( $all as $post ) {
			$data = get_post_meta( $post->ID, self::FAQ_META, true );
			if ( in_array( $post->ID, $picked, true ) || ShopGlut_Product_Rules::matches( ShopGlut_Product_Rules::clean( (array) $data ), $product_id ) ) {
				$out[] = $post;
			}
		}
		if ( $this->opt( 'faq_priority', 0 ) && count( $out ) > 1 ) {
			$ranks = array();
			foreach ( $out as $post ) {
				$ranks[ $post->ID ] = $this->specificity( $post->ID, $product_id, in_array( $post->ID, $picked, true ) );
			}
			$best = max( $ranks );
			if ( $best >= 2 ) {
				$out = array_values( array_filter( $out, static function ( $post ) use ( $ranks, $best ) {
					return $ranks[ $post->ID ] >= $best;
				} ) );
			}
		}
		return $out;
	}

	/**
	 * FAQ items of a product: library FAQs, then those written on the product.
	 *
	 * @param int $product_id Product.
	 * @return array
	 */
	public function faq_items( $product_id ) {
		$items = array();
		$mine  = ShopGlut_Product_Qa_Preview::wants_samples( array() ) ? $this->has_entries( $product_id ) : true;
		if ( ShopGlut_Product_Qa_Preview::wants_samples( $mine ) ) {
			return ShopGlut_Product_Qa_Preview::sample_faqs();
		}
		foreach ( $this->faqs( $product_id ) as $post ) {
			$items[] = $this->view()->item( $post, $product_id );
		}
		foreach ( (array) get_post_meta( $product_id, '_sg_own_faqs', true ) as $own ) {
			if ( ! empty( $own['q'] ) && ! empty( $own['a'] ) ) {
				$items[] = array( 'id' => 0, 'q' => $own['q'], 'a' => apply_filters( 'shopglut_qa_faq_answer', ShopGlut_Product_Rules::html( $own['a'] ), 0, $product_id ), 'cats' => array() );
			}
		}
		/**
		 * FAQ items of a product.
		 *
		 * @param array $items      id, q, a (HTML), cats.
		 * @param int   $product_id Product.
		 */
		return apply_filters( 'shopglut_qa_faq_items', $items, $product_id );
	}

	/** Version of the style sheet: a changed file is loaded again. */
	public function css_version() {
		return SHOPGLUT_VERSION . '.' . filemtime( $this->dir . 'assets/qa.css' );
	}

	/** Whether a product has a question or a FAQ of its own to show. */
	private function has_entries( $product_id ) {
		return $product_id && ( $this->faqs( $product_id ) || array_filter( (array) get_post_meta( $product_id, '_sg_own_faqs', true ) ) || get_comments( array( 'post_id' => $product_id, 'type' => self::TYPE, 'parent' => 0, 'status' => 'approve', 'count' => true ) ) );
	}

	/** Count how often a FAQ was opened. */
	public function ajax_view() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- a counter; cached pages carry no nonce.
		if ( self::FAQ !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			wp_send_json_error();
		}
		update_post_meta( $id, '_sg_views', 1 + (int) get_post_meta( $id, '_sg_views', true ) );
		do_action( 'shopglut_qa_faq_opened', $id, isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		wp_send_json_success();
	}

	public function admin_type( $types ) {
		$types[ self::TYPE ] = __( 'Product questions', 'shopglut' );
		return $types;
	}

	/**
	 * Product review queries (type "review" or the comments template) should not list questions.
	 *
	 * @param WP_Comment_Query $q Query.
	 */
	public function hide_from_reviews( $q ) {
		if ( is_admin() || ! empty( $q->query_vars['type'] ) || ! is_singular( 'product' ) ) {
			return;
		}
		$q->query_vars['type__not_in'] = array_merge( array_filter( (array) $q->query_vars['type__not_in'] ), array( self::TYPE ) );
	}

	public function tab( $tabs ) {
		if ( 'tab' !== $this->opt( 'position', 'tab' ) || ShopGlut_Design_Modules::hidden( 'product-qa' ) ) {
			return $tabs;
		}
		$title = (string) $this->opt( 'tab_title', __( 'Questions & Answers', 'shopglut' ) );
		global $product;
		if ( $product && $this->opt( 'tab_count', 1 ) ) {
			$count = ShopGlut_Product_Qa_Preview::layout() ? count( $this->questions( $product->get_id() ) ) : (int) get_comments( array( 'post_id' => $product->get_id(), 'type' => self::TYPE, 'parent' => 0, 'status' => 'approve', 'count' => true ) );
			if ( $count ) {
				$title .= ' (' . $count . ')';
			}
		}
		$tabs['sg_qa'] = array( 'title' => $title, 'priority' => (int) $this->opt( 'tab_priority', 35 ), 'callback' => array( $this, 'render' ) );
		return $tabs;
	}

	/** Positions other than the tab. */
	public function place() {
		$hooks    = array(
			'after_cart'    => array( 'woocommerce_single_product_summary', 31 ),
			'after_meta'    => array( 'woocommerce_single_product_summary', 41 ),
			'after_summary' => array( 'woocommerce_after_single_product_summary', 8 ),
			'after_product' => array( 'woocommerce_after_single_product', 5 ),
		);
		$position = $this->opt( 'position', 'tab' );
		if ( is_singular( 'product' ) && isset( $hooks[ $position ] ) ) {
			add_action( $hooks[ $position ][0], array( $this, 'render_placed' ), $hooks[ $position ][1] );
		}
	}

	public function render_placed() {
		if ( ShopGlut_Design_Modules::hidden( 'product-qa' ) || ShopGlut_Theme_Hooks::placed( 'product-qa' ) ) {
			return;
		}
		echo '<section class="sg-qa-placed" id="tab-sg_qa" style="clear:both"><h2>' . esc_html( (string) $this->opt( 'tab_title', __( 'Questions & Answers', 'shopglut' ) ) ) . '</h2>';
		$this->render();
		echo '</section>';
	}

	/** Answered questions of a product. */
	public function answered_count( $product_id ) {
		$count = 0;
		foreach ( $this->questions( $product_id ) as $row ) {
			$count += $row['a'] ? 1 : 0;
		}
		return $count;
	}

	public function summary_count() {
		global $product;
		if ( ! $product || ! $this->opt( 'count_summary', 0 ) ) {
			return;
		}
		$count = $this->answered_count( $product->get_id() );
		if ( $count ) {
			/* translators: %d: number of questions. */
			echo '<p class="sg-qa-summary-count"><a href="#tab-sg_qa">' . esc_html( sprintf( _n( '%d answered question', '%d answered questions', $count, 'shopglut' ), $count ) ) . '</a></p>';
		}
	}

	/**
	 * Approved questions of a product with their answers, answers with the most "helpful" votes first.
	 *
	 * @param int $product_id Product id.
	 * @return array question => answers
	 */
	public function questions( $product_id ) {
		$out = array();
		$qs  = array();
		if ( ShopGlut_Product_Qa_Preview::layout() && ShopGlut_Product_Qa_Preview::wants_samples( $this->has_entries( $product_id ) ) ) {
			$out = ShopGlut_Product_Qa_Preview::sample_questions();
		} else {
			$qs = get_comments( array( 'post_id' => $product_id, 'type' => self::TYPE, 'parent' => 0, 'status' => 'approve', 'orderby' => 'comment_date_gmt', 'order' => 'DESC' ) );
		}
		foreach ( $qs as $q ) {
			$answers = get_comments( array( 'post_id' => $product_id, 'parent' => $q->comment_ID, 'status' => 'approve', 'orderby' => 'comment_date_gmt', 'order' => 'ASC' ) );
			usort(
				$answers,
				static function ( $a, $b ) {
					return (int) get_comment_meta( $b->comment_ID, '_sg_helpful', true ) <=> (int) get_comment_meta( $a->comment_ID, '_sg_helpful', true );
				}
			);
			$out[] = array( 'q' => $q, 'a' => $answers );
		}
		if ( 'votes' === $this->opt( 'order', 'newest' ) ) {
			usort(
				$out,
				static function ( $a, $b ) {
					return self::score( $b['q']->comment_ID ) <=> self::score( $a['q']->comment_ID );
				}
			);
		}
		if ( 'manual' === $this->opt( 'order', 'newest' ) ) {
			// Questions asked since the last drag have no place yet and come first.
			$place = static function ( $id ) {
				$at = get_comment_meta( $id, '_sg_order', true );
				return '' === $at ? -1 : (int) $at;
			};
			usort(
				$out,
				static function ( $a, $b ) use ( $place ) {
					return $place( $a['q']->comment_ID ) <=> $place( $b['q']->comment_ID );
				}
			);
		}
		foreach ( $out as &$row ) {
			/** Answers of a question, in display order. */
			$row['a'] = apply_filters( 'shopglut_qa_answers', $row['a'], $row['q'] );
		}
		unset( $row );
		if ( 'unanswered_last' === $this->opt( 'order', 'newest' ) ) {
			usort(
				$out,
				static function ( $a, $b ) {
					return ( $b['a'] ? 1 : 0 ) <=> ( $a['a'] ? 1 : 0 );
				}
			);
		}
		return $out;
	}

	/** Votes for a question, less the votes against. */
	private static function score( $comment_id ) {
		return (int) get_comment_meta( $comment_id, '_sg_helpful', true ) - (int) get_comment_meta( $comment_id, '_sg_down', true );
	}

	/** Whether a comment was written by someone who runs the shop. */
	public static function by_store( $comment ) {
		return $comment->user_id && user_can( (int) $comment->user_id, 'moderate_comments' );
	}

	/** Whether the current visitor is in the group a setting allows. */
	private function allowed( $who ) {
		return 'anyone' === $who || ( 'registered' === $who && is_user_logged_in() );
	}

	private function ask_who() {
		return $this->opt( 'ask_who', $this->opt( 'guests', 1 ) ? 'anyone' : 'registered' );
	}

	/** Whether the current visitor may ask. */
	public function can_ask() {
		return $this->allowed( $this->ask_who() );
	}

	/** Whether the current visitor may answer a question. */
	public function can_answer( $question ) {
		$can = $this->allowed( $this->opt( 'answer_who', 'nobody' ) ) || current_user_can( 'moderate_comments' );
		/** Whether the visitor may answer. */
		return (bool) apply_filters( 'shopglut_qa_can_answer', $can, $question );
	}

	/** Whether an email or account bought a product. */
	public function is_buyer( $email, $user_id, $product_id ) {
		$bought = function_exists( 'wc_customer_bought_product' ) && 'product' === get_post_type( $product_id ) && wc_customer_bought_product( $email, $user_id, $product_id );
		return (bool) apply_filters( 'shopglut_pro_is_buyer', $bought, $email, $user_id, $product_id );
	}

	/** The login link shown to those who must sign in first. */
	private function login_url() {
		$url = (string) $this->opt( 'login_url', '' );
		return $url ? $url : ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url() );
	}

	/** Supported CAPTCHA services: script, widget class, response field, verify address. */
	private function captcha() {
		$services = array(
			'recaptcha' => array( 'https://www.google.com/recaptcha/api.js', 'g-recaptcha', 'g-recaptcha-response', 'https://www.google.com/recaptcha/api/siteverify' ),
			'hcaptcha'  => array( 'https://js.hcaptcha.com/1/api.js', 'h-captcha', 'h-captcha-response', 'https://api.hcaptcha.com/siteverify' ),
			// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- The CAPTCHA service the shop chose; it only works from its own server. Listed in the readme.
			'turnstile' => array( 'https://challenges.cloudflare.com/turnstile/v0/api.js', 'cf-turnstile', 'cf-turnstile-response', 'https://challenges.cloudflare.com/turnstile/v0/siteverify' ),
		);
		$key      = $this->opt( 'captcha', 'none' );
		return isset( $services[ $key ] ) && $this->opt( 'captcha_site' ) && $this->opt( 'captcha_secret' ) ? $services[ $key ] : null;
	}

	private function captcha_passed() {
		$service = $this->captcha();
		if ( ! $service || current_user_can( 'moderate_comments' ) ) {
			return true;
		}
		$token = isset( $_POST[ $service[2] ] ) ? sanitize_text_field( wp_unslash( $_POST[ $service[2] ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by the caller.
		if ( '' === $token ) {
			return false;
		}
		$res  = wp_remote_post( $service[3], array( 'timeout' => 8, 'body' => array( 'secret' => $this->opt( 'captcha_secret' ), 'response' => $token ) ) );
		$body = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
		return ! empty( $body['success'] );
	}

	/** Name, email, consent and CAPTCHA fields, the hidden trap, the text and the button. */
	private function form_fields( $button, $label ) {
		// A field people never see; only form-filling bots fill it.
		echo '<p style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="sg_qa_website" tabindex="-1" autocomplete="off"></p>';
		if ( ! is_user_logged_in() ) {
			echo '<p><input type="text" name="sg_qa_name" required placeholder="' . esc_attr__( 'Your name', 'shopglut' ) . '"> <input type="email" name="sg_qa_email" required placeholder="' . esc_attr__( 'Your email', 'shopglut' ) . '"></p>';
		}
		echo '<p><textarea name="sg_qa_text" required rows="3" maxlength="1000" aria-label="' . esc_attr( $label ) . '"></textarea></p>';
		if ( $this->opt( 'consent', 0 ) ) {
			echo '<p><label><input type="checkbox" name="sg_qa_consent" value="1" required> ' . wp_kses_post( $this->opt( 'consent_text' ) ) . '</label></p>';
		}
		$captcha = $this->captcha();
		if ( $captcha ) {
			wp_enqueue_script( 'sg-qa-captcha', $captcha[0], array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			echo '<div class="' . esc_attr( $captcha[1] ) . '" data-sitekey="' . esc_attr( $this->opt( 'captcha_site' ) ) . '"></div>';
		}
		echo '<p><button type="submit" class="button">' . esc_html( $button ) . '</button></p>';
	}

	/** The "ask a question" form, or the sign-in link. */
	public function ask_form( $post_id ) {
		if ( 'nobody' === $this->ask_who() ) {
			return;
		}
		if ( ! $this->can_ask() ) {
			echo '<p><a href="' . esc_url( $this->login_url() ) . '">' . esc_html__( 'Sign in to ask a question', 'shopglut' ) . '</a></p>';
			return;
		}
		echo '<form method="post" class="sg-qa-form"><h4>' . esc_html__( 'Ask a question', 'shopglut' ) . '</h4>';
		wp_nonce_field( 'sg_qa_' . $post_id, 'sg_qa_nonce' );
		echo '<input type="hidden" name="sg_qa_product" value="' . esc_attr( $post_id ) . '">';
		$this->form_fields( __( 'Send question', 'shopglut' ), __( 'Your question', 'shopglut' ) );
		echo '</form>';
	}

	/** The reply form under a question. */
	private function answer_form( $question ) {
		if ( ! $this->can_answer( $question ) ) {
			if ( 'registered' === $this->opt( 'answer_who', 'nobody' ) && ! is_user_logged_in() ) {
				echo '<p><a href="' . esc_url( $this->login_url() ) . '">' . esc_html__( 'Sign in to answer', 'shopglut' ) . '</a></p>';
			}
			return;
		}
		echo '<details class="sg-qa-reply"><summary>' . esc_html__( 'Answer this question', 'shopglut' ) . '</summary><form method="post"><input type="hidden" name="sg_qa_answer_to" value="' . (int) $question->comment_ID . '">';
		wp_nonce_field( 'sg_qa_answer_' . $question->comment_ID, 'sg_qa_answer_nonce' );
		$this->form_fields( __( 'Send answer', 'shopglut' ), __( 'Your answer', 'shopglut' ) );
		echo '</form></details>';
	}

	/** Label after an answer. */
	private function answer_mark( $a ) {
		if ( self::by_store( $a ) ) {
			$mark = '<span class="sg-qa-badge">' . esc_html( $this->opt( 'badge', __( 'Store answer', 'shopglut' ) ) ) . '</span>';
		} else {
			$mark = '<small>— ' . esc_html( $a->comment_author ) . '</small>';
			if ( $this->opt( 'verified_mark', 1 ) && get_comment_meta( $a->comment_ID, '_sg_buyer', true ) ) {
				$mark .= ' <span class="sg-qa-badge">' . esc_html( $this->opt( 'verified_label', __( 'Verified buyer', 'shopglut' ) ) ) . '</span>';
			}
		}
		/**
		 * Label after an answer.
		 *
		 * @param string     $mark HTML.
		 * @param WP_Comment $a    Answer.
		 */
		return apply_filters( 'shopglut_qa_answer_badge', $mark, $a );
	}

	/** One question with its answers. */
	public function question_html( $row, $with_form = true ) {
		$q = $row['q'];
		echo '<div class="sg-qa-item is-question" id="sg-q-' . (int) $q->comment_ID . '"><p class="sg-qa-q"><strong class="sg-qa-mark">' . esc_html__( 'Q:', 'shopglut' ) . '</strong> <span class="sg-qa-body"><span class="sg-qa-text">' . esc_html( $q->comment_content ) . '</span> <small>— ' . esc_html( $q->comment_author ) . ', ' . esc_html( get_comment_date( '', $q ) ) . '</small>';
		if ( $this->opt( 'question_votes', 1 ) ) {
			echo ' <button type="button" class="sg-qa-vote" data-kind="question" data-id="' . (int) $q->comment_ID . '">' . esc_html__( 'I have this question too', 'shopglut' ) . ' <span>' . (int) get_comment_meta( $q->comment_ID, '_sg_helpful', true ) . '</span></button>';
			if ( $this->opt( 'question_down', 0 ) ) {
				echo ' <button type="button" class="sg-qa-vote" data-kind="down" data-id="' . (int) $q->comment_ID . '">' . esc_html__( 'Not useful', 'shopglut' ) . ' <span>' . (int) get_comment_meta( $q->comment_ID, '_sg_down', true ) . '</span></button>';
			}
		}
		echo '</span></p>';
		if ( ! $row['a'] && '' !== (string) $this->opt( 'awaiting_text', '' ) ) {
			echo '<p class="sg-qa-a sg-qa-awaiting"><em>' . esc_html( $this->opt( 'awaiting_text', '' ) ) . '</em></p>';
		}
		foreach ( $row['a'] as $a ) {
			echo '<div class="sg-qa-a"><strong class="sg-qa-mark">' . esc_html__( 'A:', 'shopglut' ) . '</strong> <div class="sg-qa-body">' . wp_kses_post( wpautop( $a->comment_content ) ) . ' ' . wp_kses_post( $this->answer_mark( $a ) );
			if ( $this->opt( 'votes', 1 ) ) {
				echo ' <button type="button" class="sg-qa-vote" data-kind="answer" data-id="' . (int) $a->comment_ID . '">' . esc_html__( 'Helpful', 'shopglut' ) . ' <span>' . (int) get_comment_meta( $a->comment_ID, '_sg_helpful', true ) . '</span></button>';
			}
			echo '</div></div>';
		}
		if ( $with_form ) {
			$this->answer_form( $q );
		}
		/**
		 * Output under a question's answers.
		 *
		 * @param string     $more HTML (the callback escapes it).
		 * @param WP_Comment $q    Question.
		 */
		echo apply_filters( 'shopglut_qa_after_answers', '', $q ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
	}

	/** Thank-you note after sending. */
	private function notice() {
		if ( isset( $_GET['sg_qa'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$failed = 'error' === $_GET['sg_qa']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$text   = '2' === $_GET['sg_qa'] ? __( 'Thank you! It is published.', 'shopglut' ) : __( 'Thank you! It was sent and will show here once it is approved.', 'shopglut' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<p class="' . ( $failed ? 'woocommerce-error' : 'woocommerce-message' ) . '">' . esc_html( $failed ? __( 'That could not be sent. Check the fields and try again.', 'shopglut' ) : $text ) . '</p>';
		}
	}

	public function render() {
		global $product;
		if ( ! $product ) {
			return;
		}
		$this->enqueue();
		$view = $this->view();
		$per  = max( 0, (int) $this->opt( 'per_page', 5 ) );
		$list = $this->questions( $product->get_id() );
		$faqs = $this->faq_items( $product->get_id() );
		echo '<div ' . $view->wrapper_attributes() . ' data-per="' . (int) $per . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->notice();
		if ( $this->opt( 'search', 1 ) && count( $list ) + count( $faqs ) > 3 ) {
			$view->search_box();
		}
		if ( $this->opt( 'cat_filter', 1 ) ) {
			$view->filter_buttons( $faqs );
		}
		$view->faq_list( $faqs, $this->opt( 'faq_open', 'none' ) );
		if ( ! $list && ! $faqs ) {
			echo '<p>' . esc_html__( 'No questions yet. Ask the first one!', 'shopglut' ) . '</p>';
		}
		foreach ( $list as $row ) {
			$this->question_html( $row );
		}
		if ( $per && count( $list ) > $per ) {
			echo '<p><button type="button" class="button sg-qa-more" hidden>' . esc_html( $this->opt( 'more_text', '' ) ?: __( 'Show more questions', 'shopglut' ) ) . '</button></p>';
		}
		$this->ask_form( $product->get_id() );
		echo '</div>';
		$this->view()->schema( $this->schema_items( $list, $faqs ) );
	}

	/** [shopglut_qa_form id=""]: only the form. */
	public function form_shortcode( $atts ) {
		return $this->shortcode_for_product(
			$atts,
			function () {
				$this->enqueue();
				echo '<div ' . $this->view()->wrapper_attributes() . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				$this->notice();
				$this->ask_form( $GLOBALS['product']->get_id() );
				echo '</div>';
			}
		);
	}

	/** [shopglut_qa_all products="1,2" limit="20"]: answered questions across the shop. */
	public function all_shortcode( $atts ) {
		$atts  = shortcode_atts( array( 'products' => '', 'limit' => 20 ), $atts );
		$query = array( 'type' => self::TYPE, 'parent' => 0, 'status' => 'approve', 'post_type' => 'product', 'post_status' => 'publish', 'number' => max( 1, min( 200, (int) $atts['limit'] ) ) );
		if ( $atts['products'] ) {
			$query['post__in'] = ShopGlut_Product_Rules::ids( $atts['products'] );
		}
		$this->enqueue();
		ob_start();
		echo '<div ' . $this->view()->wrapper_attributes() . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->view()->search_box();
		foreach ( get_comments( $query ) as $q ) {
			$answers = get_comments( array( 'parent' => $q->comment_ID, 'status' => 'approve', 'order' => 'ASC' ) );
			if ( $answers && ! post_password_required( (int) $q->comment_post_ID ) ) {
				echo '<p class="sg-qa-item-product"><a href="' . esc_url( get_permalink( $q->comment_post_ID ) ) . '">' . esc_html( get_the_title( $q->comment_post_ID ) ) . '</a></p>';
				$this->question_html( array( 'q' => $q, 'a' => $answers ), false );
			}
		}
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * FAQPage data for search engines, from the FAQs and from questions the store answered.
	 *
	 * @param array $list Questions.
	 * @param array $faqs FAQ items.
	 * @return array
	 */
	public function schema_items( $list, $faqs ) {
		$items = array();
		foreach ( $faqs as $faq ) {
			$items[] = array( $faq['q'], wp_strip_all_tags( $faq['a'] ) );
		}
		foreach ( $list as $row ) {
			foreach ( $row['a'] as $a ) {
				if ( self::by_store( $a ) ) {
					$items[] = array( $row['q']->comment_content, wp_strip_all_tags( $a->comment_content ) );
					break;
				}
			}
		}
		$out = array();
		foreach ( $items as $item ) {
			if ( '' !== trim( $item[1] ) ) {
				$out[] = array( '@type' => 'Question', 'name' => $item[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $item[1] ) );
			}
		}
		return $out;
	}

	public function enqueue() {
		wp_enqueue_style( 'sg-qa', $this->url . 'assets/qa.css', array(), $this->css_version() );
		wp_enqueue_script( 'sg-qa', $this->url . 'assets/qa.js', array(), SHOPGLUT_VERSION, true );
		wp_localize_script( 'sg-qa', 'sgQa', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'page' => is_singular() ? (int) get_queried_object_id() : 0 ) );
		static $css = false;
		if ( ! $css ) {
			$css  = true;
			$more = trim( wp_strip_all_tags( wp_specialchars_decode( (string) $this->opt( 'custom_css', '' ), ENT_QUOTES ) ) );
			$wide = (int) $this->opt( 'width', 0 );
			$more = ( $wide > 0 ? '.sg-qa{max-width:' . $wide . 'px}' : '' ) . ShopGlut_Product_Qa_Templates::css() . $more;
			if ( $more ) {
				wp_add_inline_style( 'sg-qa', $more );
			}
		}
		do_action( 'shopglut_qa_enqueue' );
	}

	/** A key for the visitor that does not keep their address. */
	private static function visitor() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return substr( wp_hash( get_current_user_id() ? 'u' . get_current_user_id() : $ip ), 0, 16 );
	}

	/**
	 * Count a vote once per visitor.
	 *
	 * @param int    $id   Answer or question comment, or FAQ post.
	 * @param string $kind answer | question | down (a question) | yes | no (the last two for FAQs).
	 * @return int|false New count, or false.
	 */
	public function vote( $id, $kind = 'answer' ) {
		$me = self::visitor();
		if ( 'yes' === $kind || 'no' === $kind ) {
			if ( ! $this->opt( 'faq_votes', 0 ) || self::FAQ !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
				return false;
			}
			$voters = array_filter( (array) get_post_meta( $id, '_sg_voters', true ) );
			$count  = (int) get_post_meta( $id, '_sg_' . $kind, true );
			if ( ! in_array( $me, $voters, true ) ) {
				$voters[] = $me;
				update_post_meta( $id, '_sg_voters', array_slice( $voters, -500 ) );
				update_post_meta( $id, '_sg_' . $kind, ++$count );
				do_action( 'shopglut_qa_faq_voted', $id, $kind );
			}
			return $count;
		}
		$comment = get_comment( $id );
		if ( ! $comment || '1' !== (string) $comment->comment_approved ) {
			return false;
		}
		$on_question = 'question' === $kind || 'down' === $kind;
		$question    = $on_question ? $comment : ( $comment->comment_parent ? get_comment( $comment->comment_parent ) : null );
		if ( ! $question || self::TYPE !== $question->comment_type || ( $on_question && $comment->comment_parent ) || ! $this->opt( $on_question ? 'question_votes' : 'votes', 1 ) || ( 'down' === $kind && ! $this->opt( 'question_down', 0 ) ) ) {
			return false;
		}
		$meta   = 'down' === $kind ? '_sg_down' : '_sg_helpful';
		$voters = array_filter( (array) get_comment_meta( $id, '_sg_voters', true ) );
		$count  = (int) get_comment_meta( $id, $meta, true );
		if ( ! in_array( $me, $voters, true ) ) {
			$voters[] = $me;
			update_comment_meta( $id, '_sg_voters', array_slice( $voters, -500 ) );
			update_comment_meta( $id, $meta, ++$count );
		}
		return $count;
	}

	public function ajax_vote() {
		// No nonce: cached pages cannot carry one, and a vote changes only a counter, once per visitor.
		$count = $this->vote( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0, isset( $_POST['kind'] ) ? sanitize_key( $_POST['kind'] ) : 'answer' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		false === $count ? wp_send_json_error() : wp_send_json_success( $count );
	}

	public function new_comment( $id, $comment ) {
		$this->approve_answered( $comment );
		if ( '1' === (string) $comment->comment_approved ) {
			$this->maybe_notify_asker( $comment );
		}
	}

	/**
	 * "Approve and Reply" on a held question: WooCommerce's reply handler for products compares the product ID
	 * as text with a number and so never approves the question, leaving the answer hidden.
	 *
	 * @param WP_Comment $answer New comment.
	 */
	private function approve_answered( $answer ) {
		if ( ! wp_doing_ajax() || empty( $_POST['approve_parent'] ) || ! $answer->comment_parent ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce and WordPress check the reply nonce before the comment is saved.
			return;
		}
		$question = get_comment( $answer->comment_parent );
		if ( $question && self::TYPE === $question->comment_type && '0' === (string) $question->comment_approved && current_user_can( 'edit_comment', $question->comment_ID ) ) {
			wp_set_comment_status( $question->comment_ID, 'approve' );
		}
	}

	public function status_changed( $new, $old, $comment ) {
		if ( 'approved' === $new && 'approved' !== $old ) {
			$this->maybe_notify_asker( $comment );
		}
	}

	/**
	 * Email the asker once per answer.
	 *
	 * @param WP_Comment $answer  Approved comment.
	 * @param bool       $updated The answer was changed after the first email.
	 * @return bool Sent.
	 */
	public function maybe_notify_asker( $answer, $updated = false ) {
		$question = $answer->comment_parent ? get_comment( $answer->comment_parent ) : null;
		if ( ! $question || self::TYPE !== $question->comment_type || ! $this->opt( $updated ? 'update_email' : 'answer_email', $updated ? 0 : 1 )
			|| ! is_email( $question->comment_author_email ) || strtolower( $question->comment_author_email ) === strtolower( $answer->comment_author_email ) ) {
			return false;
		}
		$hash = md5( $answer->comment_content );
		$told = (string) get_comment_meta( $answer->comment_ID, '_sg_told', true );
		if ( $updated ? ( '' === $told || $told === $hash ) : '' !== $told ) {
			return false;
		}
		update_comment_meta( $answer->comment_ID, '_sg_told', $hash );
		$product = wp_specialchars_decode( get_the_title( $question->comment_post_ID ), ENT_QUOTES );
		$tags    = array(
			'{name}'     => $question->comment_author,
			'{product}'  => $product,
			'{question}' => $question->comment_content,
			'{answer}'   => wp_strip_all_tags( $answer->comment_content ),
			'{link}'     => get_permalink( $question->comment_post_ID ) . '#tab-sg_qa',
			'{site}'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		);
		list( $subject, $html, $headers ) = $this->mail_parts( $tags, $updated );
		return (bool) wp_mail( $question->comment_author_email, $subject, $html, $headers );
	}

	/** Send the answer email with sample text, to check how it looks. */
	public function test_email( $to ) {
		$tags                             = array(
			'{name}'     => __( 'Alex', 'shopglut' ),
			'{product}'  => __( 'Sample product', 'shopglut' ),
			'{question}' => __( 'Does it come in other colours?', 'shopglut' ),
			'{answer}'   => __( 'Yes, in black, white and green.', 'shopglut' ),
			'{link}'     => home_url( '/' ),
			'{site}'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		);
		list( $subject, $html, $headers ) = $this->mail_parts( $tags, false );
		return (bool) wp_mail( $to, __( 'Test:', 'shopglut' ) . ' ' . $subject, $html, $headers );
	}

	/** Subject, HTML and headers of the answer email. */
	private function mail_parts( $tags, $updated ) {
		/* translators: %s: product. */
		$subject = (string) $this->opt( 'mail_subject', __( 'Your question about {product} was answered', 'shopglut' ) );
		$subject = ( $updated ? __( 'Updated:', 'shopglut' ) . ' ' : '' ) . strtr( $subject, $tags );
		$body    = (string) $this->opt( 'mail_body', "{question}\n\n{answer}\n\n{link}" );
		$html    = '<div style="font-family:Arial,sans-serif;max-width:600px"><h2 style="border-bottom:3px solid ' . esc_attr( sanitize_hex_color( (string) $this->opt( 'mail_color' ) ) ?: '#2271b1' ) . ';padding-bottom:8px">' . esc_html( $subject ) . '</h2>' . make_clickable( wpautop( esc_html( strtr( $body, $tags ) ) ) ) . '</div>';
		/** The HTML of the email to the asker. */
		$html = apply_filters( 'shopglut_qa_mail_html', $html, $subject, $tags );
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$bcc     = sanitize_email( (string) $this->opt( 'mail_bcc', '' ) );
		if ( $bcc ) {
			$headers[] = 'Bcc: ' . $bcc;
		}
		return array( $subject, $html, $headers );
	}

	public function answer_changed( $comment_id ) {
		$answer = get_comment( $comment_id );
		if ( $answer && '1' === (string) $answer->comment_approved ) {
			$this->maybe_notify_asker( $answer, true );
		}
	}

	/** Whether this visitor sent too many questions in the last hour. */
	private function too_many() {
		$limit = max( 0, (int) $this->opt( 'rate_limit', 5 ) );
		return $limit && ! current_user_can( 'moderate_comments' ) && (int) get_transient( 'sg_qa_rate_' . self::visitor() ) >= $limit;
	}

	/**
	 * Save a question or a visitor's answer.
	 *
	 * @return int|null New comment id.
	 */
	public function submit() {
		$answer_to = isset( $_POST['sg_qa_answer_to'] ) ? absint( $_POST['sg_qa_answer_to'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked below.
		$pid       = isset( $_POST['sg_qa_product'] ) ? absint( $_POST['sg_qa_product'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ( ! $answer_to && ! $pid ) || empty( $_POST['sg_qa_text'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return null;
		}
		$question = null;
		if ( $answer_to ) {
			$question = get_comment( $answer_to );
			if ( ! $question || self::TYPE !== $question->comment_type || $question->comment_parent || '1' !== (string) $question->comment_approved ) {
				return null;
			}
			$pid   = (int) $question->comment_post_ID;
			$field = 'sg_qa_answer_nonce';
			$nonce = 'sg_qa_answer_' . $answer_to;
		} else {
			$field = 'sg_qa_nonce';
			$nonce = 'sg_qa_' . $pid;
		}
		/** Content types that can take questions. */
		$types = (array) apply_filters( 'shopglut_qa_post_types', array( 'product' ) );
		if ( ! isset( $_POST[ $field ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $field ] ) ), $nonce ) || ! in_array( get_post_type( $pid ), $types, true ) || 'publish' !== get_post_status( $pid ) || post_password_required( $pid ) ) {
			return null;
		}
		$user  = wp_get_current_user();
		$name  = $user->exists() ? $user->display_name : sanitize_text_field( wp_unslash( isset( $_POST['sg_qa_name'] ) ? $_POST['sg_qa_name'] : '' ) );
		$email = $user->exists() ? $user->user_email : sanitize_email( wp_unslash( isset( $_POST['sg_qa_email'] ) ? $_POST['sg_qa_email'] : '' ) );
		$text  = sanitize_textarea_field( wp_unslash( $_POST['sg_qa_text'] ) );
		$text  = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 1000 ) : substr( $text, 0, 1000 );
		$ok    = ( $answer_to ? $this->can_answer( $question ) : $this->can_ask() )
			&& empty( $_POST['sg_qa_website'] ) && ! $this->too_many()
			&& ( ! $this->opt( 'consent', 0 ) || ! empty( $_POST['sg_qa_consent'] ) )
			&& '' !== $name && is_email( $email ) && '' !== trim( $text ) && $this->captcha_passed();
		$id    = null;
		if ( $ok ) {
			$data  = array(
				'comment_post_ID'      => $pid,
				'comment_parent'       => $answer_to,
				'comment_author'       => $name,
				'comment_author_email' => $email,
				'comment_content'      => $text,
				'comment_type'         => $answer_to ? 'comment' : self::TYPE,
				'user_id'              => $user->ID,
			);
			$store = current_user_can( 'moderate_comments' );
			// Visitors' answers are always held.
			$data['comment_approved'] = $store ? 1 : ( $answer_to || $this->opt( 'moderate', 1 ) ? 0 : wp_allow_comment( $data, true ) );
			/** Whether a new question or answer shows at once (1) or is held (0). */
			$data['comment_approved'] = apply_filters( 'shopglut_qa_comment_approved', $data['comment_approved'], $data );
			$id = is_wp_error( $data['comment_approved'] ) ? null : wp_insert_comment( wp_slash( $data ) );
		}
		if ( $id ) {
			// Signed-in only: a guest's email is whatever they typed.
			if ( $answer_to && $user->ID && $this->is_buyer( $email, $user->ID, $pid ) ) {
				add_comment_meta( $id, '_sg_buyer', 1 );
			}
			set_transient( 'sg_qa_rate_' . self::visitor(), 1 + (int) get_transient( 'sg_qa_rate_' . self::visitor() ), HOUR_IN_SECONDS );
			if ( $this->opt( 'notify', 1 ) ) {
				/* translators: %s: product */
				$subject = $answer_to ? __( 'New answer to review: %s', 'shopglut' ) : __( 'New product question: %s', 'shopglut' );
				wp_mail( get_option( 'admin_email' ), sprintf( $subject, get_the_title( $pid ) ), $text . "\n\n" . admin_url( 'comment.php?action=editcomment&c=' . $id ) );
			}
		}
		if ( ! defined( 'SHOPGLUT_TESTING' ) ) {
			wp_safe_redirect( add_query_arg( 'sg_qa', $id ? ( '1' === (string) $data['comment_approved'] ? 2 : 1 ) : 'error', get_permalink( $pid ) ) . '#tab-sg_qa' );
			exit;
		}
		return $id;
	}

	/**
	 * Shortcode [shopglut_product_qa id=""]: the same output as on the product page, anywhere.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$view       = $this->view();
		$before     = $view->look;
		$view->look = ShopGlut_Product_Qa_View::look_atts( $atts );
		$out        = $this->shortcode_for_product( $atts, array( $this, 'render' ) );
		$view->look = $before;
		return $out;
	}
}

return 'ShopGlut_Module_Product_Qa';
