# Photo Reviews: Feature Spec

- **ID**: `photo-reviews` · **Plugin**: ShopGlut · **Code**: `modules/photo-reviews/` (`module.php`, `includes/`)
- **Pro**: `shopglut-pro/modules/photo-reviews/`
- **Comparison**: `docs/photo-reviews-competitors.html`

## Current features
See `shopglut-photo-reviews-features.md` (10 Dec: features and test notes) and
`shopglut-photo-reviews-module.md` (comparison with 8 competitor plugins).

## History: built 3 Dec
Free: photos (limit, size, required, verified only, browser resize), viewer, strip, rating bars, 2 criteria, 3 questions,
consent, CAPTCHA, sorting and verified filter, badge, votes, review list / form / trust badge shortcodes, block, colours,
request emails, order review page, past orders, test email, WhatsApp link, exclusions, remove photos in admin.

Pro: video, title, captions, initials, text rules, thank-you message, more criteria and questions, share links,
no-reload filtering, coupon rules, follow-ups, send hour and country delay, exclusions, HTML email, shared reviews,
CSV import / export, Google review feed, report.

Added later (3 Dec): free "would you recommend", Elementor widgets, order QR code, WPML settings and email language;
Pro SMS (Twilio), Google reviews, floating badge, featured reviews, new review emails, hold reviews with files,
one review per customer, reviews tab first, buyer country, drop area, slider arrows.

## Tested on the local site
- PHP script (mail blocked): saving through the order page, rules, coupons, sorting, shortcodes, import, feed, export.
- HTTP: product page and order page; a real PNG + MP4 upload.
- Chrome (signed in as admin): filtering without reload, caption fields, resize, HEIC message, viewer.

## Not tested
- CAPTCHA with real keys; a real delivered email and how mail apps draw it; cron actually firing.
- The block in the editor; shortcode layouts by eye; masonry; mobile; block themes and page designs.
- Video size limit against the server limit; WhatsApp link opening; CSV import through the upload screen and photo download.
- Feed against Google's validator; guest review through the product page; admin comment screen by eye.

- Twilio and Google were faked in the script: no real SMS sent, no real Google answer.
- Elementor is not installed here: the widgets have never run. WPML is not installed either.
- QR code, floating badge, slider arrows, drop area: not looked at in a browser. Hold-with-files and buyer country: not tested.

## Left out on purpose
Reviews typed in by the shop, AliExpress import, coupons only for good ratings, review gating, auto-login.
Not built: syndication, AI translation, multi-store sync, native Divi / Oxygen modules, Polylang strings.

## Settings and Templates (30 Dec 2026)
- Templates tab: 15 free (1-15) and 20 Pro (16-35), each with Preview, Customize, Reset and Apply. Template 1 "Classic" is the look the module had before.
- Shared engine for eleven modules: `includes/kit/` (free) and `includes/class-shopglut-pro-kit.php` (Pro). This module's part is `templates.php`:
  `settings` stay on the Settings tab, `look` belongs to one template, every other option is in Customize and the same for all templates.
- Demo page: `?sg_kit_demo=photo-reviews:templateN`, shop managers only, with sample products. Card pictures (`images/templates/`) are shots of it: redo them when a design changes.
- Old look settings move to "Classic" once (option `shopglut_kit_photo_reviews`). Release free and Pro together.
- [x] All 35 templates drawn and viewed; script: every option is in one place only, saving, upgrade, Pro off.
- [x] Real product page with test reviews (1, 4, 7, 27), also phone width.
- [ ] Not tested: the other nine themes, real phones.
