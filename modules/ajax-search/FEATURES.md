# Ajax Product Search: Feature Spec

- **ID**: `ajax-search` · **Free**: `modules/ajax-search/` · **Pro**: `shopglut-pro/modules/ajax-search/`
- Compared with: FiboSearch, Advanced Woo Search, Ivory Search, Ajax Search Lite, SearchWP Live (`docs/ajax-search-features.html`)

## Free
- Search index (own table, kept in step on save); names, SKUs, descriptions, terms, attributes, ID, author, comments, custom fields
- Products, posts, pages, other post types, categories, tags, brands
- All / any word, whole words, plurals, spelling correction, synonyms, ignored words, weights, ordering, 10-minute cache
- Image, price, SKU, short text, stock, sale / featured badge, rating, add to cart, details panel, suggestions, recent searches
- Shortcode, block, widget, menu item, theme form; bar or icon; full screen on phones; category chooser; colours
- Same matching and order on the results page; exclude IDs / categories / out of stock
- Search report with CSV, Google Analytics events, WPML / Polylang language filter

## Pro
- GTIN, custom taxonomies, variations by themselves, media files, people, attribute pages
- Term pictures, categories / tags / attributes per result, fallback picture, grid and compact layouts, load more, new tab
- Price and taxonomy filters, result rules, saved forms, pinned products, messages, scheduled rebuild

## Not built
- Text inside PDF / DOC files
- Google keyword suggestions (would send what shoppers type to Google)
- BuddyPress / PeepSo, multivendor plugins, TranslatePress, page-builder widgets (use the shortcode)
- Search form tabs, date filters, infinite scroll
- Voice and AI search (never in the competitor list)

## Tests
- [x] PHP checks on the local store (22 products); browser: dropdown, details panel, add to cart, load more, full screen (forced)
- [ ] 5,000+ products speed
- [ ] Real phone, block editor, widget screen, saving each settings section
- [ ] WPML, Polylang, Google Analytics, block theme

## Settings and Templates (30 Dec 2026)
- Templates tab: 15 free (1-15) and 20 Pro (16-35), each with Preview, Customize, Reset and Apply. Template 1 "Classic" is the look the module had before.
- Shared engine for eleven modules: `includes/kit/` (free) and `includes/class-shopglut-pro-kit.php` (Pro). This module's part is `templates.php`:
  `settings` stay on the Settings tab, `look` belongs to one template, every other option is in Customize and the same for all templates.
- Demo page: `?sg_kit_demo=ajax-search:templateN`, shop managers only, with sample products. Card pictures (`images/templates/`) are shots of it: redo them when a design changes.
- Old look settings move to "Classic" once (option `shopglut_kit_ajax_search`). Release free and Pro together.
- [x] All 35 templates drawn and viewed; script: every option is in one place only, saving, upgrade, Pro off.
- [x] Chrome: theme search popup with results (4, 26). The old Preview tab is gone: Customize shows a live demo.
- [ ] Not tested: the other nine themes, real phones.
