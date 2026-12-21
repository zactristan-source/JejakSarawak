<?php

declare(strict_types=1);

/**
 * JejakSarawak - Customer Order History
 * Integration: M2, M4, M5 and M6
 */

require_once __DIR__ . '/../includes/bootstrap.php';

no_cache();

$user = require_login();

if ($user['role'] !== 'member') {
    http_response_code(403);
    exit('Access denied.');
}

$pdo = db();

// Retrieve orders belonging to the authenticated member only.

$stmt = $pdo->prepare("
    SELECT
        o.order_id,
        o.order_reference,
        o.total_amount,
        o.status,
        o.created_at,
        p.status AS payment_status
    FROM orders o
    LEFT JOIN payments p
        ON o.order_id = p.order_id
    WHERE o.user_id = :user_id
    ORDER BY o.created_at DESC, o.order_id DESC
");

$stmt->execute([
    'user_id' => $user['user_id']
]);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selectedOrder = null;
$orderItems = [];

// Retrieve selected order details.

if (isset($_GET['id'])) {

    $orderId = filter_input(
        INPUT_GET,
        'id',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!$orderId) {
        http_response_code(400);
        exit('Invalid order ID.');
    }

    // Verify that the order belongs to the current member.

    $stmt = $pdo->prepare("
        SELECT *
        FROM orders
        WHERE order_id = :order_id
          AND user_id = :user_id
    ");

    $stmt->execute([
        'order_id' => $orderId,
        'user_id' => $user['user_id']
    ]);

    $selectedOrder = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$selectedOrder) {
        http_response_code(404);
        exit('Order not found.');
    }

    $stmt = $pdo->prepare("
        SELECT
            product_name,
            unit_price,
            quantity,
            item_total
        FROM order_items
        WHERE order_id = :order_id
        ORDER BY order_item_id
    ");

    $stmt->execute([
        'order_id' => $orderId
    ]);

    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function historyStatus(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

function historyMoney($amount): string
{
    return 'RM ' . number_format((float) $amount, 2);
}

$pageTitle = 'My Orders';

require __DIR__ . '/../includes/header.php';

?>

<main class="container wide-page">

    <h1>My Orders</h1>

    <p class="lead">
        View your purchases and track your order status.
    </p>

    <p>
        <a href="<?= e(url('/auth/profile.php')) ?>">
            Back to My Profile
        </a>
    </p>

    <?php if ($selectedOrder !== null): ?>

        <section class="card">

            <h2>Order Details</h2>

            <p>
                <strong>Order reference:</strong>
                <?= e($selectedOrder['order_reference']) ?>
            </p>

            <p>
                <strong>Status:</strong>
                <?= e(historyStatus($selectedOrder['status'])) ?>
            </p>

            <p>
                <strong>Recipient:</strong>
                <?= e($selectedOrder['recipient_name']) ?>
            </p>

            <p>
                <strong>Delivery address:</strong>
                <?= e($selectedOrder['delivery_address']) ?>
            </p>

            <div class="table-wrap">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($orderItems as $item): ?>

                            <tr>
                                <td>
                                    <?= e($item['product_name']) ?>
                                </td>

                                <td>
                                    <?= e(historyMoney($item['unit_price'])) ?>
                                </td>

                                <td>
                                    <?= e((string) $item['quantity']) ?>
                                </td>

                                <td>
                                    <?= e(historyMoney($item['item_total'])) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <p>
                <strong>Order total:</strong>
                <?= e(historyMoney($selectedOrder['total_amount'])) ?>
            </p>

            <a class="btn btn-outline"
               href="<?= e(url('/orders/history.php')) ?>">
                Close Details
            </a>

        </section>

    <?php endif; ?>

    <section class="card">

        <h2>Order History</h2>

        <?php if (!$orders): ?>

            <p>You have not placed any orders yet.</p>

            <a class="btn"
               href="<?= e(url('/index.php')) ?>">
                Continue Shopping
            </a>

        <?php else: ?>

            <div class="table-wrap">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Order Status</th>
                            <th>Payment Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($orders as $order): ?>

                            <tr>

                                <td>
                                    <?= e($order['order_reference']) ?>
                                </td>

                                <td>
                                    <?= e($order['created_at']) ?>
                                </td>

                                <td>
                                    <?= e(historyMoney($order['total_amount'])) ?>
                                </td>

                                <td>
                                    <?= e(historyStatus($order['status'])) ?>
                                </td>

                                <td>
                                    <?= e(historyStatus(
                                        $order['payment_status']
                                        ?? 'pending'
                                    )) ?>
                                </td>

                                <td>

                                    <a href="<?= e(url(
                                        '/orders/history.php?id='
                                        . $order['order_id']
                                    )) ?>">
                                        View Details
                                    </a>

                                    <?php if (
                                        $order['payment_status'] === 'success'
                                    ): ?>

                                        <a href="<?= e(url(
                                            '/checkout/receipt.php?order_id='
                                            . $order['order_id']
                                        )) ?>">
                                            View Receipt
                                        </a>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>