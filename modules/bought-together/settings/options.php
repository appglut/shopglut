<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_BOUGHT_TOGETHER_OPTIONS = 'shopglut_bought_together_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_BOUGHT_TOGETHER_OPTIONS, array( 'menu_slug' => 'shopglut_bought_together_options', 'show_bar_menu' => false ) );
$sg_fbt_s = static function ( $id, $type, $title, $default = '', $extra = array() ) {
	return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
};
ShopGlut_Schema::createSection( $SHOPGLUT_BOUGHT_TOGETHER_OPTIONS, array(
	'title'  => __( 'Products', 'shopglut' ),
	'fields' => array(
		$sg_fbt_s( 'source', 'select', __( 'Products to suggest', 'shopglut' ), 'orders', array( 'options' => array( 'orders' => __( 'Bought together in past orders (then upsells)', 'shopglut' ), 'upsells' => __( 'Upsells', 'shopglut' ), 'cross' => __( 'Cross-sells', 'shopglut' ), 'related' => __( 'Upsells and related products', 'shopglut' ), 'category' => __( 'Best sellers of the same category', 'shopglut' ) ), 'desc' => __( 'Products chosen on a product (tab "Single products" above) come first, then the rules below.', 'shopglut' ) ) ),
		$sg_fbt_s( 'rules', 'textarea', __( 'Rules, one per line: category:slug = product IDs (also tag: and brand:)', 'shopglut' ), '', array( 'desc' => __( 'Example: category:hoodies = 12, 15', 'shopglut' ) ) ),
		$sg_fbt_s( 'rules_all', 'switcher', __( 'Merge every matching rule (off: the first one wins)', 'shopglut' ), 0 ),
		$sg_fbt_s( 'count', 'number', __( 'How many products', 'shopglut' ), 2 ),
		$sg_fbt_s( 'min_items', 'number', __( 'Show the box only with at least this many suggestions', 'shopglut' ), 1 ),
		$sg_fbt_s( 'fallback_category', 'switcher', __( 'With no suggestion, use best sellers of the same category', 'shopglut' ), 0 ),
		$sg_fbt_s( 'exclude_ids', 'text', __( 'No box on these product IDs', 'shopglut' ) ),
		$sg_fbt_s( 'exclude_categories', 'text', __( 'No box on these categories (slugs)', 'shopglut' ) ),
		$sg_fbt_s( 'roles', 'text', __( 'Show only to these roles (e.g. customer, guest; empty = everyone)', 'shopglut' ) ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_BOUGHT_TOGETHER_OPTIONS, array(
	'title'  => __( 'Box', 'shopglut' ),
	'fields' => array(
		$sg_fbt_s( 'position', 'select', __( 'Place (standard product page)', 'shopglut' ), 'after_summary', array( 'options' => array( 'after_summary' => __( 'Under the summary', 'shopglut' ), 'before_form' => __( 'Above add to cart', 'shopglut' ), 'after_form' => __( 'Under add to cart', 'shopglut' ), 'after_tabs' => __( 'Under the tabs', 'shopglut' ), 'tab' => __( 'In its own product tab', 'shopglut' ), 'shortcode' => __( 'Only the shortcode', 'shopglut' ) ) ) ),
		$sg_fbt_s( 'layout', 'select', __( 'Layout', 'shopglut' ), 'list', array( 'options' => array( 'list' => __( 'List', 'shopglut' ), 'compact' => __( 'Compact list', 'shopglut' ), 'grid' => __( 'Cards', 'shopglut' ), 'carousel' => __( 'Sliding cards', 'shopglut' ) ) ) ),
		$sg_fbt_s( 'images_row', 'switcher', __( 'Row of pictures with + between them (list)', 'shopglut' ), 1 ),
		$sg_fbt_s( 'show_thumbnail', 'switcher', __( 'Pictures beside the products', 'shopglut' ), 1 ),
		$sg_fbt_s( 'list_thumbnail', 'switcher', __( 'Also beside the products when the picture row is shown', 'shopglut' ), 1 ),
		$sg_fbt_s( 'show_price', 'switcher', __( 'Price of each product', 'shopglut' ), 1 ),
		$sg_fbt_s( 'show_description', 'switcher', __( 'Short description', 'shopglut' ), 0 ),
		$sg_fbt_s( 'badge', 'switcher', __( 'Discount badge on pictures (price cuts per item)', 'shopglut' ), 0 ),
		$sg_fbt_s( 'checked', 'switcher', __( 'Ticked by default', 'shopglut' ), 1 ),
		$sg_fbt_s( 'quantity', 'switcher', __( 'Customers choose quantities', 'shopglut' ), 0 ),
		$sg_fbt_s( 'item_link', 'select', __( 'Clicking a product name', 'shopglut' ), 'same', array( 'options' => array( 'same' => __( 'Opens it', 'shopglut' ), 'new' => __( 'Opens it in a new tab', 'shopglut' ), 'quickview' => __( 'Opens Quick View (module must be on)', 'shopglut' ), 'none' => __( 'Does nothing', 'shopglut' ) ) ) ),
		$sg_fbt_s( 'after_add', 'select', __( 'After adding', 'shopglut' ), 'cart', array( 'options' => array( 'cart' => __( 'Go to the cart', 'shopglut' ), 'stay' => __( 'Stay on the page', 'shopglut' ) ) ) ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_BOUGHT_TOGETHER_OPTIONS, array(
	'title'  => __( 'Discount and cart', 'shopglut' ),
	'fields' => array(
		$sg_fbt_s( 'discount', 'number', __( 'Discount for buying the set (0 = none)', 'shopglut' ), 0 ),
		$sg_fbt_s( 'discount_type', 'select', __( 'Discount is', 'shopglut' ), 'percent', array( 'options' => array( 'percent' => __( 'A percentage', 'shopglut' ), 'fixed' => __( 'A fixed amount', 'shopglut' ) ) ) ),
		$sg_fbt_s( 'discount_min', 'number', __( 'Products needed for it, counting the page\'s own (0 = all of the box)', 'shopglut' ), 0 ),
		$sg_fbt_s( 'fee_label', 'text', __( 'Name of the discount line in the cart', 'shopglut' ), 'Bought together discount' ),
		$sg_fbt_s( 'show_with', 'switcher', __( 'Write "Bought together with …" under cart and order lines', 'shopglut' ), 0 ),
		$sg_fbt_s( 'with_label', 'text', __( 'That label', 'shopglut' ), '' ),
		$sg_fbt_s( 'remove_with_main', 'switcher', __( 'Removing the main product removes its set', 'shopglut' ), 0 ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_BOUGHT_TOGETHER_OPTIONS, array(
	'title'  => __( 'Texts and colours', 'shopglut' ),
	'fields' => array(
		$sg_fbt_s( 'title', 'text', __( 'Heading', 'shopglut' ), 'Frequently bought together' ),
		$sg_fbt_s( 'text_above', 'textarea', __( 'Text above the box', 'shopglut' ) ),
		$sg_fbt_s( 'text_below', 'textarea', __( 'Text under the box', 'shopglut' ) ),
		$sg_fbt_s( 'show_this_item', 'switcher', __( 'Mark the page\'s own product', 'shopglut' ), 1 ),
		$sg_fbt_s( 'this_item', 'text', __( 'Its mark (empty = This item:)', 'shopglut' ) ),
		$sg_fbt_s( 'discount_text', 'text', __( 'Offer text ({discount})', 'shopglut' ), 'Buy them all and save {discount}.' ),
		$sg_fbt_s( 'total_label', 'text', __( 'Total label (empty = Total:)', 'shopglut' ) ),
		$sg_fbt_s( 'save_text', 'text', __( 'Saving ({amount}; empty = You save {amount})', 'shopglut' ) ),
		$sg_fbt_s( 'button', 'text', __( 'Button text ({count} and {total} are filled in)', 'shopglut' ), 'Add selected to cart' ),
		$sg_fbt_s( 'color_heading', 'color', __( 'Heading colour', 'shopglut' ) ),
		$sg_fbt_s( 'color_price', 'color', __( 'Price colour', 'shopglut' ) ),
		$sg_fbt_s( 'color_button', 'color', __( 'Button colour', 'shopglut' ) ),
		$sg_fbt_s( 'color_badge', 'color', __( 'Badge colour', 'shopglut' ) ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_BOUGHT_TOGETHER_OPTIONS, array(
	'title'  => __( 'Pop-up', 'shopglut' ),
	'fields' => array(
		$sg_fbt_s( 'popup', 'switcher', __( 'Pop-up after add to cart with the products often bought with it', 'shopglut' ), 0 ),
		$sg_fbt_s( 'popup_title', 'text', __( 'Its heading ({product})', 'shopglut' ) ),
		$sg_fbt_s( 'popup_once', 'switcher', __( 'Only once per visit', 'shopglut' ), 0 ),
		$sg_fbt_s( 'popup_events', 'switcher', __( 'Send views and adds to Google Tag Manager (dataLayer)', 'shopglut' ), 0 ),
	),
) );
