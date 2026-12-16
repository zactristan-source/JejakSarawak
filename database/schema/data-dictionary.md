# JejakSarawak Data Dictionary



Owner: Member 5

Status: Draft for team review



## 1\. Database Standards



* Database name: jejaksarawak
* Database engine: MariaDB 10.11
* Storage engine: InnoDB
* Character set: utf8mb4
* Column naming: snake_case
* Product prices: DECIMAL(7,2)
* Order and payment totals: DECIMAL(12,2)



## 2\. Table Definitions



### 2.1 users



Stores registered members and administrators.



| Column | Data Type | Constraints |
| --- | --- | --- |
| user_id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| full_name | VARCHAR(100) | NOT NULL |
| email | VARCHAR(100) | NOT NULL, UNIQUE |
| phone | VARCHAR(15) | NOT NULL |
| address | VARCHAR(200) | NOT NULL |
| postcode | CHAR(5) | NOT NULL |
| city | VARCHAR(100) | NOT NULL |
| state | VARCHAR(50) | NOT NULL |
| password_hash | VARCHAR(255) | NOT NULL |
| role | ENUM('member','admin') | NOT NULL, DEFAULT 'member' |
| status | ENUM('active','suspended') | NOT NULL, DEFAULT 'active' |
| created_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| updated_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |



Requirements:



* Email addresses must be unique and stored in lowercase.
* Passwords must be securely hashed.
* Registration fields must follow Section 5 of the assessment brief.
* User roles and permissions must be checked on the server.



### 2.2 categories



Stores product categories.



| Column | Data Type | Constraints |
| --- | --- | --- |
| category_id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| category_name | VARCHAR(100) | NOT NULL, UNIQUE |



Requirements:



* At least four product categories.
* Categories referenced by products must not be deleted without resolving the relationship.



### 2.3 products



Stores Sarawak craft products, prices, stock and availability.



| Column | Data Type | Constraints |
| --- | --- | --- |
| product_id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| category_id | INT UNSIGNED | NOT NULL, FOREIGN KEY |
| product_name | VARCHAR(100) | NOT NULL |
| description | VARCHAR(1000) | NOT NULL |
| price | DECIMAL(7,2) | NOT NULL, CHECK range |
| stock_quantity | INT UNSIGNED | NOT NULL, DEFAULT 0, CHECK range |
| image_path | VARCHAR(255) | NOT NULL |
| is_available | TINYINT(1) | NOT NULL, DEFAULT 1 |
| is_featured | TINYINT(1) | NOT NULL, DEFAULT 0 |
| created_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP |



Constraints:



* FOREIGN KEY (category_id) REFERENCES categories(category_id)
* UNIQUE (category_id, product_name)
* Product name: 3–100 characters.
* Product description: 20–1000 characters.
* Price: RM0.01–RM99,999.99, maximum two decimal places.
* Stock quantity: whole numbers from 0 to 9999.
* Boolean fields: 0 or 1.



Requirements:



* At least twenty complete Sarawak craft products.
* Product images must be JPG, PNG or WebP, maximum 2 MB.
* Uploaded images must be renamed by the server.
* Administrator price and stock changes must be recorded in the audit log.
* Product availability and stock must be checked before checkout.
* Historical purchase records must be preserved.
* Featured status is provisionally retained for Member 1's catalogue requirements.



### 2.4 carts



Stores guest and registered member shopping carts.



| Column | Data Type | Constraints |
| --- | --- | --- |
| cart_id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| user_id | INT UNSIGNED | NULL, FOREIGN KEY, UNIQUE |
| session_id | VARCHAR(128) | NULL, UNIQUE |
| created_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| updated_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |



Constraints:



* FOREIGN KEY (user_id) REFERENCES users(user_id)
* A cart must belong to either a registered user or a guest session.
* A registered member can have only one current shopping cart.
* A guest session can have only one current shopping cart.



Requirements:



* Support guest and registered member carts.
* Support guest-to-member cart merging after login.
* Guest checkout requires authentication.
* Clear the purchased cart items after successful checkout.



### 2.5 cart_items



Stores products and quantities within shopping carts.



| Column | Data Type | Constraints |
| --- | --- | --- |
| cart_item_id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| cart_id | INT UNSIGNED | NOT NULL, FOREIGN KEY |
| product_id | INT UNSIGNED | NOT NULL, FOREIGN KEY |
| quantity | INT UNSIGNED | NOT NULL, CHECK quantity >= 1 |
| created_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| updated_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |



Constraints:



* FOREIGN KEY (cart_id) REFERENCES carts(cart_id)
* FOREIGN KEY (product_id) REFERENCES products(product_id)
* UNIQUE (cart_id, product_id)
* Quantity must be a positive whole number.
* Quantity must not exceed available stock, enforced by server-side validation.



Requirements:



* Support adding, updating and removing cart items.
* Prevent duplicate product rows within the same cart.
* Retrieve current product prices from the products table.
* Calculate subtotals and cart totals dynamically.
* Validate product availability and stock on the server.
* Recheck stock during checkout to prevent overselling.



### 2.6 orders

* Stores customer orders, delivery information and order totals.
* 
| Column | Data Type | Constraints |
| --- | --- | --- |
| order_id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| user_id | INT UNSIGNED | NOT NULL, FOREIGN KEY |
| order_reference | VARCHAR(50) | NOT NULL, UNIQUE |
| subtotal | DECIMAL(12,2) | NOT NULL, CHECK subtotal >= 0 |
| total_amount | DECIMAL(12,2) | NOT NULL, CHECK total_amount >= 0 |
| status | ENUM('pending_payment','confirmed','processing','completed','cancelled','failed') | NOT NULL, DEFAULT 'pending_payment' |
| recipient_name | VARCHAR(100) | NOT NULL |
| recipient_phone | VARCHAR(15) | NOT NULL |
| delivery_address | VARCHAR(350) | NOT NULL |
| created_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| updated_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |
* 
* Constraints:
* 
* FOREIGN KEY (user_id) REFERENCES users(user_id)
* Order references must be unique.
* Invalid order status transitions must be rejected.
* Monetary amounts must not be negative.
* 
* Requirements:
* 
* Only authenticated members can complete checkout.
* Preserve the complete delivery address at checkout, including postcode, city and state.
* Support order history and status tracking.
* Support atomic transactions and rollback.
* Recheck product prices, availability and stock.
* Prevent overselling.
* Record administrator order status changes.
* Support receipt generation using order records.



### 2.7 order_items



Stores individual purchased products and historical purchase details.



| Column | Data Type | Constraints |
| --- | --- | --- |
| order_item_id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| order_id | INT UNSIGNED | NOT NULL, FOREIGN KEY |
| product_id | INT UNSIGNED | NOT NULL, FOREIGN KEY |
| product_name | VARCHAR(100) | NOT NULL |
| unit_price | DECIMAL(7,2) | NOT NULL, CHECK unit_price > 0 |
| quantity | INT UNSIGNED | NOT NULL, CHECK quantity >= 1 |
| item_total | DECIMAL(12,2) | NOT NULL, CHECK item_total >= 0 |



Constraints:



* FOREIGN KEY (order_id) REFERENCES orders(order_id)
* FOREIGN KEY (product_id) REFERENCES products(product_id)
* UNIQUE (order_id, product_id)
* Quantity must be a positive whole number.
* item_total equals unit_price multiplied by quantity.



Requirements:



* Preserve the product name and unit price at checkout.
* Historical purchases must not change when catalogue prices change.
* Support order receipts and purchase history.
* Support sales reporting and analytics.
* Preserve products referenced by historical purchases.



### 2.8 payments



Stores dummy payment transactions associated with orders.



| Column | Data Type | Constraints |
| --- | --- | --- |
| payment_id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| order_id | INT UNSIGNED | NOT NULL, FOREIGN KEY, UNIQUE |
| payment_reference | VARCHAR(50) | NOT NULL, UNIQUE |
| payment_method | VARCHAR(50) | NOT NULL |
| amount | DECIMAL(12,2) | NOT NULL, CHECK amount >= 0 |
| status | ENUM('pending','success','failed') | NOT NULL, DEFAULT 'pending' |
| created_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP |



Constraints:



- FOREIGN KEY (order_id) REFERENCES orders(order_id)

- UNIQUE (order_id)

- Payment references must be unique.

- Payment amounts must not be negative.

- Successful payment amounts must match the order total.



Requirements:



- Support dummy checkout and payment.

- Maintain payment transaction records.

- Support administrator transaction viewing.

- Support receipt generation.

- Support atomic checkout and rollback.

### 2.9 audit_logs

Stores administrative price, stock and order status changes.

| Column | Data Type | Constraints |
| --- | --- | --- |
| audit_id | INT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| admin_id | INT UNSIGNED | NOT NULL, FOREIGN KEY |
| action | ENUM('price_update','stock_update','order_status_update') | NOT NULL |
| entity_type | ENUM('product','order') | NOT NULL |
| entity_id | INT UNSIGNED | NOT NULL |
| old_value | VARCHAR(255) | NOT NULL |
| new_value | VARCHAR(255) | NOT NULL |
| created_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP |

Constraints:

- FOREIGN KEY (admin_id) REFERENCES users(user_id)
- Administrator permissions must be verified.
- The affected product or order must be valid.
- The action must correspond to the entity type.

Requirements:

- Record administrator product price changes.
- Record administrator product stock changes.
- Record administrator order status changes.
- Preserve previous and updated values.
- Record the responsible administrator and timestamp.
- Support functional test F5.

## 3. Relationships

- categories.category_id -> products.category_id (one-to-many)
- users.user_id -> carts.user_id (optional one-to-one)
- carts.cart_id -> cart_items.cart_id (one-to-many)
- products.product_id -> cart_items.product_id (one-to-many)
- users.user_id -> orders.user_id (one-to-many)
- orders.order_id -> order_items.order_id (one-to-many)
- products.product_id -> order_items.product_id (one-to-many)
- orders.order_id -> payments.order_id (one-to-zero-or-one)
- users.user_id -> audit_logs.admin_id (one-to-many)
- Carts and products have a many-to-many relationship through cart_items.
- Orders and products have a many-to-many relationship through order_items.

## 4. Design Review

The database contains nine proposed related tables.

The design follows the assessment requirements and
the requirements collected from Members 1 to 7.

Final confirmation is required before SQL implementation.


## 5. Database Constraints

### 5.1 Primary Keys

All nine tables use INT UNSIGNED AUTO_INCREMENT
primary keys.

### 5.2 Foreign Key Deletion Rules

| Parent Table | Child Table | Foreign Key | ON DELETE |
| --- | --- | --- | --- |
| categories | products | category_id | RESTRICT |
| users | carts | user_id | RESTRICT |
| carts | cart_items | cart_id | CASCADE |
| products | cart_items | product_id | RESTRICT |
| users | orders | user_id | RESTRICT |
| orders | order_items | order_id | RESTRICT |
| products | order_items | product_id | RESTRICT |
| orders | payments | order_id | RESTRICT |
| users | audit_logs | admin_id | RESTRICT |

Foreign keys preserve referential integrity.
Historical order, payment and audit records
must be protected.

### 5.3 Unique Constraints

- users: email
- categories: category_name
- products: category_id, product_name
- carts: user_id
- carts: session_id
- cart_items: cart_id, product_id
- orders: order_reference
- order_items: order_id, product_id
- payments: payment_reference
- payments: order_id (subject to Member 4 confirmation)

### 5.4 Database Validation

- Product name: 3-100 characters.
- Product description: 20-1000 characters.
- Product price: RM0.01-RM99,999.99.
- Product stock: 0-9999.
- Cart and order item quantities: positive whole numbers.
- Product availability and featured status: 0 or 1.
- Monetary amounts must not be negative.
- Each cart must belong to either a member or a guest.
- Stored order, payment, account and audit status
  values must follow their defined ENUM values.

### 5.5 Server-Side Validation

- Enforce the field rules in Section 5 of the
  assessment brief.
- Validate user roles and account status.
- Suspended accounts cannot log in or purchase.
- Validate product availability and quantity
  against current stock.
- Reject invalid order status transitions.
- Validate product image format, size and filename.
- Validate monetary values before database storage.
- Enforce the seven agreed business rules.
- Verify administrator permissions before
  protected operations.
- Validate audit entity references and action types.

### 5.6 Transaction Requirements

- Use InnoDB for all tables.
- Use prepared statements through PHP PDO.
- Checkout must run within a database transaction.
- Recheck prices, availability and stock.
- Use row locking or equivalent overselling prevention.
- Deduct stock only after successful dummy payment.
- Roll back failed checkout operations.
- Preserve historical order names and prices.
- Save administrative updates and corresponding
  audit records within the same transaction.
