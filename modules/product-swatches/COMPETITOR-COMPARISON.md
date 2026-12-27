# Variation Swatches: competitor features and our plan

Made 2026-11-29 from the `readme.txt` files and setting labels in the code of the 12 swatches plugins in
`wp-content/plugins`. Pro features are known only from each readme: their Pro code is not in the folder.

| Key | Plugin | Version |
|-----|--------|---------|
| A | woo-variation-swatches (StorePress) | 2.6.2 |
| B | variation-swatches-for-woocommerce (AOVUP) | 2.2.10 |
| C | variation-swatches-woo (CartFlows) | 1.0.14 |
| D | woo-product-variation-swatches (RadiusTheme) | 2.5.3 |
| E | product-variation-swatches-for-woocommerce (ThemeHigh) | 2.4.5 |
| F | product-variations-swatches-for-woocommerce (VillaTheme Choosly) | 1.1.21 |
| G | wpc-variation-swatches (WPClever) | 4.5.0 |
| H | wcboost-variation-swatches | 1.1.5 |
| I | swatchly (HasThemes) | 1.4.18 |
| J | smart-swatches (ShapedPlugin) | 2.0.0 |
| K | variation-swatches-style (aThemeArt) | 2.0.1 |
| L | xt-woo-variation-swatches (XplodedThemes) | 1.9.15 |

**Seen in** lists the plugins that have the feature; `*` means they sell it in their paid version.
**Ours** is the tier in ShopGlut: Free = `shopglut`, Pro = `shopglut-pro`.
**Status:** every row in the Free and Pro tables is built. The column says how it was checked on 2026-11-29
(see the end of the file).

> **2026-12-27: one place per feature.** The module has three tabs: Settings, Attributes, Templates.
> - "Swatch setup" and "Swatch terms" are gone; so are the swatch fields, quick edit and bulk actions in
>   WordPress's own term lists (F5, F6, F8, P16, P20). Everything is under **Attributes › Configure terms** and
>   **Edit**: colors, image, label, further colors, tooltip, group, fee, description, fill from names or
>   variations, add many (P28), CSV (P29).
> - Shape, size, gap, tick, tooltips, chosen value, unavailable look and deselect are only in **Templates**.
>   Attributes without a template follow the adjusted Round color, Image thumbnail, Buttons or Radio list template.
> - Name position and hiding the name (F25) are only in **Settings**.
> - Repeated Pro options merged into the free ones: large preview (P14) = tooltip image width, up to 600 px;
>   first attribute as images (P18) = "Use variation pictures"; card tooltip picture and card fade (P10).
> - F16 (shape and size per attribute) is now the attribute's own template.
>
> **Option check, same day.** Every option of the 50 templates was changed and compared with the default look; every
> store-page setting was checked in Chrome on Smokehouse and Voltra; all 76 settings were saved and read back. Fixed:
> templates 31–50 had no settings files (empty editor); height, shape, gap, text size, border width and some colors did
> nothing in several looks; the dropdown's background lost to WooCommerce's own select style; settings
> export/import was not available; "back to Text" ran without asking. Options a look cannot use are hidden
> (`layout_sections()` in `module.php`).

## Free

| # | Feature | Seen in | Status |
|---|---------|---------|--------|
| F1 | **Types:** color, image and button/label swatches | All 12 | Browser (color, button); image with real pictures not tested |
| F2 | Radio swatches | A* B D E F G I* J K* | Script |
| F3 | Color with name, image with name | E* J* | Script (templates 8, 9 draw) |
| F4 | Styled dropdown | G K L | Script (template 1) |
| F5 | **Terms:** color, image and short label, with a column in the term list | All 12 | Script (save) |
| F6 | Quick edit of one term from the term list or product screen | G | Browser (product screen) |
| F7 | Value picker and "Create value" for swatch-type attributes on the product screen (**was missing: a bug**) | B L | Browser (picker shown; creating a value not tested) |
| F8 | Edit term swatches while editing a product | B | Browser |
| F9 | Color taken from the color name, without an online service | A J | Script |
| F10 | Tools: fill missing colors; take images from variations | J | Script (colors); images tool only run |
| F11 | Turn every other dropdown into buttons, including product-only attributes | A C D E G H I J L | Script |
| F12 | Turn dropdowns into image swatches from variation images | A B* H* I J L | Not tested |
| F13 | Swatches from the attribute type alone, with no swatch style | A H J | Browser |
| F14 | **Look:** circle, rounded, square, pill | All 12 | Browser |
| F15 | Width, height, text size, own size on phones | A D E F I L | Not tested |
| F16 | Shape and size per attribute | C H J | Script (saving only) |
| F17 | Image ratio and image file size | B G | Not tested |
| F18 | Normal, hover and selected colors | B* E F I J K | Browser (selected) |
| F19 | Tick on the selected swatch, with its color | A E | Not tested |
| F20 | Name written inside color swatches | B | Not tested |
| F21 | Most swatches in a row; stretched buttons | J L | Not tested |
| F22 | Alignment, spacing, form layout (table, stacked, inline) | G I J L | Not tested |
| F23 | Stylesheet off, extra CSS, plain dropdowns on phones | A B E J K | Script (stylesheet off runs); others not tested |
| F24 | **Names:** chosen value beside the attribute name, own separator | A H I J | Browser |
| F25 | Hide the attribute name; name above or beside | I L* | Not tested |
| F26 | Template 1 and 2 options for label, dropdown, button and layout now reach the store (**were ignored: a bug**) | Ours | Script (CSS checked) |
| F27 | **Tooltips:** text, position, colors, size | Most | Script (markup); hover not tested |
| F28 | Picture in the tooltip (term or variation image) | A* B* I J | Not tested |
| F29 | **Availability:** cross, fade, blur with cross, grayscale, hide, none; cross color | A C D E F G H I J K | Browser (blur with cross); other styles not tested |
| F30 | Switch the availability check off | B | Not tested |
| F31 | Out-of-stock styles, selectable or not (variations loaded with the page) | A B* D E F* J | Browser (style); "not selectable" not tested |
| F32 | Raise WooCommerce’s limit of variations loaded with the page | E I J L | Script |
| F33 | **Behaviour:** second click clears | A E G I J L | Not tested |
| F34 | Clear link: hide it or change its text | B I L* | Not tested |
| F35 | Select the first choices on load, or the rest after the first choice | L | Browser (on load); "after" not tested |
| F36 | Address bar follows the choice | A* G I J* | Browser |
| F37 | Remember choices in the browser | I J | Not tested |
| F38 | Main price follows the variation | G K | Browser |
| F39 | Keyboard (arrow keys) and screen reader roles | I J | Browser (arrows); screen reader not tested |
| F40 | Preloader; lazy-loaded images | A E | Browser (preloader clears) |
| F41 | Quick view and forms added later | A D L | Not tested |
| F42 | **Elsewhere:** Additional information tab | E | Script |
| F43 | Products without variations (display only) | G H* | Script (runs); output not checked |
| F44 | `[shopglut_swatches]` shortcode and "Product Swatches" block | A I | Script; block editor not tested |
| F45 | Switch swatches off for one product | B | Script |
| F46 | Shop Filters use the term colors and images | K A* | Browser (colors); images not tested |
| F47 | Swatch data in the WooCommerce REST API (read and write) | A | Script |
| F48 | Export and import settings; set attributes back to Text | G H I | Script (set back); settings file not tested |
| F49 | WPML field list (`wpml-config.xml`) | A C F G H | Not tested (no WPML here) |
| F50 | Our 10 free templates, kept | Ours | Script (all draw) |

## Pro

| # | Feature | Seen in | Status |
|---|---------|---------|--------|
| P1 | Our templates 11–30, kept | Ours | Script (all draw) |
| P2 | **Shop cards:** swatches on shop, category, tag and search cards | A* B C D* E* F* G H* I J* K L | Browser (ShopGlut shop design); Script (classic product grid); product blocks not tested |
| P3 | Position, alignment, own size and shape, attribute name, reserved height | A* B C I J | Browser (after price, over image); others not tested |
| P4 | All attributes, the first, or chosen ones; other attributes per category | A* D* F* I* J* | Browser (all); others not tested |
| P5 | Limit with "+N more" (shows the rest, or opens the product) | A* B* D* H* I* J* | Browser (shown); clicking it not tested |
| P6 | Card photo and price follow the choice, on click or hover | A* I J* | Browser (click); hover not tested |
| P7 | Add to cart from the card, own button text | C D* F* H* I* | Browser |
| P8 | Choice carried to the product link; Buy now button | A* G J* | Browser (links built); checkout not followed |
| P9 | Show always, on hover, over the image, or in a popup | D* J* | Browser (always, over image, popup); on hover not tested |
| P10 | Tooltips on cards, with picture | A* D* | Not tested |
| P11 | Preselect the product’s default values on cards | A* | Not tested |
| P12 | `[shopglut_card_swatches]` shortcode | I | Script |
| P13 | **Swatches:** two and multi color | A* B* D* E* H* I J* | Browser |
| P14 | Large preview of image swatches on hover | Ours | Not tested |
| P15 | Per product: type, shape, size, colors, images, labels, tooltips, also for product-only attributes | A* D* G H I | Script; screen shown, not saved in browser |
| P16 | Own tooltip text and picture per term | A B* D* F* | Script (text); picture not tested |
| P17 | **Layouts:** "+N more", scroll, up-down scroll, slider, accordion, dropdown of swatches | B* E* J* | Browser (dropdown, slider); Script ("+N more"); others not tested |
| P18 | Larger attribute; image swatches for the first attribute | A* E* I* | Script (larger); first-attribute images not tested |
| P19 | Term groups | A* D* G | Script |
| P20 | Attribute description above the swatches | B* E* | Script (saving); display not tested |
| P21 | Out-of-stock marks when variations load on demand | A* J | Not tested (no product with over 30 variations here) |
| P22 | Stock left on swatches, own colors, product page and cards | A* E* J | Browser (product page); cards not tested |
| P23 | Product photo changes from one attribute, on click or hover | A* B* F* | Browser (click); hover not tested |
| P24 | Button that copies a link to the variation | A* D* E* J* | Browser (shown); copying not tested |
| P25 | **Store:** swatches beside cart items (classic cart and checkout, mini cart) | E* | Script |
| P26 | Extra fee per value, added in the cart | B* | Script (added once to the item price) |
| P27 | Swatches in the WooCommerce attribute filter widget; `[shopglut_swatch_filter]` | A* J* K* | Script |
| P28 | Bulk add terms with colors | J* | Script |
| P29 | Export and import attributes, terms and swatches as CSV | G J* | Script (data); file download and upload not tested |
| P30 | Developer filter `shopglut_swatch_show_on_card` | I* | Not tested |

## Not built, on purpose

| Feature | Seen in | Why |
|---------|---------|-----|
| Online color-name lookup service | A | Sends data to a third party. We match names from a local table. |
| Licence screens, automatic updates, version roll back | A, J | Not swatch features. |
| Setup wizard, one-click install of other plugins | J | The fill buttons under Attributes do the useful part. |
| Live preview inside the admin settings or Customizer | E, J, L | Needs its own preview screen. Not built. |
| Per-theme and per-plugin fixes (named themes, builders, bundle plugins) | A, C, E | We use WooCommerce's own filters and events. None of those products were tested. |
| Cache clearing tool | A, D | We do not cache swatch HTML. |

## How it was checked (2026-11-29, local site)

- **Browser:** used in Chrome on one variable product and the ShopGlut shop design of the Smokehouse theme,
  desktop size only, as an administrator.
- **Script:** a command-line PHP test of the result or the saved data, not seen on screen.
- **Not tested:** written, never run in that situation.
- Not done at all: phones, block themes, other WordPress themes, Quick View, a placed order, WPML, a screen
  reader, a logged-out visitor.
- The free tier follows what most of the 12 plugins give free, with one exception: **shop-card swatches stay
  Pro**, as ShopGlut already advertised, although several competitors give a basic version free (B, C, G, I,
  J, K by their readmes). That is a pricing decision to confirm.

## Limits

- Cart swatches do not appear in WooCommerce's cart and checkout **blocks**.
- Extra fees show on the swatch and in the cart. The variation price on the product page does not include them.
- A card of a product with more than 120 variations only links to the product.
- On ShopGlut shop designs, card swatches sit under the card or over the image, whatever the position setting.
