# Product Comparison: Feature Spec

> **2026-11-27:** the module is now in the free plugin with 10 free templates; ShopGlut Pro adds 10 more
> (`modules/product-comparison` in ShopGlut Pro). Built so far: the card button on page designs, the popup or table, and
> the template choice. The rest of the plan below is not built.

# Product Comparison (Pro module): Feature Spec

- **ID**: `product-comparison`
- **Status**: registered as "Coming soon" (`ShopGlut_Pro_Planned_Module`). To ship it, replace that with a
  `ShopGlut_Module` subclass.
- **Type**: builder. Each layout is a compare table design; settings hold the global options.
- **Referenced by free templates**: Product Page ("Enable Product Comparison", "Select Comparison Layout",
  button position) and Shop & Archive (compare button, icons, colors, shown always or on hover). Those options
  must read this module's layouts.
- **Benchmarked against**: YITH WooCommerce Compare (100k), WPC Smart Compare (70k).

Tags: **[N]** new (no code exists yet).

> This is a Pro-only module. Section 1 is the base that ships with Pro; section 2 is the advanced tier.
> The free plugin only shows the locked teaser and the cross-module options.

---

## 1. Core
### Compare button
- On the single product page (positions: before or after add to cart, next to the wishlist button), on shop and archive cards, and by shortcode or block. **[N]**
- Button or icon only; text before and after adding; icons; colors. **[N]**
- Limit to chosen categories; hide for chosen products. **[N]**

### Compare list
- Stored in a cookie or session for guests and in user meta for logged-in users, with a merge on login. **[N]**
- Maximum number of products (default 4). **[N]**
- AJAX add and remove; updates the counter. **[N]**

### Floating compare bar
- A bottom bar with thumbnails, "Compare now", "Clear all" and remove per item; collapsible. **[N]**
- Colors and position. **[N]**

### Compare table
- Opens in a popup (or on a chosen page with `[shopglut_compare]`). **[N]**
- Choose the rows and their order (drag and drop): image, title, price, rating, add to cart, description,
  SKU, stock, weight, dimensions, each attribute, custom fields. **[N]**
- Remove a product from the table; add to cart from the table. **[N]**
- Responsive: horizontal scroll with a sticky first column on mobile. **[N]**
- Table layouts (layouts = designs): classic, cards, minimal, dark. **[N]**

## 2. Advanced
- **Highlight differences / hide similarities** toggle. **[N]** (benchmark: WPC)
- **Sticky header row and first column**. **[N]**
- **Search to add products** inside the table, with suggestions from the same category. **[N]**
- **Related products** when the table is empty. **[N]**
- **Restrict comparison to one category** (warn when mixing categories). **[N]**
- **Share comparison link** (rebuilds the list from the URL). **[N]**
- **Print / PDF** of the table. **[N]**
- **Quick comparison table** on the single product page (this product compared with related or chosen products). **[N]**
- **Integrations**: Variation Swatches (attribute colors in rows), Product Badges, Wishlist (move to wishlist), Quick View. **[N]**
- **Analytics**: the most-compared products. **[N]**

### More options (found in the YITH Compare and WPC Smart Compare settings code)
- **Button**:
  - more positions: above the title, above add to cart, above related products, a shortcode only
  - text and icon (left, right, icon only)
  - extra classes
  - **remove when clicked again**
  - "Add to compare" only, or open the compare view right away

  **[N]**
- **What a click does**: open the bar, the sidebar, the table popup, the comparison page, or nothing. **[N]**
- **Comparison sidebar** view (a drawer), alongside the bar and table views. **[N]**
- **Bar**: "Add more" button with the number of extra slots, "Remove all" (with a confirm step), click
  outside to hide, the bar's position and bubble style. **[N]**
- **Table**:
  - **label column** on or off
  - **freeze the first row and column**
  - **hide a row when it's empty**
  - image size
  - link to each product
  - table title
  - buttons: settings (viewers toggle fields themselves), print, share, remove
  - **compare variations** separately

  **[N]**
- **Fields**:
  - default fields: image, name, price, rating, availability, description, add to cart, SKU, weight,
    dimensions, additional information
  - all attributes or chosen ones
  - custom attributes, custom fields (meta)
  - custom text or shortcode rows
  - drag to reorder

  **[N]**
- **Quick comparison table** on the single product page: its position (before or after), the products to
  compare (related, upsells, cross-sells or manual), and a limit. **[N]**
- **Menu item** with a counter, and the action when it's clicked; reload the count on page load. **[N]**
- **Comparison page** in My Account; turn comparison off for guests; hide it on the cart and checkout pages. **[N]**
- **Smart filter** by a chosen taxonomy inside the table. **[N]**
- **Several comparison tables** (YITH Premium: several tables, each with its own settings, that can be cloned). **[N]**
- **Message position** for "Added" and limit notices. **[N]**

### Pass 2: found in the YITH Compare and WPC code
- **Button types**: textual link, button, or **checkbox** ("Compare ☐"). **[N]** (YITH)
- **When the table opens**: as soon as a product is added, or when the user clicks "View comparison". **[N]** (YITH)
- **Repeat the price and add-to-cart rows** at the bottom of long tables. **[N]** (YITH)
- **Image**: use the thumbnail or the original format; force a crop to the thumbnail size. **[N]**
- **Counter widget**: number only, or number with text; a counter icon; hide it when empty. **[N]** (YITH)
- **Compare widget** for the sidebar (the list, with remove links). **[N]**
- **Shortcode builder**: saved shortcodes for chosen products, so a fixed comparison can sit on any page. **[N]** (YITH)
- **Notices with `{name}`**: "{name} has been added", "removed", "already in the list". **[N]** (WPC)

## 3. Acceptance checklist
- [ ] Buttons work on cached pages (their state is loaded by AJAX).
- [ ] Attribute rows show every attribute used by the products being compared, and an empty cell is shown as "—".
- [ ] When the most allowed is reached, a clear message shows instead of failing silently.
- [ ] When the module is off, the free templates' compare options are hidden and output nothing.

## Settings and Templates (30 Dec 2026)
- Templates tab: 15 free (1-15) and 20 Pro (16-35), each with Preview, Customize, Reset and Apply. Template 1 "Classic" is the look the module had before.
- Shared engine for eleven modules: `includes/kit/` (free) and `includes/class-shopglut-pro-kit.php` (Pro). This module's part is `templates.php`:
  `settings` stay on the Settings tab, `look` belongs to one template, every other option is in Customize and the same for all templates.
- Demo page: `?sg_kit_demo=product-comparison:templateN`, shop managers only, with sample products. Card pictures (`images/templates/`) are shots of it: redo them when a design changes.
- Old look settings move to "Classic" once (option `shopglut_kit_product_comparison`). Release free and Pro together.
- [x] All 35 templates drawn and viewed; script: every option is in one place only, saving, upgrade, Pro off.
- [x] Chrome, shop page: button, bar and window (template 4).
- [ ] Not tested: the other nine themes, real phones.
