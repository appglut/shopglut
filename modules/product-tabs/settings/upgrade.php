<?php
/**
 * Product Tabs settings saved by versions up to 2.8.0. The look and behavior were options of the module and are now
 * options of a template; names, positions and icons of the standard tabs are now in the list of tabs.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'shopglut_product_tabs_upgrade' ) ) {
	/**
	 * Move the old settings, so the store looks as before.
	 */
	function shopglut_product_tabs_upgrade() {
		$name = ShopGlut_Panels::module_option( 'product-tabs' );
		$old  = get_option( $name, array() );
		$old  = is_array( $old ) ? $old : array();
		$get  = static function ( $key ) use ( $old ) {
			return isset( $old[ $key ] ) && is_scalar( $old[ $key ] ) ? trim( (string) $old[ $key ] ) : '';
		};
		$on   = static function ( $key ) use ( $get ) {
			return ! in_array( $get( $key ), array( '', '0' ), true );
		};

		/* The standard tabs. */
		$standard = (array) get_option( ShopGlut_Product_Tabs_List::STANDARD, array() );
		$order    = (array) get_option( ShopGlut_Product_Tabs_List::ORDER, array() );
		foreach ( array( 'description' => 'description', 'additional_information' => 'additional', 'reviews' => 'reviews' ) as $key => $short ) {
			$row = array( 'name' => sanitize_text_field( $get( 'rename_' . $short ) ), 'icon' => sanitize_html_class( $get( 'pro_icon_' . $key ) ), 'hide' => $on( 'hide_' . $short ) ? 1 : 0 );
			if ( array_filter( $row ) ) {
				$standard[ $key ] = $row;
			}
			if ( '' !== $get( 'priority_' . $short ) && ! isset( $order[ $key ] ) ) {
				$order[ $key ] = absint( $get( 'priority_' . $short ) );
			}
		}
		if ( $on( 'variation_tabs' ) && '' !== $get( 'variation_priority' ) && ! isset( $order['variations'] ) ) {
			$order['variations'] = absint( $get( 'variation_priority' ) );
		}
		update_option( ShopGlut_Product_Tabs_List::STANDARD, $standard );
		update_option( ShopGlut_Product_Tabs_List::ORDER, $order );

		/* The three quick tabs become saved tabs. Their link names stay. */
		for ( $i = 1; $i <= 3; $i++ ) {
			$content = $get( 'tab' . $i . '_content' );
			// The first one had a ready-made title, which was not stored until the settings were saved.
			$title = isset( $old[ 'tab' . $i . '_title' ] ) ? $get( 'tab' . $i . '_title' ) : ( 1 === $i ? 'Shipping & Returns' : '' );
			if ( '' === $title || '' === $content ) {
				continue;
			}
			$id = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => ShopGlut_Module_Product_Tabs::POST_TYPE,
						'post_status'  => 'publish',
						'post_title'   => sanitize_text_field( $title ),
						'post_content' => wp_kses_post( $content ),
					)
				)
			);
			if ( $id ) {
				update_post_meta( $id, ShopGlut_Module_Product_Tabs::META, wp_slash( ShopGlut_Module_Product_Tabs::clean_data( array( 'priority' => 40 + $i, 'mode' => 'all', 'slug' => 'sg_tab_' . $i ) ) ) );
			}
		}

		/* Behavior, for every template. */
		$behavior = array();
		$style    = $get( 'pro_style' );
		foreach ( array( 'desktop', 'phone' ) as $screen ) {
			if ( $on( 'desktop' === $screen ? 'expand_desktop' : 'expand_mobile' ) ) {
				$behavior[ $screen ] = 'expand';
			} elseif ( 'accordion' === $style ) {
				$behavior[ $screen ] = 'accordion';
			} elseif ( 'carousel' === $style ) {
				$behavior[ $screen ] = 'scroll';
			} elseif ( 'phone' === $screen && $on( 'accordion' ) ) {
				$behavior[ $screen ] = 'accordion';
			}
		}
		if ( $on( 'accordion' ) && 'accordion' === ( $behavior['phone'] ?? '' ) && absint( $get( 'breakpoint' ) ) ) {
			$behavior['breakpoint'] = max( 320, absint( $get( 'breakpoint' ) ) );
		}
		if ( 'hover' === $get( 'event' ) ) {
			$behavior['event'] = 'hover';
		}
		$first = '' !== $get( 'pro_open' ) ? $get( 'pro_open' ) : $get( 'open_first' );
		if ( '' !== $first ) {
			$behavior['open_first'] = sanitize_title( $first );
		}
		foreach ( array( 'pro_animation' => 'animation', 'pro_autoplay' => 'autoplay', 'pro_position' => 'position', 'pro_preloader' => 'preloader' ) as $from => $to ) {
			if ( $on( $from ) ) {
				$behavior[ $to ] = $get( $from );
			}
		}
		$content = array();
		foreach ( array( 'hide_headings' => 'hide_headings', 'tables' => 'tables', 'pro_panel_color' => 'panel_color', 'pro_height' => 'height' ) as $from => $to ) {
			if ( $on( $from ) ) {
				$content[ $to ] = $get( $from );
			}
		}
		$css = '' !== $get( 'custom_css' ) ? array( 'custom_css' => $get( 'custom_css' ) ) : array();

		/* Look settings that also worked on a design. */
		$shared = array();
		foreach ( array( 'pro_tab_bg' => 'bg', 'pro_panel_bg' => 'panel_bg', 'pro_font_size' => 'size', 'pro_font' => 'font', 'pro_gfont' => 'gfont', 'pro_arrow' => 'arrow' ) as $from => $to ) {
			if ( $on( $from ) ) {
				$shared[ $to ] = $get( $from );
			}
		}

		$fill = static function ( $settings, $look ) use ( $behavior, $content, $css ) {
			$settings = (array) $settings;
			$box      = ShopGlut_Product_Tabs_Templates::BOX;
			if ( $look ) {
				$settings[ $box ]              = (array) ( $settings[ $box ] ?? array() );
				$settings[ $box ]['tab_style'] = $look + (array) ( $settings[ $box ]['tab_style'] ?? array() );
			}
			foreach ( array( 'tab_behavior' => $behavior, 'tab_content' => $content, 'tab_css' => $css ) as $group => $values ) {
				if ( $values ) {
					$settings[ $group ] = $values + (array) ( $settings[ $group ] ?? array() );
				}
			}
			return $settings;
		};

		$general = false;
		foreach ( ShopGlut_Layouts::query( 'product-tabs', array( 'per_page' => 200 ) )['items'] as $row ) {
			$layout = ShopGlut_Layouts::get( $row['id'] );
			if ( 'active' === $layout['status'] && 0 === ShopGlut_Layouts::specificity( $layout ) ) {
				$general = true;
			}
			if ( $behavior || $content || $css || $shared ) {
				ShopGlut_Layouts::update( $layout['id'], array( 'settings' => $fill( $layout['settings'], $shared ) ) );
			}
		}

		/* No design was in use for all products: the settings go on working as the template "Theme tabs". */
		if ( ! $general ) {
			$look = $shared;
			foreach ( array( 'look' => 'look', 'align' => 'align', 'layout' => 'layout', 'tab_color' => 'text', 'tab_active_color' => 'on_text' ) as $from => $to ) {
				if ( '' !== $get( $from ) ) {
					$look[ $to ] = $get( $from );
				}
			}
			if ( in_array( $style, array( 'pills', 'underline', 'boxed' ), true ) ) {
				$look['look'] = $style;
			} elseif ( 'vertical' === $style ) {
				$look['layout'] = 'vertical-left';
			}
			if ( ( isset( $look['arrow'] ) || in_array( $style, array( 'pills', 'underline', 'boxed' ), true ) ) && '' !== $get( 'pro_color' ) ) {
				$look['accent'] = $get( 'pro_color' );
			}
			if ( $look || $behavior || $content || $css ) {
				ShopGlut_Layouts::create(
					'product-tabs',
					array(
						'name'     => ShopGlut_Product_Tabs_Templates::names()[0][0],
						'template' => 'template0',
						'status'   => 'active',
						'settings' => $fill( array(), $look ),
					)
				);
			}
		}

		/* What is left in the module's settings. */
		if ( $old ) {
			update_option( $name, array_intersect_key( $old, array_flip( array( 'variation_tabs', 'pro_search', 'pro_form_email' ) ) ) );
		}
	}
}
