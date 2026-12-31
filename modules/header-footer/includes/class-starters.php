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

	/** Designs of ShopGlut Pro, to show their names without it: key => name, kind. */
	private static function pro() {
		return array(
			'hp-market'   => array( __( 'Market', 'shopglut' ), 'header' ),
			'hp-ink'      => array( __( 'Search on dark', 'shopglut' ), 'header' ),
			'hp-boutique' => array( __( 'Boutique', 'shopglut' ), 'header' ),
			'hp-line'     => array( __( 'Quiet and wide', 'shopglut' ), 'header' ),
			'hp-tech'     => array( __( 'Dark with two bars', 'shopglut' ), 'header' ),
			'hp-sale'     => array( __( 'Sale with a countdown', 'shopglut' ), 'header' ),
			'hp-service'  => array( __( 'Service first', 'shopglut' ), 'header' ),
			'hp-glass'    => array( __( 'Glass over the picture', 'shopglut' ), 'header' ),
			'hp-steps'    => array( __( 'Checkout with steps', 'shopglut' ), 'header' ),
			'fp-reasons'  => array( __( 'Reasons, then columns', 'shopglut' ), 'footer' ),
			'fp-products' => array( __( 'Best sellers on top', 'shopglut' ), 'footer' ),
			'fp-accent'   => array( __( 'Strong color', 'shopglut' ), 'footer' ),
			'fp-store'    => array( __( 'For a shop people visit', 'shopglut' ), 'footer' ),
			'fp-brands'   => array( __( 'Brands and links', 'shopglut' ), 'footer' ),
			'fp-name'     => array( __( 'Large name', 'shopglut' ), 'footer' ),
			'fp-night'    => array( __( 'New products on dark', 'shopglut' ), 'footer' ),
			'ap-reasons'  => array( __( 'Reasons to buy', 'shopglut' ), 'above' ),
			'ap-new'      => array( __( 'New in the shop', 'shopglut' ), 'above' ),
			'bp-glass'    => array( __( 'Glass with wishlist', 'shopglut' ), 'bar' ),
			'pp-mix'      => array( __( 'Links and products', 'shopglut' ), 'panel' ),
		);
	}

	/** One line about each design, for its card. */
	public static function texts() {
		return array(
			'h-classic'   => __( 'Logo, menu and icons in one row that stays on the screen.', 'shopglut' ),
			'h-search'    => __( 'Announcements, a wide search field and all categories.', 'shopglut' ),
			'h-center'    => __( 'Large logo in the center with the menu under it.', 'shopglut' ),
			'h-split'     => __( 'Menu on the left, logo in the center, icons on the right.', 'shopglut' ),
			'h-dark'      => __( 'Dark row with a rounded menu and a cart button.', 'shopglut' ),
			'h-simple'    => __( 'Only the logo and a way back. Shows on the checkout.', 'shopglut' ),
			'f-columns'   => __( 'About the shop, links, help and newsletter.', 'shopglut' ),
			'f-dark'      => __( 'Dark, with links, contact and opening hours.', 'shopglut' ),
			'f-news'      => __( 'Newsletter and social links above the columns.', 'shopglut' ),
			'f-center'    => __( 'Logo, menu and social links in the center.', 'shopglut' ),
			'f-line'      => __( 'Copyright, payment methods and social links in one row.', 'shopglut' ),
			'a-call'      => __( 'A question and a button on every page.', 'shopglut' ),
			'a-news'      => __( 'A light strip with a sign-up field.', 'shopglut' ),
			'b-five'      => __( 'Home, menu, search, cart and account.', 'shopglut' ),
			'b-four'      => __( 'Shop, search, wishlist and cart on dark.', 'shopglut' ),
			'hp-market'   => __( 'Search, compare and a cart button, with a dark row of categories.', 'shopglut' ),
			'hp-ink'      => __( 'Dark top with a wide search, light row with the menu.', 'shopglut' ),
			'hp-boutique' => __( 'Announcement, large logo in the center and a menu that slides in.', 'shopglut' ),
			'hp-line'     => __( 'Whole width, small capitals and a warm background.', 'shopglut' ),
			'hp-tech'     => __( 'Two dark rows with reasons to buy, menu and cart button.', 'shopglut' ),
			'hp-sale'     => __( 'Red row with a countdown above the header. Set its end in Customize.', 'shopglut' ),
			'hp-service'  => __( 'Phone number beside the menu and four reasons to buy below.', 'shopglut' ),
			'hp-glass'    => __( 'For a front page that starts with a large picture: it lies over it.', 'shopglut' ),
			'hp-steps'    => __( 'Cart, checkout, done. Shows on those three pages.', 'shopglut' ),
			'fp-reasons'  => __( 'Four reasons to buy above links and newsletter.', 'shopglut' ),
			'fp-products' => __( 'Four best sellers above links and contact.', 'shopglut' ),
			'fp-accent'   => __( 'Green with a large sign-up field.', 'shopglut' ),
			'fp-store'    => __( 'Address and opening hours of your shop.', 'shopglut' ),
			'fp-brands'   => __( 'Your brands above links, contact and newsletter.', 'shopglut' ),
			'fp-name'     => __( 'One row of links and the name of your shop in large letters.', 'shopglut' ),
			'fp-night'    => __( 'Four new products above dark columns.', 'shopglut' ),
			'ap-reasons'  => __( 'A heading and four reasons above the footer.', 'shopglut' ),
			'ap-new'      => __( 'Four new products above the footer.', 'shopglut' ),
			'bp-glass'    => __( 'The page shines through. Home, shop, search, wishlist and cart.', 'shopglut' ),
			'pp-mix'      => __( 'Links beside three products. Choose it on a menu item under Menus.', 'shopglut' ),
		);
	}

	/** The free designs. */
	public static function free() {
		static $out = null;
		if ( null === $out ) {
			$out = self::make();
		}
		return $out;
	}

	/**
	 * Every design: key => name, type, data. One without data is part of ShopGlut Pro.
	 *
	 * @return array
	 */
	public static function all() {
		static $all = null;
		if ( null !== $all ) {
			return $all;
		}
		/**
		 * Ready designs: key => name, type, data. An entry without data shows as part of ShopGlut Pro.
		 *
		 * @param array $out Designs.
		 */
		$given = (array) apply_filters( 'shopglut_site_starters', self::free() );
		$all   = self::free();
		foreach ( self::pro() as $key => $one ) {
			$all[ $key ] = array( 'name' => $one[0], 'type' => $one[1], 'data' => null );
		}
		$all = array_merge( $all, $given );
		return $all;
	}

	private static function make() {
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
			'h-dark'    => array( __( 'Dark with a rounded menu', 'shopglut' ), 'header', array(
				self::row( array( array( self::el( 'logo' ) ), array( self::el( 'menu', array( 'style' => 'pill' ) ) ), array( self::el( 'search', array( 'look' => 'icon' ) ), self::el( 'account' ), self::el( 'cart', array( 'style' => 'button', 'total' => 1 ) ) ) ), $pc + array( 'fit' => 'middle', 'pad' => 14 ) ),
				self::phone_row(),
			), array( 'sticky' => 'always', 'bg' => '#14161a', 'color' => '#f4f4f5', 'line' => 0 ) ),
			'h-simple'  => array( __( 'Simple, for the checkout', 'shopglut' ), 'header', array( self::row( array( array( self::el( 'logo' ) ), array( self::el( 'button', array( 'text' => __( 'Back to the cart', 'shopglut' ), 'link' => wc_get_cart_url(), 'style' => 'text' ) ) ) ), array( 'pad' => 18 ) ) ), array(), array( 'in' => array( 'checkout' ) ) ),
			'f-columns' => array( __( 'Four columns', 'shopglut' ), 'footer', array( self::row( array( $about, array( self::shop_links() ), array( self::help_links() ), array( self::el( 'newsletter' ) ) ), array( 'fit' => 'equal', 'pad' => 52, 'gap' => 44, 'phone' => 'fold' ) ), self::row( array( $end, array( self::el( 'payments' ) ) ), array( 'line' => 'top', 'pad' => 16, 'phone' => 'stack' ) ) ), array() ),
			'f-dark'    => array( __( 'Dark', 'shopglut' ), 'footer', array( self::row( array( $about, array( self::shop_links() ), array( self::help_links() ), array( self::el( 'contact', array( 'title' => __( 'Contact', 'shopglut' ), 'phone' => '+00 000 0000', 'hours' => __( 'Mon–Fri 9–17', 'shopglut' ) ) ) ) ), array( 'fit' => 'first', 'pad' => 56, 'gap' => 44, 'phone' => 'fold' ) ), self::row( array( $end, array( self::el( 'payments' ) ) ), array( 'line' => 'top', 'pad' => 16, 'phone' => 'stack' ) ) ), array( 'bg' => '#14161a', 'color' => '#f4f4f5' ) ),
			'f-news'    => array( __( 'Newsletter first', 'shopglut' ), 'footer', array( self::row( array( array( self::el( 'newsletter' ) ), array( self::el( 'social' ) ) ), array( 'line' => 'bottom', 'pad' => 36, 'fit' => 'sides', 'phone' => 'fold' ) ), self::row( array( array( self::shop_links() ), array( self::help_links() ), array( self::el( 'contact', array( 'title' => __( 'Contact', 'shopglut' ), 'phone' => '+00 000 0000' ) ) ) ), array( 'fit' => 'equal', 'pad' => 40, 'gap' => 44, 'phone' => 'fold' ) ), self::row( array( $end, array( self::el( 'top' ) ) ), array( 'line' => 'top', 'pad' => 8 ) ) ), array() ),
			'f-center'  => array( __( 'Centered', 'shopglut' ), 'footer', array( self::row( array( array(), array( self::el( 'logo' ) ), array() ), array( 'pad' => 30 ) ), self::row( array( array(), array( self::el( 'menu', array( 'gap' => 28 ) ) ), array() ), array( 'pad' => 4 ) ), self::row( array( array(), array( self::el( 'social' ) ), array() ), array( 'pad' => 18 ) ), self::row( array( array(), $end, array() ), array( 'line' => 'top', 'pad' => 16 ) ) ), array() ),
			'f-line'    => array( __( 'One line', 'shopglut' ), 'footer', array( self::row( array( $end, array( self::el( 'payments' ) ), array( self::el( 'social', array( 'style' => 'plain' ) ) ) ), array( 'line' => 'top', 'pad' => 20, 'phone' => 'stack' ) ) ), array() ),
			'a-call'    => array( __( 'Message and button', 'shopglut' ), 'above', array( self::row( array( array( self::el( 'heading', array( 'text' => __( 'Questions before you order?', 'shopglut' ), 'size' => 26 ) ) ), array( self::el( 'button', array( 'text' => __( 'Visit the shop', 'shopglut' ) ) ) ) ), array( 'line' => 'top', 'pad' => 44, 'phone' => 'stack' ) ) ), array() ),
			'a-news'    => array( __( 'Sign-up strip', 'shopglut' ), 'above', array( self::row( array( array( self::el( 'heading', array( 'text' => __( 'News and offers by email', 'shopglut' ), 'size' => 26 ) ), self::el( 'text', array( 'text' => __( 'One email a month. No spam.', 'shopglut' ) ) ) ), array( self::el( 'newsletter', array( 'title' => '', 'text' => '' ) ) ) ), array( 'fit' => 'equal', 'pad' => 40, 'gap' => 44, 'phone' => 'fold' ) ) ), array( 'bg' => '#f1eee8', 'color' => '#26231e' ) ),
			'b-five'    => array( __( 'Five buttons', 'shopglut' ), 'bar', array( self::row( array( array( self::el( 'item', array( 'what' => 'home' ) ), self::el( 'item', array( 'what' => 'menu' ) ), self::el( 'item', array( 'what' => 'search' ) ), self::el( 'item', array( 'what' => 'cart' ) ), self::el( 'item', array( 'what' => 'account' ) ) ) ) ) ), array() ),
			'b-four'    => array( __( 'Four buttons on dark', 'shopglut' ), 'bar', array( self::row( array( array( self::el( 'item', array( 'what' => 'shop' ) ), self::el( 'item', array( 'what' => 'search' ) ), self::el( 'item', array( 'what' => 'wishlist' ) ), self::el( 'item', array( 'what' => 'cart' ) ) ) ) ) ), array( 'bg' => '#14161a', 'color' => '#f4f4f5' ) ),
		);
		foreach ( $out as $key => $one ) {
			$out[ $key ] = self::design( $one[0], $one[1], $one[2], $one[3], $one[4] ?? array() );
		}
		return $out;
	}

	/** Make a design. */
	public static function design( $name, $type, $rows, $look = array(), $more = array() ) {
		return array( 'name' => $name, 'type' => $type, 'data' => ShopGlut_Site_Parts::clean( $more + array( 'type' => $type, 'rows' => $rows, 'look' => $look ) ) );
	}
}
