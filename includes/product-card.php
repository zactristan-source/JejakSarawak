<article class="product-card">
    <a class="product-card-image" href="<?= e(app_url('products/view.php?id=' . (int) $product['product_id'])) ?>">
        <img src="<?= e(product_image_url($product['image_path'] ?? null)) ?>" alt="<?= e($product['product_name']) ?>" loading="lazy">
        <?php if ((int) ($product['is_featured'] ?? 0) === 1): ?>
            <span class="product-badge">Featured</span>
        <?php elseif ((int) ($product['stock_quantity'] ?? 0) <= 0): ?>
            <span class="product-badge product-badge-muted">Out of stock</span>
        <?php endif; ?>
    </a>
    <div class="product-card-copy">
        <p class="product-category"><?= e($product['category_name'] ?? 'Sarawak craft') ?></p>
        <h3><a href="<?= e(app_url('products/view.php?id=' . (int) $product['product_id'])) ?>"><?= e($product['product_name']) ?></a></h3>
        <div class="product-card-bottom">
            <strong><?= e(format_price($product['price'])) ?></strong>
            <a class="text-link" href="<?= e(app_url('products/view.php?id=' . (int) $product['product_id'])) ?>">View details <span aria-hidden="true">→</span></a>
        </div>
    </div>
</article>
