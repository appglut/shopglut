<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_SITE_OPTIONS = 'shopglut_header_footer_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_SITE_OPTIONS, array( 'menu_slug' => 'shopglut_header_footer_options', 'show_bar_menu' => false ) );
$sg_f = static function ( $type, $id, $title, $default = '', $extra = array() ) {
	return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
};
ShopGlut_Schema::createSection( $SHOPGLUT_SITE_OPTIONS, array(
	'title'  => __( 'Settings', 'shopglut' ),
	'fields' => array(
		$sg_f( 'content', 'note', '', '', array( 'content' => '<p>' . esc_html__( 'Until you publish a header or footer, your theme keeps its own. Move one to the trash or draft and the theme\'s comes back.', 'shopglut' ) . '</p>' ) ),
		$sg_f( 'number', 'breakpoint', __( 'Phone layout below this screen width, in pixels', 'shopglut' ), 1000 ),
		$sg_f( 'number', 'width', __( 'Width of the content, in pixels', 'shopglut' ), 1280 ),
		$sg_f( 'color', 'accent', __( 'Accent color', 'shopglut' ), '', array( 'desc' => __( 'Buttons, counters and the current menu item. Empty: the color of your ShopGlut theme.', 'shopglut' ) ) ),
		$sg_f( 'color', 'accent_text', __( 'Text on the accent color', 'shopglut' ), '' ),
		$sg_f( 'select', 'mega_open', __( 'Submenus open', 'shopglut' ), 'hover', array( 'options' => array( 'hover' => __( 'When the mouse is over them', 'shopglut' ), 'click' => __( 'With a click', 'shopglut' ) ), 'desc' => __( 'On touch screens and with the keyboard they always open with the arrow beside the link.', 'shopglut' ) ) ),
		$sg_f( 'text', 'selector_header', __( 'For themes with an unusual header: its CSS class', 'shopglut' ), '', array( 'desc' => __( 'Normally the theme\'s <header> is replaced. If yours still shows, type the class of its box, like .site-top.', 'shopglut' ) ) ),
		$sg_f( 'text', 'selector_footer', __( 'The same for the footer', 'shopglut' ), '' ),
	),
) );
