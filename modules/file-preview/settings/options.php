<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_FILE_PREVIEW_OPTIONS = 'shopglut_file_preview_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_FILE_PREVIEW_OPTIONS, array( 'menu_slug' => 'shopglut_file_preview_options', 'show_bar_menu' => false ) );
$sg_f = static function ( $type, $id, $title, $default = '', $extra = array() ) {
	return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
};
$sg_section = static function ( $title, $fields ) use ( $SHOPGLUT_FILE_PREVIEW_OPTIONS ) {
	ShopGlut_Schema::createSection( $SHOPGLUT_FILE_PREVIEW_OPTIONS, array( 'title' => $title, 'fields' => $fields ) );
};
$sg_labels = static function ( $looks ) {
	return array_map( static function ( $look ) { return is_array( $look ) ? $look[0] : $look; }, $looks );
};

$sg_product = array(
	array( 'type' => 'notice', 'style' => 'info', 'content' => esc_html__( 'Add the files in the File Preview box when you edit a product. A product without files shows nothing.', 'shopglut' ) ),
	$sg_f( 'select', 'position', __( 'Show the files', 'shopglut' ), 'tab', array( 'desc' => __( 'Also: [shopglut_file_preview id="12" mode="inline"], where mode is inline, modal or button.', 'shopglut' ), 'options' => array( 'tab' => __( 'In a product tab', 'shopglut' ), 'summary' => __( 'Under add to cart', 'shopglut' ), 'before_tabs' => __( 'Above the tabs, full width', 'shopglut' ), 'after_tabs' => __( 'Under the tabs, full width', 'shopglut' ), 'gallery' => __( 'In one gallery with the product pictures', 'shopglut' ), 'shortcode' => __( 'Only where I put the shortcode', 'shopglut' ) ) ) ),
	$sg_f( 'text', 'tab_title', __( 'Tab title', 'shopglut' ), 'File Preview' ),
	$sg_f( 'number', 'tab_order', __( 'Tab place (10 = Description, 30 = Reviews)', 'shopglut' ), 25 ),
	$sg_f( 'text', 'heading', __( 'Heading over the file list (empty = none)', 'shopglut' ), 'Preview files' ),
	$sg_f( 'select', 'list_look', __( 'File list look', 'shopglut' ), 'classic', array( 'options' => $sg_labels( ShopGlut_File_Preview_View::list_looks() ) ) ),
	$sg_f( 'select', 'open_mode', __( 'Files open', 'shopglut' ), 'inline', array( 'desc' => __( '"Viewer first" and "Files on the left" always open in the page.', 'shopglut' ), 'options' => array( 'inline' => __( 'In the page', 'shopglut' ), 'modal' => __( 'In a popup', 'shopglut' ) ) ) ),
	$sg_f( 'select', 'gallery_look', __( 'Gallery look', 'shopglut' ), 'below', array( 'options' => ShopGlut_File_Preview_View::gallery_looks() ) ),
	$sg_f( 'select', 'gallery_first', __( 'First in the gallery', 'shopglut' ), 'images', array( 'options' => array( 'images' => __( 'Product pictures', 'shopglut' ), 'files' => __( 'Files', 'shopglut' ) ) ) ),
	$sg_f( 'switcher', 'icons', __( 'File type icons', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'sizes', __( 'File sizes', 'shopglut' ), 1 ),
);
$sg_layoutglut = ShopGlut_File_Preview_LayoutGlut::notice();
if ( $sg_layoutglut ) {
	array_unshift( $sg_product, array( 'type' => 'notice', 'style' => ShopGlut_Module_File_Preview::standalone() ? 'warning' : 'info', 'content' => $sg_layoutglut ) );
}
$sg_section( __( 'Product page', 'shopglut' ), $sg_product );

$sg_section( __( 'Product cards', 'shopglut' ), array(
	$sg_f( 'switcher', 'cards', __( 'Preview button on product cards', 'shopglut' ), 1, array( 'desc' => __( 'Opens the files in a popup.', 'shopglut' ) ) ),
	$sg_f( 'text', 'button_text', __( 'Button text', 'shopglut' ), 'Preview' ),
	$sg_f( 'select', 'button_look', __( 'Button look', 'shopglut' ), 'solid', array( 'options' => $sg_labels( ShopGlut_File_Preview_View::button_looks() ) ) ),
	$sg_f( 'select', 'card_position', __( 'Place on your theme\'s cards', 'shopglut' ), 'cart', array( 'desc' => __( 'Page designs have their own place.', 'shopglut' ), 'options' => array( 'cart' => __( 'After add to cart', 'shopglut' ), 'title' => __( 'Under the name', 'shopglut' ) ) ) ),
	$sg_f( 'switcher', 'on_shop', __( 'On the shop page', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'on_archive', __( 'On category, tag and brand pages', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'on_search', __( 'In product search results', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'on_home', __( 'On the home page', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'on_related', __( 'On related and other product cards', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'quick_view', __( 'In the Quick View popup', 'shopglut' ), 1 ),
) );

$sg_types = array();
foreach ( ShopGlut_File_Preview_Files::group_labels() as $sg_group => $sg_label ) {
	$sg_types[] = $sg_f( 'switcher', 'type_' . $sg_group, $sg_label, 1 );
}
$sg_section( __( 'File types', 'shopglut' ), $sg_types );

$sg_section( __( 'Viewer', 'shopglut' ), array(
	$sg_f( 'number', 'pdf_page_limit', __( 'Show only the first pages of a PDF (0 = all)', 'shopglut' ), 0, array( 'desc' => __( 'This limits what the viewer shows. The file itself still reaches the visitor\'s browser, so do not use your paid file as the preview.', 'shopglut' ) ) ),
	$sg_f( 'select', 'doc_service', __( 'Viewer for PowerPoint, DOC, ODT and RTF', 'shopglut' ), 'google', array( 'desc' => __( 'The service downloads the file from your site, so the site must be reachable from the internet. All other types are shown without an outside service.', 'shopglut' ), 'options' => array( 'google' => __( 'Google Docs viewer', 'shopglut' ), 'microsoft' => __( 'Microsoft Office viewer', 'shopglut' ) ) ) ),
	$sg_f( 'switcher', 'open_link', __( '"Open in new tab" link', 'shopglut' ), 1 ),
	$sg_f( 'number', 'load_timeout', __( 'Offer a reload after (seconds)', 'shopglut' ), 12 ),
	$sg_f( 'number', 'height', __( 'Viewer height (px)', 'shopglut' ), 640 ),
	$sg_f( 'number', 'popup_width', __( 'Popup width (px)', 'shopglut' ), 1000 ),
) );

$sg_section( __( 'Style', 'shopglut' ), array(
	$sg_f( 'color', 'accent', __( 'Accent color', 'shopglut' ), '', array( 'desc' => __( 'Empty: the color of your ShopGlut page design.', 'shopglut' ) ) ),
	$sg_f( 'color', 'button_text_color', __( 'Button text color', 'shopglut' ), '' ),
	$sg_f( 'number', 'radius', __( 'Rounded corners (px, empty = as the design)', 'shopglut' ), '' ),
	$sg_f( 'textarea', 'custom_css', __( 'Custom CSS', 'shopglut' ), '' ),
) );
