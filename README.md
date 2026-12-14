# JNobles Property Gallery

Standalone WordPress plugin for JNobles Properties: a Media Library gallery **and** all Property fields, exposed through the WordPress REST API — no ACF Pro, CPT UI, or manual field configuration required. Works *with* ACF Free if you already use it (it will not duplicate an existing ACF "Property Information" field group).

## What it does

- Registers the `property` post type automatically **only if it does not already exist** (slug `property`, REST base `property`, archive, supports title/editor/excerpt/featured image, `show_in_rest => true`) — i.e. the CPT UI configuration from the spec, done in code.
- Adds a **Property Details & Information** meta box with all 17 fields below, saved natively as post meta using the exact same field names as ACF.
- Adds a **Property Gallery** meta box: click **Select / Manage Gallery Images** to pick/upload multiple Media Library images, preview thumbnails, remove single images, or clear all. Saves attachment IDs in `_jnobles_property_gallery_ids`.
- Sanitizes on save (nonce, autosave/revision, `edit_post` capability, de-duplication, image attachments only for the gallery).
- Exposes everything in REST under `acf.*` (plus top-level `gallery`) so a React site expecting ACF data works unchanged.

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

Change them without editing the plugin via filters: `jnobles_property_corridor_choices`, `jnobles_property_category_choices`, `jnobles_property_transaction_type_choices`, `jnobles_property_availability_choices`.

## Requirements

- WordPress 5.8+
- PHP 7.4+

No ACF, ACF Pro, CPT UI, or Pods needed. If a `property` post type already exists (e.g. from CPT UI), this plugin uses it as-is and does not register a duplicate. If an ACF "Property Information" field group already exists, the native details box is hidden to avoid editing the same data twice — the gallery box still appears.

## Install

1. Download/clone this repo, or use the built `jnobles-property-gallery.zip`.
2. In WordPress: **Plugins -> Add New Plugin -> Upload Plugin**, choose the ZIP, **Install Now**, then **Activate**.
   Manual alternative: copy `jnobles-property-gallery.php` to `wp-content/plugins/jnobles-property-gallery/` and activate it.

## Usage

1. Go to **Properties** in wp-admin and create/open a property.
2. Fill in **Property Details & Information**.
3. In **Property Gallery**, click **Select / Manage Gallery Images**, pick/upload images, click **Use these images**.
4. Publish / Update.

## REST API

`GET /wp-json/wp/v2/property?per_page=5`

```json
{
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

Numbers are returned as numbers, `featured` as a boolean, empty numbers as `null`, everything else as a string. Gallery items always include `id`, `url`, `thumbnail`, `alt`, `title`, `caption`, `width`, `height`.

### React usage

```js
const images = property.gallery?.length ? property.gallery : property.acf?.gallery ?? [];
images.map((img) => <img key={img.id} src={img.url} alt={img.alt || ""} />);
```

## Notes

- Does not modify ACF Free and does not patch/unlock ACF Pro features.
- Drag-and-drop gallery ordering is not included yet; order follows Media Library selection order.
- License: GPL-2.0-or-later.
