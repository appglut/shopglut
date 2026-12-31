<?php
/**
 * Template kit: gives a module that draws a box or a window 15 free and 20 Pro templates, a Customize screen with all
 * its options, and a demo page.
 *
 * A template is a skin (colors, corners, border, shadow, heading font) with starting values for the module's own
 * options. Skin N is the same in every module, so a store can use matching templates. Template 1 has no skin: the
 * module looks as its options say.
 *
 * Options of a module are sorted by its templates.php file:
 * - "settings": they belong to the store and stay on the Settings tab;
 * - "look": they belong to a template, which stores only what was changed from how it came;
 * - the others are the same for every template: they are edited in the Customize screen, and stay in the module's option.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/trait-shopglut-kit-module.php';

/**
 * ShopGlut_Kit class.
 */
class ShopGlut_Kit {

	/** The last free template. */
	const FREE = 15;

	/** Address argument of the demo page: module:template. */
	const ARG = 'sg_kit_demo';

	/** Group of the skin's options in a layout. */
	const SKIN = 'kit_skin';

	/** Group of the look options in a layout. */
	const LOOK = 'kit_look';

	/** Groups with options that are the same for every template start with this. */
	const SHARED = 'kit_all_';

	/** @var ShopGlut_Kit[] Module ID => kit. */
	private static $kits = array();

	/** @var ShopGlut_Module */
	public $module;

	/** @var string Module ID. */
	private $id;

	/** @var array The module's templates.php. */
	private $config;

	/** @var array|null Every option of the module: id => field with its section. */
	private $fields = null;

	/** @var bool Collecting the options, so nothing is taken out of them. */
	private $collecting = false;

	/** @var bool Taking the look options out of the module's option. */
	private $upgrading = false;

	/** @var array|false|null Layout of a demo. */
	private $demo = null;

	/** @var array|null Values of the template in use. */
	private $values = null;

	/**
	 * Kit of a module. Its templates.php returns:
	 *   settings (option IDs), look (option IDs), colors (skin value, also radius => the module's own option, or a list),
	 *   variants (key => array( words, starting values )), map (template number => variant), plain (values the module
	 *   has without a skin, for the color fields), demo (callback that returns the HTML of the sample), focus (CSS
	 *   selector), pages (product | shop | ''), lead (first words of the notice on the Settings tab).
	 *
	 * @param ShopGlut_Module $module Module.
	 * @return ShopGlut_Kit
	 */
	public static function of( $module ) {
		if ( ! isset( self::$kits[ $module->id() ] ) ) {
			self::$kits[ $module->id() ] = new self( $module );
		}
		return self::$kits[ $module->id() ];
	}

	/** Kit of a module by ID, or null. */
	public static function get( $id ) {
		return self::$kits[ $id ] ?? null;
	}

	private function __construct( $module ) {
		$this->module = $module;
		$this->id     = $module->id();
		$this->config = (array) require $module->dir . 'templates.php';
		add_filter( 'shopglut_' . $this->id . '_settings_sections', array( $this, 'store_sections' ), 9999 );
	}

	/** Hooks of an enabled module. Call it first in the module's boot(). */
	public function boot() {
		// Before a page design changes a setting for its own page (priority 10).
		add_filter( 'shopglut_module_setting', array( $this, 'setting' ), 5, 3 );
		add_filter( 'shopglut_module_options', array( $this, 'all_settings' ), 5, 2 );
		add_filter( 'shopglut_layout_read', array( $this, 'read' ), 10, 2 );
		add_filter( 'shopglut_layout_write', array( $this, 'write' ), 10, 2 );
		add_filter( 'pre_update_option_' . $this->option(), array( $this, 'keep' ), 10, 2 );
		add_filter( 'shopglut_live_editor_pages', array( $this, 'live_pages' ), 10, 2 );
		add_filter( 'shopglut_live_editor_focus', array( $this, 'live_focus' ), 10, 2 );
		add_action( 'init', array( $this, 'upgrade' ), 30 );
		add_action( 'template_redirect', array( $this, 'page' ), -10 );
	}

	private function option() {
		return ShopGlut_Panels::module_option( $this->id );
	}

	/* ---------------- Templates ---------------- */

	/** Name and words of the 35 skins. */
	public static function names() {
		return array(
			1  => array( __( 'Classic', 'shopglut' ), __( 'follows your theme', 'shopglut' ) ),
			2  => array( __( 'Clean white', 'shopglut' ), __( 'white with a thin border', 'shopglut' ) ),
			3  => array( __( 'Soft gray', 'shopglut' ), __( 'a quiet gray surface without borders', 'shopglut' ) ),
			4  => array( __( 'Night', 'shopglut' ), __( 'dark with light text', 'shopglut' ) ),
			5  => array( __( 'Ink line', 'shopglut' ), __( 'black outline and square corners', 'shopglut' ) ),
			6  => array( __( 'Ocean', 'shopglut' ), __( 'pale blue with a blue accent', 'shopglut' ) ),
			7  => array( __( 'Forest', 'shopglut' ), __( 'pale green with a deep green accent', 'shopglut' ) ),
			8  => array( __( 'Sunset', 'shopglut' ), __( 'warm cream with an orange accent', 'shopglut' ) ),
			9  => array( __( 'Berry', 'shopglut' ), __( 'soft pink with a berry accent', 'shopglut' ) ),
			10 => array( __( 'Raised card', 'shopglut' ), __( 'white with a soft shadow', 'shopglut' ) ),
			11 => array( __( 'Coupon', 'shopglut' ), __( 'dashed border on pale yellow', 'shopglut' ) ),
			12 => array( __( 'Side stripe', 'shopglut' ), __( 'a colored stripe along the side', 'shopglut' ) ),
			13 => array( __( 'Bookshop', 'shopglut' ), __( 'cream paper and serif headings', 'shopglut' ) ),
			14 => array( __( 'Rounded', 'shopglut' ), __( 'large round corners and a violet accent', 'shopglut' ) ),
			15 => array( __( 'Top bar', 'shopglut' ), __( 'a thick colored line on top', 'shopglut' ) ),
			16 => array( __( 'Glass', 'shopglut' ), __( 'frosted see-through surface', 'shopglut' ) ),
			17 => array( __( 'Aurora', 'shopglut' ), __( 'soft color gradient', 'shopglut' ) ),
			18 => array( __( 'Midnight gold', 'shopglut' ), __( 'near black with gold lines', 'shopglut' ) ),
			19 => array( __( 'Neon', 'shopglut' ), __( 'dark with a glowing edge', 'shopglut' ) ),
			20 => array( __( 'Bold block', 'shopglut' ), __( 'thick outline and a hard shadow', 'shopglut' ) ),
			21 => array( __( 'Terracotta', 'shopglut' ), __( 'clay tones and serif headings', 'shopglut' ) ),
			22 => array( __( 'Mint', 'shopglut' ), __( 'fresh mint with round corners', 'shopglut' ) ),
			23 => array( __( 'Double frame', 'shopglut' ), __( 'a double line all around', 'shopglut' ) ),
			24 => array( __( 'Lavender', 'shopglut' ), __( 'lavender with soft shadow', 'shopglut' ) ),
			25 => array( __( 'Blueprint', 'shopglut' ), __( 'blue grid paper', 'shopglut' ) ),
			26 => array( __( 'Gradient edge', 'shopglut' ), __( 'white with a gradient border', 'shopglut' ) ),
			27 => array( __( 'Notebook', 'shopglut' ), __( 'ruled paper with a red margin', 'shopglut' ) ),
			28 => array( __( 'Slate', 'shopglut' ), __( 'blue gray with a bright accent', 'shopglut' ) ),
			29 => array( __( 'Folded corner', 'shopglut' ), __( 'a sheet with a folded corner', 'shopglut' ) ),
			30 => array( __( 'Candy', 'shopglut' ), __( 'pink and violet with round corners', 'shopglut' ) ),
			31 => array( __( 'Coffee', 'shopglut' ), __( 'dark brown with cream text', 'shopglut' ) ),
			32 => array( __( 'Receipt', 'shopglut' ), __( 'typewriter text and a torn edge', 'shopglut' ) ),
			33 => array( __( 'Sky fade', 'shopglut' ), __( 'light blue that fades to white', 'shopglut' ) ),
			34 => array( __( 'Emerald night', 'shopglut' ), __( 'very dark green with a mint accent', 'shopglut' ) ),
			35 => array( __( 'Signature', 'shopglut' ), __( 'solid accent color with white text', 'shopglut' ) ),
		);
	}

	/**
	 * Values of the skins: bg, ink, accent, on (text on the accent), line, soft (inner surfaces), radius, border (px),
	 * style, shadow, font; deco is a CSS class with extra decoration.
	 *
	 * @return array
	 */
	public static function skins() {
		static $skins = null;
		if ( null === $skins ) {
			$make = static function ( $bg, $ink, $accent, $on, $line, $soft, $radius, $border, $style = 'solid', $shadow = '', $font = '', $deco = '' ) {
				return compact( 'bg', 'ink', 'accent', 'on', 'line', 'soft', 'radius', 'border', 'style', 'shadow', 'font', 'deco' );
			};
			$list = array(
				2  => $make( '#ffffff', '#1f2328', '#2563eb', '#ffffff', '#dfe3e8', '#f5f7f9', 8, 1 ),
				3  => $make( '#f1f3f5', '#23272d', '#3b4350', '#ffffff', '#d9dde2', '#ffffff', 12, 0 ),
				4  => $make( '#181b22', '#eceef3', '#7aa2ff', '#0f1320', '#343a48', '#232733', 12, 0 ),
				5  => $make( '#ffffff', '#111111', '#111111', '#ffffff', '#111111', '#f3f3f3', 0, 2 ),
				6  => $make( '#eef6fd', '#12324a', '#0b6fb8', '#ffffff', '#c3ddf1', '#ffffff', 10, 1 ),
				7  => $make( '#eff6ef', '#1c3324', '#1f6b3a', '#ffffff', '#c8dfca', '#ffffff', 10, 1 ),
				8  => $make( '#fff6ea', '#432818', '#c2500a', '#ffffff', '#f3d5b0', '#ffffff', 12, 1 ),
				9  => $make( '#fdf1f6', '#46142b', '#a81c5b', '#ffffff', '#f0c9da', '#ffffff', 12, 1 ),
				10 => $make( '#ffffff', '#1f2328', '#0f766e', '#ffffff', '#e8eaed', '#f4f7f7', 12, 0, 'solid', 'soft' ),
				11 => $make( '#fffbe6', '#3d3207', '#8a5a00', '#ffffff', '#c99a1a', '#fff3c0', 6, 2, 'dashed' ),
				12 => $make( '#f8f9fb', '#1f2328', '#4f46e5', '#ffffff', '#e1e4ea', '#ffffff', 0, 0, 'solid', '', '', 'stripe' ),
				13 => $make( '#fbf6ec', '#33291c', '#7a4b1e', '#ffffff', '#dfd1b8', '#f3ead9', 2, 1, 'solid', '', 'serif' ),
				14 => $make( '#f6f3fe', '#2a2145', '#6d3fd1', '#ffffff', '#dcd1f7', '#ffffff', 26, 1 ),
				15 => $make( '#ffffff', '#1f2328', '#c0262d', '#ffffff', '#e2e5e9', '#f7f7f8', 4, 1, 'solid', '', '', 'topbar' ),
			);
			/**
			 * Values of the template skins. ShopGlut Pro adds 16-35.
			 *
			 * @param array $list Number => values.
			 */
			$skins = (array) apply_filters( 'shopglut_kit_skins', $list );
		}
		return $skins;
	}

	/** Number of a layout's template. */
	private static function number( $layout ) {
		return (int) preg_replace( '/\D/', '', (string) ( $layout['template'] ?? '' ) );
	}

	/** Templates of the module. */
	public function templates() {
		$out = array();
		foreach ( self::names() as $n => $name ) {
			$pro     = $n > self::FREE;
			$variant = $this->config['variants'][ $this->config['map'][ $n ] ?? '' ] ?? array( '', array() );
			$out[ 'template' . $n ] = array(
				'title'       => $name[0],
				/* translators: 1: layout of the template, 2: its colors */
				'description' => $variant[0] ? sprintf( __( '%1$s, %2$s.', 'shopglut' ), $variant[0], $name[1] ) : ucfirst( $name[1] ) . '.',
				'image'       => $this->module->url . 'images/templates/template' . $n . '.webp?v=1',
				// Without ShopGlut Pro there are no values to draw a Pro template with: its picture is shown.
				'preview'     => ! $pro || shopglut_is_pro() ? $this->url( 'template' . $n ) : '',
				'pro'         => $pro,
			);
		}
		return $out;
	}

	/** Starting values of a template for the module's own options. */
	private function preset( $layout ) {
		$n    = self::number( $layout );
		$out  = (array) ( $this->config['variants'][ $this->config['map'][ $n ] ?? '' ][1] ?? array() );
		$out  = (array) ( $this->config['extra'][ $n ] ?? array() ) + $out; // What only this template has.
		$skin = self::skins()[ $n ] ?? array();
		foreach ( $this->config['colors'] ?? array() as $key => $option ) {
			foreach ( isset( $skin[ $key ] ) ? (array) $option : array() as $one ) {
				$out[ $one ] = $skin[ $key ];
			}
		}
		return $out;
	}

	/* ---------------- Options ---------------- */

	/** Every option of the module, with what ShopGlut Pro and others add: id => field; its section in 'kit'. */
	private function fields() {
		if ( null === $this->fields ) {
			$this->collecting = true;
			$sections         = apply_filters( 'shopglut_module_settings_sections', $this->module->settings_sections(), $this->module );
			$sections         = apply_filters( 'shopglut_' . $this->id . '_settings_sections', $sections, $this->module );
			$this->collecting = false;
			$this->fields     = array();
			foreach ( (array) $sections as $i => $section ) {
				foreach ( $section['fields'] ?? array() as $j => $field ) {
					$id                  = $field['id'] ?? 'kit_note_' . $i . '_' . $j;
					$field['kit']        = array( $i, (string) ( $section['title'] ?? '' ) );
					$this->fields[ $id ] = $field;
				}
			}
		}
		return $this->fields;
	}

	private function is_store( $id ) {
		if ( in_array( $id, $this->config['look'] ?? array(), true ) ) {
			return false;
		}
		foreach ( $this->config['settings'] ?? array() as $name ) {
			// "pro_*": every option that starts with pro_.
			if ( $name === $id || ( '*' === substr( $name, -1 ) && 0 === strpos( $id, substr( $name, 0, -1 ) ) ) ) {
				return true;
			}
		}
		return false;
	}

	private function is_look( $id ) {
		return in_array( $id, $this->config['look'] ?? array(), true );
	}

	/**
	 * The Settings tab: only the options of the store.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public function store_sections( $sections ) {
		if ( $this->collecting ) {
			return $sections;
		}
		$out    = array();
		$notice = array(
			'type'    => 'notice',
			'style'   => 'info',
			'content' => sprintf(
				/* translators: %s: link to the Templates tab. */
				__( 'Looks, places, texts and all other options are in %s: click Customize on a template.', 'shopglut' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-' . $this->id . '&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
			),
		);
		foreach ( (array) $sections as $section ) {
			$fields = array();
			foreach ( $section['fields'] ?? array() as $field ) {
				if ( isset( $field['id'] ) && $this->is_store( $field['id'] ) ) {
					$fields[] = $field;
				}
			}
			if ( $fields ) {
				$section['fields'] = $fields;
				$out[]             = $section;
			}
		}
		if ( $out ) {
			array_unshift( $out[0]['fields'], $notice );
		} else {
			$out[] = array( 'title' => __( 'General', 'shopglut' ), 'fields' => array( $notice ) );
		}
		return $out;
	}

	private static function group( $id, $title, $icon, $fields ) {
		return array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'fields' => array( array( 'id' => $id, 'type' => 'fieldset', 'fields' => $fields ) ) );
	}

	/** Options of the skin. Their names start with k_. */
	private function skin_fields( $n ) {
		$skin   = self::skins()[ $n ] ?? array();
		$colors = array(
			'bg'     => __( 'Background', 'shopglut' ),
			'ink'    => __( 'Text', 'shopglut' ),
			'accent' => __( 'Accent: buttons, prices and marks', 'shopglut' ),
			'on'     => __( 'Text on the accent color', 'shopglut' ),
			'line'   => __( 'Lines and border', 'shopglut' ),
			'soft'   => __( 'Inner surfaces', 'shopglut' ),
		);
		$out    = array();
		foreach ( $colors as $key => $label ) {
			// The module has an option of its own for it.
			if ( empty( $this->config['colors'][ $key ] ) ) {
				$out[] = array( 'id' => 'k_' . $key, 'type' => 'color', 'title' => $label, 'default' => $skin[ $key ] ?? '' );
			}
		}
		if ( empty( $this->config['colors']['radius'] ) ) {
			$out[] = array( 'id' => 'k_radius', 'type' => 'number', 'title' => __( 'Corner roundness', 'shopglut' ), 'unit' => 'px', 'min' => 0, 'max' => 60, 'default' => $skin['radius'] ?? '' );
		}
		$out[] = array( 'id' => 'k_border', 'type' => 'number', 'title' => __( 'Border width', 'shopglut' ), 'unit' => 'px', 'min' => 0, 'max' => 12, 'default' => $skin['border'] ?? '' );
		$out[] = array( 'id' => 'k_style', 'type' => 'select', 'title' => __( 'Border line', 'shopglut' ), 'options' => array( 'solid' => __( 'Solid', 'shopglut' ), 'dashed' => __( 'Dashed', 'shopglut' ), 'dotted' => __( 'Dotted', 'shopglut' ), 'double' => __( 'Double', 'shopglut' ) ), 'default' => $skin['style'] ?? 'solid' );
		$out[] = array( 'id' => 'k_shadow', 'type' => 'select', 'title' => __( 'Shadow', 'shopglut' ), 'options' => array( '' => __( 'None', 'shopglut' ), 'soft' => __( 'Soft', 'shopglut' ), 'deep' => __( 'Deep', 'shopglut' ), 'hard' => __( 'Hard edge', 'shopglut' ), 'glow' => __( 'Glow in the accent color', 'shopglut' ) ), 'default' => $skin['shadow'] ?? '' );
		$out[] = array( 'id' => 'k_font', 'type' => 'select', 'title' => __( 'Heading font', 'shopglut' ), 'options' => array( '' => __( 'As the theme', 'shopglut' ), 'serif' => __( 'Serif', 'shopglut' ), 'sans' => __( 'Sans serif', 'shopglut' ), 'mono' => __( 'Typewriter', 'shopglut' ) ), 'default' => $skin['font'] ?? '' );
		$out[] = array( 'id' => 'k_heading', 'type' => 'number', 'title' => __( 'Heading size (empty: as it comes)', 'shopglut' ), 'unit' => 'px', 'min' => 0, 'max' => 80, 'default' => '' );
		$out[] = array( 'id' => 'k_text', 'type' => 'number', 'title' => __( 'Text size (empty: as it comes)', 'shopglut' ), 'unit' => 'px', 'min' => 0, 'max' => 40, 'default' => '' );
		$out[] = array( 'id' => 'k_pad', 'type' => 'number', 'title' => __( 'Space inside (empty: as it comes)', 'shopglut' ), 'unit' => 'px', 'min' => 0, 'max' => 120, 'default' => '' );
		return $out;
	}

	/** An option for the Customize screen. */
	private function customize_field( $field, $ids ) {
		unset( $field['kit'] );
		// A condition on an option of another group cannot work there.
		if ( ! empty( $field['dependency'] ) ) {
			$conditions = is_array( $field['dependency'][0] ) ? $field['dependency'] : array( $field['dependency'] );
			foreach ( $conditions as $one ) {
				foreach ( explode( '|', (string) $one[0] ) as $on ) {
					if ( ! in_array( $on, $ids, true ) ) {
						unset( $field['dependency'] );
						break 2;
					}
				}
			}
		}
		return $field;
	}

	/** Sections of the Customize screen. The options of each are saved together, under the section's ID. */
	public function sections( $layout ) {
		$n      = self::number( $layout );
		$preset = $this->preset( $layout );
		$look   = array();
		$shared = array();
		foreach ( $this->fields() as $id => $field ) {
			if ( $this->is_store( $id ) ) {
				continue;
			}
			if ( $this->is_look( $id ) ) {
				if ( array_key_exists( $id, $preset ) ) {
					$field['default'] = $preset[ $id ];
				}
				$look[ $id ] = $field;
			} else {
				$shared[ $field['kit'][0] ][ $id ] = $field;
			}
		}
		$out   = array();
		$names = (array) ( $this->config['titles'] ?? array() );
		if ( $look ) {
			$out[] = self::group( self::LOOK, __( 'Layout and content', 'shopglut' ), 'dashicons-layout', $this->customize( $look ) );
		}
		$out[] = self::group( self::SKIN, __( 'Colors, shape and text sizes', 'shopglut' ), 'dashicons-admin-appearance', $this->skin_fields( $n ) );
		foreach ( $shared as $i => $fields ) {
			$title  = reset( $fields )['kit'][1];
			$title  = $names[ $title ] ?? $title;
			$fields = $this->customize( $fields );
			array_unshift( $fields, array( 'type' => 'notice', 'style' => 'info', 'content' => esc_html__( 'These are the same for every template: they stay when you use another one.', 'shopglut' ) ) );
			$out[] = self::group( self::SHARED . $i, $title, 'dashicons-admin-generic', $fields );
		}
		return $out;
	}

	private function customize( $fields ) {
		$out = array();
		foreach ( $fields as $field ) {
			$out[] = $this->customize_field( $field, array_keys( $fields ) );
		}
		return $out;
	}

	/* ---------------- The template in use ---------------- */

	/** The layout to draw: the one being previewed, else the one in use. */
	private function layout() {
		$demo = $this->demo();
		return $demo ? $demo : shopglut_get_active_layout( $this->id );
	}

	/** Values of the template: its own and the changed ones. */
	private function values() {
		if ( null === $this->values ) {
			$layout = $this->layout();
			$skin   = array();
			foreach ( $layout ? ( self::skins()[ self::number( $layout ) ] ?? array() ) : array() as $key => $value ) {
				$skin[ 'k_' . $key ] = $value;
			}
			$this->values = $layout ? array_merge( $skin, $this->preset( $layout ), (array) ( $layout['settings'][ self::LOOK ] ?? array() ), (array) ( $layout['settings'][ self::SKIN ] ?? array() ) ) : array();
			if ( $layout ) {
				$this->values['k_deco'] = $skin['k_deco'] ?? '';
			}
		}
		return $this->values;
	}

	/** Forget the template in use. For scripts that draw several. */
	public function reset( $layout = null ) {
		$this->values = null;
		$this->demo   = $layout;
	}

	/**
	 * A setting of the module.
	 *
	 * @param mixed  $value  Value.
	 * @param string $module Module ID.
	 * @param string $key    Setting.
	 * @return mixed
	 */
	public function setting( $value, $module, $key ) {
		if ( $this->id !== $module || $this->is_store( $key ) ) {
			return $value;
		}
		if ( $this->is_look( $key ) ) {
			$values = $this->values();
			return array_key_exists( $key, $values ) ? $values[ $key ] : $value;
		}
		$demo = $this->demo();
		foreach ( $demo ? (array) $demo['settings'] : array() as $group => $values ) {
			if ( 0 === strpos( $group, self::SHARED ) && is_array( $values ) && array_key_exists( $key, $values ) ) {
				return $values[ $key ];
			}
		}
		return $value;
	}

	/** The same for a module that reads its whole option at once. */
	public function all_settings( $options, $module ) {
		if ( $this->id !== $module ) {
			return $options;
		}
		$options = array_diff_key( (array) $options, array_flip( $this->config['look'] ?? array() ) );
		foreach ( $this->values() as $key => $value ) {
			if ( $this->is_look( $key ) ) {
				$options[ $key ] = $value;
			}
		}
		$demo = $this->demo();
		foreach ( $demo ? (array) $demo['settings'] : array() as $group => $values ) {
			if ( 0 === strpos( $group, self::SHARED ) && is_array( $values ) ) {
				$options = $values + $options;
			}
		}
		return $options;
	}

	/**
	 * CSS variables of the skin for a style attribute, not escaped. '' for a module without a skin.
	 *
	 * @return string
	 */
	public function style() {
		$v      = $this->values();
		$out    = '';
		$layout = $v ? $this->layout() : null;
		if ( ! $layout || ( empty( self::skins()[ self::number( $layout ) ] ) && empty( $layout['settings'][ self::SKIN ] ) ) ) {
			return '';
		}
		foreach ( $this->config['colors'] ?? array() as $key => $option ) {
			// The module's own color option, once it has a value.
			$v[ 'k_' . $key ] = $v[ ( (array) $option )[0] ] ?? '';
		}
		foreach ( array( 'bg', 'ink', 'accent', 'on', 'line', 'soft' ) as $key ) {
			$color = sanitize_hex_color( (string) ( $v[ 'k_' . $key ] ?? '' ) );
			$out  .= $color ? '--k-' . $key . ':' . $color . ';' : '';
		}
		foreach ( array( 'radius', 'border', 'heading', 'text', 'pad' ) as $key ) {
			if ( isset( $v[ 'k_' . $key ] ) && is_numeric( $v[ 'k_' . $key ] ) ) {
				$out .= '--k-' . $key . ':' . min( 120, absint( $v[ 'k_' . $key ] ) ) . 'px;';
			}
		}
		if ( isset( $v['k_style'] ) && in_array( $v['k_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$out .= '--k-style:' . $v['k_style'] . ';';
		}
		$shadows = array(
			'soft' => '0 10px 30px rgba(20,24,34,.12)',
			'deep' => '0 22px 54px rgba(20,24,34,.26)',
			'hard' => '6px 6px 0 var(--k-line,#111)',
			'glow' => '0 0 0 1px var(--k-accent),0 0 26px -4px var(--k-accent)',
		);
		$out    .= isset( $shadows[ $v['k_shadow'] ?? '' ] ) ? '--k-shadow:' . $shadows[ $v['k_shadow'] ] . ';' : '';
		$fonts   = array( 'serif' => 'Georgia,"Times New Roman",serif', 'sans' => 'system-ui,"Segoe UI",Roboto,Arial,sans-serif', 'mono' => 'ui-monospace,"Courier New",monospace' );
		$out    .= isset( $fonts[ $v['k_font'] ?? '' ] ) ? '--k-font:' . $fonts[ $v['k_font'] ] . ';' : '';
		return $out;
	}

	/** Classes of the box, and its CSS file. '' without a skin. */
	public function classes() {
		$style = $this->style();
		if ( ! $style ) {
			return '';
		}
		self::enqueue();
		$deco = (string) ( $this->values()['k_deco'] ?? '' );
		return 'sgk' . ( $deco ? ' sgk-' . sanitize_html_class( $deco ) : '' );
	}

	/**
	 * Class and style attributes of a box, escaped.
	 *
	 * @param string $class The module's own classes.
	 * @param string $style The module's own style.
	 * @return string
	 */
	public function attr( $class, $style = '' ) {
		$css = $this->style() . $style;
		return 'class="' . esc_attr( trim( $class . ' ' . $this->classes() ) ) . '"' . ( $css ? ' style="' . esc_attr( $css ) . '"' : '' );
	}

	/** Put a box with the skin around HTML; without a skin the HTML stays as it is. */
	public static function wrap( $module, $html, $class ) {
		$kit = self::get( $module );
		return '' !== $html && $kit && $kit->classes() ? '<div ' . $kit->attr( $class ) . '>' . $html . '</div>' : $html;
	}

	/** Attributes of a module's box; without its kit only the class. */
	public static function box( $module, $class, $style = '' ) {
		$kit = self::get( $module );
		return $kit ? $kit->attr( $class, $style ) : 'class="' . esc_attr( $class ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' );
	}

	/** The CSS of the skins. */
	public static function enqueue() {
		if ( ! wp_style_is( 'shopglut-kit' ) ) {
			wp_enqueue_style( 'shopglut-kit', SHOPGLUT_URL . 'includes/kit/kit.css', array(), filemtime( __DIR__ . '/kit.css' ) );
			do_action( 'shopglut_kit_assets' );
		}
	}

	/* ---------------- Saving ---------------- */

	/** Give the Customize screen the shared options with the template's own. */
	public function read( $settings, $layout ) {
		if ( $this->id !== ( $layout['module'] ?? '' ) ) {
			return $settings;
		}
		$settings = (array) $settings;
		$stored   = (array) get_option( $this->option(), array() );
		foreach ( $this->fields() as $id => $field ) {
			if ( ! $this->is_store( $id ) && ! $this->is_look( $id ) && array_key_exists( $id, $stored ) ) {
				$settings[ self::SHARED . $field['kit'][0] ][ $id ] = $stored[ $id ];
			}
		}
		return $settings;
	}

	private static function plain( $value ) {
		return is_bool( $value ) ? (string) (int) $value : ( is_scalar( $value ) ? strtolower( (string) $value ) : (string) wp_json_encode( $value ) );
	}

	/**
	 * Store the shared options in the module's option, and with the template only what differs from how it came.
	 *
	 * @param array $values Clean values.
	 * @param array $layout Layout row.
	 * @return array
	 */
	public function write( $values, $layout ) {
		if ( $this->id !== ( $layout['module'] ?? '' ) || ! is_array( $values ) ) {
			return $values;
		}
		$shared = array();
		$fields = $this->fields();
		foreach ( $values as $group => $list ) {
			if ( 0 !== strpos( $group, self::SHARED ) ) {
				continue;
			}
			foreach ( (array) $list as $id => $value ) {
				if ( isset( $fields[ $id ] ) && ! $this->is_store( $id ) && ! $this->is_look( $id ) ) {
					$shared[ $id ] = $value;
				}
			}
			unset( $values[ $group ] );
		}
		if ( $shared ) {
			update_option( $this->option(), $shared + (array) get_option( $this->option(), array() ) );
		}
		foreach ( $this->sections( $layout ) as $section ) {
			$group = $section['id'];
			if ( ! in_array( $group, array( self::LOOK, self::SKIN ), true ) || ! isset( $values[ $group ] ) || ! is_array( $values[ $group ] ) ) {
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
				if ( self::plain( $values[ $group ][ $id ] ) === self::plain( $field['default'] ?? '' ) ) {
					unset( $values[ $group ][ $id ] );
				}
			}
			if ( ! $values[ $group ] ) {
				unset( $values[ $group ] );
			}
		}
		return $values;
	}

	/** The Settings tab and the Customize screen each save their part of the option: what the other one has stays. */
	public function keep( $new, $old ) {
		return is_array( $new ) && is_array( $old ) && ! $this->upgrading && ! doing_action( 'init' ) ? $new + $old : $new;
	}

	/** Once: every store starts with Classic in use, with the look options it had before there were templates. */
	public function upgrade() {
		$ready = 'shopglut_kit_' . str_replace( '-', '_', $this->id );
		if ( get_option( $ready ) || ! add_option( $ready, SHOPGLUT_VERSION ) || ShopGlut_Layouts::count( $this->id ) ) {
			return;
		}
		$old    = get_option( $this->option(), array() );
		$old    = is_array( $old ) ? $old : array();
		$look   = array_intersect_key( $old, array_flip( $this->config['look'] ?? array() ) );
		$layout = array( 'module' => $this->id, 'template' => 'template1' );
		$made   = ShopGlut_Layouts::create(
			$this->id,
			array(
				'name'     => self::names()[1][0],
				'template' => 'template1',
				'status'   => 'active',
				'settings' => $this->write( $look ? array( self::LOOK => $look ) : array(), $layout ),
			)
		);
		if ( ! $made ) {
			delete_option( $ready );
		} elseif ( $look ) {
			$this->upgrading = true;
			update_option( $this->option(), array_diff_key( $old, $look ) );
			$this->upgrading = false;
		}
	}

	/* ---------------- Demo ---------------- */

	/** Address of a template's demo. */
	public function url( $template, $args = array() ) {
		return add_query_arg( array( self::ARG => $this->id . ':' . $template ) + $args, home_url( '/' ) );
	}

	/** Whether this page shows a demo of the module to a shop manager. */
	public function is_demo() {
		return (bool) $this->demo();
	}

	/** Whether it is a template as it comes, not one the store has. */
	public function is_sample() {
		$demo = $this->demo();
		return $demo && empty( $demo['id'] );
	}

	/** The layout a shop manager is looking at: the one in the editor with its unsaved options, or a template as it comes. */
	private function demo() {
		if ( null === $this->demo ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read only, and only for shop managers.
			$live = class_exists( 'ShopGlut_Design_Live' ) && ShopGlut_Design_Live::is_frame();
			$arg  = isset( $_GET[ self::ARG ] ) ? explode( ':', sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) ), 2 ) : array();
			$mine = 2 === count( $arg ) && $this->id === $arg[0] ? shopglut_sanitize_template( $arg[1] ) : '';
			// phpcs:enable
			if ( ( $live || $mine ) && ! did_action( 'plugins_loaded' ) ) {
				return null; // Too early to know the user.
			}
			$this->demo = false;
			if ( ( $live || $mine ) && current_user_can( ShopGlut_Admin::cap( 'module:' . $this->id ) ) ) {
				$row = $live ? ShopGlut_Layouts::get( absint( $_GET['shopglut_preview'] ) ) : null; // phpcs:ignore WordPress.Security -- is_frame() checked that it is set.
				if ( $row && $this->id === $row['module'] ) {
					$this->demo = ShopGlut_Design_Live::with_draft( $row );
				} elseif ( $mine && isset( self::names()[ self::number( array( 'template' => $mine ) ) ] ) ) {
					$this->demo = array( 'id' => 0, 'module' => $this->id, 'template' => $mine, 'settings' => array() );
				}
			}
		}
		return $this->demo ? $this->demo : null;
	}

	public function live_pages( $pages, $layout ) {
		if ( $this->id !== $layout['module'] ) {
			return $pages;
		}
		$args = array( 'shopglut_preview' => (int) $layout['id'], 'sg_live' => 1 );
		$out  = array( array( 'name' => __( 'Sample', 'shopglut' ), 'url' => $this->url( $layout['template'], $args ) ) );
		$at   = $this->config['pages'] ?? '';
		if ( 'product' === $at ) {
			foreach ( wc_get_products( array( 'limit' => 12, 'status' => 'publish', 'visibility' => 'catalog' ) ) as $product ) {
				$out[] = array( 'name' => $product->get_name(), 'url' => add_query_arg( $args, $product->get_permalink() ) );
			}
		} elseif ( 'shop' === $at && wc_get_page_permalink( 'shop', '' ) ) {
			$out[] = array( 'name' => __( 'Your shop page', 'shopglut' ), 'url' => add_query_arg( $args, wc_get_page_permalink( 'shop' ) ) );
		} elseif ( 0 === strpos( $at, 'content:' ) ) {
			// Pages with the module's shortcode.
			foreach ( get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'numberposts' => 5, 's' => substr( $at, 8 ), 'search_columns' => array( 'post_content' ) ) ) as $post ) {
				$out[] = array( 'name' => get_the_title( $post ), 'url' => add_query_arg( $args, get_permalink( $post ) ) );
			}
		} elseif ( 'home' === $at ) {
			$out[] = array( 'name' => __( 'Your home page', 'shopglut' ), 'url' => add_query_arg( $args, home_url( '/' ) ) );
		}
		return $out;
	}

	public function live_focus( $focus, $layout ) {
		return $this->id === $layout['module'] ? (string) ( $this->config['focus'] ?? '' ) : $focus;
	}

	/** A page of a shop behind a sample that lies over the page. */
	public static function backdrop() {
		$out = '<div aria-hidden="true" style="opacity:.55"><div style="display:flex;gap:18px;margin:0 0 26px">' . str_repeat( '<i style="width:70px;height:10px;border-radius:9px;background:currentColor;opacity:.25"></i>', 5 ) . '</div><div style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px">';
		foreach ( array( 1, 2, 3, 4, 3, 4, 1, 2 ) as $n ) {
			$out .= '<div><img src="' . esc_url( self::sample_image( $n ) ) . '" alt="" style="width:100%;height:auto;display:block;border-radius:8px"><p style="margin:8px 0 0;font-size:14px">' . esc_html( self::sample_list()[ $n ][0] ) . '</p></div>';
		}
		return $out . '</div></div>';
	}

	/** Name, price and old price of the sample products. */
	public static function sample_list() {
		return array(
			1 => array( __( 'Table lamp', 'shopglut' ), '64', '49' ),
			2 => array( __( 'Stoneware mug', 'shopglut' ), '18', '' ),
			3 => array( __( 'Wall clock', 'shopglut' ), '39', '' ),
			4 => array( __( 'Ribbed vase', 'shopglut' ), '27', '' ),
		);
	}

	/** Picture of a sample product. */
	public static function sample_image( $n ) {
		return SHOPGLUT_URL . 'includes/kit/images/sample-' . absint( $n ) . '.svg';
	}

	/**
	 * A sample product, number 1-4, for the demo only. It is not saved.
	 *
	 * @param int $n Number.
	 * @return WC_Product
	 */
	public static function sample( $n ) {
		static $filter = false;
		if ( ! $filter ) {
			$filter = true;
			add_filter(
				'woocommerce_product_get_image',
				static function ( $html, $product ) {
					$n = $product->get_id() - 2000000000;
					return $n > 0 && $n < 5 ? '<img src="' . esc_url( self::sample_image( $n ) ) . '" alt="" width="300" height="300">' : $html;
				},
				99,
				2
			);
		}
		$one = self::sample_list()[ $n ];
		$p   = new WC_Product_Simple();
		$p->set_id( 2000000000 + $n );
		$p->set_status( 'publish' );
		$p->set_name( $one[0] );
		$p->set_regular_price( $one[1] );
		$p->set_sale_price( $one[2] );
		$p->set_price( $one[2] ? $one[2] : $one[1] );
		$p->set_sku( 'SAMPLE-' . $n );
		$p->set_short_description( __( 'A sample product. Your own products take its place.', 'shopglut' ) );
		$p->set_average_rating( 4.5 );
		$p->set_rating_counts( array( 5 => 7, 4 => 4, 3 => 1 ) );
		$p->set_review_count( 12 );
		return $p;
	}

	/** The demo page. */
	public function page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		$arg = isset( $_GET[ self::ARG ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) ) : '';
		if ( 0 !== strpos( $arg, $this->id . ':' ) || ! empty( $_GET['wc-ajax'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( ! $this->demo() ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'shopglut' ), 403 );
		}
		nocache_headers();
		status_header( 200 );
		add_filter( 'show_admin_bar', '__return_false', 999 );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		$before = array();
		add_action(
			'wp_enqueue_scripts',
			static function () use ( &$before ) {
				$before = wp_scripts()->queue;
			},
			9999
		);
		ob_start();
		wp_head();
		$head = ob_get_clean();
		$body = (string) call_user_func( $this->config['demo'], $this->module, $this );
		if ( ! empty( $this->config['whole_page'] ) ) {
			echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the module's own page.
			ShopGlut_Design_Live::guard();
			exit;
		}
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php echo $head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_head() output. ?>
<style>body.sgk-demo{margin:0;padding:0}.sgk-demo-area{box-sizing:border-box;max-width:<?php echo absint( $this->config['width'] ?? 760 ); ?>px;margin:0 auto;padding:36px 24px}</style>
</head>
<body <?php body_class( 'sgk-demo woocommerce' ); ?>>
<div class="sgk-demo-area"><?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the module's own escaped output. ?></div>
		<?php
		ShopGlut_Design_Live::guard();
		// Not wp_footer(): popups, carts and other extras of the shop do not belong here. Only what the sample needs.
		wp_styles()->do_items( array_diff( wp_styles()->queue, wp_styles()->done ) );
		wp_scripts()->do_items( array_values( array_diff( wp_scripts()->queue, $before ) ) );
		?>
</body>
</html>
		<?php
		exit;
	}
}
