<?php
/**
 * Review Summary: a short "Customers say…" paragraph above the reviews, written by the AI connected in
 * Settings → Connectors from the product's approved reviews. It is made in the background (Action
 * Scheduler) when a product has at least 3 reviews and again after new ones, and saved on the product,
 * so pages never wait for the AI.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Review_Summary class.
 */
class ShopGlut_Module_Review_Summary extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	const META = '_sg_review_summary';
	const HOOK = 'shopglut_review_summary';
	const MIN  = 3;

	/** @var ShopGlut_Review_Summary_More */
	private $more;

	public function id() {
		return 'review-summary';
	}

	public function info() {
		return array(
			'title'       => __( 'AI Review Summary', 'shopglut' ),
			'description' => __( 'A short "Customers say…" summary of the reviews above the review list, written by your connected AI.', 'shopglut' ),
			'icon'        => 'faPenToSquare',
			'category'    => 'product',
			'layouts'       => true,
			'single_design' => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Summary template', 'shopglut' ),
			'layouts_label' => __( 'Summary templates', 'shopglut' ),
			'order'       => 80,
			'default_on'  => false,
			'features'    => array(
				__( 'Pros and cons customers mention most, as a short list', 'shopglut' ),
				__( 'Made in the background, saved on the product', 'shopglut' ),
				__( 'Updated after new reviews', 'shopglut' ),
				__( 'Share of 4 and 5 star ratings and rating bars, which need no AI', 'shopglut' ),
				__( 'Write from the product list or WP-CLI', 'shopglut' ),
				__( '15 free templates with Preview and Customize, 20 more in Pro', 'shopglut' ),
			),
		);
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'review-summary', $key, $default );
	}

	/** Reviews needed before there is a summary. */
	public function minimum() {
		return max( 2, (int) $this->opt( 'minimum', self::MIN ) );
	}

	/** Numbers straight from the ratings; no AI involved. */
	public static function facts( $counts ) {
		$total = array_sum( array_map( 'intval', (array) $counts ) );
		return array( 'total' => $total, 'happy' => $total ? (int) round( 100 * ( (int) ( $counts[4] ?? 0 ) + (int) ( $counts[5] ?? 0 ) ) / $total ) : 0 );
	}

	public function boot() {
		$this->kit()->boot();
		add_shortcode( 'shopglut_review_summary', array( $this, 'shortcode' ) );
		add_shortcode( 'shopglut_rating_badge', array( $this, 'badge' ) );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		if ( 'summary' === $this->opt( 'position', 'reviews' ) ) {
			add_action( 'woocommerce_single_product_summary', array( $this, 'hook_reviews' ), 35 );
		} elseif ( 'buy' === $this->opt( 'position', 'reviews' ) ) {
			add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'hook_reviews' ), 5 );
		} elseif ( 'reviews' === $this->opt( 'position', 'reviews' ) ) {
			add_filter( 'woocommerce_product_tabs', array( $this, 'wrap_reviews_tab' ), 98 );
		}
		add_filter( 'post_row_actions', array( $this, 'row_action' ), 20, 2 );
		add_action( 'admin_action_sg_review_summary', array( $this, 'write_one' ) );
		add_action( 'admin_action_sg_review_sample', array( $this, 'sample_page' ) );
		add_filter( 'bulk_actions-edit-product', array( $this, 'bulk_action' ) );
		add_filter( 'handle_bulk_actions-edit-product', array( $this, 'bulk_run' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'notice' ) );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::add_command( 'shopglut review-summary', array( $this, 'cli' ) );
		}
		require_once __DIR__ . '/class-more.php';
		$this->more = new ShopGlut_Review_Summary_More( $this );
		$this->more->boot();
		add_action( self::HOOK, array( $this, 'generate' ) );
		require_once __DIR__ . '/class-extras.php';
		( new ShopGlut_Review_Summary_Extras() )->boot();
	}

	public function queue( $product_id ) {
		if ( function_exists( 'as_enqueue_async_action' ) && ! as_has_scheduled_action( self::HOOK, array( 'product_id' => $product_id ), 'shopglut' ) ) {
			as_enqueue_async_action( self::HOOK, array( 'product_id' => $product_id ), 'shopglut' );
		}
	}

	/** The reviews the summary is made from: the newest 60. */
	private function reviews( $product_id ) {
		$ids = $this->more ? $this->more->product_ids( $product_id ) : array( (int) $product_id );
		return get_comments( array( 'post__in' => $ids, 'status' => 'approve', 'type' => 'review', 'number' => 60 ) );
	}

	/** Changes when a review is added, edited or removed. */
	private static function signature( $reviews ) {
		$parts = array();
		foreach ( $reviews as $r ) {
			$parts[] = $r->comment_ID . ':' . get_comment_meta( $r->comment_ID, 'rating', true ) . ':' . $r->comment_content;
		}
		return md5( implode( '|', $parts ) );
	}

	/**
	 * Write (or refresh) the summary.
	 *
	 * @param int $product_id Product id.
	 * @return string|WP_Error Summary.
	 */
	public function generate( $product_id, $save = true ) {
		$reviews = $this->reviews( $product_id );
		$saved   = get_post_meta( $product_id, self::META, true );
		if ( count( $reviews ) < $this->minimum() ) {
			// Reviews were removed: an AI text about them goes too, the shop's own words stay.
			if ( $save && is_array( $saved ) && empty( $saved['locked'] ) && empty( $saved['edited'] ) ) {
				delete_post_meta( $product_id, self::META );
			}
			return new WP_Error( 'sg_few', 'Not enough reviews.' );
		}
		if ( $save && is_array( $saved ) && ! empty( $saved['locked'] ) ) {
			return $saved['text'];
		}
		$signature = self::signature( $reviews );
		if ( $save && is_array( $saved ) && ( $saved['sig'] ?? '' ) === $signature ) {
			return $saved['text'];
		}
		$lines = array();
		foreach ( $reviews as $r ) {
			$rating  = (int) get_comment_meta( $r->comment_ID, 'rating', true );
			$lines[] = ( $rating ? $rating . '/5: ' : '' ) . wp_trim_words( wp_strip_all_tags( $r->comment_content ), 80, '…' );
		}
		$system = 'Summarise customer reviews of one product for shoppers. Use only what the reviews say. 2-3 sentences, under 60 words, start with "Customers say", mention the most common praise and the most common complaint if any. Write in the language most reviews use. Plain text, no quotes of names.';
		$prompt = 'Product: ' . get_the_title( $product_id ) . "\nReviews:\n- " . implode( "\n- ", $lines );
		if ( $this->opt( 'takeaways', 1 ) ) {
			$system .= ' Then add a line "Takeaways:" followed by at most five short points, one per line, starting "+ " for praise, "~ " for mixed opinions or "- " for a complaint.';
		}
		if ( $this->opt( 'topics', 0 ) ) {
			$system .= ' Finally add one line starting "Topics:" with up to five short subjects the reviews talk about, separated by commas.';
		}
		/** Instructions for the AI. */
		$system = (string) apply_filters( 'shopglut_review_summary_system', $system, $product_id );
		/**
		 * The summary text, if something else writes it.
		 *
		 * @param string|null $text   Text.
		 * @param string      $system Instructions.
		 * @param string      $prompt Reviews.
		 */
		$text = apply_filters( 'shopglut_review_summary_text', null, $system, $prompt );
		if ( null === $text ) {
			if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
				return new WP_Error( 'sg_no_ai', 'No AI client.' );
			}
			try {
				$res  = wp_ai_client_prompt( $prompt )->using_system_instruction( $system )->using_max_tokens( 500 )->generate_text_result();
				$text = is_wp_error( $res ) ? '' : trim( (string) $res->toText() );
			} catch ( \Throwable $e ) {
				return new WP_Error( 'sg_ai', $e->getMessage() );
			}
		}
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return new WP_Error( 'sg_ai', 'Empty answer.' );
		}
		$text = sanitize_textarea_field( $text );
		if ( ! $save ) {
			return $text;
		}
		list( $text, $topics )    = self::split_topics( $text );
		list( $text, $takeaways ) = self::split_takeaways( $text );
		update_post_meta( $product_id, self::META, wp_slash( array( 'text' => $text, 'topics' => $topics, 'takeaways' => $takeaways, 'count' => count( $reviews ), 'sig' => $signature, 'at' => time() ) ) );
		return $text;
	}

	/** Take the "Topics:" line out of the answer. @return array text, topics. */
	public static function split_topics( $text ) {
		$topics = array();
		if ( preg_match( '/^\s*Topics:\s*(.+)$/mi', $text, $m ) ) {
			$topics = array_slice( array_values( array_filter( array_map( 'trim', explode( ',', rtrim( $m[1], '. ' ) ) ) ) ), 0, 5 );
			$text   = trim( str_replace( $m[0], '', $text ) );
		}
		return array( $text, $topics );
	}

	/** Take the "Takeaways:" block out of the answer. @return array text, takeaways. */
	public static function split_takeaways( $text ) {
		$parts = preg_split( '/^\s*Takeaways:\s*$/mi', $text, 2 );
		if ( 2 !== count( $parts ) ) {
			return array( $text, array() );
		}
		$points = self::read_takeaways( $parts[1] );
		$rest   = trim( (string) preg_replace( '/^\s*[+~\-]\s+.*$/m', '', $parts[1] ) );
		return array( trim( $parts[0] . ( '' !== $rest ? "\n" . $rest : '' ) ), array_slice( $points, 0, 5 ) );
	}

	/** Lines starting +, ~ or - as takeaways; other lines are left out. */
	public static function read_takeaways( $lines ) {
		$marks = array( '+' => 'positive', '~' => 'neutral', '-' => 'negative' );
		$out   = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $lines ) as $line ) {
			if ( preg_match( '/^\s*([+~\-])\s*(\S.*)$/', $line, $m ) ) {
				$out[] = array( 's' => $marks[ $m[1] ], 't' => trim( $m[2] ) );
			}
		}
		return array_slice( $out, 0, 10 );
	}

	/** Rough size of one request, so the owner can judge the cost before running. About 4 characters a token. */
	public function estimate( $product_id ) {
		$chars = 600;
		foreach ( $this->reviews( $product_id ) as $r ) {
			$chars += strlen( wp_trim_words( wp_strip_all_tags( $r->comment_content ), 80, '' ) );
		}
		return (int) ceil( $chars / 4 );
	}

	/** Try the summary on one product without saving it. The request is only sent after a click. */
	public function sample_page() {
		$id = isset( $_REQUEST['product'] ) ? absint( $_REQUEST['product'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'sg_rs_' . $id );
		if ( ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		$out = '<h1>' . esc_html( get_the_title( $id ) ) . '</h1>';
		if ( 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			$text = $this->generate( $id, false );
			$out .= '<p>' . nl2br( esc_html( is_wp_error( $text ) ? $text->get_error_message() : $text ) ) . '</p><p><em>' . esc_html__( 'Nothing was saved.', 'shopglut' ) . '</em></p>';
		} else {
			/* translators: %d: tokens. */
			$out .= '<p>' . esc_html( sprintf( __( 'This sends about %d tokens of review text to your AI provider, which may charge for it. Nothing is saved.', 'shopglut' ), $this->estimate( $id ) ) ) . '</p><form method="post">' . wp_nonce_field( 'sg_rs_' . $id, '_wpnonce', true, false ) . '<button class="button button-primary">' . esc_html__( 'Write a sample', 'shopglut' ) . '</button></form>';
		}
		$out .= '<p><a href="' . esc_url( admin_url( 'edit.php?post_type=product' ) ) . '">' . esc_html__( 'Back to products', 'shopglut' ) . '</a></p>';
		wp_die( $out, esc_html__( 'Review summary sample', 'shopglut' ), array( 'response' => 200 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/** [shopglut_rating_badge id=""]: average and number of ratings of a product, or of the whole shop with id="shop". */
	public function badge( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts );
		if ( 'shop' === $atts['id'] ) {
			$data = get_transient( 'sg_rs_shop' );
			if ( ! is_array( $data ) ) {
				global $wpdb;
				$row  = $wpdb->get_row( "SELECT SUM(l.average_rating * l.rating_count) AS s, SUM(l.rating_count) AS n FROM {$wpdb->wc_product_meta_lookup} l JOIN {$wpdb->posts} p ON p.ID = l.product_id AND p.post_status = 'publish'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$data = array( $row && $row->n ? $row->s / $row->n : 0, $row ? (int) $row->n : 0 );
				set_transient( 'sg_rs_shop', $data, HOUR_IN_SECONDS );
			}
		} else {
			$p = function_exists( 'wc_get_product' ) ? wc_get_product( $atts['id'] ? absint( $atts['id'] ) : get_the_ID() ) : null;
			if ( ! $p || 'publish' !== $p->get_status() ) {
				return '';
			}
			$data = array( (float) $p->get_average_rating(), (int) $p->get_rating_count() );
		}
		if ( ! $data[1] ) {
			return '';
		}
		/* translators: 1: average, 2: ratings. */
		return '<span class="sg-rating-badge" style="display:inline-block;padding:4px 10px;border:1px solid currentColor;border-radius:20px">★ ' . esc_html( sprintf( _n( '%1$s from %2$d rating', '%1$s from %2$d ratings', $data[1], 'shopglut' ), number_format_i18n( $data[0], 1 ), $data[1] ) ) . '</span>';
	}

	/** Forget the saved text and write it again, unless the shop locked it. */
	public function rewrite( $product_id ) {
		$saved = get_post_meta( $product_id, self::META, true );
		if ( is_array( $saved ) && ! empty( $saved['locked'] ) ) {
			return false;
		}
		delete_post_meta( $product_id, self::META );
		$this->queue( $product_id );
		return true;
	}

	public function row_action( $actions, $post ) {
		if ( 'product' === $post->post_type && current_user_can( 'edit_post', $post->ID ) ) {
			$url                      = wp_nonce_url( admin_url( 'admin.php?action=sg_review_summary&product=' . $post->ID ), 'sg_rs_' . $post->ID );
			$actions['sg_rs_write'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Write review summary', 'shopglut' ) . '</a>';
			$sample                  = wp_nonce_url( admin_url( 'admin.php?action=sg_review_sample&product=' . $post->ID ), 'sg_rs_' . $post->ID );
			$actions['sg_rs_sample'] = '<a href="' . esc_url( $sample ) . '">' . esc_html__( 'Sample summary', 'shopglut' ) . '</a>';
		}
		return $actions;
	}

	public function write_one() {
		$id = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0;
		check_admin_referer( 'sg_rs_' . $id );
		if ( ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		wp_safe_redirect( add_query_arg( 'sg_rs_queued', (int) $this->rewrite( $id ), admin_url( 'edit.php?post_type=product' ) ) );
		exit;
	}

	public function bulk_action( $actions ) {
		$actions['sg_rs_write'] = __( 'Write review summaries', 'shopglut' );
		return $actions;
	}

	public function bulk_run( $url, $action, $ids ) {
		if ( 'sg_rs_write' !== $action ) {
			return $url;
		}
		$done = 0;
		foreach ( array_map( 'absint', $ids ) as $id ) {
			if ( current_user_can( 'edit_post', $id ) ) {
				$done += (int) $this->rewrite( $id );
			}
		}
		return add_query_arg( 'sg_rs_queued', $done, $url );
	}

	public function notice() {
		if ( isset( $_GET['sg_rs_queued'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %d: products. */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'Review summaries queued: %d. Products with too few reviews or a locked text are left as they are.', 'shopglut' ), absint( $_GET['sg_rs_queued'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}

	/**
	 * Write review summaries now.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : Product ids.
	 */
	public function cli( $args ) {
		foreach ( array_map( 'absint', $args ) as $id ) {
			$text = $this->generate( $id );
			if ( is_wp_error( $text ) ) {
				WP_CLI::warning( $id . ': ' . $text->get_error_message() );
			} else {
				WP_CLI::log( $id . ': ' . $text );
			}
		}
	}

	/** One bar for each star count, from the ratings themselves. */
	public static function bars( $counts ) {
		$total = array_sum( array_map( 'intval', (array) $counts ) );
		$out   = array();
		for ( $star = 5; $star >= 1; $star-- ) {
			$out[ $star ] = $total ? (int) round( 100 * (int) ( $counts[ $star ] ?? 0 ) / $total ) : 0;
		}
		return $out;
	}

	public function show() {
		$id      = get_the_ID();
		$saved   = get_post_meta( $id, self::META, true );
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
		$counts  = array();
		foreach ( $product ? ( $this->more ? $this->more->product_ids( $id ) : array( $id ) ) : array() as $each ) {
			$item = $each === $id ? $product : wc_get_product( $each );
			foreach ( $item ? (array) $item->get_rating_counts() : array() as $star => $number ) {
				$counts[ $star ] = ( $counts[ $star ] ?? 0 ) + (int) $number;
			}
		}
		$this->box( $saved, $counts, $id );
	}

	/** The box: $saved is the written summary, $counts the ratings by stars. */
	public function box( $saved, $counts, $id = 0 ) {
		$facts   = self::facts( $counts );
		$text    = is_array( $saved ) ? (string) $saved['text'] : '';
		$show    = $this->opt( 'facts', 1 ) && $facts['total'] >= $this->minimum();
		$bars    = $this->opt( 'bars', 0 ) && $facts['total'] >= $this->minimum();
		$points  = $this->opt( 'takeaways', 1 ) && is_array( $saved ) ? (array) ( $saved['takeaways'] ?? array() ) : array();
		if ( '' === $text && ! $points && ! $show && ! $bars ) {
			return;
		}
		$layout = (string) $this->opt( 'layout', '' );
		$layout = in_array( $layout, array( 'columns', 'number', 'quote', 'strip', 'cards' ), true ) ? $layout : '';
		echo '<div ' . ShopGlut_Kit::box( 'review-summary', 'sg-review-summary' . ( $layout ? ' sg-rs-is-' . $layout : '' ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- box() escapes.
		$heading = (string) $this->opt( 'heading', '' );
		if ( '' !== $heading ) {
			echo '<h4>' . esc_html( $heading ) . '</h4>';
		}
		if ( $show ) {
			echo 'number' === $layout ? '<p class="sg-rs-big" aria-hidden="true">' . (int) $facts['happy'] . '%</p>' : '';
			/* translators: 1: percent, 2: ratings. */
			echo '<p class="sg-rs-facts"><strong>' . esc_html( sprintf( __( '%1$d%% of %2$d ratings gave 4 or 5 stars.', 'shopglut' ), $facts['happy'], $facts['total'] ) ) . '</strong></p>';
		}
		if ( $bars ) {
			echo '<div class="sg-rs-bars">';
			foreach ( self::bars( $counts ) as $star => $percent ) {
				echo '<div class="sg-rs-bar"><span>' . (int) $star . ' ★</span><i><b style="width:' . (int) $percent . '%"></b></i><span>' . (int) $percent . '%</span></div>';
			}
			echo '</div>';
		}
		if ( '' !== $text || $points ) {
			$note = ! empty( $saved['edited'] ) ? __( 'Summary edited by the shop', 'shopglut' ) : sprintf( /* translators: %d: count */ _n( 'AI summary of %d review', 'AI summary of %d reviews', (int) $saved['count'], 'shopglut' ), (int) $saved['count'] );
			echo '' !== $text ? '<p class="sg-rs-text">' . nl2br( esc_html( $text ) ) . '</p>' : '';
			if ( $points ) {
				$marks = array( 'positive' => array( '✓', '#1a7f37', __( 'Liked', 'shopglut' ) ), 'neutral' => array( '~', '#777', __( 'Mixed', 'shopglut' ) ), 'negative' => array( '✕', '#c62828', __( 'Not liked', 'shopglut' ) ) );
				echo '<ul class="sg-rs-points" style="list-style:none;margin:6px 0;padding:0">';
				foreach ( $points as $point ) {
					$mark = $marks[ $point['s'] ] ?? $marks['neutral'];
					echo '<li><span aria-hidden="true" style="color:' . esc_attr( $mark[1] ) . ';font-weight:700">' . esc_html( $mark[0] ) . '</span><span class="screen-reader-text">' . esc_html( $mark[2] ) . ': </span> ' . esc_html( $point['t'] ) . '</li>';
				}
				echo '</ul>';
			}
			if ( $this->opt( 'topics', 0 ) && ! empty( $saved['topics'] ) ) {
				echo '<p class="sg-rs-topics">';
				foreach ( (array) $saved['topics'] as $topic ) {
					echo '<span style="display:inline-block;margin:0 6px 4px 0;padding:2px 9px;border-radius:12px;background:rgba(0,0,0,.07);font-size:.85em">' . esc_html( $topic ) . '</span>';
				}
				echo '</p>';
			}
			echo '<small>' . esc_html( $note ) . '</small>';
			$disclaimer = trim( (string) $this->opt( 'disclaimer', '' ) );
			// The note speaks about the AI's text, not the shop's own.
			if ( '' !== $disclaimer && empty( $saved['edited'] ) ) {
				echo '<details class="sg-rs-note"><summary><small>' . esc_html__( 'About this summary', 'shopglut' ) . '</small></summary><small>' . esc_html( $disclaimer ) . '</small></details>';
			}
		}
		if ( $id && $this->opt( 'share', 0 ) && class_exists( 'ShopGlut_Review_Summary_Extras' ) ) {
			echo ShopGlut_Review_Summary_Extras::share( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		}
		echo '</div><style>.sg-review-summary{padding:12px 14px;border-radius:10px;background:rgba(0,0,0,.04);margin:0 0 1.2em}.sg-review-summary p{margin:0 0 4px}.sg-review-summary small{opacity:.65}.sg-rs-bar{display:flex;gap:8px;align-items:center;font-size:.85em}.sg-rs-bar i{flex:1;height:8px;border-radius:4px;background:rgba(0,0,0,.1);overflow:hidden}.sg-rs-bar b{display:block;height:100%;background:#f5a623}.sg-rs-bar span{min-width:2.8em}'
			. '.sg-review-summary.sgk{margin:0 0 1.2em;--k0-pad:18px 20px}.sg-review-summary.sgk small{opacity:.8}.sgk .sg-rs-points [aria-hidden]{color:var(--k-ink,currentColor)!important}.sg-rs-is-quote>small{display:block}.sgk .sg-rs-bars{margin:0 0 8px}.sgk .sg-rs-bar i{background:var(--k-line,rgba(0,0,0,.1))}.sgk .sg-rs-bar b{background:var(--k-accent,#f5a623)}'
			. '@media(min-width:561px){.sg-rs-is-columns{display:grid;grid-template-columns:minmax(0,1fr) minmax(170px,38%);column-gap:26px;align-items:start}.sg-rs-is-columns>*{grid-column:1}.sg-rs-is-columns>h4{grid-column:1/-1}.sg-rs-is-columns>.sg-rs-bars{grid-column:2;grid-row:2/span 6}}'
			. '.sg-rs-is-number .sg-rs-big{font-size:3em;font-weight:700;line-height:1;margin:0 0 6px;color:var(--k-accent,inherit)}'
			. '.sg-rs-is-quote{text-align:center}.sg-rs-is-quote .sg-rs-text{font-size:1.18em;line-height:1.5;margin:8px auto 10px;max-width:34em}.sg-rs-is-quote .sg-rs-text::before{content:"\\201C";display:block;font:700 2.6em/.7 Georgia,serif;color:var(--k-accent,currentColor)}.sg-rs-is-quote .sg-rs-points{display:inline-block;text-align:left}'
			. '.sg-rs-is-strip .sg-rs-points{display:flex;flex-wrap:wrap;gap:4px 18px}'
			. '.sg-rs-is-cards .sg-rs-points{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px}.sg-rs-is-cards .sg-rs-points li{padding:10px 12px;border-radius:min(var(--k-radius,8px),14px);background:var(--k-soft,#fff);border:1px solid var(--k-line,rgba(0,0,0,.1))}</style>';
	}

	/**
	 * WooCommerce's reviews template has no action above the list, so the summary is put into the
	 * output of the reviews tab, at the top of #comments.
	 *
	 * @param array $tabs Product tabs.
	 * @return array
	 */
	public function wrap_reviews_tab( $tabs ) {
		if ( ! empty( $tabs['reviews']['callback'] ) ) {
			$original                    = $tabs['reviews']['callback'];
			$tabs['reviews']['callback'] = function () use ( $original ) {
				$args = func_get_args();
				ob_start();
				call_user_func_array( $original, $args );
				$html = ob_get_clean();
				ob_start();
				$this->hook_reviews();
				$top  = ob_get_clean();
				$done = 0;
				$new  = preg_replace_callback(
					'/<div id="comments"[^>]*>/',
					function ( $m ) use ( $top ) {
						return $m[0] . $top;
					},
					$html,
					1,
					$done
				);
				echo $done ? $new : $top . $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both parts are escaped where they are made.
			};
		}
		return $tabs;
	}

	/** The reviews hook. On page designs the design's reviews tab is used instead. */
	public function hook_reviews() {
		if ( ! ShopGlut_Slots::held( 'review-summary' ) ) {
			$this->show();
		}
	}

	public function design_slots() {
		return array( 'reviews' => array( $this, 'show' ) );
	}

	/**
	 * Shortcode [shopglut_review_summary id=""]: the review summary anywhere.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		return $this->shortcode_for_product( $atts, array( $this, 'show' ) );
	}
}

return 'ShopGlut_Module_Review_Summary';
