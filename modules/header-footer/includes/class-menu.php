<?php
/**
 * Header, Footer & Mega Menu: menus with icons, badges and mega panels.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Site_Menu class.
 */
class ShopGlut_Site_Menu {

	/** Post meta of a menu item. */
	const META = '_sghf_item';

	/** Kinds of mega panels: key => name. */
	public static function megas() {
		/**
		 * Kinds of mega panels: key => name. Draw your own with the filter shopglut_site_mega.
		 *
		 * @param array $megas Kinds.
		 */
		return (array) apply_filters(
			'shopglut_site_megas',
			array(
				''           => __( 'Simple submenu', 'shopglut' ),
				'columns'    => __( 'Mega: subitems in columns', 'shopglut' ),
				'categories' => __( 'Mega: product categories with pictures', 'shopglut' ),
				'products'   => __( 'Mega: a row of products', 'shopglut' ),
			)
		);
	}

	/** Settings of a menu item, in the form of ShopGlut_Site_Elements::setting(). */
	public static function keys() {
		static $keys = null;
		if ( null !== $keys ) {
			return $keys;
		}
		$s    = array( 'ShopGlut_Site_Elements', 'setting' );
		$list = array( 'mega' => 'products' );
		/**
		 * Settings of a menu item: key => kind, label, default, options, mega (kinds of panels it belongs to), top
		 * (main items only).
		 *
		 * @param array $keys Settings.
		 */
		$keys = (array) apply_filters(
			'shopglut_site_item_keys',
			array(
				'icon'   => $s( 'choice', __( 'Icon', 'shopglut' ), '', array( 'options' => array( '' => __( 'None', 'shopglut' ) ) + ShopGlut_Site_Elements::menu_icons() ) ),
				'badge'  => $s( 'text', __( 'Label, like New or Sale', 'shopglut' ) ),
				'color'  => $s( 'color', __( 'Color of the label', 'shopglut' ) ),
				'hide'   => $s( 'choice', __( 'Hide', 'shopglut' ), '', array( 'options' => array( '' => __( 'Never', 'shopglut' ), 'phone' => __( 'On phones', 'shopglut' ), 'desktop' => __( 'On computers', 'shopglut' ) ) ) ),
				'mega'   => $s( 'choice', __( 'Opens', 'shopglut' ), '', array( 'options' => self::megas(), 'top' => 1 ) ),
				'width'  => $s( 'choice', __( 'Width of the mega menu', 'shopglut' ), 'full', array( 'options' => array( 'full' => __( 'The whole header', 'shopglut' ), 'half' => __( 'Under the item', 'shopglut' ) ), 'top' => 1, 'mega' => '*' ) ),
				'cols'   => $s( 'number', __( 'Columns', 'shopglut' ), 4, array( 'top' => 1, 'mega' => '*' ) ),
				'cat'    => $s( 'id', __( 'Category (empty: all)', 'shopglut' ), 0, array( 'top' => 1, 'mega' => 'categories products', 'terms' => 'product_cat' ) ),
				'source' => $s( 'choice', __( 'Products', 'shopglut' ), 'new', array( 'top' => 1, 'options' => array( 'new' => __( 'Newest', 'shopglut' ), 'sale' => __( 'On sale', 'shopglut' ), 'best' => __( 'Best sellers', 'shopglut' ), 'featured' => __( 'Featured', 'shopglut' ) ) ) + $list ),
				'count'  => $s( 'number', __( 'How many', 'shopglut' ), 4, array( 'top' => 1, 'mega' => 'categories products' ) ),
			)
		);
		return $keys;
	}

	public static function clean( $raw ) {
		return ShopGlut_Site_Parts::values( self::keys(), $raw );
	}

	public static function item( $id ) {
		$saved = $id ? get_post_meta( $id, self::META, true ) : array();
		$out   = array();
		foreach ( self::keys() as $key => $one ) {
			$out[ $key ] = $saved[ $key ] ?? $one['default'];
		}
		return $out;
	}

	/**
	 * The items of a menu as a tree: title, url, target, set, now, subs.
	 *
	 * @param int $menu Menu ID; 0 makes one from the shop and its main categories.
	 * @return array
	 */
	public static function tree( $menu ) {
		static $cache = array();
		if ( isset( $cache[ $menu ] ) ) {
			return $cache[ $menu ];
		}
		$items = $menu ? wp_get_nav_menu_items( $menu ) : array();
		if ( ! $items ) {
			$cache[ $menu ] = self::automatic();
			return $cache[ $menu ];
		}
		_wp_menu_item_classes_by_context( $items );
		/** WordPress's own filter, so login links and other plugins work here too. */
		$items = apply_filters( 'wp_nav_menu_objects', array_combine( range( 1, count( $items ) ), $items ), (object) array( 'menu' => $menu, 'theme_location' => '' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		$by    = array();
		foreach ( $items as $item ) {
			$by[ (int) $item->menu_item_parent ][] = $item;
		}
		$build = static function ( $parent, $deep ) use ( &$build, $by ) {
			$out = array();
			foreach ( $deep > 4 ? array() : ( $by[ $parent ] ?? array() ) as $item ) {
				$classes = (array) $item->classes;
				$out[]   = array(
					'id'     => (int) $item->ID,
					'title'  => apply_filters( 'the_title', $item->title, $item->ID ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter.
					'url'    => $item->url,
					'target' => $item->target,
					'rel'    => $item->xfn,
					'class'  => implode( ' ', array_filter( (array) get_post_meta( $item->ID, '_menu_item_classes', true ) ) ),
					'now'    => array_intersect( array( 'current-menu-item', 'current-menu-ancestor', 'current-menu-parent' ), $classes ) ? ( in_array( 'current-menu-item', $classes, true ) ? 2 : 1 ) : 0,
					'set'    => self::item( $item->ID ),
					'subs'   => $build( (int) $item->ID, $deep + 1 ),
				);
			}
			return $out;
		};
		$cache[ $menu ] = $build( 0, 1 );
		return $cache[ $menu ];
	}

	/** One item for the automatic menu. */
	private static function made( $title, $url, $now = 0, $subs = array() ) {
		return array( 'id' => 0, 'title' => $title, 'url' => $url, 'target' => '', 'rel' => '', 'class' => '', 'now' => $now, 'set' => self::item( 0 ), 'subs' => $subs );
	}

	private static function automatic() {
		$out = array( self::made( __( 'Shop', 'shopglut' ), wc_get_page_permalink( 'shop' ), is_shop() ? 2 : 0 ) );
		$now = is_product_category() ? get_queried_object_id() : 0;
		foreach ( self::categories( 0, 6 ) as $term ) {
			$subs = array();
			foreach ( self::categories( $term->term_id, 8 ) as $sub ) {
				$subs[] = self::made( $sub->name, get_term_link( $sub ), $now === $sub->term_id ? 2 : 0 );
			}
			$out[] = self::made( $term->name, get_term_link( $term ), $now === $term->term_id ? 2 : 0, $subs );
		}
		return $out;
	}

	/** Product categories with products, without "Uncategorized". */
	public static function categories( $parent = 0, $number = 10 ) {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $parent, 'hide_empty' => true, 'number' => max( 1, (int) $number ) + 1 ) );
		$skip  = (int) get_option( 'default_product_cat' );
		$terms = is_array( $terms ) ? array_filter( $terms, static function ( $term ) use ( $skip ) {
			return $term->term_id !== $skip;
		} ) : array();
		return array_slice( array_values( $terms ), 0, (int) $number );
	}

	/** Picture of a category, or its first letter. */
	public static function picture( $term, $size = 'woocommerce_thumbnail' ) {
		$image = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$html  = $image ? wp_get_attachment_image( $image, $size, false, array( 'alt' => '', 'loading' => 'lazy' ) ) : '';
		return $html ? $html : '<span class="sghf-letter" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $term->name, 0, 1 ) ) ) . '</span>';
	}

	/* ---------------------------------------------------------------------
	 * Drawing
	 * ------------------------------------------------------------------- */

	private static function link( $item, $class = 'sghf-link' ) {
		$set  = $item['set'];
		$rel  = trim( $item['rel'] . ( '_blank' === $item['target'] ? ' noopener' : '' ) );
		$tag  = '' === (string) $item['url'] || '#' === $item['url'] ? 'span' : 'a';
		$html = '<' . $tag . ' class="' . $class . '"' . ( 'a' === $tag ? ' href="' . esc_url( $item['url'] ) . '"' : '' ) . ( $item['target'] ? ' target="' . esc_attr( $item['target'] ) . '"' : '' ) . ( $rel ? ' rel="' . esc_attr( $rel ) . '"' : '' ) . ( 2 === $item['now'] ? ' aria-current="page"' : '' ) . '>';
		$html .= $set['icon'] ? ShopGlut_Site_Elements::icon( $set['icon'] ) : '';
		$html .= '<span>' . wp_kses_post( $item['title'] ) . '</span>';
		if ( '' !== $set['badge'] ) {
			$html .= ' <em class="sghf-badge"' . ( $set['color'] ? ' style="background:' . esc_attr( $set['color'] ) . '"' : '' ) . '>' . esc_html( $set['badge'] ) . '</em>';
		}
		return $html . '</' . $tag . '>';
	}

	private static function item_class( $item, $more = '' ) {
		return esc_attr( trim( 'sghf-item ' . $more . ' ' . ( $item['now'] ? 'is-now ' : '' ) . ( $item['set']['hide'] ? 'sghf-no-' . $item['set']['hide'] . ' ' : '' ) . $item['class'] ) );
	}

	/** A menu in a row, with submenus and mega panels. */
	public static function row( $menu, $style = 'plain' ) {
		$html = '<nav class="sghf-nav sghf-nav--' . esc_attr( $style ) . '" aria-label="' . esc_attr__( 'Main menu', 'shopglut' ) . '"><ul class="sghf-menu">';
		foreach ( self::tree( $menu ) as $item ) {
			$mega  = $item['set']['mega'];
			$panel = $mega ? self::mega( $item ) : '';
			if ( ! $panel && $item['subs'] ) {
				$panel = '<ul class="sghf-sub">' . self::subs( $item['subs'] ) . '</ul>';
				$mega  = '';
			}
			$html .= '<li class="' . self::item_class( $item, ( $panel ? 'has-sub' : '' ) . ( $panel && $mega ? ' has-mega is-' . sanitize_html_class( $item['set']['width'] ) : '' ) ) . '">' . self::link( $item ) . ( $panel ? self::arrow( $item['title'] ) . $panel : '' ) . '</li>';
		}
		return $html . '</ul></nav>';
	}

	private static function arrow( $title ) {
		/* translators: %s: menu item. */
		return '<button type="button" class="sghf-arrow" aria-expanded="false" aria-label="' . esc_attr( sprintf( __( 'Open the submenu of %s', 'shopglut' ), wp_strip_all_tags( $title ) ) ) . '">' . ShopGlut_Site_Elements::icon( 'down' ) . '</button>';
	}

	private static function subs( $items ) {
		$html = '';
		foreach ( $items as $item ) {
			$html .= '<li class="' . self::item_class( $item, $item['subs'] ? 'has-sub' : '' ) . '">' . self::link( $item ) . ( $item['subs'] ? self::arrow( $item['title'] ) . '<ul class="sghf-sub">' . self::subs( $item['subs'] ) . '</ul>' : '' ) . '</li>';
		}
		return $html;
	}

	/** The menu of phones: everything folds. */
	public static function folded( $menu ) {
		$html = '<ul class="sghf-folded">';
		foreach ( self::tree( $menu ) as $item ) {
			$html .= self::fold( $item );
		}
		return $html . '</ul>';
	}

	private static function fold( $item ) {
		$subs = $item['subs'];
		// Category panels become a list; other panels have nothing small enough for a phone but their link.
		if ( 'categories' === $item['set']['mega'] ) {
			$subs = array();
			foreach ( self::categories( (int) $item['set']['cat'], 20 ) as $term ) {
				$subs[] = self::made( $term->name, get_term_link( $term ) );
			}
		}
		$html = '<li class="' . self::item_class( $item, $subs ? 'has-sub' : '' ) . '">' . self::link( $item );
		if ( $subs ) {
			$html .= self::arrow( $item['title'] ) . '<ul class="sghf-sub">';
			foreach ( $subs as $sub ) {
				$html .= self::fold( $sub );
			}
			$html .= '</ul>';
		}
		return $html . '</li>';
	}

	/** Links of a footer column. */
	public static function plain( $menu ) {
		$html = '<ul>';
		foreach ( self::tree( $menu ) as $item ) {
			$html .= '<li class="' . self::item_class( $item ) . '">' . self::link( $item ) . '</li>';
		}
		return $html . '</ul>';
	}

	/** A mega panel. */
	private static function mega( $item ) {
		$set  = $item['set'];
		$cols = max( 2, min( 6, (int) $set['cols'] ) );
		$html = '';
		if ( 'columns' === $set['mega'] ) {
			foreach ( $item['subs'] as $sub ) {
				$html .= '<div class="sghf-mcol' . ( $sub['set']['hide'] ? ' sghf-no-' . esc_attr( $sub['set']['hide'] ) : '' ) . '">' . self::link( $sub, 'sghf-mhead' ) . ( $sub['subs'] ? '<ul>' . self::plain_items( $sub['subs'] ) . '</ul>' : '' ) . '</div>';
			}
		} elseif ( 'categories' === $set['mega'] ) {
			foreach ( self::categories( (int) $set['cat'], max( 1, min( 24, (int) $set['count'] ) ) ) as $term ) {
				$html .= '<a class="sghf-tile" href="' . esc_url( get_term_link( $term ) ) . '">' . self::picture( $term ) . '<span>' . esc_html( $term->name ) . '</span></a>';
			}
		} elseif ( 'products' === $set['mega'] ) {
			$html = self::products( $set, $cols );
		} else {
			/**
			 * Content of a mega panel of another kind.
			 *
			 * @param string $html HTML.
			 * @param array  $item Menu item with set and subs.
			 * @param int    $cols Columns.
			 */
			$html = (string) apply_filters( 'shopglut_site_mega', '', $item, $cols );
		}
		return $html ? '<div class="sghf-mega sghf-mega--' . esc_attr( $set['mega'] ) . '" style="--mc:' . $cols . '"><div class="sghf-mega-in">' . $html . '</div></div>' : '';
	}

	public static function plain_items( $items ) {
		$html = '';
		foreach ( $items as $item ) {
			$html .= '<li class="' . self::item_class( $item ) . '">' . self::link( $item ) . '</li>';
		}
		return $html;
	}

	/** IDs of the products of a panel, remembered until a product changes. */
	public static function product_ids( $source, $cat, $count ) {
		$count = max( 1, min( 12, (int) $count ) );
		$key   = 'sghf_p_' . md5( wp_json_encode( array( $source, $cat, $count, determine_locale(), WC_Cache_Helper::get_transient_version( 'product' ) ) ) );
		$ids   = get_transient( $key );
		if ( is_array( $ids ) ) {
			return $ids;
		}
		$args = array( 'status' => 'publish', 'visibility' => 'catalog', 'limit' => $count, 'return' => 'ids', 'stock_status' => 'instock', 'orderby' => 'date', 'order' => 'DESC' );
		if ( 'sale' === $source ) {
			$args['include'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
		} elseif ( 'featured' === $source ) {
			$args['featured'] = true;
		} elseif ( 'best' === $source ) {
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- remembered for an hour.
		}
		$term = $cat ? get_term( $cat, 'product_cat' ) : null;
		if ( $term instanceof WP_Term ) {
			$args['category'] = array( $term->slug );
		}
		$ids = wc_get_products( $args );
		set_transient( $key, $ids, HOUR_IN_SECONDS );
		return $ids;
	}

	public static function products( $set, $cols ) {
		$html = '';
		foreach ( self::product_ids( $set['source'], (int) $set['cat'], $set['count'] ) as $id ) {
			$product = wc_get_product( $id );
			if ( $product && $product->is_visible() ) {
				$html .= '<a class="sghf-product" href="' . esc_url( $product->get_permalink() ) . '">' . $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) . '<span>' . esc_html( $product->get_name() ) . '</span><small>' . $product->get_price_html() . '</small></a>';
			}
		}
		return $html;
	}
}
