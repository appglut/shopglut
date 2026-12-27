<?php
/**
 * What shoppers search for: words and counts only, nothing about who searched.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Search_Report class.
 */
class ShopGlut_Search_Report {

	// The name Pro used before the report became free, so earlier counts are kept.
	const LOG = 'shopglut_pro_search_log';

	/** Count a search. A word typed letter by letter replaces the shorter start counted a moment before. */
	public static function log( $term, $found ) {
		$term = mb_substr( mb_strtolower( $term ), 0, 60 );
		$log  = (array) get_option( self::LOG, array() );
		foreach ( $log as $old => $row ) {
			$old = (string) $old;
			if ( $old !== $term && 1 === (int) $row['count'] && time() - $row['last'] < 10 && 0 === strpos( $term, $old ) ) {
				unset( $log[ $old ] );
			}
		}
		$row = $log[ $term ] ?? array( 'count' => 0, 'found' => 0 );
		++$row['count'];
		$row['found'] = (int) $found;
		$row['last']  = time();
		$log[ $term ] = $row;
		if ( count( $log ) > 500 ) {
			uasort( $log, static function ( $a, $b ) { return $b['last'] <=> $a['last']; } );
			$log = array_slice( $log, 0, 400, true );
		}
		update_option( self::LOG, $log, false );
	}

	/** A CSV cell that a spreadsheet will not run as a formula. */
	public static function cell( $text ) {
		return preg_match( '/^[=+\-@\t\r]/', (string) $text ) ? "'" . $text : (string) $text;
	}

	public static function export() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'sg_search_report' ) ) {
			wp_die( '', 403 );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=searches.csv' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'search', 'times', 'results', 'last' ), ',', '"', '' );
		foreach ( (array) get_option( self::LOG, array() ) as $term => $row ) {
			fputcsv( $out, array( self::cell( $term ), (int) $row['count'], (int) $row['found'], gmdate( 'Y-m-d H:i', (int) $row['last'] ) ), ',', '"', '' );
		}
		exit;
	}

	/**
	 * The report screen.
	 *
	 * @param ShopGlut_Search_Engine $engine   Engine.
	 * @param bool                   $counting Whether searches are being counted.
	 * @return void
	 */
	public static function page( $engine, $counting ) {
		$manage = current_user_can( 'manage_woocommerce' );
		$notice = '';
		if ( isset( $_POST['sg_do'] ) && $manage && check_admin_referer( 'sg_search_report' ) ) {
			if ( 'clear' === $_POST['sg_do'] ) {
				delete_option( self::LOG );
				$notice = __( 'The report was cleared.', 'shopglut' );
			} elseif ( 'index' === $_POST['sg_do'] ) {
				ShopGlut_Search_Engine::reset();
				$engine->build_batch();
				$notice = $engine->state()['done'] ? __( 'The search index was rebuilt.', 'shopglut' ) : __( 'The search index is being rebuilt in the background.', 'shopglut' );
			}
		}

		$log = array_filter( (array) get_option( self::LOG, array() ), 'is_array' );
		uasort( $log, static function ( $a, $b ) { return array( $b['count'], $b['last'] ) <=> array( $a['count'], $a['last'] ); } );
		$missed   = array_filter( $log, static function ( $r ) { return ! $r['found']; } );
		$total    = array_sum( array_column( $log, 'count' ) );
		$lost     = array_sum( array_column( $missed, 'count' ) );
		$settings = ShopGlut_Admin::url( ShopGlut_Admin::module_slug( 'ajax-search' ), array( 'tab' => 'settings' ) );

		ShopGlut_Screen::open(
			__( 'What shoppers search for', 'shopglut' ),
			__( 'Words and counts only, nothing about who searched. Searches by shop managers are not counted.', 'shopglut' ),
			$log && $manage ? ShopGlut_Screen::button( wp_nonce_url( admin_url( 'admin-post.php?action=sg_search_csv' ), 'sg_search_report' ), __( 'Download CSV', 'shopglut' ), true ) : ''
		);
		if ( $notice ) {
			ShopGlut_Screen::note( $notice );
		}
		if ( ! $log ) {
			echo '<section class="sg-ui-card sg-ui-empty"><div class="sg-ui-card-body"><span class="dashicons dashicons-search" aria-hidden="true"></span>';
			if ( $counting ) {
				echo '<h2>' . esc_html__( 'No searches yet', 'shopglut' ) . '</h2><p>' . esc_html__( 'Words appear here as soon as shoppers use the search box. To try it yourself, search in a private window: your own searches as a shop manager are not counted.', 'shopglut' ) . '</p>';
			} else {
				echo '<h2>' . esc_html__( 'Counting is off', 'shopglut' ) . '</h2><p>' . esc_html__( 'Turn on "Count searches for the report" in Settings, under "Leave out, and reports", to see what shoppers look for and what they do not find.', 'shopglut' ) . '</p>';
				echo $manage ? ShopGlut_Screen::button( $settings, __( 'Open Settings', 'shopglut' ), true ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
			}
			echo '</div></section>';
			self::index_card( $engine, $manage );
			ShopGlut_Screen::close();
			return;
		}
		if ( ! $counting ) {
			ShopGlut_Screen::note( __( 'Counting is off, so new searches are not added to this report.', 'shopglut' ), 'info', $manage ? '<a href="' . esc_url( $settings ) . '">' . esc_html__( 'Turn it on in Settings', 'shopglut' ) . '</a>' : '' );
		}

		$share = $total ? 100 * $lost / $total : 0;
		ShopGlut_Screen::stats(
			array(
				array( __( 'Searches', 'shopglut' ), number_format_i18n( $total ) ),
				array( __( 'Different words', 'shopglut' ), number_format_i18n( count( $log ) ) ),
				/* translators: %s: number of searches */
				array( __( 'Found nothing', 'shopglut' ), ( $share > 0 && $share < 1 ? '&lt;1' : number_format_i18n( $share ) ) . '%', sprintf( _n( '%s search', '%s searches', $lost, 'shopglut' ), number_format_i18n( $lost ) ) ),
				array( __( 'Last search', 'shopglut' ), self::ago( max( array_column( $log, 'last' ) ) ) ),
			)
		);

		ShopGlut_Screen::card( __( 'Most searched', 'shopglut' ), __( 'The live box searches while people type, so some entries may be unfinished words.', 'shopglut' ), 'is-half' );
		ShopGlut_Screen::table( array( __( 'Search', 'shopglut' ), __( 'Times', 'shopglut' ), __( 'Results', 'shopglut' ), __( 'Last', 'shopglut' ) ), self::cells( $log, 40, true ), '', array( 1, 2, 3 ), 1 );
		if ( count( $log ) > 40 ) {
			/* translators: 1: rows shown, 2: all rows */
			echo '<p class="description" style="margin-top:14px">' . esc_html( sprintf( __( 'Showing %1$s of %2$s. The CSV file has them all.', 'shopglut' ), 40, number_format_i18n( count( $log ) ) ) ) . '</p>';
		}
		ShopGlut_Screen::end_card();
		echo '<div class="sg-ui-body is-half" style="grid-template-columns:minmax(0,1fr)">';
		ShopGlut_Screen::card( __( 'Found nothing', 'shopglut' ), __( 'Shoppers wanted these and left without a result. Add the word to a product, or as a synonym in Settings.', 'shopglut' ) );
		ShopGlut_Screen::table( array( __( 'Search', 'shopglut' ), __( 'Times', 'shopglut' ), __( 'Last', 'shopglut' ) ), self::cells( $missed, 15, false ), __( 'Every counted search found at least one result.', 'shopglut' ), array( 1, 2 ) );
		self::index_card( $engine, $manage );
		ShopGlut_Screen::end_card();
		echo '</div>';

		if ( $manage ) {
			ShopGlut_Screen::card( __( 'Start again', 'shopglut' ), __( 'Empty the report. The counts cannot be brought back.', 'shopglut' ) );
			echo '<form method="post">';
			wp_nonce_field( 'sg_search_report' );
			echo '<button class="button is-danger" name="sg_do" value="clear" onclick="return confirm(this.dataset.ask)" data-ask="' . esc_attr__( 'Clear all counted searches? This cannot be undone.', 'shopglut' ) . '">' . esc_html__( 'Clear the report', 'shopglut' ) . '</button></form>';
		}
		ShopGlut_Screen::close();
	}

	private static function ago( $time ) {
		/* translators: %s: length of time, for example "2 hours" */
		return sprintf( __( '%s ago', 'shopglut' ), human_time_diff( (int) $time ) );
	}

	/** Log rows as table cells. */
	private static function cells( $rows, $limit, $results ) {
		$out = array();
		foreach ( array_slice( $rows, 0, $limit, true ) as $term => $row ) {
			$cells = array( esc_html( (string) $term ), (int) $row['count'] );
			if ( $results ) {
				$cells[] = $row['found'] ? (int) $row['found'] : '<span class="sg-ui-tag is-bad">' . esc_html__( 'None', 'shopglut' ) . '</span>';
			}
			$cells[] = esc_html( self::ago( $row['last'] ) );
			$out[]   = $cells;
		}
		return $out;
	}

	/** State of the search index, and its rebuild button. */
	private static function index_card( $engine, $manage ) {
		$done = $engine->state()['done'];
		ShopGlut_Screen::card( __( 'Search index', 'shopglut' ), __( 'It follows product changes by itself. Rebuild it only if results look wrong.', 'shopglut' ) );
		echo '<p><span class="sg-ui-tag' . ( $done ? ' is-good' : '' ) . '">' . esc_html( $done ? __( 'Up to date', 'shopglut' ) : __( 'Being built in the background', 'shopglut' ) ) . '</span></p>';
		if ( $manage ) {
			echo '<form method="post">';
			wp_nonce_field( 'sg_search_report' );
			echo '<button class="button" name="sg_do" value="index">' . esc_html__( 'Rebuild the index', 'shopglut' ) . '</button></form>';
		}
	}
}
