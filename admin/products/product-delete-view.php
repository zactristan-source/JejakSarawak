<?php
/**
 * JejakSarawak - Product Delete Confirmation View
 * Owner: Member 5
 */

if (
    !isset(
        $adminEscape,
        $adminProductDeleteRow,
        $adminProductCartReferences,
        $adminProductOrderReferences
    )
) {
    http_response_code(404);
    exit;
}

$productId = (int) $adminProductDeleteRow['product_id'];

$productName = $adminProductDeleteRow['product_name'];

$cartReferences = (int) $adminProductCartReferences;

$orderReferences = (int) $adminProductOrderReferences;

$adminProductInteractive =
    $adminProductInteractive ?? false;

$canDelete =
    $cartReferences === 0
    && $orderReferences === 0;

if (
    $adminProductInteractive
    && $canDelete
    && (
        empty($adminProductCsrfName)
        || empty($adminProductCsrfToken)
    )
) {
    throw new LogicException('CSRF token is required.');
}
?>

<div class="admin-page-header">

    <h1 class="admin-page-title">
        Delete Product
    </h1>

</div>

<section class="admin-panel">

    <p>
        Product:
        <strong><?= $adminEscape($productName) ?></strong>
    </p>

    <?php if (!$canDelete): ?>

        <div class="admin-alert admin-alert-error"
             role="alert">

            <strong>This product cannot be deleted.</strong>

            <ul>

                <?php if ($cartReferences > 0): ?>

                    <li>
                        Referenced by <?= $cartReferences ?>
                        shopping cart item(s).
                    </li>

                <?php endif; ?>

                <?php if ($orderReferences > 0): ?>

                    <li>
                        Referenced by <?= $orderReferences ?>
                        historical order item(s).
                    </li>

                <?php endif; ?>

            </ul>

            Set the product availability to unavailable
            instead of deleting it.

        </div>

    <?php else: ?>

        <div class="admin-alert admin-alert-error">

            Are you sure you want to delete this product?

            This action cannot be undone.

        </div>

    <?php endif; ?>

    <form method="POST">

        <?php if ($adminProductInteractive && $canDelete): ?>

            <input type="hidden"
                   name="<?= $adminEscape($adminProductCsrfName) ?>"
                   value="<?= $adminEscape($adminProductCsrfToken) ?>">

        <?php endif; ?>

        <div class="admin-form-actions">

            <button type="submit"
                    class="admin-btn admin-btn-danger"
                    <?= (!$canDelete || !$adminProductInteractive)
                        ? 'disabled' : '' ?>>

                Confirm Delete

            </button>

            <?php if ($adminProductInteractive): ?>

                <?php if (!$canDelete): ?>

                    <a href="edit.php?id=<?= $productId ?>"
                       class="admin-btn admin-btn-primary">

                        Edit Availability

                    </a>

                <?php endif; ?>

                <a href="index.php"
                   class="admin-btn admin-btn-secondary">

                    Cancel

                </a>

            <?php else: ?>

                <button type="button"
                        class="admin-btn admin-btn-secondary"
                        disabled>

                    Cancel

                </button>

            <?php endif; ?>

        </div>

    </form>

</section>