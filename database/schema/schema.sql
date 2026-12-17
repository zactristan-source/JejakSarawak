-- JejakSarawak Database Schema
-- Project: TMN3223 Web Application Development
-- Owner: Member 5
-- Database Engine: MariaDB 10.11
-- Storage Engine: InnoDB
-- Character Set: utf8mb4

CREATE DATABASE IF NOT EXISTS jejaksarawak
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE jejaksarawak;

-- ==================================================
-- Table 1: users
-- ==================================================

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    address VARCHAR(200) NOT NULL,
    postcode CHAR(5) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('member', 'admin') NOT NULL DEFAULT 'member',
    status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_users_email UNIQUE (email)

) ENGINE=InnoDB;

-- ==================================================
-- Table 2: categories
-- ==================================================

CREATE TABLE IF NOT EXISTS categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,

    CONSTRAINT uq_categories_name UNIQUE (category_name)

) ENGINE=InnoDB;

-- ==================================================
-- Table 3: products
-- ==================================================

CREATE TABLE IF NOT EXISTS products (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    description VARCHAR(1000) NOT NULL,
    price DECIMAL(7,2) NOT NULL,
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    image_path VARCHAR(255) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id)
        REFERENCES categories(category_id)
        ON DELETE RESTRICT,

    CONSTRAINT uq_products_category_name
        UNIQUE (category_id, product_name),

    CONSTRAINT chk_products_name
        CHECK (CHAR_LENGTH(TRIM(product_name)) BETWEEN 3 AND 100),

    CONSTRAINT chk_products_description
        CHECK (CHAR_LENGTH(TRIM(description)) BETWEEN 20 AND 1000),

    CONSTRAINT chk_products_price
        CHECK (price BETWEEN 0.01 AND 99999.99),

    CONSTRAINT chk_products_stock
        CHECK (stock_quantity BETWEEN 0 AND 9999),

    CONSTRAINT chk_products_availability
        CHECK (is_available IN (0, 1)),

    CONSTRAINT chk_products_featured
        CHECK (is_featured IN (0, 1))

) ENGINE=InnoDB;

-- ==================================================
-- Table 4: carts
-- ==================================================

CREATE TABLE IF NOT EXISTS carts (
    cart_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    session_id VARCHAR(128) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_carts_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE RESTRICT,

    CONSTRAINT uq_carts_user
        UNIQUE (user_id),

    CONSTRAINT uq_carts_session
        UNIQUE (session_id),

    CONSTRAINT chk_carts_owner
        CHECK (
            (user_id IS NOT NULL AND session_id IS NULL)
            OR
            (user_id IS NULL AND session_id IS NOT NULL)
        )

) ENGINE=InnoDB;

-- ==================================================
-- Table 5: cart_items
-- ==================================================

CREATE TABLE IF NOT EXISTS cart_items (
    cart_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_cart_items_cart
        FOREIGN KEY (cart_id)
        REFERENCES carts(cart_id)
        ON DELETE CASCADE,

    CONSTRAINT fk_cart_items_product
        FOREIGN KEY (product_id)
        REFERENCES products(product_id)
        ON DELETE RESTRICT,

    CONSTRAINT uq_cart_items_product
        UNIQUE (cart_id, product_id),

    CONSTRAINT chk_cart_items_quantity
        CHECK (quantity >= 1)

) ENGINE=InnoDB;

-- ==================================================
-- Table 6: orders
-- ==================================================

CREATE TABLE IF NOT EXISTS orders (
    order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    order_reference VARCHAR(50) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL,
    status ENUM(
        'pending_payment',
        'confirmed',
        'processing',
        'completed',
        'cancelled',
        'failed'
    ) NOT NULL DEFAULT 'pending_payment',
    recipient_name VARCHAR(100) NOT NULL,
    recipient_phone VARCHAR(15) NOT NULL,
    delivery_address VARCHAR(350) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE RESTRICT,

    CONSTRAINT uq_orders_reference
        UNIQUE (order_reference),

    CONSTRAINT chk_orders_subtotal
        CHECK (subtotal >= 0),

    CONSTRAINT chk_orders_total
        CHECK (total_amount >= 0)

) ENGINE=InnoDB;

-- ==================================================
-- Table 7: order_items
-- ==================================================

CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    unit_price DECIMAL(7,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    item_total DECIMAL(12,2) NOT NULL,

    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_order_items_product
        FOREIGN KEY (product_id)
        REFERENCES products(product_id)
        ON DELETE RESTRICT,

    CONSTRAINT uq_order_items_product
        UNIQUE (order_id, product_id),

    CONSTRAINT chk_order_items_price
        CHECK (unit_price > 0),

    CONSTRAINT chk_order_items_quantity
        CHECK (quantity >= 1),

    CONSTRAINT chk_order_items_total
        CHECK (item_total >= 0)

) ENGINE=InnoDB;

-- ==================================================
-- Table 8: payments
-- ==================================================

CREATE TABLE IF NOT EXISTS payments (
    payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    payment_reference VARCHAR(50) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM(
        'pending',
        'success',
        'failed'
    ) NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_payments_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON DELETE RESTRICT,

    CONSTRAINT uq_payments_order
        UNIQUE (order_id),

    CONSTRAINT uq_payments_reference
        UNIQUE (payment_reference),

    CONSTRAINT chk_payments_amount
        CHECK (amount >= 0)

) ENGINE=InnoDB;

-- ==================================================
-- Table 9: audit_logs
-- ==================================================

CREATE TABLE IF NOT EXISTS audit_logs (
    audit_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    action ENUM(
        'price_update',
        'stock_update',
        'order_status_update'
    ) NOT NULL,
    entity_type ENUM(
        'product',
        'order'
    ) NOT NULL,
    entity_id INT UNSIGNED NOT NULL,
    old_value VARCHAR(255) NOT NULL,
    new_value VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_audit_logs_admin
        FOREIGN KEY (admin_id)
        REFERENCES users(user_id)
        ON DELETE RESTRICT

) ENGINE=InnoDB;


