<?php
/**
 * My Account for visitors who are not signed in: the ShopGlut forms.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_customer_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.
$shopglut_login = ShopGlut_Modules::instance()->get( 'login-register' );
echo '<div class="sglr-account-page">' . $shopglut_login->forms->html( array( 'form' => isset( $_GET['action'] ) && 'register' === $_GET['action'] ? 'register' : 'login' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Security.NonceVerification.Recommended -- escaped where it is made; only picks the first form.
do_action( 'woocommerce_after_customer_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.
