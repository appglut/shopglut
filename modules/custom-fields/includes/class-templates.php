<?php
/**
 * Custom Fields templates: how groups of fields look on the site. A template is a set of starting values for the options
 * of the Customize screen, and a few lines of CSS. A saved template (a layout) stores only what was changed from them.
 * The field groups themselves belong to the store: every template shows the same ones (see class-builder.php).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_Templates class.
 */
class ShopGlut_Field_Templates {

	const MODULE = 'custom-fields';

	/** The last free template. */
	const FREE = 15;

	/** Sections of the Customize screen that hold values, and the options in each. */
	const GROUPS = array(
		'cf_layout' => array( 'look', 'columns', 'heading_tag', 'label_width', 'label_case', 'colon', 'show_icons', 'page_design_style' ),
		'cf_colors' => array( 'accent', 'accent_text', 'label_color', 'value_color', 'title_color', 'line', 'stripe', 'panel_bg', 'panel_border' ),
		'cf_sizes'  => array( 'size', 'title_size', 'gap', 'panel_pad', 'radius' ),
		'cf_cards'  => array( 'card_look', 'card_size' ),
		'cf_css'    => array( 'css' ),
	);

	/** Every label, whatever the look. */
	const LABELS = array( '.sgcf-table th', '.sgcf-list>li>span>strong', '.sgcf-badge-l', '.sgcf-line>strong', '.sgcf-icards>li>strong', '.sgcf-cols dt', '.sgcf-figures>li>span' );

	/** Hooks. */
	public static function init() {
		// Before a page design changes a setting for its own page (priority 10).
		add_filter( 'shopglut_module_setting', array( __CLASS__, 'setting' ), 5, 3 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 20, 2 );
		add_filter( 'shopglut_live_editor_pages', array( __CLASS__, 'pages' ), 10, 2 );
		add_filter( 'shopglut_live_editor_focus', array( __CLASS__, 'focus' ), 10, 2 );
		add_action( 'wp_footer', array( __CLASS__, 'open_tab' ), 99 );
	}

	/**
	 * All templates: number => array( name, line, starting values, CSS ). 1-15 are free, 16-35 Pro.
	 *
	 * In the CSS {g} is a group on a page, {acc} the accent color and {on} the text on it. Shop cards have no room for
	 * a template's frame: they use the "Shop cards" options.
	 *
	 * @return array
	 */
	public static function defs() {
		$list = array(
			1  => array( __( 'Spec table', 'shopglut' ), __( 'Labels on the left, values on the right, a thin line under each row.', 'shopglut' ), array(), '' ),
			2  => array(
				__( 'Striped table', 'shopglut' ),
				__( 'Every second row on a soft tint, without lines.', 'shopglut' ),
				array( 'gap' => 20 ),
				'{g}{--sgcf-stripe:color-mix(in srgb,currentColor 7%,transparent)}{g} .sgcf-table th,{g} .sgcf-table td{border-bottom:0;padding-inline:.9em}',
			),
			3  => array(
				__( 'Bordered table', 'shopglut' ),
				__( 'A line around every cell and tinted labels, like a data sheet.', 'shopglut' ),
				array( 'gap' => 18 ),
				'{g} .sgcf-table th,{g} .sgcf-table td,{g} .sgcf-table tr:last-child>*{border:1px solid var(--sgcf-line);padding-inline:.9em}{g} .sgcf-table th{background:color-mix(in srgb,currentColor 6%,transparent)}',
			),
			4  => array(
				__( 'Dotted lines', 'shopglut' ),
				__( 'Dots lead from each label to its value, as on a menu.', 'shopglut' ),
				array( 'look' => 'plain', 'colon' => 0, 'gap' => 10 ),
				'{g} .sgcf-line{display:flex;align-items:baseline;gap:.5em}{g} .sgcf-line::before{content:"";order:1;flex:1;min-width:1.5em;border-bottom:2px dotted var(--sgcf-line)}{g} .sgcf-line>div{order:2;max-width:65%;text-align:end}',
			),
			5  => array( __( 'Icon list', 'shopglut' ), __( 'One field per line with its own icon.', 'shopglut' ), array( 'look' => 'list' ), '' ),
			6  => array(
				__( 'Check list', 'shopglut' ),
				__( 'A round check mark in your accent color before every field.', 'shopglut' ),
				array( 'look' => 'list', 'show_icons' => 0 ),
				'{g} .sgcf-list>li::before{content:"\2713";flex:none;display:grid;place-items:center;width:1.7em;height:1.7em;border-radius:50%;background:{acc};color:{on};font-size:.8em;line-height:1;font-weight:700}',
			),
			7  => array( __( 'Badge row', 'shopglut' ), __( 'Small outlined badges side by side.', 'shopglut' ), array( 'look' => 'badges' ), '' ),
			8  => array(
				__( 'Filled badges', 'shopglut' ),
				__( 'Badges filled with your accent color.', 'shopglut' ),
				array( 'look' => 'badges', 'radius' => 6 ),
				'{g} .sgcf-badges>li{background:{acc};border-color:transparent;color:{on};font-weight:600}{g} .sgcf-badges .sgcf-badge-l{opacity:1;font-weight:400}{g} .sgcf-badges a,{g} .sgcf-badges .sgcf-icon{color:inherit}',
			),
			9  => array( __( 'Plain text', 'shopglut' ), __( 'Label and value as simple lines of text.', 'shopglut' ), array( 'look' => 'plain' ), '' ),
			10 => array(
				__( 'White card', 'shopglut' ),
				__( 'The table in a white card with a soft shadow.', 'shopglut' ),
				array( 'panel_bg' => '#ffffff', 'panel_border' => '#e5e7eb', 'panel_pad' => 20, 'radius' => 12, 'label_color' => '#5b6472', 'value_color' => '#1f2937', 'title_color' => '#111827', 'line' => '#eceef2' ),
				'{g}{box-shadow:0 8px 24px rgba(0,0,0,.08)}',
			),
			11 => array(
				__( 'Side line', 'shopglut' ),
				__( 'A thick line in your accent color beside an icon list.', 'shopglut' ),
				array( 'look' => 'list', 'panel_pad' => 16, 'radius' => 0 ),
				'{g}{border-inline-start:4px solid {acc};background:color-mix(in srgb,currentColor 4%,transparent)}',
			),
			12 => array( __( 'Two-column list', 'shopglut' ), __( 'The icon list in two columns; one on narrow places.', 'shopglut' ), array( 'look' => 'list', 'columns' => '2', 'gap' => 14 ), '{g} .sgcf-list>li>span>strong{display:block}' ),
			13 => array(
				__( 'Label above value', 'shopglut' ),
				__( 'Small capital labels with the value below, in two columns.', 'shopglut' ),
				array( 'look' => 'plain', 'columns' => '2', 'colon' => 0, 'label_case' => 'upper', 'gap' => 16 ),
				'{g} .sgcf-line>strong,{g} .sgcf-line>div{display:block}{g} .sgcf-line>strong{opacity:.75}',
			),
			14 => array(
				__( 'Title bar', 'shopglut' ),
				__( 'A colored bar with the heading, the table framed below it.', 'shopglut' ),
				array( 'radius' => 10, 'gap' => 20 ),
				'{g}{border:1px solid var(--sgcf-line);overflow:hidden}{g} .sgcf-title{margin:0;padding:.7em 1em;background:{acc};color:{on}}{g} .sgcf-table th,{g} .sgcf-table td{padding-inline:1em}',
			),
			15 => array(
				__( 'One line', 'shopglut' ),
				__( 'All fields after each other in one small line, with dots between.', 'shopglut' ),
				array( 'look' => 'plain', 'size' => 14 ),
				'{g} .sgcf-lines{display:flex;flex-wrap:wrap;gap:.2em .8em}{g} .sgcf-line{margin:0}{g} .sgcf-line:not(:last-child)::after{content:"\00b7";margin-inline-start:.8em;opacity:.6}',
			),
			// ShopGlut Pro: names only, the values and CSS come with it.
			16 => array( __( 'Icon cards', 'shopglut' ), __( 'Each field in a card of its own, icon on top.', 'shopglut' ), array(), '' ),
			17 => array( __( 'Fact columns', 'shopglut' ), __( 'Label over value in columns, each with a line on top.', 'shopglut' ), array(), '' ),
			18 => array( __( 'Accordion', 'shopglut' ), __( 'Fields that open and close; the first one is open.', 'shopglut' ), array(), '' ),
			19 => array( __( 'Large figures', 'shopglut' ), __( 'Big values in your accent color with small labels below.', 'shopglut' ), array(), '' ),
			20 => array( __( 'Dark panel', 'shopglut' ), __( 'The table on a dark, rounded panel.', 'shopglut' ), array(), '' ),
			21 => array( __( 'Neon', 'shopglut' ), __( 'A night-blue panel with a glowing cyan outline.', 'shopglut' ), array(), '' ),
			22 => array( __( 'Glass', 'shopglut' ), __( 'Frosted cards on a soft color gradient.', 'shopglut' ), array(), '' ),
			23 => array( __( 'Gradient border', 'shopglut' ), __( 'Fact columns inside a bright three-color border.', 'shopglut' ), array(), '' ),
			24 => array( __( 'Nutrition label', 'shopglut' ), __( 'Black and white with heavy bars, like the label on food.', 'shopglut' ), array(), '' ),
			25 => array( __( 'Receipt', 'shopglut' ), __( 'A till receipt with a torn edge and typewriter letters.', 'shopglut' ), array(), '' ),
			26 => array( __( 'Notebook', 'shopglut' ), __( 'Handwriting on lined paper with a red margin.', 'shopglut' ), array(), '' ),
			27 => array( __( 'Blueprint', 'shopglut' ), __( 'White technical lettering on blue squared paper.', 'shopglut' ), array(), '' ),
			28 => array( __( 'Swing tag', 'shopglut' ), __( 'A paper tag with a punched hole, as on clothes.', 'shopglut' ), array(), '' ),
			29 => array( __( 'Ticket', 'shopglut' ), __( 'A ticket with round notches and dashed dividers.', 'shopglut' ), array(), '' ),
			30 => array( __( 'Timeline', 'shopglut' ), __( 'Fields along a vertical line with dots.', 'shopglut' ), array(), '' ),
			31 => array( __( 'Numbered steps', 'shopglut' ), __( 'Each field with its number in a circle.', 'shopglut' ), array(), '' ),
			32 => array( __( 'Circle icons', 'shopglut' ), __( 'Centered icons in tinted circles, text below.', 'shopglut' ), array(), '' ),
			33 => array( __( 'Color tiles', 'shopglut' ), __( 'Pastel tiles, each in another color.', 'shopglut' ), array(), '' ),
			34 => array( __( 'Swipe row', 'shopglut' ), __( 'Cards in one row that visitors swipe through.', 'shopglut' ), array(), '' ),
			35 => array( __( 'Magazine', 'shopglut' ), __( 'Large serif values between fine lines.', 'shopglut' ), array(), '' ),
		);
		/**
		 * Custom Fields templates.
		 *
		 * @param array $list number => array( name, line, starting values, CSS with {g}, {acc} and {on} ).
		 */
		return (array) apply_filters( 'shopglut_field_template_defs', $list );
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

	/** Values of the template in use on this page; none when no template is in use. */
	private static function current() {
		static $cache = array();
		$id = 0;
		if ( did_action( 'wp' ) && function_exists( 'is_product' ) && is_product() ) {
			$id = (int) get_queried_object_id();
		} elseif ( wp_doing_ajax() ) {
			// WooCommerce asks for a variation: the template of its product.
			$id = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- picks the look; read only.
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
		if ( self::MODULE !== $module || ! in_array( $key, array_merge( ...array_values( self::GROUPS ) ), true ) ) {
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

	/** CSS of the template in use. */
	public static function css() {
		return self::css_of( self::current() );
	}

	/**
	 * CSS of a set of values.
	 *
	 * @param array $v Values; the template's own CSS in _css.
	 * @return string
	 */
	public static function css_of( $v ) {
		$color = static function ( $key ) use ( $v ) {
			return (string) sanitize_hex_color( (string) ( $v[ $key ] ?? '' ) );
		};
		$size  = static function ( $key ) use ( $v ) {
			return isset( $v[ $key ] ) && is_numeric( $v[ $key ] ) ? min( 200, absint( $v[ $key ] ) ) : null;
		};
		$g     = '.sgcf.sgcf-t';
		$each  = static function ( $list, $css ) use ( $g ) {
			return $g . ' ' . implode( ',' . $g . ' ', $list ) . '{' . $css . '}';
		};
		$css   = strtr(
			(string) ( $v['_css'] ?? '' ),
			array(
				'{g}'   => $g,
				'{acc}' => 'var(--sgcf-acc,var(--acc,var(--accent,#2271b1)))',
				'{on}'  => 'var(--sgcf-on,var(--on-accent,#fff))',
			)
		);

		// Shop cards take only the accent color; the others are meant for the template's own background.
		$all  = ( $color( 'accent' ) ? '--sgcf-acc:' . $color( 'accent' ) . ';' : '' ) . ( $color( 'accent_text' ) ? '--sgcf-on:' . $color( 'accent_text' ) . ';' : '' );
		$css .= $all ? '.sgcf{' . $all . '}' : '';

		$own = '';
		foreach ( array( 'line' => 'line', 'label_color' => 'label', 'stripe' => 'stripe' ) as $key => $var ) {
			$own .= $color( $key ) ? '--sgcf-' . $var . ':' . $color( $key ) . ';' : '';
		}
		$width  = $size( 'label_width' );
		$own   .= $width ? '--sgcf-lw:' . min( 70, max( 10, $width ) ) . '%;' : '';
		$own   .= null === $size( 'gap' ) ? '' : '--sgcf-gap:' . $size( 'gap' ) . 'px;';
		$back   = $color( 'panel_bg' );
		$border = $color( 'panel_border' );
		$radius = $size( 'radius' );
		$pad    = $size( 'panel_pad' );
		$pad    = null === $pad && ( $back || $border ) ? 16 : $pad;
		$own   .= null === $radius ? '' : '--sgcf-r:' . $radius . 'px;border-radius:' . $radius . 'px;';
		$own   .= $back ? 'background:' . $back . ';' : '';
		$own   .= $border ? 'border:1px solid ' . $border . ';' : '';
		$own   .= null === $pad ? '' : 'padding:' . $pad . 'px;';
		$own   .= $color( 'value_color' ) ? 'color:' . $color( 'value_color' ) . ';' : '';
		$own   .= $size( 'size' ) ? 'font-size:' . $size( 'size' ) . 'px;' : '';
		$css   .= $own ? $g . '{' . $own . '}' : '';

		$title = $color( 'title_color' ) ? 'color:' . $color( 'title_color' ) . ';' : '';
		$title .= $size( 'title_size' ) ? 'font-size:' . $size( 'title_size' ) . 'px;' : '';
		$css   .= $title ? $g . ' .sgcf-title{' . $title . '}' : '';
		if ( 'upper' === ( $v['label_case'] ?? '' ) ) {
			$css .= $each( self::LABELS, 'text-transform:uppercase;letter-spacing:.06em;font-size:.78em' );
		}
		if ( isset( $v['colon'] ) && ! $v['colon'] ) {
			$css .= $g . ' .sgcf-colon{display:none}';
		}
		if ( isset( $v['show_icons'] ) && ! $v['show_icons'] ) {
			$css .= $each( array( '.sgcf-list>li>.sgcf-icon', '.sgcf-badges>li>.sgcf-icon', '.sgcf-icards>li>.sgcf-icon' ), 'display:none' );
		}
		$columns = min( 6, absint( $v['columns'] ?? 0 ) );
		if ( $columns ) {
			// At most this many; fewer where a column would be narrower than 130 pixels.
			$css .= $each( array( '.sgcf-list', '.sgcf-lines', '.sgcf-icards', '.sgcf-cols', '.sgcf-figures' ), 'display:grid;column-gap:1.2em;grid-template-columns:repeat(auto-fill,minmax(max(min(130px,100%),calc((100% - ' . ( $columns - 1 ) . '*1.2em)/' . $columns . ')),1fr))' );
			$css .= $g . ' .sgcf-line{margin-bottom:0}' . $g . ' .sgcf-lines{row-gap:var(--sgcf-gap,.4em)}';
		}
		if ( $size( 'card_size' ) ) {
			$css .= '.sgcf-on-card{font-size:' . $size( 'card_size' ) . 'px}';
		}
		return $css . wp_strip_all_tags( (string) ( $v['css'] ?? '' ) );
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
		require_once __DIR__ . '/class-customize.php';
		$plain = static function ( $value ) {
			return is_bool( $value ) ? (string) (int) $value : ( is_scalar( $value ) ? strtolower( (string) $value ) : '' );
		};
		foreach ( ShopGlut_Field_Customize::sections( $layout ) as $section ) {
			$group = $section['id'];
			if ( ! isset( self::GROUPS[ $group ], $values[ $group ] ) || ! is_array( $values[ $group ] ) ) {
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

	/* ---------------------------------------------------------------------
	 * The live demo beside the Customize screen
	 * ------------------------------------------------------------------- */

	/** Products, the shop page, and a page of every other thing a group belongs to. */
	public static function pages( $pages, $layout ) {
		if ( self::MODULE !== $layout['module'] ) {
			return $pages;
		}
		$args  = array( 'shopglut_preview' => (int) $layout['id'], 'sg_live' => 1 );
		$out   = ShopGlut_Design_Live::products( $layout );
		$shop  = wc_get_page_permalink( 'shop', '' );
		$terms = array();
		$types = array();
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( 'term' === $group['on'] ) {
				$terms = array_merge( $terms, $group['on_types'] );
			} elseif ( 'post' === $group['on'] ) {
				$types = array_merge( $types, $group['on_types'] );
			}
		}
		if ( $shop ) {
			$out[] = array( 'name' => __( 'Shop page (cards)', 'shopglut' ), 'url' => add_query_arg( $args, $shop ) );
		}
		foreach ( array_filter( array_unique( array_merge( array( 'product_cat' ), $terms ) ), 'is_taxonomy_viewable' ) as $taxonomy ) {
			foreach ( (array) get_terms( array( 'taxonomy' => $taxonomy, 'number' => 2, 'orderby' => 'count', 'order' => 'DESC' ) ) as $term ) {
				$url = $term instanceof WP_Term ? get_term_link( $term ) : '';
				if ( is_string( $url ) && $url ) {
					$out[] = array( 'name' => get_taxonomy( $taxonomy )->labels->singular_name . ': ' . $term->name, 'url' => add_query_arg( $args, $url ) );
				}
			}
		}
		foreach ( array_filter( array_unique( $types ), 'is_post_type_viewable' ) as $type ) {
			foreach ( get_posts( array( 'post_type' => $type, 'numberposts' => 3 ) ) as $post ) {
				$out[] = array( 'name' => get_post_type_object( $type )->labels->singular_name . ': ' . get_the_title( $post ), 'url' => add_query_arg( $args, get_permalink( $post ) ) );
			}
		}
		return $out;
	}

	/** The part of the page the demo opens at: a group, or fields in the "Additional information" table. */
	public static function focus( $selector, $layout ) {
		return self::MODULE === $layout['module'] ? '.sgcf, .woocommerce-product-attributes [class*="--sgcf_"]' : $selector;
	}

	/** On the demo: when the first group is inside a closed tab, open that tab. */
	public static function open_tab() {
		if ( self::preview() ) {
			echo '<script>window.addEventListener("load",function(){var a=[].slice.call(document.querySelectorAll(".sgcf,.woocommerce-product-attributes [class*=\"--sgcf_\"]"));if(!a.length||a.some(function(e){return e.offsetParent;})){return;}var p=a[0].closest(".woocommerce-Tabs-panel"),t=p&&document.querySelector(\'.wc-tabs a[href="#\'+p.id+\'"]\')||document.querySelector(".sgd-tabs [data-key^=sg_fields_]");if(t){t.click();}});</script>';
		}
	}

	/**
	 * The groups of the demo: the editor's unsaved ones. Null when this is not the demo.
	 *
	 * @return array[]|null ID => group.
	 */
	public static function draft_groups() {
		$layout = self::preview();
		if ( ! $layout ) {
			return null;
		}
		if ( ! isset( $layout['settings'][ ShopGlut_Field_List::FIELD ] ) || ! is_array( $layout['settings'][ ShopGlut_Field_List::FIELD ] ) ) {
			$rows = ShopGlut_Field_List::rows();
		} else {
			$rows = $layout['settings'][ ShopGlut_Field_List::FIELD ];
		}
		$out = array();
		foreach ( $rows as $i => $row ) {
			if ( empty( $row['show'] ) || ! isset( ShopGlut_Field_Groups::kinds()[ $row['on'] ] ) ) {
				continue;
			}
			// A group not saved yet gets a number no post has.
			$id         = ctype_digit( (string) $row['key'] ) && ! isset( $out[ (int) $row['key'] ] ) ? (int) $row['key'] : 2000000000 + $i;
			$out[ $id ] = array( 'id' => $id, 'order' => $i ) + $row;
		}
		return $out ? $out : array( 2000000000 => array( 'id' => 2000000000, 'order' => 0 ) + self::sample_group() );
	}

	/** A group for the demo of a store that has none yet. */
	public static function sample_group() {
		$field = static function ( $type, $label, $icon, $value, $more = array() ) {
			return array( 'type' => $type, 'label' => $label, 'name' => 'sgcf_sample_' . $icon, 'icon' => $icon, 'default' => $value ) + $more;
		};
		return array( 'name' => __( 'Sample', 'shopglut' ), 'slug' => 'sample', 'key' => '', 'show' => 1 ) + ShopGlut_Field_Groups::clean(
			array(
				'title'  => __( 'Details', 'shopglut' ),
				'place'  => 'after_excerpt',
				'card'   => 1,
				'fields' => array(
					$field( 'text', __( 'Material', 'shopglut' ), 'leaf', __( 'Organic cotton', 'shopglut' ) ),
					$field( 'text', __( 'Weight', 'shopglut' ), 'weight', '450 g' ),
					$field( 'text', __( 'Size', 'shopglut' ), 'ruler', '30 × 20 cm' ),
					$field( 'text', __( 'Delivery', 'shopglut' ), 'truck', __( '2 days', 'shopglut' ) ),
					$field( 'text', __( 'Warranty', 'shopglut' ), 'shield', __( '2 years', 'shopglut' ) ),
					$field( 'text', __( 'Made in', 'shopglut' ), 'globe', __( 'Portugal', 'shopglut' ) ),
				),
			)
		);
	}
}
