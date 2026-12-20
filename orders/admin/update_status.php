
<?php
// JejakSarawak - Member 6
// Stage 5: Update Order Status + Audit Log

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$newStatus = $_POST['status'] ?? '';
$adminId = $_SESSION['user_id'] ?? null;

if (!$orderId || !$adminId) {
    die('Invalid order or admin session.');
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
    $pdo->beginTransaction();

    // Get current order status
    $stmt = $pdo->prepare("
        SELECT status
        FROM orders
        WHERE order_id = :order_id
        FOR UPDATE
    ");

    $stmt->execute(['order_id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new RuntimeException('Order not found.');
    }

    $oldStatus = $order['status'];

    // Check whether the transition is allowed
    if (!in_array($newStatus, $transitions[$oldStatus] ?? [], true)) {
        throw new RuntimeException('This status change is not allowed.');
    }

    // Update order status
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

    // Record the change in audit_logs
    $auditStmt = $pdo->prepare("
        INSERT INTO audit_logs
            (admin_id, action, entity_type, entity_id, old_value, new_value, created_at)
        VALUES
            (:admin_id, 'order_status_update', 'order', :entity_id, :old_value, :new_value, NOW())
    ");

    $auditStmt->execute([
        'admin_id' => $adminId,
        'entity_id' => $orderId,
        'old_value' => $oldStatus,
        'new_value' => $newStatus
    ]);

    $pdo->commit();

    header('Location: view.php?id=' . $orderId . '&updated=1');
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Order status update error: ' . $e->getMessage());

    http_response_code(400);
    echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
