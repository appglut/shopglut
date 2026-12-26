<?php
/**
 * Checkout: the login link for returning customers.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() ) {
	return;
}
$shopglut_login = ShopGlut_Modules::instance()->get( 'login-register' );
$shopglut_popup = 'off' !== $shopglut_login->opt( 'popup', 'popup' );
?>
<div class="woocommerce-form-login-toggle">
	<div class="woocommerce-info">
		<?php esc_html_e( 'Returning customer?', 'shopglut' ); ?>
		<a href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( wc_get_checkout_url() ), wc_get_page_permalink( 'myaccount' ) ) ); ?>" <?php echo $shopglut_popup ? 'data-sglr-open="login"' : ''; ?>><?php esc_html_e( 'Log in and keep your cart', 'shopglut' ); ?></a>
	</div>
</div>
