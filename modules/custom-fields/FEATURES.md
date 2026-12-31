# Custom Fields

The owner's own fields for products, posts and categories, shown in the store. Two screens: **Settings** and **Templates**.

## Templates

35 templates: 1-15 free, 16-35 ShopGlut Pro. Each card has Preview, Customize, Reset and Apply. One template is in use for the store; Pro can use another for chosen products, categories or tags.

Customize shows a live demo next to these sections:

| Section | Options |
| --- | --- |
| Field groups | Add, order, show/hide, duplicate, export and remove groups; start from a ready group. In a group: its fields, what it belongs to, its place, look, heading and shortcodes |
| Look and labels | Look, columns, heading tag, label width and case, colon, icons |
| Colors | Accent, text, labels, values, heading, lines, stripes, background, border |
| Sizes and spacing | Text, heading, space between fields, inner space, corners |
| Shop cards | Look and text size on product cards |
| Custom CSS | Own CSS |

- Field groups belong to the store: every template shows the same list, and Reset does not touch them.
- A group's look is "As the template" unless one is chosen for it.
- Groups in the "Additional information" table use the theme's table; the template does not style them.
- In the demo an empty field shows sample text. The store shows nothing for it.

## Settings

- Export all groups as a JSON file; import from ShopGlut, Advanced Custom Fields or Secure Custom Fields files, or copy from a supported plugin on the same site. Imported groups are hidden until shown.
- Pro: options that belong to the store, such as options pages.

## Files

- `includes/class-templates.php`: the templates, their CSS and the demo. Pro's values and CSS are in `shopglut-pro/modules/custom-fields/templates.php`.
- `includes/class-customize.php`: sections of Customize.
- `includes/class-list.php`: reads and saves the groups (posts of type `sg_field_group`).
- `includes/class-builder.php`, `assets/builder.js`: the group editor, import and export.
- `images/templates/`: card pictures, made from the real output with sample fields.
