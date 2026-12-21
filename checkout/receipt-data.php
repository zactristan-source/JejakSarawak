<?php

declare(strict_types=1);

function getCheckoutReceipt(
    PDO $pdo,
    int $orderId,
    int $userId
): ?array {

    if ($orderId <= 0 || $userId <= 0) {
        return null;
    }

    // Retrieve an order belonging to the current member.
    $stmt = $pdo->prepare("
        SELECT
            o.order_id,
            o.order_reference,
            o.subtotal,
            o.total_amount,
            o.status AS order_status,
            o.recipient_name,
            o.recipient_phone,
            o.delivery_address,
            o.created_at AS order_date,
            p.payment_reference,
            p.payment_method,
            p.amount AS payment_amount,
            p.status AS payment_status,
            p.created_at AS payment_date
        FROM orders o
        INNER JOIN payments p
            ON o.order_id = p.order_id
        WHERE o.order_id = :order_id
          AND o.user_id = :user_id
          AND p.status = 'success'
        LIMIT 1
    ");

    $stmt->execute([
        'order_id' => $orderId,
        'user_id' => $userId
    ]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order === false) {
        return null;
    }

    // Retrieve historical product information.
    $stmt = $pdo->prepare("
        SELECT
            product_name,
            unit_price,
            quantity,
            item_total
        FROM order_items
        WHERE order_id = :order_id
        ORDER BY order_item_id ASC
    ");

    $stmt->execute([
        'order_id' => $orderId
    ]);

    return [
        'order' => $order,
        'items' => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ];
}
