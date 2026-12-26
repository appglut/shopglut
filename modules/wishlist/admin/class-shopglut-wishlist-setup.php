<?php
/**
 * Wishlist setup wizard and importer (admin.php?page=shopglut-wishlist-setup).
 *
 * The wizard writes the most-used settings into the Wishlist module option in one step. The importer
 * copies customers' wishlists from YITH, TI, MoreConvert and WPC Smart Wishlist (the tables or options
 * those plugins leave behind, even when they are deactivated). Default lists go to the customer's
 * wishlist; other named lists become extra lists (shown with ShopGlut Pro).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Wishlist_Setup class.
 */
class ShopGlut_Wishlist_Setup {

	const SLUG = 'shopglut-wishlist-setup';
	const DONE = 'shopglut_wishlist_setup_done';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 30 );
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'admin_post_shopglut_wishlist_setup', array( $this, 'save' ) );
		add_action( 'admin_post_shopglut_wishlist_import', array( $this, 'import' ) );
		add_action( 'admin_post_shopglut_wishlist_setup_dismiss', array( $this, 'dismiss' ) );
		add_action( 'current_screen', array( $this, 'page_title' ) );
	}

	/**
	 * A page without a menu item has no <title>: give it one.
	 *
	 * @return void
	 */
	public function page_title() {
		if ( isset( $_GET['page'] ) && self::SLUG === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads the page name.
			$GLOBALS['title'] = __( 'Wishlist Setup', 'shopglut' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Read by admin-header.php.
		}
	}

	/**
	 * Capability.
	 *
	 * @return string
	 */
	private static function cap() {
		return ShopGlut_Admin::cap( 'module:wishlist' );
	}

	/**
	 * Register the page (not in the menu).
	 *
	 * @return void
	 */
	public function menu() {
		ShopGlut_Admin::add_page( 'wishlist', __( 'Wishlist Setup', 'shopglut' ), self::cap(), self::SLUG, array( $this, 'render' ) );
	}

	/**
	 * Setup notice on the Dashboard and Plugins screens until the wizard is done or dismissed.
	 *
	 * @return void
	 */
	public function notice() {
		$screen = get_current_screen();
		if ( get_option( self::DONE ) || ! current_user_can( self::cap() ) || ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a> <a class="button-link" href="%5$s">%6$s</a></p></div>',
			esc_html__( 'ShopGlut Wishlist is on.', 'shopglut' ),
			esc_html__( 'Choose where the buttons go, or import the wishlists of another wishlist plugin, in one step.', 'shopglut' ),
			esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ),
			esc_html__( 'Set up the wishlist', 'shopglut' ),
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=shopglut_wishlist_setup_dismiss' ), 'shopglut_wishlist_setup_dismiss' ) ),
			esc_html__( 'Dismiss', 'shopglut' )
		);
	}

	/**
	 * Hide the notice.
	 *
	 * @return void
	 */
	public function dismiss() {
		check_admin_referer( 'shopglut_wishlist_setup_dismiss' );
		if ( current_user_can( self::cap() ) ) {
			update_option( self::DONE, 1, false );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Saved module options.
	 *
	 * @return array
	 */
	private static function options() {
		$o = get_option( ShopGlut_Panels::module_option( 'wishlist' ), array() );
		return is_array( $o ) ? $o : array();
	}

	/**
	 * An option value with a default.
	 *
	 * @param array  $o       Options.
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	private static function get( $o, $key, $default ) {
		return isset( $o[ $key ] ) && '' !== $o[ $key ] ? $o[ $key ] : $default;
	}

	/**
	 * Radio group.
	 *
	 * @param string $name    Field.
	 * @param array  $choices value => label.
	 * @param string $value   Current.
	 * @return void
	 */
	private static function radios( $name, $choices, $value ) {
		echo '<fieldset>';
		foreach ( $choices as $key => $label ) {
			echo '<label style="display:block;margin:4px 0"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $key ) . '"' . checked( (string) $value, (string) $key, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		echo '</fieldset>';
	}

	/**
	 * The page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}
		$o       = self::options();
		$page_id = (int) self::get( $o, 'wishlist-general-page', (int) get_option( ShopGlut_Wishlist::PAGE, 0 ) );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- result messages.
		$saved    = ! empty( $_GET['saved'] );
		$imported = isset( $_GET['imported'] ) ? sanitize_text_field( wp_unslash( $_GET['imported'] ) ) : '';
		// phpcs:enable
		?>
		<div class="wrap sgwl-setup" style="max-width:860px">
			<h1><?php esc_html_e( 'Wishlist Setup', 'shopglut' ); ?></h1>
			<?php if ( $saved ) : ?>
				<div class="notice notice-success"><p>
					<?php esc_html_e( 'Saved. Every other option is in the Wishlist settings.', 'shopglut' ); ?>
					<a href="<?php echo esc_url( ShopGlut_Admin::url( ShopGlut_Admin::module_slug( 'wishlist' ), array( 'tab' => 'settings' ) ) ); ?>"><?php esc_html_e( 'Open the settings', 'shopglut' ); ?></a>
				</p></div>
			<?php endif; ?>
			<?php if ( '' !== $imported ) : ?>
				<?php $n = array_map( 'intval', explode( '-', $imported ) ) + array( 0, 0, 0 ); ?>
				<div class="notice notice-success"><p>
					<?php
					/* translators: 1: customers, 2: products, 3: lists */
					echo esc_html( sprintf( __( 'Imported: %1$d customers, %2$d saved products, %3$d extra lists.', 'shopglut' ), $n[0], $n[1], $n[2] ) );
					?>
				</p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="shopglut_wishlist_setup">
				<?php wp_nonce_field( 'shopglut_wishlist_setup' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="sgwl-page"><?php esc_html_e( '1. Wishlist page', 'shopglut' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'page_id',
									'id'                => 'sgwl-page',
									'selected'          => (int) $page_id,
									'show_option_none'  => esc_html__( '— Create a Wishlist page —', 'shopglut' ),
									'option_none_value' => 0,
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'The page gets the [shopglut_wishlist] shortcode (or use the Wishlist block).', 'shopglut' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '2. Who can save products', 'shopglut' ); ?></th>
						<td><?php self::radios( 'login', array( '0' => __( 'Everyone (guests too, merged into their account when they log in)', 'shopglut' ), '1' => __( 'Logged-in customers only', 'shopglut' ) ), (string) (int) self::get( $o, 'wishlist-require-login', 0 ) ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '3. Button on the product page', 'shopglut' ); ?></th>
						<td>
							<?php
							self::radios(
								'product_position',
								array(
									'after-cart'  => __( 'After the Add to cart button', 'shopglut' ),
									'before-cart' => __( 'Before the Add to cart button', 'shopglut' ),
									'after-price' => __( 'After the price', 'shopglut' ),
									'after-title' => __( 'After the title', 'shopglut' ),
									'shortcode'   => __( 'Nowhere (I place it with the block or shortcode)', 'shopglut' ),
								),
								(string) self::get( $o, 'wishlist-product-position', 'after-cart' )
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '4. Button in product lists', 'shopglut' ); ?></th>
						<td>
							<?php
							self::radios(
								'loop_position',
								array(
									'on-image'    => __( 'Heart icon on the product image', 'shopglut' ),
									'after-cart'  => __( 'After the Add to cart button', 'shopglut' ),
									'before-cart' => __( 'Before the Add to cart button', 'shopglut' ),
									'none'        => __( 'No button in lists', 'shopglut' ),
								),
								self::get( $o, 'wishlist-enable-shop-page', 1 ) ? (string) self::get( $o, 'wishlist-shop-position', 'after-cart' ) : 'none'
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '5. Button style', 'shopglut' ); ?></th>
						<td><?php self::radios( 'style', array( 'button-with-icon' => __( 'Icon and text', 'shopglut' ), 'only-button' => __( 'Text only', 'shopglut' ), 'only-icon' => __( 'Icon only', 'shopglut' ) ), (string) self::get( $o, 'wishlist-product-option', 'button-with-icon' ) ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '6. Where customers find their wishlist', 'shopglut' ); ?></th>
						<td>
							<label style="display:block;margin:4px 0"><input type="checkbox" name="menu" value="1" <?php checked( (bool) self::get( $o, 'wishlist-enable-menu-btn', 1 ) ); ?>> <?php esc_html_e( 'Heart with a counter in the main menu', 'shopglut' ); ?></label>
							<label style="display:block;margin:4px 0"><input type="checkbox" name="account" value="1" <?php checked( (bool) self::get( $o, 'wishlist-page-account-page', 1 ) ); ?>> <?php esc_html_e( 'A Wishlist tab in My Account', 'shopglut' ); ?></label>
							<label style="display:block;margin:4px 0"><input type="checkbox" name="floating" value="1" <?php checked( (bool) self::get( $o, 'wishlist-floating-button', 0 ) ); ?>> <?php esc_html_e( 'A floating heart button in the corner (opens a side drawer)', 'shopglut' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '7. After adding a product', 'shopglut' ); ?></th>
						<td><?php self::radios( 'notify', array( 'side-notification' => __( 'Show a small notification', 'shopglut' ), 'popup-notification' => __( 'Show a popup', 'shopglut' ), 'redirect' => __( 'Go to the wishlist page', 'shopglut' ), 'notification-off' => __( 'Nothing (the button changes)', 'shopglut' ) ), 'redirect' === self::get( $o, 'wishlist-after-add', 'notify' ) ? 'redirect' : (string) self::get( $o, 'wishlist-general-notification', 'side-notification' ) ); ?></td>
					</tr>
				</table>
				<?php submit_button( __( 'Save and finish', 'shopglut' ) ); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Import from another wishlist plugin', 'shopglut' ); ?></h2>
			<p><?php esc_html_e( 'Copies the saved products of logged-in customers. Products already in a customer\'s wishlist are not duplicated, so running an import twice is safe. Guest lists are kept in browsers and cannot be imported.', 'shopglut' ); ?></p>
			<?php $sources = self::sources(); ?>
			<?php if ( ! array_filter( $sources ) ) : ?>
				<p><em><?php esc_html_e( 'No YITH, TI, MoreConvert or WPC wishlist data was found on this site.', 'shopglut' ); ?></em></p>
			<?php endif; ?>
			<table class="widefat striped" style="max-width:640px">
				<tbody>
				<?php foreach ( self::labels() as $key => $label ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $label ); ?></strong></td>
						<td>
							<?php
							/* translators: %d: number of saved products */
							echo $sources[ $key ] ? esc_html( sprintf( _n( '%d saved product found', '%d saved products found', $sources[ $key ], 'shopglut' ), $sources[ $key ] ) ) : esc_html__( 'Nothing found', 'shopglut' );
							?>
						</td>
						<td style="text-align:right">
							<?php if ( $sources[ $key ] ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="shopglut_wishlist_import">
									<input type="hidden" name="source" value="<?php echo esc_attr( $key ); ?>">
									<?php wp_nonce_field( 'shopglut_wishlist_import' ); ?>
									<button class="button"><?php esc_html_e( 'Import', 'shopglut' ); ?></button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Save the wizard.
	 *
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		check_admin_referer( 'shopglut_wishlist_setup' );
		$o    = self::options();
		$post = function ( $key, $default = '' ) {
			return isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : $default; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		};

		$page = absint( $post( 'page_id', '0' ) );
		if ( ! $page ) {
			$page = (int) wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Wishlist', 'shopglut' ),
					'post_content' => '<!-- wp:shortcode -->[shopglut_wishlist]<!-- /wp:shortcode -->',
				)
			);
		}
		if ( $page ) {
			$o['wishlist-general-page'] = $page;
			update_option( ShopGlut_Wishlist::PAGE, $page, false );
		}
		$o['wishlist-require-login'] = '1' === $post( 'login', '0' ) ? 1 : 0;

		$single = $post( 'product_position', 'after-cart' );
		if ( in_array( $single, array( 'after-cart', 'before-cart', 'after-price', 'after-title', 'shortcode' ), true ) ) {
			$o['wishlist-product-position']   = $single;
			$o['wishlist-enable-product-page'] = 1;
		}
		$loop = $post( 'loop_position', 'after-cart' );
		foreach ( array( 'shop', 'archive' ) as $ctx ) {
			$o[ 'wishlist-enable-' . $ctx . '-page' ] = 'none' === $loop ? 0 : 1;
			if ( 'none' !== $loop && in_array( $loop, array( 'on-image', 'after-cart', 'before-cart' ), true ) ) {
				$o[ 'wishlist-' . $ctx . '-position' ] = $loop;
			}
		}
		$style = $post( 'style', 'button-with-icon' );
		if ( in_array( $style, array( 'button-with-icon', 'only-button', 'only-icon' ), true ) ) {
			foreach ( array( 'product', 'shop', 'archive' ) as $ctx ) {
				$o[ 'wishlist-' . $ctx . '-option' ] = $style;
			}
		}
		$o['wishlist-enable-menu-btn']   = $post( 'menu' ) ? 1 : 0;
		$o['wishlist-page-account-page'] = $post( 'account' ) ? 1 : 0;
		$o['wishlist-floating-button']   = $post( 'floating' ) ? 1 : 0;
		if ( $o['wishlist-floating-button'] && empty( $o['wishlist-mini'] ) ) {
			$o['wishlist-mini'] = 'drawer';
		}
		$notify = $post( 'notify', 'side-notification' );
		if ( 'redirect' === $notify ) {
			$o['wishlist-after-add'] = 'redirect';
		} elseif ( in_array( $notify, array( 'side-notification', 'popup-notification', 'notification-off' ), true ) ) {
			$o['wishlist-after-add']            = 'notify';
			$o['wishlist-general-notification'] = $notify;
		}

		update_option( ShopGlut_Panels::module_option( 'wishlist' ), $o );
		update_option( self::DONE, 1, false );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&saved=1' ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Importer
	 * ------------------------------------------------------------------- */

	/**
	 * Source names.
	 *
	 * @return array
	 */
	private static function labels() {
		return array(
			'yith' => 'YITH WooCommerce Wishlist',
			'ti'   => 'TI WooCommerce Wishlist',
			'mc'   => 'MoreConvert Wishlist',
			'wpc'  => 'WPC Smart Wishlist',
		);
	}

	/**
	 * Whether a table exists.
	 *
	 * @param string $table Table.
	 * @return bool
	 */
	private static function table( $table ) {
		global $wpdb;
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Saved products found per source.
	 *
	 * @return array source => count
	 */
	public static function sources() {
		global $wpdb;
		$out = array_fill_keys( array_keys( self::labels() ), 0 );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- reading other plugins' tables once, on an admin screen.
		if ( self::table( $wpdb->prefix . 'yith_wcwl' ) ) {
			$out['yith'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id > 0', $wpdb->prefix . 'yith_wcwl' ) );
		}
		if ( self::table( $wpdb->prefix . 'tinvwl_items' ) ) {
			$out['ti'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE author > 0', $wpdb->prefix . 'tinvwl_items' ) );
		}
		if ( self::table( $wpdb->prefix . 'wlfmc_wishlist_items' ) && self::table( $wpdb->prefix . 'wlfmc_wishlists' ) ) {
			$out['mc'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i i JOIN %i l ON l.ID = i.wishlist_id WHERE COALESCE(i.user_id, l.user_id) > 0', $wpdb->prefix . 'wlfmc_wishlist_items', $wpdb->prefix . 'wlfmc_wishlists' ) );
		}
		$out['wpc'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = %s", 'woosw_key' ) );
		// phpcs:enable
		return $out;
	}

	/**
	 * Rows of a source: user, list (ext ID, name, privacy, default), product, qty, price, time, note.
	 *
	 * @param string $source Source.
	 * @return array[]
	 */
	private static function rows( $source ) {
		global $wpdb;
		$rows = array();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- one-off import from other plugins' tables.
		if ( 'yith' === $source ) {
			$privacy = array( 'public', 'shared', 'private' );
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT i.prod_id, i.quantity, i.user_id, i.wishlist_id, i.original_price, i.dateadded, l.wishlist_name, l.wishlist_privacy, l.is_default FROM %i i LEFT JOIN %i l ON l.ID = i.wishlist_id WHERE i.user_id > 0', $wpdb->prefix . 'yith_wcwl', $wpdb->prefix . 'yith_wcwl_lists' ), ARRAY_A ) as $r ) {
				$rows[] = array( (int) $r['user_id'], 'yith:' . $r['wishlist_id'], (string) $r['wishlist_name'], $privacy[ (int) $r['wishlist_privacy'] ] ?? 'shared', (bool) $r['is_default'] || null === $r['is_default'], (int) $r['prod_id'], (int) $r['quantity'], $r['original_price'], strtotime( (string) $r['dateadded'] ), '' );
			}
		} elseif ( 'ti' === $source ) {
			$privacy = array(
				'public'  => 'public',
				'share'   => 'shared',
				'private' => 'private',
			);
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT i.product_id, i.variation_id, i.author, i.wishlist_id, i.quantity, i.price, i.date, l.title, l.status, l.type FROM %i i LEFT JOIN %i l ON l.ID = i.wishlist_id WHERE i.author > 0', $wpdb->prefix . 'tinvwl_items', $wpdb->prefix . 'tinvwl_lists' ), ARRAY_A ) as $r ) {
				$rows[] = array( (int) $r['author'], 'ti:' . $r['wishlist_id'], (string) $r['title'], $privacy[ (string) $r['status'] ] ?? 'shared', 'list' !== $r['type'], (int) $r['variation_id'] ? (int) $r['variation_id'] : (int) $r['product_id'], (int) $r['quantity'], $r['price'], strtotime( (string) $r['date'] ), '' );
			}
		} elseif ( 'mc' === $source ) {
			$privacy = array( 'public', 'shared', 'private' );
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT i.prod_id, i.quantity, COALESCE(i.user_id, l.user_id) AS uid, i.wishlist_id, i.note, i.original_price, i.dateadded, l.wishlist_name, l.wishlist_slug, l.wishlist_privacy, l.is_default FROM %i i JOIN %i l ON l.ID = i.wishlist_id WHERE COALESCE(i.user_id, l.user_id) > 0', $wpdb->prefix . 'wlfmc_wishlist_items', $wpdb->prefix . 'wlfmc_wishlists' ), ARRAY_A ) as $r ) {
				$rows[] = array( (int) $r['uid'], 'mc:' . $r['wishlist_id'], (string) ( $r['wishlist_name'] ? $r['wishlist_name'] : $r['wishlist_slug'] ), $privacy[ (int) $r['wishlist_privacy'] ] ?? 'shared', (bool) $r['is_default'], (int) $r['prod_id'], (int) $r['quantity'], $r['original_price'], strtotime( (string) $r['dateadded'] ), (string) $r['note'] );
			}
		} elseif ( 'wpc' === $source ) {
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s", 'woosw_key' ), ARRAY_A ) as $u ) {
				foreach ( (array) get_option( 'woosw_list_' . $u['meta_value'], array() ) as $pid => $data ) {
					$data   = is_array( $data ) ? $data : array( 'time' => (int) $data );
					$rows[] = array( (int) $u['user_id'], 'wpc', '', 'shared', true, (int) $pid, 1, $data['price'] ?? '', (int) ( $data['time'] ?? 0 ), (string) ( $data['note'] ?? '' ) );
				}
			}
		}
		// phpcs:enable
		return $rows;
	}

	/**
	 * Import one source.
	 *
	 * @return void
	 */
	public function import() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		check_admin_referer( 'shopglut_wishlist_import' );
		$source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
		if ( ! isset( self::labels()[ $source ] ) ) {
			wp_die( esc_html__( 'Unknown source.', 'shopglut' ) );
		}
		$by_user = array();
		foreach ( self::rows( $source ) as $r ) {
			if ( $r[0] && $r[5] && get_userdata( $r[0] ) && wc_get_product( $r[5] ) ) {
				$by_user[ $r[0] ][] = $r;
			}
		}
		$items_n = 0;
		$lists_n = 0;
		foreach ( $by_user as $user_id => $rows ) {
			$default = ShopGlut_Wishlist::user_items( $user_id );
			$lists   = ShopGlut_Wishlist::user_lists( $user_id );
			$have    = array_keys( $default );
			foreach ( $lists as $l ) {
				$have = array_merge( $have, array_keys( (array) ( $l['items'] ?? array() ) ) );
			}
			$have = array_map( 'intval', $have );
			$map  = array(); // Source list => our list ID.
			foreach ( $lists as $id => $l ) {
				if ( ! empty( $l['src'] ) ) {
					$map[ $l['src'] ] = (string) $id;
				}
			}
			foreach ( $rows as $r ) {
				list( , $ext, $name, $privacy, $is_default, $pid, $qty, $price, $time, $note ) = $r;
				$item = array(
					't' => $time ? $time : time(),
					'p' => '' !== (string) $price && null !== $price ? (float) $price : '',
					'q' => max( 1, (int) $qty ),
					'n' => sanitize_textarea_field( $note ),
				);
				if ( $is_default ) {
					if ( ! isset( $default[ $pid ] ) ) {
						$default[ $pid ] = $item;
						++$items_n;
					}
				} else {
					if ( ! isset( $map[ $ext ] ) ) {
						$id           = 'l' . strtolower( wp_generate_password( 7, false ) );
						$lists[ $id ] = array(
							'name'    => '' !== $name ? $name : __( 'Imported list', 'shopglut' ),
							'privacy' => $privacy,
							'created' => time(),
							'items'   => array(),
							'src'     => $ext,
						);
						$map[ $ext ]  = $id;
						++$lists_n;
					}
					if ( ! isset( $lists[ $map[ $ext ] ]['items'][ $pid ] ) ) {
						$lists[ $map[ $ext ] ]['items'][ $pid ] = $item;
						++$items_n;
					}
				}
				if ( ! in_array( $pid, $have, true ) ) {
					ShopGlut_Wishlist::bump( $pid, 1 );
					$have[] = $pid;
				}
			}
			ShopGlut_Wishlist::save_user_items( $user_id, $default );
			if ( $lists ) {
				ShopGlut_Wishlist::save_user_lists( $user_id, $lists );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&imported=' . count( $by_user ) . '-' . $items_n . '-' . $lists_n ) );
		exit;
	}
}
