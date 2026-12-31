<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_AJAX_SEARCH_OPTIONS = 'shopglut_ajax_search_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_AJAX_SEARCH_OPTIONS, array( 'menu_slug' => 'shopglut_ajax_search_options', 'show_bar_menu' => false ) );

$sg_f = static function ( $type, $id, $title, $default = '', $extra = array() ) {
	return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
};
$sg_section = static function ( $title, $fields ) use ( $SHOPGLUT_AJAX_SEARCH_OPTIONS ) {
	ShopGlut_Schema::createSection( $SHOPGLUT_AJAX_SEARCH_OPTIONS, array( 'title' => $title, 'fields' => $fields ) );
};

$sg_section( __( 'Search box', 'shopglut' ), array(
	$sg_f( 'text', 'placeholder', __( 'Placeholder', 'shopglut' ), 'Search products…', array( 'desc' => __( 'Put the box anywhere with [shopglut_search], the "ShopGlut Product Search" block or widget.', 'shopglut' ) ) ),
	$sg_f( 'number', 'min_chars', __( 'Start after this many letters', 'shopglut' ), 2 ),
	$sg_f( 'select', 'layout', __( 'Layout', 'shopglut' ), 'bar', array( 'options' => array( 'bar' => __( 'Search bar', 'shopglut' ), 'icon' => __( 'Icon that opens the search', 'shopglut' ) ) ) ),
	$sg_f( 'switcher', 'show_button', __( 'Show the search button', 'shopglut' ), 1 ),
	$sg_f( 'text', 'button_text', __( 'Button text', 'shopglut' ), 'Search' ),
	$sg_f( 'switcher', 'clear_button', __( 'Show a clear button', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'loader', __( 'Show a loading spinner', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'mobile_overlay', __( 'Full screen on phones', 'shopglut' ), 1 ),
	$sg_f( 'number', 'breakpoint', __( 'Phone width (px)', 'shopglut' ), 768 ),
	$sg_f( 'switcher', 'category_select', __( 'Category chooser beside the box', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'replace_form', __( 'Use it for the theme product search form', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'theme_boxes', __( 'Live results in the theme\'s own search boxes and search icons', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'add_icon', __( 'Add a search icon to a header that has no search', 'shopglut' ), 1, array( 'desc' => __( 'Needs the theme search boxes and icons option above.', 'shopglut' ) ) ),
	$sg_f( 'text', 'menu_location', __( 'Add to menu locations (IDs, comma separated)', 'shopglut' ), '', array( 'desc' => sprintf( /* translators: %s: menu location names */ __( 'Locations of the active theme: %s. Works where the theme shows a WordPress menu there.', 'shopglut' ), get_registered_nav_menus() ? implode( ', ', array_keys( get_registered_nav_menus() ) ) : '–' ) ) ),
) );

$sg_section( __( 'What is searched', 'shopglut' ), array(
	$sg_f( 'switcher', 'in_title', __( 'Names', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'sku', __( 'SKUs (variations too)', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'in_excerpt', __( 'Short descriptions', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'content', __( 'Full descriptions', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'terms', __( 'Category, tag, brand and attribute names', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'in_id', __( 'Product IDs', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'in_author', __( 'Author names', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'in_comments', __( 'Approved comments and reviews', 'shopglut' ), 0 ),
	$sg_f( 'text', 'custom_fields', __( 'Custom fields (keys, comma separated)', 'shopglut' ), '', array( 'desc' => __( 'Their values become searchable by every visitor. Do not list private fields.', 'shopglut' ) ) ),
	$sg_f( 'switcher', 'in_posts', __( 'Also find posts', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'in_pages', __( 'Also find pages', 'shopglut' ), 0 ),
	$sg_f( 'text', 'custom_types', __( 'Also find these post types (comma separated)', 'shopglut' ), '' ),
) );

$sg_section( __( 'Matching', 'shopglut' ), array(
	$sg_f( 'select', 'logic', __( 'With several words', 'shopglut' ), 'and', array( 'options' => array( 'and' => __( 'All words must match', 'shopglut' ), 'or' => __( 'Any word may match', 'shopglut' ) ) ) ),
	$sg_f( 'switcher', 'exact', __( 'Whole words only', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'plurals', __( 'Match singular and plural (English)', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'spelling', __( 'Correct likely spelling mistakes when nothing is found', 'shopglut' ), 1 ),
	$sg_f( 'textarea', 'synonyms', __( 'Synonyms, one per line: typed word = word to search', 'shopglut' ), '' ),
	$sg_f( 'textarea', 'stop_words', __( 'Words to ignore (comma separated)', 'shopglut' ), '' ),
	$sg_f( 'select', 'orderby', __( 'Order of results', 'shopglut' ), 'relevance', array( 'options' => array( 'relevance' => __( 'Best match', 'shopglut' ), 'title' => __( 'Name', 'shopglut' ), 'newest' => __( 'Newest', 'shopglut' ), 'price_low' => __( 'Price, low first', 'shopglut' ), 'price_high' => __( 'Price, high first', 'shopglut' ), 'popular' => __( 'Best selling', 'shopglut' ) ) ) ),
	$sg_f( 'number', 'weight_title', __( 'Weight: name', 'shopglut' ), 100 ),
	$sg_f( 'number', 'weight_sku', __( 'Weight: SKU', 'shopglut' ), 80 ),
	$sg_f( 'number', 'weight_terms', __( 'Weight: categories and attributes', 'shopglut' ), 30 ),
	$sg_f( 'number', 'weight_excerpt', __( 'Weight: short description', 'shopglut' ), 15 ),
	$sg_f( 'number', 'weight_content', __( 'Weight: description', 'shopglut' ), 10 ),
	$sg_f( 'switcher', 'cache', __( 'Remember answers for 10 minutes', 'shopglut' ), 1 ),
) );

$sg_section( __( 'Results', 'shopglut' ), array(
	$sg_f( 'number', 'limit', __( 'Products shown', 'shopglut' ), 8 ),
	$sg_f( 'switcher', 'show_image', __( 'Pictures', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'show_price', __( 'Prices', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'show_sku', __( 'SKUs', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'show_desc', __( 'Short text', 'shopglut' ), 0 ),
	$sg_f( 'number', 'desc_words', __( 'Words in the short text', 'shopglut' ), 12 ),
	$sg_f( 'switcher', 'show_stock', __( 'Stock status', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'show_sale', __( 'Sale badge', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'show_featured', __( 'Featured badge', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'show_rating', __( 'Star rating', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'add_to_cart', __( 'Add to cart button', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'details', __( 'Details panel beside the results (wide screens)', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'categories', __( 'Matching categories', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'tags', __( 'Matching tags', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'brands', __( 'Matching brands', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'suggestions', __( 'Suggested searches', 'shopglut' ), 0 ),
	$sg_f( 'switcher', 'highlight', __( 'Highlight the typed words', 'shopglut' ), 1 ),
	$sg_f( 'switcher', 'recent', __( 'Show the visitor\'s recent searches (kept in their browser)', 'shopglut' ), 1 ),
	$sg_f( 'text', 'none_text', __( 'Text when nothing is found', 'shopglut' ), '' ),
	$sg_f( 'text', 'all_text', __( '"See all results" text', 'shopglut' ), '' ),
	$sg_f( 'switcher', 'results_page', __( 'Use the same matching on the search results page', 'shopglut' ), 1 ),
) );

$sg_section( __( 'Design', 'shopglut' ), array(
	$sg_f( 'select', 'box_style', __( 'Search box', 'shopglut' ), 'split', array( 'options' => array( 'split' => __( 'Button beside the box', 'shopglut' ), 'joined' => __( 'Button joined to the box', 'shopglut' ), 'inside' => __( 'Button inside the box', 'shopglut' ), 'line' => __( 'Only a line under the text', 'shopglut' ) ) ) ),
	$sg_f( 'select', 'results_style', __( 'Results', 'shopglut' ), 'list', array( 'options' => array( 'list' => __( 'List', 'shopglut' ), 'cards' => __( 'Cards in two columns', 'shopglut' ), 'compact' => __( 'Small rows', 'shopglut' ), 'large' => __( 'Large pictures', 'shopglut' ) ) ) ),
	$sg_f( 'select', 'preset', __( 'Style', 'shopglut' ), 'theme', array( 'options' => array( 'theme' => __( 'Follow the theme: corners and shadow of the active theme', 'shopglut' ), 'soft' => __( 'Soft: rounded corners, light shadow', 'shopglut' ), 'sharp' => __( 'Sharp: square corners, thin lines', 'shopglut' ), 'pill' => __( 'Pill: round search box, rounded results', 'shopglut' ), 'flat' => __( 'Flat: no shadow, no border radius', 'shopglut' ) ), 'desc' => __( 'Applies to the search box, the results and the popup, in the theme\'s own search boxes as well. The numbers below change the style\'s own values when filled in.', 'shopglut' ) ) ),
	$sg_f( 'number', 'radius', __( 'Corner roundness (px, empty = style default)', 'shopglut' ), '' ),
	$sg_f( 'select', 'shadow', __( 'Results shadow', 'shopglut' ), '', array( 'options' => array( '' => __( 'Style default', 'shopglut' ), 'none' => __( 'None', 'shopglut' ), 'soft' => __( 'Soft', 'shopglut' ), 'strong' => __( 'Strong', 'shopglut' ) ) ) ),
	$sg_f( 'number', 'font_size', __( 'Result text size (px)', 'shopglut' ), 14 ),
	$sg_f( 'number', 'image_size', __( 'Result picture size (px)', 'shopglut' ), 44 ),
	$sg_f( 'number', 'row_space', __( 'Space inside each result (px)', 'shopglut' ), 10 ),
	$sg_f( 'number', 'results_min', __( 'Results box minimum width (px)', 'shopglut' ), 340 ),
	$sg_f( 'number', 'results_height', __( 'Results box maximum height (px)', 'shopglut' ), 480 ),
	$sg_f( 'number', 'max_width', __( 'Search box width in px (0 = full)', 'shopglut' ), 0 ),
	$sg_f( 'color', 'color_bg', __( 'Results background', 'shopglut' ), '', array( 'desc' => __( 'Empty colours follow the active theme.', 'shopglut' ) ) ),
	$sg_f( 'color', 'color_text', __( 'Results text', 'shopglut' ), '' ),
	$sg_f( 'color', 'color_accent', __( 'Accent: prices, links, selected result bar', 'shopglut' ), '' ),
	$sg_f( 'color', 'color_hover', __( 'Selected result', 'shopglut' ), '' ),
	$sg_f( 'color', 'color_mark', __( 'Highlight', 'shopglut' ), '' ),
	$sg_f( 'color', 'color_border', __( 'Borders', 'shopglut' ), '' ),
	$sg_f( 'color', 'color_input', __( 'Box background', 'shopglut' ), '' ),
	$sg_f( 'color', 'color_button', __( 'Button', 'shopglut' ), '' ),
	$sg_f( 'color', 'color_button_text', __( 'Button text', 'shopglut' ), '' ),
	$sg_f( 'color', 'color_overlay', __( 'Popup backdrop', 'shopglut' ), '' ),
) );

$sg_section( __( 'Leave out, and reports', 'shopglut' ), array(
	$sg_f( 'switcher', 'hide_out', __( 'Leave out out-of-stock products', 'shopglut' ), 0 ),
	$sg_f( 'text', 'exclude_ids', __( 'Leave out these product or page IDs', 'shopglut' ), '' ),
	$sg_f( 'text', 'exclude_cats', __( 'Leave out these product category IDs', 'shopglut' ), '', array( 'desc' => __( 'Their subcategories are left out too.', 'shopglut' ) ) ),
	$sg_f( 'switcher', 'log', __( 'Count searches for the report (the Search report tab above)', 'shopglut' ), 0, array( 'desc' => __( 'Keeps the words and counts only; nothing about who searched.', 'shopglut' ) ) ),
	$sg_f( 'switcher', 'analytics', __( 'Send search events to Google Analytics, if the site already loads it', 'shopglut' ), 0 ),
) );
