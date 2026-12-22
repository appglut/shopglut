/**
 * ShopGlut Mini Cart JavaScript
 * @package ShopGlut
 */

(function($) {
    'use strict';

    const ShopGlutMiniCart = {
        undoTimeout: null,
        mouseOverTimer: null,

        init: function() {
            this.bindEvents();
            this.initAutoClose();
            this.initAutoOpen();
            this.initMouseOverTrigger();
            this.initCustomTrigger();
            this.initThemeCartLink();
            this.initToastContainer();
            this.checkFloatingCartVisibility();
            this.goalsReached = parseInt($('.sg-sc-goal').first().attr('data-reached'), 10) || 0;
            if ($('.shopglut-mini-cart-sidebar[data-sg-open]').length) {
                this.openCart();
            }
        },

        bindEvents: function() {
            // Open cart on floating icon click
            $(document).on('click', '.shopglut-floating-cart', this.openCart.bind(this));

            // Open cart on menu icon click
            $(document).on('click', '.shopglut-menu-cart', this.openCart.bind(this));

            // Close cart
            $(document).on('click', '.shopglut-cart-close', this.closeCart.bind(this));
            $(document).on('click', '.shopglut-mini-cart-overlay', this.closeCart.bind(this));

            // Quantity controls
            $(document).on('click', '.shopglut-quantity-btn.plus', this.increaseQuantity.bind(this));
            $(document).on('click', '.shopglut-quantity-btn.minus', this.decreaseQuantity.bind(this));
            $(document).on('change', '.shopglut-quantity-input', this.updateQuantity.bind(this));

            // Remove item
            $(document).on('click', '.shopglut-cart-item-remove', this.removeItem.bind(this));

            // Undo removal
            $(document).on('click', '.shopglut-undo-button', this.undoRemove.bind(this));

            // Empty cart
            $(document).on('click', '.shopglut-empty-cart-button', this.emptyCart.bind(this));

            // Coupon functionality
            $(document).on('click', '.shopglut-apply-coupon-btn', this.applyCoupon.bind(this));
            $(document).on('click', '.shopglut-remove-coupon', this.removeCoupon.bind(this));
            $(document).on('click', '.shopglut-coupon-toggle', this.toggleCouponSection.bind(this));
            $(document).on('keypress', '.shopglut-coupon-input', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    ShopGlutMiniCart.applyCoupon(e);
                }
            });

            // Order summary toggle
            $(document).on('click', '.shopglut-order-summary-toggle', this.toggleOrderSummary.bind(this));

            // Cart share
            this.bindShare();

            // A coupon the shop offers: fill it in and apply.
            $(document).on('click', '.sg-sc-offer', (e) => {
                const $section = $(e.currentTarget).closest('.shopglut-coupon-content');
                $section.find('.shopglut-coupon-input').val($(e.currentTarget).data('code'));
                $section.find('.shopglut-apply-coupon-btn').trigger('click');
            });

            // Localized numbers arrive as text, and the text "0" counts as true.
            if (Number(shopglut_side_cart.ajax_product)) {
                $(document).on('submit', 'form.cart', this.addFromProductPage.bind(this));
            }

            // Continue shopping
            $(document).on('click', '.shopglut-continue-shopping', this.closeCart.bind(this));

            // A shopper who is still using the drawer (plus, minus, coupon, typing) keeps it open:
            // every tap or key inside it restarts the auto-close timer. Registered after the close
            // handlers, so a tap on a close button has already closed the drawer and nothing restarts.
            $(document).on('click keydown input', '.shopglut-mini-cart-sidebar', () => {
                if ($('.shopglut-mini-cart-sidebar').hasClass('active')) {
                    this.initAutoClose();
                }
            });

            // Listen for WooCommerce add to cart events
            $(document.body).on('added_to_cart', this.onProductAdded.bind(this));

            // Block themes: WooCommerce blocks (Product Collection, Add to Cart button) fire a DOM event instead of the jQuery one.
            document.body.addEventListener('wc-blocks_added_to_cart', () => this.onProductAdded());
            document.body.addEventListener('wc-blocks_removed_from_cart', () => this.refreshCart());
        },

        /**
         * Initialize mouse over trigger
         */
        initMouseOverTrigger: function() {
            if (!shopglut_side_cart.trigger_mouse_over) {
                return;
            }

            const self = this;
            const delay = shopglut_side_cart.mouse_over_delay || 300;

            // Mouse over on floating cart
            $(document).on('mouseenter', '.shopglut-floating-cart', function() {
                self.mouseOverTimer = setTimeout(function() {
                    self.openCart();
                }, delay);
            });

            $(document).on('mouseleave', '.shopglut-floating-cart', function() {
                if (self.mouseOverTimer) {
                    clearTimeout(self.mouseOverTimer);
                }
            });

            // Mouse over on menu cart
            $(document).on('mouseenter', '.shopglut-menu-cart', function() {
                self.mouseOverTimer = setTimeout(function() {
                    self.openCart();
                }, delay);
            });

            $(document).on('mouseleave', '.shopglut-menu-cart', function() {
                if (self.mouseOverTimer) {
                    clearTimeout(self.mouseOverTimer);
                }
            });

            // Don't close on mouse leave if it was opened by hover
            $(document).on('mouseleave', '.shopglut-mini-cart-sidebar', function() {
                // Optional: close when mouse leaves sidebar
            });

            $(document).on('mouseenter', '.shopglut-mini-cart-sidebar', function() {
                if (self.mouseOverTimer) {
                    clearTimeout(self.mouseOverTimer);
                }
            });
        },

        /**
         * Initialize custom trigger class
         */
        initCustomTrigger: function() {
            if (!shopglut_side_cart.custom_trigger_class) {
                return;
            }

            const triggerClass = shopglut_side_cart.custom_trigger_class.trim();
            if (!triggerClass) {
                return;
            }

            const self = this;
            $(document).on('click', '.' + triggerClass, function(e) {
                e.preventDefault();
                self.openCart();
            });
        },

        /**
         * The cart icon or link in the theme's header opens the drawer (a theme's own link goes to the cart page).
         * Not on the cart and checkout pages, where the link has to lead somewhere, and not with a modifier key.
         */
        initThemeCartLink: function() {
            // WordPress hands numbers over as strings, and "0" is true in JavaScript.
            if (!parseInt(shopglut_side_cart.open_header_cart, 10) || parseInt(shopglut_side_cart.on_cart_page, 10) || !shopglut_side_cart.cart_url) {
                return;
            }
            const trim = (url) => String(url || '').split('#')[0].split('?')[0].replace(/\/+$/, '');
            const cartUrl = trim(shopglut_side_cart.cart_url);
            const self = this;
            $(document).on('click', 'header a[href], .site-header a[href], #masthead a[href], .sgt-scope .rail a[href]', function(e) {
                if (e.which > 1 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || trim(this.getAttribute('href')) !== cartUrl) {
                    return;
                }
                // The module's own menu item and button open the drawer themselves.
                if ($(this).closest('.shopglut-menu-cart, .shopglut-floating-cart, .shopglut-mini-cart-sidebar').length) {
                    return;
                }
                e.preventDefault();
                self.openCart();
            });
        },

        /**
         * Initialize auto open on first visit if cart has items
         */
        initAutoOpen: function() {
            if (!shopglut_side_cart.auto_open_toggle) {
                return;
            }

            // Check if we've already shown auto open
            if (sessionStorage.getItem('shopglut_sc_auto_opened')) {
                return;
            }

            // Get cart count from the DOM
            const cartCount = parseInt($('.shopglut-cart-count').text()) || 0;

            if (cartCount > 0) {
                // Mark as opened
                sessionStorage.setItem('shopglut_sc_auto_opened', 'true');

                // Open cart after a short delay
                setTimeout(function() {
                    ShopGlutMiniCart.openCart();
                }, 500);
            }
        },

        /**
         * Check and update floating cart visibility based on cart contents
         */
        checkFloatingCartVisibility: function() {
            if (!shopglut_side_cart.hide_toggle_empty) {
                return;
            }

            const cartCount = parseInt($('.shopglut-cart-count').text()) || 0;
            const $floatingCart = $('.shopglut-floating-cart');

            if (cartCount === 0) {
                $floatingCart.addClass('shopglut-hidden');
            } else {
                $floatingCart.removeClass('shopglut-hidden');
            }
        },

        openCart: function(e) {
            if (e) {
                e.preventDefault();
            }

            $('.shopglut-mini-cart-overlay').addClass('active');
            $('.shopglut-mini-cart-sidebar').addClass('active');
            $('body').css('overflow', 'hidden');

            // Reset auto-close timer
            this.initAutoClose();
        },

        closeCart: function(e) {
            if (e) {
                e.preventDefault();
            }

            $('.shopglut-mini-cart-overlay').removeClass('active');
            $('.shopglut-mini-cart-sidebar').removeClass('active');
            $('body').css('overflow', '');

            // Clear auto-close timer
            this.clearAutoClose();
        },

        increaseQuantity: function(e) {
            e.preventDefault();
            const $input = $(e.currentTarget).siblings('.shopglut-quantity-input');
            const currentVal = parseInt($input.val()) || 1;
            $input.val(currentVal + 1).trigger('change');
        },

        decreaseQuantity: function(e) {
            e.preventDefault();
            const $input = $(e.currentTarget).siblings('.shopglut-quantity-input');
            const currentVal = parseInt($input.val()) || 1;
            if (currentVal > 1) {
                $input.val(currentVal - 1).trigger('change');
            }
        },

        updateQuantity: function(e) {
            const $input = $(e.currentTarget);
            const cartKey = $input.data('cart-key');
            const quantity = parseInt($input.val()) || 1;

            if (quantity < 1) {
                $input.val(1);
                return;
            }

            this.updateCartItem(cartKey, quantity);
        },

        updateCartItem: function(cartKey, quantity) {
            const $cartItem = $('[data-cart-key="' + cartKey + '"]').closest('.shopglut-cart-item');

            $cartItem.addClass('shopglut-cart-loading');

            $.ajax({
                url: shopglut_side_cart.ajax_url,
                type: 'POST',
                data: {
                    action: 'shopglut_sc_minicart_update_quantity',
                    cart_key: cartKey,
                    quantity: quantity,
                    nonce: shopglut_side_cart.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.refreshCart();
                    } else {
                        // Check if this is a max quantity error
                        if (response.data && response.data.max_quantity_message) {
                            this.showNotification(response.data.message || shopglut_side_cart.i18n.max_quantity, 'error');
                            // Reset quantity to previous value
                            const $input = $('[data-cart-key="' + cartKey + '"]');
                            const previousQty = parseInt($input.attr('data-previous-qty')) || 1;
                            $input.val(previousQty);
                        } else {
                            this.showNotification(response.data.message || 'Failed to update cart', 'error');
                        }
                        $cartItem.removeClass('shopglut-cart-loading');
                    }
                },
                error: () => {
                    this.showNotification('Failed to update cart', 'error');
                    $cartItem.removeClass('shopglut-cart-loading');
                }
            });
        },

        removeItem: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const cartKey = $button.data('cart-key');
            const $cartItem = $button.closest('.shopglut-cart-item');

            if (Number(shopglut_side_cart.confirm_remove) && !confirm(shopglut_side_cart.i18n.remove_confirm || 'Remove this item from cart?')) {
                return;
            }

            $cartItem.addClass('shopglut-cart-loading');

            // First, get a fresh nonce and session token
            $.ajax({
                url: shopglut_side_cart.ajax_url,
                type: 'POST',
                data: {
                    action: 'shopglut_sc_get_nonce',
                    cart_key: cartKey
                },
                success: (response) => {
                    if (response.success && response.data.nonce) {
                        shopglut_side_cart.nonce = response.data.nonce;
                        // Use fresh nonce and session token for the actual delete request
                        this.removeItemWithNonce(cartKey, response.data.nonce, response.data.session_token, $cartItem);
                    } else {
                        this.showNotification('Failed to get security token', 'error');
                        $cartItem.removeClass('shopglut-cart-loading');
                    }
                },
                error: () => {
                    this.showNotification('Failed to get security token', 'error');
                    $cartItem.removeClass('shopglut-cart-loading');
                }
            });
        },

        removeItemWithNonce: function(cartKey, nonce, sessionToken, $cartItem) {
            const ajaxData = {
                action: 'shopglut_sc_minicart_remove_item',
                cart_key: cartKey,
                nonce: nonce
            };

            // Add session token if available
            if (sessionToken) {
                ajaxData.session_token = sessionToken;
            }

            $.ajax({
                url: shopglut_side_cart.ajax_url,
                type: 'POST',
                data: ajaxData,
                success: (response) => {
                    if (response.success) {
                        // Check if undo is available
                        if (response.data.can_undo && response.data.undo_key && shopglut_side_cart.enable_undo_removal) {
                            this.showUndoNotification(response.data.undo_key);
                        } else {
                            this.showNotification(shopglut_side_cart.i18n.item_removed || 'Item removed from cart', 'success');
                        }
                        this.refreshCart();
                    } else {
                        this.showNotification(response.data.message || 'Failed to remove item', 'error');
                        $cartItem.removeClass('shopglut-cart-loading');
                    }
                },
                error: () => {
                    this.showNotification('Failed to remove item', 'error');
                    $cartItem.removeClass('shopglut-cart-loading');
                }
            });
        },

        showUndoNotification: function(undoKey) {
            // Clear any existing undo timeout
            if (this.undoTimeout) {
                clearTimeout(this.undoTimeout);
            }

            const undoText = shopglut_side_cart.i18n.undo || 'Undo';
            const itemRemovedText = shopglut_side_cart.i18n.item_removed || 'Item removed from cart';

            const $notification = $(
                '<div class="shopglut-cart-notification undo" data-undo-key="' + undoKey + '">' +
                    '<span>' + itemRemovedText + '</span> ' +
                    '<button class="shopglut-undo-button">' + undoText + '</button>' +
                '</div>'
            );

            $('body').append($notification);

            // Set timeout to hide undo option
            const timeout = shopglut_side_cart.undo_timeout || 10000;
            this.undoTimeout = setTimeout(() => {
                $notification.fadeOut(300, function() {
                    $(this).remove();
                });
            }, timeout);
        },

        undoRemove: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const $notification = $button.closest('.shopglut-cart-notification');
            const undoKey = $notification.data('undo-key');

            if (!undoKey) {
                return;
            }

            // Clear the timeout
            if (this.undoTimeout) {
                clearTimeout(this.undoTimeout);
                this.undoTimeout = null;
            }

            $.ajax({
                url: shopglut_side_cart.ajax_url,
                type: 'POST',
                data: {
                    action: 'shopglut_sc_undo_remove_item',
                    undo_key: undoKey,
                    nonce: shopglut_side_cart.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.refreshCart();
                        this.showNotification('Item restored to cart', 'success');
                    } else {
                        this.showNotification(response.data.message || 'Failed to restore item', 'error');
                    }
                    $notification.remove();
                },
                error: () => {
                    this.showNotification('Failed to restore item', 'error');
                    $notification.remove();
                }
            });
        },

        emptyCart: function(e) {
            e.preventDefault();

            if (Number(shopglut_side_cart.confirm_empty) && !confirm(shopglut_side_cart.i18n.empty_cart_confirm || 'Are you sure you want to empty your cart?')) {
                return;
            }

            const $button = $(e.currentTarget);
            $button.prop('disabled', true).text('Emptying...');

            $.ajax({
                url: shopglut_side_cart.ajax_url,
                type: 'POST',
                data: {
                    action: 'shopglut_sc_empty_cart',
                    nonce: shopglut_side_cart.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.refreshCart();
                        this.showNotification(shopglut_side_cart.i18n.cart_emptied || 'Cart has been emptied', 'success');
                    } else {
                        this.showNotification(response.data.message || 'Failed to empty cart', 'error');
                    }
                    $button.prop('disabled', false).text('Empty Cart');
                },
                error: () => {
                    this.showNotification('Failed to empty cart', 'error');
                    $button.prop('disabled', false).text('Empty Cart');
                }
            });
        },

        /**
         * Apply coupon
         */
        applyCoupon: function(e) {
            e.preventDefault();

            const $input = $(e.currentTarget).closest('.shopglut-coupon-form').find('.shopglut-coupon-input');
            const couponCode = $input.val().trim();

            if (!couponCode) {
                this.showCouponMessage(shopglut_side_cart.i18n.enter_coupon_code || 'Please enter a coupon code.', 'error');
                return;
            }

            const $button = $(e.currentTarget).hasClass('shopglut-apply-coupon-btn')
                ? $(e.currentTarget)
                : $(e.currentTarget).closest('.shopglut-coupon-form').find('.shopglut-apply-coupon-btn');

            $button.prop('disabled', true).text('Applying...');

            $.ajax({
                url: shopglut_side_cart.ajax_url,
                type: 'POST',
                data: {
                    action: 'shopglut_sc_apply_coupon',
                    coupon_code: couponCode,
                    nonce: shopglut_side_cart.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.refreshCart();
                        this.showNotification(response.data.message || shopglut_side_cart.i18n.coupon_applied, 'success');
                        $input.val('');
                    } else {
                        this.showCouponMessage(response.data.message || shopglut_side_cart.i18n.coupon_error, 'error');
                    }
                    $button.prop('disabled', false).text(shopglut_side_cart.i18n.apply_coupon || 'Apply');
                },
                error: () => {
                    this.showCouponMessage(shopglut_side_cart.i18n.coupon_error || 'Failed to apply coupon', 'error');
                    $button.prop('disabled', false).text(shopglut_side_cart.i18n.apply_coupon || 'Apply');
                }
            });
        },

        /**
         * Remove coupon
         */
        removeCoupon: function(e) {
            e.preventDefault();
            e.stopPropagation();

            const $couponElement = $(e.currentTarget).closest('.shopglut-applied-coupon');
            const couponCode = $couponElement.data('coupon-code');

            if (!couponCode) {
                return;
            }

            const $button = $(e.currentTarget);
            $button.prop('disabled', true);

            $.ajax({
                url: shopglut_side_cart.ajax_url,
                type: 'POST',
                data: {
                    action: 'shopglut_sc_remove_coupon',
                    coupon_code: couponCode,
                    nonce: shopglut_side_cart.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.refreshCart();
                        this.showNotification(response.data.message || shopglut_side_cart.i18n.coupon_removed, 'success');
                    } else {
                        this.showCouponMessage(response.data.message || 'Failed to remove coupon', 'error');
                    }
                },
                error: () => {
                    this.showCouponMessage('Failed to remove coupon', 'error');
                    $button.prop('disabled', false);
                }
            });
        },

        /**
         * Toggle coupon section (collapsible)
         */
        toggleCouponSection: function(e) {
            e.preventDefault();
            const $section = $(e.currentTarget).closest('.shopglut-coupon-section');
            const $content = $section.find('.shopglut-coupon-content');
            const $icon = $(e.currentTarget).find('.shopglut-coupon-toggle-icon');

            // Slide before the class changes: the class hides the box by itself, and the slide would then close it again.
            $content.slideToggle(300);
            $section.toggleClass('collapsed');
            $icon.toggleClass('is-open');
        },

        /**
         * Show coupon message in the coupon section
         */
        showCouponMessage: function(message, type) {
            const $messageEl = $('.shopglut-coupon-message');
            if ($messageEl.length) {
                $messageEl.removeClass('success error').addClass(type).text(message).fadeIn();

                // Auto hide after 3 seconds
                setTimeout(() => {
                    $messageEl.fadeOut();
                }, 3000);
            } else {
                // Fallback to regular notification
                this.showNotification(message, type);
            }
        },

        /**
         * Toggle order summary section
         */
        toggleOrderSummary: function(e) {
            e.preventDefault();
            const $summary = $(e.currentTarget).closest('.shopglut-order-summary');
            const $content = $summary.find('.shopglut-order-summary-content');
            const $icon = $(e.currentTarget).find('.shopglut-ic');

            $content.slideToggle(300);
            $icon.toggleClass('is-open');
            $summary.toggleClass('collapsed');
        },

        refreshCart: function() {
            $.ajax({
                url: shopglut_side_cart.ajax_url,
                type: 'POST',
                data: {
                    action: 'shopglut_sc_get_mini_cart',
                    nonce: shopglut_side_cart.nonce
                },
                success: (response) => {
                    if (response.success) {
                        $('.shopglut-cart-items').html(response.data.items_html);
                        $('.shopglut-cart-footer').html(response.data.footer_html).toggle((response.data.cart_count || 0) > 0);

                        // Update cart count badges
                        const count = response.data.display_count || 0;
                        $('.shopglut-floating-cart-badge, .shopglut-menu-cart-count').text(count).toggle(count > 0);
                        $('.shopglut-cart-count').text(count);
                        $('.sg-sc-menu-total').html(response.data.cart_total || '');
                        $('.shopglut-menu-cart-item.sg-hide-empty').toggle(count > 0);
                        this.celebrate();
                        $(document).trigger('shopglut_side_cart_refreshed', [response.data]);

                        // Check floating cart visibility
                        this.checkFloatingCartVisibility();
                    }
                }
            });
        },

        onProductAdded: function(e, fragments, cart_hash, $button) {
            // Refresh cart content
            this.refreshCart();

            // Auto-open cart if enabled
            if (shopglut_side_cart.auto_open === '1') {
                setTimeout(() => {
                    this.openCart();
                }, 300);
            }

            // Show notification
            this.showNotification(shopglut_side_cart.i18n.added_to_cart || 'Product added to cart', 'success');
        },

        /** The share box: send the cart by email or copy its link. */
        bindShare: function() {
            const post = (data) => $.post(shopglut_side_cart.ajax_url, $.extend({ nonce: shopglut_side_cart.nonce }, data));
            const note = (text) => $('.sg-sc-share-note').text(text || '');
            const close = () => { $('.sg-sc-share').attr('hidden', true); note(''); };

            $(document).on('click', '.shopglut-cart-share-button', (e) => {
                e.preventDefault();
                this.clearAutoClose();
                $('.sg-sc-share').first().removeAttr('hidden');
            });
            $(document).on('click', '.sg-sc-share-close', close);
            $(document).on('click', '.sg-sc-share', function(e) {
                if (e.target === this) {
                    close();
                }
            });
            $(document).on('click', '.sg-sc-share-copy', function() {
                const $button = $(this);
                post({ action: 'shopglut_sc_generate_share_url' }).done((r) => {
                    if (!r.success) {
                        note(r.data && r.data.message);
                        return;
                    }
                    const shown = () => note(r.data.share_url);
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(r.data.share_url).then(() => note($button.data('done')), shown);
                    } else {
                        shown();
                    }
                });
            });
            $(document).on('submit', '.sg-sc-share-box', function(e) {
                e.preventDefault();
                const form = this;
                const $send = $(form).find('.sg-sc-share-send').prop('disabled', true);
                const data = { action: 'shopglut_sc_send_cart_email' };
                $(form).serializeArray().forEach((one) => { data[one.name] = one.value; });
                note(shopglut_side_cart.i18n.sending);
                post(data)
                    .done((r) => {
                        note(r.success ? shopglut_side_cart.i18n.cart_sent : (r.data && r.data.message));
                        if (r.success) {
                            form.reset();
                        }
                    })
                    .fail(() => note(shopglut_side_cart.i18n.send_failed))
                    .always(() => $send.prop('disabled', false));
            });
        },

        /**
         * Add to cart on a product page without leaving it. The whole form is posted to the same address
         * WooCommerce would use, so variations and fields added by other features go with it.
         */
        addFromProductPage: function(e) {
            const form = e.currentTarget;
            const button = (e.originalEvent && e.originalEvent.submitter) || form.querySelector('.single_add_to_cart_button');
            // Grouped and external products, and anything another script already handles, stay as they are.
            if (e.isDefaultPrevented() || !button || button.classList.contains('disabled') || form.classList.contains('grouped_form') || (form.method || '').toLowerCase() !== 'post') {
                return;
            }
            e.preventDefault();
            const data = new FormData(form);
            if (button.name && !data.has(button.name)) {
                data.append(button.name, button.value);
            }
            button.classList.add('loading');
            fetch(form.getAttribute('action') || window.location.href, { method: 'POST', body: data, credentials: 'same-origin' })
                .then((response) => response.text())
                .then((html) => {
                    const page = new DOMParser().parseFromString(html, 'text/html');
                    const error = page.querySelector('.woocommerce-error li, .woocommerce-error, .wc-block-components-notice-banner.is-error');
                    if (error) {
                        this.showNotification($('<i>').text(error.textContent.trim()).html(), 'error');
                    } else {
                        $(document.body).trigger('wc_fragment_refresh');
                        this.onProductAdded();
                    }
                })
                .catch(() => form.submit())
                .finally(() => button.classList.remove('loading'));
        },

        /** A little confetti when the cart reaches another goal. */
        celebrate: function() {
            const reached = parseInt($('.sg-sc-goal').first().attr('data-reached'), 10) || 0;
            const before = this.goalsReached;
            this.goalsReached = reached;
            if (!Number(shopglut_side_cart.celebrate) || before === undefined || reached <= before || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            const $box = $('<div class="sg-sc-confetti" aria-hidden="true"></div>');
            const colours = ['#f43f5e', '#f59e0b', '#22c55e', '#3b82f6', '#a855f7'];
            for (let i = 0; i < 40; i++) {
                $('<i></i>').css({ left: Math.random() * 100 + '%', background: colours[i % colours.length], animationDelay: Math.random() * 0.4 + 's' }).appendTo($box);
            }
            $('.shopglut-mini-cart-sidebar').append($box);
            setTimeout(() => $box.remove(), 2200);
        },

        initAutoClose: function() {
            this.clearAutoClose();

            const autoCloseTime = parseInt(shopglut_side_cart.auto_close_time || 0);

            if (autoCloseTime > 0) {
                this.autoCloseTimer = setTimeout(() => {
                    this.closeCart();
                }, autoCloseTime * 1000);
            }
        },

        clearAutoClose: function() {
            if (this.autoCloseTimer) {
                clearTimeout(this.autoCloseTimer);
                this.autoCloseTimer = null;
            }
        },

        showNotification: function(message, type) {
            // Check if toast notifications are enabled
            const enableToasts = shopglut_side_cart.enable_toast_notifications !== undefined
                ? shopglut_side_cart.enable_toast_notifications
                : true;

            if (!enableToasts) {
                // Fallback to old notification style if toasts are disabled
                const $notification = $('<div class="shopglut-cart-notification ' + type + '">' + message + '</div>');
                $('body').append($notification);
                setTimeout(() => {
                    $notification.fadeOut(300, function() {
                        $(this).remove();
                    });
                }, 3000);
                return;
            }

            // Use toast notification system
            this.showToast(message, type);
        },

        showToast: function(message, type) {
            type = type || 'info';
            const position = shopglut_side_cart.notification_position || 'top-right';
            const duration = 4000; // 4 seconds

            // Get or create toast container
            let $container = $('.shopglut-toast-container.position-' + position);
            if ($container.length === 0) {
                $container = $('<div class="shopglut-toast-container position-' + position + '"></div>');
                $('body').append($container);
            }

            // Create toast element
            const $toast = $(`
                <div class="shopglut-toast ${type}">
                    <div class="shopglut-toast-icon"></div>
                    <div class="shopglut-toast-content">${message}</div>
                    <button class="shopglut-toast-close">&times;</button>
                    <div class="shopglut-toast-progress" style="animation-duration: ${duration}ms;"></div>
                </div>
            `);

            // Add close button functionality
            $toast.find('.shopglut-toast-close').on('click', function() {
                $toast.addClass('removing');
                setTimeout(function() {
                    $toast.remove();
                }, 300);
            });

            // Add toast to container
            $container.append($toast);

            // Auto-remove after duration
            setTimeout(function() {
                $toast.addClass('removing');
                setTimeout(function() {
                    $toast.remove();
                }, 300);
            }, duration);
        },

        initToastContainer: function() {
            // Create initial toast container based on settings
            const position = shopglut_side_cart.notification_position || 'top-right';
            if ($('.shopglut-toast-container').length === 0) {
                $('<div class="shopglut-toast-container position-' + position + '"></div>').appendTo('body');
            }
        },
    };

    // Initialize on document ready
    $(document).ready(function() {
        ShopGlutMiniCart.init();
    });

    // Make it globally available
    window.ShopGlutMiniCart = ShopGlutMiniCart;

})(jQuery);
