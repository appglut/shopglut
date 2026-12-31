<?php
/**
 * Side Cart front end (ported from SiderCart Glut).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;


class ShopGlut_Side_Cart {

    /**
     * Module folder URL (set by the module).
     *
     * @var string
     */
    public static $url = '';

    /**
     * Saved options of the Side Cart module (flat array, same keys as the old SiderCart Glut options).
     *
     * @return array
     */
    public static function options() {
        $values = appglut_get_option(ShopGlut_Panels::module_option('side-cart'));
        // A product page design can change some of these on its own page.
        return apply_filters('shopglut_module_options', is_array($values) ? $values : array(), 'side-cart');
    }

    /**
     * Inline SVG icon (replaces the Font Awesome icons of the old plugin).
     *
     * @param string $name  Icon name.
     * @param string $class Extra classes.
     * @return string
     */
    public static function icon($name, $class = '') {
        return shopglut_icon($name, $class);
    }

    private $option_group = 'shopglut_sc_settings';

    public function __construct() {
        add_action('wp_ajax_shopglut_sc_send_cart_email', array($this, 'ajax_send_cart_email'));
        add_action('wp_ajax_nopriv_shopglut_sc_send_cart_email', array($this, 'ajax_send_cart_email'));

        // Register shortcodes
        foreach (array('shopglut_side_cart', 'sidercart_glut_mini_cart') as $tag) {
            add_shortcode($tag, array($this, 'render_mini_cart_shortcode'));
        }
        foreach (array('shopglut_cart_share', 'sidercart_glut_cart_share') as $tag) {
            add_shortcode($tag, array($this, 'render_cart_share_shortcode'));
        }
        foreach (array('shopglut_side_cart_basket', 'sidercart_glut_basket') as $tag) {
            add_shortcode($tag, array($this, 'render_basket_shortcode'));
        }
        foreach (array('shopglut_side_cart_button', 'sidercart_glut_icon') as $tag) {
            add_shortcode($tag, array($this, 'render_cart_icon_shortcode'));
        }

        // Initialize mini cart functionality if enabled
        $this->maybe_initialize_mini_cart();

        // Handle cart share restoration
        add_action('template_redirect', array($this, 'maybe_restore_shared_cart'));
    }

    private function getSettings() {
        // Get settings from framework
        $options = self::options();

        if (!$options) {
            $options = array();
        }

        // Helper function to safely get setting value
        $get_setting = function($key, $default = '') use ($options) {
            return isset($options[$key]) ? (is_array($options[$key]) ? $default : $options[$key]) : $default;
        };

        // Helper function to safely get numeric setting
        $get_numeric_setting = function($key, $default = 0) use ($options) {
            $value = isset($options[$key]) ? $options[$key] : $default;
            return is_numeric($value) ? (int)$value : $default;
        };

        // Helper function to safely get boolean setting
        $get_boolean_setting = function($key, $default = 0) use ($options) {
            $value = isset($options[$key]) ? $options[$key] : $default;
            return (bool)$value;
        };

        // Return settings with keys converted from framework format
        return array(
            // General Settings
            'enable_mini_cart' => $get_boolean_setting('enable-mini-cart', 1),
            'show_in_menu' => $get_boolean_setting('show-in-menu', 1),
            'show_floating_cart' => $get_boolean_setting('show-floating-cart', 1),
            'auto_open_on_add' => $get_boolean_setting('auto-open-on-add', 1),
            'show_product_images' => $get_boolean_setting('show-product-images', 1),
            'enable_quantity_controls' => $get_boolean_setting('enable-quantity-controls', 1),
            'show_shipping_calculator' => $get_boolean_setting('show-shipping-calculator', 0),
            'enable_cart_share' => $get_boolean_setting('enable-cart-share', 1),
            'show_continue_shopping' => $get_boolean_setting('show-continue-shopping', 1),
            'enable_undo_removal' => $get_boolean_setting('enable-undo-removal', 1),
            'show_empty_cart_button' => $get_boolean_setting('show-empty-cart-button', 1),
            'basket_count_type' => $get_setting('basket-count-type', 'items'),
            'max_quantity_message' => $get_setting('max-quantity-message', __('Maximum quantity reached for this product.', 'shopglut')),
            'cart_icon_style' => $get_setting('cart-icon-style', 'cart'),
            'cart_position' => $get_setting('cart-position', 'right'),
            'animation_style' => $get_setting('animation-style', 'slide'),
            'cart_width' => $get_numeric_setting('cart-width', 400),
            'auto_close_time' => $get_numeric_setting('auto-close-time', 5),

            // Navigation & Triggers Settings
            'skip_cart_page' => $get_boolean_setting('skip-cart-page', 0),
            'trigger_mouse_over' => $get_boolean_setting('trigger-mouse-over', 0),
            'mouse_over_delay' => $get_numeric_setting('mouse-over-delay', 300),
            'custom_trigger_class' => $get_setting('custom-trigger-class', ''),
            'open_header_cart' => $get_boolean_setting('open-header-cart', 1),
            'auto_open_toggle' => $get_boolean_setting('auto-open-toggle', 0),
            'hide_toggle_empty' => $get_boolean_setting('hide-toggle-empty', 0),

            // Coupon System Settings
            'enable_coupons' => $get_boolean_setting('enable-coupons', 1),
            'coupon_collapsible' => $get_boolean_setting('coupon-collapsible', 1),
            'coupon_default_expanded' => $get_boolean_setting('coupon-default-expanded', 0),
            'coupon_success_message' => $get_setting('coupon-success-message', __('Coupon applied successfully!', 'shopglut')),
            'coupon_error_message' => $get_setting('coupon-error-message', __('Invalid coupon code.', 'shopglut')),

            // Cart Totals & Order Summary Settings
            'show_discount_amount' => $get_boolean_setting('show-discount-amount', 1),
            'show_savings_amount' => $get_boolean_setting('show-savings-amount', 1),
            'savings_label_text' => $get_setting('savings-label-text', __('You Save:', 'shopglut')),
            'show_order_summary' => $get_boolean_setting('show-order-summary', 0),
            'cart_footer_action' => $get_setting('cart-footer-action', 'close'),
            'display_total_option' => $get_setting('display-total-option', 'subtotal'),

            // Empty Cart & Notifications Settings
            'show_shop_now_button' => $get_boolean_setting('show-shop-now-button', 1),
            'shop_now_button_text' => $get_setting('shop-now-button-text', __('Shop Now', 'shopglut')),
            'show_return_to_shop_button' => $get_boolean_setting('show-return-to-shop-button', 0),
            'return_to_shop_button_text' => $get_setting('return-to-shop-button-text', __('Return to Shop', 'shopglut')),
            'empty_cart_message' => $get_setting('empty-cart-message', __('Your cart is currently empty.', 'shopglut')),
            'enable_toast_notifications' => $get_boolean_setting('enable-toast-notifications', 1),
            'notification_position' => $get_setting('notification-position', 'top-right'),

            // Product Display Settings
            'product_thumbnail_size' => $get_numeric_setting('product-thumbnail-size', 60),
            'product_thumbnail_shape' => $get_setting('product-thumbnail-shape', 'rounded'),
            'product_title_max_length' => $get_numeric_setting('product-title-max-length', 0),

            // Appearance Settings - Colors
            'primary_color' => $get_setting('primary-color', '#2271b1'),
            'background_color' => $get_setting('background-color', '#ffffff'),
            'text_color' => $get_setting('text-color', '#333333'),
            'border_color' => $get_setting('border-color', '#e0e0e0'),
            'button_hover_color' => $get_setting('button-hover-color', '#135e96'),

            // Appearance Settings - Floating Icon
            'floating_icon_size' => $get_numeric_setting('floating-icon-size', 24),
            'floating_icon_bg_color' => $get_setting('floating-icon-bg-color', '#2271b1'),
            'floating_icon_color' => $get_setting('floating-icon-color', '#ffffff'),
            'floating_icon_badge_color' => $get_setting('floating-icon-badge-color', '#ff4444'),
            'floating_icon_badge_text_color' => $get_setting('floating-icon-badge-text-color', '#ffffff'),
            'floating_icon_position_bottom' => $get_numeric_setting('floating-icon-position-bottom', 30),
            'floating_icon_position_side' => $get_numeric_setting('floating-icon-position-side', 30),

            // Appearance Settings - Cart Sidebar
            'sidebar_header_bg' => $get_setting('sidebar-header-bg', '#2271b1'),
            'sidebar_header_text' => $get_setting('sidebar-header-text', '#ffffff'),
            'cart_item_border' => $get_setting('cart-item-border', '#e0e0e0'),
            'cart_item_hover_bg' => $get_setting('cart-item-hover-bg', '#f9f9f9'),
            'remove_button_color' => $get_setting('remove-button-color', '#ff4444'),
            'checkout_button_bg' => $get_setting('checkout-button-bg', '#2271b1'),
            'checkout_button_text' => $get_setting('checkout-button-text', '#ffffff'),

            // Custom CSS
            'custom_css' => $get_setting('custom-css', '')
        );
    }

    private function maybe_initialize_mini_cart() {
        $settings = $this->getSettings();
        if ($settings['enable_mini_cart']) {
            // Skip cart page redirect
            if ($settings['skip_cart_page']) {
                add_action('template_redirect', array($this, 'skip_cart_page_redirect'), 20);
            }

            // Initialize mini cart functionality
            add_action('wp_enqueue_scripts', array($this, 'enqueue_mini_cart_assets'));
            add_action('wp_footer', array($this, 'render_mini_cart_html'));

            if ($settings['show_in_menu']) {
                add_filter('wp_nav_menu_items', array($this, 'add_cart_to_menu'), 10, 2);
            }

            // AJAX handlers for cart functionality
            add_action('wp_ajax_shopglut_sc_update_mini_cart', array($this, 'ajax_update_mini_cart'));
            add_action('wp_ajax_nopriv_shopglut_sc_update_mini_cart', array($this, 'ajax_update_mini_cart'));

            add_action('wp_ajax_shopglut_sc_add_to_cart', array($this, 'ajax_add_to_cart'));
            add_action('wp_ajax_nopriv_shopglut_sc_add_to_cart', array($this, 'ajax_add_to_cart'));

            add_action('wp_ajax_shopglut_sc_minicart_remove_item', array($this, 'ajax_remove_cart_item'));
            add_action('wp_ajax_nopriv_shopglut_sc_minicart_remove_item', array($this, 'ajax_remove_cart_item'));

            add_action('wp_ajax_shopglut_sc_minicart_update_quantity', array($this, 'ajax_update_cart_quantity'));
            add_action('wp_ajax_nopriv_shopglut_sc_minicart_update_quantity', array($this, 'ajax_update_cart_quantity'));

            add_action('wp_ajax_shopglut_sc_generate_share_url', array($this, 'ajax_generate_share_url'));
            add_action('wp_ajax_nopriv_shopglut_sc_generate_share_url', array($this, 'ajax_generate_share_url'));

            add_action('wp_ajax_shopglut_sc_get_mini_cart', array($this, 'ajax_get_mini_cart'));
            add_action('wp_ajax_nopriv_shopglut_sc_get_mini_cart', array($this, 'ajax_get_mini_cart'));

            // Add dynamic nonce generation endpoint
            add_action('wp_ajax_shopglut_sc_get_nonce', array($this, 'ajax_get_nonce'));
            add_action('wp_ajax_nopriv_shopglut_sc_get_nonce', array($this, 'ajax_get_nonce'));

            add_action('wp_ajax_shopglut_sc_undo_remove_item', array($this, 'ajax_undo_remove_item'));
            add_action('wp_ajax_nopriv_shopglut_sc_undo_remove_item', array($this, 'ajax_undo_remove_item'));

            add_action('wp_ajax_shopglut_sc_empty_cart', array($this, 'ajax_empty_cart'));
            add_action('wp_ajax_nopriv_shopglut_sc_empty_cart', array($this, 'ajax_empty_cart'));

            // Coupon AJAX handlers
            add_action('wp_ajax_shopglut_sc_apply_coupon', array($this, 'ajax_apply_coupon'));
            add_action('wp_ajax_nopriv_shopglut_sc_apply_coupon', array($this, 'ajax_apply_coupon'));

            add_action('wp_ajax_shopglut_sc_remove_coupon', array($this, 'ajax_remove_coupon'));
            add_action('wp_ajax_nopriv_shopglut_sc_remove_coupon', array($this, 'ajax_remove_coupon'));
        }
    }

    /**
     * Skip cart page and redirect to checkout
     */
    public function skip_cart_page_redirect() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which kind of request this is.
        if (is_cart() && !WC()->cart->is_empty() && !isset($_GET['shopglut_cart_share']) && !isset($_GET['remove_item']) && !isset($_GET['undo_item'])) {
            wp_safe_redirect(wc_get_checkout_url());
            exit;
        }
    }

    public function enqueue_mini_cart_assets() {
        // Enqueue CSS
        wp_enqueue_style('shopglut-side-cart', self::$url . 'assets/side-cart.css', array(), SHOPGLUT_VERSION);

        // Enqueue JS
        wp_enqueue_script('shopglut-side-cart', self::$url . 'assets/side-cart.js', array('jquery'), SHOPGLUT_VERSION, true);

        $settings = $this->getSettings();
        wp_localize_script('shopglut-side-cart', 'shopglut_side_cart', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('shopglut_side_cart'),
            'auto_open' => $settings['auto_open_on_add'],
            'auto_close_time' => $settings['auto_close_time'],
            'enable_undo_removal' => $settings['enable_undo_removal'],
            'confirm_remove' => (int) self::o('confirm-remove', 1),
            'confirm_empty' => (int) self::o('confirm-empty', 1),
            'ajax_product' => function_exists('is_product') && is_product() && self::o('ajax-product-page', 0) ? 1 : 0,
            'celebrate' => (int) self::o('celebrate', 0),
            'basket_count_type' => $settings['basket_count_type'],
            'max_quantity_message' => $settings['max_quantity_message'],
            'undo_timeout' => 10000, // 10 seconds to undo
            'trigger_mouse_over' => $settings['trigger_mouse_over'],
            'mouse_over_delay' => $settings['mouse_over_delay'],
            'custom_trigger_class' => $settings['custom_trigger_class'],
            'open_header_cart' => $settings['open_header_cart'],
            'cart_url' => wc_get_cart_url(),
            'on_cart_page' => (function_exists('is_cart') && (is_cart() || is_checkout())) ? 1 : 0,
            'auto_open_toggle' => $settings['auto_open_toggle'],
            'hide_toggle_empty' => $settings['hide_toggle_empty'],
            'enable_coupons' => $settings['enable_coupons'],
            'coupon_collapsible' => $settings['coupon_collapsible'],
            'coupon_default_expanded' => $settings['coupon_default_expanded'],
            'enable_toast_notifications' => $settings['enable_toast_notifications'],
            'notification_position' => $settings['notification_position'],
            'i18n' => array(
                'remove_confirm' => __('Remove this item from cart?', 'shopglut'),
                'item_removed' => __('Item removed from cart', 'shopglut'),
                'added_to_cart' => __('Product added to cart', 'shopglut'),
                'fill_required' => __('Please fill all required fields', 'shopglut'),
                'sending' => __('Sending...', 'shopglut'),
                'cart_sent' => __('Cart shared successfully!', 'shopglut'),
                'send_failed' => __('Failed to send email', 'shopglut'),
                'send_email' => __('Send Email', 'shopglut'),
                'undo' => __('Undo', 'shopglut'),
                'empty_cart_confirm' => __('Are you sure you want to empty your cart?', 'shopglut'),
                'cart_emptied' => __('Cart has been emptied', 'shopglut'),
                'max_quantity' => $settings['max_quantity_message'],
                'coupon_success' => $settings['coupon_success_message'],
                'coupon_error' => $settings['coupon_error_message'],
                'coupon_applied' => __('Coupon applied successfully!', 'shopglut'),
                'coupon_removed' => __('Coupon removed.', 'shopglut'),
                'enter_coupon_code' => __('Enter coupon code', 'shopglut'),
                'apply_coupon' => __('Apply Coupon', 'shopglut'),
                'have_coupon' => __('Have a coupon?', 'shopglut'),
                'shop_now' => $settings['shop_now_button_text'],
                'return_to_shop' => $settings['return_to_shop_button_text']
            )
        ));

        wp_add_inline_style('shopglut-side-cart', $this->more_css());

        // Add custom CSS
        if (!empty($settings['custom_css'])) {
            wp_add_inline_style('shopglut-side-cart', $settings['custom_css']);
        }

        // Dynamic CSS from settings
        $dynamic_css = $this->generate_dynamic_css($settings);
        wp_add_inline_style('shopglut-side-cart', $dynamic_css);
    }

    private function generate_dynamic_css($settings) {
        $css = "
        /* CSS Variables for dynamic styling */
        :root {
            --sg-cart-width: {$settings['cart_width']}px;
            --sg-bg-color: {$settings['background_color']};
            --sg-text-color: {$settings['text_color']};
            --sg-border-color: {$settings['border_color']};
            --sg-primary-color: {$settings['primary_color']};
            --sg-button-hover-color: {$settings['button_hover_color']};

            --sg-floating-bg-color: {$settings['floating_icon_bg_color']};
            --sg-floating-icon-color: {$settings['floating_icon_color']};
            --sg-floating-icon-size: {$settings['floating_icon_size']}px;
            --sg-badge-bg-color: {$settings['floating_icon_badge_color']};
            --sg-badge-text-color: {$settings['floating_icon_badge_text_color']};
            --sg-floating-position-bottom: {$settings['floating_icon_position_bottom']}px;
            --sg-floating-position-side: {$settings['floating_icon_position_side']}px;

            --sg-sidebar-header-bg: {$settings['sidebar_header_bg']};
            --sg-sidebar-header-text: {$settings['sidebar_header_text']};
            --sg-cart-item-border: {$settings['cart_item_border']};
            --sg-cart-item-hover-bg: {$settings['cart_item_hover_bg']};
            --sg-remove-button-color: {$settings['remove_button_color']};
            --sg-checkout-button-bg: {$settings['checkout_button_bg']};
            --sg-checkout-button-text: {$settings['checkout_button_text']};
        }

        /* Cart Sidebar Styling */
        .shopglut-mini-cart-sidebar {
            background-color: {$settings['background_color']} !important;
            color: {$settings['text_color']} !important;
            border-color: {$settings['border_color']} !important;
            width: {$settings['cart_width']}px !important;
        }

        .shopglut-cart-header {
            background-color: {$settings['sidebar_header_bg']} !important;
            color: {$settings['sidebar_header_text']} !important;
        }

        .shopglut-cart-item {
            border-color: {$settings['cart_item_border']} !important;
        }

        .shopglut-cart-item:hover {
            background-color: {$settings['cart_item_hover_bg']} !important;
        }

        .shopglut-cart-item-remove {
            color: {$settings['remove_button_color']} !important;
        }

        .shopglut-cart-item-remove:hover {
            background-color: {$settings['remove_button_color']} !important;
            color: var(--k-on,#fff) !important;
        }

        /* Cart Buttons */
        .shopglut-cart-button-primary,
        .shopglut-checkout-button {
            background-color: {$settings['primary_color']} !important;
            color: var(--k-on,#fff) !important;
        }

        .shopglut-cart-button-primary:hover,
        .shopglut-checkout-button:hover {
            background-color: {$settings['button_hover_color']} !important;
        }

        .shopglut-view-cart-button {
            border-color: {$settings['primary_color']} !important;
            color: {$settings['primary_color']} !important;
        }

        .shopglut-view-cart-button:hover {
            background-color: {$settings['primary_color']} !important;
            color: var(--k-on,#fff) !important;
        }

        /* Floating Icon */
        .shopglut-floating-cart-icon {
            background-color: {$settings['floating_icon_bg_color']} !important;
            color: {$settings['floating_icon_color']} !important;
        }

        .shopglut-floating-cart-icon i {
            font-size: " . (int)$settings['floating_icon_size'] . "px !important;
        }

        .shopglut-floating-cart-badge {
            background-color: {$settings['floating_icon_badge_color']} !important;
            color: {$settings['floating_icon_badge_text_color']} !important;
        }

        /* Quantity Controls */
        .shopglut-quantity-btn {
            background-color: {$settings['primary_color']} !important;
            color: var(--k-on,#fff) !important;
        }

        .shopglut-quantity-btn:hover {
            background-color: {$settings['button_hover_color']} !important;
        }

        .shopglut-quantity-input {
            border-color: {$settings['border_color']} !important;
            color: {$settings['text_color']} !important;
        }

        /* Cart Share */
        .shopglut-cart-share-button {
            background-color: {$settings['primary_color']} !important;
            color: var(--k-on,#fff) !important;
        }

        .shopglut-cart-share-button:hover {
            background-color: {$settings['button_hover_color']} !important;
        }
        ";

        return $css;
    }

    public function render_mini_cart_html() {
        if (!class_exists('WooCommerce') || ShopGlut_Design_Modules::hidden('side-cart')) {
            return;
        }

        $settings = $this->getSettings();
        if (!$settings['enable_mini_cart'] || self::hidden_here()) {
            return;
        }

        $cart_count = WC()->cart->get_cart_contents_count();
        $cart_items = WC()->cart->get_cart();
        $cart_subtotal = WC()->cart->get_cart_subtotal();
        $cart_total = WC()->cart->get_cart_total();

        // Get cart icon HTML
        $cart_icon = $this->get_cart_icon_html($settings['cart_icon_style']);
        $position = $settings['cart_position'];

        // Include mini cart template
        include __DIR__ . '/templates/side-cart.php';

        // Render floating cart icon if enabled
        if ($settings['show_floating_cart']) {
            // Calculate cart count based on setting
            $cart_count_display = $this->get_cart_count($cart_items);

            // Add class to hide when empty if setting is enabled
            $hide_class = ($settings['hide_toggle_empty'] && $cart_count_display === 0) ? ' shopglut-hidden' : '';

            ?>
            <!-- Floating Cart Icon -->
            <div class="shopglut-floating-cart position-<?php echo esc_attr($position); ?><?php echo esc_attr($hide_class); ?>">
                <div class="shopglut-floating-cart-icon">
                    <?php echo $cart_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?>
                    <span class="shopglut-floating-cart-badge"<?php echo $cart_count_display > 0 ? '' : ' style="display:none"'; ?>><?php echo esc_html($cart_count_display); ?></span>
                </div>
            </div>
            <?php
        }
    }

    public function render_mini_cart_shortcode($atts) {
        if (!class_exists('WooCommerce')) {
            return '<p>' . esc_html__('WooCommerce is required for this shortcode.', 'shopglut') . '</p>';
        }

        $atts = shortcode_atts(array(
            'trigger_only' => 'false',
            'show_count' => 'true',
            'icon_style' => '',
        ), $atts);

        ob_start();

        if ($atts['trigger_only'] === 'true') {
            // Render just the trigger button/cart icon
            $settings = $this->getSettings();
            $icon_style = !empty($atts['icon_style']) ? $atts['icon_style'] : $settings['cart_icon_style'];
            $cart_items = WC()->cart->get_cart();
            $cart_count_display = $this->get_cart_count($cart_items);

            $cart_icon = $this->get_cart_icon_html($icon_style);
            $show_count = $atts['show_count'] === 'true';

            echo '<div class="shopglut-mini-cart-trigger">';
            echo '<a href="#" class="shopglut-menu-cart">';
            echo $cart_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup.
            if ($show_count) {
                echo '<span class="shopglut-menu-cart-count">' . esc_html($cart_count_display) . '</span>';
            }
            echo '</a>';
            echo '</div>';
        } else {
            // Render full mini cart
            $this->render_mini_cart_html();
        }

        return ob_get_clean();
    }

    public function render_cart_share_shortcode($atts) {
        if (!class_exists('WooCommerce')) {
            return '<p>' . esc_html__('WooCommerce is required for this shortcode.', 'shopglut') . '</p>';
        }

        ob_start();
        include dirname(__FILE__) . '/templates/cart-share.php';
        return ob_get_clean();
    }

    /**
     * Basket shortcode - Returns cart icon with count that can be embedded anywhere
     * Shortcode: [shopglut_sc_basket]
     * Attributes:
     *   - icon_style: cart, bag, or basket (default: from settings)
     *   - show_count: true or false (default: true)
     *   - wrapper_class: additional CSS classes for the wrapper (default: '')
     */
    public function render_basket_shortcode($atts) {
        if (!class_exists('WooCommerce')) {
            return '';
        }

        $atts = shortcode_atts(array(
            'icon_style' => '',
            'show_count' => 'true',
            'wrapper_class' => '',
            'link_text' => '',
        ), $atts);

        $settings = $this->getSettings();
        $icon_style = !empty($atts['icon_style']) ? $atts['icon_style'] : $settings['cart_icon_style'];
        $cart_items = WC()->cart->get_cart();
        $cart_count_display = $this->get_cart_count($cart_items);
        $show_count = $atts['show_count'] === 'true';

        $cart_icon = $this->get_cart_icon_html($icon_style);

        // Build wrapper classes
        $wrapper_classes = array('shopglut-basket-shortcode');
        if (!empty($atts['wrapper_class'])) {
            $wrapper_classes[] = sanitize_html_class($atts['wrapper_class']);
        }

        ob_start();
        echo '<div class="' . esc_attr(implode(' ', $wrapper_classes)) . '">';
        echo '<a href="#" class="shopglut-menu-cart">';

        if (!empty($atts['link_text'])) {
            echo '<span class="shopglut-basket-text">' . esc_html($atts['link_text']) . '</span>';
        }

        echo '<span class="shopglut-basket-icon">' . $cart_icon . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup.

        if ($show_count) {
            echo '<span class="shopglut-menu-cart-count">' . esc_html($cart_count_display) . '</span>';
        }

        echo '</a>';
        echo '</div>';

        return ob_get_clean();
    }

    /**
     * Cart icon shortcode - Returns just the icon, useful for custom integration
     * Shortcode: [shopglut_sc_icon]
     */
    public function render_cart_icon_shortcode($atts) {
        if (!class_exists('WooCommerce')) {
            return '';
        }

        $atts = shortcode_atts(array(
            'icon_style' => '',
            'class' => 'shopglut-cart-trigger',
        ), $atts);

        $settings = $this->getSettings();
        $icon_style = !empty($atts['icon_style']) ? $atts['icon_style'] : $settings['cart_icon_style'];

        $cart_icon = $this->get_cart_icon_html($icon_style);

        return '<a href="#" class="' . esc_attr($atts['class']) . ' shopglut-menu-cart">' . $cart_icon . '</a>';
    }

    public function add_cart_to_menu($items, $args) {
        if (!class_exists('WooCommerce')) {
            return $items;
        }

        // Only add to the chosen navigation menu
        $location = self::text('menu-location', 'primary');
        if (isset($args->theme_location) && $args->theme_location !== $location) {
            return $items;
        }

        // Skip if menu is empty or is in admin
        if (empty($items) || is_admin()) {
            return $items;
        }

        $settings = $this->getSettings();
        if (!$settings['show_in_menu'] || self::hidden_here()) {
            return $items;
        }

        $cart_items = WC()->cart->get_cart();
        $cart_count_display = $this->get_cart_count($cart_items);
        $cart_total = WC()->cart->get_cart_total();

        $cart_icon = $this->get_cart_icon_html($settings['cart_icon_style']);

        $show = self::o('menu-display', 'count');
        $inner = $cart_icon;
        if ('total' !== $show) {
            $inner .= '<span class="shopglut-menu-cart-count"' . ($cart_count_display ? '' : ' style="display:none"') . '>' . (int) $cart_count_display . '</span>';
        }
        if ('count' !== $show) {
            $inner .= ' <span class="sg-sc-menu-total">' . wp_kses_post($cart_total) . '</span>';
        }
        $class = '';
        $style = '';
        if (self::o('menu-hide-empty', 0)) {
            $class = ' sg-hide-empty';
            $style = $cart_count_display ? '' : ' style="display:none"';
        }
        $cart_item = '<li class="shopglut-menu-cart-item menu-item' . $class . '"' . $style . '><a href="#" class="shopglut-menu-cart">' . $inner . '</a></li>';

        return $items . $cart_item;
    }

    private function get_cart_icon_html($icon_style) {
        // Pro can put its own picture here; the callback escapes it.
        $own = (string) apply_filters('shopglut_side_cart_icon_html', '', $icon_style);
        if ('' !== $own) {
            return $own;
        }
        switch($icon_style) {
            case 'bag':
                return '<svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M7 4V2C7 1.45 7.45 1 8 1H16C16.55 1 17 1.45 17 2V4H20C20.55 4 21 4.45 21 5S20.55 6 20 6H19V19C19 20.1 18.1 21 17 21H7C5.9 21 5 20.1 5 19V6H4C3.45 6 3 5.55 3 5S3.45 4 4 4H7ZM9 3V4H15V3H9ZM7 6V19H17V6H7Z"/></svg>';
            case 'basket':
                return '<svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M7 18c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12L8.1 13h7.45c.75 0 1.41-.41 1.75-1.03L21.7 4H5.21l-.94-2H1zm16 16c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg>';
            default: // cart
                return '<svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03L21.7 4H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>';
        }
    }

    // AJAX handlers
    public function ajax_update_mini_cart() {
        check_ajax_referer('shopglut_side_cart', 'nonce');

        // Handle mini cart AJAX updates
        if (!class_exists('WooCommerce')) {
            wp_send_json_error(array('message' => 'WooCommerce not active'));
        }

        $cart_count = WC()->cart->get_cart_contents_count();
        $cart_total = WC()->cart->get_cart_total();

        wp_send_json_success(array(
            'cart_count' => $cart_count,
            'cart_total' => $cart_total,
            'cart_html' => $this->get_cart_contents_html()
        ));
    }

    public function ajax_send_cart_email() {
        check_ajax_referer('shopglut_side_cart', 'nonce');

        if (!class_exists('WooCommerce')) {
            wp_send_json_error(array('message' => 'WooCommerce not active'));
        }

        $sender_name = isset($_POST['sender_name']) ? sanitize_text_field(wp_unslash($_POST['sender_name'])) : '';
        $sender_email = isset($_POST['sender_email']) ? sanitize_email(wp_unslash($_POST['sender_email'])) : '';
        $recipient_email = isset($_POST['recipient_email']) ? sanitize_email(wp_unslash($_POST['recipient_email'])) : '';
        $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';

        if (empty($sender_name) || empty($sender_email) || empty($recipient_email)) {
            wp_send_json_error(array('message' => 'Please fill all required fields'));
        }

        if (!is_email($sender_email) || !is_email($recipient_email)) {
            wp_send_json_error(array('message' => 'Invalid email address'));
        }

        $cart_items = WC()->cart->get_cart();
        if (!$this->getSettings()['enable_cart_share'] || !$cart_items) {
            wp_send_json_error(array('message' => __('Cart is empty', 'shopglut')));
        }
        // The form is open to everyone, so each visitor may send only a few mails an hour.
        $limit_key = 'shopglut_sc_mail_' . md5((string) (isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : ''));
        $sent_so_far = (int) get_transient($limit_key);
        if ($sent_so_far >= 5) {
            wp_send_json_error(array('message' => __('Too many emails. Please try again later.', 'shopglut')));
        }
        set_transient($limit_key, $sent_so_far + 1, HOUR_IN_SECONDS);
        $cart_html = $this->generate_cart_email_html($cart_items, $sender_name, $message, $sender_email);

        /* translators: %s: Name of person sharing the cart */
        $subject = sprintf(__('Cart shared by %s', 'shopglut'), $sender_name);
        $headers = array('Content-Type: text/html; charset=UTF-8');
        // Sent by the shop; the visitor's address only receives replies.
        $headers[] = 'Reply-To: ' . str_replace(array('<', '>', ',', '"'), '', $sender_name) . ' <' . $sender_email . '>';

        $sent = wp_mail($recipient_email, $subject, $cart_html, $headers);

        if ($sent) {
            wp_send_json_success(array('message' => 'Cart shared successfully!'));
        } else {
            wp_send_json_error(array('message' => 'Failed to send email'));
        }
    }

    /** Whether the shop owner hid the cart on the page being shown. */
    public static function hidden_here() {
        if (is_admin()) {
            return false;
        }
        $hide = (self::o('hide-on-cart', 0) && is_cart()) || (self::o('hide-on-checkout', 0) && is_checkout());
        $ids = array_filter(array_map('absint', explode(',', (string) self::o('hide-on-ids', ''))));
        if (!$hide && $ids) {
            $hide = in_array((int) get_queried_object_id(), $ids, true) && is_singular();
        }
        return (bool) apply_filters('shopglut_side_cart_hidden', $hide);
    }

    /** Styles of the parts added since the first version. */
    private function more_css() {
        // A long footer scrolls by itself, so the items stay readable on short screens.
        $css = '.shopglut-mini-cart-sidebar .shopglut-cart-items{flex:1 1 0;min-height:38%;overflow-y:auto}.shopglut-mini-cart-sidebar .shopglut-cart-footer{flex:0 1 auto;max-height:55%;overflow-y:auto}'
            . '.sg-sc-share[hidden]{display:none}.sg-sc-share{position:fixed;inset:0;z-index:9999999;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;padding:16px}'
            . '.sg-sc-share-box{background:#fff;color:#333;border-radius:10px;padding:24px;width:100%;max-width:440px;max-height:90vh;overflow:auto;margin:0}.sg-sc-share-box h3{display:flex;justify-content:space-between;align-items:center;margin:0 0 12px;font-size:18px;color:#333}'
            . '.sg-sc-share-box label{display:block;font-size:13px;font-weight:600;margin:0 0 10px}.sg-sc-share-box input,.sg-sc-share-box textarea{display:block;width:100%;box-sizing:border-box;margin-top:4px;padding:9px;border:1px solid #ddd;border-radius:4px}'
            . '.sg-sc-share-note{margin:0 0 8px;font-size:13px;word-break:break-all}.sg-sc-share-actions{display:flex;justify-content:flex-end;gap:8px;margin:0}.sg-sc-share-box button{padding:9px 16px;border-radius:4px;border:1px solid #ddd;background:#fff;color:#333;cursor:pointer}.sg-sc-share-box button.sg-sc-share-send{background:#2271b1;border-color:#2271b1;color:#fff}.sg-sc-share-box .sg-sc-share-close{border:0;padding:0 4px;font-size:22px}'
            . '.sg-sc-offer{display:block;width:100%;text-align:left;margin-top:6px;padding:7px 10px;border:1px dashed var(--sg-primary-color,#2271b1);border-radius:6px;background:transparent;color:inherit;cursor:pointer}'
            . '.shopglut-cart-fee,.shopglut-cart-shipping,.shopglut-cart-tax,.shopglut-cart-total{display:flex;justify-content:space-between;padding:2px 0}.shopglut-cart-total{font-weight:700}.shopglut-cart-item-price del{opacity:.55;margin-right:4px}.shopglut-cart-item dl.variation{display:flex;flex-wrap:wrap;gap:0 4px;margin:0 0 4px;font-size:12px;opacity:.75}.shopglut-cart-item dl.variation dd{margin:0 8px 0 0}.shopglut-cart-item dl.variation dd p{margin:0}'
            . '.sg-sc-confetti{position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:5}.sg-sc-confetti i{position:absolute;top:-12px;width:8px;height:12px;animation:sg-sc-fall 1.6s ease-in forwards}@keyframes sg-sc-fall{to{transform:translateY(100vh) rotate(540deg);opacity:.2}}'
            // A window in the middle instead of a drawer.
            . '.shopglut-mini-cart-sidebar.layout-popup{top:50%!important;left:50%!important;right:auto!important;height:auto;max-height:86vh;max-width:94vw;border-radius:14px;overflow:hidden;transform:translate(-50%,-50%) scale(.94)!important;opacity:0;visibility:hidden;transition:opacity .2s,transform .2s}.shopglut-mini-cart-sidebar.layout-popup.active{opacity:1;visibility:visible;transform:translate(-50%,-50%) scale(1)!important}';
        if (self::o('hide-on-mobile', 0)) {
            $css .= '@media (max-width:767px){.shopglut-floating-cart,.shopglut-menu-cart-item{display:none!important}}';
        }
        if (self::o('hide-on-desktop', 0)) {
            $css .= '@media (min-width:768px){.shopglut-floating-cart,.shopglut-menu-cart-item{display:none!important}}';
        }
        return $css;
    }

    /** The open cart with sample products, for the template's demo page. Nothing of it is saved. */
    public function demo() {
        $cart = WC()->cart;
        $cart->get_cart();
        if (WC()->session) {
            remove_action('shutdown', array(WC()->session, 'save_data'), 20);
        }
        foreach (array('woocommerce_before_calculate_totals', 'woocommerce_after_calculate_totals', 'woocommerce_cart_updated', 'woocommerce_cart_item_removed') as $hook) {
            remove_all_actions($hook);
        }
        $items = array();
        foreach (array(1 => 1, 2 => 2, 3 => 1) as $n => $quantity) {
            $product = ShopGlut_Kit::sample($n);
            $items['sample' . $n] = array('key' => 'sample' . $n, 'product_id' => $product->get_id(), 'variation_id' => 0, 'variation' => array(), 'quantity' => $quantity, 'data' => $product, 'data_hash' => '');
        }
        $cart->applied_coupons = array();
        $cart->set_cart_contents($items);
        if (!wp_style_is('shopglut-side-cart', 'enqueued')) {
            $this->enqueue_mini_cart_assets();
        }
        $settings = $this->getSettings();
        $cart_count = $cart->get_cart_contents_count();
        ob_start();
        include __DIR__ . '/templates/side-cart.php';
        $html = str_replace('class="shopglut-mini-cart-sidebar', 'class="active shopglut-mini-cart-sidebar', ob_get_clean());
        return ShopGlut_Kit::backdrop() . $html;
    }

    /** A side cart setting, or the default. */
    public static function o($key, $default = '') {
        $options = self::options();
        return isset($options[$key]) && !is_array($options[$key]) ? $options[$key] : $default;
    }

    /** A text setting; an empty box means the default wording. */
    public static function text($key, $default) {
        $value = trim((string) self::o($key, ''));
        return '' === $value ? $default : $value;
    }

    private function get_cart_contents_html() {
        ob_start();

        $settings = $this->getSettings();
        $cart_items = WC()->cart->get_cart();
        $thumbnail_size = $settings['product_thumbnail_size'] > 0 ? $settings['product_thumbnail_size'] : 60;
        $thumbnail_shape = $settings['product_thumbnail_shape'];
        $title_max_length = $settings['product_title_max_length'];
        $link_mode = self::o('item-link', 'same');
        $price_mode = self::o('price-mode', 'unit');

        if (empty($cart_items)) : ?>
            <div class="shopglut-cart-empty">
                <?php echo ShopGlut_Side_Cart::icon('shopping-cart'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <p><?php echo esc_html($settings['empty_cart_message']); ?></p>

                <?php if ($settings['show_shop_now_button']) : ?>
                    <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="shopglut-shop-now-button shopglut-cart-button-primary">
                        <?php echo esc_html($settings['shop_now_button_text']); ?>
                    </a>
                <?php endif; ?>

                <?php if ($settings['show_return_to_shop_button']) : ?>
                    <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="shopglut-return-to-shop-button">
                        <?php echo esc_html($settings['return_to_shop_button_text']); ?>
                    </a>
                <?php endif; ?>
            </div>
            <?php do_action('shopglut_side_cart_after_empty'); ?>
        <?php else : ?>
            <?php
            if (self::o('reverse-items', 0)) {
                $cart_items = array_reverse($cart_items, true);
            }
            foreach ($cart_items as $cart_item_key => $cart_item) :
                $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);

                if ($_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters('woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key)) :
                    $permalink = 'none' === $link_mode ? '' : apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
                    $target = 'new' === $link_mode ? ' target="_blank" rel="noopener"' : '';

                    $product_name = $_product->get_name();
                    if ($title_max_length > 0 && mb_strlen($product_name) > $title_max_length) {
                        $product_name = mb_substr($product_name, 0, $title_max_length) . '…';
                    }
                    $product_name = apply_filters('woocommerce_cart_item_name', $product_name, $cart_item, $cart_item_key);

                    if ('line' === $price_mode) {
                        $price = WC()->cart->get_product_subtotal($_product, $cart_item['quantity']);
                    } else {
                        $price = WC()->cart->get_product_price($_product);
                    }
                    $price = apply_filters('woocommerce_cart_item_price', $price, $cart_item, $cart_item_key);
                    if (self::o('strike-price', 0) && $_product->is_on_sale() && (float) $_product->get_regular_price() > (float) $_product->get_price()) {
                        $times = 'line' === $price_mode ? $cart_item['quantity'] : 1;
                        $regular = wc_get_price_to_display($_product, array('price' => $_product->get_regular_price(), 'qty' => $times, 'display_context' => 'cart'));
                        $price = '<del>' . wc_price($regular) . '</del> ' . $price;
                    }
                    ?>

                    <div class="shopglut-cart-item<?php echo !empty($cart_item['sg_gift']) ? ' is-gift' : ''; ?>" data-cart-key="<?php echo esc_attr($cart_item_key); ?>" data-thumbnail-shape="<?php echo esc_attr($thumbnail_shape); ?>" data-thumbnail-size="<?php echo esc_attr($thumbnail_size); ?>">

                        <?php if ($settings['show_product_images']) : ?>
                            <div class="shopglut-cart-item-image" style="width: <?php echo esc_attr($thumbnail_size); ?>px;">
                                <?php
                                $thumbnail = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image(array($thumbnail_size, $thumbnail_size)), $cart_item, $cart_item_key);
                                if (!$permalink) {
                                    echo wp_kses_post($thumbnail);
                                } else {
                                    printf('<a href="%s"%s>%s</a>', esc_url($permalink), $target, wp_kses_post($thumbnail)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes.
                                }
                                ?>
                            </div>
                        <?php endif; ?>

                        <div class="shopglut-cart-item-details">
                            <h4 class="shopglut-cart-item-name">
                                <?php
                                if (!$permalink) {
                                    echo wp_kses_post($product_name);
                                } else {
                                    printf('<a href="%s"%s>%s</a>', esc_url($permalink), $target, wp_kses_post($product_name)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes.
                                }
                                ?>
                            </h4>
                            <?php
                            // Chosen variation and anything else a product adds to its cart line.
                            echo wp_kses_post(wc_get_formatted_cart_item_data($cart_item));
                            ?>

                            <div class="shopglut-cart-item-price">
                                <?php echo wp_kses_post($price); ?>
                            </div>

                            <?php if (!empty($cart_item['sg_gift'])) : ?>
                                <div class="shopglut-cart-item-quantity-text"><?php esc_html_e('Free gift', 'shopglut'); ?></div>
                            <?php elseif ($settings['enable_quantity_controls'] && !$_product->is_sold_individually()) : ?>
                                <div class="shopglut-cart-item-quantity">
                                    <div class="shopglut-quantity-controls">
                                        <button class="shopglut-quantity-btn minus" type="button" aria-label="<?php esc_attr_e('Less', 'shopglut'); ?>">
                                            <?php echo ShopGlut_Side_Cart::icon('minus'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                        </button>
                                        <input type="number" class="shopglut-quantity-input" value="<?php echo esc_attr($cart_item['quantity']); ?>" min="1" data-cart-key="<?php echo esc_attr($cart_item_key); ?>" />
                                        <button class="shopglut-quantity-btn plus" type="button" aria-label="<?php esc_attr_e('More', 'shopglut'); ?>">
                                            <?php echo ShopGlut_Side_Cart::icon('plus'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                        </button>
                                    </div>
                                </div>
                            <?php else : ?>
                                <div class="shopglut-cart-item-quantity-text">
                                    <?php
                                    /* translators: %s: Quantity of the cart item */
                                    echo esc_html(sprintf(__('Qty: %s', 'shopglut'), $cart_item['quantity']));
                                    ?>
                                </div>
                            <?php endif; ?>
                            <?php do_action('shopglut_side_cart_item_actions', $cart_item_key, $cart_item); ?>
                        </div>

                        <button class="shopglut-cart-item-remove" data-cart-key="<?php echo esc_attr($cart_item_key); ?>" aria-label="<?php echo esc_attr__('Remove item', 'shopglut'); ?>">
                            <?php echo ShopGlut_Side_Cart::icon('trash'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </button>
                    </div>

                <?php endif; ?>
            <?php endforeach; ?>
            <?php do_action( 'shopglut_side_cart_after_items' ); ?>
        <?php endif;

        return ob_get_clean();
    }

    private function generate_cart_email_html($cart_items, $from_name, $message, $from_email) {
        $html = '<html><body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">';
        $html .= '<h2>Cart Shared by ' . esc_html($from_name) . '</h2>';

        if (!empty($message)) {
            $html .= '<p style="background: #f5f5f5; padding: 15px; border-left: 4px solid #2271b1;">' . nl2br(esc_html($message)) . '</p>';
        }

        $html .= '<table style="width: 100%; border-collapse: collapse; margin-top: 20px;">';
        $html .= '<thead><tr style="background: #2271b1; color: white;"><th style="padding: 10px; text-align: left;">Product</th><th style="padding: 10px;">Qty</th><th style="padding: 10px; text-align: right;">Price</th></tr></thead>';
        $html .= '<tbody>';

        foreach ($cart_items as $cart_item) {
            $product = $cart_item['data'];
            $html .= '<tr style="border-bottom: 1px solid #ddd;">';
            $html .= '<td style="padding: 10px;">' . esc_html($product->get_name()) . '</td>';
            $html .= '<td style="padding: 10px; text-align: center;">' . esc_html($cart_item['quantity']) . '</td>';
            $html .= '<td style="padding: 10px; text-align: right;">' . wp_kses_post(wc_price($product->get_price() * $cart_item['quantity'])) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';
        $html .= '<p style="font-size: 18px; font-weight: bold; text-align: right; margin-top: 20px;">Total: ' . WC()->cart->get_cart_total() . '</p>';
        $html .= '<p style="text-align: center; margin-top: 30px;"><a href="' . esc_url($this->share_link()) . '" style="background: #2271b1; color: white; padding: 12px 30px; text-decoration: none; border-radius: 4px; display: inline-block;">' . esc_html__('Add these to my cart', 'shopglut') . '</a></p>';
        $html .= '</body></html>';

        return $html;
    }

    public function ajax_add_to_cart() {
        check_ajax_referer('shopglut_side_cart', 'nonce');

        if (!class_exists('WooCommerce')) {
            wp_send_json_error(array('message' => 'WooCommerce not active'));
        }

        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $quantity = isset($_POST['quantity']) ? absint($_POST['quantity']) : 1;
        $variation_id = isset($_POST['variation_id']) ? absint($_POST['variation_id']) : 0;

        if ($product_id <= 0) {
            wp_send_json_error(array('message' => 'Invalid product ID'));
        }

        if ($variation_id > 0) {
            $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity, $variation_id);
        } else {
            $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity);
        }

        if ($cart_item_key) {
            wp_send_json_success(array(
                'message' => 'Product added to cart',
                'cart_count' => WC()->cart->get_cart_contents_count(),
                'cart_total' => WC()->cart->get_cart_total(),
                'cart_html' => $this->get_cart_contents_html()
            ));
        } else {
            wp_send_json_error(array('message' => 'Failed to add product to cart'));
        }
    }

    public function ajax_remove_cart_item() {
        check_ajax_referer('shopglut_side_cart', 'nonce');
        // Alternative security validation approach
        // Since standard WordPress nonce is failing in this environment,
        // we'll use a combination of session-based and referer validation

        // Check if we have the required parameters
        if (!isset($_POST['cart_key']) || empty($_POST['cart_key'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Custom validation with sanitize checks
            wp_send_json_error(array('message' => 'Invalid request parameters.'));
        }

        $cart_key = sanitize_text_field(wp_unslash($_POST['cart_key'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Custom validation with sanitize checks

        // Security Layer 1: Verify the cart item exists in current user's cart
        if (!class_exists('WooCommerce')) {
            wp_send_json_error(array('message' => 'WooCommerce not active.'));
        }

        $cart_items = WC()->cart->get_cart();
        $item_exists = false;

        foreach ($cart_items as $existing_key => $cart_item) {
            if ($existing_key === $cart_key) {
                $item_exists = true;
                break;
            }
        }

        if (!$item_exists) {
            wp_send_json_error(array('message' => 'Cart item not found.'));
        }

        // Security: Cart ownership validation (already done in Layer 1)
        // Since we verified the cart item exists in the user's cart in Layer 1,
        // this provides sufficient security for the cart operation
        // without relying on problematic nonce validation

        // Store the removed item data in session for potential undo
        $settings = $this->getSettings();
        $undo_key = '';
        if ($settings['enable_undo_removal']) {
            $removed_item = $cart_items[$cart_key];
            $undo_key = 'undo_' . $cart_key . '_' . time();

            // Store item data for undo
            $undo_data = array(
                'product_id' => $removed_item['product_id'],
                'quantity' => $removed_item['quantity'],
                'variation_id' => isset($removed_item['variation_id']) ? $removed_item['variation_id'] : 0,
                'cart_item_data' => array()
            );

            // Store cart item data (excluding default WooCommerce keys)
            foreach ($removed_item as $key => $value) {
                if (!in_array($key, array('product_id', 'variation_id', 'quantity', 'data', 'line_tax_data'))) {
                    $undo_data['cart_item_data'][$key] = $value;
                }
            }

            // Get existing removed items and add this one
            $removed_items = WC()->session->get('shopglut_sc_removed_items', array());
            $removed_items[$undo_key] = $undo_data;

            // Clean up old items (older than 10 minutes)
            foreach ($removed_items as $key => $item) {
                if (strpos($key, '_') !== false) {
                    $parts = explode('_', $key);
                    $timestamp = end($parts);
                    if (is_numeric($timestamp) && (time() - $timestamp) > 600) {
                        unset($removed_items[$key]);
                    }
                }
            }

            WC()->session->set('shopglut_sc_removed_items', $removed_items);
        }

        // Remove the cart item using the validated cart key
        WC()->cart->remove_cart_item($cart_key);

        $items_html = $this->get_cart_contents_html();
        $footer_html = $this->get_cart_footer_html();

        $response = array(
            'message' => 'Item removed from cart',
            'items_html' => $items_html,
            'footer_html' => $footer_html,
            'cart_count' => WC()->cart->get_cart_contents_count(),
            'cart_total' => WC()->cart->get_cart_total(),
            'cart_subtotal' => WC()->cart->get_cart_subtotal()
        );

        if ($undo_key) {
            $response['undo_key'] = $undo_key;
            $response['can_undo'] = true;
        }

        wp_send_json_success($response);
    }

    public function ajax_update_cart_quantity() {
        check_ajax_referer('shopglut_side_cart', 'nonce');

        if (!class_exists('WooCommerce')) {
            wp_send_json_error(array('message' => 'WooCommerce not active'));
        }

        // Support both cart_item_key and cart_key for compatibility
        $cart_item_key = isset($_POST['cart_item_key']) ? sanitize_text_field(wp_unslash($_POST['cart_item_key'])) : '';
        if (empty($cart_item_key)) {
            $cart_item_key = isset($_POST['cart_key']) ? sanitize_text_field(wp_unslash($_POST['cart_key'])) : '';
        }

        $quantity = isset($_POST['quantity']) ? absint($_POST['quantity']) : 1;

        if (empty($cart_item_key)) {
            wp_send_json_error(array('message' => 'Invalid cart item key'));
        }

        if ($quantity <= 0) {
            wp_send_json_error(array('message' => 'Invalid quantity'));
        }

        // Get cart item to check max quantity
        $cart_items = WC()->cart->get_cart();
        if (!isset($cart_items[$cart_item_key])) {
            wp_send_json_error(array('message' => 'Cart item not found'));
        }

        $cart_item = $cart_items[$cart_item_key];
        $product = $cart_item['data'];

        // Check for max quantity (stock quantity or product max purchase quantity)
        $max_quantity = true;

        // Check stock status
        if (!$product->is_in_stock()) {
            $settings = $this->getSettings();
            wp_send_json_error(array(
                'message' => __('This product is out of stock.', 'shopglut'),
                'max_quantity_message' => true
            ));
        }

        // Check stock quantity limit
        if ($product->managing_stock() && !$product->backorders_allowed()) {
            $stock_quantity = $product->get_stock_quantity();
            if ($quantity > $stock_quantity) {
                $settings = $this->getSettings();
                wp_send_json_error(array(
                    /* translators: %d: number of items in stock */
                    'message' => sprintf(__('Only %d items available in stock.', 'shopglut'), $stock_quantity),
                    'max_quantity_message' => true,
                    'max_quantity' => $stock_quantity
                ));
            }
        }

        // Check max purchase quantity limit
        $max_purchase_quantity = $product->get_max_purchase_quantity();
        if ($max_purchase_quantity > 0 && $quantity > $max_purchase_quantity) {
            $settings = $this->getSettings();
            wp_send_json_error(array(
                'message' => $settings['max_quantity_message'],
                'max_quantity_message' => true,
                'max_quantity' => $max_purchase_quantity
            ));
        }

        WC()->cart->set_quantity($cart_item_key, $quantity, true);

        $items_html = $this->get_cart_contents_html();
        $footer_html = $this->get_cart_footer_html();

        wp_send_json_success(array(
            'message' => 'Quantity updated',
            'items_html' => $items_html,
            'footer_html' => $footer_html,
            'cart_count' => WC()->cart->get_cart_contents_count(),
            'cart_total' => WC()->cart->get_cart_total(),
            'cart_subtotal' => WC()->cart->get_cart_subtotal()
        ));
    }

    /** Keep the cart's lines for a week under an unguessable code and return the link that adds them. */
    private function share_link() {
        $lines = array();
        foreach (WC()->cart->get_cart() as $item) {
            if (empty($item['sg_gift'])) {
                $lines[] = array((int) $item['product_id'], (int) $item['quantity'], (int) $item['variation_id'], (array) $item['variation']);
            }
        }
        if (!$lines) {
            return '';
        }
        $token = wp_generate_password(20, false);
        set_transient('shopglut_sc_share_' . $token, $lines, WEEK_IN_SECONDS);
        return add_query_arg('shopglut_cart_share', $token, wc_get_cart_url());
    }

    public function ajax_generate_share_url() {
        check_ajax_referer('shopglut_side_cart', 'nonce');

        $link = $this->getSettings()['enable_cart_share'] && WC()->cart ? $this->share_link() : '';
        if (!$link) {
            wp_send_json_error(array('message' => __('Cart is empty', 'shopglut')));
        }
        wp_send_json_success(array('share_url' => $link));
    }

    public function ajax_get_mini_cart() {
        check_ajax_referer('shopglut_side_cart', 'nonce');

        if (!class_exists('WooCommerce')) {
            wp_send_json_error(array('message' => 'WooCommerce not active'));
        }

        $items_html = $this->get_cart_contents_html();
        $footer_html = $this->get_cart_footer_html();

        wp_send_json_success(array(
            'items_html' => $items_html,
            'footer_html' => $footer_html,
            'display_count' => $this->get_cart_count(WC()->cart->get_cart()),
            'cart_count' => WC()->cart->get_cart_contents_count(),
            'cart_total' => WC()->cart->get_cart_total(),
            'cart_subtotal' => WC()->cart->get_cart_subtotal()
        ));
    }

    private function get_cart_footer_html() {
        ob_start();

        $settings = $this->getSettings();
        $cart = WC()->cart;
        $cart_items = $cart->get_cart();
        if (empty($cart_items)) {
            return ob_get_clean();
        }
        $cart->calculate_totals();
        $cart_items = $cart->get_cart(); // The lines now have their totals.

        $row = static function ($class, $label, $amount) {
            echo '<div class="' . esc_attr($class) . '"><span class="' . esc_attr($class) . '-label">' . esc_html($label) . '</span><span class="' . esc_attr($class) . '-amount">' . wp_kses_post($amount) . '</span></div>';
        };

        // What sale prices and coupons take off.
        $saved = (float) $cart->get_discount_total();
        foreach ($cart_items as $cart_item) {
            $product = $cart_item['data'];
            $saved += max(0, (float) $product->get_regular_price() - (float) $product->get_price()) * $cart_item['quantity'];
        }

        if ('total' === $settings['display_total_option']) {
            $row('shopglut-cart-subtotal', __('Total:', 'shopglut'), $cart->get_total());
        } else {
            $row('shopglut-cart-subtotal', __('Subtotal:', 'shopglut'), $cart->get_cart_subtotal());
        }
        if ($settings['show_discount_amount'] && $cart->get_discount_total() > 0) {
            $row('shopglut-cart-discount', __('Discount:', 'shopglut'), '-' . wc_price($cart->get_discount_total()));
        }
        foreach ($cart->get_fees() as $fee) {
            $row('shopglut-cart-fee', $fee->name . ':', wc_price($fee->total));
        }
        if (self::o('show-shipping-line', 0) && $cart->needs_shipping() && $cart->show_shipping()) {
            $row('shopglut-cart-shipping', __('Shipping:', 'shopglut'), wc_price($cart->get_shipping_total() + ($cart->display_prices_including_tax() ? $cart->get_shipping_tax() : 0)));
        }
        if (self::o('show-tax-line', 0) && wc_tax_enabled() && $cart->get_total_tax() > 0) {
            $row('shopglut-cart-tax', __('Tax:', 'shopglut'), wc_price($cart->get_total_tax()));
        }
        if (self::o('show-total-line', 0) && 'total' !== $settings['display_total_option']) {
            $row('shopglut-cart-total', __('Total:', 'shopglut'), $cart->get_total());
        }
        if ($settings['show_savings_amount'] && $saved > 0) {
            $row('shopglut-cart-savings', $settings['savings_label_text'], wc_price($saved));
        }

        if ($settings['show_shipping_calculator'] && !has_action('shopglut_side_cart_calculator')) {
            echo '<div class="shopglut-shipping-calculator"><span>' . esc_html__('Shipping', 'shopglut') . '</span> <a href="' . esc_url(wc_get_cart_url()) . '">' . esc_html__('Calculate on the cart page', 'shopglut') . '</a></div>';
        }
        do_action('shopglut_side_cart_calculator');

        if ($settings['show_order_summary']) : ?>
            <div class="shopglut-order-summary">
                <div class="shopglut-order-summary-header">
                    <span class="shopglut-order-summary-title"><?php echo esc_html__('Order Summary', 'shopglut'); ?></span>
                    <button class="shopglut-order-summary-toggle">
                        <?php echo ShopGlut_Side_Cart::icon('chevron-down'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </button>
                </div>
                <div class="shopglut-order-summary-content">
                    <?php foreach ($cart_items as $cart_item) : ?>
                        <div class="shopglut-summary-item">
                            <span class="shopglut-summary-item-name">
                                <?php echo esc_html($cart_item['data']->get_name()); ?>
                                <?php if ($cart_item['quantity'] > 1) : ?>
                                    <span class="shopglut-summary-item-qty">x<?php echo esc_html($cart_item['quantity']); ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="shopglut-summary-item-price"><?php echo wp_kses_post(wc_price($cart_item['line_total'])); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif;

        if ($settings['enable_coupons'] && wc_coupons_enabled()) :
            $coupon_class = 'shopglut-coupon-section';
            if ($settings['coupon_collapsible']) {
                $coupon_class .= $settings['coupon_default_expanded'] ? ' collapsible' : ' collapsible collapsed';
            }
            // Codes the owner chose to show; only ones that really exist.
            $offered = array();
            foreach (array_filter(array_map('trim', explode(',', (string) self::o('coupon-list', '')))) as $code) {
                $code = wc_format_coupon_code($code);
                if (!in_array($code, $cart->get_applied_coupons(), true) && wc_get_coupon_id_by_code($code)) {
                    $coupon = new WC_Coupon($code);
                    $offered[$code] = $coupon->get_description();
                }
            }
            ?>
            <div class="<?php echo esc_attr($coupon_class); ?>">
                <?php if ($settings['coupon_collapsible']) : ?>
                    <div class="shopglut-coupon-toggle">
                        <span class="shopglut-coupon-toggle-label"><?php echo esc_html__('Have a coupon?', 'shopglut'); ?></span>
                        <?php echo ShopGlut_Side_Cart::icon('chevron-down', 'shopglut-coupon-toggle-icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                <?php endif; ?>

                <div class="shopglut-coupon-content">
                    <?php if ($cart->get_applied_coupons()) : ?>
                        <div class="shopglut-applied-coupons">
                            <?php foreach ($cart->get_applied_coupons() as $coupon_code) : ?>
                                <div class="shopglut-applied-coupon" data-coupon-code="<?php echo esc_attr($coupon_code); ?>">
                                    <span class="shopglut-coupon-code"><?php echo esc_html($coupon_code); ?></span>
                                    <button class="shopglut-remove-coupon" title="<?php echo esc_attr__('Remove coupon', 'shopglut'); ?>">
                                        <?php echo ShopGlut_Side_Cart::icon('times'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="shopglut-coupon-form">
                        <input type="text" class="shopglut-coupon-input" placeholder="<?php echo esc_attr__('Enter coupon code', 'shopglut'); ?>" value="" />
                        <button type="button" class="shopglut-apply-coupon-btn"><?php echo esc_html__('Apply', 'shopglut'); ?></button>
                    </div>
                    <?php foreach ($offered as $code => $about) : ?>
                        <button type="button" class="sg-sc-offer" data-code="<?php echo esc_attr($code); ?>"><strong><?php echo esc_html($code); ?></strong><?php echo $about ? ' <span>' . esc_html($about) . '</span>' : ''; ?></button>
                    <?php endforeach; ?>
                    <div class="shopglut-coupon-message"></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="shopglut-cart-buttons">
            <a href="<?php echo esc_url(wc_get_checkout_url()); ?>" class="shopglut-checkout-button shopglut-cart-button-primary">
                <?php echo esc_html(self::text('checkout-button-label', __('Proceed to Checkout', 'shopglut'))); ?>
            </a>

            <?php if (self::o('show-view-cart', 0)) : ?>
                <a href="<?php echo esc_url(wc_get_cart_url()); ?>" class="shopglut-cart-button-secondary shopglut-view-cart-button">
                    <?php echo esc_html(self::text('view-cart-label', __('View Cart', 'shopglut'))); ?>
                </a>
            <?php endif; ?>

            <?php if ($settings['show_continue_shopping']) : ?>
                <?php
                $continue = self::text('continue-label', __('Continue Shopping', 'shopglut'));
                $to = trim((string) self::o('continue-url', ''));
                ?>
                <?php if ('cart' === $settings['cart_footer_action'] && !self::o('show-view-cart', 0)) : ?>
                    <a href="<?php echo esc_url(wc_get_cart_url()); ?>" class="shopglut-cart-button-secondary"><?php echo esc_html__('View Cart', 'shopglut'); ?></a>
                <?php elseif ($to) : ?>
                    <a href="<?php echo esc_url($to); ?>" class="shopglut-cart-button-secondary"><?php echo esc_html($continue); ?></a>
                <?php else : ?>
                    <button class="shopglut-cart-button-secondary shopglut-continue-shopping"><?php echo esc_html($continue); ?></button>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($settings['show_empty_cart_button']) : ?>
                <button class="shopglut-empty-cart-button"><?php echo esc_html__('Empty Cart', 'shopglut'); ?></button>
            <?php endif; ?>
        </div>

        <?php if ($settings['enable_cart_share']) : ?>
            <div class="shopglut-cart-share">
                <button type="button" class="shopglut-cart-share-button">
                    <?php echo ShopGlut_Side_Cart::icon('share-nodes'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <span><?php echo esc_html__('Share Cart', 'shopglut'); ?></span>
                </button>
            </div>
        <?php endif; ?>
        <?php
        return ob_get_clean();
    }

    public function ajax_get_nonce() {
        // No nonce check here on purpose: a guest's nonce changes when WooCommerce starts their cart session
        // (on the first add to cart), so the page's nonce can be stale. This only returns a fresh nonce for the
        // visitor's own session, and every cart change still verifies it.

        // Generate a fresh nonce for the current session
        $nonce = wp_create_nonce('shopglut_side_cart');

        // Also generate a custom session token for the specific cart item if provided
        $session_token = null;
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- see the comment above: only returns a nonce for the visitor's own session.
        if (isset($_POST['cart_key'])) {
            $cart_key = sanitize_text_field(wp_unslash($_POST['cart_key']));
            // phpcs:enable
            $session_token = $this->generate_session_token($cart_key);
        }

        $response_data = array('nonce' => $nonce);
        if ($session_token) {
            $response_data['session_token'] = $session_token;
        }

        wp_send_json_success($response_data);
    }

    /**
     * Generate a session-based security token for cart operations
     * (Simplified version for compatibility)
     */
    private function generate_session_token($cart_key) {
        // Create a simple token based on user and cart key
        $user_id = get_current_user_id();
        $token_data = $user_id . '|' . $cart_key . '|' . gmdate('Y-m-d-H'); // Use gmdate() instead of date() to avoid timezone issues
        $token = wp_hash($token_data, 'shopglut_cart');
        return $token;
    }

    public function maybe_restore_shared_cart() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the link is opened from an email.
        if (!class_exists('WooCommerce') || !isset($_GET['shopglut_cart_share']) || !WC()->cart) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $token = preg_replace('/[^A-Za-z0-9]/', '', sanitize_text_field(wp_unslash($_GET['shopglut_cart_share'])));
        $lines = $token ? get_transient('shopglut_sc_share_' . $token) : false;
        $added = 0;
        // Added to what the visitor already has; nothing is removed.
        foreach (is_array($lines) ? $lines : array() as $line) {
            list($product_id, $quantity, $variation_id, $variation) = $line;
            if (WC()->cart->add_to_cart($product_id, $quantity, $variation_id, $variation)) {
                $added++;
            }
        }
        if ($added) {
            wc_add_notice(__('The shared items were added to your cart.', 'shopglut'), 'success');
        } else {
            wc_add_notice(__('This shared cart link has expired or its items are not available.', 'shopglut'), 'error');
        }
        wp_safe_redirect(wc_get_cart_url());
        exit;
    }

    /**
     * AJAX handler for undoing item removal
     * Stores removed items in session for potential restoration
     */
    public function ajax_undo_remove_item() {
        check_ajax_referer('shopglut_side_cart', 'nonce');

        if (!class_exists('WooCommerce')) {
            wp_send_json_error(array('message' => 'WooCommerce not active'));
        }

        $undo_key = isset($_POST['undo_key']) ? sanitize_text_field(wp_unslash($_POST['undo_key'])) : '';

        if (empty($undo_key)) {
            wp_send_json_error(array('message' => 'Invalid undo key'));
        }

        // Get removed item from session
        $removed_items = WC()->session->get('shopglut_sc_removed_items', array());

        if (!isset($removed_items[$undo_key])) {
            wp_send_json_error(array('message' => 'Removed item not found or expired'));
        }

        $removed_item = $removed_items[$undo_key];

        // Restore the item to cart
        $product_id = $removed_item['product_id'];
        $quantity = $removed_item['quantity'];
        $variation_id = isset($removed_item['variation_id']) ? $removed_item['variation_id'] : 0;
        $cart_item_data = isset($removed_item['cart_item_data']) ? $removed_item['cart_item_data'] : array();

        if ($variation_id > 0) {
            $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity, $variation_id, array(), $cart_item_data);
        } else {
            $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity, 0, array(), $cart_item_data);
        }

        if ($cart_item_key) {
            // Remove from session after successful restore
            unset($removed_items[$undo_key]);
            WC()->session->set('shopglut_sc_removed_items', $removed_items);

            $items_html = $this->get_cart_contents_html();
            $footer_html = $this->get_cart_footer_html();

            wp_send_json_success(array(
                'message' => 'Item restored to cart',
                'items_html' => $items_html,
                'footer_html' => $footer_html,
                'cart_count' => WC()->cart->get_cart_contents_count(),
                'cart_total' => WC()->cart->get_cart_total(),
                'cart_subtotal' => WC()->cart->get_cart_subtotal()
            ));
        } else {
            wp_send_json_error(array('message' => 'Failed to restore item to cart'));
        }
    }

    /**
     * AJAX handler for emptying the cart
     */
    public function ajax_empty_cart() {
        check_ajax_referer('shopglut_side_cart', 'nonce');

        if (!class_exists('WooCommerce')) {
            wp_send_json_error(array('message' => 'WooCommerce not active'));
        }

        // Empty the cart
        WC()->cart->empty_cart();

        $items_html = $this->get_cart_contents_html();
        $footer_html = $this->get_cart_footer_html();

        wp_send_json_success(array(
            'message' => 'Cart has been emptied',
            'items_html' => $items_html,
            'footer_html' => $footer_html,
            'cart_count' => 0,
            'cart_total' => wc_price(0),
            'cart_subtotal' => wc_price(0)
        ));
    }

    /**
     * AJAX handler for applying coupon
     */
    public function ajax_apply_coupon() {
        check_ajax_referer('shopglut_side_cart', 'nonce');

        if (!class_exists('WooCommerce')) {
            wp_send_json_error(array('message' => 'WooCommerce not active'));
        }

        $coupon_code = isset($_POST['coupon_code']) ? sanitize_text_field(wp_unslash($_POST['coupon_code'])) : '';

        if (empty($coupon_code)) {
            wp_send_json_error(array('message' => __('Please enter a coupon code.', 'shopglut')));
        }

        // Apply the coupon
        $applied = WC()->cart->apply_coupon($coupon_code);

        if ($applied) {
            // Clear any notices from WooCommerce
            wc_clear_notices();

            $items_html = $this->get_cart_contents_html();
            $footer_html = $this->get_cart_footer_html();

            $settings = $this->getSettings();
            wp_send_json_success(array(
                'message' => $settings['coupon_success_message'],
                'items_html' => $items_html,
                'footer_html' => $footer_html,
                'cart_count' => WC()->cart->get_cart_contents_count(),
                'cart_total' => WC()->cart->get_cart_total(),
                'cart_subtotal' => WC()->cart->get_cart_subtotal(),
                'applied_coupons' => WC()->cart->get_coupons()
            ));
        } else {
            // Get WooCommerce notices for error message
            $notices = wc_get_notices('notice');
            $error_message = '';

            if (!empty($notices)) {
                foreach ($notices as $notice) {
                    if (isset($notice['notice'])) {
                        $error_message = $notice['notice'];
                        break;
                    }
                }
            }

            wc_clear_notices();

            $settings = $this->getSettings();
            $default_error = $settings['coupon_error_message'];

            wp_send_json_error(array(
                'message' => !empty($error_message) ? $error_message : $default_error
            ));
        }
    }

    /**
     * AJAX handler for removing coupon
     */
    public function ajax_remove_coupon() {
        check_ajax_referer('shopglut_side_cart', 'nonce');

        if (!class_exists('WooCommerce')) {
            wp_send_json_error(array('message' => 'WooCommerce not active'));
        }

        $coupon_code = isset($_POST['coupon_code']) ? sanitize_text_field(wp_unslash($_POST['coupon_code'])) : '';

        if (empty($coupon_code)) {
            wp_send_json_error(array('message' => __('Invalid coupon code.', 'shopglut')));
        }

        // Check if coupon is applied
        $applied_coupons = WC()->cart->get_coupons();

        if (!in_array($coupon_code, $applied_coupons, true)) {
            wp_send_json_error(array('message' => __('Coupon not found in cart.', 'shopglut')));
        }

        // Remove the coupon
        $removed = WC()->cart->remove_coupon($coupon_code);

        if ($removed) {
            // Clear notices
            wc_clear_notices();

            $items_html = $this->get_cart_contents_html();
            $footer_html = $this->get_cart_footer_html();

            wp_send_json_success(array(
                'message' => __('Coupon removed successfully.', 'shopglut'),
                'items_html' => $items_html,
                'footer_html' => $footer_html,
                'cart_count' => WC()->cart->get_cart_contents_count(),
                'cart_total' => WC()->cart->get_cart_total(),
                'cart_subtotal' => WC()->cart->get_cart_subtotal(),
                'applied_coupons' => WC()->cart->get_coupons()
            ));
        } else {
            wc_clear_notices();
            wp_send_json_error(array('message' => __('Failed to remove coupon.', 'shopglut')));
        }
    }

    /**
     * Get cart count based on setting (items or total quantity)
     */
    private function get_cart_count($cart_items) {
        $settings = $this->getSettings();
        $count_type = $settings['basket_count_type'];

        if ($count_type === 'quantity') {
            // Count total quantity of all items
            $count = 0;
            foreach ($cart_items as $cart_item) {
                $count += $cart_item['quantity'];
            }
            return $count;
        } else {
            // Count different items.
            return count($cart_items);
        }
    }

    public static function get_instance() {
        static $instance = null;

        if (is_null($instance)) {
            $instance = new self();
        }

        return $instance;
    }
}
