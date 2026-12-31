<?php
/**
 * Demo of the Product Q&A templates: a page with the questions of a product, for the Preview button and beside the
 * Customize screen, where a real product page is shown too. Samples stand in where a product has no questions. They
 * exist on these demos only.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Qa_Preview class.
 */
class ShopGlut_Product_Qa_Preview {

	/** Address argument: the template to show. */
	const ARG = 'sg_qa_demo';

	/** IDs of the sample questions start here; no comment has such a number. */
	const SAMPLE_ID = 2000000000;

	/** @var ShopGlut_Module_Product_Qa */
	private $module;

	/** @var array|false|null Layout of this demo. False: not a demo. */
	private static $layout = null;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'template_redirect', array( $this, 'page' ), -10 );
		add_filter( 'shopglut_live_editor_pages', array( $this, 'live_pages' ), 10, 2 );
		add_filter( 'shopglut_live_editor_focus', array( $this, 'focus' ), 10, 2 );
		add_filter( 'get_comment_metadata', array( $this, 'sample_meta' ), 10, 3 );
		add_action( 'wp_footer', array( $this, 'open_tab' ), 99 );
	}

	/**
	 * The layout a shop manager is looking at: the one in the editor with its unsaved settings, or a template as it
	 * comes (ID 0). Null on every other page.
	 *
	 * @return array|null
	 */
	public static function layout() {
		if ( null === self::$layout ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read only, and only for shop managers.
			if ( empty( $_GET['sg_live'] ) && empty( $_GET[ self::ARG ] ) ) {
				self::$layout = false;
				return null;
			}
			if ( ! did_action( 'init' ) ) {
				// The user is not known yet.
				return null;
			}
			self::$layout = false;
			$live         = class_exists( 'ShopGlut_Design_Live' ) && ShopGlut_Design_Live::is_frame();
			$template     = isset( $_GET[ self::ARG ] ) && is_string( $_GET[ self::ARG ] ) ? shopglut_sanitize_template( sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) ) ) : '';
			if ( ( $live || $template ) && current_user_can( ShopGlut_Admin::cap( 'module:product-qa' ) ) ) {
				$row = $live ? ShopGlut_Layouts::get( absint( $_GET['shopglut_preview'] ) ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- is_frame() checked that it is set.
				$def = ShopGlut_Product_Qa_Templates::defs()[ ShopGlut_Product_Qa_Templates::number( array( 'template' => $template ) ) ] ?? null;
				if ( $row && 'product-qa' === $row['module'] ) {
					self::$layout = ShopGlut_Design_Live::with_draft( $row );
				} elseif ( $def && $def[4] ) {
					self::$layout = array( 'id' => 0, 'module' => 'product-qa', 'template' => $template, 'settings' => 'none' === ( $def[2]['faq_open'] ?? 'none' ) ? array( 'qa_list' => array( 'faq_open' => 'first' ) ) : array() );
				}
			}
			// phpcs:enable
		}
		return self::$layout ? self::$layout : null;
	}

	/** Address of a template's demo. */
	public static function url( $template, $args = array() ) {
		return add_query_arg( array( self::ARG => $template ) + $args, home_url( '/' ) );
	}

	/** Whether samples stand in for what a product has: always for a template as it comes, else when there is nothing. */
	public static function wants_samples( $found ) {
		$layout = self::layout();
		return $layout && ( ! $layout['id'] || ! $found );
	}

	/** Sample FAQs, as the list draws them. */
	public static function sample_faqs() {
		$shipping = array( 1 => __( 'Shipping', 'shopglut' ) );
		$care     = array( 2 => __( 'Care', 'shopglut' ) );
		return array(
			array( 'id' => 0, 'q' => __( 'How long does delivery take?', 'shopglut' ), 'a' => '<p>' . esc_html__( 'Orders leave our store within one working day and arrive two to four days later.', 'shopglut' ) . '</p>', 'cats' => $shipping ),
			array( 'id' => 0, 'q' => __( 'Can I return it if it does not fit?', 'shopglut' ), 'a' => '<p>' . esc_html__( 'Yes, within 30 days, unused and in its packaging.', 'shopglut' ) . '</p>', 'cats' => $shipping ),
			array( 'id' => 0, 'q' => __( 'How should I clean it?', 'shopglut' ), 'a' => '<p>' . esc_html__( 'Wipe it with a damp cloth and let it dry in the air.', 'shopglut' ) . '</p>', 'cats' => $care ),
		);
	}

	/** Sample customer questions with answers. */
	public static function sample_questions() {
		$make = static function ( $id, $text, $author, $parent = 0, $user = 0 ) {
			return new WP_Comment(
				(object) array(
					'comment_ID'       => (string) ( self::SAMPLE_ID + $id ),
					'comment_post_ID'  => '0',
					'comment_author'   => $author,
					'comment_date'     => current_time( 'mysql' ),
					'comment_date_gmt' => current_time( 'mysql', true ),
					'comment_content'  => $text,
					'comment_approved' => '1',
					'comment_type'     => $parent ? 'comment' : ShopGlut_Module_Product_Qa::TYPE,
					'comment_parent'   => (string) ( $parent ? self::SAMPLE_ID + $parent : 0 ),
					'user_id'          => (string) $user,
				)
			);
		};
		return array(
			array( 'q' => $make( 1, __( 'Does it come in other colors?', 'shopglut' ), 'Alex' ), 'a' => array( $make( 2, __( 'Yes, in black, white and green.', 'shopglut' ), get_bloginfo( 'name' ), 1, get_current_user_id() ) ) ),
			array( 'q' => $make( 3, __( 'Is it heavy to carry around?', 'shopglut' ), 'Sam' ), 'a' => array( $make( 4, __( 'Not at all, I take mine everywhere.', 'shopglut' ), 'Robin', 3 ) ) ),
			array( 'q' => $make( 5, __( 'Will the blue one be back in stock?', 'shopglut' ), 'Kim' ), 'a' => array() ),
		);
	}

	/** Votes and the buyer mark of the samples. */
	public function sample_meta( $value, $id, $key ) {
		if ( $id <= self::SAMPLE_ID ) {
			return $value;
		}
		$at = $id - self::SAMPLE_ID;
		if ( '_sg_helpful' === $key ) {
			return array( array( 1 => 4, 2 => 7, 3 => 2, 4 => 3, 5 => 1 )[ $at ] ?? 0 );
		}
		return array( ( '_sg_buyer' === $key && 4 === $at ) || ( '_sg_best' === $key && 2 === $at ) ? '1' : '' );
	}

	/** Pages of the live demo: products, those with questions first, and the questions alone. */
	public function live_pages( $pages, $layout ) {
		if ( 'product-qa' !== $layout['module'] ) {
			return $pages;
		}
		$args = array( 'shopglut_preview' => (int) $layout['id'], 'sg_live' => 1 );
		$out  = array();
		foreach ( get_comments( array( 'type' => ShopGlut_Module_Product_Qa::TYPE, 'parent' => 0, 'status' => 'approve', 'post_type' => 'product', 'post_status' => 'publish', 'number' => 100 ) ) as $question ) {
			$url = add_query_arg( $args, get_permalink( $question->comment_post_ID ) );
			if ( count( $out ) < 15 ) {
				/* translators: %s: product name. */
				$out[ $url ] = array( 'name' => sprintf( __( '%s (has questions)', 'shopglut' ), get_the_title( $question->comment_post_ID ) ), 'url' => $url );
			}
		}
		foreach ( ShopGlut_Design_Live::products( $layout ) as $page ) {
			$out += array( $page['url'] => $page );
		}
		$out[] = array( 'name' => __( 'Only the questions, with samples', 'shopglut' ), 'url' => self::url( $layout['template'], $args ) );
		return array_values( $out );
	}

	/** The part of the page the demo opens at. */
	public function focus( $selector, $layout ) {
		return 'product-qa' === $layout['module'] ? '.sg-qa' : $selector;
	}

	/** On the demo, open the tab with the questions. */
	public function open_tab() {
		if ( self::layout() && 'tab' === $this->module->setting( 'position', 'tab' ) ) {
			echo '<script>window.addEventListener("load",function(){var t=document.querySelector("#tab-title-sg_qa a,.sgd-tabs [data-key=sg_qa],.sgd-tabs>details#tab-sg_qa:not([open])>summary");if(t){t.click();}});</script>';
		}
	}

	/** The demo page. */
	public function page() {
		if ( empty( $_GET[ self::ARG ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
			return;
		}
		if ( ! self::layout() ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'shopglut' ), 403 );
		}
		nocache_headers();
		status_header( 200 );
		add_filter( 'show_admin_bar', '__return_false', 999 );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		$found = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'visibility' => 'catalog' ) );
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the module draws the questions of the product being shown; the page ends after this.
		$GLOBALS['product'] = $found ? $found[0] : new WC_Product_Simple();
		ob_start();
		$this->module->render();
		$html = ob_get_clean();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
<style>
body.sgqd{margin:0;padding:0}
.sgqd-page{box-sizing:border-box;max-width:920px;margin:0 auto;padding:36px 24px 60px}
.sgqd-page>h2{margin:0 0 20px}
.sgqd :where(.sg-qa-form,.sg-qa-reply) :where(button){padding:9px 18px;border:0;border-radius:6px;background:#1f2937;color:#fff;font:inherit;cursor:pointer}
</style>
</head>
<body <?php body_class( 'sgqd' ); ?>>
<div class="sgqd-page sg-qa-placed">
<h2><?php echo esc_html( (string) $this->module->setting( 'tab_title', __( 'Questions & Answers', 'shopglut' ) ) ); ?></h2>
		<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the module escapes its output. ?>
</div>
		<?php
		ShopGlut_Design_Live::guard();
		// Not wp_footer(): popups, carts and other extras of the shop do not belong here.
		wp_scripts()->do_items( array_values( array_filter( array( 'sg-qa', 'sg-qa-pro' ), 'wp_script_is' ) ) );
		?>
</body>
</html>
		<?php
		exit;
	}
}
