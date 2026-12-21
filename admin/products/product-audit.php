<?php

declare(strict_types=1);

/**
 * JejakSarawak - Audited Product Updates
 * Owner: Member 5
 */

require_once __DIR__ . '/product-repository.php';

/**
 * Update product information and record price/stock changes
 * within a single database transaction.
 *
 * The administrator ID must come from the authenticated
 * administrator's session.
 *
 * The validation result must come from validateAdminProduct().
 *
 * A null image path retains the current product image.
 *
 * Returns the previous image path if an image was replaced,
 * otherwise returns null.
 */

function updateAdminProductWithAudit(
    PDO $pdo,
    int $adminId,
    int $productId,
    array $validationResult,
    ?string $imagePath
): ?string {

    if (($validationResult['valid'] ?? false) !== true) {
        throw new InvalidArgumentException(
            'Product information has not passed validation.'
        );
    }

    if ($pdo->inTransaction()) {
        throw new LogicException(
            'An existing database transaction is active.'
        );
    }

    $values = $validationResult['values'];

    $repository = new AdminProductRepository($pdo);

    try {

        // Start a single transaction for the product update
        // and all related audit records.

        $pdo->beginTransaction();

        // Confirm that the supplied administrator exists
        // and has an active administrator account.

        $adminStmt = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE user_id = :admin_id
                AND role = 'admin'
                AND status = 'active'
        ");

        $adminStmt->execute([
            'admin_id' => $adminId
        ]);

        if ($adminStmt->fetchColumn() === false) {
            throw new RuntimeException(
                'A valid active administrator is required.'
            );
        }

        // Lock the product before reading its current values.

        $productStmt = $pdo->prepare("
            SELECT
                product_id,
                price,
                stock_quantity,
                image_path
            FROM products
            WHERE product_id = :product_id
            FOR UPDATE
        ");

        $productStmt->execute([
            'product_id' => $productId
        ]);

        $currentProduct = $productStmt->fetch(
            PDO::FETCH_ASSOC
        );

        if ($currentProduct === false) {
            throw new RuntimeException(
                'Product does not exist.'
            );
        }

        // Preserve original price and stock values.

        $oldPrice = (string) $currentProduct['price'];

        $oldStock = (int) $currentProduct['stock_quantity'];

        $newPrice = (string) $values['price'];

        $newStock = (int) $values['stock_quantity'];

        // Preserve the existing image if no replacement
        // image has been supplied.

        $oldImagePath = $currentProduct['image_path'];

        $effectiveImagePath = $imagePath ?? $oldImagePath;

        // Identify price and stock changes.

        $priceChanged = $oldPrice !== $newPrice;

        $stockChanged = $oldStock !== $newStock;

        // Update general product information.

        $repository->updateDetails(
            $productId,
            (int) $values['category_id'],
            $values['product_name'],
            $values['description'],
            $effectiveImagePath,
            $values['is_available'],
            $values['is_featured']
        );

        // Update price and stock if either value changed.

        if ($priceChanged || $stockChanged) {

            $updateStmt = $pdo->prepare("
                UPDATE products
                SET
                    price = :price,
                    stock_quantity = :stock_quantity
                WHERE product_id = :product_id
            ");

            $updateStmt->execute([
                'price' => $newPrice,
                'stock_quantity' => $newStock,
                'product_id' => $productId
            ]);
        }

        // Prepare the audit log insertion.

        $auditStmt = $pdo->prepare("
            INSERT INTO audit_logs (
                admin_id,
                action,
                entity_type,
                entity_id,
                old_value,
                new_value
            )
            VALUES (
                :admin_id,
                :action,
                'product',
                :entity_id,
                :old_value,
                :new_value
            )
        ");

        // Record price change only when required.

        if ($priceChanged) {

            $auditStmt->execute([
                'admin_id' => $adminId,
                'action' => 'price_update',
                'entity_id' => $productId,
                'old_value' => $oldPrice,
                'new_value' => $newPrice
            ]);
        }

        // Record stock change only when required.

        if ($stockChanged) {

            $auditStmt->execute([
                'admin_id' => $adminId,
                'action' => 'stock_update',
                'entity_id' => $productId,
                'old_value' => (string) $oldStock,
                'new_value' => (string) $newStock
            ]);
        }

        // Save all product and audit changes together.

        $pdo->commit();

        // Return the previous image path after a successful
        // replacement, allowing the controller to clean it up.

        return $imagePath !== null
            && $oldImagePath !== $imagePath
                ? $oldImagePath
                : null;

    } catch (Throwable $e) {

        // Reverse all database changes if an operation fails.

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}