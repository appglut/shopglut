<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_COMING_SOON_OPTIONS = 'shopglut_coming_soon_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_COMING_SOON_OPTIONS, array( 'menu_slug' => 'shopglut_coming_soon_options', 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection( $SHOPGLUT_COMING_SOON_OPTIONS, array(
	'title'  => __( 'Settings', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'mode', 'type' => 'select', 'title' => __( 'Store mode', 'shopglut' ), 'options' => array( 'off' => __( 'Off (store open)', 'shopglut' ), 'coming_soon' => __( 'Coming soon', 'shopglut' ), 'maintenance' => __( 'Maintenance (503, search engines come back later)', 'shopglut' ) ), 'default' => 'off' ),
		array( 'id' => 'scope', 'type' => 'select', 'title' => __( 'What is closed', 'shopglut' ), 'options' => array( 'site' => __( 'The whole site', 'shopglut' ), 'shop' => __( 'Only the shop, products, cart and checkout', 'shopglut' ) ), 'default' => 'site' ),
		array( 'id' => 'heading', 'type' => 'text', 'title' => __( 'Heading', 'shopglut' ), 'default' => 'We are opening soon' ),
		array( 'id' => 'message', 'type' => 'textarea', 'title' => __( 'Message', 'shopglut' ), 'default' => 'Our new store is almost ready. Please come back soon.' ),
		array( 'id' => 'date', 'type' => 'text', 'title' => __( 'Opening date and time (store time, like 2026-12-01 10:00)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'countdown', 'type' => 'switcher', 'title' => __( 'Countdown to that time', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'auto_open', 'type' => 'switcher', 'title' => __( 'Open the store by itself at that time', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'layout', 'type' => 'select', 'title' => __( 'Look', 'shopglut' ), 'default' => 'center', 'options' => array( 'center' => __( 'Centered', 'shopglut' ), 'card' => __( 'Card', 'shopglut' ), 'left' => __( 'Left side', 'shopglut' ), 'frame' => __( 'Framed', 'shopglut' ), 'split' => __( 'Half picture (needs a background picture)', 'shopglut' ), 'bottom' => __( 'Large words at the bottom', 'shopglut' ), 'columns' => __( 'Two columns', 'shopglut' ) ) ),
		array( 'id' => 'count_style', 'type' => 'select', 'title' => __( 'Countdown style', 'shopglut' ), 'default' => 'boxes', 'options' => array( 'boxes' => __( 'Outlined boxes', 'shopglut' ), 'plain' => __( 'Large numbers', 'shopglut' ), 'solid' => __( 'Filled boxes', 'shopglut' ), 'line' => __( 'One line', 'shopglut' ) ) ),
		array( 'id' => 'logo', 'type' => 'text', 'title' => __( 'Logo picture address (empty = site logo)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'image', 'type' => 'text', 'title' => __( 'Background picture address', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'background', 'type' => 'color', 'title' => __( 'Background color', 'shopglut' ), 'default' => '#111827' ),
		array( 'id' => 'background2', 'type' => 'color', 'title' => __( 'Second background color (makes a gradient)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'video', 'type' => 'text', 'title' => __( 'Background video address (.mp4 or .webm)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'progress', 'type' => 'number', 'title' => __( 'Progress bar, percent done (0 hides it)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'text_color', 'type' => 'color', 'title' => __( 'Text color', 'shopglut' ), 'default' => '#ffffff' ),
		array( 'id' => 'accent', 'type' => 'color', 'title' => __( 'Button color', 'shopglut' ), 'default' => '#2563eb' ),
		array( 'id' => 'subscribe', 'type' => 'switcher', 'title' => __( 'Email sign-up form', 'shopglut' ), 'default' => 0, 'desc' => __( 'Addresses are listed in the Coming Soon page tab above.', 'shopglut' ) ),
		array( 'id' => 'subscribe_button', 'type' => 'text', 'title' => __( 'Sign-up button text', 'shopglut' ), 'default' => 'Tell me' ),
		array( 'id' => 'consent', 'type' => 'textarea', 'title' => __( 'Words under the sign-up form (how you use the address)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'consent_required', 'type' => 'switcher', 'title' => __( 'A box with those words must be ticked', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'contact_form', 'type' => 'switcher', 'title' => __( 'Contact form', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'contact_to', 'type' => 'text', 'title' => __( 'Send messages to (empty = site email)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'social', 'type' => 'textarea', 'title' => __( 'Links, one per line: Name | https://…', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'show_login', 'type' => 'switcher', 'title' => __( 'Show a login link', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'bypass_roles', 'type' => 'text', 'title' => __( 'User roles that see the site (comma separated, e.g. editor, customer)', 'shopglut' ), 'default' => '', 'desc' => __( 'Store managers always see it.', 'shopglut' ) ),
		array( 'id' => 'open_paths', 'type' => 'textarea', 'title' => __( 'Pages that stay open, one path per line (/contact or /blog/*)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'seo_title', 'type' => 'text', 'title' => __( 'Page title for browsers and search engines', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'seo_description', 'type' => 'textarea', 'title' => __( 'Description for search engines', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'analytics_id', 'type' => 'text', 'title' => __( 'Google Analytics ID (G-…)', 'shopglut' ), 'default' => '', 'desc' => __( 'Loads Google\'s script on this page. Check what your privacy notice must say.', 'shopglut' ) ),
		array( 'id' => 'custom_css', 'type' => 'textarea', 'title' => __( 'Custom CSS', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'noindex', 'type' => 'switcher', 'title' => __( 'Ask search engines not to list this page', 'shopglut' ), 'default' => 0 ),
	),
) );
