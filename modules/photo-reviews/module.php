<?php
/**
 * Photo Reviews: customers add photos to their product review; photos show under the review and in a strip
 * above all reviews. Photos go to the Media Library, attached to the product.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Photo_Reviews class.
 */
class ShopGlut_Module_Photo_Reviews extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	const META = '_sg_review_photos';

	const VIDEO_MIMES = array( 'mp4|m4v' => 'video/mp4', 'webm' => 'video/webm', 'mov|qt' => 'video/quicktime' );

	public function id() {
		return 'photo-reviews';
	}

	public function info() {
		return array(
			'title'       => __( 'Photo Reviews', 'shopglut' ),
			'description' => __( 'Customers add photos to their reviews; photos show with the review and in a strip above the reviews.', 'shopglut' ),
			'icon'        => 'faCircleCheck',
			'category'    => 'product',
			'layouts'      => true,
			'single_design' => true,
			'wide_cards'   => true,
			'layout_label' => __( 'Template', 'shopglut' ),
			'layouts_label' => __( 'Templates', 'shopglut' ),
			'order'       => 79,
			'features'    => array(
				__( 'Up to your limit of photos per review', 'shopglut' ),
				__( 'Size and type checks, verified buyers only if you want', 'shopglut' ),
				__( 'Photo strip and photo viewer; rating bars that filter the reviews', 'shopglut' ),
				__( '"Helpful" votes, sorting, verified badge and rating criteria', 'shopglut' ),
			__( 'Review request emails and one review page per order', 'shopglut' ),
			__( 'Review grids and sliders on any page', 'shopglut' ),
				__( '15 free templates with Preview and Customize, 20 more in Pro', 'shopglut' ),
			),
		);
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'photo-reviews', $key, $default );
	}

	public function boot() {
		$this->kit()->boot();
		add_shortcode( 'shopglut_review_photos', array( $this, 'shortcode' ) );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'comment_form_logged_in_after', array( $this, 'field' ) );
		add_action( 'comment_form_after_fields', array( $this, 'field' ) );
		add_action( 'comment_post', array( $this, 'upload' ), 20, 2 );
		add_action( 'woocommerce_review_after_comment_text', array( $this, 'show' ) );
		add_filter( 'woocommerce_product_tabs', array( $this, 'wrap_reviews_tab' ), 99 );
		add_action( 'wp_footer', array( $this, 'form_enctype' ) );
		add_filter( 'comments_template_query_args', array( $this, 'filter_reviews' ) );
		add_action( 'delete_comment', array( $this, 'delete_photos' ) );
		add_action( 'wp_ajax_sg_review_vote', array( $this, 'ajax_vote' ) );
		add_action( 'wp_ajax_nopriv_sg_review_vote', array( $this, 'ajax_vote' ) );
		add_filter( 'preprocess_comment', array( $this, 'require_photo' ), 20 );
		foreach ( array( 'reminders', 'form', 'display', 'order-form', 'admin', 'extras', 'rewards', 'data', 'requests', 'reviewing', 'shop' ) as $file ) {
			require_once $this->dir . 'includes/class-' . $file . '.php';
		}
		$this->reminders  = new ShopGlut_Review_Reminders( $this );
		$this->form       = new ShopGlut_Review_Form();
		$this->display    = new ShopGlut_Review_Display( $this );
		$this->order_form = new ShopGlut_Review_Order_Form( $this );
		$this->admin      = new ShopGlut_Review_Admin( $this );
		$this->extras     = new ShopGlut_Review_Extras( $this );
		$this->rewards    = new ShopGlut_Review_Rewards();
		$this->data       = new ShopGlut_Review_Data();
		$this->requests   = new ShopGlut_Review_Requests( $this );
		$this->reviewing  = new ShopGlut_Review_Reviewing( $this );
		$this->shop       = new ShopGlut_Review_Shop( $this );
		add_action( 'comment_post', array( $this, 'forget_totals' ) );
		add_action( 'transition_comment_status', array( $this, 'forget_totals' ) );
	}

	public function forget_totals() {
		delete_transient( 'sg_review_totals' );
	}

	/** @var ShopGlut_Review_Reminders|null */
	public $reminders = null;

	/** @var ShopGlut_Review_Form|null */
	public $form = null;

	/** @var ShopGlut_Review_Display|null */
	public $display = null;

	/** @var ShopGlut_Review_Order_Form|null */
	public $order_form = null;

	/** @var ShopGlut_Review_Admin|null */
	public $admin = null;

	/** @var ShopGlut_Review_Extras|null */
	public $extras = null;

	/** @var ShopGlut_Review_Rewards|null */
	public $rewards = null;

	/** @var ShopGlut_Review_Data|null */
	public $data = null;

	/** @var ShopGlut_Review_Requests|null */
	public $requests = null;

	/** @var ShopGlut_Review_Reviewing|null */
	public $reviewing = null;

	/** @var ShopGlut_Review_Shop|null */
	public $shop = null;

	private function allowed( $product_id, $order = null ) {
		if ( $this->opt( 'no_mobile', 0 ) && wp_is_mobile() ) {
			return false;
		}
		// On the order page the buyer is known from the signed link.
		if ( ! $this->opt( 'verified_only', 0 ) || $order || $this->order_link() ) {
			return true;
		}
		$user = wp_get_current_user();
		return $user->exists() && wc_customer_bought_product( $user->user_email, $user->ID, $product_id );
	}

	/** Whether this request came with a valid order review link. */
	private function order_link() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the signature is checked.
		return ! empty( $_GET['sg_review_order'] ) && class_exists( 'ShopGlut_Review_Order_Form' )
			&& (bool) ShopGlut_Review_Order_Form::order( absint( $_GET['sg_review_order'] ), isset( $_GET['sg_key'] ) ? sanitize_key( $_GET['sg_key'] ) : '' );
		// phpcs:enable
	}

	public function field() {
		if ( is_singular() && ShopGlut_Review_Shop::reviewable( get_the_ID() ) ) {
			$this->photo_input( get_the_ID() );
		}
	}

	/** The upload field of a review form. */
	public function photo_input( $product_id, $order = null ) {
		if ( ! $this->allowed( $product_id, $order ) ) {
			return;
		}
		$this->enqueue();
		$max = max( 1, (int) $this->opt( 'max_photos', 3 ) );
		$uid = 'sg_review_photos' . ( is_singular() && get_the_ID() === (int) $product_id ? '' : '_' . (int) $product_id );
		/* translators: 1: count, 2: MB */
		echo '<p class="comment-form-sg-photos"><label for="' . esc_attr( $uid ) . '">' . esc_html( (string) apply_filters( 'shopglut_review_upload_label', sprintf( __( 'Add photos (up to %1$d, %2$d MB each)', 'shopglut' ), $max, (int) $this->opt( 'max_mb', 4 ) ) ) ) . '</label><input type="file" id="' . esc_attr( $uid ) . '" name="sg_review_photos[]" accept="' . esc_attr( implode( ',', $this->mimes() ) ) . '" data-max="' . (int) $max . '" multiple></p>';
		do_action( 'shopglut_review_after_upload_field', $product_id );
	}

	/**
	 * The review form needs multipart encoding for files.
	 */
	public function form_enctype() {
		if ( is_singular() && ShopGlut_Review_Shop::reviewable( get_the_ID() ) ) {
			echo '<script>(function(){var f=document.getElementById("commentform");if(f&&f.querySelector("#sg_review_photos"))f.enctype="multipart/form-data";})();</script>';
		}
	}

	/** File types a review may upload: extensions => MIME type. */
	public function mimes() {
		$mimes = array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
		if ( $this->opt( 'video', 0 ) ) {
			$mimes += self::VIDEO_MIMES;
		}
		return (array) apply_filters( 'shopglut_review_mimes', $mimes );
	}

	/** The size limit of one file: videos have their own. */
	private function file_limit( $name ) {
		$type  = wp_check_filetype( $name, self::VIDEO_MIMES );
		$video = $type['type'] && $this->opt( 'video', 0 );
		$bytes = max( 1, (int) ( $video ? $this->opt( 'video_mb', 20 ) : $this->opt( 'max_mb', 4 ) ) ) * MB_IN_BYTES;
		return (int) apply_filters( 'shopglut_review_file_bytes', $bytes, $name );
	}

	/**
	 * Save uploaded photos for a new review.
	 *
	 * @param int        $comment_id Comment id.
	 * @param int|string $approved   Approval.
	 * @return int[] Attachment ids.
	 */
	public function upload( $comment_id, $approved ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment || ! ShopGlut_Review_Shop::reviewable( $comment->comment_post_ID ) || empty( $_FILES['sg_review_photos']['name'][0] ) || 'spam' === $approved ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress checked the comment form.
			return array();
		}
		if ( ! $this->allowed( $comment->comment_post_ID ) ) {
			return array();
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$files = $_FILES['sg_review_photos']; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- checked per file below.
		$max   = max( 1, (int) $this->opt( 'max_photos', 3 ) );
		$ids   = array();
		foreach ( (array) $files['name'] as $i => $name ) {
			if ( count( $ids ) >= $max || UPLOAD_ERR_OK !== (int) $files['error'][ $i ] || (int) $files['size'][ $i ] > $this->file_limit( $name ) ) {
				continue;
			}
			$check = wp_check_filetype_and_ext( $files['tmp_name'][ $i ], $name, $this->mimes() );
			if ( empty( $check['type'] ) ) {
				continue;
			}
			$_FILES['sg_one'] = array( 'name' => sanitize_file_name( $name ), 'type' => $check['type'], 'tmp_name' => $files['tmp_name'][ $i ], 'error' => 0, 'size' => $files['size'][ $i ] );
			$id               = media_handle_upload( 'sg_one', (int) $comment->comment_post_ID, array(), array( 'test_form' => false, 'action' => 'sg_review_photo', 'test_type' => true ) );
			if ( ! is_wp_error( $id ) ) {
				$ids[] = (int) $id;
				do_action( 'shopglut_review_file_saved', (int) $id, (int) $i );
			}
		}
		unset( $_FILES['sg_one'] );
		if ( $ids ) {
			update_comment_meta( $comment_id, self::META, $ids );
			// Marks what this upload made, so only these files are ever removed with the review.
			foreach ( $ids as $id ) {
				update_post_meta( $id, '_sg_review_upload', (int) $comment_id );
			}
		}
		return $ids;
	}

	/**
	 * Refuse a review whose files would be dropped, or that lacks a required photo. Saying so now keeps
	 * what the customer typed; a review saved without its photos cannot be sent again.
	 *
	 * @param array $data Comment.
	 * @return array
	 */
	public function require_photo( $data ) {
		if ( ! empty( $data['comment_parent'] ) || 'product' !== get_post_type( $data['comment_post_ID'] ?? 0 ) || ! in_array( $data['comment_type'] ?? '', array( '', 'comment', 'review' ), true )
			|| ! isset( $_POST['rating'] ) || ! $this->allowed( $data['comment_post_ID'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress checks the comment form.
			return $data;
		}
		$files  = isset( $_FILES['sg_review_photos'] ) ? $_FILES['sg_review_photos'] : array( 'name' => array() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- only checked here.
		$count  = 0;
		$error  = '';
		foreach ( (array) $files['name'] as $i => $name ) {
			$code = (int) $files['error'][ $i ];
			if ( UPLOAD_ERR_NO_FILE === $code || '' === $name ) {
				continue;
			}
			++$count;
			$shown = sanitize_file_name( $name );
			$type  = UPLOAD_ERR_OK === $code ? wp_check_filetype_and_ext( $files['tmp_name'][ $i ], $name, $this->mimes() ) : array( 'type' => '' );
			if ( UPLOAD_ERR_INI_SIZE === $code || UPLOAD_ERR_FORM_SIZE === $code || (int) $files['size'][ $i ] > $this->file_limit( $name ) ) {
				/* translators: 1: file name, 2: MB. */
				$error = sprintf( __( '%1$s is too large. The limit is %2$d MB.', 'shopglut' ), $shown, (int) floor( $this->file_limit( $name ) / MB_IN_BYTES ) );
			} elseif ( empty( $type['type'] ) ) {
				/* translators: %s: file name. */
				$error = sprintf( __( '%s cannot be added: this kind of file is not accepted.', 'shopglut' ), $shown );
			}
		}
		$max = max( 1, (int) $this->opt( 'max_photos', 3 ) );
		if ( $count > $max ) {
			/* translators: %d: count. */
			$error = sprintf( __( 'You can add up to %d files.', 'shopglut' ), $max );
		} elseif ( ! $count && $this->opt( 'require_photo', 0 ) ) {
			$error = __( 'Please add at least one photo to your review.', 'shopglut' );
		}
		if ( $error ) {
			wp_die( esc_html( $error ), '', array( 'back_link' => true, 'response' => 400 ) );
		}
		return $data;
	}

	/** Delete the files a review uploaded when the review is deleted for good. */
	public function delete_photos( $comment_id ) {
		foreach ( array_filter( array_map( 'absint', (array) get_comment_meta( $comment_id, self::META, true ) ) ) as $id ) {
			if ( (int) get_post_meta( $id, '_sg_review_upload', true ) === (int) $comment_id && 'attachment' === get_post_type( $id ) ) {
				wp_delete_attachment( $id, true );
			}
		}
	}

	/** Show only reviews with a rating or with photos, as chosen in the summary. */
	public function filter_reviews( $args ) {
		if ( ! is_singular( 'product' ) ) {
			return $args;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a read-only filter.
		$rating = isset( $_GET['sg_rating'] ) ? absint( $_GET['sg_rating'] ) : 0;
		$photos = ! empty( $_GET['sg_photos'] );
		// phpcs:enable
		if ( $rating >= 1 && $rating <= 5 ) {
			$args['meta_query'][] = array( 'key' => 'rating', 'value' => $rating, 'type' => 'NUMERIC' );
		}
		if ( $photos ) {
			$args['meta_query'][] = array( 'key' => self::META, 'compare' => 'EXISTS' );
		}
		return $args;
	}

	/** Rating bars that filter the reviews. */
	public function summary( $product ) {
		$total = (int) $product->get_review_count();
		$counts = (array) $product->get_rating_counts();
		$rated  = array_sum( $counts );
		if ( ! $rated ) {
			return '';
		}
		$base = get_permalink( $product->get_id() );
		$look = (string) $this->opt( 'summary_style', 'bars' );
		$look = in_array( $look, array( 'number', 'chips', 'columns' ), true ) ? ' is-' . $look : '';
		$out  = '<div class="sg-review-summary-bars' . $look . '">';
		if ( $look && ' is-chips' !== $look ) {
			$out .= '<div class="sg-average" aria-hidden="true"><b>' . esc_html( number_format_i18n( (float) $product->get_average_rating(), 1 ) ) . '</b><span class="sg-stars">★★★★★</span></div>';
		}
		/* translators: 1: average, 2: number of ratings. */
		$out .= '<p><strong>' . esc_html( sprintf( __( '%1$s out of 5 from %2$d ratings', 'shopglut' ), number_format_i18n( (float) $product->get_average_rating(), 1 ), $rated ) ) . '</strong></p>';
		for ( $star = 5; $star >= 1; $star-- ) {
			$count   = (int) ( $counts[ $star ] ?? 0 );
			$percent = (int) round( 100 * $count / $rated );
			/* translators: %d: stars. */
			$out .= '<a rel="nofollow" href="' . esc_url( add_query_arg( 'sg_rating', $star, $base ) . '#reviews' ) . '"><span>' . esc_html( sprintf( _n( '%d star', '%d stars', $star, 'shopglut' ), $star ) ) . '</span><i><b style="width:' . $percent . '%"></b></i><small>' . $count . '</small></a>';
		}
		foreach ( ShopGlut_Review_Form::averages( $product->get_id() ) as $name => $average ) {
			$out .= '<div class="sg-criterion-average"><span>' . esc_html( $name ) . '</span> <strong>' . esc_html( number_format_i18n( $average, 1 ) ) . '/5</strong></div>';
		}
		$out .= (string) apply_filters( 'shopglut_review_summary_extra', '', $product );
		$out .= '<p><a rel="nofollow" href="' . esc_url( add_query_arg( 'sg_photos', 1, $base ) . '#reviews' ) . '">' . esc_html__( 'Reviews with photos', 'shopglut' ) . '</a> · <a rel="nofollow" href="' . esc_url( $base . '#reviews' ) . '">' . esc_html__( 'All reviews', 'shopglut' ) . '</a></p></div>';
		return $total || $rated ? $out : '';
	}

	/** One vote per visitor on a review. */
	public function vote( $comment_id ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment || '1' !== (string) $comment->comment_approved || 'product' !== get_post_type( $comment->comment_post_ID ) || ! get_comment_meta( $comment_id, 'rating', true ) ) {
			return false;
		}
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$me     = substr( wp_hash( get_current_user_id() ? 'u' . get_current_user_id() : $ip ), 0, 16 );
		$voters = array_filter( (array) get_comment_meta( $comment_id, '_sg_voters', true ) );
		$count  = (int) get_comment_meta( $comment_id, '_sg_helpful', true );
		if ( ! in_array( $me, $voters, true ) ) {
			$voters[] = $me;
			update_comment_meta( $comment_id, '_sg_voters', array_slice( $voters, -500 ) );
			update_comment_meta( $comment_id, '_sg_helpful', ++$count );
		}
		return $count;
	}

	public function ajax_vote() {
		// No nonce: cached pages cannot carry one; a vote changes one counter, once per visitor.
		$count = $this->opt( 'votes', 1 ) ? $this->vote( isset( $_POST['review'] ) ? absint( $_POST['review'] ) : 0 ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		false === $count ? wp_send_json_error() : wp_send_json_success( $count );
	}

	public function enqueue() {
		if ( wp_style_is( 'sg-photo-reviews', 'enqueued' ) ) {
			return;
		}
		wp_enqueue_style( 'sg-photo-reviews', $this->url . 'assets/reviews.css', array(), SHOPGLUT_VERSION . '.' . filemtime( $this->dir . 'assets/reviews.css' ) );
		wp_enqueue_script( 'sg-photo-reviews', $this->url . 'assets/reviews.js', array(), SHOPGLUT_VERSION . '.' . filemtime( $this->dir . 'assets/reviews.js' ), true );
		if ( $this->display ) {
			wp_add_inline_style( 'sg-photo-reviews', $this->display->css() );
		}
		wp_localize_script( 'sg-photo-reviews', 'sgReviews', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'ajaxSubmit' => (bool) $this->opt( 'ajax_submit', 0 ), 'sending' => __( 'Sending…', 'shopglut' ), 'sent' => __( 'Thank you, your review was sent.', 'shopglut' ), 'failed' => __( 'The review could not be sent. Please try again.', 'shopglut' ), 'close' => __( 'Close', 'shopglut' ), 'prev' => __( 'Previous photo', 'shopglut' ), 'next' => __( 'Next photo', 'shopglut' ), 'maxSide' => $this->opt( 'resize', 1 ) ? 1600 : 0, 'heic' => __( 'HEIC photos cannot be used. Please choose a JPG, PNG or WebP photo.', 'shopglut' ), /* translators: %d: count. */ 'tooMany' => __( 'Please choose at most %d photos.', 'shopglut' ) ) );
	}

	/** Linked thumbnails that open in the photo viewer. */
	public function thumbs( $ids ) {
		$out = '';
		foreach ( $ids as $id ) {
			$full = wp_get_attachment_image_url( $id, 'large' );
			if ( ! $full ) {
				$html = 0 === strpos( (string) get_post_mime_type( $id ), 'video/' ) ? '<video class="sg-review-video" controls preload="metadata" style="max-width:240px;max-height:240px" src="' . esc_url( wp_get_attachment_url( $id ) ) . '"></video>' : '';
				$out .= (string) apply_filters( 'shopglut_review_file_html', $html, $id );
				continue;
			}
			if ( $full ) {
				$out .= '<a href="' . esc_url( $full ) . '" data-sg-photo target="_blank" rel="noopener">' . wp_get_attachment_image( $id, 'thumbnail', false, array( 'loading' => 'lazy' ) ) . '</a>';
			}
		}
		return $out;
	}

	public function show( $comment ) {
		$this->enqueue();
		$thumbs = $this->thumbs( array_filter( array_map( 'absint', (array) get_comment_meta( $comment->comment_ID, self::META, true ) ) ) );
		if ( $thumbs ) {
			echo '<div class="sg-review-photos">' . $thumbs . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- thumbs() escapes.
		}
		if ( $this->opt( 'votes', 1 ) && ! $comment->comment_parent ) {
			echo '<p><button type="button" class="sg-review-vote" data-review="' . (int) $comment->comment_ID . '">' . esc_html__( 'Helpful', 'shopglut' ) . ' <span>' . (int) get_comment_meta( $comment->comment_ID, '_sg_helpful', true ) . '</span></button></p>';
		}
		do_action( 'shopglut_review_after', $comment );
	}

	public function strip() {
		ob_start();
		$this->top();
		echo ShopGlut_Kit::wrap( 'photo-reviews', trim( ob_get_clean() ), 'sg-review-top' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- top() escapes.
	}

	private function top() {
		$product = wc_get_product( get_the_ID() );
		$this->enqueue();
		if ( $product && $this->opt( 'summary', 1 ) ) {
			echo $this->summary( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- summary() escapes.
		}
		if ( $product && $this->display && is_product() ) {
			echo $this->display->toolbar( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- toolbar() escapes.
		}
		if ( ! $this->opt( 'gallery', 1 ) ) {
			return;
		}
		$ids = array();
		foreach ( get_comments( array( 'post_id' => get_the_ID(), 'status' => 'approve', 'type' => 'review', 'meta_key' => self::META, 'number' => 30 ) ) as $c ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$ids = array_merge( $ids, array_map( 'absint', (array) get_comment_meta( $c->comment_ID, self::META, true ) ) );
		}
		$thumbs = $this->thumbs( array_slice( array_unique( array_filter( $ids ) ), 0, max( 1, (int) $this->opt( 'gallery_size', 12 ) ) ) );
		if ( $thumbs ) {
			echo '<div class="sg-review-photos sg-review-strip">' . $thumbs . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/** Three sample reviews with the summary above them, for the template's demo page. */
	public function demo() {
		$p = ShopGlut_Kit::sample( 1 );
		$this->enqueue();
		$pictures = '';
		foreach ( array( 1, 2, 4, 3 ) as $n ) {
			$pictures .= '<a href="#"><img src="' . esc_url( ShopGlut_Kit::sample_image( $n ) ) . '" alt=""></a>';
		}
		$top  = $this->opt( 'summary', 1 ) ? $this->summary( $p ) : '';
		$top .= $this->opt( 'gallery', 1 ) ? '<div class="sg-review-photos sg-review-strip">' . $pictures . '</div>' : '';
		$html = '<div id="reviews" class="woocommerce-Reviews"><div id="comments"><h2 class="woocommerce-Reviews-title">' . esc_html__( 'Reviews', 'shopglut' ) . '</h2>' . ShopGlut_Kit::wrap( 'photo-reviews', $top, 'sg-review-top' ) . '<ol class="commentlist">';
		$list = array(
			array( 'Sam P.', 5, __( 'Gives a warm, steady light. It feels solid and was well packed.', 'shopglut' ), 1 ),
			array( 'Alex R.', 4, __( 'Smaller than I thought, but it fits my desk well.', 'shopglut' ), 0 ),
			array( 'Robin K.', 5, __( 'Bought a second one for the hall.', 'shopglut' ), 2 ),
		);
		foreach ( $list as $one ) {
			$mark  = $this->opt( 'initials', 0 ) ? '<span class="avatar sg-initials" style="width:40px;height:40px;background:#64748b">' . esc_html( $one[0][0] ) . '</span>' : '';
			$html .= '<li class="review"><div class="comment_container">' . $mark . '<div class="comment-text"><div class="sg-stars" aria-hidden="true">' . str_repeat( '★', $one[1] ) . str_repeat( '☆', 5 - $one[1] ) . '</div>'
				. '<p class="meta"><strong class="woocommerce-review__author">' . esc_html( $one[0] ) . '</strong> ' . ( $this->opt( 'badge', 0 ) ? '<span class="sg-verified">✓ ' . esc_html__( 'Verified buyer', 'shopglut' ) . '</span>' : '' ) . '</p><div class="description"><p>' . esc_html( $one[2] ) . '</p></div>'
				. ( $one[3] ? '<div class="sg-review-photos"><a href="#"><img src="' . esc_url( ShopGlut_Kit::sample_image( $one[3] ) ) . '" alt=""></a></div>' : '' )
				. ( $this->opt( 'votes', 1 ) ? '<p><button type="button" class="sg-review-vote">' . esc_html__( 'Helpful', 'shopglut' ) . ' <span>3</span></button></p>' : '' ) . '</div></div></li>';
		}
		return '<div class="woocommerce">' . $html . '</ol></div></div></div>';
	}

	/**
	 * WooCommerce's reviews template has no action above the list, so the summary and photos are put
	 * into the output of the reviews tab, at the top of #comments.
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
				do_action( 'shopglut_reviews_top' );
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
		if ( ! ShopGlut_Slots::held( 'photo-reviews' ) ) {
			$this->strip();
		}
	}

	public function design_slots() {
		return array( 'reviews' => array( $this, 'strip' ) );
	}

	/**
	 * Shortcode [shopglut_review_photos id=""]: the same output as on the product page, anywhere.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		return $this->shortcode_for_product( $atts, array( $this, 'strip' ) );
	}
}

return 'ShopGlut_Module_Photo_Reviews';
