<?php
/**
 * The Customize screen of a Product Tabs template: the list of tabs (shared by all templates), then the look, the
 * behavior and the content panel of this one. A field left empty keeps the template's own look.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Tabs_Fields class.
 */
class ShopGlut_Product_Tabs_Fields {

	/**
	 * Sections of the editor.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function sections( $layout ) {
		$n    = ShopGlut_Product_Tabs_Templates::number( $layout );
		$open = (string) ( $layout['settings']['tab_behavior']['open_first'] ?? '' );
		$out  = array(
			self::section(
				'tabs',
				__( 'Tabs', 'shopglut' ),
				'dashicons-menu-alt',
				array(
					array(
						'type'    => 'notice',
						'style'   => 'info',
						'content' => __( 'Drag to change the order; click a tab to edit it. This list belongs to the store: every template shows the same tabs.', 'shopglut' ),
					),
					array(
						'id'           => ShopGlut_Product_Tabs_List::FIELD,
						'type'         => 'group',
						'title_field'  => 'title',
						'item_title'   => __( 'New tab', 'shopglut' ),
						'button_title' => __( 'Add a tab', 'shopglut' ),
						'class'        => 'sgpt-list',
						'default'      => array(),
						'fields'       => self::row(),
					),
					array( 'id' => ShopGlut_Product_Tabs_List::LOADED, 'type' => 'hidden', 'default' => '', 'class' => 'sgpt-loaded' ),
				)
			),
			array(
				'id'     => ShopGlut_Product_Tabs_Templates::BOX,
				'title'  => __( 'Colors, sizes and icons', 'shopglut' ),
				'icon'   => 'dashicons-admin-appearance',
				'fields' => array(
					array(
						'id'     => ShopGlut_Product_Tabs_Templates::BOX,
						'type'   => 'fieldset',
						'fields' => array(
							array(
								'id'     => 'tab_style',
								'type'   => 'fieldset',
								'fields' => $n ? self::look( $n ) : self::theme_look(),
							),
						),
					),
				),
			),
			self::group( 'tab_behavior', __( 'Behavior and phones', 'shopglut' ), 'dashicons-smartphone', self::behavior( $open ) ),
			self::group(
				'tab_content',
				__( 'Content of the tabs', 'shopglut' ),
				'dashicons-text-page',
				array(
					self::field( 'switcher', 'hide_headings', __( 'Hide the headings inside Description and Additional information', 'shopglut' ), 0 ),
					self::field( 'switcher', 'tables', __( 'Tables: striped rows and sideways scrolling', 'shopglut' ), 0 ),
				)
			),
			self::group(
				'tab_css',
				__( 'Custom CSS', 'shopglut' ),
				'dashicons-editor-code',
				array( self::field( 'textarea', 'custom_css', __( 'CSS for product pages', 'shopglut' ) ) )
			),
		);
		/**
		 * Sections of the Customize screen of a Product Tabs template. ShopGlut Pro adds its options.
		 *
		 * @param array $sections Sections.
		 * @param int   $n        Template number, 0 for the theme's own tabs.
		 */
		return (array) apply_filters( 'shopglut_product_tabs_design_sections', $out, $n );
	}

	/** A section whose fields are saved together. */
	private static function group( $id, $title, $icon, $fields ) {
		return self::section( $id, $title, $icon, array( array( 'id' => $id, 'type' => 'fieldset', 'fields' => $fields ) ) );
	}

	private static function section( $id, $title, $icon, $fields ) {
		return array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'fields' => $fields );
	}

	/** One field. */
	private static function field( $type, $id, $title, $default = '', $extra = array() ) {
		return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
	}

	private static function select( $id, $title, $options, $extra = array() ) {
		return self::field( 'select', $id, $title, (string) array_key_first( $options ), array( 'options' => $options ) + $extra );
	}

	private static function size( $id, $title, $own = '' ) {
		return self::field( 'number', $id, $title, '', array( 'unit' => 'px', 'min' => 0, 'max' => 120, 'placeholder' => $own ) );
	}

	private static function sub( $title ) {
		return array( 'type' => 'subheading', 'content' => $title );
	}

	private static function align( $empty ) {
		return self::select( 'align', __( 'Alignment of the tabs', 'shopglut' ), array( '' => $empty, 'flex-start' => __( 'Left', 'shopglut' ), 'center' => __( 'Center', 'shopglut' ), 'flex-end' => __( 'Right', 'shopglut' ), 'justify' => __( 'Full width', 'shopglut' ) ) );
	}

	/** Look of "Theme tabs": only what can be laid over a theme's own tabs. */
	private static function theme_look() {
		return array(
			self::select( 'look', __( 'Look of the tabs', 'shopglut' ), array( '' => __( 'Theme', 'shopglut' ), 'connected' => __( 'Connected tabs', 'shopglut' ), 'contrast' => __( 'Contrast', 'shopglut' ) ) ),
			self::field( 'color', 'text', __( 'Tab text color', 'shopglut' ) ),
			self::field( 'color', 'on_text', __( 'Open tab text color', 'shopglut' ) ),
			self::field( 'color', 'bg', __( 'Tab background', 'shopglut' ) ),
			self::field( 'color', 'panel_bg', __( 'Panel background', 'shopglut' ) ),
			self::size( 'size', __( 'Tab text size', 'shopglut' ) ),
			self::align( __( 'Theme', 'shopglut' ) ),
			self::select( 'layout', __( 'Tab layout', 'shopglut' ), array( '' => __( 'Theme', 'shopglut' ), 'vertical-left' => __( 'Tabs on the left', 'shopglut' ), 'vertical-right' => __( 'Tabs on the right', 'shopglut' ) ) ),
		);
	}

	/** Look of a designed template: only the settings its design uses, with its own sizes as hints. */
	private static function look( $n ) {
		$own    = static function ( $var ) use ( $n ) {
			return ShopGlut_Product_Tabs_Templates::own_size( $n, $var );
		};
		$fields = array( self::sub( __( 'Colors', 'shopglut' ) ) );
		$accent = self::field( 'color', 'accent', __( 'Accent color', 'shopglut' ), '', array( 'desc' => __( 'Lines, open tab fill, icon shapes.', 'shopglut' ) ) );
		if ( ! ShopGlut_Product_Tabs_Templates::uses( $n, 'accent' ) ) {
			// This design has no accent of its own: it only fills an icon shape chosen below.
			$accent['dependency'] = array( 'icon_shape', 'any', 'circle,rounded,square' );
		}
		$fields[] = $accent;
		$fields[] = self::field( 'color', 'text', __( 'Tab text color', 'shopglut' ) );
		$fields[] = self::field( 'color', 'on_text', __( 'Open tab text color', 'shopglut' ) );
		$fields[] = self::field( 'color', 'bg', __( 'Tab background', 'shopglut' ) );
		$fields[] = self::field( 'color', 'panel_bg', __( 'Panel background', 'shopglut' ) );
		if ( ShopGlut_Product_Tabs_Templates::uses( $n, 'border' ) ) {
			$fields[] = self::field( 'color', 'border', __( 'Border and line color', 'shopglut' ) );
		}
		$icon = array( 'dependency' => array( 'icon_pos', '!=', 'none' ) );
		return array_merge(
			$fields,
			array(
				self::sub( __( 'Shape and size', 'shopglut' ) ),
				self::size( 'radius', __( 'Corner radius', 'shopglut' ), $own( 'radius' ) ),
				self::size( 'gap', __( 'Space between tabs', 'shopglut' ), $own( 'gap' ) ),
				self::size( 'padx', __( 'Tab padding, left and right', 'shopglut' ), $own( 'padx' ) ),
				self::size( 'pady', __( 'Tab padding, top and bottom', 'shopglut' ), $own( 'pady' ) ),
				self::size( 'size', __( 'Tab text size', 'shopglut' ) ),
				self::align( __( 'Template', 'shopglut' ) ),
				self::select( 'layout', __( 'Tab layout', 'shopglut' ), array( '' => __( 'Template', 'shopglut' ), 'horizontal' => __( 'Tabs on top', 'shopglut' ), 'vertical-left' => __( 'Tabs on the left', 'shopglut' ), 'vertical-right' => __( 'Tabs on the right', 'shopglut' ) ) ),
				self::sub( __( 'Icons', 'shopglut' ) ),
				self::select( 'icon_pos', __( 'Icon position', 'shopglut' ), array( '' => __( 'Template', 'shopglut' ), 'none' => __( 'No icons', 'shopglut' ), 'left' => __( 'Before the name', 'shopglut' ), 'top' => __( 'Above the name', 'shopglut' ), 'right' => __( 'After the name', 'shopglut' ) ) ),
				self::select( 'default_icons', __( 'Icons on tabs without one', 'shopglut' ), array( '' => __( 'Template', 'shopglut' ), 'on' => __( 'Yes', 'shopglut' ), 'off' => __( 'No', 'shopglut' ) ), $icon ),
				self::select( 'icon_shape', __( 'Icon shape', 'shopglut' ), array( '' => __( 'Template', 'shopglut' ), 'none' => __( 'Plain', 'shopglut' ), 'circle' => __( 'Circle', 'shopglut' ), 'rounded' => __( 'Rounded square', 'shopglut' ), 'square' => __( 'Square', 'shopglut' ) ), $icon ),
				self::size( 'icon_size', __( 'Icon size', 'shopglut' ), $own( 'icon' ) ) + $icon,
			)
		);
	}

	/**
	 * Behavior.
	 *
	 * @param string $open Tab chosen as open at first; it stays in the list when the tab is not known (yet).
	 */
	private static function behavior( $open ) {
		return array(
			self::select( 'desktop', __( 'On computers', 'shopglut' ), array( '' => __( 'Tabs', 'shopglut' ), 'expand' => __( 'All content, one below another', 'shopglut' ) ) ),
			self::select( 'phone', __( 'On small screens', 'shopglut' ), array( '' => __( 'Tabs', 'shopglut' ), 'accordion' => __( 'Accordion', 'shopglut' ), 'expand' => __( 'All content, one below another', 'shopglut' ) ) ),
			self::field( 'number', 'breakpoint', __( 'A small screen is this wide or less', 'shopglut' ), 768, array( 'unit' => 'px', 'min' => 320, 'max' => 1600 ) ),
			self::select( 'event', __( 'Open a tab on', 'shopglut' ), array( 'click' => __( 'Click', 'shopglut' ), 'hover' => __( 'Mouse over', 'shopglut' ) ) ),
			self::field(
				'select',
				'open_first',
				__( 'Tab open at first', 'shopglut' ),
				'',
				array(
					// Not a fixed list, so a tab made since the page was opened is accepted too.
					'options' => static function () use ( $open ) {
						return ShopGlut_Product_Tabs_List::openable() + array( $open => $open );
					},
				)
			),
		);
	}

	/** Fields of one tab in the list. */
	private static function row() {
		$own  = array( 'dependency' => array( 'kind', '==', 'custom' ) );
		$icon = array( 'desc' => __( 'Shown before the name.', 'shopglut' ) );
		$row  = array(
			array( 'id' => 'kind', 'type' => 'hidden', 'default' => 'custom' ),
			array( 'id' => 'key', 'type' => 'hidden', 'default' => '' ),
			self::field( 'text', 'title', __( 'Name on the tab', 'shopglut' ), '', array( 'dependency' => array( 'kind', '!=', 'variations' ) ) ),
			array(
				'type'       => 'content',
				'content'    => '<p class="agf-desc">' . esc_html__( '{count} in the name of Reviews shows the number of reviews.', 'shopglut' ) . '</p>',
				'dependency' => array( 'key', '==', 'reviews' ),
			),
			self::field( 'switcher', 'show', __( 'Show this tab', 'shopglut' ), 1 ),
			// ShopGlut Pro puts icons on the standard tabs too.
			self::field( 'icon', 'icon', __( 'Icon', 'shopglut' ), '', $icon + ( shopglut_is_pro() ? array( 'dependency' => array( 'kind', '!=', 'variations' ) ) : $own ) ),
			self::field( 'wp_editor', 'content', __( 'Content', 'shopglut' ), '', array( 'height' => 180, 'desc' => __( 'A tab without content is not shown.', 'shopglut' ) ) + $own ),
			array( 'id' => 'more', 'type' => 'accordion', 'first_open' => false, 'accordions' => self::panels() ) + $own,
		);
		return $row;
	}

	/** The folded parts of a tab. */
	private static function panels() {
		$rules = array( 'dependency' => array( 'mode', '==', 'rules' ) );
		$where = array(
			self::select(
				'mode',
				__( 'Show on', 'shopglut' ),
				array(
					'all'    => __( 'All products', 'shopglut' ),
					'rules'  => __( 'Chosen products and categories', 'shopglut' ),
					'manual' => __( 'Only where it was picked, or with its shortcode', 'shopglut' ),
				)
			),
			self::products( 'products', __( 'Products', 'shopglut' ) ) + $rules,
		);
		foreach ( ShopGlut_Product_Rules::taxonomies() as $taxonomy => $label ) {
			$where[] = self::field( 'select', 'terms_' . $taxonomy, $label, array(), array( 'multiple' => true, 'ajax' => true, 'options' => 'terms', 'query_args' => array( 'taxonomy' => $taxonomy ) ) ) + $rules;
		}
		$where[] = self::select( 'match', __( 'With several choices', 'shopglut' ), array( 'any' => __( 'Any one is enough', 'shopglut' ), 'all' => __( 'Every group must match (category and tag, ...)', 'shopglut' ) ) ) + $rules;
		$where[] = self::products( 'exclude', __( 'Never on these products', 'shopglut' ) ) + array( 'dependency' => array( 'mode', '!=', 'manual' ) );

		$roles  = array( 'guest' => __( 'Not signed in', 'shopglut' ) ) + array_map( 'translate_user_role', wp_roles()->get_names() );
		$panels = array(
			array( 'title' => __( 'Where it shows', 'shopglut' ), 'fields' => $where ),
			array(
				'title'  => __( 'Who sees it', 'shopglut' ),
				'fields' => array(
					self::select( 'visitors', __( 'Visitors', 'shopglut' ), array( 'everyone' => __( 'Everyone', 'shopglut' ), 'users' => __( 'Signed in', 'shopglut' ), 'guests' => __( 'Not signed in', 'shopglut' ) ) ),
					self::field( 'select', 'roles', __( 'Only these roles', 'shopglut' ), array(), array( 'multiple' => true, 'options' => $roles, 'desc' => __( 'Empty: all roles.', 'shopglut' ) ) ),
				),
			),
			array(
				'title'  => __( 'Products under the content', 'shopglut' ),
				'fields' => array(
					self::select( 'type', __( 'Also list', 'shopglut' ), array( 'content' => __( 'Nothing', 'shopglut' ), 'latest' => __( 'The latest products', 'shopglut' ), 'related' => __( 'Related products', 'shopglut' ) ) ),
					self::field( 'number', 'limit', __( 'Number of products', 'shopglut' ), 4, array( 'min' => 1, 'max' => 24, 'dependency' => array( 'type', '!=', 'content' ) ) ),
				),
			),
			array(
				'title'  => __( 'Emoji, link and admin name', 'shopglut' ),
				'fields' => array(
					self::field( 'text', 'emoji', __( 'Emoji instead of the icon', 'shopglut' ), '', array( 'placeholder' => '🚚' ) ),
					self::field( 'text', 'slug', __( 'Link name', 'shopglut' ), '', array( 'desc' => __( 'The tab opens from a link ending in #tab-link-name.', 'shopglut' ) ) ),
					self::field( 'text', 'nickname', __( 'Admin name', 'shopglut' ), '', array( 'desc' => __( 'For the block and widget pickers; customers do not see it.', 'shopglut' ) ) ),
				),
			),
		);
		/**
		 * Folded parts of a tab in the Customize screen. Values are saved in the row's "more".
		 *
		 * @param array $panels List of title and fields.
		 */
		return (array) apply_filters( 'shopglut_product_tab_row_panels', $panels );
	}

	private static function products( $id, $title ) {
		return self::field( 'select', $id, $title, array(), array( 'multiple' => true, 'ajax' => true, 'options' => 'post_type', 'query_args' => array( 'post_type' => 'product' ) ) );
	}
}
