<?php
/**
 * The list of size charts. It is edited in the Customize screen of any Size Chart template (section "Size charts")
 * and is shared by all of them: changing the template never touches a chart. Stored as before: each chart is a post
 * (sg_size_chart) with its table and rules in one meta value.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Size_Chart_List class.
 */
class ShopGlut_Size_Chart_List {

	/** Meta of a chart: the name its row had in the editor before the chart existed. */
	const TOKEN = '_sg_size_chart_token';

	/** Keys of the editor's values in a layout's settings. They are never stored there. */
	const FIELD  = 'size_charts';
	const LOADED = 'size_charts_loaded';

	/** @var WP_Post[]|null Unsaved charts of the editor's demo. False: not a demo. */
	private static $draft = null;

	/** Hooks. */
	public static function init() {
		add_filter( 'shopglut_layout_read', array( __CLASS__, 'read' ), 10, 2 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 10, 2 );
	}

	/* ---------------------------------------------------------------------
	 * Reading
	 * ------------------------------------------------------------------- */

	/**
	 * Charts that are shown, in their order.
	 *
	 * @return WP_Post[]
	 */
	public static function shown() {
		$draft = self::draft();
		return false !== $draft ? $draft : ShopGlut_Product_Rules::published( ShopGlut_Module_Size_Chart::POST_TYPE );
	}

	/** Every chart, also hidden ones. */
	private static function all() {
		return get_posts(
			array(
				'post_type'   => ShopGlut_Module_Size_Chart::POST_TYPE,
				'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
				'numberposts' => 300,
				'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			)
		);
	}

	/** Table rows as text that survives the cleaning of a text field: no tags or percent signs to strip. */
	private static function encode( $rows ) {
		return str_replace( '%', '\u0025', (string) wp_json_encode( $rows, JSON_HEX_TAG | JSON_HEX_AMP ) );
	}

	/** Editor row of a chart. */
	private static function row( $post ) {
		$d     = ShopGlut_Module_Size_Chart::chart_data( $post->ID );
		$image = (int) get_post_meta( $post->ID, '_thumbnail_id', true );
		$more  = array_diff_key( $d, array_flip( array( 'rows', 'unit', 'terms', 'how' ) ) );
		foreach ( $d['terms'] as $taxonomy => $ids ) {
			$more[ 'terms_' . $taxonomy ] = $ids;
		}
		$more['image'] = $image ? array( 'id' => $image, 'url' => (string) wp_get_attachment_url( $image ), 'thumbnail' => (string) wp_get_attachment_image_url( $image, 'medium' ) ) : array();
		$row           = array(
			'key'     => (string) $post->ID,
			'title'   => $post->post_title,
			'show'    => 'publish' === $post->post_status ? 1 : 0,
			'unit'    => $d['unit'],
			'table'   => self::encode( $d['rows'] ),
			'content' => $post->post_content,
			'how'     => $d['how'],
			'more'    => $more,
		);
		/**
		 * Editor row of a size chart. ShopGlut Pro adds its values to "more".
		 *
		 * @param array   $row  Row.
		 * @param WP_Post $post Chart.
		 */
		return (array) apply_filters( 'shopglut_size_chart_row', $row, $post );
	}

	/**
	 * What a row stores with its chart.
	 *
	 * @param array $row Row.
	 * @return array Meta key => value.
	 */
	private static function meta( $row ) {
		$more  = (array) ( $row['more'] ?? array() );
		$terms = array();
		foreach ( $more as $key => $ids ) {
			if ( 0 === strpos( (string) $key, 'terms_' ) ) {
				$terms[ substr( $key, 6 ) ] = $ids;
			}
		}
		$rows  = json_decode( (string) ( $row['table'] ?? '' ), true );
		$image = (array) ( $more['image'] ?? array() );
		$data  = array(
			'rows'  => is_array( $rows ) ? $rows : array(),
			'unit'  => $row['unit'] ?? '',
			'how'   => $row['how'] ?? '',
			'terms' => $terms,
		) + $more;
		/**
		 * Meta of a size chart edited in the Customize screen. ShopGlut Pro adds its own.
		 *
		 * @param array $meta Meta key => value.
		 * @param array $row  Row of the editor.
		 */
		return (array) apply_filters(
			'shopglut_size_chart_row_meta',
			array(
				ShopGlut_Module_Size_Chart::META => ShopGlut_Module_Size_Chart::clean_data( $data ),
				'_thumbnail_id'                  => empty( $image['url'] ) ? 0 : absint( $image['id'] ?? 0 ),
			),
			$row
		);
	}

	/** Whether a row holds anything worth keeping. */
	private static function filled( $row ) {
		$rows = json_decode( (string) ( $row['table'] ?? '' ), true );
		$text = is_array( $rows ) ? implode( '', array_map( static function ( $cells ) {
			return implode( '', array_filter( (array) $cells, 'is_scalar' ) );
		}, $rows ) ) : '';
		return '' !== trim( $text . ( $row['title'] ?? '' ) . wp_strip_all_tags( (string) ( $row['content'] ?? '' ) ) );
	}

	/* ---------------------------------------------------------------------
	 * The editor's demo
	 * ------------------------------------------------------------------- */

	/** The unsaved charts, on the editor's demo page only. */
	private static function draft() {
		if ( null !== self::$draft ) {
			return self::$draft;
		}
		if ( ! did_action( 'init' ) ) {
			return false;
		}
		self::$draft = false;
		$module      = ShopGlut_Modules::instance()->get( 'size-chart' );
		$rows        = $module && $module->look() ? $module->look()->draft_charts() : null;
		if ( null === $rows ) {
			return false;
		}
		$out   = array();
		$metas = array();
		foreach ( $rows as $i => $row ) {
			if ( empty( $row['show'] ) || ! self::filled( $row ) ) {
				continue;
			}
			// A chart not saved yet gets a number no post has.
			$key          = (string) ( $row['key'] ?? '' );
			$id           = ctype_digit( $key ) && ! isset( $metas[ (int) $key ] ) ? (int) $key : 2000000000 + $i;
			$metas[ $id ] = self::meta( $row );
			$out[]        = new WP_Post(
				(object) array(
					'ID'           => $id,
					'post_type'    => ShopGlut_Module_Size_Chart::POST_TYPE,
					'post_status'  => 'publish',
					'post_title'   => (string) ( $row['title'] ?? '' ),
					'post_content' => (string) ( $row['content'] ?? '' ),
					'filter'       => 'raw',
				)
			);
		}
		// Everything that reads a chart's data, also in ShopGlut Pro, gets the unsaved values.
		add_filter(
			'get_post_metadata',
			static function ( $value, $id, $key ) use ( $metas ) {
				return isset( $metas[ $id ][ $key ] ) ? array( $metas[ $id ][ $key ] ) : $value;
			},
			10,
			3
		);
		self::$draft = $out;
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * The editor
	 * ------------------------------------------------------------------- */

	/** Give the editor the list with the layout's own settings. */
	public static function read( $settings, $layout ) {
		if ( 'size-chart' !== $layout['module'] ) {
			return $settings;
		}
		$settings                 = (array) $settings;
		$settings[ self::FIELD ]  = array_map( array( __CLASS__, 'row' ), self::all() );
		$settings[ self::LOADED ] = implode( ',', array_column( $settings[ self::FIELD ], 'key' ) );
		return $settings;
	}

	/** Take the list out of the layout's settings and store it for all templates. */
	public static function write( $settings, $layout ) {
		if ( 'size-chart' !== $layout['module'] ) {
			return $settings;
		}
		if ( isset( $settings[ self::FIELD ] ) ) {
			self::save( array_values( (array) $settings[ self::FIELD ] ), array_filter( explode( ',', (string) ( $settings[ self::LOADED ] ?? '' ) ), 'strlen' ) );
		}
		unset( $settings[ self::FIELD ], $settings[ self::LOADED ] );
		return $settings;
	}

	/** The chart a row's key stands for: a post ID, or the name the row had before it was first saved. */
	private static function find( $key ) {
		$type = ShopGlut_Module_Size_Chart::POST_TYPE;
		if ( ctype_digit( $key ) ) {
			return get_post_type( (int) $key ) === $type && 'trash' !== get_post_status( (int) $key ) ? (int) $key : 0;
		}
		if ( ! preg_match( '/^n[a-z0-9]{6,20}$/', $key ) ) {
			return 0;
		}
		$found = get_posts(
			array(
				'post_type'   => $type,
				'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => self::TOKEN, // phpcs:ignore WordPress.DB.SlowDBQuery -- one lookup while saving.
				'meta_value'  => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Store the list.
	 *
	 * @param array[]  $rows   Rows of the editor, first to last.
	 * @param string[] $loaded Keys of the rows the editor had. Only these can be removed: a chart somebody else added
	 *                         meanwhile stays. Empty (a reset): nothing is removed.
	 */
	public static function save( $rows, $loaded ) {
		$kept = array();
		foreach ( $rows as $i => $row ) {
			$id = self::find( (string) ( $row['key'] ?? '' ) );
			$id = $id && ! isset( $kept[ $id ] ) ? $id : 0;
			if ( $id || self::filled( $row ) ) {
				$id = self::save_chart( $id, (array) $row, $i + 1 );
				if ( $id ) {
					$kept[ $id ] = true;
				}
			}
		}
		foreach ( $loaded as $key ) {
			$id = self::find( (string) $key );
			if ( $id && ! isset( $kept[ $id ] ) && current_user_can( 'delete_post', $id ) ) {
				wp_trash_post( $id );
			}
		}
		ShopGlut_Module_Size_Chart::flush_cache();
	}

	/**
	 * Store one chart.
	 *
	 * @param int   $id    Post ID, 0 for a new chart.
	 * @param array $row   Row.
	 * @param int   $order Position.
	 * @return int Post ID, 0 when it could not be saved.
	 */
	private static function save_chart( $id, $row, $order ) {
		$old   = $id ? get_post( $id ) : null;
		$title = sanitize_text_field( (string) ( $row['title'] ?? '' ) );
		if ( '' === $title ) {
			$title = $old && '' !== $old->post_title ? $old->post_title : __( 'Size chart', 'shopglut' );
		}
		$post = array(
			'post_type'    => ShopGlut_Module_Size_Chart::POST_TYPE,
			'post_title'   => $title,
			'post_content' => (string) ( $row['content'] ?? '' ),
			'post_status'  => empty( $row['show'] ) ? ( $old && 'publish' !== $old->post_status ? $old->post_status : 'draft' ) : 'publish',
			'menu_order'   => $order,
		);
		if ( ! $old ) {
			$id = (int) wp_insert_post( wp_slash( $post ) );
			if ( ! $id ) {
				return 0;
			}
			$token = (string) ( $row['key'] ?? '' );
			if ( preg_match( '/^n[a-z0-9]{6,20}$/', $token ) ) {
				update_post_meta( $id, self::TOKEN, $token );
			}
		} elseif ( ! current_user_can( 'edit_post', $id ) ) {
			return $id;
		} elseif ( array_diff_assoc( $post, array_intersect_key( $old->to_array(), $post ) ) ) {
			wp_update_post( wp_slash( array( 'ID' => $id ) + $post ) );
		}
		foreach ( self::meta( $row ) as $key => $value ) {
			if ( '_thumbnail_id' === $key && ! $value ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, wp_slash( $value ) );
			}
		}
		return $id;
	}

	/* ---------------------------------------------------------------------
	 * Fields
	 * ------------------------------------------------------------------- */

	/** The "Size charts" section of the Customize screen. */
	public static function section() {
		return array(
			'id'     => 'charts',
			'title'  => __( 'Size charts', 'shopglut' ),
			'icon'   => 'dashicons-menu-alt',
			'fields' => array(
				array(
					'type'    => 'notice',
					'style'   => 'info',
					'content' => __( 'Click a chart to edit it; drag to change the order. This list belongs to the store: every template shows the same charts.', 'shopglut' ),
				),
				array(
					'id'           => self::FIELD,
					'type'         => 'group',
					'title_field'  => 'title',
					'item_title'   => __( 'New size chart', 'shopglut' ),
					'button_title' => __( 'Add a size chart', 'shopglut' ),
					'empty_text'   => __( 'No size charts yet. Until you add one, products show the quick chart below.', 'shopglut' ),
					'class'        => 'sgsc-list',
					'default'      => array(),
					'fields'       => self::fields(),
				),
				array( 'id' => self::LOADED, 'type' => 'hidden', 'default' => '', 'class' => 'sgsc-loaded' ),
			),
		);
	}

	/** One field. */
	private static function field( $type, $id, $title, $default = '', $extra = array() ) {
		return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
	}

	private static function select( $id, $title, $options, $extra = array() ) {
		return self::field( 'select', $id, $title, (string) array_key_first( $options ), array( 'options' => $options ) + $extra );
	}

	private static function several( $id, $title, $options, $extra = array() ) {
		return self::field( 'select', $id, $title, array(), array( 'multiple' => true, 'options' => $options ) + $extra );
	}

	private static function products( $id, $title, $extra = array() ) {
		return self::several( $id, $title, 'post_type', array( 'ajax' => true, 'query_args' => array( 'post_type' => 'product' ) ) + $extra );
	}

	/**
	 * A multiple choice for each product taxonomy.
	 *
	 * @param string $prefix Start of the field IDs.
	 * @param array  $extra  More field settings.
	 * @return array[]
	 */
	public static function terms( $prefix, $extra = array() ) {
		$out = array();
		foreach ( ShopGlut_Product_Rules::taxonomies() as $taxonomy => $label ) {
			$out[] = self::several( $prefix . $taxonomy, $label, 'terms', array( 'ajax' => true, 'query_args' => array( 'taxonomy' => $taxonomy ) ) + $extra );
		}
		return $out;
	}

	/** Fields of one chart. */
	private static function fields() {
		return array(
			array( 'id' => 'key', 'type' => 'hidden', 'default' => '' ),
			self::field( 'text', 'title', __( 'Name', 'shopglut' ), '', array( 'desc' => __( 'Shoppers see it when a product has several charts.', 'shopglut' ) ) ),
			self::field( 'switcher', 'show', __( 'Show this chart', 'shopglut' ), 1 ),
			self::field( 'textarea', 'table', __( 'Table', 'shopglut' ), '', array( 'desc' => __( 'The first row is the header. You can paste cells from a spreadsheet. Start a row with *** for a section title, or with ## and a name for another table.', 'shopglut' ) ) ),
			self::select( 'unit', __( 'Numbers are in', 'shopglut' ), array( '' => __( 'No unit (no cm / inch switch)', 'shopglut' ), 'cm' => 'cm', 'in' => __( 'inches', 'shopglut' ) ) ),
			array( 'id' => 'more', 'type' => 'accordion', 'first_open' => false, 'accordions' => self::panels() ),
			self::field( 'wp_editor', 'content', __( 'Text above the table', 'shopglut' ), '', array( 'height' => 120, 'desc' => __( 'Type [shopglut_size_table] where the table should go to have text on both sides of it.', 'shopglut' ) ) ),
			self::field( 'wp_editor', 'how', __( '“How to measure” text', 'shopglut' ), '', array( 'height' => 120, 'desc' => __( 'Shows as a second tab beside the table. Empty: no second tab.', 'shopglut' ) ) ),
		);
	}

	/** The folded parts of a chart. */
	private static function panels() {
		$rules = array( 'dependency' => array( 'mode', '==', 'rules' ) );
		$where = array_merge(
			array(
				self::select(
					'mode',
					__( 'Show on', 'shopglut' ),
					array(
						'all'    => __( 'All products', 'shopglut' ),
						'rules'  => __( 'Chosen products and categories', 'shopglut' ),
						'manual' => __( 'Only where it was picked, or with its shortcode', 'shopglut' ),
					)
				),
				self::products( 'products', __( 'Products', 'shopglut' ), $rules ),
			),
			self::terms( 'terms_', $rules ),
			array(
				self::field( 'text', 'keywords', __( 'Categories whose name has one of these words', 'shopglut' ), '', array( 'placeholder' => 'shirt, hoodie' ) + $rules ),
				self::several( 'types', __( 'Product types', 'shopglut' ), function_exists( 'wc_get_product_types' ) ? wc_get_product_types() : array(), $rules ),
				self::several( 'visibility', __( 'Catalog visibility', 'shopglut' ), function_exists( 'wc_get_product_visibility_options' ) ? wc_get_product_visibility_options() : array(), $rules ),
				self::products( 'exclude', __( 'Never on these products', 'shopglut' ), array( 'dependency' => array( 'mode', '!=', 'manual' ) ) ),
			)
		);
		$same   = array( '' => __( 'As in the template', 'shopglut' ) );
		$panels = array(
			array( 'title' => __( 'Where it shows', 'shopglut' ), 'fields' => $where ),
			array(
				'title'  => __( 'Picture and note', 'shopglut' ),
				'fields' => array(
					self::field( 'media', 'image', __( 'Picture', 'shopglut' ), array(), array( 'library' => 'image' ) ),
					self::select( 'image_pos', __( 'Place of the picture', 'shopglut' ), array( '' => __( 'Above the table', 'shopglut' ), 'below' => __( 'Below the table', 'shopglut' ), 'left' => __( 'Left of the table', 'shopglut' ), 'right' => __( 'Right of the table', 'shopglut' ) ) ),
					self::field( 'textarea', 'note', __( 'Note under the table', 'shopglut' ) ),
				),
			),
			array(
				'title'  => __( 'Own look', 'shopglut' ),
				'fields' => array(
					self::select( 'show_as', __( 'Show as', 'shopglut' ), $same + array( 'popup' => __( 'Popup', 'shopglut' ), 'tab' => __( 'Product tab', 'shopglut' ), 'inline' => __( 'Table on the page', 'shopglut' ) ) ),
					self::field( 'text', 'label', __( 'Own link or tab text', 'shopglut' ) ),
					self::select( 'icon', __( 'Link icon', 'shopglut' ), $same + array_map( static function ( $icon ) {
						return $icon[0];
					}, ShopGlut_Module_Size_Chart::icons() ) ),
					self::select( 'style', __( 'Table style', 'shopglut' ), $same + array( 'grid' => __( 'Grid', 'shopglut' ), 'striped' => __( 'Striped', 'shopglut' ), 'lines' => __( 'Lines only', 'shopglut' ) ) ),
					self::field( 'color', 'head_bg', __( 'Header background', 'shopglut' ) ),
					self::field( 'color', 'head_color', __( 'Header text', 'shopglut' ) ),
				),
			),
		);
		/**
		 * Folded parts of a size chart in the Customize screen. Values are saved in the row's "more".
		 *
		 * @param array $panels List of title and fields.
		 */
		return (array) apply_filters( 'shopglut_size_chart_row_panels', $panels );
	}
}
