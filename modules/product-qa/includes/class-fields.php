<?php
/**
 * The Customize screen of a Product Q&A template: place, look and list of this template, then the options all
 * templates share. Every field of the first part starts with the template's own value.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Qa_Fields class.
 */
class ShopGlut_Product_Qa_Fields {

	/** @var array Starting values of the fields. */
	private static $preset = array();

	/**
	 * Sections of the editor. The options of each are saved together, under the section's ID.
	 *
	 * @param array $layout Layout row.
	 * @return array
	 */
	public static function sections( $layout ) {
		$n            = ShopGlut_Product_Qa_Templates::number( $layout );
		self::$preset = ShopGlut_Product_Qa_Templates::preset( $layout ) + ShopGlut_Product_Qa_Templates::shared_defaults();
		$out          = array(
			self::group( 'qa_place', __( 'Place and title', 'shopglut' ), 'dashicons-location', self::place(), __( 'This section and the next three belong to this template. The last three are shared: they stay the same when you use another template.', 'shopglut' ) ),
			self::group( 'qa_look', __( 'Colors, sizes and icons', 'shopglut' ), 'dashicons-admin-appearance', self::look( $n ) ),
			self::group( 'qa_list', __( 'List and search', 'shopglut' ), 'dashicons-editor-ul', self::items() ),
			self::group( 'qa_css', __( 'Custom CSS', 'shopglut' ), 'dashicons-editor-code', array( self::field( 'textarea', 'custom_css', __( 'Extra CSS for questions and FAQs', 'shopglut' ) ) ) ),
			self::group( 'qa_ask', __( 'Asking and answering', 'shopglut' ), 'dashicons-format-chat', self::ask(), self::shared_note() ),
			self::group( 'qa_votes', __( 'Votes, labels and comments', 'shopglut' ), 'dashicons-thumbs-up', self::votes(), self::shared_note() ),
			self::group( 'qa_mail', __( 'Emails', 'shopglut' ), 'dashicons-email', self::mail(), self::shared_note() . ' ' . __( 'The demo does not show emails; send yourself a test from the FAQ studio.', 'shopglut' ) ),
		);
		/**
		 * Sections of the Customize screen of a Product Q&A template. ShopGlut Pro adds its options.
		 *
		 * @param array $sections Sections. The options of one are in the "fields" of its last field.
		 * @param array $preset   Starting values.
		 */
		return (array) apply_filters( 'shopglut_product_qa_design_sections', $out, self::$preset );
	}

	private static function shared_note() {
		return __( 'Shared by all templates.', 'shopglut' );
	}

	private static function group( $id, $title, $icon, $fields, $note = '' ) {
		$list = array( array( 'id' => $id, 'type' => 'fieldset', 'fields' => $fields ) );
		if ( $note ) {
			array_unshift( $list, array( 'type' => 'notice', 'style' => 'info', 'content' => esc_html( $note ) ) );
		}
		return array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'fields' => $list );
	}

	/** One field. */
	private static function field( $type, $id, $title, $default = '', $extra = array() ) {
		return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => self::$preset[ $id ] ?? $default ) + $extra;
	}

	private static function on( $id, $title, $default = 0, $extra = array() ) {
		return self::field( 'switcher', $id, $title, $default, $extra );
	}

	private static function select( $id, $title, $options, $default, $extra = array() ) {
		return self::field( 'select', $id, $title, $default, array( 'options' => $options ) + $extra );
	}

	private static function size( $id, $title, $hint = '', $max = 200 ) {
		return self::field( 'number', $id, $title, '', array( 'unit' => 'px', 'min' => 0, 'max' => $max, 'placeholder' => $hint ) );
	}

	private static function when( $id, $is, $value ) {
		return array( 'dependency' => array( $id, $is, $value ) );
	}

	private static function place() {
		return array(
			self::select(
				'position',
				__( 'Place on the product page', 'shopglut' ),
				array(
					'tab'           => __( 'Product tab', 'shopglut' ),
					'after_cart'    => __( 'After the add to cart button', 'shopglut' ),
					'after_meta'    => __( 'After the product meta', 'shopglut' ),
					'after_summary' => __( 'Below the summary', 'shopglut' ),
					'after_product' => __( 'At the end of the product', 'shopglut' ),
					'none'          => __( 'Only where I add the block or shortcode', 'shopglut' ),
				),
				'tab'
			),
			self::field( 'text', 'tab_title', __( 'Title', 'shopglut' ), __( 'Questions & Answers', 'shopglut' ) ),
			self::field( 'number', 'tab_priority', __( 'Tab order (lower comes first)', 'shopglut' ), 35, self::when( 'position', '==', 'tab' ) ),
			self::on( 'tab_count', __( 'Number of questions in the tab title', 'shopglut' ), 1, self::when( 'position', '==', 'tab' ) ),
			self::on( 'count_summary', __( 'Number of answered questions under the product name', 'shopglut' ) ),
		);
	}

	/** Look: only the settings the template uses, with its own sizes as hints. */
	private static function look( $n ) {
		$uses = static function ( $var ) use ( $n ) {
			return ShopGlut_Product_Qa_Templates::uses( $n, $var );
		};
		$own  = static function ( $var ) use ( $n ) {
			return ShopGlut_Product_Qa_Templates::own_size( $n, $var );
		};
		$out  = array(
			self::field( 'color', 'accent_color', __( 'Accent color', 'shopglut' ), '', array( 'desc' => __( 'Icon, open question and fills. Empty: the color of the template or theme.', 'shopglut' ) ) ),
			self::field( 'color', 'q_color', __( 'Question color', 'shopglut' ) ),
			self::field( 'color', 'a_color', __( 'Answer color', 'shopglut' ) ),
		);
		if ( $uses( 'bg' ) ) {
			$out[] = self::field( 'color', 'bg_color', __( 'Background', 'shopglut' ) );
		}
		if ( $uses( 'line' ) ) {
			$out[] = self::field( 'color', 'line_color', __( 'Line and border color', 'shopglut' ) );
		}
		$out[] = self::size( 'q_size', __( 'Question text size', 'shopglut' ), '', 60 );
		$out[] = self::size( 'a_size', __( 'Answer text size', 'shopglut' ), '', 60 );
		if ( $uses( 'r' ) ) {
			$out[] = self::size( 'radius', __( 'Corner radius', 'shopglut' ), $own( 'r' ) );
		}
		if ( $uses( 'gap' ) ) {
			$out[] = self::size( 'gap', __( 'Space between questions', 'shopglut' ), $own( 'gap' ) );
		}
		if ( $uses( 'pad' ) ) {
			$out[] = self::size( 'pad', __( 'Space around the text', 'shopglut' ), $own( 'pad' ) );
		}
		$out[] = self::size( 'width', __( 'Widest (0 or empty: full width)', 'shopglut' ), '', 3000 );
		$out[] = self::select( 'icon', __( 'Open and close icon', 'shopglut' ), (array) apply_filters( 'shopglut_qa_icons', ShopGlut_Product_Qa_View::icons() ), 'plus' );
		$out[] = self::select( 'icon_side', __( 'Icon side', 'shopglut' ), array( 'start' => __( 'Before the question', 'shopglut' ), 'end' => __( 'After the question', 'shopglut' ) ), 'end', self::when( 'icon', '!=', 'none' ) );
		$out[] = self::select(
			ShopGlut_Module_Designs::KEY,
			__( 'Box style on ShopGlut page designs', 'shopglut' ),
			array( '' => __( 'This template\'s look', 'shopglut' ) ) + ShopGlut_Module_Designs::designs( ShopGlut_Product_Qa_Templates::MODULE ),
			'',
			array( 'desc' => __( 'Each page design can choose another one in its editor.', 'shopglut' ) )
		);
		return $out;
	}

	private static function items() {
		return array(
			self::select( 'order', __( 'Order of customer questions', 'shopglut' ), array( 'newest' => __( 'Newest first', 'shopglut' ), 'unanswered_last' => __( 'Answered questions first', 'shopglut' ), 'votes' => __( 'Most voted first', 'shopglut' ), 'manual' => __( 'My own saved order', 'shopglut' ) ), 'newest' ),
			self::field( 'number', 'per_page', __( 'Questions shown before "Show more" (0 = all)', 'shopglut' ), 5, array( 'min' => 0 ) ),
			self::field( 'text', 'more_text', __( '"Show more" button text (empty: default)', 'shopglut' ), '', self::when( 'per_page', '!=', '0' ) ),
			self::field( 'text', 'awaiting_text', __( 'Text under unanswered questions (empty: none)', 'shopglut' ) ),
			self::on( 'search', __( 'Search box (with more than three entries)', 'shopglut' ), 1 ),
			self::on( 'cat_filter', __( 'FAQ category buttons', 'shopglut' ), 1 ),
			self::select( 'faq_open', __( 'FAQs open at first', 'shopglut' ), array( 'none' => __( 'None', 'shopglut' ), 'first' => __( 'The first', 'shopglut' ), 'all' => __( 'All', 'shopglut' ) ), 'none' ),
			self::on( 'expand_all', __( '"Open all / close all" button', 'shopglut' ) ),
			self::on( 'faq_priority', __( 'When FAQs are made for the product or its sub-category, hide the more general ones', 'shopglut' ) ),
		);
	}

	private static function ask() {
		$who = array(
			'anyone'     => __( 'Anyone', 'shopglut' ),
			'registered' => __( 'Signed-in users', 'shopglut' ),
			'nobody'     => __( 'Nobody', 'shopglut' ),
		);
		return array(
			self::select( 'ask_who', __( 'Who can ask', 'shopglut' ), $who, 'anyone' ),
			self::select( 'answer_who', __( 'Who can answer besides the store (answers are held for approval)', 'shopglut' ), $who, 'nobody' ),
			self::field( 'text', 'login_url', __( 'Sign-in page address (empty: My account)', 'shopglut' ) ),
			self::on( 'moderate', __( 'Hold new questions until approved', 'shopglut' ), 1, array( 'desc' => __( 'When off, the rules in Settings > Discussion still apply, so a first question can still be held.', 'shopglut' ) ) ),
			self::on( 'consent', __( 'Require a terms and privacy checkbox', 'shopglut' ) ),
			self::field( 'textarea', 'consent_text', __( 'Checkbox text (links allowed)', 'shopglut' ), '', self::when( 'consent', '==', '1' ) ),
		);
	}

	private static function votes() {
		return array(
			self::on( 'votes', __( '"Helpful" votes on answers', 'shopglut' ), 1 ),
			self::on( 'question_votes', __( '"I have this question too" votes on questions', 'shopglut' ), 1 ),
			self::on( 'question_down', __( '"Not useful" votes on questions', 'shopglut' ), 0, self::when( 'question_votes', '==', '1' ) ),
			self::on( 'faq_votes', __( '"Was this helpful?" under FAQs', 'shopglut' ) ),
			self::on( 'faq_comments', __( 'Comments under FAQs', 'shopglut' ) ),
			self::field( 'text', 'badge', __( 'Label of the store\'s answers', 'shopglut' ) ),
			self::on( 'verified_mark', __( 'Mark answers of customers who bought the product', 'shopglut' ), 1 ),
			self::field( 'text', 'verified_label', __( 'Label of a buyer\'s answer', 'shopglut' ), '', self::when( 'verified_mark', '==', '1' ) ),
		);
	}

	private static function mail() {
		return array(
			self::on( 'notify', __( 'Email the shop about new questions and answers', 'shopglut' ), 1 ),
			self::on( 'answer_email', __( 'Email the asker when an answer is published', 'shopglut' ), 1 ),
			self::on( 'update_email', __( 'Email the asker when a published answer is changed', 'shopglut' ) ),
			self::field( 'text', 'mail_subject', __( 'Subject', 'shopglut' ) ),
			self::field( 'textarea', 'mail_body', __( 'Message ({name} {product} {question} {answer} {link} {site})', 'shopglut' ) ),
			self::field( 'text', 'mail_bcc', __( 'Send a hidden copy of answer emails to', 'shopglut' ) ),
			self::field( 'color', 'mail_color', __( 'Email heading color', 'shopglut' ) ),
		);
	}
}
