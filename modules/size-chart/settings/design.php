<?php
// The options of a size chart template: they are changed with Customize on its card. Field IDs are the names the module reads.
// Options of the store as a whole are in options.php.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_SIZE_CHART_DESIGN = 'shopglut_size_chart_design';
ShopGlut_Schema::createOptions( $SHOPGLUT_SIZE_CHART_DESIGN, array( 'menu_slug' => 'shopglut_size_chart_design', 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection( $SHOPGLUT_SIZE_CHART_DESIGN, array(
	'id'     => 'place',
	'title'  => __( 'Place and text', 'shopglut' ),
	'icon'   => 'dashicons-location',
	'fields' => array(
		array( 'id' => 'display', 'type' => 'select', 'title' => __( 'Show the chart as', 'shopglut' ), 'options' => array( 'popup' => __( 'A link that opens a popup', 'shopglut' ), 'tab' => __( 'A product tab', 'shopglut' ), 'inline' => __( 'A table on the page', 'shopglut' ), 'shortcode' => __( 'Only where I put the shortcode', 'shopglut' ) ), 'default' => 'popup' ),
		array( 'id' => 'position', 'type' => 'select', 'title' => __( 'Place of the link or table', 'shopglut' ), 'desc' => __( 'Not used by the product tab, or on page designs, which have their own place.', 'shopglut' ), 'options' => array( 'before_form' => __( 'Above the add to cart form', 'shopglut' ), 'after_variations' => __( 'Under the variation choices', 'shopglut' ), 'after_button' => __( 'Under the add to cart button', 'shopglut' ), 'after_title' => __( 'Under the title', 'shopglut' ), 'after_price' => __( 'Under the price', 'shopglut' ), 'after_excerpt' => __( 'Under the short description', 'shopglut' ), 'after_meta' => __( 'Under the categories and SKU', 'shopglut' ), 'before_summary' => __( 'Above the product title', 'shopglut' ), 'after_sharing' => __( 'Under the share buttons', 'shopglut' ), 'floating' => __( 'Floating button at the side of the screen (popup)', 'shopglut' ) ), 'default' => 'before_form' ),
		array( 'id' => 'float_side', 'type' => 'select', 'title' => __( 'Floating button: side', 'shopglut' ), 'options' => array( 'right' => __( 'Right', 'shopglut' ), 'left' => __( 'Left', 'shopglut' ) ), 'default' => 'right' ),
		array( 'id' => 'float_top', 'type' => 'number', 'title' => __( 'Floating button: distance from the top (%)', 'shopglut' ), 'default' => 50 ),
		array( 'id' => 'title', 'type' => 'text', 'title' => __( 'Popup, tab and table title', 'shopglut' ), 'default' => 'Size chart' ),
		array( 'id' => 'heading_tag', 'type' => 'select', 'title' => __( 'Heading tag of the title', 'shopglut' ), 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6' ), 'default' => 'h3' ),
		array( 'id' => 'brand', 'type' => 'text', 'title' => __( 'Brand name shown over the chart', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'several', 'type' => 'switcher', 'title' => __( 'Show every matching chart, as tabs', 'shopglut' ), 'desc' => __( 'Off: only the first one.', 'shopglut' ), 'default' => true ),
		array( 'id' => 'credit', 'type' => 'switcher', 'title' => __( 'Show "Size chart by ShopGlut" under charts', 'shopglut' ), 'default' => false ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_SIZE_CHART_DESIGN, array(
	'id'     => 'link',
	'title'  => __( 'Link and button', 'shopglut' ),
	'icon'   => 'dashicons-admin-links',
	'fields' => array(
		array( 'id' => 'link_text', 'type' => 'text', 'title' => __( 'Link text', 'shopglut' ), 'default' => 'Size chart' ),
		array( 'id' => 'link_style', 'type' => 'select', 'title' => __( 'Link look', 'shopglut' ), 'options' => array( 'link' => __( 'Underlined text', 'shopglut' ), 'button' => __( 'Button', 'shopglut' ) ), 'default' => 'link' ),
		array( 'id' => 'link_icon', 'type' => 'switcher', 'title' => __( 'Ruler icon beside the link', 'shopglut' ), 'default' => true ),
		array( 'id' => 'icon', 'type' => 'select', 'title' => __( 'Link icon', 'shopglut' ), 'options' => array_map( static function ( $icon ) { return $icon[0]; }, ShopGlut_Module_Size_Chart::icons() ), 'default' => 'ruler' ),
		array( 'id' => 'link_color', 'type' => 'color', 'title' => __( 'Link or button text color', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'link_hover', 'type' => 'color', 'title' => __( 'Link or button text color on hover', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'button_bg', 'type' => 'color', 'title' => __( 'Button background', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'button_hover_bg', 'type' => 'color', 'title' => __( 'Button background on hover', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'link_class', 'type' => 'text', 'title' => __( 'Extra CSS class of the link or button', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'separate_links', 'type' => 'switcher', 'title' => __( 'Popup: one link per chart instead of tabs', 'shopglut' ), 'default' => false ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_SIZE_CHART_DESIGN, array(
	'id'     => 'popup',
	'title'  => __( 'Popup', 'shopglut' ),
	'icon'   => 'dashicons-external',
	'fields' => array(
		array( 'id' => 'effect', 'type' => 'select', 'title' => __( 'Popup opening effect', 'shopglut' ), 'options' => array( 'none' => __( 'None', 'shopglut' ), 'fade' => __( 'Fade', 'shopglut' ), 'zoom' => __( 'Zoom', 'shopglut' ), 'slide' => __( 'Slide up', 'shopglut' ), 'zoom-out' => __( 'Zoom out', 'shopglut' ), 'slide-down' => __( 'Slide down', 'shopglut' ), 'slide-left' => __( 'Slide from the right', 'shopglut' ), 'slide-right' => __( 'Slide from the left', 'shopglut' ), 'flip' => __( 'Flip', 'shopglut' ) ), 'default' => 'none' ),
		array( 'id' => 'popup_padding', 'type' => 'number', 'title' => __( 'Popup inner space (px, empty = default)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'overlay_color', 'type' => 'color', 'title' => __( 'Popup overlay color', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'overlay_opacity', 'type' => 'number', 'title' => __( 'Popup overlay strength (0-100)', 'shopglut' ), 'default' => 45 ),
		array( 'id' => 'load_on_open', 'type' => 'switcher', 'title' => __( 'Popup: load the chart only when it is opened', 'shopglut' ), 'default' => false ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_SIZE_CHART_DESIGN, array(
	'id'     => 'table',
	'title'  => __( 'Table', 'shopglut' ),
	'icon'   => 'dashicons-editor-table',
	'fields' => array(
		array( 'id' => 'table_style', 'type' => 'select', 'title' => __( 'Style', 'shopglut' ), 'options' => array( 'grid' => __( 'Grid', 'shopglut' ), 'striped' => __( 'Striped', 'shopglut' ), 'lines' => __( 'Lines only', 'shopglut' ) ), 'default' => 'grid' ),
		array( 'id' => 'color_preset', 'type' => 'select', 'title' => __( 'Color preset', 'shopglut' ), 'desc' => __( 'A preset replaces the header, stripe, highlight and border colors below.', 'shopglut' ), 'options' => array( '' => __( 'My own colors', 'shopglut' ) ) + array_map( static function ( $preset ) { return $preset[0]; }, ShopGlut_Module_Size_Chart::color_presets() ), 'default' => '' ),
		array( 'id' => 'head_bg', 'type' => 'color', 'title' => __( 'Header background', 'shopglut' ), 'default' => '#f3f4f6' ),
		array( 'id' => 'head_color', 'type' => 'color', 'title' => __( 'Header text', 'shopglut' ), 'default' => '#1d2327' ),
		array( 'id' => 'row_bg', 'type' => 'color', 'title' => __( 'Row background', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'row_color', 'type' => 'color', 'title' => __( 'Row text', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'stripe_bg', 'type' => 'color', 'title' => __( 'Stripe color', 'shopglut' ), 'default' => '#f9fafb' ),
		array( 'id' => 'stripe_color', 'type' => 'color', 'title' => __( 'Striped row text', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'hover', 'type' => 'switcher', 'title' => __( 'Highlight the row and column under the pointer', 'shopglut' ), 'default' => true ),
		array( 'id' => 'hover_bg', 'type' => 'color', 'title' => __( 'Highlight color', 'shopglut' ), 'default' => '#fef3c7' ),
		array( 'id' => 'border_color', 'type' => 'color', 'title' => __( 'Border color', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'border_style', 'type' => 'select', 'title' => __( 'Border line', 'shopglut' ), 'options' => array( '' => __( 'Default', 'shopglut' ), 'solid' => __( 'Solid', 'shopglut' ), 'dashed' => __( 'Dashed', 'shopglut' ), 'dotted' => __( 'Dotted', 'shopglut' ) ), 'default' => '' ),
		array( 'id' => 'border_width', 'type' => 'number', 'title' => __( 'Border width (px, empty = default)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'radius', 'type' => 'number', 'title' => __( 'Rounded table corners (px)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'font_size', 'type' => 'number', 'title' => __( 'Table text size (px, 0 = theme)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'max_height', 'type' => 'number', 'title' => __( 'Table maximum height (px, 0 = none)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'table_margin', 'type' => 'number', 'title' => __( 'Space above and below the table (px)', 'shopglut' ), 'default' => 0 ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_SIZE_CHART_DESIGN, array(
	'id'     => 'units',
	'title'  => __( 'Units and size systems', 'shopglut' ),
	'icon'   => 'dashicons-image-flip-horizontal',
	'fields' => array(
		array( 'id' => 'unit_switch', 'type' => 'switcher', 'title' => __( 'cm / inch switch', 'shopglut' ), 'desc' => __( 'Shown on charts that have a unit set.', 'shopglut' ), 'default' => true ),
		array( 'id' => 'system_switch', 'type' => 'switcher', 'title' => __( 'Size system switch', 'shopglut' ), 'desc' => __( 'On tables with two or more columns named UK, US, EU, IT, FR, JP, KR or CN, shoppers can show one system.', 'shopglut' ), 'default' => true ),
		array( 'id' => 'system', 'type' => 'select', 'title' => __( 'Size system shown first', 'shopglut' ), 'options' => array( '' => __( 'All', 'shopglut' ), 'UK' => 'UK', 'US' => 'US', 'EU' => 'EU', 'IT' => 'IT', 'FR' => 'FR', 'JP' => 'JP', 'KR' => 'KR', 'CN' => 'CN' ), 'default' => '' ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_SIZE_CHART_DESIGN, array(
	'id'     => 'quick',
	'title'  => __( 'Quick chart', 'shopglut' ),
	'icon'   => 'dashicons-edit',
	'fields' => array(
		array( 'id' => 'chart', 'type' => 'textarea', 'title' => __( 'Quick chart', 'shopglut' ), 'default' => 'Size | Chest (in) | Waist (in)\nS | 36 | 30\nM | 38 | 32\nL | 40 | 34\nXL | 42 | 36', 'desc' => __( 'Used only while the list of size charts is empty. One row per line, cells split with |.', 'shopglut' ) ),
		array( 'id' => 'categories', 'type' => 'text', 'title' => __( 'Quick chart: product categories (slugs, comma-separated; empty = all)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'note', 'type' => 'textarea', 'title' => __( 'Quick chart: note', 'shopglut' ), 'default' => '' ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_SIZE_CHART_DESIGN, array(
	'id'     => 'css',
	'title'  => __( 'Custom CSS', 'shopglut' ),
	'icon'   => 'dashicons-admin-tools',
	'fields' => array(
		array( 'id' => 'custom_css', 'type' => 'textarea', 'title' => __( 'Custom CSS', 'shopglut' ), 'default' => '' ),
	),
) );
