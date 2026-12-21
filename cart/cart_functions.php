<?php
// cart/cart_functions.php

/**
 * Ensure a guest session identifier exists in PHP session (coordinate with M2/M7).
 */
function getGuestSessionId(): string
{
    app_session_start();

    return session_id();
}
/**
 * Get the current active cart ID (member or guest), creating one if needed.
 */
function getOrCreateCartId(PDO $pdo, ?int $userId = null): int
{
    if ($userId !== null) {
        $stmt = $pdo->prepare('SELECT cart_id FROM carts WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $cartId = $stmt->fetchColumn();

        if ($cartId) {
            return (int) $cartId;
        }

        $insert = $pdo->prepare('INSERT INTO carts (user_id, session_id) VALUES (?, NULL)');
        $insert->execute([$userId]);
        return (int) $pdo->lastInsertId();
    }

    $guestSessionId = getGuestSessionId();
    $stmt = $pdo->prepare('SELECT cart_id FROM carts WHERE session_id = ? LIMIT 1');
    $stmt->execute([$guestSessionId]);
    $cartId = $stmt->fetchColumn();

    if ($cartId) {
        return (int) $cartId;
    }

    $insert = $pdo->prepare('INSERT INTO carts (user_id, session_id) VALUES (NULL, ?)');
    $insert->execute([$guestSessionId]);
    return (int) $pdo->lastInsertId();
}

/**
 * Add a product to cart, combining duplicates and validating against available stock.
 */
function addToCart(PDO $pdo, int $productId, int $quantity, ?int $userId = null): array
{
    if ($quantity <= 0) {
        return ['success' => false, 'message' => 'Quantity must be at least 1.'];
    }

    // Fetch live product availability and stock
    $pStmt = $pdo->prepare('SELECT product_id, product_name, stock_quantity, is_available FROM products WHERE product_id = ? LIMIT 1');
    $pStmt->execute([$productId]);
    $product = $pStmt->fetch(PDO::FETCH_ASSOC);

    if (!$product || !$product['is_available']) {
        return ['success' => false, 'message' => 'Product is unavailable.'];
    }

    $availableStock = (int) $product['stock_quantity'];
    $cartId = getOrCreateCartId($pdo, $userId);

    // Check if product is already in this cart
    $cStmt = $pdo->prepare('SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? LIMIT 1');
    $cStmt->execute([$cartId, $productId]);
    $existing = $cStmt->fetch(PDO::FETCH_ASSOC);

    $newQty = $existing ? ((int) $existing['quantity'] + $quantity) : $quantity;

    if ($newQty > 10) {
    return [
        'success' => false,
        'message' => 'Maximum 10 units per product.'
    ];
}

    if ($newQty > $availableStock) {
        return [
            'success' => false,
            'message' => "Only {$availableStock} unit(s) of {$product['product_name']} available in stock."
        ];
    }

    if ($existing) {
        $uStmt = $pdo->prepare('UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE cart_item_id = ?');
        $uStmt->execute([$newQty, $existing['cart_item_id']]);
    } else {
        $iStmt = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
        $iStmt->execute([$cartId, $productId, $newQty]);
    }

    $pdo->prepare('UPDATE carts SET updated_at = NOW() WHERE cart_id = ?')->execute([$cartId]);

    return ['success' => true, 'message' => 'Added to cart.'];
}

/**
 * Update quantity of an existing cart item (validates against stock).
 */
function updateCartItemQuantity(PDO $pdo, int $cartItemId, int $quantity, ?int $userId = null): array
{
    if ($quantity <= 0) {
        return removeCartItem($pdo, $cartItemId, $userId);
    }

    if ($quantity > 10) {
    return [
        'success' => false,
        'message' => 'Maximum 10 units per product.'
    ];
}

    $cartId = getOrCreateCartId($pdo, $userId);

    $stmt = $pdo->prepare(
        'SELECT ci.cart_item_id, p.product_name, p.stock_quantity, p.is_available
         FROM cart_items ci
         JOIN products p ON p.product_id = ci.product_id
         WHERE ci.cart_item_id = ? AND ci.cart_id = ?
         LIMIT 1'
    );
    $stmt->execute([$cartItemId, $cartId]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        return ['success' => false, 'message' => 'Cart item not found.'];
    }

    if (!$item['is_available'] || $quantity > (int) $item['stock_quantity']) {
        return [
            'success' => false,
            'message' => "Cannot update quantity. Available stock for {$item['product_name']}: {$item['stock_quantity']}."
        ];
    }

    $uStmt = $pdo->prepare('UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE cart_item_id = ?');
    $uStmt->execute([$quantity, $cartItemId]);

    $pdo->prepare('UPDATE carts SET updated_at = NOW() WHERE cart_id = ?')->execute([$cartId]);

    return ['success' => true, 'message' => 'Cart updated.'];
}

/**
 * Remove a single item from the active cart.
 */
function removeCartItem(PDO $pdo, int $cartItemId, ?int $userId = null): array
{
    $cartId = getOrCreateCartId($pdo, $userId);

    $stmt = $pdo->prepare('DELETE FROM cart_items WHERE cart_item_id = ? AND cart_id = ?');
    $stmt->execute([$cartItemId, $cartId]);

    $pdo->prepare('UPDATE carts SET updated_at = NOW() WHERE cart_id = ?')->execute([$cartId]);

    return ['success' => true, 'message' => 'Item removed from cart.'];
}

/**
 * Merge guest cart into member cart right after login (call from M2 login handler).
 */
function mergeGuestCartIntoMemberCart(PDO $pdo, int $userId, string $guestSessionId): void
{
    if (empty($guestSessionId)) {
        return;
    }

    $pdo->beginTransaction();

    try {
        $gStmt = $pdo->prepare('SELECT cart_id FROM carts WHERE session_id = ? AND user_id IS NULL LIMIT 1');
        $gStmt->execute([$guestSessionId]);
        $guestCartId = $gStmt->fetchColumn();

        if (!$guestCartId) {
            $pdo->commit();
            return;
        }

        $memberCartId = getOrCreateCartId($pdo, $userId);

        // Fetch all items in guest cart along with current product stock
        $itemsStmt = $pdo->prepare(
            'SELECT ci.product_id, ci.quantity, p.stock_quantity, p.is_available
             FROM cart_items ci
             JOIN products p ON p.product_id = ci.product_id
             WHERE ci.cart_id = ?'
        );
        $itemsStmt->execute([$guestCartId]);
        $guestItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($guestItems as $item) {
            if (!$item['is_available'] || (int) $item['stock_quantity'] <= 0) {
                continue;
            }

            $mStmt = $pdo->prepare('SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? LIMIT 1');
            $mStmt->execute([$memberCartId, $item['product_id']]);
            $existing = $mStmt->fetch(PDO::FETCH_ASSOC);

            $combinedQty = $existing
                ? ((int) $existing['quantity'] + (int) $item['quantity'])
                : (int) $item['quantity'];

            // Cap at available stock during merge
            $finalQty = min($combinedQty, (int) $item['stock_quantity'], 10);

            if ($existing) {
                $uStmt = $pdo->prepare('UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE cart_item_id = ?');
                $uStmt->execute([$finalQty, $existing['cart_item_id']]);
            } else {
                $iStmt = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
                $iStmt->execute([$memberCartId, $item['product_id'], $finalQty]);
            }
        }

        // Remove merged guest cart (cascades to guest cart_items)
        $pdo->prepare('DELETE FROM carts WHERE cart_id = ?')->execute([$guestCartId]);
        $pdo->prepare('UPDATE carts SET updated_at = NOW() WHERE cart_id = ?')->execute([$memberCartId]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Retrieve cart items with live prices from products table and dynamic subtotals/total.
 */
function getCartDetails(PDO $pdo, ?int $userId = null): array
{
    $cartId = getOrCreateCartId($pdo, $userId);

    $stmt = $pdo->prepare(
        'SELECT ci.cart_item_id,
                ci.product_id,
                ci.quantity,
                p.product_name,
                p.price,
                p.stock_quantity,
                p.image_path,
                p.is_available
         FROM cart_items ci
         JOIN products p ON p.product_id = ci.product_id
         WHERE ci.cart_id = ?
         ORDER BY ci.created_at DESC'
    );
    $stmt->execute([$cartId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $items = [];
    $total = 0.0;
    $totalQuantity = 0;

    foreach ($rows as $row) {
        $price = (float) $row['price'];
        $qty = (int) $row['quantity'];
        $subtotal = $price * $qty;

        $items[] = [
            'cart_item_id' => (int) $row['cart_item_id'],
            'product_id'   => (int) $row['product_id'],
            'product_name' => $row['product_name'],
            'image_path'   => $row['image_path'],
            'unit_price'   => $price,
            'quantity'     => $qty,
            'stock'        => (int) $row['stock_quantity'],
            'is_available' => (bool) $row['is_available'],
            'subtotal'     => $subtotal,
        ];

        $total += $subtotal;
        $totalQuantity += $qty;
    }

    return [
        'cart_id'        => $cartId,
        'items'          => $items,
        'total_quantity' => $totalQuantity,
        'total'          => $total,
    ];
}

/**
 * Compatibility function for Member 2 authentication.
 */
function cart_merge_guest_into_member(
    string $guestSid,
    int $userId
): void {
    mergeGuestCartIntoMemberCart(
        db(),
        $userId,
        $guestSid
    );
}
