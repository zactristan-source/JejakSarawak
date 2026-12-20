<?php
/**
 * JejakSarawak - Category Delete Confirmation View
 * Owner: Member 5
 */

if (!isset($adminEscape, $adminCategoryDeleteRow)) {
    http_response_code(404);
    exit;
}

$categoryName = $adminCategoryDeleteRow['category_name'];

$productCount = (int) $adminCategoryDeleteRow['product_count'];

$adminCategoryInteractive = $adminCategoryInteractive ?? false;

$canDelete = $productCount === 0;

if (
    $adminCategoryInteractive
    && $canDelete
    && (
        empty($adminCategoryCsrfName)
        || empty($adminCategoryCsrfToken)
    )
) {
    throw new LogicException('CSRF token is required.');
}
?>

<div class="admin-page-header">

    <h1 class="admin-page-title">
        Delete Category
    </h1>

</div>

<section class="admin-panel">

    <p>
        Category:
        <strong><?= $adminEscape($categoryName) ?></strong>
    </p>

    <?php if (!$canDelete): ?>

        <div class="admin-alert admin-alert-error"
             role="alert">

            This category cannot be deleted because it contains
            <?= $productCount ?>
            product(s).

            Move its products to another category before
            attempting deletion.

        </div>

    <?php else: ?>

        <div class="admin-alert admin-alert-error">

            Are you sure you want to delete this category?
            This action cannot be undone.

        </div>

    <?php endif; ?>

    <form method="POST">

        <?php if ($adminCategoryInteractive && $canDelete): ?>

            <input type="hidden"
                   name="<?= $adminEscape($adminCategoryCsrfName) ?>"
                   value="<?= $adminEscape($adminCategoryCsrfToken) ?>">

        <?php endif; ?>

        <div class="admin-form-actions">

            <button type="submit"
                    class="admin-btn admin-btn-danger"
                    <?= (!$canDelete || !$adminCategoryInteractive)
                        ? 'disabled' : '' ?>>

                Confirm Delete

            </button>

            <?php if ($adminCategoryInteractive): ?>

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