<?php
/**
 * Mini Cart Template
 *
 * @package ShopGlut
 */

if (!defined('ABSPATH')) {
    exit;
}

$cart_items = WC()->cart->get_cart();
$position = $settings['cart_position'];
$animation = $settings['animation_style'];
$classes = 'shopglut-mini-cart-sidebar position-' . $position . ' animation-' . $animation;
foreach (array('layout' => 'drawer', 'item-style' => 'cards', 'header-style' => 'filled') as $key => $usual) {
    $value = sanitize_html_class(ShopGlut_Side_Cart::o($key, $usual));
    $classes .= $value && $usual !== $value ? ' ' . str_replace('-style', '', $key) . '-' . $value : '';
}
// A normal (not AJAX) "add to cart" just happened on this page load.
$just_added = $settings['auto_open_on_add'] && did_action('woocommerce_add_to_cart') && !wp_doing_ajax();
?>

<!-- Mini Cart Overlay -->
<div class="shopglut-mini-cart-overlay"></div>

<!-- Mini Cart Sidebar -->
<div <?php echo ShopGlut_Kit::box('side-cart', $classes); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?><?php echo $just_added ? ' data-sg-open="1"' : ''; ?>>

    <!-- Cart Header -->
    <div class="shopglut-cart-header">
        <h3><?php echo esc_html(ShopGlut_Side_Cart::text('header-title', __('Shopping Cart', 'shopglut'))); ?> (<span class="shopglut-cart-count"><?php echo esc_html($this->get_cart_count($cart_items)); ?></span>)</h3>
        <button class="shopglut-cart-close" aria-label="<?php echo esc_attr__('Close cart', 'shopglut'); ?>">
            <?php echo ShopGlut_Side_Cart::icon('times'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </button>
    </div>

    <!-- Cart Items: the same markup as after every update -->
    <div class="shopglut-cart-items">
        <?php echo $this->get_cart_contents_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built. ?>
    </div>

    <!-- Cart Footer -->
    <div class="shopglut-cart-footer"<?php echo empty($cart_items) ? ' style="display:none"' : ''; ?>>
        <?php echo $this->get_cart_footer_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built. ?>
    </div>

</div>

<?php if ($settings['enable_cart_share']) : ?>
    <!-- Outside the footer, which is redrawn when the cart changes -->
    <div class="sg-sc-share" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Share Your Cart', 'shopglut'); ?>">
        <form class="sg-sc-share-box">
            <h3><?php esc_html_e('Share Your Cart', 'shopglut'); ?> <button type="button" class="sg-sc-share-close" aria-label="<?php esc_attr_e('Close', 'shopglut'); ?>">&times;</button></h3>
            <label><?php esc_html_e('Your Name*', 'shopglut'); ?><input type="text" name="sender_name" required></label>
            <label><?php esc_html_e('Your Email*', 'shopglut'); ?><input type="email" name="sender_email" required></label>
            <label><?php esc_html_e('Recipient Email*', 'shopglut'); ?><input type="email" name="recipient_email" required></label>
            <label><?php esc_html_e('Message', 'shopglut'); ?><textarea name="message" rows="3"></textarea></label>
            <p class="sg-sc-share-note" role="status"></p>
            <p class="sg-sc-share-actions">
                <button type="button" class="sg-sc-share-copy" data-done="<?php esc_attr_e('Link copied', 'shopglut'); ?>"><?php esc_html_e('Copy link', 'shopglut'); ?></button>
                <button type="submit" class="sg-sc-share-send"><?php esc_html_e('Send Email', 'shopglut'); ?></button>
            </p>
        </form>
    </div>
<?php endif; ?>
