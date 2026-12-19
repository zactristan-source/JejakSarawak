<?php
$detailsUrl = app_url('products/view.php?id=' . (int) $product['product_id']);
$imageUrl = product_image_url($product['image_path'] ?? null);
?>
<article class="product-card">
    <a class="product-card-image" href="<?= e($detailsUrl) ?>">
        <img src="<?= e($imageUrl) ?>" alt="<?= e($product['product_name']) ?>" loading="lazy">
        <?php if ((int) ($product['stock_quantity'] ?? 0) <= 0): ?>
            <span class="product-badge product-badge-muted">Out of stock</span>
        <?php elseif ((int) ($product['is_featured'] ?? 0) === 1): ?>
            <span class="product-badge">Featured</span>
        <?php endif; ?>
    </a>
    <div class="product-card-copy">
        <p class="product-category"><?= e($product['category_name'] ?? 'Sarawak craft') ?></p>
        <h3><a href="<?= e($detailsUrl) ?>"><?= e($product['product_name']) ?></a></h3>
        <div class="product-card-bottom">
            <strong><?= e(format_price($product['price'])) ?></strong>
            <a class="text-link" href="<?= e($detailsUrl) ?>">View details <span aria-hidden="true">→</span></a>
        </div>
    </div>
</article>
