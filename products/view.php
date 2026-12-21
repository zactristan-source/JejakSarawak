<?php
declare(strict_types=1);

require_once __DIR__ . '/catalogue.php';

$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$product = null;
$databaseError = false;

if ($productId !== false && $productId !== null && $productId > 0) {
    try {
        $product = fetch_product_detail(db_connection(), (int) $productId);
    } catch (Throwable $exception) {
        error_log('JejakSarawak product detail error: ' . $exception->getMessage());
        $databaseError = true;
    }
} else {
    http_response_code(404);
}
if ($product === null && !$databaseError) {
    http_response_code(404);
}

$pageTitle = $product ? $product['product_name'] . ' | JejakSarawak' : 'Product not found | JejakSarawak';
$activePage = 'shop';
require_once __DIR__ . '/../includes/store-header.php';
?>
<main id="main-content" class="page-main">
    <section class="container product-detail-section">
        <?php if ($databaseError): ?>
            <div class="notice notice-error">Product details could not be loaded. Please check the database connection.</div>
        <?php elseif ($product === null): ?>
            <div class="empty-state detail-empty-state">
                <h1>Product not found</h1>
                <p>This product may no longer be available in the public catalogue.</p>
                <a class="button button-primary" href="<?= e(app_url('products/index.php')) ?>">Back to the collection</a>
            </div>
        <?php else: ?>
            <p class="breadcrumb">
                <a href="<?= e(app_url()) ?>">HOME</a><span aria-hidden="true">/</span>
                <a href="<?= e(app_url('products/index.php')) ?>">SHOP</a><span aria-hidden="true">/</span>
                <?= e($product['category_name']) ?>
            </p>
            <div class="product-detail-layout">
                <div class="product-detail-media">
                    <img src="<?= e(product_image_url($product['image_path'])) ?>" alt="<?= e($product['product_name']) ?>">
                </div>
                <div class="product-detail-copy">
                    <span class="category-pill"><?= e($product['category_name']) ?></span>
                    <h1><?= e($product['product_name']) ?></h1>
                    <p class="product-detail-price"><?= e(format_price($product['price'])) ?></p>
                    <p class="product-description"><?= nl2br(e($product['description'])) ?></p>
                    <div class="stock-status <?= (int) $product['stock_quantity'] > 0 ? 'in-stock' : 'out-of-stock' ?>">
                        <span class="status-dot" aria-hidden="true"></span>
                        <?php if ((int) $product['stock_quantity'] > 0): ?>
                            In stock · <?= (int) $product['stock_quantity'] ?> available
                        <?php else: ?>
                            Currently out of stock
                        <?php endif; ?>
                    </div>
                    <div class="detail-actions">
                        <form method="POST"
      action="<?= e(app_url('cart/cart_action.php')) ?>">

    <?= csrfField() ?>

    <input type="hidden" name="action" value="add">

    <input type="hidden" name="product_id"
           value="<?= (int) $product['product_id'] ?>">

    <input type="hidden" name="quantity" value="1">

    <button class="button button-primary"
            type="submit"
            <?= (int) $product['stock_quantity'] <= 0
                ? 'disabled' : '' ?>>

        <?= (int) $product['stock_quantity'] > 0
            ? 'Add to cart' : 'Out of stock' ?>

    </button>

</form>
                        <a class="button button-outline" href="<?= e(app_url('products/index.php')) ?>">Continue shopping</a>
                    </div>
                    <div class="product-meta">
                        <h2>Product details</h2>
                        <dl>
                            <div><dt>Product ID</dt><dd>#<?= (int) $product['product_id'] ?></dd></div>
                            <div><dt>Category</dt><dd><?= e($product['category_name']) ?></dd></div>
                            <div><dt>Date added</dt><dd><?= e(format_product_date($product['created_at'])) ?></dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/store-footer.php'; ?>
