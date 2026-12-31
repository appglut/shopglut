# Product Video: Feature Spec

- **ID**: `product-video` · **Plugin**: ShopGlut · **Code**: `modules/product-video/module.php`
- **Benchmarked against**: Product Video Gallery for WooCommerce (10k), Product Video for WooCommerce, Merchant (video module)

## Built (7 Nov)
- [x] YouTube, Vimeo and MP4 per product
- [x] Under the images, in a tab or under add to cart
- [x] Lazy-loaded, responsive

## Free: full
- [ ] Video as a slide in the product gallery, with a play icon on its thumbnail (classic gallery and ShopGlut layouts)
- [ ] Several videos per product
- [ ] Video per variation (shows when that variation is chosen)
- [ ] Click-to-load: thumbnail first, player only after a click (youtube-nocookie for privacy)
- [ ] Options: autoplay muted, loop, controls, start time
- [ ] Open in a lightbox
- [ ] VideoObject schema when SEOGlut is not active

## Pro
- [ ] Video as the first (main) gallery item
- [ ] Video on shop cards: plays on hover
- [ ] Video tab with a playlist
- [ ] TikTok, Instagram and Facebook video embeds
- [ ] Shoppable video: products linked under the video
- [ ] Bulk add a video to many products (CSV with product SKU + URL)

## Tests
- [ ] YouTube, Vimeo, MP4 on classic gallery, ShopGlut layout and block theme
- [ ] No YouTube request before a click

## Competitor parity (3 Dec 2026)
Built: see `docs/product-video-competitors.html` (ShopGlut column). Code: `includes/class-{gallery,extras,stats,studio,integrations}.php`,
Pro `class-shopglut-pro-product-video-extras.php` + `studio-pro.js`. Hover preview moved from Pro to Free.
- [x] Browser (standard product page): slider, file playback, floating video, story popup, card hover (YouTube), video maker, frame cover
- [x] Script: new host addresses, counting and report
- [ ] Not tested: zoom, lightbox, autoplay slides, variations, block theme, posts/pages, block/Elementor/Bricks/Dokan/WPML,
      CSV export, WebP serving, music/font/logo/bulk generate, settings screen, phones, Pro switched off
- [ ] Re-record a video after the +1 s length fix

## Settings and Templates (30 Dec 2026)
- Two tabs. Templates: 15 free (1-15) and 20 Pro (16-35). Names and pictures of all: `includes/class-templates.php`; values and CSS of the Pro ones: `templates.php` in the Pro module. Each card has Preview, Customize, Reset, Apply. All display options are in
  Customize (`includes/class-fields.php`) with a live demo; products without a video show two sample videos there.
- Settings: only store options, and the buttons to the videos screen (list, reports, maker, bulk add, remove; `tab=videos`, not in the tabs row).
- Old settings move to the template "Classic" once (`upgrade()`). The code still reads every option with `opt()`.
- Pro options are placed by `design_sections()` in the Pro class. Release free and Pro together.
- [x] Chrome, theme Smokehouse: all 35 templates, 18 of them also at phone width, saving, page design; script: upgrade, Pro off (a Pro template then gives the default look)
- [ ] Not tested: other themes, real phones, a template for chosen categories (Pro), block theme
