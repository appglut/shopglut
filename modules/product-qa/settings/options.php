<?php
/**
 * Settings of Product Q&A: the way to the questions and FAQs, and what belongs to the store and is no matter of
 * display (spam protection, AI key). Everything else is in the Customize screen of a template
 * (includes/class-fields.php).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
$shopglut_qa_options = 'shopglut_product_qa_options';
ShopGlut_Schema::createOptions( $shopglut_qa_options, array( 'menu_slug' => $shopglut_qa_options, 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection(
	$shopglut_qa_options,
	array(
		'title'  => __( 'General', 'shopglut' ),
		'fields' => array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => sprintf(
					/* translators: %s: link to the Templates tab. */
					__( 'To change the place, the look, who can ask, votes or emails, open %s and click Customize on a template.', 'shopglut' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=shopglut-product-qa&tab=templates' ) ) . '">' . esc_html__( 'Templates', 'shopglut' ) . '</a>'
				),
			),
			array(
				'type'     => 'callback',
				'function' => array( 'ShopGlut_Product_Qa_Admin', 'panel' ),
			),
			array(
				'id'      => 'schema',
				'type'    => 'switcher',
				'title'   => __( 'FAQ data for search engines', 'shopglut' ),
				'desc'    => __( 'One block per page. Pages that already use a Yoast SEO or Rank Math FAQ block are left alone.', 'shopglut' ),
				'default' => 1,
			),
		),
	)
);
ShopGlut_Schema::createSection(
	$shopglut_qa_options,
	array(
		'title'  => __( 'Spam protection', 'shopglut' ),
		'fields' => array(
			array( 'id' => 'rate_limit', 'type' => 'number', 'title' => __( 'Most questions and answers per visitor per hour (0 = no limit)', 'shopglut' ), 'default' => 5 ),
			array( 'id' => 'captcha', 'type' => 'select', 'title' => __( 'CAPTCHA', 'shopglut' ), 'default' => 'none', 'options' => array( 'none' => __( 'None', 'shopglut' ), 'recaptcha' => 'Google reCAPTCHA v2', 'hcaptcha' => 'hCaptcha', 'turnstile' => 'Cloudflare Turnstile' ) ),
			array( 'id' => 'captcha_site', 'type' => 'text', 'title' => __( 'CAPTCHA site key', 'shopglut' ), 'default' => '', 'dependency' => array( 'captcha', '!=', 'none' ) ),
			array( 'id' => 'captcha_secret', 'type' => 'text', 'title' => __( 'CAPTCHA secret key', 'shopglut' ), 'default' => '', 'dependency' => array( 'captcha', '!=', 'none' ) ),
		),
	)
);
ShopGlut_Schema::createSection(
	$shopglut_qa_options,
	array(
		'title'  => __( 'AI', 'shopglut' ),
		'fields' => array(
			array( 'id' => 'openai_key', 'type' => 'text', 'title' => __( 'OpenAI API key (only if no AI is connected in Settings > Connectors)', 'shopglut' ), 'default' => '', 'attributes' => array( 'type' => 'password', 'autocomplete' => 'off' ) ),
			array( 'id' => 'openai_model', 'type' => 'text', 'title' => __( 'OpenAI model', 'shopglut' ), 'default' => 'gpt-4o-mini' ),
		),
	)
);
