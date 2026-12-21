<?php
declare(strict_types=1);

// JejakSarawak - Member 6
// Stage 6: Order History & Audit Logs

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

// Check administrator login using the existing session.
$userId = $_SESSION['uid'] ?? null;

if (!$userId) {
    header('Location: /JejakSarawak/admin/login.php');
    exit;
}

// Confirm that the logged-in user is an active administrator.
$adminCheck = $pdo->prepare(
    "SELECT user_id, full_name, role, status
     FROM users
     WHERE user_id = :user_id
     LIMIT 1"
);

$adminCheck->execute(['user_id' => $userId]);
$admin = $adminCheck->fetch(PDO::FETCH_ASSOC);

if (
    !$admin ||
    $admin['role'] !== 'admin' ||
    $admin['status'] !== 'active'
) {
    http_response_code(403);
    exit('Access denied. Administrator access is required.');
}

// Retrieve order status changes from the audit log.
$query = "
    SELECT
        a.audit_id,
        a.entity_id AS order_id,
        a.admin_id,
        a.action,
        a.old_value,
        a.new_value,
        a.created_at,
        u.full_name AS admin_name
    FROM audit_logs a
    LEFT JOIN users u
        ON a.admin_id = u.user_id
    WHERE a.entity_type = 'order'
      AND a.action = 'order_status_update'
    ORDER BY a.created_at DESC, a.audit_id DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute();

$auditRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Escape output before displaying it.
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Format order status for display.
function formatStatus($status): string
{
    if ($status === null || $status === '') {
        return '-';
    }

    return ucwords(str_replace('_', ' ', (string) $status));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order History & Audit Logs - JejakSarawak</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f8f6;
            margin: 0;
            padding: 40px 25px;
            color: #333;
        }

        .container {
            max-width: 1320px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 35px;
        }

        h1, h2 {
            color: #245c46;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 32px;
        }

        .subtitle {
            color: #777;
            margin: 0;
        }

        .back-btn {
            background: #245c46;
            color: white;
            padding: 12px 18px;
            text-decoration: none;
            border-radius: 7px;
            font-weight: bold;
        }

        .back-btn:hover {
            background: #194632;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        h2 {
            margin: 0;
            font-size: 23px;
        }

        .record-count {
            background: #e5f2e9;
            color: #245c46;
            padding: 9px 15px;
            border-radius: 25px;
            font-weight: bold;
            white-space: nowrap;
        }

        table {
            width: 100%;
            min-width: 900px;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 14px;
        }

        th {
            background: #edf4ef;
            color: #245c46;
        }

        tbody tr:hover {
            background: #fafcfb;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: #e5f2e9;
            color: #245c46;
            font-size: 12px;
            font-weight: bold;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        .footer {
            text-align: center;
            color: #999;
            margin-top: 30px;
            font-size: 13px;
        }

        @media (max-width: 650px) {
            body {
                padding: 20px 12px;
            }

            .header,
            .card-header {
                align-items: flex-start;
                flex-direction: column;
            }

            h1 {
                font-size: 26px;
            }

            .card {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>Order History & Audit Logs</h1>
            <p class="subtitle">
                Track order status changes and administrator activities.
            </p>
        </div>

        <a href="admin/index.php" class="back-btn">
            Back to Orders
        </a>
    </div>

    <div class="card">

        <div class="card-header">
            <h2>Activity Records</h2>

            <div class="record-count">
                <?= count($auditRecords) ?> Records Found
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Audit ID</th>
                    <th>Order ID</th>
                    <th>Admin</th>
                    <th>Action</th>
                    <th>Previous Status</th>
                    <th>New Status</th>
                    <th>Date & Time</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($auditRecords)): ?>

                <tr>
                    <td colspan="7" class="empty">
                        No audit records found yet.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($auditRecords as $record): ?>

                    <tr>
                        <td><?= e($record['audit_id']) ?></td>

                        <td><?= e($record['order_id']) ?></td>

                        <td>
                            <?= e($record['admin_name'] ?? 'Unknown Admin') ?>
                        </td>

                        <td>Order Status Update</td>

                        <td>
                            <span class="status">
                                <?= e(formatStatus($record['old_value'])) ?>
                            </span>
                        </td>

                        <td>
                            <span class="status">
                                <?= e(formatStatus($record['new_value'])) ?>
                            </span>
                        </td>

                        <td><?= e($record['created_at']) ?></td>
                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

    <div class="footer">
        JejakSarawak Order Management System | Member 6
    </div>

</div>

</body>
</html>
