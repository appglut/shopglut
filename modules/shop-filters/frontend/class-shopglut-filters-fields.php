<?php
/**
 * The Customize screen of a Shop Filters template: its filters, look, place and texts, then the options every
 * template shares.
 *
 * What belongs to a template is stored in its layout, in the shape the panel has always read:
 * settings[shopg_filter_options_settings][shopglut-filter-settings-main-tab]. The shared options stay in the
 * module's option, so changing the template never loses one. to_editor() and from_editor() go between these and
 * the sections of the screen.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Filters_Fields class.
 */
class ShopGlut_Filters_Fields {

	/** The list of filters in the editor. */
	const ROWS = 'sgf_rows';

	/** Sections of a template's own options. */
	const LOOK  = 'sgf_look';
	const PLACE = 'sgf_place';
	const TEXTS = 'sgf_texts';

	/** Folded parts of a filter. Their values are saved with the filter's others. */
	const PARTS = array( 'sgf_terms', 'sgf_own' );

	/** Hooks. */
	public static function init() {
		add_filter( 'shopglut_layout_read', array( __CLASS__, 'read' ), 10, 2 );
		add_filter( 'shopglut_layout_write', array( __CLASS__, 'write' ), 10, 2 );
		add_filter( 'pre_update_option_' . self::option(), array( __CLASS__, 'keep' ), 10, 2 );
	}

	/** Option with the module's settings. */
	private static function option() {
		return ShopGlut_Panels::module_option( 'shop-filters' );
	}

	/* ---------------------------------------------------------------------
	 * Sections
	 * ------------------------------------------------------------------- */

	/**
	 * Sections of the editor.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function sections( $layout ) {
		$n   = ShopGlut_Filters_Templates::number( $layout['template'] ?? '' );
		$out = array(
			array(
				'id'     => 'sgf_filters',
				'title'  => __( 'Filters', 'shopglut' ),
				'icon'   => 'dashicons-filter',
				'fields' => array(
					self::notice( __( 'Drag to change the order; click a filter to switch it on or off and set it up.', 'shopglut' ) ),
					array(
						'id'           => self::ROWS,
						'type'         => 'group',
						'title_field'  => 'accordion-title',
						'item_title'   => __( 'New filter', 'shopglut' ),
						'button_title' => __( 'Add a filter', 'shopglut' ),
						'class'        => 'sgff-list',
						'default'      => array(),
						'fields'       => self::row(),
					),
				),
			),
		);
		foreach ( self::own( $n ) + self::shared( $n ) as $id => $group ) {
			$fields = array( array( 'id' => $id, 'type' => 'fieldset', 'fields' => $group['fields'] ) );
			if ( ! empty( $group['shared'] ) ) {
				array_unshift( $fields, self::notice( __( 'The same in every template.', 'shopglut' ) ) );
			}
			$out[] = array( 'id' => $id, 'title' => $group['title'], 'icon' => $group['icon'], 'fields' => $fields );
		}
		return $out;
	}

	/**
	 * Options of one template: section ID => title, icon, fields.
	 *
	 * @param int $n Template number.
	 * @return array
	 */
	public static function own( $n ) {
		$place = array(
			self::select(
				'sgf-show-on',
				__( 'Show on', 'shopglut' ),
				array(
					''         => __( 'The shop and all product lists', 'shopglut' ),
					'shop'     => __( 'The shop page only', 'shopglut' ),
					'archives' => __( 'Category, tag, brand and attribute pages only', 'shopglut' ),
				)
			),
		);
		if ( ShopGlut_Filters_Templates::is_drawer( $n ) ) {
			$place[] = self::notice( __( 'This template shows a button above the products and opens the filters over the page.', 'shopglut' ) );
		} else {
			$place[] = self::field(
				'button_set',
				'filter-position',
				__( 'Position', 'shopglut' ),
				ShopGlut_Filters_Templates::position( $n ),
				array(
					'desc'    => __( 'Above the products, or in a column beside them. On phones the filters are always above.', 'shopglut' ),
					'options' => array(
						'top'   => __( 'Above', 'shopglut' ),
						'left'  => __( 'Left side', 'shopglut' ),
						'right' => __( 'Right side', 'shopglut' ),
					),
				)
			);
			/** More settings after "Position" (ShopGlut Pro: sidebar width, sticky sidebar). */
			$place = array_merge( $place, array_values( (array) apply_filters( 'shopglut_filter_position_fields', array() ) ) );
		}
		return array(
			self::LOOK  => array(
				'title'  => __( 'Colors and sizes', 'shopglut' ),
				'icon'   => 'dashicons-admin-appearance',
				'fields' => array(
					self::notice( __( 'An empty field keeps the template’s own look.', 'shopglut' ) ),
					self::field( 'color', 'accent', __( 'Accent color', 'shopglut' ), '', array( 'desc' => __( 'Chosen choices, slider and button.', 'shopglut' ) ) ),
					self::field( 'color', 'panel', __( 'Panel background', 'shopglut' ) ),
					self::field( 'color', 'card', __( 'Filter background', 'shopglut' ) ),
					self::field( 'color', 'text', __( 'Text color', 'shopglut' ) ),
					self::field( 'number', 'radius', __( 'Corner radius', 'shopglut' ), '', array( 'unit' => 'px', 'min' => 0, 'max' => 60, 'placeholder' => ShopGlut_Filters_Templates::own_radius( $n ) ) ),
					self::field( 'number', 'size', __( 'Text size', 'shopglut' ), '', array( 'unit' => 'px', 'min' => 10, 'max' => 24 ) ),
				),
			),
			self::PLACE => array( 'title' => __( 'Place', 'shopglut' ), 'icon' => 'dashicons-align-pull-left', 'fields' => $place ),
			self::TEXTS => array(
				'title'  => __( 'Texts', 'shopglut' ),
				'icon'   => 'dashicons-editor-textcolor',
				'fields' => array(
					self::field( 'text', 'sgf-heading', __( 'Heading of the panel', 'shopglut' ), '', array( 'placeholder' => __( 'Filters', 'shopglut' ) ) ),
					self::field( 'text', 'filter-apply-button-text', __( 'Apply button', 'shopglut' ), '', array( 'placeholder' => __( 'Apply filters', 'shopglut' ) ) ),
					self::field( 'text', 'filter-reset-button-text', __( 'Reset link', 'shopglut' ), '', array( 'placeholder' => __( 'Reset', 'shopglut' ) ) ),
				),
			),
		);
	}

	/**
	 * Options shared by all templates: section ID => title, icon, fields.
	 *
	 * @param int $n Template number.
	 * @return array
	 */
	public static function shared( $n = 0 ) {
		$on  = static function ( $id, $title, $default = 0, $extra = array() ) {
			return self::field( 'switcher', $id, $title, $default, $extra );
		};
		$out = array(
			'sgf_behavior' => array(
				'title'  => __( 'Behavior and phones', 'shopglut' ),
				'icon'   => 'dashicons-smartphone',
				'fields' => array(
					$on( 'ajax', __( 'Update the products without reloading the page', 'shopglut' ), 1, array( 'desc' => __( 'Works with the standard WooCommerce product list. Where it cannot find that list, the page loads as usual.', 'shopglut' ) ) ),
					$on( 'scroll_top', __( 'Scroll to the products after filtering', 'shopglut' ) ),
					$on( 'drawer', __( 'On phones, open filters as a drawer from a button', 'shopglut' ) ),
					$on( 'horizontal', __( 'Lay the filters out side by side', 'shopglut' ) ),
					$on( 'steps', __( 'Step by step: one filter at a time', 'shopglut' ) ),
					$on( 'save_searches', __( 'Let shoppers save searches (kept in their browser)', 'shopglut' ) ),
				),
			),
			'sgf_choices'  => array(
				'title'  => __( 'Choices and counts', 'shopglut' ),
				'icon'   => 'dashicons-yes-alt',
				'fields' => array(
					self::field( 'number', 'long_list', __( 'Choices shown before "Show more" and a search box (0 = all)', 'shopglut' ), 0, array( 'min' => 0 ) ),
					self::select( 'term_order', __( 'Order of the choices', 'shopglut' ), array( '' => __( 'As in WordPress', 'shopglut' ), 'name' => __( 'By name', 'shopglut' ), 'count' => __( 'Most products first', 'shopglut' ) ) ),
					$on( 'live_counts', __( 'Counts follow the filtered results', 'shopglut' ) ),
					$on( 'hide_empty', __( 'Hide choices with no results', 'shopglut' ), 1, array( 'dependency' => array( 'live_counts', '==', '1' ) ) ),
					$on( 'variation_stock', __( 'Hide variable products whose chosen variation is sold out', 'shopglut' ) ),
					$on( 'variation_link', __( 'Open variable products with the filtered choice selected', 'shopglut' ) ),
				),
			),
			'sgf_search'   => array(
				'title'  => __( 'Search box', 'shopglut' ),
				'icon'   => 'dashicons-search',
				'fields' => array(
					$on( 'suggest', __( 'Suggest products while typing in the search box', 'shopglut' ) ),
					$on( 'sku', __( 'The search box also finds SKUs', 'shopglut' ) ),
				),
			),
			'sgf_products' => array(
				'title'  => __( 'Product list', 'shopglut' ),
				'icon'   => 'dashicons-grid-view',
				'fields' => array(
					self::select( 'load_more', __( 'Next products', 'shopglut' ), array( '' => __( 'Page numbers', 'shopglut' ), 'button' => __( 'Load more button', 'shopglut' ), 'scroll' => __( 'Load while scrolling', 'shopglut' ) ) ),
					self::field( 'text', 'loader', __( 'Own loading picture (address)', 'shopglut' ), '', array( 'desc' => __( 'Shown over the products while they update.', 'shopglut' ) ) ),
				),
			),
			'sgf_css'      => array(
				'title'  => __( 'Custom CSS', 'shopglut' ),
				'icon'   => 'dashicons-editor-code',
				'fields' => array( self::field( 'textarea', 'css', __( 'CSS for pages with filters', 'shopglut' ) ) ),
			),
		);
		foreach ( $out as $id => $group ) {
			$out[ $id ]['shared'] = true;
		}
		/**
		 * Options shared by all Shop Filters templates. ShopGlut Pro adds its own.
		 *
		 * @param array $groups Section ID => title, icon, fields.
		 * @param int   $n      Template number.
		 */
		return (array) apply_filters( 'shopglut_filter_shared_fields', $out, $n );
	}

	/* ---------------------------------------------------------------------
	 * One filter
	 * ------------------------------------------------------------------- */

	/** Filter types: type => name. */
	private static function types() {
		$types = array(
			'product-categories' => __( 'Product categories', 'shopglut' ),
			'product-tags'       => __( 'Product tags', 'shopglut' ),
			'product-price'      => __( 'Price', 'shopglut' ),
			'product-rating'     => __( 'Rating', 'shopglut' ),
			'product-stock'      => __( 'Stock status', 'shopglut' ),
			'product-onsale'     => __( 'On sale', 'shopglut' ),
		);
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			/* translators: %s: attribute name, e.g. Color */
			$types[ wc_attribute_taxonomy_name( $attribute->attribute_name ) ] = sprintf( __( 'Attribute: %s', 'shopglut' ), $attribute->attribute_label );
		}
		if ( taxonomy_exists( 'product_brand' ) ) {
			$types['product-brand'] = __( 'Brands', 'shopglut' );
		}
		$types['product-search']  = __( 'Search box', 'shopglut' );
		$types['product-orderby'] = __( 'Sort by', 'shopglut' );
		foreach ( ShopGlut_Shop_Filters::extra_taxonomies() as $name => $label ) {
			$types[ 'tax-' . $name ] = $label;
		}
		/** More filter types: type => name. */
		return (array) apply_filters( 'shopglut_filter_types', $types );
	}

	/** Fields of one filter, with the folded parts. */
	private static function row() {
		$types = self::types();
		$terms = array_values( array_filter( array_keys( $types ), array( 'ShopGlut_Shop_Filters', 'term_keys' ) ) );
		$list  = implode( ',', $terms );
		$if    = static function ( $type ) {
			return array( 'dependency' => array( 'filter-type', '==', $type ) );
		};
		$both  = static function ( $type, $field, $values ) {
			return array( 'dependency' => array( array( 'filter-type', '==', $type ), array( $field, 'any', implode( ',', $values ) ) ) );
		};
		$design = static function ( $id, $kind, $default, $rule ) {
			return self::field( 'image_select', $id, __( 'Design', 'shopglut' ), $default, array( 'options' => ShopGlut_Filters_Appearance::pictures( $kind ) ) + $rule );
		};

		$row = array(
			self::field( 'switcher', 'filter-enabled', __( 'Show this filter', 'shopglut' ), true ),
			self::field( 'text', 'accordion-title', __( 'Filter title', 'shopglut' ) ),
			self::field( 'select', 'filter-type', __( 'Filter type', 'shopglut' ), 'product-categories', array( 'options' => $types ) ),
		);
		// ShopGlut Pro: settings of its own types.
		$row   = array_merge( $row, array_values( (array) apply_filters( 'shopglut_filter_type_fields', array() ) ) );
		$row[] = $design( 'sgf-design', 'term', 'check-list', array( 'dependency' => array( 'filter-type', 'any', $list ) ) );
		foreach ( $terms as $type ) {
			$tax   = ShopGlut_Shop_Filters::term_keys( $type )['taxonomy'];
			$row[] = ShopGlut_Schema::normalize( array( 'id' => 'filter-product-' . $tax . '-color', 'type' => 'tax_color', 'title' => __( 'Own colors', 'shopglut' ), 'product_option' => $tax ) + $both( $type, 'sgf-design', ShopGlut_Filters_Appearance::COLOR ) );
			$row[] = ShopGlut_Schema::normalize( array( 'id' => 'filter-product-' . $tax . '-images', 'type' => 'tax_images', 'title' => __( 'Own pictures', 'shopglut' ), 'product_option' => $tax ) + $both( $type, 'sgf-design', ShopGlut_Filters_Appearance::IMAGE ) );
		}
		$row[] = $design( 'filter-product-price-appearance', 'price', 'price-range-slider', $if( 'product-price' ) );
		$row[] = self::field( 'number', 'filter-product-price-step', __( 'Slider step', 'shopglut' ), 1, $both( 'product-price', 'filter-product-price-appearance', array( 'price-range-slider', 'price-range-histogram', 'price-range-inputs' ) ) );
		$row[] = self::field( 'textarea', 'filter-price-ranges', __( 'Price ranges', 'shopglut' ), "0-25\n25-50\n50-100\n100-", array( 'desc' => __( 'One per line: min-max, e.g. 0-25. Leave the max empty for "and above": 100-', 'shopglut' ) ) + $both( 'product-price', 'filter-product-price-appearance', array( 'price-range-radio', 'price-range-button', 'price-range-dropdown' ) ) );
		$row[] = $design( 'filter-product-rating-appearance', 'rating', 'star-rating', $if( 'product-rating' ) );
		$row[] = $design( 'filter-stock-appearance', 'stock', 'check-list', $if( 'product-stock' ) );
		$row[] = self::field(
			'checkbox',
			'filter-stock-options',
			__( 'Choices', 'shopglut' ),
			array( 'instock', 'onbackorder', 'outofstock' ),
			array(
				'options' => array(
					'instock'     => __( 'In stock', 'shopglut' ),
					'onbackorder' => __( 'On backorder', 'shopglut' ),
					'outofstock'  => __( 'Out of stock', 'shopglut' ),
				),
			) + $if( 'product-stock' )
		);
		$row[] = $design( 'filter-onsale-appearance', 'sale', 'check-list', $if( 'product-onsale' ) );
		$row[] = self::field( 'text', 'filter-onsale-label', __( 'Text of the choice', 'shopglut' ), '', array( 'placeholder' => __( 'On sale only', 'shopglut' ) ) + $if( 'product-onsale' ) );
		$row[] = $design( 'filter-orderby-appearance', 'sort', 'radio', $if( 'product-orderby' ) );
		$row[] = self::field(
			'checkbox',
			'filter-orderby-options',
			__( 'Sort choices', 'shopglut' ),
			array( 'popularity', 'rating', 'date', 'price', 'price-desc' ),
			array(
				'options' => array(
					'popularity' => __( 'Popularity', 'shopglut' ),
					'rating'     => __( 'Average rating', 'shopglut' ),
					'date'       => __( 'Newest', 'shopglut' ),
					'price'      => __( 'Price: low to high', 'shopglut' ),
					'price-desc' => __( 'Price: high to low', 'shopglut' ),
				),
			) + $if( 'product-orderby' )
		);
		$row[] = self::field( 'text', 'filter-search-placeholder', __( 'Text inside the search box', 'shopglut' ), '', array( 'placeholder' => __( 'Search these products', 'shopglut' ) ) + $if( 'product-search' ) );
		$row[] = self::field( 'switcher', 'show-count', __( 'Show the number of products', 'shopglut' ), false, array( 'dependency' => array( 'filter-type', 'any', $list ) ) );

		$row[] = array(
			'id'         => 'sgf_terms',
			'type'       => 'accordion',
			'first_open' => false,
			'accordions' => array( array( 'title' => __( 'Which choices, and their order', 'shopglut' ), 'fields' => self::term_fields( $terms ) ) ),
			'dependency' => array( 'filter-type', 'any', $list ),
		);
		$row[] = array(
			'id'         => 'sgf_own',
			'type'       => 'accordion',
			'first_open' => false,
			'accordions' => array(
				array(
					'title'  => __( 'Title, icon and own colors', 'shopglut' ),
					'fields' => array(
						self::field( 'switcher', 'filter-show-title', __( 'Show the title', 'shopglut' ), true ),
						self::select(
							'filter-icon',
							__( 'Icon before the title', 'shopglut' ),
							array(
								''                      => __( 'None', 'shopglut' ),
								'dashicons-category'    => __( 'Category', 'shopglut' ),
								'dashicons-tag'         => __( 'Tag', 'shopglut' ),
								'dashicons-money-alt'   => __( 'Money', 'shopglut' ),
								'dashicons-star-filled' => __( 'Star', 'shopglut' ),
								'dashicons-art'         => __( 'Colour', 'shopglut' ),
								'dashicons-search'      => __( 'Search', 'shopglut' ),
								'dashicons-store'       => __( 'Store', 'shopglut' ),
							)
						),
						self::field( 'switcher', 'filter-collapsed', __( 'Start closed', 'shopglut' ), false ),
						self::field( 'color', 'filter-accent', __( 'Accent color', 'shopglut' ) ),
						self::field( 'color', 'filter-content-bg-color', __( 'Background', 'shopglut' ) ),
						self::field( 'color', 'filter-content-font-color', __( 'Text color', 'shopglut' ) ),
					),
				),
			),
		);
		return $row;
	}

	/** Which terms a filter offers. */
	private static function term_fields( $types ) {
		$out = array(
			self::field( 'button_set', 'sgf-mode', __( 'Choices', 'shopglut' ), 'all', array( 'options' => array( 'all' => __( 'All', 'shopglut' ), 'include' => __( 'Only these', 'shopglut' ), 'exclude' => __( 'All except', 'shopglut' ) ) ) ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A key of our own data, not a post query.
		);
		foreach ( $types as $type ) {
			$tax   = ShopGlut_Shop_Filters::term_keys( $type )['taxonomy'];
			$out[] = self::field( 'select', 'sgf-pick-' . $tax, __( 'Choose them', 'shopglut' ), array(), array( 'multiple' => true, 'ajax' => true, 'options' => 'terms', 'query_args' => array( 'taxonomy' => $tax ), 'dependency' => array( array( 'filter-type', '==', $type ), array( 'sgf-mode', 'any', 'include,exclude' ) ) ) );
		}
		$out[] = self::field( 'button_set', 'filter-query-type', __( 'Several choices match', 'shopglut' ), 'or', array( 'options' => array( 'or' => __( 'Any of them', 'shopglut' ), 'and' => __( 'All of them', 'shopglut' ) ) ) );
		$out[] = self::select( 'filter-term-order', __( 'Order of the choices', 'shopglut' ), array( '' => __( 'As in "Choices and counts"', 'shopglut' ), 'name' => __( 'By name', 'shopglut' ), 'count' => __( 'Most products first', 'shopglut' ) ) );
		$out[] = self::field( 'number', 'filter-term-limit', __( 'Choices before "Show more"', 'shopglut' ), '', array( 'min' => 0, 'desc' => __( 'Empty: as in "Choices and counts".', 'shopglut' ) ) );
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Stored shape <-> editor
	 * ------------------------------------------------------------------- */

	/** One stored filter for the editor. */
	private static function row_to_editor( $item ) {
		$keys = ShopGlut_Shop_Filters::term_keys( (string) ( $item['filter-type'] ?? 'product-categories' ) );
		if ( $keys ) {
			$mode                  = (string) ( $item[ $keys['mode'] ] ?? 'all' );
			$mode                  = in_array( $mode, array( 'include', 'exclude' ), true ) ? $mode : 'all';
			$item['sgf-design']    = $item[ $keys['design'] ] ?? 'check-list';
			$item['sgf-mode']      = $mode;
			$item[ 'sgf-pick-' . $keys['taxonomy'] ] = 'all' === $mode ? array() : (array) ( $item[ $keys[ $mode ] ] ?? array() );
		}
		foreach ( self::PARTS as $part ) {
			$item[ $part ] = $item;
		}
		return $item;
	}

	/** One filter of the editor as it is stored: flat, without what is as it comes. */
	private static function row_to_store( $row ) {
		foreach ( self::PARTS as $part ) {
			$row = array_merge( $row, (array) ( $row[ $part ] ?? array() ) );
			unset( $row[ $part ] );
		}
		$keys = ShopGlut_Shop_Filters::term_keys( (string) ( $row['filter-type'] ?? '' ) );
		$item = array();
		foreach ( $row as $key => $value ) {
			if ( 0 !== strpos( (string) $key, 'sgf-' ) ) {
				$item[ $key ] = $value;
			}
		}
		if ( $keys ) {
			$mode                   = (string) ( $row['sgf-mode'] ?? 'all' );
			$item[ $keys['design'] ] = $row['sgf-design'] ?? 'check-list';
			if ( 'all' !== $mode ) {
				$item[ $keys['mode'] ] = $mode;
				$item[ $keys[ $mode ] ] = array_values( (array) ( $row[ 'sgf-pick-' . $keys['taxonomy'] ] ?? array() ) );
			}
		}
		return self::trim_row( $item );
	}

	/**
	 * A filter without empty values and without values the panel uses anyway.
	 *
	 * @param array $item Flat filter.
	 * @return array
	 */
	public static function trim_row( $item ) {
		$same = array(
			'filter-term-appearance'           => 'check-list',
			'filter-product-price-appearance'  => 'price-range-slider',
			'filter-product-price-step'        => 1,
			'filter-price-ranges'              => "0-25\n25-50\n50-100\n100-",
			'filter-product-rating-appearance' => 'star-rating',
			'filter-stock-appearance'          => 'check-list',
			'filter-stock-options'             => array( 'instock', 'onbackorder', 'outofstock' ),
			'filter-onsale-appearance'         => 'check-list',
			'filter-orderby-appearance'        => 'radio',
			'filter-orderby-options'           => array( 'popularity', 'rating', 'date', 'price', 'price-desc' ),
			'filter-date-appearance'           => 'radio',
			'filter-query-type'                => 'or',
			'filter-show-title'                => true,
			'filter-collapsed'                 => false,
			'show-count'                       => false,
		);
		$keys = ShopGlut_Shop_Filters::term_keys( (string) ( $item['filter-type'] ?? '' ) );
		if ( $keys ) {
			$same[ $keys['design'] ] = 'check-list';
		}
		foreach ( $item as $key => $value ) {
			if ( is_array( $value ) && 'filter-stock-options' !== $key && 'filter-orderby-options' !== $key ) {
				// Colors and pictures of terms: only those that were set.
				$value = array_filter( $value, static function ( $one ) {
					return is_array( $one ) ? (bool) array_filter( $one ) : '' !== (string) $one;
				} );
				$item[ $key ] = $value;
			}
			if ( 'filter-stock-options' === $key || 'filter-orderby-options' === $key ) {
				if ( array_values( (array) $value ) === $same[ $key ] || ! $value ) {
					unset( $item[ $key ] );
				}
			} elseif ( array() === $value || '' === $value || null === $value || ( isset( $same[ $key ] ) && $value == $same[ $key ] ) ) { // phpcs:ignore Universal.Operators.StrictComparisons -- "1" and true are the same switch.
				unset( $item[ $key ] );
			}
		}
		$item['filter-enabled'] = ! isset( $item['filter-enabled'] ) || $item['filter-enabled'] ? '1' : '0';
		return $item;
	}

	/**
	 * Stored settings of a layout, for the editor.
	 *
	 * @param array $settings Stored settings.
	 * @param int   $n        Template number.
	 * @return array
	 */
	public static function to_editor( $settings, $n ) {
		$own = ShopGlut_Shop_Filters::settings( array( 'settings' => $settings ) );
		$out = array( self::ROWS => array() );
		foreach ( (array) ( $own['shopg-filter-add-new'] ?? array() ) as $row ) {
			$item = $row['shopg-filter-accordion']['shopg-filter-sub-tabbed'] ?? $row;
			if ( is_array( $item ) && ! empty( $item['filter-type'] ) ) {
				$out[ self::ROWS ][] = self::row_to_editor( $item );
			}
		}
		$out[ self::LOOK ]  = (array) ( $own['sgf-style'] ?? array() );
		// Saved before a template had a position of its own: above the products.
		$out[ self::PLACE ] = array( 'filter-position' => 'top' );
		$out[ self::TEXTS ] = array();
		foreach ( array( self::PLACE, self::TEXTS ) as $id ) {
			foreach ( self::own( $n )[ $id ]['fields'] as $field ) {
				if ( isset( $field['id'], $own[ $field['id'] ] ) ) {
					$out[ $id ][ $field['id'] ] = $own[ $field['id'] ];
				}
			}
		}
		$stored = (array) get_option( self::option(), array() );
		foreach ( self::shared( $n ) as $id => $group ) {
			foreach ( $group['fields'] as $field ) {
				if ( isset( $field['id'] ) ) {
					$out[ $id ][ $field['id'] ] = $stored[ $field['id'] ] ?? ( $field['default'] ?? '' );
				}
			}
		}
		return array_diff_key( $settings, array( ShopGlut_Shop_Filters::BOX => 1 ) ) + $out;
	}

	/**
	 * Values of the editor as they are stored.
	 *
	 * @param array $values Values.
	 * @param array $before Stored settings of the layout.
	 * @param int   $n      Template number.
	 * @return array[] Settings of the layout, and the shared options.
	 */
	public static function from_editor( $values, $before, $n ) {
		$own  = ShopGlut_Shop_Filters::settings( array( 'settings' => (array) $before ) );
		$rows = array();
		foreach ( (array) ( $values[ self::ROWS ] ?? array() ) as $row ) {
			$rows[] = self::row_to_store( (array) $row );
		}
		$own = array_merge( $own, (array) ( $values[ self::PLACE ] ?? array() ), (array) ( $values[ self::TEXTS ] ?? array() ) );
		foreach ( array( self::PLACE, self::TEXTS ) as $id ) {
			foreach ( self::own( $n )[ $id ]['fields'] as $field ) {
				// Only what was changed; the position is always kept.
				if ( isset( $field['id'], $own[ $field['id'] ] ) && 'filter-position' !== $field['id'] && ( '' === $own[ $field['id'] ] || $own[ $field['id'] ] == $field['default'] ) ) { // phpcs:ignore Universal.Operators.StrictComparisons -- "1" and true are the same switch.
					unset( $own[ $field['id'] ] );
				}
			}
		}
		// An older ShopGlut reads the pages from this list, where the shop stands for every product list.
		$own['filter-show-on-pages'] = array( 'Woo Shop Page' );
		$own['shopg-filter-add-new'] = $rows;
		$own['sgf-style']            = array_filter( (array) ( $values[ self::LOOK ] ?? array() ), static function ( $value ) {
			return '' !== (string) $value;
		} );
		$shared = array();
		foreach ( array_keys( self::shared( $n ) ) as $id ) {
			$shared += (array) ( $values[ $id ] ?? array() );
			unset( $values[ $id ] );
		}
		unset( $values[ self::ROWS ], $values[ self::LOOK ], $values[ self::PLACE ], $values[ self::TEXTS ] );
		$values[ ShopGlut_Shop_Filters::BOX ] = array( ShopGlut_Shop_Filters::TAB => $own );
		return array( $values, $shared );
	}

	/** Give the Customize screen its values. */
	public static function read( $settings, $layout ) {
		return 'shop-filters' === $layout['module'] ? self::to_editor( (array) $settings, ShopGlut_Filters_Templates::number( $layout['template'] ) ) : $settings;
	}

	/** Save the Customize screen: the shared options in the module's option, the rest with the layout. */
	public static function write( $settings, $layout ) {
		if ( 'shop-filters' !== $layout['module'] ) {
			return $settings;
		}
		list( $settings, $shared ) = self::from_editor( $settings, $layout['settings'], ShopGlut_Filters_Templates::number( $layout['template'] ) );
		if ( $shared ) {
			update_option( self::option(), $shared + (array) get_option( self::option(), array() ) );
		}
		return $settings;
	}

	/** The Settings tab and the Customize screen each save their part of the option: what the other one has stays. */
	public static function keep( $new, $old ) {
		return is_array( $new ) && is_array( $old ) ? $new + $old : $new;
	}

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------- */

	private static function notice( $text ) {
		return array( 'type' => 'notice', 'style' => 'info', 'content' => esc_html( $text ) );
	}

	/** One field. */
	private static function field( $type, $id, $title, $default = '', $extra = array() ) {
		return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
	}

	private static function select( $id, $title, $options, $extra = array() ) {
		return self::field( 'select', $id, $title, (string) array_key_first( $options ), array( 'options' => $options ) + $extra );
	}
}
