<?php
/**
 * Settings of single products, orders and pages, inside ShopGlut.
 *
 * Modules add their fields with the hooks of WordPress's and WooCommerce's edit screens. This class takes those fields
 * off the edit screens, together with the code that saves them, and shows them on a tab of the module instead. The
 * module's own functions draw and save the fields in both places.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Item_Screens class.
 */
class ShopGlut_Item_Screens {

	/** Hooks that draw fields of a product. */
	const PRODUCT = '/^(woocommerce_product_options_\w+|woocommerce_product_data_tabs|woocommerce_product_data_panels|add_meta_boxes_product)$/';

	/** Hooks that draw fields of a variation. */
	const VARIATION = '/^(woocommerce_variation_options\w*|woocommerce_product_after_variable_attributes)$/';

	/** Hooks that save fields. Taken off the edit screens too, or a missing field would be saved as empty. */
	const SAVE = '/^(woocommerce_process_product_meta|woocommerce_admin_process_product_object|woocommerce_save_product_variation|woocommerce_admin_process_variation_object|woocommerce_process_shop_order_meta)$/';

	/** Modules that choose their screens inside "add_meta_boxes": module => kinds. */
	const BOXES = array(
		'file-preview'   => array( 'product' ),
		'custom-fields'  => array( 'product', 'content', 'order' ),
		'order-tracking' => array( 'order' ),
		'photo-reviews'  => array( 'order' ),
		'product-video'  => array( 'content' ),
	);

	const PER_PAGE       = 20;
	const PER_VARIATIONS = 50;

	/** @var array|null Kind => modules. */
	private static $kinds;

	/** Start. */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 99 );
		add_action( 'current_screen', array( __CLASS__, 'clear_screen' ), 99 );
		add_action( 'admin_init', array( __CLASS__, 'clear_ajax' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 5 );
		add_action( 'admin_post_sg_item_save', array( __CLASS__, 'save' ) );
		add_filter( 'woocommerce_screen_ids', array( __CLASS__, 'screen_ids' ) );
	}

	/** Whether the fields stay on the edit screens as well. */
	public static function on_edit_screens() {
		return (bool) shopglut_get_setting( 'edit_screen_boxes', false );
	}

	/* ---------------------------------------------------------------------
	 * Which function belongs to which module
	 * ------------------------------------------------------------------- */

	/** Module a callback belongs to, by its file; '' for all others. */
	private static function owner( $callback ) {
		try {
			if ( is_array( $callback ) ) {
				$file = ( new ReflectionMethod( $callback[0], $callback[1] ) )->getFileName();
			} elseif ( is_string( $callback ) && strpos( $callback, '::' ) ) {
				$file = ( new ReflectionMethod( $callback ) )->getFileName();
			} elseif ( is_string( $callback ) || $callback instanceof Closure ) {
				$file = ( new ReflectionFunction( $callback ) )->getFileName();
			} else {
				return '';
			}
		} catch ( ReflectionException $e ) {
			return '';
		}
		$file = wp_normalize_path( (string) $file );
		foreach ( array( SHOPGLUT_PATH, defined( 'SHOPGLUT_PRO_PATH' ) ? SHOPGLUT_PRO_PATH : '' ) as $root ) {
			$root = $root ? wp_normalize_path( $root ) . 'modules/' : '';
			if ( $root && 0 === strpos( $file, $root ) ) {
				return strtok( substr( $file, strlen( $root ) ), '/' );
			}
		}
		return '';
	}

	/**
	 * Functions of our modules on the hooks that match a pattern, in running order.
	 *
	 * @param string $pattern Pattern of hook names.
	 * @param string $module  Only this module.
	 * @return array[] hook, callback, args, priority, module.
	 */
	private static function callbacks( $pattern, $module = '' ) {
		global $wp_filter;
		$out = array();
		foreach ( $wp_filter as $hook => $list ) {
			if ( ! preg_match( $pattern, (string) $hook ) ) {
				continue;
			}
			foreach ( $list->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $one ) {
					$owner = self::owner( $one['function'] );
					if ( $owner && ( ! $module || $module === $owner ) ) {
						$out[] = array( 'hook' => $hook, 'callback' => $one['function'], 'args' => (int) $one['accepted_args'], 'priority' => $priority, 'module' => $owner );
					}
				}
			}
		}
		usort( $out, static function ( $a, $b ) {
			return $a['priority'] <=> $b['priority'];
		} );
		return $out;
	}

	private static function run( $pattern, $module, $args ) {
		foreach ( self::callbacks( $pattern, $module ) as $one ) {
			call_user_func_array( $one['callback'], array_slice( $args, 0, $one['args'] ) );
		}
	}

	/** Modules with fields of a kind (product, order, content). */
	public static function modules( $kind ) {
		if ( null === self::$kinds ) {
			self::$kinds = array( 'product' => array(), 'order' => array(), 'content' => array() );
			foreach ( array( self::PRODUCT, self::VARIATION ) as $pattern ) {
				foreach ( self::callbacks( $pattern ) as $one ) {
					self::$kinds['product'][ $one['module'] ] = 1;
				}
			}
			if ( ! shopglut_get_module_setting( 'photo-reviews', 'identifiers', 0 ) ) {
				unset( self::$kinds['product']['photo-reviews'] );
			}
			foreach ( self::callbacks( '/^add_meta_boxes$/' ) as $one ) {
				foreach ( self::BOXES[ $one['module'] ] ?? array() as $where ) {
					if ( 'content' !== $where || self::types( $one['module'] ) ) {
						self::$kinds[ $where ][ $one['module'] ] = 1;
					}
				}
			}
		}
		return array_keys( self::$kinds[ $kind ] ?? array() );
	}

	/** Content types a module has fields for. */
	private static function types( $module ) {
		$types = array_diff( array_keys( get_post_types( array( 'show_ui' => true, 'public' => true ) ) ), array( 'product', 'attachment' ) );
		if ( 'product-video' === $module ) {
			$types = array_intersect( $types, array_map( 'trim', explode( ',', (string) shopglut_get_module_setting( 'product-video', 'post_types', '' ) ) ) );
		} elseif ( 'custom-fields' === $module && class_exists( 'ShopGlut_Field_Groups' ) ) {
			$on = array();
			foreach ( ShopGlut_Field_Groups::all() as $group ) {
				$on = 'product' === $group['on'] ? $on : array_merge( $on, (array) $group['on_types'] );
			}
			$types = array_intersect( $types, $on );
		}
		return array_values( $types );
	}

	/* ---------------------------------------------------------------------
	 * Off the edit screens
	 * ------------------------------------------------------------------- */

	private static function take_off( $pattern ) {
		foreach ( self::callbacks( $pattern ) as $one ) {
			remove_filter( $one['hook'], $one['callback'], $one['priority'] );
		}
	}

	private static function order_screens() {
		return array( 'shop_order', function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order' );
	}

	/** Runs before the edit screen draws and before it saves. */
	public static function clear_screen( $screen ) {
		$order = in_array( $screen->id, self::order_screens(), true );
		// Our own content types keep their editors.
		if ( self::on_edit_screens() || ( ! $order && ( 'post' !== $screen->base || 0 === strpos( (string) $screen->post_type, 'sg_' ) || 0 === strpos( (string) $screen->post_type, 'shopglut' ) ) ) ) {
			return;
		}
		foreach ( array( self::PRODUCT, self::VARIATION, self::SAVE, '/^add_meta_boxes(_product|_page|_post)?$/' ) as $pattern ) {
			self::take_off( $pattern );
		}
	}

	/** WooCommerce loads and saves variations of its edit screen in the background. */
	public static function clear_ajax() {
		$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only compared.
		if ( wp_doing_ajax() && in_array( $action, array( 'woocommerce_load_variations', 'woocommerce_add_variation', 'woocommerce_save_variations' ), true ) && ! self::on_edit_screens() ) {
			self::take_off( self::VARIATION );
			self::take_off( self::SAVE );
		}
	}

	/* ---------------------------------------------------------------------
	 * Tabs
	 * ------------------------------------------------------------------- */

	private static function labels() {
		return array(
			'product' => __( 'Single products', 'shopglut' ),
			'order'   => __( 'Single orders', 'shopglut' ),
			'content' => __( 'Single pages', 'shopglut' ),
		);
	}

	private static function cap( $kind ) {
		return array( 'product' => 'edit_products', 'order' => 'edit_shop_orders', 'content' => 'edit_posts' )[ $kind ];
	}

	private static function slug( $module, $kind ) {
		return 'sg-item-' . $kind . '-' . $module;
	}

	/**
	 * Address of the settings of one item.
	 *
	 * @param string $module Module ID.
	 * @param string $kind   product | order | content.
	 * @param int    $id     Item ID; 0: the list.
	 * @return string
	 */
	public static function url( $module, $kind, $id = 0 ) {
		return admin_url( 'admin.php?page=' . self::slug( $module, $kind ) . ( $id ? '&item=' . (int) $id : '' ) );
	}

	public static function menu() {
		foreach ( self::labels() as $kind => $label ) {
			foreach ( self::modules( $kind ) as $module ) {
				ShopGlut_Admin::add_page( $module, $label, self::cap( $kind ), self::slug( $module, $kind ), array( __CLASS__, 'page' ) );
			}
		}
	}

	/** Kind and module of the open page, or null. */
	private static function here() {
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return preg_match( '/^sg-item-(product|order|content)-([a-z0-9-]+)$/', $page, $m ) && in_array( $m[2], self::modules( $m[1] ), true ) ? array( $m[1], $m[2] ) : null;
	}

	public static function screen_ids( $ids ) {
		$here = is_admin() ? self::here() : null;
		if ( $here ) {
			$ids[] = 'admin_page_' . self::slug( $here[1], $here[0] );
		}
		return $ids;
	}

	/** The open item, when the current user may edit it. */
	private static function item( $kind, $module, $id ) {
		if ( ! $id || ! current_user_can( self::cap( $kind ) ) ) {
			return null;
		}
		if ( 'order' === $kind ) {
			$order = wc_get_order( $id );
			return $order && 'shop_order' === $order->get_type() ? $order : null;
		}
		$post = get_post( $id );
		$ok   = $post && 'trash' !== $post->post_status && ( 'product' === $kind ? 'product' === $post->post_type : in_array( $post->post_type, self::types( $module ), true ) );
		return $ok && current_user_can( 'edit_post', $id ) ? $post : null;
	}

	/** Set the globals the fields read, as the edit screen does. */
	private static function globals( $kind, $item ) {
		global $post, $thepostid, $product_object, $theorder;
		if ( 'order' === $kind ) {
			$theorder = $item;
			return;
		}
		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- the edit screen this page stands in for sets the same ones.
		$post      = $item;
		$thepostid = $item->ID;
		// phpcs:enable
		if ( 'product' === $kind ) {
			$product_object = wc_get_product( $item->ID );
		}
	}

	/** Run something as if the edit screen of the item was open. */
	private static function as_edit_screen( $kind, $item, $what ) {
		$real = $GLOBALS['current_screen'] ?? null;
		$name = 'order' === $kind ? self::order_screens()[1] : $item->post_type;
		$GLOBALS['current_screen'] = WP_Screen::get( $name ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back below.
		try {
			$what( $name );
		} finally {
			$GLOBALS['current_screen'] = $real; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
	}

	public static function assets() {
		$here = self::here();
		$item = $here ? self::item( $here[0], $here[1], isset( $_GET['item'] ) ? absint( $_GET['item'] ) : 0 ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $here ) {
			return;
		}
		wp_enqueue_style( 'sg-item-screens', SHOPGLUT_URL . 'global-assets/css/item-screens.css', array(), SHOPGLUT_VERSION );
		if ( ! $item ) {
			return;
		}
		self::globals( $here[0], $item );
		wp_enqueue_script( 'sg-item-screens', SHOPGLUT_URL . 'global-assets/js/item-screens.js', array( 'jquery' ), SHOPGLUT_VERSION, true );
		// After WooCommerce registered its scripts.
		add_action(
			'admin_enqueue_scripts',
			static function () use ( $here, $item ) {
				self::as_edit_screen( $here[0], $item, static function () use ( $here ) {
					self::run( '/^admin_enqueue_scripts$/', $here[1], array( 'order' === $here[0] ? 'woocommerce_page_wc-orders' : 'post.php' ) );
				} );
			},
			50
		);
	}

	/* ---------------------------------------------------------------------
	 * The list
	 * ------------------------------------------------------------------- */

	public static function page() {
		$here = self::here();
		if ( ! $here || ! current_user_can( self::cap( $here[0] ) ) ) {
			return;
		}
		list( $kind, $module ) = $here;
		$id   = isset( $_GET['item'] ) ? absint( $_GET['item'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$item = self::item( $kind, $module, $id );
		echo '<div class="wrap sg-item">';
		if ( $item ) {
			self::form( $kind, $module, $item );
		} else {
			if ( $id ) {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'This item was not found, or you may not edit it.', 'shopglut' ) . '</p></div>';
			}
			self::index( $kind, $module );
		}
		echo '</div>';
	}

	/** Items of one list page: rows, number of pages. */
	private static function find( $kind, $module, $search, $page ) {
		$rows = array();
		if ( 'order' === $kind ) {
			$args = array( 'type' => 'shop_order', 'limit' => self::PER_PAGE, 'paged' => $page, 'paginate' => true, 'orderby' => 'date', 'order' => 'DESC' );
			if ( '' !== $search ) {
				$ids = array_filter( array_map( 'absint', wc_order_search( ltrim( $search, '#' ) ) ) );
				if ( ! $ids ) {
					return array( array(), 0 );
				}
				$args['post__in'] = $ids;
			}
			$found = wc_get_orders( $args );
			foreach ( $found->orders as $order ) {
				$rows[] = array( $order->get_id(), '', '#' . $order->get_order_number() . ' ' . $order->get_formatted_billing_full_name(), wc_get_order_status_name( $order->get_status() ), $order->get_date_created() ? $order->get_date_created()->date_i18n( get_option( 'date_format' ) ) : '' );
			}
			return array( $rows, (int) $found->max_num_pages );
		}
		$query = new WP_Query( array( 'post_type' => 'product' === $kind ? 'product' : self::types( $module ), 'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ), 's' => $search, 'posts_per_page' => self::PER_PAGE, 'paged' => $page, 'orderby' => array( 'title' => 'ASC', 'ID' => 'ASC' ) ) );
		foreach ( $query->posts as $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$product = 'product' === $kind ? wc_get_product( $post->ID ) : null;
			$types   = $product ? wc_get_product_types() : array();
			$rows[]  = array( $post->ID, $product ? $product->get_image( array( 40, 40 ) ) : '', '' !== $post->post_title ? $post->post_title : __( '(no title)', 'shopglut' ), $product ? ( $types[ $product->get_type() ] ?? $product->get_type() ) : get_post_type_object( $post->post_type )->labels->singular_name, 'publish' === $post->post_status ? '' : get_post_status_object( $post->post_status )->label );
		}
		return array( $rows, (int) $query->max_num_pages );
	}

	private static function index( $kind, $module ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a search in a list.
		$search = isset( $_GET['s'] ) && is_string( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$page   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$texts = array(
			'product' => array( __( 'Choose a product to change its own settings.', 'shopglut' ), __( 'Search products', 'shopglut' ), __( 'No products found.', 'shopglut' ) ),
			'order'   => array( __( 'Choose an order.', 'shopglut' ), __( 'Number, name or email', 'shopglut' ), __( 'No orders found.', 'shopglut' ) ),
			'content' => array( __( 'Choose a page or post.', 'shopglut' ), __( 'Search pages', 'shopglut' ), __( 'Nothing found.', 'shopglut' ) ),
		);
		list( $rows, $pages ) = self::find( $kind, $module, $search, $page );
		echo '<h1>' . esc_html( self::labels()[ $kind ] ) . '</h1><p>' . esc_html( $texts[ $kind ][0] ) . '</p>';
		echo '<form method="get" class="sg-item-search"><input type="hidden" name="page" value="' . esc_attr( self::slug( $module, $kind ) ) . '"><label class="screen-reader-text" for="sg-item-s">' . esc_html( $texts[ $kind ][1] ) . '</label><input type="search" id="sg-item-s" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr( $texts[ $kind ][1] ) . '"> <button class="button">' . esc_html__( 'Search', 'shopglut' ) . '</button></form>';
		if ( ! $rows ) {
			echo '<p>' . esc_html( $texts[ $kind ][2] ) . '</p>';
			return;
		}
		echo '<table class="widefat striped sg-item-list"><tbody>';
		foreach ( $rows as $row ) {
			$url = self::url( $module, $kind, $row[0] );
			echo '<tr>' . ( 'product' === $kind ? '<td class="sg-item-pic">' . wp_kses_post( $row[1] ) . '</td>' : '' ) . '<td><a class="row-title" href="' . esc_url( $url ) . '">' . esc_html( $row[2] ) . '</a></td><td>' . esc_html( $row[3] ) . '</td><td>' . esc_html( $row[4] ) . '</td><td class="sg-item-go"><a class="button" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( /* translators: %s: name. */ sprintf( __( 'Settings of %s', 'shopglut' ), $row[2] ) ) . '">' . esc_html__( 'Settings', 'shopglut' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', self::url( $module, $kind ) . ( '' !== $search ? '&s=' . rawurlencode( $search ) : '' ) ), 'format' => '', 'total' => $pages, 'current' => $page ) ) ) . '</div></div>';
		}
	}

	/* ---------------------------------------------------------------------
	 * The fields of one item
	 * ------------------------------------------------------------------- */

	private static function form( $kind, $module, $item ) {
		$id    = 'order' === $kind ? $item->get_id() : $item->ID;
		$name  = 'order' === $kind ? '#' . $item->get_order_number() . ' ' . $item->get_formatted_billing_full_name() : get_the_title( $item );
		$pages = 1;
		$vpage = isset( $_GET['vpage'] ) ? max( 1, absint( $_GET['vpage'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		self::globals( $kind, $item );
		echo '<p class="sg-item-back"><a href="' . esc_url( self::url( $module, $kind ) ) . '">&larr; ' . esc_html( self::labels()[ $kind ] ) . '</a></p><h1>' . esc_html( $name ) . '</h1>';
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Saved.', 'shopglut' ) . '</p></div>';
		}
		$others = self::modules( $kind );
		if ( count( $others ) > 1 ) {
			echo '<nav class="sg-item-others" aria-label="' . esc_attr__( 'Settings of other modules for this item', 'shopglut' ) . '">';
			foreach ( $others as $other ) {
				$object = ShopGlut_Modules::instance()->get( $other );
				$info   = $object ? $object->info() : array();
				echo '<a href="' . esc_url( self::url( $other, $kind, $id ) ) . '"' . ( $other === $module ? ' aria-current="page"' : '' ) . '>' . esc_html( $info['title'] ?? $other ) . '</a>';
			}
			echo '</nav>';
		}
		ob_start();
		self::as_edit_screen( $kind, $item, static function ( $screen ) use ( $kind, $module, $item, $vpage, &$pages ) {
			if ( 'product' === $kind ) {
				self::product_fields( $module, $item );
			}
			self::boxes( $kind, $module, $item, $screen );
			if ( 'product' === $kind ) {
				$pages = self::variations( $module, $item, $vpage );
			}
		} );
		$fields = ob_get_clean();
		if ( '' === trim( $fields ) ) {
			echo '<p>' . esc_html( 'custom-fields' === $module ? __( 'No field group belongs here. Make one under Field groups and choose where it shows.', 'shopglut' ) : __( 'This module has nothing to set here.', 'shopglut' ) ) . '</p>';
			return;
		}
		$type = 'product' === $kind && $GLOBALS['product_object'] ? $GLOBALS['product_object']->get_type() : '';
		// Scripts of the modules look for the form by the ID it has on the edit screen.
		echo '<form id="post" name="post" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-type="' . esc_attr( $type ) . '"><input type="hidden" name="action" value="sg_item_save"><input type="hidden" name="sg_kind" value="' . esc_attr( $kind ) . '"><input type="hidden" name="sg_module" value="' . esc_attr( $module ) . '"><input type="hidden" name="post_ID" id="post_ID" value="' . (int) $id . '"><input type="hidden" name="vpage" value="' . (int) $vpage . '">';
		wp_nonce_field( 'sg_item_' . $kind . '_' . $module . '_' . $id, 'sg_item_nonce', false );
		echo $fields; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- printed by the modules, escaped there.
		echo '<p class="sg-item-save"><button type="submit" class="button button-primary button-large">' . esc_html__( 'Save', 'shopglut' ) . '</button></p></form>';
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . esc_html__( 'More variations (save first):', 'shopglut' ) . ' ' . wp_kses_post( paginate_links( array( 'base' => self::url( $module, $kind, $id ) . '&vpage=%#%', 'format' => '', 'total' => $pages, 'current' => $vpage ) ) ) . '</div></div>';
		}
	}

	/** Fields that sat in the "Product data" box. */
	private static function product_fields( $module, $post ) {
		ob_start();
		self::run( '/^woocommerce_product_options_\w+$/', $module, array() );
		$options = ob_get_clean();
		$tabs    = array();
		foreach ( self::callbacks( '/^woocommerce_product_data_tabs$/', $module ) as $one ) {
			$tabs = (array) call_user_func( $one['callback'], $tabs );
		}
		ob_start();
		self::run( '/^woocommerce_product_data_panels$/', $module, array() );
		$panels = ob_get_clean();
		if ( '' === trim( $options . $panels ) ) {
			return;
		}
		echo '<div id="woocommerce-product-data" class="postbox sg-item-box"><div class="inside"><div class="panel-wrap product_data">';
		foreach ( $tabs as $tab ) {
			// Some modules start their editor when their tab is opened.
			echo '<a class="sg-item-tab" href="#' . esc_attr( $tab['target'] ?? '' ) . '">' . esc_html( wp_strip_all_tags( $tab['label'] ?? '' ) ) . '</a>';
		}
		// Some modules close WooCommerce's field group and start their own.
		echo '' !== trim( $options ) ? '<div class="panel woocommerce_options_panel"><div class="options_group">' . $options . '</div></div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- printed by the modules.
		echo $panels . '</div></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- printed by the modules.
	}

	/** Boxes of the edit screen. */
	private static function boxes( $kind, $module, $item, $screen ) {
		global $wp_meta_boxes;
		$real          = $wp_meta_boxes;
		$wp_meta_boxes = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back below.
		self::run( '/^add_meta_boxes$/', $module, array( $screen, $item ) );
		if ( 'order' !== $kind ) {
			self::run( '/^add_meta_boxes_' . preg_quote( $item->post_type, '/' ) . '$/', $module, array( $item ) );
		}
		$mine          = $wp_meta_boxes[ $screen ] ?? array();
		$wp_meta_boxes = $real; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		foreach ( array( 'normal', 'advanced', 'side' ) as $context ) {
			foreach ( array( 'high', 'core', 'default', 'low' ) as $priority ) {
				foreach ( array_filter( $mine[ $context ][ $priority ] ?? array() ) as $box ) {
					echo '<div id="' . esc_attr( $box['id'] ) . '" class="postbox sg-item-box' . ( 'side' === $context ? ' is-small' : '' ) . '"><h2>' . wp_kses_post( $box['title'] ) . '</h2><div class="inside">';
					call_user_func( $box['callback'], $item, $box );
					echo '</div></div>';
				}
			}
		}
	}

	/** Fields of each variation; returns the number of pages. */
	private static function variations( $module, $post, $page ) {
		$product = $GLOBALS['product_object'];
		$draw    = self::callbacks( self::VARIATION, $module );
		if ( ! $draw || ! $product || ! $product->is_type( 'variable' ) ) {
			return 1;
		}
		$ids = $product->get_children();
		foreach ( array_values( array_slice( $ids, ( $page - 1 ) * self::PER_VARIATIONS, self::PER_VARIATIONS ) ) as $i => $id ) {
			$variation = wc_get_product( $id );
			if ( ! $variation ) {
				continue;
			}
			ob_start();
			foreach ( $draw as $one ) {
				call_user_func_array( $one['callback'], array_slice( array( $i, array(), get_post( $id ) ), 0, $one['args'] ) );
			}
			$html = ob_get_clean();
			if ( '' !== trim( $html ) ) {
				/* translators: 1: ID, 2: choices, like "Red, Large". */
				echo '<div class="postbox sg-item-box woocommerce_variation"><h2>' . esc_html( sprintf( __( 'Variation #%1$d: %2$s', 'shopglut' ), $id, wc_get_formatted_variation( $variation, true, false ) ) ) . '</h2><div class="inside"><input type="hidden" class="variable_post_id" name="variable_post_id[' . (int) $i . ']" value="' . (int) $id . '">' . $html . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- printed by the modules.
			}
		}
		return (int) ceil( count( $ids ) / self::PER_VARIATIONS );
	}

	/** Save the fields with the functions of the module, in the order of the edit screen. */
	public static function save() {
		$kind   = isset( $_POST['sg_kind'] ) ? sanitize_key( $_POST['sg_kind'] ) : '';
		$module = isset( $_POST['sg_module'] ) ? sanitize_key( $_POST['sg_module'] ) : '';
		$id     = isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0;
		check_admin_referer( 'sg_item_' . $kind . '_' . $module . '_' . $id, 'sg_item_nonce' );
		$item = isset( self::labels()[ $kind ] ) && in_array( $module, self::modules( $kind ), true ) ? self::item( $kind, $module, $id ) : null;
		if ( ! $item ) {
			wp_die( esc_html__( 'You may not edit this item.', 'shopglut' ), 403 );
		}
		self::globals( $kind, $item );
		if ( 'order' === $kind ) {
			self::run( '/^woocommerce_process_shop_order_meta$/', $module, array( $id, $item ) );
		} else {
			// Runs save_post once, for the boxes and for everything else that follows a changed product.
			wp_update_post( array( 'ID' => $id ) );
		}
		if ( 'product' === $kind ) {
			self::save_product( $module, $id );
		}
		$vpage = isset( $_POST['vpage'] ) ? absint( $_POST['vpage'] ) : 1;
		wp_safe_redirect( self::url( $module, $kind, $id ) . '&saved=1' . ( $vpage > 1 ? '&vpage=' . $vpage : '' ) );
		exit;
	}

	private static function save_product( $module, $id ) {
		$product = wc_get_product( $id );
		if ( ! $product ) {
			return;
		}
		self::run( '/^woocommerce_admin_process_product_object$/', $module, array( $product ) );
		$product->save();
		self::run( '/^woocommerce_process_product_meta$/', $module, array( $id, get_post( $id ) ) );
		$children = array_map( 'intval', $product->get_children() );
		foreach ( isset( $_POST['variable_post_id'] ) ? array_map( 'absint', (array) $_POST['variable_post_id'] ) : array() as $i => $child ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in save().
			$variation = in_array( $child, $children, true ) ? wc_get_product( $child ) : null;
			if ( ! $variation ) {
				continue;
			}
			self::run( '/^woocommerce_admin_process_variation_object$/', $module, array( $variation, (int) $i ) );
			$variation->save();
			self::run( '/^woocommerce_save_product_variation$/', $module, array( $child, (int) $i ) );
		}
		wc_delete_product_transients( $id );
	}
}
