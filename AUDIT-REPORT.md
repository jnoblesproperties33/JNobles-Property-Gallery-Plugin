# JNobles Property Gallery — Technical Audit Report

Date: 2026-12-14 · Plugin version audited: 1.1.0 → corrected to **1.2.0**
Scope: `jnobles-property-gallery.php` (single-file plugin), `README.md`, packaged ZIP.
Method: full source inspection, PHP/JS lint, live REST probe of the CRM, and a WordPress-stub unit harness (`tests/run-stub-tests.php`, 43 assertions). Skills used: `php`, `brooks-lint`. Tools available on this PC: PHP 8.5.7, Node 24, Python 3.11, Composer 2.10. Not available (not installed, not added per instructions): PHPCS/WPCS, PHPStan, WP-CLI. No WordPress dashboard credentials were used.

## A. Findings (severity, issue, fix)

| # | Severity | Finding | Fix in 1.2.0 |
|---|----------|---------|--------------|
| 1 | **High** | REST `acf.gallery` could conflict with ACF: filter ran at priority 10, so an ACF string/empty value for a `gallery` field (e.g. a Text Area named `gallery`) could overwrite or contradict the plugin's array, leaving `gallery` ≠ `acf.gallery`. | REST filter priority raised to **99** (runs last); `acf.gallery` is always overwritten with the same array as top-level `gallery`. |
| 2 | **High** | REST overwrote ACF-supplied field values/formats with the plugin's typed conversions whenever meta was non-empty (ACF and this plugin share the same meta keys). On the live ACF site this could change types/formatting the React app expects (e.g. `price_ngn`). | Existing `acf` keys are now preserved untouched; plugin only fills gaps. Only `gallery` is normalized. |
| 3 | **Medium** | Select fields accepted **any** sanitized string (no allow-list). A user with `edit_post` (or a compromised request) could store values the React site cannot handle. | Save validates against the configured choices; previously stored legacy values are preserved; anything else is discarded. |
| 4 | **Medium** | Numeric validation gaps: negative `price_ngn`/`size_sqm`, out-of-range coordinates (`lat=999`), and non-numeric `bedrooms` (`abc` → stored `0`) were saved. | Ranges enforced: price/size ≥ 0, lat −90…90, lng −180…180; non-numeric ints/floats discarded. |
| 5 | **Medium** | Array-injection robustness: `$_POST` values were passed to sanitizers/`absint`/string casts without `is_scalar` guards (PHP 8 warnings/TypeErrors possible with crafted requests). Affected nonce check, gallery IDs, all detail fields, meta-box rendering, and REST casting. | Scalar guards added in `verify_save_request()`, `save_gallery()`, `save_property_details()`, `render_details_meta_box()`, and `get_property_field_values()`. Covered by tests. |
| 6 | **Medium** | Media-frame race: existing attachments were added to the selection **before** `attachment.fetch()` completed, so quickly confirming the frame could capture items with missing sizes/URLs. | Attachments are added immediately **and** re-added on `fetch().done()` (Backbone de-duplicates), so selection is present and complete. |
| 7 | **Low** | No drag-and-drop ordering (explicitly requested to evaluate). | Implemented with jQuery UI Sortable (`jquery-ui-sortable` dependency, guarded by `$.fn.sortable`): drag thumbnails to reorder; order syncs to the hidden input on every drop and is saved/restored in that order. |
| 8 | **Low** | CPT fallback rewrite slug was `properties`, inconsistent with the specified `property` slug. | Changed to `property`. (No effect on sites where CPT UI already registered the type.) |
| 9 | **Low** | `acf_property_group_exists()` passed a whole group array to `acf_get_fields()`; the ACF 6 API expects an ID/array reliably only via `$group['fields']` or group ID. Risk of a false negative (duplicate native box) or warnings. | Now reads `$group['fields']` first, falls back to `acf_get_fields($group['ID'])`. |
| 10 | **Info** | Duplicate plugin listing in wp-admin ("Plugin file does not exist" + two entries, one inactive): **not a code bug** — verified the packaged ZIP contains a single entry `jnobles-property-gallery/jnobles-property-gallery.php` whose SHA-256 matched the source. The duplicate arises when both the packaged ZIP **and** the GitHub source ZIP (`…-main/` folder) are uploaded; WordPress lists each folder separately. | README now documents: install once from the packaged ZIP only, never the GitHub source ZIP, don't re-zip; delete the inactive duplicate. ZIP rebuilt programmatically with forward-slash entry names. |

Security review (no findings): nonce + autosave/revision + `edit_post` checks on **both** save handlers; per-type sanitization; escaped output (`esc_attr`/`esc_url`/`esc_html`/`esc_textarea`/`selected`/`checked`); gallery restricted to de-duplicated image attachments; no SQL (meta API only), no file uploads handled directly (Media Library only), no sensitive data in REST (only public listing fields + public attachment URLs). No deprecated WP functions; hooks (`init`, `add_meta_boxes_property`, `admin_enqueue_scripts`, `save_post_property`, `rest_prepare_property`) are correct; PHP 7.4+ compatible syntax.

Design notes (Brooks Lint lens): single-responsibility save handlers share one `verify_save_request()` guard (DRY); field definitions are data-driven in one place (no repeated markup per field); main accepted smell is the empty-`src` script registration used to attach inline JS — a long-standing WordPress idiom that works, kept deliberately to avoid restructuring working code into separate asset files.

## B. Testing report

Executed on this PC (PHP 8.5.7, Node 24):

| Test | Result |
|------|--------|
| `php -l jnobles-property-gallery.php` | ✅ Pass (pre- and post-fix) |
| Extracted inline JS `node --check` | ✅ Pass (pre- and post-fix) |
| Stub harness `php tests/run-stub-tests.php` — gallery dedupe/order/reject invalid, non-image, deleted; bad nonce; no capability; empty clears; array input | ✅ 10/10 |
| Stub harness — details typed save (text/number/textarea/select/true-false/coords), unchecked featured → 0 | ✅ Pass |
| Stub harness — invalid select rejected, legacy select preserved, non-numeric int / negative price / out-of-range lat discarded, array input safe, bad nonce untouched | ✅ Pass (4 of these **failed pre-fix**, now fixed) |
| Stub harness — REST shape: gallery order/URLs/thumbnails, `gallery` === `acf.gallery`, typed numbers/bool, deleted attachment skipped, ACF values preserved, string gallery overwritten, empty property safe | ✅ Pass (ACF-preservation **failed pre-fix**, now fixed) |
| Stub harness — CPT fallback registers once with `show_in_rest`/REST base `property`; ACF mode hides native box + disables native save | ✅ Pass |
| Stub harness — enqueue includes `jquery-ui-sortable`; JS contains sortable sync + `fetch().done` | ✅ Pass (failed pre-fix, now implemented) |
| **Total** | **43 passed, 0 failed** (baseline before fixes: 34 passed, 9 failed) |
| Live REST probe `GET https://crm.jnoblesproperties.com/wp-json/wp/v2/property?per_page=2` | ✅ `200`, route exists, `X-WP-Total: 0` — endpoint live, currently **no published properties**, so no item-level `acf`/`gallery` payload could be inspected live |

### Could not be tested here (needs live CRM dashboard — see §G)

Live Media Library open/upload/multi-select in wp-admin, Gutenberg/classic-editor rendering, drag-drop feel, ACF Free + CPT UI interaction on the real install, React frontend rendering, PHP version on hosting.

## C. Corrected plugin

`jnobles-property-gallery.php` v1.2.0 in this repo (backward compatible: same meta keys `_jnobles_property_gallery_ids`, `reference`, `price_ngn`, … — existing data unchanged).

## D. Installation package

`jnobles-property-gallery.zip` — single entry `jnobles-property-gallery/jnobles-property-gallery.php`, forward-slash paths, verified with Python `zipfile`. Upload via Plugins → Add New Plugin → Upload Plugin. **Install once only**; do not also upload the GitHub source ZIP (that causes the duplicate-entry / "Plugin file does not exist" problem).

## E. Updating without data loss

See README → "Updating safely". In short: all property data is post meta in the database, not in plugin files; replacing the ZIP/files preserves galleries and field values. Back up first, replace, reactivate if prompted, verify one property.

## F. REST response (expected)

Documented with a full example in README → "REST API". Key guarantees: `gallery` and `acf.gallery` are the identical ordered array of `{id, url, alt, title, caption, thumbnail, width, height}`; empty gallery is `[]`; ACF-provided values are preserved verbatim on ACF sites; native sites get typed numbers/booleans.

## G. Outstanding issues / manual live testing required

1. **Install once, correctly:** delete the inactive duplicate plugin entry; keep only the packaged-ZIP install (v1.2.0). Confirm a single entry remains.
2. **Live wp-admin test:** create a test Property → open Media Library, upload + multi-select, drag-reorder, remove one, save, reopen (order/selection must persist).
3. **Live ACF test:** confirm on the CRM that ACF Free's 17 fields still save/edit normally and the native details box stays hidden (no duplication).
4. **Live REST + React test:** publish the test property, fetch `/wp-json/wp/v2/property`, verify `acf.gallery` array + all 17 fields, then confirm rendering on https://jnoblesproperties.com (allow for any caching/CDN).
5. **Hosting PHP version:** confirm ≥ 7.4 on the host (not visible from here); the plugin uses no PHP 8-only syntax.
6. **CPT check on live:** confirm the existing `property` post type has `show_in_rest = true` (the live route already returns 200, so this currently holds).
7. PHPCS/PHPStan/WP-CLI were not installed on this PC and were not added; run WPCS (`phpcs --standard=WordPress`) in CI if desired — the code follows WPCS conventions (escaping, sanitization, prefixing) by inspection.
