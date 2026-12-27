<?php
/**
 * Module designs: ten designs for each module that shows on a page design.
 *
 * A module design is chosen for the whole store (the module's Settings) and can be changed for one page
 * design (the layout editor). It applies only where the page design has a slot for the module: a page
 * design without that slot is not touched.
 *
 * A module lists its slots, its controls (buttons, links, chips) and its panels (boxes, tables). The ten
 * shared looks style those. A module with designs of its own (Quick View, Compare) replaces the list with
 * the shopglut_module_design_list filter.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Designs class.
 */
class ShopGlut_Module_Designs {

	/** Setting key inside a module's settings. */
	const KEY = 'page_design_style';

	/**
	 * Modules that have page designs: id => slots, controls, panels.
	 *
	 * @return array
	 */
	public static function modules() {
		$cards = array( 'card_wishlist' );
		$map   = array(
			'wishlist'         => array( array_merge( array( 'wishlist' ), $cards ), '.shopglut-wl-btn,.shopglut-wishlist-button,[class*=shopglut-wl-btn]', '' ),
			'quick-view'       => array( array( 'card_quick_view' ), '.sgqv-open', '' ),
			'product-comparison' => array( array( 'compare', 'card_compare' ), '.sgcmp-toggle', '' ),
			'product-swatches' => array( array( 'swatches' ), '.sgs-button .sgs-item,.sgs-item.is-text', '' ),
			'product-badges'   => array( array( 'badges', 'card_badges' ), '.shopglut-badge', '' ),
			'size-chart'       => array( array( 'size_chart' ), '.sg-size-link .sg-size-open', '.sg-size-dialog,.sg-size-table' ),
			'urgency'          => array( array( 'urgency' ), '', '.sg-countdown,.sg-low-stock' ),
			'bought-together'  => array( array( 'bought_together' ), '.sg-fbt button', '.sg-fbt' ),
			'product-tabs'     => array( array( 'tabs' ), '.sgd-tabs>.th>button,.sgd-tabs>details>summary', '.sgd-tabs' ),
			'product-qa'       => array( array( 'qa' ), '.sg-qa-form button', '.sg-qa-item,.sg-qa-form' ),
			'photo-reviews'    => array( array( 'reviews' ), '', '.sg-review-strip,.sg-review-photos' ),
			'review-summary'   => array( array( 'reviews' ), '', '.sg-review-summary' ),
			'product-video'    => array( array( 'video' ), '', '.sg-product-video' ),
			'file-preview'     => array( array( 'file_preview', 'card_file_preview' ), '.sgfp-btn', '.sgfp-section' ),
			'custom-fields'    => array( array( 'custom_fields' ), '', '.sgd-slot-custom_fields>.sgcf' ),
			'brands'           => array( array( 'brands', 'brand_header' ), '.sg-brand a', '.sg-brand,.sg-brand-header' ),
			'shop-filters'     => array( array( 'filters' ), '.shopglut-filters .sgf-opt,.shopglut-filters .sgf-reset', '.shopglut-filters' ),
			'checkout-fields'  => array( array( 'checkout_fields' ), '', '.shopglut-checkout-fields' ),
			'order-bump'       => array( array( 'order_bump' ), '', '.sg-bump' ),
			'order-tracking'   => array( array( 'order_tracking' ), '.sg-track-form button', '.sg-track,.sg-track-result,.sgd-timeline' ),
		);
		/**
		 * Modules that have page designs.
		 *
		 * @param array $map id => array( slots, control selectors, panel selectors ).
		 */
		return (array) apply_filters( 'shopglut_module_design_modules', $map );
	}

	/**
	 * The ten shared looks: id => label, control CSS, control hover CSS, panel CSS.
	 *
	 * @return array
	 */
	public static function looks() {
		/**
		 * The shared looks. ShopGlut Pro adds ten more.
		 *
		 * @param array $looks id => label, control CSS, hover CSS, panel CSS.
		 */
		return (array) apply_filters( 'shopglut_module_design_looks', array(
			'solid'     => array( __( 'Solid', 'shopglut' ), 'background:var(--acc);color:#fff;border:1px solid var(--acc);border-radius:6px', 'background:var(--acc-d);border-color:var(--acc-d)', 'background:var(--paper);border:1px solid var(--line);border-top:4px solid var(--acc);border-radius:6px;padding:14px' ),
			'outline'   => array( __( 'Outline', 'shopglut' ), 'background:var(--paper);color:var(--acc);border:2px solid var(--acc);border-radius:6px', 'background:var(--acc);color:#fff', 'background:transparent;border:2px solid var(--acc);border-radius:6px;padding:14px' ),
			'soft'      => array( __( 'Soft tint', 'shopglut' ), 'background:var(--tint);color:var(--acc);border:1px solid transparent;border-radius:10px', 'border-color:var(--acc)', 'background:var(--tint);border:0;border-radius:14px;padding:16px' ),
			'pill'      => array( __( 'Pill', 'shopglut' ), 'background:var(--paper);color:var(--ink);border:1px solid var(--line);border-radius:999px;padding-inline:16px', 'border-color:var(--acc);color:var(--acc)', 'background:var(--paper);border:1px solid var(--line);border-radius:24px;padding:18px' ),
			'square'    => array( __( 'Sharp', 'shopglut' ), 'background:var(--ink);color:var(--paper);border:1px solid var(--ink);border-radius:0;text-transform:uppercase;letter-spacing:.07em', 'background:var(--acc);border-color:var(--acc);color:#fff', 'background:var(--paper);border:1px solid var(--ink);border-radius:0;padding:14px' ),
			'underline' => array( __( 'Underline', 'shopglut' ), 'background:transparent;color:var(--ink);border:0;border-bottom:2px solid var(--acc);border-radius:0', 'color:var(--acc)', 'background:transparent;border:0;border-bottom:2px solid var(--acc);border-radius:0;padding:12px 0' ),
			'elevated'  => array( __( 'Raised', 'shopglut' ), 'background:var(--paper);color:var(--ink);border:0;border-radius:8px;box-shadow:0 6px 18px rgba(0,0,0,.14)', 'box-shadow:0 10px 24px rgba(0,0,0,.2);color:var(--acc)', 'background:var(--paper);border:0;border-radius:10px;box-shadow:0 14px 34px rgba(0,0,0,.1);padding:18px' ),
			'dark'      => array( __( 'Dark', 'shopglut' ), 'background:#17191f;color:#fff;border:1px solid #17191f;border-radius:8px', 'background:var(--acc);border-color:var(--acc)', '--ink:#eceef3;--stone:#a9afbd;--line:#363b48;--paper:#1b1e27;background:#1b1e27;color:#eceef3;border:0;border-radius:8px;padding:16px' ),
			'dashed'    => array( __( 'Dashed', 'shopglut' ), 'background:transparent;color:var(--ink);border:1px dashed var(--acc);border-radius:4px', 'background:var(--tint)', 'background:transparent;border:1px dashed var(--acc);border-radius:6px;padding:14px' ),
			'accent-bar' => array( __( 'Side bar', 'shopglut' ), 'background:var(--soft);color:var(--ink);border:0;border-left:4px solid var(--acc);border-radius:0', 'background:var(--tint)', 'background:var(--soft);border:0;border-left:5px solid var(--acc);border-radius:0;padding:14px 18px' ),
		) );
	}

	/**
	 * Designs of a module: id => label.
	 *
	 * @param string $module Module ID.
	 * @return array
	 */
	public static function designs( $module ) {
		$list = array();
		foreach ( self::looks() as $id => $look ) {
			$list[ $id ] = $look[0];
		}
		/**
		 * Designs a module offers.
		 *
		 * @param array  $list   id => label.
		 * @param string $module Module ID.
		 */
		return (array) apply_filters( 'shopglut_module_design_list', $list, $module );
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'shopglut_module_settings_sections', array( __CLASS__, 'settings' ), 30, 2 );
		add_filter( 'shopglut_layout_sections', array( __CLASS__, 'layout_sections' ), 8, 3 );
		add_filter( 'shopglut_design_classes', array( __CLASS__, 'classes' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'demo_assets' ) );
	}

	/**
	 * A module's Settings panel: the design used on page designs.
	 *
	 * @param array           $sections Sections.
	 * @param ShopGlut_Module $module   Module.
	 * @return array
	 */
	public static function settings( $sections, $module ) {
		$map = self::modules();
		// A module with its own Templates screen picks its look there, so it gets no second style choice here.
		if ( ! isset( $map[ $module->id() ] ) || ! empty( $module->get_info()['layouts'] ) ) {
			return $sections;
		}
		$sections[] = array(
			'id'     => 'page_designs',
			'title'  => __( 'Page design style', 'shopglut' ),
			'icon'   => 'dashicons-art',
			'fields' => array(
				array(
					'id'      => self::KEY,
					'type'    => 'select',
					'title'   => __( 'Design on ShopGlut page designs', 'shopglut' ),
					'desc'    => __( 'Used only where the page design has a place for this module. Each page design can choose another one in its editor.', 'shopglut' ),
					'options' => array( '' => __( 'The module’s own look', 'shopglut' ) ) + self::designs( $module->id() ),
					'default' => '',
				),
				array(
					'type'    => 'content',
					'content' => self::demos( $module->id() ),
				),
			),
		);
		return $sections;
	}

	/**
	 * A sample of every choice that has a shared look; clicking one selects it.
	 *
	 * @param string $module Module ID.
	 * @return string
	 */
	private static function demos( $module ) {
		$info   = self::modules()[ $module ];
		$looks  = self::looks();
		$button = 'wishlist' === $module ? '&#9825; ' . esc_html__( 'Add to wishlist', 'shopglut' ) : esc_html__( 'Button', 'shopglut' );
		$cards  = '';
		foreach ( array( '' => __( 'The module’s own look', 'shopglut' ) ) + self::designs( $module ) as $id => $label ) {
			// A design a module brings itself has no shared CSS, so there is nothing true to draw.
			if ( '' !== $id && ! isset( $looks[ $id ] ) ) {
				continue;
			}
			$sample = '';
			if ( $info[2] ) {
				$sample .= '<div class="sg-demo-panel"><strong>' . esc_html__( 'Sample box', 'shopglut' ) . '</strong><br>' . esc_html__( 'Module content', 'shopglut' ) . '</div>';
			}
			if ( $info[1] ) {
				$sample .= '<span class="sg-demo-btn">' . $button . '</span>';
			}
			$cards .= '<div class="sg-demo-card is-' . sanitize_html_class( $id ? $id : 'own' ) . '" data-look="' . esc_attr( $id ) . '"><div class="sg-demo-stage">' . $sample . '</div><div class="sg-demo-name">' . esc_html( $label ) . '</div></div>';
		}
		return '<p>' . esc_html__( 'Click a demo to choose it, then save. Colors follow the page design, so yours may differ. Point at a button to see its hover state.', 'shopglut' ) . '</p><div class="sg-demo-grid">' . $cards . '</div>';
	}

	/**
	 * Styles and click handling of the demos on ShopGlut admin pages.
	 *
	 * @return void
	 */
	public static function demo_assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only decides whether to load assets.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 0 !== strpos( $page, 'shopglut' ) ) {
			return;
		}
		$css = '.sg-demo-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px;--acc:#2563eb;--acc-d:#1d4ed8;--ink:#1f2330;--stone:#6b7280;--line:#d9dce3;--paper:#fff;--soft:#f3f4f6;--tint:#e8efff}'
			. '.sg-demo-card{display:flex;flex-direction:column;border:2px solid #e5e7eb;border-radius:10px;overflow:hidden;cursor:pointer;background:#fff}'
			. '.sg-demo-card.is-selected{border-color:#e94560;box-shadow:0 0 0 3px rgba(233,69,96,.18)}'
			. '.sg-demo-stage{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;padding:18px 14px;min-height:76px}'
			. '.sg-demo-name{padding:8px 12px;border-top:1px solid #e5e7eb;font-weight:600;text-align:center}'
			. '.sg-demo-btn{display:inline-block;padding:8px 14px;font-size:13px;line-height:1.4}'
			. '.sg-demo-panel{align-self:stretch;font-size:12px;color:var(--ink)}'
			. '.sg-demo-card.is-own .sg-demo-btn{color:var(--ink)}.sg-demo-card.is-own .sg-demo-panel{border:1px solid var(--line);padding:10px}';
		foreach ( self::looks() as $id => $look ) {
			$css .= self::look_css( '.sg-demo-card.is-' . sanitize_html_class( $id ), array( array(), '.sg-demo-btn', '.sg-demo-panel' ), $look );
		}
		wp_register_style( 'shopglut-design-demos', false, array(), SHOPGLUT_VERSION );
		wp_enqueue_style( 'shopglut-design-demos' );
		wp_add_inline_style( 'shopglut-design-demos', $css );

		$js = 'jQuery(function($){var s=$(\'select[name$="[' . self::KEY . ']"]\');if(!s.length){return;}'
			. 'var c=$(".sg-demo-card").attr({tabindex:0,role:"button"});'
			. 'function mark(){c.each(function(){var on=($(this).attr("data-look")||"")===(s.val()||"");$(this).toggleClass("is-selected",on).attr("aria-pressed",on);});}'
			. 'c.on("click keydown",function(e){if("keydown"===e.type&&"Enter"!==e.key&&" "!==e.key){return;}e.preventDefault();s.val($(this).attr("data-look")||"").trigger("change");});'
			. 's.on("change agf:sync",mark);mark();});';
		wp_register_script( 'shopglut-design-demos', false, array( 'jquery' ), SHOPGLUT_VERSION, true );
		wp_enqueue_script( 'shopglut-design-demos' );
		wp_add_inline_script( 'shopglut-design-demos', $js );
	}

	/**
	 * Modules that can show on a design: the module is on and the design has one of its slots.
	 *
	 * @param array $design Design.
	 * @return array module ID => module object.
	 */
	public static function for_design( $design ) {
		$out = array();
		foreach ( self::modules() as $id => $info ) {
			if ( shopglut_module_enabled( $id ) && array_intersect( $info[0], (array) $design['slots'] ) ) {
				$out[ $id ] = ShopGlut_Modules::instance()->get( $id );
			}
		}
		return $out;
	}

	/**
	 * Layout editor of a page design: a design for each module it has a place for.
	 *
	 * @param array           $sections Sections.
	 * @param array           $layout   Layout.
	 * @param ShopGlut_Module $module   Module.
	 * @return array
	 */
	public static function layout_sections( $sections, $layout, $module ) {
		$design = ShopGlut_Designs::is_design( $layout['template'] ) ? ShopGlut_Designs::get( $layout['template'] ) : null;
		// Product designs set each module's style in that module's own section (ShopGlut_Design_Modules).
		if ( ! $design || 'product' === $design['kind'] ) {
			return $sections;
		}
		$fields = array();
		foreach ( self::for_design( $design ) as $id => $object ) {
			$fields[] = array(
				'id'      => $id,
				'type'    => 'select',
				'title'   => $object->get_info()['title'],
				'options' => array(
					''     => __( 'Same as the module’s Settings', 'shopglut' ),
					'none' => __( 'The module’s own look', 'shopglut' ),
				) + self::designs( $id ),
				'default' => '',
			);
		}
		$off = array();
		foreach ( self::modules() as $id => $info ) {
			$object = ShopGlut_Modules::instance()->get( $id );
			if ( $object && ! shopglut_module_enabled( $id ) && array_intersect( $info[0], (array) $design['slots'] ) ) {
				$off[] = $object->get_info()['title'];
			}
		}
		if ( $off ) {
			$fields[] = array(
				'type'    => 'notice',
				'style'   => 'warning',
				/* translators: %s: module names */
				'content' => esc_html( sprintf( __( 'This page design also has a place for: %s. Switch them on in Modules to choose their templates here.', 'shopglut' ), implode( ', ', $off ) ) ),
			);
		}
		if ( ! $fields ) {
			return $sections;
		}
		$notice = array(
			'type'    => 'notice',
			'style'   => 'info',
			'content' => esc_html__( 'These are the modules that are on and have a place in this page design. A module without a place here does not change this page.', 'shopglut' ),
		);
		$sections[] = array(
			'id'     => 'sgd_modules',
			'title'  => __( 'Module designs', 'shopglut' ),
			'icon'   => 'dashicons-admin-plugins',
			'fields' => array(
				array(
					'id'     => 'sgd_modules',
					'type'   => 'fieldset',
					'fields' => array_merge( array( $notice ), $fields ),
				),
			),
		);
		return $sections;
	}

	/**
	 * The design a module uses on a page view ('' for its own look, and always for a missing slot).
	 *
	 * @param string               $module Module ID.
	 * @param ShopGlut_Design_View $view   View.
	 * @return string
	 */
	public static function chosen( $module, $view ) {
		$map = self::modules();
		if ( ! isset( $map[ $module ] ) || ! shopglut_module_enabled( $module ) || ! array_intersect( $map[ $module ][0], (array) $view->design['slots'] ) ) {
			return '';
		}
		$choice = 'product' === $view->design['kind']
			? (string) ( $view->layout['settings'][ ShopGlut_Design_Modules::PREFIX . $module ]['style'] ?? '' )
			: (string) ( $view->layout['settings']['sgd_modules'][ $module ] ?? '' );
		if ( '' === $choice ) {
			$choice = (string) shopglut_get_module_setting( $module, self::KEY, '' );
		}
		return array_key_exists( $choice, self::designs( $module ) ) ? $choice : '';
	}

	/**
	 * Add the chosen designs to the page: a class per module, and the looks' CSS.
	 *
	 * @param array                $classes Classes.
	 * @param ShopGlut_Design_View $view    View.
	 * @return array
	 */
	public static function classes( $classes, $view ) {
		$looks = self::looks();
		$css   = '';
		foreach ( array_keys( self::modules() ) as $module ) {
			$choice = self::chosen( $module, $view );
			if ( '' === $choice ) {
				continue;
			}
			$class     = 'sgm-' . sanitize_html_class( $module ) . '-' . sanitize_html_class( $choice );
			$classes[] = $class;
			if ( isset( $looks[ $choice ] ) ) {
				$css .= self::look_css( '.sg-design.sgt.' . $class, self::modules()[ $module ], $looks[ $choice ] );
			}
		}
		if ( $css ) {
			wp_add_inline_style( 'shopglut-design-woo', $css );
		}
		return $classes;
	}

	/**
	 * CSS of one shared look on one module.
	 *
	 * @param string $root Selector of the page.
	 * @param array  $info Module slots and selectors.
	 * @param array  $look Look.
	 * @return string
	 */
	private static function look_css( $root, $info, $look ) {
		$scope = static function ( $list, $suffix = '' ) use ( $root ) {
			return implode(
				',',
				array_map(
					static function ( $s ) use ( $root, $suffix ) {
						return $root . ' ' . trim( $s ) . $suffix;
					},
					explode( ',', $list )
				)
			);
		};
		$force = static function ( $rules ) {
			return implode(
				'!important;',
				explode( ';', $rules )
			) . '!important';
		};
		$css = '';
		if ( $info[1] ) {
			$css .= $scope( $info[1] ) . '{' . $force( $look[1] ) . '}';
			$css .= $scope( $info[1], ':hover' ) . '{' . $force( $look[2] ) . '}';
		}
		if ( $info[2] ) {
			$css .= $scope( $info[2] ) . '{' . $force( $look[3] ) . '}';
		}
		// A look paints every tab and choice alike: show which one is open or chosen, and give a text link room.
		$slots = (array) $info[0];
		if ( in_array( 'tabs', $slots, true ) ) {
			$css .= $root . ' .sgd-tabs>.th>button.on{text-decoration:underline!important;text-decoration-thickness:2px!important;text-underline-offset:.4em!important}'
				. $root . ' .sgd-tabs>.th>button:not(.on){opacity:.7}' . $root . ' .sgd-tabs>.th>button:not(.on):is(:hover,:focus-visible){opacity:1}';
		} elseif ( in_array( 'swatches', $slots, true ) ) {
			$css .= $scope( '.sgs-button .sgs-item.is-on,.sgs-item.is-text.is-on' ) . '{outline:2px solid var(--acc)!important;outline-offset:2px!important}';
		} elseif ( in_array( 'size_chart', $slots, true ) ) {
			$css .= $root . ' .sg-size-link .sg-size-open{padding:9px 16px;text-decoration:none}';
		}
		return $css;
	}
}
