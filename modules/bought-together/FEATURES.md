# Frequently Bought Together: Feature Spec

> Old plan. What is built now is listed in `shopglut-bought-together-features.md`.

- **ID**: `bought-together` · **Plugin**: ShopGlut · **Code**: `modules/bought-together/module.php`
- **Benchmarked against**: WPC Frequently Bought Together (10k), YITH Frequently Bought Together, Merchant (bundle module)

## Built (7 Nov)
- [x] Suggestions from past orders, upsells or cross-sells
- [x] Tick boxes and live total
- [x] One button adds all ticked products

## Free: full
- [ ] Manual list per product (Linked products tab), mixed with automatic sources
- [ ] Co-purchase data built in the background (daily cron, saved per product) so pages stay fast
- [ ] Layouts: images with "+" signs, list, compact
- [ ] Variable products: choose the variation inline
- [ ] Discount when all items are bought together (% or fixed, shown in cart)
- [ ] Hide out-of-stock items; minimum items to show the box
- [ ] Position: after add to cart, after summary, in a tab; shortcode
- [ ] Classic and block cart

## Pro
- [ ] Discount tiers (2 items 5%, 3 items 10%)
- [ ] Show the box in the side cart and on the cart page
- [ ] Rules by category ("for phones, suggest cases")
- [ ] Report: views, bundles added, extra revenue
- [ ] AI recommendations (phase P3)

## Tests
- [ ] Discount stays correct when one item is removed from the cart

## Settings and Templates (30 Dec 2026)
- Templates tab: 15 free (1-15) and 20 Pro (16-35), each with Preview, Customize, Reset and Apply. Template 1 "Classic" is the look the module had before.
- Shared engine for eleven modules: `includes/kit/` (free) and `includes/class-shopglut-pro-kit.php` (Pro). This module's part is `templates.php`:
  `settings` stay on the Settings tab, `look` belongs to one template, every other option is in Customize and the same for all templates.
- Demo page: `?sg_kit_demo=bought-together:templateN`, shop managers only, with sample products. Card pictures (`images/templates/`) are shots of it: redo them when a design changes.
- Old look settings move to "Classic" once (option `shopglut_kit_bought_together`). Release free and Pro together.
- [x] All 35 templates drawn and viewed; script: every option is in one place only, saving, upgrade, Pro off.
- [x] Real product page (1, 4, 7, 27), also phone width.
- [ ] Not tested: the other nine themes, real phones.
