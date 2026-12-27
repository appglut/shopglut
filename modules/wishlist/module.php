<?php
/**
 * Wishlist.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Wishlist class.
 */
class ShopGlut_Module_Wishlist extends ShopGlut_Module {

	/**
	 * Module ID.
	 *
	 * @return string
	 */
	public function id() {
		return 'wishlist';
	}

	/**
	 * Module info.
	 *
	 * @return array
	 */
	public function info() {
		return array(
			'title'        => __( 'Wishlist', 'shopglut' ),
			'description'  => __( 'Add-to-wishlist buttons, wishlist page and My Account tab, guest lists, variations, bulk add to cart, sharing, counter and popular products.', 'shopglut' ),
			'icon'         => 'faHeart',
			'category'     => 'engagement',
			'order'        => 90,
			'features'     => array(
				__( 'Buttons on product, shop and archive pages, or a heart on the product image', 'shopglut' ),
				__( 'Saves the chosen variation; guest lists merged on login', 'shopglut' ),
				__( 'Wishlist page and My Account tab: columns, grid or table, bulk add to cart, price-drop notes', 'shopglut' ),
				__( 'Share by link, social networks and QR code; print', 'shopglut' ),
				__( '"Save for later" on the cart, menu counter, shortcodes, Products list column', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'Multiple named wishlists (public, shared or private) and moving items between them', 'shopglut' ),
				__( 'Price-drop, on-sale and back-in-stock emails', 'shopglut' ),
				__( 'Promotional emails to everyone who saved a product, and wishlist analytics', 'shopglut' ),
				__( 'Ask for an estimate, notes, drag-and-drop order, totals, save the cart', 'shopglut' ),
			),
			'pro_details'  => array(
				array(
					'title' => __( 'Lists', 'shopglut' ),
					'text'  => __( 'Let shoppers plan birthdays, rooms and projects in their own lists, and share them with friends.', 'shopglut' ),
					'items' => array(
						__( 'Multiple named wishlists, each public, shared by link or private', 'shopglut' ),
						__( 'Choose the list when adding, set a limit and a default list name', 'shopglut' ),
						__( 'Follow shared wishlists', 'shopglut' ),
						__( 'Collaborative lists that friends can join, updated live', 'shopglut' ),
					),
				),
				array(
					'title' => __( 'Wishlist page tools', 'shopglut' ),
					'text'  => __( 'Turn the wishlist from a saved page into a place where shoppers decide to buy.', 'shopglut' ),
					'items' => array(
						__( 'A note on each product', 'shopglut' ),
						__( 'Drag and drop order', 'shopglut' ),
						__( 'Wishlist total', 'shopglut' ),
						__( '"Add to My Wishlist" on shared lists', 'shopglut' ),
						__( '"Save Cart to Wishlist" button on the classic cart page', 'shopglut' ),
						__( 'Ask for an estimate by email', 'shopglut' ),
					),
				),
				array(
					'title' => __( 'Emails and coupons', 'shopglut' ),
					'text'  => __( 'Bring shoppers back when the product they wanted is cheaper or in stock again.', 'shopglut' ),
					'items' => array(
						__( 'Price drop, on sale, back in stock and low stock emails', 'shopglut' ),
						__( 'Follow-up emails after a product is saved', 'shopglut' ),
						__( 'A unique coupon in emails, with expired coupons deleted', 'shopglut' ),
						__( 'Promotional emails to everyone who saved a product', 'shopglut' ),
						__( 'Waitlist form on sold-out products', 'shopglut' ),
					),
				),
				array(
					'title' => __( 'Access and display', 'shopglut' ),
					'text'  => __( 'Choose who sees the wishlist and where its products show up in your shop.', 'shopglut' ),
					'items' => array(
						__( 'Limit the wishlist to chosen customer roles', 'shopglut' ),
						__( 'Wishlist page skins', 'shopglut' ),
						__( 'Wishlist products on the cart page', 'shopglut' ),
						__( 'Related products under the wishlist', 'shopglut' ),
						__( 'Reminder popup for returning visitors', 'shopglut' ),
						__( 'External products open in a new tab', 'shopglut' ),
					),
				),
				array(
					'title' => __( 'Integrations and reports', 'shopglut' ),
					'text'  => __( 'See what people want most and connect it to your other tools.', 'shopglut' ),
					'items' => array(
						__( 'SMS alerts through Twilio or your own URL', 'shopglut' ),
						__( 'Webhooks for Zapier, Make and similar tools', 'shopglut' ),
						__( 'Wishlist analytics', 'shopglut' ),
					),
				),
			),
		);
	}

	/**
	 * Settings panel.
	 *
	 * @return array
	 */
	public function settings_sections() {
		/**
		 * Settings sections of the Wishlist module (ShopGlut Pro adds its own).
		 *
		 * @param array $sections AppGlut sections.
		 */
		if ( class_exists( 'AppGlut' ) && ! AppGlut::icon_set( 'shopglut-wishlist' ) ) {
			AppGlut::registerIconSet( 'shopglut-wishlist', require $this->dir . 'settings/icons.php' );
		}
		return (array) apply_filters( 'shopglut_wishlist_settings_sections', $this->schema( $this->dir . 'settings/options.php', 'options' ) );
	}

	/**
	 * Areas a store theme or page template may set.
	 *
	 * @return array
	 */
	public function presentation() {
		require_once $this->dir . 'settings/presentation.php';
		return shopglut_wishlist_presentation();
	}

	/**
	 * Wishlist places of page designs.
	 *
	 * @return array
	 */
	public function design_slots() {
		if ( empty( $GLOBALS['shopglut_wishlist'] ) ) {
			return array();
		}
		return array(
			'wishlist'      => array( $this, 'design_product_button' ),
			'card_wishlist' => array( $this, 'design_card_button' ),
		);
	}

	/**
	 * The main product's button, at the spot that matches the chosen position.
	 *
	 * @param WC_Product|null      $product Product.
	 * @param ShopGlut_Design_View $view    View.
	 * @param string               $spot    Position of this spot.
	 * @return string
	 */
	public function design_product_button( $product, $view, $spot ) {
		$wishlist = $GLOBALS['shopglut_wishlist'];
		return $product ? $wishlist->render( $product, $wishlist->view( 'product' ), $spot ) : '';
	}

	/**
	 * The button of a design's product card. A card keeps the heart on its image, unless the store theme or the
	 * page template chooses a position. A card has one place for the button, so any chosen position shows there;
	 * "only where I put the shortcode" shows none.
	 *
	 * @param WC_Product|null      $product Product.
	 * @param ShopGlut_Design_View $view    View.
	 * @return string
	 */
	public function design_card_button( $product, $view ) {
		$wishlist = $GLOBALS['shopglut_wishlist'];
		$settings = $wishlist->view( 'shop' === $view->design['kind'] ? $wishlist->archive_area() : 'card_related' );
		if ( 'shortcode' === $settings['position'] ) {
			return '';
		}
		if ( ! isset( $settings['set']['position'] ) ) {
			$settings['position'] = 'on-image';
		}
		return $product ? $wishlist->render( $product, $settings, $settings['position'] ) : '';
	}

	/** Elementor widgets: the wishlist, button, counter and most wishlisted shortcodes. */
	public function elementor( $widgets ) {
		require_once $this->dir . 'frontend/class-shopglut-wishlist-elementor.php';
		foreach ( array( 'ShopGlut_Wishlist_Elementor_Page', 'ShopGlut_Wishlist_Elementor_Button', 'ShopGlut_Wishlist_Elementor_Counter', 'ShopGlut_Wishlist_Elementor_Popular' ) as $class ) {
			$widgets->register( new $class() );
		}
	}

	/**
	 * Once: clean saved settings of versions up to 2.8.0. Many Appearance options had no effect then, but were
	 * saved with their defaults. Now that they work, those defaults must not change the look of the store, so
	 * they are taken out; a value somebody chose stays. Also saves icons and the menu text the new way.
	 *
	 * @return void
	 */
	private function upgrade() {
		if ( get_option( 'shopglut_wishlist_styles' ) ) {
			return;
		}
		update_option( 'shopglut_wishlist_styles', 1 );
		delete_option( 'shopglut_wishlist_setup_done' ); // Of the setup screen, which is gone.
		$name  = ShopGlut_Panels::module_option( 'wishlist' );
		$saved = get_option( $name );
		if ( ! is_array( $saved ) ) {
			return;
		}
		require_once $this->dir . 'settings/upgrade.php';
		update_option( $name, shopglut_wishlist_upgrade_settings( $saved, require $this->dir . 'settings/icons.php' ) );
	}

	/**
	 * Front end: buttons, wishlist page, counter, sharing.
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		$this->upgrade();
		require_once $this->dir . 'frontend/class-shopglut-wishlist.php';
		require_once $this->dir . 'frontend/class-shopglut-wishlist-rest.php';
		require_once $this->dir . 'frontend/class-shopglut-wishlist-blocks.php';
		$GLOBALS['shopglut_wishlist'] = new ShopGlut_Wishlist( $this->url );
		new ShopGlut_Wishlist_REST( $GLOBALS['shopglut_wishlist'] );
		new ShopGlut_Wishlist_Blocks( $GLOBALS['shopglut_wishlist'], $this->url );
		add_action( 'elementor/widgets/register', array( $this, 'elementor' ) );
		if ( is_admin() ) {
			require_once $this->dir . 'admin/class-shopglut-wishlist-import.php';
			new ShopGlut_Wishlist_Import();
		}
	}
}

return 'ShopGlut_Module_Wishlist';
