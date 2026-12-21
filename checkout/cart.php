<?php

declare(strict_types=1);

/**
 * Retrieve the current shopping cart items
 * belonging to a registered member.
 */
function getCheckoutCart(PDO $pdo, int $userId): array
{
    if ($userId <= 0) {
        return [];
    }

    $sql = "
        SELECT
            c.cart_id,
            ci.cart_item_id,
            p.product_id,
            p.product_name,
            p.price,
            ci.quantity,
            p.stock_quantity,
            p.is_available,
            p.image_path,
            p.price * ci.quantity AS item_total
        FROM carts c
        INNER JOIN cart_items ci
            ON c.cart_id = ci.cart_id
        INNER JOIN products p
            ON ci.product_id = p.product_id
        WHERE c.user_id = :user_id
        ORDER BY p.product_id ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->bindValue(
        ':user_id',
        $userId,
        PDO::PARAM_INT
    );

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Validate shopping cart items before checkout.
 */
function validateCheckoutCart(array $items): array
{
    $errors = [];

    // Check whether the shopping cart is empty.
    if (empty($items)) {
        return ['Your shopping cart is empty.'];
    }

    foreach ($items as $item) {

        $name = $item['product_name'];
        $quantity = (int) $item['quantity'];
        $stock = (int) $item['stock_quantity'];
        $available = (int) $item['is_available'];

        // Check minimum quantity.
        if ($quantity < 1) {
            $errors[] = "$name: Quantity must be at least 1.";
        }

        // Business rule: Maximum 10 units per product.
        if ($quantity > 10) {
            $errors[] = "$name: Maximum 10 units per order.";
        }

        // Check product availability.
        if ($available !== 1) {
            $errors[] = "$name is currently unavailable.";
        }

        // Check sufficient stock.
        if ($quantity > $stock) {
            $errors[] = "$name: Insufficient stock. Only $stock available.";
        }
    }

    return $errors;
}
