<?php
/**
 * Icons of the wishlist buttons and counter: key => label, SVG. The settings picker offers these and the store
 * draws the same ones.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

return ( static function () {
	$svg   = static function ( $paths, $solid = false ) {
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="' . ( $solid ? 'currentColor' : 'none' ) . '" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>';
	};
	$heart = '<path d="M12 21s-7.5-4.6-9.3-9.2C1.4 8.5 3.6 5 7 5c2 0 3.5 1.1 5 3 1.5-1.9 3-3 5-3 3.4 0 5.6 3.5 4.3 6.8C19.5 16.4 12 21 12 21z"/>';
	$mark  = '<path d="M6 3h12v18l-6-4.5L6 21z"/>';
	$star  = '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>';
	return array(
		'heart'          => array( 'label' => __( 'Heart', 'shopglut' ), 'svg' => $svg( $heart ) ),
		'heart-solid'    => array( 'label' => __( 'Heart, filled', 'shopglut' ), 'svg' => $svg( $heart, true ) ),
		'bookmark'       => array( 'label' => __( 'Bookmark', 'shopglut' ), 'svg' => $svg( $mark ) ),
		'bookmark-solid' => array( 'label' => __( 'Bookmark, filled', 'shopglut' ), 'svg' => $svg( $mark, true ) ),
		'star'           => array( 'label' => __( 'Star', 'shopglut' ), 'svg' => $svg( $star ) ),
		'star-solid'     => array( 'label' => __( 'Star, filled', 'shopglut' ), 'svg' => $svg( $star, true ) ),
		'gift'           => array( 'label' => __( 'Gift', 'shopglut' ), 'svg' => $svg( '<rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v8h14v-8M12 8v13M12 8S10.5 3 8 3a2.5 2.5 0 0 0 0 5zM12 8s1.5-5 4-5a2.5 2.5 0 0 1 0 5z"/>' ) ),
		'tag'            => array( 'label' => __( 'Tag', 'shopglut' ), 'svg' => $svg( '<path d="M3 3h8l10 10-8 8L3 11z"/><circle cx="7.5" cy="7.5" r="1.5"/>' ) ),
		'list'           => array( 'label' => __( 'List', 'shopglut' ), 'svg' => $svg( '<path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/>' ) ),
		'plus'           => array( 'label' => __( 'Plus', 'shopglut' ), 'svg' => $svg( '<path d="M12 5v14M5 12h14"/>' ) ),
		'check'          => array( 'label' => __( 'Check mark', 'shopglut' ), 'svg' => $svg( '<path d="M5 12l5 5 9-10"/>' ) ),
		'bell'           => array( 'label' => __( 'Bell', 'shopglut' ), 'svg' => $svg( '<path d="M6 16V10a6 6 0 0 1 12 0v6l2 2H4zM10 21h4"/>' ) ),
		'shopping-bag'   => array( 'label' => __( 'Shopping bag', 'shopglut' ), 'svg' => $svg( '<path d="M5 8h14l-1 13H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>' ) ),
		'lock'           => array( 'label' => __( 'Lock', 'shopglut' ), 'svg' => $svg( '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>' ) ),
	);
} )();
