<?php
/**
 * Variation Swatches: the Attributes tab, and the live preview of the swatch style editor.
 *
 * Applying a template to an attribute gives the attribute a swatch style of its own: a layout whose
 * "Use for these attributes" names only that attribute. It wins over styles for every attribute. One such
 * style is kept per template, so going back to a template finds its customizations again; only one of an
 * attribute's own styles is active.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Swatches_Attributes class.
 */
class ShopGlut_Swatches_Attributes {

	const MODULE = 'product-swatches';

	/** Choices shown in a card's preview. */
	const SHOWN = 8;

	/**
	 * The module.
	 *
	 * @var ShopGlut_Module
	 */
	private $module;

	/**
	 * Constructor.
	 *
	 * @param ShopGlut_Module $module Module.
	 */
	public function __construct( $module ) {
		$this->module = $module;
		foreach ( array( 'attributes', 'attribute_templates', 'attribute_apply', 'attribute_customize', 'attribute_reset', 'attribute_type', 'template_previews', 'term_image', 'attribute_save', 'attribute_delete', 'terms', 'term_save', 'term_delete', 'term_fill', 'style_preview' ) as $action ) {
			add_action( 'wp_ajax_shopglut_swatch_' . $action, array( $this, 'ajax_' . $action ) );
		}
		add_action( 'shopglut_admin_enqueue_scripts', array( $this, 'editor_assets' ) );
		add_action( 'admin_init', array( $this, 'resolve_template_url' ), 1 );
		add_action( 'admin_menu', array( $this, 'old_addresses' ), 1 );
	}

	/**
	 * "Swatch setup" and "Swatch terms" were tabs of their own: their addresses lead here.
	 *
	 * @return void
	 */
	public function old_addresses() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only reads the address.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// phpcs:enable
		if ( in_array( $page, array( 'sgs-wizard', 'shopglut-swatch-terms' ), true ) || ( 'shopglut-product-swatches' === $page && in_array( $tab, array( 'setup', 'terms' ), true ) ) ) {
			wp_safe_redirect( ShopGlut_Admin::tab_url( self::MODULE, 'attributes' ) );
			exit;
		}
	}

	/**
	 * The name a template has in an editor address (…&template=image-thumbnail).
	 *
	 * @param string $title Template title.
	 * @return string
	 */
	public static function template_slug( $title ) {
		return sanitize_title( $title );
	}

	/**
	 * Address of the editor of a ready-made template: it names the template, and the one saved copy of it
	 * is found (or made) when the page opens.
	 *
	 * @param string $title Template title.
	 * @return string
	 */
	public static function template_url( $title ) {
		return ShopGlut_Admin::url(
			'shopglut-layout',
			array(
				'module'   => self::MODULE,
				'template' => self::template_slug( $title ),
			)
		);
	}

	/**
	 * Open the editor of a template named in the address: find its saved copy, or make it, and carry on as
	 * an editor address with a layout.
	 *
	 * @return void
	 */
	public function resolve_template_url() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only picks which saved style the editor opens.
		if ( ! isset( $_GET['page'], $_GET['module'] ) || 'shopglut-layout' !== $_GET['page'] || self::MODULE !== $_GET['module'] || ! empty( $_GET['layout_id'] ) ) {
			return;
		}
		if ( isset( $_GET['attribute'] ) && function_exists( 'wc_get_attribute_taxonomies' ) && current_user_can( ShopGlut_Admin::cap( 'module:' . self::MODULE ) ) ) {
			$name = sanitize_title( wp_unslash( $_GET['attribute'] ) );
			foreach ( wc_get_attribute_taxonomies() as $attribute ) {
				if ( $attribute->attribute_name === $name ) {
					$id = self::own_style_for( $attribute, isset( $_GET['template'] ) ? sanitize_title( wp_unslash( $_GET['template'] ) ) : '' );
					if ( $id ) {
						$_GET['layout_id']     = $id;
						$_REQUEST['layout_id'] = $id;
					}
					return;
				}
			}
			return;
		}
		if ( ! isset( $_GET['template'] ) ) {
			return;
		}
		$slug = sanitize_title( wp_unslash( $_GET['template'] ) );
		// phpcs:enable
		foreach ( $this->module->get_templates() as $id => $template ) {
			if ( self::template_slug( $template['title'] ) !== $slug || $template['locked'] ) {
				continue;
			}
			$layout = self::template_style( $id );
			$new    = $layout ? (int) $layout['id'] : (int) ShopGlut_Layouts::create(
				self::MODULE,
				array(
					'name'     => $template['title'],
					'template' => $id,
					'status'   => 'draft',
					'settings' => array(),
				)
			);
			if ( $new ) {
				$_GET['layout_id']     = $new;
				$_REQUEST['layout_id'] = $new;
			}
			return;
		}
	}

	/* ---------------------------------------------------------------------
	 * Data
	 * ------------------------------------------------------------------- */

	/**
	 * The attributes a style is limited to.
	 *
	 * @param array $layout Layout.
	 * @return string[]
	 */
	private static function limited_to( $layout ) {
		return array_values( array_filter( (array) ( $layout['settings']['display']['attributes'] ?? array() ) ) );
	}

	/**
	 * The styles that belong to one attribute alone, newest first.
	 *
	 * @param string $taxonomy Attribute taxonomy.
	 * @return array[]
	 */
	public static function own_styles( $taxonomy ) {
		$all = ShopGlut_Layouts::query( self::MODULE, array( 'per_page' => 200 ) );
		return array_values(
			array_filter(
				$all['items'],
				static function ( $layout ) use ( $taxonomy ) {
					return array( $taxonomy ) === self::limited_to( $layout );
				}
			)
		);
	}

	/**
	 * The adjusted copy of a ready-made template that is not limited to attributes (made on the Templates
	 * page). New attribute styles start from it.
	 *
	 * @param string $template Template ID.
	 * @return array|null Layout.
	 */
	public static function template_style( $template ) {
		$all = ShopGlut_Layouts::query( self::MODULE, array( 'per_page' => 200 ) );
		foreach ( $all['items'] as $layout ) {
			if ( $layout['template'] === $template && ! self::limited_to( $layout ) ) {
				return $layout;
			}
		}
		return null;
	}

	/**
	 * Settings of the adjusted template, without where it applies.
	 *
	 * @param string $template Template ID.
	 * @return array
	 */
	public static function template_settings( $template ) {
		$layout   = self::template_style( $template );
		$settings = $layout ? (array) $layout['settings'] : array();
		unset( $settings['display'] );
		return array_filter( $settings, static function ( $v ) {
			return array() !== $v && '' !== $v && null !== $v;
		} );
	}

	/**
	 * Choices of an attribute for a preview; a few sample ones when it has none yet.
	 *
	 * @param string $taxonomy Attribute taxonomy.
	 * @param int    $limit    How many.
	 * @return array terms, sample.
	 */
	private static function choices( $taxonomy, $limit ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => $limit,
			)
		);
		$out   = array();
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$out[] = array(
				'value' => $term->slug,
				'name'  => $term->name,
				'data'  => ShopGlut_Swatches::term_data( $term ),
				'term'  => $term,
			);
		}
		$sample = ! $out;
		if ( $sample ) {
			foreach ( array(
				'Blue'  => '#2563eb',
				'Green' => '#16a34a',
				'Red'   => '#dc2626',
			) as $name => $color ) {
				$out[] = array(
					'value' => strtolower( $name ),
					'name'  => $name,
					'data'  => array(
						'color' => $color,
						'image' => '',
						'label' => '',
					),
					'term'  => null,
				);
			}
		}
		return array(
			'terms'  => $out,
			'sample' => $sample,
		);
	}

	/**
	 * Preview of an attribute with a configuration.
	 *
	 * @param array|null $config      Configuration (null: WooCommerce's dropdown).
	 * @param string     $taxonomy    Attribute taxonomy.
	 * @param array      $terms       Choices.
	 * @param bool       $unavailable Show one choice as unavailable.
	 * @return array html, css, styles.
	 */
	private static function draw( $config, $taxonomy, $terms, $unavailable = false ) {
		if ( ! $config ) {
			$html = '<select style="min-width:180px;padding:8px">';
			foreach ( $terms as $t ) {
				$html .= '<option>' . esc_html( $t['name'] ) . '</option>';
			}
			return array(
				'html'   => $html . '</select>',
				'css'    => '',
				'styles' => array(),
			);
		}
		return ShopGlut_Swatches::instance()->preview( $config, $taxonomy, new WC_Product_Simple(), $terms, $unavailable );
	}

	/**
	 * Everything the tab shows about one attribute.
	 *
	 * @param object $attribute Attribute row.
	 * @param array  $templates Module templates.
	 * @return array
	 */
	private function card( $attribute, $templates ) {
		$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
		$choices  = self::choices( $taxonomy, self::SHOWN );
		$layout   = shopglut_get_active_layout( self::MODULE, array( 'taxonomy' => $taxonomy ) );
		$config   = ShopGlut_Swatches::instance()->config( $taxonomy, new WC_Product_Simple(), 'other' );

		if ( $layout ) {
			$source = array( $taxonomy ) === self::limited_to( $layout ) ? 'own' : 'shared';
		} else {
			$source = $config ? 'type' : 'dropdown';
		}
		$count = wp_count_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		return array(
			'taxonomy'       => $taxonomy,
			'id'             => (int) $attribute->attribute_id,
			'label'          => $attribute->attribute_label,
			'slug'           => $attribute->attribute_name,
			'type'           => $attribute->attribute_type,
			'orderby'        => $attribute->attribute_orderby,
			// What the values need: the kind of swatch drawn now, else the attribute's type.
			'kind'           => $config ? $config['kind'] : $attribute->attribute_type,
			'name_inside'    => ! empty( $config['own_inside'] ),
			'archives'       => (bool) $attribute->attribute_public,
			'term_names'     => self::term_names( $taxonomy ),
			'terms'          => is_wp_error( $count ) ? 0 : (int) $count,
			'sample'         => $choices['sample'],
			'source'         => $source,
			'style_name'     => $layout ? $layout['name'] : '',
			'template'       => $layout ? $layout['template'] : '',
			'template_title' => $layout && isset( $templates[ $layout['template'] ] ) ? $templates[ $layout['template'] ]['title'] : '',
			'style_url'      => $layout ? ShopGlut_Admin::url( 'shopglut-layout', array( 'layout_id' => $layout['id'] ) ) : '',
			// A saved style can say "keep WooCommerce's dropdown".
			'preview'        => self::draw( $config, $taxonomy, $choices['terms'] ),
			/**
			 * Values of the further attribute fields (shopglut_swatch_attribute_fields).
			 *
			 * @param array  $extra Field key => value.
			 * @param string $slug  Attribute slug.
			 */
			'extra'          => (object) apply_filters( 'shopglut_swatch_attribute_extra', array(), $attribute->attribute_name ),
		);
	}

	/**
	 * The first few term names of an attribute.
	 *
	 * @param string $taxonomy Attribute taxonomy.
	 * @return string[]
	 */
	private static function term_names( $taxonomy ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 6,
			)
		);
		return is_wp_error( $terms ) ? array() : wp_list_pluck( $terms, 'name' );
	}

	/**
	 * Style sheets every preview needs.
	 *
	 * @return string[]
	 */
	private function base_styles() {
		$styles = array( $this->module->url . 'frontend/assets/swatches.css?m=' . filemtime( $this->module->dir . 'frontend/assets/swatches.css' ) );
		/**
		 * Style sheets of the admin swatch previews.
		 *
		 * @param string[] $styles Addresses.
		 */
		return (array) apply_filters( 'shopglut_swatch_preview_styles', $styles );
	}

	/* ---------------------------------------------------------------------
	 * Requests
	 * ------------------------------------------------------------------- */

	/**
	 * Check an Attributes tab request and return its attribute row ('' attribute: none needed).
	 *
	 * @param bool $needs_attribute The request names an attribute.
	 * @return object|null
	 */
	private static function check( $needs_attribute = true ) {
		check_ajax_referer( 'shopglut_admin', 'nonce' );
		if ( ! current_user_can( ShopGlut_Admin::cap( 'module:' . self::MODULE ) ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'shopglut' ) ), 403 );
		}
		if ( ! $needs_attribute ) {
			return null;
		}
		$taxonomy = isset( $_REQUEST['attribute'] ) ? sanitize_key( wp_unslash( $_REQUEST['attribute'] ) ) : '';
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			if ( wc_attribute_taxonomy_name( $attribute->attribute_name ) === $taxonomy ) {
				return $attribute;
			}
		}
		wp_send_json_error( array( 'message' => __( 'This attribute does not exist.', 'shopglut' ) ) );
	}

	/**
	 * Answer with one attribute's new state.
	 *
	 * @param int $id Attribute ID.
	 * @return void
	 */
	private function answer( $id ) {
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			if ( (int) $attribute->attribute_id === $id ) {
				wp_send_json_success( array( 'attribute' => $this->card( $attribute, $this->module->get_templates() ) ) );
			}
		}
		wp_send_json_error();
	}

	/**
	 * The list.
	 *
	 * @return void
	 */
	public function ajax_attributes() {
		self::check( false );
		$templates = $this->module->get_templates();
		$list      = array();
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$list[] = $this->card( $attribute, $templates );
		}
		wp_send_json_success(
			array(
				'attributes' => $list,
				'styles'     => $this->base_styles(),
				'orderbys'   => array(
					'menu_order' => __( 'Custom ordering', 'shopglut' ),
					'name'       => __( 'Name', 'shopglut' ),
					'name_num'   => __( 'Name (numeric)', 'shopglut' ),
					'id'         => __( 'Term ID', 'shopglut' ),
				),
				'can_manage' => current_user_can( 'manage_product_terms' ),
				/**
				 * Further fields of the attribute form: key, label, type (text, textarea), help.
				 *
				 * @param array[] $fields Fields.
				 */
				'fields'     => array_values( (array) apply_filters( 'shopglut_swatch_attribute_fields', array() ) ),
				/**
				 * Tools for many values at once: add (bool), import (bool), export (address).
				 *
				 * @param array $tools Tools.
				 */
				'tools'      => (object) ( current_user_can( 'manage_product_terms' ) ? apply_filters( 'shopglut_swatch_value_tools', array() ) : array() ),
			)
		);
	}

	/**
	 * The example choices with a sample picture each (images/sample/), so image templates show images
	 * whatever the store sells.
	 *
	 * @param array $terms Example choices.
	 * @return array
	 */
	private function picture_terms( $terms ) {
		foreach ( $terms as $i => $term ) {
			$terms[ $i ]['data']['image'] = $this->module->url . 'images/sample/sample-' . ( ( $i % 5 ) + 1 ) . '.svg';
		}
		return $terms;
	}

	/**
	 * Every free and Pro template drawn once, with one example attribute (Color) and the adjusted settings of
	 * the template: the pictures of the Templates page.
	 *
	 * @return void
	 */
	public function ajax_template_previews() {
		self::check( false );
		$sample      = self::choices( 'pa_', 5 );
		$with_images = $this->picture_terms( $sample['terms'] );
		$out         = array();
		foreach ( $this->module->get_templates() as $id => $template ) {
			$n      = (int) preg_replace( '/\D/', '', $id );
			$layout = array(
				'id'       => 9000000 + $n,
				'template' => $id,
				'settings' => self::template_settings( $id ),
			);
			$config = ShopGlut_Swatches::instance()->style_config( $layout );
			// A template from 11 on is drawn only when the extension that adds its look is there.
			if ( $config && ( $n <= 10 || $config['variant'] ) ) {
				$terms = in_array( $config['kind'], array( 'image', 'image-label' ), true ) ? $with_images : $sample['terms'];
				$out[ $id ] = self::draw( $config, 'pa_color', $terms, true );
			}
		}
		wp_send_json_success( array( 'previews' => $out, 'styles' => $this->base_styles() ) );
	}

	/**
	 * Every template drawn with one attribute's choices, with the settings the attribute already has for it.
	 *
	 * @return void
	 */
	public function ajax_attribute_templates() {
		$attribute = self::check();
		$taxonomy  = wc_attribute_taxonomy_name( $attribute->attribute_name );
		$choices   = self::choices( $taxonomy, 5 );
		$saved     = array();
		foreach ( self::own_styles( $taxonomy ) as $layout ) {
			if ( ! isset( $saved[ $layout['template'] ] ) || 'active' === $layout['status'] ) {
				$saved[ $layout['template'] ] = $layout;
			}
		}
		$out = array();
		foreach ( $this->module->get_templates() as $id => $template ) {
			$n      = (int) preg_replace( '/\D/', '', $id );
			$layout = $saved[ $id ] ?? array(
				'id'       => 9000000 + $n,
				'template' => $id,
				'settings' => self::template_settings( $id ),
			);
			$config = $template['locked'] ? null : ShopGlut_Swatches::instance()->style_config( $layout );
			$out[]  = array(
				'id'      => $id,
				'title'   => $template['title'],
				'description' => $template['description'],
				'pro'     => (bool) $template['pro'],
				'locked'  => (bool) $template['locked'],
				'image'   => $template['image'],
				'saved'   => isset( $saved[ $id ] ),
				'preview' => $config ? self::draw( $config, $taxonomy, $choices['terms'] ) : null,
			);
		}
		wp_send_json_success( array( 'templates' => $out ) );
	}

	/**
	 * Give an attribute its own style from a template and switch it on.
	 *
	 * @param object     $attribute Attribute row.
	 * @param string     $template  Template ID.
	 * @param array|null $copy      Settings to start from when the style is new.
	 * @return int Layout ID (0 on failure).
	 */
	public static function use_template( $attribute, $template, $copy = null ) {
		$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
		$own      = self::own_styles( $taxonomy );
		$target   = null;
		foreach ( $own as $layout ) {
			if ( $layout['template'] === $template && ( ! $target || 'active' === $layout['status'] ) ) {
				$target = $layout;
			}
		}
		// It must come before every other active style of this attribute with the same reach.
		$priority = 10;
		foreach ( ShopGlut_Layouts::active( self::MODULE ) as $other ) {
			$only = self::limited_to( $other );
			if ( in_array( $taxonomy, $only, true ) && ( ! $target || (int) $other['id'] !== (int) $target['id'] ) ) {
				$priority = max( $priority, (int) $other['priority'] + 1 );
			}
		}
		foreach ( $own as $layout ) {
			if ( 'active' === $layout['status'] && ( ! $target || $layout['id'] !== $target['id'] ) ) {
				ShopGlut_Layouts::update( $layout['id'], array( 'status' => 'draft' ) );
			}
		}
		if ( $target ) {
			ShopGlut_Layouts::update(
				$target['id'],
				array(
					'status'   => 'active',
					'priority' => max( $priority, (int) $target['priority'] ),
				)
			);
			return (int) $target['id'];
		}
		$settings            = is_array( $copy ) ? $copy : self::template_settings( $template );
		$settings['display'] = array( 'attributes' => array( $taxonomy ) );
		return (int) ShopGlut_Layouts::create(
			self::MODULE,
			array(
				/* translators: %s: attribute name */
				'name'     => sprintf( __( '%s swatches', 'shopglut' ), $attribute->attribute_label ),
				'template' => $template,
				'status'   => 'active',
				'priority' => $priority,
				'settings' => $settings,
			)
		);
	}

	/**
	 * Apply a template.
	 *
	 * @return void
	 */
	public function ajax_attribute_apply() {
		$attribute = self::check();
		$template  = isset( $_POST['template'] ) ? shopglut_sanitize_template( wp_unslash( $_POST['template'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked above; sanitized here.
		$templates = $this->module->get_templates();
		if ( ! isset( $templates[ $template ] ) || $templates[ $template ]['locked'] ) {
			wp_send_json_error( array( 'message' => __( 'This template needs ShopGlut Pro.', 'shopglut' ) ) );
		}
		if ( ! self::use_template( $attribute, $template ) ) {
			wp_send_json_error( array( 'message' => __( 'The style could not be saved.', 'shopglut' ) ) );
		}
		$this->answer( (int) $attribute->attribute_id );
	}

	/**
	 * Open the attribute's own style in the editor, making it first when the attribute has none: from the
	 * shared style it uses now (with that style's settings), else from the template closest to its look.
	 *
	 * @return void
	 */
	public function ajax_attribute_customize() {
		$attribute = self::check();
		$id = self::own_style_id( $attribute );
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'The style could not be saved.', 'shopglut' ) ) );
		}
		wp_send_json_success( array( 'edit_url' => $this->attribute_url( $attribute, $id ) ) );
	}

	/**
	 * The attribute's own style: the one in use, else one made from the shared style it follows, else from
	 * the template closest to its type.
	 *
	 * @param object $attribute Attribute row.
	 * @return int Layout ID (0 on failure).
	 */
	public static function own_style_id( $attribute ) {
		$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
		$layout   = shopglut_get_active_layout( self::MODULE, array( 'taxonomy' => $taxonomy ) );
		if ( $layout && array( $taxonomy ) === self::limited_to( $layout ) ) {
			return (int) $layout['id'];
		}
		if ( $layout ) {
			return (int) self::use_template( $attribute, $layout['template'], $layout['settings'] );
		}
		$closest = array(
			'color'  => 'template3',
			'image'  => 'template5',
			'button' => 'template2',
			'radio'  => 'template7',
		);
		return (int) self::use_template( $attribute, $closest[ $attribute->attribute_type ] ?? 'template2' );
	}

	/**
	 * The attribute's own style of the template named in an address, else its own style.
	 *
	 * @param object $attribute Attribute row.
	 * @param string $slug      Template name in the address ('' for any).
	 * @return int Layout ID (0 on failure).
	 */
	public function own_style_for( $attribute, $slug ) {
		if ( $slug ) {
			$templates = $this->module->get_templates();
			foreach ( self::own_styles( wc_attribute_taxonomy_name( $attribute->attribute_name ) ) as $layout ) {
				if ( isset( $templates[ $layout['template'] ] ) && self::template_slug( $templates[ $layout['template'] ]['title'] ) === $slug ) {
					return (int) $layout['id'];
				}
			}
		}
		return self::own_style_id( $attribute );
	}

	/**
	 * Address of the editor of an attribute's own style: it names the attribute and the template.
	 *
	 * @param object $attribute Attribute row.
	 * @param int    $id        Layout ID of the style.
	 * @return string
	 */
	public function attribute_url( $attribute, $id ) {
		$layout    = ShopGlut_Layouts::get( $id );
		$templates = $this->module->get_templates();
		$args      = array(
			'module'    => self::MODULE,
			'attribute' => $attribute->attribute_name,
		);
		if ( $layout && isset( $templates[ $layout['template'] ] ) ) {
			$args['template'] = self::template_slug( $templates[ $layout['template'] ]['title'] );
		}
		return ShopGlut_Admin::url( 'shopglut-layout', $args );
	}

	/**
	 * Stop using the attribute's own styles (they are kept as drafts).
	 *
	 * @return void
	 */
	public function ajax_attribute_reset() {
		$attribute = self::check();
		foreach ( self::own_styles( wc_attribute_taxonomy_name( $attribute->attribute_name ) ) as $layout ) {
			if ( 'active' === $layout['status'] ) {
				ShopGlut_Layouts::update( $layout['id'], array( 'status' => 'draft' ) );
			}
		}
		$this->answer( (int) $attribute->attribute_id );
	}

	/**
	 * Change an attribute's type.
	 *
	 * @return void
	 */
	public function ajax_attribute_type() {
		$attribute = self::check();
		$type      = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		if ( ! current_user_can( 'manage_product_terms' ) || ! in_array( $type, array( 'select', 'color', 'image', 'button', 'radio' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'shopglut' ) ) );
		}
		$result = wc_update_attribute(
			(int) $attribute->attribute_id,
			array(
				'name'         => $attribute->attribute_label,
				'slug'         => $attribute->attribute_name,
				'type'         => $type,
				'order_by'     => $attribute->attribute_orderby,
				'has_archives' => (bool) $attribute->attribute_public,
			)
		);
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		$this->answer( (int) $attribute->attribute_id );
	}

	/* ---------------------------------------------------------------------
	 * Add, edit and delete attributes and their terms
	 * ------------------------------------------------------------------- */

	/**
	 * Only people who manage product terms may change attributes and terms.
	 *
	 * @return void
	 */
	private static function manage() {
		if ( ! current_user_can( 'manage_product_terms' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'shopglut' ) ), 403 );
		}
	}

	/**
	 * Add or edit an attribute.
	 *
	 * @return void
	 */
	public function ajax_attribute_save() {
		self::check( false );
		self::manage();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in check().
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$args = array(
			'name'         => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'slug'         => isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '',
			'type'         => 'select',
			'order_by'     => isset( $_POST['orderby'] ) ? sanitize_key( wp_unslash( $_POST['orderby'] ) ) : 'menu_order',
			'has_archives' => ! empty( $_POST['archives'] ) && 'false' !== $_POST['archives'] && '0' !== $_POST['archives'],
		);
		// phpcs:enable
		// The template decides how swatches look, so the form has no type: an attribute keeps the one it has.
		if ( $id ) {
			$current = wc_get_attribute( $id );
			if ( $current ) {
				$args['type'] = $current->type;
			}
		}
		if ( ! in_array( $args['order_by'], array( 'menu_order', 'name', 'name_num', 'id' ), true ) ) {
			$args['order_by'] = 'menu_order';
		}
		$result = $id ? wc_update_attribute( $id, $args ) : wc_create_attribute( $args );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		$saved = wc_get_attribute( (int) $result );
		if ( ! empty( $current ) && $saved && $saved->slug !== $current->slug ) {
			self::rename_in_styles( $current->slug, $saved->slug );
		}
		/**
		 * An attribute was saved in the Attributes tab; the request is already checked.
		 *
		 * @param string $slug  Attribute slug without pa_.
		 * @param array  $extra Values of the further fields that were sent.
		 * @param string $old   Slug before saving ('' for a new attribute).
		 */
		do_action( 'shopglut_swatch_attribute_saved', $saved ? preg_replace( '/^pa_/', '', $saved->slug ) : '', self::extra(), empty( $current ) ? '' : preg_replace( '/^pa_/', '', $current->slug ) );
		$this->answer( (int) $result );
	}

	/**
	 * The further fields of a request, not sanitized.
	 *
	 * @return array
	 */
	private static function extra() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in check(); each field is sanitized by whoever added it.
		$extra = isset( $_POST['extra'] ) ? json_decode( wp_unslash( $_POST['extra'] ), true ) : array();
		return is_array( $extra ) ? array_filter( $extra, 'is_scalar' ) : array();
	}

	/**
	 * An attribute got a new slug: its styles follow.
	 *
	 * @param string $old Old taxonomy.
	 * @param string $new New taxonomy.
	 * @return void
	 */
	private static function rename_in_styles( $old, $new ) {
		foreach ( ShopGlut_Layouts::query( self::MODULE, array( 'per_page' => 200 ) )['items'] as $layout ) {
			$only = self::limited_to( $layout );
			if ( in_array( $old, $only, true ) ) {
				$settings                          = (array) $layout['settings'];
				$settings['display']['attributes'] = array_map(
					static function ( $name ) use ( $old, $new ) {
						return $old === $name ? $new : $name;
					},
					$only
				);
				ShopGlut_Layouts::update( $layout['id'], array( 'settings' => $settings ) );
			}
		}
	}

	/**
	 * Delete an attribute and all its terms.
	 *
	 * @return void
	 */
	public function ajax_attribute_delete() {
		$attribute = self::check();
		self::manage();
		if ( ! wc_delete_attribute( (int) $attribute->attribute_id ) ) {
			wp_send_json_error( array( 'message' => __( 'The attribute could not be deleted.', 'shopglut' ) ) );
		}
		wp_send_json_success( array( 'deleted' => wc_attribute_taxonomy_name( $attribute->attribute_name ) ) );
	}

	/**
	 * One term as the terms window shows it.
	 *
	 * @param WP_Term $term Term.
	 * @return array
	 */
	private static function term_row( $term ) {
		return array(
			'id'          => $term->term_id,
			'name'        => $term->name,
			'slug'        => $term->slug,
			'description' => $term->description,
			'count'       => (int) $term->count,
			'color'       => (string) get_term_meta( $term->term_id, ShopGlut_Swatches::META_COLOR, true ),
			'label'       => (string) get_term_meta( $term->term_id, ShopGlut_Swatches::META_LABEL, true ),
			'image'       => ShopGlut_Swatches::term_data( $term )['image'],
			'image_id'    => (int) get_term_meta( $term->term_id, ShopGlut_Swatches::META_IMAGE, true ),
			/**
			 * Values of the further fields of a value (shopglut_swatch_value_fields).
			 *
			 * @param array   $extra Field key => value (an image field: array( id, url )).
			 * @param WP_Term $term  Term.
			 */
			'extra'       => (object) apply_filters( 'shopglut_swatch_value_extra', array(), $term ),
		);
	}

	/**
	 * Every term of an attribute.
	 *
	 * @param object $attribute Attribute row.
	 * @return WP_Term[]
	 */
	private static function all_terms( $attribute ) {
		$terms = get_terms(
			array(
				'taxonomy'   => wc_attribute_taxonomy_name( $attribute->attribute_name ),
				'hide_empty' => false,
			)
		);
		return is_wp_error( $terms ) ? array() : $terms;
	}

	/**
	 * An attribute's terms.
	 *
	 * @return void
	 */
	public function ajax_terms() {
		$attribute = self::check();
		wp_send_json_success(
			array(
				'terms'  => array_map( array( __CLASS__, 'term_row' ), self::all_terms( $attribute ) ),
				/**
				 * Further fields of a value: key, label, type (text, number, colors, image), help, kinds (swatch kinds
				 * that use it; none: all).
				 *
				 * @param array[] $fields Fields.
				 */
				'fields' => array_values( (array) apply_filters( 'shopglut_swatch_value_fields', array() ) ),
			)
		);
	}

	/**
	 * Fill in or remove the swatches of every value of an attribute.
	 *
	 * @return void
	 */
	public function ajax_term_fill() {
		$attribute = self::check();
		self::manage();
		$what  = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		$terms = self::all_terms( $attribute );
		if ( 'colors' === $what ) {
			ShopGlut_Swatches_Admin::fill_colors( $terms );
		} elseif ( 'images' === $what ) {
			ShopGlut_Swatches_Admin::fill_images( $terms );
		} elseif ( 'clear' === $what ) {
			foreach ( $terms as $term ) {
				ShopGlut_Swatches_Admin::set_term( $term->term_id, array( 'color' => '', 'image' => 0, 'label' => '' ) );
			}
		}
		$this->answer( (int) $attribute->attribute_id );
	}

	/**
	 * Add or edit a term.
	 *
	 * @return void
	 */
	public function ajax_term_save() {
		$attribute = self::check();
		self::manage();
		$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in check().
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$args = array(
			'slug'        => isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '',
			'description' => isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '',
		);
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		// Only what the form sent changes: it leaves out the fields the template does not use.
		$swatch = array();
		if ( isset( $_POST['color'] ) ) {
			$swatch['color'] = sanitize_text_field( wp_unslash( $_POST['color'] ) );
		}
		if ( isset( $_POST['label'] ) ) {
			$swatch['label'] = sanitize_text_field( wp_unslash( $_POST['label'] ) );
		}
		if ( isset( $_POST['image_id'] ) ) {
			$image           = absint( $_POST['image_id'] );
			$swatch['image'] = $image && wp_attachment_is_image( $image ) ? $image : 0;
		}
		// phpcs:enable
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'A value needs a name.', 'shopglut' ) ) );
		}
		if ( $id ) {
			$term = get_term( $id, $taxonomy );
			if ( ! $term || is_wp_error( $term ) ) {
				wp_send_json_error( array( 'message' => __( 'This value does not exist.', 'shopglut' ) ) );
			}
			$args['name'] = $name;
			$result       = wp_update_term( $id, $taxonomy, $args );
		} else {
			$result = wp_insert_term( $name, $taxonomy, $args );
		}
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		$term_id = (int) $result['term_id'];
		ShopGlut_Swatches_Admin::set_term( $term_id, $swatch );
		/**
		 * A value was saved in the Attributes tab; the request is already checked.
		 *
		 * @param int   $term_id Term.
		 * @param array $extra   Values of the further fields that were sent, not sanitized.
		 */
		do_action( 'shopglut_swatch_value_saved', $term_id, self::extra() );
		$this->answer( (int) $attribute->attribute_id );
	}

	/**
	 * Give a value its picture, or take it away (the style editor of an image template does this).
	 *
	 * @return void
	 */
	public function ajax_term_image() {
		$attribute = self::check();
		self::manage();
		$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in check().
		$term_id = isset( $_POST['term'] ) ? absint( $_POST['term'] ) : 0;
		$image   = isset( $_POST['image_id'] ) ? absint( $_POST['image_id'] ) : 0;
		// phpcs:enable
		$term = $term_id ? get_term( $term_id, $taxonomy ) : null;
		if ( ! $term || is_wp_error( $term ) || ( $image && ! wp_attachment_is_image( $image ) ) ) {
			wp_send_json_error( array( 'message' => __( 'This value does not exist.', 'shopglut' ) ) );
		}
		if ( $image ) {
			update_term_meta( $term_id, ShopGlut_Swatches::META_IMAGE, $image );
		} else {
			delete_term_meta( $term_id, ShopGlut_Swatches::META_IMAGE );
		}
		wp_send_json_success( array( 'image' => ShopGlut_Swatches::term_data( $term )['image'] ) );
	}

	/**
	 * Delete a term.
	 *
	 * @return void
	 */
	public function ajax_term_delete() {
		$attribute = self::check();
		self::manage();
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in check().
		$ok = $id && wp_delete_term( $id, wc_attribute_taxonomy_name( $attribute->attribute_name ) );
		if ( ! $ok || is_wp_error( $ok ) ) {
			wp_send_json_error( array( 'message' => __( 'The value could not be deleted.', 'shopglut' ) ) );
		}
		$this->answer( (int) $attribute->attribute_id );
	}

	/* ---------------------------------------------------------------------
	 * The style editor's preview
	 * ------------------------------------------------------------------- */

	/**
	 * Draw the editor's unsaved settings. Nothing is saved.
	 *
	 * @return void
	 */
	public function ajax_style_preview() {
		$unique = isset( $_POST['unique'] ) ? sanitize_key( wp_unslash( $_POST['unique'] ) ) : '';
		check_ajax_referer( 'appglut_' . $unique, 'nonce' );
		$id     = preg_match( '/^shopglut_layout_(\d+)$/', $unique, $m ) ? (int) $m[1] : 0;
		$layout = $id ? ShopGlut_Layouts::get( $id ) : null;
		$panel  = $layout && self::MODULE === $layout['module'] ? ShopGlut_Panels::layout_panel( $id ) : null;
		if ( ! $panel || ! current_user_can( ShopGlut_Admin::cap( 'module:' . self::MODULE ) ) ) {
			wp_send_json_error( null, 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is sanitized by its field below.
		$data = isset( $_POST['data'] ) ? json_decode( wp_unslash( $_POST['data'] ), true ) : null;
		$data = isset( $data[ $unique ] ) ? $data[ $unique ] : null;
		if ( ! is_array( $data ) ) {
			wp_send_json_error( null, 400 );
		}
		$layout['settings'] = AppGlut::sanitize_fields( $panel->fields(), $data, $panel->get_values() );

		$taxonomy = isset( $_POST['attribute'] ) ? sanitize_key( wp_unslash( $_POST['attribute'] ) ) : '';
		$taxonomy = taxonomy_exists( $taxonomy ) && 0 === strpos( $taxonomy, 'pa_' ) ? $taxonomy : '';
		$choices  = $taxonomy ? self::choices( $taxonomy, 12 ) : self::choices( 'pa_', 12 );
		$config   = ShopGlut_Swatches::instance()->style_config( $layout );
		$preview  = self::draw( $config, $taxonomy ? $taxonomy : 'pa_color', $choices['terms'], true );

		// An image template lets every value of the attribute take its own picture.
		$pictures = array();
		if ( $config && $taxonomy && ! $choices['sample'] && in_array( $config['kind'], array( 'image', 'image-label' ), true ) ) {
			foreach ( $choices['terms'] as $choice ) {
				$pictures[] = array(
					'id'       => $choice['term']->term_id,
					'name'     => $choice['name'],
					'image'    => $choice['data']['image'],
					'image_id' => (int) get_term_meta( $choice['term']->term_id, ShopGlut_Swatches::META_IMAGE, true ),
				);
			}
		}
		wp_send_json_success(
			array_merge(
				$preview,
				array(
					'sample'   => $choices['sample'],
					'off'      => ! $config,
					'pictures' => $pictures,
				)
			)
		);
	}

	/**
	 * The preview above the style editor.
	 *
	 * @param string $page Admin page.
	 * @return void
	 */
	public function editor_assets( $page ) {
		// The Attributes tab lets each value of an image template take a picture from the media library.
		if ( 'shopglut-product-swatches' === $page ) {
			wp_enqueue_media();
			return;
		}
		if ( 'shopglut-layout' !== $page ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- picks the editor's layout; read only.
		$layout = ShopGlut_Layouts::get( isset( $_GET['layout_id'] ) ? absint( $_GET['layout_id'] ) : 0 );
		if ( ! $layout || self::MODULE !== $layout['module'] || ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
			return;
		}
		$only       = self::limited_to( $layout );
		$attributes = array();
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
			// The preview is of the attribute the style is for; a ready-made template (no attribute) shows an example.
			if ( $only && in_array( $taxonomy, $only, true ) ) {
				$attributes[] = array(
					'id'    => $taxonomy,
					'label' => $attribute->attribute_label,
				);
			}
		}
		wp_enqueue_media();
		$file = $this->module->dir . 'admin/swatch-editor.js';
		wp_enqueue_script( 'shopglut-swatch-editor', $this->module->url . 'admin/swatch-editor.js', array( 'jquery' ), SHOPGLUT_VERSION . '.' . filemtime( $file ), true );
		wp_localize_script(
			'shopglut-swatch-editor',
			'shopglutSwatchEditor',
			array(
				'ajax'       => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'shopglut_admin' ),
				'canImages'  => current_user_can( 'manage_product_terms' ),
				'styles'     => $this->base_styles(),
				'attributes' => $attributes,
				'back'       => ShopGlut_Admin::url( 'shopglut-product-swatches' ),
				'i18n'       => array(
					'title'   => __( 'Preview', 'shopglut' ),
					'show'    => __( 'Show with', 'shopglut' ),
					'back'    => __( 'All attributes', 'shopglut' ),
					'unsaved' => __( 'Not saved yet', 'shopglut' ),
					'saved'   => __( 'Saved', 'shopglut' ),
					'sample'  => __( 'Example values.', 'shopglut' ),
					'off'     => __( 'This style keeps WooCommerce’s dropdown (“Replace the variation dropdowns” is off).', 'shopglut' ),
					'failed'  => __( 'The preview could not be loaded.', 'shopglut' ),
					'pictures' => __( 'Image for every value', 'shopglut' ),
					'upload'  => __( 'Upload', 'shopglut' ),
					'change'  => __( 'Change', 'shopglut' ),
					'remove'  => __( 'Remove', 'shopglut' ),
					'choose'  => __( 'Choose an image for this value', 'shopglut' ),
					'note'    => __( 'The last value is shown as unavailable. Click a swatch to see the selected look; hover for tooltips.', 'shopglut' ),
				),
			)
		);
	}
}
