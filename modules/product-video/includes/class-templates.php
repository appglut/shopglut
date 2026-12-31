<?php
/**
 * Product Video templates. A template is a set of starting values for the options of the Customize screen, and a few
 * lines of CSS. A saved template (a layout) stores only what was changed from them.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Video_Templates class.
 */
class ShopGlut_Product_Video_Templates {

	const MODULE = 'product-video';

	/** The last free template. */
	const FREE = 15;

	/** Sections of the Customize screen that hold values, and the options in each. ShopGlut Pro's start with pro_. */
	const GROUPS = array(
		'video_place'  => array( 'position', 'gallery_place', 'tab_title', 'pro_first' ),
		'video_look'   => array( 'ratio', 'pro_ratio', 'pro_ratio_custom', 'grid', 'gap', 'radius', 'panel_bg', 'panel_border', 'panel_pad', 'caption_show', 'caption_color', 'caption_size', 'default_thumb', 'page_design_style' ),
		'video_icon'   => array( 'icon_style', 'icon_color', 'icon_background', 'pro_icon', 'pro_icon_size', 'pro_icon_pos' ),
		'video_play'   => array( 'play_mode', 'hover_play', 'autoplay', 'loop', 'muted', 'controls', 'pip', 'download', 'pro_preload', 'pro_float', 'pro_playlist', 'pro_shop_title', 'pro_controls', 'pro_bar_color', 'pro_text_color', 'pro_progress_color', 'pro_volume', 'pro_yt_related', 'pro_yt_captions', 'pro_yt_fullscreen', 'pro_yt_keyboard' ),
		'video_slider' => array( 'slider', 'slider_thumbs', 'slider_count', 'slider_thumb_arrows', 'slider_arrows', 'slider_arrow_color', 'slider_arrow_background', 'slider_loop', 'slider_auto', 'slider_fade', 'slider_adaptive', 'slider_zoom', 'slider_zoom_level', 'slider_lightbox', 'slider_lightbox_mode', 'slider_lightbox_icon', 'slider_lightbox_position', 'pro_position', 'pro_only', 'pro_grid' ),
		'video_cards'  => array( 'card_video', 'card_button', 'card_text', 'pro_hover_delay', 'pro_hover_desktop', 'pro_hover_mobile', 'pro_hover_breakpoint', 'pro_hover_files', 'pro_hover_reduced', 'pro_hover_focus' ),
		'video_sticky' => array( 'sticky', 'sticky_where', 'sticky_ids', 'sticky_exclude', 'sticky_videos', 'pro_story' ),
	);

	/** Options of the store, on the Settings tab. All others belong to a template. */
	const STORE = array( 'schema', 'external_url', 'post_types', 'post_archives', 'stats', 'pro_webp', 'pro_iframe', 'pro_days' );

	/**
	 * Hooks.
	 */
	public static function init() {
		// Before a product page design changes a setting for its own page (priority 10).
		add_filter( 'shopglut_module_setting', array( __CLASS__, 'setting' ), 5, 3 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 10, 2 );
		add_filter( 'shopglut_live_editor_pages', array( __CLASS__, 'pages' ), 10, 2 );
		add_filter( 'shopglut_live_editor_focus', array( __CLASS__, 'focus' ), 10, 2 );
		add_filter( 'shopglut_video_source', array( __CLASS__, 'sample_source' ), 5, 2 );
		add_filter( 'shopglut_videos', array( __CLASS__, 'samples' ), 50 );
		add_action( 'wp_footer', array( __CLASS__, 'open_tab' ), 99 );
	}

	/**
	 * All templates: number => array( name, line, starting values, CSS ). 1-15 are free, 16-35 Pro.
	 *
	 * @return array
	 */
	public static function defs() {
		$list = array(
			1  => array( __( 'Classic', 'shopglut' ), __( 'Videos under the product pictures, with rounded corners and a round play icon.', 'shopglut' ), array(), '' ),
			2  => array(
				__( 'Framed card', 'shopglut' ),
				__( 'A white card with a thin border and a soft shadow around the videos.', 'shopglut' ),
				array( 'panel_bg' => '#ffffff', 'panel_border' => '#e5e7eb', 'panel_pad' => 14, 'radius' => 10, 'caption_color' => '#374151', 'icon_style' => 'rounded' ),
				'.sg-product-video{box-shadow:0 8px 24px rgba(0,0,0,.08)}',
			),
			3  => array(
				__( 'Cinema', 'shopglut' ),
				__( 'A dark stage around the video, with a ring as play icon.', 'shopglut' ),
				array( 'panel_bg' => '#0f1115', 'panel_pad' => 18, 'radius' => 4, 'caption_color' => '#d1d5db', 'icon_style' => 'ring' ),
				'.sg-product-video .sg-video-item figcaption{text-align:center;opacity:1}',
			),
			4  => array( __( 'Side by side', 'shopglut' ), __( 'Several videos in two columns.', 'shopglut' ), array( 'grid' => 1, 'gap' => 16, 'radius' => 12 ), '' ),
			5  => array( __( 'Minimal', 'shopglut' ), __( 'Square corners and only a triangle over the picture.', 'shopglut' ), array( 'radius' => 0, 'icon_style' => 'bare', 'caption_size' => 12 ), '' ),
			6  => array( __( 'Popup player', 'shopglut' ), __( 'A cover with a wide play button that opens the video in a popup.', 'shopglut' ), array( 'play_mode' => 'popup', 'radius' => 14, 'icon_style' => 'wide' ), '' ),
			7  => array( __( 'Phone video', 'shopglut' ), __( 'Tall 9:16 videos, side by side when there are several.', 'shopglut' ), array( 'ratio' => '9:16', 'grid' => 1, 'radius' => 24, 'icon_style' => 'double' ), '' ),
			8  => array( __( 'Video tab', 'shopglut' ), __( 'All videos in a tab of their own beside the description.', 'shopglut' ), array( 'position' => 'tab', 'grid' => 1, 'gap' => 20 ), '' ),
			9  => array( __( 'Gallery slider', 'shopglut' ), __( 'Pictures and videos in one slider in place of the product gallery, thumbnails below.', 'shopglut' ), array( 'slider' => 1, 'radius' => 0 ), '' ),
			10 => array( __( 'Side thumbnails', 'shopglut' ), __( 'The same slider with thumbnails on the left and a round zoom lens.', 'shopglut' ), array( 'slider' => 1, 'slider_thumbs' => 'left', 'slider_zoom' => 'lens', 'slider_thumb_arrows' => 1, 'radius' => 8 ), '' ),
			11 => array( __( 'Caption bar', 'shopglut' ), __( 'Each video sits on a solid dark bar that carries its caption.', 'shopglut' ), array( 'radius' => 8, 'gap' => 18, 'caption_color' => '#ffffff' ), '.sg-product-video .sg-video-item{overflow:hidden;border-radius:10px;background:#111827}.sg-product-video .sg-video-frame{border-bottom-left-radius:0;border-bottom-right-radius:0}.sg-product-video .sg-video-item figcaption{margin:0;padding:10px 14px}' ),
			12 => array( __( 'Caption on the picture', 'shopglut' ), __( 'The caption lies over the cover until the video starts.', 'shopglut' ), array( 'radius' => 12, 'caption_size' => 16 ), '.sg-product-video .sg-video-item{position:relative}.sg-product-video .sg-video-item:has(.sg-video-play) figcaption{position:absolute;left:0;right:0;bottom:0;margin:0;padding:44px 16px 14px;color:#fff;opacity:1;font-weight:600;pointer-events:none;background:linear-gradient(transparent,rgba(0,0,0,.75));border-radius:0 0 12px 12px}' ),
			13 => array( __( 'Beside add to cart', 'shopglut' ), __( 'A compact video in the product summary, under the add to cart button.', 'shopglut' ), array( 'position' => 'summary', 'radius' => 10, 'icon_style' => 'pulse', 'caption_size' => 13 ), '' ),
			14 => array( __( 'Gallery picture', 'shopglut' ), __( 'The video is the first picture of the store\'s own product gallery.', 'shopglut' ), array( 'position' => 'gallery', 'gallery_place' => 'start', 'radius' => 0, 'icon_style' => 'square' ), '' ),
			15 => array( __( 'Sticky button', 'shopglut' ), __( 'A play button that stays at the bottom of the page, and the videos in a tab.', 'shopglut' ), array( 'position' => 'tab', 'sticky' => 1, 'radius' => 10, 'grid' => 1, 'icon_color' => '#ffffff', 'icon_background' => '#e94560' ), '' ),
			// ShopGlut Pro: names only, the values and CSS come with it.
			16 => array( __( 'Playlist', 'shopglut' ), __( 'One large player with a list of the other videos under it.', 'shopglut' ), array(), '' ),
			17 => array( __( 'Wide screen', 'shopglut' ), __( 'A 21:9 film picture between two black bars.', 'shopglut' ), array(), '' ),
			18 => array( __( 'Phone frame', 'shopglut' ), __( 'A tall video inside a drawn phone.', 'shopglut' ), array(), '' ),
			19 => array( __( 'Laptop frame', 'shopglut' ), __( 'The video on the screen of a drawn laptop.', 'shopglut' ), array(), '' ),
			20 => array( __( 'Browser window', 'shopglut' ), __( 'A window bar with three dots above the video.', 'shopglut' ), array(), '' ),
			21 => array( __( 'Instant photo', 'shopglut' ), __( 'A slightly tilted white photo frame with a handwritten caption.', 'shopglut' ), array(), '' ),
			22 => array( __( 'Film strip', 'shopglut' ), __( 'Black film with holes along both edges.', 'shopglut' ), array(), '' ),
			23 => array( __( 'Neon', 'shopglut' ), __( 'A dark panel with a glowing cyan border.', 'shopglut' ), array(), '' ),
			24 => array( __( 'Glass', 'shopglut' ), __( 'A frosted panel on a soft color background.', 'shopglut' ), array(), '' ),
			25 => array( __( 'Gradient border', 'shopglut' ), __( 'A bright two-color border around every video.', 'shopglut' ), array(), '' ),
			26 => array( __( 'Retro TV', 'shopglut' ), __( 'A wooden television with two knobs.', 'shopglut' ), array(), '' ),
			27 => array( __( 'Round covers', 'shopglut' ), __( 'Round covers in a row that open the video in a popup.', 'shopglut' ), array(), '' ),
			28 => array( __( 'Magazine', 'shopglut' ), __( 'A large caption in a column beside the video.', 'shopglut' ), array(), '' ),
			29 => array( __( 'Featured first', 'shopglut' ), __( 'The first video at full width, the others in two columns below.', 'shopglut' ), array(), '' ),
			30 => array( __( 'Swipe row', 'shopglut' ), __( 'Videos in one row that visitors swipe through.', 'shopglut' ), array(), '' ),
			31 => array( __( 'Color cover', 'shopglut' ), __( 'The cover in your accent color until the video starts.', 'shopglut' ), array(), '' ),
			32 => array( __( 'Soft raised', 'shopglut' ), __( 'A light panel with soft shadows, as if pressed out of the page.', 'shopglut' ), array(), '' ),
			33 => array( __( 'Own control bar', 'shopglut' ), __( 'Video files get a control bar in your colors.', 'shopglut' ), array(), '' ),
			34 => array( __( 'Corner player', 'shopglut' ), __( 'A playing video moves to the corner while the visitor scrolls.', 'shopglut' ), array(), '' ),
			35 => array( __( 'Thumbnail wall', 'shopglut' ), __( 'The slider gallery with the video first and all thumbnails in a grid.', 'shopglut' ), array(), '' ),
		);
		/**
		 * Product Video templates.
		 *
		 * @param array $list number => array( name, line, starting values, CSS ).
		 */
		return (array) apply_filters( 'shopglut_product_video_template_defs', $list );
	}

	/** Number of a layout's template. */
	public static function number( $layout ) {
		return (int) preg_replace( '/\D/', '', (string) ( $layout['template'] ?? '' ) );
	}

	/** Starting values of a layout's template. */
	public static function preset( $layout ) {
		return (array) ( self::defs()[ self::number( $layout ) ][2] ?? array() );
	}

	/**
	 * Values of a layout: the template's, and what was changed.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function values( $layout ) {
		$out = self::preset( $layout );
		foreach ( array_keys( self::GROUPS ) as $group ) {
			$out = array_merge( $out, (array) ( $layout['settings'][ $group ] ?? array() ) );
		}
		return $out;
	}

	/**
	 * Values of the template in use on this page; none when no template is in use.
	 *
	 * @return array
	 */
	private static function current() {
		static $cache = array();
		$id = 0;
		if ( wp_doing_ajax() ) {
			// WooCommerce asks for a variation: the template of its product.
			$id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- picks the look; read only.
		} elseif ( did_action( 'wp' ) && function_exists( 'is_product' ) && is_product() ) {
			$id = (int) get_queried_object_id();
		}
		if ( ! isset( $cache[ $id ] ) ) {
			$layout       = self::preview();
			$layout       = $layout ? $layout : shopglut_get_active_layout( self::MODULE, array( 'product_id' => $id ) );
			$cache[ $id ] = $layout ? self::values( $layout ) + array( '_css' => (string) ( self::defs()[ self::number( $layout ) ][3] ?? '' ) ) : array();
		}
		return $cache[ $id ];
	}

	/**
	 * A setting of the module: the options of a template come from the template in use.
	 *
	 * @param mixed  $value  Value.
	 * @param string $module Module ID.
	 * @param string $key    Setting.
	 * @return mixed
	 */
	public static function setting( $value, $module, $key ) {
		if ( self::MODULE !== $module || in_array( $key, self::STORE, true ) ) {
			return $value;
		}
		$values = self::current();
		return array_key_exists( $key, $values ) ? $values[ $key ] : $value;
	}

	/**
	 * The layout being edited, with its unsaved settings: on the demo beside the Customize screen only.
	 *
	 * @return array|null
	 */
	public static function preview() {
		static $layout = null;
		if ( null === $layout ) {
			$layout = false;
			if ( ShopGlut_Design_Live::is_frame() && current_user_can( ShopGlut_Admin::cap( 'module:' . self::MODULE ) ) ) {
				$found = ShopGlut_Layouts::get( absint( $_GET['shopglut_preview'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- is_frame() checked that it is set; read only.
				if ( $found && self::MODULE === $found['module'] ) {
					$layout = ShopGlut_Design_Live::with_draft( $found );
				}
			}
		}
		return $layout ? $layout : null;
	}

	/**
	 * CSS of the template in use.
	 *
	 * @return string
	 */
	public static function css() {
		$v     = self::current();
		$color = static function ( $key ) use ( $v ) {
			return (string) sanitize_hex_color( (string) ( $v[ $key ] ?? '' ) );
		};
		$size  = static function ( $key ) use ( $v ) {
			return isset( $v[ $key ] ) && is_numeric( $v[ $key ] ) ? min( 200, absint( $v[ $key ] ) ) : null;
		};
		$css    = '';
		$radius = $size( 'radius' );
		if ( null !== $radius ) {
			$css .= ".sg-video-frame,.sg-slider .sg-stage{border-radius:{$radius}px}";
		}
		$gap = $size( 'gap' );
		if ( null !== $gap ) {
			$css .= ".sg-product-video.is-grid{gap:{$gap}px}.sg-product-video .sg-video-item{margin-bottom:{$gap}px}";
		}
		$back   = $color( 'panel_bg' );
		$border = $color( 'panel_border' );
		$pad    = $size( 'panel_pad' );
		$pad    = null === $pad && ( $back || $border ) ? 14 : $pad;
		$panel  = ( $back ? "background:$back;" : '' ) . ( $border ? "border:1px solid $border;" : '' ) . ( $pad ? "padding:{$pad}px;" : '' );
		if ( $panel ) {
			$css .= '.sg-product-video{' . $panel . 'border-radius:' . ( null === $radius ? 8 : $radius ) . 'px;box-sizing:border-box}.sg-product-video .sg-video-item:last-child{margin-bottom:0}';
		}
		$caption = ( $color( 'caption_color' ) ? 'color:' . $color( 'caption_color' ) . ';opacity:1;' : '' ) . ( $size( 'caption_size' ) ? 'font-size:' . $size( 'caption_size' ) . 'px;' : '' );
		if ( $caption ) {
			$css .= '.sg-video-item figcaption{' . $caption . '}';
		}
		return $css . (string) ( $v['_css'] ?? '' );
	}

	/**
	 * Save only what differs from the template, so Reset and "customized" are right.
	 *
	 * @param array $values Clean values.
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function write( $values, $layout ) {
		if ( self::MODULE !== ( $layout['module'] ?? '' ) ) {
			return $values;
		}
		require_once __DIR__ . '/class-fields.php';
		$plain = static function ( $value ) {
			return is_bool( $value ) ? (string) (int) $value : ( is_scalar( $value ) ? strtolower( (string) $value ) : '' );
		};
		foreach ( ShopGlut_Product_Video_Fields::sections( $layout ) as $section ) {
			$group = $section['id'];
			if ( ! isset( $values[ $group ] ) || ! is_array( $values[ $group ] ) ) {
				continue;
			}
			foreach ( $section['fields'][0]['fields'] as $field ) {
				$id = $field['id'] ?? '';
				if ( ! $id || ! array_key_exists( $id, $values[ $group ] ) ) {
					continue;
				}
				if ( is_bool( $values[ $group ][ $id ] ) ) {
					$values[ $group ][ $id ] = (int) $values[ $group ][ $id ];
				}
				if ( $plain( $values[ $group ][ $id ] ) === $plain( $field['default'] ?? '' ) ) {
					unset( $values[ $group ][ $id ] );
				}
			}
			if ( ! $values[ $group ] ) {
				unset( $values[ $group ] );
			}
		}
		return $values;
	}

	/* The live demo beside the Customize screen. */

	/** Products to show, those with a video first. */
	public static function pages( $pages, $layout ) {
		if ( self::MODULE !== $layout['module'] ) {
			return $pages;
		}
		$link  = static function ( $product ) use ( $layout ) {
			return add_query_arg( array( 'shopglut_preview' => (int) $layout['id'], 'sg_live' => 1 ), $product->get_permalink() );
		};
		$found = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 15,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- The editor only.
					'relation' => 'OR',
					array( 'key' => '_sg_videos', 'value' => 'url', 'compare' => 'LIKE' ),
					array( 'key' => ShopGlut_Module_Product_Video::META, 'value' => '', 'compare' => '!=' ),
				),
			)
		);
		$out   = array();
		foreach ( $found as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$url         = $link( $product );
				/* translators: %s: product name. */
				$out[ $url ] = array( 'name' => sprintf( __( '%s (has videos)', 'shopglut' ), $product->get_name() ), 'url' => $url );
			}
		}
		// Then the others, those with a picture first: it is the cover of the sample videos.
		$bare = array();
		foreach ( ShopGlut_Design_Live::products( $layout ) as $page ) {
			if ( has_post_thumbnail( url_to_postid( $page['url'] ) ) ) {
				$out += array( $page['url'] => $page );
			} else {
				$bare[ $page['url'] ] = $page;
			}
		}
		$out += $bare;
		return array_values( $out );
	}

	/** The part of the page the demo opens at. */
	public static function focus( $selector, $layout ) {
		return self::MODULE === $layout['module'] ? '.sg-slider,.sg-video-slide,.sg-product-video' : $selector;
	}

	/** Address of the sample film: played as a file, or as a video service is played. */
	private static function sample_url( $frame = false ) {
		return plugins_url( 'assets/sample.mp4', __DIR__ ) . ( $frame ? '?sg_frame=1' : '' );
	}

	/** On the demo, a product without a video shows two samples. */
	public static function samples( $videos ) {
		if ( $videos || ! self::preview() ) {
			return $videos;
		}
		$empty = array( 'poster' => '', 'image' => 0, 'description' => '', 'date' => '' );
		return array(
			array( 'url' => self::sample_url( true ), 'title' => __( 'Sample video', 'shopglut' ) ) + $empty,
			array( 'url' => self::sample_url(), 'title' => __( 'Sample video file', 'shopglut' ) ) + $empty,
		);
	}

	public static function sample_source( $source, $url ) {
		return self::sample_url( true ) === $url ? array( 'type' => 'frame', 'src' => $url, 'service' => 'youtube', 'id' => 'sample' ) : $source;
	}

	/** On the demo of a template that uses the Video tab, open that tab. */
	public static function open_tab() {
		if ( self::preview() && 'tab' === shopglut_get_module_setting( self::MODULE, 'position', '' ) ) {
			echo '<script>window.addEventListener("load",function(){var t=document.querySelector("#tab-title-sg_video a,.sgd-tabs [data-key=sg_video]");if(t){t.click();}});</script>';
		}
	}

	/* Settings saved before there were templates. */

	/** Move them to the template Classic, once, so the store looks as before. */
	public static function upgrade() {
		if ( get_option( 'shopglut_video_moved' ) || ! add_option( 'shopglut_video_moved', 1 ) ) {
			return;
		}
		if ( ShopGlut_Layouts::count( self::MODULE ) ) {
			return;
		}
		$name   = ShopGlut_Panels::module_option( self::MODULE );
		$old    = get_option( $name, array() );
		$old    = is_array( $old ) ? $old : array();
		$layout = array( 'module' => self::MODULE, 'template' => 'template1', 'settings' => array() );
		foreach ( self::GROUPS as $group => $keys ) {
			$mine = array_filter( array_intersect_key( $old, array_flip( $keys ) ), 'is_scalar' );
			if ( $mine ) {
				$layout['settings'][ $group ] = $mine;
			}
		}
		$made = ShopGlut_Layouts::create(
			self::MODULE,
			array(
				'name'     => self::defs()[1][0],
				'template' => 'template1',
				'status'   => 'active',
				'settings' => self::write( $layout['settings'], $layout ),
			)
		);
		if ( ! $made ) {
			delete_option( 'shopglut_video_moved' );
			return;
		}
		if ( $old ) {
			update_option( $name, array_intersect_key( $old, array_flip( self::STORE ) ) );
		}
	}
}
