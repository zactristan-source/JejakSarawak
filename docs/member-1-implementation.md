# Member 1 – UI/UX and Product Catalogue

## Scope completed in this branch

- JejakSarawak visual identity, colour palette and reusable storefront styles.
- Homepage with product categories, featured products and a short project story section.
- Shared responsive navigation and footer.
- Live product catalogue using the shared MariaDB schema.
- Individual product detail page.
- Keyword search across product name, description and category.
- Category filtering and minimum/maximum price filtering.
- Recommended, price-low-to-high, price-high-to-low and newest sorting.
- Six products per page with working pagination.
- Public catalogue restricted to products where is_available = 1.
- Responsive layout for desktop, tablet and smartphone.
- Basic accessibility support: semantic landmarks, labels, keyboard focus, skip link and status messages.

## Design reference

The supplied Figma file is used as the visual reference for the page structure and styling:

- Forest green: #234B3C
- Deep forest: #17372C
- Terracotta: #B96345
- Gold accent: #C89B58
- Cream background: #F6F2E9
- Paper surface: #FFFEFB
- Muted text: #758078
- Border: #E6E0D5
- Pale green: #E8EFE8
- Typography: Inter with system sans-serif fallbacks.

The implementation keeps the same overall flow: announcement strip, main navigation, hero, craft categories, featured collection, maker/story section, catalogue filters and product detail layout. Existing product images committed by M5 are reused so the storefront uses the project's own catalogue assets.

## Database integration

The pages use the existing products and categories tables. The code uses the exact field names from database/schema/schema.sql:

- product_id
- category_id
- product_name
- description
- price
- stock_quantity
- image_path
- is_available
- is_featured
- created_at

The category name is retrieved through a join with categories. All catalogue values are loaded from MariaDB; product names, prices, stock counts and category counts are not hardcoded in the page layout.

### Availability rule

The public catalogue and product detail query require products.is_available = 1. A product with zero stock remains visible if it is marked available, but its detail page clearly shows "Currently out of stock". The add-to-cart button is disabled for zero-stock products.

### Data not present in the shared schema

The Figma reference includes a rating display, but the shared database does not contain product rating or review fields. Ratings are omitted rather than invented. The product detail page uses the single image_path field in the schema; it does not fabricate additional product thumbnails.

The Figma reference also shows an announcement about free shipping above a stated amount. This message is not used because a shipping threshold is not defined in the shared database requirements.

## Important files

| File | Purpose |
|---|---|
| config/database.php | PDO connection bootstrap for local catalogue integration |
| config/local.example.php | Safe local configuration template |
| includes/store-helpers.php | Escaping, URL, price and image helpers |
| includes/store-header.php | Shared public navigation and search |
| includes/store-footer.php | Shared footer |
| includes/product-card.php | Reusable product card |
| index.php | Homepage |
| products/catalogue.php | Reusable prepared-statement catalogue queries |
| products/index.php | Searchable and filterable catalogue |
| products/view.php | Individual product detail |
| assets/css/store.css | Central storefront design system and responsive styles |
| assets/js/store.js | Mobile navigation and integration feedback |
| assets/images/product-placeholder.svg | Fallback product image |

## Local setup

1. Put the repository in the XAMPP htdocs folder.
2. Start Apache and MariaDB/MySQL.
3. In phpMyAdmin, import the SQL files in this order: database/schema/schema.sql, database/seeds/categories.sql, database/seeds/products.sql.
4. Copy config/local.example.php to config/local.php.
5. Update the database username and password in config/local.php.
6. Open http://localhost/JejakSarawak/.

config/local.php is ignored by Git. Never commit local credentials.

The same connection can be configured with environment variables: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD, DB_CHARSET and APP_ENV.

## Integration dependencies

- M5 owns the schema and exact database column names. This implementation does not change the schema.
- M7 owns the final shared PDO, session and security components. config/database.php is a small integration bootstrap so the catalogue can be run locally; M7 should review it and align or replace it with the final shared PDO component before the team-wide merge.
- M2 owns authentication. The public header keeps the navigation focused on Home, Shop and Our Story until the login route is ready.
- M3 owns the cart. The product detail page includes a clear integration point and feedback message; it does not pretend that an unfinished cart action has been completed.

## Manual screenshot evidence still to capture

After running the site with the seeded database, capture these real browser screenshots and save them under docs/screenshots/:

- homepage-desktop.png – 1440 × 900
- catalogue-desktop.png – 1440 × 900
- product-detail-desktop.png – 1440 × 900
- homepage-tablet.png – 768 × 1024
- catalogue-mobile.png – 390 × 844
- product-detail-mobile.png – 390 × 844

These are evidence items for the project report. Capture them from the running implementation, not from design mock-ups.

## Member 1 contribution statement

Member 1: Led the storefront design direction and implemented the responsive homepage, shared navigation and footer, reusable product card, live product catalogue, product detail page, keyword search, category and price filters, sorting, pagination, prepared database queries, local setup guidance, test plan and architecture documentation. Coordinated database field usage with M5 and documented the integration points for M2, M3 and M7.
