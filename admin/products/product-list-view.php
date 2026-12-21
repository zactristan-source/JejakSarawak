<?php
/**
 * JejakSarawak - Product Listing View
 * Owner: Member 5
 */

if (!isset($adminEscape, $adminProductRows, $adminBaseUrl)) {
    http_response_code(404);
    exit;
}

$adminProductInteractive = $adminProductInteractive ?? false;
?>

<div class="admin-page-header">

    <h1 class="admin-page-title">
        Product Management
    </h1>

    <?php if ($adminProductInteractive): ?>

        <a href="create.php"
           class="admin-btn admin-btn-primary">
            + Add Product
        </a>

    <?php else: ?>

        <button type="button"
                class="admin-btn admin-btn-primary"
                disabled>
            + Add Product
        </button>

    <?php endif; ?>

</div>

<section class="admin-panel">

    <div class="admin-toolbar">

        <span>
            Total products:
            <strong><?= count($adminProductRows) ?></strong>
        </span>

    </div>

    <div class="admin-table-responsive">

        <table class="admin-table">

            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Image</th>
                    <th scope="col">Product Name</th>
                    <th scope="col">Category</th>
                    <th scope="col">Price (RM)</th>
                    <th scope="col">Stock</th>
                    <th scope="col">Availability</th>
                    <th scope="col">Featured</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($adminProductRows)): ?>

                    <tr>
                        <td colspan="9"
                            class="admin-empty-state">
                            No products found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($adminProductRows as $product): ?>

                        <?php

                        $productId = (int) $product['product_id'];

                        $stock = (int) $product['stock_quantity'];

                        $available =
                            (int) $product['is_available'] === 1;

                        $featured =
                            (int) $product['is_featured'] === 1;

                        $imagePath = $product['image_path'];

                        $validImagePath = preg_match(
                            '~\Aassets/images/products/'
                            . '(?:[a-z0-9_-]+/)*'
                            . '[a-z0-9_.-]+\.(?:jpg|jpeg|png|webp)\z~i',
                            $imagePath
                        ) === 1;

                        ?>

                        <tr>

                            <td><?= $productId ?></td>

                            <td>

                                <?php if ($validImagePath): ?>

                                    <img
                                        class="admin-product-image"
                                        src="<?= $adminEscape(
                                            $adminBaseUrl . $imagePath
                                        ) ?>"
                                        alt="<?= $adminEscape(
                                            $product['product_name']
                                        ) ?>"
                                        loading="lazy">

                                <?php else: ?>

                                    No image

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= $adminEscape(
                                    $product['product_name']
                                ) ?>
                            </td>

                            <td>
                                <?= $adminEscape(
                                    $product['category_name']
                                ) ?>
                            </td>

                            <td>
                                <?= number_format(
                                    (float) $product['price'],
                                    2
                                ) ?>
                            </td>

                            <td><?= $stock ?></td>

                            <td>

                                <?php if (!$available): ?>

                                    <span class="admin-status admin-status-inactive">
                                        Unavailable
                                    </span>

                                <?php elseif ($stock === 0): ?>

                                    <span class="admin-status admin-status-warning">
                                        Out of stock
                                    </span>

                                <?php else: ?>

                                    <span class="admin-status admin-status-active">
                                        Available
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?= $featured ? 'Yes' : 'No' ?>

                            </td>

                            <td>

                                <div class="admin-table-actions">

                                    <?php if ($adminProductInteractive): ?>

                                        <a href="edit.php?id=<?= $productId ?>"
                                           class="admin-btn admin-btn-secondary admin-btn-small">
                                            Edit
                                        </a>

                                        <a href="delete.php?id=<?= $productId ?>"
                                           class="admin-btn admin-btn-danger admin-btn-small">
                                            Delete
                                        </a>

                                    <?php else: ?>

                                        <button type="button"
                                                class="admin-btn admin-btn-secondary admin-btn-small"
                                                disabled>
                                            Edit
                                        </button>

                                        <button type="button"
                                                class="admin-btn admin-btn-danger admin-btn-small"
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