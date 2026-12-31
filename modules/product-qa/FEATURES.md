# Product Q&A: features

- **ID**: `product-qa` · **Free**: `modules/product-qa/` · **Pro**: `shopglut-pro/modules/product-qa/`
- Placement rule (3 Dec 2026): offered free by any compared plugin → Free; only sold by them → Pro.
- Comparison table: `docs/product-qa-competitors.html`

## Free
Questions in a tab or other places; ask / answer permissions; moderation; buyer and store marks; votes;
FAQ library (categories, drag order, per-product, starter sets, help page, view counts, helpful votes);
styles, icons, colours; search; shortcodes `shopglut_product_qa`, `shopglut_faqs`, `shopglut_qa_form`,
`shopglut_qa_all`; blocks; Elementor widgets; CAPTCHA, consent, honeypot, rate limit; editable emails;
product edit screen; AI FAQ writing; CSV import / export; backup; FAQPage data.

## Pro
Best answer; publish as FAQ; `shopglut_ask`; past buyers; card counts; branded email; placeholders;
nested FAQs; groups (`shopglut_faq_group`); shop / category / cart / checkout / course / variation FAQs;
extra styles; `shopglut_faq_search`; report with searches; form suggestions; AI drafts; spreadsheet import
with undo.

## Tests
PHP script on the local site, 3 Dec (admin screens and templates seen in Chrome 30 Dec): 52 checks passed (mail blocked; CAPTCHA reply and AI faked).
Not checked: browser (admin screens, front-end scripts, styles), Elementor, course and form plugins, a real
CAPTCHA or AI provider, cron timing, Excel files saved by Excel.

## Not built
AJAX load of questions. (Divi module, comments on FAQs, setup wizard, down-votes and custom button
text were added 10 December.)

10 December: the features of five other plugins that were missing were added. Full list:
`docs/product-qa-plugins/shopglut-product-qa.md`.

## Admin screens (since 2026-12-30)
Two tabs only: **Settings** (buttons to questions, FAQs, studio and tools; search engine data, spam protection, AI) and **Templates** (15 Free, 20 Pro).
Everything else is in **Customize** of a template, beside a live demo of a product page (`includes/class-fields.php`):
- **Place and title / Colors, sizes and icons / List and search / Custom CSS:** saved per template, only what differs from it.
- **Asking and answering / Votes, labels and comments / Emails:** shared by all templates, kept in the module's option.
Templates are in `includes/class-templates.php`, those of Pro in its `templates.php`; the demo is `includes/class-preview.php`.
Settings of 2.8.0 and earlier are moved once (option `shopglut_qa_moved`), old styles to the template with the same look.
Backups hold the settings as one flat list with the template's name; files of older versions still work.
