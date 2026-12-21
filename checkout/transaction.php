<?php

declare(strict_types=1);
require_once __DIR__ . '/payment-methods.php';
require_once __DIR__ . '/totals.php';

/**
 * Retrieve and lock cart items and product rows
 * during an active database transaction.
 */
function getLockedCheckoutCart(PDO $pdo, int $userId): array
{
    if (!$pdo->inTransaction()) {
        throw new LogicException(
            'An active transaction is required.'
        );
    }

    // 1. Lock the member's cart.
    $stmt = $pdo->prepare("
        SELECT cart_id
        FROM carts
        WHERE user_id = :user_id
        FOR UPDATE
    ");

    $stmt->execute(['user_id' => $userId]);

    $cartId = $stmt->fetchColumn();

    if ($cartId === false) {
        return [];
    }

    // 2. Lock the cart items.
    $stmt = $pdo->prepare("
        SELECT
            cart_id,
            cart_item_id,
            product_id,
            quantity
        FROM cart_items
        WHERE cart_id = :cart_id
        ORDER BY product_id ASC
        FOR UPDATE
    ");

    $stmt->execute(['cart_id' => $cartId]);

    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Prepare the product-locking statement.
    $productStmt = $pdo->prepare("
        SELECT
            product_name,
            price,
            stock_quantity,
            is_available,
            image_path
        FROM products
        WHERE product_id = :product_id
        FOR UPDATE
    ");

    // 4. Lock each product in product ID order.
    foreach ($items as &$item) {

        $productStmt->execute([
            'product_id' => $item['product_id']
        ]);

        $product = $productStmt->fetch(PDO::FETCH_ASSOC);

        $productStmt->closeCursor();

        if ($product === false) {
            throw new RuntimeException('Product not found.');
        }

        $item = array_merge($item, $product);
    }

    unset($item);

    return $items;
}


/**
 * Create an order and its historical order items
 * within an active database transaction.
 */
function createCheckoutOrder(
    PDO $pdo,
    int $userId,
    array $delivery,
    array $totals
): array {
    if (!$pdo->inTransaction()) {
        throw new LogicException(
            'An active transaction is required.'
        );
    }

    // 1. Generate a unique order reference.
    $orderReference = 'JS-' . strtoupper(
        bin2hex(random_bytes(12))
    );

    // 2. Combine delivery address fields.
    $deliveryAddress =
        $delivery['address'] . ', ' .
        $delivery['postcode'] . ' ' .
        $delivery['city'] . ', ' .
        $delivery['state'];

    if (mb_strlen($deliveryAddress, 'UTF-8') > 350) {
        throw new InvalidArgumentException(
            'Delivery address is too long.'
        );
    }

    // 3. Insert the order record.
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            user_id,
            order_reference,
            subtotal,
            total_amount,
            status,
            recipient_name,
            recipient_phone,
            delivery_address
        )
        VALUES (
            :user_id,
            :order_reference,
            :subtotal,
            :total_amount,
            'pending_payment',
            :recipient_name,
            :recipient_phone,
            :delivery_address
        )
    ");

    $stmt->execute([
        'user_id' => $userId,
        'order_reference' => $orderReference,
        'subtotal' => $totals['subtotal'],
        'total_amount' => $totals['total_amount'],
        'recipient_name' => $delivery['fullName'],
        'recipient_phone' => $delivery['phone'],
        'delivery_address' => $deliveryAddress
    ]);

    // 4. Retrieve the newly generated order ID.
    $orderId = (int) $pdo->lastInsertId();

    // 5. Prepare the order item statement.
    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (
            order_id,
            product_id,
            product_name,
            unit_price,
            quantity,
            item_total
        )
        VALUES (
            :order_id,
            :product_id,
            :product_name,
            :unit_price,
            :quantity,
            :item_total
        )
    ");

    // 6. Preserve historical product information.
    foreach ($totals['items'] as $item) {

        $itemStmt->execute([
            'order_id' => $orderId,
            'product_id' => $item['product_id'],
            'product_name' => $item['product_name'],
            'unit_price' => $item['price'],
            'quantity' => $item['quantity'],
            'item_total' => $item['item_total']
        ]);
    }

    // 7. Return the newly created order information.
    return [
        'order_id' => $orderId,
        'order_reference' => $orderReference,
        'total_amount' => $totals['total_amount'],
        'status' => 'pending_payment'
    ];
}


/**
 * Simulate payment and record its result.
 */
function recordCheckoutPayment(
    PDO $pdo,
    int $orderId,
    string $scenario,
    string $paymentMethod = 'dummy'
): array {
    if (!$pdo->inTransaction()) {
        throw new LogicException(
            'An active transaction is required.'
        );
    }

    // 1. Validate the dummy payment scenario.
    if (!in_array($scenario, ['success', 'failure'], true)) {
        throw new InvalidArgumentException(
            'Invalid payment scenario.'
        );
    }
// Validate the selected simulated payment method.
if (
    $paymentMethod !== 'dummy' &&
    !array_key_exists(
        $paymentMethod,
        checkoutPaymentMethods()
    )
) {
    throw new InvalidArgumentException(
        'Invalid payment method.'
    );
}
    // 2. Determine payment and order statuses.
    $paymentStatus = $scenario === 'success'
        ? 'success'
        : 'failed';

    $orderStatus = $scenario === 'success'
        ? 'confirmed'
        : 'failed';

    // 3. Generate the payment reference.
    $paymentReference = 'PAY-' . strtoupper(
        bin2hex(random_bytes(12))
    );

    // 4. Create the payment record using the order amount.
    $stmt = $pdo->prepare("
        INSERT INTO payments (
            order_id,
            payment_reference,
            payment_method,
            amount,
            status
        )
        SELECT
             order_id,
             :payment_reference,
             :payment_method,
             total_amount,
             :payment_status
        FROM orders
        WHERE order_id = :order_id
          AND status = 'pending_payment'
    ");

   $stmt->execute([
    'payment_reference' => $paymentReference,
    'payment_method' => $paymentMethod,
    'payment_status' => $paymentStatus,
    'order_id' => $orderId
]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException(
            'Payment record could not be created.'
        );
    }

    $paymentId = (int) $pdo->lastInsertId();

    // 5. Update the order status.
    $stmt = $pdo->prepare("
        UPDATE orders
        SET status = :order_status
        WHERE order_id = :order_id
          AND status = 'pending_payment'
    ");

    $stmt->execute([
        'order_status' => $orderStatus,
        'order_id' => $orderId
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException(
            'Order status could not be updated.'
        );
    }

    // 6. Return the payment result.
    return [
        'payment_id' => $paymentId,
        'payment_reference' => $paymentReference,
        'payment_status' => $paymentStatus,
        'order_status' => $orderStatus
    ];
}


/**
 * Deduct purchased stock and remove purchased cart items.
 * Call only after successful payment within a transaction.
 */
function deductStockAndClearCart(
    PDO $pdo,
    array $items
): void {
    if (!$pdo->inTransaction()) {
        throw new LogicException(
            'An active transaction is required.'
        );
    }

    if (validateCheckoutCart($items) !== []) {
        throw new InvalidArgumentException(
            'Invalid shopping cart.'
        );
    }

    // 1. Prepare stock deduction.
    $stockStmt = $pdo->prepare("
        UPDATE products
        SET stock_quantity = stock_quantity - :deduct_quantity
        WHERE product_id = :product_id
          AND stock_quantity >= :required_quantity
          AND is_available = 1
    ");

    // 2. Deduct stock for each purchased product.
    foreach ($items as $item) {

        $quantity = (int) $item['quantity'];

        $stockStmt->execute([
            'deduct_quantity' => $quantity,
            'product_id' => $item['product_id'],
            'required_quantity' => $quantity
        ]);

        if ($stockStmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Stock deduction failed for ' .
                $item['product_name']
            );
        }
    }

    // 3. Prepare cart item removal.
    $cartStmt = $pdo->prepare("
        DELETE FROM cart_items
        WHERE cart_item_id = :cart_item_id
          AND cart_id = :cart_id
          AND quantity = :quantity
    ");

    // 4. Remove purchased cart items.
    foreach ($items as $item) {

        $cartStmt->execute([
            'cart_item_id' => $item['cart_item_id'],
            'cart_id' => $item['cart_id'],
            'quantity' => $item['quantity']
        ]);

        if ($cartStmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Purchased cart item could not be removed.'
            );
        }
    }
}

/**
 * Execute the complete checkout as an atomic transaction.
 *
 * The caller must provide an authenticated member ID
 * and validated delivery information.
 */
function executeCheckout(
    PDO $pdo,
    int $userId,
    array $delivery,
    string $scenario,
    string $paymentMethod = 'dummy'
): array {

    if ($pdo->inTransaction()) {
        throw new LogicException(
            'A transaction is already active.'
        );
    }

    try {

        // 1. Begin the atomic transaction.
        $pdo->beginTransaction();

        // 2. Verify and lock the active member.
        $stmt = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE user_id = :user_id
              AND role = 'member'
              AND status = 'active'
            FOR UPDATE
        ");

        $stmt->execute(['user_id' => $userId]);

        $memberId = $stmt->fetchColumn();

        $stmt->closeCursor();

        if ($memberId === false) {
            throw new DomainException(
                'Only active members can place orders.'
            );
        }

        // 3. Retrieve and lock shopping cart items.
        $items = getLockedCheckoutCart($pdo, $userId);

        // 4. Validate product availability and quantity.
        $errors = validateCheckoutCart($items);

        if (!empty($errors)) {
            throw new DomainException(
                implode(' ', $errors)
            );
        }

        // 5. Recalculate totals using database prices.
        $totals = calculateCheckoutTotals($items);

        // 6. Create order and historical order items.
        $order = createCheckoutOrder(
            $pdo,
            $userId,
            $delivery,
            $totals
        );

        // 7. Process dummy payment.
        $payment = recordCheckoutPayment(
            $pdo,
            $order['order_id'],
            $scenario,
            $paymentMethod
        );

        // 8. Deduct stock only for successful payments.
        if ($payment['payment_status'] === 'success') {

            deductStockAndClearCart(
                $pdo,
                $totals['items']
            );
        }

        // 9. Commit all database operations.
        $pdo->commit();

        // 10. Return the final checkout result.
        return [
            'success' => $payment['payment_status'] === 'success',
            'order_id' => $order['order_id'],
            'order_reference' => $order['order_reference'],
            'payment_reference' => $payment['payment_reference'],
            'total_amount' => $order['total_amount'],
            'order_status' => $payment['order_status'],
            'payment_status' => $payment['payment_status']
        ];

    } catch (Throwable $e) {

        // Roll back every uncommitted change.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}
