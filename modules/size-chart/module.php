<?php
/**
 * Size Chart: any number of size tables, assigned by product, category, tag, brand or attribute, shown as a popup, a
 * product tab or a table on the page. The charts (ShopGlut_Size_Chart_List, one list for the store) and every option
 * of the look and place (ShopGlut_Size_Chart_Templates) are edited in the Customize screen of a template.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-list.php';
require_once __DIR__ . '/includes/class-templates.php';

/**
 * ShopGlut_Module_Size_Chart class.
 */
class ShopGlut_Module_Size_Chart extends ShopGlut_Module {

	const POST_TYPE = 'sg_size_chart';
	const META      = '_sg_size_chart_data';

	/** @var ShopGlut_Size_Chart_Templates|null */
	private $look = null;

	public function id() {
		return 'size-chart';
	}

	public function info() {
		return array(
			'title'        => __( 'Size Chart', 'shopglut' ),
			'description'  => __( 'A size chart link on product pages that opens a size table, per store, category or product.', 'shopglut' ),
			'icon'         => 'faShirt',
			'category'     => 'product',
			'order'        => 74,
			'layouts'       => true,
			'single_design' => true,
			'layout_label'  => __( 'Size chart template', 'shopglut' ),
			'layouts_label' => __( 'Size chart templates', 'shopglut' ),
			'features'     => array(
				__( 'Unlimited charts with a table editor, ready charts and CSV import / export', 'shopglut' ),
				__( 'Assign by product, category, tag, brand, attribute or shipping class', 'shopglut' ),
				__( 'Popup, product tab or table on the page, with a cm / inch switch', 'shopglut' ),
				__( '15 templates, with a live demo while you edit the charts and the look', 'shopglut' ),
			),
			'pro_features' => array(
				__( '20 more templates: side drawer, size picker, measure bars, heat map, hang tag, blueprint and others', 'shopglut' ),
				__( 'Size finder, a chart per variation, charts by user role or country', 'shopglut' ),
				__( 'Combined and exclude rules, popup size and colors, your own place on the page', 'shopglut' ),
			),
		);
	}

	/** Settings: what belongs to the store. */
	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	/** Options of a template. They are changed with Customize. */
	public function design_sections() {
		return $this->schema( $this->dir . 'settings/design.php', 'options' );
	}

	/**
	 * Templates: 1-15 free, 16-35 Pro. Each has a picture of its sample page; Preview opens the page itself.
	 *
	 * @return array
	 */
	public function templates() {
		$out = array();
		foreach ( ShopGlut_Size_Chart_Templates::names() as $n => $name ) {
			$id         = 'template' . $n;
			$out[ $id ] = array(
				'title'       => $name[0],
				'description' => $name[1],
				'image'       => $this->url . 'images/previews/' . $id . '.jpg?v=2',
				'pro'         => $n > ShopGlut_Size_Chart_Templates::FREE,
			);
			if ( ShopGlut_Size_Chart_Templates::available( $id ) ) {
				$out[ $id ]['preview'] = ShopGlut_Size_Chart_Templates::page_url( $id );
			}
		}
		return $out;
	}

	/** Customize: the size charts and every option of the template. */
	public function layout_sections( $template, $layout ) {
		return $this->look ? $this->look->editor( $template ) : array();
	}

	/**
	 * Templates and options (null while the module is off).
	 *
	 * @return ShopGlut_Size_Chart_Templates|null
	 */
	public function look() {
		return $this->look;
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'size-chart', $key, $default );
	}

	public function boot() {
		require_once SHOPGLUT_PATH . 'includes/class-shopglut-product-rules.php';
		$this->look = new ShopGlut_Size_Chart_Templates( $this );
		ShopGlut_Size_Chart_List::init();
		add_action( 'init', array( $this, 'register_type' ) );
		add_shortcode( 'shopglut_size_chart', array( $this, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		// The popup's product arrives later, so its pages need these files too.
		add_action( 'shopglut_quick_view_assets', function () {
			$this->enqueue();
		} );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_Size_Chart_Admin( $this );
		}
		add_action( 'wp', array( $this, 'place' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'flush_cache' ) );
		add_action( 'save_post_product', array( __CLASS__, 'flush_cache' ) );
		add_action( 'deleted_post', array( __CLASS__, 'flush_cache' ) );
		add_action( 'trashed_post', array( __CLASS__, 'flush_cache' ) );
		add_action( 'set_object_terms', array( __CLASS__, 'flush_cache' ) );
		add_filter( 'woocommerce_product_tabs', array( $this, 'product_tabs' ), 25 );
	}

	/** Size charts are their own post type, without admin screens: they are edited in the Customize screen. */
	public function register_type() {
		ShopGlut_Product_Rules::register_type( self::POST_TYPE, __( 'Size Charts', 'shopglut' ), __( 'Size Chart', 'shopglut' ), array( 'title', 'editor', 'thumbnail', 'page-attributes' ), array( 'show_ui' => false ) );
		add_shortcode( 'shopglut_size_table', '__return_empty_string' );
	}

	/**
	 * Sanitize the data of a chart.
	 *
	 * @param array $raw Raw data.
	 * @return array
	 */
	public static function clean_data( $raw ) {
		$rows = array();
		foreach ( array_slice( (array) ( $raw['rows'] ?? array() ), 0, 200 ) as $row ) {
			$row = array_map( 'sanitize_text_field', array_map( 'strval', array_slice( array_values( (array) $row ), 0, 30 ) ) );
			if ( '' !== trim( implode( '', $row ) ) ) {
				$rows[] = $row;
			}
		}
		$unit = (string) ( $raw['unit'] ?? '' );
		return array(
			'rows' => $rows,
			'unit' => in_array( $unit, array( 'cm', 'in' ), true ) ? $unit : '',
			'note' => sanitize_textarea_field( (string) ( $raw['note'] ?? '' ) ),
			'show_as'    => in_array( $raw['show_as'] ?? '', array( 'popup', 'tab', 'inline' ), true ) ? $raw['show_as'] : '',
			'style'      => in_array( $raw['style'] ?? '', array( 'grid', 'striped', 'lines' ), true ) ? $raw['style'] : '',
			'head_bg'    => (string) sanitize_hex_color( (string) ( $raw['head_bg'] ?? '' ) ),
			'head_color' => (string) sanitize_hex_color( (string) ( $raw['head_color'] ?? '' ) ),
			'label'      => sanitize_text_field( (string) ( $raw['label'] ?? '' ) ),
			'keywords'   => sanitize_text_field( (string) ( $raw['keywords'] ?? '' ) ),
			'image_pos'  => in_array( $raw['image_pos'] ?? '', array( 'below', 'left', 'right' ), true ) ? $raw['image_pos'] : '',
			'how'        => wp_kses_post( (string) ( $raw['how'] ?? '' ) ),
			'icon'       => array_key_exists( (string) ( $raw['icon'] ?? '' ), self::icons() ) ? (string) $raw['icon'] : '',
			'types'      => array_values( array_filter( array_map( 'sanitize_key', (array) ( $raw['types'] ?? array() ) ) ) ),
			'visibility' => array_values( array_filter( array_map( 'sanitize_key', (array) ( $raw['visibility'] ?? array() ) ) ) ),
		) + ShopGlut_Product_Rules::clean( $raw );
	}

	/**
	 * Saved data of a chart, with every key present.
	 *
	 * @param int $id Chart ID.
	 * @return array
	 */
	public static function chart_data( $id ) {
		$data = get_post_meta( $id, self::META, true );
		return self::clean_data( is_array( $data ) ? $data : array() );
	}

	/** Published charts, in their set order. */
	public function published_charts() {
		return ShopGlut_Size_Chart_List::shown();
	}

	/**
	 * One chart ready to draw.
	 *
	 * @param WP_Post $post Chart.
	 * @return array
	 */
	private function from_post( $post ) {
		return $this->build_chart( self::chart_data( $post->ID ), $post->post_content, $post->ID, get_the_title( $post ) );
	}

	/**
	 * Chart data and editor content as a chart ready to draw.
	 *
	 * @param array  $data    Cleaned data.
	 * @param string $content Editor content.
	 * @param int    $id      Chart ID.
	 * @param string $name    Chart name.
	 * @return array
	 */
	public function build_chart( $data, $content, $id, $name ) {
		$content = str_replace( '[shopglut_size_chart', '[[shopglut_size_chart', $content );
		// [shopglut_size_table] in the editor marks where the table goes; without it the table comes last.
		$parts = explode( '[shopglut_size_table]', $content, 2 );
		return array(
			'id'    => $id,
			'name'  => $name,
			'rows'  => $data['rows'],
			'unit'  => $data['unit'],
			'note'  => $data['note'],
			'intro' => ShopGlut_Product_Rules::html( $parts[0] ),
			'outro' => ShopGlut_Product_Rules::html( $parts[1] ?? '' ),
			// Not get_the_post_thumbnail(): a chart that is not saved yet has no post.
			'image' => wp_get_attachment_image( (int) get_post_meta( $id, '_thumbnail_id', true ), 'large' ),
			'how'   => ShopGlut_Product_Rules::html( str_replace( '[shopglut_size_chart', '[[shopglut_size_chart', $data['how'] ) ),
		) + array_intersect_key( $data, array_flip( array( 'show_as', 'style', 'head_bg', 'head_color', 'label', 'icon', 'image_pos' ) ) );
	}

	/**
	 * Rows of a typed table (one row per line, cells split with |).
	 *
	 * @param string $text Text.
	 * @return array
	 */
	public static function text_rows( $text ) {
		$lines = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', str_replace( '\n', "\n", (string) $text ) ) ), 'strlen' ) );
		return array_map(
			static function ( $line ) {
				return array_map( 'trim', explode( '|', $line ) );
			},
			$lines
		);
	}

	/**
	 * Charts of a product. In order: "no chart", the product's typed table, the charts picked on the product, a
	 * table typed in a page design, the charts whose rules match, and (with no charts at all) the quick chart.
	 *
	 * @param WC_Product $product Product.
	 * @return array[]
	 */
	public function charts_for( $product ) {
		$own = trim( (string) $product->get_meta( '_sg_size_chart' ) );
		if ( '-' === $own ) {
			return array();
		}
		$plain = static function ( $rows, $note = '' ) {
			return $rows ? array( array( 'name' => '', 'rows' => $rows, 'unit' => '', 'note' => $note, 'intro' => '', 'image' => '' ) ) : array();
		};
		if ( '' !== $own ) {
			return $plain( self::text_rows( $own ), trim( (string) $this->opt( 'note' ) ) );
		}
		$charts = $this->published_charts();
		$picked = array_map( 'intval', array_filter( (array) $product->get_meta( '_sg_size_chart_ids' ) ) );
		$found  = array();
		foreach ( $charts as $chart ) {
			if ( in_array( $chart->ID, $picked, true ) ) {
				$found[] = $this->from_post( $chart );
			}
		}
		if ( ! $found ) {
			$quick  = trim( (string) $this->opt( 'chart' ) );
			// A page design changes the setting while it draws; the saved value does not change.
			$design = '' !== $quick && $quick !== trim( (string) $this->look->values()['chart'] );
			if ( $design ) {
				return $plain( self::text_rows( $quick ), trim( (string) $this->opt( 'note' ) ) );
			}
			$matched = $this->matching_ids( $charts, $product->get_id() );
			foreach ( $charts as $chart ) {
				if ( in_array( $chart->ID, $matched, true ) ) {
					$found[] = $this->from_post( $chart );
				}
			}
			if ( ! $found && ! $charts ) {
				$cats = array_filter( array_map( 'trim', explode( ',', (string) $this->opt( 'categories' ) ) ) );
				if ( ! $cats || has_term( $cats, 'product_cat', $product->get_id() ) ) {
					$found = $plain( self::text_rows( '' !== $quick ? $quick : $this->quick_default() ), trim( (string) $this->opt( 'note' ) ) );
				}
			}
			// Someone previewing a template sees a chart on every product.
			if ( ! $found && $this->look->previewing() ) {
				$found = array( $this->sample_chart() );
			}
		}
		if ( count( $found ) > 1 && ! $this->opt( 'several', true ) ) {
			$found = array_slice( $found, 0, 1 );
		}
		/**
		 * Charts shown for a product.
		 *
		 * @param array[]    $found   Charts: name, rows, unit, note, intro, image.
		 * @param WC_Product $product Product.
		 */
		return (array) apply_filters( 'shopglut_size_charts', $found, $product );
	}

	/** Forget the cached matches. */
	public static function flush_cache() {
		update_option( 'shopglut_size_chart_version', (string) microtime( true ), false );
	}

	/**
	 * IDs of the charts whose rules (or category name words) cover a product, cached when set to.
	 *
	 * @param WP_Post[] $charts     Published charts.
	 * @param int       $product_id Product ID.
	 * @return int[]
	 */
	private function matching_ids( $charts, $product_id ) {
		// The unsaved charts of the live demo must not be remembered.
		$hours = $this->look->previewing() ? 0 : absint( $this->opt( 'cache_hours', 0 ) );
		$key   = 'sgsc_' . md5( get_option( 'shopglut_size_chart_version', '' ) . ':' . $product_id );
		if ( $hours ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}
		$ids = array();
		foreach ( $charts as $chart ) {
			$data  = self::chart_data( $chart->ID );
			$match = ShopGlut_Product_Rules::matches( $data, $product_id );
			if ( ! $match && ! in_array( $product_id, $data['exclude'], true ) ) {
				$match = self::name_matches( $data['keywords'], $product_id ) || self::kind_matches( $data, $product_id );
			}
			/**
			 * Whether a chart covers a product.
			 *
			 * @param bool  $match      Matched by the free rules.
			 * @param array $data       Chart data.
			 * @param int   $chart_id   Chart ID.
			 * @param int   $product_id Product ID.
			 */
			if ( apply_filters( 'shopglut_size_chart_matches', $match, $data, $chart->ID, $product_id ) ) {
				$ids[] = $chart->ID;
			}
		}
		if ( $hours ) {
			set_transient( $key, $ids, $hours * HOUR_IN_SECONDS );
		}
		return $ids;
	}

	/**
	 * Whether a rules chart names the product's type or catalog visibility.
	 *
	 * @param array $data       Chart data.
	 * @param int   $product_id Product ID.
	 * @return bool
	 */
	public static function kind_matches( $data, $product_id ) {
		if ( 'rules' !== $data['mode'] || ( ! $data['types'] && ! $data['visibility'] ) ) {
			return false;
		}
		$product = wc_get_product( $product_id );
		return $product && ( in_array( $product->get_type(), $data['types'], true ) || in_array( $product->get_catalog_visibility(), $data['visibility'], true ) );
	}

	/**
	 * Whether a row is a section title inside a table: its first cell starts with ***.
	 *
	 * @param array $row Row.
	 * @return bool
	 */
	public static function is_section_row( $row ) {
		return 0 === strpos( trim( (string) ( $row[0] ?? '' ) ), '***' );
	}

	/** Link icons: key => array( label, SVG path ). */
	public static function icons() {
		return array(
			'ruler'  => array( __( 'Ruler', 'shopglut' ), 'M3 8h18v8H3zM7 8v3M11 8v4M15 8v3M19 8v4' ),
			'tape'   => array( __( 'Measuring tape', 'shopglut' ), 'M3 12a7 7 0 1 0 14 0a7 7 0 1 0-14 0M8 12a2 2 0 1 0 4 0a2 2 0 1 0-4 0M10 19h11v-5h-4M20 16v1' ),
			'hanger' => array( __( 'Hanger', 'shopglut' ), 'M10 6a2 2 0 1 1 2 2v2l9 6v2H3v-2l9-6' ),
			'shirt'  => array( __( 'Shirt', 'shopglut' ), 'M8 4L3 7l2 4 2-1v10h10V10l2 1 2-4-5-3a4 4 0 0 1-8 0z' ),
			'shoe'   => array( __( 'Shoe', 'shopglut' ), 'M3 8v9h18v-2c0-2-5-2-7-4l-3-4-3 2zM3 14h9' ),
			'ring'   => array( __( 'Ring', 'shopglut' ), 'M6 15a6 6 0 1 0 12 0a6 6 0 1 0-12 0M9 9l-2-4h10l-2 4' ),
		);
	}

	/** Color presets: key => array( label, head_bg, head_color, stripe_bg, hover_bg, border_color ). */
	public static function color_presets() {
		return array(
			'slate'  => array( __( 'Slate', 'shopglut' ), '#334155', '#ffffff', '#f1f5f9', '#e2e8f0', '#cbd5e1' ),
			'ocean'  => array( __( 'Ocean', 'shopglut' ), '#0f5e8c', '#ffffff', '#eef7fc', '#d6ecf8', '#bcdcee' ),
			'forest' => array( __( 'Forest', 'shopglut' ), '#2f5d50', '#ffffff', '#eef6f2', '#d9ece3', '#c3ddd2' ),
			'rose'   => array( __( 'Rose', 'shopglut' ), '#9d3c5b', '#ffffff', '#fdf0f4', '#f9dde6', '#f0c4d2' ),
			'sand'   => array( __( 'Sand', 'shopglut' ), '#e7dcc6', '#3f3523', '#faf6ee', '#f1e8d5', '#ddd0b4' ),
			'dark'   => array( __( 'Black', 'shopglut' ), '#111111', '#ffffff', '#f4f4f4', '#e8e8e8', '#d4d4d4' ),
		);
	}

	/**
	 * Whether one of the words is a whole word of one of the product's category names.
	 *
	 * @param string $keywords   Comma-separated words.
	 * @param int    $product_id Product ID.
	 * @return bool
	 */
	public static function name_matches( $keywords, $product_id ) {
		$words = array_filter( array_map( 'trim', explode( ',', $keywords ) ), 'strlen' );
		if ( ! $words ) {
			return false;
		}
		$names = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'names' ) );
		foreach ( is_wp_error( $names ) ? array() : $names as $name ) {
			foreach ( $words as $word ) {
				if ( preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $word, '/' ) . '(?![\p{L}\p{N}])/iu', html_entity_decode( $name ) ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Split rows into tables: a row whose first cell starts with ## begins a new one, named by the rest.
	 *
	 * @param array $rows Rows.
	 * @return array[] array( title, rows ) pairs.
	 */
	public static function sections( $rows ) {
		$out     = array();
		$current = array( '', array() );
		foreach ( $rows as $row ) {
			$first = trim( (string) ( $row[0] ?? '' ) );
			if ( 0 === strpos( $first, '##' ) ) {
				if ( $current[1] ) {
					$out[] = $current;
				}
				$current = array( trim( substr( $first, 2 ) ), array() );
				continue;
			}
			$current[1][] = $row;
		}
		if ( $current[1] ) {
			$out[] = $current;
		}
		return $out;
	}

	/** The country size system a column title names, or ''. */
	public static function system_of( $title ) {
		return preg_match( '/^\s*(UK|USA|US|EU|IT|FR|JP|KR|CN)\b/i', $title, $m ) ? str_replace( 'USA', 'US', strtoupper( $m[1] ) ) : '';
	}

	/** The quick chart a new store starts with. */
	private function quick_default() {
		return 'Size | Chest (in) | Waist (in)\nS | 36 | 30\nM | 38 | 32\nL | 40 | 34\nXL | 42 | 36';
	}

	/**
	 * Build a table, or several when the rows have ## title rows.
	 *
	 * @param array  $rows  Rows of cells; the first of each table is the header.
	 * @param string $unit  cm | in | ''.
	 * @param string $style Table style; '' uses the setting.
	 * @return string
	 */
	public function table( $rows, $unit = '', $style = '', $header = 'top' ) {
		$style = $style ? $style : (string) $this->opt( 'table_style', 'grid' );
		/**
		 * Whether the tables of a chart show as tabs.
		 *
		 * @param bool $tabs Default false.
		 */
		$tabs  = (bool) apply_filters( 'shopglut_size_chart_table_tabs', false );
		$hours = absint( $this->opt( 'cache_hours', 0 ) );
		$key   = 'sgsc_t_' . md5( wp_json_encode( array( get_option( 'shopglut_size_chart_version', '' ), SHOPGLUT_VERSION, $rows, $unit, $style, $header, $tabs, $this->look->template(), $this->look->values() ) ) );
		if ( $hours ) {
			$cached = get_transient( $key );
			if ( is_string( $cached ) ) {
				return $cached;
			}
		}
		$sections = self::sections( $rows );
		$tabs     = $tabs && count( $sections ) > 1;
		$html     = '';
		if ( $tabs ) {
			$html .= '<div class="sg-size-multi"><div class="sg-size-tabs" role="tablist">';
			foreach ( $sections as $i => $section ) {
				$html .= '<button type="button" role="tab" data-sgsc-sub="' . (int) $i . '" aria-selected="' . ( $i ? 'false' : 'true' ) . '">' . esc_html( $section[0] ? $section[0] : sprintf( /* translators: %d: table number */ __( 'Table %d', 'shopglut' ), $i + 1 ) ) . '</button>';
			}
			$html .= '</div>';
		}
		foreach ( $sections as $i => $section ) {
			$part  = ! $tabs && $section[0] ? '<h4 class="sg-size-subtitle">' . esc_html( $section[0] ) . '</h4>' : '';
			$part .= $this->one_table( $section[1], $unit, $style, $header );
			$html .= $tabs ? '<div class="sg-size-sub"' . ( $i ? ' hidden' : '' ) . '>' . $part . '</div>' : $part;
		}
		$html .= $tabs ? '</div>' : '';
		if ( $hours ) {
			set_transient( $key, $html, $hours * HOUR_IN_SECONDS );
		}
		return $html;
	}

	private function one_table( $rows, $unit, $style, $header = 'top' ) {
		$class   = 'sg-size-table is-' . sanitize_html_class( $style, 'grid' ) . ( $this->opt( 'hover', true ) ? ' is-hover' : '' );
		$head    = array_values( array_shift( $rows ) );
		$keep    = array( 0 );
		$systems = array();
		foreach ( $head as $i => $title ) {
			if ( preg_match( '/^\s*(size|age|eu|uk|usa|us|it|fr|jp|kr|cn)\b/i', $title ) ) {
				$keep[] = $i;
			}
			if ( self::system_of( $title ) ) {
				$systems[ $i ] = self::system_of( $title );
			}
		}
		if ( count( array_unique( $systems ) ) < 2 || ! $this->opt( 'system_switch', true ) ) {
			$systems = array();
		}
		$sizes = self::shares( $head, $rows, $keep );
		$mark = static function ( $i ) use ( $systems ) {
			return isset( $systems[ $i ] ) ? ' data-sgsc-system="' . esc_attr( $systems[ $i ] ) . '"' : '';
		};
		$html = '';
		if ( $systems ) {
			$default = (string) $this->opt( 'system', '' );
			$default = in_array( $default, $systems, true ) ? $default : '';
			$html   .= '<div class="sg-size-systems" data-default="' . esc_attr( $default ) . '"><button type="button" data-sgsc-show="" aria-pressed="' . ( $default ? 'false' : 'true' ) . '">' . esc_html__( 'All', 'shopglut' ) . '</button>';
			foreach ( array_unique( $systems ) as $system ) {
				$html .= '<button type="button" data-sgsc-show="' . esc_attr( $system ) . '" aria-pressed="' . ( $system === $default ? 'true' : 'false' ) . '">' . esc_html( $system ) . '</button>';
			}
			$html .= '</div>';
		}
		$hide = static function ( $i ) use ( $systems ) {
			$default = (string) shopglut_get_module_setting( 'size-chart', 'system', '' );
			return isset( $systems[ $i ] ) && in_array( $default, $systems, true ) && $systems[ $i ] !== $default ? ' hidden' : '';
		};
		$html .= '<div class="sg-size-scroll"><table class="' . esc_attr( $class ) . '">';
		// With the headings in the first column only, the first row is an ordinary row.
		if ( 'column' === $header ) {
			array_unshift( $rows, $head );
			$html .= '<tbody>';
		} else {
			$html .= '<thead><tr>';
			foreach ( $head as $i => $title ) {
				$html .= '<th scope="col"' . $mark( $i ) . $hide( $i ) . '>' . esc_html( $title ) . '</th>';
			}
			$html .= '</tr></thead><tbody>';
		}
		foreach ( $rows as $row ) {
			if ( self::is_section_row( $row ) ) {
				$html .= '<tr class="sg-size-section"><th colspan="' . count( $head ) . '">' . esc_html( trim( (string) $row[0], '* ' ) ) . '</th></tr>';
				continue;
			}
			$html .= '<tr>';
			foreach ( array_values( $row ) as $i => $cell ) {
				$data  = $unit && ! in_array( $i, $keep, true ) ? ' data-sgsc-value="' . esc_attr( $cell ) . '"' : '';
				$tag   = ! $i && 'top' !== $header ? 'th' : 'td';
				// Templates that draw sizes as cards or bars use the column's title and the size of the number.
				$data .= ' data-label="' . esc_attr( $head[ $i ] ?? '' ) . '"';
				$data .= isset( $sizes[ $i ] ) ? self::share( $cell, $sizes[ $i ] ) : '';
				$html .= '<' . $tag . ( 'th' === $tag ? ' scope="row"' : '' ) . $data . $mark( $i ) . $hide( $i ) . '>' . ( $i ? esc_html( $cell ) : '<span class="sg-size-name">' . esc_html( $cell ) . '</span>' ) . '</' . $tag . '>';
			}
			$html .= '</tr>';
		}
		$html .= '</tbody></table></div>';
		/**
		 * HTML of one table.
		 *
		 * @param string $html     HTML.
		 * @param array  $rows     Rows under the header.
		 * @param string $template Template used now.
		 */
		return (string) apply_filters( 'shopglut_size_chart_table_html', $html, $rows, $this->look->template() );
	}

	/** The number a cell stands for: the middle of a range such as 34-36. Null without a number. */
	private static function number( $cell ) {
		return preg_match_all( '/\d+(?:[.,]\d+)?/', (string) $cell, $m ) ? array_sum( array_map( static function ( $n ) {
			return (float) str_replace( ',', '.', $n );
		}, $m[0] ) ) / count( $m[0] ) : null;
	}

	/** Smallest and largest number of each measurement column: column => array( min, max ). */
	private static function shares( $head, $rows, $keep ) {
		$out = array();
		foreach ( array_keys( $head ) as $i ) {
			$numbers = array();
			foreach ( in_array( $i, $keep, true ) ? array() : $rows as $row ) {
				$n = self::is_section_row( $row ) ? null : self::number( $row[ $i ] ?? '' );
				if ( null !== $n ) {
					$numbers[] = $n;
				}
			}
			if ( $numbers && max( $numbers ) > 0 ) {
				$out[ $i ] = array( min( $numbers ), max( $numbers ) );
			}
		}
		return $out;
	}

	/** Style of a cell: its share of the largest number, and its place between the smallest and the largest. */
	private static function share( $cell, $size ) {
		$n = self::number( $cell );
		if ( null === $n ) {
			return '';
		}
		$rank = $size[1] > $size[0] ? ( $n - $size[0] ) / ( $size[1] - $size[0] ) : 1;
		return ' style="--sgsc-part:' . round( 100 * $n / $size[1] ) . ';--sgsc-rank:' . round( 100 * $rank ) . '"';
	}

	/** CSS variables from color settings: setting => variable. */
	private function vars( $map ) {
		$style = '';
		foreach ( $map as $key => $var ) {
			$color = sanitize_hex_color( (string) $this->opt( $key ) );
			if ( $color ) {
				$style .= $var . ':' . $color . ';';
			}
		}
		return $style;
	}

	/**
	 * Markup of one or more charts, with chart tabs and the unit switch.
	 *
	 * @param array[] $charts Charts.
	 * @return string
	 */
	public function render_charts( $charts ) {
		$many  = count( $charts ) > 1;
		$style = $this->vars( array( 'head_bg' => '--sgsc-head-bg', 'head_color' => '--sgsc-head-color', 'stripe_bg' => '--sgsc-stripe', 'hover_bg' => '--sgsc-hover', 'border_color' => '--sgsc-border-color', 'row_bg' => '--sgsc-row-bg', 'row_color' => '--sgsc-row-color', 'stripe_color' => '--sgsc-stripe-color' ) );
		$presets = self::color_presets();
		$preset  = (string) $this->opt( 'color_preset', '' );
		if ( isset( $presets[ $preset ] ) ) {
			// Later declarations win, so the preset replaces the single color settings.
			foreach ( array( '--sgsc-head-bg', '--sgsc-head-color', '--sgsc-stripe', '--sgsc-hover', '--sgsc-border-color' ) as $i => $var ) {
				$style .= $var . ':' . $presets[ $preset ][ $i + 1 ] . ';';
			}
		}
		foreach ( array( 'radius' => '--sgsc-radius', 'max_height' => '--sgsc-max-height', 'table_margin' => '--sgsc-margin' ) as $key => $var ) {
			$px     = absint( $this->opt( $key, 0 ) );
			$style .= $px ? $var . ':' . $px . 'px;' : '';
		}
		$width = $this->opt( 'border_width', '' );
		$style .= '' !== (string) $width ? '--sgsc-border-width:' . min( 10, absint( $width ) ) . 'px;' : '';
		$line  = (string) $this->opt( 'border_style', '' );
		$style .= in_array( $line, array( 'solid', 'dashed', 'dotted' ), true ) ? '--sgsc-border-style:' . $line . ';' : '';
		$size  = absint( $this->opt( 'font_size', 0 ) );
		$style .= $size ? '--sgsc-font:' . max( 10, min( 30, $size ) ) . 'px;' : '';
		$html  = '<div class="sg-size-charts sgsc-' . esc_attr( $this->look->template() ) . '" style="' . esc_attr( $style ) . '">';
		$brand = trim( (string) $this->opt( 'brand', '' ) );
		$html .= '' !== $brand ? '<p class="sg-size-brand">' . esc_html( $brand ) . '</p>' : '';
		if ( $many ) {
			$html .= '<div class="sg-size-tabs" role="tablist">';
			foreach ( array_values( $charts ) as $i => $chart ) {
				$html .= '<button type="button" role="tab" data-sgsc-tab="' . $i . '" aria-selected="' . ( $i ? 'false' : 'true' ) . '">' . esc_html( $chart['name'] ) . '</button>';
			}
			$html .= '</div>';
		}
		foreach ( array_values( $charts ) as $i => $chart ) {
			$unit = $this->opt( 'unit_switch', true ) ? $chart['unit'] : '';
			$own  = '';
			$own .= ! empty( $chart['head_bg'] ) ? '--sgsc-head-bg:' . $chart['head_bg'] . ';' : '';
			$own .= ! empty( $chart['head_color'] ) ? '--sgsc-head-color:' . $chart['head_color'] . ';' : '';
			$html .= '<div class="sg-size-panel" data-unit="' . esc_attr( $unit ) . '" style="' . esc_attr( $own ) . '"' . ( $i ? ' hidden' : '' ) . '>';
			$how = (string) ( $chart['how'] ?? '' );
			if ( '' !== $how ) {
				/**
				 * Names of the two views of a chart with "How to measure" text.
				 *
				 * @param string[] $titles Size guide, How to measure.
				 */
				$titles = (array) apply_filters( 'shopglut_size_chart_view_titles', array( 'guide' => __( 'Size guide', 'shopglut' ), 'how' => __( 'How to measure', 'shopglut' ) ) );
				$html  .= '<div class="sg-size-views sg-size-tabs" role="tablist"><button type="button" role="tab" data-sgsc-view="guide" aria-selected="true">' . esc_html( $titles['guide'] ) . '</button><button type="button" role="tab" data-sgsc-view="how" aria-selected="false">' . esc_html( $titles['how'] ) . '</button></div><div data-sgsc-pane="guide">';
			}
			$position = $chart['image'] ? (string) ( $chart['image_pos'] ?? '' ) : '';
			$image    = $chart['image'] ? '<div class="sg-size-image">' . $chart['image'] . '</div>' : '';
			$html    .= $chart['intro'] ? '<div class="sg-size-intro">' . $chart['intro'] . '</div>' : '';
			$html    .= in_array( $position, array( 'left', 'right' ), true ) ? '<div class="sg-size-side is-' . $position . '">' . $image . '<div class="sg-size-main">' : ( 'below' === $position ? '' : $image );
			if ( $unit ) {
				$html .= '<div class="sg-size-units">';
				foreach ( array( 'cm' => __( 'cm', 'shopglut' ), 'in' => __( 'inches', 'shopglut' ) ) as $key => $label ) {
					$html .= '<button type="button" data-sgsc-unit="' . $key . '" aria-pressed="' . ( $key === $unit ? 'true' : 'false' ) . '">' . esc_html( $label ) . '</button>';
				}
				$html .= '</div>';
			}
			/**
			 * Where a chart's headings are: top, column or both.
			 *
			 * @param string $header Default top.
			 * @param array  $chart  Chart.
			 */
			$html .= $this->table( $chart['rows'], $unit, $chart['style'] ?? '', (string) apply_filters( 'shopglut_size_chart_header', 'top', $chart ) );
			$html .= in_array( $position, array( 'left', 'right' ), true ) ? '</div></div>' : ( 'below' === $position ? $image : '' );
			$html .= ! empty( $chart['outro'] ) ? '<div class="sg-size-intro">' . $chart['outro'] . '</div>' : '';
			$html .= $chart['note'] ? '<p class="sg-size-note">' . nl2br( esc_html( $chart['note'] ) ) . '</p>' : '';
			/**
			 * More output under a chart's table.
			 *
			 * @param string $more  HTML (the callback escapes it).
			 * @param array  $chart Chart.
			 */
			$html .= apply_filters( 'shopglut_size_chart_after_table', '', $chart );
			$html .= '' !== $how ? '</div><div data-sgsc-pane="how" class="sg-size-intro" hidden>' . $how . '</div>' : '';
			$html .= '</div>';
		}
		if ( $this->opt( 'credit', false ) ) {
			$html .= '<p class="sg-size-credit"><a href="https://www.appglut.com/shopglut/" target="_blank" rel="noopener">' . esc_html__( 'Size chart by ShopGlut', 'shopglut' ) . '</a></p>';
		}
		return $html . '</div>';
	}

	/** A ready chart, for samples and previews. */
	private function sample_chart() {
		$presets = require $this->dir . 'includes/presets.php';
		$preset  = $presets['men_tshirt'];
		return $this->build_chart( self::clean_data( array( 'unit' => $preset[1], 'rows' => $preset[2] ) ), '', 0, $preset[0] );
	}

	/** Charts of the sample page: the store's own in the live demo, else a ready one. */
	private function sample_charts() {
		$own = $this->look->previewing() ? array_map( array( $this, 'from_post' ), array_slice( $this->published_charts(), 0, 8 ) ) : array();
		return $own ? $own : array( $this->sample_chart() );
	}

	/**
	 * Print the sample page's charts the way the options say.
	 *
	 * @return string HTML of the chart when it is shown as a product tab, else ''.
	 */
	public function sample() {
		$mode   = (string) $this->opt( 'display', 'popup' );
		$charts = $this->sample_charts();
		if ( 'tab' === $mode ) {
			return $this->render_charts( $charts );
		}
		$this->output( $charts, 'inline' === $mode ? 'inline' : 'popup' );
		return '';
	}

	public function register_assets() {
		wp_register_style( 'sg-size-chart', $this->url . 'assets/front.css', array(), SHOPGLUT_VERSION . '.' . filemtime( $this->dir . 'assets/front.css' ) );
		wp_register_script( 'sg-size-chart', $this->url . 'assets/front.js', array(), SHOPGLUT_VERSION, true );
		$css = trim( wp_strip_all_tags( (string) $this->opt( 'custom_css', '' ) ) );
		if ( '' !== $css ) {
			wp_add_inline_style( 'sg-size-chart', $css );
		}
		if ( function_exists( 'is_product' ) && is_product() ) {
			wp_enqueue_style( 'sg-size-chart' );
		}
	}

	private function enqueue() {
		if ( ! wp_script_is( 'sg-size-chart', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'sg-size-chart' );
		wp_enqueue_script( 'sg-size-chart' );
	}

	/**
	 * Print the charts as a popup with its link, or as a table on the page.
	 *
	 * @param array[] $charts Charts.
	 * @param string  $mode   popup | inline.
	 */
	private function output( $charts, $mode ) {
		if ( ! $charts ) {
			return;
		}
		$this->enqueue();
		$title = (string) $this->opt( 'title', __( 'Size chart', 'shopglut' ) );
		if ( 'inline' === $mode ) {
			// render_charts() and heading() escape everything they print.
			echo '<div class="sg-size-inline sgsc-' . esc_attr( $this->look->template() ) . '" style="' . esc_attr( $this->title_colors() ) . '">' . $this->heading( $title ) . $this->render_charts( $charts ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}
		$text = (string) $this->opt( 'link_text', __( 'Size chart', 'shopglut' ) );
		if ( count( $charts ) > 1 && $this->opt( 'separate_links', false ) ) {
			foreach ( $charts as $chart ) {
				$name = ! empty( $chart['label'] ) ? $chart['label'] : $chart['name'];
				$this->popup( array( $chart ), $name, $title, (string) ( $chart['icon'] ?? '' ) );
			}
			return;
		}
		$first = reset( $charts );
		$this->popup( $charts, ! empty( $first['label'] ) ? $first['label'] : $text, $title, (string) ( $first['icon'] ?? '' ) );
	}

	/** The title over a popup or a table on the page. */
	private function heading( $title ) {
		$tag = (string) $this->opt( 'heading_tag', 'h3' );
		$tag = in_array( $tag, array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $tag : 'h3';
		return '<' . $tag . ' class="sg-size-title">' . esc_html( $title ) . '</' . $tag . '>';
	}

	/** Header colors for templates that color the title too: it is outside the charts, which have their own. */
	private function title_colors() {
		$preset = self::color_presets()[ (string) $this->opt( 'color_preset', '' ) ] ?? null;
		return $preset ? '--sgsc-banner:' . $preset[1] . ';--sgsc-banner-text:' . $preset[2] . ';' : $this->vars( array( 'head_bg' => '--sgsc-banner', 'head_color' => '--sgsc-banner-text' ) );
	}

	/** One popup and the link that opens it. */
	private function popup( $charts, $text, $title, $icon_key = '' ) {
		static $number = 0;
		$id       = 'sg-size-dialog-' . ( ++$number ) . '-' . wp_rand( 100, 9999 );
		$class    = 'button' === $this->opt( 'link_style', 'link' ) ? 'is-button' : 'is-link';
		$floating = 'floating' === $this->opt( 'position', 'before_form' ) && doing_action( 'wp_footer' );
		$wrap     = 'sg-size-link sgsc-' . $this->look->template();
		$place    = $this->vars( array( 'link_color' => '--sgsc-link-color', 'button_bg' => '--sgsc-button-bg', 'link_hover' => '--sgsc-link-hover', 'button_hover_bg' => '--sgsc-button-hover' ) );
		if ( $floating ) {
			$wrap  .= ' is-floating' . ( 'left' === $this->opt( 'float_side', 'right' ) ? ' is-left' : '' );
			$place .= 'top:' . min( 90, absint( $this->opt( 'float_top', 50 ) ) + ( ( $number - 1 ) * 8 ) ) . '%;';
			$class  = 'is-button';
		}
		$icons    = self::icons();
		$icon_key = isset( $icons[ $icon_key ] ) ? $icon_key : (string) $this->opt( 'icon', 'ruler' );
		$path     = isset( $icons[ $icon_key ] ) ? $icons[ $icon_key ][1] : $icons['ruler'][1];
		$icon     = $this->opt( 'link_icon', true ) ? '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="' . esc_attr( $path ) . '"/></svg>' : '';
		$extra    = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $this->opt( 'link_class', '' ) ) ) );
		$class   .= $extra ? ' ' . implode( ' ', $extra ) : '';
		echo '<div class="' . esc_attr( $wrap ) . '" style="' . esc_attr( $place ) . '"><button type="button" class="sg-size-open ' . esc_attr( $class ) . '" data-sgsc-open="' . esc_attr( $id ) . '" aria-haspopup="dialog">' . $icon . '<span>' . esc_html( $text ) . '</span></button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$effect = (string) $this->opt( 'effect', 'none' );
		/**
		 * Classes of the popup.
		 *
		 * @param string $classes Classes.
		 */
		$classes = apply_filters( 'shopglut_size_dialog_class', 'sg-size-dialog sgsc-' . $this->look->template() . ( in_array( $effect, array( 'fade', 'zoom', 'zoom-out', 'slide', 'slide-down', 'slide-left', 'slide-right', 'flip' ), true ) ? ' fx-' . $effect : '' ) );
		$overlay = '';
		$color   = sanitize_hex_color( (string) $this->opt( 'overlay_color' ) );
		if ( $color ) {
			$hex     = 4 === strlen( $color ) ? '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3] : $color;
			$alpha   = min( 100, absint( $this->opt( 'overlay_opacity', 45 ) ) ) / 100;
			$overlay = '--sgsc-overlay:rgba(' . implode( ',', array_map( 'hexdec', str_split( substr( $hex, 1 ), 2 ) ) ) . ',' . $alpha . ')';
		}
		$overlay .= ( '' !== $overlay ? ';' : '' ) . $this->title_colors();
		$padding  = (string) $this->opt( 'popup_padding', '' );
		$overlay .= '' !== $padding ? '--sgsc-pad:' . min( 80, absint( $padding ) ) . 'px;padding:var(--sgsc-pad)' : '';
		$body     = $this->render_charts( $charts );
		// A template keeps the chart and its pictures unloaded until the popup is opened.
		$body = $this->opt( 'load_on_open', false ) ? '<template>' . $body . '</template>' : $body;
		echo '<dialog class="' . esc_attr( $classes ) . '" style="' . esc_attr( $overlay ) . '" id="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $title ) . '"><form method="dialog"><button class="sg-size-close" aria-label="' . esc_attr__( 'Close', 'shopglut' ) . '">×</button></form>' . $this->heading( $title ) . $body . '</dialog>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * A product's charts that show in a given way (a chart's own choice beats the setting).
	 *
	 * @param WC_Product $product Product.
	 * @param string     $mode    popup | tab | inline.
	 * @return array[]
	 */
	private function charts_in( $product, $mode ) {
		$default = (string) $this->opt( 'display', 'popup' );
		return array_values(
			array_filter(
				$this->charts_for( $product ),
				static function ( $chart ) use ( $mode, $default ) {
					return ( ! empty( $chart['show_as'] ) ? $chart['show_as'] : $default ) === $mode;
				}
			)
		);
	}

	/** The popup link (or inline table) of the current product, where a page design asks for it. */
	public function show() {
		global $product;
		if ( $product instanceof WC_Product ) {
			$this->output( $this->charts_for( $product ), 'inline' === $this->opt( 'display', 'popup' ) ? 'inline' : 'popup' );
		}
	}

	/** Hook the chart into the chosen place of the standard product page. */
	public function place() {
		if ( 'shortcode' === $this->opt( 'display', 'popup' ) || ! apply_filters( 'shopglut_size_chart_auto_place', true ) ) {
			return;
		}
		$places   = array(
			'before_summary'   => array( 'woocommerce_single_product_summary', 4 ),
			'before_form'      => array( 'woocommerce_before_add_to_cart_form', 20 ),
			'after_variations' => array( 'woocommerce_before_single_variation', 5 ),
			'after_button'     => array( 'woocommerce_after_add_to_cart_form', 5 ),
			'after_title'      => array( 'woocommerce_single_product_summary', 6 ),
			'after_price'      => array( 'woocommerce_single_product_summary', 11 ),
			'after_excerpt'    => array( 'woocommerce_single_product_summary', 21 ),
			'after_meta'       => array( 'woocommerce_single_product_summary', 41 ),
			'after_sharing'    => array( 'woocommerce_single_product_summary', 51 ),
			'floating'         => array( 'wp_footer', 5 ),
		);
		$position = (string) $this->opt( 'position', 'before_form' );
		list( $hook, $priority ) = $places[ $position ] ?? $places['before_form'];
		add_action( $hook, array( $this, 'hook_show' ), $priority );
		// A product without variations has no "under the variation choices" place.
		if ( 'after_variations' === $position ) {
			add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'show_simple' ), 5 );
		}
	}

	/** Fallback of "under the variation choices" on products without variations. */
	public function show_simple() {
		global $product;
		if ( $product instanceof WC_Product && ! $product->is_type( 'variable' ) ) {
			$this->hook_show();
		}
	}

	/** The product page hook. On page designs the design's size chart place is used instead. */
	public function hook_show() {
		global $product;
		if ( ShopGlut_Slots::held( 'size-chart' ) ) {
			return;
		}
		$current = $product;
		if ( doing_action( 'wp_footer' ) ) {
			$current = function_exists( 'is_product' ) && is_product() ? wc_get_product( get_queried_object_id() ) : null;
		}
		if ( ! $current instanceof WC_Product ) {
			return;
		}
		// A floating button has no room for a table on the page.
		$this->output( $this->charts_in( $current, 'popup' ), 'popup' );
		$this->output( $this->charts_in( $current, 'inline' ), 'inline' );
	}

	/**
	 * The "Size chart" product tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function product_tabs( $tabs ) {
		global $product;
		if ( 'shortcode' === $this->opt( 'display', 'popup' ) || ! $product instanceof WC_Product || ShopGlut_Slots::held( 'size-chart' ) ) {
			return $tabs;
		}
		$charts = $this->charts_in( $product, 'tab' );
		if ( $charts ) {
			$this->enqueue();
			$tabs['sg_size_chart'] = array(
				'title'    => ! empty( $charts[0]['label'] ) ? $charts[0]['label'] : (string) $this->opt( 'title', __( 'Size chart', 'shopglut' ) ),
				'priority' => 22,
				'callback' => function () use ( $charts ) {
					echo $this->render_charts( $charts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				},
			);
		}
		return $tabs;
	}

	public function design_slots() {
		return array( 'size_chart' => array( $this, 'show' ) );
	}

	/**
	 * Shortcode [shopglut_size_chart id="" chart="" mode=""]: the chart of a product (id, default the current
	 * one) or one chosen chart (chart). mode is "popup" or "inline"; a chosen chart is inline by default.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0, 'chart' => 0, 'mode' => '' ), $atts );
		$mode = in_array( $atts['mode'], array( 'popup', 'inline' ), true ) ? $atts['mode'] : '';
		if ( $atts['chart'] ) {
			$post = get_post( absint( $atts['chart'] ) );
			if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
				return '';
			}
			ob_start();
			$this->output( array( $this->from_post( $post ) ), $mode ? $mode : 'inline' );
			return ob_get_clean();
		}
		return $this->shortcode_for_product(
			array( 'id' => $atts['id'] ),
			function () use ( $mode ) {
				global $product;
				$this->output( $this->charts_for( $product ), $mode ? $mode : ( 'inline' === $this->opt( 'display', 'popup' ) ? 'inline' : 'popup' ) );
			}
		);
	}
}

return 'ShopGlut_Module_Size_Chart';
