# Sale Countdown & Low Stock: Feature Spec

- **ID**: `urgency` · **Plugin**: ShopGlut · **Code**: `modules/urgency/module.php`
- **Benchmarked against**: Countix Sales Countdown (6k), Merchant (9k), Sales Countdown Timer by VillaTheme, CodeCanyon urgency plugins
- **Rule**: only real data (real sale dates, real stock, real orders). No fake counters.

## Built (7 Nov)
- [x] Countdown to the product's sale end date
- [x] Low stock message with a threshold
- [x] On product pages and shop cards

## Free: full
- [ ] Countdown styles: inline text, boxes (days / hours / min / sec), compact; colours
- [ ] Position: before / after price, before / after add to cart
- [ ] Variable products: countdown of the chosen variation
- [ ] Hide when the sale has ended (no page reload needed)
- [ ] Low stock: text with `{stock}`, stock progress bar ("70% sold") from stock and total sales, colours by level
- [ ] "Sale starts in" countdown for scheduled sales
- [ ] Works with cached pages (end time sent as a timestamp, counted in the browser)

## Pro
- [ ] Campaign countdowns: one end date for chosen categories / products (Black Friday), with a sticky top bar
- [ ] "X sold in the last 24 hours" from real orders
- [ ] "X people are viewing this" from real visits (counted for the last 5 minutes)
- [ ] Cart timer: "Your cart is reserved for 10:00" on cart and checkout (message only, no fake stock)
- [ ] Flash sale schedules that change prices at the start and end (uses BusinessGlut discount rules)
- [ ] More countdown designs (flip, circle)

## Tests
- [ ] Simple and variable products with and without sale dates, timezone check
- [ ] Page cache on: countdown still correct

## Settings and Templates (30 Dec 2026)
- Templates tab: 15 free (1-15) and 20 Pro (16-35), each with Preview, Customize, Reset and Apply. Template 1 "Classic" is the look the module had before.
- Shared engine for eleven modules: `includes/kit/` (free) and `includes/class-shopglut-pro-kit.php` (Pro). This module's part is `templates.php`:
  `settings` stay on the Settings tab, `look` belongs to one template, every other option is in Customize and the same for all templates.
- Demo page: `?sg_kit_demo=urgency:templateN`, shop managers only, with sample products. Card pictures (`images/templates/`) are shots of it: redo them when a design changes.
- Old look settings move to "Classic" once (option `shopglut_kit_urgency`). Release free and Pro together.
- [x] All 35 templates drawn and viewed; script: every option is in one place only, saving, upgrade, Pro off.
- [x] Chrome: Customize, saving, Reset, Apply; real product page (1, 4, 7, 27), also phone width.
- [ ] Not tested: the other nine themes, real phones.
