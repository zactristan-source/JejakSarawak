<?php
/**
 * JejakSarawak - Category Listing View
 * Owner: Member 5
 *
 * Data must be supplied by the calling page.
 */

if (!isset($adminEscape, $adminCategoryRows)) {
    http_response_code(404);
    exit;
}

$adminCategoryInteractive = $adminCategoryInteractive ?? false;
?>

<div class="admin-page-header">

    <h1 class="admin-page-title">
        Category Management
    </h1>

    <?php if ($adminCategoryInteractive): ?>

        <a href="create.php"
           class="admin-btn admin-btn-primary">
            + Add Category
        </a>

    <?php else: ?>

        <button type="button"
                class="admin-btn admin-btn-primary"
                disabled>
            + Add Category
        </button>

    <?php endif; ?>

</div>

<section class="admin-panel">

    <div class="admin-toolbar">

        <span>
            Total categories:
            <strong><?= count($adminCategoryRows) ?></strong>
        </span>

    </div>

    <div class="admin-table-responsive">

        <table class="admin-table">

            <thead>

                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Category Name</th>
                    <th scope="col">Products</th>
                    <th scope="col">Actions</th>
                </tr>

            </thead>

            <tbody>

                <?php if (empty($adminCategoryRows)): ?>

                    <tr>

                        <td colspan="4"
                            class="admin-empty-state">
                            No categories found.
                        </td>

                    </tr>

                <?php else: ?>

                    <?php foreach ($adminCategoryRows as $category): ?>

                        <?php
                        $categoryId = (int) $category['category_id'];
                        $productCount = (int) $category['product_count'];
                        ?>

                        <tr>

                            <td>
                                <?= $categoryId ?>
                            </td>

                            <td>
                                <?= $adminEscape(
                                    $category['category_name']
                                ) ?>
                            </td>

                            <td>
                                <?= $productCount ?>
                            </td>

                            <td>

                                <div class="admin-table-actions">

                                    <?php if ($adminCategoryInteractive): ?>

                                        <a href="edit.php?id=<?= $categoryId ?>"
                                           class="admin-btn admin-btn-secondary admin-btn-small">
                                            Edit
                                        </a>

                                    <?php else: ?>

                                        <button type="button"
                                                class="admin-btn admin-btn-secondary admin-btn-small"
                                                disabled>
                                            Edit
                                        </button>

                                    <?php endif; ?>

                                    <?php if (
                                        $adminCategoryInteractive
                                        && $productCount === 0
                                    ): ?>

                                        <a href="delete.php?id=<?= $categoryId ?>"
                                           class="admin-btn admin-btn-danger admin-btn-small">
                                            Delete
                                        </a>

                                    <?php else: ?>

                                        <button type="button"
                                                class="admin-btn admin-btn-danger admin-btn-small"
                                                title="Cannot delete this category"
                                                disabled>
                                            Delete
                                        </button>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>