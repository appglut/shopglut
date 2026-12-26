<?php
/**
 * Custom Fields: filling in the fields. The boxes on product, post and category screens, their inputs and saving.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_Forms class.
 */
class ShopGlut_Field_Forms {

	const NONCE = 'sgcf_save';

	/** Hooks of the admin screens. */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'boxes' ), 30, 2 );
		add_action( 'save_post', array( $this, 'save_post' ), 30, 2 );
		add_action( 'admin_init', array( $this, 'screens' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_sgcf_search', array( $this, 'search' ) );
		add_action( 'pre_get_posts', array( $this, 'sort' ) );
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------- */

	/** Load the script and styles where groups can show. */
	public function assets() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		if ( 'edit' === $screen->base || false !== strpos( $screen->id, 'wc-orders' ) ) {
			// WooCommerce fixes the column widths, so a column without one shrinks to nothing.
			wp_add_inline_style( 'common', '.wp-list-table th[class*="column-sgcf_"],.wp-list-table th[class*="column-sgfield_"]{width:90px}.wp-list-table td[class*="column-sgcf_"],.wp-list-table td[class*="column-sgfield_"]{overflow-wrap:break-word}' );
			return;
		}
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( ( 'post' === $screen->base && ( 'product' === $group['on'] ? 'product' === $screen->post_type : in_array( $screen->post_type, $group['on_types'], true ) ) ) || ( in_array( $screen->base, array( 'term', 'edit-tags' ), true ) && in_array( $screen->taxonomy, $group['on_types'], true ) ) ) {
				self::enqueue();
				return;
			}
		}
	}

	/** Script and styles of the inputs. */
	public static function enqueue( $front = false ) {
		$url = plugins_url( 'assets/', __DIR__ );
		if ( ! $front ) {
			wp_enqueue_media();
			wp_enqueue_editor();
		}
		wp_enqueue_style( 'sg-fields-edit', $url . 'edit.css', array(), SHOPGLUT_VERSION );
		wp_enqueue_script( 'sg-fields-edit', $url . 'edit.js', array( 'jquery' ), SHOPGLUT_VERSION, true );
		wp_localize_script(
			'sg-fields-edit',
			'sgFields',
			array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'nonce'    => $front ? '' : wp_create_nonce( 'sgcf_search' ),
				'pick'     => __( 'Choose', 'shopglut' ),
				'remove'   => __( 'Remove', 'shopglut' ),
				'none'     => __( 'Nothing found.', 'shopglut' ),
				'required' => __( 'Fill in this field.', 'shopglut' ),
				'invalid'  => __( 'This value is not valid.', 'shopglut' ),
				'up'       => __( 'Move up', 'shopglut' ),
				'down'     => __( 'Move down', 'shopglut' ),
				/* translators: %d: number. */
				'atMost'   => __( 'At most %d.', 'shopglut' ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Boxes
	 * ------------------------------------------------------------------- */

	/** Groups that may show on an edit screen; the script then follows category and type changes. */
	private static function possible( $kind, $id, $type ) {
		return array_filter(
			ShopGlut_Field_Groups::all(),
			static function ( $group ) use ( $kind, $id, $type ) {
				return ShopGlut_Field_Groups::fits( $group, $kind, $type ) && self::live_rules( $group, $kind, $id );
			}
		);
	}

	/**
	 * The rules of a group for the script: each with its answer now, and term lists with their children. Null when a
	 * rule that cannot change on the screen (the role, the page itself) already says no.
	 *
	 * @param array  $group Group.
	 * @param string $kind  Kind.
	 * @param int    $id    Object ID.
	 * @return array[]|null
	 */
	private static function live_rules( $group, $kind, $id ) {
		if ( ! $group['rules'] ) {
			return array( array() );
		}
		$out = array();
		foreach ( $group['rules'] as $all ) {
			$rules = array();
			foreach ( $all as $rule ) {
				$now = ShopGlut_Field_Groups::rule_holds( $rule, $kind, $id );
				if ( ! $now && in_array( $rule['param'], array( 'role', 'product', 'post' ), true ) ) {
					continue 2;
				}
				$value = $rule['value'];
				if ( 0 === strpos( $rule['param'], 'tax:' ) ) {
					$taxonomy = substr( $rule['param'], 4 );
					foreach ( is_taxonomy_hierarchical( $taxonomy ) ? $rule['value'] : array() as $term_id ) {
						$children = get_term_children( (int) $term_id, $taxonomy );
						$value    = array_merge( $value, is_wp_error( $children ) ? array() : array_map( 'strval', $children ) );
					}
				}
				$rules[] = array( 'param' => $rule['param'], 'op' => $rule['op'], 'value' => array_values( array_unique( $value ) ), 'now' => $now );
			}
			$out[] = $rules;
		}
		return $out ? $out : null;
	}

	/** Meta boxes of a product, post or page. */
	public function boxes( $post_type, $post = null ) {
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$kind = 'product' === $post_type ? 'product' : 'post';
		foreach ( self::possible( $kind, $post->ID, $post_type ) as $group ) {
			add_meta_box(
				'sgcf-' . $group['id'],
				esc_html( $group['name'] ),
				static function ( $post ) use ( $group, $kind ) {
					self::render( $group, $kind, $post->ID );
				},
				$post_type,
				$group['box'],
				'default'
			);
		}
	}

	/**
	 * Print a group's inputs.
	 *
	 * @param array  $group Group.
	 * @param string $kind  Kind.
	 * @param mixed  $id    Object ID (0 for a new term).
	 * @param string $base  First part of the input names.
	 * @param bool   $with_nonce Whether to print the nonce; not when WooCommerce's own form has one.
	 */
	public static function render( $group, $kind, $id, $base = 'sgcf', $with_nonce = true ) {
		static $nonce = array();
		if ( $with_nonce && empty( $nonce[ $base ] ) ) {
			$nonce[ $base ] = true;
			wp_nonce_field( self::NONCE, $base . '_nonce', false );
		}
		$values = ShopGlut_Fields::values( $group['fields'], $kind, $id );
		$rules  = (array) self::live_rules( $group, $kind, $id );
		echo '<div class="sgcf-form" data-group="' . (int) $group['id'] . '" data-rules="' . esc_attr( wp_json_encode( $rules ) ) . '">';
		echo '<input type="hidden" name="' . esc_attr( $base ) . '[groups][]" value="' . (int) $group['id'] . '">';
		if ( '' !== $group['intro'] ) {
			echo '<p class="sgcf-intro">' . esc_html( $group['intro'] ) . '</p>';
		}
		$fields = array_filter( $group['fields'], array( __CLASS__, 'editable' ) );
		echo self::fields_html( $fields, $values, $base . '[f][' . (int) $group['id'] . ']', 'id' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fields_html().
		if ( ! $fields ) {
			echo '<p>' . esc_html__( 'This group has no fields yet.', 'shopglut' ) . '</p>';
		}
		echo '</div>';
	}

	/** Whether the current user may change a field. */
	public static function editable( $field ) {
		/** Pro: only some roles may change the field. */
		return (bool) apply_filters( 'shopglut_field_editable', true, $field );
	}

	/**
	 * A list of fields with their tabs and accordions.
	 *
	 * @param array  $fields Fields.
	 * @param array  $values Values by field ID or name.
	 * @param string $name   Input name the fields are under.
	 * @param string $by     id | name: what $values is keyed by.
	 * @return string
	 */
	public static function fields_html( $fields, $values, $name, $by = 'name' ) {
		$out  = '';
		$tabs = array();
		$body = '';
		$open = false;
		$flush = static function () use ( &$body, &$open, &$tabs, &$out ) {
			if ( $open ) {
				$body .= '</div></details>';
				$open  = false;
			}
			if ( $tabs ) {
				$tabs[ count( $tabs ) - 1 ][1] = $body;
			} else {
				$out .= $body;
			}
			$body = '';
		};
		foreach ( $fields as $field ) {
			if ( 'tab' === $field['type'] ) {
				$flush();
				$tabs[] = array( $field['label'], '' );
				continue;
			}
			if ( 'accordion' === $field['type'] ) {
				$body .= $open ? '</div></details>' : '';
				$body .= '<details class="sgcf-acc"' . ( empty( $field['open'] ) ? '' : ' open' ) . '><summary>' . esc_html( $field['label'] ) . '</summary><div class="sgcf-fields">';
				$open  = true;
				continue;
			}
			$body .= self::field_html( $field, $values[ 'id' === $by ? $field['id'] : $field['name'] ] ?? ShopGlut_Field_Types::default_value( $field ), $name . '[' . $field['id'] . ']' );
		}
		$flush();
		$out = $out ? '<div class="sgcf-fields">' . $out . '</div>' : '';
		if ( $tabs ) {
			$nav    = '';
			$panels = '';
			foreach ( $tabs as $i => $tab ) {
				$nav    .= '<button type="button" role="tab" aria-selected="' . ( $i ? 'false' : 'true' ) . '"' . ( $i ? ' tabindex="-1"' : '' ) . '>' . esc_html( '' === $tab[0] ? (string) ( $i + 1 ) : $tab[0] ) . '</button>';
				$panels .= '<div class="sgcf-fields" role="tabpanel"' . ( $i ? ' hidden' : '' ) . '>' . $tab[1] . '</div>';
			}
			$out .= '<div class="sgcf-tabs"><div role="tablist">' . $nav . '</div>' . $panels . '</div>';
		}
		return $out;
	}

	/** One field with its label, help and conditions. */
	public static function field_html( $field, $value, $name ) {
		$type  = ShopGlut_Field_Types::all()[ $field['type'] ] ?? null;
		$input = $type ? self::input( $field, $value, $name ) : '';
		if ( ! $type || ( '' === $input && 'message' !== $field['type'] ) ) {
			return '';
		}
		$single = in_array( $field['type'], array( 'text', 'textarea', 'number', 'range', 'email', 'phone', 'url', 'select', 'date', 'datetime', 'time', 'color', 'embed' ), true ) && ! ShopGlut_Field_Types::is_multi( $field );
		$star   = empty( $field['required'] ) ? '' : ' <span class="sgcf-star" aria-hidden="true">*</span>';
		$label  = '' === $field['label'] ? '' : ( $single ? '<label class="sgcf-label" for="' . esc_attr( self::dom_id( $name ) ) . '">' . esc_html( $field['label'] ) . $star . '</label>' : '<span class="sgcf-label" id="' . esc_attr( self::dom_id( $name ) ) . '-l">' . esc_html( $field['label'] ) . $star . '</span>' );
		$group  = $single || 'message' === $field['type'] ? '' : ' role="group"' . ( $label ? ' aria-labelledby="' . esc_attr( self::dom_id( $name ) ) . '-l"' : '' );
		return '<div class="sgcf-field sgcf-t-' . esc_attr( $field['type'] ) . '" data-id="' . esc_attr( $field['id'] ) . '" data-type="' . esc_attr( $field['type'] ) . '"' . ( empty( $field['required'] ) ? '' : ' data-required="1"' ) . ( empty( $field['conditions'] ) ? '' : ' data-cond="' . esc_attr( wp_json_encode( $field['conditions'] ) ) . '"' ) . ' style="--w:' . esc_attr( (string) (int) ( $field['width'] ?? 100 ) ) . '%"' . $group . '>'
			. $label . $input . ( empty( $field['help'] ) ? '' : '<p class="sgcf-help">' . esc_html( $field['help'] ) . '</p>' ) . '<p class="sgcf-error" role="alert" hidden></p></div>';
	}

	/** An element ID from an input name. */
	public static function dom_id( $name ) {
		return trim( (string) preg_replace( '/[^A-Za-z0-9_]+/', '-', $name ), '-' );
	}

	/** Attributes as HTML. */
	private static function atts( $atts ) {
		$out = '';
		foreach ( $atts as $key => $value ) {
			if ( null !== $value && false !== $value && '' !== $value ) {
				$out .= ' ' . $key . '="' . esc_attr( true === $value ? $key : (string) $value ) . '"';
			}
		}
		return $out;
	}

	/**
	 * A list of rows that can be added, sorted and removed.
	 *
	 * @param array    $field Field (id, and min, max, add_text when set).
	 * @param array    $items Saved items.
	 * @param callable $row   Gets an item and its input name; returns the row's HTML.
	 * @param string   $name  Input name of the list.
	 * @param string   $add   HTML of the add control(s), or '' for a plain button.
	 * @param mixed    $blank Item a new row starts with.
	 * @return string
	 */
	public static function rows( $field, $items, $row, $name, $blank = '', $class = '' ) {
		$token = '__' . $field['id'] . '__';
		$tools = '<span class="sgcf-row-tools"><button type="button" class="sgcf-up" title="' . esc_attr__( 'Move up', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Move up', 'shopglut' ) . '">↑</button><button type="button" class="sgcf-down" title="' . esc_attr__( 'Move down', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Move down', 'shopglut' ) . '">↓</button><button type="button" class="sgcf-del" title="' . esc_attr__( 'Remove', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Remove', 'shopglut' ) . '">×</button></span>';
		$out   = '<div class="sgcf-rows ' . esc_attr( $class ) . '" data-token="' . esc_attr( $token ) . '" data-min="' . (int) ( $field['min_rows'] ?? 0 ) . '" data-max="' . (int) ( $field['max_rows'] ?? 0 ) . '"><input type="hidden" name="' . esc_attr( $name ) . '[_]" value=""><div class="sgcf-row-list">';
		foreach ( array_values( $items ) as $i => $item ) {
			$out .= '<div class="sgcf-row"><div class="sgcf-row-body">' . $row( $item, $name . '[' . $i . ']' ) . '</div>' . $tools . '</div>';
		}
		$out .= '</div>';
		$list = is_array( $blank ) && isset( $blank['__layouts'] ) ? $blank['__layouts'] : array( array( $field['add_text'] ?? __( 'Add another', 'shopglut' ), $blank ) );
		$out .= '<p class="sgcf-add-line">';
		foreach ( $list as $new ) {
			$out .= '<button type="button" class="button sgcf-add">+ ' . esc_html( $new[0] ) . '</button><template><div class="sgcf-row"><div class="sgcf-row-body">' . $row( $new[1], $name . '[' . $token . ']' ) . '</div>' . $tools . '</div></template> ';
		}
		return $out . '</p></div>';
	}

	/** The input of a field. */
	public static function input( $field, $value, $name ) {
		$type = ShopGlut_Field_Types::all()[ $field['type'] ];
		if ( isset( $type['input'] ) ) {
			return (string) call_user_func( $type['input'], $field, $value, $name );
		}
		if ( ShopGlut_Field_Types::repeats( $field ) ) {
			return self::rows(
				$field,
				(array) $value,
				static function ( $item, $name ) use ( $field ) {
					return self::input( array_diff_key( $field, array( 'repeat' => 1 ) ), $item, $name );
				},
				$name
			);
		}
		$id    = self::dom_id( $name );
		$multi = ShopGlut_Field_Types::is_multi( $field );
		$atts  = array( 'id' => $id, 'name' => $name, 'placeholder' => $field['placeholder'] ?? '', 'maxlength' => $field['maxlength'] ?? '' );
		$plain = is_scalar( $value ) ? (string) $value : '';
		$empty = '<input type="hidden" name="' . esc_attr( $name . ( $multi ? '[]' : '' ) ) . '" value="">';
		$wrap  = static function ( $input ) use ( $field ) {
			return empty( $field['prefix'] ) && empty( $field['suffix'] ) ? $input : '<span class="sgcf-affix">' . ( empty( $field['prefix'] ) ? '' : '<span>' . esc_html( $field['prefix'] ) . '</span>' ) . $input . ( empty( $field['suffix'] ) ? '' : '<span>' . esc_html( $field['suffix'] ) . '</span>' ) . '</span>';
		};
		switch ( $field['type'] ) {
			case 'message':
				return '<div class="sgcf-message">' . wp_kses_post( wpautop( $field['message'] ?? '' ) ) . '</div>';
			case 'group':
				return '<div class="sgcf-group">' . self::fields_html( $field['sub'] ?? array(), is_array( $value ) ? $value : array(), $name ) . '</div>';
			case 'textarea':
				return '<textarea' . self::atts( $atts + array( 'rows' => max( 2, (int) ( $field['rows'] ?? 4 ) ) ) ) . '>' . esc_textarea( $plain ) . '</textarea>';
			case 'editor':
				return '<textarea class="sgcf-editor" rows="8"' . self::atts( $atts ) . '>' . esc_textarea( $plain ) . '</textarea>';
			case 'number':
				return $wrap( '<input type="number"' . self::atts( $atts + array( 'value' => $plain, 'min' => $field['min'] ?? null, 'max' => $field['max'] ?? null, 'step' => empty( $field['step'] ) ? 'any' : $field['step'] ) ) . '>' );
			case 'range':
				$from  = $field['min'] ?? 0;
				$plain = '' === $plain ? (string) $from : $plain;
				return $wrap( '<input type="range"' . self::atts( $atts + array( 'value' => $plain, 'min' => (string) $from, 'max' => (string) ( $field['max'] ?? 100 ), 'step' => empty( $field['step'] ) ? '1' : $field['step'] ) ) . '><output for="' . esc_attr( $id ) . '">' . esc_html( $plain ) . '</output>' );
			case 'date':
			case 'datetime':
			case 'time':
				$date  = ShopGlut_Field_Types::date( $plain );
				$kinds = array( 'date' => array( 'date', 'Y-m-d' ), 'datetime' => array( 'datetime-local', 'Y-m-d\TH:i' ), 'time' => array( 'time', 'H:i' ) );
				return '<input type="' . esc_attr( $kinds[ $field['type'] ][0] ) . '"' . self::atts( $atts + array( 'value' => $date ? $date->format( $kinds[ $field['type'] ][1] ) : '' ) ) . '>';
			case 'color':
				return '<span class="sgcf-color-in"><input type="color" value="' . esc_attr( '' === $plain ? '#000000' : $plain ) . '" aria-label="' . esc_attr( $field['label'] ) . '"><input type="text"' . self::atts( array( 'value' => $plain, 'placeholder' => '#000000', 'pattern' => '#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})' ) + $atts ) . '></span>';
			case 'select':
				$have = array_map( 'strval', $multi ? (array) $value : array( $plain ) );
				$out  = $multi ? $empty . '<select multiple' . self::atts( array( 'name' => $name . '[]' ) + $atts ) . '>' : '<select' . self::atts( $atts ) . '><option value="">' . esc_html( ! empty( $field['placeholder'] ) ? $field['placeholder'] : __( 'Choose…', 'shopglut' ) ) . '</option>';
				foreach ( ShopGlut_Field_Types::choices( $field ) as $key => $label ) {
					$out .= '<option value="' . esc_attr( $key ) . '"' . selected( in_array( (string) $key, $have, true ), true, false ) . '>' . esc_html( $label ) . '</option>';
				}
				return $out . '</select>';
			case 'checkbox':
			case 'radio':
			case 'buttons':
				$have = array_map( 'strval', is_array( $value ) ? $value : array( $plain ) );
				$kind = 'checkbox' === $field['type'] ? 'checkbox' : 'radio';
				$out  = $empty . '<span class="' . ( 'buttons' === $field['type'] ? 'sgcf-buttons' : 'sgcf-checks' ) . '">';
				foreach ( ShopGlut_Field_Types::choices( $field ) as $key => $label ) {
					$out .= '<label><input type="' . $kind . '" name="' . esc_attr( $name . ( $multi ? '[]' : '' ) ) . '" value="' . esc_attr( $key ) . '"' . checked( in_array( (string) $key, $have, true ), true, false ) . '><span>' . esc_html( $label ) . '</span></label>';
				}
				return $out . '</span>';
			case 'switch':
				return '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><label class="sgcf-switch"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $plain, true, false ) . '><i aria-hidden="true"></i><span>' . esc_html( $field['on_text'] ?? __( 'Yes', 'shopglut' ) ) . '</span></label>';
			case 'link':
				$link = is_array( $value ) ? $value : array( 'url' => $plain );
				return '<span class="sgcf-link"><input type="url" name="' . esc_attr( $name ) . '[url]" value="' . esc_attr( $link['url'] ?? '' ) . '" placeholder="https://" aria-label="' . esc_attr__( 'Address', 'shopglut' ) . '"><input type="text" name="' . esc_attr( $name ) . '[title]" value="' . esc_attr( $link['title'] ?? '' ) . '" placeholder="' . esc_attr__( 'Link text', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Link text', 'shopglut' ) . '"><label><input type="checkbox" name="' . esc_attr( $name ) . '[target]" value="1"' . checked( ! empty( $link['target'] ), true, false ) . '> ' . esc_html__( 'New tab', 'shopglut' ) . '</label></span>';
			case 'image':
			case 'gallery':
			case 'file':
				$out = '<div class="sgcf-media" data-kind="' . esc_attr( $field['type'] ) . '" data-max="' . (int) ( $field['max'] ?? 0 ) . '"><input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( implode( ',', (array) $value ) ) . '"><ul>';
				foreach ( array_filter( array_map( 'absint', (array) $value ) ) as $media ) {
					$image = 'file' === $field['type'] ? '' : wp_get_attachment_image( $media, 'thumbnail' );
					$out  .= '<li data-id="' . $media . '">' . ( $image ? $image : '<span>' . esc_html( wp_basename( (string) get_attached_file( $media ) ) ) . '</span>' ) . '<button type="button" class="sgcf-x" aria-label="' . esc_attr__( 'Remove', 'shopglut' ) . '">×</button></li>';
				}
				return $out . '</ul><button type="button" class="button sgcf-choose">' . esc_html( 'file' === $field['type'] ? __( 'Choose file', 'shopglut' ) : ( 'gallery' === $field['type'] ? __( 'Add pictures', 'shopglut' ) : __( 'Choose picture', 'shopglut' ) ) ) . '</button></div>';
			case 'product':
			case 'post':
			case 'term':
			case 'user':
				$from = 'term' === $field['type'] ? ( $field['taxonomy'] ?? 'product_cat' ) : ( 'user' === $field['type'] ? '' : implode( ',', ShopGlut_Field_Types::post_types( $field ) ) );
				$out  = '<div class="sgcf-pick" data-kind="' . esc_attr( 'product' === $field['type'] ? 'post' : $field['type'] ) . '" data-from="' . esc_attr( $from ) . '" data-name="' . esc_attr( $name . ( $multi ? '[]' : '' ) ) . '"' . ( $multi ? ' data-multi="1"' : '' ) . '>' . $empty . '<ul>';
				foreach ( array_filter( array_map( 'absint', (array) $value ) ) as $item ) {
					$out .= '<li><input type="hidden" name="' . esc_attr( $name . ( $multi ? '[]' : '' ) ) . '" value="' . $item . '"><span>' . esc_html( self::pick_label( 'product' === $field['type'] ? 'post' : $field['type'], $item ) ) . '</span><button type="button" class="sgcf-x" aria-label="' . esc_attr__( 'Remove', 'shopglut' ) . '">×</button></li>';
				}
				return $out . '</ul><span class="sgcf-find"><input type="search" placeholder="' . esc_attr__( 'Type to search…', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Search', 'shopglut' ) . '" autocomplete="off"><span class="sgcf-found" role="listbox" hidden></span></span></div>';
		}
		$kinds = array( 'email' => 'email', 'phone' => 'tel', 'url' => 'url', 'embed' => 'url' );
		if ( in_array( $field['type'], array( 'url', 'embed' ), true ) && empty( $field['placeholder'] ) ) {
			$atts['placeholder'] = 'https://';
		}
		return $wrap( '<input type="' . esc_attr( $kinds[ $field['type'] ] ?? 'text' ) . '"' . self::atts( $atts + array( 'value' => $plain ) ) . '>' );
	}

	/** Name of a picked item in the admin. */
	private static function pick_label( $kind, $id ) {
		if ( 'term' === $kind ) {
			$term = get_term( $id );
			return $term instanceof WP_Term ? html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) : '#' . $id;
		}
		if ( 'user' === $kind ) {
			$user = get_userdata( $id );
			return $user ? $user->display_name : '#' . $id;
		}
		$title = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		return '' === $title ? '#' . $id : $title;
	}

	/** Search for the pickers: posts, terms or users the current user can work with. */
	public function search() {
		check_ajax_referer( 'sgcf_search', 'nonce' );
		$kind = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : '';
		$from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		$text = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$ids  = isset( $_GET['ids'] ) ? ShopGlut_Product_Rules::ids( sanitize_text_field( wp_unslash( $_GET['ids'] ) ) ) : array();
		$out  = array();
		if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_products' ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( 'term' === $kind && taxonomy_exists( $from ) ) {
			$args  = array( 'taxonomy' => $from, 'hide_empty' => false, 'number' => 30 );
			$args += $ids ? array( 'include' => $ids ) : array( 'search' => $text );
			foreach ( (array) get_terms( $args ) as $term ) {
				if ( $term instanceof WP_Term ) {
					$parent = $term->parent ? get_term( $term->parent ) : null;
					$out[]  = array( $term->term_id, html_entity_decode( ( $parent instanceof WP_Term ? $parent->name . ' › ' : '' ) . $term->name, ENT_QUOTES, 'UTF-8' ) );
				}
			}
		} elseif ( 'user' === $kind && current_user_can( 'list_users' ) ) {
			$args = array( 'number' => 30 );
			foreach ( get_users( $args + ( $ids ? array( 'include' => $ids ) : array( 'search' => '*' . $text . '*', 'search_columns' => array( 'user_login', 'user_nicename', 'display_name', 'user_email' ) ) ) ) as $user ) {
				$out[] = array( $user->ID, $user->display_name . ' (' . $user->user_login . ')' );
			}
		} elseif ( 'post' === $kind ) {
			$allowed = array_filter(
				'any' === $from ? array_keys( ShopGlut_Field_Groups::post_types() ) : explode( ',', $from ),
				static function ( $type ) {
					$object = get_post_type_object( $type );
					return $object && $object->show_ui && current_user_can( $object->cap->edit_posts );
				}
			);
			if ( $allowed ) {
				$sku = ! $ids && ctype_digit( $text ) ? array( (int) $text ) : array();
				if ( ! $ids && '' !== $text && in_array( 'product', $allowed, true ) && function_exists( 'wc_get_product_id_by_sku' ) ) {
					$sku[] = wc_get_product_id_by_sku( $text );
				}
				$args  = array( 'post_type' => array_values( $allowed ), 'post_status' => array( 'publish', 'private', 'draft', 'future' ), 'numberposts' => 30, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => false );
				$found = get_posts( $args + ( $ids ? array( 'include' => $ids ) : array( 's' => $text ) ) );
				$sku   = array_filter( $sku );
				foreach ( array_merge( $sku ? get_posts( $args + array( 'include' => $sku ) ) : array(), $found ) as $post ) {
					$out[ $post->ID ] = array( $post->ID, self::pick_label( 'post', $post->ID ) . ' (#' . $post->ID . ')' );
				}
			}
		}
		wp_send_json_success( array_values( $out ) );
	}

	/* ---------------------------------------------------------------------
	 * Saving
	 * ------------------------------------------------------------------- */

	/**
	 * The posted values of a form, when its nonce is right.
	 *
	 * @param string $base First part of the input names.
	 * @return array|null
	 */
	public static function posted( $base = 'sgcf' ) {
		if ( ! isset( $_POST[ $base . '_nonce' ], $_POST[ $base ] ) || ! wp_verify_nonce( sanitize_key( $_POST[ $base . '_nonce' ] ), self::NONCE ) ) {
			return null;
		}
		return (array) wp_unslash( $_POST[ $base ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is cleaned by its field type in save().
	}

	/**
	 * Save posted values. A field that was not sent (hidden by a condition, or not allowed) keeps its value. A value
	 * that is not valid is not saved.
	 *
	 * @param array  $posted Posted values: groups, f.
	 * @param string $kind   Kind.
	 * @param mixed  $id     Object ID.
	 * @param string $type   Post type or taxonomy.
	 * @param array  $only   Field types that may be saved; empty for all.
	 * @return string[] Problems.
	 */
	public static function save( $posted, $kind, $id, $type = '', $only = array() ) {
		$problems = array();
		$groups   = ShopGlut_Field_Groups::all();
		foreach ( array_map( 'absint', (array) ( $posted['groups'] ?? array() ) ) as $group_id ) {
			$group = $groups[ $group_id ] ?? null;
			$sent  = $posted['f'][ $group_id ] ?? array();
			if ( ! $group || ! is_array( $sent ) || ! ShopGlut_Field_Groups::fits( $group, $kind, $type ) ) {
				continue;
			}
			foreach ( $group['fields'] as $field ) {
				if ( ShopGlut_Field_Types::is_layout( $field['type'] ) || ! array_key_exists( $field['id'], $sent ) || ! self::editable( $field ) || ( $only && ! in_array( $field['type'], $only, true ) ) ) {
					continue;
				}
				$old     = ShopGlut_Fields::value( $field, $kind, $id );
				$value   = ShopGlut_Field_Types::sanitize( $field, $sent[ $field['id'] ], $old );
				$problem = ShopGlut_Field_Types::problem( $field, $value, $sent[ $field['id'] ] );
				if ( '' !== $problem ) {
					$problems[] = $problem;
					continue;
				}
				// Nothing typed and nothing saved: leave no empty row behind.
				if ( ShopGlut_Field_Types::is_empty( $value ) && ! ShopGlut_Fields::saved( $field, $kind, $id ) && ShopGlut_Field_Types::is_empty( $old ) ) {
					continue;
				}
				ShopGlut_Fields::put( $kind, $id, $field['name'], self::keep_date_form( $field, $value, $kind, $id ) );
			}
		}
		/**
		 * Custom fields of an object were saved from a form.
		 *
		 * @param string $kind Kind.
		 * @param mixed  $id   Object ID.
		 */
		do_action( 'shopglut_fields_saved', $kind, $id );
		return $problems;
	}

	/** A date another plugin saved as 2026-12-26 stays in that form, so that plugin can still read it. */
	private static function keep_date_form( $field, $value, $kind, $id ) {
		$old = 'date' === $field['type'] && is_string( $value ) && 8 === strlen( $value ) ? ShopGlut_Fields::raw( $kind, $id, $field['name'] ) : null;
		return is_string( $old ) && preg_match( '/^\d{4}-\d\d-\d\d$/', $old ) ? substr( $value, 0, 4 ) . '-' . substr( $value, 4, 2 ) . '-' . substr( $value, 6 ) : $value;
	}

	/** Save the boxes of a post. */
	public function save_post( $post_id, $post ) {
		$posted = self::posted();
		if ( ! $posted || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// The form belongs to one post; others saved during the request are not its business.
		if ( ! isset( $_POST['post_ID'] ) || absint( $_POST['post_ID'] ) !== (int) $post_id ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in posted().
			return;
		}
		self::remember( self::save( $posted, 'product' === $post->post_type ? 'product' : 'post', $post_id, $post->post_type ) );
	}

	/** Keep problems for the next screen. */
	public static function remember( $problems ) {
		if ( $problems ) {
			set_transient( 'sgcf_problems_' . get_current_user_id(), $problems, 60 );
		}
	}

	/** What was not saved. */
	public function notices() {
		$key      = 'sgcf_problems_' . get_current_user_id();
		$problems = get_transient( $key );
		if ( is_array( $problems ) && $problems ) {
			delete_transient( $key );
			echo '<div class="notice notice-error is-dismissible"><p>' . implode( '<br>', array_map( 'esc_html', $problems ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by array_map.
		}
	}

	/* ---------------------------------------------------------------------
	 * Categories, tags and brands; columns
	 * ------------------------------------------------------------------- */

	/** Hooks that need the names of post types and taxonomies. */
	public function screens() {
		global $pagenow;
		if ( ! in_array( $pagenow, array( 'edit.php', 'edit-tags.php', 'term.php', 'admin-ajax.php' ), true ) ) {
			return;
		}
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( 'term' === $group['on'] ) {
				foreach ( $group['on_types'] as $taxonomy ) {
					if ( ! has_action( $taxonomy . '_edit_form_fields', array( $this, 'term_edit' ) ) ) {
						add_action( $taxonomy . '_edit_form_fields', array( $this, 'term_edit' ), 20, 2 );
						add_action( $taxonomy . '_add_form_fields', array( $this, 'term_add' ), 20 );
						add_filter( 'manage_edit-' . $taxonomy . '_columns', array( $this, 'term_columns' ) );
						add_filter( 'manage_' . $taxonomy . '_custom_column', array( $this, 'term_column' ), 10, 3 );
					}
				}
			}
		}
		add_action( 'created_term', array( $this, 'save_term' ), 20, 3 );
		add_action( 'edited_term', array( $this, 'save_term' ), 20, 3 );
		foreach ( self::column_types() as $type ) {
			add_filter( 'manage_' . $type . '_posts_columns', array( $this, 'post_columns' ), 30 );
			add_action( 'manage_' . $type . '_posts_custom_column', array( $this, 'post_column' ), 10, 2 );
			add_filter( 'manage_edit-' . $type . '_sortable_columns', array( $this, 'sortable' ) );
		}
	}

	/** Inputs on a term's own screen. */
	public function term_edit( $term, $taxonomy ) {
		foreach ( self::possible( 'term', $term->term_id, $taxonomy ) as $group ) {
			echo '<tr class="form-field"><th scope="row">' . esc_html( $group['name'] ) . '</th><td>';
			self::render( $group, 'term', $term->term_id );
			echo '</td></tr>';
		}
	}

	/** Inputs on the "Add new" form. */
	public function term_add( $taxonomy ) {
		foreach ( self::possible( 'term', 0, $taxonomy ) as $group ) {
			echo '<div class="form-field"><h3>' . esc_html( $group['name'] ) . '</h3>';
			self::render( $group, 'term', 0 );
			echo '</div>';
		}
	}

	/** Save the fields of a term. */
	public function save_term( $term_id, $tt_id, $taxonomy ) {
		$posted = self::posted();
		if ( $posted && current_user_can( 'edit_term', $term_id ) ) {
			self::remember( self::save( $posted, 'term', $term_id, $taxonomy ) );
		}
	}

	/** Fields with "Show as a column", by name. */
	private static function column_fields( $kind, $type ) {
		$out = array();
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( ShopGlut_Field_Groups::fits( $group, $kind, $type ) ) {
				foreach ( $group['fields'] as $field ) {
					if ( ! empty( $field['column'] ) && self::editable( $field ) ) {
						$out[ $field['name'] ] = $field;
					}
				}
			}
		}
		return $out;
	}

	/** Post types that have a field with a column. */
	private static function column_types() {
		$out = array();
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( in_array( $group['on'], array( 'product', 'post' ), true ) && array_filter( array_column( $group['fields'], 'column' ) ) ) {
				$out = array_merge( $out, 'product' === $group['on'] ? array( 'product' ) : $group['on_types'] );
			}
		}
		return array_unique( $out );
	}

	/** The post type of the list on screen. */
	private static function list_type() {
		$type = str_replace( array( 'manage_', '_posts_columns', '_posts_custom_column' ), '', (string) current_filter() );
		return 0 === strpos( $type, 'edit-' ) ? str_replace( array( 'edit-', '_sortable_columns' ), '', $type ) : $type;
	}

	/** Add columns before the date. */
	public function post_columns( $columns ) {
		$type = self::list_type();
		$new  = array();
		foreach ( self::column_fields( 'product' === $type ? 'product' : 'post', $type ) as $name => $field ) {
			$new[ 'sgcf_' . $name ] = esc_html( $field['label'] );
		}
		$at = array_search( 'date', array_keys( $columns ), true );
		$at = false === $at ? count( $columns ) : $at;
		return array_slice( $columns, 0, $at, true ) + $new + array_slice( $columns, $at, null, true );
	}

	/** Print a cell. */
	public function post_column( $column, $post_id ) {
		if ( 0 !== strpos( $column, 'sgcf_' ) ) {
			return;
		}
		$type  = self::list_type();
		$kind  = 'product' === $type ? 'product' : 'post';
		$field = self::column_fields( $kind, $type )[ substr( $column, 5 ) ] ?? null;
		if ( $field ) {
			echo self::cell( $field, ShopGlut_Fields::value( $field, $kind, $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cell().
		}
	}

	/** A short cell. */
	public static function cell( $field, $value ) {
		if ( in_array( $field['type'], array( 'image', 'gallery' ), true ) ) {
			$first = (int) ( is_array( $value ) ? reset( $value ) : $value );
			return $first ? wp_get_attachment_image( $first, array( 40, 40 ) ) : '—';
		}
		if ( 'color' === $field['type'] ) {
			$html = ShopGlut_Field_Types::html( array( 'code' => 1 ) + $field, $value );
			return $html ? str_replace( '<i style="', '<i style="display:inline-block;width:14px;height:14px;border-radius:50%;margin-right:5px;vertical-align:middle;', $html ) : '—';
		}
		$text = ShopGlut_Field_Types::text( $field, $value );
		return '' === $text ? '—' : esc_html( wp_html_excerpt( $text, 80, '…' ) );
	}

	/** Columns with one plain value can be sorted. */
	public function sortable( $columns ) {
		$type = self::list_type();
		foreach ( self::column_fields( 'product' === $type ? 'product' : 'post', $type ) as $name => $field ) {
			if ( ! ShopGlut_Field_Types::is_multi( $field ) && in_array( $field['type'], array( 'text', 'number', 'range', 'date', 'datetime', 'time', 'select', 'radio', 'buttons', 'switch', 'email', 'phone' ), true ) ) {
				$columns[ 'sgcf_' . $name ] = 'sgcf_' . $name;
			}
		}
		return $columns;
	}

	/** Sort a list by a field; items without a value stay in the list. */
	public function sort( $query ) {
		$by = is_admin() && $query->is_main_query() ? $query->get( 'orderby' ) : '';
		if ( ! is_string( $by ) || 0 !== strpos( $by, 'sgcf_' ) ) {
			return;
		}
		$type  = (string) $query->get( 'post_type' );
		$field = self::column_fields( 'product' === $type ? 'product' : 'post', $type )[ substr( $by, 5 ) ] ?? null;
		if ( ! $field ) {
			return;
		}
		$query->set(
			'meta_query',
			array_merge(
				(array) $query->get( 'meta_query' ),
				array(
					array(
						'relation' => 'OR',
						'sgcf_by'  => array( 'key' => $field['name'], 'compare' => 'EXISTS', 'type' => in_array( $field['type'], array( 'number', 'range' ), true ) ? 'DECIMAL(20,4)' : 'CHAR' ),
						array( 'key' => $field['name'], 'compare' => 'NOT EXISTS' ),
					),
				)
			)
		);
		$query->set( 'orderby', array( 'sgcf_by' => 'DESC' === strtoupper( (string) $query->get( 'order' ) ) ? 'DESC' : 'ASC', 'title' => 'ASC' ) );
	}

	/** Columns of a term list. */
	public function term_columns( $columns ) {
		$taxonomy = str_replace( array( 'manage_edit-', '_columns' ), '', (string) current_filter() );
		foreach ( self::column_fields( 'term', $taxonomy ) as $name => $field ) {
			$columns[ 'sgcf_' . $name ] = esc_html( $field['label'] );
		}
		return $columns;
	}

	/** A cell of a term list. */
	public function term_column( $html, $column, $term_id ) {
		$taxonomy = str_replace( array( 'manage_', '_custom_column' ), '', (string) current_filter() );
		$field    = 0 === strpos( $column, 'sgcf_' ) ? ( self::column_fields( 'term', $taxonomy )[ substr( $column, 5 ) ] ?? null ) : null;
		return $field ? self::cell( $field, ShopGlut_Fields::value( $field, 'term', $term_id ) ) : $html;
	}
}
