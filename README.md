# JNobles Property Gallery

Adds a multi-image Media Library gallery to `property` listings in WordPress and exposes it through the WordPress REST API — no ACF Pro required. Works alongside ACF Free.

## What it does

- Adds a **Property Gallery** meta box to the Property editor (`post.php` / `post-new.php`).
- Lets you click **Select / Manage Gallery Images** to pick or upload multiple images from the WordPress Media Library.
- Shows thumbnails with a per-image **Remove** button and a **Clear Gallery** button.
- Saves the selected attachment IDs in post meta: `_jnobles_property_gallery_ids`.
- On save, verifies the nonce, checks autosave/revision, checks `edit_post` capability, de-duplicates IDs, and only keeps image attachments.
- Exposes the gallery in REST responses for `property` posts under both:
  - `gallery`
  - `acf.gallery` (for React apps expecting ACF-style data)

## Requirements

- WordPress 5.8+
- PHP 7.4+
- A `property` post type (e.g. created with Pods, CPT UI, ACF, or custom code). Register it with `show_in_rest => true` for the REST output.

## Install

### From GitHub ZIP

1. Download / clone this repo.
2. Zip the folder so it is named `jnobles-property-gallery` and contains `jnobles-property-gallery.php`.
3. In WordPress: **Plugins -> Add New Plugin -> Upload Plugin**, choose the ZIP, **Install Now**, then **Activate**.

### Manual

1. Copy `jnobles-property-gallery.php` into `wp-content/plugins/jnobles-property-gallery/`.
2. Activate **JNobles Property Gallery** under **Plugins**.

## Usage

1. Go to **Properties** in wp-admin and open / create a property.
2. In the **Property Gallery** box, click **Select / Manage Gallery Images**.
3. Select multiple images (or upload new ones), click **Use these images**.
4. Remove single images with **Remove**, or **Clear Gallery** to start over.
5. Publish / Update the property.

## REST API

`GET /wp-json/wp/v2/property?per_page=5`

Each property response includes:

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
    "gallery": [
      { "id": 125, "url": "https://crm.jnoblesproperties.com/wp-content/uploads/property-image.jpg" }
    ]
  }
}
```

### React usage

```js
const images = property.gallery?.length ? property.gallery : property.acf?.gallery ?? [];
images.map((img) => <img key={img.id} src={img.url} alt={img.alt || ""} />);
```

Old ACF-Pro-style Gallery fields return attachment objects / IDs depending on settings — this plugin always returns objects with `id`, `url`, `thumbnail`, `alt`, `title`, `caption`, `width`, and `height`.

## Notes

- Does not modify ACF Free and does not require ACF Pro. Do not patch ACF to unlock Pro fields.
- Drag-and-drop ordering is not included in v1.0.0; order follows the Media Library selection order.
- License: GPL-2.0-or-later.
