# Store Locator: Feature Spec

- **ID**: `store-locator` · **Plugin**: ShopGlut · **Code**: `modules/store-locator/module.php`
- **Benchmarked against**: Store Locator for WordPress with Google Maps (CodeCanyon 15.4k), WP Store Locator (60k), Agile Store Locator

## Built (7 Nov)
- [x] Stores with address, phone and hours (text list in settings)
- [x] Search by area or name
- [x] OpenStreetMap map and directions link

## Free: full
- [ ] Stores as their own admin list: name, address, city, postcode, country, phone, email, website, image, opening hours per day
- [ ] Map position from the address (OpenStreetMap Nominatim, with attribution) or set by hand
- [ ] Map with markers and clustering (Leaflet), list next to or under the map
- [ ] "Near me" (browser location) and search by address with a distance limit; results sorted by distance
- [ ] "Open now" badge from the opening hours
- [ ] Store tags (services: pickup, repair…) as filters
- [ ] Single store page with map
- [ ] Import / export stores (CSV)
- [ ] Shortcode and Gutenberg block

## Pro
- [ ] Google Maps option (own API key)
- [ ] Custom marker icons per tag
- [ ] Local pickup at a chosen store at checkout (with BusinessGlut shipping)
- [ ] Stock per store ("In stock at Dhanmondi")
- [ ] Report: searches by area

## Tests
- [ ] 200 stores, clustering, distance sort, mobile layout

## Settings and Templates (30 Dec 2026)
- Templates tab: 15 free (1-15) and 20 Pro (16-35), each with Preview, Customize, Reset and Apply. Template 1 "Classic" is the look the module had before.
- Shared engine `includes/kit/`; this module's part is `templates.php`. The Settings tab keeps the quick list, the shortcode help and the Pro options
  (store pages, pickup, stock, search report). Stores, categories, import / export and searches keep their own tabs.
- New options, all in Customize: map on the left or behind the list, map height, map colors, store look, photo position, search band, directions button.
- The shortcode's own values (`layout`, `height`, `map`, `unit`) still win over the template.
- Demo page: `?sg_kit_demo=store-locator:templateN`, shop managers only, with sample stores and a drawn map (no request to OpenStreetMap). Card pictures are shots of it.
- Release free and Pro together.
- [x] All 35 templates drawn at desktop and the first 24 at phone width; script: options, saving, upgrade, Pro off, real shortcode with temporary stores (1, 4).
- [x] Chrome: tabs, Customize, saving, marker pop-up, search.
- [ ] Not tested: the other nine themes, real phones, "Nearest to me", the look of the Pro store page (it has no template).
