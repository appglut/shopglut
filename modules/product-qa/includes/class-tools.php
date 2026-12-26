<?php
/**
 * Product Q&A tools: starter FAQs, help page, CSV import and export of questions, backup file, and AI writing.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Qa_Tools class.
 */
class ShopGlut_Product_Qa_Tools {

	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'admin_menu', array( $this, 'menu' ), 61 );
		add_action( 'wp_ajax_sg_qa_ai', array( $this, 'ajax_ai' ) );
		add_action( 'admin_post_sg_qa_export', array( $this, 'export' ) );
		add_action( 'admin_post_sg_qa_backup', array( $this, 'backup' ) );
		add_action( 'admin_post_sg_qa_tools', array( $this, 'handle' ) );
	}

	public function menu() {
		ShopGlut_Admin::add_page( 'product-qa', __( 'Q&A tools', 'shopglut' ), 'manage_woocommerce', 'sg-qa-tools', array( $this, 'page' ) );
	}

	/**
	 * Ready-made question sets: key => array( name, questions ). The answers are drafts for the owner to edit.
	 */
	public static function starters() {
		$sets = array(
			'shipping' => array( __( 'Shipping', 'shopglut' ), array(
				__( 'How long does delivery take?', 'shopglut' ) => __( 'Orders leave within [days] working days and usually arrive in [days].', 'shopglut' ),
				__( 'How much does shipping cost?', 'shopglut' ) => __( 'Shipping costs [amount]. Orders over [amount] ship free.', 'shopglut' ),
				__( 'Which countries do you ship to?', 'shopglut' ) => __( 'We ship to [countries].', 'shopglut' ),
			) ),
			'returns'  => array( __( 'Returns and refunds', 'shopglut' ), array(
				__( 'Can I return this product?', 'shopglut' ) => __( 'You can return it within [days] days, unused and in its packaging.', 'shopglut' ),
				__( 'When will I get my refund?', 'shopglut' ) => __( 'We refund within [days] days of receiving the return.', 'shopglut' ),
			) ),
			'warranty' => array( __( 'Warranty', 'shopglut' ), array(
				__( 'Is there a warranty?', 'shopglut' ) => __( 'This product has a [length] warranty against manufacturing faults.', 'shopglut' ),
				__( 'How do I claim the warranty?', 'shopglut' ) => __( 'Send us your order number and a photo of the fault.', 'shopglut' ),
			) ),
			'sizing'   => array( __( 'Sizing and fit', 'shopglut' ), array(
				__( 'How do I choose my size?', 'shopglut' ) => __( 'Compare your measurements with the size chart on the product page.', 'shopglut' ),
				__( 'Can I exchange the size?', 'shopglut' ) => __( 'Yes, within [days] days if the item is unused.', 'shopglut' ),
			) ),
			'care'     => array( __( 'Care', 'shopglut' ), array(
				__( 'How should I clean it?', 'shopglut' ) => __( '[Care instructions].', 'shopglut' ),
			) ),
			'orders'   => array( __( 'Orders and payments', 'shopglut' ), array(
				__( 'Which payment methods do you accept?', 'shopglut' ) => __( 'We accept [methods].', 'shopglut' ),
				__( 'Can I change or cancel my order?', 'shopglut' ) => __( 'Contact us before it ships.', 'shopglut' ),
				__( 'How do I track my order?', 'shopglut' ) => __( 'You get a tracking link by email when it ships.', 'shopglut' ),
			) ),
			'digital'  => array( __( 'Digital products', 'shopglut' ), array(
				__( 'How do I download my purchase?', 'shopglut' ) => __( 'The links are in your order email and in My account.', 'shopglut' ),
				__( 'Can I use it on more than one device?', 'shopglut' ) => __( '[Licence terms].', 'shopglut' ),
			) ),
		);
		return apply_filters( 'shopglut_qa_starters', $sets );
	}

	/**
	 * Add a starter set as drafts in a category of its name.
	 *
	 * @param string $key Set.
	 * @return int[] New FAQ IDs.
	 */
	public static function add_starter( $key ) {
		$sets = self::starters();
		if ( ! isset( $sets[ $key ] ) ) {
			return array();
		}
		list( $name, $rows ) = $sets[ $key ];
		$term                = term_exists( $name, 'sg_faq_cat' );
		$term                = $term ? $term : wp_insert_term( $name, 'sg_faq_cat' );
		$ids                 = array();
		foreach ( $rows as $q => $a ) {
			$id = wp_insert_post( wp_slash( array( 'post_type' => ShopGlut_Module_Product_Qa::FAQ, 'post_status' => 'draft', 'post_title' => $q, 'post_content' => $a, 'menu_order' => count( $ids ) ) ) );
			if ( $id ) {
				// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A key of our own data, not a post query.
				update_post_meta( $id, ShopGlut_Module_Product_Qa::FAQ_META, array( 'mode' => 'all', 'terms' => array(), 'products' => array(), 'exclude' => array() ) );
				if ( ! is_wp_error( $term ) ) {
					wp_set_object_terms( $id, (int) $term['term_id'], 'sg_faq_cat' );
				}
				$ids[] = $id;
			}
		}
		return $ids;
	}

	/** A draft help page listing the library with search and category buttons. */
	public static function help_page() {
		return wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => __( 'Help center', 'shopglut' ), 'post_content' => '<!-- wp:shortcode -->[shopglut_faqs search="yes" filter="yes"]<!-- /wp:shortcode -->' ) );
	}

	/** Questions and answers as rows: product ID, SKU, question, asker, date, answer. No email addresses. */
	public static function export_rows() {
		$rows = array( array( 'product_id', 'sku', 'question', 'asker', 'date', 'answer' ) );
		foreach ( get_comments( array( 'type' => ShopGlut_Module_Product_Qa::TYPE, 'parent' => 0, 'status' => 'approve', 'number' => 5000 ) ) as $q ) {
			$product = wc_get_product( $q->comment_post_ID );
			$answers = get_comments( array( 'parent' => $q->comment_ID, 'status' => 'approve', 'order' => 'ASC' ) );
			$base    = array( (string) $q->comment_post_ID, $product ? $product->get_sku() : '', $q->comment_content, $q->comment_author, $q->comment_date );
			foreach ( $answers ? $answers : array( null ) as $answer ) {
				$row = array_merge( $base, array( $answer ? wp_strip_all_tags( $answer->comment_content ) : '' ) );
				// A leading = + - @ would run as a formula in a spreadsheet.
				$rows[] = array_map(
					static function ( $cell ) {
						return preg_match( '/^[=+\-@\t\r]/', $cell ) ? "'" . $cell : $cell;
					},
					$row
				);
			}
		}
		return $rows;
	}

	/**
	 * Check import lines: "SKU or ID, question, answer". A header line of the export is understood too.
	 *
	 * @param string $text CSV text.
	 * @return array valid rows (product_id, question, answer), skipped line numbers.
	 */
	public static function parse_import( $text ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- An in-memory stream to parse CSV text; no file is touched.
		$stream = fopen( 'php://temp', 'r+' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- An in-memory stream to parse CSV text; no file is touched.
		fwrite( $stream, preg_replace( '/^\xEF\xBB\xBF/', '', (string) $text ) );
		rewind( $stream );
		$rows    = array();
		$skipped = array();
		$map     = null;
		$n       = 0;
		while ( $n < 2000 && false !== ( $cells = fgetcsv( $stream, 0, ',', '"', '' ) ) ) {
			++$n;
			$cells = array_map( 'trim', array_map( 'strval', $cells ) );
			if ( 1 === $n && in_array( 'product_id', $cells, true ) ) {
				$map = array_flip( $cells );
				continue;
			}
			if ( '' === implode( '', $cells ) ) {
				continue;
			}
			if ( $map ) {
				$cells = array( ( $cells[ $map['sku'] ?? -1 ] ?? '' ) ?: ( $cells[ $map['product_id'] ] ?? '' ), $cells[ $map['question'] ?? -1 ] ?? '', $cells[ $map['answer'] ?? -1 ] ?? '' );
			}
			$id = wc_get_product_id_by_sku( $cells[0] );
			$id = $id ? $id : ( ctype_digit( $cells[0] ) ? (int) $cells[0] : 0 );
			if ( ! $id || 'product' !== get_post_type( $id ) || empty( $cells[1] ) ) {
				$skipped[] = $n;
				continue;
			}
			$rows[] = array( $id, sanitize_textarea_field( $cells[1] ), sanitize_textarea_field( $cells[2] ?? '' ) );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- An in-memory stream to parse CSV text; no file is touched.
		fclose( $stream );
		return array( $rows, $skipped );
	}

	/**
	 * Add imported questions as the store's own: they carry the store name and the importing user. Repeated
	 * questions of a product get further answers instead of a copy.
	 *
	 * @param array $rows product_id, question, answer.
	 * @return int[] New comment IDs.
	 */
	public static function import( $rows ) {
		$user = wp_get_current_user();
		$base = array( 'comment_author' => get_bloginfo( 'name' ), 'comment_author_email' => $user->user_email, 'comment_approved' => 1, 'user_id' => $user->ID );
		$ids  = array();
		$made = array();
		foreach ( $rows as $row ) {
			$key = $row[0] . '|' . $row[1];
			if ( ! isset( $made[ $key ] ) ) {
				$made[ $key ] = wp_insert_comment( wp_slash( $base + array( 'comment_post_ID' => $row[0], 'comment_content' => $row[1], 'comment_type' => ShopGlut_Module_Product_Qa::TYPE ) ) );
				$ids[]        = $made[ $key ];
			}
			if ( $made[ $key ] && '' !== $row[2] ) {
				$ids[] = wp_insert_comment( wp_slash( $base + array( 'comment_post_ID' => $row[0], 'comment_content' => $row[2], 'comment_parent' => $made[ $key ], 'comment_type' => 'comment' ) ) );
			}
		}
		return array_filter( $ids );
	}

	/** Settings and FAQs as one array. CAPTCHA secrets stay out. */
	public function backup_data() {
		$settings = get_option( ShopGlut_Panels::module_option( 'product-qa' ), array() );
		unset( $settings['captcha_secret'], $settings['openai_key'] );
		$faqs = array();
		foreach ( get_posts( array( 'post_type' => ShopGlut_Module_Product_Qa::FAQ, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1 ) ) as $post ) {
			$cats   = get_the_terms( $post, 'sg_faq_cat' );
			$faqs[] = array( 'title' => $post->post_title, 'content' => $post->post_content, 'status' => $post->post_status, 'order' => $post->menu_order, 'rules' => get_post_meta( $post->ID, ShopGlut_Module_Product_Qa::FAQ_META, true ), 'categories' => $cats && ! is_wp_error( $cats ) ? wp_list_pluck( $cats, 'name' ) : array() );
		}
		/** Backup contents. */
		return apply_filters( 'shopglut_qa_backup', array( 'shopglut_qa' => 1, 'settings' => $settings, 'faqs' => $faqs ) );
	}

	/**
	 * Restore a backup. Settings are merged; a FAQ whose question exists already is left alone.
	 *
	 * @param array $data Backup.
	 * @return int|false FAQs added, or false.
	 */
	public function restore( $data ) {
		if ( empty( $data['shopglut_qa'] ) ) {
			return false;
		}
		if ( ! empty( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$option = ShopGlut_Panels::module_option( 'product-qa' );
			$clean  = map_deep( $data['settings'], 'wp_kses_post' );
			update_option( $option, array_merge( (array) get_option( $option, array() ), $clean ) );
		}
		$have = wp_list_pluck( get_posts( array( 'post_type' => ShopGlut_Module_Product_Qa::FAQ, 'post_status' => 'any', 'numberposts' => -1 ) ), 'post_title' );
		$added = 0;
		foreach ( (array) ( $data['faqs'] ?? array() ) as $faq ) {
			$title = sanitize_text_field( $faq['title'] ?? '' );
			if ( '' === $title || in_array( $title, $have, true ) ) {
				continue;
			}
			$id = wp_insert_post( wp_slash( array( 'post_type' => ShopGlut_Module_Product_Qa::FAQ, 'post_status' => 'publish' === ( $faq['status'] ?? '' ) ? 'publish' : 'draft', 'post_title' => $title, 'post_content' => wp_kses_post( $faq['content'] ?? '' ), 'menu_order' => (int) ( $faq['order'] ?? 0 ) ) ) );
			if ( $id ) {
				update_post_meta( $id, ShopGlut_Module_Product_Qa::FAQ_META, ShopGlut_Product_Rules::clean( (array) ( $faq['rules'] ?? array() ) ) );
				foreach ( (array) ( $faq['categories'] ?? array() ) as $name ) {
					$name = sanitize_text_field( $name );
					$term = term_exists( $name, 'sg_faq_cat' );
					$term = $term ? $term : wp_insert_term( $name, 'sg_faq_cat' );
					if ( ! is_wp_error( $term ) ) {
						wp_set_object_terms( $id, (int) $term['term_id'], 'sg_faq_cat', true );
					}
				}
				++$added;
			}
		}
		do_action( 'shopglut_qa_restored', $data );
		return $added;
	}

	private function check( $action ) {
		check_admin_referer( $action );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
	}

	public function export() {
		$this->check( 'sg_qa_export' );
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=product-questions.csv' );
		$out = fopen( 'php://output', 'w' );
		foreach ( self::export_rows() as $row ) {
			fputcsv( $out, $row, ',', '"', '' );
		}
		exit;
	}

	public function backup() {
		$this->check( 'sg_qa_backup' );
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=product-qa-backup.json' );
		echo wp_json_encode( $this->backup_data() );
		exit;
	}

	/** Contents of an uploaded file, or ''. */
	private static function upload( $field ) {
		$file = isset( $_FILES[ $field ]['tmp_name'] ) ? sanitize_text_field( $_FILES[ $field ]['tmp_name'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput
		return $file && is_uploaded_file( $file ) && filesize( $file ) < 5 * MB_IN_BYTES ? (string) file_get_contents( $file ) : '';
	}

	public function handle() {
		$this->check( 'sg_qa_tools' );
		// phpcs:ignore WordPress.Security.NonceVerification -- The nonce was checked at the start of this request.
		$do      = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		$message = __( 'Nothing was changed.', 'shopglut' );
		if ( 'starter' === $do ) {
			// phpcs:ignore WordPress.Security.NonceVerification -- The nonce was checked at the start of this request.
			$ids = self::add_starter( sanitize_key( $_POST['set'] ?? '' ) );
			/* translators: %d: number. */
			$message = sprintf( __( '%d draft FAQs added. Fill in the [brackets] and publish them.', 'shopglut' ), count( $ids ) );
		} elseif ( 'page' === $do && self::help_page() ) {
			$message = __( 'A draft page "Help center" was created under Pages.', 'shopglut' );
		} elseif ( 'import' === $do ) {
			$text = self::upload( 'csv' );
			$text = $text ? $text : (string) wp_unslash( $_POST['lines'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The nonce was checked at the start of this request. cells are sanitized.
			list( $rows, $skipped ) = self::parse_import( $text );
			self::import( $rows );
			/* translators: 1: number, 2: line numbers. */
			$message = sprintf( __( '%1$d lines imported. Lines skipped: %2$s', 'shopglut' ), count( $rows ), $skipped ? implode( ', ', $skipped ) : '0' );
		} elseif ( 'restore' === $do ) {
			$added = $this->restore( json_decode( self::upload( 'backup' ), true ) );
			/* translators: %d: number. */
			$message = false === $added ? __( 'That is not a Q&A backup file.', 'shopglut' ) : sprintf( __( 'Settings restored and %d FAQs added.', 'shopglut' ), $added );
		}
		set_transient( 'sg_qa_notice_' . get_current_user_id(), $message, 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=sg-qa-tools' ) );
		exit;
	}

	/** Open a tool form. */
	private function form( $do ) {
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sg_qa_tools"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
		wp_nonce_field( 'sg_qa_tools' );
	}

	public function page() {
		echo '<div class="wrap"><h1>' . esc_html__( 'Product Q&A tools', 'shopglut' ) . '</h1>';
		$notice = get_transient( 'sg_qa_notice_' . get_current_user_id() );
		if ( $notice ) {
			delete_transient( 'sg_qa_notice_' . get_current_user_id() );
			echo '<div class="notice notice-success"><p>' . esc_html( $notice ) . '</p></div>';
		}
		echo '<h2>' . esc_html__( 'Starter FAQs', 'shopglut' ) . '</h2>';
		$this->form( 'starter' );
		echo '<select name="set">';
		foreach ( self::starters() as $key => $set ) {
			echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $set[0] ) . '</option>';
		}
		echo '</select> <button class="button">' . esc_html__( 'Add as drafts', 'shopglut' ) . '</button></form>';
		echo '<h2>' . esc_html__( 'Help page', 'shopglut' ) . '</h2>';
		$this->form( 'page' );
		echo '<button class="button">' . esc_html__( 'Create a draft help page', 'shopglut' ) . '</button></form>';
		echo '<p><code>[shopglut_faqs]</code> <code>[shopglut_faqs category="shipping" search="yes" per_page="5"]</code> <code>[shopglut_faqs orderby="views" limit="5"]</code> <code>[shopglut_product_qa id="1"]</code> <code>[shopglut_qa_form id="1"]</code> <code>[shopglut_qa_all]</code></p>';
		echo '<h2>' . esc_html__( 'Questions and answers as CSV', 'shopglut' ) . '</h2><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sg_qa_export' ), 'sg_qa_export' ) ) . '">' . esc_html__( 'Export CSV', 'shopglut' ) . '</a></p>';
		$this->form( 'import' );
		echo '<p>' . esc_html__( 'An exported file, or one line each: SKU or product ID, question, answer. Imported entries show as written by your store; import only your own.', 'shopglut' ) . '</p><p><input type="file" name="csv" accept=".csv,text/csv"></p><textarea name="lines" rows="5" class="large-text code"></textarea><p><button class="button button-primary">' . esc_html__( 'Import', 'shopglut' ) . '</button></p></form>';
		echo '<h2>' . esc_html__( 'Backup of settings and FAQs', 'shopglut' ) . '</h2><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sg_qa_backup' ), 'sg_qa_backup' ) ) . '">' . esc_html__( 'Download', 'shopglut' ) . '</a></p>';
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=sg-qa-studio' ) ) . '">' . esc_html__( 'Restore a backup in the FAQ studio, with a preview and undo.', 'shopglut' ) . '</a></p>';
		do_action( 'shopglut_qa_tools_page' );
		echo '</div>';
	}

	/**
	 * Ask the AI connected to WordPress.
	 *
	 * @param string $system Instructions.
	 * @param string $prompt Input.
	 * @return string|WP_Error
	 */
	public static function ai( $system, $prompt ) {
		/** The AI's text, if something else writes it. */
		$text = apply_filters( 'shopglut_qa_ai_text', null, $system, $prompt );
		if ( null === $text ) {
			$text = self::connected( $system, $prompt );
			// The shop's own OpenAI key, only when no connected AI answered.
			$key = trim( (string) shopglut_get_module_setting( 'product-qa', 'openai_key', '' ) );
			if ( is_wp_error( $text ) && '' !== $key ) {
				$text = self::openai( $key, $system, $prompt );
			}
			if ( is_wp_error( $text ) ) {
				return $text;
			}
		}
		$text = trim( (string) $text );
		return '' === $text ? new WP_Error( 'sg_ai', __( 'The AI sent nothing back.', 'shopglut' ) ) : $text;
	}

	/** The AI of Settings > Connectors. */
	private static function connected( $system, $prompt ) {
		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			return new WP_Error( 'sg_no_ai', __( 'No AI is connected. Connect one in Settings > Connectors, or add an OpenAI key in the module settings.', 'shopglut' ) );
		}
		try {
			$res = wp_ai_client_prompt( $prompt )->using_system_instruction( $system )->using_max_tokens( 2000 )->generate_text_result();
			return is_wp_error( $res ) ? $res : $res->toText();
		} catch ( \Throwable $e ) {
			return new WP_Error( 'sg_ai', $e->getMessage() );
		}
	}

	/** OpenAI with the shop's own key. */
	private static function openai( $key, $system, $prompt ) {
		$res = wp_remote_post(
			'https://api.openai.com/v1/chat/completions',
			array(
				'timeout' => 60,
				'headers' => array( 'Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'model'    => (string) shopglut_get_module_setting( 'product-qa', 'openai_model', '' ) ?: 'gpt-4o-mini',
						'messages' => array(
							array( 'role' => 'system', 'content' => $system ),
							array( 'role' => 'user', 'content' => $prompt ),
						),
					)
				),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		$text = $body['choices'][0]['message']['content'] ?? '';
		return $text ? $text : new WP_Error( 'sg_ai', sanitize_text_field( $body['error']['message'] ?? __( 'OpenAI sent nothing back.', 'shopglut' ) ) );
	}

	/**
	 * FAQs filled from the product's own data, for shops without AI.
	 *
	 * @param WC_Product $product Product.
	 * @return array rows of q, a.
	 */
	public static function template_faqs( $product ) {
		$out = array();
		$add = static function ( $q, $a ) use ( &$out ) {
			$out[] = array( 'q' => $q, 'a' => $a );
		};
		$name = $product->get_name();
		if ( '' !== (string) $product->get_price() ) {
			/* translators: 1: product, 2: price. */
			$add( sprintf( __( 'How much is %s?', 'shopglut' ), $name ), sprintf( __( '%1$s costs %2$s.', 'shopglut' ), $name, wp_strip_all_tags( html_entity_decode( wc_price( (float) $product->get_price() ), ENT_QUOTES ) ) ) );
		}
		$stock = array( 'instock' => __( 'Yes, it is in stock.', 'shopglut' ), 'outofstock' => __( 'It is out of stock at the moment.', 'shopglut' ), 'onbackorder' => __( 'It can be ordered now and ships when it is back in stock.', 'shopglut' ) );
		if ( isset( $stock[ $product->get_stock_status() ] ) ) {
			$add( __( 'Is it in stock?', 'shopglut' ), $stock[ $product->get_stock_status() ] );
		}
		$size = array_filter( $product->get_dimensions( false ) );
		if ( 3 === count( $size ) ) {
			/* translators: %s: sizes with unit. */
			$add( __( 'What are the dimensions?', 'shopglut' ), sprintf( __( 'It measures %s.', 'shopglut' ), implode( ' x ', $size ) . ' ' . get_option( 'woocommerce_dimension_unit' ) ) );
		}
		if ( $product->get_weight() ) {
			/* translators: %s: weight with unit. */
			$add( __( 'How much does it weigh?', 'shopglut' ), sprintf( __( 'It weighs %s.', 'shopglut' ), $product->get_weight() . ' ' . get_option( 'woocommerce_weight_unit' ) ) );
		}
		foreach ( $product->get_attributes() as $attribute ) {
			if ( is_object( $attribute ) && $attribute->get_visible() ) {
				$values = $attribute->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
				$label  = wc_attribute_label( $attribute->get_name() );
				/* translators: %s: attribute name. */
				$add( sprintf( __( 'Which %s options are there?', 'shopglut' ), $label ), $label . ': ' . implode( ', ', $values ) . '.' );
			}
		}
		return $out;
	}

	/** Facts of a product for the AI. */
	public static function facts( $product ) {
		$lines = array(
			'Name: ' . $product->get_name(),
			'Description: ' . wp_trim_words( wp_strip_all_tags( $product->get_short_description() . ' ' . $product->get_description() ), 300 ),
			'Price: ' . wp_strip_all_tags( html_entity_decode( wc_price( (float) $product->get_price() ), ENT_QUOTES ) ),
			'Stock: ' . $product->get_stock_status(),
			'Weight: ' . $product->get_weight(),
			'Dimensions: ' . implode( ' x ', array_filter( $product->get_dimensions( false ) ) ),
			'Categories: ' . implode( ', ', wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) ) ),
		);
		foreach ( $product->get_attributes() as $attribute ) {
			if ( is_object( $attribute ) && $attribute->get_visible() ) {
				$values  = $attribute->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
				$lines[] = wc_attribute_label( $attribute->get_name() ) . ': ' . implode( ', ', $values );
			}
		}
		return implode( "\n", $lines );
	}

	/**
	 * Questions and answers written for a product.
	 *
	 * @param WC_Product $product Product.
	 * @param int        $count   How many.
	 * @return array|WP_Error rows of q, a.
	 */
	public static function ai_faqs( $product, $count ) {
		$count = max( 1, min( 10, (int) $count ) );
		$text  = self::ai( 'Write ' . $count . ' questions shoppers would ask about this product, with short answers. Use only the facts given; never invent policies, prices or specifications. Write in the language of the facts. Reply with only a JSON array of objects with keys "q" and "a".', self::facts( $product ) );
		if ( is_wp_error( $text ) ) {
			return $text;
		}
		$rows = preg_match( '/\[.*\]/s', $text, $m ) ? json_decode( $m[0], true ) : null;
		$out  = array();
		foreach ( (array) $rows as $row ) {
			if ( ! empty( $row['q'] ) && ! empty( $row['a'] ) ) {
				$out[] = array( 'q' => sanitize_text_field( $row['q'] ), 'a' => sanitize_textarea_field( $row['a'] ) );
			}
		}
		return $out ? array_slice( $out, 0, $count ) : new WP_Error( 'sg_ai', __( 'The AI reply could not be read. Try again.', 'shopglut' ) );
	}

	public function ajax_ai() {
		check_ajax_referer( 'sg_qa_admin' );
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_send_json_error();
		}
		$task = isset( $_POST['task'] ) ? sanitize_key( $_POST['task'] ) : '';
		if ( 'template' === $task ) {
			$id      = absint( $_POST['product'] ?? 0 );
			$product = current_user_can( 'edit_post', $id ) ? wc_get_product( $id ) : null;
			$result  = $product ? self::template_faqs( $product ) : array();
			if ( ! $result ) {
				$result = new WP_Error( 'sg_ai', __( 'Save the product with a price or attributes first.', 'shopglut' ) );
			}
		} elseif ( 'faqs' === $task ) {
			$id      = absint( $_POST['product'] ?? 0 );
			$product = current_user_can( 'edit_post', $id ) ? wc_get_product( $id ) : null;
			$result  = $product ? self::ai_faqs( $product, absint( $_POST['count'] ?? 5 ) ) : new WP_Error( 'sg_ai', __( 'Save the product first.', 'shopglut' ) );
		} else {
			$tones  = array( 'improve' => 'Improve the clarity and grammar of', 'shorter' => 'Shorten', 'longer' => 'Expand, without adding new facts,', 'friendly' => 'Make friendlier', 'professional' => 'Make more professional' );
			$tone   = $tones[ sanitize_key( $_POST['tone'] ?? '' ) ] ?? $tones['improve'];
			$result = self::ai( $tone . ' this FAQ answer. Keep its language. Reply with the answer only.', sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) );
		}
		is_wp_error( $result ) ? wp_send_json_error( $result->get_error_message() ) : wp_send_json_success( $result );
	}
}
