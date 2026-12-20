# JejakSarawak – Project Introduction and System Overview

## 1. Project introduction

JejakSarawak is a collaborative e-commerce web application project. Its public storefront is designed to help visitors browse a sample catalogue of Sarawak craft-inspired products in one place.

The initial catalogue supplied by Member 5 contains 20 products across four categories:

1. Traditional Textiles
2. Beadwork and Accessories
3. Rattan and Bamboo Crafts
4. Woodcraft and Decorative Items

The project uses a shared database so that each team member can develop a separate module while following the same product, user, cart and order data structure.

## 2. Project objectives

- Present the product catalogue in a clear and attractive storefront.
- Allow visitors to find products using search, category and price filters.
- Provide sorting and pagination so the catalogue is easy to browse.
- Display product descriptions, prices and stock availability.
- Provide a consistent responsive interface on desktop, tablet and smartphone.
- Integrate the public storefront with the shared MariaDB database.

## 3. Intended users

| User | Main purpose |
|---|---|
| Visitor | Browse products, search and view product details. |
| Registered member | Use account and shopping features when the authentication and cart modules are integrated. |
| Administrator | Manage products, categories, orders and reports through the team admin modules. |

## 4. Main system modules

| Member | Module | Main responsibility |
|---|---|---|
| M1 | UI/UX and Product Catalogue | Homepage, navigation, footer, catalogue, search, filters, sorting, pagination and product details. |
| M2 | Authentication | Registration, login and member management. |
| M3 | Shopping Cart | Cart records, quantities and cart updates. |
| M4 | Checkout and Payment | Order placement and dummy payment flow. |
| M5 | Database and Product Management | Shared schema, ERD, data dictionary, seed data and admin product management. |
| M6 | Order Management and Analytics | Order processing and sales dashboard. |
| M7 | Security, Testing and Deployment | Shared security, validation, testing and deployment. |

## 5. Technology stack

- Frontend: HTML, CSS and Vanilla JavaScript.
- Backend: PHP 8.4.
- Database: MariaDB 10.11 using InnoDB.
- Database access: PHP PDO and prepared statements.
- Local development: XAMPP.
- Browser-side interactions: JavaScript.

## 6. Member 1 user journey

The current public storefront supports this flow:

1. Visitor opens the homepage.
2. Visitor selects a craft category or opens the full catalogue.
3. Visitor searches by keyword or filters by category and price range.
4. Visitor sorts the products and moves between catalogue pages.
5. Visitor opens a product to view its description, price, category and stock status.

The next step, adding an item to a cart, is an integration point for Member 3. Authentication is owned by Member 2. Those modules are not represented as completed functionality in the Member 1 storefront.

## 7. Database relationship used by Member 1

Member 1 reads from two shared tables:

- categories: provides category IDs and category names.
- products: provides product name, description, price, stock quantity, image path, availability, featured status and date added.

The product catalogue joins products.category_id to categories.category_id. The schema is owned by Member 5 and is not modified by this module.

## 8. Expected outcome

The Member 1 deliverable is a simple, consistent and responsive public storefront that retrieves real catalogue data from the shared database and provides working product discovery functions. The remaining group modules can be connected through the agreed shared database and route conventions.
