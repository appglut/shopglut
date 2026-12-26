<?php
/**
 * Product Video extras: video on shop cards, sticky play button, VideoObject data, featured video on posts
 * and pages, and the block-theme product gallery.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Video_Extras class.
 */
class ShopGlut_Product_Video_Extras {

	const POST_META = '_sg_featured_video';

	/** @var self */
	public static $instance;

	private $module;

	/** @var array url => video data for JSON-LD. */
	private $schema = array();

	/** @var array[] Videos shown on this page. */
	private $page_videos = array();

	public function __construct( $module ) {
		$this->module   = $module;
		self::$instance = $this;
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'card_video' ), 11 );
		add_action( 'shopglut_videos_shown', array( $this, 'collect' ), 10, 2 );
		add_action( 'wp_footer', array( $this, 'footer' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'sticky_assets' ), 20 );
		add_filter( 'post_thumbnail_html', array( $this, 'featured' ), 20, 2 );
		add_filter( 'the_excerpt', array( $this, 'excerpt' ), 20 );
		add_filter( 'render_block_woocommerce/product-gallery', array( $this, 'block_gallery' ), 20, 3 );
	}

	/** Video over or instead of a shop card's picture. */
	public function card_video() {
		global $product;
		$mode = (string) $this->module->opt( 'card_video', '' );
		if ( ! $mode || ! $product instanceof WC_Product ) {
			return;
		}
		foreach ( ShopGlut_Module_Product_Video::videos( $product ) as $video ) {
			$source = ShopGlut_Module_Product_Video::source( $video['url'] );
			if ( 'link' === $source['type'] ) {
				continue;
			}
			$src = $source['src'];
			if ( 'frame' === $source['type'] ) {
				$silent = in_array( $source['service'], array( 'youtube', 'dailymotion' ), true ) ? 'mute' : 'muted';
				$args   = array( 'autoplay' => 1, $silent => 1, 'controls' => 0, 'loop' => 1 );
				if ( 'youtube' === $source['service'] ) {
					$args['playlist'] = $source['id'];
				}
				$src = add_query_arg( $args, $src );
			}
			$this->module->enqueue();
			echo '<span class="sg-card-media" data-mode="' . esc_attr( $mode ) . '" data-type="' . esc_attr( $source['type'] ) . '" data-src="' . esc_url( $src ) . '"></span>';
			return;
		}
	}

	/** Remember what is shown, for the sticky button and the search engine data. */
	public function collect( $product, $videos ) {
		foreach ( $videos as $video ) {
			$this->page_videos[ $video['url'] ] = $video;
			if ( ! $this->module->opt( 'schema', 1 ) ) {
				continue;
			}
			$source = ShopGlut_Module_Product_Video::source( $video['url'] );
			$thumb  = $video['poster'] ? $video['poster'] : (string) wp_get_attachment_image_url( $product->get_image_id(), 'large' );
			if ( ! $thumb && 'youtube' === ( $source['service'] ?? '' ) ) {
				$thumb = 'https://i.ytimg.com/vi/' . $source['id'] . '/hqdefault.jpg';
			}
			$created = $product->get_date_created();
			// Search engines need a name, a picture and a date; without all three nothing is written.
			if ( ! $thumb || ! $created ) {
				continue;
			}
			$text = $video['description'] ? $video['description'] : wp_strip_all_tags( $product->get_short_description() );
			$data = array(
				'@context'     => 'https://schema.org',
				'@type'        => 'VideoObject',
				'name'         => $video['title'] ? $video['title'] : $product->get_name(),
				'description'  => wp_html_excerpt( $text ? $text : $product->get_name(), 300 ),
				'thumbnailUrl' => $thumb,
				'uploadDate'   => $video['date'] ? $video['date'] : $created->date( 'c' ),
			);
			$data[ 'file' === $source['type'] ? 'contentUrl' : 'embedUrl' ] = $source['src'];
			$this->schema[ $video['url'] ] = (array) apply_filters( 'shopglut_video_schema', $data, $video, $product );
		}
	}

	/** Videos of the sticky button on this page. */
	private function sticky_videos() {
		if ( ! $this->module->opt( 'sticky', 0 ) || ( is_singular() && in_array( (int) get_queried_object_id(), wp_parse_id_list( (string) $this->module->opt( 'sticky_exclude', '' ) ), true ) ) ) {
			return array();
		}
		if ( function_exists( 'is_product' ) && is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			$videos  = $product ? ShopGlut_Module_Product_Video::videos( $product ) : array();
			if ( $videos ) {
				return $videos;
			}
		}
		if ( ! $this->sticky_here() ) {
			return array();
		}
		$out = array();
		foreach ( preg_split( '/\R/', (string) $this->module->opt( 'sticky_videos', '' ) ) as $url ) {
			$url = esc_url_raw( trim( $url ), array( 'http', 'https' ) );
			if ( $url ) {
				$out[] = array( 'url' => $url, 'title' => '', 'poster' => '' );
			}
		}
		return $out;
	}

	/** Whether the "videos for other pages" list shows here. */
	private function sticky_here() {
		switch ( (string) $this->module->opt( 'sticky_where', 'product' ) ) {
			case 'all':
				return true;
			case 'front':
				return is_front_page();
			case 'shop':
				return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
			case 'posts':
				return is_singular( array( 'post', 'page' ) );
			case 'ids':
				return is_singular() && in_array( (int) get_queried_object_id(), wp_parse_id_list( (string) $this->module->opt( 'sticky_ids', '' ) ), true );
		}
		return false;
	}

	public function sticky_assets() {
		if ( $this->sticky_videos() ) {
			$this->module->enqueue();
		}
	}

	public function footer() {
		foreach ( $this->schema as $data ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
		}
		$list = array();
		foreach ( $this->sticky_videos() as $video ) {
			$source = ShopGlut_Module_Product_Video::source( $video['url'] );
			if ( 'link' !== $source['type'] ) {
				$list[] = array(
					'type'  => $source['type'],
					'src'   => 'frame' === $source['type'] ? add_query_arg( 'autoplay', 1, $source['src'] ) : $source['src'],
					'title' => $video['title'],
				);
			}
		}
		if ( $list ) {
			echo '<button type="button" class="sg-sticky-play" data-videos="' . esc_attr( wp_json_encode( $list ) ) . '" data-layout="' . esc_attr( apply_filters( 'shopglut_video_sticky_layout', 'list' ) ) . '" aria-label="' . esc_attr__( 'Watch video', 'shopglut' ) . '">&#9654;</button>';
		}
	}

	/** Content types chosen for a featured video. */
	private function post_types() {
		$types = array_filter( array_map( 'sanitize_key', explode( ',', (string) $this->module->opt( 'post_types', '' ) ) ) );
		return array_diff( $types, array( 'product', 'attachment' ) );
	}

	public function featured( $html, $post_id ) {
		if ( is_admin() || ! in_array( get_post_type( $post_id ), $this->post_types(), true ) ) {
			return $html;
		}
		$own     = is_singular() && (int) get_queried_object_id() === (int) $post_id;
		$archive = $this->module->opt( 'post_archives', 0 ) && ( is_home() || is_archive() || is_search() ) && in_the_loop();
		if ( ! $own && ! $archive ) {
			return $html;
		}
		$video = $this->post_video( $post_id );
		return $video ? $video : $html;
	}

	/**
	 * ShopGlut's Woo Themes list posts as title and excerpt, without a featured image: the video goes above the
	 * excerpt there.
	 *
	 * @param string $excerpt Excerpt.
	 * @return string
	 */
	public function excerpt( $excerpt ) {
		if ( ! function_exists( 'sgwt_data' ) || ! $this->module->opt( 'post_archives', 0 ) || is_admin() || is_singular() || ! in_the_loop() || ! is_main_query() || ! in_array( get_post_type(), $this->post_types(), true ) ) {
			return $excerpt;
		}
		return $this->post_video( get_the_ID() ) . $excerpt;
	}

	/**
	 * The featured video of an entry, or ''. Drafts, private and password protected entries stay hidden.
	 *
	 * @param int $post_id Entry.
	 * @return string
	 */
	public function post_video( $post_id ) {
		$url = (string) get_post_meta( $post_id, self::POST_META, true );
		if ( ! $url || post_password_required( $post_id ) || ( 'publish' !== get_post_status( $post_id ) && ! current_user_can( 'read_post', $post_id ) ) ) {
			return '';
		}
		$this->module->enqueue();
		$cover = (string) get_the_post_thumbnail_url( $post_id, 'large' );
		return '<div class="sg-product-video" data-product="' . (int) $post_id . '">' . $this->module->player( array( 'url' => $url, 'title' => '', 'poster' => '' ), $cover, get_the_title( $post_id ) ) . '</div>';
	}

	/**
	 * Block themes: the product gallery block has no slide filter, so the videos follow the block.
	 */
	public function block_gallery( $content, $block, $instance = null ) {
		if ( 'gallery' !== $this->module->opt( 'position', 'after_gallery' ) || $this->module->opt( 'slider', 0 ) ) {
			return $content;
		}
		$id      = $instance && ! empty( $instance->context['postId'] ) ? (int) $instance->context['postId'] : (int) get_queried_object_id();
		$product = $id ? wc_get_product( $id ) : null;
		return $product ? $content . $this->module->html( $product ) : $content;
	}
}
