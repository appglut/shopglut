# Header, Footer & Mega Menu

Tabs: **Settings** (whole site: phone width, content width, accent, mega menu opening, theme selectors), **Headers & footers** (every saved one, import and export), **Templates**, **Menus**.

## Templates (12-30)

- 15 free: 6 headers, 5 footers, 2 sections above the footer, 2 phone bars. 20 Pro: 9 headers, 7 footers, 2 sections, 1 phone bar, 1 mega menu panel. A row of buttons shows one kind only.
- Designs: `includes/class-starters.php` (free, and the names of the Pro ones), Pro plugin `starters()`. Pictures: `images/templates/{key}.webp`.
- `includes/class-templates.php` keeps a template as a saved `sg_site_part` with meta `_sg_site_design` = design key. It does not use the shared template kit; the Templates screen reaches it through `ShopGlut_Module::template_store()`.
- **Preview**: `/?sghf_design={key}`, shop managers only, nothing is saved. **Customize**: opens the editor with the design (a draft until published). **Apply**: publishes it. The one for the same place becomes a draft, never deleted; publishing in the editor does the same. **Reset**: design as it came, its pages stay. **Stop using**: back to draft.
- "Simple, for the checkout", "Checkout with steps" and "Glass over the picture" show on their own pages only, beside the header of the whole site.
- Without Pro its 20 cards show a picture and are locked.

Not tested: other themes than Smokehouse in this round, a real phone.
