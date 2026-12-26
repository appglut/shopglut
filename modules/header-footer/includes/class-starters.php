<?php
/**
 * Header, Footer & Mega Menu: ready designs to start from.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Site_Starters class.
 */
class ShopGlut_Site_Starters {

	/** An element. */
	public static function el( $type, $set = array(), $hide = '' ) {
		return array( 'type' => $type, 'hide' => $hide, 'set' => $set );
	}

	/** A row: columns, then its settings. */
	public static function row( $cols, $set = array() ) {
		return $set + array( 'cols' => $cols );
	}

	/** The row phones get: menu, logo, search and cart. */
	public static function phone_row( $set = array() ) {
		return self::row( array( array( self::el( 'burger' ) ), array( self::el( 'logo', array( 'size' => 20, 'height' => 32 ) ) ), array( self::el( 'search', array( 'look' => 'icon' ) ), self::el( 'cart' ) ) ), $set + array( 'hide' => 'desktop', 'pad' => 8, 'gap' => 12 ) );
	}

	private static function links( $title, $lines ) {
		return self::el( 'links', array( 'title' => $title, 'lines' => implode( "\n", $lines ) ) );
	}

	private static function shop_links() {
		return self::el( 'links', array( 'title' => __( 'Shop', 'shopglut' ), 'menu' => '0' ) );
	}

	private static function help_links() {
		return self::links( __( 'Help', 'shopglut' ), array( __( 'My account', 'shopglut' ) . ' | ' . wc_get_page_permalink( 'myaccount' ), __( 'Cart', 'shopglut' ) . ' | ' . wc_get_cart_url(), __( 'Privacy policy', 'shopglut' ) . ' | ' . ( get_privacy_policy_url() ? get_privacy_policy_url() : '/' ) ) );
	}

	/**
	 * Every design: key => name, type, data, pro.
	 *
	 * @return array
	 */
	public static function all() {
		$pc    = array( 'hide' => 'phone' );
		$icons = array( self::el( 'search', array( 'look' => 'icon' ) ), self::el( 'account' ), self::el( 'wishlist' ), self::el( 'cart' ) );
		$about = array( self::el( 'logo' ), self::el( 'text', array( 'text' => __( 'Write one or two sentences about your shop here.', 'shopglut' ) ) ), self::el( 'social' ) );
		$end   = array( self::el( 'copyright' ) );
		$out   = array(
			'h-classic' => array( __( 'Classic', 'shopglut' ), 'header', array( self::row( array( array( self::el( 'logo' ) ), array( self::el( 'menu' ) ), $icons ), $pc + array( 'pad' => 16, 'gap' => 40 ) ), self::phone_row() ), array( 'sticky' => 'always', 'shrink' => 1 ) ),
			'h-search'  => array( __( 'Big search', 'shopglut' ), 'header', array(
				self::row( array( array( self::el( 'news' ) ), array( self::el( 'contact', array( 'phone' => '+00 000 0000', 'row' => 1 ) ) ) ), $pc + array( 'bg' => '#16181d', 'color' => '#ffffff', 'pad' => 6 ) ),
				self::row( array( array( self::el( 'logo' ) ), array( self::el( 'search' ) ), array( self::el( 'account', array( 'label' => 1 ) ), self::el( 'wishlist' ), self::el( 'cart', array( 'total' => 1 ) ) ) ), $pc + array( 'gap' => 40 ) ),
				self::row( array( array( self::el( 'categories' ), self::el( 'menu' ) ), array( self::el( 'delivery', array( 'bar' => 0 ) ) ) ), $pc + array( 'line' => 'top', 'pad' => 6 ) ),
				self::phone_row(),
			), array() ),
			'h-center'  => array( __( 'Logo in the center', 'shopglut' ), 'header', array(
				self::row( array( array( self::el( 'search', array( 'look' => 'icon' ) ) ), array( self::el( 'logo', array( 'size' => 30, 'height' => 48 ) ) ), array( self::el( 'account' ), self::el( 'wishlist' ), self::el( 'cart' ) ) ), $pc + array( 'fit' => 'middle', 'pad' => 18 ) ),
				self::row( array( array(), array( self::el( 'menu', array( 'style' => 'caps', 'gap' => 34 ) ) ), array() ), $pc + array( 'fit' => 'sides', 'line' => 'top', 'pad' => 4 ) ),
				self::phone_row(),
			), array( 'sticky' => 'up' ) ),
			'h-split'   => array( __( 'Menu, logo, icons', 'shopglut' ), 'header', array( self::row( array( array( self::el( 'menu', array( 'gap' => 22 ) ) ), array( self::el( 'logo' ) ), $icons ), $pc + array( 'fit' => 'middle' ) ), self::phone_row() ), array( 'sticky' => 'always' ) ),
			'h-simple'  => array( __( 'Simple, for the checkout', 'shopglut' ), 'header', array( self::row( array( array( self::el( 'logo' ) ), array( self::el( 'button', array( 'text' => __( 'Back to the cart', 'shopglut' ), 'link' => wc_get_cart_url(), 'style' => 'text' ) ) ) ), array( 'pad' => 18 ) ) ), array(), array( 'in' => array( 'checkout' ) ) ),
			'f-columns' => array( __( 'Four columns', 'shopglut' ), 'footer', array( self::row( array( $about, array( self::shop_links() ), array( self::help_links() ), array( self::el( 'newsletter' ) ) ), array( 'fit' => 'equal', 'pad' => 52, 'gap' => 44, 'phone' => 'fold' ) ), self::row( array( $end, array( self::el( 'payments' ) ) ), array( 'line' => 'top', 'pad' => 16, 'phone' => 'stack' ) ) ), array() ),
			'f-dark'    => array( __( 'Dark', 'shopglut' ), 'footer', array( self::row( array( $about, array( self::shop_links() ), array( self::help_links() ), array( self::el( 'contact', array( 'title' => __( 'Contact', 'shopglut' ), 'phone' => '+00 000 0000', 'hours' => __( 'Mon–Fri 9–17', 'shopglut' ) ) ) ) ), array( 'fit' => 'first', 'pad' => 56, 'gap' => 44, 'phone' => 'fold' ) ), self::row( array( $end, array( self::el( 'payments' ) ) ), array( 'line' => 'top', 'pad' => 16, 'phone' => 'stack' ) ) ), array( 'bg' => '#14161a', 'color' => '#f4f4f5' ) ),
			'f-news'    => array( __( 'Newsletter first', 'shopglut' ), 'footer', array( self::row( array( array( self::el( 'newsletter' ) ), array( self::el( 'social' ) ) ), array( 'line' => 'bottom', 'pad' => 36, 'fit' => 'sides', 'phone' => 'fold' ) ), self::row( array( array( self::shop_links() ), array( self::help_links() ), array( self::el( 'contact', array( 'title' => __( 'Contact', 'shopglut' ), 'phone' => '+00 000 0000' ) ) ) ), array( 'fit' => 'equal', 'pad' => 40, 'gap' => 44, 'phone' => 'fold' ) ), self::row( array( $end, array( self::el( 'top' ) ) ), array( 'line' => 'top', 'pad' => 8 ) ) ), array() ),
			'f-center'  => array( __( 'Centered', 'shopglut' ), 'footer', array( self::row( array( array(), array( self::el( 'logo' ) ), array() ), array( 'pad' => 30 ) ), self::row( array( array(), array( self::el( 'menu', array( 'gap' => 28 ) ) ), array() ), array( 'pad' => 4 ) ), self::row( array( array(), array( self::el( 'social' ) ), array() ), array( 'pad' => 18 ) ), self::row( array( array(), $end, array() ), array( 'line' => 'top', 'pad' => 16 ) ) ), array() ),
			'f-line'    => array( __( 'One line', 'shopglut' ), 'footer', array( self::row( array( $end, array( self::el( 'payments' ) ), array( self::el( 'social', array( 'style' => 'plain' ) ) ) ), array( 'line' => 'top', 'pad' => 20, 'phone' => 'stack' ) ) ), array() ),
			'a-call'    => array( __( 'Message and button', 'shopglut' ), 'above', array( self::row( array( array( self::el( 'heading', array( 'text' => __( 'Questions before you order?', 'shopglut' ), 'size' => 26 ) ) ), array( self::el( 'button', array( 'text' => __( 'Visit the shop', 'shopglut' ) ) ) ) ), array( 'line' => 'top', 'pad' => 44, 'phone' => 'stack' ) ) ), array() ),
			'b-five'    => array( __( 'Five buttons', 'shopglut' ), 'bar', array( self::row( array( array( self::el( 'item', array( 'what' => 'home' ) ), self::el( 'item', array( 'what' => 'menu' ) ), self::el( 'item', array( 'what' => 'search' ) ), self::el( 'item', array( 'what' => 'cart' ) ), self::el( 'item', array( 'what' => 'account' ) ) ) ) ) ), array() ),
		);
		foreach ( $out as $key => $one ) {
			$out[ $key ] = self::design( $one[0], $one[1], $one[2], $one[3], $one[4] ?? array() );
		}
		/**
		 * Ready designs: key => name, data. An entry without data shows as part of ShopGlut Pro.
		 *
		 * @param array $out Designs.
		 */
		return (array) apply_filters( 'shopglut_site_starters', $out );
	}

	/** Make a design. */
	public static function design( $name, $type, $rows, $look = array(), $more = array() ) {
		return array( 'name' => $name, 'type' => $type, 'data' => ShopGlut_Site_Parts::clean( $more + array( 'type' => $type, 'rows' => $rows, 'look' => $look ) ) );
	}
}
