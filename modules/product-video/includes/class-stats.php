<?php
/**
 * Product Video reports and the "Product videos" screen: every video in one list, views and plays per day.
 * Counts only: no cookie, no address and no user is stored.
 *
 * @package ShopGlut
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; its name is built from the prefix.

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Video_Stats class.
 */
class ShopGlut_Product_Video_Stats {

	const DB = '1';

	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'wp_ajax_sg_video_stat', array( $this, 'record' ) );
		add_action( 'wp_ajax_nopriv_sg_video_stat', array( $this, 'record' ) );
		add_filter( 'shopglut_video_script', array( $this, 'script' ) );
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'sg_video_stats';
	}

	private static function install() {
		global $wpdb;
		if ( self::DB === get_option( 'sg_video_stats_db' ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( 'CREATE TABLE ' . self::table() . ' (
  day date NOT NULL,
  post_id bigint(20) unsigned NOT NULL,
  video char(12) NOT NULL,
  views int(10) unsigned NOT NULL DEFAULT 0,
  plays int(10) unsigned NOT NULL DEFAULT 0,
  seconds int(10) unsigned NOT NULL DEFAULT 0,
  completes int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (day,post_id,video)
) ' . $wpdb->get_charset_collate() . ';' );
		update_option( 'sg_video_stats_db', self::DB );
	}

	/** Days of history kept. */
	public static function days() {
		return max( 1, (int) apply_filters( 'shopglut_video_stats_days', 14 ) );
	}

	public function script( $data ) {
		// People who edit the shop are left out, so their previews do not fill the report.
		if ( $this->module->opt( 'stats', 0 ) && ! current_user_can( 'edit_posts' ) ) {
			$data['stats'] = admin_url( 'admin-ajax.php' );
			$data['post']  = is_singular() ? (int) get_queried_object_id() : 0;
		}
		return $data;
	}

	/** One count from a visitor. Public by design (cached pages cannot carry a nonce); it only adds one. */
	public function record() {
		global $wpdb;
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$kind  = isset( $_POST['kind'] ) ? sanitize_key( $_POST['kind'] ) : '';
		$video = isset( $_POST['video'] ) ? sanitize_key( $_POST['video'] ) : '';
		$post  = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0;
		$add   = array( 'view' => 'views', 'play' => 'plays', 'time' => 'seconds', 'complete' => 'completes' );
		if ( ! $this->module->opt( 'stats', 0 ) || ! isset( $add[ $kind ] ) || ! preg_match( '/^[0-9a-f]{12}$/', $video ) || 'publish' !== get_post_status( $post ) ) {
			wp_die( '', '', array( 'response' => 204 ) );
		}
		$by = 'time' === $kind ? min( 3600, absint( $_POST['seconds'] ?? 0 ) ) : 1;
		// phpcs:enable
		if ( in_array( $kind, array( 'time', 'complete' ), true ) && ! apply_filters( 'shopglut_video_watch_time', false ) ) {
			wp_die( '', '', array( 'response' => 204 ) );
		}
		self::install();
		$column = $add[ $kind ];
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (day,post_id,video,%i) VALUES (%s,%d,%s,%d) ON DUPLICATE KEY UPDATE %i = %i + VALUES(%i)', self::table(), $column, current_time( 'Y-m-d' ), $post, $video, $by, $column, $column, $column ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A counter in our own table.
		if ( ! get_transient( 'sg_video_stats_clean' ) ) {
			set_transient( 'sg_video_stats_clean', 1, DAY_IN_SECONDS );
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE day < %s', self::table(), wp_date( 'Y-m-d', time() - self::days() * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		/** One count was stored. */
		do_action( 'shopglut_video_counted', $kind, $post, $video );
		wp_die( '', '', array( 'response' => 204 ) );
	}

	/** Totals per product and video. */
	public static function report() {
		global $wpdb;
		self::install();
		return $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, video, SUM(views) views, SUM(plays) plays, SUM(seconds) seconds, SUM(completes) completes FROM %i WHERE day >= %s GROUP BY post_id, video ORDER BY plays DESC, views DESC LIMIT 500', self::table(), wp_date( 'Y-m-d', time() - self::days() * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- An admin report from our own table.
	}

	public function menu() {
		ShopGlut_Admin::add_page( 'product-video', __( 'Product videos', 'shopglut' ), 'manage_woocommerce', 'sg-videos', array( $this, 'page' ), 'videos' );
		// Opened from the Settings.
		ShopGlut_Admin::hide_tab( 'product-video', 'videos' );
	}

	/** Parts of the "Product videos" screen: name => title. */
	private static function parts() {
		return (array) apply_filters( 'shopglut_video_admin_tabs', array( 'videos' => __( 'All videos', 'shopglut' ), 'reports' => __( 'Views and plays', 'shopglut' ), 'maker' => __( 'Make a video', 'shopglut' ) ) );
	}

	/** Buttons in the Settings that open them. */
	public static function panel() {
		echo '<p>' . esc_html__( 'Add videos to products, make one from product pictures, or see what is played:', 'shopglut' ) . '</p><p style="display:flex;flex-wrap:wrap;gap:8px">';
		foreach ( self::parts() as $key => $label ) {
			echo '<a class="agf-btn agf-btn-secondary" href="' . esc_url( ShopGlut_Admin::tab_url( 'product-video', 'videos', array( 'view' => $key ) ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</p>';
	}

	public function page() {
		$tabs = self::parts();
		$tab  = isset( $_GET['view'] ) ? sanitize_key( $_GET['view'] ) : 'videos'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'videos';
		ShopGlut_Screen::open( __( 'Product videos', 'shopglut' ) );
		echo '<nav class="sg-ui-parts" aria-label="' . esc_attr__( 'Product videos', 'shopglut' ) . '">';
		foreach ( $tabs as $key => $label ) {
			echo '<a' . ( $key === $tab ? ' aria-current="page"' : '' ) . ' href="' . esc_url( ShopGlut_Admin::tab_url( 'product-video', 'videos', array( 'view' => $key ) ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		if ( 'reports' === $tab ) {
			$this->reports();
		} elseif ( 'videos' === $tab ) {
			$this->listing();
		} else {
			do_action( 'shopglut_video_admin_tab_' . $tab );
		}
		ShopGlut_Screen::close();
	}

	private function listing() {
		$paged = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$query = new WP_Query(
			array(
				'post_type'      => 'any',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 30,
				'paged'          => $paged,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'OR',
					array( 'key' => '_sg_videos', 'value' => 'url', 'compare' => 'LIKE' ),
					array( 'key' => ShopGlut_Module_Product_Video::META, 'value' => '', 'compare' => '!=' ),
					array( 'key' => ShopGlut_Product_Video_Extras::POST_META, 'compare' => 'EXISTS' ),
				),
			)
		);
		$rows = array();
		foreach ( $query->posts as $post ) {
			$urls = array();
			if ( 'product' === $post->post_type && ( $product = wc_get_product( $post->ID ) ) ) {
				$urls = wp_list_pluck( ShopGlut_Module_Product_Video::videos( $product ), 'url' );
			} else {
				foreach ( array( ShopGlut_Module_Product_Video::META, ShopGlut_Product_Video_Extras::POST_META ) as $key ) {
					$urls[] = (string) get_post_meta( $post->ID, $key, true );
				}
			}
			// A variation is edited from its parent.
			$edit = 'product_variation' === $post->post_type ? $post->post_parent : $post->ID;
			$url  = (string) get_edit_post_link( $edit, 'raw' );
			$rows[] = array( '<a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $post ) ) . '</a>', implode( '<br>', array_map( 'esc_html', array_filter( $urls ) ) ) );
		}
		ShopGlut_Screen::card( __( 'Everything with a video', 'shopglut' ) );
		ShopGlut_Screen::table( array( __( 'Entry', 'shopglut' ), __( 'Videos', 'shopglut' ) ), $rows, __( 'No videos yet.', 'shopglut' ) );
		$links = (string) paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => max( 1, $query->max_num_pages ) ) );
		echo $links ? '<div class="sg-ui-pages">' . wp_kses_post( $links ) . '</div>' : '';
	}

	private function reports() {
		if ( ! $this->module->opt( 'stats', 0 ) ) {
			ShopGlut_Screen::note( __( 'Counting is off. Switch it on in the Product Video settings.', 'shopglut' ), 'info', '<a href="' . esc_url( ShopGlut_Admin::tab_url( 'product-video', 'settings' ) ) . '">' . esc_html__( 'Open Settings', 'shopglut' ) . '</a>' );
		}
		/* translators: %d: days. */
		ShopGlut_Screen::card( __( 'Views and plays', 'shopglut' ), sprintf( __( 'Last %d days. A view is a player seen on screen; a play is a visitor starting it.', 'shopglut' ), self::days() ) );
		$columns = (array) apply_filters( 'shopglut_video_report_columns', array( 'views' => __( 'Views', 'shopglut' ), 'plays' => __( 'Plays', 'shopglut' ) ) );
		do_action( 'shopglut_video_report_tools' );
		$rows = array();
		foreach ( self::report() as $row ) {
			$cells = array( esc_html( get_the_title( (int) $row['post_id'] ) ), esc_html( self::address( (int) $row['post_id'], $row['video'] ) ) );
			foreach ( array_keys( $columns ) as $key ) {
				$cells[] = (int) $row[ $key ];
			}
			$rows[] = $cells;
		}
		ShopGlut_Screen::table( array_merge( array( __( 'Entry', 'shopglut' ), __( 'Video', 'shopglut' ) ), array_values( $columns ) ), $rows, __( 'Nothing counted yet.', 'shopglut' ), range( 2, count( $columns ) + 1 ) );
	}

	/** The video address a report key stands for. */
	public static function address( $post_id, $key ) {
		$urls    = array( (string) get_post_meta( $post_id, ShopGlut_Product_Video_Extras::POST_META, true ) );
		$product = wc_get_product( $post_id );
		if ( $product ) {
			$urls = array_merge( $urls, wp_list_pluck( ShopGlut_Module_Product_Video::videos( $product ), 'url' ) );
		}
		foreach ( $urls as $url ) {
			if ( $url && substr( md5( $url ), 0, 12 ) === $key ) {
				return $url;
			}
		}
		return $key;
	}
}
