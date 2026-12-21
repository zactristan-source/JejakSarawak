<?php
declare(strict_types=1);

// JejakSarawak - Member 6
// Update Order Status + Audit Log

require_once __DIR__ . '/../../includes/bootstrap.php';

no_cache();
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('/orders/admin/index.php'));
}

// Validate CSRF before processing the update.
requireValidCSRF();

$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$newStatus = $_POST['status'] ?? '';
$adminId = auth_user_id();

if (!$orderId || !$adminId || !is_string($newStatus)) {
    http_response_code(400);
    exit('Invalid order or administrator session.');
}

$transitions = [
    'pending_payment' => ['confirmed', 'cancelled', 'failed'],
    'confirmed'       => ['processing', 'cancelled'],
    'processing'      => ['completed', 'cancelled'],
    'completed'       => [],
    'cancelled'       => [],
    'failed'          => []
];

try {
    $pdo = db();
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT status
        FROM orders
        WHERE order_id = :order_id
        FOR UPDATE
    ");
    $stmt->execute(['order_id' => $orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new RuntimeException('Order not found.');
    }

    $oldStatus = $order['status'];

    if (!in_array($newStatus, $transitions[$oldStatus] ?? [], true)) {
        throw new RuntimeException('This status change is not allowed.');
    }

    $updateStmt = $pdo->prepare("
        UPDATE orders
        SET status = :status,
            updated_at = NOW()
        WHERE order_id = :order_id
    ");
    $updateStmt->execute([
        'status' => $newStatus,
        'order_id' => $orderId
    ]);

    // Save the administrator's status change.
    $auditStmt = $pdo->prepare("
        INSERT INTO audit_logs
            (admin_id, action, entity_type, entity_id,
             old_value, new_value, created_at)
        VALUES
            (:admin_id, 'order_status_update', 'order',
             :entity_id, :old_value, :new_value, NOW())
    ");
    $auditStmt->execute([
        'admin_id' => $adminId,
        'entity_id' => $orderId,
        'old_value' => $oldStatus,
        'new_value' => $newStatus
    ]);

    $pdo->commit();

    redirect(
        url('/orders/admin/view.php?id=' . $orderId . '&updated=1')
    );

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Order status update error: ' . $e->getMessage());

    http_response_code(400);
    exit('Unable to update the order status. Please try again.');
}
