<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_CUSTOM_FIELDS_OPTIONS = 'shopglut_custom_fields_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_CUSTOM_FIELDS_OPTIONS, array( 'menu_slug' => 'shopglut_custom_fields_options', 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection( $SHOPGLUT_CUSTOM_FIELDS_OPTIONS, array(
	'title'  => __( 'Look on the site', 'shopglut' ),
	'fields' => array(
		array( 'type' => 'notice', 'style' => 'info', 'content' => sprintf( '<a href="%s">%s</a>. %s', esc_url( admin_url( 'edit.php?post_type=sg_field_group' ) ), __( 'Make and edit your field groups', 'shopglut' ), __( 'Each group has its own fields, place and look. The settings here are for all groups.', 'shopglut' ) ) ),
		array( 'id' => 'heading_tag', 'type' => 'select', 'title' => __( 'Heading tag', 'shopglut' ), 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'p' => __( 'Paragraph', 'shopglut' ) ), 'default' => 'h3' ),
		array( 'id' => 'label_width', 'type' => 'number', 'title' => __( 'Width of the labels in the spec table (%)', 'shopglut' ), 'default' => 35 ),
		array( 'id' => 'accent', 'type' => 'color', 'title' => __( 'Icons and bars', 'shopglut' ), 'desc' => __( 'Empty colors follow your theme.', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'label_color', 'type' => 'color', 'title' => __( 'Labels', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'line', 'type' => 'color', 'title' => __( 'Lines', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'stripe', 'type' => 'color', 'title' => __( 'Every second row of the spec table', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'css', 'type' => 'textarea', 'title' => __( 'Own CSS', 'shopglut' ), 'default' => '' ),
	),
) );
