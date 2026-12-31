<?php
/**
 * Size Chart templates and the options of the one in use.
 *
 * A template is a set of starting values for the options plus the style rules of its class (sgsc-templateN in
 * assets/front.css; templates 16-35 in ShopGlut Pro). Each customized template is a layout that holds every option of the module; the module
 * reads them through the shopglut_module_setting filter, so page designs can still replace single values.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Size_Chart_Templates class.
 */
class ShopGlut_Size_Chart_Templates {

	/** Written once the store has its first template in use. */
	const READY = 'shopglut_size_chart_templates';

	/** Options besides the look, kept for a store that uses no template. */
	const LAST = 'shopglut_size_chart_last';

	/** Copy of the options of the earlier Settings panel. */
	const OLD = 'shopglut_size_chart_old_settings';

	/** Options a template decides. The others (place, texts, quick chart...) go along to a new template. */
	const LOOK = array( 'link_style', 'link_icon', 'icon', 'link_color', 'link_hover', 'button_bg', 'button_hover_bg', 'effect', 'popup_padding', 'overlay_color', 'overlay_opacity', 'table_style', 'color_preset', 'head_bg', 'head_color', 'row_bg', 'row_color', 'stripe_bg', 'stripe_color', 'hover', 'hover_bg', 'border_color', 'border_style', 'border_width', 'radius', 'font_size', 'max_height', 'table_margin' );

	/** @var ShopGlut_Module_Size_Chart */
	private $module;

	/** @var array|null Template and options used now. */
	private $current = null;

	/** Options of the store as a whole: they are in the Settings, not in a template. */
	const STORE = array( 'cache_hours', 'pro_count', 'pro_roles' );

	/** @var bool The options of the Customize screen are being collected, not those of the Settings. */
	private $designing = false;

	/** @var array|null Options of every field, from the free module and add-ons. */
	private $defaults = null;

	/** @var bool Finding the layout, which can ask for an option itself. */
	private $busy = false;

	/**
	 * Constructor.
	 *
	 * @param ShopGlut_Module_Size_Chart $module Module.
	 */
	public function __construct( $module ) {
		$this->module = $module;
		// Modules start on init 1; add-ons have added their options by 2.
		add_action( 'init', array( $this, 'upgrade' ), 2 );
		add_filter( 'shopglut_size-chart_settings_sections', array( $this, 'divide' ), 99 );
		add_filter( 'shopglut_module_setting', array( $this, 'setting' ), 5, 3 );
		add_filter( 'shopglut_new_layout_settings', array( $this, 'new_settings' ), 10, 3 );
		add_filter( 'shopglut_layout_preview_url', array( $this, 'store_url' ), 10, 2 );
		add_filter( 'shopglut_live_editor_pages', array( $this, 'live_pages' ), 10, 2 );
		add_action( 'shopglut_layout_updated', array( $this, 'changed' ) );
		add_action( 'shopglut_layout_created', array( $this, 'created' ), 10, 2 );
		add_action( 'shopglut_layout_deleted', array( $this, 'forget' ) );
		add_action( 'wp_ajax_sgsc_template', array( $this, 'page' ) );
	}

	/** The last free template. */
	const FREE = 15;

	/**
	 * Names of all templates: number => array( name, line ). 1-15 are free, 16-35 are Pro (their styles ship with
	 * ShopGlut Pro).
	 *
	 * @return array
	 */
	public static function names() {
		return array(
			1 => array( __( 'Classic grid', 'shopglut' ), __( 'A bordered table with a light header and a text link.', 'shopglut' ) ),
			2 => array( __( 'Striped rows', 'shopglut' ), __( 'Dark header, striped rows and rounded corners, opened by a button.', 'shopglut' ) ),
			3 => array( __( 'Clean lines', 'shopglut' ), __( 'Thin lines only, small capital headings and a lot of space.', 'shopglut' ) ),
			4 => array( __( 'Size column', 'shopglut' ), __( 'The sizes stand out in a solid column on the left.', 'shopglut' ) ),
			5 => array( __( 'Row cards', 'shopglut' ), __( 'Every size is its own raised card.', 'shopglut' ) ),
			6 => array( __( 'Dark popup', 'shopglut' ), __( 'Light text on a dark popup with a bright header line.', 'shopglut' ) ),
			7 => array( __( 'Size pills', 'shopglut' ), __( 'Sizes in round pills, a soft header and a pill button.', 'shopglut' ) ),
			8 => array( __( 'Title banner', 'shopglut' ), __( 'The title sits in a colored banner across the popup.', 'shopglut' ) ),
			9 => array( __( 'Size cards', 'shopglut' ), __( 'A card for each size with its measurements listed inside.', 'shopglut' ) ),
			10 => array( __( 'Column stripes', 'shopglut' ), __( 'Every second column is shaded, without lines between the rows.', 'shopglut' ) ),
			11 => array( __( 'Notebook', 'shopglut' ), __( 'A ruled paper page with punched holes and a red margin line.', 'shopglut' ) ),
			12 => array( __( 'Tiles', 'shopglut' ), __( 'Every number sits in its own rounded tile.', 'shopglut' ) ),
			13 => array( __( 'Ledger', 'shopglut' ), __( 'A small, dense table between double rules.', 'shopglut' ) ),
			14 => array( __( 'Big numbers', 'shopglut' ), __( 'Large bold measurements under small headings.', 'shopglut' ) ),
			15 => array( __( 'Tape edge', 'shopglut' ), __( 'A yellow measuring tape runs along the top.', 'shopglut' ) ),
			16 => array( __( 'Side drawer', 'shopglut' ), __( 'A tall panel that slides in from the right.', 'shopglut' ) ),
			17 => array( __( 'Bottom sheet', 'shopglut' ), __( 'A sheet that rises from the bottom, with a handle, like in an app.', 'shopglut' ) ),
			18 => array( __( 'Full screen', 'shopglut' ), __( 'Fills the whole screen with a large title and table.', 'shopglut' ) ),
			19 => array( __( 'Size picker', 'shopglut' ), __( 'Shoppers tap a size and see its measurements as big tiles.', 'shopglut' ) ),
			20 => array( __( 'Measure bars', 'shopglut' ), __( 'A bar under every number shows how the sizes compare.', 'shopglut' ) ),
			21 => array( __( 'Heat map', 'shopglut' ), __( 'Cells get darker as the measurements grow.', 'shopglut' ) ),
			22 => array( __( 'Sizes across', 'shopglut' ), __( 'Sizes run across the top, measurements down the side.', 'shopglut' ) ),
			23 => array( __( 'Frosted glass', 'shopglut' ), __( 'A see-through frosted popup over a colorful gradient.', 'shopglut' ) ),
			24 => array( __( 'Neon', 'shopglut' ), __( 'Glowing outlines and headings on black.', 'shopglut' ) ),
			25 => array( __( 'Gradient header', 'shopglut' ), __( 'A color gradient flows behind the title and the switch.', 'shopglut' ) ),
			26 => array( __( 'Blueprint', 'shopglut' ), __( 'White dashed lines on blue graph paper.', 'shopglut' ) ),
			27 => array( __( 'Hang tag', 'shopglut' ), __( 'Shaped like a garment tag, with the hole for the string.', 'shopglut' ) ),
			28 => array( __( 'Denim stitch', 'shopglut' ), __( 'Denim blue with an orange seam around the edge.', 'shopglut' ) ),
			29 => array( __( 'Split panel', 'shopglut' ), __( 'The title on a colored panel at the left, the table beside it.', 'shopglut' ) ),
			30 => array( __( 'Size line', 'shopglut' ), __( 'Sizes in circles joined by a vertical line.', 'shopglut' ) ),
			31 => array( __( 'Editorial', 'shopglut' ), __( 'Centered serif title and thin rules, like a magazine page.', 'shopglut' ) ),
			32 => array( __( 'Soft 3D', 'shopglut' ), __( 'Raised and pressed-in cells on a soft grey surface.', 'shopglut' ) ),
			33 => array( __( 'Chalkboard', 'shopglut' ), __( 'Chalk writing on a green board with a wooden frame.', 'shopglut' ) ),
			34 => array( __( 'Tickets', 'shopglut' ), __( 'Each size is a ticket with a notched, dashed tear line.', 'shopglut' ) ),
			35 => array( __( 'Bento', 'shopglut' ), __( 'Title, switch and table each on their own white tile.', 'shopglut' ) ),
		);
	}

	/**
	 * Starting values of the templates: number => option => value.
	 *
	 * @return array
	 */
	private static function starts() {
		$free = array(
			2 => array( 'table_style' => 'striped', 'head_bg' => '#1f2937', 'head_color' => '#ffffff', 'stripe_bg' => '#f3f4f6', 'hover_bg' => '#e0e7ff', 'radius' => 10, 'link_style' => 'button', 'effect' => 'fade' ),
			3 => array( 'table_style' => 'lines', 'head_bg' => '#ffffff', 'head_color' => '#6b7280', 'border_color' => '#e5e7eb', 'hover_bg' => '#f9fafb', 'link_icon' => false, 'effect' => 'slide' ),
			4 => array( 'head_bg' => '#0f5e8c', 'head_color' => '#ffffff', 'border_color' => '#cfe3ee', 'hover_bg' => '#e3f1f8', 'icon' => 'tape', 'link_style' => 'button', 'button_bg' => '#0f5e8c', 'link_color' => '#ffffff', 'link_hover' => '#ffffff', 'button_hover_bg' => '#0b4669', 'effect' => 'zoom' ),
			5 => array( 'table_style' => 'lines', 'head_bg' => '#f5f3ff', 'head_color' => '#5b21b6', 'row_bg' => '#ffffff', 'border_color' => '#e4def7', 'hover_bg' => '#f5f3ff', 'icon' => 'hanger', 'link_color' => '#5b21b6', 'effect' => 'slide' ),
			6 => array( 'table_style' => 'lines', 'head_bg' => '#111827', 'head_color' => '#fbbf24', 'row_color' => '#e5e7eb', 'border_color' => '#374151', 'hover_bg' => '#1f2937', 'link_style' => 'button', 'button_bg' => '#111827', 'link_color' => '#fbbf24', 'link_hover' => '#ffffff', 'button_hover_bg' => '#111827', 'overlay_color' => '#000000', 'overlay_opacity' => 70, 'effect' => 'fade' ),
			7 => array( 'table_style' => 'lines', 'head_bg' => '#fdf0f4', 'head_color' => '#9d3c5b', 'border_color' => '#f6dbe4', 'hover_bg' => '#fff7fa', 'icon' => 'shirt', 'link_style' => 'button', 'button_bg' => '#fdf0f4', 'link_color' => '#9d3c5b', 'link_hover' => '#ffffff', 'button_hover_bg' => '#9d3c5b', 'effect' => 'zoom' ),
			8 => array( 'table_style' => 'striped', 'head_bg' => '#2f5d50', 'head_color' => '#ffffff', 'stripe_bg' => '#eef6f2', 'hover_bg' => '#d9ece3', 'border_color' => '#c3ddd2', 'link_color' => '#2f5d50', 'effect' => 'slide-down' ),
			9 => array( 'table_style' => 'lines', 'head_bg' => '#1f2937', 'head_color' => '#ffffff', 'border_color' => '#d8dce3', 'row_bg' => '#ffffff', 'hover_bg' => '#eef2ff', 'icon' => 'shirt', 'effect' => 'zoom' ),
			10 => array( 'table_style' => 'lines', 'head_bg' => '#0e7490', 'head_color' => '#ffffff', 'stripe_bg' => '#ecfeff', 'border_color' => '#cffafe', 'hover_bg' => '#a5f3fc', 'link_color' => '#0e7490', 'effect' => 'fade' ),
			11 => array( 'table_style' => 'lines', 'head_bg' => '#fffdf3', 'head_color' => '#1e3a8a', 'border_color' => '#b9d3ee', 'hover_bg' => '#fff3b8', 'link_color' => '#1e3a8a', 'effect' => 'slide-down' ),
			12 => array( 'table_style' => 'lines', 'head_bg' => '#ffedd5', 'head_color' => '#9a3412', 'row_bg' => '#f6f6f7', 'border_color' => '#ffffff', 'hover_bg' => '#fed7aa', 'link_style' => 'button', 'button_bg' => '#9a3412', 'link_color' => '#ffffff', 'link_hover' => '#ffffff', 'button_hover_bg' => '#7c2d12', 'effect' => 'zoom' ),
			13 => array( 'table_style' => 'lines', 'head_bg' => '#ffffff', 'head_color' => '#111111', 'border_color' => '#d4d4d4', 'hover_bg' => '#f4f4f4', 'font_size' => 14, 'link_icon' => false, 'effect' => 'fade' ),
			14 => array( 'table_style' => 'lines', 'head_bg' => '#ffffff', 'head_color' => '#646c7c', 'row_color' => '#14213d', 'border_color' => '#edeff3', 'hover_bg' => '#fff4e0', 'link_style' => 'button', 'button_bg' => '#14213d', 'link_color' => '#ffffff', 'link_hover' => '#14213d', 'button_hover_bg' => '#fca311', 'effect' => 'slide' ),
			15 => array( 'table_style' => 'lines', 'head_bg' => '#facc15', 'head_color' => '#1c1917', 'border_color' => '#e7e5e4', 'hover_bg' => '#fef9c3', 'icon' => 'tape', 'link_style' => 'button', 'button_bg' => '#facc15', 'link_color' => '#1c1917', 'link_hover' => '#1c1917', 'button_hover_bg' => '#eab308', 'effect' => 'slide-down' ),
		);
		/**
		 * Starting values of the Size Chart templates. ShopGlut Pro adds those of templates 16-35.
		 *
		 * @param array $starts number => option => value.
		 */
		return (array) apply_filters( 'shopglut_size_chart_template_starts', $free );
	}

	/**
	 * Number of a template.
	 *
	 * @param string $template Template ID.
	 * @return int
	 */
	public static function number( $template ) {
		return absint( substr( (string) $template, 8 ) );
	}

	/** Whether a template can be drawn here: the Pro ones need ShopGlut Pro. */
	public static function available( $template ) {
		$n = self::number( $template );
		return isset( self::names()[ $n ] ) && ( $n <= self::FREE || ( shopglut_is_pro() && isset( self::starts()[ $n ] ) ) );
	}

	/**
	 * Name of an option in a layout: "display" holds the display rules of every layout there.
	 *
	 * @param string $key Option.
	 * @return string
	 */
	private static function stored( $key ) {
		return 'display' === $key ? 'chart_display' : $key;
	}

	/** Whether a template decides an option. */
	private static function is_look( $key ) {
		return in_array( $key, self::LOOK, true ) || preg_match( '/^pro_(popup|tab|title_color|close_color|icon)/', $key );
	}

	/** Template options of the free module and add-ons (ShopGlut Pro adds its own with this filter). */
	private function sections() {
		$this->designing = true;
		$sections        = (array) apply_filters( 'shopglut_size-chart_settings_sections', $this->module->design_sections(), $this->module );
		$this->designing = false;
		return $sections;
	}

	/**
	 * Add-ons add all their options in one place: keep those of the store in the Settings, the others in Customize.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public function divide( $sections ) {
		$out = array();
		foreach ( (array) $sections as $section ) {
			$fields = array();
			foreach ( (array) ( $section['fields'] ?? array() ) as $field ) {
				if ( empty( $field['id'] ) || in_array( $field['id'], self::STORE, true ) !== $this->designing ) {
					$fields[] = $field;
				}
			}
			if ( $fields ) {
				$section['fields'] = $fields;
				$out[]             = $section;
			}
		}
		return $out;
	}

	/** Names of every option, of the templates and of the store. */
	public function option_names() {
		return array_merge( array_keys( $this->defaults() ), self::STORE );
	}

	/**
	 * Starting values of a template, by option name.
	 *
	 * @param string $template Template ID.
	 * @return array
	 */
	public function defaults( $template = 'template1' ) {
		if ( null === $this->defaults ) {
			$this->defaults = array();
			foreach ( $this->sections() as $section ) {
				foreach ( (array) ( $section['fields'] ?? array() ) as $field ) {
					if ( ! empty( $field['id'] ) ) {
						$this->defaults[ $field['id'] ] = $field['default'] ?? '';
					}
				}
			}
		}
		return array_merge( $this->defaults, self::starts()[ self::number( $template ) ] ?? array() );
	}

	/**
	 * Sections of the Customize screen: the list of size charts, then every option, starting from the template's values.
	 *
	 * @param string $template Template ID.
	 * @return array
	 */
	public function editor( $template ) {
		$start    = $this->defaults( $template );
		$sections = $this->sections();
		foreach ( $sections as $s => $section ) {
			foreach ( (array) ( $section['fields'] ?? array() ) as $f => $field ) {
				if ( ! empty( $field['id'] ) ) {
					$field['default']               = $start[ $field['id'] ];
					$field['id']                    = self::stored( $field['id'] );
					$sections[ $s ]['fields'][ $f ] = $field;
				}
			}
		}
		array_unshift( $sections, ShopGlut_Size_Chart_List::section() );
		return $sections;
	}

	/**
	 * Options of a layout by the names the module reads.
	 *
	 * @param array $layout Layout.
	 * @return array
	 */
	private function read( $layout ) {
		$saved = (array) $layout['settings'];
		unset( $saved['display'], $saved['modules'], $saved[ ShopGlut_Size_Chart_List::FIELD ], $saved[ ShopGlut_Size_Chart_List::LOADED ] );
		$saved = array_diff_key( $saved, array_flip( self::STORE ) );
		if ( array_key_exists( 'chart_display', $saved ) ) {
			$saved['display'] = $saved['chart_display'];
			unset( $saved['chart_display'] );
		}
		return array_merge( $this->defaults( $layout['template'] ), $saved );
	}

	/** The layout a shop manager is looking at (?shopglut_preview=ID), with the unsaved changes of the live demo. */
	private function preview_layout() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only, and only for people who may edit it.
		$id     = isset( $_GET['shopglut_preview'] ) ? absint( $_GET['shopglut_preview'] ) : 0;
		$layout = $id ? ShopGlut_Layouts::get( $id ) : null;
		if ( ! $layout || $this->module->id() !== $layout['module'] || ! current_user_can( ShopGlut_Admin::cap( 'module:' . $layout['module'] ) ) ) {
			return null;
		}
		return class_exists( 'ShopGlut_Design_Live' ) ? ShopGlut_Design_Live::with_draft( $layout ) : $layout;
	}

	/** The unsaved charts of the live demo, or null. */
	public function draft_charts() {
		$layout = class_exists( 'ShopGlut_Design_Live' ) && ShopGlut_Design_Live::is_frame() ? $this->preview_layout() : null;
		return $layout && isset( $layout['settings'][ ShopGlut_Size_Chart_List::FIELD ] ) ? array_values( (array) $layout['settings'][ ShopGlut_Size_Chart_List::FIELD ] ) : null;
	}

	/** Template and options used now: array( template, values, previewed ). */
	private function current() {
		if ( null === $this->current && ! $this->busy ) {
			$this->busy = true;
			$preview    = $this->preview_layout();
			$layout     = $preview ? $preview : ShopGlut_Layouts::resolve( $this->module->id() );
			$this->current = $layout
				? array( $layout['template'], $this->read( $layout ), (bool) $preview )
				// No template: the plain look, in the place and with the texts of the last one.
				: array( 'template1', array_merge( $this->defaults(), (array) get_option( self::LAST, array() ) ), false );
			$this->busy = false;
		}
		return null === $this->current ? array( 'template1', $this->defaults(), false ) : $this->current;
	}

	/** Template used now. */
	public function template() {
		return $this->current()[0];
	}

	/** Every option as saved in the template used now. */
	public function values() {
		return $this->current()[1];
	}

	/** Whether a shop manager is previewing a template. */
	public function previewing() {
		return $this->current()[2];
	}

	/** Read the options again next time. */
	public function forget() {
		$this->current = null;
	}

	/**
	 * An option of the module comes from the template in use.
	 *
	 * @param mixed  $value  Value.
	 * @param string $module Module ID.
	 * @param string $key    Option.
	 * @return mixed
	 */
	public function setting( $value, $module, $key ) {
		if ( $this->module->id() !== $module ) {
			return $value;
		}
		$values = $this->values();
		return array_key_exists( $key, $values ) ? $values[ $key ] : $value;
	}

	/** Options besides the look, from a list of values. */
	private static function shared( $values ) {
		foreach ( array_keys( $values ) as $key ) {
			if ( self::is_look( $key ) ) {
				unset( $values[ $key ] );
			}
		}
		return $values;
	}

	/** Options as a layout stores them. */
	private static function to_store( $values ) {
		if ( array_key_exists( 'display', $values ) ) {
			$values['chart_display'] = $values['display'];
			unset( $values['display'] );
		}
		return $values;
	}

	/**
	 * A template as it comes: what Reset goes back to.
	 *
	 * @param array           $settings Settings.
	 * @param ShopGlut_Module $module   Module.
	 * @param string          $template Template ID.
	 * @return array
	 */
	public function new_settings( $settings, $module, $template ) {
		return $this->module->id() === $module->id() ? self::to_store( $this->defaults( $template ) ) : $settings;
	}

	/**
	 * A template opened in Customize for the first time takes over the place, texts and other options the store
	 * uses now, so that applying it changes the look only.
	 *
	 * @param int    $id     Layout ID.
	 * @param string $module Module ID.
	 */
	public function created( $id, $module ) {
		if ( $this->module->id() !== $module ) {
			return;
		}
		$layout = ShopGlut_Layouts::get( $id );
		$fresh  = self::to_store( $this->defaults( $layout['template'] ) );
		// An imported layout has options of its own.
		if ( 'draft' === $layout['status'] && $layout['settings'] == $fresh ) { // phpcs:ignore Universal.Operators.StrictComparisons -- The order of the keys does not matter.
			ShopGlut_Layouts::update( $id, array( 'settings' => array_merge( $fresh, self::to_store( self::shared( $this->values() ) ) ) ) );
		}
		$this->forget();
	}

	/**
	 * A layout was saved, switched on or off: remember what a store without a template goes on using.
	 *
	 * @param int $id Layout ID.
	 */
	public function changed( $id ) {
		$layout = ShopGlut_Layouts::get( $id );
		if ( ! $layout || $this->module->id() !== $layout['module'] ) {
			return;
		}
		$this->forget();
		if ( 'active' === $layout['status'] ) {
			update_option( self::LAST, self::shared( $this->read( $layout ) ), false );
		}
		// The matches and tables kept for some hours were made with the old options.
		ShopGlut_Module_Size_Chart::flush_cache();
	}

	/**
	 * Save options into the template in use; a store without one gets the first template.
	 *
	 * @param array $values Options by name; those left out stay as they are.
	 * @return int Layout ID, 0 when it could not be saved.
	 */
	public function save( $values ) {
		$store = array_intersect_key( $values, array_flip( self::STORE ) );
		if ( $store ) {
			$option = ShopGlut_Panels::module_option( $this->module->id() );
			update_option( $option, array_merge( (array) get_option( $option, array() ), $store ) );
			$values = array_diff_key( $values, $store );
		}
		$active = ShopGlut_Layouts::active( $this->module->id() );
		if ( $active ) {
			ShopGlut_Layouts::update( $active[0]['id'], array( 'settings' => array_merge( (array) $active[0]['settings'], self::to_store( $values ) ) ) );
			return (int) $active[0]['id'];
		}
		$id = (int) ShopGlut_Layouts::create(
			$this->module->id(),
			array(
				'name'     => self::names()[1][0],
				'template' => 'template1',
				'status'   => 'active',
				'settings' => self::to_store( array_merge( $this->defaults(), (array) get_option( self::LAST, array() ), $values ) ),
			)
		);
		if ( $id ) {
			$this->changed( $id );
		}
		return $id;
	}

	/**
	 * The look and place used to be in the Settings panel. Move what a store saved there (or imports from an older
	 * file) into the template in use, and give a store that has none its first template.
	 */
	public function upgrade() {
		$option = ShopGlut_Panels::module_option( $this->module->id() );
		$old    = get_option( $option );
		$store  = array_intersect_key( is_array( $old ) ? $old : array(), array_flip( self::STORE ) );
		$old    = array_diff_key( is_array( $old ) ? $old : array(), $store );
		// add_option() succeeds once, so two visits at the same time do not make two templates.
		$first = false === get_option( self::READY ) && add_option( self::READY, SHOPGLUT_VERSION );
		if ( ! $first && ! $old ) {
			return;
		}
		if ( $old ) {
			update_option( self::OLD, $old + $store, false );
		}
		if ( $this->save( $old ) ) {
			// What belongs to the store stays in the Settings.
			if ( $old && $store ) {
				update_option( $option, $store );
			} elseif ( $old ) {
				delete_option( $option );
			}
		} elseif ( $first ) {
			delete_option( self::READY );
		}
	}

	/**
	 * "Preview my design": a product page of the store drawn with the layout.
	 *
	 * @param string $url    Address.
	 * @param array  $layout Layout.
	 * @return string
	 */
	public function store_url( $url, $layout ) {
		if ( $this->module->id() !== $layout['module'] || ! function_exists( 'wc_get_products' ) ) {
			return $url;
		}
		$found = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'type' => array( 'variable', 'simple' ) ) );
		return $found ? add_query_arg( 'shopglut_preview', (int) $layout['id'], $found[0]->get_permalink() ) : self::page_url( $layout['template'], array( 'shopglut_preview' => (int) $layout['id'] ) );
	}

	/**
	 * Pages of the live demo beside the options: the sample with its popup open, then products of the store.
	 *
	 * @param array[] $pages  Pages: name, url.
	 * @param array   $layout Layout.
	 * @return array[]
	 */
	public function live_pages( $pages, $layout ) {
		if ( $this->module->id() !== $layout['module'] ) {
			return $pages;
		}
		$sample = array(
			'name' => __( 'Your charts, opened', 'shopglut' ),
			'url'  => self::page_url( $layout['template'], array( 'shopglut_preview' => (int) $layout['id'], 'sg_live' => 1 ) ),
		);
		return array_merge( array( $sample ), ShopGlut_Design_Live::products( $layout ) );
	}

	/**
	 * Address of the sample page of a template.
	 *
	 * @param string $template Template ID.
	 * @param array  $args     More query args.
	 * @return string
	 */
	public static function page_url( $template, $args = array() ) {
		return add_query_arg( array( 'action' => 'sgsc_template', 'template' => $template ) + $args, admin_url( 'admin-ajax.php' ) );
	}

	/** The sample page: a template as it comes, or the layout being previewed. */
	public function page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- draws a sample, changes nothing.
		$template = isset( $_GET['template'] ) ? shopglut_sanitize_template( sanitize_text_field( wp_unslash( $_GET['template'] ) ) ) : '';
		if ( ! current_user_can( ShopGlut_Admin::cap( 'module:' . $this->module->id() ) ) || ! self::available( $template ) ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'shopglut' ), 403 );
		}
		if ( ! $this->previewing() ) {
			$this->current = array( $template, $this->defaults( $template ), false );
		}
		$this->module->register_assets();
		/** Styles add-ons add to 'sg-size-chart' on the sample page of a template. */
		do_action( 'shopglut_size_chart_sample_styles' );
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html( self::names()[ self::number( $template ) ][0] ); ?></title>
<style>
body{margin:0;background:#f4f5f7;color:#1d2327;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
button{font:inherit}
.demo{display:flex;flex-wrap:wrap;gap:40px;max-width:1000px;margin:0 auto;padding:48px 24px}
.demo-photo{flex:1 1 320px;display:grid;place-items:center;min-height:380px;border-radius:12px;background:#e5e8ee;color:#9aa3b2}
.demo-info{flex:1 1 360px;min-width:0}
.demo-info h1{margin:0 0 6px;font-size:28px;line-height:1.25}
.demo-price{margin:0 0 20px;font-size:20px}
.demo-cart{display:inline-block;margin:0 0 24px;padding:12px 28px;border-radius:6px;background:#1d2327;color:#fff}
.demo-tab{display:inline-block;padding:10px 0;border-bottom:3px solid currentColor;margin-bottom:18px;font-weight:600}
.demo-wide{flex:1 1 100%;min-width:0}
</style>
		<?php wp_print_styles( 'sg-size-chart' ); ?>
</head>
<body>
<div class="demo">
	<div class="demo-photo" aria-hidden="true"><svg viewBox="0 0 24 24" width="180" height="180" fill="none" stroke="currentColor" stroke-width=".8"><path d="M8 4L3 7l2 4 2-1v10h10V10l2 1 2-4-5-3a4 4 0 0 1-8 0z"/></svg></div>
	<div class="demo-info">
		<h1><?php esc_html_e( 'Cotton T-shirt', 'shopglut' ); ?></h1>
		<p class="demo-price"><?php echo wp_kses_post( function_exists( 'wc_price' ) ? wc_price( 24 ) : '24.00' ); ?></p>
		<?php $tab = $this->module->sample(); ?>
		<span class="demo-cart"><?php esc_html_e( 'Add to cart', 'shopglut' ); ?></span>
	</div>
		<?php
		if ( $tab ) {
			echo '<div class="demo-wide"><span class="demo-tab">' . esc_html( (string) $this->values()['title'] ) . '</span>' . $tab . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_charts() escapes.
		}
		?>
</div>
		<?php wp_print_scripts( 'sg-size-chart' ); ?>
<script>
( function () {
	var open = document.querySelector( '[data-sgsc-open]' );
	if ( open ) { open.click(); }
}() );
</script>
</body>
</html>
		<?php
		exit;
	}
}
