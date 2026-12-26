<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
require_once dirname( __DIR__ ) . '/includes/class-view.php';
$SHOPGLUT_PRODUCT_QA_OPTIONS = 'shopglut_product_qa_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_PRODUCT_QA_OPTIONS, array( 'menu_slug' => 'shopglut_product_qa_options', 'show_bar_menu' => false ) );

$sg_f = static function ( $type, $id, $title, $default = '', $extra = array() ) {
	return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
};
$sg_section = static function ( $title, $fields ) use ( $SHOPGLUT_PRODUCT_QA_OPTIONS ) {
	ShopGlut_Schema::createSection( $SHOPGLUT_PRODUCT_QA_OPTIONS, array( 'title' => $title, 'fields' => $fields ) );
};
// Stores that had switched "guests can ask" off keep that choice.
$sg_ask = shopglut_get_module_setting( 'product-qa', 'guests', 1 ) ? 'anyone' : 'registered';
$sg_who = array(
	'anyone'     => __( 'Anyone', 'shopglut' ),
	'registered' => __( 'Signed-in users', 'shopglut' ),
	'nobody'     => __( 'Nobody', 'shopglut' ),
);

$sg_section(
	__( 'Questions', 'shopglut' ),
	array(
		$sg_f( 'select', 'ask_who', __( 'Who can ask', 'shopglut' ), $sg_ask, array( 'options' => $sg_who ) ),
		$sg_f( 'select', 'answer_who', __( 'Who can answer besides the store (answers are held for approval)', 'shopglut' ), 'nobody', array( 'options' => $sg_who ) ),
		$sg_f( 'switcher', 'moderate', __( 'Hold new questions until approved', 'shopglut' ), 1, array( 'desc' => __( 'When off, the rules in Settings > Discussion still apply, so a first question can still be held.', 'shopglut' ) ) ),
		$sg_f( 'text', 'login_url', __( 'Sign-in page address (empty: My account)', 'shopglut' ) ),
		$sg_f( 'text', 'badge', __( 'Label of the store\'s answers', 'shopglut' ), 'Store answer' ),
		$sg_f( 'switcher', 'verified_mark', __( 'Mark answers of customers who bought the product', 'shopglut' ), 1 ),
		$sg_f( 'text', 'verified_label', __( 'Label of a buyer\'s answer', 'shopglut' ), 'Verified buyer' ),
		$sg_f( 'switcher', 'votes', __( '"Helpful" votes on answers', 'shopglut' ), 1 ),
		$sg_f( 'switcher', 'question_votes', __( '"I have this question too" votes on questions', 'shopglut' ), 1 ),
		$sg_f( 'select', 'order', __( 'Order', 'shopglut' ), 'newest', array( 'options' => array( 'newest' => __( 'Newest first', 'shopglut' ), 'unanswered_last' => __( 'Answered questions first', 'shopglut' ), 'votes' => __( 'Most voted first', 'shopglut' ), 'manual' => __( 'My own order (drag under Single products)', 'shopglut' ) ) ) ),
		$sg_f( 'switcher', 'question_down', __( '"Not useful" votes on questions', 'shopglut' ), 0 ),
		$sg_f( 'text', 'awaiting_text', __( 'Text under unanswered questions (empty: none)', 'shopglut' ) ),
	)
);
$sg_section(
	__( 'Display', 'shopglut' ),
	array(
		$sg_f( 'select', 'position', __( 'Place on the product page', 'shopglut' ), 'tab', array( 'options' => array( 'tab' => __( 'Product tab', 'shopglut' ), 'after_cart' => __( 'After the add to cart button', 'shopglut' ), 'after_meta' => __( 'After the product meta', 'shopglut' ), 'after_summary' => __( 'Below the summary', 'shopglut' ), 'after_product' => __( 'At the end of the product', 'shopglut' ), 'none' => __( 'Only where I add the block or shortcode', 'shopglut' ) ) ) ),
		$sg_f( 'text', 'tab_title', __( 'Title', 'shopglut' ), 'Questions & Answers' ),
		$sg_f( 'number', 'tab_priority', __( 'Tab order (lower comes first)', 'shopglut' ), 35 ),
		$sg_f( 'switcher', 'tab_count', __( 'Number of questions in the tab title', 'shopglut' ), 1 ),
		$sg_f( 'switcher', 'count_summary', __( 'Number of answered questions under the product name', 'shopglut' ), 0 ),
		$sg_f( 'switcher', 'search', __( 'Search box (with more than three entries)', 'shopglut' ), 1 ),
		$sg_f( 'switcher', 'cat_filter', __( 'FAQ category buttons', 'shopglut' ), 1 ),
		$sg_f( 'number', 'per_page', __( 'Questions shown before "Show more" (0 = all)', 'shopglut' ), 5 ),
		$sg_f( 'text', 'more_text', __( '"Show more" button text (empty: default)', 'shopglut' ) ),
		$sg_f( 'switcher', 'faq_priority', __( 'When FAQs are made for the product or its sub-category, hide the more general ones', 'shopglut' ), 0 ),
		$sg_f( 'switcher', 'faq_comments', __( 'Comments under FAQs', 'shopglut' ), 0 ),
		$sg_f( 'select', 'faq_open', __( 'FAQs open at first', 'shopglut' ), 'none', array( 'options' => array( 'none' => __( 'None', 'shopglut' ), 'first' => __( 'The first', 'shopglut' ), 'all' => __( 'All', 'shopglut' ) ) ) ),
		$sg_f( 'switcher', 'expand_all', __( '"Open all / close all" button', 'shopglut' ), 0 ),
		$sg_f( 'switcher', 'faq_votes', __( '"Was this helpful?" under FAQs', 'shopglut' ), 0 ),
		$sg_f( 'select', 'layout', __( 'Style', 'shopglut' ), 'plain', array( 'options' => apply_filters( 'shopglut_qa_layouts', array( 'plain' => __( 'Lines', 'shopglut' ), 'boxed' => __( 'Boxed', 'shopglut' ), 'cards' => __( 'Cards', 'shopglut' ), 'minimal' => __( 'Minimal', 'shopglut' ), 'soft' => __( 'Soft', 'shopglut' ) ) ) ) ),
		$sg_f( 'select', 'icon', __( 'Open and close icon', 'shopglut' ), 'plus', array( 'options' => apply_filters( 'shopglut_qa_icons', ShopGlut_Product_Qa_View::icons() ) ) ),
		$sg_f( 'select', 'icon_side', __( 'Icon side', 'shopglut' ), 'end', array( 'options' => array( 'start' => __( 'Before the question', 'shopglut' ), 'end' => __( 'After the question', 'shopglut' ) ) ) ),
		$sg_f( 'color', 'q_color', __( 'Question colour', 'shopglut' ) ),
		$sg_f( 'color', 'a_color', __( 'Answer colour', 'shopglut' ) ),
		$sg_f( 'color', 'accent_color', __( 'Accent colour (icon, open item)', 'shopglut' ) ),
		$sg_f( 'number', 'q_size', __( 'Question font size in px (0 = theme)', 'shopglut' ), 0 ),
		$sg_f( 'number', 'a_size', __( 'Answer font size in px (0 = theme)', 'shopglut' ), 0 ),
		$sg_f( 'number', 'width', __( 'Widest in px (0 = full width)', 'shopglut' ), 0 ),
		$sg_f( 'textarea', 'custom_css', __( 'Custom CSS', 'shopglut' ) ),
		$sg_f( 'switcher', 'schema', __( 'FAQ data for search engines', 'shopglut' ), 1, array( 'desc' => __( 'One block per page. Pages that already use a Yoast SEO or Rank Math FAQ block are left alone.', 'shopglut' ) ) ),
	)
);
$sg_section(
	__( 'Spam and privacy', 'shopglut' ),
	array(
		$sg_f( 'number', 'rate_limit', __( 'Most questions and answers per visitor per hour (0 = no limit)', 'shopglut' ), 5 ),
		$sg_f( 'select', 'captcha', __( 'CAPTCHA', 'shopglut' ), 'none', array( 'options' => array( 'none' => __( 'None', 'shopglut' ), 'recaptcha' => 'Google reCAPTCHA v2', 'hcaptcha' => 'hCaptcha', 'turnstile' => 'Cloudflare Turnstile' ) ) ),
		$sg_f( 'text', 'captcha_site', __( 'CAPTCHA site key', 'shopglut' ) ),
		$sg_f( 'text', 'captcha_secret', __( 'CAPTCHA secret key', 'shopglut' ) ),
		$sg_f( 'switcher', 'consent', __( 'Require a terms and privacy checkbox', 'shopglut' ), 0 ),
		$sg_f( 'textarea', 'consent_text', __( 'Checkbox text (links allowed)', 'shopglut' ), 'I have read and agree to the Terms and Conditions and Privacy Policy.' ),
	)
);
$sg_section(
	__( 'Email', 'shopglut' ),
	array(
		$sg_f( 'switcher', 'notify', __( 'Email the shop about new questions and answers', 'shopglut' ), 1 ),
		$sg_f( 'switcher', 'answer_email', __( 'Email the asker when an answer is published', 'shopglut' ), 1 ),
		$sg_f( 'switcher', 'update_email', __( 'Email the asker when a published answer is changed', 'shopglut' ), 0 ),
		$sg_f( 'text', 'mail_subject', __( 'Subject', 'shopglut' ), 'Your question about {product} was answered' ),
		$sg_f( 'textarea', 'mail_body', __( 'Message ({name} {product} {question} {answer} {link} {site})', 'shopglut' ), "Hello {name},\n\nYou asked about {product}:\n{question}\n\nAnswer:\n{answer}\n\n{link}" ),
		$sg_f( 'text', 'mail_bcc', __( 'Send a hidden copy of answer emails to', 'shopglut' ) ),
		$sg_f( 'color', 'mail_color', __( 'Email heading colour', 'shopglut' ), '#2271b1' ),
		$sg_f( 'textarea', 'help', __( 'Help', 'shopglut' ), '', array( 'desc' => __( 'Answer a question in the Questions tab above or under "Single products". Your own FAQs are in the FAQs tab; import, export and starter FAQs in the Q&A tools tab.', 'shopglut' ) ) ),
	)
);
$sg_section(
	__( 'AI', 'shopglut' ),
	array(
		$sg_f( 'text', 'openai_key', __( 'OpenAI API key (only if no AI is connected in Settings > Connectors)', 'shopglut' ), '', array( 'attributes' => array( 'type' => 'password', 'autocomplete' => 'off' ) ) ),
		$sg_f( 'text', 'openai_model', __( 'OpenAI model', 'shopglut' ), 'gpt-4o-mini' ),
	)
);
