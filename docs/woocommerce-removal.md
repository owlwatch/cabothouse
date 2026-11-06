# Cabot House catalog without WooCommerce

Ticket #9553 is a catalog and manufacturer preservation change. It does not add a replacement checkout or order system. The existing three published products have no prices; online purchases remain on the separate shop site.

## Ownership and data

- The existing `manufacturer` post type, `/manufacturers/` URLs, content and Divi layouts stay in place.
- `product_brand` is registered natively when WooCommerce is absent. Existing term IDs, parentage, term metadata, attachment assignments and `__product_brand` mappings are retained. Images remain assignable to brands in WordPress.
- The `product`, `product_cat` and `product_tag` identifiers and configured permalink bases are retained for the six existing catalog records (three published, three drafts). Existing WordPress product/term capabilities are reused; no role grants are added.
- The native catalog renders the existing products and stored Divi shop/brand displays. The Boho Chair's original description is retained in `_et_pb_old_content` behind its legacy Woo layout. Replacing that legacy layout with ordinary editor content will use the new content normally.
- Legacy cart/checkout/account shortcodes show online-store and contact links. Existing redirect-manager data is unchanged. The legacy `/brands/`, `/manufacturers/` and `/luxury-featured-brands/` index aliases are routed to `/all-brands/` while WooCommerce is inactive, avoiding their existing dead redirect chain. Prices, cart actions, ratings and upsells are not reimplemented.
- Existing ACF taxonomy header layouts remain available on catalog archives.

Gallery links resolve upload-relative attachment metadata instead of comparing image URLs with immutable GUIDs. Manufacturer metadata is encoded safely in HTML attributes. Manufacturer/brand editing is still synchronized; term creation and deletion hooks are corrected, and deleting a brand trashes its manufacturer reversibly.

## Local validation

With WooCommerce inactive:

```sh
wp eval-file wp-content/themes/cabothouse/tests/woocommerce-free.php
```

This creates and removes temporary local fixtures. It verifies native registrations, capabilities, bidirectional manufacturer/brand editing, term-ID stability, reversible deletion (including the shared location mirror), local/production/CDN gallery links, orphan and unbranded images, stored catalog modules, and legacy commerce notices. Do not run fixture tests on production.

The local review also compares original content/brand/relationship snapshots, resolves all published manufacturer and product routes, and checks representative frontend pages and gallery interactions. The local production-image fallback and disabled email/cron/external HTTP are environment settings, not part of this Git change.

## Rollout and limits

Deploy the reviewed theme commit through the site's Git workflow. The fallback stays dormant while WooCommerce is active; deploy code before deactivating the plugin. First verify on staging, then deactivate WooCommerce and unused `woocommerce-legacy-rest-api` / `woo-update-manager` companions and refresh rewrite rules with a soft `wp rewrite flush`. No production deployment or deactivation is performed by this local task.

Keep the stored posts, terms, metadata, permalink options and role capabilities. Do not run WooCommerce data-removal cleanup. The native catalog is not intended to support purchasable products, variations, orders, customer accounts, payment integrations or arbitrary future WooCommerce extensions. Those require a separate commerce project. Review the simplified native catalog presentation before production rollout.

## Existing gallery formatting issue

The lightbox title displays literal `<h4>` markup on both the live production baseline and the local clone. Image loading, next-image navigation and inquiry context work. Caption formatting is a separate pre-existing issue; gallery JavaScript is not changed here. No inquiry was submitted during verification.
