<?php
/**
 * Size chart setup wizard: ready chart, products, look.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Size_Chart_Wizard class.
 */
class ShopGlut_Size_Chart_Wizard {

	const PAGE = 'sgsc-wizard';

	/** @var ShopGlut_Module_Size_Chart */
	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_sgsc_wizard', array( $this, 'save' ) );
	}

	/** A page without a menu entry; the chart list links to it. */
	public function menu() {
		ShopGlut_Admin::add_page( 'size-chart', __( 'Size chart setup', 'shopglut' ), $this->cap(), self::PAGE, array( $this, 'page' ), 'setup' );
	}

	private function cap() {
		$type = get_post_type_object( ShopGlut_Module_Size_Chart::POST_TYPE );
		return $type ? $type->cap->publish_posts : 'manage_woocommerce';
	}

	public static function url() {
		return ShopGlut_Admin::tab_url( 'size-chart', 'setup' );
	}

	public function page() {
		$presets = require $this->module->dir . 'includes/presets.php';
		ShopGlut_Screen::open( __( 'Size chart setup', 'shopglut' ), __( 'A new size chart in three steps.', 'shopglut' ) );
		ShopGlut_Screen::card();
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="sgsc-wizard"><input type="hidden" name="action" value="sgsc_wizard">';
		wp_nonce_field( 'sgsc_wizard' );

		echo '<fieldset><h2>' . esc_html__( 'Step 1 of 3: Start from a ready chart', 'shopglut' ) . '</h2><p style="margin-top:14px"><select name="preset" aria-label="' . esc_attr__( 'Ready chart', 'shopglut' ) . '">';
		foreach ( $presets as $id => $preset ) {
			echo '<option value="' . esc_attr( $id ) . '">' . esc_html( $preset[0] ) . '</option>';
		}
		echo '</select></p><label class="sg-ui-field"><span>' . esc_html__( 'Chart name (empty: the ready chart\'s name)', 'shopglut' ) . '</span><input type="text" class="regular-text" name="title"></label>';
		echo '<p class="description">' . esc_html__( 'Replace the numbers with your supplier\'s figures before shoppers rely on them.', 'shopglut' ) . '</p></fieldset>';

		echo '<fieldset><h2>' . esc_html__( 'Step 2 of 3: Which products get it', 'shopglut' ) . '</h2>';
		ShopGlut_Product_Rules::fields( ShopGlut_Product_Rules::clean( array( 'mode' => 'all' ) ), 'sgsc', __( 'chart', 'shopglut' ) );
		echo '</fieldset>';

		echo '<fieldset><h2>' . esc_html__( 'Step 3 of 3: How shoppers see it', 'shopglut' ) . '</h2>';
		$looks = array(
			''       => __( 'As in the settings', 'shopglut' ),
			'popup'  => __( 'Popup', 'shopglut' ),
			'tab'    => __( 'Product tab', 'shopglut' ),
			'inline' => __( 'Table on the page', 'shopglut' ),
		);
		foreach ( $looks as $value => $label ) {
			echo '<p><label><input type="radio" name="sgsc[show_as]" value="' . esc_attr( $value ) . '"' . checked( $value, '', false ) . '> ' . esc_html( $label ) . '</label></p>';
		}
		echo '<p><label><input type="radio" name="status" value="draft" checked> ' . esc_html__( 'Save as a draft so I can check the numbers', 'shopglut' ) . '</label><br><label><input type="radio" name="status" value="publish"> ' . esc_html__( 'Publish now', 'shopglut' ) . '</label></p></fieldset>';

		echo '<div class="sg-ui-row" style="margin-top:20px"><button type="button" class="button" data-step="-1">' . esc_html__( 'Back', 'shopglut' ) . '</button> <button type="button" class="button button-primary" data-step="1">' . esc_html__( 'Next', 'shopglut' ) . '</button> <button type="submit" class="button button-primary">' . esc_html__( 'Create the chart', 'shopglut' ) . '</button></div></form>';
		ShopGlut_Screen::close();
		// Without scripts all steps show at once and the form still works.
		?>
		<script>
		( function () {
			var form = document.getElementById( 'sgsc-wizard' ), steps = form.querySelectorAll( 'fieldset' ), at = 0;
			function show() {
				steps.forEach( function ( s, i ) { s.style.display = i === at ? '' : 'none'; } );
				form.querySelector( '[data-step="-1"]' ).style.display = at ? '' : 'none';
				form.querySelector( '[data-step="1"]' ).style.display = at < steps.length - 1 ? '' : 'none';
				form.querySelector( '[type="submit"]' ).style.display = at === steps.length - 1 ? '' : 'none';
			}
			form.querySelectorAll( '[data-step]' ).forEach( function ( b ) {
				b.addEventListener( 'click', function () { at += Number( b.getAttribute( 'data-step' ) ); show(); } );
			} );
			show();
		}() );
		</script>
		<?php
	}

	public function save() {
		check_admin_referer( 'sgsc_wizard' );
		$presets = require $this->module->dir . 'includes/presets.php';
		$id      = isset( $_POST['preset'] ) ? sanitize_key( $_POST['preset'] ) : '';
		if ( ! current_user_can( $this->cap() ) || ! isset( $presets[ $id ] ) ) {
			wp_die( esc_html__( 'You cannot do this.', 'shopglut' ) );
		}
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$raw   = isset( $_POST['sgsc'] ) ? (array) wp_unslash( $_POST['sgsc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_data() sanitizes every value.
		$new   = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => ShopGlut_Module_Size_Chart::POST_TYPE,
					'post_status' => isset( $_POST['status'] ) && 'publish' === $_POST['status'] ? 'publish' : 'draft',
					'post_title'  => '' !== $title ? $title : $presets[ $id ][0],
				)
			)
		);
		if ( ! $new ) {
			wp_die( esc_html__( 'The chart could not be created.', 'shopglut' ) );
		}
		$data = array( 'unit' => $presets[ $id ][1], 'rows' => $presets[ $id ][2] ) + $raw;
		update_post_meta( $new, ShopGlut_Module_Size_Chart::META, wp_slash( ShopGlut_Module_Size_Chart::clean_data( $data ) ) );
		ShopGlut_Module_Size_Chart::flush_cache();
		wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . (int) $new ) );
		exit;
	}
}
