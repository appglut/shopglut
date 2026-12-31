<?php
/**
 * Store Locator: your shops and pickup points (ShopGlut Stores in the admin), shown by [shopglut_stores] with
 * search, categories, "near me" distances, opening hours and a map of every store.
 *
 * The map draws OpenStreetMap tiles with a small script of our own; no map library or API key is needed.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Store_Locator class.
 */
class ShopGlut_Module_Store_Locator extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	const POST_TYPE = 'sg_store';
	const TAX       = 'sg_store_cat';
	const META      = '_sg_store_data';
	const DAYS      = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );

	/** @var array[]|null Sample stores of the demo page. */
	private $sample = null;

	public function id() {
		return 'store-locator';
	}

	public function info() {
		return array(
			'title'       => __( 'Store Locator', 'shopglut' ),
			'description' => __( 'A list of your shops or pickup points with search, map, hours and directions.', 'shopglut' ),
			'icon'        => 'faStore',
			'category'    => 'engagement',
			'layouts'       => true,
			'single_design' => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Store list template', 'shopglut' ),
			'layouts_label' => __( 'Store list templates', 'shopglut' ),
			'post_type'   => self::POST_TYPE,
			'items_label' => __( 'Stores', 'shopglut' ),
			'order'       => 125,
			'features'    => array(
				__( 'Stores with photo, contact details, categories and weekly hours with "Open now"', 'shopglut' ),
				__( 'Map of all stores (OpenStreetMap, no API key)', 'shopglut' ),
				__( 'Search by name or address, category and distance filters, nearest first', 'shopglut' ),
				__( 'Grouped markers with pop-ups, holidays and temporary closing', 'shopglut' ),
				__( '15 free templates with Preview and Customize, 20 more in Pro', 'shopglut' ),
				__( 'CSV import and export', 'shopglut' ),
			),
		);
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'store-locator', $key, $default );
	}

	public function boot() {
		$this->kit()->boot();
		add_action( 'init', array( $this, 'register_types' ) );
		add_shortcode( 'shopglut_stores', array( $this, 'shortcode' ) );
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_Store_Locator_Admin( $this );
		}
	}

	public function register_types() {
		register_post_type(
			self::POST_TYPE,
			apply_filters(
				'shopglut_store_post_type',
				array(
					'labels'    => array( 'name' => __( 'ShopGlut Stores', 'shopglut' ), 'singular_name' => __( 'Store', 'shopglut' ), 'add_new_item' => __( 'Add new store', 'shopglut' ), 'edit_item' => __( 'Edit store', 'shopglut' ), 'not_found' => __( 'No stores yet.', 'shopglut' ) ),
					'public'    => false,
					'show_ui'   => true,
					'show_in_menu' => false,
					'supports'  => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
					'capability_type' => 'page',
					'map_meta_cap'    => true,
				)
			)
		);
		register_taxonomy( self::TAX, self::POST_TYPE, array( 'labels' => array( 'name' => __( 'Store categories', 'shopglut' ), 'singular_name' => __( 'Store category', 'shopglut' ) ), 'public' => false, 'show_ui' => true, 'show_admin_column' => true, 'hierarchical' => true ) );
	}

	/**
	 * A "HH:MM-HH:MM" list (comma separated) as minute pairs. Anything else is dropped.
	 *
	 * @param string $text Text.
	 * @return array[]
	 */
	public static function periods( $text ) {
		$out = array();
		if ( preg_match_all( '/\b([01]?\d|2[0-4]):([0-5]\d)\s*(?:-|–|to)\s*([01]?\d|2[0-4]):([0-5]\d)\b/u', (string) $text, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $x ) {
				$out[] = array( min( 1440, $x[1] * 60 + $x[2] ), min( 1440, $x[3] * 60 + $x[4] ) );
			}
		}
		return $out;
	}

	/**
	 * Whether weekly hours are open at a time. A period that ends before it starts runs past midnight.
	 *
	 * @param array             $week     Day => text.
	 * @param DateTimeInterface $when     Time in the store's zone.
	 * @param string            $holidays Dates (2026-12-25) the store is closed.
	 * @return bool|null Null when no hours are set.
	 */
	public static function is_open( $week, $when, $holidays = '' ) {
		if ( ! array_filter( array_map( 'trim', $week ) ) ) {
			return null;
		}
		$day    = (int) $when->format( 'N' ) - 1;
		$minute = (int) $when->format( 'G' ) * 60 + (int) $when->format( 'i' );
		$off    = self::dates( $holidays );
		$before = ( new DateTimeImmutable( $when->format( 'Y-m-d' ), $when->getTimezone() ) )->modify( '-1 day' )->format( 'Y-m-d' );
		foreach ( in_array( $when->format( 'Y-m-d' ), $off, true ) ? array() : self::periods( $week[ self::DAYS[ $day ] ] ?? '' ) as $p ) {
			if ( $p[1] > $p[0] ? ( $minute >= $p[0] && $minute < $p[1] ) : $minute >= $p[0] ) {
				return true;
			}
		}
		foreach ( in_array( $before, $off, true ) ? array() : self::periods( $week[ self::DAYS[ ( $day + 6 ) % 7 ] ] ?? '' ) as $p ) {
			if ( $p[1] <= $p[0] && $minute < $p[1] ) {
				return true;
			}
		}
		return false;
	}

	/** The dates written in a text. */
	public static function dates( $text ) {
		preg_match_all( '/\b\d{4}-\d{2}-\d{2}\b/', (string) $text, $m );
		return $m[0];
	}

	/**
	 * Map position of an address, from OpenStreetMap's Nominatim.
	 *
	 * @param string $address Address.
	 * @return float[]|null Latitude and longitude.
	 */
	public static function geocode( $address ) {
		if ( '' === trim( (string) $address ) ) {
			return null;
		}
		$reply = wp_remote_get( 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' . rawurlencode( $address ), array( 'timeout' => 6 ) );
		$found = is_wp_error( $reply ) ? null : json_decode( wp_remote_retrieve_body( $reply ), true );
		return isset( $found[0]['lat'], $found[0]['lon'] ) ? array( (float) $found[0]['lat'], (float) $found[0]['lon'] ) : null;
	}

	/** Sanitize the data of a store. */
	public static function clean_data( $raw ) {
		$hours = array();
		foreach ( self::DAYS as $day ) {
			$hours[ $day ] = sanitize_text_field( (string) ( $raw['hours'][ $day ] ?? '' ) );
		}
		$number = static function ( $value, $limit ) {
			return is_numeric( $value ) && abs( (float) $value ) <= $limit ? (float) $value : null;
		};
		return array(
			'address' => sanitize_text_field( (string) ( $raw['address'] ?? '' ) ),
			'phone'   => sanitize_text_field( (string) ( $raw['phone'] ?? '' ) ),
			'email'   => sanitize_email( (string) ( $raw['email'] ?? '' ) ),
			'website' => esc_url_raw( (string) ( $raw['website'] ?? '' ), array( 'http', 'https' ) ),
			'hours_text' => sanitize_text_field( (string) ( $raw['hours_text'] ?? '' ) ),
			'hours'   => $hours,
			'closed'  => empty( $raw['closed'] ) ? 0 : 1,
			'holidays' => implode( ', ', self::dates( $raw['holidays'] ?? '' ) ),
			'lat'     => $number( $raw['lat'] ?? null, 90 ),
			'lng'     => $number( $raw['lng'] ?? null, 180 ),
		);
	}

	public static function store_data( $id ) {
		$data = get_post_meta( $id, self::META, true );
		return self::clean_data( is_array( $data ) ? $data : array() );
	}

	/** Stores typed as lines in the settings (the earlier format): Name | Address | Phone | Hours | lat,lng. */
	public function lines( $text ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$f = array_map( 'trim', explode( '|', $line ) );
			if ( '' === $f[0] ) {
				continue;
			}
			$at    = array_map( 'trim', explode( ',', $f[4] ?? '' ) ) + array( 1 => '' );
			$out[] = self::clean_data( array( 'address' => $f[1] ?? '', 'phone' => $f[2] ?? '', 'hours_text' => $f[3] ?? '', 'lat' => $at[0], 'lng' => $at[1] ) ) + array( 'id' => 0, 'name' => sanitize_text_field( $f[0] ), 'categories' => array(), 'image' => '', 'about' => '', 'url' => '' );
		}
		return $out;
	}

	/**
	 * Stores to show: published stores, or (while there are none) the lines of the settings.
	 *
	 * @param string $category Category slugs, comma separated.
	 * @return array[]
	 */
	public function stores( $category = '' ) {
		if ( null !== $this->sample ) {
			return $this->sample;
		}
		$args = array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => 1000, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
		if ( ! get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
			return '' === $category ? $this->lines( $this->opt( 'stores' ) ) : array();
		}
		if ( '' !== $category ) {
			$args['tax_query'] = array( array( 'taxonomy' => self::TAX, 'field' => 'slug', 'terms' => array_map( 'sanitize_title', explode( ',', $category ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$out = array();
		foreach ( get_posts( $args ) as $post ) {
			$terms = get_the_terms( $post, self::TAX );
			$out[] = self::store_data( $post->ID ) + array(
				'id'         => $post->ID,
				'name'       => get_the_title( $post ),
				'categories' => is_array( $terms ) ? wp_list_pluck( $terms, 'name', 'slug' ) : array(),
				'image'      => (string) get_the_post_thumbnail_url( $post, 'medium' ),
				'about'      => wp_strip_all_tags( $post->post_content ),
				'url'        => (string) apply_filters( 'shopglut_store_url', '', $post ),
			);
		}
		return $out;
	}

	/** The list with sample stores and a drawn map, for the demo page only. */
	public function demo() {
		$list  = array(
			array( __( 'Old Town Shop', 'shopglut' ), __( '12 Market Street', 'shopglut' ), 40.7126, -74.0132, 'shop', __( 'Shop', 'shopglut' ) ),
			array( __( 'Riverside Store', 'shopglut' ), __( '48 River Road', 'shopglut' ), 40.7211, -73.9961, 'shop', __( 'Shop', 'shopglut' ) ),
			array( __( 'Station Pickup Point', 'shopglut' ), __( '3 Station Square', 'shopglut' ), 40.7052, -73.9934, 'pickup', __( 'Pickup point', 'shopglut' ) ),
			array( __( 'Garden Corner', 'shopglut' ), __( '27 Garden Lane', 'shopglut' ), 40.7285, -74.0083, 'pickup', __( 'Pickup point', 'shopglut' ) ),
		);
		$hours = array_fill_keys( self::DAYS, '08:00-22:00' );
		$this->sample = array();
		foreach ( $list as $i => $one ) {
			$this->sample[] = self::clean_data( array( 'address' => $one[1], 'phone' => '555-010' . ( $i + 1 ), 'hours' => $hours, 'closed' => 2 === $i, 'lat' => $one[2], 'lng' => $one[3] ) ) + array( 'id' => 0, 'name' => $one[0], 'categories' => array( $one[4] => $one[5] ), 'image' => $this->url . 'images/sample-' . ( $i + 1 ) . '.svg', 'about' => '', 'url' => '' );
		}
		$html = $this->shortcode();
		wp_add_inline_script( 'sg-stores', 'sgStores.tile=' . wp_json_encode( $this->url . 'images/sample-map.svg' ) . ';', 'before' );
		$this->sample = null;
		return $html;
	}

	/** Directions link. */
	public static function directions( $s ) {
		$dest = null !== $s['lat'] && null !== $s['lng'] ? $s['lat'] . ',' . $s['lng'] : $s['address'];
		return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $dest );
	}

	/** One store of the list. */
	private function card( $s, $index ) {
		$point = null !== $s['lat'] && null !== $s['lng'] ? ' data-lat="' . esc_attr( $s['lat'] ) . '" data-lng="' . esc_attr( $s['lng'] ) . '"' : '';
		$color = sanitize_hex_color( (string) apply_filters( 'shopglut_store_pin_color', '', $s ) );
		$point .= $color ? ' data-color="' . esc_attr( $color ) . '"' : '';
		$h     = '<li data-i="' . (int) $index . '" data-name="' . esc_attr( $s['name'] ) . '" data-cat="' . esc_attr( implode( ' ', array_keys( $s['categories'] ) ) ) . '"' . $point . ' tabindex="0">';
		$h    .= $s['image'] && $this->opt( 'show_image', 1 ) ? '<img src="' . esc_url( $s['image'] ) . '" alt="" loading="lazy">' : '';
		$h    .= '<div class="sg-store-text">';
		$h    .= '<strong>' . ( $s['url'] ? '<a href="' . esc_url( $s['url'] ) . '">' . esc_html( $s['name'] ) . '</a>' : esc_html( $s['name'] ) ) . '</strong> <small class="sg-store-distance"></small>';
		$open  = self::is_open( $s['hours'], current_datetime(), $s['holidays'] );
		if ( $s['closed'] ) {
			$h .= ' <span class="sg-store-shut">' . esc_html__( 'Temporarily closed', 'shopglut' ) . '</span>';
		} elseif ( null !== $open && $this->opt( 'open_now', 1 ) ) {
			// Cached pages would keep a stale label: the browser works it out again from the data.
			$h .= ' <span class="sg-store-open' . ( $open ? ' is-open' : '' ) . '" data-hours="' . esc_attr( wp_json_encode( array_map( array( __CLASS__, 'periods' ), $s['hours'] ) ) ) . '" data-holidays="' . esc_attr( wp_json_encode( self::dates( $s['holidays'] ) ) ) . '">' . esc_html( $open ? __( 'Open now', 'shopglut' ) : __( 'Closed', 'shopglut' ) ) . '</span>';
		}
		$h .= $s['address'] ? '<br><span class="sg-store-address">' . esc_html( $s['address'] ) . '</span>' : '';
		$h .= $s['phone'] ? '<br><a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $s['phone'] ) ) . '">' . esc_html( $s['phone'] ) . '</a>' : '';
		$h .= $s['email'] ? '<br><a href="mailto:' . esc_attr( $s['email'] ) . '">' . esc_html( $s['email'] ) . '</a>' : '';
		$h .= $s['website'] ? '<br><a href="' . esc_url( $s['website'] ) . '" rel="noopener" target="_blank">' . esc_html__( 'Website', 'shopglut' ) . '</a>' : '';
		$h .= $s['hours_text'] ? '<br><small>' . esc_html( $s['hours_text'] ) . '</small>' : '';
		if ( array_filter( $s['hours'] ) ) {
			global $wp_locale;
			$h .= '<details><summary>' . esc_html__( 'Opening hours', 'shopglut' ) . '</summary><small>';
			foreach ( self::DAYS as $i => $day ) {
				$h .= esc_html( $wp_locale->get_weekday( ( $i + 1 ) % 7 ) . ': ' . ( '' !== $s['hours'][ $day ] ? $s['hours'][ $day ] : __( 'Closed', 'shopglut' ) ) ) . '<br>';
			}
			$h .= '</small></details>';
		}
		$h .= '<br><a class="sg-store-directions" href="' . esc_url( self::directions( $s ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get directions', 'shopglut' ) . '</a>';
		return $h . '</div></li>';
	}

	/**
	 * [shopglut_stores category="" map="1" height="420" unit="km" layout="side"]
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts = array() ) {
		$atts   = shortcode_atts( array( 'category' => '', 'map' => $this->opt( 'show_map', 1 ) ? 1 : 0, 'height' => max( 200, (int) $this->opt( 'map_height', 420 ) ), 'unit' => $this->opt( 'unit', 'km' ), 'layout' => $this->opt( 'layout', 'side' ) ), $atts, 'shopglut_stores' );
		$stores = $this->stores( (string) $atts['category'] );
		if ( ! $stores ) {
			return '';
		}
		wp_enqueue_style( 'sg-stores', $this->url . 'assets/stores.css', array(), SHOPGLUT_VERSION );
		wp_enqueue_script( 'sg-stores', $this->url . 'assets/stores.js', array(), SHOPGLUT_VERSION, true );
		wp_localize_script(
			'sg-stores',
			'sgStores',
			array(
				'open'     => __( 'Open now', 'shopglut' ),
				'closed'   => __( 'Closed', 'shopglut' ),
				'offset'   => current_datetime()->getOffset() / 60,
				'denied'   => __( 'Your location is not available.', 'shopglut' ),
				'zoomIn'   => __( 'Zoom in', 'shopglut' ),
				'zoomOut'  => __( 'Zoom out', 'shopglut' ),
				'close'    => __( 'Close', 'shopglut' ),
				/* translators: %d: number of stores. */
				'count'    => __( '%d stores', 'shopglut' ),
				'one'      => __( '1 store', 'shopglut' ),
				'notFound' => __( 'That place was not found.', 'shopglut' ),
			)
		);
		$points = array_filter(
			$stores,
			static function ( $s ) {
				return null !== $s['lat'] && null !== $s['lng'];
			}
		);
		$map    = (int) $atts['map'] && $points;
		$cats   = array();
		foreach ( $stores as $s ) {
			$cats += $s['categories'];
		}
		$layout = in_array( $atts['layout'], array( 'side', 'left', 'below', 'above', 'overlay' ), true ) ? $atts['layout'] : 'side';
		$height = max( 200, min( 900, (int) $atts['height'] ) );
		$class  = 'sg-stores layout-' . ( $map || 'overlay' !== $layout ? $layout : 'side' );
		foreach ( array( 'item' => array( 'item_style', 'cards' ), 'photo' => array( 'photo_place', 'right' ), 'bar' => array( 'bar_style', 'open' ), 'link' => array( 'link_style', 'text' ), 'tone' => array( 'map_tone', 'normal' ) ) as $name => $o ) {
			$class .= ' ' . $name . '-' . sanitize_html_class( (string) $this->opt( $o[0], $o[1] ), $o[1] );
		}
		$pin    = sanitize_hex_color( (string) $this->opt( 'pin_color', '#d92d20' ) );
		$h  = '<div ' . ShopGlut_Kit::box( 'store-locator', $class, ( $pin ? '--sg-pin:' . $pin . ';' : '' ) . '--sg-map-h:' . $height . 'px;' ) . ' data-unit="' . ( 'mi' === $atts['unit'] ? 'mi' : 'km' ) . '"><h3>' . esc_html( $this->opt( 'heading', __( 'Find a store', 'shopglut' ) ) ) . '</h3><div class="sg-stores-bar">';
		$h .= '<input type="search" class="sg-stores-q" placeholder="' . esc_attr__( 'Search by area or name…', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Search stores', 'shopglut' ) . '">';
		if ( count( $cats ) > 1 ) {
			asort( $cats );
			$h .= '<select class="sg-stores-cat" aria-label="' . esc_attr__( 'Category', 'shopglut' ) . '"><option value="">' . esc_html__( 'All categories', 'shopglut' ) . '</option>';
			foreach ( $cats as $slug => $name ) {
				$h .= '<option value="' . esc_attr( $slug ) . '">' . esc_html( $name ) . '</option>';
			}
			$h .= '</select>';
		}
		if ( $points && $this->opt( 'near_me', 1 ) ) {
			$h .= '<button type="button" class="button sg-stores-near">' . esc_html__( 'Nearest to me', 'shopglut' ) . '</button>';
		}
		$find = $points && $this->opt( 'address_search', 0 );
		if ( $find ) {
			$h .= '<button type="button" class="button sg-stores-find">' . esc_html__( 'Find near this address', 'shopglut' ) . '</button>';
		}
		$steps = array_filter( array_map( 'absint', explode( ',', (string) $this->opt( 'radius', '5, 10, 25, 50, 100' ) ) ) );
		if ( $steps && ( $find || ( $points && $this->opt( 'near_me', 1 ) ) ) ) {
			// Shown once the visitor's place is known.
			$h .= '<select class="sg-stores-radius" hidden aria-label="' . esc_attr__( 'Distance', 'shopglut' ) . '"><option value="">' . esc_html__( 'Any distance', 'shopglut' ) . '</option>';
			foreach ( $steps as $step ) {
				/* translators: 1: number, 2: km or mi. */
				$h .= '<option value="' . (int) $step . '">' . esc_html( sprintf( __( 'Within %1$d %2$s', 'shopglut' ), $step, 'mi' === $atts['unit'] ? 'mi' : 'km' ) ) . '</option>';
			}
			$h .= '</select>';
		}
		$h .= '<span class="sg-stores-msg" role="status"></span></div><div class="sg-stores-grid' . ( $map ? ' has-map' : '' ) . '"><ul class="sg-stores-list">';
		foreach ( $stores as $i => $s ) {
			$h .= $this->card( $s, $i );
		}
		$h .= '</ul>';
		if ( $map ) {
			$h .= '<div class="sg-stores-map" style="height:' . $height . 'px" role="region" aria-label="' . esc_attr__( 'Store map', 'shopglut' ) . '"></div>';
		}
		return $h . '</div><p class="sg-stores-none" hidden>' . esc_html__( 'No store matches.', 'shopglut' ) . '</p></div>';
	}
}

return 'ShopGlut_Module_Store_Locator';
