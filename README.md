# JNobles Property Gallery

Standalone WordPress plugin for JNobles Properties: a Media Library gallery **and** all Property fields, exposed through the WordPress REST API — no ACF Pro, CPT UI, or manual field configuration required. Works *with* ACF Free if you already use it (it will not duplicate an existing ACF "Property Information" field group).

**Current version: 1.2.0** · License: GPL-2.0-or-later · Text domain: `jnobles-property-gallery`

## What it does

- Registers the `property` post type automatically **only if it does not already exist** (slug `property`, REST base `property`, archive, supports title/editor/excerpt/featured image, `show_in_rest => true`) — i.e. the CPT UI configuration from the spec, done in code.
- Adds a **Property Details & Information** meta box with all 17 fields below, saved natively as post meta using the exact same field names as ACF.
- Adds a **Property Gallery** meta box: click **Select / Manage Gallery Images** to pick/upload multiple Media Library images, preview thumbnails, **drag thumbnails to reorder**, remove single images, or clear all. Saves attachment IDs (in display order) in `_jnobles_property_gallery_ids`.
- Sanitizes and validates on save (nonce, autosave/revision, `edit_post` capability, de-duplication, image attachments only for the gallery, valid select values/ranges for numbers and coordinates).
- Exposes everything in REST under `acf.*` (plus top-level `gallery`) so a React site expecting ACF data works unchanged. If ACF already supplied a field value, it is preserved as-is; `acf.gallery` is always overwritten with the plugin's consistent array so the React app never receives a conflicting string/empty gallery.

## Property fields (exact names)

| # | Label | Field name | Type |
|---|-------|-----------|------|
| 1 | Property Reference | `reference` | Text |
| 2 | Property Price (NGN) | `price_ngn` | Number |
| 3 | Price Note | `price_note` | Text |
| 4 | Location | `location` | Text |
| 5 | Corridor | `corridor` | Select |
| 6 | Category | `category` | Select |
| 7 | Transaction Type | `transaction_type` | Select |
| 8 | Bedrooms | `bedrooms` | Number |
| 9 | Bathrooms | `bathrooms` | Number |
| 10 | Property Size (SQM) | `size_sqm` | Number |
| 11 | Size Label | `size_label` | Text |
| 12 | Facilities | `facilities` | Text Area |
| 13 | Features | `features` | Text Area |
| 14 | Gallery | `gallery` | Gallery (Media Library, this plugin) |
| 15 | Featured Property | `featured` | True / False |
| 16 | Availability | `availability` | Select |
| 17 | Latitude | `lat` | Number |
| 18 | Longitude | `lng` | Number |

### Select values (Value is stored, matching ACF "Return Format: Value")

- **Corridor:** `Lagos Island`, `Lagos Mainland`, `Nationwide`
- **Category:** `Houses for Sale`, `Houses for Rent`, `Land for Sale`, `Commercial Properties`, `Residential Apartments`, `Luxury Properties`, `Office Spaces`, `Development Opportunities`
- **Transaction Type:** `Buy`, `Rent`, `Lease`, `Investment`
- **Availability:** `Available`, `Under Offer`, `Sold / Leased`

Change them without editing the plugin via filters: `jnobles_property_corridor_choices`, `jnobles_property_category_choices`, `jnobles_property_transaction_type_choices`, `jnobles_property_availability_choices`. A previously stored legacy value outside the list is preserved on re-save.

Validation: `price_ngn`/`size_sqm` must be ≥ 0, `lat` −90…90, `lng` −180…180, `bedrooms`/`bathrooms` whole numbers; invalid values are discarded rather than saved.

## Requirements

- WordPress 5.8+
- PHP 7.4+

No ACF, ACF Pro, CPT UI, or Pods needed. If a `property` post type already exists (e.g. from CPT UI), this plugin uses it as-is and does not register a duplicate. If an ACF "Property Information" field group already exists, the native details box is hidden and native saving is disabled to avoid editing the same data twice — the gallery box still appears, and existing ACF values are preserved in REST.

## Install — read this first (avoid duplicate plugin entries)

Install the plugin **once**, using the packaged file **`jnobles-property-gallery.zip`** only:

1. In WordPress: **Plugins -> Add New Plugin -> Upload Plugin**, choose `jnobles-property-gallery.zip`, **Install Now**, then **Activate**.
2. Do **not** also upload the GitHub "Code -> Download ZIP" source archive. That archive contains the same plugin file in a different folder (`JNobles-Property-Gallery-Plugin-main/`), so WordPress lists the plugin **twice** (one activated, one not) and its upload can fail with *"Plugin file does not exist."*
3. Do not unzip and re-zip the file before uploading. Upload the ZIP exactly as provided; inside it is a single folder `jnobles-property-gallery/` containing `jnobles-property-gallery.php`.

Manual alternative: copy `jnobles-property-gallery.php` to `wp-content/plugins/jnobles-property-gallery/` and activate it — once.

### If you already see two "JNobles Property Gallery" entries

1. On **Plugins**, click **Delete** under the entry that says **Activate | Delete** (the inactive duplicate).
2. Keep the entry that says **Deactivate** (the active one). You will be left with exactly one plugin entry.
3. There is no settings page by design — everything is configured automatically and appears in the Property editor itself.

## Updating safely (no data loss)

Gallery images and field values live in the database as post meta (`_jnobles_property_gallery_ids`, `reference`, `price_ngn`, …), **not** in the plugin files. Replacing/updating the plugin files therefore does not erase existing property data.

1. (Recommended) Take a backup of the CRM site.
2. Upload the new `jnobles-property-gallery.zip` via **Plugins -> Add New Plugin -> Upload Plugin** and confirm the replace/update prompt, or replace `wp-content/plugins/jnobles-property-gallery/jnobles-property-gallery.php` manually.
3. Reactivate if prompted, open a property, and confirm its fields and gallery thumbnails are unchanged.

## Usage

1. Go to **Properties** in wp-admin and create/open a property.
2. Fill in **Property Details & Information** (hidden automatically if your ACF field group already provides these fields).
3. In **Property Gallery**, click **Select / Manage Gallery Images**, pick/upload images, click **Use these images**, then drag thumbnails into the desired order.
4. Remove single images with **Remove**, or **Clear Gallery** to start over.
5. Publish / Update.

## REST API

`GET /wp-json/wp/v2/property?per_page=5`

```json
{
  "id": 123,
  "title": { "rendered": "Luxury Property in Lekki" },
  "gallery": [
    {
      "ID": 125,
      "id": 125,
      "url": "https://crm.jnoblesproperties.com/wp-content/uploads/property-image.jpg",
      "alt": "Front of property",
      "title": "property-image",
      "caption": "",
      "thumbnail": "https://crm.jnoblesproperties.com/wp-content/uploads/property-image-150x150.jpg",
      "width": 1920,
      "height": 1080
    }
  ],
  "acf": {
    "reference": "PROP-001",
    "price_ngn": 150000000,
    "price_note": "Per annum",
    "location": "Lekki Phase 1",
    "corridor": "Lagos Island",
    "category": "Houses for Rent",
    "transaction_type": "Rent",
    "bedrooms": 4,
    "bathrooms": 5,
    "size_sqm": 450,
    "size_label": "sqm",
    "facilities": "Pool, gym, 24/7 power",
    "features": "B fitted kitchen, walk-in closet",
    "featured": true,
    "availability": "Available",
    "lat": 6.4474,
    "lng": 3.4723,
    "gallery": [
      { "id": 125, "url": "https://crm.jnoblesproperties.com/wp-content/uploads/property-image.jpg" }
    ]
  }
}
```

Notes for the React frontend:

- Gallery order = the order saved in wp-admin (including drag-to-reorder). The same array is returned at top-level `gallery` and at `acf.gallery`.
- Gallery items always include `id`, `url`, `thumbnail`, `alt`, `title`, `caption`, `width`, `height`. If your code was written for an ACF Pro Gallery with "Return Format: Image ID" (an array of bare IDs), map first: `const ids = acf.gallery.map(img => img.id)`.
- On a site using this plugin's native fields, numbers are returned as numbers, `featured` as a boolean, empty numbers as `null`, everything else as a string. On a site where ACF supplies the fields, ACF's own values/formats are preserved untouched (only `gallery` is normalized).
- Empty galleries return `[]` (never a string or null), missing attachments are skipped gracefully.

### React usage

```js
const images = property.gallery?.length ? property.gallery : property.acf?.gallery ?? [];
images.map((img) => <img key={img.id} src={img.url} alt={img.alt || ""} />);
```

## Security

- Both save handlers verify a nonce, bail on autosave/revision, and require `edit_post` capability for that property — only users who can edit the property can change its gallery/fields.
- Input is sanitized per field type (text, textarea, absint, float ranges, select allow-list with legacy-value preservation, scalar guards against array injection); output is escaped (`esc_attr`, `esc_url`, `esc_html`, `esc_textarea`, `selected`/`checked`).
- Gallery saves keep only de-duplicated IDs of actual image attachments.
- No sensitive data is exposed: REST only returns the public listing fields above plus public attachment URLs/metadata.

## Compatibility

- Does not require, modify, patch, or unlock ACF Free/Pro; does not disable plugin updates; does not overwrite core. Native details box auto-hides when an ACF "Property Information" group exists.
- Uses only current WordPress APIs (`wp.media`, `wp_enqueue_media`, `register_post_type`, `rest_prepare_property`, `wp_get_attachment_image_url`, …); no deprecated functions. PHP 7.4+ compatible (no PHP 8-only syntax).

## Tests

`tests/run-stub-tests.php` runs 43 assertions against WordPress stubs (no live site needed): gallery save/dedupe/rejection, nonce/capability failures, typed field saves and validation, REST shaping and ACF preservation, CPT fallback, ACF-mode guard, and admin enqueue/drag-drop wiring. Run: `php tests/run-stub-tests.php`. See `AUDIT-REPORT.md` for the full audit and the manual tests that still require the live CRM dashboard.

## Troubleshooting

- **Two plugin entries / "Plugin file does not exist":** see *Install* above — delete the inactive duplicate and upload only the packaged ZIP, unmodified.
- **Properties menu missing:** another plugin already registers `property`, or this plugin is deactivated. Check CPT UI/other CPT plugins, then activate this plugin.
- **`acf` empty in REST:** the property may be a draft (REST list defaults to published), or your ACF-managed fields need "Show in REST API" enabled on the field group. This plugin's native fields are always added to `acf` in REST.
- **Gallery box missing:** you are not on a Property edit screen, or you lack edit permission for that property.

License: GPL-2.0-or-later.
