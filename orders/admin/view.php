<?php
declare(strict_types=1);

// JejakSarawak - Member 6
// Stage 4 and Stage 5: Order Details and Status Update

require_once __DIR__ . '/../../includes/bootstrap.php';

no_cache();
$admin = require_admin();

// Connect using the shared database function.
$pdo = db();

// Get order ID
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId) {
    http_response_code(400);
    exit('Invalid order ID.');
}

// Get order and customer information
$orderQuery = "
    SELECT
        o.*,
        u.full_name,
        u.email,
        u.phone AS customer_phone
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.user_id
    WHERE o.order_id = :order_id
";

$stmt = $pdo->prepare($orderQuery);
$stmt->execute(['order_id' => $orderId]);

$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

// Get ordered products
$itemQuery = "
    SELECT
        product_id,
        product_name,
        unit_price,
        quantity,
        item_total
    FROM order_items
    WHERE order_id = :order_id
";

$itemStmt = $pdo->prepare($itemQuery);
$itemStmt->execute(['order_id' => $orderId]);

$orderItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

// Helper functions
function m6_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    return 'RM ' . number_format((float) $amount, 2);
}

function formatStatus($status): string
{
    return ucwords(str_replace('_', ' ', (string) $status));
}

// Allowed next statuses
$nextStatuses = [
    'pending_payment' => ['confirmed', 'cancelled', 'failed'],
    'confirmed'       => ['processing', 'cancelled'],
    'processing'      => ['completed', 'cancelled'],
    'completed'       => [],
    'cancelled'       => [],
    'failed'          => []
];

$availableStatuses = $nextStatuses[$order['status']] ?? [];
?>

<?php
$adminBaseUrl = url('/');
$adminPageTitle = 'Order Details';
$adminActivePage = 'orders';
$adminDisplayName = $admin['full_name'];

$adminInlineCss = <<<'M6_STYLES'

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f8f6;
            margin: 0;
            padding: 30px;
            color: #333;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 15px;
        }

        h1, h2 {
            color: #245c46;
        }

        h1 {
            margin: 0;
        }

        h2 {
            margin-top: 0;
        }

        .back-btn, button {
            background: #245c46;
            color: white;
            padding: 10px 18px;
            text-decoration: none;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover, .back-btn:hover {
            background: #194632;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .detail-label {
            display: block;
            color: #777;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .detail-value {
            font-weight: bold;
        }

        .status {
            display: inline-block;
            background: #e5f2e9;
            color: #245c46;
            padding: 7px 13px;
            border-radius: 20px;
            font-weight: bold;
        }

        .success-message {
            background: #e5f2e9;
            color: #245c46;
            padding: 13px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        select {
            display: block;
            width: 100%;
            max-width: 350px;
            padding: 11px;
            margin: 10px 0 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #edf4ef;
            color: #245c46;
        }

        .amount {
            text-align: right;
        }

        .total {
            color: #245c46;
            font-size: 20px;
            font-weight: bold;
            text-align: right;
            margin-top: 20px;
        }

        .no-update {
            color: #777;
            font-size: 14px;
        }

        @media (max-width: 650px) {
            body {
                padding: 15px;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }

            .header {
                align-items: flex-start;
                flex-direction: column;
            }

            .card {
                overflow-x: auto;
            }
        }

M6_STYLES;

require __DIR__ . '/../../includes/admin-header.php';
?>

<div class="container">

    <div class="header">
        <h1>Order Details</h1>
        <a href="index.php" class="back-btn">Back to Orders</a>
    </div>

    <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>
        <div class="success-message">
            Order status updated successfully!
        </div>
    <?php endif; ?>

    <!-- Order Information -->
    <div class="card">
        <h2>Order Information</h2>

        <div class="details-grid">

            <div>
                <div class="detail-label">Order Reference</div>
                <div class="detail-value">
                    <?= m6_escape($order['order_reference']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Order Date</div>
                <div class="detail-value">
                    <?= m6_escape($order['created_at']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Order ID</div>
                <div class="detail-value">
                    <?= m6_escape($order['order_id']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Current Order Status</div>
                <div class="status">
                    <?= m6_escape(formatStatus($order['status'])) ?>
                </div>
            </div>

        </div>
    </div>

    <!-- Update Order Status -->
    <div class="card">
        <h2>Update Order Status</h2>

        <?php if (!empty($availableStatuses)): ?>

            <form action="update_status.php" method="POST">

                <?= csrfField() ?>

                <input
                    type="hidden"
                    name="order_id"
                    value="<?= (int) $order['order_id'] ?>"
                >

                <label class="detail-label" for="status">
                    Select New Status
                </label>

                <select name="status" id="status" required>
                    <option value="">Select New Status</option>

                    <?php foreach ($availableStatuses as $status): ?>
                        <option value="<?= m6_escape($status) ?>">
                            <?= m6_escape(formatStatus($status)) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <button type="submit">
                    Update Status
                </button>

            </form>

        <?php else: ?>

            <p class="no-update">
                This order has reached its final status.
                No further status update is available.
            </p>

        <?php endif; ?>

    </div>

    <!-- Customer Information -->
    <div class="card">
        <h2>Customer Information</h2>

        <div class="details-grid">

            <div>
                <div class="detail-label">Customer Name</div>
                <div class="detail-value">
                    <?= m6_escape($order['full_name'] ?? $order['recipient_name']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Email</div>
                <div class="detail-value">
                    <?= m6_escape($order['email'] ?? 'Not available') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Customer Phone</div>
                <div class="detail-value">
                    <?= m6_escape($order['customer_phone'] ?? 'Not available') ?>
                </div>
            </div>

        </div>
    </div>

    <!-- Delivery Information -->
    <div class="card">
        <h2>Delivery Information</h2>

        <div class="details-grid">

            <div>
                <div class="detail-label">Recipient Name</div>
                <div class="detail-value">
                    <?= m6_escape($order['recipient_name']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Recipient Phone</div>
                <div class="detail-value">
                    <?= m6_escape($order['recipient_phone']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Delivery Address</div>
                <div class="detail-value">
                    <?= m6_escape($order['delivery_address']) ?>
                </div>
            </div>

        </div>
    </div>

    <!-- Ordered Products -->
    <div class="card">
        <h2>Ordered Products</h2>

        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Unit Price</th>
                    <th>Quantity</th>
                    <th class="amount">Total</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($orderItems)): ?>

                    <tr>
                        <td colspan="4">
                            No products found for this order.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($orderItems as $item): ?>

                        <tr>
                            <td><?= m6_escape($item['product_name']) ?></td>
                            <td><?= money($item['unit_price']) ?></td>
                            <td><?= m6_escape($item['quantity']) ?></td>
                            <td class="amount">
                                <?= money($item['item_total']) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>

        <div class="total">
            Subtotal: <?= money($order['subtotal']) ?><br><br>
            Total Amount: <?= money($order['total_amount']) ?>
        </div>

    </div>

</div>

<?php require __DIR__ . '/../../includes/admin-footer.php'; ?>