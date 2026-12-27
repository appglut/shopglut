<?php
/**
 * Building blocks of the module screens (lists, reports, tools), so that they all look the same.
 *
 * Usage: open(), then card() for each section, then close(). A card ends where the next one starts.
 * Text given to these methods is escaped here, except where a parameter says HTML.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Screen class.
 */
class ShopGlut_Screen {

	/** @var bool A card is open. */
	private static $card = false;

	/**
	 * Start a screen.
	 *
	 * @param string $title   Heading.
	 * @param string $text    Line under it.
	 * @param string $actions HTML of the buttons at the side.
	 */
	public static function open( $title, $text = '', $actions = '' ) {
		self::$card = false;
		echo '<div class="wrap"><div class="sg-ui"><header class="sg-ui-head"><div><h1>' . esc_html( $title ) . '</h1>' . ( $text ? '<p>' . esc_html( $text ) . '</p>' : '' ) . '</div>';
		echo $actions ? '<div class="sg-ui-actions">' . $actions . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML by contract.
		// WordPress moves notices to this mark instead of into the heading.
		echo '</header><hr class="wp-header-end"><div class="sg-ui-body">';
	}

	/** End a screen. */
	public static function close() {
		self::end_card();
		echo '</div></div></div>';
	}

	/**
	 * Start a card.
	 *
	 * @param string $title Heading, may be empty.
	 * @param string $text  Line under it.
	 * @param string $class is-half: two cards beside each other.
	 */
	public static function card( $title = '', $text = '', $class = '' ) {
		self::end_card();
		self::$card = true;
		echo '<section class="sg-ui-card' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">';
		if ( $title || $text ) {
			echo '<div class="sg-ui-card-head">' . ( $title ? '<h2>' . esc_html( $title ) . '</h2>' : '' ) . ( $text ? '<p>' . esc_html( $text ) . '</p>' : '' ) . '</div>';
		}
		echo '<div class="sg-ui-card-body">';
	}

	/** End the open card, if any. */
	public static function end_card() {
		if ( self::$card ) {
			self::$card = false;
			echo '</div></section>';
		}
	}

	/**
	 * A message.
	 *
	 * @param string $text Text.
	 * @param string $type ok | info | error.
	 * @param string $link HTML of a link after the text.
	 */
	public static function note( $text, $type = 'ok', $link = '' ) {
		echo '<p class="sg-ui-note is-' . esc_attr( $type ) . '" role="' . ( 'error' === $type ? 'alert' : 'status' ) . '">' . esc_html( $text ) . ( $link ? ' ' . $link : '' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML by contract.
	}

	/**
	 * Row of figures.
	 *
	 * @param array[] $cells Each: label, value (HTML, for prices), small text.
	 */
	public static function stats( $cells ) {
		self::end_card();
		echo '<dl class="sg-ui-stats">';
		foreach ( $cells as $cell ) {
			echo '<div><dt>' . esc_html( $cell[0] ) . '</dt><dd>' . wp_kses_post( (string) $cell[1] ) . ( empty( $cell[2] ) ? '' : ' <small>' . esc_html( $cell[2] ) . '</small>' ) . '</dd></div>';
		}
		echo '</dl>';
	}

	/**
	 * A table that fills its card.
	 *
	 * @param string[] $head  Column titles.
	 * @param array[]  $rows  Cells as HTML, escaped by the caller.
	 * @param string   $empty Shown when there are no rows.
	 * @param int[]    $nums  Columns with numbers, from 0.
	 * @param int      $bar   A number column drawn as a bar under the first cell, or -1.
	 */
	public static function table( $head, $rows, $empty = '', $nums = array(), $bar = -1 ) {
		if ( ! $rows ) {
			echo '<p class="sg-ui-nothing">' . esc_html( $empty ? $empty : __( 'Nothing yet.', 'shopglut' ) ) . '</p>';
			return;
		}
		$top = $bar < 0 ? 0 : max( 1, max( array_map( static function ( $row ) use ( $bar ) {
			return (float) $row[ $bar ];
		}, $rows ) ) );
		echo '<div class="sg-ui-scroll"><table class="sg-ui-table"><thead><tr>';
		foreach ( $head as $i => $label ) {
			echo '<th scope="col"' . ( in_array( $i, $nums, true ) ? ' class="is-num"' : '' ) . '>' . ( '' === $label ? '<span class="screen-reader-text">' . esc_html__( 'Actions', 'shopglut' ) . '</span>' : esc_html( $label ) ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr>';
			foreach ( array_values( $row ) as $i => $cell ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML by contract.
				echo '<td' . ( in_array( $i, $nums, true ) ? ' class="is-num"' : '' ) . '>' . $cell . ( 0 === $i && $top ? '<span class="sg-ui-bar" aria-hidden="true"><i style="width:' . (int) max( 1, round( 100 * (float) $row[ $bar ] / $top ) ) . '%"></i></span>' : '' ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Period buttons.
	 *
	 * @param int[]  $choices Days.
	 * @param int    $current Chosen.
	 * @param string $url     Address, without the days.
	 * @return string HTML.
	 */
	public static function period( $choices, $current, $url ) {
		$out = '<nav class="sg-ui-period" aria-label="' . esc_attr__( 'Period', 'shopglut' ) . '">';
		foreach ( $choices as $days ) {
			/* translators: %d: days. */
			$out .= '<a href="' . esc_url( add_query_arg( 'days', $days, $url ) ) . '"' . ( $days === $current ? ' aria-current="true"' : '' ) . '>' . esc_html( sprintf( __( '%d days', 'shopglut' ), $days ) ) . '</a>';
		}
		return $out . '</nav>';
	}

	/**
	 * A link that looks like a button.
	 *
	 * @param string $url   Address.
	 * @param string $label Text.
	 * @param bool   $main  The main action of the screen.
	 * @return string HTML.
	 */
	public static function button( $url, $label, $main = false ) {
		return '<a class="button' . ( $main ? ' button-primary' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
}
