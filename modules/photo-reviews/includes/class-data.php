<?php
/**
 * Review data: CSV export and import, and a report of reviews, requests and referrals.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Review_Data class.
 */
class ShopGlut_Review_Data {

	const STATS = 'shopglut_review_stats';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 99 );
		add_action( 'admin_post_sg_reviews_export', array( $this, 'export' ) );
		add_action( 'admin_post_sg_reviews_import', array( $this, 'handle_import' ) );
		add_action( 'woocommerce_review_after_comment_text', array( $this, 'imported_note' ), 8 );
		add_action( 'shopglut_review_reminder_sent', array( $this, 'count_sent' ) );
		add_action( 'shopglut_review_form_viewed', array( $this, 'count_view' ) );
	}

	public function imported_note( $comment ) {
		if ( get_comment_meta( $comment->comment_ID, '_sg_imported', true ) ) {
			echo '<p><small>' . esc_html__( 'Imported from another review system.', 'shopglut' ) . '</small></p>';
		}
	}

	public static function rows() {
		$rows = array( array( 'date', 'product_id', 'product', 'rating', 'author', 'review', 'photos', 'title', 'email' ) );
		foreach ( get_comments( array( 'type' => 'review', 'status' => 'approve', 'number' => 10000 ) ) as $c ) {
			$photos = array_filter( array_map( 'wp_get_attachment_url', array_filter( array_map( 'absint', (array) get_comment_meta( $c->comment_ID, ShopGlut_Module_Photo_Reviews::META, true ) ) ) ) );
			$rows[] = array_map(
				static function ( $cell ) {
					// A cell must not run as a formula in a spreadsheet.
					return preg_match( '/^[=+\-@\t\r]/', (string) $cell ) ? "'" . $cell : (string) $cell;
				},
				array( $c->comment_date, $c->comment_post_ID, get_the_title( $c->comment_post_ID ), get_comment_meta( $c->comment_ID, 'rating', true ), $c->comment_author, $c->comment_content, implode( ' ', $photos ), get_comment_meta( $c->comment_ID, '_sg_title', true ), $c->comment_author_email )
			);
		}
		return $rows;
	}

	public function export() {
		check_admin_referer( 'sg_reviews_export' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=reviews.csv' );
		$out = fopen( 'php://output', 'w' );
		foreach ( self::rows() as $row ) {
			fputcsv( $out, $row, ',', '"', '' );
		}
		exit;
	}

	/**
	 * Import reviews from rows with a header: product_id or sku, rating, author, email, review, date, title, photos.
	 * Imported reviews say so, are never marked as verified and wait for approval.
	 *
	 * @param array $rows   Rows, header first.
	 * @param bool  $photos Download the photo addresses.
	 * @return array added, skipped.
	 */
	public function import( $rows, $photos = false ) {
		$head    = array_map(
			static function ( $h ) {
				return strtolower( trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $h ) ) );
			},
			(array) array_shift( $rows )
		);
		$added   = array();
		$skipped = 0;
		foreach ( array_slice( $rows, 0, 2000 ) as $row ) {
			$row    = array_combine( $head, array_pad( array_slice( (array) $row, 0, count( $head ) ), count( $head ), '' ) );
			$row    = (array) apply_filters( 'shopglut_review_import_row', $row );
			$id     = absint( $row['product_id'] ?? 0 );
			$id     = $id ? $id : ( ! empty( $row['sku'] ) ? (int) wc_get_product_id_by_sku( trim( $row['sku'] ) ) : 0 );
			$rating = (int) ( $row['rating'] ?? 0 );
			$text   = sanitize_textarea_field( (string) ( $row['review'] ?? '' ) );
			$author = sanitize_text_field( (string) ( $row['author'] ?? '' ) );
			$time   = strtotime( (string) ( $row['date'] ?? '' ) );
			if ( 'product' !== get_post_type( $id ) || $rating < 1 || $rating > 5 || '' === $author || '' === $text
				|| get_comments( array( 'post_id' => $id, 'search' => mb_substr( $text, 0, 60 ), 'count' => true, 'status' => 'all', 'meta_key' => '_sg_imported' ) ) ) { // phpcs:ignore WordPress.DB.SlowDBQuery
				++$skipped;
				continue;
			}
			$comment = wp_insert_comment(
				wp_slash(
					array(
						'comment_post_ID'      => $id,
						'comment_author'       => $author,
						'comment_author_email' => sanitize_email( (string) ( $row['email'] ?? '' ) ),
						'comment_content'      => $text,
						'comment_type'         => 'review',
						'comment_approved'     => 0,
						'comment_date'         => $time ? wp_date( 'Y-m-d H:i:s', $time ) : current_time( 'mysql' ),
						'comment_date_gmt'     => $time ? gmdate( 'Y-m-d H:i:s', $time ) : current_time( 'mysql', 1 ),
					)
				)
			);
			if ( ! $comment ) {
				++$skipped;
				continue;
			}
			update_comment_meta( $comment, 'rating', $rating );
			update_comment_meta( $comment, 'verified', 0 );
			update_comment_meta( $comment, '_sg_imported', 1 );
			if ( ! empty( $row['title'] ) ) {
				update_comment_meta( $comment, '_sg_title', wp_slash( sanitize_text_field( $row['title'] ) ) );
			}
			if ( $photos && ! empty( $row['photos'] ) ) {
				$this->import_photos( $comment, $id, $row['photos'] );
			}
			$added[] = (int) $comment;
		}
		return array( 'added' => $added, 'skipped' => $skipped );
	}

	private function import_photos( $comment, $product_id, $list ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$ids = array();
		foreach ( array_slice( preg_split( '/[\s,;|]+/', trim( $list ) ), 0, 5 ) as $url ) {
			if ( wp_http_validate_url( $url ) ) {
				$id = media_sideload_image( $url, $product_id, null, 'id' );
				if ( ! is_wp_error( $id ) ) {
					$ids[] = (int) $id;
					update_post_meta( $id, '_sg_review_upload', (int) $comment );
				}
			}
		}
		if ( $ids ) {
			update_comment_meta( $comment, ShopGlut_Module_Photo_Reviews::META, $ids );
		}
	}

	public function handle_import() {
		check_admin_referer( 'sg_reviews_import' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
		$file = isset( $_FILES['csv']['tmp_name'] ) ? sanitize_text_field( $_FILES['csv']['tmp_name'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $file || ! is_uploaded_file( $file ) ) {
			wp_die( esc_html__( 'Choose a CSV file.', 'shopglut' ), '', array( 'back_link' => true ) );
		}
		$rows   = array();
		$handle = fopen( $file, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		while ( false !== ( $row = fgetcsv( $handle, 0, ',', '"', '' ) ) && count( $rows ) <= 2000 ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$rows[] = $row;
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$done = $this->import( $rows, ! empty( $_POST['photos'] ) );
		wp_safe_redirect( add_query_arg( array( 'sg_added' => count( $done['added'] ), 'sg_skipped' => $done['skipped'] ), admin_url( 'admin.php?page=sg-reviews-report' ) ) );
		exit;
	}

	/** Add one to this month's count of something. */
	public static function bump( $key ) {
		$stats = (array) get_option( self::STATS, array() );
		$month = gmdate( 'Y-m' );
		$stats[ $month ][ $key ] = 1 + (int) ( $stats[ $month ][ $key ] ?? 0 );
		update_option( self::STATS, array_slice( $stats, -24, null, true ), false );
	}

	public function count_sent() {
		self::bump( 'sent' );
	}

	public function count_view() {
		self::bump( 'views' );
	}

	/** Totals over the shop's published reviews. */
	public static function report() {
		$out = array( 'reviews' => 0, 'average' => 0, 'with_photos' => 0, 'verified' => 0, 'rewarded' => 0, 'stars' => array( 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 ) );
		$sum = 0;
		foreach ( get_comments( array( 'type' => 'review', 'status' => 'approve', 'post_type' => 'product', 'number' => 20000 ) ) as $c ) {
			$rating = (int) get_comment_meta( $c->comment_ID, 'rating', true );
			if ( $rating < 1 || $rating > 5 ) {
				continue;
			}
			++$out['reviews'];
			++$out['stars'][ $rating ];
			$sum                += $rating;
			$out['with_photos'] += get_comment_meta( $c->comment_ID, ShopGlut_Module_Photo_Reviews::META, true ) ? 1 : 0;
			$out['verified']    += get_comment_meta( $c->comment_ID, 'verified', true ) ? 1 : 0;
			$out['rewarded']    += get_comment_meta( $c->comment_ID, '_sg_reward', true ) ? 1 : 0;
		}
		$out['average'] = $out['reviews'] ? round( $sum / $out['reviews'], 2 ) : 0;
		return $out;
	}

	public function menu() {
		ShopGlut_Admin::add_page( 'photo-reviews', __( 'Review reports', 'shopglut' ), 'manage_woocommerce', 'sg-reviews-report', array( $this, 'screen' ) );
	}

	public function screen() {
		echo '<div class="wrap"><h1>' . esc_html__( 'Review reports', 'shopglut' ) . '</h1>';
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['sg_added'] ) ) {
			/* translators: 1: added, 2: skipped. */
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Imported %1$d reviews, skipped %2$d. They wait for your approval under Comments.', 'shopglut' ), absint( $_GET['sg_added'] ), isset( $_GET['sg_skipped'] ) ? absint( $_GET['sg_skipped'] ) : 0 ) ) . '</p></div>';
		}
		// phpcs:enable
		$report = self::report();
		$labels = array( 'reviews' => __( 'Published reviews', 'shopglut' ), 'average' => __( 'Average rating', 'shopglut' ), 'with_photos' => __( 'With photos or video', 'shopglut' ), 'verified' => __( 'From verified buyers', 'shopglut' ), 'rewarded' => __( 'Rewarded with a coupon', 'shopglut' ) );
		echo '<table class="widefat striped" style="max-width:420px"><tbody>';
		foreach ( $labels as $key => $label ) {
			echo '<tr><td>' . esc_html( $label ) . '</td><td>' . esc_html( $report[ $key ] ) . '</td></tr>';
		}
		echo '</tbody></table><h2>' . esc_html__( 'Ratings', 'shopglut' ) . '</h2><table class="widefat" style="max-width:420px"><tbody>';
		foreach ( $report['stars'] as $star => $n ) {
			$percent = $report['reviews'] ? round( 100 * $n / $report['reviews'] ) : 0;
			/* translators: %d: stars. */
			echo '<tr><td style="width:80px">' . esc_html( sprintf( __( '%d stars', 'shopglut' ), $star ) ) . '</td><td><span style="display:block;height:10px;background:#f59e0b;width:' . (int) $percent . '%"></span></td><td style="width:50px">' . (int) $n . '</td></tr>';
		}
		echo '</tbody></table><h2>' . esc_html__( 'Requests', 'shopglut' ) . '</h2><table class="widefat striped" style="max-width:520px"><thead><tr><th>' . esc_html__( 'Month', 'shopglut' ) . '</th><th>' . esc_html__( 'Emails sent', 'shopglut' ) . '</th><th>' . esc_html__( 'Emails opened', 'shopglut' ) . '</th><th>' . esc_html__( 'Review page views', 'shopglut' ) . '</th><th>' . esc_html__( 'Referred orders', 'shopglut' ) . '</th></tr></thead><tbody>';
		foreach ( array_reverse( (array) get_option( self::STATS, array() ), true ) as $month => $row ) {
			echo '<tr><td>' . esc_html( $month ) . '</td><td>' . (int) ( $row['sent'] ?? 0 ) . '</td><td>' . (int) ( $row['opened'] ?? 0 ) . '</td><td>' . (int) ( $row['views'] ?? 0 ) . '</td><td>' . (int) ( $row['referred'] ?? 0 ) . '</td></tr>';
		}
		echo '</tbody></table><h2>' . esc_html__( 'Export your reviews', 'shopglut' ) . '</h2><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sg_reviews_export' ), 'sg_reviews_export' ) ) . '">' . esc_html__( 'Download CSV', 'shopglut' ) . '</a></p>';
		echo '<h2>' . esc_html__( 'Import your reviews (CSV)', 'shopglut' ) . '</h2><p>' . esc_html__( 'Columns: product_id or sku, rating, author, email, review, date, title, photos (addresses separated by spaces). Import only reviews your own customers wrote. They are labelled as imported.', 'shopglut' ) . '</p><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sg_reviews_import">';
		wp_nonce_field( 'sg_reviews_import' );
		echo '<input type="file" name="csv" accept=".csv" required> <label><input type="checkbox" name="photos" value="1"> ' . esc_html__( 'Download the photos', 'shopglut' ) . '</label> <button class="button button-primary">' . esc_html__( 'Import', 'shopglut' ) . '</button></form></div>';
	}
}
