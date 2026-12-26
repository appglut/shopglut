<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_PRODUCT_TABS_OPTIONS = 'shopglut_product_tabs_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_PRODUCT_TABS_OPTIONS, array( 'menu_slug' => 'shopglut_product_tabs_options', 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection( $SHOPGLUT_PRODUCT_TABS_OPTIONS, array(
	'title'  => __( 'Quick tabs', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'tab1_title', 'type' => 'text', 'title' => __( 'Tab 1 title', 'shopglut' ), 'default' => 'Shipping & Returns' ),
		array( 'id' => 'tab1_content', 'type' => 'textarea', 'sanitize' => 'wp_kses_post', 'title' => __( 'Tab 1 content (HTML allowed)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'tab2_title', 'type' => 'text', 'title' => __( 'Tab 2 title', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'tab2_content', 'type' => 'textarea', 'sanitize' => 'wp_kses_post', 'title' => __( 'Tab 2 content', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'tab3_title', 'type' => 'text', 'title' => __( 'Tab 3 title', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'tab3_content', 'type' => 'textarea', 'sanitize' => 'wp_kses_post', 'title' => __( 'Tab 3 content', 'shopglut' ), 'default' => '', 'desc' => __( 'Tabs with an empty title or content are not shown. For more tabs, rules and an editor use the Tabs list above. Tabs of one product are under "Single products".', 'shopglut' ) ),
		array( 'id' => 'accordion', 'type' => 'switcher', 'title' => __( 'Accordion on small screens', 'shopglut' ), 'desc' => __( 'For the standard WooCommerce tabs.', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'breakpoint', 'type' => 'number', 'title' => __( 'Accordion at this width or less (px)', 'shopglut' ), 'default' => 768 ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_PRODUCT_TABS_OPTIONS, array(
	'title'  => __( 'WooCommerce tabs', 'shopglut' ),
	'fields' => array(
		/* translators: %s: tab name. */
		array( 'id' => 'rename_description', 'type' => 'text', 'title' => sprintf( __( '%s: new name (empty = keep)', 'shopglut' ), __( 'Description', 'shopglut' ) ), 'default' => '' ),
		/* translators: %s: tab name. */
		array( 'id' => 'priority_description', 'type' => 'text', 'title' => sprintf( __( '%s: position (empty = keep)', 'shopglut' ), __( 'Description', 'shopglut' ) ), 'default' => '' ),
		/* translators: %s: tab name. */
		array( 'id' => 'hide_description', 'type' => 'switcher', 'title' => sprintf( __( 'Hide the %s tab', 'shopglut' ), __( 'Description', 'shopglut' ) ), 'default' => 0 ),
		/* translators: %s: tab name. */
		array( 'id' => 'rename_additional', 'type' => 'text', 'title' => sprintf( __( '%s: new name (empty = keep)', 'shopglut' ), __( 'Additional information', 'shopglut' ) ), 'default' => '' ),
		/* translators: %s: tab name. */
		array( 'id' => 'priority_additional', 'type' => 'text', 'title' => sprintf( __( '%s: position (empty = keep)', 'shopglut' ), __( 'Additional information', 'shopglut' ) ), 'default' => '' ),
		/* translators: %s: tab name. */
		array( 'id' => 'hide_additional', 'type' => 'switcher', 'title' => sprintf( __( 'Hide the %s tab', 'shopglut' ), __( 'Additional information', 'shopglut' ) ), 'default' => 0 ),
		/* translators: %s: tab name. */
		array( 'id' => 'rename_reviews', 'type' => 'text', 'title' => sprintf( __( '%s: new name (empty = keep)', 'shopglut' ), __( 'Reviews', 'shopglut' ) ), 'default' => '', 'desc' => __( '{count} shows the number of reviews.', 'shopglut' ) ),
		/* translators: %s: tab name. */
		array( 'id' => 'priority_reviews', 'type' => 'text', 'title' => sprintf( __( '%s: position (empty = keep)', 'shopglut' ), __( 'Reviews', 'shopglut' ) ), 'default' => '' ),
		/* translators: %s: tab name. */
		array( 'id' => 'hide_reviews', 'type' => 'switcher', 'title' => sprintf( __( 'Hide the %s tab', 'shopglut' ), __( 'Reviews', 'shopglut' ) ), 'default' => 0 ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_PRODUCT_TABS_OPTIONS, array(
	'title'  => __( 'Display', 'shopglut' ),
	'fields' => array(
		array( 'type' => 'notice', 'style' => 'info', 'content' => __( 'While a design from Templates is in use, it sets the layout, alignment and tab colors: change them with Customize on that design. The four settings here (look, layout, alignment, colors) apply when no design is in use.', 'shopglut' ) ),
		array( 'id' => 'look', 'type' => 'select', 'title' => __( 'Look of the tabs', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'Theme', 'shopglut' ), 'connected' => __( 'Connected tabs', 'shopglut' ), 'contrast' => __( 'Contrast', 'shopglut' ) ) ),
		array( 'id' => 'layout', 'type' => 'select', 'title' => __( 'Tab layout', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'Horizontal (tabs on top)', 'shopglut' ), 'vertical-left' => __( 'Vertical, tabs on the left', 'shopglut' ), 'vertical-right' => __( 'Vertical, tabs on the right', 'shopglut' ) ) ),
		array( 'id' => 'open_first', 'type' => 'text', 'title' => __( 'Tab open at first (its link name)', 'shopglut' ), 'desc' => __( 'For example reviews, additional_information, or the link name of a saved tab. Empty: the first tab.', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'align', 'type' => 'select', 'title' => __( 'Tab alignment', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'Theme', 'shopglut' ), 'flex-start' => __( 'Left', 'shopglut' ), 'center' => __( 'Center', 'shopglut' ), 'flex-end' => __( 'Right', 'shopglut' ), 'justify' => __( 'Full width', 'shopglut' ) ) ),
		array( 'id' => 'event', 'type' => 'select', 'title' => __( 'Open a tab on', 'shopglut' ), 'default' => 'click', 'options' => array( 'click' => __( 'Click', 'shopglut' ), 'hover' => __( 'Mouse over', 'shopglut' ) ) ),
		array( 'id' => 'tab_color', 'type' => 'color', 'title' => __( 'Tab text color', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'tab_active_color', 'type' => 'color', 'title' => __( 'Open tab text color', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'expand_desktop', 'type' => 'switcher', 'title' => __( 'Computers: show all tab content one below another', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'expand_mobile', 'type' => 'switcher', 'title' => __( 'Phones: show all tab content one below another', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'hide_headings', 'type' => 'switcher', 'title' => __( 'Hide the headings inside Description and Additional information', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'tables', 'type' => 'switcher', 'title' => __( 'Tables in tabs: striped rows and sideways scrolling', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'custom_css', 'type' => 'textarea', 'title' => __( 'Custom CSS (product pages)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'new_priority', 'type' => 'number', 'title' => __( 'Position of a new saved tab', 'shopglut' ), 'default' => 40 ),
		array( 'id' => 'variation_tabs', 'type' => 'switcher', 'title' => __( 'One tab per variation', 'shopglut' ), 'desc' => __( 'For variations that have a description.', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'variation_priority', 'type' => 'number', 'title' => __( 'Position of the variation tabs', 'shopglut' ), 'default' => 50 ),
	),
) );
