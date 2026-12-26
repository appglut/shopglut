<?php
/**
 * Header, Footer & Mega Menu: the elements a row can hold.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Site_Elements class.
 */
class ShopGlut_Site_Elements {

	/** One setting. */
	public static function setting( $kind, $label, $default = '', $more = array() ) {
		return array( 'kind' => $kind, 'label' => $label, 'default' => $default ) + $more;
	}

	/** Menus to choose from. */
	public static function menus() {
		$out = array( '0' => __( 'Automatic: shop and main categories', 'shopglut' ) );
		foreach ( wp_get_nav_menus() as $menu ) {
			$out[ (string) $menu->term_id ] = $menu->name;
		}
		return $out;
	}

	/**
	 * Every element: name => label, group, icon (dashicon), settings, draw.
	 *
	 * @return array
	 */
	public static function all() {
		static $all = null;
		if ( null !== $all ) {
			return $all;
		}
		$s     = array( __CLASS__, 'setting' );
		$menus = self::menus();
		$label = $s( 'switch', __( 'Show the word beside the icon', 'shopglut' ), 0 );
		$menu  = $s( 'choice', __( 'Menu', 'shopglut' ), '0', array( 'options' => $menus ) );
		$all   = array(
			'logo'       => array( __( 'Logo', 'shopglut' ), 'site', 'store', array(
				'image'  => $s( 'url', __( 'Picture (empty: logo of the site, or its name)', 'shopglut' ), '', array( 'media' => 1 ) ),
				'text'   => $s( 'text', __( 'Name beside or instead of the picture', 'shopglut' ) ),
				'height' => $s( 'number', __( 'Height, in pixels', 'shopglut' ), 40 ),
				'size'   => $s( 'number', __( 'Size of the name, in pixels', 'shopglut' ), 24 ),
			) ),
			'menu'       => array( __( 'Menu', 'shopglut' ), 'site', 'menu', array(
				'menu'   => $menu,
				'style'  => $s( 'choice', __( 'Look', 'shopglut' ), 'plain', array( 'options' => array( 'plain' => __( 'Plain', 'shopglut' ), 'line' => __( 'Line under the current item', 'shopglut' ), 'pill' => __( 'Rounded background', 'shopglut' ), 'caps' => __( 'Small capitals', 'shopglut' ) ) ) ),
				'gap'    => $s( 'number', __( 'Space between items, in pixels', 'shopglut' ), 24 ),
				'weight' => $s( 'choice', __( 'Thickness of the letters', 'shopglut' ), '600', array( 'options' => array( '400' => __( 'Normal', 'shopglut' ), '600' => __( 'Medium', 'shopglut' ), '700' => __( 'Bold', 'shopglut' ) ) ) ),
			) ),
			'burger'     => array( __( 'Phone menu button', 'shopglut' ), 'site', 'menu-alt3', array(
				'menu'    => $menu,
				'label'   => $label,
				'side'    => $s( 'choice', __( 'Opens from', 'shopglut' ), 'left', array( 'options' => array( 'left' => __( 'The left', 'shopglut' ), 'right' => __( 'The right', 'shopglut' ) ) ) ),
				'search'  => $s( 'switch', __( 'Search on top', 'shopglut' ), 1 ),
				'account' => $s( 'switch', __( 'Account and wishlist links at the bottom', 'shopglut' ), 1 ),
				'text'    => $s( 'html', __( 'Text at the bottom', 'shopglut' ) ),
			) ),
			'search'     => array( __( 'Product search', 'shopglut' ), 'shop', 'search', array(
				'look' => $s( 'choice', __( 'Look', 'shopglut' ), 'bar', array( 'options' => array( 'bar' => __( 'Search field', 'shopglut' ), 'icon' => __( 'Icon that opens it', 'shopglut' ) ) ) ),
				'hint' => $s( 'text', __( 'Text inside the field', 'shopglut' ) ),
			) ),
			'categories' => array( __( 'All categories', 'shopglut' ), 'shop', 'category', array(
				'title'    => $s( 'text', __( 'Button text', 'shopglut' ), __( 'All categories', 'shopglut' ) ),
				'number'   => $s( 'number', __( 'Main categories, at most', 'shopglut' ), 10 ),
				'pictures' => $s( 'switch', __( 'Small pictures', 'shopglut' ), 1 ),
				'subs'     => $s( 'switch', __( 'Subcategories beside them', 'shopglut' ), 1 ),
			) ),
			'account'    => array( __( 'Account', 'shopglut' ), 'shop', 'admin-users', array( 'label' => $label ) ),
			'wishlist'   => array( __( 'Wishlist', 'shopglut' ), 'shop', 'heart', array( 'label' => $label ) ),
			'compare'    => array( __( 'Compare', 'shopglut' ), 'shop', 'image-flip-horizontal', array( 'label' => $label ) ),
			'cart'       => array( __( 'Cart', 'shopglut' ), 'shop', 'cart', array(
				'label' => $label,
				'total' => $s( 'switch', __( 'Show the total', 'shopglut' ), 0 ),
				'style' => $s( 'choice', __( 'Look', 'shopglut' ), 'icon', array( 'options' => array( 'icon' => __( 'Icon', 'shopglut' ), 'button' => __( 'Button', 'shopglut' ) ) ) ),
				'opens' => $s( 'choice', __( 'Click opens', 'shopglut' ), 'side', array( 'options' => array( 'side' => __( 'Side cart (when that module is on)', 'shopglut' ), 'page' => __( 'Cart page', 'shopglut' ) ) ) ),
			) ),
			'delivery'   => array( __( 'Free delivery bar', 'shopglut' ), 'shop', 'car', array(
				'amount' => $s( 'number', __( 'Free from this amount (empty: from your WooCommerce shipping)', 'shopglut' ) ),
				'text'   => $s( 'text', __( 'Text; {left} is the amount still needed', 'shopglut' ), __( 'Spend {left} more for free delivery', 'shopglut' ) ),
				'done'   => $s( 'text', __( 'Text when it is reached', 'shopglut' ), __( 'You have free delivery', 'shopglut' ) ),
				'bar'    => $s( 'switch', __( 'Progress line', 'shopglut' ), 1 ),
			) ),
			'news'       => array( __( 'Announcements', 'shopglut' ), 'text', 'megaphone', array(
				'lines'   => $s( 'lines', __( 'One per line: text | link (the link can be left out)', 'shopglut' ), __( 'Free returns within 30 days', 'shopglut' ) ),
				'seconds' => $s( 'number', __( 'Seconds for each when there are several', 'shopglut' ), 5 ),
				'close'   => $s( 'switch', __( 'People can close it (hides the whole row)', 'shopglut' ), 0 ),
			) ),
			'countdown'  => array( __( 'Countdown', 'shopglut' ), 'text', 'clock', array(
				'text' => $s( 'text', __( 'Text before it', 'shopglut' ), __( 'Sale ends in', 'shopglut' ) ),
				'end'  => $s( 'text', __( 'Ends at (store time, like 2027-01-31 20:00)', 'shopglut' ) ),
			) ),
			'heading'    => array( __( 'Heading', 'shopglut' ), 'text', 'heading', array(
				'text' => $s( 'text', __( 'Text', 'shopglut' ), __( 'Heading', 'shopglut' ) ),
				'size' => $s( 'number', __( 'Size, in pixels', 'shopglut' ), 18 ),
			) ),
			'text'       => array( __( 'Text', 'shopglut' ), 'text', 'editor-paragraph', array( 'text' => $s( 'html', __( 'Text; shortcodes and simple HTML work', 'shopglut' ), __( 'Write something about your shop.', 'shopglut' ) ) ) ),
			'button'     => array( __( 'Button', 'shopglut' ), 'text', 'button', array(
				'text'  => $s( 'text', __( 'Text', 'shopglut' ), __( 'Shop now', 'shopglut' ) ),
				'link'  => $s( 'url', __( 'Link (empty: the shop)', 'shopglut' ) ),
				'style' => $s( 'choice', __( 'Look', 'shopglut' ), 'fill', array( 'options' => array( 'fill' => __( 'Filled', 'shopglut' ), 'line' => __( 'Outline', 'shopglut' ), 'text' => __( 'Text with a line', 'shopglut' ) ) ) ),
			) ),
			'links'      => array( __( 'Column of links', 'shopglut' ), 'footer', 'list-view', array(
				'title' => $s( 'text', __( 'Heading', 'shopglut' ), __( 'Shop', 'shopglut' ) ),
				'menu'  => $menu,
				'lines' => $s( 'lines', __( 'Or type links, one per line: text | link', 'shopglut' ) ),
				'fold'  => $s( 'switch', __( 'Folds under its heading on phones', 'shopglut' ), 1 ),
			) ),
			'contact'    => array( __( 'Contact and opening hours', 'shopglut' ), 'footer', 'phone', array(
				'title'   => $s( 'text', __( 'Heading', 'shopglut' ) ),
				'phone'   => $s( 'text', __( 'Phone', 'shopglut' ) ),
				'email'   => $s( 'text', __( 'Email', 'shopglut' ) ),
				'address' => $s( 'lines', __( 'Address', 'shopglut' ) ),
				'hours'   => $s( 'lines', __( 'Opening hours', 'shopglut' ) ),
				'row'     => $s( 'switch', __( 'Side by side', 'shopglut' ), 0 ),
			) ),
			'social'     => array( __( 'Social links', 'shopglut' ), 'footer', 'share', array(
				'lines' => $s( 'lines', __( 'One per line, like: instagram | https://…', 'shopglut' ), "instagram | #\nfacebook | #\nyoutube | #" ),
				'style' => $s( 'choice', __( 'Look', 'shopglut' ), 'round', array( 'options' => array( 'round' => __( 'Circles', 'shopglut' ), 'plain' => __( 'Icons', 'shopglut' ), 'words' => __( 'Words', 'shopglut' ) ) ) ),
			) ),
			'newsletter' => array( __( 'Newsletter', 'shopglut' ), 'footer', 'email', array(
				'title'   => $s( 'text', __( 'Heading', 'shopglut' ), __( 'News and offers', 'shopglut' ) ),
				'text'    => $s( 'text', __( 'Text', 'shopglut' ), __( 'One email a month. No spam.', 'shopglut' ) ),
				'button'  => $s( 'text', __( 'Button', 'shopglut' ), __( 'Sign up', 'shopglut' ) ),
				'consent' => $s( 'text', __( 'Words of a box to tick (empty: no box)', 'shopglut' ) ),
			) ),
			'payments'   => array( __( 'Payment methods', 'shopglut' ), 'footer', 'money-alt', array( 'lines' => $s( 'lines', __( 'Names, one per line', 'shopglut' ), "Visa\nMastercard\nPayPal\nApple Pay" ) ) ),
			'copyright'  => array( __( 'Copyright', 'shopglut' ), 'footer', 'editor-code', array( 'text' => $s( 'html', __( 'Text; {year} and {site} are filled in', 'shopglut' ), '© {year} {site}' ) ) ),
			'top'        => array( __( 'Back to top', 'shopglut' ), 'footer', 'arrow-up-alt2', array( 'text' => $s( 'text', __( 'Text', 'shopglut' ), __( 'Back to top', 'shopglut' ) ) ) ),
			'image'      => array( __( 'Picture', 'shopglut' ), 'text', 'format-image', array(
				'image' => $s( 'url', __( 'Picture', 'shopglut' ), '', array( 'media' => 1 ) ),
				'alt'   => $s( 'text', __( 'Description for people who cannot see it', 'shopglut' ) ),
				'link'  => $s( 'url', __( 'Link', 'shopglut' ) ),
				'width' => $s( 'number', __( 'Width, in pixels', 'shopglut' ), 160 ),
			) ),
			'item'       => array( __( 'Phone bar item', 'shopglut' ), 'phone', 'smartphone', array(
				'what' => $s( 'choice', __( 'What', 'shopglut' ), 'home', array( 'options' => array( 'home' => __( 'Home', 'shopglut' ), 'shop' => __( 'Shop', 'shopglut' ), 'menu' => __( 'Menu', 'shopglut' ), 'search' => __( 'Search', 'shopglut' ), 'wishlist' => __( 'Wishlist', 'shopglut' ), 'cart' => __( 'Cart', 'shopglut' ), 'account' => __( 'Account', 'shopglut' ), 'phone' => __( 'Call (type the number as the link)', 'shopglut' ), 'link' => __( 'Your own link', 'shopglut' ) ) ) ),
				'text' => $s( 'text', __( 'Word under the icon (empty: the standard one)', 'shopglut' ) ),
				'link' => $s( 'text', __( 'Link or phone number', 'shopglut' ) ),
			) ),
			'line'       => array( __( 'Thin line', 'shopglut' ), 'text', 'minus', array( 'upright' => $s( 'switch', __( 'Upright', 'shopglut' ), 1 ) ) ),
			'shortcode'  => array( __( 'Shortcode', 'shopglut' ), 'text', 'shortcode', array( 'code' => $s( 'code', __( 'Shortcode, for example of a language or currency switcher', 'shopglut' ) ) ) ),
		);
		foreach ( $all as $name => $one ) {
			$all[ $name ] = array( 'label' => $one[0], 'group' => $one[1], 'icon' => $one[2], 'settings' => $one[3] );
		}
		/**
		 * Elements of headers and footers: name => label, group, icon, settings, and draw (a callable that gets the
		 * settings and returns HTML) for elements of add-ons.
		 *
		 * @param array $all Elements.
		 */
		$all = (array) apply_filters( 'shopglut_site_elements', $all );
		return $all;
	}

	public static function groups() {
		return array( 'site' => __( 'Site', 'shopglut' ), 'shop' => __( 'Shop', 'shopglut' ), 'text' => __( 'Text and pictures', 'shopglut' ), 'footer' => __( 'Footer', 'shopglut' ), 'phone' => __( 'Phone bar', 'shopglut' ) );
	}

	/** Icons. */
	public static function icon( $name ) {
		$fill  = array(
			'facebook'  => 'M14 8h3V4h-3c-2.800 0-5 2.200-5 5v2H6v4h3v7h4v-7h3l1-4h-4V9c0-.6.4-1 1-1z',
			'x'         => 'M18.200 3h3.100l-6.800 7.800L22.500 21h-6.300l-4.900-6.400L5.700 21H2.600l7.300-8.300L2.200 3h6.400l4.400 5.900L18.200 3zm-1.100 16.200h1.700L7.700 4.700H5.900l11.200 14.500z',
			'tiktok'    => 'M16 3c.4 2.300 1.900 3.900 4 4.100v3.200c-1.500 0-2.800-.4-4-1.200v6.400A6.200 6.200 0 1 1 10.700 9.300v3.400a2.900 2.900 0 1 0 2 2.700V3H16z',
			'youtube'   => 'M22 8.200c-.2-1.500-1-2.300-2.500-2.500C17 5.400 12 5.400 12 5.400s-5 0-7.500.3C3 5.900 2.200 6.700 2 8.200 1.800 10 1.800 12 1.800 12s0 2 .2 3.800c.2 1.500 1 2.300 2.500 2.500 2.500.3 7.500.3 7.500.3s5 0 7.500-.3c1.500-.2 2.300-1 2.500-2.500.2-1.800.2-3.800.2-3.800s0-2-.2-3.800zM10 15.200V8.800l5.500 3.200L10 15.200z',
			'pinterest' => 'M12 2a10 10 0 0 0-3.600 19.300c-.1-.8-.2-2 0-2.900l1.200-5s-.3-.6-.3-1.500c0-1.400.8-2.500 1.800-2.500.9 0 1.300.6 1.300 1.400 0 .9-.5 2.100-.8 3.300-.2 1 .5 1.800 1.500 1.800 1.800 0 3.100-1.900 3.100-4.600 0-2.400-1.700-4-4.200-4a4.300 4.300 0 0 0-4.500 4.300c0 .9.300 1.800.8 2.300v.3l-.3 1.200c0 .2-.2.2-.4.1-1.200-.6-2-2.400-2-3.900 0-3.200 2.300-6.100 6.700-6.100 3.500 0 6.200 2.500 6.200 5.800 0 3.500-2.200 6.300-5.200 6.300-1 0-2-.5-2.300-1.200l-.6 2.400c-.2.900-.8 1.900-1.200 2.500A10 10 0 1 0 12 2z',
			'whatsapp'  => 'M12 2a10 10 0 0 0-8.500 15.200L2 22l4.900-1.500A10 10 0 1 0 12 2zm5.800 14.100c-.2.700-1.400 1.300-2 1.400-.5.100-1.200.1-1.900-.1-3.200-1-5.500-3.700-6.300-5-.8-1.300-.9-2.500-.5-3.400.3-.7.800-1.200 1.300-1.200h.6c.2 0 .4 0 .6.5l.8 1.900c.1.200.1.400 0 .5l-.7.9c-.1.200-.3.300-.1.600.8 1.300 1.900 2.200 3.300 2.800.3.100.5.100.7-.1l.8-1c.2-.2.4-.2.6-.1l1.900.9c.3.200.5.300.5.400.1.200.1.700-.1 1.200z',
			'linkedin'  => 'M6.500 21H2.800V9h3.700v12zM4.600 7.400a2.200 2.200 0 1 1 0-4.400 2.200 2.200 0 0 1 0 4.400zM21.200 21h-3.700v-5.800c0-1.400 0-3.200-1.900-3.200s-2.200 1.500-2.200 3.100V21H9.700V9h3.500v1.600c.5-.9 1.700-1.900 3.500-1.900 3.700 0 4.500 2.400 4.500 5.700V21z',
			'telegram'  => 'M21.900 4.300 18.700 19.400c-.2 1-.9 1.300-1.800.8l-4.900-3.600-2.300 2.300c-.3.300-.5.500-1 .5l.4-5L18 6.100c.4-.3-.1-.5-.6-.2L6.300 12.900l-4.800-1.500c-1-.3-1-1 .2-1.500L20.500 2.700c.9-.3 1.700.2 1.400 1.600z',
		);
		$lines = array(
			'cart' => '<path d="M3 4h2l2.300 11h10.400L20 7H6"/><circle cx="9" cy="19.500" r="1.500"/><circle cx="16.500" cy="19.500" r="1.500"/>', 'heart' => '<path d="M12 21s-7.500-4.600-9.300-9.200C1.400 8.500 3.600 5 7 5c2 0 3.500 1.100 5 3 1.500-1.900 3-3 5-3 3.400 0 5.600 3.500 4.300 6.800C19.500 16.400 12 21 12 21z"/>', 'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.400 3.600-7 8-7s8 2.600 8 7"/>', 'search' => '<circle cx="11" cy="11" r="7"/><path d="M16.500 16.500L21 21"/>', 'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>', 'close' => '<path d="M6 6l12 12M18 6L6 18"/>', 'down' => '<path d="M6 9l6 6 6-6"/>', 'right' => '<path d="M9 6l6 6-6 6"/>', 'up' => '<path d="M6 15l6-6 6 6"/>', 'compare' => '<path d="M7 7h13l-3-3M17 17H4l3 3"/>', 'home' => '<path d="M3 11l9-8 9 8M5 10v10h14V10M10 20v-6h4v6"/>', 'shop' => '<path d="M4 9l1-5h14l1 5M4 9v11h16V9M4 9h16M9 20v-6h6v6"/>', 'grid' => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>', 'phone' => '<path d="M5 3h4l2 5-2.500 1.500a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>', 'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>', 'pin' => '<path d="M12 21s7-6.500 7-12a7 7 0 0 0-14 0c0 5.500 7 12 7 12z"/><circle cx="12" cy="9" r="2.500"/>', 'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.500 2"/>', 'truck' => '<path d="M2 6h12v11H2zM14 10h4l4 4v3h-8z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>', 'link' => '<path d="M10 14a4 4 0 0 0 6 .5l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6-.5l-3 3a4 4 0 0 0 6 6l1-1"/>', 'instagram' => '<rect x="3.500" y="3.500" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17" cy="7" r=".6"/>', 'gift' => '<path d="M4 11h16v9H4zM3 7h18v4H3zM12 7v13M12 7S9 2 7 4s5 3 5 3 3-5 5-3-5 3-5 3z"/>', 'star' => '<path d="M12 3l2.700 5.800 6.300.8-4.600 4.300 1.200 6.200L12 17l-5.600 3.100 1.200-6.200L3 9.600l6.300-.8z"/>', 'fire' => '<path d="M12 3c1 4 5 5 5 10a5 5 0 0 1-10 0c0-2 1-3 2-4 0 2 1 3 2 3 1-3-1-5 1-9z"/>', 'tag' => '<path d="M3 12V4h8l10 10-8 8L3 12z"/><circle cx="7.500" cy="8.500" r="1.200"/>',
		);
		if ( isset( $fill[ $name ] ) ) {
			return '<svg class="sghf-i" viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true" focusable="false"><path d="' . $fill[ $name ] . '"/></svg>';
		}
		return '<svg class="sghf-i" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $lines[ $name ] ?? $lines['link'] ) . '</svg>';
	}

	/** Icons a menu item can have. */
	public static function menu_icons() {
		return array( 'home' => __( 'House', 'shopglut' ), 'shop' => __( 'Shop', 'shopglut' ), 'grid' => __( 'Grid', 'shopglut' ), 'tag' => __( 'Label', 'shopglut' ), 'gift' => __( 'Present', 'shopglut' ), 'star' => __( 'Star', 'shopglut' ), 'fire' => __( 'Fire', 'shopglut' ), 'heart' => __( 'Heart', 'shopglut' ), 'truck' => __( 'Truck', 'shopglut' ), 'phone' => __( 'Phone', 'shopglut' ), 'mail' => __( 'Envelope', 'shopglut' ), 'pin' => __( 'Map pin', 'shopglut' ), 'clock' => __( 'Clock', 'shopglut' ), 'user' => __( 'Person', 'shopglut' ) );
	}
}
