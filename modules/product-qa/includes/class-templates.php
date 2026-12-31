<?php
/**
 * Product Q&A templates. A template is a set of starting values for the Customize screen and a style sheet written
 * with selector tokens and CSS variables. A saved template (a layout) stores only what was changed from them.
 *
 * The Customize screen also has sections that belong to the store and not to one template (who may ask, votes,
 * emails): they stay in the module's option, so changing the template never changes them.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Qa_Templates class.
 */
class ShopGlut_Product_Qa_Templates {

	const MODULE = 'product-qa';

	/** The last free template. */
	const FREE = 15;

	/** Set once the settings of before the templates were moved. */
	const MOVED = 'shopglut_qa_moved';

	/** Sections of the Customize screen that belong to a template, and their options. ShopGlut Pro's start with pro_. */
	const GROUPS = array(
		'qa_place' => array( 'position', 'tab_title', 'tab_priority', 'tab_count', 'count_summary' ),
		'qa_look'  => array( 'accent_color', 'q_color', 'a_color', 'bg_color', 'line_color', 'q_size', 'a_size', 'radius', 'gap', 'pad', 'width', 'icon', 'icon_side', 'pro_columns', 'page_design_style' ),
		'qa_list'  => array( 'order', 'per_page', 'more_text', 'awaiting_text', 'search', 'cat_filter', 'faq_open', 'expand_all', 'faq_priority' ),
		'qa_css'   => array( 'custom_css' ),
	);

	/** Sections that all templates share. */
	const SHARED = array(
		'qa_ask'   => array( 'ask_who', 'answer_who', 'login_url', 'moderate', 'consent', 'consent_text', 'pro_buyers_answer', 'pro_buyers_publish', 'pro_ask_buyers' ),
		'qa_votes' => array( 'votes', 'question_votes', 'question_down', 'faq_votes', 'faq_comments', 'badge', 'verified_mark', 'verified_label', 'pro_best_label', 'pro_card_count' ),
		'qa_mail'  => array( 'notify', 'answer_email', 'update_email', 'mail_subject', 'mail_body', 'mail_bcc', 'mail_color', 'pro_brand_mail', 'pro_mail_logo', 'pro_mail_button', 'pro_mail_footer' ),
	);

	/** Styles of before the templates, still offered to blocks and shortcodes: style => the template that has its look. */
	const STYLES = array( 'plain' => 1, 'boxed' => 2, 'cards' => 3, 'minimal' => 4, 'soft' => 5, 'glow' => 16, 'smart' => 17, 'wow' => 18, 'zoom' => 19 );

	/** Look settings that fill a variable of the template: setting => variable. */
	const VARS = array( 'bg_color' => 'bg', 'line_color' => 'line', 'radius' => 'r', 'gap' => 'gap', 'pad' => 'pad' );

	/** @var bool Write the module's option as it is given. */
	private static $raw = false;

	/** Hooks. */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'upgrade' ), 30 );
		// Before a product page design changes a setting for its own page (priority 10).
		add_filter( 'shopglut_module_setting', array( __CLASS__, 'setting' ), 5, 3 );
		add_filter( 'shopglut_layout_read', array( __CLASS__, 'read' ), 10, 2 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 10, 2 );
		add_filter( 'pre_update_option_' . self::option(), array( __CLASS__, 'keep' ), 10, 2 );
	}

	/** Option with the settings of the store and the shared sections. */
	public static function option() {
		return ShopGlut_Panels::module_option( self::MODULE );
	}

	/**
	 * All templates: number => array( name, line, starting values, variables, CSS ). 1-15 are free, 16-35 Pro.
	 *
	 * Tokens: {box} the whole block, {item} a FAQ or a customer question, {faq} a FAQ, {sum} its question, {num} the
	 * same without FAQs inside FAQs, {open} an open FAQ, {on} its question, {ans} its answer, {q} a customer question,
	 * {a} an answer to it, {qm} and {am} their letters, {body} the text beside a letter, {text} the words of a customer question,
	 * {reply} the "answer this" form, {form} the "ask a question" form, {search} the search field, {faqs} the FAQs together.
	 *
	 * @return array
	 */
	public static function defs() {
		static $list = null;
		if ( null === $list ) {
			$list = self::free_defs();
		}
		/**
		 * Product Q&A templates.
		 *
		 * @param array $list number => array( name, line, starting values, variables, CSS ).
		 */
		return (array) apply_filters( 'shopglut_product_qa_template_defs', $list );
	}

	/** A round letter before questions and answers. */
	const LETTERS = '{qm},{am}{font-size:0}{sum}::before,{ans}::before,{qm}::before,{am}::before{box-sizing:border-box;display:grid;place-items:center;flex:none;width:28px;height:28px;border-radius:50%;font-size:14px;font-weight:700;line-height:1}{sum}::before,{qm}::before{content:var(--sgqa-ql)}{ans}::before,{am}::before{content:var(--sgqa-al)}{q},{a}{display:flex;gap:12px;align-items:flex-start;margin-inline-start:0}{body}{display:block;flex:1;min-width:0;padding-top:2px}';

	private static function free_defs() {
		$line = array( 'line' => 'color-mix(in srgb,currentColor 14%,transparent)' );
		$box  = array( 'line' => 'color-mix(in srgb,currentColor 16%,transparent)' );
		$soft = 'color-mix(in srgb,currentColor 5%,transparent)';
		$rule = '{item}{padding:var(--sgqa-pad) 0;border-bottom:1px solid var(--sgqa-line);background:var(--sgqa-bg)}';
		$acc  = array( 'accent' => self::accent() );
		$list = array(
			1  => array( __( 'Lines', 'shopglut' ), __( 'Plain questions with a thin line between them.', 'shopglut' ), array(), $line + array( 'pad' => '10px' ), $rule ),
			2  => array( __( 'Boxed', 'shopglut' ), __( 'Bordered boxes that touch each other, like a table.', 'shopglut' ), array(), $box + array( 'pad' => '12px' ), '{item}{border:1px solid var(--sgqa-line);border-radius:var(--sgqa-r);background:var(--sgqa-bg);padding:var(--sgqa-pad) calc(var(--sgqa-pad) + 2px);margin-bottom:calc(var(--sgqa-gap) - 1px)}' ),
			3  => array( __( 'Cards', 'shopglut' ), __( 'Rounded cards with a soft shadow and space between.', 'shopglut' ), array(), $box + array( 'r' => '12px', 'gap' => '10px', 'pad' => '14px' ), '{item}{border:1px solid var(--sgqa-line);border-radius:var(--sgqa-r);background:var(--sgqa-bg);box-shadow:0 2px 10px rgba(0,0,0,.06);padding:var(--sgqa-pad) calc(var(--sgqa-pad) + 4px);margin-bottom:var(--sgqa-gap)}' ),
			4  => array( __( 'Minimal', 'shopglut' ), __( 'Only the text: no lines, no boxes.', 'shopglut' ), array(), array( 'pad' => '6px' ), '{item}{border:0;background:var(--sgqa-bg);padding:var(--sgqa-pad) 0}' ),
			5  => array( __( 'Soft', 'shopglut' ), __( 'Rounded blocks in a light tint of the text color.', 'shopglut' ), array(), array( 'bg' => $soft, 'r' => '10px', 'gap' => '8px', 'pad' => '12px' ), '{item}{border:0;border-radius:var(--sgqa-r);background:var(--sgqa-bg);padding:var(--sgqa-pad) calc(var(--sgqa-pad) + 4px);margin-bottom:var(--sgqa-gap)}' ),
			6  => array(
				__( 'Pills', 'shopglut' ),
				__( 'Every question in a round pill that fills with your color when it opens.', 'shopglut' ),
				array( 'icon' => 'chevron' ),
				$acc + $box + array( 'r' => '26px', 'gap' => '12px', 'pad' => '12px' ),
				'{item}{border:0;padding:0;margin-bottom:var(--sgqa-gap)}{sum},{q}{margin:0;padding:var(--sgqa-pad) 22px;border:1px solid var(--sgqa-line);border-radius:var(--sgqa-r);background:var(--sgqa-bg)}{sum}:hover{border-color:var(--sgqa-accent)}{on}{border-color:var(--sgqa-accent);background:var(--sgqa-accent);color:var(--sgqa-on)}{on}::after{color:inherit}{ans},{a}{margin:0;padding:12px 22px 4px}{reply}{margin:4px 22px 0}',
			),
			7  => array(
				__( 'Q and A letters', 'shopglut' ),
				__( 'A filled round Q before each question and a ring with A before the answer.', 'shopglut' ),
				array( 'icon' => 'chevron' ),
				$acc + $line + array( 'pad' => '16px' ),
				$rule . self::LETTERS . '{sum}{justify-content:flex-start}{sum}::after{margin-inline-start:auto}.sg-qa-side-start{sum}::after{margin-inline-start:0}{ans}{position:relative;min-height:28px;margin-top:10px;padding:3px 0 0 40px}{ans}::before{position:absolute;left:0;top:0}{a}{margin-top:10px}{sum}::before,{qm}::before{background:var(--sgqa-accent);color:var(--sgqa-on)}{ans}::before,{am}::before{border:2px solid var(--sgqa-accent);color:var(--sgqa-accent)}{on}{color:var(--sgqa-q,inherit)}{reply}{margin-inline-start:40px}',
			),
			8  => array(
				__( 'Speech bubbles', 'shopglut' ),
				__( 'Questions on the left and answers on the right, like a chat.', 'shopglut' ),
				array( 'icon' => 'none', 'faq_open' => 'all' ),
				$acc + array( 'bg' => 'color-mix(in srgb,currentColor 8%,transparent)', 'a' => 'var(--sgqa-on)', 'r' => '18px', 'gap' => '20px', 'pad' => '12px' ),
				'{item}{border:0;padding:0;margin-bottom:var(--sgqa-gap)}{sum},{q}{box-sizing:border-box;width:fit-content;max-width:86%;margin:0;padding:var(--sgqa-pad) calc(var(--sgqa-pad) + 6px);border-radius:var(--sgqa-r) var(--sgqa-r) var(--sgqa-r) 4px;background:var(--sgqa-bg)}{on}{color:var(--sgqa-q,inherit)}{ans},{a}{box-sizing:border-box;width:fit-content;max-width:86%;margin:8px 0 0 auto;padding:var(--sgqa-pad) calc(var(--sgqa-pad) + 6px);border-radius:var(--sgqa-r) var(--sgqa-r) 4px var(--sgqa-r);background:var(--sgqa-accent);opacity:1}{ans} a,{a} a{color:inherit;text-decoration:underline}{ans}>:last-child{margin-bottom:0}{qm},{am}{display:none}{reply}{margin:6px 4px 0}',
			),
			9  => array(
				__( 'Numbered', 'shopglut' ),
				__( 'A large number before every question.', 'shopglut' ),
				array( 'icon' => 'plus-light' ),
				$acc + $line + array( 'pad' => '16px' ),
				$rule . '{box}{counter-reset:sgqa}{item}{counter-increment:sgqa}{num}::before,{qm}::before{content:counter(sgqa,decimal-leading-zero);flex:none;min-width:36px;color:var(--sgqa-accent);font-size:22px;font-weight:700;line-height:1.1;font-variant-numeric:tabular-nums}{num}{justify-content:flex-start;gap:14px}{num}::after{margin-inline-start:auto}.sg-qa-side-start{num}::after{margin-inline-start:0}{qm}{flex:none;min-width:36px;font-size:0}{am}{display:none}{q}{display:flex;gap:14px}{body}{display:block;flex:1}{ans},{a},{reply}{margin-inline-start:50px}',
			),
			10 => array(
				__( 'Dashed', 'shopglut' ),
				__( 'Dashed boxes; the open one gets a solid border in your color.', 'shopglut' ),
				array( 'icon' => 'circle' ),
				$acc + array( 'line' => 'color-mix(in srgb,currentColor 28%,transparent)', 'r' => '10px', 'gap' => '10px', 'pad' => '14px' ),
				'{item}{border:2px dashed var(--sgqa-line);border-radius:var(--sgqa-r);background:var(--sgqa-bg);padding:var(--sgqa-pad) calc(var(--sgqa-pad) + 4px);margin-bottom:var(--sgqa-gap)}{open}{border-style:solid;border-color:var(--sgqa-accent)}',
			),
			11 => array(
				__( 'Editorial', 'shopglut' ),
				__( 'Large serif questions with plenty of space, like a magazine.', 'shopglut' ),
				array( 'icon' => 'plus-light' ),
				$line + array( 'pad' => '22px' ),
				$rule . '{sum},{text}{font-family:Georgia,"Times New Roman",serif;font-size:var(--sgqa-qs,1.4em);font-weight:400;line-height:1.35}{qm},{am}{display:none}{ans},{a}{max-width:62ch;margin-inline-start:0;padding-top:12px;line-height:1.75;opacity:.82}',
			),
			12 => array(
				__( 'Tinted header', 'shopglut' ),
				__( 'Boxes with the question on a strip in a tint of your color.', 'shopglut' ),
				array( 'icon' => 'chevron-bold' ),
				$acc + array( 'line' => 'color-mix(in srgb,var(--sgqa-accent) 30%,transparent)', 'r' => '8px', 'gap' => '12px', 'pad' => '13px' ),
				'{item}{overflow:hidden;border:1px solid var(--sgqa-line);border-radius:var(--sgqa-r);background:var(--sgqa-bg);padding:0;margin-bottom:var(--sgqa-gap)}{sum},{q}{margin:0;padding:var(--sgqa-pad) 18px;background:color-mix(in srgb,var(--sgqa-accent) 13%,transparent)}{on}{color:var(--sgqa-q,inherit)}{ans},{a}{margin:0;padding:var(--sgqa-pad) 18px}{reply}{margin:0 18px var(--sgqa-pad)}',
			),
			13 => array(
				__( 'Compact', 'shopglut' ),
				__( 'Small text and tight lines, for stores with many questions.', 'shopglut' ),
				array( 'icon' => 'caret', 'icon_side' => 'start', 'q_size' => 14, 'a_size' => 13, 'per_page' => 10 ),
				$acc + array( 'pad' => '4px' ),
				'{item}{border:0;background:var(--sgqa-bg);padding:var(--sgqa-pad) 0}{q}{margin:0}{a}{margin:2px 0 0 1.6em}{ans}{padding:3px 0 6px 1.6em;line-height:1.5}{reply}{margin-inline-start:1.6em;font-size:12px}',
			),
			14 => array(
				__( 'One frame', 'shopglut' ),
				__( 'All questions inside a single rounded frame.', 'shopglut' ),
				array( 'icon' => 'chevron-circle' ),
				$box + array( 'r' => '16px', 'pad' => '15px' ),
				'{box}{box-sizing:border-box;padding:calc(var(--sgqa-pad) + 5px) calc(var(--sgqa-pad) + 9px);border:1px solid var(--sgqa-line);border-radius:var(--sgqa-r);background:var(--sgqa-bg)}{item}{border-bottom:1px solid var(--sgqa-line);padding:var(--sgqa-pad) 0}',
			),
			15 => array(
				__( 'Centered section', 'shopglut' ),
				__( 'A section of its own below the product, in a narrow centered column.', 'shopglut' ),
				array( 'position' => 'after_summary', 'width' => 760, 'icon' => 'plus-close-circle' ),
				$acc + $line + array( 'pad' => '18px' ),
				$rule . '{box}{margin-inline:auto}{sum},{text}{font-size:var(--sgqa-qs,1.12em);font-weight:600}{search}{border-radius:99px;padding:12px 20px;text-align:center}{qm}{display:none}{a}{margin-inline-start:0}{form}{text-align:center}.sg-qa-placed:has(.sg-qa-t15)>h2{text-align:center}',
			),
		);
		// ShopGlut Pro: names only, the values and CSS come with it.
		foreach ( array(
			16 => array( __( 'Glow', 'shopglut' ), __( 'The open card glows in your color.', 'shopglut' ) ),
			17 => array( __( 'Side bar', 'shopglut' ), __( 'A thick bar at the side that takes your color when open.', 'shopglut' ) ),
			18 => array( __( 'Solid header', 'shopglut' ), __( 'The open question becomes a solid bar in your color.', 'shopglut' ) ),
			19 => array( __( 'Zoom', 'shopglut' ), __( 'Cards that grow a little under the pointer.', 'shopglut' ) ),
			20 => array( __( 'Gradient header', 'shopglut' ), __( 'White questions on a two-color gradient.', 'shopglut' ) ),
			21 => array( __( 'Glass', 'shopglut' ), __( 'Frosted cards on a soft colored background.', 'shopglut' ) ),
			22 => array( __( 'Neon', 'shopglut' ), __( 'Glowing outlines on a dark panel.', 'shopglut' ) ),
			23 => array( __( 'Midnight', 'shopglut' ), __( 'Calm dark cards on a deep blue panel.', 'shopglut' ) ),
			24 => array( __( 'Timeline', 'shopglut' ), __( 'Questions along a line, each with a dot.', 'shopglut' ) ),
			25 => array( __( 'Ticket', 'shopglut' ), __( 'Tickets with punched sides and a tear line above the answer.', 'shopglut' ) ),
			26 => array( __( 'Sticky notes', 'shopglut' ), __( 'Colored paper notes in two columns.', 'shopglut' ) ),
			27 => array( __( 'Two-column board', 'shopglut' ), __( 'Open question cards side by side.', 'shopglut' ) ),
			28 => array( __( 'Messenger', 'shopglut' ), __( 'A chat window with tailed bubbles.', 'shopglut' ) ),
			29 => array( __( 'Notebook', 'shopglut' ), __( 'Ruled paper with a red margin line.', 'shopglut' ) ),
			30 => array( __( 'Hard shadow', 'shopglut' ), __( 'Thick outlines with a solid offset shadow.', 'shopglut' ) ),
			31 => array( __( 'Soft raised', 'shopglut' ), __( 'Shapes pressed out of the page with two soft shadows.', 'shopglut' ) ),
			32 => array( __( 'Gradient border', 'shopglut' ), __( 'A two-color border around every card.', 'shopglut' ) ),
			33 => array( __( 'Magazine', 'shopglut' ), __( 'Huge numbers and serif questions between strong rules.', 'shopglut' ) ),
			34 => array( __( 'Split', 'shopglut' ), __( 'The question on the left, its answer on the right.', 'shopglut' ) ),
			35 => array( __( 'Code window', 'shopglut' ), __( 'A dark window with three dots and typewriter text.', 'shopglut' ) ),
		) as $n => $name ) {
			$list[ $n ] = array( $name[0], $name[1], array(), array(), '' );
		}
		return $list;
	}

	/** The accent of the page: of a ShopGlut page design or Woo Theme, where there is one. */
	public static function accent() {
		$hex = function_exists( 'sgwt_data' ) ? (string) sanitize_hex_color( (string) ( sgwt_data()['colors']['accent'] ?? '' ) ) : '';
		return 'var(--acc,var(--accent,' . ( $hex ? $hex : '#2271b1' ) . '))';
	}

	/** Number of a layout's template. */
	public static function number( $layout ) {
		return (int) preg_replace( '/\D/', '', (string) ( $layout['template'] ?? '' ) );
	}

	/** Starting values of a layout's template. */
	public static function preset( $layout ) {
		return (array) ( self::defs()[ self::number( $layout ) ][2] ?? array() );
	}

	/** Whether the CSS of a template uses a variable, so its setting changes something. */
	public static function uses( $n, $var ) {
		return false !== strpos( (string) ( self::defs()[ $n ][4] ?? '' ), '--sgqa-' . $var . ')' );
	}

	/** A template's own size as a number: the hint in an empty field. */
	public static function own_size( $n, $var ) {
		return preg_match( '/^(\d+)px$/', (string) ( self::defs()[ $n ][3][ $var ] ?? '0px' ), $m ) ? $m[1] : '';
	}

	/* ---------- Values ---------- */

	/**
	 * Values of a layout: the template's, and what was changed. On the editor's demo also the shared ones not saved yet.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function values( $layout ) {
		$out = self::preset( $layout );
		foreach ( array_keys( self::GROUPS + self::SHARED ) as $group ) {
			$out = array_merge( $out, (array) ( $layout['settings'][ $group ] ?? array() ) );
		}
		return $out;
	}

	/**
	 * The template in use on this page: number, values. Pages that are not a product use the one for all products.
	 *
	 * @return array array( number (0: none), values ).
	 */
	public static function current() {
		static $cache = array();
		$layout = ShopGlut_Product_Qa_Preview::layout();
		$id     = ! $layout && did_action( 'wp' ) && function_exists( 'is_product' ) && is_product() ? (int) get_queried_object_id() : 0;
		if ( ! isset( $cache[ $id ] ) ) {
			$layout = $layout ? $layout : shopglut_get_active_layout( self::MODULE, array( 'product_id' => $id ) );
			$found  = $layout ? array( self::number( $layout ), self::values( $layout ) ) : array( 0, array() );
			if ( ! did_action( 'init' ) ) {
				return $found;
			}
			$cache[ $id ] = $found;
		}
		return $cache[ $id ];
	}

	/** What the shared settings are until they are changed. */
	public static function shared_defaults() {
		return array(
			'ask_who'        => 'anyone',
			'answer_who'     => 'nobody',
			'login_url'      => '',
			'moderate'       => 1,
			'consent'        => 0,
			'consent_text'   => __( 'I have read and agree to the Terms and Conditions and Privacy Policy.', 'shopglut' ),
			'votes'          => 1,
			'question_votes' => 1,
			'question_down'  => 0,
			'faq_votes'      => 0,
			'faq_comments'   => 0,
			'badge'          => __( 'Store answer', 'shopglut' ),
			'verified_mark'  => 1,
			'verified_label' => __( 'Verified buyer', 'shopglut' ),
			'notify'         => 1,
			'answer_email'   => 1,
			'update_email'   => 0,
			'mail_subject'   => __( 'Your question about {product} was answered', 'shopglut' ),
			'mail_body'      => __( "Hello {name},\n\nYou asked about {product}:\n{question}\n\nAnswer:\n{answer}\n\n{link}", 'shopglut' ),
			'mail_bcc'       => '',
			'mail_color'     => '#2271b1',
		);
	}

	/**
	 * A setting of the module: from the template in use, or a shared one that was never saved.
	 *
	 * @param mixed  $value  Value.
	 * @param string $module Module ID.
	 * @param string $key    Setting.
	 * @return mixed
	 */
	public static function setting( $value, $module, $key ) {
		if ( self::MODULE !== $module ) {
			return $value;
		}
		$shared = self::shared_defaults();
		if ( array_key_exists( $key, $shared ) || in_array( $key, array_merge( ...array_values( self::SHARED ) ), true ) ) {
			$layout = ShopGlut_Product_Qa_Preview::layout();
			$draft  = $layout ? self::values( $layout ) : array();
			if ( array_key_exists( $key, $draft ) ) {
				return $draft[ $key ];
			}
			return array_key_exists( $key, (array) get_option( self::option(), array() ) ) ? $value : ( $shared[ $key ] ?? $value );
		}
		if ( ! in_array( $key, array_merge( ...array_values( self::GROUPS ) ), true ) ) {
			return $value;
		}
		$values = self::current()[1];
		return array_key_exists( $key, $values ) ? $values[ $key ] : $value;
	}

	/** Give the Customize screen the shared settings with the template's own. */
	public static function read( $settings, $layout ) {
		if ( self::MODULE !== ( $layout['module'] ?? '' ) ) {
			return $settings;
		}
		$settings = (array) $settings;
		$stored   = (array) get_option( self::option(), array() ) + self::shared_defaults();
		foreach ( self::SHARED as $group => $keys ) {
			$settings[ $group ] = array_intersect_key( $stored, array_flip( $keys ) );
		}
		return $settings;
	}

	/**
	 * Store the shared settings in the module's option, and with the template only what differs from how it came, so
	 * Reset and "customized" are right.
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
		$shared = array();
		foreach ( array_keys( self::SHARED ) as $group ) {
			foreach ( (array) ( $values[ $group ] ?? array() ) as $key => $value ) {
				$shared[ $key ] = is_bool( $value ) ? (int) $value : $value;
			}
			unset( $values[ $group ] );
		}
		if ( $shared ) {
			update_option( self::option(), $shared + (array) get_option( self::option(), array() ) );
		}
		$plain = static function ( $value ) {
			return is_bool( $value ) ? (string) (int) $value : ( is_scalar( $value ) ? strtolower( (string) $value ) : '' );
		};
		foreach ( ShopGlut_Product_Qa_Fields::sections( $layout ) as $section ) {
			$group = $section['id'];
			if ( ! isset( self::GROUPS[ $group ], $values[ $group ] ) || ! is_array( $values[ $group ] ) ) {
				continue;
			}
			foreach ( end( $section['fields'] )['fields'] as $field ) {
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

	/** The Settings tab and the Customize screen each save their part of the option: what the other one has stays. */
	public static function keep( $new, $old ) {
		return ! self::$raw && is_array( $new ) && is_array( $old ) ? $new + $old : $new;
	}

	/** Store the option exactly as given. */
	public static function put_option( $values ) {
		self::$raw = true;
		update_option( self::option(), $values );
		self::$raw = false;
	}

	/* ---------- Look ---------- */

	/** Class of the template in use, '' when there is none. */
	public static function css_class() {
		$n = self::current()[0];
		return $n ? 'sg-qa-t' . $n : '';
	}

	/** Declarations of the colors and sizes that were changed, for the wrapper. */
	public static function own_vars() {
		$values = self::current()[1];
		$out    = '';
		foreach ( self::VARS as $key => $var ) {
			$value = $values[ $key ] ?? '';
			if ( '_color' === substr( $key, -6 ) ) {
				$value = self::color( $value );
			} else {
				$value = is_numeric( $value ) ? min( 200, absint( $value ) ) . 'px' : '';
			}
			$out .= '' === $value ? '' : '--sgqa-' . $var . ':' . $value . ';';
		}
		return $out;
	}

	/** A color as the color field gives it: #hex or rgba(), else ''. */
	public static function color( $value ) {
		$value = trim( (string) $value );
		return preg_match( '/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*[\d.]+\s*)?\)$/i', $value ) ? $value : (string) sanitize_hex_color( $value );
	}

	/** Text color on a color: black or white, whichever reads better. */
	public static function on_color( $hex ) {
		if ( preg_match_all( '/\d+/', $hex, $rgb ) && 'r' === strtolower( $hex[0] ) ) {
			$hex = vsprintf( '#%02x%02x%02x', array_map( static function ( $part ) {
				return min( 255, (int) $part );
			}, array_slice( $rgb[0], 0, 3 ) ) );
		}
		$hex = 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
		return 0.299 * hexdec( substr( $hex, 1, 2 ) ) + 0.587 * hexdec( substr( $hex, 3, 2 ) ) + 0.114 * hexdec( substr( $hex, 5, 2 ) ) > 160 ? '#111' : '#fff';
	}

	/** Style sheet of the template in use. */
	public static function css() {
		$n   = self::current()[0];
		$def = self::defs()[ $n ] ?? null;
		if ( ! $def || '' === $def[4] ) {
			return '';
		}
		$letter = static function ( $text ) {
			return '"' . preg_replace( '/[^\p{L}\p{N}]/u', '', $text ) . '"';
		};
		$box    = '.sg-qa.sg-qa-t' . $n;
		$vars   = '';
		foreach ( $def[3] + array( 'on' => 'var(--on-accent,#fff)', 'bg' => 'transparent', 'line' => 'currentColor', 'r' => '0px', 'gap' => '0px', 'pad' => '10px', 'ql' => $letter( __( 'Q:', 'shopglut' ) ), 'al' => $letter( __( 'A:', 'shopglut' ) ) ) as $key => $value ) {
			$vars .= '--sgqa-' . $key . ':' . $value . ';';
		}
		return $box . '{' . $vars . '}' . self::draw( $def[4], $box );
	}

	/** Replace the selector tokens. A class before a token (".sg-qa-side-start{sum}") is one of the wrapper. */
	private static function draw( $css, $box ) {
		$parts = array(
			'item'   => ' .sg-qa-item',
			'faq'    => ' .sg-qa-faq',
			'sum'    => ' .sg-qa-faq>summary',
			'num'    => ' .sg-qa-faq.sg-qa-item>summary',
			'open'   => ' .sg-qa-faq[open]',
			'on'     => ' .sg-qa-faq[open]>summary',
			'ans'    => ' .sg-qa-faq>.sg-qa-answer',
			'q'      => ' .sg-qa-q',
			'a'      => ' .sg-qa-a',
			'qm'     => ' .sg-qa-q .sg-qa-mark',
			'am'     => ' .sg-qa-a .sg-qa-mark',
			'body'   => ' .sg-qa-body',
			'text'   => ' .sg-qa-text',
			'reply'  => ' .is-question>.sg-qa-reply',
			'form'   => ' .sg-qa-form',
			'search' => ' input.sg-qa-search.sg-qa-search.sg-qa-search[type=search]',
			'faqs'   => ' .sg-qa-faqs',
			'box'    => '',
		);
		return preg_replace_callback(
			'/(\.sg-qa-side-start)?\{(' . implode( '|', array_keys( $parts ) ) . ')\}/',
			static function ( $m ) use ( $parts, $box ) {
				return $box . $m[1] . $parts[ $m[2] ];
			},
			$css
		);
	}

	/* ---------- Settings of before the templates, and backups ---------- */

	/** Move the settings to the template with the look the store had, once. */
	public static function upgrade() {
		if ( get_option( self::MOVED ) || ! add_option( self::MOVED, SHOPGLUT_VERSION ) ) {
			return;
		}
		if ( ShopGlut_Layouts::count( self::MODULE ) ) {
			return;
		}
		$old = get_option( self::option(), array() );
		if ( ! self::apply_flat( is_array( $old ) ? $old : array(), true ) ) {
			delete_option( self::MOVED );
		}
	}

	/** Template a set of flat settings asks for, or ''. */
	private static function template_of( $flat ) {
		$n = isset( $flat['template'] ) && is_scalar( $flat['template'] ) ? self::number( $flat ) : ( self::STYLES[ is_scalar( $flat['layout'] ?? null ) ? (string) $flat['layout'] : '' ] ?? 0 );
		return $n && isset( self::defs()[ $n ] ) && ( $n <= self::FREE || shopglut_is_pro() ) ? 'template' . $n : '';
	}

	/**
	 * Store settings given as one flat list: those of a template in the template, the others in the option.
	 *
	 * @param array $flat    Setting => value; "template", or "layout" of an older version, names the template.
	 * @param bool  $replace The list is the whole option: nothing else stays in it.
	 * @return bool
	 */
	public static function apply_flat( $flat, $replace = false ) {
		// "guests" is a switch of an early version; "everyone" was written by the quick setup and let nobody ask.
		if ( ! isset( $flat['ask_who'] ) && isset( $flat['guests'] ) && ! $flat['guests'] ) {
			$flat['ask_who'] = 'registered';
		}
		if ( 'everyone' === ( $flat['ask_who'] ?? '' ) ) {
			$flat['ask_who'] = 'anyone';
		}
		$mine     = array();
		$template = self::template_of( $flat );
		foreach ( self::GROUPS as $group => $keys ) {
			$found = array_filter( array_intersect_key( $flat, array_flip( $keys ) ), 'is_scalar' );
			if ( $found ) {
				$mine[ $group ] = $found;
			}
			$flat = array_diff_key( $flat, array_flip( $keys ) );
		}
		unset( $flat['template'], $flat['layout'], $flat['guests'] );
		$row = $replace ? null : self::general();
		if ( $replace || $template || $mine ) {
			$template = $template ? $template : ( $row ? $row['template'] : 'template1' );
			$saved    = $row && $template === $row['template'] ? $row : null;
			if ( ! $saved ) {
				foreach ( ShopGlut_Layouts::query( self::MODULE, array( 'per_page' => 200 ) )['items'] as $one ) {
					$saved = $template === $one['template'] && 0 === ShopGlut_Layouts::specificity( $one ) ? $one : $saved;
				}
			}
			$layout   = array( 'module' => self::MODULE, 'template' => $template );
			$settings = array_replace_recursive( $saved ? $saved['settings'] : array(), $mine );
			$settings = self::write( $settings, $layout );
			if ( $saved ) {
				ShopGlut_Layouts::update( $saved['id'], array( 'settings' => $settings, 'status' => 'active' ) );
			} elseif ( ! ShopGlut_Layouts::create( self::MODULE, array( 'name' => self::defs()[ self::number( $layout ) ][0], 'template' => $template, 'status' => 'active', 'settings' => $settings ) ) ) {
				return false;
			}
			if ( $row && $template !== $row['template'] ) {
				ShopGlut_Layouts::update( $row['id'], array( 'status' => 'draft' ) );
			}
		}
		if ( $replace ) {
			if ( false !== get_option( self::option() ) ) {
				self::put_option( $flat );
			}
		} elseif ( $flat ) {
			self::put_option( array_merge( (array) get_option( self::option(), array() ), $flat ) );
		}
		return true;
	}

	/** The active layout for all products, or null. */
	public static function general() {
		return shopglut_get_active_layout( self::MODULE );
	}

	/** Everything that is set, as one flat list for the backup file. */
	public static function flat() {
		$out = (array) get_option( self::option(), array() );
		$row = self::general();
		return $row ? $out + array( 'template' => $row['template'] ) + self::values( $row ) : $out;
	}

	/** The option and the templates as they are, for undo. */
	public static function snapshot() {
		$rows = array();
		foreach ( ShopGlut_Layouts::query( self::MODULE, array( 'per_page' => 200 ) )['items'] as $row ) {
			$rows[ $row['id'] ] = array( 'status' => $row['status'], 'settings' => $row['settings'] );
		}
		return array( 'settings' => get_option( self::option(), array() ), 'layouts' => $rows );
	}

	/** Go back to a snapshot. A template first used after it is switched off. */
	public static function go_back( $snapshot ) {
		self::put_option( (array) ( $snapshot['settings'] ?? array() ) );
		if ( ! isset( $snapshot['layouts'] ) ) {
			return;
		}
		foreach ( ShopGlut_Layouts::query( self::MODULE, array( 'per_page' => 200 ) )['items'] as $row ) {
			ShopGlut_Layouts::update( $row['id'], $snapshot['layouts'][ $row['id'] ] ?? array( 'status' => 'draft' ) );
		}
	}
}
