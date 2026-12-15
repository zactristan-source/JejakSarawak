\# JejakSarawak Database Requirements



\## 1. Database Overview



JejakSarawak is an e-commerce web application for Sarawak handicraft products. The shared database supports product browsing, authentication, shopping carts, checkout, order processing, administration and sales analytics.



\- Database Owner: Member 5

\- Database Name: jejaksarawak

\- Database Engine: MariaDB 10.11

\- Storage Engine: InnoDB

\- Character Set: utf8mb4

\- Backend: PHP 8.4

\- Database Access: PHP PDO

\- Document Status: Draft for team review



\## 2. Functional Requirements



\### 2.1 Member 1 – Product Catalogue



\- Store product names, descriptions, images, prices and stock.

\- Organise products into categories.

\- Support product availability and featured status.

\- Support search, filtering, sorting and pagination.



\### 2.2 Member 2 – Authentication



\- Store member and administrator accounts.

\- Maintain unique email addresses.

\- Store securely hashed passwords.

\- Support active and suspended account statuses.

\- Store contact and delivery address information.



\### 2.3 Member 3 – Shopping Cart



\- Support guest and authenticated member carts.

\- Identify guest carts using session identifiers.

\- Associate member carts with registered users.

\- Support adding, updating and removing cart items.

\- Prevent duplicate product rows within the same cart.

\- Support quantity and stock validation.

\- Support guest-to-member cart merging.

\- Retrieve current product prices for cart calculations.



\### 2.4 Member 4 – Checkout and Payment



\- Store orders and associated order items.

\- Preserve historical product names and purchase prices.

\- Store delivery information at checkout.

\- Record dummy payment transactions.

\- Maintain order and payment statuses.

\- Validate stock and availability during checkout.

\- Support atomic transactions and rollback.

\- Prevent overselling and duplicate order submissions.



\### 2.5 Member 5 – Database and Product Administration



\- Design and maintain the shared database schema.

\- Define primary keys, foreign keys and constraints.

\- Prepare the ERD and data dictionary.

\- Provide at least four product categories.

\- Provide at least twenty complete product records.

\- Implement administrator category and product management.

\- Validate product information, prices and stock.

\- Manage product availability and featured status.

\- Preserve historical order information.

\- Record administrative price and stock changes.



\### 2.6 Member 6 – Order Management and Analytics



\- Support order listing and filtering.

\- Support valid order status transitions.

\- Record administrative order status changes.

\- Calculate total sales and transaction counts.

\- Calculate member and product counts.

\- Identify low-stock products.

\- Support sales analysis by category and date.

\- Support dashboard queries and filters.



\### 2.7 Member 7 – Security, Testing and Deployment



\- Support secure PDO connections and prepared statements.

\- Maintain referential integrity.

\- Support transaction and security testing.

\- Separate development and production configurations.

\- Exclude credentials from version control.

\- Support database import and export.



\## 3. Proposed Database Tables



| Table | Purpose |

| --- | --- |

| users | Member and administrator accounts |

| categories | Product classifications |

| products | Product information, prices and stock |

| carts | Guest and member shopping carts |

| cart\_items | Products and quantities within carts |

| orders | Order summaries and delivery information |

| order\_items | Historical purchased product details |

| payments | Dummy payment transactions |

| audit\_logs | Administrative change history |



The proposed database contains nine related tables. Final attributes and constraints will be documented in the data dictionary.



\## 4. Database Integrity Requirements



\- Every table must have a primary key.

\- Foreign keys must maintain valid relationships.

\- Support at least two one-to-many relationships.

\- Support at least one many-to-many relationship.

\- Monetary values must use DECIMAL data types.

\- Product prices must be greater than zero.

\- Product stock must be a non-negative integer.

\- Cart quantities must be positive integers.

\- Product names must be unique within their category.

\- User email addresses must be unique.

\- Checkout operations must use transactions.

\- Historical order records must be preserved.

\- Administrative changes must be auditable.



\## 5. Reporting and Analytics Requirements



\- JOIN operations.

\- Aggregate functions.

\- GROUP BY operations.

\- Filtering and sorting.

\- Pagination.

\- Calculated values.

\- Sales and inventory reporting.



\## 6. Security Requirements



\- Passwords must be securely hashed.

\- User inputs must be validated on the server.

\- SQL queries must use prepared statements.

\- Administrator operations must require authorisation.

\- Database credentials must not be committed to GitHub.

\- Development seed data must not contain real user data.

\- Database backups must remain outside tracked directories.



\## 7. Version Control and Collaboration



Member 5 maintains the shared database schema, seed scripts, ERD and data dictionary.



Changes affecting shared tables or column names must be communicated to dependent team members before implementation.



\- Schema directory: database/schema/

\- Seed directory: database/seeds/

\- Development branch: feature/m5-database



Changes are submitted to main through reviewed pull requests.



\## 8. Pending Design Decisions



\- Final table attributes and data types.

\- Foreign key deletion and update rules.

\- Cart lifecycle and uniqueness constraints.

\- Order and payment status definitions.

\- Checkout concurrency and duplicate prevention.

\- Historical category information for analytics.

\- Final business rules and discount calculations.

\- Final audit log structure.



These decisions will be resolved during database design and team review before schema implementation.

