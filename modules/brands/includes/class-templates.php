<?php
/**
 * Brands templates: the plain look (0) and 34 designs (1-14 Free, 15-34 Pro) for every place a brand shows: product page, shop cards, brand
 * page, grids, carousels and the A–Z list. A template is a style sheet written with selector tokens and CSS
 * variables; the colors and sizes of its Customize screen fill the variables.
 *
 * Only the look belongs to a template. Everything else in the Customize screen (places, texts, logos, carousels) is
 * shared by all templates and stays in the module's option, so changing the template never loses a setting.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Brands_Templates class.
 */
class ShopGlut_Brands_Templates {

	/** The template's own values in a layout's settings. */
	const LOOK = 'brand_look';

	/** Last free template. */
	const FREE = 14;

	/** Templates that put logos in a round or six-sided shape: their samples are square. */
	const SQUARE = array( 7, 28 );

	/** Set once the store has its first template. */
	const READY = 'shopglut_brands_templates';

	/** Color settings: setting => CSS variable. */
	const COLORS = array( 'accent', 'accent2', 'text', 'bg', 'border' );

	/** Size settings in px. */
	const SIZES = array( 'radius', 'size', 'pad' );

	/** Hooks. */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'first_template' ), 30 );
		add_filter( 'shopglut_module_setting', array( __CLASS__, 'setting' ), 5, 3 );
		add_filter( 'shopglut_layout_read', array( __CLASS__, 'read' ), 10, 2 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 10, 2 );
		add_filter( 'pre_update_option_' . self::option(), array( __CLASS__, 'keep' ), 10, 2 );
	}

	/** Option with the module's settings. */
	private static function option() {
		return ShopGlut_Panels::module_option( 'brands' );
	}

	/** Names: number => array( name, line ). The style sheets of 15-34 ship with ShopGlut Pro. */
	public static function names() {
		return array(
			0 => array( __( 'Theme look', 'shopglut' ), __( 'Plain logo or name in the style of your theme. Also used when no template is on.', 'shopglut' ) ),
			1 => array( __( 'Rounded tag', 'shopglut' ), __( 'Logo and name in a rounded tag with a thin border.', 'shopglut' ) ),
			2 => array( __( 'Raised card', 'shopglut' ), __( 'White cards with a soft shadow that lift on hover.', 'shopglut' ) ),
			3 => array( __( 'Filled badge', 'shopglut' ), __( 'A solid badge in the accent color, logo on white.', 'shopglut' ) ),
			4 => array( __( 'Underlined name', 'shopglut' ), __( 'Spaced capitals over an accent line, no boxes.', 'shopglut' ) ),
			5 => array( __( 'Side line', 'shopglut' ), __( 'An accent line at the side of a light background.', 'shopglut' ) ),
			6 => array( __( 'Soft box', 'shopglut' ), __( 'Tinted boxes with round corners and no border.', 'shopglut' ) ),
			7 => array( __( 'Round logos', 'shopglut' ), __( 'Every logo in a white circle. Best with square logos.', 'shopglut' ) ),
			8 => array( __( 'Sharp outline', 'shopglut' ), __( 'Square corners and a strong outline that fills on hover.', 'shopglut' ) ),
			9 => array( __( 'Dashed outline', 'shopglut' ), __( 'Dashed boxes that turn solid on hover.', 'shopglut' ) ),
			10 => array( __( 'Between lines', 'shopglut' ), __( 'A thin line above and under every brand.', 'shopglut' ) ),
			11 => array( __( 'Corner mark', 'shopglut' ), __( 'Bordered boxes with an accent corner.', 'shopglut' ) ),
			12 => array( __( 'Color dot', 'shopglut' ), __( 'An accent dot before the name, no boxes.', 'shopglut' ) ),
			13 => array( __( 'Double frame', 'shopglut' ), __( 'A classic double line around every brand.', 'shopglut' ) ),
			14 => array( __( 'Logo and name in a row', 'shopglut' ), __( 'List rows: logo at the start, name beside it, number at the end.', 'shopglut' ) ),
			15 => array( __( 'Gradient border', 'shopglut' ), __( 'A two-color border around white cards.', 'shopglut' ) ),
			16 => array( __( 'Gradient fill', 'shopglut' ), __( 'Two colors flowing across, logos on white.', 'shopglut' ) ),
			17 => array( __( 'Glass', 'shopglut' ), __( 'See-through cards over a soft two-color background.', 'shopglut' ) ),
			18 => array( __( 'Neon glow', 'shopglut' ), __( 'Dark cards with a glowing accent line.', 'shopglut' ) ),
			19 => array( __( 'Dark card', 'shopglut' ), __( 'Near-black cards, logos on white.', 'shopglut' ) ),
			20 => array( __( 'Ribbon', 'shopglut' ), __( 'The brand on a ribbon with a cut end.', 'shopglut' ) ),
			21 => array( __( 'Rubber stamp', 'shopglut' ), __( 'A tilted stamp with a double ring.', 'shopglut' ) ),
			22 => array( __( 'Ticket', 'shopglut' ), __( 'Coupon shapes with a notch on both sides.', 'shopglut' ) ),
			23 => array( __( 'Name band', 'shopglut' ), __( 'The name on an accent band across the bottom.', 'shopglut' ) ),
			24 => array( __( 'Paper stack', 'shopglut' ), __( 'Cards that look like a pile of paper.', 'shopglut' ) ),
			25 => array( __( 'Hard shadow', 'shopglut' ), __( 'Thick outline with a solid accent shadow.', 'shopglut' ) ),
			26 => array( __( 'Soft relief', 'shopglut' ), __( 'Shapes raised from the background with light and shade.', 'shopglut' ) ),
			27 => array( __( 'Gold line', 'shopglut' ), __( 'Dark cards, fine gold lines and serif names.', 'shopglut' ) ),
			28 => array( __( 'Hexagon logos', 'shopglut' ), __( 'Every logo in a six-sided shape. Best with square logos.', 'shopglut' ) ),
			29 => array( __( 'Logo wall', 'shopglut' ), __( 'One wall of logos with thin lines between them.', 'shopglut' ) ),
			30 => array( __( 'Spotlight', 'shopglut' ), __( 'A glow in the accent color behind each logo.', 'shopglut' ) ),
			31 => array( __( 'Shine', 'shopglut' ), __( 'A light that sweeps over the brand on hover.', 'shopglut' ) ),
			32 => array( __( 'Fill on hover', 'shopglut' ), __( 'The accent color rises from the bottom on hover.', 'shopglut' ) ),
			33 => array( __( 'Corner brackets', 'shopglut' ), __( 'Only the corners are drawn, and they close in on hover.', 'shopglut' ) ),
			34 => array( __( 'Color mix', 'shopglut' ), __( 'A different tint for every brand.', 'shopglut' ) ),
		);
	}

	/** Default values of the variables. A template changes some, the settings change any. */
	private static function base_vars() {
		// The accent of a ShopGlut page design or Woo Theme, where there is one.
		$hex    = function_exists( 'sgwt_data' ) ? (string) sanitize_hex_color( (string) ( sgwt_data()['colors']['accent'] ?? '' ) ) : '';
		$accent = $hex ? 'var(--accent,' . $hex . ')' : '#2f4858';
		return array(
			'accent' => 'var(--acc,' . $accent . ')',
			'accent2' => 'color-mix(in srgb,var(--sgb-accent) 35%,#a855f7)',
			'on'     => 'var(--on-accent,#fff)',
			'text'   => 'inherit',
			'bg'     => 'transparent',
			'border' => 'color-mix(in srgb,currentColor 22%,transparent)',
			'radius' => '0px',
			'size'   => 'inherit',
			'pad'    => '16px',
		);
	}

	/**
	 * Style sheets: number => array( vars (changes), css ). Tokens: {chip} a brand on a product page, {logo} its
	 * logo, {loop} the brand on a shop card, {head} the brand page header, {tile} a brand in a grid or carousel,
	 * {tilelogo} its logo, {name} its name, {nav} a letter of the A–Z list, {letter} a heading of that list, {about}
	 * the brand tab, {boxes} chip, loop, head, tile and about together (never followed by :hover), {logos} every logo,
	 * {row} a carousel, which cuts off shadows without padding.
	 *
	 * @return array
	 */
	public static function defs() {
		$soft = 'color-mix(in srgb,currentColor 7%,transparent)';
		$pad  = '{chip}{padding:7px 14px}{loop}{display:inline-block;padding:3px 10px;opacity:1}{head},{about}{padding:var(--sgb-pad)}';
		$defs = array(
			1 => array( array( 'radius' => '999px' ), '{chip}{padding:5px 14px;border:1px solid var(--sgb-border);border-radius:var(--sgb-radius);background:var(--sgb-bg)}{chip}:hover{border-color:var(--sgb-accent);text-decoration:none}{loop}{display:inline-block;padding:2px 10px;border:1px solid var(--sgb-border);border-radius:var(--sgb-radius);background:var(--sgb-bg);opacity:1}{head}{padding:var(--sgb-pad);border:1px solid var(--sgb-border);border-radius:min(var(--sgb-radius),24px)}{tile}{border-color:var(--sgb-border);border-radius:min(var(--sgb-radius),24px);background:var(--sgb-bg)}{tile}:hover{border-color:var(--sgb-accent)}{nav}{border-radius:var(--sgb-radius)}{nav}:hover,{nav}[aria-current]{border-color:var(--sgb-accent)}{about}{padding:var(--sgb-pad);border:1px solid var(--sgb-border);border-radius:min(var(--sgb-radius),24px)}' ),
			2 => array( array( 'radius' => '12px', 'bg' => '#fff', 'text' => '#1f2937', 'pad' => '20px' ), '{chip},{loop},{head},{tile},{about}{border:0;border-radius:var(--sgb-radius);background:var(--sgb-bg);box-shadow:0 1px 2px rgba(0,0,0,.12),0 6px 18px rgba(0,0,0,.09)}{chip}{padding:8px 14px}{chip}:hover,{tile}:hover{text-decoration:none;box-shadow:0 2px 4px rgba(0,0,0,.14),0 12px 28px rgba(0,0,0,.16)}{loop}{display:inline-block;padding:3px 10px;opacity:1}{head},{about}{padding:var(--sgb-pad)}{tile}{transition:box-shadow .2s,transform .2s}{tile}:hover{transform:translateY(-3px)}.sg-brands.is-carousel{padding:4px 4px 22px}{nav}{border-radius:min(var(--sgb-radius),10px)}' ),
			3 => array( array( 'radius' => '6px' ), '{chip}{padding:5px 12px;border-radius:var(--sgb-radius);background:var(--sgb-accent);color:var(--sgb-on);font-weight:600}{chip}:hover{text-decoration:none;filter:brightness(1.1)}{logo}{box-sizing:border-box;padding:4px 6px;border-radius:min(var(--sgb-radius),6px);background:#fff}{loop}{display:inline-block;padding:2px 9px;border-radius:var(--sgb-radius);background:var(--sgb-accent);color:var(--sgb-on);font-weight:600;opacity:1}.sg-brand-loop.sg-brand-loop img{padding:2px;border-radius:3px;background:#fff}{head}{padding:var(--sgb-pad);border-left:6px solid var(--sgb-accent);border-radius:var(--sgb-radius)}{tile}{border-color:var(--sgb-border);border-top:4px solid var(--sgb-accent);border-radius:var(--sgb-radius);background:var(--sgb-bg)}{tile}:hover{border-color:var(--sgb-accent);background:var(--sgb-accent);color:var(--sgb-on)}{tilelogo}{box-sizing:border-box;padding:4px 6px;border-radius:min(var(--sgb-radius),6px);background:#fff}{nav}{border-radius:var(--sgb-radius)}{nav}:hover,{nav}[aria-current]{border-color:var(--sgb-accent);background:var(--sgb-accent);color:var(--sgb-on)}{letter}{display:inline-block;padding:2px 10px;border-radius:var(--sgb-radius);background:var(--sgb-accent);color:var(--sgb-on)}{about}{padding-left:16px;border-left:6px solid var(--sgb-accent)}' ),
			4 => array( array( 'size' => '.86em' ), '{chip}{padding:0 0 4px;border-bottom:2px solid var(--sgb-accent);letter-spacing:.12em;text-transform:uppercase}{chip}:hover{text-decoration:none;opacity:.7}{loop}{display:inline-block;padding-bottom:2px;border-bottom:1px solid var(--sgb-accent);letter-spacing:.1em;text-transform:uppercase;opacity:1}{head}{padding-bottom:var(--sgb-pad);border-bottom:2px solid var(--sgb-accent)}{tile}{border:0;border-bottom:2px solid var(--sgb-border);border-radius:0;letter-spacing:.1em;text-transform:uppercase}{tile}:hover{border-color:var(--sgb-accent)}{nav}{border-width:0 0 2px;border-radius:0}{nav}:hover,{nav}[aria-current]{border-color:var(--sgb-accent)}{letter}{border-bottom:2px solid var(--sgb-accent);padding-bottom:4px}{about}{padding-top:var(--sgb-pad);border-top:2px solid var(--sgb-accent)}' ),
			5 => array( array( 'bg' => $soft ), '{chip}{padding:7px 14px;border-left:4px solid var(--sgb-accent);border-radius:0 var(--sgb-radius) var(--sgb-radius) 0;background:var(--sgb-bg)}{chip}:hover{text-decoration:none;border-left-width:7px;padding-left:11px}{loop}{display:inline-block;padding:2px 9px;border-left:3px solid var(--sgb-accent);background:var(--sgb-bg);opacity:1}{head},{about}{padding:var(--sgb-pad);border-left:5px solid var(--sgb-accent);border-radius:0 var(--sgb-radius) var(--sgb-radius) 0;background:var(--sgb-bg)}{tile}{border:0;border-left:4px solid var(--sgb-accent);border-radius:0 var(--sgb-radius) var(--sgb-radius) 0;background:var(--sgb-bg)}{tile}:hover{box-shadow:inset 3px 0 0 var(--sgb-accent)}{nav}{border-width:0 0 0 3px;border-color:var(--sgb-accent);border-radius:0;background:var(--sgb-bg)}{letter}{padding-left:10px;border-left:4px solid var(--sgb-accent)}' ),
			6 => array( array( 'radius' => '14px', 'bg' => $soft, 'pad' => '22px' ), '{chip},{loop},{head},{tile},{about},{nav}{border:0;border-radius:var(--sgb-radius);background:var(--sgb-bg)}{chip}{padding:8px 16px}{chip}:hover,{tile}:hover,{nav}:hover,{nav}[aria-current]{text-decoration:none;background:color-mix(in srgb,var(--sgb-accent) 20%,transparent)}{loop}{display:inline-block;padding:3px 10px;opacity:1}{head},{about}{padding:var(--sgb-pad)}' ),
			7 => array( array( 'border' => 'rgba(127,127,127,.4)' ), '{logo},{tilelogo}{box-sizing:border-box;object-fit:contain;border:1px solid var(--sgb-border);border-radius:50%;background:#fff}{logo}{width:var(--sgb-logo);height:var(--sgb-logo);max-height:none;padding:calc(var(--sgb-logo)*.08)}{chip}{gap:10px}.sg-brand-loop.sg-brand-loop img{box-sizing:border-box;width:28px!important;height:28px;max-height:none;padding:4px;object-fit:contain;border:1px solid var(--sgb-border);border-radius:50%;background:#fff;vertical-align:middle}{loop}{opacity:1}.sg-brand-header.sg-brand-header>img{box-sizing:border-box;width:110px;height:110px;max-height:none;padding:10px;object-fit:contain;border:1px solid var(--sgb-border);border-radius:50%;background:#fff}{tile}{border:0;padding:var(--sgb-pad) 8px}{tilelogo}{width:96px;height:96px;max-height:none;padding:9px;transition:border-color .2s,box-shadow .2s}{tile}:hover img{border-color:var(--sgb-accent);box-shadow:0 0 0 3px color-mix(in srgb,var(--sgb-accent) 25%,transparent)}{nav}{display:inline-grid;place-items:center;width:38px;height:38px;min-width:0;padding:0;border-radius:50%}.sg-brand-az.sg-brand-az nav a[data-sg-tab=""]{width:auto;padding:0 14px;border-radius:999px}{nav}:hover,{nav}[aria-current]{border-color:var(--sgb-accent)}' ),
			8 => array( array( 'border' => 'currentColor', 'pad' => '20px' ), '{chip}{padding:6px 14px;border:2px solid var(--sgb-border);border-radius:var(--sgb-radius);background:var(--sgb-bg);font-weight:600;letter-spacing:.05em;text-transform:uppercase}{chip}:hover,{tile}:hover,{nav}:hover,{nav}[aria-current]{text-decoration:none;border-color:var(--sgb-accent);background:var(--sgb-accent);color:var(--sgb-on)}{loop}{display:inline-block;padding:1px 8px;border:1px solid var(--sgb-border);border-radius:var(--sgb-radius);font-weight:600;letter-spacing:.04em;text-transform:uppercase;opacity:1}{head},{about}{padding:var(--sgb-pad);border:2px solid var(--sgb-border);border-radius:var(--sgb-radius);background:var(--sgb-bg)}{tile}{border:2px solid var(--sgb-border);border-radius:var(--sgb-radius);background:var(--sgb-bg);font-weight:600}{chip}:hover img,{tile}:hover img{background:#fff}{nav}{border:2px solid var(--sgb-border);border-radius:var(--sgb-radius)}' ),
			9 => array( array( 'radius' => '10px' ), $pad . '{boxes}{border:2px dashed var(--sgb-border);border-radius:var(--sgb-radius);background:var(--sgb-bg)}{loop}{border-width:1px}{chip}:hover,{tile}:hover{text-decoration:none;border-style:solid;border-color:var(--sgb-accent)}{nav}{border-style:dashed;border-radius:var(--sgb-radius)}{nav}:hover,{nav}[aria-current]{border-color:var(--sgb-accent)}' ),
			10 => array( array(), $pad . '{boxes}{border:0 solid var(--sgb-border);border-width:1px 0;border-radius:0;background:var(--sgb-bg)}{chip}{padding:7px 4px}{loop}{padding:2px 0}{chip}:hover,{tile}:hover{text-decoration:none;border-color:var(--sgb-accent)}{nav}{border-width:1px 0;border-radius:0}{nav}:hover,{nav}[aria-current]{border-color:var(--sgb-accent)}' ),
			11 => array( array(), $pad . '{boxes}{border:1px solid var(--sgb-border);border-radius:var(--sgb-radius);background:linear-gradient(135deg,var(--sgb-accent) 11px,transparent 11.5px) 0 0/40px 40px no-repeat,var(--sgb-bg)}{chip}{padding-left:20px}{loop}{padding-left:14px;background:linear-gradient(135deg,var(--sgb-accent) 7px,transparent 7.5px) 0 0/40px 40px no-repeat,var(--sgb-bg)}{tile}{background:linear-gradient(135deg,var(--sgb-accent) 18px,transparent 18.5px) 0 0/40px 40px no-repeat,var(--sgb-bg)}{chip}:hover,{tile}:hover{text-decoration:none;border-color:var(--sgb-accent)}{nav}{border-radius:var(--sgb-radius)}{nav}:hover,{nav}[aria-current]{border-color:var(--sgb-accent)}' ),
			12 => array( array(), $pad . '{chip}{padding:0}{loop}{padding:0}{head},{about}{padding:0}{chip}{gap:9px}{chip}::before,{loop}::before,{name}::before,{letter}::before{content:"";display:inline-block;flex:none;width:9px;height:9px;margin-right:7px;border-radius:50%;background:var(--sgb-accent)}{chip}::before{margin-right:0}{loop}::before{width:7px;height:7px}{tile}{border-color:transparent;background:transparent}{tile}:hover{border-color:var(--sgb-accent)}{nav}{border-color:transparent}{nav}:hover,{nav}[aria-current]{border-color:var(--sgb-accent)}' ),
			13 => array( array(), $pad . '{boxes}{border:4px double var(--sgb-border);border-radius:var(--sgb-radius);background:var(--sgb-bg)}{loop}{border-width:3px}{chip}:hover,{tile}:hover{text-decoration:none;border-color:var(--sgb-accent)}{nav}{border:3px double var(--sgb-border);border-radius:var(--sgb-radius)}{nav}:hover,{nav}[aria-current]{border-color:var(--sgb-accent)}' ),
			14 => array( array( 'radius' => '8px', 'pad' => '12px' ), $pad . '{chip},{tile},{head},{about}{border:1px solid var(--sgb-border);border-radius:var(--sgb-radius);background:var(--sgb-bg)}{loop}{padding:0}{tile}{flex-direction:row;justify-content:flex-start;gap:10px;text-align:left}{tilelogo}{flex:0 1 auto;min-width:0;max-width:34%;max-height:32px;object-fit:contain}{name}{font-size:.92em;line-height:1.3}{tile} small{flex:none;margin-left:auto;padding:1px 8px;border-radius:99px;background:color-mix(in srgb,currentColor 10%,transparent);opacity:1}{chip}:hover,{tile}:hover{text-decoration:none;border-color:var(--sgb-accent)}{nav}{border-radius:var(--sgb-radius)}{nav}:hover,{nav}[aria-current]{border-color:var(--sgb-accent)}' ),
		);
		/**
		 * Style sheets of the Brands templates. ShopGlut Pro adds 15-34.
		 *
		 * @param array $defs number => array( vars (changes to the defaults), css with tokens ).
		 */
		return (array) apply_filters( 'shopglut_brands_template_defs', $defs );
	}

	/** Selectors of the tokens. The doubled classes win over theme link colors and the module's plain look. */
	private static function tokens() {
		return array(
			'{chip}'     => '.sg-brand.sg-brand a',
			'{logo}'     => '.sg-brand.sg-brand img',
			'{loop}'     => '.sg-brand-loop.sg-brand-loop',
			'{head}'     => '.sg-brand-header.sg-brand-header',
			'{tile}'     => '.sg-brands.sg-brands .sg-brands-item',
			'{tilelogo}' => '.sg-brands.sg-brands .sg-brands-item img',
			'{nav}'      => '.sg-brand-az.sg-brand-az nav a',
			'{letter}'   => '.sg-brand-az.sg-brand-az h3',
			'{about}'    => '.sg-brand-about.sg-brand-about',
			'{name}'     => '.sg-brands.sg-brands .sg-brands-item span',
			'{row}'      => '.sg-brands.sg-brands.is-carousel',
			'{boxes}'    => '.sg-brand.sg-brand a,.sg-brand-loop.sg-brand-loop,.sg-brand-header.sg-brand-header,.sg-brands.sg-brands .sg-brands-item,.sg-brand-about.sg-brand-about',
			'{logos}'    => '.sg-brand.sg-brand img,.sg-brand-loop.sg-brand-loop img,.sg-brand-header.sg-brand-header>img,.sg-brands.sg-brands .sg-brands-item img,.sg-brand-about.sg-brand-about>img',
		);
	}

	/** Number of a layout's template. */
	public static function number( $layout ) {
		return (int) preg_replace( '/\D/', '', (string) ( $layout['template'] ?? '' ) );
	}

	/** Whether a template's look uses a variable, so its setting changes something. */
	public static function uses( $n, $var ) {
		return false !== strpos( self::defs()[ $n ][1] ?? '', '--sgb-' . $var . ')' );
	}

	/** A template's own size as a number: the hint in an empty field. */
	public static function own_size( $n, $var ) {
		$vars = array_merge( self::base_vars(), (array) ( self::defs()[ $n ][0] ?? array() ) );
		return preg_match( '/^(\d+)px$/', (string) $vars[ $var ], $m ) ? $m[1] : '';
	}

	/**
	 * CSS of a layout: its template with its colors and sizes.
	 *
	 * @param array $layout Layout row.
	 * @param int   $logo   Logo height on product pages.
	 * @return string
	 */
	public static function css( $layout, $logo = 40 ) {
		$n      = self::number( $layout );
		$def    = self::defs()[ $n ] ?? null;
		$values = (array) ( $layout['settings'][ self::LOOK ] ?? array() );
		$own    = array();
		foreach ( self::COLORS as $key ) {
			$color = sanitize_hex_color( (string) ( $values[ $key ] ?? '' ) );
			if ( $color ) {
				$own[ $key ] = $color;
			}
		}
		foreach ( self::SIZES as $key ) {
			if ( isset( $values[ $key ] ) && is_numeric( $values[ $key ] ) ) {
				$own[ $key ] = min( 999, absint( $values[ $key ] ) ) . 'px';
			}
		}
		if ( ! $def && ! $own ) {
			return '';
		}
		if ( isset( $own['accent'] ) ) {
			// Black or white on an accent chosen here, whichever reads better.
			$own['on'] = self::is_light( $own['accent'] ) ? '#111' : '#fff';
		}
		$list = '--sgb-logo:' . (int) $logo . 'px;';
		foreach ( array_merge( self::base_vars(), $def ? (array) $def[0] : array(), $own ) as $key => $value ) {
			$list .= '--sgb-' . $key . ':' . $value . ';';
		}
		$css = ':is(.sg-brand,.sg-brand-loop,.sg-brand-header,.sg-brands,.sg-brand-az,.sg-brand-about){' . $list . '}';
		// Theme look: only what was set. A template: its text color and size everywhere, then its own rules.
		if ( $def || isset( $own['text'] ) ) {
			$css .= '{chip},{loop},{head},{tile},{nav},{about}{color:var(--sgb-text)}';
		}
		if ( isset( $own['size'] ) || ! empty( $def[0]['size'] ) ) {
			$css .= '{chip},{loop},{tile}{font-size:var(--sgb-size)}';
		}
		if ( $def ) {
			$css .= '{tile}{padding:var(--sgb-pad)}' . $def[1];
		}
		return strtr( $css, self::tokens() );
	}

	private static function is_light( $hex ) {
		$hex = 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
		return 0.299 * hexdec( substr( $hex, 1, 2 ) ) + 0.587 * hexdec( substr( $hex, 3, 2 ) ) + 0.114 * hexdec( substr( $hex, 5, 2 ) ) > 160;
	}

	/** The layout to draw: the one being previewed, else the one in use. Null: the theme look. */
	public static function layout() {
		$preview = ShopGlut_Brands_Preview::layout();
		return $preview ? $preview : shopglut_get_active_layout( 'brands' );
	}

	/* ---------------------------------------------------------------------
	 * Settings shared by all templates
	 * ------------------------------------------------------------------- */

	/** Every store starts with the theme look in use, which draws what it showed before there were templates. */
	public static function first_template() {
		if ( get_option( self::READY ) || ! add_option( self::READY, SHOPGLUT_VERSION ) ) {
			return;
		}
		if ( ! ShopGlut_Layouts::count( 'brands' ) ) {
			ShopGlut_Layouts::create( 'brands', array( 'name' => self::names()[0][0], 'template' => 'template0', 'status' => 'active' ) );
		}
	}

	/**
	 * A setting of the module: the unsaved one on the editor's demo.
	 *
	 * @param mixed  $value  Stored value.
	 * @param string $module Module ID.
	 * @param string $key    Setting.
	 * @return mixed
	 */
	public static function setting( $value, $module, $key ) {
		if ( 'brands' !== $module ) {
			return $value;
		}
		$layout = ShopGlut_Brands_Preview::layout();
		foreach ( $layout ? (array) $layout['settings'] : array() as $id => $group ) {
			if ( self::LOOK !== $id && is_array( $group ) && array_key_exists( $key, $group ) ) {
				$value = $group[ $key ];
			}
		}
		// A template draws the brand itself; the style for page designs belongs to the theme look.
		if ( ShopGlut_Module_Designs::KEY === $key && '' !== (string) $value && self::number( self::layout() ) ) {
			return '';
		}
		return $value;
	}

	/** Give the Customize screen the shared settings with the template's own. */
	public static function read( $settings, $layout ) {
		if ( 'brands' !== $layout['module'] ) {
			return $settings;
		}
		$settings = (array) $settings;
		$stored   = (array) get_option( self::option(), array() );
		foreach ( ShopGlut_Brands_Fields::shared( self::number( $layout ) ) as $id => $group ) {
			$settings[ $id ] = array();
			foreach ( $group['fields'] as $field ) {
				if ( isset( $field['id'] ) ) {
					$settings[ $id ][ $field['id'] ] = $stored[ $field['id'] ] ?? ( $field['default'] ?? '' );
				}
			}
		}
		return $settings;
	}

	/** Store the shared settings in the module's option, and only the look with the template. */
	public static function write( $settings, $layout ) {
		if ( 'brands' !== $layout['module'] ) {
			return $settings;
		}
		$shared = array();
		foreach ( array_keys( ShopGlut_Brands_Fields::shared( self::number( $layout ) ) ) as $id ) {
			$shared += (array) ( $settings[ $id ] ?? array() );
			unset( $settings[ $id ] );
		}
		if ( $shared ) {
			update_option( self::option(), $shared + (array) get_option( self::option(), array() ) );
		}
		return $settings;
	}

	/** The Settings tab and the Customize screen each save their part of the option: what the other one has stays. */
	public static function keep( $new, $old ) {
		return is_array( $new ) && is_array( $old ) ? $new + $old : $new;
	}
}
