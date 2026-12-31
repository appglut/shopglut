<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_REVIEW_SUMMARY_OPTIONS = 'shopglut_review_summary_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_REVIEW_SUMMARY_OPTIONS, array( 'menu_slug' => 'shopglut_review_summary_options', 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection( $SHOPGLUT_REVIEW_SUMMARY_OPTIONS, array(
	'title'  => __( 'Settings', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'minimum', 'type' => 'number', 'title' => __( 'Reviews needed (at least 2)', 'shopglut' ), 'default' => 3 ),
		array( 'id' => 'heading', 'type' => 'text', 'title' => __( 'Box heading (optional)', 'shopglut' ) ),
		array( 'id' => 'position', 'type' => 'select', 'title' => __( 'Where it shows', 'shopglut' ), 'default' => 'reviews', 'options' => array( 'reviews' => __( 'Above the reviews', 'shopglut' ), 'summary' => __( 'In the product summary', 'shopglut' ), 'buy' => __( 'Right under the add to cart button', 'shopglut' ), 'shortcode' => __( 'Only where I place the shortcode', 'shopglut' ) ), 'desc' => __( 'ShopGlut page designs show it in their reviews tab.', 'shopglut' ) ),
		array( 'id' => 'layout', 'type' => 'select', 'title' => __( 'Layout', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'One under the other', 'shopglut' ), 'columns' => __( 'Rating bars beside the text', 'shopglut' ), 'number' => __( 'Big number first', 'shopglut' ), 'quote' => __( 'Centered quote', 'shopglut' ), 'strip' => __( 'Points in one row', 'shopglut' ), 'cards' => __( 'Points as cards', 'shopglut' ) ) ),
		array( 'id' => 'topics', 'type' => 'switcher', 'title' => __( 'Show topics the reviews talk about', 'shopglut' ), 'default' => 0, 'desc' => __( 'Applies to summaries written from now on.', 'shopglut' ) ),
		array( 'id' => 'takeaways', 'type' => 'switcher', 'title' => __( 'Takeaways: liked, mixed and not liked points', 'shopglut' ), 'default' => 1, 'desc' => __( 'Applies to summaries written from now on.', 'shopglut' ) ),
		array( 'id' => 'update', 'type' => 'select', 'title' => __( 'Write again after reviews change', 'shopglut' ), 'default' => 'review', 'options' => array( 'review' => __( 'Straight away', 'shopglut' ), 'daily' => __( 'Once a day', 'shopglut' ), 'weekly' => __( 'Once a week', 'shopglut' ) ) ),
		array( 'id' => 'language', 'type' => 'select', 'title' => __( 'Language of the summary', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'As the reviews or the product', 'shopglut' ) ) + array_combine( array_merge( array( 'en_US' ), get_available_languages() ), array_merge( array( 'en_US' ), get_available_languages() ) ) ),
		array( 'id' => 'disclaimer', 'type' => 'textarea', 'title' => __( 'Your note about the summary (optional)', 'shopglut' ), 'desc' => __( 'For example: "Written by AI from customer reviews, it may contain mistakes." Opens under the summary.', 'shopglut' ) ),
		array( 'id' => 'combine', 'type' => 'switcher', 'title' => __( 'Count the reviews of all language versions together (WPML, Polylang)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'low', 'type' => 'switcher', 'title' => __( 'Show the Low ratings tab: products with a low rating', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'low_rating', 'type' => 'number', 'title' => __( 'Low means an average of this or less', 'shopglut' ), 'default' => 2.5 ),
		array( 'id' => 'bars', 'type' => 'switcher', 'title' => __( 'Show rating bars (5 to 1 stars)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'facts', 'type' => 'switcher', 'title' => __( 'Show the share of 4 and 5 star ratings', 'shopglut' ), 'default' => 1, 'desc' => __( 'The written summary needs an AI provider in Settings > Connectors; it sends review texts (not names or emails) to that provider.', 'shopglut' ) ),
		array( 'id' => 'share', 'type' => 'switcher', 'title' => __( 'Share links in the summary box', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'translate', 'type' => 'switcher', 'title' => __( 'A "Translate" button under each review', 'shopglut' ), 'default' => 0, 'desc' => __( 'Uses your AI provider, which may charge. Each review is translated once per installed language.', 'shopglut' ) ),
		array( 'id' => 'moderate', 'type' => 'switcher', 'title' => __( 'Let AI hold suspicious new reviews', 'shopglut' ), 'default' => 0, 'desc' => __( 'Sends the review text to your AI provider. A held review waits for you; nothing is deleted.', 'shopglut' ) ),
		array( 'id' => 'feeds', 'type' => 'switcher', 'title' => __( 'Google Shopping feeds', 'shopglut' ), 'default' => 0, 'desc' => sprintf( /* translators: 1: product feed URL, 2: review feed URL. */ __( 'Products: %1$s Reviews (with reviewer names): %2$s', 'shopglut' ), home_url( '/?sg_feed=products' ), home_url( '/?sg_feed=reviews' ) ) ),
	),
) );
