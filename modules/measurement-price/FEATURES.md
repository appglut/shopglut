# Measurement Price Calculator: Feature Spec

- **ID**: `measurement-price` · **Plugin**: ShopGlut · **Code**: `modules/measurement-price/module.php`
- **Benchmarked against**: WooCommerce Measurement Price Calculator (official), CodeCanyon Measurement Price Calculator (2.7k)

## Built (7 Nov)
- [x] Area (width × length) or length
- [x] Price per m², ft², m or ft, with a minimum
- [x] Live price on the product page; size saved on the order line

## Free: full
- [ ] Modes: area, length, volume (L × W × H), weight, perimeter
- [ ] Min / max and step per dimension; default values
- [ ] Ready sizes dropdown (e.g. 120×180) next to custom size
- [ ] Shows the calculated area and price; quantity multiplies it
- [ ] Variable products: price per unit per variation
- [ ] Size shown in cart, checkout, order, emails and invoices
- [ ] Classic and block cart / checkout
- [ ] Clear error messages for values outside the limits

## Pro
- [ ] Price tables: different price per unit by size range
- [ ] Extra fees: cutting fee, fixed setup fee
- [ ] Tiles / flooring calculator: boxes needed with waste %
- [ ] Stock in units (m²) reduced by the bought area
- [ ] Own formula with variables

## Tests
- [ ] 2.5 × 3.2 m at 450/m² with minimum 1000, quantity 2: cart total matches

## Two tabs (30 December 2026)
- **Settings**: only store-wide things: default waste, own unit names, links to the measured products and (Pro) the sales report, shortcode.
- **Templates**: 15 free (1-15) + 20 Pro (16-35), each with Preview, Customize, Reset, Apply. Everything else is in Customize.
- `class-calculators.php`: the list of calculators (option `shopglut_measure_calculators`): products or categories, unit, limits, packs, price rules, extras, stock. One list for all templates, so a template never changes a price. A product's own `_sg_measure…` meta wins over the list; then product, category, all products.
- `class-templates.php`: presets, CSS, the demo and the move of old settings into template 1. `class-fields.php`: the Customize screen. `measure.css`: base look. `editor.js`: ready calculators.
- Pro: `templates.php` (values and CSS of 16-35), drawing of the size, fee / own limits / pictures / shipping class in the calculator.
- `images/previews/templateN.jpg` are pictures of the templates as they draw.

Checked: 54 PHP checks (prices, order of rules, saving), guest add to cart (classic form, Store API cart), Smokehouse, Aria, Oakmere, Stride, Greenhouse, Gloss, Twenty Twenty-Five and Astra with one or two templates each, popup, price bar, a variable product, Pro switched off, old settings moved over.
Not checked: every template on every theme, ShopGlut product page designs, a paid order, Quick View popup, Pro's different templates for different products on screen.
