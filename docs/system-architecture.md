# JejakSarawak – System Architecture Overview

This is the simplified storefront architecture for the project report. It shows Member 1's public catalogue and the shared modules owned by the other team members.

~~~mermaid
flowchart TD
    A[Visitor browser] --> B[PHP storefront pages]
    B --> C[Shared header, footer and CSS]
    B --> D[Catalogue query functions]
    D --> E[PDO database connection]
    E --> F[(MariaDB 10.11)]
    F --> G[categories table]
    F --> H[products table]
    B -. future integration .-> I[M2 Authentication]
    B -. future integration .-> J[M3 Shopping Cart]
    F -. schema ownership .-> K[M5 Database]
    E -. security review .-> L[M7 Security and Deployment]
~~~

## Request flow

1. A visitor opens the homepage or product catalogue.
2. PHP loads the shared layout and the catalogue query functions.
3. The query functions use PDO prepared statements to retrieve categories and products from MariaDB.
4. Search, category, price and sorting values are validated and applied on the server.
5. Pagination is applied in the SQL query.
6. PHP escapes database and user-provided text before rendering HTML.

## Ownership and integration

- M1: public storefront, responsive styles, catalogue queries and product detail presentation.
- M2: member authentication and account routes.
- M3: cart persistence and add-to-cart behaviour.
- M4: checkout and payment.
- M5: database schema, ERD, data dictionary and initial product seed data.
- M6: order management and sales analytics.
- M7: shared security, final PDO conventions, testing and deployment.

The current M1 branch includes a minimal PDO bootstrap for local execution. M7 should review it and establish the final shared connection/security implementation before all modules are merged.
