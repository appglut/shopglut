<?php
/**
 * Product Video: any number of videos per product (YouTube, Vimeo, Dailymotion or a video file), and one per
 * variation, in the product gallery, under it, in a tab or under add to cart, with a play button on shop cards.
 *
 * The module has two screens. Templates: choose one, and in its Customize screen everything about showing the videos.
 * Settings: the videos themselves and what belongs to the store and to no template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Product_Video class.
 */
class ShopGlut_Module_Product_Video extends ShopGlut_Module {

	const META = '_sg_video_url';

	public function id() {
		return 'product-video';
	}

	public function info() {
		return array(
			'title'        => __( 'Product Video', 'shopglut' ),
			'description'  => __( 'Add a YouTube, Vimeo or MP4 video to any product page.', 'shopglut' ),
			'icon'         => 'faEye',
			'category'     => 'product',
			'order'        => 76,
			'layouts'       => true,
			'single_design' => true,
			'wide_cards'    => true,
			'layout_label'  => __( 'Video template', 'shopglut' ),
			'layouts_label' => __( 'Video templates', 'shopglut' ),
			'features'     => array(
				__( 'Many videos per product: YouTube, Vimeo, Dailymotion or a file', 'shopglut' ),
				__( 'In the image gallery, under it, in a tab or under add to cart; play button on shop cards', 'shopglut' ),
				__( 'Players load on click; autoplay, loop, mute and shape options', 'shopglut' ),
				__( '15 ready templates, with a live demo of your product page while you edit', 'shopglut' ),
			),
			'pro_features' => array(
				__( '20 more templates: playlist, phone, laptop and browser frames, neon, glass, film strip and others', 'shopglut' ),
				__( 'A different template for chosen products, categories or tags', 'shopglut' ),
				__( 'Playlist, own control bar, corner player, own play icon, TikTok, Instagram and Facebook videos', 'shopglut' ),
			),
		);
	}

	/**
	 * Templates, each with a picture of its look.
	 *
	 * @return array
	 */
	public function templates() {
		require_once $this->dir . 'includes/class-templates.php';
		$out = array();
		foreach ( ShopGlut_Product_Video_Templates::defs() as $n => $def ) {
			$out[ 'template' . $n ] = array(
				'title'       => $def[0],
				'description' => $def[1],
				'image'       => $this->url . 'images/templates/template' . $n . '.svg?v=2',
				'pro'         => $n > ShopGlut_Product_Video_Templates::FREE,
			);
		}
		return $out;
	}

	/** The Customize screen. */
	public function layout_sections( $template, $layout ) {
		require_once $this->dir . 'includes/class-templates.php';
		require_once $this->dir . 'includes/class-fields.php';
		return ShopGlut_Product_Video_Fields::sections( $layout );
	}

	/** Free: one template for all products. Pro adds products, categories and tags. */
	public function display_fields() {
		$free = array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => esc_html__( 'This template is used for the videos of all products. Applying another template replaces it. ShopGlut Pro can use different templates for chosen products, categories or tags.', 'shopglut' ),
			),
		);
		/**
		 * "Where to show" fields of a Product Video template.
		 *
		 * @param array $fields Fields.
		 */
		return (array) apply_filters( 'shopglut_product_video_display_fields', $free );
	}

	/** Whether a template applies to a product. Without Pro only "all products" does. */
	public function layout_matches( $layout, $context ) {
		$rules   = isset( $layout['settings']['display'] ) ? (array) $layout['settings']['display'] : array();
		$matches = 'all' === ( $rules['apply_to'] ?? 'all' ) && empty( $rules['exclude'] );
		return (bool) apply_filters( 'shopglut_product_video_layout_matches', $matches, $layout, $context );
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	/** A setting: of the template in use, or of the store (ShopGlut_Product_Video_Templates::setting()). */
	public function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'product-video', $key, $default );
	}

	public function boot() {
		require_once $this->dir . 'includes/class-templates.php';
		ShopGlut_Product_Video_Templates::init();
		add_action( 'init', array( 'ShopGlut_Product_Video_Templates', 'upgrade' ), 30 );
		foreach ( array( 'extras', 'gallery', 'stats', 'studio', 'integrations', 'tools', 'places' ) as $part ) {
			require_once $this->dir . 'includes/class-' . $part . '.php';
			$class = 'ShopGlut_Product_Video_' . ucfirst( $part );
			new $class( $this );
		}
		add_shortcode( 'shopglut_product_video', array( $this, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'woocommerce_product_tabs', array( $this, 'tab' ) );
		add_action( 'woocommerce_single_product_summary', array( $this, 'hook_summary' ), 35 );
		add_action( 'woocommerce_after_single_product_summary', array( $this, 'hook_after' ), 5 );
		add_filter( 'woocommerce_single_product_image_thumbnail_html', array( $this, 'gallery_slides' ), 20, 2 );
		add_action( 'woocommerce_after_shop_loop_item', array( $this, 'card_button' ), 15 );
		add_filter( 'woocommerce_available_variation', array( $this, 'variation_data' ), 10, 3 );
	}

	/**
	 * Videos of a product: url, title, poster. A video saved by the older single field comes first.
	 *
	 * @param WC_Product $product Product.
	 * @return array[]
	 */
	public static function videos( $product ) {
		/**
		 * Videos of a product, as shown.
		 *
		 * @param array[]    $out     Videos.
		 * @param WC_Product $product Product.
		 */
		return (array) apply_filters( 'shopglut_videos', self::stored( $product ), $product );
	}

	/**
	 * Videos saved on a product, unfiltered: for edit screens, exports and anything that saves them again.
	 *
	 * @param WC_Product $product Product.
	 * @return array[]
	 */
	public static function stored( $product ) {
		$out    = array();
		$empty  = array( 'url' => '', 'title' => '', 'poster' => '', 'image' => 0, 'description' => '', 'date' => '' );
		$single = trim( (string) $product->get_meta( self::META ) );
		if ( '' !== $single ) {
			$out[] = array( 'url' => $single ) + $empty;
		}
		foreach ( (array) $product->get_meta( '_sg_videos' ) as $video ) {
			if ( is_array( $video ) && ! empty( $video['url'] ) ) {
				$out[] = $video + $empty;
			}
		}
		return $out;
	}

	/**
	 * How a video address plays.
	 *
	 * @param string $url Address.
	 * @return array type (file | frame | link), src.
	 */
	public static function source( $url ) {
		/**
		 * How an address plays, for services ShopGlut does not know. Return array( type, src ) or null.
		 *
		 * @param array|null $source Source.
		 * @param string     $url    Address.
		 */
		$other = apply_filters( 'shopglut_video_source', null, $url );
		if ( is_array( $other ) ) {
			return $other;
		}
		if ( preg_match( '/\.(mp4|m4v|webm|ogv|ogg|mov)(\?.*)?$/i', $url ) ) {
			return array( 'type' => 'file', 'src' => $url );
		}
		if ( preg_match( '~^https?://(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|embed/|live/)|youtu\.be/)([\w-]{6,})~i', $url, $m ) ) {
			return array( 'type' => 'frame', 'src' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&playsinline=1', 'service' => 'youtube', 'id' => $m[1] );
		}
		if ( preg_match( '~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)(?:/([0-9a-f]+))?~i', $url, $m ) ) {
			return array( 'type' => 'frame', 'src' => 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1' . ( empty( $m[2] ) ? '' : '&h=' . $m[2] ), 'service' => 'vimeo', 'id' => $m[1] );
		}
		if ( preg_match( '~^https?://(?:www\.)?(?:dailymotion\.com/video/|dai\.ly/)([a-z0-9]+)~i', $url, $m ) ) {
			return array( 'type' => 'frame', 'src' => 'https://www.dailymotion.com/embed/video/' . $m[1], 'service' => 'dailymotion', 'id' => $m[1] );
		}
		$hosts = array(
			'loom'  => array( '~^https?://(?:www\.)?loom\.com/(?:share|embed)/([0-9a-f]{16,})~i', 'https://www.loom.com/embed/%s' ),
			'wistia' => array( '~^https?://(?:[\w-]+\.)?(?:wistia\.(?:com|net)|wi\.st)/(?:medias|embed/iframe)/([\w-]+)~i', 'https://fast.wistia.net/embed/iframe/%s?dnt=1' ),
			'bunny' => array( '~^https?://(?:iframe\.mediadelivery\.net|video\.bunnycdn\.com|player\.mediadelivery\.net)/(?:play|embed)/(\d+/[0-9a-f-]+)~i', 'https://iframe.mediadelivery.net/embed/%s' ),
		);
		foreach ( $hosts as $service => $host ) {
			if ( preg_match( $host[0], $url, $m ) ) {
				return array( 'type' => 'frame', 'src' => sprintf( $host[1], $m[1] ), 'service' => $service, 'id' => $m[1] );
			}
		}
		// PeerTube runs on any domain; its watch addresses are /w/ID or /videos/watch/ID.
		if ( preg_match( '~^(https?://[^/?#]+)/(?:w|videos/watch|videos/embed)/([0-9a-f]{8}-[0-9a-f-]{27}|[1-9A-HJ-NP-Za-km-z]{22})(?![\w-])~', $url, $m ) ) {
			return array( 'type' => 'frame', 'src' => $m[1] . '/videos/embed/' . $m[2], 'service' => 'peertube', 'id' => $m[2] );
		}
		return array( 'type' => 'link', 'src' => $url );
	}

	/**
	 * One player. A shared video service loads only after the visitor presses play (unless it should autoplay).
	 *
	 * @param array  $video    url, title, poster.
	 * @param string $fallback Cover picture when the video has none.
	 * @param string $name     Product name.
	 * @return string
	 */
	public function player( $video, $fallback = '', $name = '' ) {
		$source = self::source( $video['url'] );
		$title  = $video['title'] ? $video['title'] : $name;
		$poster = $video['poster'] ? $video['poster'] : $fallback;
		$auto   = (bool) $this->opt( 'autoplay', 0 );
		$loop   = (bool) $this->opt( 'loop', 0 );
		$muted  = $auto || $this->opt( 'muted', 0 );
		$ratios = array( '16:9' => '16/9', '4:3' => '4/3', '1:1' => '1/1', '4:5' => '4/5', '9:16' => '9/16' );
		$shape  = (string) $this->opt( 'ratio', '16:9' );
		$ratio  = 'auto' === $shape ? self::shape_of( $poster ) : ( $ratios[ $shape ] ?? '16/9' );
		/** The player's shape as a CSS aspect ratio. */
		$ratio  = (string) apply_filters( 'shopglut_video_ratio', $ratio, $video );
		$popup  = 'popup' === $this->opt( 'play_mode', 'inline' ) && 'link' !== $source['type'];
		$auto   = $auto && ! $popup;
		$icon   = sanitize_html_class( (string) $this->opt( 'icon_style', 'circle' ) );
		// "Auto" shows a video file in its own shape.
		$natural = 'auto' === $shape && 'file' === $source['type'] && ! $popup;
		$open   = '<figure class="sg-video-item"><div class="sg-video-frame' . ( '9/16' === $ratio ? ' is-tall' : '' ) . ( $natural ? ' is-natural' : '' ) . '" style="aspect-ratio:' . ( $natural ? 'auto' : esc_attr( $ratio ) ) . '">';
		$close  = '</div>' . ( $video['title'] && $this->opt( 'caption_show', 1 ) ? '<figcaption>' . esc_html( $video['title'] ) . '</figcaption>' : '' ) . '</figure>';
		$mark   = ' data-sg-id="' . esc_attr( substr( md5( $video['url'] ), 0, 12 ) ) . '"';
		$open   = str_replace( '<figure class="sg-video-item"', '<figure class="sg-video-item"' . $mark, $open );
		$label  = esc_attr( sprintf( /* translators: %s: video title. */ __( 'Play video: %s', 'shopglut' ), $title ) );
		$cover  = $poster ? ' style="background-image:url(\'' . esc_url( $poster ) . '\')"' : '';
		if ( 'file' === $source['type'] && $popup ) {
			return $open . '<button type="button" class="sg-video-play sg-icon-' . $icon . '" data-sg-popup="' . esc_url( $source['src'] ) . '" data-type="file" data-title="' . esc_attr( $title ) . '"' . $cover . ' aria-label="' . $label . '"><span></span></button>' . $close;
		}
		if ( 'file' === $source['type'] ) {
			$limit = array();
			if ( ! $this->opt( 'download', 0 ) ) {
				$limit[] = 'nodownload';
			}
			$extra = ( $limit ? ' controlslist="' . implode( ' ', $limit ) . '"' : '' ) . ( $this->opt( 'pip', 1 ) ? '' : ' disablepictureinpicture' );
			$flags = ( $this->opt( 'controls', 1 ) || ! $auto ? ' controls' : '' ) . ( $auto ? ' autoplay' : '' ) . ( $loop ? ' loop' : '' ) . ( $muted ? ' muted' : '' );
			return $open . '<video src="' . esc_url( $source['src'] ) . '" preload="' . esc_attr( apply_filters( 'shopglut_video_preload', 'metadata', $video ) ) . '" playsinline' . $extra . $flags . ( $video['poster'] ? ' poster="' . esc_url( $video['poster'] ) . '"' : '' ) . ' title="' . esc_attr( $title ) . '"></video>' . $close;
		}
		if ( 'link' === $source['type'] ) {
			$embed = wp_oembed_get( $source['src'], array( 'width' => 960 ) );
			return $open . ( $embed ? $embed : '<a href="' . esc_url( $source['src'] ) . '">' . esc_html__( 'Watch the video', 'shopglut' ) . '</a>' ) . $close;
		}
		$args = array();
		if ( $muted ) {
			$args['youtube' === $source['service'] || 'dailymotion' === $source['service'] ? 'mute' : 'muted'] = 1;
		}
		if ( $loop ) {
			$args['loop'] = 1;
			if ( 'youtube' === $source['service'] ) {
				$args['playlist'] = $source['id'];
			}
		}
		if ( ! $this->opt( 'controls', 1 ) ) {
			$args['controls'] = 0;
		}
		/** Query arguments of a service's player. */
		$src = add_query_arg( (array) apply_filters( 'shopglut_video_player_args', $args, $source ), $source['src'] );
		if ( $popup ) {
			return $open . '<button type="button" class="sg-video-play sg-icon-' . $icon . '" data-sg-popup="' . esc_url( add_query_arg( 'autoplay', 1, $src ) ) . '" data-type="frame" data-title="' . esc_attr( $title ) . '"' . $cover . ' aria-label="' . $label . '"><span></span></button>' . $close;
		}
		if ( $auto ) {
			return $open . '<iframe src="' . esc_url( add_query_arg( 'autoplay', 1, $src ) ) . '" title="' . esc_attr( $title ) . '" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>' . $close;
		}
		$hover = '';
		if ( $this->opt( 'hover_play', 0 ) && in_array( $source['service'], array( 'youtube', 'vimeo', 'dailymotion' ), true ) ) {
			$silent = 'vimeo' === $source['service'] ? 'muted' : 'mute';
			$hover  = ' data-sg-hover="' . esc_url( add_query_arg( array( 'autoplay' => 1, $silent => 1, 'controls' => 0 ), $source['src'] ) ) . '"';
		}
		return $open . '<button type="button" class="sg-video-play sg-icon-' . $icon . '" data-sg-video="' . esc_url( add_query_arg( 'autoplay', 1, $src ) ) . '"' . $hover . ' data-title="' . esc_attr( $title ) . '"' . $cover . ' aria-label="' . $label . '"><span></span></button>' . $close;
	}

	/**
	 * Shape of a picture of this site as a CSS aspect ratio; 16/9 when unknown.
	 *
	 * @param string $url Picture address.
	 * @return string
	 */
	public static function shape_of( $url ) {
		static $known = array();
		if ( ! isset( $known[ $url ] ) ) {
			$id            = $url ? attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $url ) ) : 0;
			$meta          = $id ? wp_get_attachment_metadata( $id ) : array();
			$known[ $url ] = ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? (int) $meta['width'] . '/' . (int) $meta['height'] : '16/9';
		}
		return $known[ $url ];
	}

	/**
	 * Video HTML for a product, or ''.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function html( $product, $videos = null ) {
		$videos = null === $videos ? self::videos( $product ) : $videos;
		if ( ! $videos ) {
			return '';
		}
		$this->enqueue();
		$this->shown( $product, $videos );
		$image = $product->get_image_id() ? (string) wp_get_attachment_image_url( $product->get_image_id(), 'large' ) : '';
		$out   = '<div class="sg-product-video' . ( count( $videos ) > 1 && $this->opt( 'grid', 0 ) ? ' is-grid' : '' ) . '" data-product="' . (int) $product->get_id() . '">';
		foreach ( $videos as $video ) {
			$out .= $this->player( $video, $image, $product->get_name() );
		}
		/**
		 * More output under a product's videos.
		 *
		 * @param string     $more    HTML (the callback escapes it).
		 * @param WC_Product $product Product.
		 */
		return $out . '</div>' . apply_filters( 'shopglut_video_after', '', $product );
	}

	/**
	 * Tell listeners (schema, floating player) which videos are on the page.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $videos  Videos.
	 */
	public function shown( $product, $videos ) {
		do_action( 'shopglut_videos_shown', $product, $videos, $this );
	}

	public function register_assets() {
		wp_register_style( 'sg-product-video', $this->url . 'assets/video.css', array(), filemtime( $this->dir . 'assets/video.css' ) );
		wp_register_script( 'sg-product-video', $this->url . 'assets/video.js', array( 'jquery' ), filemtime( $this->dir . 'assets/video.js' ), true );
		$script = array( 'hoverPlay' => (bool) $this->opt( 'hover_play', 0 ) );
		wp_localize_script( 'sg-product-video', 'sgVideo', (array) apply_filters( 'shopglut_video_script', $script ) );
		$color = sanitize_hex_color( (string) $this->opt( 'icon_color', '#ffffff' ) );
		$back  = sanitize_hex_color( (string) $this->opt( 'icon_background', '' ) );
		wp_add_inline_style( 'sg-product-video', ':root{--sg-video-icon:' . ( $color ? $color : '#fff' ) . ';--sg-video-icon-bg:' . ( $back ? $back : 'rgba(0,0,0,.65)' ) . '}' . ShopGlut_Product_Video_Templates::css() );
		if ( function_exists( 'is_product' ) && is_product() ) {
			wp_enqueue_style( 'sg-product-video' );
			wp_enqueue_script( 'sg-product-video' );
		}
	}

	public function enqueue() {
		if ( ! wp_script_is( 'sg-product-video', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'sg-product-video' );
		wp_enqueue_script( 'sg-product-video' );
	}

	public function show() {
		global $product;
		if ( $product ) {
			echo $this->html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in html(); oEmbed HTML from WordPress.
		}
	}

	/** Whether the slider gallery already shows this product's videos, so they are not printed a second time. */
	private function in_slider() {
		global $product;
		return $product instanceof WC_Product && class_exists( 'ShopGlut_Product_Video_Gallery' ) && ShopGlut_Product_Video_Gallery::$shown === $product->get_id();
	}

	/** The product page hooks. On page designs the design's video place is used instead. */
	public function hook_summary() {
		if ( 'summary' === $this->opt( 'position', 'after_gallery' ) && ! ShopGlut_Slots::held( 'product-video' ) && ! $this->in_slider() ) {
			$this->show();
		}
	}

	public function hook_after() {
		if ( 'after_gallery' === $this->opt( 'position', 'after_gallery' ) && ! ShopGlut_Slots::held( 'product-video' ) && ! $this->in_slider() ) {
			$this->show();
		}
	}

	/**
	 * Videos as slides of WooCommerce's product gallery. A video linked to a picture takes that picture's slide;
	 * the others go before or after the pictures.
	 *
	 * @param string $html          Slide HTML.
	 * @param int    $attachment_id Image of the slide.
	 * @return string
	 */
	public function gallery_slides( $html, $attachment_id ) {
		static $done = array();
		global $product;
		if ( 'gallery' !== $this->opt( 'position', 'after_gallery' ) || ! $product instanceof WC_Product || ShopGlut_Slots::held( 'product-video' ) ) {
			return $html;
		}
		$videos = self::videos( $product );
		if ( ! $videos ) {
			return $html;
		}
		$ids  = array_values( array_filter( array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) ) ) );
		$id   = (int) $attachment_id;
		$free = array();
		$mine = array();
		foreach ( $videos as $video ) {
			if ( $video['image'] && in_array( (int) $video['image'], $ids, true ) ) {
				if ( (int) $video['image'] === $id ) {
					$mine[] = $video;
				}
			} else {
				$free[] = $video;
			}
		}
		$this->enqueue();
		if ( empty( $done[ $product->get_id() ] ) ) {
			$done[ $product->get_id() ] = true;
			$this->shown( $product, $videos );
		}
		if ( $mine ) {
			$html = $this->slides( $mine, $id );
		}
		if ( ! $free || ! $ids ) {
			return $html;
		}
		$place  = $this->opt( 'gallery_place', 'after_main' );
		$target = 'end' === $place ? end( $ids ) : $ids[0];
		if ( $target !== $id ) {
			return $html;
		}
		$slides = $this->slides( $free, $ids[0] );
		$both   = 'start' === $place ? $slides . $html : $html . $slides;
		/**
		 * Order of a gallery picture and the video slides.
		 *
		 * @param string $both   Combined HTML.
		 * @param string $html   Picture slide.
		 * @param string $slides Video slides.
		 */
		return (string) apply_filters( 'shopglut_video_gallery_html', $both, $html, $slides );
	}

	/**
	 * Gallery slides for videos.
	 *
	 * @param array $videos   Videos.
	 * @param int   $image_id Picture used when a video has no cover.
	 * @return string
	 */
	private function slides( $videos, $image_id ) {
		global $product;
		$image  = (string) wp_get_attachment_image_url( $image_id, 'large' );
		$slides = '';
		foreach ( $videos as $video ) {
			$own   = esc_url_raw( (string) $this->opt( 'default_thumb', '' ) );
			$thumb = $video['poster'] ? $video['poster'] : ( $own ? $own : (string) wp_get_attachment_image_url( $video['image'] ? $video['image'] : $image_id, 'woocommerce_gallery_thumbnail' ) );
			$thumb = (string) apply_filters( 'shopglut_video_thumb', $thumb, $video );
			$cover = $video['image'] ? (string) wp_get_attachment_image_url( $video['image'], 'large' ) : $image;
			$slides .= '<div class="woocommerce-product-gallery__image sg-video-slide" data-thumb="' . esc_url( $thumb ) . '" data-thumb-alt="' . esc_attr__( 'Video', 'shopglut' ) . '">' . $this->player( $video, $cover, $product->get_name() ) . '</div>';
		}
		return $slides;
	}

	/** "Watch video" under shop cards; it opens the first video in a popup. */
	public function card_button() {
		global $product;
		if ( ! $this->opt( 'card_button', 0 ) || ! $product instanceof WC_Product ) {
			return;
		}
		$videos = self::videos( $product );
		if ( ! $videos ) {
			return;
		}
		$source = self::source( $videos[0]['url'] );
		if ( 'link' === $source['type'] ) {
			return;
		}
		$this->enqueue();
		echo '<button type="button" class="sg-video-card" data-sg-popup="' . esc_url( 'frame' === $source['type'] ? add_query_arg( 'autoplay', 1, $source['src'] ) : $source['src'] ) . '" data-type="' . esc_attr( $source['type'] ) . '" data-title="' . esc_attr( $product->get_name() ) . '">&#9654; ' . esc_html( $this->opt( 'card_text', __( 'Watch video', 'shopglut' ) ) ) . '</button>';
	}

	/**
	 * Send a variation's own video with the variation.
	 *
	 * @param array                $data      Variation data.
	 * @param WC_Product           $product   Parent.
	 * @param WC_Product_Variation $variation Variation.
	 * @return array
	 */
	public function variation_data( $data, $product, $variation ) {
		$url = (string) $variation->get_meta( self::META );
		if ( '' !== $url ) {
			$this->enqueue();
			$image                  = $variation->get_image_id() ? (string) wp_get_attachment_image_url( $variation->get_image_id(), 'large' ) : '';
			$data['sg_video_html'] = $this->player( array( 'url' => $url, 'title' => '', 'poster' => '' ), $image, $variation->get_name() );
		}
		return $data;
	}

	public function design_slots() {
		return array( 'video' => array( $this, 'design_video' ) );
	}

	/**
	 * The video at the place chosen in the settings: under the gallery or in the summary. As a tab it comes
	 * with the design's tabs.
	 *
	 * @param WC_Product|null      $product Product.
	 * @param ShopGlut_Design_View $view    View.
	 * @param string               $spot    gallery | summary | replace (the design's own pictures).
	 * @return string
	 */
	public function design_video( $product, $view, $spot ) {
		$slider = $this->opt( 'slider', 0 ) && is_product() && class_exists( 'ShopGlut_Product_Video_Gallery' ) && ShopGlut_Product_Video_Gallery::$instance;
		if ( 'replace' === $spot ) {
			return $slider ? ShopGlut_Product_Video_Gallery::$instance->design( $product ) : '';
		}
		if ( $slider ) {
			return '';
		}
		$position = $this->opt( 'position', 'after_gallery' );
		$wanted   = 'summary' === $position ? 'summary' : ( 'tab' === $position ? '' : 'gallery' );
		return ( $product && $spot === $wanted ) ? $this->html( $product ) : '';
	}

	public function tab( $tabs ) {
		global $product;
		if ( 'tab' === $this->opt( 'position', 'after_gallery' ) && ! ShopGlut_Design_Modules::hidden( 'product-video' ) && $product && self::videos( $product ) ) {
			$tabs['sg_video'] = array( 'title' => $this->opt( 'tab_title', __( 'Video', 'shopglut' ) ), 'priority' => 25, 'callback' => array( $this, 'show' ) );
		}
		return $tabs;
	}

	/**
	 * Shortcode [shopglut_product_video id=""]: the same output as on the product page, anywhere.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		return $this->shortcode_for_product( $atts, array( $this, 'show' ) );
	}
}

return 'ShopGlut_Module_Product_Video';
