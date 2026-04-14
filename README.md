# Custom SEO Module for PrestaShop 9

Custom SEO Module is a PrestaShop 9 module for managing page-specific SEO content blocks from the back office and rendering them on the storefront with optional expandable content.

It supports structured HTML content, back-office WYSIWYG editing, CMS page targeting, and Creative Elements integration through a dedicated widget.

## Features

- Assign SEO content to multiple PrestaShop page types
- Select real CMS pages from a dropdown instead of typing raw IDs
- Edit content with a WYSIWYG editor in the back office
- Render structured HTML on the storefront
- Optional “Read More / Read Less” expandable content block
- Creative Elements widget support
- Page-specific records with active/inactive status

## Supported Page Types

- Home
- CMS
- Category
- Product
- Manufacturer
- Supplier
- New Products
- Best Sales
- Prices Drop
- Search
- Stores
- Contact
- Login / Account
- Password Reset
- Sitemap

## Requirements

- PrestaShop 9
- PHP version compatible with your PrestaShop 9 installation
- Creative Elements installed only if you want to use the module inside Creative Elements

## Module Structure

```text
customseosection/
├── config.xml
├── customseosection.php
├── logo.png
├── elements/
│   └── widgets/
│       └── seo_section.php
└── views/
    ├── css/
    │   └── front.css
    ├── js/
    │   └── front.js
    └── templates/
        └── hook/
            └── seo-section.tpl
```

## Installation

### Option 1: Manual install

1. Download or clone this repository.
2. Ensure the module folder name is `customseosection`.
3. Copy the folder into your PrestaShop `modules/` directory.
4. Go to **Back Office → Module Manager**.
5. Search for **Custom SEO Section**.
6. Install the module.

### Option 2: ZIP install

1. Compress the `customseosection` folder into a ZIP archive.
2. Go to **Back Office → Module Manager → Upload a module**.
3. Upload the ZIP archive.
4. Install the module.

## Configuration

After installation:

1. Open **Module Manager**.
2. Find **Custom SEO Section**.
3. Click **Configure**.
4. Create or edit an SEO content record.

### Configuration Fields

#### Page Type
Select the PrestaShop page type where the content should appear.

#### Page ID
- For **CMS**, choose the target CMS page from the dropdown.
- For other supported page types, enter the relevant entity ID.
- Use `0` when you want default content for that page type.

#### SEO Title
Optional title displayed above the content block on the storefront.

#### Main Content
Always visible content. This field uses a WYSIWYG editor and supports structured HTML.

#### More Text (Expandable)
Hidden content shown only when the visitor clicks **Read More**.

#### Active
Enable or disable the content record without deleting it.

## How Record Matching Works

The module tries to find content in this order:

1. A specific record for the current page type and current page ID
2. A default record for the current page type with page ID `0`

This lets you define a fallback SEO block for a page type and override it for specific pages.

## Frontend Behaviour

The storefront output:

- Displays the SEO title if one is defined
- Renders the main content as structured HTML
- Renders the optional expandable content as structured HTML
- Toggles the extra content with the built-in JavaScript in `views/js/front.js`

The module styles common rich-text elements such as headings, lists, blockquotes, tables, images, and iframes through `views/css/front.css`.

## WYSIWYG / HTML Rendering Notes

- The back-office editor uses PrestaShop TinyMCE loading on the configure page.
- Saved HTML is cleaned before persistence.
- The template intentionally renders stored content without escaping so structured HTML can appear correctly on the storefront.

If some HTML is removed during save, that is usually caused by PrestaShop HTML sanitisation rules rather than the template.

## Creative Elements Integration

The module includes Creative Elements support through a dedicated widget:

- Hook registration: `actionCreativeElementsInit`
- Widget class: `elements/widgets/seo_section.php`

### How to use in Creative Elements

1. Install and enable Creative Elements.
2. Open the Creative Elements editor.
3. Look for the **Custom SEO Section** widget.
4. Drop it into the page where you want the module output to render.

The widget reuses the module’s existing rendering logic, so Creative Elements and normal hook rendering stay consistent.

## Production Notes

- This repository contains only runtime-relevant module files and documentation.
- The old empty admin template file has been removed.
- The module author is fixed to **Previn Kalisetty Appadu**.

## Development Notes

### Useful checks

```powershell
php -l .\customseosection.php
php -l .\elements\widgets\seo_section.php
node --check .\views\js\front.js
```

### Local testing checklist

1. Install the module in PrestaShop 9.
2. Open **Configure** and confirm the WYSIWYG editor loads for both content fields.
3. Save structured HTML such as headings, paragraphs, lists, tables, and links.
4. Check the storefront output.
5. Verify the **Read More** toggle reveals the expandable content.
6. If using Creative Elements, verify the widget appears and renders module output.

## Troubleshooting

### Configure page crashes

If Configure throws an error, verify:

- The module files were uploaded completely
- File permissions are correct
- PrestaShop cache has been cleared

### WYSIWYG editor does not load

- Clear PrestaShop cache
- Hard refresh the back-office page
- Confirm the admin TinyMCE assets are available in your PrestaShop installation

### Read More changes text but does not reveal content

- Confirm `views/js/front.js` is loaded
- Confirm `views/css/front.css` is loaded
- Check that the content record actually has data in **More Text (Expandable)**

### Creative Elements widget does not appear

- Confirm Creative Elements is installed and enabled
- Clear PrestaShop and Creative Elements caches
- Reinstall or reset the module if necessary so the init hook is re-registered

## License

This repository is provided as-is for your PrestaShop project. Add your preferred license if you want to distribute it publicly under specific terms.
