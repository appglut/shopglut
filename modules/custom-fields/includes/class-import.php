<?php
/**
 * Custom Fields: groups from other plugins. Advanced Custom Fields and Secure Custom Fields (their groups in the
 * database, or a JSON file), Meta Box and Pods. Only the definitions are copied: the values stay where they are and
 * are read from there, because the names (meta keys) stay the same.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_Import class.
 */
class ShopGlut_Field_Import {

	/** Types: other plugin => ours. */
	const ACF = array( 'text' => 'text', 'textarea' => 'textarea', 'number' => 'number', 'range' => 'range', 'email' => 'email', 'url' => 'url', 'password' => 'text', 'image' => 'image', 'file' => 'file', 'wysiwyg' => 'editor', 'oembed' => 'embed', 'gallery' => 'gallery', 'select' => 'select', 'checkbox' => 'checkbox', 'radio' => 'radio', 'button_group' => 'buttons', 'true_false' => 'switch', 'link' => 'link', 'post_object' => 'post', 'relationship' => 'post', 'taxonomy' => 'term', 'user' => 'user', 'date_picker' => 'date', 'date_time_picker' => 'datetime', 'time_picker' => 'time', 'color_picker' => 'color', 'message' => 'message', 'accordion' => 'accordion', 'tab' => 'tab', 'group' => 'group', 'repeater' => 'repeater', 'flexible_content' => 'flexible' );

	const META_BOX = array( 'text' => 'text', 'textarea' => 'textarea', 'number' => 'number', 'range' => 'range', 'slider' => 'range', 'email' => 'email', 'url' => 'url', 'tel' => 'phone', 'wysiwyg' => 'editor', 'oembed' => 'embed', 'select' => 'select', 'select_advanced' => 'select', 'radio' => 'radio', 'button_group' => 'buttons', 'checkbox' => 'switch', 'switch' => 'switch', 'checkbox_list' => 'checkbox', 'date' => 'date', 'datetime' => 'datetime', 'time' => 'time', 'color' => 'color', 'image' => 'gallery', 'image_advanced' => 'gallery', 'image_upload' => 'gallery', 'single_image' => 'image', 'file' => 'file', 'file_advanced' => 'file', 'file_upload' => 'file', 'post' => 'post', 'taxonomy_advanced' => 'term', 'user' => 'user', 'group' => 'group' );

	const PODS = array( 'text' => 'text', 'website' => 'url', 'phone' => 'phone', 'email' => 'email', 'paragraph' => 'textarea', 'wysiwyg' => 'editor', 'code' => 'textarea', 'date' => 'date', 'datetime' => 'datetime', 'time' => 'time', 'number' => 'number', 'currency' => 'number', 'file' => 'gallery', 'oembed' => 'embed', 'boolean' => 'switch', 'color' => 'color' );

	/** Plugins with groups on this site: id => label, count. */
	public static function found() {
		$out = array();
		$acf = self::posts( 'acf-field-group' );
		if ( $acf ) {
			$out['acf'] = array( __( 'Advanced Custom Fields / Secure Custom Fields', 'shopglut' ), count( $acf ) );
		}
		$boxes = self::meta_boxes();
		if ( $boxes ) {
			$out['meta-box'] = array( __( 'Meta Box', 'shopglut' ), count( $boxes ) );
		}
		$pods = self::pods();
		if ( $pods ) {
			$out['pods'] = array( __( 'Pods', 'shopglut' ), count( $pods ) );
		}
		return $out;
	}

	/** Posts of a type that may not be registered because its plugin is off. */
	private static function posts( $type, $parent = null ) {
		global $wpdb;
		$sql = $wpdb->prepare( "SELECT ID, post_title, post_name, post_excerpt, post_content, post_parent, menu_order FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'", $type );
		if ( null !== $parent ) {
			$sql .= $wpdb->prepare( ' AND post_parent = %d', $parent );
		}
		return $wpdb->get_results( $sql . ' ORDER BY menu_order, ID LIMIT 500' ); // phpcs:ignore WordPress.DB -- both parts are prepared; an admin screen that runs on request.
	}

	/** Settings another plugin serialized. No objects are created. */
	private static function data( $text ) {
		$data = is_serialized( $text ) ? unserialize( trim( $text ), array( 'allowed_classes' => false ) ) : array(); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- WordPress data of another plugin; classes are not allowed.
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Copy the groups of a plugin on this site.
	 *
	 * @param string $from acf | meta-box | pods.
	 * @return array made (group IDs), notes (texts).
	 */
	public static function run( $from ) {
		$groups = array();
		if ( 'acf' === $from ) {
			foreach ( self::posts( 'acf-field-group' ) as $post ) {
				$groups[] = array( 'title' => $post->post_title, 'fields' => self::acf_children( $post->ID ), 'menu_order' => $post->menu_order ) + self::data( $post->post_content );
			}
			return self::save( $groups, 'acf' );
		}
		return 'meta-box' === $from ? self::save( self::meta_boxes(), 'meta-box' ) : ( 'pods' === $from ? self::save( self::pods(), 'pods' ) : array( 'made' => array(), 'notes' => array() ) );
	}

	/** Fields under an ACF group or field. */
	private static function acf_children( $parent, $depth = 0 ) {
		$out = array();
		foreach ( $depth > 5 ? array() : self::posts( 'acf-field', $parent ) as $post ) {
			$field = array( 'key' => $post->post_name, 'label' => $post->post_title, 'name' => $post->post_excerpt ) + self::data( $post->post_content );
			$subs  = self::acf_children( $post->ID, $depth + 1 );
			if ( 'flexible_content' === ( $field['type'] ?? '' ) ) {
				foreach ( (array) ( $field['layouts'] ?? array() ) as $i => $layout ) {
					$field['layouts'][ $i ]['sub_fields'] = array_values( array_filter( $subs, static function ( $sub ) use ( $layout ) { return ( $sub['parent_layout'] ?? '' ) === ( $layout['key'] ?? '-' ); } ) );
				}
			} elseif ( $subs ) {
				$field['sub_fields'] = $subs;
			}
			$out[] = $field;
		}
		return $out;
	}

	/**
	 * Groups from a JSON file: ours, or one from ACF or SCF.
	 *
	 * @param string $json Text of the file.
	 * @return array|WP_Error made, notes.
	 */
	public static function json( $json ) {
		$data = json_decode( $json, true );
		if ( is_array( $data ) && ! empty( $data['shopglut_field_groups'] ) ) {
			$made = array();
			foreach ( array_slice( (array) ( $data['groups'] ?? array() ), 0, 200 ) as $group ) {
				if ( is_array( $group ) ) {
					$made[] = ShopGlut_Field_Groups::insert( (string) ( $group['name'] ?? __( 'Imported group', 'shopglut' ) ), $group, 'draft', (int) ( $group['order'] ?? 0 ) );
				}
			}
			return array( 'made' => array_filter( $made ), 'notes' => array() );
		}
		$list = is_array( $data ) && isset( $data['fields'] ) ? array( $data ) : ( is_array( $data ) ? $data : array() );
		$list = array_filter( $list, static function ( $group ) { return is_array( $group ) && isset( $group['fields'] ) && is_array( $group['fields'] ); } );
		return $list ? self::save( array_slice( $list, 0, 200 ), 'acf' ) : new WP_Error( 'sgcf_file', __( 'No field groups were found in that file.', 'shopglut' ) );
	}

	/** Turn groups of another plugin into drafts. */
	private static function save( $groups, $from ) {
		$made  = array();
		$notes = array();
		foreach ( $groups as $group ) {
			$title = (string) ( $group['title'] ?? __( 'Imported group', 'shopglut' ) );
			$skip  = array();
			$data  = 'acf' === $from ? self::acf_place( (array) ( $group['location'] ?? array() ), $skip ) : (array) $group['data'];
			$data['fields'] = self::fields( (array) $group['fields'], $from, $skip );
			$data['place']  = 'none';
			$made[]         = ShopGlut_Field_Groups::insert( $title, $data, 'draft', (int) ( $group['menu_order'] ?? 0 ) );
			if ( $skip ) {
				/* translators: 1: group name, 2: list. */
				$notes[] = sprintf( __( '%1$s: not copied: %2$s.', 'shopglut' ), $title, implode( ', ', array_unique( $skip ) ) );
			}
		}
		return array( 'made' => array_filter( $made ), 'notes' => $notes );
	}

	/** Where an ACF group belongs. */
	private static function acf_place( $location, &$skip ) {
		$on    = '';
		$types = array();
		$rules = array();
		foreach ( $location as $any ) {
			$all  = array();
			$kind = '';
			$type = '';
			foreach ( (array) $any as $rule ) {
				$param = (string) ( $rule['param'] ?? '' );
				$value = (string) ( $rule['value'] ?? '' );
				$op    = '!=' === ( $rule['operator'] ?? '' ) ? 'not' : 'is';
				if ( 'post_type' === $param ) {
					$kind = 'product' === $value ? 'product' : 'post';
					$type = $value;
				} elseif ( 'page' === $param || 'post' === $param ) {
					$kind  = $kind ? $kind : ( 'product' === get_post_type( (int) $value ) ? 'product' : 'post' );
					$type  = $type ? $type : (string) get_post_type( (int) $value );
					$all[] = array( 'param' => 'product' === $kind ? 'product' : 'post', 'op' => $op, 'value' => array( $value ) );
				} elseif ( 'page_template' === $param ) {
					$kind  = 'post';
					$type  = $type ? $type : 'page';
					$all[] = array( 'param' => 'template', 'op' => $op, 'value' => array( $value ) );
				} elseif ( in_array( $param, array( 'post_taxonomy', 'post_category' ), true ) ) {
					list( $taxonomy, $slug ) = array_pad( explode( ':', $value, 2 ), 2, '' );
					$term = $slug ? get_term_by( 'slug', $slug, $taxonomy ) : false;
					if ( $term ) {
						$all[] = array( 'param' => 'tax:' . $taxonomy, 'op' => $op, 'value' => array( $term->term_id ) );
					} else {
						$skip[] = $param . ' = ' . $value;
					}
				} elseif ( 'taxonomy' === $param ) {
					$kind = 'term';
					$type = $value;
				} elseif ( 'current_user_role' === $param ) {
					$all[] = array( 'param' => 'role', 'op' => $op, 'value' => array( $value ) );
				} elseif ( in_array( $param, array( 'user_form', 'user_role' ), true ) ) {
					$kind = 'user';
				} elseif ( 'options_page' === $param ) {
					$kind = 'options';
					$type = sanitize_key( $value );
				} else {
					$skip[] = $param . ' = ' . $value;
				}
			}
			$kind = $kind ? $kind : 'post';
			if ( $on && $kind !== $on ) {
				$skip[] = __( 'a second place of another kind', 'shopglut' );
				continue;
			}
			$on      = $kind;
			$types[] = $type;
			$rules[] = $all;
		}
		// One place without further rules means "always".
		return array( 'on' => $on ? $on : 'product', 'on_types' => array_filter( $types ), 'rules' => in_array( array(), $rules, true ) ? array() : $rules );
	}

	/** Fields of another plugin as ours. */
	private static function fields( $list, $from, &$skip ) {
		$map = array( 'acf' => self::ACF, 'meta-box' => self::META_BOX, 'pods' => self::PODS )[ $from ];
		$out = array();
		foreach ( $list as $f ) {
			$f    = (array) $f;
			$name = (string) ( 'meta-box' === $from ? ( $f['id'] ?? '' ) : ( $f['name'] ?? '' ) );
			$old  = (string) ( $f['type'] ?? '' );
			$type = $map[ $old ] ?? '';
			if ( 'pods' === $from && 'pick' === $old ) {
				$object = (string) ( $f['pick_object'] ?? '' );
				$type   = array( 'post_type' => 'post', 'taxonomy' => 'term', 'user' => 'user', 'custom-simple' => 'select' )[ $object ] ?? '';
			}
			// Names that begin with "_" cannot be kept: WordPress treats those keys as private.
			if ( ! $type || ( '' !== $name && '_' === $name[0] ) ) {
				$skip[] = ( (string) ( $f['label'] ?? $f['name'] ?? $name ) ) . ' (' . $old . ')';
				continue;
			}
			$new = array(
				'id'       => (string) ( $f['key'] ?? '' ),
				'type'     => $type,
				'label'    => (string) ( 'meta-box' === $from ? ( $f['name'] ?? $name ) : ( $f['label'] ?? $name ) ),
				'name'     => $name,
				'help'     => (string) ( $f['instructions'] ?? ( $f['desc'] ?? ( $f['description'] ?? '' ) ) ),
				'required' => ! empty( $f['required'] ),
				'prefix'   => is_scalar( $f['prepend'] ?? '' ) ? (string) ( $f['prepend'] ?? '' ) : '',
				'suffix'   => is_scalar( $f['append'] ?? '' ) ? (string) ( $f['append'] ?? '' ) : '',
				'placeholder' => is_scalar( $f['placeholder'] ?? '' ) ? (string) ( $f['placeholder'] ?? '' ) : '',
				'maxlength' => $f['maxlength'] ?? '',
				'min'      => is_numeric( $f['min'] ?? '' ) ? $f['min'] : '',
				'max'      => is_numeric( $f['max'] ?? '' ) ? $f['max'] : '',
				'step'     => is_numeric( $f['step'] ?? '' ) ? $f['step'] : '',
				'message'  => (string) ( $f['message'] ?? '' ),
			);
			$default = $f['default_value'] ?? ( $f['std'] ?? '' );
			if ( ! in_array( $type, array( 'group', 'repeater', 'flexible', 'message' ), true ) ) {
				$new['default'] = is_array( $default ) ? implode( ',', array_filter( $default, 'is_scalar' ) ) : (string) $default;
			}
			$width = (int) ( $f['wrapper']['width'] ?? 0 );
			foreach ( array( 25, 33, 50, 66, 75, 100 ) as $step ) {
				if ( $width && $width <= $step + 2 ) {
					$new['width'] = (string) $step;
					break;
				}
			}
			if ( 'password' === $old ) {
				$new['show'] = 'no';
			}
			$choices = $f['choices'] ?? ( $f['options'] ?? array() );
			if ( 'pods' === $from && 'select' === $type ) {
				$choices = array();
				foreach ( preg_split( '/\R/', (string) ( $f['pick_custom'] ?? '' ) ) as $line ) {
					$parts = array_map( 'trim', explode( '|', $line, 2 ) );
					$choices[ $parts[0] ] = $parts[1] ?? $parts[0];
				}
			}
			foreach ( is_array( $choices ) ? $choices : array() as $value => $label ) {
				if ( is_scalar( $label ) ) {
					$new['choices'][] = array( (string) $value, (string) $label );
				} elseif ( isset( $label['value'] ) ) {
					$new['choices'][] = array( (string) $label['value'], (string) ( $label['label'] ?? $label['value'] ) );
				}
			}
			$many            = ! empty( $f['multiple'] ) || 'relationship' === $old || in_array( $f['field_type'] ?? '', array( 'checkbox', 'multi_select' ), true ) || 'multi' === ( $f['pick_format_type'] ?? '' );
			$new['multiple'] = $many;
			$new['repeat']   = ! empty( $f['clone'] ) || in_array( $old, array( 'file_advanced', 'file_upload' ), true );
			if ( 'post' === $type ) {
				$types             = array_values( array_filter( (array) ( 'pods' === $from ? ( $f['pick_val'] ?? '' ) : ( $f['post_type'] ?? '' ) ) ) );
				$new['post_types'] = $types;
				if ( array( 'product' ) === $types ) {
					$new['type'] = 'product';
				}
			}
			if ( 'term' === $type ) {
				$new['taxonomy'] = (string) ( 'pods' === $from ? ( $f['pick_val'] ?? '' ) : current( (array) ( $f['taxonomy'] ?? '' ) ) );
			}
			if ( 'switch' === $type ) {
				$new['on_text']  = (string) ( $f['ui_on_text'] ?? '' );
				$new['off_text'] = (string) ( $f['ui_off_text'] ?? '' );
			}
			if ( ! empty( $f['sub_fields'] ) || 'group' === $old && ! empty( $f['fields'] ) ) {
				$new['sub'] = self::fields( (array) ( $f['sub_fields'] ?? $f['fields'] ), $from, $skip );
			}
			if ( 'group' === $old && ! empty( $f['clone'] ) ) {
				$new['type'] = 'repeater';
			}
			foreach ( (array) ( $f['layouts'] ?? array() ) as $layout ) {
				$new['layouts'][] = array( 'id' => (string) ( $layout['key'] ?? '' ), 'name' => (string) ( $layout['name'] ?? '' ), 'label' => (string) ( $layout['label'] ?? '' ), 'sub' => self::fields( (array) ( $layout['sub_fields'] ?? array() ), $from, $skip ) );
			}
			if ( in_array( $type, array( 'repeater', 'flexible' ), true ) ) {
				$new['min_rows'] = $new['min'];
				$new['max_rows'] = $new['max'];
				$new['min']      = '';
				$new['max']      = '';
				$new['add_text'] = (string) ( $f['button_label'] ?? '' );
			}
			foreach ( is_array( $f['conditional_logic'] ?? 0 ) ? $f['conditional_logic'] : array() as $any ) {
				$all = array();
				foreach ( (array) $any as $rule ) {
					$ops   = array( '==' => '==', '!=' => '!=', '==contains' => 'contains', '==empty' => 'empty', '!=empty' => 'filled', '>' => '>', '<' => '<' );
					$all[] = array( 'field' => $rule['field'] ?? '', 'op' => $ops[ $rule['operator'] ?? '==' ] ?? '==', 'value' => (string) ( $rule['value'] ?? '' ) );
				}
				$new['conditions'][] = $all;
			}
			$out[] = $new;
		}
		return $out;
	}

	/** Meta Box groups, which are written in code, so the plugin must be active. */
	private static function meta_boxes() {
		$out = array();
		foreach ( defined( 'RWMB_VER' ) ? (array) apply_filters( 'rwmb_meta_boxes', array() ) : array() as $box ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Meta Box's own filter.
			if ( empty( $box['fields'] ) ) {
				continue;
			}
			$types = array_values( (array) ( $box['post_types'] ?? ( $box['pages'] ?? 'post' ) ) );
			$data  = ! empty( $box['taxonomies'] ) ? array( 'on' => 'term', 'on_types' => (array) $box['taxonomies'] ) : ( in_array( 'product', $types, true ) ? array( 'on' => 'product' ) : array( 'on' => 'post', 'on_types' => $types ) );
			$out[] = array( 'title' => (string) ( $box['title'] ?? 'Meta Box' ), 'fields' => (array) $box['fields'], 'data' => $data );
		}
		return $out;
	}

	/** Pods: each pod that extends a post type, taxonomy or users. */
	private static function pods() {
		$out = array();
		foreach ( self::posts( '_pods_pod' ) as $pod ) {
			$kind   = (string) get_post_meta( $pod->ID, 'type', true );
			$fields = array();
			foreach ( self::posts( '_pods_field', $pod->ID ) as $post ) {
				$field = array( 'name' => $post->post_name, 'label' => $post->post_title, 'description' => $post->post_content );
				foreach ( get_post_meta( $post->ID ) as $key => $values ) {
					$field[ $key ] = is_serialized( $values[0] ) ? self::data( $values[0] ) : $values[0];
				}
				$fields[] = $field;
			}
			if ( ! $fields || ! in_array( $kind, array( 'post_type', 'taxonomy', 'user' ), true ) ) {
				continue;
			}
			$data  = 'user' === $kind ? array( 'on' => 'user' ) : ( 'taxonomy' === $kind ? array( 'on' => 'term', 'on_types' => array( $pod->post_name ) ) : ( 'product' === $pod->post_name ? array( 'on' => 'product' ) : array( 'on' => 'post', 'on_types' => array( $pod->post_name ) ) ) );
			$out[] = array( 'title' => $pod->post_title, 'fields' => $fields, 'data' => $data );
		}
		return $out;
	}
}
