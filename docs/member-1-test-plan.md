# Member 1 – Catalogue and Responsive UI Test Plan

Run the database tests after importing the schema and seed files into MariaDB 10.11.

## Automated database smoke test

From the repository root, run:

~~~bash
php tests/catalogue-query-smoke.php
~~~

The script checks the seeded categories and products, search, category filtering, price filtering, price sorting, availability filtering and pagination.

## Manual functional tests

| Test ID | Scenario | Expected result |
|---|---|---|
| M1-01 | Open the homepage | Homepage loads with live category and featured product data. |
| M1-02 | Click a category card | Catalogue opens with that category selected. |
| M1-03 | Search for Pua Kumbu | Matching products appear. |
| M1-04 | Search for a keyword with no match | Empty-state message appears with a clear-filters link. |
| M1-05 | Select one category | Only products in that category appear. |
| M1-06 | Set minimum and maximum price | Every displayed product is within the selected price range. |
| M1-07 | Enter minimum price higher than maximum | Validation message appears and the invalid range is not applied. |
| M1-08 | Sort by price low to high | Prices are in ascending order. |
| M1-09 | Sort by price high to low | Prices are in descending order. |
| M1-10 | Sort by newest | Newer products appear first. |
| M1-11 | Move to the next page | A different set of products appears and current filters remain selected. |
| M1-12 | Open a product detail | Name, category, description, price, stock and date-added information match the database. |
| M1-13 | Open a product marked unavailable | Product is not shown in the public catalogue or public detail page. |
| M1-14 | Open an available product with zero stock | Product is labelled out of stock and the add-to-cart button is disabled. |
| M1-15 | Enter HTML-like text in search | The page displays input safely and does not execute it. |
| M1-16 | Use the mobile navigation toggle | Menu opens and closes; aria-expanded updates. |

## Responsive visual checks

Use browser developer tools or real devices. Check for horizontal overflow, clipped text, unreadable controls and overlapping content.

| View | Suggested viewport | Expected layout |
|---|---:|---|
| Desktop | 1440 × 900 | Full navigation, two-column hero, four category cards, four homepage product cards, three catalogue columns. |
| Tablet | 768 × 1024 | Collapsed navigation, stacked hero, two category columns, two catalogue columns and filters above results. |
| Smartphone | 390 × 844 | Collapsed navigation, single-column hero, two compact category/product columns, stacked filter controls and readable product details. |

## Screenshot evidence

Save screenshots of the running site in docs/screenshots/. Suggested files:

- homepage-desktop.png
- catalogue-desktop.png
- product-detail-desktop.png
- homepage-tablet.png
- catalogue-mobile.png
- product-detail-mobile.png

Do not use Figma mock-ups as proof that the PHP implementation passed the responsive checks.
