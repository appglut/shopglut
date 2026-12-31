<?php
/**
 * Custom Fields on the site: places, looks, shortcodes, block and block bindings.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_Display class.
 */
class ShopGlut_Field_Display {

	/** WooCommerce product hooks: place => hook, priority. */
	const HOOKS = array(
		'after_title'   => array( 'woocommerce_single_product_summary', 7 ),
		'after_price'   => array( 'woocommerce_single_product_summary', 12 ),
		'after_excerpt' => array( 'woocommerce_single_product_summary', 22 ),
		'before_cart'   => array( 'woocommerce_before_add_to_cart_form', 9 ),
		'after_cart'    => array( 'woocommerce_after_add_to_cart_form', 15 ),
		'after_meta'    => array( 'woocommerce_single_product_summary', 42 ),
		'after_tabs'    => array( 'woocommerce_after_single_product_summary', 13 ),
	);

	/** @var ShopGlut_Module_Custom_Fields */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_shortcode( 'shopglut_custom_fields', array( $this, 'groups_shortcode' ) );
		add_shortcode( 'shopglut_field', array( $this, 'field_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'init', array( $this, 'blocks' ), 20 );
		add_filter( 'the_content', array( $this, 'content' ), 20 );
		add_filter( 'shopglut_field_text', array( $this, 'other_modules' ), 10, 3 );
		add_filter( 'shopglut_field_label', array( $this, 'other_label' ), 10, 2 );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		foreach ( self::HOOKS as $place => $hook ) {
			add_action(
				$hook[0],
				function () use ( $place ) {
					if ( ! ShopGlut_Slots::held( 'custom-fields' ) ) {
						echo $this->product_place( $place ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in group_html().
					}
				},
				$hook[1]
			);
		}
		add_filter( 'woocommerce_product_tabs', array( $this, 'tabs' ), 25 );
		add_filter( 'woocommerce_display_product_attributes', array( $this, 'spec' ), 20, 2 );
		add_action( 'woocommerce_after_shop_loop_item_title', array( $this, 'card' ), 15 );
		add_filter( 'shopglut_design_card_actions', array( $this, 'design_card' ), 5, 3 );
		add_action( 'woocommerce_archive_description', array( $this, 'archive_top' ), 15 );
		add_action( 'woocommerce_after_shop_loop', array( $this, 'archive_bottom' ), 20 );
	}

	/* ---------------------------------------------------------------------
	 * Looks
	 * ------------------------------------------------------------------- */

	/** The looks of a group: id => label, callback. A callback gets the items and the group, and returns HTML. */
	public static function looks() {
		/**
		 * The looks of a group of fields.
		 *
		 * @param array $looks id => label, callback( items, group ). An item has field, label, html and value.
		 */
		return (array) apply_filters(
			'shopglut_field_looks',
			array(
				'table'  => array( __( 'Spec table', 'shopglut' ), array( __CLASS__, 'look_table' ) ),
				'list'   => array( __( 'Icon list', 'shopglut' ), array( __CLASS__, 'look_list' ) ),
				'badges' => array( __( 'Badge row', 'shopglut' ), array( __CLASS__, 'look_badges' ) ),
				'plain'  => array( __( 'Plain text', 'shopglut' ), array( __CLASS__, 'look_plain' ) ),
			)
		);
	}

	/** Looks of ShopGlut Pro, for the picker of a store without it. */
	public static function pro_looks() {
		return array_diff_key(
			array(
				'cards'     => __( 'Icon cards', 'shopglut' ),
				'columns'   => __( 'Two columns', 'shopglut' ),
				'accordion' => __( 'Accordion', 'shopglut' ),
				'figures'   => __( 'Large figures', 'shopglut' ),
			),
			self::looks()
		);
	}

	/** A value with the mark the variation script looks for. */
	public static function value_html( $item, $tag = 'span', $class = '' ) {
		return '<' . $tag . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' data-sgcf-field="' . esc_attr( $item['field']['name'] ) . '">' . $item['html'] . '</' . $tag . '>';
	}

	public static function look_table( $items ) {
		$out = '';
		foreach ( $items as $item ) {
			$out .= '' === $item['label'] ? '<tr>' . str_replace( '<td ', '<td colspan="2" ', self::value_html( $item, 'td' ) ) . '</tr>' : '<tr><th scope="row">' . esc_html( $item['label'] ) . '</th>' . self::value_html( $item, 'td' ) . '</tr>';
		}
		return '<table class="sgcf-table"><tbody>' . $out . '</tbody></table>';
	}

	public static function look_list( $items ) {
		$out = '';
		foreach ( $items as $item ) {
			$out .= '<li>' . ShopGlut_Field_Types::icon( $item['field']['icon'] ?? 'check' ) . '<span>' . ( '' === $item['label'] ? '' : '<strong>' . esc_html( $item['label'] ) . '</strong> ' ) . self::value_html( $item ) . '</span></li>';
		}
		return '<ul class="sgcf-list">' . $out . '</ul>';
	}

	public static function look_badges( $items ) {
		$out = '';
		foreach ( $items as $item ) {
			// "Vegan: Yes" reads better as "Vegan".
			$only = 'switch' === $item['field']['type'] && '' !== $item['label'] && empty( $item['field']['on_text'] );
			$out .= '<li>' . ( empty( $item['field']['icon'] ) ? '' : ShopGlut_Field_Types::icon( $item['field']['icon'] ) ) . ( $only ? '<span>' . esc_html( $item['label'] ) . '</span>' : ( '' === $item['label'] ? '' : '<span class="sgcf-badge-l">' . esc_html( $item['label'] ) . '</span> ' ) . self::value_html( $item ) ) . '</li>';
		}
		return '<ul class="sgcf-badges">' . $out . '</ul>';
	}

	public static function look_plain( $items ) {
		$out = '';
		foreach ( $items as $item ) {
			$out .= '<div class="sgcf-line">' . ( '' === $item['label'] ? '' : '<strong>' . esc_html( $item['label'] ) . '<span class="sgcf-colon">:</span></strong> ' ) . self::value_html( $item, 'div' ) . '</div>';
		}
		return '<div class="sgcf-lines">' . $out . '</div>';
	}

	/**
	 * What a group shows: its fields that have a value, may be seen, and whose conditions hold.
	 *
	 * @param array $fields Fields.
	 * @param array $values field ID => value.
	 * @return array[]
	 */
	public static function items( $fields, $values ) {
		$out = array();
		foreach ( $fields as $field ) {
			if ( ShopGlut_Field_Types::is_layout( $field['type'] ) || 'yes' !== ( $field['show'] ?? 'yes' ) || ! ShopGlut_Field_Types::can_view( $field ) || ! ShopGlut_Field_Types::condition_met( $field, $values ) ) {
				continue;
			}
			$value = $values[ $field['id'] ] ?? '';
			$html  = ShopGlut_Field_Types::html( $field, $value );
			if ( '' !== $html ) {
				$out[] = array( 'field' => $field, 'label' => empty( $field['nolabel'] ) ? $field['label'] : '', 'html' => $html, 'value' => $value );
			}
		}
		return $out;
	}

	/**
	 * A group with given values.
	 *
	 * @param array $group  Group.
	 * @param array $values field ID => value.
	 * @param array $args   look, title, card (on a shop card).
	 * @return string
	 */
	public function draw( $group, $values, $args = array() ) {
		$items = self::items( $group['fields'], $values );
		if ( ! $items ) {
			return '';
		}
		$card  = ! empty( $args['card'] );
		$looks = self::looks();
		$look  = 'table';
		// The look asked for, the group's own, the template's: the first one this store has.
		foreach ( array( $args['look'] ?? '', $group[ $card ? 'card_look' : 'look' ], $this->module->opt( $card ? 'card_look' : 'look', $card ? 'badges' : 'table' ) ) as $try ) {
			if ( is_string( $try ) && isset( $looks[ $try ] ) ) {
				$look = $try;
				break;
			}
		}
		$title = $args['title'] ?? $group['title'];
		$tag   = (string) $this->module->opt( 'heading_tag', 'h3' );
		$tag   = in_array( $tag, array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p' ), true ) ? $tag : 'h3';
		$this->enqueue( false !== strpos( implode( '', array_column( $items, 'html' ) ), 'sgcf-gallery' ) );
		return '<div class="sgcf ' . ( $card ? 'sgcf-mini' : 'sgcf-t' ) . ' sgcf-look-' . esc_attr( $look ) . '" data-sgcf-group="' . (int) $group['id'] . '">' . ( '' === (string) $title ? '' : '<' . $tag . ' class="sgcf-title">' . esc_html( $title ) . '</' . $tag . '>' ) . call_user_func( $looks[ $look ][1], $items, $group ) . '</div>';
	}

	/** Values of a group. In the editor's demo an empty field gets a sample, so the look can be judged. */
	private static function values( $group, $kind, $id ) {
		$values = ShopGlut_Fields::values( $group['fields'], $kind, $id );
		if ( ShopGlut_Field_Templates::preview() ) {
			foreach ( $group['fields'] as $field ) {
				if ( array_key_exists( $field['id'], $values ) && ShopGlut_Field_Types::is_empty( $values[ $field['id'] ] ) ) {
					$values[ $field['id'] ] = ShopGlut_Field_Types::sample( $field );
				}
			}
		}
		return $values;
	}

	/** A group of an object. */
	public function group_html( $group, $kind, $id, $args = array() ) {
		$html = $this->draw( $group, self::values( $group, $kind, $id ), $args );
		/**
		 * A group of custom fields on the site.
		 *
		 * @param string $html  HTML, '' when nothing is filled in.
		 * @param array  $group Group.
		 * @param string $kind  Kind.
		 * @param mixed  $id    Object ID.
		 */
		return (string) apply_filters( 'shopglut_field_group_html', $html, $group, $kind, $id );
	}

	/* ---------------------------------------------------------------------
	 * Files
	 * ------------------------------------------------------------------- */

	public function register_assets() {
		wp_register_style( 'sg-fields', $this->module->url . 'assets/front.css', array(), SHOPGLUT_VERSION );
		wp_register_script( 'sg-fields', $this->module->url . 'assets/front.js', array(), SHOPGLUT_VERSION, true );
		wp_add_inline_style( 'sg-fields', ShopGlut_Field_Templates::css() );
	}

	public function enqueue( $script = false ) {
		if ( ! wp_style_is( 'sg-fields', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'sg-fields' );
		if ( $script ) {
			wp_enqueue_script( 'sg-fields' );
		}
	}

	/* ---------------------------------------------------------------------
	 * Automatic places
	 * ------------------------------------------------------------------- */

	/** Groups of the current product in a place, as HTML. */
	public function product_place( $place, $product = null ) {
		$product = $product instanceof WC_Product ? $product : ( $GLOBALS['product'] ?? null );
		if ( ! $product instanceof WC_Product || ShopGlut_Design_Modules::hidden( 'custom-fields' ) ) {
			return '';
		}
		$out = '';
		foreach ( ShopGlut_Field_Groups::of( 'product', $product->get_id() ) as $group ) {
			if ( $group['place'] === $place ) {
				$out .= $this->group_html( $group, 'product', $product->get_id() );
			}
		}
		/** Pro: groups of the variations. */
		return $out . (string) apply_filters( 'shopglut_field_place_html', '', $place, $product );
	}

	/** Groups with a tab of their own. */
	public function tabs( $tabs ) {
		global $product;
		if ( ! $product instanceof WC_Product || ShopGlut_Design_Modules::hidden( 'custom-fields' ) || ShopGlut_Theme_Hooks::placed( 'custom-fields' ) ) {
			return $tabs;
		}
		$spec = false;
		foreach ( ShopGlut_Field_Groups::of( 'product', $product->get_id() ) as $group ) {
			if ( 'spec' === $group['place'] ) {
				$spec = $spec || self::items( $group['fields'], self::values( $group, 'product', $product->get_id() ) );
			}
			if ( 'tab' !== $group['place'] ) {
				continue;
			}
			$html = $this->group_html( $group, 'product', $product->get_id(), array( 'title' => '' ) );
			if ( '' !== $html ) {
				$tabs[ 'sg_fields_' . $group['id'] ] = array(
					'title'    => esc_html( '' === $group['title'] ? $group['name'] : $group['title'] ),
					'priority' => 15,
					'callback' => static function () use ( $html ) {
						echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in group_html().
					},
				);
			}
		}
		// WooCommerce leaves this tab out when a product has no attributes, weight or size.
		if ( $spec && ! isset( $tabs['additional_information'] ) ) {
			$tabs['additional_information'] = array( 'title' => __( 'Additional information', 'shopglut' ), 'priority' => 20, 'callback' => 'woocommerce_product_additional_information_tab' );
		}
		return $tabs;
	}

	/** Rows in WooCommerce's own table. */
	public function spec( $rows, $product ) {
		if ( ShopGlut_Design_Modules::hidden( 'custom-fields' ) || $product->is_type( 'variation' ) ) {
			return $rows;
		}
		foreach ( ShopGlut_Field_Groups::of( 'product', $product->get_id() ) as $group ) {
			if ( 'spec' !== $group['place'] ) {
				continue;
			}
			foreach ( self::items( $group['fields'], self::values( $group, 'product', $product->get_id() ) ) as $item ) {
				$this->enqueue( false !== strpos( $item['html'], 'sgcf-gallery' ) );
				$rows[ 'sgcf_' . $item['field']['name'] ] = array( 'label' => esc_html( '' === $item['label'] ? $item['field']['label'] : $item['label'] ), 'value' => self::value_html( $item, 'div', 'sgcf-inline' ) );
			}
		}
		return $rows;
	}

	/** Groups that show on product cards. */
	public function card_html( $product ) {
		if ( ! $product instanceof WC_Product || ShopGlut_Design_Modules::hidden( 'custom-fields' ) ) {
			return '';
		}
		$out = '';
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( $group['card'] && 'product' === $group['on'] && ShopGlut_Field_Groups::matches( $group, 'product', $product->get_id() ) ) {
				$out .= $this->group_html( $group, 'product', $product->get_id(), array( 'card' => true, 'title' => '' ) );
			}
		}
		// The whole card is a link: links, buttons and players inside it would break it apart.
		$out = preg_replace( array( '#<(iframe|button|video|audio)\b.*?</\1>#is', '#</?a\b[^>]*>#i' ), '', $out );
		return $out ? '<div class="sgcf-on-card">' . $out . '</div>' : '';
	}

	/** WooCommerce's own product cards. */
	public function card() {
		if ( ! ShopGlut_Slots::held( 'custom-fields' ) ) {
			echo $this->card_html( $GLOBALS['product'] ?? null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in group_html().
		}
	}

	/** Product cards of a page design. */
	public function design_card( $html, $product, $view ) {
		return $view->has_slot( 'card_custom_fields' ) ? $html . $this->card_html( $product ) : $html;
	}

	/** Groups of the category, tag or brand on screen. */
	public function term_place( $place ) {
		$term = is_tax() || is_category() || is_tag() ? get_queried_object() : null;
		if ( ! $term instanceof WP_Term || is_paged() || ShopGlut_Theme_Hooks::placed( 'custom-fields' ) ) {
			return '';
		}
		$out = '';
		foreach ( ShopGlut_Field_Groups::of( 'term', $term->term_id, $term->taxonomy ) as $group ) {
			if ( $group['place'] === $place ) {
				$out .= $this->group_html( $group, 'term', $term->term_id );
			}
		}
		return $out;
	}

	public function archive_top() {
		echo $this->term_place( 'archive_top' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in group_html().
	}

	public function archive_bottom() {
		echo $this->term_place( 'archive_bottom' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in group_html().
	}

	/** Above or under the content of a post or page. */
	public function content( $content ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || is_singular( 'product' ) || get_the_ID() !== get_queried_object_id() || post_password_required() || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}
		$id    = get_the_ID();
		$above = '';
		$below = '';
		foreach ( ShopGlut_Field_Groups::of( 'post', $id, (string) get_post_type( $id ) ) as $group ) {
			if ( 'before_content' === $group['place'] ) {
				$above .= $this->group_html( $group, 'post', $id );
			} elseif ( 'after_content' === $group['place'] ) {
				$below .= $this->group_html( $group, 'post', $id );
			}
		}
		return $above . $content . $below;
	}

	/* ---------------------------------------------------------------------
	 * Shortcodes and blocks
	 * ------------------------------------------------------------------- */

	/** The object a shortcode asks for, when the visitor may read it. */
	private static function shortcode_target( $atts ) {
		$object = '' !== (string) $atts['from'] ? $atts['from'] : $atts['id'];
		$target = ShopGlut_Fields::target( $object );
		return $target && ShopGlut_Fields::readable( $target[0], $target[1] ) ? $target : null;
	}

	/**
	 * [shopglut_custom_fields group="" look="" title="" id="" from=""]: a group, or every group of the product.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function groups_shortcode( $atts ) {
		$given  = (array) $atts;
		$atts   = shortcode_atts( array( 'group' => '', 'look' => '', 'title' => null, 'id' => '', 'from' => '' ), $given, 'shopglut_custom_fields' );
		$target = self::shortcode_target( $atts );
		if ( ! $target ) {
			return '';
		}
		$out  = '';
		$args = array( 'look' => sanitize_key( (string) $atts['look'] ) ) + ( null === $atts['title'] ? array() : array( 'title' => $atts['title'] ) );
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( '' !== (string) $atts['group'] && (string) $group['id'] !== (string) $atts['group'] && $group['slug'] !== (string) $atts['group'] ) {
				continue;
			}
			$fits = 'options' === $target[0] ? 'options' === $group['on'] : ShopGlut_Field_Groups::matches( $group, $target[0], $target[1], $target[2] );
			if ( $fits ) {
				$out .= $this->group_html( $group, $target[0], $target[1], $args );
			}
		}
		return $out;
	}

	/**
	 * [shopglut_field name="" id="" from="" label="no" before="" after="" fallback="" as="html"]: one field.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function field_shortcode( $atts ) {
		$atts   = shortcode_atts( array( 'name' => '', 'id' => '', 'from' => '', 'label' => 'no', 'before' => '', 'after' => '', 'fallback' => '', 'as' => 'html' ), (array) $atts, 'shopglut_field' );
		$target = self::shortcode_target( $atts );
		$field  = $target ? ShopGlut_Fields::find( (string) $atts['name'], $target[0], $target[1], $target[2] ) : null;
		$html   = '';
		if ( $field && ShopGlut_Field_Types::can_view( $field ) ) {
			$value = ShopGlut_Fields::value( $field, $target[0], $target[1] );
			$html  = 'text' === $atts['as'] ? esc_html( ShopGlut_Field_Types::text( $field, $value ) ) : ShopGlut_Field_Types::html( $field, $value );
		}
		if ( '' === $html ) {
			return wp_kses_post( $atts['fallback'] );
		}
		if ( 'text' !== $atts['as'] ) {
			$this->enqueue( false !== strpos( $html, 'sgcf-gallery' ) );
			$block = preg_match( '/<(div|dl|table|ul|p|details|section)\b/', $html );
			$html  = self::value_html( array( 'field' => $field, 'html' => $html ), $block ? 'div' : 'span', 'sgcf-inline' );
		}
		return wp_kses_post( $atts['before'] ) . ( 'yes' === $atts['label'] ? '<strong>' . esc_html( $field['label'] ) . ':</strong> ' : '' ) . $html . wp_kses_post( $atts['after'] );
	}

	/** Two server rendered blocks, and fields as a source for the text, link and picture of core blocks. */
	public function blocks() {
		wp_register_script( 'sg-fields-blocks', $this->module->url . 'assets/blocks.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ), SHOPGLUT_VERSION, true );
		wp_register_style( 'sg-fields', $this->module->url . 'assets/front.css', array(), SHOPGLUT_VERSION );
		$styles = (array) apply_filters( 'shopglut_field_block_styles', array( 'sg-fields' ) );
		$string = static function ( $default = '' ) {
			return array( 'type' => 'string', 'default' => $default );
		};
		register_block_type(
			'shopglut/custom-fields',
			array(
				'api_version'     => 3,
				'editor_script'   => 'sg-fields-blocks',
				'editor_style_handles' => $styles,
				'uses_context'    => array( 'postId' ),
				'attributes'      => array( 'group' => $string(), 'look' => $string(), 'objectId' => $string() ),
				'render_callback' => function ( $atts, $content, $block ) {
					return $this->groups_shortcode( array( 'group' => $atts['group'], 'look' => $atts['look'], 'id' => self::block_object( $atts, $block ) ) );
				},
			)
		);
		register_block_type(
			'shopglut/custom-field',
			array(
				'api_version'     => 3,
				'editor_script'   => 'sg-fields-blocks',
				'editor_style_handles' => $styles,
				'uses_context'    => array( 'postId' ),
				'attributes'      => array( 'name' => $string(), 'label' => array( 'type' => 'boolean', 'default' => false ), 'objectId' => $string() ),
				'render_callback' => function ( $atts, $content, $block ) {
					return $this->field_shortcode( array( 'name' => $atts['name'], 'label' => $atts['label'] ? 'yes' : 'no', 'id' => self::block_object( $atts, $block ) ) );
				},
			)
		);
		add_action( 'enqueue_block_editor_assets', array( $this, 'block_data' ) );
		if ( function_exists( 'register_block_bindings_source' ) ) {
			register_block_bindings_source(
				'shopglut/custom-field',
				array(
					'label'              => __( 'ShopGlut custom field', 'shopglut' ),
					'uses_context'       => array( 'postId' ),
					'get_value_callback' => array( $this, 'binding' ),
				)
			);
		}
	}

	/** The object of a block: typed, else the post it stands in. */
	private static function block_object( $atts, $block ) {
		return '' !== $atts['objectId'] ? $atts['objectId'] : (string) ( $block instanceof WP_Block ? ( $block->context['postId'] ?? '' ) : '' );
	}

	/** Lists for the block settings. */
	public function block_data() {
		$groups = array( array( 'value' => '', 'label' => __( 'Every group of the product', 'shopglut' ) ) );
		$fields = array( array( 'value' => '', 'label' => __( 'Choose a field', 'shopglut' ) ) );
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			$groups[] = array( 'value' => (string) $group['id'], 'label' => $group['name'] );
			foreach ( $group['fields'] as $field ) {
				if ( '' !== $field['name'] && 'no' !== ( $field['show'] ?? 'yes' ) ) {
					$fields[] = array( 'value' => $field['name'], 'label' => $group['name'] . ' › ' . $field['label'] );
				}
			}
		}
		$looks = array( array( 'value' => '', 'label' => __( 'As set on the group or template', 'shopglut' ) ) );
		foreach ( self::looks() as $id => $look ) {
			$looks[] = array( 'value' => $id, 'label' => $look[0] );
		}
		wp_localize_script( 'sg-fields-blocks', 'sgFieldBlocks', compact( 'groups', 'fields', 'looks' ) );
		$this->enqueue();
	}

	/** Value for a core block: {"source":"shopglut/custom-field","args":{"key":"material"}}. */
	public function binding( $args, $block, $attribute ) {
		$target = ShopGlut_Fields::target( $args['id'] ?? ( $block->context['postId'] ?? null ) );
		$field  = $target && ShopGlut_Fields::readable( $target[0], $target[1] ) ? ShopGlut_Fields::find( (string) ( $args['key'] ?? '' ), $target[0], $target[1], $target[2] ) : null;
		if ( ! $field || ! ShopGlut_Field_Types::can_view( $field ) ) {
			return null;
		}
		$value = ShopGlut_Fields::value( $field, $target[0], $target[1] );
		if ( 'url' === $attribute ) {
			$one = is_array( $value ) ? ( $value['url'] ?? reset( $value ) ) : $value;
			$url = in_array( $field['type'], array( 'image', 'gallery', 'file' ), true ) ? wp_get_attachment_url( (int) $one ) : ( is_array( $one ) ? ( $one['url'] ?? '' ) : $one );
			return $url ? esc_url( $url ) : null;
		}
		return 'content' === $attribute ? ShopGlut_Field_Types::html( $field, $value ) : ShopGlut_Field_Types::text( $field, $value );
	}

	/** The label of a field, for a heading of another module. */
	public function other_label( $label, $key ) {
		$field = ShopGlut_Fields::find( (string) $key, 'product', 0, 'product' );
		return $field ? $field['label'] : $label;
	}

	/**
	 * A custom field another module is about to print (Product Table, Product Tabs, Comparison, Shop Filters):
	 * labels instead of stored values, and nothing for a private field.
	 *
	 * @param string $text Text of the stored value.
	 * @param string $key  Meta key.
	 * @param int    $id   Product ID.
	 * @return string Plain text.
	 */
	public function other_modules( $text, $key, $id ) {
		$field = ShopGlut_Fields::find( (string) $key, 'product', (int) $id, 'product' );
		if ( ! $field ) {
			return $text;
		}
		return ShopGlut_Field_Types::can_view( $field ) ? ShopGlut_Field_Types::text( $field, ShopGlut_Fields::value( $field, 'product', (int) $id ) ) : '';
	}
}
