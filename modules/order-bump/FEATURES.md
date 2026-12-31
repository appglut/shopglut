# Order Bump: Feature Spec

> Old plan. What is built now is listed in `shopglut-order-bump-features.md`.

- **ID**: `order-bump` · **Plugin**: ShopGlut · **Code**: `modules/order-bump/module.php`
- **Benchmarked against**: CartFlows (200k), FunnelKit Funnel Builder (order bumps), WooCommerce Order Bump plugins

## Built (7 Nov)
- [x] One offer: tick adds the product, checkout-only discount, minimum cart total
- [x] Classic checkout

## Free: full
- [ ] Many bumps (own admin list); show the first that matches, or up to N
- [ ] Conditions: cart contains products / categories, cart total min / max, not already in cart
- [ ] Position: before payment, after order review, before Place order
- [ ] 3 designs (dashed box, card with image, minimal); colours; arrow icon
- [ ] Variable product: choose the variation in the bump
- [ ] Block checkout support
- [ ] Discount removed when the bump is unticked; works with coupons

## Pro
- [ ] One-click upsell after payment on the thank-you page (adds to the paid order or a new order)
- [ ] "Upgrade" bump: replace a cart item with a better one
- [ ] A/B test two bumps
- [ ] Report: shown, accepted, extra revenue
- [ ] Conditions: user role, first order, schedule

## Tests
- [ ] Classic and block checkout, coupon + bump discount together

## Settings and Templates (30 Dec 2026)
- Templates tab: 15 free (1-15) and 20 Pro (16-35), each with Preview, Customize, Reset and Apply. Template 1 "Classic" is the look the module had before.
- Shared engine for eleven modules: `includes/kit/` (free) and `includes/class-shopglut-pro-kit.php` (Pro). This module's part is `templates.php`:
  `settings` stay on the Settings tab, `look` belongs to one template, every other option is in Customize and the same for all templates.
- Demo page: `?sg_kit_demo=order-bump:templateN`, shop managers only, with sample products. Card pictures (`images/templates/`) are shots of it: redo them when a design changes.
- Old look settings move to "Classic" once (option `shopglut_kit_order_bump`). Release free and Pro together.
- [x] All 35 templates drawn and viewed; script: every option is in one place only, saving, upgrade, Pro off.
- [ ] Not tested with the new templates: the real checkout, classic and block.
- [ ] Not tested: the other nine themes, real phones.
