<?php
/**
 * Wishlist front end.
 *
 * Storage: logged-in customers in user meta (shopglut_wishlist: item ID => item); guests in a cookie,
 * merged into their account when they log in. An item ID is a product ID, or a variation ID when the
 * customer picked a variation. An item is array( t => time added, p => price when added, q => quantity,
 * n => note ). Extra named lists (ShopGlut Pro) live in shopglut_wishlist_lists: list ID => array(
 * name, privacy, created, items ). The free plugin reads and writes them, Pro creates them.
 * Each product keeps a count of wishlists it is in (_shopglut_wishlist_count), used for "popular"
 * products, the count on the button and the Products list column.
 *
 * Output: buttons on single product, shop and archive pages (classic hooks and product blocks), the
 * wishlist page ([shopglut_wishlist]) and My Account tab, a menu button / [shopglut_wishlist_counter],
 * popular products ([shopglut_popular_wishlist]), sharing (link, social networks, QR code made in the
 * browser), print, bulk actions, "save for later" on the cart page and the privacy exporter / eraser.
 *
 * Extension points (used by ShopGlut Pro):
 *   filter shopglut_wishlist_current_list   List shown on the wishlist page ('' = default).
 *   filter shopglut_wishlist_target_list    List a button adds to ('' = default).
 *   filter shopglut_wishlist_can_view       Whether a visitor may view another customer's list.
 *   filter shopglut_wishlist_columns        Table columns (key => label).
 *   action shopglut_wishlist_cell           Print a cell of a custom column.
 *   action shopglut_wishlist_before_table / shopglut_wishlist_after_table.
 *   filter shopglut_wishlist_bulk_actions   Options of the bulk actions menu.
 *   action shopglut_wishlist_item_added / shopglut_wishlist_item_removed.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Wishlist class.
 */
class ShopGlut_Wishlist {

	const META      = 'shopglut_wishlist';
	const LISTS     = 'shopglut_wishlist_lists';
	const KEY       = 'shopglut_wishlist_key';
	const COUNT     = '_shopglut_wishlist_count';
	const SOLD      = '_shopglut_wishlist_sold';
	const COOKIE    = 'shopglut_wishlist';
	const NONCE     = 'shopglut_wishlist';
	const PAGE      = 'shopglut_wishlist_page_id';
	const ENDPOINT  = 'shopglut_wishlist_endpoint';
	const MAX_GUEST = 80;

	/**
	 * Module options.
	 *
	 * @var array
	 */
	private $o;

	/**
	 * Module URL.
	 *
	 * @var string
	 */
	private $url;

	/**
	 * Items of the current visitor per list, loaded once.
	 *
	 * @var array
	 */
	private $cache = array();

	/**
	 * Constructor.
	 *
	 * @param string $url Module URL.
	 */
	public function __construct( $url ) {
		$this->url = $url;
		$values    = appglut_get_option( ShopGlut_Panels::module_option( 'wishlist' ) );
		$this->o   = is_array( $values ) ? $values : array();

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 30 );
		foreach ( array( 'toggle', 'state', 'bulk', 'qty', 'mini' ) as $action ) {
			add_action( 'wp_ajax_shopglut_wishlist_' . $action, array( $this, 'ajax_' . $action ) );
			add_action( 'wp_ajax_nopriv_shopglut_wishlist_' . $action, array( $this, 'ajax_' . $action ) );
		}
		add_action( 'wp_login', array( $this, 'merge_on_login' ), 10, 2 );
		add_action( 'woocommerce_created_customer', array( $this, 'merge_on_register' ) );
		add_action( 'admin_init', array( $this, 'ensure_page' ) );

		add_shortcode( 'shopglut_wishlist', array( $this, 'page_shortcode' ) );
		add_shortcode( 'shopglut_wishlist_counter', array( $this, 'counter_shortcode' ) );
		add_shortcode( 'shopglut_wishlist_button', array( $this, 'button_shortcode' ) );
		add_shortcode( 'shopglut_popular_wishlist', array( $this, 'popular_shortcode' ) );
		add_shortcode( 'wishglut_wishlist', array( $this, 'page_shortcode' ) ); // Old WishGlut shortcode.

		$this->hook_buttons();

		// The header counter, My Account tab, "save for later" and floating button can be switched by the store theme.
		if ( $this->theme_switch( 'header_counter', $this->on( 'wishlist-enable-menu-btn', true ) ) ) {
			add_filter( 'wp_nav_menu_items', array( $this, 'classic_menu_item' ), 20, 2 );
			add_filter( 'render_block_core/navigation', array( $this, 'block_menu_item' ), 20 );
		}
		if ( $this->on( 'wishlist-remove-if-add-to-cart', false ) ) {
			add_action( 'woocommerce_add_to_cart', array( $this, 'remove_after_add_to_cart' ), 20, 4 );
		}
		add_action( 'woocommerce_order_status_processing', array( $this, 'order_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'order_paid' ) );

		if ( $this->theme_switch( 'account_tab', $this->on( 'wishlist-page-account-page', true ) ) ) {
			add_action( 'init', array( $this, 'account_endpoint' ) );
			add_filter( 'woocommerce_get_query_vars', array( $this, 'account_query_var' ) );
			add_action( 'parse_request', array( $this, 'share_link_request' ), 5 );
			add_filter( 'woocommerce_account_menu_items', array( $this, 'account_menu_item' ) );
			add_filter( 'woocommerce_endpoint_' . $this->endpoint() . '_title', array( $this, 'account_title' ) );
			add_action( 'woocommerce_account_' . $this->endpoint() . '_endpoint', array( $this, 'account_content' ) );
		}

		if ( $this->theme_switch( 'cart_save', $this->on( 'wishlist-save-for-later', false ) ) ) {
			add_action( 'woocommerce_after_cart_item_name', array( $this, 'save_for_later_link' ), 20, 2 );
			add_action( 'wp_loaded', array( $this, 'save_for_later' ), 30 );
		}

		add_action( 'template_redirect', array( $this, 'pdf_download' ) );
		if ( $this->theme_switch( 'floating', $this->on( 'wishlist-floating-button', false ) ) ) {
			add_action( 'wp_footer', array( $this, 'floating_button' ) );
		}

		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );

		if ( is_admin() ) {
			add_filter( 'manage_edit-product_columns', array( $this, 'admin_column' ), 20 );
			add_action( 'manage_product_posts_custom_column', array( $this, 'admin_column_value' ), 10, 2 );
			add_filter( 'manage_edit-product_sortable_columns', array( $this, 'admin_sortable' ) );
			add_action( 'pre_get_posts', array( $this, 'admin_orderby' ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Options
	 * ------------------------------------------------------------------- */

	/**
	 * An option.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	public function opt( $key, $default = '' ) {
		if ( ! array_key_exists( $key, $this->o ) || '' === $this->o[ $key ] || null === $this->o[ $key ] ) {
			return $default;
		}
		return $this->o[ $key ];
	}

	/**
	 * A switch option.
	 *
	 * @param string $key     Key.
	 * @param bool   $default Default.
	 * @return bool
	 */
	public function on( $key, $default ) {
		return array_key_exists( $key, $this->o ) ? (bool) $this->o[ $key ] : $default;
	}

	/**
	 * A part that shows on every page: the store theme's choice, else the store setting.
	 *
	 * @param string $area  Area.
	 * @param bool   $store Store setting.
	 * @return bool
	 */
	private function theme_switch( $area, $store ) {
		$state = ShopGlut_Presentation::theme_state( 'wishlist', $area );
		return $state ? 'on' === $state : $store;
	}

	/**
	 * Whether the current visitor may use the wishlist (Pro: limit to user roles).
	 *
	 * @return bool
	 */
	public function can_use() {
		/**
		 * Whether the current visitor may use the wishlist.
		 *
		 * @param bool $can     Default true.
		 * @param int  $user_id User (0 = guest).
		 */
		return (bool) apply_filters( 'shopglut_wishlist_can_use', true, get_current_user_id() );
	}

	/**
	 * Whether the current visitor can save products now: allowed, and logged in when that is required.
	 *
	 * @return bool
	 */
	public function can_save() {
		return $this->can_use() && ( is_user_logged_in() || ! $this->on( 'wishlist-require-login', false ) );
	}

	/**
	 * Wishlist page ID (the chosen page, or the one ShopGlut created).
	 *
	 * @return int
	 */
	private function page_id() {
		$id = (int) $this->opt( 'wishlist-general-page', 0 );
		// A chosen page that was deleted or unpublished: use the page ShopGlut created.
		return $id && 'publish' === get_post_status( $id ) ? $id : (int) get_option( self::PAGE, 0 );
	}

	/**
	 * Wishlist page URL.
	 *
	 * @return string
	 */
	public function page_url() {
		$id = $this->page_id();
		return $id ? get_permalink( $id ) : home_url( '/' );
	}

	/**
	 * Create a Wishlist page once, when no page is chosen.
	 *
	 * @return void
	 */
	public function ensure_page() {
		if ( $this->page_id() && 'publish' === get_post_status( $this->page_id() ) ) {
			return;
		}
		if ( ! current_user_can( 'publish_pages' ) ) {
			return;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Wishlist', 'shopglut' ),
				'post_content' => '<!-- wp:shortcode -->[shopglut_wishlist]<!-- /wp:shortcode -->',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( self::PAGE, (int) $id, false );
		}
	}

	/**
	 * Replace {product_name} and {product_sku} in a message.
	 *
	 * @param string     $text    Text.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private static function placeholders( $text, $product ) {
		return strtr(
			(string) $text,
			array(
				'{product_name}' => $product ? $product->get_name() : '',
				'{product_sku}'  => $product ? $product->get_sku() : '',
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Storage
	 * ------------------------------------------------------------------- */

	/**
	 * Normalize stored items (old format: ID => time).
	 *
	 * @param mixed $items Raw items.
	 * @return array ID => item.
	 */
	public static function normalize( $items ) {
		$clean = array();
		foreach ( (array) $items as $id => $item ) {
			$id = absint( $id );
			if ( ! $id ) {
				continue;
			}
			if ( ! is_array( $item ) ) {
				$item = array( 't' => absint( $item ) );
			}
			$clean[ $id ] = array(
				't' => isset( $item['t'] ) ? absint( $item['t'] ) : 0,
				'p' => isset( $item['p'] ) && '' !== $item['p'] ? (float) $item['p'] : '',
				'q' => isset( $item['q'] ) ? max( 1, absint( $item['q'] ) ) : 1,
				'n' => isset( $item['n'] ) ? sanitize_textarea_field( (string) $item['n'] ) : '',
			);
		}
		return $clean;
	}

	/**
	 * New item for a product.
	 *
	 * @param WC_Product|null $product Product.
	 * @return array
	 */
	public static function new_item( $product ) {
		return array(
			't' => time(),
			'p' => $product && '' !== $product->get_price() ? (float) $product->get_price() : '',
			'q' => 1,
			'n' => '',
		);
	}

	/**
	 * Extra lists of a customer (ShopGlut Pro creates them).
	 *
	 * @param int $user_id User.
	 * @return array List ID => list.
	 */
	public static function user_lists( $user_id ) {
		$lists = get_user_meta( $user_id, self::LISTS, true );
		return is_array( $lists ) ? $lists : array();
	}

	/**
	 * Save the extra lists of a customer.
	 *
	 * @param int   $user_id User.
	 * @param array $lists   Lists.
	 * @return void
	 */
	public static function save_user_lists( $user_id, $lists ) {
		update_user_meta( $user_id, self::LISTS, $lists );
	}

	/**
	 * Items of a customer's list.
	 *
	 * @param int    $user_id User.
	 * @param string $list    List ID ('' = default).
	 * @return array
	 */
	public static function user_items( $user_id, $list = '' ) {
		if ( '' === $list ) {
			return self::normalize( get_user_meta( $user_id, self::META, true ) );
		}
		$lists = self::user_lists( $user_id );
		return isset( $lists[ $list ]['items'] ) ? self::normalize( $lists[ $list ]['items'] ) : array();
	}

	/**
	 * Save a customer's list.
	 *
	 * @param int    $user_id User.
	 * @param array  $items   Items.
	 * @param string $list    List ID ('' = default).
	 * @return void
	 */
	public static function save_user_items( $user_id, $items, $list = '' ) {
		if ( '' === $list ) {
			update_user_meta( $user_id, self::META, $items );
			return;
		}
		$lists = self::user_lists( $user_id );
		if ( isset( $lists[ $list ] ) ) {
			$lists[ $list ]['items'] = $items;
			self::save_user_lists( $user_id, $lists );
		}
	}

	/**
	 * Guest items from the cookie.
	 *
	 * @return array
	 */
	private static function guest_items() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded and normalized below.
		$raw = isset( $_COOKIE[ self::COOKIE ] ) ? json_decode( wp_unslash( $_COOKIE[ self::COOKIE ] ), true ) : array();
		return self::normalize( is_array( $raw ) ? $raw : array() );
	}

	/**
	 * Whether the current visitor has saved a product (a page design shows a "saved products" block only then).
	 *
	 * @return bool
	 */
	public static function visitor_has_items() {
		$items = is_user_logged_in() ? self::user_items( get_current_user_id() ) : self::guest_items();
		return ! empty( $items );
	}

	/**
	 * Items of the current visitor.
	 *
	 * @param string $list List ID ('' = default; guests only have the default list).
	 * @return array ID => item
	 */
	public function items( $list = '' ) {
		$list = is_user_logged_in() ? (string) $list : '';
		if ( ! isset( $this->cache[ $list ] ) ) {
			$this->cache[ $list ] = is_user_logged_in() ? self::user_items( get_current_user_id(), $list ) : self::guest_items();
		}
		return $this->cache[ $list ];
	}

	/**
	 * Store the current visitor's items.
	 *
	 * @param array  $items ID => item.
	 * @param string $list  List ID.
	 * @return void
	 */
	public function store( $items, $list = '' ) {
		$list                 = is_user_logged_in() ? (string) $list : '';
		$this->cache[ $list ] = $items;
		if ( is_user_logged_in() ) {
			self::save_user_items( get_current_user_id(), $items, $list );
			return;
		}
		// Guests: keep the cookie small (time and price only) and bounded.
		$small = array();
		foreach ( array_slice( $items, -self::MAX_GUEST, null, true ) as $id => $item ) {
			$small[ $id ] = array_filter(
				array(
					't' => $item['t'],
					'p' => $item['p'],
					'q' => $item['q'] > 1 ? $item['q'] : '',
				),
				static function ( $v ) {
					return '' !== $v;
				}
			);
		}
		// Browsers drop a cookie over 4 KB: leave out the oldest products instead of losing the whole list.
		$value = wp_json_encode( $small );
		while ( count( $small ) > 1 && strlen( rawurlencode( $value ) ) > 3900 ) {
			unset( $small[ array_key_first( $small ) ] );
			$value = wp_json_encode( $small );
		}
		$days = max( 1, (int) $this->opt( 'wishlist-guestlist-deletetime', 15 ) );
		$this->set_cookie( $value, time() + $days * DAY_IN_SECONDS );
	}

	/**
	 * IDs in any of the current visitor's lists.
	 *
	 * @return int[]
	 */
	public function all_ids() {
		$ids = array_keys( $this->items() );
		if ( is_user_logged_in() ) {
			foreach ( array_keys( self::user_lists( get_current_user_id() ) ) as $list ) {
				$ids = array_merge( $ids, array_keys( $this->items( $list ) ) );
			}
		}
		return array_values( array_unique( array_map( 'intval', $ids ) ) );
	}

	/**
	 * Set or clear the guest cookie.
	 *
	 * @param string $value   Value.
	 * @param int    $expires Expiry time.
	 * @return void
	 */
	private function set_cookie( $value, $expires ) {
		if ( headers_sent() ) {
			return;
		}
		setcookie(
			self::COOKIE,
			$value,
			array(
				'expires'  => $expires,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		$_COOKIE[ self::COOKIE ] = $value;
	}

	/**
	 * Change a product's wishlist count (variations count for their parent).
	 *
	 * @param int $product_id Product or variation.
	 * @param int $delta      +1 / -1.
	 * @return void
	 */
	public static function bump( $product_id, $delta ) {
		$parent = wp_get_post_parent_id( $product_id );
		$id     = ( $parent && 'product_variation' === get_post_type( $product_id ) ) ? $parent : $product_id;
		$count  = max( 0, (int) get_post_meta( $id, self::COUNT, true ) + $delta );
		update_post_meta( $id, self::COUNT, $count );
	}

	/**
	 * Whether a product is in any of the visitor's lists.
	 *
	 * @param int $product_id Product.
	 * @return bool
	 */
	public function has( $product_id ) {
		return in_array( (int) $product_id, $this->all_ids(), true );
	}

	/**
	 * Add an item to a list of the current visitor.
	 *
	 * @param int    $id   Product or variation.
	 * @param string $list List.
	 * @param array  $item Optional: the item to put back (undo).
	 * @return bool Whether it was added.
	 */
	public function add( $id, $list = '', $item = array() ) {
		$items = $this->items( $list );
		if ( isset( $items[ $id ] ) ) {
			return false;
		}
		$was          = $this->has( $id );
		$items[ $id ] = $item ? $item : self::new_item( wc_get_product( $id ) );
		$this->store( $items, $list );
		if ( ! $was ) {
			self::bump( $id, 1 );
		}
		/**
		 * An item was added to a wishlist.
		 *
		 * @param int    $id      Product or variation.
		 * @param string $list    List ('' = default).
		 * @param int    $user_id User (0 = guest).
		 */
		do_action( 'shopglut_wishlist_item_added', $id, $list, get_current_user_id() );
		return true;
	}

	/**
	 * Remove an item from a list of the current visitor.
	 *
	 * @param int    $id   Product or variation.
	 * @param string $list List.
	 * @return bool Whether it was removed.
	 */
	public function remove( $id, $list = '' ) {
		$items = $this->items( $list );
		if ( ! isset( $items[ $id ] ) ) {
			return false;
		}
		unset( $items[ $id ] );
		$this->store( $items, $list );
		if ( ! $this->has( $id ) ) {
			self::bump( $id, -1 );
		}
		/**
		 * An item was removed from a wishlist.
		 *
		 * @param int    $id      Product or variation.
		 * @param string $list    List ('' = default).
		 * @param int    $user_id User (0 = guest).
		 */
		do_action( 'shopglut_wishlist_item_removed', $id, $list, get_current_user_id() );
		return true;
	}

	/**
	 * Remove an item from every list of the current visitor.
	 *
	 * @param int $id Product or variation.
	 * @return void
	 */
	public function remove_everywhere( $id ) {
		$lists = array( '' );
		if ( is_user_logged_in() ) {
			$lists = array_merge( $lists, array_map( 'strval', array_keys( self::user_lists( get_current_user_id() ) ) ) );
		}
		foreach ( $lists as $list ) {
			$this->remove( $id, $list );
		}
	}

	/**
	 * Merge a guest list into the account on login.
	 *
	 * @param string  $login User login.
	 * @param WP_User $user  User.
	 * @return void
	 */
	public function merge_on_login( $login, $user ) {
		$guest = self::guest_items();
		if ( ! $guest || ! $this->on( 'wishlist-merge-guestlist', true ) ) {
			return;
		}
		$items = self::user_items( $user->ID );
		foreach ( $guest as $id => $item ) {
			if ( ! isset( $items[ $id ] ) ) {
				$items[ $id ] = $item;
			} else {
				self::bump( $id, -1 ); // Counted twice until now: once as a guest, once in the account.
			}
		}
		self::save_user_items( $user->ID, $items );
		$this->set_cookie( '', time() - HOUR_IN_SECONDS );
	}

	/**
	 * Merge a guest list into an account the guest just created (WooCommerce logs them in without wp_login).
	 *
	 * @param int $user_id New customer.
	 * @return void
	 */
	public function merge_on_register( $user_id ) {
		$user = get_userdata( $user_id );
		if ( $user && ! is_user_logged_in() ) {
			$this->merge_on_login( $user->user_login, $user );
		}
	}

	/**
	 * Remove a product when it is added to the cart (option).
	 *
	 * @param string $key          Cart item key.
	 * @param int    $product_id   Product.
	 * @param int    $quantity     Quantity.
	 * @param int    $variation_id Variation.
	 * @return void
	 */
	public function remove_after_add_to_cart( $key, $product_id, $quantity = 1, $variation_id = 0 ) {
		$this->remove_everywhere( $variation_id ? (int) $variation_id : (int) $product_id );
		if ( $variation_id ) {
			$this->remove_everywhere( (int) $product_id );
		}
	}

	/**
	 * An order is paid: count wishlist sales and, if set, remove the bought items from the buyer's lists.
	 *
	 * @param int $order_id Order.
	 * @return void
	 */
	public function order_paid( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_shopglut_wishlist_counted' ) ) {
			return;
		}
		$order->update_meta_data( '_shopglut_wishlist_counted', 1 );
		$order->save();
		$user_id = (int) $order->get_customer_id();
		if ( ! $user_id ) {
			return;
		}
		$lists  = array_merge( array( '' ), array_map( 'strval', array_keys( self::user_lists( $user_id ) ) ) );
		$remove = $this->on( 'wishlist-remove-on-purchase', false );
		foreach ( $order->get_items() as $line ) {
			if ( ! $line instanceof WC_Order_Item_Product ) {
				continue;
			}
			$ids = array_filter( array( (int) $line->get_variation_id(), (int) $line->get_product_id() ) );
			$found = false;
			$gone  = array();
			foreach ( $lists as $list ) {
				$items = self::user_items( $user_id, $list );
				$hit   = array_intersect( $ids, array_keys( $items ) );
				if ( ! $hit ) {
					continue;
				}
				if ( ! $found ) { // One sale, however many lists the product is in.
					$found = true;
					update_post_meta( (int) $line->get_product_id(), self::SOLD, (int) get_post_meta( (int) $line->get_product_id(), self::SOLD, true ) + (int) $line->get_quantity() );
					/**
					 * A wishlisted item was bought.
					 *
					 * @param int      $product_id Product or variation.
					 * @param int      $user_id    Buyer.
					 * @param WC_Order $order      Order.
					 * @param string   $list       List.
					 */
					do_action( 'shopglut_wishlist_item_bought', (int) reset( $hit ), $user_id, $order, $list );
				}
				if ( ! $remove ) {
					break;
				}
				foreach ( $hit as $id ) {
					unset( $items[ $id ] );
					$gone[ $id ] = $id;
				}
				self::save_user_items( $user_id, $items, $list );
			}
			foreach ( $gone as $id ) {
				self::bump( $id, -1 );
			}
		}
	}

	/* ---------------------------------------------------------------------
	 * AJAX
	 * ------------------------------------------------------------------- */

	/**
	 * Check the request. Logged-in customers: verify the nonce. Guests only change their own cookie, and
	 * their nonce changes when WooCommerce starts a cart session, so it is not checked for them.
	 *
	 * @return void
	 */
	private function check_request() {
		if ( is_user_logged_in() && ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Please reload the page and try again.', 'shopglut' ) ) );
		}
	}

	/**
	 * A POST value.
	 *
	 * @param string $key     Key.
	 * @param string $default Default.
	 * @return string
	 */
	private static function post( $key, $default = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in check_request().
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : $default;
	}

	/**
	 * List a request targets: Pro validates it belongs to the customer.
	 *
	 * @return string
	 */
	private function request_list() {
		/**
		 * List a button or table action targets ('' = default list).
		 *
		 * @param string $list Requested list.
		 */
		return is_user_logged_in() ? (string) apply_filters( 'shopglut_wishlist_target_list', '', sanitize_key( self::post( 'list' ) ) ) : '';
	}

	/**
	 * The item "Undo" puts back, with its date, price, quantity and note.
	 *
	 * @return array Item, or an empty array.
	 */
	private function undo_item() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in check_request(); decoded and cleaned in normalize().
		$item = isset( $_POST['item'] ) ? json_decode( wp_unslash( $_POST['item'] ), true ) : null;
		if ( ! is_array( $item ) || empty( $item['t'] ) ) {
			return array();
		}
		$item      = self::normalize( array( 1 => $item ) )[1];
		$item['t'] = min( time(), $item['t'] );
		$item['n'] = mb_substr( $item['n'], 0, 300 );
		return $item;
	}

	/**
	 * AJAX: add, remove or toggle a product.
	 *
	 * @return void
	 */
	public function ajax_toggle() {
		$this->check_request();
		if ( ! $this->can_use() ) {
			wp_send_json_error( array( 'message' => __( 'The wishlist is not available for your account.', 'shopglut' ) ) );
		}
		if ( ! is_user_logged_in() && $this->on( 'wishlist-require-login', false ) ) {
			wp_send_json_error(
				array(
					'login'   => wc_get_page_permalink( 'myaccount' ),
					'message' => __( 'Please log in to use the wishlist.', 'shopglut' ),
				)
			);
		}
		$product_id = absint( self::post( 'product_id', '0' ) );
		$mode       = sanitize_key( self::post( 'mode', 'toggle' ) );
		$product    = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product || 'publish' !== get_post_status( $product->get_parent_id() ? $product->get_parent_id() : $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'shopglut' ) ) );
		}
		if ( $product->is_type( 'variation' ) && ! $this->on( 'wishlist-variations', true ) ) {
			$product_id = $product->get_parent_id();
			$product    = wc_get_product( $product_id );
		}
		$list  = $this->request_list();
		$items = $this->items( $list );
		$in    = isset( $items[ $product_id ] );
		$added = 'add' === $mode || ( 'toggle' === $mode && ! $in );
		if ( 'toggle' === $mode && ! $in && $this->has( $product_id ) ) {
			$added = false; // In another list: a button press means "remove".
		}
		$before = $in ? $items[ $product_id ] : array();
		if ( $added ) {
			$this->add( $product_id, $list, $this->undo_item() );
		} elseif ( 'toggle' === $mode ) {
			$this->remove_everywhere( $product_id ); // A button press removes it from every list.
		} else {
			$this->remove( $product_id, $list ); // The table removes it from its own list.
		}
		$text = $added
			? (string) $this->opt( 'wishlist-product-added-notification-text', __( 'Product added to your wishlist.', 'shopglut' ) )
			: (string) $this->opt( 'wishlist-product-removed-notification-text', __( 'Product removed from your wishlist.', 'shopglut' ) );
		wp_send_json_success(
			array(
				'added'   => $added,
				'id'      => $product_id,
				'in_any'  => $this->has( $product_id ),
				'count'   => count( $this->all_ids() ),
				'item'    => $added ? null : $before,
				'message' => self::placeholders( $text, $product ),
			)
		);
	}

	/**
	 * AJAX: the visitor's wishlist IDs and count (cache-safe button states).
	 *
	 * @return void
	 */
	public function ajax_state() {
		$ids = $this->all_ids();
		wp_send_json_success(
			array(
				'ids'   => $ids,
				'count' => count( $ids ),
			)
		);
	}

	/**
	 * AJAX: change an item's quantity.
	 *
	 * @return void
	 */
	public function ajax_qty() {
		$this->check_request();
		$id    = absint( self::post( 'product_id', '0' ) );
		$list  = $this->request_list();
		$items = $this->items( $list );
		if ( ! isset( $items[ $id ] ) ) {
			wp_send_json_error();
		}
		$items[ $id ]['q'] = max( 1, min( 9999, absint( self::post( 'qty', '1' ) ) ) );
		$this->store( $items, $list );
		wp_send_json_success( array( 'qty' => $items[ $id ]['q'] ) );
	}

	/**
	 * AJAX: table actions. op = cart (add IDs to the cart) | remove | empty.
	 *
	 * @return void
	 */
	public function ajax_bulk() {
		$this->check_request();
		$op      = sanitize_key( self::post( 'op' ) );
		$context = sanitize_key( self::post( 'context', 'page' ) );
		$list    = $this->request_list();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in check_request().
		$ids  = isset( $_POST['ids'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) ) : array();
		$qtys = array_map( 'absint', explode( ',', self::post( 'qtys' ) ) );

		if ( 'empty' === $op ) {
			foreach ( array_keys( $this->items( $list ) ) as $id ) {
				$this->remove( $id, $list );
			}
			wp_send_json_success( array( 'count' => count( $this->all_ids() ), 'reload' => true ) );
		}
		if ( 'remove' === $op ) {
			foreach ( $ids as $id ) {
				$this->remove( $id, $list );
			}
			wp_send_json_success( array( 'count' => count( $this->all_ids() ), 'removed' => array_values( $ids ) ) );
		}
		if ( 'cart' !== $op && '' !== $op ) {
			/**
			 * Other actions of the bulk menu (Pro: "move-{list}"). Send the JSON response to handle one.
			 *
			 * @param string $op   Action.
			 * @param int[]  $ids  Items.
			 * @param string $list List the items are in.
			 */
			do_action( 'shopglut_wishlist_bulk', $op, $ids, $list );
		}
		if ( 'cart' !== $op || ! $ids || ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'Nothing to do.', 'shopglut' ) ) );
		}

		$added  = array();
		$failed = array();
		$remove = 'account' === $context ? $this->on( 'wishlist-account-remove-if-add-to-cart', true ) : false;
		$gone   = $remove || $this->on( 'wishlist-remove-if-add-to-cart', false ); // The second is done by remove_after_add_to_cart().
		$stored = $this->items( $list );
		foreach ( array_values( $ids ) as $i => $id ) {
			$product = wc_get_product( $id );
			$qty     = isset( $qtys[ $i ] ) && $qtys[ $i ] ? $qtys[ $i ] : ( isset( $stored[ $id ] ) ? $stored[ $id ]['q'] : 1 );
			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
				$failed[] = $id;
				continue;
			}
			$key = false;
			if ( $product->is_type( 'variation' ) ) {
				$attrs = $product->get_variation_attributes();
				if ( in_array( '', $attrs, true ) ) {
					$failed[] = $id; // "Any …" attribute: the customer has to choose on the product page.
					continue;
				}
				$key = WC()->cart->add_to_cart( $product->get_parent_id(), $qty, $id, $attrs );
			} elseif ( $product->is_type( 'simple' ) ) {
				$key = WC()->cart->add_to_cart( $id, $qty );
			}
			if ( $key ) {
				$added[] = $id;
				if ( $remove ) {
					$this->remove( $id, $list );
				}
			} else {
				$failed[] = $id;
			}
		}
		wc_clear_notices();
		$after    = $this->opt( 'wishlist-after-add-to-cart', 'stay' );
		$redirect = '';
		if ( $added && 'cart' === $after ) {
			$redirect = wc_get_cart_url();
		} elseif ( $added && 'checkout' === $after ) {
			$redirect = wc_get_checkout_url();
		}
		if ( 'buy' === self::post( 'go' ) && $added ) {
			$redirect = wc_get_checkout_url();
		}
		$message = $added
			/* translators: %d: number of products */
			? sprintf( _n( '%d product added to your cart.', '%d products added to your cart.', count( $added ), 'shopglut' ), count( $added ) )
			: __( 'These products could not be added to the cart. Open them to choose their options.', 'shopglut' );
		if ( $added && $failed ) {
			$message .= ' ' . __( 'Some products need their options chosen on the product page.', 'shopglut' );
		}
		wp_send_json_success(
			array(
				'added'    => $added,
				'failed'   => $failed,
				'removed'  => $gone ? $added : array(),
				'count'    => count( $this->all_ids() ),
				'message'  => $message,
				'redirect' => $redirect,
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Buttons
	 * ------------------------------------------------------------------- */

	/**
	 * Page context of a button: product (single product page), shop or archive.
	 *
	 * @param bool $loop In a product list.
	 * @return string
	 */
	private static function context( $loop ) {
		if ( ! $loop ) {
			return 'product';
		}
		return ( is_product_taxonomy() ) ? 'archive' : 'shop';
	}

	/**
	 * Whether buttons show in a context (archive pages can be limited to categories or tags).
	 *
	 * @param string $context product | shop | archive.
	 * @return bool
	 */
	private function context_enabled( $context ) {
		if ( ! $this->on( 'wishlist-enable-' . ( 'product' === $context ? 'product' : $context ) . '-page', true ) ) {
			return false;
		}
		if ( 'archive' !== $context ) {
			return true;
		}
		$which = $this->opt( 'wishlist-archive-select-cat-option', 'all-categories' );
		$term  = get_queried_object();
		if ( 'select-category' === $which ) {
			return $term instanceof WP_Term && in_array( (string) $term->term_id, array_map( 'strval', (array) $this->opt( 'wishlist-archive-select-category', array() ) ), true );
		}
		if ( 'select-tag' === $which ) {
			return $term instanceof WP_Term && in_array( (string) $term->term_id, array_map( 'strval', (array) $this->opt( 'wishlist-archive-select-tag', array() ) ), true );
		}
		return true;
	}

	/**
	 * Hook every place a button can go. The store theme or the template of the page decides the position,
	 * which is only known while the page is shown, so each place checks it before printing.
	 *
	 * @return void
	 */
	private function hook_buttons() {
		$single = array(
			'before-title'       => array( 'woocommerce_single_product_summary', 4 ),
			'after-title'        => array( 'woocommerce_single_product_summary', 6 ),
			'after-price'        => array( 'woocommerce_single_product_summary', 11 ),
			'after-excerpt'      => array( 'woocommerce_single_product_summary', 21 ),
			'before-cart'        => array( 'woocommerce_before_add_to_cart_form', 10 ),
			'after-cart'         => array( 'woocommerce_after_add_to_cart_form', 10 ),
			'after-product-meta' => array( 'woocommerce_product_meta_end', 10 ),
			'on-image'           => array( 'woocommerce_before_single_product_summary', 21 ),
		);
		foreach ( $single as $position => $hook ) {
			add_action(
				$hook[0],
				function () use ( $position ) {
					$this->single_button( $position );
				},
				$hook[1]
			);
		}
		// WooCommerce prints no cart form for a product that is sold out or has no price: the button goes in its place.
		foreach ( array( 'simple', 'external', 'grouped', 'variable' ) as $type ) {
			add_action(
				'woocommerce_' . $type . '_add_to_cart',
				function () {
					$this->single_button( 'before-cart' );
					$this->single_button( 'after-cart' );
				},
				40
			);
		}
		// Block themes: the summary hooks do not run, so the title, price, meta and gallery blocks carry the button.
		foreach ( array_keys( self::single_blocks() ) as $block ) {
			add_filter( 'render_block_' . $block, array( $this, 'block_single' ), 10, 3 );
		}

		add_filter( 'render_block_data', array( $this, 'enter_block' ) );
		add_filter( 'render_block', array( $this, 'leave_block' ), 10, 2 );
		add_action( 'woocommerce_after_shop_loop_item', array( $this, 'loop_button_before' ), 9 );
		add_action( 'woocommerce_after_shop_loop_item', array( $this, 'loop_button_after' ), 11 );
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'loop_button_image' ), 11 );
		add_filter( 'render_block_woocommerce/product-button', array( $this, 'block_loop_button' ), 10, 3 );
		add_filter( 'render_block_woocommerce/product-image', array( $this, 'block_loop_image' ), 10, 3 );
	}

	/**
	 * Blocks of a block theme's single product page and the positions each one serves.
	 *
	 * @return array Block name => positions.
	 */
	private static function single_blocks() {
		return array(
			'core/post-title'                   => array( 'before-title', 'after-title' ),
			'woocommerce/product-price'         => array( 'after-price' ),
			'core/post-excerpt'                 => array( 'after-excerpt' ),
			'woocommerce/product-meta'          => array( 'after-product-meta' ),
			'woocommerce/product-image-gallery' => array( 'on-image' ),
			'woocommerce/product-gallery'       => array( 'on-image' ),
		);
	}

	/**
	 * Legacy (classic PHP) WooCommerce templates rendering inside a block theme.
	 *
	 * @var int
	 */
	private $legacy = 0;

	/**
	 * Related, upsell and cross-sell blocks rendering now.
	 *
	 * @var int
	 */
	private $related = 0;

	/**
	 * Whether a block lists related products, upsells or cross-sells.
	 *
	 * @param array $block Block.
	 * @return bool
	 */
	private static function is_related_block( $block ) {
		$name = isset( $block['blockName'] ) ? $block['blockName'] : '';
		if ( 'woocommerce/related-products' === $name ) {
			return true;
		}
		return 'woocommerce/product-collection' === $name && isset( $block['attrs']['collection'] ) && preg_match( '#/(related|upsells|cross-sells)$#', (string) $block['attrs']['collection'] );
	}

	/**
	 * Block starts rendering.
	 *
	 * @param array $block Block.
	 * @return array
	 */
	public function enter_block( $block ) {
		if ( isset( $block['blockName'] ) && 'woocommerce/legacy-template' === $block['blockName'] ) {
			++$this->legacy;
		}
		if ( self::is_related_block( (array) $block ) ) {
			++$this->related;
		}
		return $block;
	}

	/**
	 * Block finished rendering.
	 *
	 * @param string $html  HTML.
	 * @param array  $block Block.
	 * @return string
	 */
	public function leave_block( $html, $block ) {
		if ( isset( $block['blockName'] ) && 'woocommerce/legacy-template' === $block['blockName'] && $this->legacy > 0 ) {
			--$this->legacy;
		}
		if ( self::is_related_block( (array) $block ) && $this->related > 0 ) {
			--$this->related;
		}
		return $html;
	}

	/**
	 * Whether classic product-list hooks should print (block themes use the product blocks instead).
	 *
	 * @return bool
	 */
	private function classic_loop() {
		// ShopGlut's own page templates also draw WooCommerce's PHP product lists (related, upsells).
		return ! wp_is_block_theme() || $this->legacy > 0 || ( class_exists( 'ShopGlut_Legacy_Template' ) && ShopGlut_Legacy_Template::$depth > 0 );
	}

	/**
	 * Whether a product gets a button (out-of-stock products can be left out).
	 *
	 * @param WC_Product|int $product Product.
	 * @return bool
	 */
	private function product_allowed( $product ) {
		$product = $product instanceof WC_Product ? $product : wc_get_product( $product );
		if ( ! $product ) {
			return false;
		}
		if ( $this->on( 'wishlist-general-outofstock', false ) && ! $product->is_in_stock() ) {
			return false;
		}
		/**
		 * Whether a product shows the wishlist button.
		 *
		 * @param bool       $show    Show.
		 * @param WC_Product $product Product.
		 */
		return (bool) apply_filters( 'shopglut_wishlist_show_button', true, $product );
	}

	/* ---------------------------------------------------------------------
	 * Areas: where a button is and what applies there
	 * ------------------------------------------------------------------- */

	/**
	 * Area of a button: product, or the kind of product list being drawn.
	 *
	 * @param bool $loop In a product list.
	 * @return string product | card_shop | card_archive | card_related | card_embedded.
	 */
	public function area( $loop ) {
		if ( ! $loop ) {
			return 'product';
		}
		$name = function_exists( 'wc_get_loop_prop' ) ? (string) wc_get_loop_prop( 'name' ) : '';
		if ( $this->related > 0 || in_array( $name, array( 'related', 'up-sells', 'cross-sells' ), true ) ) {
			return 'card_related';
		}
		$archive = is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) );
		if ( ! $archive || ( function_exists( 'wc_get_loop_prop' ) && wc_get_loop_prop( 'is_shortcode' ) ) ) {
			return 'card_embedded';
		}
		return $this->archive_area();
	}

	/**
	 * Area of the main product list of a shop page.
	 *
	 * @return string card_shop | card_archive.
	 */
	public function archive_area() {
		return is_product_taxonomy() ? 'card_archive' : 'card_shop';
	}

	/**
	 * What applies in an area: store settings, changed by the store theme and the template of the page.
	 *
	 * @param string $area Area.
	 * @return array area, context (store settings used), enabled, position, set (theme and template values).
	 */
	public function view( $area ) {
		$context = self::context( 'product' !== $area );
		$set     = ShopGlut_Presentation::get( 'wishlist', $area );
		$state   = isset( $set['state'] ) ? $set['state'] : '';
		return array(
			'area'     => $area,
			'context'  => $context,
			'enabled'  => $state ? 'on' === $state : $this->context_enabled( $context ),
			'position' => isset( $set['position'] ) ? $set['position'] : $this->position( $context ),
			'set'      => $set,
		);
	}

	/**
	 * The button for one place, when this is the chosen place. The only way buttons are put on pages
	 * by themselves (the shortcode and block are placed by hand).
	 *
	 * @param WC_Product|int $product Product.
	 * @param array          $view    From view().
	 * @param string         $slot    Position of this place.
	 * @param string         $class   Extra CSS class.
	 * @return string
	 */
	public function render( $product, $view, $slot, $class = '' ) {
		// On a page design only the design's own wishlist places print (see ShopGlut_Slots).
		if ( ShopGlut_Slots::held( 'wishlist' ) || $view['position'] !== $slot || ! $view['enabled'] || ! $this->product_allowed( $product ) ) {
			return '';
		}
		$view['class'] = $class;
		$id            = $product instanceof WC_Product ? $product->get_id() : (int) $product;
		return $this->button( $id, $view['context'], 'on-image' === $slot, $view );
	}

	/**
	 * Store position of the button.
	 *
	 * @param string $context product | shop | archive.
	 * @return string
	 */
	private function position( $context ) {
		$allowed = 'product' === $context
			? array( 'before-title', 'after-title', 'after-price', 'after-excerpt', 'before-cart', 'after-cart', 'after-product-meta', 'on-image', 'shortcode' )
			: array( 'before-cart', 'after-cart', 'on-image', 'shortcode' );
		$pos     = $this->opt( 'wishlist-' . $context . '-position', 'after-cart' );
		return in_array( $pos, $allowed, true ) ? $pos : 'after-cart';
	}

	/**
	 * Main products that already got their button on this page. In block themes WooCommerce can run the
	 * classic hooks as well as the blocks, which would print it twice.
	 *
	 * @var array
	 */
	private $placed = array();

	/**
	 * Single product: print the button at one position.
	 *
	 * @param string $slot Position.
	 * @return void
	 */
	public function single_button( $slot = 'after-cart' ) {
		global $product;
		if ( ! $product instanceof WC_Product || isset( $this->placed[ $product->get_id() ] ) ) {
			return;
		}
		$button = $this->render( $product, $this->view( 'product' ), $slot );
		if ( '' !== $button ) {
			$this->placed[ $product->get_id() ] = true;
		}
		if ( '' !== $button && 'on-image' === $slot ) {
			// The script moves it onto the gallery.
			$button = '<div class="shopglut-wl-gallery-slot">' . $button . '</div>';
		}
		echo $button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
	}

	/**
	 * Single product in a block theme: next to the title, price, excerpt or meta block, or on the gallery,
	 * of the main product.
	 *
	 * @param string   $html     Block HTML.
	 * @param array    $block    Block.
	 * @param WP_Block $instance Instance.
	 * @return string
	 */
	public function block_single( $html, $block, $instance = null ) {
		if ( ! is_singular( 'product' ) || ! wp_is_block_theme() || $this->legacy > 0 || $this->related > 0 ) {
			return $html;
		}
		$id = ( $instance && isset( $instance->context['postId'] ) ) ? (int) $instance->context['postId'] : get_the_ID();
		if ( (int) get_queried_object_id() !== $id || isset( $this->placed[ $id ] ) ) {
			return $html;
		}
		$view   = $this->view( 'product' );
		$blocks = self::single_blocks();
		$name   = isset( $block['blockName'] ) ? $block['blockName'] : '';
		if ( ! isset( $blocks[ $name ] ) || ! in_array( $view['position'], $blocks[ $name ], true ) ) {
			return $html;
		}
		$button = $this->render( $id, $view, $view['position'] );
		if ( '' === $button ) {
			return $html;
		}
		$this->placed[ $id ] = true;
		if ( 'on-image' === $view['position'] ) {
			return '<div class="shopglut-wl-image-wrap">' . $html . $button . '</div>';
		}
		return 'before-title' === $view['position'] ? $button . $html : $html . $button;
	}

	/**
	 * Product lists (classic): before the add to cart button.
	 *
	 * @return void
	 */
	public function loop_button_before() {
		$this->loop_button( 'before-cart' );
	}

	/**
	 * Product lists (classic): after the add to cart button.
	 *
	 * @return void
	 */
	public function loop_button_after() {
		$this->loop_button( 'after-cart' );
	}

	/**
	 * Product lists (classic): over the product image.
	 *
	 * @return void
	 */
	public function loop_button_image() {
		$this->loop_button( 'on-image' );
	}

	/**
	 * Product lists (classic).
	 *
	 * @param string $where before-cart | after-cart | on-image.
	 * @return void
	 */
	private function loop_button( $where ) {
		global $product;
		if ( ! $product instanceof WC_Product || ! $this->classic_loop() ) {
			return;
		}
		echo $this->render( $product, $this->view( $this->area( true ) ), $where ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
	}

	/**
	 * Product lists (blocks): next to the Add to Cart button block.
	 *
	 * @param string   $html     Block HTML.
	 * @param array    $block    Block.
	 * @param WP_Block $instance Instance.
	 * @return string
	 */
	public function block_loop_button( $html, $block, $instance = null ) {
		$id = ( $instance && isset( $instance->context['postId'] ) ) ? (int) $instance->context['postId'] : 0;
		if ( ! $id ) {
			return $html;
		}
		$view = $this->view( $this->area( true ) );
		if ( ! in_array( $view['position'], array( 'before-cart', 'after-cart' ), true ) ) {
			return $html;
		}
		$button = $this->render( $id, $view, $view['position'] );
		return 'before-cart' === $view['position'] ? $button . $html : $html . $button;
	}

	/**
	 * Product lists (blocks): over the Product Image block.
	 *
	 * @param string   $html     Block HTML.
	 * @param array    $block    Block.
	 * @param WP_Block $instance Instance.
	 * @return string
	 */
	public function block_loop_image( $html, $block, $instance = null ) {
		$id = ( $instance && isset( $instance->context['postId'] ) ) ? (int) $instance->context['postId'] : 0;
		if ( ! $id || ( is_singular( 'product' ) && (int) get_queried_object_id() === $id ) ) {
			return $html;
		}
		$button = $this->render( $id, $this->view( $this->area( true ) ), 'on-image' );
		return '' === $button ? $html : '<div class="shopglut-wl-image-wrap">' . $html . $button . '</div>';
	}

	/**
	 * Button HTML.
	 *
	 * @param int    $product_id Product.
	 * @param string $context    product | shop | archive.
	 * @param bool   $on_image   Over the product image (icon only).
	 * @param array  $view       From view(): theme and template values, area and extra class. Empty: store settings.
	 * @return string
	 */
	public function button( $product_id, $context = 'product', $on_image = false, $view = array() ) {
		if ( ! $this->can_use() ) {
			return '';
		}
		$p        = 'wishlist-' . $context . '-';
		$set      = isset( $view['set'] ) ? (array) $view['set'] : array();
		$in       = $this->has( $product_id );
		$style    = $on_image ? 'only-icon' : ( $set['style'] ?? $this->opt( $p . 'option', 'button-with-icon' ) );
		$text     = (string) ( $set['button_text'] ?? $this->opt( $p . 'button-text', __( 'Add to wishlist', 'shopglut' ) ) );
		$text_in  = (string) ( $set['added_text'] ?? $this->opt( $p . 'button-text-after-added', __( 'In your wishlist', 'shopglut' ) ) );
		$icon     = $this->icon_html( (string) $this->opt( $p . 'icon', 'heart' ), 'wishlist-custom-icon', 'off' );
		$icon_in  = $this->icon_html( (string) $this->opt( $p . 'added-icon', 'heart-solid' ), 'wishlist-custom-icon-added', 'on' );
		$icon_pos = $set['icon_position'] ?? $this->opt( $p . 'icon-position', 'text-left' );
		$second   = $this->opt( $p . 'second-click', 'remove-wishlist' );
		$product  = wc_get_product( $product_id );
		$variable = 'product' === $context && $product && $product->is_type( 'variable' ) && $this->on( 'wishlist-variations', true );

		$label = '<span class="shopglut-wl-text" data-off="' . esc_attr( $text ) . '" data-on="' . esc_attr( $text_in ) . '">' . esc_html( $in ? $text_in : $text ) . '</span>';
		$icons = '<span class="shopglut-wl-icons">' . $icon . $icon_in . '</span>';
		if ( 'only-icon' === $style ) {
			$inner = $icons . '<span class="screen-reader-text">' . esc_html( $text ) . '</span>';
		} elseif ( 'only-button' === $style ) {
			$inner = $label;
		} else {
			$inner = 'text-right' === $icon_pos ? $label . $icons : $icons . $label;
		}
		$classes = trim( (string) $this->opt( 'wishlist-button-classes', '' ) . ' ' . (string) ( $view['class'] ?? '' ) );
		if ( ! empty( $view['area'] ) ) {
			$classes = trim( $classes . ' shopglut-wl-area-' . $view['area'] );
		}
		// Themes give the heart on a photo a colour of their own; one chosen in the settings of a design wins.
		if ( ! empty( $set['icon_color'] ) ) {
			$classes = trim( $classes . ' has-icon-color' );
		}
		$html    = sprintf(
			'<button type="button" class="shopglut-wl-btn shopglut-wl-btn--%1$s shopglut-wl-btn--%2$s%3$s%4$s%5$s" data-product="%6$d"%7$s data-second="%8$s" aria-pressed="%9$s" title="%10$s"%12$s>%11$s</button>',
			esc_attr( $context ),
			esc_attr( $style ),
			$on_image ? ' shopglut-wl-btn--on-image' : '',
			$in ? ' is-added' : '',
			$classes ? ' ' . esc_attr( $classes ) : '',
			(int) $product_id,
			$variable ? ' data-parent="' . (int) $product_id . '"' : '',
			esc_attr( $second ),
			$in ? 'true' : 'false',
			esc_attr( $in ? $text_in : $text ),
			$inner,
			self::color_style( $set )
		);
		$show_count = isset( $set['show_count'] ) ? 'yes' === $set['show_count'] : $this->on( 'wishlist-show-product-count', false );
		if ( 'product' === $context && $show_count ) {
			$count = (int) get_post_meta( $product_id, self::COUNT, true );
			if ( $count > 0 ) {
				$html .= '<span class="shopglut-wl-popularity">' . esc_html( str_replace( '{count}', number_format_i18n( $count ), (string) $this->opt( 'wishlist-product-count-text', __( '{count} people added this to their wishlist', 'shopglut' ) ) ) ) . '</span>';
			}
		}
		/**
		 * Wishlist button HTML.
		 *
		 * @param string $html       HTML.
		 * @param int    $product_id Product.
		 * @param string $context    product | shop | archive.
		 */
		return (string) apply_filters( 'shopglut_wishlist_button_html', $html, $product_id, $context );
	}

	/**
	 * Colors of a theme or template, on the button itself (already checked against the color pattern).
	 *
	 * @param array $set Theme and template values.
	 * @return string style attribute or ''.
	 */
	private static function color_style( $set ) {
		$css = '';
		if ( ! empty( $set['bg_color'] ) ) {
			$css .= 'background:' . $set['bg_color'] . ';';
		}
		if ( ! empty( $set['text_color'] ) ) {
			$css .= 'color:' . $set['text_color'] . ';';
		}
		if ( ! empty( $set['icon_color'] ) ) {
			$css .= '--sgwl-icon:' . $set['icon_color'] . ';--sgwl-shop-icon:' . $set['icon_color'] . ';--sgwl-archive-icon:' . $set['icon_color'] . ';';
		}
		return $css ? ' style="' . esc_attr( $css ) . '"' : '';
	}

	/**
	 * Button icon: an uploaded image when set, else the chosen icon.
	 *
	 * @param string $classes Icon classes.
	 * @param string $upload  Option of the uploaded image.
	 * @param string $state   off | on.
	 * @return string
	 */
	private function icon_html( $classes, $upload, $state ) {
		$url = (string) $this->opt( $upload, '' );
		if ( 'on' === $state && '' === $url ) {
			$url = (string) $this->opt( 'wishlist-custom-icon', '' ); // Same picture in both states, the added state is shown by the class.
		}
		if ( '' !== $url ) {
			return '<span class="shopglut-ic shopglut-wl-ic shopglut-wl-ic--' . esc_attr( $state ) . ' shopglut-wl-ic--img"><img src="' . esc_url( $url ) . '" alt="" width="18" height="18"></span>';
		}
		return self::icon( $classes, 'shopglut-wl-ic shopglut-wl-ic--' . $state, 'on' === $state ? 'heart-solid' : 'heart' );
	}

	/**
	 * An icon of the settings picker.
	 *
	 * @param string $value    Saved value.
	 * @param string $class    Extra classes.
	 * @param string $fallback Icon for an empty or unknown value.
	 * @return string
	 */
	private static function icon( $value, $class = '', $fallback = 'heart' ) {
		static $icons = null;
		if ( null === $icons ) {
			$icons = require dirname( __DIR__ ) . '/settings/icons.php';
		}
		$key = self::icon_key( $value, $fallback, $icons );
		return '<span class="shopglut-ic shopglut-ic-' . esc_attr( $key ) . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" aria-hidden="true">' . $icons[ $key ]['svg'] . '</span>';
	}

	/**
	 * Key of an icon. Older versions saved Font Awesome classes ("fa-regular fa-heart") or Dashicons.
	 *
	 * @param string $value    Saved value.
	 * @param string $fallback Icon for an empty or unknown value.
	 * @param array  $icons    Icons.
	 * @return string
	 */
	public static function icon_key( $value, $fallback, $icons ) {
		$value = (string) $value;
		if ( isset( $icons[ $value ] ) ) {
			return $value;
		}
		if ( preg_match( '/\bfa-(?!solid\b|regular\b|brands\b)([a-z0-9-]+)/', $value, $m ) ) {
			$solid = false === strpos( $value, 'fa-regular' ) && 'heart' !== $fallback;
			if ( $solid && isset( $icons[ $m[1] . '-solid' ] ) ) {
				return $m[1] . '-solid';
			}
			if ( isset( $icons[ $m[1] ] ) ) {
				return $m[1];
			}
		}
		return $fallback;
	}

	/**
	 * [shopglut_wishlist_button id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function button_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts );
		$id   = $atts['id'] ? absint( $atts['id'] ) : get_the_ID();
		return $id && 'product' === get_post_type( $id ) && $this->product_allowed( $id ) ? $this->button( $id, 'product' ) : '';
	}

	/* ---------------------------------------------------------------------
	 * Counter / menu
	 * ------------------------------------------------------------------- */

	/**
	 * Counter link HTML.
	 *
	 * @param string $class Extra class.
	 * @return string
	 */
	private function counter( $class = '' ) {
		if ( ! $this->can_use() ) {
			return '';
		}
		$count     = count( $this->all_ids() );
		$show_text = $this->on( 'wishlist-page-menu-button-show-text', false );
		$text      = (string) $this->opt( 'wishlist-menu-btn-text', __( 'Wishlist', 'shopglut' ) );
		$hide      = $this->on( 'wishlist-page-menu-button-hide-empty-counter', false ) && ! $count;
		$bubble    = $this->on( 'wishlist-page-menu-button-show-counter', true )
			? '<span class="shopglut-wl-count"' . ( $this->on( 'wishlist-page-menu-button-hide-empty-counter', false ) ? ' data-hide-empty' : '' ) . ( $hide ? ' hidden' : '' ) . '>' . (int) $count . '</span>'
			: '';
		$mini = $this->opt( 'wishlist-mini', 'off' );
		return '<a class="shopglut-wl-counter ' . esc_attr( $class ) . '" href="' . esc_url( $this->page_url() ) . '"' . ( 'off' !== $mini ? ' data-mini="' . esc_attr( $mini ) . '"' : '' ) . '>'
			. self::icon( (string) $this->opt( 'wishlist-menu-btn-icon', 'heart' ) )
			. ( $show_text ? '<span class="shopglut-wl-counter-text">' . esc_html( $text ) . '</span>' : '<span class="screen-reader-text">' . esc_html( $text ) . '</span>' )
			. $bubble . '</a>';
	}

	/**
	 * What the script changes in the wishlist link a theme draws in its own header: only what the store chose.
	 *
	 * @return array
	 */
	private function theme_counter() {
		$icon = (string) $this->opt( 'wishlist-menu-btn-icon', 'heart' );
		return array(
			'icon'      => 'heart' === $icon ? '' : self::icon( $icon ),
			'text'      => $this->on( 'wishlist-page-menu-button-show-text', false ) ? (string) $this->opt( 'wishlist-menu-btn-text', __( 'Wishlist', 'shopglut' ) ) : '',
			'hideEmpty' => $this->on( 'wishlist-page-menu-button-hide-empty-counter', false ),
		);
	}

	/**
	 * Whether a theme may draw the wishlist link in its header: allowed for this visitor, and not switched off.
	 *
	 * @return bool
	 */
	public function in_header() {
		return $this->can_use() && $this->on( 'wishlist-enable-menu-btn', true );
	}

	/**
	 * [shopglut_wishlist_counter].
	 *
	 * @return string
	 */
	public function counter_shortcode() {
		return $this->counter();
	}

	/**
	 * Classic menus: add the counter to the primary (first) menu location.
	 *
	 * @param string   $items HTML.
	 * @param stdClass $args  Menu args.
	 * @return string
	 */
	public function classic_menu_item( $items, $args ) {
		$locations = array_keys( get_nav_menu_locations() );
		if ( empty( $args->theme_location ) || ! $locations || $args->theme_location !== $locations[0] ) {
			return $items;
		}
		$counter = $this->counter();
		return '' !== $counter ? $items . '<li class="menu-item shopglut-wl-menu-item">' . $counter . '</li>' : $items;
	}

	/**
	 * Block themes: add the counter to the first Navigation block of the header.
	 *
	 * @param string $html Block HTML.
	 * @return string
	 */
	public function block_menu_item( $html ) {
		static $done = false;
		if ( $done || ! $this->can_use() || false === strpos( $html, 'wp-block-navigation__container' ) ) {
			return $html;
		}
		$pos = strrpos( $html, '</ul>' );
		if ( false === $pos ) {
			return $html;
		}
		$done = true;
		return substr( $html, 0, $pos ) . '<li class="wp-block-navigation-item shopglut-wl-menu-item">' . $this->counter( 'wp-block-navigation-item__content' ) . '</li>' . substr( $html, $pos );
	}

	/* ---------------------------------------------------------------------
	 * Wishlist page
	 * ------------------------------------------------------------------- */

	/**
	 * Customer of a share key.
	 *
	 * @param string $key Share key.
	 * @return int User ID (0 = none).
	 */
	public static function user_by_key( $key ) {
		if ( '' === $key ) {
			return 0;
		}
		$users = get_users(
			array(
				'meta_key'   => self::KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'number'     => 1,
				'fields'     => 'ID',
			)
		);
		return $users ? (int) $users[0] : 0;
	}

	/**
	 * Share key of a customer (created on first use).
	 *
	 * @param int $user_id User.
	 * @return string
	 */
	public static function user_key( $user_id ) {
		$key = (string) get_user_meta( $user_id, self::KEY, true );
		if ( '' === $key ) {
			$key = strtolower( wp_generate_password( 16, false ) );
			update_user_meta( $user_id, self::KEY, $key );
		}
		return $key;
	}

	/**
	 * What the page shows: the visitor's own list, or a shared one (?wishlist=KEY[&wl=LIST] or ?wishlist_items=1,2).
	 *
	 * @return array { items, shared, list, owner, blocked }
	 */
	private function page_items() {
		$view = array(
			'items'   => array(),
			'shared'  => false,
			'list'    => '',
			'owner'   => 0,
			'blocked' => false,
		);
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only view of a shared list.
		if ( ! empty( $_GET['wishlist'] ) ) {
			$owner = self::user_by_key( sanitize_key( wp_unslash( $_GET['wishlist'] ) ) );
			$list  = isset( $_GET['wl'] ) ? sanitize_key( wp_unslash( $_GET['wl'] ) ) : '';
			if ( $owner && $owner !== get_current_user_id() ) {
				/**
				 * Whether the visitor may view another customer's list (Pro: list privacy).
				 *
				 * @param bool   $can   Default: the "Display others' wishlist" setting (default list only).
				 * @param int    $owner Owner.
				 * @param string $list  List ('' = default).
				 */
				$can = (bool) apply_filters( 'shopglut_wishlist_can_view', '' === $list && $this->on( 'wishlist-enable-other-wishlist', true ), $owner, $list );
				if ( ! $can ) {
					$view['blocked'] = true;
					return $view;
				}
				$view['items']  = self::user_items( $owner, $list );
				$view['shared'] = true;
				$view['list']   = $list;
				$view['owner']  = $owner;
				return $view;
			}
		}
		if ( ! empty( $_GET['wishlist_items'] ) ) {
			$ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['wishlist_items'] ) ) ) ) );
			$own = array_keys( $this->items() );
			sort( $own );
			$cmp = $ids;
			sort( $cmp );
			if ( $cmp !== $own ) {
				if ( ! $this->on( 'wishlist-enable-other-wishlist', true ) ) {
					$view['blocked'] = true;
					return $view;
				}
				$view['items']  = self::normalize( array_fill_keys( array_slice( $ids, 0, 100 ), 0 ) );
				$view['shared'] = true;
				return $view;
			}
		}
		// phpcs:enable
		/**
		 * List shown on the wishlist page ('' = default; Pro reads ?wl=).
		 *
		 * @param string $list List.
		 */
		$view['list']  = is_user_logged_in() ? (string) apply_filters( 'shopglut_wishlist_current_list', '' ) : '';
		$view['items'] = $this->items( $view['list'] );
		return $view;
	}

	/**
	 * Share URL of a visitor's list.
	 *
	 * @param string $list List.
	 * @return string
	 */
	public function share_url( $list = '' ) {
		if ( is_user_logged_in() ) {
			$args = array( 'wishlist' => self::user_key( get_current_user_id() ) );
			if ( '' !== $list ) {
				$args['wl'] = $list;
			}
			return add_query_arg( $args, $this->page_url() );
		}
		return add_query_arg( 'wishlist_items', implode( ',', array_keys( $this->items() ) ), $this->page_url() );
	}

	/**
	 * Table columns of a context, in the chosen order.
	 *
	 * @param string $context page | account.
	 * @return array key => label
	 */
	private function columns( $context ) {
		$labels = array(
			'product-image'             => '',
			'product-name'              => __( 'Product', 'shopglut' ),
			'product-price'             => __( 'Price', 'shopglut' ),
			'product-quantity'          => __( 'Quantity', 'shopglut' ),
			'product-availability'      => __( 'Stock', 'shopglut' ),
			'product-discount-info'     => __( 'Discount', 'shopglut' ),
			'product-review'            => __( 'Rating', 'shopglut' ),
			'product-short-description' => __( 'Description', 'shopglut' ),
			'product-sku'               => __( 'SKU', 'shopglut' ),
			'product-date-added'        => __( 'Added', 'shopglut' ),
			'product-urgency'           => '',
			'product-add-to-cart'       => '',
			'product-checkout'          => '',
		);
		$defaults = array( 'product-image', 'product-name', 'product-price', 'product-availability', 'product-date-added', 'product-add-to-cart' );
		$saved    = $this->opt( 'account' === $context ? 'wishlist-account-table-sort' : 'wishlist-table-sort', array() );
		$columns  = array();
		if ( is_array( $saved ) && $saved ) {
			foreach ( $saved as $field => $on ) {
				$key = preg_replace( '/^wishlist-page-show-/', '', (string) $field );
				if ( ! $on ) {
					continue;
				}
				if ( isset( $labels[ $key ] ) ) {
					$columns[ $key ] = $labels[ $key ];
				} elseif ( taxonomy_exists( wc_attribute_taxonomy_name( $key ) ) ) {
					$columns[ 'attr:' . $key ] = wc_attribute_label( wc_attribute_taxonomy_name( $key ) );
				}
			}
		} else {
			foreach ( $defaults as $key ) {
				$columns[ $key ] = $labels[ $key ];
			}
		}
		$columns['product-name'] = $labels['product-name']; // The name is always shown.
		/**
		 * Wishlist table columns (key => label). Print custom columns on shopglut_wishlist_cell.
		 *
		 * @param array  $columns Columns.
		 * @param string $context page | account.
		 */
		return (array) apply_filters( 'shopglut_wishlist_columns', $columns, $context );
	}

	/**
	 * Price change since the product was added: '', 'down' or 'up'.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $item    Item.
	 * @return string
	 */
	private function price_change( $product, $item ) {
		$mode = $this->opt( 'wishlist-price-change-notice', 'decrease' );
		if ( 'off' === $mode || '' === $item['p'] || '' === $product->get_price() ) {
			return '';
		}
		$now = (float) $product->get_price();
		if ( $now < $item['p'] - 0.001 && in_array( $mode, array( 'decrease', 'both' ), true ) ) {
			return 'down';
		}
		if ( $now > $item['p'] + 0.001 && in_array( $mode, array( 'increase', 'both' ), true ) ) {
			return 'up';
		}
		return '';
	}

	/**
	 * Print one cell.
	 *
	 * @param string     $key     Column.
	 * @param WC_Product $product Product.
	 * @param array      $item    Item.
	 * @param array      $view    Page view.
	 * @return void
	 */
	private function cell( $key, $product, $item, $view ) {
		$id = $product->get_id();
		switch ( $key ) {
			case 'product-image':
				echo '<a href="' . esc_url( $product->get_permalink() ) . '">' . wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail' ) ) . '</a>';
				break;
			case 'product-name':
				echo '<a class="shopglut-wl-name" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $product->get_name() ) . '</a>';
				if ( '' !== $item['n'] && $view['shared'] ) {
					echo '<span class="shopglut-wl-note-text">' . esc_html( $item['n'] ) . '</span>';
				}
				break;
			case 'product-price':
				echo wp_kses_post( $product->get_price_html() );
				$change = $this->price_change( $product, $item );
				if ( $change ) {
					$was = wp_strip_all_tags( wc_price( $item['p'] ) );
					/* translators: %s: price when the product was added */
					$text = 'down' === $change ? sprintf( __( 'Price dropped (was %s)', 'shopglut' ), $was ) : sprintf( __( 'Price went up (was %s)', 'shopglut' ), $was );
					echo '<span class="shopglut-wl-price-change is-' . esc_attr( $change ) . '">' . esc_html( $text ) . '</span>';
				}
				break;
			case 'product-quantity':
				if ( $view['shared'] ) {
					echo (int) $item['q'];
				} else {
					echo '<input type="number" class="shopglut-wl-qty" min="1" step="1" value="' . (int) $item['q'] . '" data-product="' . (int) $id . '" aria-label="' . esc_attr__( 'Quantity', 'shopglut' ) . '">';
				}
				break;
			case 'product-availability':
				echo '<span class="shopglut-wl-stock ' . ( $product->is_in_stock() ? 'in' : 'out' ) . '">' . ( $product->is_in_stock() ? esc_html__( 'In stock', 'shopglut' ) : esc_html__( 'Out of stock', 'shopglut' ) ) . '</span>';
				break;
			case 'product-discount-info':
				$regular = (float) $product->get_regular_price();
				$sale    = (float) $product->get_price();
				if ( $product->is_on_sale() && $regular > 0 && $sale < $regular ) {
					/* translators: %d: discount percent */
					echo '<span class="shopglut-wl-discount">' . esc_html( sprintf( __( '%d%% off', 'shopglut' ), round( ( $regular - $sale ) / $regular * 100 ) ) ) . '</span>';
				} else {
					echo '&ndash;';
				}
				break;
			case 'product-review':
				$rating = (float) $product->get_average_rating();
				echo $rating ? wp_kses_post( wc_get_rating_html( $rating, $product->get_rating_count() ) ) : '&ndash;';
				break;
			case 'product-short-description':
				$desc = $product->get_short_description() ? $product->get_short_description() : ( $product->get_parent_id() ? get_post_field( 'post_excerpt', $product->get_parent_id() ) : '' );
				echo esc_html( wp_trim_words( wp_strip_all_tags( (string) $desc ), 18 ) );
				break;
			case 'product-sku':
				echo $product->get_sku() ? esc_html( $product->get_sku() ) : '&ndash;';
				break;
			case 'product-date-added':
				echo $item['t'] ? esc_html( date_i18n( get_option( 'date_format' ), $item['t'] ) ) : '&ndash;';
				break;
			case 'product-urgency':
				$stock = $product->managing_stock() ? (int) $product->get_stock_quantity() : 0;
				if ( $product->is_in_stock() && $stock > 0 && $stock <= (int) $this->opt( 'wishlist-urgency-threshold', 5 ) ) {
					/* translators: %d: units left */
					echo '<span class="shopglut-wl-urgency">' . esc_html( sprintf( _n( 'Only %d left', 'Only %d left', $stock, 'shopglut' ), $stock ) ) . '</span>';
				}
				break;
			case 'product-add-to-cart':
				$this->cart_button( $product, $item );
				break;
			case 'product-checkout':
				if ( self::can_add( $product ) ) {
					echo '<button type="button" class="button shopglut-wl-buy" data-product="' . (int) $id . '">' . esc_html__( 'Buy now', 'shopglut' ) . '</button>';
				}
				break;
			default:
				if ( 0 === strpos( $key, 'attr:' ) ) {
					$name  = wc_attribute_taxonomy_name( substr( $key, 5 ) );
					$value = $product->get_attribute( $name );
					echo $value ? esc_html( $value ) : '&ndash;';
					break;
				}
				/**
				 * Print a custom column's cell.
				 *
				 * @param string     $key     Column.
				 * @param WC_Product $product Product.
				 * @param array      $item    Item.
				 * @param array      $view    Page view (items, shared, list, owner).
				 */
				do_action( 'shopglut_wishlist_cell', $key, $product, $item, $view );
		}
	}

	/**
	 * Whether a wishlist item can go straight to the cart.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	private static function can_add( $product ) {
		if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return false;
		}
		if ( $product->is_type( 'variation' ) ) {
			return ! in_array( '', $product->get_variation_attributes(), true );
		}
		return $product->is_type( 'simple' );
	}

	/**
	 * Add to cart button of a row (or a link to the product when options must be chosen).
	 *
	 * @param WC_Product $product Product.
	 * @param array      $item    Item.
	 * @return void
	 */
	private function cart_button( $product, $item ) {
		$html = '';
		if ( self::can_add( $product ) ) {
			$html = '<button type="button" class="button shopglut-wl-cart" data-product="' . (int) $product->get_id() . '">' . esc_html( (string) $this->opt( 'wishlist-add-to-cart-text', __( 'Add to cart', 'shopglut' ) ) ) . '</button>';
		} elseif ( $product->is_in_stock() ) {
			$html = '<a class="button shopglut-wl-options" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $product->add_to_cart_text() ) . '</a>';
		}
		/**
		 * Add to cart button of a wishlist row (Pro: external products open in a new tab).
		 *
		 * @param string     $html    HTML.
		 * @param WC_Product $product Product.
		 * @param array      $item    Item.
		 */
		echo apply_filters( 'shopglut_wishlist_cart_button', $html, $product, $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above; filters must escape.
	}

	/**
	 * [shopglut_wishlist]: the wishlist page (also the My Account tab).
	 *
	 * @param array $atts Attributes: context (page | account).
	 * @return string
	 */
	public function page_shortcode( $atts = array() ) {
		$atts    = shortcode_atts( array( 'context' => 'page' ), $atts );
		$context = 'account' === $atts['context'] ? 'account' : 'page';
		if ( ! is_user_logged_in() && $this->on( 'wishlist-require-login', false ) ) {
			return '<div class="shopglut-wl-locked"><p>' . esc_html__( 'Please log in to see your wishlist.', 'shopglut' ) . '</p><a class="button shopglut-wl-login" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . self::icon( (string) $this->opt( 'wishlist-require-login-btn-icon', 'lock' ), '', 'lock' ) . ' ' . esc_html( (string) $this->opt( 'wishlist-require-login-btn-text', __( 'Log in', 'shopglut' ) ) ) . '</a></div>';
		}
		if ( ! $this->can_use() ) {
			return '<div class="shopglut-wl-locked"><p>' . esc_html__( 'The wishlist is not available for your account.', 'shopglut' ) . '</p></div>';
		}
		$view = $this->page_items();
		ob_start();
		$layout = 'grid' === $this->opt( 'wishlist-page-layout', 'table' ) ? 'grid' : 'table';
		/**
		 * Classes of the wishlist page wrapper (Pro: skins).
		 *
		 * @param string[] $classes Classes.
		 * @param array    $view    Page view.
		 */
		$classes = (array) apply_filters( 'shopglut_wishlist_page_classes', array( 'shopglut-wl-page', 'is-' . $layout, $view['shared'] ? 'is-shared' : '' ), $view );
		echo '<div class="' . esc_attr( implode( ' ', array_filter( $classes ) ) ) . '" data-context="' . esc_attr( $context ) . '" data-list="' . esc_attr( $view['list'] ) . '">';

		if ( $view['blocked'] ) {
			echo '<div class="shopglut-wl-empty">' . shopglut_icon( 'lock' ) . '<p>' . esc_html__( 'This wishlist is private.', 'shopglut' ) . '</p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			return (string) ob_get_clean();
		}
		if ( ! $view['shared'] && ! is_user_logged_in() && $this->on( 'wishlist-guest-notice', true ) ) {
			printf(
				'<p class="shopglut-wl-guest-notice">%1$s <a href="%2$s">%3$s</a></p>',
				esc_html( (string) $this->opt( 'wishlist-guest-notice-text', __( 'Your wishlist is saved in this browser only.', 'shopglut' ) ) ),
				esc_url( wc_get_page_permalink( 'myaccount' ) ),
				esc_html__( 'Log in to keep it on every device.', 'shopglut' )
			);
		}
		if ( $view['shared'] ) {
			$owner = $view['owner'] ? get_userdata( $view['owner'] ) : null;
			/* translators: %s: customer's first name */
			$note = $owner && $owner->first_name ? sprintf( __( 'You are viewing %s\'s wishlist.', 'shopglut' ), $owner->first_name ) : __( 'You are viewing a shared wishlist.', 'shopglut' );
			echo '<p class="shopglut-wl-shared-note">' . esc_html( $note ) . '</p>';
		}

		/**
		 * Before the wishlist table (Pro: list switcher, list title).
		 *
		 * @param array  $view    Page view (items, shared, list, owner).
		 * @param string $context page | account.
		 */
		do_action( 'shopglut_wishlist_before_table', $view, $context );

		$items = $view['items'];
		uasort(
			$items,
			static function ( $a, $b ) {
				return $b['t'] <=> $a['t'];
			}
		);
		/**
		 * Order of the items on the page (Pro: the customer's own order).
		 *
		 * @param array $items Items.
		 * @param array $view  Page view.
		 */
		$items = (array) apply_filters( 'shopglut_wishlist_page_items', $items, $view );
		$rows  = array();
		foreach ( $items as $id => $item ) {
			$product = wc_get_product( $id );
			if ( $product && ( $product->is_visible() || ( $product->is_type( 'variation' ) && 'publish' === get_post_status( $product->get_parent_id() ) ) ) ) {
				$rows[] = array( $product, $item );
			}
		}
		if ( ! $rows ) {
			echo '<div class="shopglut-wl-empty">' . shopglut_icon( 'heart' ) . '<p>' . esc_html( (string) $this->opt( 'wishlist-empty-text', __( 'Your wishlist is empty.', 'shopglut' ) ) ) . '</p><a class="button" href="' . esc_url( (string) $this->opt( 'wishlist-continue-url', wc_get_page_permalink( 'shop' ) ) ) . '">' . esc_html__( 'Return to shop', 'shopglut' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			do_action( 'shopglut_wishlist_after_table', $view, $context );
			echo '</div>';
			return (string) ob_get_clean();
		}

		$columns = $this->columns( $context );
		$bulk    = $this->on( 'wishlist-bulk-actions', true );
		$all_ids = array_map(
			static function ( $row ) {
				return $row[0]->get_id();
			},
			$rows
		);
		$per   = max( 0, (int) $this->opt( 'wishlist-per-page', 0 ) );
		$pages = $per ? (int) ceil( count( $rows ) / $per ) : 1;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- page number.
		$paged = isset( $_GET['wlp'] ) ? max( 1, min( $pages, absint( $_GET['wlp'] ) ) ) : 1;
		if ( $per ) {
			$rows = array_slice( $rows, ( $paged - 1 ) * $per, $per );
		}
		echo '<div class="shopglut-wl-all" data-ids="' . esc_attr( implode( ',', $all_ids ) ) . '" hidden></div>';
		?>
		<table class="shopglut-wl-table">
			<thead><tr>
				<?php if ( $bulk ) : ?>
					<th class="col-check"><input type="checkbox" class="shopglut-wl-check-all" aria-label="<?php esc_attr_e( 'Select all', 'shopglut' ); ?>"></th>
				<?php endif; ?>
				<?php foreach ( $columns as $key => $label ) : ?>
					<th class="col-<?php echo esc_attr( sanitize_html_class( str_replace( ':', '-', $key ) ) ); ?>"><?php echo '' !== $label ? esc_html( $label ) : ''; ?></th>
				<?php endforeach; ?>
				<?php if ( ! $view['shared'] ) : ?>
					<th class="col-remove"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'shopglut' ); ?></span></th>
				<?php endif; ?>
			</tr></thead>
			<tbody>
			<?php
			foreach ( $rows as $row ) :
				list( $product, $item ) = $row;
				$id                     = $product->get_id();
				?>
				<tr data-product="<?php echo esc_attr( $id ); ?>" data-qty="<?php echo esc_attr( $item['q'] ); ?>">
					<?php if ( $bulk ) : ?>
						<td class="col-check"><input type="checkbox" class="shopglut-wl-check" value="<?php echo esc_attr( $id ); ?>" aria-label="<?php esc_attr_e( 'Select', 'shopglut' ); ?>"></td>
					<?php endif; ?>
					<?php foreach ( array_keys( $columns ) as $key ) : ?>
						<td class="col-<?php echo esc_attr( sanitize_html_class( str_replace( ':', '-', $key ) ) ); ?>" data-title="<?php echo esc_attr( $columns[ $key ] ); ?>"><?php $this->cell( $key, $product, $item, $view ); ?></td>
					<?php endforeach; ?>
					<?php if ( ! $view['shared'] ) : ?>
						<td class="col-remove"><button type="button" class="shopglut-wl-remove" data-product="<?php echo esc_attr( $id ); ?>" aria-label="<?php esc_attr_e( 'Remove from wishlist', 'shopglut' ); ?>"><?php echo shopglut_icon( 'times' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button></td>
					<?php endif; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		if ( $pages > 1 ) {
			echo '<nav class="shopglut-wl-pagination" aria-label="' . esc_attr__( 'Wishlist pages', 'shopglut' ) . '">';
			for ( $i = 1; $i <= $pages; $i++ ) {
				echo $i === $paged ? '<span aria-current="page">' . (int) $i . '</span>' : '<a href="' . esc_url( add_query_arg( 'wlp', $i ) ) . '">' . (int) $i . '</a>';
			}
			echo '</nav>';
		}
		$this->actions_bar( $view, $bulk );
		/**
		 * After the wishlist table (Pro: totals, ask for an estimate, copy to my list).
		 *
		 * @param array  $view    Page view (items, shared, list, owner).
		 * @param string $context page | account.
		 */
		do_action( 'shopglut_wishlist_after_table', $view, $context );
		if ( ! $view['shared'] ) {
			$this->share_bar( $view['list'] );
		}
		echo '</div>';
		return (string) ob_get_clean();
	}

	/**
	 * Bulk actions and "add all to cart".
	 *
	 * @param array $view Page view.
	 * @param bool  $bulk Bulk actions on.
	 * @return void
	 */
	private function actions_bar( $view, $bulk ) {
		$actions = array();
		if ( $bulk ) {
			$actions['cart'] = __( 'Add selected to cart', 'shopglut' );
			if ( ! $view['shared'] ) {
				$actions['remove'] = __( 'Remove selected', 'shopglut' );
			}
		}
		/**
		 * Options of the bulk actions menu.
		 *
		 * @param array $actions op => label.
		 * @param array $view    Page view.
		 */
		$actions = (array) apply_filters( 'shopglut_wishlist_bulk_actions', $actions, $view );
		?>
		<div class="shopglut-wl-actions">
			<?php if ( $actions ) : ?>
				<div class="shopglut-wl-bulk">
					<select class="shopglut-wl-bulk-op" aria-label="<?php esc_attr_e( 'Bulk actions', 'shopglut' ); ?>">
						<option value=""><?php esc_html_e( 'Bulk actions', 'shopglut' ); ?></option>
						<?php foreach ( $actions as $op => $label ) : ?>
							<option value="<?php echo esc_attr( $op ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="button shopglut-wl-bulk-apply"><?php esc_html_e( 'Apply', 'shopglut' ); ?></button>
				</div>
			<?php endif; ?>
			<div class="shopglut-wl-actions-right">
				<?php if ( ! $view['shared'] && $this->on( 'wishlist-empty-button', true ) ) : ?>
					<button type="button" class="button shopglut-wl-empty-btn" data-confirm="<?php esc_attr_e( 'Remove every product from this wishlist?', 'shopglut' ); ?>"><?php esc_html_e( 'Empty wishlist', 'shopglut' ); ?></button>
				<?php endif; ?>
				<?php if ( $this->on( 'wishlist-add-all-to-cart', true ) ) : ?>
					<button type="button" class="button alt shopglut-wl-all-cart"><?php echo esc_html( (string) $this->opt( 'wishlist-add-all-text', __( 'Add all to cart', 'shopglut' ) ) ); ?></button>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Share links, QR code and print button.
	 *
	 * @param string $list List.
	 * @return void
	 */
	private function share_bar( $list = '' ) {
		/**
		 * Whether a list can be shared (Pro: not a private list). PDF and print stay: they are for the customer.
		 *
		 * @param bool   $show Show.
		 * @param string $list List.
		 */
		$share = (bool) apply_filters( 'shopglut_wishlist_show_share', '' !== $list || $this->on( 'wishlist-enable-other-wishlist', true ), $list );
		$copy  = $share && $this->on( 'wishlist-enable-copy-link', true );
		$qr    = $share && $this->on( 'wishlist-enable-share-qr', true );
		$pdf   = $this->on( 'wishlist-enable-pdf', true );
		$print = $this->on( 'wishlist-enable-print-wish', true );
		$url    = $this->share_url( $list );
		$title  = get_bloginfo( 'name' ) . ' – ' . __( 'My wishlist', 'shopglut' );
		$social = array();
		if ( $share && $this->on( 'enable-social-share', true ) ) {
			$nets = array(
				'facebook'  => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ) ),
				'twitter'   => array( 'X', 'https://twitter.com/intent/tweet?url=' . rawurlencode( $url ) . '&text=' . rawurlencode( (string) $this->opt( 'twitter-share-text', $title ) ) ),
				'whatsapp'  => array( 'WhatsApp', 'https://wa.me/?text=' . rawurlencode( $this->opt( 'whatsapp-share-text', $title ) . ' ' . $url ) ),
				'pinterest' => array( 'Pinterest', 'https://pinterest.com/pin/create/button/?url=' . rawurlencode( $url ) . '&description=' . rawurlencode( $title ) ),
				'linkedin'  => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $url ) ),
				'telegram'  => array( 'Telegram', 'https://t.me/share/url?url=' . rawurlencode( $url ) . '&text=' . rawurlencode( (string) $this->opt( 'telegram-share-text', $title ) ) ),
				'reddit'    => array( 'Reddit', 'https://www.reddit.com/submit?url=' . rawurlencode( $url ) . '&title=' . rawurlencode( $title ) ),
				'vk'        => array( 'VK', 'https://vk.com/share.php?url=' . rawurlencode( $url ) ),
				'email'     => array( __( 'Email', 'shopglut' ), 'mailto:?subject=' . rawurlencode( (string) $this->opt( 'email-share-subject', $title ) ) . '&body=' . rawurlencode( $this->opt( 'email-share-body', __( 'Have a look at my wishlist:', 'shopglut' ) ) . ' ' . $url ) ),
			);
			foreach ( $nets as $key => $net ) {
				if ( $this->on( 'enable-' . $key . '-share', in_array( $key, array( 'facebook', 'twitter', 'whatsapp', 'email' ), true ) ) ) {
					$social[ $key ] = $net;
				}
			}
		}
		if ( ! $social && ! $copy && ! $qr && ! $pdf && ! $print ) {
			return;
		}
		if ( $qr ) {
			wp_enqueue_script( 'shopglut-qrcode' ); // On any page that shows the wishlist, My Account included.
		}
		?>
		<div class="shopglut-wl-share">
			<?php if ( $social || $copy || $qr ) : ?>
				<span class="shopglut-wl-share-title"><?php echo esc_html( (string) $this->opt( 'social-share-title', __( 'Share your wishlist', 'shopglut' ) ) ); ?></span>
			<?php endif; ?>
			<div class="shopglut-wl-share-links">
				<?php foreach ( $social as $key => $net ) : ?>
					<a class="shopglut-wl-share-<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $net[1] ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( $net[0] ); ?></a>
				<?php endforeach; ?>
				<?php if ( $copy ) : ?>
					<button type="button" class="shopglut-wl-copy" data-url="<?php echo esc_url( $url ); ?>"><?php echo shopglut_icon( 'link' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Copy link', 'shopglut' ); ?></button>
				<?php endif; ?>
				<?php if ( $qr ) : ?>
					<button type="button" class="shopglut-wl-qr-btn" data-url="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'QR code', 'shopglut' ); ?></button>
				<?php endif; ?>
				<?php if ( $pdf ) : ?>
					<a class="shopglut-wl-pdf" href="<?php echo esc_url( $this->pdf_url( $list ) ); ?>" rel="nofollow"><?php echo shopglut_icon( 'receipt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'PDF', 'shopglut' ); ?></a>
				<?php endif; ?>
				<?php if ( $print ) : ?>
					<button type="button" class="shopglut-wl-print"><?php echo shopglut_icon( 'print' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Print', 'shopglut' ); ?></button>
				<?php endif; ?>
			</div>
			<div class="shopglut-wl-qr" hidden></div>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * My Account
	 * ------------------------------------------------------------------- */

	/**
	 * My Account endpoint slug.
	 *
	 * @return string
	 */
	public function endpoint() {
		$slug = sanitize_title( (string) $this->opt( 'wishlist-account-endpoint', 'wishlist' ) );
		return '' !== $slug ? $slug : 'wishlist';
	}

	/**
	 * Register the endpoint, and refresh the permalinks once when its slug changes.
	 *
	 * @return void
	 */
	public function account_endpoint() {
		// Pages only (like WooCommerce's own endpoints): at the site root "wishlist" would hide the Wishlist page.
		add_rewrite_endpoint( $this->endpoint(), EP_PAGES );
		$marker = $this->endpoint() . '|pages';
		if ( get_option( self::ENDPOINT ) !== $marker ) {
			update_option( self::ENDPOINT, $marker, false );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * WooCommerce query vars.
	 *
	 * @param array $vars Vars.
	 * @return array
	 */
	public function account_query_var( $vars ) {
		$vars[ $this->endpoint() ] = $this->endpoint();
		return $vars;
	}

	/**
	 * A share link (?wishlist=key) is not the My Account tab, which has the same name by default.
	 * WooCommerce would take it for the tab and send the visitor to the home page.
	 *
	 * @param WP $wp Request.
	 * @return void
	 */
	public function share_link_request( $wp ) {
		if ( ! empty( $_GET[ $this->endpoint() ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only its presence.
			unset( $wp->query_vars[ $this->endpoint() ] );
		}
	}

	/**
	 * Add the tab before Logout.
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public function account_menu_item( $items ) {
		if ( ! $this->can_use() ) {
			return $items;
		}
		$label = (string) $this->opt( 'wishlist-page-account-page-name', __( 'My Wishlist', 'shopglut' ) );
		$out   = array();
		foreach ( $items as $key => $text ) {
			if ( 'customer-logout' === $key ) {
				$out[ $this->endpoint() ] = $label;
			}
			$out[ $key ] = $text;
		}
		if ( ! isset( $out[ $this->endpoint() ] ) ) {
			$out[ $this->endpoint() ] = $label;
		}
		return $out;
	}

	/**
	 * Tab title.
	 *
	 * @return string
	 */
	public function account_title() {
		return (string) $this->opt( 'wishlist-page-account-page-name', __( 'My Wishlist', 'shopglut' ) );
	}

	/**
	 * Tab content.
	 *
	 * @return void
	 */
	public function account_content() {
		echo $this->page_shortcode( array( 'context' => 'account' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in page_shortcode().
	}

	/* ---------------------------------------------------------------------
	 * Save for later (cart page)
	 * ------------------------------------------------------------------- */

	/**
	 * "Save for later" link under a cart item (classic cart).
	 *
	 * @param array  $cart_item Cart item.
	 * @param string $key       Cart item key.
	 * @return void
	 */
	public function save_for_later_link( $cart_item, $key ) {
		if ( ! is_cart() || ! $this->can_save() ) {
			return;
		}
		$url = wp_nonce_url( add_query_arg( 'shopglut_save_later', rawurlencode( $key ), wc_get_cart_url() ), 'shopglut_save_later' );
		echo '<div class="shopglut-wl-save-later"><a href="' . esc_url( $url ) . '">' . shopglut_icon( 'heart' ) . ' ' . esc_html( (string) $this->opt( 'wishlist-save-for-later-text', __( 'Save for later', 'shopglut' ) ) ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	}

	/**
	 * Move a cart item to the wishlist.
	 *
	 * @return void
	 */
	public function save_for_later() {
		if ( empty( $_GET['shopglut_save_later'] ) || ! function_exists( 'WC' ) || ! WC()->cart || ! $this->can_save() ) {
			return;
		}
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'shopglut_save_later' ) ) {
			return;
		}
		$key  = sanitize_text_field( wp_unslash( $_GET['shopglut_save_later'] ) );
		$item = WC()->cart->get_cart_item( $key );
		if ( $item ) {
			$id = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
			$this->add( $id );
			WC()->cart->remove_cart_item( $key );
			/* translators: %s: product name */
			wc_add_notice( sprintf( __( '%s was moved to your wishlist.', 'shopglut' ), get_the_title( (int) $item['product_id'] ) ) );
		}
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Mini wishlist (dropdown / drawer) and floating button
	 * ------------------------------------------------------------------- */

	/**
	 * Mini wishlist HTML of the current visitor's default list.
	 *
	 * @param int $limit Most items.
	 * @return string
	 */
	public function mini_html( $limit = 0 ) {
		$items = $this->items();
		uasort(
			$items,
			static function ( $a, $b ) {
				return $b['t'] <=> $a['t'];
			}
		);
		$limit = $limit ? $limit : max( 1, (int) $this->opt( 'wishlist-mini-limit', 8 ) );
		$html  = '<div class="shopglut-wl-mini-list shopglut-wl-page" data-context="mini" data-list="">';
		$shown = 0;
		foreach ( $items as $id => $item ) {
			$product = wc_get_product( $id );
			if ( ! $product || $shown >= $limit ) {
				continue;
			}
			++$shown;
			$html .= '<div class="shopglut-wl-mini-item" data-product="' . (int) $id . '">'
				. '<a class="shopglut-wl-mini-img" href="' . esc_url( $product->get_permalink() ) . '">' . wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail' ) ) . '</a>'
				. '<div class="shopglut-wl-mini-info"><a href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $product->get_name() ) . '</a><span>' . wp_kses_post( $product->get_price_html() ) . '</span></div>'
				. '<button type="button" class="shopglut-wl-mini-remove" data-product="' . (int) $id . '" aria-label="' . esc_attr__( 'Remove from wishlist', 'shopglut' ) . '">' . shopglut_icon( 'times' ) . '</button>'
				. '</div>';
		}
		if ( ! $shown ) {
			$html .= '<p class="shopglut-wl-mini-empty">' . esc_html( (string) $this->opt( 'wishlist-empty-text', __( 'Your wishlist is empty.', 'shopglut' ) ) ) . '</p>';
		}
		$html .= '</div>';
		if ( $shown ) {
			$more  = count( $items ) - $shown;
			$html .= '<div class="shopglut-wl-mini-foot">'
				/* translators: %d: number of more products */
				. ( $more > 0 ? '<span class="shopglut-wl-mini-more">' . esc_html( sprintf( _n( '+ %d more product', '+ %d more products', $more, 'shopglut' ), $more ) ) . '</span>' : '' )
				. '<a class="button" href="' . esc_url( $this->page_url() ) . '">' . esc_html__( 'View wishlist', 'shopglut' ) . '</a></div>';
		}
		return $html;
	}

	/**
	 * AJAX: mini wishlist.
	 *
	 * @return void
	 */
	public function ajax_mini() {
		$limit = absint( self::post( 'limit', '0' ) );
		wp_send_json_success(
			array(
				'html'  => $this->mini_html( min( 24, $limit ) ),
				'count' => count( $this->all_ids() ),
				'title' => (string) $this->opt( 'wishlist-mini-title', __( 'Your wishlist', 'shopglut' ) ),
			)
		);
	}

	/**
	 * Floating wishlist button (opens the drawer, or the page when the mini wishlist is off).
	 *
	 * @return void
	 */
	public function floating_button() {
		if ( ! $this->can_use() || is_page( $this->page_id() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
			return;
		}
		$count = count( $this->all_ids() );
		$side  = class_exists( 'ShopGlut_Presentation' ) && ShopGlut_Presentation::enabled() ? ShopGlut_Presentation::theme_raw( 'wishlist', 'floating', 'position' ) : '';
		$side  = 'left' === ( $side ? $side : $this->opt( 'wishlist-floating-position', 'right' ) ) ? 'left' : 'right';
		$mini  = 'off' === $this->opt( 'wishlist-mini', 'off' ) ? '' : ' data-mini="drawer"';
		echo '<a class="shopglut-wl-counter shopglut-wl-floating is-' . esc_attr( $side ) . '" href="' . esc_url( $this->page_url() ) . '"' . $mini . ' aria-label="' . esc_attr__( 'Wishlist', 'shopglut' ) . '">' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute.
			. shopglut_icon( 'heart' ) . '<span class="shopglut-wl-count"' . ( $count ? '' : ' data-hide-empty hidden' ) . '>' . (int) $count . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	}

	/* ---------------------------------------------------------------------
	 * PDF export
	 * ------------------------------------------------------------------- */

	/**
	 * PDF URL of a list (own or shared).
	 *
	 * @param string $list List.
	 * @return string
	 */
	public function pdf_url( $list = '' ) {
		$args = array( 'shopglut_wishlist_pdf' => 1 );
		if ( '' !== $list ) {
			$args['wl'] = $list;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the shared key is part of the link.
		if ( ! empty( $_GET['wishlist'] ) ) {
			$args['wishlist'] = sanitize_key( wp_unslash( $_GET['wishlist'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		return add_query_arg( $args, $this->page_url() );
	}

	/**
	 * Send the PDF of a list.
	 *
	 * @return void
	 */
	public function pdf_download() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only download.
		if ( empty( $_GET['shopglut_wishlist_pdf'] ) || ! $this->on( 'wishlist-enable-pdf', true ) || ! $this->can_use() ) {
			return;
		}
		$view = $this->page_items();
		if ( $view['blocked'] ) {
			wp_die( esc_html__( 'This wishlist is private.', 'shopglut' ), '', array( 'response' => 403 ) );
		}
		require_once __DIR__ . '/class-shopglut-wishlist-pdf.php';
		$pdf = new ShopGlut_Wishlist_PDF();
		$pdf->title( get_bloginfo( 'name' ) . ' - ' . __( 'Wishlist', 'shopglut' ) );
		$pdf->text( date_i18n( get_option( 'date_format' ) ), 9 );
		$pdf->gap( 10 );
		$pdf->row( array( __( 'Product', 'shopglut' ), __( 'SKU', 'shopglut' ), __( 'Qty', 'shopglut' ), __( 'Price', 'shopglut' ) ), true );
		$total = 0;
		foreach ( $view['items'] as $id => $item ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			$price  = '' !== $product->get_price() ? (float) $product->get_price() : 0;
			$total += $price * $item['q'];
			$pdf->row( array( $product->get_name(), $product->get_sku(), (string) $item['q'], html_entity_decode( wp_strip_all_tags( wc_price( $price ) ), ENT_QUOTES, 'UTF-8' ) ) );
			$pdf->text( $product->get_permalink(), 7, 0.45 );
			if ( '' !== $item['n'] ) {
				$pdf->text( $item['n'], 8, 0.3 );
			}
		}
		$pdf->gap( 8 );
		$pdf->row( array( __( 'Total', 'shopglut' ), '', '', html_entity_decode( wp_strip_all_tags( wc_price( $total ) ), ENT_QUOTES, 'UTF-8' ) ), true );
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="wishlist-' . gmdate( 'Y-m-d' ) . '.pdf"' );
		echo $pdf->output(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary PDF.
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Privacy
	 * ------------------------------------------------------------------- */

	/**
	 * Register the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public function register_exporter( $exporters ) {
		$exporters['shopglut-wishlist'] = array(
			'exporter_friendly_name' => __( 'ShopGlut Wishlist', 'shopglut' ),
			'callback'               => array( $this, 'export_data' ),
		);
		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public function register_eraser( $erasers ) {
		$erasers['shopglut-wishlist'] = array(
			'eraser_friendly_name' => __( 'ShopGlut Wishlist', 'shopglut' ),
			'callback'             => array( $this, 'erase_data' ),
		);
		return $erasers;
	}

	/**
	 * Export a customer's wishlist items.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public function export_data( $email ) {
		$user = get_user_by( 'email', $email );
		$data = array();
		if ( $user ) {
			$lists = array( '' => array( 'name' => __( 'Wishlist', 'shopglut' ) ) ) + self::user_lists( $user->ID );
			foreach ( $lists as $list => $info ) {
				foreach ( self::user_items( $user->ID, (string) $list ) as $id => $item ) {
					$data[] = array(
						'group_id'    => 'shopglut-wishlist',
						'group_label' => __( 'Wishlist', 'shopglut' ),
						'item_id'     => 'shopglut-wishlist-' . $list . '-' . $id,
						'data'        => array(
							array(
								'name'  => __( 'List', 'shopglut' ),
								'value' => isset( $info['name'] ) ? $info['name'] : '',
							),
							array(
								'name'  => __( 'Product', 'shopglut' ),
								'value' => get_the_title( $id ),
							),
							array(
								'name'  => __( 'Added', 'shopglut' ),
								'value' => $item['t'] ? date_i18n( get_option( 'date_format' ), $item['t'] ) : '',
							),
							array(
								'name'  => __( 'Note', 'shopglut' ),
								'value' => $item['n'],
							),
						),
					);
				}
			}
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erase a customer's wishlists.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public function erase_data( $email ) {
		$user    = get_user_by( 'email', $email );
		$removed = false;
		if ( $user ) {
			$removed = (bool) get_user_meta( $user->ID, self::META, true ) || (bool) get_user_meta( $user->ID, self::LISTS, true );
			delete_user_meta( $user->ID, self::META );
			delete_user_meta( $user->ID, self::LISTS );
			delete_user_meta( $user->ID, self::KEY );
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/* ---------------------------------------------------------------------
	 * Admin: Products list column
	 * ------------------------------------------------------------------- */

	/**
	 * Add the column.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function admin_column( $columns ) {
		$columns['shopglut_wishlist'] = '<span class="dashicons dashicons-heart" title="' . esc_attr__( 'In wishlists', 'shopglut' ) . '"></span><span class="screen-reader-text">' . esc_html__( 'In wishlists', 'shopglut' ) . '</span>';
		return $columns;
	}

	/**
	 * Column value.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Product.
	 * @return void
	 */
	public function admin_column_value( $column, $post_id ) {
		if ( 'shopglut_wishlist' === $column ) {
			echo (int) get_post_meta( $post_id, self::COUNT, true );
		}
	}

	/**
	 * Sortable column.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function admin_sortable( $columns ) {
		$columns['shopglut_wishlist'] = 'shopglut_wishlist';
		return $columns;
	}

	/**
	 * Sort by the wishlist count.
	 *
	 * @param WP_Query $query Query.
	 * @return void
	 */
	public function admin_orderby( $query ) {
		if ( $query->is_main_query() && 'shopglut_wishlist' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', self::COUNT );
			$query->set( 'orderby', 'meta_value_num' );
		}
	}

	/* ---------------------------------------------------------------------
	 * Popular products
	 * ------------------------------------------------------------------- */

	/**
	 * [shopglut_popular_wishlist limit="4" columns="4"]: products in the most wishlists.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function popular_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'   => 4,
				'columns' => 4,
			),
			$atts
		);
		$ids  = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => max( 1, min( 24, absint( $atts['limit'] ) ) ),
				'meta_key'       => self::COUNT, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'orderby'        => 'meta_value_num',
				'order'          => 'DESC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => self::COUNT,
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
				),
				'fields'         => 'ids',
			)
		);
		if ( ! $ids ) {
			return '';
		}
		return do_shortcode( '[products ids="' . implode( ',', array_map( 'absint', $ids ) ) . '" orderby="post__in" columns="' . absint( $atts['columns'] ) . '"]' );
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------- */

	/**
	 * Styles and script.
	 *
	 * @return void
	 */
	public function enqueue() {
		wp_enqueue_style( 'shopglut-wishlist', $this->url . 'frontend/assets/wishlist.css', array(), SHOPGLUT_VERSION );
		wp_add_inline_style( 'shopglut-wishlist', $this->css() );
		wp_register_script( 'shopglut-qrcode', $this->url . 'frontend/assets/qrcode-generator.js', array(), '1.4.4', true );
		wp_enqueue_script( 'shopglut-wishlist', $this->url . 'frontend/assets/wishlist.js', array(), SHOPGLUT_VERSION, true );
		wp_localize_script(
			'shopglut-wishlist',
			'shopglutWishlist',
			array(
				'ajax'         => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( self::NONCE ),
				'page'         => $this->page_url(),
				'checkout'     => wc_get_checkout_url(),
				'notification' => $this->opt( 'wishlist-general-notification', 'side-notification' ),
				'position'     => $this->opt( 'wishlist-side-notification-appear', 'bottom-left' ),
				'counter'      => $this->theme_counter(),
				'effect'       => 'popup-notification' === $this->opt( 'wishlist-general-notification', 'side-notification' )
					? $this->opt( 'wishlist-popup-notification-effect', 'fade-in-out' )
					: $this->opt( 'wishlist-side-notification-effect', 'fade-in-out' ),
				'afterAdd'     => $this->opt( 'wishlist-after-add', 'notify' ),
				'ajaxState'    => $this->on( 'wishlist-ajax-state', false ),
				'undo'         => $this->on( 'wishlist-undo-remove', true ),
				'mini'         => $this->opt( 'wishlist-mini', 'off' ),
				'miniOpen'     => $this->opt( 'wishlist-mini-open', 'click' ),
				'ids'          => $this->ajax_state_ids(),
				'i18n'         => array(
					'already' => __( 'This product is already in your wishlist.', 'shopglut' ),
					'copied'  => __( 'Link copied.', 'shopglut' ),
					'view'    => __( 'View wishlist', 'shopglut' ),
					'undo'    => __( 'Undo', 'shopglut' ),
					'select'  => __( 'Select at least one product.', 'shopglut' ),
				),
			)
		);
	}

	/**
	 * Wishlist IDs printed in the page for the variation buttons (skipped when states load by AJAX).
	 *
	 * @return int[]
	 */
	private function ajax_state_ids() {
		return $this->on( 'wishlist-ajax-state', false ) ? array() : $this->all_ids();
	}

	/**
	 * Colors from the Appearance settings.
	 *
	 * @return string
	 */
	private function css() {
		$c   = function ( $key, $default ) {
			$v = (string) $this->opt( $key, $default );
			return preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9.,\s%]+\)|transparent)$/', $v ) ? $v : $default;
		};
		$css = ':root{'
			. '--sgwl-btn-bg:' . $c( 'wishlist-product-button-color', '#ffffff' ) . ';'
			. '--sgwl-btn-color:' . $c( 'wishlist-product-button-font-color', '#1f2937' ) . ';'
			. '--sgwl-icon:' . $c( 'wishlist-product-icon-color', '#e11d48' ) . ';'
			. '--sgwl-shop-bg:' . $c( 'wishlist-shop-button-color', '#ffffff' ) . ';'
			. '--sgwl-shop-color:' . $c( 'wishlist-shop-button-text-color', '#1f2937' ) . ';'
			. '--sgwl-shop-icon:' . $c( 'wishlist-shop-icon-color', '#e11d48' ) . ';'
			. '--sgwl-archive-bg:' . $c( 'wishlist-archive-button-color', '#ffffff' ) . ';'
			. '--sgwl-archive-color:' . $c( 'wishlist-archive-button-text-color', '#1f2937' ) . ';'
			. '--sgwl-archive-icon:' . $c( 'wishlist-archive-icon-color', '#e11d48' ) . ';'
			. '--sgwl-added-bg:' . $c( 'wishlist-notification-added-bg-color', '#16a34a' ) . ';'
			. '--sgwl-removed-bg:' . $c( 'wishlist-notification-removed-bg-color', '#475569' ) . ';'
			. '--sgwl-note-color:' . $c( 'wishlist-notification-font-color', '#ffffff' ) . ';'
			. '--sgwl-th-bg:' . $c( 'wishlist-page-table-header-color', '#f3f4f6' ) . ';'
			. '--sgwl-th-color:' . $c( 'wishlist-page-table-head-font-color', '#111827' ) . ';'
			. '--sgwl-cart-bg:' . $c( 'wishlist-page-addtocart-button-color', '#111827' ) . ';'
			. '--sgwl-cart-color:' . $c( 'wishlist-page-addtocart-button-font-color', '#ffffff' ) . ';'
			. '--sgwl-buy-bg:' . $c( 'wishlist-page-checkout-button-color', '#e11d48' ) . ';'
			. '--sgwl-buy-color:' . $c( 'wishlist-page-checkout-button-font-color', '#ffffff' ) . ';'
			. '--sgwl-menu-bubble:' . $c( 'wishlist-page-menu-counter-bubble-bg-color', '#e11d48' ) . ';'
			. '--sgwl-menu-bubble-text:' . $c( 'wishlist-page-menu-counter-bubble-text-color', '#ffffff' ) . ';'
			. '}';
		$custom = trim( wp_strip_all_tags( (string) $this->opt( 'wishlist-custom-css', '' ) ) );
		return $css . $this->style_css() . $custom;
	}

	/**
	 * Styles that are only printed when the store set them (empty = the look of the theme or design).
	 *
	 * @return string
	 */
	private function style_css() {
		$color = function ( $key ) {
			$v = trim( (string) $this->opt( $key, '' ) );
			return preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9.,\s%]+\)|transparent)$/', $v ) ? $v : '';
		};
		$num   = function ( $key, $unit = 'px' ) {
			$v = $this->opt( $key, '' );
			return is_numeric( $v ) ? ( $v + 0 ) . $unit : '';
		};
		$size  = function ( $key, $side = 'width' ) {
			$v = (array) $this->opt( $key, array() );
			return isset( $v[ $side ] ) && is_numeric( $v[ $side ] ) ? ( $v[ $side ] + 0 ) . self::unit( $v ) : '';
		};
		$css   = '';
		$rule  = static function ( $selector, $props ) use ( &$css ) {
			$body = '';
			foreach ( $props as $name => $value ) {
				if ( '' !== $value ) {
					$body .= $name . ':' . $value . ';';
				}
			}
			if ( '' !== $body ) {
				$css .= $selector . '{' . $body . '}';
			}
		};
		$sides = function ( $key, $name ) {
			$v   = (array) $this->opt( $key, array() );
			$out = array();
			foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
				$out[ $name . '-' . $side ] = isset( $v[ $side ] ) && is_numeric( $v[ $side ] ) ? ( $v[ $side ] + 0 ) . self::unit( $v ) : '';
			}
			return $out;
		};

		// Buttons. The heart on a photo keeps its round shape; the icon-only style has no text to pad.
		foreach ( array( 'product', 'shop', 'archive' ) as $context ) {
			$button = '.shopglut-wl-btn.shopglut-wl-btn.shopglut-wl-btn.shopglut-wl-btn--' . $context . ':not(.shopglut-wl-btn--on-image)';
			$width  = $size( 'wishlist-' . $context . '-wishlist-button-width' );
			$rule( $button . ':not(.shopglut-wl-btn--only-icon)', array( 'width' => $width, 'max-width' => '' !== $width ? '100%' : '', 'justify-content' => '' !== $width ? 'center' : '' ) + $sides( 'wishlist-' . $context . '-button-padding', 'padding' ) );
			$rule( $button, $sides( 'wishlist-' . $context . '-button-margin', 'margin' ) );
		}

		// Log in button of the wishlist page.
		$login = '.shopglut-wl-locked a.button.shopglut-wl-login.shopglut-wl-login.shopglut-wl-login';
		$rule( $login, array( 'background' => $color( 'wishlist-locked-background' ), 'border-color' => $color( 'wishlist-locked-background' ), 'color' => $color( 'wishlist-locked-font-color' ) ) );
		$rule( $login . ' .shopglut-ic', array( 'color' => $color( 'wishlist-locked-icon-color' ) ) );

		// Rows of the wishlist page.
		$row  = '.shopglut-wl-page.shopglut-wl-page .shopglut-wl-table.shopglut-wl-table tbody tr';
		$two  = 'body-oddeven-color' === $this->opt( 'wishlist-page-body-color-choice', 'body-same-color' );
		$rows = $two
			? array( ':nth-child(odd)' => $color( 'wishlist-page-body-odd-color' ), ':nth-child(even)' => $color( 'wishlist-page-body-even-color' ) )
			: array( '' => $color( 'wishlist-page-body-color' ) );
		$rows[':nth-child(n):hover'] = $color( 'wishlist-page-body-hover-color' );
		foreach ( $rows as $which => $value ) {
			$rule( $row . $which, array( 'background' => $value ) );
			$rule( $row . $which . '>td', array( 'background' => '' !== $value ? 'transparent' : '' ) );
		}
		$rule( $row . '>td,' . $row . '>td .shopglut-wl-name', array( 'color' => $color( 'wishlist-page-table-body-font-color' ) ) );

		// Share buttons.
		$share = '.shopglut-wl-page .shopglut-wl-share.shopglut-wl-share';
		$rule( $share, $sides( 'social-share-container-margin', 'margin' ) + $sides( 'social-share-container-padding', 'padding' ) );
		$rule( $share . ' .shopglut-wl-share-title', array( 'color' => $color( 'social-share-title-color' ), 'font-size' => $size( 'social-share-title-font-size' ) ) );
		$rule( $share . ' .shopglut-wl-share-links', array( 'gap' => $size( 'social-share-button-spacing' ) ) );
		$least = array( 'min-width' => $size( 'social-share-button-size' ), 'min-height' => $size( 'social-share-button-size', 'height' ) );
		$rule( $share . ' .shopglut-wl-share-links>*', $least + array( 'justify-content' => implode( '', $least ) ? 'center' : '', 'border-radius' => $size( 'social-share-button-border-radius' ) ) );
		$text = $color( 'social-share-icon-color' );
		foreach ( array( 'facebook', 'twitter', 'whatsapp', 'pinterest', 'linkedin', 'telegram', 'email' ) as $net ) {
			$bg = $color( 'social-share-' . $net . '-color' );
			$rule( $share . ' .shopglut-wl-share-' . $net, array( 'background' => $bg ? $bg . ' !important' : '', 'border-color' => $bg ? $bg . ' !important' : '', 'color' => 'email' === $net && $bg && ! $text ? '#fff' : '' ) );
		}
		$rule( $share . ' .shopglut-wl-share-links [class*="shopglut-wl-share-"]', array( 'color' => $text ? $text . ' !important' : '' ) );
		$fade = $this->opt( 'social-share-button-hover-opacity', '' );
		$rule( $share . ' .shopglut-wl-share-links>*:hover', array( 'opacity' => is_numeric( $fade ) ? (string) round( max( 0, min( 100, $fade ) ) / 100, 2 ) : '' ) );

		// Counter link, and the wishlist link a theme draws in its own header (the link with the live number).
		$m      = 'wishlist-page-menu-';
		$border = $num( $m . 'button-border-width' );
		$time   = $num( $m . 'button-transition-duration', 'ms' );
		$ease   = $time ? $time : '300ms';
		$hover  = array( 'background' => $color( $m . 'button-hover-bg-color' ), 'color' => $color( $m . 'button-hover-text-color' ), 'transform' => $this->on( $m . 'button-hover-transform', false ) ? 'translateY(-2px)' : '' );
		$h_icon = $color( $m . 'button-hover-icon-color' );
		$link   = array(
			'color'         => $color( $m . 'button-text-color' ),
			'background'    => $color( $m . 'button-background-color' ),
			'font-size'     => $num( $m . 'button-font-size' ),
			'font-weight'   => $num( $m . 'button-font-weight', '' ),
			'border-radius' => $num( $m . 'button-border-radius' ),
			'border'        => '' !== $border ? $border . ' solid ' . ( $color( $m . 'button-border-color' ) ? $color( $m . 'button-border-color' ) : 'currentColor' ) : '',
			'gap'           => $num( $m . 'elements-gap' ),
			'transition'    => '' === $time && ! array_filter( $hover ) ? '' : 'background ' . $ease . ',color ' . $ease . ',transform ' . $ease,
		) + $sides( $m . 'button-text-margin', 'margin' ) + $sides( $m . 'button-padding', 'padding' );
		$icon   = array( 'color' => $color( $m . 'button-icon-color' ), 'font-size' => $num( $m . 'icon-size' ), 'transition' => $h_icon ? 'color ' . $ease : '' );
		$bubble = array( 'font-size' => $num( $m . 'counter-bubble-font-size' ), 'min-width' => $num( $m . 'counter-bubble-min-width' ) );

		$menu = 'a.shopglut-wl-counter.shopglut-wl-counter.shopglut-wl-counter:not(.shopglut-wl-floating)';
		$rule( $menu, $link );
		$rule( $menu . ' .shopglut-ic', $icon );
		$rule( $menu . ':hover', $hover );
		$rule( $menu . ':hover .shopglut-ic', array( 'color' => $h_icon ) );
		$rule( '.shopglut-wl-counter .shopglut-wl-count.shopglut-wl-count', $bubble );

		$theme  = 'a:has(.shopglut-wl-count.shopglut-wl-count.shopglut-wl-count):not(.shopglut-wl-counter)';
		$number = $theme . ' :has(>.shopglut-wl-count)';
		$bg     = strtolower( $color( $m . 'counter-bubble-bg-color' ) );
		$text   = strtolower( $color( $m . 'counter-bubble-text-color' ) );
		$rule( $theme, $link + ( '' !== $link['gap'] ? array( 'display' => 'inline-flex', 'align-items' => 'center' ) : array() ) );
		$rule( $theme . ' :is(i,.shopglut-ic)', $icon );
		$rule( $theme . ':hover', $hover );
		$rule( $theme . ':hover :is(i,.shopglut-ic)', array( 'color' => $h_icon ) );
		$rule( $number, $bubble + array( 'background' => '#e11d48' === $bg ? '' : $bg, 'color' => in_array( $text, array( '#fff', '#ffffff' ), true ) ? '' : $text ) );
		$rule( $number, array( 'display' => $this->on( $m . 'button-show-counter', true ) ? '' : 'none' ) );
		return $css;
	}

	/**
	 * Unit of a size field.
	 *
	 * @param array $value Field value.
	 * @return string
	 */
	private static function unit( $value ) {
		$unit = isset( $value['unit'] ) ? (string) $value['unit'] : 'px';
		return in_array( $unit, array( 'px', '%', 'em', 'rem', 'vw', 'vh' ), true ) ? $unit : 'px';
	}
}
