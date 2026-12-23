=== VariantPix – Bulk Variation Images ===
Contributors: riyapatelwork20
Tags: woocommerce, variations, bulk images, variation gallery, product images
Requires at least: 6.0
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 1.5.13
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Assign main and gallery images to matching WooCommerce product variations in bulk.

== Description ==
Manage images for saved variable products in the classic WooCommerce product editor. Variations are grouped by the first configured variation attribute. Only explicitly changed image fields are saved. Existing prices and stock are not intentionally modified.

* Select or clear main and gallery images using the WordPress Media Library.
* See matching variation counts and mixed existing image indicators.
* Keep WooCommerce default form controls visible.
* No external services or tracking.

== Installation ==
1. Install and activate WooCommerce.
2. Upload the plugin ZIP through Plugins > Add New Plugin > Upload Plugin and activate it.
3. Open a saved variable product and navigate to Variations.
4. Select or clear images for the desired groups, then apply the changes.

== Frequently Asked Questions ==
= Are galleries supported on older WooCommerce versions? =
The plugin uses native gallery methods on WooCommerce 11.1 or later when available. Otherwise gallery IDs are stored in legacy metadata. Older storefronts require a compatible integration to display those galleries. Main images use standard WooCommerce storage.

= What does Any mean? =
Variations with an unspecified value for the grouping attribute are grouped separately.

= What happens when the plugin is removed? =
Assigned images and gallery metadata are preserved. No media files are deleted.

= Does the plugin send data externally? =
No. Image assignments are processed locally in WordPress.

== Changelog ==
= 1.5.13 =
* Rename the plugin display name to VariantPix – Bulk Variation Images.
* Keep the existing plugin slug, text domain, and functionality unchanged.

= 1.5.12 =
* Add WordPress compatibility header and synchronize release metadata.
* Reject missing or invalid product IDs before loading a product.

= 1.5.11 =
* Improve explicit nonce verification and product ID sanitization.
* Document structured JSON validation and reject unexpected assignment fields.

= 1.5.10 =
* Redesign the image management panel with responsive cards, gallery previews and pending-change indicators.

= 1.5.9 =
* Save only explicitly changed image fields and use raw attribute values for matching.
* Validate all requested changes before saving and report interrupted saves.
* Preserve default WooCommerce controls and add refresh and mixed-image indicators.
* Improve gallery compatibility, localization and request handling.
* Correct installation instructions and plugin metadata.

= 1.5.8 =
* Added native variation gallery storage and legacy compatibility fallback.
