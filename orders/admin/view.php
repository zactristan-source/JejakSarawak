
<?php
// JejakSarawak - Member 6
// Stage 4: Order Details

require_once __DIR__ . '/../../config/database.php';

// Get order ID from URL
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId) {
    die('Invalid order ID.');
}

// Get order and customer details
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

$order = $stmt->fetch();

if (!$order) {
    die('Order not found.');
}

// Get products in this order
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

$orderItems = $itemStmt->fetchAll();

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($amount) {
    return 'RM ' . number_format((float) $amount, 2);
}

function formatStatus($status) {
    return ucwords(str_replace('_', ' ', $status));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - JejakSarawak</title>

    <style>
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

        h1 {
            color: #245c46;
            margin: 0;
        }

        .back-btn {
            background: #245c46;
            color: white;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 6px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        h2 {
            color: #245c46;
            margin-top: 0;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .detail-label {
            color: #777;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .detail-value {
            font-weight: bold;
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

        .status {
            display: inline-block;
            background: #e5f2e9;
            color: #245c46;
            padding: 6px 12px;
            border-radius: 20px;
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
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Order Details</h1>
        <a href="index.php" class="back-btn">Back to Orders</a>
    </div>

    <div class="card">
        <h2>Order Information</h2>

        <div class="details-grid">

            <div>
                <div class="detail-label">Order Reference</div>
                <div class="detail-value"><?= e($order['order_reference']) ?></div>
            </div>

            <div>
                <div class="detail-label">Order Date</div>
                <div class="detail-value"><?= e($order['created_at']) ?></div>
            </div>

            <div>
                <div class="detail-label">Order Status</div>
                <div class="status"><?= e(formatStatus($order['status'])) ?></div>
            </div>

            <div>
                <div class="detail-label">Order ID</div>
                <div class="detail-value"><?= e($order['order_id']) ?></div>
            </div>

        </div>
    </div>

    <div class="card">
        <h2>Customer Information</h2>

        <div class="details-grid">

            <div>
                <div class="detail-label">Customer Name</div>
                <div class="detail-value"><?= e($order['full_name'] ?? $order['recipient_name']) ?></div>
            </div>

            <div>
                <div class="detail-label">Email</div>
                <div class="detail-value"><?= e($order['email'] ?? 'Not available') ?></div>
            </div>

            <div>
                <div class="detail-label">Customer Phone</div>
                <div class="detail-value"><?= e($order['customer_phone'] ?? 'Not available') ?></div>
            </div>

        </div>
    </div>

    <div class="card">
        <h2>Delivery Information</h2>

        <div class="details-grid">

            <div>
                <div class="detail-label">Recipient Name</div>
                <div class="detail-value"><?= e($order['recipient_name']) ?></div>
            </div>

            <div>
                <div class="detail-label">Recipient Phone</div>
                <div class="detail-value"><?= e($order['recipient_phone']) ?></div>
            </div>

            <div>
                <div class="detail-label">Delivery Address</div>
                <div class="detail-value"><?= e($order['delivery_address']) ?></div>
            </div>

        </div>
    </div>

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
                        <td colspan="4">No products found for this order.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orderItems as $item): ?>
                        <tr>
                            <td><?= e($item['product_name']) ?></td>
                            <td><?= money($item['unit_price']) ?></td>
                            <td><?= e($item['quantity']) ?></td>
                            <td class="amount"><?= money($item['item_total']) ?></td>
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

</body>
</html>
